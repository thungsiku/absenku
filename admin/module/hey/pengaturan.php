<?php
/**
 * admin/module/hey/pengaturan.php
 * - POST dari hey.php → simpan heysoyam
 * - GET / password form → ganti sandi (semua peran lewat folder masing-masing)
 */

wajib_masuk(['Admin', 'Staff', 'Karyawan']);

// --- Simpan pengaturan aplikasi (Admin saja) --------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && peran() === 'Admin' && kirim('apsname') !== '') {
    csrf_wajib();

    $tab_kembali = (string) ($_POST['tab_aktif'] ?? 'umum');
    if (!in_array($tab_kembali, ['umum', 'tipografi', 'email', 'google', 'whatsapp', 'suara', 'lainnya'], true)) {
        $tab_kembali = 'umum';
    }

    $font = (string) ($_POST['font_family'] ?? ($app['font_family'] ?? 'system'));
    $skala = filter_var($_POST['font_scale'] ?? ($app['font_scale'] ?? 100), FILTER_VALIDATE_INT);
    if (!isset(tipografi_daftar_font()[$font])) {
        kabar('Jenis font tidak valid.', 'gagal');
        pergi('?module=hey#tipografi');
    }
    if ($skala === false || $skala < 80 || $skala > 130 || $skala % 5 !== 0) {
        kabar('Ukuran teks harus antara 80% dan 130% dengan kelipatan 5%.', 'gagal');
        pergi('?module=hey#tipografi');
    }

    tipografi_kolom_pastikan();
    notifikasi_suara_kolom_pastikan();
    $suara = (string) ($_POST['notif_sound'] ?? 'chime');
    if (!in_array($suara, ['none', 'soft', 'chime', 'double', 'bell'], true)) {
        kabar('Pilihan suara notifikasi tidak valid.', 'gagal');
        pergi('?module=hey#suara');
    }
    $kolom = [
        'apsname'          => kirim('apsname'),
        'versi'            => kirim('versi'),
        'licensed'         => kirim('licensed'),
        'telp_pemilik'     => kirim('telp_pemilik'),
        'website'          => kirim('website'),
        'api_whatsapp'     => kirim('api_whatsapp'),
        'webhook_whatsapp' => kirim('webhook_whatsapp'),
        'rekening_pemilik' => kirim('rekening_pemilik'),
        'peraturan'        => kirim('peraturan'),
        'pusat_bantuan'    => kirim('pusat_bantuan'),
        'font_family'      => $font,
        'font_scale'       => $skala,
        'notif_sound'      => $suara,
        /* Batas total potongan pinjaman sebulan per karyawan. 0 = tanpa batas.
           Pengaman supaya gaji tidak habis bila seseorang punya beberapa
           pinjaman bermode Otomatis sekaligus. */
        'maks_potong_pinjaman' => (int) preg_replace('/\D/', '', kirim('maks_potong_pinjaman')),
        /* WA Gateway Pro */
        'wa_url'         => rtrim(trim(kirim('wa_url')), '/'),
        'wa_device'      => preg_replace('/\D/', '', kirim('wa_device')),
        'wa_pimpinan'    => trim(kirim('wa_pimpinan')),
        'wa_hook_secret' => trim(kirim('wa_hook_secret')),
    ];
    wa_kolom_pastikan();
    akun_kolom_pastikan();
    $kolom['smtp_host'] = trim(kirim('smtp_host'));
    $kolom['smtp_port'] = preg_replace('/\D/', '', kirim('smtp_port')) ?: '465';
    $kolom['smtp_aman'] = in_array(kirim('smtp_aman'), ['ssl', 'tls', 'tanpa'], true) ? kirim('smtp_aman') : 'ssl';
    $kolom['smtp_user'] = trim(kirim('smtp_user'));
    $kolom['smtp_dari'] = strtolower(trim(kirim('smtp_dari')));
    $kolom['smtp_nama'] = trim(kirim('smtp_nama'));
    if ((string) ($_POST['smtp_pass'] ?? '') !== '') $kolom['smtp_pass'] = (string) $_POST['smtp_pass'];
    $kolom['google_aktif']     = kirim('google_aktif') === '1' ? 1 : 0;
    $kolom['google_client_id'] = trim(kirim('google_client_id'));
    if (trim(kirim('google_client_secret')) !== '') $kolom['google_client_secret'] = trim(kirim('google_client_secret'));
    /* API key tidak pernah ditampilkan ulang: kosong = tetap yang lama. */
    if (kirim('wa_key_hapus') === '1') {
        $kolom['wa_key'] = '';
    } elseif (trim(kirim('wa_key')) !== '') {
        $kunci_baru = trim(kirim('wa_key'));
        /* API key WA Gateway Pro selalu berbentuk t<angka>_xxxx. Selain itu
           hampir pasti kata sandi yang diisi otomatis oleh browser. */
        if (preg_match('/^[A-Za-z0-9_\-]{24,}$/', $kunci_baru)) {
            $kolom['wa_key'] = $kunci_baru;
        } else {
            $_SESSION['wa_tes'] = ['ok' => false, 'teks' => 'API key ditolak: bentuknya bukan API key WA Gateway Pro (biasanya diawali "t" + angka + "_", minimal 24 karakter). '
                . 'Kemungkinan kolom terisi otomatis oleh kata sandi browser. Salin ulang dari menu REST API & Dokumentasi.'];
            $kunci_salah = true;
        }
    }
    if ($kolom['wa_url'] !== '' && !preg_match('#^https?://#i', $kolom['wa_url'])) {
        $kolom['wa_url'] = 'https://' . $kolom['wa_url'];
    }
    /* pastikan kolom webhook ada */
    try {
        q("ALTER TABLE heysoyam ADD COLUMN webhook_whatsapp VARCHAR(255) NOT NULL DEFAULT '' AFTER api_whatsapp");
    } catch (Throwable $e) { /* sudah ada */ }

    $set = []; $val = [];
    foreach ($kolom as $k => $v) {
        try {
            $set[] = "`$k` = ?";
            $val[] = $v;
        } catch (Throwable $e) {}
    }
    $val[] = 1;
    qubah('UPDATE heysoyam SET ' . implode(', ', $set) . ' WHERE id = ?', $val);

    if (kirim('akun_aksi') === 'tes_email') {
        $GLOBALS['app'] = q1('SELECT * FROM heysoyam WHERE id = 1') ?: [];
        $ke = strtolower(trim(kirim('email_tes_ke')));
        if (!filter_var($ke, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['email_tes'] = ['ok' => false, 'teks' => 'Isi alamat "Kirim email uji ke" dengan email yang sah.'];
        } else {
            [$ok, $ket] = kirim_email($ke, 'Email uji ' . ($GLOBALS['app']['apsname'] ?? 'AbsenKu'),
                email_tampilan('Email uji berhasil ✅', '<p>Pengaturan email sudah benar. Tautan lupa kata sandi akan dikirim dari alamat ini.</p>'));
            $_SESSION['email_tes'] = ['ok' => $ok, 'teks' => ($ok ? 'Email uji terkirim ke ' . $ke . '. ' : 'Email uji gagal. ') . $ket];
        }
        kabar('Pengaturan disimpan.', $_SESSION['email_tes']['ok'] ? 'sukses' : 'gagal');
        pergi('?module=hey#email');
    }
    if (!empty($kunci_salah)) {
        kabar('Pengaturan lain disimpan, tetapi API key tidak diganti.', 'gagal');
        pergi('?module=hey#whatsapp');
    }
    if (kirim('wa_aksi') === 'tes') {
        $GLOBALS['app'] = q1('SELECT * FROM heysoyam WHERE id = 1') ?: [];
        $tujuan = wa_pimpinan_list();
        $tambah = wa_nomor(kirim('wa_tes_nomor'));
        if (strlen($tambah) >= 9 && !in_array($tambah, $tujuan, true)) $tujuan[] = $tambah;
        if (!wagp_aktif()) {
            $_SESSION['wa_tes'] = ['ok' => false, 'teks' => 'URL aplikasi WA dan API key wajib diisi untuk uji.'];
        } elseif (!$tujuan) {
            $_SESSION['wa_tes'] = ['ok' => false, 'teks' => 'Nomor pimpinan belum diisi.'];
        } else {
            $hasil = [];
            $semua = true;
            foreach ($tujuan as $hp) {
                $r = wagp_kirim($hp, $hp === $tambah
                    ? "*[AbsenKu]* Pesan uji ✅\nNotifikasi pengajuan karyawan akan dikirim ke nomor ini."
                    : "*[AbsenKu]* Pesan uji ✅\nNomor ini terdaftar sebagai pimpinan penyetuju pengajuan karyawan.");
                wa_log_catat($hp, 'Pesan uji', $r['ok'], ($r['code'] ? 'HTTP ' . $r['code'] . ' · ' : '') . $r['pesan']);
                $semua = $semua && $r['ok'];
                $hasil[] = '…' . substr($hp, -4) . ': ' . ($r['ok'] ? 'terkirim' : 'GAGAL (' . ($r['code'] ?: '-') . ') ' . $r['pesan']);
            }
            $_SESSION['wa_tes'] = ['ok' => $semua, 'teks' => implode(' · ', $hasil)];
        }
        kabar('Pengaturan disimpan.', $_SESSION['wa_tes']['ok'] ? 'sukses' : 'gagal');
        pergi('?module=hey#whatsapp');
    }
    kabar('Pengaturan aplikasi disimpan.', 'sukses');
    pergi('?module=hey#' . $tab_kembali);
}

// --- Ganti kata sandi -------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['sandi_baru'])) {
    csrf_wajib();
    $lama  = (string) ($_POST['sandi_lama'] ?? '');
    $baru  = (string) ($_POST['sandi_baru'] ?? '');
    $ulang = (string) ($_POST['sandi_ulang'] ?? '');

    $u = q1('SELECT * FROM user WHERE username = ? LIMIT 1', [$_SESSION['username']]);
    $galat = '';
    if (!$u) {
        $galat = 'Akun tidak ditemukan.';
    } else {
        $tersimpan = (string) $u['password'];
        $cocok = str_starts_with($tersimpan, '$2y$') || str_starts_with($tersimpan, '$argon2')
               ? password_verify($lama, $tersimpan)
               : hash_equals($tersimpan, $lama);
        if (!$cocok)               $galat = 'Kata sandi lama tidak cocok.';
        elseif (strlen($baru) < 6) $galat = 'Kata sandi baru minimal 6 karakter.';
        elseif ($baru !== $ulang)  $galat = 'Ketikan ulang tidak sama.';
    }
    if ($galat) {
        kabar($galat, 'gagal');
        pergi('?module=pengaturan');
    }
    qubah('UPDATE user SET password = ? WHERE id = ?',
          [password_hash($baru, PASSWORD_DEFAULT), (int) $u['id']]);
    kabar('Kata sandi berhasil diganti.', 'sukses');
    pergi('?module=pengaturan');
}

// --- Form ganti sandi -------------------------------------------------------
$judul = 'Ganti kata sandi';
$balik = peran() === 'Admin' ? '?module=hey' : '?module=home';
require __DIR__ . '/../../../layout/kepala.php';
?>

<div class="panel">
  <div class="panel-isi">
    <form method="post">
      <?= csrf_field() ?>
      <label class="label">Kata sandi saat ini</label>
      <input type="password" name="sandi_lama" required autocomplete="current-password">

      <label class="label">Kata sandi baru</label>
      <input type="password" name="sandi_baru" required minlength="6" autocomplete="new-password">

      <label class="label">Ulangi kata sandi baru</label>
      <input type="password" name="sandi_ulang" required minlength="6" autocomplete="new-password">

      <button type="submit" class="btn btn--utama btn--lebar" style="margin-top:var(--s4)">
        <?= ikon('centang') ?> Simpan kata sandi
      </button>
    </form>
  </div>
</div>

<?php if (peran() === 'Admin'): ?>
  <div class="panel">
    <div class="panel-isi">
      <a class="btn btn--garis btn--lebar" href="?module=hey">Pengaturan aplikasi</a>
    </div>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
