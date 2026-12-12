<?php
require __DIR__ . '/app/helpers.php'; require __DIR__ . '/app/layout.php';
$u = wajib_login(); $wajib = $u['wajib_ganti'] === 'ya';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $baru = $_POST['baru'] ?? '';
    $lama = q('SELECT kata_sandi FROM pengguna WHERE id=?', [$u['id']])->fetchColumn();
    if (!$wajib && !password_verify($_POST['lama'] ?? '', $lama)) flash('galat', 'Password lama salah.');
    elseif (strlen($baru) < 6) flash('galat', 'Password minimal 6 karakter.');
    elseif ($baru !== ($_POST['ulang'] ?? '')) flash('galat', 'Konfirmasi password tidak sama.');
    else {
        q("UPDATE pengguna SET kata_sandi=?, wajib_ganti='tidak' WHERE id=?", [hash_sandi($baru), $u['id']]);
        flash('sukses', 'Password berhasil diganti.'); redirect('dashboard.php');
    }
    redirect('ganti_password.php');
}
halaman_awal('Ganti password', $u, 'profil.php'); ?>
<h1 class="text-2xl font-bold">Ganti password</h1>
<?php if ($wajib): ?><p class="text-sm text-slate-500 mb-4">Anda memakai password sementara. Buat password baru untuk melanjutkan.</p><?php endif; ?>
<form method="post" class="max-w-md space-y-4 mt-4"><?= csrf_field() ?>
<?php if (!$wajib): ?><label class="block text-sm font-medium">Password lama<input type="password" name="lama" required class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5"></label><?php endif; ?>
<label class="block text-sm font-medium">Password baru (min. 6 karakter)<input type="password" name="baru" required class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5"></label>
<label class="block text-sm font-medium">Ulangi password baru<input type="password" name="ulang" required class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5"></label>
<button class="rounded-xl bg-brand text-white px-5 py-2.5 font-medium">Simpan</button></form>
<?php halaman_akhir();
