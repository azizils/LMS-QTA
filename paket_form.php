<?php
require __DIR__ . '/app/paket.php'; require __DIR__ . '/app/layout.php';
$u = wajib_login(['admin', 'tutor']);
$jenis = ($_GET['jenis'] ?? $_POST['jenis'] ?? '') === 'latihan' ? 'latihan' : 'tryout';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek(); [$d, $kelas, $err] = baca_pengaturan($jenis);
    if (!$err && !$kelas) $err = 'Pilih minimal satu kelas target.';
    if ($err) { flash('galat', $err); $p = $d; $kelasPilih = $kelas; }
    else {
        $d += ['jenis' => $jenis, 'id_pembuat' => $u['id']];
        q('INSERT INTO paket_soal (' . implode(',', array_keys($d)) . ') VALUES (' . implode(',', array_fill(0, count($d), '?')) . ')', array_values($d));
        $id = (int)db()->lastInsertId(); simpan_kelas($id, $kelas);
        flash('sukses', ucfirst($jenis) . ' dibuat sebagai draf. Tambahkan ' . ($jenis === 'tryout' ? 'subtes dan soal' : 'soal') . ', lalu terbitkan.');
        redirect("paket_detail.php?id=$id");
    }
}
$p ??= []; $kelasPilih ??= [];
halaman_awal("Buat $jenis", $u, "$jenis.php"); ?>
<a href="<?= $jenis ?>.php" class="text-sm text-brand">← Kembali</a><h1 class="text-2xl font-bold mt-2">Buat <?= $jenis ?></h1>
<p class="text-sm text-slate-500 mb-6">Isi pengaturan dasar. <?= $jenis === 'tryout' ? 'Subtes dan soal' : 'Soal' ?> ditambahkan setelah dibuat. Status awal: draf.</p>
<form method="post" class="max-w-2xl rounded-2xl border border-slate-200 p-6 space-y-5"><?= csrf_field() ?><input type="hidden" name="jenis" value="<?= $jenis ?>">
<?php require __DIR__ . '/app/paket_fields.php'; ?>
<div class="flex gap-3"><button class="rounded-xl bg-brand text-white px-5 py-2.5 font-medium">Buat <?= $jenis ?></button><a href="<?= $jenis ?>.php" class="rounded-xl border border-slate-300 px-5 py-2.5">Batal</a></div></form>
<?php halaman_akhir();
