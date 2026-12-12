<?php
// Aturan nilai (port dari penilaian.py). Format kunci/jawaban:
//   pilihan_ganda: kunci ["B"], jawaban "B" | pilihan_jamak: ["A","C"] | tabel_bs: ["Benar","Salah"]
// CATATAN: rumus pilihan jamak dan pembagian poin tabel B/S masih USULAN (SKPL F-09 belum final).
function nilai_soal(string $tipe, array $kunci, $jawaban, float $poin): array {
    $kosong = $jawaban === null || $jawaban === '' || $jawaban === []
        || (is_array($jawaban) && !array_filter($jawaban, fn($x) => $x !== '' && $x !== null));
    if ($kosong) return [0.0, 'kosong'];
    if (!$kunci) return [0.0, 'salah'];
    if ($tipe === 'pilihan_ganda') {
        $skor = $jawaban === $kunci[0] ? 1.0 : 0.0;
    } elseif ($tipe === 'pilihan_jamak') {
        $pilih = array_unique((array)$jawaban);
        $skor = max(0, count(array_intersect($pilih, $kunci)) - count(array_diff($pilih, $kunci))) / count($kunci);
    } else {
        $cocok = 0;
        foreach ($kunci as $i => $k) if (($jawaban[$i] ?? null) === $k) $cocok++;
        $skor = $cocok / count($kunci);
    }
    $status = $skor == 1 ? 'benar' : ($skor > 0 ? 'sebagian' : 'salah');
    return [round($poin * $skor, 2), $status];
}
function skor_100(float $diperoleh, float $total): float { return $total > 0 ? round($diperoleh / $total * 100, 2) : 0.0; }
