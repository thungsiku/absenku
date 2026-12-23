(function () {
  'use strict';

  var navigasi = Array.prototype.slice.call(document.querySelectorAll('.seg-tabs'));

  navigasi.forEach(function (wadah) {
    var tab = Array.prototype.slice.call(wadah.querySelectorAll('.seg-tab'));

    function aturBantalanUjung(aktif) {
      if (!tab.length) return;
      var gaya = window.getComputedStyle(wadah);
      var jarak = parseFloat(gaya.columnGap) || 0;
      var lebarIsi = tab.reduce(function (total, item) { return total + item.offsetWidth; }, 0)
        + jarak * Math.max(0, tab.length - 1);
      var indeks = tab.indexOf(aktif);

      if (lebarIsi <= wadah.clientWidth) {
        wadah.style.paddingLeft = '0px';
        wadah.style.paddingRight = '0px';
        return;
      }

      var kiri = Math.max(0, (wadah.clientWidth - tab[0].offsetWidth) / 2);
      var kanan = Math.max(0, (wadah.clientWidth - tab[tab.length - 1].offsetWidth) / 2);
      wadah.style.paddingLeft = indeks === 0 ? '0px' : kiri + 'px';
      wadah.style.paddingRight = indeks === tab.length - 1 ? '0px' : kanan + 'px';
    }

    function tengahkanAktif() {
      var aktif = tab.find(function (item) { return item.classList.contains('is-aktif'); });
      var indeks = tab.indexOf(aktif);
      if (indeks < 0) return;

      var maks = Math.max(0, wadah.scrollWidth - wadah.clientWidth);
      var kiri;
      if (indeks === 0) {
        kiri = 0;
      } else if (indeks === tab.length - 1) {
        kiri = maks;
      } else {
        var kotakNav = wadah.getBoundingClientRect();
        var kotakTab = aktif.getBoundingClientRect();
        kiri = wadah.scrollLeft + kotakTab.left - kotakNav.left
          - (wadah.clientWidth - kotakTab.width) / 2;
      }
      kiri = Math.max(0, Math.min(maks, kiri));

      var tanpaAnimasi = indeks === 0 || indeks === tab.length - 1
        || (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
      if (tanpaAnimasi) {
        wadah.scrollLeft = kiri;
        if (indeks === 0 || indeks === tab.length - 1) {
          window.requestAnimationFrame(function () {
            window.requestAnimationFrame(function () {
              wadah.scrollLeft = indeks === 0
                ? 0 : Math.max(0, wadah.scrollWidth - wadah.clientWidth);
            });
          });
        }
      } else if (typeof wadah.scrollTo === 'function') {
        var gerak = 'smooth';
        wadah.scrollTo({ left: kiri, behavior: gerak });
      } else {
        wadah.scrollLeft = kiri;
      }
    }

    var aktif = tab.find(function (item) { return item.classList.contains('is-aktif'); });
    aturBantalanUjung(aktif);
    tengahkanAktif();
    window.addEventListener('resize', function () {
      var aktif = tab.find(function (item) { return item.classList.contains('is-aktif'); });
      aturBantalanUjung(aktif);
      tengahkanAktif();
    }, { passive: true });
  });
})();
