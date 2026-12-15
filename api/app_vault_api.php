<?php
// api/app_vault_api.php
// Authenticated JSON API untuk Brankas Akun Aplikasi Pelaporan Balmon Samarinda
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/app_vault_helper.php';

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Silakan login terlebih dahulu.']);
    exit;
}

$pdo = getDbConnection();
vaultEnsureSchemaAndSeed($pdo);
$user = currentUser();
$actorName = (string)($user['name'] ?? ($_SESSION['user_name'] ?? 'Petugas'));

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$rawBody = file_get_contents('php://input');
$jsonBody = $rawBody ? (json_decode($rawBody, true) ?: []) : [];
$action = trim((string)($_GET['action'] ?? ($jsonBody['action'] ?? ($_POST['action'] ?? 'list'))));

try {
    if ($method === 'GET' && $action === 'list') {
        $items = vaultListDecrypted($pdo);
        $summary = vaultGetSummary($pdo);
        echo json_encode([
            'ok'      => true,
            'summary' => $summary,
            'items'   => $items,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'POST' && $action === 'save') {
        $id       = (int)($jsonBody['id'] ?? $_POST['id'] ?? 0);
        $appName  = trim((string)($jsonBody['app_name'] ?? $_POST['app_name'] ?? ''));
        $appDesc  = trim((string)($jsonBody['app_desc'] ?? $_POST['app_desc'] ?? ''));
        $appUrl   = trim((string)($jsonBody['app_url'] ?? $_POST['app_url'] ?? ''));
        $color    = trim((string)($jsonBody['accent_color'] ?? $_POST['accent_color'] ?? '#1D4ED8'));
        $icon     = trim((string)($jsonBody['icon_class'] ?? $_POST['icon_class'] ?? 'fa-key'));
        $username = trim((string)($jsonBody['username'] ?? $_POST['username'] ?? ''));
        $password = (string)($jsonBody['password'] ?? $_POST['password'] ?? '');
        $notes    = trim((string)($jsonBody['notes'] ?? $_POST['notes'] ?? ''));

        if ($appName === '') {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Nama aplikasi wajib diisi.']);
            exit;
        }
        if ($appUrl !== '' && !preg_match('#^https?://#i', $appUrl)) {
            $appUrl = 'https://' . $appUrl;
        }
        if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $color)) {
            $color = '#1D4ED8';
        }
        if (!preg_match('/^fa-[a-z0-9-]+$/', $icon)) {
            $icon = 'fa-key';
        }

        $uEnc = vaultEncrypt($username);
        $pEnc = vaultEncrypt($password);
        $nEnc = vaultEncrypt($notes);
        $now  = date('Y-m-d H:i:s');

        if ($id > 0) {
            $stmt = $pdo->prepare("
                UPDATE app_account_vault
                SET app_name = ?, app_desc = ?, app_url = ?, accent_color = ?, icon_class = ?,
                    username_enc = ?, password_enc = ?, notes_enc = ?, updated_by = ?, updated_at = ?
                WHERE id = ?
            ");
            $stmt->execute([$appName, $appDesc, $appUrl, $color, $icon, $uEnc, $pEnc, $nEnc, $actorName, $now, $id]);
        } else {
            $slugBase = preg_replace('/[^a-z0-9]+/', '-', strtolower($appName));
            $slug = trim($slugBase, '-') . '-' . substr(bin2hex(random_bytes(3)), 0, 6);
            $maxSort = (int)$pdo->query("SELECT COALESCE(MAX(sort_order), 0) FROM app_account_vault")->fetchColumn();
            $stmt = $pdo->prepare("
                INSERT INTO app_account_vault
                (app_slug, app_name, app_desc, app_url, accent_color, icon_class, username_enc, password_enc, notes_enc, updated_by, updated_at, sort_order)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$slug, $appName, $appDesc, $appUrl, $color, $icon, $uEnc, $pEnc, $nEnc, $actorName, $now, $maxSort + 1]);
            $id = (int)$pdo->lastInsertId();
        }

        echo json_encode([
            'ok'      => true,
            'id'      => $id,
            'summary' => vaultGetSummary($pdo),
            'items'   => vaultListDecrypted($pdo),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'POST' && $action === 'delete') {
        $id = (int)($jsonBody['id'] ?? $_POST['id'] ?? 0);
        if ($id <= 0) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'ID aplikasi tidak valid.']);
            exit;
        }
        $stmt = $pdo->prepare("DELETE FROM app_account_vault WHERE id = ?");
        $stmt->execute([$id]);

        echo json_encode([
            'ok'      => true,
            'summary' => vaultGetSummary($pdo),
            'items'   => vaultListDecrypted($pdo),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Aksi tidak dikenali.']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Gagal memproses brankas akun: ' . $e->getMessage()]);
}
