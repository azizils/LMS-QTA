<?php
require __DIR__ . '/app/helpers.php';
$u = wajib_login(['admin', 'tutor', 'siswa']); $jenis = 'latihan';
require __DIR__ . '/app/' . ($u['peran'] === 'siswa' ? 'siswa_paket.php' : 'paket_list.php');
