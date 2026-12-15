<?php
// api/delete_report.php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

$pdo = getDbConnection();
$raw = file_get_contents('php://input');
$input = json_decode($raw, true) ?? $_POST;

$reportId = (int)($input['report_id'] ?? 0);
if (!$reportId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID laporan tidak valid.']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT id, status, report_code FROM monitoring_reports WHERE id = ?");
    $stmt->execute([$reportId]);
    $rep = $stmt->fetch();

    if (!$rep) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Laporan tidak ditemukan.']);
        exit;
    }

    if ($rep['status'] !== 'draft' && !in_array($_SESSION['user_role'] ?? '', ['admin', 'koordinator'])) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Hanya draft laporan yang dapat dihapus.']);
        exit;
    }

    $del = $pdo->prepare("DELETE FROM monitoring_reports WHERE id = ?");
    $del->execute([$reportId]);

    echo json_encode([
        'success' => true,
        'message' => "Laporan/Draft {$rep['report_code']} berhasil dihapus."
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Gagal menghapus: ' . $e->getMessage()]);
}
