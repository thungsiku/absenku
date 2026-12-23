<?php
/**
 * karyawan/module/karyawan/edit_profil_karyawan.php — ubah profil sendiri.
 *
 * Temuan yang ditutup:
 *   K-2  unggahan foto dulu dipindahkan ke ../dist/img/ TANPA pengecekan
 *        ekstensi, tipe, maupun ukuran. Karyawan biasa bisa mengunggah
 *        berkas .php dan menjalankannya lewat browser. Kini lewat
 *        simpan_unggahan(), yang memeriksa isi berkas dan menamai ulang.
 *   S-3  $id dulu diambil dari ?id= sehingga siapa pun bisa mengubah data
 *        karyawan lain, termasuk nomor rekening. Kini selalu diri sendiri.
 *   R-4  include "../config/koneksi.php" ke folder yang tidak pernah ada
 *   +    penghapusan foto lama dibatasi ke berkas milik akun ini saja
 */

wajib_masuk(['Karyawan']);

$nip  = nip();
$saya = q1('SELECT * FROM karyawan WHERE nip = ? LIMIT 1', [$nip]);

if (!$saya) {
    gagal(404, 'Data karyawan Anda tidak ditemukan.');
}

$dir_foto = dirname(__DIR__, 3) . '/dist/img';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_wajib();

    $nama     = kirim('nama');
    $ektp     = preg_replace('/[^0-9]/', '', kirim('ektp'));
    if (trim($ektp, '0') === '') $ektp = '';
    $lahir    = kirim('tanggal');
    $kelamin  = in_array(kirim('kelamin'), ['Laki-laki', 'Perempuan', 'Pria', 'Wanita'], true)
                ? kirim('kelamin') : $saya['kelamin'];
    $alamat   = kirim('alamat');
    $telp     = preg_replace('/[^0-9+]/', '', kirim('telp'));
    $email    = strtolower(trim(kirim('email')));
    $rekening = $saya['rekening']; // ubah di menu Rekening
    $bank     = $saya['bank'];

    $galat = '';
    if ($nama === '')                       $galat = 'Nama tidak boleh kosong.';
    elseif ($email === '')                  $galat = 'Email wajib diisi.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $galat = 'Format email tidak sah.';
    elseif (q1('SELECT id FROM karyawan WHERE LOWER(email) = ? AND nip <> ? LIMIT 1', [$email, $nip]))
                                            $galat = 'Email ini sudah dipakai akun lain.';
    elseif ($ektp && strlen($ektp) !== 16)  $galat = 'Nomor e-KTP harus 16 angka.';
    elseif ($lahir && !strtotime($lahir))   $galat = 'Tanggal lahir tidak sah.';

    // --- Foto -----------------------------------------------------------
    $foto_baru = null;
    if (!$galat && ($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        [$ok, $hasil] = simpan_unggahan($_FILES['foto'], $dir_foto, 'ky' . $nip);
        if (!$ok) {
            $galat = $hasil;
        } else {
            $foto_baru = $hasil;
        }
    }

    if ($galat) {
        kabar($galat, 'gagal');
    } else {
        if (kolom_ada('karyawan', 'email')) {
            qubah(
                'UPDATE karyawan SET
                    nama = ?, ektp = ?, tanggal = ?, kelamin = ?, alamat = ?,
                    telp = ?, email = ?, rekening = ?, bank = ?
                  WHERE nip = ?',
                [$nama, $ektp, $lahir ?: $saya['tanggal'], $kelamin, $alamat, $telp, $email, $rekening, $bank, $nip]
            );
        } else {
            qubah(
                'UPDATE karyawan SET
                    nama = ?, ektp = ?, tanggal = ?, kelamin = ?, alamat = ?,
                    telp = ?, rekening = ?, bank = ?
                  WHERE nip = ?',
                [$nama, $ektp, $lahir ?: $saya['tanggal'], $kelamin, $alamat, $telp, $rekening, $bank, $nip]
            );
        }

        if ($foto_baru) {
            $lama = (string) $saya['foto'];
            qubah('UPDATE karyawan SET foto = ? WHERE nip = ?', [$foto_baru, $nip]);

            // Hanya hapus berkas yang memang tercatat sebagai foto akun ini,
            // dan pastikan path-nya tidak keluar dari folder gambar.
            if ($lama !== '' && $lama !== $foto_baru && !str_contains($lama, '/')) {
                $path = realpath($dir_foto . '/' . $lama);
                if ($path && str_starts_with($path, realpath($dir_foto) . DIRECTORY_SEPARATOR)) {
                    @unlink($path);
                }
            }
        }

        // Sesi menyimpan salinan data karyawan; segarkan agar tidak basi.
        $_SESSION['user_data'] = q1('SELECT * FROM karyawan WHERE nip = ? LIMIT 1', [$nip]);
        $_SESSION['nama']      = $nama;

        catat_jejak('profil_ubah', $nip, 'nama=' . $nama . ' email=' . ($email ?? ''));
        kabar('Profil diperbarui.', 'sukses');
        pergi('?module=lihat_profil');
    }

    $saya = array_merge($saya, [
        'nama' => $nama, 'ektp' => $ektp, 'tanggal' => $lahir, 'kelamin' => $kelamin,
        'alamat' => $alamat, 'telp' => $telp, 'email' => $email, 'rekening' => $rekening, 'bank' => $bank,
    ]);
}

$judul = 'Ubah profil';
$balik = '?module=lihat_profil';

require __DIR__ . '/../../../layout/kepala.php';
?>

<form method="post" enctype="multipart/form-data">
  <?= csrf_field() ?>

  <div class="panel">
    <div class="panel-isi">
      <div class="baris" style="gap:var(--s4);margin-bottom:var(--s4)">
        <img src="<?= url('dist/img/' . rawurlencode($saya['foto'] ?: 'user2-160x160.jpg')) ?>"
             alt="" width="64" height="64"
             style="border-radius:50%;object-fit:cover;border:1px solid var(--line)">
        <div style="flex:1;min-width:0">
          <label for="foto" class="tebal kecil" style="display:block;margin-bottom:4px">Ganti foto</label>
          <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp">
          <span class="petunjuk">JPG, PNG, atau WebP. Maksimal <?= MAKS_FOTO_MB ?> MB.</span>
        </div>
      </div>

      <div class="isian">
        <label for="nama">Nama lengkap</label>
        <input type="text" id="nama" name="nama" required maxlength="250" value="<?= e($saya['nama']) ?>">
      </div>

      <div class="isian">
        <label for="ektp">Nomor e-KTP</label>
        <input type="text" id="ektp" name="ektp" inputmode="numeric" maxlength="16"
               value="<?= e($saya['ektp']) ?>">
        <span class="petunjuk">16 angka, tanpa spasi.</span>
      </div>

      <div class="isian-baris">
        <div class="isian">
          <label for="tanggal">Tanggal lahir</label>
          <input type="date" id="tanggal" name="tanggal" value="<?= e($saya['tanggal']) ?>">
        </div>
        <div class="isian">
          <label for="kelamin">Jenis kelamin</label>
          <select id="kelamin" name="kelamin">
            <?php foreach (['Perempuan', 'Laki-laki'] as $k): ?>
              <option value="<?= $k ?>" <?= $saya['kelamin'] === $k ? 'selected' : '' ?>><?= $k ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="isian">
        <label for="telp">Nomor HP</label>
        <input type="tel" id="telp" name="telp" inputmode="tel" value="<?= e($saya['telp']) ?>">
      </div>

      <div class="isian">
        <label for="email">Email <span class="mini" style="color:var(--bahaya)">(wajib)</span></label>
        <input type="email" id="email" name="email" required maxlength="150"
               value="<?= e($saya['email'] ?? '') ?>"
               placeholder="nama@email.com">
      </div>

      <div class="isian">
        <label for="alamat">Alamat</label>
        <textarea id="alamat" name="alamat" maxlength="250"><?= e($saya['alamat']) ?></textarea>
      </div>
    </div>
  </div>

  <div class="panel">
    <div class="panel-kepala"><h3>Rekening gaji</h3></div>
    <div class="panel-isi">
      <div class="isian">
        <label for="bank">Bank</label>
        <input type="text" id="bank" name="bank" value="<?= e($saya['bank']) ?>">
      </div>
      <div class="isian">
        <label for="rekening">Nomor rekening</label>
        <input type="text" id="rekening" name="rekening" inputmode="numeric"
               value="<?= e($saya['rekening']) ?>">
        <span class="petunjuk">Pastikan atas nama Anda sendiri. Gaji dikirim ke nomor ini.</span>
      </div>
    </div>
  </div>

  <button type="submit" class="btn btn--utama btn--lebar">Simpan perubahan</button>
</form>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
