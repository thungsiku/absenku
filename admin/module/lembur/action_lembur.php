<?php
/**
 * admin/module/lembur/action_lembur.php
 */

wajib_masuk(['Admin']);
csrf_wajib();

$aksi    = kirim('aksi');
$nip     = kirim('nip');
$periode = periode_sah(kirim('periode'));
$balik   = '?module=detail_lembur&id=' . urlencode($nip) . '&periode=' . urlencode($periode);

if ($aksi === 'tambah') {
    $tanggal = kirim('tanggal');
    $masuk   = kirim('lembur_masuk');
    $keluar  = kirim('lembur_keluar');
    $jenis   = kirim('jenis') ?: 'Hari Kerja';
    $ket     = kirim('keterangan');
    $total   = kirim('total_lembur');

    if (!strtotime($tanggal) || !$masuk || !$keluar) {
        kabar('Tanggal dan jam wajib diisi.', 'gagal');
        pergi('?module=isi_lembur&id=' . urlencode($nip) . '&periode=' . urlencode($periode));
    }

    $tanggal = date('Y-m-d', strtotime($tanggal));
    $periode = date('m-Y', strtotime($tanggal));   // ikut tanggal, bukan halaman
    if ($total === '' || $total === '0') {
        $a = strtotime('1970-01-01 ' . $masuk);
        $b = strtotime('1970-01-01 ' . $keluar);
        $menit = ($a !== false && $b !== false && $b > $a) ? (int) floor(($b - $a) / 60) : 0;
        $total = round($menit / 60, 1);
    }

    qubah(
        "INSERT INTO lembur (id_karyawan, periode, tanggal, jenis, lembur_masuk, lembur_keluar, total_lembur, keterangan)
         VALUES (?,?,?,?,?,?,?,?)",
        [$nip, $periode, $tanggal, $jenis, $masuk, $keluar, (string) $total, $ket]
    );
    catat_jejak('lembur_buat', $nip, $tanggal . ' ' . $total . ' jam');
    kabar('Lembur tercatat.', 'sukses');
    pergi($balik);
}

kabar('Aksi tidak dikenal.', 'gagal');
pergi($balik);
