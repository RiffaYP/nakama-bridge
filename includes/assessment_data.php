<?php
// Data master 4 indikator + 16 butir asesmen + fungsi skoring/interpretasi.
declare(strict_types=1);

function load_indicators(): array
{
    static $c = null;
    if ($c === null) {
        $c = db()->query('SELECT id, nama, nama_pendek, nama_pendek AS short_name, deskripsi FROM indikator ORDER BY id')->fetchAll();
    }
    return $c;
}

function load_items(): array
{
    static $c = null;
    if ($c === null) {
        $c = db()->query('SELECT id, id_indikator, id_indikator AS indicator_id, pernyataan, pernyataan AS statement, deskripsi_kategori, deskripsi_kategori AS category_desc FROM butir_asesmen ORDER BY id')->fetchAll();
    }
    return $c;
}

const ANSWER_SCALE = [
    1 => ['label' => 'Sangat Tidak Setuju (STS)', 'short' => 'STS', 'tone' => 'low'],
    2 => ['label' => 'Tidak Setuju (TS)',        'short' => 'TS',  'tone' => 'mid-low'],
    3 => ['label' => 'Setuju (S)',               'short' => 'S',   'tone' => 'mid-high'],
    4 => ['label' => 'Sangat Setuju (SS)',       'short' => 'SS',  'tone' => 'high'],
];

// Indikator avg: <=2 Rendah, <=3 Sedang, >3 Tinggi
function level_from_avg(float $avg): string
{
    if ($avg <= 2.0) return 'Rendah';
    if ($avg <= 3.0) return 'Sedang';
    return 'Tinggi';
}

/**
 * Hitung skor dari jawaban [item_id => 1..4].
 * Mengembalikan: total, average, overall_level, status_layanan, indicator_scores[].
 */
function compute_assessment(array $answers): array
{
    $items = load_items();
    $indicators = load_indicators();
    $n = count($items);

    $total = 0;
    foreach ($answers as $v) {
        $total += (int) $v;
    }
    $average = $n > 0 ? round($total / $n, 2) : 0.0;

    $grouped = [];
    foreach ($items as $it) {
        $grouped[$it['indicator_id']][] = (int) ($answers[$it['id']] ?? 0);
    }

    $indicatorScores = [];
    foreach ($indicators as $ind) {
        $vals = array_filter($grouped[$ind['id']] ?? [], fn($v) => $v > 0);
        $cnt = max(1, count($vals));
        $sum = array_sum($vals);
        $avg = round($sum / $cnt, 2);
        $indicatorScores[] = [
            'indicator_id'   => (int) $ind['id'],
            'indicator_name' => $ind['nama'],
            'short_name'     => $ind['short_name'],
            'total'          => $sum,
            'average'        => $avg,
            'level'          => level_from_avg($avg),
        ];
    }

    $overall = level_from_avg($average);
    return [
        'total'            => $total,
        'average'          => $average,
        'band'             => $overall,
        'overall_level'    => $overall,
        'status_layanan'   => $overall === 'Tinggi' ? 'Perlu Konseling Khusus' : 'Belum Diperiksa',
        'indicator_scores' => $indicatorScores,
    ];
}
