<?php
// Registrasi peserta didik: wajib kode sekolah + kode kelas valid.
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
set_root_depth();

if (current_user()) {
    redirect('index.php');
}

$error = '';
$ok    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $nama   = trim($_POST['nama'] ?? '');
    $email  = trim($_POST['email'] ?? '');
    $pass   = $_POST['password'] ?? '';
    $pass2  = $_POST['password2'] ?? '';
    $kSek   = trim($_POST['kode_sekolah'] ?? '');
    $kKls   = trim($_POST['kode_kelas'] ?? '');

    if ($nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Nama dan email wajib valid.';
    } elseif (strlen($pass) < 6) {
        $error = 'Kata sandi minimal 6 karakter.';
    } elseif ($pass !== $pass2) {
        $error = 'Konfirmasi kata sandi tidak cocok.';
    } else {
        // Validasi kode sekolah + kelas berpasangan
        $st = db()->prepare(
            'SELECT c.id AS class_id, c.school_id FROM classes c
             JOIN schools s ON s.id = c.school_id
             WHERE s.kode = ? AND c.kode = ? LIMIT 1'
        );
        $st->execute([$kSek, $kKls]);
        $row = $st->fetch();
        if (!$row) {
            $error = 'Kode sekolah atau kode kelas tidak valid. Hubungi guru BK Anda.';
        } else {
            try {
                $kode = next_kode('siswa');
                $ins = db()->prepare(
                    "INSERT INTO users (kode, nama, email, password, role, school_id, class_id, status)
                     VALUES (?, ?, ?, ?, 'siswa', ?, ?, 'Aktif')"
                );
                $ins->execute([$kode, $nama, $email, password_hash($pass, PASSWORD_DEFAULT), $row['school_id'], $row['class_id']]);
                $ok = 'Registrasi berhasil dengan ID <strong>' . e($kode) . '</strong>. Silakan masuk.';
            } catch (PDOException $e) {
                $error = 'Email sudah terdaftar. Gunakan email lain.';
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
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="auth-wrap">
    <div class="auth-card">
        <div class="brand-big">
            <span class="logo">NB</span>
            <h1>Daftar Akun</h1>
            <p style="color:var(--teks-soft);font-size:.85rem">Peserta Didik</p>
        </div>

        <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
        <?php if ($ok): ?><div class="alert alert-ok"><?= $ok ?></div><?php endif; ?>

        <?php if (!$ok): ?>
        <form method="post">
            <?= csrf_field() ?>
            <label for="nama">Nama Lengkap</label>
            <input id="nama" name="nama" required value="<?= e($_POST['nama'] ?? '') ?>">

            <label for="email">Email</label>
            <input id="email" type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>">

            <label for="password">Kata Sandi</label>
            <div class="input-pass">
                <input id="password" type="password" name="password" minlength="6" required placeholder="Minimal 6 karakter">
                <button type="button" class="pass-toggle">Lihat</button>
            </div>

            <label for="password2">Ulangi Kata Sandi</label>
            <div class="input-pass">
                <input id="password2" type="password" name="password2" minlength="6" required>
                <button type="button" class="pass-toggle">Lihat</button>
            </div>

            <div class="grid grid-2">
                <div>
                    <label for="kode_sekolah">Kode Sekolah</label>
                    <input id="kode_sekolah" name="kode_sekolah" required placeholder="mis. NKB-001" value="<?= e($_POST['kode_sekolah'] ?? '') ?>">
                </div>
                <div>
                    <label for="kode_kelas">Kode Kelas</label>
                    <input id="kode_kelas" name="kode_kelas" required placeholder="mis. K11A" value="<?= e($_POST['kode_kelas'] ?? '') ?>">
                </div>
            </div>

            <button class="btn btn-block" type="submit" style="margin-top:1.2rem">Daftar</button>
        </form>
        <?php endif; ?>

        <p style="margin-top:1rem;text-align:center;font-size:.85rem">
            Sudah punya akun? <a href="index.php">Masuk</a>
        </p>
    </div>
</div>
<script src="assets/js/app.js"></script>
</body>
</html>
