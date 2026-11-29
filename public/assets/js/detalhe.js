(function () {
  'use strict';

  try {
    localStorage.removeItem('scda.captura.rascunho');
  } catch (e) {
    /* ignorar */
  }

  var destino = document.getElementById('status-destino');
  var motivo = document.getElementById('campos-motivo');
  var aguardando = document.getElementById('campos-aguardando');
  var concluida = document.getElementById('campos-concluida');
  if (!destino || !motivo || !aguardando || !concluida) {
    return;
  }

  function atualizarCondicionais() {
    var val = destino.value;
    if (val === 'aguardando_terceiros' || val === 'arquivada') {
      motivo.removeAttribute('hidden');
    } else {
      motivo.setAttribute('hidden', '');
    }
    if (val === 'aguardando_terceiros') {
      aguardando.removeAttribute('hidden');
    } else {
      aguardando.setAttribute('hidden', '');
    }
    if (val === 'concluida') {
      concluida.removeAttribute('hidden');
    } else {
      concluida.setAttribute('hidden', '');
    }
  }

  destino.addEventListener('change', atualizarCondicionais);
  atualizarCondicionais();
})();