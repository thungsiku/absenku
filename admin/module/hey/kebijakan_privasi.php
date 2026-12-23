<?php
/**
 * Kebijakan Privasi — tersedia untuk Admin, Staff, dan Karyawan.
 */

wajib_masuk(['Admin', 'Staff', 'Karyawan']);

global $apsname, $licensed;
$peran = peran();
$judul = 'Kebijakan privasi';
$balik = $peran === 'Karyawan' ? '?module=pusat_bantuan' : '?module=pusat_bantuan';
require __DIR__ . '/../../../layout/kepala.php';
?>

<section class="info-hero info-hero--biru">
  <div class="info-hero-ikon"><?= ikon('perisai') ?></div>
  <h2>Kebijakan Privasi</h2>
  <p>Terakhir diperbarui: <?= e(tgl(date('Y-m-d'), 'sedang')) ?> · Berlaku untuk seluruh pengguna <?= e($apsname) ?></p>
</section>

<div class="panel">
  <div class="panel-isi doc-prose">
    <h3>1. Data yang Kami Kumpulkan</h3>
    <p>Untuk menjalankan pencatatan kehadiran, pengajuan, dan penggajian secara akurat, <?= e($apsname) ?> memproses data berikut:</p>
    <ul>
      <li><b>Identitas & akun:</b> nama lengkap, NIP, divisi, username, email, nomor kontak, serta hash kata sandi.</li>
      <li><b>Data kehadiran:</b> waktu absen masuk/pulang, foto selfie verifikasi kehadiran, serta koordinat lokasi (GPS) pada saat melakukan absensi.</li>
      <li><b>Data pengajuan & kinerja:</b> cuti, izin, sakit, lembur, off day, on day, target, beserta lampiran bukti.</li>
      <li><b>Data aktivitas & perangkat:</b> log aktivitas (waktu aksi, pelaku, peran, alamat IP, dan info peramban) untuk keperluan audit keamanan.</li>
    </ul>

    <h3>2. Tujuan Penggunaan Data</h3>
    <p>Data yang dikumpulkan hanya digunakan oleh manajemen <?= e($licensed ?: $apsname) ?> untuk:</p>
    <ul>
      <li>Memvalidasi kehadiran dan mencegah kecurangan absensi.</li>
      <li>Memproses persetujuan cuti, izin, sakit, lembur, target, dan pinjaman karyawan.</li>
      <li>Menghitung rekapitulasi absensi, insentif, dan slip gaji bulanan.</li>
      <li>Menjaga keamanan akun dan audit log aktivitas karyawan maupun pimpinan.</li>
    </ul>

    <h3>3. Penyimpanan & Keamanan Data</h3>
    <ul>
      <li>Kata sandi disimpan menggunakan enkripsi satu arah (<i>password hashing</i>), bukan teks polos.</li>
      <li>Akses ke setiap modul dibatasi sesuai peran resmi (<code>Admin</code>, <code>Staff</code>, dan <code>Karyawan</code>).</li>
      <li>Setiap formulir penting dilindungi oleh token keamanan CSRF dan pencatatan sesi aktif.</li>
    </ul>

    <h3>4. Berbagi Data & Hak Pengguna</h3>
    <p>Data Anda tidak diperjualbelikan atau dibagikan ke pihak ketiga di luar kebutuhan operasional perusahaan dan kewajiban hukum yang berlaku. Anda berhak melihat profil, riwayat absensi, serta meminta koreksi data melalui Admin atau pimpinan.</p>

    <h3>5. Perubahan Kebijakan</h3>
    <p>Kebijakan privasi ini dapat diperbarui sewaktu-waktu menyesuaikan perkembangan fitur aplikasi maupun ketentuan perusahaan. Versi terbaru selalu tersedia di halaman ini.</p>
  </div>
</div>

<div class="panel">
  <div class="panel-isi panel-isi--rapat">
    <div class="menu-list">
      <a class="menu-row" href="?module=syarat_ketentuan">
        <span class="menu-ico ico--ungu"><?= ikon('dokumen') ?></span>
        <span class="menu-teks"><b>Syarat & ketentuan</b><small>Baca aturan penggunaan layanan</small></span>
        <?= ikon('maju', 'ikon menu-chev') ?>
      </a>
      <a class="menu-row" href="?module=pusat_bantuan">
        <span class="menu-ico ico--hijau"><?= ikon('bantuan') ?></span>
        <span class="menu-teks"><b>Kembali ke Bantuan & FAQ</b><small>Pertanyaan umum & kontak admin</small></span>
        <?= ikon('maju', 'ikon menu-chev') ?>
      </a>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
