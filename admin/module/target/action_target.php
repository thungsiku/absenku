<?php
/**
 * admin/module/target/action_target.php — setujui / tolak target.
 */

wajib_masuk(['Admin', 'Staff']);
csrf_wajib();

$id      = angka('id');
$aksi    = kirim('aksi');
$periode = periode_sah(kirim('periode') ?: ambil('periode'));
$balik   = '?module=target&periode=' . urlencode($periode);

$t = q1('SELECT * FROM target WHERE id = ? LIMIT 1', [$id]);
if (!$t) {
    kabar('Target tidak ditemukan.', 'gagal');
    pergi($balik);
}

if ($aksi === 'setujui') {
    $nilai = (int) qval(
        "SELECT d.uang_target FROM divisi d
           JOIN karyawan k ON k.divisi = d.nama_divisi
          WHERE k.nip = ? LIMIT 1",
        [$t['nip']], 0
    );
    qubah(
        "UPDATE target SET status = 'Disetujui', nominal = ?, aprove = ?, modif = ?
          WHERE id = ?",
        [(string) $nilai, $_SESSION['nama'] ?? $_SESSION['username'], date('Y-m-d H:i:s'), $id]
    );
    catat_jejak('target_setujui', $t['nip'], 'id=' . $id . ' nominal=' . $nilai . ' periode=' . $periode);
    wa_kabar_hasil('T', $id, true, (string) ($_SESSION['nama'] ?? $_SESSION['username']));
    kabar('Target disetujui.', 'sukses');
} elseif ($aksi === 'tolak') {
    qubah(
        "UPDATE target SET status = 'Ditolak', nominal = '0', aprove = ?, modif = ?
          WHERE id = ?",
        [$_SESSION['nama'] ?? $_SESSION['username'], date('Y-m-d H:i:s'), $id]
    );
    catat_jejak('target_tolak', $t['nip'], 'id=' . $id . ' periode=' . $periode);
    wa_kabar_hasil('T', $id, false, (string) ($_SESSION['nama'] ?? $_SESSION['username']));
    kabar('Target ditolak.', 'sukses');
} else {
    kabar('Aksi tidak dikenal.', 'gagal');
}

pergi($balik);
