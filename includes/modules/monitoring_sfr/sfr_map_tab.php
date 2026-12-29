<?php
// includes/modules/monitoring_sfr/sfr_map_tab.php
// Tab 1: Peta GIS & Matriks Target ISR (Database SIMS, Monitoring SFR 15 Pita, Matriks Pivot Kab/Kota x Dinas, & Daftar Target ISR)
$simsTotal     = (int)($simsSummary['total'] ?? 0);
$simsTglQuery  = (string)($simsSummary['tgl_query'] ?? '');
$simsImported  = !empty($simsSummary['imported_at']) ? date('d M Y H:i', strtotime($simsSummary['imported_at'])) : 'Belum ada data';
$simsFilename  = (string)($simsSummary['filename'] ?? '');
$simsServices  = $simsSummary['services'] ?? [];
$all10Cities   = [
    'KUTAI KARTANEGARA', 'KUTAI TIMUR', 'BERAU', 'KOTA BALIKPAPAN', 'PASER',
    'KUTAI BARAT', 'KOTA SAMARINDA', 'PENAJAM PASER UTARA', 'KOTA BONTANG', 'MAHAKAM ULU'
];

// Target ISR stats (digabung dari Tab Target ISR)
$isrTotal      = (int)($targetIsrStats['total'] ?? 0);
$isrTarget60   = (int)($targetIsrStats['target_60'] ?? ceil($isrTotal * 0.6));
$isrV          = (int)($targetIsrStats['termonitor'] ?? 0);
$isrX          = (int)($targetIsrStats['belum'] ?? 0);
$isrPct        = (float)($targetIsrStats['pct'] ?? 0.0);
$isrPctVsTgt60 = (float)($targetIsrStats['pct_vs_target60'] ?? ($isrTarget60 > 0 ? round(($isrV / $isrTarget60) * 100, 1) : 0.0));
$isrCities     = $targetIsrStats['by_city'] ?? [];
$isrDinas      = $targetIsrStats['by_dinas'] ?? [];

// Pivot SIMS Kab/Kota x Dinas (Service)
$simsPivotRows = [];
if (isset($pdo) && $pdo instanceof PDO) {
    try {
        $pStmt = $pdo->query("
            SELECT
                city,
                service,
                COUNT(*) AS total,
                SUM(CASE WHEN LOWER(status_simf) LIKE 'granted%' THEN 1 ELSE 0 END) AS granted,
                SUM(CASE WHEN LOWER(status_simf) LIKE '%cancel%' THEN 1 ELSE 0 END) AS canceled
            FROM sfr_sims_stations
            WHERE city IS NOT NULL AND TRIM(city) != '' AND service IS NOT NULL AND TRIM(service) != ''
            GROUP BY city, service
        ");
        $simsPivotRows = $pStmt ? $pStmt->fetchAll(PDO::FETCH_ASSOC) : [];
    } catch (Throwable $e) {
        $simsPivotRows = [];
    }
}
?>
<div class="tab-pane fade <?= ($activeTab === 'map' || $activeTab === 'target-isr') ? 'show active' : '' ?>" id="tab-map" role="tabpanel">
    <style>
        .sfr-gis-mode-bar {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
            width: 100%;
            padding: 5px;
            border-radius: 14px;
            background: var(--mr-surface-inset, #F1F5F9);
            border: 1px solid var(--mr-border, #E2E8F0);
        }
        .sfr-gis-mode-btn {
            border: 1px solid transparent;
            background: transparent;
            color: var(--mr-muted, #475569);
            font-size: 12px;
            font-weight: 700;
            padding: 8px 14px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            cursor: pointer;
            transition: all .15s ease;
            white-space: nowrap;
            min-width: 0;
        }
        .sfr-gis-mode-btn:hover {
            color: var(--mr-ink, #0F172A);
            background: rgba(37, 99, 235, 0.06);
        }
        .sfr-gis-mode-btn.active {
            background: #1D4ED8;
            color: #FFFFFF;
            box-shadow: 0 4px 12px rgba(29, 78, 216, 0.26);
        }
        .sfr-gis-mode-btn.active .sfr-gis-mode-badge {
            background: rgba(255, 255, 255, 0.22);
            color: #FFFFFF;
        }
        .sfr-gis-mode-badge {
            font-size: 10px;
            font-weight: 800;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            padding: 2px 7px;
            border-radius: 999px;
            background: rgba(15, 23, 42, 0.08);
            color: var(--mr-ink, #334155);
        }
        /* Filter Bar 1 Baris Penuh (gaya Microwavelink) */
        .sfr-gis-filter-bar {
            display: flex;
            flex-wrap: nowrap;
            align-items: center;
            gap: 8px;
            padding: 10px 14px;
            border-radius: 12px;
            background: var(--mr-surface-inset, #F8FAFC);
            border: 1px solid var(--mr-border, #E2E8F0);
            margin-top: 12px;
            margin-bottom: 12px;
            overflow-x: auto;
        }
        .sfr-gis-filter-bar .sfr-gis-fgroup {
            display: flex;
            flex-wrap: nowrap;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
        }
        .sfr-gis-filter-bar .form-select,
        .sfr-gis-filter-bar .form-control,
        .sfr-gis-filter-bar .input-group-text {
            height: 33px;
            font-size: 12px;
        }
        .sfr-gis-filter-divider {
            width: 1px;
            height: 22px;
            background: var(--mr-border, #CBD5E1);
            opacity: 0.7;
            flex-shrink: 0;
        }
        @media (max-width: 991.98px) {
            .sfr-gis-filter-bar { flex-wrap: wrap; }
            .sfr-gis-filter-bar .sfr-gis-fgroup { flex-wrap: wrap; }
            .sfr-gis-filter-divider { display: none; }
        }
        .sfr-gis-kpi-strip {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 10px;
            margin-bottom: 12px;
        }
        .sfr-gis-kpi-strip.is-3col {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
        .sfr-gis-kpi-box {
            padding: 9px 13px;
            border-radius: 12px;
            background: var(--mr-surface-inset, #F8FAFC);
            border: 1px solid var(--mr-border, #E2E8F0);
        }
        .sfr-gis-kpi-lbl {
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .04em;
            color: var(--mr-muted, #64748B);
        }
        .sfr-gis-kpi-num {
            font-size: 16px;
            font-weight: 800;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            color: var(--mr-ink, #0F172A);
            line-height: 1.2;
        }
        .sfr-gis-map-wrap {
            position: relative;
        }
        /* Reset Zoom Button inside Map (top-right, gaya Microwavelink) */
        .sfr-map-reset-btn {
            position: absolute;
            top: 12px;
            right: 12px;
            z-index: 430;
            width: 36px;
            height: 36px;
            border-radius: 10px;
            border: 1px solid var(--mr-border, rgba(148, 163, 184, 0.4));
            background: rgba(255, 255, 255, 0.95);
            color: #1D4ED8;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 3px 10px rgba(15, 23, 42, 0.2);
            cursor: pointer;
            transition: transform .15s ease, background .15s ease, color .15s ease;
        }
        .sfr-map-reset-btn:hover {
            background: #1D4ED8;
            color: #fff;
            border-color: #1D4ED8;
            transform: scale(1.04);
        }
        body[data-theme-version="dark"] .sfr-map-reset-btn {
            background: rgba(15, 23, 42, 0.92);
            color: #60A5FA;
            border-color: rgba(148, 163, 184, 0.3);
        }
        body[data-theme-version="dark"] .sfr-map-reset-btn:hover {
            background: #2563EB;
            color: #fff;
        }
        /* Google Maps-style Expandable Multi-Basemap Switcher (Bottom-Left inside GIS Map) */
        .sfr-gmap-dock {
            position: absolute;
            left: 12px;
            bottom: 14px;
            z-index: 430;
            display: flex;
            align-items: flex-end;
            gap: 8px;
        }
        .sfr-gmap-trigger {
            position: relative;
            width: 64px;
            height: 64px;
            padding: 0;
            border: 2.5px solid #FFFFFF;
            border-radius: 11px;
            overflow: hidden;
            cursor: pointer;
            background: #1B3B2B;
            box-shadow: 0 3px 10px rgba(15, 23, 42, 0.38), 0 0 0 1px rgba(15, 23, 42, 0.14);
            transition: transform .16s ease, box-shadow .16s ease;
            flex-shrink: 0;
        }
        .sfr-gmap-trigger:hover {
            transform: translateY(-1px) scale(1.03);
            box-shadow: 0 6px 16px rgba(15, 23, 42, 0.45);
        }
        .sfr-gmap-tray {
            display: flex;
            align-items: center;
            gap: 6px;
            padding: 6px;
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(15, 23, 42, 0.12);
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.24);
            opacity: 0;
            pointer-events: none;
            transform: translateX(-8px) scale(0.96);
            transform-origin: left center;
            transition: opacity .16s ease, transform .16s ease;
        }
        .sfr-gmap-dock:hover .sfr-gmap-tray,
        .sfr-gmap-dock.is-open .sfr-gmap-tray {
            opacity: 1;
            pointer-events: auto;
            transform: translateX(0) scale(1);
        }
        .sfr-gmap-opt {
            border: 2px solid transparent;
            border-radius: 9px;
            padding: 0;
            width: 56px;
            background: transparent;
            cursor: pointer;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 3px;
            transition: transform .14s ease, border-color .14s ease;
        }
        .sfr-gmap-opt:hover { transform: translateY(-1px); }
        .sfr-gmap-opt-thumb {
            width: 52px;
            height: 40px;
            border-radius: 7px;
            background-size: cover;
            background-position: center;
            border: 1.5px solid rgba(15, 23, 42, 0.14);
            transition: border-color .14s ease, box-shadow .14s ease;
        }
        .sfr-gmap-opt.is-active .sfr-gmap-opt-thumb {
            border-color: #1D4ED8;
            box-shadow: 0 0 0 2px rgba(29, 78, 216, 0.28);
        }
        .sfr-gmap-opt-lbl {
            font-size: 10px;
            font-weight: 700;
            color: #334155;
            line-height: 1.1;
            padding-bottom: 2px;
        }
        .sfr-gmap-opt.is-active .sfr-gmap-opt-lbl { color: #1D4ED8; }
        .sfr-gmap-trig-thumb {
            position: absolute;
            inset: 0;
            background-size: cover;
            background-position: center;
        }
        .sfr-gmap-trig-lbl {
            position: absolute;
            left: 0; right: 0; bottom: 0;
            padding: 10px 4px 4px;
            background: linear-gradient(to top, rgba(15, 23, 42, 0.85) 0%, rgba(15, 23, 42, 0.45) 65%, transparent 100%);
            color: #FFFFFF;
            font-size: 10px;
            font-weight: 700;
            line-height: 1.1;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 4px;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.65);
        }
        .sfr-thumb-street {
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 68 68'%3E%3Crect width='68' height='68' fill='%23f2efe9'/%3E%3Cpath d='M42 0 C40 18, 48 28, 68 35 L68 0 Z' fill='%239cc0f9'/%3E%3Crect x='6' y='6' width='22' height='16' rx='3' fill='%23c8e6c9'/%3E%3Crect x='36' y='40' width='24' height='18' rx='3' fill='%23d7efd8'/%3E%3Cpath d='M0 30 L68 18' stroke='%23ffffff' stroke-width='5' fill='none'/%3E%3Cpath d='M24 0 L18 68' stroke='%23ffffff' stroke-width='4.5' fill='none'/%3E%3Cpath d='M0 50 L68 38' stroke='%23fbbc04' stroke-width='3.5' fill='none'/%3E%3C/svg%3E");
        }
        .sfr-thumb-satellite {
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 68 68'%3E%3Cdefs%3E%3ClinearGradient id='gs' x1='0' y1='0' x2='1' y2='1'%3E%3Cstop offset='0%25' stop-color='%231e4231'/%3E%3Cstop offset='55%25' stop-color='%2327533b'/%3E%3Cstop offset='100%25' stop-color='%23163529'/%3E%3C/linearGradient%3E%3C/defs%3E%3Crect width='68' height='68' fill='url(%23gs)'/%3E%3Cpath d='M42 0 C40 16, 48 26, 68 34 L68 0 Z' fill='%2312344d'/%3E%3Cpath d='M0 44 C18 40, 26 28, 45 20 C52 17, 58 18, 68 22' stroke='%231a4969' stroke-width='6' fill='none'/%3E%3Ccircle cx='18' cy='18' r='11' fill='%232e6344' opacity='0.75'/%3E%3Ccircle cx='30' cy='50' r='13' fill='%23336b48' opacity='0.65'/%3E%3C/svg%3E");
        }
        .sfr-thumb-terrain {
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 68 68'%3E%3Crect width='68' height='68' fill='%23e7ecd8'/%3E%3Cpath d='M0 54 Q18 28 34 40 T68 26 L68 68 L0 68 Z' fill='%23c5d6a4'/%3E%3Cpath d='M0 62 Q22 38 42 50 T68 42 L68 68 L0 68 Z' fill='%239eb97a'/%3E%3Cpath d='M8 22 Q24 14 40 22 T64 16' stroke='%23a39b82' stroke-width='1.5' fill='none' opacity='0.7'/%3E%3Cpath d='M4 34 Q24 24 44 34 T66 28' stroke='%238c8468' stroke-width='1.5' fill='none' opacity='0.65'/%3E%3Cpath d='M44 0 C42 14, 50 20, 68 24 L68 0 Z' fill='%239ecae1'/%3E%3C/svg%3E");
        }
        .sfr-thumb-dark {
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 68 68'%3E%3Crect width='68' height='68' fill='%23111827'/%3E%3Cpath d='M42 0 C40 18, 48 28, 68 35 L68 0 Z' fill='%230b2545'/%3E%3Cpath d='M0 30 L68 18' stroke='%23374151' stroke-width='4' fill='none'/%3E%3Cpath d='M24 0 L18 68' stroke='%23374151' stroke-width='3.5' fill='none'/%3E%3Cpath d='M0 50 L68 38' stroke='%2338bdf8' stroke-width='2.5' stroke-opacity='0.7' fill='none'/%3E%3Ccircle cx='34' cy='34' r='3.5' fill='%2310b981'/%3E%3Ccircle cx='20' cy='46' r='3' fill='%23f59e0b'/%3E%3C/svg%3E");
        }
        .sfr-gis-loading {
            position: absolute;
            inset: 0;
            z-index: 450;
            background: rgba(15, 23, 42, 0.22);
            backdrop-filter: blur(2px);
            border-radius: 16px;
            display: none;
            align-items: center;
            justify-content: center;
        }
        .sfr-gis-loading.is-visible { display: flex; }
        .sfr-gis-loading-pill {
            background: #FFFFFF;
            color: #0F172A;
            padding: 9px 16px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.22);
        }
        .sfr-gis-legend {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-top: 10px;
            padding: 8px 12px;
            border-radius: 10px;
            background: var(--mr-surface-inset, #F8FAFC);
            border: 1px solid var(--mr-border, #E2E8F0);
            font-size: 11px;
            color: var(--mr-muted, #475569);
        }
        .sfr-gis-dot {
            display: inline-block;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            margin-right: 4px;
            vertical-align: middle;
        }
        .sfr-gis-popup-scroll {
            max-height: 220px;
            overflow-y: auto;
            border: 1px solid #E2E8F0;
            border-radius: 8px;
        }
        .sfr-gis-popup-table { width: 100%; border-collapse: collapse; font-size: 10.5px; }
        .sfr-gis-popup-table th {
            position: sticky; top: 0;
            background: #F1F5F9; color: #334155;
            padding: 5px 6px; text-align: left; font-weight: 700;
            border-bottom: 1px solid #CBD5E1;
        }
        .sfr-gis-popup-table td {
            padding: 4px 6px;
            border-bottom: 1px solid #F1F5F9;
            vertical-align: top; color: #0F172A;
        }

        /* Matriks Target & Progress Bars (gaya Microwavelink) */
        .sfr-mat-card {
            background: var(--mr-surface, #FFFFFF);
            border: 1px solid var(--mr-border, #E2E8F0);
            border-radius: 16px;
        }
        .sfr-seg-group {
            display: inline-flex;
            border: 1px solid var(--mr-border, #CBD5E1);
            border-radius: 10px;
            overflow: hidden;
            background: var(--mr-surface, #FFFFFF);
        }
        .sfr-seg-btn {
            border: none;
            background: transparent;
            color: var(--mr-muted, #475569);
            font-size: 11.5px;
            font-weight: 700;
            padding: 5px 11px;
            cursor: pointer;
            transition: background .15s ease, color .15s ease;
            white-space: nowrap;
        }
        .sfr-seg-btn + .sfr-seg-btn {
            border-left: 1px solid var(--mr-border, #E2E8F0);
        }
        .sfr-seg-btn.is-active {
            background: #1D4ED8;
            color: #FFFFFF;
        }
        .sfr-pivot-table th {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: .03em;
            color: var(--mr-muted, #64748B);
            background: var(--mr-surface-inset, #F8FAFC);
            white-space: nowrap;
            padding: 10px 10px;
        }
        .sfr-pivot-table td {
            font-size: 12px;
            color: var(--mr-ink, #0F172A);
            vertical-align: middle;
            padding: 9px 10px;
        }
        .sfr-pivot-city-btn {
            border: none;
            background: transparent;
            padding: 0;
            color: var(--mr-ink, #0F172A);
            font-weight: 700;
            text-align: left;
            cursor: pointer;
        }
        .sfr-pivot-city-btn:hover { color: #1D4ED8; text-decoration: underline; }
        .sfr-pivot-total td {
            background: var(--mr-surface-inset, #F1F5F9);
            border-top: 2px solid var(--mr-border, #CBD5E1);
        }
        .sfr-prog-item {
            width: 100%;
            text-align: left;
            border: 1px solid transparent;
            background: transparent;
            border-radius: 10px;
            padding: 6px 8px;
            cursor: pointer;
            transition: background .15s ease, border-color .15s ease;
        }
        .sfr-prog-item:hover {
            background: rgba(37, 99, 235, 0.06);
            border-color: rgba(37, 99, 235, 0.25);
        }
        .sfr-prog-item.active {
            background: rgba(29, 78, 216, 0.11);
            border-color: #1D4ED8;
        }
        .sfr-prog-track {
            height: 6px;
            border-radius: 99px;
            background: var(--mr-surface-inset, #EEF2F6);
            overflow: hidden;
        }
        .sfr-prog-fill {
            height: 100%;
            border-radius: 99px;
            transition: width .3s ease;
        }

        /* Daftar Target ISR Table */
        .sfr-tisr-table thead th {
            background: var(--mr-surface-inset, #F8FAFC);
            color: var(--mr-muted, #475569);
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            white-space: nowrap;
            border-bottom: 1px solid var(--mr-border, #E2E8F0);
            padding: 10px 12px;
        }
        .sfr-tisr-table tbody td {
            padding: 10px 12px;
            font-size: 12.5px;
            vertical-align: middle;
            border-color: var(--mr-border, #E2E8F0);
            color: var(--mr-ink, #0F172A);
            background: transparent;
        }
        .sfr-tisr-client-cell {
            white-space: normal !important;
            word-break: break-word;
            overflow-wrap: anywhere;
            line-height: 1.4;
            min-width: 220px;
        }
        .sfr-status-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
        }
        .sfr-status-pill.is-v {
            background: rgba(16, 185, 129, 0.14);
            color: #059669;
            border: 1px solid rgba(16, 185, 129, 0.28);
        }
        .sfr-status-pill.is-x {
            background: rgba(239, 68, 68, 0.13);
            color: #DC2626;
            border: 1px solid rgba(239, 68, 68, 0.28);
        }
        .sfr-status-seg .btn {
            border-color: var(--mr-border, #CBD5E1);
            color: var(--mr-muted, #475569);
            background: var(--mr-surface, #FFFFFF);
            font-weight: 600;
        }
        .sfr-status-seg .btn.active {
            background: #1D4ED8 !important;
            color: #FFFFFF !important;
            border-color: #1D4ED8 !important;
        }

        /* Dark Mode Support (All Dark Theme Presets) */
        body[data-theme-version="dark"] .sfr-gis-mode-bar,
        body[data-theme-version="dark"] .sfr-gis-filter-bar,
        body[data-theme-version="dark"] .sfr-gis-kpi-box,
        body[data-theme-version="dark"] .sfr-gis-legend {
            background: var(--mr-surface-inset, #1A1D26);
            border-color: var(--mr-border, #262A36);
            color: #CBD5E1;
        }
        body[data-theme-version="dark"] .sfr-mat-card {
            background: var(--mr-surface, #13151B);
            border-color: var(--mr-border, #262A36);
            color: #F1F5F9;
        }
        body[data-theme-version="dark"] .sfr-gmap-tray {
            background: rgba(19, 21, 27, 0.96);
            border-color: rgba(255, 255, 255, 0.14);
        }
        body[data-theme-version="dark"] .sfr-gmap-opt-lbl { color: #CBD5E1; }
        body[data-theme-version="dark"] .sfr-gmap-opt.is-active .sfr-gmap-opt-lbl { color: #60A5FA; }
        body[data-theme-version="dark"] .sfr-gis-mode-btn { color: #94A3B8; }
        body[data-theme-version="dark"] .sfr-gis-mode-btn:hover { color: #F8FAFC; background: rgba(59, 130, 246, 0.14); }
        body[data-theme-version="dark"] .sfr-gis-mode-badge { background: rgba(255, 255, 255, 0.10); color: #E2E8F0; }
        body[data-theme-version="dark"] .sfr-gis-kpi-num,
        body[data-theme-version="dark"] .sfr-pivot-city-btn,
        body[data-theme-version="dark"] #sfrMapCardTitle { color: #F8FAFC !important; }
        body[data-theme-version="dark"] .sfr-gis-loading-pill { background: #1E293B; color: #F8FAFC; }
        body[data-theme-version="dark"] .sfr-status-pill.is-v { background: rgba(16, 185, 129, 0.20); color: #34D399; }
        body[data-theme-version="dark"] .sfr-status-pill.is-x { background: rgba(239, 68, 68, 0.20); color: #F87171; }
        body[data-theme-version="dark"] .sfr-tisr-table thead th,
        body[data-theme-version="dark"] .sfr-pivot-table th {
            background: #1A1D26 !important;
            color: #94A3B8 !important;
            border-color: #262A36 !important;
        }
        body[data-theme-version="dark"] .sfr-tisr-table tbody td,
        body[data-theme-version="dark"] .sfr-pivot-table td {
            color: #E2E8F0 !important;
            border-color: #262A36 !important;
        }
        body[data-theme-version="dark"] .sfr-pivot-total td { background: #1A1D26 !important; }
        @media (max-width: 767.98px) {
            .sfr-gis-mode-bar { display: flex; flex-wrap: nowrap; overflow-x: auto; }
            .sfr-gis-mode-btn { flex: 0 0 auto; }
            .sfr-gis-kpi-strip { grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 4px; }
            .sfr-gis-kpi-strip.is-3col { grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 5px; }
        }
    </style>

    <!-- ============================================================ -->
    <!-- BAGIAN 1: PETA GIS INTERAKTIF (FULL WIDTH)                   -->
    <!-- ============================================================ -->
    <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-header border-0 pb-2 d-flex justify-content-between align-items-center flex-nowrap flex-md-wrap gap-2">
            <div class="min-w-0">
                <h5 class="fw-bold mb-0 fs-15 text-dark" id="sfrMapCardTitle">
                    <i class="fa-solid fa-satellite text-primary me-1 me-md-2"></i>
                    <span id="sfrMapTitleText" class="d-none d-md-inline">Peta Database SIMS — Sebaran Stasiun ISR Kalimantan Timur</span>
                    <span class="d-md-none">Peta Sebaran ISR Kalimantan Timur</span>
                </h5>
            </div>
            <div class="d-flex flex-shrink-0 align-items-center gap-2">
                <span class="text-muted fs-11 d-none d-md-inline" title="<?= htmlspecialchars($simsFilename) ?>">
                    <i class="fa-solid fa-server text-primary me-1"></i>
                    SIMS: <strong class="font-monospace"><?= htmlspecialchars($simsTglQuery ?: $simsImported) ?></strong>
                </span>
                <button type="button" class="btn btn-xs btn-primary rounded-pill px-2.5 px-md-3 py-1 fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#modalUploadSims" title="Update Database SIMS" aria-label="Update Database SIMS">
                    <i class="fa-solid fa-cloud-arrow-up me-md-1"></i><span class="d-none d-md-inline">Update Database SIMS</span>
                </button>
            </div>
        </div>

        <div class="card-body p-3 pt-2">
            <!-- 2-MODE MAP SWITCHER -->
            <div class="sfr-gis-mode-bar" role="group" aria-label="Mode Peta GIS Monitoring SFR">
                <button type="button" class="sfr-gis-mode-btn active" id="btnModeSims" onclick="setSfrMapMode('sims')">
                    <i class="fa-solid fa-database"></i>
                    <span class="text-truncate">Database SIMS</span>
                    <span class="sfr-gis-mode-badge" id="badgeModeSims"><?= number_format($simsTotal, 0, ',', '.') ?></span>
                </button>
                <button type="button" class="sfr-gis-mode-btn" id="btnMode15Pita" onclick="setSfrMapMode('monitoring_15pita')">
                    <i class="fa-solid fa-wave-square"></i>
                    <span class="text-truncate">Monitoring SFR 15 Pita</span>
                    <span class="sfr-gis-mode-badge" id="badgeMode15Pita"><?= number_format($sfr15PitaTotalCount, 0, ',', '.') ?></span>
                </button>
            </div>

            <!-- FILTER BAR 1 BARIS PENUH -->
            <div class="sfr-gis-filter-bar">
                <!-- Filter khusus Mode 1: Database SIMS -->
                <div id="sfrFilterGroupSims" class="sfr-gis-fgroup d-flex">
                    <select id="sfrSimsStatusSel" class="form-select form-select-sm no-bootstrap-select sfr-select" style="width: 165px;" onchange="loadSfrGisMap(false)">
                        <option value="all">Status</option>
                        <option value="granted">Granted (Aktif)</option>
                        <option value="mod">Under Modification</option>
                        <option value="canceled">Prelim. Canceled</option>
                    </select>
                    <select id="sfrSimsServiceSel" class="form-select form-select-sm no-bootstrap-select sfr-select" style="width: 205px;" onchange="loadSfrGisMap(false)">
                        <option value="">Dinas</option>
                        <?php foreach ($simsServices as $srv): ?>
                            <option value="<?= htmlspecialchars($srv['service']) ?>">
                                <?= htmlspecialchars($srv['service']) ?> (<?= number_format((int)$srv['cnt']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Filter khusus Mode 2: Hasil Monitoring SFR 15 Pita -->
                <div id="sfrFilterGroup15Pita" class="sfr-gis-fgroup d-none">
                    <select id="sfr15PitaBandSel" class="form-select form-select-sm no-bootstrap-select sfr-select" style="width: 215px;" onchange="loadSfrGisMap(false)">
                        <option value="">Semua 15 Pita Frekuensi</option>
                        <?php foreach ($sfr15PitaBandsList as $bd): ?>
                            <option value="<?= htmlspecialchars($bd['freq_band']) ?>">
                                <?= htmlspecialchars($bd['freq_band']) ?> (<?= number_format((int)$bd['cnt']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <select id="sfr15PitaLegalitySel" class="form-select form-select-sm no-bootstrap-select sfr-select" style="width: 155px;" onchange="loadSfrGisMap(false)">
                        <option value="all">Semua Legalitas</option>
                        <option value="BERIZIN">BERIZIN</option>
                        <option value="CLEAR">CLEAR</option>
                        <option value="OFF AIR">OFF AIR</option>
                        <option value="KADALUARSA">KADALUARSA</option>
                    </select>
                </div>

                <span class="sfr-gis-filter-divider"></span>

                <!-- Filter Bersama: Kab/Kota & Cari Cepat -->
                <select id="sfrMapCitySel" class="form-select form-select-sm no-bootstrap-select sfr-select" style="width: 185px;" onchange="loadSfrGisMap(true)">
                    <option value="">Kab/Kota</option>
                    <?php foreach ($all10Cities as $ct): ?>
                        <option value="<?= htmlspecialchars($ct) ?>"><?= htmlspecialchars($ct) ?></option>
                    <?php endforeach; ?>
                </select>

                <div class="input-group input-group-sm sfr-search-group" style="flex: 1 1 180px; min-width: 160px;">
                    <span class="input-group-text"><i class="fa-solid fa-magnifying-glass fs-11"></i></span>
                    <input type="text" id="sfrMapSearchInput" class="form-control" placeholder="Cari..." oninput="onSfrMapSearchInput()">
                </div>
            </div>

            <!-- LIVE KPI STRIP -->
            <div class="sfr-gis-kpi-strip is-3col" id="sfrMapKpiStrip">
                <div class="sfr-gis-kpi-box" id="kpiBox1">
                    <div class="sfr-gis-kpi-lbl" id="kpiLbl1">Total Data ISR</div>
                    <div class="sfr-gis-kpi-num text-primary" id="kpiVal1"><?= number_format($simsTotal, 0, ',', '.') ?></div>
                </div>
                <div class="sfr-gis-kpi-box" id="kpiBox2">
                    <div class="sfr-gis-kpi-lbl" id="kpiLbl2">Granted (Aktif)</div>
                    <div class="sfr-gis-kpi-num text-success" id="kpiVal2"><?= number_format((int)($simsSummary['granted'] ?? 0), 0, ',', '.') ?></div>
                </div>
                <div class="sfr-gis-kpi-box" id="kpiBox3">
                    <div class="sfr-gis-kpi-lbl" id="kpiLbl3">Prelim. Canceled</div>
                    <div class="sfr-gis-kpi-num text-danger" id="kpiVal3"><?= number_format((int)($simsSummary['canceled'] ?? 0), 0, ',', '.') ?></div>
                </div>
                <div class="sfr-gis-kpi-box d-none" id="kpiBox4">
                    <div class="sfr-gis-kpi-lbl" id="kpiLbl4"></div>
                    <div class="sfr-gis-kpi-num" id="kpiVal4">0</div>
                </div>
            </div>

            <!-- LEAFLET MAP CONTAINER -->
            <div class="sfr-gis-map-wrap">
                <div class="sfr-gis-loading" id="sfrMapLoadingOverlay">
                    <div class="sfr-gis-loading-pill">
                        <i class="fa-solid fa-spinner fa-spin text-primary me-2"></i> Memuat sebaran peta GIS...
                    </div>
                </div>
                <div id="sfrGisMap"></div>

                <!-- Tombol Reset Zoom di dalam Peta (Pojok Kanan Atas) -->
                <button type="button" id="btnSfrResetZoom" class="sfr-map-reset-btn" onclick="resetSfrGisZoom()" title="Reset Zoom Peta">
                    <i class="fa-solid fa-crosshairs"></i>
                </button>

                <!-- Switcher Layer Peta (Peta, Satelit, Terrain, Gelap) gaya Google Maps -->
                <div class="sfr-gmap-dock" id="sfrGisLayerDock">
                    <button type="button" class="sfr-gmap-trigger" id="btnSfrGisLayerTrigger" onclick="toggleSfrGisLayerMenu(event)" title="Pilih Jenis Peta (Peta, Satelit, Terrain, Gelap)" aria-label="Pilih Lapisan Peta">
                        <span class="sfr-gmap-trig-thumb sfr-thumb-satellite" id="sfrGisTrigThumb" aria-hidden="true"></span>
                        <span class="sfr-gmap-trig-lbl" id="sfrGisTrigLbl">
                            <i class="fa-solid fa-layer-group"></i><span>Lapisan</span>
                        </span>
                    </button>
                    <div class="sfr-gmap-tray" role="group" aria-label="Pilihan Lapisan Peta">
                        <button type="button" class="sfr-gmap-opt is-active" data-basemap="street" onclick="setSfrGisBasemap('street', event)">
                            <span class="sfr-gmap-opt-thumb sfr-thumb-street"></span>
                            <span class="sfr-gmap-opt-lbl">Peta</span>
                        </button>
                        <button type="button" class="sfr-gmap-opt" data-basemap="satellite" onclick="setSfrGisBasemap('satellite', event)">
                            <span class="sfr-gmap-opt-thumb sfr-thumb-satellite"></span>
                            <span class="sfr-gmap-opt-lbl">Satelit</span>
                        </button>
                        <button type="button" class="sfr-gmap-opt" data-basemap="terrain" onclick="setSfrGisBasemap('terrain', event)">
                            <span class="sfr-gmap-opt-thumb sfr-thumb-terrain"></span>
                            <span class="sfr-gmap-opt-lbl">Terrain</span>
                        </button>
                        <button type="button" class="sfr-gmap-opt" data-basemap="dark" onclick="setSfrGisBasemap('dark', event)">
                            <span class="sfr-gmap-opt-thumb sfr-thumb-dark"></span>
                            <span class="sfr-gmap-opt-lbl">Gelap</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- DYNAMIC LEGEND -->
            <div class="sfr-gis-legend" id="sfrMapLegend">
                <div>
                    <strong class="me-2">Legenda:</strong>
                    <span class="me-3"><span class="sfr-gis-dot" style="background:#10B981;"></span>Granted (Aktif)</span>
                    <span class="me-3"><span class="sfr-gis-dot" style="background:#F59E0B;"></span>Under Modification</span>
                    <span><span class="sfr-gis-dot" style="background:#EF4444;"></span>Prelim. Canceled</span>
                </div>
            </div>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- BAGIAN 2: MATRIKS TARGET ISR (KAB/KOTA x DINAS) & REALISASI  -->
    <!-- ============================================================ -->
    <div class="row g-3 mb-4" id="sfrTargetMatrixSection">
        <div class="col-lg-7">
            <div class="sfr-mat-card overflow-hidden h-100">
                <div class="p-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h6 class="fw-bold mb-0" style="font-size: 14.5px;">Matriks Sebaran Kab/Kota &times; Dinas</h6>
                    <div class="sfr-seg-group" role="group">
                        <button type="button" class="sfr-seg-btn sfr-pivot-metric-btn is-active" data-metric="total" onclick="setSfrPivotMetric('total')">Semua</button>
                        <button type="button" class="sfr-seg-btn sfr-pivot-metric-btn" data-metric="granted" onclick="setSfrPivotMetric('granted')">Granted</button>
                        <button type="button" class="sfr-seg-btn sfr-pivot-metric-btn" data-metric="canceled" onclick="setSfrPivotMetric('canceled')">Canceled</button>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover sfr-pivot-table mb-0">
                        <thead id="sfrPivotHead"></thead>
                        <tbody id="sfrPivotBody"></tbody>
                    </table>
                </div>
            </div>
            <script>window.sfrSimsPivotRows = <?= json_encode($simsPivotRows, JSON_UNESCAPED_UNICODE) ?>;</script>
        </div>

        <div class="col-lg-5 d-flex flex-column gap-3">
            <!-- Realisasi per Kab/Kota -->
            <div class="sfr-mat-card p-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-bold" style="font-size: 13.5px;"><i class="fa-solid fa-city text-primary me-2"></i>Realisasi per Kab/Kota</span>
                    <button type="button" class="btn btn-xs btn-link text-decoration-none p-0 fs-11 fw-semibold" onclick="setTargetIsrCityChip(''); selectSfrMapCity('');">Reset</button>
                </div>
                <div class="d-flex flex-column gap-1" style="max-height: 295px; overflow-y: auto;">
                    <?php foreach ($isrCities as $cName => $cd):
                        $cTgt60 = (int)($cd['target_60'] ?? ceil($cd['total'] * 0.6));
                        $cAch60 = !empty($cd['achieved_60']) || ($cTgt60 > 0 && $cd['v'] >= $cTgt60);
                        $cKurang = max(0, $cTgt60 - (int)$cd['v']);
                    ?>
                        <button type="button" class="sfr-prog-item tisr-city-chip" data-city="<?= htmlspecialchars($cName) ?>" onclick="setTargetIsrCityChip('<?= htmlspecialchars($cName, ENT_QUOTES) ?>'); selectSfrMapCity('<?= htmlspecialchars($cName, ENT_QUOTES) ?>');">
                            <div class="d-flex justify-content-between align-items-center mb-1" style="font-size: 12px;">
                                <span class="fw-semibold text-truncate me-2"><?= htmlspecialchars($cName) ?></span>
                                <span class="font-monospace text-nowrap">
                                    <strong><?= number_format($cd['v']) ?></strong>/<?= number_format($cd['total']) ?>
                                    <span class="ms-1 badge rounded-pill <?= $cAch60 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?>" style="font-size: 10px;">
                                        <?= $cAch60 ? $cd['pct'] . '%' : '-' . $cKurang ?>
                                    </span>
                                </span>
                            </div>
                            <div class="sfr-prog-track">
                                <div class="sfr-prog-fill <?= $cAch60 ? 'bg-success' : 'bg-warning' ?>" style="width: <?= min(100, $cd['pct']) ?>%;"></div>
                            </div>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Realisasi per Dinas -->
            <div class="sfr-mat-card p-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-bold" style="font-size: 13.5px;"><i class="fa-solid fa-layer-group text-primary me-2"></i>Realisasi per Dinas</span>
                    <button type="button" class="btn btn-xs btn-link text-decoration-none p-0 fs-11 fw-semibold" onclick="setTargetIsrDinasChip('')">Semua</button>
                </div>
                <div class="d-flex flex-column gap-1">
                    <?php foreach ($isrDinas as $dName => $dd): ?>
                        <button type="button" class="sfr-prog-item tisr-dinas-chip" data-dinas="<?= htmlspecialchars($dName) ?>" onclick="setTargetIsrDinasChip('<?= htmlspecialchars($dName, ENT_QUOTES) ?>')">
                            <div class="d-flex justify-content-between align-items-center mb-1" style="font-size: 12px;">
                                <span class="fw-semibold text-truncate me-2"><?= htmlspecialchars($dName) ?></span>
                                <span class="font-monospace text-nowrap">
                                    <strong><?= number_format($dd['v']) ?></strong>/<?= number_format($dd['total']) ?>
                                    <span class="ms-1 <?= $dd['x'] > 0 ? 'text-danger fw-bold' : 'text-success fw-bold' ?>" style="font-size: 10.5px;">
                                        <?= $dd['x'] > 0 ? '(' . $dd['x'] . ' x)' : '(OK)' ?>
                                    </span>
                                </span>
                            </div>
                            <div class="sfr-prog-track">
                                <div class="sfr-prog-fill bg-primary" style="width: <?= min(100, $dd['pct']) ?>%;"></div>
                            </div>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- BAGIAN 3: DAFTAR TARGET ISR TERMONITOR (SEARCH & PAGINASI)   -->
    <!-- ============================================================ -->
    <div class="sfr-mat-card p-3" id="sfrTargetTableSection">
        <div class="d-flex justify-content-between align-items-center gap-2 mb-3 flex-nowrap flex-md-wrap">
            <div class="min-w-0">
                <h6 class="fw-bold mb-0" style="font-size: 14.5px;">
                    <span class="d-none d-md-inline">Daftar Target ISR Termonitor (<?= number_format($isrTotal, 0, ',', '.') ?> Frekuensi Berizin)</span>
                    <span class="d-md-none">Target ISR Termonitor</span>
                </h6>
                <small class="text-muted" style="font-size: 11.5px;">Termonitor: <strong class="text-success"><?= number_format($isrV, 0, ',', '.') ?></strong> &bull; Belum: <strong class="text-danger"><?= number_format($isrX, 0, ',', '.') ?></strong></small>
            </div>
            <div class="d-flex align-items-center gap-1.5 gap-md-2 flex-shrink-0">
                <button type="button" id="btnExportTargetIsrCsv" onclick="exportTargetIsrCsv()" class="btn btn-light border btn-sm rounded-pill px-2.5 px-md-3 fw-semibold" title="Ekspor CSV" aria-label="Ekspor CSV">
                    <i class="fa-solid fa-file-csv text-success me-md-1"></i><span class="d-none d-md-inline">Ekspor CSV</span>
                </button>
                <button type="button" class="btn btn-primary btn-sm rounded-pill px-2.5 px-md-3 fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#modalUploadTargetIsr" title="Update Target ISR" aria-label="Update Target ISR">
                    <i class="fa-solid fa-cloud-arrow-up me-md-1"></i><span class="d-none d-md-inline">Update Target ISR</span>
                </button>
            </div>
        </div>

        <style>
            @media (max-width: 767.98px) {
                .sfr-tisr-row1 {
                    display: grid !important;
                    grid-template-columns: 1.2fr 1fr 0.9fr;
                    gap: 6px;
                    margin-bottom: 8px;
                }
                .sfr-tisr-row1 .sfr-search-group,
                .sfr-tisr-row1 .form-select,
                .sfr-tisr-row1 .form-control,
                .sfr-tisr-row1 .input-group-text {
                    height: 34px !important;
                    min-height: 34px !important;
                    font-size: 11.5px !important;
                }
                .sfr-tisr-row1 .form-select {
                    padding: 4px 22px 4px 8px !important;
                    width: 100% !important;
                }
                .sfr-tisr-row2 {
                    display: flex !important;
                    align-items: center;
                    gap: 6px;
                    margin-bottom: 12px;
                }
                .sfr-tisr-row2 .sfr-status-seg {
                    flex: 1 1 auto;
                    min-width: 0;
                    height: 34px;
                }
                .sfr-tisr-row2 .sfr-status-seg .btn {
                    height: 34px;
                    display: inline-flex;
                    align-items: center;
                    justify-content: center;
                    font-size: 11.5px !important;
                    padding: 0 6px !important;
                }
                .sfr-tisr-row2 #tisrPageSize {
                    width: 58px !important;
                    height: 34px !important;
                    min-height: 34px !important;
                    font-size: 11.5px !important;
                    padding: 4px 20px 4px 8px !important;
                    flex-shrink: 0;
                }
                .sfr-tisr-row2 .sfr-tisr-reset-btn {
                    width: 34px;
                    height: 34px;
                    padding: 0 !important;
                    display: inline-flex;
                    align-items: center;
                    justify-content: center;
                    flex-shrink: 0;
                }
            }
            @media (min-width: 768px) {
                .sfr-tisr-toolbar-wrap {
                    display: flex;
                    flex-wrap: wrap;
                    align-items: center;
                    gap: 8px;
                    margin-bottom: 14px;
                }
                .sfr-tisr-row1 {
                    display: contents;
                }
                .sfr-tisr-row2 {
                    display: contents;
                }
            }
        </style>

        <div class="sfr-tisr-toolbar-wrap">
            <div class="sfr-tisr-row1">
                <div class="input-group input-group-sm sfr-search-group" style="flex: 1 1 210px; min-width: 170px;">
                    <span class="input-group-text px-2"><i class="fa-solid fa-magnifying-glass fs-11"></i></span>
                    <input type="text" id="tisrSearchInput" class="form-control px-2" placeholder="Cari Client / Frekuensi (MHz)..." oninput="filterTargetIsrTable(true)">
                </div>
                <select id="tisrFilterCity" class="form-select form-select-sm no-bootstrap-select sfr-select" style="width: 165px;" onchange="filterTargetIsrTable(true)">
                    <option value="">Semua Kab/Kota</option>
                    <?php foreach (array_keys($isrCities) as $cName): ?>
                        <option value="<?= htmlspecialchars($cName) ?>"><?= htmlspecialchars($cName) ?></option>
                    <?php endforeach; ?>
                </select>
                <select id="tisrFilterDinas" class="form-select form-select-sm no-bootstrap-select sfr-select" style="width: 160px;" onchange="filterTargetIsrTable(true)">
                    <option value="">Semua Dinas</option>
                    <?php foreach (array_keys($isrDinas) as $dName): ?>
                        <option value="<?= htmlspecialchars($dName) ?>"><?= htmlspecialchars($dName) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="sfr-tisr-row2">
                <div class="btn-group btn-group-sm sfr-status-seg" role="group">
                    <button type="button" class="btn active px-2 text-nowrap" data-tisr-status="all" onclick="setTargetIsrStatusFilter('all')">Semua</button>
                    <button type="button" class="btn px-2 text-nowrap" data-tisr-status="v" onclick="setTargetIsrStatusFilter('v')">Termonitor<span class="d-none d-md-inline"> (v)</span></button>
                    <button type="button" class="btn px-2 text-nowrap" data-tisr-status="x" onclick="setTargetIsrStatusFilter('x')">Belum<span class="d-none d-md-inline"> (x)</span></button>
                </div>
                <select id="tisrPageSize" class="form-select form-select-sm no-bootstrap-select sfr-select" style="width: 72px;" onchange="filterTargetIsrTable(true)">
                    <option value="25" selected>25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                </select>
                <button type="button" class="btn btn-sm btn-light border sfr-tisr-reset-btn" onclick="resetTargetIsrFilters()" title="Reset Filter" aria-label="Reset Filter">
                    <i class="fa-solid fa-rotate-left"></i>
                </button>
            </div>
        </div>
        <script>
        (function() {
            if (window.innerWidth < 768) {
                var inp = document.getElementById('tisrSearchInput');
                if (inp) inp.placeholder = 'Cari...';
                var c = document.getElementById('tisrFilterCity');
                if (c && c.options[0]) c.options[0].text = 'Kab/Kota';
                var d = document.getElementById('tisrFilterDinas');
                if (d && d.options[0]) d.options[0].text = 'Dinas';
            }
        })();
        </script>

        <div class="table-responsive border rounded-3">
            <table class="table table-hover align-middle mb-0 sfr-tisr-table" id="tableTargetIsr">
                <thead>
                    <tr>
                        <th class="text-center" style="width: 56px;">No</th>
                        <th style="min-width: 165px;">Kab/Kota</th>
                        <th style="min-width: 165px;">Dinas</th>
                        <th style="min-width: 240px;">Client</th>
                        <th class="text-center" style="width: 135px;">Termonitor</th>
                        <th class="text-end" style="width: 115px;">Freq (MHz)</th>
                        <th class="text-end" style="width: 120px;">Freq Pair (MHz)</th>
                    </tr>
                </thead>
                <tbody id="tisrTableBody"></tbody>
            </table>
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-3">
            <div class="fs-12 text-muted font-monospace" id="tisrResultInfo">Memuat data...</div>
            <nav aria-label="Paginasi Target ISR">
                <ul class="pagination pagination-sm mb-0" id="tisrPagination"></ul>
            </nav>
        </div>
    </div>
</div>
