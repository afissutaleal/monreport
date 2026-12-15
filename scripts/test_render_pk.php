<?php
// scripts/test_render_pk.php
$_SESSION['user_id'] = 1;
$_SESSION['role'] = 'admin';
$_SESSION['name'] = 'Administrator';
$_SESSION['username'] = 'admin';

// Mock currentUser function if not present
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
    echo $e->getTraceAsString() . "\n";
}
