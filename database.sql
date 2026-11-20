-- Nakama Bridge - skema & data awal (phpMyAdmin / MySQL / MariaDB)
-- Import ke database baru di InfinityFree lalu sesuaikan config/database.php.
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ===========================================================
-- Sekolah & kelas
-- ===========================================================
CREATE TABLE IF NOT EXISTS schools (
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

CREATE TABLE IF NOT EXISTS classes (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id    INT UNSIGNED NOT NULL,
    kode         VARCHAR(24)  NOT NULL,
    nama         VARCHAR(60)  NOT NULL,
    tingkat      VARCHAR(30)  DEFAULT '',
    wali_kelas   VARCHAR(120) DEFAULT '',
    guru_id      INT UNSIGNED NULL,
    kapasitas    SMALLINT UNSIGNED DEFAULT 36,
    dibuat       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_class_code (school_id, kode),
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ===========================================================
-- Akun / pengguna
-- ===========================================================
CREATE TABLE IF NOT EXISTS users (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode         VARCHAR(24)  NOT NULL UNIQUE,
    nama         VARCHAR(120) NOT NULL,
    email        VARCHAR(150) NOT NULL UNIQUE,
    password     VARCHAR(255) NOT NULL,
    role         ENUM('siswa','guru','admin','super_admin') NOT NULL DEFAULT 'siswa',
    school_id    INT UNSIGNED NULL,
    class_id     INT UNSIGNED NULL,
    nip          VARCHAR(40)  DEFAULT '',
    unit         VARCHAR(120) DEFAULT '',
    status       ENUM('Aktif','Nonaktif') NOT NULL DEFAULT 'Aktif',
    last_login   DATETIME NULL,
    dibuat       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_email (email),
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE SET NULL,
    FOREIGN KEY (class_id)  REFERENCES classes(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ===========================================================
-- Butir instrumen asesmen (16) + indikator (4)
-- ===========================================================
CREATE TABLE IF NOT EXISTS indicators (
    id           TINYINT UNSIGNED PRIMARY KEY,
    nama         VARCHAR(120) NOT NULL,
    short_name   VARCHAR(60)  NOT NULL,
    deskripsi    VARCHAR(255) DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS assessment_items (
    id           TINYINT UNSIGNED PRIMARY KEY,
    indicator_id TINYINT UNSIGNED NOT NULL,
    statement    TEXT NOT NULL,
    category_desc VARCHAR(160) DEFAULT '',
    FOREIGN KEY (indicator_id) REFERENCES indicators(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ===========================================================
-- Hasil asesmen
-- ===========================================================
CREATE TABLE IF NOT EXISTS assessments (
    id             BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id        INT UNSIGNED NOT NULL,
    school_id      INT UNSIGNED NULL,
    total_score    SMALLINT UNSIGNED NOT NULL,
    average_score  DECIMAL(4,2) NOT NULL,
    overall_level  VARCHAR(16) NOT NULL,
    status_layanan VARCHAR(40) NOT NULL DEFAULT 'Belum Diperiksa',
    catatan_guru   TEXT NULL,
    tindak_lanjut  TEXT NULL,
    dibuat         TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS assessment_answers (
    assessment_id BIGINT UNSIGNED NOT NULL,
    item_id       TINYINT UNSIGNED NOT NULL,
    skor          TINYINT UNSIGNED NOT NULL,
    PRIMARY KEY (assessment_id, item_id),
    FOREIGN KEY (assessment_id) REFERENCES assessments(id) ON DELETE CASCADE,
    FOREIGN KEY (item_id) REFERENCES assessment_items(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ===========================================================
-- Konseling privat
-- ===========================================================
CREATE TABLE IF NOT EXISTS counseling (
    id             BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id        INT UNSIGNED NOT NULL,
    school_id      INT UNSIGNED NULL,
    topik          VARCHAR(80)  NOT NULL,
    urgensi        VARCHAR(60)  NOT NULL,
    tempat         VARCHAR(80)  NOT NULL,
    waktu_diminati VARCHAR(80)  DEFAULT '',
    catatan        TEXT NULL,
    status         ENUM('Menunggu Verifikasi','Disetujui & Terjadwal','Sedang Berlangsung','Selesai','Ditolak') NOT NULL DEFAULT 'Menunggu Verifikasi',
    jadwal_tanggal DATE NULL,
    jadwal_jam     VARCHAR(40) DEFAULT '',
    catatan_konselor TEXT NULL,
    dibuat         TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ===========================================================
-- Kartu dukungan teman
-- ===========================================================
CREATE TABLE IF NOT EXISTS peer_cards (
    id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id      INT UNSIGNED NULL,
    school_id    INT UNSIGNED NULL,
    sender_name  VARCHAR(120) NOT NULL,
    target_name  VARCHAR(120) NOT NULL,
    message      TEXT NOT NULL,
    category     VARCHAR(40)  NOT NULL DEFAULT 'Semangat',
    color_theme  VARCHAR(20)  NOT NULL DEFAULT 'sage',
    likes_count  INT UNSIGNED DEFAULT 0,
    hugs_count   INT UNSIGNED DEFAULT 0,
    claps_count  INT UNSIGNED DEFAULT 0,
    dibuat       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ===========================================================
-- Materi (5 inti di-seed + materi sekolah)
-- ===========================================================
CREATE TABLE IF NOT EXISTS materials (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id    INT UNSIGNED NULL,       -- NULL = materi inti global
    title        VARCHAR(200) NOT NULL,
    category     VARCHAR(60)  NOT NULL DEFAULT 'Dasar & Konsep',
    duration_min SMALLINT UNSIGNED DEFAULT 5,
    summary      TEXT NOT NULL,
    reference    VARCHAR(255) DEFAULT '',
    is_core      TINYINT(1) DEFAULT 0,
    sections_json JSON NULL,
    reflection_prompt TEXT NULL,
    suggested_tab VARCHAR(40) DEFAULT '',
    dibuat       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ===========================================================
-- Progres kegiatan & komitmen
-- ===========================================================
CREATE TABLE IF NOT EXISTS progress (
    id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id      INT UNSIGNED NOT NULL,
    school_id    INT UNSIGNED NULL,
    jenis        ENUM('materi','modul','asesmen','konseling') NOT NULL DEFAULT 'materi',
    ref_id       VARCHAR(40) NOT NULL,
    selesai      TINYINT(1) DEFAULT 0,
    catatan      TEXT NULL,
    dibuat       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_progress (user_id, jenis, ref_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS commitments (
    id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id      INT UNSIGNED NOT NULL,
    school_id    INT UNSIGNED NULL,
    isi          TEXT NOT NULL,
    status       ENUM('aktif','selesai') NOT NULL DEFAULT 'aktif',
    dibuat       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ===========================================================
-- Notifikasi & branding
-- ===========================================================
CREATE TABLE IF NOT EXISTS notifications (
    id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    school_id    INT UNSIGNED NULL,          -- NULL = global
    title        VARCHAR(200) NOT NULL,
    message      TEXT NOT NULL,
    target_role  ENUM('semua','siswa','guru','admin') NOT NULL DEFAULT 'semua',
    priority     ENUM('Informasi','Penting','Mendesak') NOT NULL DEFAULT 'Informasi',
    active       TINYINT(1) DEFAULT 1,
    created_by   VARCHAR(120) DEFAULT '',
    dibuat       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS branding (
    school_id    INT UNSIGNED PRIMARY KEY,
    portal_name  VARCHAR(120) NOT NULL DEFAULT 'NAKAMA BRIDGE',
    subtitle     VARCHAR(200) NOT NULL DEFAULT 'Sistem Informasi Layanan Bimbingan & Konseling Sekolah',
    header_dept  VARCHAR(200) DEFAULT 'Dinas Pendidikan dan Kebudayaan',
    institution_name VARCHAR(200) DEFAULT 'Unit Pelayanan Bimbingan dan Konseling Sekolah',
    address      VARCHAR(255) DEFAULT '',
    phone        VARCHAR(40)  DEFAULT '',
    email        VARCHAR(120) DEFAULT '',
    principal_name VARCHAR(120) DEFAULT '',
    principal_nip  VARCHAR(40) DEFAULT '',
    academic_year  VARCHAR(40) DEFAULT '',
    footer_text    VARCHAR(255) DEFAULT '',
    FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS activity_log (
    id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id      INT UNSIGNED NULL,
    school_id    INT UNSIGNED NULL,
    action       VARCHAR(80) NOT NULL,
    detail       VARCHAR(255) DEFAULT '',
    ip           VARCHAR(45) DEFAULT '',
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;
