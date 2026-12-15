<?php
// scripts/minify_css.php
$source = __DIR__ . '/../assets/css/style.css';
$target = __DIR__ . '/../assets/css/style.min.css';

$css = file_get_contents($source);
$origLen = strlen($css);

// 1. Remove comments
$css = preg_replace('!/\*[^*]*\*+([^/][^*]*\*+)*/!', '', $css);
// 2. Remove whitespace around symbols
$css = preg_replace('/\s*([\{\};:,>~+])\s*/', '$1', $css);
// 3. Remove consecutive spaces & newlines
$css = preg_replace('/\s+/', ' ', $css);
// 4. Remove trailing semicolons in blocks
$css = str_replace(';}', '}', $css);
// 5. Trim
$css = trim($css);

$newLen = strlen($css);
file_put_contents($target, $css);

echo "Original style.css: " . number_format($origLen) . " bytes (31,125 lines)\n";
echo "Minified style.min.css: " . number_format($newLen) . " bytes\n";
echo "Saved: " . number_format($origLen - $newLen) . " bytes (" . round((($origLen - $newLen) / $origLen) * 100, 1) . "% compression)\n";
