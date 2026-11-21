<?php
// Asesmen 16 butir.
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/assessment_data.php';
set_subfolder_depth();

$user = require_role('siswa');

$items = load_items();
$validIds = array_map(fn($it) => (int) $it['id'], $items);
$oldAnswers = [];   // jawaban untuk dirender ulang bila validasi gagal

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $answers = [];
    foreach ($_POST['q'] ?? [] as $id => $val) {
        $id = (int) $id;
        if (in_array($id, $validIds, true)) {
            $answers[$id] = max(1, min(4, (int) $val));
        }
    }
    // Wajib: himpunan ID cocok PERSIS dengan daftar butir (bukan sekadar jumlah).
    $missing = array_values(array_diff($validIds, array_keys($answers)));
    if ($missing) {
        $oldAnswers = $answers;
        flash('Masih ada butir yang belum dijawab (' . count($missing) . ' butir). Silakan lengkapi.', 'error');
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $res = compute_assessment($answers);
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $sid = $user['id_sekolah'] ?? $user['school_id'];
            $ins = $pdo->prepare(
                'INSERT INTO asesmen (id_pengguna, id_sekolah, skor_total, skor_rata, level_keseluruhan, status_layanan)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $ins->execute([$user['id'], $sid, $res['total'], $res['average'], $res['overall_level'], $res['status_layanan']]);
            $aid = (int) $pdo->lastInsertId();
            $insA = $pdo->prepare('INSERT INTO jawaban_asesmen (id_asesmen, id_butir, skor) VALUES (?, ?, ?)');
            foreach ($answers as $iid => $skor) {
                $insA->execute([$aid, $iid, $skor]);
            }
            $pdo->prepare(
                "INSERT INTO kemajuan (id_pengguna, id_sekolah, jenis, id_referensi, selesai)
                 VALUES (?, ?, 'asesmen', ?, 1)
                 ON DUPLICATE KEY UPDATE selesai = 1, dibuat = NOW()"
            )->execute([$user['id'], $sid, (string) $aid]);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            flash('Gagal menyimpan asesmen.', 'error');
            redirect('siswa/asesmen.php');
        }
        log_activity('assessment_submit', 'id=' . $aid);
        flash('Asesmen tersimpan: rata-rata ' . $res['average'] . ' (Level ' . $res['overall_level'] . ').');
        redirect('siswa/hasil.php?id=' . $aid);
    }
}

layout_head('asesmen', $user, 'Asesmen 16 Butir');
?>
<form method="post">
    <?= csrf_field() ?>
    <div class="card">
        <h2>Petunjuk Pengisian</h2>
        <p>Nyatakan tingkat kesesuaian setiap pernyataan dengan kondisi Anda <strong>saat ini</strong>. Tidak ada jawaban benar atau salah. Hasil bersifat deskriptif, bukan diagnosis klinis.</p>
        <p style="margin-top:.5rem;font-size:.85rem;color:var(--teks-soft)">Skala: 1 = Sangat Tidak Setuju, 2 = Tidak Setuju, 3 = Setuju, 4 = Sangat Setuju.</p>
    </div>

    <div class="card">
        <div class="asesmen-progress">
            <div style="flex:1">
                <div style="display:flex;justify-content:space-between;font-size:.8rem;font-weight:700;margin-bottom:.35rem">
                    <span>Progres pengisian</span>
                    <span id="asesmenCount">0 / 16 terjawab</span>
                </div>
                <div class="progress-track" role="progressbar" aria-label="Progres pengisian asesmen" aria-valuemin="0" aria-valuemax="16" aria-valuenow="0" id="asesmenBarWrap"><div class="progress-fill" id="asesmenBar" style="width:0%"></div></div>
            </div>
        </div>
        <?php foreach ($items as $it): ?>
            <div class="item-q">
                <div class="stmt"><?= (int) $it['id'] ?>. <?= e($it['statement']) ?></div>
                <div class="cat"><?= e($it['category_desc']) ?></div>
                <div class="likert">
                    <?php foreach (ANSWER_SCALE as $val => $meta): ?>
                        <div>
                            <input type="radio" id="q<?= $it['id'] ?>_<?= $val ?>" name="q[<?= $it['id'] ?>]" value="<?= $val ?>" required
                                <?= (isset($oldAnswers[(int) $it['id']]) && (int) $oldAnswers[(int) $it['id']] === (int) $val) ? 'checked' : '' ?>>
                            <label for="q<?= $it['id'] ?>_<?= $val ?>"><?= e($meta['short']) ?></label>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
        <button class="btn" type="submit" style="margin-top:1.2rem">Simpan &amp; Hitung Skor</button>
    </div>
</form>
<?php layout_foot(); ?>
