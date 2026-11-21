<?php
// Ajukan konseling privat + status.
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
set_subfolder_depth();

$user = require_role('siswa');

$topikOpt = [
    'Kecemasan Sosial' => 'Kecemasan Sosial (Gugup Bicara, Takut Dihakimi)',
    'Tekanan Teman Sebaya' => 'Tekanan Teman Sebaya (Sulit Menolak, Dipaksa Ikut Kelompok)',
    'Tuntutan Akademik/Keluarga' => 'Tuntutan Akademik/Keluarga (Beban Nilai, Harapan Orang Tua)',
    'Pengelolaan Emosi/Pribadi' => 'Pengelolaan Emosi/Pribadi (Stres, Kehilangan Semangat, dll.)',
];
$urgensiOpt = ['Cukup Segera (1 s.d. 2 Hari)', 'Mendesak (Hari Ini)'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $topik = $_POST['topik'] ?? '';
    $urg   = $_POST['urgensi'] ?? '';
    $tempat = trim($_POST['tempat'] ?? 'Ruang BK Privat');
    $waktu = trim($_POST['waktu'] ?? '');
    $note  = trim($_POST['catatan'] ?? '');
    if (!isset($topikOpt[$topik]) || !in_array($urg, $urgensiOpt, true) || $note === '') {
        flash('Lengkapi topik, urgensi, dan catatan keluhan.', 'error');
    } else {
        $sid = $user['id_sekolah'] ?? $user['school_id'];
        db()->prepare(
            "INSERT INTO konseling (id_pengguna, id_sekolah, topik, urgensi, tempat, waktu_diminati, catatan, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, 'Menunggu Verifikasi')"
        )->execute([$user['id'], $sid, $topik, $urg, $tempat, $waktu, $note]);
        log_activity('counseling_request');
        flash('Permohonan konseling terkirim. Guru BK akan memverifikasi.');
    }
    redirect('siswa/konseling.php');
}

$rows = db()->prepare('SELECT * FROM konseling WHERE id_pengguna = ? ORDER BY dibuat DESC');
$rows->execute([$user['id']]);
$rows = $rows->fetchAll();

layout_head('konseling', $user, 'Konseling Privat');
?>
<div class="card">
    <h2>Ajukan Konseling Privat</h2>
    <p style="font-size:.85rem;color:var(--teks-soft)">Kerahasiaan terjaga. Anda dapat berbicara langsung dengan Guru BK tanpa membuka detail masalah di ruang publik.</p>
    <form method="post" style="margin-top:.8rem">
        <?= csrf_field() ?>
        <label>Topik</label>
        <select name="topik">
            <?php foreach ($topikOpt as $v => $l): ?><option value="<?= e($v) ?>"><?= e($l) ?></option><?php endforeach; ?>
        </select>
        <div class="grid grid-2">
            <div>
                <label>Urgensi</label>
                <select name="urgensi"><?php foreach ($urgensiOpt as $u): ?><option><?= e($u) ?></option><?php endforeach; ?></select>
            </div>
            <div>
                <label>Tempat Diminati</label>
                <input name="tempat" value="Ruang BK Privat">
            </div>
        </div>
        <label>Waktu yang Diinginkan</label>
        <input name="waktu" placeholder="mis. Jam Istirahat Kedua (12.30 s.d. 13.00 WIB)">
        <label>Catatan / Keluhan</label>
        <textarea name="catatan" required placeholder="Tuliskan secara singkat apa yang ingin dibicarakan..."></textarea>
        <button class="btn" type="submit" style="margin-top:1rem">Ajukan Konseling</button>
    </form>
</div>

<div class="card">
    <h2>Riwayat Permohonan</h2>
    <?php if (!$rows): ?>
        <p style="color:var(--teks-soft)">Belum ada permohonan.</p>
    <?php else: ?>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Tanggal</th><th>Topik</th><th>Status</th><th>Jadwal</th><th>Catatan Guru</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= format_datetime_cell($r['dibuat']) ?></td>
                    <td><?= e($r['topik']) ?></td>
                    <td><span class="badge <?= $r['status'] === 'Selesai' ? 'badge-low' : ($r['status'] === 'Ditolak' ? 'badge-high' : 'badge-info') ?>"><?= e($r['status']) ?></span></td>
                    <td><?= e(trim(($r['jadwal_tanggal'] ?? '') . ' ' . ($r['jadwal_jam'] ?? ''))) ?: 'Belum dijadwalkan' ?></td>
                    <td><?= e($r['catatan_konselor'] ?? '-') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
<?php layout_foot(); ?>
