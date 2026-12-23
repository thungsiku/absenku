<?php
/**
 * Beranda Admin — ringkasan operasional yang dioptimalkan untuk ponsel.
 */

$judul   = 'Beranda';
$periode = periode_sah(ambil('periode') ?: null);
$hari    = date('Y-m-d');

$ringkas = q1(
    "SELECT
        (SELECT COUNT(*) FROM karyawan k JOIN user u ON u.username = k.username
          WHERE u.blokir = 'N' AND u.status = 'Aktif' AND u.level = 'Karyawan')      AS aktif,
        (SELECT COUNT(*) FROM absen_log
          WHERE tanggal = ? AND absen_masuk <> '')                                   AS masuk,
        (SELECT COUNT(*) FROM absen_log
          WHERE tanggal = ? AND keterangan IN ('Offday','LN','Cuti','Izin','Sakit')) AS libur,
        (SELECT COUNT(*) FROM permohonan_cuti WHERE status = 'Pending')              AS cuti_tunggu,
        (SELECT COUNT(*) FROM target WHERE bulan = ? AND status = 'Pending')         AS target_tunggu,
        (SELECT COUNT(*) FROM onday_temp WHERE status = 'Pending')                   AS onday_tunggu,
        (SELECT COUNT(*) FROM absen_rekap WHERE periode = ?)                         AS rekap_siap,
        (SELECT COUNT(*) FROM gaji_rekap  WHERE periode = ?)                         AS gaji_siap",
    [$hari, $hari, $periode, $periode, $periode]
) ?: [];

$aktif  = (int) ($ringkas['aktif'] ?? 0);
$masuk  = (int) ($ringkas['masuk'] ?? 0);
$libur  = (int) ($ringkas['libur'] ?? 0);
$belum  = max(0, $aktif - $masuk - $libur);
$hari_kerja = max(0, $aktif - $libur);
$persen_hadir = $hari_kerja > 0 ? (int) round($masuk / $hari_kerja * 100) : 0;
$persen_hadir = min(100, max(0, $persen_hadir));

$n_pinjam_ajuan = 0;
try {
    pinjaman_ajuan_pastikan();
    $n_pinjam_ajuan = (int) qval("SELECT COUNT(*) FROM pinjaman_ajuan WHERE status = 'Pending'", [], 0);
} catch (Throwable $e) {}

$tunggu = (int) ($ringkas['cuti_tunggu'] ?? 0)
        + (int) ($ringkas['target_tunggu'] ?? 0)
        + (int) ($ringkas['onday_tunggu'] ?? 0)
        + $n_pinjam_ajuan;

$antrean = [
    ['?module=cuti', 'Cuti, izin & sakit', (int) ($ringkas['cuti_tunggu'] ?? 0)],
    ['?module=target&periode=' . urlencode($periode) . '&status=Pending', 'Target karyawan', (int) ($ringkas['target_tunggu'] ?? 0)],
    ['?module=permohonan_onday&periode=' . urlencode($periode), 'On / Off day', (int) ($ringkas['onday_tunggu'] ?? 0)],
    ['?module=pinjaman', 'Pinjaman', $n_pinjam_ajuan],
];

$rekap_siap = min($aktif, (int) ($ringkas['rekap_siap'] ?? 0));
$gaji_siap  = min($aktif, (int) ($ringkas['gaji_siap'] ?? 0));
$rekap_persen = $aktif > 0 ? (int) round($rekap_siap / $aktif * 100) : 0;
$gaji_persen  = $aktif > 0 ? (int) round($gaji_siap / $aktif * 100) : 0;

$nama_admin = (string) ($_SESSION['nama'] ?? $_SESSION['username'] ?? 'Admin');

$log_terbaru = [];
try {
    jejak_pastikan_tabel();
    $log_terbaru = qall(
        "SELECT j.*, COALESCE(u.nama, j.pelaku) AS nama_pelaku,
                COALESCE(NULLIF(j.peran, ''), u.level, 'Sistem') AS role_tampil
           FROM jejak j
      LEFT JOIN user u ON u.username = j.pelaku COLLATE utf8mb4_general_ci
       ORDER BY j.waktu DESC, j.id DESC
          LIMIT 5"
    );
} catch (Throwable $e) {}

$belum_absen = qall(
    "SELECT k.nip, k.nama, k.divisi
       FROM karyawan k
       JOIN user u ON u.username = k.username
      WHERE u.blokir = 'N' AND u.status = 'Aktif' AND u.level = 'Karyawan'
        AND NOT EXISTS (
            SELECT 1 FROM absen_log a
             WHERE a.id_karyawan = k.nip AND a.tanggal = ?
               AND (a.absen_masuk <> '' OR a.keterangan IN ('Offday','LN','Cuti','Izin','Sakit'))
        )
      ORDER BY k.nama LIMIT 12",
    [$hari]
);

require __DIR__ . '/../../layout/kepala.php';

$menu_absensi = [];
$menu_utama = [];
$menu_lainnya = [];
$menu_footer = ['home', 'absen', 'karyawan', 'penggajian', 'aktivitas'];
$menu_kategori_absensi = ['cuti', 'permohonan_onday', 'libur_nasional'];
$menu_kategori_utama = ['target', 'pinjaman'];
$menu_total = 0;
$menu_ikon_dikecualikan = [
    'lembur', 'user', 'hey', 'pusat_bantuan', 'kebijakan_privasi',
    'syarat_ketentuan', 'tentang',
];
$menu_warna = ['tile--biru', 'tile--hijau', 'tile--ungu', 'tile--oranye',
               'tile--merah', 'tile--pink', 'tile--abu', 'tile--emas'];
$warna_index = 0;
foreach ($_menu as [$grup_menu, $tautan_menu]) {
    foreach ($tautan_menu as [$href_menu, $ikon_menu, $label_menu]) {
        parse_str((string) parse_url($href_menu, PHP_URL_QUERY), $parameter_menu);
        $modul_menu = (string) ($parameter_menu['module'] ?? '');
        if (in_array($modul_menu, $menu_footer, true)
            || in_array($modul_menu, $menu_ikon_dikecualikan, true)) continue;
        if ($modul_menu === 'permohonan_onday') $label_menu = 'On Day';
        if ($modul_menu === 'target') $label_menu = 'Target';
        $item_menu = [$href_menu, $ikon_menu, $label_menu, $menu_warna[$warna_index % count($menu_warna)]];
        $warna_index++;
        $menu_total++;
        if (in_array($modul_menu, $menu_kategori_absensi, true)) {
            $menu_absensi[] = $item_menu;
        } elseif (in_array($modul_menu, $menu_kategori_utama, true)) {
            $menu_utama[] = $item_menu;
        } else {
            $menu_lainnya[] = $item_menu;
        }
    }
}
$menu_tanpa_dropdown = $menu_total <= 8;
$menu_tampil = array_merge(
    $menu_absensi,
    $menu_utama,
    $menu_tanpa_dropdown ? $menu_lainnya : []
);
?>

<div class="admin-dashboard">
  <section class="dashboard-welcome">
    <div>
      <p class="dashboard-welcome-date"><?= e(tgl($hari)) ?></p>
      <h2>Selamat Datang, <?= e($nama_admin) ?></h2>
      <p>Ringkasan operasional hari ini</p>
    </div>
    <span class="dashboard-role">Admin</span>
  </section>

  <section class="panel dashboard-attendance" aria-labelledby="dashboard-attendance-title">
    <div class="dashboard-attendance-content">
      <div class="dashboard-attendance-copy">
        <p class="dashboard-attendance-title" id="dashboard-attendance-title">Kehadiran hari ini</p>
        <h3><?= $masuk ?> karyawan hadir</h3>
        <p><?= $hari_kerja ?> karyawan aktif dijadwalkan</p>
        <div class="dashboard-attendance-legend">
          <div><span class="dashboard-dot dashboard-dot--hadir"></span><span>Sudah masuk</span><b><?= $masuk ?></b></div>
          <button type="button" class="dashboard-legend-toggle" id="toggle-belum-absen"
                  aria-expanded="false" aria-controls="belum-absen">
            <span class="dashboard-dot dashboard-dot--belum"></span><span>Belum absen</span><b><?= $belum ?></b>
          </button>
          <div><span class="dashboard-dot dashboard-dot--libur"></span><span>Libur / izin</span><b><?= $libur ?></b></div>
        </div>
      </div>
      <div class="dashboard-donut" style="--progress:<?= $persen_hadir ?>%"
           role="img" aria-label="Kehadiran hari ini <?= $persen_hadir ?> persen">
        <div class="dashboard-donut-center">
          <strong><?= $persen_hadir ?>%</strong>
          <span>kehadiran</span>
        </div>
      </div>
    </div>
    <a class="dashboard-inline-link" href="?module=absen&periode=<?= e($periode) ?>">Lihat rincian absensi</a>
  </section>

  <section class="panel admin-category-menu" aria-label="Kategori menu Admin">
    <div class="panel-kepala"><h3>Kategori Lainnya</h3></div>
    <div class="panel-isi">
      <div class="grid-ikon">
        <?php foreach ($menu_tampil as [$href_menu, $ikon_menu, $label_menu, $warna_menu]): ?>
          <a class="tile-ikon tile-klik <?= e($warna_menu) ?>" href="<?= e($href_menu) ?>" title="<?= e($label_menu) ?>">
            <div class="tile-ikon-label"><?= e($label_menu) ?></div>
            <div class="tile-ikon-simbol"><?= ikon($ikon_menu) ?></div>
          </a>
        <?php endforeach; ?>
        <?php if (!$menu_tanpa_dropdown): ?>
          <button type="button" class="tile-ikon tile--ungu tile-semua" id="btn-admin-menu-semua"
                  aria-expanded="false" aria-controls="admin-menu-lainnya">
            <div class="tile-ikon-label">Semua</div>
            <div class="tile-ikon-simbol"><?= ikon('semua') ?></div>
            <div class="tile-ikon-nilai" id="teks-admin-menu-semua">Tampilkan</div>
          </button>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <?php if (!$menu_tanpa_dropdown && $menu_lainnya): ?>
  <section class="panel" id="admin-menu-lainnya" hidden>
    <div class="panel-kepala"><h3>Lainnya</h3></div>
    <div class="panel-isi">
      <div class="grid-ikon">
        <?php foreach ($menu_lainnya as [$href_menu, $ikon_menu, $label_menu, $warna_menu]): ?>
          <a class="tile-ikon tile-klik <?= e($warna_menu) ?>" href="<?= e($href_menu) ?>" title="<?= e($label_menu) ?>">
            <div class="tile-ikon-label"><?= e($label_menu) ?></div>
            <div class="tile-ikon-simbol"><?= ikon($ikon_menu) ?></div>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <section class="panel dashboard-queue">
    <div class="panel-kepala dashboard-panel-heading">
      <h3>Menunggu keputusan</h3>
      <span class="status status--tunggu"><?= $tunggu ?></span>
    </div>
    <div class="panel-isi dashboard-queue-list">
      <?php if ($tunggu): ?>
        <?php foreach ($antrean as [$href, $label, $jumlah]): ?>
          <?php if (!$jumlah) continue; ?>
          <a class="dashboard-queue-row" href="<?= e($href) ?>">
            <span><?= e($label) ?></span>
            <b><?= $jumlah ?> menunggu</b>
          </a>
        <?php endforeach; ?>
      <?php else: ?>
        <p class="dashboard-empty">Tidak ada pengajuan yang menunggu keputusan.</p>
      <?php endif; ?>
    </div>
  </section>

  <section class="panel dashboard-payroll">
    <div class="panel-kepala">
      <h3>Penggajian <?= e(nama_periode($periode)) ?></h3>
      <?= html_pilih_periode($periode) ?>
    </div>
    <div class="panel-isi">
      <div class="dashboard-payroll-content">
        <div class="dashboard-progress-item">
          <div class="dashboard-progress-label"><span>Rekap absensi</span><b><?= $rekap_siap ?> / <?= $aktif ?></b></div>
          <div class="dashboard-progress-track" role="progressbar" aria-label="Rekap absensi siap"
               aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $rekap_persen ?>">
            <span style="width:<?= $rekap_persen ?>%"></span>
          </div>
        </div>
        <div class="dashboard-progress-item">
          <div class="dashboard-progress-label"><span>Slip gaji siap</span><b><?= $gaji_siap ?> / <?= $aktif ?></b></div>
          <div class="dashboard-progress-track" role="progressbar" aria-label="Slip gaji siap"
               aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $gaji_persen ?>">
            <span style="width:<?= $gaji_persen ?>%"></span>
          </div>
        </div>
      </div>
      <a class="dashboard-payroll-link" href="?module=penggajian&periode=<?= e($periode) ?>">Buka penggajian</a>
    </div>
  </section>

  <section class="panel dashboard-activity">
    <div class="panel-kepala dashboard-panel-heading">
      <h3>Aktivitas terbaru</h3>
      <a class="mini" href="?module=aktivitas" style="font-weight:650;text-decoration:none;color:var(--brass)">Lihat semua</a>
    </div>
    <?php if (!$log_terbaru): ?>
      <div class="kosong"><p>Belum ada catatan aktivitas.</p></div>
    <?php else: ?>
      <div class="panel-isi panel-isi--rapat">
        <div class="timeline-list">
          <?php foreach ($log_terbaru as $j):
            $role = (string) ($j['role_tampil'] ?? 'Sistem');
            $is_pimpinan = in_array($role, ['Admin', 'Staff'], true);
            $badge_cls = $is_pimpinan ? 'role-badge--pimpinan' : ($role === 'Karyawan' ? 'role-badge--karyawan' : 'role-badge--sistem');
          ?>
            <div class="timeline-item">
              <div class="timeline-ikon <?= $is_pimpinan ? 'tone--ungu' : 'tone--biru' ?>"><?= ikon('riwayat') ?></div>
              <div class="timeline-isi">
                <div class="timeline-kepala">
                  <b class="timeline-judul"><?= e(label_aksi_jejak((string) $j['aksi'])) ?></b>
                  <span class="role-badge <?= e($badge_cls) ?>"><?= e($role) ?></span>
                </div>
                <div class="timeline-meta">
                  <b><?= e((string) ($j['nama_pelaku'] ?? $j['pelaku'])) ?></b>
                  <span class="redup">· <?= e(substr((string) $j['waktu'], 11, 5)) ?> · <?= e(tgl(substr((string) $j['waktu'], 0, 10), 'pendek')) ?></span>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
  </section>

  <section class="panel dashboard-absentees" id="belum-absen" hidden>
    <div class="panel-kepala dashboard-panel-heading">
      <h3>Belum absen hari ini</h3>
      <span class="status<?= $belum ? ' status--alpha' : ' status--hadir' ?>"><?= $belum ?></span>
    </div>
    <?php if (!$belum_absen): ?>
      <div class="kosong">
        <h3>Semua sudah tercatat</h3>
        <p>Tidak ada karyawan aktif yang belum absen hari ini.</p>
      </div>
    <?php else: ?>
      <div class="panel-isi panel-isi--rapat">
        <?php foreach ($belum_absen as $k): ?>
          <a class="baris dashboard-absent-link" href="?module=detail_absen&id=<?= e($k['nip']) ?>&periode=<?= e($periode) ?>"
             style="padding:var(--s3) var(--s4);border-bottom:1px solid var(--line)">
            <span style="flex:1;min-width:0">
              <span class="tebal" style="display:block"><?= e($k['nama']) ?></span>
              <span class="mini redup"><?= e($k['divisi']) ?></span>
            </span>
          </a>
        <?php endforeach; ?>
      </div>
      <?php if ($belum > count($belum_absen)): ?>
        <div class="panel-kaki">Menampilkan <?= count($belum_absen) ?> dari <?= $belum ?> orang.</div>
      <?php endif; ?>
    <?php endif; ?>
  </section>

</div>

<script>
(function () {
  var btn = document.getElementById('btn-admin-menu-semua');
  var panel = document.getElementById('admin-menu-lainnya');
  var teks = document.getElementById('teks-admin-menu-semua');
  if (!btn || !panel) return;
  panel.classList.add('admin-menu-slide');
  btn.addEventListener('click', function () {
    var buka = !panel.classList.contains('is-buka');
    if (buka) {
      panel.hidden = false;
      panel.removeAttribute('hidden');
      void panel.offsetHeight;
      panel.classList.add('is-buka');
      btn.setAttribute('aria-expanded', 'true');
      btn.classList.add('is-on');
      if (teks) teks.textContent = 'Sembunyikan';
      return;
    }

    panel.classList.remove('is-buka');
    btn.setAttribute('aria-expanded', 'false');
    btn.classList.remove('is-on');
    if (teks) teks.textContent = 'Tampilkan';
    window.setTimeout(function () {
      if (!panel.classList.contains('is-buka')) {
        panel.hidden = true;
        panel.setAttribute('hidden', '');
      }
    }, 360);
  });
})();
(function () {
  var tombol = document.getElementById('toggle-belum-absen');
  var panel = document.getElementById('belum-absen');
  if (!tombol || !panel) return;
  tombol.addEventListener('click', function () {
    var buka = panel.hidden;
    panel.hidden = !buka;
    tombol.setAttribute('aria-expanded', buka ? 'true' : 'false');
    if (buka) panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
  });
})();
</script>

<?php require __DIR__ . '/../../layout/kaki.php'; ?>
