// Comportamentos que antes ficavam em atributos on*: assim a CSP pode bloquear todo script inline.
document.addEventListener('submit', (e) => {
  const msg = e.target.dataset.confirmar;
  if (msg && !confirm(msg)) e.preventDefault();
});
document.addEventListener('change', (e) => {
  if (e.target.matches('[data-auto-envio]')) e.target.form.submit();
});
document.addEventListener('click', (e) => {
  if (e.target.closest('[data-imprimir]')) window.print();
});
