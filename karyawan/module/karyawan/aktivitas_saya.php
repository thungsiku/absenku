<?php
/**
 * Riwayat aktivitas (tabel jejak) milik karyawan yang sedang masuk.
 */

wajib_masuk(['Karyawan']);
jejak_pastikan_tabel();

$nip  = nip();
$user = (string) ($_SESSION['username'] ?? '');

$daftar = [];
if ($user !== '') {
    try {
        $daftar = qall(
            "SELECT * FROM jejak
              WHERE pelaku = ? OR sasaran = ?
              ORDER BY waktu DESC, id DESC
              LIMIT 80",
            [$user, $nip]
        );
    } catch (Throwable $e) {
        $daftar = [];
    }
}

$judul = 'Aktivitas saya';
$balik = '?module=profil_karyawan';
require __DIR__ . '/../../../layout/kepala.php';
?>

<div class="panel">
  <div class="panel-kepala">
    <h3>Riwayat aktivitas</h3>
    <span class="mini redup"><?= count($daftar) ?> tercatat</span>
  </div>
  <?php if (!$daftar): ?>
    <div class="kosong">
      <h3>Belum ada aktivitas</h3>
      <p>Riwayat login, absensi, pengajuan cuti/izin, dan perubahan akun Anda akan muncul di sini.</p>
    </div>
  <?php else: ?>
    <div class="panel-isi panel-isi--rapat">
      <div class="timeline-list">
        <?php foreach ($daftar as $j):
          $aksi = (string) ($j['aksi'] ?? '');
          $ik_log = str_contains($aksi, 'login') ? 'masuk-kerja'
                  : (str_contains($aksi, 'logout') ? 'keluar'
                  : (str_contains($aksi, 'absen') ? 'kalender'
                  : (str_contains($aksi, 'cuti') ? 'pesawat'
                  : (str_contains($aksi, 'sandi') ? 'gembok' : 'riwayat'))));
          $tone_cls = str_contains($aksi, 'tolak') ? 'tone--merah'
                    : (str_contains($aksi, 'setujui') || str_contains($aksi, 'masuk') ? 'tone--hijau'
                    : 'tone--biru');
        ?>
          <div class="timeline-item">
            <div class="timeline-ikon <?= e($tone_cls) ?>"><?= ikon($ik_log) ?></div>
            <div class="timeline-isi">
              <div class="timeline-kepala">
                <b class="timeline-judul"><?= e(label_aksi_jejak($aksi)) ?></b>
              </div>
              <?php if (!empty($j['rincian'])): ?>
                <div class="timeline-rincian"><?= e(mb_strimwidth((string) $j['rincian'], 0, 120, '…')) ?></div>
              <?php endif; ?>
              <div class="timeline-waktu">
                <?= e(tgl(substr((string) $j['waktu'], 0, 10), 'sedang')) ?> · <?= e(substr((string) $j['waktu'], 11, 5)) ?>
                <?php if (!empty($j['ip'])): ?> · IP <?= e((string) $j['ip']) ?><?php endif; ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
