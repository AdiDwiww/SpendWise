function compressImageIfNeeded(file) {
    return new Promise((resolve) => {
        const safeMimes = ['image/jpeg', 'image/png', 'image/webp'];
        const needsFormatConversion = !safeMimes.includes(file.type);
        const needsSizeCompression = file.size > 1400 * 1024;

        if (!needsFormatConversion && !needsSizeCompression) {
            resolve(file);
            return;
        }

        const img = new Image();
        const tempUrl = URL.createObjectURL(file);

        img.onload = () => {
            URL.revokeObjectURL(tempUrl);
            const maxDim = 960;
            let width = img.naturalWidth || 960;
            let height = img.naturalHeight || 960;

            if (width > maxDim || height > maxDim) {
                const ratio = Math.min(maxDim / width, maxDim / height);
                width = Math.round(width * ratio);
                height = Math.round(height * ratio);
            }

            const canvas = document.createElement('canvas');
            canvas.width = width;
            canvas.height = height;
            const ctx = canvas.getContext('2d');
            if (!ctx) {
                resolve(file);
                return;
            }
            ctx.drawImage(img, 0, 0, width, height);

            canvas.toBlob(
                (blob) => {
                    if (!blob) {
                        resolve(file);
                        return;
                    }
                    const cleanName = (file.name.replace(/\.[^.]+$/, '') || 'image') + '.jpg';
                    resolve(new File([blob], cleanName, { type: 'image/jpeg' }));
                },
                'image/jpeg',
                0.85
            );
        };

        img.onerror = () => {
            URL.revokeObjectURL(tempUrl);
            resolve(file);
        };

        img.src = tempUrl;
    });
}

export function initImageUploadWidgets() {
    document.querySelectorAll('[data-image-upload-widget]').forEach((widget) => {
        const fileInput = widget.querySelector('[data-image-input]');
        const previewImg = widget.querySelector('[data-image-preview]');
        const fallbackEl = widget.querySelector('[data-image-fallback]');
        const cancelBtn = widget.querySelector('[data-image-cancel]');
        const removeBtn = widget.querySelector('[data-image-remove]');
        const removeInput = widget.querySelector('[data-image-remove-input]');
        const hintEl = widget.querySelector('[data-image-hint]');

        if (!fileInput || !previewImg) return;

        const originalSrc = previewImg.dataset.originalSrc || '';
        let objectUrl = null;

        function restoreOriginal() {
            if (objectUrl) {
                URL.revokeObjectURL(objectUrl);
                objectUrl = null;
            }
            fileInput.value = '';
            if (removeInput) removeInput.value = '0';

            if (originalSrc) {
                previewImg.src = originalSrc;
                previewImg.classList.remove('hidden');
                if (fallbackEl) fallbackEl.classList.add('hidden');
            } else {
                previewImg.src = '';
                previewImg.classList.add('hidden');
                if (fallbackEl) fallbackEl.classList.remove('hidden');
            }

            if (cancelBtn) cancelBtn.classList.add('hidden');
            if (removeBtn && originalSrc) removeBtn.classList.remove('hidden');
            if (hintEl) {
                hintEl.classList.add('hidden');
                hintEl.textContent = '';
            }
        }

        fileInput.addEventListener('change', async () => {
            const rawFile = fileInput.files && fileInput.files[0];
            if (!rawFile) {
                restoreOriginal();
                return;
            }

            const processedFile = await compressImageIfNeeded(rawFile);

            if (processedFile !== rawFile && typeof DataTransfer !== 'undefined') {
                const dt = new DataTransfer();
                dt.items.add(processedFile);
                fileInput.files = dt.files;
            }

            if (objectUrl) {
                URL.revokeObjectURL(objectUrl);
            }
            objectUrl = URL.createObjectURL(processedFile);

            previewImg.src = objectUrl;
            previewImg.classList.remove('hidden');
            if (fallbackEl) fallbackEl.classList.add('hidden');

            if (removeInput) removeInput.value = '0';
            if (cancelBtn) cancelBtn.classList.remove('hidden');
            if (hintEl) {
                const kb = Math.max(1, Math.round(processedFile.size / 1024));
                hintEl.textContent = `Pratinjau foto baru (${kb} KB). Klik tombol simpan untuk menerapkan.`;
                hintEl.classList.remove('hidden');
            }
        });

        if (cancelBtn) {
            cancelBtn.addEventListener('click', restoreOriginal);
        }

        if (removeBtn) {
            removeBtn.addEventListener('click', () => {
                if (objectUrl) {
                    URL.revokeObjectURL(objectUrl);
                    objectUrl = null;
                }
                fileInput.value = '';
                if (removeInput) removeInput.value = '1';

                previewImg.classList.add('hidden');
                if (fallbackEl) fallbackEl.classList.remove('hidden');
                removeBtn.classList.add('hidden');
                if (cancelBtn) cancelBtn.classList.remove('hidden');
                if (hintEl) {
                    hintEl.textContent = 'Foto akan dihapus setelah Anda menyimpan perubahan.';
                    hintEl.classList.remove('hidden');
                }
            });
        }
    });
}
