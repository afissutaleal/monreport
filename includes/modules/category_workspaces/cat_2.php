<?php
// Category 2: Monitoring Microwavelink — Remote Site & Open Shelter Target, GIS, Pivot, & SPT Log
require_once __DIR__ . '/_bento_widgets.php';
require_once __DIR__ . '/../monitoring_mwl/mwl_helper.php';

$accent = '#EA580C';
$mwlYear = function_exists('monGetSelectedYear') ? (int)monGetSelectedYear() : 2026;
$mwlSummary = mwlGetSummaryStats($pdo, $mwlYear);
$ttePct = $realizedCount > 0 ? round(($verifiedCount / $realizedCount) * 100) : 0;

$rs = $mwlSummary['remote_site'];
$os = $mwlSummary['open_shelter'];

// Pisahkan Draft Laporan & Laporan Resmi Microwavelink
$mwlDraftReports = array_values(array_filter($reports, fn($r) => ($r['status'] ?? '') === 'draft'));
$mwlOfficialReports = array_values(array_filter($reports, fn($r) => ($r['status'] ?? '') !== 'draft'));
$mwlActiveTab = in_array(($activeTab ?? ''), ['gis', 'form', 'drafts', 'apstard'], true)
    ? $activeTab
    : 'gis';

// Ambil jadwal SPT kategori Microwavelink (category_id = 2)
$mwlSchedules = [];
try {
    $stSched = $pdo->prepare("
        SELECT id, spt_number, spt_date, title, location, start_date, end_date, member_names, target_object
        FROM monitoring_schedules
        WHERE (category_id = 2 OR category_ids LIKE '%2%')
          AND (" . sqlYear('start_date') . " = ? OR start_date IS NULL OR start_date = '')
        ORDER BY start_date DESC, id DESC
    ");
    $stSched->execute([(string)$mwlYear]);
    $mwlSchedules = $stSched->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $mwlSchedules = [];
}

// Ambil riwayat unggahan APSTARD
$mwlImportLogs = [];
try {
    $stImp = $pdo->prepare("
        SELECT id, site_category, dataset_label, source_file, total_rows, checked_rows, pending_rows, uploaded_by, uploaded_at
        FROM mwl_import_logs
        WHERE year = ?
        ORDER BY id DESC
        LIMIT 12
    ");
    $stImp->execute([$mwlYear]);
    $mwlImportLogs = $stImp->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $mwlImportLogs = [];
}

$extraBtns = '
    <button type="button" class="btn btn-sm rounded-pill px-3 fw-semibold mwl-btn-upload" data-bs-toggle="modal" data-bs-target="#modalMwlUpload">
        <i class="fa-solid fa-file-arrow-up me-1"></i> Upload Target
    </button>
    <a href="pk_view.php?code=PK.2" class="btn btn-light border btn-sm rounded-pill px-3 fw-semibold">
        <i class="fa fa-chart-pie text-warning me-1"></i> PK.2
    </a>
';
echo cwRenderBentoSubheader(
    2,
    'Inspeksi Validasi Data ISR Microwavelink',
    'Remote Site & Open Shelter · APSTARD Balmon Samarinda (TA ' . $mwlYear . ')',
    $accent,
    2,
    'Input Inspeksi Hop',
    $extraBtns
);
?>

<style>
/* Microwavelink Workspace — Theme-Aware (All 8 Light & Dark Presets) */
.mwl-btn-upload {
    background: linear-gradient(135deg, #ea580c, #f97316);
    color: #fff !important;
    border: none;
    box-shadow: 0 3px 10px rgba(234, 88, 12, 0.25);
}
.mwl-btn-upload:hover { filter: brightness(1.06); color: #fff !important; }

.mwl-kpi-card {
    background: var(--mr-surface, #fff);
    border: 1px solid var(--mr-border, #e2e8f0);
    border-radius: 16px;
    padding: 16px 18px;
    height: 100%;
    transition: transform .18s ease, box-shadow .18s ease;
}
.mwl-kpi-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 24px rgba(15, 23, 42, 0.06);
}
.mwl-kpi-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    margin-bottom: 10px;
}
.mwl-kpi-label {
    font-size: 12px;
    font-weight: 700;
    color: var(--mr-muted, #64748b);
    display: inline-flex;
    align-items: center;
    gap: 7px;
}
.mwl-kpi-icon {
    width: 28px;
    height: 28px;
    border-radius: 8px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 13px;
}
.mwl-kpi-pct {
    font-size: 11px;
    font-weight: 800;
    padding: 3px 9px;
    border-radius: 999px;
}
.mwl-kpi-val {
    font-size: 1.55rem;
    font-weight: 800;
    line-height: 1.15;
    color: var(--mr-ink, #0f172a);
    font-variant-numeric: tabular-nums;
}
.mwl-kpi-denom {
    font-size: 0.9rem;
    font-weight: 600;
    color: var(--mr-muted, #64748b);
}
.mwl-kpi-sub {
    font-size: 11.5px;
    color: var(--mr-muted, #64748b);
    margin-top: 6px;
}
.mwl-prog-track {
    height: 6px;
    border-radius: 99px;
    background: var(--mr-surface-inset, #eef2f6);
    overflow: hidden;
}
.mwl-prog-fill {
    height: 100%;
    border-radius: 99px;
    transition: width .35s ease;
}

/* Segmented Tabs */
.mwl-nav-pills {
    display: inline-flex;
    flex-wrap: wrap;
    gap: 6px;
    padding: 5px;
    border-radius: 14px;
    background: var(--mr-surface-inset, #f1f5f9);
    border: 1px solid var(--mr-border, #e2e8f0);
}
.mwl-nav-pills .nav-link {
    border: none;
    border-radius: 10px;
    padding: 7px 15px;
    font-size: 12.5px;
    font-weight: 700;
    color: var(--mr-muted, #475569);
    background: transparent;
    display: inline-flex;
    align-items: center;
    gap: 7px;
    transition: all .18s ease;
}
.mwl-nav-pills .nav-link:hover {
    color: var(--mr-ink, #0f172a);
}
.mwl-nav-pills .nav-link.active {
    background: var(--mr-surface, #fff);
    color: #ea580c;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.08);
}

/* Segmented Toggle Groups */
.mwl-seg-group {
    display: inline-flex;
    border: 1px solid var(--mr-border, #cbd5e1);
    border-radius: 10px;
    overflow: hidden;
    background: var(--mr-surface, #fff);
}
.mwl-seg-btn {
    border: none;
    background: transparent;
    color: var(--mr-muted, #475569);
    font-size: 12px;
    font-weight: 700;
    padding: 6px 12px;
    cursor: pointer;
    transition: background .15s ease, color .15s ease;
}
.mwl-seg-btn + .mwl-seg-btn {
    border-left: 1px solid var(--mr-border, #e2e8f0);
}
.mwl-seg-btn.is-active {
    background: #ea580c;
    color: #fff;
}

/* Map Card & Controls */
.mwl-map-card {
    background: var(--mr-surface, #fff);
    border: 1px solid var(--mr-border, #e2e8f0);
    border-radius: 16px;
    overflow: hidden;
}
.mwl-map-header {
    padding: 14px 18px 10px;
    border-bottom: 1px solid var(--mr-border, #e2e8f0);
}
.mwl-live-stats {
    font-size: 12.5px;
    font-weight: 700;
    color: #0d6efd;
}
body[data-theme-version="dark"] .mwl-live-stats {
    color: #60a5fa;
}
.mwl-filter-bar {
    padding: 9px 16px;
    background: var(--mr-surface-inset, #f8fafc);
    border-bottom: 1px solid var(--mr-border, #e2e8f0);
    display: flex;
    flex-wrap: nowrap;
    align-items: center;
    gap: 8px;
    overflow-x: auto;
}
.mwl-filter-bar .mwl-seg-group {
    flex-shrink: 0;
}
.mwl-filter-bar .mwl-seg-btn {
    padding: 5px 10px;
    font-size: 11.5px;
    white-space: nowrap;
}
.mwl-filter-bar .form-select,
.mwl-filter-bar .form-control {
    font-size: 12px;
    border-radius: 10px;
    border-color: var(--mr-border, #cbd5e1);
    background-color: var(--mr-surface, #fff);
    color: var(--mr-ink, #0f172a);
    height: 33px;
    padding-top: 0;
    padding-bottom: 0;
}
.mwl-filter-bar .form-select {
    flex: 0 1 auto;
    min-width: 125px;
    max-width: 175px;
}
.mwl-filter-bar .mwl-search-input {
    flex: 1 1 150px;
    min-width: 140px;
}
@media (max-width: 991.98px) {
    .mwl-filter-bar { flex-wrap: wrap; }
}
.mwl-map-reset-btn {
    position: absolute;
    top: 12px;
    right: 12px;
    z-index: 500;
    width: 36px;
    height: 36px;
    border-radius: 10px;
    border: 1px solid var(--mr-border, rgba(148, 163, 184, 0.4));
    background: rgba(255, 255, 255, 0.95);
    color: #ea580c;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 3px 10px rgba(15, 23, 42, 0.2);
    cursor: pointer;
    transition: transform .15s ease, background .15s ease, color .15s ease;
}
.mwl-map-reset-btn:hover {
    background: #ea580c;
    color: #fff;
    border-color: #ea580c;
    transform: scale(1.04);
}
body[data-theme-version="dark"] .mwl-map-reset-btn {
    background: rgba(15, 23, 42, 0.92);
    color: #fb923c;
    border-color: rgba(148, 163, 184, 0.3);
}
body[data-theme-version="dark"] .mwl-map-reset-btn:hover {
    background: #ea580c;
    color: #fff;
}
.mwl-map-wrap {
    position: relative;
    height: 460px;
    width: 100%;
}
#mwlGisMap {
    height: 100%;
    width: 100%;
    z-index: 1;
}

/* Google Maps-style 4-Layer Basemap Dock */
.mwl-gm-dock {
    position: absolute;
    left: 14px;
    bottom: 18px;
    z-index: 500;
    display: flex;
    align-items: flex-end;
    gap: 8px;
}
.mwl-gm-toggle {
    position: relative;
    width: 68px;
    height: 68px;
    border-radius: 12px;
    border: 2.5px solid #fff;
    box-shadow: 0 4px 14px rgba(15, 23, 42, 0.35);
    padding: 0;
    overflow: hidden;
    cursor: pointer;
    background: #1e293b;
}
.mwl-gm-thumb {
    width: 100%;
    height: 100%;
    display: block;
    background-size: cover;
    background-position: center;
}
.bm-street {
    background: linear-gradient(135deg, #e2e8f0 0%, #cbd5e1 40%, #fef08a 40%, #fef08a 48%, #93c5fd 48%, #bfdbfe 100%);
}
.bm-satellite {
    background: radial-gradient(circle at 30% 35%, #166534, #0f3d2e 55%, #0b2447 100%);
}
.bm-terrain {
    background: linear-gradient(135deg, #d9f99d 0%, #86efac 45%, #fde68a 75%, #cbd5e1 100%);
}
.bm-dark {
    background: linear-gradient(135deg, #0f172a 0%, #1e293b 55%, #334155 100%);
}
.mwl-gm-label {
    position: absolute;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(to top, rgba(15, 23, 42, 0.88), rgba(15, 23, 42, 0.25));
    color: #fff;
    font-size: 10.5px;
    font-weight: 700;
    text-align: center;
    padding: 4px 2px 3px;
    letter-spacing: .02em;
}
.mwl-gm-panel {
    display: none;
    background: var(--mr-surface, #fff);
    border: 1px solid var(--mr-border, #e2e8f0);
    border-radius: 12px;
    padding: 8px;
    box-shadow: 0 10px 26px rgba(15, 23, 42, 0.22);
    gap: 8px;
}
.mwl-gm-dock.is-open .mwl-gm-panel {
    display: flex;
}
.mwl-gm-opt {
    width: 56px;
    border: 2px solid transparent;
    border-radius: 10px;
    padding: 2px;
    background: transparent;
    cursor: pointer;
    text-align: center;
    color: var(--mr-ink, #0f172a);
}
.mwl-gm-opt.is-active {
    border-color: #ea580c;
}
.mwl-gm-opt-swatch {
    width: 100%;
    height: 40px;
    border-radius: 7px;
    display: block;
    margin-bottom: 3px;
}
.mwl-gm-opt span {
    font-size: 10px;
    font-weight: 700;
    display: block;
}

/* Map Legend Chip */
.mwl-map-legend {
    position: absolute;
    right: 12px;
    bottom: 18px;
    z-index: 450;
    background: rgba(255, 255, 255, 0.92);
    backdrop-filter: blur(8px);
    border: 1px solid rgba(148, 163, 184, 0.35);
    border-radius: 10px;
    padding: 6px 11px;
    font-size: 11px;
    color: #1e293b;
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.12);
}
body[data-theme-version="dark"] .mwl-map-legend {
    background: rgba(15, 23, 42, 0.88);
    color: #e2e8f0;
    border-color: rgba(148, 163, 184, 0.25);
}
.mwl-leg-dot {
    width: 9px;
    height: 9px;
    border-radius: 50%;
    display: inline-block;
    margin-right: 4px;
    vertical-align: middle;
}

/* Popup */
.mwl-popup-box { font-family: 'Plus Jakarta Sans', sans-serif; color: #0f172a; }
.mwl-popup-head { display: flex; align-items: center; justify-content: space-between; gap: 8px; font-size: 13px; margin-bottom: 2px; }
.mwl-popup-tag { font-size: 10px; font-weight: 700; padding: 2px 7px; border-radius: 99px; }
.mwl-popup-tag.is-rs { background: #ffedd5; color: #c2410c; }
.mwl-popup-tag.is-os { background: #e0f2fe; color: #0369a1; }
.mwl-popup-meta { font-size: 11px; color: #64748b; margin-bottom: 8px; padding-bottom: 6px; border-bottom: 1px solid #e2e8f0; }
.mwl-popup-list { max-height: 220px; overflow-y: auto; display: flex; flex-direction: column; gap: 7px; }
.mwl-popup-item { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 6px 8px; }
.mwl-st-dot { width: 9px; height: 9px; border-radius: 50%; flex-shrink: 0; margin-top: 3px; }
.mwl-st-dot.is-done { background: #10b981; }
.mwl-st-dot.is-pending { background: #ef4444; }

/* Pivot & Target Tables */
.mwl-pivot-table th {
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: .03em;
    color: var(--mr-muted, #64748b);
    background: var(--mr-surface-inset, #f8fafc);
    white-space: nowrap;
}
.mwl-pivot-table td {
    font-size: 12px;
    color: var(--mr-ink, #0f172a);
    vertical-align: middle;
}
.mwl-pivot-total td {
    background: var(--mr-surface-inset, #f1f5f9);
    border-top: 2px solid var(--mr-border, #cbd5e1);
}
.mwl-prog-row + .mwl-prog-row { margin-top: 10px; }

.mwl-cat-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-size: 10.5px;
    font-weight: 700;
    padding: 3px 8px;
    border-radius: 99px;
}
.mwl-cat-rs { background: rgba(234, 88, 12, 0.12); color: #ea580c; }
.mwl-cat-os { background: rgba(2, 132, 199, 0.12); color: #0284c7; }
body[data-theme-version="dark"] .mwl-cat-rs { background: rgba(251, 146, 60, 0.18); color: #fdba74; }
body[data-theme-version="dark"] .mwl-cat-os { background: rgba(56, 189, 248, 0.18); color: #7dd3fc; }

.mwl-st-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-size: 10.5px;
    font-weight: 700;
    padding: 3px 8px;
    border-radius: 99px;
}
.mwl-st-done { background: rgba(16, 185, 129, 0.14); color: #059669; }
.mwl-st-pending { background: rgba(239, 68, 68, 0.14); color: #dc2626; }
body[data-theme-version="dark"] .mwl-st-done { color: #34d399; }
body[data-theme-version="dark"] .mwl-st-pending { color: #f87171; }

.mwl-pin-btn {
    padding: 2px 7px;
    border-radius: 8px;
    border: 1px solid var(--mr-border, #cbd5e1);
    background: var(--mr-surface-inset, #f8fafc);
    color: #ea580c;
}
.mwl-pin-btn:hover { background: #ea580c; color: #fff; border-color: #ea580c; }

.mwl-pg-btn {
    border: 1px solid var(--mr-border, #cbd5e1);
    background: var(--mr-surface, #fff);
    color: var(--mr-ink, #0f172a);
    font-size: 12px;
    font-weight: 600;
    min-width: 32px;
    border-radius: 8px;
}
.mwl-pg-btn.is-active {
    background: #ea580c;
    color: #fff;
    border-color: #ea580c;
}
</style>

<!-- TOP 4 EXECUTIVE KPI CARDS -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="mwl-kpi-card">
            <div class="mwl-kpi-top">
                <span class="mwl-kpi-label">
                    <span class="mwl-kpi-icon" style="background: rgba(234,88,12,0.12); color: #ea580c;"><i class="fa-solid fa-satellite-dish"></i></span>
                    Total Target MWL
                </span>
                <span id="kpiMwlPct" class="mwl-kpi-pct" style="background: rgba(16,185,129,0.14); color: #059669;"><?= $mwlSummary['pct'] ?>%</span>
            </div>
            <div class="mwl-kpi-val">
                <span id="kpiMwlChecked"><?= number_format($mwlSummary['checked'], 0, ',', '.') ?></span>
                <span class="mwl-kpi-denom">/ <span id="kpiMwlTotal"><?= number_format($mwlSummary['total'], 0, ',', '.') ?></span> ISR</span>
            </div>
            <div class="mwl-prog-track mt-2">
                <div id="kpiMwlBar" class="mwl-prog-fill" style="width: <?= min(100, $mwlSummary['pct']) ?>%; background: linear-gradient(90deg, #ea580c, #10b981);"></div>
            </div>
            <div class="mwl-kpi-sub">
                Belum diperiksa: <strong id="kpiMwlPending"><?= number_format($mwlSummary['pending'], 0, ',', '.') ?></strong> ISR &bull; <?= count($mwlSummary['cities']) ?> Kab/Kota
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="mwl-kpi-card">
            <div class="mwl-kpi-top">
                <span class="mwl-kpi-label">
                    <span class="mwl-kpi-icon" style="background: rgba(249,115,22,0.12); color: #f97316;"><i class="fa-solid fa-tower-broadcast"></i></span>
                    Remote Site
                </span>
                <span id="kpiRsPct" class="mwl-kpi-pct" style="background: rgba(249,115,22,0.14); color: #ea580c;"><?= $rs['pct'] ?>%</span>
            </div>
            <div class="mwl-kpi-val">
                <span id="kpiRsChecked"><?= number_format($rs['checked'], 0, ',', '.') ?></span>
                <span class="mwl-kpi-denom">/ <span id="kpiRsTotal"><?= number_format($rs['total'], 0, ',', '.') ?></span></span>
            </div>
            <div class="mwl-prog-track mt-2">
                <div id="kpiRsBar" class="mwl-prog-fill" style="width: <?= min(100, $rs['pct']) ?>%; background: #f97316;"></div>
            </div>
            <div class="mwl-kpi-sub">
                Belum: <strong id="kpiRsPending"><?= number_format($rs['pending'], 0, ',', '.') ?></strong> &bull; <?= $rs['cities_count'] ?> Kab/Kota (<?= number_format($rs['unique_sites'], 0, ',', '.') ?> titik)
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="mwl-kpi-card">
            <div class="mwl-kpi-top">
                <span class="mwl-kpi-label">
                    <span class="mwl-kpi-icon" style="background: rgba(2,132,199,0.12); color: #0284c7;"><i class="fa-solid fa-house-signal"></i></span>
                    Open Shelter
                </span>
                <span id="kpiOsPct" class="mwl-kpi-pct" style="background: rgba(2,132,199,0.14); color: #0284c7;"><?= $os['pct'] ?>%</span>
            </div>
            <div class="mwl-kpi-val">
                <span id="kpiOsChecked"><?= number_format($os['checked'], 0, ',', '.') ?></span>
                <span class="mwl-kpi-denom">/ <span id="kpiOsTotal"><?= number_format($os['total'], 0, ',', '.') ?></span></span>
            </div>
            <div class="mwl-prog-track mt-2">
                <div id="kpiOsBar" class="mwl-prog-fill" style="width: <?= min(100, $os['pct']) ?>%; background: #0284c7;"></div>
            </div>
            <div class="mwl-kpi-sub">
                Belum: <strong id="kpiOsPending"><?= number_format($os['pending'], 0, ',', '.') ?></strong> &bull; <?= $os['cities_count'] ?> Kab/Kota (<?= number_format($os['unique_sites'], 0, ',', '.') ?> titik)
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="mwl-kpi-card">
            <div class="mwl-kpi-top">
                <span class="mwl-kpi-label">
                    <span class="mwl-kpi-icon" style="background: rgba(16,185,129,0.12); color: #10b981;"><i class="fa-solid fa-file-signature"></i></span>
                    Laporan SPT &amp; TTE
                </span>
                <span class="mwl-kpi-pct" style="background: rgba(16,185,129,0.14); color: #059669;"><?= $ttePct ?>% Sah</span>
            </div>
            <div class="mwl-kpi-val">
                <?= $realizedCount ?> <span class="mwl-kpi-denom">/ <?= $targetAnnual ?> SPT</span>
            </div>
            <div class="mwl-prog-track mt-2">
                <div class="mwl-prog-fill" style="width: <?= min(100, (float)$pct) ?>%; background: #10b981;"></div>
            </div>
            <div class="mwl-kpi-sub">
                <?= $verifiedCount ?> terverifikasi Kabalmon &bull; <a href="verification.php?category_id=2" class="fw-semibold text-decoration-none">Verifikasi &rarr;</a>
            </div>
        </div>
    </div>
</div>

<!-- WORKSPACE NAVIGATION TABS -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <ul class="nav mwl-nav-pills" id="mwlNavTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link <?= $mwlActiveTab === 'gis' ? 'active' : '' ?>" id="tab-mwl-gis-btn" data-bs-toggle="tab" data-bs-target="#mwlTabGis" type="button" role="tab">
                <i class="fa-solid fa-map-location-dot"></i> <span class="d-none d-md-inline">Peta GIS &amp; Matriks Target</span><span class="d-md-none">GIS</span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link <?= $mwlActiveTab === 'form' ? 'active' : '' ?>" id="tab-mwl-form-btn" data-bs-toggle="tab" data-bs-target="#mwlTabForm" type="button" role="tab">
                <i class="fa-solid fa-pen-to-square"></i> <span class="d-none d-md-inline">Input Laporan</span><span class="d-md-none">Input</span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link <?= $mwlActiveTab === 'drafts' ? 'active' : '' ?>" id="tab-mwl-drafts-btn" data-bs-toggle="tab" data-bs-target="#mwlTabDrafts" type="button" role="tab">
                <i class="fa-solid fa-file-invoice"></i> <span class="d-none d-md-inline">Draft Laporan</span><span class="d-md-none">Draft</span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link <?= $mwlActiveTab === 'apstard' ? 'active' : '' ?>" id="tab-mwl-apstard-btn" data-bs-toggle="tab" data-bs-target="#mwlTabApstard" type="button" role="tab">
                <i class="fa-solid fa-chart-line text-success"></i> <span class="d-none d-md-inline">Rekap Aplikasi Apstard</span><span class="d-md-none">Apstard</span>
            </button>
        </li>
    </ul>
</div>

<!-- TAB CONTENT -->
<div class="tab-content" id="mwlTabContent">
    <!-- TAB 1: GIS MAP + PIVOT MATRIX + PROGRESS BARS -->
    <div class="tab-pane fade <?= $mwlActiveTab === 'gis' ? 'show active' : '' ?>" id="mwlTabGis" role="tabpanel">
        <!-- GIS MAP CARD -->
        <div class="mwl-map-card mb-4">
            <div class="mwl-map-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex align-items-center gap-2">
                    <i class="fa-solid fa-map-marked-alt text-warning"></i>
                    <span class="fw-bold" style="font-size: 14.5px; color: var(--mr-ink, #0f172a);">Peta Sebaran Target Microwavelink Kalimantan Timur</span>
                </div>
                <div id="mwlMapLiveStats" class="mwl-live-stats">Memuat titik sebaran...</div>
            </div>

            <div class="mwl-filter-bar">
                <div class="mwl-seg-group" role="group">
                    <button type="button" class="mwl-seg-btn mwl-map-cat-btn is-active" data-cat="all">Semua (<?= number_format($mwlSummary['total'], 0, ',', '.') ?>)</button>
                    <button type="button" class="mwl-seg-btn mwl-map-cat-btn" data-cat="remote_site">Remote Site (<?= number_format($rs['total'], 0, ',', '.') ?>)</button>
                    <button type="button" class="mwl-seg-btn mwl-map-cat-btn" data-cat="open_shelter">Open Shelter (<?= number_format($os['total'], 0, ',', '.') ?>)</button>
                </div>

                <select id="mwlMapStatus" class="form-select no-bootstrap-select">
                    <option value="all">Semua Status</option>
                    <option value="Sudah Diperiksa">Sudah Diperiksa</option>
                    <option value="Belum Diperiksa">Belum Diperiksa</option>
                </select>

                <select id="mwlMapCity" class="form-select no-bootstrap-select">
                    <option value="">Semua Kab/Kota (<?= count($mwlSummary['cities']) ?>)</option>
                    <?php foreach ($mwlSummary['cities'] as $ct): ?>
                        <option value="<?= htmlspecialchars($ct['city']) ?>"><?= htmlspecialchars($ct['city']) ?> (<?= number_format($ct['total'], 0, ',', '.') ?>)</option>
                    <?php endforeach; ?>
                </select>

                <select id="mwlMapClient" class="form-select no-bootstrap-select">
                    <option value="">Semua Operator (<?= count($mwlSummary['clients']) ?>)</option>
                    <?php foreach ($mwlSummary['clients'] as $cl): ?>
                        <option value="<?= htmlspecialchars($cl['client_name']) ?>"><?= htmlspecialchars($cl['short_name']) ?> (<?= number_format($cl['total'], 0, ',', '.') ?>)</option>
                    <?php endforeach; ?>
                </select>

                <input type="text" id="mwlMapSearch" class="form-control mwl-search-input" placeholder="Cari stasiun / No. ISR...">
            </div>

            <div class="mwl-map-wrap">
                <div id="mwlGisMap"></div>

                <!-- Reset Zoom Button inside Map (top-right) -->
                <button type="button" id="mwlResetZoom" class="mwl-map-reset-btn" title="Reset Zoom Peta">
                    <i class="fa-solid fa-crosshairs"></i>
                </button>

                <!-- Google Maps-style 4-Layer Basemap Switcher -->
                <div class="mwl-gm-dock" id="mwlGmDock">
                    <button type="button" class="mwl-gm-toggle" id="mwlGmToggle" title="Ganti Tampilan Peta">
                        <span class="mwl-gm-thumb bm-street" id="mwlGmThumb"></span>
                        <span class="mwl-gm-label" id="mwlGmLabel">Peta</span>
                    </button>
                    <div class="mwl-gm-panel">
                        <button type="button" class="mwl-gm-opt is-active" data-layer="street">
                            <span class="mwl-gm-opt-swatch bm-street"></span>
                            <span>Peta</span>
                        </button>
                        <button type="button" class="mwl-gm-opt" data-layer="satellite">
                            <span class="mwl-gm-opt-swatch bm-satellite"></span>
                            <span>Satelit</span>
                        </button>
                        <button type="button" class="mwl-gm-opt" data-layer="terrain">
                            <span class="mwl-gm-opt-swatch bm-terrain"></span>
                            <span>Terrain</span>
                        </button>
                        <button type="button" class="mwl-gm-opt" data-layer="dark">
                            <span class="mwl-gm-opt-swatch bm-dark"></span>
                            <span>Gelap</span>
                        </button>
                    </div>
                </div>

                <!-- Compact Legend -->
                <div class="mwl-map-legend">
                    <span><i class="mwl-leg-dot" style="background:#10b981;"></i>Sudah</span>
                    <span><i class="mwl-leg-dot" style="background:#f59e0b;"></i>Sebagian</span>
                    <span><i class="mwl-leg-dot" style="background:#ef4444;"></i>Belum</span>
                    <span class="opacity-75">|</span>
                    <span><i class="mwl-leg-dot" style="background:transparent;border:2px solid #c2410c;"></i>Remote Site</span>
                    <span><i class="mwl-leg-dot" style="background:transparent;border:2px solid #0284c7;"></i>Open Shelter</span>
                </div>
            </div>
        </div>

        <!-- PIVOT MATRIX + PROGRESS BARS -->
        <div class="row g-3 mb-4">
            <div class="col-lg-7">
                <div class="cw-bento-card p-0 overflow-hidden h-100">
                    <div class="p-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <h6 class="fw-bold mb-0" style="font-size: 14px;">Matriks Sebaran Kab/Kota &times; Operator</h6>
                            <small class="text-muted" style="font-size: 11.5px;">Rekap otomatis sesuai Pivot APSTARD</small>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <div class="mwl-seg-group">
                                <button type="button" class="mwl-seg-btn mwl-pivot-cat-btn is-active" data-cat="remote_site">Remote</button>
                                <button type="button" class="mwl-seg-btn mwl-pivot-cat-btn" data-cat="open_shelter">Open Shelter</button>
                                <button type="button" class="mwl-seg-btn mwl-pivot-cat-btn" data-cat="all">Gabungan</button>
                            </div>
                            <div class="mwl-seg-group">
                                <button type="button" class="mwl-seg-btn mwl-pivot-metric-btn is-active" data-metric="checked">Sudah</button>
                                <button type="button" class="mwl-seg-btn mwl-pivot-metric-btn" data-metric="pending">Belum</button>
                                <button type="button" class="mwl-seg-btn mwl-pivot-metric-btn" data-metric="total">Total</button>
                            </div>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover mwl-pivot-table mb-0">
                            <thead id="mwlPivotHead"></thead>
                            <tbody id="mwlPivotBody"></tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-lg-5 d-flex flex-column gap-3">
                <div class="cw-bento-card" style="height: auto;">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="fw-bold" style="font-size: 13.5px;"><i class="fa-solid fa-city text-warning me-2"></i>Realisasi per Kab/Kota</span>
                        <span class="text-muted" style="font-size: 11px;">Sudah / Target</span>
                    </div>
                    <div id="mwlCityBars"></div>
                </div>

                <div class="cw-bento-card" style="height: auto;">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="fw-bold" style="font-size: 13.5px;"><i class="fa-solid fa-building-signal text-primary me-2"></i>Realisasi per Operator</span>
                        <span class="text-muted" style="font-size: 11px;">Sudah / Target</span>
                    </div>
                    <div id="mwlClientBars"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- TAB 2: INPUT LAPORAN MONITORING MICROWAVELINK -->
    <div class="tab-pane fade <?= $mwlActiveTab === 'form' ? 'show active' : '' ?>" id="mwlTabForm" role="tabpanel">
        <div class="cw-bento-card p-0 overflow-hidden mb-4">
            <div class="p-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex align-items-center gap-2.5">
                    <div class="d-inline-flex align-items-center justify-content-center text-white flex-shrink-0" style="background: linear-gradient(135deg, #C2410C, #EA580C); width: 40px; height: 40px; border-radius: 12px;">
                        <i class="fa-solid fa-file-pen"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold mb-0 fs-15">Formulir Input Laporan Monitoring Microwavelink</h5>
                        <small class="text-muted fs-11.5">Susun draft laporan inspeksi Remote Site / Open Shelter sesuai data lapangan &amp; APSTARD</small>
                    </div>
                </div>
                <span class="badge rounded-pill px-3 py-1 fs-11" style="background: rgba(234,88,12,0.12); color: #ea580c;">
                    <i class="fa-solid fa-shield-halved me-1"></i> Tersimpan sebagai Draft
                </span>
            </div>

            <form action="" method="POST" id="mwlInputForm" class="p-4">
                <input type="hidden" name="action" value="save_report">
                <input type="hidden" name="from_tab" value="form">

                <!-- A. DASAR PENUGASAN / SPT -->
                <div class="mb-4">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 border-bottom pb-2">
                        <h6 class="fw-bold mb-0" style="color: #ea580c;">
                            <i class="fa-solid fa-file-contract me-1.5"></i> A. Dasar Penugasan (SPT) &amp; Kategori Target
                        </h6>
                        <?php if (!empty($mwlSchedules)): ?>
                            <span class="badge bg-light text-dark border fs-11"><?= count($mwlSchedules) ?> Jadwal SPT TA <?= $mwlYear ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label fw-semibold fs-12.5 mb-0">Pilih dari Jadwal SPT <span class="text-danger">*</span></label>
                                <a href="schedules.php?view=calendar" target="_blank" class="fs-11 text-primary text-decoration-none fw-semibold"><i class="fa-solid fa-plus-circle me-0.5"></i> Tambah SPT</a>
                            </div>
                            <select id="mwlSchedPicker" class="form-select no-bootstrap-select" required onchange="onMwlScheduleSelect(this)">
                                <option value="">-- Pilih Jadwal SPT Microwavelink (Wajib) --</option>
                                <?php foreach ($mwlSchedules as $sc): ?>
                                    <option
                                        value="<?= (int)$sc['id'] ?>"
                                        data-spt="<?= htmlspecialchars((string)($sc['spt_number'] ?? ''), ENT_QUOTES) ?>"
                                        data-sptdate="<?= htmlspecialchars((string)($sc['spt_date'] ?? ''), ENT_QUOTES) ?>"
                                        data-title="<?= htmlspecialchars((string)($sc['title'] ?? ''), ENT_QUOTES) ?>"
                                        data-loc="<?= htmlspecialchars((string)($sc['location'] ?? ''), ENT_QUOTES) ?>"
                                        data-date="<?= htmlspecialchars((string)($sc['start_date'] ?? ''), ENT_QUOTES) ?>"
                                        data-members="<?= htmlspecialchars((string)($sc['member_names'] ?? ''), ENT_QUOTES) ?>"
                                        data-target="<?= htmlspecialchars((string)($sc['target_object'] ?? ''), ENT_QUOTES) ?>"
                                    >
                                        <?= htmlspecialchars(($sc['spt_number'] ? $sc['spt_number'] . ' — ' : '') . $sc['title']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold fs-12.5">Nomor SPT (Otomatis)</label>
                            <input type="text" name="spt_number" id="mwlFrmSpt" class="form-control bg-light" placeholder="Terisi otomatis dari SPT" readonly required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold fs-12.5">Tanggal SPT</label>
                            <input type="date" name="spt_date" id="mwlFrmSptDate" class="form-control bg-light" readonly>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold fs-12.5">Kategori Target APSTARD</label>
                            <select name="site_category" class="form-select no-bootstrap-select">
                                <option value="remote_site">Remote Site</option>
                                <option value="open_shelter">Open Shelter</option>
                                <option value="gabungan">Gabungan (Remote Site &amp; Open Shelter)</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold fs-12.5">Ketua Tim</label>
                            <input type="text" name="team_leader" id="mwlFrmLeader" class="form-control" value="<?= htmlspecialchars($currentUser['name'] ?? '') ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold fs-12.5">Anggota Tim</label>
                            <input type="text" name="team_members" id="mwlFrmMembers" class="form-control" placeholder="Nama petugas lapangan...">
                        </div>
                    </div>
                </div>

                <!-- B. INFORMASI UTAMA LAPORAN & LOKASI -->
                <div class="mb-4">
                    <h6 class="fw-bold mb-3 border-bottom pb-2" style="color: #ea580c;">
                        <i class="fa-solid fa-tower-broadcast me-1.5"></i> B. Informasi Stasiun / Hop &amp; Lokasi
                    </h6>
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label fw-semibold fs-12.5">Judul Laporan Monitoring <span class="text-danger">*</span></label>
                            <input type="text" name="title" id="mwlFrmTitle" class="form-control" placeholder="Contoh: Inspeksi Validasi Data ISR Microwavelink di Kota Samarinda" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold fs-12.5">Tanggal Pelaksanaan <span class="text-danger">*</span></label>
                            <input type="date" name="date_monitored" id="mwlFrmDate" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold fs-12.5">Penyelenggara / Operator <span class="text-danger">*</span></label>
                            <input type="text" name="target_name" id="mwlFrmTarget" class="form-control" placeholder="Contoh: PT Telkomsel / PT Indosat / PT XLSmart" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold fs-12.5">Frekuensi / Pita Kerja</label>
                            <input type="text" name="frequency" id="mwlFrmFreq" class="form-control" placeholder="Contoh: 15 GHz / 14500.5 MHz">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold fs-12.5">Kab/Kota Lokasi <span class="text-danger">*</span></label>
                            <input type="text" name="location" id="mwlFrmLoc" class="form-control" placeholder="Contoh: Kota Samarinda" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold fs-12.5">Koordinat Latitude</label>
                            <input type="text" name="latitude" id="mwlFrmLat" class="form-control" value="-0.502106">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold fs-12.5">Koordinat Longitude</label>
                            <input type="text" name="longitude" id="mwlFrmLng" class="form-control" value="117.153709">
                        </div>
                    </div>
                </div>

                <!-- C. PARAMETER TEKNIS MICROWAVELINK -->
                <div class="mb-4">
                    <h6 class="fw-bold mb-3 border-bottom pb-2" style="color: #ea580c;">
                        <i class="fa-solid fa-sliders me-1.5"></i> C. Parameter Teknis Pemeriksaan Microwavelink
                    </h6>
                    <div class="row g-3">
                        <?php foreach ($technicalFields as $field): ?>
                            <div class="<?= in_array($field['type'], ['textarea']) ? 'col-md-12' : 'col-md-4 col-sm-6' ?>">
                                <label class="form-label fw-semibold fs-12.5">
                                    <?= htmlspecialchars($field['label']) ?>
                                    <?php if (!empty($field['required'])): ?><span class="text-danger">*</span><?php endif; ?>
                                </label>
                                <?php if ($field['type'] === 'select'): ?>
                                    <select name="<?= htmlspecialchars($field['name']) ?>" class="form-select no-bootstrap-select" <?= !empty($field['required']) ? 'required' : '' ?>>
                                        <option value="">-- Pilih <?= htmlspecialchars($field['label']) ?> --</option>
                                        <?php foreach ($field['options'] as $opt): ?>
                                            <option value="<?= htmlspecialchars($opt) ?>"><?= htmlspecialchars($opt) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                <?php elseif ($field['type'] === 'textarea'): ?>
                                    <textarea name="<?= htmlspecialchars($field['name']) ?>" class="form-control" rows="2" placeholder="<?= htmlspecialchars($field['placeholder'] ?? '') ?>" <?= !empty($field['required']) ? 'required' : '' ?>></textarea>
                                <?php else: ?>
                                    <input type="<?= htmlspecialchars($field['type']) ?>" name="<?= htmlspecialchars($field['name']) ?>" class="form-control" placeholder="<?= htmlspecialchars($field['placeholder'] ?? '') ?>" <?= !empty($field['required']) ? 'required' : '' ?>>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                        <div class="col-12">
                            <label class="form-label fw-semibold fs-12.5">Ringkasan Hasil Inspeksi / Catatan Lapangan</label>
                            <textarea name="inspection_notes" class="form-control" rows="2" placeholder="Ringkasan kesesuaian parameter teknis, temuan stasiun, atau catatan tindak lanjut..."></textarea>
                        </div>
                    </div>
                </div>

                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-3 border-top">
                    <small class="text-muted fs-11.5">
                        <i class="fa-solid fa-circle-info me-1"></i> Data disimpan sebagai Draft terlebih dahulu sebelum diajukan verifikasi Katim &amp; Kabalmon.
                    </small>
                    <div class="d-flex gap-2">
                        <button type="reset" class="btn btn-light border btn-sm rounded-pill px-3 fw-semibold">Reset</button>
                        <button type="submit" class="btn btn-sm rounded-pill px-4 fw-bold mwl-btn-upload">
                            <i class="fa-solid fa-floppy-disk me-1"></i> Simpan ke Draft Laporan
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- TAB 4: DRAFT LAPORAN & DAFTAR PELAPORAN RESMI -->
    <div class="tab-pane fade <?= $mwlActiveTab === 'drafts' ? 'show active' : '' ?>" id="mwlTabDrafts" role="tabpanel">
        <!-- ANTRIAN DRAFT LAPORAN -->
        <div class="cw-bento-card p-0 overflow-hidden mb-3">
            <div class="p-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h5 class="fw-bold mb-0 fs-15"><i class="fa-solid fa-file-invoice text-warning me-1.5"></i> Antrian Draft Laporan Microwavelink</h5>
                    <small class="text-muted fs-11.5">Draft hasil input yang menunggu pengecekan berkas &amp; pengajuan ke Katim</small>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" onclick="switchMwlTab('form')" class="btn btn-sm rounded-pill px-3 fw-bold mwl-btn-upload">
                        <i class="fa-solid fa-plus me-1"></i> Input Laporan Baru
                    </button>
                    <a href="verification.php?status=draft" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold">
                        <i class="fa-solid fa-folder-open me-1"></i> Semua Draft Saya
                    </a>
                </div>
            </div>

            <div class="p-3">
                <?php if (empty($mwlDraftReports)): ?>
                    <div class="text-center py-4">
                        <div class="rounded-circle bg-light d-inline-flex p-3 mb-2 text-muted">
                            <i class="fa-solid fa-folder-open fs-28"></i>
                        </div>
                        <h6 class="fw-bold mb-1">Tidak Ada Draft Laporan Tertunda</h6>
                        <p class="text-muted fs-12 mb-3">Belum ada draft laporan Microwavelink yang tersimpan untuk TA <?= $mwlYear ?>.</p>
                        <button type="button" onclick="switchMwlTab('form')" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                            <i class="fa-solid fa-plus me-1"></i> Buat Draft Laporan Baru
                        </button>
                    </div>
                <?php else: ?>
                    <!-- MOBILE CARD LIST (< 768px) -->
                    <div class="d-md-none d-flex flex-column gap-2">
                        <?php foreach ($mwlDraftReports as $drp):
                            $rf = cwExtractReportRowFields($drp);
                        ?>
                            <a href="report_detail.php?id=<?= (int)$drp['id'] ?>" class="d-block p-2.5 rounded-3 border bg-light bg-opacity-50 text-decoration-none">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                    <div class="fw-bold text-dark fs-12.5 lh-sm"><?= htmlspecialchars($rf['nama_kegiatan']) ?></div>
                                    <span class="badge <?= $rf['status_class'] ?> rounded-pill fs-10 flex-shrink-0"><?= htmlspecialchars($rf['status_label']) ?></span>
                                </div>
                                <div class="fs-11 text-muted mb-1">
                                    <span class="fw-semibold text-primary font-monospace">SPT: <?= htmlspecialchars($rf['spt_number']) ?></span>
                                    <span> &bull; <?= htmlspecialchars($rf['kab_kota']) ?></span>
                                </div>
                                <div class="d-flex flex-wrap justify-content-between gap-1 fs-10.5 text-muted">
                                    <span>Pelaksanaan: <?= htmlspecialchars($rf['tgl_mulai']) ?> – <?= htmlspecialchars($rf['tgl_selesai']) ?></span>
                                    <span>Input: <?= htmlspecialchars($rf['tgl_input']) ?></span>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>

                    <!-- DESKTOP TABLE (>= 768px) -->
                    <div class="table-responsive d-none d-md-block">
                        <table class="table table-hover mws-table align-middle mb-0 fs-12">
                            <thead class="fs-11 text-uppercase text-muted" style="background: #F8FAFC;">
                                <tr>
                                    <th class="ps-3 py-2.5">Nama Kegiatan</th>
                                    <th class="py-2.5">Nomor SPT</th>
                                    <th class="py-2.5">Tanggal Mulai</th>
                                    <th class="py-2.5">Tanggal Selesai</th>
                                    <th class="py-2.5">Kab/Kota</th>
                                    <th class="py-2.5">Tanggal Input</th>
                                    <th class="pe-3 py-2.5 text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody class="fs-12.5">
                                <?php foreach ($mwlDraftReports as $drp):
                                    $rf = cwExtractReportRowFields($drp);
                                ?>
                                    <tr>
                                        <td class="ps-3 py-2.5 fw-bold text-dark" style="min-width: 200px; white-space: normal;">
                                            <a href="report_detail.php?id=<?= (int)$drp['id'] ?>" class="text-dark text-decoration-none">
                                                <?= htmlspecialchars($rf['nama_kegiatan']) ?>
                                            </a>
                                        </td>
                                        <td class="py-2.5 font-monospace text-primary fs-11.5"><?= htmlspecialchars($rf['spt_number']) ?></td>
                                        <td class="py-2.5 text-nowrap fs-11.5"><?= htmlspecialchars($rf['tgl_mulai']) ?></td>
                                        <td class="py-2.5 text-nowrap fs-11.5"><?= htmlspecialchars($rf['tgl_selesai']) ?></td>
                                        <td class="py-2.5 text-muted fs-11.5"><?= htmlspecialchars($rf['kab_kota']) ?></td>
                                        <td class="py-2.5 text-muted text-nowrap fs-11.5"><?= htmlspecialchars($rf['tgl_input']) ?></td>
                                        <td class="pe-3 py-2.5 text-center text-nowrap">
                                            <span class="badge <?= $rf['status_class'] ?> rounded-pill fs-10.5"><?= htmlspecialchars($rf['status_label']) ?></span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- DAFTAR PELAPORAN RESMI MICROWAVELINK -->
        <div class="cw-bento-card p-0 overflow-hidden">
            <div class="p-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h5 class="fw-bold mb-0 fs-15"><i class="fa-solid fa-file-word text-primary me-1.5"></i> Pelaporan Monitoring Microwavelink</h5>
                    <small class="text-muted fs-11.5">Daftar laporan yang telah diajukan / disahkan Kabalmon (format cetak resmi siap ditambahkan)</small>
                </div>
                <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-1 fs-11 font-monospace fw-bold"><?= count($mwlOfficialReports) ?> Laporan</span>
            </div>
            <div class="p-3">
                <?php if (empty($mwlOfficialReports)): ?>
                    <div class="text-center text-muted py-4 fs-12">Belum ada laporan Microwavelink yang diajukan untuk TA <?= $mwlYear ?>.</div>
                <?php else: ?>
                    <!-- MOBILE CARD LIST (< 768px) -->
                    <div class="d-md-none d-flex flex-column gap-2">
                        <?php foreach ($mwlOfficialReports as $rp):
                            $rf = cwExtractReportRowFields($rp);
                        ?>
                            <div class="p-2.5 rounded-3 border bg-light bg-opacity-50">
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                    <div class="fw-bold text-dark fs-12.5 lh-sm">
                                        <a href="report_detail.php?id=<?= (int)$rp['id'] ?>" class="text-dark text-decoration-none"><?= htmlspecialchars($rf['nama_kegiatan']) ?></a>
                                    </div>
                                    <span class="badge <?= $rf['status_class'] ?> rounded-pill fs-10 flex-shrink-0"><?= htmlspecialchars($rf['status_label']) ?></span>
                                </div>
                                <div class="fs-11 text-muted mb-1">
                                    <span class="fw-semibold text-primary font-monospace">SPT: <?= htmlspecialchars($rf['spt_number']) ?></span>
                                    <span> &bull; <?= htmlspecialchars($rf['kab_kota']) ?></span>
                                </div>
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 fs-10.5 text-muted">
                                    <div>
                                        <div>Pelaksanaan: <?= htmlspecialchars($rf['tgl_mulai']) ?> – <?= htmlspecialchars($rf['tgl_selesai']) ?></div>
                                        <div>Input: <?= htmlspecialchars($rf['tgl_input']) ?></div>
                                    </div>
                                    <div class="btn-group">
                                        <button type="button" class="btn btn-xs btn-outline-primary rounded-pill px-2.5 py-1 dropdown-toggle fw-semibold" data-bs-toggle="dropdown" aria-expanded="false">
                                            <i class="fa-solid fa-download me-1"></i> Unduh
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-3 p-1.5 fs-11.5" style="min-width:200px;">
                                            <li><a class="dropdown-item rounded-2 py-1" href="report_detail.php?id=<?= (int)$rp['id'] ?>"><i class="fa-solid fa-folder-open text-primary me-1.5"></i>Buka Berkas</a></li>
                                            <li><a class="dropdown-item rounded-2 py-1" href="report_detail.php?id=<?= (int)$rp['id'] ?>#print"><i class="fa-solid fa-print text-danger me-1.5"></i>Cetak / Unduh PDF</a></li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- DESKTOP TABLE (>= 768px) -->
                    <div class="table-responsive d-none d-md-block">
                        <table class="table table-hover mws-table align-middle mb-0 fs-12">
                            <thead class="fs-11 text-uppercase text-muted" style="background: #F8FAFC;">
                                <tr>
                                    <th class="ps-3 py-2">Nama Kegiatan</th>
                                    <th class="py-2">Nomor SPT</th>
                                    <th class="py-2">Tanggal Mulai</th>
                                    <th class="py-2">Tanggal Selesai</th>
                                    <th class="py-2">Kab/Kota</th>
                                    <th class="py-2">Tanggal Input</th>
                                    <th class="py-2 text-center">Status</th>
                                    <th class="text-end pe-3 py-2">Unduh</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($mwlOfficialReports as $rp):
                                    $rf = cwExtractReportRowFields($rp);
                                ?>
                                    <tr>
                                        <td class="ps-3 py-2 fw-bold text-dark" style="min-width: 200px; white-space: normal;">
                                            <a href="report_detail.php?id=<?= (int)$rp['id'] ?>" class="text-dark text-decoration-none"><?= htmlspecialchars($rf['nama_kegiatan']) ?></a>
                                        </td>
                                        <td class="py-2 font-monospace text-primary fs-11.5"><?= htmlspecialchars($rf['spt_number']) ?></td>
                                        <td class="py-2 text-nowrap fs-11.5"><?= htmlspecialchars($rf['tgl_mulai']) ?></td>
                                        <td class="py-2 text-nowrap fs-11.5"><?= htmlspecialchars($rf['tgl_selesai']) ?></td>
                                        <td class="py-2 text-muted fs-11.5"><?= htmlspecialchars($rf['kab_kota']) ?></td>
                                        <td class="py-2 text-muted text-nowrap fs-11.5"><?= htmlspecialchars($rf['tgl_input']) ?></td>
                                        <td class="py-2 text-center text-nowrap">
                                            <span class="badge <?= $rf['status_class'] ?> rounded-pill fs-10"><?= htmlspecialchars($rf['status_label']) ?></span>
                                        </td>
                                        <td class="text-end pe-3 py-2 text-nowrap">
                                            <div class="btn-group">
                                                <button type="button" class="btn btn-xs btn-outline-primary rounded-pill px-2.5 py-1 dropdown-toggle fw-semibold" data-bs-toggle="dropdown" aria-expanded="false">
                                                    <i class="fa-solid fa-download me-1"></i> Unduh
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-3 p-1.5 fs-11.5" style="min-width:200px;">
                                                    <li><a class="dropdown-item rounded-2 py-1" href="report_detail.php?id=<?= (int)$rp['id'] ?>"><i class="fa-solid fa-folder-open text-primary me-1.5"></i>Buka Berkas</a></li>
                                                    <li><a class="dropdown-item rounded-2 py-1" href="report_detail.php?id=<?= (int)$rp['id'] ?>#print"><i class="fa-solid fa-print text-danger me-1.5"></i>Cetak / Unduh PDF</a></li>
                                                </ul>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- TAB 5: REKAP APLIKASI APSTARD -->
    <div class="tab-pane fade <?= $mwlActiveTab === 'apstard' ? 'show active' : '' ?>" id="mwlTabApstard" role="tabpanel">
        <div class="cw-bento-card p-0 overflow-hidden mb-3">
            <div class="p-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h5 class="fw-bold mb-0 fs-15">
                        <i class="fa-solid fa-chart-line text-success me-1.5"></i> Rekapitulasi Aplikasi APSTARD — Microwavelink (TA <?= $mwlYear ?>)
                    </h5>
                    <small class="text-muted fs-11.5">Sinkronisasi data Remote Site &amp; Open Shelter per Kab/Kota dan Operator</small>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-sm rounded-pill px-3 fw-bold mwl-btn-upload" data-bs-toggle="modal" data-bs-target="#modalMwlUpload">
                        <i class="fa-solid fa-file-arrow-up me-1.5"></i> Upload Data APSTARD
                    </button>
                </div>
            </div>

            <div class="p-3">
                <!-- Progress Bar Capaian Keseluruhan APSTARD -->
                <div class="p-3 rounded-3 border mb-3" style="background: var(--mr-surface-inset, #f8fafc);">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                        <div class="fw-bold fs-13">
                            Capaian Pemeriksaan Target APSTARD (Remote Site + Open Shelter)
                        </div>
                        <div class="font-monospace fs-13 fw-bold" style="color: #ea580c;">
                            <?= number_format($mwlSummary['checked'], 0, ',', '.') ?> / <?= number_format($mwlSummary['total'], 0, ',', '.') ?> ISR (<?= $mwlSummary['pct'] ?>%)
                        </div>
                    </div>
                    <div class="mwl-prog-track" style="height: 12px;">
                        <div class="mwl-prog-fill" style="width: <?= min(100, $mwlSummary['pct']) ?>%; background: linear-gradient(90deg, #ea580c, #10b981);"></div>
                    </div>
                    <div class="d-flex flex-wrap gap-3 mt-2 fs-11.5 text-muted">
                        <span>Remote Site: <strong class="text-warning font-monospace"><?= number_format($rs['checked'], 0, ',', '.') ?>/<?= number_format($rs['total'], 0, ',', '.') ?></strong> (<?= $rs['pct'] ?>%)</span>
                        <span>Open Shelter: <strong class="text-info font-monospace"><?= number_format($os['checked'], 0, ',', '.') ?>/<?= number_format($os['total'], 0, ',', '.') ?></strong> (<?= $os['pct'] ?>%)</span>
                        <span>Belum Diperiksa: <strong class="text-danger font-monospace"><?= number_format($mwlSummary['pending'], 0, ',', '.') ?></strong> ISR</span>
                    </div>
                </div>

                <!-- Rekap per Operator & Riwayat Upload APSTARD -->
                <div class="row g-3">
                    <div class="col-lg-6">
                        <div class="border rounded-3 overflow-hidden h-100">
                            <div class="p-2.5 px-3 border-bottom fw-bold fs-13">
                                <i class="fa-solid fa-building-signal text-primary me-1.5"></i> Rekap APSTARD per Operator
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover mwl-pivot-table align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th class="ps-3">Operator</th>
                                            <th class="text-end">Remote Site</th>
                                            <th class="text-end">Open Shelter</th>
                                            <th class="text-end pe-3">Capaian</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($mwlSummary['clients'])): ?>
                                            <tr><td colspan="4" class="text-center py-3 text-muted">Belum ada data operator.</td></tr>
                                        <?php else: ?>
                                            <?php foreach ($mwlSummary['clients'] as $cl):
                                                $clTot = (int)$cl['total'];
                                                $clChk = (int)$cl['checked'];
                                                $clPct = $clTot > 0 ? round(($clChk / $clTot) * 100, 1) : 0;
                                            ?>
                                                <tr>
                                                    <td class="ps-3 fw-bold"><?= htmlspecialchars($cl['short_name']) ?></td>
                                                    <td class="text-end font-monospace"><?= number_format((int)$cl['rs_checked']) ?>/<?= number_format((int)$cl['rs_total']) ?></td>
                                                    <td class="text-end font-monospace"><?= number_format((int)$cl['os_checked']) ?>/<?= number_format((int)$cl['os_total']) ?></td>
                                                    <td class="text-end pe-3 font-monospace fw-bold"><?= $clPct ?>%</td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="border rounded-3 overflow-hidden h-100">
                            <div class="p-2.5 px-3 border-bottom fw-bold fs-13">
                                <i class="fa-solid fa-clock-rotate-left text-warning me-1.5"></i> Riwayat Sinkronisasi Data APSTARD
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover mwl-pivot-table align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th class="ps-3">Waktu</th>
                                            <th>Kategori</th>
                                            <th class="text-end">Total</th>
                                            <th class="text-end pe-3">Sudah</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($mwlImportLogs)): ?>
                                            <tr><td colspan="4" class="text-center py-3 text-muted">Belum ada riwayat unggahan APSTARD.</td></tr>
                                        <?php else: ?>
                                            <?php foreach ($mwlImportLogs as $il): ?>
                                                <tr>
                                                    <td class="ps-3 fs-11 text-muted text-nowrap">
                                                        <div><?= date('d M Y H:i', strtotime($il['uploaded_at'])) ?></div>
                                                        <div class="text-truncate" style="max-width: 170px;" title="<?= htmlspecialchars((string)$il['source_file']) ?>"><?= htmlspecialchars((string)$il['source_file']) ?></div>
                                                    </td>
                                                    <td class="text-nowrap">
                                                        <?= $il['site_category'] === 'open_shelter'
                                                            ? '<span class="mwl-cat-badge mwl-cat-os">Open Shelter</span>'
                                                            : '<span class="mwl-cat-badge mwl-cat-rs">Remote Site</span>' ?>
                                                    </td>
                                                    <td class="text-end font-monospace"><?= number_format((int)$il['total_rows']) ?></td>
                                                    <td class="text-end pe-3 font-monospace text-success fw-bold"><?= number_format((int)$il['checked_rows']) ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- REKAPITULASI BULANAN CAPAIAN PK PEMERIKSAAN STASIUN RADIO -->
        <?php
        if ((int)$mwlYear === 2026) {
            $pk2BulananRows = [
                ['Bulan' => 'Januari',   'fm_t' => 50, 'fm_c' => 0,  'fm_p' => '0.00%',   'tv_t' => 18, 'tv_c' => 0,  'tv_p' => '0.00%',   'rs_t' => 2053, 'rs_c' => 0,       'rs_p' => '0.00%',   'os_t' => 262, 'os_c' => 0,   'os_p' => '0.00%',   'tot' => 0,    'pk' => '0.00%'],
                ['Bulan' => 'Februari',  'fm_t' => 50, 'fm_c' => 19, 'fm_p' => '38.00%',  'tv_t' => 18, 'tv_c' => 2,  'tv_p' => '11.11%',  'rs_t' => 2053, 'rs_c' => 0,       'rs_p' => '0.00%',   'os_t' => 262, 'os_c' => 0,   'os_p' => '0.00%',   'tot' => 21,   'pk' => '0.88%'],
                ['Bulan' => 'Maret',     'fm_t' => 50, 'fm_c' => 23, 'fm_p' => '46.00%',  'tv_t' => 18, 'tv_c' => 4,  'tv_p' => '22.22%',  'rs_t' => 2053, 'rs_c' => 0,       'rs_p' => '0.00%',   'os_t' => 262, 'os_c' => 0,   'os_p' => '0.00%',   'tot' => 27,   'pk' => '1.13%'],
                ['Bulan' => 'April',     'fm_t' => 50, 'fm_c' => 32, 'fm_p' => '64.00%',  'tv_t' => 18, 'tv_c' => 10, 'tv_p' => '55.56%',  'rs_t' => 2053, 'rs_c' => 377,     'rs_p' => '18.37%',  'os_t' => 262, 'os_c' => 180, 'os_p' => '68.65%',  'tot' => 599,  'pk' => '25.14%'],
                ['Bulan' => 'Mei',       'fm_t' => 50, 'fm_c' => 42, 'fm_p' => '84.00%',  'tv_t' => 18, 'tv_c' => 10, 'tv_p' => '55.56%',  'rs_t' => 2053, 'rs_c' => 470,     'rs_p' => '22.90%',  'os_t' => 262, 'os_c' => 180, 'os_p' => '68.65%',  'tot' => 702,  'pk' => '29.46%'],
                ['Bulan' => 'Juni',      'fm_t' => 50, 'fm_c' => 50, 'fm_p' => '100.00%', 'tv_t' => 18, 'tv_c' => 12, 'tv_p' => '66.67%',  'rs_t' => 2053, 'rs_c' => 1087,    'rs_p' => '52.95%',  'os_t' => 262, 'os_c' => 262, 'os_p' => '99.92%',  'tot' => 1411, 'pk' => '59.21%'],
                ['Bulan' => 'Juli',      'fm_t' => 50, 'fm_c' => 50, 'fm_p' => '100.00%', 'tv_t' => 18, 'tv_c' => 17, 'tv_p' => '94.44%',  'rs_t' => 2053, 'rs_c' => 1415,    'rs_p' => '68.93%',  'os_t' => 262, 'os_c' => 262, 'os_p' => '100%',    'tot' => 1744, 'pk' => '73.19%'],
                ['Bulan' => 'Agustus',   'fm_t' => 50, 'fm_c' => 50, 'fm_p' => '100.00%', 'tv_t' => 18, 'tv_c' => 17, 'tv_p' => '94.44%',  'rs_t' => 2053, 'rs_c' => 1415,    'rs_p' => '68.93%',  'os_t' => 262, 'os_c' => 262, 'os_p' => '100%',    'tot' => 1744, 'pk' => '73.19%'],
                ['Bulan' => 'September', 'fm_t' => 50, 'fm_c' => 50, 'fm_p' => '100.00%', 'tv_t' => 18, 'tv_c' => 17, 'tv_p' => '94.44%',  'rs_t' => 2053, 'rs_c' => 1791,    'rs_p' => '87.25%',  'os_t' => 262, 'os_c' => 262, 'os_p' => '100%',    'tot' => 2120, 'pk' => '88.96%'],
                ['Bulan' => 'Oktober',   'fm_t' => 50, 'fm_c' => 50, 'fm_p' => '100.00%', 'tv_t' => 18, 'tv_c' => 18, 'tv_p' => '100.00%', 'rs_t' => 2053, 'rs_c' => 1791,    'rs_p' => '87.25%',  'os_t' => 262, 'os_c' => 262, 'os_p' => '100%',    'tot' => 2121, 'pk' => '89.01%'],
                ['Bulan' => 'November',  'fm_t' => 50, 'fm_c' => 50, 'fm_p' => '100.00%', 'tv_t' => 18, 'tv_c' => 18, 'tv_p' => '100.00%', 'rs_t' => 2053, 'rs_c' => 2052.9,  'rs_p' => '100.00%', 'os_t' => 262, 'os_c' => 262, 'os_p' => '100.00%', 'tot' => 2383, 'pk' => '100.00%'],
                ['Bulan' => 'Desember',  'fm_t' => 50, 'fm_c' => null, 'fm_p' => '0.00%', 'tv_t' => 18, 'tv_c' => null, 'tv_p' => '0.00%', 'rs_t' => 2053, 'rs_c' => null,    'rs_p' => '0.00%',   'os_t' => 262, 'os_c' => null, 'os_p' => '0.00%', 'tot' => null, 'pk' => '0.00%'],
            ];
        } else {
            $pk2BulananRows = [];
            foreach (['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'] as $mName) {
                $pk2BulananRows[] = ['Bulan' => $mName, 'fm_t' => 0, 'fm_c' => null, 'fm_p' => '0.00%', 'tv_t' => 0, 'tv_c' => null, 'tv_p' => '0.00%', 'rs_t' => 0, 'rs_c' => null, 'rs_p' => '0.00%', 'os_t' => 0, 'os_c' => null, 'os_p' => '0.00%', 'tot' => null, 'pk' => '0.00%'];
            }
        }
        ?>
        <div class="cw-bento-card p-0 overflow-hidden mb-3">
            <div class="p-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h6 class="fw-bold mb-0 text-uppercase" style="font-size: 13.5px;">
                        Rekapitulasi Bulanan Capaian PK Pemeriksaan Stasiun Radio — Tahun <?= $mwlYear ?>
                    </h6>
                    <small class="text-muted fs-11.5">Balai Monitor Spektrum Frekuensi Radio dan Infrastruktur Digital Kelas I Samarinda (Siaran FM, TV Digital, Remote Site &amp; Open Shelter)</small>
                </div>
                <a href="pk_view.php?code=PK.2" class="btn btn-light border btn-sm rounded-pill px-3 fw-semibold">
                    <i class="fa-solid fa-chart-pie text-warning me-1"></i> Detail PK.2
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-bordered table-hover table-sm align-middle mb-0" style="font-size: 11.5px;">
                    <thead class="text-center align-middle" style="background: var(--mr-surface-inset, #f8fafc);">
                        <tr>
                            <th rowspan="2" class="ps-3">Bulan</th>
                            <th colspan="6" style="background: rgba(5,150,105,0.10); color: #059669;">Pengukuran Siaran</th>
                            <th colspan="3" style="background: rgba(234,88,12,0.10); color: #ea580c;">Remote Site</th>
                            <th colspan="3" style="background: rgba(2,132,199,0.10); color: #0284c7;">Open Shelter</th>
                            <th rowspan="2">Total Capaian<br>Pemeriksaan Stasiun Radio</th>
                            <th rowspan="2" class="pe-3">Capaian PK<br>Persentasi</th>
                        </tr>
                        <tr>
                            <th>Target FM<br>Siaran</th>
                            <th>Capaian<br>FM</th>
                            <th>% Capaian<br>FM</th>
                            <th>Target TV<br>Digital</th>
                            <th>Capaian TV<br>Digital</th>
                            <th>% Capaian<br>TV Digital</th>
                            <th>Target</th>
                            <th>Capaian</th>
                            <th>% Capaian</th>
                            <th>Target</th>
                            <th>Capaian</th>
                            <th>% Capaian</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pk2BulananRows as $pr): ?>
                            <tr>
                                <td class="ps-3 fw-bold text-nowrap"><?= htmlspecialchars($pr['Bulan']) ?></td>
                                <td class="text-end font-monospace"><?= $pr['fm_t'] ?></td>
                                <td class="text-end font-monospace"><?= $pr['fm_c'] !== null ? $pr['fm_c'] : '<span class="text-muted">–</span>' ?></td>
                                <td class="text-end font-monospace"><?= htmlspecialchars($pr['fm_p']) ?></td>
                                <td class="text-end font-monospace"><?= $pr['tv_t'] ?></td>
                                <td class="text-end font-monospace"><?= $pr['tv_c'] !== null ? $pr['tv_c'] : '<span class="text-muted">–</span>' ?></td>
                                <td class="text-end font-monospace"><?= htmlspecialchars($pr['tv_p']) ?></td>
                                <td class="text-end font-monospace"><?= $pr['rs_t'] ?></td>
                                <td class="text-end font-monospace"><?= $pr['rs_c'] !== null ? $pr['rs_c'] : '<span class="text-muted">–</span>' ?></td>
                                <td class="text-end font-monospace"><?= htmlspecialchars($pr['rs_p']) ?></td>
                                <td class="text-end font-monospace"><?= $pr['os_t'] ?></td>
                                <td class="text-end font-monospace"><?= $pr['os_c'] !== null ? $pr['os_c'] : '<span class="text-muted">–</span>' ?></td>
                                <td class="text-end font-monospace"><?= htmlspecialchars($pr['os_p']) ?></td>
                                <td class="text-end font-monospace fw-bold"><?= $pr['tot'] !== null ? number_format($pr['tot'], 0, ',', '.') : '<span class="text-muted">–</span>' ?></td>
                                <td class="text-end pe-3 font-monospace fw-bold"><?= htmlspecialchars($pr['pk']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- DATABASE STASIUN TARGET MICROWAVELINK (APSTARD) -->
        <div class="cw-bento-card p-0 overflow-hidden mb-4">
            <div class="p-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h6 class="fw-bold mb-0" style="font-size: 14.5px;">Database Stasiun Target Microwavelink (<?= number_format($mwlSummary['total'], 0, ',', '.') ?>)</h6>
                    <small class="text-muted" style="font-size: 11.5px;">Remote Site &amp; Open Shelter APSTARD — klik ikon pin untuk melihat lokasi di peta</small>
                </div>
                <button type="button" class="btn btn-sm rounded-pill px-3 fw-semibold mwl-btn-upload" data-bs-toggle="modal" data-bs-target="#modalMwlUpload">
                    <i class="fa-solid fa-file-arrow-up me-1"></i> Perbarui Data Excel/CSV
                </button>
            </div>

            <div class="mwl-filter-bar">
                <select id="mwlTblCat" class="form-select no-bootstrap-select" style="width: auto; min-width: 150px;">
                    <option value="all">Semua Kategori</option>
                    <option value="remote_site">Remote Site</option>
                    <option value="open_shelter">Open Shelter</option>
                </select>
                <select id="mwlTblStatus" class="form-select no-bootstrap-select" style="width: auto; min-width: 150px;">
                    <option value="all">Semua Status</option>
                    <option value="Sudah Diperiksa">Sudah Diperiksa</option>
                    <option value="Belum Diperiksa">Belum Diperiksa</option>
                </select>
                <select id="mwlTblCity" class="form-select no-bootstrap-select" style="width: auto; min-width: 170px;">
                    <option value="">Semua Kab/Kota</option>
                    <?php foreach ($mwlSummary['cities'] as $ct): ?>
                        <option value="<?= htmlspecialchars($ct['city']) ?>"><?= htmlspecialchars($ct['city']) ?></option>
                    <?php endforeach; ?>
                </select>
                <select id="mwlTblClient" class="form-select no-bootstrap-select" style="width: auto; min-width: 160px;">
                    <option value="">Semua Operator</option>
                    <?php foreach ($mwlSummary['clients'] as $cl): ?>
                        <option value="<?= htmlspecialchars($cl['client_name']) ?>"><?= htmlspecialchars($cl['short_name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="text" id="mwlTblSearch" class="form-control flex-grow-1" style="min-width: 210px;" placeholder="Cari No. ISR, Stasiun, Stasiun Lawan, Perangkat, Link ID...">
                <select id="mwlTblPerPage" class="form-select no-bootstrap-select" style="width: auto;">
                    <option value="25" selected>25 / hal</option>
                    <option value="50">50 / hal</option>
                    <option value="100">100 / hal</option>
                </select>
            </div>

            <div class="table-responsive">
                <table class="table table-hover cw-table mb-0">
                    <thead>
                        <tr>
                            <th class="ps-3">#</th>
                            <th>Kategori</th>
                            <th>No. ISR</th>
                            <th>Operator</th>
                            <th>Stasiun &rarr; Lawan</th>
                            <th>Freq / Pair (MHz)</th>
                            <th class="text-end">BW (kHz)</th>
                            <th>Perangkat</th>
                            <th>Kab/Kota</th>
                            <th class="text-end pe-3">Status</th>
                        </tr>
                    </thead>
                    <tbody id="mwlTargetTbody">
                        <tr><td colspan="10" class="text-center py-4 text-muted">Memuat data target APSTARD...</td></tr>
                    </tbody>
                </table>
            </div>

            <div class="p-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div id="mwlTableInfo" class="text-muted" style="font-size: 12px;">-</div>
                <div id="mwlTablePager" class="d-flex flex-wrap align-items-center gap-1"></div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL UPLOAD EXCEL / CSV TARGET APSTARD -->
<div class="modal fade" id="modalMwlUpload" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 16px; border: 1px solid var(--mr-border, #e2e8f0); background: var(--mr-surface, #fff); color: var(--mr-ink, #0f172a);">
            <form id="mwlUploadForm" enctype="multipart/form-data">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold" style="font-size: 15px;">
                        <i class="fa-solid fa-file-excel text-success me-2"></i>Upload Data Target APSTARD
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div id="mwlUploadAlert" class="d-none"></div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold" style="font-size: 13px;">Kategori Target</label>
                        <select name="site_category" class="form-select no-bootstrap-select">
                            <option value="auto" selected>Auto-deteksi dari isi/nama file (Disarankan)</option>
                            <option value="remote_site">Remote Site</option>
                            <option value="open_shelter">Open Shelter</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold" style="font-size: 13px;">Berkas Excel / CSV APSTARD <span class="text-danger">*</span></label>
                        <input type="file" name="mwl_file" id="mwlFileInput" class="form-control" accept=".xlsx,.xls,.csv" required>
                        <div class="form-text" style="font-size: 11.5px;">
                            Mendukung langsung ekspor <code>.xlsx</code> (termasuk workbook dengan sheet Pivot) maupun <code>.csv</code>. Data kategori terpilih akan diperbarui otomatis.
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-light btn-sm px-3" data-bs-dismiss="modal">Tutup</button>
                    <button type="submit" id="mwlUploadSubmitBtn" class="btn btn-sm px-4 fw-bold mwl-btn-upload">
                        <i class="fa-solid fa-cloud-arrow-up me-1"></i> Unggah &amp; Rekap Otomatis
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
window.MWL_CONFIG = { year: <?= (int)$mwlYear ?> };
window.MWL_INITIAL_SUMMARY = <?= json_encode($mwlSummary, JSON_UNESCAPED_UNICODE) ?>;
</script>
<script src="assets/js/pages/monitoring-mwl.js?v=<?= filemtime(__DIR__ . '/../../../assets/js/pages/monitoring-mwl.js') ?>"></script>
