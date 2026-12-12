<?php
// Jalankan SEKALI untuk membuat admin pertama, lalu HAPUS file ini.
require __DIR__ . '/app/helpers.php';
if ((int)q('SELECT COUNT(*) FROM pengguna')->fetchColumn() > 0) { http_response_code(403); exit('Setup sudah dijalankan. Hapus file setup.php.'); }
$sandi = password_sementara();
q("INSERT INTO pengguna (nama,username,peran,status,kata_sandi,wajib_ganti) VALUES ('Administrator','admin','admin','aktif',?,'ya')", [hash_sandi($sandi)]);
echo '<p>Akun admin dibuat. Username: <b>admin</b> | Password sementara: <b>' . e($sandi) . '</b></p><p>Catat sekarang, lalu hapus setup.php.</p>';
