<?php
// Partial: Google Sheets & Ekspor CSV. Butuh $user, $rows, $navId, $googleReady (bool), $sheetsPath (string).
declare(strict_types=1);

if (isset($_GET['csv'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="rekap-asesmen-' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    // Excel regional Indonesia memakai pemisah titik koma. Baris "sep=;" memberi tahu Excel pembatas kolom.
    fwrite($out, "sep=;\r\n");
    $sep = ';';
    fputcsv($out, ['ID', 'Nama', 'Kelas', 'Skor Total', 'Rata-rata', 'Level', 'Status Layanan', 'Tanggal'], $sep, '"', '');
    foreach ($rows as $r) {
        fputcsv($out, [$r['kode'], $r['nama'], $r['kelas'] ?? '-', $r['skor_total'] ?? $r['total_score'], $r['skor_rata'] ?? $r['average_score'], $r['level_keseluruhan'] ?? $r['overall_level'], $r['status_layanan'], $r['dibuat']], $sep, '"', '');
    }
    fclose($out);
    log_activity('export_csv');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $googleReady) {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'google_connect') {
        $isPopup = ($_POST['popup'] ?? '') === '1';
        header('Location: ' . google_sheets_auth_url($sheetsPath, $isPopup));
        exit;
    }

    if ($action === 'google_disconnect') {
        google_sheets_disconnect();
        log_activity('google_oauth_disconnect');
        flash('Koneksi akun Google diputuskan.');
        redirect($sheetsPath);
    }

    if ($action === 'google_export') {
        $tok = google_sheets_token();
        if (!$tok) {
            flash('Sesi akun Google belum aktif atau telah berakhir. Hubungkan akun Google terlebih dahulu.', 'error');
            redirect($sheetsPath);
        }
        $title = 'Nakama Bridge - Rekap Asesmen (' . date('d-m-Y H.i') . ')';
        $res   = google_create_spreadsheet($tok['access_token'], $title, $rows);
        if ($res['ok']) {
            $_SESSION['last_sheet_url']   = $res['url'];
            $_SESSION['last_sheet_title'] = $res['title'];
            log_activity('export_google_sheets', 'rows=' . count($rows));
            flash('Rekap asesmen (' . count($rows) . ' baris) berhasil diekspor ke Google Sheets.');
        } else {
            flash($res['error'], 'error');
        }
        redirect($sheetsPath);
    }
}

$googleTok      = $googleReady ? google_sheets_token() : null;
$lastSheetUrl   = $_SESSION['last_sheet_url'] ?? '';
$lastSheetTitle = $_SESSION['last_sheet_title'] ?? '';

layout_head($navId, $user, 'Google Sheets');
?>
<div class="gs-hero">
    <div class="gs-hero-icon">
        <svg class="ic" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h5"/></svg>
    </div>
    <h2>Ekspor Spreadsheet &amp; Google Sheets</h2>
    <p>Ekspor rekapitulasi hasil asesmen langsung ke akun Google Sheets Anda, atau unduh berkas CSV untuk Microsoft Excel dan impor manual.</p>

    <?php if ($googleReady): ?>
        <?php if ($googleTok): ?>
            <div class="gs-account">
                <svg viewBox="0 0 48 48" aria-hidden="true"><path fill="#FFC107" d="M43.6 20.5H42V20H24v8h11.3c-1.6 4.7-6.1 8-11.3 8-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.9 1.2 8 3.1l5.7-5.7C34.3 3.9 29.4 2 24 2 11.8 2 2 11.8 2 24s9.8 22 22 22 22-9.8 22-22c0-1.5-.2-2.9-.4-4.5z"/><path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.9 1.2 8 3.1l5.7-5.7C34.3 3.9 29.4 2 24 2 16.3 2 9.7 6.3 6.3 14.7z"/><path fill="#4CAF50" d="M24 46c5.3 0 10.1-1.8 13.8-4.9l-6.4-5.4c-2 1.5-4.6 2.3-7.4 2.3-5.2 0-9.6-3.3-11.3-7.9l-6.5 5C9.6 41.6 16.2 46 24 46z"/><path fill="#1976D2" d="M43.6 20.5H42V20H24v8h11.3c-.8 2.2-2.2 4.1-4 5.4l6.4 5.4C41.7 35.3 46 30.1 46 24c0-1.5-.2-2.9-.4-3.5z"/></svg>
                <span>Akun Google: <strong><?= e($googleTok['email'] ?: 'Terhubung') ?></strong></span>
            </div>
            <div style="display:flex;flex-wrap:wrap;justify-content:center;gap:.6rem;margin-top:1rem">
                <form method="post" style="margin:0">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="google_export">
                    <button type="submit" class="btn">
                        <svg class="ic" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M12 18v-6M9 15l3-3 3 3"/></svg>
                        Ekspor ke Google Sheets (<?= count($rows) ?> baris)
                    </button>
                </form>
                <form method="post" style="margin:0">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="google_disconnect">
                    <button type="submit" class="btn btn-ghost">Putuskan Koneksi</button>
                </form>
            </div>
            <?php if ($lastSheetUrl !== ''): ?>
                <div style="margin-top:.9rem">
                    <a class="btn btn-gold btn-sm" href="<?= e($lastSheetUrl) ?>" target="_blank" rel="noopener noreferrer">
                        Buka Spreadsheet Terakhir &rarr;
                    </a>
                    <?php if ($lastSheetTitle !== ''): ?>
                        <p class="gs-note" style="margin-top:.35rem"><?= e($lastSheetTitle) ?></p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <form method="post" class="js-google-popup" style="margin:0">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="google_connect">
                <input type="hidden" name="popup" value="0">
                <button type="submit" class="gs-signin">
                    <svg viewBox="0 0 48 48" aria-hidden="true"><path fill="#FFC107" d="M43.6 20.5H42V20H24v8h11.3c-1.6 4.7-6.1 8-11.3 8-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.9 1.2 8 3.1l5.7-5.7C34.3 3.9 29.4 2 24 2 11.8 2 2 11.8 2 24s9.8 22 22 22 22-9.8 22-22c0-1.5-.2-2.9-.4-4.5z"/><path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.9 1.2 8 3.1l5.7-5.7C34.3 3.9 29.4 2 24 2 16.3 2 9.7 6.3 6.3 14.7z"/><path fill="#4CAF50" d="M24 46c5.3 0 10.1-1.8 13.8-4.9l-6.4-5.4c-2 1.5-4.6 2.3-7.4 2.3-5.2 0-9.6-3.3-11.3-7.9l-6.5 5C9.6 41.6 16.2 46 24 46z"/><path fill="#1976D2" d="M43.6 20.5H42V20H24v8h11.3c-.8 2.2-2.2 4.1-4 5.4l6.4 5.4C41.7 35.3 46 30.1 46 24c0-1.5-.2-2.9-.4-3.5z"/></svg>
                    Sign in with Google
                </button>
            </form>
            <p class="gs-note">Hanya meminta izin pembuatan berkas spreadsheet Nakama Bridge (<code>drive.file</code>).</p>
        <?php endif; ?>

        <div class="gs-divider"></div>
        <a class="btn btn-ghost" href="sheets.php?csv=1">
            <svg class="ic" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M7 10l5 5 5-5"/><path d="M12 15V3"/></svg>
            Unduh Rekap CSV
        </a>
        <p class="gs-note">Alternatif luring untuk Microsoft Excel atau impor manual ke Google Sheets.</p>
    <?php else: ?>
        <div style="margin-top:1.3rem">
            <a class="btn" href="sheets.php?csv=1">
                <svg class="ic" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M7 10l5 5 5-5"/><path d="M12 15V3"/></svg>
                Unduh Rekap CSV
            </a>
        </div>
        <p class="gs-note">Buka berkas CSV di Google Sheets melalui menu <strong>File &rarr; Import</strong> atau buka langsung di Microsoft Excel.</p>

        <div class="gs-divider"></div>
        <p class="gs-note" style="margin-top:0">
            Untuk mengaktifkan ekspor langsung ke Google Sheets, isi <code>GOOGLE_CLIENT_ID</code> &amp; <code>GOOGLE_CLIENT_SECRET</code> di <code>config/google.php</code>.<br>
            Redirect URI terdeteksi: <code><?= e(google_redirect_uri()) ?></code>
        </p>
    <?php endif; ?>
</div>

<div class="card">
    <h2>Pratinjau Data (<?= count($rows) ?> baris)</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>ID</th><th>Nama</th><th>Kelas</th><th>Skor</th><th>Rata-rata</th><th>Level</th><th>Status</th><th>Tanggal</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td class="cell-nowrap"><?= e($r['kode']) ?></td>
                    <td><?= e($r['nama']) ?></td>
                    <td class="cell-nowrap"><?= e($r['kelas'] ?? '-') ?></td>
                    <td class="cell-nowrap"><?= (int) ($r['skor_total'] ?? $r['total_score']) ?></td>
                    <td class="cell-nowrap"><?= e((string) ($r['skor_rata'] ?? $r['average_score'])) ?></td>
                    <?php $lvl = $r['level_keseluruhan'] ?? $r['overall_level'] ?? ''; ?>
                    <td><span class="badge <?= $lvl === 'Tinggi' ? 'badge-high' : ($lvl === 'Sedang' ? 'badge-mid' : 'badge-low') ?>"><?= e($lvl) ?></span></td>
                    <td><?= e($r['status_layanan']) ?></td>
                    <td><?= format_datetime_cell($r['dibuat']) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="8" style="text-align:center;color:var(--teks-soft)">Belum ada data asesmen.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php layout_foot();
