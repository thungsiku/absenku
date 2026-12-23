<?php
/**
 * Pengaturan — tema + upload wallpaper (tanpa pilihan warna jam).
 */
wajib_masuk(['Karyawan']);

$judul = 'Tema & wallpaper';
$balik = '?module=profil_karyawan';
require __DIR__ . '/../../../layout/kepala.php';
?>

<div class="panel">
  <div class="panel-kepala"><h3>Tema aplikasi</h3></div>
  <div class="panel-isi">
    <div class="tema-segmen" role="group" aria-label="Pilih tema">
      <button type="button" data-tema="light" aria-pressed="false"><span aria-hidden="true">☀</span> Terang</button>
      <button type="button" data-tema="dark" aria-pressed="false"><span aria-hidden="true">☾</span> Gelap</button>
      <button type="button" data-tema="system" aria-pressed="false"><span aria-hidden="true">◐</span> Sistem</button>
    </div>
    <p class="mini redup" id="tema-ket" style="margin:var(--s3) 0 0"></p>
  </div>
</div>

<div class="panel">
  <div class="panel-kepala"><h3>Wallpaper</h3></div>
  <div class="panel-isi">
    <p class="mini redup" style="margin:0 0 var(--s3)">Berlaku di jam beranda & banner profil. Max 600px, mengganti foto lama.</p>
    <div class="isian" style="margin-bottom:0">
      <label for="wp-file">Unggah gambar</label>
      <input type="file" id="wp-file" accept="image/jpeg,image/png,image/webp">
    </div>
    <button type="button" class="btn btn--utama btn--lebar" id="wp-simpan" style="margin-top:var(--s3)">Simpan & ke beranda</button>
    <p class="mini redup" id="wp-ket" style="margin:var(--s2) 0 0"></p>
  </div>
</div>

<script>
(function () {
  var ketTema = { light: 'Tema terang.', dark: 'Tema gelap.', system: 'Ikuti sistem.' };
  function mode() {
    if (window.AbsenKuTema) return window.AbsenKuTema.mode();
    try { return localStorage.getItem('absenku-tema') || 'system'; } catch (e) { return 'system'; }
  }
  function syncTema(m) {
    document.querySelectorAll('.tema-segmen [data-tema]').forEach(function (btn) {
      btn.setAttribute('aria-pressed', btn.getAttribute('data-tema') === m ? 'true' : 'false');
    });
    var el = document.getElementById('tema-ket');
    if (el) el.textContent = ketTema[m] || '';
  }
  syncTema(mode());
  document.querySelectorAll('.tema-segmen [data-tema]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var m = btn.getAttribute('data-tema') || 'system';
      if (window.AbsenKuTema) window.AbsenKuTema.apply(m);
      else {
        try { localStorage.setItem('absenku-tema', m); } catch (e) {}
      }
      syncTema(m);
    });
  });

  document.getElementById('wp-simpan').addEventListener('click', function () {
    var ket = document.getElementById('wp-ket');
    var fileInput = document.getElementById('wp-file');
    var file = fileInput && fileInput.files && fileInput.files[0];
    if (!file) {
      ket.textContent = 'Pilih gambar terlebih dulu.';
      return;
    }
    ket.textContent = 'Mengunggah…';
    var fd = new FormData();
    fd.append('gambar', file);
    fetch('?module=upload_wallpaper', { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (!j || !j.ok) {
          ket.textContent = (j && j.pesan) || 'Gagal unggah';
          return;
        }
        try {
          localStorage.setItem('absenku-jam-wallpaper', j.url || '');
          localStorage.setItem('absenku-jam-css', '');
          localStorage.setItem('absenku-jam-tone', 'dark');
        } catch (e) {}
        location.replace('?module=home');
      })
      .catch(function () { ket.textContent = 'Gagal unggah (jaringan)'; });
  });
})();
</script>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
