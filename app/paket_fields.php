<?php // Isian pengaturan (tanpa tag <form>). Variabel: $jenis, $p (array atau []), $kelasPilih (array).
$v = fn($k, $d = '') => e($p[$k] ?? $d); $ck = fn($k, $d = 0) => ($p[$k] ?? $d) ? 'checked' : '';
$inp = 'mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm';
$daftarKelas = $jenis === 'tryout' ? range(6, 12) : range(4, 12); ?>
<div class="space-y-4">
<label class="block text-sm font-medium">Judul <?= $jenis ?><input name="judul" value="<?= $v('judul') ?>" required maxlength="150" class="<?= $inp ?>"></label>
<?php if ($jenis === 'tryout'): ?>
<label class="block text-sm font-medium">Deskripsi (opsional)<textarea name="deskripsi" rows="2" class="<?= $inp ?>"><?= $v('deskripsi') ?></textarea></label>
<label class="block text-sm font-medium">Tanggal pelaksanaan (opsional)<input type="date" name="tanggal" value="<?= $v('tanggal_pelaksanaan') ?>" class="<?= $inp ?>"></label>
<?php endif; ?>
<fieldset><legend class="text-sm font-medium mb-1">Kelas target</legend>
  <div class="flex flex-wrap gap-2 text-sm" id="kelas-box">
  <?php foreach ($daftarKelas as $k): ?><label class="rounded-lg border border-slate-300 px-3 py-1.5"><input type="checkbox" name="kelas[]" value="<?= $k ?>" <?= in_array((string)$k, $kelasPilih, true) ? 'checked' : '' ?>> Kelas <?= $k ?></label><?php endforeach; ?>
  <label class="rounded-lg border border-slate-300 px-3 py-1.5"><input type="checkbox" name="kelas[]" value="alumni" <?= in_array('alumni', $kelasPilih, true) ? 'checked' : '' ?>> Alumni</label></div>
  <div class="flex gap-2 mt-2 text-xs"><?php foreach (['Semua SD (4–6)' => [4, 6], 'Semua SMP (7–9)' => [7, 9], 'Semua SMA (10–12)' => [10, 12]] as $l => [$a, $b]):
    if ($a < ($jenis === 'tryout' ? 6 : 4)) $a = 6; ?>
    <button type="button" class="rounded-lg bg-slate-100 px-3 py-1" onclick="for(let k=<?= $a ?>;k<=<?= $b ?>;k++){const c=document.querySelector('#kelas-box input[value=\''+k+'\']');if(c)c.checked=true}"><?= $l ?></button><?php endforeach; ?></div></fieldset>
<?php if ($jenis === 'tryout'): ?>
<div class="grid sm:grid-cols-2 gap-4">
  <label class="block text-sm font-medium">Buka (WIB)<input type="datetime-local" name="buka" value="<?= e(dt_input($p['waktu_buka'] ?? '')) ?>" class="<?= $inp ?>"></label>
  <label class="block text-sm font-medium">Tutup (WIB)<input type="datetime-local" name="tutup" value="<?= e(dt_input($p['waktu_tutup'] ?? '')) ?>" class="<?= $inp ?>"></label></div>
<p class="text-xs text-slate-500 -mt-2">Kosongkan waktu buka bila dibuka manual saat dipublikasikan.</p>
<div class="grid sm:grid-cols-2 gap-4">
  <label class="block text-sm font-medium">Percobaan maksimal<input type="number" min="1" max="10" name="percobaan" value="<?= $v('percobaan_maks', 1) ?>" class="<?= $inp ?>"></label>
  <label class="block text-sm font-medium">Skor yang dipakai<select name="skor_dipakai" class="<?= $inp ?>"><option value="terakhir">Percobaan terakhir</option><option value="tertinggi" <?= ($p['skor_dipakai'] ?? '') === 'tertinggi' ? 'selected' : '' ?>>Percobaan tertinggi</option></select></label></div>
<fieldset class="text-sm space-y-2"><legend class="font-medium mb-1">Yang dilihat siswa</legend>
  <label class="flex gap-2"><input type="checkbox" name="boleh_pembahasan" <?= $ck('boleh_pembahasan', 1) ?>> Boleh melihat pembahasan setelah selesai</label>
  <label class="block">Kapan kunci dan pembahasan dibuka<select name="buka_pembahasan" class="<?= $inp ?>"><option value="ditutup">Setelah tryout ditutup (kunci tidak menyebar selama tryout berjalan)</option><option value="selesai" <?= ($p['waktu_buka_pembahasan'] ?? '') === 'selesai' ? 'selected' : '' ?>>Segera setelah siswa selesai</option></select></label>
  <label class="flex gap-2"><input type="checkbox" name="tampil_skor" <?= $ck('tampil_skor', 1) ?>> Tampilkan skor ke siswa</label>
  <label class="flex gap-2"><input type="checkbox" name="tampil_leaderboard" <?= $ck('tampil_leaderboard') ?>> Tampilkan leaderboard ke siswa</label>
  <label class="flex gap-2"><input type="checkbox" name="sembunyikan_nama" <?= $ck('sembunyikan_nama') ?>> Sembunyikan nama di leaderboard</label></fieldset>
<?php else: ?>
<div class="grid sm:grid-cols-2 gap-4">
  <label class="block text-sm font-medium">Batas waktu (menit)<input type="number" min="1" name="batas_waktu" value="<?= $v('batas_waktu') ?>" class="<?= $inp ?>"><span class="text-xs text-slate-500 font-normal">Kosongkan bila tanpa batas waktu.</span></label>
  <label class="block text-sm font-medium">Perilaku timer<select name="timer" class="<?= $inp ?>"><option value="terus">Timer terus berjalan walau siswa keluar</option><option value="berhenti" <?= ($p['perilaku_timer'] ?? '') === 'berhenti' ? 'selected' : '' ?>>Timer berhenti saat siswa keluar</option></select></label></div>
<fieldset class="text-sm space-y-2"><legend class="font-medium mb-1">Pengaturan latihan</legend>
  <label class="flex gap-2"><input type="checkbox" name="umpan_balik" <?= $ck('umpan_balik_langsung') ?>> Umpan balik langsung (siswa tahu benar/salah tiap soal)</label>
  <label class="flex gap-2"><input type="checkbox" name="kunci_diperiksa" <?= $ck('kunci_setelah_diperiksa') ?>> Kunci jawaban setelah diperiksa (hanya bila umpan balik langsung aktif)</label>
  <label class="flex gap-2"><input type="checkbox" name="acak" <?= $ck('acak_soal') ?>> Acak urutan soal</label></fieldset>
<?php endif; ?></div>
