<?php
// Notifikasi / pengumuman (CRUD).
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

    if ($action === 'create') {
        $title = trim($_POST['title'] ?? '');
        $msg = trim($_POST['message'] ?? '');
        $target = $_POST['target_role'] ?? 'semua';
        $prio = $_POST['priority'] ?? 'Informasi';
        $targetSchool = $isSuper && isset($_POST['school_id']) && $_POST['school_id'] !== '' ? (int) $_POST['school_id'] : $sid;
        if ($title === '' || $msg === '') {
            flash('Judul dan pesan wajib diisi.', 'error');
        } else {
            db()->prepare('INSERT INTO notifikasi (id_sekolah, judul, pesan, target_peran, prioritas, aktif, dibuat_oleh) VALUES (?, ?, ?, ?, ?, 1, ?)')
                ->execute([$targetSchool, $title, $msg, $target, $prio, $user['nama']]);
            log_activity('notif_create', $title);
            flash('Notifikasi diterbitkan.');
        }
        redirect('admin/notifikasi.php');
    }

    if ($action === 'toggle') {
        $id = (int) ($_POST['id'] ?? 0);
        $scopeSql = $isSuper ? '1=1' : 'id_sekolah = :sid';
        $params = [':id' => $id];
        if (!$isSuper) { $params[':sid'] = $sid; }
        db()->prepare("UPDATE notifikasi SET aktif = 1 - aktif WHERE id=:id AND $scopeSql")->execute($params);
        redirect('admin/notifikasi.php');
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $scopeSql = $isSuper ? '1=1' : 'id_sekolah = :sid';
        $params = [':id' => $id];
        if (!$isSuper) { $params[':sid'] = $sid; }
        db()->prepare("DELETE FROM notifikasi WHERE id=:id AND $scopeSql")->execute($params);
        log_activity('notif_delete', 'id=' . $id);
        flash('Notifikasi dihapus.');
        redirect('admin/notifikasi.php');
    }
}

$rows = db()->prepare("SELECT id, id_sekolah, judul, judul AS title, pesan, pesan AS message, target_peran, target_peran AS target_role, prioritas, prioritas AS priority, aktif, aktif AS active, dibuat_oleh, dibuat_oleh AS created_by, dibuat FROM notifikasi WHERE " . ($isSuper ? '1=1' : 'id_sekolah = :sid') . " ORDER BY dibuat DESC");
$rows->execute($isSuper ? [] : [':sid' => $sid]);
$rows = $rows->fetchAll();

$schools = [];
if ($isSuper) { $schools = db()->query('SELECT id, nama FROM sekolah ORDER BY nama')->fetchAll(); }

layout_head('admin-notifications', $user, 'Pengumuman & Notifikasi');
?>
<div class="card">
    <h2>Terbitkan Notifikasi</h2>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <label>Judul</label>
        <input name="title" required>
        <label>Pesan</label>
        <textarea name="message" required></textarea>
        <div class="grid grid-3">
            <div>
                <label>Target Role</label>
                <select name="target_role">
                    <option value="semua">Semua</option><option value="siswa">Siswa</option>
                    <option value="guru">Guru</option><option value="admin">Admin</option>
                </select>
            </div>
            <div>
                <label>Prioritas</label>
                <select name="priority"><option>Informasi</option><option>Penting</option><option>Mendesak</option></select>
            </div>
            <?php if ($isSuper): ?>
            <div>
                <label>Sekolah</label>
                <select name="school_id"><option value="">Global</option><?php foreach ($schools as $s): ?><option value="<?= (int) $s['id'] ?>"><?= e($s['nama']) ?></option><?php endforeach; ?></select>
            </div>
            <?php endif; ?>
        </div>
        <button class="btn" type="submit" style="margin-top:.8rem">Terbitkan</button>
    </form>
</div>

<div class="card">
    <h2>Daftar Notifikasi</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Judul</th><th>Target</th><th>Prioritas</th><th>Status</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><strong><?= e($r['title']) ?></strong><br><small style="color:var(--teks-soft)"><?= e(mb_substr($r['message'], 0, 80)) ?>...</small></td>
                    <td><?= e($r['target_role']) ?></td>
                    <td><span class="badge <?= $r['priority'] === 'Mendesak' ? 'badge-high' : ($r['priority'] === 'Penting' ? 'badge-mid' : 'badge-info') ?>"><?= e($r['priority']) ?></span></td>
                    <td><span class="badge <?= $r['active'] ? 'badge-low' : 'badge-muted' ?>"><?= $r['active'] ? 'Aktif' : 'Nonaktif' ?></span></td>
                    <td>
                        <form method="post" style="display:inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                            <button class="btn btn-ghost btn-sm" type="submit"><?= $r['active'] ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                        </form>
                        <form method="post" style="display:inline" data-confirm="Hapus notifikasi?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                            <button class="btn btn-danger btn-sm" type="submit">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows) echo empty_row(5, "Belum ada notifikasi."); ?>
            </tbody>
        </table>
    </div>
</div>
<?php layout_foot(); ?>
