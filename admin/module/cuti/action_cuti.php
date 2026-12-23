<?php
/**
 * admin/module/cuti/action_cuti.php — buat, setujui, tolak, hapus permohonan.
 *
 * Temuan yang ditutup:
 *   K-3  dulu tidak ada cek sesi sama sekali; siapa pun bisa memanggil
 *        ?act=hapus&id=1 dan menghapus baris absen_log
 *   D-2  ON DUPLICATE KEY UPDATE tidak pernah aktif karena absen_log hanya
 *        punya PRIMARY KEY pada id — setiap approve ulang menambah baris
 *        duplikat dan membuat rekap terhitung ganda
 *   S-10 error_reporting/display_errors dimatikan; diatur terpusat di config
 *   T-7  aksi merusak hanya lewat POST + token
 *   R-4  path include diperbaiki
 */

wajib_masuk(['Admin', 'Staff']);
csrf_wajib();

$aksi    = kirim('aksi');
$kembali = '?module=cuti';

/** Sisipkan atau perbarui satu hari di absen_log tanpa membuat duplikat. */
function tandai_hari(string $nip, string $tanggal, string $jenis): void
{
    $ada = q1('SELECT id, absen_masuk FROM absen_log WHERE id_karyawan = ? AND tanggal = ? LIMIT 1',
              [$nip, $tanggal]);

    if ($ada) {
        // Jangan hapus jejak kehadiran yang sudah tercatat; hanya ganti keterangan.
        qubah('UPDATE absen_log SET keterangan = ? WHERE id = ?', [$jenis, (int) $ada['id']]);
        return;
    }

    qubah(
        "INSERT INTO absen_log
           (id_karyawan, periode, tanggal, absen_masuk, absen_keluar, terlambat,
            pulang_cepat, lembur, keterangan, lembur_libur, foto_masuk, foto_keluar,
            lokasi_masuk, lokasi_keluar, nominal_terlambat, nominal_cepat, nominal_lembur)
         VALUES (?,?,?, '', '', '0','0','0', ?, '0','','','','', '0','0','0')",
        [$nip, date('m-Y', strtotime($tanggal)), $tanggal, $jenis]
    );
}

/** Daftar tanggal Y-m-d antara dua tanggal, inklusif. */
function rentang_hari(string $dari, string $sampai): array
{
    $a = new DateTimeImmutable($dari);
    $b = (new DateTimeImmutable($sampai))->modify('+1 day');
    if ($b <= $a) return [$a->format('Y-m-d')];

    $out = [];
    foreach (new DatePeriod($a, new DateInterval('P1D'), $b) as $d) {
        $out[] = $d->format('Y-m-d');
    }
    return $out;
}

// ============================================================================
// A. Admin membuat permohonan langsung (sudah disetujui)
// ============================================================================

if ($aksi === 'buat') {
    $nip    = kirim('nip');
    $mulai  = kirim('tanggal_mulai');
    $sampai = kirim('tanggal_selesai');
    $jenis  = kirim('jenis_pengajuan');
    $perlu  = kirim('keperluan');

    if (!in_array($jenis, ['Cuti', 'Izin', 'Sakit'], true)) {
        kabar('Jenis pengajuan tidak dikenal.', 'gagal');
        pergi($kembali);
    }

    $k = q1('SELECT nip, nama FROM karyawan WHERE nip = ? LIMIT 1', [$nip]);
    if (!$k) {
        kabar('Karyawan tidak ditemukan.', 'gagal');
        pergi($kembali);
    }
    if (!strtotime($mulai) || !strtotime($sampai) || strtotime($sampai) < strtotime($mulai)) {
        kabar('Tanggal selesai tidak boleh lebih awal dari tanggal mulai.', 'gagal');
        pergi($kembali);
    }

    $hari = rentang_hari($mulai, $sampai);
    if (count($hari) > 60) {
        kabar('Pengajuan lebih dari 60 hari perlu dipecah per periode.', 'gagal');
        pergi($kembali);
    }

    foreach ($hari as $t) {
        qubah(
            'INSERT INTO permohonan_cuti
               (id_karyawan, tahun, tgl_mulai, tgl_selesai, tanggal, keperluan, status, jenis_pengajuan, keterangan)
             VALUES (?,?,?,?,?,?, "Diterima", ?, ?)',
            [$k['nip'], date('Y', strtotime($t)), $mulai, $sampai, $t, $perlu, $jenis,
             'Dibuat oleh ' . ($_SESSION['nama'] ?? $_SESSION['username'])]
        );
        tandai_hari($k['nip'], $t, $jenis);
    }

    catat_jejak('cuti_admin_buat', $k['nip'], $jenis . ' ' . count($hari) . ' hari ' . $mulai . ' s/d ' . $sampai);
    kabar($jenis . ' ' . $k['nama'] . ' tercatat untuk ' . count($hari) . ' hari.', 'sukses');
    pergi($kembali);
}

// ============================================================================
// B. Setujui, tolak, atau hapus permohonan yang sudah ada
// ============================================================================

$id = angka('id');
$d  = q1('SELECT * FROM permohonan_cuti WHERE id = ? LIMIT 1', [$id]);

if (!$d) {
    kabar('Permohonan tidak ditemukan. Mungkin sudah dihapus.', 'gagal');
    pergi($kembali);
}

// Kolom id_karyawan kadang berisi nama, bukan NIP — data warisan.
$k = q1('SELECT nip, nama FROM karyawan WHERE nip = ? OR nama = ? LIMIT 1',
        [$d['id_karyawan'], $d['id_karyawan']]);
$nip  = $k['nip']  ?? $d['id_karyawan'];
$nama = $k['nama'] ?? $d['id_karyawan'];

$hari = rentang_hari($d['tgl_mulai'], $d['tgl_selesai']);

if ($aksi === 'hapus') {
    // Hanya bersihkan hari yang memang ditandai oleh permohonan ini.
    foreach ($hari as $t) {
        qubah(
            "DELETE FROM absen_log
              WHERE id_karyawan = ? AND tanggal = ? AND absen_masuk = ''
                AND keterangan IN ('Cuti','Izin','Sakit')",
            [$nip, $t]
        );
    }
    qubah('DELETE FROM permohonan_cuti WHERE id_karyawan = ? AND tgl_mulai = ? AND tgl_selesai = ?',
          [$d['id_karyawan'], $d['tgl_mulai'], $d['tgl_selesai']]);

    catat_jejak('cuti_admin_hapus', $nip, $d['jenis_pengajuan'] . ' ' . $d['tgl_mulai'] . ' s/d ' . $d['tgl_selesai'] . ' nama=' . $nama);
    kabar('Permohonan ' . $nama . ' dihapus.', 'sukses');
    pergi($kembali);
}

if ($aksi === 'setujui' || $aksi === 'tolak') {
    $status = $aksi === 'setujui' ? 'Diterima' : 'Ditolak';

    qubah(
        'UPDATE permohonan_cuti SET status = ?, keterangan = ?
          WHERE id_karyawan = ? AND tgl_mulai = ? AND tgl_selesai = ?',
        [$status, $status . ' oleh ' . ($_SESSION['nama'] ?? $_SESSION['username']),
         $d['id_karyawan'], $d['tgl_mulai'], $d['tgl_selesai']]
    );

    if ($status === 'Diterima') {
        foreach ($hari as $t) {
            tandai_hari($nip, $t, $d['jenis_pengajuan']);
        }
    } else {
        foreach ($hari as $t) {
            qubah(
                "DELETE FROM absen_log
                  WHERE id_karyawan = ? AND tanggal = ? AND absen_masuk = ''
                    AND keterangan IN ('Cuti','Izin','Sakit')",
                [$nip, $t]
            );
        }
    }

    catat_jejak(
        $aksi === 'setujui' ? 'cuti_setujui' : 'cuti_tolak',
        $nip,
        $d['jenis_pengajuan'] . ' ' . $d['tgl_mulai'] . ' s/d ' . $d['tgl_selesai'] . ' ' . $status
    );
    wa_kabar_hasil('C', $id, $status === 'Diterima', (string) ($_SESSION['nama'] ?? $_SESSION['username']));
    kabar($d['jenis_pengajuan'] . ' ' . $nama . ' ' . strtolower($status) . '.', 'sukses');
    pergi($kembali);
}

kabar('Aksi tidak dikenal.', 'gagal');
pergi($kembali);
