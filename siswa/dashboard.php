<?php
// Beranda Peserta Didik (berbasis status: belum vs sudah asesmen).
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../includes/assessment_data.php';
set_subfolder_depth();

$user = require_role('siswa');
$uid  = $user['id'];

$lastA = db()->prepare('SELECT * FROM assessments WHERE user_id = ? ORDER BY dibuat DESC LIMIT 1');
$lastA->execute([$uid]);
$last = $lastA->fetch();

$notif = db()->prepare(
    "SELECT * FROM notifications WHERE active = 1 AND target_role IN ('semua','siswa')
     AND (school_id = ? OR school_id IS NULL) ORDER BY dibuat DESC"
);
$notif->execute([$user['school_id']]);
$notifs = $notif->fetchAll();

layout_head('beranda', $user, 'Beranda Portal');
?>
<?php if ($notifs): ?>
<div class="card" style="border-color:#6ee7b7">
    <div class="section-eyebrow">Pemberitahuan Resmi Sekolah (<?= count($notifs) ?>)</div>
    <?php foreach ($notifs as $n): ?>
        <div style="padding:.7rem 0;border-bottom:1px solid #f1f5f1">
            <div style="display:flex;flex-wrap:wrap;align-items:center;gap:.5rem">
                <span class="badge badge-<?= $n['priority'] === 'Mendesak' ? 'high' : ($n['priority'] === 'Penting' ? 'mid' : 'muted') ?>"><?= e($n['priority']) ?></span>
                <strong style="font-size:.9rem"><?= e($n['title']) ?></strong>
            </div>
            <p style="font-size:.82rem;color:var(--teks-soft);margin-top:.3rem"><?= e($n['message']) ?></p>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if (!$last): ?>
    <?php /* ── Status: BELUM pernah asesmen → satu ajakan utama ── */ ?>
    <div class="card" style="text-align:center;padding:2.5rem 1.5rem">
        <div class="section-eyebrow">Langkah Pertama Anda</div>
        <h2 class="page-title" style="margin-top:.4rem">Kenali Tekanan Sosial Anda</h2>
        <p style="color:var(--teks-soft);max-width:520px;margin:.6rem auto 0">
            Isi asesmen 16 butir untuk memetakan 4 indikator tekanan sosial. Hasilnya bersifat deskriptif, bukan diagnosis klinis.
        </p>
        <div style="margin-top:1.5rem">
            <a class="btn" href="asesmen.php" style="padding:.85rem 1.6rem;font-size:.95rem">Mulai Asesmen 16 Butir <svg class="ic" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
        </div>
        <p style="margin-top:1rem;font-size:.82rem"><a href="materi.php">Baca materi dulu</a></p>
    </div>
<?php else: ?>
    <?php /* ── Status: SUDAH asesmen → hasil terakhir paling atas, lalu langkah berikutnya ── */ ?>
    <div class="card" style="border-color:#6ee7b7">
        <div class="section-eyebrow">Hasil Asesmen Terakhir</div>
        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-end;gap:1rem;margin-top:.4rem">
            <div>
                <div style="font-size:2rem;font-weight:800;color:var(--hijau-800);letter-spacing:-.02em;line-height:1">
                    <?= number_format((float) $last['average_score'], 2) ?><span style="font-size:1rem;color:var(--teks-soft);font-weight:600"> / 4.00</span>
                </div>
                <div style="margin-top:.4rem">
                    Tingkat: <span class="badge badge-<?= $last['overall_level'] === 'Tinggi' ? 'high' : ($last['overall_level'] === 'Sedang' ? 'mid' : 'low') ?>"><?= e($last['overall_level']) ?></span>
                    <span style="font-size:.78rem;color:var(--teks-soft)">&middot; <?= e($last['dibuat']) ?></span>
                </div>
            </div>
            <a class="btn btn-ghost" href="hasil.php">Lihat Profil Hasil <svg class="ic" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg></a>
        </div>

        <?php if ($last['status_layanan'] === 'Perlu Konseling Khusus'): ?>
            <div class="alert alert-error" style="margin-top:1rem;margin-bottom:0">
                Terdapat indikasi tekanan sosial tinggi. Kami mendukung Anda — pertimbangkan mengobrol dengan Guru BK.
                <a href="konseling.php" style="font-weight:700;text-decoration:underline">Ajukan konseling privat</a>.
            </div>
        <?php else: ?>
            <p style="margin-top:1rem;font-size:.85rem;color:var(--teks-soft)">Kondisi relatif adaptif. Tetap jaga keterampilan relasi sehat dan rutin berefleksi.</p>
        <?php endif; ?>
    </div>

    <div class="grid grid-2" style="margin-top:0">
        <div class="card" style="margin:0">
            <div class="section-eyebrow">Langkah Berikutnya</div>
            <h3 style="margin:.3rem 0 .6rem">Lanjutkan pengembangan diri</h3>
            <p style="font-size:.85rem;color:var(--teks-soft)">Perkuat keterampilan pertemanan atau perbarui asesmen secara berkala.</p>
            <div style="display:flex;flex-wrap:wrap;gap:.5rem;margin-top:1rem">
                <a class="btn btn-sm" href="modul.php">Modul Pertemanan</a>
                <a class="btn btn-ghost btn-sm" href="asesmen.php">Perbarui Asesmen</a>
            </div>
        </div>
        <div class="card" style="margin:0">
            <div class="section-eyebrow">Butuh Bantuan?</div>
            <h3 style="margin:.3rem 0 .6rem">Konseling privat</h3>
            <p style="font-size:.85rem;color:var(--teks-soft)">Bicara langsung dengan Guru BK. Kerahasiaan terjaga, tanpa membuka masalah di ruang publik.</p>
            <div style="margin-top:1rem"><a class="btn btn-sm" href="konseling.php">Ajukan Konseling</a></div>
        </div>
    </div>
<?php endif; ?>

<div style="background:#fbfdfb;border:1px solid var(--garis);border-radius:12px;padding:.85rem 1.1rem;margin-top:1.4rem">
    <p style="font-size:.8rem;color:var(--teks-soft);margin:0">
        <strong>Ketentuan Layanan (<?= e($user['kode']) ?>):</strong>
        Data bersifat rahasia dan non-diagnostik; tindak lanjut layanan berada di bawah kewenangan Guru Bimbingan dan Konseling.
    </p>
</div>
<?php layout_foot(); ?>
