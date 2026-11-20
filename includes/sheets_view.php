<?php
// Partial: Google Sheets. Butuh $user, $rows, $navId, $googleReady (bool).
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
        fputcsv($out, [$r['kode'], $r['nama'], $r['kelas'] ?? '-', $r['total_score'], $r['average_score'], $r['overall_level'], $r['status_layanan'], $r['dibuat']], $sep, '"', '');
    }
    fclose($out);
    log_activity('export_csv');
    exit;
}

layout_head($navId, $user, 'Google Sheets');
?>
<div class="gs-hero">
    <div class="gs-hero-icon">
        <svg class="ic" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h5"/></svg>
    </div>
    <h2>Integrasi Google Sheets &amp; Google Drive</h2>
    <p>Hubungkan akun Google Anda untuk membaca, membuat, mengekspor laporan asesmen maupun jadwal konseling ke Google Sheets, serta mengelola berkas spreadsheet dari portal.</p>

    <?php if ($googleReady): ?>
        <a class="gs-signin" href="sheets.php?google=1">
            <svg viewBox="0 0 48 48" aria-hidden="true"><path fill="#FFC107" d="M43.6 20.5H42V20H24v8h11.3c-1.6 4.7-6.1 8-11.3 8-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.9 1.2 8 3.1l5.7-5.7C34.3 3.9 29.4 2 24 2 11.8 2 2 11.8 2 24s9.8 22 22 22 22-9.8 22-22c0-1.5-.2-2.9-.4-4.5z"/><path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.9 1.2 8 3.1l5.7-5.7C34.3 3.9 29.4 2 24 2 16.3 2 9.7 6.3 6.3 14.7z"/><path fill="#4CAF50" d="M24 46c5.3 0 10.1-1.8 13.8-4.9l-6.4-5.4c-2 1.5-4.6 2.3-7.4 2.3-5.2 0-9.6-3.3-11.3-7.9l-6.5 5C9.6 41.6 16.2 46 24 46z"/><path fill="#1976D2" d="M43.6 20.5H42V20H24v8h11.3c-.8 2.2-2.2 4.1-4 5.4l6.4 5.4C41.7 35.3 46 30.1 46 24c0-1.5-.2-2.9-.4-3.5z"/></svg>
            Sign in with Google
        </a>
        <p class="gs-note">Integrasi Google aktif untuk akun ini.</p>
    <?php else: ?>
        <button type="button" class="gs-signin" onclick="alert('Integrasi Google belum dikonfigurasi. Administrator perlu mengatur Google Client ID & Secret. Sementara itu, gunakan Unduh Rekap CSV di bawah.')">
            <svg viewBox="0 0 48 48" aria-hidden="true"><path fill="#FFC107" d="M43.6 20.5H42V20H24v8h11.3c-1.6 4.7-6.1 8-11.3 8-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.9 1.2 8 3.1l5.7-5.7C34.3 3.9 29.4 2 24 2 11.8 2 2 11.8 2 24s9.8 22 22 22 22-9.8 22-22c0-1.5-.2-2.9-.4-4.5z"/><path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.9 1.2 8 3.1l5.7-5.7C34.3 3.9 29.4 2 24 2 16.3 2 9.7 6.3 6.3 14.7z"/><path fill="#4CAF50" d="M24 46c5.3 0 10.1-1.8 13.8-4.9l-6.4-5.4c-2 1.5-4.6 2.3-7.4 2.3-5.2 0-9.6-3.3-11.3-7.9l-6.5 5C9.6 41.6 16.2 46 24 46z"/><path fill="#1976D2" d="M43.6 20.5H42V20H24v8h11.3c-.8 2.2-2.2 4.1-4 5.4l6.4 5.4C41.7 35.3 46 30.1 46 24c0-1.5-.2-2.9-.4-3.5z"/></svg>
            Sign in with Google
        </button>
        <p class="gs-note">Integrasi Google belum dikonfigurasi administrator. Gunakan ekspor CSV di bawah.</p>
    <?php endif; ?>

    <div class="gs-divider"></div>
    <a class="btn" href="sheets.php?csv=1">
        <svg class="ic" viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M7 10l5 5 5-5"/><path d="M12 15V3"/></svg>
        Unduh Rekap CSV
    </a>
    <p class="gs-note">Buka berkas CSV via Google Sheets (File &rarr; Import) atau Microsoft Excel.</p>
</div>

<div class="card">
    <h2>Pratinjau Data (<?= count($rows) ?> baris)</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>ID</th><th>Nama</th><th>Kelas</th><th>Skor</th><th>Rata-rata</th><th>Level</th><th>Status</th><th>Tanggal</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= e($r['kode']) ?></td>
                    <td><?= e($r['nama']) ?></td>
                    <td><?= e($r['kelas'] ?? '-') ?></td>
                    <td><?= (int) $r['total_score'] ?></td>
                    <td><?= e((string) $r['average_score']) ?></td>
                    <td><?= e($r['overall_level']) ?></td>
                    <td><?= e($r['status_layanan']) ?></td>
                    <td><?= e($r['dibuat']) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="8" style="text-align:center;color:var(--teks-soft)">Belum ada data asesmen.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php layout_foot();
