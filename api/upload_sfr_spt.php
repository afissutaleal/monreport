<?php
// api/upload_sfr_spt.php
// Unggah / ganti file Surat Perintah Tugas (SPT) resmi (.pdf / .jpg / .png) untuk laporan Monitoring SFR
@ini_set('display_errors', '0');
ob_start();
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/nota_dinas_helper.php';

header('Content-Type: application/json; charset=utf-8');

if (!isLoggedIn()) {
    while (ob_get_level() > 0) ob_end_clean();
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Sesi login berakhir. Silakan login kembali.']);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed.']);
    exit;
}

$pdo = getDbConnection();
$currentUser = currentUser();
$reportId = (int)($_POST['report_id'] ?? 0);

if ($reportId <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'ID laporan tidak valid.']);
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM monitoring_reports WHERE id = ?");
$stmt->execute([$reportId]);
$report = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$report) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'error' => 'Laporan tidak ditemukan.']);
    exit;
}

$isAllowed = ((int)$report['user_id'] === (int)($currentUser['id'] ?? 0))
    || isUserInSptOfficers($currentUser, $report)
    || (($currentUser['role'] ?? '') === 'admin');

if (!$isAllowed) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Hanya petugas pada Surat Tugas (SPT), pembuat laporan, atau admin yang dapat mengunggah file SPT.']);
    exit;
}

if (empty($_FILES['file_spt_scan']['name']) || $_FILES['file_spt_scan']['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'File SPT belum dipilih atau gagal diunggah.']);
    exit;
}

$origName = (string)$_FILES['file_spt_scan']['name'];
$fileSize = (int)$_FILES['file_spt_scan']['size'];
$ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

if (!in_array($ext, ['pdf', 'jpg', 'jpeg', 'png'], true)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Format file harus PDF, JPG, atau PNG.']);
    exit;
}
if ($fileSize > 10 * 1024 * 1024) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Ukuran file maksimal 10 MB.']);
    exit;
}

$uploadDir = __DIR__ . '/../uploads/spektrum_frekuensi';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0775, true);
}

$savedName = 'SPT_' . $reportId . '_' . time() . '_' . rand(100, 999) . '.' . $ext;
$destPath = $uploadDir . '/' . $savedName;
$relPath = 'uploads/spektrum_frekuensi/' . $savedName;

if (!move_uploaded_file($_FILES['file_spt_scan']['tmp_name'], $destPath)) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Gagal menyimpan file SPT ke server.']);
    exit;
}

$tech = json_decode($report['technical_data'] ?? '{}', true);
if (!is_array($tech)) $tech = [];
if (!isset($tech['attachments']) || !is_array($tech['attachments'])) {
    $tech['attachments'] = [];
}
$tech['attachments']['spt_scan'] = $relPath;
$tech['attachments']['spt_scan_name'] = $origName;

$stmtUpd = $pdo->prepare("UPDATE monitoring_reports SET technical_data = ?, updated_at = datetime('now') WHERE id = ?");
$stmtUpd->execute([json_encode($tech, JSON_UNESCAPED_UNICODE), $reportId]);

while (ob_get_level() > 0) ob_end_clean();
echo json_encode([
    'ok'       => true,
    'spt_scan' => $relPath,
    'filename' => $origName,
    'message'  => 'File SPT berhasil diunggah.'
], JSON_UNESCAPED_UNICODE);
