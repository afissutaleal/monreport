<?php
// includes/modules/spt_gsheet_sync_helper.php
// Sinkronisasi otomatis berkala Jadwal SPT dari Google Sheets

require_once __DIR__ . '/spt_import_helper.php';

define('DEFAULT_SPT_GSHEET_URL', 'https://docs.google.com/spreadsheets/d/13cis46xHAwPsTg95Fg6UReaY4G2Dnw47cjHfIPDnKHE/edit?gid=260020556#gid=260020556');

function ensureSptSyncSettingsTable(PDO $pdo): void {
    static $done = false;
    if ($done) return;
    $done = true;

    $isMysql = function_exists('dbIsMysql') ? dbIsMysql() : ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql');
    if ($isMysql) {
        $pdo->exec("CREATE TABLE IF NOT EXISTS spt_sync_settings (
            id INT AUTO_INCREMENT PRIMARY KEY,
            year INT NOT NULL DEFAULT 2026,
            sheet_url TEXT NULL,
            auto_sync_enabled TINYINT(1) NOT NULL DEFAULT 1,
            sync_interval_minutes INT NOT NULL DEFAULT 15,
            last_sync_at DATETIME NULL,
            last_sync_status VARCHAR(20) NOT NULL DEFAULT 'idle',
            last_sync_count INT NOT NULL DEFAULT 0,
            last_sync_error TEXT NULL,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_spt_sync_year (year)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        try {
            $cols = $pdo->query("SHOW COLUMNS FROM spt_sync_settings LIKE 'year'")->fetchAll();
            if (empty($cols)) {
                $pdo->exec("ALTER TABLE spt_sync_settings ADD COLUMN year INT NOT NULL DEFAULT 2026 AFTER id");
                $pdo->exec("UPDATE spt_sync_settings SET year = 2026 WHERE id = 1");
                $pdo->exec("ALTER TABLE spt_sync_settings ADD UNIQUE KEY uniq_spt_sync_year (year)");
            }
        } catch (Throwable $e) {}
    } else {
        $pdo->exec("CREATE TABLE IF NOT EXISTS spt_sync_settings (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            year INTEGER NOT NULL DEFAULT 2026,
            sheet_url TEXT,
            auto_sync_enabled INTEGER NOT NULL DEFAULT 1,
            sync_interval_minutes INTEGER NOT NULL DEFAULT 15,
            last_sync_at TEXT,
            last_sync_status TEXT NOT NULL DEFAULT 'idle',
            last_sync_count INTEGER NOT NULL DEFAULT 0,
            last_sync_error TEXT,
            updated_at TEXT DEFAULT CURRENT_TIMESTAMP
        )");
        $cols = $pdo->query("PRAGMA table_info(spt_sync_settings)")->fetchAll(PDO::FETCH_ASSOC);
        $hasYear = false;
        foreach ($cols as $c) {
            if (($c['name'] ?? '') === 'year') { $hasYear = true; break; }
        }
        if (!$hasYear) {
            $pdo->exec("ALTER TABLE spt_sync_settings ADD COLUMN year INTEGER NOT NULL DEFAULT 2026");
            $pdo->exec("UPDATE spt_sync_settings SET year = 2026 WHERE id = 1");
        }
        $pdo->exec("CREATE UNIQUE INDEX IF NOT EXISTS uniq_spt_sync_year ON spt_sync_settings(year)");
    }

    $chk2026 = (int)$pdo->query("SELECT COUNT(*) FROM spt_sync_settings WHERE year = 2026")->fetchColumn();
    if ($chk2026 === 0) {
        $ins = $pdo->prepare("INSERT INTO spt_sync_settings (year, sheet_url, auto_sync_enabled, sync_interval_minutes, last_sync_status, last_sync_count) VALUES (2026, ?, 1, 15, 'idle', 0)");
        $ins->execute([DEFAULT_SPT_GSHEET_URL]);
    }
    $chk2027 = (int)$pdo->query("SELECT COUNT(*) FROM spt_sync_settings WHERE year = 2027")->fetchColumn();
    if ($chk2027 === 0) {
        $ins27 = $pdo->prepare("INSERT INTO spt_sync_settings (year, sheet_url, auto_sync_enabled, sync_interval_minutes, last_sync_status, last_sync_count) VALUES (2027, '', 1, 15, 'idle', 0)");
        $ins27->execute();
    }
}

function getSptSyncSettings(PDO $pdo, int $year = 2026): array {
    ensureSptSyncSettingsTable($pdo);
    $st = $pdo->prepare("SELECT * FROM spt_sync_settings WHERE year = ? LIMIT 1");
    $st->execute([$year]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        $defUrl = ($year === 2026) ? DEFAULT_SPT_GSHEET_URL : '';
        $ins = $pdo->prepare("INSERT INTO spt_sync_settings (year, sheet_url, auto_sync_enabled, sync_interval_minutes, last_sync_status, last_sync_count) VALUES (?, ?, 1, 15, 'idle', 0)");
        $ins->execute([$year, $defUrl]);
        $st->execute([$year]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
    }
    return $row ?: [
        'year' => $year,
        'sheet_url' => ($year === 2026) ? DEFAULT_SPT_GSHEET_URL : '',
        'auto_sync_enabled' => 1,
        'sync_interval_minutes' => 15,
        'last_sync_at' => null,
        'last_sync_status' => 'idle',
        'last_sync_count' => 0,
        'last_sync_error' => '',
    ];
}

function sptBuildGoogleSheetExportUrl(string $rawUrl): array {
    $u = trim($rawUrl);
    if ($u === '') {
        throw new InvalidArgumentException('Link Google Sheets belum diisi.');
    }
    if (preg_match('#https?://docs\.google\.com/spreadsheets/d/([a-zA-Z0-9-_]+)#i', $u, $m)) {
        $docId = $m[1];
        $gid = '';
        if (preg_match('/[?&#]gid=(\d+)/i', $u, $gm)) {
            $gid = $gm[1];
        }
        $exportUrl = 'https://docs.google.com/spreadsheets/d/' . $docId . '/export?format=csv' . ($gid !== '' ? '&gid=' . $gid : '');
        return ['url' => $exportUrl, 'ext' => 'csv'];
    }
    if (preg_match('/\.(xlsx)(\?.*)?$/i', $u)) {
        return ['url' => $u, 'ext' => 'xlsx'];
    }
    return ['url' => $u, 'ext' => 'csv'];
}

function sptDownloadRemoteSheet(string $url): string {
    $execCurl = static function (bool $verifySsl) use ($url): array {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_TIMEOUT => 25,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_USERAGENT => 'MonReport-SPT-Sync/1.0',
            CURLOPT_SSL_VERIFYPEER => $verifySsl,
        ]);
        $body = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $ct = (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
        $errno = curl_errno($ch);
        $err = curl_error($ch);
        curl_close($ch);
        return ['body' => $body, 'code' => $code, 'ct' => $ct, 'errno' => $errno, 'err' => $err];
    };

    $res = $execCurl(true);
    if ($res['errno'] === 60 || $res['errno'] === 77) {
        // Fallback when local Windows PHP lacks CA bundle
        $res = $execCurl(false);
    }
    if ($res['errno'] !== 0) {
        throw new RuntimeException('Gagal mengunduh spreadsheet: ' . $res['err']);
    }
    if ($res['code'] !== 200) {
        throw new RuntimeException('Google Sheets mengembalikan HTTP ' . $res['code'] . '. Pastikan akses link disetel ke "Siapa saja yang memiliki link dapat melihat".');
    }
    $body = (string)$res['body'];
    if (stripos($res['ct'], 'text/html') !== false || stripos(ltrim($body), '<!DOCTYPE html') === 0 || stripos(ltrim($body), '<html') === 0) {
        throw new RuntimeException('Link mengembalikan halaman login/HTML, bukan file CSV. Pastikan Google Sheets dibagikan publik (Viewer).');
    }
    if (strlen($body) < 30) {
        throw new RuntimeException('File spreadsheet kosong atau tidak valid.');
    }
    return $body;
}

function sptRunGoogleSheetSync(PDO $pdo, int $fallbackLeaderId, bool $force = false, int $year = 2026): array {
    $settings = getSptSyncSettings($pdo, $year);
    $sheetUrl = trim((string)($settings['sheet_url'] ?? ''));
    $enabled = ((int)($settings['auto_sync_enabled'] ?? 1)) === 1;
    $intervalMin = max(1, (int)($settings['sync_interval_minutes'] ?? 15));

    if (!$force) {
        if (!$enabled || $sheetUrl === '') {
            return ['ok' => true, 'synced' => false, 'skipped' => true, 'reason' => 'disabled', 'settings' => $settings];
        }
        $lastSyncAt = trim((string)($settings['last_sync_at'] ?? ''));
        if ($lastSyncAt !== '') {
            $elapsed = time() - (int)strtotime($lastSyncAt);
            if ($elapsed >= 0 && $elapsed < ($intervalMin * 60)) {
                return ['ok' => true, 'synced' => false, 'skipped' => true, 'reason' => 'not_due', 'settings' => $settings];
            }
        }
    }

    $nowStr = date('Y-m-d H:i:s');
    try {
        $target = sptBuildGoogleSheetExportUrl($sheetUrl);
        $content = sptDownloadRemoteSheet($target['url']);
        $tmpFile = tempnam(sys_get_temp_dir(), 'spt_gs_') . '.' . $target['ext'];
        file_put_contents($tmpFile, $content);
        try {
            $upserted = sptImportSpreadsheetFile($pdo, $tmpFile, $target['ext'], $fallbackLeaderId);
        } finally {
            @unlink($tmpFile);
        }

        $upd = $pdo->prepare("UPDATE spt_sync_settings SET last_sync_at = ?, last_sync_status = 'ok', last_sync_count = ?, last_sync_error = '', updated_at = ? WHERE year = ?");
        $upd->execute([$nowStr, $upserted, $nowStr, $year]);

        return [
            'ok' => true,
            'synced' => true,
            'skipped' => false,
            'year' => $year,
            'upserted' => $upserted,
            'last_sync_at' => $nowStr,
            'settings' => getSptSyncSettings($pdo, $year),
        ];
    } catch (Throwable $e) {
        $upd = $pdo->prepare("UPDATE spt_sync_settings SET last_sync_at = ?, last_sync_status = 'error', last_sync_error = ?, updated_at = ? WHERE year = ?");
        $upd->execute([$nowStr, $e->getMessage(), $nowStr, $year]);

        return [
            'ok' => false,
            'synced' => false,
            'skipped' => false,
            'year' => $year,
            'error' => $e->getMessage(),
            'last_sync_at' => $nowStr,
            'settings' => getSptSyncSettings($pdo, $year),
        ];
    }
}
