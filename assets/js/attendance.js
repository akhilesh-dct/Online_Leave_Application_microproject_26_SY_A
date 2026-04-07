/**
 * attendance.js — Teacher Attendance Marking via AJAX
 * Online Leave Application System
 */

// ── Date Picker Redirect ──────────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', function () {
    const dateInput = document.getElementById('attendanceDate');
    if (dateInput) {
        dateInput.addEventListener('change', function () {
            window.location.href = '?date=' + encodeURIComponent(this.value);
        });
    }
});

// ── Mark Attendance (AJAX) ────────────────────────────────────────────────────

/**
 * Mark/update a student's attendance for a specific date.
 * @param {number} studentId
 * @param {string} status  — 'present' | 'absent' | 'leave'
 * @param {string} date    — 'YYYY-MM-DD'
 */
function markAttendance(studentId, status, date) {
    const row = document.getElementById(`row-${studentId}`);
    const statusCell = document.getElementById(`status-${studentId}`);
    const pctEl = document.getElementById(`pct-${studentId}`);

    // Visual feedback: dim row while saving
    if (row) row.style.opacity = '0.5';

    const formData = new FormData();
    formData.append('student_id', studentId);
    formData.append('status', status);
    formData.append('date', date);

    fetch('../ajax/mark_attendance.php', {
        method: 'POST',
        body: formData,
    })
        .then(res => res.json())
        .then(data => {
            if (row) row.style.opacity = '1';

            if (data.success) {
                // Update status cell
                if (statusCell) {
                    statusCell.innerHTML =
                        `<span class="att-pill ${data.new_status}">${capitalize(data.new_status)}</span>`;
                }

                // Update attendance percentage
                if (pctEl) {
                    pctEl.textContent = data.percentage + '%';
                }

                // Update mini-progress bar
                const miniBar = document.querySelector(`#row-${studentId} .mini-progress-fill`);
                if (miniBar) {
                    const pct = parseFloat(data.percentage);
                    miniBar.style.width = Math.min(pct, 100) + '%';
                    miniBar.className = 'mini-progress-fill ' + (pct >= 75 ? 'good' : 'low');
                }

                showToast(data.message, 'success');
            } else {
                showToast(data.error || 'Failed to mark attendance.', 'danger');
            }
        })
        .catch(() => {
            if (row) row.style.opacity = '1';
            showToast('Network error. Please try again.', 'danger');
        });
}

// ── Toast Notification ────────────────────────────────────────────────────────
function showToast(message, type = 'info') {
    let toast = document.getElementById('attToast');
    if (!toast) {
        toast = document.createElement('div');
        toast.id = 'attToast';
        toast.style.cssText = `
            position: fixed; bottom: 1.5rem; right: 1.5rem; z-index: 999;
            padding: 0.75rem 1.25rem;
            border-radius: 10px;
            font-size: 0.85rem; font-weight: 600;
            max-width: 300px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.4);
            transition: all 0.3s ease;
        `;
        document.body.appendChild(toast);
    }

    const colors = {
        success: { bg: 'rgba(16,185,129,0.15)', border: '#10b981', color: '#6ee7b7' },
        danger: { bg: 'rgba(239,68,68,0.15)', border: '#ef4444', color: '#fca5a5' },
        info: { bg: 'rgba(56,189,248,0.15)', border: '#38bdf8', color: '#7dd3fc' },
    };
    const c = colors[type] || colors.info;
    toast.style.background = c.bg;
    toast.style.border = `1px solid ${c.border}`;
    toast.style.color = c.color;
    toast.textContent = message;
    toast.style.opacity = '1';

    clearTimeout(toast._timer);
    toast._timer = setTimeout(() => { toast.style.opacity = '0'; }, 3500);
}

function capitalize(str) {
    return str ? str.charAt(0).toUpperCase() + str.slice(1) : '';
}
