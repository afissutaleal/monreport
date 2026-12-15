<?php
// database/migrate_sfr_reports_table.php
require_once __DIR__ . '/../config/database.php';
$pdo = getDbConnection();

echo "=== CREATING TABLE sfr_reports_generated ===\n";

$sql = "
CREATE TABLE IF NOT EXISTS sfr_reports_generated (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    spt_number VARCHAR(100),
    report_title VARCHAR(255),
    nota_dinas_number VARCHAR(100),
    nota_dinas_date DATE,
    location VARCHAR(150),
    start_date DATE,
    end_date DATE,
    leader_name VARCHAR(150),
    kabalmon_name VARCHAR(150),
    content_json TEXT,
    created_by INTEGER,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);
";

$pdo->exec($sql);
echo "[OK] Table sfr_reports_generated created successfully.\n";

