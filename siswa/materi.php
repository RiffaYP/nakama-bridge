<?php
// Ruang materi: 5 materi inti + materi sekolah, tandai selesai + catatan.
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/materials_data.php';
set_subfolder_depth();

$user = require_role('siswa');

// Sinkron: isi konten_json untuk materi inti yang belum terisi (migrasi data prototype).
$core = core_materials();
$byTitle = [];
foreach ($core as $c) { $byTitle[$c['title']] = $c; }
$sid = $user['id_sekolah'] ?? $user['school_id'];
$mats = db()->prepare('SELECT id, id_sekolah, judul, judul AS title, kategori, kategori AS category, durasi_menit, durasi_menit AS duration_min, ringkasan, ringkasan AS summary, referensi, referensi AS reference, inti, inti AS is_core, konten_json, konten_json AS sections_json, pertanyaan_refleksi, pertanyaan_refleksi AS reflection_prompt, tab_anjuran, tab_anjuran AS suggested_tab, dibuat FROM materi WHERE id_sekolah IS NULL OR id_sekolah = ? ORDER BY inti DESC, id ASC');
$mats->execute([$sid]);
$allMats = $mats->fetchAll();
foreach ($allMats as &$m) {
    if ($m['is_core'] && empty($m['sections_json']) && isset($byTitle[$m['title']])) {
        $payload = json_encode([
            'sections' => $byTitle[$m['title']]['sections'],
            'quote' => $byTitle[$m['title']]['quote'] ?? null,
        ], JSON_UNESCAPED_UNICODE);
        db()->prepare('UPDATE materi SET konten_json = ? WHERE id = ?')->execute([$payload, $m['id']]);
        $m['sections_json'] = $payload;
        $m['konten_json'] = $payload;
    }
}
unset($m);

// Aksi: tandai selesai + simpan catatan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $mid = (int) ($_POST['material_id'] ?? 0);
    $retKat = trim($_POST['kategori'] ?? 'Semua');
    $retQ   = trim($_POST['q'] ?? '');
    $done = isset($_POST['selesai']) ? 1 : 0;
    $note = trim($_POST['catatan'] ?? '');
    if ($mid > 0) {
        $sid = $user['id_sekolah'] ?? $user['school_id'];
        db()->prepare(
            "INSERT INTO kemajuan (id_pengguna, id_sekolah, jenis, id_referensi, selesai, catatan)
             VALUES (?, ?, 'materi', ?, ?, ?)
             ON DUPLICATE KEY UPDATE selesai = VALUES(selesai), catatan = VALUES(catatan)"
        )->execute([$user['id'], $sid, (string) $mid, $done, $note]);
        flash('Progres materi disimpan.');
    }
    $qs = array_filter(['id' => $mid, 'kategori' => $retKat !== 'Semua' ? $retKat : null, 'q' => $retQ !== '' ? $retQ : null], fn($v) => $v !== null);
    redirect('siswa/materi.php' . ($qs ? '?' . http_build_query($qs) : ''));
}

// Progres per materi
$progRows = db()->prepare("SELECT id_referensi AS ref_id, id_referensi, selesai, catatan FROM kemajuan WHERE id_pengguna = ? AND jenis='materi'");
$progRows->execute([$user['id']]);
$prog = [];
foreach ($progRows->fetchAll() as $p) { $prog[$p['ref_id']] = $p; }

// Filter kategori + pencarian
$kategori = $_GET['kategori'] ?? 'Semua';
$cari = trim($_GET['q'] ?? '');
$cats = array_values(array_unique(array_column($allMats, 'category')));
$filtered = array_values(array_filter($allMats, function ($m) use ($kategori, $cari) {
    if ($kategori !== 'Semua' && $m['category'] !== $kategori) return false;
    if ($cari !== '' && stripos($m['title'] . ' ' . $m['summary'], $cari) === false) return false;
    return true;
}));

// Pertahankan materi yang sedang dibuka (filter kategori & pencarian hanya menyaring daftar kiri);
// pilih item pertama hanya bila belum ada id yang dibuka atau id tidak ditemukan.
$reqId  = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$active = null;
if ($reqId > 0) {
    foreach ($allMats as $m) { if ((int) $m['id'] === $reqId) { $active = $m; break; } }
}
if (!$active) {
    $active = $filtered[0] ?? ($allMats[0] ?? null);
}
$activeId = $active ? (int) $active['id'] : 0;

$payload = $active && !empty($active['sections_json']) ? json_decode($active['sections_json'], true) : null;

$materiHref = static function (?int $id, string $kat, string $q): string {
    $p = [];
    if ($id && $id > 0) $p['id'] = $id;
    $p['kategori'] = $kat;
    if ($q !== '') $p['q'] = $q;
    return 'materi.php?' . http_build_query($p);
};

layout_head('materi', $user, 'Ruang Materi');
?>
<div class="card">
    <div class="section-eyebrow">Ruang Materi Khusus &middot; Bimbingan &amp; Konseling</div>
    <h2 class="page-title">Pustaka Materi Jembatan Pertemanan &amp; Proposal BK</h2>
    <p style="color:var(--teks-soft);font-size:.9rem;max-width:640px;margin-top:.3rem">
        Kumpulan materi terstruktur dari Proposal Nakama Bridge (landasan ilmiah, perspektif BK Islam, empat modul pertemanan, dan etika privasi).
    </p>
</div>

<div id="materiWorkspace">
<form method="get" class="materi-filter">
    <div class="materi-cats">
        <a href="<?= e($materiHref($activeId, 'Semua', $cari)) ?>" class="chip<?= $kategori === 'Semua' ? ' active' : '' ?>" data-materi-nav="cat">Semua</a>
        <?php foreach ($cats as $c): ?>
            <a href="<?= e($materiHref($activeId, $c, $cari)) ?>" class="chip<?= $kategori === $c ? ' active' : '' ?>" data-materi-nav="cat"><?= e($c) ?></a>
        <?php endforeach; ?>
    </div>
    <div class="materi-search">
        <svg class="ic" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
        <input type="text" name="q" value="<?= e($cari) ?>" placeholder="Cari topik materi...">
        <input type="hidden" name="kategori" value="<?= e($kategori) ?>">
        <?php if ($activeId): ?><input type="hidden" name="id" value="<?= $activeId ?>"><?php endif; ?>
    </div>
</form>

<div class="grid materi-layout" style="align-items:start">
    <div class="materi-list">
        <?php $no = 1; foreach ($filtered as $m): $p = $prog[(string) $m['id']] ?? null; $is = (int) $m['id'] === $activeId; ?>
            <a href="<?= e($materiHref((int) $m['id'], $kategori, $cari)) ?>" class="materi-item<?= $is ? ' active' : '' ?>" data-materi-nav="item">
                <div class="materi-item-code"><?= str_pad((string) $no, 2, '0', STR_PAD_LEFT) ?> &middot; <?= e($m['category']) ?></div>
                <strong><?= e($m['title']) ?></strong>
                <div class="materi-item-meta"><svg class="ic" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg> <?= (int) $m['duration_min'] ?> menit baca</div>
                <?php if ($p && $p['selesai']): ?><span class="badge badge-low">Selesai</span><?php endif; ?>
            </a>
        <?php $no++; endforeach; ?>
        <?php if (!$filtered): ?><p style="color:var(--teks-soft);font-size:.85rem;padding:1rem">Tidak ada materi pada kategori/pencarian ini.</p><?php endif; ?>
    </div>

    <div class="card" id="materiReader" style="margin:0">
        <?php if (!$active): ?>
            <p>Belum ada materi.</p>
        <?php else: ?>
            <p class="materi-meta" style="font-size:.78rem;color:var(--teks-soft);margin-bottom:.2rem"><?= e($active['category']) ?> &middot; Estimasi <?= (int) $active['duration_min'] ?> menit</p>
            <h2><?= e($active['title']) ?></h2>
            <p style="margin:.6rem 0"><?= e($active['summary']) ?></p>
            <?php if (!empty($active['reference'])): ?>
                <p class="materi-meta" style="font-size:.78rem;color:var(--teks-soft)"><em>Rujukan: <?= e($active['reference']) ?></em></p>
            <?php endif; ?>

            <?php if ($payload): ?>
                <?php foreach (($payload['sections'] ?? []) as $sec): ?>
                    <h3><?= e($sec['heading']) ?></h3>
                    <?php foreach (($sec['paragraphs'] ?? []) as $para): ?><p style="margin-bottom:.5rem"><?= e($para) ?></p><?php endforeach; ?>
                    <?php if (!empty($sec['keyPoints'])): ?>
                        <ul style="margin:.4rem 0 .8rem 1.2rem"><?php foreach ($sec['keyPoints'] as $kp): ?><li><?= e($kp) ?></li><?php endforeach; ?></ul>
                    <?php endif; ?>
                    <?php if (!empty($sec['table'])): ?>
                        <div class="table-wrap">
                            <table>
                                <thead><tr><?php foreach ($sec['table']['headers'] as $h): ?><th><?= e($h) ?></th><?php endforeach; ?></tr></thead>
                                <tbody><?php foreach ($sec['table']['rows'] as $row): ?><tr><?php foreach ($row as $cell): ?><td><?= e((string) $cell) ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
                <?php if (!empty($payload['quote'])): ?>
                    <blockquote style="border-left:4px solid var(--emas);padding:.6rem 1rem;background:var(--hijau-50);border-radius:0 8px 8px 0;margin:.8rem 0">
                        <strong><?= e($payload['quote']['label']) ?></strong>
                        <p style="font-style:italic">"<?= e($payload['quote']['text']) ?>"</p>
                        <small style="color:var(--teks-soft)"><?= e($payload['quote']['source'] ?? '') ?></small>
                    </blockquote>
                <?php endif; ?>
            <?php endif; ?>

            <?php if (!empty($active['reflection_prompt'])): ?>
                <div style="background:#fbfaf7;border:1px solid var(--garis);border-left:3px solid #b45309;border-radius:10px;padding:.85rem 1rem;margin:.9rem 0">
                    <strong style="font-size:.85rem;color:var(--teks)">Refleksi:</strong>
                    <p style="font-size:.85rem;color:var(--teks-soft);margin-top:.2rem"><?= e($active['reflection_prompt']) ?></p>
                </div>
            <?php endif; ?>

            <?php $ap = $prog[(string) $active['id']] ?? null; ?>
            <form method="post" style="margin-top:1rem;border-top:1px solid var(--garis);padding-top:1rem">
                <?= csrf_field() ?>
                <input type="hidden" name="material_id" value="<?= (int) $active['id'] ?>">
                <input type="hidden" name="kategori" value="<?= e($kategori) ?>">
                <input type="hidden" name="q" value="<?= e($cari) ?>">
                <label>Catatan Refleksi Pribadi</label>
                <textarea name="catatan" placeholder="Tulis refleksi Anda..."><?= e($ap['catatan'] ?? '') ?></textarea>
                <label style="display:flex;align-items:center;gap:.5rem;margin-top:.8rem">
                    <input type="checkbox" name="selesai" value="1" style="width:auto" <?= ($ap && $ap['selesai']) ? 'checked' : '' ?>>
                    Tandai materi ini telah selesai dipelajari
                </label>
                <button class="btn" type="submit" style="margin-top:.8rem">Simpan Progres</button>
            </form>
        <?php endif; ?>
    </div>
</div>
</div>
<?php layout_foot(); ?>
