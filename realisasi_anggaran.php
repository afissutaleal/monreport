<?php
// realisasi_anggaran.php — Realisasi Anggaran Kegiatan Monitoring (RO 13 - 18, 102 & 103)
require_once __DIR__ . '/includes/auth.php';
requireAuth();
require_once __DIR__ . '/includes/modules/monitoring_year_helper.php';
require_once __DIR__ . '/includes/modules/monitoring_budget_helper.php';

$pdo = getDbConnection();
$currentUser = currentUser();
$selectedYear = monGetSelectedYear();
$availableYears = monGetAvailableYears();
$pageTitle = "Realisasi Anggaran Kegiatan Monitoring (TA $selectedYear)";
$pageStyles = ['pages/monitoring.css', 'pages/category-workspaces.css', 'pages/monitoring-workspace.css'];

$successMsg = '';
$errorMsg = '';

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
                    <li class="breadcrumb-item active text-dark fw-bold">Realisasi Anggaran Kegiatan Monitoring (TA <?= (int)$selectedYear ?>)</li>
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

        <!-- HEADER BAR ALA DASHBOARD ANGGARAN -->
        <div class="mws-card p-3 mb-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                <div>
                    <h4 class="fw-bold mb-1 fs-17" style="color: var(--mr-ink, #0f172a);">
                        Realisasi Anggaran Kegiatan Monitoring TA <?= (int)$selectedYear ?>
                    </h4>
                    <div class="d-flex flex-wrap align-items-center gap-2 fs-11.5">
                        <span class="badge rounded-pill bg-success-subtle text-success px-2.5 py-1 fw-bold">RO U13 – U19 &bull; GL 078 Poin 103</span>
                        <span class="text-muted">Khusus kegiatan pemantauan, pengukuran, penertiban &amp; sarpras pengawasan</span>
                    </div>
                </div>
                <div class="mws-seg-group" role="group">
                    <button type="button" class="mws-seg-btn is-active" id="btnViewCards" onclick="setBudgetView('cards')">
                        <i class="fa-solid fa-grip me-1"></i> Mode Kartu
                    </button>
                    <button type="button" class="mws-seg-btn" id="btnViewTable" onclick="setBudgetView('table')">
                        <i class="fa-solid fa-table me-1"></i> Tabel Bulanan (Jan–Des)
                    </button>
                </div>
            </div>

            <!-- FILTER PILLS + SUMMARY BADGES -->
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top">
                <div class="d-flex flex-wrap align-items-center gap-1.5">
                    <button type="button" class="btn btn-sm rounded-pill px-3 fw-bold mws-btn-accent ro-filter-btn" data-group="all" onclick="filterRoCards('all', this)">
                        Semua RO (<?= count($roRows) ?>)
                    </button>
                    <button type="button" class="btn btn-sm btn-light border rounded-pill px-3 fw-semibold ro-filter-btn" data-group="monitoring" onclick="filterRoCards('monitoring', this)">
                        RO U13–U19 · Monitoring &amp; Penertiban (<?= $cntMon ?>)
                    </button>
                    <button type="button" class="btn btn-sm btn-light border rounded-pill px-3 fw-semibold ro-filter-btn" data-group="sarpras" onclick="filterRoCards('sarpras', this)">
                        GL 078 Poin 103 · Sarpras Pengawasan (<?= $cntSar ?>)
                    </button>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="badge rounded-pill bg-success-subtle text-success px-3 py-1.5 fs-11.5 font-monospace fw-bold">
                        Dana Terpakai: Rp <?= number_format($totalReal, 0, ',', '.') ?> (<?= number_format($totalPct, 1, ',', '.') ?>%)
                    </span>
                    <span class="badge rounded-pill bg-primary-subtle text-primary px-3 py-1.5 fs-11.5 font-monospace fw-bold">
                        Total Pagu: Rp <?= number_format($totalPagu, 0, ',', '.') ?>
                    </span>
                    <span class="badge rounded-pill bg-warning-subtle text-warning px-3 py-1.5 fs-11.5 font-monospace fw-bold">
                        Sisa: Rp <?= number_format($totalSisa, 0, ',', '.') ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- MODE KARTU (3 KOLOM) -->
        <div id="budgetCardsView">
            <?php if (empty($roRows)): ?>
                <div class="mws-card p-5 text-center text-muted">
                    Belum ada data RO Realisasi Anggaran untuk TA <?= (int)$selectedYear ?>.
                </div>
            <?php else: ?>
                <div class="row g-3">
                    <?php foreach ($roRows as $ro):
                        $pctVal = (float)$ro['pct'];
                        $barColor = $pctVal >= 95 ? '#10B981' : ($pctVal >= 75 ? '#0EA5E9' : '#F59E0B');
                        $statusLbl = $pctVal >= 95 ? 'Optimal ✓' : ($pctVal >= 75 ? 'Berjalan' : 'Perlu Serapan');
                        $statusCls = $pctVal >= 95 ? 'bg-success-subtle text-success' : ($pctVal >= 75 ? 'bg-info-subtle text-info' : 'bg-warning-subtle text-warning');
                    ?>
                        <div class="col-lg-4 col-md-6 ro-card-col" data-group="<?= htmlspecialchars($ro['ro_group']) ?>">
                            <div class="mws-kpi-card d-flex flex-column justify-content-between">
                                <div>
                                    <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                                        <span class="badge rounded-pill bg-primary-subtle text-primary font-monospace fw-bold px-2.5 py-1">
                                            <?= htmlspecialchars($ro['ro_code']) ?>
                                        </span>
                                        <div class="d-flex align-items-center gap-1.5">
                                            <span class="badge rounded-pill <?= $statusCls ?> fs-10.5 fw-bold px-2.5 py-1">
                                                <?= $statusLbl ?>
                                            </span>
                                            <button type="button"
                                                    class="btn btn-xs p-1 border-0 bg-transparent text-muted"
                                                    title="Edit Pagu / Realisasi <?= htmlspecialchars($ro['ro_code']) ?>"
                                                    onclick='openEditRoModal(<?= (int)$ro["id"] ?>, <?= json_encode($ro["ro_code"]) ?>, <?= (float)$ro["pagu"] ?>, <?= (float)$ro["realisasi"] ?>)'>
                                                <i class="fa-solid fa-pen-to-square fs-11"></i>
                                            </button>
                                        </div>
                                    </div>

                                    <h6 class="fw-bold mb-3 fs-13.5 lh-sm" style="min-height: 38px; color: var(--mr-ink, #0f172a);">
                                        <?= htmlspecialchars($ro['uraian']) ?>
                                    </h6>

                                    <!-- DANA TERPAKAI BOX -->
                                    <div class="p-2.5 rounded-3 border mb-2.5" style="background: var(--mr-surface-inset, #f8fafc);">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <span class="fs-11 fw-bold text-primary">
                                                <i class="fa-solid fa-wallet me-1"></i> Dana Terpakai
                                            </span>
                                            <span class="font-monospace fw-bold fs-12" style="color: <?= $barColor ?>;">
                                                <?= number_format($pctVal, 2, ',', '.') ?>%
                                            </span>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-baseline gap-2 mb-1.5">
                                            <span class="font-monospace fw-bold fs-14 text-success">
                                                Rp <?= number_format((float)$ro['realisasi'], 0, ',', '.') ?>
                                            </span>
                                            <span class="font-monospace fs-11 text-muted">
                                                dari Rp <?= number_format((float)$ro['pagu'], 0, ',', '.') ?>
                                            </span>
                                        </div>
                                        <div class="mws-prog-track" style="height: 6px;">
                                            <div class="mws-prog-fill" style="width: <?= min(100, $pctVal) ?>%; background: <?= $barColor ?>;"></div>
                                        </div>
                                    </div>
                                </div>

                                <!-- FOOTER RINCIAN & SISA -->
                                <div>
                                    <div class="d-flex justify-content-between align-items-center fs-11.5 mb-2">
                                        <span class="text-muted">Sisa Anggaran</span>
                                        <strong class="font-monospace text-warning">Rp <?= number_format((float)$ro['sisa'], 0, ',', '.') ?></strong>
                                    </div>

                                    <?php if (!empty($ro['subs'])): ?>
                                        <details class="border-top pt-2">
                                            <summary class="fs-11.5 fw-bold text-primary" style="cursor: pointer;">
                                                Lihat <?= count($ro['subs']) ?> Sub-Komponen Belanja
                                            </summary>
                                            <div class="mt-2 d-flex flex-column gap-1.5" style="max-height: 185px; overflow-y: auto;">
                                                <?php foreach ($ro['subs'] as $sub):
                                                    $sp = (float)($sub['pagu'] ?? 0);
                                                    $sr = (float)($sub['realisasi'] ?? 0);
                                                    $sPct = $sp > 0 ? round(($sr / $sp) * 100, 1) : 0;
                                                ?>
                                                    <div class="p-1.5 px-2 rounded-2 border fs-11" style="background: var(--mr-surface, #fff);">
                                                        <div class="fw-semibold text-truncate" title="<?= htmlspecialchars($sub['nama']) ?>"><?= htmlspecialchars($sub['nama']) ?></div>
                                                        <div class="d-flex justify-content-between font-monospace text-muted mt-0.5">
                                                            <span class="text-success fw-bold">Rp <?= number_format($sr, 0, ',', '.') ?></span>
                                                            <span>/ <?= number_format($sp, 0, ',', '.') ?> (<?= $sPct ?>%)</span>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </details>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- MODE TABEL BULANAN (JAN - DES) -->
        <div id="budgetTableView" class="d-none">
            <div class="mws-card overflow-hidden">
                <div class="mws-card-head d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mws-card-title mb-0">Rekapitulasi Realisasi Anggaran Kegiatan Monitoring per Bulan (TA <?= (int)$selectedYear ?>)</h6>
                        <small class="text-muted fs-11.5">RO U13 – U19 (Monitoring &amp; Penertiban) dan GL 078 Poin 103 (Sarpras Pengawasan)</small>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-sm mws-pivot-table align-middle mb-0" style="font-size: 11px;">
                        <thead>
                            <tr>
                                <th class="ps-3">RO</th>
                                <th style="min-width: 240px;">Uraian</th>
                                <th class="text-end">PAGU</th>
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
                                <tr>
                                    <td class="ps-3 fw-bold text-nowrap text-primary font-monospace"><?= htmlspecialchars($ro['ro_code']) ?></td>
                                    <td style="white-space: normal; min-width: 240px;"><?= htmlspecialchars($ro['uraian']) ?></td>
                                    <td class="text-end font-monospace fw-bold text-nowrap"><?= number_format((float)$ro['pagu'], 0, ',', '.') ?></td>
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
                                <td class="ps-3" colspan="2">Total Anggaran Kegiatan Monitoring (RO U13–U19 &amp; GL 078 Poin 103)</td>
                                <td class="text-end font-monospace text-nowrap"><?= number_format($totalPagu, 0, ',', '.') ?></td>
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
function setBudgetView(mode) {
    const cards = document.getElementById('budgetCardsView');
    const tbl = document.getElementById('budgetTableView');
    const bC = document.getElementById('btnViewCards');
    const bT = document.getElementById('btnViewTable');
    if (mode === 'table') {
        cards?.classList.add('d-none');
        tbl?.classList.remove('d-none');
        bC?.classList.remove('is-active');
        bT?.classList.add('is-active');
    } else {
        tbl?.classList.add('d-none');
        cards?.classList.remove('d-none');
        bT?.classList.remove('is-active');
        bC?.classList.add('is-active');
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
    document.querySelectorAll('.ro-card-col').forEach(col => {
        col.style.display = (group === 'all' || col.dataset.group === group) ? '' : 'none';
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
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
