<?php
/**
 * admin/module/karyawan/action_karyawan.php — simpan karyawan dan akunnya.
 *
 * Temuan yang ditutup:
 *   D-6  NIP dulu dibuat dari "SELECT nip ORDER BY id DESC" lalu ditambah 1.
 *        Diurutkan berdasarkan id, bukan nip, dan tanpa kunci unik — dua admin
 *        yang menyimpan bersamaan bisa menghasilkan NIP kembar. Kini memakai
 *        MAX(nip) dan dilindungi UNIQUE dari migrasi.
 *   K-5  kata sandi di-hash, tidak lagi disimpan sebagai teks polos
 *   K-2  foto lewat simpan_unggahan() yang memeriksa isi berkasnya
 *   +    penyimpanan karyawan dan akun dibungkus transaksi, sehingga tidak
 *        ada lagi data karyawan yang tertinggal tanpa akun bila salah satu gagal
 */

wajib_masuk(['Admin']);
csrf_wajib();

$aksi     = kirim('aksi');
$id       = angka('id');
$dir_foto = dirname(__DIR__, 3) . '/dist/img';

$nama     = kirim('nama');
$username = strtolower(preg_replace('/[^a-z0-9_.]/i', '', kirim('username')));
$sandi    = (string) ($_POST['password'] ?? '');
$divisi   = kirim('divisi');
$ektp     = preg_replace('/[^0-9]/', '', kirim('ektp'));
if (trim($ektp, '0') === '') $ektp = '';   // data lama berisi "0" = belum diisi
$lama     = $id ? q1('SELECT * FROM karyawan WHERE id = ? LIMIT 1', [$id]) : null;
$kelamin  = ['Wanita' => 'Perempuan', 'Pria' => 'Laki-laki'][kirim('kelamin')] ?? kirim('kelamin');
$status   = kirim('status');
$telp     = preg_replace('/[^0-9+]/', '', kirim('telp'));
$rekening = preg_replace('/[^0-9\- ]/', '', kirim('rekening'));
$email    = strtolower(trim(kirim('email')));

$data = [
    'nama'           => $nama,
    /* kolom tanggal lahir NOT NULL: kosong = pakai nilai lama, bukan NULL
       (dulu memicu "Column 'tanggal' cannot be null") */
    'tanggal'        => kirim('tanggal') ?: ($lama['tanggal'] ?? date('Y-m-d')),
    'ektp'           => $ektp,
    'kelamin'        => in_array($kelamin, ['Laki-laki', 'Perempuan'], true) ? $kelamin : 'Perempuan',
    'alamat'         => kirim('alamat'),
    'divisi'         => $divisi,
    'status'         => in_array($status, ['Harian', 'Tetap', 'Kontrak', 'Percobaan'], true) ? $status : ($lama['status'] ?? 'Harian'),
    'telp'           => $telp,
    'email'          => $email,
    'rekening'       => $rekening,
    'bank'           => kirim('bank'),
    'tanggal_gabung' => kirim('tanggal_gabung') ?: date('Y-m-d'),
];

// --- Validasi ----------------------------------------------------------------

$galat = '';
if ($nama === '')                        $galat = 'Nama tidak boleh kosong.';
elseif ($username === '')                $galat = 'Nama pengguna tidak boleh kosong.';
elseif ($divisi === '')                  $galat = 'Pilih divisi terlebih dahulu.';
elseif (!q1('SELECT id FROM divisi WHERE nama_divisi = ?', [$divisi]))
                                         $galat = 'Divisi "' . $divisi . '" tidak ada.';
elseif ($ektp !== '' && strlen($ektp) !== 16) $galat = 'Nomor e-KTP harus 16 angka.';
elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $galat = 'Format email tidak sah.';
elseif ($email !== '' && q1('SELECT id FROM karyawan WHERE LOWER(email) = ? AND id <> ? LIMIT 1', [$email, $id]))
                                         $galat = 'Email ' . $email . ' sudah dipakai karyawan lain.';
elseif ($aksi === 'tambah' && strlen($sandi) < 6) $galat = 'Kata sandi minimal 6 karakter.';
elseif ($sandi !== '' && strlen($sandi) < 6)      $galat = 'Kata sandi minimal 6 karakter.';

if ($galat) {
    kabar($galat, 'gagal');
    pergi($id ? '?module=edit_karyawan&id=' . $id : '?module=tambah_karyawan');
}

// --- Foto --------------------------------------------------------------------

$foto_baru = null;
if (($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
    [$ok, $hasil] = simpan_unggahan($_FILES['foto'], $dir_foto, 'ky');
    if (!$ok) {
        kabar($hasil, 'gagal');
        pergi($id ? '?module=edit_karyawan&id=' . $id : '?module=tambah_karyawan');
    }
    $foto_baru = $hasil;
}

global $db;

// ============================================================================
// TAMBAH
// ============================================================================

if ($aksi === 'tambah') {
    if (q1('SELECT id FROM user WHERE username = ?', [$username])) {
        kabar('Nama pengguna "' . $username . '" sudah dipakai.', 'gagal');
        pergi('?module=tambah_karyawan');
    }

    // NIP: tahun berjalan + nomor urut. MAX(nip), bukan urutan id.
    $tertinggi = (string) qval('SELECT MAX(CAST(nip AS UNSIGNED)) FROM karyawan', [], '0');
    $nip = $tertinggi && (int) $tertinggi > 0
         ? (string) ((int) $tertinggi + 1)
         : date('Y') . '0001';

    $db->begin_transaction();
    try {
        $kolom = array_merge($data, ['nip' => $nip, 'username' => $username, 'foto' => $foto_baru ?: '']);
        $nama_kolom = implode(', ', array_map(fn($x) => "`$x`", array_keys($kolom)));
        $tanya = rtrim(str_repeat('?,', count($kolom)), ',');

        qubah("INSERT INTO karyawan ($nama_kolom) VALUES ($tanya)", array_values($kolom));

        $jejak = kolom_ada('user', 'sandi_diubah');
        qubah(
            "INSERT INTO user (username, password, nama, level, divisi, status, blokir, otorisasi, modif"
            . ($jejak ? ", sandi_diubah" : '') . ")
             VALUES (?, ?, ?, 'Karyawan', ?, 'Aktif', 'N', ?, ?" . ($jejak ? ", NOW()" : '') . ")",
            [$username, password_hash($sandi, PASSWORD_DEFAULT), $nama, $divisi,
             $_SESSION['username'], date('d-m-Y H:i:s')]
        );

        $db->commit();
    } catch (Throwable $ex) {
        $db->rollback();
        kabar('Gagal menyimpan: ' . $ex->getMessage(), 'gagal');
        pergi('?module=tambah_karyawan');
    }

    catat_jejak('karyawan_buat', $nip);
    kabar($nama . ' ditambahkan dengan NIP ' . $nip . '. '
        . 'Jangan lupa membuat master gajinya.', 'sukses');
    pergi('?module=tambah_master_gaji&nip=' . urlencode($nip));
}

// ============================================================================
// UBAH
// ============================================================================

if ($aksi === 'ubah') {
    $lama = q1('SELECT * FROM karyawan WHERE id = ? LIMIT 1', [$id]);
    if (!$lama) {
        kabar('Karyawan tidak ditemukan.', 'gagal');
        pergi('?module=karyawan');
    }

    $db->begin_transaction();
    try {
        $set = implode(', ', array_map(fn($x) => "`$x` = ?", array_keys($data)));
        qubah("UPDATE karyawan SET $set WHERE id = ?", array_merge(array_values($data), [$id]));

        if ($foto_baru) {
            qubah('UPDATE karyawan SET foto = ? WHERE id = ?', [$foto_baru, $id]);

            $f = (string) $lama['foto'];
            if ($f !== '' && !str_contains($f, '/')) {
                $path = realpath($dir_foto . '/' . $f);
                if ($path && str_starts_with($path, realpath($dir_foto) . DIRECTORY_SEPARATOR)) {
                    @unlink($path);
                }
            }
        }

        qubah('UPDATE user SET nama = ?, divisi = ?, modif = ? WHERE username = ?',
              [$nama, $divisi, date('d-m-Y H:i:s'), $lama['username']]);

        if ($sandi !== '') {
            $sql = kolom_ada('user', 'sandi_diubah')
                 ? 'UPDATE user SET password = ?, sandi_diubah = NOW() WHERE username = ?'
                 : 'UPDATE user SET password = ? WHERE username = ?';
            qubah($sql, [password_hash($sandi, PASSWORD_DEFAULT), $lama['username']]);
        }

        $db->commit();
    } catch (Throwable $ex) {
        $db->rollback();
        kabar('Gagal menyimpan: ' . $ex->getMessage(), 'gagal');
        pergi('?module=edit_karyawan&id=' . $id);
    }

    catat_jejak('karyawan_ubah', (string) $lama['nip']);
    kabar('Data ' . $nama . ' diperbarui'
        . ($sandi !== '' ? ', kata sandi ikut diganti.' : '.'), 'sukses');
    pergi('?module=detail_karyawan&id=' . $id);
}

kabar('Aksi tidak dikenal.', 'gagal');
pergi('?module=karyawan');
