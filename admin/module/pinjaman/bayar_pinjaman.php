<?php
/**
 * admin/module/pinjaman/bayar_pinjaman.php — catat pembayaran untuk SATU
 * pinjaman tertentu.
 *
 * Versi lama bekerja pada "pinjaman milik karyawan X", yang tidak lagi punya
 * arti tunggal begitu satu orang boleh punya beberapa pinjaman.
 */

wajib_masuk(['Admin']);

$id = (int) (ambil('id_pinjaman') ?: ambil('id'));
$p  = $id > 0 ? pinjaman_satu($id) : null;

/* Alamat lama memakai ?nip=. Kalau orangnya hanya punya satu pinjaman aktif,
   bawa saja ke sana; kalau lebih, biarkan admin memilih di halaman detail. */
if (!$p) {
    $nip = ambil('nip');
    if ($nip !== '') {
        $aktif = array_values(array_filter(
            pinjaman_milik($nip), fn($x) => $x['status'] === 'Aktif'
        ));
        if (count($aktif) === 1) {
            pergi('?module=bayar_pinjaman&id_pinjaman=' . (int) $aktif[0]['id']);
        }
        if (count($aktif) > 1) {
            kabar('Karyawan ini punya ' . count($aktif) . ' pinjaman aktif. Pilih salah satu.', 'awas');
            pergi('?module=detail_pinjaman&id=' . urlencode($nip));
        }
    }
    gagal(404, 'Pinjaman tidak ditemukan.');
}

$k    = q1('SELECT nip, nama FROM karyawan WHERE nip = ? LIMIT 1', [$p['id_karyawan']]);
$sisa = max(0, (int) $p['sisa']);

if ($sisa <= 0) {
    kabar('Pinjaman ini sudah lunas.', 'awas');
    pergi('?module=detail_pinjaman&id=' . urlencode((string) $p['id_karyawan']));
}

$cicilan = (int) $p['cicilan_bulanan'];
$saran   = $cicilan > 0 ? min($cicilan, $sisa) : $sisa;

$judul = 'Bayar pinjaman';
$balik = '?module=detail_pinjaman&id=' . urlencode((string) $p['id_karyawan']);
require __DIR__ . '/../../../layout/kepala.php';
?>

<div class="panel">
  <div class="panel-isi">
    <div class="tebal"><?= e($k['nama'] ?? $p['id_karyawan']) ?></div>
    <div class="kecil redup"><?= e($p['judul']) ?></div>

    <table class="rincian" style="margin:var(--s3) 0 var(--s4)">
      <tbody>
        <tr><td>Pokok</td><td>Rp <?= rp($p['nominal']) ?></td></tr>
        <tr><td>Sudah dibayar</td><td>Rp <?= rp($p['terbayar']) ?></td></tr>
        <tr class="jumlah"><td>Sisa</td><td>Rp <?= rp($sisa) ?></td></tr>
      </tbody>
    </table>

    <form method="post" action="?module=action_pinjaman">
      <?= csrf_field() ?>
      <input type="hidden" name="aksi" value="bayar">
      <input type="hidden" name="id_pinjaman" value="<?= (int) $p['id'] ?>">

      <label class="label">Tanggal bayar</label>
      <input type="date" name="tanggal" required value="<?= e(date('Y-m-d')) ?>">

      <label class="label">Nominal bayar</label>
      <input type="number" name="nominal" required min="1" max="<?= $sisa ?>"
             step="1" value="<?= $saran ?>">
      <p class="mini redup" style="margin:4px 0 0">
        Paling banyak Rp <?= rp($sisa) ?><?php if ($cicilan > 0): ?>,
        cicilan bulanannya Rp <?= rp($cicilan) ?><?php endif; ?>.
      </p>

      <label class="label">Keterangan</label>
      <input type="text" name="keterangan" maxlength="200" placeholder="Opsional">

      <button type="submit" class="btn btn--utama btn--lebar" style="margin-top:var(--s4)">
        <?= ikon('centang') ?> Catat pembayaran
      </button>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
