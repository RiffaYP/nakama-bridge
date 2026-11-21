<?php
// Dasbor Agregat Guru BK (mengikuti prototype).
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/assessment_data.php';
set_subfolder_depth();

$user = require_role('guru', 'admin', 'super_admin');
$sid  = $user['id_sekolah'] ?? $user['school_id'];
$isSuper = ($user['peran'] ?? $user['role']) === 'super_admin';

// Profil guru (nama, nip, unit) + nama sekolah
$prof = db()->prepare('SELECT u.nama, u.nip, u.unit, u.email, s.nama AS sekolah FROM pengguna u LEFT JOIN sekolah s ON s.id = u.id_sekolah WHERE u.id = ?');
$prof->execute([$user['id']]);
$p = $prof->fetch() ?: [];
$identitasLengkap = trim((string) ($p['nip'] ?? '')) !== '' && trim((string) ($p['sekolah'] ?? '')) !== '';
$initials = strtoupper(substr(preg_replace('/[^A-Za-z ]/', '', (string) ($p['nama'] ?? 'BK')), 0, 1) ?: 'B')
          . strtoupper(substr(strstr(preg_replace('/[^A-Za-z ]/', '', (string) ($p['nama'] ?? 'Konseling')), ' ') ?: '', 1, 1) ?: 'K');

// --- Agregat asesmen per sekolah (atau global utk super admin) ---
$scopeSql = $isSuper ? '1=1' : 'a.id_sekolah = :sid';
$params = $isSuper ? [] : [':sid' => $sid];

// 1 asesmen terbaru per siswa -> rata-rata sekolah
$latestSql = "SELECT a.*, a.skor_rata AS average_score, a.level_keseluruhan AS overall_level FROM asesmen a
   JOIN (SELECT id_pengguna, MAX(dibuat) md FROM asesmen GROUP BY id_pengguna) t
     ON t.id_pengguna = a.id_pengguna AND t.md = a.dibuat
   WHERE $scopeSql";
$latest = db()->prepare($latestSql);
$latest->execute($params);
$latest = $latest->fetchAll();

$nSiswaAsesmen = count($latest);
$avgSekolah = $nSiswaAsesmen ? round(array_sum(array_column($latest, 'average_score')) / $nSiswaAsesmen, 2) : 0;
$perluRespons = count(array_filter($latest, fn($r) => $r['overall_level'] === 'Tinggi'));

// Distribusi per level
$dist = ['Rendah' => 0, 'Sedang' => 0, 'Tinggi' => 0];
foreach ($latest as $r) { $dist[$r['overall_level']] = ($dist[$r['overall_level']] ?? 0) + 1; }

// Permohonan konseling masuk
$csl = db()->prepare("SELECT COUNT(*) FROM konseling WHERE " . ($isSuper ? '1=1' : 'id_sekolah = :sid') . " AND status = 'Menunggu Verifikasi'");
$csl->execute($params);
$permohonan = (int) $csl->fetchColumn();

// Rata-rata per indikator (dari asesmen terbaru tiap siswa)
$indAvg = db()->prepare(
    "SELECT i.id, i.nama, i.nama_pendek AS short_name, i.nama_pendek,
            AVG(aa.skor) avg_skor
     FROM jawaban_asesmen aa
     JOIN butir_asesmen ai ON ai.id = aa.id_butir
     JOIN indikator i ON i.id = ai.id_indikator
     JOIN asesmen a ON a.id = aa.id_asesmen
     JOIN (SELECT id_pengguna, MAX(dibuat) md FROM asesmen GROUP BY id_pengguna) t
        ON t.id_pengguna = a.id_pengguna AND t.md = a.dibuat
     WHERE $scopeSql
     GROUP BY i.id ORDER BY i.id"
);
$indAvg->execute($params);
$indicators = $indAvg->fetchAll();

// Jumlah total siswa (untuk label)
$ns = db()->prepare("SELECT COUNT(*) FROM pengguna WHERE peran='siswa' AND " . ($isSuper ? '1=1' : 'id_sekolah = :sid'));
$ns->execute($params);
$totalSiswa = (int) $ns->fetchColumn();

layout_head($user['role'] === 'guru' ? 'guru-dashboard' : 'admin-agregat', $user, 'Dasbor Agregat BK');
?>
<?php $isGuru = $user['role'] === 'guru'; ?>
<div class="guru-banner">
    <div class="guru-banner-id">
        <span class="guru-avatar"><?= e($initials) ?></span>
        <div>
            <div class="guru-banner-meta">
                <span><svg class="ic" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21v-1a6 6 0 0 1 12 0v1"/></svg> <?= $isGuru ? 'Dasbor Guru BK' : 'Dasbor Agregat BK' ?></span>
                <?php if ($isGuru): ?>
                    <span class="dot">&middot;</span>
                    <span><?= $p['nip'] ? 'NIP ' . e($p['nip']) : 'NIP Belum Diatur' ?></span>
                <?php else: ?>
                    <span class="dot">&middot;</span>
                    <span><?= $isSuper ? 'Lintas Seluruh Sekolah' : e($p['sekolah'] ?: 'Admin Sekolah') ?></span>
                <?php endif; ?>
            </div>
            <h2><?= e($p['nama'] ?: 'Guru Bimbingan & Konseling') ?></h2>
            <p><?= e($p['unit'] ?: 'Bimbingan & Konseling') ?> &middot; <?= e($isSuper ? 'Semua Sekolah Terdaftar' : ($p['sekolah'] ?: 'Sekolah Belum Diatur')) ?> &middot; <?= e($user['kode']) ?></p>
        </div>
    </div>
    <div class="guru-banner-actions">
        <?php if ($isGuru): ?>
            <a class="btn-banner-ghost" href="profil.php"><svg class="ic" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg> Sesuaikan Profil BK</a>
        <?php endif; ?>
        <a class="btn-banner-gold" href="laporan.php"><svg class="ic" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h5"/></svg> Cetak Laporan Resmi</a>
    </div>
</div>

<?php if ($isGuru && !$identitasLengkap): ?>
<div class="alert alert-warn" style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:.8rem">
    <span><strong>Identitas Guru BK Belum Diatur:</strong> Lengkapi nama, NIP, dan nama sekolah Anda agar tercantum resmi di laporan dan jadwal konseling.</span>
    <a class="btn btn-gold btn-sm" href="profil.php">Atur Nama Guru BK</a>
</div>
<?php endif; ?>

<div class="grid grid-4">
    <div class="stat"><div class="num"><?= $nSiswaAsesmen ?></div><div class="lbl">Total Siswa Terasesmen</div></div>
    <div class="stat"><div class="num"><?= $nSiswaAsesmen ? number_format($avgSekolah, 2) : '-' ?> <small style="font-size:.9rem;color:var(--teks-soft)"><?= $nSiswaAsesmen ? '/ 4.00' : '' ?></small></div><div class="lbl">Rata-rata Skor Sekolah</div></div>
    <div class="stat"><div class="num" style="color:var(--merah)"><?= $perluRespons ?></div><div class="lbl">Perlu Layanan Responsif</div></div>
    <div class="stat"><div class="num" style="color:var(--emas)"><?= $permohonan ?></div><div class="lbl">Permohonan Konseling Masuk</div></div>
</div>

<div class="grid" style="grid-template-columns: 1.4fr 1fr; align-items:start; margin-top:1.1rem">
    <div class="card" style="margin:0">
        <div style="display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid var(--garis);padding-bottom:.8rem">
            <div>
                <h3 style="margin:0;font-size:.95rem">Rata-rata Tingkat Tekanan Per Indikator</h3>
                <p style="font-size:.78rem;color:var(--teks-soft);margin-top:.15rem"><?= $nSiswaAsesmen === 0 ? 'Indikator akan aktif saat ada asesmen masuk' : 'Agregat sekolah berdasarkan 16 butir asesmen' ?></p>
            </div>
            <span class="meta-label">4 Indikator BK</span>
        </div>
        <div style="margin-top:1rem;display:flex;flex-direction:column;gap:1rem">
        <?php foreach ($indicators as $ind):
            $avg = (float) $ind['avg_skor'];
            $pct = $nSiswaAsesmen > 0 ? (int) round($avg / 4 * 100) : 0;
            $barColor = $avg > 3.0 ? '#b91c1c' : ($avg > 2.0 ? '#b45309' : '#185742'); ?>
            <div>
                <div style="display:flex;justify-content:space-between;font-size:.82rem;font-weight:600;margin-bottom:.3rem">
                    <span><?= (int) $ind['id'] ?>. <?= e($ind['nama']) ?></span>
                    <span style="font-variant-numeric:tabular-nums"><?= number_format($avg, 2) ?> / 4.00 (<?= $pct ?>%)</span>
                </div>
                <div style="height:8px;background:#eef2ee;border-radius:999px;overflow:hidden">
                    <div style="height:100%;width:<?= $pct ?>%;background:<?= $barColor ?>;border-radius:999px"></div>
                </div>
            </div>
        <?php endforeach; ?>
        <?php if (!$indicators): ?><p style="color:var(--teks-soft);font-size:.85rem">Belum ada data asesmen.</p><?php endif; ?>
        </div>
    </div>

    <div class="card" style="margin:0">
        <h3 style="margin:0;font-size:.95rem">Distribusi Tingkat Kebutuhan Siswa</h3>
        <p style="font-size:.78rem;color:var(--teks-soft);margin:.15rem 0 .85rem">Klasifikasi hasil asesmen</p>

        <div class="dist-row dist-aman">
            <div><strong>Tekanan Rendah (Aman)</strong><div class="dist-sub">Resiliensi mandiri sangat baik</div></div>
            <strong><?= $dist['Rendah'] ?> Siswa</strong>
        </div>
        <div class="dist-row dist-waspada">
            <div><strong>Tekanan Sedang (Waspada)</strong><div class="dist-sub">Diberikan modul asertif &amp; bimbingan</div></div>
            <strong><?= $dist['Sedang'] ?> Siswa</strong>
        </div>
        <div class="dist-row dist-prioritas">
            <div><strong>Tekanan Tinggi (Prioritas)</strong><div class="dist-sub">Perlu konseling tatap muka segera</div></div>
            <strong><?= $dist['Tinggi'] ?> Siswa</strong>
        </div>

        <div class="dist-note">
            <strong>Kewenangan Guru BK:</strong> Keputusan tindak lanjut tetap sepenuhnya menjadi kewenangan profesional Guru BK sekolah.
        </div>
    </div>
</div>
<?php layout_foot(); ?>
