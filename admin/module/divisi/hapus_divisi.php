<?php
/**
 * admin/module/divisi/hapus_divisi.php
 *
 * Menolak menghapus divisi yang masih dipakai. Versi lama menghapus tanpa
 * memeriksa, sehingga karyawan tertinggal menunjuk divisi yang tidak ada dan
 * absennya gagal dihitung.
 */

wajib_masuk(['Admin']);
csrf_wajib();

$id = angka('id');
$d  = q1('SELECT * FROM divisi WHERE id = ? LIMIT 1', [$id]);

if (!$d) {
    kabar('Divisi sudah tidak ada.', 'awas');
    pergi('?module=divisi');
}

$dipakai = (int) qval('SELECT COUNT(*) FROM karyawan WHERE divisi = ?', [$d['nama_divisi']], 0);
if ($dipakai > 0) {
    kabar('Divisi ' . $d['nama_divisi'] . ' masih dipakai ' . $dipakai
        . ' karyawan. Pindahkan mereka ke divisi lain lebih dulu.', 'gagal');
    pergi('?module=detail_divisi&id=' . $id);
}

qubah('DELETE FROM divisi WHERE id = ?', [$id]);
kabar('Divisi ' . $d['nama_divisi'] . ' dihapus.', 'sukses');
pergi('?module=divisi');
