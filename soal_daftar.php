<?php
require __DIR__ . '/app/paket.php'; require __DIR__ . '/app/layout.php';
$u = wajib_login(['admin', 'tutor']);
$idp = (int)($_GET['paket'] ?? 0); $p = ambil_paket($idp, $u); $draf = $p['status'] === 'draf';
$ids = (int)($_GET['subtes'] ?? 0); $subtes = null;
if ($p['jenis'] === 'tryout') {
    $subtes = q('SELECT * FROM subtes WHERE id=? AND id_paket=?', [$ids, $idp])->fetch();
    if (!$subtes) { http_response_code(404); exit('Subtes tidak ditemukan.'); }
}
$qs = "paket=$idp" . ($subtes ? "&subtes=$ids" : '');
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $draf) {
    csrf_cek();
    q('DELETE FROM soal WHERE id=? AND id_paket=?', [(int)($_POST['sid'] ?? 0), $idp]); flash('sukses', 'Soal dihapus.');
    redirect("soal_daftar.php?$qs");
}
$soal = $subtes ? q('SELECT * FROM soal WHERE id_subtes=? ORDER BY urutan', [$ids])->fetchAll() : q('SELECT * FROM soal WHERE id_paket=? ORDER BY urutan', [$idp])->fetchAll();
halaman_awal('Daftar soal', $u, $p['jenis'] . '.php'); ?>
<a href="paket_detail.php?id=<?= $idp ?>" class="text-sm text-brand">← Kembali ke <?= e($p['jenis']) ?></a>
<div class="flex items-start justify-between mt-2 mb-6"><div><h1 class="text-2xl font-bold">Soal<?= $subtes ? ': ' . e($subtes['nama']) : '' ?></h1><p class="text-sm text-slate-500"><?= ucfirst($p['jenis']) ?>: <?= e($p['judul']) ?> · <?= count($soal) ?> soal</p></div>
  <?php if ($draf): ?><a href="soal_form.php?<?= $qs ?>" class="rounded-xl bg-brand text-white px-4 py-2.5 text-sm font-medium">Tambah soal</a><?php endif; ?></div>
<div class="space-y-3">
<?php foreach ($soal as $i => $s): ?><div class="flex items-center justify-between rounded-2xl border border-slate-200 px-5 py-4">
  <div class="min-w-0"><div class="text-xs text-slate-500">No. <?= $i + 1 ?> · <?= NAMA_TIPE[$s['tipe']] ?> · <?= rtrim(rtrim($s['poin'], '0'), '.') ?> poin</div>
    <div class="truncate"><?= e(mb_strimwidth(strip_tags($s['isi']), 0, 120, '…')) ?></div></div>
  <div class="flex gap-4 text-sm shrink-0 ml-4"><a class="text-brand" href="soal_form.php?<?= $qs ?>&id=<?= $s['id'] ?>"><?= $draf ? 'Ubah' : 'Lihat' ?></a>
  <?php if ($draf): ?><form method="post" onsubmit="return confirm('Hapus soal ini?')"><?= csrf_field() ?><input type="hidden" name="sid" value="<?= $s['id'] ?>"><button class="text-red-600">Hapus</button></form><?php endif; ?></div></div>
<?php endforeach; if (!$soal) echo '<p class="text-sm text-slate-500">Belum ada soal. Mulai dengan “Tambah soal”.</p>'; ?></div>
<?php halaman_akhir();
