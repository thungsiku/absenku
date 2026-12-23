<?php
/**
 * webhook.php — endpoint balasan WhatsApp (Starsender / gateway).
 *
 * Admin membalas pesan dengan perintah + ID, contoh:
 *   setuju123 / tolak123          → target
 *   setujuizin47 / tolaksakit12   → cuti/izin/sakit
 *   onday5 / xonday5              → on day setuju / tolak
 *
 * Gateway WA harus mengirim POST JSON: { "message": "setuju123" }
 * Token API dari heysoyam.api_whatsapp (Authorization Starsender).
 */

declare(strict_types=1);

require_once __DIR__ . '/core/bootstrap.php';
require_once __DIR__ . '/core/helpers.php';

date_default_timezone_set(defined('TZ') ? TZ : 'Asia/Jakarta');

$logFile = __DIR__ . '/webhook_log.txt';

function webhook_log(string $msg): void
{
    global $logFile;
    @file_put_contents($logFile, '[' . date('d-m-Y H:i:s') . '] ' . $msg . "\n", FILE_APPEND);
}

/** Kirim teks via Starsender (wrapper lokal). */
function webhook_kirim_wa(string $nomor, string $isi): void
{
    global $api_whatsapp;
    $ok = kirim_whatsapp($nomor, $isi);
    webhook_log(($ok ? 'WA OK' : 'WA FAIL') . ' → ' . wa_nomor($nomor));
}

function webhook_kirim_teks_foto(string $nomor, string $isi, string $fotoUrl = ''): void
{
    webhook_kirim_wa($nomor, $isi);
    if ($fotoUrl !== '') {
        kirim_whatsapp_image($nomor, $fotoUrl);
    }
}

function ambil_id_pesan(string $msg): string
{
    $id = preg_replace('/\D+/', '', $msg);
    return $id === '' ? '' : $id;
}

/* ---------- TARGET ---------- */
function proses_setuju_target(int $id): void
{
    global $website, $api_whatsapp, $telp_pemilik;

    $d = q1('SELECT * FROM target WHERE id = ? LIMIT 1', [$id]);
    if (!$d) {
        webhook_log("ID SETUJU TARGET NOT FOUND: $id");
        return;
    }

    $kar = q1('SELECT * FROM karyawan WHERE nip = ? LIMIT 1', [$d['nip']]);
    $gaji = q1('SELECT gapok FROM gaji_master WHERE id_karyawan = ? LIMIT 1', [$d['nip']]);
    $nom = $gaji ? (int) $gaji['gapok'] : 0;
    $now = date('Y-m-d');

    qubah(
        "UPDATE target SET status = 'Disetujui', nominal = ?, aprove = ?, modif = ? WHERE id = ?",
        [(string) $nom, (string) $telp_pemilik, $now, $id]
    );

    $foto = '';
    if (!empty($d['bukti']) && !empty($website)) {
        $foto = rtrim((string) $website, '/') . '/dist/img/' . ltrim((string) $d['bukti'], '/');
    }
    $tglF = date('d-m-Y', strtotime((string) $d['tanggal']));
    $nama = (string) ($kar['nama'] ?? $d['nip']);
    $telp = (string) ($kar['telp'] ?? '');

    $txtKar = "*Informasi Otomatis*\n\nPengajuan target tanggal $tglF telah *DISETUJUI*.\n\nNominal: *Rp " . rp($nom) . '*';
    if ($telp !== '') webhook_kirim_teks_foto($telp, $txtKar, $foto);

    $txtBos = "*Informasi Otomatis*\n\nTarget a/n $nama tanggal $tglF *BERHASIL DISETUJUI*.\n\nNominal: *Rp " . rp($nom) . '*';
    if (!empty($telp_pemilik)) webhook_kirim_wa((string) $telp_pemilik, $txtBos);

    webhook_log("TARGET ID $id disetujui. Nominal: $nom");
}

function proses_tolak_target(int $id): void
{
    global $website, $telp_pemilik;

    $d = q1('SELECT * FROM target WHERE id = ? LIMIT 1', [$id]);
    if (!$d) {
        webhook_log("ID TOLAK TARGET NOT FOUND: $id");
        return;
    }

    $kar = q1('SELECT * FROM karyawan WHERE nip = ? LIMIT 1', [$d['nip']]);
    $now = date('Y-m-d');

    qubah(
        "UPDATE target SET status = 'Ditolak', nominal = '0', aprove = ?, modif = ? WHERE id = ?",
        [(string) $telp_pemilik, $now, $id]
    );

    $foto = '';
    if (!empty($d['bukti']) && !empty($website)) {
        $foto = rtrim((string) $website, '/') . '/dist/img/' . ltrim((string) $d['bukti'], '/');
    }
    $tglF = date('d-m-Y', strtotime((string) $d['tanggal']));
    $nama = (string) ($kar['nama'] ?? $d['nip']);
    $telp = (string) ($kar['telp'] ?? '');

    if ($telp !== '') {
        webhook_kirim_teks_foto($telp, "*Informasi Otomatis*\n\nPengajuan target tanggal $tglF telah *DITOLAK*.", $foto);
    }
    if (!empty($telp_pemilik)) {
        webhook_kirim_wa((string) $telp_pemilik, "*Informasi Otomatis*\n\nTarget a/n $nama tanggal $tglF *DITOLAK*.");
    }
    webhook_log("TARGET ID $id ditolak.");
}

/* ---------- ONDAY ---------- */
function proses_onday(int $id): void
{
    global $telp_pemilik;

    $d = q1('SELECT * FROM onday_temp WHERE id = ? LIMIT 1', [$id]);
    if (!$d) {
        webhook_log("ONDAY ID NOT FOUND: $id");
        return;
    }

    qubah("UPDATE onday_temp SET status = 'Setuju' WHERE id = ?", [$id]);
    $kar = q1('SELECT * FROM karyawan WHERE nip = ? LIMIT 1', [$d['id_karyawan']]);
    qubah(
        "UPDATE absen_log SET keterangan = 'Onday' WHERE id_karyawan = ? AND tanggal = ?",
        [$d['id_karyawan'], $d['tanggal']]
    );

    $nama = (string) ($kar['nama'] ?? $d['id_karyawan']);
    $telp = (string) ($kar['telp'] ?? '');
    $tgl  = (string) $d['tanggal'];

    if ($telp !== '') {
        webhook_kirim_wa($telp, "*Informasi Otomatis*\n\nPengajuan onday tanggal $tgl telah *DISETUJUI*.");
    }
    if (!empty($telp_pemilik)) {
        webhook_kirim_wa((string) $telp_pemilik, "*Informasi Otomatis*\n\nOnday a/n $nama tanggal $tgl *BERHASIL DISETUJUI*.");
    }
}

function proses_xonday(int $id): void
{
    global $telp_pemilik;

    $d = q1('SELECT * FROM onday_temp WHERE id = ? LIMIT 1', [$id]);
    if (!$d) {
        webhook_log("XONDAY ID NOT FOUND: $id");
        return;
    }

    qubah("UPDATE onday_temp SET status = 'Ditolak' WHERE id = ?", [$id]);
    $kar = q1('SELECT * FROM karyawan WHERE nip = ? LIMIT 1', [$d['id_karyawan']]);
    $nama = (string) ($kar['nama'] ?? $d['id_karyawan']);
    $telp = (string) ($kar['telp'] ?? '');
    $tgl  = (string) $d['tanggal'];

    if ($telp !== '') {
        webhook_kirim_wa($telp, "*Informasi Otomatis*\n\nPengajuan onday tanggal $tgl telah *DITOLAK*.");
    }
    if (!empty($telp_pemilik)) {
        webhook_kirim_wa((string) $telp_pemilik, "*Informasi Otomatis*\n\nOnday a/n $nama tanggal $tgl *BERHASIL DITOLAK*.");
    }
}

/* ---------- CUTI / IZIN / SAKIT ---------- */
function proses_setuju_cuti(int $id): void
{
    global $telp_pemilik;

    $d = q1('SELECT * FROM permohonan_cuti WHERE id = ? LIMIT 1', [$id]);
    if (!$d) return;

    $user = (string) $d['id_karyawan'];
    $awal = (string) $d['tgl_mulai'];
    $akhir = (string) $d['tgl_selesai'];
    $jenis = (string) $d['jenis_pengajuan'];

    $kar = q1(
        'SELECT nip, nama, telp FROM karyawan WHERE nip = ? OR username = ? LIMIT 1',
        [$user, $user]
    );
    $nip_final = (string) ($kar['nip'] ?? $user);
    $nama = (string) ($kar['nama'] ?? $user);
    $hp = (string) ($kar['telp'] ?? '');

    qubah(
        "UPDATE permohonan_cuti SET status = 'Diterima'
          WHERE id_karyawan = ? AND tgl_mulai = ? AND tgl_selesai = ?",
        [$user, $awal, $akhir]
    );

    try {
        $begin = new DateTimeImmutable($awal);
        $end   = (new DateTimeImmutable($akhir))->modify('+1 day');
        foreach (new DatePeriod($begin, new DateInterval('P1D'), $end) as $dt) {
            $t = $dt->format('Y-m-d');
            $p = $dt->format('m-Y');
            $ada = q1(
                'SELECT id FROM absen_log WHERE id_karyawan = ? AND tanggal = ? LIMIT 1',
                [$nip_final, $t]
            );
            if ($ada) {
                qubah(
                    'UPDATE absen_log SET keterangan = ? WHERE id_karyawan = ? AND tanggal = ?',
                    [$jenis, $nip_final, $t]
                );
            } else {
                qubah(
                    "INSERT INTO absen_log
                        (id_karyawan, periode, tanggal, keterangan, nominal_terlambat, nominal_cepat, nominal_lembur)
                     VALUES (?,?,?,?, '0','0','0')",
                    [$nip_final, $p, $t, $jenis]
                );
            }
        }
    } catch (Throwable $e) {
        webhook_log('CUTI absen_log: ' . $e->getMessage());
    }

    $tglF = date('d/m/Y', strtotime($awal)) . ' s/d ' . date('d/m/Y', strtotime($akhir));
    if (!empty($telp_pemilik)) {
        webhook_kirim_wa(
            (string) $telp_pemilik,
            "✅ *BERHASIL DISETUJUI*\n\nNama: *$nama*\nJenis: $jenis\nPeriode: $tglF\nStatus: *Diterima*"
        );
    }
    if ($hp !== '') {
        webhook_kirim_wa($hp, "Halo *$nama*,\n\nPengajuan *$jenis* Anda periode $tglF telah *DISETUJUI* oleh Admin.");
    }
}

function proses_tolak_cuti(int $id): void
{
    global $telp_pemilik;

    $d = q1('SELECT * FROM permohonan_cuti WHERE id = ? LIMIT 1', [$id]);
    if (!$d) return;

    $user = (string) $d['id_karyawan'];
    $awal = (string) $d['tgl_mulai'];
    $akhir = (string) $d['tgl_selesai'];
    $jenis = (string) $d['jenis_pengajuan'];

    $kar = q1(
        'SELECT nip, nama, telp FROM karyawan WHERE nip = ? OR username = ? LIMIT 1',
        [$user, $user]
    );
    $nip_asli = (string) ($kar['nip'] ?? $user);
    $nama = (string) ($kar['nama'] ?? $user);
    $hp = (string) ($kar['telp'] ?? '');

    qubah(
        "UPDATE permohonan_cuti SET status = 'Ditolak'
          WHERE id_karyawan = ? AND tgl_mulai = ? AND tgl_selesai = ?",
        [$user, $awal, $akhir]
    );
    qubah(
        "DELETE FROM absen_log
          WHERE id_karyawan = ? AND tanggal BETWEEN ? AND ? AND keterangan = ?",
        [$nip_asli, $awal, $akhir, $jenis]
    );

    $tglF = date('d/m/Y', strtotime($awal)) . ' s/d ' . date('d/m/Y', strtotime($akhir));
    if (!empty($telp_pemilik)) {
        webhook_kirim_wa(
            (string) $telp_pemilik,
            "❌ *PENGAJUAN DITOLAK*\n\nJenis: $jenis\nNama: *$nama*\nPeriode: $tglF\nStatus: *Ditolak*"
        );
    }
    if ($hp !== '') {
        webhook_kirim_wa($hp, "Halo *$nama*,\n\nMohon maaf, pengajuan *$jenis* Anda periode $tglF *DITOLAK* oleh Admin.");
    }
}

/* ========== ENTRY ========== */
$raw = file_get_contents('php://input') ?: '';

/* ---- WA Gateway Pro (wa.cyberweb.co.id) -------------------------------------
   Payload: {"event":"message.received","data":{"phone":"62…","message":"SETUJU C12",…}}
   Wajib bertanda tangan X-Signature (secret webhook diisi di Pengaturan
   aplikasi). Hanya nomor pimpinan yang boleh memutuskan. */
$wagp = json_decode($raw, true);
if (is_array($wagp) && isset($wagp['event'])) {
    if (!wa_hook_sah($raw)) {
        webhook_log('WAGP: tanda tangan tidak sah / secret belum diisi');
        wa_log_pastikan();
        $baru = (int) qval("SELECT COUNT(*) FROM wa_log WHERE ringkas = '⬅ Webhook dari aplikasi WA ditolak' AND waktu >= ?",
                           [date('Y-m-d H:i:s', strtotime('-10 minutes'))], 0);
        if ($baru === 0) wa_log_catat('', '⬅ Webhook dari aplikasi WA ditolak', false,
            'Secret webhook di aplikasi WA tidak sama dengan di Pengaturan aplikasi AbsenKu (atau masih kosong).');
        http_response_code(401);
        exit('BAD SIGNATURE');
    }
    $ev = (string) $wagp['event'];
    $d  = is_array($wagp['data'] ?? null) ? $wagp['data'] : [];
    if ($ev === 'test' || $ev === 'webhook.test' || $ev === 'ping') exit('OK');
    if ($ev !== 'message.received' || !empty($d['from_me'])) exit('OK');

    $dari  = (string) ($d['phone'] ?? '');
    $balas = wa_balasan_masuk($dari, (string) ($d['message'] ?? ''));
    if ($balas !== '') {
        webhook_log('WAGP ' . substr(wa_nomor($dari), -4) . ': ' . $balas);
        kirim_whatsapp($dari, $balas);
    }
    header('Content-Type: application/json');
    exit(json_encode(['ok' => true, 'handled' => $balas !== '']));
}

/* Format lama (Starsender) tidak bertanda tangan: siapa pun yang tahu URL ini
   bisa mengirim "setuju123". Saat WA Gateway Pro dipakai, jalur lama ditutup. */
if (wagp_aktif()) {
    http_response_code(403);
    exit('LEGACY DISABLED');
}

webhook_log('RAW INPUT: ' . $raw);

$data = json_decode($raw);
if (!$data || !isset($data->message)) {
    /* juga terima form-urlencoded message= */
    $msgAlt = $_POST['message'] ?? $_GET['message'] ?? '';
    if ($msgAlt === '') {
        webhook_log('INVALID JSON');
        http_response_code(400);
        exit('INVALID');
    }
    $data = (object) ['message' => $msgAlt];
}

$msg = strtolower(trim((string) $data->message));
webhook_log('MESSAGE: ' . $msg);

$msg_clean = strtolower(str_replace(' ', '', $msg));
$idStr = ambil_id_pesan($msg_clean);

if ($idStr === '') {
    webhook_log("TIDAK ADA ID PADA PESAN: $msg – SKIP");
    exit('OK');
}
$id = (int) $idStr;

if (preg_match('/(setuju|tolak)(izin|sakit|cuti)/', $msg_clean)) {
    if (str_contains($msg_clean, 'setuju')) {
        proses_setuju_cuti($id);
    } else {
        proses_tolak_cuti($id);
    }
} elseif (str_contains($msg_clean, 'setuju')) {
    proses_setuju_target($id);
} elseif (str_contains($msg_clean, 'tolak')) {
    proses_tolak_target($id);
} elseif (str_contains($msg_clean, 'xonday')) {
    proses_xonday($id);
} elseif (str_contains($msg_clean, 'onday')) {
    proses_onday($id);
} else {
    webhook_log("PERINTAH TIDAK DIKENALI: $msg");
}

echo 'OK';
