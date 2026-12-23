<?php
/**
 * karyawan/module/target/action_target.php — simpan pengajuan target.
 *
 * Temuan yang ditutup:
 *   K-2  bukti lewat simpan_unggahan(); versi lama hanya memeriksa ekstensi
 *        dari nama berkas yang dikirim klien, dan menamai berkas dengan
 *        rand(1,999) sehingga tabrakan nama sangat mungkin terjadi
 *   K-6  query berparameter
 *   +    notifikasi WhatsApp tidak lagi menghentikan penyimpanan bila gagal
 */

wajib_masuk(['Karyawan']);
csrf_wajib();

$nip     = nip();
$periode = periode_sah(kirim('periode'));
$tanggal = kirim('tanggal');
$ket     = kirim('keterangan');
$balik   = '?module=target&periode=' . urlencode($periode);

if (!strtotime($tanggal)) {
    kabar('Tanggal tidak sah.', 'gagal');
    pergi('?module=tambah_target&periode=' . urlencode($periode));
}
if (date('m-Y', strtotime($tanggal)) !== $periode) {
    kabar('Tanggal harus berada di dalam periode ' . nama_periode($periode) . '.', 'gagal');
    pergi('?module=tambah_target&periode=' . urlencode($periode));
}

[$ok, $hasil] = simpan_unggahan($_FILES['bukti'] ?? [], dirname(__DIR__, 3) . '/dist/img', 'tg');
if (!$ok) {
    kabar($hasil, 'gagal');
    pergi('?module=tambah_target&periode=' . urlencode($periode));
}

qubah(
    "INSERT INTO target (nip, bulan, tanggal, status, nominal, bukti, aprove, modif, keterangan)
     VALUES (?, ?, ?, 'Pending', '0', ?, '', ?, ?)",
    [$nip, $periode, $tanggal, $hasil, date('Y-m-d H:i:s'), $ket]
);
$id_ajuan = id_terakhir();

catat_jejak('target_ajukan', $nip, 'tanggal=' . $tanggal . ' periode=' . $periode . ' ket=' . $ket);
$nama = (string) (q1('SELECT nama FROM karyawan WHERE nip = ?', [$nip])['nama'] ?? $nip);
wa_kirim_ajuan('T', $id_ajuan);   // WA ke pimpinan (rincian + tautan) dan tanda terima ke karyawan
kabar('Target ' . tgl($tanggal, 'sedang') . ' diajukan. Menunggu persetujuan pimpinan.', 'sukses');
pergi($balik);
