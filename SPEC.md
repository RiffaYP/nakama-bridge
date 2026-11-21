# NAKAMA BRIDGE - Spesifikasi Implementasi (PHP + MySQL)

Rekonstruksi prototype `nakama-bridge-bimbingan-konseling-digital.ai.studio`
sebagai aplikasi **PHP native + MySQL** untuk hosting **InfinityFree** (phpMyAdmin).
Tampilan/logika mengikuti prototype; backend dibuat nyata (auth, otorisasi, CRUD, sesi).

## Stack

- **Frontend:** HTML5, CSS (custom, tanpa framework, responsif), JavaScript vanilla.
- **Backend:** PHP 8+ (native, PDO). Tanpa framework.
- **DB:** MySQL, dikelola via phpMyAdmin.
- **Hosting:** InfinityFree. Koneksi via env/config.

## Peran (role)

| role         | Deskripsi            | Cakupan data                     |
|--------------|----------------------|----------------------------------|
| `super_admin`| Super Admin          | Seluruh sekolah                  |
| `admin`      | Admin Sekolah        | Hanya sekolah sendiri            |
| `guru`       | Guru BK Pembimbing   | Data siswa sekolah sendiri       |
| `siswa`      | Peserta Didik        | Data miliknya sendiri            |

Registrasi publik = **siswa** (wajib kode sekolah + kode kelas valid).
Admin/guru dibuat oleh Admin Sekolah / Super Admin.

## Pemisahan data (multi-tenant)

- Setiap `pengguna.id_sekolah` → tabel `sekolah`.
- Admin Sekolah & Guru BK hanya query `WHERE id_sekolah = :sess_school`.
- Super Admin lintas sekolah.
- Semua query ditegakkan di server (`includes/auth.php` + helper scope).

## Fitur per peran (pemetaan prototype)

### Siswa
- **Beranda Portal (berbasis status):** kartu pemberitahuan resmi sekolah + catatan ketentuan non-diagnostik selalu tampil. Isi utama menyesuaikan status:
  - *Belum pernah asesmen:* satu ajakan utama "Kenali Tekanan Sosial Anda" dengan tombol "Mulai Asesmen 16 Butir" (mengurangi duplikasi menu sidebar).
  - *Sudah asesmen:* ringkasan skor terakhir di bagian atas (skor /4.00, tingkat, tanggal) + dua aksi kontekstual ("Modul Pertemanan / Perbarui Asesmen" dan "Ajukan Konseling"). Bila status "Perlu Konseling Khusus", muncul ajakan konseling yang suportif.
- **Asesmen 16 Butir:** Likert 4 skala (STS, TS, S, SS / 1-4) dengan bar progres realtime (X / 16 terjawab), auto-scoring 4 indikator.
- **Hasil Asesmen:** skor total (/64), rata-rata (/4.00), satu level konsisten (Rendah/Sedang/Tinggi), grafik radar 4 dimensi (label auto-wrap anti-potong), riwayat asesmen.
- **Modul Pertemanan:** 4 modul interaktif:
  1. Modul 1: Komunikasi Asertif (Formula 3 Langkah + simulasi studi kasus interaktif 2 skenario).
  2. Modul 2: Reframing Kognitif & Timer Napas 4-7-8 + form simpan kartu reframing ke DB.
  3. Modul 3: Indikator Relasi Sehat vs Tekanan Sebaya Negatif.
  4. Modul 4: Sikap Suportif Anti-Perundungan (4 langkah Upstander).
  - Modul komitmen siswa (CRUD checklist aktif/selesai tersimpan di DB).
- **Kartu Dukungan Teman:** kirim kartu (kategori Semangat/Motivasi/Apresiasi/Empati, tema sage/gold), hapus kartu buatan sendiri (verifikasi kepemilikan server-side), dinding dukungan bergaris aksen atas tipis dengan tombol reaksi toggle berikon SVG (Suka, Peluk, Apresiasi) via `fetch()` tanpa reload (1x per jenis per akun melalui tabel `reaksi_kartu`, dapat mengaktifkan ketiganya bersamaan maupun membatalkan reaksi).
- **Konseling Privat:** formulir pengajuan (topik, urgensi, tempat, waktu, keluhan), tabel riwayat permohonan status & catatan konselor.
- **Ruang Materi:** hero pustaka, filter kategori (Semua, Dasar & Konsep, Keterampilan Pertemanan, Perspektif Islam, Etika & Privasi, Materi Sekolah), pencarian topik, master-detail (daftar kartu kiri sticky di desktop + pembaca konten kanan) dengan perpindahan modul/kategori tanpa reload (`fetch`) yang mempertahankan materi aktif saat berpindah kategori dan menjaga posisi baca, serta form catatan refleksi pribadi & penanda selesai (progress DB).
- **Panduan Perangkat:** panduan pasang PWA di Android, iOS Safari, dan Windows.
- **Profil Akun:** informasi identitas terkode (ID, kelas, sekolah), form ubah profil (nama & email), ganti kata sandi.

### Guru BK
- **Dasbor Agregat BK:** banner profil konselor (NIP, unit, sekolah) + tombol "Sesuaikan Profil BK" & "Cetak Laporan Resmi" serta alert identitas bila belum lengkap (khusus peran `guru`; untuk `admin`/`super_admin` banner menyesuaikan konteks agregat tanpa peringatan NIP), 4 kartu stat (Total Siswa Terasesmen, Rata-rata Skor Sekolah, Perlu Layanan Responsif, Permohonan Konseling Masuk), panel bar persentase tingkat tekanan per 4 indikator (warna adaptif sesuai level), panel distribusi kebutuhan siswa (Rendah/Sedang/Tinggi).
- **Respon & Data Siswa:** tabel rekap asesmen siswa sekolah sendiri dengan pagination server-side 10 data/halaman (`render_pager()`), format tanggal Indonesia, kolom pratinjau catatan terpotong ellipsis, serta **modal pemeriksaan & catatan tindak lanjut** yang dibuka via `fetch()` (`?partial=modal`, tanpa reload halaman, fallback link alami). Di dalam modal tampil Ringkasan 4 Indikator, lipatan Rincian Jawaban 16 Butir Siswa, dan form catatan guru & rencana tindak lanjut; menyimpan catatan otomatis mengubah status layanan `Belum Diperiksa` menjadi `Sudah Diperiksa`.
- **Jadwal Konseling:** tabel permohonan konseling masuk dengan pagination 10 data/halaman dan **modal kelola via `fetch()`** tanpa reload (verifikasi, ubah status: Menunggu/Disetujui/Sedang Berlangsung/Selesai/Ditolak, tanggal/jam jadwal, kotak keluhan siswa, dan catatan privat konselor).
- **Ruang Materi:** kelola materi sekolah (tambah materi baru + hapus materi sekolah sendiri, materi inti read-only).
- **Cetak Laporan Resmi:** pratinjau dokumen cetak resmi berkop sekolah/dinas, tabel rekapitulasi, blok tanda tangan Kepala Sekolah & Guru BK (print CSS ramah cetak/PDF).
- **Google Sheets:** ekspor langsung ke Google Sheets via OAuth 2.0 (jendela popup terpusat dengan fallback tab penuh) + Google Sheets API v4 (PHP `cURL` native, scope `drive.file`, blok info akun terhubung, tautan *Buka Spreadsheet Terakhir*, aktif otomatis saat `config/google.php` diisi) dan tombol Unduh Rekap CSV (format titik koma `sep=;` kompatibel Excel ID & impor Google Sheets) + tabel pratinjau.
- **Setup Multi-OS:** panduan instalasi PWA multiplatform.
- **Profil Guru BK:** menu khusus di sidebar Guru BK untuk sesuaikan nama lengkap, gelar, NIP, unit kerja, email, dan ganti sandi.

### Admin Sekolah
- **Manajemen Pengguna:** CRUD akun pengguna (siswa, guru; serta admin/super_admin bagi Super Admin) dalam lingkup sekolah sendiri, toggle aktif/nonaktif, penomoran kode otomatis (S-XXX, G-XXX, A-XXX, SA-XXX).
- **Jumlah Kelas:** CRUD kelas (kode kelas unik, nama, tingkat, wali kelas, kapasitas).
- **Pengumuman & Notifikasi:** CRUD pengumuman resmi (target role: semua/siswa/guru/admin, prioritas: Informasi/Penting/Mendesak, toggle aktif).
- **Pengelolaan Data Layanan:** tab data asesmen, data konseling, kartu dukungan teman, dan log aktivitas pengguna sekolah.
- **Laporan & Branding:** pengaturan branding instansi (nama portal, subjudul, kop dinas, nama sekolah, alamat, telepon, email, tahun ajaran, nama & NIP Kepala Sekolah, teks footer laporan), tombol unduh CSV dan cetak laporan.
- **Google Sheets:** ekspor rekapitulasi asesmen ke CSV dan integrasi Sheets.
- **Dasbor Agregat BK & Ruang Materi:** akses ke pemantauan agregat dan materi sekolah.
- **Setup Multi-OS:** panduan instalasi PWA.

### Super Admin
- Semua fitur Admin Sekolah + **lintas seluruh sekolah**.
- **Manajemen Sekolah:** CRUD data sekolah + penetapan kode unik sekolah.
- Pembuatan akun Admin Sekolah & akses global tanpa batas tenant.

## Keamanan & UI

- Sandi: `password_hash()` (bcrypt), verifikasi `password_verify()`.
- Autentikasi multi-peran dengan validasi tab di server (mencegah login silang role). **Role asli akun tidak ditimpa** oleh pilihan tab (Super Admin tetap `super_admin`).
- **Rate-limit login:** maksimal 5 percobaan gagal per 5 menit (berbasis sesi).
- Fitur tampil/sembunyikan sandi dengan ikon mata SVG (`tabindex="-1"`, `aria-pressed`) agar navigasi keyboard `Tab` tidak tersangkut.
- Validasi formulir inline berbahasa Indonesia (mengganti tooltip browser bawaan dengan pesan error inline per bidang + highlight input error; posisi galat autentikasi di bawah bidang input).
- Sesi PHP native (`session_start`, `session_regenerate_id`, cookie `httponly`, `SameSite=Lax`, `secure` otomatis saat HTTPS, `session.use_strict_mode`).
- **Logout hanya via POST + CSRF** (mencegah logout lewat link/CSRF).
- Proteksi CSRF token di setiap form POST (`_csrf`).
- Otorisasi server-side di setiap halaman (`require_role()`); akses `?id=` memverifikasi kepemilikan (`user_id`) atau scope sekolah.
- Multi-tenant query scoping otomatis (`school_scope()`), termasuk pada `admin/data.php` dan seluruh query `JOIN` per peran.
- Escape output konsisten dengan `htmlspecialchars` (helper `e()`).
- Log aktivitas otomatis di tabel `log_aktivitas`.
- **`base_url()` dihitung dari path skrip** (bukan sesi), aman untuk root maupun subfolder hosting.
- **`.htaccess`:** `Options -Indexes`, blokir akses langsung ke `config/` & `includes/`, larang unduh `.sql/.md/.env/.log`, header keamanan dasar (`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`), cache aset statis.
- **Aksesibilitas:** `:focus-visible`, `prefers-reduced-motion` (matikan animasi napas & transisi bila diminta), `aria-label`/`aria-expanded` pada tombol menu morphing `☰` ↔ `×`, `<nav>` berlabel, `role="progressbar"` pada progres asesmen, fokus terkunci + Esc pada modal, `tabindex="-1"` pada tombol toggle sandi.
- **Validasi asesmen:** himpunan ID butir harus cocok persis (bukan sekadar jumlah); jawaban dirender ulang bila ada yang kurang (tidak hilang).
- Desain tema hijau tua khas Nakama Bridge (`#0F5132`, `#0B3B24`, aksen emas `#F2A93B`), tipografi seragam **Plus Jakarta Sans** (Google Fonts, termasuk tabel data, metrik angka/timer, kode pengguna `tabular-nums`, dan tag `<code>` tanpa monospace, dengan hierarki heading mobile terjaga & kontras label sekunder sesuai WCAG AA), ikon SVG monokrom bebas kesan "AI slop" (label status teks warna semantik polos tanpa kotak/pill/titik, header tabel Sentence Case, format tanggal Indonesia ringkas konsisten di seluruh tabel, kartu distribusi, Modul 3, & panduan bergaris aksen kiri tipis 3px tanpa blok pastel lampu lalu lintas), tata letak terpusat (max-width 1140px) dengan `scrollbar-gutter: stable`, notifikasi **floating toast** pojok kanan bawah (`z-index: 120`, tombol `×`, auto-dismiss 4,5 detik dengan jeda saat hover), modal form editorial via `fetch()` tanpa reload, drawer sidebar mobile dengan tombol morphing `☰` ↔ `×` + backdrop + animasi tutup halus (tanpa bar navigasi duplikat), modal layar penuh `100dvh` di HP dengan tap target ≥ 40px, modal 5 bagian Buku Pedoman Operasional Guru BK dengan tinggi konsisten (`text-align: left`), manifest PWA + safe area iOS.

## Data (sesuai ketentuan klien)

- Akun & ID pengguna → `pengguna`
- Nama & profil (termasuk NIP & unit Guru BK) → `pengguna`
- Sekolah & kelas → `sekolah`, `kelas`
- Role akun → `pengguna.peran`
- Guru pembimbing → `pengguna.peran=guru`, `kelas.id_guru`
- Kode sekolah & kelas → `sekolah.kode`, `kelas.kode`
- Progres kegiatan → `kemajuan` (materi/modul/asesmen)
- Data asesmen → `asesmen`
- Data konseling → `konseling`
- Komitmen siswa → `komitmen`
- Catatan aktivitas pengelolaan akun → `log_aktivitas`

## Struktur folder

```
nakama-bridge/
├── .htaccess                    # Keamanan Apache root (Options -Indexes, blokir .sql/.md, header)
├── config/
│   ├── .htaccess                # Deny akses langsung ke folder config
│   ├── database.php             # Koneksi PDO MySQL (lokal & InfinityFree)
│   └── google.example.php       # Template kredensial Google OAuth 2.0 (salin ke google.php)
├── includes/
│   ├── .htaccess                # Deny akses langsung ke folder includes
│   ├── auth.php                 # Manajemen sesi, otorisasi peran, scoping sekolah, CSRF, log aktivitas
│   ├── layout.php               # Kerangka utama (sidebar drawer, topbar, toast, render_pager, format tanggal)
│   ├── assessment_data.php      # 16 butir instrumen, 4 indikator, & kalkulasi skor
│   ├── materials_data.php       # Master data 5 materi inti Nakama Bridge
│   ├── panduan_modal.php        # Modal Buku Pedoman Operasional Guru BK (5 bagian)
│   ├── google_oauth.php         # Helper Google OAuth 2.0 & Sheets API v4 (PHP cURL native)
│   ├── sheets_view.php          # Komponen bersama Google Sheets & ekspor CSV
│   └── multiplatform_view.php   # Komponen bersama panduan instalasi Multi-OS
├── assets/
│   ├── css/
│   │   └── style.css            # Tema hijau tua khas Nakama Bridge, Plus Jakarta Sans, responsif mobile/iOS
│   ├── js/
│   │   └── app.js               # Toggle sandi ikon mata, validasi inline ID, modal fetch, popup OAuth, toast, radar, studi kasus
│   └── icon.svg                 # Ikon resmi Nakama Bridge untuk PWA
├── siswa/
│   ├── dashboard.php            # Beranda portal siswa (berbasis status: belum/sudah asesmen)
│   ├── asesmen.php              # Pengisian 16 butir instrumen dengan bar progres
│   ├── hasil.php                # Rekapitulasi hasil asesmen & grafik radar
│   ├── modul.php                # 4 modul interaktif (asertif + simulasi kasus, CBT, relasi, upstander)
│   ├── kartu.php                # Pengiriman & dinding kartu dukungan sebaya
│   ├── konseling.php            # Pengajuan & riwayat konseling privat
│   ├── materi.php               # Pustaka materi master-detail & refleksi
│   ├── multiplatform.php        # Panduan perangkat PWA (Android / iOS / Windows)
│   └── profil.php               # Identitas akun, pembaruan profil & kata sandi
├── guru/
│   ├── dashboard.php            # Dasbor agregat BK (banner profil, bar 4 indikator, distribusi)
│   ├── asesmen.php              # Respon, pemeriksaan 16 butir, & catatan tindak lanjut (modal fetch + pagination)
│   ├── konseling.php            # Pengelolaan jadwal & verifikasi konseling (modal fetch + pagination)
│   ├── materi.php               # Pengelolaan & penambahan materi sekolah
│   ├── laporan.php              # Pratinjau & cetak laporan resmi berkop
│   ├── sheets.php               # Ekspor data asesmen ke Google Sheets OAuth & CSV
│   ├── multiplatform.php        # Panduan perangkat multiplatform
│   └── profil.php               # Pengaturan profil nama, gelar, NIP & unit BK
├── admin/
│   ├── dashboard.php            # Manajemen pengguna sekolah (CRUD akun)
│   ├── classes.php              # Pengelolaan jumlah kelas & kapasitas
│   ├── notifikasi.php           # Penerbitan pengumuman & notifikasi resmi
│   ├── data.php                 # Pengelolaan data layanan (asesmen, konseling, kartu, log)
│   ├── branding.php             # Pengaturan branding portal, kop dinas, & cetak laporan
│   ├── sheets.php               # Ekspor rekapitulasi ke Google Sheets OAuth & CSV
│   ├── multiplatform.php        # Panduan perangkat multiplatform
│   └── schools.php              # Manajemen sekolah (khusus Super Admin)
├── index.php                    # Halaman masuk sistem (tab role Peserta Didik / Guru BK / Admin)
├── register.php                 # Pendaftaran siswa (validasi kode sekolah & kelas)
├── logout.php                   # Penghancur sesi (POST + CSRF) & pencatat log keluar
├── google_callback.php          # Endpoint callback OAuth 2.0 Google Sheets (validasi state anti-CSRF)
├── manifest.json                # Web App Manifest untuk instalasi PWA
├── database.sql                 # Skema 16 tabel terstruktur (DDL)
├── seed.sql                     # Data awal indikator, 16 butir, materi, branding, & akun demo
├── SPEC.md                      # Spesifikasi teknis implementasi
├── REVIEW-BRIEF.md              # Catatan audit historis & status pembaruan
└── README.md                    # Petunjuk instalasi & pengoperasian lengkap
```

## Skoring asesmen

16 butir, skala 1-4, 4 indikator (butir 1-4, 5-8, 9-12, 13-16).
- Indikator avg = sum butir / 4; overall avg = total / 16.
- Satu skema level digunakan konsisten di indikator, keseluruhan, hasil, dan materi: `≤2,00 Rendah`, `>2,00-3,00 Sedang`, `>3,00 Tinggi`.
- Overall `Tinggi` → status layanan `Perlu Konseling Khusus`, selain itu `Belum Diperiksa` (otomatis berubah menjadi `Sudah Diperiksa` saat Guru BK menyimpan catatan atau rencana tindak lanjut).
- Interpretasi bersifat deskriptif/non-diagnostik, bukan diagnosis psikologis.
