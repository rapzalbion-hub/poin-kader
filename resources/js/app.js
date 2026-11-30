import '@fontsource/inter/400.css';
import '@fontsource/inter/500.css';
import '@fontsource/inter/600.css';
import '@fontsource/inter/700.css';
import 'bootstrap-icons/font/bootstrap-icons.css';

import * as bootstrap from 'bootstrap';

window.bootstrap = bootstrap;

/**
 * 1. Tampil / Sembunyikan Kata Sandi untuk komponen <x-password-input />
 */
document.addEventListener('click', function (event) {
    const toggleBtn = event.target.closest('[data-password-toggle]');
    if (!toggleBtn) {
        return;
    }

    const targetId = toggleBtn.getAttribute('data-password-toggle');
    const passwordInput = targetId ? document.getElementById(targetId) : null;
    if (!passwordInput) {
        return;
    }

    const isPassword = passwordInput.getAttribute('type') === 'password';
    passwordInput.setAttribute('type', isPassword ? 'text' : 'password');

    const icon = toggleBtn.querySelector('i');
    if (icon) {
        icon.className = isPassword ? 'bi bi-eye-slash' : 'bi bi-eye';
    }
});

/**
 * 1b. Generator Kata Sandi Acak ([data-generate-password])
 *     Menghasilkan password 12 karakter (huruf besar, huruf kecil, angka),
 *     mengisi input password + konfirmasi, dan mengubah tipe input ke 'text' agar bisa disalin.
 */
document.addEventListener('click', function (event) {
    const genBtn = event.target.closest('[data-generate-password]');
    if (!genBtn) {
        return;
    }

    const pwdId = genBtn.getAttribute('data-generate-password');
    const confirmId = genBtn.getAttribute('data-generate-password-confirm');
    const pwdInput = pwdId ? document.getElementById(pwdId) : null;
    const confirmInput = confirmId ? document.getElementById(confirmId) : null;

    if (!pwdInput) {
        return;
    }

    const upper = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
    const lower = 'abcdefghijkmnopqrstuvwxyz';
    const digits = '23456789';
    const all = upper + lower + digits;

    const chars = [
        upper[Math.floor(Math.random() * upper.length)],
        lower[Math.floor(Math.random() * lower.length)],
        digits[Math.floor(Math.random() * digits.length)],
    ];

    for (let i = chars.length; i < 12; i++) {
        chars.push(all[Math.floor(Math.random() * all.length)]);
    }

    // Shuffle array
    for (let i = chars.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [chars[i], chars[j]] = [chars[j], chars[i]];
    }

    const generated = chars.join('');
    pwdInput.value = generated;
    pwdInput.setAttribute('type', 'text');

    const pwdToggleIcon = document.querySelector(`[data-password-toggle="${pwdId}"] i`);
    if (pwdToggleIcon) {
        pwdToggleIcon.className = 'bi bi-eye-slash';
    }

    if (confirmInput) {
        confirmInput.value = generated;
        confirmInput.setAttribute('type', 'text');
        const confirmToggleIcon = document.querySelector(`[data-password-toggle="${confirmId}"] i`);
        if (confirmToggleIcon) {
            confirmToggleIcon.className = 'bi bi-eye-slash';
        }
    }
});

/**
 * 2. Modal Konfirmasi Global (<x-confirm-modal />) untuk form atau tombol dengan data-confirm="..."
 *    Pesan dipasang dengan textContent (bukan innerHTML) demi keamanan XSS.
 */
let confirmedForm = null;
let confirmedSubmitter = null;

document.addEventListener('submit', function (event) {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) {
        return;
    }

    const submitter = event.submitter instanceof HTMLElement ? event.submitter : null;
    const confirmMessage = submitter?.getAttribute('data-confirm') || form.getAttribute('data-confirm');

    if (confirmMessage && form.dataset.confirmed !== 'true') {
        const modalEl = document.getElementById('pkConfirmModal');
        const messageEl = document.getElementById('pkConfirmModalMessage');
        const titleEl = document.getElementById('pkConfirmModalTitle');

        if (modalEl && messageEl) {
            event.preventDefault();
            confirmedForm = form;
            confirmedSubmitter = submitter;

            const customTitle = submitter?.getAttribute('data-confirm-title')
                || form.getAttribute('data-confirm-title')
                || 'Konfirmasi Tindakan';

            if (titleEl) {
                titleEl.textContent = customTitle;
            }
            messageEl.textContent = confirmMessage;

            const modalInstance = bootstrap.Modal.getOrCreateInstance(modalEl);
            modalInstance.show();
            return;
        }
    }

    delete form.dataset.confirmed;

    /**
     * 3. Anti Double-Submit & Indikator Loading pada Event Submit
     *    Nonaktif jika validasi HTML5 gagal (checkValidity() === false) atau form memiliki data-no-loading.
     */
    if (form.hasAttribute('data-no-loading')) {
        return;
    }

    if (typeof form.checkValidity === 'function' && !form.checkValidity()) {
        return;
    }

    if (form.dataset.submitting === 'true') {
        event.preventDefault();
        return;
    }

    const activeSubmitter = submitter
        || form.querySelector('button[type="submit"], input[type="submit"]');

    if (!activeSubmitter) {
        return;
    }

    form.dataset.submitting = 'true';

    if (activeSubmitter.getAttribute('name')) {
        const hiddenInput = document.createElement('input');
        hiddenInput.type = 'hidden';
        hiddenInput.name = activeSubmitter.getAttribute('name');
        hiddenInput.value = activeSubmitter.getAttribute('value') ?? '';
        form.appendChild(hiddenInput);
    }

    const loadingText = activeSubmitter.getAttribute('data-loading-text') || 'Memproses...';

    if (activeSubmitter instanceof HTMLButtonElement) {
        activeSubmitter.dataset.originalHtml = activeSubmitter.innerHTML;
        activeSubmitter.disabled = true;
        activeSubmitter.setAttribute('aria-busy', 'true');

        const spinner = document.createElement('span');
        spinner.className = 'spinner-border spinner-border-sm me-2';
        spinner.setAttribute('role', 'status');
        spinner.setAttribute('aria-hidden', 'true');

        const textSpan = document.createElement('span');
        textSpan.textContent = loadingText;

        activeSubmitter.innerHTML = '';
        activeSubmitter.appendChild(spinner);
        activeSubmitter.appendChild(textSpan);
    } else if (activeSubmitter instanceof HTMLInputElement) {
        activeSubmitter.dataset.originalValue = activeSubmitter.value;
        activeSubmitter.disabled = true;
        activeSubmitter.value = loadingText;
    }
});

document.addEventListener('DOMContentLoaded', function () {
    const confirmProceedBtn = document.getElementById('pkConfirmModalProceedBtn');
    if (confirmProceedBtn) {
        confirmProceedBtn.addEventListener('click', function () {
            if (!confirmedForm) {
                return;
            }

            const modalEl = document.getElementById('pkConfirmModal');
            if (modalEl) {
                const instance = bootstrap.Modal.getInstance(modalEl);
                instance?.hide();
            }

            const targetForm = confirmedForm;
            const targetSubmitter = confirmedSubmitter;
            confirmedForm = null;
            confirmedSubmitter = null;

            targetForm.dataset.confirmed = 'true';
            if (typeof targetForm.requestSubmit === 'function') {
                targetForm.requestSubmit(targetSubmitter || undefined);
            } else {
                targetForm.submit();
            }
        });
    }

    /**
     * 4. Auto-dismiss HANYA untuk alert sukses ([data-auto-dismiss="true"])
     */
    document.querySelectorAll('.alert[data-auto-dismiss="true"]').forEach(function (alertEl) {
        setTimeout(function () {
            if (document.body.contains(alertEl)) {
                const bsAlert = bootstrap.Alert.getOrCreateInstance(alertEl);
                bsAlert.close();
            }
        }, 5000);
    });

    /**
     * 5. Petunjuk non-blokir jika kombinasi Jenis Kelamin dan Organisasi tidak lazim
     *    (L dengan IPPNU atau P dengan IPNU)
     */
    document.querySelectorAll('[data-org-gender-watch]').forEach(function (container) {
        const orgSelect = container.querySelector('[data-org-select]');
        const genderSelect = container.querySelector('[data-gender-select]');
        const warningBox = container.querySelector('[data-org-gender-warning]');
        const warningText = container.querySelector('[data-org-gender-warning-text]');

        if (!orgSelect || !genderSelect || !warningBox) {
            return;
        }

        function evaluateCombination() {
            const org = orgSelect.value;
            const gender = genderSelect.value;

            if (gender === 'L' && org === 'IPPNU') {
                if (warningText) {
                    warningText.textContent = 'Catatan: Anda memilih jenis kelamin Laki-laki (L) dengan organisasi IPPNU (putri). Pastikan pilihan sudah sesuai sebelum menyimpan.';
                }
                warningBox.classList.remove('d-none');
            } else if (gender === 'P' && org === 'IPNU') {
                if (warningText) {
                    warningText.textContent = 'Catatan: Anda memilih jenis kelamin Perempuan (P) dengan organisasi IPNU (putra). Pastikan pilihan sudah sesuai sebelum menyimpan.';
                }
                warningBox.classList.remove('d-none');
            } else {
                warningBox.classList.add('d-none');
            }
        }

        orgSelect.addEventListener('change', evaluateCombination);
        genderSelect.addEventListener('change', evaluateCombination);
        evaluateCombination();
    });

    /**
     * 6. Modal Global Penolakan Presensi ([data-reject-modal-trigger])
     *    Mengisi action form modal dari data-action-url dan MENGOSONGKAN textarea setiap modal dibuka.
     */
    document.addEventListener('click', function (event) {
        const triggerBtn = event.target.closest('[data-reject-modal-trigger]');
        if (!triggerBtn) {
            return;
        }

        const modalEl = document.getElementById('pkRejectAttendanceModal');
        const formEl = document.getElementById('pkRejectAttendanceForm');
        const reasonInput = document.getElementById('pkRejectReasonInput');
        const infoEl = document.getElementById('pkRejectAttendanceTargetInfo');

        if (!modalEl || !formEl || !reasonInput) {
            return;
        }

        const actionUrl = triggerBtn.getAttribute('data-action-url') || '';
        const memberName = triggerBtn.getAttribute('data-member-name') || 'kader';
        const activityTitle = triggerBtn.getAttribute('data-activity-title') || 'kegiatan';

        formEl.setAttribute('action', actionUrl);
        reasonInput.value = '';

        if (infoEl) {
            infoEl.textContent = `Tuliskan alasan penolakan presensi untuk ${memberName} pada kegiatan "${activityTitle}".`;
        }

        const modalInstance = bootstrap.Modal.getOrCreateInstance(modalEl);
        modalInstance.show();
    });

    /**
     * 7. Hitung Mundur Sisa Waktu Sesi QR ([data-qr-countdown])
     */
    document.querySelectorAll('[data-qr-countdown]').forEach(function (countdownEl) {
        let remaining = parseInt(countdownEl.getAttribute('data-qr-countdown') || '0', 10);
        if (isNaN(remaining) || remaining < 0) {
            remaining = 0;
        }

        function formatSeconds(sec) {
            const hrs = Math.floor(sec / 3600);
            const mins = Math.floor((sec % 3600) / 60);
            const secs = sec % 60;
            const mm = String(mins).padStart(2, '0');
            const ss = String(secs).padStart(2, '0');
            if (hrs > 0) {
                return `${String(hrs).padStart(2, '0')}:${mm}:${ss}`;
            }
            return `${mm}:${ss}`;
        }

        function tick() {
            countdownEl.textContent = formatSeconds(remaining);
            if (remaining <= 0) {
                countdownEl.classList.add('text-danger');
                return;
            }
            remaining -= 1;
            setTimeout(tick, 1000);
        }

        tick();
    });

    /**
     * 8b. Auto-Submit pada Dropdown Filter di Form Pencarian/Filter (form[method="GET"])
     *     Saat pengguna mengubah pilihan <select> di dalam form filter GET, form langsung
     *     dikirim otomatis tanpa harus menekan tombol "Terapkan" terlebih dahulu.
     */
    document.addEventListener('change', function (event) {
        const target = event.target;
        if (!(target instanceof HTMLSelectElement)) {
            return;
        }

        const form = target.closest('form');
        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        const method = (form.getAttribute('method') || 'GET').toUpperCase();
        if (method !== 'GET' || target.hasAttribute('data-no-autosubmit')) {
            return;
        }

        if (typeof form.requestSubmit === 'function') {
            form.requestSubmit();
        } else {
            form.submit();
        }
    });

    /**
     * 9. Pemindai Kamera QR Code (Dynamic import html5-qrcode HANYA bila #pkQrScannerContainer ada di halaman)
     */
    const scannerContainer = document.getElementById('pkQrScannerContainer');
    if (scannerContainer) {
        const readerEl = document.getElementById('pkQrReader');
        const placeholderEl = document.getElementById('pkQrPlaceholder');
        const startBtn = document.getElementById('pkStartCameraBtn');
        const stopWrap = document.getElementById('pkStopCameraWrap');
        const stopBtn = document.getElementById('pkStopCameraBtn');
        const feedbackEl = document.getElementById('pkQrCameraFeedback');
        const scanPageUrl = scannerContainer.getAttribute('data-scan-page-url') || window.location.pathname;

        let html5QrCodeInstance = null;
        let isScanning = false;

        function showFeedback(message, isError = true) {
            if (!feedbackEl) {
                return;
            }
            feedbackEl.textContent = message;
            feedbackEl.className = `alert ${isError ? 'alert-danger' : 'alert-info'} small mt-3 mb-0 text-start`;
            feedbackEl.classList.remove('d-none');
        }

        function hideFeedback() {
            if (feedbackEl) {
                feedbackEl.classList.add('d-none');
            }
        }

        async function stopScanner() {
            if (html5QrCodeInstance && isScanning) {
                try {
                    await html5QrCodeInstance.stop();
                    html5QrCodeInstance.clear();
                } catch (_err) {
                    // Abaikan error saat menghentikan stream kamera
                }
            }
            isScanning = false;
            readerEl?.classList.add('d-none');
            stopWrap?.classList.add('d-none');
            placeholderEl?.classList.remove('d-none');
        }

        function handleDecodedText(decodedText) {
            let parsedUrl;
            try {
                parsedUrl = new URL(decodedText);
            } catch (_e) {
                showFeedback('QR Code tidak dikenali. Pastikan Anda memindai QR Code sesi presensi resmi POIN KADER.');
                return;
            }

            if (parsedUrl.origin !== window.location.origin) {
                showFeedback('QR Code berasal dari alamat situs yang berbeda dan ditolak demi keamanan.');
                return;
            }

            const tokenParam = (parsedUrl.searchParams.get('t') || '').trim();
            if (!/^[A-Za-z0-9_-]{43}$/.test(tokenParam)) {
                showFeedback('Format token pada QR Code tidak valid.');
                return;
            }

            hideFeedback();
            stopScanner().finally(function () {
                const targetUrl = new URL(scanPageUrl, window.location.origin);
                targetUrl.searchParams.set('t', tokenParam);
                window.location.href = targetUrl.toString();
            });
        }

        if (startBtn) {
            startBtn.addEventListener('click', async function () {
                hideFeedback();
                startBtn.disabled = true;

                try {
                    const { Html5Qrcode } = await import('html5-qrcode');
                    if (!html5QrCodeInstance) {
                        html5QrCodeInstance = new Html5Qrcode('pkQrReader');
                    }

                    placeholderEl?.classList.add('d-none');
                    readerEl?.classList.remove('d-none');
                    stopWrap?.classList.remove('d-none');

                    await html5QrCodeInstance.start(
                        { facingMode: 'environment' },
                        { fps: 10, qrbox: { width: 230, height: 230 } },
                        function (decodedText) {
                            handleDecodedText(decodedText);
                        },
                        function () {
                            // Frame tanpa QR diabaikan
                        }
                    );
                    isScanning = true;
                } catch (_err) {
                    await stopScanner();
                    showFeedback('Tidak dapat mengakses kamera perangkat (izin kamera ditolak atau kamera tidak tersedia). Silakan gunakan formulir Kode Presensi Manual di samping.');
                } finally {
                    startBtn.disabled = false;
                }
            });
        }

        if (stopBtn) {
            stopBtn.addEventListener('click', function () {
                stopScanner();
            });
        }

        window.addEventListener('pagehide', function () {
            stopScanner();
        });
        window.addEventListener('beforeunload', function () {
            stopScanner();
        });
    }
});

// Pulihkan tombol jika halaman dikembalikan dari bfcache (tombol Back browser)
window.addEventListener('pageshow', function (event) {
    if (!event.persisted) {
        return;
    }

    document.querySelectorAll('form[data-submitting="true"]').forEach(function (form) {
        delete form.dataset.submitting;
        form.querySelectorAll('button[disabled], input[disabled]').forEach(function (btn) {
            btn.disabled = false;
            btn.removeAttribute('aria-busy');
            if (btn instanceof HTMLButtonElement && btn.dataset.originalHtml) {
                btn.innerHTML = btn.dataset.originalHtml;
            } else if (btn instanceof HTMLInputElement && btn.dataset.originalValue) {
                btn.value = btn.dataset.originalValue;
            }
        });
    });
});
