<?php
require __DIR__ . '/app/helpers.php'; require __DIR__ . '/app/layout.php';
$u = wajib_login(['admin', 'tutor']);
const MAKS_IMPOR = 500; const MIN_KATA_GAME = 10;
const PETA_BAHASA = ['indonesia' => 'indonesia', 'id' => 'indonesia', 'inggris' => 'inggris', 'en' => 'inggris'];   // 'id'/'en' sesuai Figma
$aksi = $_GET['aksi'] ?? ''; $id = (int)($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek(); $do = $_POST['do'] ?? '';
    if ($do === 'simpan') {
        $b = PETA_BAHASA[$_POST['bahasa'] ?? ''] ?? ''; $k = trim($_POST['kata'] ?? ''); $s = trim($_POST['sinonim'] ?? ''); $a = trim($_POST['antonim'] ?? '');
        if (!$b || $k === '' || $s === '' || $a === '') flash('galat', 'Bahasa, kata, sinonim, dan antonim wajib diisi.');
        elseif (max(mb_strlen($k), mb_strlen($s), mb_strlen($a)) > 100) flash('galat', 'Maksimal 100 karakter per isian.');
        elseif (q('SELECT 1 FROM kosakata WHERE bahasa=? AND kata=? AND id<>?', [$b, $k, $id])->fetch()) flash('galat', 'Kata tersebut sudah ada!');
        else {
            if ($id) q('UPDATE kosakata SET bahasa=?,kata=?,sinonim=?,antonim=? WHERE id=?', [$b, $k, $s, $a, $id]);
            else q('INSERT INTO kosakata (bahasa,kata,sinonim,antonim) VALUES (?,?,?,?)', [$b, $k, $s, $a]);
            flash('sukses', 'Kata disimpan.'); redirect('vocabulary.php');
        }
        redirect('vocabulary.php?aksi=form' . ($id ? "&id=$id" : ''));
    }
    if ($do === 'hapus') { q('DELETE FROM kosakata WHERE id=?', [(int)($_POST['id'] ?? 0)]); flash('sukses', 'Kata dihapus.'); redirect('vocabulary.php'); }
    if ($do === 'impor') {   // format tiap baris: kata;sinonim;antonim;bahasa
        $teks = trim($_POST['teks'] ?? '');
        if (!empty($_FILES['berkas']['tmp_name']) && is_uploaded_file($_FILES['berkas']['tmp_name']) && $_FILES['berkas']['size'] < 300000) $teks = preg_replace('/^\xEF\xBB\xBF/', '', file_get_contents($_FILES['berkas']['tmp_name']));
        $baris = array_values(array_filter(array_map('trim', preg_split('/\R/', $teks)), fn($x) => $x !== ''));
        if (!$baris) { flash('galat', 'Tidak ada baris untuk diimpor.'); redirect('vocabulary.php?aksi=impor'); }
        if (count($baris) > MAKS_IMPOR) { flash('galat', 'Maksimal ' . MAKS_IMPOR . ' baris sekali impor! Anda memasukkan ' . count($baris) . ' baris.'); redirect('vocabulary.php?aksi=impor'); }
        $ok = 0; $lewat = 0; $salah = [];
        foreach ($baris as $n => $r) {
            $c = array_map('trim', explode(';', $r)); $b = PETA_BAHASA[strtolower($c[3] ?? '')] ?? '';
            if (count($c) < 4 || !$b || $c[0] === '' || $c[1] === '' || $c[2] === '' || mb_strlen($c[0]) > 100 || mb_strlen($c[1]) > 100 || mb_strlen($c[2]) > 100) { $salah[] = $n + 1; continue; }
            q('INSERT IGNORE INTO kosakata (bahasa,kata,sinonim,antonim) VALUES (?,?,?,?)', [$b, $c[0], $c[1], $c[2]])->rowCount() ? $ok++ : $lewat++;
        }
        flash(!$ok && $salah ? 'galat' : 'sukses', "Ditambahkan: $ok | Dilewati (sudah ada): $lewat | Tidak valid: " . count($salah) . ($salah ? ' (baris ' . implode(', ', array_slice($salah, 0, 20)) . (count($salah) > 20 ? ', ...' : '') . '). Penyebab umum: bahasa bukan id/en, atau kata/sinonim/antonim kosong.' : ''));
        redirect('vocabulary.php');
    }
}
$jml = q('SELECT bahasa, COUNT(*) n FROM kosakata GROUP BY bahasa')->fetchAll(PDO::FETCH_KEY_PAIR);
$inp = 'mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm';
halaman_awal('Vocabulary', $u, 'vocabulary.php');

if ($aksi === 'form'): $k = $id ? q('SELECT * FROM kosakata WHERE id=?', [$id])->fetch() : null; ?>
<a href="vocabulary.php" class="text-sm text-brand">← Kembali</a><h1 class="text-2xl font-bold mt-2 mb-4"><?= $k ? 'Ubah kata' : 'Tambah kata' ?></h1>
<form method="post" class="max-w-md rounded-2xl border border-slate-200 p-6 space-y-4"><?= csrf_field() ?><input type="hidden" name="do" value="simpan">
  <label class="block text-sm font-medium">Bahasa<select name="bahasa" class="<?= $inp ?>"><option value="indonesia">Indonesia</option><option value="inggris" <?= ($k['bahasa'] ?? '') === 'inggris' ? 'selected' : '' ?>>Inggris</option></select></label>
  <?php foreach (['kata' => 'Kata', 'sinonim' => 'Sinonim', 'antonim' => 'Antonim'] as $f => $l): ?><label class="block text-sm font-medium"><?= $l ?><input name="<?= $f ?>" value="<?= e($k[$f] ?? '') ?>" required maxlength="100" class="<?= $inp ?>"></label><?php endforeach; ?>
  <button class="rounded-xl bg-brand text-white px-5 py-2.5 font-medium">Simpan</button></form>
<?php elseif ($aksi === 'impor'): ?>
<a href="vocabulary.php" class="text-sm text-brand">← Kembali</a><h1 class="text-2xl font-bold mt-2">Impor kata massal</h1>
<p class="text-sm text-slate-500 mb-4">Format tiap baris: <code>kata;sinonim;antonim;bahasa</code> (bahasa: <code>id</code> atau <code>en</code>, maks. <?= MAKS_IMPOR ?> baris). Contoh: <code>bahagia;senang;sedih;id</code></p>
<form method="post" enctype="multipart/form-data" class="max-w-2xl space-y-4"><?= csrf_field() ?><input type="hidden" name="do" value="impor">
  <textarea name="teks" rows="10" placeholder="bahagia;senang;sedih;id&#10;happy;glad;sad;en" class="<?= $inp ?> font-mono"></textarea>
  <label class="block text-sm font-medium">atau unggah file .txt/.csv<input type="file" name="berkas" accept=".txt,.csv" class="mt-1 block text-sm"></label>
  <button class="rounded-xl bg-brand text-white px-5 py-2.5 font-medium">Impor</button></form>
<?php else:
    $bhs = PETA_BAHASA[$_GET['bahasa'] ?? ''] ?? ''; $cari = trim($_GET['cari'] ?? '');
    $sql = 'SELECT * FROM kosakata WHERE 1=1'; $par = [];
    if ($bhs) { $sql .= ' AND bahasa=?'; $par[] = $bhs; }
    if ($cari !== '') { $sql .= ' AND (kata LIKE ? OR sinonim LIKE ? OR antonim LIKE ?)'; array_push($par, "%$cari%", "%$cari%", "%$cari%"); }
    $daftar = q($sql . ' ORDER BY bahasa, kata LIMIT 500', $par)->fetchAll(); ?>
<div class="flex items-start justify-between mb-5"><div><h1 class="text-2xl font-bold">Vocabulary</h1><p class="text-sm text-slate-500">Indonesia: <?= $jml['indonesia'] ?? 0 ?> kata · Inggris: <?= $jml['inggris'] ?? 0 ?> kata (game butuh minimal <?= MIN_KATA_GAME ?> per bahasa)</p></div>
  <div class="flex gap-2"><a href="?aksi=impor" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm">Impor massal</a><a href="?aksi=form" class="rounded-xl bg-brand text-white px-4 py-2.5 text-sm font-medium">Tambah kata</a></div></div>
<form class="flex flex-wrap gap-2 mb-3"><input name="cari" value="<?= e($cari) ?>" placeholder="Cari kata, sinonim, atau antonim" class="flex-1 min-w-48 rounded-xl border border-slate-300 px-3 py-2 text-sm">
  <select name="bahasa" class="rounded-xl border border-slate-300 px-3 py-2 text-sm"><option value="">Semua bahasa</option><option value="indonesia" <?= $bhs === 'indonesia' ? 'selected' : '' ?>>Indonesia</option><option value="inggris" <?= $bhs === 'inggris' ? 'selected' : '' ?>>Inggris</option></select><button class="rounded-xl bg-slate-900 text-white px-4 text-sm">Terapkan</button></form>
<div class="overflow-x-auto rounded-2xl border border-slate-200"><table class="w-full text-sm"><thead class="bg-slate-50 text-left text-slate-500"><tr><th class="p-3">Bahasa</th><th class="p-3">Kata</th><th class="p-3">Sinonim</th><th class="p-3">Antonim</th><th class="p-3"></th></tr></thead><tbody>
<?php foreach ($daftar as $r): ?><tr class="border-t border-slate-100"><td class="p-3"><?= ucfirst($r['bahasa']) ?></td><td class="p-3 font-medium"><?= e($r['kata']) ?></td><td class="p-3"><?= e($r['sinonim']) ?></td><td class="p-3"><?= e($r['antonim']) ?></td>
  <td class="p-3 flex gap-3"><a class="text-brand" href="?aksi=form&id=<?= $r['id'] ?>">Ubah</a><form method="post" onsubmit="return confirm('Hapus kata ini?')"><?= csrf_field() ?><input type="hidden" name="do" value="hapus"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="text-red-600">Hapus</button></form></td></tr><?php endforeach;
  if (!$daftar) echo '<tr><td class="p-6 text-center text-slate-500" colspan="5">Belum ada kata.</td></tr>'; ?></tbody></table></div>
<p class="text-xs text-slate-500 mt-2">Total ditampilkan: <?= count($daftar) ?> kata</p>
<?php endif; halaman_akhir();
