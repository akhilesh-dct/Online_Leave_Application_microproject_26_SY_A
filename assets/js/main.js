/**
 * main.js — Shared JavaScript Utilities
 * Online Leave Application System
 */

// ─── Client-side Form Validation ───────────────────────────────────────────

document.addEventListener('DOMContentLoaded', function () {

    // Generic: prevent default submit and run validators
    document.querySelectorAll('form[novalidate]').forEach(form => {
        form.addEventListener('submit', function (e) {
            if (!validateForm(form)) {
                e.preventDefault();
            }
        });
    });

    // File input: show file name next to label
    document.querySelectorAll('input[type="file"]').forEach(input => {
        input.addEventListener('change', function () {
            const file = this.files[0];
            if (!file) return;

            // Client-side type check
            const allowedExt = ['pdf', 'doc', 'docx'];
            const ext = file.name.split('.').pop().toLowerCase();
            if (!allowedExt.includes(ext)) {
                showAlert('Only PDF, DOC, and DOCX files are allowed.', 'danger');
                this.value = '';
                return;
            }

            // Client-side size check (5 MB)
            if (file.size > 5 * 1024 * 1024) {
                showAlert('File size must not exceed 5 MB.', 'danger');
                this.value = '';
                return;
            }

            // Preview
            const preview = document.getElementById('filePreview');
            if (preview) {
                preview.innerHTML = '📎 ' + escapeHTML(file.name) +
                    ' &nbsp;<small>(' + (file.size / 1024).toFixed(1) + ' KB)</small>';
                preview.classList.remove('hidden');
            }
        });
    });

    // Drag & drop for file upload zone
    const dropZone = document.getElementById('fileUploadZone');
    if (dropZone) {
        dropZone.addEventListener('dragover', e => {
            e.preventDefault();
            dropZone.classList.add('drag-over');
        });
        dropZone.addEventListener('dragleave', () => dropZone.classList.remove('drag-over'));
        dropZone.addEventListener('drop', e => {
            e.preventDefault();
            dropZone.classList.remove('drag-over');
            const fileInput = dropZone.querySelector('input[type="file"]');
            if (fileInput && e.dataTransfer.files.length) {
                fileInput.files = e.dataTransfer.files;
                fileInput.dispatchEvent(new Event('change'));
            }
        });
    }
});

// ─── Form Validation ────────────────────────────────────────────────────────

function validateForm(form) {
    let valid = true;
    form.querySelectorAll('[required]').forEach(field => {
        if (!field.value.trim()) {
            markInvalid(field, 'This field is required.');
            valid = false;
        } else {
            markValid(field);
        }

        if (field.type === 'email' && field.value) {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(field.value)) {
                markInvalid(field, 'Enter a valid email address.');
                valid = false;
            }
        }
    });

    // Password match
    const pw  = form.querySelector('#password');
    const pwc = form.querySelector('#confirm');
    if (pw && pwc && pw.value !== pwc.value) {
        markInvalid(pwc, 'Passwords do not match.');
        valid = false;
    }

    return valid;
}

function markInvalid(field, msg) {
    field.style.borderColor = 'var(--danger)';
    let err = field.parentNode.querySelector('.field-error');
    if (!err) {
        err = document.createElement('small');
        err.className = 'field-error';
        err.style.cssText = 'color:var(--danger);font-size:0.75rem;display:block;margin-top:0.2rem';
        field.parentNode.appendChild(err);
    }
    err.textContent = msg;
}

function markValid(field) {
    field.style.borderColor = '';
    const err = field.parentNode.querySelector('.field-error');
    if (err) err.remove();
}

// ─── Flash Alert ────────────────────────────────────────────────────────────

function showAlert(message, type = 'info') {
    const existing = document.querySelector('.js-alert');
    if (existing) existing.remove();

    const alert = document.createElement('div');
    alert.className = `alert alert-${type} js-alert`;
    alert.textContent = message;

    const content = document.querySelector('.main-content') ||
                    document.querySelector('.auth-card') ||
                    document.body;
    content.prepend(alert);

    setTimeout(() => alert.remove(), 5000);
}

// ─── Utility ────────────────────────────────────────────────────────────────

function escapeHTML(str) {
    return str.replace(/[&<>"']/g, m => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[m]));
}

function formatDate(dateStr) {
    const d = new Date(dateStr);
    return d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
}
