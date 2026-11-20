<?php
// Template kredensial Google OAuth 2.0 (untuk ekspor langsung ke Google Sheets).
// Salin file ini menjadi config/google.php lalu isi Client ID & Client Secret
// dari Google Cloud Console (https://console.cloud.google.com/).
declare(strict_types=1);

const GOOGLE_CLIENT_ID     = '';
const GOOGLE_CLIENT_SECRET = '';
// Biarkan kosong untuk deteksi otomatis (localhost maupun hosting).
// Atau isi eksplisit, mis. 'http://localhost/nakama-bridge/google_callback.php'
// atau 'https://domain-anda.rf.gd/google_callback.php'.
const GOOGLE_REDIRECT_URI  = '';
