<?php
/**
 * admin/module/lembur/lembur.php — daftar karyawan untuk kelola lembur.
 */

wajib_masuk(['Admin']);

$periode = periode_sah(ambil('periode') ?: null);

$daftar = qall(
    "SELECT k.nip, k.nama, k.divisi,
            COUNT(l.id) AS jml,
            COALESCE(SUM(CAST(NULLIF(REPLACE(l.total_lembur, ',', '.'),'') AS DECIMAL(6,1))), 0) AS total_jam
       FROM karyawan k
       JOIN user u ON u.username = k.username
       LEFT JOIN lembur l ON l.id_karyawan = k.nip AND l.periode = ?
      WHERE u.blokir = 'N' AND u.status = 'Aktif' AND u.level = 'Karyawan'
      GROUP BY k.nip, k.nama, k.divisi
      ORDER BY k.nama",
    [$periode]
);

$judul = 'Lembur';
require __DIR__ . '/../../../layout/kepala.php';
?>

<div class="panel">
  <div class="panel-isi">
    <div class="baris baris--sela" style="margin-bottom:var(--s3)">
      <span class="kecil redup"><?= e(nama_periode($periode)) ?></span>
      <?= html_pilih_periode($periode) ?>
    </div>
    <input type="text" data-cari="#daftar-lembur" placeholder="Cari nama atau NIP" aria-label="Cari">
  </div>
</div>

<div class="panel" id="daftar-lembur">
  <div class="panel-isi panel-isi--rapat">
    <?php foreach ($daftar as $o): ?>
      <a class="baris" href="?module=detail_lembur&id=<?= urlencode($o['nip']) ?>&periode=<?= e($periode) ?>"
         style="padding:var(--s3) var(--s4);border-bottom:1px solid var(--line);
                color:inherit;text-decoration:none">
        <span style="flex:1;min-width:0">
          <span class="tebal" style="display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
            <?= e($o['nama']) ?>
          </span>
          <span class="mini redup">
            <?= e($o['divisi']) ?> ·
            <?= (int) $o['jml'] ?> catatan ·
            <?= e(rtrim(rtrim(number_format((float) $o['total_jam'], 1, ',', ''), '0'), ',')) ?> jam
          </span>
        </span>
        <?= ikon('maju', 'ikon') ?>
      </a>
    <?php endforeach; ?>
    <div data-hasil-kosong class="kosong sembunyi"><h3>Tidak ada yang cocok</h3></div>
  </div>
</div>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
