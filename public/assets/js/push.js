// Web push on this device (SPEC §9.1) and the copy button for the Shortcuts URL.
const box = document.querySelector('[data-push]');

const b64ToBytes = (b64) => {
  const pad = '='.repeat((4 - (b64.length % 4)) % 4);
  const raw = atob((b64 + pad).replace(/-/g, '+').replace(/_/g, '/'));
  return Uint8Array.from(raw, (c) => c.charCodeAt(0));
};
const bytesToB64 = (buf) => btoa(String.fromCharCode(...new Uint8Array(buf)))
  .replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');

const post = async (url, data) => {
  const body = new FormData();
  body.set('_csrf', box.dataset.csrf);
  Object.entries(data).forEach(([k, v]) => body.set(k, v));
  const res = await fetch(url, { method: 'POST', body, credentials: 'same-origin' });
  if (!res.ok) throw new Error(String(res.status));
  return res.json();
};

if (box) {
  const state = box.querySelector('[data-push-state]');
  const onBtn = box.querySelector('[data-push-on]');
  const offBtn = box.querySelector('[data-push-off]');
  const show = (text, on, off) => {
    state.textContent = text;
    onBtn.hidden = !on;
    offBtn.hidden = !off;
  };
  const supported = 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;

  const refresh = async () => {
    if (!supported) return show(box.dataset.textUnsupported, false, false);
    if (Notification.permission === 'denied') return show(box.dataset.textDenied, false, false);
    const reg = await navigator.serviceWorker.getRegistration('/');
    const sub = reg ? await reg.pushManager.getSubscription() : null;
    if (sub) return show(box.dataset.textOn, false, true);
    return show(box.dataset.textOff, true, false);
  };

  onBtn.addEventListener('click', async () => {
    onBtn.disabled = true;
    try {
      const permission = await Notification.requestPermission();
      if (permission !== 'granted') { await refresh(); return; }
      const reg = await navigator.serviceWorker.register('/sw.js', { scope: '/' });
      await navigator.serviceWorker.ready;
      const sub = (await reg.pushManager.getSubscription()) || await reg.pushManager.subscribe({
        userVisibleOnly: true,
        applicationServerKey: b64ToBytes(box.dataset.key),
      });
      await post('/push/subscribe', {
        endpoint: sub.endpoint,
        p256dh: bytesToB64(sub.getKey('p256dh')),
        auth: bytesToB64(sub.getKey('auth')),
      });
      window.location.reload();
    } catch (e) {
      show(box.dataset.textError, true, false);
    } finally {
      onBtn.disabled = false;
    }
  });

  offBtn.addEventListener('click', async () => {
    offBtn.disabled = true;
    try {
      const reg = await navigator.serviceWorker.getRegistration('/');
      const sub = reg ? await reg.pushManager.getSubscription() : null;
      if (sub) {
        await post('/push/unsubscribe', { endpoint: sub.endpoint });
        await sub.unsubscribe();
      }
      window.location.reload();
    } catch (e) {
      show(box.dataset.textError, false, true);
    } finally {
      offBtn.disabled = false;
    }
  });

  refresh().catch(() => show(box.dataset.textError, true, false));
}

document.querySelectorAll('[data-copy]').forEach((btn) => {
  btn.addEventListener('click', async () => {
    const input = document.querySelector(btn.dataset.copy);
    input.select();
    try {
      await navigator.clipboard.writeText(input.value);
    } catch (e) {
      document.execCommand('copy');
    }
    btn.querySelector('span').textContent = btn.dataset.copied;
  });
});
