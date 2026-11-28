import '@fontsource/inter/400.css';
import '@fontsource/inter/500.css';
import '@fontsource/inter/600.css';
import '@fontsource/inter/700.css';
import 'bootstrap-icons/font/bootstrap-icons.css';

import * as bootstrap from 'bootstrap';

window.bootstrap = bootstrap;

/**
 * Mencegah double-click pada semua form submit dan menampilkan indikator loading.
 * Bisa dikecualikan pada form tertentu dengan menambahkan atribut data-no-loading.
 * Teks loading kustom bisa diatur melalui atribut data-loading-text="..." pada tombol submit.
 */
document.addEventListener('submit', function (event) {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || form.hasAttribute('data-no-loading')) {
        return;
    }

    if (form.dataset.submitting === 'true') {
        event.preventDefault();
        return;
    }

    const submitter = event.submitter instanceof HTMLElement
        ? event.submitter
        : form.querySelector('button[type="submit"], input[type="submit"]');

    if (!submitter) {
        return;
    }

    form.dataset.submitting = 'true';

    // Jika tombol memiliki name/value, salin ke hidden input sebelum di-disable agar tetap terkirim
    if (submitter.getAttribute('name')) {
        const hiddenInput = document.createElement('input');
        hiddenInput.type = 'hidden';
        hiddenInput.name = submitter.getAttribute('name');
        hiddenInput.value = submitter.getAttribute('value') ?? '';
        form.appendChild(hiddenInput);
    }

    const loadingText = submitter.getAttribute('data-loading-text') || 'Memproses...';

    if (submitter instanceof HTMLButtonElement) {
        submitter.dataset.originalHtml = submitter.innerHTML;
        submitter.disabled = true;
        submitter.setAttribute('aria-busy', 'true');
        submitter.innerHTML = `<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span><span>${loadingText}</span>`;
    } else if (submitter instanceof HTMLInputElement) {
        submitter.dataset.originalValue = submitter.value;
        submitter.disabled = true;
        submitter.value = loadingText;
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