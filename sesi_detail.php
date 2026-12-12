<?php
require __DIR__ . '/app/absensi.php'; require __DIR__ . '/app/layout.php';
$u = wajib_login(['admin', 'tutor']);
$id = (int)($_GET['id'] ?? 0); $s = q('SELECT * FROM sesi_absensi WHERE id=?', [$id])->fetch();
if (!$s || ($u['peran'] === 'tutor' && (int)$s['id_pembuat'] !== (int)$u['id'])) { http_response_code(404); exit('Sesi tidak ditemukan.'); }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek(); $aksi = $_POST['aksi'] ?? '';
    if ($aksi === 'kode' && $s['status'] === 'aktif') { q('UPDATE sesi_absensi SET kode=?, kedaluwarsa=? WHERE id=?', [kode_baru(), kedaluwarsa_baru(), $id]); flash('sukses', 'Kode baru dibuat.'); }
    elseif ($aksi === 'manual') {
        $n = 0; foreach ((array)($_POST['siswa'] ?? []) as $sid) {
            $ok = q("SELECT 1 FROM pengguna WHERE id=? AND peran='siswa' AND status='aktif' AND kelas=?", [(int)$sid, (int)$s['kelas_target']])->fetch();
            if ($ok && catat_kehadiran($id, (int)$sid, 'manual')[0]) $n++;
        } flash('sukses', "$n kehadiran ditambahkan.");
    } elseif ($aksi === 'batal') { q('DELETE FROM kehadiran WHERE id_sesi=? AND id_siswa=?', [$id, (int)($_POST['siswa'] ?? 0)]); flash('sukses', 'Kehadiran dibatalkan.'); }
    elseif ($aksi === 'tutup' && $s['status'] === 'aktif') { q("UPDATE sesi_absensi SET status='ditutup', kedaluwarsa=NOW() WHERE id=?", [$id]); flash('sukses', 'Sesi ditutup. Kode tidak berlaku lagi.'); }
    elseif ($aksi === 'hapus') { q('DELETE FROM sesi_absensi WHERE id=?', [$id]); flash('sukses', 'Sesi dan data kehadirannya dihapus.'); redirect('absensi.php'); }
    redirect("sesi_detail.php?id=$id");
}
$hadir = q('SELECT u.id,u.nama,u.kelas,k.waktu_hadir,k.perangkat FROM kehadiran k JOIN pengguna u ON u.id=k.id_siswa WHERE k.id_sesi=? ORDER BY k.waktu_hadir', [$id])->fetchAll();
$belum = q("SELECT id,nama FROM pengguna WHERE peran='siswa' AND status='aktif' AND kelas=? AND id NOT IN (SELECT id_siswa FROM kehadiran WHERE id_sesi=?) ORDER BY nama", [(int)$s['kelas_target'], $id])->fetchAll();
$aktif = kode_berlaku($s);
$url = (!empty($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . '/absensi.php?kode=' . $s['kode'];
$btn = fn($aksi, $teks, $cls = 'border-slate-300', $konf = '') => '<form method="post" class="inline"' . ($konf ? " onsubmit=\"return confirm('$konf')\"" : '') . '>' . csrf_field() . '<input type="hidden" name="aksi" value="' . $aksi . '"><button class="rounded-xl border px-4 py-2 text-sm ' . $cls . '">' . $teks . '</button></form>';
halaman_awal('Sesi absensi', $u, 'absensi.php'); ?>
<a href="absensi.php" class="text-sm text-brand">← Semua sesi</a><h1 class="text-2xl font-bold mt-2"><?= e($s['mata_pelajaran']) ?> · Kelas <?= e($s['kelas_target']) ?></h1>
<p class="text-sm text-slate-500 mb-5"><?= $s['topik'] ? e($s['topik']) . ' · ' : '' ?><?= $s['durasi_pertemuan'] ? $s['durasi_pertemuan'] . ' menit · ' : '' ?>Dibuat <?= e(date('d M Y, H.i', strtotime($s['dibuat']))) ?> · <?= ucfirst($s['status']) ?></p>
<section class="rounded-2xl border border-slate-200 p-6 mb-6 flex flex-wrap gap-8 items-center">
<?php if ($aktif): ?><div><div class="text-sm text-slate-500">Kode absen</div><div class="text-5xl font-bold tracking-widest"><?= e($s['kode']) ?></div><div class="text-sm mt-1">Berlaku <b id="sisa"></b> lagi</div></div><div id="qr" class="p-2 bg-white border rounded-xl"></div>
<?php else: ?><p class="text-sm text-slate-600"><?= $s['status'] === 'aktif' ? 'Kode sudah kedaluwarsa. Buat kode baru.' : 'Sesi sudah ditutup.' ?></p><?php endif; ?>
<div class="flex flex-wrap gap-2"><?php if ($s['status'] === 'aktif') echo $btn('kode', 'Buat ulang kode') . $btn('tutup', 'Tutup sesi', 'border-slate-300', 'Tutup sesi? Kode tidak berlaku lagi.');
  echo $btn('hapus', 'Hapus sesi', 'border-red-300 text-red-700', 'Hapus sesi beserta seluruh data kehadirannya?'); ?><a href="" class="rounded-xl border border-slate-300 px-4 py-2 text-sm">Muat ulang</a></div></section>
<?php if ($aktif): ?><script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script><script>
new QRCode(document.getElementById('qr'), {text: <?= json_encode($url) ?>, width: 160, height: 160});
let sisa = <?= sisa_kode($s) ?>; const el = document.getElementById('sisa'); const t = () => el.textContent = Math.floor(sisa / 60) + ' menit ' + (sisa % 60) + ' detik';
t(); setInterval(() => { if (sisa > 0) { sisa--; t(); } else location.reload(); }, 1000);</script><?php endif; ?>
<h2 class="font-semibold mb-2">Siswa hadir (<?= count($hadir) ?>)</h2><div class="space-y-2 mb-8">
<?php foreach ($hadir as $h): ?><div class="flex justify-between items-center rounded-xl border border-slate-200 px-4 py-2.5 text-sm"><span><?= e($h['nama']) ?> · <?= e(date('H.i', strtotime($h['waktu_hadir']))) ?> · <?= e($h['perangkat']) ?></span>
  <form method="post" onsubmit="return confirm('Batalkan kehadiran siswa ini?')"><?= csrf_field() ?><input type="hidden" name="aksi" value="batal"><input type="hidden" name="siswa" value="<?= $h['id'] ?>"><button class="text-red-600">Batalkan</button></form></div><?php endforeach; if (!$hadir) echo '<p class="text-sm text-slate-500">Belum ada yang hadir.</p>'; ?></div>
<h2 class="font-semibold mb-2">Tambah kehadiran manual</h2>
<?php if ($belum): ?><form method="post" class="max-w-md rounded-2xl border border-slate-200 p-4 space-y-2"><?= csrf_field() ?><input type="hidden" name="aksi" value="manual">
  <div class="max-h-64 overflow-y-auto space-y-1 text-sm"><?php foreach ($belum as $b): ?><label class="flex gap-2"><input type="checkbox" name="siswa[]" value="<?= $b['id'] ?>"> <?= e($b['nama']) ?></label><?php endforeach; ?></div>
  <button class="rounded-xl bg-slate-900 text-white px-4 py-2 text-sm">Tambahkan yang dicentang</button></form>
<?php else: echo '<p class="text-sm text-slate-500">Semua siswa aktif kelas ini sudah hadir.</p>'; endif; halaman_akhir();
