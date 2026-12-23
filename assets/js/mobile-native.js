/* AbsenKu Modern Native Mobile interactions — presentation & mobile back navigation. */
(function () {
  'use strict';
  var root = document.documentElement;
  root.classList.add('native-mobile-ready');

  /* Efek tekan halus pada tombol & baris menu */
  document.addEventListener('pointerdown', function (e) {
    var t = e.target.closest('button,.btn,.tile-ikon,.tabbar a,.baris,.menu-row');
    if (!t || t.disabled) return;
    t.classList.add('is-pressed');
  }, { passive: true });
  ['pointerup', 'pointercancel', 'pointerleave'].forEach(function (n) {
    document.addEventListener(n, function (e) {
      var t = e.target.closest && e.target.closest('.is-pressed');
      if (t) t.classList.remove('is-pressed');
    }, { passive: true });
  });

  if (window.visualViewport) {
    var update = function () {
      root.style.setProperty('--visual-height', window.visualViewport.height + 'px');
    };
    window.visualViewport.addEventListener('resize', update, { passive: true });
    update();
  }

  document.querySelectorAll('button,a').forEach(function (el) {
    if (!el.getAttribute('aria-label') && !el.textContent.trim() && el.title) {
      el.setAttribute('aria-label', el.title);
    }
  });

  /* Toast singkat untuk pesan navigasi mobile */
  var toastTimer = null;
  function tampilToast(pesan) {
    var el = document.getElementById('native-toast');
    if (!el) {
      el = document.createElement('div');
      el.id = 'native-toast';
      el.setAttribute('role', 'status');
      el.setAttribute('aria-live', 'polite');
      el.style.cssText = 'position:fixed;left:50%;bottom:calc(92px + env(safe-area-inset-bottom));transform:translateX(-50%);background:rgba(15,23,42,.92);color:#fff;padding:10px 16px;border-radius:999px;font-size:12.5px;font-weight:600;z-index:9999;box-shadow:0 10px 28px rgba(0,0,0,.28);max-width:calc(100% - 32px);text-align:center;transition:opacity .2s ease;';
      document.body.appendChild(el);
    }
    el.textContent = pesan;
    el.style.opacity = '1';
    el.style.display = 'block';
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () {
      el.style.opacity = '0';
      setTimeout(function () { el.style.display = 'none'; }, 220);
    }, 2400);
  }

  var app = document.querySelector('.app');
  if (!app) return;

  var homeUrl = window.location.pathname + '?module=home';
  var isHome = document.body.classList.contains('mod-home');
  var backButton = document.querySelector('.topbar a[aria-label="Kembali"]');
  var backUrl = backButton && backButton.href ? backButton.href : homeUrl;

  /* Tombol kembali selalu menuju induk yang ditentukan halaman, bukan history acak. */
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('a[aria-label="Kembali"]');
    if (!btn) return;
    e.preventDefault();
    window.location.replace(btn.href || homeUrl);
  }, true);

  document.addEventListener('click', function (e) {
    var link = e.target.closest('.tabbar a, a[data-nav="replace"]');
    if (!link || !link.href) return;
    e.preventDefault();
    window.location.replace(link.href);
  }, true);

  /* Back perangkat kembali ke induk; Back di Beranda mencoba menutup PWA saja. */
  if (window.history && window.history.pushState) {
    try {
      window.history.pushState({ absenkuBackTrap: true }, document.title, window.location.href);
      window.addEventListener('popstate', function () {
        if (!isHome) {
          window.location.replace(backUrl);
          return;
        }
        try {
          window.history.replaceState({ absenkuHome: true }, document.title, homeUrl);
          window.close();
        } catch (error) {
          console.warn('Aplikasi tidak dapat ditutup otomatis:', error);
        }
        window.setTimeout(function () {
          if (!document.hidden) tampilToast('Aplikasi tidak dapat ditutup otomatis. Tutup PWA; sesi tetap aktif.');
        }, 250);
      });
    } catch (error) {
      console.warn('Navigasi Back aplikasi tidak dapat diinisialisasi:', error);
    }
  }
})();
