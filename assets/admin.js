(() => {
  'use strict';
  const form = document.getElementById('pff-form');
  const print = document.getElementById('pff-print');
  const quote = document.getElementById('pff-quote');
  const warning = document.getElementById('pff-stale');
  if (!form || !print || !quote || !warning) return;
  const snapshot = () => new URLSearchParams(new FormData(form)).toString();
  const baseline = snapshot();
  print.hidden = false;
  const update = () => {
    const changed = snapshot() !== baseline;
    warning.hidden = !changed;
    print.disabled = changed;
    quote.classList.toggle('pff-stale', changed);
  };
  form.addEventListener('input', update);
  form.addEventListener('change', update);
  window.addEventListener('pageshow', update);
  window.addEventListener('beforeprint', update);
  print.addEventListener('click', () => {
    update();
    if (!print.disabled) window.print();
  });
  update();
})();
