<?php
// scripts/extract_fm_handlers.php
$sourcePath = __DIR__ . '/../monitoring_radio_fm.php';
$lines = file($sourcePath);

// Handler backend logic is from line 23 to line 805
$backendLines = array_slice($lines, 22, 804 - 22);

$handlerFile = "<?php\n"
             . "// includes/modules/monitoring_fm/fm_handlers.php\n"
             . "// Backend Controller & Form Submission Handlers untuk Radio Siaran FM\n\n"
             . implode("", $backendLines);

file_put_contents(__DIR__ . '/../includes/modules/monitoring_fm/fm_handlers.php', $handlerFile);
echo "Written includes/modules/monitoring_fm/fm_handlers.php (" . count($backendLines) . " lines)\n";

// Rewrite monitoring_radio_fm.php to include fm_handlers.php
$topLines = array_slice($lines, 0, 22);
$viewLines = array_slice($lines, 805);

$compactPhp = implode("", $topLines)
            . "\n// Modular Backend Data & Action Handlers\n"
            . "require_once __DIR__ . '/includes/modules/monitoring_fm/fm_handlers.php';\n\n"
            . implode("", $viewLines);

file_put_contents($sourcePath, $compactPhp);
echo "Compacted monitoring_radio_fm.php to " . count(file($sourcePath)) . " lines!\n";
