<?php
/**
 * _baris_slip.php — susunan baris slip gaji, dipakai bersama oleh tampilan
 * layar, versi cetak, dan sisi karyawan.
 *
 * SELURUH baris ditampilkan termasuk yang bernilai nol, seperti slip lama.
 * Menyembunyikan baris nol memang lebih rapi, tapi karyawan jadi tidak bisa
 * memastikan komponen itu memang nol atau terlewat dihitung.
 *
 * Diharapkan tersedia: $g (baris gaji_rekap).
 */

$n = fn($k) => (int) ($g[$k] ?? 0);

$penerimaan = [
    'Gaji bruto'               => $n('bruto'),
    'Penerimaan target'        => $n('target'),
    'Penerimaan on day'        => $n('onday'),
    'Penerimaan hari lebih'    => $n('overday'),
    'Lembur'                   => $n('overtime'),
    'Uang makan'               => $n('uang_makan'),
    'Libur Nasional'           => $n('libur_nasional'),
    'Bonus hadir penuh sebulan'=> $n('bonus_kehadiran'),
    'Bonus hadir penuh setahun'=> $n('bonus_tahunan'),
];

$potongan = [
    'Potongan terlambat'    => $n('pot_telat'),
    'Potongan mangkir'      => $n('pot_alpha'),
    'Potongan pulang cepat' => $n('pot_cepat_pulang'),
    'Cicilan pinjaman'      => $n('pot_pinjaman'),
];
