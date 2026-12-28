<?php
// kegiatan_monitoring.php
// Halaman Khusus 11 Kegiatan Monitoring Lapangan — Balmon Kelas I Samarinda
require_once __DIR__ . '/includes/auth.php';
requireAuth();

if (file_exists(__DIR__ . '/includes/reporting_apps.php')) {
    require_once __DIR__ . '/includes/reporting_apps.php';
}
require_once __DIR__ . '/includes/modules/monitoring_year_helper.php';
require_once __DIR__ . '/includes/app_vault_helper.php';
require_once __DIR__ . '/includes/modules/custom_animated_icons.php';

$pdo = getDbConnection();
$vaultSummary = vaultGetSummary($pdo);
$currentUser = currentUser();
$selectedYear = monGetSelectedYear();
$availableYears = monGetAvailableYears();
$isPickYearMode = isset($_GET['pick_year']) && $_GET['pick_year'] === '1';
$pageTitle = $isPickYearMode ? "Pilih Tahun — Data Kegiatan Monitoring" : "Data Kegiatan Monitoring";

$catPages = [
    1  => 'monitoring_spektrum.php',
    2  => 'monitoring_microwavelink.php',
    3  => 'monitoring_radio_fm.php',
    4  => 'monitoring_tv_digital.php',
    5  => 'monitoring_hf.php',
    6  => 'monitoring_alat.php',
    7  => 'monitoring_penertiban_frekuensi.php',
    8  => 'monitoring_penertiban_alat.php',
    9  => 'monitoring_penugasan_lainnya.php',
    10 => 'monitoring_penanganan_gangguan.php',
    11 => 'monitoring_kualitas_layanan.php',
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

$stmtCats = $pdo->query("SELECT * FROM monitoring_categories ORDER BY id ASC");
$categories = $stmtCats->fetchAll(PDO::FETCH_ASSOC);

$totalRealized = 0;
$totalVerified = 0;
$totalPending = 0;
$totalRevision = 0;

foreach ($categories as &$cat) {
    $stmtC = $pdo->prepare("
        SELECT 
            COUNT(*) as total_count,
            SUM(CASE WHEN status = 'verified' THEN 1 ELSE 0 END) as verified_count,
            SUM(CASE WHEN status = 'submitted' THEN 1 ELSE 0 END) as submitted_count,
            SUM(CASE WHEN status = 'revision' THEN 1 ELSE 0 END) as revision_count
        FROM monitoring_reports
        WHERE category_id = ? AND " . sqlYear('date_monitored') . " = ?
    ");
    $stmtC->execute([$cat['id'], (string)$selectedYear]);
    $counts = $stmtC->fetch(PDO::FETCH_ASSOC);

    $cat['realized'] = (int)($counts['total_count'] ?? 0);
    $cat['verified'] = (int)($counts['verified_count'] ?? 0);
    $cat['pending']  = (int)($counts['submitted_count'] ?? 0);
    $cat['revision'] = (int)($counts['revision_count'] ?? 0);

    $totalRealized += $cat['realized'];
    $totalVerified += $cat['verified'];
    $totalPending  += $cat['pending'];
    $totalRevision += $cat['revision'];
}
unset($cat);

// Data Multi-Tahun untuk halaman Pilih Tahun (?pick_year=1) seperti PK
$yearHubCards = [];
if ($isPickYearMode) {
    foreach ($availableYears as $ym) {
        $yr = (int)$ym['year'];
        $stmtYr = $pdo->prepare("
            SELECT 
                category_id,
                COUNT(*) as total_count,
                SUM(CASE WHEN status = 'verified' THEN 1 ELSE 0 END) as verified_count,
                SUM(CASE WHEN status = 'submitted' THEN 1 ELSE 0 END) as submitted_count
            FROM monitoring_reports
            WHERE " . sqlYear('date_monitored') . " = ?
            GROUP BY category_id
        ");
        $stmtYr->execute([(string)$yr]);
        $byCat = [];
        $yrTotal = 0; $yrVer = 0; $yrPend = 0; $activeCats = 0;
        foreach ($stmtYr->fetchAll(PDO::FETCH_ASSOC) as $yrRow) {
            $cid = (int)$yrRow['category_id'];
            $byCat[$cid] = (int)$yrRow['total_count'];
            $yrTotal += (int)$yrRow['total_count'];
            $yrVer   += (int)$yrRow['verified_count'];
            $yrPend  += (int)$yrRow['submitted_count'];
            if ((int)$yrRow['total_count'] > 0) $activeCats++;
        }
        $yrPct = $yrTotal > 0 ? round(($yrVer / $yrTotal) * 100, 1) : 0;
        $yearHubCards[] = [
            'year' => $yr,
            'title' => $ym['title'] ?: "Kegiatan Monitoring TA $yr",
            'legal_basis' => $ym['legal_basis'] ?: "Target Pengawasan Spektrum & APT TA $yr",
            'status' => $ym['status'] ?: ($yr == 2026 ? 'active' : 'planning'),
            'description' => $ym['description'] ?: "Rekapitulasi 11 kegiatan monitoring lapangan Tahun Anggaran $yr.",
            'total_reports' => $yrTotal,
            'verified_reports' => $yrVer,
            'pending_reports' => $yrPend,
            'active_cats' => $activeCats,
            'pct_verified' => $yrPct,
            'by_cat' => $byCat,
        ];
    }
}

require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/nav_header.php';
require_once __DIR__ . '/includes/chatbox.php';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<style>
.km-header-bar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    margin-bottom: 20px;
}

.km-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
}

@media (max-width: 1399.98px) {
    .km-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
}

@media (max-width: 991.98px) {
    .km-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}

@media (max-width: 575.98px) {
    .km-grid { grid-template-columns: 1fr; }
}

.km-card {
    background: #FFFFFF;
    border: 1px solid var(--mr-card-border, #E2E8F0);
    border-radius: 20px;
    padding: 18px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 14px;
    box-shadow: 0 6px 20px rgba(10, 22, 40, 0.04);
    border-top: 4px solid var(--card-accent, #0070E0);
    transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
}

.km-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 12px 26px rgba(0, 112, 224, 0.1);
}

body[data-theme-version="dark"] .km-card {
    background: #11192B;
    border-color: rgba(148, 163, 184, 0.16);
    border-top-color: var(--card-accent, #0070E0);
}

.km-card-head {
    display: flex;
    align-items: flex-start;
    gap: 12px;
}

.km-icon-box {
    width: 42px;
    height: 42px;
    border-radius: 13px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    color: #FFFFFF;
    flex-shrink: 0;
}

.km-card-title {
    font-size: 14.5px;
    font-weight: 800;
    line-height: 1.3;
    margin: 0 0 3px;
}

.km-card-sub {
    font-size: 11.5px;
    color: #64748B;
    line-height: 1.35;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    min-height: 2.7em;
}

.km-mini-stats {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 8px;
}

.km-mini-box {
    background: #F8FAFC;
    border: 1px solid #E2E8F0;
    border-radius: 11px;
    padding: 8px 10px;
}

body[data-theme-version="dark"] .km-mini-box {
    background: #0B1220;
    border-color: rgba(148, 163, 184, 0.15);
}

.km-actions-row {
    display: flex;
    align-items: center;
    gap: 8px;
}

.km-app-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    height: 36px;
    padding: 0 11px;
    border-radius: 12px;
    font-size: 11.5px;
    font-weight: 700;
    white-space: nowrap;
    flex-shrink: 0;
    cursor: pointer;
    transition: all 0.18s ease;
    text-decoration: none !important;
}

.km-app-btn:hover {
    filter: brightness(0.95);
    transform: translateY(-1px);
}

.km-cta-btn {
    flex: 1 1 auto;
    min-width: 0;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 6px;
    height: 36px;
    padding: 0 12px;
    border-radius: 12px;
    background: #F1F5F9;
    color: #0F172A;
    font-size: 12px;
    font-weight: 800;
    white-space: nowrap;
    text-decoration: none !important;
    transition: all 0.18s ease;
}

.km-cta-btn:hover {
    background: var(--card-accent, #0070E0);
    color: #FFFFFF !important;
}

body[data-theme-version="dark"] .km-cta-btn {
    background: #0B1220;
    color: #E2E8F0;
}

.km-list-row {
    background: #FFFFFF;
    border: 1px solid var(--mr-card-border, #E2E8F0);
    border-radius: 16px;
    padding: 13px 16px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    text-decoration: none !important;
    color: inherit;
    transition: border-color 0.18s ease, transform 0.18s ease;
}

.km-list-row:hover {
    border-color: #0070E0;
    transform: translateX(3px);
}

body[data-theme-version="dark"] .km-list-row {
    background: #11192B;
    border-color: rgba(148, 163, 184, 0.16);
}
.km-year-card {
    position: relative;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    height: 100%;
    border-radius: 22px;
    padding: 24px;
    background: var(--mr-surface, #FFFFFF);
    border: 1.5px solid var(--mr-border, #E2E8F0);
    box-shadow: 0 10px 28px rgba(10, 22, 40, 0.05);
    text-decoration: none !important;
    color: inherit;
    overflow: hidden;
    transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease;
}
.km-year-card::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 5px;
    background: var(--ck-accent, #0070E0);
}
.km-year-card:hover {
    transform: translateY(-5px);
    border-color: var(--ck-accent, #0070E0);
    box-shadow: 0 18px 36px -10px rgba(0, 112, 224, 0.2);
}
body[data-theme-version="dark"] .km-year-card {
    background: #11192B;
    border-color: rgba(148, 163, 184, 0.18);
}
.km-year-num {
    font-family: 'Comfortaa', 'Plus Jakarta Sans', sans-serif !important;
    font-size: 2.4rem;
    font-weight: 700;
    line-height: 1;
    color: var(--mr-ink, #0B1E38);
}
.km-year-score-box {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 14px 16px;
    border-radius: 16px;
    background: var(--mr-surface-inset, #F4F7FB);
    border: 1px solid var(--mr-border, #DCE7F5);
    margin: 14px 0;
}

/* Kartu ke-12 Khusus: Akun Aplikasi (Tampil Menonjol & Eksklusif) */
.km-card.km-card-vault {
    background: linear-gradient(145deg, #0B1D33 0%, #0E3A4A 54%, #0F766E 100%) !important;
    border: 1px solid rgba(251, 191, 36, 0.35) !important;
    border-top: 4px solid #F59E0B !important;
    color: #FFFFFF !important;
    box-shadow: 0 12px 28px rgba(11, 29, 51, 0.22), 0 0 0 1px rgba(20, 184, 166, 0.16) !important;
}
.km-card.km-card-vault:hover {
    transform: translateY(-4px);
    box-shadow: 0 18px 34px rgba(15, 118, 110, 0.32), 0 0 0 1.5px rgba(251, 191, 36, 0.55) !important;
}
.km-card-vault .km-vault-code {
    color: #FCD34D !important;
    letter-spacing: 0.06em;
}
.km-card-vault .km-card-title {
    color: #FFFFFF !important;
}
.km-card-vault .km-card-sub {
    color: rgba(226, 232, 240, 0.86) !important;
}
.km-card-vault .km-mini-box {
    background: rgba(255, 255, 255, 0.10) !important;
    border-color: rgba(255, 255, 255, 0.18) !important;
    backdrop-filter: blur(6px);
}
.km-card-vault .km-mini-lbl {
    color: rgba(226, 232, 240, 0.80) !important;
}
.km-card-vault .km-mini-val {
    color: #FFFFFF !important;
}
.km-card-vault .km-mini-val-accent {
    color: #5EEAD4 !important;
}
.km-card-vault .km-cta-btn {
    background: linear-gradient(135deg, #F59E0B 0%, #FBBF24 100%) !important;
    color: #0F172A !important;
    box-shadow: 0 4px 12px rgba(245, 158, 11, 0.32);
}
.km-card-vault .km-cta-btn:hover {
    background: linear-gradient(135deg, #FBBF24 0%, #FDE68A 100%) !important;
    color: #0F172A !important;
    transform: translateY(-1px);
}

/* Brankas Akun Aplikasi Modal Styles */
.km-vault-list {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
}
@media (max-width: 767.98px) {
    .km-vault-list {
        grid-template-columns: 1fr;
    }
}
.km-vault-item {
    background: var(--mr-surface-inset, #F8FAFC);
    border: 1px solid var(--mr-border, #E2E8F0);
    border-left: 4px solid var(--v-accent, #1D4ED8);
    border-radius: 14px;
    padding: 13px 14px;
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.km-vault-field {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding: 6px 9px;
    border-radius: 9px;
    background: var(--mr-surface, #FFFFFF);
    border: 1px solid var(--mr-border, #E2E8F0);
}
.km-vault-val {
    font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, monospace;
    font-size: 11.5px;
    font-weight: 600;
    color: var(--mr-ink, #0F172A);
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.km-vault-act-btn {
    border: none;
    background: transparent;
    color: var(--mr-muted, #64748B);
    padding: 2px 5px;
    border-radius: 6px;
    cursor: pointer;
    font-size: 11.5px;
    transition: all .14s ease;
    flex-shrink: 0;
}
.km-vault-act-btn:hover {
    background: rgba(29, 78, 216, 0.1);
    color: var(--mr-accent, #1D4ED8);
}
.km-vault-form-box {
    background: var(--mr-surface-inset, #F8FAFC);
    border: 1.5px solid var(--mr-accent, #1D4ED8);
    border-radius: 14px;
    padding: 14px 16px;
}
</style>

<div class="content-body" style="min-height: 75vh;">
    <div class="container-fluid">

        <?php if ($isPickYearMode): ?>
            <!-- HALAMAN PILIH TAHUN KEGIATAN MONITORING (SEPERTI PK) -->
            <div class="km-header-bar">
                <div class="d-flex flex-wrap align-items-center gap-2.5">
                    <a href="kegiatan_monitoring.php?year=<?= (int)$selectedYear ?>" class="mr-nav-pill-btn">
                        <i class="fa-solid fa-arrow-left"></i> Kembali (TA <?= (int)$selectedYear ?>)
                    </a>
                    <div>
                        <h2 class="font-comfortaa fw-bold mb-0 fs-19">Pilih Tahun — 11 Kegiatan Monitoring</h2>
                        <small class="text-muted fs-12">Pilih Tahun Anggaran untuk membuka rekap &amp; laporan seluruh 11 kegiatan monitoring lapangan</small>
                    </div>
                </div>
                <a href="capaian_kinerja.php" class="mr-nav-pill-btn">
                    <i class="fa-solid fa-bullseye text-warning"></i> Kelola Tahun di PK
                </a>
            </div>

            <div class="row g-4 mb-4">
                <?php foreach ($yearHubCards as $yc):
                    $st = $yc['status'];
                    $accent = $st === 'active' ? '#0070E0' : ($st === 'archived' ? '#0F766E' : '#0284C7');
                    $statusLabel = $st === 'active' ? 'Tahun Berjalan · Aktif' : ($st === 'archived' ? 'Arsip · Tutup Buku' : 'Perencanaan · Proyeksi');
                    $badgeBg = $st === 'active' ? 'rgba(16,185,129,0.14)' : 'rgba(2,132,199,0.12)';
                    $badgeClr = $st === 'active' ? '#059669' : '#0284C7';
                    $colCls = count($yearHubCards) === 2 ? 'col-xl-6 col-lg-6' : (count($yearHubCards) === 1 ? 'col-12' : 'col-xl-4 col-lg-6');
                ?>
                    <div class="<?= $colCls ?>">
                        <a href="kegiatan_monitoring.php?year=<?= (int)$yc['year'] ?>" class="km-year-card" style="--ck-accent: <?= $accent ?>;">
                            <div>
                                <div class="d-flex align-items-start justify-content-between gap-2 mb-3">
                                    <div>
                                        <div class="fs-11 fw-bold text-uppercase text-muted mb-1">Tahun Anggaran</div>
                                        <div class="km-year-num"><?= (int)$yc['year'] ?></div>
                                    </div>
                                    <span class="badge rounded-pill px-3 py-1.5 fs-11 fw-bold" style="background: <?= $badgeBg ?>; color: <?= $badgeClr ?>;">
                                        <?= $statusLabel ?>
                                    </span>
                                </div>
                                <h4 class="fw-bold fs-16 mb-1"><?= htmlspecialchars($yc['title']) ?></h4>
                                <div class="fs-11.5 fw-semibold text-primary mb-2">
                                    <i class="fa-solid fa-file-contract me-1"></i><?= htmlspecialchars($yc['legal_basis']) ?>
                                </div>
                                <p class="text-muted fs-12 mb-0"><?= htmlspecialchars($yc['description']) ?></p>

                                <div class="km-year-score-box">
                                    <div>
                                        <div class="fs-10.5 fw-bold text-uppercase text-muted mb-1">Laporan Masuk</div>
                                        <div class="fs-24 fw-bold font-monospace" style="color: <?= $accent ?>;"><?= number_format($yc['total_reports']) ?></div>
                                    </div>
                                    <div class="text-center">
                                        <div class="fs-10.5 fw-bold text-uppercase text-muted mb-1">Terverifikasi</div>
                                        <div class="fs-20 fw-bold font-monospace text-success"><?= number_format($yc['verified_reports']) ?> <small class="fs-11">(<?= $yc['pct_verified'] ?>%)</small></div>
                                    </div>
                                    <div class="text-end">
                                        <div class="fs-10.5 fw-bold text-uppercase text-muted mb-1">Kategori Aktif</div>
                                        <div class="fs-20 fw-bold font-monospace"><?= $yc['active_cats'] ?> / <?= count($categories) ?></div>
                                    </div>
                                </div>

                                <div class="d-flex flex-wrap gap-1.5 mb-3">
                                    <?php foreach ($categories as $idx => $catMeta):
                                        $cCnt = $yc['by_cat'][(int)$catMeta['id']] ?? 0;
                                        $cClr = $cCnt > 0 ? '#059669' : '#64748B';
                                        $cBg = $cCnt > 0 ? 'rgba(16,185,129,0.12)' : 'rgba(148,163,184,0.12)';
                                    ?>
                                        <span class="badge rounded-2 px-2 py-1 fs-10.5 font-monospace fw-bold" style="background: <?= $cBg ?>; color: <?= $cClr ?>;">
                                            #<?= (int)$catMeta['id'] ?>: <?= $cCnt ?>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <div class="km-cta-btn text-white" style="background: <?= $accent ?>; border-color: <?= $accent ?>;">
                                <span>Buka 11 Kegiatan TA <?= (int)$yc['year'] ?></span>
                                <i class="fa-solid fa-arrow-right"></i>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>

        <!-- Header Halaman 11 Kegiatan Monitoring -->
        <div class="km-header-bar">
            <div class="d-flex flex-wrap align-items-center gap-2.5">
                <div>
                    <h2 class="font-comfortaa fw-bold mb-0 fs-19">
                        Data Kegiatan Monitoring
                    </h2>
                </div>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <div class="mr-year-group" title="Pilih Tahun Kegiatan">
                    <?php foreach ($availableYears as $ay): $yrVal = (int)$ay['year']; ?>
                        <a href="kegiatan_monitoring.php?year=<?= $yrVal ?>" class="mr-year-chip <?= ($yrVal === $selectedYear) ? 'active' : '' ?>">
                            TA <?= $yrVal ?>
                        </a>
                    <?php endforeach; ?>
                </div>

                <div class="btn-group p-1 rounded-pill border bg-light" role="group">
                    <button type="button" class="btn btn-xs rounded-circle d-inline-flex align-items-center justify-content-center btn-view-toggle active" id="kmBtnGrid" onclick="setKmView('grid')" title="Tampilan Kartu" style="width: 30px; height: 30px;">
                        <i class="fa-solid fa-border-all fs-12"></i>
                    </button>
                    <button type="button" class="btn btn-xs rounded-circle d-inline-flex align-items-center justify-content-center btn-view-toggle" id="kmBtnList" onclick="setKmView('list')" title="Tampilan Daftar" style="width: 30px; height: 30px;">
                        <i class="fa-solid fa-list-ul fs-12"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- GRID VIEW: AKUN APLIKASI (KIRI ATAS) + 11 CARD KEGIATAN MONITORING -->
        <!-- MOBILE APP LAUNCHER GRID (Android/iOS Style — hanya tampil di HP <= 767px) -->
        <?php
        $kmMobileNames = [
            1  => 'Mon SFR',
            2  => 'Microwavelink',
            3  => 'Radio FM',
            4  => 'TV Digital',
            5  => 'Mon HF',
            6  => 'Mon APT',
            7  => 'Penertiban SFR',
            8  => 'Penertiban APT',
            9  => 'Tugas Lain',
            10 => 'Gangguan',
            11 => 'Kualitas QoS',
        ];
        ?>
        <section class="mr-mobile-app-launcher km-mobile-launcher" id="kmMobileLauncher" aria-label="Kegiatan Monitoring Mobile">
            <div class="mr-mobile-app-head">
                <span class="mr-mobile-app-title"><i class="fa-solid fa-tower-broadcast me-1 text-primary"></i> Kegiatan Monitoring</span>
                <span class="mr-mobile-app-sub">TA <?= (int)$selectedYear ?></span>
            </div>
            <div class="mr-mobile-app-grid">
                <a href="javascript:void(0);" onclick="openAppVaultModal()" class="mr-app-tile">
                    <span class="mr-app-squircle">
                        <?= renderCustomCategoryIcon('vault', 52) ?>
                    </span>
                    <span class="mr-app-label">Akun App</span>
                </a>
                <?php foreach ($categories as $cat):
                    $catId = (int)$cat['id'];
                    $pageLink = monAppendYearParam($catPages[$catId] ?? 'verification.php', $selectedYear);
                    $accentColor = 'var(--mr-accent, #0070E0)';
                    $realized = (int)$cat['realized'];
                    $lbl = $kmMobileNames[$catId] ?? ($cat['short_title'] ?: $cat['name']);
                ?>
                    <a href="<?= $pageLink ?>" class="mr-app-tile" title="<?= htmlspecialchars($cat['name']) ?>">
                        <span class="mr-app-squircle" style="background: var(--mr-accent-soft, rgba(0, 112, 224, 0.10)); border: 1px solid var(--mr-border, #e2e8f0); color: var(--mr-accent, #0070E0);">
                            <i class="material-symbols-outlined" style="font-size: 26px;"><?= htmlspecialchars($cat['material_icon'] ?? 'sensors') ?></i>
                        </span>
                        <span class="mr-app-label"><?= htmlspecialchars($lbl) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>

        <div class="km-grid" id="kmViewGrid">
            <!-- KARTU UTAMA (KIRI ATAS): BRANKAS AKSES AKUN APLIKASI PELAPORAN BALMON SAMARINDA -->
            <article class="km-card km-card-vault" style="--card-accent: #F59E0B;">
                <div class="d-flex flex-column gap-3">
                    <div class="d-flex justify-content-between align-items-center gap-2">
                        <span class="font-mono-code fs-10.5 fw-bold km-vault-code">AKUN-APP</span>
                    </div>

                    <div class="km-card-head">
                        <div class="km-icon-box" style="background: linear-gradient(135deg, #F59E0B 0%, #FBBF24 100%); color: #0F172A; box-shadow: 0 4px 12px rgba(245, 158, 11, 0.35);">
                            <i class="fa-solid fa-key" style="font-size: 18px;"></i>
                        </div>
                        <div class="overflow-hidden flex-grow-1">
                            <h3 class="km-card-title">Akun Aplikasi</h3>
                            <div class="km-card-sub">
                                Akses username &amp; password ROL, APSTARD, SMART, MOSFET, Lapor Gangguan, Smart Monitor
                            </div>
                        </div>
                    </div>

                    <div class="km-mini-stats">
                        <div class="km-mini-box">
                            <div class="km-mini-lbl fs-10 fw-bold text-uppercase">Aplikasi</div>
                            <div class="fs-17 fw-extrabold km-mini-val" id="kmVaultTotalCnt"><?= (int)($vaultSummary['total'] ?? 6) ?></div>
                        </div>
                        <div class="km-mini-box">
                            <div class="km-mini-lbl fs-10 fw-bold text-uppercase">Akun Terisi</div>
                            <div class="fs-17 fw-extrabold km-mini-val-accent" id="kmVaultConfiguredCnt"><?= (int)($vaultSummary['configured'] ?? 0) ?></div>
                        </div>
                    </div>
                </div>

                <div class="km-actions-row">
                    <button type="button" class="km-cta-btn border-0" onclick="openAppVaultModal()">
                        <span class="text-truncate"><i class="fa-solid fa-shield-halved me-2"></i>Buka Akses Akun</span>
                        <i class="fa-solid fa-arrow-right flex-shrink-0"></i>
                    </button>
                </div>
            </article>

            <?php foreach ($categories as $idx => $cat):
                $catId = (int)$cat['id'];
                $pageLink = monAppendYearParam($catPages[$catId] ?? 'verification.php', $selectedYear);
                $accentColor = 'var(--mr-accent, #0070E0)';
                $realized = (int)$cat['realized'];
                $verified = (int)$cat['verified'];
                $pending  = (int)$cat['pending'];
                $cardCode = sprintf('KTG-%02d', $idx + 1);
                $cardApp = function_exists('getAppForCategory') ? getAppForCategory($catId) : null;
            ?>
                <article class="km-card" style="--card-accent: <?= $accentColor ?>;">
                    <div class="d-flex flex-column gap-3">
                        <div class="d-flex justify-content-between align-items-center gap-2">
                            <span class="font-mono-code fs-10.5 fw-bold text-muted"><?= $cardCode ?></span>
                        </div>

                        <div class="km-card-head">
                            <div class="km-icon-box" style="background: var(--mr-accent-soft, rgba(0, 112, 224, 0.10)); color: var(--mr-accent, #0070E0); border: 1px solid var(--mr-border, #e2e8f0); box-shadow: none; width: 42px; height: 42px; border-radius: 12px;">
                                <i class="material-symbols-outlined" style="font-size: 22px;"><?= htmlspecialchars($cat['material_icon'] ?? 'sensors') ?></i>
                            </div>
                            <div class="overflow-hidden flex-grow-1">
                                <h3 class="km-card-title" title="<?= htmlspecialchars($cat['name']) ?>">
                                    <?= htmlspecialchars($cat['short_title'] ?: $cat['name']) ?>
                                </h3>
                                <div class="km-card-sub" title="<?= htmlspecialchars($cat['name']) ?>">
                                    <?= htmlspecialchars($cat['name']) ?>
                                </div>
                            </div>
                        </div>

                        <div class="km-mini-stats">
                            <div class="km-mini-box">
                                <div class="text-muted fs-10 fw-bold text-uppercase">Laporan Masuk</div>
                                <div class="fs-17 fw-extrabold"><?= $realized ?></div>
                            </div>
                            <div class="km-mini-box">
                                <div class="text-success fs-10 fw-bold text-uppercase">Terverifikasi</div>
                                <div class="fs-17 fw-extrabold text-success"><?= $verified ?></div>
                            </div>
                        </div>
                    </div>

                    <div class="km-actions-row">
                        <?php if ($cardApp):
                            $shortAppLabel = trim((string)preg_replace('/\s*\(.*?\)\s*/', '', (string)$cardApp['badge']));
                            if ($shortAppLabel === '') $shortAppLabel = (string)$cardApp['badge'];
                        ?>
                            <button type="button"
                                    onclick="window.open('<?= htmlspecialchars($cardApp['url']) ?>', '_blank');"
                                    class="km-app-btn"
                                    title="<?= htmlspecialchars($cardApp['badge']) ?>"
                                    style="background: var(--mr-accent-soft, rgba(0, 112, 224, 0.08)); color: var(--mr-accent, #0070E0); border: 1px solid var(--mr-border-strong, #cbd5e1);">
                                <span><?= htmlspecialchars($shortAppLabel) ?></span>
                                <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 10px;"></i>
                            </button>
                        <?php endif; ?>
                        <a href="<?= $pageLink ?>" class="km-cta-btn">
                            <span class="text-truncate">Buka Kegiatan</span>
                            <i class="fa-solid fa-arrow-right flex-shrink-0"></i>
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <!-- LIST VIEW -->
        <div class="d-flex flex-column gap-2.5 d-none" id="kmViewList">
            <a href="javascript:void(0);" onclick="openAppVaultModal()" class="km-list-row" style="border-left: 4px solid #F59E0B; background: linear-gradient(135deg, #0B1D33 0%, #0E3A4A 60%, #0F766E 100%); color: #FFFFFF;">
                <div class="d-flex align-items-center gap-3 overflow-hidden">
                    <div class="km-icon-box" style="width: 38px; height: 38px; border-radius: 11px; background: linear-gradient(135deg, #F59E0B 0%, #FBBF24 100%); color: #0F172A;">
                        <i class="fa-solid fa-key" style="font-size: 16px;"></i>
                    </div>
                    <div class="overflow-hidden">
                        <span class="font-mono-code fs-10 fw-bold" style="color: #FCD34D;">AKUN-APP</span>
                        <h6 class="fw-bold mb-0 fs-14 text-truncate text-white">Akses Akun Aplikasi Pelaporan Balmon Samarinda</h6>
                        <small class="fs-11" style="color: rgba(226, 232, 240, 0.85);">ROL, APSTARD, SMART, MOSFET, Lapor Gangguan, Smart Monitor (Terenkripsi AES-256)</small>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-4 flex-shrink-0">
                    <div class="text-center">
                        <div class="fs-10 fw-bold" style="color: rgba(226, 232, 240, 0.8);">APLIKASI</div>
                        <div class="fw-extrabold fs-16 text-white" id="kmVaultListTotalCnt"><?= (int)($vaultSummary['total'] ?? 6) ?></div>
                    </div>
                    <div class="text-center">
                        <div class="fs-10 fw-bold" style="color: #5EEAD4;">TERISI</div>
                        <div class="fw-extrabold fs-16" style="color: #5EEAD4;" id="kmVaultListConfiguredCnt"><?= (int)($vaultSummary['configured'] ?? 0) ?></div>
                    </div>
                    <i class="fa-solid fa-chevron-right fs-12" style="color: #FCD34D;"></i>
                </div>
            </a>

            <?php foreach ($categories as $idx => $cat):
                $catId = (int)$cat['id'];
                $pageLink = monAppendYearParam($catPages[$catId] ?? 'verification.php', $selectedYear);
                $accentColor = 'var(--mr-accent, #0070E0)';
                $realized = (int)$cat['realized'];
                $verified = (int)$cat['verified'];
                $pending  = (int)$cat['pending'];
            ?>
                <a href="<?= $pageLink ?>" class="km-list-row" style="border-left: 4px solid <?= $accentColor ?>;">
                    <div class="d-flex align-items-center gap-3 overflow-hidden">
                        <div class="km-icon-box" style="width: 38px; height: 38px; border-radius: 11px; background: <?= $accentColor ?>;">
                            <i class="material-symbols-outlined" style="font-size: 19px;"><?= htmlspecialchars($cat['material_icon'] ?? 'sensors') ?></i>
                        </div>
                        <div class="overflow-hidden">
                            <span class="font-mono-code fs-10 text-muted fw-bold"><?= sprintf('KTG-%02d', $idx + 1) ?></span>
                            <h6 class="fw-bold mb-0 fs-14 text-truncate"><?= htmlspecialchars($cat['name']) ?></h6>
                            <small class="text-muted fs-11">
                                <?= $realized === 0 ? "Belum ada laporan" : ($pending > 0 ? "$pending laporan menunggu verifikasi" : "$verified dari $realized laporan terverifikasi") ?>
                            </small>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-4 flex-shrink-0">
                        <div class="text-center">
                            <div class="text-muted fs-10 fw-bold">MASUK</div>
                            <div class="fw-extrabold fs-16"><?= $realized ?></div>
                        </div>
                        <div class="text-center">
                            <div class="text-success fs-10 fw-bold">VERIFIED</div>
                            <div class="fw-extrabold fs-16 text-success"><?= $verified ?></div>
                        </div>
                        <i class="fa-solid fa-chevron-right text-muted fs-12"></i>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

    </div>
</div>

<!-- ============================================================ -->
<!-- MODAL BRANKAS AKUN APLIKASI PELAPORAN (TERENKRIPSI AES-256)  -->
<!-- ============================================================ -->
<div class="modal fade mr-theme-modal" id="modalAppVault" tabindex="-1" aria-labelledby="modalAppVaultTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header border-bottom px-4 py-3">
                <div class="d-flex align-items-center gap-2.5">
                    <div class="mr-changelog-ico text-white" style="background: linear-gradient(135deg, #0F766E 0%, #14B8A6 100%);">
                        <i class="fa-solid fa-key"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold mb-0 fs-15" id="modalAppVaultTitle">Akses Akun Aplikasi Pelaporan</h5>
                        <div class="fs-11 text-muted">Akun Resmi Balmon Samarinda &bull; <span class="text-success fw-semibold"><i class="fa-solid fa-lock me-1"></i>Terenkripsi AES-256 Lokal</span></div>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4">
                <!-- Toolbar: Search + Tambah Aplikasi -->
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <div class="input-group input-group-sm" style="max-width: 280px;">
                        <span class="input-group-text bg-transparent"><i class="fa-solid fa-magnifying-glass fs-11 text-muted"></i></span>
                        <input type="text" id="vaultSearchInput" class="form-control" placeholder="Cari aplikasi (ROL, APSTARD...)" oninput="renderVaultItems()">
                    </div>
                    <button type="button" class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold" onclick="openVaultEditor(null)">
                        <i class="fa-solid fa-plus me-1"></i> Tambah Aplikasi
                    </button>
                </div>

                <!-- Inline Form Tambah / Edit Akun -->
                <div id="vaultEditorBox" class="km-vault-form-box mb-3 d-none">
                    <div class="d-flex justify-content-between align-items-center mb-2.5">
                        <h6 class="fw-bold mb-0 fs-13" id="vaultEditorHeading">Isi / Ubah Akun Aplikasi</h6>
                        <button type="button" class="btn-close btn-sm" onclick="closeVaultEditor()" aria-label="Tutup form"></button>
                    </div>
                    <form id="vaultEditorForm" onsubmit="return saveVaultItem(event)">
                        <input type="hidden" id="vfId" value="0">
                        <input type="hidden" id="vfColor" value="#1D4ED8">
                        <input type="hidden" id="vfIcon" value="fa-key">
                        <div class="row g-2">
                            <div class="col-md-5">
                                <label class="form-label fs-11 fw-bold mb-1">Nama Aplikasi <span class="text-danger">*</span></label>
                                <input type="text" id="vfName" class="form-control form-control-sm" placeholder="Contoh: ROL (New ROL)" required>
                            </div>
                            <div class="col-md-7">
                                <label class="form-label fs-11 fw-bold mb-1">Link / URL Login</label>
                                <input type="text" id="vfUrl" class="form-control form-control-sm" placeholder="https://...">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-11 fw-bold mb-1">Username / Email Akun</label>
                                <input type="text" id="vfUsername" class="form-control form-control-sm font-monospace" autocomplete="off" placeholder="Masukkan username akun dinas">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-11 fw-bold mb-1">Password</label>
                                <div class="input-group input-group-sm">
                                    <input type="password" id="vfPassword" class="form-control font-monospace" autocomplete="new-password" placeholder="Masukkan password">
                                    <button type="button" class="btn btn-outline-secondary" onclick="toggleVaultFormPwd()" title="Lihat / Sembunyikan Password">
                                        <i class="fa-regular fa-eye" id="vfPwdEyeIcon"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-11 fw-bold mb-1">Keterangan Singkat</label>
                                <input type="text" id="vfDesc" class="form-control form-control-sm" placeholder="Fungsi aplikasi">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fs-11 fw-bold mb-1">Catatan (Opsional)</label>
                                <input type="text" id="vfNotes" class="form-control form-control-sm" placeholder="Mis. OTP / kontak PIC">
                            </div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <button type="button" id="btnVaultDelete" class="btn btn-xs btn-outline-danger rounded-pill px-3 d-none" onclick="deleteVaultItem()">
                                <i class="fa-regular fa-trash-can me-1"></i> Hapus
                            </button>
                            <div class="d-flex gap-2 ms-auto">
                                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" onclick="closeVaultEditor()">Batal</button>
                                <button type="submit" id="btnVaultSave" class="btn btn-sm btn-primary rounded-pill px-4 fw-bold">
                                    <i class="fa-solid fa-lock me-1"></i> Simpan Terenkripsi
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Feedback Toast Inline -->
                <div id="vaultFeedback" class="alert py-2 px-3 fs-11.5 fw-semibold mb-3 d-none"></div>

                <!-- Daftar Akun Aplikasi -->
                <div id="vaultItemsContainer" class="km-vault-list">
                    <div class="text-center text-muted py-4 fs-12" style="grid-column: 1 / -1;">
                        <i class="fa-solid fa-spinner fa-spin me-1"></i> Memuat brankas akun...
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top px-4 py-2.5 d-flex justify-content-between align-items-center">
                <span class="fs-11 text-muted"><i class="fa-solid fa-user-shield me-1"></i>Dapat diakses seluruh petugas login &bull; Data tidak ikut ter-push ke Git</span>
                <button type="button" class="btn btn-sm btn-primary rounded-pill px-4 fw-semibold" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<script>
let kmVaultItems = [];
let kmVaultRevealed = {};

function kmEscHtml(s) {
    return String(s || '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m]));
}

function showVaultToast(msg, isError) {
    const el = document.getElementById('vaultFeedback');
    if (!el) return;
    el.className = 'alert py-2 px-3 fs-11.5 fw-semibold mb-3 ' + (isError ? 'alert-danger' : 'alert-success');
    el.innerHTML = '<i class="fa-solid ' + (isError ? 'fa-circle-exclamation' : 'fa-circle-check') + ' me-1.5"></i>' + kmEscHtml(msg);
    clearTimeout(el._t);
    el._t = setTimeout(() => el.classList.add('d-none'), 2600);
}

function syncVaultSummaryBadges(summary) {
    if (!summary) return;
    ['kmVaultTotalCnt', 'kmVaultListTotalCnt'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.textContent = String(summary.total || 0);
    });
    ['kmVaultConfiguredCnt', 'kmVaultListConfiguredCnt'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.textContent = String(summary.configured || 0);
    });
}

function openAppVaultModal() {
    const modalEl = document.getElementById('modalAppVault');
    if (modalEl && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
    loadVaultItems();
}

function loadVaultItems() {
    fetch('api/app_vault_api.php?action=list', { credentials: 'same-origin' })
        .then(r => r.json())
        .then(res => {
            if (!res || !res.ok) throw new Error((res && res.error) || 'Gagal memuat data.');
            kmVaultItems = res.items || [];
            syncVaultSummaryBadges(res.summary);
            renderVaultItems();
        })
        .catch(err => {
            const box = document.getElementById('vaultItemsContainer');
            if (box) box.innerHTML = '<div class="text-danger text-center py-3 fs-12" style="grid-column:1/-1;">' + kmEscHtml(err.message) + '</div>';
        });
}

function renderVaultItems() {
    const box = document.getElementById('vaultItemsContainer');
    if (!box) return;
    const q = (document.getElementById('vaultSearchInput')?.value || '').trim().toLowerCase();
    const list = kmVaultItems.filter(it => !q || (it.app_name + ' ' + it.app_desc + ' ' + it.username).toLowerCase().includes(q));

    if (list.length === 0) {
        box.innerHTML = '<div class="text-center text-muted py-4 fs-12" style="grid-column:1/-1;">Tidak ada aplikasi yang cocok.</div>';
        return;
    }

    let html = '';
    list.forEach(it => {
        const isRev = !!kmVaultRevealed[it.id];
        const hasU = it.username !== '';
        const hasP = it.password !== '';
        const pwdDisplay = hasP ? (isRev ? kmEscHtml(it.password) : '••••••••••••') : '<span class="text-muted fst-italic fw-normal">Belum diisi</span>';
        const usrDisplay = hasU ? kmEscHtml(it.username) : '<span class="text-muted fst-italic fw-normal">Belum diisi</span>';
        const openLink = it.app_url
            ? `<a href="${kmEscHtml(it.app_url)}" target="_blank" rel="noopener noreferrer" class="km-vault-act-btn" title="Buka ${kmEscHtml(it.app_name)}"><i class="fa-solid fa-arrow-up-right-from-square"></i></a>`
            : '';

        html += `
            <div class="km-vault-item" style="--v-accent:${kmEscHtml(it.accent_color)};">
                <div class="d-flex align-items-start justify-content-between gap-2">
                    <div class="d-flex align-items-center overflow-hidden" style="gap: 10px;">
                        <div class="km-icon-box" style="width:34px; height:34px; border-radius:10px; background:${kmEscHtml(it.accent_color)}; font-size:14px;">
                            <i class="fa-solid ${kmEscHtml(it.icon_class)}"></i>
                        </div>
                        <div class="overflow-hidden">
                            <div class="fw-bold fs-13 text-truncate">${kmEscHtml(it.app_name)}</div>
                            <div class="fs-10.5 text-muted text-truncate">${kmEscHtml(it.app_desc || it.app_url || '-')}</div>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-1 flex-shrink-0">
                        ${openLink}
                        <button type="button" class="km-vault-act-btn" onclick="openVaultEditor(${it.id})" title="Isi / Edit Akun">
                            <i class="fa-solid fa-pen-to-square"></i>
                        </button>
                    </div>
                </div>

                <div class="d-flex flex-column" style="gap: 6px;">
                    <div class="km-vault-field">
                        <div class="overflow-hidden flex-grow-1">
                            <div class="text-muted" style="font-size:9.5px; font-weight:700; text-transform:uppercase;">Username</div>
                            <div class="km-vault-val">${usrDisplay}</div>
                        </div>
                        ${hasU ? `<button type="button" class="km-vault-act-btn" onclick="copyVaultText(${it.id}, 'username')" title="Salin Username"><i class="fa-regular fa-copy"></i></button>` : ''}
                    </div>
                    <div class="km-vault-field">
                        <div class="overflow-hidden flex-grow-1">
                            <div class="text-muted" style="font-size:9.5px; font-weight:700; text-transform:uppercase;">Password</div>
                            <div class="km-vault-val">${pwdDisplay}</div>
                        </div>
                        ${hasP ? `
                            <button type="button" class="km-vault-act-btn" onclick="toggleVaultReveal(${it.id})" title="${isRev ? 'Sembunyikan' : 'Lihat Password'}">
                                <i class="fa-regular ${isRev ? 'fa-eye-slash' : 'fa-eye'}"></i>
                            </button>
                            <button type="button" class="km-vault-act-btn" onclick="copyVaultText(${it.id}, 'password')" title="Salin Password">
                                <i class="fa-regular fa-copy"></i>
                            </button>
                        ` : ''}
                    </div>
                    ${it.notes ? `<div class="fs-10.5 text-muted px-1"><i class="fa-solid fa-circle-info me-1"></i>${kmEscHtml(it.notes)}</div>` : ''}
                </div>
            </div>`;
    });
    box.innerHTML = html;
}

function toggleVaultReveal(id) {
    kmVaultRevealed[id] = !kmVaultRevealed[id];
    renderVaultItems();
}

function copyVaultText(id, field) {
    const it = kmVaultItems.find(x => x.id === id);
    if (!it || !it[field]) return;
    const label = field === 'password' ? 'Password' : 'Username';
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(it[field]).then(() => showVaultToast(label + ' ' + it.app_name + ' disalin ke clipboard.', false));
    } else {
        const ta = document.createElement('textarea');
        ta.value = it[field];
        document.body.appendChild(ta);
        ta.select();
        document.execCommand('copy');
        ta.remove();
        showVaultToast(label + ' ' + it.app_name + ' disalin ke clipboard.', false);
    }
}

function openVaultEditor(id) {
    const box = document.getElementById('vaultEditorBox');
    const delBtn = document.getElementById('btnVaultDelete');
    const heading = document.getElementById('vaultEditorHeading');
    const pwdInp = document.getElementById('vfPassword');
    if (pwdInp) pwdInp.type = 'password';
    const eyeIco = document.getElementById('vfPwdEyeIcon');
    if (eyeIco) eyeIco.className = 'fa-regular fa-eye';

    if (id) {
        const it = kmVaultItems.find(x => x.id === id);
        if (!it) return;
        document.getElementById('vfId').value = String(it.id);
        document.getElementById('vfName').value = it.app_name || '';
        document.getElementById('vfUrl').value = it.app_url || '';
        document.getElementById('vfUsername').value = it.username || '';
        document.getElementById('vfPassword').value = it.password || '';
        document.getElementById('vfDesc').value = it.app_desc || '';
        document.getElementById('vfNotes').value = it.notes || '';
        document.getElementById('vfColor').value = it.accent_color || '#1D4ED8';
        document.getElementById('vfIcon').value = it.icon_class || 'fa-key';
        if (heading) heading.textContent = 'Edit Akun — ' + it.app_name;
        if (delBtn) delBtn.classList.remove('d-none');
    } else {
        document.getElementById('vfId').value = '0';
        document.getElementById('vfName').value = '';
        document.getElementById('vfUrl').value = '';
        document.getElementById('vfUsername').value = '';
        document.getElementById('vfPassword').value = '';
        document.getElementById('vfDesc').value = '';
        document.getElementById('vfNotes').value = '';
        document.getElementById('vfColor').value = '#0F766E';
        document.getElementById('vfIcon').value = 'fa-key';
        if (heading) heading.textContent = 'Tambah Aplikasi Pelaporan Baru';
        if (delBtn) delBtn.classList.add('d-none');
    }
    if (box) {
        box.classList.remove('d-none');
        box.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
}

function closeVaultEditor() {
    const box = document.getElementById('vaultEditorBox');
    if (box) box.classList.add('d-none');
}

function toggleVaultFormPwd() {
    const inp = document.getElementById('vfPassword');
    const ico = document.getElementById('vfPwdEyeIcon');
    if (!inp) return;
    const show = inp.type === 'password';
    inp.type = show ? 'text' : 'password';
    if (ico) ico.className = 'fa-regular ' + (show ? 'fa-eye-slash' : 'fa-eye');
}

function saveVaultItem(e) {
    if (e) e.preventDefault();
    const btn = document.getElementById('btnVaultSave');
    if (btn) btn.disabled = true;

    const payload = {
        action: 'save',
        id: Number(document.getElementById('vfId').value || 0),
        app_name: document.getElementById('vfName').value.trim(),
        app_url: document.getElementById('vfUrl').value.trim(),
        username: document.getElementById('vfUsername').value.trim(),
        password: document.getElementById('vfPassword').value,
        app_desc: document.getElementById('vfDesc').value.trim(),
        notes: document.getElementById('vfNotes').value.trim(),
        accent_color: document.getElementById('vfColor').value,
        icon_class: document.getElementById('vfIcon').value
    };

    fetch('api/app_vault_api.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    })
    .then(r => r.json())
    .then(res => {
        if (!res || !res.ok) throw new Error((res && res.error) || 'Gagal menyimpan akun.');
        kmVaultItems = res.items || [];
        syncVaultSummaryBadges(res.summary);
        renderVaultItems();
        closeVaultEditor();
        showVaultToast('Akun ' + payload.app_name + ' berhasil disimpan terenkripsi.', false);
    })
    .catch(err => showVaultToast(err.message, true))
    .finally(() => { if (btn) btn.disabled = false; });

    return false;
}

function deleteVaultItem() {
    const id = Number(document.getElementById('vfId').value || 0);
    const name = document.getElementById('vfName').value || 'aplikasi ini';
    if (!id || !confirm('Hapus entri akun ' + name + ' dari brankas?')) return;

    fetch('api/app_vault_api.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'delete', id: id })
    })
    .then(r => r.json())
    .then(res => {
        if (!res || !res.ok) throw new Error((res && res.error) || 'Gagal menghapus.');
        kmVaultItems = res.items || [];
        syncVaultSummaryBadges(res.summary);
        renderVaultItems();
        closeVaultEditor();
        showVaultToast('Entri akun dihapus.', false);
    })
    .catch(err => showVaultToast(err.message, true));
}
</script>

<script>
function setKmView(mode) {
    const grid = document.getElementById('kmViewGrid');
    const list = document.getElementById('kmViewList');
    const mobLauncher = document.getElementById('kmMobileLauncher');
    const btnGrid = document.getElementById('kmBtnGrid');
    const btnList = document.getElementById('kmBtnList');
    if (!grid || !list) return;

    if (mode === 'list') {
        grid.classList.add('d-none');
        if (mobLauncher) mobLauncher.style.setProperty('display', 'none', 'important');
        list.classList.remove('d-none');
        btnGrid?.classList.remove('active');
        btnList?.classList.add('active');
    } else {
        list.classList.add('d-none');
        grid.classList.remove('d-none');
        if (mobLauncher) mobLauncher.style.removeProperty('display');
        btnList?.classList.remove('active');
        btnGrid?.classList.add('active');
    }
    try { localStorage.setItem('monreport_km_view_mode', mode); } catch (e) {}
}

document.addEventListener('DOMContentLoaded', function() {
    try {
        if (localStorage.getItem('monreport_km_view_mode') === 'list') {
            setKmView('list');
        }
    } catch (e) {}
});
</script>
