<?php
/**
 * lupa.php — minta tautan atur ulang kata sandi lewat email.
 *
 * Jawaban selalu sama, ada atau tidak akunnya, supaya halaman ini tidak bisa
 * dipakai menebak nama pengguna/email yang terdaftar.
 */

declare(strict_types=1);

require_once __DIR__ . '/core/bootstrap.php';
require_once __DIR__ . '/layout/layar_masuk.php';

akun_kolom_pastikan();
$app = q1('SELECT * FROM heysoyam WHERE id = 1') ?: $app;

$terkirim = false;
$galat = '';

if (!email_aktif()) {
    $galat = 'Fitur lupa kata sandi lewat email belum diaktifkan. Hubungi pimpinan untuk mengatur ulang kata sandi.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_wajib();
    $_SESSION['lupa_n'] = (int) ($_SESSION['lupa_n'] ?? 0) + 1;
    if ($_SESSION['lupa_n'] > 5) {
        $galat = 'Terlalu banyak permintaan. Coba lagi nanti.';
    } else {
        $isian = strtolower(trim(kirim('akun')));
        $u = null;
        if (str_contains($isian, '@')) {
            $u = akun_dari_email($isian);
        } elseif ($isian !== '') {
            $u = q1("SELECT * FROM user WHERE username = ? AND blokir = 'N' LIMIT 1", [$isian]);
        }
        if ($u && email_akun($u) !== '') {
            reset_kirim($u);
        } else {
            error_log('lupa: akun/email tidak ditemukan untuk "' . $isian . '"');
        }
        $terkirim = true;
    }
}

layar_masuk_awal('Lupa kata sandi');
?>
    <h2>Lupa kata sandi?</h2>
    <?php if ($terkirim): ?>
      <div class="pesan pesan--sukses"><?= ikon('centang') ?><span>Bila akun tersebut terdaftar dan punya email, tautan untuk membuat kata sandi baru sudah dikirim. Periksa kotak masuk (dan folder Spam). Tautan berlaku <?= RESET_MENIT ?> menit.</span></div>
      <a class="btn btn--utama btn--lebar masuk-tombol" href="<?= url('index.php') ?>"><?= ikon('kembali') ?> Kembali ke halaman masuk</a>
    <?php else: ?>
      <p class="sub">Masukkan nama pengguna atau email Anda. Kami kirimkan tautan untuk membuat kata sandi baru ke email yang terdaftar.</p>
      <?php if ($galat): ?>
        <div class="pesan pesan--gagal"><?= ikon('info') ?><span><?= e($galat) ?></span></div>
      <?php endif; ?>
      <?php if (email_aktif()): ?>
      <form method="post" class="masuk-form">
        <?= csrf_field() ?>
        <label class="masuk-isian">
          <span class="masuk-label">Nama pengguna atau email</span>
          <span class="masuk-kolom">
            <?= ikon('orang', 'ikon masuk-ikon') ?>
            <input type="text" name="akun" required autocapitalize="none" autocorrect="off" spellcheck="false"
                   autocomplete="username" placeholder="mis. stefani">
          </span>
        </label>
        <button type="submit" class="btn btn--utama btn--lebar masuk-tombol">Kirim tautan</button>
      </form>
      <?php endif; ?>
      <p style="text-align:center;margin-top:18px"><a href="<?= url('index.php') ?>" class="masuk-tautan">← Kembali ke halaman masuk</a></p>
    <?php endif; ?>
<?php layar_masuk_akhir();
