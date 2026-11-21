<?php
// Data asesmen siswa + catatan tindak lanjut.
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
set_subfolder_depth();

$user = require_role('guru', 'admin', 'super_admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int) ($_POST['id'] ?? 0);
    $catatan = trim($_POST['catatan_guru'] ?? '');
    $tindak  = trim($_POST['tindak_lanjut'] ?? '');
    $scopeSql = $user['role'] === 'super_admin' ? '1=1' : 'school_id = :sid';
    $params = [':cat' => $catatan, ':tind' => $tindak, ':id' => $id];
    if ($user['role'] !== 'super_admin') { $params[':sid'] = $user['school_id']; }
    db()->prepare("UPDATE assessments SET catatan_guru = :cat, tindak_lanjut = :tind WHERE id = :id AND $scopeSql")
        ->execute($params);
    log_activity('assessment_followup', 'id=' . $id);
    flash('Catatan tindak lanjut disimpan.');
    redirect('guru/asesmen.php');
}

$scopeSql = $user['role'] === 'super_admin' ? '1=1' : 'a.school_id = :sid';
$params = $user['role'] === 'super_admin' ? [] : [':sid' => $user['school_id']];

$rows = db()->prepare(
    "SELECT a.*, u.nama, u.kode, c.nama AS kelas
     FROM assessments a
     JOIN users u ON u.id = a.user_id
     LEFT JOIN classes c ON c.id = u.class_id
     WHERE $scopeSql
     ORDER BY a.dibuat DESC LIMIT 100"
);
$rows->execute($params);
$rows = $rows->fetchAll();

$editId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;

layout_head('guru-asesmen', $user, 'Respon & Data Siswa');
?>
<div class="card">
    <h2>Data Asesmen Siswa</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Tanggal</th><th>Siswa</th><th>Kelas</th><th>Rata</th><th>Level</th><th>Status Layanan</th><th>Catatan</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r):
                $notePreview = trim((string) ($r['catatan_guru'] ?? ''));
                $planPreview = trim((string) ($r['tindak_lanjut'] ?? ''));
                $hasNote     = $notePreview !== '' || $planPreview !== '';
                $summaryText = $notePreview !== '' ? $notePreview : $planPreview;
                $isActive    = $editId === (int) $r['id'];
            ?>
                <tr class="<?= $isActive ? 'row-active' : '' ?>">
                    <td><?= e($r['dibuat']) ?></td>
                    <td><?= e($r['nama']) ?> <small style="color:var(--teks-soft)">(<?= e($r['kode']) ?>)</small></td>
                    <td><?= e($r['kelas'] ?? '-') ?></td>
                    <td><?= e((string) $r['average_score']) ?></td>
                    <td><span class="badge <?= $r['overall_level'] === 'Tinggi' ? 'badge-high' : ($r['overall_level'] === 'Sedang' ? 'badge-mid' : 'badge-low') ?>"><?= e($r['overall_level']) ?></span></td>
                    <td><?= e($r['status_layanan']) ?></td>
                    <td style="max-width:200px">
                        <?php if ($hasNote): ?>
                            <span title="<?= e($summaryText) ?>"><?= e(mb_strlen($summaryText) > 36 ? mb_substr($summaryText, 0, 36) . '...' : $summaryText) ?></span>
                        <?php else: ?>
                            <span style="color:var(--teks-soft)">Belum ada</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a class="btn <?= $isActive ? '' : 'btn-ghost' ?> btn-sm" href="asesmen.php?edit=<?= (int) $r['id'] ?>#catatan-box">
                            <?= $hasNote ? 'Edit Catatan' : 'Tulis Catatan' ?>
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows) echo empty_row(8, "Belum ada data asesmen."); ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($editId):
    $scopeSql = $user['role'] === 'super_admin' ? '1=1' : 'a.school_id = :sid';
    $params = [':id' => $editId];
    if ($user['role'] !== 'super_admin') { $params[':sid'] = $user['school_id']; }
    $ed = db()->prepare(
        "SELECT a.*, u.nama, u.kode, c.nama AS kelas
         FROM assessments a
         JOIN users u ON u.id = a.user_id
         LEFT JOIN classes c ON c.id = u.class_id
         WHERE a.id = :id AND $scopeSql"
    );
    $ed->execute($params);
    $rec = $ed->fetch();
    if ($rec): ?>
<div class="card" id="catatan-box">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:.6rem;flex-wrap:wrap">
        <h2 style="margin:0">Catatan Tindak Lanjut: <?= e($rec['nama']) ?></h2>
        <a class="btn btn-ghost btn-sm" href="asesmen.php">Tutup</a>
    </div>
    <div class="catatan-meta">
        <span>Siswa: <strong><?= e($rec['nama']) ?> (<?= e($rec['kode']) ?>)</strong></span>
        <span>Kelas: <strong><?= e($rec['kelas'] ?? '-') ?></strong></span>
        <span>Tanggal Asesmen: <strong><?= e($rec['dibuat']) ?></strong></span>
        <span>Skor Rata-rata: <strong><?= e((string) $rec['average_score']) ?> / 4.00</strong></span>
        <span>Level: <strong class="badge <?= $rec['overall_level'] === 'Tinggi' ? 'badge-high' : ($rec['overall_level'] === 'Sedang' ? 'badge-mid' : 'badge-low') ?>"><?= e($rec['overall_level']) ?></strong></span>
    </div>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $rec['id'] ?>">
        <label>Catatan Guru BK</label>
        <textarea name="catatan_guru" placeholder="Tulis catatan observasi atau hasil diskusi..."><?= e($rec['catatan_guru'] ?? '') ?></textarea>
        <label>Rencana Tindak Lanjut</label>
        <textarea name="tindak_lanjut" placeholder="Tulis rencana pendampingan atau layanan lanjutan..."><?= e($rec['tindak_lanjut'] ?? '') ?></textarea>
        <button class="btn" type="submit" style="margin-top:.8rem">Simpan Catatan</button>
    </form>
</div>
<?php endif; endif; ?>
<?php layout_foot(); ?>
