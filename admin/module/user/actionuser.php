<?php
/**
 * admin/module/user/actionuser.php — tambah, ubah, dan blokir akun.
 *
 * Menggantikan actionuser.php, actionno.php, dan actionyes.php sekaligus.
 * Dua yang terakhir dulu berupa tautan GET tanpa token, jadi satu klik pada
 * tautan yang disamarkan bisa memblokir akun admin.
 */

wajib_masuk(['Admin']);
csrf_wajib();

$aksi = kirim('aksi');
$id   = angka('id');

// ============================================================================
// Blokir / aktifkan
// ============================================================================

if ($aksi === 'blokir') {
    $u = q1('SELECT * FROM user WHERE id = ? LIMIT 1', [$id]);
    if (!$u) {
        kabar('Akun tidak ditemukan.', 'gagal');
        pergi('?module=user');
    }

    if ($u['username'] === $_SESSION['username']) {
        kabar('Anda tidak bisa menonaktifkan akun yang sedang Anda pakai.', 'gagal');
        pergi('?module=user');
    }

    // Jangan sampai tidak ada admin aktif yang tersisa.
    if ($u['level'] === 'Admin' && $u['blokir'] === 'N') {
        $sisa = (int) qval("SELECT COUNT(*) FROM user WHERE level = 'Admin' AND blokir = 'N' AND id <> ?", [$id], 0);
        if ($sisa === 0) {
            kabar('Ini satu-satunya admin yang aktif. Buat admin lain sebelum menonaktifkannya.', 'gagal');
            pergi('?module=user');
        }
    }

    $baru = $u['blokir'] === 'Y' ? 'N' : 'Y';
    qubah('UPDATE user SET blokir = ?, status = ?, modif = ? WHERE id = ?',
          [$baru, $baru === 'Y' ? 'Nonaktif' : 'Aktif', date('d-m-Y H:i:s'), $id]);

    catat_jejak('user_status', $u['username'], $baru === 'Y' ? 'nonaktif' : 'aktif');
    kabar('Akun ' . $u['username'] . ' ' . ($baru === 'Y' ? 'dinonaktifkan' : 'diaktifkan') . '.', 'sukses');
    pergi('?module=user');
}

// ============================================================================
// Tambah / ubah
// ============================================================================

$nama     = kirim('nama');
$username = strtolower(preg_replace('/[^a-z0-9_.]/i', '', kirim('username')));
$level    = in_array(kirim('level'), ['Admin', 'Staff'], true) ? kirim('level') : 'Staff';
$sandi    = (string) ($_POST['password'] ?? '');
$email    = strtolower(trim(kirim('email')));
akun_kolom_pastikan();

$galat = '';
if ($nama === '')                              $galat = 'Nama tidak boleh kosong.';
elseif ($username === '')                      $galat = 'Nama pengguna tidak boleh kosong.';
elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $galat = 'Format email tidak sah.';
elseif ($email !== '' && (q1('SELECT id FROM user WHERE LOWER(email) = ? AND id <> ? LIMIT 1', [$email, $id])
                       || q1('SELECT id FROM karyawan WHERE LOWER(email) = ? LIMIT 1', [$email])))
                                               $galat = 'Email ' . $email . ' sudah dipakai akun lain.';
elseif ($aksi === 'tambah' && strlen($sandi) < 6) $galat = 'Kata sandi minimal 6 karakter.';
elseif ($sandi !== '' && strlen($sandi) < 6)      $galat = 'Kata sandi minimal 6 karakter.';

if ($galat) {
    kabar($galat, 'gagal');
    pergi($id ? '?module=edituser&id=' . $id : '?module=tambahuser');
}

if ($aksi === 'tambah') {
    if (q1('SELECT id FROM user WHERE username = ?', [$username])) {
        kabar('Nama pengguna "' . $username . '" sudah dipakai.', 'gagal');
        pergi('?module=tambahuser');
    }

    $jejak = kolom_ada('user', 'sandi_diubah');
    qubah(
        "INSERT INTO user (username, password, nama, level, divisi, status, blokir, otorisasi, modif"
        . ($jejak ? ", sandi_diubah" : '') . ")
         VALUES (?, ?, ?, ?, '', 'Aktif', 'N', ?, ?" . ($jejak ? ", NOW()" : '') . ")",
        [$username, password_hash($sandi, PASSWORD_DEFAULT), $nama, $level,
         $_SESSION['username'], date('d-m-Y H:i:s')]
    );

    qubah('UPDATE user SET email = ? WHERE username = ?', [$email, $username]);
    catat_jejak('user_buat', $username, 'level=' . $level);
    kabar('Akun ' . $username . ' dibuat sebagai ' . $level . '.', 'sukses');
    pergi('?module=user');
}

if ($aksi === 'ubah') {
    $u = q1('SELECT * FROM user WHERE id = ? LIMIT 1', [$id]);
    if (!$u) {
        kabar('Akun tidak ditemukan.', 'gagal');
        pergi('?module=user');
    }

    // Menurunkan level admin terakhir menutup pintu untuk semua orang.
    if ($u['level'] === 'Admin' && $level !== 'Admin') {
        $sisa = (int) qval("SELECT COUNT(*) FROM user WHERE level = 'Admin' AND blokir = 'N' AND id <> ?", [$id], 0);
        if ($sisa === 0) {
            kabar('Ini satu-satunya admin. Buat admin lain sebelum menurunkan levelnya.', 'gagal');
            pergi('?module=edituser&id=' . $id);
        }
    }

    qubah('UPDATE user SET nama = ?, level = ?, email = ?, modif = ? WHERE id = ?',
          [$nama, $level, $email, date('d-m-Y H:i:s'), $id]);

    if ($sandi !== '') {
        $sql = kolom_ada('user', 'sandi_diubah')
             ? 'UPDATE user SET password = ?, sandi_diubah = NOW() WHERE id = ?'
             : 'UPDATE user SET password = ? WHERE id = ?';
        qubah($sql, [password_hash($sandi, PASSWORD_DEFAULT), $id]);
    }

    catat_jejak('user_ubah', $u['username'], 'level=' . ($level ?? $u['level']));
    kabar('Akun ' . $u['username'] . ' diperbarui'
        . ($sandi !== '' ? ', kata sandi ikut diganti.' : '.'), 'sukses');
    pergi('?module=user');
}

kabar('Aksi tidak dikenal.', 'gagal');
pergi('?module=user');
