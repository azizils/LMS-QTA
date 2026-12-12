<?php
require_once __DIR__ . '/helpers.php';
const NAMA_TIPE = ['pilihan_ganda' => 'Pilihan ganda', 'pilihan_jamak' => 'Pilihan jamak', 'tabel_bs' => 'Tabel B/S'];

// Status berubah otomatis menurut waktu. Nanti pindahkan ke cron/scheduler.
function sinkron_status(): void {
    q("UPDATE paket_soal SET status='terbit' WHERE jenis='tryout' AND status='siap' AND waktu_buka<=NOW()");
    q("UPDATE paket_soal SET status='ditutup' WHERE jenis='tryout' AND status='terbit' AND waktu_tutup IS NOT NULL AND waktu_tutup<=NOW()");
}
function ambil_paket(int $id, array $u): array {
    $p = q('SELECT p.*, u.nama pembuat FROM paket_soal p JOIN pengguna u ON u.id=p.id_pembuat WHERE p.id=?', [$id])->fetch();
    if (!$p || ($u['peran'] === 'tutor' && (int)$p['id_pembuat'] !== (int)$u['id'])) { http_response_code(404); exit('Data tidak ditemukan.'); }
    return $p;
}
function kelas_paket(int $id): array {
    return q("SELECT kelas FROM paket_soal ps JOIN paket_kelas k ON k.id_paket=ps.id WHERE ps.id=? ORDER BY k.kelas='alumni', k.kelas+0", [$id])->fetchAll(PDO::FETCH_COLUMN);
}
function label_kelas(array $k): string {
    $n = array_map('intval', array_filter($k, 'ctype_digit')); sort($n); $out = [];
    for ($i = 0; $i < count($n);) { $j = $i; while (isset($n[$j + 1]) && $n[$j + 1] === $n[$j] + 1) $j++;
        $out[] = $j > $i ? "{$n[$i]}–{$n[$j]}" : (string)$n[$i]; $i = $j + 1; }
    if (in_array('alumni', $k, true)) $out[] = 'Alumni';
    return $out ? 'Kelas ' . implode(', ', $out) : 'Belum ada kelas';
}
function badge_status(string $s): string {
    $c = ['draf' => 'bg-slate-200 text-slate-700', 'siap' => 'bg-amber-100 text-amber-800', 'terbit' => 'bg-green-100 text-green-800', 'ditutup' => 'bg-red-100 text-red-800', 'arsip' => 'bg-slate-100 text-slate-500'][$s];
    return '<span class="rounded-full px-2.5 py-0.5 text-xs ' . $c . '">' . ucfirst($s) . '</span>';
}
function kelengkapan(array $p): array {
    $m = []; $id = (int)$p['id'];
    if (!kelas_paket($id)) $m[] = 'kelas target belum dipilih';
    if ($p['jenis'] === 'tryout') {
        $s = q('SELECT s.nama, s.target_soal, (SELECT COUNT(*) FROM soal WHERE id_subtes=s.id) n FROM subtes s WHERE s.id_paket=?', [$id])->fetchAll();
        if (!$s) $m[] = 'tryout belum punya subtes';
        foreach ($s as $x) {
            if (!$x['n']) $m[] = "subtes “{$x['nama']}” belum punya soal";
            elseif ($x['target_soal'] && $x['n'] != $x['target_soal']) $m[] = "subtes “{$x['nama']}” punya {$x['n']} soal, target {$x['target_soal']}";
        }
    } elseif (!q('SELECT 1 FROM soal WHERE id_paket=? LIMIT 1', [$id])->fetch()) $m[] = 'latihan belum punya soal';
    return $m;
}
function dt_input($v): string { return $v ? date('Y-m-d\TH:i', strtotime($v)) : ''; }
function dt_simpan($v): ?string { $t = $v ? strtotime($v) : false; return $t ? date('Y-m-d H:i:00', $t) : null; }

// Baca form pengaturan. Mengembalikan [kolom, daftar_kelas, galat].
function baca_pengaturan(string $jenis): array {
    $kelasSah = $jenis === 'tryout' ? ['6','7','8','9','10','11','12','alumni'] : ['4','5','6','7','8','9','10','11','12','alumni'];
    $kelas = array_values(array_intersect($kelasSah, (array)($_POST['kelas'] ?? [])));
    $d = ['judul' => trim($_POST['judul'] ?? ''), 'deskripsi' => trim($_POST['deskripsi'] ?? '') ?: null,
          'tanggal_pelaksanaan' => ($_POST['tanggal'] ?? '') ?: null];
    if ($d['judul'] === '') return [$d, $kelas, 'Judul wajib diisi.'];
    if ($jenis === 'tryout') {
        $d += ['waktu_buka' => dt_simpan($_POST['buka'] ?? ''), 'waktu_tutup' => dt_simpan($_POST['tutup'] ?? ''),
               'percobaan_maks' => max(1, min(10, (int)($_POST['percobaan'] ?? 1))),
               'skor_dipakai' => ($_POST['skor_dipakai'] ?? '') === 'tertinggi' ? 'tertinggi' : 'terakhir',
               'boleh_pembahasan' => isset($_POST['boleh_pembahasan']) ? 1 : 0,
               'waktu_buka_pembahasan' => ($_POST['buka_pembahasan'] ?? '') === 'selesai' ? 'selesai' : 'ditutup',
               'tampil_skor' => isset($_POST['tampil_skor']) ? 1 : 0, 'tampil_leaderboard' => isset($_POST['tampil_leaderboard']) ? 1 : 0,
               'sembunyikan_nama' => isset($_POST['sembunyikan_nama']) ? 1 : 0];
        if ($d['waktu_buka'] && $d['waktu_tutup'] && $d['waktu_tutup'] <= $d['waktu_buka']) return [$d, $kelas, 'Waktu tutup harus setelah waktu buka.'];
    } else {
        $bw = (int)($_POST['batas_waktu'] ?? 0);
        $fb = isset($_POST['umpan_balik']) ? 1 : 0;
        $d += ['batas_waktu' => $bw > 0 ? min($bw, 1000) : null, 'perilaku_timer' => ($_POST['timer'] ?? '') === 'berhenti' ? 'berhenti' : 'terus',
               'umpan_balik_langsung' => $fb, 'kunci_setelah_diperiksa' => $fb && isset($_POST['kunci_diperiksa']) ? 1 : 0,
               'acak_soal' => isset($_POST['acak']) ? 1 : 0, 'percobaan_maks' => 0];
    }
    return [$d, $kelas, null];
}
function simpan_kelas(int $id, array $kelas): void {
    q('DELETE FROM paket_kelas WHERE id_paket=?', [$id]);
    foreach ($kelas as $k) q('INSERT INTO paket_kelas (id_paket,kelas) VALUES (?,?)', [$id, $k]);
}
