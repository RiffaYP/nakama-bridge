<?php
// Layout helper: sidebar + topbar mengikuti prototype Nakama Bridge.
declare(strict_types=1);
require_once __DIR__ . '/auth.php';

function nav_items(string $role): array
{
    $siswa = [
        ['beranda', 'Beranda Portal', 'siswa/dashboard.php'],
        ['materi', 'Ruang Materi', 'siswa/materi.php'],
        ['asesmen', 'Asesmen 16 Butir', 'siswa/asesmen.php'],
        ['hasil', 'Hasil Asesmen', 'siswa/hasil.php'],
        ['modul', 'Modul Pertemanan', 'siswa/modul.php'],
        ['kartu', 'Kartu Dukungan', 'siswa/kartu.php'],
        ['konseling', 'Konseling Privat', 'siswa/konseling.php'],
        ['siswa-multiplatform', 'Panduan Perangkat', 'siswa/multiplatform.php'],
        ['profil', 'Profil Akun', 'siswa/profil.php'],
    ];
    $guru = [
        ['guru-dashboard', 'Dasbor Agregat BK', 'guru/dashboard.php'],
        ['guru-asesmen', 'Respon & Data Siswa', 'guru/asesmen.php'],
        ['guru-konseling', 'Jadwal Konseling', 'guru/konseling.php'],
        ['guru-materi', 'Ruang Materi', 'guru/materi.php'],
        ['guru-laporan', 'Cetak Laporan Resmi', 'guru/laporan.php'],
        ['guru-sheets', 'Google Sheets', 'guru/sheets.php'],
        ['guru-multiplatform', 'Setup Multi-OS', 'guru/multiplatform.php'],
    ];
    $admin = [
        ['admin-dashboard', 'Manajemen Pengguna', 'admin/dashboard.php'],
        ['admin-classes', 'Jumlah Kelas', 'admin/classes.php'],
        ['admin-notifications', 'Pengumuman & Notifikasi', 'admin/notifikasi.php'],
        ['admin-data', 'Pengelolaan Data Layanan', 'admin/data.php'],
        ['admin-branding', 'Laporan & Branding', 'admin/branding.php'],
        ['admin-sheets', 'Google Sheets', 'admin/sheets.php'],
        ['admin-agregat', 'Dasbor Agregat BK', 'guru/dashboard.php'],
        ['admin-materi', 'Ruang Materi', 'guru/materi.php'],
        ['admin-multiplatform', 'Setup Multi-OS', 'admin/multiplatform.php'],
    ];
    $super = [['admin-schools', 'Manajemen Sekolah', 'admin/schools.php']];

    if ($role === 'siswa') return $siswa;
    if ($role === 'guru') return $guru;
    if ($role === 'super_admin') return array_merge($admin, $super);
    return $admin;
}

function role_label(string $role): string
{
    return [
        'siswa' => 'Peserta Didik',
        'guru' => 'Guru BK',
        'admin' => 'Admin Pusat',
        'super_admin' => 'Admin Pusat',
    ][$role] ?? $role;
}

// Label kelas pengguna (untuk kartu identitas sidebar).
function user_kelas_label(array $user): string
{
    if (empty($user['class_id'])) return '';
    static $cache = [];
    $cid = (int) $user['class_id'];
    if (!array_key_exists($cid, $cache)) {
        $st = db()->prepare('SELECT nama FROM classes WHERE id = ?');
        $st->execute([$cid]);
        $cache[$cid] = (string) ($st->fetchColumn() ?: '');
    }
    return $cache[$cid];
}

// Baris kosong untuk tabel.
function empty_row(int $colspan, string $msg): string
{
    return '<tr><td colspan="' . $colspan . '" class="empty-cell">' . e($msg) . '</td></tr>';
}

// Format tanggal-waktu Indonesia yang ringkas & konsisten (tidak menampilkan raw SQL).
function format_datetime_text(?string $ts): string
{
    if (!$ts) return '-';
    $t = strtotime($ts);
    if ($t === false) return e($ts);
    $bln = [1=>'Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    return date('j', $t) . ' ' . $bln[(int) date('n', $t)] . ' ' . date('Y, H:i', $t);
}

function format_datetime_cell(?string $ts): string
{
    if (!$ts) return '-';
    $t = strtotime($ts);
    if ($t === false) return e($ts);
    $bln = [1=>'Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    $tgl = date('j', $t) . ' ' . $bln[(int) date('n', $t)] . ' ' . date('Y', $t);
    $jam = date('H:i', $t);
    return '<div class="cell-main cell-nowrap">' . e($tgl) . '</div><div class="cell-sub cell-nowrap">' . e($jam) . '</div>';
}

// Navigasi halaman tabel (pagination 1 / N) yang ringkas & konsisten.
function render_pager(int $page, int $totalPages, int $totalRows, int $perPage, string $baseHref): void
{
    if ($totalRows <= 0) return;
    $from = ($page - 1) * $perPage + 1;
    $to   = min($totalRows, $page * $perPage);
    $sep  = str_contains($baseHref, '?') ? '&' : '?';
    $prevHref = $baseHref . ($page - 1 > 1 ? $sep . 'page=' . ($page - 1) : '');
    $nextHref = $baseHref . $sep . 'page=' . ($page + 1);
    ?>
    <div class="pager" aria-label="Navigasi halaman data">
        <span class="pager-info">Menampilkan <?= $from ?>-<?= $to ?> dari <?= $totalRows ?> data</span>
        <div class="pager-controls">
            <?php if ($page > 1): ?>
                <a class="pager-btn" href="<?= e($prevHref) ?>" aria-label="Halaman sebelumnya">
                    <svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
                    <span>Sebelumnya</span>
                </a>
            <?php else: ?>
                <span class="pager-btn disabled" aria-disabled="true">
                    <svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
                    <span>Sebelumnya</span>
                </span>
            <?php endif; ?>
            <span class="pager-num"><?= $page ?> / <?= $totalPages ?></span>
            <?php if ($page < $totalPages): ?>
                <a class="pager-btn" href="<?= e($nextHref) ?>" aria-label="Halaman berikutnya">
                    <span>Berikutnya</span>
                    <svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 18l6-6-6-6"/></svg>
                </a>
            <?php else: ?>
                <span class="pager-btn disabled" aria-disabled="true">
                    <span>Berikutnya</span>
                    <svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 18l6-6-6-6"/></svg>
                </span>
            <?php endif; ?>
        </div>
    </div>
    <?php
}

function layout_head(string $active, array $user, string $title): void
{
    $items = nav_items($user['role']);
    $flash = take_flash();
    $roleLabel = role_label($user['role']);
    $kelas = user_kelas_label($user);
    $initials = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', 'NAKAMA BRIDGE'), 0, 2) ?: 'NB');
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#0B3B24">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="Nakama Bridge">
    <meta name="format-detection" content="telephone=no">
    <title><?= e($title) ?> - Nakama Bridge</title>
    <link rel="manifest" href="<?= e(base_url('manifest.json')) ?>">
    <link rel="apple-touch-icon" href="<?= e(base_url('assets/icon.svg')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>">
</head>
<body>
<div class="layout">
    <aside class="sidebar" id="sidebar" aria-label="Menu utama">
        <div class="sidebar-inner">
            <div class="sidebar-top">
                <a href="<?= e(base_url($items[0][2])) ?>" class="brand-row">
                    <span class="brand-logo"><?= e($initials) ?></span>
                    <span class="brand-name">NAKAMA BRIDGE</span>
                </a>

                <div class="user-card">
                    <div class="user-role"><?= e($roleLabel) ?></div>
                    <div class="user-name" title="<?= e($user['nama']) ?>"><?= e($user['nama']) ?></div>
                    <div class="user-id"><?= e($user['kode']) ?><?= $kelas ? ' &middot; ' . e($kelas) : '' ?></div>
                </div>

                <nav class="nav" aria-label="Navigasi utama">
                    <?php foreach ($items as [$id, $label, $href]): ?>
                        <a href="<?= e(base_url($href)) ?>" class="nav-link<?= $id === $active ? ' active' : '' ?>"><?= e($label) ?></a>
                    <?php endforeach; ?>
                </nav>
            </div>

            <div class="sidebar-foot">
                <button type="button" class="sidebar-help" onclick="openPanduan()">
                    <svg class="help-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                    <span>Panduan Layanan BK</span>
                </button>
            </div>
        </div>
    </aside>

    <div class="main">
        <header class="topbar">
            <div class="crumb">
                <button class="menu-toggle" type="button" aria-label="Buka menu navigasi" aria-expanded="false" aria-controls="sidebar" onclick="toggleSidebar(this)"><svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M3 12h18M3 18h18"/></svg></button>
                <span class="crumb-role"><?= e($roleLabel) ?></span>
                <span class="crumb-sep">/</span>
                <span class="crumb-page"><?= e($title) ?></span>
            </div>
            <div class="topbar-actions">
                <form method="post" action="<?= e(base_url('logout.php')) ?>" style="margin:0">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn-logout" style="border:none;font:inherit;cursor:pointer">
                        <svg class="ic" viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg> Keluar
                    </button>
                </form>
            </div>
        </header>

        <nav class="mobile-nav" aria-label="Navigasi cepat mobile">
            <?php foreach ($items as [$id, $label, $href]): ?>
                <a href="<?= e(base_url($href)) ?>" class="mobile-link<?= $id === $active ? ' active' : '' ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>

        <main class="content">
            <?php if ($flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible toast-flash" role="status" aria-live="polite">
                    <span><?= e($flash['msg']) ?></span>
                    <button type="button" class="alert-close" aria-label="Tutup pemberitahuan">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>
                </div>
            <?php endif; ?>
    <?php
}

function layout_foot(): void
{
    ?>
        </main>
    </div>
</div>
<?php require __DIR__ . '/panduan_modal.php'; ?>
<script src="<?= e(base_url('assets/js/app.js')) ?>"></script>
</body>
</html>
    <?php
}
