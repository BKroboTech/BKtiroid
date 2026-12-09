// PIN keypad (F30). Progressive enhancement: without JS the plain input + submit button work.

const form = document.getElementById('pin-form');

if (form) {
  const input = form.querySelector('#pin-input');
  const dots = Array.from(form.querySelectorAll('.pin__dot'));
  const keypad = form.querySelector('.keypad');
  let submitting = false;

  form.classList.add('pin--js');
  keypad.hidden = false;
  input.readOnly = true;
  input.tabIndex = -1;
  input.blur();

  const render = () => {
    dots.forEach((dot, i) => dot.classList.toggle('is-filled', i < input.value.length));
  };

  const submit = () => {
    if (submitting) return;
    submitting = true;
    form.classList.add('is-busy');
    form.submit();
  };

  const press = (digit) => {
    if (submitting || input.value.length >= 4) return;
    input.value += digit;
    render();
    if (input.value.length === 4) {
      window.setTimeout(submit, 120);
    }
  };

  const remove = () => {
    if (submitting) return;
    input.value = input.value.slice(0, -1);
    render();
  };

  keypad.addEventListener('click', (event) => {
    const key = event.target.closest('button');
    if (!key) return;
    if (key.dataset.digit !== undefined) press(key.dataset.digit);
    if (key.dataset.action === 'delete') remove();
  });

  document.addEventListener('keydown', (event) => {
    if (/^[0-9]$/.test(event.key)) {
      event.preventDefault();
      press(event.key);
    } else if (event.key === 'Backspace') {
      event.preventDefault();
      remove();
    }
  });

  input.value = '';
  render();
}
