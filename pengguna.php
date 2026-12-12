<?php
require __DIR__ . '/app/helpers.php'; require __DIR__ . '/app/layout.php';
$u = wajib_login(['admin']);
$peran = in_array($_GET['peran'] ?? '', ['siswa', 'tutor', 'admin'], true) ? $_GET['peran'] : 'siswa';
$status = in_array($_GET['status'] ?? '', ['aktif', 'nonaktif', 'alumni'], true) ? $_GET['status'] : '';
$kelas = ctype_digit($_GET['kelas'] ?? '') ? (int)$_GET['kelas'] : 0;
$cari = trim($_GET['cari'] ?? '');

$sql = 'SELECT id,nama,username,email,kelas,status FROM pengguna WHERE peran=?'; $p = [$peran];
if ($status) { $sql .= ' AND status=?'; $p[] = $status; }
if ($peran === 'siswa' && $kelas) { $sql .= ' AND kelas=?'; $p[] = $kelas; }
if ($cari !== '') { $sql .= ' AND (nama LIKE ? OR username LIKE ? OR email LIKE ?)'; array_push($p, "%$cari%", "%$cari%", "%$cari%"); }
$baris = q($sql . ' ORDER BY nama LIMIT 500', $p)->fetchAll();

halaman_awal('Pengguna', $u, 'pengguna.php'); ?>
<div class="flex items-start justify-between mb-6"><div><h1 class="text-2xl font-bold">Pengguna</h1><p class="text-sm text-slate-500">Kelola akun siswa, tutor, dan admin.</p></div>
  <a href="pengguna_form.php?peran=<?= $peran ?>" class="rounded-xl bg-brand text-white px-4 py-2.5 text-sm font-medium">Tambah pengguna</a></div>
<div class="flex gap-2 mb-4"><?php foreach (['siswa' => 'Siswa', 'tutor' => 'Tutor', 'admin' => 'Admin'] as $k => $l): ?>
  <a href="?peran=<?= $k ?>" class="rounded-full px-4 py-1.5 text-sm <?= $k === $peran ? 'bg-brand text-white' : 'bg-slate-100 hover:bg-slate-200' ?>"><?= $l ?></a><?php endforeach; ?></div>
<form class="flex flex-wrap gap-2 mb-2"><input type="hidden" name="peran" value="<?= $peran ?>">
  <input name="cari" value="<?= e($cari) ?>" placeholder="Cari nama, username, atau email" class="flex-1 min-w-56 rounded-xl border border-slate-300 px-3 py-2 text-sm">
  <select name="status" class="rounded-xl border border-slate-300 px-3 py-2 text-sm"><option value="">Semua status</option>
    <?php foreach (['aktif', 'nonaktif', 'alumni'] as $s): ?><option <?= $s === $status ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select>
  <?php if ($peran === 'siswa'): ?><select name="kelas" class="rounded-xl border border-slate-300 px-3 py-2 text-sm"><option value="">Semua kelas</option>
    <?php for ($k = 4; $k <= 12; $k++): ?><option value="<?= $k ?>" <?= $k === $kelas ? 'selected' : '' ?>>Kelas <?= $k ?></option><?php endfor; ?></select><?php endif; ?>
  <button class="rounded-xl bg-slate-900 text-white px-4 py-2 text-sm">Terapkan</button></form>
<p class="text-xs text-slate-500 mb-3">Klik nama untuk mengubah informasi profil atau mengatur ulang kata sandi.</p>
<div class="overflow-x-auto rounded-2xl border border-slate-200"><table class="w-full text-sm">
  <thead class="bg-slate-50 text-left text-slate-500"><tr><th class="p-3">Nama</th><th class="p-3">Username</th><th class="p-3">Email</th><?php if ($peran === 'siswa') echo '<th class="p-3">Kelas</th>'; ?><th class="p-3">Status</th></tr></thead><tbody>
  <?php foreach ($baris as $r): ?><tr class="border-t border-slate-100">
    <td class="p-3"><a class="text-brand font-medium hover:underline" href="pengguna_form.php?id=<?= $r['id'] ?>"><?= e($r['nama']) ?><?= $r['id'] == $u['id'] ? ' (Anda)' : '' ?></a></td>
    <td class="p-3"><?= e($r['username']) ?></td><td class="p-3"><?= e($r['email'] ?: '-') ?></td>
    <?php if ($peran === 'siswa') echo '<td class="p-3">' . e($r['kelas']) . '</td>'; ?>
    <td class="p-3"><span class="rounded-full px-2.5 py-0.5 text-xs <?= $r['status'] === 'aktif' ? 'bg-green-100 text-green-800' : 'bg-slate-200 text-slate-700' ?>"><?= ucfirst($r['status']) ?></span></td></tr>
  <?php endforeach; if (!$baris) echo '<tr><td class="p-6 text-center text-slate-500" colspan="5">Data tidak ditemukan.</td></tr>'; ?></tbody></table></div>
<?php halaman_akhir();
