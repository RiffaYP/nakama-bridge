<?php
// Data Layanan: ringkasan asesmen, konseling, kartu untuk admin.
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
set_subfolder_depth();

$user = require_role('admin', 'super_admin');
[$scopeA, $paramsA] = school_scope($user, 'a');
[$scopeK, $paramsK] = school_scope($user, 'k');
[$scopeP, $paramsP] = school_scope($user);
[$scopeL, $paramsL] = school_scope($user, 'l');

$tab = $_GET['tab'] ?? 'asesmen';

$asesmen = db()->prepare(
    "SELECT a.*, a.skor_rata AS average_score, a.level_keseluruhan AS overall_level, u.nama, u.kode, c.nama AS kelas
     FROM asesmen a
     JOIN pengguna u ON u.id = a.id_pengguna LEFT JOIN kelas c ON c.id = u.id_kelas
     WHERE $scopeA ORDER BY a.dibuat DESC LIMIT 100"
);
$asesmen->execute($paramsA);
$asesmen = $asesmen->fetchAll();

$konseling = db()->prepare(
    "SELECT k.*, u.nama, u.kode FROM konseling k JOIN pengguna u ON u.id = k.id_pengguna
     WHERE $scopeK ORDER BY k.dibuat DESC LIMIT 100"
);
$konseling->execute($paramsK);
$konseling = $konseling->fetchAll();

$cards = db()->prepare(
    "SELECT id, id_pengguna, id_sekolah, nama_pengirim, nama_pengirim AS sender_name,
            nama_penerima, nama_penerima AS target_name, pesan, pesan AS message,
            kategori, kategori AS category, tema_warna, tema_warna AS color_theme,
            jumlah_suka, jumlah_peluk, jumlah_tepuk, dibuat
     FROM kartu_teman WHERE $scopeP ORDER BY dibuat DESC LIMIT 100"
);
$cards->execute($paramsP);
$cards = $cards->fetchAll();

$log = db()->prepare(
    "SELECT l.*, l.aksi AS action, l.dibuat AS created_at, u.nama
     FROM log_aktivitas l LEFT JOIN pengguna u ON u.id = l.id_pengguna
     WHERE $scopeL ORDER BY l.dibuat DESC LIMIT 100"
);
$log->execute($paramsL);
$log = $log->fetchAll();

layout_head('admin-data', $user, 'Pengelolaan Data Layanan');
?>
<div class="card">
    <div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-bottom:.8rem">
        <?php foreach (['asesmen'=>'Data Asesmen','konseling'=>'Data Konseling','kartu'=>'Kartu Dukungan','log'=>'Log Aktivitas'] as $t=>$l): ?>
            <a class="btn <?= $tab === $t ? '' : 'btn-ghost' ?> btn-sm" href="data.php?tab=<?= $t ?>"><?= $l ?></a>
        <?php endforeach; ?>
    </div>

    <?php if ($tab === 'asesmen'): ?>
        <div class="table-wrap"><table>
            <thead><tr><th>Tanggal</th><th>Siswa</th><th>Kelas</th><th>Rata</th><th>Level</th><th>Status</th></tr></thead>
            <tbody><?php foreach ($asesmen as $r): ?>
                <tr><td><?= format_datetime_cell($r['dibuat']) ?></td><td><div class="cell-main"><?= e($r['nama']) ?></div><div class="cell-sub cell-nowrap"><?= e($r['kode']) ?></div></td><td class="cell-nowrap"><?= e($r['kelas'] ?? '-') ?></td><td class="cell-nowrap"><?= e((string) $r['average_score']) ?></td><td><span class="badge <?= $r['overall_level'] === 'Tinggi' ? 'badge-high' : ($r['overall_level'] === 'Sedang' ? 'badge-mid' : 'badge-low') ?>"><?= e($r['overall_level']) ?></span></td><td><?= e($r['status_layanan']) ?></td></tr>
            <?php endforeach; ?><?php if (!$asesmen) echo empty_row(6, "Belum ada data asesmen."); ?></tbody>
        </table></div>

    <?php elseif ($tab === 'konseling'): ?>
        <div class="table-wrap"><table>
            <thead><tr><th>Tanggal</th><th>Siswa</th><th>Topik</th><th>Status</th><th>Jadwal</th></tr></thead>
            <tbody><?php foreach ($konseling as $r): ?>
                <tr><td><?= format_datetime_cell($r['dibuat']) ?></td><td><div class="cell-main"><?= e($r['nama']) ?></div><div class="cell-sub cell-nowrap"><?= e($r['kode']) ?></div></td><td><?= e($r['topik']) ?></td><td><span class="badge <?= $r['status'] === 'Selesai' ? 'badge-low' : ($r['status'] === 'Ditolak' ? 'badge-high' : 'badge-info') ?>"><?= e($r['status']) ?></span></td><td class="cell-nowrap"><?= e(trim(($r['jadwal_tanggal'] ?? '') . ' ' . ($r['jadwal_jam'] ?? ''))) ?: '-' ?></td></tr>
            <?php endforeach; ?><?php if (!$konseling) echo empty_row(5, "Belum ada data konseling."); ?></tbody>
        </table></div>

    <?php elseif ($tab === 'kartu'): ?>
        <?php if (!$cards): ?>
            <div class="empty"><div class="empty-icon"><svg class="ic" viewBox="0 0 24 24"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg></div><p>Belum ada kartu dukungan.</p></div>
        <?php else: ?>
        <div class="card-grid">
            <?php foreach ($cards as $c): ?>
                <div class="peer-card <?= e($c['color_theme']) ?>">
                    <div class="peer-head">
                        <div class="from"><strong><?= e($c['sender_name']) ?></strong> untuk <strong><?= e($c['target_name']) ?></strong></div>
                        <span class="peer-cat"><?= e($c['category']) ?></span>
                    </div>
                    <div class="msg">"<?= e($c['message']) ?>"</div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

    <?php else: ?>
        <div class="table-wrap"><table>
            <thead><tr><th>Waktu</th><th>User</th><th>Aksi</th><th>Detail</th><th>IP</th></tr></thead>
            <tbody><?php foreach ($log as $r): ?>
                <tr><td><?= format_datetime_cell($r['created_at']) ?></td><td><?= e($r['nama'] ?? '-') ?></td><td><?= e($r['action']) ?></td><td><?= e($r['detail']) ?></td><td class="cell-nowrap"><?= e($r['ip']) ?></td></tr>
            <?php endforeach; ?><?php if (!$log) echo empty_row(5, "Belum ada aktivitas."); ?></tbody>
        </table></div>
    <?php endif; ?>
</div>
<?php layout_foot(); ?>
