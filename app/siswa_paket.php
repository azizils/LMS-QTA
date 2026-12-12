<?php // Daftar & detail tryout/latihan untuk siswa. Variabel: $jenis, $u.
require_once __DIR__ . '/pengerjaan.php'; require_once __DIR__ . '/layout.php';
sinkron_status(); selesaikan_kedaluwarsa($u['id']);
$file = $jenis . '.php'; $id = (int)($_GET['id'] ?? 0);

if (!$id) {
    $daftar = q("SELECT p.* FROM paket_soal p JOIN paket_kelas k ON k.id_paket=p.id AND k.kelas=? WHERE p.jenis=? AND p.status IN ('terbit'" . ($jenis === 'tryout' ? ",'ditutup'" : '') . ") ORDER BY p.dibuat DESC", [(string)$u['kelas'], $jenis])->fetchAll();
    halaman_awal($jenis === 'tryout' ? 'Tryout' : 'Latihan Soal', $u, $file);
    echo '<h1 class="text-2xl font-bold mb-1">' . ($jenis === 'tryout' ? 'Tryout' : 'Latihan Soal') . '</h1><p class="text-sm text-slate-500 mb-6">Untuk kelas ' . e($u['kelas']) . '.</p><div class="space-y-3">';
    foreach ($daftar as $r) {
        $jalan = (int)q("SELECT COUNT(*) FROM pengerjaan WHERE id_paket=? AND id_siswa=? AND status='berjalan'", [$r['id'], $u['id']])->fetchColumn();
        $skor = q("SELECT MAX(skor) FROM pengerjaan WHERE id_paket=? AND id_siswa=? AND status='selesai'", [$r['id'], $u['id']])->fetchColumn();
        echo '<a href="?id=' . $r['id'] . '" class="flex items-center justify-between rounded-2xl border border-slate-200 px-5 py-4 hover:bg-slate-50"><div><div class="font-medium">' . e($r['judul']) . '</div><div class="text-sm text-slate-500">'
           . ($jenis === 'tryout' ? ($r['waktu_tutup'] ? 'Tutup ' . e(date('d M Y, H.i', strtotime($r['waktu_tutup']))) . ' WIB' : 'Tanpa batas tutup') : ($r['batas_waktu'] ? $r['batas_waktu'] . ' menit' : 'Tanpa batas waktu'))
           . '</div></div><div class="text-sm">' . ($r['status'] === 'ditutup' ? '<span class="rounded-full bg-red-100 text-red-800 px-2.5 py-0.5 text-xs mr-2">Ditutup</span>' : '') . ($jalan ? '<span class="rounded-full bg-amber-100 text-amber-800 px-2.5 py-0.5 text-xs">Sedang berjalan</span>' : ($skor !== false && $skor !== null && ($jenis === 'latihan' || $r['tampil_skor']) ? 'Terbaik: ' . (float)$skor : '')) . '</div></a>';
    }
    if (!$daftar) echo '<p class="text-sm text-slate-500">Belum ada ' . $jenis . ' untuk kelas Anda.</p>';
    echo '</div>'; halaman_akhir(); exit;
}

$p = q("SELECT p.* FROM paket_soal p JOIN paket_kelas k ON k.id_paket=p.id AND k.kelas=? WHERE p.id=? AND p.jenis=? AND p.status IN ('terbit'" . ($jenis === 'tryout' ? ",'ditutup'" : '') . ")", [(string)$u['kelas'], $id, $jenis])->fetch();
if (!$p) { http_response_code(404); exit('Tidak tersedia untuk kelas Anda.'); }
$buka = !$p['waktu_buka'] || strtotime($p['waktu_buka']) <= time(); $tutup = $p['status'] === 'ditutup' || ($p['waktu_tutup'] && strtotime($p['waktu_tutup']) <= time());
$rows = q('SELECT * FROM pengerjaan WHERE id_paket=? AND id_siswa=? ORDER BY percobaan_ke, id', [$id, $u['id']])->fetchAll();
$jalan = null; foreach ($rows as $r) if ($r['status'] === 'berjalan') $jalan = $r;
$ke = $rows ? max(array_column($rows, 'percobaan_ke')) : 0;

if ($jenis === 'tryout') {
    $subtes = q('SELECT s.*, (SELECT COUNT(*) FROM soal WHERE id_subtes=s.id) n FROM subtes s WHERE id_paket=? ORDER BY urutan', [$id])->fetchAll();
    $selesaiKe = fn($k) => count(array_filter($rows, fn($r) => $r['percobaan_ke'] == $k && $r['status'] === 'selesai'));
    $kerja = $ke ?: 1; if ($ke && $selesaiKe($ke) >= count($subtes) && $ke < $p['percobaan_maks'] && $p['status'] === 'terbit') $kerja = $ke + 1;
    // hanya satu subtes berjalan pada satu waktu (di semua tryout)
    $jalanLain = q("SELECT id FROM pengerjaan WHERE id_siswa=? AND status='berjalan' AND id_subtes IS NOT NULL LIMIT 1", [$u['id']])->fetchColumn();
    $bisaMulai = $buka && !$tutup && !$jalanLain && $kerja <= $p['percobaan_maks'];
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek(); $nm = false;
    if ($jenis === 'tryout' && $bisaMulai) {
        $sid = (int)($_POST['sid'] ?? 0); $s = array_values(array_filter($subtes, fn($x) => $x['id'] == $sid))[0] ?? null;
        $sudah = array_filter($rows, fn($r) => $r['id_subtes'] == $sid && $r['percobaan_ke'] == $kerja);
        if ($s && $s['n'] > 0 && !$sudah) { q("INSERT INTO pengerjaan (id_paket,id_subtes,id_siswa,percobaan_ke,status,jawaban,tanda_ragu,diperiksa,waktu_mulai) VALUES (?,?,?,?, 'berjalan','{}','[]','[]',NOW())", [$id, $sid, $u['id'], $kerja]); $nm = (int)db()->lastInsertId(); }
    } elseif ($jenis === 'latihan' && $buka && !$jalan) {
        if (q('SELECT 1 FROM soal WHERE id_paket=? LIMIT 1', [$id])->fetch()) { q("INSERT INTO pengerjaan (id_paket,id_subtes,id_siswa,percobaan_ke,status,jawaban,tanda_ragu,diperiksa,waktu_mulai) VALUES (?,NULL,?,?, 'berjalan','{}','[]','[]',NOW())", [$id, $u['id'], $ke + 1]); $nm = (int)db()->lastInsertId(); }
    }
    redirect($nm ? "kerja.php?id=$nm" : "$file?id=$id");
}
halaman_awal($p['judul'], $u, $file); ?>
<a href="<?= $file ?>" class="text-sm text-brand">← Kembali</a><h1 class="text-2xl font-bold mt-2"><?= e($p['judul']) ?></h1>
<?php if ($p['deskripsi']): ?><p class="text-sm text-slate-500"><?= e($p['deskripsi']) ?></p><?php endif; ?>
<?php if ($jenis === 'tryout'): ?>
<div class="rounded-2xl border border-slate-200 p-5 my-5 text-sm space-y-1"><div class="font-semibold mb-1">Aturan</div>
  <div>Setiap subtes hanya bisa dikerjakan sekali per percobaan. Waktu subtes terus berjalan walau Anda keluar halaman.</div>
  <div>Percobaan: <?= max($ke, 1) ?> dari <?= $p['percobaan_maks'] ?> · Skor dipakai: <?= $p['skor_dipakai'] === 'tertinggi' ? 'tertinggi' : 'percobaan terakhir' ?></div>
  <?php if ($jalanLain && !$jalan) echo '<div class="text-amber-700">Anda masih punya subtes yang sedang berjalan di tryout lain. Selesaikan dulu sebelum memulai yang lain.</div>'; if (!$buka) echo '<div class="text-amber-700">Belum dibuka.</div>'; if ($tutup) echo '<div class="text-red-700">Sudah ditutup.</div>'; ?></div>
<h2 class="font-semibold mb-2">Subtes (percobaan ke-<?= $kerja ?>)</h2><div class="space-y-2 mb-6">
<?php foreach ($subtes as $s):
    $r = array_values(array_filter($rows, fn($x) => $x['id_subtes'] == $s['id'] && $x['percobaan_ke'] == $kerja))[0] ?? null; ?>
  <div class="flex items-center justify-between rounded-xl border border-slate-200 px-4 py-3 text-sm"><div><b><?= e($s['nama']) ?></b> · <?= $s['n'] ?> soal · <?= $s['durasi'] ?> menit</div>
  <?php if ($r && $r['status'] === 'berjalan'): ?><a class="rounded-xl bg-brand text-white px-4 py-2" href="kerja.php?id=<?= $r['id'] ?>">Lanjutkan</a>
  <?php elseif ($r): ?><span class="text-slate-500">Selesai<?= $p['tampil_skor'] ? ' · skor ' . (float)$r['skor'] : '' ?></span>
  <?php elseif ($bisaMulai && $s['n'] > 0): ?><form method="post" onsubmit="return confirm('Mulai subtes <?= e($s['nama']) ?>? Timer langsung berjalan dan subtes ini hanya bisa dikerjakan sekali.')"><?= csrf_field() ?><input type="hidden" name="sid" value="<?= $s['id'] ?>"><button class="rounded-xl bg-brand text-white px-4 py-2">Mulai</button></form>
  <?php else: ?><span class="text-slate-400">Belum bisa dimulai</span><?php endif; ?></div><?php endforeach; ?></div>
<?php else: ?>
<div class="rounded-2xl border border-slate-200 p-5 my-5 text-sm space-y-1"><div>Batas waktu: <?= $p['batas_waktu'] ? $p['batas_waktu'] . ' menit' : 'tanpa batas' ?> · Umpan balik langsung: <?= $p['umpan_balik_langsung'] ? 'ya' : 'tidak' ?> · Boleh diulang sebanyak apa pun.</div></div>
<?php if ($jalan): ?><a href="kerja.php?id=<?= $jalan['id'] ?>" class="inline-block rounded-xl bg-brand text-white px-5 py-2.5 mb-6">Lanjutkan latihan</a>
<?php else: ?><form method="post" class="mb-6"><?= csrf_field() ?><button class="rounded-xl bg-brand text-white px-5 py-2.5"><?= $ke ? 'Mulai latihan baru (ulangi)' : 'Mulai latihan' ?></button></form><?php endif; endif; ?>
<?php if ($jenis === 'tryout' && $rows):
    $ada = array_values(array_unique(array_column($rows, 'percobaan_ke'))); $pil = (int)($_GET['p'] ?? $ke); if (!in_array($pil, $ada)) $pil = $ke; $skorSub = []; ?>
<h2 class="font-semibold mb-2">Hasil</h2>
<div class="flex gap-2 mb-3 text-sm"><?php foreach ($ada as $a): ?><a href="?id=<?= $id ?>&p=<?= $a ?>" class="rounded-full px-3 py-1 <?= $a == $pil ? 'bg-brand text-white' : 'bg-slate-100' ?>">Percobaan <?= $a ?></a><?php endforeach; ?></div>
<div class="overflow-x-auto rounded-2xl border border-slate-200 mb-3"><table class="w-full text-sm"><thead class="bg-slate-50 text-left text-slate-500"><tr><th class="p-3">Subtes</th><th class="p-3">Status</th>
<?php if ($p['tampil_skor']) echo '<th class="p-3">Poin</th><th class="p-3">Skor</th>'; ?><th class="p-3">Benar</th><th class="p-3">Salah/sebagian</th><th class="p-3">Kosong</th><th class="p-3"></th></tr></thead><tbody>
<?php foreach ($subtes as $s): $r = array_values(array_filter($rows, fn($x) => $x['id_subtes'] == $s['id'] && $x['percobaan_ke'] == $pil))[0] ?? null;
    if (!$r || $r['status'] !== 'selesai') { $skorSub[] = 0; ?><tr class="border-t border-slate-100"><td class="p-3"><?= e($s['nama']) ?></td><td class="p-3 text-slate-500"><?= $r ? 'sedang berjalan' : 'belum dikerjakan' ?></td><td class="p-3" colspan="<?= $p['tampil_skor'] ? 6 : 4 ?>"></td></tr><?php continue; }
    [$d, $tt, $h] = hitung_skor(q('SELECT * FROM soal WHERE id_subtes=?', [$s['id']])->fetchAll(), jdecode($r['jawaban'])); $skorSub[] = (float)$r['skor']; ?>
  <tr class="border-t border-slate-100"><td class="p-3"><?= e($s['nama']) ?></td><td class="p-3">selesai<?= $r['selesai_otomatis'] ? ' (waktu habis)' : '' ?></td>
  <?php if ($p['tampil_skor']) echo '<td class="p-3">' . round($d, 2) . '/' . (float)$tt . '</td><td class="p-3">' . (float)$r['skor'] . '</td>'; ?>
  <td class="p-3"><?= $h['benar'] ?></td><td class="p-3"><?= $h['salah'] + $h['sebagian'] ?></td><td class="p-3"><?= $h['kosong'] ?></td><td class="p-3"><a class="text-brand" href="hasil_siswa.php?id=<?= $r['id'] ?>">Kunci dan pembahasan ›</a></td></tr>
<?php endforeach; ?></tbody></table></div>
<p class="text-sm mb-6"><?php echo $p['tampil_skor'] ? 'Skor total (rata-rata semua subtes; yang belum dikerjakan dihitung 0): <b>' . number_format(array_sum($skorSub) / max(1, count($subtes)), 2) . '</b>' : 'Skor tidak ditampilkan oleh pengajar.'; ?></p>
<?php endif; if ($jenis === 'latihan'): ?><h2 class="font-semibold mb-2">Riwayat</h2><div class="space-y-2">
<?php foreach (array_reverse($rows) as $r): if ($r['status'] !== 'selesai') continue; ?>
  <a href="hasil_siswa.php?id=<?= $r['id'] ?>" class="flex justify-between rounded-xl border border-slate-200 px-4 py-3 text-sm hover:bg-slate-50"><span>Percobaan ke-<?= $r['percobaan_ke'] ?><?= $r['id_subtes'] ? ' · ' . e(q('SELECT nama FROM subtes WHERE id=?', [$r['id_subtes']])->fetchColumn()) : '' ?> · <?= e(date('d M Y, H.i', strtotime($r['waktu_selesai']))) ?></span>
  <span><?= $jenis === 'latihan' || $p['tampil_skor'] ? 'Skor ' . (float)$r['skor'] : 'Lihat' ?> ›</span></a><?php endforeach; if (!array_filter($rows, fn($r) => $r['status'] === 'selesai')) echo '<p class="text-sm text-slate-500">Belum ada pengerjaan selesai.</p>'; ?></div><?php endif; halaman_akhir();
