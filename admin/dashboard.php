<?php
// Manajemen Pengguna (Admin Sekolah: sekolah sendiri; Super Admin: semua).
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
set_subfolder_depth();

$user = require_role('admin', 'super_admin');
$sid = $user['id_sekolah'] ?? $user['school_id'];
$isSuper = ($user['peran'] ?? $user['role']) === 'super_admin';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    // Batas sekolah: admin terbatas pada sekolahnya.
    $rawSchool = $isSuper && isset($_POST['school_id']) && $_POST['school_id'] !== '' ? (int) $_POST['school_id'] : $sid;
    $targetSchool = ($rawSchool && $rawSchool > 0) ? $rawSchool : null;

    if ($action === 'create') {
        $nama = trim($_POST['nama'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $role = $_POST['role'] ?? 'siswa';
        $pass = $_POST['password'] ?? '';
        $classId = !empty($_POST['class_id']) ? (int) $_POST['class_id'] : null;
        $nip = trim($_POST['nip'] ?? '');

        if ($isSuper && in_array($role, ['admin','super_admin'], true)) {
            $targetSchool = $role === 'super_admin' ? null : $targetSchool;
        }
        $allowedRoles = $isSuper ? ['siswa','guru','admin','super_admin'] : ['siswa','guru'];

        if ($nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 6) {
            flash('Data tidak valid (sandi min 6 karakter).', 'error');
        } elseif (!in_array($role, $allowedRoles, true)) {
            flash('Role tidak diizinkan.', 'error');
        } else {
            try {
                $kode = next_kode($role);
                $roleForSchool = $role;
                db()->prepare(
                    'INSERT INTO pengguna (kode, nama, email, kata_sandi, peran, id_sekolah, id_kelas, nip, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, "Aktif")'
                )->execute([$kode, $nama, $email, password_hash($pass, PASSWORD_DEFAULT), $roleForSchool, $targetSchool, $classId, $nip]);
                log_activity('user_create', $email . ' role=' . $role);
                flash('Pengguna dibuat: ' . $kode);
            } catch (PDOException $e) {
                flash('Email sudah terdaftar.', 'error');
            }
        }
        redirect('admin/dashboard.php');
    }

    if ($action === 'toggle') {
        $id = (int) ($_POST['id'] ?? 0);
        $scopeSql = $isSuper ? '1=1' : 'id_sekolah = :sid';
        $params = [':id' => $id];
        if (!$isSuper) { $params[':sid'] = $sid; }
        db()->prepare("UPDATE pengguna SET status = IF(status='Aktif','Nonaktif','Aktif') WHERE id=:id AND $scopeSql AND id <> :self")
            ->execute($params + [':self' => $user['id']]);
        log_activity('user_toggle', 'id=' . $id);
        flash('Status pengguna diperbarui.');
        redirect('admin/dashboard.php');
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id === $user['id']) { flash('Tidak bisa menghapus akun sendiri.', 'error'); redirect('admin/dashboard.php'); }
        $scopeSql = $isSuper ? '1=1' : 'id_sekolah = :sid';
        $params = [':id' => $id];
        if (!$isSuper) { $params[':sid'] = $sid; }
        db()->prepare("DELETE FROM pengguna WHERE id=:id AND $scopeSql")->execute($params);
        log_activity('user_delete', 'id=' . $id);
        flash('Pengguna dihapus.');
        redirect('admin/dashboard.php');
    }
}

// Filter daftar
$filterRole = $_GET['role'] ?? '';
$q = trim($_GET['q'] ?? '');
$where = [];
$params = [];
if (!$isSuper) { $where[] = 'u.id_sekolah = :sid'; $params[':sid'] = $sid; }
if (in_array($filterRole, ['siswa','guru','admin','super_admin'], true)) { $where[] = 'u.peran = :role'; $params[':role'] = $filterRole; }
if ($q !== '') { $where[] = '(u.nama LIKE :q OR u.email LIKE :q OR u.kode LIKE :q)'; $params[':q'] = '%' . $q . '%'; }
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$rows = db()->prepare(
    "SELECT u.*, u.peran AS role, s.nama AS sekolah, c.nama AS kelas
     FROM pengguna u LEFT JOIN sekolah s ON s.id = u.id_sekolah LEFT JOIN kelas c ON c.id = u.id_kelas
     $whereSql ORDER BY u.peran, u.nama LIMIT 200"
);
$rows->execute($params);
$rows = $rows->fetchAll();

// Untuk form tambah: daftar kelas & sekolah
$classes = db()->prepare('SELECT * FROM kelas WHERE ' . ($isSuper ? '1=1' : 'id_sekolah = :sid') . ' ORDER BY nama');
$classes->execute($isSuper ? [] : [':sid' => $sid]);
$classes = $classes->fetchAll();

$schools = [];
if ($isSuper) { $schools = db()->query('SELECT id, nama FROM sekolah ORDER BY nama')->fetchAll(); }

$stat = db()->prepare("SELECT peran AS role, COUNT(*) c FROM pengguna WHERE " . ($isSuper ? '1=1' : 'id_sekolah = :sid') . " GROUP BY peran");
$stat->execute($isSuper ? [] : [':sid' => $sid]);
$stats = ['siswa'=>0,'guru'=>0,'admin'=>0,'super_admin'=>0];
foreach ($stat->fetchAll() as $s) { $stats[$s['role']] = (int) $s['c']; }

layout_head('admin-dashboard', $user, 'Manajemen Pengguna');
?>
<div class="grid grid-4">
    <div class="stat"><div class="num"><?= $stats['siswa'] ?></div><div class="lbl">Peserta Didik</div></div>
    <div class="stat"><div class="num"><?= $stats['guru'] ?></div><div class="lbl">Guru BK</div></div>
    <div class="stat"><div class="num"><?= $stats['admin'] + $stats['super_admin'] ?></div><div class="lbl">Admin</div></div>
    <div class="stat"><div class="num"><?= array_sum($stats) ?></div><div class="lbl">Total Akun</div></div>
</div>

<div class="card" style="margin-top:1.1rem">
    <h2>Tambah Pengguna</h2>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <div class="grid grid-3">
            <div><label>Nama</label><input name="nama" required></div>
            <div><label>Email</label><input type="email" name="email" required></div>
            <div>
                <label>Role</label>
                <select name="role">
                    <option value="siswa">Peserta Didik</option>
                    <option value="guru">Guru BK</option>
                    <?php if ($isSuper): ?><option value="admin">Admin Sekolah</option><option value="super_admin">Super Admin</option><?php endif; ?>
                </select>
            </div>
        </div>
        <div class="grid grid-3">
            <div><label>Kata Sandi</label><div class="input-pass"><input type="password" name="password" minlength="6" required autocomplete="new-password" placeholder="Minimal 6 karakter"><button type="button" class="pass-toggle" tabindex="-1" aria-label="Tampilkan kata sandi" aria-pressed="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg></button></div></div>
            <div>
                <label>Kelas (untuk siswa)</label>
                <select name="class_id"><option value="">Pilih kelas (opsional)</option><?php foreach ($classes as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['nama']) ?></option><?php endforeach; ?></select>
            </div>
            <div><label>NIP (untuk guru)</label><input name="nip"></div>
        </div>
        <?php if ($isSuper): ?>
            <label>Penempatan Sekolah</label>
            <select name="school_id"><option value="">Semua sekolah (khusus Super Admin)</option><?php foreach ($schools as $s): ?><option value="<?= (int) $s['id'] ?>"><?= e($s['nama']) ?></option><?php endforeach; ?></select>
        <?php endif; ?>
        <button class="btn" type="submit" style="margin-top:.8rem">Simpan Pengguna</button>
    </form>
</div>

<div class="card">
    <h2>Daftar Pengguna</h2>
    <form method="get" class="grid" style="grid-template-columns:2fr 1fr auto;gap:.5rem;margin-bottom:.8rem">
        <input name="q" value="<?= e($q) ?>" placeholder="Cari nama/email/ID...">
        <select name="role">
            <option value="">Semua Role</option>
            <?php foreach (['siswa'=>'Siswa','guru'=>'Guru','admin'=>'Admin','super_admin'=>'Super Admin'] as $rv=>$rl): ?>
                <option value="<?= $rv ?>" <?= $filterRole === $rv ? 'selected' : '' ?>><?= $rl ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn" type="submit">Cari</button>
    </form>
    <div class="table-wrap">
        <table>
            <thead><tr><th>ID</th><th>Nama</th><th>Email</th><th>Role</th><th>Kelas/Sekolah</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= e($r['kode']) ?></td>
                    <td><?= e($r['nama']) ?></td>
                    <td><?= e($r['email']) ?></td>
                    <td><span class="badge badge-muted"><?= e($r['role']) ?></span></td>
                    <td><?= e($r['kelas'] ?? $r['sekolah'] ?? '-') ?></td>
                    <td><span class="badge <?= $r['status'] === 'Aktif' ? 'badge-low' : 'badge-high' ?>"><?= e($r['status']) ?></span></td>
                    <td>
                        <?php if ((int) $r['id'] !== $user['id']): ?>
                        <form method="post" style="display:inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                            <button class="btn btn-ghost btn-sm" type="submit"><?= $r['status'] === 'Aktif' ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                        </form>
                        <form method="post" style="display:inline" data-confirm="Hapus pengguna ini?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                            <button class="btn btn-danger btn-sm" type="submit">Hapus</button>
                        </form>
                        <?php else: ?><small style="color:var(--teks-soft)">(Anda)</small><?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php layout_foot(); ?>
