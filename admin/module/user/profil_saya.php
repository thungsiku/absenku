<?php
/**
 * Hub profil akun Admin, mengikuti layar profil Karyawan.
 */

wajib_masuk(['Admin']);
akun_kolom_pastikan();

$username = (string) ($_SESSION['username'] ?? '');
$pilih_foto = kolom_ada('user', 'foto') ? ', foto' : '';
$akun = q1(
    'SELECT username, nama, email, level' . $pilih_foto . ' FROM user WHERE username = ? LIMIT 1',
    [$username]
);
if (!$akun) gagal(404, 'Data akun Admin tidak ditemukan.');

$foto = (string) ($akun['foto'] ?? '');
if ($foto === '') {
    $pegawai = q1('SELECT foto FROM karyawan WHERE username = ? LIMIT 1', [$username]);
    $foto = (string) ($pegawai['foto'] ?? '');
}

$menu_grup = [
  'Akun & pekerjaan' => [
    ['?module=edit_profil_saya', 'orang', 'ico--biru', 'Profil saya', 'Ubah nama, email, dan foto profil'],
    ['?module=hey#lainnya', 'dompet', 'ico--hijau', 'Rekening Pimpinan', 'Atur informasi rekening pimpinan'],
  ],
  'Tampilan & preferensi' => [
    ['?module=hey', 'matahari', 'ico--oranye', 'Pengaturan aplikasi', 'Tema, tampilan, dan preferensi aplikasi'],
  ],
  'Keamanan akun' => [
    ['?module=pengaturan', 'gembok', 'ico--merah', 'Ganti kata sandi', 'Perbarui kata sandi dan info sesi'],
    ['?module=user', 'orang', 'ico--ungu', 'Akun pengguna', 'Kelola akun Admin dan Staff'],
  ],
  'Bantuan & informasi legal' => [
    ['?module=pusat_bantuan', 'bantuan', 'ico--hijau', 'Bantuan & FAQ', 'Panduan dan tanya jawab umum'],
    ['?module=kebijakan_privasi', 'perisai', 'ico--biru', 'Kebijakan privasi', 'Perlindungan data, foto, dan GPS'],
    ['?module=syarat_ketentuan', 'dokumen', 'ico--ungu', 'Syarat & ketentuan', 'Aturan penggunaan aplikasi'],
    ['?module=tentang', 'info', 'ico--pink', 'Tentang aplikasi', 'Versi ' . ($versi ?? '2.0') . ' dan info sistem'],
  ],
];

$judul = 'Profil';
$balik = '?module=home';
require __DIR__ . '/../../../layout/kepala.php';
?>

<section class="profil-banner" id="profil-banner" data-tone="dark">
  <div class="profil-banner-bg" id="profil-banner-bg" aria-hidden="true"></div>
  <div class="profil-banner-isi">
    <img class="profil-avatar" src="<?= url_foto_karyawan($foto) ?>"
         alt="" width="76" height="76"
         onerror="this.src='<?= url('dist/img/default_foto.png') ?>'">
    <div class="profil-nama tebal"><?= e($akun['nama']) ?></div>
    <div class="profil-meta mini"><?= e($akun['level']) ?> · <?= e($akun['email'] ?: 'Email belum diisi') ?></div>
    <div class="profil-meta mini">@<?= e($akun['username']) ?></div>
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
