<?php
/**
 * admin/module/user/detailuser.php — penerus.
 * Rincian akun sudah ada di halaman ubah; dua halaman untuk hal yang sama
 * hanya membuat keduanya berbeda isi seiring waktu.
 */
wajib_masuk(['Admin']);
pergi('?module=edituser&id=' . angka('id'));
