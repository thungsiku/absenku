<?php
/**
 * Notifikasi karyawan — status dibaca disimpan di database.
 */
wajib_masuk(['Karyawan']);

$nip     = nip();
$periode = date('m-Y');
$items   = [];

$onday = qall(
    "SELECT * FROM onday_temp WHERE id_karyawan = ? ORDER BY tanggal DESC LIMIT 20",
    [$nip]
);
foreach ($onday as $o) {
    $st = $o['status'] ?: 'Pending';
    $items[] = [
        'id'     => 'onday-' . (int) ($o['id'] ?? 0),
        'waktu'  => $o['tanggal'],
        'judul'  => 'On day ' . tgl($o['tanggal'], 'sedang'),
        'teks'   => $st === 'Pending' ? 'Menunggu persetujuan admin'
                  : ($st === 'Setuju' || $st === 'Disetujui' ? 'Disetujui' : 'Ditolak — off day tetap berlaku'),
        'status' => $st === 'Pending' ? 'tunggu' : (($st === 'Setuju' || $st === 'Disetujui') ? 'hadir' : 'alpha'),
        'href'   => '?module=ajukan_spesial&key=on&periode=' . urlencode($o['periode'] ?: $periode),
    ];
}

$cuti = qall(
    "SELECT MIN(id) AS id, jenis_pengajuan, tgl_mulai, tgl_selesai, MIN(status) AS status, COUNT(*) AS n
       FROM permohonan_cuti WHERE id_karyawan = ?
      GROUP BY jenis_pengajuan, tgl_mulai, tgl_selesai
      ORDER BY tgl_mulai DESC LIMIT 15",
    [$nip]
);
foreach ($cuti as $c) {
    $st = $c['status'] ?: 'Pending';
    $items[] = [
        'id'     => 'cuti-' . (int) $c['id'],
        'waktu'  => $c['tgl_mulai'],
        'judul'  => $c['jenis_pengajuan'] . ' · ' . (int) $c['n'] . ' hari',
        'teks'   => tgl($c['tgl_mulai'], 'sedang')
                 . ($c['tgl_mulai'] !== $c['tgl_selesai'] ? ' – ' . tgl($c['tgl_selesai'], 'sedang') : '')
                 . ' · ' . $st,
        'status' => $st === 'Diterima' ? 'hadir' : ($st === 'Ditolak' ? 'alpha' : 'tunggu'),
        'href'   => '?module=detail_cuti&id=' . (int) $c['id'],
    ];
}

$target = qall(
    "SELECT * FROM target WHERE nip = ? ORDER BY tanggal DESC LIMIT 15",
    [$nip]
);
foreach ($target as $t) {
    $st = $t['status'] ?: 'Pending';
    $items[] = [
        'id'     => 'target-' . (int) $t['id'],
        'waktu'  => $t['tanggal'],
        'judul'  => 'Target ' . tgl($t['tanggal'], 'sedang'),
        'teks'   => (!empty($t['keterangan']) ? $t['keterangan'] . ' · ' : '') . $st
                 . ((int) ($t['nominal'] ?? 0) > 0 ? ' · Rp ' . rp($t['nominal']) : ''),
        'status' => $st === 'Disetujui' ? 'hadir' : ($st === 'Ditolak' ? 'alpha' : 'tunggu'),
        'href'   => '?module=target&periode=' . urlencode($t['bulan'] ?: $periode),
    ];
}

$slip = q1(
    'SELECT take_home, periode FROM gaji_rekap WHERE id_karyawan = ? AND periode = ? LIMIT 1',
    [$nip, $periode]
);
if ($slip) {
    $items[] = [
        'id'     => 'slip-' . $periode,
        'waktu'  => date('Y-m-d'),
        'judul'  => 'Slip gaji ' . nama_periode($periode),
        'teks'   => 'Take home Rp ' . rp($slip['take_home']),
        'status' => 'hadir',
        'href'   => '?module=detail_payroll&periode=' . urlencode($periode),
    ];
}

usort($items, fn($a, $b) => strcmp($b['waktu'], $a['waktu']));

$dibaca_map = notif_map_dibaca($nip);
$n_belum = 0;
foreach ($items as $it) {
    if (empty($dibaca_map[$it['id']])) $n_belum++;
}

$judul = 'Notifikasi';
$balik = '?module=home';
require __DIR__ . '/../../layout/kepala.php';
?>

<?php if (!$items): ?>
  <div class="panel">
    <div class="kosong">
      <h3>Belum ada notifikasi</h3>
      <p>Status on day, cuti, target, dan slip gaji akan muncul di sini.</p>
    </div>
  </div>
<?php else: ?>
  <div class="aksi-baris" style="margin-bottom:var(--s3);display:flex;gap:8px;align-items:center;justify-content:space-between">
    <span class="mini redup" id="ket-notif-sisa"><?= $n_belum > 0 ? $n_belum . ' belum dibaca' : 'Semua sudah dibaca' ?></span>
    <button type="button" class="btn btn--kecil btn--garis" id="btn-baca-semua" <?= $n_belum === 0 ? 'disabled' : '' ?>>
      <?= ikon('centang') ?> Baca semua
    </button>
  </div>

  <div class="panel">
    <div class="panel-isi panel-isi--rapat" id="daftar-notif">
      <?php foreach ($items as $n):
        $sudah = !empty($dibaca_map[$n['id']]);
      ?>
        <a class="baris notif-row <?= $sudah ? 'is-read' : 'is-unread' ?>"
           href="<?= e($n['href']) ?>"
           data-notif-id="<?= e($n['id']) ?>"
           style="padding:var(--s3) var(--s4);border-bottom:1px solid var(--line);
                  color:inherit;text-decoration:none;align-items:flex-start;gap:12px">
          <span class="notif-dot" aria-hidden="true"></span>
          <span style="flex:1;min-width:0">
            <span class="tebal" style="display:block"><?= e($n['judul']) ?></span>
            <span class="mini redup"><?= e($n['teks']) ?></span>
            <span class="mini notif-status"><?= $sudah ? 'Sudah dibaca' : 'Belum dibaca' ?></span>
          </span>
          <span class="status status--<?= e($n['status']) ?>">
            <?= e($n['status'] === 'tunggu' ? 'Pending' : ($n['status'] === 'hadir' ? 'OK' : 'Tolak')) ?>
          </span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>

  <script>
  (function () {
    function setBadge(n) {
      var btn = document.getElementById('btn-lonceng');
      if (!btn) return;
      var badge = document.getElementById('badge-lonceng');
      n = parseInt(n, 10) || 0;
      if (n <= 0) {
        if (badge) badge.remove();
        return;
      }
      if (!badge) {
        badge = document.createElement('span');
        badge.className = 'badge-lonceng';
        badge.id = 'badge-lonceng';
        btn.appendChild(badge);
      }
      badge.textContent = n > 99 ? '99+' : String(n);
    }
    function ketSisa(n) {
      var el = document.getElementById('ket-notif-sisa');
      if (el) el.textContent = n > 0 ? (n + ' belum dibaca') : 'Semua sudah dibaca';
      var btn = document.getElementById('btn-baca-semua');
      if (btn) btn.disabled = n <= 0;
    }
    function hitungBelum() {
      return document.querySelectorAll('#daftar-notif .notif-row.is-unread').length;
    }
    function tandaiLokal(a) {
      a.classList.add('is-read');
      a.classList.remove('is-unread');
      var st = a.querySelector('.notif-status');
      if (st) st.textContent = 'Sudah dibaca';
    }

    document.getElementById('daftar-notif').addEventListener('click', function (e) {
      var a = e.target.closest('[data-notif-id]');
      if (!a || a.classList.contains('is-read')) return;
      var id = a.getAttribute('data-notif-id');
      tandaiLokal(a);
      var sisa = hitungBelum();
      setBadge(sisa);
      ketSisa(sisa);
      fetch('?module=tandai_notif&id=' + encodeURIComponent(id), {
        method: 'GET', credentials: 'same-origin', cache: 'no-store', keepalive: true
      }).then(function (r) { return r.json(); }).then(function (j) {
        if (j && typeof j.sisa === 'number') {
          setBadge(j.sisa);
          ketSisa(j.sisa);
        }
      }).catch(function () {});
    });

    var bacaSemua = document.getElementById('btn-baca-semua');
    if (bacaSemua) {
      bacaSemua.addEventListener('click', function () {
        bacaSemua.disabled = true;
        bacaSemua.textContent = 'Memproses…';
        fetch('?module=tandai_semua_notif', {
          method: 'POST', credentials: 'same-origin', cache: 'no-store'
        }).then(function (r) { return r.json(); }).then(function (j) {
          document.querySelectorAll('#daftar-notif .notif-row').forEach(tandaiLokal);
          setBadge(0);
          ketSisa(0);
          bacaSemua.textContent = 'Baca semua';
        }).catch(function () {
          bacaSemua.disabled = false;
          bacaSemua.textContent = 'Baca semua';
        });
      });
    }
  })();
  </script>
<?php endif; ?>

<?php require __DIR__ . '/../../layout/kaki.php'; ?>
