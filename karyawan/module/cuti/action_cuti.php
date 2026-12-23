<?php
/**
 * karyawan/module/cuti/action_cuti.php — kirim pengajuan.
 *
 * Berbeda dari versi admin: pengajuan karyawan masuk berstatus Pending dan
 * TIDAK menyentuh absen_log. Versi lama menulis langsung ke absen_log,
 * sehingga karyawan bisa menandai dirinya cuti tanpa persetujuan siapa pun.
 */

wajib_masuk(['Karyawan']);
csrf_wajib();

$nip    = nip();
$jenis  = kirim('jenis_pengajuan');
$mulai  = kirim('tanggal_mulai');
$sampai = kirim('tanggal_selesai');
$perlu  = kirim('keperluan');

$galat = '';
if (!in_array($jenis, ['Cuti', 'Izin', 'Sakit'], true))       $galat = 'Jenis pengajuan tidak dikenal.';
elseif (!strtotime($mulai) || !strtotime($sampai))            $galat = 'Tanggal tidak sah.';
elseif (strtotime($sampai) < strtotime($mulai))               $galat = 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.';
elseif ($perlu === '')                                        $galat = 'Alasan wajib diisi.';

if (!$galat) {
    $a = new DateTimeImmutable($mulai);
    $b = new DateTimeImmutable($sampai);
    $jumlah = (int) $a->diff($b)->days + 1;

    if ($jumlah > 31) {
        $galat = 'Pengajuan lebih dari 31 hari perlu diurus langsung ke admin.';
    } elseif (q1(
        'SELECT id FROM permohonan_cuti
          WHERE id_karyawan = ? AND tgl_mulai <= ? AND tgl_selesai >= ?
            AND status <> ? LIMIT 1',
        [$nip, $sampai, $mulai, 'Ditolak']
    )) {
        $galat = 'Sudah ada pengajuan lain pada rentang tanggal itu.';
    }
}

if ($galat) {
    kabar($galat, 'gagal');
    pergi('?module=buat_permohonan_cuti');
}

$akhir = $b->modify('+1 day');
$n = 0;
$id_ajuan = 0;
foreach (new DatePeriod($a, new DateInterval('P1D'), $akhir) as $dt) {
    $t = $dt->format('Y-m-d');
    qubah(
        "INSERT INTO permohonan_cuti
           (id_karyawan, tahun, tgl_mulai, tgl_selesai, tanggal, keperluan, status, jenis_pengajuan, keterangan)
         VALUES (?, ?, ?, ?, ?, ?, 'Pending', ?, '')",
        [$nip, $dt->format('Y'), $mulai, $sampai, $t, $perlu, $jenis]
    );
    if ($id_ajuan === 0) $id_ajuan = id_terakhir();
    $n++;
}

catat_jejak('cuti_ajukan', $nip, $jenis . ' ' . $n . ' hari ' . $mulai . ' s/d ' . $sampai . ' — ' . $perlu);
$nama = (string) (q1('SELECT nama FROM karyawan WHERE nip = ?', [$nip])['nama'] ?? $nip);
if ($id_ajuan) wa_kirim_ajuan('C', $id_ajuan);   // WA ke pimpinan + tanda terima ke karyawan
kabar('Pengajuan ' . $jenis . ' untuk ' . $n . ' hari terkirim. '
    . 'Tetap absen seperti biasa sampai ada keputusan admin.', 'sukses');
pergi('?module=cuti');
