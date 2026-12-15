<?php
// scripts/update_head.php
$headFile = __DIR__ . '/../includes/head.php';
$content = file_get_contents($headFile);

// Replace huge <style>...</style> block with link to app-custom.css and dynamic $pageStyles support
$replacement = <<<HTML
    <!-- Balmon Samarinda Global Custom Stylesheet (Cachable & Clean) -->
    <link href="assets/css/app-custom.css?v=<?= filemtime(__DIR__ . '/../assets/css/app-custom.css') ?>" rel="stylesheet" type="text/css"/>

    <!-- Optional Per-Page Dynamic Stylesheet -->
    <?php if (!empty(\$pageStyles) && is_array(\$pageStyles)): ?>
        <?php foreach (\$pageStyles as \$stylePath): ?>
            <?php \$realPath = __DIR__ . '/../assets/css/' . ltrim(\$stylePath, '/'); ?>
            <?php if (file_exists(\$realPath)): ?>
                <link href="assets/css/<?= htmlspecialchars(\$stylePath) ?>?v=<?= filemtime(\$realPath) ?>" rel="stylesheet" type="text/css"/>
            <?php endif; ?>
        <?php endforeach; ?>
    <?php endif; ?>
HTML;

$newContent = preg_replace('/<!-- Custom Styling for Balmon Samarinda Branding & Polish -->\s*<style>.*?<\/style>/s', $replacement, $content);

if ($newContent && $newContent !== $content) {
    file_put_contents($headFile, $newContent);
    echo "Successfully replaced inline style in head.php with external app-custom.css!\n";
} else {
    echo "Pattern not matched in head.php\n";
}
