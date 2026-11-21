<?php
// Profil siswa: lihat identitas, ubah nama/email, ganti sandi.
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
set_subfolder_depth();

$user = require_role('siswa');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'profil') {
        $nama = trim($_POST['nama'] ?? '');
        $email = trim($_POST['email'] ?? '');
        if ($nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('Nama/email tidak valid.', 'error');
        } else {
            try {
                db()->prepare('UPDATE pengguna SET nama = ?, email = ? WHERE id = ?')->execute([$nama, $email, $user['id']]);
                $_SESSION['user']['nama'] = $nama;
                $_SESSION['user']['email'] = $email;
                log_activity('profile_update');
                flash('Profil diperbarui.');
            } catch (PDOException $e) {
                flash('Email sudah dipakai akun lain.', 'error');
            }
        }
    } elseif ($action === 'sandi') {
        $old = $_POST['old'] ?? '';
        $new = $_POST['new'] ?? '';
        $st = db()->prepare('SELECT kata_sandi FROM pengguna WHERE id = ?');
        $st->execute([$user['id']]);
        $hash = $st->fetchColumn();
        if (!password_verify($old, (string) $hash)) {
            flash('Kata sandi lama salah.', 'error');
        } elseif (strlen($new) < 6) {
            flash('Kata sandi baru minimal 6 karakter.', 'error');
        } else {
            db()->prepare('UPDATE pengguna SET kata_sandi = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            log_activity('password_change');
            flash('Kata sandi berhasil diubah.');
        }
    }
    redirect('siswa/profil.php');
}

// Data lengkap
$st = db()->prepare(
    'SELECT u.*, s.nama AS sekolah, s.kode AS kode_sekolah, c.nama AS kelas, c.kode AS kode_kelas
     FROM pengguna u LEFT JOIN sekolah s ON s.id = u.id_sekolah LEFT JOIN kelas c ON c.id = u.id_kelas
     WHERE u.id = ?'
);
$st->execute([$user['id']]);
$me = $st->fetch();

layout_head('profil', $user, 'Profil Akun');
?>
<div class="grid grid-2">
    <div class="card">
        <h2>Identitas</h2>
        <table>
            <tr><td>ID Pengguna</td><td><strong><?= e($me['kode']) ?></strong></td></tr>
            <tr><td>Sekolah</td><td><?= e($me['sekolah'] ?? '-') ?></td></tr>
            <tr><td>Kode Sekolah</td><td><?= e($me['kode_sekolah'] ?? '-') ?></td></tr>
            <tr><td>Kelas</td><td><?= e($me['kelas'] ?? '-') ?> (<?= e($me['kode_kelas'] ?? '-') ?>)</td></tr>
            <tr><td>Status</td><td><?= e($me['status']) ?></td></tr>
        </table>
    </div>

    <div class="card">
        <h2>Ubah Profil</h2>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="profil">
            <label>Nama Lengkap</label>
            <input name="nama" value="<?= e($me['nama']) ?>" required>
            <label>Email</label>
            <input type="email" name="email" value="<?= e($me['email']) ?>" required>
            <button class="btn" type="submit" style="margin-top:1rem">Simpan Profil</button>
        </form>
    </div>
</div>

<div class="card">
    <h2>Ganti Kata Sandi</h2>
    <form method="post" style="max-width:420px">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="sandi">
        <label>Kata Sandi Lama</label>
        <div class="input-pass"><input type="password" name="old" required autocomplete="current-password"><button type="button" class="pass-toggle" tabindex="-1" aria-label="Tampilkan kata sandi" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg></button></div>
        <label>Kata Sandi Baru</label>
        <div class="input-pass"><input type="password" name="new" minlength="6" required autocomplete="new-password" placeholder="Minimal 6 karakter"><button type="button" class="pass-toggle" tabindex="-1" aria-label="Tampilkan kata sandi" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg></button></div>
        <button class="btn" type="submit" style="margin-top:1rem">Ganti Sandi</button>
    </form>
</div>
<?php layout_foot(); ?>
