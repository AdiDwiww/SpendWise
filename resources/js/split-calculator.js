function formatIDR(amount) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(amount || 0);
}

const TYPE_COPY = {
    expense: {
        detailHeading: 'Detail Pengeluaran',
        detailSubtitle: 'Catat biaya atau belanja yang dikeluarkan grup maupun anggota.',
        titleLabel: 'Untuk Keperluan Apa?',
        titlePlaceholder: 'Contoh: Makan Malam Tim / Beli Perlengkapan',
        attachmentsLabel: 'Bukti Struk / Nota (Opsional)',
        fundingHeading: 'Sumber Dana',
        cashLabel: 'Ambil dari Akun Kas',
        payerLabel: 'Siapa yang Membayar?',
        submitLabel: 'Simpan Pengeluaran →',
        categoryFilter: 'expense',
    },
    income: {
        detailHeading: 'Detail Pemasukan Kas',
        detailSubtitle: 'Catat dana masuk seperti dana awal, sponsorship, donasi, atau anggaran kegiatan.',
        titleLabel: 'Sumber / Keterangan Pemasukan',
        titlePlaceholder: 'Contoh: Dana Sponsorship / Dana Kas dari Kampus',
        attachmentsLabel: 'Bukti Transfer / Tanda Terima (Opsional)',
        fundingHeading: 'Tujuan Akun Kas Masuk',
        cashLabel: 'Masuk ke Akun Kas',
        payerLabel: 'Diterima Dari',
        submitLabel: 'Simpan Pemasukan →',
        categoryFilter: 'income',
    },
    contribution: {
        detailHeading: 'Detail Kontribusi / Iuran Anggota',
        detailSubtitle: 'Catat setoran iuran atau patungan kas yang disetorkan oleh anggota ke kas grup.',
        titleLabel: 'Keterangan Kontribusi',
        titlePlaceholder: 'Contoh: Iuran Kas Bulan Desember / Setoran Trip',
        attachmentsLabel: 'Bukti Transfer Iuran (Opsional)',
        fundingHeading: 'Penyetor & Akun Kas Tujuan',
        cashLabel: 'Masuk ke Akun Kas',
        payerLabel: 'Disetor Oleh Anggota',
        submitLabel: 'Simpan Kontribusi →',
        categoryFilter: 'income',
    },
    adjustment: {
        detailHeading: 'Detail Penyesuaian Saldo (Audit)',
        detailSubtitle: 'Koreksi saldo kas jika ada selisih hitung fisik atau biaya admin bank (wajib alasan).',
        titleLabel: 'Judul Penyesuaian',
        titlePlaceholder: 'Contoh: Koreksi Selisih Hitung Kas Fisik',
        attachmentsLabel: 'Bukti Pendukung Audit (Opsional)',
        fundingHeading: 'Akun Kas yang Disesuaikan',
        cashLabel: 'Pilih Akun Kas',
        payerLabel: 'Dicatat Oleh',
        submitLabel: 'Simpan Penyesuaian →',
        categoryFilter: 'all',
    },
};

function computeAndRenderSplits(splitBox, splitMethodSelect, total) {
    if (!splitBox || !splitMethodSelect) {
        return;
    }

    const method = splitMethodSelect.value;
    const rows = Array.from(splitBox.querySelectorAll('[data-split-row]'));
    const splitSummaryBanner = splitBox.querySelector('[data-split-summary-banner]');

    const activeRows = rows.filter((row) => {
        const cb = row.querySelector('[data-split-check]');
        return cb && cb.checked;
    });

    rows.forEach((row) => {
        const cb = row.querySelector('[data-split-check]');
        const valInput = row.querySelector('[data-split-value]');
        const previewEl = row.querySelector('[data-split-preview]');
        const unitEl = row.querySelector('[data-split-unit]');

        const checked = cb && cb.checked;

        if (valInput) {
            valInput.disabled = !checked || method === 'equal' || method === 'none';
            valInput.classList.toggle('hidden', method === 'equal' || method === 'none');
        }

        if (unitEl) {
            unitEl.classList.toggle('hidden', method === 'equal' || method === 'none');
            if (method === 'percentage') unitEl.textContent = '%';
            else if (method === 'shares') unitEl.textContent = 'bagian';
            else if (method === 'custom') unitEl.textContent = 'Rp';
        }

        if (!checked && previewEl) {
            previewEl.textContent = 'Rp 0';
        }
    });

    if (method === 'none' || activeRows.length === 0 || total <= 0) {
        if (splitSummaryBanner) {
            splitSummaryBanner.textContent =
                activeRows.length === 0
                    ? 'Pilih minimal satu anggota untuk pembagian.'
                    : 'Masukkan nominal tagihan untuk melihat pratinjau pembagian.';
            splitSummaryBanner.dataset.valid = '1';
        }
        return;
    }

    const totalCents = Math.round(total * 100);
    let allocatedCents = new Array(activeRows.length).fill(0);
    let statusText = '';
    let isValid = true;

    if (method === 'equal') {
        const base = Math.floor(totalCents / activeRows.length);
        const rem = totalCents % activeRows.length;
        allocatedCents = activeRows.map((_, idx) => base + (idx < rem ? 1 : 0));
        statusText = `Dibagi rata ke ${activeRows.length} anggota (${formatIDR(total / activeRows.length)}/orang).`;
    } else if (method === 'custom') {
        let sum = 0;
        allocatedCents = activeRows.map((row) => {
            const v = parseFloat(row.querySelector('[data-split-value]')?.value) || 0;
            const c = Math.round(v * 100);
            sum += c;
            return c;
        });
        const diff = totalCents - sum;
        if (diff === 0) {
            statusText = 'Total nominal kustom cocok 100% dengan total transaksi.';
        } else {
            isValid = false;
            statusText = `Selisih pembagian: ${formatIDR(Math.abs(diff) / 100)} (${diff > 0 ? 'kurang' : 'lebih'}).`;
        }
    } else if (method === 'percentage') {
        const weights = activeRows.map((row) => parseFloat(row.querySelector('[data-split-value]')?.value) || 0);
        const sumPct = weights.reduce((a, b) => a + b, 0);
        if (Math.abs(sumPct - 100) <= 0.01) {
            allocatedCents = weights.map((w) => Math.round((totalCents * w) / 100));
            statusText = 'Total persentase tepat 100%.';
        } else {
            isValid = false;
            allocatedCents = weights.map((w) => Math.round((totalCents * w) / 100));
            statusText = `Total persentase saat ini ${sumPct.toFixed(1)}% (harus 100%).`;
        }
    } else if (method === 'shares') {
        const weights = activeRows.map((row) => parseFloat(row.querySelector('[data-split-value]')?.value) || 0);
        const sumShares = weights.reduce((a, b) => a + b, 0);
        if (sumShares > 0) {
            allocatedCents = weights.map((w) => Math.round((totalCents * w) / sumShares));
            statusText = `Total ${sumShares} bagian dihitung proporsional.`;
        } else {
            isValid = false;
            statusText = 'Masukkan minimal 1 bagian (share) > 0.';
        }
    }

    activeRows.forEach((row, idx) => {
        const previewEl = row.querySelector('[data-split-preview]');
        if (previewEl) {
            previewEl.textContent = formatIDR((allocatedCents[idx] || 0) / 100);
        }
    });

    if (splitSummaryBanner) {
        splitSummaryBanner.textContent = statusText;
        splitSummaryBanner.classList.toggle('bg-lime-100', isValid);
        splitSummaryBanner.classList.toggle('text-neutral-900', isValid);
        splitSummaryBanner.classList.toggle('bg-rose-100', !isValid);
        splitSummaryBanner.classList.toggle('text-rose-800', !isValid);
    }
}

function initIntentModeSwitchers() {
    document.querySelectorAll('[data-intent-switcher]').forEach((switcher) => {
        const buttons = switcher.querySelectorAll('[data-switch-target]');
        const panels = document.querySelectorAll('[data-intent-panel]');

        buttons.forEach((btn) => {
            btn.addEventListener('click', () => {
                const target = btn.dataset.switchTarget;
                buttons.forEach((b) => {
                    const active = b.dataset.switchTarget === target;
                    b.classList.toggle('bg-[#111214]', active);
                    b.classList.toggle('text-white', active);
                    b.classList.toggle('bg-transparent', !active);
                    b.classList.toggle('text-neutral-600', !active);
                });
                panels.forEach((panel) => {
                    panel.classList.toggle('hidden', panel.dataset.intentPanel !== target);
                });
            });
        });
    });
}

function initExistingSplitForm() {
    const form = document.querySelector('[data-existing-split-form]');
    if (!form) {
        return;
    }

    const radios = form.querySelectorAll('input[name="transaction_id"][type="radio"]');
    const splitMethodSelect = form.querySelector('[name="split_method"]');
    const splitBox = form.querySelector('[data-split-participants-box]');

    function getSelectedAmount() {
        const selected = Array.from(radios).find((r) => r.checked);
        return selected ? parseFloat(selected.dataset.amount || '0') || 0 : 0;
    }

    function refresh() {
        if (splitBox) {
            splitBox.classList.toggle('hidden', !splitMethodSelect || splitMethodSelect.value === 'none');
        }
        computeAndRenderSplits(splitBox, splitMethodSelect, getSelectedAmount());
    }

    radios.forEach((r) => r.addEventListener('change', refresh));
    if (splitMethodSelect) splitMethodSelect.addEventListener('change', refresh);
    if (splitBox) {
        splitBox.addEventListener('change', refresh);
        splitBox.addEventListener('input', refresh);
    }

    refresh();
}

export function initSplitCalculator() {
    initIntentModeSwitchers();
    initExistingSplitForm();

    const form = document.querySelector('[data-transaction-form]');
    if (!form) {
        return;
    }

    const typeRadios = form.querySelectorAll('input[name="type"][type="radio"]');
    const typeSelect = form.querySelector('select[name="type"]');
    const typeHidden = form.querySelector('input[name="type"][type="hidden"]');
    const amountInput = form.querySelector('[name="amount"]');
    const titleInput = form.querySelector('[name="title"]');
    const categorySelect = form.querySelector('[name="category_id"]');
    const fundingSelect = form.querySelector('[name="funding_source"]');
    const splitMethodSelect = form.querySelector('[name="split_method"]');

    const expenseSections = form.querySelectorAll('[data-expense-only]');
    const cashSection = form.querySelector('[data-cash-account-section]');
    const adjustmentSection = form.querySelector('[data-adjustment-only]');
    const categorySection = form.querySelector('[data-category-section]');
    const payerSection = form.querySelector('[data-payer-section]');
    const reimburseSection = form.querySelector('[data-reimburse-section]');
    const splitBox = form.querySelector('[data-split-participants-box]');

    const detailHeadingEl = form.querySelector('[data-detail-heading]');
    const detailSubtitleEl = form.querySelector('[data-detail-subtitle]');
    const titleLabelEl = form.querySelector('[data-title-label]');
    const attachmentsLabelEl = form.querySelector('[data-attachments-label]');
    const fundingHeadingEl = form.querySelector('[data-funding-heading]');
    const cashLabelEl = form.querySelector('[data-cash-label]');
    const payerLabelEl = form.querySelector('[data-payer-label]');
    const submitLabelEl = form.querySelector('[data-submit-label]');
    const reimburseCheckbox = form.querySelector('input[name="request_reimbursement"][type="checkbox"]');
    const reimburseHidden = form.querySelector('input[name="request_reimbursement"][type="hidden"][value="1"]');

    function getCurrentType() {
        if (typeRadios.length > 0) {
            const checked = Array.from(typeRadios).find((r) => r.checked);
            return checked ? checked.value : 'expense';
        }
        if (typeSelect) return typeSelect.value;
        if (typeHidden) return typeHidden.value;
        return 'expense';
    }

    function applyTypeCopy(type, funding) {
        const isReimbMode =
            type === 'expense' &&
            funding === 'personal_money' &&
            ((reimburseCheckbox && reimburseCheckbox.checked) || Boolean(reimburseHidden));

        const copy = isReimbMode
            ? {
                  detailHeading: 'Detail Pengajuan Reimbursement',
                  detailSubtitle: 'Isi rincian pembelian yang menggunakan dana pribadi Anda untuk diganti dari kas grup.',
                  titleLabel: 'Barang / Keperluan yang Dibeli',
                  titlePlaceholder: 'Contoh: Pembelian Banner & Perlengkapan Lomba',
                  attachmentsLabel: 'Bukti Pembayaran / Struk (Disarankan)',
                  fundingHeading: 'Pengaju Penggantian Dana',
                  cashLabel: 'Akun Kas',
                  payerLabel: 'Dana Pribadi Milik (Pengaju)',
                  submitLabel: 'Kirim Pengajuan Reimbursement →',
                  categoryFilter: 'expense',
              }
            : TYPE_COPY[type] || TYPE_COPY.expense;

        if (detailHeadingEl) detailHeadingEl.textContent = copy.detailHeading;
        if (detailSubtitleEl) detailSubtitleEl.textContent = copy.detailSubtitle;
        if (titleLabelEl) titleLabelEl.textContent = copy.titleLabel;
        if (titleInput) titleInput.placeholder = copy.titlePlaceholder;
        if (attachmentsLabelEl) attachmentsLabelEl.textContent = copy.attachmentsLabel;
        if (fundingHeadingEl) fundingHeadingEl.textContent = copy.fundingHeading;
        if (cashLabelEl) cashLabelEl.textContent = copy.cashLabel;
        if (payerLabelEl) payerLabelEl.textContent = copy.payerLabel;
        if (submitLabelEl) submitLabelEl.textContent = copy.submitLabel;

        if (categorySelect) {
            const allowed = copy.categoryFilter;
            Array.from(categorySelect.options).forEach((opt) => {
                if (!opt.value) {
                    opt.hidden = false;
                    opt.disabled = false;
                    return;
                }
                const optType = opt.dataset.catType || 'both';
                const show = allowed === 'all' || optType === 'both' || optType === allowed;
                opt.hidden = !show;
                opt.disabled = !show;
            });

            const selectedOpt = categorySelect.options[categorySelect.selectedIndex];
            if (selectedOpt && selectedOpt.disabled) {
                categorySelect.value = '';
            }
        }
    }

    function syncVisibility() {
        const type = getCurrentType();
        const isExpense = type === 'expense';
        const isContribution = type === 'contribution';
        const isAdjustment = type === 'adjustment';

        const funding = fundingSelect
            ? fundingSelect.value
            : form.querySelector('input[name="funding_source"]')?.value || 'personal_money';

        applyTypeCopy(type, funding);

        expenseSections.forEach((el) => el.classList.toggle('hidden', !isExpense));
        if (adjustmentSection) adjustmentSection.classList.toggle('hidden', !isAdjustment);
        if (categorySection) categorySection.classList.toggle('hidden', isAdjustment);

        const usesCash = !isExpense || funding === 'group_cash';

        if (cashSection) cashSection.classList.toggle('hidden', !usesCash);
        if (payerSection) {
            const showPayer = isContribution || (isExpense && funding !== 'group_cash');
            payerSection.classList.toggle('hidden', !showPayer);
        }
        if (reimburseSection) reimburseSection.classList.toggle('hidden', !isExpense || funding !== 'personal_money');

        const splitMethod = splitMethodSelect ? splitMethodSelect.value : 'none';
        if (splitBox) splitBox.classList.toggle('hidden', !isExpense || splitMethod === 'none');

        computeAndRenderSplits(splitBox, splitMethodSelect, parseFloat(amountInput?.value) || 0);
    }

    typeRadios.forEach((radio) => {
        radio.addEventListener('change', syncVisibility);
    });

    [typeSelect, amountInput, fundingSelect, splitMethodSelect, reimburseCheckbox].forEach((el) => {
        if (el) {
            el.addEventListener('change', syncVisibility);
            el.addEventListener('input', () =>
                computeAndRenderSplits(splitBox, splitMethodSelect, parseFloat(amountInput?.value) || 0)
            );
        }
    });

    if (splitBox) {
        splitBox.addEventListener('change', () =>
            computeAndRenderSplits(splitBox, splitMethodSelect, parseFloat(amountInput?.value) || 0)
        );
        splitBox.addEventListener('input', () =>
            computeAndRenderSplits(splitBox, splitMethodSelect, parseFloat(amountInput?.value) || 0)
        );
    }

    syncVisibility();
}
