<?php
// includes/pk_views/pk2_station_portal.php
// Portal Lengkap Pemeriksaan Stasiun Radio (PK.2) — Mengadopsi Struktur Referensi 4-Tab untuk Data Riil Balmon Samarinda

// 1. Aggregate Real Station & MW Link Records from monitoring_reports (cat 2, 3, 4)
$pk2RawReports = $pdo->query("
    SELECT r.*, u.name as officer_name
    FROM monitoring_reports r
    LEFT JOIN users u ON r.user_id = u.id
    WHERE r.category_id IN (2, 3, 4)
    ORDER BY r.date_monitored DESC, r.id DESC
")->fetchAll(PDO::FETCH_ASSOC);

$stationRecords = []; // Unified station/site records for Map, Executive & Findings tables
$opselStats = [
    'Telkomsel' => ['sesuai' => 0, 'off_air' => 0, 'tidak_berizin' => 0, 'param_teknis' => 0, 'total' => 0],
    'Telkom'    => ['sesuai' => 0, 'off_air' => 0, 'tidak_berizin' => 0, 'param_teknis' => 0, 'total' => 0],
    'Indosat'   => ['sesuai' => 0, 'off_air' => 0, 'tidak_berizin' => 0, 'param_teknis' => 0, 'total' => 0],
    'XLSMART'   => ['sesuai' => 0, 'off_air' => 0, 'tidak_berizin' => 0, 'param_teknis' => 0, 'total' => 0],
    'Radio FM'  => ['sesuai' => 0, 'off_air' => 0, 'tidak_berizin' => 0, 'param_teknis' => 0, 'total' => 0],
    'TV Digital'=> ['sesuai' => 0, 'off_air' => 0, 'tidak_berizin' => 0, 'param_teknis' => 0, 'total' => 0],
];
$kabStats = [];
$offAirRecords = [];
$findingRecords = [];
$signalTrendPoints = [];

$fieldSesuai = 0;
$fieldOffAir = 0;
$fieldTidakBerizin = 0;
$fieldParamTeknis = 0;

$normalizeKab = function($kab) {
    $k = trim((string)$kab);
    if ($k === '') return 'Lainnya';
    $k = preg_replace('/^Kabupaten\s+/i', 'Kab. ', $k);
    return $k;
};

foreach ($pk2RawReports as $rep) {
    $catId = (int)$rep['category_id'];
    $td = json_decode($rep['technical_data'] ?? '{}', true) ?: [];
    $repStatus = $rep['status'] ?? 'submitted';

    // Skip collective summary row id 29 when counting individual operator breakdowns to avoid double counting
    $isCollectiveMwl = ($catId === 2 && !empty($td['inspection_summary']['grand_total_link']));

    if ($catId === 2 && !$isCollectiveMwl) {
        $tName = $rep['target_name'] ?? '';
        $opsel = 'Telkomsel';
        if (stripos($tName, 'Telekomunikasi Indonesia') !== false || stripos($tName, 'Telkom,') !== false) $opsel = 'Telkom';
        elseif (stripos($tName, 'Indosat') !== false) $opsel = 'Indosat';
        elseif (stripos($tName, 'XL') !== false) $opsel = 'XLSMART';

        $kab = $normalizeKab(explode('(', $rep['location'] ?? '')[0]);
        $sum = $td['inspection_summary'] ?? [];
        $ses = (int)($sum['sesuai_isr'] ?? 1);
        $off = (int)($sum['tidak_aktif'] ?? 0);
        $tb  = (int)($sum['tidak_berizin'] ?? 0);
        $pt  = (int)($sum['tidak_sesuai_param'] ?? 0);
        $tot = (int)($sum['total_link'] ?? ($ses + $off + $tb + $pt));

        $opselStats[$opsel]['sesuai'] += $ses;
        $opselStats[$opsel]['off_air'] += $off;
        $opselStats[$opsel]['tidak_berizin'] += $tb;
        $opselStats[$opsel]['param_teknis'] += $pt;
        $opselStats[$opsel]['total'] += $tot;

        $fieldSesuai += $ses;
        $fieldOffAir += $off;
        $fieldTidakBerizin += $tb;
        $fieldParamTeknis += $pt;

        if (!isset($kabStats[$kab])) $kabStats[$kab] = ['sesuai' => 0, 'off_air' => 0, 'temuan' => 0, 'total' => 0];
        $kabStats[$kab]['sesuai'] += $ses;
        $kabStats[$kab]['off_air'] += $off;
        $kabStats[$kab]['temuan'] += ($tb + $pt);
        $kabStats[$kab]['total'] += $tot;

        $stationRecords[] = [
            'id' => (int)$rep['id'],
            'code' => $rep['report_code'],
            'name' => $rep['target_name'],
            'jenis' => 'MW Link / Open Shelter',
            'opsel' => $opsel,
            'kab' => $kab,
            'freq' => $rep['frequency'] ?: '-',
            'isr' => $td['isr_number'] ?? '-',
            'status' => $off > 0 ? 'Sebagian Off Air' : 'Sesuai ISR',
            'status_key' => $off > 0 ? 'off_air' : 'sesuai',
            'date' => $rep['date_monitored'],
            'lat' => (float)($rep['latitude'] ?: -0.5021),
            'lng' => (float)($rep['longitude'] ?: 117.1537),
            'metric' => 'RSL: ' . ($td['rsl'] ?? ($td['received_signal_level'] ?? '-')),
            'detail' => "{$tot} Link ({$ses} Sesuai, {$off} Off Air)",
        ];

        if ($off > 0) {
            $offAirRecords[] = [
                'id' => (int)$rep['id'],
                'code' => $rep['report_code'],
                'name' => $rep['target_name'],
                'jenis' => 'MW Link Open Shelter',
                'kab' => $kab,
                'freq' => $rep['frequency'] ?: '-',
                'isr' => $td['isr_number'] ?? '-',
                'count_off' => $off,
                'count_total' => $tot,
                'date' => $rep['date_monitored'],
            ];
        }
    } elseif ($catId === 3 && $repStatus !== 'draft') {
        $rows = $td['raw_rows'] ?? [];
        if (empty($rows) && !empty($td['raw_row'])) $rows = [$td['raw_row']];

        foreach ($rows as $rr) {
            $stRaw = trim($rr['status'] ?? 'Sesuai ISR');
            $isOff = (stripos($stRaw, 'Tidak Aktif') !== false || stripos($stRaw, 'Off') !== false);
            $isTb  = (stripos($stRaw, 'Tidak Berizin') !== false);
            $isPt  = (stripos($stRaw, 'Parameter') !== false);

            $statusKey = $isTb ? 'tidak_berizin' : ($isPt ? 'param_teknis' : ($isOff ? 'off_air' : 'sesuai'));
            $kab = $normalizeKab($rr['kab_kota'] ?? $rep['location']);

            if ($statusKey === 'sesuai') { $opselStats['Radio FM']['sesuai']++; $fieldSesuai++; }
            elseif ($statusKey === 'off_air') { $opselStats['Radio FM']['off_air']++; $fieldOffAir++; }
            elseif ($statusKey === 'tidak_berizin') { $opselStats['Radio FM']['tidak_berizin']++; $fieldTidakBerizin++; }
            else { $opselStats['Radio FM']['param_teknis']++; $fieldParamTeknis++; }
            $opselStats['Radio FM']['total']++;

            if (!isset($kabStats[$kab])) $kabStats[$kab] = ['sesuai' => 0, 'off_air' => 0, 'temuan' => 0, 'total' => 0];
            if ($statusKey === 'sesuai') $kabStats[$kab]['sesuai']++;
            elseif ($statusKey === 'off_air') $kabStats[$kab]['off_air']++;
            else $kabStats[$kab]['temuan']++;
            $kabStats[$kab]['total']++;

            $lat = (float)($rr['ukur_lat'] ?? ($rr['aktual_lat'] ?? ($rep['latitude'] ?: -0.5021)));
            $lng = (float)($rr['ukur_lng'] ?? ($rr['aktual_lng'] ?? ($rep['longitude'] ?: 117.1537)));
            $freqDisp = !empty($rr['freq_ukur']) ? ($rr['freq_ukur'] . ' MHz') : (!empty($rr['tx_freq_isr']) ? ($rr['tx_freq_isr'] . ' MHz') : $rep['frequency']);
            $fsVal = is_numeric($rr['field_strength'] ?? null) ? (float)$rr['field_strength'] : null;

            if ($fsVal !== null && $fsVal > 0 && count($signalTrendPoints) < 16) {
                $signalTrendPoints[] = [
                    'label' => mb_substr(trim($rr['penyelenggara'] ?? 'FM'), 0, 18),
                    'fs' => round($fsVal, 1),
                    'dev' => is_numeric($rr['deviasi'] ?? null) ? round((float)$rr['deviasi'], 1) : 0,
                ];
            }

            $recItem = [
                'id' => (int)$rep['id'],
                'code' => $rep['report_code'],
                'name' => $rr['penyelenggara'] ?? $rep['target_name'],
                'jenis' => 'Radio FM Siaran',
                'opsel' => 'Radio FM',
                'kab' => $kab,
                'freq' => $freqDisp,
                'isr' => $rr['isr_no'] ?? '-',
                'status' => $stRaw,
                'status_key' => $statusKey,
                'date' => $rr['tanggal'] ?? $rep['date_monitored'],
                'lat' => $lat,
                'lng' => $lng,
                'metric' => 'Deviasi: ' . ($rr['deviasi'] ?? '-') . ' kHz · FS: ' . ($rr['field_strength'] ?? '-') . ' dBµV/m',
                'detail' => 'Merk: ' . ($rr['tx_merk'] ?? '-') . ' · Alat Ukur: ' . ($rr['alat_merk'] ?? '-') . ' ' . ($rr['alat_tipe'] ?? ''),
            ];
            $stationRecords[] = $recItem;

            if ($statusKey === 'off_air') {
                $offAirRecords[] = [
                    'id' => (int)$rep['id'],
                    'code' => $rep['report_code'],
                    'name' => $recItem['name'],
                    'jenis' => 'Radio FM Siaran',
                    'kab' => $kab,
                    'freq' => $freqDisp,
                    'isr' => $recItem['isr'],
                    'count_off' => 1,
                    'count_total' => 1,
                    'date' => $recItem['date'],
                ];
            } elseif ($statusKey === 'tidak_berizin' || $statusKey === 'param_teknis') {
                $findingRecords[] = $recItem;
            }
        }
    } elseif ($catId === 4) {
        $kab = $normalizeKab(explode(',', $rep['location'] ?? 'Kota Samarinda')[1] ?? ($rep['location'] ?? 'Kota Samarinda'));
        $opselStats['TV Digital']['sesuai']++;
        $opselStats['TV Digital']['total']++;
        $fieldSesuai++;

        if (!isset($kabStats[$kab])) $kabStats[$kab] = ['sesuai' => 0, 'off_air' => 0, 'temuan' => 0, 'total' => 0];
        $kabStats[$kab]['sesuai']++;
        $kabStats[$kab]['total']++;

        $stationRecords[] = [
            'id' => (int)$rep['id'],
            'code' => $rep['report_code'],
            'name' => $rep['target_name'],
            'jenis' => 'TV Digital DVB-T2',
            'opsel' => 'TV Digital',
            'kab' => $kab,
            'freq' => $rep['frequency'] ?: '546.00 MHz',
            'isr' => $td['channel_uhf'] ?? 'CH 30 UHF',
            'status' => 'Sesuai ISR',
            'status_key' => 'sesuai',
            'date' => $rep['date_monitored'],
            'lat' => (float)($rep['latitude'] ?: -0.5054),
            'lng' => (float)($rep['longitude'] ?: 117.1610),
            'metric' => 'MER: ' . ($td['mer_value'] ?? '32.8 dB'),
            'detail' => $td['video_quality'] ?? 'HD 1080i',
        ];
    }
}

$totalFieldStations = $fieldSesuai + $fieldOffAir + $fieldTidakBerizin + $fieldParamTeknis;
$pctFieldSesuai = $totalFieldStations > 0 ? round(($fieldSesuai / $totalFieldStations) * 100, 2) : 0;
$pctFieldOffAir = $totalFieldStations > 0 ? round(($fieldOffAir / $totalFieldStations) * 100, 2) : 0;
$pctFieldTb     = $totalFieldStations > 0 ? round(($fieldTidakBerizin / $totalFieldStations) * 100, 2) : 0;
$pctFieldPt     = $totalFieldStations > 0 ? round(($fieldParamTeknis / $totalFieldStations) * 100, 2) : 0;

$uniqueKabList = array_keys($kabStats);
sort($uniqueKabList);

// Official 2026 PK.2 Totals
$pk2TotalTarget = 2383;
$pk2TotalReal   = 2188;
$pk2TotalPct    = 91.82;
$pk2RemoteTarget = 2053; $pk2RemoteReal = 1791; $pk2RemotePct = 87.25;
$pk2OpenTarget   = 262;  $pk2OpenReal   = 330;  $pk2OpenPct   = 125.86;
$pk2FmTarget     = 50;   $pk2FmReal     = 50;   $pk2FmPct     = 100.00;
$pk2TvTarget     = 18;   $pk2TvReal     = 17;   $pk2TvPct     = 94.44;
?>

<!-- Leaflet CSS & JS for Interactive Kaltim Map -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin=""/>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>

<style>
/* ================= PK.2 PEMERIKSAAN STASIUN PORTAL (REF-INSPIRED) ================= */
.pk2-portal-header {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    padding: 16px 20px;
    border-radius: 20px;
    background: #FFFFFF;
    border: 1px solid var(--mr-card-border, #E2E8F0);
    box-shadow: 0 4px 18px rgba(10, 22, 40, 0.05);
    margin-bottom: 18px;
}

body[data-theme-version="dark"] .pk2-portal-header {
    background: #11192B;
    border-color: rgba(148, 163, 184, 0.16);
}

.pk2-subtab-bar {
    display: inline-flex;
    flex-wrap: wrap;
    gap: 6px;
    padding: 5px;
    border-radius: 16px;
    background: #EEF5FC;
    border: 1px solid var(--mr-ice-border, #DCE7F5);
}

body[data-theme-version="dark"] .pk2-subtab-bar {
    background: #0B1220;
    border-color: rgba(148, 163, 184, 0.16);
}

.pk2-subtab-btn {
    border: none;
    background: transparent;
    color: var(--mr-muted, #64748B);
    font-size: 12.5px;
    font-weight: 700;
    padding: 8px 15px;
    border-radius: 12px;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 7px;
    transition: all 0.2s ease;
}

.pk2-subtab-btn:hover {
    color: var(--mr-navy, #0B1E38);
}

.pk2-subtab-btn.active {
    background: linear-gradient(135deg, #0070E0 0%, #0050B4 100%);
    color: #FFFFFF;
    box-shadow: 0 4px 12px rgba(0, 112, 224, 0.24);
}

/* 7 KPI Grid */
.pk2-kpi-7-grid {
    display: grid;
    grid-template-columns: repeat(7, minmax(0, 1fr));
    gap: 12px;
    margin-bottom: 18px;
}

@media (max-width: 1399.98px) {
    .pk2-kpi-7-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); }
}

@media (max-width: 767.98px) {
    .pk2-kpi-7-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}

.pk2-kpi-card {
    background: #FFFFFF;
    border: 1px solid var(--mr-card-border, #E2E8F0);
    border-radius: 18px;
    padding: 14px 15px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 8px;
    box-shadow: 0 3px 12px rgba(10, 22, 40, 0.04);
    transition: transform 0.2s ease, border-color 0.2s ease;
}

.pk2-kpi-card:hover {
    transform: translateY(-2px);
    border-color: var(--mr-blue, #0070E0);
}

body[data-theme-version="dark"] .pk2-kpi-card {
    background: #11192B;
    border-color: rgba(148, 163, 184, 0.16);
}

.pk2-kpi-lbl {
    font-size: 10.5px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: #64748B;
}

.pk2-kpi-val {
    font-family: 'Comfortaa', 'Plus Jakarta Sans', sans-serif !important;
    font-size: 1.55rem;
    font-weight: 700;
    color: #0B1E38;
    line-height: 1.1;
}

body[data-theme-version="dark"] .pk2-kpi-val {
    color: #F8FAFC;
}

.pk2-kpi-sub {
    font-size: 11px;
    font-weight: 600;
    color: #64748B;
}

/* Progress + Filter Chips Cards */
.pk2-panel {
    background: #FFFFFF;
    border: 1px solid var(--mr-card-border, #E2E8F0);
    border-radius: 20px;
    padding: 18px 20px;
    box-shadow: 0 4px 16px rgba(10, 22, 40, 0.04);
    height: 100%;
}

body[data-theme-version="dark"] .pk2-panel {
    background: #11192B;
    border-color: rgba(148, 163, 184, 0.16);
}

.pk2-chip-filter {
    border: 1px solid #D0E1F9;
    background: #F7F9FC;
    color: #14375E;
    font-size: 11px;
    font-weight: 700;
    padding: 5px 11px;
    border-radius: 999px;
    cursor: pointer;
    transition: all 0.18s ease;
}

.pk2-chip-filter:hover {
    border-color: #3B77BC;
}

.pk2-chip-filter.active {
    background: #14375E;
    border-color: #14375E;
    color: #FFFFFF;
}

body[data-theme-version="dark"] .pk2-chip-filter {
    background: #0B1220;
    border-color: rgba(148, 163, 184, 0.2);
    color: #CBD5E1;
}

body[data-theme-version="dark"] .pk2-chip-filter.active {
    background: #3B77BC;
    border-color: #3B77BC;
    color: #FFFFFF;
}

/* Map Container & Sidebar */
#pk2StationMap {
    width: 100%;
    height: 410px;
    border-radius: 16px;
    border: 1px solid #D0E1F9;
    z-index: 1;
}

.pk2-map-sidebar {
    height: 410px;
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.pk2-station-scroll {
    flex: 1;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
    gap: 8px;
    padding-right: 3px;
}

.pk2-station-item {
    padding: 10px 12px;
    border-radius: 12px;
    background: #F7F9FC;
    border: 1px solid #DCE6F5;
    cursor: pointer;
    transition: all 0.18s ease;
}

.pk2-station-item:hover,
.pk2-station-item.selected {
    border-color: #3B77BC;
    background: #EFF6FF;
}

body[data-theme-version="dark"] .pk2-station-item {
    background: #0B1220;
    border-color: rgba(148, 163, 184, 0.16);
}

body[data-theme-version="dark"] .pk2-station-item:hover,
body[data-theme-version="dark"] .pk2-station-item.selected {
    background: #162238;
    border-color: #38BDF8;
}

@media print {
    .dlabnav, .nav-header, .header, .mon-portal-subshell, .pk-segmented-nav, .pk2-no-print {
        display: none !important;
    }
    .content-body {
        margin-left: 0 !important;
        padding-top: 0 !important;
    }
}
</style>

<!-- STATUS SYNC HEADER + 4 SUB-TAB PILLS -->
<div class="pk2-portal-header pk2-no-print">
    <div>
        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
            <span class="badge rounded-pill font-mono-code px-2.5 py-1 fs-10.5" style="background: rgba(46, 158, 107, 0.14); color: #2E9E6B;">
                <i class="fa-solid fa-rotate me-1"></i> DATA TERINTEGRASI BALMON SAMARINDA
            </span>
            <span class="badge rounded-pill bg-primary bg-opacity-10 text-primary px-2.5 py-1 fs-10.5 fw-bold">
                Target PK.2: <?= number_format($pk2TotalTarget, 0, ',', '.') ?> Stasiun · Realisasi: <?= number_format($pk2TotalReal, 0, ',', '.') ?> (<?= $pk2TotalPct ?>%)
            </span>
        </div>
        <h3 class="font-comfortaa fw-bold mb-0 fs-18" style="color: var(--mr-navy, #0B1E38);">
            Dashboard Capaian Pemeriksaan Stasiun Radio (TA <?= $selectedYear ?>)
        </h3>
        <small class="text-muted fs-12">
            Pemantauan FM Siaran, TV Digital DVB-T2, Microwave Link Remote Site &amp; Open Shelter • <?= count($stationRecords) ?> titik/rekam lapangan termuat
        </small>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2">
        <div class="pk2-subtab-bar" role="tablist">
            <button type="button" class="pk2-subtab-btn active" onclick="switchPk2Tab('ringkasan', this)">
                <i class="fa-solid fa-chart-pie"></i> Ringkasan
            </button>
            <button type="button" class="pk2-subtab-btn" onclick="switchPk2Tab('eksekutif', this)">
                <i class="fa-solid fa-briefcase"></i> Eksekutif
            </button>
            <button type="button" class="pk2-subtab-btn" onclick="switchPk2Tab('temuan', this)">
                <i class="fa-solid fa-triangle-exclamation"></i> Temuan Terpadu
            </button>
            <button type="button" class="pk2-subtab-btn" onclick="switchPk2Tab('rekap', this)">
                <i class="fa-solid fa-table"></i> Rekap Bulanan (12 Bln)
            </button>
        </div>

        <a href="monitoring_microwavelink.php" class="mr-nav-pill-btn" title="Input Laporan Microwave Link">
            <i class="fa-solid fa-plus text-primary"></i> Input MW Link
        </a>
        <a href="monitoring_radio_fm.php" class="mr-nav-pill-btn" title="Input Laporan Radio FM">
            <i class="fa-solid fa-radio text-success"></i> Input FM
        </a>
    </div>
</div>

<!-- =========================================================================
     SUB-TAB 1: RINGKASAN (7 KPI, PROGRESS & FILTERS, MAP, 6 CHARTS)
     ========================================================================= -->
<div id="pk2TabRingkasan">

    <!-- 7 KPI CARDS -->
    <div class="pk2-kpi-7-grid">
        <div class="pk2-kpi-card">
            <div class="d-flex justify-content-between align-items-center">
                <span class="pk2-kpi-lbl">Total Pemeriksaan</span>
                <i class="fa-solid fa-tower-broadcast text-primary"></i>
            </div>
            <div class="pk2-kpi-val"><?= number_format($pk2TotalReal, 0, ',', '.') ?></div>
            <div class="pk2-kpi-sub"><strong class="text-primary"><?= $pk2TotalPct ?>%</strong> dari <?= number_format($pk2TotalTarget, 0, ',', '.') ?> target</div>
        </div>

        <div class="pk2-kpi-card">
            <div class="d-flex justify-content-between align-items-center">
                <span class="pk2-kpi-lbl">Remote Site</span>
                <i class="fa-solid fa-satellite-dish text-info"></i>
            </div>
            <div class="pk2-kpi-val"><?= number_format($pk2RemoteReal, 0, ',', '.') ?></div>
            <div class="pk2-kpi-sub"><strong class="text-info"><?= $pk2RemotePct ?>%</strong> dari <?= number_format($pk2RemoteTarget, 0, ',', '.') ?> site</div>
        </div>

        <div class="pk2-kpi-card">
            <div class="d-flex justify-content-between align-items-center">
                <span class="pk2-kpi-lbl">Open Shelter</span>
                <i class="fa-solid fa-building-shield text-success"></i>
            </div>
            <div class="pk2-kpi-val text-success"><?= number_format($pk2OpenReal, 0, ',', '.') ?></div>
            <div class="pk2-kpi-sub"><strong class="text-success"><?= $pk2OpenPct ?>%</strong> dari <?= number_format($pk2OpenTarget, 0, ',', '.') ?> target</div>
        </div>

        <div class="pk2-kpi-card">
            <div class="d-flex justify-content-between align-items-center">
                <span class="pk2-kpi-lbl">Siaran FM &amp; TV</span>
                <i class="fa-solid fa-radio text-warning"></i>
            </div>
            <div class="pk2-kpi-val"><?= ($pk2FmReal + $pk2TvReal) ?> / <?= ($pk2FmTarget + $pk2TvTarget) ?></div>
            <div class="pk2-kpi-sub">FM <?= $pk2FmReal ?>/<?= $pk2FmTarget ?> · TV <?= $pk2TvReal ?>/<?= $pk2TvTarget ?></div>
        </div>

        <div class="pk2-kpi-card">
            <div class="d-flex justify-content-between align-items-center">
                <span class="pk2-kpi-lbl">Sesuai ISR</span>
                <i class="fa-solid fa-circle-check text-success"></i>
            </div>
            <div class="pk2-kpi-val text-success"><?= number_format($fieldSesuai, 0, ',', '.') ?></div>
            <div class="pk2-kpi-sub"><strong><?= $pctFieldSesuai ?>%</strong> unit terinspeksi</div>
        </div>

        <div class="pk2-kpi-card">
            <div class="d-flex justify-content-between align-items-center">
                <span class="pk2-kpi-lbl">Off Air / Tdk Aktif</span>
                <i class="fa-solid fa-power-off text-secondary"></i>
            </div>
            <div class="pk2-kpi-val"><?= number_format($fieldOffAir, 0, ',', '.') ?></div>
            <div class="pk2-kpi-sub"><strong><?= $pctFieldOffAir ?>%</strong> unit non-aktif</div>
        </div>

        <div class="pk2-kpi-card">
            <div class="d-flex justify-content-between align-items-center">
                <span class="pk2-kpi-lbl">Tdk Berizin / Param</span>
                <i class="fa-solid fa-triangle-exclamation text-danger"></i>
            </div>
            <div class="pk2-kpi-val text-danger"><?= ($fieldTidakBerizin + $fieldParamTeknis) ?></div>
            <div class="pk2-kpi-sub">TB: <?= $fieldTidakBerizin ?> · Param: <?= $fieldParamTeknis ?> (<?= $pctFieldTb + $pctFieldPt ?>%)</div>
        </div>
    </div>

    <!-- PROGRESS CARDS + CLICKABLE OPSEL & STATUS FILTER CHIPS -->
    <div class="row g-3 mb-3">
        <div class="col-lg-6">
            <div class="pk2-panel">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="fw-bold mb-0 fs-13"><i class="fa-solid fa-signal text-primary me-1.5"></i>Target Remote Site &amp; Siaran · Filter Penyelenggara</h6>
                    <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill fs-11 fw-bold">Remote <?= $pk2RemotePct ?>% · FM 100% · TV <?= $pk2TvPct ?>%</span>
                </div>
                <div class="progress mb-3" style="height: 8px; border-radius: 99px;">
                    <div class="progress-bar rounded-pill" style="width: <?= $pk2RemotePct ?>%; background: linear-gradient(90deg, #14375E, #3B77BC);"></div>
                </div>
                <div class="d-flex flex-wrap gap-1.5" id="pk2OpselFilterBar">
                    <button type="button" class="pk2-chip-filter active" onclick="filterPk2Dataset('opsel', 'all', this)">Semua Penyelenggara</button>
                    <?php foreach ($opselStats as $opName => $opData): ?>
                        <button type="button" class="pk2-chip-filter" onclick="filterPk2Dataset('opsel', '<?= htmlspecialchars($opName) ?>', this)">
                            <?= htmlspecialchars($opName) ?> (<?= $opData['total'] ?>)
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="pk2-panel">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="fw-bold mb-0 fs-13"><i class="fa-solid fa-shield-halved text-success me-1.5"></i>Target Open Shelter &amp; Status Kesesuaian</h6>
                    <span class="badge bg-success bg-opacity-15 text-success rounded-pill fs-11 fw-bold">Open Shelter: <?= $pk2OpenReal ?> / <?= $pk2OpenTarget ?> (<?= $pk2OpenPct ?>%)</span>
                </div>
                <div class="progress mb-3" style="height: 8px; border-radius: 99px;">
                    <div class="progress-bar bg-success rounded-pill" style="width: 100%;"></div>
                </div>
                <div class="d-flex flex-wrap gap-1.5" id="pk2StatusFilterBar">
                    <button type="button" class="pk2-chip-filter active" onclick="filterPk2Dataset('status', 'all', this)">Semua Status (<?= count($stationRecords) ?> Titik)</button>
                    <button type="button" class="pk2-chip-filter" onclick="filterPk2Dataset('status', 'sesuai', this)">Sesuai ISR (<?= $fieldSesuai ?>)</button>
                    <button type="button" class="pk2-chip-filter" onclick="filterPk2Dataset('status', 'off_air', this)">Tidak Aktif / Off Air (<?= $fieldOffAir ?>)</button>
                    <button type="button" class="pk2-chip-filter" onclick="filterPk2Dataset('status', 'temuan', this)">Temuan / Tdk Berizin (<?= ($fieldTidakBerizin + $fieldParamTeknis) ?>)</button>
                </div>
            </div>
        </div>
    </div>

    <!-- INTERACTIVE KALTIM STATION MAP + DETAIL SIDEBAR -->
    <div class="pk2-panel mb-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h5 class="font-comfortaa fw-bold mb-0 fs-15">
                    <i class="fa-solid fa-map-location-dot text-primary me-2"></i>Peta Sebaran Pemeriksaan Stasiun Radio Kalimantan Timur
                </h5>
                <small class="text-muted fs-11.5">Klik pin pada peta atau daftar stasiun di kanan untuk melihat detail teknis &amp; membuka BAP/laporan</small>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <input type="text" id="pk2MapSearch" class="form-control form-control-sm rounded-pill px-3" placeholder="Cari stasiun / Kab/Kota..." style="width: 210px;" oninput="applyPk2Filters()">
                <div class="btn-group btn-group-sm" role="group">
                    <button type="button" class="btn btn-outline-primary active" id="btnMapLayerStreet" onclick="setPk2MapLayer('street')">Peta Jalan</button>
                    <button type="button" class="btn btn-outline-primary" id="btnMapLayerSat" onclick="setPk2MapLayer('satellite')">Satelit</button>
                </div>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-xl-8">
                <div id="pk2StationMap"></div>
            </div>
            <div class="col-xl-4">
                <div class="pk2-map-sidebar">
                    <div class="p-3 rounded-3 border bg-light" id="pk2SelectedDetailBox">
                        <div class="fs-10 fw-bold text-uppercase text-primary mb-1">Detail Titik Terpilih</div>
                        <div class="fw-bold fs-13 text-dark" id="pk2DetName">Pilih titik pada peta atau daftar</div>
                        <div class="fs-11.5 text-muted mb-2" id="pk2DetMeta">Menampilkan <?= count($stationRecords) ?> data lapangan Radio FM, TV Digital &amp; MW Link.</div>
                        <div id="pk2DetLinkWrap" class="d-none">
                            <a href="#" id="pk2DetLink" class="btn btn-xs btn-primary rounded-pill px-3 fw-bold">Buka Laporan Lengkap →</a>
                        </div>
                    </div>

                    <div class="fs-11 fw-bold text-muted text-uppercase d-flex justify-content-between">
                        <span>Daftar Stasiun / Site</span>
                        <span id="pk2VisibleCountBadge"><?= count($stationRecords) ?> Titik</span>
                    </div>
                    <div class="pk2-station-scroll" id="pk2StationSidebarList"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- 6 CHARTS GRID -->
    <div class="row g-3 mb-3">
        <!-- Chart 1: Capaian per Kab/Kota -->
        <div class="col-xl-6">
            <div class="pk2-panel">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div>
                        <h6 class="fw-bold mb-0 fs-13.5"><i class="fa-solid fa-city text-primary me-1.5"></i>1. Capaian Pemeriksaan per Kabupaten/Kota</h6>
                        <small class="text-muted fs-11">Distribusi stasiun &amp; link terperiksa berdasarkan laporan lapangan</small>
                    </div>
                </div>
                <div id="pk2ChartKabKota" style="min-height: 260px;"></div>
            </div>
        </div>

        <!-- Chart 2: Rasio Kesesuaian -->
        <div class="col-xl-6">
            <div class="pk2-panel">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div>
                        <h6 class="fw-bold mb-0 fs-13.5"><i class="fa-solid fa-chart-pie text-success me-1.5"></i>2. Rasio Kesesuaian Stasiun Radio</h6>
                        <small class="text-muted fs-11">Proporsi Sesuai ISR, Tidak Aktif (Off Air), Tidak Berizin &amp; Parameter Teknis</small>
                    </div>
                </div>
                <div id="pk2ChartRasio" style="min-height: 260px;"></div>
            </div>
        </div>

        <!-- Chart 3: Status per Penyelenggara -->
        <div class="col-xl-6">
            <div class="pk2-panel">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div>
                        <h6 class="fw-bold mb-0 fs-13.5"><i class="fa-solid fa-layer-group text-info me-1.5"></i>3. Status Pemeriksaan per Penyelenggara</h6>
                        <small class="text-muted fs-11">Perbandingan Sesuai ISR vs Off Air pada Opsel MW Link &amp; Penyiaran</small>
                    </div>
                </div>
                <div id="pk2ChartOpselStack" style="min-height: 260px;"></div>
            </div>
        </div>

        <!-- Chart 4: Analisis Detail Kepatuhan (Toggleable Opsel vs Komponen) -->
        <div class="col-xl-6">
            <div class="pk2-panel">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <div>
                        <h6 class="fw-bold mb-0 fs-13.5"><i class="fa-solid fa-sliders text-warning me-1.5"></i>4. Analisis Detail Kepatuhan</h6>
                        <small class="text-muted fs-11">Persentase target komponen atau rasio kepatuhan penyelenggara</small>
                    </div>
                    <div class="btn-group btn-group-sm">
                        <button type="button" class="btn btn-outline-primary active" id="btnCompToggleMethod" onclick="togglePk2DetailChart('method')">Per Komponen PK</button>
                        <button type="button" class="btn btn-outline-primary" id="btnCompToggleOpsel" onclick="togglePk2DetailChart('opsel')">Per Penyelenggara</button>
                    </div>
                </div>
                <div id="pk2ChartDetailCompliance" style="min-height: 260px;"></div>
            </div>
        </div>

        <!-- Chart 5: Laju Pemeriksaan Bulanan -->
        <div class="col-xl-6">
            <div class="pk2-panel">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div>
                        <h6 class="fw-bold mb-0 fs-13.5"><i class="fa-solid fa-chart-line text-primary me-1.5"></i>5. Laju Akumulasi Pemeriksaan Bulanan</h6>
                        <small class="text-muted fs-11">Pertumbuhan akumulatif stasiun terperiksa Jan – Sep 2026 (2.188 Stasiun)</small>
                    </div>
                </div>
                <div id="pk2ChartMonthlyPace" style="min-height: 260px;"></div>
            </div>
        </div>

        <!-- Chart 6: Tren Kuat Medan & Deviasi FM Lapangan -->
        <div class="col-xl-6">
            <div class="pk2-panel">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div>
                        <h6 class="fw-bold mb-0 fs-13.5"><i class="fa-solid fa-wave-square text-danger me-1.5"></i>6. Profil Field Strength &amp; Deviasi Stasiun FM</h6>
                        <small class="text-muted fs-11">Sampling kuat medan (dBµV/m) &amp; deviasi (kHz) hasil ukur lapangan</small>
                    </div>
                </div>
                <div id="pk2ChartSignalProfile" style="min-height: 260px;"></div>
            </div>
        </div>
    </div>
</div>

<!-- =========================================================================
     SUB-TAB 2: EKSEKUTIF (FILTER KAB/KOTA + CSV EXPORT + PRINT + REKAP TABLE)
     ========================================================================= -->
<div id="pk2TabEksekutif" class="d-none">
    <div class="pk2-panel mb-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3 pb-3 border-bottom pk2-no-print">
            <div>
                <h5 class="font-comfortaa fw-bold mb-0 fs-16">Laporan Eksekutif Pemeriksaan Stasiun Radio</h5>
                <small class="text-muted fs-12">Rekapitulasi data teknis seluruh stasiun FM, TV Digital, dan Microwave Link Kaltim</small>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <select id="pk2ExecKabFilter" class="form-select form-select-sm rounded-pill px-3" style="width: 220px;" onchange="filterExecTable()">
                    <option value="all">Semua Kab/Kota (<?= count($uniqueKabList) ?>)</option>
                    <?php foreach ($uniqueKabList as $kName): ?>
                        <option value="<?= htmlspecialchars($kName) ?>"><?= htmlspecialchars($kName) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3 fw-bold" onclick="exportPk2Csv('eksekutif')">
                    <i class="fa-solid fa-file-csv me-1"></i> Ekspor CSV
                </button>
                <button type="button" class="btn btn-sm btn-primary rounded-pill px-3 fw-bold" onclick="window.print()">
                    <i class="fa-solid fa-print me-1"></i> Cetak Laporan
                </button>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle fs-12 mb-0" id="pk2ExecTable">
                <thead class="bg-light">
                    <tr>
                        <th>#</th>
                        <th>Kode Laporan</th>
                        <th>Penyelenggara / Stasiun</th>
                        <th>Jenis</th>
                        <th>Kab/Kota</th>
                        <th>Frekuensi</th>
                        <th>No. ISR / Kanal</th>
                        <th>Parameter Ukur</th>
                        <th>Status</th>
                        <th class="pk2-no-print">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($stationRecords as $i => $sr):
                        $stBadge = $sr['status_key'] === 'sesuai' ? 'success' : ($sr['status_key'] === 'off_air' ? 'secondary' : 'danger');
                    ?>
                        <tr data-kab="<?= htmlspecialchars($sr['kab']) ?>">
                            <td><?= $i + 1 ?></td>
                            <td><span class="font-mono-code fw-bold text-primary"><?= htmlspecialchars($sr['code']) ?></span></td>
                            <td>
                                <strong class="d-block"><?= htmlspecialchars($sr['name']) ?></strong>
                                <small class="text-muted"><?= htmlspecialchars($sr['detail']) ?></small>
                            </td>
                            <td><?= htmlspecialchars($sr['jenis']) ?></td>
                            <td><?= htmlspecialchars($sr['kab']) ?></td>
                            <td><?= htmlspecialchars($sr['freq']) ?></td>
                            <td><small class="font-mono-code"><?= htmlspecialchars($sr['isr']) ?></small></td>
                            <td><small><?= htmlspecialchars($sr['metric']) ?></small></td>
                            <td><span class="badge bg-<?= $stBadge ?> bg-opacity-15 text-<?= $stBadge ?> rounded-pill fw-bold"><?= htmlspecialchars($sr['status']) ?></span></td>
                            <td class="pk2-no-print">
                                <a href="report_detail.php?id=<?= $sr['id'] ?>" class="btn btn-xs btn-outline-primary rounded-pill px-2">Detail</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- =========================================================================
     SUB-TAB 3: TEMUAN TERPADU (2 TABEL: TIDAK BERIZIN/PARAM & OFF AIR)
     ========================================================================= -->
<div id="pk2TabTemuan" class="d-none">
    <div class="pk2-panel mb-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3 pb-3 border-bottom">
            <div>
                <h5 class="font-comfortaa fw-bold mb-1 fs-16">Rekapitulasi Temuan Terpadu Pemeriksaan Stasiun</h5>
                <div class="d-flex flex-wrap gap-2">
                    <span class="badge bg-danger bg-opacity-15 text-danger rounded-pill px-3 py-1 fs-11 fw-bold">
                        <?= $fieldTidakBerizin ?> Tidak Berizin
                    </span>
                    <span class="badge bg-warning bg-opacity-20 text-warning-emphasis rounded-pill px-3 py-1 fs-11 fw-bold">
                        <?= $fieldParamTeknis ?> Tidak Sesuai Param Teknis
                    </span>
                    <span class="badge bg-secondary bg-opacity-15 text-dark rounded-pill px-3 py-1 fs-11 fw-bold">
                        <?= $fieldOffAir ?> Tidak Aktif / Off Air
                    </span>
                </div>
            </div>
            <div class="d-flex gap-2 pk2-no-print">
                <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3 fw-bold" onclick="exportPk2Csv('temuan')">
                    <i class="fa-solid fa-file-csv me-1"></i> Export Summary CSV
                </button>
                <button type="button" class="btn btn-sm btn-primary rounded-pill px-3 fw-bold" onclick="window.print()">
                    <i class="fa-solid fa-print me-1"></i> Cetak Rekap Resmi
                </button>
            </div>
        </div>

        <!-- Tabel 1: Tidak Berizin & Parameter Teknis -->
        <h6 class="fw-bold fs-13 text-danger mb-2">
            <i class="fa-solid fa-circle-exclamation me-1.5"></i>Tabel 1 — Temuan Stasiun Tidak Berizin &amp; Ketidaksesuaian Parameter Teknis
        </h6>
        <div class="table-responsive mb-4">
            <table class="table table-bordered align-middle fs-12 mb-0">
                <thead class="bg-light">
                    <tr>
                        <th>No</th>
                        <th>Kode Laporan</th>
                        <th>Penyelenggara</th>
                        <th>Kab/Kota</th>
                        <th>Frekuensi</th>
                        <th>Kategori Temuan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($findingRecords)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-success fw-semibold">
                                <i class="fa-solid fa-circle-check fa-lg me-2"></i>
                                0 Temuan Tidak Berizin maupun Pelanggaran Parameter Teknis pada inspeksi terverifikasi TA <?= $selectedYear ?>.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($findingRecords as $fi => $fr): ?>
                            <tr>
                                <td><?= $fi + 1 ?></td>
                                <td><?= htmlspecialchars($fr['code']) ?></td>
                                <td><strong><?= htmlspecialchars($fr['name']) ?></strong></td>
                                <td><?= htmlspecialchars($fr['kab']) ?></td>
                                <td><?= htmlspecialchars($fr['freq']) ?></td>
                                <td><span class="badge bg-danger"><?= htmlspecialchars($fr['status']) ?></span></td>
                                <td><a href="report_detail.php?id=<?= $fr['id'] ?>" class="btn btn-xs btn-outline-primary rounded-pill">Buka BAP</a></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Tabel 2: Tidak Aktif / Off Air -->
        <h6 class="fw-bold fs-13 text-secondary mb-2">
            <i class="fa-solid fa-power-off me-1.5"></i>Tabel 2 — Rekap Stasiun / Link Tidak Aktif (Off Air)
        </h6>
        <div class="table-responsive">
            <table class="table table-hover align-middle fs-12 mb-0" id="pk2TemuanOffAirTable">
                <thead class="bg-light">
                    <tr>
                        <th>No</th>
                        <th>Kode Laporan</th>
                        <th>Penyelenggara / Stasiun</th>
                        <th>Jenis</th>
                        <th>Kab/Kota</th>
                        <th>Frekuensi</th>
                        <th>Jumlah Off Air</th>
                        <th>Tanggal</th>
                        <th class="pk2-no-print">Detail</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($offAirRecords as $oi => $or): ?>
                        <tr>
                            <td><?= $oi + 1 ?></td>
                            <td><span class="font-mono-code fw-bold text-primary"><?= htmlspecialchars($or['code']) ?></span></td>
                            <td><strong><?= htmlspecialchars($or['name']) ?></strong></td>
                            <td><?= htmlspecialchars($or['jenis']) ?></td>
                            <td><?= htmlspecialchars($or['kab']) ?></td>
                            <td><?= htmlspecialchars($or['freq']) ?></td>
                            <td>
                                <span class="badge bg-secondary bg-opacity-15 text-dark rounded-pill fw-bold">
                                    <?= $or['count_off'] ?> dari <?= $or['count_total'] ?> Off Air
                                </span>
                            </td>
                            <td><?= htmlspecialchars($or['date']) ?></td>
                            <td class="pk2-no-print">
                                <a href="report_detail.php?id=<?= $or['id'] ?>" class="btn btn-xs btn-outline-primary rounded-pill px-2">Lihat</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- =========================================================================
     SUB-TAB 4: REKAP BULANAN RESMI (MEMPERTAHANKAN TABEL PK.2 BALMON SAMARINDA)
     ========================================================================= -->
<div id="pk2TabRekap" class="d-none">
    <!-- Konten PK.2 resmi (Month Switcher, 4 Komponen Cards, dan Tabel 12 Bulan) dirender oleh pk_view.php di bawah -->
</div>

<script>
const pk2StationsData = <?= json_encode($stationRecords, JSON_UNESCAPED_UNICODE) ?>;
const pk2KabData      = <?= json_encode($kabStats, JSON_UNESCAPED_UNICODE) ?>;
const pk2OpselData    = <?= json_encode($opselStats, JSON_UNESCAPED_UNICODE) ?>;
const pk2SignalData   = <?= json_encode($signalTrendPoints, JSON_UNESCAPED_UNICODE) ?>;

let pk2CurrentOpselFilter = 'all';
let pk2CurrentStatusFilter = 'all';
let pk2Map = null;
let pk2MarkersLayer = null;
let pk2StreetTile = null;
let pk2SatTile = null;
let pk2DetailChartInstance = null;
let pk2ChartsInitialized = false;

function switchPk2Tab(tab, btn) {
    document.querySelectorAll('.pk2-subtab-btn').forEach(b => b.classList.remove('active'));
    if (btn) btn.classList.add('active');

    const tabRingkasan = document.getElementById('pk2TabRingkasan');
    const tabEksekutif = document.getElementById('pk2TabEksekutif');
    const tabTemuan    = document.getElementById('pk2TabTemuan');
    const tabRekap     = document.getElementById('pk2TabRekap');
    const officialWrap = document.getElementById('pk2OfficialLegacyWrap');

    if (tabRingkasan) tabRingkasan.classList.toggle('d-none', tab !== 'ringkasan');
    if (tabEksekutif) tabEksekutif.classList.toggle('d-none', tab !== 'eksekutif');
    if (tabTemuan)    tabTemuan.classList.toggle('d-none', tab !== 'temuan');
    if (tabRekap)     tabRekap.classList.toggle('d-none', tab !== 'rekap');
    if (officialWrap) officialWrap.classList.toggle('d-none', tab !== 'rekap');

    if (tab === 'ringkasan') {
        setTimeout(() => {
            if (pk2Map) pk2Map.invalidateSize();
            window.dispatchEvent(new Event('resize'));
        }, 80);
    }
}

function filterPk2Dataset(kind, val, btn) {
    const parentId = kind === 'opsel' ? '#pk2OpselFilterBar' : '#pk2StatusFilterBar';
    document.querySelectorAll(parentId + ' .pk2-chip-filter').forEach(b => b.classList.remove('active'));
    if (btn) btn.classList.add('active');

    if (kind === 'opsel') pk2CurrentOpselFilter = val;
    else pk2CurrentStatusFilter = val;

    applyPk2Filters();
}

function getFilteredStations() {
    const q = (document.getElementById('pk2MapSearch')?.value || '').toLowerCase().trim();
    return pk2StationsData.filter(s => {
        if (pk2CurrentOpselFilter !== 'all' && s.opsel !== pk2CurrentOpselFilter) return false;
        if (pk2CurrentStatusFilter === 'sesuai' && s.status_key !== 'sesuai') return false;
        if (pk2CurrentStatusFilter === 'off_air' && s.status_key !== 'off_air') return false;
        if (pk2CurrentStatusFilter === 'temuan' && s.status_key !== 'tidak_berizin' && s.status_key !== 'param_teknis') return false;
        if (q) {
            const hay = `${s.name} ${s.kab} ${s.code} ${s.freq} ${s.isr}`.toLowerCase();
            if (!hay.includes(q)) return false;
        }
        return true;
    });
}

function showStationDetail(st) {
    document.getElementById('pk2DetName').textContent = st.name;
    document.getElementById('pk2DetMeta').innerHTML =
        `<strong>${st.jenis}</strong> · ${st.kab}<br>` +
        `Frekuensi: <strong>${st.freq}</strong> · ISR: <span class="font-mono-code">${st.isr}</span><br>` +
        `Status: <strong>${st.status}</strong> · ${st.metric}`;
    const linkWrap = document.getElementById('pk2DetLinkWrap');
    const linkEl = document.getElementById('pk2DetLink');
    if (linkWrap && linkEl) {
        linkEl.href = 'report_detail.php?id=' + st.id;
        linkWrap.classList.remove('d-none');
    }
}

function applyPk2Filters() {
    const filtered = getFilteredStations();
    const listEl = document.getElementById('pk2StationSidebarList');
    const badgeEl = document.getElementById('pk2VisibleCountBadge');
    if (badgeEl) badgeEl.textContent = filtered.length + ' Titik';

    if (listEl) {
        if (filtered.length === 0) {
            listEl.innerHTML = '<div class="text-center text-muted py-4 fs-12">Tidak ada titik yang cocok dengan filter.</div>';
        } else {
            listEl.innerHTML = filtered.slice(0, 60).map((s, idx) => {
                const badgeCls = s.status_key === 'sesuai' ? 'success' : (s.status_key === 'off_air' ? 'secondary' : 'danger');
                return `
                    <div class="pk2-station-item" onclick='selectPk2Station(${idx})'>
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                            <strong class="fs-12 text-truncate">${s.name}</strong>
                            <span class="badge bg-${badgeCls} bg-opacity-15 text-${badgeCls} fs-10 flex-shrink-0">${s.status}</span>
                        </div>
                        <div class="fs-11 text-muted text-truncate">${s.kab} · ${s.freq}</div>
                    </div>
                `;
            }).join('');
        }
    }

    if (pk2Map && pk2MarkersLayer && typeof L !== 'undefined') {
        pk2MarkersLayer.clearLayers();
        const bounds = [];
        filtered.forEach(s => {
            if (!s.lat || !s.lng) return;
            const color = s.status_key === 'sesuai' ? '#10B981' : (s.status_key === 'off_air' ? '#F59E0B' : '#EF4444');
            const marker = L.circleMarker([s.lat, s.lng], {
                radius: 7,
                fillColor: color,
                color: '#FFFFFF',
                weight: 2,
                opacity: 1,
                fillOpacity: 0.9
            }).addTo(pk2MarkersLayer);

            marker.bindPopup(`<strong>${s.name}</strong><br>${s.kab} · ${s.freq}<br><small>${s.status}</small>`);
            marker.on('click', () => showStationDetail(s));
            bounds.push([s.lat, s.lng]);
        });
        if (bounds.length > 0) {
            pk2Map.fitBounds(bounds, { padding: [26, 26], maxZoom: 12 });
        }
    }

    window._pk2FilteredCache = filtered;
}

window.selectPk2Station = function(idx) {
    const st = (window._pk2FilteredCache || [])[idx];
    if (!st) return;
    showStationDetail(st);
    if (pk2Map && st.lat && st.lng) {
        pk2Map.setView([st.lat, st.lng], 12, { animate: true });
    }
};

function setPk2MapLayer(type) {
    if (!pk2Map || !pk2StreetTile || !pk2SatTile) return;
    document.getElementById('btnMapLayerStreet').classList.toggle('active', type === 'street');
    document.getElementById('btnMapLayerSat').classList.toggle('active', type === 'satellite');
    if (type === 'satellite') {
        pk2Map.removeLayer(pk2StreetTile);
        pk2SatTile.addTo(pk2Map);
    } else {
        pk2Map.removeLayer(pk2SatTile);
        pk2StreetTile.addTo(pk2Map);
    }
}

function initPk2Map() {
    const mapEl = document.getElementById('pk2StationMap');
    if (!mapEl || typeof L === 'undefined') return;
    pk2Map = L.map('pk2StationMap').setView([-0.45, 116.5], 7);
    pk2StreetTile = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap'
    }).addTo(pk2Map);
    pk2SatTile = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
        attribution: '&copy; Esri Satellite'
    });
    pk2MarkersLayer = L.layerGroup().addTo(pk2Map);
    applyPk2Filters();
}

function togglePk2DetailChart(mode) {
    document.getElementById('btnCompToggleMethod').classList.toggle('active', mode === 'method');
    document.getElementById('btnCompToggleOpsel').classList.toggle('active', mode === 'opsel');
    if (!pk2DetailChartInstance) return;

    if (mode === 'opsel') {
        const opsKeys = Object.keys(pk2OpselData);
        const pcts = opsKeys.map(k => {
            const d = pk2OpselData[k];
            return d.total > 0 ? Math.round((d.sesuai / d.total) * 1000) / 10 : 0;
        });
        pk2DetailChartInstance.updateOptions({
            xaxis: { categories: opsKeys },
            series: [{ name: '% Sesuai ISR', data: pcts }],
            colors: ['#3B77BC']
        });
    } else {
        pk2DetailChartInstance.updateOptions({
            xaxis: { categories: ['Radio FM', 'TV Digital', 'Remote Site', 'Open Shelter'] },
            series: [{ name: '% Capaian Target PK.2', data: [100, 94.4, 87.3, 125.9] }],
            colors: ['#2E9E6B']
        });
    }
}

function initPk2Charts() {
    if (pk2ChartsInitialized || typeof ApexCharts === 'undefined') return;
    pk2ChartsInitialized = true;

    // 1. Capaian per Kab/Kota
    const kabs = Object.keys(pk2KabData);
    new ApexCharts(document.querySelector('#pk2ChartKabKota'), {
        series: [{ name: 'Total Unit / Stasiun', data: kabs.map(k => pk2KabData[k].total) }],
        chart: { type: 'bar', height: 260, toolbar: { show: false } },
        plotOptions: { bar: { borderRadius: 6, horizontal: true, barHeight: '58%' } },
        colors: ['#3B77BC'],
        xaxis: { categories: kabs },
        grid: { borderColor: 'rgba(148,163,184,0.16)' }
    }).render();

    // 2. Rasio Kesesuaian Donut
    new ApexCharts(document.querySelector('#pk2ChartRasio'), {
        series: [<?= $fieldSesuai ?>, <?= $fieldOffAir ?>, <?= max(0, $fieldTidakBerizin + $fieldParamTeknis) ?>],
        labels: ['Sesuai ISR', 'Tidak Aktif (Off Air)', 'Temuan / Param'],
        chart: { type: 'donut', height: 260 },
        colors: ['#2E9E6B', '#F59E0B', '#E8442F'],
        legend: { position: 'bottom' },
        plotOptions: { pie: { donut: { size: '64%' } } }
    }).render();

    // 3. Status per Penyelenggara Stacked
    const opsLabels = Object.keys(pk2OpselData);
    new ApexCharts(document.querySelector('#pk2ChartOpselStack'), {
        series: [
            { name: 'Sesuai ISR', data: opsLabels.map(k => pk2OpselData[k].sesuai) },
            { name: 'Off Air', data: opsLabels.map(k => pk2OpselData[k].off_air) }
        ],
        chart: { type: 'bar', height: 260, stacked: true, toolbar: { show: false } },
        plotOptions: { bar: { borderRadius: 5, columnWidth: '52%' } },
        colors: ['#2E9E6B', '#F59E0B'],
        xaxis: { categories: opsLabels },
        legend: { position: 'top' },
        grid: { borderColor: 'rgba(148,163,184,0.16)' }
    }).render();

    // 4. Analisis Detail Kepatuhan
    pk2DetailChartInstance = new ApexCharts(document.querySelector('#pk2ChartDetailCompliance'), {
        series: [{ name: '% Capaian Target PK.2', data: [100, 94.4, 87.3, 125.9] }],
        chart: { type: 'bar', height: 260, toolbar: { show: false } },
        plotOptions: { bar: { borderRadius: 6, columnWidth: '48%' } },
        colors: ['#2E9E6B'],
        xaxis: { categories: ['Radio FM', 'TV Digital', 'Remote Site', 'Open Shelter'] },
        yaxis: { max: 140, labels: { formatter: v => v + '%' } },
        grid: { borderColor: 'rgba(148,163,184,0.16)' }
    });
    pk2DetailChartInstance.render();

    // 5. Laju Pemeriksaan Bulanan
    new ApexCharts(document.querySelector('#pk2ChartMonthlyPace'), {
        series: [{ name: 'Akumulasi Stasiun', data: [0, 21, 27, 599, 702, 1411, 1744, 1812, 2188] }],
        chart: { type: 'area', height: 260, toolbar: { show: false } },
        stroke: { curve: 'smooth', width: 3 },
        colors: ['#14375E'],
        fill: { type: 'gradient', gradient: { opacityFrom: 0.35, opacityTo: 0.05 } },
        xaxis: { categories: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Ags', 'Sep'] },
        grid: { borderColor: 'rgba(148,163,184,0.16)' }
    }).render();

    // 6. Profil Field Strength & Deviasi FM
    new ApexCharts(document.querySelector('#pk2ChartSignalProfile'), {
        series: [
            { name: 'Field Strength (dBµV/m)', data: pk2SignalData.map(x => x.fs) },
            { name: 'Deviasi (kHz)', data: pk2SignalData.map(x => x.dev) }
        ],
        chart: { type: 'line', height: 260, toolbar: { show: false } },
        stroke: { curve: 'smooth', width: 2.5 },
        colors: ['#3B77BC', '#E8442F'],
        xaxis: { categories: pk2SignalData.map(x => x.label), labels: { rotate: -35, style: { fontSize: '10px' } } },
        legend: { position: 'top' },
        grid: { borderColor: 'rgba(148,163,184,0.16)' }
    }).render();
}

function filterExecTable() {
    const val = document.getElementById('pk2ExecKabFilter').value;
    document.querySelectorAll('#pk2ExecTable tbody tr').forEach(tr => {
        const kab = tr.getAttribute('data-kab');
        tr.style.display = (val === 'all' || kab === val) ? '' : 'none';
    });
}

function exportPk2Csv(mode) {
    let rows = [];
    if (mode === 'temuan') {
        rows.push(['Kode', 'Penyelenggara', 'Jenis', 'Kab/Kota', 'Frekuensi', 'Off Air', 'Total', 'Tanggal']);
        document.querySelectorAll('#pk2TemuanOffAirTable tbody tr').forEach(tr => {
            const cols = Array.from(tr.querySelectorAll('td')).slice(1, 8).map(td => '"' + td.innerText.trim().replace(/"/g, '""') + '"');
            if (cols.length) rows.push(cols);
        });
    } else {
        rows.push(['Kode', 'Penyelenggara', 'Jenis', 'Kab/Kota', 'Frekuensi', 'No ISR', 'Parameter', 'Status']);
        document.querySelectorAll('#pk2ExecTable tbody tr').forEach(tr => {
            if (tr.style.display === 'none') return;
            const cols = Array.from(tr.querySelectorAll('td')).slice(1, 9).map(td => '"' + td.innerText.trim().replace(/"/g, '""') + '"');
            if (cols.length) rows.push(cols);
        });
    }
    const csv = '\uFEFF' + rows.map(r => r.join(',')).join('\n');
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = `pemeriksaan_stasiun_radio_${mode}_2026.csv`;
    a.click();
}

document.addEventListener('DOMContentLoaded', function() {
    initPk2Map();
    initPk2Charts();
});
</script>
