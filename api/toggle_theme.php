<?php
// api/toggle_theme.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    exit;
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

$raw = file_get_contents('php://input');
$input = [];
if (!empty($raw)) {
    $decoded = json_decode($raw, true);
    if (is_array($decoded)) {
        $input = $decoded;
    }
}
if (empty($input)) {
    $input = !empty($_POST) ? $_POST : $_GET;
}

$validPresets = [
    'nordic-light'   => 'light',
    'emerald-breeze' => 'light',
    'warm-sand'      => 'light',
    'lavender-mist'  => 'light',
    'obsidian-dark'  => 'dark',
    'midnight-ocean' => 'dark',
    'forest-night'   => 'dark',
    'rose-graphite'  => 'dark',
];

$preset = isset($input['preset']) ? strtolower(trim((string)$input['preset'])) : '';
$theme  = isset($input['theme']) ? strtolower(trim((string)$input['theme'])) : '';

if ($preset !== '' && isset($validPresets[$preset])) {
    $theme = $validPresets[$preset];
} else {
    if (!in_array($theme, ['light', 'dark'], true)) {
        $theme = 'light';
    }
    $preset = ($theme === 'dark') ? 'obsidian-dark' : 'nordic-light';
}

// Set cookies
setcookie('version', $theme, time() + (365 * 24 * 60 * 60), '/');
setcookie('mr_theme_preset', $preset, time() + (365 * 24 * 60 * 60), '/');
$_COOKIE['version'] = $theme;
$_COOKIE['mr_theme_preset'] = $preset;

// If user logged in, persist to database and session
$userId = $input['user_id'] ?? ($_SESSION['user_id'] ?? null);
if ($userId) {
    try {
        $pdo = getDbConnection();
        $stmt = $pdo->prepare("UPDATE users SET theme_mode = ? WHERE id = ?");
        $stmt->execute([$theme, $userId]);
        $_SESSION['user_theme'] = $theme;
    } catch (Exception $e) {}
}

echo json_encode(['success' => true, 'theme' => $theme, 'preset' => $preset]);
