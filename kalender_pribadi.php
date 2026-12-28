<?php
// kalender_pribadi.php — Kalender Pribadi Pegawai (Notion Calendar 3-Pane) & To-Do List Harian
require_once __DIR__ . '/includes/auth.php';
requireAuth();
require_once __DIR__ . '/includes/modules/personal_calendar_helper.php';
require_once __DIR__ . '/includes/modules/spt_gsheet_sync_helper.php';

$pdo = getDbConnection();
ensurePersonalCalendarTables($pdo);
$selectedYear = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
if ($selectedYear < 2025 || $selectedYear > 2028) $selectedYear = (int)date('Y');
$sptSyncSettings = getSptSyncSettings($pdo, $selectedYear);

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

$isOfficeScope = (isset($_GET['uid']) && $_GET['uid'] === 'office') || (isset($_GET['scope']) && $_GET['scope'] === 'office');
$targetUid = $loggedUid;
if (!$isOfficeScope && $canViewOthers && isset($_GET['uid']) && (int)$_GET['uid'] > 0) {
    $targetUid = (int)$_GET['uid'];
}
$allEmployees = [];
if ($canViewOthers) {
    $allEmployees = $pdo->query("SELECT id, name, nip, jabatan, role FROM users ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
}
$targetUser = $loggedUser;
if (!$isOfficeScope && $targetUid !== $loggedUid) {
    $stU = $pdo->prepare("SELECT id, name, nip, jabatan, role, avatar FROM users WHERE id = ?");
    $stU->execute([$targetUid]);
    $foundU = $stU->fetch(PDO::FETCH_ASSOC);
    if ($foundU) $targetUser = $foundU;
    else $targetUid = $loggedUid;
}
$isOwnCalendar = (!$isOfficeScope && $targetUid === $loggedUid);

$catHexColors = [
    1 => '#1554D1', 2 => '#D9531E', 3 => '#059669', 4 => '#6D28D9',
    5 => '#D97706', 6 => '#0E7490', 7 => '#DC2626', 8 => '#0F766E',
    9 => '#BE185D', 10 => '#E11D48', 11 => '#4338CA',
];
$catRows = $pdo->query("SELECT id, name, short_title FROM monitoring_categories ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
$catMap = [];
foreach ($catRows as $cr) $catMap[(int)$cr['id']] = $cr;

$personalSpts = $isOfficeScope ? getOfficeYearSpts($pdo, $selectedYear) : getPersonalYearSpts($pdo, $targetUser, $selectedYear);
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
if (!empty($personalSpts) && substr($todayStr, 0, 4) !== (string)$selectedYear) {
    $defaultFocusDate = substr((string)$personalSpts[0]['start_date'], 0, 10);
}

function formatSptPelaksanaForRecap(array $s): string {
    $leader = trim((string)($s['leader_name'] ?? ''));
    $membersRaw = trim((string)($s['member_names'] ?? ''));
    $title = (string)($s['title'] ?? '');
    $notes = (string)($s['notes'] ?? '');
    $isRutin = (stripos($notes, 'RUTIN') !== false)
        || (stripos($title, 'monitoring rutin') !== false)
        || (stripos($title, '15 Pita') !== false)
        || (strpos($membersRaw, '[Tim ') !== false)
        || (stripos($title, 'Kualitas Layanan') !== false && stripos($title, 'monitoring internal') !== false);

    if (!$isRutin) {
        $full = $leader;
        if ($membersRaw !== '') {
            $full .= ($full !== '' ? '; ' : '') . $membersRaw;
        }
        return $full !== '' ? $full : '-';
    }

    $firstName = static function (string $name): string {
        $base = trim(explode(',', trim($name))[0]);
        $base = preg_replace('/\s+/', ' ', $base);
        if ($base === '') return '';
        $parts = explode(' ', $base);
        return $parts[0];
    };

    if (strpos($membersRaw, '[Tim ') !== false) {
        $blocks = array_filter(array_map('trim', explode('|', $membersRaw)));
        $out = [];
        foreach ($blocks as $b) {
            $timHeader = '';
            if (preg_match('/^\[([^\]]+)\]\s*(.*)$/is', $b, $m)) {
                $timHeader = preg_replace('/\s+/', ' ', trim($m[1]));
                $rest = $m[2];
            } else {
                $rest = $b;
            }
            $names = [];
            if (preg_match('/Ketua:\s*([^;]+)/is', $rest, $km)) {
                $fn = $firstName($km[1]);
                if ($fn !== '') $names[] = $fn;
            }
            if (preg_match('/Anggota:\s*(.+)$/is', $rest, $am)) {
                foreach (explode(',', $am[1]) as $p) {
                    $fn = $firstName($p);
                    if ($fn !== '') $names[] = $fn;
                }
            }
            if (empty($names)) {
                foreach (preg_split('/[,;]+/', $rest) as $p) {
                    $fn = $firstName($p);
                    if ($fn !== '') $names[] = $fn;
                }
            }
            $out[] = ($timHeader !== '' ? $timHeader . ': ' : '') . implode(', ', $names);
        }
        return !empty($out) ? implode("\n", $out) : '-';
    }

    $allPeople = [];
    $seenFull = [];
    $addPerson = static function (string $p) use (&$allPeople, &$seenFull): void {
        $p = trim($p);
        if ($p === '') return;
        $key = strtolower(preg_replace('/\s+/', ' ', trim(explode(',', $p)[0])));
        if ($key === '' || isset($seenFull[$key])) return;
        $seenFull[$key] = true;
        $allPeople[] = $p;
    };
    if ($leader !== '') $addPerson($leader);
    if ($membersRaw !== '') {
        foreach (preg_split('/[,;]+/', $membersRaw) as $p) {
            $addPerson($p);
        }
    }
    $shortNames = [];
    foreach ($allPeople as $p) {
        $fn = $firstName($p);
        if ($fn !== '') $shortNames[] = $fn;
    }
    return !empty($shortNames) ? implode(', ', $shortNames) : '-';
}

function buildSptSubRowsForRecap(array $s, array $catHexColors): array {
    $membersRaw = trim((string)($s['member_names'] ?? ''));
    if (strpos($membersRaw, '[Tim ') === false) {
        return [];
    }
    $firstName = static function (string $name): string {
        $base = trim(explode(',', trim($name))[0]);
        $base = preg_replace('/\s+/', ' ', $base);
        if ($base === '') return '';
        return explode(' ', $base)[0];
    };
    $blocks = array_filter(array_map('trim', explode('|', $membersRaw)));
    $rows = [];
    foreach ($blocks as $b) {
        $timLabel = '';
        $uraian = '';
        $rest = $b;
        if (preg_match('/^\[([^\]]+)\]\s*(.*)$/is', $b, $m)) {
            $hdr = trim($m[1]);
            $rest = $m[2];
            if (preg_match('/^(Tim\s+\d+)\s*-\s*(.+)$/is', $hdr, $hm)) {
                $timLabel = trim($hm[1]);
                $uraian = trim($hm[2]);
            } else {
                $timLabel = $hdr;
                $uraian = trim((string)($s['title'] ?? '-'));
            }
        }
        $names = [];
        if (preg_match('/Ketua:\s*([^;]+)/is', $rest, $km)) {
            $fn = $firstName($km[1]);
            if ($fn !== '') $names[] = $fn;
        }
        if (preg_match('/Anggota:\s*(.+)$/is', $rest, $am)) {
            foreach (explode(',', $am[1]) as $p) {
                $fn = $firstName($p);
                if ($fn !== '') $names[] = $fn;
            }
        }
        if (empty($names)) {
            foreach (preg_split('/[,;]+/', $rest) as $p) {
                $fn = $firstName($p);
                if ($fn !== '') $names[] = $fn;
            }
        }
        $uLow = strtolower($uraian);
        if (strpos($uLow, 'hf') !== false) {
            $catName = 'Monitoring HF';
            $catColor = $catHexColors[5] ?? '#d97706';
        } elseif (strpos($uLow, 'qos') !== false || strpos($uLow, 'kualitas layanan') !== false) {
            $catName = 'Kualitas Layanan (QoS)';
            $catColor = $catHexColors[11] ?? '#0284c7';
        } elseif (strpos($uLow, 'apt') !== false || strpos($uLow, 'alat perangkat') !== false || strpos($uLow, 'perangkat telekomunikasi') !== false) {
            $catName = 'Monitoring APT';
            $catColor = $catHexColors[6] ?? '#059669';
        } else {
            $catName = 'Monitoring SFR';
            $catColor = $catHexColors[1] ?? '#1554D1';
        }
        $rows[] = [
            'uraian' => $uraian !== '' ? $uraian : (string)($s['title'] ?? '-'),
            'cat_name' => $catName,
            'cat_color' => $catColor,
            'pelaksana' => ($timLabel !== '' ? $timLabel . ' - ' : '') . implode(', ', $names),
        ];
    }
    return $rows;
}

$formattedSptsPayload = array_values(array_map(static function ($s) use ($catHexColors) {
    $sDt = substr((string)($s['start_date'] ?? ''), 0, 10);
    $eDt = substr((string)($s['end_date'] ?: $s['start_date'] ?? ''), 0, 10);
    $pelaksana = formatSptPelaksanaForRecap($s);
    return [
        'id' => (int)$s['id'],
        'spt_number' => (string)($s['spt_number'] ?? ''),
        'spt_file_url' => (string)($s['spt_file_url'] ?? ''),
        'spt_date' => !empty($s['spt_date']) ? date('d/m/Y', strtotime((string)$s['spt_date'])) : '-',
        'title' => (string)($s['title'] ?? ''),
        'location' => (string)($s['location'] ?? ''),
        'start_date' => $sDt,
        'end_date' => $eDt,
        'start_dmy' => $sDt !== '' ? date('d/m/Y', strtotime($sDt)) : '-',
        'end_dmy' => $eDt !== '' ? date('d/m/Y', strtotime($eDt)) : '-',
        'pelaksana' => $pelaksana !== '' ? $pelaksana : '-',
        'sub_rows' => buildSptSubRowsForRecap($s, $catHexColors),
        'role' => (string)($s['personal_role'] ?? 'Pelaksana'),
        'color' => (string)($s['color'] ?? '#1554D1'),
        'cats' => $s['cat_names'] ?? [],
    ];
}, $personalSpts));

// Fast AJAX payload for instant employee switching without reloading page
if (isset($_GET['ajax_uid']) && $_GET['ajax_uid'] === '1') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'ok' => true,
        'scope' => $isOfficeScope ? 'office' : 'personal',
        'uid' => $isOfficeScope ? 'office' : (int)$targetUid,
        'name' => $isOfficeScope ? 'Seluruh Tim Balmon Samarinda' : (string)$targetUser['name'],
        'year' => (int)$selectedYear,
        'spt_count' => count($personalSpts),
        'duty_days' => count($uniqueDutyDays),
        'is_own' => $isOwnCalendar,
        'spts' => $formattedSptsPayload,
        'events' => $personalEvents,
        'todos' => $personalTodos,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$pageTitle = 'Kalender Pribadi & To-Do Harian';
require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<style>
.ncal-shell {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 4px 20px rgba(15, 23, 42, 0.05);
    display: grid;
    grid-template-columns: 235px minmax(0, 1fr) 295px;
    min-height: 550px;
}
@media (max-width: 1199px) {
    .ncal-shell { grid-template-columns: 215px minmax(0, 1fr) 265px; }
}
@media (max-width: 991px) {
    .ncal-shell { grid-template-columns: 1fr; min-height: auto; }
    .ncal-left { display: none !important; }
    .ncal-topbar { padding: 8px 12px; gap: 6px; }
    #pkCalCanvas { overflow-x: auto; }
    .ncal-week-grid { min-width: 560px; }
    .ncal-right { border-left: 0 !important; border-top: 1px solid #e2e8f0; padding: 10px 12px; }
    #empSelectWrap { flex: 1 1 100%; width: 100%; }
    #empSelectWrap .ncal-emp-select { width: 100%; min-width: 0; }
    /* Mobile underline tabs */
    .mr-mob-utabs { display: flex; border-bottom: 1px solid #e2e8f0; margin-bottom: 10px; gap: 4px; }
    .mr-mob-utab {
        flex: 1 1 0;
        text-align: center;
        padding: 8px 6px;
        font-size: 12px;
        font-weight: 600;
        color: #64748b;
        background: transparent;
        border: 0;
        border-bottom: 2px solid transparent;
        white-space: nowrap;
        cursor: pointer;
    }
    .mr-mob-utab.is-active {
        color: #0070E0;
        font-weight: 700;
        border-bottom-color: #0070E0;
    }
    /* Mobile pane switching */
    body.mr-mob-pane-cal #sptRecapCard { display: none !important; }
    body.mr-mob-pane-cal #todoSideCard { display: none !important; }
    body.mr-mob-pane-cal .ncal-center[data-mode="day"] #pkCalCanvas { display: none !important; }
    body.mr-mob-pane-todo .ncal-left,
    body.mr-mob-pane-todo .ncal-center,
    body.mr-mob-pane-todo .ncal-search-box,
    body.mr-mob-pane-todo #selectedDateCard,
    body.mr-mob-pane-todo #sptRecapCard { display: none !important; }
    body.mr-mob-pane-todo .ncal-right { border-top: 0 !important; }
    body.mr-mob-pane-recap .ncal-shell { display: none !important; }
    body.mr-mob-pane-recap #sptRecapCard { display: block !important; }
}
.ncal-left {
    background: #f8fafc;
    border-right: 1px solid #e2e8f0;
    padding: 14px 12px;
    display: flex;
    flex-direction: column;
    gap: 14px;
}
.ncal-mini-hdr {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 12px;
    font-weight: 700;
    color: #0f172a;
    margin-bottom: 6px;
    padding: 0 2px;
}
.ncal-mini-nav {
    border: 0;
    background: transparent;
    color: #64748b;
    width: 22px;
    height: 22px;
    border-radius: 6px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
}
.ncal-mini-nav:hover { background: #e2e8f0; color: #0f172a; }
.ncal-mini-grid {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    gap: 1px;
    text-align: center;
}
.ncal-mini-wd {
    font-size: 9.5px;
    font-weight: 700;
    color: #94a3b8;
    padding: 2px 0 4px;
}
.ncal-mini-day {
    height: 24px;
    font-size: 11px;
    font-weight: 600;
    color: #334155;
    border-radius: 6px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    position: relative;
}
.ncal-mini-day:hover { background: #e2e8f0; }
.ncal-mini-day.is-out { color: #cbd5e1; }
.ncal-mini-day.is-week-hl { background: #e2e8f0; border-radius: 4px; }
.ncal-mini-day.is-selected { background: #ef4444 !important; color: #fff !important; font-weight: 800; border-radius: 6px; }
.ncal-mini-day.has-ev::after {
    content: '';
    position: absolute;
    bottom: 2px;
    width: 3px;
    height: 3px;
    border-radius: 50%;
    background: #3b82f6;
}
.ncal-mini-day.is-selected.has-ev::after { background: #fff; }
.ncal-cat-sec-title {
    font-size: 10px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: .04em;
    color: #94a3b8;
    margin-bottom: 6px;
}
.ncal-cat-item {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 4px 6px;
    border-radius: 7px;
    font-size: 11.5px;
    font-weight: 600;
    color: #334155;
    cursor: pointer;
    user-select: none;
}
.ncal-cat-item:hover { background: #eef2f7; }
.ncal-cat-box {
    width: 14px;
    height: 14px;
    border-radius: 4px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-size: 9px;
    flex-shrink: 0;
}
#personalSptTable {
    table-layout: fixed;
    width: 100%;
    min-width: 960px;
}
#personalSptTable th,
#personalSptTable td {
    white-space: normal !important;
    word-break: break-word;
    overflow-wrap: anywhere;
    vertical-align: top;
    padding: 0.45rem 0.5rem;
}
.ncal-center {
    display: flex;
    flex-direction: column;
    background: #ffffff;
    min-width: 0;
}
.ncal-topbar {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    padding: 12px 16px;
    border-bottom: 1px solid #e2e8f0;
}
.ncal-month-title {
    font-size: 18px;
    font-weight: 800;
    color: #0f172a;
    letter-spacing: -0.02em;
}
.ncal-ctrl-btn {
    border: 1px solid #e2e8f0;
    background: #fff;
    color: #334155;
    font-size: 11.5px;
    font-weight: 700;
    padding: 4px 10px;
    border-radius: 8px;
    cursor: pointer;
}
.ncal-ctrl-btn:hover { background: #f8fafc; }
.ncal-ctrl-btn.is-active { background: #0f172a; color: #fff; border-color: #0f172a; }
.ncal-week-grid {
    display: grid;
    grid-template-columns: repeat(7, minmax(0, 1fr));
    flex: 1;
}
.ncal-week-col {
    border-right: 1px solid #f1f5f9;
    display: flex;
    flex-direction: column;
    min-width: 0;
}
.ncal-week-col:last-child { border-right: 0; }
.ncal-week-col-hdr {
    padding: 8px 6px;
    text-align: center;
    border-bottom: 1px solid #e2e8f0;
    font-size: 11.5px;
    font-weight: 700;
    color: #64748b;
    cursor: pointer;
}
.ncal-week-col-hdr:hover { background: #f8fafc; }
.ncal-todo-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    padding: 14px;
}
.ncal-title-ico {
    width: 40px;
    height: 40px;
    border-radius: 12px;
    background: rgba(217, 119, 6, 0.12);
    color: #d97706;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    flex-shrink: 0;
}
.ncal-emp-select-wrap {
    position: relative;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    height: 34px;
    padding: 0 12px;
    background: #ffffff;
    border: 1px solid #dbe2ea;
    border-radius: 999px;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
}
.ncal-emp-select-wrap:focus-within {
    border-color: #d97706;
    box-shadow: 0 0 0 3px rgba(217, 119, 6, 0.12);
}
.ncal-emp-select-wrap > i {
    color: #64748b;
    font-size: 12.5px;
    flex-shrink: 0;
}
.ncal-emp-select-wrap .ncal-emp-caret {
    position: absolute;
    right: 12px;
    font-size: 10.5px;
    color: #475569;
    pointer-events: none;
}
body:not([data-theme-version="dark"]) .ncal-emp-select,
.ncal-emp-select {
    border: none !important;
    background: transparent !important;
    background-image: none !important;
    -webkit-appearance: none !important;
    -moz-appearance: none !important;
    appearance: none !important;
    box-shadow: none !important;
    font-size: 12.5px !important;
    font-weight: 600 !important;
    color: #0f172a !important;
    padding: 0 20px 0 0 !important;
    height: 32px !important;
    min-width: 215px;
    cursor: pointer;
    outline: none !important;
}
.ncal-todo-input-row {
    display: flex;
    align-items: stretch;
    gap: 6px;
    margin-bottom: 8px;
}
.ncal-todo-input-row .form-control {
    height: 36px;
    border-radius: 9px;
    border: 1px solid #dbe2ea;
    font-size: 12.5px;
    padding: 0 10px;
}
.ncal-todo-add-btn {
    width: 36px;
    height: 36px;
    border-radius: 9px;
    flex-shrink: 0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0;
}
.ncal-todo-meta-row {
    display: flex;
    align-items: center;
    gap: 6px;
}
.ncal-todo-meta-row input[type="date"],
.ncal-todo-meta-row select {
    height: 34px !important;
    min-height: 34px !important;
    border-radius: 9px !important;
    border: 1px solid #dbe2ea !important;
    font-size: 12px !important;
    background-color: #ffffff !important;
    color: #0f172a !important;
    padding: 0 10px !important;
    box-shadow: none !important;
}
.ncal-todo-meta-row input[type="date"] {
    flex: 1 1 auto;
    min-width: 0;
}
.ncal-todo-meta-row select {
    width: 102px !important;
    flex-shrink: 0;
}
.ncal-todo-tabs {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 4px;
    background: #f1f5f9;
    padding: 3px;
    border-radius: 10px;
    margin-bottom: 10px;
}
.todo-filter-btn {
    border: none !important;
    background: transparent !important;
    color: #64748b !important;
    font-size: 11.5px !important;
    font-weight: 700 !important;
    padding: 6px 4px !important;
    border-radius: 8px !important;
    cursor: pointer;
    transition: all 0.15s ease;
    box-shadow: none !important;
}
.todo-filter-btn.is-active {
    background: #ffffff !important;
    color: #0f172a !important;
    box-shadow: 0 1px 4px rgba(15, 23, 42, 0.08) !important;
}
.ncal-week-date-pill {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 22px;
    height: 22px;
    padding: 0 5px;
    border-radius: 6px;
    font-weight: 800;
    color: #0f172a;
    margin-left: 3px;
}
.ncal-week-col-hdr.is-active .ncal-week-date-pill {
    background: #ef4444;
    color: #fff;
}
.ncal-week-col-body {
    padding: 6px 5px;
    display: flex;
    flex-direction: column;
    gap: 5px;
    flex: 1;
    min-height: 430px;
    max-height: 490px;
    overflow-y: auto;
}
.ncal-ev-card {
    border-radius: 6px;
    padding: 5px 7px;
    font-size: 11px;
    line-height: 1.25;
    cursor: pointer;
    border-left: 3px solid var(--nc-c, #2563eb);
    background: var(--nc-bg, #eff6ff);
    color: #0f172a;
    transition: transform .1s ease, box-shadow .1s ease;
}
.ncal-ev-card:hover {
    transform: translateY(-1px);
    box-shadow: 0 2px 6px rgba(15, 23, 42, 0.1);
}
.ncal-right {
    background: #f8fafc;
    border-left: 1px solid #e2e8f0;
    padding: 12px 14px;
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.ncal-search-box { position: relative; }
.ncal-search-box i {
    position: absolute;
    left: 10px;
    top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
    font-size: 11.5px;
}
.ncal-search-box input {
    width: 100%;
    padding: 6px 10px 6px 28px;
    border-radius: 8px;
    border: 1px solid #e2e8f0;
    background: #fff;
    font-size: 12px;
    outline: none;
}
.ncal-search-box input:focus { border-color: #3b82f6; }
.todo-item-row {
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 7px 9px;
    background: #fff;
}
.todo-item-row.is-done {
    background: #f1f5f9;
    opacity: 0.7;
}
.todo-item-row.is-done .todo-title-text {
    text-decoration: line-through;
    color: #64748b;
}
.pkcal-year-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 10px;
    padding: 12px;
}
@media (max-width: 1199px) { .pkcal-year-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 575px) { .pkcal-year-grid { grid-template-columns: 1fr; } }
.pkcal-month-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 8px;
}
.pkcal-days {
    display: grid;
    grid-template-columns: repeat(7, minmax(0, 1fr));
    gap: 2px;
    text-align: center;
}
.pkcal-day {
    height: 24px;
    border-radius: 5px;
    font-size: 10.5px;
    font-weight: 600;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
}
.pkcal-day.has-spt { color: #fff; font-weight: 700; }
.pkcal-day.is-selected { box-shadow: 0 0 0 2px #0f172a inset; }
</style>

<div class="content-body">
    <div class="container-fluid">
        <!-- Unified Module Switcher + Year & Quick Actions -->
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2.5">
            <div class="d-inline-flex align-items-center gap-1 p-1 rounded-pill border bg-white shadow-xs">
                <button type="button" id="tabScopePersonal" onclick="switchCalendarScope('personal')" class="btn btn-sm <?= !$isOfficeScope ? 'btn-primary fw-bold' : 'btn-light fw-semibold text-muted' ?> rounded-pill px-2.5 px-lg-3 fs-12">
                    <i class="fa-solid fa-calendar-check me-1"></i><span class="d-none d-lg-inline">Kalender </span>Pribadi<span class="d-none d-lg-inline"> &amp; To-Do</span>
                </button>
                <button type="button" id="tabScopeOffice" onclick="switchCalendarScope('office')" class="btn btn-sm <?= $isOfficeScope ? 'btn-primary fw-bold' : 'btn-light fw-semibold text-muted' ?> rounded-pill px-2.5 px-lg-3 fs-12">
                    <i class="fa-solid fa-calendar-days me-1"></i><span class="d-none d-lg-inline">Jadwal SPT </span>Kantor
                </button>
            </div>
            <div class="d-inline-flex align-items-center gap-1.5">
                <div class="btn-group btn-group-sm">
                    <a href="?year=2026&uid=<?= $isOfficeScope ? 'office' : (int)$targetUid ?>" class="btn <?= $selectedYear === 2026 ? 'btn-primary' : 'btn-outline-primary' ?> fw-bold px-2.5 px-lg-3">2026</a>
                    <a href="?year=2027&uid=<?= $isOfficeScope ? 'office' : (int)$targetUid ?>" class="btn <?= $selectedYear === 2027 ? 'btn-primary' : 'btn-outline-primary' ?> fw-bold px-2.5 px-lg-3">2027</a>
                </div>
                <?php if ($isOwnCalendar || $canViewOthers): ?>
                    <button type="button" id="btnAddPersonalEvent" class="btn btn-sm btn-success rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 32px; height: 32px; padding: 0; <?= $isOwnCalendar ? '' : 'display: none !important;' ?>" data-bs-toggle="modal" data-bs-target="#modalAddPersonalEvent" title="Tambah Agenda Pribadi" aria-label="Tambah Agenda Pribadi">
                        <i class="fa-solid fa-plus"></i>
                    </button>
                <?php endif; ?>
                <div id="officeActionBtns" class="d-inline-flex align-items-center gap-1.5" style="<?= $isOfficeScope ? '' : 'display: none !important;' ?>">
                    <button type="button" class="btn btn-sm btn-outline-primary rounded-circle d-inline-flex align-items-center justify-content-center shadow-xs" style="width: 32px; height: 32px; padding: 0;" data-bs-toggle="modal" data-bs-target="#modalUpdateSptBulk" title="Update Data SPT" aria-label="Update Data SPT">
                        <i class="fa-solid fa-rotate"></i>
                    </button>
                    <a href="schedule_add.php" class="btn btn-sm btn-primary rounded-circle d-inline-flex align-items-center justify-content-center shadow-sm" style="width: 32px; height: 32px; padding: 0;" title="Tambah SPT" aria-label="Tambah SPT">
                        <i class="fa-solid fa-plus"></i>
                    </a>
                </div>
            </div>
        </div>

        <?php if (isset($_GET['bulk_updated'])): ?>
            <div class="alert alert-success alert-dismissible fade show border-0 shadow-xs py-2.5 px-3 mb-3 fs-12.5" role="alert">
                <i class="fa-solid fa-circle-check me-2"></i>Berhasil memperbarui <strong><?= (int)$_GET['bulk_updated'] ?></strong> data Surat Perintah Tugas (SPT).
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- Top Bar: Judul (Desktop) & Pemilih Pegawai -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2.5">
            <div class="d-none d-lg-flex align-items-center gap-2.5">
                <span class="ncal-title-ico">
                    <i class="fa-solid fa-calendar-check"></i>
                </span>
                <div>
                    <h4 class="fw-bold mb-0 text-dark lh-sm">Kalender &amp; Agenda Terpadu</h4>
                    <div class="fs-12 text-muted mt-0.5" id="calTargetSubtitle">
                        <?= htmlspecialchars($targetUser['name']) ?> &middot; <?= count($personalSpts) ?> SPT (<?= count($uniqueDutyDays) ?> Hari Tugas Tahun <?= $selectedYear ?>)
                    </div>
                </div>
            </div>
            <?php if ($canViewOthers && !empty($allEmployees)): ?>
                <div class="ncal-emp-select-wrap" id="empSelectWrap" title="Pilih Pegawai" style="<?= $isOfficeScope ? 'display:none;' : '' ?>">
                    <i class="fa-solid fa-user-tie"></i>
                    <select class="form-select form-select-sm no-bootstrap-select ncal-emp-select" id="empSelectDropdown" onchange="switchEmployeeCalendar(this.value)">
                        <?php foreach ($allEmployees as $emp): ?>
                            <option value="<?= (int)$emp['id'] ?>" <?= (int)$emp['id'] === $targetUid ? 'selected' : '' ?>>
                                <?= htmlspecialchars($emp['name']) ?><?= (int)$emp['id'] === $loggedUid ? ' (Saya)' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <i class="fa-solid fa-chevron-down ncal-emp-caret"></i>
                </div>
            <?php endif; ?>
        </div>

        <!-- Mobile Quick Underline Tabs (Only on < 992px) -->
        <div class="d-flex d-lg-none mr-mob-utabs" id="mobileCalPaneTabs">
            <button type="button" class="mr-mob-utab is-active" id="mobTabCal" onclick="setMobileCalPane('cal')">Jadwal</button>
            <button type="button" class="mr-mob-utab" id="mobTabTodo" onclick="setMobileCalPane('todo')" style="<?= $isOfficeScope ? 'display:none!important;' : '' ?>">To-Do Harian</button>
            <button type="button" class="mr-mob-utab" id="mobTabRecap" onclick="setMobileCalPane('recap')">Rekap (<?= count($personalSpts) ?>)</button>
        </div>

        <!-- 3-PANE NOTION CALENDAR WORKSPACE -->
        <div class="ncal-shell mb-3">
            <!-- LEFT PANE: Mini Calendar + Filter Jenis Kegiatan + Ringkasan -->
            <aside class="ncal-left">
                <div>
                    <div class="ncal-mini-hdr">
                        <span id="ncalMiniTitle">-</span>
                        <div class="d-flex align-items-center gap-1">
                            <button type="button" class="ncal-mini-nav" onclick="shiftCalPeriod(-1)" title="Sebelumnya"><i class="fa fa-chevron-left fs-9"></i></button>
                            <button type="button" class="ncal-mini-nav" onclick="shiftCalPeriod(1)" title="Berikutnya"><i class="fa fa-chevron-right fs-9"></i></button>
                        </div>
                    </div>
                    <div id="ncalMiniGrid"></div>
                </div>

                <div>
                    <div class="ncal-cat-sec-title">Kalender Saya</div>
                    <div class="d-flex flex-column gap-1 ncal-cat-list">
                        <label class="ncal-cat-item" onclick="toggleLayer('spt', event)">
                            <span class="ncal-cat-box" id="layerBoxSpt" style="background:#1554D1;"><i class="fa fa-check"></i></span>
                            <span class="flex-grow-1" id="layerLabelSpt"><?= $isOfficeScope ? 'SPT Kegiatan Kantor' : 'SPT Dinas Saya' ?></span>
                            <span class="fs-10 text-muted" id="layerCountSpt"><?= count($personalSpts) ?></span>
                        </label>
                        <label class="ncal-cat-item" id="layerItemEvent" onclick="toggleLayer('event', event)" style="<?= $isOwnCalendar ? '' : 'display: none !important;' ?>">
                            <span class="ncal-cat-box" id="layerBoxEvent" style="background:#0ea5e9;"><i class="fa fa-check"></i></span>
                            <span class="flex-grow-1">Agenda Pribadi</span>
                            <span class="fs-10 text-muted" id="kpiEventCount"><?= count($personalEvents) ?></span>
                        </label>
                        <label class="ncal-cat-item" id="layerItemTodo" onclick="toggleLayer('todo', event)" style="<?= $isOwnCalendar ? '' : 'display: none !important;' ?>">
                            <span class="ncal-cat-box" id="layerBoxTodo" style="background:#f59e0b;"><i class="fa fa-check"></i></span>
                            <span class="flex-grow-1">To-Do Harian</span>
                            <span class="fs-10 text-muted" id="kpiTodoRatio"><?= $doneTodos ?>/<?= $totalTodos ?></span>
                        </label>
                    </div>
                </div>
            </aside>

            <!-- CENTER PANE: Week / Month / 1 Tahun -->
            <main class="ncal-center" id="ncalCenterPane" data-mode="day">
                <div class="ncal-topbar">
                    <div class="d-flex align-items-center gap-2">
                        <span class="ncal-month-title" id="calMonthTitle">-</span>
                        <span class="badge rounded-pill bg-light text-muted border fs-10.5 fw-semibold" id="calRangeLabel">-</span>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-1.5">
                        <select id="pkMobileModeSelect" class="form-select form-select-sm no-bootstrap-select d-lg-none fw-bold" style="width: auto; font-size: 11.5px; border-radius: 8px; padding-top: 3px; padding-bottom: 3px;" onchange="onMobileModeChange(this.value)">
                            <option value="day" selected>Hari Ini</option>
                            <option value="week">Minggu</option>
                            <option value="month">Bulan</option>
                            <option value="year">1 Tahun</option>
                        </select>
                        <div class="btn-group btn-group-sm d-none d-lg-inline-flex" role="group">
                            <button type="button" class="ncal-ctrl-btn is-active" id="pkModeDay" onclick="goToday()">Hari Ini</button>
                            <button type="button" class="ncal-ctrl-btn" id="pkModeWeek" onclick="setPkMode('week')">Minggu</button>
                            <button type="button" class="ncal-ctrl-btn" id="pkModeMonth" onclick="setPkMode('month')">Bulan</button>
                            <button type="button" class="ncal-ctrl-btn" id="pkModeYear" onclick="setPkMode('year')">1 Tahun</button>
                        </div>
                        <button type="button" class="ncal-ctrl-btn px-2" onclick="shiftCalPeriod(-1)"><i class="fa fa-chevron-left fs-10"></i></button>
                        <button type="button" class="ncal-ctrl-btn px-2" onclick="shiftCalPeriod(1)"><i class="fa fa-chevron-right fs-10"></i></button>
                    </div>
                </div>
                <div id="pkCalCanvas" class="d-flex flex-column flex-grow-1"></div>
            </main>

            <!-- RIGHT PANE: Search + Detail Tanggal + To-Do List Harian -->
            <aside class="ncal-right">
                <div class="ncal-search-box">
                    <i class="fa fa-search"></i>
                    <input type="text" id="calSearchInput" placeholder="Cari SPT / agenda / to-do..." oninput="renderAll()">
                </div>

                <!-- Kegiatan Tanggal Terpilih -->
                <div class="ncal-todo-card" id="selectedDateCard">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div class="fw-bold fs-12.5 text-dark" id="selectedDateHeading">-</div>
                        <span class="badge rounded-pill bg-primary bg-opacity-10 text-primary fs-10.5 fw-bold px-2" id="selectedDateCount">0</span>
                    </div>
                    <div id="selectedDateActivities"></div>
                </div>

                <!-- To-Do List Pekerjaan Harian -->
                <div class="ncal-todo-card flex-grow-1 d-flex flex-column" id="todoSideCard" style="<?= $isOfficeScope ? 'display: none !important;' : '' ?>">
                    <div class="d-flex justify-content-between align-items-center mb-2.5">
                        <div class="fw-bold fs-12.5 text-dark d-flex align-items-center gap-2">
                            <i class="fa-solid fa-square-check text-warning"></i>
                            <span>To-Do Harian</span>
                        </div>
                        <?php if ($isOwnCalendar): ?>
                            <span class="badge rounded-pill bg-warning bg-opacity-15 text-dark fs-10.5 fw-bold px-2" id="todoPanelCount">0</span>
                        <?php endif; ?>
                    </div>
                    <?php if (!$isOwnCalendar): ?>
                        <div class="text-muted fs-11.5 py-2"><i class="fa-solid fa-lock me-1"></i>To-Do List bersifat pribadi masing-masing pegawai.</div>
                    <?php else: ?>
                        <form id="quickTodoForm" onsubmit="return submitQuickTodo(event)" class="mb-2.5">
                            <div class="ncal-todo-input-row">
                                <input type="text" id="todoTitleInput" class="form-control" placeholder="Catatan pekerjaan harian..." required>
                                <button type="submit" class="btn btn-primary ncal-todo-add-btn" title="Tambah Catatan"><i class="fa-solid fa-plus"></i></button>
                            </div>
                            <div class="ncal-todo-meta-row">
                                <input type="date" id="todoDateInput" class="form-control form-control-sm" value="<?= htmlspecialchars($defaultFocusDate) ?>">
                                <select id="todoPriorityInput" class="form-select form-select-sm no-bootstrap-select">
                                    <option value="normal">Normal</option>
                                    <option value="high">Penting</option>
                                    <option value="low">Santai</option>
                                </select>
                            </div>
                        </form>
                        <div class="ncal-todo-tabs">
                            <button type="button" class="todo-filter-btn is-active" onclick="setTodoFilter('date', this)">Tgl Ini</button>
                            <button type="button" class="todo-filter-btn" onclick="setTodoFilter('pending', this)">Belum</button>
                            <button type="button" class="todo-filter-btn" onclick="setTodoFilter('all', this)">Semua</button>
                        </div>
                        <div id="todoListContainer" class="d-flex flex-column gap-1.5" style="max-height: 210px; overflow-y: auto;"></div>
                    <?php endif; ?>
                </div>
            </aside>
        </div>

        <!-- Rekap Penugasan SPT 1 Tahun (Collapsible, tertutup default) -->
        <div class="card border-0 shadow-sm mb-4" id="sptRecapCard" style="border-radius: 14px; overflow: hidden;">
            <div class="card-header bg-white border-bottom py-2.5 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="fw-bold fs-13.5 text-dark">
                    <i class="fa-solid fa-list-check text-success me-2"></i>Rekap Penugasan SPT Tahun <?= $selectedYear ?> (<?= count($personalSpts) ?> SPT)
                </div>
                <button type="button" id="btnToggleSptRecap" class="btn btn-sm btn-outline-secondary rounded-pill fw-bold px-3" onclick="toggleSptRecap()">
                    <i class="fa-solid fa-table me-1"></i> Buka Rekap SPT
                </button>
            </div>
            <div id="sptRecapBody" style="display: none;">
                <div class="p-2 border-bottom bg-light d-flex justify-content-end">
                    <input type="text" id="sptPersonalSearch" class="form-control form-control-sm rounded-pill" style="width: 220px;" placeholder="Cari SPT / uraian / lokasi..." oninput="filterPersonalSpts()">
                </div>
                <div class="table-responsive" style="max-height: 360px; overflow: auto;">
                    <table class="table table-sm table-hover align-middle mb-0 fs-12" id="personalSptTable">
                        <thead class="table-light sticky-top">
                            <tr>
                                <th style="width: 38px;" class="text-center">No</th>
                                <th style="width: 135px;">Nomor SPT</th>
                                <th style="width: 86px;">Tgl SPT</th>
                                <th style="width: 24%;">Dalam Rangka / Uraian</th>
                                <th style="width: 110px;">Kategori</th>
                                <th style="width: 110px;">Tujuan / Lokasi</th>
                                <th style="width: 86px;">Tgl Berangkat</th>
                                <th style="width: 86px;">Tgl Kembali</th>
                                <th style="width: 24%;">Pelaksana / Tim</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($personalSpts)): ?>
                                <tr><td colspan="9" class="text-center text-muted py-4">Belum ada data penugasan SPT untuk tahun <?= $selectedYear ?>.</td></tr>
                            <?php else: foreach ($personalSpts as $i => $ps):
                                $sDt = substr((string)$ps['start_date'], 0, 10);
                                $eDt = substr((string)($ps['end_date'] ?: $sDt), 0, 10);
                                $sptDt = !empty($ps['spt_date']) ? date('d/m/Y', strtotime((string)$ps['spt_date'])) : '-';
                                $pelaksana = formatSptPelaksanaForRecap($ps);
                                $subRows = buildSptSubRowsForRecap($ps, $catHexColors);
                                $blob = strtolower(($ps['spt_number'] ?? '') . ' ' . ($ps['title'] ?? '') . ' ' . ($ps['location'] ?? '') . ' ' . $pelaksana);
                                if (count($subRows) > 1):
                                    $rc = count($subRows);
                                    foreach ($subRows as $srIdx => $sr):
                            ?>
                                <tr class="personal-spt-row" data-search="<?= htmlspecialchars($blob) ?>" style="cursor: pointer;" onclick="selectCalendarDate('<?= htmlspecialchars($sDt) ?>')">
                                    <?php if ($srIdx === 0): ?>
                                        <td rowspan="<?= $rc ?>" class="text-center fw-bold align-middle"><?= $i + 1 ?></td>
                                        <td rowspan="<?= $rc ?>" class="font-monospace fw-semibold text-primary fs-11 align-middle">
                                        <div><?= htmlspecialchars($ps['spt_number'] ?: '-') ?></div>
                                        <?php if (!empty($ps['spt_file_url'])): ?>
                                            <div class="d-flex flex-wrap gap-1 mt-1">
                                                <button type="button" class="btn btn-xs btn-outline-primary rounded-pill px-2 py-0 fs-10" title="Preview Dokumen SPT" aria-label="Preview Dokumen SPT" onclick="event.stopPropagation(); openSptFilePreview(<?= htmlspecialchars(json_encode($ps['spt_file_url']), ENT_QUOTES) ?>, <?= htmlspecialchars(json_encode($ps['spt_number']), ENT_QUOTES) ?>)"><i class="fa-regular fa-eye"></i></button>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                        <td rowspan="<?= $rc ?>" class="font-monospace fs-11 align-middle"><?= htmlspecialchars($sptDt) ?></td>
                                    <?php endif; ?>
                                    <td class="fw-semibold text-dark" style="line-height: 1.35;"><?= nl2br(htmlspecialchars($sr['uraian'])) ?></td>
                                    <td><span class="badge rounded-1 px-1.5 py-0.5 fs-9.5 text-white" style="background: <?= htmlspecialchars($sr['cat_color']) ?>;"><?= htmlspecialchars($sr['cat_name']) ?></span></td>
                                    <?php if ($srIdx === 0): ?>
                                        <td rowspan="<?= $rc ?>" class="fs-11 align-middle"><?= htmlspecialchars($ps['location'] ?: '-') ?></td>
                                        <td rowspan="<?= $rc ?>" class="font-monospace fs-11 align-middle"><?= $sDt !== '' ? htmlspecialchars(date('d/m/Y', strtotime($sDt))) : '-' ?></td>
                                        <td rowspan="<?= $rc ?>" class="font-monospace fs-11 align-middle"><?= $eDt !== '' ? htmlspecialchars(date('d/m/Y', strtotime($eDt))) : '-' ?></td>
                                    <?php endif; ?>
                                    <td class="fs-11 text-dark" style="line-height: 1.35;"><?= htmlspecialchars($sr['pelaksana']) ?></td>
                                </tr>
                            <?php   endforeach; else: ?>
                                <tr class="personal-spt-row" data-search="<?= htmlspecialchars($blob) ?>" style="cursor: pointer;" onclick="selectCalendarDate('<?= htmlspecialchars($sDt) ?>')">
                                    <td class="text-center fw-bold"><?= $i + 1 ?></td>
                                    <td class="font-monospace fw-semibold text-primary fs-11">
                                        <div><?= htmlspecialchars($ps['spt_number'] ?: '-') ?></div>
                                        <?php if (!empty($ps['spt_file_url'])): ?>
                                            <div class="d-flex flex-wrap gap-1 mt-1">
                                                <button type="button" class="btn btn-xs btn-outline-primary rounded-pill px-2 py-0 fs-10" title="Preview Dokumen SPT" aria-label="Preview Dokumen SPT" onclick="event.stopPropagation(); openSptFilePreview(<?= htmlspecialchars(json_encode($ps['spt_file_url']), ENT_QUOTES) ?>, <?= htmlspecialchars(json_encode($ps['spt_number']), ENT_QUOTES) ?>)"><i class="fa-regular fa-eye"></i></button>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="font-monospace fs-11"><?= htmlspecialchars($sptDt) ?></td>
                                    <td class="fw-semibold text-dark" style="line-height: 1.35;"><?= htmlspecialchars($ps['title'] ?: '-') ?></td>
                                    <td>
                                        <div class="d-flex flex-wrap gap-1">
                                            <?php foreach ($ps['cat_names'] as $cn): ?>
                                                <span class="badge rounded-1 px-1.5 py-0.5 fs-9.5 text-white" style="background: <?= htmlspecialchars($ps['color']) ?>;"><?= htmlspecialchars($cn) ?></span>
                                            <?php endforeach; ?>
                                        </div>
                                    </td>
                                    <td class="fs-11"><?= htmlspecialchars($ps['location'] ?: '-') ?></td>
                                    <td class="font-monospace fs-11"><?= $sDt !== '' ? htmlspecialchars(date('d/m/Y', strtotime($sDt))) : '-' ?></td>
                                    <td class="font-monospace fs-11"><?= $eDt !== '' ? htmlspecialchars(date('d/m/Y', strtotime($eDt))) : '-' ?></td>
                                    <td class="fs-11 text-dark" style="line-height: 1.4;"><?= nl2br(htmlspecialchars($pelaksana !== '' ? $pelaksana : '-')) ?></td>
                                </tr>
                            <?php endif; endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if ($isOwnCalendar): ?>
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

<!-- Modal Update Data SPT (Auto-Sync Google Sheets & Upload CSV/XLSX) -->
<div class="modal fade" id="modalUpdateSptBulk" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg" style="border-radius:16px;">
            <div class="modal-header border-bottom py-3 px-4">
                <h6 class="modal-title fw-bold mb-0"><i class="fa fa-rotate text-primary me-2"></i>Update Data SPT (Google Sheets Auto-Sync / File)</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <!-- 1. Google Sheets Auto-Sync -->
                <div class="p-3 rounded-3 border bg-light mb-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <div class="fw-bold fs-13 text-dark">
                            <i class="fa-solid fa-table text-success me-1.5"></i>Sinkronisasi Otomatis Google Sheets (Tahun <?= (int)$selectedYear ?>)
                        </div>
                        <span class="badge rounded-pill <?= ($sptSyncSettings['last_sync_status'] ?? '') === 'error' ? 'bg-danger-subtle text-danger' : 'bg-success-subtle text-success' ?> fs-10.5 fw-semibold px-2.5 py-1" id="gsSyncStatusBadge">
                            <?php if (!empty($sptSyncSettings['last_sync_at'])): ?>
                                Terakhir sync: <?= htmlspecialchars(date('d/m/Y H:i', strtotime((string)$sptSyncSettings['last_sync_at']))) ?> (<?= (int)($sptSyncSettings['last_sync_count'] ?? 0) ?> SPT)
                            <?php else: ?>
                                Siap disinkronkan
                            <?php endif; ?>
                        </span>
                    </div>
                    <div class="mb-2.5">
                        <label class="form-label fs-12 fw-bold mb-1">Link Google Sheets SPT</label>
                        <input type="url" id="gsSheetUrlInput" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($sptSyncSettings['sheet_url'] ?? '')) ?>" placeholder="https://docs.google.com/spreadsheets/d/...">
                        <div class="form-text fs-11">Pastikan akses Google Sheets disetel ke <strong>Siapa saja yang memiliki link dapat melihat</strong>.</div>
                    </div>
                    <div class="row g-2 align-items-center">
                        <div class="col-sm-5">
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" id="gsAutoSyncCheck" <?= ((int)($sptSyncSettings['auto_sync_enabled'] ?? 1)) === 1 ? 'checked' : '' ?>>
                                <label class="form-check-label fs-12 fw-semibold" for="gsAutoSyncCheck">Auto-Sync Berkala</label>
                            </div>
                        </div>
                        <div class="col-sm-3">
                            <?php $curInt = (int)($sptSyncSettings['sync_interval_minutes'] ?? 15); ?>
                            <select id="gsIntervalSelect" class="form-select form-select-sm no-bootstrap-select">
                                <option value="5" <?= $curInt === 5 ? 'selected' : '' ?>>Tiap 5 Menit</option>
                                <option value="10" <?= $curInt === 10 ? 'selected' : '' ?>>Tiap 10 Menit</option>
                                <option value="15" <?= $curInt === 15 ? 'selected' : '' ?>>Tiap 15 Menit</option>
                                <option value="30" <?= $curInt === 30 ? 'selected' : '' ?>>Tiap 30 Menit</option>
                                <option value="60" <?= $curInt === 60 ? 'selected' : '' ?>>Tiap 1 Jam</option>
                            </select>
                        </div>
                        <div class="col-sm-4 text-sm-end">
                            <button type="button" id="btnGsSyncNow" class="btn btn-sm btn-success rounded-pill px-3 fw-bold w-100" onclick="syncSptGoogleSheetNow()">
                                <i class="fa-solid fa-arrows-rotate me-1"></i> Sinkronkan Sekarang
                            </button>
                        </div>
                    </div>
                    <div id="gsSyncFeedback" class="mt-2 fs-11.5 d-none"></div>
                </div>

                <!-- 2. Manual File Upload Fallback -->
                <form action="schedules.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="bulk_import_spt">
                    <input type="hidden" name="return_to" value="kalender_pribadi.php?year=<?= (int)$selectedYear ?>&amp;uid=office">
                    <div class="fw-bold fs-12.5 text-muted mb-2"><i class="fa-solid fa-file-arrow-up me-1"></i>Atau Upload Manual File (.csv / .xlsx)</div>
                    <div class="input-group input-group-sm">
                        <input type="file" name="spt_file" class="form-control" accept=".csv,.xlsx" required>
                        <button type="submit" class="btn btn-outline-primary fw-bold px-3"><i class="fa fa-cloud-upload me-1"></i> Upload</button>
                    </div>
                </form>
            </div>
            <div class="modal-footer border-top py-2 px-4">
                <button type="button" class="btn btn-sm btn-light rounded-pill px-3" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Preview & Download File SPT (Google Drive) -->
<div class="modal fade" id="modalPreviewSptPdf" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content border-0 shadow-lg" style="border-radius:16px; overflow:hidden;">
            <div class="modal-header border-bottom py-2.5 px-4">
                <h6 class="modal-title fw-bold mb-0"><i class="fa-solid fa-file-pdf text-danger me-2"></i>Berkas SPT: <span id="previewSptNumLabel" class="font-monospace text-primary">-</span></h6>
                <div class="d-flex align-items-center gap-2 ms-auto">
                    <a href="#" id="previewSptDownloadBtn" target="_blank" rel="noopener" class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold">
                        <i class="fa-solid fa-download me-1"></i> Download
                    </a>
                    <a href="#" id="previewSptOpenTabBtn" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary rounded-pill px-3 fw-semibold">
                        <i class="fa-solid fa-up-right-from-square me-1"></i> Buka Tab Baru
                    </a>
                    <button type="button" class="btn-close ms-1" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>
            <div class="modal-body p-0 bg-light" style="height: 75vh;">
                <iframe id="previewSptIframe" src="about:blank" style="width:100%; height:100%; border:0;" allow="autoplay"></iframe>
            </div>
        </div>
    </div>
</div>

<script>
const PK_YEAR = <?= (int)$selectedYear ?>;
const PK_TODAY = <?= json_encode($todayStr) ?>;
const PK_LOGGED_UID = <?= (int)$loggedUid ?>;
let PK_IS_OWN = <?= $isOwnCalendar ? 'true' : 'false' ?>;
let PK_SPTS = <?= json_encode($formattedSptsPayload, JSON_UNESCAPED_UNICODE) ?>;
const empCalCache = new Map();
empCalCache.set('<?= $isOfficeScope ? 'office' : (int)$targetUid ?>', {
    scope: '<?= $isOfficeScope ? 'office' : 'personal' ?>',
    uid: '<?= $isOfficeScope ? 'office' : (int)$targetUid ?>',
    name: <?= json_encode($isOfficeScope ? 'Seluruh Tim Balmon Samarinda' : (string)$targetUser['name']) ?>,
    year: <?= (int)$selectedYear ?>,
    spt_count: <?= count($personalSpts) ?>,
    duty_days: <?= count($uniqueDutyDays) ?>,
    is_own: PK_IS_OWN,
    spts: PK_SPTS,
    events: <?= json_encode($personalEvents, JSON_UNESCAPED_UNICODE) ?>,
    todos: <?= json_encode($personalTodos, JSON_UNESCAPED_UNICODE) ?>
});

function switchCalendarScope(scope) {
    if (scope === 'office') {
        switchEmployeeCalendar('office');
    } else {
        const sel = document.getElementById('empSelectDropdown');
        const target = (sel && sel.value) ? sel.value : String(PK_LOGGED_UID);
        switchEmployeeCalendar(target);
    }
}

function applyEmployeeCalendarPayload(data) {
    const isOffice = (data.scope === 'office' || String(data.uid) === 'office');
    PK_IS_OWN = !!data.is_own;
    PK_SPTS = Array.isArray(data.spts) ? data.spts : [];
    PK_EVENTS = Array.isArray(data.events) ? data.events : [];
    PK_TODOS = Array.isArray(data.todos) ? data.todos : [];

    const tabP = document.getElementById('tabScopePersonal');
    const tabO = document.getElementById('tabScopeOffice');
    const officeBtns = document.getElementById('officeActionBtns');
    const empWrap = document.getElementById('empSelectWrap');
    if (tabP && tabO) {
        tabP.className = !isOffice ? 'btn btn-sm btn-primary fw-bold rounded-pill px-3 fs-12' : 'btn btn-sm btn-light fw-semibold text-muted rounded-pill px-3 fs-12';
        tabO.className = isOffice ? 'btn btn-sm btn-primary fw-bold rounded-pill px-3 fs-12' : 'btn btn-sm btn-light fw-semibold text-muted rounded-pill px-3 fs-12';
    }
    if (officeBtns) officeBtns.style.setProperty('display', isOffice ? 'inline-flex' : 'none', 'important');
    if (empWrap) empWrap.style.display = isOffice ? 'none' : 'inline-flex';

    const sub = document.getElementById('calTargetSubtitle');
    if (sub) {
        sub.textContent = `${data.name} · ${data.spt_count} SPT (${data.duty_days} Hari Tugas Tahun ${data.year})`;
    }
    const addBtn = document.getElementById('btnAddPersonalEvent');
    if (addBtn) {
        addBtn.style.setProperty('display', PK_IS_OWN ? 'inline-flex' : 'none', 'important');
    }
    const layerLabelSpt = document.getElementById('layerLabelSpt');
    const layerCountSpt = document.getElementById('layerCountSpt');
    const layerItemEvent = document.getElementById('layerItemEvent');
    const layerItemTodo = document.getElementById('layerItemTodo');
    const todoSideCard = document.getElementById('todoSideCard');
    if (layerLabelSpt) layerLabelSpt.textContent = isOffice ? 'SPT Kegiatan Kantor' : 'SPT Dinas Saya';
    if (layerCountSpt) layerCountSpt.textContent = String(PK_SPTS.length);
    if (layerItemEvent) layerItemEvent.style.setProperty('display', PK_IS_OWN ? 'flex' : 'none', 'important');
    if (layerItemTodo) layerItemTodo.style.setProperty('display', PK_IS_OWN ? 'flex' : 'none', 'important');
    if (todoSideCard) todoSideCard.style.setProperty('display', isOffice ? 'none' : 'flex', 'important');
    const mobTabTodo = document.getElementById('mobTabTodo');
    const mobTabRecap = document.getElementById('mobTabRecap');
    if (mobTabTodo) mobTabTodo.style.setProperty('display', isOffice ? 'none' : 'inline-flex', 'important');
    if (mobTabRecap) mobTabRecap.textContent = `Rekap (${PK_SPTS.length})`;
    if (isOffice && document.body.classList.contains('mr-mob-pane-todo')) {
        setMobileCalPane('cal');
    }
    // Update SPT recap table body & title
    const recapTitle = document.querySelector('#sptRecapBody')?.closest('.card')?.querySelector('.fw-bold.fs-13\\.5');
    if (recapTitle) {
        recapTitle.innerHTML = `<i class="fa-solid fa-list-check text-success me-2"></i>Rekap Penugasan SPT Tahun ${data.year} (${PK_SPTS.length} SPT)`;
    }
    const tbody = document.querySelector('#personalSptTable tbody');
    if (tbody) {
        if (!PK_SPTS.length) {
            tbody.innerHTML = `<tr><td colspan="9" class="text-center text-muted py-4">Belum ada data penugasan SPT untuk tahun ${data.year}.</td></tr>`;
        } else {
            tbody.innerHTML = PK_SPTS.map((s, idx) => {
                const cats = (s.cats || []).map(cn => `<span class="badge rounded-1 px-1.5 py-0.5 fs-9.5 text-white" style="background:${escHtml(s.color)};">${escHtml(cn)}</span>`).join(' ');
                const blob = `${s.spt_number || ''} ${s.title || ''} ${s.location || ''} ${s.pelaksana || ''}`.toLowerCase();
                const subRows = Array.isArray(s.sub_rows) ? s.sub_rows : [];
                if (subRows.length > 1) {
                    const rc = subRows.length;
                    return subRows.map((sr, srIdx) => `<tr class="personal-spt-row" data-search="${escHtml(blob)}" style="cursor: pointer;" onclick="selectCalendarDate('${escHtml(s.start_date)}')">
                        ${srIdx === 0 ? `<td rowspan="${rc}" class="text-center fw-bold align-middle">${idx + 1}</td>
                        <td rowspan="${rc}" class="font-monospace fw-semibold text-primary fs-11 align-middle"><div>${escHtml(s.spt_number || '-')}</div>${s.spt_file_url ? `<div class="mt-1">${renderSptFileBtns(s.spt_file_url, s.spt_number, true)}</div>` : ''}</td>
                        <td rowspan="${rc}" class="font-monospace fs-11 align-middle">${escHtml(s.spt_date || '-')}</td>` : ''}
                        <td class="fw-semibold text-dark" style="line-height: 1.35;">${escHtml(sr.uraian || '-').replace(/\n/g, '<br>')}</td>
                        <td><span class="badge rounded-1 px-1.5 py-0.5 fs-9.5 text-white" style="background:${escHtml(sr.cat_color || s.color)};">${escHtml(sr.cat_name || '-')}</span></td>
                        ${srIdx === 0 ? `<td rowspan="${rc}" class="fs-11 align-middle">${escHtml(s.location || '-')}</td>
                        <td rowspan="${rc}" class="font-monospace fs-11 align-middle">${escHtml(s.start_dmy || s.start_date || '-')}</td>
                        <td rowspan="${rc}" class="font-monospace fs-11 align-middle">${escHtml(s.end_dmy || s.end_date || '-')}</td>` : ''}
                        <td class="fs-11 text-dark" style="line-height: 1.35;">${escHtml(sr.pelaksana || '-')}</td>
                    </tr>`).join('');
                }
                return `<tr class="personal-spt-row" data-search="${escHtml(blob)}" style="cursor: pointer;" onclick="selectCalendarDate('${escHtml(s.start_date)}')">
                    <td class="text-center fw-bold">${idx + 1}</td>
                    <td class="font-monospace fw-semibold text-primary fs-11"><div>${escHtml(s.spt_number || '-')}</div>${s.spt_file_url ? `<div class="mt-1">${renderSptFileBtns(s.spt_file_url, s.spt_number, true)}</div>` : ''}</td>
                    <td class="font-monospace fs-11">${escHtml(s.spt_date || '-')}</td>
                    <td class="fw-semibold text-dark" style="line-height: 1.35;">${escHtml(s.title || '-')}</td>
                    <td><div class="d-flex flex-wrap gap-1">${cats}</div></td>
                    <td class="fs-11">${escHtml(s.location || '-')}</td>
                    <td class="font-monospace fs-11">${escHtml(s.start_dmy || s.start_date || '-')}</td>
                    <td class="font-monospace fs-11">${escHtml(s.end_dmy || s.end_date || '-')}</td>
                    <td class="fs-11 text-dark" style="line-height: 1.4;">${escHtml(s.pelaksana || '-').replace(/\n/g, '<br>')}</td>
                </tr>`;
            }).join('');
        }
    }
    try { history.replaceState(null, '', `?year=${PK_YEAR}&uid=${encodeURIComponent(data.uid)}`); } catch (e) {}
    if (typeof renderAll === 'function') renderAll();
}

function switchEmployeeCalendar(uid) {
    const key = String(uid);
    if (empCalCache.has(key)) {
        applyEmployeeCalendarPayload(empCalCache.get(key));
        return;
    }
    const wrap = document.getElementById('empSelectWrap');
    if (wrap) wrap.style.opacity = '0.6';
    fetch(`kalender_pribadi.php?year=${PK_YEAR}&uid=${encodeURIComponent(key)}&ajax_uid=1`)
        .then(r => r.json())
        .then(data => {
            if (data && data.ok) {
                empCalCache.set(key, data);
                applyEmployeeCalendarPayload(data);
            } else {
                window.location.href = `?year=${PK_YEAR}&uid=${encodeURIComponent(key)}`;
            }
        })
        .catch(() => {
            window.location.href = `?year=${PK_YEAR}&uid=${encodeURIComponent(key)}`;
        })
        .finally(() => {
            if (wrap) wrap.style.opacity = '1';
        });
}
let PK_EVENTS = <?= json_encode($personalEvents, JSON_UNESCAPED_UNICODE) ?>;
let PK_TODOS = <?= json_encode($personalTodos, JSON_UNESCAPED_UNICODE) ?>;
let selectedCalDate = <?= json_encode($defaultFocusDate) ?>;
let selectedSptId = null;
let pkCalMode = 'day'; // 'day' | 'week' | 'month' | 'year'
let activeTodoFilter = 'date';
const activeLayers = { spt: true, event: true, todo: true };

const MONTHS_ID = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
const MONTHS_SHORT = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
const DAYS_ID = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
const DAYS_SHORT = ['Min','Sen','Sel','Rab','Kam','Jum','Sab'];

function escHtml(str) {
    return String(str || '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
}
function parseLocal(s) {
    const p = (s || (PK_YEAR + '-01-01')).split('-').map(n => parseInt(n, 10));
    return new Date(p[0], (p[1] || 1) - 1, p[2] || 1);
}
function fmtYmd(d) {
    return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
}
function getMonday(d) {
    const diff = (d.getDay() + 6) % 7;
    return new Date(d.getFullYear(), d.getMonth(), d.getDate() - diff);
}

function toggleLayer(k, ev) {
    if (ev) ev.preventDefault();
    activeLayers[k] = !activeLayers[k];
    const mapId = { spt: 'layerBoxSpt', event: 'layerBoxEvent', todo: 'layerBoxTodo' };
    const box = document.getElementById(mapId[k]);
    if (box) {
        box.style.opacity = activeLayers[k] ? '1' : '0.28';
        box.innerHTML = activeLayers[k] ? '<i class="fa fa-check"></i>' : '';
    }
    renderAll();
}

function getItemsForDate(dateStr) {
    const q = (document.getElementById('calSearchInput')?.value || '').toLowerCase().trim();
    const spts = activeLayers.spt ? PK_SPTS.filter(s => {
        if (!(s.start_date && dateStr >= s.start_date && dateStr <= (s.end_date || s.start_date))) return false;
        return !q || `${s.spt_number} ${s.title} ${s.location} ${s.role}`.toLowerCase().includes(q);
    }) : [];
    const events = activeLayers.event ? PK_EVENTS.filter(e => {
        if (!(e.event_date && dateStr >= e.event_date && dateStr <= (e.end_date || e.event_date))) return false;
        return !q || `${e.title} ${e.category} ${e.description || ''}`.toLowerCase().includes(q);
    }) : [];
    const todos = activeLayers.todo ? PK_TODOS.filter(t => {
        if (t.todo_date !== dateStr) return false;
        return !q || `${t.title}`.toLowerCase().includes(q);
    }) : [];
    return { spts, events, todos };
}

function renderMiniCalendar() {
    const gridEl = document.getElementById('ncalMiniGrid');
    const titleEl = document.getElementById('ncalMiniTitle');
    if (!gridEl) return;
    const focus = parseLocal(selectedCalDate);
    const yr = focus.getFullYear();
    const mo = focus.getMonth();
    if (titleEl) titleEl.textContent = `${MONTHS_ID[mo]} ${yr}`;

    const mon = getMonday(focus);
    const sun = new Date(mon.getFullYear(), mon.getMonth(), mon.getDate() + 6);
    const monS = fmtYmd(mon), sunS = fmtYmd(sun);
    const first = new Date(yr, mo, 1);
    const offset = (first.getDay() + 6) % 7;
    const start = new Date(yr, mo, 1 - offset);

    let html = `<div class="ncal-mini-grid">
        <div class="ncal-mini-wd">Sn</div><div class="ncal-mini-wd">Sl</div><div class="ncal-mini-wd">Rb</div>
        <div class="ncal-mini-wd">Km</div><div class="ncal-mini-wd">Jm</div><div class="ncal-mini-wd">Sb</div><div class="ncal-mini-wd">Mg</div>`;
    for (let i = 0; i < 42; i++) {
        const d = new Date(start.getFullYear(), start.getMonth(), start.getDate() + i);
        const ymd = fmtYmd(d);
        const info = getItemsForDate(ymd);
        const hasAny = (info.spts.length + info.events.length + info.todos.length) > 0;
        const cls = [
            'ncal-mini-day',
            d.getMonth() !== mo ? 'is-out' : '',
            (pkCalMode === 'week' && ymd >= monS && ymd <= sunS) ? 'is-week-hl' : '',
            ymd === selectedCalDate ? 'is-selected' : '',
            hasAny ? 'has-ev' : ''
        ].filter(Boolean).join(' ');
        html += `<div class="${cls}" onclick="selectCalendarDate('${ymd}')">${d.getDate()}</div>`;
    }
    html += `</div>`;
    gridEl.innerHTML = html;
}

function onMobileModeChange(val) {
    if (val === 'day') goToday();
    else setPkMode(val);
}

function setPkMode(m) {
    pkCalMode = m;
    const cp = document.getElementById('ncalCenterPane');
    if (cp) cp.setAttribute('data-mode', m);
    const ms = document.getElementById('pkMobileModeSelect');
    if (ms && ms.value !== m) ms.value = m;
    ['day', 'week', 'month', 'year'].forEach(k => {
        const b = document.getElementById('pkMode' + k.charAt(0).toUpperCase() + k.slice(1));
        if (b) b.classList.toggle('is-active', k === m);
    });
    renderCenterCalendar();
}

function goToday() {
    const todayYmd = fmtYmd(new Date());
    pkCalMode = 'day';
    const cp = document.getElementById('ncalCenterPane');
    if (cp) cp.setAttribute('data-mode', 'day');
    const ms = document.getElementById('pkMobileModeSelect');
    if (ms) ms.value = 'day';
    ['day', 'week', 'month', 'year'].forEach(k => {
        const b = document.getElementById('pkMode' + k.charAt(0).toUpperCase() + k.slice(1));
        if (b) b.classList.toggle('is-active', k === 'day');
    });
    selectCalendarDate(todayYmd);
}

function shiftCalPeriod(delta) {
    const d = parseLocal(selectedCalDate);
    if (pkCalMode === 'day') d.setDate(d.getDate() + delta);
    else if (pkCalMode === 'week') d.setDate(d.getDate() + (delta * 7));
    else if (pkCalMode === 'month') d.setMonth(d.getMonth() + delta);
    else d.setFullYear(d.getFullYear() + delta);
    selectCalendarDate(fmtYmd(d));
}

function renderCenterCalendar() {
    const canvas = document.getElementById('pkCalCanvas');
    const titleEl = document.getElementById('calMonthTitle');
    const rangeEl = document.getElementById('calRangeLabel');
    if (!canvas) return;
    const focus = parseLocal(selectedCalDate);
    const yr = focus.getFullYear(), mo = focus.getMonth();
    if (titleEl) titleEl.textContent = pkCalMode === 'year' ? `Tahun ${yr}` : `${MONTHS_ID[mo]} ${yr}`;

    if (pkCalMode === 'day') {
        const dayLabel = `${DAYS_SHORT[focus.getDay()]}, ${focus.getDate()} ${MONTHS_SHORT[mo]} ${yr}`;
        if (rangeEl) rangeEl.textContent = dayLabel;
        const info = getItemsForDate(selectedCalDate);
        let itemsHtml = '';
        info.spts.forEach(s => {
            itemsHtml += `<div class="ncal-ev-card p-2.5" style="--nc-c:${escHtml(s.color)}; --nc-bg:${escHtml(s.color)}14;">
                <div class="d-flex justify-content-between align-items-start gap-2">
                    <div class="fw-bold fs-12.5 text-dark">${escHtml(s.cats[0] || 'SPT Dinas')}</div>
                    <span class="badge rounded-pill text-white fs-10" style="background:${escHtml(s.color)};">${escHtml(s.spt_number)}</span>
                </div>
                <div class="fs-11.5 text-muted mt-1">${escHtml(s.title || '-')}</div>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-1.5">
                    <div class="fs-11 text-muted"><i class="fa-solid fa-location-dot me-1"></i>${escHtml(s.location || '-')}</div>
                    ${s.spt_file_url ? renderSptFileBtns(s.spt_file_url, s.spt_number, false) : ''}
                </div>
            </div>`;
        });
        info.events.forEach(ev => {
            itemsHtml += `<div class="ncal-ev-card p-2.5" style="--nc-c:#0ea5e9; --nc-bg:#0ea5e914;">
                <div class="d-flex justify-content-between align-items-center">
                    <div class="fw-bold fs-12.5 text-dark">${escHtml(ev.title)}</div>
                    <span class="badge bg-info bg-opacity-15 text-info fs-10 text-uppercase">${escHtml(ev.category)}</span>
                </div>
                ${ev.notes ? `<div class="fs-11 text-muted mt-1">${escHtml(ev.notes)}</div>` : ''}
            </div>`;
        });
        info.todos.forEach(td => {
            const done = Number(td.is_done) === 1;
            itemsHtml += `<div class="ncal-ev-card p-2.5" style="--nc-c:#f59e0b; --nc-bg:#f59e0b14; ${done ? 'opacity:.55;text-decoration:line-through;' : ''}">
                <div class="fw-semibold fs-12 text-dark"><i class="fa-regular fa-square-check me-1 text-warning"></i>${escHtml(td.title)}</div>
            </div>`;
        });
        if (!itemsHtml) {
            itemsHtml = `<div class="text-center text-muted py-5 fs-12.5"><i class="fa-regular fa-calendar-check fs-24 d-block mb-2 opacity-50"></i>Tidak ada SPT atau agenda pada tanggal ${dayLabel}.</div>`;
        }
        canvas.innerHTML = `<div class="d-flex flex-column gap-2 p-1">${itemsHtml}</div>`;
    } else if (pkCalMode === 'week') {
        const mon = getMonday(focus);
        const sun = new Date(mon.getFullYear(), mon.getMonth(), mon.getDate() + 6);
        if (rangeEl) rangeEl.textContent = `${mon.getDate()} ${MONTHS_SHORT[mon.getMonth()]} – ${sun.getDate()} ${MONTHS_SHORT[sun.getMonth()]}`;
        let cols = '';
        for (let i = 0; i < 7; i++) {
            const d = new Date(mon.getFullYear(), mon.getMonth(), mon.getDate() + i);
            const ymd = fmtYmd(d);
            const info = getItemsForDate(ymd);
            let cards = '';
            info.spts.forEach(s => {
                const isSel = (selectedSptId && Number(selectedSptId) === Number(s.id) && ymd === selectedCalDate);
                cards += `<div class="ncal-ev-card" style="--nc-c:${escHtml(s.color)}; --nc-bg:${escHtml(s.color)}18; cursor:pointer; ${isSel ? 'box-shadow:0 0 0 2px ' + escHtml(s.color) + ';' : ''}" onclick="event.stopPropagation(); selectCalendarDate('${ymd}', ${Number(s.id)})">
                    <div class="fw-bold text-truncate">${escHtml(s.cats[0] || 'SPT Dinas')}</div>
                    <div class="fs-10 text-muted text-truncate">${escHtml(s.location || s.spt_number)}</div>
                </div>`;
            });
            info.events.forEach(ev => {
                cards += `<div class="ncal-ev-card" style="--nc-c:#0ea5e9; --nc-bg:#0ea5e918;">
                    <div class="fw-bold text-truncate">${escHtml(ev.title)}</div>
                    <div class="fs-10 text-muted text-uppercase">${escHtml(ev.category)}</div>
                </div>`;
            });
            info.todos.forEach(td => {
                const done = Number(td.is_done) === 1;
                cards += `<div class="ncal-ev-card" style="--nc-c:#f59e0b; --nc-bg:#f59e0b18; ${done ? 'opacity:.55;text-decoration:line-through;' : ''}">
                    <div class="fw-semibold text-truncate"><i class="fa-regular fa-square-check me-1"></i>${escHtml(td.title)}</div>
                </div>`;
            });
            if (!cards) cards = `<div class="text-center text-muted fs-10 opacity-25 py-4">—</div>`;
            cols += `<div class="ncal-week-col">
                <div class="ncal-week-col-hdr ${ymd === selectedCalDate ? 'is-active' : ''}" onclick="selectCalendarDate('${ymd}')">
                    <span>${DAYS_SHORT[d.getDay()]}</span><span class="ncal-week-date-pill">${d.getDate()}</span>
                </div>
                <div class="ncal-week-col-body" onclick="selectCalendarDate('${ymd}')">${cards}</div>
            </div>`;
        }
        canvas.innerHTML = `<div class="ncal-week-grid">${cols}</div>`;
    } else if (pkCalMode === 'month') {
        if (rangeEl) rangeEl.textContent = `${MONTHS_ID[mo]} ${yr}`;
        const first = new Date(yr, mo, 1);
        const leadPad = (first.getDay() + 6) % 7;
        const start = new Date(yr, mo, 1 - leadPad);
        let html = `<div style="display:grid;grid-template-columns:repeat(7,minmax(0,1fr));border-bottom:1px solid #e2e8f0;flex:0 0 auto;">` +
            ['Sen','Sel','Rab','Kam','Jum','Sab','Min'].map(w => `<div class="text-center py-1.5 fs-11 fw-bold text-muted">${w}</div>`).join('') +
            `</div><div style="display:grid;grid-template-columns:repeat(7,minmax(0,1fr));grid-template-rows:repeat(6,88px);flex:0 0 auto;">`;
        for (let i = 0; i < 42; i++) {
            const d = new Date(start.getFullYear(), start.getMonth(), start.getDate() + i);
            const ymd = fmtYmd(d);
            const info = getItemsForDate(ymd);
            const total = info.spts.length + info.events.length + info.todos.length;
            let chips = '';
            const maxShow = total > 3 ? 2 : 3;
            info.spts.slice(0, maxShow).forEach(s => {
                chips += `<div class="ncal-ev-card text-truncate" style="--nc-c:${escHtml(s.color)};--nc-bg:${escHtml(s.color)}18;margin-bottom:0;padding:1px 4px;font-size:9.5px;line-height:1.25;white-space:nowrap;cursor:pointer;" onclick="event.stopPropagation(); selectCalendarDate('${ymd}', ${Number(s.id)})" title="${escHtml(s.cats[0] || s.spt_number)}">${escHtml(s.cats[0] || s.spt_number)}</div>`;
            });
            if (total > maxShow) chips += `<div class="text-muted fw-bold" style="font-size:9px;line-height:1.15;">+${total - maxShow} lainnya</div>`;
            html += `<div class="border-end border-bottom ${d.getMonth() !== mo ? 'bg-light opacity-50' : ''} ${ymd === selectedCalDate ? 'bg-primary bg-opacity-10' : ''}" style="height:88px;padding:4px 5px;overflow:hidden;cursor:pointer;" onclick="selectCalendarDate('${ymd}')">
                <div class="d-flex justify-content-between align-items-center" style="margin-bottom:2px;">
                    <span class="fs-11 fw-bold ${ymd === selectedCalDate ? 'badge bg-danger rounded-pill' : ''}">${d.getDate()}</span>
                </div>
                <div class="d-flex flex-column" style="gap:2px;">${chips}</div>
            </div>`;
        }
        html += `</div>`;
        canvas.innerHTML = html;
    } else {
        if (rangeEl) rangeEl.textContent = `12 Bulan (${yr})`;
        let html = `<div class="pkcal-year-grid" style="max-height:500px;overflow-y:auto;">`;
        for (let m = 0; m < 12; m++) {
            const first = new Date(yr, m, 1);
            const daysInMo = new Date(yr, m + 1, 0).getDate();
            const pad = (first.getDay() + 6) % 7;
            const mPref = yr + '-' + String(m + 1).padStart(2, '0');
            html += `<div class="pkcal-month-card">
                <div class="fw-bold fs-12 text-dark mb-1">${MONTHS_ID[m]}</div>
                <div class="pkcal-days">` +
                ['Sn','Sl','Rb','Km','Jm','Sb','Mg'].map(w => `<div class="fs-9 text-muted fw-bold">${w}</div>`).join('');
            for (let p = 0; p < pad; p++) html += `<div></div>`;
            for (let d = 1; d <= daysInMo; d++) {
                const ds = mPref + '-' + String(d).padStart(2, '0');
                const info = getItemsForDate(ds);
                const hasSpt = info.spts.length > 0;
                const st = hasSpt ? `background:${escHtml(info.spts[0].color)};` : '';
                html += `<div class="pkcal-day ${hasSpt ? 'has-spt' : ''} ${ds === selectedCalDate ? 'is-selected' : ''}" style="${st}" onclick="selectCalendarDate('${ds}')">${d}</div>`;
            }
            html += `</div></div>`;
        }
        html += `</div>`;
        canvas.innerHTML = html;
    }
}

function selectCalendarDate(dateStr, sptId = null) {
    selectedCalDate = dateStr;
    selectedSptId = sptId ? Number(sptId) : null;
    const tdInput = document.getElementById('todoDateInput');
    if (tdInput) tdInput.value = dateStr;
    const evStart = document.getElementById('evStartInput');
    const evEnd = document.getElementById('evEndInput');
    if (evStart) evStart.value = dateStr;
    if (evEnd) evEnd.value = dateStr;
    renderAll();
}

function formatSptNumberedLinesHtml(raw) {
    return String(raw || '')
        .replace(/\r/g, '')
        .replace(/([^\n])\s+(?=\d+\.\s)/g, '$1\n')
        .split('\n')
        .map(l => l.trim())
        .filter(Boolean)
        .map(l => escHtml(l))
        .join('<br>');
}

function formatSptTitleHtml(raw, subRows) {
    const dedupBlocks = (arr) => {
        const seen = new Set();
        const out = [];
        arr.forEach(item => {
            const t = String(item || '').trim();
            if (!t) return;
            const key = t.toLowerCase().replace(/\s+/g, ' ');
            if (!seen.has(key)) {
                seen.add(key);
                out.push(t);
            }
        });
        return out;
    };
    if (Array.isArray(subRows) && subRows.length > 1) {
        const uniq = dedupBlocks(subRows.map(sr => sr.uraian || '-'));
        return uniq.map((u, idx) => {
            const sep = idx > 0 ? 'border-top: 1px solid #e2e8f0; padding-top: 6px; margin-top: 6px;' : '';
            return `<div style="${sep}">${formatSptNumberedLinesHtml(u)}</div>`;
        }).join('');
    }
    const txt = String(raw || '').trim();
    if (!txt) return '-';
    const blocks = dedupBlocks(txt.split(/\s*\+\s*/));
    if (blocks.length > 1) {
        return blocks.map((blk, idx) => {
            const sep = idx > 0 ? 'border-top: 1px solid #e2e8f0; padding-top: 6px; margin-top: 6px;' : '';
            return `<div style="${sep}">${formatSptNumberedLinesHtml(blk)}</div>`;
        }).join('');
    }
    return formatSptNumberedLinesHtml(txt);
}

function getGDriveUrls(rawUrl) {
    const u = String(rawUrl || '').trim();
    const m = u.match(/\/file\/d\/([a-zA-Z0-9_-]+)/) || u.match(/[?&]id=([a-zA-Z0-9_-]+)/);
    if (m && m[1]) {
        return {
            previewUrl: `https://drive.google.com/file/d/${m[1]}/preview`,
            downloadUrl: `https://drive.google.com/uc?export=download&id=${m[1]}`,
            rawUrl: u
        };
    }
    return { previewUrl: u, downloadUrl: u, rawUrl: u };
}

function openSptFilePreview(rawUrl, sptNumber) {
    const urls = getGDriveUrls(rawUrl);
    const lbl = document.getElementById('previewSptNumLabel');
    const dl = document.getElementById('previewSptDownloadBtn');
    const tab = document.getElementById('previewSptOpenTabBtn');
    const ifr = document.getElementById('previewSptIframe');
    if (lbl) lbl.textContent = sptNumber || '-';
    if (dl) dl.href = urls.downloadUrl;
    if (tab) tab.href = urls.rawUrl;
    if (ifr) ifr.src = urls.previewUrl;
    const modalEl = document.getElementById('modalPreviewSptPdf');
    if (modalEl && typeof bootstrap !== 'undefined') {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    } else if (urls.rawUrl) {
        window.open(urls.rawUrl, '_blank', 'noopener');
    }
}

function renderSptFileBtns(rawUrl, sptNumber, tableOnly = false) {
    if (!rawUrl) return '';
    const urls = getGDriveUrls(rawUrl);
    const uArg = escHtml(JSON.stringify(rawUrl));
    const nArg = escHtml(JSON.stringify(sptNumber || ''));
    if (tableOnly) {
        return `<button type="button" class="btn btn-xs btn-outline-primary rounded-pill px-2 py-0 fs-10" onclick="event.stopPropagation(); openSptFilePreview(${uArg}, ${nArg})" title="Preview Dokumen SPT" aria-label="Preview Dokumen SPT"><i class="fa-regular fa-eye"></i></button>`;
    }
    return `<div class="d-inline-flex align-items-center gap-1 flex-shrink-0">
        <button type="button" class="btn btn-xs btn-outline-primary rounded-pill px-2 py-0 fs-10 fw-semibold" onclick="event.stopPropagation(); openSptFilePreview(${uArg}, ${nArg})" title="Preview Dokumen SPT" aria-label="Preview Dokumen SPT"><i class="fa-regular fa-eye"></i></button>
        <a href="${escHtml(urls.downloadUrl)}" target="_blank" rel="noopener" class="btn btn-xs btn-outline-secondary rounded-pill px-2 py-0 fs-10 fw-semibold" onclick="event.stopPropagation()" title="Download SPT" aria-label="Download SPT"><i class="fa-solid fa-download"></i></a>
    </div>`;
}

function renderSelectedDatePanel() {
    const head = document.getElementById('selectedDateHeading');
    const cnt = document.getElementById('selectedDateCount');
    const body = document.getElementById('selectedDateActivities');
    if (!head || !body) return;
    const dtObj = parseLocal(selectedCalDate);
    head.textContent = `${DAYS_SHORT[dtObj.getDay()]}, ${dtObj.getDate()} ${MONTHS_SHORT[dtObj.getMonth()]} ${dtObj.getFullYear()}`;
    const info = getItemsForDate(selectedCalDate);
    let displaySpts = info.spts;
    let isFilteredSingleSpt = false;
    if (selectedSptId) {
        const matched = info.spts.filter(s => Number(s.id) === Number(selectedSptId));
        if (matched.length > 0) {
            displaySpts = matched;
            isFilteredSingleSpt = true;
        }
    }
    const displayEvents = isFilteredSingleSpt ? [] : info.events;
    if (cnt) cnt.textContent = displaySpts.length + displayEvents.length;

    let html = '';
    if (displaySpts.length === 0 && displayEvents.length === 0) {
        html = `<div class="text-muted fs-11.5 text-center py-2">Tidak ada SPT / agenda pada tanggal ini.</div>`;
    } else {
        if (isFilteredSingleSpt && info.spts.length > 1) {
            html += `<div class="d-flex justify-content-between align-items-center mb-1.5 px-1">
                <span class="fs-10.5 text-muted">Menampilkan 1 kegiatan terpilih</span>
                <button type="button" class="btn btn-link btn-sm p-0 fs-10.5 fw-semibold text-decoration-none" onclick="selectCalendarDate('${escHtml(selectedCalDate)}')">Lihat semua (${info.spts.length})</button>
            </div>`;
        }
        displaySpts.forEach(s => {
            html += `<div class="p-2 rounded-2 border mb-1.5" style="border-left: 3px solid ${escHtml(s.color)} !important; background:#f8fafc;">
                <div class="font-monospace fw-bold fs-10.5 text-primary text-break">${escHtml(s.spt_number)}</div>
                <div class="mt-1">
                    <span class="badge bg-primary bg-opacity-10 text-primary fs-9.5 text-wrap text-start" style="display: inline-block; max-width: 100%; white-space: normal !important; word-break: break-word; line-height: 1.35;">${escHtml(s.role)}</span>
                </div>
                <div class="fw-semibold fs-11.5 text-dark mt-1" style="line-height: 1.4;">${formatSptTitleHtml(s.title, s.sub_rows)}</div>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-1 mt-1">
                    <div class="fs-10.5 text-muted"><i class="fa-solid fa-location-dot me-1"></i>${escHtml(s.location || '-')}</div>
                    ${s.spt_file_url ? renderSptFileBtns(s.spt_file_url, s.spt_number, false) : ''}
                </div>
            </div>`;
        });
        displayEvents.forEach(ev => {
            html += `<div class="p-2 rounded-2 border mb-1.5" style="border-left: 3px solid #0ea5e9 !important; background:#f0f9ff;">
                <div class="d-flex justify-content-between align-items-center">
                    <span class="badge bg-info text-white fs-9.5 text-uppercase">${escHtml(ev.category)}</span>
                    ${PK_IS_OWN ? `<button type="button" class="btn btn-xs text-danger p-0 border-0 bg-transparent" onclick="deletePersonalEvent(${ev.id})"><i class="fa-solid fa-trash-can"></i></button>` : ''}
                </div>
                <div class="fw-semibold fs-11.5 text-dark mt-0.5">${escHtml(ev.title)}</div>
            </div>`;
        });
    }
    body.innerHTML = html;
}

function setTodoFilter(f, btn) {
    activeTodoFilter = f;
    document.querySelectorAll('.todo-filter-btn').forEach(b => {
        b.classList.toggle('is-active', b === btn);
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
    if (kpiRatio) kpiRatio.textContent = `${doneAll}/${totalAll}`;

    let list = PK_TODOS.slice();
    if (activeTodoFilter === 'date') list = list.filter(t => t.todo_date === selectedCalDate);
    else if (activeTodoFilter === 'pending') list = list.filter(t => Number(t.is_done) === 0);
    if (countBadge) countBadge.textContent = list.length;

    if (list.length === 0) {
        container.innerHTML = `<div class="text-center text-muted fs-11.5 py-2">Belum ada catatan pekerjaan.</div>`;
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
                <input type="checkbox" class="form-check-input mt-0.5 flex-shrink-0" ${isDone ? 'checked' : ''} onchange="toggleTodoItem(${t.id})" style="cursor:pointer;">
                <div class="flex-grow-1 overflow-hidden">
                    <div class="todo-title-text fs-11.5 fw-semibold text-dark">${escHtml(t.title)}</div>
                    <div class="d-flex align-items-center gap-1.5 mt-0.5">
                        ${prioBadge[t.priority] || prioBadge.normal}
                        <span class="font-monospace fs-9.5 text-muted">${escHtml(t.todo_date)}</span>
                    </div>
                </div>
                <button type="button" class="btn btn-xs text-danger p-0 border-0 bg-transparent flex-shrink-0" onclick="deleteTodoItem(${t.id})"><i class="fa-solid fa-xmark"></i></button>
            </div>
        </div>`;
    }).join('');
}

function renderAll() {
    renderMiniCalendar();
    renderCenterCalendar();
    renderSelectedDatePanel();
    if (PK_IS_OWN) renderTodoList();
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
        if (dateEl.value && dateEl.value !== selectedCalDate && activeTodoFilter === 'date') selectedCalDate = dateEl.value;
        renderAll();
    } catch (err) { alert(err.message); }
    return false;
}

async function toggleTodoItem(id) {
    try {
        const res = await postPersonalAjax({ action: 'toggle_todo', id });
        const item = PK_TODOS.find(t => Number(t.id) === Number(id));
        if (item) item.is_done = res.is_done;
        renderAll();
    } catch (err) { alert(err.message); }
}

async function deleteTodoItem(id) {
    try {
        await postPersonalAjax({ action: 'delete_todo', id });
        PK_TODOS = PK_TODOS.filter(t => Number(t.id) !== Number(id));
        renderAll();
    } catch (err) { alert(err.message); }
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
    } catch (err) { alert(err.message); }
    return false;
}

async function deletePersonalEvent(id) {
    if (!confirm('Hapus agenda pribadi ini?')) return;
    try {
        await postPersonalAjax({ action: 'delete_event', id });
        PK_EVENTS = PK_EVENTS.filter(ev => Number(ev.id) !== Number(id));
        const kpiEv = document.getElementById('kpiEventCount');
        if (kpiEv) kpiEv.textContent = PK_EVENTS.length;
        renderAll();
    } catch (err) { alert(err.message); }
}

function toggleSptRecap() {
    const body = document.getElementById('sptRecapBody');
    const btn = document.getElementById('btnToggleSptRecap');
    if (!body || !btn) return;
    const isHidden = body.style.display === 'none';
    body.style.display = isHidden ? '' : 'none';
    btn.innerHTML = isHidden
        ? '<i class="fa-solid fa-chevron-up me-1"></i> Sembunyikan Rekap'
        : '<i class="fa-solid fa-table me-1"></i> Buka Rekap SPT';
}

function filterPersonalSpts() {
    const q = (document.getElementById('sptPersonalSearch')?.value || '').toLowerCase().trim();
    document.querySelectorAll('#personalSptTable tbody tr.personal-spt-row').forEach(r => {
        r.style.display = (!q || (r.getAttribute('data-search') || '').includes(q)) ? '' : 'none';
    });
}

function syncSptGoogleSheetNow() {
    const btn = document.getElementById('btnGsSyncNow');
    const fb = document.getElementById('gsSyncFeedback');
    const url = (document.getElementById('gsSheetUrlInput')?.value || '').trim();
    const enabled = document.getElementById('gsAutoSyncCheck')?.checked ? '1' : '0';
    const interval = document.getElementById('gsIntervalSelect')?.value || '15';
    if (!url) {
        if (fb) {
            fb.className = 'mt-2 fs-11.5 text-danger fw-semibold';
            fb.textContent = 'Isi link Google Sheets terlebih dahulu.';
        }
        return;
    }
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Menyinkronkan...';
    }
    if (fb) {
        fb.className = 'mt-2 fs-11.5 text-muted';
        fb.textContent = 'Mengunduh & memproses data terbaru dari Google Sheets...';
    }
    const body = new URLSearchParams({
        action: 'sync_now',
        year: String(PK_YEAR),
        sheet_url: url,
        auto_sync_enabled: enabled,
        sync_interval_minutes: interval
    });
    fetch('api/sync_spt_sheet.php', { method: 'POST', body })
        .then(r => r.json())
        .then(res => {
            if (res && res.ok) {
                window.location.href = `kalender_pribadi.php?year=${PK_YEAR}&uid=office&bulk_updated=${Number(res.upserted || 0)}`;
            } else {
                if (fb) {
                    fb.className = 'mt-2 fs-11.5 text-danger fw-semibold';
                    fb.textContent = (res && res.error) ? res.error : 'Gagal menyinkronkan Google Sheets.';
                }
            }
        })
        .catch(() => {
            if (fb) {
                fb.className = 'mt-2 fs-11.5 text-danger fw-semibold';
                fb.textContent = 'Koneksi gagal saat menghubungi server sinkronisasi.';
            }
        })
        .finally(() => {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-arrows-rotate me-1"></i> Sinkronkan Sekarang';
            }
        });
}

function setMobileCalPane(pane) {
    document.body.classList.remove('mr-mob-pane-cal', 'mr-mob-pane-todo', 'mr-mob-pane-recap');
    document.body.classList.add('mr-mob-pane-' + pane);
    const map = { cal: 'mobTabCal', todo: 'mobTabTodo', recap: 'mobTabRecap' };
    Object.keys(map).forEach(k => {
        const btn = document.getElementById(map[k]);
        if (!btn) return;
        btn.classList.toggle('is-active', k === pane);
    });
    if (pane === 'recap') {
        const rb = document.getElementById('sptRecapBody');
        if (rb && rb.style.display === 'none' && typeof toggleSptRecap === 'function') {
            toggleSptRecap();
        }
    }
}

document.addEventListener('DOMContentLoaded', () => {
    document.body.classList.add('mr-mob-pane-cal');
    renderAll();
    // Auto-sync berkala di latar belakang (non-blocking)
    setTimeout(() => {
        fetch(`api/sync_spt_sheet.php?action=auto&year=${PK_YEAR}`)
            .then(r => r.json())
            .then(res => {
                if (res && res.ok && res.synced && Number(res.upserted || 0) > 0) {
                    const badge = document.getElementById('gsSyncStatusBadge');
                    if (badge) badge.textContent = `Baru disinkronkan (${res.upserted} SPT)`;
                }
            })
            .catch(() => {});
    }, 1200);
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
