(function () {
  'use strict';

  var PASSO = 5;
  var BASE = document.documentElement.dataset.base || '';

  document.addEventListener('DOMContentLoaded', function () {
    mostrarMais('lista-prioridades', 'btn-mais-prio');
    mostrarMais('lista-proximos', 'btn-mais-prox');
    iniciaDrag('lista-prioridades');
  });

  function mostrarMais(listaId, btnId) {
    var lista = document.getElementById(listaId);
    var btn = document.getElementById(btnId);
    if (!lista || !btn) { return; }

    var items = Array.prototype.slice.call(lista.querySelectorAll('.item-painel'));
    if (items.length <= PASSO) { return; }

    var visiveis = PASSO;

    function atualizar() {
      items.forEach(function (el, i) { el.hidden = i >= visiveis; });
      var restam = items.length - visiveis;
      if (restam <= 0) {
        btn.hidden = true;
      } else {
        btn.hidden = false;
        btn.textContent = 'Mostrar mais ' + Math.min(PASSO, restam) + ' de ' + restam;
      }
    }

    atualizar();
    btn.addEventListener('click', function () { visiveis += PASSO; atualizar(); });
  }

  function iniciaDrag(listaId) {
    var lista = document.getElementById(listaId);
    if (!lista) { return; }

    var arrastando = null;

    lista.addEventListener('dragstart', function (e) {
      arrastando = e.target.closest('.item-painel');
      if (!arrastando) { return; }
      arrastando.classList.add('drag-ativo');
      e.dataTransfer.effectAllowed = 'move';
    });

    lista.addEventListener('dragover', function (e) {
      if (!arrastando) { return; }
      e.preventDefault();
      var alvo = e.target.closest('.item-painel');
      if (!alvo || alvo === arrastando) { return; }
      var r = alvo.getBoundingClientRect();
      if (e.clientY < r.top + r.height / 2) {
        lista.insertBefore(arrastando, alvo);
      } else {
        alvo.after(arrastando);
      }
    });

    lista.addEventListener('dragleave', function (e) {
      var alvo = e.target.closest('.item-painel');
      if (alvo) { alvo.classList.remove('drag-sobre'); }
    });

    lista.addEventListener('dragend', function () {
      if (arrastando) {
        arrastando.classList.remove('drag-ativo');
        arrastando = null;
      }
      salvarOrdem(lista);
    });
  }

  function salvarOrdem(lista) {
    var ids = Array.prototype.slice
      .call(lista.querySelectorAll('.item-painel[data-id]'))
      .map(function (el) { return parseInt(el.dataset.id, 10); });
    if (ids.length === 0) { return; }
    fetch(BASE + '/api/painel/ordem', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ ids: ids }),
    });
  }
}());
