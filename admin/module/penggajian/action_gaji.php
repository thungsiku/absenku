<?php
/**
 * admin/module/penggajian/action_gaji.php — master gaji + hapus rekap gaji.
 */

wajib_masuk(['Admin']);
csrf_wajib();

$aksi = kirim('aksi');

if ($aksi === 'tambah_master' || $aksi === 'edit_master') {
    $gapok  = (int) preg_replace('/[^0-9]/', '', kirim('gapok'));
    $umakan = (int) preg_replace('/[^0-9]/', '', kirim('umakan'));
    $hari   = max(1, (int) kirim('hari_kerja') ?: 25);
    $bpjsks = (int) preg_replace('/[^0-9]/', '', kirim('bpjsks'));
    $bpjskt = (int) preg_replace('/[^0-9]/', '', kirim('bpjskt'));

    if ($aksi === 'tambah_master') {
        $nip = kirim('nip');
        if (!$nip || q1('SELECT id FROM gaji_master WHERE id_karyawan = ?', [$nip])) {
            kabar('Data tidak valid atau sudah ada.', 'gagal');
            pergi('?module=master_gaji');
        }
        qubah(
            "INSERT INTO gaji_master (id_karyawan, gapok, umakan, pot_alpha, bpjsks, bpjskt, lainnya, hari_kerja)
             VALUES (?,?,?,0,?,?, '',?)",
            [$nip, (string)$gapok, (string)$umakan, (string)$bpjsks, (string)$bpjskt, (string)$hari]
        );
        catat_jejak('gaji_master_buat', kirim('id_karyawan') ?: '');
        kabar('Master gaji disimpan.', 'sukses');
    } else {
        $id = angka('id');
        qubah(
            "UPDATE gaji_master SET gapok=?, umakan=?, bpjsks=?, bpjskt=?, hari_kerja=? WHERE id=?",
            [(string)$gapok, (string)$umakan, (string)$bpjsks, (string)$bpjskt, (string)$hari, $id]
        );
        catat_jejak('gaji_master_ubah', kirim('id_karyawan') ?: (string) angka('id'));
        kabar('Master gaji diperbarui.', 'sukses');
    }
    pergi('?module=master_gaji');
}

if ($aksi === 'hapus_gaji') {
    $id = angka('id');
    $periode = periode_sah(kirim('periode'));
    qubah('DELETE FROM gaji_rekap WHERE id = ?', [$id]);
    catat_jejak('gaji_slip_hapus', (string) angka('id'));
    kabar('Slip gaji dihapus.', 'sukses');
    pergi('?module=penggajian&periode=' . urlencode($periode));
}

kabar('Aksi tidak dikenal.', 'gagal');
pergi('?module=penggajian');
