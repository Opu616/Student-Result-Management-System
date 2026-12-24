document.addEventListener("DOMContentLoaded", () => {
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
