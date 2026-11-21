<?php
// Jadwal konseling: verifikasi, jadwalkan, ubah status, catatan konselor (modal + pagination).
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
set_subfolder_depth();

$user = require_role('guru', 'admin', 'super_admin');
$sid  = $user['id_sekolah'] ?? $user['school_id'];

$STATUSES = ['Menunggu Verifikasi', 'Disetujui & Terjadwal', 'Sedang Berlangsung', 'Selesai', 'Ditolak'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id      = (int) ($_POST['id'] ?? 0);
    $status  = $_POST['status'] ?? '';
    $tgl     = $_POST['jadwal_tanggal'] ?? '';
    $jam     = trim($_POST['jadwal_jam'] ?? '');
    $cat     = trim($_POST['catatan_konselor'] ?? '');
    $retPage = max(1, (int) ($_POST['page'] ?? 1));
    if ($id && in_array($status, $STATUSES, true)) {
        $isSuper = ($user['peran'] ?? $user['role']) === 'super_admin';
        $scopeSql = $isSuper ? '1=1' : 'id_sekolah = :sid';
        $params = [':status' => $status, ':tgl' => $tgl ?: null, ':jam' => $jam, ':cat' => $cat, ':id' => $id];
        if (!$isSuper) { $params[':sid'] = $sid; }
        db()->prepare("UPDATE konseling SET status=:status, jadwal_tanggal=:tgl, jadwal_jam=:jam, catatan_konselor=:cat WHERE id=:id AND $scopeSql")
            ->execute($params);
        log_activity('counseling_update', 'id=' . $id . ' status=' . $status);
        flash('Status konseling diperbarui.');
    }
    redirect('guru/konseling.php' . ($retPage > 1 ? '?page=' . $retPage : ''));
}

$perPage = 10;
$page    = max(1, (int) ($_GET['page'] ?? 1));
$editId  = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$isModalPartial = (($_GET['partial'] ?? '') === 'modal');

$rec = null;
if ($editId > 0) {
    [$editScope, $editParams] = school_scope($user, 'c');
    $editParams[':id'] = $editId;
    $ed = db()->prepare(
        "SELECT c.*, u.nama, u.kode, cl.nama AS kelas
         FROM konseling c JOIN pengguna u ON u.id = c.id_pengguna
         LEFT JOIN kelas cl ON cl.id = u.id_kelas
         WHERE c.id = :id AND $editScope"
    );
    $ed->execute($editParams);
    $rec = $ed->fetch() ?: null;
}

$closeUrl = 'konseling.php' . ($page > 1 ? '?page=' . $page : '');

$renderKonselingModal = static function () use ($rec, &$closeUrl, $STATUSES, &$page): void {
    if (!$rec) return;
    ?>
<div class="modal open" id="konselingModal" data-close-url="<?= e($closeUrl) ?>" role="dialog" aria-modal="true" aria-labelledby="konselingModalTitle">
    <div class="modal-panel modal-panel-form modal-panel-md">
        <div class="modal-head-clean">
            <div>
                <h2 id="konselingModalTitle">Kelola Permohonan Konseling</h2>
                <div class="modal-head-sub">
                    <?= e($rec['nama']) ?> (<?= e($rec['kode']) ?>) &middot; <?= e($rec['kelas'] ?? '-') ?> &middot; <?= e(format_datetime_text($rec['dibuat'])) ?>
                </div>
            </div>
            <a href="<?= e($closeUrl) ?>" class="modal-x" data-close-modal aria-label="Tutup modal">
                <svg viewBox="0 0 24 24" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </a>
        </div>

        <div class="modal-body-scroll">
            <div class="catatan-meta">
                <span>Topik: <strong><?= e($rec['topik']) ?></strong></span>
                <span>Urgensi: <span class="badge <?= str_contains($rec['urgensi'], 'Mendesak') ? 'badge-high' : 'badge-muted' ?>"><?= e($rec['urgensi']) ?></span></span>
                <span>Tempat: <strong><?= e($rec['tempat'] ?: '-') ?></strong></span>
                <?php if (!empty($rec['waktu_diminati'])): ?>
                    <span>Waktu Diminati: <strong><?= e($rec['waktu_diminati']) ?></strong></span>
                <?php endif; ?>
            </div>

            <?php if (!empty($rec['catatan'])): ?>
            <div class="keluhan-box">
                <div class="keluhan-box-label">Keluhan Siswa</div>
                <?= nl2br(e($rec['catatan'])) ?>
            </div>
            <?php endif; ?>

            <form method="post" id="formKonselingEdit">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $rec['id'] ?>">
                <input type="hidden" name="page" value="<?= $page ?>">
                <div class="grid grid-3">
                    <div>
                        <label for="status_konseling">Status</label>
                        <select id="status_konseling" name="status">
                            <?php foreach ($STATUSES as $s): ?><option <?= $s === $rec['status'] ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="jadwal_tanggal">Tanggal Jadwal</label>
                        <input id="jadwal_tanggal" type="date" name="jadwal_tanggal" value="<?= e($rec['jadwal_tanggal'] ?? '') ?>">
                    </div>
                    <div>
                        <label for="jadwal_jam">Jam</label>
                        <input id="jadwal_jam" name="jadwal_jam" value="<?= e($rec['jadwal_jam'] ?? '') ?>" placeholder="10.00 WIB">
                    </div>
                </div>
                <label for="catatan_konselor">Catatan Konselor (Privat)</label>
                <textarea id="catatan_konselor" name="catatan_konselor" placeholder="Tulis catatan hasil verifikasi atau sesi konseling..."><?= e($rec['catatan_konselor'] ?? '') ?></textarea>
            </form>
        </div>

        <div class="modal-foot-actions">
            <a href="<?= e($closeUrl) ?>" class="btn btn-ghost" data-close-modal>Batal</a>
            <button class="btn" type="submit" form="formKonselingEdit">Simpan &amp; Verifikasi</button>
        </div>
    </div>
</div>
    <?php
};

if ($isModalPartial) {
    if (!$rec) {
        http_response_code(404);
        exit;
    }
    header('Content-Type: text/html; charset=UTF-8');
    $renderKonselingModal();
    exit;
}

[$scopeSql, $scopeParams] = school_scope($user, 'c');

$cntSt = db()->prepare("SELECT COUNT(*) FROM konseling c WHERE $scopeSql");
$cntSt->execute($scopeParams);
$totalRows  = (int) $cntSt->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;
$closeUrl   = 'konseling.php' . ($page > 1 ? '?page=' . $page : '');

$stmt = db()->prepare(
    "SELECT c.*, u.nama, u.kode, cl.nama AS kelas
     FROM konseling c JOIN pengguna u ON u.id = c.id_pengguna
     LEFT JOIN kelas cl ON cl.id = u.id_kelas
     WHERE $scopeSql
     ORDER BY FIELD(c.status,'Menunggu Verifikasi','Disetujui & Terjadwal','Sedang Berlangsung','Selesai','Ditolak'), c.dibuat DESC
     LIMIT :lim OFFSET :off"
);
foreach ($scopeParams as $k => $v) {
    $stmt->bindValue($k, $v);
}
$stmt->bindValue(':lim', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':off', $offset, PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll();

layout_head('guru-konseling', $user, 'Jadwal Konseling');
?>
<div class="card">
    <h2>Permohonan Konseling</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Tanggal</th><th>Siswa</th><th>Topik</th><th>Urgensi</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r):
                $isActive = $rec && (int) $rec['id'] === (int) $r['id'];
                $editHref = 'konseling.php?' . http_build_query($page > 1 ? ['page' => $page, 'edit' => (int) $r['id']] : ['edit' => (int) $r['id']]);
            ?>
                <tr class="<?= $isActive ? 'row-active' : '' ?>">
                    <td><?= format_datetime_cell($r['dibuat']) ?></td>
                    <td>
                        <div class="cell-main"><?= e($r['nama']) ?></div>
                        <div class="cell-sub cell-nowrap"><?= e($r['kode']) ?><?= !empty($r['kelas']) ? ' &middot; ' . e($r['kelas']) : '' ?></div>
                    </td>
                    <td><?= e($r['topik']) ?></td>
                    <td><span class="badge <?= str_contains($r['urgensi'], 'Mendesak') ? 'badge-high' : 'badge-muted' ?>"><?= e($r['urgensi']) ?></span></td>
                    <td><span class="badge <?= $r['status'] === 'Selesai' ? 'badge-low' : ($r['status'] === 'Ditolak' ? 'badge-high' : 'badge-info') ?>"><?= e($r['status']) ?></span></td>
                    <td class="table-action"><a class="btn <?= $isActive ? '' : 'btn-ghost' ?> btn-sm" href="<?= e($editHref) ?>" data-open-modal="konselingModal">Kelola</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows) echo empty_row(6, "Belum ada permohonan konseling."); ?>
            </tbody>
        </table>
    </div>
    <?php render_pager($page, $totalPages, $totalRows, $perPage, 'konseling.php'); ?>
</div>

<?php $renderKonselingModal(); ?>
<?php layout_foot(); ?>
