<?php
/**
 * layout/kepala.php — bagian atas setiap halaman.
 *
 * Menggantikan admin/index.php, karyawan/index.php, sidebar.php, navbar.php,
 * dan footer.php yang dulu berisi empat set CSS berbeda.
 *
 * Modul cukup menyetel dua variabel sebelum memuat file ini:
 *   $judul   — judul halaman
 *   $balik   — URL tombol kembali (opsional, muncul di ponsel)
 */

require_once __DIR__ . '/ikon.php';

$judul   = $judul   ?? 'AbsenKu';
$balik   = $balik   ?? null;   // null = hitung otomatis di bawah
$peran   = peran();
$modul   = ambil('module', 'home');
$saya    = pengguna();
$tipografi = tipografi_pengaturan();
$warna_tema_terang = '#5738ee';
$warna_tema_gelap = '#191433';

$kelas_app = ((($peran) === 'Karyawan') ? ('app app--karyawan') : ((($peran) === 'Staff') ? ('app app--staff') : ('app app--admin')));

/** Menu per peran — dikelompokkan sesuai kategori. */
function menu_peran(string $peran, string $periode): array
{
    $absen_admin = ['?module=absen&periode=' . $periode, 'kalender', 'Absensi'];

    return ((($peran) === 'Admin') ? ([
            ['Utama', [
                ['?module=home', 'beranda', 'Beranda'],
            ]],
            ['Kehadiran & jadwal', [
                $absen_admin,
                ['?module=cuti&tahun=' . date('Y'), 'pesawat', 'Cuti, izin & sakit'],
                ['?module=lembur&periode=' . $periode, 'jam', 'Lembur'],
                ['?module=permohonan_onday&periode=' . $periode, 'masuk-kerja', 'On / Off day'],
                ['?module=libur_nasional&periode=' . $periode, 'kalender', 'Libur Nasional'],
            ]],
            ['Kinerja & laporan', [
                ['?module=target&periode=' . $periode, 'grafik', 'Target karyawan'],
                ['?module=rekapitulasi_absen', 'daftar', 'Rekapitulasi'],
                ['?module=aktivitas', 'riwayat', 'Log aktivitas'],
            ]],
            ['Keuangan & payroll', [
                ['?module=penggajian&periode=' . $periode, 'dompet', 'Penggajian'],
                ['?module=master_gaji', 'uang', 'Master gaji'],
                ['?module=pinjaman', 'kartu', 'Pinjaman'],
            ]],
            ['Organisasi & akses', [
                ['?module=karyawan', 'orang', 'Karyawan'],
                ['?module=divisi', 'kartu', 'Jam Kerja'],
                ['?module=user', 'gembok', 'Akun pengguna'],
            ]],
            ['Sistem & bantuan', [
                ['?module=hey', 'roda', 'Pengaturan aplikasi'],
                ['?module=pusat_bantuan', 'bantuan', 'Bantuan & FAQ'],
                ['?module=kebijakan_privasi', 'perisai', 'Kebijakan privasi'],
                ['?module=syarat_ketentuan', 'dokumen', 'Syarat & ketentuan'],
                ['?module=tentang', 'info', 'Tentang aplikasi'],
            ]],
        ]) : ((($peran) === 'Staff') ? ([
            ['Utama', [
                ['?module=home', 'beranda', 'Beranda'],
            ]],
            ['Kehadiran & jadwal', [
                $absen_admin,
                ['?module=cuti&tahun=' . date('Y'), 'pesawat', 'Cuti, izin & sakit'],
                ['?module=permohonan_onday&periode=' . $periode, 'masuk-kerja', 'On / Off day'],
            ]],
            ['Kinerja & laporan', [
                ['?module=target&periode=' . $periode, 'grafik', 'Target karyawan'],
                ['?module=rekapitulasi_absen', 'daftar', 'Rekapitulasi'],
                ['?module=aktivitas', 'riwayat', 'Log aktivitas'],
            ]],
            ['Data', [
                ['?module=karyawan', 'orang', 'Karyawan'],
            ]],
            ['Bantuan & legal', [
                ['?module=pusat_bantuan', 'bantuan', 'Bantuan & FAQ'],
                ['?module=kebijakan_privasi', 'perisai', 'Kebijakan privasi'],
                ['?module=syarat_ketentuan', 'dokumen', 'Syarat & ketentuan'],
                ['?module=tentang', 'info', 'Tentang aplikasi'],
            ]],
        ]) : ([])));
}

/** Lima tab bawah. Untuk karyawan ini navigasi utama. */
function tab_peran(string $peran, string $periode, string $nip): array
{
    return ((($peran) === 'Karyawan') ? ([
            ['?module=home', 'beranda', 'Beranda'],
            ['?module=detail_absen&id=' . urlencode($nip) . '&periode=' . $periode, 'kalender', 'Absensi'],
            ['?module=pengajuan', 'daftar', 'Ajuan'],
            ['?module=penggajian&periode=' . $periode, 'dompet', 'Gaji'],
            ['?module=aktivitas_saya', 'riwayat', 'Aktivitas'],
        ]) : ((($peran) === 'Staff') ? ([
            ['?module=home', 'beranda', 'Beranda'],
            ['?module=absen&periode=' . $periode, 'kalender', 'Absensi'],
            ['?module=target&periode=' . $periode, 'grafik', 'Target'],
            ['?module=karyawan', 'orang', 'Karyawan'],
        ]) : ([
            ['?module=home', 'beranda', 'Beranda'],
            ['?module=absen&periode=' . $periode, 'kalender', 'Absensi'],
            ['?module=karyawan', 'orang', 'Karyawan'],
            ['?module=penggajian&periode=' . $periode, 'dompet', 'Gaji'],
            ['?module=aktivitas', 'riwayat', 'Aktivitas'],
        ])));
}

/**
 * Induk setiap halaman, untuk tombol kembali.
 *
 * Sebelumnya tombol kembali hanya muncul bila modul menyetel $balik sendiri.
 * Modul yang lupa menyetelnya tidak punya tombol apa pun — dan di sisi
 * karyawan tidak ada tombol menu sebagai gantinya, jadi halaman itu benar-benar
 * buntu selain lewat tab bawah. Peta ini membuat tombol kembali selalu ada.
 */
function induk_modul(string $modul, string $peran, string $periode): ?string
{
    /* Halaman utama tiap peran: tidak perlu tombol kembali, karena di situ
       justru tombol menu yang harus muncul (admin dan staff) atau tab bawah
       yang sudah menanganinya (karyawan). Mengembalikan null berarti
       "biarkan tombol menu yang tampil". */
    $akar_admin = ['home', 'absen', 'karyawan', 'penggajian', 'aktivitas'];
    $akar_staff = ['home', 'absen', 'karyawan', 'penggajian', 'target',
                   'divisi', 'user', 'cuti', 'pinjaman', 'lembur', 'aktivitas',
                   'rekapitulasi_absen', 'master_gaji', 'libur_nasional', 'hey',
                   'pusat_bantuan', 'kebijakan_privasi', 'syarat_ketentuan', 'tentang'];
    $akar_karyawan = ['home', 'pengajuan', 'penggajian', 'aktivitas_saya', 'detail_absen'];
    // (tab bawah: Beranda, Absensi, Ajuan, Gaji, Aktivitas)

    if ($peran === 'Karyawan') {
        if (in_array($modul, $akar_karyawan, true)) return null;
    } elseif ($peran === 'Admin' && in_array($modul, $akar_admin, true)) {
        return null;
    } elseif ($peran === 'Staff' && in_array($modul, $akar_staff, true)) {
        return null;
    }

    $p = '&periode=' . urlencode($periode);

    return (in_array($modul, ['kebijakan_privasi', 'syarat_ketentuan', 'tentang'], true) ? '?module=pusat_bantuan'
         : ($modul === 'pusat_bantuan' ? ($peran === 'Karyawan' ? '?module=profil_karyawan' : '?module=home')
         : ($modul === 'pengaturan_app' ? '?module=profil_karyawan'
         : ($modul === 'profil_karyawan' ? '?module=home'
         : ($modul === 'aktivitas' ? '?module=home'
         : (in_array(($modul), ['detail_absen', 'permohonan_onday', 'cek_spesial', 'verif_libur'], true) ? ('?module=absen' . $p)
         : (in_array(($modul), ['isi_absen', 'edit_log_absen', 'lihat_foto', 'absen_kamera'], true) ? ($peran === 'Karyawan' ? '?module=detail_absen' . $p : '?module=absen' . $p)
         : (in_array(($modul), ['tambah_karyawan', 'edit_karyawan', 'detail_karyawan'], true) ? ('?module=karyawan')
         : (in_array(($modul), ['edit_profil_karyawan', 'edit_profil_saya', 'pengaturan', 'lihat_profil', 'rekening_saya', 'aturan_divisi', 'aktivitas_saya'], true) ? ($peran === 'Karyawan' ? '?module=profil_karyawan' : ($peran === 'Admin' && $modul === 'edit_profil_saya' ? '?module=profil_saya' : '?module=home'))
         : (in_array(($modul), ['tambah_divisi', 'edit_divisi', 'detail_divisi'], true) ? ('?module=divisi')
         : (in_array(($modul), ['tambahuser', 'edituser', 'detailuser'], true) ? ('?module=user')
         : (in_array(($modul), ['detail_cuti', 'daftar_cuti', 'tambah_cuti', 'edit_cuti', 'lihat_permohonan_cuti'], true) ? ('?module=cuti')
         : (in_array(($modul), ['target', 'tambah_target', 'edit_target', 'permohonan_target', 'pilih_karyawan_target'], true) ? ($peran === 'Karyawan' ? '?module=pengajuan' : '?module=target' . $p)
         : (in_array(($modul), ['detail_payroll', 'detail_laporan_gaji', 'laporan_gaji', 'master_gaji', 'pilih_karyawan_gaji', 'pilih_master_gaji', 'isi_payroll_tahunan'], true) ? ('?module=penggajian' . $p)
         : (in_array(($modul), ['tambah_master_gaji', 'edit_master_gaji', 'detail_master_gaji'], true) ? ('?module=master_gaji')
         : (in_array(($modul), ['print_slip', 'print_slip_gaji', 'print_laporan_slip'], true) ? ('?module=detail_payroll' . $p)
         : (in_array(($modul), ['tambah_pinjaman', 'detail_pinjaman', 'bayar_pinjaman', 'edit_trx_pinjaman', 'pilih_karyawan_pinjaman', 'ajukan_pinjaman'], true) ? ($peran === 'Karyawan' ? '?module=pengajuan' : '?module=pinjaman')
         : (in_array(($modul), ['isi_lembur', 'detail_lembur', 'cek_log_lembur', 'edit_log_lembur'], true) ? ($peran === 'Karyawan' ? '?module=profil_karyawan' : '?module=lembur' . $p)
         : (($modul === 'ajukan_spesial') ? ($peran === 'Karyawan' ? '?module=pengajuan' : '?module=home')
         : (($modul === 'rekap_gaji') ? '?module=penggajian'
         : (($modul === 'notifikasi') ? '?module=home'
         : (in_array(($modul), ['cuti', 'buat_permohonan_cuti'], true) ? ($peran === 'Karyawan' ? '?module=pengajuan' : '?module=cuti')
         : '?module=home'))))))))))))))))))))));
}

$periode_aktif = periode_sah(ambil('periode') ?: null);
$_menu = menu_peran($peran, $periode_aktif);   // Admin: menu samping (desktop) / laci (HP)
$_tab  = tab_peran($peran, $periode_aktif, nip());
$__admin_header_utama = ['home', 'absen', 'karyawan', 'penggajian', 'aktivitas'];
$__admin_header_subpage = $peran === 'Admin' && !in_array($modul, $__admin_header_utama, true);

if ($__admin_header_subpage) {
    $induk_admin = [
        'profil_saya' => '?module=home',
        'edit_profil_saya' => '?module=profil_saya',
        'hey' => '?module=profil_saya',
        'pengaturan' => '?module=profil_saya',
        'rekening_saya' => '?module=profil_saya',
        'pengaturan_app' => '?module=profil_saya',
        'user' => '?module=profil_saya',
        'pusat_bantuan' => '?module=profil_saya',
        'kebijakan_privasi' => '?module=profil_saya',
        'syarat_ketentuan' => '?module=profil_saya',
        'tentang' => '?module=profil_saya',
        'notifikasi' => '?module=home',
        'target' => '?module=home',
        'cuti' => '?module=home',
        'pinjaman' => '?module=home',
        'lembur' => '?module=home',
        'libur_nasional' => '?module=home',
        'divisi' => '?module=home',
        'master_gaji' => '?module=home',
        'rekapitulasi_absen' => '?module=home',
    ];

    if (isset($induk_admin[$modul])) {
        $balik = $induk_admin[$modul];
    } elseif ($balik === null || $balik === '' || $balik === '?module=home') {
        $balik = induk_modul($modul, $peran, $periode_aktif) ?: '?module=home';
    }
}

/** Modul aktif untuk menandai tautan yang sedang dibuka. */
/* Nama diawali garis bawah supaya tidak bertabrakan dengan variabel
   di dalam modul, yang berjalan di lingkup yang sama. */
$_tandai = fn(string $href): string
    => str_contains($href, 'module=' . $modul) ? ' aria-current="page"' : '';
?>
<!doctype html>
<html lang="id" data-font-scale="<?= (int) $tipografi['font_scale'] ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover">
<meta name="theme-color" id="meta-theme-color" content="<?= e($warna_tema_terang) ?>"
      data-color-light="<?= e($warna_tema_terang) ?>" data-color-dark="<?= e($warna_tema_gelap) ?>">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<script>
(function(){
  try {
    var t = localStorage.getItem('absenku-tema') || 'system';
    var dark = t === 'dark' || (t !== 'light' && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
    document.documentElement.setAttribute('data-tema', dark ? 'dark' : 'light');
    document.documentElement.setAttribute('data-tema-mode', t);
    var m = document.getElementById('meta-theme-color');
    if (m) {
      var c = dark ? m.getAttribute('data-color-dark') : m.getAttribute('data-color-light');
      m.setAttribute('content', c || (dark ? '#000000' : '#ffffff'));
    }
    var apple = document.querySelector('meta[name="apple-mobile-web-app-status-bar-style"]');
    if (apple) apple.setAttribute('content', dark ? 'black-translucent' : 'default');
  } catch (e) {}
})();
</script>
<title><?= e($judul) ?> — <?= e($apsname) ?></title>

<link rel="manifest" href="<?= url('manifest.json') ?>">
<link rel="icon" href="<?= url('favicon.png') ?>">
<link rel="apple-touch-icon" href="<?= url('favicon.png') ?>">
<meta name="apple-mobile-web-app-capable" content="yes">

<link rel="stylesheet" href="<?= url('assets/css/absenku.css') ?>?v=<?= e($versi) ?>-n46">
<link rel="stylesheet" href="<?= url('assets/css/mobile-native.css') ?>?v=1.0.0">
<link rel="stylesheet" href="<?= url('assets/css/rapi-mobile.css') ?>?v=1.0.3">
<link rel="stylesheet" href="<?= url('assets/css/absenku-native-v3.css') ?>?v=3.4.9">
<style>
:root { --app-font-family: <?= $tipografi['font_stack'] ?>; }
body, body *:not(code):not(pre):not(kbd):not(samp):not(.fa):not(.fas):not(.far):not(.fab):not(.material-icons):not([class*="icon-font"]) {
  font-family: var(--app-font-family) !important;
}
</style>
</head>
<?php
/* Tab footer hanya di halaman akar (beranda, absensi, ajuan, gaji, aktivitas) */
$__akar_tab_k = ['home', 'detail_absen', 'pengajuan', 'penggajian', 'aktivitas_saya', 'profil_karyawan'];
$__akar_tab_a = ['home', 'absen', 'karyawan', 'penggajian', 'aktivitas', 'profil_saya'];
$__akar_tab_s = ['home', 'absen', 'target', 'karyawan'];
$__tanpa_tab = ($peran === 'Karyawan' && !in_array($modul, $__akar_tab_k, true))
            || ($peran === 'Admin' && !in_array($modul, $__akar_tab_a, true))
            || ($peran === 'Staff' && !in_array($modul, $__akar_tab_s, true));

$__activity_latest = 0;
$__admin_notif = ['latest' => 0, 'unread' => 0];
$__notif_sound = (string) ($app['notif_sound'] ?? 'chime');
if (!in_array($__notif_sound, ['none', 'soft', 'chime', 'double', 'bell'], true)) {
    $__notif_sound = 'chime';
}
if (in_array($peran, ['Admin', 'Staff'], true) && jejak_pastikan_tabel()) {
    $__activity_latest = (int) qval(
        "SELECT COALESCE(MAX(id), 0) FROM jejak WHERE peran IN ('Admin','Staff','Karyawan')",
        [],
        0
    );
}
if ($peran === 'Admin' && $__activity_latest > 0) {
    $__admin_notif['latest'] = $__activity_latest;
    if (!isset($_SESSION['admin_jejak_dibaca_id'])) {
        $_SESSION['admin_jejak_dibaca_id'] = $__activity_latest;
    }
    if ($modul === 'notifikasi') {
        $_SESSION['admin_jejak_dibaca_id'] = $__activity_latest;
    }
    $__terakhir_dibaca = max(0, (int) $_SESSION['admin_jejak_dibaca_id']);
    $__admin_notif['unread'] = (int) qval(
        "SELECT COUNT(*) FROM jejak WHERE id > ? AND peran IN ('Admin','Staff','Karyawan')",
        [$__terakhir_dibaca],
        0
    );
}
?>
<body class="<?= $__tanpa_tab ? 'app--tanpa-tab' : '' ?> peran-<?= e(strtolower($peran)) ?> mod-<?= e(preg_replace('/[^a-z0-9_]/', '', $modul)) ?>"
      data-notif-sound="<?= e($__notif_sound) ?>"
      data-notif-user="<?= $peran === 'Karyawan' ? e(hash('sha256', 'notif:' . (string) ($_SESSION['username'] ?? ''))) : '' ?>"
      data-activity-latest="<?= (int) $__activity_latest ?>">

<div class="<?= $kelas_app ?>">

<?php if ($_menu): ?>
<nav class="rail" id="rail" aria-label="Menu utama">
    <div class="rail-merek">
        <img src="<?= url('dist/img/icon-logo.png') ?>" alt="" width="34" height="34">
        <div>
            <b><?= e($apsname) ?></b>
            <span><?= e($saya['divisi'] ?? $licensed) ?></span>
        </div>
    </div>

    <?php if ($peran !== 'Karyawan'): $__nm = (string) ($_SESSION['nama'] ?? $_SESSION['username'] ?? 'Admin'); ?>
    <div class="rail-pengguna">
        <span class="rail-avatar"><?= e(mb_strtoupper(mb_substr($__nm, 0, 1))) ?></span>
        <span><b><?= e($__nm) ?></b><small><?= e($peran) ?></small></span>
    </div>
    <?php endif; ?>
    <div class="rail-nav">
        <?php foreach ($_menu as [$gugus, $tautan]): ?>
            <div class="rail-gugus"><?= e($gugus) ?></div>
            <?php foreach ($tautan as [$href, $ik, $teks]): ?>
                <a class="tautan" href="<?= e($href) ?>"<?= $_tandai($href) ?>>
                    <?= ikon($ik) ?><span><?= e($teks) ?></span>
                </a>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </div>

    <div class="rail-kaki">
        <a class="tautan" href="<?= url('logout.php') ?>">
            <?= ikon('keluar') ?><span>Keluar, <?= e($_SESSION['nama'] ?? $_SESSION['username']) ?></span>
        </a>
    </div>
</nav>
<?php endif; ?>

<header class="topbar">
    <?php
      /* Perilaku Back ala aplikasi mobile:
         - Halaman beranda (home): tidak ada tombol back.
         - Submenu / halaman dalam: kembali ke halaman induk (atau history.back). */
      $__home_mod = in_array($modul, ['home', ''], true);
      if ($__home_mod) {
          $balik = '';
      } elseif (!$__admin_header_subpage && ($balik === null || $balik === '?module=home')) {
          $__induk = induk_modul($modul, $peran, $periode_aktif);
          $balik = $__induk !== null ? $__induk : ($balik === '?module=home' ? '?module=home' : '');
      }
      $__karyawan_header_utama = $peran === 'Karyawan'
          && in_array($modul, ['home', 'detail_absen', 'pengajuan', 'penggajian', 'aktivitas_saya'], true);
      if ($peran === 'Karyawan' && !$__karyawan_header_utama && !$balik) {
          $balik = '?module=home';
      }
      $__brand = ($peran === 'Karyawan' && $__karyawan_header_utama)
              || (in_array($peran, ['Admin', 'Staff'], true) && in_array($modul, ['home', 'absen', 'penggajian', 'karyawan', 'hey', 'target'], true) && !$balik && !$__admin_header_subpage);
    ?>
    <?php if ($balik): ?>
        <a class="btn btn--kecil btn--garis" href="<?= e($balik) ?>"
           <?= $peran === 'Karyawan' && in_array($modul, ['detail_absen', 'lihat_foto'], true) ? '' : 'data-back-native' ?>
           aria-label="Kembali"><?= ikon('kembali') ?></a>
    <?php elseif ($_menu): ?>
        <button class="btn btn--kecil btn--garis" id="buka-menu" aria-label="Buka menu" aria-expanded="false" aria-controls="rail">
            <?= ikon('menu') ?>
        </button>
    <?php elseif (!$__brand): ?>
        <span class="topbar-spacer" aria-hidden="true"></span>
    <?php endif; ?>

    <?php if ($peran !== 'Karyawan'): ?>
      <h1 class="topbar-judul-desktop"><?= e($judul) ?></h1>
    <?php endif; ?>
    <?php if ($__brand): ?>
      <h1 class="topbar-merek">
        <img class="topbar-logo" src="<?= url('dist/img/icon-logo.png') ?>" alt="" width="32" height="32"
             onerror="this.style.display='none'">
        <span><?= e($apsname) ?></span>
      </h1>
    <?php else: ?>
      <h1><?= e($judul) ?></h1>
    <?php endif; ?>

    <?php if ($peran === 'Karyawan' && $__karyawan_header_utama):
        /* Badge = jumlah item notifikasi belum dibaca (sumber sama dengan halaman notifikasi) */
        $__n_bell_tampil = 0;
        $__nip = nip();
        try {
            $__ids = [];
            if ($__nip) {
                foreach (qall("SELECT id FROM onday_temp WHERE id_karyawan = ? ORDER BY tanggal DESC LIMIT 20", [$__nip]) as $__o) {
                    $__ids[] = 'onday-' . (int) $__o['id'];
                }
                foreach (qall("SELECT MIN(id) id FROM permohonan_cuti WHERE id_karyawan = ? GROUP BY jenis_pengajuan, tgl_mulai, tgl_selesai ORDER BY tgl_mulai DESC LIMIT 15", [$__nip]) as $__c) {
                    $__ids[] = 'cuti-' . (int) $__c['id'];
                }
                foreach (qall("SELECT id FROM target WHERE nip = ? ORDER BY tanggal DESC LIMIT 15", [$__nip]) as $__t) {
                    $__ids[] = 'target-' . (int) $__t['id'];
                }
                $__per = date('m-Y');
                if (q1('SELECT 1 FROM gaji_rekap WHERE id_karyawan = ? AND periode = ? LIMIT 1', [$__nip, $__per])) {
                    $__ids[] = 'slip-' . $__per;
                }
                $__dibaca = notif_map_dibaca($__nip);
                foreach ($__ids as $__id) {
                    if (empty($__dibaca[$__id])) $__n_bell_tampil++;
                }
            }
        } catch (Throwable $e) { $__n_bell_tampil = 0; }
    ?>
      <div class="topbar-aksi">
        <button type="button" class="btn btn--kecil tombol-tema" data-ganti-tema aria-label="Ganti tema terang / gelap" title="Ganti tema terang / gelap">
          <?= ikon('bulan', 'ikon ikon-gelap') ?><?= ikon('matahari', 'ikon ikon-terang') ?>
        </button>
        <a class="btn btn--kecil topbar-lonceng" id="btn-lonceng" href="?module=notifikasi" aria-label="Notifikasi" title="Notifikasi">
          <?= ikon('lonceng') ?>
          <?php if ($__n_bell_tampil > 0): ?>
            <span class="badge-lonceng" id="badge-lonceng"><?= $__n_bell_tampil > 99 ? '99+' : $__n_bell_tampil ?></span>
          <?php endif; ?>
        </a>
        <?php
          $__foto_hdr = 'default_foto.png';
          try {
            $__kf = q1('SELECT foto FROM karyawan WHERE nip = ? LIMIT 1', [nip()]);
            if (!empty($__kf['foto'])) $__foto_hdr = $__kf['foto'];
          } catch (Throwable $e) {}
        ?>
        <a class="topbar-avatar" href="?module=profil_karyawan&id=<?= e(nip()) ?>" aria-label="Profil" title="Profil & Pengaturan">
          <img src="<?= url_foto_karyawan($__foto_hdr) ?>"
               alt="" width="34" height="34"
               onerror="this.src='<?= url('dist/img/default_foto.png') ?>'">
        </a>
      </div>
<?php endif; ?>
<?php if ($peran !== 'Karyawan' && !($__admin_header_subpage)): ?>
      <div class="topbar-aksi topbar-aksi-admin">
        <button type="button" class="btn btn--kecil tombol-tema" data-ganti-tema aria-label="Ganti tema terang / gelap" title="Ganti tema terang / gelap neon">
          <?= ikon('bulan', 'ikon ikon-gelap') ?><?= ikon('matahari', 'ikon ikon-terang') ?>
        </button>
        <?php if ($peran === 'Admin'): ?>
          <?php
            $__nama_admin = (string) ($_SESSION['nama'] ?? $_SESSION['username'] ?? 'Admin');
            $has_foto_admin = kolom_ada('user', 'foto');
            if (!$has_foto_admin) {
                akun_kolom_pastikan();
                $has_foto_admin = kolom_ada('user', 'foto');
            }
            $__akun_admin = q1(
                'SELECT nama, username' . ($has_foto_admin ? ', foto' : '')
                . ' FROM user WHERE username = ? LIMIT 1',
                [(string) ($_SESSION['username'] ?? '')]
            ) ?: [];
            $__nama_admin = (string) ($__akun_admin['nama'] ?? $__nama_admin);
            $__foto_admin = (string) ($__akun_admin['foto'] ?? '');
            if ($__foto_admin === '') $__foto_admin = (string) ($saya['foto'] ?? '');
          ?>
          <a class="btn btn--kecil topbar-lonceng" id="btn-lonceng" href="?module=notifikasi"
             aria-label="Notifikasi aktivitas" title="Notifikasi aktivitas"
             data-latest-id="<?= (int) $__admin_notif['latest'] ?>"
             data-unread="<?= (int) $__admin_notif['unread'] ?>">
            <?= ikon('lonceng') ?>
            <?php if ($__admin_notif['unread'] > 0): ?>
              <span class="badge-lonceng" id="badge-lonceng">
                <?= $__admin_notif['unread'] > 99 ? '99+' : $__admin_notif['unread'] ?>
              </span>
            <?php endif; ?>
          </a>
          <a class="topbar-avatar" href="?module=profil_saya" aria-label="Profil" title="Profil & Pengaturan">
            <img src="<?= url_foto_karyawan($__foto_admin) ?>" alt="" width="34" height="34"
                 onerror="this.src='<?= url('dist/img/default_foto.png') ?>'">
          </a>
        <?php else: ?>
          <span class="topbar-pengguna"><span class="rail-avatar"><?= e(mb_strtoupper(mb_substr((string) ($_SESSION['nama'] ?? 'A'), 0, 1))) ?></span><span class="topbar-pengguna-nama"><?= e($_SESSION['nama'] ?? $_SESSION['username'] ?? '') ?></span></span>
        <?php endif; ?>
      </div>
<?php endif; ?>
</header>

<?php if ($peran === 'Admin'): ?>
  <div class="admin-activity-toast" id="admin-activity-toast" role="status" aria-live="polite" hidden>
    <a href="?module=notifikasi" class="admin-activity-toast-link">
      <strong id="admin-activity-toast-title">Aktivitas baru</strong>
      <span id="admin-activity-toast-text"></span>
    </a>
    <button type="button" id="admin-activity-toast-close" aria-label="Tutup notifikasi">&times;</button>
  </div>
<?php endif; ?>

<main class="isi">
<?= kabar_ambil() ?>
