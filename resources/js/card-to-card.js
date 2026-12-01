let activeReceiptForm = null;
let releaseActivePreview = null;

export function initCardToCardPage() {
    const form = document.querySelector('[data-receipt-form]');
    const track = document.querySelector('[data-card-track]');

    if (track && track.dataset.cardSliderInitialized !== 'true') {
        track.dataset.cardSliderInitialized = 'true';
        const slides = Array.from(track.querySelectorAll('[data-card-slide]'));
        const dots = Array.from(document.querySelectorAll('[data-card-dot]'));
        let scrollFrame = null;

        const setActiveDot = (index) => {
            dots.forEach((dot, dotIndex) => {
                dot.setAttribute('aria-pressed', dotIndex === index ? 'true' : 'false');
            });
        };

        dots.forEach((dot) => {
            dot.addEventListener('click', () => {
                const target = slides[Number(dot.getAttribute('data-card-dot'))];
                target?.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
            });
        });

        track.addEventListener('scroll', () => {
            if (scrollFrame !== null) cancelAnimationFrame(scrollFrame);
            scrollFrame = requestAnimationFrame(() => {
                const center = track.getBoundingClientRect().left + track.clientWidth / 2;
                let closestIndex = 0;
                let closestDistance = Infinity;

                slides.forEach((slide, index) => {
                    const bounds = slide.getBoundingClientRect();
                    const distance = Math.abs(bounds.left + bounds.width / 2 - center);
                    if (distance < closestDistance) {
                        closestDistance = distance;
                        closestIndex = index;
                    }
                });

                setActiveDot(closestIndex);
                scrollFrame = null;
            });
        }, { passive: true });
    }

    if (form === activeReceiptForm) return;

    releaseActivePreview?.();
    releaseActivePreview = null;
    activeReceiptForm = form;

    if (!form) return;

    const input = form.querySelector('[data-receipt-input]');
    const dropzone = form.querySelector('[data-receipt-dropzone]');
    const preview = form.querySelector('[data-receipt-preview]');
    const previewImage = form.querySelector('[data-receipt-image]');
    const previewName = form.querySelector('[data-receipt-name]');
    const previewSize = form.querySelector('[data-receipt-size]');
    const errorBox = form.querySelector('[data-receipt-error]');
    const submitButton = form.querySelector('[data-receipt-submit]');
    const submitLabel = form.querySelector('[data-submit-label]');
    const submitSpinner = form.querySelector('[data-submit-spinner]');
    const progress = form.querySelector('[data-upload-progress]');
    const progressBar = form.querySelector('[data-upload-bar]');
    const progressPercent = form.querySelector('[data-upload-percent]');
    const uploadStatus = form.querySelector('[data-upload-status]');
    const initialSubmitLabel = submitLabel.textContent.trim();
    let objectUrl = null;

    const showError = (message) => {
        errorBox.textContent = message;
        errorBox.hidden = false;
    };

    const clearError = () => {
        errorBox.textContent = '';
        errorBox.hidden = true;
    };

    const formatSize = (bytes) => {
        const formatter = new Intl.NumberFormat('fa-IR', { maximumFractionDigits: 1 });
        return bytes >= 1024 * 1024
            ? `${formatter.format(bytes / (1024 * 1024))} مگابایت`
            : `${formatter.format(Math.max(1, bytes / 1024))} کیلوبایت`;
    };

    const releasePreviewUrl = () => {
        if (!objectUrl) return;
        URL.revokeObjectURL(objectUrl);
        objectUrl = null;
    };
    releaseActivePreview = releasePreviewUrl;

    const updatePreview = () => {
        clearError();
        releasePreviewUrl();

        const file = input.files?.[0];
        if (!file) {
            preview.hidden = true;
            previewImage.hidden = true;
            return;
        }

        if (file.size > 2 * 1024 * 1024) {
            input.value = '';
            preview.hidden = true;
            showError(form.getAttribute('data-file-too-large'));
            return;
        }

        const extension = file.name.split('.').pop().toLowerCase();
        const allowedImageTypes = {
            jpg: ['image/jpeg'],
            jpeg: ['image/jpeg'],
            png: ['image/png'],
            webp: ['image/webp'],
        };
        const isImage = Object.prototype.hasOwnProperty.call(allowedImageTypes, extension)
            && (!file.type || allowedImageTypes[extension].includes(file.type));

        if (!isImage) {
            input.value = '';
            preview.hidden = true;
            showError(form.getAttribute('data-file-type-invalid'));
            return;
        }

        preview.hidden = false;
        previewName.textContent = file.name;
        previewSize.textContent = formatSize(file.size);
        previewImage.hidden = false;
        objectUrl = URL.createObjectURL(file);
        previewImage.src = objectUrl;
    };

    input.addEventListener('change', updatePreview);
    form.querySelector('[data-receipt-remove]').addEventListener('click', () => {
        input.value = '';
        updatePreview();
    });

    if (dropzone) {
        ['dragenter', 'dragover'].forEach((eventName) => {
            dropzone.addEventListener(eventName, (event) => {
                event.preventDefault();
                dropzone.classList.add('is-dragover');
            });
        });
        ['dragleave', 'drop'].forEach((eventName) => {
            dropzone.addEventListener(eventName, (event) => {
                event.preventDefault();
                dropzone.classList.remove('is-dragover');
            });
        });
        dropzone.addEventListener('drop', (event) => {
            if (event.dataTransfer?.files.length) {
                input.files = event.dataTransfer.files;
                updatePreview();
            }
        });
    }

    document.querySelectorAll('[data-copy-trigger]').forEach((button) => {
        if (button.dataset.copyInitialized === 'true') return;
        button.dataset.copyInitialized = 'true';
        button.addEventListener('click', () => {
            const number = String(button.getAttribute('data-copy-text') || '').trim();
            if (!number) return;

            const feedback = button.querySelector('[data-copy-feedback]');
            const copyPromise = navigator.clipboard?.writeText
                ? navigator.clipboard.writeText(number)
                : new Promise((resolve, reject) => {
                    const temporaryInput = document.createElement('textarea');
                    temporaryInput.value = number;
                    temporaryInput.setAttribute('readonly', '');
                    temporaryInput.style.position = 'fixed';
                    temporaryInput.style.opacity = '0';
                    document.body.appendChild(temporaryInput);
                    temporaryInput.select();
                    const copied = document.execCommand('copy');
                    document.body.removeChild(temporaryInput);
                    copied ? resolve() : reject(new Error('copy_failed'));
                });

            copyPromise.then(() => {
                if (feedback) feedback.textContent = form.getAttribute('data-copied-label');
                window.setTimeout(() => {
                    if (feedback) feedback.textContent = form.getAttribute('data-copy-label');
                }, 1500);
            }).catch(() => {
                if (feedback) feedback.textContent = form.getAttribute('data-copy-failed-label');
                window.setTimeout(() => {
                    if (feedback) feedback.textContent = form.getAttribute('data-copy-label');
                }, 1800);
            });
        });
    });

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        clearError();

        if (!input.files?.[0]) {
            showError(form.querySelector('.receipt-upload-wrap').getAttribute('data-required-error'));
            return;
        }

        submitButton.disabled = true;
        submitSpinner.hidden = false;
        submitLabel.textContent = form.getAttribute('data-submitting-label');
        progress.hidden = false;
        progressBar.style.width = '0%';
        progressPercent.textContent = '۰٪';

        const xhr = new XMLHttpRequest();
        xhr.open('POST', form.action, true);
        xhr.setRequestHeader('Accept', 'application/json');
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

        const csrf = document.querySelector('meta[name="csrf-token"]');
        if (csrf) xhr.setRequestHeader('X-CSRF-TOKEN', csrf.content);

        xhr.upload.addEventListener('progress', (uploadEvent) => {
            if (!uploadEvent.lengthComputable) return;
            const percent = Math.min(100, Math.round(uploadEvent.loaded / uploadEvent.total * 100));
            progressBar.style.width = `${percent}%`;
            progressPercent.textContent = `${new Intl.NumberFormat('fa-IR').format(percent)}٪`;
            if (percent >= 100) uploadStatus.textContent = form.getAttribute('data-submitting-label');
        });

        xhr.addEventListener('load', () => {
            let payload = null;
            try { payload = JSON.parse(xhr.responseText); } catch (ignore) {}

            if (xhr.status >= 200 && xhr.status < 300 && payload?.redirect_to) {
                window.location.assign(payload.redirect_to);
                return;
            }

            const serverError = payload?.errors?.receipt?.[0];
            finishWithError(serverError || form.getAttribute('data-upload-error'));
        });
        xhr.addEventListener('error', () => finishWithError(form.getAttribute('data-upload-error')));
        xhr.addEventListener('abort', () => finishWithError(form.getAttribute('data-upload-error')));
        xhr.send(new FormData(form));
    });

    function finishWithError(message) {
        submitButton.disabled = false;
        submitSpinner.hidden = true;
        submitLabel.textContent = initialSubmitLabel;
        progress.hidden = true;
        showError(message);
    }
}

