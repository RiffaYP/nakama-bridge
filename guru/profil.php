<?php
// Profil Guru BK: nama tampilan, NIP, unit, email (untuk laporan).
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
set_subfolder_depth();

$user = require_role('guru', 'admin', 'super_admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? 'profil';

    if ($action === 'profil') {
        $nama = trim($_POST['nama'] ?? '');
        $nip  = trim($_POST['nip'] ?? '');
        $unit = trim($_POST['unit'] ?? '');
        $email = trim($_POST['email'] ?? '');
        if ($nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('Nama dan email wajib valid.', 'error');
        } else {
            try {
                db()->prepare('UPDATE pengguna SET nama=?, nip=?, unit=?, email=? WHERE id=?')
                    ->execute([$nama, $nip, $unit, $email, $user['id']]);
                $_SESSION['user']['nama'] = $nama;
                $_SESSION['user']['email'] = $email;
                log_activity('guru_profile_update');
                flash('Profil Guru BK diperbarui.');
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
            db()->prepare('UPDATE pengguna SET kata_sandi=? WHERE id=?')->execute([password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            log_activity('password_change');
            flash('Kata sandi diubah.');
        }
    }
    redirect('guru/profil.php');
}

$st = db()->prepare('SELECT u.*, s.nama AS sekolah FROM pengguna u LEFT JOIN sekolah s ON s.id=u.id_sekolah WHERE u.id=?');
$st->execute([$user['id']]);
$me = $st->fetch();

layout_head('guru-profil', $user, 'Profil Guru BK');
?>
<div class="grid grid-2">
    <div class="card">
        <h2>Identitas</h2>
        <table>
            <tr><td>ID</td><td><strong><?= e($me['kode']) ?></strong></td></tr>
            <tr><td>Sekolah</td><td><?= e($me['sekolah'] ?? '-') ?></td></tr>
            <tr><td>NIP</td><td><?= e($me['nip'] ?: 'Belum diatur') ?></td></tr>
            <tr><td>Unit</td><td><?= e($me['unit'] ?: '-') ?></td></tr>
        </table>
    </div>
    <div class="card">
        <h2>Sesuaikan Profil BK</h2>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="profil">
            <label>Nama Lengkap &amp; Gelar</label>
            <input name="nama" value="<?= e($me['nama']) ?>" required>
            <label>NIP</label>
            <input name="nip" value="<?= e($me['nip']) ?>" placeholder="NIP Guru BK">
            <label>Unit / Jabatan</label>
            <input name="unit" value="<?= e($me['unit']) ?>" placeholder="Unit Pelayanan BK">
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
