// Pede confirmação antes de enviar qualquer form com data-confirmar="mensagem".
document.addEventListener('submit', function (ev) {
  var msg = ev.target.getAttribute('data-confirmar');
  if (msg && !window.confirm(msg)) {
    ev.preventDefault();
  }
});
