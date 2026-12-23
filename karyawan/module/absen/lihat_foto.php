<?php
/**
 * karyawan/module/absen/lihat_foto.php — detail satu hari absen milik sendiri.
 */

wajib_masuk(['Karyawan']);

$id = angka('id');
if ($id > 0) {
    $a = q1('SELECT * FROM absen_log WHERE id = ? LIMIT 1', [$id]);
    if (!$a) gagal(404, 'Catatan absensi tidak ditemukan.');
    wajib_pemilik($a['id_karyawan']);
} else {
    $tanggal = trim((string) ambil('tanggal'));
    $tanggal_obj = DateTimeImmutable::createFromFormat('!Y-m-d', $tanggal);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)
        || !$tanggal_obj
        || $tanggal_obj->format('Y-m-d') !== $tanggal) {
        gagal(400, 'Tanggal absensi tidak sah.');
    }

    $nip = nip();
    wajib_pemilik($nip);
    $a = q1(
        'SELECT * FROM absen_log WHERE id_karyawan = ? AND tanggal = ? LIMIT 1',
        [$nip, $tanggal]
    ) ?? [
        'id_karyawan' => $nip,
        'periode' => $tanggal_obj->format('m-Y'),
        'tanggal' => $tanggal,
        'absen_masuk' => '',
        'absen_keluar' => '',
        'terlambat' => 0,
        'nominal_terlambat' => 0,
        'nominal_cepat' => 0,
        'nominal_lembur' => 0,
        'lembur' => 0,
        'pulang_cepat' => 0,
        'keterangan' => 'Mangkir',
        'foto_masuk' => '',
        'foto_keluar' => '',
        'lokasi_masuk' => '',
        'lokasi_keluar' => '',
    ];
}

$karyawan = q1(
    'SELECT nama, divisi, foto FROM karyawan WHERE nip = ? LIMIT 1',
    [$a['id_karyawan']]
);
if (!$karyawan) gagal(404, 'Data karyawan tidak ditemukan.');
$divisi = aturan_divisi((string) $a['id_karyawan']);

$periode = $a['periode'] ?: date('m-Y', strtotime($a['tanggal']));
$masuk = trim((string) $a['absen_masuk']);
$pulang = trim((string) $a['absen_keluar']);
$telat = (int) $a['terlambat'];
$potongan_telat = (int) ($a['nominal_terlambat'] ?? 0);
$potongan_cepat = (int) ($a['nominal_cepat'] ?? 0);
$bonus_lembur = (int) ($a['nominal_lembur'] ?? 0);
$menit_lembur = (int) ($a['lembur'] ?? 0);
$ket = trim((string) $a['keterangan']);
$status = $ket === 'Proses'
    ? 'Proses'
    : ($telat > 0
        ? 'Terlambat'
        : (in_array(strtolower($ket), ['hadir', 'hadir sebagian'], true)
            ? 'Tepat Waktu'
            : ($ket ?: ($masuk !== '' ? 'Tepat waktu' : 'Belum absen'))));
$status_kelas = $status === 'Terlambat'
    ? 'status--tunggu'
    : 'status--' . kelas_status($ket ?: 'hadir');
$keterangan_telat = $telat > 0 ? $telat . ' menit' : ($masuk !== '' ? 'Tepat waktu' : '—');
$durasi = '—';
$tanggal_lengkap = explode(', ', tgl($a['tanggal']), 2);
$tanggal_label = ($tanggal_lengkap[0] ?? '') . ', ' . tgl($a['tanggal'], 'sedang');
$format_stempel = static function (string $waktu) use ($a): string {
    if ($waktu === '') return '—';
    $tanggal = date('d-m-Y', strtotime($a['tanggal']));
    $jam = preg_match('/^\d{2}:\d{2}:\d{2}$/', $waktu) ? $waktu : jam($waktu);
    return $tanggal . ' ' . $jam;
};

if ($masuk !== '' && $pulang !== '') {
    $mulai = strtotime($a['tanggal'] . ' ' . $masuk);
    $selesai = strtotime($a['tanggal'] . ' ' . $pulang);
    if ($mulai !== false && $selesai !== false) {
        if ($selesai < $mulai) $selesai += 86400;
        $menit_total = (int) floor(($selesai - $mulai) / 60);
        $jam_total = intdiv($menit_total, 60);
        $menit_sisa = $menit_total % 60;
        $durasi = ($jam_total ? $jam_total . ' jam ' : '')
                . ($menit_sisa || !$jam_total ? $menit_sisa . ' menit' : '');
    }
}

$judul = 'Detail Absen';
$balik = '?module=detail_absen&periode=' . urlencode($periode);
require __DIR__ . '/../../../layout/kepala.php';
?>

<section class="detail-absen-profil">
  <img src="<?= e(url_foto_karyawan($karyawan['foto'] ?? null)) ?>"
       alt="" width="56" height="56">
  <div class="detail-absen-profil-info">
    <h2><?= e($karyawan['nama']) ?></h2>
    <p><?= e($karyawan['divisi'] ?: 'Divisi belum ditentukan') ?></p>
  <span><?= e($tanggal_label) ?></span>
  </div>
  <span class="status <?= e($status_kelas) ?>"><?= e($status) ?></span>
</section>

<section class="detail-absen-foto" aria-label="Foto bukti absensi">
  <?php foreach ([
      ['arah' => 'masuk', 'judul' => 'Absen Masuk', 'waktu' => $masuk],
      ['arah' => 'keluar', 'judul' => 'Absen Pulang', 'waktu' => $pulang],
  ] as $bukti):
      $foto = (string) ($a['foto_' . $bukti['arah']] ?? '');
      $foto_url = $foto !== ''
          ? url('karyawan/module/absen_log/upload/' . rawurlencode($foto))
          : '';
      $waktu_label = $bukti['waktu'] !== '' ? jam($bukti['waktu']) : '--:--';
  ?>
    <article class="detail-absen-foto-kartu">
      <div class="detail-absen-foto-kepala">
        <h3><span class="detail-absen-foto-ikon detail-absen-foto-ikon--<?= e($bukti['arah']) ?>">
          <?= ikon('kamera') ?>
        </span>Foto <?= e($bukti['arah'] === 'masuk' ? 'Masuk' : 'Pulang') ?></h3>
        <strong>(<?= e($waktu_label) ?>)</strong>
      </div>
      <?php if ($foto_url !== ''): ?>
        <button type="button" class="detail-absen-foto-gambar detail-absen-foto-buka"
                data-foto-src="<?= e($foto_url) ?>"
                data-foto-alt="Foto <?= e(strtolower($bukti['judul'])) ?>"
                data-foto-caption="<?= e($bukti['judul'] . ' · ' . $format_stempel($bukti['waktu'])) ?>"
                aria-label="Perbesar foto <?= e(strtolower($bukti['judul'])) ?> pukul <?= e($waktu_label) ?>">
          <img src="<?= e($foto_url) ?>" alt="Foto <?= e(strtolower($bukti['judul'])) ?>" loading="lazy">
          <span><?= e($format_stempel($bukti['waktu'])) ?></span>
        </button>
      <?php else: ?>
        <div class="detail-absen-foto-kosong">Foto tidak tersedia</div>
      <?php endif; ?>
    </article>
  <?php endforeach; ?>
</section>

<dialog class="detail-absen-lightbox" id="detail-absen-lightbox" aria-label="Foto bukti absensi">
  <button type="button" class="detail-absen-lightbox-tutup" id="detail-absen-lightbox-tutup"
          aria-label="Tutup foto"><?= ikon('tutup') ?></button>
  <img id="detail-absen-lightbox-img" alt="">
  <p id="detail-absen-lightbox-caption"></p>
</dialog>

<script>
(function () {
  var dialog = document.getElementById('detail-absen-lightbox');
  var gambar = document.getElementById('detail-absen-lightbox-img');
  var caption = document.getElementById('detail-absen-lightbox-caption');
  var tutup = document.getElementById('detail-absen-lightbox-tutup');

  function tutupFoto() {
    if (typeof dialog.close === 'function' && dialog.open) dialog.close();
    else dialog.removeAttribute('open');
  }

  document.querySelectorAll('.detail-absen-foto-buka').forEach(function (tombol) {
    tombol.addEventListener('click', function () {
      gambar.src = tombol.dataset.fotoSrc;
      gambar.alt = tombol.dataset.fotoAlt;
      caption.textContent = tombol.dataset.fotoCaption;
      if (typeof dialog.showModal === 'function') dialog.showModal();
      else dialog.setAttribute('open', '');
    });
  });

  tutup.addEventListener('click', tutupFoto);
  dialog.addEventListener('click', function (event) {
    if (event.target === dialog) tutupFoto();
  });
  dialog.addEventListener('close', function () {
    gambar.removeAttribute('src');
  });
})();
</script>

<section class="panel detail-absen-lokasi">
  <div class="panel-kepala"><h3><?= ikon('peta') ?> Link Lokasi</h3></div>
  <div class="panel-isi">
    <?php
    $lokasi_ditemukan = false;
    foreach ([
        ['arah' => 'masuk', 'judul' => 'Lokasi masuk'],
        ['arah' => 'keluar', 'judul' => 'Lokasi pulang'],
    ] as $lokasi):
        $koordinat = trim((string) ($a['lokasi_' . $lokasi['arah']] ?? ''));
        if ($koordinat === '') continue;
        $lokasi_ditemukan = true;
    ?>
      <div class="detail-absen-lokasi-baris">
        <div>
          <strong><?= e($lokasi['judul']) ?>:</strong>
          <span><?= e($koordinat) ?></span>
        </div>
        <a class="detail-absen-peta" target="_blank" rel="noopener noreferrer"
           href="https://www.google.com/maps?q=<?= rawurlencode($koordinat) ?>">
          Buka di Google Maps ↗
        </a>
      </div>
    <?php endforeach; ?>
    <?php if (!$lokasi_ditemukan): ?>
      <p class="detail-absen-tanpa-data">Data lokasi tidak tersedia.</p>
    <?php endif; ?>
  </div>
</section>

<section class="panel detail-absen-info">
  <div class="panel-kepala"><h3><?= ikon('daftar') ?> Detail Kehadiran</h3></div>
  <div class="panel-isi">
    <div class="data">
      <div><span class="kunci">Nama</span><span class="nilai"><?= e($karyawan['nama']) ?></span></div>
      <div><span class="kunci">Divisi</span><span class="nilai"><?= e($karyawan['divisi'] ?: '—') ?></span></div>
      <div><span class="kunci">Shift</span>
        <span class="nilai"><?= $divisi ? e(jam($divisi['waktu_masuk']) . ' - ' . jam($divisi['waktu_keluar'])) : '—' ?></span>
      </div>
      <div><span class="kunci">Waktu kerja</span><span class="nilai"><?= e($durasi) ?></span></div>
      <div><span class="kunci">Potongan telat</span>
        <span class="nilai">Rp <?= rp($potongan_telat) ?><?= $telat > 0 ? ' (' . e($telat) . ' menit)' : '' ?></span>
      </div>
      <div><span class="kunci">Potongan cepat pulang</span>
        <span class="nilai">Rp <?= rp($potongan_cepat) ?></span>
      </div>
      <div><span class="kunci">Bonus lembur</span>
        <span class="nilai">+Rp <?= rp($bonus_lembur) ?><?= $menit_lembur > 0 ? ' (' . e($menit_lembur) . ' menit)' : '' ?></span>
      </div>
      <div><span class="kunci">Keterlambatan</span>
        <span class="nilai"><?= e($keterangan_telat) ?></span>
      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
