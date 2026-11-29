(function () {
  'use strict';

  var CHAVE = 'scda.captura.rascunho';
  var form = document.getElementById('form-captura');
  if (!form) {
    return;
  }

  var rotulosRef = {
    '1doc': 'Nº do protocolo 1DOC',
    email: 'Assunto ou thread do e-mail',
    reuniao: 'Reunião de origem',
    whatsapp: 'Referência de origem (opcional)',
    presencial: 'Referência de origem (opcional)',
    interno: 'Referência de origem (opcional)',
    outro: 'Referência de origem (opcional)',
  };

  function limparLista(lista) {
    while (lista.firstChild) {
      lista.removeChild(lista.firstChild);
    }
  }

  function dataSpComDias(dias) {
    var base = new Date();
    base.setUTCDate(base.getUTCDate() + dias);
    var partes = new Intl.DateTimeFormat('en-CA', {
      timeZone: 'America/Sao_Paulo',
      year: 'numeric',
      month: '2-digit',
      day: '2-digit',
    }).formatToParts(base);
    var ano = '';
    var mes = '';
    var dia = '';
    partes.forEach(function (p) {
      if (p.type === 'year') {
        ano = p.value;
      } else if (p.type === 'month') {
        mes = p.value;
      } else if (p.type === 'day') {
        dia = p.value;
      }
    });
    return ano + '-' + mes + '-' + dia;
  }

  function serializar() {
    var dados = {};
    Array.prototype.forEach.call(form.elements, function (el) {
      if (!el.name || el.name === '_csrf' || el.type === 'submit' || el.type === 'button') {
        return;
      }
      if (el.type === 'radio') {
        if (el.checked) {
          dados[el.name] = el.value;
        }
        return;
      }
      if (el.type === 'checkbox') {
        dados[el.name] = el.checked ? el.value : '';
        return;
      }
      dados[el.name] = el.value;
    });
    try {
      localStorage.setItem(CHAVE, JSON.stringify(dados));
    } catch (e) {
      /* ignorar quota */
    }
  }

  function restaurar() {
    var bruto;
    try {
      bruto = localStorage.getItem(CHAVE);
    } catch (e) {
      return;
    }
    if (!bruto) {
      return;
    }
    var dados;
    try {
      dados = JSON.parse(bruto);
    } catch (e2) {
      return;
    }
    Object.keys(dados).forEach(function (nome) {
      if (nome === '_csrf') {
        return;
      }
      var valor = dados[nome];
      var els = form.elements[nome];
      if (!els) {
        return;
      }
      if (els.length && els.type !== 'select-one' && els.type !== 'textarea') {
        Array.prototype.forEach.call(els, function (el) {
          if (el.type === 'radio') {
            el.checked = el.value === valor;
          }
        });
        return;
      }
      var el = els;
      if (el.type === 'checkbox') {
        el.checked = valor === el.value;
      } else {
        el.value = valor;
      }
    });
    atualizarReferencia();
    atualizarPrazo();
    atualizarEsforco();
    atualizarBotao();
  }

  function atualizarReferencia() {
    var sel = document.getElementById('canal_origem');
    var rotulo = document.getElementById('rotulo-referencia');
    if (!sel || !rotulo) {
      return;
    }
    rotulo.textContent = rotulosRef[sel.value] || 'Nº do protocolo 1DOC';
  }

  function prazoDefinido() {
    var marcado = form.querySelector('input[name="prazo_status"]:checked');
    return marcado && marcado.value === 'definido';
  }

  function atualizarPrazo() {
    var bloco = document.getElementById('bloco-data-prazo');
    if (!bloco) {
      return;
    }
    if (prazoDefinido()) {
      bloco.removeAttribute('hidden');
    } else {
      bloco.setAttribute('hidden', '');
    }
    atualizarBotao();
  }

  function atualizarEsforco() {
    var sel = document.getElementById('esforco_estimado_min');
    var aviso = document.getElementById('aviso-esforco');
    if (!sel || !aviso) {
      return;
    }
    if (sel.value === '90') {
      aviso.removeAttribute('hidden');
    } else {
      aviso.setAttribute('hidden', '');
    }
  }

  function atualizarBotao() {
    var btn = document.getElementById('btn-registrar');
    if (!btn) {
      return;
    }
    var titulo = (document.getElementById('titulo') || {}).value || '';
    var origem = (document.getElementById('canal_origem') || {}).value || '';
    var proxima = (document.getElementById('proxima_acao') || {}).value || '';
    var dataOk = true;
    if (prazoDefinido()) {
      dataOk = !!((document.getElementById('prazo_data') || {}).value || '');
    }
    btn.disabled = titulo.trim() === '' || origem === '' || proxima.trim() === '' || !dataOk;
  }

  function sugerirSolicitante() {
    var input = document.getElementById('solicitante_nome');
    var lista = document.getElementById('sugestoes-solicitante');
    if (!input || !lista) {
      return;
    }
    var termo = input.value.trim();
    if (termo.length < 3) {
      lista.setAttribute('hidden', '');
      limparLista(lista);
      return;
    }
    fetch((document.documentElement.dataset.base || '') + '/pessoas/sugerir?q=' + encodeURIComponent(termo), { credentials: 'same-origin' })
      .then(function (r) {
        return r.json();
      })
      .then(function (itens) {
        limparLista(lista);
        itens.forEach(function (item) {
          var li = document.createElement('li');
          var btn = document.createElement('button');
          btn.type = 'button';
          btn.textContent = item.nome;
          btn.addEventListener('click', function () {
            input.value = item.nome;
            var hid = document.getElementById('solicitante_id');
            if (hid) {
              hid.value = String(item.id);
            }
            lista.setAttribute('hidden', '');
            limparLista(lista);
            serializar();
          });
          li.appendChild(btn);
          lista.appendChild(li);
        });
        if (itens.length > 0) {
          lista.removeAttribute('hidden');
        } else {
          lista.setAttribute('hidden', '');
        }
      })
      .catch(function () {
        lista.setAttribute('hidden', '');
        limparLista(lista);
      });
  }

  document.getElementById('canal_origem')?.addEventListener('change', function () {
    atualizarReferencia();
    atualizarBotao();
    serializar();
  });

  form.querySelectorAll('input[name="prazo_status"]').forEach(function (el) {
    el.addEventListener('change', function () {
      atualizarPrazo();
      serializar();
    });
  });

  document.querySelectorAll('.atalho-data').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var dias = parseInt(btn.getAttribute('data-dias') || '0', 10);
      var campo = document.getElementById('prazo_data');
      var radio = form.querySelector('input[name="prazo_status"][value="definido"]');
      if (!campo || !radio) {
        return;
      }
      radio.checked = true;
      campo.value = dataSpComDias(dias);
      atualizarPrazo();
      serializar();
      atualizarBotao();
    });
  });

  document.getElementById('btn-mais-campos')?.addEventListener('click', function () {
    var bloco = document.getElementById('mais-campos');
    if (bloco) {
      bloco.removeAttribute('hidden');
    }
  });

  document.getElementById('esforco_estimado_min')?.addEventListener('change', function () {
    atualizarEsforco();
    serializar();
  });

  document.getElementById('solicitante_nome')?.addEventListener('input', function () {
    var hid = document.getElementById('solicitante_id');
    if (hid) {
      hid.value = '';
    }
    sugerirSolicitante();
    serializar();
  });

  form.addEventListener('input', function () {
    serializar();
    atualizarBotao();
  });

  form.addEventListener('change', function () {
    serializar();
    atualizarBotao();
  });

  restaurar();
  atualizarReferencia();
  atualizarPrazo();
  atualizarEsforco();
  atualizarBotao();
})();