<?php
// Manajemen Sekolah (khusus Super Admin): CRUD sekolah + kode sekolah.
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
set_subfolder_depth();

$user = require_role('super_admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $nama = trim($_POST['nama'] ?? '');
        $kode = strtoupper(trim($_POST['kode'] ?? ''));
        if ($nama === '' || $kode === '') {
            flash('Nama dan kode sekolah wajib diisi.', 'error');
        } else {
            try {
                db()->prepare('INSERT INTO sekolah (nama, kode, alamat, telepon, email) VALUES (?, ?, ?, ?, ?)')
                    ->execute([$nama, $kode, trim($_POST['alamat'] ?? ''), trim($_POST['telepon'] ?? ''), trim($_POST['email'] ?? '')]);
                log_activity('school_create', $kode);
                flash('Sekolah ditambahkan.');
            } catch (PDOException $e) {
                flash('Kode sekolah sudah dipakai.', 'error');
            }
        }
        redirect('admin/schools.php');
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        db()->prepare('DELETE FROM sekolah WHERE id = ?')->execute([$id]);
        log_activity('school_delete', 'id=' . $id);
        flash('Sekolah dihapus (data terkait ikut terhapus).');
        redirect('admin/schools.php');
    }
}

$rows = db()->query(
    "SELECT s.*,
       (SELECT COUNT(*) FROM pengguna u WHERE u.id_sekolah = s.id AND u.peran='siswa') siswa,
       (SELECT COUNT(*) FROM kelas c WHERE c.id_sekolah = s.id) kelas
     FROM sekolah s ORDER BY s.nama"
)->fetchAll();

layout_head('admin-schools', $user, 'Manajemen Sekolah');
?>
<div class="card">
    <h2>Tambah Sekolah</h2>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <div class="grid grid-2">
            <div><label>Nama Sekolah</label><input name="nama" required></div>
            <div><label>Kode Sekolah</label><input name="kode" required placeholder="mis. NKB-002"></div>
        </div>
        <label>Alamat</label>
        <input name="alamat">
        <div class="grid grid-2">
            <div><label>Telepon</label><input name="telepon"></div>
            <div><label>Email</label><input name="email"></div>
        </div>
        <button class="btn" type="submit" style="margin-top:.8rem">Simpan Sekolah</button>
    </form>
</div>

<div class="card">
    <h2>Daftar Sekolah</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Kode</th><th>Nama</th><th>Kota/Alamat</th><th>Siswa</th><th>Kelas</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><strong><?= e($r['kode']) ?></strong></td>
                    <td><?= e($r['nama']) ?></td>
                    <td><?= e($r['alamat']) ?></td>
                    <td><?= (int) $r['siswa'] ?></td>
                    <td><?= (int) $r['kelas'] ?></td>
                    <td>
                        <form method="post" style="display:inline" data-confirm="Hapus sekolah beserta data terkait?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                            <button class="btn btn-danger btn-sm" type="submit">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php layout_foot(); ?>
