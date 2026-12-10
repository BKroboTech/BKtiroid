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
