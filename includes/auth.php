<?php
// Sesi, otorisasi per-role, scope multi-tenant, CSRF, log aktivitas, helper output.
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => $https,
    ]);
    session_start();
}

/* ---------- Output escaping ---------- */
function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/* ---------- Sesi & user ---------- */
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function login_session(array $u): void
{
    session_regenerate_id(true);
    $sid = isset($u['id_sekolah']) ? ($u['id_sekolah'] !== null ? (int) $u['id_sekolah'] : null) : (isset($u['school_id']) && $u['school_id'] !== null ? (int) $u['school_id'] : null);
    $cid = isset($u['id_kelas']) ? ($u['id_kelas'] !== null ? (int) $u['id_kelas'] : null) : (isset($u['class_id']) && $u['class_id'] !== null ? (int) $u['class_id'] : null);
    $role = $u['peran'] ?? $u['role'] ?? 'siswa';
    $_SESSION['user'] = [
        'id'         => (int) $u['id'],
        'kode'       => $u['kode'],
        'nama'       => $u['nama'],
        'email'      => $u['email'],
        'role'       => $role,
        'peran'      => $role,
        'school_id'  => $sid,
        'id_sekolah' => $sid,
        'class_id'   => $cid,
        'id_kelas'   => $cid,
    ];
}

function require_login(): array
{
    $u = current_user();
    if (!$u) {
        header('Location: ' . base_url('index.php'));
        exit;
    }
    return $u;
}

function require_role(string ...$roles): array
{
    $u = require_login();
    if (!in_array($u['role'], $roles, true)) {
        http_response_code(403);
        exit('Akses ditolak.');
    }
    return $u;
}

/* ---------- URL helper (aman untuk subfolder hosting) ----------
 * Menghitung kedalaman dari path skrip (SCRIPT_NAME) terhadap root proyek,
 * bukan dari sesi, sehingga dua tab di kedalaman berbeda tidak saling menimpa.
 * Root proyek diasumsikan folder induk dari "includes/".
 */
function base_url(string $path = ''): string
{
    $script = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
    $dir = str_replace('\\', '/', dirname($script));
    $prefix = '';
    foreach (['/siswa', '/guru', '/admin'] as $k) {
        if (substr($dir, -strlen($k)) === $k) { $prefix = '../'; break; }
    }
    return $prefix . ltrim($path, '/');
}

function asset_url(string $path): string
{
    $rel  = ltrim($path, '/');
    $url  = base_url($rel);
    $file = dirname(__DIR__) . '/' . $rel;
    if (is_file($file)) {
        $v = @filemtime($file);
        if ($v !== false) {
            $url .= '?v=' . $v;
        }
    }
    return $url;
}

/* ---------- Kompatibilitas: fungsi lama kini no-op (base_url otomatis) ---------- */
function set_root_depth(): void { /* dipertahankan agar pemanggilan lama aman */ }
function set_subfolder_depth(): void { /* dipertahankan agar pemanggilan lama aman */ }

/* ---------- Scope multi-tenant ---------- */
// Mengembalikan [WHERE clause, params] sesuai role user.
function school_scope(array $u, string $alias = ''): array
{
    $p = $alias !== '' ? $alias . '.' : '';
    $role = $u['peran'] ?? $u['role'] ?? '';
    $sid = $u['id_sekolah'] ?? $u['school_id'] ?? null;
    if ($role === 'super_admin') {
        return ['1=1', []];
    }
    return ["{$p}id_sekolah = :scope_school", [':scope_school' => $sid]];
}

/* ---------- CSRF ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $t = $_POST['_csrf'] ?? '';
    if (!is_string($t) || !hash_equals($_SESSION['csrf'] ?? '', $t)) {
        http_response_code(419);
        exit('Token keamanan kedaluwarsa. Muat ulang halaman.');
    }
}

/* ---------- Log aktivitas ---------- */
function log_activity(string $action, string $detail = ''): void
{
    $u = current_user();
    try {
        db()->prepare(
            'INSERT INTO log_aktivitas (id_pengguna, id_sekolah, aksi, detail, ip) VALUES (?, ?, ?, ?, ?)'
        )->execute([
            $u['id'] ?? null,
            $u['id_sekolah'] ?? $u['school_id'] ?? null,
            $action,
            mb_substr($detail, 0, 255),
            $_SERVER['REMOTE_ADDR'] ?? '',
        ]);
    } catch (Throwable $e) {
        // log non-fatal
    }
}

/* ---------- Flash message ---------- */
function flash(string $msg, string $type = 'ok'): void
{
    $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
}

function take_flash(): ?array
{
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

/* ---------- Redirect ---------- */
function redirect(string $path): void
{
    header('Location: ' . base_url($path));
    exit;
}

/* ---------- Generate kode akun ---------- */
function next_kode(string $role): string{
    $prefixes = ['siswa' => 'S', 'guru' => 'G', 'admin' => 'A', 'super_admin' => 'SA'];
    $prefix = $prefixes[$role] ?? 'X';
    $st = db()->prepare("SELECT kode FROM pengguna WHERE peran = ? AND kode REGEXP '^[A-Z]+-[0-9]+$' ORDER BY CAST(SUBSTRING_INDEX(kode, '-', -1) AS UNSIGNED) DESC LIMIT 1");
    $st->execute([$role]);
    $last = $st->fetchColumn();
    $n = 1;
    if ($last && preg_match('/-(\d+)$/', $last, $m)) {
        $n = (int) $m[1] + 1;
    }
    return sprintf('%s-%03d', $prefix, $n);
}
