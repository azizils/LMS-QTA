<?php
require __DIR__ . '/app/absensi.php'; require __DIR__ . '/app/layout.php';
$u = wajib_login(['admin', 'tutor', 'siswa']);

if ($u['peran'] === 'siswa') {   // ---------- SISWA ----------
    $kelas = (string)$u['kelas'];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_cek(); $kode = strtoupper(trim($_POST['kode'] ?? ''));
        if (time() < ($_SESSION['kunci_absen'] ?? 0)) flash('galat', 'Terlalu banyak percobaan. Coba lagi dalam 1 menit.');
        else {
            $s = $kode === '' ? false : q("SELECT * FROM sesi_absensi WHERE kode=? AND status='aktif' AND kedaluwarsa>NOW()", [$kode])->fetch();
            if (!$s) { $_SESSION['gagal_absen'] = ($_SESSION['gagal_absen'] ?? 0) + 1; if ($_SESSION['gagal_absen'] >= 5) { $_SESSION['kunci_absen'] = time() + 60; $_SESSION['gagal_absen'] = 0; }
                       flash('galat', 'Kode salah atau sudah kedaluwarsa. Minta kode terbaru dari tutor.'); }
            elseif ($s['kelas_target'] !== $kelas) flash('galat', "Kode ini untuk kelas {$s['kelas_target']}, bukan kelas Anda.");
            else { [$ok, $msg] = catat_kehadiran($s['id'], $u['id'], 'Kode/QR'); flash($ok ? 'sukses' : 'info', $msg . ($ok ? ' ' . $s['mata_pelajaran'] . ($s['topik'] ? ' - ' . $s['topik'] : '') : '')); }
        }
        redirect('absensi.php');
    }
    $mapel = trim($_GET['mapel'] ?? ''); $h = hitung_kehadiran($kelas, $mapel);
    $saya = array_values(array_filter($h['baris'], fn($b) => $b['id'] == $u['id']))[0] ?? ['hadir' => 0, 'persen' => '-'];
    $sql = 'SELECT s.mata_pelajaran, s.topik, k.waktu_hadir FROM kehadiran k JOIN sesi_absensi s ON s.id=k.id_sesi WHERE k.id_siswa=?'; $par = [$u['id']];
    if ($mapel !== '') { $sql .= ' AND LOWER(s.mata_pelajaran)=LOWER(?)'; $par[] = $mapel; }
    $riwayat = q($sql . ' ORDER BY k.waktu_hadir DESC LIMIT 100', $par)->fetchAll();
    halaman_awal('Absensi', $u, 'absensi.php'); ?>
<h1 class="text-2xl font-bold mb-1">Absensi</h1><p class="text-sm text-slate-500 mb-6">Kehadiran 30 hari terakhir: <b>Hadir <?= $saya['hadir'] ?> dari <?= $h['sesi'] ?> sesi (<?= $saya['persen'] ?>)</b><?= $mapel ? ' · ' . e($mapel) : '' ?></p>
<form method="post" class="max-w-md rounded-2xl border border-slate-200 p-5 space-y-3 mb-8"><?= csrf_field() ?><h2 class="font-semibold">Absen dengan kode</h2>
  <input name="kode" value="<?= e(strtoupper($_GET['kode'] ?? '')) ?>" maxlength="6" autocomplete="off" placeholder="Kode 6 karakter dari tutor" class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-lg tracking-widest uppercase">
  <button class="rounded-xl bg-brand text-white px-5 py-2.5 font-medium">Absen sekarang</button></form>
<h2 class="font-semibold mb-2">Riwayat kehadiran</h2>
<form class="flex gap-2 mb-3"><input name="mapel" value="<?= e($mapel) ?>" placeholder="Filter mata pelajaran" class="rounded-xl border border-slate-300 px-3 py-2 text-sm"><button class="rounded-xl bg-slate-900 text-white px-4 text-sm">Terapkan</button></form>
<div class="space-y-2"><?php foreach ($riwayat as $r): ?><div class="rounded-xl border border-slate-200 px-4 py-3 text-sm flex justify-between"><span><b><?= e($r['mata_pelajaran']) ?></b><?= $r['topik'] ? ' · ' . e($r['topik']) : '' ?></span><span class="text-slate-500"><?= e(date('d M Y, H.i', strtotime($r['waktu_hadir']))) ?></span></div><?php endforeach; if (!$riwayat) echo '<p class="text-sm text-slate-500">Belum ada riwayat.</p>'; ?></div>
<?php halaman_akhir(); exit; }

// ---------- ADMIN / TUTOR ----------
$baru = ($_GET['aksi'] ?? '') === 'baru'; $tab = ($_GET['tab'] ?? '') === 'rekap' ? 'rekap' : 'sesi';
if ($baru && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek(); $mapel = trim($_POST['mapel'] ?? ''); $kelas = (int)($_POST['kelas'] ?? 0); $dur = (int)($_POST['durasi'] ?? 0);
    if ($mapel === '' || $kelas < 4 || $kelas > 12) flash('galat', 'Mata pelajaran dan kelas (4-12) wajib diisi.');
    else {
        q('INSERT INTO sesi_absensi (id_pembuat,mata_pelajaran,topik,durasi_pertemuan,kelas_target,kode,kedaluwarsa) VALUES (?,?,?,?,?,?,?)',
          [$u['id'], $mapel, trim($_POST['topik'] ?? '') ?: null, $dur > 0 ? $dur : null, (string)$kelas, kode_baru(), kedaluwarsa_baru()]);
        redirect('sesi_detail.php?id=' . db()->lastInsertId());
    }
    redirect('absensi.php?aksi=baru');
}
$inp = 'mt-1 w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm';
halaman_awal('Absensi', $u, 'absensi.php');
if ($baru): ?>
<a href="absensi.php" class="text-sm text-brand">← Kembali</a><h1 class="text-2xl font-bold mt-2 mb-4">Mulai sesi absensi</h1>
<form method="post" class="max-w-lg rounded-2xl border border-slate-200 p-6 space-y-4"><?= csrf_field() ?>
  <label class="block text-sm font-medium">Mata pelajaran<input name="mapel" required class="<?= $inp ?>"></label>
  <label class="block text-sm font-medium">Topik (opsional)<input name="topik" class="<?= $inp ?>"></label>
  <label class="block text-sm font-medium">Durasi pertemuan, menit (opsional, hanya keterangan)<input type="number" min="1" name="durasi" class="<?= $inp ?>"></label>
  <label class="block text-sm font-medium">Kelas target<select name="kelas" required class="<?= $inp ?>"><option value="">Pilih kelas</option><?php for ($k = 4; $k <= 12; $k++) echo "<option value=\"$k\">Kelas $k</option>"; ?></select></label>
  <button class="rounded-xl bg-brand text-white px-5 py-2.5 font-medium">Mulai sesi</button></form>
<?php halaman_akhir(); exit; endif; ?>
<div class="flex items-start justify-between mb-5"><div><h1 class="text-2xl font-bold">Absensi</h1><p class="text-sm text-slate-500">Sesi dengan kode yang berlaku 5 menit dan bisa dibuat ulang.</p></div>
  <a href="?aksi=baru" class="rounded-xl bg-brand text-white px-4 py-2.5 text-sm font-medium">Mulai sesi baru</a></div>
<div class="flex gap-2 mb-4"><?php foreach (['sesi' => 'Daftar sesi', 'rekap' => 'Rekap kehadiran'] as $k => $l): ?><a href="?tab=<?= $k ?>" class="rounded-full px-4 py-1.5 text-sm <?= $k === $tab ? 'bg-brand text-white' : 'bg-slate-100' ?>"><?= $l ?></a><?php endforeach; ?></div>
<?php if ($tab === 'rekap'): $kelas = (int)($_GET['kelas'] ?? 0); $mapel = trim($_GET['mapel'] ?? ''); ?>
<form class="flex flex-wrap gap-2 mb-3"><input type="hidden" name="tab" value="rekap"><select name="kelas" class="rounded-xl border border-slate-300 px-3 py-2 text-sm"><option value="">Pilih kelas</option><?php for ($k = 4; $k <= 12; $k++) echo "<option value=\"$k\"" . ($k === $kelas ? ' selected' : '') . ">Kelas $k</option>"; ?></select>
  <input name="mapel" value="<?= e($mapel) ?>" placeholder="Filter mata pelajaran" class="rounded-xl border border-slate-300 px-3 py-2 text-sm"><button class="rounded-xl bg-slate-900 text-white px-4 text-sm">Tampilkan</button></form>
<?php if ($kelas >= 4 && $kelas <= 12): $h = hitung_kehadiran((string)$kelas, $mapel); ?>
<p class="text-xs text-slate-500 mb-2">30 hari terakhir. Persen = hadir dibagi jumlah sesi kelas ini (<?= $h['sesi'] ?> sesi).</p>
<div class="overflow-x-auto rounded-2xl border border-slate-200"><table class="w-full text-sm"><thead class="bg-slate-50 text-left text-slate-500"><tr><th class="p-3">Nama</th><th class="p-3">Hadir</th><th class="p-3">Sesi</th><th class="p-3">Persen</th></tr></thead><tbody>
<?php foreach ($h['baris'] as $b): ?><tr class="border-t border-slate-100"><td class="p-3"><?= e($b['nama']) ?></td><td class="p-3"><?= $b['hadir'] ?></td><td class="p-3"><?= $h['sesi'] ?></td><td class="p-3"><?= $b['persen'] ?></td></tr><?php endforeach; if (!$h['baris']) echo '<tr><td class="p-6 text-center text-slate-500" colspan="4">Tidak ada siswa aktif.</td></tr>'; ?></tbody></table></div>
<?php endif; else:
    $status = in_array($_GET['status'] ?? '', ['aktif', 'ditutup'], true) ? $_GET['status'] : ''; $kls = ctype_digit($_GET['kelas'] ?? '') ? $_GET['kelas'] : ''; $cari = trim($_GET['cari'] ?? '');
    $sql = 'SELECT s.*, (SELECT COUNT(*) FROM kehadiran WHERE id_sesi=s.id) hadir FROM sesi_absensi s WHERE 1=1'; $par = [];
    if ($u['peran'] === 'tutor') { $sql .= ' AND s.id_pembuat=?'; $par[] = $u['id']; }
    if ($status) { $sql .= ' AND s.status=?'; $par[] = $status; } if ($kls) { $sql .= ' AND s.kelas_target=?'; $par[] = $kls; }
    if ($cari !== '') { $sql .= ' AND (s.mata_pelajaran LIKE ? OR s.topik LIKE ?)'; array_push($par, "%$cari%", "%$cari%"); }
    $sesi = q($sql . ' ORDER BY s.dibuat DESC LIMIT 200', $par)->fetchAll(); ?>
<form class="flex flex-wrap gap-2 mb-3"><input name="cari" value="<?= e($cari) ?>" placeholder="Cari mata pelajaran/topik" class="flex-1 min-w-48 rounded-xl border border-slate-300 px-3 py-2 text-sm">
  <select name="status" class="rounded-xl border border-slate-300 px-3 py-2 text-sm"><option value="">Semua status</option><?php foreach (['aktif', 'ditutup'] as $s) echo "<option" . ($s === $status ? ' selected' : '') . ">$s</option>"; ?></select>
  <select name="kelas" class="rounded-xl border border-slate-300 px-3 py-2 text-sm"><option value="">Semua kelas</option><?php for ($k = 4; $k <= 12; $k++) echo "<option value=\"$k\"" . ((string)$k === $kls ? ' selected' : '') . ">Kelas $k</option>"; ?></select><button class="rounded-xl bg-slate-900 text-white px-4 text-sm">Terapkan</button></form>
<div class="space-y-2"><?php foreach ($sesi as $s): ?><a href="sesi_detail.php?id=<?= $s['id'] ?>" class="flex justify-between items-center rounded-2xl border border-slate-200 px-5 py-3 hover:bg-slate-50">
  <div><div class="font-medium"><?= e($s['mata_pelajaran']) ?> · Kelas <?= e($s['kelas_target']) ?></div><div class="text-sm text-slate-500"><?= e(date('d M Y, H.i', strtotime($s['dibuat']))) ?><?= $s['topik'] ? ' · ' . e($s['topik']) : '' ?></div></div>
  <div class="text-sm flex gap-3 items-center"><span><?= $s['hadir'] ?> hadir</span><span class="rounded-full px-2.5 py-0.5 text-xs <?= $s['status'] === 'aktif' ? 'bg-green-100 text-green-800' : 'bg-slate-200 text-slate-700' ?>"><?= ucfirst($s['status']) ?></span></div></a><?php endforeach; if (!$sesi) echo '<p class="text-sm text-slate-500">Belum ada sesi.</p>'; ?></div>
<?php endif; halaman_akhir();
