<?php
// Jadwal konseling: verifikasi, jadwalkan, ubah status, catatan konselor.
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
set_subfolder_depth();

$user = require_role('guru', 'admin', 'super_admin');
$sid = $user['school_id'];

$STATUSES = ['Menunggu Verifikasi', 'Disetujui & Terjadwal', 'Sedang Berlangsung', 'Selesai', 'Ditolak'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int) ($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? '';
    $tgl = $_POST['jadwal_tanggal'] ?? '';
    $jam = trim($_POST['jadwal_jam'] ?? '');
    $cat = trim($_POST['catatan_konselor'] ?? '');
    if ($id && in_array($status, $STATUSES, true)) {
        $scopeSql = $user['role'] === 'super_admin' ? '1=1' : 'school_id = :sid';
        $params = [':status' => $status, ':tgl' => $tgl ?: null, ':jam' => $jam, ':cat' => $cat, ':id' => $id];
        if ($user['role'] !== 'super_admin') { $params[':sid'] = $sid; }
        db()->prepare("UPDATE counseling SET status=:status, jadwal_tanggal=:tgl, jadwal_jam=:jam, catatan_konselor=:cat WHERE id=:id AND $scopeSql")
            ->execute($params);
        log_activity('counseling_update', 'id=' . $id . ' status=' . $status);
        flash('Status konseling diperbarui.');
    }
    redirect('guru/konseling.php');
}

$scopeSql = $user['role'] === 'super_admin' ? '1=1' : 'c.school_id = :sid';
$params = $user['role'] === 'super_admin' ? [] : [':sid' => $sid];
$rows = db()->prepare(
    "SELECT c.*, u.nama, u.kode, cl.nama AS kelas
     FROM counseling c JOIN users u ON u.id = c.user_id
     LEFT JOIN classes cl ON cl.id = u.class_id
     WHERE $scopeSql ORDER BY FIELD(c.status,'Menunggu Verifikasi','Disetujui & Terjadwal','Sedang Berlangsung','Selesai','Ditolak'), c.dibuat DESC"
);
$rows->execute($params);
$rows = $rows->fetchAll();

$editId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;

layout_head('guru-konseling', $user, 'Jadwal Konseling');
?>
<div class="card">
    <h2>Permohonan Konseling</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Tanggal</th><th>Siswa</th><th>Topik</th><th>Urgensi</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= e($r['dibuat']) ?></td>
                    <td><?= e($r['nama']) ?> <small style="color:var(--teks-soft)">(<?= e($r['kelas'] ?? '-') ?>)</small></td>
                    <td><?= e($r['topik']) ?></td>
                    <td><span class="badge <?= str_contains($r['urgensi'], 'Mendesak') ? 'badge-high' : 'badge-muted' ?>"><?= e($r['urgensi']) ?></span></td>
                    <td><span class="badge <?= $r['status'] === 'Selesai' ? 'badge-low' : ($r['status'] === 'Ditolak' ? 'badge-high' : 'badge-info') ?>"><?= e($r['status']) ?></span></td>
                    <td><a class="btn btn-ghost btn-sm" href="konseling.php?edit=<?= (int) $r['id'] ?>">Kelola</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows) echo empty_row(6, "Belum ada permohonan konseling."); ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($editId):
    $scopeSql = $user['role'] === 'super_admin' ? '1=1' : 'c.school_id = :sid';
    $params = [':id' => $editId];
    if ($user['role'] !== 'super_admin') { $params[':sid'] = $sid; }
    $ed = db()->prepare("SELECT c.*, u.nama FROM counseling c JOIN users u ON u.id=c.user_id WHERE c.id=:id AND $scopeSql");
    $ed->execute($params);
    $rec = $ed->fetch();
    if ($rec): ?>
<div class="card">
    <h2>Kelola Konseling: <?= e($rec['nama']) ?></h2>
    <p style="color:var(--teks-soft);font-size:.85rem">Topik: <?= e($rec['topik']) ?> · Urgensi: <?= e($rec['urgensi']) ?></p>
    <?php if ($rec['catatan']): ?><p style="margin-top:.5rem;background:var(--hijau-50);padding:.6rem;border-radius:8px;font-size:.85rem">Keluhan siswa: <?= e($rec['catatan']) ?></p><?php endif; ?>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $rec['id'] ?>">
        <div class="grid grid-3">
            <div>
                <label>Status</label>
                <select name="status">
                    <?php foreach ($STATUSES as $s): ?><option <?= $s === $rec['status'] ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div><label>Tanggal Jadwal</label><input type="date" name="jadwal_tanggal" value="<?= e($rec['jadwal_tanggal'] ?? '') ?>"></div>
            <div><label>Jam</label><input name="jadwal_jam" value="<?= e($rec['jadwal_jam'] ?? '') ?>" placeholder="10.00 WIB"></div>
        </div>
        <label>Catatan Konselor (privat)</label>
        <textarea name="catatan_konselor"><?= e($rec['catatan_konselor'] ?? '') ?></textarea>
        <button class="btn" type="submit" style="margin-top:.8rem">Simpan &amp; Verifikasi</button>
    </form>
</div>
<?php endif; endif; ?>
<?php layout_foot(); ?>
