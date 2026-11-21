<?php
// Modul Keterampilan Pertemanan (4 modul interaktif) + komitmen & kartu reframing (DB).
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/layout.php';
set_subfolder_depth();

$user = require_role('siswa');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'cbt') {
        $pikiran = trim($_POST['pikiran'] ?? '');
        $fakta   = trim($_POST['fakta'] ?? '');
        $alt     = trim($_POST['alternatif'] ?? '');
        if ($pikiran === '' || $fakta === '' || $alt === '') {
            flash('Lengkapi ketiga kolom reframing.', 'error');
        } else {
            $sid = $user['id_sekolah'] ?? $user['school_id'];
            db()->prepare(
                "INSERT INTO kemajuan (id_pengguna, id_sekolah, jenis, id_referensi, selesai, catatan)
                 VALUES (?, ?, 'modul', ?, 1, ?)
                 ON DUPLICATE KEY UPDATE catatan = VALUES(catatan), selesai = 1"
            )->execute([$user['id'], $sid, 'cbt-' . time(), "Pikiran: $pikiran\nFakta: $fakta\nAlternatif: $alt"]);
            flash('Kartu reframing disimpan.');
        }
        redirect('siswa/modul.php?tab=cbt');
    }

    if ($action === 'komitmen') {
        $isi = trim($_POST['isi'] ?? '');
        if ($isi !== '') {
            $sid = $user['id_sekolah'] ?? $user['school_id'];
            db()->prepare('INSERT INTO komitmen (id_pengguna, id_sekolah, isi) VALUES (?, ?, ?)')
                ->execute([$user['id'], $sid, $isi]);
            log_activity('commitment_create');
            flash('Komitmen dicatat.');
        }
        redirect('siswa/modul.php?tab=asertif');
    }

    if ($action === 'komitmen_done') {
        $id = (int) ($_POST['id'] ?? 0);
        db()->prepare("UPDATE komitmen SET status='selesai' WHERE id=? AND id_pengguna=?")->execute([$id, $user['id']]);
        redirect('siswa/modul.php?tab=asertif');
    }
}

$commitments = db()->prepare('SELECT * FROM komitmen WHERE id_pengguna = ? ORDER BY dibuat DESC');
$commitments->execute([$user['id']]);
$commitments = $commitments->fetchAll();

$cbtHistory = db()->prepare("SELECT id, catatan, dibuat FROM kemajuan WHERE id_pengguna = ? AND jenis = 'modul' AND id_referensi LIKE 'cbt-%' ORDER BY dibuat DESC LIMIT 10");
$cbtHistory->execute([$user['id']]);
$cbtHistory = $cbtHistory->fetchAll();

$tab = $_GET['tab'] ?? 'asertif';
if (!in_array($tab, ['asertif', 'cbt', 'greenflags', 'upstander'], true)) $tab = 'asertif';

$tabs = [
    'asertif'    => ['Modul 01', 'Komunikasi Asertif'],
    'cbt'        => ['Modul 02', 'Reframing & Napas'],
    'greenflags' => ['Modul 03', 'Relasi Sehat'],
    'upstander'  => ['Modul 04', 'Sikap Suportif'],
];

layout_head('modul', $user, 'Modul Pertemanan');
?>
<div class="card">
    <div class="section-eyebrow">Ruang Edukasi &amp; Latihan Mandiri</div>
    <h2 class="page-title">Modul Keterampilan Pertemanan dan Pengelolaan Diri</h2>
    <p class="modul-lead" style="margin-top:.4rem">Pengembangan ketegasan sosial yang sehat, pengelolaan kecemasan, serta pembentukan relasi sebaya yang suportif.</p>
    <div class="modul-tabs" role="tablist" aria-label="Pilih modul pertemanan">
        <?php foreach ($tabs as $key => [$no, $judul]): ?>
            <a href="modul.php?tab=<?= $key ?>" class="modul-tab<?= $tab === $key ? ' active' : '' ?>" role="tab" aria-selected="<?= $tab === $key ? 'true' : 'false' ?>">
                <span class="modul-tab-no"><?= e($no) ?></span>
                <span class="modul-tab-title"><?= e($judul) ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<?php if ($tab === 'asertif'): ?>
<div class="card">
    <div class="section-eyebrow">Formula 3 Langkah Komunikasi Asertif</div>
    <h3 class="modul-heading">Menolak Ajakan Negatif Secara Santun Tanpa Merusak Relasi</h3>
    <p class="modul-lead">Komunikasi asertif berbeda dengan sikap agresif maupun pasif. Asertif berarti menyampaikan batasan pribadi secara jujur, jelas, dan tetap menghormati hak lawan bicara.</p>
    <div class="grid grid-3" style="margin-top:1rem">
        <div class="step-card">
            <div class="step-no">Langkah 01</div>
            <strong>Saya Memahami</strong>
            <p>Berikan pengakuan terhadap maksud atau ajakan teman agar tidak terkesan menolak secara defensif.</p>
        </div>
        <div class="step-card">
            <div class="step-no">Langkah 02</div>
            <strong>Kondisi &amp; Kebutuhan</strong>
            <p>Sampaikan alasan atau prioritas pribadi secara jujur dan ringkas.</p>
        </div>
        <div class="step-card">
            <div class="step-no">Langkah 03</div>
            <strong>Solusi Alternatif</strong>
            <p>Tawarkan alternatif waktu atau aktivitas lain yang lebih sesuai bagi kedua pihak.</p>
        </div>
    </div>
</div>

<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.5rem">
        <div class="section-eyebrow">Simulasi Studi Kasus</div>
        <span class="meta-label" id="kasusProg">Kasus 1 dari 2</span>
    </div>
    <div id="simulasi" data-kasus='<?= e(json_encode([
        [
            'title' => 'Skenario 1: Ajakan Berkumpul Larut Malam Sebelum Ujian',
            'context' => 'Kelompok teman sebaya mengajak Anda pergi keluar pada malam hari, padahal keesokan paginya terdapat Ujian Akhir Semester.',
            'options' => [
                ['type' => 'Pasif', 'text' => '"Baik, saya ikut sebentar saja..." (meskipun merasa cemas karena belum siap ujian)', 'feedback' => 'Pendekatan pasif mengorbankan tanggung jawab akademik dan kenyamanan pribadi hanya demi menghindari penolakan sosial.', 'best' => false],
                ['type' => 'Agresif', 'text' => '"Kalian tidak memikirkan ujian besok. Saya tidak mau ikut dengan kalian."', 'feedback' => 'Pendekatan agresif memicu sikap defensif dan berpotensi menimbulkan konflik antarindividu.', 'best' => false],
                ['type' => 'Asertif (Formula 3 Langkah)', 'text' => '"Saya menghargai ajakan kalian (Paham). Namun malam ini saya harus fokus mempersiapkan ujian agar besok lebih siap (Merasa). Bagaimana jika kita agendakan berkumpul pada akhir pekan setelah ujian selesai? (Solusi)"', 'feedback' => 'Respons tepat. Formula asertif menghargai niat teman, menyampaikan batasan diri secara jujur, dan menawarkan solusi alternatif.', 'best' => true],
            ],
        ],
        [
            'title' => 'Skenario 2: Tekanan untuk Ikut Mengejek Teman Sekelas',
            'context' => 'Di grup percakapan kelas, beberapa peserta didik mulai menyebarkan gambar ejekan yang ditujukan kepada seorang teman sekelas yang pendiam.',
            'options' => [
                ['type' => 'Pasif (Bystander)', 'text' => 'Hanya membaca pesan tanpa memberikan tanggapan atau ikut menertawakan.', 'feedback' => 'Sikap pasif memberikan pembenaran tidak langsung terhadap perilaku perundungan.', 'best' => false],
                ['type' => 'Asertif (Pelindung / Upstander)', 'text' => '"Rekan-rekan, mari kita hentikan candaan yang mengarah pada penghinaan ini karena dapat menyakiti perasaan teman kita. Sebaiknya kita kembali fokus membahas tugas kelompok."', 'feedback' => 'Sikap tegas dan konstruktif mampu menghentikan eskalasi perundungan secara tenang tanpa memperkeruh suasana.', 'best' => true],
                ['type' => 'Agresif', 'text' => '"Kalian semua keterlaluan. Admin grup harus segera mengeluarkan kalian sekarang juga."', 'feedback' => 'Reaksi agresif cenderung memicu perdebatan emosional baru di dalam kelompok.', 'best' => false],
            ],
        ],
    ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>'></div>
</div>

<div class="card">
    <h2>Komitmen Saya</h2>
    <form method="post" style="margin-bottom:.8rem">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="komitmen">
        <div class="komitmen-form">
            <input name="isi" placeholder="Komitmen kecil untuk minggu ini..." required>
            <button class="btn" type="submit">Tambah</button>
        </div>
    </form>
    <?php if (!$commitments): ?>
        <p style="color:var(--teks-soft);font-size:.86rem">Belum ada komitmen yang dicatat.</p>
    <?php else: ?>
        <ul class="komitmen-list">
            <?php foreach ($commitments as $c): ?>
                <li>
                    <span class="<?= $c['status'] === 'selesai' ? 'is-done' : '' ?>"><?= e($c['isi']) ?></span>
                    <?php if ($c['status'] !== 'selesai'): ?>
                        <form method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="komitmen_done">
                            <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                            <button class="btn btn-ghost btn-sm" type="submit">Tandai Selesai</button>
                        </form>
                    <?php else: ?><span class="badge badge-low">Selesai</span><?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>

<?php elseif ($tab === 'cbt'): ?>
<div class="card">
    <div class="section-eyebrow">Pendekatan Kognitif-Perilaku (CBT)</div>
    <h3 class="modul-heading">Restrukturisasi Kognitif: Mengelola Pikiran Otomatis Negatif</h3>
    <p class="modul-lead">Kecemasan sosial kerap dipicu oleh penafsiran pikiran yang belum tentu sesuai kenyataan. Berikut contoh pembalikan pikiran (reframing) menuju sudut pandang yang lebih rasional.</p>
    <div class="grid grid-3" style="margin-top:1rem">
        <?php
        $contoh = [
            ['"Semua orang di kelas pasti sedang menilai penampilan saya dan menganggap saya aneh."', 'Mind Reading & Overgeneralization', '"Setiap peserta didik pada umumnya fokus pada urusan masing-masing. Penampilan saya sudah rapi dan pantas, serta penilaian orang lain tidak menentukan nilai diri saya."'],
            ['"Jika saya gugup saat presentasi nanti, saya akan gagal total dan terus ditertawakan."', 'Catastrophizing', '"Rasa gugup adalah respons fisiologis yang wajar saat berbicara di depan umum. Apabila terjadi kekeliruan kecil, saya dapat memperbaikinya dengan tenang dan melanjutkan presentasi."'],
            ['"Karena kemarin ajakan saya ditolak, berarti mereka tidak menyukaiku."', 'Personalization', '"Penolakan terhadap satu ajakan belum tentu berarti tidak suka; bisa jadi karena kesibukan masing-masing. Saya tetap dapat membangun relasi yang sehat."'],
        ];
        foreach ($contoh as [$neg, $dist, $pos]): ?>
            <div class="cbt-card">
                <div class="cbt-neg">
                    <div class="cbt-head">
                        <span class="cbt-lbl cbt-lbl-neg">Pikiran Otomatis</span>
                        <span class="cbt-dist"><?= e($dist) ?></span>
                    </div>
                    <p><?= e($neg) ?></p>
                </div>
                <div class="cbt-pos">
                    <div class="cbt-lbl cbt-lbl-pos">Reframing Rasional</div>
                    <p><?= e($pos) ?></p>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<div class="card breath-card">
    <div class="breath">
        <div class="ring" id="breathRing"><div class="num" id="breathNum">4</div></div>
        <div class="phase" id="breathPhase">Tarik Napas (4d)</div>
        <button class="btn btn-gold" id="breathStart" style="margin-top:.8rem">Mulai Latihan Napas</button>
    </div>
    <div>
        <div class="section-eyebrow">Relaksasi Pernapasan</div>
        <h3 class="modul-heading">Latihan Napas 4-7-8</h3>
        <p class="modul-lead">Tarik napas perlahan selama 4 detik, tahan selama 7 detik, lalu hembuskan perlahan selama 8 detik. Ulangi beberapa siklus untuk menenangkan sistem saraf sebelum menghadapi situasi sosial.</p>
    </div>
</div>

<div class="card">
    <h2>Kartu Reframing Saya</h2>
    <p class="modul-lead" style="margin-bottom:.6rem">Latih diri mengenali pikiran cemas yang muncul, uji dengan fakta nyata, lalu susun kalimat pengganti yang lebih objektif.</p>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="cbt">
        <label for="cbt_pikiran">Pikiran Otomatis</label>
        <textarea id="cbt_pikiran" name="pikiran" required placeholder='mis. "Kalau aku salah bicara, semua orang menganggapku aneh."'></textarea>
        <label for="cbt_fakta">Bukti Nyata yang Membantah</label>
        <textarea id="cbt_fakta" name="fakta" required placeholder="Fakta apa yang sebenarnya terjadi?"></textarea>
        <label for="cbt_alternatif">Kalimat Alternatif yang Menenangkan</label>
        <textarea id="cbt_alternatif" name="alternatif" required placeholder='mis. "Wajar gugup, dan teman-teman tetap menerimaku."'></textarea>
        <button class="btn" type="submit" style="margin-top:.8rem">Simpan Reframing</button>
    </form>

    <?php if ($cbtHistory): ?>
        <div style="margin-top:1.4rem;padding-top:1.1rem;border-top:1px solid var(--garis)">
            <h3 style="margin:0 0 .7rem">Riwayat Kartu Reframing</h3>
            <div class="cbt-history">
                <?php foreach ($cbtHistory as $ch):
                    $lines = preg_split('/\r?\n/', (string) ($ch['catatan'] ?? ''));
                ?>
                    <div class="cbt-history-item">
                        <div class="cbt-history-date"><?= e(format_datetime_text($ch['dibuat'])) ?></div>
                        <?php foreach ($lines as $ln): if (trim($ln) === '') continue; ?>
                            <p><?= e($ln) ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php elseif ($tab === 'greenflags'): ?>
<div class="card">
    <div class="section-eyebrow">Pedoman Evaluasi Relasi Sebaya</div>
    <h3 class="modul-heading">Indikator Pertemanan Sehat dan Tekanan Sebaya Negatif</h3>
    <p class="modul-lead">Pertemanan yang sehat dibangun di atas penghargaan terhadap batasan diri dan dukungan timbal balik yang konstruktif.</p>
</div>
<div class="grid grid-2">
    <div class="card" style="border-left:3px solid #185742;margin:0">
        <h3 style="margin-top:0;color:#14532d">Indikator Pertemanan Sehat</h3>
        <ul class="relasi-list">
            <li><strong>Menghargai Batasan Pribadi:</strong> Menghormati keputusan ketika Anda berhalangan hadir karena kewajiban belajar atau keluarga.</li>
            <li><strong>Mendukung Pencapaian:</strong> Memberikan apresiasi secara tulus terhadap prestasi teman tanpa rasa iri.</li>
            <li><strong>Mendengar Secara Aktif:</strong> Memberikan ruang bicara dan mendengarkan dengan empati tanpa meremehkan.</li>
            <li><strong>Menerima Perbedaan:</strong> Tidak memaksa anggota kelompok untuk menyeragamkan gaya atau pilihan hidup.</li>
        </ul>
    </div>
    <div class="card" style="border-left:3px solid #b91c1c;margin:0">
        <h3 style="margin-top:0;color:#991b1b">Indikator Tekanan Sebaya Negatif</h3>
        <ul class="relasi-list">
            <li><strong>Pengucilan Sepihak:</strong> Mendiamkan atau mengeluarkan individu dari pergaulan saat memiliki pendapat berbeda.</li>
            <li><strong>Merendahkan atas Nama Candaan:</strong> Melontarkan ejekan di depan umum dan menyalahkan penerima jika merasa tersinggung.</li>
            <li><strong>Pemaksaan Pelanggaran Aturan:</strong> Mendorong tindakan indisipliner dengan ancaman pengucilan dari kelompok.</li>
            <li><strong>Relasi Transaksional Sepihak:</strong> Hanya menghubungi saat membutuhkan bantuan tugas atau keuntungan pribadi.</li>
        </ul>
    </div>
</div>

<?php else: ?>
<div class="card" style="background:linear-gradient(135deg,#0f5132,#0b3b24);color:#fff;border:none">
    <div style="font-size:11px;font-weight:700;color:var(--emas);text-transform:uppercase;letter-spacing:.05em">Peran Pendukung Sebaya (Upstander)</div>
    <h3 style="color:#fff;margin:.3rem 0 .45rem">Pencegahan Perundungan melalui Kepedulian Aktif di Sekolah</h3>
    <p class="modul-lead" style="color:rgba(209,250,229,.92)">Tindakan pengucilan atau perundungan di sekolah sering berlanjut karena pengamat memilih diam. Langkah intervensi yang aman dan santun dapat memutus rantai tekanan sosial tersebut.</p>
</div>
<div class="grid grid-4">
    <?php
    $langkah = [
        ['01', 'Pengalihan Situasi (Distract)', 'Mengalihkan fokus pembicaraan ke topik akademik atau agenda lain ketika melihat teman mulai dipojokkan.'],
        ['02', 'Pendampingan (Support)', 'Mendampingi peserta didik yang mengalami pengucilan agar tidak merasa terisolasi di lingkungan kelas.'],
        ['03', 'Teguran Santun (Direct)', 'Menyampaikan keberatan secara tenang dan objektif bahwa candaan tersebut sudah melampaui batas wajar.'],
        ['04', 'Pelaporan Rahasia (Report)', 'Menggunakan formulir konseling privat untuk menyampaikan informasi kepada Guru BK secara aman.'],
    ];
    foreach ($langkah as [$no, $judul, $desc]): ?>
        <div class="step-card">
            <div class="step-no">Langkah <?= $no ?></div>
            <strong><?= e($judul) ?></strong>
            <p><?= e($desc) ?></p>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
<?php layout_foot(); ?>
