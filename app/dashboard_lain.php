<?php // Dashboard tutor dan siswa (dipanggil dari dashboard.php setelah halaman_awal). Variabel: $u.
require_once __DIR__ . '/absensi.php';
$n = fn(string $sql, array $p = []) => (int)q($sql, $p)->fetchColumn();
$kartu = function (array $d) { echo '<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">'; foreach ($d as $l => [$a, $ket, $w, $ik]) echo kartu_stat($l, $a, $ket, $w, $ik); echo '</div>'; };
echo '<h1 class="text-2xl font-bold">Halo, ' . e($u['nama']) . '</h1><p class="text-slate-500 text-sm mb-6">' . ($u['peran'] === 'tutor' ? 'Ringkasan konten dan kelas Anda.' : 'Ringkasan belajar Anda, kelas ' . e($u['kelas']) . '.') . '</p>';

if ($u['peran'] === 'tutor') {
    $id = $u['id']; $c = fn($j, $s) => $n("SELECT COUNT(*) FROM paket_soal WHERE id_pembuat=? AND jenis=? AND status=?", [$id, $j, $s]);
    $kartu([
      'Tryout saya' => [$n("SELECT COUNT(*) FROM paket_soal WHERE id_pembuat=? AND jenis='tryout'", [$id]), 'terbit ' . $c('tryout', 'terbit') . ', draf ' . $c('tryout', 'draf') . ', ditutup ' . $c('tryout', 'ditutup'), 'sky', 'doc'],
      'Latihan saya' => [$n("SELECT COUNT(*) FROM paket_soal WHERE id_pembuat=? AND jenis='latihan'", [$id]), $c('latihan', 'terbit') . ' terbit', 'green', 'puzzle'],
      'Total soal' => [$n("SELECT COUNT(*) FROM soal s JOIN paket_soal p ON p.id=s.id_paket WHERE p.id_pembuat=?", [$id]), '', 'indigo', 'doc'],
      'Sesi absensi' => [$n("SELECT COUNT(*) FROM sesi_absensi WHERE id_pembuat=?", [$id]), $n("SELECT COUNT(*) FROM sesi_absensi WHERE id_pembuat=? AND DATE(dibuat)=CURDATE()", [$id]) . ' hari ini', 'orange', 'calcheck'],
      'Pengerjaan siswa (30 hari)' => [$n("SELECT COUNT(DISTINCT g.id_paket,g.id_siswa,g.percobaan_ke) FROM pengerjaan g JOIN paket_soal p ON p.id=g.id_paket WHERE p.id_pembuat=? AND g.status='selesai' AND g.waktu_selesai>=NOW()-INTERVAL 30 DAY", [$id]), 'pada konten saya', 'amber', 'chart']]);
    $bln = q("SELECT DATE_FORMAT(dibuat,'%Y-%m') b, COUNT(*) j FROM paket_soal WHERE id_pembuat=? AND jenis='tryout' GROUP BY b", [$id])->fetchAll(PDO::FETCH_KEY_PAIR);
    $nama = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des']; $maks = 1; $baris = [];
    for ($i = 5; $i >= 0; $i--) { $t = strtotime("first day of -$i month"); $j = (int)($bln[date('Y-m', $t)] ?? 0); $maks = max($maks, $j); $baris[] = [$nama[(int)date('n', $t) - 1] . ' ' . date('Y', $t), $j]; }
    echo '<h2 class="font-semibold mb-3">Tryout yang dibuat per bulan</h2><div class="space-y-2 max-w-xl">';
    foreach ($baris as [$l, $j]) echo '<div class="flex items-center gap-3 text-sm"><span class="w-20 text-slate-500">' . $l . '</span><div class="h-5 rounded bg-brand" style="width:' . ($j / $maks * 100) . '%;min-width:' . ($j ? '4px' : '0') . '"></div><span>' . $j . '</span></div>';
    echo '</div>';
} else {
    $k = (string)$u['kelas']; $id = $u['id'];
    $tryout = $n("SELECT COUNT(*) FROM paket_soal p JOIN paket_kelas k ON k.id_paket=p.id AND k.kelas=? WHERE p.jenis='tryout' AND p.status='terbit'", [$k]);
    $lat = $n("SELECT COUNT(*) FROM paket_soal p JOIN paket_kelas k ON k.id_paket=p.id AND k.kelas=? WHERE p.jenis='latihan' AND p.status='terbit'", [$k]);
    $pernah = $n("SELECT COUNT(DISTINCT g.id_paket) FROM pengerjaan g JOIN paket_soal p ON p.id=g.id_paket WHERE g.id_siswa=? AND g.status='selesai' AND p.jenis='latihan'", [$id]);
    $h = hitung_kehadiran($k); $saya = array_values(array_filter($h['baris'], fn($b) => $b['id'] == $id))[0] ?? ['hadir' => 0, 'persen' => '-'];
    $gm = fn($b) => q('SELECT MAX(skor) FROM skor_game WHERE id_siswa=? AND bahasa=?', [$id, $b])->fetchColumn();
    $kartu([
      'Tryout dibuka' => [$tryout, '', 'sky', 'doc'], 'Latihan tersedia' => [$lat, "$pernah pernah dikerjakan", 'green', 'puzzle'],
      'Kehadiran 30 hari' => [$saya['persen'], 'Hadir ' . $saya['hadir'] . ' dari ' . $h['sesi'] . ' sesi', 'orange', 'calcheck'],
      'Skor terbaik game' => [($gm('indonesia') ?? '-') . ' / ' . ($gm('inggris') ?? '-'), 'Indonesia / Inggris', 'purple', 'lang']]);
    $jalan = q("SELECT g.id, g.id_subtes, p.judul FROM pengerjaan g JOIN paket_soal p ON p.id=g.id_paket WHERE g.id_siswa=? AND g.status='berjalan'", [$id])->fetchAll();
    if ($jalan) { echo '<h2 class="font-semibold mb-3">Sedang berjalan (lanjutkan segera)</h2><div class="space-y-2">';
        foreach ($jalan as $r) echo '<a href="kerja.php?id=' . $r['id'] . '" class="block rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm">' . ($r['id_subtes'] ? 'Tryout' : 'Latihan') . ': ' . e($r['judul']) . ' ›</a>'; echo '</div>'; }
}