<?php
require_once __DIR__ . '/../config/database.php';

$db = getDbConnection();

// 1. Create table sfr_newrol_records
$db->exec("
CREATE TABLE IF NOT EXISTS sfr_newrol_records (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    batch_name VARCHAR(100),
    upt VARCHAR(150),
    station_type VARCHAR(50),
    obs_date DATE,
    obs_time TIME,
    band VARCHAR(20),
    freq_band VARCHAR(150),
    frequency REAL,
    service VARCHAR(100),
    sub_service VARCHAR(100),
    emission_class VARCHAR(50),
    station_class VARCHAR(50),
    azimuth REAL,
    level_db REAL,
    identification VARCHAR(200),
    legality VARCHAR(50),
    notes TEXT,
    province VARCHAR(100),
    city VARCHAR(100),
    district VARCHAR(100),
    village VARCHAR(100),
    latitude REAL,
    longitude REAL,
    spt_number VARCHAR(150),
    input_date DATE,
    newrol_id VARCHAR(50),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_newrol_city ON sfr_newrol_records(city);
CREATE INDEX IF NOT EXISTS idx_newrol_freq_band ON sfr_newrol_records(freq_band);
CREATE INDEX IF NOT EXISTS idx_newrol_legality ON sfr_newrol_records(legality);
CREATE INDEX IF NOT EXISTS idx_newrol_spt ON sfr_newrol_records(spt_number);
");

// 2. Create table sfr_pk_monthly_summary
$db->exec("
CREATE TABLE IF NOT EXISTS sfr_pk_monthly_summary (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    year INTEGER DEFAULT 2026,
    month_num INTEGER,
    month_name VARCHAR(30),
    city VARCHAR(100),
    isr_total INTEGER,
    isr_target REAL,
    isr_monitored INTEGER,
    isr_achieved INTEGER DEFAULT 0,
    band_target INTEGER DEFAULT 15,
    band_monitored INTEGER DEFAULT 0,
    band_achieved INTEGER DEFAULT 0,
    iden_total INTEGER DEFAULT 0,
    iden_target INTEGER DEFAULT 0,
    iden_identified INTEGER DEFAULT 0,
    iden_achieved INTEGER DEFAULT 0,
    pk_achieved INTEGER DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_pk_month_city ON sfr_pk_monthly_summary(year, month_num, city);
");

// 3. Alter sfr_reports_generated to add report_type and disposition_json if not exists
$cols = $db->query("PRAGMA table_info(sfr_reports_generated)")->fetchAll(PDO::FETCH_COLUMN, 1);
if (!in_array('report_type', $cols)) {
    $db->exec("ALTER TABLE sfr_reports_generated ADD COLUMN report_type VARCHAR(50) DEFAULT 'spt'");
    echo "Added report_type column to sfr_reports_generated\n";
}
if (!in_array('disposition_json', $cols)) {
    $db->exec("ALTER TABLE sfr_reports_generated ADD COLUMN disposition_json TEXT");
    echo "Added disposition_json column to sfr_reports_generated\n";
}

echo "Tables created/verified successfully.\n";

