<?php
// includes/modules/personal_calendar_helper.php
// Helper Kalender Pribadi Pegawai (1 Tahun) & To-Do List Pekerjaan Harian (SQLite & MySQL)

function ensurePersonalCalendarTables(PDO $pdo): void {
    static $done = false;
    if ($done) return;
    $done = true;

    $isMysql = function_exists('dbIsMysql') ? dbIsMysql() : ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql');
    if ($isMysql) {
        $pdo->exec("CREATE TABLE IF NOT EXISTS personal_todos (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            todo_date DATE NOT NULL,
            title VARCHAR(255) NOT NULL,
            notes TEXT NULL,
            priority VARCHAR(20) NOT NULL DEFAULT 'normal',
            is_done TINYINT(1) NOT NULL DEFAULT 0,
            done_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_pt_user_date (user_id, todo_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $pdo->exec("CREATE TABLE IF NOT EXISTS personal_calendar_events (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            event_date DATE NOT NULL,
            end_date DATE NULL,
            title VARCHAR(255) NOT NULL,
            category VARCHAR(40) NOT NULL DEFAULT 'pribadi',
            description TEXT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_pce_user_date (user_id, event_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } else {
        $pdo->exec("CREATE TABLE IF NOT EXISTS personal_todos (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            todo_date TEXT NOT NULL,
            title TEXT NOT NULL,
            notes TEXT,
            priority TEXT NOT NULL DEFAULT 'normal',
            is_done INTEGER NOT NULL DEFAULT 0,
            done_at TEXT,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP
        )");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_pt_user_date ON personal_todos(user_id, todo_date)");

        $pdo->exec("CREATE TABLE IF NOT EXISTS personal_calendar_events (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            event_date TEXT NOT NULL,
            end_date TEXT,
            title TEXT NOT NULL,
            category TEXT NOT NULL DEFAULT 'pribadi',
            description TEXT,
            created_at TEXT DEFAULT CURRENT_TIMESTAMP
        )");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_pce_user_date ON personal_calendar_events(user_id, event_date)");
    }
}

function normalizePersonBaseName(string $fullName): string {
    // Strip gelar depan/belakang umum agar cocok dengan nama di spreadsheet SPT
    $name = trim(explode(',', $fullName)[0]);
    $name = preg_replace('/\b(S\.Kom|S\.T\.?|S\.Si|S\.H\.?|S\.E\.?|S\.Sos|M\.M\.?|M\.T\.?|M\.Kom|A\.Md\.?|Drs?\.?|Ir\.?)\b/iu', '', $name);
    $name = preg_replace('/\s+/', ' ', trim($name, " .,;-\t\n\r"));
    return strtolower($name);
}

function getPersonalYearSpts(PDO $pdo, array $targetUser, int $year): array {
    if (function_exists('ensureSptFileUrlColumn')) ensureSptFileUrlColumn($pdo);
    $yrCol = function_exists('sqlYear') ? sqlYear('ms.start_date') : "strftime('%Y', ms.start_date)";
    $stmt = $pdo->prepare("
        SELECT ms.id, ms.spt_number, ms.spt_date, ms.title, ms.category_id, ms.category_ids, ms.location, ms.start_date, ms.end_date, ms.leader_id, u.name AS leader_name, ms.member_names, ms.status, ms.notes, ms.spt_file_url
        FROM monitoring_schedules ms
        LEFT JOIN users u ON ms.leader_id = u.id
        WHERE {$yrCol} = ?
        ORDER BY ms.start_date ASC, ms.id ASC
    ");
    $stmt->execute([(string)$year]);
    $all = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $uid = (int)($targetUser['id'] ?? 0);
    $baseName = normalizePersonBaseName((string)($targetUser['name'] ?? ''));
    $tokens = array_values(array_filter(explode(' ', $baseName), static fn($w) => strlen($w) >= 3));
    $firstTwo = count($tokens) >= 2 ? ($tokens[0] . ' ' . $tokens[1]) : $baseName;

    $matched = [];
    foreach ($all as $row) {
        $isMatch = ($uid > 0 && (int)($row['leader_id'] ?? 0) === $uid);
        if (!$isMatch && $baseName !== '') {
            $haystack = strtolower(trim(($row['leader_name'] ?? '') . ' ' . ($row['member_names'] ?? '')));
            if (strpos($haystack, $baseName) !== false) {
                $isMatch = true;
            } elseif ($firstTwo !== '' && strlen($firstTwo) >= 6 && strpos($haystack, $firstTwo) !== false) {
                $isMatch = true;
            }
        }
        if ($isMatch) {
            // Deteksi peran pegawai di SPT (Ketua / Anggota / Sub-tim mana)
            $roleLabel = 'Pelaksana';
            $lNorm = strtolower((string)($row['leader_name'] ?? ''));
            if ($baseName !== '' && (strpos($lNorm, $baseName) !== false || ($firstTwo !== '' && strpos($lNorm, $firstTwo) !== false))) {
                $roleLabel = 'Ketua Tim';
            }
            $rawMem = (string)($row['member_names'] ?? '');
            if (strpos($rawMem, '[Tim ') !== false) {
                foreach (explode(' | ', $rawMem) as $tb) {
                    $tbLow = strtolower($tb);
                    if (($baseName !== '' && strpos($tbLow, $baseName) !== false) || ($firstTwo !== '' && strpos($tbLow, $firstTwo) !== false)) {
                        if (preg_match('/^\[Tim\s+\d+\s*-\s*([^\]]+)\]/i', trim($tb), $m)) {
                            $roleLabel = trim($m[1]);
                            if (preg_match('/Ketua:\s*([^;]+)/i', $tb, $km)) {
                                $kLow = strtolower($km[1]);
                                if (strpos($kLow, $baseName) !== false || ($firstTwo !== '' && strpos($kLow, $firstTwo) !== false)) {
                                    $roleLabel .= ' (Ketua)';
                                }
                            }
                        }
                        break;
                    }
                }
            }
            $row['personal_role'] = $roleLabel;
            $matched[] = $row;
        }
    }
    return $matched;
}

function getOfficeYearSpts(PDO $pdo, int $year): array {
    if (function_exists('ensureSptFileUrlColumn')) ensureSptFileUrlColumn($pdo);
    $yrCol = function_exists('sqlYear') ? sqlYear('ms.start_date') : "strftime('%Y', ms.start_date)";
    $stmt = $pdo->prepare("
        SELECT ms.id, ms.spt_number, ms.spt_date, ms.title, ms.category_id, ms.category_ids, ms.location, ms.start_date, ms.end_date, ms.leader_id, u.name AS leader_name, ms.member_names, ms.status, ms.notes, ms.spt_file_url
        FROM monitoring_schedules ms
        LEFT JOIN users u ON ms.leader_id = u.id
        WHERE {$yrCol} = ?
        ORDER BY ms.start_date ASC, ms.id ASC
    ");
    $stmt->execute([(string)$year]);
    $all = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($all as &$row) {
        $leader = trim((string)($row['leader_name'] ?? ''));
        $row['personal_role'] = $leader !== '' ? $leader : 'Tim Balmon';
    }
    unset($row);
    return $all;
}
