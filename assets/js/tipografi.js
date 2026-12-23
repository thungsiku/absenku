(function () {
  'use strict';

  var root = document.documentElement;
  var body = document.body;
  if (!body) return;

  var elemenFont = new Map();
  var skala = parseInt(root.getAttribute('data-font-scale') || '100', 10);
  var pengaturWaktu = 0;

  function skalaSah(nilai) {
    nilai = parseInt(nilai, 10);
    return Number.isFinite(nilai) && nilai >= 80 && nilai <= 130 && nilai % 5 === 0
      ? nilai : 100;
  }

  function pulihkanFont() {
    elemenFont.forEach(function (data, elemen) {
      if (!elemen.isConnected) return;
      if (elemen.style.getPropertyValue('font-size') !== data.diterapkan
          || elemen.style.getPropertyPriority('font-size') !== 'important') return;
      if (data.asli) {
        elemen.style.setProperty('font-size', data.asli, data.prioritas);
      } else {
        elemen.style.removeProperty('font-size');
      }
    });
    elemenFont.clear();
  }

  function catatPohon() {
    var walker = document.createTreeWalker(body, NodeFilter.SHOW_ELEMENT);
    var elemen = body;
    while (elemen) {
      var ukuran = parseFloat(window.getComputedStyle(elemen).fontSize);
      if (Number.isFinite(ukuran)) {
        elemenFont.set(elemen, {
          dasar: ukuran,
          asli: elemen.style.getPropertyValue('font-size'),
          prioritas: elemen.style.getPropertyPriority('font-size'),
          diterapkan: ''
        });
      }
      elemen = walker.nextNode();
    }
  }

  function terapkanSkala(nilai) {
    skala = skalaSah(nilai);
    root.setAttribute('data-font-scale', String(skala));
    elemenFont.forEach(function (data, elemen) {
      data.diterapkan = (data.dasar * skala / 100).toFixed(3).replace(/\.?0+$/, '') + 'px';
      elemen.style.setProperty('font-size', data.diterapkan, 'important');
    });
    var keluaran = document.getElementById('font-scale-output');
    if (keluaran) keluaran.value = skala + '%';
  }

  function segarkan() {
    pulihkanFont();
    catatPohon();
    terapkanSkala(skala);
  }

  function jadwalkanSegarkan() {
    window.clearTimeout(pengaturWaktu);
    pengaturWaktu = window.setTimeout(segarkan, 80);
  }

  window.absenkuSetFontScale = terapkanSkala;
  catatPohon();
  terapkanSkala(skala);

  var penggeser = document.getElementById('font-scale');
  if (penggeser) {
    penggeser.addEventListener('input', function () {
      terapkanSkala(penggeser.value);
    });
  }

  var pilihanFont = document.getElementById('font-family');
  if (pilihanFont) {
    pilihanFont.addEventListener('change', function () {
      var pilihan = pilihanFont.options[pilihanFont.selectedIndex];
      if (pilihan && pilihan.dataset.fontStack) {
        root.style.setProperty('--app-font-family', pilihan.dataset.fontStack);
      }
    });
  }

  if (window.MutationObserver) {
    new MutationObserver(jadwalkanSegarkan).observe(body, {
      childList: true,
      subtree: true,
      attributes: true,
      attributeFilter: ['class']
    });
  }
  window.addEventListener('resize', jadwalkanSegarkan, { passive: true });
})();
