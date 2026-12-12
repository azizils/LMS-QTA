<?php
// Data contoh untuk percobaan (admin, tutor, siswa). Jalankan sekali di browser, lalu HAPUS file ini.
require __DIR__ . '/app/helpers.php';
$akun = [
    ['Admin QTA',  'admin',  'admin@qta.test',  'admin', null, 'Admin123'],
    ['Tutor Budi', 'tutor1', 'tutor1@qta.test', 'tutor', null, 'Tutor123'],
    ['Siswa Ani',  'siswa1', 'siswa1@qta.test', 'siswa', 10,   'Siswa123'],
];
echo '<h3>Hasil seed</h3><ul>';
foreach ($akun as [$nama, $user, $email, $peran, $kelas, $sandi]) {
    if (q('SELECT 1 FROM pengguna WHERE username=?', [$user])->fetch()) { echo "<li>$user: sudah ada, dilewati</li>"; continue; }
    q("INSERT INTO pengguna (nama,username,email,peran,kelas,status,kata_sandi,wajib_ganti) VALUES (?,?,?,?,?,'aktif',?,'tidak')",
      [$nama, $user, $email, $peran, $kelas, hash_sandi($sandi)]);
    echo "<li>$peran: username <b>$user</b> | password <b>$sandi</b></li>";
}
echo '</ul><p>Login di <a href="login.php">login.php</a>. Hapus seed.php (dan setup.php) setelah selesai.</p>';
