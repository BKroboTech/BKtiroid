// Lab form helpers (progressive enhancement): reveal extra result rows, and keep the
// unit list and suggested reference range in step with the chosen test.
document.querySelectorAll('[data-lab-rows]').forEach((box) => {
  const tests = JSON.parse(box.dataset.tests || '{}');
  const rows = [...box.querySelectorAll('[data-lab-row]')];
  const addBtn = box.querySelector('[data-add-row]');

  const update = () => { addBtn.hidden = rows.every((r) => !r.hidden); };
  if (addBtn) {
    addBtn.addEventListener('click', () => {
      const next = rows.find((r) => r.hidden);
      if (next) {
        next.hidden = false;
        next.querySelector('input[name^="value_"]').focus();
      }
      update();
    });
    update();
  }

  rows.forEach((row) => {
    const select = row.querySelector('[data-test-select]');
    const unit = row.querySelector('[data-unit-select]');
    const low = row.querySelector('[data-ref-low]');
    const high = row.querySelector('[data-ref-high]');
    select.addEventListener('change', () => {
      const t = tests[select.value];
      if (!t) return;
      unit.replaceChildren(...t.units.map((u) => {
        const o = document.createElement('option');
        o.value = u;
        o.textContent = u;
        return o;
      }));
      unit.value = t.unit;
      low.value = t.low;
      high.value = t.high;
    });
    unit.addEventListener('change', () => {
      // Suggested ranges are in the preferred unit; clear them for another unit.
      const t = tests[select.value];
      if (t && unit.value !== t.unit && low.value === t.low && high.value === t.high) {
        low.value = '';
        high.value = '';
      }
    });
  });
});
