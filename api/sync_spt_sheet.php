<?php
// api/sync_spt_sheet.php
// Endpoint AJAX untuk Auto-Sync berkala & Sinkronisasi Manual Google Sheets SPT

require_once __DIR__ . '/../includes/auth.php';
requireAuth();

date_default_timezone_set('Asia/Makassar');
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/modules/spt_gsheet_sync_helper.php';

$pdo = getDbConnection();
$user = currentUser();
$uid = (int)($user['id'] ?? 1);
$action = trim((string)($_REQUEST['action'] ?? 'auto'));

try {
    if ($action === 'save_settings' || $action === 'sync_now') {
        ensureSptSyncSettingsTable($pdo);
        if (isset($_POST['sheet_url'])) {
            $sheetUrl = trim((string)$_POST['sheet_url']);
            $enabled = isset($_POST['auto_sync_enabled']) ? ((int)$_POST['auto_sync_enabled'] ? 1 : 0) : 1;
            $interval = max(5, min(1440, (int)($_POST['sync_interval_minutes'] ?? 15)));
            $upd = $pdo->prepare("UPDATE spt_sync_settings SET sheet_url = ?, auto_sync_enabled = ?, sync_interval_minutes = ?, updated_at = ? WHERE id = 1");
            $upd->execute([$sheetUrl, $enabled, $interval, date('Y-m-d H:i:s')]);
        }
        if ($action === 'save_settings') {
            echo json_encode(['ok' => true, 'settings' => getSptSyncSettings($pdo)], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $res = sptRunGoogleSheetSync($pdo, $uid, true);
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit;
    }

    // action=auto: non-blocking periodic sync when calendar is opened
    $res = sptRunGoogleSheetSync($pdo, $uid, false);
    echo json_encode($res, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
