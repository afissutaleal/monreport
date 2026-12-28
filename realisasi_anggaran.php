<?php
// realisasi_anggaran.php — Realisasi Anggaran Kegiatan Monitoring (RO 13 - 18, 102 & 103)
require_once __DIR__ . '/includes/auth.php';
requireAuth();
require_once __DIR__ . '/includes/modules/monitoring_year_helper.php';
require_once __DIR__ . '/includes/modules/monitoring_budget_helper.php';
require_once __DIR__ . '/includes/modules/budget_gsheet_sync_helper.php';

$pdo = getDbConnection();
$currentUser = currentUser();
$selectedYear = monGetSelectedYear();
$availableYears = monGetAvailableYears();
$pageTitle = "Realisasi Anggaran Monitoring (TA $selectedYear)";
$pageStyles = ['pages/monitoring.css', 'pages/category-workspaces.css', 'pages/monitoring-workspace.css'];

$successMsg = '';
$errorMsg = '';

// Handle refresh data dari Google Sheets
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'refresh_gsheet_budget') {
    $syncRes = budgetSyncRoFromGoogleSheet($pdo, $selectedYear, DEFAULT_BUDGET_GSHEET_URL);
    if (!empty($syncRes['ok'])) {
        $successMsg = "Data realisasi anggaran berhasil diperbarui dari Google Sheets (" . (int)$syncRes['count'] . " RO disinkronkan).";
    } else {
        $errorMsg = "Gagal menyinkronkan data dari Google Sheets: " . ($syncRes['error'] ?? 'Kesalahan tidak diketahui.');
    }
}

// Handle update RO budget
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'update_ro_budget') {
    $roId = (int)($_POST['ro_id'] ?? 0);
    $newPagu = max(0, (float)($_POST['ro_pagu'] ?? 0));
    $newReal = max(0, (float)($_POST['ro_realisasi'] ?? 0));
    $newSisa = max(0, $newPagu - $newReal);
    $newPct = $newPagu > 0 ? round(($newReal / $newPagu) * 100, 2) : 0.0;
    if ($roId > 0) {
        $stUpd = $pdo->prepare("UPDATE monitoring_budget_ro SET pagu = ?, realisasi = ?, sisa = ?, pct = ? WHERE id = ? AND year = ?");
        $stUpd->execute([$newPagu, $newReal, $newSisa, $newPct, $roId, $selectedYear]);
        $successMsg = "Data realisasi anggaran RO berhasil diperbarui.";
    }
}

$budgetData = monBudgetEnsureAndLoad($pdo, $selectedYear);
$roRows = $budgetData['rows'];
$totalPagu = $budgetData['total_pagu'];
$totalReal = $budgetData['total_real'];
$totalSisa = $budgetData['total_sisa'];
$totalPct = $budgetData['pct'];
$monthlyTotals = $budgetData['monthly_totals'];

$cntMon = count(array_filter($roRows, fn($r) => $r['ro_group'] === 'monitoring'));
$cntSar = count(array_filter($roRows, fn($r) => $r['ro_group'] === 'sarpras'));
$monthShort = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];

require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/nav_header.php';
require_once __DIR__ . '/includes/chatbox.php';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<div class="content-body">
    <div class="container-fluid mws-root" style="--mws-accent: #10B981; --mws-accent-soft: rgba(16,185,129,0.14);">
        <!-- Breadcrumb & Year -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <ol class="breadcrumb mb-1 fs-12">
                    <li class="breadcrumb-item"><a href="index.php?year=<?= (int)$selectedYear ?>" class="text-decoration-none text-muted"><i class="fa-solid fa-house-chimney me-1"></i> Dashboard</a></li>
                    <li class="breadcrumb-item active text-dark fw-bold">Realisasi Anggaran Monitoring (TA <?= (int)$selectedYear ?>)</li>
                </ol>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <?= monRenderYearToolbar($selectedYear, $availableYears) ?>
            </div>
        </div>

        <?php if ($successMsg): ?>
            <div class="alert alert-success alert-dismissible fade show fs-13 py-2.5 mb-3">
                <i class="fa-solid fa-circle-check me-1"></i> <?= htmlspecialchars($successMsg) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if ($errorMsg): ?>
            <div class="alert alert-danger alert-dismissible fade show fs-13 py-2.5 mb-3">
                <i class="fa-solid fa-triangle-exclamation me-1"></i> <?= htmlspecialchars($errorMsg) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- HEADER BAR ALA DASHBOARD ANGGARAN -->
        <div class="mws-card p-3 mb-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                <div>
                    <h4 class="fw-bold mb-0 fs-17" style="color: var(--mr-ink, #0f172a);">
                        Realisasi Anggaran Monitoring TA <?= (int)$selectedYear ?>
                    </h4>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <form method="POST" action="" class="d-inline" onsubmit="var b=document.getElementById('btnRefreshGsheet');if(b){b.disabled=true;b.innerHTML='<i class=\'fa-solid fa-arrows-rotate fa-spin\'></i>';}">
                        <input type="hidden" name="action" value="refresh_gsheet_budget">
                        <button type="submit" id="btnRefreshGsheet" class="btn btn-success btn-sm rounded-pill px-2.5 fw-bold shadow-xs" title="Refresh Data dari Google Sheets" aria-label="Refresh Data">
                            <i class="fa-solid fa-arrows-rotate"></i>
                        </button>
                    </form>
                </div>
            </div>

            <!-- FILTER PILLS -->
            <div class="pt-2 border-top">
                <div class="d-flex flex-nowrap flex-md-wrap align-items-center gap-1.5 overflow-auto pb-1 pb-md-0">
                    <button type="button" class="btn btn-sm rounded-pill px-3 fw-bold mws-btn-accent ro-filter-btn text-nowrap" data-group="all" onclick="filterRoCards('all', this)">
                        Semua RO (<?= count($roRows) ?>)
                    </button>
                    <button type="button" class="btn btn-sm btn-light border rounded-pill px-3 fw-semibold ro-filter-btn text-nowrap" data-group="monitoring" onclick="filterRoCards('monitoring', this)">
                        RO U13–U19 (<?= $cntMon ?>)
                    </button>
                    <button type="button" class="btn btn-sm btn-light border rounded-pill px-3 fw-semibold ro-filter-btn text-nowrap" data-group="sarpras" onclick="filterRoCards('sarpras', this)">
                        GL 078 · 103 (<?= $cntSar ?>)
                    </button>
                </div>
            </div>
        </div>

        <!-- MODE GRAFIK + 4 KPI RINGKAS -->
        <div id="budgetCardsView">
            <?php if (empty($roRows)): ?>
                <div class="mws-card p-5 text-center text-muted">
                    Belum ada data RO Realisasi Anggaran untuk TA <?= (int)$selectedYear ?>.
                </div>
            <?php else: ?>
                <!-- 4 KPI RINGKAS (2x2 di HP, 4 kolom di Desktop) -->
                <div class="row g-2 g-md-3 mb-2 mb-md-3">
                    <div class="col-lg-3 col-6">
                        <div class="mws-card mr-kpi-card p-3 h-100 d-flex flex-column justify-content-between">
                            <div>
                                <div class="mr-kpi-lbl fs-11 text-uppercase fw-bold text-muted mb-1">Total Pagu</div>
                                <div class="mr-kpi-val fs-18 fw-extrabold font-monospace text-primary">Rp <?= number_format($totalPagu, 0, ',', '.') ?></div>
                            </div>
                            <div class="mr-kpi-sub fs-11 text-muted mt-1"><?= count($roRows) ?> RO Terdaftar</div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-6">
                        <div class="mws-card mr-kpi-card p-3 h-100 d-flex flex-column justify-content-between">
                            <div>
                                <div class="mr-kpi-lbl fs-11 text-uppercase fw-bold text-muted mb-1">Dana Terpakai</div>
                                <div class="mr-kpi-val fs-18 fw-extrabold font-monospace text-success">Rp <?= number_format($totalReal, 0, ',', '.') ?></div>
                            </div>
                            <div class="mr-kpi-sub fs-11 text-success mt-1 fw-semibold">Realisasi TA <?= (int)$selectedYear ?></div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-6">
                        <div class="mws-card mr-kpi-card p-3 h-100 d-flex flex-column justify-content-between">
                            <div>
                                <div class="mr-kpi-lbl fs-11 text-uppercase fw-bold text-muted mb-1">Sisa Anggaran</div>
                                <div class="mr-kpi-val fs-18 fw-extrabold font-monospace text-warning">Rp <?= number_format($totalSisa, 0, ',', '.') ?></div>
                            </div>
                            <div class="mr-kpi-sub fs-11 text-muted mt-1">Belum terserap</div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-6">
                        <div class="mws-card mr-kpi-card p-3 h-100 d-flex flex-column justify-content-between">
                            <div>
                                <div class="mr-kpi-lbl fs-11 text-uppercase fw-bold text-muted mb-1">Serapan Total</div>
                                <div class="mr-kpi-val fs-18 fw-extrabold font-monospace" style="color: var(--mr-ink, #0f172a);"><?= number_format($totalPct, 2, ',', '.') ?>%</div>
                            </div>
                            <div class="mws-prog-track mt-2" style="height: 6px;">
                                <div class="mws-prog-fill" style="width: <?= min(100, $totalPct) ?>%; background: #10B981;"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- MOBILE ONLY TAB SWITCHER (agar tidak scroll panjang ke bawah di HP) -->
                <div class="d-flex d-md-none gap-2 mb-2">
                    <button type="button" id="btnMobTabChart" class="btn btn-sm flex-fill rounded-pill fw-bold mws-btn-accent" onclick="setMobileBudgetTab('chart')">
                        <i class="fa-solid fa-chart-bar me-1"></i> Grafik
                    </button>
                    <button type="button" id="btnMobTabTable" class="btn btn-sm flex-fill rounded-pill fw-semibold btn-light border" onclick="setMobileBudgetTab('table')">
                        <i class="fa-solid fa-table me-1"></i> Tabel Bulanan
                    </button>
                </div>

                <!-- GRAFIK SPLIT 3:1: BATANG HORIZONTAL (9 KOLOM) + DIAGRAM PIE (3 KOLOM) -->
                <div id="budgetChartsSection" class="row g-2 g-md-3 mb-2 mb-md-3 align-items-stretch">
                    <div class="col-xl-9">
                        <div class="mws-card p-3 h-100">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                                <div>
                                    <h6 class="fw-bold mb-0 fs-14" style="color: var(--mr-ink, #0f172a);">
                                        <i class="fa-solid fa-chart-bar text-success me-1.5"></i> Persentase Serapan per RO
                                    </h6>
                                </div>
                                <div class="d-flex flex-wrap align-items-center gap-3 fs-11">
                                    <span class="d-inline-flex align-items-center gap-1"><span class="rounded-circle d-inline-block" style="width:8px;height:8px;background:#10B981;"></span> Optimal (&ge;95%)</span>
                                    <span class="d-inline-flex align-items-center gap-1"><span class="rounded-circle d-inline-block" style="width:8px;height:8px;background:#0EA5E9;"></span> Berjalan (75–94%)</span>
                                    <span class="d-inline-flex align-items-center gap-1"><span class="rounded-circle d-inline-block" style="width:8px;height:8px;background:#F59E0B;"></span> Perlu Serapan (&lt;75%)</span>
                                </div>
                            </div>
                            <div id="budgetRoChart" style="min-height: 220px;"></div>
                        </div>
                    </div>
                    <div class="col-xl-3">
                        <div class="mws-card p-3 h-100 d-flex flex-column">
                            <h6 class="fw-bold mb-2 fs-14" style="color: var(--mr-ink, #0f172a);">
                                <i class="fa-solid fa-chart-pie text-primary me-1.5"></i> Proporsi Serapan
                            </h6>
                            <div id="budgetPieChart" class="flex-grow-1 d-flex align-items-center justify-content-center" style="min-height: 220px;"></div>
                        </div>
                    </div>
                </div>

                <!-- TABEL BULANAN (FULL WIDTH DI BAWAH GRAFIK) -->
                <style>
                    .mr-freeze-table { border-collapse: separate; border-spacing: 0; }
                    .mr-freeze-col-1 { position: sticky; left: 0; width: 118px; min-width: 118px; max-width: 118px; z-index: 2; }
                    .mr-freeze-col-2 { position: sticky; left: 118px; width: 430px; min-width: 430px; max-width: 430px; z-index: 2; }
                    .mr-freeze-col-3 { position: sticky; left: 548px; width: 105px; min-width: 105px; max-width: 105px; z-index: 2; box-shadow: 4px 0 8px -2px rgba(15, 23, 42, 0.12); }
                    .mr-freeze-col-12 { position: sticky; left: 0; width: 548px; min-width: 548px; z-index: 2; }
                    .mr-freeze-table thead th.mr-freeze-col-1,
                    .mr-freeze-table thead th.mr-freeze-col-2,
                    .mr-freeze-table thead th.mr-freeze-col-3 { z-index: 4; background: var(--mr-surface-inset, #f8fafc) !important; }
                    .mr-freeze-table tbody td.mr-freeze-col-1,
                    .mr-freeze-table tbody td.mr-freeze-col-2,
                    .mr-freeze-table tbody td.mr-freeze-col-3 { background: var(--mr-surface, #ffffff) !important; }
                    .mr-freeze-table tbody tr.mws-pivot-total td.mr-freeze-col-12,
                    .mr-freeze-table tbody tr.mws-pivot-total td.mr-freeze-col-3 { background: var(--mr-surface-inset, #f8fafc) !important; }
                    .mr-freeze-table tbody tr:hover td.mr-freeze-col-1,
                    .mr-freeze-table tbody tr:hover td.mr-freeze-col-2,
                    .mr-freeze-table tbody tr:hover td.mr-freeze-col-3 { background: var(--mr-surface-inset, #f1f5f9) !important; }
                    @media (max-width: 767.98px) {
                        .mr-freeze-col-2, .mr-freeze-col-3, .mr-freeze-col-12 {
                            position: static; width: auto; max-width: none; box-shadow: none;
                        }
                        .mr-freeze-col-2 { min-width: 210px !important; }
                        .mr-kpi-card { padding: 10px 12px !important; border-radius: 12px !important; }
                        .mr-kpi-lbl { font-size: 9.5px !important; letter-spacing: 0.02em; }
                        .mr-kpi-val { font-size: 13px !important; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
                        .mr-kpi-sub { font-size: 10px !important; }
                        .mr-mobile-hidden { display: none !important; }
                    }
                </style>
                <div id="budgetTableView" class="mr-mobile-hidden">
                    <div class="mws-card overflow-hidden">
                        <div class="mws-card-head d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="mws-card-title mb-0">Rekapitulasi Realisasi Anggaran Kegiatan Monitoring per Bulan (TA <?= (int)$selectedYear ?>)</h6>
                            </div>
                        </div>
                        <div class="table-responsive">
                                <table class="table table-bordered table-hover table-sm mws-pivot-table mr-freeze-table align-middle mb-0" style="font-size: 11px;">
                                    <thead>
                                        <tr>
                                            <th class="ps-2 ps-md-3 mr-freeze-col-1">RO</th>
                                            <th class="mr-freeze-col-2">Uraian</th>
                                            <th class="text-end mr-freeze-col-3">PAGU</th>
                                            <?php foreach ($monthShort as $ms): ?>
                                                <th class="text-end"><?= $ms ?></th>
                                            <?php endforeach; ?>
                                            <th class="text-end">Realisasi</th>
                                            <th class="text-end">Sisa</th>
                                            <th class="text-end pe-3">%</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($roRows as $ro): ?>
                                            <tr class="ro-table-row" data-group="<?= htmlspecialchars($ro['ro_group']) ?>">
                                                <td class="ps-2 ps-md-3 fw-bold text-nowrap text-primary font-monospace mr-freeze-col-1"><?= htmlspecialchars($ro['ro_code']) ?></td>
                                                <td class="mr-freeze-col-2" style="white-space: normal;">
                                                    <div style="line-height: 1.35;">
                                                        <?= htmlspecialchars($ro['uraian']) ?>
                                                    </div>
                                                </td>
                                                <td class="text-end font-monospace fw-bold text-nowrap mr-freeze-col-3"><?= number_format((float)$ro['pagu'], 0, ',', '.') ?></td>
                                                <?php for ($i = 0; $i < 12; $i++):
                                                    $mv = (float)($ro['months'][$i] ?? 0);
                                                ?>
                                                    <td class="text-end font-monospace text-nowrap <?= $mv > 0 ? '' : 'opacity-25' ?>">
                                                        <?= $mv > 0 ? number_format($mv, 0, ',', '.') : '0' ?>
                                                    </td>
                                                <?php endfor; ?>
                                                <td class="text-end font-monospace fw-bold text-success text-nowrap"><?= number_format((float)$ro['realisasi'], 0, ',', '.') ?></td>
                                                <td class="text-end font-monospace text-warning text-nowrap"><?= number_format((float)$ro['sisa'], 0, ',', '.') ?></td>
                                                <td class="text-end pe-3 font-monospace fw-bold text-nowrap"><?= number_format((float)$ro['pct'], 2, ',', '.') ?>%</td>
                                            </tr>
                                        <?php endforeach; ?>
                                        <tr class="mws-pivot-total fw-bold">
                                            <td class="ps-3 mr-freeze-col-12" colspan="2">Total Anggaran Kegiatan Monitoring</td>
                                            <td class="text-end font-monospace text-nowrap mr-freeze-col-3"><?= number_format($totalPagu, 0, ',', '.') ?></td>
                                            <?php for ($i = 0; $i < 12; $i++): ?>
                                                <td class="text-end font-monospace text-nowrap"><?= number_format($monthlyTotals[$i], 0, ',', '.') ?></td>
                                            <?php endfor; ?>
                                            <td class="text-end font-monospace text-success text-nowrap"><?= number_format($totalReal, 0, ',', '.') ?></td>
                                            <td class="text-end font-monospace text-warning text-nowrap"><?= number_format($totalSisa, 0, ',', '.') ?></td>
                                            <td class="text-end pe-3 font-monospace text-nowrap"><?= number_format($totalPct, 2, ',', '.') ?>%</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- MODAL DETAIL RO -->
<div class="modal fade" id="modalDetailRo" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header border-bottom">
                <div>
                    <span class="badge rounded-pill bg-primary-subtle text-primary font-monospace fw-bold px-2.5 py-1 mb-1" id="detailRoCode"></span>
                    <h6 class="modal-title fw-bold fs-14 mb-0" id="detailRoUraian"></h6>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-2 mb-3">
                    <div class="col-4">
                        <div class="p-2.5 rounded-3 border bg-light">
                            <div class="fs-11 text-muted">Pagu</div>
                            <div class="font-monospace fw-bold fs-13 text-primary" id="detailRoPagu"></div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-2.5 rounded-3 border bg-light">
                            <div class="fs-11 text-muted">Realisasi</div>
                            <div class="font-monospace fw-bold fs-13 text-success" id="detailRoReal"></div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-2.5 rounded-3 border bg-light">
                            <div class="fs-11 text-muted">Sisa (<span id="detailRoPct"></span>)</div>
                            <div class="font-monospace fw-bold fs-13 text-warning" id="detailRoSisa"></div>
                        </div>
                    </div>
                </div>
                <div class="fw-bold fs-12 mb-2 text-primary">Rincian Sub-Komponen Belanja</div>
                <div id="detailRoSubs" class="d-flex flex-column gap-1.5" style="max-height: 240px; overflow-y: auto;"></div>
            </div>
            <div class="modal-footer border-top justify-content-between">
                <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold" id="btnDetailEditRo">
                    <i class="fa-solid fa-pen-to-square me-1"></i> Edit Pagu / Realisasi
                </button>
                <button type="button" class="btn btn-light btn-sm rounded-pill px-3" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL EDIT RO -->
<div class="modal fade" id="modalEditRo" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <form action="" method="POST">
                <input type="hidden" name="action" value="update_ro_budget">
                <input type="hidden" name="ro_id" id="editRoId" value="0">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold fs-15"><i class="fa-solid fa-wallet text-success me-2"></i>Update Anggaran <span id="editRoCode"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold fs-12.5">Pagu (Rp)</label>
                        <input type="number" step="1" min="0" name="ro_pagu" id="editRoPagu" class="form-control" required>
                    </div>
                    <div class="mb-0">
                        <label class="form-label fw-semibold fs-12.5">Realisasi (Rp)</label>
                        <input type="number" step="1" min="0" name="ro_realisasi" id="editRoReal" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-light btn-sm px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success btn-sm px-4 fw-bold"><i class="fa-solid fa-save me-1"></i> Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
const ALL_RO_DATA = <?= json_encode(array_map(function($r) {
    return [
        'id' => (int)$r['id'],
        'ro_code' => $r['ro_code'],
        'ro_group' => $r['ro_group'],
        'uraian' => $r['uraian'],
        'pagu' => (float)$r['pagu'],
        'realisasi' => (float)$r['realisasi'],
        'sisa' => (float)$r['sisa'],
        'pct' => (float)$r['pct'],
        'subs' => $r['subs'] ?? [],
    ];
}, $roRows), JSON_UNESCAPED_UNICODE) ?>;

let budgetChartInstance = null;
let budgetPieInstance = null;
let currentFilteredRo = ALL_RO_DATA.slice();

function formatRp(num) {
    return 'Rp ' + Math.round(num || 0).toLocaleString('id-ID');
}

function escapeHtml(str) {
    return String(str || '').replace(/[&<>"']/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s]));
}

function renderBudgetChart(rows) {
    const el = document.getElementById('budgetRoChart');
    if (!el || typeof ApexCharts === 'undefined') return;
    currentFilteredRo = rows;

    const categories = rows.map(r => r.ro_code);
    const seriesData = rows.map(r => Math.min(100, Number(r.pct || 0)));
    const colors = rows.map(r => {
        const p = Number(r.pct || 0);
        return p >= 95 ? '#10B981' : (p >= 75 ? '#0EA5E9' : '#F59E0B');
    });
    const isMobile = window.innerWidth < 768;
    const chartHeight = Math.max(190, rows.length * (isMobile ? 24 : 22) + 36);

    const options = {
        series: [{ name: 'Serapan', data: seriesData }],
        chart: {
            type: 'bar',
            height: chartHeight,
            toolbar: { show: false },
            fontFamily: 'inherit',
            events: {
                dataPointSelection: function(event, chartContext, config) {
                    const row = currentFilteredRo[config.dataPointIndex];
                    if (row) openRoDetailModal(row);
                }
            }
        },
        plotOptions: {
            bar: {
                horizontal: true,
                distributed: true,
                borderRadius: 3,
                barHeight: '64%',
                dataLabels: { position: 'top' }
            }
        },
        colors: colors,
        legend: { show: false },
        dataLabels: {
            enabled: true,
            textAnchor: 'start',
            offsetX: isMobile ? 4 : 8,
            style: { fontSize: isMobile ? '10px' : '10.5px', fontWeight: 700, colors: ['#475569'] },
            formatter: function(val, opt) {
                const r = currentFilteredRo[opt.dataPointIndex];
                if (!r) return val + '%';
                const pctStr = Number(r.pct).toFixed(1).replace('.', ',') + '%';
                return isMobile ? pctStr : pctStr + ' (' + formatRp(r.realisasi) + ')';
            }
        },
        xaxis: {
            categories: categories,
            max: isMobile ? 118 : 125,
            labels: {
                formatter: v => v <= 100 ? v + '%' : '',
                style: { fontSize: '10.5px' }
            }
        },
        yaxis: {
            labels: {
                maxWidth: isMobile ? 96 : 160,
                style: { fontSize: isMobile ? '10px' : '11px', fontWeight: 700 }
            }
        },
        grid: {
            borderColor: 'rgba(148, 163, 184, 0.18)',
            padding: { top: -10, bottom: -6 },
            xaxis: { lines: { show: true } },
            yaxis: { lines: { show: false } }
        },
        tooltip: {
            custom: function({ dataPointIndex }) {
                const r = currentFilteredRo[dataPointIndex];
                if (!r) return '';
                return '<div class="p-2.5 fs-12" style="max-width:300px;white-space:normal;">' +
                    '<div class="fw-bold text-primary mb-1">' + escapeHtml(r.ro_code) + '</div>' +
                    '<div class="text-muted fs-11 mb-2">' + escapeHtml(r.uraian) + '</div>' +
                    '<div>Pagu: <strong class="font-monospace">' + formatRp(r.pagu) + '</strong></div>' +
                    '<div>Realisasi: <strong class="font-monospace text-success">' + formatRp(r.realisasi) + ' (' + Number(r.pct).toFixed(2).replace('.', ',') + '%)</strong></div>' +
                    '<div>Sisa: <strong class="font-monospace text-warning">' + formatRp(r.sisa) + '</strong></div>' +
                    '<div class="fs-10 text-muted mt-1">Klik batang untuk rincian sub-komponen</div>' +
                    '</div>';
            }
        }
    };

    if (budgetChartInstance) {
        budgetChartInstance.destroy();
    }
    budgetChartInstance = new ApexCharts(el, options);
    budgetChartInstance.render();
    renderBudgetPieChart(rows);
}

function renderBudgetPieChart(rows) {
    const pieEl = document.getElementById('budgetPieChart');
    if (!pieEl || typeof ApexCharts === 'undefined') return;

    let monReal = 0, sarReal = 0, totalSisa = 0;
    rows.forEach(r => {
        if (r.ro_group === 'monitoring') monReal += Number(r.realisasi || 0);
        else if (r.ro_group === 'sarpras') sarReal += Number(r.realisasi || 0);
        totalSisa += Math.max(0, Number(r.sisa || 0));
    });

    const labels = [];
    const series = [];
    const colors = [];
    if (monReal > 0) {
        labels.push('Monitoring (U13–U19)');
        series.push(Math.round(monReal));
        colors.push('#0EA5E9');
    }
    if (sarReal > 0) {
        labels.push('Sarpras (GL 078 · 103)');
        series.push(Math.round(sarReal));
        colors.push('#10B981');
    }
    if (totalSisa > 0) {
        labels.push('Sisa Pagu');
        series.push(Math.round(totalSisa));
        colors.push('#F59E0B');
    }

    const pieOptions = {
        series: series,
        labels: labels,
        colors: colors,
        chart: {
            type: 'pie',
            height: 270,
            fontFamily: 'inherit'
        },
        legend: {
            position: 'bottom',
            fontSize: '11px'
        },
        dataLabels: {
            enabled: true,
            style: { fontSize: '10.5px', fontWeight: 700 },
            formatter: val => val.toFixed(1).replace('.', ',') + '%'
        },
        tooltip: {
            y: {
                formatter: val => formatRp(val)
            }
        }
    };

    if (budgetPieInstance) {
        budgetPieInstance.destroy();
    }
    budgetPieInstance = new ApexCharts(pieEl, pieOptions);
    budgetPieInstance.render();
}

function openRoDetailModal(row) {
    document.getElementById('detailRoCode').textContent = row.ro_code;
    document.getElementById('detailRoUraian').textContent = row.uraian;
    document.getElementById('detailRoPagu').textContent = formatRp(row.pagu);
    document.getElementById('detailRoReal').textContent = formatRp(row.realisasi);
    document.getElementById('detailRoSisa').textContent = formatRp(row.sisa);
    document.getElementById('detailRoPct').textContent = Number(row.pct).toFixed(2).replace('.', ',') + '%';

    const subsEl = document.getElementById('detailRoSubs');
    if (row.subs && row.subs.length > 0) {
        subsEl.innerHTML = row.subs.map(sub => {
            const sp = Number(sub.pagu || 0);
            const sr = Number(sub.realisasi || 0);
            const sPct = sp > 0 ? ((sr / sp) * 100).toFixed(1).replace('.', ',') : '0';
            return '<div class="p-2 rounded-2 border d-flex justify-content-between align-items-center gap-2 fs-12">' +
                '<span class="fw-semibold">' + escapeHtml(sub.nama) + '</span>' +
                '<span class="font-monospace text-nowrap"><strong class="text-success">' + formatRp(sr) + '</strong> <span class="text-muted">/ ' + formatRp(sp) + ' (' + sPct + '%)</span></span>' +
                '</div>';
        }).join('');
    } else {
        subsEl.innerHTML = '<div class="text-muted fs-12">Tidak ada sub-komponen.</div>';
    }

    const editBtn = document.getElementById('btnDetailEditRo');
    if (editBtn) {
        editBtn.classList.remove('d-none');
        editBtn.onclick = function() {
            const dEl = document.getElementById('modalDetailRo');
            if (dEl && typeof bootstrap !== 'undefined') {
                bootstrap.Modal.getOrCreateInstance(dEl).hide();
            }
            openEditRoModal(row.id, row.ro_code, row.pagu, row.realisasi);
        };
    }

    const mEl = document.getElementById('modalDetailRo');
    if (mEl && typeof bootstrap !== 'undefined') {
        bootstrap.Modal.getOrCreateInstance(mEl).show();
    }
}

function setMobileBudgetTab(tab) {
    const charts = document.getElementById('budgetChartsSection');
    const tbl = document.getElementById('budgetTableView');
    const bC = document.getElementById('btnMobTabChart');
    const bT = document.getElementById('btnMobTabTable');
    if (tab === 'table') {
        charts?.classList.add('mr-mobile-hidden');
        tbl?.classList.remove('mr-mobile-hidden');
        bC?.classList.remove('mws-btn-accent', 'fw-bold');
        bC?.classList.add('btn-light', 'border', 'fw-semibold');
        bT?.classList.remove('btn-light', 'border', 'fw-semibold');
        bT?.classList.add('mws-btn-accent', 'fw-bold');
    } else {
        tbl?.classList.add('mr-mobile-hidden');
        charts?.classList.remove('mr-mobile-hidden');
        bT?.classList.remove('mws-btn-accent', 'fw-bold');
        bT?.classList.add('btn-light', 'border', 'fw-semibold');
        bC?.classList.remove('btn-light', 'border', 'fw-semibold');
        bC?.classList.add('mws-btn-accent', 'fw-bold');
        setTimeout(() => renderBudgetChart(currentFilteredRo), 50);
    }
}

function filterRoCards(group, btn) {
    document.querySelectorAll('.ro-filter-btn').forEach(b => {
        b.classList.remove('mws-btn-accent', 'fw-bold');
        b.classList.add('btn-light', 'border', 'fw-semibold');
    });
    if (btn) {
        btn.classList.remove('btn-light', 'border', 'fw-semibold');
        btn.classList.add('mws-btn-accent', 'fw-bold');
    }
    const filtered = (group === 'all') ? ALL_RO_DATA : ALL_RO_DATA.filter(r => r.ro_group === group);
    renderBudgetChart(filtered);
    document.querySelectorAll('.ro-table-row').forEach(tr => {
        tr.style.display = (group === 'all' || tr.dataset.group === group) ? '' : 'none';
    });
}

function openEditRoModal(id, code, pagu, real) {
    document.getElementById('editRoId').value = id;
    document.getElementById('editRoCode').textContent = code;
    document.getElementById('editRoPagu').value = Math.round(pagu);
    document.getElementById('editRoReal').value = Math.round(real);
    const mEl = document.getElementById('modalEditRo');
    if (mEl && typeof bootstrap !== 'undefined') {
        bootstrap.Modal.getOrCreateInstance(mEl).show();
    }
}

document.addEventListener('DOMContentLoaded', function() {
    renderBudgetChart(ALL_RO_DATA);
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
