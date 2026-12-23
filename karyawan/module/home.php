<?php
/**
 * Beranda interaktif: status absen, slider gaji 6 bulan, kartu perolehan.
 */

$judul   = 'Beranda';
$balik   = '';
$nip     = nip();
$wp_path = __DIR__ . '/../../dist/img/wallpaper/wp_' . preg_replace('/\D/', '', (string)$nip) . '.jpg';
$wp_server = is_file($wp_path)
    ? url('dist/img/wallpaper/wp_' . preg_replace('/\D/', '', (string)$nip) . '.jpg') . '?t=' . filemtime($wp_path)
    : '';
$periode = date('m-Y');
$divisi  = aturan_divisi($nip);
$tgl     = date('Y-m-d');

$hari_ini = q1(
    'SELECT * FROM absen_log WHERE id_karyawan = ? AND tanggal = ? LIMIT 1',
    [$nip, $tgl]
);
$sudah_masuk  = $hari_ini && $hari_ini['absen_masuk']  !== '';
$sudah_pulang = $hari_ini && $hari_ini['absen_keluar'] !== '';
$hari_libur   = $hari_ini && in_array($hari_ini['keterangan'],
                    ['Offday', 'LN', 'Cuti', 'Izin', 'Sakit'], true);

if ($hari_libur) {
    $status_teks = 'Hari ' . ($hari_ini['keterangan'] ?? 'libur');
    $status_kelas = 'libur';
} elseif ($sudah_masuk && $sudah_pulang) {
    $status_teks = 'Absen lengkap';
    $status_kelas = 'hadir';
} elseif ($sudah_masuk) {
    $status_teks = 'Sudah masuk · belum pulang';
    $status_kelas = 'tunggu';
} else {
    $status_teks = 'Belum absen masuk';
    $status_kelas = 'alpha';
}

/* 6 bulan terakhir (periode MM-YYYY) */
$bulan_list = [];
for ($i = 0; $i < 6; $i++) {
    $ts = strtotime(date('Y-m-01') . " -$i month");
    $bulan_list[] = date('m-Y', $ts);
}
$kartu_warna = ['cc-ungu', 'cc-pink', 'cc-biru', 'cc-teal', 'cc-oranye', 'cc-hitam'];
$slip_map = [];
$ph = implode(',', array_fill(0, count($bulan_list), '?'));
$rows = qall(
    "SELECT * FROM gaji_rekap WHERE id_karyawan = ? AND periode IN ($ph)",
    array_merge([$nip], $bulan_list)
);
foreach ($rows as $r) {
    $slip_map[$r['periode']] = $r;
}

$rekap = q1(
    'SELECT * FROM absen_rekap WHERE id_karyawan = ? AND periode = ? LIMIT 1',
    [$nip, $periode]
);
$gapok = (int) qval(
    'SELECT gapok FROM gaji_master WHERE id_karyawan = ? LIMIT 1',
    [$nip], 0
);
$uang_target = (int) ($divisi['uang_target'] ?? 0);
if ($uang_target <= 0) {
    $uang_target = $gapok;
}

$n_target = (int) qval(
    "SELECT COUNT(*) FROM target WHERE nip = ? AND bulan = ? AND status = 'Disetujui'",
    [$nip, $periode], 0
);
$n_onday = (int) ($rekap['total_on_day'] ?? qval(
    "SELECT COUNT(*) FROM absen_log WHERE id_karyawan = ? AND periode = ? AND keterangan = 'Onday'",
    [$nip, $periode], 0
));
$n_overday = (int) ($rekap['overday'] ?? 0);
$n_hadir = (int) ($rekap['hadir'] ?? qval(
    "SELECT COUNT(*) FROM absen_log WHERE id_karyawan = ? AND periode = ? AND keterangan IN ('Hadir','Onday')",
    [$nip, $periode], 0
));

$est_target  = $n_target * ($uang_target ?: $gapok);
$est_onday   = $n_onday * $gapok;
$est_overday = $n_overday * $gapok;
$slip_ini    = $slip_map[$periode] ?? null;
$bonus_hadir = $slip_ini ? (int) $slip_ini['bonus_kehadiran'] : 0;
$bonus_tahun = $slip_ini ? (int) $slip_ini['bonus_tahunan'] : 0;

$n_onday_p = (int) qval(
    "SELECT COUNT(*) FROM onday_temp WHERE id_karyawan = ? AND periode = ? AND status = 'Pending'",
    [$nip, $periode], 0
);
$awal_bulan = date('Y-m-01');
$akhir_bulan = date('Y-m-t');
$n_cuti_p  = (int) qval(
    "SELECT COUNT(*) FROM (
        SELECT 1 FROM permohonan_cuti
         WHERE id_karyawan = ? AND status = 'Pending'
           AND tgl_mulai <= ? AND tgl_selesai >= ?
        GROUP BY jenis_pengajuan, tgl_mulai, tgl_selesai) x",
    [$nip, $akhir_bulan, $awal_bulan], 0
);
$n_target_p = (int) qval(
    "SELECT COUNT(*) FROM target WHERE nip = ? AND bulan = ? AND status = 'Pending'",
    [$nip, $periode], 0
);
$n_notif = $n_onday_p + $n_cuti_p + $n_target_p;

/* Ringkasan absensi bulan ini */
$n_sakit = (int) ($rekap['sakit'] ?? qval(
    "SELECT COUNT(*) FROM absen_log WHERE id_karyawan = ? AND periode = ? AND keterangan = 'Sakit'",
    [$nip, $periode], 0));
$n_izin = (int) ($rekap['izin'] ?? qval(
    "SELECT COUNT(*) FROM absen_log WHERE id_karyawan = ? AND periode = ? AND keterangan = 'Izin'",
    [$nip, $periode], 0));
$n_cuti = (int) ($rekap['cuti'] ?? qval(
    "SELECT COUNT(*) FROM absen_log WHERE id_karyawan = ? AND periode = ? AND keterangan = 'Cuti'",
    [$nip, $periode], 0));
$n_off = (int) ($rekap['total_off_day'] ?? qval(
    "SELECT COUNT(*) FROM absen_log WHERE id_karyawan = ? AND periode = ? AND keterangan = 'Offday'",
    [$nip, $periode], 0));
$n_telat = (int) qval(
    "SELECT COUNT(*) FROM absen_log WHERE id_karyawan = ? AND periode = ? AND CAST(terlambat AS UNSIGNED) > 0",
    [$nip, $periode], 0);
$n_cepat = (int) qval(
    "SELECT COUNT(*) FROM absen_log WHERE id_karyawan = ? AND periode = ? AND CAST(pulang_cepat AS UNSIGNED) > 0",
    [$nip, $periode], 0);
$sisa_pinjam = pinjaman_sisa_total($nip);



require __DIR__ . '/../../layout/kepala.php';

$peraturan = '';
try {
    $hey = q1('SELECT peraturan FROM heysoyam WHERE id = 1 LIMIT 1');
    $peraturan = trim((string) ($hey['peraturan'] ?? ''));
} catch (Throwable $e) {}
?>

<section class="jam-panel" id="jam-panel" data-tone="dark">
  <div class="jam-panel-bg" id="jam-panel-bg" aria-hidden="true"></div>
  <div class="jam-panel-isi">
    <div class="tanggal"><?= e(tgl($tgl)) ?></div>
    <div class="clock" data-jam="0"><?= date('H:i:s') ?></div>
    <div class="lokasi" id="status-gps">
      <span class="titik"></span><span id="teks-gps">Mencari lokasi…</span>
    </div>
    <div style="margin-top:var(--s3)">
      <span class="status status--<?= e($status_kelas) ?>"><?= e($status_teks) ?></span>
    </div>
  </div>
</section>

<?php if ($hari_libur): ?>
  <div class="pesan">
    <?= ikon('info') ?>
    <span>Hari ini <strong><?= e($hari_ini['keterangan']) ?></strong>. Tidak perlu absen.</span>
  </div>
<?php elseif ($sudah_masuk && $sudah_pulang): ?>
  <div class="pesan pesan--sukses">
    <?= ikon('centang') ?>
    <span>Masuk <?= e(jam($hari_ini['absen_masuk'])) ?> · Pulang <?= e(jam($hari_ini['absen_keluar'])) ?></span>
  </div>
<?php else: ?>
  <div class="aksi-absen">
    <?php if (!$sudah_masuk): ?>
      <a class="btn btn--masuk btn--tinggi btn--lebar" href="?module=absen_kamera&arah=masuk">
        <?= ikon('masuk-kerja', 'ikon') ?> Absen masuk
      </a>
    <?php else: ?>
      <div class="btn btn--tinggi btn--lebar" aria-disabled="true">
        <?= ikon('centang', 'ikon') ?> Masuk <?= e(jam($hari_ini['absen_masuk'])) ?>
      </div>
    <?php endif; ?>
    <a class="btn btn--pulang btn--tinggi btn--lebar"
       href="<?= $sudah_masuk ? '?module=absen_kamera&arah=keluar' : '#' ?>"
       <?= $sudah_masuk ? '' : 'aria-disabled="true" onclick="return false;"' ?>>
      <?= ikon('pulang', 'ikon') ?> Absen pulang
    </a>
  </div>
  <?php if ($sudah_masuk && (int) ($hari_ini['terlambat'] ?? 0) > 0): ?>
    <div class="pesan pesan--awas">
      <?= ikon('jam') ?>
      <span>Terlambat <?= (int) $hari_ini['terlambat'] ?> menit.</span>
    </div>
  <?php endif; ?>
<?php endif; ?>



<?php if ($peraturan !== ''): ?>
  <div class="marquee-peraturan" aria-label="Peraturan">
    <span><?= e($peraturan) ?></span>
  </div>
<?php endif; ?>

<div class="panel">
  <div class="panel-kepala">
    <h3>Absensi & lainnya</h3>
    <span class="mini redup">Ketuk untuk membuka</span>
  </div>
  <div class="panel-isi">
    <div class="grid-ikon">
      <?php
        $tiles2 = [
          ['info',     'Sakit',    $n_sakit . ' hari', 'tile--merah',  '?module=cuti'],
          ['pesawat',  'Izin',     $n_izin . ' hari',  'tile--oranye', '?module=cuti'],
          ['kalender', 'Cuti',     $n_cuti . ' hari',  'tile--ungu',   '?module=cuti'],
          ['beranda',  'Off day',  $n_off . ' hari',   'tile--abu',    '?module=ajukan_spesial&key=off&periode=' . urlencode($periode)],
          ['jam',      'Telat',    $n_telat . '×',     'tile--kuning', '?module=detail_absen&id=' . urlencode($nip) . '&periode=' . urlencode($periode)],
          ['pulang',   'Cepat',    $n_cepat . '×',     'tile--pink',   '?module=detail_absen&id=' . urlencode($nip) . '&periode=' . urlencode($periode)],
          ['kartu',    'Pinjaman', $sisa_pinjam > 0 ? 'Rp ' . rp($sisa_pinjam) : 'Lunas', 'tile--biru', '?module=ajukan_pinjaman'],
        ];
        foreach ($tiles2 as $tile):
          [$ik, $label, $nilai, $warna, $href] = $tile;
      ?>
        <a class="tile-ikon tile-klik <?= e($warna) ?>" href="<?= e($href) ?>" title="Buka <?= e($label) ?>">
          <div class="tile-ikon-label"><?= e($label) ?></div>
          <div class="tile-ikon-simbol"><?= ikon($ik) ?></div>
          <div class="tile-ikon-nilai"><?= e($nilai) ?></div>
        </a>
      <?php endforeach; ?>
      <button type="button" class="tile-ikon tile--ungu tile-semua" id="btn-semua-perolehan"
              aria-expanded="false" aria-controls="panel-perolehan">
        <div class="tile-ikon-label">Semua</div>
        <div class="tile-ikon-simbol"><?= ikon('semua') ?></div>
        <div class="tile-ikon-nilai" id="teks-semua-perolehan">Tampilkan</div>
      </button>
    </div>
  </div>
</div>

<!-- Perolehan: default sembunyi, dibuka lewat "Semua" -->
<div class="panel" id="panel-perolehan" hidden>
  <div class="panel-kepala">
    <h3>Perolehan <?= e(nama_periode($periode)) ?></h3>
  </div>
  <div class="panel-isi">
    <div class="grid-ikon">
      <?php
        $tiles = [
          ['centang',     'Hadir',       $n_hadir . ' hari', 'tile--hijau', $n_hadir ? 'Kehadiran' : '', '?module=detail_absen&id=' . urlencode($nip) . '&periode=' . urlencode($periode)],
          ['grafik',      'Target',      'Rp ' . rp($est_target), 'tile--ungu', $n_target . '× disetujui', '?module=target&periode=' . urlencode($periode)],
          ['masuk-kerja', 'On day',      'Rp ' . rp($est_onday), 'tile--biru', $n_onday . ' hari', '?module=ajukan_spesial&key=on&periode=' . urlencode($periode)],
          ['jam',         'Hari lebih',  'Rp ' . rp($est_overday), 'tile--oranye', $n_overday . ' hari', '?module=detail_absen&id=' . urlencode($nip) . '&periode=' . urlencode($periode)],
          ['uang',        'Bonus bulan', $bonus_hadir > 0 ? 'Rp ' . rp($bonus_hadir) : 'Belum', 'tile--emas', '', '?module=penggajian&periode=' . urlencode($periode)],
          ['dompet',      'Bonus tahun', $bonus_tahun > 0 ? 'Rp ' . rp($bonus_tahun) : 'Belum', 'tile--pink', '', '?module=penggajian&periode=' . urlencode($periode)],
        ];
        foreach ($tiles as $tile):
          [$ik, $label, $nilai, $warna, $sub, $href] = $tile;
      ?>
        <a class="tile-ikon tile-klik <?= e($warna) ?>" href="<?= e($href) ?>" title="Buka <?= e($label) ?>">
          <div class="tile-ikon-label"><?= e($label) ?></div>
          <div class="tile-ikon-simbol"><?= ikon($ik) ?></div>
          <div class="tile-ikon-nilai"><?= e($nilai) ?></div>
          <?php if ($sub !== ''): ?>
            <div class="tile-ikon-sub"><?= e($sub) ?></div>
          <?php endif; ?>
        </a>
      <?php endforeach; ?>
    </div>
    <p class="mini redup" style="margin:var(--s3) 0 0">
      Estimasi dari absensi & target. Final mengikuti slip setelah rekap.
    </p>
  </div>
</div>


<!-- Slider gaji di bawah ikon, sebelum riwayat -->
<div class="section-label">Gaji 6 bulan terakhir</div>
<div class="slider-gaji" id="slider-gaji">
  <?php foreach ($bulan_list as $idx => $per):
      $s = $slip_map[$per] ?? null;
      $aktif = $per === $periode;
      $warna = $kartu_warna[$idx % count($kartu_warna)];
      /* periode MM-YYYY → MM/YY */
      [$mm, $yyyy] = array_pad(explode('-', $per, 2), 2, date('Y'));
      $periode_pendek = sprintf('%02d/%s', (int) $mm, substr($yyyy, -2));
      $href = $s
        ? '?module=detail_payroll&periode=' . rawurlencode($per)
        : ($aktif ? '?module=rekap_gaji&periode=' . rawurlencode($per) : '');
  ?>
    <a class="kartu-gaji kartu-cc <?= e($warna) ?><?= $aktif ? ' is-aktif' : '' ?>"
       <?= $href ? 'href="' . e($href) . '"' : 'role="note" aria-disabled="true"' ?>>
      <header class="kartu-cc-header">
        <span class="kartu-cc-logo">
          <img src="<?= url('dist/img/card_gaji/logo.png') ?>" alt="" width="40" height="40">
          <span>Slip Gaji</span>
        </span>
        <img src="<?= url('dist/img/card_gaji/chip.png') ?>" alt="" class="kartu-cc-chip-img" width="52" height="40">
      </header>
      <div class="kartu-cc-details">
        <div class="kartu-cc-nominal">
          <span class="kartu-cc-label">Total Nominal</span>
          <span class="kartu-cc-amount"><?= $s ? 'Rp ' . e(rp($s['take_home'])) : 'Belum terbit' ?></span>
          <span class="kartu-cc-bulan"><?= e(nama_periode($per)) ?></span>
        </div>
        <div class="kartu-cc-valid">
          <span class="kartu-cc-label">Periode</span>
          <span class="kartu-cc-mm"><?= e($periode_pendek) ?></span>
        </div>
      </div>
    </a>
  <?php endforeach; ?>
</div>
<div class="slider-dots" id="slider-dots" aria-hidden="true"></div>

<div class="panel">
  <div class="panel-kepala">
    <h3>Status pengajuan bulan ini</h3>
    <?php if ($n_notif > 0): ?>
      <span class="status status--tunggu"><?= $n_notif ?> menunggu</span>
    <?php else: ?>
      <span class="status status--hadir">Selesai</span>
    <?php endif; ?>
  </div>
  <?php if (!$n_notif): ?>
    <div class="panel-isi">
      <p class="kecil redup" style="margin:0">Tidak ada pengajuan yang menunggu persetujuan bulan ini.</p>
    </div>
  <?php else: ?>
    <div class="panel-isi panel-isi--rapat">
      <div class="menu-list">
        <?php foreach ([
            [
                'jumlah' => $n_cuti_p,
                'ikon' => 'pesawat',
                'warna' => 'ico--oranye',
                'judul' => 'Cuti, izin & sakit',
                'tautan' => '?module=cuti',
            ],
            [
                'jumlah' => $n_onday_p,
                'ikon' => 'masuk-kerja',
                'warna' => 'ico--hijau',
                'judul' => 'On day',
                'tautan' => '?module=ajukan_spesial&key=on&periode=' . urlencode($periode),
            ],
            [
                'jumlah' => $n_target_p,
                'ikon' => 'grafik',
                'warna' => 'ico--ungu',
                'judul' => 'Target',
                'tautan' => '?module=target&periode=' . urlencode($periode),
            ],
        ] as $pengajuan):
            if ($pengajuan['jumlah'] < 1) continue;
        ?>
          <a class="menu-row" href="<?= e($pengajuan['tautan']) ?>">
            <span class="menu-ico <?= e($pengajuan['warna']) ?>"><?= ikon($pengajuan['ikon']) ?></span>
            <span class="menu-teks">
              <b><?= e($pengajuan['judul']) ?></b>
              <small><?= (int) $pengajuan['jumlah'] ?> pengajuan menunggu persetujuan</small>
            </span>
            <span class="status status--tunggu"><?= (int) $pengajuan['jumlah'] ?></span>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>
  <div class="panel-kaki">
    <a href="?module=pengajuan">Lihat semua pengajuan →</a>
  </div>
</div>

<script>
(function () {
  /* Wallpaper jam-panel dari pengaturan */
  
  /* Toggle panel perolehan — slide halus */
  (function () {
    var btn = document.getElementById('btn-semua-perolehan');
    var panel = document.getElementById('panel-perolehan');
    var teks = document.getElementById('teks-semua-perolehan');
    if (!btn || !panel) return;
    panel.classList.add('panel-slide');
    btn.addEventListener('click', function () {
      var buka = !panel.classList.contains('is-buka');
      if (buka) {
        panel.hidden = false;
        panel.removeAttribute('hidden');
        /* force reflow */
        void panel.offsetHeight;
        panel.classList.add('is-buka');
        btn.setAttribute('aria-expanded', 'true');
        btn.classList.add('is-on');
        if (teks) teks.textContent = 'Sembunyikan';
      } else {
        panel.classList.remove('is-buka');
        btn.setAttribute('aria-expanded', 'false');
        btn.classList.remove('is-on');
        if (teks) teks.textContent = 'Tampilkan';
        setTimeout(function () {
          if (!panel.classList.contains('is-buka')) {
            panel.hidden = true;
            panel.setAttribute('hidden', '');
          }
        }, 320);
      }
    });
  })();

  (function applyJamWallpaper() {
    var panel = document.getElementById('jam-panel');
    var bg = document.getElementById('jam-panel-bg');
    if (!panel) return;
    var url = '', tone = 'dark', css = '';
    var serverWp = <?= json_encode($wp_server ?? '') ?>;
    try {
      url = localStorage.getItem('absenku-jam-wallpaper') || serverWp || '';
      tone = localStorage.getItem('absenku-jam-tone') || 'dark';
      css = localStorage.getItem('absenku-jam-css') || '';
    } catch (e) { url = serverWp || ''; }
    panel.setAttribute('data-tone', tone === 'light' ? 'light' : 'dark');
    if (!bg) return;
    if (url) {
      bg.style.backgroundImage = 'url("' + String(url).replace(/"/g, '') + '")';
      panel.classList.add('jam-panel--foto');
    } else if (css) {
      bg.style.backgroundImage = css;
      panel.classList.add('jam-panel--foto');
    }
  })();

  /* Slider gaji auto-loop */
  var track = document.getElementById('slider-gaji');
  var dots  = document.getElementById('slider-dots');
  if (track && dots) {
    var cards = Array.prototype.slice.call(track.querySelectorAll('.kartu-gaji'));
    var idx = 0;
    var timer = null;
    var paused = false;

    function go(i, smooth) {
      if (!cards.length) return;
      idx = ((i % cards.length) + cards.length) % cards.length;
      var left = cards[idx].offsetLeft - track.offsetLeft;
      track.scrollTo({ left: left, behavior: smooth === false ? 'auto' : 'smooth' });
      Array.prototype.forEach.call(dots.querySelectorAll('.slider-dot'), function (d, j) {
        d.classList.toggle('is-on', j === idx);
      });
    }

    dots.innerHTML = '';
    cards.forEach(function (_, i) {
      var d = document.createElement('button');
      d.type = 'button';
      d.className = 'slider-dot' + (i === 0 ? ' is-on' : '');
      d.setAttribute('aria-label', 'Slide ' + (i + 1));
      d.addEventListener('click', function () {
        go(i);
        restart();
      });
      dots.appendChild(d);
    });

    function next() { if (!paused) go(idx + 1); }
    function restart() {
      if (timer) clearInterval(timer);
      timer = setInterval(next, 4200);
    }
    restart();

    track.addEventListener('pointerdown', function () { paused = true; });
    track.addEventListener('pointerup', function () { paused = false; restart(); });
    track.addEventListener('touchstart', function () { paused = true; }, { passive: true });
    track.addEventListener('touchend', function () { paused = false; restart(); }, { passive: true });

    var scrollT;
    track.addEventListener('scroll', function () {
      clearTimeout(scrollT);
      scrollT = setTimeout(function () {
        var mid = track.scrollLeft + track.clientWidth / 2;
        var best = 0, bestDist = Infinity;
        cards.forEach(function (c, i) {
          var cmid = c.offsetLeft - track.offsetLeft + c.offsetWidth / 2;
          var dist = Math.abs(cmid - mid);
          if (dist < bestDist) { bestDist = dist; best = i; }
        });
        idx = best;
        Array.prototype.forEach.call(dots.querySelectorAll('.slider-dot'), function (d, j) {
          d.classList.toggle('is-on', j === best);
        });
      }, 80);
    }, { passive: true });
  }

})();
</script>

<?php require __DIR__ . '/../../layout/kaki.php'; ?>
