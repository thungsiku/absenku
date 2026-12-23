<?php
/**
 * Hub profil karyawan — banner wallpaper + menu dikelompokkan sesuai kategori.
 *
 * Tema & wallpaper dipisahkan dari Ganti kata sandi (Keamanan akun).
 * Aktivitas saya tidak diduplikasi di sini karena sudah ada di tab kanan bawah.
 */

wajib_masuk(['Karyawan']);

$nip  = nip();
$saya = q1('SELECT * FROM karyawan WHERE nip = ? LIMIT 1', [$nip]);
if (!$saya) gagal(404, 'Data karyawan Anda tidak ditemukan.');

$user = q1('SELECT username, status FROM user WHERE username = ? LIMIT 1',
           [$saya['username'] ?? '']);

$foto = $saya['foto'] ?: 'default_foto.png';
$wp_file = __DIR__ . '/../../../dist/img/wallpaper/wp_' . preg_replace('/\D/', '', $nip) . '.jpg';
$wp_url  = is_file($wp_file)
    ? url('dist/img/wallpaper/wp_' . preg_replace('/\D/', '', $nip) . '.jpg') . '?t=' . filemtime($wp_file)
    : '';

$judul = 'Profil';
$balik = '?module=home';
require __DIR__ . '/../../../layout/kepala.php';

$menu_grup = [
  'Akun & pekerjaan' => [
    ['?module=lihat_profil',   'orang',   'ico--biru',   'Profil saya',            'Lihat & perbarui biodata pribadi'],
    ['?module=rekening_saya',  'dompet',  'ico--hijau',  'Rekening gaji',          'Nomor rekening penerima gaji'],
    ['?module=aturan_divisi',  'jam',     'ico--ungu',   'Divisi & jam kerja',     'Aturan jadwal dan keterlambatan'],
  ],
  'Tampilan & preferensi' => [
    ['?module=pengaturan_app', 'matahari','ico--oranye', 'Tema & wallpaper',       'Mode terang/gelap & foto latar'],
  ],
  'Keamanan akun' => [
    ['?module=pengaturan',     'gembok',  'ico--merah',  'Ganti kata sandi',       'Perbarui kata sandi & info sesi'],
  ],
  'Bantuan & informasi legal' => [
    ['?module=pusat_bantuan',     'bantuan', 'ico--hijau', 'Bantuan & FAQ',      'Panduan & tanya jawab umum'],
    ['?module=kebijakan_privasi', 'perisai', 'ico--biru',  'Kebijakan privasi',  'Perlindungan data, foto & GPS'],
    ['?module=syarat_ketentuan',  'dokumen', 'ico--ungu',  'Syarat & ketentuan', 'Aturan penggunaan aplikasi'],
    ['?module=tentang',           'info',    'ico--pink',  'Tentang aplikasi',   'Versi ' . ($versi ?? '2.0') . ' & info sistem'],
  ],
];
?>

<section class="profil-banner" id="profil-banner" data-tone="dark">
  <div class="profil-banner-bg" id="profil-banner-bg" aria-hidden="true"
       <?php if ($wp_url): ?>style="background-image:url('<?= e($wp_url) ?>')"<?php endif; ?>></div>
  <div class="profil-banner-isi">
    <img class="profil-avatar" src="<?= url_foto_karyawan($foto) ?>"
         alt="" width="76" height="76"
         onerror="this.src='<?= url('dist/img/default_foto.png') ?>'">
    <div class="profil-nama tebal"><?= e($saya['nama']) ?></div>
    <div class="profil-meta mini"><?= e($saya['nip']) ?> · <?= e($saya['divisi']) ?></div>
    <div class="profil-meta mini">@<?= e($user['username'] ?? $saya['username'] ?? '–') ?></div>
  </div>
</section>

<?php foreach ($menu_grup as $nama_grup => $items): ?>
<div class="panel">
  <div class="panel-kepala"><h3><?= e($nama_grup) ?></h3></div>
  <div class="panel-isi panel-isi--rapat">
    <div class="menu-list">
      <?php foreach ($items as [$href, $ik, $warna, $teks, $ket]): ?>
        <a class="menu-row" href="<?= e($href) ?>">
          <span class="menu-ico <?= e($warna) ?>"><?= ikon($ik) ?></span>
          <span class="menu-teks"><b><?= e($teks) ?></b><small><?= e($ket) ?></small></span>
          <?= ikon('maju', 'ikon menu-chev') ?>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</div>
<?php endforeach; ?>

<a class="btn btn--bahaya profil-keluar" href="<?= url('logout.php') ?>">
  <?= ikon('keluar') ?> Keluar
</a>

<script>
(function () {
  var banner = document.getElementById('profil-banner');
  var bg = document.getElementById('profil-banner-bg');
  if (!banner) return;
  var tone = 'dark', css = '', url = '';
  try {
    tone = localStorage.getItem('absenku-jam-tone') || 'dark';
    css = localStorage.getItem('absenku-jam-css') || '';
    url = localStorage.getItem('absenku-jam-wallpaper') || '';
  } catch (e) {}
  banner.setAttribute('data-tone', tone === 'light' ? 'light' : 'dark');
  if (bg) {
    if (url) bg.style.backgroundImage = 'url("' + url.replace(/"/g, '') + '")';
    else if (css) bg.style.backgroundImage = css;
  }
})();
</script>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
