<?php
// database/seed_mwl_targets_2026.php
// Seeds official APSTARD Microwavelink Target datasets (Remote Site & Open Shelter) for TA 2026

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/modules/monitoring_mwl/mwl_helper.php';

$pdo = getDbConnection();
mwlEnsureSchema($pdo);

$datasets = [
    [
        'category' => 'remote_site',
        'path' => 'C:/Users/adeul/.gemini/antigravity/brain/adb3883b-4406-44b8-a6d2-b2144362288d/.user_uploaded/media_1796869384470_55ce4f29.xlsx',
        'source_name' => 'STASIUN_RADIO_Remote_Site_Balai_Monitor_SFR_Kelas_I_Samarinda_24_September_2026.xlsx',
    ],
    [
        'category' => 'open_shelter',
        'path' => 'C:/Users/adeul/.gemini/antigravity/brain/adb3883b-4406-44b8-a6d2-b2144362288d/.user_uploaded/media_1796869384487_5599e052.xlsx',
        'source_name' => 'STASIUN_RADIO_Open_Shelter_Balai_Monitor_SFR_Kelas_I_Samarinda_09_September_2026.xlsx',
    ],
];

foreach ($datasets as $ds) {
    if (!file_exists($ds['path'])) {
        echo "[SKIP] File tidak ditemukan: {$ds['path']}\n";
        continue;
    }
    $parsed = mwlParseTargetFile($ds['path'], 'xlsx', $ds['category']);
    $res = mwlReplaceDataset(
        $pdo,
        2026,
        $parsed['site_category'],
        $parsed['records'],
        $parsed['dataset_label'],
        $ds['source_name'],
        'Admin Balmon (Seed 2026)'
    );
    echo "[OK] {$res['site_category']}: total={$res['total']}, sudah={$res['checked']}, belum={$res['pending']} ({$res['pct']}%) | {$res['dataset_label']}\n";
}

$summary = mwlGetSummaryStats($pdo, 2026);
echo "=== GRAND SUMMARY TA 2026 ===\n";
echo "Total: {$summary['total']} | Sudah Diperiksa: {$summary['checked']} ({$summary['pct']}%) | Belum: {$summary['pending']}\n";
echo "Remote Site: {$summary['remote_site']['checked']}/{$summary['remote_site']['total']} ({$summary['remote_site']['pct']}%) | {$summary['remote_site']['unique_sites']} titik unik\n";
echo "Open Shelter: {$summary['open_shelter']['checked']}/{$summary['open_shelter']['total']} ({$summary['open_shelter']['pct']}%) | {$summary['open_shelter']['unique_sites']} titik unik\n";
