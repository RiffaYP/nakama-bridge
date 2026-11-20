<?php
// 5 materi inti (dari prototype) — dipakai untuk seeding & fallback.
declare(strict_types=1);

function core_materials(): array
{
    return [
        [
            'slug' => 'materi-konsep-nakama-bridge',
            'title' => 'Mengenal Tekanan Situasi Sosial & Konsep Nakama Bridge',
            'category' => 'Dasar & Konsep',
            'duration' => 6,
            'summary' => 'Memahami makna filosofis Nakama Bridge, 4 indikator tekanan situasi sosial peserta didik, dan cara membaca kategori skor refleksi mandiri secara non-diagnostik.',
            'reference' => 'Proposal Nakama Bridge - BAB I Pendahuluan & Tabel 1-4 (Della Fitriyani, UIN Raden Intan Lampung)',
            'reflection' => 'Dari empat indikator tekanan situasi sosial di atas, situasi mana yang paling sering kamu alami minggu ini, dan siapa teman atau orang dewasa yang membuatmu merasa paling aman?',
            'suggested_tab' => 'asesmen',
            'sections' => [
                ['heading' => 'Filosofi "Nakama" dan "Bridge"',
                 'paragraphs' => [
                    'Istilah Nakama berasal dari bahasa Jepang yang bermakna kawan seperjuangan atau sahabat yang saling menguatkan dalam satu perjalanan bersama. Sementara Bridge berarti jembatan yang menghubungkan kebutuhan peserta didik untuk dikenali dengan dukungan pertemanan yang sehat serta pendampingan guru BK.',
                    'Tekanan situasi sosial muncul ketika remaja menghadapi tuntutan penyesuaian diri terhadap norma kelompok sebaya, ekspektasi keluarga maupun lingkungan sekitar, beban lingkungan pendidikan, serta kecemasan sosial dalam interaksi sehari-hari.',
                 ],
                 'keyPoints' => [
                    'Media pendukung BK, bukan pengganti layanan konseling tatap muka.',
                    'Membantu peserta didik mengenali pemicu tekanan sosial secara jujur dan aman.',
                    'Mendorong tumbuhnya hubungan pertemanan yang setara, saling menghargai, dan suportif.',
                 ],
                ],
                ['heading' => 'Empat Indikator Utama Tekanan Situasi Sosial',
                 'paragraphs' => [
                    'Instrumen asesmen Nakama Bridge terdiri atas 16 butir pernyataan skala Likert 1-4 yang terbagi merata ke dalam 4 indikator. Setiap indikator memetakan aspek tekanan sekaligus faktor protektif yang sudah dimiliki peserta didik.',
                 ],
                 'table' => [
                    'headers' => ['Indikator', 'Fokus Pengamatan', 'Butir Instrumen'],
                    'rows' => [
                        ['1. Konformitas Lingkungan Sosial', 'Dorongan mengikuti arus kelompok agar tetap diterima dan tidak terasing.', 'Butir 1 - 4'],
                        ['2. Ekspektasi Keluarga & Lingkungan', 'Perasaan terbebani atau bersalah terkait harapan orang tua dan lingkungan sekitar.', 'Butir 5 - 8'],
                        ['3. Tekanan Lingkungan Pendidikan/Sosial', 'Kesulitan mempertahankan fokus, ekspresi pendapat, serta kenyamanan berelasi.', 'Butir 9 - 12'],
                        ['4. Kecemasan Sosial', 'Rasa tegang, cemas dinilai orang lain, serta kemampuan menenangkan diri.', 'Butir 13 - 16'],
                    ],
                 ],
                ],
                ['heading' => 'Interpretasi Rentang Skor Deskriptif (Non-Diagnostik)',
                 'paragraphs' => [
                    'Skor rata-rata berada pada rentang 1,00 hingga 4,00 dan dikelompokkan menjadi tiga level deskriptif: Rendah (≤2,00), Sedang (>2,00 s.d. 3,00), dan Tinggi (>3,00). Hasil menjadi cermin refleksi diri dan rujukan awal bagi Guru BK dalam merancang layanan bimbingan klasikal, kelompok, atau konseling individual.',
                 ],
                 'table' => [
                    'headers' => ['Rata-rata Skor', 'Level', 'Makna & Arah Dukungan Awal'],
                    'rows' => [
                        ['1,00 - 2,00', 'Rendah', 'Tekanan relatif rendah; pertahankan keterampilan relasi sehat.'],
                        ['2,01 - 3,00', 'Sedang', 'Tekanan sesekali terasa; dianjurkan berlatih modul dan berdiskusi dengan Guru BK.'],
                        ['3,01 - 4,00', 'Tinggi', 'Tekanan sosial tinggi; Guru BK dapat menawarkan konseling privat secara suportif.'],
                    ],
                 ],
                ],
            ],
            'quote' => [
                'label' => 'Temuan Survei Kebutuhan Awal (n = 31)',
                'text' => 'Meskipun rata-rata keseluruhan tergolong rendah (2,13), ditemukan titik kerentanan spesifik: 93,5% responden pernah merasa bersalah saat belum memenuhi harapan keluarga (Butir 7) dan 58,1% merasa cemas saat berada di tengah banyak orang (Butir 13). Di sisi lain, 96,8% merasa nyaman menjadi diri sendiri ketika berada bersama teman dekat.',
                'source' => 'BAB I Tabel 2 & 3 - Proposal Nakama Bridge',
            ],
        ],
        [
            'slug' => 'materi-landasan-teori-ilmiah',
            'title' => 'Landasan Teori: Pengaruh Teman Sebaya, Konformitas, CBT & Person-Centered',
            'category' => 'Dasar & Konsep',
            'duration' => 8,
            'summary' => 'Rangkuman empat kerangka teoretis yang menopang modul latihan Nakama Bridge: Influence-Compatibility Model, dinamika konformitas, terapi kognitif-perilaku (CBT), dan pendekatan berpusat pada pribadi Carl Rogers.',
            'reference' => 'Proposal Nakama Bridge - BAB II Kajian Pustaka (Laursen & Veenstra, 2021; Giletta et al., 2021; Evans et al., 2021; Rogers, 1961)',
            'reflection' => 'Pernahkah muncul "pikiran otomatis" yang membuatmu ragu berbicara di depan teman? Bukti nyata apa yang sebenarnya membantah kekhawatiran tersebut?',
            'suggested_tab' => 'modul',
            'sections' => [
                ['heading' => 'a. Pengaruh Teman Sebaya pada Masa Remaja',
                 'paragraphs' => [
                    'Menurut Influence-Compatibility Model (Laursen & Veenstra, 2021), pengaruh teman sebaya bukan hanya berupa paksaan sepihak, melainkan proses timbal balik untuk menjaga kecocokan dan rasa memiliki dalam kelompok.',
                    'Meta-analisis longitudinal oleh Giletta et al. (2021) menegaskan bahwa norma teman sebaya secara konsisten membentuk perilaku, cara memandang diri, dan pilihan keseharian remaja. Oleh karena itu, membangun lingkungan pertemanan yang sehat menjadi strategi preventif sekaligus kuratif yang sangat efektif.',
                 ],
                ],
                ['heading' => 'b. Membedakan Konformitas Adaptif dan Tekanan Teman Sebaya',
                 'paragraphs' => [
                    'Tidak semua penyesuaian diri itu buruk. Konformitas adaptif terjadi saat kita menghormati kesepakatan bersama demi kebaikan tanpa mengorbankan nilai diri. Sebaliknya, tekanan teman sebaya (peer pressure) yang merugikan terjadi ketika seseorang terpaksa melakukan hal yang bertentangan dengan prinsip pribadinya hanya karena takut dikucilkan.',
                 ],
                 'keyPoints' => [
                    'Ciri sehat: masih punya ruang berkata "tidak" dengan sopan tanpa kehilangan pertemanan.',
                    'Tanda waspada: selalu menyembunyikan pendapat asli karena takut ditertawakan atau disingkirkan.',
                 ],
                ],
                ['heading' => 'c. Kecemasan Sosial & Prinsip Kognitif-Perilaku (CBT)',
                 'paragraphs' => [
                    'Kecemasan sosial kerap diperkuat oleh pikiran otomatis yang melebih-lebihkan penilaian orang lain (misalnya: "Kalau aku salah bicara sedikit saja, semua orang akan menganggapku aneh"). Penelitian Evans et al. (2021) menunjukkan kecemasan sosial memerlukan latihan kognitif dan sosial yang lebih terarah dibanding kecemasan umum.',
                    'Dalam pendekatan CBT, peserta didik diajak mengenali pikiran otomatis tersebut, mengujinya dengan bukti nyata di lapangan, lalu menyusun kalimat alternatif yang lebih realistis dan menenangkan.',
                 ],
                ],
                ['heading' => 'd. Pendekatan Berpusat pada Pribadi (Person-Centered)',
                 'paragraphs' => [
                    'Berlandaskan pemikiran Carl Rogers (1961), seluruh umpan balik di Nakama Bridge disusun dengan empati, penerimaan tanpa syarat, dan keaslian. Aplikasi tidak boleh memberi cap atau label negatif kepada peserta didik, melainkan menghadirkan ruang refleksi yang membuat siswa merasa didengar dan berdaya menentukan langkahnya sendiri.',
                 ],
                ],
            ],
            'quote' => [
                'label' => 'Prinsip Komunikasi Suportif Carl Rogers (1961)',
                'text' => 'Perubahan yang bermakna tumbuh ketika seseorang diterima apa adanya dalam suasana yang aman, empatik, dan bebas dari penghakiman.',
                'source' => 'Landasan Person-Centered - BAB II Proposal Nakama Bridge',
            ],
        ],
        [
            'slug' => 'materi-perspektif-islam-dukungan-sosial',
            'title' => 'Dukungan Sosial Teman Sebaya dalam Perspektif Bimbingan & Konseling Islam',
            'category' => 'Perspektif Islam',
            'duration' => 7,
            'summary' => "Memahami korelasi erat antara dukungan sosial teman sebaya dan kesejahteraan psikologis remaja melalui nilai ukhuwah, ta'awun, dan kasih sayang dalam Al-Qur'an serta Hadis.",
            'reference' => "Proposal Nakama Bridge - BAB II Kajian Pustaka (Hasan Bastomi, 2026; QS. Al-Hujurat: 10; QS. Al-Ma'idah: 2; QS. Al-Baqarah: 286; HR. Bukhari & Muslim)",
            'reflection' => 'Kebaikan kecil atau kalimat penguat apa yang bisa kamu berikan hari ini kepada seorang teman di kelas agar ia merasa tidak sendirian?',
            'suggested_tab' => 'kartu',
            'sections' => [
                ['heading' => 'Makna Dukungan Sosial bagi Kesejahteraan Remaja',
                 'paragraphs' => [
                    'Dukungan sosial mencakup kehadiran emosional, rasa didengarkan, penghargaan diri, dan bantuan nyata ketika seseorang menghadapi masa sulit. Riset oleh Hasan Bastomi (2026) menemukan hubungan positif yang signifikan antara dukungan sosial teman sebaya berbasis nilai Islam dan kesejahteraan psikologis siswa (r = 0,528; p < 0,001; kontribusi efektif 27,84%).',
                 ],
                ],
                ['heading' => 'Pilar Nilai Islam dalam Pertemanan Sehat',
                 'paragraphs' => [
                    'Dalam tradisi Bimbingan dan Konseling Pendidikan Islam, relasi teman sebaya tidak sekadar pergaulan biasa, melainkan ikatan persaudaraan yang saling menjaga kehormatan, meringankan beban, dan menumbuhkan kebaikan bersama.',
                 ],
                 'table' => [
                    'headers' => ['Sumber Rujukan', 'Nilai Utama', 'Penerapan dalam Pertemanan Sehat'],
                    'rows' => [
                        ['QS. Al-Hujurat [49]: 10', 'Ukhuwah (Persaudaraan)', 'Menjaga kedamaian, menghindari ejekan, dan mendamaikan teman yang berselisih.'],
                        ["QS. Al-Ma'idah [5]: 2", "Ta'awun (Tolong-menolong)", 'Saling mendukung dalam kebaikan dan prestasi, serta menolak ajakan yang merugikan.'],
                        ['HR. Al-Bukhari no. 481 & Muslim no. 2585', 'Satu Bangunan yang Menguatkan', 'Menjadi pendengar yang tulus saat teman tertekan sehingga tidak ada yang merasa sendirian.'],
                        ['QS. Al-Baqarah [2]: 286', 'Kapasitas & Kelapangan Diri', 'Menyadari bahwa setiap orang memiliki batas kemampuan (Tafsir Al-Mishbah); wajar meminta bantuan.'],
                    ],
                 ],
                ],
                ['heading' => 'Muhasabah Opsional untuk Ketenangan Batin',
                 'paragraphs' => [
                    'Nakama Bridge menyediakan ruang refleksi diri (muhasabah) yang bersifat sukarela dan menghargai keberagaman latar belakang. Peserta didik diajak menata niat untuk menghargai dirinya sebagai ciptaan Allah yang bernilai, sembari berusaha berbuat baik kepada sesama teman dengan cara yang santun.',
                 ],
                ],
            ],
            'quote' => [
                'label' => 'Hadis Riwayat Al-Bukhari (No. 481) & Muslim (No. 2585)',
                'text' => 'Seorang mukmin terhadap mukmin lainnya bagaikan satu bangunan yang sebagiannya menguatkan sebagian yang lain.',
                'source' => 'Kajian Perspektif Islam - BAB II Proposal Nakama Bridge',
            ],
        ],
        [
            'slug' => 'materi-empat-modul-inti',
            'title' => '4 Materi Inti Jembatan Pertemanan (Rancangan Modul Latihan)',
            'category' => 'Keterampilan Pertemanan',
            'duration' => 9,
            'summary' => 'Panduan praktis empat modul inti dari Lampiran 4 Proposal Nakama Bridge: bersikap asertif, meluruskan pikiran cemas, berkomunikasi sehat dengan keluarga, dan membangun lingkar penguat.',
            'reference' => 'Proposal Nakama Bridge - Lampiran 4 Tabel 16 (Rancangan Empat Modul Latihan Jembatan Pertemanan)',
            'reflection' => 'Tuliskan satu kalimat "Saya Paham - Saya Merasa - Solusi" atau kalimat penolakan asertif yang ingin kamu latih minggu ini.',
            'suggested_tab' => 'modul',
            'sections' => [
                ['heading' => 'Ringkasan 4 Modul Jembatan Pertemanan',
                 'paragraphs' => [
                    'Keempat modul berikut dirancang berurutan sesuai indikator asesmen, berdurasi singkat (5-12 menit), dan langsung dapat dipraktikkan peserta didik dalam kehidupan sekolah maupun di rumah.',
                 ],
                 'table' => [
                    'headers' => ['Modul', 'Indikator Sasaran', 'Durasi', 'Tujuan Praktis'],
                    'rows' => [
                        ['1. Tetap Jadi Diriku', 'Konformitas Lingkungan Sosial', '10 menit', 'Berani berkata tidak secara sopan tanpa rasa bersalah.'],
                        ['2. Kenali Pikiranmu', 'Kecemasan Sosial', '12 menit', 'Menguji pikiran cemas dengan fakta melalui kartu refleksi CBT.'],
                        ['3. Bicara dengan Keluarga', 'Ekspektasi Keluarga & Lingkungan', '10 menit', 'Menyampaikan batas kemampuan dan perasaan secara asertif kepada orang tua.'],
                        ['4. Lingkar Saling Menguatkan', 'Tekanan Lingkungan & Dukungan Sebaya', '5 menit', 'Mengapresiasi dukungan teman dan membangun budaya saling peduli.'],
                    ],
                 ],
                ],
                ['heading' => '1. Tetap Jadi Diriku (Komunikasi Asertif)',
                 'paragraphs' => [
                    'Menolak ajakan teman yang tidak sesuai prinsip bukan berarti memutus pertemanan. Gunakan formula "Pesan-Saya (I-Message)" yang tegas namun tetap menjaga perasaan teman:',
                 ],
                 'keyPoints' => [
                    'Hargai ajakannya: "Makasih ya sudah diajak..."',
                    'Nyatakan batasmu dengan jujur: "...tapi untuk hal ini aku belum bisa ikut karena..."',
                    'Tawarkan alternatif positif: "...gimana kalau nanti istirahat kita ngobrol atau belajar bareng aja?"',
                 ],
                ],
                ['heading' => '2. Kenali Pikiranmu & 3. Bicara dengan Keluarga',
                 'paragraphs' => [
                    'Saat berhadapan dengan kecemasan sosial, berhentilah sejenak untuk melakukan pernapasan ritmis 4-7-8, lalu tanyakan pada diri sendiri: "Apakah ini fakta pasti atau sekadar perkiraan terburuk?"',
                    'Saat merasa tertekan oleh ekspektasi keluarga (yang dialami 93,5% responden pada studi awal), gunakan pola tiga langkah saat berbicara dengan orang tua atau wali:',
                 ],
                 'keyPoints' => [
                    'Saya Paham: "Aku paham Bapak/Ibu ingin yang terbaik untuk masa depanku..."',
                    'Saya Merasa: "...namun akhir-akhir ini aku merasa cukup tertekan dan kelelahan saat targetnya menumpuk..."',
                    'Solusi Bersama: "...aku ingin mendiskusikan jadwal belajar yang tetap realistis agar hasilku maksimal."',
                 ],
                ],
                ['heading' => '4. Lingkar Saling Menguatkan',
                 'paragraphs' => [
                    'Lingkungan kelas yang hangat lahir dari kebiasaan kecil yang konsisten: menyapa teman yang tampak menyendiri, tidak ikut menyebarkan gosip atau ejekan, serta mengirim apresiasi tulus melalui Dinding Dukungan Teman.',
                 ],
                ],
            ],
        ],
        [
            'slug' => 'materi-etika-privasi-batas-layanan',
            'title' => 'Etika Privasi Data (UU PDP), Keamanan Digital & Batas Layanan BK',
            'category' => 'Etika & Privasi',
            'duration' => 5,
            'summary' => 'Penjelasan hak privasi peserta didik berdasar UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi, standar etika ASCA, serta batas kewenangan profesional Guru BK.',
            'reference' => 'Proposal Nakama Bridge - BAB II Etika BK Digital, Lampiran 4 Teks Persetujuan & BAB III WCAG 2.2',
            'reflection' => 'Jika ada hal pribadi yang terasa berat dipikul sendirian, apakah kamu sudah siap menjadwalkan obrolan singkat dengan Guru BK sekolahmu?',
            'suggested_tab' => 'konseling',
            'sections' => [
                ['heading' => 'Pelindungan Data Pribadi & Penggunaan Kode Anonim',
                 'paragraphs' => [
                    'Mengacu pada UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi serta Standar Etika ASCA (2022) untuk konseling sekolah, seluruh data asesmen siswa dijaga kerahasiaannya menggunakan kode samaran atau identitas terkode. Informasi tidak dipublikasikan ke peserta didik lain dan hanya digunakan untuk kepentingan pendampingan BK di sekolah.',
                 ],
                 'keyPoints' => [
                    'Pengisian asesmen bersifat sukarela berdasarkan persetujuan peserta didik.',
                    'Kartu Dukungan Teman menggunakan nama samaran positif dan tanpa pesan yang menyinggung.',
                    'Siswa berhak meminta konseling privat secara langsung tanpa harus membuka detail masalah di ruang publik.',
                 ],
                ],
                ['heading' => 'Batas Layanan: Pendukung BK, Bukan Diagnosis Klinis',
                 'paragraphs' => [
                    'Aplikasi Nakama Bridge tidak memberikan diagnosis psikologis atau medis (seperti gangguan kecemasan klinis atau depresi) dan tidak menggantikan hubungan manusiawi dalam konseling tatap muka.',
                    'Segala bentuk interpretasi mendalam, rencana tindak lanjut individual, maupun rujukan ke tenaga profesional eksternal (psikolog/psikiater) sepenuhnya menjadi kewenangan dan pertimbangan etis Guru BK di sekolah.',
                 ],
                ],
            ],
            'quote' => [
                'label' => 'Standar Aksesibilitas & Kebermanfaatan (WCAG 2.2 & SUS)',
                'text' => 'Antarmuka Nakama Bridge dirancang dengan kontras warna ramah mata, navigasi yang jelas di Android, iOS, maupun Desktop Windows, serta kemudahan penggunaan yang memprioritaskan kenyamanan peserta didik.',
                'source' => 'BAB III Spesifikasi Kualitas - Proposal Nakama Bridge',
            ],
        ],
    ];
}

const MATERIAL_CATEGORIES = ['Dasar & Konsep', 'Keterampilan Pertemanan', 'Perspektif Islam', 'Etika & Privasi', 'Materi Sekolah'];
