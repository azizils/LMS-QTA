<?php
require __DIR__ . '/../config.php';
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

function db(): PDO {
    static $p;
    return $p ??= new PDO(
        'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            // sql_mode kosong (seperti sebelumnya) + samakan zona waktu MySQL (NOW()) dengan PHP,
            // supaya timer pengerjaan dan kode absen tidak meleset (server MySQL biasanya UTC).
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET SESSION sql_mode='', time_zone='" . (new DateTime('now'))->format('P') . "'",
        ]
    );
}
function q(string $sql, array $p = []): PDOStatement { $s = db()->prepare($sql); $s->execute($p); return $s; }
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function redirect(string $u): never { header("Location: $u"); exit; }
function flash(string $k, ?string $v = null): ?string {
    if ($v !== null) { $_SESSION['flash'][$k] = $v; return null; }
    $x = $_SESSION['flash'][$k] ?? null; unset($_SESSION['flash'][$k]); return $x;
}
function csrf_field(): string {
    $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}
function csrf_cek(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) { http_response_code(419); exit('Sesi tidak valid. Muat ulang halaman.'); }
}
function wajib_login(array $peran = []): array {
    if (empty($_SESSION['uid'])) redirect('login.php');
    $u = q('SELECT id,nama,peran,status,wajib_ganti,kelas FROM pengguna WHERE id=?', [$_SESSION['uid']])->fetch();
    if (!$u || $u['status'] !== 'aktif') { session_destroy(); redirect('login.php'); }
    if ($u['wajib_ganti'] === 'ya' && basename($_SERVER['SCRIPT_NAME']) !== 'ganti_password.php') redirect('ganti_password.php');
    if ($peran && !in_array($u['peran'], $peran, true)) { http_response_code(403); exit('Akses ditolak.'); }
    return $u;
}
function password_sementara(int $n = 8): string {
    $a = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789'; $s = '';
    for ($i = 0; $i < $n; $i++) $s .= $a[random_int(0, strlen($a) - 1)];
    return $s;
}
function hash_sandi(string $s): string { return password_hash($s, PASSWORD_DEFAULT); }
