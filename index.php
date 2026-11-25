<?php
// Halaman login universal (Siswa, Guru BK, Admin). Routing otomatis berdasar peran.
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
set_root_depth();

if (current_user()) {
    redirect(dashboard_for(current_user()['role']));
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    // Rate-limit sederhana: maksimal 5 percobaan gagal per 5 menit (berbasis sesi).
    $now = time();
    $_SESSION['login_try'] = $_SESSION['login_try'] ?? ['count' => 0, 'first' => $now];
    if ($now - $_SESSION['login_try']['first'] > 300) {
        $_SESSION['login_try'] = ['count' => 0, 'first' => $now];
    }
    if ($_SESSION['login_try']['count'] >= 5) {
        $wait = 300 - ($now - $_SESSION['login_try']['first']);
        $error = 'Terlalu banyak percobaan. Coba lagi dalam ' . max(1, (int) ceil($wait / 60)) . ' menit.';
    } else {
        $ident = trim($_POST['ident'] ?? '');
        $pass  = $_POST['password'] ?? '';
        if ($ident === '' || $pass === '') {
            $error = 'Lengkapi identitas dan kata sandi.';
        } else {
            $st = db()->prepare(
                "SELECT * FROM pengguna WHERE (email = ? OR kode = ? OR (nip = ? AND nip <> '')) AND status = 'Aktif' LIMIT 1"
            );
            $st->execute([$ident, strtoupper($ident), $ident]);
            $u = $st->fetch();
            $storedPass = $u['kata_sandi'] ?? $u['password'] ?? '';
            $userRole   = $u['peran'] ?? $u['role'] ?? '';
            if ($u && password_verify($pass, $storedPass)) {
                $_SESSION['login_try'] = ['count' => 0, 'first' => $now];
                login_session($u);
                db()->prepare('UPDATE pengguna SET login_terakhir = NOW() WHERE id = ?')->execute([$u['id']]);
                log_activity('login', 'role=' . $userRole);
                redirect(dashboard_for($userRole));
            } else {
                $_SESSION['login_try']['count']++;
                $error = 'Identitas atau kata sandi salah, atau akun nonaktif.';
            }
        }
    }
}

function dashboard_for(string $role): string
{
    switch ($role) {
        case 'siswa': return 'siswa/dashboard.php';
        case 'guru': return 'guru/dashboard.php';
        default: return 'admin/dashboard.php';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - Nakama Bridge</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="<?= e(asset_url('assets/css/style.css')) ?>">
</head>
<body>
<div class="auth-wrap">
    <div class="auth-card">
        <div class="brand-big">
            <span class="logo">NB</span>
            <h1>NAKAMA BRIDGE</h1>
            <p style="color:var(--teks-soft);font-size:.85rem;margin-top:.35rem">Masuk ke akun Anda untuk melanjutkan</p>
        </div>

        <form method="post" autocomplete="on">
            <?= csrf_field() ?>

            <label for="ident">Email / ID Akun / NIP</label>
            <input id="ident" type="text" name="ident" required
                   class="<?= $error ? 'input-error' : '' ?>"
                   placeholder="Email, ID (mis. S-001), atau NIP"
                   value="<?= e($_POST['ident'] ?? '') ?>">

            <label for="password">Kata Sandi</label>
            <div class="input-pass">
                <input id="password" type="password" name="password" required autocomplete="current-password"
                       class="<?= $error ? 'input-error' : '' ?>" placeholder="Kata sandi">
                <button type="button" class="pass-toggle" tabindex="-1" aria-label="Tampilkan kata sandi" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg></button>
            </div>

            <?php if ($error): ?>
                <div class="auth-error" role="alert">
                    <svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <span><?= e($error) ?></span>
                </div>
            <?php endif; ?>

            <button class="btn btn-block" type="submit" style="margin-top:1.2rem">Masuk</button>
        </form>

        <p style="margin-top:1.1rem;text-align:center;font-size:.85rem">
            Belum punya akun? <a href="register.php">Daftar</a>
        </p>
    </div>
</div>
<script src="<?= e(asset_url('assets/js/app.js')) ?>"></script>
</body>
</html>
