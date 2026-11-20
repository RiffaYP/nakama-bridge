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
$isPopup = is_array($saved) && !empty($saved['popup']);

function google_callback_finish(string $returnPath, bool $isPopup): void
{
    if (!$isPopup) {
        redirect($returnPath);
    }
    $target = base_url($returnPath);
    header('Content-Type: text/html; charset=UTF-8');
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Menyelesaikan Koneksi Google...</title>
    <style>body{font-family:system-ui,sans-serif;display:grid;place-items:center;min-height:100vh;margin:0;color:#0f2417;background:#f4f7f6}a{color:#0f5132;font-weight:600}</style>
</head>
<body>
<p>Menyelesaikan koneksi Google... <a href="<?= e($target) ?>">Lanjutkan</a></p>
<script>
(function () {
  var target = <?= json_encode($target, JSON_UNESCAPED_SLASHES) ?>;
  try {
    if (window.opener && !window.opener.closed) {
      window.opener.location.href = target;
      window.close();
      return;
    }
  } catch (e) {}
  window.location.replace(target);
})();
</script>
</body>
</html>
    <?php
    exit;
}

if (!google_is_configured()) {
    flash('Integrasi Google belum dikonfigurasi pada server.', 'error');
    google_callback_finish($returnPath, $isPopup);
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
    google_callback_finish($returnPath, $isPopup);
}

if (!empty($_GET['error'])) {
    flash('Koneksi akun Google dibatalkan.', 'error');
    google_callback_finish($returnPath, $isPopup);
}

$code = trim((string) ($_GET['code'] ?? ''));
if ($code === '') {
    flash('Kode otorisasi Google tidak diterima.', 'error');
    google_callback_finish($returnPath, $isPopup);
}

$tok = google_exchange_code($code);
if (!$tok['ok']) {
    flash($tok['error'], 'error');
    google_callback_finish($returnPath, $isPopup);
}

$email = google_fetch_email($tok['access_token']);
$_SESSION['google_sheets_auth'] = [
    'access_token' => $tok['access_token'],
    'expires_at'   => time() + $tok['expires_in'],
    'email'        => $email,
];
log_activity('google_oauth_connect', $email ?: 'connected');
flash('Akun Google berhasil terhubung' . ($email ? ' (' . $email . ')' : '') . '. Anda kini dapat mengekspor langsung ke Google Sheets.');
google_callback_finish($returnPath, $isPopup);
