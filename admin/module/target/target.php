<?php
/**
 * admin/module/target/target.php — daftar target semua karyawan (Admin/Staff).
 */

wajib_masuk(['Admin', 'Staff']);

$periode = periode_sah(ambil('periode') ?: null);
$status  = ambil('status'); // Pending | Disetujui | Ditolak | ''

$where = ['t.bulan = ?'];
$param = [$periode];
if (in_array($status, ['Pending', 'Disetujui', 'Ditolak'], true)) {
    $where[] = 't.status = ?';
    $param[] = $status;
}

$daftar = qall(
    "SELECT t.*, k.nama, k.divisi
       FROM target t
       LEFT JOIN karyawan k ON k.nip = t.nip
      WHERE " . implode(' AND ', $where) . "
      ORDER BY FIELD(t.status, 'Pending', 'Disetujui', 'Ditolak'), t.tanggal DESC, t.id DESC
      LIMIT 200",
    $param
);

$pending = (int) qval(
    "SELECT COUNT(*) FROM target WHERE bulan = ? AND status = 'Pending'",
    [$periode], 0
);

$judul = 'Target';
require __DIR__ . '/../../../layout/kepala.php';
?>

<div class="panel">
  <div class="panel-isi">
    <div class="target-filter-ringkas">
      <span class="kecil redup"><?= $pending ?> menunggu · <?= e(nama_periode($periode)) ?></span>
    </div>
    <div class="target-filter-grid">
      <label class="target-filter-field">
        <span>Periode</span>
        <?= html_pilih_periode($periode) ?>
      </label>
      <form method="get" class="target-filter-field">
        <input type="hidden" name="module" value="target">
        <input type="hidden" name="periode" value="<?= e($periode) ?>">
        <label>
          <span>Status</span>
          <select name="status" onchange="this.form.submit()" aria-label="Status">
            <option value="">Semua status</option>
            <?php foreach (['Pending' => 'Menunggu', 'Disetujui' => 'Disetujui', 'Ditolak' => 'Ditolak'] as $v => $l): ?>
              <option value="<?= $v ?>" <?= $status === $v ? 'selected' : '' ?>><?= $l ?></option>
            <?php endforeach; ?>
          </select>
        </label>
      </form>
    </div>
  </div>
</div>

<?php if (!$daftar): ?>
  <div class="panel"><div class="kosong"><h3>Tidak ada data</h3></div></div>
<?php else: ?>
  <div class="target-list">
    <?php foreach ($daftar as $t):
      $kelas = ((($t['status']) === 'Disetujui') ? ('hadir') : ((($t['status']) === 'Ditolak') ? ('alpha') : ('tunggu')));
    ?>
      <article class="panel target-item">
        <div class="target-item__utama">
          <?php if ($t['bukti']): ?>
            <a class="target-item__bukti" href="<?= url('dist/img/' . rawurlencode($t['bukti'])) ?>" target="_blank" rel="noopener">
              <img src="<?= url('dist/img/' . rawurlencode($t['bukti'])) ?>" alt="" loading="lazy" width="48" height="48">
            </a>
          <?php endif; ?>
          <div class="target-item__isi">
            <b class="target-item__nama"><?= e($t['nama'] ?? $t['nip']) ?></b>
            <span class="target-item__meta">
              <?= e(tgl($t['tanggal'], 'sedang')) ?> · <?= e($t['divisi'] ?? '') ?>
              <?php if ($t['nominal']): ?> · Rp <?= e(rp($t['nominal'])) ?><?php endif; ?>
            </span>
            <?php if ($t['keterangan']): ?>
              <span class="target-item__catatan"><?= e($t['keterangan']) ?></span>
            <?php endif; ?>
          </div>
          <span class="status status--<?= $kelas ?>"><?= e($t['status']) ?></span>
        </div>

        <?php if ($t['status'] === 'Pending' && in_array(peran(), ['Admin', 'Staff'], true)): ?>
          <div class="target-item__aksi">
            <form method="post" action="?module=action_target">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
              <input type="hidden" name="periode" value="<?= e($periode) ?>">
              <button type="submit" name="aksi" value="setujui" class="btn btn--masuk btn--kecil btn--lebar">
                Setujui
              </button>
            </form>
            <form method="post" action="?module=action_target"
                  onsubmit="return confirm('Tolak target ini?')">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
              <input type="hidden" name="periode" value="<?= e($periode) ?>">
              <button type="submit" name="aksi" value="tolak" class="btn btn--pulang btn--kecil btn--lebar">
                Tolak
              </button>
            </form>
          </div>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
