<?php
// Modal Buku Pedoman Operasional Guru BK (5 bagian).
declare(strict_types=1);
$panduan = [
    'landasan' => [
        'title' => 'Landasan Filosofis & Tujuan Aplikasi Nakama Bridge',
        'html' => '
            <p>Remaja sekolah menengah berada pada tahap perkembangan pencarian identitas (Erikson). Pada fase ini, tekanan kelompok sebaya (<em>peer pressure</em>), ketakutan akan pengucilan sosial (<em>fear of missing out</em>), serta ekspektasi lingkungan keluarga sering kali memicu kecemasan yang menghambat potensi belajar.</p>
            <div class="panduan-box panduan-box-ok">
                <h4>Tujuan Inti Penggunaan di Sekolah:</h4>
                <ul>
                    <li>Memberikan media asesmen psikososial yang mudah diakses dan tidak menakutkan bagi siswa.</li>
                    <li>Melindungi privasi siswa melalui sistem Kode Samaran (Anonimitas terkontrol).</li>
                    <li>Menyediakan instrumen awal non-diagnostik untuk memetakan dinamika sosial kelas.</li>
                    <li>Menjadi jembatan komunikasi antara siswa yang membutuhkan bantuan dengan Guru BK.</li>
                </ul>
            </div>',
    ],
    'skor' => [
        'title' => 'Pedoman Interpretasi Skor 16 Butir Asesmen',
        'html' => '
            <p>Skala instrumen menggunakan format Likert 4 opsi respons (1 = Sangat Tidak Setuju s.d. 4 = Sangat Setuju). Skor total berkisar antara 16 hingga 64, dengan nilai rata-rata 1.00 s.d. 4.00.</p>
            <div class="panduan-lvl panduan-level-ok">
                <div class="panduan-lvl-head"><span>1. Kategori Rendah (Rata-Rata: 1.00 - 2.00)</span><span class="panduan-tag">Aman &amp; Resilien</span></div>
                <p>Siswa memiliki otonomi diri yang kuat, mampu menolak ajakan negatif tanpa cemas, dan memandang ekspektasi secara proporsional. Direkomendasikan untuk bimbingan pengayaan atau tutor sebaya (<em>peer counselor</em>).</p>
            </div>
            <div class="panduan-lvl panduan-level-mid">
                <div class="panduan-lvl-head"><span>2. Kategori Sedang (Rata-Rata: 2.01 - 3.00)</span><span class="panduan-tag">Waspada &amp; Perlu Penguatan</span></div>
                <p>Siswa terkadang merasakan beban konformitas atau kecemasan sesekali. Diberikan bimbingan klasikal tentang keterampilan komunikasi asertif dan manajemen stres.</p>
            </div>
            <div class="panduan-lvl panduan-level-high">
                <div class="panduan-lvl-head"><span>3. Kategori Tinggi (Rata-Rata: 3.01 - 4.00)</span><span class="panduan-tag">Prioritas Layanan Responsif</span></div>
                <p>Siswa mengalami tekanan sosial atau kecemasan yang mengganggu fungsi keseharian di sekolah. Guru BK wajib memberikan tindak lanjut konseling individual secara empatik dan terencana.</p>
            </div>',
    ],
    'alur' => [
        'title' => 'Integrasi Aplikasi dengan 4 Komponen Program BK',
        'html' => '
            <div class="panduan-grid">
                <div class="panduan-mini"><strong>1. Layanan Dasar</strong><p>Menggunakan data agregat dasbor untuk menyusun materi Bimbingan Klasikal kelas, seperti latihan asertif dan literasi anti-bullying.</p></div>
                <div class="panduan-mini"><strong>2. Layanan Responsif</strong><p>Menjadwalkan konseling privat individual bagi siswa yang mengisi formulir permohonan atau memiliki skor tekanan tinggi.</p></div>
                <div class="panduan-mini"><strong>3. Perencanaan Individual</strong><p>Membantu siswa merefleksikan minat dan bakat tanpa terdistorsi oleh tuntutan geng atau perbandingan media sosial.</p></div>
                <div class="panduan-mini"><strong>4. Dukungan Sistem</strong><p>Mencetak laporan berkala resmi untuk rapat koordinasi bersama Kepala Sekolah, wali kelas, dan komite sekolah.</p></div>
            </div>',
    ],
    'etik' => [
        'title' => 'Asas Kerahasiaan & Kode Etik Bimbingan Konseling (ABKIN)',
        'html' => '
            <div class="panduan-box panduan-box-warn">
                <h4><svg class="ic" viewBox="0 0 24 24"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><path d="M12 9v4M12 17h.01"/></svg> Prinsip Wajib Guru BK:</h4>
                <p><strong>1. Asas Kerahasiaan:</strong> Segala isi ungkapan, permohonan konseling, dan catatan pribadi siswa tidak boleh disebarluaskan kepada teman sebaya, media sosial, atau pihak yang tidak berwenang.<br>
                <strong>2. Asas Kesukarelaan &amp; Keterbukaan:</strong> Siswa diajak berefleksi secara sadar tanpa paksaan atau intimidasi hukuman.<br>
                <strong>3. Batas Kompetensi:</strong> Aplikasi tidak memberikan diagnosis psikologis klinis. Bila ditemukan indikasi gangguan mental berat, Guru BK berwenang melakukan alih tangan kasus (referral) ke psikolog klinis / psikiater.</p>
            </div>',
    ],
    'tindaklanjut' => [
        'title' => 'Prosedur Operasional Standar (SOP) Tindak Lanjut',
        'html' => '
            <ol class="panduan-ol">
                <li><strong>Pemeriksaan Harian:</strong> Guru BK memeriksa Dasbor Guru BK setiap pagi untuk meninjau permohonan konseling masuk.</li>
                <li><strong>Verifikasi &amp; Konfirmasi:</strong> Guru BK mengonfirmasi jadwal (hari, jam, dan lokasi ruang BK) melalui fitur persetujuan aplikasi.</li>
                <li><strong>Pelaksanaan Konseling:</strong> Membuka sesi dengan ramah, meninjau jawaban 16 butir siswa sebagai pintu masuk percakapan empatik.</li>
                <li><strong>Pencatatan Tindak Lanjut:</strong> Menyimpan catatan perkembangan di formulir catatan privat konselor.</li>
            </ol>',
    ],
];
?>
<div class="modal" id="panduanModal">
    <div class="modal-panel">
        <div class="modal-head">
            <div>
                <h2>Buku Pedoman Operasional Guru BK</h2>
                <p>Panduan Resmi Penggunaan Portal NAKAMA BRIDGE di Sekolah</p>
            </div>
            <button type="button" class="modal-close" onclick="closePanduan()">&times;</button>
        </div>
        <div class="modal-body">
            <div class="panduan-toc">
                <div class="panduan-toc-label">Daftar Isi Panduan</div>
                <?php $labels = [
                    'landasan' => 'Landasan & Tujuan',
                    'skor' => 'Interpretasi Skor 16 Butir',
                    'alur' => 'Alur 4 Layanan BK',
                    'etik' => 'Asas Kerahasiaan ABKIN',
                    'tindaklanjut' => 'Prosedur Tindak Lanjut',
                ]; $i = 1; foreach ($labels as $key => $lbl): ?>
                    <button type="button" class="panduan-toc-link<?= $i === 1 ? ' active' : '' ?>" data-sec="<?= e($key) ?>" onclick="showPanduan('<?= e($key) ?>')">
                        <span><?= $i ?>. <?= e($lbl) ?></span>
                        <svg class="ic" viewBox="0 0 24 24"><path d="M9 18l6-6-6-6"/></svg>
                    </button>
                <?php $i++; endforeach; ?>
            </div>
            <div class="panduan-content">
                <?php $first = true; foreach ($panduan as $key => $sec): ?>
                    <section class="panduan-sec<?= $first ? ' active' : '' ?>" data-sec="<?= e($key) ?>">
                        <div class="panduan-sec-eyebrow">Bagian <?= array_search($key, array_keys($panduan)) + 1 ?></div>
                        <h3><?= e($sec['title']) ?></h3>
                        <?= $sec['html'] ?>
                    </section>
                <?php $first = false; endforeach; ?>
            </div>
        </div>
        <div class="modal-foot">
            <span>Pusat Bimbingan &amp; Konseling Sekolah &middot; Terstandar ABKIN</span>
            <button type="button" class="btn" onclick="closePanduan()">Tutup Buku Panduan</button>
        </div>
    </div>
</div>
