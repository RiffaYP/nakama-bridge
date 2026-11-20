<?php
// Kartu dukungan teman (dinding + kirim + reaksi).
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
set_subfolder_depth();

$user = require_role('siswa');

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
                'INSERT INTO peer_cards (user_id, school_id, sender_name, target_name, message, category, color_theme) VALUES (?, ?, ?, ?, ?, ?, ?)'
            )->execute([$user['id'], $user['school_id'], $sender, $target, $msg, $cat, $theme]);
            log_activity('peer_card_create');
            flash('Kartu dukungan terkirim.');
        }
        redirect('siswa/kartu.php');
    }

    if ($action === 'react') {
        $id  = (int) ($_POST['id'] ?? 0);
        $col = ['likes' => 'likes_count', 'hugs' => 'hugs_count', 'claps' => 'claps_count'][$_POST['reaction'] ?? ''] ?? null;
        if ($id && $col) {
            db()->prepare("UPDATE peer_cards SET {$col} = {$col} + 1 WHERE id = ? AND (school_id = ? OR school_id IS NULL)")
                ->execute([$id, $user['school_id']]);
        }
        redirect('siswa/kartu.php');
    }
}

$cards = db()->prepare('SELECT * FROM peer_cards WHERE school_id = ? OR school_id IS NULL ORDER BY dibuat DESC LIMIT 60');
$cards->execute([$user['school_id']]);
$cards = $cards->fetchAll();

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
    <?php foreach ($cards as $c): ?>
        <div class="peer-card <?= e($c['color_theme']) ?>">
            <div class="from">Dari <?= e($c['sender_name']) ?> untuk <?= e($c['target_name']) ?></div>
            <div class="msg">"<?= e($c['message']) ?>"</div>
            <span class="badge badge-gold"><?= e($c['category']) ?></span>
            <div class="react">
                <?php foreach (['likes' => 'Suka', 'hugs' => 'Peluk', 'claps' => 'Tepuk'] as $k => $lbl): ?>
                    <form method="post" style="display:inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="react">
                        <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                        <input type="hidden" name="reaction" value="<?= $k ?>">
                        <button type="submit"><?= $lbl ?> <?= (int) $c[$k . '_count'] ?></button>
                    </form>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
<?php layout_foot(); ?>
