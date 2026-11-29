if (navigator.serviceWorker) {
  var base = document.documentElement.dataset.base || '';
  navigator.serviceWorker.register(base + '/sw.js', { scope: base + '/' });
}
