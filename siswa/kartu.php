<?php
// Kartu dukungan teman (dinding + kirim + reaksi).
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
set_subfolder_depth();

$user = require_role('siswa');
$sid  = $user['id_sekolah'] ?? $user['school_id'];

// Pastikan tabel reaksi_kartu tersedia (aman untuk migrasi otomatis tanpa error di hosting).
try {
    db()->exec(
        "CREATE TABLE IF NOT EXISTS reaksi_kartu (
            id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            id_kartu    BIGINT UNSIGNED NOT NULL,
            id_pengguna INT UNSIGNED NOT NULL,
            jenis       ENUM('suka','peluk','tepuk') NOT NULL,
            dibuat      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_reaksi_kartu (id_kartu, id_pengguna, jenis),
            FOREIGN KEY (id_kartu)    REFERENCES kartu_teman(id) ON DELETE CASCADE,
            FOREIGN KEY (id_pengguna) REFERENCES pengguna(id)    ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );
} catch (Throwable $e) {
    // Abaikan bila tabel sudah ada atau hak DDL terbatas
}

$reactMap = [
    'likes' => ['jenis' => 'suka',  'col' => 'jumlah_suka',  'label' => 'Suka'],
    'hugs'  => ['jenis' => 'peluk', 'col' => 'jumlah_peluk', 'label' => 'Peluk'],
    'claps' => ['jenis' => 'tepuk', 'col' => 'jumlah_tepuk', 'label' => 'Apresiasi'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $sender = trim($_POST['sender_name'] ?? '');
        $target = trim($_POST['target_name'] ?? '');
        $msg    = trim($_POST['message'] ?? '');
        $cat    = $_POST['category'] ?? 'Semangat';
        $theme  = $_POST['color_theme'] ?? 'sage';
        if ($sender === '' || $target === '' || $msg === '') {
            flash('Lengkapi nama pengirim, penerima, dan pesan.', 'error');
        } else {
            db()->prepare(
                'INSERT INTO kartu_teman (id_pengguna, id_sekolah, nama_pengirim, nama_penerima, pesan, kategori, tema_warna) VALUES (?, ?, ?, ?, ?, ?, ?)'
            )->execute([$user['id'], $sid, $sender, $target, $msg, $cat, $theme]);
            log_activity('peer_card_create');
            flash('Kartu dukungan terkirim.');
        }
        redirect('siswa/kartu.php');
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $del = db()->prepare('DELETE FROM kartu_teman WHERE id = ? AND id_pengguna = ?');
            $del->execute([$id, $user['id']]);
            if ($del->rowCount() > 0) {
                log_activity('peer_card_delete', 'id=' . $id);
                flash('Kartu dukungan dihapus.');
            } else {
                flash('Kartu tidak ditemukan atau bukan milik Anda.', 'error');
            }
        }
        redirect('siswa/kartu.php');
    }

    if ($action === 'react') {
        $id      = (int) ($_POST['id'] ?? 0);
        $rKey    = (string) ($_POST['reaction'] ?? '');
        $meta    = $reactMap[$rKey] ?? null;
        $isFetch = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';

        if ($id > 0 && $meta) {
            $col   = $meta['col'];
            $jenis = $meta['jenis'];
            $pdo   = db();
            $chk   = $pdo->prepare("SELECT id, {$col} FROM kartu_teman WHERE id = ? AND (id_sekolah = ? OR id_sekolah IS NULL)");
            $chk->execute([$id, $sid]);
            $card  = $chk->fetch();

            if ($card) {
                $active   = false;
                $newCount = (int) $card[$col];
                try {
                    $pdo->beginTransaction();
                    $has = $pdo->prepare('SELECT id FROM reaksi_kartu WHERE id_kartu = ? AND id_pengguna = ? AND jenis = ? FOR UPDATE');
                    $has->execute([$id, $user['id'], $jenis]);
                    if ($has->fetch()) {
                        $pdo->prepare('DELETE FROM reaksi_kartu WHERE id_kartu = ? AND id_pengguna = ? AND jenis = ?')
                            ->execute([$id, $user['id'], $jenis]);
                        $pdo->prepare("UPDATE kartu_teman SET {$col} = GREATEST(0, {$col} - 1) WHERE id = ?")
                            ->execute([$id]);
                        $active = false;
                    } else {
                        $pdo->prepare('INSERT INTO reaksi_kartu (id_kartu, id_pengguna, jenis) VALUES (?, ?, ?)')
                            ->execute([$id, $user['id'], $jenis]);
                        $pdo->prepare("UPDATE kartu_teman SET {$col} = {$col} + 1 WHERE id = ?")
                            ->execute([$id]);
                        $active = true;
                    }
                    $cnt = $pdo->prepare("SELECT {$col} FROM kartu_teman WHERE id = ?");
                    $cnt->execute([$id]);
                    $newCount = (int) $cnt->fetchColumn();
                    $pdo->commit();
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    if ($isFetch) {
                        http_response_code(500);
                        header('Content-Type: application/json; charset=UTF-8');
                        echo json_encode(['ok' => false]);
                        exit;
                    }
                }

                if ($isFetch) {
                    header('Content-Type: application/json; charset=UTF-8');
                    echo json_encode(['ok' => true, 'active' => $active, 'count' => $newCount]);
                    exit;
                }
            }
        }
        if ($isFetch) {
            http_response_code(400);
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode(['ok' => false]);
            exit;
        }
        redirect('siswa/kartu.php');
    }
}

$cards = db()->prepare('SELECT id, id_pengguna, id_sekolah, nama_pengirim, nama_pengirim AS sender_name, nama_penerima, nama_penerima AS target_name, pesan, pesan AS message, kategori, kategori AS category, tema_warna, tema_warna AS color_theme, jumlah_suka, jumlah_suka AS likes_count, jumlah_peluk, jumlah_peluk AS hugs_count, jumlah_tepuk, jumlah_tepuk AS claps_count, dibuat FROM kartu_teman WHERE id_sekolah = ? OR id_sekolah IS NULL ORDER BY dibuat DESC LIMIT 60');
$cards->execute([$sid]);
$cards = $cards->fetchAll();

// Reaksi yang sudah diberikan oleh siswa ini
$myReacts = [];
try {
    $mr = db()->prepare('SELECT id_kartu, jenis FROM reaksi_kartu WHERE id_pengguna = ?');
    $mr->execute([$user['id']]);
    foreach ($mr->fetchAll() as $r) {
        $myReacts[(int) $r['id_kartu']][$r['jenis']] = true;
    }
} catch (Throwable $e) {
    $myReacts = [];
}

layout_head('kartu', $user, 'Kartu Dukungan Teman');
?>
<div class="card">
    <h2>Kirim Kartu Dukungan</h2>
    <p style="font-size:.85rem;color:var(--teks-soft)">Gunakan nama samaran positif dan pesan yang membangun. Bebas dari ejekan atau ujaran negatif.</p>
    <form method="post" style="margin-top:.8rem">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <div class="grid grid-2">
            <div><label>Nama Pengirim</label><input name="sender_name" required placeholder="mis. Teman Kelas XI"></div>
            <div><label>Untuk</label><input name="target_name" required placeholder="mis. Rekan Sejawat"></div>
        </div>
        <label>Pesan Dukungan</label>
        <textarea name="message" required maxlength="500" placeholder="Tulis pesan hangat untuk teman..."></textarea>
        <div class="grid grid-2">
            <div>
                <label>Kategori</label>
                <select name="category">
                    <option>Semangat</option><option>Motivasi</option><option>Apresiasi</option><option>Empati</option>
                </select>
            </div>
            <div>
                <label>Tema Warna</label>
                <select name="color_theme">
                    <option value="sage">Hijau Sage</option><option value="gold">Emas</option>
                </select>
            </div>
        </div>
        <button class="btn" type="submit" style="margin-top:1rem">Kirim Kartu</button>
    </form>
</div>

<h2 style="margin:1rem 0 .6rem">Dinding Dukungan</h2>
<?php if (!$cards): ?>
    <div class="card"><p style="color:var(--teks-soft)">Belum ada kartu dukungan.</p></div>
<?php else: ?>
<div class="card-grid">
    <?php
    $reactIcons = [
        'likes' => '<svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>',
        'hugs'  => '<svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M8 14s1.5 2 4 2 4-2 4-2"/><path d="M9 9h.01M15 9h.01"/></svg>',
        'claps' => '<svg class="ic" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 9V5a3 3 0 0 0-3-3l-4 9v11h11.28a2 2 0 0 0 2-1.7l1.38-9a2 2 0 0 0-2-2.3zM7 22H4a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h3"/></svg>',
    ];
    foreach ($cards as $c):
        $isOwner = (int) ($c['id_pengguna'] ?? 0) === (int) $user['id'];
    ?>
        <div class="peer-card <?= e($c['color_theme']) ?>">
            <div>
                <div class="peer-head">
                    <div class="from">Dari <strong><?= e($c['sender_name']) ?></strong> untuk <strong><?= e($c['target_name']) ?></strong></div>
                    <div class="peer-head-right">
                        <span class="peer-cat"><?= e($c['category']) ?></span>
                        <?php if ($isOwner): ?>
                            <span class="peer-head-sep" aria-hidden="true">&middot;</span>
                            <form method="post" class="peer-del-form" data-confirm="Hapus kartu dukungan ini?">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                                <button type="submit" class="peer-del-link">Hapus</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="msg">"<?= e($c['message']) ?>"</div>
            </div>
            <div class="react">
                <?php foreach ($reactMap as $k => $meta):
                    $lbl  = $meta['label'];
                    $isOn = !empty($myReacts[(int) $c['id']][$meta['jenis']]);
                ?>
                    <form method="post" class="peer-react-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="react">
                        <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                        <input type="hidden" name="reaction" value="<?= $k ?>">
                        <button type="submit" class="<?= $isOn ? 'is-active' : '' ?>" aria-pressed="<?= $isOn ? 'true' : 'false' ?>" data-label="<?= e($lbl) ?>" title="<?= e(($isOn ? 'Batalkan ' : 'Beri ') . $lbl) ?>"><?= $reactIcons[$k] ?><span><?= $lbl ?></span> <strong><?= (int) $c[$k . '_count'] ?></strong></button>
                    </form>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
<?php layout_foot(); ?>
