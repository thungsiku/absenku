<?php
/**
 * admin/module/absen/detail_absen.php — absensi satu karyawan, satu periode.
 *
 * Berkas ini juga dipakai oleh karyawan untuk melihat absensinya sendiri;
 * tombol dan aksi admin disembunyikan lewat $boleh_ubah.
 *
 * Temuan yang ditutup:
 *   D-3  zona waktu ikut TZ terpusat, bukan Asia/Jakarta sendiri yang
 *        membuat hari berjalan bisa ditandai mangkir sebelum waktunya
 *   D-4  status 'Proses' dan 'Hadir Sebagian' kini punya tempat di rekap
 *   D-7  satu query untuk seluruh bulan, bukan satu query per tanggal
 *   T-3  kolom `overday` akhirnya ikut terkirim — dulu tidak ada di formulir
 *        sehingga upah hari lebih selalu bernilai nol
 *   T-4  angka rekap dihitung di PHP dan langsung ada di dalam formulir;
 *        tidak lagi diisi oleh window.onload, yang bisa gagal dan menyimpan
 *        rekap kosong
 *   R-7  label kolom menyebut satuan yang benar (rupiah, bukan menit)
 *   R-9  tombol kembali memakai periode yang sedang dilihat
 *   S-3  karyawan hanya bisa membuka datanya sendiri
 */

$nip     = ambil('id') ?: nip();
$periode = periode_sah(ambil('periode') ?: null);

wajib_pemilik($nip);

$boleh_ubah = in_array(peran(), ['Admin'], true);

$karyawan = q1('SELECT nip, nama, divisi FROM karyawan WHERE nip = ? LIMIT 1', [$nip]);
if (!$karyawan) {
    gagal(404, 'Karyawan dengan NIP ' . $nip . ' tidak ditemukan.');
}

[$bln, $thn]   = explode('-', $periode);
$hari_kalender = (int) cal_days_in_month(CAL_GREGORIAN, (int) $bln, (int) $thn);
$hari_ini      = date('Y-m-d');                       // sudah dalam TZ terpusat

// --- Satu query untuk seluruh bulan -----------------------------------------

$log = [];
foreach (qall(
    'SELECT * FROM absen_log
      WHERE id_karyawan = ? AND tanggal BETWEEN ? AND ?
      ORDER BY tanggal',
    [$nip, "$thn-$bln-01", "$thn-$bln-" . str_pad((string) $hari_kalender, 2, '0', STR_PAD_LEFT)]
) as $r) {
    $log[$r['tanggal']] = $r;
}

$target_acc = (int) qval(
    "SELECT COUNT(*) FROM target WHERE nip = ? AND bulan = ? AND status = 'Disetujui'",
    [$nip, $periode], 0
);

$hari_kerja = (int) qval('SELECT hari_kerja FROM gaji_master WHERE id_karyawan = ? LIMIT 1',
                         [$nip], 0);

// --- Hitung rekap di PHP -----------------------------------------------------

$r = [
    'hadir' => 0, 'sakit' => 0, 'izin' => 0, 'cuti' => 0, 'mangkir' => 0,
    'libur_nasional' => 0, 'total_on_day' => 0, 'total_off_day' => 0,
    'overday' => 0, 'proses' => 0,
    'nominal_terlambat' => 0, 'nominal_pulang_cepat' => 0, 'nominal_overtime' => 0,
];

$baris = [];

for ($d = 1; $d <= $hari_kalender; $d++) {
    $tanggal = sprintf('%s-%s-%02d', $thn, $bln, $d);
    $a   = $log[$tanggal] ?? null;
    $ket = $a ? trim((string) $a['keterangan']) : '';
    $k   = strtolower($ket);

    // Hari yang sudah lewat tanpa keterangan dan tanpa absen masuk = mangkir.
    $sudah_lewat = $tanggal < $hari_ini;
    $berketerangan = in_array($k, ['sakit','izin','cuti','offday','ln','onday','onday sukses'], true);

    if ($sudah_lewat && !$berketerangan && (!$a || $a['absen_masuk'] === '')) {
        $k = 'mangkir';
        $ket = $ket ?: 'Mangkir';
    }

    (($k === 'hadir') ? ($r['hadir']++) : (($k === 'hadir sebagian') ? ($r['hadir']++) : ((// masuk, lupa pulang
        $k === 'proses') ? ($r['proses']++) : (($k === 'mangkir' || $k === 'alpha') ? ($r['mangkir']++) : (($k === 'sakit') ? ($r['sakit']++) : (($k === 'izin') ? ($r['izin']++) : (($k === 'cuti') ? ($r['cuti']++) : (($k === 'offday') ? ($r['total_off_day']++) : (($k === 'ln') ? ($r['libur_nasional']++) : (($k === 'onday' || $k === 'onday sukses') ? ($r['total_on_day']++) : (($k === 'overday') ? ($r['overday']++) : (null))))))))))));

    if ($a) {
        $r['nominal_terlambat']    += (int) $a['nominal_terlambat'];
        $r['nominal_pulang_cepat'] += (int) $a['nominal_cepat'];
        $r['nominal_overtime']     += (int) $a['nominal_lembur'];
    }

    $baris[] = ['tanggal' => $tanggal, 'ket' => $ket, 'kelas' => kelas_status($k), 'log' => $a];
}

// Hari kerja terlampaui dihitung sebagai overday, bila master gaji mengaturnya.
$hari_dibayar = $r['hadir'] + $r['total_on_day'];
if ($hari_kerja > 0 && $hari_dibayar > $hari_kerja) {
    $r['overday'] = $hari_dibayar - $hari_kerja;
    $r['hadir']  -= $r['overday'];
}

$rekap_tersimpan = q1('SELECT * FROM absen_rekap WHERE id_karyawan = ? AND periode = ? LIMIT 1',
                      [$nip, $periode]);

$judul = $karyawan['nama'];
$balik = $boleh_ubah
    ? '?module=absen&periode=' . urlencode($periode)      // R-9: periode yang dilihat
    : '?module=home';

require __DIR__ . '/../../../layout/kepala.php';
?>

<div class="panel">
  <div class="panel-isi">
    <div class="baris baris--sela">
      <div style="min-width:0">
        <div class="tebal" style="font-size:16px"><?= e($karyawan['nama']) ?></div>
        <div class="kecil redup"><?= e($karyawan['nip']) ?> · <?= e($karyawan['divisi']) ?></div>
      </div>
      <?= html_pilih_periode($periode) ?>
    </div>
  </div>
</div>

<div class="deret-stat">
  <div class="stat">
    <div class="stat-label">Hadir</div>
    <div class="stat-nilai"><?= $r['hadir'] ?></div>
  </div>
  <div class="stat<?= $r['mangkir'] ? ' stat--kurang' : '' ?>">
    <div class="stat-label">Alpha</div>
    <div class="stat-nilai"><?= $r['mangkir'] ?></div>
  </div>
  <div class="stat">
    <div class="stat-label">Off / On day</div>
    <div class="stat-nilai"><?= $r['total_off_day'] ?>/<?= $r['total_on_day'] ?></div>
  </div>
  <div class="stat stat--sorot">
    <div class="stat-label">Target acc</div>
    <div class="stat-nilai"><?= $target_acc ?></div>
  </div>
</div>

<?php if ($r['proses'] > 0): ?>
  <div class="pesan pesan--awas">
    <?= ikon('info') ?>
    <span><?= $r['proses'] ?> hari berstatus <strong>Proses</strong> — absen masuk ada tetapi
    absen pulang tidak pernah tercatat. Perbaiki dulu sebelum menyimpan rekap,
    karena hari itu belum terhitung sebagai hadir maupun alpha.</span>
  </div>
<?php endif; ?>

<div class="panel">
  <div class="panel-kepala"><h3>Uang</h3></div>
  <div class="panel-isi">
    <div class="data">
      <div><span class="kunci">Potongan terlambat</span>
           <span class="nilai" style="color:var(--alpha)">Rp <?= rp($r['nominal_terlambat']) ?></span></div>
      <div><span class="kunci">Potongan pulang cepat</span>
           <span class="nilai" style="color:var(--alpha)">Rp <?= rp($r['nominal_pulang_cepat']) ?></span></div>
      <div><span class="kunci">Upah lembur</span>
           <span class="nilai" style="color:var(--hadir)">Rp <?= rp($r['nominal_overtime']) ?></span></div>
      <div><span class="kunci">Hari lebih (overday)</span>
           <span class="nilai"><?= $r['overday'] ?> hari</span></div>
    </div>
  </div>

  <?php if ($boleh_ubah): ?>
  <div class="panel-isi" style="border-top:1px solid var(--line)">
    <form method="post" action="?module=action_absen">
      <?= csrf_field() ?>
      <input type="hidden" name="aksi"    value="simpan_rekap">
      <input type="hidden" name="nip"     value="<?= e($nip) ?>">
      <input type="hidden" name="periode" value="<?= e($periode) ?>">

      <?php
      /* Nilai dihitung di PHP dan langsung tertanam di formulir.
         Tidak ada lagi window.onload yang mengisinya (temuan T-4), dan
         `overday` akhirnya ikut terkirim (temuan T-3). */
      $kirim = [
          'hadir'                => $r['hadir'],
          'sakit'                => $r['sakit'],
          'izin'                 => $r['izin'],
          'cuti'                 => $r['cuti'],
          'mangkir'              => $r['mangkir'],
          'overday'              => $r['overday'],
          'libur_nasional'       => $r['libur_nasional'],
          'total_on_day'         => $r['total_on_day'],
          'total_off_day'        => $r['total_off_day'],
          'jumlah_target'        => $target_acc,
          'nominal_terlambat'    => $r['nominal_terlambat'],
          'nominal_pulang_cepat' => $r['nominal_pulang_cepat'],
          'nominal_overtime'     => $r['nominal_overtime'],
      ];
      foreach ($kirim as $k => $v) {
          echo '<input type="hidden" name="' . e($k) . '" value="' . e((string) $v) . '">';
      }
      ?>

      <button type="submit" class="btn btn--kuningan btn--lebar"
              <?= $r['proses'] ? 'data-tanya="Masih ada ' . $r['proses'] . ' hari berstatus Proses. Simpan rekap sekarang?"' : '' ?>>
        <?= ikon('centang') ?>
        <?= $rekap_tersimpan ? 'Perbarui rekap' : 'Simpan rekap' ?>
      </button>
    </form>

    <?php if ($rekap_tersimpan): ?>
      <p class="mini redup" style="margin:var(--s2) 0 0;text-align:center">
        Rekap sudah tersimpan. Menyimpan ulang menimpa nilainya, lalu gaji perlu dihitung lagi.
      </p>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</div>

<div class="panel">
  <div class="panel-kepala">
    <h3><?= e(nama_periode($periode)) ?></h3>
    <?php if ($boleh_ubah): ?>
      <a class="btn btn--kecil btn--garis"
         href="?module=isi_absen&id=<?= e($nip) ?>&periode=<?= e($periode) ?>">
        <?= ikon('tambah') ?> Isi manual
      </a>
    <?php endif; ?>
  </div>

  <div class="panel-isi">
    <ul class="buku">
      <?php foreach ($baris as $b):
        $a = $b['log'];
        $lewat = $b['tanggal'] <= $hari_ini;
      ?>
        <li data-status="<?= e($b['kelas']) ?>">
          <div class="tgl">
            <?= e(tgl($b['tanggal'], 'hari')) ?>
            <b><?= (int) date('j', strtotime($b['tanggal'])) ?></b>
          </div>

          <div class="waktu">
            <div><span>masuk</span> <b><?= e(jam($a['absen_masuk'] ?? '')) ?></b></div>
            <div><span>pulang</span> <b><?= e(jam($a['absen_keluar'] ?? '')) ?></b></div>
            <?php if ($a && (int) $a['nominal_terlambat'] > 0): ?>
              <div class="mini" style="color:var(--alpha)">−<?= rp($a['nominal_terlambat']) ?></div>
            <?php endif; ?>
          </div>

          <div class="baris" style="gap:var(--s1)">
            <?php if ($a && ($a['foto_masuk'] || $a['foto_keluar'])): ?>
              <a href="?module=lihat_foto&id=<?= (int) $a['id'] ?>" aria-label="Lihat foto"
                 style="color:var(--ink-3)"><?= ikon('kamera', 'ikon') ?></a>
            <?php endif; ?>

            <?php if ($lewat || $b['ket']): ?>
              <span class="status status--<?= e($b['kelas']) ?>"><?= e($b['ket'] ?: '—') ?></span>
            <?php endif; ?>

            <?php if ($boleh_ubah && $a): ?>
              <a href="?module=edit_log_absen&id=<?= (int) $a['id'] ?>&nip=<?= e($nip) ?>&periode=<?= e($periode) ?>"
                 aria-label="Ubah" style="color:var(--ink-3)"><?= ikon('ubah', 'ikon') ?></a>
            <?php endif; ?>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>

  <div class="panel-kaki">
    <?= $hari_kalender ?> hari kalender ·
    hari kerja menurut master gaji: <?= $hari_kerja ?: 'belum diatur' ?>
  </div>
</div>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
