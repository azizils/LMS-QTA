<?php // Daftar tryout/latihan. Variabel dari pemanggil: $jenis ('tryout'|'latihan').
require_once __DIR__ . '/paket.php'; require_once __DIR__ . '/layout.php';
$u = wajib_login(['admin', 'tutor']); sinkron_status();
$nama = $jenis === 'tryout' ? 'Tryout' : 'Latihan Soal'; $file = $jenis . '.php';
$arsip = ($_GET['tab'] ?? '') === 'arsip'; $cari = trim($_GET['cari'] ?? '');
$sql = "SELECT p.*, u.nama pembuat, (SELECT COUNT(*) FROM soal WHERE id_paket=p.id) n_soal FROM paket_soal p JOIN pengguna u ON u.id=p.id_pembuat
        WHERE p.jenis=? AND p.status" . ($arsip ? "='arsip'" : "<>'arsip'"); $par = [$jenis];
if ($u['peran'] === 'tutor') { $sql .= ' AND p.id_pembuat=?'; $par[] = $u['id']; }
if ($cari !== '') { $sql .= ' AND p.judul LIKE ?'; $par[] = "%$cari%"; }
$baris = q($sql . ' ORDER BY p.dibuat DESC LIMIT 300', $par)->fetchAll();
halaman_awal($nama, $u, $file); ?>
<div class="flex items-start justify-between mb-6"><div><h1 class="text-2xl font-bold"><?= $nama ?></h1><p class="text-sm text-slate-500"><?= $u['peran'] === 'admin' ? "Semua $jenis di bimbel." : "$nama buatan Anda." ?></p></div>
  <a href="paket_form.php?jenis=<?= $jenis ?>" class="rounded-xl bg-brand text-white px-4 py-2.5 text-sm font-medium">Buat <?= $jenis ?></a></div>
<div class="flex flex-wrap gap-2 mb-4 items-center">
  <?php foreach (['' => 'Aktif', 'arsip' => 'Diarsipkan'] as $t => $l): ?><a href="?tab=<?= $t ?>" class="rounded-full px-4 py-1.5 text-sm <?= ($t === 'arsip') === $arsip ? 'bg-brand text-white' : 'bg-slate-100' ?>"><?= $l ?></a><?php endforeach; ?>
  <form class="flex gap-2 ml-auto"><input type="hidden" name="tab" value="<?= $arsip ? 'arsip' : '' ?>"><input name="cari" value="<?= e($cari) ?>" placeholder="Cari judul <?= $jenis ?>..." class="rounded-xl border border-slate-300 px-3 py-2 text-sm"><button class="rounded-xl bg-slate-900 text-white px-4 text-sm">Cari</button></form></div>
<div class="space-y-3">
<?php foreach ($baris as $r): $k = label_kelas(kelas_paket($r['id'])); ?>
  <a href="paket_detail.php?id=<?= $r['id'] ?>" class="flex items-center justify-between rounded-2xl border border-slate-200 px-5 py-4 hover:bg-slate-50">
    <div><div class="font-medium"><?= e($r['judul']) ?></div><div class="text-sm text-slate-500"><?= e($k) ?> ·
      <?= $jenis === 'tryout' ? 'Buka ' . ($r['waktu_buka'] ? e(date('d M Y, H.i', strtotime($r['waktu_buka']))) . ' WIB' : '-') . ' · Tutup ' . ($r['waktu_tutup'] ? e(date('d M Y, H.i', strtotime($r['waktu_tutup']))) . ' WIB' : '-')
         : $r['n_soal'] . ' soal · ' . ($r['batas_waktu'] ? $r['batas_waktu'] . ' menit' : 'tanpa batas waktu') ?> · oleh <?= e($r['pembuat']) ?></div></div>
    <div class="flex items-center gap-3"><?= badge_status($r['status']) ?><span class="text-slate-400">›</span></div></a>
<?php endforeach; if (!$baris) echo '<p class="text-sm text-slate-500">Belum ada data.</p>'; ?></div>
<?php halaman_akhir();
