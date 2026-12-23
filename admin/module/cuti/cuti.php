<?php
/**
 * admin/module/cuti/cuti.php — daftar pengajuan sakit, izin, cuti (Admin/Staff).
 *
 * Mobile-first: kartu per pengajuan, filter status + tahun, tombol aksi cepat.
 */

wajib_masuk(['Admin', 'Staff']);

$tahun  = preg_match('/^\d{4}$/', ambil('tahun')) ? ambil('tahun') : date('Y');
$status = ambil('status'); // Pending | Diterima | Ditolak | (kosong = semua)

/* Semua kolom di WHERE wajib diawali "c." (alias permohonan_cuti).
   Tabel permohonan_cuti dan karyawan sama-sama punya kolom id, status
   dan tanggal, jadi "status = ?" tanpa prefix ditolak MySQL dengan
   galat "Column 'status' in where clause is ambiguous". */
$where  = ['c.tahun = ?'];
$param  = [$tahun];

if (in_array($status, ['Pending', 'Diterima', 'Ditolak'], true)) {
    $where[] = 'c.status = ?';
    $param[] = $status;
}

/* k.nama dan k.divisi dibungkus MIN() karena keduanya tidak ikut GROUP BY.
   Tanpa itu MySQL dengan sql_mode=only_full_group_by (bawaan sejak 5.7)
   menolak query ini. Satu pengajuan selalu milik satu karyawan, jadi MIN()
   mengembalikan nilai yang sama dengan baris mana pun dalam grup. */
$sql = "SELECT MIN(c.id) AS id, c.id_karyawan, c.jenis_pengajuan,
               c.tgl_mulai, c.tgl_selesai, MIN(c.keperluan) AS keperluan,
               MIN(c.status) AS status, COUNT(*) AS jumlah_hari,
               MIN(k.nama) AS nama, MIN(k.divisi) AS divisi
          FROM permohonan_cuti c
          LEFT JOIN karyawan k ON k.nip = c.id_karyawan OR k.nama = c.id_karyawan
         WHERE " . implode(' AND ', $where) . "
         GROUP BY c.id_karyawan, c.jenis_pengajuan, c.tgl_mulai, c.tgl_selesai
         ORDER BY FIELD(MIN(c.status), 'Pending', 'Diterima', 'Ditolak'), c.tgl_mulai DESC";

$daftar = qall($sql, $param);

$pending = (int) qval(
    "SELECT COUNT(DISTINCT CONCAT(id_karyawan, tgl_mulai, tgl_selesai))
       FROM permohonan_cuti WHERE status = 'Pending' AND tahun = ?",
    [$tahun], 0
);

$judul = 'Sakit, izin, cuti';
require __DIR__ . '/../../../layout/kepala.php';
?>

<div class="panel">
  <div class="panel-isi">
    <div class="baris baris--sela" style="margin-bottom:var(--s3)">
      <span class="kecil redup"><?= $pending ?> menunggu persetujuan</span>
      <?php if (peran() === 'Admin'): ?>
        <a class="btn btn--kecil btn--utama" href="?module=tambah_cuti&tahun=<?= e($tahun) ?>">
          <?= ikon('tambah') ?> Buat
        </a>
      <?php endif; ?>
    </div>

    <form method="get" class="baris" style="gap:var(--s2)">
      <input type="hidden" name="module" value="cuti">
      <select name="tahun" class="pilih-bulan pilih-tahun" onchange="this.form.submit()" aria-label="Tahun">
        <?php for ($y = (int) date('Y'); $y >= (int) date('Y') - 5; $y--): ?>
          <option value="<?= $y ?>" <?= (int) $tahun === $y ? 'selected' : '' ?>><?= $y ?></option>
        <?php endfor; ?>
      </select>
      <select name="status" class="pilih-bulan" onchange="this.form.submit()" aria-label="Status" style="flex:1">
        <option value="">Semua status</option>
        <?php foreach (['Pending' => 'Menunggu', 'Diterima' => 'Diterima', 'Ditolak' => 'Ditolak'] as $v => $l): ?>
          <option value="<?= $v ?>" <?= $status === $v ? 'selected' : '' ?>><?= $l ?></option>
        <?php endforeach; ?>
      </select>
    </form>
  </div>
</div>

<?php if (!$daftar): ?>
  <div class="panel">
    <div class="kosong">
      <h3>Tidak ada pengajuan</h3>
      <p>Belum ada data untuk filter ini.</p>
    </div>
  </div>
<?php else: ?>
  <div class="panel">
    <div class="panel-isi panel-isi--rapat">
      <?php foreach ($daftar as $d):
        $kelas = ((($d['status']) === 'Diterima') ? ('hadir') : ((($d['status']) === 'Ditolak') ? ('alpha') : ('tunggu')));
      ?>
        <a class="baris" href="?module=detail_cuti&id=<?= (int) $d['id'] ?>"
           style="padding:var(--s3) var(--s4);border-bottom:1px solid var(--line);
                  color:inherit;text-decoration:none">
          <span style="flex:1;min-width:0">
            <span class="tebal" style="display:block;overflow:hidden;
                  text-overflow:ellipsis;white-space:nowrap">
              <?= e($d['nama'] ?? $d['id_karyawan']) ?>
            </span>
            <span class="mini redup">
              <?= e($d['jenis_pengajuan']) ?> ·
              <?= e(tgl($d['tgl_mulai'], 'sedang')) ?>
              <?php if ($d['tgl_mulai'] !== $d['tgl_selesai']): ?>
                – <?= e(tgl($d['tgl_selesai'], 'sedang')) ?>
              <?php endif; ?>
              · <?= (int) $d['jumlah_hari'] ?> hari
            </span>
          </span>
          <span class="status status--<?= $kelas ?>"><?= e($d['status']) ?></span>
          <?= ikon('maju', 'ikon') ?>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
