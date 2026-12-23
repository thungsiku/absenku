# PRD — Migrasi Aplikasi Absensi ke Android

**Produk:** Logam Mulia — Absensi dan Layanan Karyawan  
**Versi dokumen:** 1.0 (draf untuk validasi bisnis)  
**Tanggal:** 23 Desember 2026  
**Basis fitur:** aplikasi PHP pada `absenku/` di workspace  
**Platform target:** satu aplikasi Android dengan React Native; backend REST API Node.js + Express  
**Pengguna utama:** Admin, Staff, Karyawan

> Dokumen ini memetakan fitur yang ditemukan pada aplikasi sumber `absenku`. Keputusan yang belum dapat dibuktikan dari kode atau perlu persetujuan perusahaan ditandai **Perlu konfirmasi**. Mockup di bawah adalah wireframe konseptual, bukan screenshot aplikasi yang sedang berjalan.

## 1. Ringkasan produk

Aplikasi Android menyediakan proses absensi berbasis lokasi dan foto, pengelolaan administrasi karyawan, pengajuan/approval, penggajian, pinjaman, target, notifikasi, serta riwayat. Admin dan karyawan menggunakan aplikasi yang sama; menu, data, dan aksi ditentukan oleh peran di server.

Node.js/Express menjadi sumber aturan bisnis dan data. Aplikasi Android tidak boleh menjadi sumber waktu, status approval, nominal gaji, hak akses, atau keputusan radius geofence. Operasi sensitif divalidasi kembali oleh API.

### Sasaran

1. Memindahkan proses utama dari antarmuka PHP/web ke pengalaman Android yang nyaman untuk layar sentuh.
2. Mempertahankan akurasi dan jejak audit pada absensi, persetujuan, penggajian, dan transaksi pinjaman.
3. Mengurangi input ulang, duplikasi data, dan ketergantungan pada proses manual.
4. Memberi karyawan akses mandiri ke absensi, pengajuan, pemberitahuan, dan informasi personal yang menjadi haknya.

### Ukuran keberhasilan awal

Target berikut adalah usulan untuk pilot dan harus disepakati:

| Ukuran | Target usulan |
|---|---:|
| Keberhasilan check-in/out saat GPS dan jaringan siap | ≥ 98% |
| Catatan absensi ganda akibat pengiriman ulang | 0 |
| Pengajuan yang berhasil terkirim mendapat nomor/status yang dapat dilihat | 100% |
| Data historis penting berhasil direkonsiliasi terhadap sistem lama | 100% untuk sampel yang disetujui |
| API umum p95 (di luar unggahan foto dan ekspor) | ≤ 2 detik |
| Karyawan pilot berhasil menyelesaikan tugas absensi tanpa bantuan | ≥ 90% |

## 2. Pengguna dan hak akses

| Peran | Tujuan | Akses utama |
|---|---|---|
| Admin | Mengelola operasi dan kebijakan perusahaan | Ringkasan, karyawan, akun, divisi, absensi, cuti/izin/sakit, lembur, penggajian, pinjaman, target, notifikasi, aktivitas, pengaturan |
| Staff | Membantu pekerjaan operasional tanpa otomatis memiliki semua hak Admin | Akses yang ditentukan oleh permission matrix; aplikasi sumber memberi setidaknya akses tertentu pada proses cuti |
| Karyawan | Mencatat kehadiran dan melihat/mengajukan informasi miliknya | Absensi, riwayat, pengajuan cuti/izin/sakit, profil, slip gaji, pinjaman, target, aktivitas, notifikasi, pengaturan |

**Prinsip otorisasi:** Admin, Staff, dan Karyawan adalah peran berbeda. Sembunyikan menu yang tidak berhak dilihat, tetapi selalu periksa hak akses di Express API. Karyawan hanya dapat membaca atau mengubah data miliknya sendiri kecuali endpoint secara eksplisit mengizinkan tindakan lain.

## 3. Ruang lingkup

### Termasuk dalam rilis migrasi

- Login, sesi/token, pemulihan akses sesuai konfigurasi, dan logout.
- Dashboard berbeda menurut peran.
- Absensi masuk/pulang dengan kamera, GPS, radius lokasi, waktu server, serta status harian.
- Riwayat dan detail absensi; pengelolaan, koreksi, hari libur, dan rekap oleh petugas berwenang.
- Data karyawan, divisi/lokasi kerja, akun pengguna, dan pengaturan kerja.
- Pengajuan dan keputusan cuti/izin/sakit.
- Lembur/kerja hari libur dan data target sesuai aturan yang dikonfirmasi.
- Master dan proses payroll, rincian gaji, slip karyawan, serta ekspor/laporan yang dipakai saat ini.
- Pengajuan pinjaman, persetujuan, transaksi cicilan, dan informasi sisa pinjaman.
- Notifikasi aplikasi dan WhatsApp, aktivitas/audit, profil, rekening, bantuan, serta preferensi aplikasi.
- Pengaturan kanal WhatsApp, uji kirim, riwayat pengiriman, pemberitahuan pengajuan, serta keputusan pengajuan dari tautan atau balasan WhatsApp yang terverifikasi.
- Migrasi data dari basis data lama dan rekonsiliasi hasilnya.

### Tidak termasuk kecuali disetujui

- Aplikasi iOS atau portal admin web terpisah.
- Penggajian bank otomatis, transfer dana, perpajakan/e-Bupot, BPJS, akuntansi, atau integrasi ERP.
- Pengenalan wajah/biometrik otomatis; foto selfie untuk bukti bukan verifikasi identitas biometrik.
- Pelacakan lokasi terus-menerus di latar belakang.
- Penetapan kebijakan HR baru, perubahan rumus payroll, atau perubahan kebijakan cuti tanpa persetujuan.
- Absensi offline yang langsung dianggap sah. Opsi antrean offline dibahas pada bagian risiko dan perlu kebijakan khusus.

## 4. Platform dan rancangan teknis

### Platform yang disepakati untuk PRD ini

- **Aplikasi:** Android native dengan React Native (bukan React web di WebView).
- **API:** Node.js + Express, REST/JSON, versi endpoint `/api/v1`.
- **Akses:** satu binary Android dengan navigasi dan izin berdasarkan peran.
- **Database:** gunakan mesin basis data saat ini untuk tahap migrasi bila memungkinkan. Dump sumber menggunakan sintaks MySQL; mesin dan versi database produksi harus diverifikasi sebelum memilih driver atau migrasi skema.
- **Foto:** penyimpanan file privat/object storage; database menyimpan metadata dan referensi, bukan data foto base64.
- **Notifikasi:** inbox aplikasi sebagai sumber riwayat; push Android dan WhatsApp sebagai kanal tambahan sesuai pengaturan/persetujuan. WhatsApp dipanggil dari backend, bukan langsung dari aplikasi Android.
- **WhatsApp:** sediakan adapter provider agar backend tidak bergantung pada satu gateway. Sistem lama memprioritaskan WA Gateway Pro jika URL dan API key terisi, dengan jalur kompatibilitas untuk token Starsender atau URL webhook lama; migrasi harus memilih provider produksi dan tidak mempertahankan jalur webhook lama yang tidak terautentikasi.

### Batas tanggung jawab

1. React Native menangani UI, izin kamera/GPS, validasi input dasar, dan pengalaman unggah.
2. Express menangani autentikasi/otorisasi, validasi, kalkulasi bisnis, transisi status, pembatasan laju, log audit, serta integrasi penyimpanan.
3. Database menyimpan data terstruktur dan constraint integritas; operasi yang mengubah beberapa tabel harus transaksional.
4. Waktu absensi berasal dari server. Koordinat dan file foto dari perangkat adalah bukti yang divalidasi server, bukan data tepercaya begitu saja.
5. Semua nominal uang menggunakan integer rupiah; jangan mengandalkan floating-point JavaScript untuk kalkulasi keuangan.

## 5. Kebutuhan fungsional

Prioritas: **P0** wajib untuk rilis awal, **P1** penting, **P2** dapat menyusul setelah pilot.

### 5.1 Autentikasi dan akun

| ID | Prioritas | Kebutuhan | Kriteria penerimaan ringkas |
|---|---|---|---|
| AUTH-01 | P0 | Login dengan kredensial perusahaan | Kredensial salah memberi pesan aman; akun diblokir/nonaktif tidak mendapat sesi |
| AUTH-02 | P0 | Sesi aman dan logout | Token disimpan di secure storage Android; logout mencabut/menonaktifkan sesi sesuai kebijakan server |
| AUTH-03 | P0 | Otorisasi berdasarkan peran | API menolak akses lintas peran walaupun endpoint dipanggil langsung |
| AUTH-04 | P1 | Lupa/reset kata sandi | Tersedia hanya jika saluran email/OTP dikonfigurasi; selain itu tampilkan prosedur bantuan |
| AUTH-05 | P1 | Kelola akun dan status aktif/blokir | Admin dapat mengatur akun tanpa memaparkan kata sandi |

### 5.2 Beranda Karyawan

- Tampilkan nama, divisi, tanggal/jam, status hari ini, serta tindakan yang relevan: **Absen masuk** atau **Absen pulang**.
- Tampilkan ringkasan status absensi, pengajuan yang menunggu/terakhir, serta tautan cepat ke slip gaji, pinjaman, target, dan notifikasi.
- Status tombol mengikuti hasil server: belum masuk, sudah masuk, sudah pulang, jadwal libur, libur nasional, cuti/izin/sakit, atau absensi tidak tersedia.
- Setelah tindakan berhasil, perbarui ringkasan dan tampilkan waktu hasil dari server.

### 5.3 Absensi Karyawan (P0)

1. Karyawan memilih masuk atau pulang dari aksi yang tersedia.
2. Aplikasi meminta izin kamera dan lokasi saat dibutuhkan, menampilkan nama lokasi kerja, radius dan status GPS.
3. Karyawan mengambil foto, meninjau foto, lalu mengirim bersama koordinat.
4. API menetapkan tanggal/jam berdasarkan waktu server; memeriksa akun, jadwal/divisi, status hari, duplikasi, akurasi lokasi, dan radius.
5. API menyimpan catatan dan mengembalikan hasil serta ringkasan keterlambatan/pulang cepat/lembur bila dihitung.
6. Untuk absensi pulang, wajib ada catatan masuk pada hari yang sama dan belum ada catatan pulang.
7. Foto masuk dan pulang disimpan terpisah; foto tidak boleh dapat diakses publik.
8. Jika ditolak, UI menampilkan sebab yang dapat ditindaklanjuti (GPS mati, di luar radius, izin kamera ditolak, sudah tercatat, belum check-in, jaringan gagal).

**Aturan yang harus dipertahankan dari sumber:** radius ditentukan oleh divisi/lokasi; waktu dari server; masuk/pulang tidak dapat menimpa catatan yang telah ada; pulang memerlukan masuk; karyawan tidak dapat absen pada hari yang telah ditandai libur/cuti/izin/sakit; keterlambatan dan pulang cepat mengikuti aturan divisi.

**Penanganan jaringan:** jangan mengirim antrean absensi tertunda seolah-olah real-time atau memakai jam perangkat untuk menetapkan kehadiran. Jika tidak ada jaringan, beri tahu pengguna dan jangan tandai berhasil. Kebijakan mode offline hanya dapat ditambahkan setelah perusahaan menentukan bukti dan proses rekonsiliasi.

### 5.4 Riwayat absensi Karyawan

- Filter periode, tampilkan tanggal, masuk/pulang, keterangan, serta status terlambat/pulang cepat/lembur bila tersedia.
- Halaman detail menampilkan data milik karyawan yang login, serta lokasi/foto hanya jika kebijakan akses mengizinkan.
- Data bersifat baca-saja bagi karyawan; permintaan koreksi dilakukan melalui proses admin yang tercatat.

### 5.5 Pengajuan cuti, izin, dan sakit

**Karyawan:**

- Membuat pengajuan dengan jenis, tanggal mulai/selesai, alasan wajib, dan lampiran bila aturan perusahaan memerlukannya.
- Melihat status `Pending`, `Diterima`, atau `Ditolak`, rincian, dan riwayat.
- Mencegah tanggal akhir sebelum tanggal mulai, rentang yang tidak valid, serta bentrok dengan pengajuan lain.
- Menampilkan keterangan bahwa karyawan tetap mengikuti aturan absensi sampai permohonan diputuskan.
- Jika pengajuan ditolak, catatan keputusannya ditampilkan jika tersedia.

**Admin/Staff berizin:**

- Melihat daftar dengan filter status, periode, jenis, nama/divisi.
- Membuka detail dan mengambil keputusan terima/tolak; aksi wajib memiliki konfirmasi dan jejak audit.
- Saat diterima, buat/tandai status hari terkait secara konsisten dengan absensi; saat ditolak, jangan meninggalkan penanda cuti/izin/sakit yang belum disetujui.
- Bisa mencatat pengajuan untuk karyawan sesuai hak akses; pengajuan yang dibuat petugas harus dibedakan dari pengajuan karyawan.
- Notifikasi dikirim kepada pemohon setelah keputusan.

### 5.6 Pengelolaan Karyawan dan Divisi (P0)

- Admin membuat, melihat, mengubah, menonaktifkan, dan mencari data karyawan.
- Profil karyawan mencakup identitas/nomor karyawan (NIP), divisi, status, data kontak yang disetujui, rekening, dan relasi akun.
- Penghapusan tidak boleh menghapus histori payroll/absensi tanpa kebijakan retensi; utamakan penonaktifan/arsip.
- Admin mengelola divisi/lokasi dan parameter kerja: koordinat, radius, jadwal masuk/pulang, toleransi, dan parameter keterlambatan/pulang cepat yang ada pada sistem lama.
- Validasi koordinat dan radius; perubahan parameter harus tercatat dan tidak mengubah histori secara diam-diam.

### 5.7 Administrasi absensi, rekap, dan hari libur (P0)

- Admin/Staff berizin mencari catatan berdasarkan tanggal, karyawan, divisi, periode, serta status.
- Detail mencakup waktu, keterangan, foto/lokasi bila berizin, dan komponen keterlambatan/pulang cepat/lembur.
- Petugas dapat membuat atau memperbaiki catatan melalui form terkontrol; wajib memasukkan alasan koreksi, siapa yang mengubah, waktu perubahan, serta nilai sebelum/sesudah.
- Sediakan kalender/hari libur nasional dan hari libur perusahaan.
- Sediakan rekapitulasi absensi per periode; petugas memeriksa data sebelum menyimpan/mengunci rekap untuk payroll.
- Pembuatan rekap harus idempoten atau memiliki konfirmasi yang jelas; tidak boleh menggandakan perhitungan.
- Perubahan data setelah payroll diproses mengikuti prosedur koreksi dan tidak boleh mengubah slip historis tanpa audit.

### 5.8 Lembur, kerja pada hari libur, dan target (P1)

- Admin mengelola/verifikasi catatan lembur dan nilai terkait sesuai kebijakan.
- Tampilkan satuan konsisten (menit untuk durasi pada data sumber) dan kalkulasi nominal dapat ditelusuri.
- Karyawan melihat target dan statusnya, serta dapat mengajukan/memperbarui target hanya jika alur dan kewenangannya disetujui.
- Keterangan `Onday`/kerja pada hari libur dan hari libur nasional harus tetap terbedakan dalam rekap.
- Sistem tidak boleh mengubah angka target, menit lembur, atau nominal melalui pembulatan yang tidak disetujui.

### 5.9 Penggajian dan slip gaji (P0)

**Admin:**

- Mengelola master gaji dan komponen yang didukung oleh sistem lama.
- Memproses payroll per karyawan/periode setelah rekap absensi tersedia dan master gaji lengkap.
- Menampilkan pratinjau penerimaan dan potongan sebelum simpan: upah hadir/target/onday/overday, uang makan, lembur, libur nasional, bonus, potongan telat/pulang cepat/alpha, dan cicilan pinjaman sesuai konfigurasi.
- Menolak atau memberi peringatan yang jelas untuk data prasyarat tidak tersedia atau hasil take-home pay negatif.
- Mencegah payroll periode/karyawan diproses ganda tanpa tindakan koreksi eksplisit dan audit.
- Melihat rincian, mencetak/mengunduh slip/laporan, dan mengekspor format yang disetujui.

**Karyawan:**

- Melihat slip dan rincian gaji miliknya sendiri berdasarkan periode.
- Mengunduh atau membagikan dokumen hanya melalui mekanisme privat dan izin OS; file tidak boleh dapat ditebak/diakses pengguna lain.
- Tidak dapat mengubah nilai payroll.

**Penting:** rumus payroll harus diuji parity terhadap hasil sistem lama dan disahkan oleh pemilik payroll. Bonus, denda, periode, perlakuan pinjaman, dan aturan pajak belum boleh diasumsikan sebagai kebijakan final hanya karena tercermin dalam implementasi lama.

### 5.10 Pinjaman dan cicilan (P1)

**Karyawan:** mengajukan nominal, judul/tujuan, usulan cicilan, keterangan; melihat status, pinjaman aktif, saldo sisa, dan riwayat pembayaran.

**Admin:** meninjau pengajuan, menyetujui/menolak, menetapkan cicilan final, mencatat pembayaran/transaksi, melihat saldo, dan mengoreksi transaksi dengan audit.

**Aturan:** hanya satu pengajuan Pending per karyawan jika kebijakan lama tetap dipakai; nominal minimum dan batas cicilan perlu dikonfirmasi; potongan payroll harus mengikuti mode dan batas yang disetujui serta tidak boleh menimpa pokok pinjaman.

### 5.11 Notifikasi aplikasi, aktivitas, profil, dan pengaturan (P1)

- Inbox menampilkan pemberitahuan yang belum/sudah dibaca; dukung tandai satu atau semua sebagai dibaca.
- Push untuk peristiwa penting: keputusan pengajuan, pemberitahuan payroll, atau informasi operasional yang dikonfigurasi. Push dan WhatsApp tidak menggantikan status resmi di aplikasi.
- Aksi penting masuk ke audit log: login, absensi, pengajuan/keputusan, koreksi absensi, perubahan master, proses payroll, transaksi pinjaman, dan perubahan hak akses.
- Karyawan melihat/memperbarui profil terbatas, rekening sendiri (jika diizinkan), aktivitas sendiri, tema, bantuan, tentang, kebijakan privasi, dan syarat.
- Perubahan data sensitif seperti rekening membutuhkan autentikasi ulang atau verifikasi sesuai kebijakan.

### 5.12 WhatsApp — audit sumber dan kebutuhan migrasi (P0 bila kanal diaktifkan)

#### Fungsi WhatsApp yang ditemukan pada aplikasi sumber

- Pengaturan WhatsApp berada pada Pengaturan aplikasi khusus Admin. Ada konfigurasi URL gateway, API key yang tidak ditampilkan ulang, ID perangkat opsional, daftar nomor pimpinan, secret webhook, nomor uji, serta konfigurasi kompatibilitas token Starsender dan URL webhook. Nomor pimpinan memakai daftar terpisah bila diisi; jika kosong, sistem memakai telepon pemilik.
- Pengiriman keluar memprioritaskan WA Gateway Pro saat URL dan API key tersedia. Bila tidak, helper lama mencoba token Starsender atau URL webhook yang dikonfigurasi. Nomor telepon dinormalisasi ke format internasional Indonesia.
- Adapter Gateway Pro saat ini mengirim request server-to-server dengan bearer API key, nomor tujuan, isi pesan, dan ID perangkat opsional. Callback yang didukung memakai event `message.received`, data nomor/pesan/from-me, serta header `X-Signature` HMAC-SHA256 atas body mentah. Sistem baru perlu memetakan payload per provider di backend, bukan di aplikasi Android.
- Nomor WhatsApp karyawan berasal dari nomor HP di data karyawan. Sistem sumber belum menunjukkan persetujuan kanal WhatsApp per karyawan atau status verifikasi nomor; hal itu harus ditambahkan/ditetapkan sebelum pesan otomatis diaktifkan.
- Pengajuan berikut memicu pesan kepada semua nomor pimpinan dan tanda terima ke karyawan:

| Kode | Jenis pengajuan | Informasi utama dalam pesan pimpinan |
|---|---|---|
| `T` | Target | Nama/NIP, tanggal, bonus target, keterangan, serta bukti/tautan bila ada |
| `C` | Cuti, izin, atau sakit | Nama/NIP, jenis, rentang tanggal, lama hari, dan keperluan |
| `O` | On day / kerja hari libur | Nama/NIP, tanggal, dan periode |
| `P` | Pinjaman | Nama/NIP, judul, nominal, usulan cicilan, keterangan, dan sisa pinjaman lain bila ada |

- Setelah keputusan, karyawan dan semua nomor pimpinan mendapat hasil dan rincian. Kode sumber menyediakan parameter untuk mengecualikan approver yang baru membalas, tetapi pemanggil webhook saat ini tidak meneruskan nomor tersebut; aturan notifikasi kepada approver pengambil keputusan perlu dirapikan saat migrasi. Keputusan dari panel Admin juga mengirim pemberitahuan hasil.
- Pengiriman target lama dapat mengirim gambar bukti melalui helper Starsender. Pada jalur Gateway Pro modern, bukti disertakan sebagai tautan pada pesan; ketersediaan dan hak akses bukti perlu dipastikan.
- Dari seluruh pemanggil yang ditemukan, otomatisasi WA saat ini berpusat pada empat tipe pengajuan dan hasil keputusannya. Tidak ditemukan pemicu WA khusus untuk check-in/out reguler, slip/payroll, atau pengumuman umum; jangan menganggap pesan-pesan itu sudah ada.
- Pusat bantuan pada area Admin memiliki tautan `wa.me` untuk membuka chat ke Admin dengan teks bantuan yang sudah diisi. Ini adalah aksi pengguna yang membuka aplikasi WhatsApp, berbeda dari pesan otomatis gateway; belum terbukti tersedia pada layar Karyawan. Ada helper notifikasi WA umum di kode sumber, tetapi tidak ditemukan pemanggil aktif; jangan menganggapnya menghasilkan notifikasi tambahan.
- Tombol pesan uji pada pengaturan mengirim ke seluruh nomor pimpinan yang terkonfigurasi dan dapat menambahkan satu nomor uji opsional; hasil ditampilkan per tujuan.
- Admin dapat membuka tab WhatsApp pada Log aktivitas untuk melihat hingga 30 catatan terbaru, penerima, ringkasan, waktu, status sukses/gagal, dan keterangan. Pencatatan pada jalur Gateway Pro lebih lengkap; fallback Starsender/webhook lama tidak tercatat konsisten pada tabel yang sama. Log mencatat respons gateway, bukan bukti bahwa penerima membaca pesan. Pembersihan data lama dilakukan berkala oleh implementasi sumber (sekitar 60 hari), bukan kebijakan retensi terkonfigurasi.
- Tabel pengiriman ke pimpinan hanya menyimpan jenis/ID pengajuan, tujuan, dan waktu; catatan ini dibuat setelah percobaan kirim tanpa memeriksa hasil kirim. Karena itu, resolver perintah tanpa kode dapat menganggap pernah dikirimi walaupun pengiriman gagal.
- Kegagalan WhatsApp saat ini umumnya best-effort/sinkron: sebagian helper tidak mencatat atau melempar error, tidak ada antrean retry yang andal, dan tidak ada deduplikasi callback berdasarkan ID event provider.
- Jalur webhook lama menulis raw payload/perintah ke file log; sistem baru tidak boleh merekam body mentah atau data pribadi yang tidak diperlukan.

#### Cara pimpinan memutuskan melalui WhatsApp

1. Pesan pengajuan dapat menyertakan tautan bertanda tangan yang berlaku 7 hari. Membuka tautan hanya menampilkan rincian; keputusan terjadi setelah tombol Setujui/Tolak dikirim melalui POST. Sistem menolak keputusan ulang jika status tidak lagi Pending.
2. Bila webhook Gateway Pro dan secret-nya dikonfigurasi, pesan dapat dibalas dengan kode, misalnya `SETUJU C12` atau `TOLAK P3`. Kode jenis: `T` target, `C` cuti/izin/sakit, `O` on day, `P` pinjaman.
3. Balasan tanpa kode hanya diproses bila berupa perintah tegas yang berdiri sendiri (`SETUJU`, `SETUJUI`, `ACC`, atau `TOLAK`) dan tepat satu pengajuan Pending yang pernah dikirim ke nomor tersebut dalam tujuh hari terakhir. Jika lebih dari satu menunggu, sistem meminta kode; daftar balasan dibatasi.
4. Balasan masuk hanya boleh memutuskan bila tanda tangan HMAC webhook sah dan nomor pengirim terdaftar sebagai nomor pimpinan. Pesan dari akun sendiri dan event yang tidak relevan diabaikan.
5. Persetujuan pinjaman lewat tautan menggunakan nominal dan usulan cicilan karyawan dengan mode potong Otomatis; persetujuan lewat panel Admin dapat menetapkan nilai final. Perbedaan ini harus tetap terlihat dan disetujui.

#### Dampak keputusan pada data bisnis (sesuai implementasi sumber)

| Jenis | Jika disetujui | Jika ditolak |
|---|---|---|
| Target (`T`) | Status disetujui dan nominal target dihitung dari nilai target divisi | Status ditolak dan nominal target nol |
| Cuti/izin/sakit (`C`) | Seluruh baris rentang pengajuan diperbarui; hari terkait ditandai pada absensi | Status ditolak; penanda absensi kosong yang berasal dari pengajuan dibersihkan |
| On day (`O`) | Status disetujui dan tanggal terkait ditandai `Onday` pada absensi | Status pengajuan ditolak |
| Pinjaman (`P`) | Pinjaman dibuat dengan nominal dan usulan cicilan, mode potong Otomatis pada jalur keputusan WA/link | Status pengajuan ditolak |

#### Jalur lama yang tidak boleh dibawa ke sistem baru

Aplikasi sumber juga menerima format webhook lama tanpa tanda tangan untuk beberapa perintah target, cuti/izin/sakit, dan on day. Jalur lama itu dapat mengubah data secara langsung, tidak menerapkan allowlist nomor pimpinan yang sama, tidak menangani seluruh jenis pengajuan, dan hanya ditutup saat Gateway Pro aktif. **Jangan menyalin perilaku atau endpoint kompatibilitas tanpa autentikasi tersebut.** Endpoint webhook baru wajib diverifikasi kriptografis dan diotorisasi. Tautan `setuju.php` di sumber memakai token bertanda tangan dan kedaluwarsa, tetapi token bertindak sebagai bearer credential dan halaman tidak mewajibkan login Admin; PRD migrasi memilih deep link ke aplikasi, login, dan konfirmasi eksplisit sebagai perilaku default yang lebih aman.

Pesan sumber dibangun langsung dalam kode (belum ada editor templat). Rincian keperluan cuti/sakit dan nominal pinjaman dapat terbawa ke pesan; pemilik HR perlu menyetujui minimisasi informasi sebelum templat dipindahkan.

#### Kebutuhan produk WhatsApp

| ID | Prioritas | Kebutuhan | Kriteria penerimaan ringkas |
|---|---|---|---|
| WA-01 | P0* | Kirim pesan pengajuan kepada semua penerima pimpinan aktif | Teks mencantumkan jenis, identitas secukupnya, ringkasan yang relevan, kode keputusan, dan tautan bila diaktifkan; kegagalan gateway tidak mengubah status transaksi bisnis |
| WA-02 | P0* | Kirim tanda terima dan keputusan kepada karyawan | Pesan hanya dikirim ke nomor yang valid dan sudah menyetujui kanal; UI tetap menampilkan status resmi meski WhatsApp gagal |
| WA-03 | P0* | Tautan keputusan aman dan konfirmasi eksplisit | Tautan kedaluwarsa sesuai kebijakan; membuka GET tidak mengubah data; keputusan butuh aksi eksplisit, hanya satu transisi Pending, dan tercatat siapa/metode yang memutuskan |
| WA-04 | P0* | Keputusan dari balasan chat | Terima kode T/C/O/P hanya dari allowlist; balasan ambigu tidak pernah menyetujui otomatis; tanpa kode hanya satu pengajuan pending yang cocok |
| WA-05 | P0* | Webhook provider | HTTPS, signature HMAC dibandingkan secara constant-time, validasi skema dan ukuran payload, allowlist nomor, deduplikasi event provider, serta penolakan signature salah |
| WA-06 | P0* | Pengaturan kanal untuk Admin | Lihat status konfigurasi tanpa membuka secret; simpan/ganti/hapus API key; atur perangkat, penerima pimpinan, webhook secret, preferensi, dan kirim pesan uji |
| WA-07 | P0* | Riwayat dan diagnosis pengiriman | Catat penerima tersamarkan, event/jenis, waktu, gateway, status respons, ID pesan provider bila ada, dan sebab gagal yang aman; bedakan diterima gateway dari terkirim/terbaca |
| WA-08 | P0* | Ketahanan pengiriman | Gunakan transactional outbox/antrean, retry terbatas dengan backoff, deduplikasi, dead-letter/penanda gagal permanen, serta aksi kirim ulang yang tercatat |
| WA-09 | P0* | Persetujuan kanal dan preferensi | Karyawan dapat melihat kanal aktif dan menarik persetujuan; perubahan nomor/verifikasi/persetujuan tercatat dan menghentikan pesan berikutnya sesuai kebijakan |
| WA-10 | P1 | Templat pesan | Admin dapat meninjau templat yang disetujui, pratinjau data yang akan dikirim, dan mengubah teks aman tanpa mengubah logika keputusan |
| WA-11 | P1 | Hubungi Admin via WhatsApp dari Pusat Bantuan | Tombol membuka aplikasi WhatsApp dengan nomor dukungan dan teks awal yang disetujui; pengguna meninjau dan mengirim sendiri, dan UI memberi fallback bila WhatsApp/nomor tidak tersedia |

`P0*` diperlukan bila perusahaan mengaktifkan WhatsApp sebagai kanal pada rilis pertama. Jika WhatsApp belum siap, aplikasi tetap wajib menjalankan seluruh proses melalui UI, inbox/push yang disetujui, dan status internal; pengiriman WhatsApp tidak boleh menjadi prasyarat commit pengajuan atau keputusan.

#### Kebutuhan UI Admin dan Karyawan

- **Admin → Pengaturan → WhatsApp:** status provider/koneksi, nomor penerima pimpinan, perangkat, API key tersamarkan, secret webhook tersamarkan dengan aksi rotasi, daftar event aktif, status opt-in karyawan, tombol kirim pesan uji, hasil uji, dan petunjuk pemasangan webhook.
- **Admin → Aktivitas → WhatsApp:** pencarian/filter periode, jenis event, tujuan tersamarkan, status, dan detail respons provider; akses Admin saja kecuali hak akses baru disetujui. Tampilkan retensi dan ekspor hanya untuk petugas berwenang.
- **Admin → Pengajuan:** layar keputusan dalam aplikasi adalah jalur utama dan menyediakan aksi identik dengan chat. Untuk tautan WhatsApp, deep link membuka aplikasi; jika Admin belum login, minta login lalu tampilkan detail dan konfirmasi sebelum memproses.
- **Karyawan → Profil/Kontak:** nomor WhatsApp, status verifikasi, status izin menerima pesan, cara mengubah nomor/menarik izin, dan keterangan kategori pesan yang akan dikirim.
- **Pusat Bantuan:** pertahankan aksi `Hubungi Admin via WhatsApp` pada peran yang disetujui; membuka chat eksternal dengan pesan awal yang tidak memuat data sensitif secara otomatis. Putuskan apakah aksi ini juga perlu tersedia bagi Karyawan.
- Admin tidak boleh melihat secret utuh setelah tersimpan; secret tidak boleh masuk ke log, analitik, atau respons API.

## 6. Dashboard Admin

Beranda Admin menampilkan ringkasan harian dan periode pilihan: total karyawan aktif, status kehadiran hari ini, absensi yang perlu ditinjau, pengajuan pending, serta pintasan ke tugas prioritas. Angka harus memiliki definisi yang disepakati dan tautan ke daftar sumber; tidak boleh mencampur karyawan nonaktif atau data periode berbeda.

### Navigasi yang diusulkan

`Beranda` · `Absensi` · `Pengajuan` · `Karyawan` · `Payroll` · `Pinjaman` · `Lainnya`

Menu `Lainnya` memuat divisi/lokasi, lembur, target, akun pengguna, notifikasi, aktivitas, laporan, dan pengaturan. Staff hanya melihat menu yang diizinkan.

## 7. Wireframe konseptual

Wireframe untuk menetapkan hierarki informasi; bukan screenshot final.

### Beranda Karyawan

```text
┌─────────────────────────────────────┐
│ Logam Mulia                   🔔  ● │
│ Selamat pagi, [Nama]                │
│ [Tanggal] · [Divisi/Lokasi]         │
├─────────────────────────────────────┤
│ STATUS HARI INI                     │
│ Belum absen masuk                   │
│                                     │
│         [ ABSEN MASUK ]             │
│   Foto + GPS · radius lokasi kerja  │
├─────────────────────────────────────┤
│ Pengajuan      Slip gaji     Target │
│ Pinjaman       Riwayat      Profil  │
├─────────────────────────────────────┤
│ Beranda       Absensi      Lainnya  │
└─────────────────────────────────────┘
```

### Beranda Admin

```text
┌─────────────────────────────────────┐
│ Admin                         🔔  ● │
│ Ringkasan hari ini                  │
│ [Periode / tanggal]                 │
├─────────────────────────────────────┤
│ Aktif [n]   Hadir [n]   Belum [n]   │
│ Pending cuti [n]   Pending pinjaman │
├─────────────────────────────────────┤
│ TINDAKAN PERLU DILIHAT              │
│ • 3 pengajuan cuti       [Tinjau]   │
│ • 2 catatan absensi      [Buka]     │
├─────────────────────────────────────┤
│ Absensi   Pengajuan   Karyawan      │
│ Payroll   Pinjaman    Lainnya       │
└─────────────────────────────────────┘
```

### Absen masuk/pulang

```text
┌─────────────────────────────────────┐
│ ←             Absen Masuk           │
│                                     │
│       [ Pratinjau kamera ]          │
│   Posisikan wajah di dalam bingkai  │
│                                     │
│ Lokasi kerja: [Nama divisi]         │
│ GPS: [Mencari lokasi / Siap / Gagal]│
│ Jarak: [n] m · Batas: [n] m         │
│                                     │
│ [Ambil foto]  →  [Kirim absensi]    │
│ Waktu pencatatan mengikuti server   │
└─────────────────────────────────────┘
```

### Daftar pengajuan Admin

```text
┌─────────────────────────────────────┐
│ Pengajuan   [Pending ▾] [Periode ▾] │
│ Cari nama / NIP                     │
├─────────────────────────────────────┤
│ [Nama] · Cuti                       │
│ 10–12 Jan · Pending           [›]   │
│ [Nama] · Sakit                      │
│ 11 Jan · Pending              [›]   │
└─────────────────────────────────────┘
Detail: karyawan, rentang tanggal, alasan, lampiran,
riwayat status, dan tombol [Tolak] [Terima].
```

### Pengaturan WhatsApp Admin

```text
┌─────────────────────────────────────┐
│ Pengaturan WhatsApp                 │
│ Status provider: [Terhubung / Gagal]│
│ Provider: [Gateway ▾]               │
│ API key: ••••••••          [Ganti]  │
│ Perangkat: [Utama ▾]                │
│ Penerima pimpinan: [Kelola nomor]   │
│ Webhook: [Aktif]       [Rotasi key] │
│ Event: Pengajuan / Hasil keputusan  │
│                                     │
│ [Kirim pesan uji]                   │
├─────────────────────────────────────┤
│ Riwayat                             │
│ [Filter status] [Tanggal] [Cari]    │
│ +••••••1234 · Pending Cuti · Gagal  │
│ [Detail error aman] [Kirim ulang]   │
└─────────────────────────────────────┘
```

### Keputusan dari notifikasi WhatsApp

```text
Tautan → buka aplikasi → login Admin → detail pengajuan
        → [Tolak] [Setujui] → konfirmasi → status + audit

Balasan chat:
  SETUJU C12 → validasi signature + nomor approver
             → cek status masih Pending → proses sekali
  beberapa yang Pending → minta kode yang spesifik
```

## 8. Alur utama

### Absensi masuk/pulang

`Login → Beranda → pilih masuk/pulang → izin kamera/GPS → ambil/tinjau foto → kirim → validasi API → simpan → hasil/status diperbarui`

### Pengajuan cuti/izin/sakit

`Karyawan isi form → API validasi tanggal/bentrok → status Pending → notifikasi Admin → Admin terima/tolak → API memperbarui pengajuan dan kalender/absensi secara transaksional → notifikasi Karyawan`

### Pengajuan dengan WhatsApp

`API menyimpan pengajuan + outbox dalam satu transaksi → worker kirim ringkasan ke nomor pimpinan yang terdaftar dan tanda terima ke karyawan yang opt-in → pimpinan memutuskan di aplikasi/deep link atau membalas kode → webhook tervalidasi dan event dideduplikasi → API menjalankan transisi status yang sama dengan UI → worker mengirim hasil ke karyawan dan pimpinan terkait → status/status pengiriman terlihat di aplikasi`

WhatsApp adalah kanal pemberitahuan/aksi tambahan, bukan database utama. Jika gateway atau webhook bermasalah, pengajuan/keputusan tetap tersimpan dan Admin dapat memproses dari aplikasi. Untuk pesan ambigu, pengirim menerima petunjuk kode yang tepat, bukan perubahan status otomatis.

### Payroll bulanan

`Admin pilih periode → pastikan rekap selesai → pastikan master gaji → preview rincian dan potongan → konfirmasi proses → simpan payroll dengan idempotency/duplikasi terkendali → audit → slip tersedia untuk karyawan`

## 9. Kebutuhan nonfungsional

### Keamanan dan privasi

- HTTPS wajib; rahasia dan kredensial tidak disimpan dalam aplikasi.
- Access token berumur pendek; refresh/revocation dan secure storage sesuai standar platform.
- Password di-hash di server; jangan pernah log password, token, data rekening, atau konten foto.
- API key gateway, secret webhook, dan secret tautan disimpan terenkripsi/di secret manager; tidak dikirim ke aplikasi Android dan tidak ditampilkan ulang setelah tersimpan.
- Webhook WhatsApp memerlukan TLS dan signature HMAC atas raw request body, perbandingan aman, allowlist nomor pimpinan, validasi timestamp/event ID bila provider mendukung, proteksi replay, serta rate limit.
- Tautan keputusan tidak boleh mengubah status saat dibuka/pratinjau. Gunakan deep link ke aplikasi, minta login untuk Admin, tampilkan detail, lalu minta konfirmasi eksplisit; jika fallback link bertoken tanpa login tetap dipakai, perlakukan sebagai bearer secret dan batasi masa berlaku, scope satu pengajuan, logging, serta dampak bila tautan diteruskan.
- Persetujuan WhatsApp harus memenuhi kebijakan privasi dan kebijakan provider. Hindari mengirim alasan sakit, rincian rekening, nilai gaji, atau data sensitif lain bila tidak mutlak; sediakan pesan minimal dan arahkan ke halaman terotorisasi.
- Validasi otorisasi dan kepemilikan data pada setiap endpoint; gunakan rate limit pada login/reset.
- Gunakan query terparameterisasi, validasi tipe/ukuran file, MIME dari isi file, dan batas unggahan.
- Foto, slip, dan data rekening bersifat privat; akses melalui URL berumur pendek atau endpoint terotorisasi.
- Audit log append-only untuk operasi sensitif; sediakan pembatasan akses dan kebijakan retensi.
- Minimalkan penyimpanan lokasi: simpan koordinat yang diperlukan untuk bukti absensi dan beri tahu pengguna kapan dikumpulkan.
- Kebijakan retensi/penghapusan foto, audit, data karyawan, dan payroll **perlu disetujui**.

### Kinerja dan reliabilitas

- Daftar memakai paginasi, filter di server, dan indikator loading/error/empty state.
- Submit yang berulang tidak boleh menggandakan absensi, pengajuan, pembayaran, atau payroll.
- Upload foto memiliki progress, batas ukuran, kompresi yang menjaga keterbacaan, timeout, dan opsi coba ulang yang aman.
- Transaksi database untuk keputusan cuti, simpan payroll, dan pembayaran cicilan.
- Pengiriman WA asinkron melalui outbox/worker; kegagalan provider tidak menggagalkan pengajuan, approval, atau proses bisnis. Retry dibatasi, idempoten, dan dapat dilihat Admin.
- Catat status teknis sesuai bukti provider (accepted/queued/sent/failed bila tersedia). Jangan menyamakan HTTP 2xx atau status queued dengan pesan telah diterima/dibaca manusia.
- Webhook harus aman untuk dikirim ulang oleh provider; event yang sama tidak boleh memutuskan pengajuan dua kali atau mengirim notifikasi hasil ganda.
- Backend menyediakan health check, log terstruktur, metrik error, serta backup dan uji pemulihan.

### Aksesibilitas dan kegunaan

- Bahasa Indonesia sebagai bahasa awal.
- Target sentuh nyaman, teks terbaca, kontras memadai, label untuk screen reader, dan status tidak hanya dibedakan dengan warna.
- Tampilan menyesuaikan ukuran layar Android; format tanggal dan rupiah konsisten.
- Jelaskan izin kamera/lokasi sebelum prompt sistem dan sediakan penanganan jika izin ditolak.

### Kompatibilitas usulan

- Android 9/API 28 ke atas sebagai baseline awal, dengan dukungan perangkat perusahaan yang diuji; finalisasi setelah inventaris perangkat.
- Dukungan portrait utama; orientasi dan tablet Admin perlu diuji jika termasuk perangkat perusahaan.

## 10. Data dan migrasi

### Entitas yang teridentifikasi pada sumber

`user`, `karyawan`, `divisi`, `absen_log`, `absen_rekap`, `permohonan_cuti`, `lembur`, `libur`, `gaji_master`, `gaji_rekap`, `pinjaman_ajuan`, `pinjaman`, `pinjaman_trx`, `target`, `notif_dibaca`, `jejak`, `wa_log`, dan `wa_ajuan_kirim`, beserta tabel pendukung notifikasi/reset.

Nama entitas di atas berasal dari dump dan kode yang tersedia, bukan keputusan skema Node.js final. Skema baru dapat dinormalisasi, tetapi mapping dan histori harus terdokumentasi.

Untuk sistem baru, evaluasi tabel terpisah untuk persetujuan kanal/nomor terverifikasi, outbox notifikasi, delivery attempt, dan ID event webhook yang sudah diproses. Jangan menyimpan secret provider dalam tabel umum tanpa enkripsi dan kontrol akses. Migrasikan riwayat yang masih relevan; jangan menyalin kredensial gateway ke database tujuan atau log migrasi.

### Tahapan migrasi

1. **Inventaris:** tentukan database produksi, versi, ukuran, tabel aktif, encoding, file foto, integrasi WA/email, dan versi sumber yang menjadi baseline.
2. **Profiling:** temukan duplikasi, referensi NIP/nama legacy, akun tanpa karyawan, data kosong, nilai status lama, dan ketidakcocokan zona waktu.
3. **Mapping:** buat mapping field dan aturan transformasi; jangan mengubah nilai bisnis tanpa persetujuan.
4. **Dry run:** salin ke lingkungan uji, jalankan migrasi ulang, verifikasi jumlah record, relasi, foto, rekap, dan slip sampel.
5. **Rekonsiliasi:** bandingkan sampel per periode dan total terkontrol; pemilik HR/payroll menyetujui hasil.
6. **Cutover:** backup tervalidasi, jendela henti input, migrasi delta akhir, pemeriksaan, lalu aktifkan aplikasi baru.
7. **Rollback:** tetapkan pemicu, backup, batas waktu keputusan, dan prosedur mengembalikan layanan ke sumber lama tanpa menghilangkan transaksi baru.

**Jangan menyalin akun/password ke log migrasi.** Kredensial legacy yang formatnya lemah harus di-reset atau ditingkatkan ke hash aman saat login/migrasi dengan strategi yang disetujui.

## 11. API awal yang disarankan

Endpoint berikut adalah rancangan untuk kontrak, bukan daftar implementasi final. Semua respons mengikuti envelope konsisten dan mengembalikan kode error yang dapat ditangani UI.

| Method dan path | Tujuan |
|---|---|
| `POST /api/v1/auth/login` | Login |
| `POST /api/v1/auth/refresh`, `POST /api/v1/auth/logout` | Sesi |
| `GET /api/v1/me`, `PATCH /api/v1/me` | Profil pengguna sendiri |
| `GET /api/v1/dashboard` | Ringkasan sesuai peran |
| `GET /api/v1/attendance/today` | Status absensi hari ini |
| `POST /api/v1/attendance/check-in`, `POST /api/v1/attendance/check-out` | Kirim foto + koordinat dan catat absensi |
| `GET /api/v1/attendance`, `GET /api/v1/attendance/:id` | Riwayat/detail; API membatasi data karyawan |
| `GET /api/v1/leave-requests`, `POST /api/v1/leave-requests` | Daftar dan pengajuan karyawan |
| `POST /api/v1/admin/leave-requests/:id/decision` | Terima/tolak oleh petugas berizin |
| `GET/POST/PATCH /api/v1/admin/employees` | Kelola karyawan |
| `GET/POST/PATCH /api/v1/admin/divisions` | Kelola divisi/lokasi kerja |
| `GET /api/v1/payroll/slips`, `GET /api/v1/payroll/slips/:id` | Slip milik karyawan |
| `POST /api/v1/admin/payroll/:period/process` | Proses payroll dengan validasi dan idempotensi |
| `GET/POST /api/v1/loans`, `POST /api/v1/admin/loans/:id/decision` | Pengajuan dan keputusan pinjaman |
| `GET /api/v1/notifications`, `PATCH /api/v1/notifications/:id/read` | Inbox notifikasi |
| `GET/PATCH /api/v1/admin/settings/whatsapp` | Baca/simpan konfigurasi WhatsApp tanpa mengembalikan secret utuh |
| `POST /api/v1/admin/settings/whatsapp/test` | Kirim uji ke nomor penerima yang dipilih dan catat hasil |
| `GET /api/v1/admin/whatsapp/deliveries` | Riwayat dan diagnosis pengiriman dengan paginasi/otorisasi |
| `POST /api/v1/admin/whatsapp/deliveries/:id/retry` | Minta kirim ulang satu event yang gagal, dengan audit dan deduplikasi |
| `POST /api/v1/webhooks/whatsapp/:provider` | Terima callback provider; signature dan event ID wajib divalidasi |
| `GET/PATCH /api/v1/me/notification-preferences` | Lihat/ubah opt-in WhatsApp dan kanal notifikasi milik sendiri |
| `POST /api/v1/approval-requests/:type/:id/decision` | Keputusan terautentikasi dari aplikasi/deep link, role Admin/Staff sesuai permission |

Contoh validasi absensi harus mengembalikan alasan spesifik seperti `LOCATION_REQUIRED`, `OUTSIDE_GEOFENCE`, `ALREADY_CHECKED_IN`, `CHECK_IN_REQUIRED`, `CAMERA_PROOF_REQUIRED`, atau `ATTENDANCE_NOT_ALLOWED_TODAY`. Pesan ke pengguna dilokalkan di aplikasi, bukan menampilkan stack trace.

## 12. Kriteria penerimaan rilis pertama

1. Admin, Staff, dan Karyawan melihat dashboard serta menu sesuai hak akses.
2. Karyawan dapat masuk dan pulang dengan foto serta lokasi; waktu dicatat server dan batas radius berlaku di sisi API.
3. Pengiriman ganda, pemalsuan waktu perangkat, akses lintas karyawan, dan pulang tanpa masuk ditolak server.
4. Pengajuan karyawan tidak langsung mengubah status kehadiran sebelum keputusan; keputusan Admin/Staff berizin menghasilkan status dan notifikasi yang konsisten.
5. Admin dapat mengelola data karyawan/divisi dan meninjau/mengoreksi absensi dengan audit.
6. Payroll hanya dapat diproses setelah prasyarat lengkap, menolak duplikasi, dan menunjukkan rincian penerimaan/potongan.
7. Karyawan hanya melihat slip, profil, absensi, pinjaman, dan pengajuannya sendiri.
8. Izin kamera/lokasi ditolak, GPS tidak tersedia, perangkat di luar radius, jaringan gagal, sesi kedaluwarsa, dan server error memiliki state UI yang jelas.
9. Pengujian migrasi menunjukkan jumlah dan relasi data sesuai hasil rekonsiliasi yang disetujui.
10. Tidak ada P0 blocker keamanan atau kehilangan data saat uji pilot; backup dan rollback berhasil diuji.
11. Bila WhatsApp diaktifkan, semua empat tipe pengajuan (T/C/O/P) mengirim pesan yang sesuai ke penerima berizin dan tanda terima hanya kepada karyawan yang opt-in; kegagalan tercatat dan tidak membatalkan transaksi.
12. Webhook dengan signature salah atau nomor bukan approver ditolak/diabaikan; pengiriman ulang event yang sama tidak menghasilkan keputusan atau pesan hasil ganda.
13. Balasan berkode memutuskan pengajuan yang tepat; balasan tanpa kode hanya memutuskan satu pengajuan pending yang cocok, dan tidak ada keputusan saat beberapa pengajuan cocok.
14. Tautan WhatsApp saat dibuka/pratinjau tidak melakukan perubahan; keputusan memerlukan konfirmasi, masih Pending, dan menghasilkan audit actor/method yang benar.
15. Pengaturan WA dan riwayat hanya dapat dibuka Admin berizin; API key/secret tersamarkan dan tidak muncul di log, respons, atau aplikasi Android.
16. Status yang ditampilkan membedakan request accepted/queued dari delivered/read sesuai bukti provider; uji pengiriman gagal dan retry terbatas berhasil ditelusuri.

## 13. Rencana rilis

1. **Discovery dan keputusan bisnis:** konfirmasi platform perangkat, permission Staff, rumus payroll, aturan shift/radius, data retention, sumber DB, provider/nomor WhatsApp, persetujuan kanal, dan aturan persetujuan via chat/link.
2. **Fondasi backend:** skema, autentikasi, role/permission, audit, file privat, kontrak OpenAPI, migrasi uji, adapter WhatsApp, outbox, webhook tervalidasi, dan manajemen secret.
3. **Android P0:** login, dashboard, absensi GPS/foto, riwayat, data karyawan/divisi, pengajuan dan approval, rekap/payroll/slip, pengaturan WA Admin, status opt-in, serta inbox dan deep link persetujuan.
4. **P1:** pinjaman/target/lembur lebih lengkap, push notification, templat pesan, laporan/ekspor, bantuan/pengaturan, retry manual dan pemantauan delivery lebih lengkap.
5. **QA & pilot:** unit/integrasi API, uji perangkat/lokasi, regresi payroll, uji migrasi, pilot kelompok kecil, pelatihan admin.
6. **Cutover & pemantauan:** peluncuran bertahap, pantau error/latensi/kegagalan absensi, dukungan, serta rollback siap.

## 14. Risiko dan keputusan yang masih diperlukan

| Topik | Risiko/pertanyaan | Rekomendasi awal |
|---|---|---|
| Database sumber | Dump yang tersedia berformat MySQL, tetapi konfigurasi produksi perlu diverifikasi | Gunakan DB produksi kompatibel untuk migrasi pertama |
| Akun `Staff` | Hak aktualnya belum dipetakan lengkap | Buat permission matrix per tindakan; prinsip least privilege |
| Rumus payroll | Bonus, potongan, lembur, onday, pinjaman, dan pembulatan berpengaruh langsung pada gaji | UAT dengan HR/Finance dan golden dataset sebelum rilis |
| Offline | GPS/foto tanpa jaringan dan jam perangkat dapat memengaruhi validitas | Gagal dengan jelas saat jaringan putus; offline hanya setelah aturan anti-manipulasi disepakati |
| Lokasi tiruan | GPS perangkat dapat dimanipulasi | Validasi server, sinyal integritas perangkat bila layak, audit pengecualian; jangan mengandalkan UI |
| Foto absensi | Data sensitif dengan biaya penyimpanan/retensi | Akses privat, batas retensi, kompresi dan penghapusan terjadwal yang disetujui |
| Provider WhatsApp | Sumber memakai Gateway Pro bila terkonfigurasi, dengan fallback Starsender/webhook lama | Konfirmasi provider resmi, akun/perangkat pengirim, batas/rate, status delivery, biaya, dan kebijakan template; simpan adapter di server |
| Persetujuan via chat/link | Sumber mendukung balasan kode, perintah tunggal untuk satu permohonan, dan tautan tujuh hari | Putuskan apakah dipertahankan; rekomendasi: deep link ke aplikasi, login Admin, konfirmasi eksplisit, webhook HMAC, allowlist, dan deduplikasi |
| Privasi WhatsApp | Nomor karyawan dan rincian pengajuan dikirim melalui kanal pihak ketiga; opt-in belum terlihat pada sumber | Tetapkan persetujuan, jenis pesan yang boleh dikirim, masking data, opt-out, retensi, serta prosedur ganti/hapus nomor |
| Delivery/retry | Sumber mengirim sinkron dan tidak memiliki antrean retry yang andal; log gateway belum membuktikan pesan dibaca | Gunakan outbox/worker, retry terbatas, status provider yang jujur, dan layar diagnosis Admin |
| Webhook kompatibilitas lama | Sumber juga memiliki jalur perintah masuk tanpa tanda tangan yang berbeda perilakunya | Jangan migrasikan endpoint tersebut; hanya terima callback provider yang signed, allowlisted, validated, dan idempotent |
| Mode Admin Android | Form payroll/laporan mungkin padat di layar kecil | Uji tugas Admin nyata di Android; pertimbangkan tablet dan ekspor terkontrol |
| Identitas sumber | Workspace memuat lebih dari satu versi aplikasi absensi | Dokumen ini memakai `absenku`; pastikan ini versi produksi/baseline resmi |

### Keputusan untuk pengesahan

- Versi/database produksi mana yang menjadi sumber migrasi resmi?
- Apakah `Staff` menyetujui cuti saja atau juga boleh mengelola absensi/payroll/karyawan?
- Apa kebijakan cuti, jam kerja per divisi, toleransi, radius, dan pengecualian GPS?
- Siapa pemilik dan penyetuju resmi setiap rumus/komponen payroll?
- Apakah slip perlu diunduh PDF? Format laporan/ekspor apa yang benar-benar dipakai?
- Berapa lama foto absensi, histori, log audit, slip, dan data karyawan disimpan?
- Provider WhatsApp apa yang menjadi sumber resmi, dan apakah fallback Starsender/webhook lama boleh dipensiunkan?
- Nomor pimpinan/approver mana yang berhak memutuskan lewat WhatsApp; apakah `Staff` juga approver?
- Apakah persetujuan lewat tautan tanpa login tetap diperlukan, atau wajib login Admin di aplikasi?
- Pesan apa saja yang boleh dikirim ke nomor karyawan; apakah semua karyawan opt-in, dan bagaimana opt-out/verifikasi nomor?
- Apakah push Android, WhatsApp, email, atau kombinasi menjadi kanal utama; apa kebijakan retry dan retensi log?
- Versi Android minimum dan daftar perangkat yang dipakai karyawan/admin?
- Apakah karyawan boleh mengedit profil/rekening langsung atau melalui persetujuan?

## 15. Glosarium

- **NIP:** nomor identitas karyawan yang digunakan sistem sumber.
- **Geofence/radius:** batas jarak dari koordinat lokasi kerja yang mengizinkan absensi.
- **Onday/overday:** kategori kerja pada hari non-kerja/di luar hari biasa; definisi final mengikuti kebijakan perusahaan.
- **Master gaji:** konfigurasi komponen dasar penghitungan gaji karyawan.
- **Rekap absensi:** hasil agregasi absensi satu karyawan dalam satu periode untuk pemeriksaan dan payroll.
- **Idempotensi:** pengulangan request yang sama tidak membuat transaksi atau catatan ganda.
