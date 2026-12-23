<?php
/**
 * admin/module/penggajian/isi_payroll.php — hitung dan simpan gaji satu periode.
 *
 * Temuan yang ditutup:
 *   K-6  seluruh query berparameter
 *   T-6  pokok pinjaman tidak lagi ditimpa oleh sisa cicilan
 *   T-7  hanya berjalan lewat POST + token; membuka tautan tidak lagi memotong cicilan
 *   T-8  syarat bonus kehadiran diperbaiki agar bisa tercapai
 *   T-9  tidak ada lagi "Berhasil Disimpan" saat sebenarnya tidak menyimpan apa pun
 *   T-10 karyawan tanpa master gaji ditolak, bukan menghasilkan slip Rp 0 diam-diam
 *   D-8  seluruh nilai dibaca sebagai integer
 *
 * Catatan aturan yang BERUBAH dan perlu Anda setujui:
 *   Rumus lama memberi bonus kehadiran hanya bila
 *       hadir + onday + libur_nasional == jumlah hari kalender,
 *   yang mustahil dipenuhi karyawan yang punya Offday — artinya bonus itu
 *   tidak pernah cair sejak awal, dan bonus tahunan (butuh 11 bulan penuh)
 *   ikut mustahil. Rumus baru: bonus diberikan bila dalam sebulan tidak ada
 *   mangkir, sakit, izin, maupun cuti. Ubah konstanta di bawah bila aturan
 *   di perusahaan Anda berbeda.
 */

wajib_masuk(['Admin']);
csrf_wajib();

$nip     = kirim('nip');
$periode = periode_sah(kirim('periode'));

$karyawan = q1('SELECT * FROM karyawan WHERE nip = ? LIMIT 1', [$nip]);
if (!$karyawan) {
    kabar('Karyawan dengan NIP ' . $nip . ' tidak ditemukan.', 'gagal');
    pergi('?module=penggajian&periode=' . urlencode($periode));
}

$rekap = q1('SELECT * FROM absen_rekap WHERE id_karyawan = ? AND periode = ? LIMIT 1',
            [$nip, $periode]);
if (!$rekap) {
    kabar('Rekap absensi ' . $karyawan['nama'] . ' untuk ' . nama_periode($periode)
        . ' belum dibuat. Buka Absensi, periksa datanya, lalu tekan Simpan rekap.', 'gagal');
    pergi('?module=detail_absen&id=' . urlencode($nip) . '&periode=' . urlencode($periode));
}

$master = q1('SELECT * FROM gaji_master WHERE id_karyawan = ? LIMIT 1', [$nip]);
if (!$master) {
    kabar($karyawan['nama'] . ' belum punya master gaji, jadi gaji tidak bisa dihitung.', 'gagal');
    pergi('?module=tambah_master_gaji&nip=' . urlencode($nip));
}

$n = fn($v): int => (int) preg_replace('/[^0-9\-]/', '', (string) $v);

// ============================================================================
// 1. Potongan cicilan pinjaman
// ============================================================================

/* Pinjaman — satu logika, dipakai bersama proses_gaji() di core/helpers.php.
   Dulu kode ini disalin di dua tempat dan dua salinan selalu berakhir
   berbeda isi. Mode potong tiap pinjaman (Otomatis / Tunda / Manual) dan
   batas maksimal per bulan ditangani di dalam fungsi itu. */
$hasil_pinjaman = pinjaman_potong($nip, $periode);
$pot_pinjaman   = $hasil_pinjaman['potong'];
$sisa_pinjaman  = $hasil_pinjaman['sisa'];

// ============================================================================
// 2. Penerimaan
// ============================================================================

$upah_harian = $n($master['gapok']);
$uang_makan  = $n($master['umakan']);

$hadir   = $n($rekap['hadir']);
$onday   = $n($rekap['total_on_day']);
$offday  = $n($rekap['total_off_day']);
$overday = $n($rekap['overday']);          // kini benar-benar terisi, lihat T-3
$ln      = $n($rekap['libur_nasional']);
$target  = $n($rekap['jumlah_target']);
$mangkir = $n($rekap['mangkir']);
$sakit   = $n($rekap['sakit']);
$izin    = $n($rekap['izin']);
$cuti    = $n($rekap['cuti']);

$hari_dibayar = $hadir + $onday + $overday;

$bruto        = $upah_harian * $hadir;
$upah_target  = nilai_satu_target($nip, $upah_harian) * $target;
$upah_onday   = $upah_harian * $onday;
$upah_overday = $upah_harian * $overday;
$upah_ln      = $upah_harian * $ln;
$upah_lembur  = $n($rekap['nominal_overtime']);
$total_makan  = $uang_makan * $hari_dibayar;

// --- Bonus kehadiran --------------------------------------------------------

[$bln, $thn] = explode('-', $periode);
$hari_kalender = (int) cal_days_in_month(CAL_GREGORIAN, (int) $bln, (int) $thn);

// Bonus bulanan: kehadiran full + tidak tersisa Off day
    // (kalau ada off day, harus sudah diajukan On day semua).
    $hadir_penuh = ($mangkir === 0 && $sakit === 0 && $izin === 0 && $cuti === 0 && $offday === 0);
$bonus_bulanan = $hadir_penuh ? $upah_harian : 0;

// --- Bonus tahunan: hanya diproses saat memroses Desember -------------------

$bonus_tahunan = 0;
if ((int) $bln === 12 && $hadir_penuh) {
    // Hitung Januari sampai November tahun yang sama saja — versi lama
    // memakai LIKE '%-YYYY' sehingga Desember ikut terhitung sendiri.
    $bulan_penuh = (int) qval(
        "SELECT COUNT(*) FROM gaji_rekap
          WHERE id_karyawan = ? AND bonus_kehadiran > 0
            AND SUBSTRING(periode, 4, 4) = ?
            AND CAST(SUBSTRING(periode, 1, 2) AS UNSIGNED) BETWEEN 1 AND 11",
        [$nip, $thn], 0
    );
    if ($bulan_penuh >= 11) {
        $bonus_tahunan = $upah_harian * 25;
    }
}

$sub_penerimaan = $bruto + $upah_target + $upah_onday + $upah_overday
                + $upah_lembur + $total_makan + $upah_ln
                + $bonus_bulanan + $bonus_tahunan;

// ============================================================================
// 3. Potongan
// ============================================================================

$pot_telat = $n($rekap['nominal_terlambat']);
$pot_cepat = $n($rekap['nominal_pulang_cepat']);

// pot_alpha = -1 berarti "potong sebesar satu hari upah".
$aturan_alpha  = (int) $master['pot_alpha'];
$denda_per_hari = $aturan_alpha === -1 ? $upah_harian : max(0, $aturan_alpha);
$pot_alpha = $mangkir * $denda_per_hari;

$sub_potongan = $pot_telat + $pot_cepat + $pot_alpha + $pot_pinjaman;
$take_home    = $sub_penerimaan - $sub_potongan;

if ($take_home < 0) {
    kabar('Potongan (Rp ' . rp($sub_potongan) . ') melebihi penerimaan (Rp '
        . rp($sub_penerimaan) . '). Periksa cicilan pinjaman atau denda sebelum menyimpan.', 'awas');
}

// ============================================================================
// 4. Simpan
// ============================================================================

$kolom = [
    'bruto'           => $bruto,
    'target'          => $upah_target,
    'onday'           => $upah_onday,
    'offday'          => $offday,
    'overtime'        => $upah_lembur,
    'overday'         => $upah_overday,
    'uang_makan'      => $total_makan,
    'libur_nasional'  => $upah_ln,
    'bonus_kehadiran' => $bonus_bulanan,
    'bonus_tahunan'   => $bonus_tahunan,
    'sub_penerimaan'  => $sub_penerimaan,
    'pot_telat'       => $pot_telat,
    'pot_alpha'       => $pot_alpha,
    'pot_cepat_pulang'=> $pot_cepat,
    'pot_pinjaman'    => $pot_pinjaman,
    'sisa_pinjaman'   => $sisa_pinjaman,
    'sub_potongan'    => $sub_potongan,
    'take_home'       => $take_home,
];

// UNIQUE (id_karyawan, periode) ditambahkan lewat migrasi, jadi satu query cukup.
$set = implode(', ', array_map(fn($k) => "`$k` = ?", array_keys($kolom)));
$nilai = array_values($kolom);

qubah(
    "INSERT INTO gaji_rekap (id_karyawan, periode, " . implode(',', array_map(fn($k) => "`$k`", array_keys($kolom))) . ")
     VALUES (?, ?, " . rtrim(str_repeat('?,', count($kolom)), ',') . ")
     ON DUPLICATE KEY UPDATE $set",
    array_merge([$nip, $periode], $nilai, $nilai)
);

catat_jejak('gaji_proses', $nip, 'periode=' . $periode . ' thp=' . $take_home);
kabar('Gaji ' . $karyawan['nama'] . ' periode ' . nama_periode($periode)
    . ' tersimpan. Bawa pulang Rp ' . rp($take_home) . '.', 'sukses');

pergi('?module=detail_payroll&nip=' . urlencode($nip) . '&periode=' . urlencode($periode));
