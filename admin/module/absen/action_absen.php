<?php
/**
 * admin/module/absen/action_absen.php — simpan rekap, tambah dan ubah absensi.
 *
 * Temuan yang ditutup:
 *   T-1  denda dihitung lewat hitung_telat/hitung_pulang_cepat/hitung_lembur,
 *        rumus yang sama persis dengan yang dipakai saat karyawan absen
 *   T-2  tidak ada lagi cabang if/else yang meninggalkan variabel tak
 *        terdefinisi lalu menimpanya ke absen_log sebagai string kosong
 *   T-3  `overday` diterima dan disimpan
 *   S-7  blok edit_absen ganda yang satu di antaranya kosong sudah hilang
 *   S-8  batas Onday/Offday memakai satu konstanta (MAKS_ONDAY), bukan 4 di
 *        satu blok dan 5 di blok lain
 */

wajib_masuk(['Admin']);
csrf_wajib();

$aksi    = kirim('aksi');
$nip     = kirim('nip');
$periode = periode_sah(kirim('periode'));
$balik   = '?module=detail_absen&id=' . urlencode($nip) . '&periode=' . urlencode($periode);

/* Libur nasional dikirim untuk BANYAK karyawan (nip[]), jadi ditangani
   sebelum pemeriksaan satu karyawan di bawah. Dulu pemeriksaan itu selalu
   gagal ("Karyawan tidak ditemukan") sehingga fitur ini tidak pernah jalan. */
if ($aksi === 'libur_nasional') {
    $tanggal = kirim('tanggal');
    $ket     = kirim('keterangan');
    $daftar  = array_filter(array_map('strval', (array) ($_POST['nip'] ?? [])));

    if (!strtotime($tanggal) || !$daftar) {
        kabar('Pilih tanggal dan minimal satu karyawan.', 'gagal');
        pergi('?module=libur_nasional&periode=' . urlencode($periode));
    }

    $n = 0;
    foreach ($daftar as $x) {
        $ada = q1('SELECT id FROM absen_log WHERE id_karyawan = ? AND tanggal = ? LIMIT 1', [$x, $tanggal]);
        if ($ada) {
            qubah("UPDATE absen_log SET keterangan = 'LN' WHERE id = ?", [(int) $ada['id']]);
        } else {
            qubah(
                "INSERT INTO absen_log
                   (id_karyawan, periode, tanggal, absen_masuk, absen_keluar, terlambat,
                    pulang_cepat, lembur, keterangan, lembur_libur, foto_masuk, foto_keluar,
                    lokasi_masuk, lokasi_keluar, nominal_terlambat, nominal_cepat, nominal_lembur)
                 VALUES (?,?,?, '','','0','0','0','LN','0','','','','','0','0','0')",
                [$x, date('m-Y', strtotime($tanggal)), $tanggal]
            );
        }
        $n++;
    }

    if (!q1('SELECT id FROM libur WHERE tanggal = ? LIMIT 1', [$tanggal])) {
        qubah('INSERT INTO libur (tanggal, bulan, keterangan) VALUES (?, ?, ?)',
              [$tanggal, date('m-Y', strtotime($tanggal)), $ket]);
    }

    catat_jejak('libur_nasional', $tanggal);
    kabar('Libur Nasional ' . tgl($tanggal, 'sedang') . ' ditandai untuk ' . $n . ' karyawan.', 'sukses');
    pergi('?module=libur_nasional&periode=' . urlencode($periode));
}


$karyawan = q1('SELECT nip, nama FROM karyawan WHERE nip = ? LIMIT 1', [$nip]);
if (!$karyawan) {
    kabar('Karyawan tidak ditemukan.', 'gagal');
    pergi('?module=absen&periode=' . urlencode($periode));
}

// ============================================================================
// A. Simpan rekap bulanan
// ============================================================================

if ($aksi === 'simpan_rekap') {
    $kolom = [
        'hadir', 'sakit', 'izin', 'cuti', 'mangkir', 'overday', 'libur_nasional',
        'total_on_day', 'total_off_day', 'jumlah_target',
        'nominal_terlambat', 'nominal_pulang_cepat', 'nominal_overtime',
    ];

    $nilai = [];
    foreach ($kolom as $k) {
        // Wajib ada. Kalau satu saja hilang, lebih baik menolak daripada
        // menyimpan nol diam-diam seperti perilaku lama.
        if (!isset($_POST[$k])) {
            kabar('Data rekap tidak lengkap (kolom ' . $k . ' hilang). Muat ulang halaman lalu coba lagi.', 'gagal');
            pergi($balik);
        }
        $nilai[$k] = (string) max(0, (int) $_POST[$k]);
    }

    $set  = implode(', ', array_map(fn($k) => "`$k` = ?", $kolom));
    $daf  = implode(', ', array_map(fn($k) => "`$k`", $kolom));
    $tny  = rtrim(str_repeat('?,', count($kolom)), ',');
    $vals = array_values($nilai);

    /* Kolom jejak baru ada setelah migrasi. Tanpa penjagaan ini, menyimpan
       rekap berhenti dengan "Unknown column 'dihitung_pada'". */
    $jejak = kolom_ada('absen_rekap', 'dihitung_pada');

    /* ON DUPLICATE KEY hanya aktif bila UNIQUE (id_karyawan, periode) sudah
       dipasang migrasi. Selama belum, periksa manual supaya tidak menumpuk
       baris rekap ganda untuk periode yang sama. */
    $ada = q1('SELECT id FROM absen_rekap WHERE id_karyawan = ? AND periode = ? LIMIT 1',
              [$nip, $periode]);

    if ($ada) {
        $sql = "UPDATE absen_rekap SET $set"
             . ($jejak ? ", dihitung_pada = NOW(), dihitung_oleh = ?" : '')
             . " WHERE id = ?";
        $arg = $jejak
             ? array_merge($vals, [$_SESSION['username'], (int) $ada['id']])
             : array_merge($vals, [(int) $ada['id']]);
        qubah($sql, $arg);
    } else {
        $sql = "INSERT INTO absen_rekap (id_karyawan, periode, $daf"
             . ($jejak ? ", dihitung_pada, dihitung_oleh" : '')
             . ") VALUES (?, ?, $tny" . ($jejak ? ", NOW(), ?" : '') . ")";
        $arg = $jejak
             ? array_merge([$nip, $periode], $vals, [$_SESSION['username']])
             : array_merge([$nip, $periode], $vals);
        qubah($sql, $arg);
    }

    catat_jejak('absen_rekap_simpan', $nip);
    kabar('Rekap ' . $karyawan['nama'] . ' periode ' . nama_periode($periode) . ' tersimpan.', 'sukses');
    pergi('?module=penggajian&periode=' . urlencode($periode) . '&sorot=' . urlencode($nip));
}

// ============================================================================
// B. Tambah atau ubah satu hari absensi
// ============================================================================

if ($aksi === 'simpan_absen') {
    $id      = angka('id');
    $tanggal = kirim('tanggal');
    $masuk   = substr(kirim('absen_masuk'), 0, 5);
    $keluar  = substr(kirim('absen_keluar'), 0, 5);
    $ket     = kirim('keterangan');

    if (!strtotime($tanggal)) {
        kabar('Tanggal tidak sah.', 'gagal');
        pergi($balik);
    }
    $tanggal = date('Y-m-d', strtotime($tanggal));
    /* Periode selalu mengikuti tanggal, bukan periode halaman yang sedang
       dibuka — tanggal 2 Sep yang diisi dari halaman Agustus dulu tercatat
       di periode Agustus dan ikut rekap bulan yang salah. */
    $periode = date('m-Y', strtotime($tanggal));
    $boleh_ket = ['', 'Hadir', 'Proses', 'Hadir Sebagian', 'Mangkir', 'Sakit', 'Izin', 'Cuti',
                  'Offday', 'Onday', 'LN', 'Overday'];
    if (!in_array($ket, $boleh_ket, true)) {
        kabar('Keterangan "' . $ket . '" tidak dikenal.', 'gagal');
        pergi($balik);
    }

    $divisi = aturan_divisi($nip);
    if (!$divisi) {
        kabar('Divisi karyawan ini belum punya pengaturan jam kerja.', 'gagal');
        pergi($balik);
    }

    // --- Batas Onday dan Offday, satu aturan untuk keduanya ------------------
    /* Baris yang SUDAH Onday/Offday (mis. mengubah jam, atau Offday → Onday)
       tidak menambah jumlah, jadi tidak perlu dicek. Dulu bulan dengan 5 hari
       Off day (paket off day bisa 5 hari) membuat admin tidak bisa mengubah
       satu pun baris Off day/On day di bulan itu. */
    $ket_lama = $id ? (string) qval('SELECT keterangan FROM absen_log WHERE id = ? LIMIT 1', [$id], '') : '';
    if (($ket === 'Onday' || $ket === 'Offday') && !in_array($ket_lama, ['Onday', 'Offday'], true)) {
        $terpakai = (int) qval(
            "SELECT COUNT(*) FROM absen_log
              WHERE id_karyawan = ? AND periode = ?
                AND keterangan IN ('Onday','Offday') AND id <> ?",
            [$nip, $periode, $id], 0
        );
        if ($terpakai >= MAKS_ONDAY) {
            kabar('Batas ' . MAKS_ONDAY . ' hari On day dan Off day per periode sudah tercapai.', 'gagal');
            pergi($balik);
        }
    }

    // --- Hitungan: satu sumber rumus ----------------------------------------
    $telat  = $masuk  ? hitung_telat($masuk, $divisi)          : ['menit' => 0, 'nominal' => 0];
    $cepat  = $keluar ? hitung_pulang_cepat($keluar, $divisi)  : ['menit' => 0, 'nominal' => 0];
    $lembur = $keluar ? hitung_lembur($keluar, $divisi, $masuk) : ['menit' => 0, 'nominal' => 0];

    // Hari berketerangan khusus tidak dikenai denda maupun upah lembur.
    if (in_array($ket, ['Offday', 'LN', 'Cuti', 'Izin', 'Sakit', 'Mangkir'], true)) {
        $telat = $cepat = $lembur = ['menit' => 0, 'nominal' => 0];
    }

    if ($ket === '') {
        $ket = $keluar ? 'Hadir' : ($masuk ? 'Proses' : 'Mangkir');
    }

    $data = [
        $periode, $tanggal, $masuk, (string) $telat['menit'], (string) $telat['nominal'],
        $keluar, (string) $cepat['menit'], (string) $cepat['nominal'],
        (string) $lembur['menit'], (string) $lembur['nominal'], $ket,
    ];

    if ($id) {
        qubah(
            'UPDATE absen_log SET
                periode = ?, tanggal = ?, absen_masuk = ?, terlambat = ?, nominal_terlambat = ?,
                absen_keluar = ?, pulang_cepat = ?, nominal_cepat = ?,
                lembur = ?, nominal_lembur = ?, keterangan = ?
              WHERE id = ? AND id_karyawan = ?',
            array_merge($data, [$id, $nip])
        );
        catat_jejak('absen_ubah', $nip);
        kabar('Absensi ' . tgl($tanggal, 'sedang') . ' diperbarui.', 'sukses');
    } else {
        try {
            qubah(
                'INSERT INTO absen_log
                   (id_karyawan, periode, tanggal, absen_masuk, terlambat, nominal_terlambat,
                    absen_keluar, pulang_cepat, nominal_cepat, lembur, nominal_lembur, keterangan,
                    lembur_libur, foto_masuk, foto_keluar, lokasi_masuk, lokasi_keluar)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?, "0","","","","")',
                array_merge([$nip], $data)
            );
            catat_jejak('absen_tambah', $nip);
            kabar('Absensi ' . tgl($tanggal, 'sedang') . ' ditambahkan.', 'sukses');
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() === 1062) {
                kabar('Tanggal ' . tgl($tanggal, 'sedang') . ' sudah punya catatan absensi. Ubah catatan itu.', 'gagal');
            } else {
                throw $e;
            }
        }
    }

    pergi($balik);
}

// ============================================================================
// C. Tandai libur nasional untuk banyak karyawan sekaligus
// ============================================================================

kabar('Aksi tidak dikenal.', 'gagal');
pergi($balik);
