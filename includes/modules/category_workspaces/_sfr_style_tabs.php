<?php
// includes/modules/category_workspaces/_sfr_style_tabs.php
// Template tampilan seragam bergaya Monitoring SFR (4 Tab: Peta GIS & Matriks Target, Input Laporan, Draft Laporan, Rekap Aplikasi Pelaporan)
// Digunakan oleh Kategori 4 (TV Digital) s.d. Kategori 11 (Kualitas Layanan / QoS).

if (file_exists(__DIR__ . '/../../reporting_apps.php')) {
    require_once __DIR__ . '/../../reporting_apps.php';
}

if (!function_exists('cwGetCatReportingApp')) {
    function cwGetCatReportingApp(int $categoryId): array {
        $app = function_exists('getAppForCategory') ? getAppForCategory($categoryId) : null;
        $shortMap = [
            1  => 'New ROL',
            2  => 'APSTARD',
            3  => 'APSTARD',
            4  => 'New ROL',
            5  => 'MOSFET',
            6  => 'SMART',
            7  => 'New ROL',
            8  => 'SMART',
            9  => 'New ROL',
            10 => 'Lapor Gangguan SFR',
            11 => 'Smart Monitor',
        ];
        $shortName = $shortMap[$categoryId] ?? 'Pelaporan Online';
        return [
            'short' => $shortName,
            'name'  => $app['name'] ?? ('PELAPORAN ' . strtoupper($shortName)),
            'badge' => $app['badge'] ?? $shortName,
            'desc'  => $app['desc'] ?? 'Aplikasi Pelaporan Online Resmi Ditjen Infrastruktur Digital / Komdigi',
            'url'   => $app['url'] ?? '',
            'color' => $app['color'] ?? '#1D4ED8',
        ];
    }
}

if (!function_exists('cwSfrPrepareData')) {
    function cwSfrPrepareData(PDO $pdo, int $categoryId, int $selectedYear, array $reports): array {
        $draftReports = array_values(array_filter($reports, fn($r) => ($r['status'] ?? '') === 'draft'));
        $officialReports = array_values(array_filter($reports, fn($r) => ($r['status'] ?? '') !== 'draft'));

        $schedules = [];
        try {
            $stSched = $pdo->prepare("
                SELECT id, spt_number, spt_date, title, location, start_date, end_date, member_names, target_object
                FROM monitoring_schedules
                WHERE (category_id = ? OR category_ids LIKE ?)
                  AND (" . sqlYear('start_date') . " = ? OR start_date IS NULL OR start_date = '')
                ORDER BY start_date DESC, id DESC
            ");
            $stSched->execute([$categoryId, '%' . $categoryId . '%', (string)$selectedYear]);
            $schedules = $stSched->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            $schedules = [];
        }

        $monthly = array_fill(1, 12, ['total' => 0, 'verified' => 0, 'draft' => 0]);
        $byCity = [];
        foreach ($reports as $r) {
            $t = json_decode($r['technical_data'] ?? '{}', true) ?: [];
            $refDate = $t['spt_data']['start_date'] ?? $r['date_monitored'];
            $m = (int)date('n', strtotime($refDate ?: ($selectedYear . '-01-01')));
            if ($m >= 1 && $m <= 12) {
                $monthly[$m]['total']++;
                if (($r['status'] ?? '') === 'verified') $monthly[$m]['verified']++;
                if (($r['status'] ?? '') === 'draft') $monthly[$m]['draft']++;
            }
            $loc = trim((string)($r['location'] ?? ''));
            if ($loc === '') $loc = 'Kalimantan Timur';
            if (!isset($byCity[$loc])) {
                $byCity[$loc] = ['city' => $loc, 'total' => 0, 'verified' => 0];
            }
            $byCity[$loc]['total']++;
            if (($r['status'] ?? '') === 'verified') $byCity[$loc]['verified']++;
        }
        uasort($byCity, fn($a, $b) => $b['total'] <=> $a['total']);

        return [
            'draftReports'    => $draftReports,
            'officialReports' => $officialReports,
            'schedules'       => $schedules,
            'monthly'         => $monthly,
            'byCity'          => array_values($byCity),
        ];
    }
}

if (!function_exists('cwRenderSfrTopKpis')) {
    function cwRenderSfrTopKpis(
        int $categoryId,
        string $accent,
        array $category,
        int $realizedCount,
        int $verifiedCount,
        int $submittedCount,
        int $draftCount,
        int $targetAnnual,
        float $pct
    ): string {
        $ttePct = $realizedCount > 0 ? round(($verifiedCount / $realizedCount) * 100, 1) : 0;
        $unit = htmlspecialchars((string)($category['unit'] ?? 'Laporan'));
        ob_start();
        ?>
        <div class="row g-3 mb-4 mws-root" style="--mws-accent: <?= htmlspecialchars($accent) ?>; --mws-accent-soft: <?= htmlspecialchars($accent) ?>1f;">
            <div class="col-sm-6 col-xl-3">
                <div class="mws-kpi-card">
                    <div class="mws-kpi-top">
                        <span class="mws-kpi-label">
                            <span class="mws-kpi-icon" style="background: <?= htmlspecialchars($accent) ?>1f; color: <?= htmlspecialchars($accent) ?>;">
                                <i class="fa-solid <?= htmlspecialchars($category['icon'] ?? 'fa-chart-bar') ?>"></i>
                            </span>
                            Realisasi Target
                        </span>
                        <span class="mws-kpi-pct" style="background: rgba(16,185,129,0.14); color: #059669;"><?= $pct ?>%</span>
                    </div>
                    <div class="mws-kpi-val">
                        <?= number_format($realizedCount, 0, ',', '.') ?>
                        <span class="mws-kpi-denom">/ <?= number_format($targetAnnual, 0, ',', '.') ?> <?= $unit ?></span>
                    </div>
                    <div class="mws-prog-track mt-2">
                        <div class="mws-prog-fill" style="width: <?= min(100, $pct) ?>%; background: <?= htmlspecialchars($accent) ?>;"></div>
                    </div>
                    <div class="mws-kpi-sub">Capaian PK tahun berjalan</div>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3">
                <div class="mws-kpi-card">
                    <div class="mws-kpi-top">
                        <span class="mws-kpi-label">
                            <span class="mws-kpi-icon" style="background: rgba(16,185,129,0.14); color: #059669;">
                                <i class="fa-solid fa-circle-check"></i>
                            </span>
                            Disahkan Kabalmon
                        </span>
                        <span class="mws-kpi-pct" style="background: rgba(16,185,129,0.14); color: #059669;"><?= $ttePct ?>% Sah</span>
                    </div>
                    <div class="mws-kpi-val">
                        <?= number_format($verifiedCount, 0, ',', '.') ?>
                        <span class="mws-kpi-denom">/ <?= number_format($realizedCount, 0, ',', '.') ?></span>
                    </div>
                    <div class="mws-prog-track mt-2">
                        <div class="mws-prog-fill" style="width: <?= min(100, $ttePct) ?>%; background: #10b981;"></div>
                    </div>
                    <div class="mws-kpi-sub">Terverifikasi TTE &bull; <a href="verification.php?category_id=<?= $categoryId ?>" class="fw-semibold text-decoration-none">Verifikasi &rarr;</a></div>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3">
                <div class="mws-kpi-card">
                    <div class="mws-kpi-top">
                        <span class="mws-kpi-label">
                            <span class="mws-kpi-icon" style="background: rgba(245,158,11,0.14); color: #d97706;">
                                <i class="fa-solid fa-clock"></i>
                            </span>
                            Menunggu Verifikasi
                        </span>
                        <span class="mws-kpi-pct" style="background: rgba(245,158,11,0.14); color: #d97706;">Antrian</span>
                    </div>
                    <div class="mws-kpi-val"><?= number_format($submittedCount, 0, ',', '.') ?></div>
                    <div class="mws-prog-track mt-2">
                        <div class="mws-prog-fill" style="width: <?= $realizedCount > 0 ? min(100, round(($submittedCount / $realizedCount) * 100)) : 0 ?>%; background: #f59e0b;"></div>
                    </div>
                    <div class="mws-kpi-sub">Sedang diproses Katim / Kabalmon</div>
                </div>
            </div>

            <div class="col-sm-6 col-xl-3">
                <div class="mws-kpi-card">
                    <div class="mws-kpi-top">
                        <span class="mws-kpi-label">
                            <span class="mws-kpi-icon" style="background: rgba(59,130,246,0.14); color: #2563eb;">
                                <i class="fa-solid fa-file-pen"></i>
                            </span>
                            Draft Tersimpan
                        </span>
                        <span class="mws-kpi-pct" style="background: rgba(59,130,246,0.14); color: #2563eb;">Draft</span>
                    </div>
                    <div class="mws-kpi-val"><?= number_format($draftCount, 0, ',', '.') ?></div>
                    <div class="mws-prog-track mt-2">
                        <div class="mws-prog-fill" style="width: <?= $draftCount > 0 ? 100 : 0 ?>%; background: #3b82f6;"></div>
                    </div>
                    <div class="mws-kpi-sub">Siap dicek kelengkapan &amp; diajukan</div>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

if (!function_exists('cwRenderSfrTabNav')) {
    function cwRenderSfrTabNav(
        string $activeTab,
        string $accent,
        int $draftCount,
        int $totalReports,
        int $categoryId = 0,
        ?string $rekapLabel = null
    ): string {
        $act = in_array($activeTab, ['overview', 'form', 'drafts', 'rekap'], true) ? $activeTab : 'overview';
        $appInfo = cwGetCatReportingApp($categoryId);
        $mobileAppShort = trim((string)($appInfo['short'] ?? 'Aplikasi'));
        if ($rekapLabel === null) {
            $rekapLabel = 'Rekap Aplikasi ' . $appInfo['short'];
        }
        ob_start();
        ?>
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 mws-root" style="--mws-accent: <?= htmlspecialchars($accent) ?>; --mws-accent-soft: <?= htmlspecialchars($accent) ?>1f;">
            <ul class="nav mws-nav-pills" id="cwSfrNavTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link <?= $act === 'overview' ? 'active' : '' ?>" id="tab-cw-overview-btn" data-bs-toggle="tab" data-bs-target="#cwTabOverview" type="button" role="tab">
                        <i class="fa-solid fa-map-location-dot"></i> <span class="d-none d-md-inline">Peta GIS &amp; Matriks Target</span><span class="d-md-none">GIS</span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link <?= $act === 'form' ? 'active' : '' ?>" id="tab-cw-form-btn" data-bs-toggle="tab" data-bs-target="#cwTabForm" type="button" role="tab">
                        <i class="fa-solid fa-pen-to-square"></i> <span class="d-none d-md-inline">Input Laporan</span><span class="d-md-none">Input</span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link <?= $act === 'drafts' ? 'active' : '' ?>" id="tab-cw-drafts-btn" data-bs-toggle="tab" data-bs-target="#cwTabDrafts" type="button" role="tab">
                        <i class="fa-solid fa-file-invoice"></i> <span class="d-none d-md-inline">Draft Laporan</span><span class="d-md-none">Draft</span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link <?= $act === 'rekap' ? 'active' : '' ?>" id="tab-cw-rekap-btn" data-bs-toggle="tab" data-bs-target="#cwTabRekap" type="button" role="tab">
                        <i class="fa-solid fa-chart-line text-success"></i> <span class="d-none d-md-inline"><?= htmlspecialchars($rekapLabel) ?> (<?= $totalReports ?>)</span><span class="d-md-none"><?= htmlspecialchars($mobileAppShort) ?></span>
                    </button>
                </li>
            </ul>
        </div>
        <?php
        return ob_get_clean();
    }
}

if (!function_exists('cwRenderSfrGisAndMatrix')) {
    function cwRenderSfrGisAndMatrix(
        int $categoryId,
        string $accent,
        array $category,
        array $reports,
        array $prepData
    ): string {
        $mapPoints = [];
        foreach ($reports as $rep) {
            $lat = (float)($rep['latitude'] ?? 0);
            $lng = (float)($rep['longitude'] ?? 0);
            if ($lat == 0.0 && $lng == 0.0) {
                $lat = -0.502106;
                $lng = 117.153709;
            }
            $mapPoints[] = [
                'id'     => (int)($rep['id'] ?? 0),
                'code'   => (string)($rep['report_code'] ?? ''),
                'title'  => (string)($rep['title'] ?? ''),
                'target' => (string)($rep['target_name'] ?? ''),
                'freq'   => (string)($rep['frequency'] ?? ''),
                'loc'    => (string)($rep['location'] ?? ''),
                'date'   => !empty($rep['date_monitored']) ? date('d M Y', strtotime((string)$rep['date_monitored'])) : '-',
                'status' => (string)($rep['status'] ?? ''),
                'lat'    => $lat,
                'lng'    => $lng,
            ];
        }
        $byCity = $prepData['byCity'] ?? [];
        $totalAll = count($reports);
        ob_start();
        ?>
        <!-- PETA GIS INTERAKTIF -->
        <div class="mws-card overflow-hidden mb-4">
            <div class="mws-card-head d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="d-flex align-items-center gap-2">
                    <i class="fa-solid fa-map-marked-alt" style="color: <?= htmlspecialchars($accent) ?>;"></i>
                    <span class="mws-card-title">Peta GIS Sebaran <?= htmlspecialchars($category['short_title'] ?: $category['name']) ?> — Kalimantan Timur</span>
                </div>
                <div id="cwMapLiveStats" class="mws-live-stats">
                    <?= number_format(count($mapPoints), 0, ',', '.') ?> Titik Laporan &bull; <?= count($byCity) ?> Wilayah
                </div>
            </div>

            <div class="mws-filter-bar">
                <select id="cwMapStatus" class="form-select no-bootstrap-select" onchange="filterCwGisMap()">
                    <option value="all">Semua Status</option>
                    <option value="verified">Sah / Terverifikasi</option>
                    <option value="submitted">Menunggu Verifikasi</option>
                    <option value="draft">Draft</option>
                </select>
                <select id="cwMapCity" class="form-select no-bootstrap-select" onchange="filterCwGisMap()">
                    <option value="">Semua Wilayah (<?= count($byCity) ?>)</option>
                    <?php foreach ($byCity as $bc): ?>
                        <option value="<?= htmlspecialchars($bc['city']) ?>"><?= htmlspecialchars($bc['city']) ?> (<?= (int)$bc['total'] ?>)</option>
                    <?php endforeach; ?>
                </select>
                <input type="text" id="cwMapSearch" class="form-control mws-search-input" placeholder="Cari kode, kegiatan, target, frekuensi..." oninput="filterCwGisMap()">
            </div>

            <div class="mws-map-wrap" style="height: 400px;">
                <div id="cwGisMap" class="mws-map"></div>

                <button type="button" id="cwResetZoomBtn" class="mws-map-reset-btn" onclick="resetCwGisZoom()" title="Reset Zoom Peta">
                    <i class="fa-solid fa-crosshairs"></i>
                </button>

                <div class="mws-gm-dock" id="cwGmDock">
                    <button type="button" class="mws-gm-toggle" id="cwGmToggle" onclick="toggleCwGmPanel(event)" title="Ganti Lapisan Peta">
                        <span class="mws-gm-thumb mws-bm-street" id="cwGmThumb"></span>
                        <span class="mws-gm-label" id="cwGmLabel">Peta</span>
                    </button>
                    <div class="mws-gm-panel">
                        <button type="button" class="mws-gm-opt is-active" data-layer="street" onclick="setCwBasemap('street', event)">
                            <span class="mws-gm-opt-swatch mws-bm-street"></span><span>Peta</span>
                        </button>
                        <button type="button" class="mws-gm-opt" data-layer="satellite" onclick="setCwBasemap('satellite', event)">
                            <span class="mws-gm-opt-swatch mws-bm-satellite"></span><span>Satelit</span>
                        </button>
                        <button type="button" class="mws-gm-opt" data-layer="terrain" onclick="setCwBasemap('terrain', event)">
                            <span class="mws-gm-opt-swatch mws-bm-terrain"></span><span>Terrain</span>
                        </button>
                        <button type="button" class="mws-gm-opt" data-layer="dark" onclick="setCwBasemap('dark', event)">
                            <span class="mws-gm-opt-swatch mws-bm-dark"></span><span>Gelap</span>
                        </button>
                    </div>
                </div>

                <div class="mws-map-legend">
                    <span><i class="mws-leg-dot" style="background:#10b981;"></i>Sah</span>
                    <span><i class="mws-leg-dot" style="background:#f59e0b;"></i>Proses</span>
                    <span><i class="mws-leg-dot" style="background:#6366f1;"></i>Draft</span>
                </div>
            </div>
        </div>

        <!-- MATRIKS TARGET & REALISASI PER KAB/KOTA -->
        <div class="row g-3 mb-4">
            <div class="col-lg-7">
                <div class="cw-bento-card p-0 overflow-hidden h-100">
                    <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="fw-bold mb-0" style="font-size: 14px;">Matriks Sebaran Wilayah &times; Status Verifikasi</h6>
                            <small class="text-muted" style="font-size: 11.5px;">Klik wilayah untuk memfokuskan peta GIS</small>
                        </div>
                        <span class="badge bg-light text-dark border rounded-pill px-2.5 py-1 fs-11"><?= count($byCity) ?> Wilayah</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover mws-pivot-table mb-0">
                            <thead>
                                <tr>
                                    <th class="ps-3">Kab / Kota / Lokasi</th>
                                    <th class="text-end">Total</th>
                                    <th class="text-end">Sah TTE</th>
                                    <th class="text-end pe-3">Capaian</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($byCity)): ?>
                                    <tr><td colspan="4" class="text-center py-4 text-muted">Belum ada data sebaran wilayah.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($byCity as $bc):
                                        $cTot = (int)$bc['total'];
                                        $cVer = (int)$bc['verified'];
                                        $cPct = $cTot > 0 ? round(($cVer / $cTot) * 100) : 0;
                                    ?>
                                        <tr>
                                            <td class="ps-3">
                                                <button type="button" class="mws-pivot-city-btn" onclick="focusCwMapCity('<?= htmlspecialchars($bc['city'], ENT_QUOTES) ?>')">
                                                    <?= htmlspecialchars($bc['city']) ?>
                                                </button>
                                            </td>
                                            <td class="text-end font-monospace fw-bold"><?= $cTot ?></td>
                                            <td class="text-end font-monospace text-success"><?= $cVer ?></td>
                                            <td class="text-end pe-3 font-monospace"><?= $cPct ?>%</td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="cw-bento-card h-100">
                    <div class="d-flex justify-content-between align-items-center mb-2.5">
                        <span class="fw-bold" style="font-size: 13.5px;"><i class="fa-solid fa-city me-2" style="color: <?= htmlspecialchars($accent) ?>;"></i>Realisasi per Wilayah</span>
                        <button type="button" class="btn btn-xs btn-link text-decoration-none p-0 fs-11 fw-semibold" onclick="focusCwMapCity('')">Reset</button>
                    </div>
                    <div class="d-flex flex-column gap-2" style="max-height: 290px; overflow-y: auto;">
                        <?php if (empty($byCity)): ?>
                            <div class="text-center text-muted py-4 fs-12">Belum ada data realisasi.</div>
                        <?php else: ?>
                            <?php foreach ($byCity as $bc):
                                $cTot = (int)$bc['total'];
                                $cVer = (int)$bc['verified'];
                                $sharePct = $totalAll > 0 ? round(($cTot / $totalAll) * 100) : 0;
                            ?>
                                <button type="button" class="mws-prog-item" onclick="focusCwMapCity('<?= htmlspecialchars($bc['city'], ENT_QUOTES) ?>')">
                                    <div class="d-flex justify-content-between align-items-center mb-1" style="font-size: 12px;">
                                        <span class="fw-semibold text-truncate me-2"><?= htmlspecialchars($bc['city']) ?></span>
                                        <span class="font-monospace text-nowrap"><strong><?= $cVer ?></strong>/<?= $cTot ?> Sah</span>
                                    </div>
                                    <div class="mws-prog-track">
                                        <div class="mws-prog-fill" style="width: <?= min(100, $sharePct) ?>%; background: <?= htmlspecialchars($accent) ?>;"></div>
                                    </div>
                                </button>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
        <script>
        window.CW_GIS_POINTS = <?= json_encode($mapPoints, JSON_UNESCAPED_UNICODE) ?>;
        window.CW_GIS_ACCENT = <?= json_encode($accent) ?>;
        </script>
        <?php
        return ob_get_clean();
    }
}

if (!function_exists('cwRenderSfrInputTab')) {
    function cwRenderSfrInputTab(
        string $activeTab,
        string $accent,
        array $category,
        array $technicalFields,
        array $schedules,
        array $currentUser,
        int $selectedYear
    ): string {
        $isAct = ($activeTab === 'form') ? 'show active' : '';
        ob_start();
        ?>
        <div class="tab-pane fade <?= $isAct ?>" id="cwTabForm" role="tabpanel">
            <div class="cw-bento-card p-0 overflow-hidden mb-4">
                <div class="p-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="d-flex align-items-center gap-2.5">
                        <div class="d-inline-flex align-items-center justify-content-center text-white flex-shrink-0" style="background: <?= htmlspecialchars($accent) ?>; width: 40px; height: 40px; border-radius: 12px;">
                            <i class="fa-solid fa-file-pen"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold mb-0 fs-15">Formulir Input Laporan — <?= htmlspecialchars($category['short_title'] ?: $category['name']) ?></h5>
                            <small class="text-muted fs-11.5">Susun draft laporan hasil monitoring sesuai standar teknis Balmon Samarinda</small>
                        </div>
                    </div>
                    <span class="badge rounded-pill px-3 py-1 fs-11" style="background: <?= htmlspecialchars($accent) ?>1f; color: <?= htmlspecialchars($accent) ?>;">
                        <i class="fa-solid fa-shield-halved me-1"></i> Tersimpan sebagai Draft
                    </span>
                </div>

                <form action="" method="POST" id="cwInputForm" class="p-4">
                    <input type="hidden" name="action" value="save_report">
                    <input type="hidden" name="from_tab" value="form">

                    <!-- A. DASAR PENUGASAN (SPT) -->
                    <div class="mb-4">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 border-bottom pb-2">
                            <h6 class="fw-bold mb-0" style="color: <?= htmlspecialchars($accent) ?>;">
                                <i class="fa-solid fa-file-contract me-1.5"></i> A. Dasar Penugasan (Surat Perintah Tugas / SPT)
                            </h6>
                            <?php if (!empty($schedules)): ?>
                                <span class="badge bg-light text-dark border fs-11"><?= count($schedules) ?> Jadwal SPT TA <?= $selectedYear ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label fw-semibold fs-12.5 mb-0">Pilih dari Jadwal SPT <span class="text-danger">*</span></label>
                                    <a href="schedules.php?view=calendar" target="_blank" class="fs-11 text-primary text-decoration-none fw-semibold"><i class="fa-solid fa-plus-circle me-0.5"></i> Tambah SPT</a>
                                </div>
                                <select id="cwSchedPicker" class="form-select no-bootstrap-select" required onchange="onCwScheduleSelect(this)">
                                    <option value="">-- Pilih Jadwal SPT (Wajib) --</option>
                                    <?php foreach ($schedules as $sc): ?>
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
                                <input type="text" name="spt_number" id="cwFrmSpt" class="form-control bg-light" placeholder="Terisi otomatis dari SPT" readonly required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold fs-12.5">Tanggal SPT</label>
                                <input type="date" name="spt_date" id="cwFrmSptDate" class="form-control bg-light" readonly>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold fs-12.5">Ketua Tim</label>
                                <input type="text" name="team_leader" id="cwFrmLeader" class="form-control" value="<?= htmlspecialchars($currentUser['name'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold fs-12.5">Anggota Tim</label>
                                <input type="text" name="team_members" id="cwFrmMembers" class="form-control" placeholder="Nama petugas lapangan...">
                            </div>
                        </div>
                    </div>

                    <!-- B. INFORMASI UTAMA KEGIATAN & LOKASI -->
                    <div class="mb-4">
                        <h6 class="fw-bold mb-3 border-bottom pb-2" style="color: <?= htmlspecialchars($accent) ?>;">
                            <i class="fa-solid fa-location-dot me-1.5"></i> B. Informasi Utama Kegiatan &amp; Lokasi
                        </h6>
                        <div class="row g-3">
                            <div class="col-md-8">
                                <label class="form-label fw-semibold fs-12.5">Judul Laporan Monitoring <span class="text-danger">*</span></label>
                                <input type="text" name="title" id="cwFrmTitle" class="form-control" placeholder="Judul kegiatan monitoring..." required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold fs-12.5">Tanggal Pelaksanaan <span class="text-danger">*</span></label>
                                <input type="date" name="date_monitored" id="cwFrmDate" class="form-control" value="<?= date('Y-m-d') ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold fs-12.5">Target / Stasiun / Penyelenggara <span class="text-danger">*</span></label>
                                <input type="text" name="target_name" id="cwFrmTarget" class="form-control" placeholder="Nama stasiun, operator, atau objek" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold fs-12.5">Frekuensi / Kanal / Band</label>
                                <input type="text" name="frequency" id="cwFrmFreq" class="form-control" placeholder="Contoh: UHF CH 30, 3-30 MHz, 4G LTE">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold fs-12.5">Kab/Kota Lokasi <span class="text-danger">*</span></label>
                                <input type="text" name="location" id="cwFrmLoc" class="form-control" placeholder="Kota Samarinda, Balikpapan, Kukar..." required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold fs-12.5">Koordinat Latitude</label>
                                <input type="text" name="latitude" id="cwFrmLat" class="form-control" value="-0.502106">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold fs-12.5">Koordinat Longitude</label>
                                <input type="text" name="longitude" id="cwFrmLng" class="form-control" value="117.153709">
                            </div>
                        </div>
                    </div>

                    <!-- C. PARAMETER TEKNIS SPESIFIK -->
                    <div class="mb-4">
                        <h6 class="fw-bold mb-3 border-bottom pb-2" style="color: <?= htmlspecialchars($accent) ?>;">
                            <i class="fa-solid fa-sliders me-1.5"></i> C. Parameter Teknis Spesifik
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
                                <label class="form-label fw-semibold fs-12.5">Ringkasan Hasil / Catatan Lapangan</label>
                                <textarea name="inspection_notes" class="form-control" rows="2" placeholder="Catatan teknis atau temuan lapangan..."></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-3 border-top">
                        <small class="text-muted fs-11.5">
                            <i class="fa-solid fa-circle-info me-1"></i> Data disimpan sebagai Draft sebelum pengecekan berkas &amp; pengajuan verifikasi.
                        </small>
                        <div class="d-flex gap-2">
                            <button type="reset" class="btn btn-light border btn-sm rounded-pill px-3 fw-semibold">Reset</button>
                            <button type="submit" class="btn btn-sm rounded-pill px-4 fw-bold mws-btn-accent" style="--mws-accent: <?= htmlspecialchars($accent) ?>;">
                                <i class="fa-solid fa-floppy-disk me-1"></i> Simpan ke Draft Laporan
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

if (!function_exists('cwRenderSfrDraftTab')) {
    function cwRenderSfrDraftTab(
        string $activeTab,
        string $accent,
        array $category,
        array $draftReports,
        array $officialReports,
        int $selectedYear,
        ?string $customCreateJs = null
    ): string {
        $isAct = ($activeTab === 'drafts') ? 'show active' : '';
        $createAction = $customCreateJs ? 'onclick="' . htmlspecialchars($customCreateJs, ENT_QUOTES) . '"' : 'onclick="switchCwTab(\'form\')"';
        ob_start();
        ?>
        <div class="tab-pane fade <?= $isAct ?>" id="cwTabDrafts" role="tabpanel">
            <!-- ANTRIAN DRAFT LAPORAN -->
            <div class="cw-bento-card p-0 overflow-hidden mb-3">
                <div class="p-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h5 class="fw-bold mb-0 fs-15">
                            <i class="fa-solid fa-file-invoice me-1.5" style="color: <?= htmlspecialchars($accent) ?>;"></i>
                            Antrian Draft Laporan — <?= htmlspecialchars($category['short_title'] ?: $category['name']) ?>
                        </h5>
                        <small class="text-muted fs-11.5">Draft yang menunggu kelengkapan berkas &amp; pengajuan ke Katim</small>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <button type="button" <?= $createAction ?> class="btn btn-sm rounded-pill px-3 fw-bold mws-btn-accent" style="--mws-accent: <?= htmlspecialchars($accent) ?>;">
                            <i class="fa-solid fa-plus me-1"></i> Input Laporan Baru
                        </button>
                        <a href="verification.php?status=draft" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold">
                            <i class="fa-solid fa-folder-open me-1"></i> Semua Draft Saya
                        </a>
                    </div>
                </div>

                <div class="p-3">
                    <?php if (empty($draftReports)): ?>
                        <div class="text-center py-4">
                            <div class="rounded-circle bg-light d-inline-flex p-3 mb-2 text-muted">
                                <i class="fa-solid fa-folder-open fs-28"></i>
                            </div>
                            <h6 class="fw-bold mb-1">Tidak Ada Draft Laporan Tertunda</h6>
                            <p class="text-muted fs-12 mb-3">Belum ada draft laporan yang tersimpan untuk TA <?= $selectedYear ?>.</p>
                            <button type="button" <?= $createAction ?> class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                <i class="fa-solid fa-plus me-1"></i> Buat Draft Laporan Baru
                            </button>
                        </div>
                    <?php else: ?>
                        <!-- MOBILE CARD LIST (< 768px) -->
                        <div class="d-md-none d-flex flex-column gap-2">
                            <?php foreach ($draftReports as $drp):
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
                                    <?php foreach ($draftReports as $drp):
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

            <!-- PELAPORAN RESMI & FORMAT DOKUMEN -->
            <div class="cw-bento-card p-0 overflow-hidden">
                <div class="p-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h5 class="fw-bold mb-0 fs-15">
                            <i class="fa-solid fa-file-word text-primary me-1.5"></i> Pelaporan <?= htmlspecialchars($category['short_title'] ?: $category['name']) ?>
                        </h5>
                        <small class="text-muted fs-11.5">Daftar laporan diajukan &amp; disahkan Kabalmon (format dokumen resmi per kegiatan siap disambungkan)</small>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <a href="export.php?category_id=<?= (int)$category['id'] ?>" class="btn btn-light border btn-sm rounded-pill px-3 fw-semibold">
                            <i class="fa-solid fa-file-excel text-success me-1"></i> Ekspor Rekap
                        </a>
                        <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-1 fs-11 font-monospace fw-bold"><?= count($officialReports) ?> Laporan</span>
                    </div>
                </div>
                <div class="p-3">
                    <?php if (empty($officialReports)): ?>
                        <div class="text-center text-muted py-4 fs-12">Belum ada laporan diajukan untuk TA <?= $selectedYear ?>.</div>
                    <?php else: ?>
                        <!-- MOBILE CARD LIST (< 768px) -->
                        <div class="d-md-none d-flex flex-column gap-2">
                            <?php foreach ($officialReports as $rp):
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
                                    <?php foreach ($officialReports as $rp):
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
        <?php
        return ob_get_clean();
    }
}

if (!function_exists('cwRenderSfrRekapTab')) {
    function cwRenderSfrRekapTab(
        string $activeTab,
        string $accent,
        array $category,
        array $reports,
        array $prepData,
        int $realizedCount,
        int $targetAnnual,
        float $pct,
        int $selectedYear
    ): string {
        $isAct = ($activeTab === 'rekap') ? 'show active' : '';
        $monthNames = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
        $monthly = $prepData['monthly'] ?? [];
        $byCity = $prepData['byCity'] ?? [];
        $appInfo = cwGetCatReportingApp((int)($category['id'] ?? 0));
        ob_start();
        ?>
        <div class="tab-pane fade <?= $isAct ?>" id="cwTabRekap" role="tabpanel">
            <!-- RINGKASAN CAPAIAN APLIKASI PELAPORAN ONLINE -->
            <div class="cw-bento-card p-3 mb-3">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <div>
                        <h5 class="fw-bold mb-0 fs-15">
                            <i class="fa-solid fa-chart-line text-success me-1.5"></i>
                            Rekap Aplikasi <?= htmlspecialchars($appInfo['short']) ?> — <?= htmlspecialchars($category['short_title'] ?: $category['name']) ?> (TA <?= $selectedYear ?>)
                        </h5>
                        <small class="text-muted fs-11.5"><?= htmlspecialchars($appInfo['desc']) ?></small>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <?php if (!empty($appInfo['url'])): ?>
                            <a href="<?= htmlspecialchars($appInfo['url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm rounded-pill px-3 fw-bold mws-btn-accent" style="--mws-accent: <?= htmlspecialchars($accent) ?>;">
                                <i class="fa-solid fa-arrow-up-right-from-square me-1"></i> Buka Aplikasi <?= htmlspecialchars($appInfo['short']) ?>
                            </a>
                        <?php endif; ?>
                        <a href="export.php?category_id=<?= (int)$category['id'] ?>" class="btn btn-light border btn-sm rounded-pill px-3 fw-semibold">
                            <i class="fa-solid fa-file-excel text-success me-1"></i> Ekspor Excel
                        </a>
                    </div>
                </div>
                <div class="p-3 rounded-3 border mb-3" style="background: var(--mr-surface-inset, #f8fafc);">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <span class="fw-bold fs-13">Capaian Target Tahunan PK</span>
                        <span class="font-monospace fw-bold fs-13" style="color: <?= htmlspecialchars($accent) ?>;">
                            <?= number_format($realizedCount, 0, ',', '.') ?> / <?= number_format($targetAnnual, 0, ',', '.') ?> <?= htmlspecialchars($category['unit'] ?? 'Laporan') ?> (<?= $pct ?>%)
                        </span>
                    </div>
                    <div class="mws-prog-track" style="height: 10px;">
                        <div class="mws-prog-fill" style="width: <?= min(100, $pct) ?>%; background: <?= htmlspecialchars($accent) ?>;"></div>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-lg-7">
                        <div class="border rounded-3 overflow-hidden h-100">
                            <div class="p-2.5 px-3 border-bottom fw-bold fs-13">
                                <i class="fa-solid fa-calendar-days text-primary me-1.5"></i> Rekap Bulanan TA <?= $selectedYear ?>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover mws-pivot-table align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th class="ps-3">Bulan</th>
                                            <th class="text-end">Total</th>
                                            <th class="text-end">Sah TTE</th>
                                            <th class="text-end pe-3">Draft</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($monthNames as $mNum => $mLbl):
                                            $mr = $monthly[$mNum] ?? ['total' => 0, 'verified' => 0, 'draft' => 0];
                                        ?>
                                            <tr>
                                                <td class="ps-3 fw-semibold"><?= $mLbl ?></td>
                                                <td class="text-end font-monospace fw-bold"><?= $mr['total'] > 0 ? $mr['total'] : '<span class="text-muted">–</span>' ?></td>
                                                <td class="text-end font-monospace text-success"><?= $mr['verified'] > 0 ? $mr['verified'] : '<span class="text-muted">–</span>' ?></td>
                                                <td class="text-end pe-3 font-monospace text-info"><?= $mr['draft'] > 0 ? $mr['draft'] : '<span class="text-muted">–</span>' ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-5">
                        <div class="border rounded-3 overflow-hidden h-100">
                            <div class="p-2.5 px-3 border-bottom fw-bold fs-13">
                                <i class="fa-solid fa-city text-warning me-1.5"></i> Sebaran per Wilayah
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover mws-pivot-table align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th class="ps-3">Wilayah</th>
                                            <th class="text-end">Total</th>
                                            <th class="text-end pe-3">Sah TTE</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($byCity)): ?>
                                            <tr><td colspan="3" class="text-center py-3 text-muted">Belum ada data wilayah.</td></tr>
                                        <?php else: ?>
                                            <?php foreach ($byCity as $bc): ?>
                                                <tr>
                                                    <td class="ps-3 fw-semibold"><?= htmlspecialchars($bc['city']) ?></td>
                                                    <td class="text-end font-monospace fw-bold"><?= $bc['total'] ?></td>
                                                    <td class="text-end pe-3 font-monospace text-success"><?= $bc['verified'] ?></td>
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

            <!-- LOG LENGKAP LAPORAN -->
            <div class="cw-bento-card p-0 overflow-hidden">
                <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="fw-bold mb-0 fs-14.5">Log Lengkap Hasil Monitoring</h6>
                        <small class="text-muted fs-11.5">Seluruh data laporan <?= htmlspecialchars($category['short_title'] ?: $category['name']) ?> TA <?= $selectedYear ?></small>
                    </div>
                    <span class="badge bg-light text-dark border rounded-pill px-3 py-1 fs-11"><?= count($reports) ?> Laporan</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mws-table mb-0 data-table-balmon">
                        <thead>
                            <tr>
                                <th class="ps-3">Kode</th>
                                <th>Tanggal</th>
                                <th>Kegiatan / Target</th>
                                <th>Wilayah</th>
                                <th>Petugas</th>
                                <th>Status</th>
                                <th class="text-center pe-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reports as $rep): ?>
                                <tr>
                                    <td class="ps-3 text-nowrap fw-bold font-monospace text-primary fs-12"><?= htmlspecialchars($rep['report_code']) ?></td>
                                    <td class="text-nowrap font-monospace fs-11.5 text-muted"><?= date('d/m/Y', strtotime($rep['date_monitored'])) ?></td>
                                    <td class="mws-title-cell">
                                        <div class="fw-semibold"><?= htmlspecialchars($rep['title']) ?></div>
                                        <div class="fs-11 text-muted"><?= htmlspecialchars($rep['target_name']) ?></div>
                                    </td>
                                    <td class="text-nowrap fs-12"><?= htmlspecialchars($rep['location']) ?></td>
                                    <td class="fs-12 text-truncate" style="max-width: 145px;"><?= htmlspecialchars($rep['officer_name']) ?></td>
                                    <td class="text-nowrap"><?= cwRenderStatusBadge($rep['status']) ?></td>
                                    <td class="text-center pe-3 text-nowrap">
                                        <a href="report_detail.php?id=<?= (int)$rep['id'] ?>" class="btn btn-outline-primary btn-xs rounded-pill px-2.5">Detail</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

if (!function_exists('cwRenderSfrStyleScripts')) {
    function cwRenderSfrStyleScripts(): string {
        return <<<'HTML'
<script>
function switchCwTab(tabKey) {
    const btn = document.getElementById('tab-cw-' + tabKey + '-btn');
    if (btn && typeof bootstrap !== 'undefined') {
        bootstrap.Tab.getOrCreateInstance(btn).show();
    } else if (btn) {
        btn.click();
    }
}
function onCwScheduleSelect(sel) {
    const opt = sel && sel.options ? sel.options[sel.selectedIndex] : null;
    if (!opt || !opt.value) return;
    const setVal = (id, val) => {
        const el = document.getElementById(id);
        if (el && val) el.value = val;
    };
    setVal('cwFrmSpt', opt.dataset.spt || '');
    setVal('cwFrmSptDate', opt.dataset.sptdate || '');
    setVal('cwFrmTitle', opt.dataset.title || '');
    setVal('cwFrmLoc', opt.dataset.loc || '');
    setVal('cwFrmDate', opt.dataset.date || '');
    setVal('cwFrmMembers', opt.dataset.members || '');
    setVal('cwFrmTarget', opt.dataset.target || '');
}

(function () {
    let cwMap = null;
    let cwMarkerLayer = null;
    let cwBasemaps = {};
    let cwActiveLayer = 'street';
    let cwBounds = null;

    function esc(s) {
        return String(s == null ? '' : s)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function initCwMap() {
        const el = document.getElementById('cwGisMap');
        if (!el || typeof L === 'undefined') return;
        cwMap = L.map(el, { center: [0.5387, 116.4194], zoom: 7, preferCanvas: true });
        cwBasemaps = {
            street: L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }),
            satellite: L.layerGroup([
                L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', { maxZoom: 19 }),
                L.tileLayer('https://services.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}', { maxZoom: 19, opacity: 0.9 })
            ]),
            terrain: L.tileLayer('https://{s}.tile.opentopomap.org/{z}/{x}/{y}.png', { maxZoom: 17 }),
            dark: L.tileLayer('https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png', { maxZoom: 19 })
        };
        let saved = 'street';
        try { saved = localStorage.getItem('cwGisBasemap') || 'street'; } catch (e) {}
        if (!cwBasemaps[saved]) saved = 'street';
        cwBasemaps[saved].addTo(cwMap);
        cwActiveLayer = saved;
        cwMarkerLayer = L.layerGroup().addTo(cwMap);
        updateCwDockUi(saved);
        filterCwGisMap(true);
    }

    function updateCwDockUi(key) {
        const labels = { street: 'Peta', satellite: 'Satelit', terrain: 'Terrain', dark: 'Gelap' };
        const thumb = document.getElementById('cwGmThumb');
        const lbl = document.getElementById('cwGmLabel');
        if (thumb) thumb.className = 'mws-gm-thumb mws-bm-' + key;
        if (lbl) lbl.textContent = labels[key] || 'Peta';
        document.querySelectorAll('#cwGmDock .mws-gm-opt').forEach(b => {
            b.classList.toggle('is-active', b.dataset.layer === key);
        });
    }

    window.toggleCwGmPanel = function (e) {
        if (e) e.stopPropagation();
        document.getElementById('cwGmDock')?.classList.toggle('is-open');
    };

    window.setCwBasemap = function (key, e) {
        if (e) e.stopPropagation();
        if (!cwMap || !cwBasemaps[key]) return;
        Object.keys(cwBasemaps).forEach(k => {
            if (cwMap.hasLayer(cwBasemaps[k])) cwMap.removeLayer(cwBasemaps[k]);
        });
        cwBasemaps[key].addTo(cwMap);
        cwActiveLayer = key;
        try { localStorage.setItem('cwGisBasemap', key); } catch (ex) {}
        updateCwDockUi(key);
        document.getElementById('cwGmDock')?.classList.remove('is-open');
    };

    window.resetCwGisZoom = function () {
        if (!cwMap) return;
        if (cwBounds && cwBounds.isValid()) {
            cwMap.fitBounds(cwBounds, { padding: [36, 36], maxZoom: 12 });
        } else {
            cwMap.setView([0.5387, 116.4194], 7);
        }
    };

    window.focusCwMapCity = function (city) {
        const sel = document.getElementById('cwMapCity');
        if (sel) sel.value = city || '';
        filterCwGisMap(true);
    };

    window.filterCwGisMap = function (shouldFit) {
        if (!cwMap || !cwMarkerLayer) return;
        const pts = window.CW_GIS_POINTS || [];
        const stF = document.getElementById('cwMapStatus')?.value || 'all';
        const ctF = (document.getElementById('cwMapCity')?.value || '').toLowerCase();
        const qF = (document.getElementById('cwMapSearch')?.value || '').trim().toLowerCase();

        cwMarkerLayer.clearLayers();
        const bounds = [];
        let shown = 0;

        pts.forEach(p => {
            if (stF !== 'all' && p.status !== stF) return;
            if (ctF && String(p.loc || '').toLowerCase() !== ctF) return;
            if (qF) {
                const hay = (p.code + ' ' + p.title + ' ' + p.target + ' ' + p.freq + ' ' + p.loc).toLowerCase();
                if (!hay.includes(qF)) return;
            }
            const col = p.status === 'verified' ? '#10b981' : (p.status === 'draft' ? '#6366f1' : '#f59e0b');
            const m = L.circleMarker([p.lat, p.lng], {
                radius: 7,
                color: '#ffffff',
                weight: 2,
                fillColor: col,
                fillOpacity: 0.92
            });
            m.bindPopup(`
                <div class="mws-popup">
                    <div class="mws-popup-head">
                        <strong class="text-primary font-monospace">${esc(p.code)}</strong>
                        <span class="badge bg-light text-dark border">${esc(p.date)}</span>
                    </div>
                    <div class="mws-popup-meta">${esc(p.loc)}${p.freq ? ' &bull; ' + esc(p.freq) : ''}</div>
                    <div class="mws-popup-item">
                        <div class="fw-bold mb-1">${esc(p.target)}</div>
                        <div class="text-muted mb-1">${esc(p.title)}</div>
                        <a href="report_detail.php?id=${p.id}">Buka Detail Laporan &rarr;</a>
                    </div>
                </div>
            `);
            m.addTo(cwMarkerLayer);
            bounds.push([p.lat, p.lng]);
            shown++;
        });

        const statEl = document.getElementById('cwMapLiveStats');
        if (statEl) statEl.textContent = shown.toLocaleString('id-ID') + ' Titik Ditampilkan';

        cwBounds = bounds.length ? L.latLngBounds(bounds) : null;
        if (shouldFit !== false && cwBounds && cwBounds.isValid()) {
            cwMap.fitBounds(cwBounds, { padding: [36, 36], maxZoom: 12 });
        }
    };

    document.addEventListener('click', function () {
        document.getElementById('cwGmDock')?.classList.remove('is-open');
    });

    document.addEventListener('DOMContentLoaded', function () {
        initCwMap();
        document.querySelectorAll('[data-bs-toggle="tab"][data-bs-target="#cwTabOverview"]').forEach(btn => {
            btn.addEventListener('shown.bs.tab', function () {
                if (cwMap) setTimeout(() => cwMap.invalidateSize(), 80);
            });
        });
    });
})();
</script>
HTML;
    }
}
