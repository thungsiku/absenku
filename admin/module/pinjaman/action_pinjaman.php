<?php
/**
 * admin/module/pinjaman/action_pinjaman.php — tambah, ubah, bayar, dan
 * setujui/tolak pengajuan pinjaman.
 *
 * Semua aksi bekerja pada SATU pinjaman tertentu lewat id_pinjaman, bukan
 * pada "pinjaman milik karyawan X" seperti versi lama yang hanya bisa
 * menangani satu pinjaman per orang.
 */

wajib_masuk(['Admin']);
csrf_wajib();

$aksi = kirim('aksi');
$nip  = kirim('nip');

function angka_bersih($v): int {
    return (int) preg_replace('/[^0-9]/', '', (string) $v);
}

function mode_sah($v): string {
    return in_array($v, ['Otomatis', 'Tunda', 'Manual'], true) ? $v : 'Otomatis';
}

pinjaman_ajuan_pastikan();

// ---------------------------------------------------------------- tambah ---

if ($aksi === 'tambah') {
    $nominal = angka_bersih(kirim('nominal'));
    $tanggal = kirim('tanggal') ?: date('Y-m-d');
    $mode    = mode_sah(kirim('mode_potong'));
    $cicilan = angka_bersih(kirim('cicilan_bulanan'));
    $judul   = trim(kirim('judul'));
    $catatan = trim(kirim('catatan'));

    if ($nominal <= 0 || !$nip) {
        kabar('Nominal dan karyawan wajib diisi.', 'gagal');
        pergi('?module=tambah_pinjaman' . ($nip ? '&nip=' . urlencode($nip) : ''));
    }
    if ($judul === '') {
        kabar('Judul pinjaman wajib diisi supaya mudah dibedakan dari pinjaman lain.', 'gagal');
        pergi('?module=tambah_pinjaman&nip=' . urlencode($nip));
    }

    $id = pinjaman_catat($nip, $nominal, $tanggal, $mode, $cicilan, $judul, $catatan);

    catat_jejak('pinjaman_buat', $nip, 'pinjaman#' . $id);
    kabar('Pinjaman "' . $judul . '" dicatat.', 'sukses');
    pergi('?module=detail_pinjaman&id=' . urlencode($nip));
}

// ------------------------------------------------------------------ ubah ---

if ($aksi === 'ubah_pinjaman') {
    $id = (int) kirim('id_pinjaman');
    $p  = pinjaman_satu($id);
    if (!$p) {
        kabar('Pinjaman tidak ditemukan.', 'gagal');
        pergi('?module=pinjaman');
    }

    $judul   = trim(kirim('judul'));
    $cicilan = angka_bersih(kirim('cicilan_bulanan'));
    $mode    = mode_sah(kirim('mode_potong'));

    if ($judul === '') $judul = $p['judul'];

    qubah(
        'UPDATE pinjaman SET judul = ?, cicilan_bulanan = ?, mode_potong = ? WHERE id = ?',
        [$judul, $cicilan, $mode, $id]
    );

    catat_jejak('pinjaman_ubah', (string) $p['id_karyawan'], 'pinjaman#' . $id);
    kabar('Pinjaman diperbarui.', 'sukses');
    pergi('?module=detail_pinjaman&id=' . urlencode((string) $p['id_karyawan']));
}

// ----------------------------------------------------------------- bayar ---

if ($aksi === 'bayar') {
    $id      = (int) kirim('id_pinjaman');
    $nominal = angka_bersih(kirim('nominal'));
    $tanggal = kirim('tanggal') ?: date('Y-m-d');
    $ket     = trim(kirim('keterangan'));

    $p = pinjaman_satu($id);
    if (!$p) {
        kabar('Pinjaman tidak ditemukan.', 'gagal');
        pergi('?module=pinjaman');
    }

    $sisa = max(0, (int) $p['sisa']);
    if ($sisa <= 0) {
        kabar('Pinjaman ini sudah lunas.', 'gagal');
        pergi('?module=detail_pinjaman&id=' . urlencode((string) $p['id_karyawan']));
    }

    /* Pembayaran tidak boleh melebihi sisa — kelebihan bayar akan membuat
       sisa menjadi negatif dan merusak total di halaman daftar. */
    $bayar = min(max(0, $nominal), $sisa);
    if ($bayar <= 0) {
        kabar('Nominal pembayaran tidak sah.', 'gagal');
        pergi('?module=bayar_pinjaman&id_pinjaman=' . $id);
    }

    $ke = 1 + pinjaman_cicilan_ke((int) $p['terbayar'], (int) $p['cicilan_bulanan']);

    qubah(
        "INSERT INTO pinjaman_trx
           (id_pinjaman, id_karyawan, tanggal, periode, jenis, nominal, keterangan, cicilan_ke)
         VALUES (?, ?, ?, ?, 'Bayar', ?, ?, ?)",
        [$id, $p['id_karyawan'], $tanggal, date('m-Y', strtotime($tanggal) ?: time()),
         $bayar, $ket, $ke]
    );

    if ($sisa - $bayar <= 0) {
        qubah("UPDATE pinjaman SET status = 'Lunas' WHERE id = ?", [$id]);
        // Jika pinjaman ini lunas, aktifkan antrean Tunda berikutnya otomatis.
        // Potongan gaji pinjaman berikutnya dimulai pada payroll selanjutnya.
        pinjaman_aktifkan_berikutnya((string) $p['id_karyawan']);
    }

    catat_jejak('pinjaman_bayar', (string) $p['id_karyawan'], 'pinjaman#' . $id);
    kabar('Pembayaran dicatat. Sisa Rp ' . rp($sisa - $bayar) . '.', 'sukses');
    pergi('?module=detail_pinjaman&id=' . urlencode((string) $p['id_karyawan']));
}

// --------------------------------------------------------- ajuan karyawan ---

if ($aksi === 'setujui_ajuan') {
    $id = (int) kirim('id_ajuan');

    $ajuan = q1("SELECT * FROM pinjaman_ajuan WHERE id = ? AND status = 'Pending' LIMIT 1", [$id]);
    if (!$ajuan) {
        kabar('Pengajuan tidak ditemukan atau sudah diproses.', 'gagal');
        pergi('?module=pinjaman');
    }

    /* Angka final ditetapkan admin di sini. Yang dikirim karyawan hanya
       usulan, jadi nilai dari formulir inilah yang dipakai. */
    $nip_a   = (string) $ajuan['id_karyawan'];
    $nominal = angka_bersih(kirim('nominal')) ?: (int) $ajuan['nominal'];
    $cicilan = angka_bersih(kirim('cicilan_bulanan'));
    $mode    = mode_sah(kirim('mode_potong'));
    $tanggal = kirim('tanggal') ?: date('Y-m-d');
    $judul   = trim(kirim('judul'));
    if ($judul === '') $judul = trim((string) ($ajuan['judul'] ?? ''));
    if ($judul === '') $judul = trim((string) $ajuan['keterangan']);
    if ($judul === '') $judul = 'Pengajuan karyawan';

    $id_p = pinjaman_catat($nip_a, $nominal, $tanggal, $mode, $cicilan, $judul,
                           'Dari pengajuan karyawan #' . $id);

    qubah(
        "UPDATE pinjaman_ajuan SET status = 'Disetujui', diproses = NOW(), diproses_oleh = ?
          WHERE id = ?",
        [(string) ($_SESSION['username'] ?? 'admin'), $id]
    );

    catat_jejak('pinjaman_setujui_ajuan', $nip_a, 'ajuan#' . $id . ' pinjaman#' . $id_p);
    wa_kabar_hasil('P', $id, true, (string) ($_SESSION['nama'] ?? $_SESSION['username'] ?? 'Admin'), [
        'Disetujui sebesar' => 'Rp ' . rp($nominal),
        'Cicilan'           => $cicilan > 0 ? 'Rp ' . rp($cicilan) . '/bulan (' . $mode . ')' : '',
    ]);
    kabar('Pengajuan disetujui dan dicatat sebagai pinjaman.', 'sukses');
    pergi('?module=detail_pinjaman&id=' . urlencode($nip_a));
}

if ($aksi === 'tolak_ajuan') {
    $id = (int) kirim('id_ajuan');
    $ajuan = q1("SELECT * FROM pinjaman_ajuan WHERE id = ? AND status = 'Pending' LIMIT 1", [$id]);
    if (!$ajuan) {
        kabar('Pengajuan tidak ditemukan atau sudah diproses.', 'gagal');
        pergi('?module=pinjaman');
    }
    qubah(
        "UPDATE pinjaman_ajuan SET status = 'Ditolak', diproses = NOW(), diproses_oleh = ?
          WHERE id = ?",
        [(string) ($_SESSION['username'] ?? 'admin'), $id]
    );
    catat_jejak('pinjaman_tolak_ajuan', (string) $ajuan['id_karyawan'], 'ajuan#' . $id);
    wa_kabar_hasil('P', $id, false, (string) ($_SESSION['nama'] ?? $_SESSION['username'] ?? 'Admin'));
    kabar('Pengajuan pinjaman ditolak.', 'awas');
    pergi('?module=pinjaman');
}

kabar('Aksi tidak dikenal.', 'gagal');
pergi('?module=pinjaman');
