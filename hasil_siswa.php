<?php
require __DIR__ . '/app/pengerjaan.php'; require __DIR__ . '/app/layout.php';
$u = wajib_login(['siswa']); selesaikan_kedaluwarsa($u['id']);
$id = (int)($_GET['id'] ?? 0);
$g = q('SELECT * FROM pengerjaan WHERE id=? AND id_siswa=?', [$id, $u['id']])->fetch();
if (!$g) { http_response_code(404); exit('Data tidak ditemukan.'); }
if ($g['status'] === 'berjalan') redirect("kerja.php?id=$id");
$p = q('SELECT * FROM paket_soal WHERE id=?', [$g['id_paket']])->fetch(); $tryout = $p['jenis'] === 'tryout';
$soal = soal_pengerjaan($g, $p); $jawab = jdecode($g['jawaban']); [$poin, $tot, $h, $skor] = hitung_skor($soal, $jawab);
$lihat = jawaban_boleh_dilihat($p, $g); $tampilSkor = !$tryout || $p['tampil_skor'];
$nm = $tryout ? q('SELECT nama FROM subtes WHERE id=?', [$g['id_subtes']])->fetchColumn() : null;
halaman_awal('Hasil', $u, $p['jenis'] . '.php'); ?>
<a href="<?= $p['jenis'] ?>.php?id=<?= $p['id'] ?>" class="text-sm text-brand">← Kembali</a>
<h1 class="text-2xl font-bold mt-2">Hasil: <?= e($p['judul']) ?><?= $nm ? ' · ' . e($nm) : '' ?></h1>
<p class="text-sm text-slate-500 mb-5">Percobaan ke-<?= $g['percobaan_ke'] ?><?= $g['selesai_otomatis'] ? ' · selesai otomatis (waktu habis)' : '' ?></p>
<div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-6 max-w-2xl">
<?php foreach (($tampilSkor ? ['Skor' => (float)$g['skor'], 'Poin' => round($poin, 2) . ' / ' . (float)$tot] : []) + ['Benar' => $h['benar'], 'Salah/sebagian' => $h['salah'] + $h['sebagian'], 'Kosong' => $h['kosong']] as $l => $a): ?>
  <div class="rounded-2xl border border-slate-200 p-4"><div class="text-xs text-slate-500"><?= $l ?></div><div class="text-xl font-bold"><?= e($a) ?></div></div><?php endforeach; ?></div>
<?php if (!$tampilSkor) echo '<p class="text-sm text-slate-500 mb-4">Skor tidak ditampilkan untuk tryout ini.</p>'; ?>
<?php if (!$lihat): ?><p class="text-sm text-slate-500"><?= $p['boleh_pembahasan'] ? 'Kunci dan pembahasan dibuka ' . ($p['waktu_buka_pembahasan'] === 'selesai' ? 'setelah semua subtes percobaan ini selesai.' : 'setelah tryout ditutup.') : 'Pembahasan tidak tersedia untuk tryout ini.' ?></p>
<?php else: ?><h2 class="font-semibold mb-3">Kunci dan pembahasan</h2><div class="space-y-3">
<?php foreach ($soal as $i => $s): [$pt, $st] = nilai_soal($s['tipe'], jdecode($s['kunci']), $jawab[$s['id']] ?? null, (float)$s['poin']);
    $fmt = fn($x) => is_array($x) ? implode(', ', array_map(fn($v) => $v, $x)) : ($x ?? '–'); $op = jdecode($s['opsi']); ?>
  <div class="rounded-2xl border border-slate-200 p-5 text-sm space-y-2"><div class="flex justify-between"><b>Soal <?= $i + 1 ?></b>
    <span class="rounded-full px-2.5 py-0.5 text-xs <?= ['benar' => 'bg-green-100 text-green-800', 'sebagian' => 'bg-amber-100 text-amber-800', 'salah' => 'bg-red-100 text-red-800', 'kosong' => 'bg-slate-200'][$st] ?>"><?= ucfirst($st) ?><?= $tampilSkor ? " · $pt/" . (float)$s['poin'] : '' ?></span></div>
    <div class="whitespace-pre-line"><?= e($s['isi']) ?></div>
    <?php if ($s['tipe'] === 'tabel_bs'): foreach ($op as $k => $t): ?><div class="text-slate-600">• <?= e($t) ?> — jawaban Anda: <?= e($jawab[$s['id']][$k] ?? '–') ?>, kunci: <b><?= e(jdecode($s['kunci'])[$k] ?? '') ?></b></div><?php endforeach;
    else: foreach ($op as $k => $t): ?><div class="text-slate-600"><?= chr(65 + $k) ?>. <?= e($t) ?></div><?php endforeach; ?>
      <div>Jawaban Anda: <b><?= e($fmt($jawab[$s['id']] ?? null)) ?></b> · Kunci: <b><?= e($fmt(jdecode($s['kunci']))) ?></b></div><?php endif; ?>
    <?php if ($s['pembahasan']): ?><div class="rounded-xl bg-slate-50 p-3 whitespace-pre-line">Pembahasan: <?= e($s['pembahasan']) ?></div><?php endif; ?>
    <?php if ($s['tautan_video'] && preg_match('#^https?://#i', $s['tautan_video'])): ?><a class="text-brand" target="_blank" rel="noopener" href="<?= e($s['tautan_video']) ?>">Tonton video pembahasan ›</a><?php endif; ?></div>
<?php endforeach; ?></div><?php endif; halaman_akhir();
