<?php
require_once __DIR__ . '/helpers.php';
const ALFABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';   // tanpa O/0/I/1 agar tidak membingungkan
const MASA_KODE_MENIT = 5;
function kode_baru(): string {
    do { $k = ''; for ($i = 0; $i < 6; $i++) $k .= ALFABET[random_int(0, strlen(ALFABET) - 1)]; }
    while (q("SELECT 1 FROM sesi_absensi WHERE kode=? AND status='aktif' AND kedaluwarsa>NOW()", [$k])->fetch());
    return $k;
}
function kode_berlaku(array $s): bool { return $s['status'] === 'aktif' && strtotime($s['kedaluwarsa']) > time(); }
function sisa_kode(array $s): int { return max(0, strtotime($s['kedaluwarsa']) - time()); }
function kedaluwarsa_baru(): string { return date('Y-m-d H:i:s', time() + 60 * MASA_KODE_MENIT); }
function catat_kehadiran(int $idSesi, int $idSiswa, string $perangkat): array {
    $n = q('INSERT IGNORE INTO kehadiran (id_sesi,id_siswa,perangkat) VALUES (?,?,?)', [$idSesi, $idSiswa, $perangkat])->rowCount();
    return $n ? [true, 'Kehadiran tercatat.'] : [false, 'Siswa sudah tercatat hadir pada sesi ini.'];
}
// Kehadiran 30 hari terakhir per siswa aktif satu kelas. Pembagi = semua sesi kelas itu (SKPL F-12).
function hitung_kehadiran(string $kelas, string $mapel = ''): array {
    $w = 's.kelas_target=? AND s.dibuat>=NOW()-INTERVAL 30 DAY'; $par = [$kelas];
    if ($mapel !== '') { $w .= ' AND LOWER(s.mata_pelajaran)=LOWER(?)'; $par[] = $mapel; }
    $sesi = (int)q("SELECT COUNT(*) FROM sesi_absensi s WHERE $w", $par)->fetchColumn();
    $baris = q("SELECT u.id, u.nama, (SELECT COUNT(*) FROM kehadiran k JOIN sesi_absensi s ON s.id=k.id_sesi WHERE k.id_siswa=u.id AND $w) hadir
                FROM pengguna u WHERE u.peran='siswa' AND u.status='aktif' AND u.kelas=? ORDER BY hadir DESC, u.nama", [...$par, (int)$kelas])->fetchAll();
    foreach ($baris as &$b) $b['persen'] = $sesi ? round($b['hadir'] / $sesi * 100) . '%' : '-';
    return ['sesi' => $sesi, 'baris' => $baris];
}
