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
    "SELECT u.kode, u.nama, c.nama AS kelas, a.total_score, a.average_score, a.overall_level, a.status_layanan, a.dibuat
     FROM assessments a
     JOIN users u ON u.id = a.user_id
     LEFT JOIN classes c ON c.id = u.class_id
     WHERE $scopeSql
     ORDER BY a.dibuat DESC"
);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$googleReady = google_is_configured();
$sheetsPath  = 'guru/sheets.php';
$navId       = 'guru-sheets';
require __DIR__ . '/../includes/sheets_view.php';
