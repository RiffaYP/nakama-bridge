<?php
// Panduan Perangkat (Siswa).
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
set_subfolder_depth();
$user = require_role('siswa');
$navId = 'siswa-multiplatform';
require __DIR__ . '/../includes/multiplatform_view.php';