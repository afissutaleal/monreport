<?php
// monitoring_penertiban_frekuensi.php
// Halaman Operasi Penertiban Spektrum Frekuensi Radio (Penertiban SFR)
// Terintegrasi dengan Surat Teguran (ttd Kabalmon), Undangan Klarifikasi, BA Penghentian, BA Penyegelan, BA Kesanggupan UU, dan BA Serah Terima

require_once __DIR__ . '/includes/auth.php';
requireAuth();
require_once __DIR__ . '/includes/category_definitions.php';
require_once __DIR__ . '/includes/modules/monitoring_year_helper.php';
require_once __DIR__ . '/includes/penertiban_helper.php';

$categoryId = 7; // Penertiban Frekuensi
$pdo = getDbConnection();
$currentUser = currentUser();
$selectedYear = monGetSelectedYear();
$availableYears = monGetAvailableYears();

// 1. Fetch metadata kategori
$stmtCat = $pdo->prepare("SELECT * FROM monitoring_categories WHERE id = ?");
$stmtCat->execute([$categoryId]);
$category = $stmtCat->fetch();
if (!$category) {
    die("Kategori Penertiban SFR tidak ditemukan.");
}

$pageTitle = "Operasi Penertiban Spektrum Frekuensi Radio (Penertiban SFR)";
$pageStyles = ['pages/monitoring.css', 'pages/category-workspaces.css', 'pages/monitoring-workspace.css'];

// 2. Fetch petugas untuk dropdown
$officers = $pdo->query("SELECT id, name, nip, jabatan, role FROM users ORDER BY name ASC")->fetchAll();

// 3. Handle submit POST form jika direct submit
$successMsg = '';
$errorMsg = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_penertiban_sfr') {
    // Processed via internal save logic or penertiban_api
    require_once __DIR__ . '/api/penertiban_api.php';
    // If not exited, handled below
}

// 4. Fetch list laporan penertiban SFR (filtered by selected year)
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

// 5. Hitung Statistik Kasus
$totalKasus = count($reports);
$countTanpaIsr = 0;
$countPartek = 0;
$countVerified = 0;

foreach ($reports as $r) {
    $tech = json_decode($r['technical_data'] ?? '{}', true) ?: [];
    $pen = $tech['penertiban_data'] ?? [];
    $jKasus = $pen['jenis_kasus'] ?? (stripos($tech['violation_type'] ?? '', 'partek') !== false ? 'tidak_sesuai_partek' : 'tanpa_isr');
    if ($jKasus === 'tidak_sesuai_partek') {
        $countPartek++;
    } else {
        $countTanpaIsr++;
    }
    if ($r['status'] === 'verified') {
        $countVerified++;
    }
}

$targetAnnual = (int)($category['target_annual'] ?? 10);
$pctReal = $targetAnnual > 0 ? min(100, round(($totalKasus / $targetAnnual) * 100, 1)) : 0;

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
    1  => '#1D4ED8',
    2  => '#EA580C',
    3  => '#059669',
    4  => '#7C3AED',
    5  => '#D97706',
    6  => '#0891B2',
    7  => '#DC2626',
    8  => '#0D9488',
    9  => '#DB2777',
    10 => '#475569',
    11 => '#4F46E5',
];

$catGradients = [
    1  => 'linear-gradient(135deg, #1E40AF 0%, #2563EB 55%, #1D4ED8 100%)',
    2  => 'linear-gradient(135deg, #C2410C 0%, #EA580C 55%, #F97316 100%)',
    3  => 'linear-gradient(135deg, #065F46 0%, #059669 55%, #10B981 100%)',
    4  => 'linear-gradient(135deg, #5B21B6 0%, #7C3AED 55%, #8B5CF6 100%)',
    5  => 'linear-gradient(135deg, #92400E 0%, #D97706 55%, #F59E0B 100%)',
    6  => 'linear-gradient(135deg, #0E7490 0%, #0891B2 55%, #06B6D4 100%)',
    7  => 'linear-gradient(135deg, #991B1B 0%, #DC2626 55%, #EF4444 100%)',
    8  => 'linear-gradient(135deg, #115E59 0%, #0D9488 55%, #14B8A6 100%)',
    9  => 'linear-gradient(135deg, #9D174D 0%, #DB2777 55%, #F43F5E 100%)',
    10 => 'linear-gradient(135deg, #0F172A 0%, #1E293B 55%, #334155 100%)',
    11 => 'linear-gradient(135deg, #312E81 0%, #4338CA 55%, #4F46E5 100%)',
];

$activeCatColor = $catColorById[$categoryId] ?? '#DC2626';
$activeCatGradient = $catGradients[$categoryId] ?? 'linear-gradient(135deg, #991B1B 0%, #DC2626 55%, #EF4444 100%)';

$allCatStmt = $pdo->query("SELECT id, name, short_title FROM monitoring_categories ORDER BY id ASC");
$allCategoriesList = $allCatStmt ? $allCatStmt->fetchAll() : [];
$catUrlMap = [
    1 => 'monitoring_spektrum.php',
    2 => 'monitoring_microwavelink.php',
    3 => 'monitoring_radio_fm.php',
    4 => 'monitoring_tv_digital.php',
    5 => 'monitoring_hf.php',
    6 => 'monitoring_alat.php',
    7 => 'monitoring_penertiban_frekuensi.php',
    8 => 'monitoring_penertiban_alat.php',
    9 => 'monitoring_penugasan_lainnya.php',
    10 => 'monitoring_penanganan_gangguan.php',
    11 => 'monitoring_kualitas_layanan.php',
];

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
        <style>
        .cat-hero-banner {
            display: block !important;
            height: auto !important;
            min-height: auto !important;
            max-height: none !important;
            background: <?= $activeCatGradient ?> !important;
            border-radius: 22px !important;
            border: 1px solid rgba(255, 255, 255, 0.25) !important;
            box-shadow: 0 12px 32px <?= $activeCatColor ?>35, 0 2px 8px rgba(0, 0, 0, 0.05) !important;
            position: relative;
            overflow: hidden;
            color: #FFFFFF;
            padding: 30px 32px 32px 32px !important;
            transition: all 0.25s ease;
        }

        @media (max-width: 991.98px) {
            .cat-hero-banner {
                padding: 24px 22px 26px 22px !important;
                border-radius: 18px !important;
            }
        }

        .cat-hero-banner .cat-icon-box {
            width: 44px;
            height: 44px;
            min-width: 44px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.18);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1.5px solid rgba(255, 255, 255, 0.35);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #FFFFFF;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.12);
        }

        .cat-watermark-ripples {
            pointer-events: none !important;
            user-select: none !important;
        }

        .cat-hero-banner .cat-pill-dark {
            background: rgba(15, 23, 42, 0.5) !important;
            color: #FFFFFF !important;
            font-weight: 800;
            font-size: 11px;
            letter-spacing: 0.04em;
            padding: 5px 12px !important;
            border-radius: 9999px !important;
            border: 1px solid rgba(255, 255, 255, 0.25) !important;
            display: inline-flex;
            align-items: center;
            text-transform: uppercase;
        }

        .cat-hero-banner .cat-pill-app {
            background: #FFFFFF !important;
            color: #0F172A !important;
            font-weight: 700;
            font-size: 11px;
            padding: 5px 14px !important;
            border-radius: 9999px !important;
            border: 1px solid rgba(255, 255, 255, 0.9) !important;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.12);
            display: inline-flex;
            align-items: center;
            text-decoration: none !important;
            cursor: pointer;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .cat-hero-banner .cat-pill-app:hover {
            background: #F8FAFC !important;
            color: #000000 !important;
            transform: translateY(-1.5px);
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.22);
        }

        .cat-hero-banner .cat-banner-title {
            font-family: 'Plus Jakarta Sans', sans-serif !important;
            font-size: 1.6rem !important;
            font-weight: 800 !important;
            color: #FFFFFF !important;
            line-height: 1.25;
            letter-spacing: -0.02em;
            margin: 0;
            text-shadow: 0 1px 3px rgba(0, 0, 0, 0.15);
        }

        .cat-hero-banner .cat-banner-desc {
            font-size: 13px !important;
            font-weight: 500 !important;
            color: rgba(255, 255, 255, 0.92) !important;
            line-height: 1.55;
            margin-top: 6px;
            margin-bottom: 0;
            max-width: 680px;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
        }

        /* Unified Action Buttons with exact same height & pill radius */
        .btn-cat-btn {
            height: 36px;
            padding: 0 17px;
            border-radius: 9999px;
            font-size: 12px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            text-decoration: none !important;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            white-space: nowrap;
        }

        .btn-cat-white {
            background: #FFFFFF !important;
            color: <?= $activeCatColor ?> !important;
            border: none !important;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.15) !important;
        }

        .btn-cat-white:hover {
            background: #F8FAFC !important;
            transform: translateY(-1.5px);
            box-shadow: 0 5px 16px rgba(0, 0, 0, 0.22) !important;
        }

        .btn-cat-glass {
            background: rgba(255, 255, 255, 0.18) !important;
            color: #FFFFFF !important;
            border: 1px solid rgba(255, 255, 255, 0.4) !important;
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
        }

        .btn-cat-glass:hover {
            background: rgba(255, 255, 255, 0.28) !important;
            color: #FFFFFF !important;
            border-color: rgba(255, 255, 255, 0.7) !important;
            transform: translateY(-1.5px);
        }

        /* Floating White Score Card - Snug, compact & elegant */
        .cat-hero-banner .cat-white-card {
            background: #FFFFFF !important;
            border-radius: 16px !important;
            padding: 16px 18px !important;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.14), 0 2px 6px rgba(0, 0, 0, 0.04) !important;
            border: 1px solid rgba(255, 255, 255, 0.95) !important;
            text-align: center;
            position: relative;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            width: 100%;
            max-width: 320px;
            margin-left: auto;
            margin-bottom: 0 !important;
            height: auto !important;
        }

        .cat-hero-banner .cat-white-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 14px 30px rgba(0, 0, 0, 0.2) !important;
        }

        .cat-hero-banner .cat-white-card .cat-score-title {
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #64748B !important;
            margin-bottom: 2px;
            font-family: 'Plus Jakarta Sans', sans-serif;
            line-height: 1.2;
        }

        .cat-hero-banner .cat-white-card .cat-score-number {
            font-size: 2.15rem;
            font-weight: 900;
            line-height: 1.05;
            letter-spacing: -0.035em;
            font-family: 'Plus Jakarta Sans', sans-serif;
        }

        .cat-hero-banner .cat-white-card .cat-score-denom {
            font-size: 13px;
            font-weight: 700;
            color: #64748B;
        }

        /* Segmented Navigation Bar 11 Kategori */
        .cat-segmented-nav {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 14px;
            padding: 5px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 4px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
            width: 100%;
        }

        .cat-nav-tab {
            flex: 1 1 auto;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 8px 12px;
            border-radius: 10px;
            text-decoration: none !important;
            transition: all 0.18s cubic-bezier(0.4, 0, 0.2, 1);
            background: transparent;
            border: 1px solid transparent;
            color: #64748B;
            font-size: 11.5px;
            font-weight: 600;
            user-select: none;
            white-space: nowrap;
            text-align: center;
        }

        .cat-nav-tab:hover {
            background: #F8FAFC;
            color: #0F172A;
            border-color: #E2E8F0;
            transform: translateY(-1px);
        }

        .cat-nav-tab.active {
            color: #FFFFFF !important;
            font-weight: 700;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
        }

        .cat-nav-tab .cat-tab-badge {
            font-size: 10px;
            font-weight: 800;
            font-family: 'JetBrains Mono', 'SF Mono', Consolas, monospace;
            padding: 2px 6px;
            border-radius: 999px;
            letter-spacing: -0.2px;
            flex-shrink: 0;
            line-height: 1.2;
        }

        .cat-nav-tab.active .cat-tab-badge {
            background: rgba(255, 255, 255, 0.25);
            color: #FFFFFF;
        }

        .cat-nav-tab:not(.active) .cat-tab-badge {
            background: #F1F5F9;
            color: #475569;
            border: 1px solid #E2E8F0;
        }

        /* Dark mode overrides */
        body[data-theme-version="dark"] .cat-segmented-nav {
            background: #1E293B;
            border-color: #334155;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.2);
        }
        body[data-theme-version="dark"] .cat-nav-tab {
            color: #94A3B8;
        }
        body[data-theme-version="dark"] .cat-nav-tab:hover {
            background: #334155;
            color: #F8FAFC;
            border-color: #475569;
        }
        </style>

        <!-- Breadcrumb & Dropdown Ganti Kategori -->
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

        <?php if (!empty($_GET['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show fs-13 py-2 mb-3">
                <i class="fa fa-check-circle me-1"></i> <?= htmlspecialchars($_GET['success']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php
        require_once __DIR__ . '/includes/modules/category_workspaces/_bento_widgets.php';
        require_once __DIR__ . '/includes/modules/category_workspaces/_sfr_style_tabs.php';
        $penSfrAccent = '#DC2626';
        $penSfrPrep = cwSfrPrepareData($pdo, (int)$categoryId, (int)$selectedYear, $reports);
        $penSfrActTab = in_array(($_GET['tab'] ?? ''), ['overview', 'form', 'drafts', 'rekap'], true) ? $_GET['tab'] : 'overview';
        echo cwRenderSfrTabNav($penSfrActTab, $penSfrAccent, count($penSfrPrep['draftReports']), count($reports), (int)$categoryId);
        ?>

        <div class="tab-content mws-root" id="cwTabContent" style="--mws-accent: <?= $penSfrAccent ?>; --mws-accent-soft: <?= $penSfrAccent ?>1f;">
            <div class="tab-pane fade <?= $penSfrActTab === 'overview' ? 'show active' : '' ?>" id="cwTabOverview" role="tabpanel">
                <?= cwRenderSfrGisAndMatrix((int)$categoryId, $penSfrAccent, $category, $reports, $penSfrPrep) ?>

        <!-- PFR ENFORCEMENT BENTO TELEMETRY (DRIBBBLE STYLE) -->
        <?php
        $penSfrPct = $totalKasus > 0 ? round(($countVerified / $totalKasus) * 100) : 0;
        ?>
        <div class="row g-3 mb-4" style="--cw-accent: #DC2626;">
            <div class="col-xl-3 col-md-6">
                <?= cwRenderInsightGlowCard('Operasi Serentak PPNS', 'Tahap I–III 2026: Teguran Tertulis &rarr; Klarifikasi &rarr; Penyegelan &rarr; Sanksi Denda / Pro Justitia.', $penSfrPct, 'linear-gradient(135deg, #991B1B 0%, #DC2626 55%, #F87171 100%)') ?>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="cw-bento-card">
                    <div class="cw-bento-top"><span class="cw-bento-title"><i class="fa fa-gavel text-danger"></i> Klasifikasi Kasus</span></div>
                    <div class="row g-2.5">
                        <div class="col-6"><?= cwRenderSegmentedMeter($countTanpaIsr, 'Tanpa ISR', $totalKasus > 0 ? ($countTanpaIsr/$totalKasus)*100 : 0, 'coral', '#DC2626', 6) ?></div>
                        <div class="col-6"><?= cwRenderSegmentedMeter($countPartek, 'Non-Partek', $totalKasus > 0 ? ($countPartek/$totalKasus)*100 : 0, 'accent', '#DC2626', 6) ?></div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="cw-bento-card">
                    <div class="cw-bento-top"><span class="cw-bento-title"><i class="fa fa-calendar text-danger"></i> Heatmap Penertiban</span></div>
                    <?= cwRenderMonthlyHeatmap($reports, '#DC2626') ?>
                </div>
            </div>
            <div class="col-xl-3 col-md-6">
                <div class="cw-bento-card">
                    <div class="cw-bento-top mb-1"><span class="cw-bento-title"><i class="fa fa-shield-check text-success"></i> Penindakan Tuntas</span><a href="verification.php?category_id=7" class="cw-drill-btn"><i class="fa fa-arrow-up-right-from-square"></i></a></div>
                    <?= cwRenderTickGauge($penSfrPct, '#DC2626', $penSfrPct . '%', "$countVerified/$totalKasus Sah") ?>
                </div>
            </div>
        </div>

        <!-- Filter Skenario & Data Table Card -->
        <div class="row">
            <div class="col-12">
                <div class="card border-0 shadow-sm" style="border-radius: 14px;">
                    <div class="card-header border-0 pb-0 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <h5 class="fw-bold mb-0 text-dark">Data Kasus Penertiban & Kelengkapan Berita Acara</h5>
                            <small class="text-muted">Daftar operasi penertiban spektrum frekuensi radio Balai Monitor Kelas I Samarinda</small>
                        </div>
                        <!-- Filter Tabs & Table Actions -->
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <div class="btn-group btn-group-sm" role="group">
                                <button type="button" class="btn btn-outline-danger active filter-btn" onclick="filterTableKasus('all', this)">Semua (<?= $totalKasus ?>)</button>
                                <button type="button" class="btn btn-outline-danger filter-btn" onclick="filterTableKasus('tanpa_isr', this)">Tanpa ISR (<?= $countTanpaIsr ?>)</button>
                                <button type="button" class="btn btn-outline-danger filter-btn" onclick="filterTableKasus('tidak_sesuai_partek', this)">Tidak Sesuai Partek (<?= $countPartek ?>)</button>
                            </div>
                            <a href="export.php?category_id=7" class="btn btn-light border btn-sm rounded-pill px-3 fw-semibold">
                                <i class="fa fa-file-excel text-success me-1"></i> Ekspor
                            </a>
                            <button type="button" class="btn cw-btn-action-accent btn-sm rounded-pill px-3 fw-bold" style="--cw-accent:#DC2626;" onclick="openModalTambahPenertiban('tanpa_isr')">
                                <i class="fa fa-plus-circle me-1"></i> Buat Berkas
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle data-table-balmon mb-0" id="tablePenertibanSfr">
                                <thead class="bg-light fs-12 text-uppercase text-muted">
                                    <tr>
                                        <th style="width: 135px;">Kode</th>
                                        <th style="width: 100px;">Tanggal</th>
                                        <th>Target / Pihak</th>
                                        <th>Frekuensi</th>
                                        <th>Pelanggaran</th>
                                        <th>Lokasi</th>
                                        <th class="text-center">Berkas</th>
                                        <th>Petugas PPNS</th>
                                        <th class="text-center" style="width: 155px;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="fs-13">
                                    <?php if (empty($reports)): ?>
                                        <tr>
                                            <td colspan="9" class="text-center py-4 text-muted">
                                                <i class="fa fa-folder-open fs-2 mb-2 d-block text-secondary"></i>
                                                Belum ada data kasus penertiban SFR yang diinput. Klik tombol <strong>Buat Berkas Penertiban SFR</strong> di atas.
                                            </td>
                                        </tr>
                                    <?php endif; ?>

                                    <?php foreach ($reports as $idx => $rep): 
                                        $tech = json_decode($rep['technical_data'] ?? '{}', true) ?: [];
                                        $pen = $tech['penertiban_data'] ?? [];
                                        $jKasus = $pen['jenis_kasus'] ?? (stripos($tech['violation_type'] ?? '', 'partek') !== false ? 'tidak_sesuai_partek' : 'tanpa_isr');
                                    ?>
                                        <tr class="row-kasus" data-kasus="<?= $jKasus ?>">
                                            <td class="text-nowrap">
                                                <strong class="text-danger font-monospace fs-12"><?= htmlspecialchars($rep['report_code']) ?></strong>
                                            </td>
                                            <td class="font-mono-code fs-12 text-nowrap"><?= date('d/m/Y', strtotime($rep['date_monitored'])) ?></td>
                                            <td style="min-width: 200px; max-width: 260px;">
                                                <div class="fw-bold text-dark text-wrap" style="white-space: normal; word-break: break-word; line-height: 1.38;" title="<?= htmlspecialchars($rep['target_name'] . ' — ' . $rep['title']) ?>"><?= htmlspecialchars($rep['target_name']) ?></div>
                                            </td>
                                            <td class="text-nowrap">
                                                <span class="badge bg-light text-danger border border-danger border-opacity-25 fs-11 font-monospace">
                                                    <?= htmlspecialchars($rep['frequency'] ?: '102.5 MHz') ?>
                                                </span>
                                            </td>
                                            <td class="text-nowrap">
                                                <?php if ($jKasus === 'tidak_sesuai_partek'): ?>
                                                    <span class="badge bg-warning bg-opacity-15 text-dark border border-warning border-opacity-50 fs-11">Tidak Sesuai Partek</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger bg-opacity-15 text-danger border border-danger border-opacity-50 fs-11">Tanpa ISR</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-nowrap fs-12"><?= htmlspecialchars($rep['location']) ?></td>
                                            <td class="text-center text-nowrap">
                                                <button type="button" class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 fs-11 rounded-pill px-2.5 py-1" onclick="bukaModalBerkasPenertiban(<?= $rep['id'] ?>)">
                                                    6/6 Dokumen
                                                </button>
                                            </td>
                                            <td class="fs-12 text-truncate" style="max-width: 150px;">
                                                <?= htmlspecialchars($pen['pihak1_nama'] ?? ($tech['ppns_officer'] ?? 'Andreo Yustiantoro Anjaya, ST')) ?>
                                            </td>
                                            <td class="text-center text-nowrap">
                                                <!-- Buka Modal Preview Berkas Lengkap -->
                                                <button type="button" class="btn btn-danger btn-xs rounded-pill px-2.5 fw-semibold shadow-xs me-1" onclick="bukaModalBerkasPenertiban(<?= $rep['id'] ?>)" title="Lihat & Cetak 6 Dokumen Penertiban">
                                                    <i class="fa fa-file-signature me-1"></i> Dokumen & BA
                                                </button>
                                                <!-- Edit Form -->
                                                <button type="button" class="btn btn-outline-secondary btn-xs sharp" onclick="editKasusPenertiban(<?= $rep['id'] ?>)" title="Edit Data Penertiban">
                                                    <i class="fa fa-pen"></i>
                                                </button>
                                                <!-- Link Detail -->
                                                <a href="report_detail.php?id=<?= $rep['id'] ?>" class="btn btn-outline-primary btn-xs sharp" title="Buka Detail Laporan">
                                                    <i class="fa fa-eye"></i>
                                                </a>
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
            </div><!-- /#cwTabOverview -->

            <!-- TAB 2: INPUT LAPORAN PENERTIBAN SFR -->
            <div class="tab-pane fade <?= $penSfrActTab === 'form' ? 'show active' : '' ?>" id="cwTabForm" role="tabpanel">
                <div class="cw-bento-card p-4 mb-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 pb-3 mb-3 border-bottom">
                        <div>
                            <h5 class="fw-bold mb-0 fs-15"><i class="fa-solid fa-gavel text-danger me-1.5"></i> Input Berkas Operasi Penertiban SFR (6 Dokumen Resmi)</h5>
                            <small class="text-muted fs-11.5">Pilih skenario pelanggaran untuk membuka formulir input lengkap beserta generator 6 Berita Acara &amp; Surat Teguran.</small>
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="p-3 rounded-3 border h-100 d-flex flex-column justify-content-between" style="background: var(--mr-surface-inset, #f8fafc);">
                                <div>
                                    <span class="badge bg-danger mb-2">Skenario 1</span>
                                    <h6 class="fw-bold mb-1">Penggunaan Frekuensi Tanpa ISR</h6>
                                    <p class="text-muted fs-12 mb-3">Operasi penertiban stasiun/pemancar yang beroperasi tanpa Izin Stasiun Radio (ISR) resmi.</p>
                                </div>
                                <button type="button" class="btn btn-danger btn-sm rounded-pill px-3 fw-bold align-self-start" onclick="openModalTambahPenertiban('tanpa_isr')">
                                    <i class="fa-solid fa-plus-circle me-1"></i> Buat Berkas Tanpa ISR
                                </button>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 rounded-3 border h-100 d-flex flex-column justify-content-between" style="background: var(--mr-surface-inset, #f8fafc);">
                                <div>
                                    <span class="badge bg-warning text-dark mb-2">Skenario 2</span>
                                    <h6 class="fw-bold mb-1">Tidak Sesuai Parameter Teknis (Partek)</h6>
                                    <p class="text-muted fs-12 mb-3">Penertiban stasiun berizin yang mengalami deviasi daya pancar, frekuensi, atau lokasi.</p>
                                </div>
                                <button type="button" class="btn btn-warning text-dark btn-sm rounded-pill px-3 fw-bold align-self-start" onclick="openModalTambahPenertiban('tidak_sesuai_partek')">
                                    <i class="fa-solid fa-plus-circle me-1"></i> Buat Berkas Non-Partek
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?= cwRenderSfrDraftTab($penSfrActTab, $penSfrAccent, $category, $penSfrPrep['draftReports'], $penSfrPrep['officialReports'], (int)$selectedYear, "openModalTambahPenertiban('tanpa_isr')") ?>
            <?= cwRenderSfrRekapTab($penSfrActTab, $penSfrAccent, $category, $reports, $penSfrPrep, $totalKasus, $targetAnnual, $pctReal, (int)$selectedYear) ?>
        </div>
        <?= cwRenderSfrStyleScripts() ?>
    </div>
</div>

<!-- ============================================================== -->
<!-- MODAL: DOKUMEN & BERITA ACARA PENERTIBAN (VIEW & PRINT SUITE) -->
<!-- ============================================================== -->
<div class="modal fade" id="modalBerkasPenertiban" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            <div class="modal-header bg-white border-bottom py-2.5 px-4 d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center">
                    <div class="rounded-3 bg-danger bg-opacity-10 text-danger p-2 me-2.5">
                        <i class="material-symbols-outlined fs-20">gavel</i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold text-dark mb-0" id="modalBerkasTitle">Berkas Dokumen Penertiban SFR</h5>
                        <small class="text-muted" id="modalBerkasSub">Kelengkapan 6 Berkas Resmi Balai Monitor Samarinda</small>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-outline-danger btn-sm rounded-pill px-3 fw-bold" onclick="cetakDocAktif()">
                        <i class="fa fa-print me-1.5"></i> Cetak Lembar Ini
                    </button>
                    <button type="button" class="btn btn-danger btn-sm rounded-pill px-3 fw-bold shadow-xs" onclick="cetakBundleSemuaDoc()">
                        <i class="fa fa-copy me-1.5"></i> Cetak Semua Berkas (Bundle)
                    </button>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>

            <!-- Tab Bar Navigasi 6 Dokumen -->
            <div class="bg-light px-4 pt-2 border-bottom">
                <ul class="nav nav-tabs border-0 flex-nowrap" id="tabDocsPenertiban" role="tablist" style="overflow-x: auto; gap: 4px;">
                    <li class="nav-item">
                        <button class="nav-link active fw-semibold fs-12 py-2 px-3 text-nowrap rounded-top" id="tab-undangan-btn" data-bs-toggle="tab" data-bs-target="#tab-undangan" role="tab">
                            ✉️ 1. Undangan Klarifikasi
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link fw-semibold fs-12 py-2 px-3 text-nowrap rounded-top text-danger" id="tab-teguran-btn" data-bs-toggle="tab" data-bs-target="#tab-teguran" role="tab">
                            📄 2. Surat Teguran (Kabalmon)
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link fw-semibold fs-12 py-2 px-3 text-nowrap rounded-top" id="tab-ba-henti-btn" data-bs-toggle="tab" data-bs-target="#tab-ba-henti" role="tab">
                            🛑 3. BA Penghentian
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link fw-semibold fs-12 py-2 px-3 text-nowrap rounded-top" id="tab-ba-segel-btn" data-bs-toggle="tab" data-bs-target="#tab-ba-segel" role="tab">
                            🔒 4. BA Penyegelan
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link fw-semibold fs-12 py-2 px-3 text-nowrap rounded-top" id="tab-ba-sanggup-btn" data-bs-toggle="tab" data-bs-target="#tab-ba-sanggup" role="tab">
                            📝 5. BA Kesanggupan UU
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link fw-semibold fs-12 py-2 px-3 text-nowrap rounded-top" id="tab-ba-serah-btn" data-bs-toggle="tab" data-bs-target="#tab-ba-serah" role="tab">
                            🤝 6. BA Serah Terima
                        </button>
                    </li>
                </ul>
            </div>

            <!-- Isi Dokumen (Preview HTML Asli) -->
            <div class="modal-body p-3 p-md-4 bg-light" style="min-height: 500px;">
                <div id="modalLoadingSpinner" class="text-center py-5">
                    <div class="spinner-border text-danger" role="status"></div>
                    <div class="text-muted fs-13 mt-2">Memuat seluruh draf berkas penertiban...</div>
                </div>

                <div class="tab-content" id="tabDocsContent" style="display: none;">
                    <div class="tab-pane fade show active" id="tab-undangan" role="tabpanel">
                        <div id="docUndanganContainer" class="bg-white shadow-sm rounded-3 p-2"></div>
                    </div>
                    <div class="tab-pane fade" id="tab-teguran" role="tabpanel">
                        <div id="docTeguranContainer" class="bg-white shadow-sm rounded-3 p-2"></div>
                    </div>
                    <div class="tab-pane fade" id="tab-ba-henti" role="tabpanel">
                        <div id="docBaHentiContainer" class="bg-white shadow-sm rounded-3 p-2"></div>
                    </div>
                    <div class="tab-pane fade" id="tab-ba-segel" role="tabpanel">
                        <div id="docBaSegelContainer" class="bg-white shadow-sm rounded-3 p-2"></div>
                    </div>
                    <div class="tab-pane fade" id="tab-ba-sanggup" role="tabpanel">
                        <div id="docBaSanggupContainer" class="bg-white shadow-sm rounded-3 p-2"></div>
                    </div>
                    <div class="tab-pane fade" id="tab-ba-serah" role="tabpanel">
                        <div id="docBaSerahContainer" class="bg-white shadow-sm rounded-3 p-2"></div>
                    </div>
                </div>

                <!-- Hidden Bundle Container for Print All -->
                <div id="docBundleHiddenContainer" style="display: none;"></div>
            </div>

            <div class="modal-footer bg-white border-top py-2 px-4 d-flex justify-content-between align-items-center">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-danger btn-sm" id="btnEditDariModal" onclick="editDariModalPreview()">
                        <i class="fa fa-pen me-1"></i> Edit Data / Penomoran Dokumen
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ============================================================== -->
<!-- MODAL: FORMULIR INPUT & EDIT DATA PENERTIBAN SFR LENGKAP -->
<!-- ============================================================== -->
<div class="modal fade" id="modalFormPenertiban" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            <div class="modal-header bg-white border-bottom py-3 px-4">
                <div class="d-flex align-items-center">
                    <div class="rounded-3 bg-danger text-white p-2 me-2.5">
                        <i class="fa fa-gavel"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold text-dark mb-0" id="formModalTitle">Formulir Berkas Penertiban SFR</h5>
                        <small class="text-muted">Penerbitan Surat Teguran, Undangan Klarifikasi &amp; Berita Acara Resmi</small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form id="formPenertibanSfr" onsubmit="simpanDataPenertiban(event)">
                <input type="hidden" name="action" value="save_penertiban">
                <input type="hidden" name="category_id" value="7">
                <input type="hidden" name="report_id" id="form_report_id" value="0">

                <div class="modal-body p-4 fs-13">
                    <!-- SEKSI 1: PILIHAN SKENARIO PELANGGARAN -->
                    <div class="p-3 mb-3 rounded-3 border" style="background: #fff8f8; border-color: #fecaca !important;">
                        <label class="form-label fw-bold text-danger d-block mb-2">
                            <i class="fa fa-list-check me-1"></i> Pilih Skenario Temuan Penertiban SFR <span class="text-danger">*</span>
                        </label>
                        <div class="row g-2">
                            <div class="col-md-6">
                                <div class="form-check custom-radio-box p-2.5 rounded-3 border bg-white cursor-pointer h-100">
                                    <input class="form-check-input ms-0 me-2" type="radio" name="jenis_kasus" id="kasus_tanpa_isr" value="tanpa_isr" checked onchange="toggleSkenarioPartek(false)">
                                    <label class="form-check-label fw-bold text-dark cursor-pointer" for="kasus_tanpa_isr">
                                        1. Temuan SFR Tidak Berizin (Tanpa ISR)
                                        <small class="d-block text-muted fw-normal mt-0.5">Pemancar ilegal beroperasi tanpa ISR (Melanggar Pasal 486 PP 28/2025)</small>
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check custom-radio-box p-2.5 rounded-3 border bg-white cursor-pointer h-100">
                                    <input class="form-check-input ms-0 me-2" type="radio" name="jenis_kasus" id="kasus_tidak_sesuai_partek" value="tidak_sesuai_partek" onchange="toggleSkenarioPartek(true)">
                                    <label class="form-check-label fw-bold text-dark cursor-pointer" for="kasus_tidak_sesuai_partek">
                                        2. Temuan Tidak Sesuai Parameter Teknis
                                        <small class="d-block text-muted fw-normal mt-0.5">Memiliki ISR namun koordinat/daya/bandwidth bergeser (Pasal 489 PP 28/2025)</small>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- SEKSI 2: INFORMASI OPERASI & SPT -->
                    <h6 class="fw-bold text-danger mb-2.5 pb-1 border-bottom">
                        <i class="fa fa-clipboard-list me-1"></i> A. Informasi SPT &amp; Pelaksanaan Operasi
                    </h6>
                    <div class="row g-2 mb-3">
                        <?php
                        $penSpts = [];
                        try {
                            $penSpts = $pdo->query("SELECT id, spt_number, spt_date, title, location, start_date FROM monitoring_schedules ORDER BY start_date DESC, id DESC")->fetchAll(PDO::FETCH_ASSOC);
                        } catch (Throwable $e) { $penSpts = []; }
                        ?>
                        <div class="col-md-6">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label fw-semibold mb-0">Pilih dari Jadwal SPT <span class="text-danger">*</span></label>
                                <a href="schedules.php?view=calendar" target="_blank" class="fs-11 text-primary text-decoration-none fw-semibold"><i class="fa-solid fa-plus-circle me-0.5"></i> Tambah SPT</a>
                            </div>
                            <select name="spt_number" id="form_spt_number" class="form-select no-bootstrap-select" required onchange="var o=this.options[this.selectedIndex]; if(o && o.value){ if(o.dataset.sptdate) document.getElementById('form_spt_date').value=o.dataset.sptdate; if(o.dataset.loc && !document.getElementById('form_location').value) document.getElementById('form_location').value=o.dataset.loc; if(o.dataset.date) document.getElementById('form_date_monitored').value=o.dataset.date; }">
                                <option value="">-- Pilih Jadwal SPT (Wajib) --</option>
                                <?php foreach ($penSpts as $ps): $sn = (string)($ps['spt_number'] ?? ''); if ($sn === '') continue; ?>
                                    <option value="<?= htmlspecialchars($sn) ?>" data-sptdate="<?= htmlspecialchars((string)($ps['spt_date'] ?? $ps['start_date'] ?? '')) ?>" data-loc="<?= htmlspecialchars((string)($ps['location'] ?? '')) ?>" data-date="<?= htmlspecialchars(substr((string)($ps['start_date'] ?? ''), 0, 10)) ?>">
                                        <?= htmlspecialchars($sn . ' — ' . ($ps['title'] ?? '')) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Tanggal SPT <span class="text-danger">*</span></label>
                            <input type="date" name="spt_date" id="form_spt_date" class="form-control bg-light" value="<?= date('Y-m-d') ?>" readonly required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Lokasi / Wilayah Operasi <span class="text-danger">*</span></label>
                            <input type="text" name="location" id="form_location" class="form-control" placeholder="Kota Samarinda, Balikpapan, Kukar..." required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Tanggal Pelaksanaan Tindakan <span class="text-danger">*</span></label>
                            <input type="date" name="date_monitored" id="form_date_monitored" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                    </div>

                    <!-- SEKSI 3: IDENTITAS PIHAK TERPERIKSA (PELANGGAR / PERUSAHAAN) -->
                    <h6 class="fw-bold text-danger mb-2.5 pb-1 border-bottom">
                        <i class="fa fa-user-shield me-1"></i> B. Identitas Pihak Terperiksa (Pihak Kedua)
                    </h6>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Nama Pimpinan / Penanggung Jawab <span class="text-danger">*</span></label>
                            <input type="text" name="pihak2_nama" id="form_pihak2_nama" class="form-control" placeholder="Nama orang yang diperiksa" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">NIK (Nomor Induk Kependudukan)</label>
                            <input type="text" name="pihak2_nik" id="form_pihak2_nik" class="form-control" placeholder="Contoh: 6472010101850002">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Nama Perusahaan / Stasiun / Objek <span class="text-danger">*</span></label>
                            <input type="text" name="target_name" id="form_target_name" class="form-control" placeholder="Nama badan usaha / stasiun radio" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Jabatan di Perusahaan</label>
                            <input type="text" name="pihak2_jabatan" id="form_pihak2_jabatan" class="form-control" value="Pimpinan / Penanggung Jawab" placeholder="Direktur / Manager / Teknisi">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Alamat Lengkap Terperiksa</label>
                            <textarea name="pihak2_alamat" id="form_pihak2_alamat" class="form-control" rows="2" placeholder="Alamat kantor / tempat tinggal terperiksa"></textarea>
                        </div>
                    </div>

                    <!-- SEKSI 4: PARAMETER FREKUENSI & PERANGKAT DISITA/DISEGEL -->
                    <h6 class="fw-bold text-danger mb-2.5 pb-1 border-bottom">
                        <i class="fa fa-tower-broadcast me-1"></i> C. Spektrum Frekuensi &amp; Alat/Perangkat Yang Disegel
                    </h6>
                    <div class="row g-2 mb-2">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Frekuensi Kerja Terukur <span class="text-danger">*</span></label>
                            <input type="text" name="frequency" id="form_frequency" class="form-control" placeholder="Contoh: 102.500 MHz, 5875 MHz" required>
                        </div>
                        <div class="col-md-6" id="boxDetailPartek" style="display: none;">
                            <label class="form-label fw-semibold text-warning">Detail Pelanggaran Parameter Teknis</label>
                            <input type="text" name="detail_partek" id="form_detail_partek" class="form-control" placeholder="Koordinat bergeser 2 km, power 1500W melampaui ISR 500W">
                        </div>
                    </div>

                    <!-- Daftar Barang Disegel -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold d-flex justify-content-between align-items-center mb-1">
                            <span>Barang Bukti Alat / Perangkat Yang Dilakukan Penyegelan</span>
                            <button type="button" class="btn btn-outline-danger btn-xs py-0.5 px-2" onclick="tambahBarisPerangkat()">
                                <i class="fa fa-plus me-1"></i> Tambah Perangkat
                            </button>
                        </label>
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm mb-0 fs-12" id="tableInputPerangkat">
                                <thead class="bg-light text-center">
                                    <tr>
                                        <th>Jenis Barang</th>
                                        <th>Merk / Type</th>
                                        <th>Frekuensi (MHz)</th>
                                        <th>Lokasi Segel</th>
                                        <th style="width: 30px;"></th>
                                    </tr>
                                </thead>
                                <tbody id="tbodyPerangkat">
                                    <tr>
                                        <td><input type="text" name="perangkat_jenis[]" class="form-control form-control-sm" value="Exciter Transmitter Pemancar" required></td>
                                        <td><input type="text" name="perangkat_merk[]" class="form-control form-control-sm" value="RVR / Falcon 150W" placeholder="Merk & Tipe"></td>
                                        <td><input type="text" name="perangkat_freq[]" class="form-control form-control-sm" value="102.500 MHz"></td>
                                        <td>
                                            <select name="perangkat_lokasi[]" class="form-select form-select-sm">
                                                <option value="Lokasi Stasiun Pemancar">Lokasi Stasiun Pemancar</option>
                                                <option value="Dibawa ke Kantor Balai Monitor SFR Samarinda">Dibawa ke Kantor Balai Monitor Samarinda</option>
                                            </select>
                                        </td>
                                        <td class="text-center"><button type="button" class="btn btn-danger btn-xs p-1" onclick="hapusBarisPerangkat(this)"><i class="fa fa-trash"></i></button></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- SEKSI 4: DATA RINCIAN PENGAWASAN & PENGUKURAN SFR (TABEL LAMPIRAN SURAT TEGURAN) -->
                    <div class="d-flex justify-content-between align-items-center mb-2 pb-1 border-bottom">
                        <h6 class="fw-bold mb-0 text-danger">
                            <i class="fa fa-table-list me-1"></i> D. Rincian Data Pengawasan &amp; Pengukuran SFR (Lampiran Surat Teguran SFR)
                        </h6>
                        <button type="button" class="btn btn-outline-danger btn-xs py-0.5 px-2" onclick="tambahBarisSfrItem()">
                            <i class="fa fa-plus me-1"></i> Tambah Frekuensi / Stasiun
                        </button>
                    </div>
                    <div class="table-responsive mb-3 border rounded-3 bg-white" style="max-height: 260px;">
                        <table class="table table-sm table-bordered align-middle mb-0 fs-11" id="tableInputSfrItems">
                            <thead class="bg-light text-center text-dark sticky-top">
                                <tr>
                                    <th style="min-width: 140px;">Nama Stasiun</th>
                                    <th style="min-width: 130px;">Lokasi &amp; Koordinat</th>
                                    <th style="min-width: 100px;">Frekuensi</th>
                                    <th style="min-width: 85px;">Bandwidth</th>
                                    <th style="min-width: 85px;">Power</th>
                                    <th style="min-width: 110px;">Nomor ISR</th>
                                    <th style="min-width: 110px;">Status ISR</th>
                                    <th style="min-width: 140px;">Uraian Temuan</th>
                                    <th style="width: 35px;"></th>
                                </tr>
                            </thead>
                            <tbody id="tbodySfrItems">
                                <!-- Baris dinamis di-render via JavaScript -->
                            </tbody>
                        </table>
                    </div>

                    <!-- SEKSI 5: JADWAL UNDANGAN KLARIFIKASI -->
                    <h6 class="fw-bold text-danger mb-2.5 pb-1 border-bottom">
                        <i class="fa fa-calendar-check me-1"></i> E. Jadwal Undangan Klarifikasi
                    </h6>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Tanggal Pelaksanaan Klarifikasi</label>
                            <input type="date" name="tgl_klarifikasi" id="form_tgl_klarifikasi" class="form-control" value="<?= date('Y-m-d', strtotime('+3 days')) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Pukul / Waktu Pertemuan</label>
                            <input type="text" name="waktu_klarifikasi" id="form_waktu_klarifikasi" class="form-control" value="09.00 WITA – selesai">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Tempat Klarifikasi</label>
                            <input type="text" name="tempat_klarifikasi" id="form_tempat_klarifikasi" class="form-control" value="Ruang Penyidik PNS Balmon SFR dan ID Kelas I Samarinda, Jl. Sultan Sulaiman No. 55 Sambutan, Kota Samarinda">
                        </div>
                    </div>

                    <!-- SEKSI 6: PENOMORAN DOKUMEN (AUTO-GENERATED, BISA DISESUAIKAN) -->
                    <h6 class="fw-bold text-danger mb-2.5 pb-1 border-bottom">
                        <i class="fa fa-hashtag me-1"></i> F. Penomoran Dokumen Berkas (Auto-Generated / Custom)
                    </h6>
                    <div class="row g-2 mb-2">
                        <div class="col-md-6">
                            <label class="form-label fs-12 mb-0.5">No. Surat Undangan Klarifikasi</label>
                            <input type="text" name="no_undangan" id="form_no_undangan" class="form-control form-control-sm font-monospace" placeholder="T-xxx/BALMON.64/SP.03.03/...">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fs-12 mb-0.5">No. Surat Teguran (ttd Kabalmon)</label>
                            <input type="text" name="no_teguran" id="form_no_teguran" class="form-control form-control-sm font-monospace" placeholder="T-xxx/BALMON.64/SP.03.03/...">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fs-12 mb-0.5">No. BA Penghentian Pemancaran</label>
                            <input type="text" name="no_ba_penghentian" id="form_no_ba_penghentian" class="form-control form-control-sm font-monospace" placeholder="BA.HNT-xxx/BALMON.64/SP.03.03/...">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fs-12 mb-0.5">No. BA Penyegelan Perangkat</label>
                            <input type="text" name="no_ba_penyegelan" id="form_no_ba_penyegelan" class="form-control form-control-sm font-monospace" placeholder="BA.SGL-xxx/BALMON.64/SP.03.03/...">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fs-12 mb-0.5">No. BA Kesanggupan Pemenuhan UU</label>
                            <input type="text" name="no_ba_kesanggupan" id="form_no_ba_kesanggupan" class="form-control form-control-sm font-monospace" placeholder="BA.KLP-xxx/BALMON.64/SP.03.03/...">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fs-12 mb-0.5">No. BA Serah Terima</label>
                            <input type="text" name="no_ba_serah_terima" id="form_no_ba_serah_terima" class="form-control form-control-sm font-monospace" placeholder="BA.ST-xxx/BALMON.64/SP.03.03/...">
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-light border-top py-2.5 px-4 d-flex justify-content-between">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger btn-sm px-4 fw-bold shadow-xs" id="btnSubmitFormPenertiban">
                        <i class="fa fa-save me-1.5"></i> Simpan &amp; Terbitkan Berkas
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Filter Skenario Kasus
function filterTableKasus(type, btn) {
    document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');

    const rows = document.querySelectorAll('#tablePenertibanSfr .row-kasus');
    rows.forEach(r => {
        if (type === 'all' || r.getAttribute('data-kasus') === type) {
            r.style.display = '';
        } else {
            r.style.display = 'none';
        }
    });
}

function toggleSkenarioPartek(isPartek) {
    const box = document.getElementById('boxDetailPartek');
    if (box) {
        box.style.display = isPartek ? '' : 'none';
    }
}

// Tambah / Hapus baris barang bukti
function tambahBarisPerangkat() {
    const tbody = document.getElementById('tbodyPerangkat');
    const tr = document.createElement('tr');
    tr.innerHTML = `
        <td><input type="text" name="perangkat_jenis[]" class="form-control form-control-sm" placeholder="Jenis barang" required></td>
        <td><input type="text" name="perangkat_merk[]" class="form-control form-control-sm" placeholder="Merk & Tipe"></td>
        <td><input type="text" name="perangkat_freq[]" class="form-control form-control-sm" placeholder="Frekuensi"></td>
        <td>
            <select name="perangkat_lokasi[]" class="form-select form-select-sm">
                <option value="Lokasi Stasiun Pemancar">Lokasi Stasiun Pemancar</option>
                <option value="Dibawa ke Kantor Balai Monitor SFR Samarinda">Dibawa ke Kantor Balai Monitor Samarinda</option>
            </select>
        </td>
        <td class="text-center"><button type="button" class="btn btn-danger btn-xs p-1" onclick="hapusBarisPerangkat(this)"><i class="fa fa-trash"></i></button></td>
    `;
    tbody.appendChild(tr);
}

function hapusBarisPerangkat(btn) {
    const tr = btn.closest('tr');
    const tbody = document.getElementById('tbodyPerangkat');
    if (tbody.querySelectorAll('tr').length > 1) {
        tr.remove();
    } else {
        alert('Minimal harus ada 1 barang bukti yang disegel / diamankan.');
    }
}

// Tambah Baris Data Hasil Pengawasan SFR (Lampiran Surat Teguran SFR)
function tambahBarisSfrItem(item = null) {
    const tbody = document.getElementById('tbodySfrItems');
    if (!tbody) return;
    const targetName = document.getElementById('form_target_name')?.value || 'Stasiun Pemancar';
    const loc = document.getElementById('form_location')?.value || 'Kota Samarinda';
    const freq = document.getElementById('form_frequency')?.value || '102.500 MHz';
    const isPartek = document.getElementById('kasus_tidak_sesuai_partek')?.checked;
    
    const dNama   = item ? (item.nama_stasiun || '') : targetName;
    const dLokasi = item ? (item.lokasi || '') : loc;
    const dKoord  = item ? (item.koordinat || '') : '-0.502106° LS, 117.153709° BT';
    const dFreq   = item ? (item.frekuensi || '') : freq;
    const dBw     = item ? (item.bandwidth || '') : (isPartek ? '150 kHz' : '200 kHz');
    const dPwr    = item ? (item.daya_pancar || '') : (isPartek ? '150 Watt' : '100 Watt');
    const dIsr    = item ? (item.nomor_isr || '') : (isPartek ? '01234567/ISR/2024' : '-');
    const dStatus = item ? (item.status_isr || '') : (isPartek ? 'Berizin (ISR Aktif)' : 'Tidak Memiliki ISR');
    const dTemuan = item ? (item.temuan || '') : (isPartek ? 'Koordinat lokasi pemancar bergeser dari titik ISR dan daya pancar melampaui batas ketentuan' : 'Memancarkan spektrum frekuensi radio tanpa dilengkapi Izin Stasiun Radio (ISR)');

    const tr = document.createElement('tr');
    tr.innerHTML = `
        <td><input type="text" name="sfr_nama_stasiun[]" class="form-control form-control-sm" value="${escapeHtml(dNama)}" placeholder="Nama Stasiun" required></td>
        <td>
            <input type="text" name="sfr_lokasi[]" class="form-control form-control-sm mb-1" value="${escapeHtml(dLokasi)}" placeholder="Kota / Wilayah">
            <input type="text" name="sfr_koordinat[]" class="form-control form-control-sm font-monospace fs-11" value="${escapeHtml(dKoord)}" placeholder="Koordinat: -0.502106° LS, 117.153709° BT">
        </td>
        <td><input type="text" name="sfr_frekuensi[]" class="form-control form-control-sm text-center font-monospace" value="${escapeHtml(dFreq)}" placeholder="102.500 MHz"></td>
        <td><input type="text" name="sfr_bandwidth[]" class="form-control form-control-sm text-center" value="${escapeHtml(dBw)}" placeholder="150 kHz"></td>
        <td><input type="text" name="sfr_daya[]" class="form-control form-control-sm text-center" value="${escapeHtml(dPwr)}" placeholder="100 Watt"></td>
        <td><input type="text" name="sfr_nomor_isr[]" class="form-control form-control-sm font-monospace fs-11" value="${escapeHtml(dIsr)}" placeholder="Nomor ISR / -"></td>
        <td>
            <select name="sfr_status_isr[]" class="form-select form-select-sm">
                <option value="Tidak Memiliki ISR" ${dStatus === 'Tidak Memiliki ISR' ? 'selected' : ''}>Tidak Memiliki ISR</option>
                <option value="Berizin (ISR Aktif)" ${dStatus === 'Berizin (ISR Aktif)' ? 'selected' : ''}>Berizin (ISR Aktif)</option>
                <option value="ISR Kedaluwarsa" ${dStatus === 'ISR Kedaluwarsa' ? 'selected' : ''}>ISR Kedaluwarsa</option>
            </select>
        </td>
        <td><textarea name="sfr_temuan[]" class="form-control form-control-sm" rows="2" placeholder="Uraian temuan pelanggaran">${escapeHtml(dTemuan)}</textarea></td>
        <td class="text-center"><button type="button" class="btn btn-danger btn-xs p-1" onclick="hapusBarisSfrItem(this)"><i class="fa fa-trash"></i></button></td>
    `;
    tbody.appendChild(tr);
}

function hapusBarisSfrItem(btn) {
    const tr = btn.closest('tr');
    const tbody = document.getElementById('tbodySfrItems');
    if (tbody.querySelectorAll('tr').length > 1) {
        tr.remove();
    } else {
        alert('Minimal harus ada 1 data stasiun/frekuensi untuk lampiran.');
    }
}

function escapeHtml(str) {
    if (!str) return '';
    return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

let activeReportIdModal = 0;

// Buka Modal Tambah Penertiban Baru
function openModalTambahPenertiban(jenisKasus = 'tanpa_isr') {
    document.getElementById('formPenertibanSfr').reset();
    document.getElementById('form_report_id').value = '0';
    document.getElementById('formModalTitle').innerHTML = 'Buat Berkas Penertiban SFR Baru';
    
    if (jenisKasus === 'tidak_sesuai_partek') {
        document.getElementById('kasus_tidak_sesuai_partek').checked = true;
        toggleSkenarioPartek(true);
    } else {
        document.getElementById('kasus_tanpa_isr').checked = true;
        toggleSkenarioPartek(false);
    }

    const tbodySfr = document.getElementById('tbodySfrItems');
    if (tbodySfr) {
        tbodySfr.innerHTML = '';
        tambahBarisSfrItem();
    }

    const modal = new bootstrap.Modal(document.getElementById('modalFormPenertiban'));
    modal.show();
}

// Buka Modal Berkas Preview Lengkap
function bukaModalBerkasPenertiban(reportId) {
    activeReportIdModal = reportId;
    const modal = new bootstrap.Modal(document.getElementById('modalBerkasPenertiban'));
    modal.show();

    document.getElementById('modalLoadingSpinner').style.display = 'block';
    document.getElementById('tabDocsContent').style.display = 'none';

    fetch('api/penertiban_api.php?action=get_docs&id=' + reportId)
        .then(res => res.json())
        .then(res => {
            document.getElementById('modalLoadingSpinner').style.display = 'none';
            if (!res.success) {
                alert(res.message || 'Gagal memuat dokumen.');
                return;
            }

            document.getElementById('modalBerkasTitle').innerHTML = 'Berkas Penertiban SFR: ' + (res.target_name || '');
            document.getElementById('modalBerkasSub').innerHTML = 'Kode: ' + res.report_code + ' • Frekuensi: ' + (res.frequency || '-');

            // Set HTML containers
            document.getElementById('docUndanganContainer').innerHTML = res.docs.undangan;
            document.getElementById('docTeguranContainer').innerHTML = res.docs.teguran;
            document.getElementById('docBaHentiContainer').innerHTML = res.docs.ba_henti;
            document.getElementById('docBaSegelContainer').innerHTML = res.docs.ba_segel;
            document.getElementById('docBaSanggupContainer').innerHTML = res.docs.ba_sanggup;
            document.getElementById('docBaSerahContainer').innerHTML = res.docs.ba_serah;
            document.getElementById('docBundleHiddenContainer').innerHTML = res.docs.bundle;

            document.getElementById('tabDocsContent').style.display = 'block';
        })
        .catch(err => {
            document.getElementById('modalLoadingSpinner').style.display = 'none';
            alert('Terjadi kesalahan jaringan: ' + err.message);
        });
}

// Edit kasus dari modal preview
function editDariModalPreview() {
    const modalBerkas = bootstrap.Modal.getInstance(document.getElementById('modalBerkasPenertiban'));
    if (modalBerkas) modalBerkas.hide();
    editKasusPenertiban(activeReportIdModal);
}

// Edit Kasus Penertiban
function editKasusPenertiban(reportId) {
    fetch('api/penertiban_api.php?action=get_docs&id=' + reportId)
        .then(res => res.json())
        .then(res => {
            if (!res.success) {
                alert(res.message || 'Gagal mengambil data.');
                return;
            }

            const d = res.data;
            document.getElementById('form_report_id').value = res.report_id;
            document.getElementById('formModalTitle').innerHTML = 'Edit Berkas Penertiban: ' + res.report_code;

            // Skenario
            if (d.jenis_kasus === 'tidak_sesuai_partek') {
                document.getElementById('kasus_tidak_sesuai_partek').checked = true;
                toggleSkenarioPartek(true);
            } else {
                document.getElementById('kasus_tanpa_isr').checked = true;
                toggleSkenarioPartek(false);
            }

            document.getElementById('form_spt_number').value = d.spt_number || '';
            document.getElementById('form_spt_date').value = d.spt_date || '';
            document.getElementById('form_location').value = d.location || '';
            document.getElementById('form_date_monitored').value = d.date_monitored || '';

            document.getElementById('form_pihak2_nama').value = d.pihak2.nama || '';
            document.getElementById('form_pihak2_nik').value = d.pihak2.nik || '';
            document.getElementById('form_target_name').value = d.pihak2.perusahaan || res.target_name || '';
            document.getElementById('form_pihak2_jabatan').value = d.pihak2.jabatan || '';
            document.getElementById('form_pihak2_alamat').value = d.pihak2.alamat || '';

            document.getElementById('form_frequency').value = d.frekuensi || res.frequency || '';
            document.getElementById('form_detail_partek').value = d.detail_partek || '';

            document.getElementById('form_tgl_klarifikasi').value = d.tgl_klarifikasi || '';
            document.getElementById('form_waktu_klarifikasi').value = d.waktu_klarifikasi || '';
            document.getElementById('form_tempat_klarifikasi').value = d.tempat_klarifikasi || '';

            document.getElementById('form_no_undangan').value = d.no_undangan || '';
            document.getElementById('form_no_teguran').value = d.no_teguran || '';
            document.getElementById('form_no_ba_penghentian').value = d.no_ba_penghentian || '';
            document.getElementById('form_no_ba_penyegelan').value = d.no_ba_penyegelan || '';
            document.getElementById('form_no_ba_kesanggupan').value = d.no_ba_kesanggupan || '';
            document.getElementById('form_no_ba_serah_terima').value = d.no_ba_serah_terima || '';

            // Perangkat
            const tbody = document.getElementById('tbodyPerangkat');
            tbody.innerHTML = '';
            if (d.perangkat_list && d.perangkat_list.length > 0) {
                d.perangkat_list.forEach(p => {
                    const tr = document.createElement('tr');
                    tr.innerHTML = `
                        <td><input type="text" name="perangkat_jenis[]" class="form-control form-control-sm" value="${p.jenis || ''}" required></td>
                        <td><input type="text" name="perangkat_merk[]" class="form-control form-control-sm" value="${p.merk_type || ''}"></td>
                        <td><input type="text" name="perangkat_freq[]" class="form-control form-control-sm" value="${p.frekuensi || ''}"></td>
                        <td>
                            <select name="perangkat_lokasi[]" class="form-select form-select-sm">
                                <option value="Lokasi Stasiun Pemancar" ${p.lokasi_segel === 'Lokasi Stasiun Pemancar' ? 'selected' : ''}>Lokasi Stasiun Pemancar</option>
                                <option value="Dibawa ke Kantor Balai Monitor SFR Samarinda" ${p.lokasi_segel !== 'Lokasi Stasiun Pemancar' ? 'selected' : ''}>Dibawa ke Kantor Balai Monitor Samarinda</option>
                            </select>
                        </td>
                        <td class="text-center"><button type="button" class="btn btn-danger btn-xs p-1" onclick="hapusBarisPerangkat(this)"><i class="fa fa-trash"></i></button></td>
                    `;
                    tbody.appendChild(tr);
                });
            } else {
                tambahBarisPerangkat();
            }

            // SFR Items Lampiran
            const tbodySfr = document.getElementById('tbodySfrItems');
            if (tbodySfr) {
                tbodySfr.innerHTML = '';
                if (d.sfr_items && d.sfr_items.length > 0) {
                    d.sfr_items.forEach(item => {
                        tambahBarisSfrItem(item);
                    });
                } else {
                    tambahBarisSfrItem();
                }
            }

            const modal = new bootstrap.Modal(document.getElementById('modalFormPenertiban'));
            modal.show();
        });
}

// Simpan Data Penertiban via AJAX
function simpanDataPenertiban(e) {
    e.preventDefault();
    const btn = document.getElementById('btnSubmitFormPenertiban');
    btn.disabled = true;
    btn.innerHTML = '<i class="fa fa-spinner fa-spin me-1.5"></i> Menyimpan...';

    const form = document.getElementById('formPenertibanSfr');
    const formData = new FormData(form);

    fetch('api/penertiban_api.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(res => {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa fa-save me-1.5"></i> Simpan &amp; Terbitkan Berkas';

        if (res.success) {
            const modalForm = bootstrap.Modal.getInstance(document.getElementById('modalFormPenertiban'));
            if (modalForm) modalForm.hide();
            
            // Reload page with success alert
            window.location.href = 'monitoring_penertiban_frekuensi.php?success=' + encodeURIComponent(res.message);
        } else {
            alert(res.message || 'Gagal menyimpan data.');
        }
    })
    .catch(err => {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa fa-save me-1.5"></i> Simpan &amp; Terbitkan Berkas';
        alert('Terjadi kesalahan jaringan: ' + err.message);
    });
}

// Cetak Lembar Aktif
function cetakDocAktif() {
    const activeTab = document.querySelector('#tabDocsContent .tab-pane.active');
    if (!activeTab) return;
    const activeDoc = activeTab.querySelector('.penertiban-doc-sheet');
    if (!activeDoc) return;

    printSnippetNode(activeDoc, 'Dokumen Penertiban SFR');
}

// Cetak Bundle Semua Dokumen
function cetakBundleSemuaDoc() {
    const bundle = document.getElementById('docBundleHiddenContainer');
    if (!bundle) return;
    printSnippetNode(bundle, 'Berkas Bundle Penertiban SFR - Balai Monitor Samarinda');
}

function printSnippetNode(node, title) {
    const win = window.open('', '', 'left=0,top=0,width=850,height=900,toolbar=0,scrollbars=0,status=0');
    win.document.write('<html><head><title>' + title + '</title>');
    win.document.write('<link rel="stylesheet" href="assets/css/style.min.css">');
    win.document.write('<style>');
    win.document.write('body { background: #fff !important; margin: 0; padding: 20px; color: #111827; font-family: Arial, Helvetica, sans-serif; font-size: 11pt; }');
    win.document.write('.penertiban-doc-sheet { box-shadow: none !important; padding: 0 !important; width: 100% !important; max-width: 100% !important; }');
    win.document.write('@media print { body { padding: 0; } .page-break { page-break-after: always; break-after: page; } }');
    win.document.write('</style>');
    win.document.write('</head><body>');
    win.document.write(node.innerHTML);
    win.document.write('</body></html>');
    win.document.close();
    win.focus();
    setTimeout(() => {
        win.print();
        win.close();
    }, 500);
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
