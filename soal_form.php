<?php
require __DIR__ . '/app/paket.php'; require __DIR__ . '/app/layout.php';
$u = wajib_login(['admin', 'tutor']);
$idp = (int)($_GET['paket'] ?? 0); $p = ambil_paket($idp, $u); $draf = $p['status'] === 'draf';
$ids = (int)($_GET['subtes'] ?? 0); $subtes = null;
if ($p['jenis'] === 'tryout') { $subtes = q('SELECT * FROM subtes WHERE id=? AND id_paket=?', [$ids, $idp])->fetch(); if (!$subtes) { http_response_code(404); exit('Subtes tidak ditemukan.'); } }
$qs = "paket=$idp" . ($subtes ? "&subtes=$ids" : ''); $balik = "soal_daftar.php?$qs";
$id = (int)($_GET['id'] ?? 0); $s = $id ? q('SELECT * FROM soal WHERE id=? AND id_paket=?', [$id, $idp])->fetch() : null;
if ($id && !$s) { http_response_code(404); exit('Soal tidak ditemukan.'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $draf) {
    csrf_cek();
    $tipe = $s['tipe'] ?? ($_POST['tipe'] ?? ''); $err = null; $opsi = []; $kunci = [];
    $isi = trim($_POST['isi'] ?? ''); $poin = (float)str_replace(',', '.', $_POST['poin'] ?? '1');
    $teks = (array)($_POST['opsi'] ?? []);   // kunci array = nomor baris unik; urutan = urutan tampil
    if (!isset(NAMA_TIPE[$tipe])) $err = 'Jenis soal tidak valid.';
    elseif ($isi === '') $err = 'Isi soal wajib diisi.';
    elseif ($poin <= 0 || $poin > 100) $err = 'Poin harus lebih dari 0 dan maksimal 100.';
    else {
        foreach ($teks as $n => $t) {
            $t = trim($t); if ($t === '') continue;
            $opsi[] = $t;
            if ($tipe === 'tabel_bs') $kunci[] = ($_POST['bs'][$n] ?? '') === 'Benar' ? 'Benar' : 'Salah';
            elseif ($tipe === 'pilihan_ganda' ? ($_POST['benar_pg'] ?? '') == $n : isset($_POST['benar'][$n])) $kunci[] = chr(64 + count($opsi));
        }
        if (count($opsi) < ($tipe === 'tabel_bs' ? 1 : 2)) $err = $tipe === 'tabel_bs' ? 'Isi minimal satu pernyataan.' : 'Isi minimal dua pilihan jawaban.';
        elseif (count($opsi) > 26) $err = 'Maksimal 26 pilihan.';
        elseif ($tipe === 'pilihan_ganda' && count($kunci) !== 1) $err = 'Pilih tepat satu jawaban benar.';
        elseif ($tipe === 'pilihan_jamak' && !$kunci) $err = 'Centang minimal satu jawaban benar.';
    }
    $video = trim($_POST['video'] ?? '');
    if (!$err && $video !== '' && !preg_match('#^https?://#i', $video)) $err = 'Tautan video harus diawali http:// atau https://.';
    if ($err) { flash('galat', $err); $s = ['tipe' => $tipe, 'isi' => $isi, 'poin' => $poin, 'opsi' => json_encode($opsi), 'kunci' => json_encode($kunci), 'pembahasan' => $_POST['pembahasan'] ?? '', 'tautan_video' => $video]; }
    else {
        $v = [$isi, json_encode($opsi, JSON_UNESCAPED_UNICODE), json_encode($kunci, JSON_UNESCAPED_UNICODE), $poin, trim($_POST['pembahasan'] ?? '') ?: null, $video ?: null];
        if ($id) q('UPDATE soal SET isi=?,opsi=?,kunci=?,poin=?,pembahasan=?,tautan_video=? WHERE id=?', [...$v, $id]);
        else {
            $ur = 1 + (int)q('SELECT COALESCE(MAX(urutan),0) FROM soal WHERE id_paket=? AND id_subtes <=> ?', [$idp, $subtes['id'] ?? null])->fetchColumn();
            q('INSERT INTO soal (id_paket,id_subtes,urutan,tipe,isi,opsi,kunci,poin,pembahasan,tautan_video) VALUES (?,?,?,?,?,?,?,?,?,?)', [$idp, $subtes['id'] ?? null, $ur, $tipe, ...$v]);
        }
        flash('sukses', 'Soal disimpan.'); redirect($balik);
    }
}
$tipe = $s['tipe'] ?? (isset(NAMA_TIPE[$_GET['tipe'] ?? '']) ? $_GET['tipe'] : 'pilihan_ganda');
$opsi = $s ? json_decode($s['opsi'], true) : ['', '', '', '']; $kunci = $s ? json_decode($s['kunci'], true) : [];
if ($tipe === 'tabel_bs' && !$s) $opsi = ['', '', ''];
$inp = 'mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm'; $dis = $draf ? '' : 'disabled';
halaman_awal($s ? 'Ubah soal' : 'Tambah soal', $u, $p['jenis'] . '.php'); ?>
<a href="<?= $balik ?>" class="text-sm text-brand">← Kembali ke daftar soal</a>
<h1 class="text-2xl font-bold mt-2"><?= $s ? ($draf ? 'Ubah soal' : 'Lihat soal') : 'Tambah soal' ?></h1>
<p class="text-sm text-slate-500 mb-6"><?= $subtes ? 'Subtes: ' . e($subtes['nama']) : e($p['judul']) ?></p>
<?php if (!$s): ?><div class="flex gap-2 mb-4 text-sm"><?php foreach (NAMA_TIPE as $k => $l): ?><a href="?<?= $qs ?>&tipe=<?= $k ?>" class="rounded-full px-4 py-1.5 <?= $k === $tipe ? 'bg-brand text-white' : 'bg-slate-100' ?>"><?= $l ?></a><?php endforeach; ?></div><?php endif; ?>
<form method="post" class="max-w-2xl rounded-2xl border border-slate-200 p-6 space-y-4"><?= csrf_field() ?><input type="hidden" name="tipe" value="<?= $tipe ?>">
  <label class="block text-sm font-medium">Poin<input name="poin" value="<?= e(isset($s['poin']) ? rtrim(rtrim((string)$s['poin'], '0'), '.') : '1') ?>" <?= $dis ?> class="<?= $inp ?> w-28"></label>
  <label class="block text-sm font-medium">Isi soal<textarea name="isi" rows="4" required <?= $dis ?> class="<?= $inp ?>"><?= e($s['isi'] ?? '') ?></textarea><span class="text-xs text-slate-500 font-normal">Rumus: $x^2$ (sebaris) atau $$ di baris sendiri. Tampilan Markdown/rumus dirender di sisi siswa (tahap berikutnya).</span></label>
  <fieldset><legend class="text-sm font-medium"><?= $tipe === 'tabel_bs' ? 'Pernyataan dan kunci (Benar/Salah)' : 'Pilihan jawaban dan kunci' ?></legend>
  <?php if ($tipe === 'pilihan_jamak') echo '<p class="text-xs text-slate-500">Centang semua jawaban yang benar.</p>'; ?>
  <div id="baris" class="space-y-2 mt-2">
  <?php foreach ($opsi as $n => $t): ?><div class="flex items-center gap-2 baris">
    <?php if ($tipe === 'pilihan_ganda'): ?><input type="radio" name="benar_pg" value="<?= $n ?>" <?= in_array(chr(65 + $n), $kunci, true) ? 'checked' : '' ?> <?= $dis ?> title="Jawaban benar">
    <?php elseif ($tipe === 'pilihan_jamak'): ?><input type="checkbox" name="benar[<?= $n ?>]" <?= in_array(chr(65 + $n), $kunci, true) ? 'checked' : '' ?> <?= $dis ?> title="Jawaban benar">
    <?php else: ?><select name="bs[<?= $n ?>]" <?= $dis ?> class="rounded-xl border border-slate-300 px-2 py-2 text-sm"><option>Benar</option><option <?= ($kunci[$n] ?? '') === 'Salah' ? 'selected' : '' ?>>Salah</option></select><?php endif; ?>
    <input name="opsi[<?= $n ?>]" value="<?= e($t) ?>" <?= $dis ?> placeholder="<?= $tipe === 'tabel_bs' ? 'Pernyataan' : 'Pilihan' ?>" class="flex-1 rounded-xl border border-slate-300 px-3 py-2 text-sm">
    <?php if ($draf): ?><button type="button" onclick="this.closest('.baris').remove()" class="text-red-600 text-sm" title="Hapus">✕</button><?php endif; ?></div><?php endforeach; ?></div>
  <?php if ($draf): ?><button type="button" id="tambah" class="mt-2 text-sm text-brand">+ Tambah <?= $tipe === 'tabel_bs' ? 'pernyataan' : 'pilihan' ?></button><?php endif; ?></fieldset>
  <label class="block text-sm font-medium">Pembahasan (opsional)<textarea name="pembahasan" rows="3" <?= $dis ?> class="<?= $inp ?>"><?= e($s['pembahasan'] ?? '') ?></textarea></label>
  <label class="block text-sm font-medium">Tautan video pembahasan (opsional)<input name="video" value="<?= e($s['tautan_video'] ?? '') ?>" placeholder="https://" <?= $dis ?> class="<?= $inp ?>"></label>
  <?php if ($draf): ?><button class="rounded-xl bg-brand text-white px-5 py-2.5 font-medium">Simpan soal</button><?php else: ?><p class="text-sm text-slate-500">Soal terkunci karena paket sudah dipublikasikan.</p><?php endif; ?></form>
<script>
const tipe = <?= json_encode($tipe) ?>; let n = 1000;
document.getElementById('tambah')?.addEventListener('click', () => {
  n++; const d = document.createElement('div'); d.className = 'flex items-center gap-2 baris';
  const pre = tipe === 'pilihan_ganda' ? `<input type="radio" name="benar_pg" value="${n}">` : tipe === 'pilihan_jamak' ? `<input type="checkbox" name="benar[${n}]">`
    : `<select name="bs[${n}]" class="rounded-xl border border-slate-300 px-2 py-2 text-sm"><option>Benar</option><option>Salah</option></select>`;
  d.innerHTML = pre + `<input name="opsi[${n}]" placeholder="${tipe === 'tabel_bs' ? 'Pernyataan' : 'Pilihan'}" class="flex-1 rounded-xl border border-slate-300 px-3 py-2 text-sm"><button type="button" onclick="this.closest('.baris').remove()" class="text-red-600 text-sm">✕</button>`;
  document.getElementById('baris').appendChild(d);
});
</script>
<?php halaman_akhir();
