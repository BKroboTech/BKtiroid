// Copy and share buttons for one-time URLs (share link, Shortcuts status URL).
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

// iOS / Android share sheet (WhatsApp, Mail…) where the Web Share API exists.
if (navigator.share) {
  document.querySelectorAll('[data-share]').forEach((btn) => {
    btn.hidden = false;
    btn.addEventListener('click', async () => {
      const input = document.querySelector(btn.dataset.share);
      try {
        await navigator.share({ title: btn.dataset.shareTitle, url: input.value });
      } catch (e) {
        // cancelled by the user
      }
    });
  });
}
