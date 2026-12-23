<?php
/**
 * Pusat Bantuan & FAQ — tersedia untuk Admin, Staff, dan Karyawan.
 */

wajib_masuk(['Admin', 'Staff', 'Karyawan']);

global $app, $apsname, $versi, $telp_pemilik;

$peran = peran();
$judul = 'Bantuan & FAQ';
$balik = $peran === 'Karyawan' ? '?module=profil_karyawan' : '?module=home';
require __DIR__ . '/../../../layout/kepala.php';

$faq_groups = [
    'Absensi & Lokasi' => [
        [
            'q' => 'Bagaimana cara melakukan absen masuk dan pulang?',
            'a' => 'Dari halaman Beranda, tekan tombol Absen Masuk atau Absen Pulang. Ambil foto selfie wajah dengan jelas dan pastikan GPS aktif hingga lokasi terbaca.',
        ],
        [
            'q' => 'Mengapa GPS gagal membaca lokasi saya?',
            'a' => 'Pastikan izin lokasi browser/aplikasi diaktifkan di pengaturan ponsel, aktifkan mode akurasi tinggi, dan coba beberapa saat di area terbuka.',
        ],
        [
            'q' => 'Bagaimana jika lupa absen pulang atau salah jadwal?',
            'a' => 'Segera laporkan ke Admin atau pimpinan dengan menyertakan tanggal dan bukti kerja agar log absensi dapat ditinjau dan diperbaiki.',
        ],
    ],
    'Pengajuan & Kinerja' => [
        [
            'q' => 'Bagaimana cara mengajukan cuti, izin, atau sakit?',
            'a' => 'Buka tab Ajuan → Cuti, izin, sakit. Isi tanggal, jenis pengajuan, alasan, dan unggah bukti bila diperlukan. Status persetujuan akan tampil di Notifikasi.',
        ],
        [
            'q' => 'Apa perbedaan Off day dan On day?',
            'a' => 'Off day adalah jadwal libur mingguan karyawan. On day adalah pengajuan untuk tetap masuk bekerja pada hari libur/off day dan memerlukan persetujuan pimpinan.',
        ],
        [
            'q' => 'Mengapa target saya belum masuk hitungan?',
            'a' => 'Target baru dihitung setelah bukti diunggah lengkap dan disetujui pimpinan. Pastikan status pengajuan sudah berubah menjadi Disetujui.',
        ],
    ],
    'Akun, Gaji & Keamanan' => [
        [
            'q' => 'Bagaimana cara melihat dan mencetak slip gaji?',
            'a' => 'Buka menu Gaji atau geser kartu slip gaji 6 bulan terakhir di Beranda, lalu pilih periode yang sudah terbit untuk melihat detail dan mencetak slip.',
        ],
        [
            'q' => 'Bagaimana cara mengganti kata sandi?',
            'a' => 'Karyawan dapat membuka Profil → Pengaturan → Keamanan. Admin dan Staff dapat menghubungi pengelola akun untuk mereset kata sandi.',
        ],
        [
            'q' => 'Apa saja peran (role) login yang ada di sistem?',
            'a' => 'Sistem ini memiliki 3 tingkat akses resmi: Admin (akses penuh termasuk penggajian & pengaturan), Staff (verifikasi absensi, target, cuti, dan laporan), serta Karyawan (absensi pribadi, pengajuan, slip gaji, dan profil).',
        ],
    ],
];

$wa_bersih = preg_replace('/\D/', '', (string) ($telp_pemilik ?? ($app['telp_pemilik'] ?? '')));
if ($wa_bersih !== '' && str_starts_with($wa_bersih, '0')) {
    $wa_bersih = '62' . substr($wa_bersih, 1);
}
?>

<section class="info-hero">
  <div class="info-hero-ikon"><?= ikon('bantuan') ?></div>
  <h2>Ada yang bisa kami bantu?</h2>
  <p>Temukan panduan cepat seputar absensi, pengajuan, penggajian, dan keamanan akun.</p>
  <div class="info-search">
    <?= ikon('cari') ?>
    <input type="text" id="cari-faq" placeholder="Cari pertanyaan (mis. GPS, cuti, gaji)…" aria-label="Cari FAQ">
  </div>
</section>

<div id="wadah-faq">
  <?php foreach ($faq_groups as $grup => $items): ?>
    <div class="panel faq-group">
      <div class="panel-kepala"><h3><?= e($grup) ?></h3></div>
      <div class="panel-isi panel-isi--rapat">
        <?php foreach ($items as $item): ?>
          <details class="faq-item">
            <summary>
              <span><?= e($item['q']) ?></span>
              <?= ikon('maju', 'ikon faq-chev') ?>
            </summary>
            <div class="faq-jawaban"><?= e($item['a']) ?></div>
          </details>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<div class="panel sembunyi" id="faq-kosong">
  <div class="kosong">
    <h3>Tidak ada hasil yang cocok</h3>
    <p>Coba gunakan kata kunci lain seperti <b>absen</b>, <b>GPS</b>, <b>cuti</b>, <b>target</b>, atau <b>gaji</b>.</p>
  </div>
</div>

<div class="panel">
  <div class="panel-kepala"><h3>Dokumen & informasi lainnya</h3></div>
  <div class="panel-isi panel-isi--rapat">
    <div class="menu-list">
      <a class="menu-row" href="?module=kebijakan_privasi">
        <span class="menu-ico ico--biru"><?= ikon('perisai') ?></span>
        <span class="menu-teks"><b>Kebijakan privasi</b><small>Cara kami melindungi data, foto & GPS Anda</small></span>
        <?= ikon('maju', 'ikon menu-chev') ?>
      </a>
      <a class="menu-row" href="?module=syarat_ketentuan">
        <span class="menu-ico ico--ungu"><?= ikon('dokumen') ?></span>
        <span class="menu-teks"><b>Syarat & ketentuan</b><small>Aturan penggunaan aplikasi <?= e($apsname) ?></small></span>
        <?= ikon('maju', 'ikon menu-chev') ?>
      </a>
      <a class="menu-row" href="?module=tentang">
        <span class="menu-ico ico--hijau"><?= ikon('info') ?></span>
        <span class="menu-teks"><b>Tentang aplikasi</b><small>Versi <?= e($versi) ?> & detail lisensi</small></span>
        <?= ikon('maju', 'ikon menu-chev') ?>
      </a>
      <?php if ($wa_bersih !== ''): ?>
        <a class="menu-row" href="https://wa.me/<?= e($wa_bersih) ?>?text=Halo%20Admin%2C%20saya%20butuh%20bantuan%20aplikasi%20<?= rawurlencode((string) $apsname) ?>." target="_blank" rel="noopener">
          <span class="menu-ico ico--oranye"><?= ikon('lonceng') ?></span>
          <span class="menu-teks"><b>Hubungi Admin via WhatsApp</b><small>Bantuan teknis & kendala akun</small></span>
          <?= ikon('maju', 'ikon menu-chev') ?>
        </a>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
(function () {
  var inp = document.getElementById('cari-faq');
  var groups = Array.prototype.slice.call(document.querySelectorAll('.faq-group'));
  var kosong = document.getElementById('faq-kosong');
  if (!inp) return;
  inp.addEventListener('input', function () {
    var q = inp.value.trim().toLowerCase();
    var adaTotal = 0;
    groups.forEach(function (g) {
      var items = Array.prototype.slice.call(g.querySelectorAll('.faq-item'));
      var adaGrup = 0;
      items.forEach(function (it) {
        var cocok = q === '' || it.textContent.toLowerCase().indexOf(q) !== -1;
        it.style.display = cocok ? '' : 'none';
        if (cocok) {
          adaGrup++;
          adaTotal++;
          if (q !== '') it.open = true;
        }
      });
      g.style.display = adaGrup ? '' : 'none';
    });
    if (kosong) kosong.classList.toggle('sembunyi', adaTotal > 0);
  });
})();
</script>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
