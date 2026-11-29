// anti-FOUC: aplica tema e estado do nav antes do primeiro paint
(function () {
    var t = localStorage.getItem('tema');
    if (t === 'claro' || t === 'escuro') document.documentElement.setAttribute('data-tema', t);
    if (localStorage.getItem('nav-fechada') === '1') document.documentElement.classList.add('nav-fechada');
}());

function _temaAtual() {
    return document.documentElement.getAttribute('data-tema') ||
        (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'escuro' : 'claro');
}

function _sincBtnTema() {
    var escuro = _temaAtual() === 'escuro';
    document.querySelectorAll('.btn-tema').forEach(function (b) {
        b.textContent = escuro ? '☀' : '☽';
        b.title = escuro ? 'Mudar para claro' : 'Mudar para escuro';
        b.setAttribute('aria-label', b.title);
    });
}

document.addEventListener('DOMContentLoaded', function () {
    _sincBtnTema();

    document.querySelectorAll('.btn-tema').forEach(function (b) {
        b.addEventListener('click', function () {
            var novo = _temaAtual() === 'escuro' ? 'claro' : 'escuro';
            document.documentElement.setAttribute('data-tema', novo);
            localStorage.setItem('tema', novo);
            _sincBtnTema();
        });
    });

    var hamburgers = document.querySelectorAll('.nav-hamburger');
    var fechada = document.documentElement.classList.contains('nav-fechada');
    hamburgers.forEach(function (b) {
        b.setAttribute('aria-expanded', fechada ? 'false' : 'true');
        b.addEventListener('click', function () {
            var agora = document.documentElement.classList.toggle('nav-fechada');
            localStorage.setItem('nav-fechada', agora ? '1' : '');
            hamburgers.forEach(function (hb) { hb.setAttribute('aria-expanded', agora ? 'false' : 'true'); });
        });
    });
});
