<?php
// scripts/extract_rfm_styles.php
$file = __DIR__ . '/../monitoring_radio_fm.php';
$content = file_get_contents($file);

$cssExtracted = "/* assets/css/pages/monitoring-fm.css */\n\n";

// Find all <style>...</style> blocks
preg_match_all('/<style>(.*?)<\/style>/s', $content, $matches);
foreach ($matches[1] as $idx => $block) {
    $cssExtracted .= "/* --- Block " . ($idx + 1) . " --- */\n" . trim($block) . "\n\n";
}

file_put_contents(__DIR__ . '/../assets/css/pages/monitoring-fm.css', $cssExtracted);
echo "Extracted monitoring-fm.css: " . strlen($cssExtracted) . " bytes\n";

// Remove all <style>...</style> blocks from monitoring_radio_fm.php
$cleanContent = preg_replace('/<style>.*?<\/style>\s*/s', '', $content);
file_put_contents($file, $cleanContent);
echo "Removed all inline <style> tags from monitoring_radio_fm.php!\n";
