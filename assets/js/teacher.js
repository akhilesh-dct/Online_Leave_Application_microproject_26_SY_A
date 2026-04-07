/**
 * teacher.js — Teacher Dashboard: AJAX Polling, Modal, Tabs
 * Online Leave Application System
 */

const POLL_INTERVAL = 5000; // 5 seconds
let pollTimer = null;
let currentAction = { leaveId: null, status: null };

// ── On DOM Ready ─────────────────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', function () {
    // Initial load + start polling
    loadPendingLeaves();
    pollTimer = setInterval(loadPendingLeaves, POLL_INTERVAL);

    // Tab switching
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
            this.classList.add('active');

            const tab = this.getAttribute('data-tab');
            document.querySelectorAll('.tab-content').forEach(tc => tc.classList.remove('active'));
            const target = document.getElementById(`tab-${tab}`);
            if (target) target.classList.add('active');

            // Stop polling when not on pending tab
            if (tab !== 'pending') {
                clearInterval(pollTimer);
            } else {
                loadPendingLeaves();
                pollTimer = setInterval(loadPendingLeaves, POLL_INTERVAL);
            }
        });
    });

    // Modal form submit
    const leaveActionForm = document.getElementById('leaveActionForm');
    if (leaveActionForm) {
        leaveActionForm.addEventListener('submit', handleLeaveAction);
    }
});

// ── Fetch Pending Leaves (AJAX Polling) ──────────────────────────────────────
function loadPendingLeaves() {
    fetch('../ajax/get_pending_leaves.php')
        .then(res => res.json())
        .then(data => {
            if (!data.success) return;
            renderPendingLeaves(data.data, data.count);
        })
        .catch(() => {
            // Silent fail on network error
        });
}

function renderPendingLeaves(leaves, count) {
    const container = document.getElementById('pendingLeavesList');
    const badge = document.getElementById('pendingBadge');
    const cntEl = document.getElementById('pendingCount');

    if (badge) badge.textContent = count;
    if (cntEl) cntEl.textContent = count;

    if (!container) return;

    if (!leaves || leaves.length === 0) {
        container.innerHTML = `
            <div class="empty-state">
                <div class="empty-icon">✅</div>
                <p>No pending leave requests. All caught up!</p>
            </div>`;
        return;
    }

    let html = '<div class="leave-cards-grid">';
    leaves.forEach(leave => {
        const eligClass = leave.eligible ? 'badge-approved' : 'badge-rejected';
        const eligText = leave.eligible ? `✅ ${leave.attendance_pct}% Eligible`
            : `⚠ ${leave.attendance_pct}% – Low Attendance`;
        const typeClass = leave.leave_type === 'emergency' ? 'emergency' : 'normal';
        const docLink = leave.document_path
            ? `<a href="../${escapeHTML(leave.document_path)}" target="_blank" class="btn btn-sm btn-outline">📄 View Doc</a>`
            : '<span class="text-muted" style="font-size:0.8rem">No document</span>';

        html += `
        <div class="leave-card" id="lcard-${leave.id}">
            <div class="leave-card-header">
                <div class="student-info">
                    <span class="student-name">${escapeHTML(leave.student_name)}</span>
                    <span class="student-dept">${escapeHTML(leave.department)}</span>
                </div>
                <span class="leave-type-badge ${typeClass}">${capitalize(leave.leave_type)}</span>
            </div>
            <div class="leave-card-meta">
                <div class="meta-item">
                    <div class="meta-label">From</div>
                    <div class="meta-value">${formatDate(leave.from_date)}</div>
                </div>
                <div class="meta-item">
                    <div class="meta-label">To</div>
                    <div class="meta-value">${formatDate(leave.to_date)}</div>
                </div>
                <div class="meta-item">
                    <div class="meta-label">Applied</div>
                    <div class="meta-value">${formatDate(leave.applied_at)}</div>
                </div>
                <div class="meta-item">
                    <div class="meta-label">Attendance</div>
                    <div class="meta-value"><span class="badge ${eligClass}">${eligText}</span></div>
                </div>
            </div>
            <div class="leave-card-reason">"${escapeHTML(leave.reason)}"</div>
            <div class="leave-card-footer">
                ${docLink}
                <div class="leave-card-actions">
                    <button class="btn btn-sm btn-success"
                            onclick="openModal(${leave.id}, 'approved', '${escapeHTML(leave.student_name)}', '${leave.from_date}', '${leave.to_date}')">
                        ✓ Approve
                    </button>
                    <button class="btn btn-sm btn-danger"
                            onclick="openModal(${leave.id}, 'rejected', '${escapeHTML(leave.student_name)}', '${leave.from_date}', '${leave.to_date}')">
                        ✕ Reject
                    </button>
                </div>
            </div>
        </div>`;
    });
    html += '</div>';
    container.innerHTML = html;
}

// ── Modal ─────────────────────────────────────────────────────────────────────
function openModal(leaveId, status, studentName, fromDate, toDate) {
    currentAction = { leaveId, status };

    document.getElementById('actionLeaveId').value = leaveId;
    document.getElementById('actionStatus').value = status;
    document.getElementById('teacherRemark').value = '';

    const title = document.getElementById('modalTitle');
    const body = document.getElementById('modalBody');
    const btn = document.getElementById('confirmActionBtn');
    const req = document.getElementById('remarkRequired');

    if (status === 'approved') {
        title.textContent = '✅ Approve Leave Request';
        body.innerHTML = `<p>You are about to <strong>approve</strong> leave for <strong>${escapeHTML(studentName)}</strong></p>
                             <p>📅 ${formatDate(fromDate)} → ${formatDate(toDate)}</p>
                             <p>Remark is optional for approval.</p>`;
        btn.className = 'btn btn-success';
        btn.textContent = '✓ Confirm Approval';
        if (req) req.textContent = '(optional)';
    } else {
        title.textContent = '❌ Reject Leave Request';
        body.innerHTML = `<p>You are about to <strong>reject</strong> leave for <strong>${escapeHTML(studentName)}</strong></p>
                             <p>📅 ${formatDate(fromDate)} → ${formatDate(toDate)}</p>`;
        btn.className = 'btn btn-danger';
        btn.textContent = '✕ Confirm Rejection';
        if (req) req.textContent = '(required)';
    }

    document.getElementById('leaveModal').classList.remove('hidden');
    document.getElementById('teacherRemark').focus();
}

function closeModal() {
    document.getElementById('leaveModal').classList.add('hidden');
    currentAction = { leaveId: null, status: null };
}

// Close modal on overlay click
document.addEventListener('click', function (e) {
    const overlay = document.getElementById('leaveModal');
    if (e.target === overlay) closeModal();
});

// ── Leave Action Submit ───────────────────────────────────────────────────────
function handleLeaveAction(e) {
    e.preventDefault();

    const leaveId = document.getElementById('actionLeaveId').value;
    const status = document.getElementById('actionStatus').value;
    const remark = document.getElementById('teacherRemark').value.trim();

    if (status === 'rejected' && remark.length < 3) {
        showAlert('Please provide a remark for rejection.', 'danger');
        document.getElementById('teacherRemark').focus();
        return;
    }

    const btn = document.getElementById('confirmActionBtn');
    btn.disabled = true;
    btn.textContent = '⏳ Processing...';

    const formData = new FormData();
    formData.append('leave_id', leaveId);
    formData.append('status', status);
    formData.append('remark', remark);

    fetch('../ajax/update_leave_status.php', {
        method: 'POST',
        body: formData,
    })
        .then(res => res.json())
        .then(data => {
            btn.disabled = false;
            if (data.success) {
                closeModal();
                showAlert(data.message, 'success');
                loadPendingLeaves(); // Immediately refresh
            } else {
                showAlert(data.error || 'Something went wrong.', 'danger');
                btn.textContent = status === 'approved' ? '✓ Confirm Approval' : '✕ Confirm Rejection';
            }
        })
        .catch(() => {
            btn.disabled = false;
            showAlert('Network error. Please try again.', 'danger');
            btn.textContent = 'Retry';
        });
}

// ── Helpers ───────────────────────────────────────────────────────────────────
function escapeHTML(str) {
    if (!str) return '';
    return String(str).replace(/[&<>"']/g, m => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[m]));
}
function formatDate(dateStr) {
    if (!dateStr) return '—';
    const d = new Date(dateStr);
    return d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
}
function capitalize(str) { return str ? str.charAt(0).toUpperCase() + str.slice(1) : ''; }
