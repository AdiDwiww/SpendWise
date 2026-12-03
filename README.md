# SpendWise — Shared Expense & Financial Management Platform

[![Laravel 13](https://img.shields.io/badge/Laravel-13.x-FF2D20?style=flat-square&logo=laravel&logoColor=white)](https://laravel.com)
[![PHP 8.3+](https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=flat-square&logo=php&logoColor=white)](https://www.php.net)
[![Tailwind CSS v4](https://img.shields.io/badge/Tailwind_CSS-v4-06B6D4?style=flat-square&logo=tailwindcss&logoColor=white)](https://tailwindcss.com)
[![Chart.js](https://img.shields.io/badge/Chart.js-4.6-FF6384?style=flat-square&logo=chartdotjs&logoColor=white)](https://www.chartjs.org)
[![DomPDF](https://img.shields.io/badge/Export-DomPDF_%26_CSV-111214?style=flat-square)](https://github.com/barryvdh/laravel-dompdf)

**SpendWise** adalah platform manajemen keuangan bersama berbasis **Laravel 13** yang dirancang untuk mencatat, mengelola, membagi tagihan (*split bill*), memantau kas, mengontrol *reimbursement*, dan mengaudit laporan keuangan grup secara transparan. Antarmuka aplikasi mendukung penuh tampilan **Landscape (Desktop/Laptop/Tablet)** maupun **Portrait (Mobile)** dalam desain visual **Electric Lime (`#D4F542`) + Obsidian (`#111214`) Bento**.

---

## Latar Belakang & Manfaat

Pengelolaan keuangan bersama—mulai dari sekadar patungan makan (*split bill*), kas teman *circle* atau kos, perjalanan liburan, hingga dana kepanitiaan kampus—sering kali berantakan karena hanya dicatat di chat grup atau *spreadsheet* terpisah. Akibatnya, sulit melacak siapa yang berutang, berapa saldo kas aktual yang benar-benar tersedia, pengeluaran mana yang masih menunggu persetujuan, dan dana pribadi siapa yang belum diganti (*reimbursement*).

- **Bagi Anggota & Circle Pertemanan:** Mencatat patungan dengan 4 metode pembagian otomatis, memantau posisi utang-piutang bersih ("Siapa Berutang ke Siapa"), serta mengonversi transaksi pribadi yang sudah tercatat menjadi *split bill* atau pengajuan *reimbursement* kapan saja.
- **Bagi Bendahara & Panitia Kegiatan:** Memisahkan transaksi *pending* dari saldo kas aktual, memverifikasi bukti nota privat sebelum menyetujui pengeluaran, serta memisahkan tahap **Persetujuan (Approval)** dan **Pencairan Dana (Payout)** agar tidak terjadi pembayaran ganda.
- **Bagi Pemilik Grup & Auditor:** Mengelola hak akses berbasis peran (*Owner*, *Treasurer*, *Member*), meninjau buku besar mutasi kas (*append-only cash movements*), membatalkan transaksi final melalui *reversal* tanpa menghapus jejak audit, serta mengunduh laporan PDF dan CSV siap cetak.

---

## Daftar Fitur Utama

1. **Autentikasi, Profil & Pengelolaan Avatar**
   - Registrasi, Login, Logout, serta Forgot/Reset Password dengan validasi `FormRequest`.
   - Kelola profil pengguna (`ProfileController`) dilengkapi **pratinjau foto avatar sebelum simpan**, kompresi gambar di sisi klien (`resources/js/image-preview.js`), serta fitur **hapus foto profil**.
   - Penyimpanan file avatar dan foto grup di disk privat yang disajikan melalui `MediaController`.
2. **Manajemen Grup Fleksibel & RBAC Per Grup**
   - Mendukung 6 tipe grup (`SplitBill`, `Circle`, `Committee`, `Trip`, `Personal`, `Custom`) dan 3 mode keuangan (`SplitOnly`, `CashTreasury`, `Hybrid`) dengan durasi *ongoing* atau *temporary*.
   - Pengaturan grup granular (`GroupSettingController`), arsip *read-only* (`EnsureGroupActive`), manajemen anggota & ubah peran (`Owner`, `Treasurer`, `Member`), serta gabung grup lewat **Kode Undangan (`SW-XXXXXX`)** atau tautan token undangan.
3. **Multi-Akun Kas & Buku Besar Mutasi Audit**
   - Mendukung banyak akun kas per grup (`cash_accounts`: kas tunai, rekening bank, maupun e-wallet) lengkap dengan saldo awal, pemasukan (`income`), kontribusi anggota (`contribution`), dan penyesuaian saldo (`adjustment`).
   - Setiap perubahan saldo kas dicatat ke tabel mutasi *append-only* (`cash_movements`) yang menyimpan `balance_before` dan `balance_after` serta penguncian baris (`lockForUpdate`) untuk mencegah *race condition* dan saldo minus ilegal.
4. **Split Bill 4 Metode, Pelunasan Parsial & Konversi Transaksi**
   - Mendukung metode pembagian **Equal**, **Custom Amount**, **Percentage (%)**, dan **Share Based** dengan pembulatan deterministik (*Largest Remainder Method*) di `SplitCalculationService` dan pratinjau langsung di `resources/js/split-calculator.js`.
   - Pelacakan utang-piutang bersih antaranggota, pencatatan pelunasan penuh maupun cicilan parsial (`SettlementController`), serta fitur **Tambah Split Bill dari transaksi pribadi lama** yang belum di-split.
5. **Alur Reimbursement Dua Tahap (Approval vs Payout)**
   - Pengajuan *reimbursement* menggunakan uang pribadi disertai unggah bukti struk/nota di penyimpanan privat.
   - Pemisahan tegas antara tahap **Verifikasi/Persetujuan Bendahara** dan **Pencairan Dana (Payout)** dari akun kas grup, serta dukungan pengajuan *reimbursement* dari transaksi pribadi yang sudah tercatat.
6. **Transaksi Dinamis, Filter AJAX & Jurnal Balik (Reversal)**
   - Form pencatatan transaksi dinamis yang menyesuaikan kolom input sesuai jenis transaksi (*Pemasukan*, *Kontribusi*, *Pengeluaran*, *Penyesuaian Saldo*).
   - Halaman riwayat transaksi dengan pencarian & filter AJAX (*jenis, status, kategori, anggota, rentang tanggal*) serta pembatalan transaksi final lewat mekanisme **Reversal** (jurnal balik otomatis).
7. **Dashboard Adaptif, Chart.js & Notifikasi In-App**
   - Dashboard utama menampilkan total saldo kas lintas grup, kewajiban & piutang *split* pribadi, *reimbursement* belum cair, grafik pengeluaran 6 bulan terakhir (`Chart.js`), daftar grup, dan aktivitas terbaru.
   - Sistem notifikasi database Laravel dengan pembaruan dropdown *polling*/AJAX (`notifications/recent`) dan aksi *Mark as Read* (`notifications.read` & `notifications.read-all`).
8. **Laporan Keuangan Analitik, Export CSV/PDF & Desain Responsif**
   - Halaman laporan per grup (`ReportController`) dengan filter rentang tanggal, grafik pengeluaran per bulan dan proporsi per kategori, serta export **CSV UTF-8** dan **PDF (`barryvdh/laravel-dompdf`)**.
   - Tata letak adaptif **Landscape** (sidebar permanen & Bento grid) dan **Portrait Mobile** (top bar ringkas, laci navigasi, bilah bawah, dan kartu responsif).

---

## Tangkapan Layar Aplikasi

| Halaman Utama (Landing Page) | Halaman Login |
| :---: | :---: |
| ![Landing Page SpendWise](docs/screenshots/landing.png) | ![Login SpendWise](docs/screenshots/login.png) |

| Dashboard Keuangan (Landscape) | Dashboard Keuangan (Portrait Mobile) |
| :---: | :---: |
| ![Dashboard Landscape SpendWise](docs/screenshots/dashboard.png) | ![Dashboard Portrait Mobile SpendWise](docs/screenshots/mobile-dashboard.png) |

| Daftar Grup Saya | Detail Grup Kepanitiaan |
| :---: | :---: |
| ![Daftar Grup SpendWise](docs/screenshots/groups.png) | ![Detail Grup SpendWise](docs/screenshots/group-detail.png) |

| Riwayat Transaksi & Filter | Split Bill & Penyelesaian Utang |
| :---: | :---: |
| ![Riwayat Transaksi SpendWise](docs/screenshots/transactions.png) | ![Split Bill SpendWise](docs/screenshots/splits.png) |

| Manajemen Reimbursement Dua Tahap | Laporan Analitik & Export CSV/PDF |
| :---: | :---: |
| ![Reimbursement SpendWise](docs/screenshots/reimbursements.png) | ![Laporan Analitik SpendWise](docs/screenshots/reports.png) |

---

## Teknologi yang Digunakan

| Lapisan | Teknologi / Paket | Versi |
|---|---|---|
| **Bahasa & Runtime** | PHP | `^8.3` |
| **Framework Backend** | Laravel Framework (`laravel/framework`) | `^13.17` |
| **Database** | MySQL 8 & SQLite (Eloquent ORM + `DECIMAL(15,2)`) | Built-in |
| **CSS & UI Framework** | Tailwind CSS + `@tailwindcss/vite` | `^4.0.0` |
| **Build Tool Frontend** | Vite (`laravel-vite-plugin` + `vite`) | `^3.1` / `^8.0.0` |
| **Visualisasi Grafik** | Chart.js (`chart.js`) | `^4.6.2` |
| **Interaksi & Dialog** | SweetAlert2 (`sweetalert2`) + Vanilla ES Modules | `^11.26.26` |
| **Export Dokumen** | DomPDF (`barryvdh/laravel-dompdf`) & Streamed CSV | `^3.1` |
| **Testing & Code Quality** | PHPUnit (`phpunit/phpunit`) & Laravel Pint | `^12.5.12` / `^1.27` |

---

## Pemetaan Implementasi Materi Perkuliahan & Teknologi Tambahan

| Modul / Aspek Penilaian | Implementasi di SpendWise | Lokasi File Utama |
|---|---|---|
| **1. Routing & Controllers** | Route group `guest` & `auth`, prefix `/groups/{group}` dengan *Route Model Binding* (`slug` via `Group::getRouteKeyName()`), named routes terstruktur (`groups.*`, `transactions.*`, `splits.*`, `reimbursements.*`, `cash.*`, `reports.*`), serta pemisahan controller per domain | [routes/web.php](routes/web.php), [Group.php](app/Models/Group.php), [GroupController.php](app/Http/Controllers/GroupController.php), [TransactionController.php](app/Http/Controllers/TransactionController.php), [ReportController.php](app/Http/Controllers/ReportController.php) |
| **2. Blade Templating** | Template inheritance (`@yield`, `@section`, `@stack` pada `layouts/app` & `layouts/guest`), partials AJAX (`groups/partials/list`, `transactions/partials/list`, `split-participants`), serta Anonymous Blade Components dengan `@props` (`<x-bento-card>`, `<x-group-header>`, `<x-radial-gauge>`, `<x-progress-capsule>`, `<x-avatar>`, `<x-avatar-stack>`, `<x-status-pill>`, `<x-empty-state>`, `<x-brand-logo>`) | [layouts/app.blade.php](resources/views/layouts/app.blade.php), [layouts/guest.blade.php](resources/views/layouts/guest.blade.php), [resources/views/components/](resources/views/components), [groups/partials/list.blade.php](resources/views/groups/partials/list.blade.php), [transactions/partials/list.blade.php](resources/views/transactions/partials/list.blade.php) |
| **3. HTTP Request & Response** | Typed input helpers (`query()`, `string()`, `boolean()`, `only()`), deteksi `$request->ajax()` & `$request->expectsJson()`, `RedirectResponse` dengan `redirect()->intended()` & flash session, `JsonResponse` notifikasi & guard arsip, `StreamedResponse` CSV (`response()->streamDownload()` + UTF-8 BOM) dan streaming media (`Storage::disk(...)->response()`), PDF download (`Pdf::loadView()->download()`), serta konfigurasi `shouldRenderJsonWhen()` di `bootstrap/app.php` | [TransactionController.php](app/Http/Controllers/TransactionController.php), [ReportController.php](app/Http/Controllers/ReportController.php), [MediaController.php](app/Http/Controllers/MediaController.php), [NotificationController.php](app/Http/Controllers/NotificationController.php), [bootstrap/app.php](bootstrap/app.php) |
| **4. Database, QB & Eloquent** | 8 migrasi berelasi dengan `DECIMAL(15,2)` & foreign keys, `Model::preventSilentlyDiscardingAttributes()`, 14 PHP Backed Enums di `casts()`, `SoftDeletes` pada `Group`, Local Scopes (`scopeForGroup`, `scopeCountableExpenses`, `scopeCountableIncomes`), Relasi 1-1 (`GroupSetting`, `Reimbursement`), 1-N (`cashAccounts`, `transactions`), N-N (`belongsToMany` melalui `group_members`), Polymorphic (`morphMany`/`morphTo` untuk `Attachment` & `ActivityLog`), Query Builder (`whereDate`, `selectRaw`, `withCount`, `paginate()->withQueryString()`), serta `DB::transaction()` + `lockForUpdate()` untuk konsistensi saldo | [database/migrations/](database/migrations), [app/Models/](app/Models), [app/Enums/](app/Enums), [AppServiceProvider.php](app/Providers/AppServiceProvider.php), [LedgerService.php](app/Services/LedgerService.php), [ReportService.php](app/Services/ReportService.php) |
| **5. Full CRUD, Form Request & Service** | Form Request tervalidasi per fitur (`StoreGroupRequest`, `UpdateGroupRequest`, `UpdateGroupSettingsRequest`, `StoreTransactionRequest` dengan `withValidator()`, `StoreSettlementRequest`, `PayReimbursementRequest`, `StoreCashAccountRequest`, `ProfileUpdateRequest`) dipadukan dengan Service Layer domain-spesifik (`GroupService`, `TransactionService`, `SplitCalculationService`, `ReimbursementService`, `LedgerService`, `ReportService`, `ActivityLogger`) | [app/Http/Requests/](app/Http/Requests), [TransactionService.php](app/Services/TransactionService.php), [GroupService.php](app/Services/GroupService.php), [ReimbursementService.php](app/Services/ReimbursementService.php), [SplitCalculationService.php](app/Services/SplitCalculationService.php), [ActivityLogger.php](app/Services/ActivityLogger.php) |
| **6. Authentication** | Autentikasi Blade lengkap: Register (`RegisterController` + `RegisterRequest`), Login (`Auth::attempt`, `$request->session()->regenerate()`, `remember`), Logout (`session()->invalidate()`, `regenerateToken()`), Forgot/Reset Password (`PasswordResetController`), serta kelola profil & ganti kata sandi (`ProfileController` dengan validasi `current_password` & `Password::min(8)`) | [app/Http/Controllers/Auth/](app/Http/Controllers/Auth), [ProfileController.php](app/Http/Controllers/ProfileController.php), [app/Http/Requests/Auth/](app/Http/Requests/Auth), [ProfileUpdateRequest.php](app/Http/Requests/ProfileUpdateRequest.php) |
| **7. Authorization & Middleware** | 4 Policy terdaftar di `AppServiceProvider` (`GroupPolicy`, `TransactionPolicy`, `ReimbursementPolicy`, `CashAccountPolicy`) dipanggil melalui `Gate::authorize(...)` di tiap aksi controller, serta 2 Custom Middleware beralias di `bootstrap/app.php`: `group.member` (`EnsureGroupMember` dengan `View::share('currentGroupRole', $role)`) dan `group.active` (`EnsureGroupActive` untuk mode arsip *read-only*) | [app/Policies/](app/Policies), [EnsureGroupMember.php](app/Http/Middleware/EnsureGroupMember.php), [EnsureGroupActive.php](app/Http/Middleware/EnsureGroupActive.php), [AppServiceProvider.php](app/Providers/AppServiceProvider.php), [bootstrap/app.php](bootstrap/app.php) |
| **8. File & Storage** | Disk `public` untuk foto profil (`avatars`) dan foto grup (`group-photos`) dengan penghapusan file lama saat ganti/hapus serta pratinjau & kompresi di klien (`image-preview.js`), dan disk `local` privat untuk bukti lampiran transaksi & *reimbursement* (`attachments/group-{id}`) yang disajikan hanya untuk anggota grup via `MediaController` | [ProfileController.php](app/Http/Controllers/ProfileController.php), [GroupController.php](app/Http/Controllers/GroupController.php), [TransactionService.php](app/Services/TransactionService.php), [MediaController.php](app/Http/Controllers/MediaController.php), [image-preview.js](resources/js/image-preview.js) |
| **9. Ajax & Interaksi JSON / Partial** | Live search, multi-filter, dan pagination tanpa reload via **Fetch API** (`X-Requested-With: XMLHttpRequest` + `window.history.replaceState` merender partial view pada `GroupController` & `TransactionController`), dropdown notifikasi AJAX (`notifications/recent`, `markAsRead`, `markAllAsRead` dengan `JsonResponse`), serta kalkulator *split bill* interaktif | [resources/js/app.js](resources/js/app.js), [resources/js/notifications.js](resources/js/notifications.js), [resources/js/split-calculator.js](resources/js/split-calculator.js), [GroupController.php](app/Http/Controllers/GroupController.php), [TransactionController.php](app/Http/Controllers/TransactionController.php), [NotificationController.php](app/Http/Controllers/NotificationController.php) |
| **10. Teknologi Tambahan (Luar Kelas)** | *Largest Remainder Method* untuk pembulatan presisi *split bill*, jurnal balik audit (**Reversal**) & buku besar *append-only* (`CashMovement`), grafik **Chart.js** (`charts.js`), dialog **SweetAlert2**, export **PDF (`barryvdh/laravel-dompdf`)** & **CSV UTF-8 BOM**, notifikasi database Laravel (UUID), serta UI **Tailwind CSS v4** responsif Landscape/Portrait | [SplitCalculationService.php](app/Services/SplitCalculationService.php), [TransactionService.php](app/Services/TransactionService.php), [app/Notifications/](app/Notifications), [charts.js](resources/js/charts.js), [reports/pdf.blade.php](resources/views/reports/pdf.blade.php) |

---

## Panduan Instalasi & Menjalankan Lokal

```bash
# 1. Clone repository
git clone https://github.com/AdiDwiww/SpendWise.git
cd SpendWise

# 2. Instal dependensi PHP & JavaScript
composer install
npm install

# 3. Salin file environment & generate application key
cp .env.example .env
php artisan key:generate
```

### 4. Konfigurasi Database pada `.env`

Pilih salah satu konfigurasi database berikut:

- **Opsi A — SQLite (Tercepat, Tanpa Setup Server Database)**
  Buat file kosong `database/database.sqlite`, lalu atur `.env`:
  ```bash
  php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
  ```
  ```env
  DB_CONNECTION=sqlite
  ```

- **Opsi B — MySQL 8 (Laragon / XAMPP / Produksi)**
  Buat database kosong bernama `spendwise` di MySQL 8, lalu sesuaikan `.env`:
  ```env
  DB_CONNECTION=mysql
  DB_HOST=127.0.0.1
  DB_PORT=3306
  DB_DATABASE=spendwise
  DB_USERNAME=root
  DB_PASSWORD=password_mysql_anda
  ```

### 5. Migrasi, Seeder Simulasi, Build Asset & Jalankan Server

```bash
# Jalankan migrasi sekaligus isi data & media simulasi lengkap
php artisan migrate:fresh --seed

# Build aset frontend (Tailwind CSS v4 + Vite)
npm run build

# Jalankan server lokal
php artisan serve
```

> **Catatan:**
> - Perintah `php artisan migrate:fresh --seed` otomatis mengisi **3 akun simulasi (`12345678`)**, **3 grup**, **21 transaksi**, foto profil, foto grup, serta lampiran bukti transaksi (lewati `migrate:fresh` jika Anda sudah memiliki data lokal sendiri).
> - `php artisan storage:link` bersifat **opsional** karena seluruh foto profil, foto grup, dan lampiran disajikan langsung melalui [`MediaController`](app/Http/Controllers/MediaController.php).

Akses aplikasi di browser melalui `http://127.0.0.1:8000` (atau `http://localhost:8000`).

---

## Akun & Data Simulasi Dokumentasi

Aplikasi ini didokumentasikan menggunakan **3 akun utama** dan **3 grup simulasi nyata** dengan skenario transaksi natural (mencakup *split bill* yang belum lunas, *reimbursement* yang disetujui namun belum dicairkan, serta mutasi kas aktual):

### Akun Pengguna (Password Semua Akun: `12345678`)

| Nama | Email | Password | Peran pada Grup Simulasi |
|---|---|---|---|
| **Adi Dwi kurniawan** | `adikhacili@gmail.com` | `12345678` | Pemilik Grup (*Owner*) di *Computer Science Festival*, *Momogi*, dan *Beli Ferari* |
| **Sulthan Ghalib** | `Ghalib@gmail.com` | `12345678` | Bendahara (*Treasurer*) di *Computer Science Festival*, Anggota di *Momogi* |
| **Islahul Hadi** | `IslahulHadi@gmail.com` | `12345678` | Anggota (*Member*) di *Computer Science Festival*, *Momogi*, dan *Beli Ferari* |

> Menjalankan `php artisan migrate --seed` (`DemoSeeder`) akan otomatis membuat kategori default, ketiga akun di atas dengan kata sandi **`12345678`**, ketiga grup simulasi beserta **21 transaksi**, foto profil, foto grup, dan lampiran bukti transaksinya.

### Grup Simulasi

1. **Computer Science Festival** (*Kepanitiaan* · Mode Kas & Bendahara) — Simulasi kas panitia (`Kas Utama`), transaksi pemasukan & pengeluaran operasional, serta alur *reimbursement* (sudah disetujui belum dibayar maupun yang sudah dicairkan).
2. **Momogi** (*Circle Pertemanan* · Mode Fleksibel Hybrid) — Simulasi gabungan kas *circle* bersama dengan pencatatan *split bill* dan pelunasan antaranggota.
3. **Beli Ferari** (*Split Bill* · Mode Split Bill) — Simulasi pembagian tagihan patungan antaranggota dan pelacakan kewajiban belum lunas.

---

## Pengujian Otomatis (Testing)

Suite pengujian PHPUnit mencakup skenario end-to-end seluruh modul utama:

- `tests/Feature/AuthTest.php` — Register, login, logout, reset password, dan pengelolaan profil/avatar.
- `tests/Feature/GroupManagementTest.php` — Pembuatan grup, gabung kode undangan, manajemen anggota, ubah peran, pengaturan grup, dan arsip *read-only*.
- `tests/Feature/SplitBillTest.php` — Kalkulasi *split bill* 4 metode (*Equal*, *Custom*, *Percentage*, *Share*), pelunasan penuh/cicilan, dan konversi transaksi lama ke *split bill*.
- `tests/Feature/ReimbursementAndCashTest.php` — Akun kas, mutasi buku besar, validasi saldo, approval pengeluaran, pemisahan approval vs *payout* reimbursement, dan *reversal*.
- `tests/Feature/AuthorizationAndSecurityTest.php` — Proteksi akses antar-grup, hak akses peran (*Owner*, *Treasurer*, *Member*), serta keamanan berkas privat.
- `tests/Feature/ReportAndNotificationTest.php` — Laporan analitik per periode, export CSV & PDF, serta notifikasi database dan aksi tandai sudah dibaca.

Jalankan seluruh pengujian otomatis:

```bash
php artisan test
```

---

## Referensi & Atribusi

- [Laravel 13 Documentation](https://laravel.com/docs) — Routing, Eloquent ORM, Migrations, Validation, Policies, Notifications.
- [Tailwind CSS v4 Documentation](https://tailwindcss.com/docs) — Utility-first CSS & responsivitas *Landscape/Portrait*.
- [Chart.js Documentation](https://www.chartjs.org/docs/latest/) — Visualisasi grafik tren pengeluaran bulanan dan proporsi kategori.
- [SweetAlert2 Documentation](https://sweetalert2.github.io/) — Dialog konfirmasi interaktif untuk aksi sensitif.
- [Laravel DomPDF](https://github.com/barryvdh/laravel-dompdf) — Pembuatan dokumen laporan keuangan PDF siap cetak.
