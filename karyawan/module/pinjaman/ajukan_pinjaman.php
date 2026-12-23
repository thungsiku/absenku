<?php
/**
 * Karyawan mengajukan pinjaman — menunggu diproses admin.
 */
wajib_masuk(['Karyawan']);

$nip = nip();

pinjaman_ajuan_pastikan();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_wajib();
    $nominal = (int) preg_replace('/\D/', '', (string) ($_POST['nominal'] ?? ''));
    $judul_p = trim((string) ($_POST['judul'] ?? ''));
    $cicilan = (int) preg_replace('/\D/', '', (string) ($_POST['cicilan_usul'] ?? ''));
    $ket = trim((string) ($_POST['keterangan'] ?? ''));
    if ($nominal < 10000) {
        kabar('Nominal minimal Rp 10.000.', 'gagal');
        pergi('?module=ajukan_pinjaman');
    }
    if ($judul_p === '') {
        kabar('Judul pinjaman wajib diisi.', 'gagal');
        pergi('?module=ajukan_pinjaman');
    }
    if (mb_strlen($judul_p) > 150) $judul_p = mb_substr($judul_p, 0, 150);
    if (mb_strlen($ket) > 200) $ket = mb_substr($ket, 0, 200);

    $pending = q1(
        "SELECT id FROM pinjaman_ajuan WHERE id_karyawan = ? AND status = 'Pending' LIMIT 1",
        [$nip]
    );
    if ($pending) {
        kabar('Masih ada pengajuan pinjaman yang menunggu. Tunggu diproses admin.', 'awas');
        pergi('?module=ajukan_pinjaman');
    }

    qubah(
        "INSERT INTO pinjaman_ajuan
           (id_karyawan, nominal, judul, cicilan_usul, keterangan, status)
         VALUES (?,?,?,?,?,'Pending')",
        [$nip, $nominal, $judul_p, $cicilan, $ket]
    );
    $id_ajuan = id_terakhir();
    catat_jejak('pinjaman_ajuan', $nip, 'Rp ' . $nominal);
    $nama = (string) (q1('SELECT nama FROM karyawan WHERE nip = ?', [$nip])['nama'] ?? $nip);
    wa_kirim_ajuan('P', $id_ajuan);   // WA ke pimpinan + tanda terima ke karyawan
    kabar('Pengajuan pinjaman dikirim. Menunggu persetujuan pimpinan.', 'sukses');
    pergi('?module=ajukan_pinjaman');
}

$riwayat = [];
try {
    $riwayat = qall(
        "SELECT * FROM pinjaman_ajuan WHERE id_karyawan = ? ORDER BY dibuat DESC LIMIT 15",
        [$nip]
    );
} catch (Throwable $e) {}

/* Sisa pinjaman dihitung dari tabel pinjaman, bukan dijumlahkan kasar dari
   seluruh transaksi seperti dulu — perhitungan lama ikut menghitung
   transaksi yang tidak menempel ke pinjaman mana pun. */
$pinjaman_aktif = [];
try {
    foreach (pinjaman_milik($nip) as $pp) {
        if ($pp['status'] === 'Aktif') $pinjaman_aktif[] = $pp;
    }
} catch (Throwable $e) {}

$sisa = 0;
foreach ($pinjaman_aktif as $pp) $sisa += max(0, (int) $pp['sisa']);

$judul = 'Ajukan pinjaman';
$balik = '?module=pengajuan';
require __DIR__ . '/../../../layout/kepala.php';
?>

<?php if ($pinjaman_aktif): ?>
  <div class="panel">
    <div class="panel-kepala"><h3>Pinjaman berjalan</h3></div>
    <div class="panel-isi panel-isi--rapat">
      <?php foreach ($pinjaman_aktif as $pp):
        $pokok  = (int) $pp['nominal'];
        $bayar  = (int) $pp['terbayar'];
        $persen = $pokok > 0 ? min(100, (int) round($bayar / $pokok * 100)) : 0;
        $tenor  = pinjaman_tenor($pokok, (int) $pp['cicilan_bulanan']);
        $ke     = pinjaman_cicilan_ke($bayar, (int) $pp['cicilan_bulanan']);
      ?>
        <div style="padding:var(--s3) var(--s4);border-bottom:1px solid var(--line)">
          <div class="baris baris--sela">
            <span class="tebal" style="min-width:0;overflow:hidden;text-overflow:ellipsis">
              <?= e($pp['judul']) ?></span>
            <span class="tebal">Rp <?= rp(max(0, (int) $pp['sisa'])) ?></span>
          </div>
          <div style="height:6px;background:var(--surface-sub);border-radius:99px;
                      overflow:hidden;margin:6px 0 4px">
            <div style="height:100%;border-radius:99px;background:var(--brass);
                        width:<?= $persen ?>%"></div>
          </div>
          <div class="mini redup">
            <?php if ($tenor > 0): ?>Cicilan ke <?= min($ke, $tenor) ?> dari <?= $tenor ?> · <?php endif; ?>
            sisa dari pokok Rp <?= rp($pokok) ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="panel-isi">
      <div class="baris baris--sela">
        <span class="kecil redup">Total sisa</span>
        <span class="tebal">Rp <?= rp($sisa) ?></span>
      </div>
      <a class="mini" href="?module=detail_pinjaman&id=<?= e($nip) ?>">Lihat rincian dan riwayat →</a>
    </div>
  </div>
<?php endif; ?>

<div class="panel">
  <div class="panel-kepala"><h3>Form pengajuan</h3></div>
  <div class="panel-isi">
    <form method="post" action="?module=ajukan_pinjaman">
      <?= csrf_field() ?>
      <div class="isian">
        <label for="nominal">Nominal (Rp)</label>
        <input type="number" id="nominal" name="nominal" required min="10000" step="1000"
               placeholder="Contoh: 500000" inputmode="numeric">
        <span class="petunjuk">Minimal Rp 10.000. Admin akan meninjau dan mengatur cicilan.</span>
      </div>
      <div class="isian">
        <label for="judul">Judul pinjaman</label>
        <input type="text" id="judul" name="judul" maxlength="150"
               placeholder="Contoh: Biaya kelahiran, Bangun rumah" required>
        <span class="petunjuk">Dipakai untuk membedakan dari pinjaman Anda yang lain.</span>
      </div>
      <div class="isian">
        <label for="cicilan_usul">Usulan cicilan per bulan (Rp)</label>
        <input type="number" id="cicilan_usul" name="cicilan_usul" min="0" step="1000"
               placeholder="Opsional" inputmode="numeric">
        <span class="petunjuk">Boleh dikosongkan. Angka finalnya ditetapkan admin.</span>
      </div>
      <div class="isian">
        <label for="keterangan">Keterangan tambahan</label>
        <input type="text" id="keterangan" name="keterangan" maxlength="200"
               placeholder="Opsional">
      </div>
      <button type="submit" class="btn btn--utama btn--lebar">
        <?= ikon('centang') ?> Kirim pengajuan
      </button>
    </form>
  </div>
</div>

<div class="panel">
  <div class="panel-kepala"><h3>Riwayat pengajuan</h3></div>
  <?php if (!$riwayat): ?>
    <div class="kosong"><p>Belum ada pengajuan pinjaman.</p></div>
  <?php else: ?>
    <div class="panel-isi panel-isi--rapat">
      <?php foreach ($riwayat as $r):
        $st = $r['status'] ?: 'Pending';
        $kls = $st === 'Disetujui' ? 'hadir' : ($st === 'Ditolak' ? 'alpha' : 'tunggu');
      ?>
        <div class="baris" style="padding:var(--s3) var(--s4);border-bottom:1px solid var(--line)">
          <span style="flex:1;min-width:0">
            <span class="tebal" style="display:block">Rp <?= e(rp($r['nominal'])) ?></span>
            <span class="mini redup"><?= e(trim((string) ($r['judul'] ?? '')) ?: ($r['keterangan'] ?: '—')) ?> · <?= e(tgl(substr($r['dibuat'], 0, 10), 'sedang')) ?></span>
          </span>
          <span class="status status--<?= e($kls) ?>"><?= e($st) ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<a class="btn btn--garis btn--lebar" href="?module=detail_pinjaman&id=<?= e($nip) ?>">
  <?= ikon('kartu') ?> Riwayat pinjaman & cicilan
</a>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
