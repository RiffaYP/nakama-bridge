<?php
// Integrasi Google OAuth 2.0 & Google Sheets API v4 (PHP 8+ native + cURL, tanpa Composer).
declare(strict_types=1);

if (is_file(__DIR__ . '/../config/google.php')) {
    require_once __DIR__ . '/../config/google.php';
}

function google_is_configured(): bool
{
    return defined('GOOGLE_CLIENT_ID')
        && defined('GOOGLE_CLIENT_SECRET')
        && trim((string) GOOGLE_CLIENT_ID) !== ''
        && trim((string) GOOGLE_CLIENT_SECRET) !== ''
        && function_exists('curl_init');
}

function google_redirect_uri(): string
{
    if (defined('GOOGLE_REDIRECT_URI') && trim((string) GOOGLE_REDIRECT_URI) !== '') {
        return trim((string) GOOGLE_REDIRECT_URI);
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $scheme = $https ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $dir    = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    $dir    = rtrim($dir, '/');
    foreach (['/guru', '/admin', '/siswa'] as $sub) {
        if (substr($dir, -strlen($sub)) === $sub) {
            $dir = substr($dir, 0, -strlen($sub));
            break;
        }
    }
    return $scheme . '://' . $host . $dir . '/google_callback.php';
}

function google_http_request(string $method, string $url, array $headers = [], ?string $body = null): array
{
    $ch = curl_init($url);
    $opts = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST  => strtoupper($method),
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_SSL_VERIFYPEER => true,
    ];
    if ($headers) {
        $opts[CURLOPT_HTTPHEADER] = $headers;
    }
    if ($body !== null) {
        $opts[CURLOPT_POSTFIELDS] = $body;
    }
    curl_setopt_array($ch, $opts);
    $raw    = curl_exec($ch);
    $err    = curl_error($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($raw === false) {
        return ['status' => 0, 'body' => null, 'raw' => '', 'error' => $err ?: 'Gagal terhubung ke server Google.'];
    }
    $decoded = json_decode((string) $raw, true);
    return [
        'status' => $status,
        'body'   => is_array($decoded) ? $decoded : null,
        'raw'    => (string) $raw,
        'error'  => '',
    ];
}

function google_sheets_auth_url(string $returnPath, bool $popup = false): string
{
    $allowed = ['guru/sheets.php', 'admin/sheets.php'];
    if (!in_array($returnPath, $allowed, true)) {
        $returnPath = 'guru/sheets.php';
    }
    $state = bin2hex(random_bytes(24));
    $_SESSION['google_oauth_state'] = [
        'state'  => $state,
        'return' => $returnPath,
        'popup'  => $popup,
        'ts'     => time(),
    ];

    $params = [
        'client_id'     => GOOGLE_CLIENT_ID,
        'redirect_uri'  => google_redirect_uri(),
        'response_type' => 'code',
        'scope'         => 'https://www.googleapis.com/auth/drive.file openid email',
        'state'         => $state,
        'access_type'   => 'online',
        'prompt'        => 'select_account',
    ];
    return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
}

function google_exchange_code(string $code): array
{
    $payload = http_build_query([
        'code'          => $code,
        'client_id'     => GOOGLE_CLIENT_ID,
        'client_secret' => GOOGLE_CLIENT_SECRET,
        'redirect_uri'  => google_redirect_uri(),
        'grant_type'    => 'authorization_code',
    ]);
    $res = google_http_request(
        'POST',
        'https://oauth2.googleapis.com/token',
        ['Content-Type: application/x-www-form-urlencoded'],
        $payload
    );
    if ($res['error'] !== '') {
        return ['ok' => false, 'error' => 'Koneksi ke Google gagal: ' . $res['error']];
    }
    if ($res['status'] !== 200 || empty($res['body']['access_token'])) {
        $msg = $res['body']['error_description'] ?? $res['body']['error'] ?? 'Token Google ditolak.';
        return ['ok' => false, 'error' => 'Otorisasi Google gagal: ' . $msg];
    }
    return [
        'ok'           => true,
        'access_token' => (string) $res['body']['access_token'],
        'expires_in'   => (int) ($res['body']['expires_in'] ?? 3600),
    ];
}

function google_fetch_email(string $accessToken): string
{
    $res = google_http_request(
        'GET',
        'https://openidconnect.googleapis.com/v1/userinfo',
        ['Authorization: Bearer ' . $accessToken]
    );
    if ($res['status'] === 200 && !empty($res['body']['email'])) {
        return (string) $res['body']['email'];
    }
    return '';
}

function google_sheets_token(): ?array
{
    $tok = $_SESSION['google_sheets_auth'] ?? null;
    if (!is_array($tok) || empty($tok['access_token']) || time() >= ((int) ($tok['expires_at'] ?? 0) - 30)) {
        unset($_SESSION['google_sheets_auth']);
        return null;
    }
    return $tok;
}

function google_sheets_disconnect(): void
{
    unset($_SESSION['google_sheets_auth'], $_SESSION['last_sheet_url'], $_SESSION['last_sheet_title']);
}

/**
 * Buat Google Spreadsheet baru & isi baris rekap asesmen lewat Google Sheets API v4.
 * Mengembalikan ['ok' => true, 'url' => ..., 'id' => ..., 'title' => ...] atau ['ok' => false, 'error' => ...].
 */
function google_create_spreadsheet(string $accessToken, string $title, array $rows): array
{
    $sheetTitle = 'Rekap Asesmen';
    $createBody = json_encode([
        'properties' => ['title' => $title],
        'sheets'     => [['properties' => ['title' => $sheetTitle]]],
    ], JSON_UNESCAPED_UNICODE);

    $res = google_http_request(
        'POST',
        'https://sheets.googleapis.com/v4/spreadsheets',
        [
            'Authorization: Bearer ' . $accessToken,
            'Content-Type: application/json; charset=UTF-8',
        ],
        (string) $createBody
    );

    if ($res['error'] !== '') {
        return ['ok' => false, 'error' => 'Gagal menghubungi Google Sheets API: ' . $res['error']];
    }
    if ($res['status'] === 401) {
        google_sheets_disconnect();
        return ['ok' => false, 'error' => 'Sesi Google telah berakhir. Silakan hubungkan ulang akun Google Anda.'];
    }
    if ($res['status'] < 200 || $res['status'] >= 300 || empty($res['body']['spreadsheetId'])) {
        $apiMsg = $res['body']['error']['message'] ?? 'Tidak dapat membuat spreadsheet.';
        return ['ok' => false, 'error' => 'Google Sheets API: ' . $apiMsg];
    }

    $sheetId  = (string) $res['body']['spreadsheetId'];
    $sheetUrl = (string) ($res['body']['spreadsheetUrl'] ?? ('https://docs.google.com/spreadsheets/d/' . $sheetId));

    $values = [['ID', 'Nama', 'Kelas', 'Skor Total', 'Rata-rata', 'Level', 'Status Layanan', 'Tanggal']];
    foreach ($rows as $r) {
        $values[] = [
            (string) ($r['kode'] ?? ''),
            (string) ($r['nama'] ?? ''),
            (string) ($r['kelas'] ?? '-'),
            (int) ($r['skor_total'] ?? $r['total_score'] ?? 0),
            (string) ($r['skor_rata'] ?? $r['average_score'] ?? '0'),
            (string) ($r['level_keseluruhan'] ?? $r['overall_level'] ?? ''),
            (string) ($r['status_layanan'] ?? ''),
            (string) ($r['dibuat'] ?? ''),
        ];
    }

    $range = rawurlencode("'{$sheetTitle}'!A1");
    $putRes = google_http_request(
        'PUT',
        "https://sheets.googleapis.com/v4/spreadsheets/{$sheetId}/values/{$range}?valueInputOption=USER_ENTERED",
        [
            'Authorization: Bearer ' . $accessToken,
            'Content-Type: application/json; charset=UTF-8',
        ],
        (string) json_encode(['values' => $values], JSON_UNESCAPED_UNICODE)
    );

    if ($putRes['status'] < 200 || $putRes['status'] >= 300) {
        $apiMsg = $putRes['body']['error']['message'] ?? 'Spreadsheet terbuat, tetapi pengisian data gagal.';
        return ['ok' => false, 'error' => 'Google Sheets API: ' . $apiMsg];
    }

    return ['ok' => true, 'id' => $sheetId, 'url' => $sheetUrl, 'title' => $title];
}
