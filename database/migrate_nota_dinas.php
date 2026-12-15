<?php
// database/migrate_nota_dinas.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/signature_helper.php';

$pdo = getDbConnection();

echo "=== MIGRASI KOLOM NOTA DINAS KATIM & KABALMON ===\n";

// 1. Check existing columns in monitoring_reports
$existingCols = [];
if (DB_TYPE === 'sqlite') {
    $stmt = $pdo->query("PRAGMA table_info(monitoring_reports)");
    while ($row = $stmt->fetch()) {
        $existingCols[] = strtolower($row['name']);
    }
} else {
    $stmt = $pdo->query("SHOW COLUMNS FROM monitoring_reports");
    while ($row = $stmt->fetch()) {
        $existingCols[] = strtolower($row['Field']);
    }
}

$colsToAdd = [
    'nota_dinas_katim'    => 'TEXT DEFAULT NULL',
    'nota_dinas_kabalmon' => 'TEXT DEFAULT NULL'
];

foreach ($colsToAdd as $colName => $colType) {
    if (!in_array(strtolower($colName), $existingCols)) {
        try {
            $pdo->exec("ALTER TABLE monitoring_reports ADD COLUMN {$colName} {$colType};");
            echo " [+] Kolom '{$colName}' BERHASIL ditambahkan ke tabel monitoring_reports.\n";
        } catch (Exception $e) {
            echo " [!] Gagal menambahkan kolom '{$colName}': " . $e->getMessage() . "\n";
        }
    } else {
        echo " [=] Kolom '{$colName}' sudah ada.\n";
    }
}

echo "\nMigrasi kolom database selesai dengan sukses!\n";
