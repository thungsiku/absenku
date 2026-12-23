<?php
/**
 * admin/module/divisi/action_divisi.php — simpan divisi.
 *
 * Perubahan penting: mengganti nama divisi kini ikut memperbarui kolom
 * karyawan.divisi. Sebelumnya nama lama tetap tertinggal di data karyawan,
 * sehingga aturan_divisi() tidak menemukan apa pun dan absen mereka gagal
 * dihitung tanpa pesan apa pun.
 */

wajib_masuk(['Admin']);
csrf_wajib();

$aksi = kirim('aksi');
$id   = angka('id');
$nama = kirim('nama_divisi');

$angka_positif = fn(string $k) => max(0, angka($k));

$data = [
    'nama_divisi'      => $nama,
    'keterangan'       => kirim('keterangan'),
    'waktu_masuk'      => substr(kirim('waktu_masuk'), 0, 5),
    'waktu_keluar'     => substr(kirim('waktu_keluar'), 0, 5),
    'waktu_kerja'      => (string) max(1, angka('waktu_kerja')),
    'hari_kerja'       => (string) max(1, angka('hari_kerja')),
    'lat'              => preg_replace('/[^0-9.\-]/', '', kirim('lat')),
    'lon'              => preg_replace('/[^0-9.\-]/', '', kirim('lon')),
    'radius'           => (string) max(20, angka('radius')),
    'toleransi'        => substr(kirim('toleransi'), 0, 5),
    'uang_telat'       => (string) $angka_positif('uang_telat'),
    'toleransi_cepat'  => substr(kirim('toleransi_cepat'), 0, 5),
    'potongan_cepat'   => (string) $angka_positif('potongan_cepat'),
    'mulai_jam_lembur' => substr(kirim('mulai_jam_lembur'), 0, 5),
    'nominal_lembur'   => (string) $angka_positif('nominal_lembur'),
    'uang_target'      => (string) $angka_positif('uang_target'),
];

$galat = '';
if ($nama === '')                          $galat = 'Nama divisi tidak boleh kosong.';
elseif (!$data['lat'] || !$data['lon'])    $galat = 'Titik lokasi wajib diisi, karena dipakai memeriksa radius absen.';
elseif ($data['waktu_masuk'] === '' || $data['waktu_keluar'] === '')
                                           $galat = 'Jam masuk dan jam pulang wajib diisi.';
elseif ($data['toleransi'] !== '' && $data['toleransi'] < $data['waktu_masuk'])
                                           $galat = 'Batas toleransi tidak boleh lebih awal dari jam masuk.';

if ($galat) {
    kabar($galat, 'gagal');
    pergi($id ? '?module=edit_divisi&id=' . $id : '?module=tambah_divisi');
}

global $db;

if ($aksi === 'tambah') {
    if (q1('SELECT id FROM divisi WHERE nama_divisi = ?', [$nama])) {
        kabar('Divisi "' . $nama . '" sudah ada.', 'gagal');
        pergi('?module=tambah_divisi');
    }

    $kolom = implode(', ', array_map(fn($x) => "`$x`", array_keys($data)));
    $tanya = rtrim(str_repeat('?,', count($data)), ',');
    qubah("INSERT INTO divisi ($kolom) VALUES ($tanya)", array_values($data));

    catat_jejak('divisi_buat', $nama);
    kabar('Divisi ' . $nama . ' dibuat.', 'sukses');
    pergi('?module=detail_divisi&id=' . id_terakhir());
}

if ($aksi === 'ubah') {
    $lama = q1('SELECT * FROM divisi WHERE id = ? LIMIT 1', [$id]);
    if (!$lama) {
        kabar('Divisi tidak ditemukan.', 'gagal');
        pergi('?module=divisi');
    }

    $ganti_nama = $lama['nama_divisi'] !== $nama;
    if ($ganti_nama && q1('SELECT id FROM divisi WHERE nama_divisi = ? AND id <> ?', [$nama, $id])) {
        kabar('Sudah ada divisi lain bernama "' . $nama . '".', 'gagal');
        pergi('?module=edit_divisi&id=' . $id);
    }

    $db->begin_transaction();
    try {
        $set = implode(', ', array_map(fn($x) => "`$x` = ?", array_keys($data)));
        qubah("UPDATE divisi SET $set WHERE id = ?", array_merge(array_values($data), [$id]));

        $ikut = 0;
        if ($ganti_nama) {
            $ikut = qubah('UPDATE karyawan SET divisi = ? WHERE divisi = ?', [$nama, $lama['nama_divisi']]);
            qubah('UPDATE user SET divisi = ? WHERE divisi = ?', [$nama, $lama['nama_divisi']]);
        }
        $db->commit();
    } catch (Throwable $ex) {
        $db->rollback();
        kabar('Gagal menyimpan: ' . $ex->getMessage(), 'gagal');
        pergi('?module=edit_divisi&id=' . $id);
    }

    catat_jejak('divisi_ubah', $nama);
    kabar('Divisi ' . $nama . ' diperbarui'
        . ($ganti_nama ? ', ' . $ikut . ' karyawan ikut dipindahkan.' : '.'), 'sukses');
    pergi('?module=detail_divisi&id=' . $id);
}

kabar('Aksi tidak dikenal.', 'gagal');
pergi('?module=divisi');
