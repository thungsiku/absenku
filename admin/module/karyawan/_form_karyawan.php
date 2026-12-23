<?php
/**
 * admin/module/karyawan/_form_karyawan.php — isian bersama tambah dan ubah.
 * Dimuat oleh tambah_karyawan.php dan edit_karyawan.php.
 *
 * Diharapkan tersedia: $k (array data, boleh kosong), $baru (bool).
 */

$divisi_ada = qall('SELECT nama_divisi FROM divisi ORDER BY nama_divisi');
?>

<div class="panel">
  <div class="panel-kepala"><h3>Data pribadi</h3></div>
  <div class="panel-isi">
    <div class="isian">
      <label for="nama">Nama lengkap</label>
      <input type="text" id="nama" name="nama" required maxlength="250" value="<?= e($k['nama'] ?? '') ?>">
    </div>

    <div class="isian-baris">
      <div class="isian">
        <label for="tanggal">Tanggal lahir</label>
        <input type="date" id="tanggal" name="tanggal" value="<?= e($k['tanggal'] ?? '') ?>">
      </div>
      <div class="isian">
        <label for="kelamin">Jenis kelamin</label>
        <select id="kelamin" name="kelamin">
          <?php $kel_kini = ['Wanita' => 'Perempuan', 'Pria' => 'Laki-laki'][$k['kelamin'] ?? ''] ?? ($k['kelamin'] ?? ''); ?>
          <?php foreach (['Perempuan', 'Laki-laki'] as $x): ?>
            <option value="<?= $x ?>" <?= $kel_kini === $x ? 'selected' : '' ?>><?= $x ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="isian">
      <label for="ektp">Nomor e-KTP</label>
      <input type="text" id="ektp" name="ektp" inputmode="numeric" maxlength="16" value="<?= e(trim((string) ($k['ektp'] ?? ''), '0') === '' ? '' : $k['ektp']) ?>">
    </div>

    <div class="isian">
      <label for="telp">Nomor HP (WhatsApp)</label>
      <input type="tel" id="telp" name="telp" inputmode="tel" value="<?= e($k['telp'] ?? '') ?>">
    </div>

    <div class="isian">
      <label for="email">Email</label>
      <input type="email" id="email" name="email" maxlength="150" autocomplete="off"
             value="<?= e($k['email'] ?? '') ?>" placeholder="nama@gmail.com">
      <span class="petunjuk">Untuk lupa kata sandi dan masuk dengan Google.</span>
    </div>

    <div class="isian">
      <label for="alamat">Alamat</label>
      <textarea id="alamat" name="alamat" maxlength="250"><?= e($k['alamat'] ?? '') ?></textarea>
    </div>

    <div class="isian">
      <label for="foto">Foto</label>
      <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp">
      <span class="petunjuk">JPG, PNG, atau WebP. Maksimal <?= MAKS_FOTO_MB ?> MB.
        <?= $baru ? 'Boleh dikosongkan.' : 'Kosongkan bila tidak ingin mengganti.' ?></span>
    </div>
  </div>
</div>

<div class="panel">
  <div class="panel-kepala"><h3>Kepegawaian</h3></div>
  <div class="panel-isi">
    <div class="isian">
      <label for="divisi">Divisi</label>
      <select id="divisi" name="divisi" required>
        <option value="">Pilih divisi</option>
        <?php foreach ($divisi_ada as $d): ?>
          <option value="<?= e($d['nama_divisi']) ?>"
            <?= ($k['divisi'] ?? '') === $d['nama_divisi'] ? 'selected' : '' ?>>
            <?= e($d['nama_divisi']) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <span class="petunjuk">Divisi menentukan jam kerja, titik lokasi, dan tarif denda.</span>
    </div>

    <div class="isian-baris">
      <div class="isian">
        <label for="status">Status</label>
        <select id="status" name="status">
          <?php foreach (['Harian', 'Tetap', 'Kontrak', 'Percobaan'] as $x): ?>
            <option value="<?= $x ?>" <?= ($k['status'] ?? 'Harian') === $x ? 'selected' : '' ?>><?= $x ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="isian">
        <label for="tanggal_gabung">Tanggal bergabung</label>
        <input type="date" id="tanggal_gabung" name="tanggal_gabung"
               value="<?= e($k['tanggal_gabung'] ?? date('Y-m-d')) ?>">
      </div>
    </div>
  </div>
</div>

<div class="panel">
  <div class="panel-kepala"><h3>Rekening gaji</h3></div>
  <div class="panel-isi">
    <div class="isian-baris">
      <div class="isian">
        <label for="bank">Bank</label>
        <input type="text" id="bank" name="bank" value="<?= e($k['bank'] ?? '') ?>">
      </div>
      <div class="isian">
        <label for="rekening">Nomor rekening</label>
        <input type="text" id="rekening" name="rekening" inputmode="numeric" value="<?= e($k['rekening'] ?? '') ?>">
      </div>
    </div>
  </div>
</div>

<div class="panel">
  <div class="panel-kepala"><h3>Akun login</h3></div>
  <div class="panel-isi">
    <div class="isian">
      <label for="username">Nama pengguna</label>
      <input type="text" id="username" name="username" required autocapitalize="none"
             maxlength="20" value="<?= e($k['username'] ?? '') ?>"
             <?= $baru ? '' : 'readonly' ?>>
      <span class="petunjuk">
        <?= $baru
            ? 'Huruf kecil tanpa spasi. Dipakai karyawan untuk masuk.'
            : 'Nama pengguna tidak bisa diubah karena menjadi penghubung ke data absensi.' ?>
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
        Minimal 6 karakter. Disimpan dalam bentuk hash, jadi tidak bisa dilihat lagi setelah ini.
        <?= $baru ? '' : 'Kosongkan bila tidak ingin mengganti.' ?>
      </span>
    </div>
  </div>
</div>
