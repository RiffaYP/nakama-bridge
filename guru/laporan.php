<?php
// Cetak laporan resmi asesmen sekolah.
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
set_subfolder_depth();

$user = require_role('guru', 'admin', 'super_admin');
$sid = $user['id_sekolah'] ?? $user['school_id'];
$isSuper = ($user['peran'] ?? $user['role']) === 'super_admin';

$scopeSql = $isSuper ? '1=1' : 'u.id_sekolah = :sid';
$params = $isSuper ? [] : [':sid' => $sid];

$rows = db()->prepare(
    "SELECT u.nama, u.kode, c.nama AS kelas,
            a.skor_total, a.skor_total AS total_score,
            a.skor_rata, a.skor_rata AS average_score,
            a.level_keseluruhan, a.level_keseluruhan AS overall_level,
            a.status_layanan, a.dibuat
     FROM pengguna u
     LEFT JOIN kelas c ON c.id = u.id_kelas
     LEFT JOIN asesmen a ON a.id_pengguna = u.id
     WHERE u.peran = 'siswa' AND $scopeSql
     ORDER BY c.nama, u.nama, a.dibuat DESC"
);
$rows->execute($params);
$rows = $rows->fetchAll();

// Branding
$brand = db()->prepare('SELECT id_sekolah, nama_portal, subjudul, dinas_induk, dinas_induk AS header_dept, nama_institusi, nama_institusi AS institution_name, alamat, alamat AS address, telepon, email, nama_kepala, nama_kepala AS principal_name, nip_kepala, nip_kepala AS principal_nip, tahun_ajaran, tahun_ajaran AS academic_year, teks_kaki, teks_kaki AS footer_text FROM identitas_sekolah WHERE id_sekolah = ?');
$brand->execute([$sid ?: 0]);
$b = $brand->fetch() ?: [];
$school = db()->prepare('SELECT * FROM sekolah WHERE id = ?');
$school->execute([$sid ?: 0]);
$sch = $school->fetch() ?: [];
$guru = db()->prepare('SELECT nama, nip FROM pengguna WHERE id = ?');
$guru->execute([$user['id']]);
$g = $guru->fetch();

layout_head('guru-laporan', $user, 'Cetak Laporan Resmi');
?>
<div class="card no-print">
    <h2>Pratinjau Laporan</h2>
    <p style="font-size:.85rem;color:var(--teks-soft)">Gunakan tombol cetak (Ctrl+P). Data mengikuti branding sekolah pada menu Laporan &amp; Branding.</p>
    <button class="btn" onclick="window.print()">Cetak / Simpan PDF</button>
</div>

<div class="card">
    <div class="report-head">
        <p style="font-size:.8rem"><?= e($b['header_dept'] ?? 'Dinas Pendidikan') ?></p>
        <h2><?= e($b['institution_name'] ?? 'Unit Pelayanan BK') ?></h2>
        <p><?= e($b['address'] ?? '') ?></p>
        <h3 style="margin-top:.6rem">LAPORAN HASIL ASESMEN TEKANAN SITUASI SOSIAL</h3>
        <p><?= e($b['academic_year'] ?? '') ?></p>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>No</th><th>Nama</th><th>Kode</th><th>Kelas</th><th>Skor</th><th>Rata</th><th>Level</th><th>Status Layanan</th></tr>
            </thead>
            <tbody>
            <?php $n = 0; foreach ($rows as $r): $n++; ?>
                <tr>
                    <td><?= $n ?></td>
                    <td><?= e($r['nama']) ?></td>
                    <td><?= e($r['kode']) ?></td>
                    <td><?= e($r['kelas'] ?? '-') ?></td>
                    <td><?= $r['total_score'] !== null ? (int) $r['total_score'] : '-' ?></td>
                    <td><?= $r['average_score'] !== null ? e((string) $r['average_score']) : '-' ?></td>
                    <td><?= e($r['overall_level'] ?? '-') ?></td>
                    <td><?= e($r['status_layanan'] ?? 'Belum Asesmen') ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$n) echo empty_row(8, "Belum ada data."); ?>
            </tbody>
        </table>
    </div>

    <div class="sign-row">
        <div class="sign">
            <p>Mengetahui,<br>Kepala Sekolah</p>
            <div class="space"></div>
            <strong><?= e($b['principal_name'] ?? '-') ?></strong><br>
            <small>NIP. <?= e($b['principal_nip'] ?? '-') ?></small>
        </div>
        <div class="sign">
            <p><?= date('d F Y') ?><br>Guru Bimbingan &amp; Konseling</p>
            <div class="space"></div>
            <strong><?= e($g['nama'] ?? '-') ?></strong><br>
            <small>NIP. <?= e($g['nip'] ?: '-') ?></small>
        </div>
    </div>
    <p style="text-align:center;font-size:.72rem;color:var(--teks-soft);margin-top:1.5rem"><?= e($b['footer_text'] ?? '') ?></p>
</div>
<?php layout_foot(); ?>
