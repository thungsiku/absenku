<?php
/**
 * admin/module/cuti/detail_cuti.php — rincian + aksi setujui/tolak/hapus.
 */

wajib_masuk(['Admin', 'Staff']);

$id = angka('id');
$d  = q1('SELECT * FROM permohonan_cuti WHERE id = ? LIMIT 1', [$id]);
if (!$d) gagal(404, 'Pengajuan tidak ditemukan.');

$k = q1('SELECT nip, nama, divisi FROM karyawan WHERE nip = ? OR nama = ? LIMIT 1',
        [$d['id_karyawan'], $d['id_karyawan']]);
$nip  = $k['nip']  ?? $d['id_karyawan'];
$nama = $k['nama'] ?? $d['id_karyawan'];

$hari = qall(
    'SELECT id, tanggal, status, keperluan
       FROM permohonan_cuti
      WHERE id_karyawan = ? AND tgl_mulai = ? AND tgl_selesai = ?
      ORDER BY tanggal',
    [$d['id_karyawan'], $d['tgl_mulai'], $d['tgl_selesai']]
);

$judul = $d['jenis_pengajuan'] . ' · ' . $nama;
$balik = '?module=cuti&tahun=' . urlencode($d['tahun'] ?? date('Y'));
require __DIR__ . '/../../../layout/kepala.php';
?>

<div class="panel">
  <div class="panel-isi">
    <div class="baris baris--sela" style="margin-bottom:var(--s3)">
      <div>
        <div class="tebal"><?= e($nama) ?></div>
        <div class="kecil redup"><?= e($nip) ?> · <?= e($k['divisi'] ?? '') ?></div>
      </div>
      <?php
        $kelas = ((($d['status']) === 'Diterima') ? ('hadir') : ((($d['status']) === 'Ditolak') ? ('alpha') : ('tunggu')));
      ?>
      <span class="status status--<?= $kelas ?>"><?= e($d['status']) ?></span>
    </div>

    <div class="kecil redup" style="margin-bottom:var(--s2)">Jenis</div>
    <div class="tebal" style="margin-bottom:var(--s3)"><?= e($d['jenis_pengajuan']) ?></div>

    <div class="kecil redup" style="margin-bottom:var(--s2)">Rentang</div>
    <div style="margin-bottom:var(--s3)">
      <?= e(tgl($d['tgl_mulai'])) ?>
      <?php if ($d['tgl_mulai'] !== $d['tgl_selesai']): ?>
        – <?= e(tgl($d['tgl_selesai'])) ?>
      <?php endif; ?>
      <span class="redup">(<?= count($hari) ?> hari)</span>
    </div>

    <div class="kecil redup" style="margin-bottom:var(--s2)">Keperluan</div>
    <div style="margin-bottom:var(--s3)"><?= e($d['keperluan'] ?: '–') ?></div>

    <?php if ($d['keterangan']): ?>
      <div class="kecil redup" style="margin-bottom:var(--s2)">Catatan sistem</div>
      <div class="kecil"><?= e($d['keterangan']) ?></div>
    <?php endif; ?>
  </div>
</div>

<?php if ($d['status'] === 'Pending' && in_array(peran(), ['Admin', 'Staff'], true)): ?>
  <div class="panel">
    <div class="panel-isi">
      <form method="post" action="?module=action_cuti" class="aksi-baris">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
        <button type="submit" name="aksi" value="setujui" class="btn btn--masuk btn--lebar">
          <?= ikon('centang') ?> Setujui
        </button>
        <button type="submit" name="aksi" value="tolak" class="btn btn--pulang btn--lebar"
                onclick="return confirm('Tolak pengajuan ini?')">
          Tolak
        </button>
      </form>
    </div>
  </div>
<?php endif; ?>

<?php if (peran() === 'Admin'): ?>
  <div class="panel">
    <div class="panel-isi">
      <form method="post" action="?module=action_cuti"
            onsubmit="return confirm('Hapus pengajuan dan bersihkan catatan absen terkait?')">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
        <button type="submit" name="aksi" value="hapus" class="btn btn--garis btn--lebar">
          Hapus pengajuan
        </button>
      </form>
    </div>
  </div>
<?php endif; ?>

<div class="panel">
  <div class="panel-kepala"><h3>Rincian hari</h3></div>
  <div class="panel-isi panel-isi--rapat">
    <?php foreach ($hari as $h): ?>
      <div class="baris" style="padding:var(--s3) var(--s4);border-bottom:1px solid var(--line)">
        <span><?= e(tgl($h['tanggal'], 'sedang')) ?></span>
        <span class="status status--<?= $h['status'] === 'Diterima' ? 'hadir' : ($h['status'] === 'Ditolak' ? 'alpha' : 'tunggu') ?>">
          <?= e($h['status']) ?>
        </span>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
