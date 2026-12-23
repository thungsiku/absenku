<?php
/**
 * admin/module/karyawan/hapus_karyawan.php — hapus karyawan dan akunnya.
 *
 * Riwayat absensi, gaji, dan pinjaman SENGAJA tidak ikut dihapus. Data itu
 * dibutuhkan untuk laporan tahunan dan bukti pembayaran; menghapusnya
 * membuat rekap periode lalu berubah surut.
 */

wajib_masuk(['Admin']);
csrf_wajib();

$id = angka('id');
$k  = q1('SELECT * FROM karyawan WHERE id = ? LIMIT 1', [$id]);

if (!$k) {
    kabar('Karyawan sudah tidak ada.', 'awas');
    pergi('?module=karyawan');
}

$punya_absen = (int) qval('SELECT COUNT(*) FROM absen_log WHERE id_karyawan = ?', [$k['nip']], 0);

global $db;
$db->begin_transaction();
try {
    qubah('DELETE FROM user WHERE username = ?', [$k['username']]);
    qubah('DELETE FROM karyawan WHERE id = ?', [$id]);

    $dir = dirname(__DIR__, 3) . '/dist/img';
    $f = (string) $k['foto'];
    if ($f !== '' && !str_contains($f, '/')) {
        $path = realpath($dir . '/' . $f);
        if ($path && str_starts_with($path, realpath($dir) . DIRECTORY_SEPARATOR)) {
            @unlink($path);
        }
    }

    $db->commit();
} catch (Throwable $ex) {
    $db->rollback();
    kabar('Gagal menghapus: ' . $ex->getMessage(), 'gagal');
    pergi('?module=detail_karyawan&id=' . $id);
}

kabar($k['nama'] . ' dihapus beserta akun loginnya. '
    . $punya_absen . ' catatan absensi tetap tersimpan untuk laporan.', 'sukses');
pergi('?module=karyawan');
