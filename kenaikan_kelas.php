<?php
require __DIR__ . '/app/helpers.php'; require __DIR__ . '/app/layout.php';
$u = wajib_login(['admin']);
$aktif = "peran='siswa' AND status='aktif'";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    if (trim($_POST['konfirmasi'] ?? '') !== 'NAIKKAN KELAS') { flash('galat', 'Konfirmasi tidak sesuai. Dibatalkan.'); redirect('kenaikan_kelas.php'); }
    $pdo = db(); $batch = date('YmdHis');
    try {
        $pdo->beginTransaction();
        q("INSERT INTO log_kenaikan_kelas (batch,id_pengguna,kelas_lama,status_lama) SELECT ?,id,kelas,status FROM pengguna WHERE $aktif", [$batch]);
        $lulus = q("UPDATE pengguna SET status='alumni' WHERE $aktif AND kelas=12")->rowCount();   // alumni dulu
        $naik = q("UPDATE pengguna SET kelas=kelas+1 WHERE $aktif AND kelas<12")->rowCount();
        $pdo->commit();
        flash('sukses', "Kenaikan kelas berhasil: $naik naik kelas, $lulus jadi alumni. Cadangan tersimpan (batch $batch).");
    } catch (Throwable $x) { $pdo->rollBack(); flash('galat', 'Gagal, tidak ada data yang diubah.'); }
    redirect('kenaikan_kelas.php');
}
$per = q("SELECT kelas, COUNT(*) j FROM pengguna WHERE $aktif GROUP BY kelas ORDER BY kelas")->fetchAll();
$lulus = array_sum(array_map(fn($r) => $r['kelas'] == 12 ? $r['j'] : 0, $per));
$naik = array_sum(array_column($per, 'j')) - $lulus;
$tetap = (int)q("SELECT COUNT(*) FROM pengguna WHERE peran='siswa' AND status<>'aktif'")->fetchColumn();
halaman_awal('Kenaikan kelas', $u, 'kenaikan_kelas.php'); ?>
<h1 class="text-2xl font-bold">Kenaikan kelas</h1><p class="text-sm text-slate-500 mb-6">Biasanya dilakukan bulan Juni. Periksa pratinjau, lalu konfirmasi.</p>
<div class="grid grid-cols-3 gap-4 mb-6 max-w-xl"><?php foreach (['Naik kelas' => $naik, 'Jadi alumni' => $lulus, 'Tidak berubah' => $tetap] as $l => $a): ?>
  <div class="rounded-2xl border border-slate-200 p-4"><div class="text-sm text-slate-500"><?= $l ?></div><div class="text-2xl font-bold"><?= $a ?></div></div><?php endforeach; ?></div>
<table class="text-sm mb-6 w-full max-w-xl rounded-2xl border border-slate-200"><thead class="bg-slate-50 text-left text-slate-500"><tr><th class="p-3">Kelas sekarang</th><th class="p-3">Siswa aktif</th><th class="p-3">Menjadi</th></tr></thead>
<?php foreach ($per as $r): ?><tr class="border-t border-slate-100"><td class="p-3">Kelas <?= $r['kelas'] ?></td><td class="p-3"><?= $r['j'] ?></td><td class="p-3"><?= $r['kelas'] == 12 ? 'Alumni' : 'Kelas ' . ($r['kelas'] + 1) ?></td></tr><?php endforeach; ?></table>
<?php if ($per): ?><form method="post" class="max-w-xl rounded-2xl border border-red-200 bg-red-50 p-5 space-y-3"><?= csrf_field() ?>
  <p class="text-sm text-red-800">Tindakan ini mengubah kelas semua siswa aktif sekaligus dan tidak punya tombol batalkan. Data sebelum perubahan disimpan di tabel <code>log_kenaikan_kelas</code> untuk pemulihan.</p>
  <label class="block text-sm font-medium">Ketik NAIKKAN KELAS untuk mengonfirmasi<input name="konfirmasi" autocomplete="off" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5"></label>
  <button class="rounded-xl bg-red-600 text-white px-5 py-2.5 font-medium">Naikkan kelas sekarang</button></form>
<?php else: echo '<p class="text-sm text-slate-500">Tidak ada siswa aktif.</p>'; endif; halaman_akhir();
