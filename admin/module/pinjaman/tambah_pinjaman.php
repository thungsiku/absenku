<?php
/**
 * admin/module/pinjaman/tambah_pinjaman.php — catat satu pinjaman baru.
 *
 * Satu karyawan boleh punya beberapa pinjaman, jadi judul wajib diisi:
 * itulah yang membedakan "Buat kelahiran" dari "Bangun rumah" di daftar.
 *
 * Tenor tidak diisi, melainkan dihitung dari pokok dibagi cicilan — tiga
 * angka yang saling terkait tidak mungkin bertentangan kalau yang diisi
 * hanya dua.
 */

wajib_masuk(['Admin']);

$nip_pilih = ambil('nip');

$karyawan = qall(
    "SELECT k.nip, k.nama, k.divisi
       FROM karyawan k
       JOIN user u ON u.username = k.username
      WHERE u.blokir = 'N' AND u.status = 'Aktif' AND u.level = 'Karyawan'
      ORDER BY k.nama"
);

/* Pinjaman yang sudah berjalan, supaya admin tahu sebelum menambah lagi. */
$berjalan = [];
if ($nip_pilih) {
    foreach (pinjaman_milik($nip_pilih) as $p) {
        if ($p['status'] === 'Aktif') $berjalan[] = $p;
    }
}

$judul = 'Tambah pinjaman';
$balik = $nip_pilih ? '?module=detail_pinjaman&id=' . urlencode($nip_pilih) : '?module=pinjaman';
require __DIR__ . '/../../../layout/kepala.php';
?>

<?php if ($berjalan): ?>
  <div class="panel">
    <div class="panel-isi">
      <p class="mini redup" style="margin:0 0 var(--s2)">
        Karyawan ini sudah punya <?= count($berjalan) ?> pinjaman berjalan:
      </p>
      <?php foreach ($berjalan as $b): ?>
        <div class="mini" style="margin-bottom:4px">
          <span class="tebal"><?= e($b['judul']) ?></span> ·
          sisa Rp <?= rp(max(0, (int) $b['sisa'])) ?> ·
          potong <?= e($b['mode_potong']) ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>

<div class="panel">
  <div class="panel-isi">
    <form method="post" action="?module=action_pinjaman">
      <?= csrf_field() ?>
      <input type="hidden" name="aksi" value="tambah">

      <label class="label">Karyawan</label>
      <select name="nip" required>
        <option value="">— pilih —</option>
        <?php foreach ($karyawan as $k): ?>
          <option value="<?= e($k['nip']) ?>" <?= $nip_pilih === $k['nip'] ? 'selected' : '' ?>>
            <?= e($k['nama']) ?> (<?= e($k['divisi']) ?>)
          </option>
        <?php endforeach; ?>
      </select>

      <label class="label">Judul pinjaman</label>
      <input type="text" name="judul" required maxlength="150"
             placeholder="Contoh: Biaya kelahiran, Bangun rumah">

      <label class="label">Tanggal mulai</label>
      <input type="date" name="tanggal" required value="<?= e(date('Y-m-d')) ?>">

      <label class="label">Pokok pinjaman</label>
      <input type="number" name="nominal" id="f-pokok" required min="1" step="1000"
             placeholder="Contoh: 5000000">

      <label class="label">Cicilan per bulan</label>
      <input type="number" name="cicilan_bulanan" id="f-cicilan" min="0" step="1000" value="0">
      <p class="mini redup" id="f-tenor" style="margin:4px 0 0">
        Tenor dihitung otomatis dari pokok dibagi cicilan.
      </p>

      <label class="label">Mode potong gaji</label>
      <select name="mode_potong">
        <option value="Otomatis">Otomatis — dipotong tiap payroll</option>
        <option value="Tunda">Tunda — dilewati dulu, misal menunggu pinjaman lain lunas</option>
        <option value="Manual">Manual — admin mencatat pembayarannya sendiri</option>
      </select>

      <label class="label">Catatan</label>
      <input type="text" name="catatan" maxlength="255" placeholder="Opsional">

      <button type="submit" class="btn btn--utama btn--lebar" style="margin-top:var(--s4)">
        <?= ikon('centang') ?> Simpan
      </button>
    </form>
  </div>
</div>

<script>
(function () {
  var pokok = document.getElementById('f-pokok');
  var cicil = document.getElementById('f-cicilan');
  var teks  = document.getElementById('f-tenor');
  if (!pokok || !cicil || !teks) return;

  function rupiah(n) { return n.toLocaleString('id-ID'); }

  function hitung() {
    var p = parseInt(pokok.value, 10) || 0;
    var c = parseInt(cicil.value, 10) || 0;
    if (p <= 0 || c <= 0) {
      teks.textContent = 'Tenor dihitung otomatis dari pokok dibagi cicilan.';
      return;
    }
    var n = Math.ceil(p / c);
    var akhir = p - (n - 1) * c;
    teks.textContent = n + '× cicilan'
      + (akhir !== c ? ' (terakhir Rp ' + rupiah(akhir) + ')' : '')
      + ' · total Rp ' + rupiah(p);
  }

  pokok.addEventListener('input', hitung);
  cicil.addEventListener('input', hitung);
  hitung();
})();
</script>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
