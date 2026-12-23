<?php
/**
 * admin/module/penggajian/master_gaji.php — daftar master gaji (upah harian).
 */

wajib_masuk(['Admin']);

$daftar = qall(
    "SELECT k.nip, k.nama, k.divisi, m.id AS id_master, m.gapok, m.umakan, m.hari_kerja
       FROM karyawan k
       JOIN user u ON u.username = k.username
       LEFT JOIN gaji_master m ON m.id_karyawan = k.nip
      WHERE u.blokir = 'N' AND u.status = 'Aktif' AND u.level = 'Karyawan'
      ORDER BY k.nama"
);

$kurang = count(array_filter($daftar, fn($d) => !$d['id_master']));

$judul = 'Master gaji';
require __DIR__ . '/../../../layout/kepala.php';
?>

<div class="panel">
  <div class="panel-isi">
    <div class="baris baris--sela">
      <span class="kecil redup">
        <?= count($daftar) - $kurang ?> sudah diisi
        <?php if ($kurang): ?> · <span style="color:var(--alpha)"><?= $kurang ?> belum</span><?php endif; ?>
      </span>
    </div>
    <input type="text" data-cari="#daftar-master" placeholder="Cari nama" aria-label="Cari"
           style="margin-top:var(--s3)">
  </div>
</div>

<div class="panel" id="daftar-master">
  <div class="panel-isi panel-isi--rapat">
    <?php foreach ($daftar as $o): ?>
      <a class="baris"
         href="?module=<?= $o['id_master'] ? 'edit_master_gaji&id=' . (int)$o['id_master'] : 'tambah_master_gaji&nip=' . urlencode($o['nip']) ?>"
         style="padding:var(--s3) var(--s4);border-bottom:1px solid var(--line);
                color:inherit;text-decoration:none">
        <span style="flex:1;min-width:0">
          <span class="tebal" style="display:block"><?= e($o['nama']) ?></span>
          <span class="mini redup">
            <?= e($o['divisi']) ?>
            <?php if ($o['id_master']): ?>
              · Rp <?= e(rp($o['gapok'])) ?>/hari · UM Rp <?= e(rp($o['umakan'])) ?>
            <?php else: ?>
              · <span style="color:var(--alpha)">Belum diisi</span>
            <?php endif; ?>
          </span>
        </span>
        <?= ikon('maju', 'ikon') ?>
      </a>
    <?php endforeach; ?>
    <div data-hasil-kosong class="kosong sembunyi"><h3>Tidak ada yang cocok</h3></div>
  </div>
</div>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
