<?php
/**
 * admin/module/hey/hey.php — pengaturan aplikasi.
 */

wajib_masuk(['Admin']);

wa_kolom_pastikan();
akun_kolom_pastikan();
tipografi_kolom_pastikan();
notifikasi_suara_kolom_pastikan();
$app = q1('SELECT * FROM heysoyam WHERE id = 1') ?: [];
$GLOBALS['app'] = $app;
$tipografi = tipografi_pengaturan();
$daftar_font = tipografi_daftar_font();
$hook_secret = (string) ($app['wa_hook_secret'] ?? '') ?: bin2hex(random_bytes(16));
$alamat = wa_alamat_aplikasi();
$wa_tes = $_SESSION['wa_tes'] ?? null;
$email_tes = $_SESSION['email_tes'] ?? null;
unset($_SESSION['email_tes']);
unset($_SESSION['wa_tes']);

$judul = 'Pengaturan aplikasi';
require __DIR__ . '/../../../layout/kepala.php';
?>

<div class="panel">
  <div class="panel-isi">
    <style>
  .form-hey .label{display:block;margin-top:14px}
  .form-hey .petunjuk{display:block;margin-top:4px;font-size:13px;opacity:.8}
  .form-hey input[type=range]{width:100%;min-height:0;accent-color:var(--brass)}
  .form-hey .tipografi-skala{display:flex;justify-content:space-between;align-items:center;margin-top:14px}
  .pengaturan-panel[hidden]{display:none!important}
  .pengaturan-panel h3{margin:0 0 var(--s2)}
</style>
    <form method="post" action="?module=pengaturan" class="form-hey" autocomplete="off">
      <?= csrf_field() ?>
      <input type="hidden" name="tab_aktif" id="tab-aktif" value="umum">

      <nav class="seg-tabs subnav-scroll-tabs" role="tablist" aria-label="Kategori pengaturan" data-pengaturan-tabs>
        <button type="button" class="seg-tab is-aktif" id="tab-umum" role="tab" aria-selected="true" aria-controls="panel-umum" tabindex="0" data-pengaturan-tab="umum">Umum</button>
        <button type="button" class="seg-tab" id="tab-tipografi" role="tab" aria-selected="false" aria-controls="panel-tipografi" tabindex="-1" data-pengaturan-tab="tipografi">Tampilan</button>
        <button type="button" class="seg-tab" id="tab-email" role="tab" aria-selected="false" aria-controls="panel-email" tabindex="-1" data-pengaturan-tab="email">Email</button>
        <button type="button" class="seg-tab" id="tab-google" role="tab" aria-selected="false" aria-controls="panel-google" tabindex="-1" data-pengaturan-tab="google">Google</button>
        <button type="button" class="seg-tab" id="tab-whatsapp" role="tab" aria-selected="false" aria-controls="panel-whatsapp" tabindex="-1" data-pengaturan-tab="whatsapp">WhatsApp</button>
        <button type="button" class="seg-tab" id="tab-suara" role="tab" aria-selected="false" aria-controls="panel-suara" tabindex="-1" data-pengaturan-tab="suara">Suara</button>
        <button type="button" class="seg-tab" id="tab-lainnya" role="tab" aria-selected="false" aria-controls="panel-lainnya" tabindex="-1" data-pengaturan-tab="lainnya">Lainnya</button>
      </nav>

      <section class="pengaturan-panel" id="panel-umum" role="tabpanel" aria-labelledby="tab-umum" data-pengaturan-panel="umum">
        <h3>Umum</h3>
        <label class="label">Nama aplikasi</label>
        <input type="text" name="apsname" value="<?= e($app['apsname'] ?? 'AbsenKu') ?>" required>

        <label class="label">Versi</label>
        <input type="text" name="versi" value="<?= e($app['versi'] ?? '2.0') ?>">

        <label class="label">Lisensi / pemilik</label>
        <input type="text" name="licensed" value="<?= e($app['licensed'] ?? '') ?>">

        <label class="label">Telepon pemilik</label>
        <input type="text" name="telp_pemilik" value="<?= e($app['telp_pemilik'] ?? '') ?>">

        <label class="label">Website</label>
        <input type="text" inputmode="url" name="website" placeholder="https://absen.domain-anda.com" value="<?= e($app['website'] ?? '') ?>">
      </section>

      <section class="pengaturan-panel" id="panel-tipografi" role="tabpanel" aria-labelledby="tab-tipografi" data-pengaturan-panel="tipografi" hidden>
      <h3 style="margin:0 0 var(--s2)" id="tipografi">Tampilan &amp; tipografi global</h3>
      <span class="petunjuk">Berlaku untuk halaman aplikasi Admin, Staff, Karyawan, dan halaman masuk. Font yang tidak tersedia di perangkat akan memakai font pengganti.</span>

      <label class="label" for="font-family">Jenis font</label>
      <select id="font-family" name="font_family">
        <?php foreach ([
          'system' => 'Sistem (default)',
          'arial' => 'Arial',
          'segoe' => 'Segoe UI',
          'tahoma' => 'Tahoma',
          'verdana' => 'Verdana',
          'trebuchet' => 'Trebuchet MS',
          'georgia' => 'Georgia',
          'times' => 'Times New Roman',
          'courier' => 'Courier New',
        ] as $nilai => $label): ?>
          <option value="<?= e($nilai) ?>" data-font-stack="<?= e($daftar_font[$nilai]) ?>"
            <?= $tipografi['font_family'] === $nilai ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>

      <div class="tipografi-skala">
        <label for="font-scale">Ukuran teks</label>
        <output id="font-scale-output" for="font-scale"><?= (int) $tipografi['font_scale'] ?>%</output>
      </div>
      <input type="range" id="font-scale" name="font_scale" min="80" max="130" step="5"
             value="<?= (int) $tipografi['font_scale'] ?>">
      <span class="petunjuk">Geser untuk memperkecil atau memperbesar teks. Perubahan terlihat sebagai pratinjau dan disimpan bersama pengaturan aplikasi.</span>
      </section>

      <section class="pengaturan-panel" id="panel-email" role="tabpanel" aria-labelledby="tab-email" data-pengaturan-panel="email" hidden>
      <h3 style="margin:var(--s5) 0 var(--s2)" id="email">Email — lupa kata sandi</h3>
      <span class="petunjuk">Dipakai untuk mengirim tautan <b>atur ulang kata sandi</b>. Gunakan akun email dari cPanel
        (mis. <code>noreply@cyberweb.co.id</code>) atau Gmail dengan <i>App Password</i>. Bila semua kosong, tautan
        "Lupa kata sandi?" di halaman masuk tidak ditampilkan.</span>
      <?php if ($email_tes): ?>
        <div class="pesan pesan--<?= $email_tes['ok'] ? 'sukses' : 'gagal' ?>" style="margin:var(--s3) 0"><?= e($email_tes['teks']) ?></div>
      <?php endif; ?>

      <label class="label">Server SMTP</label>
      <input type="text" name="smtp_host" autocomplete="off" placeholder="mail.cyberweb.co.id atau smtp.gmail.com"
             value="<?= e($app['smtp_host'] ?? '') ?>">
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
        <div>
          <label class="label">Port</label>
          <input type="text" name="smtp_port" inputmode="numeric" value="<?= e($app['smtp_port'] ?? '465') ?>">
        </div>
        <div>
          <label class="label">Keamanan</label>
          <select name="smtp_aman">
            <?php foreach (['ssl' => 'SSL (port 465)', 'tls' => 'STARTTLS (port 587)', 'tanpa' => 'Tanpa enkripsi'] as $v => $l): ?>
              <option value="<?= $v ?>" <?= ($app['smtp_aman'] ?? 'ssl') === $v ? 'selected' : '' ?>><?= $l ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <label class="label">Nama pengguna email</label>
      <input type="text" name="smtp_user" autocomplete="off" placeholder="noreply@cyberweb.co.id"
             value="<?= e($app['smtp_user'] ?? '') ?>">
      <label class="label">Kata sandi email</label>
      <input type="password" name="smtp_pass" autocomplete="new-password" data-lpignore="true"
             placeholder="<?= ($app['smtp_pass'] ?? '') !== '' ? '•••••••• tersimpan — kosongkan bila tidak diganti' : '' ?>">
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
        <div>
          <label class="label">Email pengirim</label>
          <input type="email" name="smtp_dari" autocomplete="off" placeholder="noreply@cyberweb.co.id"
                 value="<?= e($app['smtp_dari'] ?? '') ?>">
        </div>
        <div>
          <label class="label">Nama pengirim</label>
          <input type="text" name="smtp_nama" autocomplete="off" placeholder="AbsenKu"
                 value="<?= e($app['smtp_nama'] ?? '') ?>">
        </div>
      </div>
      <label class="label">Kirim email uji ke</label>
      <input type="email" name="email_tes_ke" autocomplete="off" placeholder="email Anda">
      <button type="submit" name="akun_aksi" value="tes_email" class="btn btn--garis btn--lebar" style="margin:var(--s3) 0 var(--s2)" formnovalidate>
        <?= ikon('pesawat') ?> Simpan &amp; kirim email uji
      </button>

      </section>

      <section class="pengaturan-panel" id="panel-google" role="tabpanel" aria-labelledby="tab-google" data-pengaturan-panel="google" hidden>
      <h3 style="margin:var(--s5) 0 var(--s2)" id="google">Masuk dengan Google</h3>
      <span class="petunjuk">Karyawan & admin bisa masuk memakai akun Google yang <b>emailnya sama</b> dengan email di
        data karyawan / akun pengguna. Buat kredensial di <b>Google Cloud Console → APIs &amp; Services → Credentials →
        Create OAuth client ID → Web application</b>, lalu isi <b>Authorized redirect URI</b> dengan:<br>
        <code><?= e((alamat_aplikasi() ?: 'https://alamat-absen-anda') . '/google.php') ?></code></span>
      <label style="display:flex;gap:8px;align-items:center;margin-top:12px;font-weight:600">
        <input type="checkbox" name="google_aktif" value="1" style="width:auto" <?= (string) ($app['google_aktif'] ?? '0') === '1' ? 'checked' : '' ?>>
        Tampilkan tombol "Masuk dengan Google"
      </label>
      <label class="label">Client ID</label>
      <input type="text" name="google_client_id" autocomplete="off" placeholder="xxxxxxxx.apps.googleusercontent.com"
             value="<?= e($app['google_client_id'] ?? '') ?>">
      <label class="label">Client secret</label>
      <input type="password" name="google_client_secret" autocomplete="new-password" data-lpignore="true"
             placeholder="<?= ($app['google_client_secret'] ?? '') !== '' ? '•••••••• tersimpan — kosongkan bila tidak diganti' : 'GOCSPX-…' ?>">

      </section>

      <section class="pengaturan-panel" id="panel-whatsapp" role="tabpanel" aria-labelledby="tab-whatsapp" data-pengaturan-panel="whatsapp" hidden>
      <h3 style="margin:var(--s5) 0 var(--s2)">WhatsApp — WA Gateway Pro</h3>
      <span class="petunjuk">Isi bagian ini agar pengajuan karyawan (target, cuti/izin/sakit, on day, pinjaman)
        dikirim ke WA pimpinan lengkap dengan tautan <b>Setujui / Tolak</b>. Bila URL &amp; API key terisi,
        kolom token Starsender di bawah tidak dipakai.</span>

      <?php if ($wa_tes): ?>
        <div class="pesan pesan--<?= $wa_tes['ok'] ? 'sukses' : 'gagal' ?>" style="margin:var(--s3) 0">
          <?= e($wa_tes['teks']) ?>
        </div>
      <?php endif; ?>

      <label class="label">URL aplikasi WA</label>
      <input type="text" inputmode="url" autocomplete="off" name="wa_url" placeholder="https://wa.cyberweb.co.id"
             value="<?= e($app['wa_url'] ?? '') ?>">

      <label class="label">API key WA Gateway Pro</label>
      <input type="password" name="wa_key" autocomplete="new-password" data-lpignore="true" data-1p-ignore
             placeholder="<?= ($app['wa_key'] ?? '') !== '' ? '•••••••• tersimpan — kosongkan bila tidak diganti' : 'Salin dari menu API & Webhook di aplikasi WA' ?>">
      <?php if (($app['wa_key'] ?? '') !== ''): ?>
        <label style="display:flex;gap:8px;align-items:center;margin-top:6px;font-size:.9rem">
          <input type="checkbox" name="wa_key_hapus" value="1" style="width:auto"> Hapus API key (kembali ke Starsender/webhook lama)
        </label>
      <?php endif; ?>

      <label class="label">ID perangkat (opsional)</label>
      <input type="text" name="wa_device" inputmode="numeric" autocomplete="off" placeholder="Kosongkan = perangkat utama"
             value="<?= e($app['wa_device'] ?? '') ?>">

      <label class="label">Nomor WA pimpinan (penyetuju)</label>
      <input type="text" name="wa_pimpinan" autocomplete="off" placeholder="0811xxxx, 0812xxxx"
             value="<?= e($app['wa_pimpinan'] ?? '') ?>">
      <span class="petunjuk">Boleh lebih dari satu, pisahkan dengan koma. Kosong = pakai Telepon pemilik.
        Harus nomor yang <b>berbeda</b> dari nomor perangkat WA pengirim.</span>

      <label class="label">Secret webhook (untuk balasan "SETUJU C12")</label>
      <input type="text" name="wa_hook_secret" value="<?= e($hook_secret) ?>" autocomplete="off">
      <span class="petunjuk">Di aplikasi WA → <b>Webhook</b> → tambah: URL
        <code><?= e(($alamat ?: 'https://alamat-absen-anda') . '/webhook.php') ?></code>,
        event <code>message.received</code>, dan Secret persis seperti isian ini. Opsional — tanpa webhook,
        pimpinan tetap bisa memutuskan lewat tautan.</span>

      <label class="label">Kirim uji juga ke nomor (opsional)</label>
      <input type="text" name="wa_tes_nomor" inputmode="tel" autocomplete="off" placeholder="mis. nomor salah satu karyawan">
      <span class="petunjuk">Untuk memastikan WA ke karyawan juga sampai.</span>

      <button type="submit" name="wa_aksi" value="tes" class="btn btn--garis btn--lebar" style="margin:var(--s3) 0 var(--s4)"
              formnovalidate>
        <?= ikon('pesawat') ?> Simpan &amp; kirim pesan uji
      </button>

      <label class="label">API WhatsApp (token)</label>
      <input type="text" name="api_whatsapp" placeholder="Contoh token Fonnte"
             value="<?= e($app['api_whatsapp'] ?? '') ?>">
      <span class="petunjuk">Token gateway WA (Fonnte dsb.). Kosongkan jika pakai webhook URL saja.</span>

      <label class="label">URL webhook WhatsApp</label>
      <input type="text" inputmode="url" name="webhook_whatsapp" placeholder="https://hooks.contoh.com/wa"
             value="<?= e($app['webhook_whatsapp'] ?? '') ?>">
      <span class="petunjuk">Opsional. Untuk balasan perintah admin, daftarkan URL aplikasi: <code>…/webhook.php</code> di panel Starsender (incoming). Token API diisi di kolom atas.</span>

      </section>

      <section class="pengaturan-panel" id="panel-suara" role="tabpanel" aria-labelledby="tab-suara" data-pengaturan-panel="suara" hidden>
        <h3 style="margin:var(--s5) 0 var(--s2)">Suara notifikasi</h3>
        <span class="petunjuk">Pilih bunyi untuk notifikasi baru Admin, Staff, dan karyawan. Pratinjau memerlukan interaksi pengguna agar diizinkan browser.</span>
        <label class="label" for="notif-sound-select">Bunyi</label>
        <div style="display:flex;gap:10px;align-items:center">
          <select id="notif-sound-select" name="notif_sound" style="flex:1">
            <?php foreach ([
              'none' => 'Tanpa suara',
              'soft' => 'Lembut',
              'chime' => 'Lonceng',
              'double' => 'Dua nada',
              'bell' => 'Bel',
            ] as $nilai => $label): ?>
              <option value="<?= e($nilai) ?>" <?= ($app['notif_sound'] ?? 'chime') === $nilai ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
          <button type="button" class="btn btn--garis" data-notif-sound-preview>Pratinjau</button>
        </div>
      </section>

      <section class="pengaturan-panel" id="panel-lainnya" role="tabpanel" aria-labelledby="tab-lainnya" data-pengaturan-panel="lainnya" hidden>
      <label class="label">Rekening pemilik</label>
      <textarea name="rekening_pemilik" rows="2"><?= e($app['rekening_pemilik'] ?? '') ?></textarea>

      <label class="label">Batas potongan pinjaman per bulan</label>
      <input type="number" name="maks_potong_pinjaman" min="0" step="1000"
             value="<?= (int) ($app['maks_potong_pinjaman'] ?? 0) ?>">
      <span class="petunjuk">
        Total potongan cicilan pinjaman untuk satu karyawan dalam sebulan.
        Isi <code>0</code> untuk tanpa batas. Berguna bila seorang karyawan
        punya beberapa pinjaman bermode Otomatis sekaligus — yang dipotong
        hanya sampai batas ini, pinjaman terlama lebih dulu.
      </span>

      <label class="label">Peraturan (tampil di beranda karyawan)</label>
      <textarea name="peraturan" rows="4"><?= e($app['peraturan'] ?? '') ?></textarea>

      <label class="label">Pusat bantuan</label>
      <textarea name="pusat_bantuan" rows="2"><?= e($app['pusat_bantuan'] ?? '') ?></textarea>

      </section>

      <button type="submit" class="btn btn--utama btn--lebar" style="margin-top:var(--s4)">
        <?= ikon('centang') ?> Simpan pengaturan
      </button>
    </form>
  </div>
</div>

<script src="<?= url('assets/js/pengaturan-tabs.js') ?>?v=1.1.0" defer></script>
<?php require __DIR__ . '/../../../layout/kaki.php'; ?>
