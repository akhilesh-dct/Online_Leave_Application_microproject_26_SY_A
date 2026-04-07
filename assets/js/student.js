/**
 * student.js — Student Dashboard & Apply Leave Logic
 * Online Leave Application System
 */

document.addEventListener('DOMContentLoaded', function () {

    // ── Animated Attendance Progress Bar ──────────────────────────────────
    const progressFill = document.querySelector('.progress-fill');
    if (progressFill) {
        const targetWidth = progressFill.getAttribute('data-target');
        // Small delay so animation is visible
        setTimeout(() => {
            progressFill.style.width = targetWidth + '%';
        }, 300);
    }

    // ── Leave Days Calculator ─────────────────────────────────────────────
    const fromInput = document.getElementById('from_date');
    const toInput = document.getElementById('to_date');
    const daysInfo = document.getElementById('leaveDaysInfo');

    function updateLeaveDays() {
        if (!fromInput || !toInput || !daysInfo) return;

        const from = new Date(fromInput.value);
        const to = new Date(toInput.value);

        if (fromInput.value && toInput.value) {
            if (to < from) {
                daysInfo.textContent = '⚠ End date must be after start date.';
                daysInfo.style.color = 'var(--danger)';
                return;
            }
            const diff = Math.round((to - from) / (1000 * 60 * 60 * 24)) + 1;
            daysInfo.textContent = `📅 Total leave days: ${diff}`;
            daysInfo.style.color = 'var(--success)';
        } else {
            daysInfo.textContent = '';
        }
    }

    if (fromInput) fromInput.addEventListener('change', updateLeaveDays);
    if (toInput) toInput.addEventListener('change', () => {
        // Auto-set min for to_date from from_date
        if (fromInput.value) toInput.min = fromInput.value;
        updateLeaveDays();
    });
    if (fromInput) fromInput.addEventListener('change', () => {
        if (toInput) toInput.min = fromInput.value;
        if (toInput && toInput.value && toInput.value < fromInput.value) {
            toInput.value = fromInput.value;
        }
        updateLeaveDays();
    });

    // ── Leave Type Warning ────────────────────────────────────────────────
    const leaveTypeSelect = document.getElementById('leave_type');
    if (leaveTypeSelect) {
        leaveTypeSelect.addEventListener('change', function () {
            const reasonField = document.getElementById('reason');
            if (this.value === 'emergency') {
                if (reasonField) reasonField.placeholder =
                    'Describe the emergency in detail (min. 20 characters)...';
            } else {
                if (reasonField) reasonField.placeholder =
                    'Describe the reason for your leave application...';
            }
        });
    }

    // ── Character Counter for Reason ─────────────────────────────────────
    const reasonField = document.getElementById('reason');
    if (reasonField) {
        let counter = document.createElement('small');
        counter.className = 'form-hint';
        reasonField.parentNode.appendChild(counter);

        reasonField.addEventListener('input', function () {
            const len = this.value.length;
            const min = leaveTypeSelect && leaveTypeSelect.value === 'emergency' ? 20 : 10;
            const ok = len >= min;
            counter.textContent = `${len} characters (minimum: ${min})`;
            counter.style.color = ok ? 'var(--success)' : 'var(--warning)';
        });
    }

    // ── Submit Button Loading State ───────────────────────────────────────
    const leaveForm = document.getElementById('leaveForm');
    const submitBtn = document.getElementById('submitBtn');
    if (leaveForm && submitBtn) {
        leaveForm.addEventListener('submit', function () {
            submitBtn.disabled = true;
            submitBtn.textContent = '⏳ Submitting...';
        });
    }
});
