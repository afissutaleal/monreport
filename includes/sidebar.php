<?php
// includes/sidebar.php — MonReport Spatial Command Rail & Mobile Dock
$currentPage = basename($_SERVER['PHP_SELF']);
$currentQueryView = $_GET['view'] ?? '';

$monitoringPages = [
    'kegiatan_monitoring.php',
    'category_view.php',
    'monitoring_spektrum.php',
    'monitoring_microwavelink.php',
    'monitoring_radio_fm.php',
    'monitoring_tv_digital.php',
    'monitoring_hf.php',
    'monitoring_alat.php',
    'monitoring_penertiban_frekuensi.php',
    'monitoring_penertiban_alat.php',
    'monitoring_penugasan_lainnya.php',
    'monitoring_penanganan_gangguan.php',
    'monitoring_kualitas_layanan.php'
];
$isMonitoringActive = in_array($currentPage, $monitoringPages);

$activeAppYear = function_exists('getActiveAppYear') ? getActiveAppYear() : (int)($_GET['year'] ?? ($_SESSION['app_year'] ?? 2026));
$sidebarYears = function_exists('getAvailableAppYears') ? getAvailableAppYears() : [];
if (empty($sidebarYears)) {
    try {
        $pdoSb = getDbConnection();
        $sidebarYears = $pdoSb->query("SELECT * FROM pk_years_meta ORDER BY year DESC")->fetchAll();
    } catch (Exception $e) {
        $sidebarYears = [['year' => 2026, 'title' => 'Perjanjian Kinerja Tahun 2026', 'status' => 'active']];
    }
}

$sidebarPkList = [];
try {
    $pdoSb = getDbConnection();
    $stmtSbPk = $pdoSb->prepare("SELECT code, title, target_annual, realization, unit FROM perjanjian_kinerja WHERE year = ? ORDER BY order_num ASC");
    $stmtSbPk->execute([$activeAppYear]);
    $sidebarPkList = $stmtSbPk->fetchAll();
} catch (Exception $e) {}

$heroAvgPk = 0;
$heroPkMet = 0;
$heroPkTotal = count($sidebarPkList);
if ($heroPkTotal > 0) {
    $sumHeroPct = 0;
    foreach ($sidebarPkList as $spk) {
        $t = (float)$spk['target_annual'];
        $r = (float)$spk['realization'];
        $p = $t > 0 ? min(100, round(($r / $t) * 100, 1)) : 0;
        $sumHeroPct += $p;
        if ($t > 0 && $r >= $t) $heroPkMet++;
    }
    $heroAvgPk = round($sumHeroPct / $heroPkTotal, 1);
}

$heroTotalReports = 0;
$heroVerifiedReports = 0;
$heroPendingReports = 0;
$heroOnlineCount = 0;
try {
    $pdoHero = isset($pdoSb) ? $pdoSb : getDbConnection();
    $rHero = $pdoHero->query("
        SELECT COUNT(*) as total,
               SUM(CASE WHEN status='verified' THEN 1 ELSE 0 END) as ver,
               SUM(CASE WHEN status IN ('submitted','verified_katim') THEN 1 ELSE 0 END) as pend
        FROM monitoring_reports
    ")->fetch();
    $heroTotalReports = (int)($rHero['total'] ?? 0);
    $heroVerifiedReports = (int)($rHero['ver'] ?? 0);
    $heroPendingReports = (int)($rHero['pend'] ?? 0);
    if (function_exists('getActiveOfficersList')) {
        $heroOfficers = getActiveOfficersList();
        $heroOnlineCount = count(array_filter($heroOfficers, fn($o) => !empty($o['is_online'])));
    }
} catch (Exception $e) {}

$railCatLinks = [
    ['id' => 1,  'label' => '1. Spektrum SFR',      'url' => 'monitoring_spektrum.php',            'color' => '#1D4ED8'],
    ['id' => 2,  'label' => '2. Microwave Link',    'url' => 'monitoring_microwavelink.php',       'color' => '#EA580C'],
    ['id' => 3,  'label' => '3. Radio Siaran FM',   'url' => 'monitoring_radio_fm.php',            'color' => '#059669'],
    ['id' => 4,  'label' => '4. TV Digital DVB-T2', 'url' => 'monitoring_tv_digital.php',          'color' => '#7C3AED'],
    ['id' => 5,  'label' => '5. Monitor HF',        'url' => 'monitoring_hf.php',                  'color' => '#D97706'],
    ['id' => 6,  'label' => '6. Perangkat APT',     'url' => 'monitoring_alat.php',                'color' => '#0891B2'],
    ['id' => 7,  'label' => '7. Penertiban SFR',    'url' => 'monitoring_penertiban_frekuensi.php','color' => '#DC2626'],
    ['id' => 8,  'label' => '8. Penertiban APT',    'url' => 'monitoring_penertiban_alat.php',     'color' => '#0D9488'],
    ['id' => 9,  'label' => '9. Penugasan Khusus',  'url' => 'monitoring_penugasan_lainnya.php',   'color' => '#DB2777'],
    ['id' => 10, 'label' => '10. Gangguan SFR',     'url' => 'monitoring_penanganan_gangguan.php', 'color' => '#EF4444'],
    ['id' => 11, 'label' => '11. Kualitas QoS',     'url' => 'monitoring_kualitas_layanan.php',    'color' => '#4F46E5'],
];
?>

<div class="mr-rail-backdrop" onclick="mrToggleMobileRail(false)"></div>

<nav class="dlabnav mr-rail" id="mrRailNav" aria-label="Navigasi Utama MonReport">
    <!-- Top Brand + Pin Control -->
    <div class="mr-rail-brand">
        <a href="index.php?year=<?= $activeAppYear ?>" class="mr-rail-logo-link" title="MonReport — Balmon Samarinda">
            <span class="mr-rail-emblem">
                <img src="assets/images/logo-monreport-icon.png" alt="MonReport">
            </span>
            <div class="mr-rail-brand-text">
                <div class="mr-rail-brand-title">MONREPORT</div>
            </div>
        </a>
        <button type="button" class="mr-pin-btn" id="mrPinRailBtn" onclick="mrToggleRailPin()" title="Sematkan / Lepas Sidebar">
            <i class="fa-solid fa-thumbtack"></i>
        </button>
    </div>

    <!-- Navigation Links -->
    <div class="mr-rail-scroll">
        <div class="mr-rail-section">Workspace</div>

        <a href="index.php?year=<?= $activeAppYear ?>" class="mr-rail-item <?= $currentPage === 'index.php' ? 'is-active' : '' ?>" title="Dashboard">
            <span class="mr-rail-ico" style="color: #0EA5E9;"><i class="fa-solid fa-house-chimney"></i></span>
            <span class="mr-rail-label">Dashboard</span>
        </a>

        <a href="capaian_kinerja.php" class="mr-rail-item <?= in_array($currentPage, ['pk_view.php', 'capaian_kinerja.php']) ? 'is-active' : '' ?>" title="Capaian Kinerja (<?= $heroPkTotal ?> PK)">
            <span class="mr-rail-ico" style="color: #F59E0B;"><i class="fa-solid fa-bullseye"></i></span>
            <span class="mr-rail-label">Capaian PK</span>
        </a>

        <div class="d-flex flex-column">
            <div class="d-flex align-items-center">
                <a href="kegiatan_monitoring.php?year=<?= $activeAppYear ?>" class="mr-rail-item flex-grow-1 <?= $isMonitoringActive ? 'is-active' : '' ?>" title="Data Monitoring (11 Kategori)">
                    <span class="mr-rail-ico" style="color: #10B981;"><i class="fa-solid fa-tower-broadcast"></i></span>
                    <span class="mr-rail-label">Data Monitoring</span>
                </a>
                <button type="button" class="btn btn-xs p-1 border-0 bg-transparent text-muted mr-rail-badge me-1" onclick="document.getElementById('mrRailCatSub').classList.toggle('is-open')" title="Buka daftar 11 kategori">
                    <i class="fa-solid fa-chevron-down fs-10"></i>
                </button>
            </div>
            <div id="mrRailCatSub" class="mr-rail-submenu <?= $isMonitoringActive && $currentPage !== 'kegiatan_monitoring.php' ? 'is-open' : '' ?>">
                <?php foreach ($railCatLinks as $rc):
                    $isSubActive = ($currentPage === $rc['url']);
                ?>
                    <a href="<?= $rc['url'] ?>?year=<?= $activeAppYear ?>" class="mr-rail-subitem <?= $isSubActive ? 'is-active' : '' ?>">
                        <span class="mr-rail-subdot" style="background: var(--mr-accent, #0070E0);"></span>
                        <span class="text-truncate"><?= htmlspecialchars($rc['label']) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <a href="verification.php" class="mr-rail-item <?= $currentPage === 'verification.php' ? 'is-active' : '' ?>" title="Pelaporan dan TTE">
            <span class="mr-rail-ico" style="color: #06B6D4;"><i class="fa-solid fa-file-shield"></i></span>
            <span class="mr-rail-label">Pelaporan dan TTE</span>
        </a>

        <a href="kalender_pribadi.php?year=<?= $activeAppYear ?>" class="mr-rail-item <?= in_array($currentPage, ['kalender_pribadi.php', 'schedules.php', 'schedule_add.php']) ? 'is-active' : '' ?>" title="Kalender &amp; Agenda (Jadwal SPT Kantor, Kalender Pribadi &amp; To-Do)">
            <span class="mr-rail-ico" style="color: #84CC16;"><i class="fa-solid fa-calendar-days"></i></span>
            <span class="mr-rail-label">Kalender &amp; Agenda</span>
        </a>

        <a href="pengetahuan_pfr.php?year=<?= $activeAppYear ?>" class="mr-rail-item <?= $currentPage === 'pengetahuan_pfr.php' ? 'is-active' : '' ?>" title="Pusat Pengetahuan &amp; Regulasi PFR">
            <span class="mr-rail-ico" style="color: #14B8A6;"><i class="fa-solid fa-graduation-cap"></i></span>
            <span class="mr-rail-label">Pengetahuan PFR</span>
        </a>

        <div class="mr-rail-section">Tim &amp; Akun</div>

        <a href="diskusi_tim.php" class="mr-rail-item <?= in_array($currentPage, ['diskusi_tim.php', 'chat.php', 'users.php', 'active_officers.php']) ? 'is-active' : '' ?>" title="Diskusi Tim & Personil Balmon">
            <span class="mr-rail-ico" style="color: #EC4899;">
                <i class="fa-solid fa-comments"></i>
                <span class="mr-rail-dot"></span>
            </span>
            <span class="mr-rail-label">Diskusi Tim</span>
        </a>

        <a href="profile.php" class="mr-rail-item <?= $currentPage === 'profile.php' ? 'is-active' : '' ?>" title="Akun & Pengaturan">
            <span class="mr-rail-ico" style="color: #6366F1;"><i class="fa-solid fa-user-gear"></i></span>
            <span class="mr-rail-label">Akun Saya</span>
        </a>

        <a href="download_app.php" class="mr-rail-item <?= $currentPage === 'download_app.php' ? 'is-active' : '' ?>" title="Download Aplikasi Android (APK) &amp; PWA iPhone">
            <span class="mr-rail-ico" style="color: #10B981;"><i class="fa-solid fa-mobile-screen-button"></i></span>
            <span class="mr-rail-label">Aplikasi Mobile</span>
        </a>
    </div>

    <!-- Rail Footer Telemetry Pulse -->
    <div class="mr-rail-footer">
        <a href="verification.php" class="mr-rail-pulse-card" title="Capaian PK <?= $heroAvgPk ?>% · <?= $heroVerifiedReports ?>/<?= $heroTotalReports ?> Laporan Sah">
            <span class="mr-rail-pulse-ring"><?= round($heroAvgPk) ?>%</span>
            <div class="mr-rail-brand-text">
                <div class="fs-11.5 fw-bold" style="line-height:1.15;">PK <?= $heroPkMet ?>/<?= $heroPkTotal ?> Tercapai</div>
                <div class="fs-10 text-muted"><?= number_format($heroVerifiedReports) ?>/<?= number_format($heroTotalReports) ?> Laporan Sah</div>
            </div>
        </a>
    </div>
</nav>

<!-- Mobile Bottom Spatial Dock (< 992px) -->
<nav class="mr-mobile-dock" aria-label="Menu Cepat Mobile">
    <a href="index.php?year=<?= $activeAppYear ?>" class="<?= $currentPage === 'index.php' ? 'is-active' : '' ?>">
        <i class="fa-solid fa-house-chimney fs-15"></i><span>Hub</span>
    </a>
    <a href="capaian_kinerja.php" class="<?= in_array($currentPage, ['pk_view.php', 'capaian_kinerja.php', 'realisasi_anggaran.php']) ? 'is-active' : '' ?>">
        <i class="fa-solid fa-bullseye fs-15"></i><span>PK</span>
    </a>
    <a href="kegiatan_monitoring.php?year=<?= $activeAppYear ?>" class="<?= $isMonitoringActive ? 'is-active' : '' ?>">
        <i class="fa-solid fa-tower-broadcast fs-15"></i><span>Mon</span>
    </a>
    <a href="verification.php" class="<?= $currentPage === 'verification.php' ? 'is-active' : '' ?>">
        <i class="fa-solid fa-file-shield fs-15"></i><span>Laporan</span>
    </a>
    <a href="kalender_pribadi.php?year=<?= $activeAppYear ?>" class="<?= in_array($currentPage, ['kalender_pribadi.php', 'schedules.php', 'schedule_add.php']) ? 'is-active' : '' ?>">
        <i class="fa-solid fa-calendar-days fs-15"></i><span>Kalender</span>
    </a>
</nav>

<!-- FLOATING QUICK CHAT BUTTON (KHUSUS HP <= 767px) -->
<div class="mr-mobile-fab-wrap" id="mrMobileHubFab">
    <button type="button" class="mr-mobile-fab-btn position-relative" data-bs-toggle="offcanvas" data-bs-target="#offcanvasChat" aria-controls="offcanvasChat" aria-label="Chat Tim" title="Chat Tim">
        <i class="fa-solid fa-comment-dots text-white" style="font-size: 20px;"></i>
        <?php if (!empty($unreadCount) && (int)$unreadCount > 0): ?>
            <span class="badge rounded-pill bg-danger position-absolute top-0 start-100 translate-middle" style="font-size: 9px; padding: 2px 5px;"><?= (int)$unreadCount ?></span>
        <?php endif; ?>
    </button>
</div>

<script>
window.mrToggleRailPin = function() {
    var isPinned = document.body.classList.toggle('mr-rail-pinned');
    try { localStorage.setItem('monreport_rail_pinned', isPinned ? '1' : '0'); } catch(e) {}
    setTimeout(function() { window.dispatchEvent(new Event('resize')); }, 260);
};
window.mrToggleMobileRail = function(forceState) {
    if (typeof forceState === 'boolean') {
        document.body.classList.toggle('mr-mobile-rail-open', forceState);
    } else {
        document.body.classList.toggle('mr-mobile-rail-open');
    }
};
window.toggleSidebarSection = function() {};
</script>
