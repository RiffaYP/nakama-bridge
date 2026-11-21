-- Nakama Bridge - skema & data awal (phpMyAdmin / MySQL / MariaDB)
-- Import ke database baru di InfinityFree lalu sesuaikan config/database.php.
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ===========================================================
-- Sekolah & kelas
-- ===========================================================
CREATE TABLE IF NOT EXISTS sekolah (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama         VARCHAR(160) NOT NULL,
    kode         VARCHAR(24)  NOT NULL UNIQUE,
    alamat       VARCHAR(255) DEFAULT '',
    telepon      VARCHAR(40)  DEFAULT '',
    email        VARCHAR(120) DEFAULT '',
    kepala_nama  VARCHAR(120) DEFAULT '',
    kepala_nip   VARCHAR(40)  DEFAULT '',
    dibuat       TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS kelas (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_sekolah   INT UNSIGNED NOT NULL,
    kode         VARCHAR(24)  NOT NULL,
    nama         VARCHAR(60)  NOT NULL,
    tingkat      VARCHAR(30)  DEFAULT '',
    wali_kelas   VARCHAR(120) DEFAULT '',
    id_guru      INT UNSIGNED NULL,
    kapasitas    SMALLINT UNSIGNED DEFAULT 36,
    dibuat       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_kode_kelas (id_sekolah, kode),
    FOREIGN KEY (id_sekolah) REFERENCES sekolah(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ===========================================================
-- Akun / pengguna
-- ===========================================================
CREATE TABLE IF NOT EXISTS pengguna (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode           VARCHAR(24)  NOT NULL UNIQUE,
    nama           VARCHAR(120) NOT NULL,
    email          VARCHAR(150) NOT NULL UNIQUE,
    kata_sandi     VARCHAR(255) NOT NULL,
    peran          ENUM('siswa','guru','admin','super_admin') NOT NULL DEFAULT 'siswa',
    id_sekolah     INT UNSIGNED NULL,
    id_kelas       INT UNSIGNED NULL,
    nip            VARCHAR(40)  DEFAULT '',
    unit           VARCHAR(120) DEFAULT '',
    status         ENUM('Aktif','Nonaktif') NOT NULL DEFAULT 'Aktif',
    login_terakhir DATETIME NULL,
    dibuat         TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_email (email),
    FOREIGN KEY (id_sekolah) REFERENCES sekolah(id) ON DELETE SET NULL,
    FOREIGN KEY (id_kelas)   REFERENCES kelas(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ===========================================================
-- Butir instrumen asesmen (16) + indikator (4)
-- ===========================================================
CREATE TABLE IF NOT EXISTS indikator (
    id          TINYINT UNSIGNED PRIMARY KEY,
    nama        VARCHAR(120) NOT NULL,
    nama_pendek VARCHAR(60)  NOT NULL,
    deskripsi   VARCHAR(255) DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS butir_asesmen (
    id                 TINYINT UNSIGNED PRIMARY KEY,
    id_indikator       TINYINT UNSIGNED NOT NULL,
    pernyataan         TEXT NOT NULL,
    deskripsi_kategori VARCHAR(160) DEFAULT '',
    FOREIGN KEY (id_indikator) REFERENCES indikator(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ===========================================================
-- Hasil asesmen
-- ===========================================================
CREATE TABLE IF NOT EXISTS asesmen (
    id                BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_pengguna       INT UNSIGNED NOT NULL,
    id_sekolah        INT UNSIGNED NULL,
    skor_total        SMALLINT UNSIGNED NOT NULL,
    skor_rata         DECIMAL(4,2) NOT NULL,
    level_keseluruhan VARCHAR(16) NOT NULL,
    status_layanan    VARCHAR(40) NOT NULL DEFAULT 'Belum Diperiksa',
    catatan_guru      TEXT NULL,
    tindak_lanjut     TEXT NULL,
    dibuat            TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_pengguna) REFERENCES pengguna(id) ON DELETE CASCADE,
    FOREIGN KEY (id_sekolah)  REFERENCES sekolah(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS jawaban_asesmen (
    id_asesmen BIGINT UNSIGNED NOT NULL,
    id_butir   TINYINT UNSIGNED NOT NULL,
    skor       TINYINT UNSIGNED NOT NULL,
    PRIMARY KEY (id_asesmen, id_butir),
    FOREIGN KEY (id_asesmen) REFERENCES asesmen(id) ON DELETE CASCADE,
    FOREIGN KEY (id_butir)   REFERENCES butir_asesmen(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ===========================================================
-- Konseling privat
-- ===========================================================
CREATE TABLE IF NOT EXISTS konseling (
    id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_pengguna      INT UNSIGNED NOT NULL,
    id_sekolah       INT UNSIGNED NULL,
    topik            VARCHAR(80)  NOT NULL,
    urgensi          VARCHAR(60)  NOT NULL,
    tempat           VARCHAR(80)  NOT NULL,
    waktu_diminati   VARCHAR(80)  DEFAULT '',
    catatan          TEXT NULL,
    status           ENUM('Menunggu Verifikasi','Disetujui & Terjadwal','Sedang Berlangsung','Selesai','Ditolak') NOT NULL DEFAULT 'Menunggu Verifikasi',
    jadwal_tanggal   DATE NULL,
    jadwal_jam       VARCHAR(40) DEFAULT '',
    catatan_konselor TEXT NULL,
    dibuat           TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_pengguna) REFERENCES pengguna(id) ON DELETE CASCADE,
    FOREIGN KEY (id_sekolah)  REFERENCES sekolah(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ===========================================================
-- Kartu dukungan teman
-- ===========================================================
CREATE TABLE IF NOT EXISTS kartu_teman (
    id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_pengguna   INT UNSIGNED NULL,
    id_sekolah    INT UNSIGNED NULL,
    nama_pengirim VARCHAR(120) NOT NULL,
    nama_penerima VARCHAR(120) NOT NULL,
    pesan         TEXT NOT NULL,
    kategori      VARCHAR(40)  NOT NULL DEFAULT 'Semangat',
    tema_warna    VARCHAR(20)  NOT NULL DEFAULT 'sage',
    jumlah_suka   INT UNSIGNED DEFAULT 0,
    jumlah_peluk  INT UNSIGNED DEFAULT 0,
    jumlah_tepuk  INT UNSIGNED DEFAULT 0,
    dibuat        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_pengguna) REFERENCES pengguna(id) ON DELETE SET NULL,
    FOREIGN KEY (id_sekolah)  REFERENCES sekolah(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS reaksi_kartu (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_kartu    BIGINT UNSIGNED NOT NULL,
    id_pengguna INT UNSIGNED NOT NULL,
    jenis       ENUM('suka','peluk','tepuk') NOT NULL,
    dibuat      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_reaksi_kartu (id_kartu, id_pengguna, jenis),
    FOREIGN KEY (id_kartu)    REFERENCES kartu_teman(id) ON DELETE CASCADE,
    FOREIGN KEY (id_pengguna) REFERENCES pengguna(id)    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ===========================================================
-- Materi (5 inti di-seed + materi sekolah)
-- ===========================================================
CREATE TABLE IF NOT EXISTS materi (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_sekolah          INT UNSIGNED NULL,       -- NULL = materi inti global
    judul               VARCHAR(200) NOT NULL,
    kategori            VARCHAR(60)  NOT NULL DEFAULT 'Dasar & Konsep',
    durasi_menit        SMALLINT UNSIGNED DEFAULT 5,
    ringkasan           TEXT NOT NULL,
    referensi           VARCHAR(255) DEFAULT '',
    inti                TINYINT(1) DEFAULT 0,
    konten_json         JSON NULL,
    pertanyaan_refleksi TEXT NULL,
    tab_anjuran         VARCHAR(40) DEFAULT '',
    dibuat              TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_sekolah) REFERENCES sekolah(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ===========================================================
-- Progres kegiatan & komitmen
-- ===========================================================
CREATE TABLE IF NOT EXISTS kemajuan (
    id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_pengguna  INT UNSIGNED NOT NULL,
    id_sekolah   INT UNSIGNED NULL,
    jenis        ENUM('materi','modul','asesmen','konseling') NOT NULL DEFAULT 'materi',
    id_referensi VARCHAR(40) NOT NULL,
    selesai      TINYINT(1) DEFAULT 0,
    catatan      TEXT NULL,
    dibuat       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_kemajuan (id_pengguna, jenis, id_referensi),
    FOREIGN KEY (id_pengguna) REFERENCES pengguna(id) ON DELETE CASCADE,
    FOREIGN KEY (id_sekolah)  REFERENCES sekolah(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS komitmen (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_pengguna INT UNSIGNED NOT NULL,
    id_sekolah  INT UNSIGNED NULL,
    isi         TEXT NOT NULL,
    status      ENUM('aktif','selesai') NOT NULL DEFAULT 'aktif',
    dibuat      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_pengguna) REFERENCES pengguna(id) ON DELETE CASCADE,
    FOREIGN KEY (id_sekolah)  REFERENCES sekolah(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ===========================================================
-- Notifikasi & identitas sekolah
-- ===========================================================
CREATE TABLE IF NOT EXISTS notifikasi (
    id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_sekolah   INT UNSIGNED NULL,          -- NULL = global
    judul        VARCHAR(200) NOT NULL,
    pesan        TEXT NOT NULL,
    target_peran ENUM('semua','siswa','guru','admin') NOT NULL DEFAULT 'semua',
    prioritas    ENUM('Informasi','Penting','Mendesak') NOT NULL DEFAULT 'Informasi',
    aktif        TINYINT(1) DEFAULT 1,
    dibuat_oleh  VARCHAR(120) DEFAULT '',
    dibuat       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_sekolah) REFERENCES sekolah(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS identitas_sekolah (
    id_sekolah     INT UNSIGNED PRIMARY KEY,
    nama_portal    VARCHAR(120) NOT NULL DEFAULT 'NAKAMA BRIDGE',
    subjudul       VARCHAR(200) NOT NULL DEFAULT 'Sistem Informasi Layanan Bimbingan & Konseling Sekolah',
    dinas_induk    VARCHAR(200) DEFAULT 'Dinas Pendidikan dan Kebudayaan',
    nama_institusi VARCHAR(200) DEFAULT 'Unit Pelayanan Bimbingan dan Konseling Sekolah',
    alamat         VARCHAR(255) DEFAULT '',
    telepon        VARCHAR(40)  DEFAULT '',
    email          VARCHAR(120) DEFAULT '',
    nama_kepala    VARCHAR(120) DEFAULT '',
    nip_kepala     VARCHAR(40)  DEFAULT '',
    tahun_ajaran   VARCHAR(40)  DEFAULT '',
    teks_kaki      VARCHAR(255) DEFAULT '',
    FOREIGN KEY (id_sekolah) REFERENCES sekolah(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS log_aktivitas (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_pengguna INT UNSIGNED NULL,
    id_sekolah  INT UNSIGNED NULL,
    aksi        VARCHAR(80) NOT NULL,
    detail      VARCHAR(255) DEFAULT '',
    ip          VARCHAR(45) DEFAULT '',
    dibuat      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_pengguna) REFERENCES pengguna(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;
