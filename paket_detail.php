<?php
require __DIR__ . '/app/paket.php'; require __DIR__ . '/app/layout.php';
$u = wajib_login(['admin', 'tutor']); sinkron_status();
$id = (int)($_GET['id'] ?? 0); $p = ambil_paket($id, $u); $jenis = $p['jenis']; $draf = $p['status'] === 'draf';
$balik = "paket_detail.php?id=$id";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek(); $aksi = $_POST['aksi'] ?? '';
    if ($aksi === 'pengaturan' && $draf) {
        [$d, $kelas, $err] = baca_pengaturan($jenis);
        if (!$err && !$kelas) $err = 'Pilih minimal satu kelas target.';
        if ($err) flash('galat', $err);
        else { q('UPDATE paket_soal SET ' . implode('=?,', array_keys($d)) . '=? WHERE id=?', [...array_values($d), $id]); simpan_kelas($id, $kelas); flash('sukses', 'Pengaturan disimpan.'); }
    } elseif ($aksi === 'subtes_tambah' && $draf && $jenis === 'tryout') {
        $nm = trim($_POST['nama'] ?? ''); $dur = (int)($_POST['durasi'] ?? 0); $tg = (int)($_POST['target'] ?? 0);
        if ($nm === '' || $dur < 1) flash('galat', 'Nama subtes dan durasi (menit) wajib diisi.');
        else { $ur = 1 + (int)q('SELECT COALESCE(MAX(urutan),0) FROM subtes WHERE id_paket=?', [$id])->fetchColumn();
               q('INSERT INTO subtes (id_paket,nama,durasi,target_soal,urutan) VALUES (?,?,?,?,?)', [$id, $nm, $dur, $tg ?: null, $ur]); flash('sukses', 'Subtes ditambahkan.'); }
    } elseif ($aksi === 'subtes_hapus' && $draf) {
        q('DELETE FROM subtes WHERE id=? AND id_paket=?', [(int)($_POST['sid'] ?? 0), $id]); flash('sukses', 'Subtes dan soalnya dihapus.');
    } elseif ($aksi === 'hapus' && $draf) {
        q('DELETE FROM paket_soal WHERE id=?', [$id]); flash('sukses', 'Draf dihapus.'); redirect("$jenis.php");
    } elseif ($aksi === 'status') {
        $ke = $_POST['ke'] ?? ''; $dari = $p['status'];
        $boleh = ['draf' => $jenis === 'tryout' ? ['siap', 'terbit'] : ['terbit'], 'siap' => ['draf'], 'terbit' => ['ditutup'], 'ditutup' => ['arsip'], 'arsip' => ['ditutup']];
        if (!in_array($ke, $boleh[$dari] ?? [], true)) flash('galat', 'Perubahan status tidak diizinkan.');
        elseif ($dari === 'draf' && ($m = kelengkapan($p))) flash('galat', 'Belum lengkap: ' . implode('; ', $m) . '.');
        elseif ($ke === 'siap' && !$p['waktu_buka']) flash('galat', 'Isi waktu buka dulu, atau pilih "Publikasikan sekarang".');
        else {
            if ($ke === 'terbit' && $dari === 'draf' && $jenis === 'tryout' && !$p['waktu_buka']) q('UPDATE paket_soal SET waktu_buka=NOW() WHERE id=?', [$id]);
            q('UPDATE paket_soal SET status=? WHERE id=?', [$ke, $id]); flash('sukses', "Status menjadi $ke.");
        }
    }
    redirect($balik);
}
$kelasPilih = kelas_paket($id); $masalah = $draf ? kelengkapan($p) : [];
$subtes = $jenis === 'tryout' ? q('SELECT s.*, (SELECT COUNT(*) FROM soal WHERE id_subtes=s.id) n FROM subtes s WHERE id_paket=? ORDER BY urutan', [$id])->fetchAll() : [];
$nSoal = (int)q('SELECT COUNT(*) FROM soal WHERE id_paket=?', [$id])->fetchColumn();
$tbl = fn($ke, $teks, $cls = 'border-slate-300 hover:bg-slate-50', $kf = null) => '<form method="post" class="inline">' . csrf_field() . '<input type="hidden" name="aksi" value="status"><input type="hidden" name="ke" value="' . $ke . '"><button class="rounded-xl border px-4 py-2 text-sm ' . $cls . '">' . $teks . '</button></form>';
halaman_awal($p['judul'], $u, "$jenis.php"); ?>
<a href="<?= $jenis ?>.php" class="text-sm text-brand">← Semua <?= $jenis ?></a>
<div class="flex items-center gap-3 mt-2"><h1 class="text-2xl font-bold"><?= e($p['judul']) ?></h1><?= badge_status($p['status']) ?></div>
<p class="text-sm text-slate-500 mb-6"><?= e(label_kelas($kelasPilih)) ?> · oleh <?= e($p['pembuat']) ?></p>

<section class="rounded-2xl border border-slate-200 p-5 mb-6"><h2 class="font-semibold mb-2">Status dan publikasi</h2>
<?php if ($draf): ?>
  <?php if ($masalah): ?><div class="rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-sm p-3 mb-3">Belum lengkap, perbaiki dulu:<ul class="list-disc ml-5"><?php foreach ($masalah as $m) echo '<li>' . e($m) . '</li>'; ?></ul></div>
  <?php else: ?><p class="text-sm text-green-700 mb-3">Semua syarat terpenuhi.</p><?php endif; ?>
  <p class="text-xs text-slate-500 mb-3">Setelah dipublikasikan, subtes, soal, dan kunci tidak bisa diubah lagi.<?= $jenis === 'tryout' ? ' “Tandai siap” menunggu waktu buka lalu mempublikasikan otomatis.' : '' ?></p>
  <div class="flex flex-wrap gap-2"><?php if ($jenis === 'tryout') echo $tbl('siap', 'Tandai siap'); echo $tbl('terbit', 'Publikasikan sekarang', 'bg-brand text-white border-brand');
    ?><form method="post" class="inline" onsubmit="return confirm('Hapus draf ini beserta isinya?')"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><button class="rounded-xl border border-red-300 text-red-700 px-4 py-2 text-sm">Hapus draf</button></form></div>
<?php else: ?><div class="flex flex-wrap gap-2 items-center">
  <?php if ($p['status'] === 'siap') echo '<span class="text-sm text-slate-500">Menunggu waktu buka (' . e(date('d M Y, H.i', strtotime($p['waktu_buka']))) . ' WIB).</span>' . $tbl('draf', 'Kembalikan ke draf');
        if ($p['status'] === 'terbit') echo $tbl('ditutup', 'Tutup sekarang');
        if ($p['status'] === 'ditutup') echo $tbl('arsip', 'Arsipkan');
        if ($p['status'] === 'arsip') echo $tbl('ditutup', 'Pulihkan'); ?></div>
  <p class="text-xs text-slate-500 mt-3">Isi sudah dikunci. Pengaturan hanya bisa diubah saat berstatus draf.</p><?php endif; ?></section>

<section class="rounded-2xl border border-slate-200 p-5 mb-6"><h2 class="font-semibold mb-3"><?= $jenis === 'tryout' ? 'Subtes dan soal' : 'Soal' ?></h2>
<?php if ($jenis === 'latihan'): ?><p class="text-sm mb-3"><?= $nSoal ?> soal.</p><a href="soal_daftar.php?paket=<?= $id ?>" class="rounded-xl bg-slate-900 text-white px-4 py-2 text-sm"><?= $draf ? 'Kelola soal' : 'Lihat soal' ?></a>
<?php else: ?><div class="space-y-2 mb-4">
  <?php foreach ($subtes as $s): ?><div class="flex items-center justify-between rounded-xl bg-slate-50 px-4 py-3 text-sm"><div><b><?= e($s['nama']) ?></b> · <?= $s['durasi'] ?> menit · <?= $s['n'] ?> soal<?= $s['target_soal'] ? ' (target ' . $s['target_soal'] . ')' : '' ?></div>
    <div class="flex gap-3 items-center"><a class="text-brand" href="soal_daftar.php?paket=<?= $id ?>&subtes=<?= $s['id'] ?>"><?= $draf ? 'Kelola soal' : 'Lihat soal' ?></a>
    <?php if ($draf): ?><form method="post" onsubmit="return confirm('Hapus subtes beserta semua soalnya?')"><?= csrf_field() ?><input type="hidden" name="aksi" value="subtes_hapus"><input type="hidden" name="sid" value="<?= $s['id'] ?>"><button class="text-red-600">Hapus</button></form><?php endif; ?></div></div>
  <?php endforeach; if (!$subtes) echo '<p class="text-sm text-slate-500">Belum ada subtes.</p>'; ?></div>
  <?php if ($draf): ?><form method="post" class="flex flex-wrap gap-2 items-end"><?= csrf_field() ?><input type="hidden" name="aksi" value="subtes_tambah">
    <label class="text-xs font-medium">Nama subtes<input name="nama" required class="block rounded-xl border border-slate-300 px-3 py-2 text-sm"></label>
    <label class="text-xs font-medium">Durasi (menit)<input type="number" min="1" name="durasi" required class="block w-28 rounded-xl border border-slate-300 px-3 py-2 text-sm"></label>
    <label class="text-xs font-medium">Target soal (opsional)<input type="number" min="1" name="target" class="block w-28 rounded-xl border border-slate-300 px-3 py-2 text-sm"></label>
    <button class="rounded-xl bg-slate-900 text-white px-4 py-2 text-sm">Tambah subtes</button></form><?php endif; endif; ?></section>

<section class="rounded-2xl border border-slate-200 p-5"><h2 class="font-semibold mb-3">Pengaturan</h2>
<?php if ($draf): ?><form method="post" class="max-w-2xl space-y-5"><?= csrf_field() ?><input type="hidden" name="aksi" value="pengaturan">
  <?php require __DIR__ . '/app/paket_fields.php'; ?><button class="rounded-xl bg-brand text-white px-5 py-2.5 font-medium">Simpan pengaturan</button></form>
<?php else: ?><p class="text-sm text-slate-500">Pengaturan terkunci setelah draf.</p><?php endif; ?></section>
<?php halaman_akhir();
