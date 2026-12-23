<?php
/**
 * karyawan/module/absen/detail_absen.php — absensi saya, satu periode.
 *
 * Hanya baca. Karyawan melihat catatannya sendiri; koreksi lewat admin.
 * wajib_pemilik() memastikan mengganti ?id= di alamat tidak membuka data
 * orang lain (temuan S-2).
 */

wajib_masuk(['Karyawan']);

$nip = ambil('id') ?: nip();
wajib_pemilik($nip);

$karyawan = q1('SELECT nama, divisi, foto FROM karyawan WHERE nip = ? LIMIT 1', [$nip]);
if (!$karyawan) gagal(404, 'Data karyawan Anda tidak ditemukan.');
$divisi = aturan_divisi($nip);

$periode = periode_sah(ambil('periode') ?: null);
[$bln, $thn] = explode('-', $periode);
$hari_kalender = (int) cal_days_in_month(CAL_GREGORIAN, (int) $bln, (int) $thn);
$hari_ini = date('Y-m-d');

$log = [];
foreach (qall(
    'SELECT * FROM absen_log WHERE id_karyawan = ? AND tanggal BETWEEN ? AND ? ORDER BY tanggal',
    [$nip, "$thn-$bln-01", sprintf('%s-%s-%02d', $thn, $bln, $hari_kalender)]
) as $r) {
    $log[$r['tanggal']] = $r;
}

$r = ['hadir' => 0, 'alpha' => 0, 'offday' => 0, 'onday' => 0, 'izin' => 0,
      'cuti' => 0, 'sakit' => 0, 'libur' => 0, 'telat' => 0, 'cepat' => 0,
      'lembur' => 0];

$baris = [];
for ($d = $hari_kalender; $d >= 1; $d--) {
    $tanggal = sprintf('%s-%s-%02d', $thn, $bln, $d);
    $a   = $log[$tanggal] ?? null;
    if ($tanggal > $hari_ini && !$a) continue; // tampilkan log masa depan yang sudah tercatat

    $ket = $a ? trim((string) $a['keterangan']) : '';
    $k   = strtolower($ket);

    $berketerangan = in_array($k, ['sakit','izin','cuti','offday','ln','libur','onday','onday sukses'], true);
    if (!$berketerangan && (!$a || $a['absen_masuk'] === '')) {
        $k = 'mangkir';
        $ket = $ket ?: 'Mangkir';
    } elseif (!$berketerangan && $a && $a['absen_masuk'] !== '' && $k === '') {
        $k = 'hadir';
        $ket = 'Hadir';
    }

    switch ($k) {
        case 'hadir':
        case 'hadir sebagian':
            $r['hadir']++;
            break;
        case 'proses':
        case 'pending':
            if ($a && $a['absen_masuk'] !== '') $r['hadir']++;
            break;
        case 'mangkir':
        case 'alpha':
            $r['alpha']++;
            break;
        case 'offday':
            $r['offday']++;
            break;
        case 'onday':
        case 'onday sukses':
            $r['onday']++;
            break;
        case 'izin':
            $r['izin']++;
            break;
        case 'cuti':
            $r['cuti']++;
            break;
        case 'sakit':
            $r['sakit']++;
            break;
        case 'ln':
        case 'libur':
            $r['libur']++;
            break;
    }

    if ($a) {
        $r['telat']       += (int) $a['nominal_terlambat'];
        $r['cepat']       += (int) $a['nominal_cepat'];
        $r['lembur']      += (int) $a['nominal_lembur'];
    }

    $kelas = in_array($k, ['hadir', 'hadir sebagian'], true) ? 'hadir' : kelas_status($k);
    $baris[] = ['tanggal' => $tanggal, 'ket' => $ket, 'kelas' => $kelas, 'log' => $a];
}

$judul = 'Riwayat Absen';
$balik = '';
require __DIR__ . '/../../../layout/kepala.php';
?>

<div class="riwayat-pilih-area">
  <button type="button" class="riwayat-pilih-bulan"
          data-periode-trigger="riwayat-periode" aria-controls="riwayat-periode">
    <?= ikon('kalender') ?>
    <span><?= e(nama_periode($periode)) ?></span>
  </button>
  <input id="riwayat-periode" class="riwayat-input-bulan" type="month"
         data-periode aria-label="Pilih periode"
         value="<?= e(substr($periode, 3) . '-' . substr($periode, 0, 2)) ?>" tabindex="-1">
</div>

<div class="riwayat-finansial">
  <div class="riwayat-finansial-item riwayat-finansial-item--telat">
    <span><?= ikon('peringatan') ?> Telat</span>
    <strong>−Rp <?= rp($r['telat']) ?></strong>
  </div>
  <div class="riwayat-finansial-item riwayat-finansial-item--lembur">
    <span><?= ikon('dompet') ?> Lembur</span>
    <strong>+Rp <?= rp($r['lembur']) ?></strong>
  </div>
  <div class="riwayat-finansial-item riwayat-finansial-item--cepat">
    <span><?= ikon('jam') ?> Cepat pulang</span>
    <strong>−Rp <?= rp($r['cepat']) ?></strong>
  </div>
</div>

<div class="riwayat-status-ringkasan" aria-label="Ringkasan status kehadiran">
  <?php foreach ([
      ['hadir', 'Hadir', $r['hadir']],
      ['alpha', 'Mangkir', $r['alpha']],
      ['izin', 'Izin', $r['izin']],
      ['cuti', 'Cuti', $r['cuti']],
      ['sakit', 'Sakit', $r['sakit']],
      ['offday', 'Offday', $r['offday']],
      ['onday', 'Onday', $r['onday']],
      ['libur', 'Libur', $r['libur']],
  ] as [$jenis, $label, $jumlah]): ?>
    <button type="button" class="riwayat-status-chip riwayat-status-chip--<?= e($jenis) ?>"
            data-riwayat-filter="<?= e($jenis) ?>" aria-pressed="false"
            aria-label="<?= e($label . ': ' . $jumlah) ?>">
      <i aria-hidden="true"></i> <?= e($label) ?>: <?= (int) $jumlah ?>
    </button>
  <?php endforeach; ?>
</div>

<section class="riwayat-absen">
  <?php if (!$baris): ?>
    <div class="kosong"><h3>Belum ada catatan</h3>
      <p>Catatan muncul setiap kali Anda absen masuk.</p></div>
  <?php else: ?>
    <?php foreach ($baris as $b):
      $a = $b['log'];
      $masuk = jam($a['absen_masuk'] ?? '');
      $plg = jam($a['absen_keluar'] ?? '');
      $status = $b['ket'] ?: ($a && $masuk !== '–' ? 'Hadir' : 'Mangkir');
      $tanggal_lengkap = explode(', ', tgl($b['tanggal']), 2);
      $tanggal_label = ($tanggal_lengkap[0] ?? '') . ', ' . tgl($b['tanggal'], 'sedang');
      $jadwal = $divisi
          ? jam($divisi['waktu_masuk']) . ' - ' . jam($divisi['waktu_keluar'])
          : 'Jadwal belum diatur';
      $rincian_waktu = $masuk !== '–'
          ? 'Masuk ' . $masuk . ' · ' . ($plg !== '–' ? 'Pulang ' . $plg : 'Belum pulang')
          : '';
      $nilai_telat = (int) ($a['nominal_terlambat'] ?? 0);
      $menit_telat = (int) ($a['terlambat'] ?? 0);
      $nilai_lembur = (int) ($a['nominal_lembur'] ?? 0);
      $menit_lembur = (int) ($a['lembur'] ?? 0);
      $nilai_cepat = (int) ($a['nominal_cepat'] ?? 0);
      $menit_cepat = (int) ($a['pulang_cepat'] ?? 0);
      $ket_filter = strtolower(trim((string) $b['ket']));
      $filter_status = match (true) {
          in_array($ket_filter, ['hadir', 'hadir sebagian', 'proses', 'pending'], true) => 'hadir',
          in_array($ket_filter, ['mangkir', 'alpha'], true) => 'alpha',
          in_array($ket_filter, ['onday', 'onday sukses'], true) => 'onday',
          in_array($ket_filter, ['ln', 'libur'], true) => 'libur',
          default => $ket_filter,
      };
      $href = $a
          ? '?module=lihat_foto&id=' . (int) $a['id'] . '&periode=' . urlencode($periode)
          : '?module=lihat_foto&tanggal=' . urlencode($b['tanggal']) . '&periode=' . urlencode($periode);
    ?>
      <a class="riwayat-kartu" href="<?= e($href) ?>" data-status="<?= e($filter_status) ?>">
        <div class="riwayat-kartu-grid">
          <img class="riwayat-avatar" src="<?= e(url_foto_karyawan($karyawan['foto'] ?? null)) ?>"
               alt="" width="44" height="44">
          <div class="riwayat-kartu-info">
            <h2><?= e($tanggal_label) ?></h2>
            <?php if ($rincian_waktu !== ''): ?>
              <p><?= e($rincian_waktu) ?></p>
            <?php endif; ?>
            <p>Shift: <?= e($jadwal) ?></p>
          </div>
          <div class="riwayat-kartu-kanan">
            <span class="status status--<?= e($b['kelas']) ?>"><?= e($status) ?></span>
            <?php if ($nilai_telat > 0): ?>
              <span class="riwayat-uang riwayat-uang--kurang">−Rp <?= rp($nilai_telat) ?> Telat</span>
            <?php elseif ($menit_telat > 0): ?>
              <span class="riwayat-uang riwayat-uang--kurang">Telat <?= $menit_telat ?> menit</span>
            <?php endif; ?>
            <?php if ($nilai_lembur > 0): ?>
              <span class="riwayat-uang riwayat-uang--lebih">+Rp <?= rp($nilai_lembur) ?> Lembur</span>
            <?php endif; ?>
            <?php if ($nilai_cepat > 0): ?>
              <span class="riwayat-uang riwayat-uang--kurang">−Rp <?= rp($nilai_cepat) ?> Cepat pulang</span>
            <?php elseif ($menit_cepat > 0): ?>
              <span class="riwayat-uang riwayat-uang--kurang">Cepat pulang <?= $menit_cepat ?> menit</span>
            <?php endif; ?>
          </div>
        </div>
      </a>
    <?php endforeach; ?>
    <div class="kosong" data-riwayat-filter-empty hidden>
      <p>Tidak ada tanggal dengan status ini pada periode tersebut.</p>
    </div>
  <?php endif; ?>
</section>

<script>
(() => {
  const filters = document.querySelectorAll('[data-riwayat-filter]');
  const cards = document.querySelectorAll('.riwayat-kartu[data-status]');
  const empty = document.querySelector('[data-riwayat-filter-empty]');
  let active = '';

  filters.forEach((filter) => {
    filter.addEventListener('click', () => {
      const selected = filter.dataset.riwayatFilter;
      active = active === selected ? '' : selected;

      filters.forEach((item) => {
        item.setAttribute('aria-pressed', String(item.dataset.riwayatFilter === active));
      });

      let visible = 0;
      cards.forEach((card) => {
        const show = !active || card.dataset.status === active;
        card.hidden = !show;
        if (show) visible++;
      });

      if (empty) empty.hidden = visible !== 0;
    });
  });
})();
</script>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
