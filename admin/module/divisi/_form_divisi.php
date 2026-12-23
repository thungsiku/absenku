<?php
/**
 * admin/module/divisi/_form_divisi.php — isian bersama tambah dan ubah divisi.
 * Diharapkan tersedia: $d (array data, boleh kosong).
 */
$v = fn(string $k, $bawaan = '') => e($d[$k] ?? $bawaan);
?>

<div class="panel">
  <div class="panel-kepala"><h3>Identitas</h3></div>
  <div class="panel-isi">
    <div class="isian">
      <label for="nama_divisi">Nama divisi</label>
      <input type="text" id="nama_divisi" name="nama_divisi" required maxlength="100"
             value="<?= $v('nama_divisi') ?>">
      <span class="petunjuk">
        Nama ini menjadi penghubung ke data karyawan. Mengubahnya akan memutus
        kaitan absensi lama dengan aturan jam kerjanya — ganti hanya bila perlu.
      </span>
    </div>

    <div class="isian">
      <label for="keterangan">Keterangan</label>
      <input type="text" id="keterangan" name="keterangan" maxlength="100"
             value="<?= $v('keterangan') ?>" placeholder="Contoh: nama penanggung jawab">
    </div>
  </div>
</div>

<div class="panel">
  <div class="panel-kepala"><h3>Jam kerja</h3></div>
  <div class="panel-isi">
    <div class="isian-baris">
      <div class="isian">
        <label for="waktu_masuk">Jam masuk</label>
        <input type="time" id="waktu_masuk" name="waktu_masuk" required value="<?= $v('waktu_masuk', '09:00') ?>">
      </div>
      <div class="isian">
        <label for="waktu_keluar">Jam pulang</label>
        <input type="time" id="waktu_keluar" name="waktu_keluar" required value="<?= $v('waktu_keluar', '18:00') ?>">
      </div>
    </div>

    <div class="isian-baris">
      <div class="isian">
        <label for="waktu_kerja">Jam kerja per hari</label>
        <input type="number" id="waktu_kerja" name="waktu_kerja" min="1" max="24" value="<?= $v('waktu_kerja', '8') ?>">
      </div>
      <div class="isian">
        <label for="hari_kerja">Hari kerja per minggu</label>
        <input type="number" id="hari_kerja" name="hari_kerja" min="1" max="7" value="<?= $v('hari_kerja', '6') ?>">
      </div>
    </div>
  </div>
</div>

<div class="panel">
  <div class="panel-kepala"><h3>Lokasi absen</h3></div>
  <div class="panel-isi">
    <div class="isian-baris">
      <div class="isian">
        <label for="lat">Lintang (latitude)</label>
        <input type="text" id="lat" name="lat" inputmode="decimal" required value="<?= $v('lat') ?>">
      </div>
      <div class="isian">
        <label for="lon">Bujur (longitude)</label>
        <input type="text" id="lon" name="lon" inputmode="decimal" required value="<?= $v('lon') ?>">
      </div>
    </div>

    <button type="button" class="btn btn--garis btn--lebar" id="ambil-lokasi">
      <?= ikon('peta') ?> Pakai lokasi saya sekarang
    </button>

    <div class="isian" style="margin-top:var(--s4)">
      <label for="radius">Radius yang diizinkan (meter)</label>
      <input type="number" id="radius" name="radius" min="20" max="5000" required value="<?= $v('radius', '250') ?>">
      <span class="petunjuk">
        Absen di luar radius ini ditolak server. Jangan terlalu kecil —
        ketelitian GPS ponsel di dalam ruangan sering meleset 30–80 meter.
      </span>
    </div>
  </div>
</div>

<div class="panel">
  <div class="panel-kepala"><h3>Denda dan tunjangan</h3></div>
  <div class="panel-isi">
    <div class="isian-baris">
      <div class="isian">
        <label for="toleransi">Batas toleransi telat</label>
        <input type="time" id="toleransi" name="toleransi" required value="<?= $v('toleransi', '09:10') ?>">
      </div>
      <div class="isian">
        <label for="uang_telat">Denda telat per jam (Rp)</label>
        <input type="number" id="uang_telat" name="uang_telat" min="0" step="1000" value="<?= $v('uang_telat', '0') ?>">
      </div>
    </div>
    <p class="mini redup" style="margin-top:-8px">
      Denda dihitung dari batas toleransi, dibulatkan ke atas per jam, maksimal 5 jam.
    </p>

    <div class="isian-baris">
      <div class="isian">
        <label for="toleransi_cepat">Batas pulang cepat</label>
        <input type="time" id="toleransi_cepat" name="toleransi_cepat" value="<?= $v('toleransi_cepat', '17:00') ?>">
      </div>
      <div class="isian">
        <label for="potongan_cepat">Potongan per jam (Rp)</label>
        <input type="number" id="potongan_cepat" name="potongan_cepat" min="0" step="1000" value="<?= $v('potongan_cepat', '0') ?>">
      </div>
    </div>

    <div class="isian-baris">
      <div class="isian">
        <label for="mulai_jam_lembur">Lembur dihitung mulai</label>
        <input type="time" id="mulai_jam_lembur" name="mulai_jam_lembur" value="<?= $v('mulai_jam_lembur', '18:20') ?>">
      </div>
      <div class="isian">
        <label for="nominal_lembur">Upah lembur per jam (Rp)</label>
        <input type="number" id="nominal_lembur" name="nominal_lembur" min="0" step="1000" value="<?= $v('nominal_lembur', '0') ?>">
      </div>
    </div>

    <div class="isian">
      <label for="uang_target">Nilai satu target (Rp)</label>
      <input type="number" id="uang_target" name="uang_target" min="0" step="1000" value="<?= $v('uang_target', '0') ?>">
    </div>
  </div>
</div>

<script>
document.getElementById('ambil-lokasi').addEventListener('click', function () {
  var tbl = this;
  tbl.textContent = 'Mencari lokasi…';
  navigator.geolocation.getCurrentPosition(function (p) {
    document.getElementById('lat').value = p.coords.latitude.toFixed(7);
    document.getElementById('lon').value = p.coords.longitude.toFixed(7);
    tbl.textContent = 'Lokasi terisi, ketelitian ' + Math.round(p.coords.accuracy) + ' m';
  }, function (e) {
    tbl.textContent = 'Lokasi gagal: ' + e.message;
  }, { enableHighAccuracy: true, timeout: 20000 });
});
</script>
