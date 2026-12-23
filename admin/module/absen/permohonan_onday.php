<?php
/**
 * admin/module/absen/permohonan_onday.php — setujui / tolak pengajuan ON DAY.
 *
 * Off day tidak lewat sini (langsung aktif dari sisi karyawan).
 * On day = karyawan ingin masuk di hari yang sudah Off day → perlu approve.
 */

wajib_masuk(['Admin', 'Staff']);

$periode = periode_sah(ambil('periode') ?: null);

// --- Keputusan --------------------------------------------------------------

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_wajib();

    $id   = angka('id');
    $aksi = kirim('aksi');
    $t    = q1('SELECT * FROM onday_temp WHERE id = ? LIMIT 1', [$id]);

    if (!$t) {
        kabar('Pengajuan tidak ditemukan.', 'gagal');
        pergi('?module=permohonan_onday&periode=' . urlencode($periode));
    }

    $nip     = $t['id_karyawan'];
    $tanggal = $t['tanggal'];
    $nama    = (string) qval('SELECT nama FROM karyawan WHERE nip = ? LIMIT 1', [$nip], $nip);

    if ($aksi === 'setuju') {
        // Ubah Offday → Onday di absen_log (atau buat baris bila belum ada)
        $ada = q1('SELECT id, absen_masuk, keterangan FROM absen_log
                    WHERE id_karyawan = ? AND tanggal = ? LIMIT 1', [$nip, $tanggal]);

        if ($ada && $ada['absen_masuk'] !== '') {
            // Sudah absen masuk — anggap on day sukses, tetap tandai Onday
            qubah("UPDATE absen_log SET keterangan = 'Onday' WHERE id = ?", [(int) $ada['id']]);
        } elseif ($ada) {
            qubah("UPDATE absen_log SET keterangan = 'Onday' WHERE id = ?", [(int) $ada['id']]);
        } else {
            qubah(
                "INSERT INTO absen_log
                   (id_karyawan, periode, tanggal, absen_masuk, absen_keluar, terlambat,
                    pulang_cepat, lembur, keterangan, lembur_libur, foto_masuk, foto_keluar,
                    lokasi_masuk, lokasi_keluar, nominal_terlambat, nominal_cepat, nominal_lembur)
                 VALUES (?,?,?, '','','0','0','0', 'Onday', '0','','','','', '0','0','0')",
                [$nip, $t['periode'], $tanggal]
            );
        }

        qubah("UPDATE onday_temp SET status = 'Setuju' WHERE id = ?", [$id]);
        catat_jejak('onday_setujui', $nip, 'tanggal=' . $tanggal . ' nama=' . $nama);
        wa_kabar_hasil('O', $id, true, (string) ($_SESSION['nama'] ?? $_SESSION['username']));
        kabar('On day ' . $nama . ' pada ' . tgl($tanggal, 'sedang') . ' disetujui.', 'sukses');

    } elseif ($aksi === 'tolak') {
        qubah("UPDATE onday_temp SET status = 'Tolak' WHERE id = ?", [$id]);
        // Offday tetap; tidak dihapus
        catat_jejak('onday_tolak', $nip, 'tanggal=' . $tanggal . ' nama=' . $nama);
        wa_kabar_hasil('O', $id, false, (string) ($_SESSION['nama'] ?? $_SESSION['username']));
        kabar('Pengajuan on day ' . $nama . ' ditolak. Off day tetap berlaku.', 'sukses');

    } elseif ($aksi === 'hapus') {
        qubah('DELETE FROM onday_temp WHERE id = ?', [$id]);
        kabar('Pengajuan dihapus.', 'sukses');
    }

    pergi('?module=permohonan_onday&periode=' . urlencode($periode));
}

// --- Tampilan: hanya pengajuan Onday (modif = Onday) ------------------------

$daftar = qall(
    "SELECT o.*, k.nama, k.divisi
       FROM onday_temp o
       LEFT JOIN karyawan k ON k.nip = o.id_karyawan
      WHERE o.periode = ? AND (o.modif = 'Onday' OR o.modif = '' OR o.modif IS NULL)
      ORDER BY FIELD(o.status, 'Pending', 'Setuju', 'Tolak'), o.tanggal DESC",
    [$periode]
);

$menunggu = count(array_filter($daftar, fn($d) => $d['status'] === 'Pending'));

$judul = 'Pengajuan on day';
$balik = '?module=home';
require __DIR__ . '/../../../layout/kepala.php';
?>

<div class="panel">
  <div class="panel-isi">
    <div class="baris baris--sela">
      <div>
        <div class="tebal"><?= e(nama_periode($periode)) ?></div>
        <div class="kecil redup">
          <?= $menunggu ?> menunggu · on day = masuk di hari off day
        </div>
      </div>
      <?= html_pilih_periode($periode) ?>
    </div>
  </div>
</div>

<?php if (!$daftar): ?>
  <div class="panel">
    <div class="kosong">
      <h3>Tidak ada pengajuan on day</h3>
      <p>Off day ditetapkan langsung oleh karyawan. Hanya on day yang perlu Anda setujui.</p>
    </div>
  </div>
<?php else: ?>
  <div class="panel">
    <div class="panel-isi panel-isi--rapat">
      <?php foreach ($daftar as $d):
        $kelas = ((($d['status']) === 'Setuju') ? ('hadir') : ((($d['status']) === 'Tolak') ? ('alpha') : ('tunggu')));
      ?>
        <div style="border-bottom:1px solid var(--line);padding:var(--s3) var(--s4)">
          <div class="baris">
            <span style="flex:1;min-width:0">
              <span class="tebal" style="display:block"><?= e($d['nama'] ?? $d['id_karyawan']) ?></span>
              <span class="mini redup">
                <?= e(tgl($d['tanggal'], 'sedang')) ?> · <?= e($d['divisi'] ?? '') ?>
              </span>
            </span>
            <span class="status status--<?= $kelas ?>"><?= e($d['status']) ?></span>
          </div>

          <?php if ($d['status'] === 'Pending'): ?>
            <div class="baris" style="gap:var(--s2);margin-top:var(--s2)">
              <form method="post" style="flex:1">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                <button type="submit" name="aksi" value="setuju" class="btn btn--masuk btn--kecil btn--lebar">
                  Setujui
                </button>
              </form>
              <form method="post" style="flex:1" onsubmit="return confirm('Tolak pengajuan ini?')">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                <button type="submit" name="aksi" value="tolak" class="btn btn--pulang btn--kecil btn--lebar">
                  Tolak
                </button>
              </form>
            </div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
