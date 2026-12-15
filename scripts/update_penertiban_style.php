<?php
// scripts/update_penertiban_style.php
$file = __DIR__ . '/../monitoring_penertiban_alat.php';
$content = file_get_contents($file);

$replacement = <<<HTML
        <!-- Styling khusus banner & modul telah dipindahkan ke assets/css/pages/monitoring.css (Cachable) -->
        <style>
        .cat-hero-banner {
            background: <?= \$activeCatGradient ?> !important;
            box-shadow: 0 12px 32px <?= \$activeCatColor ?>35, 0 2px 8px rgba(0, 0, 0, 0.05) !important;
        }
        .btn-cat-white {
            color: <?= \$activeCatColor ?> !important;
        }
        </style>
HTML;

$newContent = preg_replace('/<!-- ============================================================ -->\s*<!-- STYLING KHUSUS TAMPILAN BANNER KATEGORI MONITORING & UI\/UX\s*-->\s*<!-- ============================================================ -->\s*<style>.*?<\/style>/s', $replacement, $content);

if ($newContent && $newContent !== $content) {
    file_put_contents($file, $newContent);
    echo "Successfully replaced style in monitoring_penertiban_alat.php!\n";
} else {
    echo "Pattern not matched in monitoring_penertiban_alat.php\n";
}
