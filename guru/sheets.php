<?php
// Google Sheets (Guru BK) - ekspor CSV & Google Sheets rekap asesmen.
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/google_oauth.php';
set_subfolder_depth();

$user = require_role('guru', 'admin', 'super_admin');
[$scopeSql, $params] = school_scope($user, 'a');

$stmt = db()->prepare(
    "SELECT u.kode, u.nama, c.nama AS kelas,
            a.skor_total, a.skor_total AS total_score,
            a.skor_rata, a.skor_rata AS average_score,
            a.level_keseluruhan, a.level_keseluruhan AS overall_level,
            a.status_layanan, a.dibuat
     FROM asesmen a
     JOIN pengguna u ON u.id = a.id_pengguna
     LEFT JOIN kelas c ON c.id = u.id_kelas
     WHERE $scopeSql
     ORDER BY a.dibuat DESC"
);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$googleReady = google_is_configured();
$sheetsPath  = 'guru/sheets.php';
$navId       = 'guru-sheets';
require __DIR__ . '/../includes/sheets_view.php';
