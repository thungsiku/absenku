<?php
/**
 * reset.php — buat kata sandi baru dari tautan email (lupa.php).
 * Token disimpan sebagai hash, berlaku 60 menit, hanya bisa dipakai sekali.
 */

declare(strict_types=1);

require_once __DIR__ . '/core/bootstrap.php';
require_once __DIR__ . '/layout/layar_masuk.php';

header('Referrer-Policy: no-referrer');   // token di alamat tidak bocor ke situs lain

$token = (string) ($_POST['t'] ?? $_GET['t'] ?? '');
$r = reset_cek($token);
$u = $r ? q1('SELECT * FROM user WHERE id = ? LIMIT 1', [(int) $r['user_id']]) : null;
$galat = '';
$selesai = false;

if ($r && $u && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_wajib();
    $baru  = (string) ($_POST['sandi_baru'] ?? '');
    $ulang = (string) ($_POST['sandi_ulang'] ?? '');
    if (strlen($baru) < 6)       $galat = 'Kata sandi minimal 6 karakter.';
    elseif ($baru !== $ulang)    $galat = 'Ketikan ulang tidak sama.';
    else {
        $sql = kolom_ada('user', 'sandi_diubah')
             ? 'UPDATE user SET password = ?, sandi_diubah = NOW() WHERE id = ?'
             : 'UPDATE user SET password = ? WHERE id = ?';
        qubah($sql, [password_hash($baru, PASSWORD_DEFAULT), (int) $u['id']]);
        // Tautan ini dan tautan lain yang belum dipakai untuk akun ini dimatikan.
        qubah('UPDATE reset_sandi SET dipakai = ? WHERE user_id = ? AND dipakai IS NULL',
              [date('Y-m-d H:i:s'), (int) $u['id']]);
        catat_jejak('sandi_reset', (string) $u['username'], 'lewat tautan email');
        $selesai = true;
    }
}

layar_masuk_awal('Kata sandi baru');
?>
    <h2>Buat kata sandi baru</h2>
    <?php if ($selesai): ?>
      <div class="pesan pesan--sukses"><?= ikon('centang') ?><span>Kata sandi berhasil diganti. Silakan masuk dengan kata sandi baru.</span></div>
      <a class="btn btn--utama btn--lebar masuk-tombol" href="<?= url('index.php') ?>"><?= ikon('masuk-kerja') ?> Masuk</a>
    <?php elseif (!$r || !$u): ?>
      <div class="pesan pesan--gagal"><?= ikon('info') ?><span>Tautan ini tidak berlaku — salah, sudah dipakai, atau lewat <?= RESET_MENIT ?> menit.</span></div>
      <a class="btn btn--utama btn--lebar masuk-tombol" href="<?= url('lupa.php') ?>">Minta tautan baru</a>
    <?php else: ?>
      <p class="sub">Untuk akun <b><?= e($u['username']) ?></b>. Minimal 6 karakter.</p>
      <?php if ($galat): ?>
        <div class="pesan pesan--gagal"><?= ikon('info') ?><span><?= e($galat) ?></span></div>
      <?php endif; ?>
      <form method="post" class="masuk-form">
        <?= csrf_field() ?>
        <input type="hidden" name="t" value="<?= e($token) ?>">
        <label class="masuk-isian">
          <span class="masuk-label">Kata sandi baru</span>
          <span class="masuk-kolom sandi-bungkus">
            <?= ikon('gembok', 'ikon masuk-ikon') ?>
            <input type="password" name="sandi_baru" required minlength="6" autocomplete="new-password">
            <button type="button" class="sandi-lihat" aria-label="Tampilkan kata sandi" aria-pressed="false"><?= ikon('mata') ?><?= ikon('mata-tutup', 'ikon sembunyi') ?></button>
          </span>
        </label>
        <label class="masuk-isian">
          <span class="masuk-label">Ulangi kata sandi baru</span>
          <span class="masuk-kolom sandi-bungkus">
            <?= ikon('gembok', 'ikon masuk-ikon') ?>
            <input type="password" name="sandi_ulang" required minlength="6" autocomplete="new-password">
            <button type="button" class="sandi-lihat" aria-label="Tampilkan kata sandi" aria-pressed="false"><?= ikon('mata') ?><?= ikon('mata-tutup', 'ikon sembunyi') ?></button>
          </span>
        </label>
        <button type="submit" class="btn btn--utama btn--lebar masuk-tombol">Simpan kata sandi</button>
      </form>
    <?php endif; ?>
<?php layar_masuk_akhir();
