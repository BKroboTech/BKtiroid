// Live total for the daily dose form (İlacım). Progressive enhancement only:
// the server computes and stores the real total.
const form = document.querySelector('[data-plan-form]');
if (form) {
  const out = form.querySelector('[data-plan-total]');
  const selects = form.querySelectorAll('select[data-ug]');
  const update = () => {
    let total = 0;
    selects.forEach((s) => { total += Number(s.dataset.ug) * Number(s.value); });
    out.textContent = out.dataset.template.replace('{total}', String(total));
  };
  selects.forEach((s) => s.addEventListener('change', update));
}
