// Live per-row totals for the dose plan form (İlacım). Progressive enhancement only:
// the server computes and stores the real targets.
const form = document.querySelector('[data-plan-form]');
if (form) {
  const update = (row) => {
    const out = row.querySelector('[data-row-total]');
    let total = 0;
    row.querySelectorAll('select[data-ug]').forEach((s) => { total += Number(s.dataset.ug) * Number(s.value); });
    out.textContent = out.dataset.template.replace('{total}', String(total));
  };
  form.querySelectorAll('[data-plan-row]').forEach((row) => {
    row.addEventListener('change', () => update(row));
  });
}
