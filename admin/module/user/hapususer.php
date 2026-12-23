<?php
/**
 * admin/module/user/hapususer.php — hapus akun non-karyawan.
 */

wajib_masuk(['Admin']);
csrf_wajib();

$id = angka('id');
$u  = q1('SELECT * FROM user WHERE id = ? LIMIT 1', [$id]);

if (!$u) {
    kabar('Akun sudah tidak ada.', 'awas');
    pergi('?module=user');
}
if ($u['username'] === $_SESSION['username']) {
    kabar('Anda tidak bisa menghapus akun yang sedang Anda pakai.', 'gagal');
    pergi('?module=user');
}
if ($u['level'] === 'Karyawan') {
    kabar('Akun karyawan dihapus lewat menu Karyawan, agar data pegawainya ikut tertangani.', 'gagal');
    pergi('?module=karyawan');
}
if ($u['level'] === 'Admin') {
    $sisa = (int) qval("SELECT COUNT(*) FROM user WHERE level = 'Admin' AND blokir = 'N' AND id <> ?", [$id], 0);
    if ($sisa === 0) {
        kabar('Ini satu-satunya admin yang aktif. Buat admin lain sebelum menghapusnya.', 'gagal');
        pergi('?module=user');
    }
}

qubah('DELETE FROM user WHERE id = ?', [$id]);
kabar('Akun ' . $u['username'] . ' dihapus.', 'sukses');
pergi('?module=user');
