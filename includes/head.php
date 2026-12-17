<?php
// includes/head.php
if (!isset($pageTitle)) {
    $pageTitle = "Sistem Monitoring & Pelaporan - Balmon Samarinda";
}

$currentUser = currentUser();
$themeVersion = !empty($currentUser['theme_mode']) ? $currentUser['theme_mode'] : ($_COOKIE['version'] ?? 'light');
if (!in_array($themeVersion, ['light', 'dark'])) {
    $themeVersion = 'light';
}
$validThemePresets = [
    'nordic-light', 'emerald-breeze', 'warm-sand', 'lavender-mist',
    'slate-hybrid', 'soft-dusk',
    'obsidian-dark', 'midnight-ocean', 'forest-night', 'rose-graphite'
];
$themePreset = $_COOKIE['mr_theme_preset'] ?? ($themeVersion === 'dark' ? 'obsidian-dark' : 'nordic-light');
if (!in_array($themePreset, $validThemePresets, true)) {
    $themePreset = ($themeVersion === 'dark') ? 'obsidian-dark' : 'nordic-light';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover">
    <meta name="theme-color" content="#0070e0">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="mobile-web-app-capable" content="yes">
    <link rel="manifest" href="manifest.json">
    <link rel="apple-touch-icon" href="assets/images/logo-monreport-icon.png">
    <title><?= htmlspecialchars($pageTitle) ?> | Balmon Spektrum Frekuensi Radio Kelas I Samarinda</title>
    
    <!-- FAVICONS ICON -->
    <link rel="shortcut icon" type="image/png" href="assets/images/favicon.png">
    
    <!-- CSS Plugins from Akademi Template -->
    <link href="assets/vendor/wow-master/css/libs/animate.css" rel="stylesheet" type="text/css"/>
    <link href="assets/vendor/datatables/css/jquery.dataTables.min.css" rel="stylesheet" type="text/css"/>
    <link href="assets/vendor/datepicker/css/bootstrap-datepicker.min.css" rel="stylesheet" type="text/css"/>
    <link href="assets/vendor/bootstrap-select/dist/css/bootstrap-select.min.css" rel="stylesheet" type="text/css"/>
    <link href="assets/vendor/swiper/css/swiper-bundle.min.css" rel="stylesheet" type="text/css" onerror="this.remove()"/>
    
    <!-- Font Awesome & Google Fonts (Comfortaa, Plus Jakarta Sans, Poppins & JetBrains Mono) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <link href="https://fonts.googleapis.com/css2?family=Comfortaa:wght@600;700&family=JetBrains+Mono:wght@500;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Poppins:wght@400;500;600;700&family=Material+Icons&display=swap" rel="stylesheet"/>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" />
    
    <!-- Main Akademi Template Style (Minified for High Performance) -->
    <link href="assets/css/style.min.css?v=<?= filemtime(__DIR__ . '/../assets/css/style.min.css') ?>" rel="stylesheet" type="text/css"/>

    <!-- Balmon Samarinda Global Custom Stylesheet (Cachable & Clean) -->
    <link href="assets/css/app-custom.css?v=<?= filemtime(__DIR__ . '/../assets/css/app-custom.css') ?>" rel="stylesheet" type="text/css"/>

    <!-- MonReport Command Shell -->
    <link href="assets/css/monreport-shell.css?v=<?= filemtime(__DIR__ . '/../assets/css/monreport-shell.css') ?>" rel="stylesheet" type="text/css"/>

    <!-- MonReport Global Responsive Layer (320px Mobile -> 4K Desktop, Print-Safe) -->
    <link href="assets/css/monreport-responsive.css?v=<?= filemtime(__DIR__ . '/../assets/css/monreport-responsive.css') ?>" rel="stylesheet" type="text/css"/>

    <!-- Optional Per-Page Dynamic Stylesheet -->
    <?php if (!empty($pageStyles) && is_array($pageStyles)): ?>
        <?php foreach ($pageStyles as $stylePath): ?>
            <?php $realPath = __DIR__ . '/../assets/css/' . ltrim($stylePath, '/'); ?>
            <?php if (file_exists($realPath)): ?>
                <link href="assets/css/<?= htmlspecialchars($stylePath) ?>?v=<?= filemtime($realPath) ?>" rel="stylesheet" type="text/css"/>
            <?php endif; ?>
        <?php endforeach; ?>
    <?php endif; ?>
</head>
<body data-theme-version="<?= htmlspecialchars($themeVersion) ?>" data-theme-preset="<?= htmlspecialchars($themePreset) ?>">
    <script>
    try {
        if (localStorage.getItem('monreport_rail_pinned') === '1') {
            document.body.classList.add('mr-rail-pinned');
        }
        var savedPreset = localStorage.getItem('monreport_theme_preset');
        if (savedPreset) {
            var darkPresets = ['obsidian-dark', 'midnight-ocean', 'forest-night', 'rose-graphite', 'soft-dusk'];
            var baseVer = darkPresets.indexOf(savedPreset) !== -1 ? 'dark' : 'light';
            document.body.setAttribute('data-theme-preset', savedPreset);
            document.body.setAttribute('data-theme-version', baseVer);
            document.documentElement.setAttribute('data-theme-preset', savedPreset);
            document.documentElement.setAttribute('data-theme-version', baseVer);
        }
    } catch (e) {}
    </script>
    <!-- Preloader Start (Bulat-Bulat Seperti Sebelumnya - Versi Cepat) -->
    <div id="preloader">
        <div class="loader">
            <div class="dots">
                <div class="dot mainDot"></div>
                <div class="dot"></div>
                <div class="dot"></div>
                <div class="dot"></div>
                <div class="dot"></div>
            </div>
        </div>
    </div>
    <script>
    (function(){
        var p = document.getElementById('preloader');
        if (!p) return;
        var hidePreloader = function() {
            if (!p || p.classList.contains('loaded')) return;
            p.classList.add('loaded');
            setTimeout(function(){
                if (p && p.parentNode) {
                    p.style.display = 'none';
                }
            }, 180);
        };
        // Cepat & mulus: tampil sangat singkat (~150ms) setelah DOM siap agar transisi terasa rapi tanpa jeda lama
        if (document.readyState === 'complete' || document.readyState === 'interactive') {
            setTimeout(hidePreloader, 150);
        } else {
            document.addEventListener('DOMContentLoaded', function(){
                setTimeout(hidePreloader, 150);
            });
        }
        // Failsafe maksimal 320ms agar perpindahan halaman tetap sangat cepat
        setTimeout(hidePreloader, 320);
    })();
    </script>
    <!-- Preloader End -->

    <div id="main-wrapper" class="show">
