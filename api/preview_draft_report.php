<?php
// api/preview_draft_report.php
// Endpoint untuk memuat pratinjau dokumen draft laporan resmi, simulasi Nota Dinas Katim, Disposisi Kabalmon, dan BAP
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/auth.php';
requireAuth();
require_once __DIR__ . '/../includes/nota_dinas_helper.php';

$pdo = getDbConnection();
$currentUser = currentUser();

$reportId = (int)($_GET['id'] ?? 0);
if (!$reportId) {
    echo json_encode(['success' => false, 'message' => 'ID laporan tidak valid.']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT r.*, 
               u.name as officer_name, u.nip as officer_nip, u.jabatan as officer_jabatan, u.avatar as officer_avatar,
               c.name as category_name, c.badge_color as category_color,
               kv.name as katim_name, kv.nip as katim_nip, kv.jabatan as katim_jabatan,
               kb.name as kabalmon_name, kb.nip as kabalmon_nip, kb.jabatan as kabalmon_jabatan
        FROM monitoring_reports r
        LEFT JOIN users u ON r.user_id = u.id
        LEFT JOIN monitoring_categories c ON r.category_id = c.id
        LEFT JOIN users kv ON r.katim_verified_by = kv.id
        LEFT JOIN users kb ON r.kabalmon_verified_by = kb.id
        WHERE r.id = ?
    ");
    $stmt->execute([$reportId]);
    $report = $stmt->fetch();

    if (!$report) {
        echo json_encode(['success' => false, 'message' => 'Laporan tidak ditemukan.']);
        exit;
    }

    // Ambil default Katim & Kabalmon jika belum diapprove
    $stmtKatim = $pdo->query("SELECT * FROM users WHERE role = 'koordinator' OR name LIKE '%Andreo%' LIMIT 1");
    $defaultKatim = $stmtKatim->fetch() ?: [
        'id' => 2,
        'name' => 'Andreo Yustiantoro Anjaya',
        'nip' => '198506122008011002',
        'jabatan' => 'Ketua Tim Kerja Monitoring dan Penertiban SFR dan APT'
    ];

    $stmtKabal = $pdo->query("SELECT * FROM users WHERE role = 'kepala_balai' OR name LIKE '%Warko%' OR name LIKE '%Edi Mulyono%' LIMIT 1");
    $defaultKabalmon = $stmtKabal->fetch() ?: [
        'id' => 1,
        'name' => 'Warko',
        'nip' => '197605151998031001',
        'jabatan' => 'Kepala Balai Monitor Spektrum Frekuensi Radio dan Infrastruktur Digital Kelas I Samarinda'
    ];

    // Nota Dinas Katim
    $ndKatimData = null;
    $isKatimSimulated = false;
    if (!empty($report['nota_dinas_katim'])) {
        $ndKatimData = json_decode($report['nota_dinas_katim'], true);
    }
    if (!$ndKatimData) {
        $isKatimSimulated = true;
        $ndKatimData = generateNotaDinasKatimData($pdo, $report, $defaultKatim, 'Simulasi Draft Nota Dinas Katim');
    }

    // Lembar Disposisi Kabalmon
    $ndKabalmonData = null;
    $isKabalmonSimulated = false;
    if (!empty($report['nota_dinas_kabalmon'])) {
        $ndKabalmonData = json_decode($report['nota_dinas_kabalmon'], true);
    }
    if (!$ndKabalmonData) {
        $isKabalmonSimulated = true;
        $ndKabalmonData = generateNotaDinasKabalmonData($pdo, $report, $defaultKabalmon, 'Simulasi Draft Lembar Disposisi Kabalmon');
    }

    $techData = json_decode($report['technical_data'], true) ?? [];

    // Render HTML components (gunakan format resmi SFR 15 Pita untuk kategori 1)
    if ((int)($report['category_id'] ?? 0) === 1) {
        require_once __DIR__ . '/../includes/sfr_official_docs_helper.php';
        $sfrCtx = sfrExtractOfficialContext($pdo, $report, $ndKatimData, $ndKabalmonData);
        $bookHtml = renderSfrLaporan15PitaHtml($sfrCtx, false);
        $notaKatimHtml = renderSfrNotaDinasKatimHtml($sfrCtx, false);
        $disposisiHtml = renderSfrDisposisiKabalmonHtml($sfrCtx, false);
        $notaKabalmonHtml = renderSfrNotaDinasKabalmonHtml($sfrCtx, false);
        $lampiran15PitaHtml = renderSfrLampiran15PitaHtml($sfrCtx, false);
        $bapHtml = $notaKabalmonHtml;
    } else {
        $bookHtml = renderOfficialReportBookHtml($report, false);
        $notaKatimHtml = renderNotaDinasKatimHtml($ndKatimData, false);
        $disposisiHtml = renderLembarDisposisiKabalmonHtml($ndKabalmonData, false);
        $notaKabalmonHtml = '';
        $lampiran15PitaHtml = '';
        $bapHtml = renderBeritaAcaraPemeriksaanHtml($report, false);
    }

    echo json_encode([
        'success' => true,
        'report' => [
            'id' => $report['id'],
            'report_code' => $report['report_code'],
            'title' => $report['title'],
            'status' => $report['status'],
            'status_label' => getStatusBadgeHtml($report['status']),
            'target_name' => $report['target_name'],
            'frequency' => $report['frequency'],
            'location' => $report['location'],
            'latitude' => $report['latitude'],
            'longitude' => $report['longitude'],
            'officer_name' => $report['officer_name'],
            'date_monitored' => $report['date_monitored'],
            'is_katim_simulated' => $isKatimSimulated,
            'is_kabalmon_simulated' => $isKabalmonSimulated
        ],
        'book_html' => $bookHtml,
        'nota_katim_html' => $notaKatimHtml,
        'nota_kabalmon_html' => $notaKabalmonHtml,
        'disposisi_html' => $disposisiHtml,
        'lampiran_15pita_html' => $lampiran15PitaHtml,
        'bap_html' => $bapHtml,
        'technical_data' => $techData
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan: ' . $e->getMessage()]);
}
