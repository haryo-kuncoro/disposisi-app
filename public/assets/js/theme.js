/* Terapkan tema sebelum halaman dirender (mencegah kilatan terang saat dark mode). */
(function () {
  var t = null;
  try { t = localStorage.getItem('theme'); } catch (e) {}
  if (t !== 'light' && t !== 'dark') {
    t = (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light';
  }
  var d = document.documentElement;
  d.setAttribute('data-theme', t);
  d.setAttribute('data-bs-theme', t);
})();
