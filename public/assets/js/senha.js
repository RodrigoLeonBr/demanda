// Mostrar/ocultar senha e requisitos da nova senha (a validação de verdade é no servidor).
document.querySelectorAll('.alternar-senha').forEach(function (b) {
    var campos = b.getAttribute('aria-controls').split(' ').map(function (id) { return document.getElementById(id); });
    b.addEventListener('click', function () {
        var ver = b.getAttribute('aria-pressed') !== 'true';
        campos.forEach(function (c) { if (c) c.type = ver ? 'text' : 'password'; });
        b.setAttribute('aria-pressed', ver ? 'true' : 'false');
        b.textContent = ver ? 'Ocultar' : 'Mostrar';
    });
});

(function () {
    var lista = document.getElementById('requisitos');
    var senha = document.getElementById('senha');
    var conf = document.getElementById('confirmacao');
    if (!lista || !senha || !conf) return;
    function conferir() {
        var s = senha.value;
        var regras = {
            tamanho: s.length >= 12,
            mistura: /[a-zA-Z]/.test(s) && /\d/.test(s),
            iguais: s !== '' && s === conf.value
        };
        lista.querySelectorAll('li').forEach(function (li) {
            var ok = regras[li.dataset.req];
            li.classList.toggle('ok', ok);
            li.querySelector('.sr-only').textContent = ok ? ', atendido' : ', pendente';
        });
    }
    senha.addEventListener('input', conferir);
    conf.addEventListener('input', conferir);
}());
