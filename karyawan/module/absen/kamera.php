<?php
/**
 * karyawan/module/absen/kamera.php — ambil foto lalu kirim absensi.
 *
 * NIP berasal dari sesi, foto dan koordinat dikirim ke server, dan keputusan
 * radius tetap divalidasi di sisi server.
 */

$arah  = ambil('arah') === 'keluar' ? 'keluar' : 'masuk';
$judul = $arah === 'masuk' ? 'Absen Masuk' : 'Absen Pulang';
$balik = '?module=home';

$divisi = aturan_divisi(nip());
$radius = (int) ($divisi['radius'] ?? 250);
$namaLokasi = trim((string) ($divisi['nama_divisi'] ?? 'Lokasi kerja belum diatur'));
$latKerja = (string) ($divisi['lat'] ?? '');
$lonKerja = (string) ($divisi['lon'] ?? '');
$waktuBatas = $arah === 'masuk'
    ? (($divisi['toleransi'] ?? '') ?: ($divisi['waktu_masuk'] ?? ''))
    : (($divisi['toleransi_cepat'] ?? '') ?: ($divisi['waktu_keluar'] ?? ''));
$labelBatas = $arah === 'masuk' ? 'Batas toleransi masuk' : 'Batas pulang cepat';

require __DIR__ . '/../../../layout/kepala.php';
?>

<section class="kamera-layar" id="kamera-layar"
         data-target-lat="<?= e($latKerja) ?>"
         data-target-lon="<?= e($lonKerja) ?>"
         data-radius="<?= $radius ?>">
  <div class="kamera-tampilan" id="bingkai">
    <video id="video" autoplay playsinline muted></video>
    <canvas id="canvas" class="sembunyi"></canvas>
    <img id="pratinjau" class="sembunyi" alt="Foto absensi yang akan dikirim">
    <div class="kamera-lapisan">
      <header class="kamera-kepala">
        <a class="kamera-kembali" href="<?= e($balik) ?>" aria-label="Kembali ke beranda">
          <?= ikon('kembali') ?>
        </a>
        <div class="kamera-judul">
          <strong><?= e($judul) ?></strong>
        </div>
      </header>

      <div class="kamera-status" id="s-kamera" data-state="loading" role="status" aria-live="polite">
        <span class="kamera-status-titik" aria-hidden="true"></span>
        <span id="s-kamera-teks">Menyiapkan kamera…</span>
      </div>

      <div class="kamera-panduan">
        <div class="kamera-bingkai-wajah" aria-hidden="true">
          <span class="kamera-sudut kamera-sudut--kiri-atas"></span>
          <span class="kamera-sudut kamera-sudut--kanan-atas"></span>
          <span class="kamera-sudut kamera-sudut--kiri-bawah"></span>
          <span class="kamera-sudut kamera-sudut--kanan-bawah"></span>
          <span class="kamera-titik-wajah"></span>
        </div>
        <p id="petunjuk-foto">Posisikan wajah di dalam bingkai</p>
      </div>

      <div class="kamera-dock">
        <section class="kamera-lokasi" aria-label="Informasi lokasi kerja">
          <div class="kamera-lokasi-ikon"><?= ikon('peta') ?></div>
          <div class="kamera-lokasi-info">
            <span class="kamera-label">Lokasi kerja</span>
            <strong><?= e($namaLokasi) ?></strong>
            <small id="detail-lokasi">Radius absensi maksimal <?= $radius ?> m</small>
            <span class="kamera-status-lokasi" id="s-lokasi" data-state="loading" role="status" aria-live="polite">
              <span class="kamera-status-titik" aria-hidden="true"></span>
              <span id="s-lokasi-teks">Mencari lokasi GPS…</span>
            </span>
          </div>
        </section>

        <form method="post" action="<?= url('karyawan/module/absen_log/simpan.php') ?>" id="form-absen">
          <?= csrf_field() ?>
          <input type="hidden" name="arah" value="<?= e($arah) ?>">
          <input type="hidden" name="lat" id="lat">
          <input type="hidden" name="long" id="long">
          <input type="hidden" name="image" id="image">

          <div class="kamera-aksi-baris">
            <button type="button" id="jepret" class="kamera-aksi" disabled>
              <?= ikon('kamera') ?>
              <span><?= e($judul) ?></span>
            </button>
            <button type="button" id="ulang" class="kamera-aksi-kedua sembunyi">
              Ambil ulang
            </button>
            <button type="submit" id="kirim" class="kamera-aksi sembunyi">
              <?= ikon('centang') ?>
              <span>Kirim <?= e($judul) ?></span>
            </button>
          </div>
          <p class="kamera-aksi-petunjuk" id="aksi-petunjuk">
            Tekan untuk mengambil foto, lalu tinjau sebelum dikirim.
          </p>
        </form>

        <?php if ($waktuBatas !== ''): ?>
          <p class="kamera-batas">
            <?= e($labelBatas) ?>: <strong><?= e(jam($waktuBatas)) ?></strong>
          </p>
        <?php endif; ?>
        <p class="kamera-catatan">Pastikan wajah dan kalender toko terlihat jelas. Jangan memakai masker atau helm.</p>
      </div>
    </div>
  </div>
</section>

<script>
(function () {
  var layar = document.getElementById('kamera-layar'),
      video = document.getElementById('video'),
      kanvas = document.getElementById('canvas'),
      pratinjau = document.getElementById('pratinjau'),
      jepret = document.getElementById('jepret'),
      ulang = document.getElementById('ulang'),
      kirim = document.getElementById('kirim'),
      form = document.getElementById('form-absen'),
      gambar = document.getElementById('image'),
      petunjukAksi = document.getElementById('aksi-petunjuk'),
      statusKamera = document.getElementById('s-kamera'),
      teksKamera = document.getElementById('s-kamera-teks'),
      statusLokasi = document.getElementById('s-lokasi'),
      teksLokasi = document.getElementById('s-lokasi-teks'),
      detailLokasi = document.getElementById('detail-lokasi'),
      lat = document.getElementById('lat'),
      lon = document.getElementById('long');

  var kameraSiap = false, lokasiSiap = false, aliran = null, pengawasLokasi = null;
  var targetLat = parseFloat(layar.dataset.targetLat),
      targetLon = parseFloat(layar.dataset.targetLon),
      radius = parseFloat(layar.dataset.radius);

  function segarkan() {
    jepret.disabled = !(kameraSiap && lokasiSiap);
  }

  function aturStatusKamera(teks, keadaan) {
    teksKamera.textContent = teks;
    statusKamera.dataset.state = keadaan;
  }

  function aturStatusLokasi(teks, keadaan) {
    teksLokasi.textContent = teks;
    statusLokasi.dataset.state = keadaan;
  }

  function jarakMeter(lat1, lon1, lat2, lon2) {
    var rad = Math.PI / 180;
    var dLat = (lat2 - lat1) * rad;
    var dLon = (lon2 - lon1) * rad;
    var a = Math.sin(dLat / 2) * Math.sin(dLat / 2)
      + Math.cos(lat1 * rad) * Math.cos(lat2 * rad)
      * Math.sin(dLon / 2) * Math.sin(dLon / 2);
    return 6371000 * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
  }

  function pesanGagalKamera(error) {
    kameraSiap = false;
    var pesan = 'Kamera tidak bisa dibuka.';
    if (error && error.name === 'NotAllowedError') pesan = 'Izinkan akses kamera di pengaturan browser.';
    else if (error && error.name === 'NotFoundError') pesan = 'Kamera tidak ditemukan di perangkat ini.';
    else if (error && (error.name === 'NotReadableError' || error.name === 'TrackStartError')) {
      pesan = 'Kamera sedang digunakan aplikasi lain.';
    } else if (error && error.name === 'SecurityError') pesan = 'Kamera perlu dibuka melalui koneksi aman.';
    else if (error && error.message) pesan = 'Kamera gagal dibuka: ' + error.message;
    aturStatusKamera(pesan, 'error');
    segarkan();
  }

  if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
    pesanGagalKamera(null);
  } else {
    navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio: false })
      .then(function (stream) {
        aliran = stream;
        video.addEventListener('loadedmetadata', function () {
          video.play().then(function () {
            kameraSiap = true;
            aturStatusKamera('Kamera siap', 'ready');
            segarkan();
          }).catch(pesanGagalKamera);
        }, { once: true });
        video.srcObject = stream;
      })
      .catch(pesanGagalKamera);
  }

  if (!navigator.geolocation) {
    aturStatusLokasi('GPS tidak tersedia di perangkat ini', 'error');
  } else {
    pengawasLokasi = navigator.geolocation.watchPosition(function (posisi) {
      var lintang = posisi.coords.latitude;
      var bujur = posisi.coords.longitude;
      var akurasi = Math.round(posisi.coords.accuracy);
      lat.value = lintang.toFixed(6);
      lon.value = bujur.toFixed(6);
      lokasiSiap = true;

      if (Number.isFinite(targetLat) && Number.isFinite(targetLon)
          && targetLat >= -90 && targetLat <= 90 && targetLon >= -180 && targetLon <= 180) {
        var jarak = Math.round(jarakMeter(lintang, bujur, targetLat, targetLon));
        var dalamRadius = Number.isFinite(radius) && radius > 0 && jarak <= radius;
        aturStatusLokasi((dalamRadius ? 'Dalam radius · ' : 'Di luar radius · ') + jarak + ' m',
          dalamRadius ? 'ready' : 'outside');
        detailLokasi.textContent = 'GPS ±' + akurasi + ' m · Batas ' + Math.round(radius) + ' m';
      } else {
        aturStatusLokasi('Lokasi kerja belum diatur', 'error');
        detailLokasi.textContent = 'GPS akurasi ±' + akurasi + ' m';
      }
      segarkan();
    }, function (error) {
      var pesan = 'Lokasi gagal dibaca';
      if (error && error.code === 1) pesan = 'Izin lokasi ditolak — aktifkan GPS';
      else if (error && error.code === 2) pesan = 'Sinyal GPS tidak tersedia';
      else if (error && error.code === 3) pesan = 'GPS terlalu lama merespons — coba lagi';
      aturStatusLokasi(pesan, 'error');
    }, { enableHighAccuracy: true, maximumAge: 0, timeout: 20000 });
  }

  jepret.addEventListener('click', function () {
    var lebar = video.videoWidth, tinggi = video.videoHeight;
    if (!lebar || !tinggi) {
      aturStatusKamera('Tunggu kamera siap lalu coba lagi', 'error');
      return;
    }

    var maks = 900, skala = Math.min(1, maks / Math.max(lebar, tinggi));
    kanvas.width = Math.round(lebar * skala);
    kanvas.height = Math.round(tinggi * skala);
    kanvas.getContext('2d').drawImage(video, 0, 0, kanvas.width, kanvas.height);

    var data = kanvas.toDataURL('image/jpeg', 0.82);
    gambar.value = data;
    pratinjau.src = data;
    layar.classList.add('kamera-layar--foto');
    pratinjau.classList.remove('sembunyi');
    video.classList.add('sembunyi');
    jepret.classList.add('sembunyi');
    ulang.classList.remove('sembunyi');
    kirim.classList.remove('sembunyi');
    petunjukAksi.textContent = 'Tinjau foto, lalu kirim absensi.';
    aturStatusKamera('Foto siap ditinjau', 'ready');
    if (aliran) {
      aliran.getTracks().forEach(function (track) { track.stop(); });
      aliran = null;
    }
  });

  ulang.addEventListener('click', function () {
    location.reload();
  });

  form.addEventListener('submit', function (event) {
    if (!gambar.value) {
      event.preventDefault();
      aturStatusKamera('Ambil foto terlebih dahulu', 'error');
      return;
    }
    kirim.disabled = true;
    kirim.querySelector('span').textContent = 'Mengirim absensi…';
  });

  window.addEventListener('pagehide', function () {
    if (aliran) aliran.getTracks().forEach(function (track) { track.stop(); });
    if (pengawasLokasi !== null && navigator.geolocation) {
      navigator.geolocation.clearWatch(pengawasLokasi);
    }
  });
})();
</script>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
