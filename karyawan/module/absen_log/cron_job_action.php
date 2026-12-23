<?php
/**
 * cron_job_action.php — penutup absensi harian.
 * Jalankan lewat cron setiap hari pukul 22:05 waktu Makassar:
 *
 *   5 22 * * *  /usr/local/bin/php /home/logw6996/public_html/absensi/karyawan/module/absen_log/cron_job_action.php
 *
 * Temuan D-1: versi lama memakai
 *
 *     WHERE tanggal = ? AND absen_keluar IS NULL
 *
 * padahal kolom `absen_keluar` dideklarasikan NOT NULL dan diisi string
 * kosong saat absen masuk. Kondisi itu tidak pernah cocok, jadi skrip ini
 * memproses NOL baris setiap malam sejak awal. Akibatnya karyawan yang lupa
 * absen pulang berhenti di status 'Proses' dan tidak dihitung di mana pun
 * (temuan D-4).
 *
 * Yang juga diperbaiki:
 *   - hanya bisa dijalankan dari CLI, bukan dari browser
 *   - status ditulis 'Mangkir' hanya bila memang tidak ada absen masuk;
 *     yang absen masuk tapi lupa pulang menjadi 'Hadir Sebagian' supaya
 *     terlihat di rekap dan bisa dikoreksi admin
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Skrip ini hanya dijalankan lewat cron.\n");
}

require_once __DIR__ . '/../../../core/bootstrap.php';

$tanggal = date('Y-m-d');
$jam_tutup = '22:00';

// 1. Absen masuk ada, absen pulang kosong → tutup otomatis, tandai untuk dikoreksi.
$lupa = qall(
    "SELECT id, id_karyawan FROM absen_log
      WHERE tanggal = ? AND absen_masuk <> '' AND absen_keluar = ''
        AND keterangan NOT IN ('Offday','LN','Cuti','Izin','Sakit')",
    [$tanggal]
);

foreach ($lupa as $r) {
    qubah(
        "UPDATE absen_log
            SET absen_keluar = ?,
                -- On day tetap On day (dulu berubah jadi Hadir Sebagian dan
                -- upah on day hilang dari rekap)
                keterangan = IF(keterangan = 'Onday', 'Onday', 'Hadir Sebagian'),
                pulang_cepat = '0', nominal_cepat = '0',
                lembur = '0', nominal_lembur = '0'
          WHERE id = ?",
        [$jam_tutup, (int) $r['id']]
    );
}

// 2. Karyawan aktif yang tidak punya catatan sama sekali hari ini → Mangkir.
$tanpa_catatan = qall(
    "SELECT k.nip FROM karyawan k
       JOIN user u ON u.username = k.username
      WHERE u.blokir = 'N' AND u.status = 'Aktif' AND u.level = 'Karyawan'
        AND NOT EXISTS (
            SELECT 1 FROM absen_log a
             WHERE a.id_karyawan = k.nip AND a.tanggal = ?
        )",
    [$tanggal]
);

foreach ($tanpa_catatan as $r) {
    qubah(
        "INSERT INTO absen_log
           (id_karyawan, periode, tanggal, absen_masuk, absen_keluar, terlambat,
            pulang_cepat, lembur, keterangan, lembur_libur, foto_masuk, foto_keluar,
            lokasi_masuk, lokasi_keluar, nominal_terlambat, nominal_cepat, nominal_lembur)
         VALUES (?,?,?, '', '', '0', '0', '0', 'Mangkir', '0', '', '', '', '', '0', '0', '0')",
        [$r['nip'], date('m-Y'), $tanggal]
    );
}

printf(
    "[%s] %d absen ditutup otomatis, %d ditandai mangkir.\n",
    date('Y-m-d H:i'),
    count($lupa),
    count($tanpa_catatan)
);
