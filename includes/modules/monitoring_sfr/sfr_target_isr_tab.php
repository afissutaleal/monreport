<?php
// includes/modules/monitoring_sfr/sfr_target_isr_tab.php
// Tab Target ISR Termonitor pada halaman Monitoring Spektrum Frekuensi Radio (SFR)

$isrTotal      = (int)($targetIsrStats['total'] ?? 0);
$isrTarget60   = (int)($targetIsrStats['target_60'] ?? ceil($isrTotal * 0.6));
$isrV          = (int)($targetIsrStats['termonitor'] ?? 0);
$isrX          = (int)($targetIsrStats['belum'] ?? 0);
$isrPct        = (float)($targetIsrStats['pct'] ?? 0.0);
$isrPctVsTgt60 = (float)($targetIsrStats['pct_vs_target60'] ?? ($isrTarget60 > 0 ? round(($isrV / $isrTarget60) * 100, 1) : 0.0));
$isrAchieved60 = ($isrTarget60 > 0 && $isrV >= $isrTarget60);
$isrCities     = $targetIsrStats['by_city'] ?? [];
$isrDinas      = $targetIsrStats['by_dinas'] ?? [];
$isrUpdated    = !empty($targetIsrStats['updated_at']) ? date('d M Y H:i', strtotime($targetIsrStats['updated_at'])) : 'Data terbaru';
?>
<div class="tab-pane fade <?= ($activeTab === 'target-isr') ? 'show active' : '' ?>" id="tab-target-isr" role="tabpanel">
    <style>
        .sfr-tisr-panel {
            background: var(--mr-surface, #ffffff);
            border: 1px solid var(--mr-border, #E2E8F0);
            border-radius: 16px;
        }
        .sfr-tisr-kpi {
            background: var(--mr-surface, #ffffff);
            border: 1px solid var(--mr-border, #E2E8F0);
            border-radius: 14px;
            padding: 14px 16px;
            height: 100%;
            transition: transform .15s ease, border-color .15s ease, box-shadow .15s ease;
        }
        .sfr-tisr-kpi.is-clickable {
            cursor: pointer;
        }
        .sfr-tisr-kpi.is-clickable:hover {
            transform: translateY(-2px);
            border-color: #2563EB;
            box-shadow: 0 8px 20px rgba(37, 99, 235, 0.08);
        }
        .sfr-tisr-chip {
            display: flex;
            flex-direction: column;
            gap: 6px;
            padding: 10px 12px;
            border-radius: 12px;
            border: 1px solid var(--mr-border, #E2E8F0);
            background: var(--mr-surface-inset, #F8FAFC);
            color: var(--mr-ink, #0F172A);
            cursor: pointer;
            transition: all .15s ease;
            text-align: left;
            width: 100%;
        }
        .sfr-tisr-chip:hover {
            border-color: #2563EB;
            background: rgba(37, 99, 235, 0.06);
        }
        .sfr-tisr-chip.active {
            border-color: #1D4ED8;
            background: rgba(29, 78, 216, 0.12);
            box-shadow: 0 0 0 2px rgba(29, 78, 216, 0.22);
        }
        .sfr-tisr-title {
            color: var(--mr-ink, #0F172A);
        }
        .sfr-tisr-val {
            color: var(--mr-ink, #0F172A);
        }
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
        .sfr-status-seg .btn.active {
            background: #1D4ED8 !important;
            color: #FFFFFF !important;
            border-color: #1D4ED8 !important;
        }
        .sfr-tisr-select {
            height: 32px;
            padding-top: 4px;
            padding-bottom: 4px;
            padding-right: 2rem !important;
            line-height: 1.3;
            background-position: right 0.6rem center !important;
        }
        body[data-theme-version="dark"] .sfr-tisr-panel,
        body[data-theme-version="dark"] .sfr-tisr-kpi {
            background: var(--mr-surface, #13151B);
            border-color: var(--mr-border, #262A36);
            color: var(--mr-ink, #F1F5F9);
        }
        body[data-theme-version="dark"] .sfr-tisr-chip {
            background: var(--mr-surface-inset, #1A1D26);
            border-color: var(--mr-border, #262A36);
            color: var(--mr-ink, #F1F5F9);
        }
        body[data-theme-version="dark"] .sfr-tisr-chip:hover {
            background: rgba(59, 130, 246, 0.14);
            border-color: #3B82F6;
        }
        body[data-theme-version="dark"] .sfr-tisr-chip.active {
            background: rgba(37, 99, 235, 0.22);
            border-color: #60A5FA;
        }
        body[data-theme-version="dark"] .sfr-tisr-title,
        body[data-theme-version="dark"] .sfr-tisr-val,
        body[data-theme-version="dark"] .sfr-tisr-chip .sfr-tisr-chip-name {
            color: #F1F5F9 !important;
        }
        body[data-theme-version="dark"] .sfr-status-pill.is-v {
            background: rgba(16, 185, 129, 0.20);
            color: #34D399;
        }
        body[data-theme-version="dark"] .sfr-status-pill.is-x {
            background: rgba(239, 68, 68, 0.20);
            color: #F87171;
        }
        body[data-theme-version="dark"] #btnExportTargetIsrCsv {
            background: #1A1D26 !important;
            color: #E2E8F0 !important;
            border-color: #2D3342 !important;
        }
        body[data-theme-version="dark"] .sfr-tisr-table thead th {
            background: #1A1D26 !important;
            color: #94A3B8 !important;
            border-color: #262A36 !important;
        }
        body[data-theme-version="dark"] .sfr-tisr-table tbody td {
            color: #E2E8F0 !important;
            border-color: #262A36 !important;
        }
        body[data-theme-version="dark"] #tisrTableBody tr:hover td {
            background: rgba(255, 255, 255, 0.03) !important;
        }
    </style>

    <!-- HEADER BAR TAB TARGET ISR -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <div>
            <h5 class="fw-bold mb-0 sfr-tisr-title">Daftar Target ISR Termonitor (Frekuensi Radio Berizin)</h5>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <button type="button" id="btnExportTargetIsrCsv" onclick="exportTargetIsrCsv()" class="btn btn-light border btn-sm rounded-pill px-3 fw-semibold">
                <i class="fa-solid fa-file-csv text-success me-1"></i> Ekspor CSV
            </button>
            <button type="button" class="btn btn-primary btn-sm rounded-pill px-3.5 fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#modalUploadTargetIsr">
                <i class="fa-solid fa-cloud-arrow-up me-1"></i> Update Target ISR
            </button>
        </div>
    </div>

    <!-- KPI SUMMARY ROW -->
    <div class="row g-3 mb-3">
        <div class="col-xl-3 col-sm-6">
            <div class="sfr-tisr-kpi is-clickable" onclick="setTargetIsrStatusFilter('all')">
                <div class="d-flex justify-content-between align-items-start mb-1">
                    <span class="fs-11.5 fw-bold text-uppercase text-muted">Target 60% (ND 2026)</span>
                    <span class="badge rounded-pill bg-primary-subtle text-primary fs-10.5">60% &times; <?= number_format($isrTotal) ?></span>
                </div>
                <div class="fs-24 fw-bold font-monospace mb-1 text-primary"><?= number_format($isrTarget60) ?></div>
                <div class="fs-11.5 text-muted">Dari total <strong><?= number_format($isrTotal) ?> ISR</strong> pada file target</div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="sfr-tisr-kpi is-clickable" onclick="setTargetIsrStatusFilter('v')">
                <div class="d-flex justify-content-between align-items-start mb-1">
                    <span class="fs-11.5 fw-bold text-uppercase text-success">Termonitor (v)</span>
                    <span class="badge rounded-pill <?= $isrAchieved60 ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning' ?> fs-10.5"><?= $isrPctVsTgt60 ?>% Target</span>
                </div>
                <div class="fs-24 fw-bold font-monospace text-success mb-1.5"><?= number_format($isrV) ?> <span class="fs-12 fw-semibold text-muted">(<?= $isrPct ?>% total)</span></div>
                <div class="progress" style="height: 6px; border-radius: 99px; background: rgba(16,185,129,0.14);">
                    <div class="progress-bar bg-success" style="width: <?= min(100, $isrPctVsTgt60) ?>%; border-radius: 99px;"></div>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="sfr-tisr-kpi is-clickable" onclick="setTargetIsrStatusFilter('x')">
                <div class="d-flex justify-content-between align-items-start mb-1">
                    <span class="fs-11.5 fw-bold text-uppercase text-danger">Belum Termonitor (x)</span>
                    <span class="badge rounded-pill bg-danger-subtle text-danger fs-10.5"><?= $isrTotal > 0 ? round(($isrX / $isrTotal) * 100, 1) : 0 ?>%</span>
                </div>
                <div class="fs-24 fw-bold font-monospace text-danger mb-1"><?= number_format($isrX) ?></div>
                <div class="fs-11.5 text-danger fw-semibold"><i class="fa-solid fa-filter me-1"></i> Klik untuk fokus target prioritas</div>
            </div>
        </div>
        <div class="col-xl-3 col-sm-6">
            <div class="sfr-tisr-kpi">
                <div class="d-flex justify-content-between align-items-start mb-1">
                    <span class="fs-11.5 fw-bold text-uppercase text-muted">Status Target 60%</span>
                    <span class="badge rounded-pill <?= $isrAchieved60 ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning' ?> fs-10.5"><?= count($isrCities) ?> Wilayah</span>
                </div>
                <?php
                $citiesAch60 = count(array_filter($isrCities, fn($c) => !empty($c['achieved_60'])));
                ?>
                <div class="fs-24 fw-bold font-monospace mb-1 <?= $citiesAch60 >= count($isrCities) && count($isrCities) > 0 ? 'text-success' : 'text-primary' ?>"><?= $citiesAch60 ?> / <?= count($isrCities) ?> <span class="fs-13 fw-semibold text-muted">Tercapai</span></div>
                <div class="fs-11.5 text-muted">Cakupan <?= count($isrDinas) ?> dinas &bull; Memenuhi &ge;60% ISR</div>
            </div>
        </div>
    </div>

    <!-- INTERACTIVE BREAKDOWN PER KAB/KOTA & PER DINAS -->
    <div class="row g-3 mb-3">
        <div class="col-lg-8">
            <div class="sfr-tisr-panel p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-2.5">
                    <h6 class="fw-bold fs-13 mb-0"><i class="fa-solid fa-map-pin text-primary me-1.5"></i> Capaian per Kab/Kota <span class="text-muted fw-normal fs-11">(Target minimal 60% dari total ISR &bull; klik wilayah untuk filter)</span></h6>
                    <button type="button" class="btn btn-xs btn-link text-decoration-none p-0 fs-11.5 fw-semibold" onclick="setTargetIsrCityChip('')">Semua Wilayah</button>
                </div>
                <div class="row g-2">
                    <?php foreach ($isrCities as $cName => $cd):
                        $cTgt60 = (int)($cd['target_60'] ?? ceil($cd['total'] * 0.6));
                        $cAch60 = !empty($cd['achieved_60']) || ($cTgt60 > 0 && $cd['v'] >= $cTgt60);
                        $cKurang = max(0, $cTgt60 - (int)$cd['v']);
                    ?>
                        <div class="col-md-4 col-sm-6">
                            <button type="button" class="sfr-tisr-chip tisr-city-chip" data-city="<?= htmlspecialchars($cName) ?>" onclick="setTargetIsrCityChip('<?= htmlspecialchars($cName, ENT_QUOTES) ?>')">
                                <div class="d-flex justify-content-between align-items-center gap-1 w-100">
                                    <span class="fw-bold fs-11.5 text-truncate sfr-tisr-chip-name" title="<?= htmlspecialchars($cName) ?>"><?= htmlspecialchars($cName) ?></span>
                                    <?php if ($cAch60): ?>
                                        <span class="badge bg-success-subtle text-success rounded-pill fs-10 px-1.5">&ge;60% OK</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger-subtle text-danger rounded-pill fs-10 px-1.5">-<?= $cKurang ?> lagi</span>
                                    <?php endif; ?>
                                </div>
                                <div class="d-flex justify-content-between align-items-center w-100 fs-10.5 text-muted font-monospace">
                                    <span><?= number_format($cd['v']) ?> / <?= number_format($cd['total']) ?> (Tgt <?= number_format($cTgt60) ?>)</span>
                                    <span class="fw-bold <?= $cAch60 ? 'text-success' : 'text-danger' ?>"><?= $cd['pct'] ?>%</span>
                                </div>
                                <div class="progress w-100" style="height: 4px; border-radius: 99px;">
                                    <div class="progress-bar <?= $cAch60 ? 'bg-success' : 'bg-warning' ?>" style="width: <?= min(100, $cd['pct']) ?>%;"></div>
                                </div>
                            </button>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="sfr-tisr-panel p-3 h-100">
                <div class="d-flex justify-content-between align-items-center mb-2.5">
                    <h6 class="fw-bold fs-13 mb-0"><i class="fa-solid fa-layer-group text-primary me-1.5"></i> Sebaran per Dinas</h6>
                    <button type="button" class="btn btn-xs btn-link text-decoration-none p-0 fs-11.5 fw-semibold" onclick="setTargetIsrDinasChip('')">Semua</button>
                </div>
                <div class="d-flex flex-column gap-2">
                    <?php foreach ($isrDinas as $dName => $dd): ?>
                        <button type="button" class="sfr-tisr-chip tisr-dinas-chip" data-dinas="<?= htmlspecialchars($dName) ?>" onclick="setTargetIsrDinasChip('<?= htmlspecialchars($dName, ENT_QUOTES) ?>')">
                            <div class="d-flex justify-content-between align-items-center w-100">
                                <span class="fw-bold fs-12 sfr-tisr-chip-name"><?= htmlspecialchars($dName) ?></span>
                                <span class="font-monospace fs-11.5 fw-bold text-primary"><?= number_format($dd['v']) ?>/<?= number_format($dd['total']) ?></span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center w-100 gap-2">
                                <div class="progress flex-grow-1" style="height: 5px; border-radius: 99px;">
                                    <div class="progress-bar bg-success" style="width: <?= min(100, $dd['pct']) ?>%;"></div>
                                </div>
                                <span class="fs-10.5 font-monospace <?= $dd['x'] > 0 ? 'text-danger fw-bold' : 'text-success fw-bold' ?>"><?= $dd['x'] > 0 ? $dd['x'] . ' x' : 'Lengkap' ?></span>
                            </div>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- FILTER BAR + DATA TABLE -->
    <div class="sfr-tisr-panel p-3">
        <div class="row g-2 align-items-center mb-3">
            <div class="col-lg-3 col-md-6">
                <div class="input-group input-group-sm sfr-search-group">
                    <span class="input-group-text"><i class="fa-solid fa-magnifying-glass fs-11"></i></span>
                    <input type="text" id="tisrSearchInput" class="form-control" placeholder="Cari Client / Frekuensi (MHz)..." oninput="filterTargetIsrTable(true)">
                </div>
            </div>
            <div class="col-lg-2 col-md-6">
                <select id="tisrFilterCity" class="form-select form-select-sm no-bootstrap-select sfr-select" onchange="filterTargetIsrTable(true)">
                    <option value="">Semua Kab/Kota</option>
                    <?php foreach (array_keys($isrCities) as $cName): ?>
                        <option value="<?= htmlspecialchars($cName) ?>"><?= htmlspecialchars($cName) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-lg-2 col-md-6">
                <select id="tisrFilterDinas" class="form-select form-select-sm no-bootstrap-select sfr-select" onchange="filterTargetIsrTable(true)">
                    <option value="">Semua Dinas</option>
                    <?php foreach (array_keys($isrDinas) as $dName): ?>
                        <option value="<?= htmlspecialchars($dName) ?>"><?= htmlspecialchars($dName) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-lg-3 col-md-6">
                <div class="btn-group btn-group-sm w-100 sfr-status-seg" role="group">
                    <button type="button" class="btn btn-outline-secondary active" data-tisr-status="all" onclick="setTargetIsrStatusFilter('all')">Semua</button>
                    <button type="button" class="btn btn-outline-secondary" data-tisr-status="v" onclick="setTargetIsrStatusFilter('v')">Termonitor (v)</button>
                    <button type="button" class="btn btn-outline-secondary" data-tisr-status="x" onclick="setTargetIsrStatusFilter('x')">Belum (x)</button>
                </div>
            </div>
            <div class="col-lg-2 col-md-12 d-flex align-items-center gap-2 justify-content-lg-end">
                <select id="tisrPageSize" class="form-select form-select-sm no-bootstrap-select sfr-select" style="width: 82px;" onchange="filterTargetIsrTable(true)">
                    <option value="25" selected>25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                </select>
                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="resetTargetIsrFilters()" title="Reset Filter">
                    <i class="fa-solid fa-rotate-left"></i>
                </button>
            </div>
        </div>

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
                <tbody id="tisrTableBody">
                    <!-- Populated smoothly via monitoring-sfr.js -->
                </tbody>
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
