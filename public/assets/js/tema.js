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
        b.innerHTML = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
            (escuro ? '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>'
                    : '<path d="M20 14.5A8 8 0 0 1 9.5 4a8 8 0 1 0 10.5 10.5z"/>') + '</svg>';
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
