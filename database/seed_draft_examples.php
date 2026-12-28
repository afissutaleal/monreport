<?php
/**
 * Seeder idempoten: menambahkan 1 contoh laporan berstatus 'draft'
 * untuk setiap kategori kegiatan monitoring (ID 1..11) yang belum memiliki draft.
 */
require_once __DIR__ . '/../config/database.php';

$pdo = getDbConnection();

$cats = $pdo->query("SELECT id, name FROM monitoring_categories ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);

$prefixes = [
    1  => 'SPF',
    2  => 'MWL',
    3  => 'RFM',
    4  => 'TVD',
    5  => 'HFR',
    6  => 'APT',
    7  => 'PSF',
    8  => 'PAP',
    9  => 'LNY',
    10 => 'GNG',
    11 => 'QOS',
];

$inserted = 0;
$skipped  = 0;

$stmtCheckDraft = $pdo->prepare("SELECT COUNT(*) FROM monitoring_reports WHERE category_id = ? AND status = 'draft'");
$stmtSample     = $pdo->prepare("SELECT * FROM monitoring_reports WHERE category_id = ? ORDER BY id DESC LIMIT 1");
$stmtInsert     = $pdo->prepare("
    INSERT INTO monitoring_reports (
        report_code, category_id, title, user_id, target_name, frequency,
        location, latitude, longitude, date_monitored, status,
        attachments, technical_data, created_at, updated_at
    ) VALUES (
        ?, ?, ?, ?, ?, ?,
        ?, ?, ?, ?, 'draft',
        ?, ?, ?, ?
    )
");

$now = '2026-12-28 15:55:00';
$today = '2026-12-28';

foreach ($cats as $cat) {
    $cid = (int)$cat['id'];
    $stmtCheckDraft->execute([$cid]);
    if ((int)$stmtCheckDraft->fetchColumn() > 0) {
        $skipped++;
        continue;
    }

    $stmtSample->execute([$cid]);
    $sample = $stmtSample->fetch(PDO::FETCH_ASSOC);

    $prefix = $prefixes[$cid] ?? ('K' . str_pad((string)$cid, 2, '0', STR_PAD_LEFT));
    $reportCode = "DRF-{$prefix}-2026-001";

    if ($sample) {
        $title = 'Contoh Draft — ' . preg_replace('/^Contoh Draft\s*[—-]\s*/i', '', (string)$sample['title']);
        $userId = (int)($sample['user_id'] ?: 3);
        $targetName = $sample['target_name'] ?: $cat['name'];
        $frequency = $sample['frequency'] ?: '-';
        $location = $sample['location'] ?: 'Kota Samarinda';
        $lat = $sample['latitude'] !== null ? (float)$sample['latitude'] : -0.502106;
        $lng = $sample['longitude'] !== null ? (float)$sample['longitude'] : 117.153709;
        $attachments = $sample['attachments'] ?? null;
        $techData = $sample['technical_data'] ?? json_encode([
            'spt_data' => [
                'spt_number' => '185/BALMON.64/KP.01.06/12/2026',
                'spt_date'   => $today,
                'start_date' => $today,
                'end_date'   => $today,
            ],
            'officers' => ['Ade Ulfah Laelatussifa, A.Md'],
        ], JSON_UNESCAPED_UNICODE);
    } else {
        $title = 'Contoh Draft — ' . $cat['name'];
        $userId = 3;
        $targetName = $cat['name'];
        $frequency = '-';
        $location = 'Kota Samarinda';
        $lat = -0.502106;
        $lng = 117.153709;
        $attachments = null;
        $techData = json_encode([
            'spt_data' => [
                'spt_number' => '185/BALMON.64/KP.01.06/12/2026',
                'spt_date'   => $today,
                'start_date' => $today,
                'end_date'   => $today,
            ],
            'officers' => ['Ade Ulfah Laelatussifa, A.Md'],
        ], JSON_UNESCAPED_UNICODE);
    }

    $stmtInsert->execute([
        $reportCode,
        $cid,
        $title,
        $userId,
        $targetName,
        $frequency,
        $location,
        $lat,
        $lng,
        $today,
        $attachments,
        $techData,
        $now,
        $now,
    ]);
    $inserted++;
}

echo "Selesai: {$inserted} contoh draft ditambahkan, {$skipped} kategori sudah memiliki draft.\n";
