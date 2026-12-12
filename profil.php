<?php
require __DIR__ . '/app/helpers.php'; require __DIR__ . '/app/layout.php';
$u = wajib_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek(); $baru = trim($_POST['username'] ?? '');
    if (!preg_match('/^[A-Za-z0-9._-]{3,32}$/', $baru)) flash('galat', 'Username 3 sampai 32 karakter: huruf, angka, titik, garis bawah, strip.');
    elseif (q('SELECT 1 FROM pengguna WHERE username=? AND id<>?', [$baru, $u['id']])->fetch()) flash('galat', 'Username sudah digunakan!');
    else { q('UPDATE pengguna SET username=? WHERE id=?', [$baru, $u['id']]); flash('sukses', 'Username berhasil diubah.'); }
    redirect('profil.php');
}
$p = q('SELECT * FROM pengguna WHERE id=?', [$u['id']])->fetch();
halaman_awal('Profil', $u, 'profil.php'); ?>
<h1 class="text-2xl font-bold mb-1">Profil</h1><p class="text-sm text-slate-500 mb-6">Data akun Anda. Untuk mengubah nama, email, atau kelas, hubungi admin.</p>
<dl class="max-w-md rounded-2xl border border-slate-200 divide-y divide-slate-100 text-sm mb-6">
<?php foreach (['Nama' => $p['nama'], 'Username' => $p['username'], 'Email' => $p['email'] ?: '-', 'No. HP' => $p['no_hp'] ?: '-', 'Peran' => ucfirst($p['peran'])] + ($p['peran'] === 'siswa' ? ['Kelas' => $p['kelas']] : []) + ['Status' => ucfirst($p['status'])] as $l => $v): ?>
  <div class="flex justify-between px-4 py-3"><dt class="text-slate-500"><?= $l ?></dt><dd class="font-medium"><?= e($v) ?></dd></div><?php endforeach; ?></dl>
<form method="post" class="max-w-md rounded-2xl border border-slate-200 p-5 space-y-3 mb-4"><?= csrf_field() ?><h2 class="font-semibold">Ubah username</h2>
  <input name="username" value="<?= e($p['username']) ?>" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm"><button class="rounded-xl bg-brand text-white px-5 py-2.5 text-sm font-medium">Simpan username</button></form>
<a href="ganti_password.php" class="inline-block rounded-xl border border-slate-300 px-5 py-2.5 text-sm hover:bg-slate-50">Ganti password</a>
<?php halaman_akhir();
