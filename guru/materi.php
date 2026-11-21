<?php
// Kelola materi sekolah (tambah/hapus). Materi inti read-only.
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/materials_data.php';
set_subfolder_depth();

$user = require_role('guru', 'admin', 'super_admin');
$sid = $user['id_sekolah'] ?? $user['school_id'];
$isSuper = ($user['peran'] ?? $user['role']) === 'super_admin';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $title = trim($_POST['title'] ?? '');
        $cat   = $_POST['category'] ?? 'Materi Sekolah';
        $dur   = max(1, (int) ($_POST['duration'] ?? 5));
        $sum   = trim($_POST['summary'] ?? '');
        $ref   = trim($_POST['reference'] ?? '');
        $schoolId = $isSuper && isset($_POST['school_id']) ? (int) $_POST['school_id'] : $sid;
        if ($title === '' || $sum === '' || !$schoolId) {
            flash('Judul dan ringkasan wajib diisi.', 'error');
        } else {
            $sections = json_encode([
                'sections' => [[
                    'heading' => $title,
                    'paragraphs' => [$sum],
                ]],
            ], JSON_UNESCAPED_UNICODE);
            db()->prepare(
                'INSERT INTO materi (id_sekolah, judul, kategori, durasi_menit, ringkasan, referensi, inti, konten_json)
                 VALUES (?, ?, ?, ?, ?, ?, 0, ?)'
            )->execute([$schoolId, $title, $cat, $dur, $sum, $ref, $sections]);
            log_activity('material_create', $title);
            flash('Materi sekolah ditambahkan.');
        }
        redirect('guru/materi.php');
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $scopeSql = $isSuper ? '1=1' : 'id_sekolah = :sid';
        $params = [':id' => $id];
        if (!$isSuper) { $params[':sid'] = $sid; }
        db()->prepare("DELETE FROM materi WHERE id=:id AND inti=0 AND $scopeSql")->execute($params);
        log_activity('material_delete', 'id=' . $id);
        flash('Materi dihapus.');
        redirect('guru/materi.php');
    }
}

$scopeSql = $isSuper ? '1=1' : '(id_sekolah = :sid OR id_sekolah IS NULL)';
$params = $isSuper ? [] : [':sid' => $sid];
$rows = db()->prepare("SELECT id, id_sekolah, judul, judul AS title, kategori, kategori AS category, durasi_menit, durasi_menit AS duration_min, ringkasan, ringkasan AS summary, referensi, referensi AS reference, inti, inti AS is_core, konten_json, konten_json AS sections_json, pertanyaan_refleksi, tab_anjuran, dibuat FROM materi WHERE $scopeSql ORDER BY inti DESC, id ASC");
$rows->execute($params);
$allMats = $rows->fetchAll();

// Sinkron sections_json untuk materi inti
$core = core_materials();
$byTitle = [];
foreach ($core as $c) { $byTitle[$c['title']] = $c; }
foreach ($allMats as &$m) {
    if ($m['is_core'] && empty($m['sections_json']) && isset($byTitle[$m['title']])) {
        $json = json_encode(['sections' => $byTitle[$m['title']]['sections'], 'quote' => $byTitle[$m['title']]['quote'] ?? null], JSON_UNESCAPED_UNICODE);
        db()->prepare('UPDATE materi SET konten_json = ? WHERE id = ?')->execute([$json, $m['id']]);
        $m['sections_json'] = $json;
        $m['konten_json'] = $json;
    }
}
unset($m);

// Filter kategori + pencarian + materi aktif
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
$payload  = $active && !empty($active['sections_json']) ? json_decode($active['sections_json'], true) : null;

$materiHref = static function (?int $id, string $kat, string $q): string {
    $p = [];
    if ($id && $id > 0) $p['id'] = $id;
    $p['kategori'] = $kat;
    if ($q !== '') $p['q'] = $q;
    return 'materi.php?' . http_build_query($p);
};

$navId = ($user['peran'] ?? $user['role']) === 'guru' ? 'guru-materi' : 'admin-materi';
$catList = ['Materi Sekolah','Dasar & Konsep','Keterampilan Pertemanan','Perspektif Islam','Etika & Privasi'];
layout_head($navId, $user, 'Ruang Materi');
?>
<div class="card">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-start;gap:1rem">
        <div>
            <div class="section-eyebrow">Ruang Materi Khusus &middot; Bimbingan &amp; Konseling</div>
            <h2 class="page-title">Pustaka Materi Jembatan Pertemanan &amp; Proposal BK</h2>
            <p style="color:var(--teks-soft);font-size:.9rem;max-width:560px;margin-top:.3rem">
                Kelola materi terstruktur Nakama Bridge: landasan ilmiah, perspektif BK Islam, empat modul pertemanan, dan etika privasi.
            </p>
        </div>
        <button class="btn btn-gold" type="button" onclick="document.getElementById('formMateri').scrollIntoView({behavior:'smooth'});document.getElementById('formMateri').classList.add('open')">
            <svg class="ic" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg> Tambah Materi Sekolah
        </button>
    </div>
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
        <?php $no = 1; foreach ($filtered as $m): $is = (int) $m['id'] === $activeId; ?>
            <a href="<?= e($materiHref((int) $m['id'], $kategori, $cari)) ?>" class="materi-item<?= $is ? ' active' : '' ?>" data-materi-nav="item">
                <div class="materi-item-code"><?= str_pad((string) $no, 2, '0', STR_PAD_LEFT) ?> &middot; <?= e($m['category']) ?></div>
                <strong><?= e($m['title']) ?></strong>
                <div class="materi-item-meta"><svg class="ic" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg> <?= (int) $m['duration_min'] ?> menit baca</div>
            </a>
        <?php $no++; endforeach; ?>
        <?php if (!$filtered): ?><p style="color:var(--teks-soft);font-size:.85rem;padding:1rem">Tidak ada materi pada kategori/pencarian ini.</p><?php endif; ?>
    </div>

    <div class="card" id="materiReader" style="margin:0">
        <?php if (!$active): ?>
            <p>Belum ada materi.</p>
        <?php else: ?>
            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:1rem">
                <div>
                    <p class="materi-meta" style="font-size:.78rem;color:var(--teks-soft);margin-bottom:.2rem"><?= e($active['category']) ?> &middot; Estimasi <?= (int) $active['duration_min'] ?> menit</p>
                    <h2><?= e($active['title']) ?></h2>
                </div>
                <?php if (!$active['is_core']): ?>
                    <form method="post" data-confirm="Hapus materi ini?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $active['id'] ?>">
                        <button class="btn btn-danger btn-sm" type="submit">Hapus</button>
                    </form>
                <?php endif; ?>
            </div>
            <p style="margin:.6rem 0"><?= e($active['summary']) ?></p>
            <?php if (!empty($active['reference'])): ?><p class="materi-meta" style="font-size:.78rem;color:var(--teks-soft)"><em>Rujukan: <?= e($active['reference']) ?></em></p><?php endif; ?>

            <?php if ($payload): ?>
                <?php foreach (($payload['sections'] ?? []) as $sec): ?>
                    <h3><?= e($sec['heading']) ?></h3>
                    <?php foreach (($sec['paragraphs'] ?? []) as $para): ?><p style="margin-bottom:.5rem"><?= e($para) ?></p><?php endforeach; ?>
                    <?php if (!empty($sec['keyPoints'])): ?><ul style="margin:.4rem 0 .8rem 1.2rem"><?php foreach ($sec['keyPoints'] as $kp): ?><li><?= e($kp) ?></li><?php endforeach; ?></ul><?php endif; ?>
                    <?php if (!empty($sec['table'])): ?>
                        <div class="table-wrap"><table>
                            <thead><tr><?php foreach ($sec['table']['headers'] as $h): ?><th><?= e($h) ?></th><?php endforeach; ?></tr></thead>
                            <tbody><?php foreach ($sec['table']['rows'] as $row): ?><tr><?php foreach ($row as $cell): ?><td><?= e((string) $cell) ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody>
                        </table></div>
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
        <?php endif; ?>
    </div>
</div>
</div>

<div class="card<?= isset($_GET['tambah']) ? '' : '' ?>" id="formMateri" style="margin-top:1.1rem">
    <h2>Tambah Materi Sekolah</h2>
    <p style="color:var(--teks-soft);font-size:.82rem;margin-bottom:.3rem">Materi inti bersifat bawaan (read-only). Materi sekolah dapat Anda tambah atau hapus.</p>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <label>Judul</label>
        <input name="title" required>
        <div class="grid grid-3">
            <div><label>Kategori</label><select name="category"><?php foreach ($catList as $c): ?><option><?= e($c) ?></option><?php endforeach; ?></select></div>
            <div><label>Durasi (menit)</label><input type="number" name="duration" value="5" min="1" max="60"></div>
            <div><label>Referensi</label><input name="reference" placeholder="Opsional"></div>
        </div>
        <label>Ringkasan / Isi Materi</label>
        <textarea name="summary" required></textarea>
        <button class="btn" type="submit" style="margin-top:.8rem">Simpan Materi</button>
    </form>
</div>
<?php layout_foot(); ?>
