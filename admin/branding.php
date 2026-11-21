<?php
// Laporan & Branding (nama portal, institusi, kepala sekolah, footer laporan).
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
set_subfolder_depth();

$user = require_role('admin', 'super_admin');
$sid = $user['id_sekolah'] ?? $user['school_id'];
$isSuper = ($user['peran'] ?? $user['role']) === 'super_admin';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $targetSchool = $isSuper && isset($_POST['school_id']) ? (int) $_POST['school_id'] : $sid;
    $fieldsMap = [
        'nama_portal'    => trim($_POST['portal_name'] ?? ''),
        'subjudul'       => trim($_POST['subtitle'] ?? ''),
        'dinas_induk'    => trim($_POST['header_dept'] ?? ''),
        'nama_institusi' => trim($_POST['institution_name'] ?? ''),
        'alamat'         => trim($_POST['address'] ?? ''),
        'telepon'        => trim($_POST['phone'] ?? ''),
        'email'          => trim($_POST['email'] ?? ''),
        'nama_kepala'    => trim($_POST['principal_name'] ?? ''),
        'nip_kepala'     => trim($_POST['principal_nip'] ?? ''),
        'tahun_ajaran'   => trim($_POST['academic_year'] ?? ''),
        'teks_kaki'      => trim($_POST['footer_text'] ?? ''),
    ];

    $exists = db()->prepare('SELECT 1 FROM identitas_sekolah WHERE id_sekolah = ?');
    $exists->execute([$targetSchool]);
    if ($exists->fetchColumn()) {
        $set = implode(', ', array_map(fn($f) => "$f = :$f", array_keys($fieldsMap)));
        $params = $fieldsMap;
        $params['id_sekolah'] = $targetSchool;
        db()->prepare("UPDATE identitas_sekolah SET $set WHERE id_sekolah = :id_sekolah")->execute($params);
    } else {
        $cols = array_merge(['id_sekolah'], array_keys($fieldsMap));
        $ph = array_map(fn($c) => ':' . $c, $cols);
        $params = $fieldsMap;
        $params['id_sekolah'] = $targetSchool;
        db()->prepare('INSERT INTO identitas_sekolah (' . implode(',', $cols) . ') VALUES (' . implode(',', $ph) . ')')->execute($params);
    }

    // Sinkron identitas kepala sekolah ke tabel sekolah juga
    db()->prepare('UPDATE sekolah SET kepala_nama = ?, kepala_nip = ? WHERE id = ?')
        ->execute([$fieldsMap['nama_kepala'], $fieldsMap['nip_kepala'], $targetSchool]);

    log_activity('branding_update', 'school=' . $targetSchool);
    flash('Branding & laporan diperbarui.');
    redirect('admin/branding.php');
}

// Muat branding (super admin bisa pilih sekolah via query)
$editSchool = $isSuper && isset($_GET['school']) ? (int) $_GET['school'] : $sid;
$st = db()->prepare('SELECT id_sekolah, nama_portal, nama_portal AS portal_name, subjudul, subjudul AS subtitle, dinas_induk, dinas_induk AS header_dept, nama_institusi, nama_institusi AS institution_name, alamat, alamat AS address, telepon, telepon AS phone, email, nama_kepala, nama_kepala AS principal_name, nip_kepala, nip_kepala AS principal_nip, tahun_ajaran, tahun_ajaran AS academic_year, teks_kaki, teks_kaki AS footer_text FROM identitas_sekolah WHERE id_sekolah = ?');
$st->execute([$editSchool ?: 0]);
$b = $st->fetch() ?: [
    'portal_name' => 'NAKAMA BRIDGE', 'subtitle' => 'Sistem Informasi Layanan Bimbingan & Konseling Sekolah',
    'header_dept' => '', 'institution_name' => '', 'address' => '', 'phone' => '', 'email' => '',
    'principal_name' => '', 'principal_nip' => '', 'academic_year' => '', 'footer_text' => '',
];
$schools = [];
if ($isSuper) { $schools = db()->query('SELECT id, nama FROM sekolah ORDER BY nama')->fetchAll(); }

layout_head('admin-branding', $user, 'Laporan & Branding');
?>
<?php if ($isSuper): ?>
<div class="card">
    <h2>Pilih Sekolah</h2>
    <form method="get">
        <select name="school" onchange="this.form.submit()">
            <?php foreach ($schools as $s): ?>
                <option value="<?= (int) $s['id'] ?>" <?= (int) $s['id'] === $editSchool ? 'selected' : '' ?>><?= e($s['nama']) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
</div>
<?php endif; ?>

<div class="card">
    <div class="section-eyebrow">Pelaporan Resmi &amp; Ekspor Data</div>
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:.8rem;margin-top:.3rem">
        <div>
            <h2 style="margin:0">Dokumen Rekapitulasi dan Pengaturan Branding Instansi</h2>
            <p style="color:var(--teks-soft);font-size:.85rem;margin-top:.2rem">Unduh rekapitulasi asesmen (CSV) atau cetak dokumen resmi dengan kop dan identitas instansi.</p>
        </div>
        <div style="display:flex;gap:.5rem;flex-wrap:wrap">
            <a class="btn btn-ghost" href="sheets.php?csv=1">
                <svg class="ic" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M7 10l5 5 5-5"/><path d="M12 15V3"/></svg>
                Unduh Rekap CSV
            </a>
            <a class="btn" href="../guru/laporan.php" target="_blank">
                <svg class="ic" viewBox="0 0 24 24"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                Pratinjau &amp; Cetak Laporan
            </a>
        </div>
    </div>
</div>

<div class="card">
    <h2>Pengaturan Branding Portal &amp; Identitas Laporan</h2>
    <p style="color:var(--teks-soft);font-size:.82rem;margin-bottom:.3rem">Perubahan diterapkan pada header portal, halaman masuk, catatan kaki, dan kop laporan resmi.</p>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="school_id" value="<?= (int) $editSchool ?>">
        <div class="grid grid-2">
            <div><label>Nama Portal / Aplikasi</label><input name="portal_name" value="<?= e($b['portal_name']) ?>"></div>
            <div><label>Subjudul / Deskripsi Singkat Portal</label><input name="subtitle" value="<?= e($b['subtitle']) ?>"></div>
        </div>
        <div class="grid grid-2">
            <div><label>Kop Dinas / Kementerian</label><input name="header_dept" value="<?= e($b['header_dept']) ?>"></div>
            <div><label>Nama Satuan Pendidikan / Sekolah</label><input name="institution_name" value="<?= e($b['institution_name']) ?>"></div>
        </div>
        <label>Alamat Instansi</label>
        <input name="address" value="<?= e($b['address']) ?>">
        <div class="grid grid-3">
            <div><label>Telepon Resmi</label><input name="phone" value="<?= e($b['phone']) ?>"></div>
            <div><label>Email</label><input name="email" value="<?= e($b['email']) ?>"></div>
            <div><label>Tahun Ajaran</label><input name="academic_year" value="<?= e($b['academic_year']) ?>"></div>
        </div>
        <div class="grid grid-2">
            <div><label>Nama Kepala Sekolah</label><input name="principal_name" value="<?= e($b['principal_name']) ?>"></div>
            <div><label>NIP Kepala Sekolah</label><input name="principal_nip" value="<?= e($b['principal_nip']) ?>"></div>
        </div>
        <label>Footer Laporan</label>
        <input name="footer_text" value="<?= e($b['footer_text']) ?>">
        <button class="btn" type="submit" style="margin-top:1rem">Simpan Perubahan</button>
    </form>
</div>
<?php layout_foot(); ?>
