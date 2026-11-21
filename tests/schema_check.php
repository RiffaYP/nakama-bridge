<?php
declare(strict_types=1);

$schema = file_get_contents(__DIR__ . '/../database.sql');
$seed = file_get_contents(__DIR__ . '/../seed.sql');

$expectedTables = [
    'sekolah', 'kelas', 'pengguna', 'indikator', 'butir_asesmen',
    'asesmen', 'jawaban_asesmen', 'konseling', 'kartu_teman', 'reaksi_kartu',
    'materi', 'kemajuan', 'komitmen', 'notifikasi',
    'identitas_sekolah', 'log_aktivitas'
];

foreach ($expectedTables as $t) {
    assert(str_contains($schema, "CREATE TABLE IF NOT EXISTS {$t} "), "Tabel {$t} tidak ada di database.sql");
}

$oldTables = [
    'users', 'schools', 'classes', 'assessments', 'assessment_answers',
    'counseling', 'peer_cards', 'materials', 'progress', 'commitments',
    'notifications', 'branding', 'activity_log'
];

$phpFiles = glob(__DIR__ . '/../*.php');
$phpFiles = array_merge($phpFiles, glob(__DIR__ . '/../admin/*.php'));
$phpFiles = array_merge($phpFiles, glob(__DIR__ . '/../guru/*.php'));
$phpFiles = array_merge($phpFiles, glob(__DIR__ . '/../siswa/*.php'));
$phpFiles = array_merge($phpFiles, glob(__DIR__ . '/../includes/*.php'));

foreach ($phpFiles as $file) {
    if (basename($file) === 'schema_check.php') continue;
    $content = file_get_contents($file);
    foreach ($oldTables as $old) {
        $pattern = '/\b(FROM|INTO|UPDATE|JOIN)\s+' . $old . '\b/i';
        if (preg_match($pattern, $content, $m)) {
            throw new RuntimeException("Old table {$old} still referenced in {$file}: {$m[0]}");
        }
    }
}

echo "OK: All schema checks and file references validated successfully.\n";
