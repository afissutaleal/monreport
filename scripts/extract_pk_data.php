<?php
// scripts/extract_pk_data.php
$sourcePath = __DIR__ . '/../pk_view.php';
$lines = file($sourcePath);

// Data and calculation block is from line 56 to line 2400
$dataLines = array_slice($lines, 56, 2400 - 56);

$dataFile = "<?php\n"
          . "// includes/pk_views/pk_data_official.php\n"
          . "// Data Master Resmi Tabel PK.1 - PK.8 & Perhitungan Real-time Bulanan\n\n"
          . implode("", $dataLines);

file_put_contents(__DIR__ . '/../includes/pk_views/pk_data_official.php', $dataFile);
echo "Written includes/pk_views/pk_data_official.php (" . count($dataLines) . " lines)\n";

// Rewrite pk_view.php
$topLines = array_slice($lines, 0, 56);
$viewLines = array_slice($lines, 2400);

$compactPk = implode("", $topLines)
           . "\n// Modular Official Data & Monthly Calculations\n"
           . "require_once __DIR__ . '/includes/pk_views/pk_data_official.php';\n\n"
           . implode("", $viewLines);

file_put_contents($sourcePath, $compactPk);
echo "Compacted pk_view.php to " . count(file($sourcePath)) . " lines (reduced from " . count($lines) . " lines)!\n";
