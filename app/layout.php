<?php
// Ikon menu (gaya Lucide, garis 2px). Dipakai di sidebar.
const IKON = [
    'home' => '<path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8"/><path d="M3 10a2 2 0 0 1 .709-1.528l7-5.999a2 2 0 0 1 2.582 0l7 5.999A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>',
    'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
    'cap' => '<path d="M21.42 10.922a1 1 0 0 0-.019-1.838L12.83 5.18a2 2 0 0 0-1.66 0L2.6 9.08a1 1 0 0 0 0 1.832l8.57 3.908a2 2 0 0 0 1.66 0z"/><path d="M22 10v6"/><path d="M6 12.5V16a6 3 0 0 0 12 0v-3.5"/>',
    'doc' => '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M10 9H8"/><path d="M16 13H8"/><path d="M16 17H8"/>',
    'puzzle' => '<path d="M19.439 7.85c-.049.322.059.648.289.878l1.568 1.568c.47.47.706 1.087.706 1.704s-.235 1.233-.706 1.704l-1.611 1.611a.98.98 0 0 1-.837.276c-.47-.07-.802-.48-.968-.925a2.501 2.501 0 1 0-3.214 3.214c.446.166.855.497.925.968a.979.979 0 0 1-.276.837l-1.61 1.61a2.404 2.404 0 0 1-1.705.707 2.402 2.402 0 0 1-1.704-.706l-1.568-1.568a1.026 1.026 0 0 0-.877-.29c-.493.074-.84.504-1.02.968a2.5 2.5 0 1 1-3.237-3.237c.464-.18.894-.527.967-1.02a1.026 1.026 0 0 0-.289-.877l-1.568-1.568A2.402 2.402 0 0 1 1.998 12c0-.617.236-1.234.706-1.704L4.23 8.77c.24-.24.581-.353.917-.303.515.077.877.528 1.073 1.01a2.5 2.5 0 1 0 3.259-3.259c-.482-.196-.933-.558-1.01-1.073-.05-.336.062-.676.303-.917l1.525-1.525A2.402 2.402 0 0 1 12 1.998c.617 0 1.234.236 1.704.706l1.568 1.568c.23.23.556.338.877.29.493-.074.84-.504 1.02-.968a2.5 2.5 0 1 1 3.237 3.237c-.464.18-.894.527-.967 1.02Z"/>',
    'chart' => '<path d="M3 3v16a2 2 0 0 0 2 2h16"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/>',
    'calcheck' => '<path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/><path d="m9 16 2 2 4-4"/>',
    'lang' => '<path d="m5 8 6 6"/><path d="m4 14 6-6 2-3"/><path d="M2 5h12"/><path d="M7 2h1"/><path d="m22 22-5-10-5 10"/><path d="M14 18h6"/>',
    'user' => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>'];
function ikon(string $nama, string $kelas = 'w-[18px] h-[18px]'): string {
    return '<svg class="' . $kelas . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . IKON[$nama] . '</svg>';
}
function menu_peran(string $peran): array {
    // [label, file, warna, ikon]. Menu aktif otomatis bila filenya sudah ada.
    $m = ['admin' => [['Dashboard','dashboard.php','blue','home'],['Pengguna','pengguna.php','teal','users'],['Kenaikan Kelas','kenaikan_kelas.php','pink','cap'],
            ['Tryout','tryout.php','sky','doc'],['Latihan Soal','latihan.php','green','puzzle'],['Hasil','hasil.php','amber','chart'],
            ['Absensi','absensi.php','orange','calcheck'],['Vocabulary','vocabulary.php','purple','lang'],['Profil','profil.php','slate','user']],
          'tutor' => [['Dashboard','dashboard.php','blue','home'],['Tryout','tryout.php','sky','doc'],['Latihan Soal','latihan.php','green','puzzle'],
            ['Hasil','hasil.php','amber','chart'],['Absensi Kelas','absensi.php','orange','calcheck'],['Vocabulary','vocabulary.php','purple','lang'],['Profil','profil.php','slate','user']],
          'siswa' => [['Dashboard','dashboard.php','blue','home'],['Tryout','tryout.php','sky','doc'],['Latihan Soal','latihan.php','green','puzzle'],
            ['Absensi','absensi.php','orange','calcheck'],['Vocabulary Game','game.php','purple','lang'],['Profil','profil.php','slate','user']]];
    return $m[$peran];
}
function halaman_awal(string $judul, array $u, string $aktif = ''): void {
    $peran = ucfirst($u['peran']); ?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($judul) ?> - <?= APP_NAME ?></title>
<link rel="icon" type="image/png" href="assets/logo.png">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<script>tailwind.config={theme:{extend:{fontFamily:{sans:['Inter','sans-serif']},colors:{brand:'#1e4a9e'}}}}</script>
<style>main .justify-between{flex-wrap:wrap;gap:.75rem}main h1{overflow-wrap:anywhere}main img{max-width:100%;height:auto}</style>
</head><body class="bg-white font-sans text-slate-900">
<!-- Bilah atas (tablet/ponsel): muncul di bawah lebar desktop (1024px) -->
<header class="lg:hidden sticky top-0 z-30 flex items-center justify-between h-14 px-4 border-b border-slate-200 bg-white/95 backdrop-blur">
  <div class="flex items-center gap-2 min-w-0"><img src="assets/logo.png" alt="Bimbel QTA" class="h-11 w-auto shrink-0"><b class="text-sm truncate"><?= APP_NAME ?></b></div>
  <button id="menu-buka" type="button" aria-label="Buka menu" aria-controls="sidebar" aria-expanded="false" class="p-2 -mr-2 rounded-lg hover:bg-slate-100">
    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button></header>
<div id="menu-latar" class="fixed inset-0 z-40 bg-black/40 hidden lg:hidden"></div>
<div class="flex min-h-screen">
<aside id="sidebar" class="fixed top-0 left-0 h-full z-50 w-64 -translate-x-full transition-transform duration-200 lg:translate-x-0 lg:sticky lg:h-screen lg:z-auto shrink-0 overflow-y-auto border-r border-slate-200 bg-neutral-50 p-3 flex flex-col">
  <div class="flex items-center gap-3 p-2 mb-2"><img src="assets/logo.png" alt="Bimbel QTA" class="h-20 w-auto shrink-0"><b class="leading-tight"><?= APP_NAME ?></b>
    <button id="menu-tutup" type="button" aria-label="Tutup menu" class="lg:hidden ml-auto p-2 rounded-lg hover:bg-slate-200">✕</button></div>
  <nav class="space-y-1 flex-1">
  <?php foreach (menu_peran($u['peran']) as [$label, $file, $warna, $ikon]):
      $ada = file_exists(__DIR__ . '/../' . $file); $on = $file === $aktif; ?>
    <a <?= $ada ? 'href="' . $file . '"' : 'title="Belum dibuat" aria-disabled="true"' ?>
       class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm <?= $on ? 'bg-brand text-white font-medium' : ($ada ? 'hover:bg-slate-100' : 'text-slate-400 cursor-not-allowed') ?>">
      <span class="w-8 h-8 rounded-lg grid place-items-center shrink-0 bg-<?= $warna ?>-100 text-<?= $warna ?>-600"><?= ikon($ikon) ?></span><?= e($label) ?></a>
  <?php endforeach; ?>
  </nav>
  <div class="p-2 text-sm"><div class="font-medium"><?= e($u['nama']) ?></div><div class="text-xs text-slate-500 mb-3"><?= $peran ?></div>
    <a href="logout.php" class="text-slate-700 hover:text-brand">↪ Keluar</a></div>
</aside>
<main class="flex-1 min-w-0 p-4 sm:p-6 lg:p-10 max-w-6xl">
<?php foreach (['sukses' => 'bg-green-50 text-green-800 border-green-200', 'galat' => 'bg-red-50 text-red-800 border-red-200', 'info' => 'bg-amber-50 text-amber-900 border-amber-200'] as $k => $cls):
    if ($pesan = flash($k)): ?><div class="mb-4 rounded-xl border px-4 py-3 text-sm <?= $cls ?>"><?= e($pesan) ?></div><?php endif; endforeach;
}
function halaman_akhir(): void { ?>
</main></div>
<script>
(() => {
  const sb = document.getElementById('sidebar'), lt = document.getElementById('menu-latar'), bt = document.getElementById('menu-buka');
  const buka = (b) => { sb.classList.toggle('-translate-x-full', !b); lt.classList.toggle('hidden', !b); bt.setAttribute('aria-expanded', b); document.body.classList.toggle('overflow-hidden', b); };
  bt.addEventListener('click', () => buka(true)); lt.addEventListener('click', () => buka(false));
  document.getElementById('menu-tutup').addEventListener('click', () => buka(false));
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape') buka(false); });
  sb.querySelectorAll('a[href]').forEach((a) => a.addEventListener('click', () => buka(false)));
})();
</script></body></html>
<?php }