/* AbsenKu — skrip aplikasi.
   Menggantikan jQuery, bootstrap.bundle.js, dan adminlte.js.
   Tanpa dependensi. ~4 KB. */

(function () {
  'use strict';

  /* --- Tema global (terang / gelap / sistem) ----------------------------- */
  (function temaGlobal() {
    var KEY = 'absenku-tema';
    function mode() {
      try { return localStorage.getItem(KEY) || 'system'; } catch (e) { return 'system'; }
    }
    function resolved(m) {
      if (m === 'dark') return 'dark';
      if (m === 'light') return 'light';
      return (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches)
        ? 'dark' : 'light';
    }
    function syncMeta(r) {
      var meta = document.getElementById('meta-theme-color');
      if (meta) {
        var warna = r === 'dark'
          ? meta.getAttribute('data-color-dark')
          : meta.getAttribute('data-color-light');
        meta.setAttribute('content', warna || (r === 'dark' ? '#000000' : '#ffffff'));
      }
      try {
        var apple = document.querySelector('meta[name="apple-mobile-web-app-status-bar-style"]');
        if (apple) apple.setAttribute('content', r === 'dark' ? 'black-translucent' : 'default');
      } catch (e) {}
    }
    function syncToggle(r) {
      document.querySelectorAll('[data-ganti-tema]').forEach(function (b) {
        var gelap = r === 'dark';
        b.setAttribute('aria-label', gelap ? 'Ganti ke tema terang' : 'Ganti ke tema gelap');
        b.setAttribute('title', gelap ? 'Ganti ke tema terang' : 'Ganti ke tema gelap');
      });
    }
    function apply(m, animate) {
      var r = resolved(m);
      var html = document.documentElement;
      if (animate) html.classList.add('tema-anim');
      html.setAttribute('data-tema', r);
      html.setAttribute('data-tema-mode', m);
      syncMeta(r);
      syncToggle(r);
      if (animate) {
        setTimeout(function () { html.classList.remove('tema-anim'); }, 280);
      }
    }
    // Sync meta on load
    apply(mode(), false);

    // Listen system preference when mode = system
    if (window.matchMedia) {
      try {
        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', function () {
          if (mode() === 'system') apply('system', true);
        });
      } catch (e) {
        try {
          window.matchMedia('(prefers-color-scheme: dark)').addListener(function () {
            if (mode() === 'system') apply('system', true);
          });
        } catch (e2) {}
      }
    }

    // Expose for halaman pengaturan
    window.AbsenKuTema = {
      mode: mode,
      apply: function (m) {
        try { localStorage.setItem(KEY, m); } catch (e) {}
        apply(m, true);
      },
      resolved: function () { return resolved(mode()); }
    };
  })();


  /* --- Menu samping di layar sempit ------------------------------------- */

  var rail = document.getElementById('rail');
  var tombolMenu = document.getElementById('buka-menu');
  var tabir;

  function bukaMenu() {
    if (!rail) return;
    rail.setAttribute('data-buka', '');
    tombolMenu.setAttribute('aria-expanded', 'true');
    tabir = document.createElement('div');
    tabir.className = 'tabir';
    tabir.addEventListener('click', tutupMenu);
    document.body.appendChild(tabir);
  }

  function tutupMenu() {
    if (!rail) return;
    rail.removeAttribute('data-buka');
    tombolMenu.setAttribute('aria-expanded', 'false');
    if (tabir) { tabir.remove(); tabir = null; }
  }

  if (tombolMenu) {
    tombolMenu.addEventListener('click', function () {
      rail.hasAttribute('data-buka') ? tutupMenu() : bukaMenu();
    });
  }

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') tutupMenu();
  });

  /* --- Konfirmasi aksi merusak -------------------------------------------
     Dipakai lewat  <button data-tanya="Hapus absensi 14 Maret?">
     Aksi merusak sekarang selalu POST + token CSRF, jadi ini murni lapisan
     ramah pengguna, bukan pengamanan.                                     */

  /* Dialog konfirmasi (ganti window.confirm) */
  function dialogApp(pesan, opsi) {
    opsi = opsi || {};
    return new Promise(function (resolve) {
      var lat = document.getElementById('dialog-app-latar');
      if (!lat) {
        lat = document.createElement('div');
        lat.id = 'dialog-app-latar';
        lat.className = 'dialog-app-latar';
        lat.innerHTML = '<div class="dialog-app" role="dialog" aria-modal="true">'
          + '<h3 id="dialog-app-judul">Konfirmasi</h3>'
          + '<p id="dialog-app-pesan"></p>'
          + '<div class="dialog-app-aksi">'
          + '<button type="button" class="btn btn--garis" id="dialog-app-batal">Batal</button>'
          + '<button type="button" class="btn btn--bahaya" id="dialog-app-ok">Ya</button>'
          + '</div></div>';
        document.body.appendChild(lat);
      }
      var judul = document.getElementById('dialog-app-judul');
      var isi = document.getElementById('dialog-app-pesan');
      var ok = document.getElementById('dialog-app-ok');
      var batal = document.getElementById('dialog-app-batal');
      judul.textContent = opsi.judul || 'Konfirmasi';
      isi.textContent = pesan || '';
      ok.textContent = opsi.ok || 'Ya';
      batal.textContent = opsi.batal || 'Batal';
      ok.className = 'btn ' + (opsi.bahaya === false ? 'btn--utama' : 'btn--bahaya');
      lat.removeAttribute('hidden');

      function tutup(hasil) {
        lat.setAttribute('hidden', '');
        ok.onclick = batal.onclick = lat.onclick = null;
        resolve(hasil);
      }
      ok.onclick = function () { tutup(true); };
      batal.onclick = function () { tutup(false); };
      lat.onclick = function (ev) { if (ev.target === lat) tutup(false); };
    });
  }
  window.AbsenKuDialog = dialogApp;

  document.addEventListener('click', function (e) {
    var t = e.target.closest('[data-tanya]');
    if (!t) return;
    e.preventDefault();
    e.stopPropagation();
    var pesan = t.getAttribute('data-tanya') || 'Lanjutkan?';
    dialogApp(pesan, { judul: 'Konfirmasi aksi' }).then(function (ya) {
      if (!ya) return;
      if (t.tagName === 'A' && t.href) {
        location.href = t.href;
        return;
      }
      if (t.tagName === 'BUTTON' && t.type === 'submit') {
        var f = t.closest('form');
        if (f) {
          if (typeof f.requestSubmit === 'function') f.requestSubmit(t);
          else f.submit();
        }
        return;
      }
      if (t.tagName === 'BUTTON' && t.form) {
        if (typeof t.form.requestSubmit === 'function') t.form.requestSubmit(t);
        else t.form.submit();
      }
    });
  }, true);

  /* Logout ditangani blok navigasi terkunci (location.replace) */

  /* --- Cegah kirim ganda -------------------------------------------------- */

  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (f.hasAttribute('data-terkirim')) { e.preventDefault(); return; }
    f.setAttribute('data-terkirim', '');
    var tbl = f.querySelector('button[type=submit], .btn[type=submit]');
    if (tbl) {
      tbl.setAttribute('aria-disabled', 'true');
      tbl.dataset.teksAsli = tbl.textContent;
      tbl.textContent = 'Menyimpan…';
    }
    // Kalau navigasi dibatalkan (mis. validasi server), pulihkan tombol.
    setTimeout(function () {
      f.removeAttribute('data-terkirim');
      if (tbl) { tbl.removeAttribute('aria-disabled'); tbl.textContent = tbl.dataset.teksAsli; }
    }, 12000);
  });

  /* --- Lihat kata sandi --------------------------------------------------- */

  document.addEventListener('click', function (e) {
    var t = e.target.closest('.sandi-lihat');
    if (!t) return;
    var inp = t.parentNode.querySelector('input');
    var buka = inp.type === 'password';
    inp.type = buka ? 'text' : 'password';
    t.setAttribute('aria-label', buka ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
    t.setAttribute('aria-pressed', buka ? 'true' : 'false');
    t.querySelectorAll('svg').forEach(function (s, i) {
      s.classList.toggle('sembunyi', buka ? i === 0 : i === 1);
    });
    inp.focus();
  });

  /* Semua kolom kata sandi lain (ganti sandi, tambah akun, dsb.) ikut
     mendapat tombol lihat — kecuali API key di Pengaturan aplikasi. */
  var MATA = "<svg class=\"ikon ionicon\" viewBox=\"0 0 512 512\" width=\"1em\" height=\"1em\" aria-hidden=\"true\"><path d=\"M255.66 112c-77.94 0-157.89 45.11-220.83 135.33a16 16 0 00-.27 17.77C82.92 340.8 161.8 400 255.66 400c92.84 0 173.34-59.38 221.79-135.25a16.14 16.14 0 000-17.47C428.89 172.28 347.8 112 255.66 112z\" fill=\"none\" stroke=\"currentColor\" stroke-linecap=\"round\" stroke-linejoin=\"round\" stroke-width=\"32\"/><circle cx=\"256\" cy=\"256\" r=\"80\" fill=\"none\" stroke=\"currentColor\" stroke-miterlimit=\"10\" stroke-width=\"32\"/></svg>";
  var MATA_TUTUP = "<svg class=\"ikon ionicon sembunyi\" viewBox=\"0 0 512 512\" width=\"1em\" height=\"1em\" aria-hidden=\"true\"><path d=\"M432 448a15.92 15.92 0 01-11.31-4.69l-352-352a16 16 0 0122.62-22.62l352 352A16 16 0 01432 448zM255.66 384c-41.49 0-81.5-12.28-118.92-36.5-34.07-22-64.74-53.51-88.7-91v-.08c19.94-28.57 41.78-52.73 65.24-72.21a2 2 0 00.14-2.94L93.5 161.38a2 2 0 00-2.71-.12c-24.92 21-48.05 46.76-69.08 76.92a31.92 31.92 0 00-.64 35.54c26.41 41.33 60.4 76.14 98.28 100.65C162 402 207.9 416 255.66 416a239.13 239.13 0 0075.8-12.58 2 2 0 00.77-3.31l-21.58-21.58a4 4 0 00-3.83-1 204.8 204.8 0 01-51.16 6.47zM490.84 238.6c-26.46-40.92-60.79-75.68-99.27-100.53C349 110.55 302 96 255.66 96a227.34 227.34 0 00-74.89 12.83 2 2 0 00-.75 3.31l21.55 21.55a4 4 0 003.88 1 192.82 192.82 0 0150.21-6.69c40.69 0 80.58 12.43 118.55 37 34.71 22.4 65.74 53.88 89.76 91a.13.13 0 010 .16 310.72 310.72 0 01-64.12 72.73 2 2 0 00-.15 2.95l19.9 19.89a2 2 0 002.7.13 343.49 343.49 0 0068.64-78.48 32.2 32.2 0 00-.1-34.78z\"/><path d=\"M256 160a95.88 95.88 0 00-21.37 2.4 2 2 0 00-1 3.38l112.59 112.56a2 2 0 003.38-1A96 96 0 00256 160zM165.78 233.66a2 2 0 00-3.38 1 96 96 0 00115 115 2 2 0 001-3.38z\"/></svg>";
  document.querySelectorAll('input[type=password]').forEach(function (inp) {
    if (inp.closest('.sandi-bungkus') || inp.name === 'wa_key') return;
    var w = document.createElement('span');
    w.className = 'sandi-bungkus';
    inp.parentNode.insertBefore(w, inp);
    w.appendChild(inp);
    var b = document.createElement('button');
    b.type = 'button'; b.className = 'sandi-lihat';
    b.setAttribute('aria-label', 'Tampilkan kata sandi'); b.setAttribute('aria-pressed', 'false');
    b.innerHTML = MATA + MATA_TUTUP;
    w.appendChild(b);
  });

  /* --- Jam berjalan -------------------------------------------------------
     Hanya untuk tampilan. Jam yang dipakai menghitung denda diambil dari
     server, tidak pernah dari perangkat (lihat temuan K-4).               */

  var jamEl = document.querySelector('[data-jam]');
  if (jamEl) {
    var geser = parseInt(jamEl.getAttribute('data-jam'), 10) || 0; // detik: server - perangkat
    (function detak() {
      var d = new Date(Date.now() + geser * 1000);
      var p = function (n) { return String(n).padStart(2, '0'); };
      jamEl.textContent = p(d.getHours()) + ':' + p(d.getMinutes()) + ':' + p(d.getSeconds());
      setTimeout(detak, 1000 - (Date.now() % 1000));
    })();
  }

  /* --- Pilih periode ------------------------------------------------------
     <input type="month" data-periode> mengubah ?periode=MM-YYYY.          */

  document.addEventListener('click', function (e) {
    var pemicu = e.target.closest('[data-periode-trigger]');
    if (!pemicu) return;

    var input = document.getElementById(pemicu.getAttribute('data-periode-trigger'));
    if (!input) {
      console.error('Input periode tidak ditemukan.');
      return;
    }

    if (typeof input.showPicker === 'function') {
      input.showPicker();
    } else {
      input.focus();
      input.click();
    }
  });

  document.addEventListener('change', function (e) {
    var t = e.target;
    if (!t || !t.value) return;
    var u = new URL(location.href);

    // data-periode → ?periode=MM-YYYY (input type=month: YYYY-MM)
    if (t.hasAttribute('data-periode')) {
      var b = t.value.split('-');
      if (b.length >= 2) {
        u.searchParams.set('periode', b[1] + '-' + b[0]);
        location.href = u.toString();
      }
      return;
    }

    // data-tahun → ?tahun=YYYY (select hanya tahun)
    if (t.hasAttribute('data-tahun')) {
      var th = String(t.value).replace(/\D/g, '').slice(0, 4);
      if (th.length === 4) {
        u.searchParams.set('tahun', th);
        location.href = u.toString();
      }
    }
  });

  /* --- Pencarian tabel ----------------------------------------------------
     <input data-cari="#tabel-karyawan"> menyaring baris <tbody>.          */

  document.addEventListener('input', function (e) {
    var inp = e.target;
    if (!inp.hasAttribute || !inp.hasAttribute('data-cari')) return;
    var tabel = document.querySelector(inp.getAttribute('data-cari'));
    if (!tabel) return;
    var cari = inp.value.toLowerCase().trim();
    var ada = 0;
    /* Baris tabel (desktop) DAN kartu daftar (HP). Dulu hanya <tbody tr>,
       sehingga kotak cari di daftar berbentuk kartu tidak menyaring apa pun. */
    var baris = tabel.querySelectorAll('tbody tr, .panel-isi--rapat > .baris, :scope > .panel:not(.hanya-desktop), [data-cari-item]');
    var hitung = {};
    baris.forEach(function (tr) {
      var cocok = !cari || tr.textContent.toLowerCase().indexOf(cari) > -1;
      tr.classList.toggle('sembunyi', !cocok);
      if (cocok) ada++;
    });
    var pesan = tabel.parentNode.querySelector('[data-hasil-kosong]');
    if (pesan) pesan.classList.toggle('sembunyi', ada > 0);
  });

  /* --- Baris tabel bisa diklik (tabel admin desktop) ---------------------- */
  document.addEventListener('click', function (e) {
    var tr = e.target.closest && e.target.closest('tr[data-href]');
    if (!tr || e.target.closest('a, button, form, input, select')) return;
    location.href = tr.getAttribute('data-href');
  });

  /* --- Ganti tema terang / gelap neon --------------------------------------- */
  document.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('[data-ganti-tema]');
    if (!b) return;
    var gelap = document.documentElement.getAttribute('data-tema') !== 'dark';
    var mode = gelap ? 'dark' : 'light';
    if (window.AbsenKuTema) {
      window.AbsenKuTema.apply(mode);
    } else {
      document.documentElement.setAttribute('data-tema', mode);
      document.documentElement.setAttribute('data-tema-mode', mode);
      try { localStorage.setItem('absenku-tema', mode); } catch (x) {}
    }
    b.setAttribute('aria-label', gelap ? 'Ganti ke tema terang' : 'Ganti ke tema gelap');
    b.setAttribute('title', gelap ? 'Ganti ke tema terang' : 'Ganti ke tema gelap');
  });

  /* --- Service worker ----------------------------------------------------- */

  if ('serviceWorker' in navigator) {
    var base = document.querySelector('link[rel=manifest]');
    if (base) {
      navigator.serviceWorker.register(base.href.replace('manifest.json', 'sw.js'))
        .catch(function () { /* PWA opsional; aplikasi tetap jalan tanpa ini */ });
    }
  }
})();


  /* Tab bawah & tautan data-nav=replace: ganti history, jangan numpuk back */
  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('a');
    if (!a || !a.href) return;
    if (a.closest('.tabbar') || a.getAttribute('data-nav') === 'replace') {
      e.preventDefault();
      location.replace(a.href);
    }
  });



  /* --- Status GPS di beranda (sama pola dengan absen/kamera.php) -------- */
  (function () {
    var box = document.getElementById('status-gps');
    var teks = document.getElementById('teks-gps');
    if (!box || !teks) return;

    function setStatus(msg, siap) {
      teks.textContent = msg;
      if (siap) box.setAttribute('data-siap', '1');
      else box.removeAttribute('data-siap');
    }

    /* Konteks aman: HTTPS atau localhost — tanpa ini browser menolak GPS */
    var aman = window.isSecureContext === true
      || location.protocol === 'https:'
      || location.hostname === 'localhost'
      || location.hostname === '127.0.0.1';

    if (!navigator.geolocation) {
      setStatus('Perangkat tidak mendukung GPS', false);
      return;
    }
    if (!aman) {
      setStatus('GPS butuh HTTPS (buka via https://…)', false);
      return;
    }

    setStatus('Mencari lokasi…', false);

    var watchId = navigator.geolocation.watchPosition(
      function (p) {
        var acc = Math.round(p.coords.accuracy || 0);
        setStatus('Lokasi terkunci, ±' + acc + ' m', true);
        window.__absensi_gps = {
          lat: p.coords.latitude,
          lng: p.coords.longitude,
          acc: p.coords.accuracy
        };
        /* Setelah terkunci, cukup pantau jarang — biarkan watch jalan
           agar akurasi membaik di area toko */
      },
      function (err) {
        var m = 'Lokasi gagal';
        if (err) {
          if (err.code === 1) {
            m = 'Izin lokasi ditolak — aktifkan di setelan browser/HP';
          } else if (err.code === 2) {
            m = 'Lokasi tidak tersedia — nyalakan GPS HP';
          } else if (err.code === 3) {
            m = 'GPS timeout — coba di area terbuka';
          } else if (err.message) {
            m = 'Lokasi: ' + err.message;
          }
        }
        setStatus(m, false);
      },
      /* Opsi sama seperti halaman kamera absen */
      { enableHighAccuracy: true, maximumAge: 0, timeout: 20000 }
    );

    /* Bersihkan watch saat tinggalkan halaman */
    window.addEventListener('pagehide', function () {
      try { navigator.geolocation.clearWatch(watchId); } catch (e) {}
    });
  })();

/* ===== Gestur dan konfirmasi logout ===================================== */
(function () {
  'use strict';

  document.addEventListener('gesturestart', function (e) { e.preventDefault(); }, { passive: false });
  document.addEventListener('dblclick', function (e) { e.preventDefault(); }, { passive: false });

  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('a[href*="logout.php"]');
    if (!a) return;
    e.preventDefault();
    e.stopPropagation();
    window.AbsenKuDialog('Apakah Anda yakin ingin keluar dari akun?', {
      judul: 'Konfirmasi keluar',
      ok: 'Keluar'
    }).then(function (ya) {
      if (ya) location.replace(a.href);
    });
  }, true);
})();

/* Notifikasi: lonceng membuka halaman ?module=notifikasi */


/* Page transition spinner */
(function () {
  var spin = document.getElementById('page-spinner');
  if (!spin) return;

  var jaga = null;

  function show() {
    spin.hidden = false;
    spin.removeAttribute('hidden');
    document.body.classList.add('is-page-loading');

    /* Jangan biarkan indikator formulir tertahan jika halaman tidak berpindah. */
    clearTimeout(jaga);
    jaga = setTimeout(hide, 15000);
  }
  function hide() {
    clearTimeout(jaga);
    spin.hidden = true;
    spin.setAttribute('hidden', '');
    document.body.classList.remove('is-page-loading');
  }

  window.addEventListener('pageshow', hide);
  window.addEventListener('pagehide', show);

  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (f && f.hasAttribute && f.hasAttribute('data-unduh')) return;
    show();
  }, true);
})();
