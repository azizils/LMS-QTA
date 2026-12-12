<?php
require __DIR__ . '/app/helpers.php'; require __DIR__ . '/app/layout.php';
$u = wajib_login(['siswa']); $kelas = (string)$u['kelas'];
const KATA_PER_RONDE = 10; const POIN_BENAR = 10;
$b = in_array($_GET['b'] ?? '', ['indonesia', 'inggris'], true) ? $_GET['b'] : ''; $aksi = $_GET['aksi'] ?? '';

function riwayat_game(int $id, string $b): void {
    $r = q('SELECT skor, waktu_main FROM skor_game WHERE id_siswa=? AND bahasa=? ORDER BY waktu_main DESC, id DESC', [$id, $b])->fetchAll();
    echo '<div class="rounded-2xl border border-slate-200 p-5 mb-4"><h3 class="font-semibold mb-2">Riwayat Anda</h3>';
    if (!$r) { echo '<p class="text-sm text-slate-500">Belum ada riwayat permainan.</p></div>'; return; }
    echo '<p class="text-sm mb-2">Skor terbaik: <b>' . max(array_column($r, 'skor')) . '</b> · Dimainkan: ' . count($r) . ' kali</p>';
    foreach (array_slice($r, 0, 5) as $x) echo '<div class="text-sm text-slate-600">' . e(date('d M Y, H.i', strtotime($x['waktu_main']))) . ' · skor ' . $x['skor'] . '</div>';
    echo '</div>';
}
function peringkat_game(int $id, string $b, string $kelas): void {
    $t = q("SELECT u.id,u.nama,MAX(g.skor) skor FROM skor_game g JOIN pengguna u ON u.id=g.id_siswa WHERE g.bahasa=? AND u.peran='siswa' AND u.status='aktif' AND u.kelas=? GROUP BY u.id,u.nama ORDER BY skor DESC, u.nama", [$b, (int)$kelas])->fetchAll();
    $rk = 0; $prev = null; foreach ($t as $i => &$x) { if ($x['skor'] !== $prev) { $rk = $i + 1; $prev = $x['skor']; } $x['rank'] = $rk; } unset($x);
    echo '<div class="rounded-2xl border border-slate-200 p-5"><h3 class="font-semibold mb-2">Peringkat kelas ' . e($kelas) . ' · Bahasa ' . ucfirst($b) . '</h3>';
    if (!$t) echo '<p class="text-sm text-slate-500">Belum ada yang bermain.</p>';
    foreach (array_slice($t, 0, 5) as $x) echo '<div class="text-sm py-1 ' . ($x['id'] == $id ? 'font-semibold text-brand' : '') . '">' . $x['rank'] . '. ' . e($x['nama']) . ' - ' . $x['skor'] . ($x['id'] == $id ? '  ← Anda' : '') . '</div>';
    foreach ($t as $x) if ($x['id'] == $id && $x['rank'] > 5) echo '<div class="text-sm py-1 font-semibold text-brand">… ' . $x['rank'] . '. Anda - ' . $x['skor'] . '</div>';
    echo '</div>';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $b) {
    csrf_cek(); $do = $_POST['do'] ?? '';
    if ($do === 'mulai') {
        $k = q("SELECT * FROM kosakata WHERE bahasa=? AND sinonim<>'' AND antonim<>'' ORDER BY RAND() LIMIT " . KATA_PER_RONDE, [$b])->fetchAll();
        if (count($k) < KATA_PER_RONDE) { flash('galat', 'Bank kosakata belum cukup (' . count($k) . ' dari ' . KATA_PER_RONDE . ' kata). Minta tutor menambah kosakata.'); redirect('game.php'); }
        foreach ($k as &$x) $x['balik'] = random_int(0, 1); unset($x);   // urutan pilihan diacak dan disimpan di server
        $_SESSION['game'] = ['b' => $b, 'soal' => $k, 'i' => 0, 'skor' => 0, 'info' => null]; redirect("game.php?b=$b");
    }
    $g = $_SESSION['game'] ?? null;
    if ($do === 'jawab' && $g && $g['b'] === $b && $g['i'] < KATA_PER_RONDE) {
        $x = $g['soal'][$g['i']]; $pil = $x['balik'] ? [$x['antonim'], $x['sinonim']] : [$x['sinonim'], $x['antonim']]; $j = (int)($_POST['pilih'] ?? -1);
        if ($j === 0 || $j === 1) {
            $benar = $pil[$j] === $x['sinonim']; if ($benar) $g['skor'] += POIN_BENAR;
            $g['info'] = $benar ? 'Benar! +10' : 'Salah. Sinonim ' . $x['kata'] . ': ' . $x['sinonim']; $g['i']++;
            if ($g['i'] >= KATA_PER_RONDE) {
                q('INSERT INTO skor_game (id_siswa,bahasa,skor) VALUES (?,?,?)', [$u['id'], $b, $g['skor']]); flash('sukses', "Ronde selesai! Skor Anda: {$g['skor']} dari " . KATA_PER_RONDE * POIN_BENAR . '.');
                unset($_SESSION['game']); redirect("game.php?b=$b&aksi=hasil");
            }
            $_SESSION['game'] = $g;
        }
    }
    redirect("game.php?b=$b");
}
halaman_awal('Vocabulary Game', $u, 'game.php');
if (!$b): ?>
<h1 class="text-2xl font-bold mb-1">Vocabulary Game</h1><p class="text-sm text-slate-500 mb-6">Satu ronde 10 kata. Pilih sinonim yang tepat. Benar = 10 poin, skor maksimal 100.</p>
<div class="grid sm:grid-cols-2 gap-4 max-w-2xl"><?php foreach (['indonesia' => 'Bahasa Indonesia', 'inggris' => 'Bahasa Inggris'] as $k => $l): ?>
  <div class="rounded-2xl border border-slate-200 bg-purple-50 p-5"><div class="font-semibold mb-3"><?= $l ?></div>
  <form method="post" action="game.php?b=<?= $k ?>" class="inline"><?= csrf_field() ?><input type="hidden" name="do" value="mulai"><button class="rounded-xl bg-brand text-white px-4 py-2 text-sm">Main</button></form>
  <a href="?b=<?= $k ?>&aksi=riwayat" class="ml-2 text-sm text-brand">Peringkat dan riwayat</a></div><?php endforeach; ?></div>
<?php elseif ($aksi === 'hasil' || $aksi === 'riwayat'): ?>
<a href="game.php" class="text-sm text-brand">← Menu game</a><h1 class="text-2xl font-bold mt-2 mb-4">Bahasa <?= ucfirst($b) ?></h1>
<?php riwayat_game($u['id'], $b); peringkat_game($u['id'], $b, $kelas); ?>
<form method="post" action="game.php?b=<?= $b ?>" class="mt-4"><?= csrf_field() ?><input type="hidden" name="do" value="mulai"><button class="rounded-xl bg-brand text-white px-5 py-2.5">Main<?= $aksi === 'hasil' ? ' lagi' : '' ?></button></form>
<?php else: $g = $_SESSION['game'] ?? null;
    if (!$g || $g['b'] !== $b): ?><p class="text-sm text-slate-500">Tidak ada ronde yang berjalan. <a class="text-brand" href="game.php">Kembali ke menu game</a>.</p>
    <?php else: $x = $g['soal'][$g['i']]; $pil = $x['balik'] ? [$x['antonim'], $x['sinonim']] : [$x['sinonim'], $x['antonim']]; ?>
<h1 class="text-2xl font-bold mb-1">Vocabulary Game · <?= ucfirst($b) ?></h1><p class="text-sm text-slate-500 mb-4">Pilih kata yang merupakan SINONIM. Benar = +10 poin.</p>
<?php if ($g['info']): ?><div class="mb-4 rounded-xl border px-4 py-3 text-sm <?= str_starts_with($g['info'], 'Benar') ? 'bg-green-50 border-green-200 text-green-800' : 'bg-red-50 border-red-200 text-red-800' ?>"><?= e($g['info']) ?></div><?php endif; ?>
<form method="post" class="max-w-md rounded-2xl border border-slate-200 p-6 space-y-3"><?= csrf_field() ?><input type="hidden" name="do" value="jawab">
  <div class="text-sm text-slate-500"><?= $g['i'] + 1 ?>/<?= KATA_PER_RONDE ?> · Skor sementara <?= $g['skor'] ?></div><div class="text-3xl font-bold uppercase"><?= e($x['kata']) ?></div>
  <?php foreach ($pil as $i => $t): ?><button name="pilih" value="<?= $i ?>" class="w-full rounded-xl border border-slate-300 px-4 py-3 text-left hover:bg-slate-50"><?= $i + 1 ?>. <?= e($t) ?></button><?php endforeach; ?></form>
<?php endif; endif; halaman_akhir();
