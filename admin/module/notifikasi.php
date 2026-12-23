<?php
/**
 * Aktivitas terbaru yang menjadi notifikasi Admin.
 */

wajib_masuk(['Admin', 'Staff']);

if (peran() !== 'Admin') {
    $judul = 'Notifikasi';
    require __DIR__ . '/../../layout/kepala.php';
    echo '<div class="panel"><div class="kosong"><h3>Belum ada notifikasi baru</h3><p>Pengajuan cuti, target, dan on day muncul di beranda.</p></div></div>';
    require __DIR__ . '/../../layout/kaki.php';
    return;
}

if (!jejak_pastikan_tabel()) gagal(503, 'Log aktivitas belum tersedia untuk menampilkan notifikasi.');
$daftar = qall(
    "SELECT j.id, j.waktu, j.pelaku, j.peran, j.aksi, j.sasaran, j.rincian,
            COALESCE(u.nama, j.pelaku) AS nama_pelaku,
            COALESCE(NULLIF(j.peran, ''), u.level, 'Sistem') AS role_tampil
       FROM jejak j
  LEFT JOIN user u ON u.username = j.pelaku COLLATE utf8mb4_general_ci
      WHERE j.peran IN ('Admin','Staff','Karyawan')
   ORDER BY j.id DESC
      LIMIT 100"
);

$judul = 'Notifikasi';
$balik = '?module=home';
require __DIR__ . '/../../layout/kepala.php';
?>

<div class="panel">
  <div class="panel-kepala">
    <h3>Aktivitas Admin &amp; Karyawan</h3>
    <span class="mini redup"><?= count($daftar) ?> terbaru</span>
  </div>
  <?php if (!$daftar): ?>
    <div class="kosong">
      <h3>Belum ada aktivitas</h3>
      <p>Aktivitas yang tercatat akan muncul di sini dan memberi notifikasi saat ada aktivitas baru.</p>
    </div>
  <?php else: ?>
    <div class="panel-isi panel-isi--rapat">
      <div class="timeline-list">
        <?php foreach ($daftar as $j):
          $role = (string) ($j['role_tampil'] ?? 'Sistem');
          $is_pimpinan = in_array($role, ['Admin', 'Staff'], true);
          $badge_cls = $is_pimpinan ? 'role-badge--pimpinan' : 'role-badge--karyawan';
          $aksi = (string) ($j['aksi'] ?? '');
          $ik_log = str_contains($aksi, 'login') ? 'masuk-kerja'
                  : (str_contains($aksi, 'logout') ? 'keluar'
                  : (str_contains($aksi, 'absen') ? 'kalender'
                  : (str_contains($aksi, 'cuti') ? 'pesawat'
                  : (str_contains($aksi, 'user') ? 'orang'
                  : (str_contains($aksi, 'sandi') ? 'gembok' : 'riwayat')))));
          $tone_cls = str_contains($aksi, 'tolak') ? 'tone--merah'
                    : (str_contains($aksi, 'setujui') || str_contains($aksi, 'masuk') ? 'tone--hijau'
                    : ($is_pimpinan ? 'tone--ungu' : 'tone--biru'));
        ?>
          <div class="timeline-item">
            <div class="timeline-ikon <?= e($tone_cls) ?>"><?= ikon($ik_log) ?></div>
            <div class="timeline-isi">
              <div class="timeline-kepala">
                <b class="timeline-judul"><?= e(label_aksi_jejak($aksi)) ?></b>
                <span class="role-badge <?= e($badge_cls) ?>"><?= e($role) ?></span>
              </div>
              <div class="timeline-meta">
                <b><?= e((string) $j['nama_pelaku']) ?></b>
                <span class="redup">(@<?= e((string) $j['pelaku']) ?>)</span>
                <?php if ($j['sasaran'] !== ''): ?>
                  <span class="redup">→ <?= e((string) $j['sasaran']) ?></span>
                <?php endif; ?>
              </div>
              <?php if ($j['rincian'] !== ''): ?>
                <div class="timeline-rincian"><?= e((string) $j['rincian']) ?></div>
              <?php endif; ?>
              <div class="timeline-waktu">
                <?= e(tgl(substr((string) $j['waktu'], 0, 10), 'sedang')) ?> · <?= e(substr((string) $j['waktu'], 11, 5)) ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../../layout/kaki.php'; ?>
