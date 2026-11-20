<?php
// Partial: panduan Setup Multi-OS (Android/iOS/Windows). Butuh $user, $navId.
declare(strict_types=1);
layout_head($navId, $user, 'Setup Multi-OS');
?>
<div class="card">
    <div class="section-eyebrow">Panduan Perangkat</div>
    <h2 style="margin-top:.2rem">Pasang Nakama Bridge di Perangkat Anda</h2>
    <p style="color:var(--teks-soft);font-size:.9rem;max-width:680px;margin-top:.3rem">
        Nakama Bridge dapat diakses dari peramban apa pun. Untuk pengalaman seperti aplikasi, tambahkan ke layar utama (Add to Home Screen) di Android atau iOS.
    </p>
</div>

<div class="grid grid-3">
    <div class="card" style="margin:0">
        <h3>Android</h3>
        <ol class="panduan-ol">
            <li>Buka situs di <strong>Chrome</strong>.</li>
            <li>Ketuk menu titik tiga &rarr; <strong>Tambahkan ke layar utama</strong> / <em>Install app</em>.</li>
            <li>Ikon Nakama Bridge muncul di launcher.</li>
        </ol>
    </div>
    <div class="card" style="margin:0">
        <h3>iOS (iPhone/iPad)</h3>
        <ol class="panduan-ol">
            <li>Buka situs di <strong>Safari</strong>.</li>
            <li>Ketuk tombol <strong>Bagikan</strong> (ikon kotak dengan panah).</li>
            <li>Pilih <strong>Tambahkan ke Layar Utama</strong>.</li>
        </ol>
    </div>
    <div class="card" style="margin:0">
        <h3>Windows / Desktop</h3>
        <ol class="panduan-ol">
            <li>Buka situs di <strong>Edge</strong> atau <strong>Chrome</strong>.</li>
            <li>Klik ikon <strong>Install App</strong> di bilah alamat.</li>
            <li>Aplikasi terpasang sebagai jendela mandiri.</li>
        </ol>
    </div>
</div>

<div class="card" style="margin-top:1.1rem">
    <p style="font-size:.82rem;color:var(--teks-soft)">
        <strong>Catatan:</strong> Ini adalah versi web. Untuk distribusi sebagai aplikasi native (.apk / App Store), diperlukan proses build terpisah oleh pengembang (mis. Capacitor) dan akun Google Play / Apple Developer.
    </p>
</div>
<?php layout_foot();
