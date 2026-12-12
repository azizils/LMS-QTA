<?php
require_once __DIR__ . '/paket.php'; require_once __DIR__ . '/penilaian.php';
function jdecode($t, array $d = []): array { $x = json_decode((string)$t, true); return is_array($x) ? $x : $d; }

// Batas waktu (timestamp) sebuah pengerjaan, atau null bila tanpa batas.
function batas_pengerjaan(array $g, array $p): ?int {
    $mulai = strtotime($g['waktu_mulai']); $b = null;
    if ($g['id_subtes'] !== null) $b = $mulai + 60 * (int)q('SELECT durasi FROM subtes WHERE id=?', [$g['id_subtes']])->fetchColumn();
    elseif ($p['batas_waktu']) $b = $mulai + 60 * (int)$p['batas_waktu'];
    return $b;
}
function soal_pengerjaan(array $g, array $p): array {
    $s = $g['id_subtes'] !== null ? q('SELECT * FROM soal WHERE id_subtes=? ORDER BY urutan', [$g['id_subtes']])->fetchAll()
        : q('SELECT * FROM soal WHERE id_paket=? AND id_subtes IS NULL ORDER BY urutan', [$g['id_paket']])->fetchAll();
    if ($p['jenis'] === 'latihan' && $p['acak_soal'])   // acak tetap sama selama pengerjaan yang sama
        usort($s, fn($a, $b) => strcmp(md5($g['id'] . '-' . $a['id']), md5($g['id'] . '-' . $b['id'])));
    return $s;
}
function hitung_skor(array $soal, array $jawaban): array {   // [poin, total, hitungan, skor100]
    $d = 0; $t = 0; $h = ['benar' => 0, 'sebagian' => 0, 'salah' => 0, 'kosong' => 0];
    foreach ($soal as $s) {
        [$pt, $st] = nilai_soal($s['tipe'], jdecode($s['kunci']), $jawaban[$s['id']] ?? null, (float)$s['poin']);
        $d += $pt; $t += $s['poin']; $h[$st]++;
    }
    return [$d, $t, $h, skor_100($d, $t)];
}
function selesaikan(array $g, array $p, bool $otomatis, ?string $waktu = null): void {
    [, , , $skor] = hitung_skor(soal_pengerjaan($g, $p), jdecode($g['jawaban']));
    q("UPDATE pengerjaan SET status='selesai',skor=?,waktu_selesai=?,selesai_otomatis=?,waktu_jeda=NULL WHERE id=? AND status='berjalan'",
      [$skor, $waktu ?? date('Y-m-d H:i:s'), $otomatis ? 1 : 0, $g['id']]);
}
function selesaikan_kedaluwarsa(int $idSiswa): void {
    foreach (q("SELECT * FROM pengerjaan WHERE id_siswa=? AND status='berjalan'", [$idSiswa])->fetchAll() as $g) {
        if ($g['waktu_jeda']) continue;   // sedang dijeda: waktu tidak dihitung
        $p = q('SELECT * FROM paket_soal WHERE id=?', [$g['id_paket']])->fetch(); $b = batas_pengerjaan($g, $p);
        if ($b !== null && time() >= $b) selesaikan($g, $p, true, date('Y-m-d H:i:s', $b));
    }
}
function jawaban_boleh_dilihat(array $p, array $g): bool {   // kunci/pembahasan setelah subtes/latihan selesai
    if ($p['jenis'] === 'latihan') return true;
    if (!$p['boleh_pembahasan']) return false;
    return $p['waktu_buka_pembahasan'] === 'selesai' || in_array($p['status'], ['ditutup', 'arsip'], true);
}
