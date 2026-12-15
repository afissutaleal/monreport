<?php
// category_view.php
// Reusable template for the 9 monitoring category pages
require_once __DIR__ . '/includes/auth.php';
requireAuth();
require_once __DIR__ . '/includes/category_definitions.php';
require_once __DIR__ . '/includes/modules/monitoring_year_helper.php';

if (!isset($categoryId) || empty($categoryId)) {
    header("Location: index.php");
    exit;
}

$pdo = getDbConnection();
$currentUser = currentUser();
$selectedYear = monGetSelectedYear();
$availableYears = monGetAvailableYears();

// Fetch category details
$stmtCat = $pdo->prepare("SELECT * FROM monitoring_categories WHERE id = ?");
$stmtCat->execute([$categoryId]);
$category = $stmtCat->fetch();

if (!$category) {
    die("Kategori monitoring tidak ditemukan.");
}

$pageTitle = $category['short_title'];
$pageStyles = ['pages/monitoring.css', 'pages/category-workspaces.css', 'pages/monitoring-workspace.css'];
$technicalFields = getCategoryTechnicalFields($categoryId);

// Handle form submission for new report in this category
$successMsg = '';
$errorMsg = '';
$activeTab = trim((string)($_GET['tab'] ?? ''));

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload_smart_apt' && (int)$categoryId === 6) {
    require_once __DIR__ . '/includes/modules/monitoring_smart/smart_apt_helper.php';
    $activeTab = 'rekap';
    $scope = ($_POST['smart_scope'] ?? 'mon_apt') === 'kepatuhan_apt' ? 'kepatuhan_apt' : 'mon_apt';
    if (!isset($_FILES['smart_file']) || ($_FILES['smart_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $errorMsg = 'Pilih file CSV atau XLSX hasil ekspor Aplikasi SMART terlebih dahulu.';
    } else {
        $origName = (string)($_FILES['smart_file']['name'] ?? 'smart.csv');
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!in_array($ext, ['csv', 'xlsx'], true)) {
            $errorMsg = 'Format file tidak didukung. Gunakan file .csv atau .xlsx dari Aplikasi SMART.';
        } else {
            try {
                $cnt = smartAptImportFile($pdo, (string)$_FILES['smart_file']['tmp_name'], $ext, (int)$selectedYear, $scope, $origName);
                if ($cnt > 0) {
                    $successMsg = 'Berhasil mengimpor ' . number_format($cnt, 0, ',', '.') . ' baris data SMART dari ' . $origName . ' (TA ' . (int)$selectedYear . ').';
                } else {
                    $errorMsg = 'Tidak ada baris valid yang ditemukan di file ' . $origName . '.';
                }
            } catch (Throwable $e) {
                $errorMsg = 'Gagal memproses file SMART: ' . $e->getMessage();
            }
        }
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload_tvd_newrol' && (int)$categoryId === 4) {
    require_once __DIR__ . '/includes/modules/monitoring_tvd/tvd_helper.php';
    $activeTab = 'rekap';
    if (!isset($_FILES['tvd_file']) || ($_FILES['tvd_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $errorMsg = 'Pilih file CSV atau XLSX hasil ekspor New ROL TV Digital terlebih dahulu.';
    } else {
        $origName = (string)($_FILES['tvd_file']['name'] ?? 'upload.xlsx');
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!in_array($ext, ['csv', 'xlsx'], true)) {
            $errorMsg = 'Format file tidak didukung. Gunakan file .csv atau .xlsx dari New ROL.';
        } else {
            try {
                $cnt = tvdImportNewRolFile($pdo, (string)$_FILES['tvd_file']['tmp_name'], $ext, (int)$selectedYear, $origName);
                if ($cnt > 0) {
                    $successMsg = 'Berhasil mengimpor ' . $cnt . ' baris pengukuran TV Digital dari ' . $origName . ' (TA ' . (int)$selectedYear . ').';
                } else {
                    $errorMsg = 'Tidak ada baris pengukuran valid yang ditemukan di file ' . $origName . '.';
                }
            } catch (Throwable $e) {
                $errorMsg = 'Gagal memproses file New ROL: ' . $e->getMessage();
            }
        }
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_draft') {
    $delId = (int)($_POST['report_id'] ?? 0);
    if ($delId > 0) {
        $stmtDel = $pdo->prepare("DELETE FROM monitoring_reports WHERE id = ? AND category_id = ? AND status = 'draft'");
        $stmtDel->execute([$delId, $categoryId]);
        if ($stmtDel->rowCount() > 0) {
            $successMsg = "Draft laporan berhasil dihapus dari sistem.";
            $activeTab = 'drafts';
        } else {
            $errorMsg = "Gagal menghapus draft. Pastikan laporan masih berstatus draft.";
            $activeTab = 'drafts';
        }
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_report') {
    $title = trim($_POST['title'] ?? '');
    $targetName = trim($_POST['target_name'] ?? '');
    $frequency = trim($_POST['frequency'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $lat = (float)($_POST['latitude'] ?? -0.502106);
    $lng = (float)($_POST['longitude'] ?? 117.153709);
    $dateMonitored = $_POST['date_monitored'] ?? date('Y-m-d');
    $status = 'draft'; // Selalu simpan sebagai Draft terlebih dahulu; submit resmi lewat 1 pintu (report_detail.php)

    // Technical data from dynamic fields
    $techData = [];
    foreach ($technicalFields as $field) {
        $fieldName = $field['name'];
        if (isset($_POST[$fieldName])) {
            $techData[$fieldName] = $_POST[$fieldName];
        }
    }

    // Optional SPT & Inspection Metadata (e.g. from Microwavelink Input Laporan tab)
    $sptNumber = trim((string)($_POST['spt_number'] ?? ''));
    $sptDate = trim((string)($_POST['spt_date'] ?? ''));
    $teamLeader = trim((string)($_POST['team_leader'] ?? ''));
    $teamMembers = trim((string)($_POST['team_members'] ?? ''));
    $siteCategory = trim((string)($_POST['site_category'] ?? ''));
    $inspectionNotes = trim((string)($_POST['inspection_notes'] ?? ''));
    if ($sptNumber !== '' || $sptDate !== '' || $teamLeader !== '' || $teamMembers !== '') {
        $techData['spt_data'] = array_filter([
            'spt_number' => $sptNumber,
            'spt_date'   => $sptDate,
            'start_date' => $dateMonitored,
            'leader'     => $teamLeader,
            'members'    => $teamMembers,
        ], fn($v) => $v !== '');
    }
    if ($siteCategory !== '') {
        $techData['site_category'] = $siteCategory;
    }
    if ($inspectionNotes !== '') {
        $techData['inspection_notes'] = $inspectionNotes;
    }

    if (empty($title) || empty($targetName) || empty($location)) {
        $errorMsg = "Judul, Target/Stasiun, dan Lokasi wajib diisi.";
        if (!empty($_POST['from_tab'])) $activeTab = trim((string)$_POST['from_tab']);
    } else {
        // Generate code
        $prefixMap = [
            1 => 'SPF', 2 => 'MWL', 3 => 'RFM', 4 => 'TVD',
            5 => 'HFR', 6 => 'APT', 7 => 'PSF', 8 => 'PAT', 9 => 'TGS',
            10 => 'GGN', 11 => 'QOS'
        ];
        $prefix = 'MON-' . ($prefixMap[$categoryId] ?? 'GEN') . '-' . date('Y');
        $stmtSeq = $pdo->prepare("SELECT COUNT(*) FROM monitoring_reports WHERE report_code LIKE ?");
        $stmtSeq->execute([$prefix . '%']);
        $seq = (int)$stmtSeq->fetchColumn() + 1;
        $reportCode = sprintf("%s-%03d", $prefix, $seq);

        try {
            $stmtIns = $pdo->prepare("
                INSERT INTO monitoring_reports (
                    report_code, category_id, title, user_id, target_name, frequency,
                    location, latitude, longitude, date_monitored, status, technical_data
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmtIns->execute([
                $reportCode, $categoryId, $title, $currentUser['id'], $targetName, $frequency,
                $location, $lat, $lng, $dateMonitored, $status, json_encode($techData, JSON_UNESCAPED_UNICODE)
            ]);
            $newDraftId = (int)$pdo->lastInsertId();
            $activeTab = 'drafts';
            $successMsg = "Draft laporan berhasil disimpan dengan kode <strong>$reportCode</strong>. "
                        . "<a href='report_detail.php?id={$newDraftId}' class='btn btn-xs btn-success rounded-pill ms-2 fw-bold'><i class='fa fa-clipboard-check me-1'></i> Cek Berkas &amp; Submit</a> "
                        . "<a href='verification.php?status=draft' class='btn btn-xs btn-outline-primary rounded-pill ms-1 fw-semibold'>Lihat Draft Saya</a>";
        } catch (Exception $e) {
            $errorMsg = "Gagal menyimpan data: " . $e->getMessage();
            if (!empty($_POST['from_tab'])) $activeTab = trim((string)$_POST['from_tab']);
        }
    }
}

// Fetch stats for this category (filtered by selected year)
$stmtStats = $pdo->prepare("
    SELECT 
        COUNT(*) as total_count,
        SUM(CASE WHEN status = 'verified' THEN 1 ELSE 0 END) as verified_count,
        SUM(CASE WHEN status = 'submitted' THEN 1 ELSE 0 END) as submitted_count,
        SUM(CASE WHEN status = 'revision' THEN 1 ELSE 0 END) as revision_count
    FROM monitoring_reports
    WHERE category_id = ? AND " . sqlYear('date_monitored') . " = ?
");
$stmtStats->execute([$categoryId, (string)$selectedYear]);
$stat = $stmtStats->fetch();

$realizedCount = (int)$stat['total_count'];
$verifiedCount = (int)$stat['verified_count'];
$submittedCount = (int)$stat['submitted_count'];
$revisionCount = (int)$stat['revision_count'];
$targetAnnual = (int)$category['target_annual'];
$pct = $targetAnnual > 0 ? min(100, round(($realizedCount / $targetAnnual) * 100, 1)) : 0;

// Fetch reports in this category (filtered by selected year)
$stmtReports = $pdo->prepare("
    SELECT r.*, u.name as officer_name, u.avatar as officer_avatar, v.name as verifier_name
    FROM monitoring_reports r
    JOIN users u ON r.user_id = u.id
    LEFT JOIN users v ON r.verified_by = v.id
    WHERE r.category_id = ? AND " . sqlYear('r.date_monitored') . " = ?
    ORDER BY r.date_monitored DESC, r.id DESC
");
$stmtReports->execute([$categoryId, (string)$selectedYear]);
$reports = $stmtReports->fetchAll();

// 11 Warna Aksen & Gradien Selaras dengan Halaman Ikhtisar Utama
$catShortNames = [
    1  => 'SFR',
    2  => 'Microwavelink',
    3  => 'Radio FM',
    4  => 'TV Digital',
    5  => 'HF',
    6  => 'Perangkat APT',
    7  => 'Tertib SFR',
    8  => 'Tertib APT',
    9  => 'Penugasan',
    10 => 'Gangguan',
    11 => 'QoS',
];

$catColorById = [
    1  => '#1D4ED8', // Royal Blue (Monitoring SFR)
    2  => '#EA580C', // Vibrant Orange (Inspeksi Microwavelink)
    3  => '#059669', // Emerald Green (Stasiun Radio FM)
    4  => '#7C3AED', // Deep Violet / Purple (Stasiun TV Digital)
    5  => '#D97706', // Amber Gold (Monitoring HF)
    6  => '#0891B2', // Crisp Cyan (Monitoring APT)
    7  => '#DC2626', // Crimson Red (Penertiban SFR)
    8  => '#0D9488', // Dark Teal (Penertiban APT)
    9  => '#DB2777', // Fuchsia / Magenta Pink (Monitoring Lainnya)
    10 => '#475569', // Dark Slate / Charcoal (Penanganan Gangguan)
    11 => '#4F46E5', // Electric Indigo (Pengukuran QoS)
];

$catGradients = [
    1  => 'linear-gradient(135deg, #1E40AF 0%, #2563EB 55%, #1D4ED8 100%)', // SFR: Royal Blue
    2  => 'linear-gradient(135deg, #C2410C 0%, #EA580C 55%, #F97316 100%)', // Microwavelink: Vibrant Orange
    3  => 'linear-gradient(135deg, #065F46 0%, #059669 55%, #10B981 100%)', // Radio FM: Emerald
    4  => 'linear-gradient(135deg, #5B21B6 0%, #7C3AED 55%, #8B5CF6 100%)', // TV Digital: Deep Violet
    5  => 'linear-gradient(135deg, #92400E 0%, #D97706 55%, #F59E0B 100%)', // HF: Amber Gold
    6  => 'linear-gradient(135deg, #0E7490 0%, #0891B2 55%, #06B6D4 100%)', // Perangkat APT: Cyan
    7  => 'linear-gradient(135deg, #991B1B 0%, #DC2626 55%, #EF4444 100%)', // Tertib SFR: Crimson Red
    8  => 'linear-gradient(135deg, #115E59 0%, #0D9488 55%, #14B8A6 100%)', // Tertib APT: Dark Teal
    9  => 'linear-gradient(135deg, #9D174D 0%, #DB2777 55%, #F43F5E 100%)', // Penugasan: Fuchsia
    10 => 'linear-gradient(135deg, #0F172A 0%, #1E293B 55%, #334155 100%)', // Gangguan: Dark Slate
    11 => 'linear-gradient(135deg, #312E81 0%, #4338CA 55%, #4F46E5 100%)', // QoS: Indigo
];

$activeCatColor = $catColorById[$categoryId] ?? '#1D4ED8';
$activeCatGradient = $catGradients[$categoryId] ?? 'linear-gradient(135deg, #1E40AF 0%, #2563EB 55%, #1D4ED8 100%)';

require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/nav_header.php';
require_once __DIR__ . '/includes/chatbox.php';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<div class="content-body">
    <div class="container-fluid">
        <!-- ============================================================ -->
        <!-- STYLING KHUSUS TAMPILAN BANNER KATEGORI MONITORING & UI/UX   -->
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
        </style>

        <!-- Header Navigasi Kegiatan Monitoring (Dropdown & Pills User-Friendly) -->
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
            <div class="alert alert-success alert-dismissible fade show fs-13 py-2">
                <i class="fa fa-check-circle me-1"></i> <?= $successMsg ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($errorMsg): ?>
            <div class="alert alert-danger alert-dismissible fade show fs-13 py-2">
                <i class="fa fa-circle-exclamation me-1"></i> <?= htmlspecialchars($errorMsg) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php
        $workspacePartial = __DIR__ . '/includes/modules/category_workspaces/cat_' . (int)$categoryId . '.php';
        if (file_exists($workspacePartial)):
            require $workspacePartial;
        else:
        ?>
        <!-- Category Banner with KPI (Executive Colored Identity) -->
        <div class="row mb-4 pb-1">
            <div class="col-12">
                <div class="cat-hero-banner mb-0">
                    <!-- Concentric Circles Watermark SVG -->
                    <div class="cat-watermark-ripples position-absolute end-0 top-0 h-100 pointer-events-none d-none d-md-block" style="width: 340px; overflow: hidden; z-index: 1;">
                        <svg viewBox="0 0 320 240" fill="none" xmlns="http://www.w3.org/2000/svg" style="position: absolute; right: -40px; top: -30px; width: 340px; height: 340px; opacity: 0.16;">
                            <circle cx="170" cy="120" r="45" stroke="#FFFFFF" stroke-width="18"/>
                            <circle cx="170" cy="120" r="95" stroke="#FFFFFF" stroke-width="18"/>
                            <circle cx="170" cy="120" r="145" stroke="#FFFFFF" stroke-width="18"/>
                            <circle cx="170" cy="120" r="195" stroke="#FFFFFF" stroke-width="18"/>
                        </svg>
                    </div>

                    <div class="row align-items-center g-4 position-relative" style="z-index: 2;">
                        <!-- Kolom Kiri: Informasi Kategori & Tombol Aksi -->
                        <div class="col-lg-7 col-xl-8">
                            <!-- Badges Row: Terletak rapi di baris teratas (X = 0) -->
                            <div class="d-flex align-items-center gap-2 flex-wrap mb-2">
                                <span class="cat-pill-dark">
                                    <i class="material-symbols-outlined fs-13 align-middle me-1 text-warning">star</i>
                                    Kategori #<?= $category['id'] ?>
                                </span>

                                <?php 
                                $catAppInfo = function_exists('getAppForCategory') ? getAppForCategory($category['id']) : null;
                                if ($catAppInfo): 
                                ?>
                                    <a href="<?= htmlspecialchars($catAppInfo['url']) ?>" 
                                       target="_blank" 
                                       rel="noopener noreferrer" 
                                       class="cat-pill-app" 
                                       title="Buka <?= htmlspecialchars($catAppInfo['name']) ?> (Tab Baru)">
                                        <i class="material-symbols-outlined fs-13 align-middle me-1 text-primary">verified</i>
                                        <span>Aplikasi: <?= htmlspecialchars($catAppInfo['badge']) ?></span>
                                        <i class="fa-solid fa-arrow-up-right-from-square fs-10 ms-1 opacity-75"></i>
                                    </a>
                                <?php endif; ?>
                            </div>

                            <!-- Judul Utama Berdampingan Rapi dengan Icon Box -->
                            <div class="d-flex align-items-center gap-2.5 mb-2">
                                <div class="cat-icon-box flex-shrink-0">
                                    <i class="material-symbols-outlined" style="font-size: 24px;"><?= htmlspecialchars($category['material_icon'] ?? getCategoryMaterialIcon($category['id'])) ?></i>
                                </div>
                                <h2 class="cat-banner-title mb-0">
                                    <?= htmlspecialchars($category['name']) ?>
                                </h2>
                            </div>

                            <!-- Deskripsi Kategori -->
                            <p class="cat-banner-desc mb-3">
                                <?= htmlspecialchars($category['description']) ?>
                            </p>

                            <!-- Tombol Aksi Terpadu (Presisi, Selaras & Berjarak Proporsional dari Bawah) -->
                            <div class="d-flex flex-wrap align-items-center gap-2 pt-1 mb-0">
                                <button type="button" class="btn-cat-btn btn-cat-white" data-bs-toggle="modal" data-bs-target="#addReportModal">
                                    <i class="fa-solid fa-circle-plus fs-13"></i>
                                    <span>Input Data Hasil Monitoring</span>
                                </button>
                                <a href="export.php?category_id=<?= $categoryId ?>" class="btn-cat-btn btn-cat-glass">
                                    <i class="fa-solid fa-print fs-13"></i>
                                    <span>Cetak / Ekspor</span>
                                </a>
                                <?php if ((int)$categoryId === 2): ?>
                                    <a href="pk_view.php?code=PK.2" class="btn-cat-btn btn-cat-glass">
                                        <i class="fa-solid fa-chart-pie fs-13"></i>
                                        <span>Dashboard Pemeriksaan Stasiun (PK.2)</span>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Kolom Kanan: Floating White Card (Target & Realisasi Kompak & Rapi) -->
                        <div class="col-lg-5 col-xl-4 mt-3 mt-lg-0 d-flex justify-content-lg-end align-items-center">
                            <div class="cat-white-card">
                                <div class="cat-score-title">
                                    TARGET CAPAIAN TAHUNAN (<?= date('Y') ?>)
                                </div>
                                <div class="d-flex align-items-baseline justify-content-center gap-1.5 my-1.5">
                                    <span class="cat-score-number" style="color: <?= $activeCatColor ?> !important;">
                                        <?= $realizedCount ?>
                                    </span>
                                    <span class="cat-score-denom">
                                        / <?= $targetAnnual ?> <small class="text-muted fs-11 fw-bold"><?= htmlspecialchars($category['unit']) ?></small>
                                    </span>
                                    <span class="badge rounded-pill fw-bold fs-11 px-2.5 py-0.5 ms-1" style="background: <?= $activeCatColor ?>15; color: <?= $activeCatColor ?>; border: 1px solid <?= $activeCatColor ?>30;">
                                        <?= $pct ?>%
                                    </span>
                                </div>

                                <div class="progress my-2" style="height: 6px; background: #EEF2F6; border-radius: 99px; overflow: hidden;">
                                    <div class="progress-bar rounded-pill" role="progressbar" 
                                         style="width: <?= min(100, max(4, (float)$pct)) ?>%; background: <?= $activeCatGradient ?>;" 
                                         aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>

                                <!-- Micro-Stats Grid yang Bersih & Presisi -->
                                <div class="row g-0 pt-2 mt-1.5 border-top" style="border-top-color: #F1F5F9 !important;">
                                    <div class="col-4 text-center px-1">
                                        <span class="fs-10 text-muted d-block fw-bold text-uppercase" style="letter-spacing: 0.04em;">Disetujui</span>
                                        <span class="fs-13 fw-bold text-success d-inline-flex align-items-center mt-0.5">
                                            <i class="fa-solid fa-circle-check fs-11 me-1 text-success"></i><?= $verifiedCount ?>
                                        </span>
                                    </div>
                                    <div class="col-4 text-center px-1 border-start border-end" style="border-color: #E2E8F0 !important;">
                                        <span class="fs-10 text-muted d-block fw-bold text-uppercase" style="letter-spacing: 0.04em;">Antrian</span>
                                        <span class="fs-13 fw-bold text-warning d-inline-flex align-items-center mt-0.5">
                                            <i class="fa-solid fa-clock fs-11 me-1 text-warning"></i><?= $submittedCount ?>
                                        </span>
                                    </div>
                                    <div class="col-4 text-center px-1">
                                        <span class="fs-10 text-muted d-block fw-bold text-uppercase" style="letter-spacing: 0.04em;">Revisi</span>
                                        <span class="fs-13 fw-bold text-danger d-inline-flex align-items-center mt-0.5">
                                            <i class="fa-solid fa-rotate-left fs-11 me-1 text-danger"></i><?= $revisionCount ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Output Data Table -->
        <div class="row">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header border-0 pb-0 d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <h5 class="fw-bold mb-0 text-truncate fs-15">Data Output & Rekapitulasi Hasil Monitoring</h5>
                            <small class="text-muted fs-11">Hasil pengukuran teknis spesifik <?= htmlspecialchars($category['short_title']) ?></small>
                        </div>
                        <span class="badge bg-light text-muted border px-2.5 py-1.5 fs-11 rounded-pill text-nowrap"><?= count($reports) ?> Data Tersimpan</span>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle table-nowrap data-table-balmon mb-0">
                                <thead class="fs-11 text-uppercase text-muted" style="background: #F8FAFC;">
                                    <tr>
                                        <th class="ps-3 py-2.5">Kode Laporan</th>
                                        <th class="py-2.5">Target / Stasiun</th>
                                        <th class="py-2.5">Frekuensi / Band</th>
                                        <th class="py-2.5">Lokasi Pelaksanaan</th>
                                        <th class="py-2.5">Parameter Teknis Spesifik</th>
                                        <th class="py-2.5">Petugas</th>
                                        <th class="py-2.5">Status</th>
                                        <th class="text-center pe-3 py-2.5">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="fs-13">
                                    <?php foreach ($reports as $rep): 
                                        $tech = json_decode($rep['technical_data'], true) ?? [];
                                    ?>
                                        <tr>
                                            <td class="ps-3 py-2.5">
                                                <strong class="text-primary font-monospace text-nowrap fs-12"><?= htmlspecialchars($rep['report_code']) ?></strong>
                                                <small class="text-muted d-block text-nowrap fs-11"><?= date('d M Y', strtotime($rep['date_monitored'])) ?></small>
                                            </td>
                                            <td class="py-2.5">
                                                <div class="fw-bold truncate-md fs-13" title="<?= htmlspecialchars($rep['target_name']) ?>"><?= htmlspecialchars($rep['target_name']) ?></div>
                                                <div class="text-muted fs-11 truncate-md" title="<?= htmlspecialchars($rep['title']) ?>"><?= htmlspecialchars($rep['title']) ?></div>
                                            </td>
                                            <td class="py-2.5">
                                                <span class="badge rounded-pill bg-light text-dark border fs-11 text-nowrap px-2.5 py-1"><i class="fa fa-wave-square me-1 text-primary"></i><?= htmlspecialchars($rep['frequency'] ?: '-') ?></span>
                                            </td>
                                            <td class="py-2.5">
                                                <div class="truncate-sm fs-12" title="<?= htmlspecialchars($rep['location']) ?>">
                                                    <i class="fa fa-map-marker-alt text-danger me-1"></i><?= htmlspecialchars($rep['location']) ?>
                                                </div>
                                            </td>
                                            <td class="py-2.5">
                                                <div class="fs-11 truncate-lg" title="<?php
                                                    $paramTxt = [];
                                                    foreach ($technicalFields as $tf) {
                                                        if (!empty($tech[$tf['name']])) $paramTxt[] = "{$tf['label']}: {$tech[$tf['name']]}";
                                                    }
                                                    echo htmlspecialchars(implode(' | ', $paramTxt));
                                                ?>">
                                                    <?php 
                                                    $paramPills = [];
                                                    foreach ($technicalFields as $tf) {
                                                        if (!empty($tech[$tf['name']])) {
                                                             $paramPills[] = "<span class='badge bg-light text-dark border me-1 text-nowrap'><strong>{$tf['label']}:</strong> " . htmlspecialchars($tech[$tf['name']]) . "</span>";
                                                        }
                                                    }
                                                    echo !empty($paramPills) ? implode('', array_slice($paramPills, 0, 2)) : '<span class="text-muted">-</span>';
                                                    ?>
                                                </div>
                                            </td>
                                            <td class="py-2.5">
                                                <div class="d-flex align-items-center text-nowrap">
                                                    <img src="<?= htmlspecialchars($rep['officer_avatar'] ?: 'assets/images/avatar/1.jpg') ?>" class="rounded-circle me-1 flex-shrink-0" width="24" height="24">
                                                    <span class="fs-12 truncate-sm" title="<?= htmlspecialchars($rep['officer_name']) ?>"><?= htmlspecialchars($rep['officer_name']) ?></span>
                                                </div>
                                            </td>
                                            <td class="py-2.5">
                                                <?php if ($rep['status'] === 'verified'): ?>
                                                    <span class="badge rounded-pill bg-success bg-opacity-10 text-success border border-success border-opacity-20 fs-11 px-2.5 py-1 fw-semibold text-nowrap"><i class="fa-solid fa-circle-check me-1"></i> Terverifikasi</span>
                                                <?php elseif ($rep['status'] === 'verified_katim'): ?>
                                                    <span class="badge rounded-pill bg-info bg-opacity-10 text-info border border-info border-opacity-25 fs-11 px-2.5 py-1 fw-semibold text-nowrap"><i class="fa-solid fa-stamp me-1"></i> Tunggu Kabalmon</span>
                                                <?php elseif ($rep['status'] === 'submitted'): ?>
                                                    <span class="badge rounded-pill bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 fs-11 px-2.5 py-1 fw-semibold text-nowrap"><i class="fa-solid fa-clock me-1"></i> Tunggu Katim</span>
                                                <?php elseif ($rep['status'] === 'revision'): ?>
                                                    <span class="badge rounded-pill bg-danger bg-opacity-10 text-danger border border-danger border-opacity-20 fs-11 px-2.5 py-1 fw-semibold text-nowrap"><i class="fa-solid fa-rotate-left me-1"></i> Revisi</span>
                                                <?php elseif ($rep['status'] === 'draft'): ?>
                                                    <span class="badge rounded-pill fs-11 px-2.5 py-1 fw-semibold text-nowrap" style="background:rgba(124,58,237,.12); color:#7C3AED;"><i class="fa-solid fa-file-pen me-1"></i> Draft</span>
                                                <?php else: ?>
                                                    <span class="badge rounded-pill bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-20 fs-11 px-2.5 py-1 fw-semibold text-nowrap"><?= strtoupper($rep['status']) ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center text-nowrap pe-3 py-2.5">
                                                <?php if ($rep['status'] === 'draft'): ?>
                                                    <a href="report_detail.php?id=<?= $rep['id'] ?>" class="btn btn-success btn-xs rounded-pill px-2.5 fw-bold" title="Periksa Kelengkapan Berkas &amp; Submit ke Katim">
                                                        <i class="fa fa-clipboard-check me-1"></i> Cek &amp; Submit
                                                    </a>
                                                <?php else: ?>
                                                    <a href="report_detail.php?id=<?= $rep['id'] ?>" class="btn btn-primary btn-xs sharp rounded-circle" title="Detail Lengkap & Output">
                                                        <i class="fa fa-eye"></i>
                                                    </a>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Form Input Data Hasil Monitoring (Category-Specific) -->
<div class="modal fade" id="addReportModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div class="d-flex align-items-center">
                    <div class="rounded-3 bg-<?= $category['badge_color'] ?> text-white p-2 me-2">
                        <i class="fa-solid <?= $category['icon'] ?>"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold mb-0">Input Data: <?= htmlspecialchars($category['name']) ?></h5>
                        <small class="text-muted">Formulir input data teknis Balmon Samarinda</small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="" method="POST">
                <input type="hidden" name="action" value="save_report">
                <div class="modal-body p-4">
                    <!-- General Information -->
                    <h6 class="fw-bold text-primary mb-3 border-bottom pb-2"><i class="fa fa-info-circle me-1"></i> Informasi Dasar Kegiatan</h6>
                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label class="form-label font-w600 fs-13">Judul Laporan Monitoring <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control" placeholder="Contoh: Pengukuran Stasiun Radio Siaran..." required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label font-w600 fs-13">Target / Nama Stasiun / Penyelenggara <span class="text-danger">*</span></label>
                            <input type="text" name="target_name" class="form-control" placeholder="Nama stasiun, perusahaan, atau objek" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label font-w600 fs-13">Frekuensi Kerja / Kanal</label>
                            <input type="text" name="frequency" class="form-control" placeholder="Contoh: 98.4 MHz, 15 GHz, UHF CH 30">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label font-w600 fs-13">Lokasi / Alamat Pelaksanaan <span class="text-danger">*</span></label>
                            <input type="text" name="location" class="form-control" placeholder="Kota Samarinda, Balikpapan, Kukar, IKN..." required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label font-w600 fs-13">Tanggal Pelaksanaan Monitoring <span class="text-danger">*</span></label>
                            <input type="date" name="date_monitored" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label font-w600 fs-13">Koordinat Latitude</label>
                            <input type="text" name="latitude" class="form-control" value="-0.502106" placeholder="-0.502106">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label font-w600 fs-13">Koordinat Longitude</label>
                            <input type="text" name="longitude" class="form-control" value="117.153709" placeholder="117.153709">
                        </div>
                    </div>

                    <!-- Category Specific Technical Parameters -->
                    <h6 class="fw-bold text-primary mt-3 mb-3 border-bottom pb-2">
                        <i class="fa-solid <?= $category['icon'] ?> me-1"></i> Parameter Teknis Spesifik (Input Khusus)
                    </h6>
                    <div class="row">
                        <?php foreach ($technicalFields as $field): ?>
                            <div class="<?= in_array($field['type'], ['textarea']) ? 'col-md-12' : 'col-md-6' ?> mb-3">
                                <label class="form-label font-w600 fs-13">
                                    <?= htmlspecialchars($field['label']) ?>
                                    <?php if (!empty($field['required'])): ?><span class="text-danger">*</span><?php endif; ?>
                                </label>
                                
                                <?php if ($field['type'] === 'select'): ?>
                                    <select name="<?= $field['name'] ?>" class="form-select no-bootstrap-select" <?= !empty($field['required']) ? 'required' : '' ?>>
                                        <option value="">-- Pilih <?= htmlspecialchars($field['label']) ?> --</option>
                                        <?php foreach ($field['options'] as $opt): ?>
                                            <option value="<?= htmlspecialchars($opt) ?>"><?= htmlspecialchars($opt) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                <?php elseif ($field['type'] === 'textarea'): ?>
                                    <textarea name="<?= $field['name'] ?>" class="form-control" rows="3" placeholder="<?= htmlspecialchars($field['placeholder'] ?? '') ?>" <?= !empty($field['required']) ? 'required' : '' ?>></textarea>
                                <?php else: ?>
                                    <input type="<?= $field['type'] ?>" name="<?= $field['name'] ?>" class="form-control" placeholder="<?= htmlspecialchars($field['placeholder'] ?? '') ?>" <?= !empty($field['required']) ? 'required' : '' ?>>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-<?= $category['badge_color'] ?> btn-sm px-4 fw-bold">
                        <i class="fa fa-save me-1"></i> Simpan sebagai Draft
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
