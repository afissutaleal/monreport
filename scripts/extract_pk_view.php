<?php
// scripts/extract_pk_view.php
$file = __DIR__ . '/../pk_view.php';
$content = file_get_contents($file);

if (preg_match('/<style>(.*?)<\/style>/s', $content, $m)) {
    $css = trim($m[1]);
    file_put_contents(__DIR__ . '/../assets/css/pages/pk-view.css', $css);
    echo "Extracted pk-view.css: " . strlen($css) . " bytes\n";

    // Remove the style tag from pk_view.php
    $newContent = preg_replace('/<style>.*?<\/style>\s*/s', '', $content, 1);
    file_put_contents($file, $newContent);
    echo "Removed inline style tag from pk_view.php\n";
} else {
    echo "Style tag not found in pk_view.php\n";
}
