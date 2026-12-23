<?php
/**
 * Form pengajuan Cuti / Izin / Sakit.
 */

wajib_masuk(['Karyawan']);

$judul = 'Buat pengajuan';
$balik = '?module=cuti';
require __DIR__ . '/../../../layout/kepala.php';
?>

<form method="post" action="?module=action_cuti" id="form-cuti">
  <?= csrf_field() ?>

  <div class="panel">
    <div class="panel-isi">
      <div class="isian">
        <label for="jenis">Jenis</label>
        <select id="jenis" name="jenis_pengajuan" required>
          <option value="Izin">Izin</option>
          <option value="Sakit">Sakit</option>
          <option value="Cuti">Cuti</option>
        </select>
      </div>

      <div class="isian-baris">
        <div class="isian">
          <label for="mulai">Mulai</label>
          <input type="date" id="mulai" name="tanggal_mulai" required value="<?= e(date('Y-m-d')) ?>">
        </div>
        <div class="isian">
          <label for="selesai">Sampai</label>
          <input type="date" id="selesai" name="tanggal_selesai" required value="<?= e(date('Y-m-d')) ?>">
        </div>
      </div>

      <div class="isian">
        <label for="jumlah_hari">Jumlah hari</label>
        <input type="text" id="jumlah_hari" value="1 hari" readonly
               style="font-weight:700;color:var(--brass,#5840ef)">
        <span class="petunjuk">Otomatis dihitung dari tanggal mulai–sampai.</span>
      </div>

      <div class="isian">
        <label for="keperluan">Alasan</label>
        <textarea id="keperluan" name="keperluan" required maxlength="150"
                  placeholder="Jelaskan singkat, misalnya: mengantar orang tua berobat"></textarea>
        <span class="petunjuk">Maksimal 150 karakter.</span>
      </div>
    </div>

    <div class="panel-kaki">
      Pengajuan masuk berstatus menunggu. Hari yang diajukan baru berubah di
      catatan absensi setelah admin menyetujuinya.
    </div>
  </div>

  <button type="submit" class="btn btn--utama btn--lebar">Kirim pengajuan</button>
</form>

<script>
(function () {
  var mulai = document.getElementById('mulai');
  var selesai = document.getElementById('selesai');
  var jumlah = document.getElementById('jumlah_hari');
  var jenis = document.getElementById('jenis');
  var form = document.getElementById('form-cuti');

  function hitung() {
    if (!mulai.value || !selesai.value) return 1;
    var a = new Date(mulai.value + 'T00:00:00');
    var b = new Date(selesai.value + 'T00:00:00');
    if (b < a) {
      selesai.value = mulai.value;
      b = a;
    }
    var hari = Math.round((b - a) / 86400000) + 1;
    if (hari < 1) hari = 1;
    jumlah.value = hari + (hari === 1 ? ' hari' : ' hari');
    return hari;
  }

  function formatId(ymd) {
    if (!ymd) return '';
    var p = ymd.split('-');
    var bln = ['', 'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    return parseInt(p[2], 10) + ' ' + (bln[parseInt(p[1], 10)] || p[1]) + ' ' + p[0];
  }

  mulai.addEventListener('change', function () {
    selesai.min = mulai.value;
    if (selesai.value < mulai.value) selesai.value = mulai.value;
    hitung();
  });
  selesai.addEventListener('change', hitung);
  hitung();

  form.addEventListener('submit', function (e) {
    var hari = hitung();
    var j = jenis.value || 'pengajuan';
    var msg = 'Apakah Anda yakin mengajukan ' + j + ' selama ' + hari + ' hari'
      + ' mulai tanggal ' + formatId(mulai.value)
      + ' sampai tanggal ' + formatId(selesai.value) + '?';
    if (!window.confirm(msg)) {
      e.preventDefault();
      form.removeAttribute('data-terkirim');
      var tbl = form.querySelector('button[type=submit]');
      if (tbl && tbl.dataset.teksAsli) {
        tbl.removeAttribute('aria-disabled');
        tbl.textContent = tbl.dataset.teksAsli;
      }
    }
  });
})();
</script>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
