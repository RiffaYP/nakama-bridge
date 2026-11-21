<?php
// Data asesmen siswa + pemeriksaan 16 butir & catatan tindak lanjut (modal + pagination).
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/assessment_data.php';
set_subfolder_depth();

$user = require_role('guru', 'admin', 'super_admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id      = (int) ($_POST['id'] ?? 0);
    $catatan = trim($_POST['catatan_guru'] ?? '');
    $tindak  = trim($_POST['tindak_lanjut'] ?? '');
    $retPage = max(1, (int) ($_POST['page'] ?? 1));
    $isSuper = ($user['peran'] ?? $user['role']) === 'super_admin';
    $sid     = $user['id_sekolah'] ?? $user['school_id'];
    $scopeSql = $isSuper ? '1=1' : 'id_sekolah = :sid';
    $params = [':cat' => $catatan, ':tind' => $tindak, ':id' => $id];
    if (!$isSuper) { $params[':sid'] = $sid; }
    $statusSql = ($catatan !== '' || $tindak !== '')
        ? ", status_layanan = IF(status_layanan = 'Belum Diperiksa', 'Sudah Diperiksa', status_layanan)"
        : '';
    db()->prepare("UPDATE asesmen SET catatan_guru = :cat, tindak_lanjut = :tind{$statusSql} WHERE id = :id AND $scopeSql")
        ->execute($params);
    log_activity('assessment_followup', 'id=' . $id);
    flash('Catatan tindak lanjut disimpan.');
    redirect('guru/asesmen.php' . ($retPage > 1 ? '?page=' . $retPage : ''));
}

$perPage = 10;
$page    = max(1, (int) ($_GET['page'] ?? 1));
$editId  = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$isModalPartial = (($_GET['partial'] ?? '') === 'modal');

$rec = null;
$detailScores = null;
$ansMap = [];
$allItems = [];
$indLookup = [];
if ($editId > 0) {
    [$editScope, $editParams] = school_scope($user, 'a');
    $editParams[':id'] = $editId;
    $ed = db()->prepare(
        "SELECT a.*, a.skor_rata AS average_score, a.level_keseluruhan AS overall_level, u.nama, u.kode, c.nama AS kelas
         FROM asesmen a
         JOIN pengguna u ON u.id = a.id_pengguna
         LEFT JOIN kelas c ON c.id = u.id_kelas
         WHERE a.id = :id AND $editScope"
    );
    $ed->execute($editParams);
    $rec = $ed->fetch() ?: null;
    if ($rec) {
        $ansSt = db()->prepare('SELECT id_butir AS item_id, id_butir, skor FROM jawaban_asesmen WHERE id_asesmen = ?');
        $ansSt->execute([$rec['id']]);
        foreach ($ansSt->fetchAll() as $ar) {
            $ansMap[(int) ($ar['id_butir'] ?? $ar['item_id'])] = (int) $ar['skor'];
        }
        $detailScores = $ansMap ? compute_assessment($ansMap) : null;
        $allItems = load_items();
        foreach (load_indicators() as $indRow) {
            $indLookup[(int) $indRow['id']] = $indRow['short_name'];
        }
    }
}

$closeUrl = 'asesmen.php' . ($page > 1 ? '?page=' . $page : '');

$renderAsesmenModal = static function () use ($rec, &$closeUrl, $detailScores, $allItems, $ansMap, $indLookup, &$page): void {
    if (!$rec) return;
    ?>
<div class="modal open" id="asesmenModal" data-close-url="<?= e($closeUrl) ?>" role="dialog" aria-modal="true" aria-labelledby="asesmenModalTitle">
    <div class="modal-panel modal-panel-form">
        <div class="modal-head-clean">
            <div>
                <h2 id="asesmenModalTitle">Pemeriksaan &amp; Catatan Tindak Lanjut</h2>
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
                <span>Skor Rata-rata: <strong><?= e((string) $rec['average_score']) ?> / 4.00</strong></span>
                <span>Level: <span class="badge <?= $rec['overall_level'] === 'Tinggi' ? 'badge-high' : ($rec['overall_level'] === 'Sedang' ? 'badge-mid' : 'badge-low') ?>"><?= e($rec['overall_level']) ?></span></span>
                <span>Status Layanan: <strong><?= e($rec['status_layanan']) ?></strong></span>
            </div>

            <?php if ($detailScores): ?>
            <div style="margin-bottom:1rem">
                <h3 style="margin:0 0 .5rem;font-size:.9rem">Ringkasan 4 Indikator</h3>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Indikator</th><th>Total</th><th>Rata-rata</th><th>Level</th></tr></thead>
                        <tbody>
                        <?php foreach ($detailScores['indicator_scores'] as $is): ?>
                            <tr>
                                <td><?= e($is['indicator_name']) ?></td>
                                <td><?= (int) $is['total'] ?> / 16</td>
                                <td><?= number_format((float) $is['average'], 2) ?></td>
                                <td><span class="badge <?= $is['level'] === 'Tinggi' ? 'badge-high' : ($is['level'] === 'Sedang' ? 'badge-mid' : 'badge-low') ?>"><?= e($is['level']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <details class="jawaban-detail">
                <summary>Lihat Rincian Jawaban 16 Butir Siswa</summary>
                <div class="table-wrap" style="margin-top:.7rem">
                    <table>
                        <thead><tr><th>No</th><th>Pernyataan</th><th>Indikator</th><th>Jawaban</th></tr></thead>
                        <tbody>
                        <?php foreach ($allItems as $it):
                            $iid  = (int) $it['id'];
                            $skor = $ansMap[$iid] ?? 0;
                            $lbl  = ANSWER_SCALE[$skor]['label'] ?? '-';
                            $cls  = $skor >= 4 ? 'badge-high' : ($skor === 3 ? 'badge-mid' : 'badge-low');
                        ?>
                            <tr>
                                <td><?= $iid ?></td>
                                <td style="white-space:normal"><?= e($it['statement']) ?></td>
                                <td><?= e($indLookup[(int) $it['indicator_id']] ?? '-') ?></td>
                                <td><span class="badge <?= $cls ?>"><?= $skor ? $skor . ' - ' . e($lbl) : '-' ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </details>
            <?php endif; ?>

            <form method="post" id="formAsesmenEdit" style="margin-top:.8rem">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $rec['id'] ?>">
                <input type="hidden" name="page" value="<?= $page ?>">
                <label for="catatan_guru">Catatan Guru BK</label>
                <textarea id="catatan_guru" name="catatan_guru" placeholder="Tulis catatan observasi atau hasil diskusi..."><?= e($rec['catatan_guru'] ?? '') ?></textarea>
                <label for="tindak_lanjut">Rencana Tindak Lanjut</label>
                <textarea id="tindak_lanjut" name="tindak_lanjut" placeholder="Tulis rencana pendampingan atau layanan lanjutan..."><?= e($rec['tindak_lanjut'] ?? '') ?></textarea>
            </form>
        </div>

        <div class="modal-foot-actions">
            <a href="<?= e($closeUrl) ?>" class="btn btn-ghost" data-close-modal>Batal</a>
            <button class="btn" type="submit" form="formAsesmenEdit">Simpan Catatan</button>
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
    $renderAsesmenModal();
    exit;
}

[$scopeSql, $scopeParams] = school_scope($user, 'a');

$cntSt = db()->prepare("SELECT COUNT(*) FROM asesmen a WHERE $scopeSql");
$cntSt->execute($scopeParams);
$totalRows  = (int) $cntSt->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;
$closeUrl   = 'asesmen.php' . ($page > 1 ? '?page=' . $page : '');

$stmt = db()->prepare(
    "SELECT a.*, a.skor_rata AS average_score, a.level_keseluruhan AS overall_level, u.nama, u.kode, c.nama AS kelas
     FROM asesmen a
     JOIN pengguna u ON u.id = a.id_pengguna
     LEFT JOIN kelas c ON c.id = u.id_kelas
     WHERE $scopeSql
     ORDER BY a.dibuat DESC
     LIMIT :lim OFFSET :off"
);
foreach ($scopeParams as $k => $v) {
    $stmt->bindValue($k, $v);
}
$stmt->bindValue(':lim', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':off', $offset, PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll();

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
                $isActive    = $rec && (int) $rec['id'] === (int) $r['id'];
                $editHref    = 'asesmen.php?' . http_build_query($page > 1 ? ['page' => $page, 'edit' => (int) $r['id']] : ['edit' => (int) $r['id']]);
            ?>
                <tr class="<?= $isActive ? 'row-active' : '' ?>">
                    <td><?= format_datetime_cell($r['dibuat']) ?></td>
                    <td>
                        <div class="cell-main"><?= e($r['nama']) ?></div>
                        <div class="cell-sub cell-nowrap"><?= e($r['kode']) ?></div>
                    </td>
                    <td class="cell-nowrap"><?= e($r['kelas'] ?? '-') ?></td>
                    <td class="cell-nowrap"><?= e((string) $r['average_score']) ?></td>
                    <td><span class="badge <?= $r['overall_level'] === 'Tinggi' ? 'badge-high' : ($r['overall_level'] === 'Sedang' ? 'badge-mid' : 'badge-low') ?>"><?= e($r['overall_level']) ?></span></td>
                    <td><?= e($r['status_layanan']) ?></td>
                    <td>
                        <?php if ($hasNote): ?>
                            <span class="note-preview" title="<?= e($summaryText) ?>"><?= e($summaryText) ?></span>
                        <?php else: ?>
                            <span style="color:var(--teks-soft)">Belum ada</span>
                        <?php endif; ?>
                    </td>
                    <td class="table-action">
                        <a class="btn <?= $isActive ? '' : 'btn-ghost' ?> btn-sm" href="<?= e($editHref) ?>" data-open-modal="asesmenModal">
                            <?= $hasNote ? 'Edit Catatan' : 'Tulis Catatan' ?>
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows) echo empty_row(8, "Belum ada data asesmen."); ?>
            </tbody>
        </table>
    </div>
    <?php render_pager($page, $totalPages, $totalRows, $perPage, 'asesmen.php'); ?>
</div>

<?php $renderAsesmenModal(); ?>
<?php layout_foot(); ?>
