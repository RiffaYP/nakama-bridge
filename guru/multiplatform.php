<?php
// Setup Multi-OS (Guru BK).
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
set_subfolder_depth();
$user = require_role('guru', 'admin', 'super_admin');
$navId = ($user['peran'] ?? $user['role']) === 'guru' ? 'guru-multiplatform' : 'admin-multiplatform';
require __DIR__ . '/../includes/multiplatform_view.php';