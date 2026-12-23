(function () {
  'use strict';

  var body = document.body;
  var audio = null;
  var pola = {
    soft: [[554, 0.13, 0], [740, 0.17, 0.1]],
    chime: [[784, 0.12, 0], [1046, 0.2, 0.09]],
    double: [[880, 0.12, 0], [880, 0.12, 0.18]],
    bell: [[1046, 0.24, 0]]
  };

  function konteks() {
    var AudioContextCtor = window.AudioContext || window.webkitAudioContext;
    if (!AudioContextCtor) return null;
    if (!audio) audio = new AudioContextCtor();
    return audio;
  }

  function bukaAudio() {
    var ctx;
    try { ctx = konteks(); } catch (error) {
      console.warn('Audio notifikasi tidak tersedia:', error);
      return;
    }
    if (ctx && ctx.state === 'suspended') {
      ctx.resume().catch(function (error) {
        console.warn('Audio notifikasi belum diizinkan browser:', error);
      });
    }
  }

  function putar(pilihan) {
    pilihan = pilihan || body.getAttribute('data-notif-sound') || 'chime';
    if (pilihan === 'none') return;

    var nada = pola[pilihan];
    if (!nada) return;
    var ctx;
    try { ctx = konteks(); } catch (error) {
      console.warn('Audio notifikasi tidak tersedia:', error);
      return;
    }
    if (!ctx) return;

    function jadwalkan() {
      if (ctx.state !== 'running') return;
      nada.forEach(function (bagian) {
        var waktu = ctx.currentTime + bagian[2];
        var oscillator = ctx.createOscillator();
        var gain = ctx.createGain();
        oscillator.type = 'sine';
        oscillator.frequency.setValueAtTime(bagian[0], waktu);
        gain.gain.setValueAtTime(0.0001, waktu);
        gain.gain.exponentialRampToValueAtTime(0.14, waktu + 0.015);
        gain.gain.exponentialRampToValueAtTime(0.0001, waktu + bagian[1]);
        oscillator.connect(gain);
        gain.connect(ctx.destination);
        oscillator.start(waktu);
        oscillator.stop(waktu + bagian[1] + 0.02);
      });
    }

    if (ctx.state === 'suspended') {
      ctx.resume().then(jadwalkan).catch(function (error) {
        console.warn('Audio notifikasi belum diizinkan browser:', error);
      });
    } else {
      jadwalkan();
    }
  }

  window.AbsenKuPutarSuaraNotifikasi = function () { putar(); };
  window.addEventListener('pointerdown', bukaAudio, { once: true, passive: true });
  window.addEventListener('keydown', bukaAudio, { once: true });

  document.addEventListener('click', function (event) {
    if (!event.target.closest('[data-notif-sound-preview]')) return;
    var select = document.getElementById('notif-sound-select');
    putar(select ? select.value : body.getAttribute('data-notif-sound'));
  });

  if (!body.classList.contains('peran-karyawan')) return;
  var pengguna = body.getAttribute('data-notif-user') || 'default';
  var kunci = 'absenku-notif-unread-' + pengguna;
  var belumDibaca = null;
  try {
    var tersimpan = sessionStorage.getItem(kunci);
    if (tersimpan !== null) {
      var jumlahTersimpan = parseInt(tersimpan, 10);
      if (!isNaN(jumlahTersimpan)) belumDibaca = jumlahTersimpan;
    }
  } catch (error) {}
  var sedangMemeriksa = false;

  function periksaNotifikasi() {
    if (sedangMemeriksa || document.hidden) return;
    sedangMemeriksa = true;
    fetch('?module=notifikasi_poll', {
      credentials: 'same-origin',
      cache: 'no-store',
      headers: { Accept: 'application/json' }
    }).then(function (response) {
      if (!response.ok) throw new Error('HTTP ' + response.status);
      return response.json();
    }).then(function (result) {
      if (!result || result.ok !== true || typeof result.unread !== 'number') {
        throw new Error('Respons jumlah notifikasi tidak valid.');
      }
      if (belumDibaca !== null && result.unread > belumDibaca) putar();
      belumDibaca = result.unread;
      try { sessionStorage.setItem(kunci, String(belumDibaca)); } catch (error) {}
    }).catch(function (error) {
      console.error('Polling notifikasi karyawan gagal:', error);
    }).finally(function () {
      sedangMemeriksa = false;
    });
  }

  window.setInterval(periksaNotifikasi, 20000);
  document.addEventListener('visibilitychange', periksaNotifikasi);
})();
