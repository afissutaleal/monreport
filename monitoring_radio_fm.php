<?php
// monitoring_radio_fm.php
// Halaman Pengukuran Radio FM - Formulir Input Data Hasil Ukur Berbasis Standar Ditjen Infrastruktur Digital Kemkomdigi
require_once __DIR__ . '/includes/auth.php';
requireAuth();
require_once __DIR__ . '/includes/category_definitions.php';
require_once __DIR__ . '/includes/modules/monitoring_year_helper.php';

$categoryId = 3; // Radio Siaran FM
$pdo = getDbConnection();
$currentUser = currentUser();
$selectedYear = monGetSelectedYear();
$availableYears = monGetAvailableYears();

// 1. Fetch category metadata
$stmtCat = $pdo->prepare("SELECT * FROM monitoring_categories WHERE id = ?");
$stmtCat->execute([$categoryId]);
$category = $stmtCat->fetch();
if (!$category) {
    die("Kategori Radio FM tidak ditemukan di sistem.");
}

$pageTitle = "Pengukuran Stasiun Radio Siaran FM";
$pageStyles = ['pages/monitoring.css', 'pages/monitoring-fm.css', 'pages/category-workspaces.css'];


// Modular Backend Data & Action Handlers
require_once __DIR__ . '/includes/modules/monitoring_fm/fm_handlers.php';

require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/nav_header.php';
require_once __DIR__ . '/includes/chatbox.php';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<div class="content-body">
    <div class="container-fluid">
        <!-- Breadcrumb & Kategori Switcher (User-Friendly Dropdown & Pills) -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <ol class="breadcrumb mb-1 fs-12">
                    <li class="breadcrumb-item"><a href="index.php?year=<?= (int)$selectedYear ?>" class="text-decoration-none text-muted"><i class="fa-solid fa-house-chimney me-1"></i> Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="kegiatan_monitoring.php?year=<?= (int)$selectedYear ?>" class="text-decoration-none text-muted">Kegiatan Monitoring</a></li>
                    <li class="breadcrumb-item active text-dark fw-bold"><?= htmlspecialchars($category['short_title'] ?: $category['name']) ?> (TA <?= (int)$selectedYear ?>)</li>
                </ol>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <?= monRenderYearToolbar($selectedYear, $availableYears) ?>
            </div>
        </div>

        <?php if ($successMsg): ?>
            <div class="alert alert-success alert-dismissible fade show fs-13 py-3 shadow-sm border-0 border-start border-4 border-success d-flex align-items-center justify-content-between mb-4">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle bg-success text-white p-2 me-3 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                        <i class="fa fa-check fs-16"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-0 text-success"><i class="fa fa-circle-check me-1"></i> Data Tersimpan</h6>
                        <div class="text-dark fs-13"><?= $successMsg ?></div>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($errorMsg): ?>
            <div class="alert alert-danger alert-dismissible fade show fs-13 py-3 shadow-sm border-0 border-start border-4 border-danger d-flex align-items-center justify-content-between mb-4">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle bg-danger text-white p-2 me-3 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                        <i class="fa fa-exclamation-triangle fs-16"></i>
                    </div>
                    <div>
                        <h6 class="fw-bold mb-0 text-danger"><i class="fa fa-circle-exclamation me-1"></i> Gagal Menyimpan</h6>
                        <div class="text-dark fs-13"><?= htmlspecialchars($errorMsg) ?></div>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php require_once __DIR__ . '/includes/modules/category_workspaces/_bento_widgets.php'; ?>

        <!-- BENTO TELEMETRY RADIO FM (SIMS + KEPATUHAN + HEATMAP + GAUGE) -->
        <?php
        $fmCompliant = 0; $fmOther = 0;
        foreach ($gisStations as $gs) {
            if (stripos($gs['status'] ?? '', 'sesuai') !== false) $fmCompliant++;
            else $fmOther++;
        }
        $fmCompPct = count($gisStations) > 0 ? round(($fmCompliant / count($gisStations)) * 100) : 0;
        ?>
        <div class="row g-3 mb-4" style="--cw-accent: #059669;">
            <div class="col-xl-3 col-md-6">
                <?= cwRenderInsightGlowCard('Database SIMS FM', count($simsFmStations) . ' stasiun Radio FM terpetakan di 7 Kab/Kota Kaltim &amp; siap auto-fill di formulir.', $fmCompPct, 'linear-gradient(135deg, #065F46 0%, #059669 55%, #34D399 100%)') ?>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="cw-bento-card">
                    <div class="cw-bento-top"><span class="cw-bento-title"><i class="fa fa-radio text-success"></i> Kepatuhan Stasiun FM</span></div>
                    <div class="row g-2.5">
                        <div class="col-6"><?= cwRenderSegmentedMeter($fmCompliant, 'Sesuai ISR', $fmCompPct, 'lime', '#059669', 6) ?></div>
                        <div class="col-6"><?= cwRenderSegmentedMeter($fmOther, 'Off Air/Catat', 100 - $fmCompPct, 'coral', '#059669', 6) ?></div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="cw-bento-card">
                    <div class="cw-bento-top"><span class="cw-bento-title"><i class="fa fa-calendar text-success"></i> Heatmap SPT FM 2026</span></div>
                    <?= cwRenderMonthlyHeatmap($reports, '#059669') ?>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="cw-bento-card">
                    <div class="cw-bento-top mb-1"><span class="cw-bento-title"><i class="fa fa-gauge-high text-success"></i> Tingkat Kepatuhan ISR</span><a href="verification.php?category_id=3" class="cw-drill-btn"><i class="fa fa-arrow-up-right-from-square"></i></a></div>
                    <?= cwRenderTickGauge($fmCompPct, '#059669', $fmCompPct . '%', "$fmCompliant/" . count($gisStations) . " Sesuai") ?>
                </div>
            </div>
        </div>

        <!-- Navigation Tabs -->
        <ul class="nav nav-pills mb-4 nav-pills-balmon gap-2" id="rfmTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link <?= empty($activeTab) || $activeTab === 'map' ? 'active' : '' ?> rounded-pill px-4 fw-bold fs-13" id="tabBtnMap" data-bs-toggle="pill" data-bs-target="#tabContentMap" type="button" role="tab">
                    <i class="fa fa-map-location-dot me-1"></i> Peta Sebaran
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link <?= $activeTab === 'list' ? 'active' : '' ?> rounded-pill px-4 fw-bold fs-13" id="tabBtnList" data-bs-toggle="pill" data-bs-target="#tabContentList" type="button" role="tab">
                    <i class="fa fa-table me-1"></i> Rekapitulasi
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link <?= $activeTab === 'form' ? 'active' : '' ?> rounded-pill px-4 fw-bold fs-13" id="tabBtnForm" data-bs-toggle="pill" data-bs-target="#tabContentForm" type="button" role="tab">
                    <i class="fa fa-file-signature me-1"></i> Formulir Pengukuran Radio FM
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link <?= $activeTab === 'draft' ? 'active' : '' ?> rounded-pill px-4 fw-bold fs-13 position-relative" id="tabBtnDraft" data-bs-toggle="pill" data-bs-target="#tabContentDraft" type="button" role="tab">
                    <i class="fa fa-file-lines me-1"></i> Draft Laporan
                    <span class="badge <?= count($draftReports) > 0 ? 'bg-warning text-dark' : 'bg-light text-muted' ?> ms-2 rounded-pill px-2" id="draftCountBadge">
                        <?= count($draftReports) ?>
                    </span>
                </button>
            </li>
        </ul>

        <div class="tab-content" id="rfmTabContent">
            <!-- TAB 1: PETA SEBARAN GIS RADIO FM -->

            <!-- TAB 1: PETA SEBARAN GIS & STATISTIK -->
            <?php require_once __DIR__ . '/includes/modules/monitoring_fm/fm_map_tab.php'; ?>

            <!-- TAB 2: FORMULIR PENGUKURAN TEKNIS (SEKSI A - J) -->
            <?php require_once __DIR__ . '/includes/modules/monitoring_fm/fm_form_tab.php'; ?>

            <!-- TAB 3 & 4: DRAFT PELAPORAN & LOG PENGUKURAN -->
            <?php require_once __DIR__ . '/includes/modules/monitoring_fm/fm_draft_list_tab.php'; ?>
        </div>
    </div>
</div>

<!-- MODALS PREVIEW & EDIT DRAFT LAPORAN -->
<?php require_once __DIR__ . '/includes/modules/monitoring_fm/fm_modals.php'; ?>

<!-- Leaflet.js Assets for GIS Map -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

<!-- Data GIS Ringan & Script Modular Monitoring FM -->
<script>
    const rfmStationsData = <?php echo json_encode($gisStations, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
    const rfmSimsCatalog = <?php echo json_encode($simsFmStations, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
    const rfmDraftIds = <?php echo json_encode(array_map('intval', array_column($draftReports, 'id'))); ?>;
</script>
<script src="assets/js/pages/monitoring-fm.js?v=<?= filemtime(__DIR__ . '/assets/js/pages/monitoring-fm.js') ?>"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
