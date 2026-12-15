<?php
// scripts/test_render_pk2.php
require_once __DIR__ . '/../includes/auth.php';

// Mock session logged in
$pdo = getDbConnection();
$adminUser = $pdo->query("SELECT * FROM users WHERE role = 'admin' LIMIT 1")->fetch();
if ($adminUser) {
    $_SESSION['user_id'] = $adminUser['id'];
    $_SESSION['user_theme'] = 'light';
}

ob_start();
try {
    include __DIR__ . '/../pk_view.php';
    $output = ob_get_clean();
    echo "SUCCESS: Rendered " . strlen($output) . " bytes\n";
    if (preg_match('/<title>(.*?)<\/title>/i', $output, $m)) {
        echo "Title: " . $m[1] . "\n";
    }
} catch (Throwable $e) {
    ob_end_clean();
    echo "ERROR: " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine() . "\n";
}
