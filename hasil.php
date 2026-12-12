<?php
require __DIR__ . '/app/pengerjaan.php'; require __DIR__ . '/app/layout.php';
$u = wajib_login(['admin', 'tutor']); sinkron_status();
$id = (int)($_GET['id'] ?? 0);
function peringkat(array $baris, string $kunci): array {   // peringkat gaya kompetisi: 1,2,2,4
    usort($baris, fn($a, $b) => $b[$kunci] <=> $a[$kunci]); $r = 0; $prev = null;
    foreach ($baris as $i => &$x) { if ($x[$kunci] !== $prev) { $r = $i + 1; $prev = $x[$kunci]; } $x['rank'] = $r; }
    return $baris;
}
if (!$id) {   // pilih paket
    $jenis = ($_GET['jenis'] ?? '') === 'latihan' ? 'latihan' : 'tryout';
    $sql = "SELECT p.* FROM paket_soal p WHERE p.jenis=? AND p.status NOT IN ('draf','siap')"; $par = [$jenis];
    if ($u['peran'] === 'tutor') { $sql .= ' AND p.id_pembuat=?'; $par[] = $u['id']; }
    $daftar = q($sql . ' ORDER BY p.dibuat DESC LIMIT 300', $par)->fetchAll();
    halaman_awal('Hasil dan peringkat', $u, 'hasil.php'); ?>
<h1 class="text-2xl font-bold mb-1">Hasil dan peringkat</h1><p class="text-sm text-slate-500 mb-4">Pilih <?= $jenis ?> untuk melihat hasil.</p>
<div class="flex gap-2 mb-4"><?php foreach (['tryout' => 'Tryout', 'latihan' => 'Latihan'] as $k => $l): ?><a href="?jenis=<?= $k ?>" class="rounded-full px-4 py-1.5 text-sm <?= $k === $jenis ? 'bg-brand text-white' : 'bg-slate-100' ?>"><?= $l ?></a><?php endforeach; ?></div>
<div class="space-y-3"><?php foreach ($daftar as $r): ?><a href="?id=<?= $r['id'] ?>" class="flex justify-between rounded-2xl border border-slate-200 px-5 py-4 hover:bg-slate-50"><div><div class="font-medium"><?= e($r['judul']) ?></div><div class="text-sm text-slate-500"><?= e(label_kelas(kelas_paket($r['id']))) ?></div></div><?= badge_status($r['status']) ?></a><?php endforeach; if (!$daftar) echo '<p class="text-sm text-slate-500">Belum ada data.</p>'; ?></div>
<?php halaman_akhir(); exit; }

$p = ambil_paket($id, $u); $tryout = $p['jenis'] === 'tryout';
$g = q("SELECT g.*, u.nama, u.kelas FROM pengerjaan g JOIN pengguna u ON u.id=g.id_siswa WHERE g.id_paket=?", [$id])->fetchAll();
halaman_awal('Hasil: ' . $p['judul'], $u, 'hasil.php'); ?>
<a href="hasil.php?jenis=<?= $p['jenis'] ?>" class="text-sm text-brand">← Semua hasil</a><h1 class="text-2xl font-bold mt-2 mb-4">Hasil: <?= e($p['judul']) ?></h1>
<?php if (!$g) { echo '<p class="text-sm text-slate-500">Belum ada pengerjaan.</p>'; halaman_akhir(); exit; }

if ($tryout) {
    $subtes = q('SELECT id,nama FROM subtes WHERE id_paket=? ORDER BY urutan', [$id])->fetchAll(); $per = [];
    foreach ($g as $r) { $per[$r['id_siswa']]['nama'] = $r['nama']; $per[$r['id_siswa']]['kelas'] = $r['kelas'];
        if ($r['status'] === 'selesai') $per[$r['id_siswa']]['s'][$r['id_subtes']][(int)$r['percobaan_ke']] = (float)$r['skor']; }
    $tabel = [];
    foreach ($per as $sid => $d) { $baris = ['nama' => $d['nama'], 'kelas' => $d['kelas'], 'sub' => []];
        foreach ($subtes as $st) { $x = $d['s'][$st['id']] ?? []; $baris['sub'][] = !$x ? 0.0 : ($p['skor_dipakai'] === 'tertinggi' ? max($x) : $x[max(array_keys($x))]); }
        $baris['total'] = round(array_sum($baris['sub']) / max(1, count($subtes)), 2); $tabel[] = $baris; }
    $tabel = peringkat($tabel, 'total'); $tt = array_column($tabel, 'total'); ?>
<div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-4 max-w-2xl"><?php foreach (['Peserta' => count($tt), 'Rata-rata' => round(array_sum($tt) / count($tt), 2), 'Tertinggi' => max($tt), 'Terendah' => min($tt)] as $l => $a): ?><div class="rounded-2xl border border-slate-200 p-4"><div class="text-xs text-slate-500"><?= $l ?></div><div class="text-xl font-bold"><?= $a ?></div></div><?php endforeach; ?></div>
<p class="text-xs text-slate-500 mb-3">Skor total = rata-rata skor semua subtes (subtes belum dikerjakan = 0). Skor yang dipakai: <?= $p['skor_dipakai'] ?>.</p>
<div class="overflow-x-auto rounded-2xl border border-slate-200"><table class="w-full text-sm"><thead class="bg-slate-50 text-left text-slate-500"><tr><th class="p-3">#</th><th class="p-3">Nama</th><th class="p-3">Kelas</th>
<?php foreach ($subtes as $st) echo '<th class="p-3">' . e($st['nama']) . '</th>'; ?><th class="p-3">Total</th></tr></thead><tbody>
<?php foreach ($tabel as $r): ?><tr class="border-t border-slate-100"><td class="p-3"><?= $r['rank'] ?></td><td class="p-3"><?= e($r['nama']) ?></td><td class="p-3"><?= e($r['kelas']) ?></td>
  <?php foreach ($r['sub'] as $x) echo '<td class="p-3">' . $x . '</td>'; ?><td class="p-3 font-semibold"><?= $r['total'] ?></td></tr><?php endforeach; ?></tbody></table></div>
<?php } else {
    $selesai = array_values(array_filter($g, fn($r) => $r['status'] === 'selesai')); $per = [];
    foreach ($selesai as $r) { $x = &$per[$r['id_siswa']]; $x['nama'] = $r['nama']; $x['kelas'] = $r['kelas']; $x['skor'] = max($x['skor'] ?? 0, (float)$r['skor']); $x['n'] = ($x['n'] ?? 0) + 1; unset($x); }
    $tabel = peringkat(array_values($per), 'skor'); ?>
<div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-4 max-w-2xl"><?php foreach (['Siswa' => count(array_unique(array_column($g, 'id_siswa'))), 'Selesai' => count($selesai), 'Berjalan' => count($g) - count($selesai), 'Rata-rata skor' => $selesai ? round(array_sum(array_column($selesai, 'skor')) / count($selesai), 2) : '-'] as $l => $a): ?><div class="rounded-2xl border border-slate-200 p-4"><div class="text-xs text-slate-500"><?= $l ?></div><div class="text-xl font-bold"><?= $a ?></div></div><?php endforeach; ?></div>
<h2 class="font-semibold mb-2">Peringkat (skor tertinggi tiap siswa)</h2><div class="overflow-x-auto rounded-2xl border border-slate-200 mb-6"><table class="w-full text-sm"><thead class="bg-slate-50 text-left text-slate-500"><tr><th class="p-3">#</th><th class="p-3">Nama</th><th class="p-3">Kelas</th><th class="p-3">Skor</th><th class="p-3">Percobaan</th></tr></thead><tbody>
<?php foreach ($tabel as $r): ?><tr class="border-t border-slate-100"><td class="p-3"><?= $r['rank'] ?></td><td class="p-3"><?= e($r['nama']) ?></td><td class="p-3"><?= e($r['kelas']) ?></td><td class="p-3"><?= $r['skor'] ?></td><td class="p-3"><?= $r['n'] ?></td></tr><?php endforeach; ?></tbody></table></div>
<?php $soal = q('SELECT * FROM soal WHERE id_paket=? ORDER BY urutan', [$id])->fetchAll(); $stat = [];
    foreach ($selesai as $r) foreach (jdecode($r['jawaban']) as $sid => $jw) { $s = array_values(array_filter($soal, fn($x) => $x['id'] == $sid))[0] ?? null; if (!$s) continue;
        $st = nilai_soal($s['tipe'], jdecode($s['kunci']), $jw, (float)$s['poin'])[1]; if ($st === 'kosong') continue;
        $stat[$sid]['d'] = ($stat[$sid]['d'] ?? 0) + 1; $stat[$sid]['t'] = ($stat[$sid]['t'] ?? 0) + ($st === 'benar' ? 1 : 0); } ?>
<h2 class="font-semibold mb-2">Statistik per soal</h2><div class="overflow-x-auto rounded-2xl border border-slate-200"><table class="w-full text-sm"><thead class="bg-slate-50 text-left text-slate-500"><tr><th class="p-3">Soal</th><th class="p-3">Dijawab</th><th class="p-3">Tepat</th><th class="p-3">Tingkat benar</th></tr></thead><tbody>
<?php foreach ($soal as $i => $s): $d = $stat[$s['id']]['d'] ?? 0; $t = $stat[$s['id']]['t'] ?? 0; ?><tr class="border-t border-slate-100"><td class="p-3">No. <?= $i + 1 ?> (<?= NAMA_TIPE[$s['tipe']] ?>)</td><td class="p-3"><?= $d ?></td><td class="p-3"><?= $t ?></td><td class="p-3"><?= $d ? round($t / $d * 100) . '%' : '-' ?></td></tr><?php endforeach; ?></tbody></table></div>
<?php } halaman_akhir();
