<?php
require __DIR__ . '/app/helpers.php'; require __DIR__ . '/app/layout.php';
$u = wajib_login(['admin']);
$id = (int)($_GET['id'] ?? 0);
$data = $id ? q('SELECT * FROM pengguna WHERE id=?', [$id])->fetch() : null;
if ($id && !$data) { flash('galat', 'Pengguna tidak ditemukan.'); redirect('pengguna.php'); }
$peran = $data['peran'] ?? (in_array($_GET['peran'] ?? '', ['siswa', 'tutor', 'admin'], true) ? $_GET['peran'] : 'siswa');
$self = $data && (int)$data['id'] === (int)$u['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek(); $aksi = $_POST['aksi'] ?? 'simpan'; $balik = 'pengguna_form.php' . ($id ? "?id=$id" : "?peran=$peran");

    if ($data && $aksi === 'status') {
        $s = $_POST['status'] ?? '';
        if ($self) flash('galat', 'Anda tidak dapat mengubah status akun sendiri.');
        elseif (!in_array($s, $peran === 'siswa' ? ['aktif', 'nonaktif', 'alumni'] : ['aktif', 'nonaktif'], true)) flash('galat', 'Status tidak valid.');
        else { q('UPDATE pengguna SET status=? WHERE id=?', [$s, $id]); flash('sukses', "Status diubah menjadi $s."); }
        redirect($balik);
    }
    if ($data && $aksi === 'reset') {
        $sandi = password_sementara();
        q("UPDATE pengguna SET kata_sandi=?, wajib_ganti='ya' WHERE id=?", [hash_sandi($sandi), $id]);
        flash('info', "Password sementara untuk {$data['nama']}: $sandi (catat sekarang, tidak ditampilkan lagi). Pengguna wajib menggantinya saat login.");
        redirect($balik);
    }

    $f = ['nama' => trim($_POST['nama'] ?? ''), 'username' => trim($_POST['username'] ?? ''), 'email' => trim($_POST['email'] ?? ''),
          'no_hp' => trim($_POST['no_hp'] ?? ''), 'kelas' => (int)($_POST['kelas'] ?? 0)];
    $err = null;
    if ($f['nama'] === '') $err = 'Nama wajib diisi.';
    elseif (!preg_match('/^[A-Za-z0-9._-]{3,32}$/', $f['username'])) $err = 'Username 3 sampai 32 karakter: huruf, angka, titik, garis bawah, strip.';
    elseif ($f['email'] !== '' && !filter_var($f['email'], FILTER_VALIDATE_EMAIL)) $err = 'Format email tidak valid.';
    elseif ($peran === 'siswa' && ($f['kelas'] < 4 || $f['kelas'] > 12)) $err = 'Kelas harus 4 sampai 12.';
    elseif (q('SELECT 1 FROM pengguna WHERE username=? AND id<>?', [$f['username'], $id])->fetch()) $err = 'Username sudah digunakan.';
    elseif ($f['email'] !== '' && q('SELECT 1 FROM pengguna WHERE email=? AND id<>?', [$f['email'], $id])->fetch()) $err = 'Email sudah digunakan.';
    if ($err) { flash('galat', $err); redirect($balik); }

    $email = $f['email'] ?: null; $hp = $f['no_hp'] ?: null; $kelas = $peran === 'siswa' ? $f['kelas'] : null;
    if ($data) {
        q('UPDATE pengguna SET nama=?,username=?,email=?,no_hp=?,kelas=? WHERE id=?', [$f['nama'], $f['username'], $email, $hp, $kelas, $id]);
        flash('sukses', 'Data berhasil diperbarui.'); redirect($balik);
    }
    $sandi = password_sementara();
    q('INSERT INTO pengguna (nama,username,email,no_hp,peran,kelas,kata_sandi) VALUES (?,?,?,?,?,?,?)', [$f['nama'], $f['username'], $email, $hp, $peran, $kelas, hash_sandi($sandi)]);
    flash('info', "Akun dibuat. Password sementara: $sandi (catat sekarang, tidak ditampilkan lagi).");
    redirect('pengguna_form.php?id=' . db()->lastInsertId());
}

$v = fn($k) => e($data[$k] ?? '');
$inp = 'mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5';
halaman_awal($data ? 'Ubah pengguna' : 'Tambah pengguna', $u, 'pengguna.php'); ?>
<a href="pengguna.php?peran=<?= $peran ?>" class="text-sm text-brand">← Kembali ke daftar</a>
<h1 class="text-2xl font-bold mt-2"><?= $data ? e($data['nama']) : 'Tambah ' . $peran ?></h1>
<p class="text-sm text-slate-500 mb-6"><?= $data ? ucfirst($peran) . ' · ' . e($data['username']) . '. Peran tidak bisa diubah, buat akun baru bila salah.' : 'Akun baru memakai password sementara yang wajib diganti saat login pertama.' ?></p>
<div class="grid lg:grid-cols-2 gap-6 items-start">
<form method="post" class="rounded-2xl border border-slate-200 p-6 space-y-4"><?= csrf_field() ?><h2 class="font-semibold">Data akun</h2>
  <label class="block text-sm font-medium">Nama lengkap<input name="nama" value="<?= $v('nama') ?>" required class="<?= $inp ?>"></label>
  <label class="block text-sm font-medium">Username<input name="username" value="<?= $v('username') ?>" required class="<?= $inp ?>"><span class="text-xs text-slate-500 font-normal">3 sampai 32 karakter: huruf, angka, titik, garis bawah, strip.</span></label>
  <label class="block text-sm font-medium">Email (opsional)<input type="email" name="email" value="<?= $v('email') ?>" class="<?= $inp ?>"></label>
  <?php if ($peran === 'siswa'): ?><label class="block text-sm font-medium">Kelas<select name="kelas" required class="<?= $inp ?>"><option value="">Pilih kelas</option>
    <?php for ($k = 4; $k <= 12; $k++): ?><option value="<?= $k ?>" <?= ($data['kelas'] ?? 0) == $k ? 'selected' : '' ?>>Kelas <?= $k ?></option><?php endfor; ?></select></label><?php endif; ?>
  <label class="block text-sm font-medium">No. HP (opsional)<input name="no_hp" value="<?= $v('no_hp') ?>" class="<?= $inp ?>"></label>
  <button class="rounded-xl bg-brand text-white px-5 py-2.5 font-medium"><?= $data ? 'Simpan perubahan' : 'Buat akun' ?></button></form>
<?php if ($data): ?><div class="space-y-6">
  <form method="post" class="rounded-2xl border border-slate-200 p-6 space-y-3"><?= csrf_field() ?><input type="hidden" name="aksi" value="status">
    <h2 class="font-semibold">Status akun</h2><p class="text-sm text-slate-500">Saat ini: <b><?= e($data['status']) ?></b>. Akun nonaktif atau alumni tidak bisa masuk. Riwayat tidak dihapus.</p>
    <?php if ($self): ?><p class="text-sm text-amber-700">Anda tidak dapat mengubah status akun sendiri.</p><?php else: ?>
    <div class="flex flex-wrap gap-2"><?php foreach ($peran === 'siswa' ? ['aktif', 'nonaktif', 'alumni'] : ['aktif', 'nonaktif'] as $s): if ($s === $data['status']) continue; ?>
      <button name="status" value="<?= $s ?>" class="rounded-xl border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50"><?= ['aktif' => 'Aktifkan', 'nonaktif' => 'Nonaktifkan akun', 'alumni' => 'Jadikan alumni'][$s] ?></button><?php endforeach; ?></div><?php endif; ?></form>
  <form method="post" class="rounded-2xl border border-slate-200 p-6 space-y-3" onsubmit="return confirm('Buat password sementara baru? Password lama tidak berlaku lagi.')"><?= csrf_field() ?><input type="hidden" name="aksi" value="reset">
    <h2 class="font-semibold">Reset password</h2><p class="text-sm text-slate-500">Password sementara berlaku sampai pengguna menggantinya.</p>
    <button class="rounded-xl border border-slate-300 px-4 py-2 text-sm hover:bg-slate-50">Buat password sementara</button></form></div><?php endif; ?>
</div>
<?php halaman_akhir();
