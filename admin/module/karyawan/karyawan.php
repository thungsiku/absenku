<?php
/**
 * admin/module/karyawan/karyawan.php — daftar karyawan.
 */

wajib_masuk(['Admin', 'Staff']);

$daftar = qall(
    "SELECT k.id, k.nip, k.nama, k.divisi, k.status, k.foto, k.username,
            COALESCE(u.blokir, 'N') AS blokir
       FROM karyawan k
       LEFT JOIN user u ON u.username = k.username
      ORDER BY COALESCE(u.blokir,'N'), k.nama"
);

$aktif = count(array_filter($daftar, fn($k) => $k['blokir'] === 'N'));

$judul = 'Karyawan';
require __DIR__ . '/../../../layout/kepala.php';
?>

<div class="panel">
  <div class="panel-isi">
    <div class="baris baris--sela" style="margin-bottom:var(--s3)">
      <span class="kecil redup"><?= $aktif ?> aktif dari <?= count($daftar) ?> orang</span>
      <?php if (peran() === 'Admin'): ?>
        <a class="btn btn--kecil btn--utama" href="?module=tambah_karyawan">
          <?= ikon('tambah') ?> Tambah
        </a>
      <?php endif; ?>
    </div>
    <input type="text" data-cari="#daftar-karyawan" placeholder="Cari nama, NIP, atau divisi"
           aria-label="Cari karyawan">
  </div>
</div>

<div class="panel" id="daftar-karyawan">
  <div class="tabel-gulir hanya-desktop">
    <table class="tabel-admin">
      <thead><tr><th>#</th><th>Karyawan</th><th>NIP</th><th>Divisi</th><th>Status kerja</th><th>Akun</th><th></th></tr></thead>
      <tbody>
      <?php $no = 0; foreach ($daftar as $o): $nonaktif = $o['blokir'] === 'Y'; $tautan = '?module=detail_karyawan&id=' . (int) $o['id']; ?>
        <tr data-href="<?= e($tautan) ?>"<?= $nonaktif ? ' class="baris-redup"' : '' ?>>
          <td class="redup"><?= ++$no ?></td>
          <td><span class="sel-orang"><img src="<?= url('dist/img/' . rawurlencode($o['foto'] ?: 'user2-160x160.jpg')) ?>" alt="" width="32" height="32" loading="lazy" onerror="this.style.visibility='hidden'"><a href="<?= e($tautan) ?>"><?= e($o['nama']) ?></a></span></td>
          <td><?= e($o['nip']) ?></td>
          <td class="redup"><?= e($o['divisi']) ?></td>
          <td><?= e($o['status']) ?></td>
          <td><span class="status status--<?= $nonaktif ? 'alpha' : 'hadir' ?>"><?= $nonaktif ? 'Nonaktif' : 'Aktif' ?></span></td>
          <td class="angka"><a class="btn btn--kecil btn--garis" href="<?= e($tautan) ?>">Detail</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="panel-isi panel-isi--rapat hanya-hp">
    <?php foreach ($daftar as $o):
      $nonaktif = $o['blokir'] === 'Y';
    ?>
      <a class="baris" href="?module=detail_karyawan&id=<?= (int) $o['id'] ?>"
         style="padding:var(--s3) var(--s4);border-bottom:1px solid var(--line);
                color:inherit;text-decoration:none<?= $nonaktif ? ';opacity:.55' : '' ?>">
        <img src="<?= url('dist/img/' . rawurlencode($o['foto'] ?: 'user2-160x160.jpg')) ?>"
             alt="" width="40" height="40" loading="lazy"
             style="border-radius:50%;object-fit:cover;background:var(--surface-sub)">

        <span style="flex:1;min-width:0">
          <span class="tebal" style="display:block;overflow:hidden;
                text-overflow:ellipsis;white-space:nowrap"><?= e($o['nama']) ?></span>
          <span class="mini redup"><?= e($o['nip']) ?> · <?= e($o['divisi']) ?></span>
        </span>

        <?php if ($nonaktif): ?>
          <span class="status status--alpha">Nonaktif</span>
        <?php endif; ?>
        <?= ikon('maju', 'ikon') ?>
      </a>
    <?php endforeach; ?>

    <div data-hasil-kosong class="kosong sembunyi">
      <h3>Tidak ada yang cocok</h3>
      <p>Coba kata kunci lain.</p>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
