# SpendWise

**Shared Expense & Financial Management Platform** berbasis **Laravel 13**, **MySQL 8**, **Tailwind CSS v4**, **Chart.js**, dan **SweetAlert2**.

SpendWise adalah aplikasi web responsif (mendukung tampilan **Landscape Desktop/Laptop/Tablet** maupun **Portrait Mobile**) untuk mencatat, mengelola, membagi, memantau, dan mengaudit keuangan bersama di dalam berbagai jenis grup.

---

## Latar Belakang Masalah

Pengelolaan keuangan bersama—baik sekadar patungan makan (*split bill*), kas teman kos, perjalanan liburan, hingga dana kepanitiaan kampus—sering kali berantakan karena hanya dicatat di chat grup atau spreadsheet terpisah. Akibatnya, sulit melacak siapa yang sudah membayar, berapa saldo kas aktual yang benar-benar tersedia, pengeluaran mana yang masih menunggu persetujuan bendahara, dan dana pribadi siapa yang belum diganti (*reimbursement*).

## Tujuan Aplikasi

1. Menyediakan satu ruang keuangan terpusat untuk setiap grup dengan hak akses berbasis peran per grup (*Owner*, *Treasurer/Bendahara*, *Member*).
2. Menawarkan **fleksibilitas model pengelolaan** (*Split Only*, *Cash Treasury*, atau *Hybrid*) tanpa memaksakan alur kaku.
3. Menjaga konsistensi dan akuntabilitas saldo melalui pemisahan status transaksi, buku besar kas (*append-only cash movements*), pemisahan persetujuan vs pencairan reimbursement, serta mekanisme pembatalan (*reversal*) tanpa menghapus histori audit.

---

## Fitur Utama

- **Autentikasi & Profil**: Register, Login, Logout, Forgot/Reset Password, edit profil & foto avatar.
- **Dashboard Adaptif**: Ringkasan saldo kas grup, kewajiban & piutang split pribadi, grafik pengeluaran 6 bulan terakhir, breakdown kategori (Chart.js), grup terbaru, dan aktivitas terbaru.
- **Manajemen Grup Fleksibel**:
  - Jenis grup: *Split Bill*, *Circle*, *Committee (Kepanitiaan)*, *Trip*, *Personal*, *Custom*.
  - Mode keuangan: *Mode Split Bill*, *Mode Kas & Bendahara*, *Mode Fleksibel (Hybrid)*.
  - Durasi jangka panjang (*ongoing*) atau sementara (*temporary*) lengkap dengan fitur arsip (*read-only*).
  - Gabung grup dengan **Kode Undangan** (`SW-XXXXXX`) maupun tautan undangan khusus email/role.
- **Manajemen Keuangan & Kas**:
  - Multi-akun kas per grup (`cash_accounts`), saldo awal, pemasukan (`income`), kontribusi (`contribution`), pengeluaran (`expense`), dan penyesuaian saldo ber-alasan (`adjustment`).
  - Buku besar mutasi kas (`cash_movements`) dengan `balance_before` dan `balance_after` serta penguncian baris (`lockForUpdate`) untuk mencegah *race condition* atau saldo minus ilegal.
  - Pengeluaran `pending` tidak mengurangi saldo kas aktual sebelum disetujui.
  - Koreksi transaksi final melalui **Reversal** (jurnal balik otomatis).
- **Split Bill (4 Metode)**:
  - *Equal*, *Custom Amount*, *Percentage (%)*, dan *Share Based* dengan pembulatan deterministik (*Largest Remainder Method*).
  - Pelacakan utang-piutang bersih ("Siapa Berutang ke Siapa") dan pencatatan pelunasan penuh/cicilan (`payments`).
- **Reimbursement Kepanitiaan**:
  - Pengajuan belanja uang pribadi + lampiran bukti di penyimpanan privat.
  - Pemisahan tegas antara **Verifikasi/Approval Bendahara** dan **Pembayaran/Pencairan Dana (Payout)** sehingga mencegah pembayaran ganda.
- **Riwayat Transaksi, Laporan & Notifikasi**:
  - Pencarian & multi-filter AJAX (*tanggal, kategori, jenis, status, anggota*) dengan pagination.
  - Visualisasi laporan keuangan (Chart.js) dan export laporan **CSV** & **PDF**.
  - Notifikasi database Laravel dengan dropdown AJAX dan tanda sudah dibaca.

---

## Teknologi yang Digunakan

- **Backend**: PHP 8.5 (`^8.3`), Laravel 13 (`13.45.0`), Eloquent ORM
- **Database**: MySQL 8 (kompatibel penuh dengan `DECIMAL(15,2)` & Foreign Keys)
- **Frontend**: Blade Templates, Tailwind CSS v4 (`@tailwindcss/vite`), Vite 8, Chart.js, SweetAlert2, Vanilla ES Modules (AJAX/Fetch API)
- **Export Dokumen**: `barryvdh/laravel-dompdf` (PDF) & Streamed UTF-8 CSV
- **Pengujian & Kualitas Kode**: PHPUnit 12 Feature Tests, Laravel Pint

---

## Persyaratan Instalasi

- PHP `>= 8.3` (ekstensi `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `fileinfo`)
- Composer `>= 2.x`
- Node.js `>= 20.x` & NPM
- MySQL `8.0`

---

## Cara Menjalankan Aplikasi

1. **Salin file environment & install dependensi**
   ```bash
   cp .env.example .env
   composer install
   npm install
   ```

2. **Konfigurasi Database pada `.env`**
   Pilih salah satu konfigurasi database berikut:

   - **Opsi A — MySQL 8 (Rekomendasi Produksi / Laragon / XAMPP)**
     Buat database baru di MySQL 8 bernama `spendwise`, lalu sesuaikan kredensial pada `.env`:
     ```env
     DB_CONNECTION=mysql
     DB_HOST=127.0.0.1
     DB_PORT=3306
     DB_DATABASE=spendwise
     DB_USERNAME=root
     DB_PASSWORD=password_mysql_anda
     ```

   - **Opsi B — SQLite (Cepat & Tanpa Setup Server Database)**
     Buat file kosong `database/database.sqlite` (atau gunakan file `database.sqlite` yang sudah ada jika ingin membuka data simulasi persis seperti saat dokumentasi), lalu atur `.env`:
     ```env
     DB_CONNECTION=sqlite
     ```
     > **Catatan:** Jika Anda sudah menyalin file `database/database.sqlite` berisi data simulasi yang ada, **jangan** jalankan `php artisan migrate:fresh` karena akan menghapus seluruh isi data simulasi. Cukup jalankan `npm run build` lalu `php artisan serve`.

3. **Generate Application Key, Migrasi, Seeder & Build Asset**
   *(Lewati `php artisan migrate --seed` jika Anda sudah menggunakan file `database/database.sqlite` simulasi yang siap pakai.)*
   ```bash
   php artisan key:generate
   php artisan migrate --seed
   npm run build
   ```

4. **Jalankan Server Lokal**
   ```bash
   php artisan serve
   ```
   Akses aplikasi melalui browser di `http://127.0.0.1:8000`.

5. **Menjalankan Pengujian Otomatis**
   ```bash
   php artisan test
   ```

---

## Struktur Database Utama

1. `users` — Data akun pengguna & foto profil
2. `groups` — Informasi grup, jenis, mode keuangan, anggaran, kode undangan, status arsip
3. `group_members` — Relasi *many-to-many* anggota & role per grup (`owner`, `treasurer`, `member`)
4. `group_settings` — Konfigurasi fleksibel fitur & izin tiap grup
5. `group_invitations` — Token undangan anggota berbasis email atau tautan
6. `categories` — Kategori sistem & kategori kustom per grup
7. `cash_accounts` — Akun kas/bank/e-wallet milik grup
8. `transactions` — Tabel inti pencatatan transaksi (`income`, `expense`, `contribution`, `reimbursement`, `settlement`, `adjustment`) beserta referensi reversal
9. `transaction_participants` — Keterlibatan pengguna pada transaksi
10. `transaction_splits` — Rincian porsi split bill per anggota
11. `payments` — Riwayat penyelesaian pembayaran split bill
12. `reimbursements` — Siklus pengajuan, approval, dan payout penggantian dana pribadi
13. `cash_movements` — Buku besar mutasi kas (`balance_before`, `balance_after`)
14. `attachments` — Lampiran bukti struk/nota privat (polimorfik)
15. `activity_logs` — Jejak audit aktivitas grup
16. `notifications` — Notifikasi database Laravel (UUID)

---

## Akun & Data Simulasi Dokumentasi

Aplikasi ini didokumentasikan menggunakan 3 akun utama dan 3 grup simulasi nyata dengan skenario transaksi natural (mencakup split bill yang belum lunas, reimbursement yang disetujui namun belum dicairkan, serta pengelolaan kas aktual):

### Akun Pengguna (Password Semua Akun: `12345678`)

| Nama | Email | Password | Peran pada Grup Simulasi |
|---|---|---|---|
| **Adi Dwi kurniawan** | `adikhacili@gmail.com` | `12345678` | Pemilik Grup (*Owner*) di *Computer Science Festival*, *Momogi*, dan *Beli Ferari* |
| **Sulthan Ghalib** | `Ghalib@gmail.com` | `12345678` | Bendahara (*Treasurer*) di *Computer Science Festival*, Anggota di *Momogi* |
| **Islahul Hadi** | `IslahulHadi@gmail.com` | `12345678` | Anggota (*Member*) di *Computer Science Festival*, *Momogi*, dan *Beli Ferari* |

> Menjalankan `php artisan migrate --seed` (`DemoSeeder`) akan otomatis membuat ketiga akun di atas beserta kategori default dan ketiga grup simulasinya dengan kata sandi **`12345678`**.

### Grup Simulasi

1. **Computer Science Festival** (*Kepanitiaan* · Mode Kas & Bendahara) — Simulasi kas panitia, transaksi operasional, dan alur reimbursement (disetujui belum dibayar & sudah dibayar).
2. **Momogi** (*Circle Pertemanan* · Mode Fleksibel Hybrid) — Simulasi kas circle bersama dikombinasikan dengan split bill.
3. **Beli Ferari** (*Split Bill* · Mode Split Bill) — Simulasi pembagian tagihan patungan antaranggota dan pelacakan kewajiban belum lunas.

---

## Desain Responsif (Landscape & Portrait)

Antarmuka SpendWise mengadaptasi gaya visual **Electric Lime (`#D4F542`) + Obsidian (`#111214`) Bento** ke dalam dua tata letak responsif:
- **Landscape (Desktop / Laptop / Tablet)**: Sidebar navigasi kiri permanen, grid Bento 12-kolom, tabel terstruktur penuh, dan grafik Chart.js berdampingan.
- **Portrait (Mobile / Tablet Portrait)**: Top bar ringkas dengan laci navigasi (*slide-over drawer*), bilah navigasi bawah (*bottom nav*), *horizontal scrollable tabs*, dan kartu daftar mobile ramah sentuhan.
