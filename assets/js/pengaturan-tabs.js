(function () {
  'use strict';

  var navigasi = document.querySelector('[data-pengaturan-tabs]');
  if (!navigasi) return;

  var tab = Array.prototype.slice.call(navigasi.querySelectorAll('[data-pengaturan-tab]'));
  var panel = Array.prototype.slice.call(document.querySelectorAll('[data-pengaturan-panel]'));
  var isianTab = document.getElementById('tab-aktif');
  var aktif = 'umum';

  function aturBantalanUjung(terpilih) {
    if (!tab.length) return;
    var gaya = window.getComputedStyle(navigasi);
    var jarak = parseFloat(gaya.columnGap) || 0;
    var lebarIsi = tab.reduce(function (total, item) { return total + item.offsetWidth; }, 0)
      + jarak * Math.max(0, tab.length - 1);
    var indeks = tab.indexOf(terpilih);

    if (lebarIsi <= navigasi.clientWidth) {
      navigasi.style.paddingLeft = '0px';
      navigasi.style.paddingRight = '0px';
      return;
    }

    var kiri = Math.max(0, (navigasi.clientWidth - tab[0].offsetWidth) / 2);
    var kanan = Math.max(0, (navigasi.clientWidth - tab[tab.length - 1].offsetWidth) / 2);
    navigasi.style.paddingLeft = indeks === 0 ? '0px' : kiri + 'px';
    navigasi.style.paddingRight = indeks === tab.length - 1 ? '0px' : kanan + 'px';
  }

  function tengahkanTab(tombol) {
    var indeks = tab.indexOf(tombol);
    var maks = Math.max(0, navigasi.scrollWidth - navigasi.clientWidth);
    var kiri;

    if (indeks === 0) {
      kiri = 0;
    } else if (indeks === tab.length - 1) {
      kiri = maks;
    } else {
      var kotakNav = navigasi.getBoundingClientRect();
      var kotakTab = tombol.getBoundingClientRect();
      kiri = navigasi.scrollLeft + kotakTab.left - kotakNav.left
        - (navigasi.clientWidth - kotakTab.width) / 2;
    }
    kiri = Math.max(0, Math.min(maks, kiri));

    var tanpaAnimasi = indeks === 0 || indeks === tab.length - 1
      || (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    if (tanpaAnimasi) {
      navigasi.scrollLeft = kiri;
      if (indeks === 0 || indeks === tab.length - 1) {
        window.requestAnimationFrame(function () {
          window.requestAnimationFrame(function () {
            navigasi.scrollLeft = indeks === 0
              ? 0 : Math.max(0, navigasi.scrollWidth - navigasi.clientWidth);
          });
        });
      }
    } else if (typeof navigasi.scrollTo === 'function') {
      var gerak = 'smooth';
      navigasi.scrollTo({ left: kiri, behavior: gerak });
    } else {
      navigasi.scrollLeft = kiri;
    }
  }

  function pilih(kunci, fokus) {
    if (!tab.some(function (item) { return item.dataset.pengaturanTab === kunci; })) return;
    aktif = kunci;
    if (isianTab) isianTab.value = kunci;

    var tabTerpilih = null;
    tab.forEach(function (item) {
      var terpilih = item.dataset.pengaturanTab === kunci;
      item.setAttribute('aria-selected', terpilih ? 'true' : 'false');
      item.classList.toggle('is-aktif', terpilih);
      item.tabIndex = terpilih ? 0 : -1;
      if (terpilih) {
        tabTerpilih = item;
      }
    });
    if (tabTerpilih) {
      aturBantalanUjung(tabTerpilih);
      if (fokus) tabTerpilih.focus();
      tengahkanTab(tabTerpilih);
    }
    panel.forEach(function (item) {
      item.hidden = item.dataset.pengaturanPanel !== kunci;
    });

    if (window.history && window.history.replaceState) {
      window.history.replaceState(null, '', '#' + kunci);
    }
  }

  navigasi.addEventListener('click', function (event) {
    var tombol = event.target.closest('[data-pengaturan-tab]');
    if (tombol) pilih(tombol.dataset.pengaturanTab, false);
  });

  navigasi.addEventListener('keydown', function (event) {
    var indeks = tab.indexOf(document.activeElement);
    if (indeks < 0) return;

    if (event.key === 'ArrowRight' || event.key === 'ArrowLeft') {
      event.preventDefault();
      var langkah = event.key === 'ArrowRight' ? 1 : -1;
      pilih(tab[(indeks + langkah + tab.length) % tab.length].dataset.pengaturanTab, true);
    } else if (event.key === 'Home' || event.key === 'End') {
      event.preventDefault();
      var tujuan = event.key === 'Home' ? tab[0] : tab[tab.length - 1];
      pilih(tujuan.dataset.pengaturanTab, true);
    }
  });

  var dariHash = window.location.hash.slice(1);
  pilih(dariHash || aktif, false);

  window.addEventListener('resize', function () {
    var terpilih = tab.find(function (item) { return item.dataset.pengaturanTab === aktif; });
    if (terpilih) {
      aturBantalanUjung(terpilih);
      tengahkanTab(terpilih);
    }
  }, { passive: true });
})();
