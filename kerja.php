<?php
require __DIR__ . '/app/pengerjaan.php'; require __DIR__ . '/app/layout.php';
$u = wajib_login(['siswa']); selesaikan_kedaluwarsa($u['id']);
$id = (int)($_GET['id'] ?? 0);
$g = q('SELECT * FROM pengerjaan WHERE id=? AND id_siswa=?', [$id, $u['id']])->fetch();
if (!$g) { http_response_code(404); exit('Pengerjaan tidak ditemukan.'); }
if ($g['status'] !== 'berjalan') redirect("hasil_siswa.php?id=$id");
$p = q('SELECT * FROM paket_soal WHERE id=?', [$g['id_paket']])->fetch(); $tryout = $p['jenis'] === 'tryout';
$file = $p['jenis'] . '.php';

if ($g['waktu_jeda']) {   // kembali setelah dijeda: geser waktu mulai sebesar lamanya jeda
    $baru = date('Y-m-d H:i:s', strtotime($g['waktu_mulai']) + (time() - strtotime($g['waktu_jeda'])));
    q('UPDATE pengerjaan SET waktu_mulai=?, waktu_jeda=NULL WHERE id=?', [$baru, $id]); $g['waktu_mulai'] = $baru; $g['waktu_jeda'] = null;
}
$soal = soal_pengerjaan($g, $p); $total = count($soal); $b = batas_pengerjaan($g, $p);
$jawab = jdecode($g['jawaban']); $ragu = jdecode($g['tanda_ragu']); $periksa = jdecode($g['diperiksa']);
$no = max(1, min($total, (int)($_GET['no'] ?? 1)));
$umpan = !$tryout && $p['umpan_balik_langsung'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek(); $aksi = $_POST['aksi'] ?? ''; $s = $soal[(int)($_POST['no'] ?? 1) - 1] ?? null;
    if ($b !== null && time() >= $b) { selesaikan_kedaluwarsa($u['id']); flash('info', 'Waktu habis. Pengerjaan otomatis diselesaikan dan dinilai.'); redirect("hasil_siswa.php?id=$id"); }
    if ($s && $aksi !== 'selesai_paksa') {
        $kunciTerkunci = $umpan && $p['kunci_setelah_diperiksa'] && in_array($s['id'], $periksa);
        if (!$kunciTerkunci) {
            $n = count(jdecode($s['opsi'])); $huruf = fn($x) => is_string($x) && strlen($x) === 1 && ord($x) >= 65 && ord($x) < 65 + $n;
            $j = $_POST['j'] ?? null;
            if ($s['tipe'] === 'pilihan_ganda') $j = $huruf($j) ? $j : null;
            elseif ($s['tipe'] === 'pilihan_jamak') { $j = array_values(array_filter((array)$j, $huruf)); sort($j); $j = $j ?: null; }
            else { $j = array_map(fn($x) => in_array($x, ['Benar', 'Salah'], true) ? $x : '', array_slice(array_values((array)$j), 0, $n)); $j = array_filter($j) ? $j : null; }
            if ($j === null) unset($jawab[$s['id']]); else $jawab[$s['id']] = $j;
            $periksa = array_values(array_diff($periksa, [$s['id']]));   // jawaban berubah: perlu diperiksa lagi
        }
        $ragu = array_values(array_diff($ragu, [$s['id']])); if (isset($_POST['ragu'])) $ragu[] = $s['id'];
        if ($aksi === 'periksa' && $umpan && isset($jawab[$s['id']]) && !in_array($s['id'], $periksa)) $periksa[] = $s['id'];
        q("UPDATE pengerjaan SET jawaban=?, tanda_ragu=?, diperiksa=? WHERE id=? AND status='berjalan'", [json_encode((object)$jawab, JSON_UNESCAPED_UNICODE), json_encode(array_values($ragu)), json_encode(array_values($periksa)), $id]);
        $g['jawaban'] = json_encode((object)$jawab);
    }
    if ($aksi === 'selesai' || $aksi === 'selesai_paksa') {
        $oto = $aksi === 'selesai_paksa'; selesaikan($g, $p, $oto); flash('sukses', $oto ? 'Waktu habis, pengerjaan diselesaikan otomatis.' : 'Pengerjaan selesai.'); redirect("hasil_siswa.php?id=$id");
    }
    if ($aksi === 'keluar') {
        if ($b !== null && !$tryout && $p['perilaku_timer'] === 'berhenti') { q('UPDATE pengerjaan SET waktu_jeda=NOW() WHERE id=?', [$id]); flash('info', 'Waktu dijeda dan dilanjutkan saat Anda kembali.'); }
        else flash('info', $b !== null ? 'Anda keluar. Waktu tetap berjalan.' : 'Pengerjaan tersimpan, bisa dilanjutkan.');
        redirect("$file?id={$g['id_paket']}");
    }
    redirect("kerja.php?id=$id&no=" . max(1, min($total, (int)($_POST['ke'] ?? $_POST['no'] ?? 1))));
}
$s = $soal[$no - 1]; $opsi = jdecode($s['opsi']); $kunci = jdecode($s['kunci']); $j = $jawab[$s['id']] ?? null;
$sudahPeriksa = in_array($s['id'], $periksa); $terkunci = $umpan && $p['kunci_setelah_diperiksa'] && $sudahPeriksa; $dis = $terkunci ? 'disabled' : '';
$sisa = $b !== null ? max(0, $b - time()) : null; $belum = count(array_filter($soal, fn($x) => !isset($jawab[$x['id']])));
$subtesNama = $tryout ? q('SELECT nama FROM subtes WHERE id=?', [$g['id_subtes']])->fetchColumn() : '';
halaman_awal($p['judul'], $u, $file); ?>
<form method="post" id="f"><?= csrf_field() ?><input type="hidden" name="no" value="<?= $no ?>">
<div class="flex items-center justify-between mb-4"><div><div class="text-xs text-slate-500"><?= $tryout ? 'Tryout' : 'Latihan' ?> · percobaan ke-<?= $g['percobaan_ke'] ?></div><h1 class="text-xl font-bold"><?= e($p['judul']) ?><?= $subtesNama ? ' · ' . e($subtesNama) : '' ?></h1></div>
  <div class="text-right"><?php if ($sisa !== null): ?><div id="timer" class="text-2xl font-bold tabular-nums"></div><div class="text-xs text-slate-500">sisa waktu</div><?php else: ?><div class="text-sm text-slate-500">Tanpa batas waktu</div><?php endif; ?></div></div>
<div class="flex flex-wrap gap-1.5 mb-5"><?php foreach ($soal as $i => $x):
    $st = in_array($x['id'], $ragu) ? 'bg-amber-200' : (in_array($x['id'], $periksa) ? 'bg-sky-200' : (isset($jawab[$x['id']]) ? 'bg-green-200' : 'bg-slate-100')); ?>
  <button name="ke" value="<?= $i + 1 ?>" class="w-9 h-9 rounded-lg text-sm <?= $st ?> <?= $i + 1 === $no ? 'ring-2 ring-brand' : '' ?>"><?= $i + 1 ?></button><?php endforeach; ?></div>
<p class="text-xs text-slate-500 mb-4">Hijau = terjawab · Kuning = ragu-ragu<?= $umpan ? ' · Biru = sudah diperiksa' : '' ?> · Abu = belum</p>
<div class="rounded-2xl border border-slate-200 p-6 space-y-4"><div class="text-xs text-slate-500">Soal <?= $no ?> dari <?= $total ?> · <?= NAMA_TIPE[$s['tipe']] ?></div>
  <div class="whitespace-pre-line"><?= e($s['isi']) ?></div>
  <?php if ($s['tipe'] === 'pilihan_jamak'): ?><p class="text-xs text-slate-500">Pilih semua jawaban yang benar.</p><?php endif; ?>
  <div class="space-y-2"><?php foreach ($opsi as $i => $t): $h = chr(65 + $i); ?>
    <?php if ($s['tipe'] === 'tabel_bs'): ?><div class="flex items-center gap-3 rounded-xl border border-slate-200 px-4 py-3"><select name="j[<?= $i ?>]" <?= $dis ?> class="rounded-lg border border-slate-300 px-2 py-1.5 text-sm"><option value="">–</option><option <?= ($j[$i] ?? '') === 'Benar' ? 'selected' : '' ?>>Benar</option><option <?= ($j[$i] ?? '') === 'Salah' ? 'selected' : '' ?>>Salah</option></select><span><?= e($t) ?></span></div>
    <?php else: $cek = $s['tipe'] === 'pilihan_ganda' ? $j === $h : in_array($h, (array)$j, true); ?><label class="flex items-center gap-3 rounded-xl border border-slate-200 px-4 py-3 cursor-pointer">
      <input type="<?= $s['tipe'] === 'pilihan_ganda' ? 'radio' : 'checkbox' ?>" name="j<?= $s['tipe'] === 'pilihan_ganda' ? '' : '[]' ?>" value="<?= $h ?>" <?= $cek ? 'checked' : '' ?> <?= $dis ?>><b><?= $h ?>.</b> <?= e($t) ?></label><?php endif; endforeach; ?></div>
  <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="ragu" <?= in_array($s['id'], $ragu) ? 'checked' : '' ?>> Tandai ragu-ragu</label>
  <?php if ($sudahPeriksa): [, $stt] = nilai_soal($s['tipe'], $kunci, $j, (float)$s['poin']); ?>
    <div class="rounded-xl bg-sky-50 border border-sky-200 p-3 text-sm"><?= ['benar' => 'Benar!', 'sebagian' => 'Sebagian benar.', 'salah' => 'Belum tepat.' . ($terkunci ? '' : ' Anda masih bisa mengubah jawaban.'), 'kosong' => ''][$stt] ?>
    <?= $s['pembahasan'] ? '<div class="mt-1 whitespace-pre-line">Pembahasan: ' . e($s['pembahasan']) . '</div>' : '' ?><?= $terkunci ? '<div class="text-xs text-slate-500 mt-1">Jawaban terkunci setelah diperiksa.</div>' : '' ?></div><?php endif; ?></div>
<div class="flex flex-wrap gap-2 mt-5">
  <?php if ($no > 1): ?><button name="ke" value="<?= $no - 1 ?>" class="rounded-xl border border-slate-300 px-4 py-2 text-sm">← Sebelumnya</button><?php endif; ?>
  <?php if ($no < $total): ?><button name="ke" value="<?= $no + 1 ?>" class="rounded-xl border border-slate-300 px-4 py-2 text-sm">Berikutnya →</button><?php endif; ?>
  <button name="aksi" value="simpan" class="rounded-xl border border-slate-300 px-4 py-2 text-sm">Simpan</button>
  <?php if ($umpan && !$terkunci): ?><button name="aksi" value="periksa" class="rounded-xl bg-sky-600 text-white px-4 py-2 text-sm">Periksa jawaban</button><?php endif; ?>
  <span class="flex-1"></span>
  <button name="aksi" value="keluar" class="rounded-xl border border-slate-300 px-4 py-2 text-sm"><?= $tryout ? 'Keluar (waktu tetap berjalan)' : 'Keluar' ?></button>
  <button name="aksi" value="selesai" onclick="return confirm('Selesaikan? <?= $belum ?> soal belum dijawab.<?= $tryout ? ' Subtes tidak bisa dikerjakan ulang.' : '' ?>')" class="rounded-xl bg-brand text-white px-4 py-2 text-sm font-medium">Selesai</button></div>
<?php if ($sisa !== null): ?><script>
let sisa = <?= (int)$sisa ?>; const t = document.getElementById('timer');
const tampil = () => { const m = Math.floor(sisa / 60), d = sisa % 60; t.textContent = String(m).padStart(2, '0') + ':' + String(d).padStart(2, '0'); if (sisa < 60) t.classList.add('text-red-600'); };
tampil(); setInterval(() => { if (--sisa <= 0) { sisa = 0; tampil(); const i = document.createElement('input'); i.type = 'hidden'; i.name = 'aksi'; i.value = 'simpan'; f.appendChild(i); f.submit(); } else tampil(); }, 1000);
</script><?php endif; ?></form>
<?php halaman_akhir();
