<?php
/**
 * admin/module/penggajian/laporan_gaji.php — rekapitulasi pembayaran gaji
 * satu periode untuk seluruh karyawan.
 *
 * Menggantikan berkas lama yang:
 *   - memanggil header('location:') setelah HTML tercetak, sehingga tombol
 *     Cari tidak pernah berpindah halaman;
 *   - menyusun query dengan menempel $_GET langsung (celah SQL injection);
 *   - menjumlahkan kolom yang sudah tidak ada lagi di tabel gaji_rekap
 *     (makan, lembur, absen, telat, bpjsks, bpjskt, lainnya, total_potongan),
 *     dengan error_reporting(0) sehingga seluruh angka tampil Rp 0 tanpa
 *     satu pun peringatan.
 *
 * Angka di sini dijumlahkan langsung oleh MySQL dari kolom yang benar-benar
 * ada, jadi totalnya selalu sama dengan jumlah slip per karyawan.
 */

wajib_masuk(['Admin']);

$periode = periode_sah(ambil('periode') ?: null);

/* Kolom penerimaan dan potongan, sesuai susunan slip. */
$kolom_terima = [
    'bruto'           => 'Gaji bruto',
    'target'          => 'Penerimaan target',
    'onday'           => 'Penerimaan on day',
    'overday'         => 'Penerimaan hari lebih',
    'overtime'        => 'Lembur',
    'uang_makan'      => 'Uang makan',
    'libur_nasional'  => 'Libur Nasional',
    'bonus_kehadiran' => 'Bonus hadir penuh sebulan',
    'bonus_tahunan'   => 'Bonus hadir penuh setahun',
];
$kolom_potong = [
    'pot_telat'        => 'Potongan terlambat',
    'pot_alpha'        => 'Potongan mangkir',
    'pot_cepat_pulang' => 'Potongan pulang cepat',
    'pot_pinjaman'     => 'Cicilan pinjaman',
];

$pilih = [];
foreach (array_merge(array_keys($kolom_terima), array_keys($kolom_potong)) as $k) {
    $pilih[] = "COALESCE(SUM(`$k`), 0) AS `$k`";
}
$pilih[] = 'COALESCE(SUM(sub_penerimaan), 0) AS sub_penerimaan';
$pilih[] = 'COALESCE(SUM(sub_potongan), 0)   AS sub_potongan';
$pilih[] = 'COALESCE(SUM(take_home), 0)      AS take_home';
$pilih[] = 'COALESCE(SUM(sisa_pinjaman), 0)  AS sisa_pinjaman';
$pilih[] = 'COUNT(*) AS jumlah_slip';

$t = q1('SELECT ' . implode(', ', $pilih) . ' FROM gaji_rekap WHERE periode = ?', [$periode])
     ?: ['jumlah_slip' => 0];

$n = fn($k) => (int) ($t[$k] ?? 0);

/* Rincian per divisi — berguna saat menyiapkan transfer per bagian. */
$per_divisi = qall(
    "SELECT COALESCE(NULLIF(k.divisi, ''), '(tanpa divisi)') AS divisi,
            COUNT(*) AS orang,
            COALESCE(SUM(g.take_home), 0) AS take_home
       FROM gaji_rekap g
       LEFT JOIN karyawan k ON k.nip = g.id_karyawan
      WHERE g.periode = ?
      GROUP BY COALESCE(NULLIF(k.divisi, ''), '(tanpa divisi)')
      ORDER BY take_home DESC",
    [$periode]
);

/* Karyawan terblokir dikecualikan, sama seperti halaman Penggajian, supaya
   hitungan "belum punya slip" di dua halaman itu tidak saling bertentangan. */
$belum = (int) qval(
    "SELECT COUNT(*) FROM karyawan k
       LEFT JOIN user u ON u.username = k.username
      WHERE COALESCE(u.blokir, 'N') = 'N'
        AND NOT EXISTS (SELECT 1 FROM gaji_rekap g
                         WHERE g.id_karyawan = k.nip AND g.periode = ?)",
    [$periode], 0
);

$judul = 'Laporan gaji';
$balik = '?module=penggajian&periode=' . urlencode($periode);
require __DIR__ . '/../../../layout/kepala.php';
?>

<div class="panel">
  <div class="panel-isi">
    <div class="baris baris--sela" style="margin-bottom:var(--s3)">
      <span class="kecil redup"><?= e(nama_periode($periode)) ?></span>
      <?= html_pilih_periode($periode) ?>
    </div>

    <div class="stat-besar">
      <span class="kecil redup">Total dibayarkan</span>
      <strong>Rp <?= rp($n('take_home')) ?></strong>
    </div>
    <p class="mini redup" style="margin-top:var(--s2)">
      <?= (int) ($t['jumlah_slip'] ?? 0) ?> slip sudah dihitung<?php
        if ($belum): ?>, <?= $belum ?> karyawan belum punya slip periode ini<?php
        endif; ?>.
    </p>
  </div>
</div>

<?php if (!(int) ($t['jumlah_slip'] ?? 0)): ?>
  <div class="panel"><div class="kosong">
    <h3>Belum ada slip periode <?= e(nama_periode($periode)) ?></h3>
    <p>Buat rekap absensinya dulu, lalu tekan Simpan rekap gaji di halaman Penggajian.</p>
    <a class="btn btn--utama" href="?module=penggajian&periode=<?= e($periode) ?>">
      Kembali ke penggajian</a>
  </div></div>
  <?php require __DIR__ . '/../../../layout/kaki.php'; return; ?>
<?php endif; ?>

<div class="panel">
  <div class="panel-kepala"><h3>Penerimaan</h3></div>
  <div class="panel-isi">
    <table class="rincian"><tbody>
      <?php foreach ($kolom_terima as $k => $label): ?>
        <tr>
          <td<?= $n($k) === 0 ? ' class="redup-2"' : '' ?>><?= e($label) ?></td>
          <td<?= $n($k) === 0 ? ' class="redup-2"' : '' ?>>Rp <?= rp($n($k)) ?></td>
        </tr>
      <?php endforeach; ?>
      <tr class="jumlah"><td>Sub penerimaan</td><td>Rp <?= rp($n('sub_penerimaan')) ?></td></tr>
    </tbody></table>
  </div>
</div>

<div class="panel">
  <div class="panel-kepala"><h3>Potongan</h3></div>
  <div class="panel-isi">
    <table class="rincian"><tbody>
      <?php foreach ($kolom_potong as $k => $label): ?>
        <tr class="<?= $n($k) ? 'potongan' : '' ?>">
          <td<?= $n($k) === 0 ? ' class="redup-2"' : '' ?>><?= e($label) ?></td>
          <td<?= $n($k) === 0 ? ' class="redup-2"' : '' ?>><?= $n($k) ? '−' : '' ?>Rp <?= rp($n($k)) ?></td>
        </tr>
      <?php endforeach; ?>
      <tr class="jumlah"><td>Sub potongan</td><td>−Rp <?= rp($n('sub_potongan')) ?></td></tr>
    </tbody></table>

    <?php if ($n('sisa_pinjaman') > 0): ?>
      <p class="mini redup" style="margin-top:var(--s3)">
        Sisa pinjaman seluruh karyawan setelah potongan periode ini:
        Rp <?= rp($n('sisa_pinjaman')) ?>.
      </p>
    <?php endif; ?>
  </div>
</div>

<div class="panel">
  <div class="panel-isi">
    <table class="rincian"><tbody>
      <tr class="jumlah" style="font-size:18px">
        <td>Total dibayarkan</td><td>Rp <?= rp($n('take_home')) ?></td>
      </tr>
    </tbody></table>
    <p style="font-size:12px;font-style:italic;text-transform:capitalize;
              color:var(--ink-2);margin-top:var(--s2)">
      Terbilang: <?= e(terbilang($n('take_home'))) ?>
    </p>
  </div>
</div>

<?php if (count($per_divisi) > 1): ?>
<div class="panel">
  <div class="panel-kepala"><h3>Per divisi</h3></div>
  <div class="panel-isi">
    <table class="rincian"><tbody>
      <?php foreach ($per_divisi as $d): ?>
        <tr>
          <td><?= e($d['divisi']) ?> <span class="mini redup">· <?= (int) $d['orang'] ?> orang</span></td>
          <td>Rp <?= rp($d['take_home']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody></table>
  </div>
</div>
<?php endif; ?>

<div class="aksi-baris">
  <a class="btn btn--utama btn--lebar" target="_blank" rel="noopener"
     href="?module=print_semua_slip_gaji&periode=<?= e($periode) ?>">
    <?= ikon('cetak') ?> Cetak semua slip
  </a>
  <a class="btn btn--garis" data-unduh href="?module=excel_gaji&periode=<?= e($periode) ?>">
    <?= ikon('excel') ?> Export Payroll
  </a>
  <a class="btn btn--garis" target="_blank" rel="noopener"
     href="?module=pdf_gaji&periode=<?= e($periode) ?>">
    <?= ikon('kartu') ?> Surat Payroll
  </a>
</div>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
