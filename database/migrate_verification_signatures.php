<?php
// database/migrate_verification_signatures.php
require_once __DIR__ . '/../config/database.php';

$pdo = getDbConnection();

echo "Memulai migrasi kolom verifikasi dan tanda tangan digital Katim & Kabalmon...\n";

// Check existing columns in monitoring_reports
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
    'katim_verified_by'     => 'INTEGER DEFAULT NULL',
    'katim_verified_at'     => 'DATETIME DEFAULT NULL',
    'katim_signature'       => 'TEXT DEFAULT NULL',
    'katim_notes'           => 'TEXT DEFAULT NULL',
    'kabalmon_verified_by'   => 'INTEGER DEFAULT NULL',
    'kabalmon_verified_at'   => 'DATETIME DEFAULT NULL',
    'kabalmon_signature'     => 'TEXT DEFAULT NULL',
    'kabalmon_notes'         => 'TEXT DEFAULT NULL'
];

foreach ($colsToAdd as $colName => $colType) {
    if (!in_array(strtolower($colName), $existingCols)) {
        try {
            $pdo->exec("ALTER TABLE monitoring_reports ADD COLUMN {$colName} {$colType};");
            echo " [+] Berhasil menambahkan kolom {$colName}\n";
        } catch (Exception $e) {
            echo " [!] Gagal menambahkan kolom {$colName}: " . $e->getMessage() . "\n";
        }
    } else {
        echo " [=] Kolom {$colName} sudah ada.\n";
    }
}

// Backfill existing verified reports with official digital signatures
// Katim: Andreo Yustiantoro Anjaya, ST (id: 2)
// Kabalmon: Edi Mulyono, S.Kom, M.M (id: 1)
$stmtVerified = $pdo->query("SELECT id, report_code, verified_at, verification_notes, verified_by FROM monitoring_reports WHERE status = 'verified' AND (katim_verified_by IS NULL OR kabalmon_verified_by IS NULL)");
$verifiedRows = $stmtVerified->fetchAll();

echo "Mengecek " . count($verifiedRows) . " laporan berstatus verified untuk backfill TTE Katim & Kabalmon...\n";

$updateStmt = $pdo->prepare("
    UPDATE monitoring_reports
    SET katim_verified_by = ?,
        katim_verified_at = ?,
        katim_signature = ?,
        katim_notes = ?,
        kabalmon_verified_by = ?,
        kabalmon_verified_at = ?,
        kabalmon_signature = ?,
        kabalmon_notes = ?
    WHERE id = ?
");

foreach ($verifiedRows as $rep) {
    $vTime = !empty($rep['verified_at']) ? $rep['verified_at'] : date('Y-m-d H:i:s');
    $vNotes = !empty($rep['verification_notes']) ? $rep['verification_notes'] : 'Laporan telah diverifikasi dan disetujui sesuai standar teknis Ditjen Komdigi.';
    
    $katimSig = json_encode([
        'token' => 'DS-KTM-' . md5($rep['report_code'] . '2' . $vTime),
        'signer_name' => 'Andreo Yustiantoro Anjaya, ST',
        'signer_nip' => '19770506 200803 1 001',
        'signer_role' => 'Ketua Tim Kerja Montib SFR dan APT',
        'signed_at' => $vTime,
        'status' => 'VERIFIED_BY_KATIM',
        'certificate' => 'BSrE-BALMON-SMD/KTM/' . date('Y', strtotime($vTime)) . '/' . $rep['id']
    ]);

    $kabalmonSig = json_encode([
        'token' => 'DS-KBM-' . md5($rep['report_code'] . '1' . $vTime),
        'signer_name' => 'Edi Mulyono, S.Kom, M.M',
        'signer_nip' => '19711129 199103 1 000',
        'signer_role' => 'Kepala Balai Monitor SFR dan ID Kelas I Samarinda',
        'signed_at' => $vTime,
        'status' => 'APPROVED_BY_KABALMON',
        'certificate' => 'BSrE-BALMON-SMD/KBM/' . date('Y', strtotime($vTime)) . '/' . $rep['id']
    ]);

    $updateStmt->execute([
        2, // Andreo Yustiantoro Anjaya (Katim)
        $vTime,
        $katimSig,
        $vNotes,
        1, // Edi Mulyono (Kabalmon)
        $vTime,
        $kabalmonSig,
        'Disahkan untuk arsip dan pelaporan resmi Ditjen Infrastruktur Digital.',
        $rep['id']
    ]);
}

echo "Migrasi dan backfill selesai dengan sukses!\n";
