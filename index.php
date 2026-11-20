<?php
// Halaman login (3 peran: siswa/guru/admin). Login pakai email/ID + sandi.
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
set_root_depth();

$roles = ['siswa' => 'Peserta Didik', 'guru' => 'Guru BK', 'admin' => 'Admin Pusat'];
$role  = $_POST['role'] ?? $_GET['role'] ?? 'siswa';
if (!isset($roles[$role])) $role = 'siswa';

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
                "SELECT * FROM users WHERE (email = ? OR kode = ?) AND status = 'Aktif' LIMIT 1"
            );
            $st->execute([$ident, strtoupper($ident)]);
            $u = $st->fetch();
            if ($u && password_verify($pass, $u['password'])) {
                // Tab pemilihan peran hanya untuk memvalidasi; role asli akun TIDAK ditimpa.
                $tabRole = $u['role'] === 'super_admin' ? 'admin' : $u['role'];
                if ($tabRole !== $role) {
                    $error = 'Akun ini terdaftar sebagai ' . e($roles[$tabRole] ?? $tabRole)
                           . ', bukan ' . e($roles[$role] ?? $role) . '. Pilih tab yang sesuai.';
                } else {
                    $_SESSION['login_try'] = ['count' => 0, 'first' => $now];
                    login_session($u);
                    db()->prepare('UPDATE users SET last_login = NOW() WHERE id = ?')->execute([$u['id']]);
                    log_activity('login', 'role=' . $u['role']);
                    redirect(dashboard_for($u['role']));
                }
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
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="auth-wrap">
    <div class="auth-card">
        <div class="brand-big">
            <span class="logo">NB</span>
            <h1>NAKAMA BRIDGE</h1>
            <p style="color:var(--teks-soft);font-size:.85rem">Sistem Informasi Layanan Bimbingan &amp; Konseling Sekolah</p>
        </div>

        <div class="auth-tabs" role="tablist">
            <?php foreach ($roles as $r => $lbl): ?>
                <a href="index.php?role=<?= e($r) ?>" class="auth-tab<?= $r === $role ? ' active' : '' ?>" role="tab" aria-selected="<?= $r === $role ? 'true' : 'false' ?>"><?= e($lbl) ?></a>
            <?php endforeach; ?>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" autocomplete="on">
            <?= csrf_field() ?>
            <input type="hidden" name="role" id="login_role" value="<?= e($role) ?>">

            <label for="ident">Email / ID Akun</label>
            <input id="ident" type="text" name="ident" required
                   data-ph-siswa="contoh: siswa@nakama.id atau S-001"
                   data-ph-guru="contoh: guru.bk@sekolah.sch.id"
                   data-ph-admin="contoh: admin@nakama.id"
                   placeholder="<?= e(['siswa' => 'contoh: siswa@nakama.id atau S-001', 'guru' => 'contoh: guru.bk@sekolah.sch.id', 'admin' => 'contoh: admin@nakama.id'][$role]) ?>"
                   value="<?= e($_POST['ident'] ?? '') ?>">

            <label for="password">Kata Sandi</label>
            <div class="input-pass">
                <input id="password" type="password" name="password" required placeholder="Kata sandi">
                <button type="button" class="pass-toggle">Lihat</button>
            </div>

            <button class="btn btn-block" type="submit" style="margin-top:1.2rem">Masuk</button>
        </form>

        <p style="margin-top:1rem;text-align:center;font-size:.85rem">
            Belum punya akun? <a href="register.php">Daftar sebagai Peserta Didik</a>
        </p>
    </div>
</div>
<script src="assets/js/app.js"></script>
</body>
</html>
