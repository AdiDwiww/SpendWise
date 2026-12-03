import Swal from 'sweetalert2';
import { initSpendwiseCharts } from './charts';
import { initSplitCalculator } from './split-calculator';
import { initNotificationsDropdown } from './notifications';
import { initImageUploadWidgets } from './image-preview';

window.Swal = Swal;

function initAjaxFilterContainers() {
    document.querySelectorAll('[data-ajax-filter-form]').forEach((form) => {
        const targetSelector = form.dataset.target;
        const targetEl = targetSelector ? document.querySelector(targetSelector) : null;
        if (!targetEl) return;

        let debounceTimer = null;

        async function loadFiltered(urlOverride = null) {
            const url = urlOverride || `${form.action}?${new URLSearchParams(new FormData(form)).toString()}`;
            targetEl.classList.add('opacity-60', 'pointer-events-none');

            try {
                const res = await fetch(url, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        Accept: 'text/html',
                    },
                });
                if (!res.ok) return;
                targetEl.innerHTML = await res.text();
                window.history.replaceState({}, '', url);
                bindPaginationLinks();
            } finally {
                targetEl.classList.remove('opacity-60', 'pointer-events-none');
            }
        }

        function bindPaginationLinks() {
            targetEl.querySelectorAll('.pagination a, nav[aria-label] a').forEach((link) => {
                link.addEventListener('click', (e) => {
                    e.preventDefault();
                    loadFiltered(link.href);
                });
            });
        }

        form.addEventListener('submit', (e) => {
            e.preventDefault();
            loadFiltered();
        });

        form.querySelectorAll('input, select').forEach((input) => {
            input.addEventListener('input', () => {
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(() => loadFiltered(), 280);
            });
            input.addEventListener('change', () => {
                clearTimeout(debounceTimer);
                loadFiltered();
            });
        });

        bindPaginationLinks();
    });
}

function initSwalActions() {
    // Flash toasts
    const flashEl = document.querySelector('[data-flash-messages]');
    if (flashEl) {
        const success = flashEl.dataset.success;
        const error = flashEl.dataset.error;

        if (success) {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: success,
                showConfirmButton: false,
                timer: 3600,
                timerProgressBar: true,
                background: '#111214',
                color: '#FFFFFF',
                iconColor: '#D4F542',
            });
        }

        if (error) {
            Swal.fire({
                icon: 'error',
                title: 'Perhatian',
                text: error,
                confirmButtonColor: '#111214',
            });
        }
    }

    // Confirmation forms
    document.addEventListener('submit', async (e) => {
        const form = e.target;
        if (!(form instanceof HTMLFormElement)) return;

        const confirmText = form.dataset.confirm;
        const promptReason = form.dataset.promptReason;

        if (confirmText && form.dataset.confirmed !== '1') {
            e.preventDefault();
            const result = await Swal.fire({
                title: form.dataset.confirmTitle || 'Konfirmasi Aksi',
                text: confirmText,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#111214',
                cancelButtonColor: '#6B7280',
                confirmButtonText: form.dataset.confirmButton || 'Ya, Lanjutkan',
                cancelButtonText: 'Batal',
            });

            if (result.isConfirmed) {
                form.dataset.confirmed = '1';
                form.submit();
            }
            return;
        }

        if (promptReason && form.dataset.confirmed !== '1') {
            e.preventDefault();
            const result = await Swal.fire({
                title: form.dataset.promptTitle || 'Masukkan Alasan',
                input: 'textarea',
                inputLabel: promptReason,
                inputPlaceholder: 'Tuliskan alasan yang jelas untuk jejak audit...',
                showCancelButton: true,
                confirmButtonColor: '#111214',
                cancelButtonColor: '#6B7280',
                confirmButtonText: 'Kirim',
                cancelButtonText: 'Batal',
                inputValidator: (value) => {
                    if (!value || !value.trim()) {
                        return 'Alasan wajib diisi!';
                    }
                    return null;
                },
            });

            if (result.isConfirmed && result.value) {
                let hidden = form.querySelector('input[name="reason"]');
                if (!hidden) {
                    hidden = document.createElement('input');
                    hidden.type = 'hidden';
                    hidden.name = 'reason';
                    form.appendChild(hidden);
                }
                hidden.value = result.value.trim();
                form.dataset.confirmed = '1';
                form.submit();
            }
        }
    });
}

function initMobileDrawer() {
    const openBtn = document.querySelector('[data-drawer-open]');
    const closeBtns = document.querySelectorAll('[data-drawer-close]');
    const drawer = document.querySelector('[data-mobile-drawer]');

    if (!openBtn || !drawer) return;

    openBtn.addEventListener('click', () => {
        drawer.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    });

    closeBtns.forEach((btn) => {
        btn.addEventListener('click', () => {
            drawer.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        });
    });
}

function initCopyButtons() {
    document.querySelectorAll('[data-copy-text]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const text = btn.dataset.copyText || '';
            if (!text) return;
            try {
                await navigator.clipboard.writeText(text);
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: `Disalin: ${text}`,
                    showConfirmButton: false,
                    timer: 2000,
                    background: '#111214',
                    color: '#FFFFFF',
                    iconColor: '#D4F542',
                });
            } catch {
                // ignore clipboard failure
            }
        });
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initSpendwiseCharts();
    initSplitCalculator();
    initNotificationsDropdown();
    initAjaxFilterContainers();
    initSwalActions();
    initMobileDrawer();
    initCopyButtons();
    initImageUploadWidgets();
});
