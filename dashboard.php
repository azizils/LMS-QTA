<?php
require __DIR__ . '/app/helpers.php'; require __DIR__ . '/app/layout.php';
$u = wajib_login();

// Kartu statistik bergradasi dengan ikon di kanan atas (dipakai semua dashboard).
function kartu_stat(string $label, $nilai, string $ket, string $warna, string $ikon): string {
    return '<div class="rounded-2xl border border-slate-200 bg-gradient-to-br from-' . $warna . '-50 to-white p-4"><div class="flex items-start justify-between gap-2">'
        . '<div class="text-sm text-slate-500">' . e($label) . '</div><span class="w-8 h-8 rounded-lg grid place-items-center shrink-0 bg-' . $warna . '-100 text-' . $warna . '-700">' . ikon($ikon) . '</span></div>'
        . '<div class="text-lg font-semibold mt-1">' . e($nilai) . '</div>' . ($ket !== '' ? '<div class="text-xs text-slate-500 mt-1">' . e($ket) . '</div>' : '') . '</div>';
}
halaman_awal('Dashboard', $u, 'dashboard.php');
if ($u['peran'] !== 'admin') { require __DIR__ . '/app/dashboard_lain.php'; halaman_akhir(); exit; }

$n = fn(string $sql) => (int)q($sql)->fetchColumn();
$tanpaKunci = $n("SELECT COUNT(*) FROM soal WHERE kunci IS NULL OR kunci IN ('', '[]')");
$pintas = [['Pengguna', 'Akun siswa & tutor', 'pengguna.php', 'teal', 'users'], ['Tryout', 'Semua tryout', 'tryout.php', 'sky', 'doc'],
           ['Absensi', 'Sesi & rekap', 'absensi.php', 'orange', 'calcheck'], ['Hasil', 'Skor & peringkat', 'hasil.php', 'amber', 'chart']];
$baris1 = [
 ['Siswa aktif', $n("SELECT COUNT(*) FROM pengguna WHERE peran='siswa' AND status='aktif'"), '', 'teal', 'users'],
 ['Alumni', $n("SELECT COUNT(*) FROM pengguna WHERE peran='siswa' AND status='alumni'"), '', 'pink', 'cap'],
 ['Siswa nonaktif', $n("SELECT COUNT(*) FROM pengguna WHERE peran='siswa' AND status='nonaktif'"), '', 'slate', 'user'],
 ['Tutor', $n("SELECT COUNT(*) FROM pengguna WHERE peran='tutor' AND status='aktif'"), '', 'indigo', 'home']];
$baris2 = [
 ['Tryout', $n("SELECT COUNT(*) FROM paket_soal WHERE jenis='tryout'"),
    $n("SELECT COUNT(*) FROM subtes s JOIN paket_soal p ON p.id=s.id_paket WHERE p.jenis='tryout'") . ' subtes · ' . $n("SELECT COUNT(*) FROM soal s JOIN paket_soal p ON p.id=s.id_paket WHERE p.jenis='tryout'") . ' soal', 'sky', 'doc'],
 ['Latihan', $n("SELECT COUNT(*) FROM paket_soal WHERE jenis='latihan'"), $n("SELECT COUNT(*) FROM soal s JOIN paket_soal p ON p.id=s.id_paket WHERE p.jenis='latihan'") . ' soal', 'green', 'puzzle'],
 ['Sesi absensi', $n("SELECT COUNT(*) FROM sesi_absensi"), $n("SELECT COUNT(*) FROM sesi_absensi WHERE DATE(dibuat)=CURDATE()") . ' hari ini', 'orange', 'calcheck'],
 ['Pengerjaan 30 hari', $n("SELECT COUNT(DISTINCT id_paket,id_siswa,percobaan_ke) FROM pengerjaan WHERE status='selesai' AND waktu_selesai>=NOW()-INTERVAL 30 DAY"), 'tryout + latihan', 'amber', 'chart']];

$perBulan = q("SELECT MONTH(dibuat) m, COUNT(*) j FROM paket_soal WHERE jenis='tryout' AND YEAR(dibuat)=YEAR(CURDATE()) GROUP BY m")->fetchAll(PDO::FETCH_KEY_PAIR);
$bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des']; $maks = max(1, ...array_map('intval', $perBulan ?: [0]));

$terbaru = q("SELECT p.judul, u.nama, AVG(g.skor) skor, MAX(g.waktu_selesai) waktu
  FROM pengerjaan g JOIN paket_soal p ON p.id=g.id_paket JOIN pengguna u ON u.id=g.id_siswa
  WHERE g.status='selesai' GROUP BY g.id_paket,g.id_siswa,g.percobaan_ke,p.judul,u.nama ORDER BY waktu DESC LIMIT 5")->fetchAll();
$siswa = q("SELECT nama,kelas,status FROM pengguna WHERE peran='siswa' ORDER BY id DESC LIMIT 5")->fetchAll();
?>
<div class="flex items-start justify-between gap-3 mb-6">
  <div class="flex items-center gap-3"><span class="w-12 h-12 rounded-xl grid place-items-center bg-blue-100 text-blue-700 shrink-0"><?= ikon('home', 'w-6 h-6') ?></span>
    <div><h1 class="text-2xl font-bold">Halo, <?= e($u['nama']) ?></h1><p class="text-slate-500 text-sm">Ringkasan seluruh bimbel.</p></div></div>
  <a href="pengguna.php" class="rounded-xl bg-brand text-white px-4 py-2.5 text-sm font-medium">Kelola pengguna</a></div>

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
<?php foreach ($pintas as [$judul, $ket, $href, $w, $ik]): ?>
  <a href="<?= $href ?>" class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-gradient-to-r from-<?= $w ?>-50 to-white p-4 hover:shadow-sm">
    <span class="w-11 h-11 rounded-xl grid place-items-center shrink-0 bg-<?= $w ?>-100 text-<?= $w ?>-700"><?= ikon($ik, 'w-5 h-5') ?></span>
    <span class="flex-1 min-w-0"><span class="block text-sm font-semibold"><?= e($judul) ?></span><span class="block text-xs text-slate-500"><?= e($ket) ?></span></span><span class="text-slate-400">›</span></a>
<?php endforeach; ?></div>

<?php if ($tanpaKunci): ?><a href="tryout.php" class="block mb-5 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm"><b><?= $tanpaKunci ?> soal belum punya kunci jawaban.</b> Lengkapi kuncinya agar skor siswa akurat →</a><?php endif; ?>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-4"><?php foreach ($baris1 as $r) echo kartu_stat($r[0], $r[1], $r[2], $r[3], $r[4]); ?></div>
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6"><?php foreach ($baris2 as $r) echo kartu_stat($r[0], $r[1], $r[2], $r[3], $r[4]); ?></div>

<section class="rounded-2xl border border-slate-200 p-5 mb-8"><h2 class="font-semibold mb-4">Tryout per bulan</h2>
  <div class="grid grid-cols-12 gap-1 sm:gap-2 items-end h-40">
  <?php foreach ($bulan as $i => $nm): $j = (int)($perBulan[$i + 1] ?? 0); ?>
    <div class="flex flex-col items-center justify-end h-full"><div class="w-full max-w-8 rounded-t-md bg-brand/80" style="height:<?= $j / $maks * 100 ?>%;min-height:<?= $j ? '4px' : '0' ?>"></div></div><?php endforeach; ?></div>
  <div class="grid grid-cols-12 gap-1 sm:gap-2 text-center text-[11px] text-slate-500 mt-2">
  <?php foreach ($bulan as $i => $nm): ?><div><div><?= (int)($perBulan[$i + 1] ?? 0) ?></div><div class="mt-1"><?= $nm ?></div></div><?php endforeach; ?></div>
  <p class="text-xs text-slate-500 mt-3">Tryout dibuat per bulan, <?= date('Y') ?></p></section>

<div class="grid lg:grid-cols-2 gap-8">
<div><h2 class="font-semibold mb-3">Pengerjaan terbaru</h2><div class="space-y-3">
<?php foreach ($terbaru as $r): $s = (float)$r['skor']; ?>
  <div class="flex items-center justify-between rounded-2xl border border-slate-200 px-4 py-3"><div><div class="font-medium"><?= e($r['nama']) ?></div>
    <div class="text-xs text-slate-500"><?= e($r['judul']) ?> · <?= e(date('d M Y, H.i', strtotime($r['waktu']))) ?> WIB</div></div>
    <span class="rounded-full px-3 py-1 text-xs <?= $s >= 50 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>"><?= e(rtrim(rtrim(number_format($s, 2, ',', ''), '0'), ',')) ?></span></div>
<?php endforeach; if (!$terbaru) echo '<p class="text-sm text-slate-500">Belum ada pengerjaan.</p>'; ?></div></div>
<div><h2 class="font-semibold mb-3">Siswa terbaru</h2><div class="space-y-2">
<?php foreach ($siswa as $r): ?><div class="rounded-xl border border-slate-200 px-4 py-3 text-sm"><?= e($r['nama']) ?> · Kelas <?= e($r['kelas']) ?> · <?= e($r['status']) ?></div><?php endforeach; if (!$siswa) echo '<p class="text-sm text-slate-500">Belum ada siswa.</p>'; ?></div></div></div>
<?php halaman_akhir();