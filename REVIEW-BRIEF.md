# BRIEF REVIEW - NAKAMA BRIDGE

> **Untuk reviewer (Claude):** Dokumen ini adalah ringkasan teknis sebuah aplikasi web yang sudah jadi, supaya Anda dapat menilai **kualitas keseluruhan** dan khususnya mendeteksi sisa-sisa "*AI slop*" (desain/kode yang terasa hasil generator: generik, tanpa hierarki, dekoratif berlebihan, template-ish). Anda **tidak** diberi akses ke folder proyek maupun screenshot. Semua informasi yang Anda butuhkan ada di dokumen ini. Mohon baca sampai akhir sebelum menjawab.
>
> **Yang saya minta dari Anda (jawab eksplisit, bernomor):**
> 1. Apakah tampilan/desain masih terasa "AI slop"? Sebutkan bagian mana dan **kenapa** (spesifik ke pola CSS/markup yang terlihat di lampiran).
> 2. Apa yang **kurang** secara UI/UX (hierarki visual, spasi, tipografi, konsistensi, aksesibilitas).
> 3. Apa yang kurang/kurang tepat secara **kualitas kode** (arsitektur, keamanan, maintainability) - Anda boleh menilai dari potongan kode di lampiran.
> 4. Apa yang kurang secara **kelengkapan fitur** untuk konteks aplikasi (bimbingan & konseling sekolah).
> 5. Prioritas perbaikan (urut 1-10, dampak terbesar dulu).
> 6. Hal yang **sudah bagus** dan sebaiknya jangan diubah.
> Beri opini jujur, tidak perlu menyenangkan. Jika sesuatu memang generik, katakan.

---

## 1. Konteks Produk

**Nama:** Nakama Bridge - Sistem Informasi Layanan Bimbingan & Konseling (BK) Sekolah.
**Asal:** Rekonstruksi dari sebuah prototype React (Firebase + REST API) yang direplikasi ulang menjadi **PHP native + MySQL** agar bisa di-hosting murah (InfinityFree + phpMyAdmin), sesuai permintaan klien (mahasiswa). Fungsional harus mirip prototype, tapi backend dibuat "nyata" (auth, otorisasi, CRUD, sesi).
**Pengguna:** Peserta Didik (siswa), Guru BK, Admin Sekolah, Super Admin. Multi-sekolah (multi-tenant).
**Domain:** psikososial remaja - asesmen 16 butir skala Likert, 4 indikator tekanan sosial, konseling, materi edukasi, kartu dukungan sebaya. Non-diagnostik (bukan alat klinis).

**Batasan yang disengaja:** tidak memakai framework (PHP/CSS/JS vanilla), target hosting shared murah, tidak ada build step, tidak ada Node di produksi.

---

## 2. Stack & Struktur

- **Backend:** PHP 8 (native, PDO, prepared statements, `declare(strict_types=1)`).
- **DB:** MySQL/MariaDB, 15 tabel, dikelola via phpMyAdmin.
- **Frontend:** HTML5, CSS custom (satu file `style.css` ~34 KB), JavaScript vanilla (satu file `app.js` ~9 KB).
- **Font:** "Plus Jakarta Sans" via Google Fonts (benar-benar di-load).
- **Ikon:** SVG inline monokrom (stroke-based), bukan emoji.
- **PWA:** `manifest.json` + ikon SVG, meta iOS (safe-area, apple-mobile-web-app).

Struktur folder (ringkas):
```
config/database.php            # koneksi PDO (konstanta kredensial)
includes/auth.php              # sesi, otorisasi, CSRF, scoping tenant, log
includes/layout.php            # sidebar+topbar+mobile nav (fungsi layout_head/foot)
includes/assessment_data.php   # 16 butir, 4 indikator, fungsi skoring
includes/materials_data.php    # 5 materi inti (konten)
includes/panduan_modal.php     # modal "Buku Pedoman Operasional Guru BK" 5 bagian
includes/sheets_view.php       # partial ekspor CSV
includes/multiplatform_view.php# partial panduan PWA
siswa/  (9 halaman)  guru/ (8)  admin/ (8)
index.php register.php logout.php
database.sql  seed.sql
```

**Pola arsitektur:** setiap halaman = file PHP mandiri. Di atas memanggil `require_role('...')`, lalu `layout_head(...)` / `layout_foot(...)`. Tidak ada router/controller formal, tidak ada template engine, tidak ada autoloader kelas. Logika query langsung di halaman.

---

## 3. Skema Database (ringkas)

Tabel: `sekolah`, `kelas`, `pengguna` (peran ENUM siswa/guru/admin/super_admin), `indikator` (4), `butir_asesmen` (16), `asesmen`, `jawaban_asesmen`, `konseling`, `kartu_teman`, `materi` (inti flag; konten_json JSON), `kemajuan` (UNIQUE id_pengguna+jenis+id_referensi), `komitmen`, `notifikasi`, `identitas_sekolah`, `log_aktivitas`.
Semua relasi pakai FK + `ON DELETE CASCADE/SET NULL`. Multi-tenant via `id_sekolah` di mana-mana; Super Admin = lintas sekolah.

Fungsi skoring (lihat lampiran): total/16 = rata-rata; per indikator rata-rata 4 butir; level `<=2 Rendah / <=3 Sedang / >3 Tinggi`; overall "Tinggi" → status layanan "Perlu Konseling Khusus".

---

## 4. Keputusan Desain UI (yang ingin dinilai)

- Palet: hijau tua `#0F5132` / `#0B3B24`, aksen emas `#F2A93B`, latar `#F4F7F6`, teks slate.
- Layout dua kolom: sidebar tetap 256px (drawer di mobile) + area konten. Konten di-`max-width:1140px` terpusat (sengaja **bukan** full-width agar baris tidak terlalu panjang).
- Kartu: radius 16px, border 1px, shadow sangat tipis (`0 1px 2px`), padding 1.75rem.
- Tombol: radius 11px, padding 0.7/1.25rem, varian primary/ghost/gold/danger.
- Tabel: header abu kecil uppercase, border bawah tipis, zebra baris genap, hover hijau muda.
- Stat card (dashboard): angka besar + label sentence-case.
- Empty state: blok ikon + teks (bukan baris kosong).
- Radar chart: canvas, label auto-wrap 2 baris + dijepit ke dalam kanvas.
- Mobile: breakpoint 860/700/640/560/480; drawer, nav horizontal, tap target ≥40px, safe-area iOS, input 16px (cegah zoom iOS).
- Sudah diuji: semua halaman 3 role pada 390px (iPhone) → nol overflow horizontal; 768px → ok.

**Area yang saya curigai masih agak "template":** kartu shortcut berlabel "Layanan 01..04", stat cards, header tabel uppercase, dan beberapa heading inline-style yang belum memakai kelas. (Silakan nilai sendiri dari lampiran.)

---

## 5. Lampiran Kode (verbatim, dipotong untuk fokus)

> **Snapshot historis:** lampiran kode di bagian ini adalah potongan saat brief review pertama disusun. Beberapa temuan audit (termasuk Super Admin, rate-limit, logout POST, validasi asesmen, dan penyatuan skema level) telah diperbaiki setelahnya; lihat bagian 7. Untuk kondisi kode terkini, lihat `SPEC.md` dan file sumber proyek.

### 5.1 `includes/auth.php` (keamanan inti)
```php
<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

function e(?string $s): string {
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function current_user(): ?array { return $_SESSION['user'] ?? null; }

function login_session(array $u): void {
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id' => (int) $u['id'], 'kode' => $u['kode'], 'nama' => $u['nama'],
        'email' => $u['email'], 'role' => $u['role'],
        'school_id' => $u['school_id'] !== null ? (int) $u['school_id'] : null,
        'class_id'  => $u['class_id'] !== null ? (int) $u['class_id'] : null,
    ];
}

function require_login(): array {
    $u = current_user();
    if (!$u) { header('Location: ' . base_url('index.php')); exit; }
    return $u;
}

function require_role(string ...$roles): array {
    $u = require_login();
    if (!in_array($u['role'], $roles, true)) { http_response_code(403); exit('Akses ditolak.'); }
    return $u;
}

function base_url(string $path = ''): string {
    $depth = (int) ($_SESSION['_base_depth'] ?? 0);
    return str_repeat('../', $depth) . ltrim($path, '/');
}
function set_root_depth(): void { $_SESSION['_base_depth'] = 0; }
function set_subfolder_depth(): void { $_SESSION['_base_depth'] = 1; }

function school_scope(array $u, string $alias = ''): array {
    $p = $alias !== '' ? $alias . '.' : '';
    if ($u['role'] === 'super_admin') return ['1=1', []];
    return ["{$p}school_id = :scope_school", [':scope_school' => $u['school_id']]];
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string {
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}
function csrf_check(): void {
    $t = $_POST['_csrf'] ?? '';
    if (!is_string($t) || !hash_equals($_SESSION['csrf'] ?? '', $t)) {
        http_response_code(419); exit('Token keamanan kedaluwarsa. Muat ulang halaman.');
    }
}

function log_activity(string $action, string $detail = ''): void {
    $u = current_user();
    try {
        db()->prepare('INSERT INTO activity_log (user_id, school_id, action, detail, ip) VALUES (?, ?, ?, ?, ?)')
            ->execute([$u['id'] ?? null, $u['school_id'] ?? null, $action, mb_substr($detail, 0, 255), $_SERVER['REMOTE_ADDR'] ?? '']);
    } catch (Throwable $e) { /* non-fatal */ }
}

function flash(string $msg, string $type = 'ok'): void { $_SESSION['flash'] = ['msg' => $msg, 'type' => $type]; }
function take_flash(): ?array { $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f; }
function redirect(string $path): void { header('Location: ' . base_url($path)); exit; }

function next_kode(string $role): string {
    $prefixes = ['siswa' => 'S', 'guru' => 'G', 'admin' => 'A', 'super_admin' => 'SA'];
    $prefix = $prefixes[$role] ?? 'X';
    $st = db()->prepare("SELECT kode FROM users WHERE role = ? AND kode REGEXP '^[A-Z]+-[0-9]+$' ORDER BY CAST(SUBSTRING_INDEX(kode, '-', -1) AS UNSIGNED) DESC LIMIT 1");
    $st->execute([$role]);
    $last = $st->fetchColumn();
    $n = 1;
    if ($last && preg_match('/-(\d+)$/', $last, $m)) $n = (int) $m[1] + 1;
    return sprintf('%s-%03d', $prefix, $n);
}
```

### 5.2 `config/database.php`
```php
<?php
declare(strict_types=1);
const DB_HOST = 'localhost';
const DB_NAME = 'nakama_bridge';
const DB_USER = 'root';
const DB_PASS = '';
const DB_PORT = '3306';

function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        exit('Koneksi database gagal. Periksa config/database.php.');
    }
    return $pdo;
}
```

### 5.3 `includes/layout.php` (potongan pembuka; render sidebar+topbar)
```php
function nav_items(string $role): array {
    $siswa = [
        ['beranda','Beranda Portal','siswa/dashboard.php'],
        ['materi','Ruang Materi','siswa/materi.php'],
        ['asesmen','Asesmen 16 Butir','siswa/asesmen.php'],
        ['hasil','Hasil Asesmen','siswa/hasil.php'],
        ['modul','Modul Pertemanan','siswa/modul.php'],
        ['kartu','Kartu Dukungan','siswa/kartu.php'],
        ['konseling','Konseling Privat','siswa/konseling.php'],
        ['siswa-multiplatform','Panduan Perangkat','siswa/multiplatform.php'],
        ['profil','Profil Akun','siswa/profil.php'],
    ];
    // guru: dashboard, asesmen, konseling, materi, laporan, sheets, multiplatform
    // admin: dashboard, classes, notifikasi, data, branding, sheets, agregat, materi, multiplatform
    // super_admin: admin + schools
    if ($role === 'siswa') return $siswa;
    if ($role === 'guru') return $guru;
    if ($role === 'super_admin') return array_merge($admin, $super);
    return $admin;
}

function empty_row(int $colspan, string $msg): string {
    return '<tr><td colspan="' . $colspan . '" class="empty-cell">' . e($msg) . '</td></tr>';
}

function layout_head(string $active, array $user, string $title): void {
    $items = nav_items($user['role']);
    $flash = take_flash();
    $roleLabel = role_label($user['role']);
    $kelas = user_kelas_label($user);
    $initials = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', 'NAKAMA BRIDGE'), 0, 2) ?: 'NB');
    ?>
<!DOCTYPE html><html lang="id"><head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#0B3B24">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <title><?= e($title) ?> - Nakama Bridge</title>
    <link rel="manifest" href="<?= e(base_url('manifest.json')) ?>">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>">
</head><body>
<div class="layout">
  <aside class="sidebar" id="sidebar"><div class="sidebar-inner">
    <div class="sidebar-top">
      <a href="..." class="brand-row"><span class="brand-logo"><?= e($initials) ?></span><span class="brand-name">NAKAMA BRIDGE</span></a>
      <div class="user-card">
        <div class="user-role"><?= e($roleLabel) ?></div>
        <div class="user-name"><?= e($user['nama']) ?></div>
        <div class="user-id"><?= e($user['kode']) ?><?= $kelas ? ' · ' . e($kelas) : '' ?></div>
      </div>
      <nav class="nav">
        <?php foreach ($items as [$id,$label,$href]): ?>
          <a href="..." class="nav-link<?= $id === $active ? ' active' : '' ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
      </nav>
    </div>
    <div class="sidebar-foot">
      <button class="sidebar-help" onclick="openPanduan()">… Panduan Layanan BK</button>
      <div class="sync-note">Sinkronisasi Aktif · <?= e(date('H:i')) ?></div>
    </div>
  </div></aside>
  <div class="main">
    <header class="topbar">
      <div class="crumb">
        <button class="menu-toggle" onclick="…toggle sidebar">☰</button>
        <span class="crumb-role"><?= e($roleLabel) ?></span><span class="crumb-sep">/</span>
        <span class="crumb-page"><?= e($title) ?></span>
      </div>
      <div class="topbar-actions"><a class="btn-logout" href="logout.php">… Keluar</a></div>
    </header>
    <nav class="mobile-nav">…</nav>
    <main class="content">
      <?php if ($flash): ?><div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div><?php endif; ?>
    <?php
}
function layout_foot(): void { ?>
    </main></div></div>
    <?php require __DIR__ . '/panduan_modal.php'; ?>
    <script src="<?= e(base_url('assets/js/app.js')) ?>"></script>
</body></html><?php }
```

### 5.4 `index.php` (login; validasi role di server + tab)
```php
$role = $_POST['role'] ?? $_GET['role'] ?? 'siswa';
if (current_user()) redirect(dashboard_for(current_user()['role']));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $ident = trim($_POST['ident'] ?? ''); $pass = $_POST['password'] ?? '';
    $st = db()->prepare("SELECT * FROM users WHERE (email = ? OR kode = ?) AND status = 'Aktif' LIMIT 1");
    $st->execute([$ident, strtoupper($ident)]);
    $u = $st->fetch();
    if ($u && password_verify($pass, $u['password'])) {
        $realRole = $u['role'] === 'super_admin' ? 'admin' : $u['role'];
        if ($realRole !== $role) {
            $error = 'Akun ini terdaftar sebagai ' . e($roles[$realRole] ?? $realRole) . ', bukan ' . e($roles[$role] ?? $role) . '. Pilih tab yang sesuai.';
        } else {
            $u['role'] = $realRole; login_session($u);
            db()->prepare('UPDATE users SET last_login = NOW() WHERE id = ?')->execute([$u['id']]);
            log_activity('login', 'role=' . $u['role']);
            redirect(dashboard_for($u['role']));
        }
    } else {
        $error = 'Identitas atau kata sandi salah, atau akun nonaktif.';
    }
}
```
Tab role adalah link `index.php?role=guru` (bukan JS state), agar pilihan peran persisten di server.

### 5.5 `siswa/asesmen.php` (alur submit: transaksi + scoring)
```php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $answers = [];
    foreach ($_POST['q'] ?? [] as $id => $val) $answers[(int)$id] = max(1, min(4, (int)$val));
    if (count($answers) < 16) { flash('Semua 16 butir wajib dijawab.', 'error'); redirect('siswa/asesmen.php'); }
    $res = compute_assessment($answers);
    $pdo = db(); $pdo->beginTransaction();
    try {
        $ins = $pdo->prepare('INSERT INTO assessments (user_id, school_id, total_score, average_score, overall_level, status_layanan) VALUES (?, ?, ?, ?, ?, ?)');
        $ins->execute([$user['id'], $user['school_id'], $res['total'], $res['average'], $res['overall_level'], $res['status_layanan']]);
        $aid = (int) $pdo->lastInsertId();
        $insA = $pdo->prepare('INSERT INTO assessment_answers (assessment_id, item_id, skor) VALUES (?, ?, ?)');
        foreach ($answers as $iid => $skor) $insA->execute([$aid, $iid, $skor]);
        $pdo->prepare("INSERT INTO progress (user_id, school_id, jenis, ref_id, selesai) VALUES (?, ?, 'asesmen', ?, 1) ON DUPLICATE KEY UPDATE selesai = 1, dibuat = NOW()")->execute([$user['id'], $user['school_id'], (string)$aid]);
        $pdo->commit();
    } catch (Throwable $e) { $pdo->rollBack(); flash('Gagal menyimpan asesmen.', 'error'); redirect('siswa/asesmen.php'); }
    log_activity('assessment_submit', 'id=' . $aid);
    redirect('siswa/hasil.php?id=' . $aid);
}
```
Markup: kartu petunjuk, lalu kartu berisi bar progres (`#asesmenCount`, `#asesmenBar`) + 16 blok `.item-q` dengan 4 radio `.likert`.

### 5.6 `includes/assessment_data.php` (skoring)
```php
function level_from_avg(float $avg): string {
    if ($avg <= 2.0) return 'Rendah';
    if ($avg <= 3.0) return 'Sedang';
    return 'Tinggi';
}
function descriptive_band(float $avg): string {
    if ($avg <= 1.75) return 'Sangat Rendah';
    if ($avg <= 2.50) return 'Rendah';
    if ($avg <= 3.25) return 'Tinggi';
    return 'Sangat Tinggi';
}
function compute_assessment(array $answers): array {
    $items = load_items(); $indicators = load_indicators();
    $total = 0; foreach ($answers as $v) $total += (int)$v;
    $average = round($total / 16, 2);
    $grouped = [];
    foreach ($items as $it) $grouped[$it['indicator_id']][] = (int)($answers[$it['id']] ?? 2);
    $indicatorScores = [];
    foreach ($indicators as $ind) {
        $vals = $grouped[$ind['id']] ?? [2]; $sum = array_sum($vals);
        $avg = round($sum / count($vals), 2);
        $indicatorScores[] = ['indicator_id'=>(int)$ind['id'],'indicator_name'=>$ind['nama'],'short_name'=>$ind['short_name'],'total'=>$sum,'average'=>$avg,'level'=>level_from_avg($avg)];
    }
    $overall = level_from_avg($average);
    return ['total'=>$total,'average'=>$average,'band'=>descriptive_band($average),'overall_level'=>$overall,'status_layanan'=>$overall==='Tinggi'?'Perlu Konseling Khusus':'Belum Diperiksa','indicator_scores'=>$indicatorScores];
}
```

### 5.7 `siswa/dashboard.php` (beranda; potongan markup inti)
```php
<?php if ($notifs): ?>
<div class="card" style="border-color:#6ee7b7">
  <div class="section-eyebrow">Pemberitahuan Resmi Sekolah (<?= count($notifs) ?>)</div>
  <?php foreach ($notifs as $n): ?>
    <div style="padding:.7rem 0;border-bottom:1px solid #f1f5f1">
      <span class="badge badge-…"><?= e($n['priority']) ?></span>
      <strong><?= e($n['title']) ?></strong>
      <p><?= e($n['message']) ?></p>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="card">
  <div class="section-eyebrow">Portal Peserta Didik · Bimbingan dan Konseling</div>
  <h2 class="page-title">Layanan Pemetaan Tekanan Sosial dan Pendampingan Konseling</h2>
  <p>Gunakan menu di samping atau pintasan di bawah …</p>
  <div style="display:flex;flex-wrap:wrap;gap:.7rem;margin-top:1.3rem">
    <a class="btn" href="asesmen.php">Isi Asesmen 16 Butir →</a>
    <a class="btn btn-ghost" href="materi.php">Ruang Materi</a>
  </div>
</div>

<?php if ($last): ?>
<div class="card" style="border-color:#6ee7b7;display:flex;justify-content:space-between;gap:1rem">
  <div><div class="section-eyebrow">Ringkasan Hasil Terakhir</div>
    <div style="font-weight:700">Skor Rata-Rata: <?= number_format((float)$last['average_score'],2) ?> / 4.00 (Tingkat <?= e($last['overall_level']) ?>)</div></div>
  <a class="btn" href="hasil.php">Lihat Profil Hasil →</a>
</div>
<?php endif; ?>

<div class="grid grid-4">
  <?php foreach ([['01','Asesmen 16 Butir','…','asesmen.php'],['02','Hasil Asesmen','…','hasil.php'],['03','Modul Pertemanan','…','modul.php'],['04','Konseling Privat','…','konseling.php']] as [$c,$t,$d,$h]): ?>
    <a class="card shortcut" href="<?= e($h) ?>" style="margin:0;text-decoration:none;box-shadow:none">
      <div style="font-size:11px;font-weight:700;color:var(--hijau-700);letter-spacing:.4px;text-transform:uppercase">Layanan <?= e($c) ?></div>
      <strong style="display:block;color:var(--teks);margin-top:.35rem;font-size:1rem"><?= e($t) ?></strong>
      <p style="font-size:.83rem;color:var(--teks-soft);margin-top:.3rem"><?= e($d) ?></p>
    </a>
  <?php endforeach; ?>
</div>

<div style="background:#fbfdfb;border:1px solid var(--garis);border-radius:12px;padding:.85rem 1.1rem;margin-top:1.4rem">
  <p style="font-size:.8rem;color:var(--teks-soft);margin:0"><strong>Ketentuan Layanan (S-001):</strong> Data bersifat rahasia dan non-diagnostik; …</p>
</div>
```

### 5.8 `assets/css/style.css` (potongan token + komponen inti)
```css
:root {
  --hijau-900:#0b3b24; --hijau-800:#0f3d2e; --hijau-700:#0f5132; --hijau-600:#185742;
  --hijau-500:#1e6b52; --hijau-400:#22c55e; --hijau-100:#d1fae5; --hijau-50:#ecfdf5;
  --emas:#f2a93b; --emas-soft:#f5b759; --teks:#0f2417; --teks-soft:#475569;
  --garis:#e2e8e2; --merah:#b91c1c; --merah-bg:#fee2e2; --kuning:#92400e; --kuning-bg:#fef3c7;
  --radius:16px; --shadow:0 1px 2px rgba(15,61,46,.06), 0 1px 3px rgba(15,61,46,.04);
}
* { box-sizing:border-box; margin:0; padding:0; }
body { font-family:"Plus Jakarta Sans","Segoe UI",system-ui,sans-serif; background:#F4F7F6; color:var(--teks); line-height:1.6; font-size:15px; }

.layout { display:flex; min-height:100vh; }
.sidebar { width:256px; background:#0B3B24; color:#d1fae5; flex-shrink:0; border-right:1px solid #082c1b; }
.brand-logo { display:grid; place-items:center; width:32px; height:32px; border-radius:8px; background:var(--emas); color:#0B3B24; font-weight:800; font-size:.72rem; }
.user-card { margin:16px 12px 0; padding:12px; border-radius:12px; background:rgba(255,255,255,.1); border:1px solid rgba(255,255,255,.1); }
.nav-link { display:block; padding:8px 12px; border-radius:12px; font-size:12px; font-weight:600; color:rgba(209,250,229,.9); }
.nav-link.active { background:var(--emas); color:#0B3B24; font-weight:700; }

.topbar { display:flex; justify-content:space-between; gap:8px; flex-wrap:wrap; background:#fff; border-bottom:1px solid var(--garis); padding:8px 24px; min-height:56px; position:sticky; top:0; z-index:20; }
.btn-logout { display:inline-flex; align-items:center; gap:6px; padding:8px 14px; border-radius:10px; background:var(--hijau-700); color:#fff; font-size:12px; font-weight:700; }

.content { padding:24px; max-width:1140px; margin:0 auto; width:100%; }
.card { background:#fff; border-radius:var(--radius); border:1px solid var(--garis); box-shadow:var(--shadow); padding:1.75rem; margin-bottom:1.4rem; }
.card h2 { font-size:1.15rem; margin-bottom:.9rem; letter-spacing:-.01em; }
.grid { display:grid; gap:1.4rem; } .grid > * { min-width:0; }
.grid-4 { grid-template-columns:repeat(4,1fr); }
.stat .num { font-size:1.9rem; font-weight:800; color:var(--hijau-700); letter-spacing:-.02em; }
.stat .lbl { font-size:.8rem; color:var(--teks-soft); font-weight:600; margin-top:.15rem; }

.btn { display:inline-flex; align-items:center; gap:.45rem; background:var(--hijau-700); color:#fff; border:none; border-radius:11px; padding:.7rem 1.25rem; font-weight:700; font-size:.875rem; }
.btn-ghost { background:transparent; color:var(--hijau-700); border:1px solid var(--garis); }
.btn-gold { background:var(--emas); color:var(--hijau-900); }
.btn-danger { background:var(--merah); }

table { width:100%; border-collapse:collapse; font-size:.86rem; }
th { text-align:left; padding:.7rem .6rem; border-bottom:1px solid var(--garis); color:#64748b; font-size:.74rem; font-weight:700; text-transform:uppercase; letter-spacing:.5px; }
td { padding:.7rem .6rem; border-bottom:1px solid #f1f5f1; }
tbody tr:nth-child(even) td { background:#fafcfa; }

.badge { display:inline-block; padding:.18rem .6rem; border-radius:999px; font-size:.72rem; font-weight:700; border:1px solid transparent; }
.badge-low { background:var(--hijau-100); color:#065f46; } .badge-mid { background:var(--kuning-bg); color:var(--kuning); } .badge-high { background:var(--merah-bg); color:var(--merah); }

.page-title { font-size:1.5rem; font-weight:800; letter-spacing:-.02em; color:var(--hijau-800); line-height:1.2; margin:.3rem 0 0; }
.section-eyebrow { font-size:11px; font-weight:700; color:var(--hijau-700); text-transform:uppercase; letter-spacing:.5px; }

@media (max-width:1024px){ .grid-4{grid-template-columns:repeat(2,1fr);} }
@media (max-width:860px){ .sidebar{position:fixed;left:0;top:0;z-index:60;transform:translateX(-100%);transition:transform .2s;} .sidebar.open{transform:translateX(0);} .content{padding:16px;} .grid-2,.grid-3,.grid-4{grid-template-columns:1fr;} input,select,textarea{font-size:16px;} }
@media (max-width:560px){ .grid-4,.grid-3,.grid-2{grid-template-columns:1fr;} .content{padding:12px;} .card{padding:1rem;border-radius:12px;} .page-title{font-size:1.25rem;} }
```

### 5.9 `assets/js/app.js` (potongan inti)
```js
(function () {
  "use strict";
  // toggle sandi
  document.querySelectorAll(".pass-toggle").forEach(function (btn) {
    btn.addEventListener("click", function () {
      var input = btn.parentElement.querySelector("input");
      var show = input.type === "password";
      input.type = show ? "text" : "password";
      btn.textContent = show ? "Sembunyi" : "Lihat";
    });
  });

  // timer napas 4-7-8 (fase 4/7/8 detik, ring scale)
  // radar chart canvas: gambar grid 4 ring, garis sumbu, poligon nilai,
  //   label auto-wrap 2 baris + dijepit ke dalam lebar kanvas
  // modal panduan (openPanduan/closePanduan/showPanduan)
  // simulasi studi kasus: parse data-kasus JSON, render opsi, klik → correct/wrong + feedback, prev/next
  // progres asesmen: hitung radio q[1..16] terpilih, update #asesmenCount + lebar #asesmenBar
})();
```
(Untuk reviewer: `app.js` ~9 KB, tanpa dependensi, semua IIFE, `"use strict"`.)

### 5.10 Cuplikan CSS pola responsif yang dipakai
```css
/* Safe area iOS */
@supports (padding: max(0px)) {
  .topbar { padding-left: max(16px, env(safe-area-inset-left)); padding-right: max(16px, env(safe-area-inset-right)); }
  .content { padding-bottom: max(20px, env(safe-area-inset-bottom)); }
}
/* Tap target sentuh */
@media (hover: none) { .btn, .nav-link, .mobile-link, .chip { min-height:40px; } }
/* Tabel: scroll horizontal hanya di dalam .table-wrap, tabel di kartu tetap wrap */
@media (max-width:860px){
  .table-wrap{overflow-x:auto;-webkit-overflow-scrolling:touch;}
  .table-wrap table{min-width:560px;} .table-wrap th,.table-wrap td{white-space:nowrap;}
  .card > table{min-width:0;} .card > table th,.card > table td{white-space:normal;}
}
/* Anti-overflow grid */
@media (max-width:860px){
  .content > .grid[style*="grid-template-columns"]{grid-template-columns:1fr !important;}
  .card .grid[style*="grid-template-columns"]{grid-template-columns:1fr !important;}
}
```

---

## 6. Fakta Pengujian (yang sudah dijalankan)

- `php -l` seluruh 36 file PHP: **0 error**.
- Login 3 peran + validasi tab/role: berfungsi.
- Asesmen end-to-end di MySQL (import `database.sql` + `seed.sql`): render 16 butir → submit → skor tersimpan (total 48, rata 3.00, level Sedang) → tampil di hasil. 16 jawaban tersimpan. `log_aktivitas` mencatat login & submit.
- Multi-tenant: guru sekolah A **tidak** melihat data siswa sekolah B (diuji dengan 2 sekolah).
- Responsif: 24 halaman (siswa 9, guru 8, admin 7) di 390px iPhone → **nol horizontal overflow**; 768px → ok.
- Ekspor CSV: terverifikasi bersih (BOM UTF-8, pemisah `;` + baris `sep=;` agar rapi di Excel regional Indonesia).

---

## 7. Kelemahan yang SAYA SENDIRI sudah tahu (mohon nilai apakah ini masalah besar & bagaimana memperbaikinya)

1. **Tanpa router/controller** - tiap halaman PHP mandiri, query inline. Tidak ada lapisan service/repository. Untuk skala ini mungkin cukup, tapi sulit di-test unit.
2. **Kredensial DB sebagai konstanta** di `config/database.php` (bukan env/vault). Dipilih karena shared hosting sederhana.
3. **Beberapa style inline** masih tersisa di markup (mis. `style="font-size:..."`, gap) alih-alih kelas - konsistensi belum 100%.
4. **`next_kode()`** memakai `REGEXP` + `CAST` dan bergantung pada pola kode; rawan race condition bila dua pendaftaran serentak (belum ada transaksi/unique retry).
5. **Belum ada rate-limit login**, belum ada "remember me", belum ada reset sandi via email.
6. **Aksesibilitas:** kontras warna, `aria-label` belum menyeluruh; modal belum trap fokus penuh.
7. **`declare(strict_types=1)`** dipakai, tapi tipe parameter/return di banyak fungsi belum lengkap.
8. **Aset frontend tanpa cache-busting/versioning** (`style.css?v=`).
9. Belum ada **test otomatis** (hanya pengujian manual + lint).
10. Sidebar "Sinkronisasi Aktif · jam" bersifat kosmetik (tidak ada sinkronisasi nyata), bisa terasa dekoratif.

### Status setelah review (diperbarui)

Setelah brief ini direview, sebagian poin di atas dan temuan reviewer sudah dieksekusi:
- ✅ **Bug sesi Super Admin** diperbaiki (role asli tak lagi ditimpa `admin`).
- ✅ `.htaccess` root + `config/` + `includes/` (blokir file sensitif, -Indexes, header keamanan).
- ✅ Otorisasi `?id=` diaudit (kepemilikan & scope sekolah).
- ✅ Validasi asesmen: himpunan ID cocok persis; jawaban dirender ulang saat kurang.
- ✅ Skema level diseragamkan: satu fungsi 3-level dipakai pada indikator, keseluruhan, hasil, dan materi; label band 4-level yang bertentangan dihapus.
- ✅ `base_url()` tanpa sesi (dihitung dari path skrip).
- ✅ Rate-limit login, cookie `secure`+`use_strict_mode`, logout via POST+CSRF.
- ✅ Beranda siswa berbasis status; pintasan duplikat & "Sinkronisasi Aktif" dihapus.
- ✅ Token tipografi/radius/spasi; aksesibilitas (`:focus-visible`, `aria-*`, `role="progressbar"`, focus-trap modal, `prefers-reduced-motion`).
- ✅ **Bug SQL multi-tenant & alias JOIN diperbaiki:** `admin/data.php` (`WHERE a.1=1` untuk Super Admin → memakai `school_scope()`), serta kolom `school_id` ambigu pada `guru/asesmen.php` & `guru/konseling.php`.
- ✅ **Konteks peran Dasbor Agregat & Google Sheets dirapikan:** peringatan *"Identitas Guru BK Belum Diatur"* & tombol profil BK hanya tampil untuk peran `guru`; halaman Google Sheets memprioritaskan ekspor CSV tanpa tombol placeholder `alert()` saat OAuth belum aktif.
- ✅ **Registrasi siswa diperjelas (`register.php`):** normalisasi kode sekolah/kelas (`strtoupper`) dengan pesan galat terpisah antara kode sekolah dan kode kelas.
- ✅ **UX Form & Aksesibilitas lanjutan:** seluruh toggle sandi memakai ikon mata SVG dengan `tabindex="-1"` (urutan `Tab` keyboard lancar), validasi form inline berbahasa Indonesia bergaya Google Forms, dan pesan error autentikasi tampil rapi di bawah kolom input dengan border merah.
- ✅ **Pembersihan UI anti-*AI slop* lanjutan:** blok pastel "lampu lalu lintas" (distribusi kebutuhan siswa & modal panduan) diubah menjadi kartu bersih beraksen garis kiri 3px, badge pill pastel diganti teks warna semantik polos tanpa kotak/titik/pill, header tabel Sentence Case + format tanggal Indonesia ringkas, kode user sidebar memakai Plus Jakarta Sans (`tabular-nums`), placeholder dropdown & em-dash panjang dibersihkan, serta Dinding Dukungan diperbarui dengan ikon reaksi SVG (`Suka`, `Peluk`, `Apresiasi`).
- ✅ **Integrasi Google Sheets OAuth 2.0 nyata (PHP native + `cURL`, tanpa Composer):** mode jendela popup terpusat dengan fallback tab penuh, scope aman `drive.file`, validasi `state` anti-CSRF, ekspor langsung ke Google Sheets API v4 + tautan buka spreadsheet, serta fallback ekspor CSV.
- ✅ **Pemeriksaan 16 butir, auto-status, modal tanpa reload & pagination:** `guru/asesmen.php` & `guru/konseling.php` menggunakan pagination server-side 10 data/halaman (`render_pager()`), modal form editorial dibuka via `fetch()` (`?partial=modal`) tanpa reload halaman, pemeriksaan Ringkasan 4 Indikator & Rincian Jawaban 16 Butir Siswa, serta perubahan otomatis `Belum Diperiksa` → `Sudah Diperiksa` saat catatan disimpan.
- ✅ **Floating Toast, stabilitas layout & konsistensi akhir:** notifikasi flash diubah menjadi floating toast pojok kanan bawah (`z-index: 120`, tombol `×`, auto-dismiss 4,5 detik dengan jeda hover), `scrollbar-gutter: stable`, drawer mobile dengan tombol morphing `☰` ↔ `×` + backdrop + animasi tutup halus saat pindah menu (menghapus `.mobile-nav` duplikat), menu `Profil Guru BK` ditambahkan ke sidebar Guru BK, tinggi modal Buku Pedoman diseragamkan antar-tab, format tanggal Indonesia diterapkan konsisten di seluruh tabel, serta penyempurnaan layar mobile (`100dvh`, safe-area iOS pada modal & toast, tap target sentuh ≥ 40px, dan pratinjau catatan ellipsis).
- ✅ **Ruang Materi tanpa reload & audit tipografi menyeluruh:** perpindahan modul, filter kategori, dan pencarian di `siswa/materi.php` & `guru/materi.php` berjalan tanpa reload via `fetch()` (daftar modul kiri sticky di desktop, panel baca kanan tetap utuh saat berpindah kategori/cari, serta tidak melompat ke hero saat ganti modul), perbaikan hierarki heading mobile (menghapus override `h2 !important`), styling seragam tag `<code>`, penyesuaian ukuran label minimal 11px & kontras teks sekunder WCAG AA, `text-align: left` pada paragraf Buku Pedoman, serta `tabular-nums` pada seluruh metrik angka dan timer napas.
- ✅ **Cache-busting aset otomatis (`asset_url()`):** pemanggilan `assets/css/style.css` dan `assets/js/app.js` pada `includes/layout.php`, `index.php`, dan `register.php` otomatis menyertakan `?v=filemtime(...)` agar pembaruan UI/JS langsung termuat di browser mobile meskipun `.htaccess` menetapkan cache 7 hari.
- ✅ **Kartu Dukungan Teman (reaksi 1x/akun & hapus milik sendiri):** penambahan tabel `reaksi_kartu` (`UNIQUE (id_kartu, id_pengguna, jenis)`, auto-create aman di `siswa/kartu.php`) agar setiap akun maksimal 1x per jenis reaksi (*Suka*, *Peluk*, *Apresiasi*), dapat mengaktifkan ketiganya bersamaan maupun membatalkan reaksi tanpa reload (`fetch`), baris reaksi 3 kolom sejajar, serta aksi `Hapus` polos di header khusus pembuat kartu dengan verifikasi kepemilikan server-side.
- ⏳ **Ditunda (sengaja):** reset sandi, impor CSV, `next_kode` retry, test otomatis.

*Catatan: brief ini adalah snapshot saat pengajuan review; kondisi kode terkini mengacu pada `SPEC.md`.*

---

## 8. Silakan jawab (format bebas, tapi harus mencakup poin 1-6 di bagian atas)

Terima kasih. Jika perlu asumsi karena potongan kode dipotong, sebutkan asumsinya.
