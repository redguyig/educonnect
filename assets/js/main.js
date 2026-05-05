/* EduConnect — Main JS */
'use strict';

// ── Sidebar Toggle ────────────────────────────────────────────────────────────
const sidebar = document.getElementById('ecSidebar');
const toggleBtn = document.getElementById('sidebarToggle');
if (toggleBtn && sidebar) {
  toggleBtn.addEventListener('click', () => sidebar.classList.toggle('open'));
  document.addEventListener('click', (e) => {
    if (sidebar.classList.contains('open') &&
        !sidebar.contains(e.target) && !toggleBtn.contains(e.target)) {
      sidebar.classList.remove('open');
    }
  });
}

// ── Flash Auto-Dismiss ────────────────────────────────────────────────────────
document.querySelectorAll('.ec-alert').forEach(el => {
  setTimeout(() => {
    el.style.transition = 'opacity .5s';
    el.style.opacity = '0';
    setTimeout(() => el.remove(), 500);
  }, 4000);
});

// ── Notification Polling ──────────────────────────────────────────────────────
function pollNotifications() {
  if (!window.EC || !EC.userId) return;
  fetch(EC.baseUrl + '/api/notifications.php?action=count')
    .then(r => r.json())
    .then(data => {
      const dot  = document.getElementById('notifDot');
      const bell = document.getElementById('notifBell');
      if (data.count > 0) {
        if (dot) { dot.textContent = data.count; dot.style.display = 'grid'; }
        else if (bell) {
          const span = document.createElement('span');
          span.id = 'notifDot';
          span.className = 'ec-notif-dot';
          span.textContent = data.count;
          bell.appendChild(span);
        }
      } else {
        if (dot) dot.style.display = 'none';
      }
    })
    .catch(() => {});
}
if (window.EC && EC.userId) {
  setInterval(pollNotifications, EC.pollMs || 30000);
}

// ── File Drop Zone ────────────────────────────────────────────────────────────
document.querySelectorAll('.ec-dropzone').forEach(zone => {
  const inputId = zone.dataset.input;
  const input   = inputId ? document.getElementById(inputId) : zone.querySelector('input[type=file]');
  if (!input) return;

  zone.addEventListener('click', () => input.click());
  zone.addEventListener('dragover',  e => { e.preventDefault(); zone.classList.add('drag-over'); });
  zone.addEventListener('dragleave', () => zone.classList.remove('drag-over'));
  zone.addEventListener('drop', e => {
    e.preventDefault();
    zone.classList.remove('drag-over');
    if (e.dataTransfer.files.length) {
      input.files = e.dataTransfer.files;
      updateDropzoneLabel(zone, e.dataTransfer.files[0].name);
    }
  });
  input.addEventListener('change', () => {
    if (input.files.length) updateDropzoneLabel(zone, input.files[0].name);
  });
});

function updateDropzoneLabel(zone, filename) {
  const label = zone.querySelector('.ec-dropzone-label');
  if (label) label.textContent = filename;
}

// ── Chart.js Defaults ─────────────────────────────────────────────────────────
function applyChartDefaults() {
  if (typeof Chart === 'undefined') return;
  Chart.defaults.color = '#94a3b8';
  Chart.defaults.borderColor = '#30363d';
  Chart.defaults.font.family = 'Inter';
  Chart.defaults.plugins.legend.labels.boxWidth = 12;
}
document.addEventListener('DOMContentLoaded', applyChartDefaults);

// ── Confirm Delete ────────────────────────────────────────────────────────────
document.querySelectorAll('[data-confirm]').forEach(el => {
  el.addEventListener('click', e => {
    if (!confirm(el.dataset.confirm || 'Are you sure?')) e.preventDefault();
  });
});

// ── Form Validation Highlight ─────────────────────────────────────────────────
document.querySelectorAll('form.ec-validate').forEach(form => {
  form.addEventListener('submit', e => {
    let valid = true;
    form.querySelectorAll('[required]').forEach(field => {
      if (!field.value.trim()) {
        field.style.borderColor = 'var(--danger)';
        field.style.boxShadow = '0 0 0 3px rgba(239,68,68,.2)';
        valid = false;
      } else {
        field.style.borderColor = '';
        field.style.boxShadow = '';
      }
    });
    if (!valid) e.preventDefault();
  });
});

// ── Attendance: Select All ────────────────────────────────────────────────────
const selectAll = document.getElementById('selectAllAttendance');
if (selectAll) {
  selectAll.addEventListener('change', () => {
    document.querySelectorAll('.att-status').forEach(sel => {
      sel.value = selectAll.value;
    });
  });
}

// ── Grade Progress Bar Animate ────────────────────────────────────────────────
document.querySelectorAll('.ec-progress-bar').forEach(bar => {
  const val = parseFloat(bar.dataset.value || 0);
  setTimeout(() => { bar.style.width = val + '%'; }, 200);
});
