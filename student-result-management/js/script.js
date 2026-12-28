document.addEventListener("DOMContentLoaded", () => {
  const themeButton = document.getElementById('themeToggle');
  const themeIcon = document.getElementById('themeIcon');
  const themeLabel = document.getElementById('themeLabel');
  const applyTheme = (dark) => {
    document.body.classList.toggle('dark-mode', dark);
    document.documentElement.classList.toggle('dark-mode', dark);
    if (themeIcon) themeIcon.textContent = dark ? '☀' : '☾';
    if (themeLabel) themeLabel.textContent = dark ? 'Light mode' : 'Dark mode';
    if (themeButton) { themeButton.setAttribute('aria-pressed', String(dark)); themeButton.setAttribute('aria-label', dark ? 'Switch to light mode' : 'Switch to dark mode'); }
    try { localStorage.setItem('studenthub-theme', dark ? 'dark' : 'light'); } catch (e) {}
  };
  applyTheme(document.documentElement.classList.contains('dark-mode') || document.body.classList.contains('dark-mode'));
  themeButton?.addEventListener('click', () => applyTheme(!document.body.classList.contains('dark-mode')));

  // Academic report utilities: live table filter, CSV export and print.
  const reportFilter = document.getElementById('reportFilter');
  const reportTable = document.getElementById('resultsTable');
  reportFilter?.addEventListener('input', () => {
    const term = reportFilter.value.toLowerCase();
    reportTable?.querySelectorAll('tbody tr').forEach(row => { row.hidden = !row.innerText.toLowerCase().includes(term); });
  });
  document.getElementById('printReport')?.addEventListener('click', () => window.print());
  document.getElementById('exportReport')?.addEventListener('click', () => {
    if (!reportTable) return;
    const rows = [...reportTable.querySelectorAll('tr')].map(row => [...row.children].map(cell => '"' + cell.innerText.replace(/\s+/g, ' ').trim().replace(/"/g, '""') + '"').join(','));
    const blob = new Blob(['\uFEFF' + rows.join('\r\n')], {type:'text/csv;charset=utf-8;'});
    const url = URL.createObjectURL(blob); const link = document.createElement('a');
    link.href = url; link.download = 'studenthub-academic-results.csv'; link.click(); URL.revokeObjectURL(url);
  });
  document.querySelectorAll("form").forEach((form) => {
    form.addEventListener("submit", () => {
      const button = form.querySelector('button[type="submit"]');
      if (button && !form.classList.contains('topbar-search')) {
        button.disabled = true;
        button.dataset.originalText = button.textContent;
        button.textContent = "Please wait...";
      }
    });
  });
  const toggle = document.getElementById('notificationToggle');
  const menu = document.getElementById('notificationMenu');
  if (toggle && menu) {
    toggle.addEventListener('click', (event) => {
      event.stopPropagation();
      const opening = menu.hidden;
      menu.hidden = !opening;
      toggle.setAttribute('aria-expanded', String(opening));
    });
    menu.addEventListener('click', event => event.stopPropagation());
    document.addEventListener('click', () => {
      menu.hidden = true;
      toggle.setAttribute('aria-expanded', 'false');
    });
    document.addEventListener('keydown', event => {
      if (event.key === 'Escape') {
        menu.hidden = true;
        toggle.setAttribute('aria-expanded', 'false');
      }
    });
  }
});


// Gentle depth interaction for the light glass UI. Disabled for reduced-motion users.
if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
  document.addEventListener('pointermove', (event) => {
    const x = (event.clientX / Math.max(window.innerWidth, 1) - .5) * 2;
    const y = (event.clientY / Math.max(window.innerHeight, 1) - .5) * 2;
    document.documentElement.style.setProperty('--pointer-x', `${x * 7}px`);
    document.documentElement.style.setProperty('--pointer-y', `${y * 7}px`);
  }, { passive: true });
  document.querySelectorAll('.hero, .metric-card, .panel, .action-panel, .chart-panel, .student-status, .saved-panel, .linked-picker, .table-wrap, .form-card').forEach((card) => {
    card.addEventListener('pointermove', (event) => {
      if (event.pointerType === 'touch') return;
      const r = card.getBoundingClientRect();
      const px = (event.clientX - r.left) / r.width - .5;
      const py = (event.clientY - r.top) / r.height - .5;
      card.style.setProperty('--tilt-x', `${-py * 3.2}deg`);
      card.style.setProperty('--tilt-y', `${px * 3.2}deg`);
    });
    card.addEventListener('pointerleave', () => {
      card.style.setProperty('--tilt-x', '0deg');
      card.style.setProperty('--tilt-y', '0deg');
    });
  });
}
