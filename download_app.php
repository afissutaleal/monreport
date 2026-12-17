<?php
// download_app.php — Halaman Download APK Android & Instalasi PWA (Android & iPhone)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$apkRelative = 'downloads/monreport.apk';
$apkFullPath = __DIR__ . '/' . $apkRelative;
$apkExists = file_exists($apkFullPath) && filesize($apkFullPath) > 0;
$apkSizeMb = $apkExists ? round(filesize($apkFullPath) / (1024 * 1024), 2) : 0;
$apkUpdated = $apkExists ? date('d M Y, H:i', filemtime($apkFullPath)) : '-';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#4f46e5">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="manifest" href="manifest.json">
    <link rel="apple-touch-icon" href="assets/images/logo-monreport-icon.png">
    <link rel="shortcut icon" type="image/png" href="assets/images/favicon.png">
    <title>Download Aplikasi Mobile (Android &amp; iPhone) — MONREPORT</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            background:
                radial-gradient(circle at 10% 15%, rgba(99, 102, 241, 0.14) 0%, transparent 45%),
                radial-gradient(circle at 90% 85%, rgba(236, 72, 153, 0.12) 0%, transparent 45%),
                #f4f6ff;
            color: #1e1b4b;
            min-height: 100vh;
            padding: 28px 16px 48px;
        }
        .container {
            max-width: 980px;
            margin: 0 auto;
        }
        .top-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 24px;
        }
        .brand {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: #1e1b4b;
        }
        .brand img {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: #ffffff;
            padding: 4px;
            box-shadow: 0 4px 12px rgba(79, 70, 229, 0.14);
        }
        .brand-title { font-weight: 800; font-size: 18px; line-height: 1.1; }
        .brand-sub { font-size: 11px; font-weight: 700; color: #4f46e5; text-transform: uppercase; letter-spacing: 0.04em; }
        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 9px 18px;
            border-radius: 999px;
            background: #ffffff;
            border: 1.5px solid #dbe2f3;
            color: #1e1b4b;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            transition: all 0.18s ease;
        }
        .btn-back:hover { border-color: #4f46e5; color: #4f46e5; }
        .hero {
            background: linear-gradient(135deg, #4338ca 0%, #6d28d9 52%, #db2777 100%);
            border-radius: 22px;
            padding: 30px 32px;
            color: #ffffff;
            margin-bottom: 24px;
            box-shadow: 0 18px 40px rgba(67, 56, 202, 0.22);
        }
        .hero h1 { font-size: 26px; font-weight: 800; margin-bottom: 8px; }
        .hero p { font-size: 14px; line-height: 1.6; color: rgba(255, 255, 255, 0.9); max-width: 680px; }
        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 18px;
        }
        .card {
            background: #ffffff;
            border: 1.5px solid #e2e8f5;
            border-radius: 18px;
            padding: 24px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-shadow: 0 8px 24px rgba(30, 27, 75, 0.05);
        }
        .card-icon {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            margin-bottom: 14px;
        }
        .card h2 { font-size: 18px; font-weight: 800; margin-bottom: 8px; }
        .card p { font-size: 13.5px; line-height: 1.6; color: #475569; margin-bottom: 16px; }
        .meta-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 10px 12px;
            font-size: 12px;
            color: #475569;
            margin-bottom: 16px;
        }
        .steps {
            list-style: none;
            font-size: 13px;
            color: #334155;
            line-height: 1.65;
            margin-bottom: 16px;
        }
        .steps li { margin-bottom: 6px; padding-left: 22px; position: relative; }
        .steps li i { position: absolute; left: 0; top: 4px; color: #4f46e5; }
        .btn-primary {
            width: 100%;
            padding: 12px 18px;
            border-radius: 12px;
            border: none;
            background: #4f46e5;
            color: #ffffff;
            font-family: inherit;
            font-size: 13.5px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: background 0.18s ease, transform 0.15s ease;
        }
        .btn-primary:hover { background: #4338ca; transform: translateY(-1px); }
        .btn-primary.disabled { background: #94a3b8; cursor: not-allowed; transform: none; }
        .btn-emerald { background: #059669; }
        .btn-emerald:hover { background: #047857; }
    </style>
</head>
<body>
    <div class="container">
        <div class="top-bar">
            <a href="index.php" class="brand">
                <img src="assets/images/logo-monreport-icon.png" alt="Logo MONREPORT">
                <div>
                    <div class="brand-title">MONREPORT</div>
                    <div class="brand-sub">Balmon Kelas I Samarinda</div>
                </div>
            </a>
            <a href="index.php" class="btn-back">
                <i class="fa-solid fa-arrow-left"></i> Kembali ke Portal
            </a>
        </div>

        <div class="hero">
            <h1><i class="fa-solid fa-mobile-screen-button me-2"></i> Aplikasi Mobile MONREPORT (Android &amp; iPhone)</h1>
            <p>
                Akses MONREPORT langsung dari layar utama HP Anda seperti aplikasi native. Seluruh data login, laporan monitoring, verifikasi TTE, dan diskusi tim otomatis tersinkronisasi dengan server pusat.
            </p>
        </div>

        <div class="grid">
            <!-- CARD 1: ANDROID APK -->
            <div class="card">
                <div>
                    <div class="card-icon" style="background: rgba(16, 185, 129, 0.14); color: #059669;">
                        <i class="fa-brands fa-android"></i>
                    </div>
                    <h2>Aplikasi Android (.APK)</h2>
                    <p>Unduh dan instal langsung file APK resmi MONREPORT untuk perangkat Android (Android 7.0 ke atas).</p>
                    <div class="meta-box">
                        <?php if ($apkExists): ?>
                            <div><strong>Status:</strong> <span style="color:#059669; font-weight:700;">Siap Diunduh</span></div>
                            <div><strong>Ukuran File:</strong> <?= $apkSizeMb ?> MB</div>
                            <div><strong>Pembaruan Terakhir:</strong> <?= htmlspecialchars($apkUpdated) ?></div>
                        <?php else: ?>
                            <div><strong>Status:</strong> <span style="color:#d97706; font-weight:700;">Menunggu Build APK</span></div>
                            <div>File <code>downloads/monreport.apk</code> akan otomatis terbit setelah workflow GitHub Actions selesai mem-build APK.</div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php if ($apkExists): ?>
                    <a href="<?= htmlspecialchars($apkRelative) ?>" download="MONREPORT-Balmon-Samarinda.apk" class="btn-primary btn-emerald">
                        <i class="fa-solid fa-download"></i> Download APK Android
                    </a>
                <?php else: ?>
                    <button type="button" class="btn-primary disabled" disabled>
                        <i class="fa-solid fa-clock"></i> APK Sedang Disiapkan
                    </button>
                <?php endif; ?>
            </div>

            <!-- CARD 2: PWA ANDROID & DESKTOP -->
            <div class="card">
                <div>
                    <div class="card-icon" style="background: rgba(79, 70, 229, 0.14); color: #4f46e5;">
                        <i class="fa-solid fa-bolt"></i>
                    </div>
                    <h2>Install PWA (Android / Chrome)</h2>
                    <p>Pasang aplikasi web instan tanpa file APK tambahan. Selalu otomatis ter-update mengikuti versi terbaru website.</p>
                    <ul class="steps">
                        <li><i class="fa-solid fa-circle-check"></i> Buka halaman ini di Google Chrome / Edge.</li>
                        <li><i class="fa-solid fa-circle-check"></i> Klik tombol <strong>Install Sekarang</strong> di bawah (atau menu ⋮ Chrome → <em>Install app</em>).</li>
                        <li><i class="fa-solid fa-circle-check"></i> Ikon <strong>MonReport</strong> otomatis muncul di layar HP Anda.</li>
                    </ul>
                </div>
                <button type="button" class="btn-primary" id="pwaInstallBtn" onclick="triggerPwaInstall()">
                    <i class="fa-solid fa-mobile-screen"></i> Install PWA Sekarang
                </button>
                <div id="pwaStatusMsg" style="font-size: 11.5px; color: #64748b; margin-top: 8px; text-align: center;"></div>
            </div>

            <!-- CARD 3: IPHONE (iOS) PWA -->
            <div class="card">
                <div>
                    <div class="card-icon" style="background: rgba(236, 72, 153, 0.14); color: #db2777;">
                        <i class="fa-brands fa-apple"></i>
                    </div>
                    <h2>Aplikasi iPhone (iOS)</h2>
                    <p>Untuk pengguna iPhone/iPad, MONREPORT berjalan penuh sebagai aplikasi layar utama melalui Safari (tanpa perlu App Store).</p>
                    <ul class="steps">
                        <li><i class="fa-solid fa-1"></i> Buka <strong>monreport.balmonsamarinda.com</strong> menggunakan browser <strong>Safari</strong> di iPhone.</li>
                        <li><i class="fa-solid fa-2"></i> Ketuk ikon <strong>Bagikan (Share)</strong> <i class="fa-solid fa-arrow-up-from-bracket"></i> di bagian bawah layar Safari.</li>
                        <li><i class="fa-solid fa-3"></i> Pilih <strong>Add to Home Screen</strong> (<em>Tambah ke Layar Utama</em>) lalu ketuk <strong>Add</strong>.</li>
                    </ul>
                </div>
                <a href="login.php" class="btn-primary" style="background: #1e1b4b;">
                    <i class="fa-solid fa-globe"></i> Buka Halaman Login di Safari
                </a>
            </div>
        </div>
    </div>

    <script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function() {
            navigator.serviceWorker.register('sw.js').catch(function() {});
        });
    }

    let deferredPrompt = null;
    const installBtn = document.getElementById('pwaInstallBtn');
    const statusMsg = document.getElementById('pwaStatusMsg');

    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        deferredPrompt = e;
        if (statusMsg) statusMsg.textContent = 'Browser mendukung instalasi instan 1-klik.';
    });

    function triggerPwaInstall() {
        if (deferredPrompt) {
            deferredPrompt.prompt();
            deferredPrompt.userChoice.then((choice) => {
                if (choice.outcome === 'accepted' && statusMsg) {
                    statusMsg.textContent = 'Aplikasi sedang dipasang ke perangkat Anda!';
                }
                deferredPrompt = null;
            });
        } else if (statusMsg) {
            statusMsg.textContent = 'Gunakan menu browser (⋮ → Install App / Tambah ke Layar Utama) jika tombol instan belum muncul.';
        }
    }
    </script>
</body>
</html>
