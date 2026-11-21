<?php
// Registrasi peserta didik: wajib kode sekolah + kode kelas valid.
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
set_root_depth();

if (current_user()) {
    redirect('index.php');
}

$error = '';
$errorField = '';
$ok    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $nama   = trim($_POST['nama'] ?? '');
    $email  = trim($_POST['email'] ?? '');
    $pass   = $_POST['password'] ?? '';
    $pass2  = $_POST['password2'] ?? '';
    $kSek   = strtoupper(trim($_POST['kode_sekolah'] ?? ''));
    $kKls   = strtoupper(trim($_POST['kode_kelas'] ?? ''));

    if ($nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Nama dan alamat email wajib valid.';
        $errorField = $nama === '' ? 'nama' : 'email';
    } elseif (strlen($pass) < 6) {
        $error = 'Kata sandi minimal 6 karakter.';
        $errorField = 'password';
    } elseif ($pass !== $pass2) {
        $error = 'Konfirmasi kata sandi tidak cocok.';
        $errorField = 'password2';
    } else {
        // Validasi kode sekolah terlebih dahulu, lalu kode kelas pada sekolah tersebut
        $stS = db()->prepare('SELECT id, nama FROM sekolah WHERE UPPER(kode) = ? LIMIT 1');
        $stS->execute([$kSek]);
        $school = $stS->fetch();
        if (!$school) {
            $error = 'Kode sekolah "' . $kSek . '" tidak ditemukan. Pastikan kode sesuai dari pihak sekolah atau Admin.';
            $errorField = 'kode_sekolah';
        } else {
            $stC = db()->prepare('SELECT id FROM kelas WHERE id_sekolah = ? AND UPPER(kode) = ? LIMIT 1');
            $stC->execute([$school['id'], $kKls]);
            $classId = $stC->fetchColumn();
            if (!$classId) {
                $error = 'Kode kelas "' . $kKls . '" belum terdaftar di ' . $school['nama'] . '. Hubungi Admin Sekolah untuk memastikan atau menambahkan kode kelas.';
                $errorField = 'kode_kelas';
            } else {
                try {
                    $kode = next_kode('siswa');
                    $ins = db()->prepare(
                        "INSERT INTO pengguna (kode, nama, email, kata_sandi, peran, id_sekolah, id_kelas, status)
                         VALUES (?, ?, ?, ?, 'siswa', ?, ?, 'Aktif')"
                    );
                    $ins->execute([$kode, $nama, $email, password_hash($pass, PASSWORD_DEFAULT), $school['id'], $classId]);
                    $ok = 'Registrasi berhasil dengan ID <strong>' . e($kode) . '</strong>. Silakan masuk.';
                } catch (PDOException $e) {
                    $error = 'Email sudah terdaftar. Gunakan email lain.';
                    $errorField = 'email';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar - Nakama Bridge</title>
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
            <h1>Daftar Akun</h1>
            <p style="color:var(--teks-soft);font-size:.85rem">Peserta Didik</p>
        </div>

        <?php if ($ok): ?><div class="alert alert-ok"><?= $ok ?></div><?php endif; ?>

        <?php if (!$ok): ?>
        <form method="post">
            <?= csrf_field() ?>
            <label for="nama">Nama Lengkap</label>
            <input id="nama" name="nama" required autocomplete="name" value="<?= e($_POST['nama'] ?? '') ?>">

            <label for="email">Email</label>
            <input id="email" type="email" name="email" required autocomplete="email" value="<?= e($_POST['email'] ?? '') ?>">

            <label for="password">Kata Sandi</label>
            <div class="input-pass">
                <input id="password" type="password" name="password" minlength="6" required autocomplete="new-password" placeholder="Minimal 6 karakter">
                <button type="button" class="pass-toggle" tabindex="-1" aria-label="Tampilkan kata sandi" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg></button>
            </div>

            <label for="password2">Ulangi Kata Sandi</label>
            <div class="input-pass">
                <input id="password2" type="password" name="password2" minlength="6" required autocomplete="new-password" placeholder="Ulangi kata sandi">
                <button type="button" class="pass-toggle" tabindex="-1" aria-label="Tampilkan kata sandi" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg></button>
            </div>

            <div class="grid grid-2">
                <div>
                    <label for="kode_sekolah">Kode Sekolah</label>
                    <input id="kode_sekolah" name="kode_sekolah" required class="<?= $errorField === 'kode_sekolah' ? 'input-error' : '' ?>" placeholder="mis. NKB-001" value="<?= e($_POST['kode_sekolah'] ?? '') ?>">
                </div>
                <div>
                    <label for="kode_kelas">Kode Kelas</label>
                    <input id="kode_kelas" name="kode_kelas" required class="<?= $errorField === 'kode_kelas' ? 'input-error' : '' ?>" placeholder="mis. K11A" value="<?= e($_POST['kode_kelas'] ?? '') ?>">
                </div>
            </div>

            <?php if ($error): ?>
                <div class="auth-error" role="alert">
                    <svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <span><?= e($error) ?></span>
                </div>
            <?php endif; ?>

            <button class="btn btn-block" type="submit" style="margin-top:1.1rem">Daftar</button>
        </form>
        <?php endif; ?>

        <p style="margin-top:1rem;text-align:center;font-size:.85rem">
            Sudah punya akun? <a href="index.php">Masuk</a>
        </p>
    </div>
</div>
<script src="<?= e(asset_url('assets/js/app.js')) ?>"></script>
</body>
</html>
