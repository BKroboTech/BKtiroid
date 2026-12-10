// Breakfast wait countdown on the Today screen (F05). The server renders the
// initial text; this keeps it current while the page stays open.
const box = document.querySelector('[data-breakfast]');
if (box) {
  const end = Number(box.dataset.end);
  const title = box.querySelector('[data-breakfast-title]');
  const wasRunning = end > Date.now();
  // Client-side notice when the wait ends while the page is open (F05/F36). Same tag
  // as the cron push, so the two replace each other instead of stacking.
  const notify = async () => {
    if (!wasRunning || !('Notification' in window) || Notification.permission !== 'granted' || !('serviceWorker' in navigator)) {
      return;
    }
    try {
      const reg = await navigator.serviceWorker.getRegistration('/');
      if (reg) {
        await reg.showNotification(box.dataset.notifyTitle, { body: box.dataset.notifyBody, tag: 'breakfast', icon: '/assets/icons/icon-192.png' });
      }
    } catch (e) {
      // notifications unavailable
    }
  };
  const tick = () => {
    const left = Math.ceil((end - Date.now()) / 60000);
    if (left <= 0) {
      title.textContent = box.dataset.doneText;
      box.classList.add('is-done');
      notify();
      return false;
    }
    title.textContent = box.dataset.leftText.replace('{m}', String(left));
    return true;
  };
  if (tick()) {
    const timer = setInterval(() => { if (!tick()) clearInterval(timer); }, 15000);
  }
}
