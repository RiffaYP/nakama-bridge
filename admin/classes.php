<?php
// Jumlah Kelas (CRUD). Admin: sekolah sendiri; Super Admin: pilih sekolah.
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
    $targetSchool = $isSuper && isset($_POST['school_id']) ? (int) $_POST['school_id'] : $sid;

    if ($action === 'create') {
        $kode = strtoupper(trim($_POST['kode'] ?? ''));
        $nama = trim($_POST['nama'] ?? '');
        $tingkat = trim($_POST['tingkat'] ?? '');
        $wali = trim($_POST['wali_kelas'] ?? '');
        $kap = max(1, (int) ($_POST['kapasitas'] ?? 36));
        if ($kode === '' || $nama === '' || !$targetSchool) {
            flash('Kode dan nama kelas wajib diisi.', 'error');
        } else {
            try {
                db()->prepare('INSERT INTO kelas (id_sekolah, kode, nama, tingkat, wali_kelas, kapasitas) VALUES (?, ?, ?, ?, ?, ?)')
                    ->execute([$targetSchool, $kode, $nama, $tingkat, $wali, $kap]);
                log_activity('class_create', $kode);
                flash('Kelas ditambahkan.');
            } catch (PDOException $e) {
                flash('Kode kelas sudah dipakai di sekolah ini.', 'error');
            }
        }
        redirect('admin/classes.php');
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $scopeSql = $isSuper ? '1=1' : 'id_sekolah = :sid';
        $params = [':id' => $id];
        if (!$isSuper) { $params[':sid'] = $sid; }
        db()->prepare("DELETE FROM kelas WHERE id=:id AND $scopeSql")->execute($params);
        log_activity('class_delete', 'id=' . $id);
        flash('Kelas dihapus.');
        redirect('admin/classes.php');
    }
}

$rows = db()->prepare(
    "SELECT c.*, s.nama AS sekolah,
       (SELECT COUNT(*) FROM pengguna u WHERE u.id_kelas = c.id) jml_siswa
     FROM kelas c JOIN sekolah s ON s.id = c.id_sekolah
     WHERE " . ($isSuper ? '1=1' : 'c.id_sekolah = :sid') . "
     ORDER BY s.nama, c.nama"
);
$rows->execute($isSuper ? [] : [':sid' => $sid]);
$rows = $rows->fetchAll();

$schools = [];
if ($isSuper) { $schools = db()->query('SELECT id, nama FROM sekolah ORDER BY nama')->fetchAll(); }

layout_head('admin-classes', $user, 'Jumlah Kelas');
?>
<div class="card">
    <h2>Tambah Kelas</h2>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <?php if ($isSuper): ?>
            <label>Sekolah</label>
            <select name="school_id" required><option value="">Pilih sekolah</option><?php foreach ($schools as $s): ?><option value="<?= (int) $s['id'] ?>"><?= e($s['nama']) ?></option><?php endforeach; ?></select>
        <?php endif; ?>
        <div class="grid grid-3">
            <div><label>Kode Kelas</label><input name="kode" required placeholder="mis. K11A"></div>
            <div><label>Nama Kelas</label><input name="nama" required placeholder="mis. KELAS-11A"></div>
            <div><label>Tingkat</label><input name="tingkat" placeholder="mis. Kelas XI"></div>
        </div>
        <div class="grid grid-2">
            <div><label>Wali Kelas</label><input name="wali_kelas"></div>
            <div><label>Kapasitas</label><input type="number" name="kapasitas" value="36" min="1"></div>
        </div>
        <button class="btn" type="submit" style="margin-top:.8rem">Simpan Kelas</button>
    </form>
</div>

<div class="card">
    <h2>Daftar Kelas</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Kode</th><th>Nama</th><th>Tingkat</th><th>Wali</th><th>Siswa</th><?php if ($isSuper): ?><th>Sekolah</th><?php endif; ?><th></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><strong><?= e($r['kode']) ?></strong></td>
                    <td><?= e($r['nama']) ?></td>
                    <td><?= e($r['tingkat']) ?></td>
                    <td><?= e($r['wali_kelas']) ?></td>
                    <td><?= (int) $r['jml_siswa'] ?> / <?= (int) $r['kapasitas'] ?></td>
                    <?php if ($isSuper): ?><td><?= e($r['sekolah']) ?></td><?php endif; ?>
                    <td>
                        <form method="post" style="display:inline" data-confirm="Hapus kelas ini?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                            <button class="btn btn-danger btn-sm" type="submit">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows) echo empty_row($isSuper ? 7 : 6, "Belum ada kelas."); ?>
            </tbody>
        </table>
    </div>
</div>
<?php layout_foot(); ?>
