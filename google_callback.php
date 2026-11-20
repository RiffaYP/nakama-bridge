<?php
// Endpoint callback Google OAuth 2.0 untuk integrasi Google Sheets (Guru BK & Admin).
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/google_oauth.php';
set_root_depth();

$user = require_role('guru', 'admin', 'super_admin');
$defaultReturn = $user['role'] === 'guru' ? 'guru/sheets.php' : 'admin/sheets.php';

$saved = $_SESSION['google_oauth_state'] ?? null;
unset($_SESSION['google_oauth_state']);

$allowedReturns = ['guru/sheets.php', 'admin/sheets.php'];
$returnPath = (is_array($saved) && in_array($saved['return'] ?? '', $allowedReturns, true))
    ? $saved['return']
    : $defaultReturn;

if (!google_is_configured()) {
    flash('Integrasi Google belum dikonfigurasi pada server.', 'error');
    redirect($returnPath);
}

$incomingState = $_GET['state'] ?? '';
if (
    !is_array($saved)
    || !is_string($incomingState)
    || empty($saved['state'])
    || !hash_equals((string) $saved['state'], $incomingState)
    || (time() - (int) ($saved['ts'] ?? 0)) > 600
) {
    flash('Sesi otorisasi Google tidak valid atau kedaluwarsa. Silakan coba lagi.', 'error');
    redirect($returnPath);
}

if (!empty($_GET['error'])) {
    flash('Koneksi akun Google dibatalkan.', 'error');
    redirect($returnPath);
}

$code = trim((string) ($_GET['code'] ?? ''));
if ($code === '') {
    flash('Kode otorisasi Google tidak diterima.', 'error');
    redirect($returnPath);
}

$tok = google_exchange_code($code);
if (!$tok['ok']) {
    flash($tok['error'], 'error');
    redirect($returnPath);
}

$email = google_fetch_email($tok['access_token']);
$_SESSION['google_sheets_auth'] = [
    'access_token' => $tok['access_token'],
    'expires_at'   => time() + $tok['expires_in'],
    'email'        => $email,
];
log_activity('google_oauth_connect', $email ?: 'connected');
flash('Akun Google berhasil terhubung' . ($email ? ' (' . $email . ')' : '') . '. Anda kini dapat mengekspor langsung ke Google Sheets.');
redirect($returnPath);
