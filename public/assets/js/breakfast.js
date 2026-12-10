// Breakfast wait countdown on the Today screen (F05). The server renders the
// initial text; this keeps it current while the page stays open.
const box = document.querySelector('[data-breakfast]');
if (box) {
  const end = Number(box.dataset.end);
  const title = box.querySelector('[data-breakfast-title]');
  const tick = () => {
    const left = Math.ceil((end - Date.now()) / 60000);
    if (left <= 0) {
      title.textContent = box.dataset.doneText;
      box.classList.add('is-done');
      return false;
    }
    title.textContent = box.dataset.leftText.replace('{m}', String(left));
    return true;
  };
  if (tick()) {
    const timer = setInterval(() => { if (!tick()) clearInterval(timer); }, 15000);
  }
}
