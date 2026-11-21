# TASKS: Nakama Bridge

Penyelarasan dengan proposal UTS (Della Fitriyani) dan perbaikan hasil review kode.
Kerjakan berurutan. Satu tugas = satu commit.

---

## 0. Aturan kerja untuk OpenCode

1. Baca kode yang ada dulu. Jangan menebak isi file. Jika uraian di dokumen ini berbeda dengan kode asli, ikuti kode asli dan catat bedanya di `docs/GAP.md`.
2. Sebelum mulai: commit baseline (atau salin folder proyek) supaya bisa dikembalikan.
3. Perubahan yang menghapus data, halaman, atau kolom: tulis rencananya di `docs/GAP.md` dan tunggu persetujuan pemilik proyek. Lebih baik sembunyikan dari navigasi dan blokir aksesnya daripada menghapus kode.
4. Setiap tugas selesai: jalankan `php -l` pada semua file PHP, jalankan tes terkait, tulis hasilnya di pesan commit.
5. Tetap PHP native + MySQL tanpa framework, tanpa Composer, tanpa Node di produksi. Target shared hosting.
6. Semua data demo adalah data dummy. Jangan memasukkan data siswa sungguhan.
7. Jangan mengubah isi proposal. Jika kode dan proposal berbeda, catat di `docs/GAP.md`.

---

## 1. Keputusan pemilik proyek (jawab sebelum mulai; default di kurung)

- **D1. Jumlah peran.** Proposal menetapkan 3 peran: Siswa, Guru BK (sekaligus admin sekolah), Super Admin (disebut Admin Pusat). Kode sekarang punya 4 (`siswa`, `guru`, `admin`, `super_admin`). *(Default: ikuti proposal, 3 peran.)*
- **D2. Acuan desain.** Proposal menetapkan font Poppins, teks 16px, target sentuh 44px, lebar isi maksimal 900px, label kategori tanpa warna merah, dan menu atas. Prototipe ai.studio memakai sidebar. *(Default: ikuti proposal untuk semua angka, warna, dan font. Tata letak sidebar dipertahankan sampai ada keputusan dari Della atau dosen.)*
- **D3. Pemasangan database.** Proposal menulis "tabel dibuat otomatis saat pemasangan". Kode memakai impor `database.sql` lewat phpMyAdmin. *(Default: tetap impor SQL; minta Della menyesuaikan kalimat proposal.)*
- **D4. Ambang minimum agregat.** *(Default: kelas dengan kurang dari 5 siswa pengisi tidak menampilkan rata-rata. Konstanta `MIN_GROUP_SIZE = 5`. Data seed demo harus punya minimal 5 siswa per kelas.)*

Jika D1 dijawab "tetap 4 peran", lewati T1 tetapi tetap perbaiki bug sesi Super Admin di dalamnya.

---

## 2. Spesifikasi acuan (dari proposal)

### 2.1 Matriks hak akses (Tabel 9 dan 11 proposal)

| Data | Siswa | Guru BK | Super Admin |
|---|---|---|---|
| Data pengguna | Hanya dirinya | Nama/inisial siswa di sekolahnya. Nomor induk tidak ditampilkan | Nama sekolah dan akun guru saja |
| Hasil asesmen | Hasil pribadi lengkap | Hanya rata-rata dan persentase per kelas, tanpa nama | Hanya persentase pengisian. Tidak membaca jawaban per butir |
| Modul dan komitmen | Miliknya | Tidak bisa | Tidak bisa |
| Kartu dukungan | Kartu miliknya (pengirim atau penerima). Isi tidak terlihat pihak lain sebelum disetujui | Daftar kartu menunggu moderasi | Tidak bisa melihat isi |
| Permintaan temu | Status dan riwayat miliknya | Semua permintaan di sekolahnya | Tidak bisa |
| Catatan hasil temu | Tidak bisa | Bisa | Tidak bisa |
| Log aktivitas | Tidak bisa | Log sekolahnya | Semua log |

Aturan tambahan: akun siswa mendaftar sendiri dengan kode sekolah dan kode kelas. Akun guru dibuat oleh Super Admin. Akun Super Admin dibuat manual saat pemasangan. Log tidak bisa diubah atau dihapus siapa pun.

### 2.2 Aturan skoring (Subbab 3.4d, Lampiran 1)

- Skala: SS = 4, S = 3, TS = 2, STS = 1.
- Butir bernada pelindung (P) **dibalik** (skor = 5 dikurangi jawaban): butir **2, 4, 6, 8, 10, 12, 14, 16**. Butir lain bernada tekanan (T), tidak dibalik.
- Indikator: butir 1 sampai 4 konformitas, 5 sampai 8 ekspektasi keluarga, 9 sampai 12 tekanan lingkungan pendidikan atau sosial, 13 sampai 16 kecemasan sosial.
- Rerata dibulatkan 2 desimal. Kategori (berlaku untuk tiap indikator dan keseluruhan):
  - 1,00 sampai 1,75: **Sangat rendah**
  - 1,76 sampai 2,50: **Rendah**
  - 2,51 sampai 3,25: **Tinggi**
  - 3,26 sampai 4,00: **Sangat tinggi**
- Tidak ada kategori "Sedang". Tidak ada label otomatis seperti "Perlu Konseling Khusus". Keputusan tindak lanjut di tangan guru BK.

### 2.3 Umpan balik tetap (Tabel 26)

| Kategori | Kalimat |
|---|---|
| Sangat rendah | Pada bagian ini kamu tampak cukup nyaman. Pertahankan kebiasaan baikmu, dan kamu boleh mencoba modul untuk memperkuat pertemanan. |
| Rendah | Tekanan pada bagian ini terasa ringan. Jika sewaktu-waktu terasa lebih berat, kamu dapat membuka modul latihan atau bercerita kepada guru BK. |
| Tinggi | Tekanan pada bagian ini cukup terasa. Latihan berikut dapat membantu, dan guru BK siap menemanimu bila kamu ingin bercerita. |
| Sangat tinggi | Tekanan pada bagian ini terasa berat. Kamu tidak perlu menghadapinya sendirian; ajukan pertemuan dengan guru BK. |

Catatan di bawah hasil: hasil bukan diagnosis, keputusan tindak lanjut tetap pada guru BK.

### 2.4 Data uji skoring (`tests/scoring_test.php`)

Uji satu responden (urutan butir 1 sampai 16):

| Kasus | Jawaban | Total | Rerata | Kategori |
|---|---|---|---|---|
| Semua T dijawab 4, semua P dijawab 1 | 4,1,4,1,... | 64 | 4,00 | Sangat tinggi |
| Semua T dijawab 1, semua P dijawab 4 | 1,4,1,4,... | 16 | 1,00 | Sangat rendah |
| Semua jawaban 3 | 3 ×16 | 40 | 2,50 | Rendah |
| Semua jawaban 2 | 2 ×16 | 40 | 2,50 | Rendah |
| Semua 3, satu butir T diganti 4 | | 41 | 2,56 | Tinggi |
| Total 28 | | 28 | 1,75 | Sangat rendah |
| Total 29 | | 29 | 1,81 | Rendah |

Uji rekonsiliasi dengan angket n = 31 (Lampiran 2). Jumlah respons per butir (SS, S, TS, STS):

| Butir | Arah | SS | S | TS | STS |
|---|---|---|---|---|---|
| 1 | T | 1 | 9 | 17 | 4 |
| 2 | P | 5 | 18 | 7 | 1 |
| 3 | T | 2 | 3 | 16 | 10 |
| 4 | P | 19 | 11 | 1 | 0 |
| 5 | T | 2 | 10 | 14 | 5 |
| 6 | P | 6 | 18 | 6 | 1 |
| 7 | T | 11 | 18 | 2 | 0 |
| 8 | P | 17 | 12 | 2 | 0 |
| 9 | T | 2 | 3 | 20 | 6 |
| 10 | P | 8 | 21 | 2 | 0 |
| 11 | T | 3 | 4 | 19 | 5 |
| 12 | P | 5 | 18 | 7 | 1 |

Hasil yang harus keluar (jumlah skor tekanan setelah pembalikan, dibagi 124): butir 1 sampai 4 = 238, rerata **1,92**. Butir 5 sampai 8 = 284, rerata **2,29**. Butir 9 sampai 12 = 252, rerata **2,03**. Indikator kecemasan sosial tidak dipakai dalam uji ini karena baris butir 16 di Lampiran 2 hanya berjumlah 21 responden (seharusnya 31).

### 2.5 Token desain menurut proposal (Tabel 20 dan 21)

| Token | Nilai | Pemakaian |
|---|---|---|
| `--primary` | `#1E6B52` | Tombol utama, judul bagian |
| `--primary-dark` | `#0F3D2E` | Judul, bilah atas atau sidebar |
| `--accent` | `#F2A93B` | Tombol ajakan, penanda perhatian |
| `--bg` | `#F3F8F5` | Latar halaman |
| `--text` | `#1D2B26` | Teks utama |
| `--text-soft` | `#52625B` | Keterangan, petunjuk |
| Kategori sangat rendah / rendah / tinggi / sangat tinggi | `#DDEFE6` / `#BFE0D0` / `#F8DFA8` / `#F2BFA8` | Label kategori, teks `#0F3D2E` |

Font Poppins (cadangan Arial, sans-serif). Teks isi 16px, tinggi baris 1,5. Tombol tinggi minimal 44px. Lebar isi maksimal 900px. Merah hanya untuk pesan galat dan tombol hapus, tidak untuk kategori hasil.

---

## 3. Tugas

### Fase A. Persiapan

**T0. Baseline dan inventaris (hanya baca, jangan ubah kode)**
- Commit baseline. Jalankan `php -l` semua file.
- Buat `docs/GAP.md` berisi: (a) tabel halaman dan peran yang boleh membukanya; (b) daftar semua halaman yang membaca id dari `$_GET` atau `$_POST` dan cara tiap halaman memeriksa kepemilikan; (c) tabel menu proposal (Tabel 10) dibandingkan halaman yang sudah ada: ada, sebagian, belum; (d) semua perbedaan kode dan proposal yang ditemukan.
- Selesai jika: `GAP.md` ada dan sudah ditinjau pemilik proyek.

### Fase B. Keamanan dan bug (wajib sebelum hosting)

**T1. Sederhanakan peran menjadi 3 (setelah D1) dan perbaiki sesi Super Admin**
- Bug di `index.php`: untuk akun `super_admin`, `$realRole` menjadi `admin`, lalu `$u['role'] = $realRole; login_session($u)` menyimpan sesi sebagai `admin`. Akibatnya cabang `super_admin` di `school_scope()` tidak pernah jalan dan menu Super Admin tidak muncul. Verifikasi dulu di kode asli.
- Ubah enum `users.role` menjadi `siswa`, `guru`, `super_admin`. Migrasikan baris `admin` menjadi `guru`. Tab login: Siswa, Guru BK, Admin Pusat (= `super_admin`). Hapus pemetaan `realRole` dan jangan menimpa `$u['role']`.
- Gabungkan fungsi halaman `admin/*` yang relevan ke `guru/*` (kelas dan kode kelas, agregat, ekspor CSV, pengumuman). Manajemen sekolah dan akun guru hanya `super_admin`. Fitur di luar proposal (mis. branding) disembunyikan, bukan dihapus.
- Perbarui `nav_items()`, `seed.sql`, `database.sql`.
- Selesai jika: sesi `super_admin` tersimpan sebagai `super_admin`, menunya muncul, ia bisa melihat statistik lintas sekolah, dan tab login hanya 3.

**T2. Berkas sensitif dan konfigurasi**
- Jangan sertakan `database.sql`, `seed.sql`, `tests/`, `docs/`, `.git` di paket yang diunggah (lihat T19).
- Tambah `.htaccess` di root, uji dulu (jika 500, hapus baris `Options`):
  ```apache
  Options -Indexes
  <FilesMatch "\.(sql|md|log|bak|env|example)$">
    <IfModule mod_authz_core.c>
      Require all denied
    </IfModule>
    <IfModule !mod_authz_core.c>
      Order allow,deny
      Deny from all
    </IfModule>
  </FilesMatch>
  ```
- Tambah `.htaccess` di `config/` dan `includes/`:
  ```apache
  <IfModule mod_authz_core.c>
    Require all denied
  </IfModule>
  <IfModule !mod_authz_core.c>
    Deny from all
  </IfModule>
  ```
- Pindahkan kredensial ke `config/database.local.php` (masuk `.gitignore`), sediakan `config/database.example.php`. Jangan memakai `root` dengan sandi kosong di versi hosting.
- Produksi: `display_errors` off, galat ke log. Ganti semua sandi di `seed.sql`. Sandi minimal 8 karakter.
- Selesai jika: akses langsung ke `/database.sql` dan `/config/database.php` memberi 403, dan tidak ada sandi seed yang lemah.

**T3. Terapkan matriks hak akses (bagian 2.1)**
- Audit semua halaman di daftar `GAP.md` (b). Tiap halaman yang menerima id harus memeriksa: siswa hanya miliknya, guru hanya sekolahnya, Super Admin sesuai matriks. Contoh: `siswa/hasil.php?id=`.
- `school_scope()` hanya melindungi query yang memanggilnya. Pastikan SEMUA query pada tabel yang punya `school_id` memakainya. Buat helper terpusat (mis. `fetch_owned(...)`) agar tidak berulang.
- Guru: halaman asesmen dan laporan hanya menampilkan agregat per kelas tanpa nama, dengan `MIN_GROUP_SIZE` (D4). Daftar siswa hanya nama/inisial dan status pengisian, tanpa skor dan tanpa nomor induk.
- Super Admin: tidak ada query yang membaca `assessment_answers`, isi `peer_cards`, `counseling`, `commitments`.
- Guru tidak membaca `commitments` dan progres modul siswa. Siswa tidak membaca kolom catatan hasil temu (jangan `SELECT *` di halaman siswa).
- Selesai jika: tes T4 lolos.

**T4. Tes akses otomatis (`tests/access_matrix.php`)**
- Skrip CLI: jalankan `php -S localhost:8000` lalu uji dengan cURL memakai akun seed. Minimal 15 kasus: siswa A membuka hasil siswa B; guru sekolah A membuka data sekolah B; siswa membuka `/guru/*`; guru membuka halaman Super Admin; tanpa login; POST tanpa token CSRF (harap 419); `register.php` dengan `role=super_admin` atau `role=guru` di POST (harap ditolak); akses `/config/database.php` (harap 403).
- Selesai jika: semua kasus lolos dan skrip mencetak ringkasan lolos/gagal.

**T5. Skoring sesuai proposal dan alur asesmen**
- Terapkan bagian 2.2 di `includes/assessment_data.php`: pembalikan butir P, 4 kategori. Hapus `level_from_avg()` dan kategori "Sedang". Hapus status "Perlu Konseling Khusus". Migrasikan nilai lama di `assessments`.
- Validasi di `siswa/asesmen.php`: himpunan ID jawaban harus sama persis dengan ID di `assessment_items`. Jangan hardcode `/16` (pakai jumlah butir). Hapus default `?? 2`. Verifikasi kolom arah (T/P) butir di DB sesuai Lampiran 1.
- Jika ada butir kosong: tampilkan ulang form dengan jawaban yang sudah diisi tetap terpilih dan sorot butir kosong. Tambah validasi sisi klien.
- Tambah langkah "Tinjau jawaban" sebelum kirim (siswa masih bisa mengubah), pesan penutup setelah kirim, dan setelah terkirim hanya bisa dilihat.
- Tulis `tests/scoring_test.php` dari bagian 2.4.
- Selesai jika: semua uji di 2.4 lolos, termasuk rekonsiliasi 1,92 / 2,29 / 2,03.

**T6. Sesi, login, registrasi**
- Cookie sesi `secure` saat HTTPS, `session.use_strict_mode=1`, sesi berakhir otomatis setelah tidak aktif 30 menit (proposal: sesi berakhir otomatis).
- Logout menjadi POST dengan CSRF.
- Batasi percobaan login (tabel `login_attempts`): 5 gagal per kombinasi identitas dan IP dalam 15 menit, lalu tunda 10 menit. Batasi juga percobaan kode sekolah dan kode kelas di `register.php`.
- Registrasi: peran ditentukan server (selalu `siswa`), tidak pernah dari input.
- Tambah `DEMO_MODE` (default `false`). Dropdown "Akun Terdaftar (Opsional)" di login hanya muncul jika `true`.
- Selesai jika: ada uji untuk rate-limit, timeout, dan peran registrasi.

**T7. `base_url()` tanpa sesi**
- `$_SESSION['_base_depth']` bermasalah saat dua tab membuka halaman di kedalaman folder berbeda. Hitung dari konstanta `BASE_PATH` atau dari `SCRIPT_NAME`. Hapus `set_root_depth()` dan `set_subfolder_depth()`.
- Selesai jika: dua tab (halaman root dan halaman subfolder) dibuka bergantian dan semua tautan serta redirect tetap benar.

**T8. Integritas data**
- `next_kode()`: pakai transaksi + `UNIQUE(kode)` dengan retry saat bentrok.
- `activity_log`: FK ke `users` memakai `ON DELETE SET NULL` (bukan `CASCADE`). Pastikan tidak ada `UPDATE` atau `DELETE` ke tabel ini di seluruh kode.
- Hapus teks "Sinkronisasi Aktif · jam" dari sidebar.
- Selesai jika: dua pendaftaran serentak tidak menghasilkan kode ganda dan log tetap ada setelah akun dihapus.

### Fase C. Kesesuaian dengan proposal

**T9. Persetujuan, kebijakan privasi, ajakan konsultasi**
- Halaman Informasi dan Persetujuan memakai teks draf di Lampiran 4 proposal. Siswa wajib menyetujui sebelum asesmen pertama. Simpan `consented_at` di `users`.
- Tambah halaman Kebijakan Privasi, Tentang Sistem, dan Panduan Pengguna.
- Setiap halaman siswa menampilkan ajakan berkonsultasi dengan guru BK, dan tombol "Ajukan temu konseling" selalu mudah dijangkau. Sertakan kalimat: jika butuh bantuan segera, hubungi guru BK atau orang dewasa yang dipercaya.

**T10. Hasil dan umpan balik**
- Profil hasil per indikator dan keseluruhan memakai kalimat tetap bagian 2.3, label kategori berwarna lembut (token 2.5, tanpa merah), selalu disertai teks.
- Tombol modul latihan dan ajukan temu di halaman hasil. Halaman Riwayat Asesmen untuk membandingkan hasil antar periode.
- Hapus semua tampilan yang berkesan vonis atau diagnosis.

**T11. Temu konseling**
- Form siswa: alasan, waktu yang diinginkan, catatan singkat. Status: Menunggu, Disetujui, Dijadwalkan, Selesai.
- Guru: ubah status, atur jadwal, isi catatan hasil temu (tidak terlihat siswa). Jadwal dan riwayat tampil untuk siswa dan guru.
- Selesai jika: catatan hasil temu tidak muncul di HTML halaman siswa maupun Super Admin (cek sumber halaman).

**T12. Kartu dukungan teman**
- Pesan hanya dari templat yang disetujui guru (tanpa teks bebas, tanpa chat). Pilih penerima dari teman sekelas.
- Status: menunggu persetujuan, terkirim, perlu perbaikan. Guru memoderasi (setujui/tolak + alasan). Pengirim bisa membatalkan sebelum disetujui. Penerima melihat di "Kartu untuk Saya".
- Selesai jika: isi kartu tidak terlihat penerima maupun pihak lain sebelum disetujui.

**T13. Modul dan komitmen**
- Empat modul sesuai Lampiran 4 (Tabel 25), dengan status belum, dipelajari, selesai. Catatan: nama modul 2 dan 3 di Tabel 10 (Bab III) berbeda dari Tabel 25. Pakai nama Tabel 25 dan catat di `GAP.md`.
- Komitmen: pilih langkah kecil, catatan dengan tanggal, riwayat. Pribadi, tidak terlihat guru maupun Super Admin.

**T14. Super Admin**
- Sekolah: daftar, tambah, aktifkan/nonaktifkan, kode akses pendaftaran. Akun guru: buat, nonaktifkan, atur ulang sandi (kolom `must_change_password`, wajib ganti saat login berikutnya).
- Statistik sistem tanpa data pribadi. Log aktivitas lengkap (waktu, pengguna, jenis tindakan, IP). Halaman Pengaturan Keamanan berisi panduan pemisahan data.

**T15. PWA**
- `manifest.json` dengan ikon PNG 192 dan 512 (SVG saja kurang andal di semua perangkat). Service worker minimal yang hanya menyimpan aset statis, tidak boleh menyimpan halaman yang butuh login (perangkat bersama di sekolah).
- Selesai jika: bisa dipasang di Android Chrome dan halaman berlogin tidak tersimpan di cache.

### Fase D. UI/UX dan aksesibilitas

**T16. Token desain**
- Terapkan bagian 2.5 (setelah D2). Definisikan skala tipografi (maksimal 6 ukuran), skala radius (2 sampai 3), dan skala spasi. Hapus semua inline style dan hex di luar token.
- Hapus override `[style*="grid-template-columns"] ... !important`. Ganti dengan kelas (`.grid-2`, `.grid-3`, `.grid-4`).
- Kurangi bobot tebal: bobot 700 hanya untuk judul dan tombol utama, elemen sekunder 500 sampai 600.
- Setelah ganti font ke Poppins, uji ulang tanpa gulir mendatar di 320px, 390px, 768px.

**T17. Dashboard siswa dan navigasi**
- Dashboard berbasis status: belum asesmen, satu tombol utama "Mulai Asesmen". Sudah asesmen, hasil terakhir dan langkah berikutnya di bagian atas.
- Hapus kartu pintasan "Layanan 01 sampai 04" yang menduplikasi menu, atau ubah menjadi alur nyata. Kelompokkan menu sidebar (Layanan, Bantuan, Akun). Hilangkan duplikasi antara breadcrumb dan judul halaman.

**T18. Aksesibilitas (Tabel 24 proposal)**
- `lang="id"`, kontras 4,5:1, `:focus-visible` jelas, semua fungsi bisa lewat papan ketik, reflow 320px, teks bisa diperbesar 200%, target sentuh 44px.
- `aria-label` dan `aria-expanded` untuk tombol `☰`, `aria-label` berbeda untuk tiap `<nav>`, `role="progressbar"` pada bar progres, `<fieldset>` dan `<legend>` pada tiap butir Likert, perangkap fokus pada modal.
- Radar chart diberi tabel teks pengganti. Napas 4-7-8 menghormati `prefers-reduced-motion`.

### Fase E. Hosting dan serah terima

**T19. Paket rilis dan pemasangan**
- Buat `docs/DEPLOY.md` dan skrip yang membuat paket unggahan tanpa `*.sql`, `tests/`, `docs/`, `.git`.
- Langkah di dokumen: buat database di panel hosting; sesuaikan host MySQL (biasanya bukan `localhost`) dan kredensial di `config/database.local.php`; impor `database.sql` lewat phpMyAdmin (seed demo terpisah); pilih PHP 8; unggah ke `htdocs`; aktifkan HTTPS; `DEMO_MODE=false`.
- Akun Super Admin dibuat manual: hasilkan hash secara lokal dengan `php -r "echo password_hash('GANTI-DENGAN-SANDI-KUAT', PASSWORD_DEFAULT), PHP_EOL;"`, lalu masukkan lewat phpMyAdmin. Jangan membuat skrip pendaftaran admin yang bisa diakses publik.
- Setelah uji: hapus data uji (proposal: data uji dihapus setelah pengujian).

**T20. Uji penerimaan**
- Jalankan skenario Tabel 14 proposal di hosting: pendaftaran, login tiga peran, asesmen, skoring, profil, hak akses, pemisahan data antar sekolah (minimal dua sekolah), dasbor.
- Jalankan `tests/access_matrix.php` dan `tests/scoring_test.php` terhadap versi hosting atau salinannya. Uji di lebar 320px dan HP sungguhan.

**T21. Dokumentasi**
- `README.md`: struktur folder, matriks peran, cara menjalankan tes, ERD sederhana (15 tabel).
- `docs/GAP.md` final: perbedaan proposal dan implementasi yang belum diselesaikan, untuk dikonsultasikan ke Della (mis. navigasi sidebar vs menu atas, kalimat "tabel dibuat otomatis", dropdown "Akun Terdaftar", nama modul, baris butir 16 di Lampiran 2).

---

## 4. Definisi selesai

- [ ] `php -l` bersih untuk semua file.
- [ ] `tests/scoring_test.php` dan `tests/access_matrix.php` lolos.
- [ ] Tidak ada berkas `.sql` atau konfigurasi yang bisa diunduh publik.
- [ ] Sesi Super Admin benar, tes dua sekolah lolos untuk guru dan Super Admin.
- [ ] Skoring dan kategori identik dengan proposal. Tidak ada label otomatis yang berkesan diagnosis.
- [ ] Tidak ada gulir mendatar di 320px, 390px, 768px.
- [ ] `docs/GAP.md` final sudah dibaca pemilik proyek.
