<?php
// Registrasi peserta didik: pilih sekolah & kelas langsung via dropdown dari database.
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
set_root_depth();

if (current_user()) {
    redirect('index.php');
}

$error = '';
$errorField = '';
$ok    = '';

// Master data sekolah & kelas untuk dropdown dinamis
$schools = db()->query('SELECT id, nama, kode FROM sekolah ORDER BY nama')->fetchAll();
$classes = db()->query('SELECT id, id_sekolah, kode, nama, tingkat FROM kelas ORDER BY tingkat, nama')->fetchAll();

$selectedSchool = isset($_POST['sekolah_id']) ? (int) $_POST['sekolah_id'] : (count($schools) === 1 ? (int) $schools[0]['id'] : 0);
$selectedClass  = isset($_POST['kelas_id']) ? (int) $_POST['kelas_id'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $nama     = trim($_POST['nama'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $pass     = $_POST['password'] ?? '';
    $pass2    = $_POST['password2'] ?? '';
    $schoolId = (int) ($_POST['sekolah_id'] ?? 0);
    $classId  = (int) ($_POST['kelas_id'] ?? 0);

    if ($nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Nama dan alamat email wajib valid.';
        $errorField = $nama === '' ? 'nama' : 'email';
    } elseif (strlen($pass) < 6) {
        $error = 'Kata sandi minimal 6 karakter.';
        $errorField = 'password';
    } elseif ($pass !== $pass2) {
        $error = 'Konfirmasi kata sandi tidak cocok.';
        $errorField = 'password2';
    } elseif ($schoolId <= 0) {
        $error = 'Pilih sekolah tempat Anda belajar.';
        $errorField = 'sekolah_id';
    } elseif ($classId <= 0) {
        $error = 'Pilih kelas Anda.';
        $errorField = 'kelas_id';
    } else {
        // Validasi kelas terdaftar pada sekolah terpilih
        $stC = db()->prepare('SELECT id FROM kelas WHERE id = ? AND id_sekolah = ? LIMIT 1');
        $stC->execute([$classId, $schoolId]);
        if (!$stC->fetchColumn()) {
            $error = 'Kelas yang dipilih tidak sesuai dengan sekolah yang dipilih.';
            $errorField = 'kelas_id';
        } else {
            try {
                $kode = next_kode('siswa');
                $ins = db()->prepare(
                    "INSERT INTO pengguna (kode, nama, email, kata_sandi, peran, id_sekolah, id_kelas, status)
                     VALUES (?, ?, ?, ?, 'siswa', ?, ?, 'Aktif')"
                );
                $ins->execute([$kode, $nama, $email, password_hash($pass, PASSWORD_DEFAULT), $schoolId, $classId]);
                $ok = 'Registrasi berhasil dengan ID <strong>' . e($kode) . '</strong>. Silakan <a href="index.php" style="font-weight:700;text-decoration:underline">Masuk</a>.';
            } catch (PDOException $e) {
                $error = 'Email sudah terdaftar. Gunakan email lain.';
                $errorField = 'email';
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
                    <label for="sekolah_id">Sekolah</label>
                    <select id="sekolah_id" name="sekolah_id" required class="<?= $errorField === 'sekolah_id' ? 'input-error' : '' ?>">
                        <option value="">Pilih Sekolah</option>
                        <?php foreach ($schools as $s): ?>
                            <option value="<?= (int) $s['id'] ?>" <?= $selectedSchool === (int) $s['id'] ? 'selected' : '' ?>>
                                <?= e($s['nama']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="kelas_id">Kelas</label>
                    <select id="kelas_id" name="kelas_id" required class="<?= $errorField === 'kelas_id' ? 'input-error' : '' ?>">
                        <option value="">Pilih Kelas</option>
                        <?php foreach ($classes as $c): ?>
                            <option value="<?= (int) $c['id'] ?>" data-sekolah="<?= (int) $c['id_sekolah'] ?>" <?= $selectedClass === (int) $c['id'] ? 'selected' : '' ?>>
                                <?= e($c['nama']) ?><?= $c['tingkat'] ? ' (' . e($c['tingkat']) . ')' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <?php if ($error): ?>
                <div class="auth-error" role="alert">
                    <svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <span><?= e($error) ?></span>
                </div>
            <?php endif; ?>

            <button class="btn btn-block" type="submit" style="margin-top:1.2rem">Daftar</button>
        </form>
        <?php endif; ?>

        <p style="margin-top:1.1rem;text-align:center;font-size:.85rem">
            Sudah punya akun? <a href="index.php">Masuk</a>
        </p>
    </div>
</div>
<script>
(function() {
    var schoolSelect = document.getElementById('sekolah_id');
    var classSelect  = document.getElementById('kelas_id');
    if (!schoolSelect || !classSelect) return;

    var allOptions = Array.from(classSelect.querySelectorAll('option[data-sekolah]'));

    function updateClasses() {
        var sid = schoolSelect.value;
        var currentVal = classSelect.value;
        var hasSelected = false;

        allOptions.forEach(function(opt) {
            if (!sid || opt.getAttribute('data-sekolah') === sid) {
                opt.hidden = false;
                opt.disabled = false;
                if (opt.value === currentVal) hasSelected = true;
            } else {
                opt.hidden = true;
                opt.disabled = true;
            }
        });

        if (!hasSelected && classSelect.value !== '') {
            classSelect.value = '';
        }
    }

    schoolSelect.addEventListener('change', updateClasses);
    updateClasses();
})();
</script>
<script src="<?= e(asset_url('assets/js/app.js')) ?>"></script>
</body>
</html>
