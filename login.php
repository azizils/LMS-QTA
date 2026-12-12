<?php
require __DIR__ . '/app/helpers.php';
if (!empty($_SESSION['uid'])) redirect('dashboard.php');
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $akun = strtolower(trim($_POST['akun'] ?? ''));
    if (time() < ($_SESSION['kunci'] ?? 0)) {
        $err = 'Terlalu banyak percobaan. Coba lagi dalam 1 menit.';
    } else {
        $u = $akun === '' ? false : q('SELECT * FROM pengguna WHERE LOWER(username)=? OR LOWER(email)=?', [$akun, $akun])->fetch();
        if (!$u || !password_verify($_POST['sandi'] ?? '', $u['kata_sandi'])) {
            $_SESSION['gagal'] = ($_SESSION['gagal'] ?? 0) + 1;
            if ($_SESSION['gagal'] >= 5) { $_SESSION['kunci'] = time() + 60; $_SESSION['gagal'] = 0; }
            $err = 'Username/email atau password salah.';
        } elseif ($u['status'] !== 'aktif') {
            $err = 'Akun ' . $u['status'] . ' tidak dapat masuk. Hubungi admin.';
        } else {
            session_regenerate_id(true);
            $_SESSION['uid'] = (int)$u['id'];
            redirect('dashboard.php');
        }
    }
}
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Masuk - <?= APP_NAME ?></title>
<link rel="icon" type="image/png" href="assets/logo.png">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<script>tailwind.config={theme:{extend:{fontFamily:{sans:['Inter','sans-serif']},colors:{brand:'#1e4a9e'}}}}</script></head>
<body class="bg-slate-50 font-sans min-h-screen grid place-items-center p-4">
<form method="post" class="w-full max-w-md bg-white rounded-2xl border border-slate-200 p-8 space-y-4">
  <?= csrf_field() ?>
  <div class="text-center"><img src="assets/logo.png" alt="Bimbel QTA" class="h-36 w-auto mx-auto">
    <h1 class="mt-4 text-xl font-bold"><?= APP_NAME ?></h1><p class="text-sm text-slate-500">Tryout, latihan soal, dan absensi</p></div>
  <div><h2 class="font-semibold">Masuk</h2><p class="text-sm text-slate-500">Gunakan username atau email Anda.</p></div>
  <?php if ($err): ?><div class="rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm px-4 py-3"><?= e($err) ?></div><?php endif; ?>
  <label class="block text-sm font-medium">Username atau email
    <input name="akun" required autofocus class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5"></label>
  <label class="block text-sm font-medium">Password
    <input type="password" name="sandi" required class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5"></label>
  <button class="w-full rounded-xl bg-brand text-white py-2.5 font-medium">Masuk</button>
  <p class="text-center text-sm text-slate-500">Lupa password? Hubungi admin untuk reset.</p>
</form></body></html>