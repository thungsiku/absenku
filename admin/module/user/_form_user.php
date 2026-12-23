<?php
/**
 * admin/module/user/_form_user.php — isian bersama tambah dan ubah akun.
 * Diharapkan tersedia: $u (array, boleh kosong), $baru (bool).
 */
?>
<div class="panel">
  <div class="panel-isi">
    <div class="isian">
      <label for="nama">Nama</label>
      <input type="text" id="nama" name="nama" required maxlength="30" value="<?= e($u['nama'] ?? '') ?>">
    </div>

    <div class="isian">
      <label for="username">Nama pengguna</label>
      <input type="text" id="username" name="username" required autocapitalize="none"
             maxlength="20" value="<?= e($u['username'] ?? '') ?>" <?= $baru ? '' : 'readonly' ?>>
      <?php if (!$baru): ?>
        <span class="petunjuk">Nama pengguna tidak bisa diubah.</span>
      <?php endif; ?>
    </div>

    <div class="isian">
      <label for="email">Email</label>
      <input type="email" id="email" name="email" maxlength="150" autocomplete="off"
             value="<?= e($u['email'] ?? '') ?>" placeholder="nama@gmail.com">
      <span class="petunjuk">Untuk <b>lupa kata sandi</b> lewat email dan <b>masuk dengan Google</b>.</span>
    </div>

    <div class="isian">
      <label for="level">Level akses</label>
      <select id="level" name="level" required>
        <?php foreach (['Admin' => 'Admin — akses penuh termasuk penggajian',
                        'Staff' => 'Staff — melihat dan memverifikasi, tanpa penggajian'] as $x => $ket): ?>
          <option value="<?= $x ?>" <?= ($u['level'] ?? '') === $x ? 'selected' : '' ?>><?= e($ket) ?></option>
        <?php endforeach; ?>
      </select>
      <span class="petunjuk">
        Level Karyawan dibuat otomatis lewat menu Karyawan, tidak dari sini.
      </span>
    </div>

    <div class="isian">
      <label for="password">Kata sandi<?= $baru ? '' : ' baru' ?></label>
      <div class="sandi-bungkus">
        <input type="password" id="password" name="password" <?= $baru ? 'required' : '' ?>
               autocomplete="new-password" minlength="6">
        <button type="button" class="sandi-lihat" aria-label="Tampilkan kata sandi">
          <?= ikon('mata') ?><?= ikon('mata-tutup', 'ikon sembunyi') ?>
        </button>
      </div>
      <span class="petunjuk">
        Minimal 6 karakter. Disimpan sebagai hash dan tidak bisa dilihat lagi.
        <?= $baru ? '' : 'Kosongkan bila tidak ingin mengganti.' ?>
      </span>
    </div>
  </div>
</div>
