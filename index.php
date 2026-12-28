<?php
// index.php
require_once __DIR__ . '/includes/auth.php';
requireAuth();

$pdo = getDbConnection();
$currentUser = currentUser();
$pageTitle = "Dashboard Capaian Kinerja";

// Fetch Dashboard Data
// Multi-Year Perjanjian Kinerja (PK) Architecture
$availableYears = $pdo->query("SELECT * FROM pk_years_meta WHERE year != 2025 ORDER BY year DESC")->fetchAll();
if (empty($availableYears)) {
    $availableYears = [
        ['year' => 2026, 'title' => 'Perjanjian Kinerja Tahun 2026', 'legal_basis' => 'Nota Dinas No: 224/DJID.6/PR.04.01/02/2026', 'status' => 'active', 'description' => 'Target dan realisasi capaian kinerja Balmon Samarinda TA 2026']
    ];
}

$selectedYear = function_exists('getActiveAppYear') ? getActiveAppYear() : (isset($_GET['year']) ? (int)$_GET['year'] : 2026);

// Find metadata for selected year
$currentYearMeta = null;
foreach ($availableYears as $ym) {
    if ((int)$ym['year'] === $selectedYear) {
        $currentYearMeta = $ym;
        break;
    }
}
if (!$currentYearMeta) {
    $currentYearMeta = [
        'year' => $selectedYear,
        'title' => "Perjanjian Kinerja Tahun $selectedYear",
        'legal_basis' => "Nota Dinas Penetapan PK TA $selectedYear",
        'status' => ($selectedYear < 2026 ? 'archived' : ($selectedYear == 2026 ? 'active' : 'planning')),
        'description' => ''
    ];
}

// 1. Fetch PK indicators for selected year
$stmtPK = $pdo->prepare("SELECT * FROM perjanjian_kinerja WHERE year = ? ORDER BY order_num ASC, id ASC");
$stmtPK->execute([$selectedYear]);
$perjanjianKinerja = $stmtPK->fetchAll();

$totalPkScore = 0;
$pkAchievedCount = 0;
$pkCount = count($perjanjianKinerja);

foreach ($perjanjianKinerja as &$pk) {
    $target = (float)$pk['target_annual'];
    $real = (float)$pk['realization'];
    $pk['percent_of_target'] = $target > 0 ? min(100, round(($real / $target) * 100, 1)) : 0;
    
    if ($real >= $target) {
        $pk['status_label'] = 'Tercapai';
        $pk['status_class'] = 'success';
        $pkAchievedCount++;
    } elseif ($pk['percent_of_target'] >= 80) {
        $pk['status_label'] = 'On Track';
        $pk['status_class'] = 'info';
    } else {
        $pk['status_label'] = 'Perlu Percepatan';
        $pk['status_class'] = 'warning';
    }
    
    $totalPkScore += $pk['percent_of_target'];
}
unset($pk);

$averagePkScore = $pkCount > 0 ? round($totalPkScore / $pkCount, 1) : 0;

// Multi-Year Tracking Comparison Summary
$yearSummaries = [];
foreach ($availableYears as $ay) {
    $y = (int)$ay['year'];
    $stY = $pdo->prepare("SELECT target_annual, realization FROM perjanjian_kinerja WHERE year = ?");
    $stY->execute([$y]);
    $itemsY = $stY->fetchAll();
    $cntY = count($itemsY);
    $sumScoreY = 0;
    $achievedY = 0;
    foreach ($itemsY as $iy) {
        $tarY = (float)$iy['target_annual'];
        $relY = (float)$iy['realization'];
        $pctY = $tarY > 0 ? min(100, round(($relY / $tarY) * 100, 1)) : 0;
        $sumScoreY += $pctY;
        if ($relY >= $tarY) $achievedY++;
    }
    $avgScoreY = $cntY > 0 ? round($sumScoreY / $cntY, 1) : 0;
    $yearSummaries[] = [
        'year' => $y,
        'title' => $ay['title'],
        'status' => $ay['status'],
        'legal_basis' => $ay['legal_basis'],
        'count' => $cntY,
        'achieved' => $achievedY,
        'average_score' => $avgScoreY
    ];
}

// 2. 9 Kategori Kegiatan Lapangan
$stmtCats = $pdo->query("SELECT * FROM monitoring_categories ORDER BY id ASC");
$categories = $stmtCats->fetchAll();

$totalTarget = 0;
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
        WHERE category_id = ?
    ");
    $stmtC->execute([$cat['id']]);
    $counts = $stmtC->fetch();

    $cat['realized'] = (int)$counts['total_count'];
    $cat['verified'] = (int)$counts['verified_count'];
    $cat['pending'] = (int)$counts['submitted_count'];
    $cat['revision'] = (int)$counts['revision_count'];
    
    $catTarget = (int)$cat['target_annual'];
    $cat['percentage'] = $catTarget > 0 ? min(100, round(($cat['realized'] / $catTarget) * 100, 1)) : 0;

    $totalTarget += $catTarget;
    $totalRealized += $cat['realized'];
    $totalVerified += $cat['verified'];
    $totalPending += $cat['pending'];
    $totalRevision += $cat['revision'];
}
unset($cat);

$overallPercentage = $totalTarget > 0 ? min(100, round(($totalRealized / $totalTarget) * 100, 1)) : 0;

// Monthly Trend
$monthlyCounts = array_fill(1, 12, 0);
$moExpr = sqlMonthStr('date_monitored');
$yrExpr = sqlYear('date_monitored');
$stmtM = $pdo->prepare("
    SELECT {$moExpr} as mo, COUNT(*) as cnt
    FROM monitoring_reports
    WHERE {$yrExpr} = ?
    GROUP BY mo
");
$stmtM->execute([(string)$selectedYear]);
while ($r = $stmtM->fetch()) {
    $m = (int)$r['mo'];
    if ($m >= 1 && $m <= 12) {
        $monthlyCounts[$m] = (int)$r['cnt'];
    }
}

// Recent Reports
$stmtRecent = $pdo->query("
    SELECT r.*, c.name as category_name, c.short_title, c.badge_color, u.name as officer_name, u.avatar as officer_avatar
    FROM monitoring_reports r
    JOIN monitoring_categories c ON r.category_id = c.id
    JOIN users u ON r.user_id = u.id
    ORDER BY r.date_monitored DESC, r.id DESC
    LIMIT 6
");
$recentReports = $stmtRecent->fetchAll();

// Schedules with Multi-Category Support
$allCatsDict = $pdo->query("SELECT id, name, short_title, badge_color, icon FROM monitoring_categories ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
$catsByIdIndex = [];
foreach ($allCatsDict as $c) {
    $catsByIdIndex[$c['id']] = $c;
}

$stmtSched = $pdo->query("
    SELECT s.*, u.name as leader_name
    FROM monitoring_schedules s
    JOIN users u ON s.leader_id = u.id
    ORDER BY 
        CASE 
            WHEN s.status = 'in_progress' THEN 1
            WHEN s.status = 'scheduled' THEN 2
            ELSE 3
        END,
        s.start_date DESC
    LIMIT 6
");
$rawUpcomingSchedules = $stmtSched->fetchAll(PDO::FETCH_ASSOC);
$upcomingSchedules = [];
foreach ($rawUpcomingSchedules as $sched) {
    $cids = json_decode($sched['category_ids'] ?? '[]', true);
    if (empty($cids) && !empty($sched['category_id'])) $cids = [(int)$sched['category_id']];
    $sched['cats_list'] = [];
    foreach ($cids ?: [1] as $cid) {
        if (isset($catsByIdIndex[$cid])) {
            $sched['cats_list'][] = $catsByIdIndex[$cid];
        }
    }
    $sched['category_title'] = !empty($sched['cats_list']) ? $sched['cats_list'][0]['short_title'] : 'Monitoring';
    $upcomingSchedules[] = $sched;
}

// Schedule KPI Stats
$stmtSchedCounts = $pdo->query("
    SELECT 
        COUNT(*) as total_schedules,
        SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as active_schedules,
        SUM(CASE WHEN status = 'scheduled' THEN 1 ELSE 0 END) as upcoming_schedules
    FROM monitoring_schedules
");
$schedCounts = $stmtSchedCounts->fetch();
$totalSchedules = (int)($schedCounts['total_schedules'] ?? 0);
$activeSchedules = (int)($schedCounts['active_schedules'] ?? 0);
$upcomingSchedulesCount = (int)($schedCounts['upcoming_schedules'] ?? 0);

// Active Officers
$officers = getActiveOfficersList();
$onlineCount = count(array_filter($officers, fn($o) => $o['is_online']));

require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/nav_header.php';
require_once __DIR__ . '/includes/chatbox.php';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<?php require __DIR__ . '/includes/hub_utama_view.php'; ?>


<!-- Modal Detail Indikator PK -->
<div class="modal fade" id="modalDetailPK" tabindex="-1" aria-labelledby="modalDetailPKLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white py-3 px-4">
                <div class="d-flex align-items-center">
                    <span class="badge bg-white text-primary fw-bold me-2 fs-12" id="pkDetailCode">PK</span>
                    <div>
                        <h5 class="modal-title fw-bold text-white mb-0" id="pkDetailTitle">Detail Indikator Perjanjian Kinerja</h5>
                        <small class="text-white text-opacity-75 fs-11">Nota Dinas Komdigi No. 224/DJID.6/PR.04.01/02/2026</small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <span class="text-muted fs-12 fw-semibold text-uppercase d-block mb-1">Indikator Kinerja Sasaran Kegiatan (IKSK)</span>
                    <p class="fs-14 fw-bold text-dark mb-0 p-3 bg-light rounded-3 border-start border-4 border-primary" id="pkDetailIndicator">-</p>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-sm-6">
                        <div class="p-3 bg-light rounded-3 border">
                            <span class="text-muted fs-11 text-uppercase fw-semibold d-block">Target Resmi Tahun 2026</span>
                            <h4 class="fw-bold text-primary my-1" id="pkDetailTarget">-</h4>
                            <small class="text-muted fs-11" id="pkDetailTargetSub">Sesuai Perjanjian Kinerja UPT</small>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="p-3 bg-light rounded-3 border">
                            <span class="text-muted fs-11 text-uppercase fw-semibold d-block">Capaian Realisasi Saat Ini</span>
                            <h4 class="fw-bold text-success my-1" id="pkDetailRealization">-</h4>
                            <small class="text-muted fs-11" id="pkDetailPercentOfTarget">Pemenuhan Target</small>
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <span class="text-muted fs-12 fw-semibold text-uppercase d-block mb-1">Metode & Formula Pengukuran</span>
                    <div class="p-3 bg-light rounded-3 font-monospace fs-12 text-dark border">
                        <i class="fa fa-calculator text-primary me-2"></i><span id="pkDetailFormula">-</span>
                    </div>
                </div>

                <div class="mb-3">
                    <span class="text-muted fs-12 fw-semibold text-uppercase d-block mb-1">Manual Pengukuran & Parameter Teknis</span>
                    <div class="p-3 bg-light rounded-3 fs-12 text-secondary border" id="pkDetailManual" style="line-height: 1.6;">
                        -
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-sm-6">
                        <span class="text-muted fs-12 fw-semibold text-uppercase d-block mb-1">Aplikasi Rujukan Pelaporan</span>
                        <div class="p-2 px-3 bg-light rounded-3 fs-12 border fw-semibold d-flex align-items-center justify-content-between">
                            <span class="text-primary text-truncate me-2"><i class="fa fa-laptop-code me-1.5"></i><span id="pkDetailApp">-</span></span>
                            <a href="#" id="pkDetailAppLink" target="_blank" rel="noopener noreferrer" class="btn btn-xs btn-primary rounded-pill px-2.5 py-1 fs-11 fw-bold d-inline-flex align-items-center gap-1 shadow-xs flex-shrink-0">
                                <span>Buka Aplikasi</span>
                                <i class="fa-solid fa-arrow-up-right-from-square fs-10"></i>
                            </a>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <span class="text-muted fs-12 fw-semibold text-uppercase d-block mb-1">Wilayah / Catatan Khusus UPT</span>
                        <div class="p-2 px-3 bg-light rounded-3 fs-12 border text-muted">
                            <i class="fa fa-info-circle me-2"></i><span id="pkDetailNotes">-</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 bg-light py-2 px-4">
                <button type="button" class="btn btn-secondary btn-sm rounded-pill px-4" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Informasi Dokumen Nota Dinas & Rujukan Sesuai Tahun Terpilih -->
<div class="modal fade" id="modalInfoNotaDinas" tabindex="-1" aria-labelledby="modalInfoNotaDinasLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white py-3 px-4">
                <div class="d-flex align-items-center">
                    <i class="fa-solid fa-file-contract text-warning fa-lg me-2"></i>
                    <div>
                        <h5 class="modal-title fw-bold text-white mb-0" id="modalInfoNotaDinasLabel">Informasi Dokumen Penetapan PK Tahun <?= $selectedYear ?></h5>
                        <small class="text-white text-opacity-75 fs-11">Kementerian Komunikasi dan Digital RI &bull; UPT Balmon Kelas I Samarinda</small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 fs-13" style="line-height: 1.6;">
                <div class="p-3 bg-light rounded-3 mb-3 border">
                    <table class="table table-sm table-borderless mb-0">
                        <tr><td class="text-muted" style="width: 170px;">Tahun Anggaran</td><td>: <span class="badge badge-primary px-2 font-monospace fs-12"><?= $selectedYear ?></span></td></tr>
                        <tr><td class="text-muted">Judul Penetapan</td><td>: <strong><?= htmlspecialchars($currentYearMeta['title']) ?></strong></td></tr>
                        <tr><td class="text-muted">Dasar Hukum / Dokumen</td><td>: <strong class="text-primary"><?= htmlspecialchars($currentYearMeta['legal_basis']) ?></strong></td></tr>
                        <tr><td class="text-muted">Status Siklus PK</td><td>: 
                            <?php if ($currentYearMeta['status'] === 'active'): ?>
                                <span class="badge badge-success light font-w600"><i class="fa fa-circle-check me-1"></i> Aktif Berjalan (Current Active TA)</span>
                            <?php elseif ($currentYearMeta['status'] === 'archived'): ?>
                                <span class="badge badge-secondary light font-w600"><i class="fa fa-box-archive me-1"></i> Arsip Tertutup (Archived Historical)</span>
                            <?php else: ?>
                                <span class="badge badge-info light font-w600"><i class="fa fa-compass me-1"></i> Tahap Perencanaan (Planning / Projection)</span>
                            <?php endif; ?>
                        </td></tr>
                        <?php if (!empty($currentYearMeta['description'])): ?>
                            <tr><td class="text-muted">Keterangan / Catatan</td><td>: <?= htmlspecialchars($currentYearMeta['description']) ?></td></tr>
                        <?php endif; ?>
                    </table>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="fw-bold text-primary mb-0"><i class="fa-solid fa-bullseye me-1"></i> Rincian Indikator Kinerja Sasaran Kegiatan TA <?= $selectedYear ?> (<?= count($perjanjianKinerja) ?> Indikator)</h6>
                </div>
                <p class="text-muted fs-12 mb-3">Sasaran Kegiatan: <strong>Meningkatnya Kepatuhan dan Kualitas Pengendalian Spektrum Frekuensi Radio, Perangkat Telekomunikasi dan Layanan Telekomunikasi</strong></p>

                <div class="table-responsive border rounded-3 mb-3">
                    <table class="table table-hover table-sm align-middle mb-0 fs-12" style="width: 100%;">
                        <thead class="bg-light text-muted">
                            <tr>
                                <th style="white-space: normal;">Indikator Kinerja</th>
                                <th class="text-nowrap" style="width: 155px;">Realisasi / Target</th>
                                <th style="width: 130px; white-space: normal;">Rujukan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($perjanjianKinerja)): ?>
                                <tr><td colspan="3" class="text-center text-muted py-3">Belum ada indikator terdaftar pada tahun <?= $selectedYear ?>.</td></tr>
                            <?php else: ?>
                                <?php foreach ($perjanjianKinerja as $pk): ?>
                                    <tr>
                                        <td style="white-space: normal;">
                                            <div class="d-flex align-items-start gap-2">
                                                <span class="badge badge-primary font-monospace flex-shrink-0 mt-1"><?= htmlspecialchars($pk['code']) ?></span>
                                                <div>
                                                    <strong class="d-block text-dark"><?= htmlspecialchars($pk['title']) ?></strong>
                                                    <small class="text-muted d-block"><?= htmlspecialchars($pk['indicator']) ?></small>
                                                    <?php if (!empty($pk['formula'])): ?>
                                                        <small class="text-muted d-block mt-1">
                                                            <span class="fw-semibold">Rumus:</span>
                                                            <code class="text-dark bg-light px-1 rounded" style="white-space: normal; word-break: break-word;"><?= htmlspecialchars($pk['formula']) ?></code>
                                                        </small>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td style="white-space: normal;">
                                            <strong class="d-block text-<?= $pk['status_class'] ?>"><?= $pk['realization'] ?> <?= htmlspecialchars($pk['unit']) ?></strong>
                                            <small class="text-muted">Target: <span class="fw-semibold text-dark"><?= $pk['target_annual'] ?> <?= htmlspecialchars($pk['unit']) ?></span></small>
                                        </td>
                                        <td style="white-space: normal;">
                                            <?php 
                                            $appRef = function_exists('getAppForPk') ? getAppForPk($pk['code'], $pk['app_reference']) : null;
                                            if ($appRef): 
                                            ?>
                                                <a href="<?= htmlspecialchars($appRef['url']) ?>" target="_blank" rel="noopener noreferrer" 
                                                   class="badge badge-xs badge-info light text-decoration-none d-inline-flex align-items-center gap-1 shadow-xs text-wrap text-start" 
                                                   title="Buka Aplikasi Pelaporan: <?= htmlspecialchars($appRef['name']) ?> (Tab Baru)">
                                                    <span><?= htmlspecialchars($pk['app_reference'] ?: $appRef['badge']) ?></span>
                                                    <i class="fa-solid fa-arrow-up-right-from-square fs-9 flex-shrink-0"></i>
                                                </a>
                                            <?php else: ?>
                                                <span class="badge badge-xs badge-info light text-wrap text-start"><?= htmlspecialchars($pk['app_reference'] ?: '-') ?></span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($selectedYear == 2026): ?>
                    <h6 class="fw-bold text-primary mb-2"><i class="fa-solid fa-flag me-1"></i> Penugasan Tambahan TA 2026 (Event Khusus Sesuai Nota Dinas)</h6>
                    <ul class="text-muted mb-0 ps-3 fs-12">
                        <li><strong>Perayaan Hari Raya Besar:</strong> Monitoring frekuensi krusial (penerbangan, marabahaya, radar cuaca, maritim, keamanan, seluler) pada Idul Fitri, Natal, dan Tahun Baru.</li>
                        <li><strong>Event Kenegaraan / Olahraga:</strong> Pengamanan spektrum radio VVIP, event olahraga nasional/internasional, dan monitoring kawasan Ibu Kota Nusantara (IKN).</li>
                        <li><strong>Uji Coba Teknologi Baru:</strong> Monitoring pita frekuensi lelang (700 MHz, 1.4 GHz, 2.6 GHz, 3.3 GHz, 26 GHz) serta kebutuhan merger operator seluler.</li>
                    </ul>
                <?php endif; ?>
            </div>
            <div class="modal-footer border-0 bg-light py-2 px-4">
                <button type="button" class="btn btn-secondary btn-sm rounded-pill px-4" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Salin / Buka Perjanjian Kinerja Tahun Baru -->
<div class="modal fade" id="modalCopyYear" tabindex="-1" aria-labelledby="modalCopyYearLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white py-3 px-4">
                <div class="d-flex align-items-center">
                    <i class="fa-solid fa-copy fa-lg me-2"></i>
                    <div>
                        <h5 class="modal-title fw-bold text-white mb-0" id="modalCopyYearLabel">Salin / Buka Perjanjian Kinerja Tahun Baru</h5>
                        <small class="text-white text-opacity-75 fs-11">Manajemen Multi-Tahun Sasaran Kinerja UPT</small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="formCopyYear" onsubmit="submitCopyYear(event)">
                <div class="modal-body p-4 fs-13">
                    <div class="alert alert-info border-0 py-2 px-3 mb-3 d-flex align-items-center fs-12">
                        <i class="fa-solid fa-circle-info fa-lg me-2 text-info"></i>
                        <div>
                            Fitur ini menyalin seluruh indikator sasaran, target, formula, dan manual pengukuran dari tahun acuan ke tahun anggaran baru secara otomatis.
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Salin Dari Tahun Acuan <span class="text-danger">*</span></label>
                            <select class="form-select" id="copySourceYear" name="source_year" required>
                                <?php foreach ($availableYears as $ay): ?>
                                    <option value="<?= $ay['year'] ?>" <?= $ay['year'] == $selectedYear ? 'selected' : '' ?>>
                                        Tahun <?= $ay['year'] ?> (<?= htmlspecialchars($ay['title']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted fs-11">Pilih tahun yang indikatornya ingin dijadikan template acuan.</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Tahun Anggaran Baru / Tujuan <span class="text-danger">*</span></label>
                            <?php 
                                $allYearsList = array_column($availableYears, 'year');
                                $nextSuggestedYear = !empty($allYearsList) ? max($allYearsList) + 1 : 2027;
                            ?>
                            <input type="number" class="form-control fw-bold font-monospace" id="copyTargetYear" name="target_year" min="2020" max="2035" value="<?= $nextSuggestedYear ?>" required oninput="updateCopyTitles(this.value)">
                            <small class="text-muted fs-11">Masukkan tahun anggaran baru (misal: <?= $nextSuggestedYear ?>).</small>
                        </div>
                        <div class="col-md-12">
                            <label class="form-label fw-bold">Judul Dokumen PK Tahun Baru <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="copyTargetTitle" name="target_title" value="Perjanjian Kinerja Tahun <?= $nextSuggestedYear ?>" required>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-bold">Dasar Hukum / Nomor Nota Dinas Penetapan</label>
                            <input type="text" class="form-control" id="copyTargetLegal" name="target_legal_basis" value="Nota Dinas Penetapan PK TA <?= $nextSuggestedYear ?>" placeholder="Contoh: Nota Dinas No: .../DJID.6/PR.04.01/.../<?= $nextSuggestedYear ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Status Siklus Tahun Baru</label>
                            <select class="form-select" id="copyTargetStatus" name="target_status">
                                <option value="planning" selected>Perencanaan (Planning)</option>
                                <option value="active">Aktif Berjalan (Active)</option>
                                <option value="archived">Arsip (Archived)</option>
                            </select>
                        </div>
                        <div class="col-md-12">
                            <div class="form-check p-2 bg-light rounded-3 border ps-4">
                                <input class="form-check-input ms-0 me-2" type="checkbox" id="copyResetRealization" name="reset_realization" value="1" checked>
                                <label class="form-check-label fw-bold text-dark fs-13" for="copyResetRealization">
                                    Reset seluruh nilai capaian/realisasi menjadi 0% (Mulai dari awal)
                                </label>
                                <small class="text-muted d-block ms-4">Centang opsi ini jika tahun anggaran baru belum berjalan agar seluruh realisasi dihitung ulang dari 0%.</small>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 bg-light py-2 px-4">
                    <button type="button" class="btn btn-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm rounded-pill px-4 fw-bold" id="btnSubmitCopyYear">
                        <i class="fa fa-copy me-1"></i> Buka Tahun Baru & Salin Indikator
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Tambah / Edit Lengkap Indikator Sasaran -->
<div class="modal fade" id="modalAddIndicator" tabindex="-1" aria-labelledby="modalAddIndicatorLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-success text-white py-3 px-4" id="modalAddIndicatorHeader">
                <div class="d-flex align-items-center">
                    <i class="fa-solid fa-bullseye fa-lg me-2"></i>
                    <div>
                        <h5 class="modal-title fw-bold text-white mb-0" id="modalAddIndicatorLabel">Kelola Indikator Sasaran PK</h5>
                        <small class="text-white text-opacity-75 fs-11">Perjanjian Kinerja Tahun <span id="indicatorYearLabel"><?= $selectedYear ?></span></small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="formIndicator" onsubmit="submitIndicator(event)">
                <input type="hidden" id="indicatorId" name="id" value="">
                <input type="hidden" id="indicatorYear" name="year" value="<?= $selectedYear ?>">
                <div class="modal-body p-4 fs-13">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label fw-bold">Kode Indikator <span class="text-danger">*</span></label>
                            <input type="text" class="form-control font-monospace fw-bold" id="indicatorCode" name="code" placeholder="Misal: PK.1" required>
                            <small class="text-muted fs-11">Contoh: PK.1, PK.8, IK.1</small>
                        </div>
                        <div class="col-md-9">
                            <label class="form-label fw-bold">Judul Sasaran Kinerja <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="indicatorTitle" name="title" placeholder="Contoh: Monitoring SFR di Kab/Kota" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">Deskripsi Lengkap Indikator Sasaran</label>
                            <textarea class="form-control" id="indicatorDesc" name="indicator" rows="2" placeholder="Penjelasan rincian indikator kinerja sasaran kegiatan..."></textarea>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold">Target Tahunan <span class="text-danger">*</span></label>
                            <input type="number" step="0.1" class="form-control fw-bold" id="indicatorTarget" name="target_annual" value="100" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold">Satuan Target <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="indicatorUnit" name="unit" value="%" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold">Realisasi Saat Ini</label>
                            <input type="number" step="0.1" class="form-control fw-bold text-primary" id="indicatorRealization" name="realization" value="0">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-bold">Aplikasi Rujukan</label>
                            <input type="text" class="form-control" id="indicatorAppRef" name="app_reference" list="appRefList" placeholder="SIMF / SISMON">
                            <datalist id="appRefList">
                                <option value="SIMF / SISMON">
                                <option value="SPEKTRAL">
                                <option value="SMART / SPRINT">
                                <option value="SI-BIMA">
                                <option value="SIPERDINA">
                                <option value="MONITORING-QOS">
                            </datalist>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">Formula / Rumus Perhitungan</label>
                            <input type="text" class="form-control font-monospace fs-12" id="indicatorFormula" name="formula" placeholder="Contoh: (Jumlah KabKota Termonitor / Total KabKota) * 100%">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">Manual Pengukuran & Parameter Teknis</label>
                            <textarea class="form-control fs-12" id="indicatorManual" name="manual_measurement" rows="2" placeholder="Ketentuan teknis, sumber data acuan, dan cara verifikasi lapangan..."></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">Catatan Khusus UPT</label>
                            <input type="text" class="form-control fs-12" id="indicatorNotes" name="notes" placeholder="Catatan atau progres khusus UPT...">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 bg-light py-2 px-4 d-flex justify-content-between">
                    <div>
                        <button type="button" class="btn btn-outline-danger btn-sm rounded-pill px-3" id="btnDeleteIndicator" style="display: none;" onclick="confirmDeleteCurrentIndicator()">
                            <i class="fa fa-trash me-1"></i> Hapus Indikator
                        </button>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success btn-sm rounded-pill px-4 fw-bold" id="btnSaveIndicator">
                            <i class="fa fa-save me-1"></i> Simpan Indikator
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Realisasi Single PK -->
<div class="modal fade" id="modalEditSinglePK" tabindex="-1" aria-labelledby="modalEditSinglePKLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white py-3 px-4">
                <h5 class="modal-title fw-bold text-white mb-0" id="modalEditSinglePKLabel">Perbarui Realisasi Indikator PK</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="formEditSinglePk" onsubmit="submitSinglePk(event)">
                <input type="hidden" id="editPkId" name="id">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label text-muted fs-12 fw-semibold text-uppercase">Kode & Indikator</label>
                        <h6 class="fw-bold text-dark mb-1" id="editPkCodeTitle">-</h6>
                        <small class="text-muted d-block" id="editPkTargetText">-</small>
                    </div>
                    <div class="mb-3">
                        <label for="editPkRealization" class="form-label fw-bold fs-13">Nilai Realisasi Capaian Saat Ini (<span id="editPkUnitLabel">%</span>)</label>
                        <div class="input-group">
                            <input type="number" step="0.1" min="0" max="1000" class="form-control" id="editPkRealization" name="realization" required>
                            <span class="input-group-text bg-light fw-bold" id="editPkUnitAddon">%</span>
                        </div>
                        <small class="text-muted fs-11">Masukkan angka persentase / nilai realisasi riil saat ini.</small>
                    </div>
                    <div class="mb-0">
                        <label for="editPkNotes" class="form-label fw-semibold fs-12 text-muted">Catatan Khusus / Progres UPT</label>
                        <textarea class="form-control" id="editPkNotes" name="notes" rows="2" placeholder="Catatan progress capaian..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0 bg-light py-2 px-4">
                    <button type="button" class="btn btn-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm rounded-pill px-4 fw-bold" id="btnSaveSinglePk">
                        <i class="fa fa-save me-1"></i> Simpan Realisasi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Semua PK (Bulk Edit) untuk Tahun Terpilih -->
<div class="modal fade" id="modalEditAllPK" tabindex="-1" aria-labelledby="modalEditAllPKLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white py-3 px-4">
                <div class="d-flex align-items-center">
                    <i class="fa-solid fa-list-check fa-lg me-2"></i>
                    <div>
                        <h5 class="modal-title fw-bold text-white mb-0" id="modalEditAllPKLabel">Kelola Realisasi Indikator Perjanjian Kinerja Tahun <?= $selectedYear ?></h5>
                        <small class="text-white text-opacity-75 fs-11">Balmon Kelas I Samarinda</small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="formEditAllPk" onsubmit="submitAllPk(event)">
                <div class="modal-body p-4">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 fs-12">
                            <thead class="bg-light text-uppercase text-muted">
                                <tr>
                                    <th style="width: 70px;">Kode</th>
                                    <th>Indikator Sasaran Kinerja</th>
                                    <th style="width: 140px;">Target Resmi</th>
                                    <th style="width: 170px;">Realisasi Saat Ini</th>
                                    <th>Aplikasi Rujukan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($perjanjianKinerja)): ?>
                                    <tr><td colspan="5" class="text-center text-muted py-3">Tidak ada indikator untuk tahun <?= $selectedYear ?>.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($perjanjianKinerja as $pk): ?>
                                        <tr>
                                            <td>
                                                <span class="badge badge-primary fw-bold font-monospace"><?= htmlspecialchars($pk['code']) ?></span>
                                            </td>
                                            <td>
                                                <strong class="text-dark d-block"><?= htmlspecialchars($pk['title']) ?></strong>
                                                <small class="text-muted d-block text-truncate" style="max-width: 380px;" title="<?= htmlspecialchars($pk['indicator']) ?>"><?= htmlspecialchars($pk['indicator']) ?></small>
                                            </td>
                                            <td>
                                                <span class="badge badge-light border fw-bold text-dark fs-12">
                                                    <?= $pk['target_annual'] ?> <?= htmlspecialchars($pk['unit']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="input-group input-group-sm">
                                                    <input type="number" step="0.1" min="0" max="1000" class="form-control fw-bold text-primary bulk-pk-input" data-id="<?= $pk['id'] ?>" value="<?= $pk['realization'] ?>" required>
                                                    <span class="input-group-text bg-light text-muted fs-11"><?= htmlspecialchars($pk['unit']) ?></span>
                                                </div>
                                            </td>
                                            <td>
                                                <?php 
                                                $appRefBulk = function_exists('getAppForPk') ? getAppForPk($pk['code'], $pk['app_reference']) : null;
                                                if ($appRefBulk): 
                                                ?>
                                                    <a href="<?= htmlspecialchars($appRefBulk['url']) ?>" target="_blank" rel="noopener noreferrer" 
                                                       class="badge badge-xs badge-info light text-decoration-none d-inline-flex align-items-center gap-1 shadow-xs" 
                                                       title="Buka <?= htmlspecialchars($appRefBulk['name']) ?> (Tab Baru)">
                                                        <span><?= htmlspecialchars($pk['app_reference'] ?: $appRefBulk['badge']) ?></span>
                                                        <i class="fa-solid fa-arrow-up-right-from-square fs-9"></i>
                                                    </a>
                                                <?php else: ?>
                                                    <span class="badge badge-xs badge-info light"><?= htmlspecialchars($pk['app_reference'] ?: '-') ?></span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer border-0 bg-light py-2 px-4">
                    <button type="button" class="btn btn-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">Tutup</button>
                    <?php if (!empty($perjanjianKinerja)): ?>
                        <button type="submit" class="btn btn-primary btn-sm rounded-pill px-4 fw-bold" id="btnSaveAllPk">
                            <i class="fa fa-save me-1"></i> Simpan Semua Capaian
                        </button>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<script>
// Helper functions for Perjanjian Kinerja (PK) Multi-Year
function showPkDetail(pk) {
    if (!pk) return;
    document.getElementById('pkDetailCode').textContent = pk.code || 'PK';
    document.getElementById('pkDetailTitle').textContent = (pk.code || '') + ' - ' + (pk.title || '');
    document.getElementById('pkDetailIndicator').textContent = pk.indicator || '-';
    document.getElementById('pkDetailTarget').textContent = (pk.target_annual || '0') + ' ' + (pk.unit || '%');
    document.getElementById('pkDetailRealization').textContent = (pk.realization || '0') + ' ' + (pk.unit || '%');
    document.getElementById('pkDetailPercentOfTarget').textContent = (pk.percent_of_target || '0') + '% terhadap target (' + (pk.status_label || '') + ')';
    document.getElementById('pkDetailFormula').textContent = pk.formula || '-';
    document.getElementById('pkDetailManual').textContent = pk.manual_measurement || '-';
    document.getElementById('pkDetailApp').textContent = pk.app_reference || '-';
    document.getElementById('pkDetailNotes').textContent = pk.notes || '-';

    const appUrls = {
        'PK.1': 'https://rol.postel.go.id/',
        'PK.2': 'https://apstard.postel.go.id/',
        'PK.3': 'https://laporgangguansfr.postel.go.id/index.php?class=LoginForm',
        'PK.4': 'https://smart.postel.go.id/auth/login',
        'PK.5': 'https://smart.postel.go.id/auth/login',
        'PK.6': 'https://rol.postel.go.id/',
        'PK.7': 'https://denda.postel.go.id/',
        'PK.8': 'https://smartmon-pmt.komdigi.go.id/smartmonitor/index.html#/dashboard'
    };
    const appLinkBtn = document.getElementById('pkDetailAppLink');
    if (appLinkBtn) {
        appLinkBtn.href = appUrls[pk.code] || 'https://rol.postel.go.id/';
    }

    const modal = new bootstrap.Modal(document.getElementById('modalDetailPK'));
    modal.show();
}

function editSinglePk(pk) {
    if (!pk) return;
    document.getElementById('editPkId').value = pk.id;
    document.getElementById('editPkCodeTitle').textContent = pk.code + ': ' + pk.title;
    document.getElementById('editPkTargetText').textContent = 'Target: ' + pk.target_annual + ' ' + pk.unit + ' | Rujukan: ' + pk.app_reference;
    document.getElementById('editPkRealization').value = pk.realization;
    document.getElementById('editPkUnitLabel').textContent = pk.unit;
    document.getElementById('editPkUnitAddon').textContent = pk.unit;
    document.getElementById('editPkNotes').value = pk.notes || '';

    const modal = new bootstrap.Modal(document.getElementById('modalEditSinglePK'));
    modal.show();
}

function openEditAllPkModal() {
    const modal = new bootstrap.Modal(document.getElementById('modalEditAllPK'));
    modal.show();
}

function submitSinglePk(e) {
    e.preventDefault();
    const btn = document.getElementById('btnSaveSinglePk');
    btn.disabled = true;
    btn.innerHTML = '<i class="fa fa-spinner fa-spin me-1"></i> Menyimpan...';

    const id = document.getElementById('editPkId').value;
    const realization = parseFloat(document.getElementById('editPkRealization').value);
    const notes = document.getElementById('editPkNotes').value;

    fetch('api/update_pk.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({id, realization, notes, action: 'update_realization'})
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            window.location.reload();
        } else {
            alert(data.message || 'Gagal menyimpan realisasi.');
            btn.disabled = false;
            btn.innerHTML = '<i class="fa fa-save me-1"></i> Simpan Realisasi';
        }
    })
    .catch(err => {
        alert('Terjadi kesalahan koneksi.');
        btn.disabled = false;
        btn.innerHTML = '<i class="fa fa-save me-1"></i> Simpan Realisasi';
    });
}

function submitAllPk(e) {
    e.preventDefault();
    const btn = document.getElementById('btnSaveAllPk');
    btn.disabled = true;
    btn.innerHTML = '<i class="fa fa-spinner fa-spin me-1"></i> Menyimpan Semua...';

    const inputs = document.querySelectorAll('.bulk-pk-input');
    const promises = [];

    inputs.forEach(input => {
        const id = input.dataset.id;
        const realization = parseFloat(input.value);
        promises.push(
            fetch('api/update_pk.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({id, realization, action: 'update_realization'})
            }).then(r => r.json())
        );
    });

    Promise.all(promises)
        .then(() => {
            window.location.reload();
        })
        .catch(() => {
            alert('Sebagian data gagal disimpan. Silakan refresh halaman.');
            window.location.reload();
        });
}

// Multi-Year Management JS Handlers
function openCopyYearModal() {
    const modal = new bootstrap.Modal(document.getElementById('modalCopyYear'));
    modal.show();
}

function updateCopyTitles(val) {
    const y = parseInt(val);
    if (y && y >= 2020) {
        document.getElementById('copyTargetTitle').value = 'Perjanjian Kinerja Tahun ' + y;
        document.getElementById('copyTargetLegal').value = 'Nota Dinas Penetapan PK TA ' + y;
    }
}

function submitCopyYear(e) {
    e.preventDefault();
    const btn = document.getElementById('btnSubmitCopyYear');
    btn.disabled = true;
    btn.innerHTML = '<i class="fa fa-spinner fa-spin me-1"></i> Menyalin Indikator...';

    const sourceYear = parseInt(document.getElementById('copySourceYear').value);
    const targetYear = parseInt(document.getElementById('copyTargetYear').value);
    const targetTitle = document.getElementById('copyTargetTitle').value;
    const targetLegal = document.getElementById('copyTargetLegal').value;
    const targetStatus = document.getElementById('copyTargetStatus').value;
    const resetRealization = document.getElementById('copyResetRealization').checked;

    fetch('api/update_pk.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({
            action: 'copy_year',
            source_year: sourceYear,
            target_year: targetYear,
            target_title: targetTitle,
            target_legal_basis: targetLegal,
            target_status: targetStatus,
            reset_realization: resetRealization
        })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            alert(data.message || 'Tahun baru berhasil dibuat!');
            window.location.href = 'index.php?year=' + (data.target_year || targetYear);
        } else {
            alert(data.message || 'Gagal menyalin tahun.');
            btn.disabled = false;
            btn.innerHTML = '<i class="fa fa-copy me-1"></i> Buka Tahun Baru & Salin Indikator';
        }
    })
    .catch(err => {
        alert('Terjadi kesalahan koneksi.');
        btn.disabled = false;
        btn.innerHTML = '<i class="fa fa-copy me-1"></i> Buka Tahun Baru & Salin Indikator';
    });
}

function openAddIndicatorModal(year) {
    document.getElementById('formIndicator').reset();
    document.getElementById('indicatorId').value = '';
    document.getElementById('indicatorYear').value = year || <?= $selectedYear ?>;
    document.getElementById('indicatorYearLabel').textContent = year || <?= $selectedYear ?>;
    document.getElementById('modalAddIndicatorLabel').textContent = 'Tambah Indikator Sasaran PK Baru';
    document.getElementById('modalAddIndicatorHeader').className = 'modal-header bg-success text-white py-3 px-4';
    document.getElementById('btnDeleteIndicator').style.display = 'none';

    const modal = new bootstrap.Modal(document.getElementById('modalAddIndicator'));
    modal.show();
}

function editIndicatorFull(pk) {
    if (!pk) return;
    document.getElementById('indicatorId').value = pk.id || '';
    document.getElementById('indicatorYear').value = pk.year || <?= $selectedYear ?>;
    document.getElementById('indicatorYearLabel').textContent = pk.year || <?= $selectedYear ?>;
    document.getElementById('indicatorCode').value = pk.code || '';
    document.getElementById('indicatorTitle').value = pk.title || '';
    document.getElementById('indicatorDesc').value = pk.indicator || '';
    document.getElementById('indicatorTarget').value = pk.target_annual || 100;
    document.getElementById('indicatorUnit').value = pk.unit || '%';
    document.getElementById('indicatorRealization').value = pk.realization || 0;
    document.getElementById('indicatorAppRef').value = pk.app_reference || '';
    document.getElementById('indicatorFormula').value = pk.formula || '';
    document.getElementById('indicatorManual').value = pk.manual_measurement || '';
    document.getElementById('indicatorNotes').value = pk.notes || '';

    document.getElementById('modalAddIndicatorLabel').textContent = 'Edit Indikator ' + (pk.code || '');
    document.getElementById('modalAddIndicatorHeader').className = 'modal-header bg-primary text-white py-3 px-4';
    document.getElementById('btnDeleteIndicator').style.display = 'inline-block';

    const modal = new bootstrap.Modal(document.getElementById('modalAddIndicator'));
    modal.show();
}

function confirmDeleteCurrentIndicator() {
    const id = document.getElementById('indicatorId').value;
    const code = document.getElementById('indicatorCode').value;
    if (!id) return;

    if (confirm('Apakah Anda yakin ingin menghapus indikator ' + code + ' ini dari daftar PK?')) {
        const btn = document.getElementById('btnDeleteIndicator');
        btn.disabled = true;
        btn.innerHTML = '<i class="fa fa-spinner fa-spin me-1"></i> Menghapus...';

        fetch('api/update_pk.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({action: 'delete_indicator', id: id})
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                window.location.reload();
            } else {
                alert(data.message || 'Gagal menghapus indikator.');
                btn.disabled = false;
                btn.innerHTML = '<i class="fa fa-trash me-1"></i> Hapus Indikator';
            }
        })
        .catch(err => {
            alert('Terjadi kesalahan koneksi.');
            btn.disabled = false;
            btn.innerHTML = '<i class="fa fa-trash me-1"></i> Hapus Indikator';
        });
    }
}

function submitIndicator(e) {
    e.preventDefault();
    const btn = document.getElementById('btnSaveIndicator');
    btn.disabled = true;
    btn.innerHTML = '<i class="fa fa-spinner fa-spin me-1"></i> Menyimpan...';

    const id = document.getElementById('indicatorId').value;
    const year = parseInt(document.getElementById('indicatorYear').value);
    const code = document.getElementById('indicatorCode').value;
    const title = document.getElementById('indicatorTitle').value;
    const indicator = document.getElementById('indicatorDesc').value;
    const targetAnnual = parseFloat(document.getElementById('indicatorTarget').value);
    const unit = document.getElementById('indicatorUnit').value;
    const realization = parseFloat(document.getElementById('indicatorRealization').value);
    const appRef = document.getElementById('indicatorAppRef').value;
    const formula = document.getElementById('indicatorFormula').value;
    const manual = document.getElementById('indicatorManual').value;
    const notes = document.getElementById('indicatorNotes').value;

    fetch('api/update_pk.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({
            action: 'save_indicator',
            id: id,
            year: year,
            code: code,
            title: title,
            indicator: indicator,
            target_annual: targetAnnual,
            unit: unit,
            realization: realization,
            app_reference: appRef,
            formula: formula,
            manual_measurement: manual,
            notes: notes
        })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            window.location.reload();
        } else {
            alert(data.message || 'Gagal menyimpan indikator.');
            btn.disabled = false;
            btn.innerHTML = '<i class="fa fa-save me-1"></i> Simpan Indikator';
        }
    })
    .catch(err => {
        alert('Terjadi kesalahan koneksi.');
        btn.disabled = false;
        btn.innerHTML = '<i class="fa fa-save me-1"></i> Simpan Indikator';
    });
}

// Toggle Mode Tampilan Kegiatan: Card (Grid) vs Tulisan Kebawah (List)
function setCategoryView(mode) {
    const gridEl = document.getElementById('catViewGrid');
    const listEl = document.getElementById('catViewList');
    const btnGrid = document.getElementById('btnViewGrid');
    const btnList = document.getElementById('btnViewList');

    if (!gridEl || !listEl) return;

    if (mode === 'list') {
        gridEl.classList.add('d-none');
        listEl.classList.remove('d-none');
        if (btnGrid) btnGrid.classList.remove('active');
        if (btnList) btnList.classList.add('active');
        localStorage.setItem('monreport_category_view_mode', 'list');
    } else {
        listEl.classList.add('d-none');
        gridEl.classList.remove('d-none');
        if (btnList) btnList.classList.remove('active');
        if (btnGrid) btnGrid.classList.add('active');
        localStorage.setItem('monreport_category_view_mode', 'grid');
    }
}

// Pulihkan mode tampilan terakhir & inisialisasi chart tren bulanan
function switchOpsTab(tabKey, btn) {
    document.querySelectorAll('.mon-tab-btn').forEach(b => b.classList.remove('active'));
    if (btn) btn.classList.add('active');

    const tabs = {
        spt: document.getElementById('opsTabSpt'),
        reports: document.getElementById('opsTabReports'),
        team: document.getElementById('opsTabTeam')
    };
    Object.keys(tabs).forEach(k => {
        if (!tabs[k]) return;
        tabs[k].classList.toggle('d-none', k !== tabKey);
    });
}

function filterCategoryDomain(domain, btn) {
    document.querySelectorAll('.mon-domain-pill').forEach(p => p.classList.remove('active'));
    if (btn) btn.classList.add('active');

    document.querySelectorAll('.mon-cat-item').forEach(item => {
        const itemDomain = item.getAttribute('data-domain');
        if (domain === 'all' || itemDomain === domain) {
            item.classList.remove('d-none');
        } else {
            item.classList.add('d-none');
        }
    });
}

document.addEventListener('DOMContentLoaded', function() {
    const savedMode = localStorage.getItem('monreport_category_view_mode');
    if (savedMode === 'list') {
        setCategoryView('list');
    }

    const chartEl = document.getElementById('monMonthlyTrendChart');
    if (chartEl && typeof ApexCharts !== 'undefined') {
        const monthlyData = <?= json_encode(array_values($monthlyCounts)) ?>;
        const chartOptions = {
            series: [{
                name: 'Laporan Monitoring',
                data: monthlyData
            }],
            chart: {
                type: 'area',
                height: 235,
                toolbar: { show: false },
                fontFamily: 'Plus Jakarta Sans, sans-serif',
                zoom: { enabled: false }
            },
            colors: ['#0070E0'],
            dataLabels: { enabled: false },
            stroke: {
                curve: 'smooth',
                width: 3
            },
            fill: {
                type: 'gradient',
                gradient: {
                    shadeIntensity: 1,
                    opacityFrom: 0.36,
                    opacityTo: 0.03,
                    stops: [0, 90, 100]
                }
            },
            markers: {
                size: 4,
                colors: ['#06B6D4'],
                strokeColors: '#FFFFFF',
                strokeWidth: 2,
                hover: { size: 6 }
            },
            grid: {
                borderColor: 'rgba(148, 163, 184, 0.16)',
                strokeDashArray: 4
            },
            xaxis: {
                categories: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
                axisBorder: { show: false },
                axisTicks: { show: false },
                labels: {
                    style: { colors: '#64748B', fontSize: '11px', fontWeight: 600 }
                }
            },
            yaxis: {
                min: 0,
                forceNiceScale: true,
                labels: {
                    style: { colors: '#64748B', fontSize: '11px', fontWeight: 600 },
                    formatter: function(val) { return Math.round(val); }
                }
            },
            tooltip: {
                theme: document.body.getAttribute('data-theme-version') === 'dark' ? 'dark' : 'light',
                y: {
                    formatter: function(val) { return val + ' Laporan'; }
                }
            }
        };
        const chart = new ApexCharts(chartEl, chartOptions);
        chart.render();
        window.monMonthlyChartInstance = chart;
    }
});
</script>

