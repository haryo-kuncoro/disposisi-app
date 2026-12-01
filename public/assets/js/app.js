/* E-Disposisi — interaksi ringan (tanpa library tambahan selain Bootstrap & SweetAlert2) */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  var swalBase = {
    buttonsStyling: false, reverseButtons: true, showCancelButton: true,
    cancelButtonText: 'Batal',
    customClass: { confirmButton: 'btn btn-orange px-4 mx-1', cancelButton: 'btn btn-outline-navy px-4 mx-1' }
  };

  // Sidebar mobile
  $$('[data-toggle-sidebar]').forEach(function (b) {
    b.addEventListener('click', function () { document.body.classList.toggle('sidebar-open'); });
  });
  var bd = $('.sidebar-backdrop');
  if (bd) bd.addEventListener('click', function () { document.body.classList.remove('sidebar-open'); });

  // Flash -> toast / dialog
  var flash = $('#flash');
  if (flash && window.Swal) {
    var type = flash.getAttribute('data-type') || 'info';
    var msg = flash.getAttribute('data-message') || '';
    var long = msg.length > 120;
    if (long) {
      Swal.fire({ icon: type, text: msg, confirmButtonText: 'Mengerti', buttonsStyling: false,
        customClass: { confirmButton: 'btn btn-orange px-4' } });
    } else {
      Swal.fire({ toast: true, position: 'top-end', icon: type, title: msg, showConfirmButton: false,
        timer: type === 'error' ? 6000 : 3500, timerProgressBar: false });
    }
  }

  // Konfirmasi SweetAlert untuk form POST: <form data-swal data-title="" data-text="" data-icon="" ...>
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (!f.matches || !f.matches('form[data-swal]') || f.dataset.confirmed === '1') return;
    e.preventDefault();
    if (!window.Swal) { f.dataset.confirmed = '1'; f.submit(); return; }
    var o = Object.assign({}, swalBase, {
      title: f.dataset.title || 'Anda yakin?',
      text: f.dataset.text || undefined,
      icon: f.dataset.icon || 'question',
      confirmButtonText: f.dataset.confirmText || 'Ya, lanjutkan'
    });
    if (f.dataset.danger === '1') {
      o.customClass = { confirmButton: 'btn btn-danger px-4 mx-1', cancelButton: 'btn btn-outline-navy px-4 mx-1' };
    }
    if (f.dataset.input) {
      o.input = f.dataset.input;
      o.inputLabel = f.dataset.inputLabel || '';
      o.inputPlaceholder = f.dataset.inputPlaceholder || '';
      o.inputAttributes = { maxlength: '1000' };
      var must = f.dataset.inputRequired === '1', equal = f.dataset.inputEqual;
      o.inputValidator = function (v) {
        v = (v || '').trim();
        if (must && !v) return 'Kolom ini wajib diisi.';
        if (equal && v !== equal) return 'Ketik "' + equal + '" persis untuk melanjutkan.';
      };
    }
    Swal.fire(o).then(function (r) {
      if (!r.isConfirmed) return;
      if (f.dataset.input && f.dataset.inputTarget) {
        var t = f.querySelector('[name="' + f.dataset.inputTarget + '"]');
        if (t) t.value = r.value || '';
      }
      f.dataset.confirmed = '1';
      if (f.requestSubmit) f.requestSubmit(); else f.submit();
    });
  });

  // Cegah klik ganda pada form biasa
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (e.defaultPrevented || !f.matches || f.matches('[data-swal]:not([data-confirmed="1"])')) return;
    $$('button[type=submit]', f).forEach(function (b) { setTimeout(function () { b.disabled = true; }, 0); });
  });

  // Filter daftar penerima disposisi
  $$('[data-filter-list]').forEach(function (inp) {
    var list = $(inp.getAttribute('data-filter-list'));
    if (!list) return;
    inp.addEventListener('input', function () {
      var q = inp.value.toLowerCase();
      $$('.recipient-item', list).forEach(function (el) {
        el.style.display = el.textContent.toLowerCase().indexOf(q) > -1 ? '' : 'none';
      });
    });
  });

  // Tampilkan/sembunyikan password
  $$('[data-toggle-pass]').forEach(function (b) {
    b.addEventListener('click', function () {
      var i = $(b.getAttribute('data-toggle-pass'));
      if (!i) return;
      var show = i.type === 'password';
      i.type = show ? 'text' : 'password';
      b.innerHTML = '<i class="bi bi-eye' + (show ? '-slash' : '') + '"></i>';
    });
  });

  // Isi modal edit kategori
  $$('[data-edit-kategori]').forEach(function (b) {
    b.addEventListener('click', function () {
      var f = $('#formKategoriEdit');
      f.action = b.getAttribute('data-action');
      f.elements.nama.value = b.getAttribute('data-nama') || '';
      f.elements.kode.value = b.getAttribute('data-kode') || '';
      f.elements.keterangan.value = b.getAttribute('data-ket') || '';
    });
  });

  // Tampilkan nama berkas terpilih + peringatan ukuran
  $$('input[type=file][data-max-mb]').forEach(function (inp) {
    inp.addEventListener('change', function () {
      var max = parseFloat(inp.getAttribute('data-max-mb')) * 1048576;
      for (var i = 0; i < inp.files.length; i++) {
        if (inp.files[i].size > max && window.Swal) {
          Swal.fire({ icon: 'warning', title: 'Berkas terlalu besar', text: inp.files[i].name + ' melebihi batas ' + inp.getAttribute('data-max-mb') + ' MB.', buttonsStyling: false, customClass: { confirmButton: 'btn btn-orange px-4' } });
          inp.value = '';
          return;
        }
      }
    });
  });

  // Cetak
  $$('[data-print]').forEach(function (b) { b.addEventListener('click', function () { window.print(); }); });
})();

/* ---------- Tema terang/gelap ---------- */
(function () {
  'use strict';
  document.addEventListener('click', function (e) {
    var b = e.target.closest ? e.target.closest('[data-theme-toggle]') : null;
    if (!b) return;
    var cur = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
    var next = cur === 'dark' ? 'light' : 'dark';
    document.documentElement.setAttribute('data-theme', next);
    document.documentElement.setAttribute('data-bs-theme', next);
    try { localStorage.setItem('theme', next); } catch (err) {}
  });
})();

/* ---------- Captcha "Saya bukan robot" (proof-of-work SHA-256, tanpa layanan eksternal) ---------- */
(function () {
  'use strict';
  var box = document.getElementById('captcha');
  if (!box) return;

  // SHA-256 murni JS (sinkron) — crypto.subtle tidak tersedia pada HTTP non-localhost.
  var K = [], H0 = [];
  (function init() {
    var primes = [], n = 2;
    while (primes.length < 64) { var ok = true; for (var i = 0; i < primes.length; i++) { if (n % primes[i] === 0) { ok = false; break; } } if (ok) primes.push(n); n++; }
    for (var j = 0; j < 64; j++) K[j] = Math.floor((Math.cbrt(primes[j]) % 1) * 4294967296) >>> 0;
    for (var k = 0; k < 8; k++) H0[k] = Math.floor((Math.sqrt(primes[k]) % 1) * 4294967296) >>> 0;
  })();
  var W = new Uint32Array(64);
  function rotr(x, n) { return (x >>> n) | (x << (32 - n)); }
  function sha256words(bytes) {          // bytes: Uint8Array → Uint32Array(8)
    var len = bytes.length, total = ((len + 9 + 63) >> 6) << 6, buf = new Uint8Array(total);
    buf.set(bytes); buf[len] = 0x80;
    var bits = len * 8;
    buf[total - 4] = (bits >>> 24) & 255; buf[total - 3] = (bits >>> 16) & 255; buf[total - 2] = (bits >>> 8) & 255; buf[total - 1] = bits & 255;
    var h = H0.slice();
    for (var off = 0; off < total; off += 64) {
      for (var t = 0; t < 16; t++) W[t] = (buf[off + 4 * t] << 24) | (buf[off + 4 * t + 1] << 16) | (buf[off + 4 * t + 2] << 8) | buf[off + 4 * t + 3];
      for (t = 16; t < 64; t++) {
        var s0 = rotr(W[t - 15], 7) ^ rotr(W[t - 15], 18) ^ (W[t - 15] >>> 3);
        var s1 = rotr(W[t - 2], 17) ^ rotr(W[t - 2], 19) ^ (W[t - 2] >>> 10);
        W[t] = (W[t - 16] + s0 + W[t - 7] + s1) | 0;
      }
      var a = h[0], b = h[1], c = h[2], d = h[3], e = h[4], f = h[5], g = h[6], hh = h[7];
      for (t = 0; t < 64; t++) {
        var S1 = rotr(e, 6) ^ rotr(e, 11) ^ rotr(e, 25), ch = (e & f) ^ (~e & g);
        var t1 = (hh + S1 + ch + K[t] + W[t]) | 0;
        var S0 = rotr(a, 2) ^ rotr(a, 13) ^ rotr(a, 22), mj = (a & b) ^ (a & c) ^ (b & c);
        var t2 = (S0 + mj) | 0;
        hh = g; g = f; f = e; e = (d + t1) | 0; d = c; c = b; b = a; a = (t1 + t2) | 0;
      }
      h[0] = (h[0] + a) | 0; h[1] = (h[1] + b) | 0; h[2] = (h[2] + c) | 0; h[3] = (h[3] + d) | 0;
      h[4] = (h[4] + e) | 0; h[5] = (h[5] + f) | 0; h[6] = (h[6] + g) | 0; h[7] = (h[7] + hh) | 0;
    }
    return h;
  }
  function toBytes(s) { var u = new Uint8Array(s.length); for (var i = 0; i < s.length; i++) u[i] = s.charCodeAt(i); return u; }
  window.__sha256hex = function (s) { var h = sha256words(toBytes(s)), o = ''; for (var i = 0; i < 8; i++) o += ('00000000' + (h[i] >>> 0).toString(16)).slice(-8); return o; };

  var btn = document.getElementById('btn-masuk');
  var label = document.getElementById('captcha-label');
  var fNonce = document.getElementById('captcha_nonce');
  var fSol = document.getElementById('captcha_solusi');
  var busy = false, done = false;

  function state(cls, text) {
    box.classList.remove('is-busy', 'is-ok', 'is-err');
    if (cls) box.classList.add(cls);
    label.textContent = text;
    box.setAttribute('aria-checked', cls === 'is-ok' ? 'true' : 'false');
  }
  function gagal(msg) { busy = false; state('is-err', msg || 'Verifikasi gagal. Klik untuk mencoba lagi.'); }

  function solve(nonce, zeros, cb) {
    var zeroWords = Math.floor(zeros / 8), restBits = (zeros % 8) * 4, i = 0, started = Date.now();
    var mask = restBits ? (0xFFFFFFFF << (32 - restBits)) >>> 0 : 0;
    var prefix = nonce + ':';
    (function chunk() {
      var end = i + 3000;
      for (; i < end; i++) {
        var h = sha256words(toBytes(prefix + i)), ok = true;
        for (var w = 0; w < zeroWords; w++) { if (h[w] !== 0) { ok = false; break; } }
        if (ok && restBits && ((h[zeroWords] >>> 0) & mask) !== 0) ok = false;
        if (ok) { cb(String(i), Date.now() - started); return; }
      }
      setTimeout(chunk, 0);
    })();
  }

  function mulai() {
    if (busy || done) return;
    busy = true; state('is-busy', 'Memverifikasi…');
    var t0 = Date.now();
    fetch(box.getAttribute('data-url'), { credentials: 'same-origin', cache: 'no-store', headers: { 'Accept': 'application/json' } })
      .then(function (r) { if (!r.ok) throw new Error('http'); return r.json(); })
      .then(function (c) {
        solve(c.nonce, c.kesulitan, function (sol) {
          // jeda minimum agar server menerima (tantangan tidak boleh diselesaikan < 1 detik)
          var tunggu = Math.max(0, 1300 - (Date.now() - t0));
          setTimeout(function () {
            fNonce.value = c.nonce; fSol.value = sol;
            busy = false; done = true;
            state('is-ok', 'Terverifikasi — Anda bukan robot');
            if (btn) btn.disabled = false;
          }, tunggu);
        });
      })
      .catch(function () { gagal('Tidak dapat menghubungi server. Klik untuk mencoba lagi.'); });
  }
  box.addEventListener('click', mulai);
  box.addEventListener('keydown', function (e) { if (e.key === ' ' || e.key === 'Enter') { e.preventDefault(); mulai(); } });
})();
