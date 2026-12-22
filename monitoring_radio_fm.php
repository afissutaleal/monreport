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
$pageStyles = ['pages/monitoring.css', 'pages/monitoring-fm.css', 'pages/category-workspaces.css', 'pages/monitoring-workspace.css'];


// Modular Backend Data & Action Handlers
require_once __DIR__ . '/includes/modules/monitoring_fm/fm_handlers.php';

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

        <?php
        require_once __DIR__ . '/includes/modules/category_workspaces/_bento_widgets.php';
        require_once __DIR__ . '/includes/modules/category_workspaces/_sfr_style_tabs.php';
        $accent = '#059669';
        $countStationsInReports = static function (array $list): int {
            $sum = 0;
            foreach ($list as $rep) {
                $td = json_decode($rep['technical_data'] ?? '{}', true) ?: [];
                $cnt = count($td['stations'] ?? (!empty($td['station']) ? [$td['station']] : []));
                $sum += ($cnt > 0 ? $cnt : 1);
            }
            return $sum;
        };
        $realizedCount = $countStationsInReports($reports);
        $verifiedCount = $countStationsInReports(array_filter($reports, static fn($r) => ($r['status'] ?? '') === 'verified'));
        $submittedCount = $countStationsInReports(array_filter($reports, static fn($r) => in_array($r['status'] ?? '', ['submitted', 'verified_katim'], true)));
        $targetAnnual = (int)($category['target_annual'] ?? 0);
        $pct = $targetAnnual > 0 ? min(100, round(($realizedCount / $targetAnnual) * 100, 1)) : 0;
        $cwPrep = cwSfrPrepareData($pdo, (int)$categoryId, (int)$selectedYear, $reports);
        $draftStationCount = $countStationsInReports($cwPrep['draftReports']);
        $tabMap = ['map' => 'overview', 'list' => 'rekap', 'draft' => 'drafts', 'overview' => 'overview', 'form' => 'form', 'drafts' => 'drafts', 'rekap' => 'rekap'];
        $cwActTab = $tabMap[$activeTab ?? ''] ?? 'overview';

        echo cwRenderSfrTopKpis((int)$categoryId, $accent, $category, $realizedCount, $verifiedCount, $submittedCount, $draftStationCount, $targetAnnual, $pct);
        echo cwRenderSfrTabNav($cwActTab, $accent, count($cwPrep['draftReports']), $realizedCount, (int)$categoryId);
        ?>

        <div class="tab-content mws-root" id="cwTabContent" style="--mws-accent: <?= $accent ?>; --mws-accent-soft: <?= $accent ?>1f;">
            <!-- TAB 1: PETA SEBARAN GIS RADIO FM & SIMS SDPPI -->
            <?php require_once __DIR__ . '/includes/modules/monitoring_fm/fm_map_tab.php'; ?>

            <!-- TAB 2: FORMULIR PENGUKURAN RADIO FM (FORM TETAP ASLI RADIO FM) -->
            <?php require_once __DIR__ . '/includes/modules/monitoring_fm/fm_form_tab.php'; ?>

            <!-- TAB 3: DRAFT & LAPORAN RESMI -->
            <?= cwRenderSfrDraftTab($cwActTab, $accent, $category, $cwPrep['draftReports'], $cwPrep['officialReports'], (int)$selectedYear) ?>

            <!-- TAB 4: REKAPITULASI 72 KOLOM FORMAT UPLOAD APSTARD -->
            <?php require_once __DIR__ . '/includes/modules/monitoring_fm/fm_rekap_apstard_tab.php'; ?>
        </div>
        <script>
        if (typeof window.showTab !== 'function') {
            window.showTab = function(name) {
                const map = { map: '#cwTabOverview', overview: '#cwTabOverview', form: '#cwTabForm', draft: '#cwTabDrafts', drafts: '#cwTabDrafts', list: '#cwTabRekap', listTab: '#cwTabRekap', rekap: '#cwTabRekap' };
                const sel = map[name] || '#cwTabOverview';
                const btn = document.querySelector('[data-bs-target="' + sel + '"]');
                if (btn && window.bootstrap) { bootstrap.Tab.getOrCreateInstance(btn).show(); }
            };
        }
        </script>
    </div>
</div>

<!-- MODALS PREVIEW & EDIT DRAFT LAPORAN -->
<?php require_once __DIR__ . '/includes/modules/monitoring_fm/fm_modals.php'; ?>

<!-- Data GIS Ringan & Script Modular Monitoring FM -->
<script>
    const rfmStationsData = <?php echo json_encode($gisStations, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
    const rfmSimsCatalog = <?php echo json_encode($simsFmStations, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
    const rfmDraftIds = <?php echo json_encode(array_map('intval', array_column($draftReports, 'id'))); ?>;
</script>
<script src="assets/js/pages/monitoring-fm.js?v=<?= filemtime(__DIR__ . '/assets/js/pages/monitoring-fm.js') ?>"></script>
<script>
    window.showTab = function(name) {
        const map = { map: '#cwTabOverview', overview: '#cwTabOverview', form: '#cwTabForm', formTab: '#cwTabForm', draft: '#cwTabDrafts', drafts: '#cwTabDrafts', list: '#cwTabRekap', listTab: '#cwTabRekap', rekap: '#cwTabRekap' };
        const sel = map[name] || '#cwTabOverview';
        const btn = document.querySelector('[data-bs-target="' + sel + '"]');
        if (btn && window.bootstrap) { bootstrap.Tab.getOrCreateInstance(btn).show(); }
    };
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
