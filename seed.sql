-- ===========================================================
-- Nakama Bridge - DATA AWAL / SEED
-- Jalankan SETELAH database.sql pada database yang sama.
-- ===========================================================
SET NAMES utf8mb4;

-- ---------- Sekolah & kelas ----------
INSERT INTO schools (id, nama, kode, alamat, telepon, email, kepala_nama, kepala_nip) VALUES
(1, 'SMA Contoh Nusantara', 'NKB-001', 'Jalan Pendidikan No. 45, Kompleks Pendidikan', '(021) 7891234', 'layanan.bk@sekolah.sch.id', 'Kepala Satuan Pendidikan', '-');

INSERT INTO classes (id, school_id, kode, nama, tingkat, wali_kelas, kapasitas) VALUES
(1, 1, 'K10A', 'KELAS-10A', 'Kelas X',  'Wali Kelas X-A',  36),
(2, 1, 'K10B', 'KELAS-10B', 'Kelas X',  'Wali Kelas X-B',  36),
(3, 1, 'K11A', 'KELAS-11A', 'Kelas XI', 'Wali Kelas XI-A', 36),
(4, 1, 'K11B', 'KELAS-11B', 'Kelas XI', 'Wali Kelas XI-B', 36),
(5, 1, 'K12IPA', 'KELAS-12IPA', 'Kelas XII', 'Wali Kelas XII-IPA', 34);

-- ---------- Akun demo (password: lihat README di bawah) ----------
-- super@nakama.id  : admin1234
-- admin@nakama.id  : admin1234
-- guru.bk@sekolah.sch.id : gurubk123
-- siswa@nakama.id  : siswa123
INSERT INTO users (id, kode, nama, email, password, role, school_id, class_id, nip, unit, status, last_login) VALUES
(1, 'SA-001', 'Super Admin Portal', 'super@nakama.id', '$2y$12$3qYWsgl9J2/rveYQXsqX1uQKsHftX0WkGbrJQUd/GMGm.eQxBr3qm', 'super_admin', NULL, NULL, '', 'Pusat Sistem & Data Terpadu', 'Aktif', NULL),
(2, 'A-001',  'Admin Sekolah', 'admin@nakama.id', '$2y$12$3qYWsgl9J2/rveYQXsqX1uQKsHftX0WkGbrJQUd/GMGm.eQxBr3qm', 'admin', 1, NULL, '', 'Pusat Sistem & Data', 'Aktif', NULL),
(3, 'G-001',  'Guru BK Sekolah', 'guru.bk@sekolah.sch.id', '$2y$12$ZOYvTK2DBiZXsHJW/fsWR.nJrFPl.b75XWKapR7lmCwUtImq4dx9y', 'guru', 1, NULL, '1987654321', 'Unit Pelayanan BK', 'Aktif', NULL),
(4, 'S-001',  'Peserta Didik Contoh', 'siswa@nakama.id', '$2y$12$q79TYIX/z.KBWoLLT4LMW.xn/OM2P0riefvs3DFhwyYaVRIPVhKjO', 'siswa', 1, 3, '', '', 'Aktif', NULL);

-- ---------- Indikator (4) ----------
INSERT INTO indicators (id, nama, short_name, deskripsi) VALUES
(1, 'Konformitas Lingkungan Sosial', 'Konformitas', 'Penyesuaian perilaku atau pandangan akibat pengaruh kelompok sebaya.'),
(2, 'Ekspektasi Keluarga & Lingkungan', 'Ekspektasi Lingkungan', 'Beban emosional atas tuntutan prestasi maupun harapan lingkungan sekitar.'),
(3, 'Tekanan Lingkungan Pendidikan atau Sosial', 'Tekanan Edukasi/Sosial', 'Tekanan kompetisi akademik, dinamika kelas, dan paparan media daring.'),
(4, 'Kecemasan Sosial', 'Kecemasan Sosial', 'Ketegangan atau kekhawatiran saat berinteraksi dalam lingkungan sosial.');

-- ---------- 16 butir asesmen ----------
INSERT INTO assessment_items (id, indicator_id, statement, category_desc) VALUES
(1, 1, 'Saya merasa harus mengikuti gaya berpakaian, tren, atau barang yang dipakai kelompok teman agar tidak dianggap aneh atau dikucilkan.', 'Penyesuaian gaya hidup demi penerimaan kelompok sebaya.'),
(2, 1, 'Saya merasa sangat sulit menolak ajakan teman sebaya, meskipun kegiatan tersebut sebenarnya bertentangan dengan hati nurani atau jadwal saya.', 'Hambatan menetapkan batasan personal (saying no).'),
(3, 1, 'Saya sering mengubah pendapat pribadi agar selalu sejalan dan disukai oleh kelompok pertemanan saya.', 'Penekanan pandangan pribadi demi menyenangkan kelompok.'),
(4, 1, 'Saya merasa cemas dan gelisah jika menjadi satu-satunya orang dalam kelompok yang memiliki cara pandang berbeda.', 'Ketakutan akan penolakan sosial akibat perbedaan.'),
(5, 2, 'Tuntutan keluarga mengenai peringkat akademik atau prestasi membuat saya merasa terbebani dan cemas hampir setiap hari.', 'Beban standar keberhasilan dari keluarga.'),
(6, 2, 'Saya merasa takut mengecewakan harapan orang tua atau orang terdekat jika pencapaian atau nilai saya tidak memuaskan.', 'Kecemasan mengecewakan figur otoritas.'),
(7, 2, 'Saya merasa ekspektasi lingkungan sekitar membatasi kebebasan saya dalam memilih minat, hobi, atau cita-cita masa depan.', 'Keterbatasan otonomi diri akibat harapan lingkungan.'),
(8, 2, 'Saya merasa sering dibanding-bandingkan dengan saudara kandung atau teman sebaya oleh orang di sekitar saya.', 'Pengalaman perbandingan sosial oleh lingkungan terdekat.'),
(9, 3, 'Iklim kompetisi akademik dan tumpukan tugas di sekolah terasa sangat menekan dan membuat saya kewalahan.', 'Tekanan beban kurikulum dan kompetisi kelas.'),
(10, 3, 'Saya merasa tertekan, tegang, atau berkeringat dingin saat harus tampil berbicara atau presentasi di depan kelas.', 'Tekanan performa di ruang kelas.'),
(11, 3, 'Melihat pencapaian atau gaya hidup teman di media sosial sering membuat saya merasa tertinggal atau kurang berharga (FOMO).', 'Dampak perbandingan sosial di ranah digital.'),
(12, 3, 'Saya merasa suasana pertemanan di kelas terkadang kurang memberikan rasa aman emosional atau mudah menimbulkan salah paham.', 'Iklim ikatan sosial di lingkungan sekolah.'),
(13, 4, 'Jantung saya berdebar kencang atau saya merasa gugup berlebihan saat harus memulai percakapan dengan teman yang baru saya kenal.', 'Respon fisiologis saat interaksi sosial awal.'),
(14, 4, 'Saya sering khawatir berlebihan bahwa orang-orang di sekitar saya sedang membicarakan atau menghakimi kekurangan saya.', 'Kekhawatiran akan evaluasi negatif (fear of negative evaluation).'),
(15, 4, 'Saya cenderung memilih menghindar dari perkumpulan atau kegiatan bersama teman karena merasa kurang percaya diri.', 'Perilaku penarikan diri sosial (avoidance).'),
(16, 4, 'Saya merasa canggung, tegang, dan bingung harus berbuat apa dalam situasi sosial yang melibatkan banyak orang.', 'Ketidaknyamanan dalam situasi kerumunan sosial.');

-- ---------- Branding default sekolah 1 ----------
INSERT INTO branding (school_id, portal_name, subtitle, header_dept, institution_name, address, phone, email, principal_name, principal_nip, academic_year, footer_text) VALUES
(1, 'NAKAMA BRIDGE', 'Sistem Informasi Layanan Bimbingan & Konseling Sekolah',
 'Dinas Pendidikan dan Kebudayaan', 'Unit Pelayanan Bimbingan dan Konseling Sekolah',
 'Jalan Pendidikan No. 45, Kompleks Pendidikan', '(021) 7891234', 'layanan.bk@sekolah.sch.id',
 'Kepala Satuan Pendidikan', '-', 'Tahun Ajaran 2026/2027',
 'NAKAMA BRIDGE - Media Pendukung Bimbingan & Konseling Non-Diagnostik - Pelindungan Data Pribadi UU No. 27 Tahun 2022');

-- ---------- Profil konselor default (dibuat kosong, diisi guru) ----------
-- (disimpan pada tabel users untuk guru, unit field)

-- ---------- Materi inti (global, school_id NULL) ----------
-- sections_json diisi oleh aplikasi saat pertama dibuka; lihat includes/materials_data.php
INSERT INTO materials (school_id, title, category, duration_min, summary, reference, is_core, sections_json, reflection_prompt, suggested_tab) VALUES
(NULL, 'Mengenal Tekanan Situasi Sosial & Konsep Nakama Bridge', 'Dasar & Konsep', 6,
 'Memahami makna filosofis Nakama Bridge, 4 indikator tekanan situasi sosial peserta didik, dan cara membaca kategori skor refleksi mandiri secara non-diagnostik.',
 'Proposal Nakama Bridge - BAB I Pendahuluan & Tabel 1-4 (Della Fitriyani, UIN Raden Intan Lampung)', 1, NULL,
 'Dari empat indikator tekanan situasi sosial di atas, situasi mana yang paling sering kamu alami minggu ini, dan siapa teman atau orang dewasa yang membuatmu merasa paling aman?', 'asesmen'),
(NULL, 'Landasan Teori: Pengaruh Teman Sebaya, Konformitas, CBT & Person-Centered', 'Dasar & Konsep', 8,
 'Rangkuman empat kerangka teoretis yang menopang modul latihan Nakama Bridge: Influence-Compatibility Model, dinamika konformitas, terapi kognitif-perilaku (CBT), dan pendekatan berpusat pada pribadi Carl Rogers.',
 'Proposal Nakama Bridge - BAB II Kajian Pustaka', 1, NULL,
 'Pernahkah muncul "pikiran otomatis" yang membuatmu ragu berbicara di depan teman? Bukti nyata apa yang sebenarnya membantah kekhawatiran tersebut?', 'modul'),
(NULL, 'Dukungan Sosial Teman Sebaya dalam Perspektif Bimbingan & Konseling Islam', 'Perspektif Islam', 7,
 "Memahami korelasi erat antara dukungan sosial teman sebaya dan kesejahteraan psikologis remaja melalui nilai ukhuwah, ta'awun, dan kasih sayang dalam Al-Qur'an serta Hadis.",
 'Proposal Nakama Bridge - BAB II Kajian Pustaka', 1, NULL,
 'Kebaikan kecil atau kalimat penguat apa yang bisa kamu berikan hari ini kepada seorang teman di kelas agar ia merasa tidak sendirian?', 'kartu'),
(NULL, '4 Materi Inti Jembatan Pertemanan (Rancangan Modul Latihan)', 'Keterampilan Pertemanan', 9,
 'Panduan praktis empat modul inti dari Lampiran 4 Proposal Nakama Bridge: bersikap asertif, meluruskan pikiran cemas, berkomunikasi sehat dengan keluarga, dan membangun lingkar penguat.',
 'Proposal Nakama Bridge - Lampiran 4 Tabel 16', 1, NULL,
 'Tuliskan satu kalimat "Saya Paham - Saya Merasa - Solusi" atau kalimat penolakan asertif yang ingin kamu latih minggu ini.', 'modul'),
(NULL, 'Etika Privasi Data (UU PDP), Keamanan Digital & Batas Layanan BK', 'Etika & Privasi', 5,
 'Penjelasan hak privasi peserta didik berdasar UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi, standar etika ASCA, serta batas kewenangan profesional Guru BK.',
 'Proposal Nakama Bridge - BAB II Etika BK Digital, BAB III WCAG 2.2', 1, NULL,
 'Jika ada hal pribadi yang terasa berat dipikul sendirian, apakah kamu sudah siap menjadwalkan obrolan singkat dengan Guru BK sekolahmu?', 'konseling');

-- ---------- Notifikasi contoh ----------
INSERT INTO notifications (school_id, title, message, target_role, priority, active, created_by) VALUES
(1, 'Pelaksanaan Asesmen Situasi Sosial Semester Ganjil',
 'Seluruh peserta didik diimbau untuk melengkapi instrumen asesmen 16 butir melalui menu Asesmen Mandiri secara objektif dan sesuai kondisi masing-masing.',
 'siswa', 'Informasi', 1, 'Admin Pusat Portal BK');

-- ---------- Kartu dukungan contoh ----------
INSERT INTO peer_cards (school_id, sender_name, target_name, message, category, color_theme, likes_count, hugs_count, claps_count) VALUES
(1, 'Peserta Didik Kelas XI', 'Rekan Sejawat',
 'Apabila hari ini terasa cukup berat, tetaplah menjaga ketenangan. Anda telah berusaha sejauh ini dan dukungan dari rekan sebaya serta Guru BK selalu tersedia.',
 'Semangat', 'sage', 12, 8, 5),
(1, 'Perwakilan Konselor Sebaya', 'Seluruh Peserta Didik',
 'Menjadi pribadi yang autentik dan berpegang pada nilai positif merupakan kekuatan utama. Setiap individu berharga tanpa perlu mengikuti tekanan yang tidak sehat.',
 'Motivasi', 'gold', 16, 12, 9);
