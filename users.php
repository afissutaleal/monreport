<?php
// users.php - Terintegrasi ke Diskusi Tim & Personil Balmon
require_once __DIR__ . '/includes/auth.php';
requireAuth();

$tim = $_GET['tim'] ?? '';
$targetUrl = 'chat.php?tab=personil' . (!empty($tim) ? '&tim=' . urlencode($tim) : '');
header("Location: " . $targetUrl);
exit;
