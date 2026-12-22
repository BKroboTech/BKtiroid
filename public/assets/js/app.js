// Shared by signed-in pages and the sign-in screens (F36): registers the service
// worker for this app version and shows a bar while the device is offline.
export const swUrl = '/sw.js?v=' + (new URL(import.meta.url).searchParams.get('v') || 'dev');

if ('serviceWorker' in navigator) {
  navigator.serviceWorker.register(swUrl, { scope: '/' }).catch(() => {});
}

const text = document.body.dataset.offlineText;
if (text) {
  const bar = document.createElement('p');
  bar.className = 'offline-bar';
  bar.setAttribute('role', 'status');
  bar.textContent = text;
  bar.hidden = navigator.onLine;
  document.body.prepend(bar);
  window.addEventListener('offline', () => { bar.hidden = false; });
  window.addEventListener('online', () => { bar.hidden = true; });
}

// Top bar (v1.1.0): the language picker submits on change; the theme buttons apply the
// theme in place and save it in the background. Without JavaScript both forms post normally.
document.querySelectorAll('select[data-autosubmit]').forEach((select) => {
  select.addEventListener('change', () => select.form.submit());
});

const themeForm = document.querySelector('form[data-theme-switch]');
if (themeForm) {
  themeForm.addEventListener('click', (event) => {
    const button = event.target.closest('button[name="theme"]');
    if (!button) return;
    event.preventDefault();
    const theme = button.value;
    if (theme === 'light' || theme === 'dark') {
      document.documentElement.dataset.theme = theme;
    } else {
      delete document.documentElement.dataset.theme;
    }
    themeForm.querySelectorAll('button[name="theme"]').forEach((b) => {
      b.setAttribute('aria-pressed', b === button ? 'true' : 'false');
    });
    const data = new FormData(themeForm);
    data.set('theme', theme);
    fetch(themeForm.action, { method: 'POST', body: data, headers: { Accept: 'application/json' }, credentials: 'same-origin' })
      .catch(() => {});
  });
}
