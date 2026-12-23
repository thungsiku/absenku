<?php
/**
 * layout/ikon.php — Ionicons outline / filled.
 */

function ikon(string $nama, string $kelas = 'ikon', bool $filled = false): string
{
    /* Ionicons tidak punya ikon spreadsheet berwarna, jadi yang ini digambar
       sendiri: lembar kerja hijau dengan kisi sel. Sengaja bukan tiruan logo
       Microsoft Excel — bentuk umum, bukan merek. */
    if ($nama === 'excel') {
        $k = htmlspecialchars(trim($kelas . ' ikon-excel'), ENT_QUOTES, 'UTF-8');
        /* stroke:none inline — aturan .ikon di absenku.css memasang
           stroke: currentColor yang diwarisi tiap <rect> dan membuat ikon
           berisi ini tampak kotor. */
        return '<svg class="' . $k . '" viewBox="0 0 24 24" width="1em" height="1em"'
             . ' style="stroke:none" aria-hidden="true" focusable="false">'
             . '<rect x="3" y="3" width="18" height="18" rx="3" fill="#107c41"/>'
             . '<rect x="6" y="7" width="12" height="2.4" rx=".6" fill="#fff" opacity=".92"/>'
             . '<rect x="6" y="11" width="5" height="2.4" rx=".6" fill="#fff" opacity=".92"/>'
             . '<rect x="13" y="11" width="5" height="2.4" rx=".6" fill="#fff" opacity=".92"/>'
             . '<rect x="6" y="15" width="5" height="2.4" rx=".6" fill="#fff" opacity=".6"/>'
             . '<rect x="13" y="15" width="5" height="2.4" rx=".6" fill="#fff" opacity=".6"/>'
             . '</svg>';
    }

    /* Ikon UI tambahan (SVG inline, tanpa CDN) */
    if ($nama === 'bantuan') {
        $k = htmlspecialchars(trim($kelas), ENT_QUOTES, 'UTF-8');
        return '<svg class="' . $k . '" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
             . '<circle cx="12" cy="12" r="9.5"/>'
             . '<path d="M9.4 9.2a2.7 2.7 0 0 1 5.2.9c0 1.8-2.6 2.3-2.6 4"/>'
             . '<circle cx="12" cy="17.2" r=".8" fill="currentColor" stroke="none"/>'
             . '</svg>';
    }
    if ($nama === 'perisai') {
        $k = htmlspecialchars(trim($kelas), ENT_QUOTES, 'UTF-8');
        return '<svg class="' . $k . '" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
             . '<path d="M12 2.5 4.5 5.8v6.1c0 4.6 3.1 8.4 7.5 9.6 4.4-1.2 7.5-5 7.5-9.6V5.8L12 2.5Z"/>'
             . '<path d="m9.2 12.2 2 2 3.8-4.2"/>'
             . '</svg>';
    }
    if ($nama === 'dokumen') {
        $k = htmlspecialchars(trim($kelas), ENT_QUOTES, 'UTF-8');
        return '<svg class="' . $k . '" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
             . '<path d="M14 2.8H7a2 2 0 0 0-2 2v14.4a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8.2L14 2.8Z"/>'
             . '<path d="M14 2.8V8h5.2M8.5 13h7M8.5 16.8h5"/>'
             . '</svg>';
    }
    if ($nama === 'riwayat') {
        $k = htmlspecialchars(trim($kelas), ENT_QUOTES, 'UTF-8');
        return '<svg class="' . $k . '" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
             . '<path d="M3.5 12a8.5 8.5 0 1 0 2.6-6.1L3.5 8.5"/>'
             . '<path d="M3.5 4.5v4h4M12 7.5V12l3 2"/>'
             . '</svg>';
    }
    if ($nama === 'cari') {
        $k = htmlspecialchars(trim($kelas), ENT_QUOTES, 'UTF-8');
        return '<svg class="' . $k . '" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
             . '<circle cx="11" cy="11" r="7"/>'
             . '<path d="m20 20-3.8-3.8"/>'
             . '</svg>';
    }
    if ($nama === 'peringatan') {
        $k = htmlspecialchars(trim($kelas), ENT_QUOTES, 'UTF-8');
        return '<svg class="' . $k . '" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
             . '<circle cx="12" cy="12" r="9.5"/>'
             . '<path d="M12 7.5v5.5"/>'
             . '<circle cx="12" cy="16.8" r=".9" fill="currentColor" stroke="none"/>'
             . '</svg>';
    }

    static $outline = [
        'beranda'      => 'home-outline',
        'orang'        => 'person-outline',
        'kalender'     => 'calendar-outline',
        'jam'          => 'time-outline',
        'grafik'       => 'bar-chart-outline',
        'dompet'       => 'wallet-outline',
        'daftar'       => 'list-outline',
        'pesawat'      => 'airplane-outline',
        'roda'         => 'settings-outline',
        'kartu'        => 'card-outline',
        'uang'         => 'cash-outline',
        'keluar'       => 'log-out-outline',
        'menu'         => 'menu-outline',
        'kembali'      => 'chevron-back-outline',
        'maju'         => 'chevron-forward-outline',
        'tutup'        => 'close-outline',
        'tambah'       => 'add-outline',
        'hapus'        => 'trash-outline',
        'ubah'         => 'create-outline',
        'centang'      => 'checkmark-circle-outline',
        'masuk-kerja'  => 'enter-outline',
        'pulang'       => 'exit-outline',
        'kamera'       => 'camera-outline',
        'peta'         => 'location-outline',
        'cetak'        => 'print-outline',
        'unduh'        => 'download-outline',
        'lonceng'      => 'notifications-outline',
        'info'         => 'information-circle-outline',
        'mata'         => 'eye-outline',
        'gembok'       => 'lock-closed-outline',
        'bulan'        => 'moon-outline',
        'matahari'     => 'sunny-outline',
        'mata-tutup'   => 'eye-off-outline',
        'semua'        => 'apps-outline',
        'grid'         => 'grid-outline',
    ];
    static $filledMap = [
        'beranda'      => 'home',
        'orang'        => 'person',
        'kalender'     => 'calendar',
        'jam'          => 'time',
        'grafik'       => 'bar-chart',
        'dompet'       => 'wallet',
        'daftar'       => 'list',
        'pesawat'      => 'airplane',
        'roda'         => 'settings',
        'kartu'        => 'card',
        'uang'         => 'cash',
        'keluar'       => 'log-out',
        'menu'         => 'menu',
        'kembali'      => 'chevron-back',
        'maju'         => 'chevron-forward',
        'tutup'        => 'close',
        'tambah'       => 'add',
        'hapus'        => 'trash',
        'ubah'         => 'create',
        'centang'      => 'checkmark-circle',
        'masuk-kerja'  => 'enter',
        'pulang'       => 'exit',
        'kamera'       => 'camera',
        'peta'         => 'location',
        'cetak'        => 'print',
        'unduh'        => 'download',
        'lonceng'      => 'notifications',
        'info'         => 'information-circle',
        'mata'         => 'eye',
        'mata-tutup'   => 'eye-off',
        'semua'        => 'apps',
        'grid'         => 'grid',
    ];

    $ion = $filled
        ? ($filledMap[$nama] ?? ($outline[$nama] ?? 'ellipse'))
        : ($outline[$nama] ?? 'ellipse-outline');
    static $svg = null;
    if ($svg === null) $svg = require __DIR__ . '/ikon_svg.php';
    $isi = $svg[$ion] ?? ($svg[$filled ? 'ellipse' : 'ellipse-outline'] ?? '');
    $kelas = trim($kelas . ' ionicon' . ($nama === 'tambah' ? ' ikon-tambah' : ''));
    /* SVG langsung di halaman: tampil seketika, tanpa CDN, juga saat offline. */
    return '<svg class="' . htmlspecialchars($kelas, ENT_QUOTES, 'UTF-8')
         . '" viewBox="0 0 512 512" width="1em" height="1em" aria-hidden="true" focusable="false">'
         . $isi . '</svg>';
}
