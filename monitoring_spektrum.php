<?php
// monitoring_spektrum.php
// Halaman Khusus Kegiatan Monitoring Spektrum Frekuensi Radio (Monitoring SFR)
// Terintegrasi dengan Standar Ditjen SDPPI / Infrastruktur Digital Kemkomdigi
// Fitur: Peta Sebaran GIS, Log Pengukuran, Input Form, Draft Pelaporan, Rekap New ROL Bulanan Kab/Kota + Grafik, dan Generator Laporan Resmi (Nota Dinas, Isi Laporan, Lampiran Rekap, Lampiran SPT & Dokumentasi)

require_once __DIR__ . '/includes/auth.php';
requireAuth();
require_once __DIR__ . '/includes/category_definitions.php';
require_once __DIR__ . '/includes/modules/monitoring_year_helper.php';
require_once __DIR__ . '/includes/SpreadsheetReader.php';
require_once __DIR__ . '/includes/nota_dinas_helper.php';
require_once __DIR__ . '/includes/signature_helper.php';

$categoryId = 1; // 1 = Spektrum Frekuensi Radio (SFR)
$pdo = getDbConnection();
$currentUser = currentUser();
$selectedYear = monGetSelectedYear();
$availableYears = monGetAvailableYears();
$selectedMonth = isset($_GET['month']) && is_numeric($_GET['month']) ? max(0, min(12, (int)$_GET['month'])) : 0;
$indoMonthsList = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
];
$selectedMonthLabel = $selectedMonth > 0 ? ($indoMonthsList[$selectedMonth] ?? 'Semua Bulan') : 'Semua Bulan';

// 1. Fetch metadata kategori SFR
$stmtCat = $pdo->prepare("SELECT * FROM monitoring_categories WHERE id = ?");
$stmtCat->execute([$categoryId]);
$category = $stmtCat->fetch();
if (!$category) {
    die("Kategori Monitoring Spektrum Frekuensi Radio tidak ditemukan di sistem.");
}

$pageTitle = "Monitoring Spektrum Frekuensi Radio (SFR)";
$pageStyles = ['pages/monitoring.css', 'pages/category-workspaces.css'];

// Modular Backend Data Handlers & Ingestion
require_once __DIR__ . '/includes/modules/monitoring_sfr/sfr_handlers.php';

require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/nav_header.php';
require_once __DIR__ . '/includes/chatbox.php';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<!-- Leaflet.js Assets for Interactive GIS Map -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

<div class="content-body">
    <div class="container-fluid">
        <!-- ============================================================ -->
        <!-- STYLING KHUSUS TAMPILAN BANNER & TABS MONITORING SFR          -->
        <!-- ============================================================ -->
        <!-- Styling khusus banner & modul telah dipindahkan ke assets/css/pages/monitoring.css (Cachable) -->
        <style>
        .cat-hero-banner {
            background: <?= $activeCatGradient ?> !important;
            box-shadow: 0 12px 32px <?= $activeCatColor ?>35, 0 2px 8px rgba(0, 0, 0, 0.05) !important;
        }
        .btn-cat-white {
            color: <?= $activeCatColor ?> !important;
        }
        .sfr-nav-tabs .nav-link.active {
            background: <?= $activeCatColor ?>;
            box-shadow: 0 4px 12px <?= $activeCatColor ?>40;
        }
        .sfr-nav-tabs .nav-link.active .badge {
            background: rgba(255, 255, 255, 0.24) !important;
            color: #FFFFFF !important;
        }
        .sfr-cmd-card {
            background: var(--mr-surface, #FFFFFF);
            border: 1px solid var(--mr-border, #E5E9F2);
            border-radius: 16px;
            padding: 16px 18px;
            height: 100%;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-shadow: var(--mr-shadow, 0 4px 20px rgba(15, 23, 42, 0.045));
            transition: transform .15s ease, border-color .15s ease;
        }
        .sfr-cmd-card:hover {
            border-color: #2563EB;
        }
        .sfr-cmd-label {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: var(--mr-muted, #64748B);
        }
        .sfr-cmd-kpi {
            font-size: 24px;
            font-weight: 800;
            line-height: 1.15;
            color: var(--mr-ink, #0F172A);
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
        .sfr-cmd-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 6px 10px;
            border-radius: 10px;
            background: var(--mr-surface-inset, #F8FAFC);
            border: 1px solid var(--mr-border, #E5E9F2);
            font-size: 12px;
            color: var(--mr-ink, #0F172A);
            text-decoration: none;
            transition: background .15s ease, border-color .15s ease;
        }
        a.sfr-cmd-row:hover {
            background: rgba(37, 99, 235, 0.08);
            border-color: #2563EB;
            color: var(--mr-ink, #0F172A);
        }
        .sfr-akum-row5 {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 12px;
            margin-bottom: 1.25rem;
            transition: opacity .14s ease, transform .14s ease;
        }
        .sfr-akum-row5.is-updating {
            opacity: 0.45;
            transform: translateY(2px);
        }
        .sfr-akum-row5 .sfr-cmd-card {
            padding: 13px 14px;
        }
        .sfr-akum-row5 .sfr-cmd-kpi {
            font-size: 21px;
        }
        .sfr-akum-city-list {
            font-size: 10.5px;
            line-height: 1.42;
            color: var(--mr-muted, #64748B);
        }
        @media (max-width: 1199.98px) {
            .sfr-akum-row5 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 575.98px) {
            .sfr-akum-row5 {
                grid-template-columns: repeat(6, minmax(0, 1fr));
                gap: 6px;
                margin-bottom: 0.9rem;
            }
            .sfr-akum-row5 .sfr-cmd-card:nth-child(-n+3) {
                grid-column: span 2;
            }
            .sfr-akum-row5 .sfr-cmd-card:nth-child(4),
            .sfr-akum-row5 .sfr-cmd-card:nth-child(5) {
                grid-column: span 3;
            }
            .sfr-akum-row5 .sfr-cmd-card {
                padding: 8px 7px;
                border-radius: 12px;
            }
            .sfr-akum-row5 .sfr-cmd-kpi {
                font-size: 14px;
            }
            .sfr-akum-row5 .sfr-cmd-label {
                font-size: 9px;
                letter-spacing: 0;
            }
            #chartAkumPitaRadial {
                width: 82px !important;
                min-height: 78px !important;
            }
        }
        body[data-theme-version="dark"] .sfr-akum-city-list {
            color: #94A3B8;
        }
        body[data-theme-version="dark"] .sfr-cmd-card {
            background: var(--mr-surface, #13151B);
            border-color: var(--mr-border, #262A36);
        }
        body[data-theme-version="dark"] .sfr-akum-city-pill,
        body[data-theme-version="dark"] .sfr-akum-stat-box,
        body[data-theme-version="dark"] .sfr-cmd-row {
            background: var(--mr-surface-inset, #1A1D26);
            border-color: var(--mr-border, #262A36);
            color: var(--mr-ink, #F1F5F9);
        }
        /* Unified Modern Dropdown & Filter Controls (Monitoring SFR) */
        .sfr-select,
        select.sfr-select.form-select {
            appearance: none !important;
            -webkit-appearance: none !important;
            background-color: #FFFFFF !important;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='%231D4ED8' stroke-width='2.6' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E") !important;
            background-repeat: no-repeat !important;
            background-position: right 0.72rem center !important;
            background-size: 13px 13px !important;
            border: 1.5px solid #CBD8EE !important;
            border-radius: 10px !important;
            color: #0F172A !important;
            font-weight: 600 !important;
            font-size: 12px !important;
            padding: 0.42rem 2.1rem 0.42rem 0.78rem !important;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04) !important;
            transition: border-color .16s ease, box-shadow .16s ease, background-color .16s ease, color .16s ease !important;
            cursor: pointer;
        }
        .sfr-select.form-select-sm {
            height: 34px !important;
            line-height: 1.3 !important;
            padding: 0.3rem 2rem 0.3rem 0.72rem !important;
            font-size: 11.8px !important;
        }
        .sfr-select:hover {
            border-color: #3B82F6 !important;
            background-color: #F8FBFF !important;
        }
        .sfr-select:focus {
            border-color: #1D4ED8 !important;
            background-color: #FFFFFF !important;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.16) !important;
            outline: none !important;
        }
        .sfr-select.is-filtered {
            background-color: #EFF6FF !important;
            border-color: #2563EB !important;
            color: #1E40AF !important;
        }
        .sfr-select option {
            background-color: #FFFFFF;
            color: #334155;
            font-weight: 400;
        }
        /* Selaraskan warna teks, label, dan kotak input/select pada Formulir Monitoring SFR (A-G) */
        #sfrForm .form-label {
            color: #475569 !important;
        }
        #sfrForm .form-control,
        #sfrForm .sfr-select,
        #sfrForm select.sfr-select.form-select {
            color: #475569 !important;
            font-weight: 400 !important;
            border: 1px solid #CBD8EE !important;
            border-radius: 10px !important;
            background-color: #FFFFFF !important;
            box-shadow: none !important;
        }
        #sfrForm .form-control::placeholder {
            color: #94A3B8 !important;
        }
        #sfrForm .form-control:focus,
        #sfrForm .sfr-select:focus {
            border-color: #3B82F6 !important;
            color: #334155 !important;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.14) !important;
        }
        body[data-theme-version="dark"] #sfrForm .form-label {
            color: #CBD5E1 !important;
        }
        body[data-theme-version="dark"] #sfrForm .form-control,
        body[data-theme-version="dark"] #sfrForm .sfr-select,
        body[data-theme-version="dark"] #sfrForm select.sfr-select.form-select {
            color: #E2E8F0 !important;
            background-color: #141A29 !important;
            border-color: #2B3954 !important;
        }
        .sfr-search-group {
            border-radius: 10px;
            overflow: hidden;
            border: 1.5px solid #CBD8EE;
            background: #FFFFFF;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
            transition: border-color .16s ease, box-shadow .16s ease;
        }
        .sfr-search-group:focus-within {
            border-color: #1D4ED8;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.16);
        }
        .sfr-search-group .input-group-text,
        .sfr-search-group .form-control {
            border: none !important;
            background: transparent !important;
            box-shadow: none !important;
            height: 31px;
            font-size: 11.8px;
            color: #0F172A;
        }
        .sfr-search-group .input-group-text {
            color: #1D4ED8 !important;
            padding-right: 4px;
        }
        #dropdownMonMonth {
            background: var(--mr-surface, #FFFFFF) !important;
            border: 1px solid var(--mr-border, #E2E8F0) !important;
            color: var(--mr-ink, #1E293B) !important;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.05) !important;
        }
        #dropdownMonMonth.is-active-month,
        #dropdownMonMonth:hover,
        #dropdownMonMonth[aria-expanded="true"] {
            background: var(--mr-surface-inset, #F8FAFC) !important;
            border-color: var(--mr-border-strong, #CBD5E1) !important;
            color: var(--mr-ink, #1E293B) !important;
        }
        body[data-theme-version="dark"] .sfr-select,
        body[data-theme-version="dark"] select.sfr-select.form-select {
            background-color: #141A29 !important;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='%2360A5FA' stroke-width='2.6' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E") !important;
            border-color: #2B3954 !important;
            color: #F1F5F9 !important;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.28) !important;
        }
        body[data-theme-version="dark"] .sfr-select:hover {
            border-color: #60A5FA !important;
            background-color: #1A2236 !important;
        }
        body[data-theme-version="dark"] .sfr-select:focus {
            border-color: #3B82F6 !important;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.24) !important;
        }
        body[data-theme-version="dark"] .sfr-select.is-filtered {
            background-color: rgba(37, 99, 235, 0.22) !important;
            border-color: #60A5FA !important;
            color: #BFDBFE !important;
        }
        body[data-theme-version="dark"] .sfr-select option {
            background-color: #141A29;
            color: #F1F5F9;
        }
        body[data-theme-version="dark"] .sfr-search-group {
            background: #141A29;
            border-color: #2B3954;
        }
        body[data-theme-version="dark"] .sfr-search-group .form-control {
            color: #F1F5F9 !important;
        }
        body[data-theme-version="dark"] .sfr-search-group .input-group-text {
            color: #60A5FA !important;
        }
        body[data-theme-version="dark"] #dropdownMonMonth {
            background: var(--mr-surface, #141A29) !important;
            border-color: var(--mr-border, #262A36) !important;
            color: var(--mr-ink, #F1F5F9) !important;
        }
        body[data-theme-version="dark"] #dropdownMonMonth.is-active-month,
        body[data-theme-version="dark"] #dropdownMonMonth:hover,
        body[data-theme-version="dark"] #dropdownMonMonth[aria-expanded="true"] {
            background: var(--mr-surface-inset, #1A1D26) !important;
            border-color: var(--mr-border-strong, #334155) !important;
            color: #FFFFFF !important;
        }
        </style>

        <!-- Top Breadcrumb & Dropdown Category Switcher -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <ol class="breadcrumb mb-1 fs-12">
                    <li class="breadcrumb-item"><a href="index.php?year=<?= (int)$selectedYear ?>" class="text-decoration-none text-muted"><i class="fa-solid fa-house-chimney me-1"></i> Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="kegiatan_monitoring.php?year=<?= (int)$selectedYear ?>" class="text-decoration-none text-muted">Kegiatan Monitoring</a></li>
                    <li class="breadcrumb-item active text-dark fw-bold" id="sfrBreadcrumbPeriod">Monitoring SFR (<?= $selectedMonth > 0 ? htmlspecialchars($selectedMonthLabel . ' ' . $selectedYear) : 'TA ' . (int)$selectedYear ?>)</li>
                </ol>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <!-- Dropdown Pilih Bulan (Update 5 Kartu Capaian PK Instan Tanpa Reload Halaman) -->
                <div class="dropdown">
                    <button class="btn btn-sm dropdown-toggle rounded-pill px-3 py-1.5 fs-12 fw-semibold shadow-none <?= $selectedMonth > 0 ? 'is-active-month' : '' ?>" type="button" id="dropdownMonMonth" data-bs-toggle="dropdown" aria-expanded="false" style="background: var(--mr-surface, #ffffff); border: 1px solid var(--mr-border, #e2e8f0); color: var(--mr-ink, #0f172a);">
                        <i class="fa-regular fa-calendar me-1.5"></i>
                        <span id="dropdownMonMonthLabel"><?= $selectedMonth > 0 ? 'Bulan: ' . htmlspecialchars($selectedMonthLabel) : 'Pilih Bulan (Semua)' ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-3 p-2" id="sfrMonthDropdownMenu" aria-labelledby="dropdownMonMonth" style="min-width: 220px; max-height: 380px; overflow-y: auto;">
                        <li class="dropdown-header text-muted fs-11 text-uppercase fw-bold px-2 py-1">Filter Bulan (TA <?= (int)$selectedYear ?>):</li>
                        <li>
                            <a class="dropdown-item rounded-2 py-1.5 px-2 fs-12 d-flex align-items-center justify-content-between <?= $selectedMonth === 0 ? 'active bg-primary text-white' : '' ?>" data-month="0" href="monitoring_spektrum.php?year=<?= (int)$selectedYear ?>" onclick="return selectSfrMonth(0)">
                                <span>Semua Bulan (Jan&ndash;Des)</span>
                                <i class="fa fa-check fs-11 ms-2 sfr-month-check <?= $selectedMonth === 0 ? '' : 'd-none' ?>"></i>
                            </a>
                        </li>
                        <li><hr class="dropdown-divider my-1"></li>
                        <?php foreach ($indoMonthsList as $mNum => $mLabel):
                            $isActM = ($mNum === $selectedMonth);
                        ?>
                            <li>
                                <a class="dropdown-item rounded-2 py-1.5 px-2 fs-12 d-flex align-items-center justify-content-between <?= $isActM ? 'active bg-primary text-white' : '' ?>" data-month="<?= $mNum ?>" href="monitoring_spektrum.php?year=<?= (int)$selectedYear ?>&month=<?= $mNum ?>" onclick="return selectSfrMonth(<?= $mNum ?>)">
                                    <span><?= sprintf('%02d', $mNum) ?>. <?= htmlspecialchars($mLabel) ?></span>
                                    <i class="fa fa-check fs-11 ms-2 sfr-month-check <?= $isActM ? '' : 'd-none' ?>"></i>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Feedback Alert Messages -->
        <?php if ($successMsg): ?>
            <div class="alert alert-success alert-dismissible fade show fs-13 py-2.5 shadow-sm border-0 mb-3">
                <i class="fa fa-check-circle me-1.5"></i> <?= $successMsg ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($errorMsg): ?>
            <div class="alert alert-danger alert-dismissible fade show fs-13 py-2.5 shadow-sm border-0 mb-3">
                <i class="fa fa-circle-exclamation me-1.5"></i> <?= htmlspecialchars($errorMsg) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- CAPAIAN AKUMULATIF MONITORING SFR (DARI REKAP BULANAN PK RESMI + AUTO-REKAP ROL) -->
        <?php
        $pkCard            = $sfrPkCardData ?? [];
        $akumHasData       = (bool)($pkCard['has_data'] ?? false);
        $akumMonthName     = (string)($pkCard['month_name'] ?? 'November');
        $akumCities        = array_values(array_filter($pkCard['pk_cities'] ?? [], static function ($c) {
            return stripos((string)$c, 'berau') === false;
        }));
        $akumPkCount       = count($akumCities);
        $akumPkPct         = $akumPkCount > 0 ? min(100, (int)round(($akumPkCount / 9) * 100)) : 0;
        $akumOccCount      = (int)($pkCard['occ_count'] ?? 0);
        $akumOccPct        = (int)($pkCard['occ_pct'] ?? 0);
        $akumPitaCount     = (int)($pkCard['max_bands'] ?? 0);
        $akumIsrTotal      = (int)($pkCard['isr_total'] ?? 2186);
        $akumIsrTarget     = (int)($pkCard['isr_target'] ?? 1312);
        $akumIsrTermonitor = (int)($pkCard['isr_monitored'] ?? 0);
        $akumIsrAchCount   = (int)($pkCard['isr_ach_count'] ?? 0);
        $akumIsrVsTargetPct = (float)($pkCard['isr_vs_target_pct'] ?? 0.0);
        $akumPenggunaIdent = (int)($pkCard['iden_identified'] ?? 0);
        $akumTrendLabels   = $pkCard['trend_labels'] ?? [$akumMonthName];
        $akumTrendValues   = $pkCard['trend_values'] ?? [$akumPenggunaIdent];
        $akumPerluTl       = (int)($pkCard['perlu_tl'] ?? 0);
        $akumSudahTl       = (int)($pkCard['sudah_tl'] ?? 0);
        $akumBelumTl       = (int)($pkCard['belum_tl'] ?? 0);
        $akumDriveUrl      = 'https://drive.google.com/drive/folders/1e88BASQimkoj1Gim45gi_OuGybKV3DOo?hl=id';

        $pkBadgeCls  = $akumPkCount >= 9 ? 'bg-success-subtle text-success' : ($akumPkCount > 0 ? 'bg-primary-subtle text-primary' : 'bg-secondary-subtle text-secondary');
        $occBadgeCls = $akumOccPct >= 100 ? 'bg-success-subtle text-success' : ($akumOccPct > 0 ? 'bg-primary-subtle text-primary' : 'bg-secondary-subtle text-secondary');
        $isrBadgeCls = $akumIsrVsTargetPct >= 100 ? 'bg-success-subtle text-success' : ($akumIsrVsTargetPct > 0 ? 'bg-warning-subtle text-warning' : 'bg-secondary-subtle text-secondary');
        ?>

        <!-- 5 KARTU CAPAIAN AKUMULATIF SFR DALAM 1 BARIS -->
        <div class="sfr-akum-row5" id="sfrAkumCardsRow">
            <!-- 1) Capaian PK Obsmon Kab/Kota -->
            <div class="sfr-cmd-card">
                <div>
                    <div class="d-flex justify-content-between align-items-center gap-1 mb-1">
                        <span class="sfr-cmd-label"><i class="fa-solid fa-map-location-dot text-primary me-1"></i> 1. Kab/Kota</span>
                        <span id="akumPkBadge" class="badge rounded-pill <?= $pkBadgeCls ?> font-monospace fw-bold fs-10"><?= $akumPkCount ?>/9</span>
                    </div>
                    <div class="d-flex align-items-baseline gap-2 mb-1.5">
                        <span id="akumPkCount" class="sfr-cmd-kpi font-monospace"><?= $akumPkCount ?></span>
                        <span id="akumPkPctLabel" class="fs-11.5 fw-semibold text-muted">Tercapai (<?= $akumPkPct ?>%)</span>
                    </div>
                    <div class="progress mb-2" style="height: 5px; border-radius: 99px; background: rgba(16, 185, 129, 0.14);">
                        <div id="akumPkProgressBar" class="progress-bar <?= $akumPkCount >= 9 ? 'bg-success' : 'bg-primary' ?>" style="width: <?= $akumPkPct ?>%; border-radius: 99px; transition: width .22s ease;"></div>
                    </div>
                </div>
                <div id="akumPkCityList" class="sfr-akum-city-list">
                    <?php if (!$akumHasData): ?>
                        Belum ada rekap bulan <strong><?= htmlspecialchars($akumMonthName) ?></strong>. Unggah data ROL untuk rekap otomatis.
                    <?php elseif (empty($akumCities)): ?>
                        Belum ada Kab/Kota memenuhi target PK pada <strong><?= htmlspecialchars($akumMonthName) ?> <?= (int)$selectedYear ?></strong>.
                    <?php else:
                        $shortCities = array_map(static function ($c) {
                            $s = trim(str_ireplace(['Kabupaten ', 'Kab. ', 'Kota '], '', (string)$c));
                            $abbr = [
                                'Kutai Kartanegara' => 'Kukar',
                                'Kutai Barat' => 'Kubar',
                                'Kutai Timur' => 'Kutim',
                                'Penajam Paser Utara' => 'PPU',
                                'Mahakam Ulu' => 'Mahulu',
                            ];
                            return $abbr[$s] ?? $s;
                        }, $akumCities);
                    ?>
                        <?= htmlspecialchars(implode(', ', $shortCities)) ?>.
                        <div class="mt-1 text-muted" style="font-size: 9.5px; line-height: 1.3;">
                            <i class="fa-solid fa-circle-info text-info me-1"></i>Per Agustus 2026, Berau masuk wilayah Kaltara (SOTK baru).
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- 2) OCC Capaian 15 Pita Frekuensi Radio -->
            <div class="sfr-cmd-card">
                <div class="d-flex justify-content-between align-items-center gap-1 mb-1">
                    <span class="sfr-cmd-label"><i class="fa-solid fa-wave-square text-primary me-1"></i> 2. Pita SFR</span>
                    <span id="akumOccBadge" class="badge rounded-pill <?= $occBadgeCls ?> font-monospace fw-bold fs-10"><?= $akumOccPct ?>%</span>
                </div>
                <div id="chartAkumPitaRadial" class="mx-auto" style="width: 105px; min-height: 98px;"></div>
                <div id="akumOccSubtitle" class="text-center fs-11 text-muted lh-sm">
                    <?php if ($akumOccCount > 0): ?>
                        <strong class="text-primary font-monospace"><?= $akumPitaCount ?: 15 ?> Pita</strong> di <strong class="font-monospace"><?= min(9, $akumOccCount) ?>/9</strong> Kab/Kota
                    <?php else: ?>
                        <strong class="font-monospace">0/9</strong> Kab/Kota Termonitor (<?= htmlspecialchars($akumMonthName) ?>)
                    <?php endif; ?>
                </div>
            </div>

            <!-- 3) Realisasi ISRMon (Termonitor / Target 60% / Total ISR) -->
            <div class="sfr-cmd-card">
                <div>
                    <div class="d-flex justify-content-between align-items-center gap-1 mb-1">
                        <span class="sfr-cmd-label"><i class="fa-solid fa-tower-broadcast text-primary me-1"></i> 3. ISR Monitor</span>
                        <span id="akumIsrBadge" class="badge rounded-pill <?= $isrBadgeCls ?> font-monospace fw-bold fs-10"><?= $akumIsrVsTargetPct ?>%</span>
                    </div>
                    <div class="d-flex align-items-baseline gap-2 mb-1">
                        <span id="akumIsrTermonitor" class="sfr-cmd-kpi font-monospace text-primary"><?= number_format($akumIsrTermonitor, 0, ',', '.') ?></span>
                        <span id="akumIsrTarget" class="fs-11 fw-semibold text-muted">/ <?= number_format($akumIsrTarget, 0, ',', '.') ?> Target</span>
                    </div>
                </div>
                <div id="chartAkumIsrRealisasi" style="min-height: 84px;"></div>
                <div id="akumIsrSubtitle" class="text-muted lh-sm text-center" style="font-size: 10px;">
                    Target 60% &times; <?= number_format($akumIsrTotal, 0, ',', '.') ?> ISR
                </div>
            </div>

            <!-- 4) IDEN Pengguna Teridentifikasi (Kumulatif Bulanan) -->
            <div class="sfr-cmd-card">
                <div>
                    <div class="d-flex justify-content-between align-items-center gap-1 mb-1">
                        <span class="sfr-cmd-label"><i class="fa-solid fa-users-viewfinder text-info me-1"></i> 4. Pengguna</span>
                        <span id="akumUserMonthBadge" class="badge rounded-pill bg-info-subtle text-info fw-bold fs-10"><?= htmlspecialchars($akumMonthName) ?></span>
                    </div>
                    <div class="d-flex align-items-baseline gap-2 mb-1">
                        <span id="akumUserCount" class="sfr-cmd-kpi font-monospace text-info"><?= number_format($akumPenggunaIdent, 0, ',', '.') ?></span>
                        <span class="fs-11 fw-semibold text-muted">Teridentifikasi</span>
                    </div>
                </div>
                <div id="chartAkumPenggunaSpark" style="min-height: 68px;"></div>
                <div id="akumUserSubtitle" class="text-muted lh-sm" style="font-size: 9.5px;">
                    <?php if ($akumHasData): ?>
                        Rekap kumulatif s.d. <strong><?= htmlspecialchars($akumMonthName) ?> <?= (int)$selectedYear ?></strong>
                    <?php else: ?>
                        Data bulan <strong><?= htmlspecialchars($akumMonthName) ?></strong> belum diunggah.
                    <?php endif; ?>
                </div>
            </div>

            <!-- 5) Pengenaan Sanksi / Tindak Lanjut & Data Dukung -->
            <div class="sfr-cmd-card">
                <div>
                    <div class="d-flex justify-content-between align-items-center gap-1 mb-1">
                        <span class="sfr-cmd-label"><i id="akumSanksiIcon" class="fa-solid fa-gavel <?= $akumBelumTl > 0 ? 'text-warning' : 'text-success' ?> me-1"></i> 5. Sanksi</span>
                        <span id="akumSanksiBadge" class="badge rounded-pill <?= $akumBelumTl > 0 ? 'bg-warning-subtle text-warning' : 'bg-success-subtle text-success' ?> fw-bold fs-10">
                            <?php if ($akumPerluTl === 0): ?>
                                Nihil
                            <?php elseif ($akumBelumTl === 0): ?>
                                100% Ditangani
                            <?php else: ?>
                                <?= $akumBelumTl ?> Perlu TL
                            <?php endif; ?>
                        </span>
                    </div>
                    <div class="d-flex align-items-baseline gap-2 mb-1">
                        <span id="akumSanksiKpi" class="sfr-cmd-kpi font-monospace <?= $akumBelumTl > 0 ? 'text-warning' : 'text-success' ?>"><?= $akumPerluTl === 0 ? '0' : ($akumSudahTl . '/' . $akumPerluTl) ?></span>
                        <span id="akumSanksiKpiLabel" class="fs-11 fw-semibold text-muted"><?= $akumPerluTl === 0 ? 'Pelanggaran' : 'Ditangani' ?></span>
                    </div>
                    <p id="akumSanksiDesc" class="fs-11 text-muted mb-2 lh-sm">
                        <?php if ($akumPerluTl === 0): ?>
                            Tidak ada pelanggaran spektrum teridentifikasi pada data ROL s.d. <?= htmlspecialchars($akumMonthName) ?>.
                        <?php elseif ($akumBelumTl === 0): ?>
                            Seluruh <strong><?= $akumPerluTl ?></strong> pelanggaran pada ROL sudah ditindaklanjuti.
                        <?php else: ?>
                            Tersisa <strong><?= $akumBelumTl ?></strong> pelanggaran belum ditindaklanjuti.
                        <?php endif; ?>
                    </p>
                </div>
                <div class="d-flex flex-column gap-1.5">
                    <a href="<?= htmlspecialchars($akumDriveUrl) ?>" target="_blank" rel="noopener noreferrer" class="sfr-cmd-row justify-content-between">
                        <span class="fw-bold text-primary fs-11"><i class="fa-brands fa-google-drive me-1"></i> Data Dukung</span>
                        <i class="fa-solid fa-arrow-up-right-from-square text-primary fs-10"></i>
                    </a>
                </div>
            </div>
        </div>

        <!-- ============================================================ -->
        <!-- WORKSPACE NAVIGATION TABS                                     -->
        <!-- ============================================================ -->
        <div class="card border-0 shadow-sm rounded-3 mb-4">
            <div class="card-body p-2">
                <ul class="nav sfr-nav-tabs nav-pills" id="sfrTabs" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link <?= ($activeTab === 'map' || $activeTab === 'target-isr') ? 'active' : '' ?>" id="tab-map-btn" data-bs-toggle="pill" data-bs-target="#tab-map" type="button" role="tab">
                            <i class="fa-solid fa-map-location-dot me-md-2"></i><span class="d-none d-md-inline">Peta GIS &amp; Matriks Target</span><span class="d-md-none">GIS</span>
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link <?= ($activeTab === 'form') ? 'active' : '' ?>" id="tab-form-btn" data-bs-toggle="pill" data-bs-target="#tab-form" type="button" role="tab">
                            <i class="fa-solid fa-pen-to-square me-md-2"></i><span class="d-none d-md-inline">Input Laporan</span><span class="d-md-none">Input</span>
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link <?= ($activeTab === 'drafts') ? 'active' : '' ?>" id="tab-drafts-btn" data-bs-toggle="pill" data-bs-target="#tab-drafts" type="button" role="tab">
                            <i class="fa-solid fa-file-invoice me-md-2"></i><span class="d-none d-md-inline">Draft Laporan</span><span class="d-md-none">Draft</span>
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link <?= ($activeTab === 'newrol') ? 'active' : '' ?>" id="tab-newrol-btn" data-bs-toggle="pill" data-bs-target="#tab-newrol" type="button" role="tab">
                            <i class="fa-solid fa-file-excel me-md-2 text-success"></i><span class="d-none d-md-inline">Rekap Rol</span><span class="d-md-none">ROL</span>
                        </button>
                    </li>
                </ul>
            </div>
        </div>

        <!-- ============================================================ -->
        <!-- TAB PANES CONTENT                                            -->
        <!-- ============================================================ -->
        <div class="tab-content" id="sfrTabContent">

            <!-- TAB 1: PETA GIS & MATRIKS TARGET ISR -->
            <?php require_once __DIR__ . '/includes/modules/monitoring_sfr/sfr_map_tab.php'; ?>

            <!-- TAB 2: FORMULIR INPUT HASIL UKUR SPEKTRUM & GENERATOR RESMI -->
            <?php require_once __DIR__ . '/includes/modules/monitoring_sfr/sfr_form_tab.php'; ?>

            <!-- TAB 3 & 4: DRAFT PELAPORAN & REKAP BULANAN NEW ROL KAB/KOTA -->
            <?php require_once __DIR__ . '/includes/modules/monitoring_sfr/sfr_draft_newrol_tab.php'; ?>
        </div>
    </div>
</div>

<!-- POP-UP MODAL DETAIL & DRAFT RESMI -->
<?php require_once __DIR__ . '/includes/modules/monitoring_sfr/sfr_modals.php'; ?>


<!-- Data JS Ringan & Terpisah untuk Halaman Monitoring SFR -->
<script>
    const sfrGisData = <?= json_encode($gisStations, JSON_UNESCAPED_UNICODE) ?>;
    const sfrMapConfig = {
        year: <?= (int)$selectedYear ?>,
        month: <?= (int)$selectedMonth ?>,
        apiUrl: 'api/sfr_gis_data.php',
        simsTotal: <?= (int)($simsSummary['total'] ?? 0) ?>,
        pita15Total: <?= (int)($sfr15PitaTotalCount ?? 0) ?>,
        simsTglQuery: <?= json_encode((string)($simsSummary['tgl_query'] ?? ''), JSON_UNESCAPED_UNICODE) ?>
    };
    function selectSfrMonth(monthNum) {
        if (typeof updateSfrAkumCardsForMonth === 'function') {
            updateSfrAkumCardsForMonth(monthNum);
            return false;
        }
        return true;
    }
    const sfrPkAllMonthsData = <?= json_encode($sfrPkAllMonthsData ?? [], JSON_UNESCAPED_UNICODE) ?>;
    const sfrAkumIsrChartData = {
        target60: <?= (int)$akumIsrTarget ?>,
        termonitor: <?= (int)$akumIsrTermonitor ?>,
        total: <?= (int)$akumIsrTotal ?>
    };
    const sfrAkumPitaChartData = {
        pct: <?= (int)$akumOccPct ?>,
        occCities: <?= (int)$akumOccCount ?>,
        pitaCount: <?= (int)($akumOccCount > 0 ? ($akumPitaCount ?: 15) : 0) ?>
    };
    const sfrAkumPenggunaChartData = {
        labels: <?= json_encode($akumTrendLabels, JSON_UNESCAPED_UNICODE) ?>,
        values: <?= json_encode($akumTrendValues, JSON_UNESCAPED_UNICODE) ?>
    };
    const rolDashboardData = <?= json_encode($newRolDashboardData, JSON_UNESCAPED_UNICODE) ?>;
    const rolObsSitesData = <?= json_encode($rolObsSites ?? [], JSON_UNESCAPED_UNICODE) ?>;
    const sfrTargetIsrRows = <?= json_encode($targetIsrRows, JSON_UNESCAPED_UNICODE) ?>;
    const rolLegalitasConfig = {
        berizin: <?= (int)$legalBerizin ?>,
        clear: <?= (int)$legalClear ?>,
        off_air: <?= (int)($legalOffAir ?? $legalBelumMonitor) ?>,
        lainnya: <?= (int)($legalLainnya ?? $legalCancelled) ?>,
        belum: <?= (int)$legalBelumMonitor ?>,
        cancelled: <?= (int)$legalCancelled ?>,
        total: <?= (int)$legalTotal ?>
    };
</script>
<script src="assets/js/pages/monitoring-sfr.js?v=<?= filemtime(__DIR__ . '/assets/js/pages/monitoring-sfr.js') ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
