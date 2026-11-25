# NAKAMA BRIDGE

Sistem Informasi Layanan Bimbingan & Konseling Sekolah (PHP + MySQL).
Rekonstruksi fungsional prototype Nakama Bridge dengan backend nyata:
autentikasi, otorisasi per-role, CRUD, asesmen, konseling, laporan.

## Stack
- PHP 8+ native (PDO), MySQL/MariaDB, HTML/CSS/JS vanilla.
- Target hosting: **InfinityFree** (phpMyAdmin).

## Struktur
```
nakama-bridge/
├── .htaccess                    # Keamanan Apache root (blokir .sql/.md, -Indexes, header)
├── config/
│   ├── .htaccess                # Deny akses langsung ke folder config
│   ├── database.php             # Koneksi PDO MySQL
│   └── google.example.php       # Template kredensial Google OAuth 2.0 (salin ke google.php)
├── includes/
│   ├── .htaccess                # Deny akses langsung ke folder includes
│   ├── auth.php                 # Sesi, otorisasi, CSRF, log aktivitas
│   ├── layout.php               # Kerangka sidebar, topbar, mobile drawer, toast, pagination, format tanggal
│   ├── assessment_data.php      # 16 butir instrumen, 4 indikator, scoring
│   ├── materials_data.php       # Master data 5 materi inti
│   ├── panduan_modal.php        # Modal Buku Pedoman Operasional Guru BK
│   ├── google_oauth.php         # Helper Google OAuth 2.0 & Sheets API v4 (cURL native)
│   ├── sheets_view.php          # Komponen bersama Google Sheets & CSV
│   └── multiplatform_view.php   # Komponen bersama panduan Multi-OS
├── assets/
│   ├── css/style.css            # Desain tema hijau tua & Plus Jakarta Sans (responsif mobile/iOS)
│   ├── js/app.js                # Toggle sandi ikon mata, validasi inline ID, modal fetch, popup OAuth, toast, radar
│   └── icon.svg                 # Ikon resmi PWA
├── siswa/                       # 9 modul Peserta Didik
├── guru/                        # 8 modul Guru BK
├── admin/                       # 8 modul Admin Sekolah & Super Admin
├── index.php                    # Halaman masuk universal (routing otomatis berdasar peran)
├── register.php                 # Pendaftaran (validasi kode sekolah & kelas)
├── logout.php                   # Penghancur sesi (POST + CSRF) & pencatat log
├── google_callback.php          # Endpoint callback OAuth 2.0 untuk Google Sheets
├── manifest.json                # Web App Manifest untuk instalasi PWA
├── database.sql                 # Skema 16 tabel MySQL
├── seed.sql                     # Data awal & akun percontohan
├── SPEC.md                      # Spesifikasi teknis implementasi
├── REVIEW-BRIEF.md              # Catatan audit historis & progres perbaikan
└── README.md                    # Petunjuk instalasi & pengoperasian
```

## Instalasi (lokal / XAMPP)
1. Buka phpMyAdmin (misalnya `http://localhost:8000/phpmyadmin/` atau `http://localhost/phpmyadmin/`).
2. Buat database baru bernama `nakama_bridge`.
3. Buka tab **Import**, pilih `database.sql`, lalu klik **Kirim/Import**.
4. Ulangi **Import** untuk berkas `seed.sql`.
5. Sesuaikan `config/database.php` bila port MySQL lokal Anda berbeda dari standar (default: `localhost`, port `3306`, user `root`, tanpa password).
6. Jalankan server lokal:
   - **Opsi A (CLI)**: buka terminal di folder proyek, jalankan `php -S localhost:8080`, lalu buka `http://localhost:8080`.
   - **Opsi B (htdocs XAMPP)**: salin folder proyek ke `htdocs/nakama-bridge`, lalu buka `http://localhost:8000/nakama-bridge/`.

## Instalasi (InfinityFree)
1. Buat akun & database MySQL di Control Panel InfinityFree.
2. Catat kredensial: **MySQL Hostname** (mis. `sqlXXX.infinityfree.com`), **MySQL Database Name**, **MySQL Username**, dan **MySQL Password**.
3. Buka phpMyAdmin InfinityFree melalui panel hosting.
4. Import berkas `database.sql`, kemudian import berkas `seed.sql`.
5. Unggah seluruh isi folder `nakama-bridge/` ke direktori `htdocs/` di hosting menggunakan File Manager atau FTP (FileZilla).
6. Edit berkas `config/database.php` pada hosting:
   - Ubah `DB_HOST` menjadi hostname database hosting (bukan `localhost`).
   - Isi `DB_NAME`, `DB_USER`, dan `DB_PASS` sesuai kredensial hosting.
7. Buka alamat domain Anda di peramban, aplikasi siap digunakan.
8. **Setelah import, hapus berkas `database.sql` dan `seed.sql` dari `htdocs/`** (sudah diblokir `.htaccess`, tapi lebih aman dihapus) dan **ganti semua sandi akun demo**.
9. *(Opsional, untuk mengaktifkan ekspor langsung ke Google Sheets)*: aktifkan Free SSL (`https://`) di InfinityFree, daftarkan `https://domain-anda/google_callback.php` di **Authorized redirect URIs** Google Cloud Console (aktifkan **Google Sheets API** dan ubah status OAuth ke **Publish App** bila ingin dipakai umum), lalu salin `config/google.example.php` menjadi `config/google.php` dan isi `GOOGLE_CLIENT_ID` & `GOOGLE_CLIENT_SECRET`.

> **Catatan keamanan hosting:**
> - `.htaccess` di root menolak unduhan `*.sql`, `*.md`, `*.env`, `*.log` dan mematikan directory listing. File `config/.htaccess` & `includes/.htaccess` memblokir akses langsung ke kode internal (hanya jalan di Apache; InfinityFree mendukung).
> - Jangan pakai kombinasi `root` + password kosong di hosting. Buat user database khusus.
> - Logout memakai metode **POST** dengan verifikasi token `_csrf` (bukan link GET), sehingga tombol Keluar aman dari serangan CSRF.

## Akun demo (seed)
| Peran | Login (Email / ID) | Sandi | Keterangan |
|---|---|---|---|
| Super Admin | `super@nakama.id` | `admin1234` | Akses lintas seluruh sekolah |
| Admin Sekolah | `admin@nakama.id` | `admin1234` | Lingkup SMA Contoh Nusantara |
| Guru BK | `guru.bk@sekolah.sch.id` | `gurubk123` | NIP: 1987654321 |
| Siswa | `siswa@nakama.id` | `siswa123` | ID: S-001 (Kelas XI-A) |

Kode sekolah demo: `NKB-001`. Kode kelas demo: `K10A`, `K10B`, `K11A`, `K11B`, `K12IPA`.
**Penting:** Ubah seluruh kata sandi bawaan sebelum web digunakan secara publik.

## Alur registrasi siswa
Siswa mendaftar mandiri di `register.php` dengan memasukkan **Kode Sekolah** (`NKB-001`) dan **Kode Kelas** (mis. `K11A`) yang sah (pencocokan tidak peka huruf besar/kecil, dengan pesan galat terpisah bila kode sekolah atau kode kelas belum terdaftar; kode kelas dikelola oleh Admin Sekolah / Super Admin). Nomor identitas unik (misal `S-002`) digenerate otomatis oleh sistem.

## Fitur Berdasarkan Peran

### 1. Peserta Didik (Siswa)
- **Beranda Portal (berbasis status):** kartu pengumuman sekolah + catatan ketentuan. Jika belum asesmen -> satu ajakan utama "Mulai Asesmen"; jika sudah -> ringkasan skor terakhir di atas plus aksi lanjutan (modul / perbarui asesmen / konseling).
- **Asesmen 16 Butir:** instrumen 16 butir skala Likert 1-4 dengan penunjuk progres dinamis (X / 16) dan kalkulasi otomatis ke 4 indikator.
- **Hasil Asesmen:** grafik radar 4 indikator tekanan (Konformitas, Ekspektasi, Edukasi/Sosial, Kecemasan) dengan penyesuaian teks anti-potong, skor total, rata-rata, level (Rendah ≤2,00; Sedang >2,00-3,00; Tinggi >3,00), dan riwayat pengisian. Skema level tunggal dipakai konsisten pada hasil, indikator, dan materi; interpretasi non-diagnostik.
- **Modul Pertemanan:** 4 modul interaktif:
  - *Modul 1*: Formula 3 Langkah Komunikasi Asertif + simulasi studi kasus 2 skenario dengan umpan balik benar/salah langsung.
  - *Modul 2*: Restrukturisasi kognitif CBT + timer latihan pernapasan ritmis 4-7-8 + penyimpanan kartu reframing pribadi ke database.
  - *Modul 3*: Indikator pertemanan sehat (green flags) vs tekanan sebaya negatif.
  - *Modul 4*: 4 langkah peran pendukung sebaya (*Upstander*) anti-perundungan.
  - *Komitmen Siswa*: pencatatan daftar komitmen mingguan siswa tersimpan ke database.
- **Kartu Dukungan Teman:** kirim kartu anonim antarteman (kategori motivasi/semangat/apresiasi/empati), hapus kartu buatan sendiri, dan dinding dukungan dengan tombol reaksi toggle berikon SVG (Suka, Peluk, Apresiasi; maksimal 1x per jenis per akun dan dapat dibatalkan tanpa reload).
- **Konseling Privat:** pengajuan konseling privat dengan pilihan urgensi dan waktu, disertai pemantauan status jadwal.
- **Ruang Materi:** pustaka materi berfilter kategori (Semua, Dasar & Konsep, Keterampilan Pertemanan, Perspektif Islam, Etika & Privasi, Materi Sekolah) dengan pencarian topik dan master-detail (perpindahan modul/kategori tanpa reload via `fetch`, mempertahankan materi aktif dan posisi baca).
- **Panduan Perangkat:** panduan instalasi PWA di Android, iOS, dan Windows.
- **Profil Akun:** informasi identitas terkode, pengubahan profil nama/email, serta penggantian kata sandi akun.

### 2. Guru Pembimbing (Guru BK)
- **Dasbor Agregat BK:** kartu identitas konselor ber-NIP dan nama sekolah (peringatan identitas & tombol ubah profil khusus peran Guru BK), 4 metrik agregat, diagram batang persentase 4 indikator sekolah (warna adaptif sesuai level), dan klasifikasi distribusi kebutuhan siswa.
- **Respon & Data Siswa:** tabel rekapitulasi asesmen siswa dengan pagination 10 data/halaman, format tanggal Indonesia, pratinjau catatan terpotong rapi, dan **modal pemeriksaan tanpa reload (`fetch`)** yang menampilkan Ringkasan 4 Indikator, lipatan Rincian Jawaban 16 Butir Siswa, serta form catatan tindak lanjut (otomatis mengubah status layanan dari `Belum Diperiksa` menjadi `Sudah Diperiksa` saat catatan disimpan).
- **Jadwal Konseling:** daftar permohonan konseling dengan pagination 10 data/halaman dan **modal kelola tanpa reload (`fetch`)** untuk verifikasi, penjadwalan tanggal/jam, serta catatan konselor privat.
- **Ruang Materi:** manajemen materi sekolah (tambah materi baru dan hapus materi buatan sekolah).
- **Cetak Laporan Resmi:** pratinjau dokumen resmi berkop instansi dengan tanda tangan Kepala Sekolah & Guru BK yang siap cetak / PDF.
- **Google Sheets:** ekspor langsung ke Google Sheets lewat Google OAuth 2.0 dalam jendela popup terpusat (`drive.file`, cukup isi `config/google.php`, dilengkapi info akun terhubung & tombol *Buka Spreadsheet Terakhir*) serta pengunduhan berkas rekapitulasi CSV (pemisah titik koma `sep=;` langsung rapi dibuka di Excel regional Indonesia maupun diimpor ke Google Sheets).
- **Setup Multi-OS:** panduan akses lintas perangkat.
- **Profil Guru BK:** menu khusus di sidebar Guru BK untuk pengaturan gelar, nama, NIP, unit pelayanan, email, dan ganti sandi.
- **Buku Pedoman Operasional Guru BK:** modal panduan resmi 5 bagian dengan dimensi tinggi tetap/konsisten (Landasan Filosofis, Interpretasi Skor 16 Butir, Alur 4 Layanan BK, Asas Kerahasiaan ABKIN, dan SOP Tindak Lanjut).

### 3. Admin Sekolah & Super Admin
- **Manajemen Pengguna:** pembuatan akun siswa/guru/admin dengan penetapan role, kelas, dan status aktif/nonaktif.
- **Jumlah Kelas:** pengelolaan kode kelas, nama kelas, tingkat, wali kelas, dan kapasitas siswa.
- **Pengumuman & Notifikasi:** pembuatan dan pengaktifan notifikasi resmi sekolah dengan prioritas (Informasi, Penting, Mendesak).
- **Pengelolaan Data Layanan:** pemantauan menyeluruh data asesmen, konseling, kartu dukungan, dan log aktivitas pengguna.
- **Laporan & Branding:** pengaturan kop dinas, nama sekolah, data kepala sekolah, tahun ajaran, dan teks footer laporan.
- **Google Sheets & Setup Multi-OS:** fasilitas ekspor data dan panduan multiplatform.
- **Manajemen Sekolah (Super Admin):** pengelolaan multi-sekolah lintas database dengan kode sekolah unik.

## Keamanan Sistem
- Kata sandi dienkripsi menggunakan algoritma bcrypt native PHP (`password_hash`).
- Setiap formulir POST dilindungi dengan verifikasi token CSRF (`_csrf`), termasuk logout.
- Autentikasi universal aman (Email / ID / NIP) dengan perutean dasbor otomatis sesuai peran akun.
- Rate-limit login: maksimal 5 percobaan gagal per 5 menit per sesi.
- Sesi: cookie `HttpOnly`, `SameSite=Lax`, `secure` otomatis saat HTTPS, `session.use_strict_mode`.
- Pemisahan data sekolah terisolasi (*multi-tenant scoping* otomatis); akses `?id=` diverifikasi kepemilikannya.
- Fitur tampil/sembunyikan sandi dengan ikon mata SVG (`tabindex="-1"`, ramah navigasi keyboard `Tab`) serta validasi formulir inline berbahasa Indonesia.
- Pencatatan otomatis riwayat aksi penting pengguna pada tabel `log_aktivitas`.
- Seluruh luaran teks dilindungi dari serangan XSS dengan fungsi sanitasi `htmlspecialchars`.
- Query database memakai *prepared statements* PDO (anti SQL Injection).
- `.htaccess` memblokir `.sql/.md/.env/.log`, directory listing, dan akses langsung ke `config/` + `includes/`.

## Tampilan & Responsivitas Mobile / iOS
- Desain antarmuka menggunakan palet hijau tua dan emas khas Nakama Bridge dengan tata letak terpusat yang proporsional (anti-*AI slop*), label status teks semantik bersih tanpa kotak/pill/titik, header tabel Sentence Case, serta `scrollbar-gutter: stable` agar tampilan tidak bergeser.
- Notifikasi aksi menggunakan **floating toast** di pojok kanan bawah dengan tombol tutup `×` dan auto-dismiss halus (4,5 detik, jeda otomatis saat hover) tanpa menggeser konten halaman.
- Tipografi menggunakan font resmi **Plus Jakarta Sans** via Google Fonts secara konsisten di seluruh antarmuka (termasuk tabel data & kode pengguna `tabular-nums`).
- Ikon antarmuka menggunakan vektor SVG monokrom (*stroke-based*) yang konsisten.
- Desain sepenuhnya responsif pada lebar mobile (390px iPhone) dan tablet (768px iPad) dengan nol *horizontal overflow*, modal layar penuh (`100dvh`), serta tap target sentuh minimal 40px.
- Sidebar bertransformasi menjadi *drawer* geser yang mulus pada layar ponsel dengan tombol morphing `☰` ↔ `×` di topbar, backdrop gelap, serta animasi tutup halus saat berpindah menu (tanpa bar navigasi duplikat).
- Mendukung fitur *Progressive Web App* (PWA) lengkap dengan `manifest.json`, ikon aplikasi, serta penanganan area aman (*safe area insets*) perangkat iOS.
