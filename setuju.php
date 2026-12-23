<?php
/**
 * setuju.php — halaman persetujuan pimpinan dari tautan WhatsApp.
 *
 * Tautan berisi token bertanda tangan (berlaku 7 hari) untuk SATU pengajuan.
 * Membuka tautan hanya MENAMPILKAN rincian; keputusan baru dijalankan setelah
 * tombol ditekan (POST). Ini penting karena WhatsApp membuka tautan sendiri
 * untuk membuat pratinjau — tanpa langkah ini pengajuan bisa tersetujui
 * otomatis.
 */

declare(strict_types=1);

require_once __DIR__ . '/core/bootstrap.php';

header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');

$token = (string) ($_POST['t'] ?? $_GET['t'] ?? '');
$cek   = $token !== '' ? wa_token_cek($token) : null;
$hasil = null;
$a     = null;

if ($cek) {
    [$jenis, $id] = $cek;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $aksi = (string) ($_POST['aksi'] ?? '');
        if ($aksi === 'setujui' || $aksi === 'tolak') {
            $hasil = wa_putuskan($jenis, $id, $aksi === 'setujui', 'Pimpinan (tautan WA)');
        }
    }
    $a = wa_ajuan($jenis, $id);
}

$nama_app = (string) ($GLOBALS['apsname'] ?? 'AbsenKu');
?><!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Persetujuan — <?= e($nama_app) ?></title>
<style>
  :root{--bg:#f4f6fb;--kartu:#fff;--teks:#1d2433;--redup:#6b7385;--garis:#e3e7ef;--hijau:#14a05a;--merah:#d64545;--biru:#2f6bed}
  @media (prefers-color-scheme: dark){:root{--bg:#0f131b;--kartu:#181e2a;--teks:#e8ecf4;--redup:#94a0b6;--garis:#263043}}
  *{box-sizing:border-box}
  body{margin:0;font:16px/1.5 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:var(--bg);color:var(--teks);padding:24px 16px}
  .kartu{max-width:460px;margin:0 auto;background:var(--kartu);border:1px solid var(--garis);border-radius:16px;padding:22px}
  h1{font-size:1.15rem;margin:0 0 4px}
  .sub{color:var(--redup);font-size:.9rem;margin:0 0 18px}
  dl{margin:0 0 18px;display:grid;grid-template-columns:auto 1fr;gap:8px 14px}
  dt{color:var(--redup);font-size:.9rem}
  dd{margin:0;font-weight:500;word-break:break-word}
  .tombol{display:flex;gap:10px}
  button{flex:1;border:0;border-radius:12px;padding:14px;font:600 1rem system-ui,sans-serif;color:#fff;cursor:pointer}
  .ya{background:var(--hijau)} .tidak{background:var(--merah)}
  .pesan{border-radius:12px;padding:12px 14px;margin:0 0 16px;font-weight:500}
  .ok{background:rgba(20,160,90,.12);color:var(--hijau)} .info{background:rgba(47,107,237,.12);color:var(--biru)} .gagal{background:rgba(214,69,69,.12);color:var(--merah)}
  .status{display:inline-block;padding:2px 10px;border-radius:99px;background:var(--garis);font-size:.85rem}
  img{max-width:100%;border-radius:10px;margin:0 0 16px}
  .kecil{color:var(--redup);font-size:.82rem;margin:16px 0 0}
</style>
</head>
<body>
<div class="kartu">
<?php if (!$cek): ?>
  <h1>Tautan tidak berlaku</h1>
  <p class="sub">Tautan persetujuan ini salah, rusak, atau sudah lewat <?= WA_TAUTAN_HARI ?> hari. Silakan proses pengajuan dari panel admin <?= e($nama_app) ?>.</p>
<?php elseif (!$a): ?>
  <h1>Pengajuan tidak ditemukan</h1>
  <p class="sub">Mungkin sudah dihapus oleh admin.</p>
<?php else: ?>
  <h1>Pengajuan <?= e($a['judul']) ?></h1>
  <p class="sub"><?= e($nama_app) ?> · kode <?= e($a['jenis'] . $a['id']) ?></p>

  <?php if ($hasil): ?>
    <div class="pesan <?= $hasil[0] ? 'ok' : 'info' ?>"><?= e($hasil[1]) ?></div>
  <?php endif; ?>

  <dl>
    <dt>Nama</dt><dd><?= e($a['nama']) ?> <span style="color:var(--redup)">(<?= e($a['nip']) ?>)</span></dd>
    <?php foreach ($a['baris'] as $l => $v): if ($v === '') continue; ?>
      <dt><?= e($l) ?></dt><dd><?= e($v) ?></dd>
    <?php endforeach; ?>
    <dt>Status</dt><dd><span class="status"><?= e($a['status']) ?></span></dd>
  </dl>

  <?php if ($a['foto'] !== ''): ?>
    <img src="<?= e($a['foto']) ?>" alt="Bukti target">
  <?php endif; ?>

  <?php if ($a['pending']): ?>
    <form method="post" class="tombol" onsubmit="return confirm(event.submitter && event.submitter.value === 'tolak' ? 'Tolak pengajuan ini?' : 'Setujui pengajuan ini?')">
      <input type="hidden" name="t" value="<?= e($token) ?>">
      <button type="submit" name="aksi" value="setujui" class="ya">✓ Setujui</button>
      <button type="submit" name="aksi" value="tolak" class="tidak">✕ Tolak</button>
    </form>
    <?php if ($a['jenis'] === 'P'): ?>
      <p class="kecil">Bila disetujui di sini, pinjaman dicatat dengan nominal &amp; usul cicilan karyawan, mode potong Otomatis. Untuk mengubah angkanya, setujui dari panel admin.</p>
    <?php endif; ?>
  <?php elseif (!$hasil): ?>
    <div class="pesan info">Pengajuan ini sudah diproses.</div>
  <?php endif; ?>

  <p class="kecil">Tautan ini khusus untuk pimpinan — jangan diteruskan ke orang lain.</p>
<?php endif; ?>
</div>
</body>
</html>
