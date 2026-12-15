<?php
// scripts/extract_styles.php
$headFile = __DIR__ . '/../includes/head.php';
$content = file_get_contents($headFile);

if (preg_match('/<style>(.*?)<\/style>/s', $content, $matches)) {
    $css = trim($matches[1]);
    file_put_contents(__DIR__ . '/../assets/css/app-custom.css', $css);
    echo "Extracted app-custom.css: " . strlen($css) . " bytes\n";
} else {
    echo "No style tag found in head.php\n";
}
