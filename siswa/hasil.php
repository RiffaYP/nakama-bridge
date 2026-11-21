<?php
// Hasil asesmen (detail + radar + riwayat).
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/assessment_data.php';
set_subfolder_depth();

$user = require_role('siswa');
$uid  = $user['id'];

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($id > 0) {
    $st = db()->prepare('SELECT * FROM asesmen WHERE id = ? AND id_pengguna = ? LIMIT 1');
    $st->execute([$id, $uid]);
} else {
    $st = db()->prepare('SELECT * FROM asesmen WHERE id_pengguna = ? ORDER BY dibuat DESC LIMIT 1');
    $st->execute([$uid]);
}
$res = $st->fetch();

$scores = [];
if ($res) {
    $ans = db()->prepare('SELECT id_butir AS item_id, id_butir, skor FROM jawaban_asesmen WHERE id_asesmen = ?');
    $ans->execute([$res['id']]);
    $map = [];
    foreach ($ans->fetchAll() as $r) { $map[(int) ($r['id_butir'] ?? $r['item_id'])] = (int) $r['skor']; }
    $scores = compute_assessment($map);
}

$history = db()->prepare('SELECT id, skor_rata AS average_score, level_keseluruhan AS overall_level, dibuat FROM asesmen WHERE id_pengguna = ? ORDER BY dibuat DESC LIMIT 10');
$history->execute([$uid]);
$history = $history->fetchAll();

layout_head('hasil', $user, 'Hasil Asesmen');
?>
<?php if (!$res): ?>
    <div class="card">
        <h2>Belum ada asesmen</h2>
        <p>Silakan isi asesmen terlebih dahulu.</p>
        <a class="btn" href="asesmen.php" style="margin-top:.6rem">Mulai Asesmen</a>
    </div>
<?php else: ?>
    <?php
        $resTotal   = (int) ($res['skor_total'] ?? $res['total_score'] ?? 0);
        $resAvg     = (string) ($res['skor_rata'] ?? $res['average_score'] ?? '0.00');
        $resOverall = (string) ($res['level_keseluruhan'] ?? $res['overall_level'] ?? '');
    ?>
    <div class="card">
        <h2>Ringkasan Hasil</h2>
        <p style="color:var(--teks-soft);font-size:.85rem">Diambil: <?= e(format_datetime_text($res['dibuat'])) ?> &middot; ID #<?= (int) $res['id'] ?></p>
        <div class="grid grid-3" style="margin-top:.8rem">
            <div class="stat"><div class="num"><?= $resTotal ?></div><div class="lbl">Skor Total (/64)</div></div>
            <div class="stat"><div class="num"><?= e($resAvg) ?></div><div class="lbl">Rata-rata (/4)</div></div>
            <div class="stat"><div class="num"><?= e($resOverall) ?></div><div class="lbl">Level</div></div>
        </div>
        <?php if ($res['status_layanan'] === 'Perlu Konseling Khusus'): ?>
            <div class="alert alert-error" style="margin-top:.8rem">Terdapat indikasi tekanan situasi sosial yang tinggi. Sangat dianjurkan menjadwalkan konseling privat bersama Guru BK. <a href="konseling.php">Ajukan konseling</a>.</div>
        <?php else: ?>
            <div class="alert alert-ok" style="margin-top:.8rem">Kondisi relatif adaptif. Tetap jaga keterampilan relasi sehat dan rutin berefleksi.</div>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2>Profil Indikator</h2>
        <div class="radar-wrap">
            <canvas id="radar" width="360" height="360"></canvas>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Indikator</th><th>Total</th><th>Rata</th><th>Level</th></tr></thead>
                    <tbody>
                    <?php foreach (($scores['indicator_scores'] ?? []) as $s): ?>
                        <tr>
                            <td><?= e($s['short_name']) ?></td>
                            <td><?= (int) $s['total'] ?></td>
                            <td><?= e((string) $s['average']) ?></td>
                            <td><span class="badge <?= $s['level'] === 'Tinggi' ? 'badge-high' : ($s['level'] === 'Sedang' ? 'badge-mid' : 'badge-low') ?>"><?= e($s['level']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <h2>Riwayat Asesmen</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Tanggal</th><th>Rata-rata</th><th>Level</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($history as $h): ?>
                    <tr>
                        <td><?= format_datetime_cell($h['dibuat']) ?></td>
                        <td class="cell-nowrap"><?= e((string) $h['average_score']) ?></td>
                        <td><?= e($h['overall_level']) ?></td>
                        <td><a class="btn btn-ghost btn-sm" href="hasil.php?id=<?= (int) $h['id'] ?>">Lihat</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
<script>
<?php if ($scores): ?>
document.addEventListener("DOMContentLoaded", function () {
    drawRadar(document.getElementById("radar"),
        <?= json_encode(array_map(fn($s) => $s['short_name'], $scores['indicator_scores'])) ?>,
        <?= json_encode(array_map(fn($s) => (float) $s['average'], $scores['indicator_scores'])) ?>, 4);
});
<?php endif; ?>
</script>
<?php layout_foot(); ?>
