<?php
/**
 * admin/module/aktivitas/aktivitas.php — Log aktivitas karyawan & pimpinan.
 *
 * Dapat diakses Admin dan Staff. Menampilkan filter berdasarkan kategori peran
 * (Semua / Pimpinan / Karyawan), tanggal, dan pencarian kata kunci.
 */

wajib_masuk(['Admin', 'Staff']);
jejak_pastikan_tabel();

$tab     = ambil('tab', 'semua');
$tab_valid = ['semua', 'pimpinan', 'karyawan'];
if (peran() === 'Admin') $tab_valid[] = 'whatsapp';
if (!in_array($tab, $tab_valid, true)) {
    $tab = 'semua';
}
$cari    = ambil('q');
$tanggal = ambil('tanggal');
if ($tanggal !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
    $tanggal = '';
}

$punya_peran = false;
try {
    foreach (qall('SHOW COLUMNS FROM jejak') as $c) {
        if ($c['Field'] === 'peran') { $punya_peran = true; break; }
    }
} catch (Throwable $e) {}

$where = [];
$param = [];

if ($tab === 'pimpinan') {
    if ($punya_peran) {
        $where[] = "(j.peran IN ('Admin','Staff') OR u.level IN ('Admin','Staff'))";
    } else {
        $where[] = "u.level IN ('Admin','Staff')";
    }
} elseif ($tab === 'karyawan') {
    if ($punya_peran) {
        $where[] = "(j.peran = 'Karyawan' OR u.level = 'Karyawan')";
    } else {
        $where[] = "u.level = 'Karyawan'";
    }
}

if ($tanggal !== '') {
    $where[] = 'DATE(j.waktu) = ?';
    $param[] = $tanggal;
}

if ($cari !== '') {
    $where[] = '(j.pelaku LIKE ? OR j.aksi LIKE ? OR j.sasaran LIKE ? OR j.rincian LIKE ? OR COALESCE(u.nama,\'\') LIKE ?)';
    $like = '%' . $cari . '%';
    array_push($param, $like, $like, $like, $like, $like);
}

$sql_where = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$daftar = [];

try {
    if ($tab !== 'whatsapp') {
        $daftar = qall(
            "SELECT j.*, COALESCE(u.nama, j.pelaku) AS nama_pelaku,
                    COALESCE(NULLIF(j.peran, ''), u.level, 'Sistem') AS role_tampil
               FROM jejak j
          LEFT JOIN user u ON u.username = j.pelaku COLLATE utf8mb4_general_ci
          $sql_where
           ORDER BY j.waktu DESC, j.id DESC
              LIMIT 150",
            $param
        );
    }
} catch (Throwable $e) {
    $daftar = [];
}

$wa_riwayat = $tab === 'whatsapp' ? wa_log_terakhir(30) : [];

$judul = 'Log aktivitas';
$balik = '?module=home';
require __DIR__ . '/../../../layout/kepala.php';
?>

<div class="panel">
  <div class="panel-isi">
    <div class="seg-tabs subnav-scroll-tabs" role="tablist" aria-label="Filter kategori log">
      <a class="seg-tab<?= $tab === 'semua' ? ' is-aktif' : '' ?>" href="?module=aktivitas&tab=semua<?= $tanggal ? '&tanggal=' . e($tanggal) : '' ?>">Semua</a>
      <a class="seg-tab<?= $tab === 'pimpinan' ? ' is-aktif' : '' ?>" href="?module=aktivitas&tab=pimpinan<?= $tanggal ? '&tanggal=' . e($tanggal) : '' ?>">Pimpinan</a>
      <a class="seg-tab<?= $tab === 'karyawan' ? ' is-aktif' : '' ?>" href="?module=aktivitas&tab=karyawan<?= $tanggal ? '&tanggal=' . e($tanggal) : '' ?>">Karyawan</a>
      <?php if (peran() === 'Admin'): ?>
        <a class="seg-tab<?= $tab === 'whatsapp' ? ' is-aktif' : '' ?>" href="?module=aktivitas&tab=whatsapp">WhatsApp</a>
      <?php endif; ?>
    </div>

    <?php if ($tab !== 'whatsapp'): ?>
    <form method="get" class="filter-bar" style="margin-top:var(--s3)">
      <input type="hidden" name="module" value="aktivitas">
      <input type="hidden" name="tab" value="<?= e($tab) ?>">
      <div class="filter-grid">
        <input type="text" name="q" value="<?= e($cari) ?>" placeholder="Cari nama, username, aksi, sasaran…" aria-label="Cari log aktivitas">
        <input type="date" name="tanggal" value="<?= e($tanggal) ?>" aria-label="Filter tanggal">
        <button type="submit" class="btn btn--utama"><?= ikon('cari') ?> Filter</button>
      </div>
    </form>
    <?php endif; ?>
  </div>
</div>

<?php if ($tab !== 'whatsapp'): ?>
<div class="panel">
  <div class="panel-kepala">
    <h3><?= $tab === 'pimpinan' ? 'Aktivitas pimpinan' : ($tab === 'karyawan' ? 'Aktivitas karyawan' : 'Semua aktivitas') ?></h3>
    <span class="mini redup"><?= count($daftar) ?> terbaru</span>
  </div>
  <?php if (!$daftar): ?>
    <div class="kosong">
      <h3>Belum ada log aktivitas</h3>
      <p>Aktivitas masuk, absensi, pengajuan, dan perubahan data oleh karyawan maupun pimpinan akan otomatis tercatat di sini.</p>
    </div>
  <?php else: ?>
    <div class="panel-isi panel-isi--rapat">
      <div class="timeline-list">
        <?php foreach ($daftar as $j):
          $role = (string) ($j['role_tampil'] ?? 'Sistem');
          $is_pimpinan = in_array($role, ['Admin', 'Staff'], true);
          $badge_cls = $is_pimpinan ? 'role-badge--pimpinan' : ($role === 'Karyawan' ? 'role-badge--karyawan' : 'role-badge--sistem');
          $aksi = (string) ($j['aksi'] ?? '');
          $ik_log = str_contains($aksi, 'login') ? 'masuk-kerja'
                  : (str_contains($aksi, 'logout') ? 'keluar'
                  : (str_contains($aksi, 'absen') ? 'kalender'
                  : (str_contains($aksi, 'cuti') ? 'pesawat'
                  : (str_contains($aksi, 'user') ? 'orang'
                  : (str_contains($aksi, 'sandi') ? 'gembok' : 'riwayat')))));
          $tone_cls = str_contains($aksi, 'tolak') ? 'tone--merah'
                    : (str_contains($aksi, 'setujui') || str_contains($aksi, 'masuk') ? 'tone--hijau'
                    : ($is_pimpinan ? 'tone--ungu' : 'tone--biru'));
        ?>
          <div class="timeline-item">
            <div class="timeline-ikon <?= e($tone_cls) ?>"><?= ikon($ik_log) ?></div>
            <div class="timeline-isi">
              <div class="timeline-kepala">
                <b class="timeline-judul"><?= e(label_aksi_jejak($aksi)) ?></b>
                <span class="role-badge <?= e($badge_cls) ?>"><?= e($role) ?></span>
              </div>
              <div class="timeline-meta">
                <b><?= e((string) ($j['nama_pelaku'] ?? $j['pelaku'])) ?></b>
                <span class="redup">(@<?= e((string) $j['pelaku']) ?>)</span>
                <?php if (!empty($j['sasaran'])): ?>
                  <span class="redup">→ <?= e((string) $j['sasaran']) ?></span>
                <?php endif; ?>
              </div>
              <?php if (!empty($j['rincian'])): ?>
                <div class="timeline-rincian"><?= e((string) $j['rincian']) ?></div>
              <?php endif; ?>
              <div class="timeline-waktu">
                <?= e(tgl(substr((string) $j['waktu'], 0, 10), 'sedang')) ?> · <?= e(substr((string) $j['waktu'], 11, 5)) ?>
                <?php if (!empty($j['ip'])): ?> · IP <?= e((string) $j['ip']) ?><?php endif; ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php if ($tab === 'whatsapp'): ?>
  <div class="panel" id="riwayat-wa">
    <div class="panel-kepala">
      <h3>Riwayat kirim WA</h3>
      <span class="mini redup"><?= count($wa_riwayat) ?> terbaru</span>
    </div>
    <div class="panel-isi panel-isi--rapat">
      <p class="kecil redup" style="margin:0 0 var(--s3)">30 pengiriman terakhir dari AbsenKu. Status gagal berarti pengiriman ditolak gateway; keterangannya ditampilkan jika tersedia.</p>
      <?php if (!$wa_riwayat): ?>
        <p class="kecil redup">Belum ada riwayat kirim WA.</p>
      <?php endif; ?>
      <?php foreach ($wa_riwayat as $w): ?>
        <div style="padding:8px 0;border-top:1px solid var(--line)">
          <div class="baris baris--sela" style="gap:8px">
            <span class="tebal kecil"><?= e($w['nama'] ?: ($w['tujuan'] !== '' ? '+' . $w['tujuan'] : 'Tanpa nomor')) ?><?php if ($w['nama']): ?> <span class="redup">· +<?= e($w['tujuan']) ?></span><?php endif; ?></span>
            <span class="mini" style="color:<?= $w['berhasil'] ? 'var(--hadir)' : 'var(--alpha)' ?>;white-space:nowrap"><?= $w['berhasil'] ? '✓ terkirim' : '✕ gagal' ?></span>
          </div>
          <div class="mini redup"><?= e(date('d/m H:i', strtotime($w['waktu']))) ?> · <?= e($w['ringkas']) ?></div>
          <?php if (!$w['berhasil'] && $w['keterangan'] !== ''): ?>
            <div class="mini" style="color:var(--alpha)"><?= e($w['keterangan']) ?></div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
