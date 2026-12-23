<?php
/**
 * karyawan/module/absen_log/simpan.php
 *
 * Satu penangan untuk absen masuk dan absen pulang, menggantikan action.php
 * dan action_keluar.php yang isinya 90% sama tetapi menghitung berbeda.
 *
 * Temuan yang ditutup di sini:
 *   K-3  berkas ini dulu hanya memuat koneksi.php — bisa dipanggil tanpa login
 *   K-4  id_karyawan, tanggal, dan jam dulu diambil dari $_POST; sekarang
 *        NIP dari sesi dan waktu dari jam server
 *   A-2  radius divisi kini divalidasi di server, bukan hanya di JavaScript
 *   A-3  absen masuk tidak bisa lagi menimpa catatan yang sudah ada
 *   A-4  absen pulang menolak bila belum ada absen masuk hari itu
 *   A-5  satuan lembur konsisten: kolom `lembur` berisi menit
 *   A-8  foto dibatasi ukuran dan diperiksa isinya, bukan nama berkasnya
 *   T-1  denda dihitung lewat hitung_telat() yang sama dengan sisi admin
 *   R-15 pengalihan memakai BASE, bukan '/absensi/' yang ditulis keras
 */

require_once __DIR__ . '/../../../core/bootstrap.php';

wajib_masuk(['Karyawan']);
csrf_wajib();

$arah = kirim('arah') === 'keluar' ? 'keluar' : 'masuk';

// --- 1. Identitas dan waktu: dari server, bukan dari perangkat ---------------

$nip     = nip();
$tanggal = date('Y-m-d');
$periode = date('m-Y');
$jam     = date('H:i');

if ($nip === '') {
    kabar('Akun Anda belum terhubung ke data karyawan. Hubungi pimpinan.', 'gagal');
    pergi(url('karyawan/?module=home'));
}

$divisi = aturan_divisi($nip);
if (!$divisi) {
    kabar('Divisi Anda belum punya pengaturan jam kerja. Hubungi pimpinan.', 'gagal');
    pergi(url('karyawan/?module=home'));
}

// --- 2. Lokasi: divalidasi di server ----------------------------------------

$lat = (float) kirim('lat');
$lon = (float) kirim('long');

if (!$lat || !$lon) {
    kabar('Lokasi belum terbaca. Aktifkan GPS lalu coba lagi.', 'gagal');
    pergi(url('karyawan/?module=home'));
}

$radius = (float) ($divisi['radius'] ?: 250);
$jarak  = jarak_meter($lat, $lon, (float) $divisi['lat'], (float) $divisi['lon']);

if ($jarak > $radius) {
    kabar(
        'Anda berada ' . round($jarak) . ' m dari lokasi ' . $divisi['nama_divisi']
        . '. Absen hanya bisa dilakukan dalam radius ' . round($radius) . ' m.',
        'gagal'
    );
    pergi(url('karyawan/?module=home'));
}

$lokasi = round($lat, 6) . ',' . round($lon, 6);

// --- 3. Foto ----------------------------------------------------------------

$foto = simpan_foto_kamera(
    (string) ($_POST['image'] ?? ''),
    __DIR__ . '/upload',
    $arah === 'masuk' ? 'in' : 'out'
);

if (!$foto) {
    kabar('Foto tidak terbaca. Ulangi pengambilan foto.', 'gagal');
    pergi(url('karyawan/?module=absen_kamera&arah=' . $arah));
}

// --- 4. Catatan hari ini ----------------------------------------------------

$log = q1(
    'SELECT * FROM absen_log WHERE id_karyawan = ? AND tanggal = ? LIMIT 1',
    [$nip, $tanggal]
);

$terkunci = ['Offday' => 'Hari ini jadwal libur Anda.',
             'LN'     => 'Hari ini libur nasional.',
             'Cuti'   => 'Hari ini Anda tercatat cuti.',
             'Izin'   => 'Hari ini Anda tercatat izin.',
             'Sakit'  => 'Hari ini Anda tercatat sakit.'];

if ($log && isset($terkunci[$log['keterangan']])) {
    kabar($terkunci[$log['keterangan']] . ' Absen tidak diperlukan.', 'awas');
    pergi(url('karyawan/?module=home'));
}

// ============================================================================
// ABSEN MASUK
// ============================================================================

if ($arah === 'masuk') {

    if ($log && $log['absen_masuk'] !== '') {
        kabar('Anda sudah absen masuk pukul ' . jam($log['absen_masuk']) . ' hari ini.', 'awas');
        pergi(url('karyawan/?module=home'));
    }

    $telat = hitung_telat($jam, $divisi);
    $ket   = ($log && $log['keterangan'] === 'Onday') ? 'Onday' : 'Proses';

    if ($log) {
        qubah(
            'UPDATE absen_log
                SET absen_masuk = ?, terlambat = ?, nominal_terlambat = ?,
                    foto_masuk = ?, lokasi_masuk = ?, keterangan = ?, periode = ?
              WHERE id = ?',
            [$jam, (string) $telat['menit'], (string) $telat['nominal'],
             $foto, $lokasi, $ket, $periode, (int) $log['id']]
        );
    } else {
        // UNIQUE (id_karyawan, tanggal) di basis data menahan klik ganda.
        try {
            qubah(
                'INSERT INTO absen_log
                   (id_karyawan, periode, tanggal, absen_masuk, terlambat, nominal_terlambat,
                    foto_masuk, lokasi_masuk, keterangan,
                    absen_keluar, pulang_cepat, lembur, lembur_libur,
                    foto_keluar, lokasi_keluar, nominal_cepat, nominal_lembur)
                 VALUES (?,?,?,?,?,?,?,?,?, "", "0", "0", "0", "", "", "0", "0")',
                [$nip, $periode, $tanggal, $jam, (string) $telat['menit'],
                 (string) $telat['nominal'], $foto, $lokasi, 'Proses']
            );
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() === 1062) {
                kabar('Absen masuk Anda sudah tercatat.', 'awas');
                pergi(url('karyawan/?module=home'));
            }
            throw $e;
        }
    }

    $pesan = 'Absen masuk tercatat pukul ' . $jam . '.';
    if ($telat['menit'] > 0) {
        $pesan .= ' Terlambat ' . $telat['menit'] . ' menit, potongan Rp '
                . rp($telat['nominal']) . '.';
    }
    catat_jejak('absen_masuk', $nip, $pesan);
    kabar($pesan, $telat['menit'] > 0 ? 'awas' : 'sukses');
    pergi(url('karyawan/?module=home'));
}

// ============================================================================
// ABSEN PULANG
// ============================================================================

if (!$log || $log['absen_masuk'] === '') {
    kabar('Belum ada absen masuk hari ini, jadi absen pulang tidak bisa dicatat.', 'gagal');
    pergi(url('karyawan/?module=home'));
}

if ($log['absen_keluar'] !== '') {
    kabar('Anda sudah absen pulang pukul ' . jam($log['absen_keluar']) . ' hari ini.', 'awas');
    pergi(url('karyawan/?module=home'));
}

$cepat  = hitung_pulang_cepat($jam, $divisi);
$lembur = hitung_lembur($jam, $divisi, (string) $log['absen_masuk']);
$ket    = $log['keterangan'] === 'Onday' ? 'Onday' : 'Hadir';

qubah(
    'UPDATE absen_log
        SET absen_keluar = ?, foto_keluar = ?, lokasi_keluar = ?,
            pulang_cepat = ?, nominal_cepat = ?,
            lembur = ?, nominal_lembur = ?, keterangan = ?
      WHERE id = ?',
    [$jam, $foto, $lokasi,
     (string) $cepat['menit'],  (string) $cepat['nominal'],
     (string) $lembur['menit'], (string) $lembur['nominal'],
     $ket, (int) $log['id']]
);

$pesan = 'Absen pulang tercatat pukul ' . $jam . '.';
if ($cepat['menit'] > 0) {
    $pesan .= ' Pulang cepat ' . $cepat['menit'] . ' menit, potongan Rp ' . rp($cepat['nominal']) . '.';
}
if ($lembur['menit'] > 0) {
    $pesan .= ' Lembur ' . floor($lembur['menit'] / 60) . ' jam ' . ($lembur['menit'] % 60)
            . ' menit, upah Rp ' . rp($lembur['nominal']) . '.';
}

catat_jejak('absen_pulang', $nip, $pesan);
kabar($pesan, $cepat['menit'] > 0 ? 'awas' : 'sukses');
pergi(url('karyawan/?module=home'));
