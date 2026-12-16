<?php
// kalender_pribadi.php — Kalender Pribadi Pegawai (1 Tahun) & To-Do List Pekerjaan Harian
require_once __DIR__ . '/includes/auth.php';
requireLogin();
require_once __DIR__ . '/includes/modules/personal_calendar_helper.php';

$pdo = getDbConnection();
ensurePersonalCalendarTables($pdo);

$loggedUser = currentUser();
$loggedUid = (int)$loggedUser['id'];
$userRole = strtolower((string)($loggedUser['role'] ?? 'petugas'));
$canViewOthers = in_array($userRole, ['admin', 'kepala_balai', 'katim'], true);

// AJAX Handlers (To-Do List & Agenda Pribadi milik user yang login)
if (($_SERVER['REQUEST_METHOD'] === 'POST') && (isset($_POST['ajax']) || strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false)) {
    header('Content-Type: application/json; charset=utf-8');
    $action = trim((string)($_POST['action'] ?? ''));
    try {
        if ($action === 'add_todo') {
            $title = trim((string)($_POST['title'] ?? ''));
            $todoDate = trim((string)($_POST['todo_date'] ?? date('Y-m-d')));
            $priority = trim((string)($_POST['priority'] ?? 'normal'));
            $notes = trim((string)($_POST['notes'] ?? ''));
            if ($title === '') throw new RuntimeException('Judul pekerjaan wajib diisi.');
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $todoDate)) $todoDate = date('Y-m-d');
            if (!in_array($priority, ['high', 'normal', 'low'], true)) $priority = 'normal';

            $st = $pdo->prepare("INSERT INTO personal_todos (user_id, todo_date, title, notes, priority, is_done) VALUES (?, ?, ?, ?, ?, 0)");
            $st->execute([$loggedUid, $todoDate, $title, $notes, $priority]);
            $newId = (int)$pdo->lastInsertId();
            echo json_encode([
                'ok' => true,
                'item' => [
                    'id' => $newId,
                    'user_id' => $loggedUid,
                    'todo_date' => $todoDate,
                    'title' => $title,
                    'notes' => $notes,
                    'priority' => $priority,
                    'is_done' => 0,
                ]
            ]);
            exit;
        }
        if ($action === 'toggle_todo') {
            $id = (int)($_POST['id'] ?? 0);
            $st = $pdo->prepare("SELECT is_done FROM personal_todos WHERE id = ? AND user_id = ?");
            $st->execute([$id, $loggedUid]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if (!$row) throw new RuntimeException('Item tidak ditemukan.');
            $nextDone = ((int)$row['is_done'] === 1) ? 0 : 1;
            $doneAt = $nextDone ? date('Y-m-d H:i:s') : null;
            $up = $pdo->prepare("UPDATE personal_todos SET is_done = ?, done_at = ? WHERE id = ? AND user_id = ?");
            $up->execute([$nextDone, $doneAt, $id, $loggedUid]);
            echo json_encode(['ok' => true, 'id' => $id, 'is_done' => $nextDone]);
            exit;
        }
        if ($action === 'delete_todo') {
            $id = (int)($_POST['id'] ?? 0);
            $del = $pdo->prepare("DELETE FROM personal_todos WHERE id = ? AND user_id = ?");
            $del->execute([$id, $loggedUid]);
            echo json_encode(['ok' => true, 'id' => $id]);
            exit;
        }
        if ($action === 'add_event') {
            $title = trim((string)($_POST['title'] ?? ''));
            $evDate = trim((string)($_POST['event_date'] ?? date('Y-m-d')));
            $endDate = trim((string)($_POST['end_date'] ?? ''));
            $cat = trim((string)($_POST['category'] ?? 'pribadi'));
            $desc = trim((string)($_POST['description'] ?? ''));
            if ($title === '') throw new RuntimeException('Judul agenda wajib diisi.');
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $evDate)) $evDate = date('Y-m-d');
            if ($endDate === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate) || $endDate < $evDate) {
                $endDate = $evDate;
            }
            if (!in_array($cat, ['pribadi', 'rapat', 'deadline', 'cuti'], true)) $cat = 'pribadi';

            $st = $pdo->prepare("INSERT INTO personal_calendar_events (user_id, event_date, end_date, title, category, description) VALUES (?, ?, ?, ?, ?, ?)");
            $st->execute([$loggedUid, $evDate, $endDate, $title, $cat, $desc]);
            $newId = (int)$pdo->lastInsertId();
            echo json_encode([
                'ok' => true,
                'item' => [
                    'id' => $newId,
                    'event_date' => $evDate,
                    'end_date' => $endDate,
                    'title' => $title,
                    'category' => $cat,
                    'description' => $desc,
                ]
            ]);
            exit;
        }
        if ($action === 'delete_event') {
            $id = (int)($_POST['id'] ?? 0);
            $del = $pdo->prepare("DELETE FROM personal_calendar_events WHERE id = ? AND user_id = ?");
            $del->execute([$id, $loggedUid]);
            echo json_encode(['ok' => true, 'id' => $id]);
            exit;
        }
        throw new RuntimeException('Aksi tidak dikenali.');
    } catch (Throwable $e) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

$activeAppYear = function_exists('getActiveAppYear') ? getActiveAppYear() : (int)($_GET['year'] ?? ($_SESSION['app_year'] ?? 2026));
$selectedYear = (int)($_GET['year'] ?? $activeAppYear);
if ($selectedYear < 2024 || $selectedYear > 2030) $selectedYear = 2026;

// Pilihan pegawai (default: user yang login; pimpinan/admin bisa memantau pegawai lain)
$targetUid = $loggedUid;
if ($canViewOthers && isset($_GET['uid']) && (int)$_GET['uid'] > 0) {
    $targetUid = (int)$_GET['uid'];
}
$allEmployees = [];
if ($canViewOthers) {
    $allEmployees = $pdo->query("SELECT id, name, nip, jabatan, role FROM users ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
}
$targetUser = $loggedUser;
if ($targetUid !== $loggedUid) {
    $stU = $pdo->prepare("SELECT id, name, nip, jabatan, role, avatar FROM users WHERE id = ?");
    $stU->execute([$targetUid]);
    $foundU = $stU->fetch(PDO::FETCH_ASSOC);
    if ($foundU) $targetUser = $foundU;
    else $targetUid = $loggedUid;
}
$isOwnCalendar = ($targetUid === $loggedUid);

// Warna kategori SPT selaras dengan Hub Utama
$catHexColors = [
    1 => '#1554D1', 2 => '#D9531E', 3 => '#059669', 4 => '#6D28D9',
    5 => '#D97706', 6 => '#0E7490', 7 => '#DC2626', 8 => '#0F766E',
    9 => '#BE185D', 10 => '#E11D48', 11 => '#4338CA',
];
$catRows = $pdo->query("SELECT id, name, short_title FROM monitoring_categories ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
$catMap = [];
foreach ($catRows as $cr) $catMap[(int)$cr['id']] = $cr;

// Ambil semua SPT pegawai selama 1 tahun
$personalSpts = getPersonalYearSpts($pdo, $targetUser, $selectedYear);
$uniqueDutyDays = [];
foreach ($personalSpts as &$ps) {
    $cids = json_decode((string)($ps['category_ids'] ?? '[]'), true);
    if (!is_array($cids) || empty($cids)) {
        $cids = !empty($ps['category_id']) ? [(int)$ps['category_id']] : [1];
    }
    $ps['primary_cat_id'] = (int)$cids[0];
    $ps['color'] = $catHexColors[$ps['primary_cat_id']] ?? '#1554D1';
    $ps['cat_names'] = array_values(array_filter(array_map(static fn($cid) => $catMap[(int)$cid]['short_title'] ?? ($catMap[(int)$cid]['name'] ?? ''), $cids)));

    $s = substr((string)$ps['start_date'], 0, 10);
    $e = substr((string)($ps['end_date'] ?: $s), 0, 10);
    if ($s && $e) {
        $cur = strtotime($s);
        $endTs = strtotime($e);
        while ($cur && $endTs && $cur <= $endTs) {
            $uniqueDutyDays[date('Y-m-d', $cur)] = true;
            $cur = strtotime('+1 day', $cur);
        }
    }
}
unset($ps);

// Ambil Agenda Pribadi & To-Do List (hanya milik sendiri saat membuka kalender sendiri)
$personalEvents = [];
$personalTodos = [];
if ($isOwnCalendar) {
    $yrColEv = function_exists('sqlYear') ? sqlYear('event_date') : "strftime('%Y', event_date)";
    $stEv = $pdo->prepare("SELECT * FROM personal_calendar_events WHERE user_id = ? AND {$yrColEv} = ? ORDER BY event_date ASC, id ASC");
    $stEv->execute([$loggedUid, (string)$selectedYear]);
    $personalEvents = $stEv->fetchAll(PDO::FETCH_ASSOC);

    $yrColTd = function_exists('sqlYear') ? sqlYear('todo_date') : "strftime('%Y', todo_date)";
    $stTd = $pdo->prepare("SELECT * FROM personal_todos WHERE user_id = ? AND {$yrColTd} = ? ORDER BY is_done ASC, todo_date ASC, CASE priority WHEN 'high' THEN 1 WHEN 'normal' THEN 2 ELSE 3 END, id DESC");
    $stTd->execute([$loggedUid, (string)$selectedYear]);
    $personalTodos = $stTd->fetchAll(PDO::FETCH_ASSOC);
}

$totalTodos = count($personalTodos);
$doneTodos = count(array_filter($personalTodos, static fn($t) => (int)$t['is_done'] === 1));
$todayStr = date('Y-m-d');
$defaultFocusDate = (substr($todayStr, 0, 4) === (string)$selectedYear) ? $todayStr : ($selectedYear . '-01-01');

$pageTitle = 'Kalender Pribadi & To-Do Harian';
require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<style>
.pkcal-kpi {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    padding: 14px 16px;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
}
.pkcal-year-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
}
@media (max-width: 1199px) {
    .pkcal-year-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 575px) {
    .pkcal-year-grid { grid-template-columns: 1fr; }
}
.pkcal-month-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 10px;
}
.pkcal-month-title {
    font-size: 12.5px;
    font-weight: 800;
    color: #0f172a;
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 6px;
}
.pkcal-wdays, .pkcal-days {
    display: grid;
    grid-template-columns: repeat(7, minmax(0, 1fr));
    gap: 2px;
    text-align: center;
}
.pkcal-wdays span {
    font-size: 9.5px;
    font-weight: 700;
    color: #94a3b8;
    padding-bottom: 2px;
}
.pkcal-day {
    position: relative;
    height: 28px;
    border-radius: 7px;
    font-size: 11px;
    font-weight: 600;
    color: #334155;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    border: 1px solid transparent;
    transition: transform .1s ease, box-shadow .1s ease;
    user-select: none;
}
.pkcal-day:hover {
    background: #f1f5f9;
    transform: scale(1.05);
}
.pkcal-day.is-empty { cursor: default; pointer-events: none; }
.pkcal-day.has-spt {
    color: #fff;
    font-weight: 700;
}
.pkcal-day.is-today {
    outline: 2px solid #0ea5e9;
    outline-offset: -2px;
}
.pkcal-day.is-selected {
    box-shadow: 0 0 0 2px #0f172a inset;
}
.pkcal-day-dots {
    position: absolute;
    bottom: 2px;
    left: 50%;
    transform: translateX(-50%);
    display: flex;
    gap: 2px;
}
.pkcal-dot {
    width: 4px;
    height: 4px;
    border-radius: 50%;
}
.pkcal-sticky-panel {
    position: sticky;
    top: 84px;
}
.todo-item-row {
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 9px 11px;
    background: #fff;
    transition: background .15s ease, opacity .15s ease;
}
.todo-item-row.is-done {
    background: #f8fafc;
    opacity: 0.72;
}
.todo-item-row.is-done .todo-title-text {
    text-decoration: line-through;
    color: #64748b;
}
</style>

<div class="content-body">
    <div class="container-fluid">
        <!-- Header Bar -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h4 class="fw-bold mb-0 text-dark">
                    <i class="fa-solid fa-calendar-check text-primary me-2"></i>Kalender Pribadi &amp; To-Do Harian
                </h4>
                <div class="fs-12 text-muted mt-1">
                    Pantau seluruh kegiatan dinas selama 1 tahun &amp; catat pekerjaan harian Anda — <strong><?= htmlspecialchars($targetUser['name']) ?></strong>
                </div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <?php if ($canViewOthers && !empty($allEmployees)): ?>
                    <select class="form-select form-select-sm rounded-pill" style="min-width: 210px;" onchange="window.location.href='?year=<?= $selectedYear ?>&uid=' + this.value">
                        <?php foreach ($allEmployees as $emp): ?>
                            <option value="<?= (int)$emp['id'] ?>" <?= (int)$emp['id'] === $targetUid ? 'selected' : '' ?>>
                                <?= htmlspecialchars($emp['name']) ?><?= (int)$emp['id'] === $loggedUid ? ' (Saya)' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
                <div class="btn-group btn-group-sm">
                    <a href="?year=2026&uid=<?= $targetUid ?>" class="btn <?= $selectedYear === 2026 ? 'btn-primary' : 'btn-outline-primary' ?> fw-bold px-3">2026</a>
                    <a href="?year=2027&uid=<?= $targetUid ?>" class="btn <?= $selectedYear === 2027 ? 'btn-primary' : 'btn-outline-primary' ?> fw-bold px-3">2027</a>
                </div>
                <?php if ($isOwnCalendar): ?>
                    <button type="button" class="btn btn-sm btn-success rounded-pill px-3 fw-bold" data-bs-toggle="modal" data-bs-target="#modalAddPersonalEvent">
                        <i class="fa-solid fa-plus me-1"></i> Agenda Pribadi
                    </button>
                <?php endif; ?>
            </div>
        </div>

        <!-- 4 KPI Cards -->
        <div class="row g-3 mb-3">
            <div class="col-6 col-xl-3">
                <div class="pkcal-kpi">
                    <div class="fs-11 text-muted fw-semibold">Total SPT Tahun <?= $selectedYear ?></div>
                    <div class="fs-22 fw-bold text-primary mt-1"><?= count($personalSpts) ?> <span class="fs-12 fw-normal text-muted">SPT</span></div>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="pkcal-kpi">
                    <div class="fs-11 text-muted fw-semibold">Total Hari Tugas Lapangan</div>
                    <div class="fs-22 fw-bold text-success mt-1"><?= count($uniqueDutyDays) ?> <span class="fs-12 fw-normal text-muted">Hari</span></div>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="pkcal-kpi">
                    <div class="fs-11 text-muted fw-semibold">To-Do Pekerjaan Harian</div>
                    <div class="fs-22 fw-bold text-warning mt-1" id="kpiTodoRatio">
                        <?= $isOwnCalendar ? ($doneTodos . ' / ' . $totalTodos) : 'Privat' ?>
                    </div>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="pkcal-kpi">
                    <div class="fs-11 text-muted fw-semibold">Agenda / Catatan Pribadi</div>
                    <div class="fs-22 fw-bold text-info mt-1" id="kpiEventCount">
                        <?= $isOwnCalendar ? count($personalEvents) : 'Privat' ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3">
            <!-- LEFT: KALENDER 1 TAHUN PENUH + REKAP SPT SAYA -->
            <div class="col-xl-8">
                <div class="card border-0 shadow-sm mb-3" style="border-radius: 16px;">
                    <div class="card-header bg-white border-bottom py-2.5 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div class="fw-bold fs-14 text-dark">
                            <i class="fa-solid fa-calendar-week text-primary me-2"></i>Peta Kegiatan 1 Tahun (<?= $selectedYear ?>)
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-3 fs-11 text-muted">
                            <span><span class="d-inline-block rounded-circle me-1" style="width:9px;height:9px;background:#1554D1;"></span>SPT Dinas</span>
                            <span><span class="d-inline-block rounded-circle me-1" style="width:9px;height:9px;background:#0ea5e9;"></span>Agenda Pribadi</span>
                            <span><span class="d-inline-block rounded-circle me-1" style="width:9px;height:9px;background:#f59e0b;"></span>To-Do Harian</span>
                        </div>
                    </div>
                    <div class="card-body p-3">
                        <div class="pkcal-year-grid" id="pkcalYearGrid"></div>
                    </div>
                </div>

                <!-- Rekap Penugasan SPT 1 Tahun -->
                <div class="card border-0 shadow-sm" style="border-radius: 16px;">
                    <div class="card-header bg-white border-bottom py-2.5 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div class="fw-bold fs-14 text-dark">
                            <i class="fa-solid fa-list-check text-success me-2"></i>Daftar Penugasan SPT Tahun <?= $selectedYear ?> (<?= count($personalSpts) ?>)
                        </div>
                        <input type="text" id="sptPersonalSearch" class="form-control form-control-sm rounded-pill" style="width: 210px;" placeholder="Cari SPT / uraian / lokasi..." oninput="filterPersonalSpts()">
                    </div>
                    <div class="table-responsive" style="max-height: 360px; overflow: auto;">
                        <table class="table table-sm table-hover align-middle mb-0 fs-12" id="personalSptTable">
                            <thead class="table-light sticky-top">
                                <tr>
                                    <th style="width: 40px;" class="text-center">No</th>
                                    <th style="min-width: 155px;">Nomor SPT</th>
                                    <th style="min-width: 115px;">Tanggal</th>
                                    <th style="min-width: 220px;">Kegiatan / Uraian</th>
                                    <th style="min-width: 140px;">Peran / Tim</th>
                                    <th style="min-width: 120px;">Lokasi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($personalSpts)): ?>
                                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada data penugasan SPT untuk tahun <?= $selectedYear ?>.</td></tr>
                                <?php else: foreach ($personalSpts as $i => $ps):
                                    $sDt = substr((string)$ps['start_date'], 0, 10);
                                    $eDt = substr((string)($ps['end_date'] ?: $sDt), 0, 10);
                                    $blob = strtolower(($ps['spt_number'] ?? '') . ' ' . ($ps['title'] ?? '') . ' ' . ($ps['location'] ?? '') . ' ' . ($ps['personal_role'] ?? ''));
                                ?>
                                    <tr class="personal-spt-row" data-search="<?= htmlspecialchars($blob) ?>" style="cursor: pointer;" onclick="selectCalendarDate('<?= htmlspecialchars($sDt) ?>')">
                                        <td class="text-center fw-bold"><?= $i + 1 ?></td>
                                        <td class="font-monospace fw-semibold text-primary text-nowrap"><?= htmlspecialchars($ps['spt_number'] ?: '-') ?></td>
                                        <td class="font-monospace text-nowrap fs-11">
                                            <?= htmlspecialchars(date('d/m/Y', strtotime($sDt))) ?>
                                            <?php if ($eDt && $eDt !== $sDt): ?>
                                                <br><span class="text-muted">s.d. <?= htmlspecialchars(date('d/m/Y', strtotime($eDt))) ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="fw-semibold text-dark" style="line-height:1.3;"><?= htmlspecialchars($ps['title'] ?: '-') ?></div>
                                            <div class="d-flex flex-wrap gap-1 mt-1">
                                                <?php foreach ($ps['cat_names'] as $cn): ?>
                                                    <span class="badge rounded-1 px-1.5 py-0.5 fs-9.5 text-white" style="background: <?= htmlspecialchars($ps['color']) ?>;"><?= htmlspecialchars($cn) ?></span>
                                                <?php endforeach; ?>
                                            </div>
                                        </td>
                                        <td><span class="badge bg-primary bg-opacity-10 text-primary fw-semibold"><?= htmlspecialchars($ps['personal_role'] ?? 'Pelaksana') ?></span></td>
                                        <td><?= htmlspecialchars($ps['location'] ?: '-') ?></td>
                                    </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- RIGHT: DETAIL TANGGAL + TO-DO LIST PEKERJAAN HARIAN -->
            <div class="col-xl-4">
                <div class="pkcal-sticky-panel d-flex flex-column gap-3">
                    <!-- Detail Tanggal Terpilih -->
                    <div class="card border-0 shadow-sm" style="border-radius: 16px;">
                        <div class="card-header bg-white border-bottom py-2.5 px-3 d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fs-10 text-uppercase fw-bold text-primary">Agenda Tanggal Terpilih</div>
                                <div class="fw-bold fs-14 text-dark" id="selectedDateHeading">-</div>
                            </div>
                            <button type="button" class="btn btn-xs btn-outline-primary rounded-pill px-2.5 fw-semibold" onclick="selectCalendarDate('<?= $defaultFocusDate ?>')">Hari Ini</button>
                        </div>
                        <div class="card-body p-3" id="selectedDateActivities" style="max-height: 260px; overflow-y: auto;">
                            <div class="text-muted fs-12">Klik tanggal pada kalender untuk melihat rincian kegiatan.</div>
                        </div>
                    </div>

                    <!-- To-Do List Harian -->
                    <div class="card border-0 shadow-sm" style="border-radius: 16px;">
                        <div class="card-header bg-white border-bottom py-2.5 px-3 d-flex justify-content-between align-items-center">
                            <div class="fw-bold fs-14 text-dark">
                                <i class="fa-solid fa-square-check text-warning me-2"></i>To-Do List Pekerjaan Harian
                            </div>
                            <?php if ($isOwnCalendar): ?>
                                <span class="badge rounded-pill bg-warning bg-opacity-15 text-dark fs-11 fw-bold" id="todoPanelCount">0</span>
                            <?php endif; ?>
                        </div>
                        <div class="card-body p-3">
                            <?php if (!$isOwnCalendar): ?>
                                <div class="alert alert-light border fs-12 mb-0">
                                    <i class="fa-solid fa-lock me-1 text-muted"></i> To-Do List harian bersifat pribadi milik masing-masing pegawai.
                                </div>
                            <?php else: ?>
                                <form id="quickTodoForm" onsubmit="return submitQuickTodo(event)" class="mb-3">
                                    <div class="input-group input-group-sm mb-2">
                                        <input type="text" id="todoTitleInput" class="form-control" placeholder="Tambah catatan pekerjaan harian..." required>
                                        <button type="submit" class="btn btn-primary fw-bold px-3">
                                            <i class="fa-solid fa-plus"></i>
                                        </button>
                                    </div>
                                    <div class="d-flex gap-2">
                                        <input type="date" id="todoDateInput" class="form-control form-control-sm" value="<?= htmlspecialchars($defaultFocusDate) ?>">
                                        <select id="todoPriorityInput" class="form-select form-select-sm" style="max-width: 125px;">
                                            <option value="normal">Normal</option>
                                            <option value="high">Penting</option>
                                            <option value="low">Santai</option>
                                        </select>
                                    </div>
                                </form>

                                <div class="btn-group btn-group-sm w-100 mb-2" role="group">
                                    <button type="button" class="btn btn-primary fw-semibold todo-filter-btn" data-filter="date" onclick="setTodoFilter('date', this)">Tanggal Ini</button>
                                    <button type="button" class="btn btn-outline-primary fw-semibold todo-filter-btn" data-filter="pending" onclick="setTodoFilter('pending', this)">Belum Selesai</button>
                                    <button type="button" class="btn btn-outline-primary fw-semibold todo-filter-btn" data-filter="all" onclick="setTodoFilter('all', this)">Semua</button>
                                </div>

                                <div id="todoListContainer" class="d-flex flex-column gap-2" style="max-height: 330px; overflow-y: auto;"></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($isOwnCalendar): ?>
<!-- Modal Tambah Agenda Pribadi -->
<div class="modal fade" id="modalAddPersonalEvent" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold fs-15"><i class="fa-solid fa-calendar-plus text-success me-2"></i>Tambah Agenda Pribadi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form id="personalEventForm" onsubmit="return submitPersonalEvent(event)">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fs-12 fw-bold">Judul Agenda / Kegiatan</label>
                        <input type="text" id="evTitleInput" class="form-control" placeholder="Contoh: Rapat Tim / Susun Laporan Akhir" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label fs-12 fw-bold">Tanggal Mulai</label>
                            <input type="date" id="evStartInput" class="form-control" value="<?= htmlspecialchars($defaultFocusDate) ?>" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label fs-12 fw-bold">Tanggal Selesai</label>
                            <input type="date" id="evEndInput" class="form-control" value="<?= htmlspecialchars($defaultFocusDate) ?>">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fs-12 fw-bold">Kategori</label>
                        <select id="evCatInput" class="form-select">
                            <option value="pribadi">Catatan Pribadi</option>
                            <option value="rapat">Rapat / Koordinasi</option>
                            <option value="deadline">Deadline Laporan</option>
                            <option value="cuti">Cuti / Izin / WFH</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label fs-12 fw-bold">Keterangan (Opsional)</label>
                        <textarea id="evDescInput" class="form-control" rows="2" placeholder="Detail singkat..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-light btn-sm px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success btn-sm px-3 fw-bold">Simpan Agenda</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
const PK_YEAR = <?= (int)$selectedYear ?>;
const PK_TODAY = <?= json_encode($todayStr) ?>;
const PK_IS_OWN = <?= $isOwnCalendar ? 'true' : 'false' ?>;
const PK_SPTS = <?= json_encode(array_map(static function ($s) {
    return [
        'id' => (int)$s['id'],
        'spt_number' => (string)($s['spt_number'] ?? ''),
        'title' => (string)($s['title'] ?? ''),
        'location' => (string)($s['location'] ?? ''),
        'start_date' => substr((string)($s['start_date'] ?? ''), 0, 10),
        'end_date' => substr((string)($s['end_date'] ?: $s['start_date'] ?? ''), 0, 10),
        'role' => (string)($s['personal_role'] ?? 'Pelaksana'),
        'color' => (string)($s['color'] ?? '#1554D1'),
        'cats' => $s['cat_names'] ?? [],
    ];
}, $personalSpts), JSON_UNESCAPED_UNICODE) ?>;
let PK_EVENTS = <?= json_encode($personalEvents, JSON_UNESCAPED_UNICODE) ?>;
let PK_TODOS = <?= json_encode($personalTodos, JSON_UNESCAPED_UNICODE) ?>;
let selectedCalDate = <?= json_encode($defaultFocusDate) ?>;
let activeTodoFilter = 'date';

const MONTHS_ID = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
const DAYS_ID = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];

function escHtml(str) {
    return String(str || '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
}

function getItemsForDate(dateStr) {
    const spts = PK_SPTS.filter(s => s.start_date && dateStr >= s.start_date && dateStr <= (s.end_date || s.start_date));
    const events = PK_EVENTS.filter(e => e.event_date && dateStr >= e.event_date && dateStr <= (e.end_date || e.event_date));
    const todos = PK_TODOS.filter(t => t.todo_date === dateStr);
    return { spts, events, todos };
}

function renderYearCalendar() {
    const grid = document.getElementById('pkcalYearGrid');
    if (!grid) return;
    let html = '';
    for (let m = 0; m < 12; m++) {
        const firstDay = new Date(PK_YEAR, m, 1);
        const daysInMonth = new Date(PK_YEAR, m + 1, 0).getDate();
        const startPad = (firstDay.getDay() + 6) % 7; // Senin = 0
        let monthSptCount = 0;
        const mPrefix = PK_YEAR + '-' + String(m + 1).padStart(2, '0');
        PK_SPTS.forEach(s => {
            if ((s.start_date || '').startsWith(mPrefix) || (s.end_date || '').startsWith(mPrefix)) monthSptCount++;
        });

        html += `<div class="pkcal-month-card">
            <div class="pkcal-month-title">
                <span>${MONTHS_ID[m]}</span>
                ${monthSptCount > 0 ? `<span class="badge bg-primary bg-opacity-10 text-primary fs-9.5">${monthSptCount} SPT</span>` : ''}
            </div>
            <div class="pkcal-wdays"><span>Sn</span><span>Sl</span><span>Rb</span><span>Km</span><span>Jm</span><span>Sb</span><span>Mg</span></div>
            <div class="pkcal-days">`;
        for (let p = 0; p < startPad; p++) html += `<div class="pkcal-day is-empty"></div>`;
        for (let d = 1; d <= daysInMonth; d++) {
            const ds = mPrefix + '-' + String(d).padStart(2, '0');
            const info = getItemsForDate(ds);
            const hasSpt = info.spts.length > 0;
            const hasEv = info.events.length > 0;
            const hasTodo = info.todos.some(t => Number(t.is_done) === 0);
            const bgStyle = hasSpt ? `background: ${escHtml(info.spts[0].color)};` : '';
            const cls = [
                'pkcal-day',
                hasSpt ? 'has-spt' : '',
                ds === PK_TODAY ? 'is-today' : '',
                ds === selectedCalDate ? 'is-selected' : ''
            ].filter(Boolean).join(' ');
            let dots = '';
            if (hasEv || hasTodo) {
                dots = `<span class="pkcal-day-dots">
                    ${hasEv ? '<span class="pkcal-dot" style="background:#0ea5e9;"></span>' : ''}
                    ${hasTodo ? '<span class="pkcal-dot" style="background:#f59e0b;"></span>' : ''}
                </span>`;
            }
            html += `<div class="${cls}" style="${bgStyle}" onclick="selectCalendarDate('${ds}')" title="${ds}">${d}${dots}</div>`;
        }
        html += `</div></div>`;
    }
    grid.innerHTML = html;
}

function selectCalendarDate(dateStr) {
    selectedCalDate = dateStr;
    const tdInput = document.getElementById('todoDateInput');
    if (tdInput) tdInput.value = dateStr;
    const evStart = document.getElementById('evStartInput');
    const evEnd = document.getElementById('evEndInput');
    if (evStart) evStart.value = dateStr;
    if (evEnd) evEnd.value = dateStr;
    renderYearCalendar();
    renderSelectedDatePanel();
    if (PK_IS_OWN && activeTodoFilter === 'date') renderTodoList();
}

function renderSelectedDatePanel() {
    const head = document.getElementById('selectedDateHeading');
    const body = document.getElementById('selectedDateActivities');
    if (!head || !body) return;
    const dtObj = new Date(selectedCalDate + 'T00:00:00');
    head.textContent = `${DAYS_ID[dtObj.getDay()]}, ${dtObj.getDate()} ${MONTHS_ID[dtObj.getMonth()]} ${dtObj.getFullYear()}`;
    const info = getItemsForDate(selectedCalDate);

    let html = '';
    if (info.spts.length === 0 && info.events.length === 0) {
        html = `<div class="text-muted fs-12 text-center py-3">Tidak ada SPT atau agenda pribadi pada tanggal ini.</div>`;
    } else {
        info.spts.forEach(s => {
            html += `<div class="p-2.5 rounded-3 border mb-2" style="border-left: 4px solid ${escHtml(s.color)} !important; background:#f8fafc;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="font-monospace fw-bold fs-11 text-primary">${escHtml(s.spt_number)}</span>
                    <span class="badge bg-primary bg-opacity-10 text-primary fs-10">${escHtml(s.role)}</span>
                </div>
                <div class="fw-semibold fs-12 text-dark">${escHtml(s.title)}</div>
                <div class="fs-11 text-muted mt-1"><i class="fa-solid fa-location-dot me-1"></i>${escHtml(s.location || '-')}</div>
            </div>`;
        });
        info.events.forEach(ev => {
            html += `<div class="p-2.5 rounded-3 border mb-2" style="border-left: 4px solid #0ea5e9 !important; background:#f0f9ff;">
                <div class="d-flex justify-content-between align-items-center">
                    <span class="badge bg-info text-white fs-10 text-uppercase">${escHtml(ev.category)}</span>
                    ${PK_IS_OWN ? `<button type="button" class="btn btn-xs text-danger p-0 border-0 bg-transparent" onclick="deletePersonalEvent(${ev.id})" title="Hapus agenda"><i class="fa-solid fa-trash-can"></i></button>` : ''}
                </div>
                <div class="fw-semibold fs-12 text-dark mt-1">${escHtml(ev.title)}</div>
                ${ev.description ? `<div class="fs-11 text-muted mt-1">${escHtml(ev.description)}</div>` : ''}
            </div>`;
        });
    }
    body.innerHTML = html;
}

function setTodoFilter(f, btn) {
    activeTodoFilter = f;
    document.querySelectorAll('.todo-filter-btn').forEach(b => {
        b.className = b === btn ? 'btn btn-primary fw-semibold todo-filter-btn' : 'btn btn-outline-primary fw-semibold todo-filter-btn';
    });
    renderTodoList();
}

function renderTodoList() {
    const container = document.getElementById('todoListContainer');
    const countBadge = document.getElementById('todoPanelCount');
    const kpiRatio = document.getElementById('kpiTodoRatio');
    if (!container) return;

    const totalAll = PK_TODOS.length;
    const doneAll = PK_TODOS.filter(t => Number(t.is_done) === 1).length;
    if (kpiRatio) kpiRatio.textContent = `${doneAll} / ${totalAll}`;

    let list = PK_TODOS.slice();
    if (activeTodoFilter === 'date') list = list.filter(t => t.todo_date === selectedCalDate);
    else if (activeTodoFilter === 'pending') list = list.filter(t => Number(t.is_done) === 0);

    if (countBadge) countBadge.textContent = list.length;

    if (list.length === 0) {
        container.innerHTML = `<div class="text-center text-muted fs-12 py-3">Belum ada catatan pekerjaan untuk filter ini.</div>`;
        return;
    }
    const prioBadge = {
        high: '<span class="badge bg-danger bg-opacity-10 text-danger fs-9.5">Penting</span>',
        normal: '<span class="badge bg-primary bg-opacity-10 text-primary fs-9.5">Normal</span>',
        low: '<span class="badge bg-secondary bg-opacity-10 text-secondary fs-9.5">Santai</span>',
    };
    container.innerHTML = list.map(t => {
        const isDone = Number(t.is_done) === 1;
        return `<div class="todo-item-row ${isDone ? 'is-done' : ''}">
            <div class="d-flex align-items-start gap-2">
                <input type="checkbox" class="form-check-input mt-1 flex-shrink-0" ${isDone ? 'checked' : ''} onchange="toggleTodoItem(${t.id})" style="cursor:pointer;">
                <div class="flex-grow-1 overflow-hidden">
                    <div class="todo-title-text fs-12 fw-semibold text-dark">${escHtml(t.title)}</div>
                    <div class="d-flex flex-wrap align-items-center gap-1.5 mt-1">
                        ${prioBadge[t.priority] || prioBadge.normal}
                        <span class="font-monospace fs-10 text-muted">${escHtml(t.todo_date)}</span>
                    </div>
                </div>
                <button type="button" class="btn btn-xs text-danger p-0 border-0 bg-transparent flex-shrink-0" onclick="deleteTodoItem(${t.id})" title="Hapus"><i class="fa-solid fa-xmark"></i></button>
            </div>
        </div>`;
    }).join('');
}

async function postPersonalAjax(payload) {
    const fd = new FormData();
    fd.append('ajax', '1');
    Object.keys(payload).forEach(k => fd.append(k, payload[k]));
    const res = await fetch('kalender_pribadi.php', { method: 'POST', body: fd, headers: { 'Accept': 'application/json' } });
    const data = await res.json();
    if (!res.ok || !data.ok) throw new Error(data.error || 'Gagal memproses permintaan.');
    return data;
}

async function submitQuickTodo(e) {
    e.preventDefault();
    const titleEl = document.getElementById('todoTitleInput');
    const dateEl = document.getElementById('todoDateInput');
    const prioEl = document.getElementById('todoPriorityInput');
    try {
        const res = await postPersonalAjax({
            action: 'add_todo',
            title: titleEl.value.trim(),
            todo_date: dateEl.value || selectedCalDate,
            priority: prioEl.value || 'normal',
        });
        PK_TODOS.unshift(res.item);
        titleEl.value = '';
        if (dateEl.value && dateEl.value !== selectedCalDate && activeTodoFilter === 'date') {
            selectedCalDate = dateEl.value;
        }
        renderYearCalendar();
        renderTodoList();
    } catch (err) {
        alert(err.message);
    }
    return false;
}

async function toggleTodoItem(id) {
    try {
        const res = await postPersonalAjax({ action: 'toggle_todo', id });
        const item = PK_TODOS.find(t => Number(t.id) === Number(id));
        if (item) item.is_done = res.is_done;
        renderYearCalendar();
        renderTodoList();
    } catch (err) {
        alert(err.message);
    }
}

async function deleteTodoItem(id) {
    try {
        await postPersonalAjax({ action: 'delete_todo', id });
        PK_TODOS = PK_TODOS.filter(t => Number(t.id) !== Number(id));
        renderYearCalendar();
        renderTodoList();
    } catch (err) {
        alert(err.message);
    }
}

async function submitPersonalEvent(e) {
    e.preventDefault();
    try {
        const res = await postPersonalAjax({
            action: 'add_event',
            title: document.getElementById('evTitleInput').value.trim(),
            event_date: document.getElementById('evStartInput').value,
            end_date: document.getElementById('evEndInput').value,
            category: document.getElementById('evCatInput').value,
            description: document.getElementById('evDescInput').value.trim(),
        });
        PK_EVENTS.push(res.item);
        document.getElementById('evTitleInput').value = '';
        document.getElementById('evDescInput').value = '';
        const kpiEv = document.getElementById('kpiEventCount');
        if (kpiEv) kpiEv.textContent = PK_EVENTS.length;
        const modalEl = document.getElementById('modalAddPersonalEvent');
        if (modalEl && window.bootstrap) bootstrap.Modal.getInstance(modalEl)?.hide();
        selectCalendarDate(res.item.event_date);
    } catch (err) {
        alert(err.message);
    }
    return false;
}

async function deletePersonalEvent(id) {
    if (!confirm('Hapus agenda pribadi ini?')) return;
    try {
        await postPersonalAjax({ action: 'delete_event', id });
        PK_EVENTS = PK_EVENTS.filter(ev => Number(ev.id) !== Number(id));
        const kpiEv = document.getElementById('kpiEventCount');
        if (kpiEv) kpiEv.textContent = PK_EVENTS.length;
        renderYearCalendar();
        renderSelectedDatePanel();
    } catch (err) {
        alert(err.message);
    }
}

function filterPersonalSpts() {
    const q = (document.getElementById('sptPersonalSearch')?.value || '').toLowerCase().trim();
    document.querySelectorAll('#personalSptTable tbody tr.personal-spt-row').forEach(r => {
        r.style.display = (!q || (r.getAttribute('data-search') || '').includes(q)) ? '' : 'none';
    });
}

document.addEventListener('DOMContentLoaded', function() {
    renderYearCalendar();
    renderSelectedDatePanel();
    if (PK_IS_OWN) renderTodoList();
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
