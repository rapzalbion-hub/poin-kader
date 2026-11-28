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
