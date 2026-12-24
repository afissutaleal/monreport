<?php
// report_detail.php
require_once __DIR__ . '/includes/auth.php';
requireAuth();
require_once __DIR__ . '/includes/category_definitions.php';
require_once __DIR__ . '/includes/signature_helper.php';
require_once __DIR__ . '/includes/nota_dinas_helper.php';
require_once __DIR__ . '/includes/sfr_official_docs_helper.php';
require_once __DIR__ . '/includes/tvd_official_docs_helper.php';
require_once __DIR__ . '/includes/mwl_official_docs_helper.php';
require_once __DIR__ . '/includes/universal_official_docs_helper.php';
require_once __DIR__ . '/includes/penertiban_helper.php';

$pdo = getDbConnection();
$currentUser = currentUser();
$reportId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$reportId) {
    header("Location: verification.php");
    exit;
}

$stmt = $pdo->prepare("
    SELECT r.*, c.name as category_name, c.code as category_code, c.short_title, c.icon as category_icon, c.badge_color,
           u.name as officer_name, u.nip as officer_nip, u.jabatan as officer_jabatan, u.phone as officer_phone, u.avatar as officer_avatar,
           v.name as verifier_name, v.nip as verifier_nip, v.jabatan as verifier_jabatan,
           ktm.name as katim_name, ktm.nip as katim_nip, ktm.jabatan as katim_jabatan,
           kbm.name as kabalmon_name, kbm.nip as kabalmon_nip, kbm.jabatan as kabalmon_jabatan
    FROM monitoring_reports r
    JOIN monitoring_categories c ON r.category_id = c.id
    JOIN users u ON r.user_id = u.id
    LEFT JOIN users v ON r.verified_by = v.id
    LEFT JOIN users ktm ON r.katim_verified_by = ktm.id
    LEFT JOIN users kbm ON r.kabalmon_verified_by = kbm.id
    WHERE r.id = ?
");
$stmt->execute([$reportId]);
$report = $stmt->fetch();

if (!$report) {
    die("Laporan monitoring tidak ditemukan.");
}

$pageTitle = "Detail Laporan " . $report['report_code'];
$techData = json_decode($report['technical_data'], true) ?? [];
$techFields = getCategoryTechnicalFields($report['category_id']);
$isPenertiban = in_array((int)$report['category_id'], [7, 8]);
$isApt = ((int)$report['category_id'] === 8);
$isSfr = ((int)$report['category_id'] === 1);
$isTvd = ((int)$report['category_id'] === 4);
$isMwl = ((int)$report['category_id'] === 2);
$isUnivMon = (!$isSfr && !$isTvd && !$isMwl && !$isPenertiban);

// Tentukan Katim berwenang berdasarkan kategori & Pejabat Kabalmon
$designatedKatim = getDesignatedKatimForReport($report, $pdo);
$kabalmonUser = getKabalmonUser();

$isKabalmon = ($currentUser['id'] == $kabalmonUser['id'] || $currentUser['role'] === 'kepala_balai');
$isDesignatedKatim = ($currentUser['id'] == $designatedKatim['id']);
$isOtherKatim = ($currentUser['role'] === 'koordinator' && !$isDesignatedKatim && !$isKabalmon);
$isAdmin = ($currentUser['role'] === 'admin');

// Decode or auto-build Nota Dinas Katim & Kabalmon data
$ndKatimData = !empty($report['nota_dinas_katim']) ? json_decode($report['nota_dinas_katim'], true) : null;
if (!$ndKatimData && in_array($report['status'], ['verified_katim', 'verified'])) {
    $ktmUser = [
        'id' => $report['katim_verified_by'] ?: $designatedKatim['id'],
        'name' => $report['katim_name'] ?: $designatedKatim['name'],
        'nip' => $report['katim_nip'] ?: $designatedKatim['nip'],
        'jabatan' => $report['katim_jabatan'] ?: $designatedKatim['jabatan']
    ];
    $ndKatimData = generateNotaDinasKatimData($pdo, $report, $ktmUser, $report['katim_notes'] ?? '');
}

$ndKabalmonData = !empty($report['nota_dinas_kabalmon']) ? json_decode($report['nota_dinas_kabalmon'], true) : null;
if (!$ndKabalmonData && $report['status'] === 'verified') {
    $kbmUser = [
        'id' => $report['kabalmon_verified_by'] ?: $kabalmonUser['id'],
        'name' => $report['kabalmon_name'] ?: $kabalmonUser['name'],
        'nip' => $report['kabalmon_nip'] ?: $kabalmonUser['nip'],
        'jabatan' => $report['kabalmon_jabatan'] ?: $kabalmonUser['jabatan']
    ];
    $ndKabalmonData = generateNotaDinasKabalmonData($pdo, $report, $kbmUser, $report['kabalmon_notes'] ?? '');
}

$sfrOfficialCtx = $isSfr ? sfrExtractOfficialContext($pdo, $report, $ndKatimData, $ndKabalmonData) : null;
$tvdOfficialCtx = $isTvd ? tvdExtractOfficialContext($pdo, $report, $ndKatimData, $ndKabalmonData) : null;
$mwlOfficialCtx = $isMwl ? mwlExtractOfficialContext($pdo, $report, $ndKatimData, $ndKabalmonData) : null;
$univOfficialCtx = $isUnivMon ? univExtractOfficialContext($pdo, $report, $ndKatimData, $ndKabalmonData) : null;

// Petugas Pembuat mengikuti petugas yang sedang login
$makerUser = [
    'id'      => $currentUser['id'] ?? $report['user_id'],
    'name'    => $currentUser['name'] ?? $report['officer_name'],
    'nip'     => $currentUser['nip'] ?? $report['officer_nip'],
    'jabatan' => $currentUser['jabatan'] ?? $report['officer_jabatan'],
    'avatar'  => !empty($currentUser['avatar']) ? $currentUser['avatar'] : ($report['officer_avatar'] ?: 'assets/images/avatar/1.jpg'),
];

// Cek kelengkapan berkas SFR untuk validasi tombol Submit Laporan
$sfrBundleChecks = [];
$isSfrBundleComplete = true;
if ($isSfr && $sfrOfficialCtx) {
    $sfrBundleChecks = [
        ['label' => '0. Disposisi Kabalmon',             'ok' => !empty($sfrOfficialCtx['location']) && !empty($sfrOfficialCtx['spt_number'])],
        ['label' => '1. Nota Dinas Kabalmon',            'ok' => !empty($sfrOfficialCtx['hal_kabalmon'])],
        ['label' => '2. Nota Dinas Katim',               'ok' => !empty($sfrOfficialCtx['hal_katim']) && !empty($sfrOfficialCtx['katim_name'])],
        ['label' => '3. Laporan',                        'ok' => count($sfrOfficialCtx['fbo_rows'] ?? []) === 15],
        ['label' => '4. Lampiran (ROL, Rekap & Dok.)',   'ok' => !empty($sfrOfficialCtx['rol_rows'])],
        ['label' => '5. SPT (Surat Perintah Tugas)',     'ok' => !empty($sfrOfficialCtx['spt_number'])],
    ];
    foreach ($sfrBundleChecks as $chk) {
        if (!$chk['ok']) { $isSfrBundleComplete = false; break; }
    }
}
$isInSpt = isUserInSptOfficers($currentUser, $report);
$canSubmitDraft = in_array($report['status'], ['draft', 'revision'], true) && $isInSpt;

require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/nav_header.php';
require_once __DIR__ . '/includes/chatbox.php';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<style>
/* Sidebar Actions Column & Card constraints to prevent stretching */
.sidebar-actions-col {
    align-self: flex-start !important;
}
.sidebar-actions-col .card {
    height: auto !important;
    min-height: 0 !important;
    max-height: none !important;
    margin-bottom: 1rem !important;
}
.sidebar-actions-col .card-body {
    flex: unset !important;
    height: auto !important;
    min-height: 0 !important;
    padding: 1.15rem !important;
}
.sidebar-actions-col .card-header {
    padding: 1.15rem 1.15rem 0.25rem 1.15rem !important;
}
.alur-timeline {
    position: relative;
}
.alur-step-item {
    position: relative;
    padding-bottom: 0.85rem;
}
.alur-step-item:last-child {
    padding-bottom: 0;
}
.alur-step-item:not(:last-child)::before {
    content: '';
    position: absolute;
    left: 10px;
    top: 22px;
    bottom: 0;
    width: 2px;
    background: #e2e8f0;
}
.alur-step-item.is-done:not(:last-child)::before {
    background: #86efac;
}

.doc-toolbar-card,
.doc-toolbar-card.card {
    max-width: 100% !important;
    width: 100% !important;
    margin: 0 0 12px 0 !important;
    height: auto !important;
    min-height: auto !important;
    transition: all 0.25s ease;
}
.doc-toolbar-card .card-body {
    flex: unset !important;
    height: auto !important;
}
.doc-collapse-card,
.doc-collapse-card .card {
    max-width: 100% !important;
    width: 100% !important;
    margin: 0 0 12px 0 !important;
    height: auto !important;
    min-height: auto !important;
    transition: all 0.25s ease;
}
.doc-collapse-card .card {
    border-radius: 12px !important;
}
.doc-collapse-card .card-body {
    flex: unset !important;
    height: auto !important;
}
.doc-selector-scroller {
    scrollbar-width: thin;
}
.doc-selector-scroller::-webkit-scrollbar {
    height: 4px;
}
.doc-selector-scroller::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 4px;
}
#docViewSelector .btn {
    transition: all 0.2s ease;
    border: none !important;
}
#docViewSelector .btn.active {
    box-shadow: 0 2px 6px rgba(0, 112, 224, 0.35) !important;
}
#docViewSelector .btn:not(.active):hover {
    background-color: #e2e8f0 !important;
    color: #1e293b !important;
}
.nota-dinas-container,
.disposisi-container,
.report-book-wrapper,
.bap-container,
.print-area {
    max-width: 100% !important;
    width: 100% !important;
    margin-left: auto !important;
    margin-right: auto !important;
}
#sfrLaporanScrollBox.sfr-report-scrollbox {
    height: auto !important;
    max-height: none !important;
    overflow: visible !important;
    position: relative;
}
#sfrLaporanScrollBox.sfr-report-scrollbox .sfr-sheet-wrap {
    padding: 16px !important;
}
#sfrLaporanScrollBox.sfr-report-scrollbox .sfr-sheet.sfr-sheet-a4 {
    margin: 0 auto !important;
    width: 100% !important;
    max-width: 100% !important;
    min-height: 297mm;
    box-sizing: border-box;
}
#sfrLaporanScrollBox.sfr-report-scrollbox .sfr-sheet.sfr-pg-hidden {
    display: none !important;
}
#sfrDocsContainer.sfr-bundled-mode {
    background: #FFFFFF;
    border-radius: 10px;
    border: 1px solid #dbeafe;
    box-shadow: 0 .125rem .25rem rgba(0, 0, 0, .075);
    overflow: hidden;
    margin-bottom: 12px;
}
#sfrDocsContainer.sfr-bundled-mode #sfrBundleTopHeader {
    background-color: #FFFFFF !important;
    border-bottom: 1px solid #e2e8f0 !important;
    padding: 0.75rem 1rem !important;
}
#sfrDocsContainer.sfr-bundled-mode .sfr-single-doc-hdr {
    display: none !important;
}
#sfrDocsContainer.sfr-bundled-mode .doc-view-item {
    margin-bottom: 0 !important;
}
#sfrDocsContainer.sfr-bundled-mode .doc-view-item > .card {
    border: 0 !important;
    border-radius: 0 !important;
    box-shadow: none !important;
    background: transparent !important;
}
#sfrDocsContainer.sfr-bundled-mode .sfr-sheet-wrap {
    padding: 0 16px 18px 16px !important;
}
#sfrDocsContainer.sfr-bundled-mode #docViewDisposisi .sfr-sheet-wrap {
    padding-top: 16px !important;
}
#sfrDocsContainer.sfr-bundled-mode #sfrLaporanScrollBox .sfr-sheet-wrap {
    padding: 0 16px 18px 16px !important;
}
#sfrDocsContainer.sfr-bundled-mode #sfrLaporanScrollBox .sfr-sheet.sfr-pg-hidden {
    display: flex !important;
}
#sfrDocsContainer.sfr-bundled-mode #sfrLaporanScrollBox .sfr-sheet.sfr-sheet-a4 {
    margin-bottom: 18px !important;
}
#sfrDocsContainer.sfr-bundled-mode #sfrLaporanScrollBox .sfr-sheet.sfr-sheet-a4:last-child {
    margin-bottom: 0 !important;
}
@media print {
    #sfrLaporanScrollBox.sfr-report-scrollbox .sfr-sheet-wrap {
        padding: 0 !important;
    }
    #sfrLaporanScrollBox.sfr-report-scrollbox .sfr-sheet.sfr-pg-hidden {
        display: flex !important;
    }
    #sfrLaporanScrollBox.sfr-report-scrollbox .sfr-sheet.sfr-sheet-a4 {
        width: 210mm !important;
        height: 297mm !important;
        min-height: 297mm !important;
        max-height: 297mm !important;
        overflow: hidden !important;
    }
}
.doc-collapse-header {
    cursor: pointer;
    user-select: none;
    transition: background-color 0.2s ease;
    padding: 6px 12px !important;
}
.doc-collapse-header:hover {
    background-color: #f8fafc !important;
}
.doc-collapse-header .collapse-icon {
    width: 20px;
    height: 20px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}
.doc-collapse-header .collapse-icon i {
    transition: transform 0.25s ease;
    font-size: 10px;
}
.doc-collapse-header.collapsed .collapse-icon i,
.doc-collapse-header[aria-expanded="false"] .collapse-icon i {
    transform: rotate(-90deg);
}
.doc-collapse-header:not(.collapsed) .collapse-icon i,
.doc-collapse-header[aria-expanded="true"] .collapse-icon i {
    transform: rotate(0deg);
}
@media print {
    /* Sembunyikan Navigasi, Sidebar, Brand Header & Tombol Antarmuka */
    .dlabnav,
    .nav-header,
    .header,
    .deznav,
    .footer,
    footer,
    .chatbox,
    .sidebar-year-header,
    .sidebar-year-box,
    .sidebar-sec-label,
    .sidebar-pk-header,
    .sidebar-pk-list,
    .sidebar-divider,
    .page-titles,
    .breadcrumb,
    .col-xl-3,
    .col-lg-4,
    .btn,
    .doc-selector-card,
    .doc-collapse-header,
    .d-print-none,
    .doc-page-divider {
        display: none !important;
        visibility: hidden !important;
        opacity: 0 !important;
        width: 0 !important;
        height: 0 !important;
        overflow: hidden !important;
    }

    /* Reset Body & Wrapper ke Full Lebar Kertas Bersih */
    html, body {
        background: #ffffff !important;
        color: #000000 !important;
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
        font-size: 11.5pt !important;
    }

    #main-wrapper {
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
        min-width: 100% !important;
        position: static !important;
    }

    .content-body {
        margin: 0 !important;
        margin-left: 0 !important;
        padding: 0 !important;
        width: 100% !important;
        min-width: 100% !important;
    }

    .container-fluid {
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
        max-width: 100% !important;
    }

    .col-xl-9, .col-lg-8 {
        width: 100% !important;
        max-width: 100% !important;
        flex: 0 0 100% !important;
        padding: 0 !important;
        margin: 0 !important;
    }

    /* Pastikan Isi Accordion Terbuka Otomatis Saat Dicetak */
    .collapse {
        display: block !important;
        height: auto !important;
        visibility: visible !important;
    }

    /* Hilangkan Bayangan & Bingkai Luar Khusus Cetak */
    .card, .doc-collapse-card .card {
        border: none !important;
        box-shadow: none !important;
        margin: 0 !important;
        padding: 0 !important;
        background: transparent !important;
    }

    .card-body, .doc-collapse-card .card-body {
        padding: 0 !important;
        margin: 0 !important;
        background: transparent !important;
    }

    /* Format Kontainer Lembar Kerja */
    .print-area,
    .report-book-wrapper,
    .nota-dinas-container,
    .disposisi-container,
    .bap-container {
        max-width: 100% !important;
        width: 100% !important;
        margin: 0 auto !important;
        padding: 0 !important;
        border: none !important;
        box-shadow: none !important;
        overflow: visible !important;
    }

    /* Hilangkan Scrollbar Horizontal Pada Tabel Cetak */
    .table-responsive {
        overflow: visible !important;
        width: 100% !important;
    }

    table {
        width: 100% !important;
        max-width: 100% !important;
        page-break-inside: auto;
    }

    tr {
        page-break-inside: avoid;
        page-break-after: auto;
    }

    thead {
        display: table-header-group;
    }

    /* Pemisah Halaman Bersih (Hanya saat Cetak Semua Berkas / Bundled) */
    .page-break {
        page-break-after: always !important;
        break-after: page !important;
        display: block !important;
        height: 0 !important;
        margin: 0 !important;
        padding: 0 !important;
    }

    body.printing-single .page-break {
        display: none !important;
        page-break-after: auto !important;
        break-after: auto !important;
    }

    body.printing-single .sfr-sheet-nodin-kbm {
        min-height: auto !important;
        height: auto !important;
    }
}

@media print {
    #pillsStationTabs { display: none !important; }
    .station-tab-pane { display: block !important; opacity: 1 !important; visibility: visible !important; margin-bottom: 25px; page-break-after: always; }
}
</style>

<div class="content-body">
    <div class="container-fluid">
        <!-- Breadcrumb & Quick Actions -->
        <div class="row page-titles mb-3 align-items-center">
            <div class="col-lg-5 col-12 mb-2 mb-lg-0">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="verification.php">Pelaporan</a></li>
                    <li class="breadcrumb-item active"><a href="javascript:void(0)"><?= htmlspecialchars($report['report_code']) ?></a></li>
                </ol>
            </div>
            <div class="col-lg-7 col-12 d-flex align-items-center justify-content-lg-end gap-2 d-print-none flex-wrap">
                <?php if ($isSfr): ?>
                    <div class="dropdown">
                        <button class="btn btn-primary btn-xs rounded-pill px-3 py-1 dropdown-toggle fw-bold" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="font-size: 11px;">
                            <i class="fa fa-file-arrow-down me-1"></i> Unduh Format Resmi (Word / Excel / PDF)
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-3 p-1.5" style="min-width: 280px; font-size: 12px;">
                            <li class="dropdown-header fs-10 text-uppercase fw-bold text-muted px-2 py-1">Cetak PDF Persis Template</li>
                            <li><a class="dropdown-item rounded-2 py-1.5" href="print_sfr_bundle.php?id=<?= $report['id'] ?>&doc=all" target="_blank"><i class="fa-solid fa-print text-danger me-2"></i>Cetak Bundel 5 Dokumen (PDF)</a></li>
                            <li><a class="dropdown-item rounded-2 py-1.5" href="print_sfr_bundle.php?id=<?= $report['id'] ?>&doc=disposisi" target="_blank"><i class="fa-solid fa-stamp text-danger me-2"></i>0. Disposisi Kabalmon (PDF)</a></li>
                            <li><hr class="dropdown-divider my-1"></li>
                            <li class="dropdown-header fs-10 text-uppercase fw-bold text-muted px-2 py-1">Unduh Microsoft Word (.docx)</li>
                            <li><a class="dropdown-item rounded-2 py-1.5" href="api/export_sfr_official.php?id=<?= $report['id'] ?>&doc=nota_kabalmon"><i class="fa-solid fa-file-word text-primary me-2"></i>1. Nota Dinas Kabalmon (.docx)</a></li>
                            <li><a class="dropdown-item rounded-2 py-1.5" href="api/export_sfr_official.php?id=<?= $report['id'] ?>&doc=nota_katim"><i class="fa-solid fa-file-word text-primary me-2"></i>2. Nota Dinas Katim (.docx)</a></li>
                            <li><a class="dropdown-item rounded-2 py-1.5" href="api/export_sfr_official.php?id=<?= $report['id'] ?>&doc=laporan"><i class="fa-solid fa-file-word text-primary me-2"></i>3. Laporan SFR 15 Pita (.docx)</a></li>
                            <li><hr class="dropdown-divider my-1"></li>
                            <li class="dropdown-header fs-10 text-uppercase fw-bold text-muted px-2 py-1">Unduh Microsoft Excel (.xlsx)</li>
                            <li><a class="dropdown-item rounded-2 py-1.5" href="api/export_sfr_official.php?id=<?= $report['id'] ?>&doc=analisa_okupansi"><i class="fa-solid fa-file-excel text-success me-2"></i>4. Analisa Okupansi 15 Pita (.xlsx)</a></li>
                            <li><a class="dropdown-item rounded-2 py-1.5" href="api/export_sfr_official.php?id=<?= $report['id'] ?>&doc=lampiran_rol"><i class="fa-solid fa-file-excel text-success me-2"></i>5. Lampiran Rekap &amp; ROL 15 Pita (.xlsx)</a></li>
                            <li><hr class="dropdown-divider my-1"></li>
                            <li><button type="button" class="dropdown-item rounded-2 py-1.5 text-success fw-semibold" onclick="sfrFboOpenModalForReport(<?= (int)$report['id'] ?>)"><i class="fa-solid fa-calculator me-2"></i>Hitung / Edit FBO 15 Pita</button></li>
                        </ul>
                    </div>
                <?php else: ?>
                    <a href="export.php?id=<?= $report['id'] ?>" class="btn btn-outline-success btn-xs rounded-pill px-2.5 py-1" style="font-size: 11px;">
                        <i class="fa fa-file-excel me-1"></i> Unduh Excel
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <div class="row">
            <div class="col-xl-9 col-lg-8" id="docMainCol">
                <!-- Document Selector Toolbar (Pilihan Dokumen & Tampilan Cetak) -->
                <div class="card border-0 shadow-sm mb-3 d-print-none doc-toolbar-card" style="border-radius: 12px; background: #ffffff; height: auto !important; min-height: auto !important;">
                    <div class="card-body py-2 px-2.5">
                        <div class="d-flex align-items-center gap-2">
                            <div class="doc-selector-scroller flex-grow-1">
                                <div class="btn-group p-0.5 bg-light rounded-3 border d-flex flex-wrap gap-1 w-100" role="group" id="docViewSelector">
                                <?php if ($isPenertiban): ?>
                                    <?php if ($isApt): ?>
                                        <button type="button" class="btn btn-xs rounded-pill px-2 py-1.5 fw-semibold active btn-danger text-white flex-fill text-nowrap" id="btnView_ba_periksa_apt" onclick="switchDocView('ba_periksa_apt')" style="font-size: 10px;">
                                            <i class="fa fa-clipboard-check me-1"></i> 1. BA Periksa APT
                                        </button>
                                        <button type="button" class="btn btn-xs rounded-pill px-2 py-1.5 fw-semibold btn-light text-dark flex-fill text-nowrap" id="btnView_teguran" onclick="switchDocView('teguran')" style="font-size: 10px;">
                                            <i class="fa fa-file-contract text-danger me-1"></i> 2. Teguran
                                        </button>
                                        <button type="button" class="btn btn-xs rounded-pill px-2 py-1.5 fw-semibold btn-light text-dark flex-fill text-nowrap" id="btnView_ba_segel" onclick="switchDocView('ba_segel')" style="font-size: 10px;">
                                            <i class="fa fa-lock text-dark me-1"></i> 3. BA Segel
                                        </button>
                                        <button type="button" class="btn btn-xs rounded-pill px-2 py-1.5 fw-semibold btn-light text-dark flex-fill text-nowrap" id="btnView_ba_serah" onclick="switchDocView('ba_serah')" style="font-size: 10px;">
                                            <i class="fa fa-handshake text-success me-1"></i> 4. BA Serah
                                        </button>
                                        <button type="button" class="btn btn-xs rounded-pill px-2 py-1.5 fw-semibold btn-light text-dark flex-fill text-nowrap" id="btnView_ba_sanggup" onclick="switchDocView('ba_sanggup')" style="font-size: 10px;">
                                            <i class="fa fa-file-signature text-primary me-1"></i> 5. BA Sanggup
                                        </button>
                                        <button type="button" class="btn btn-xs rounded-pill px-2 py-1.5 fw-semibold btn-light text-dark flex-fill text-nowrap" id="btnView_undangan" onclick="switchDocView('undangan')" style="font-size: 10px;">
                                            <i class="fa fa-envelope text-info me-1"></i> 6. Undangan
                                        </button>
                                    <?php else: ?>
                                        <button type="button" class="btn btn-xs rounded-pill px-2 py-1.5 fw-semibold active btn-danger text-white flex-fill text-nowrap" id="btnView_undangan" onclick="switchDocView('undangan')" style="font-size: 10px;">
                                            <i class="fa fa-envelope me-1"></i> 1. Undangan
                                        </button>
                                        <button type="button" class="btn btn-xs rounded-pill px-2 py-1.5 fw-semibold btn-light text-dark flex-fill text-nowrap" id="btnView_teguran" onclick="switchDocView('teguran')" style="font-size: 10px;">
                                            <i class="fa fa-file-contract text-danger me-1"></i> 2. Teguran
                                        </button>
                                        <button type="button" class="btn btn-xs rounded-pill px-2 py-1.5 fw-semibold btn-light text-dark flex-fill text-nowrap" id="btnView_ba_henti" onclick="switchDocView('ba_henti')" style="font-size: 10px;">
                                            <i class="fa fa-ban text-warning me-1"></i> 3. BA Henti
                                        </button>
                                        <button type="button" class="btn btn-xs rounded-pill px-2 py-1.5 fw-semibold btn-light text-dark flex-fill text-nowrap" id="btnView_ba_segel" onclick="switchDocView('ba_segel')" style="font-size: 10px;">
                                            <i class="fa fa-lock text-dark me-1"></i> 4. BA Segel
                                        </button>
                                        <button type="button" class="btn btn-xs rounded-pill px-2 py-1.5 fw-semibold btn-light text-dark flex-fill text-nowrap" id="btnView_ba_sanggup" onclick="switchDocView('ba_sanggup')" style="font-size: 10px;">
                                            <i class="fa fa-file-signature text-primary me-1"></i> 5. BA Sanggup
                                        </button>
                                        <button type="button" class="btn btn-xs rounded-pill px-2 py-1.5 fw-semibold btn-light text-dark flex-fill text-nowrap" id="btnView_ba_serah" onclick="switchDocView('ba_serah')" style="font-size: 10px;">
                                            <i class="fa fa-handshake text-success me-1"></i> 6. BA Serah
                                        </button>
                                    <?php endif; ?>
                                    <button type="button" class="btn btn-xs rounded-pill px-2 py-1.5 fw-semibold btn-light text-dark flex-fill text-nowrap" id="btnView_detail" onclick="switchDocView('detail')" style="font-size: 10px;">
                                        <i class="fa fa-table-list text-secondary me-1"></i> Data
                                    </button>
                                    <button type="button" class="btn btn-xs rounded-pill px-2 py-1.5 fw-semibold btn-light text-dark flex-fill text-nowrap" id="btnView_bundled" onclick="switchDocView('bundled')" style="font-size: 10px;">
                                        <i class="fa fa-layer-group me-1"></i> Semua Berkas
                                    </button>
                                <?php elseif ($isSfr): ?>
                                    <button type="button" class="btn btn-xs rounded-pill px-2 py-1.5 fw-semibold active btn-primary text-white flex-fill text-nowrap" id="btnView_disposisi" onclick="switchDocView('disposisi')" style="font-size: 10.5px;">
                                        <i class="fa fa-stamp me-1"></i> 0. Disposisi
                                    </button>
                                    <button type="button" class="btn btn-xs rounded-pill px-2 py-1.5 fw-semibold btn-light text-dark flex-fill text-nowrap" id="btnView_nota_kabalmon" onclick="switchDocView('nota_kabalmon')" style="font-size: 10.5px;">
                                        <i class="fa fa-file-signature text-primary me-1"></i> 1. ND Kabalmon
                                    </button>
                                    <button type="button" class="btn btn-xs rounded-pill px-2 py-1.5 fw-semibold btn-light text-dark flex-fill text-nowrap" id="btnView_nota_katim" onclick="switchDocView('nota_katim')" style="font-size: 10.5px;">
                                        <i class="fa fa-file-contract text-success me-1"></i> 2. ND Katim
                                    </button>
                                    <button type="button" class="btn btn-xs rounded-pill px-2 py-1.5 fw-semibold btn-light text-dark flex-fill text-nowrap" id="btnView_report" onclick="switchDocView('report')" style="font-size: 10.5px;">
                                        <i class="fa fa-book text-primary me-1"></i> 3. Laporan
                                    </button>
                                    <button type="button" class="btn btn-xs rounded-pill px-2 py-1.5 fw-semibold btn-light text-dark flex-fill text-nowrap" id="btnView_lampiran" onclick="switchDocView('lampiran')" style="font-size: 10.5px;">
                                        <i class="fa fa-table text-info me-1"></i> 4. Lampiran
                                    </button>
                                    <button type="button" class="btn btn-xs rounded-pill px-2 py-1.5 fw-semibold btn-light text-dark flex-fill text-nowrap" id="btnView_spt" onclick="switchDocView('spt')" style="font-size: 10.5px;">
                                        <i class="fa fa-file-shield text-danger me-1"></i> 5. SPT
                                    </button>
                                    <button type="button" class="btn btn-xs rounded-pill px-2 py-1.5 fw-semibold btn-light text-dark flex-fill text-nowrap" id="btnView_bundled" onclick="switchDocView('bundled')" style="font-size: 10.5px;">
                                        <i class="fa fa-layer-group me-1"></i> Semua Berkas
                                    </button>
                                <?php elseif ($isTvd): ?>
                                    <button type="button" class="btn btn-xs rounded-pill px-2 py-1.5 fw-semibold active btn-primary text-white flex-fill text-nowrap" id="btnView_disposisi" onclick="switchDocView('disposisi')" style="font-size: 10.5px;">
                                        <i class="fa fa-stamp me-1"></i> 0. Disposisi
                                    </button>
                                    <button type="button" class="btn btn-xs rounded-pill px-2 py-1.5 fw-semibold btn-light text-dark flex-fill text-nowrap" id="btnView_nota_kabalmon" onclick="switchDocView('nota_kabalmon')" style="font-size: 10.5px;">
                                        <i class="fa fa-file-signature text-primary me-1"></i> 1. Nodin Kabalmon
                                    </button>
                                    <button type="button" class="btn btn-xs rounded-pill px-2 py-1.5 fw-semibold btn-light text-dark flex-fill text-nowrap" id="btnView_nota_katim" onclick="switchDocView('nota_katim')" style="font-size: 10.5px;">
                                        <i class="fa fa-file-contract text-success me-1"></i> 2. Nodin Katim
                                    </button>
                                    <button type="button" class="btn btn-xs rounded-pill px-2 py-1.5 fw-semibold btn-light text-dark flex-fill text-nowrap" id="btnView_report" onclick="switchDocView('report')" style="font-size: 10.5px;">
                                        <i class="fa fa-book text-primary me-1"></i> 3. Laporan
                                    </button>
                                    <button type="button" class="btn btn-xs rounded-pill px-2 py-1.5 fw-semibold btn-light text-dark flex-fill text-nowrap" id="btnView_lampiran" onclick="switchDocView('lampiran')" style="font-size: 10.5px;">
                                        <i class="fa fa-table text-info me-1"></i> 4–5. Lampiran ROL &amp; Data
                                    </button>
                                    <button type="button" class="btn btn-xs rounded-pill px-2 py-1.5 fw-semibold btn-light text-dark flex-fill text-nowrap" id="btnView_lampiran_gambar" onclick="switchDocView('lampiran_gambar')" style="font-size: 10.5px;">
                                        <i class="fa fa-images text-warning me-1"></i> 6. Lampiran Gambar
                                    </button>
                                    <button type="button" class="btn btn-xs rounded-pill px-2 py-1.5 fw-semibold btn-light text-dark flex-fill text-nowrap" id="btnView_bap" onclick="switchDocView('bap')" style="font-size: 10.5px;">
                                        <i class="fa fa-clipboard-check text-danger me-1"></i> 7. BAP
                                    </button>
                                    <button type="button" class="btn btn-xs rounded-pill px-2 py-1.5 fw-semibold btn-light text-dark flex-fill text-nowrap" id="btnView_bundled" onclick="switchDocView('bundled')" style="font-size: 10.5px;">
                                        <i class="fa fa-layer-group me-1"></i> Semua Berkas
                                    </button>
                                <?php else: ?>
                                    <button type="button" class="btn btn-xs rounded-pill px-2 py-1.5 fw-semibold active btn-primary text-white flex-fill text-nowrap" id="btnView_disposisi" onclick="switchDocView('disposisi')" style="font-size: 10.5px;">
                                        <i class="fa fa-stamp me-1"></i> 0. Disposisi
                                    </button>
                                    <button type="button" class="btn btn-xs rounded-pill px-2 py-1.5 fw-semibold btn-light text-dark flex-fill text-nowrap" id="btnView_nota_kabalmon" onclick="switchDocView('nota_kabalmon')" style="font-size: 10.5px;">
                                        <i class="fa fa-file-signature text-primary me-1"></i> 1. Nodin Kabalmon
                                    </button>
                                    <button type="button" class="btn btn-xs rounded-pill px-2 py-1.5 fw-semibold btn-light text-dark flex-fill text-nowrap" id="btnView_nota_katim" onclick="switchDocView('nota_katim')" style="font-size: 10.5px;">
                                        <i class="fa fa-file-contract text-success me-1"></i> 2. Nodin Katim
                                    </button>
                                    <button type="button" class="btn btn-xs rounded-pill px-2 py-1.5 fw-semibold btn-light text-dark flex-fill text-nowrap" id="btnView_report" onclick="switchDocView('report')" style="font-size: 10.5px;">
                                        <i class="fa fa-book text-primary me-1"></i> 3. Laporan
                                    </button>
                                    <button type="button" class="btn btn-xs rounded-pill px-2 py-1.5 fw-semibold btn-light text-dark flex-fill text-nowrap" id="btnView_lampiran" onclick="switchDocView('lampiran')" style="font-size: 10.5px;">
                                        <i class="fa fa-table text-info me-1"></i> 4. Lampiran
                                    </button>
                                    <button type="button" class="btn btn-xs rounded-pill px-2 py-1.5 fw-semibold btn-light text-dark flex-fill text-nowrap" id="btnView_bap" onclick="switchDocView('bap')" style="font-size: 10.5px;">
                                        <i class="fa fa-clipboard-check text-warning me-1"></i> 5. BAP
                                    </button>
                                    <button type="button" class="btn btn-xs rounded-pill px-2 py-1.5 fw-semibold btn-light text-dark flex-fill text-nowrap" id="btnView_bundled" onclick="switchDocView('bundled')" style="font-size: 10.5px;">
                                        <i class="fa fa-layer-group me-1"></i> Semua Berkas
                                    </button>
                                <?php endif; ?>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                <button type="button" class="btn btn-light btn-xs rounded-circle d-inline-flex align-items-center justify-content-center border shadow-none" onclick="toggleAllDocCollapses(true)" title="Buka Semua" aria-label="Buka Semua" style="width: 28px; height: 28px; padding: 0;">
                                    <i class="fa fa-angles-down text-primary" style="font-size: 11px;"></i>
                                </button>
                                <button type="button" class="btn btn-light btn-xs rounded-circle d-inline-flex align-items-center justify-content-center border shadow-none" onclick="toggleAllDocCollapses(false)" title="Tutup Semua" aria-label="Tutup Semua" style="width: 28px; height: 28px; padding: 0;">
                                    <i class="fa fa-angles-up text-secondary" style="font-size: 11px;"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if ($isSfr): ?>
                <div id="sfrMobileScaleBar" class="sfr-mobile-scale-bar d-print-none">
                    <span>
                        <i class="fa-solid fa-mobile-screen-button me-1"></i>
                        <strong>Pratinjau A4</strong>
                        <span id="sfrMobileZoomPct" class="ms-1 opacity-75"></span>
                    </span>
                    <button type="button" id="btnToggleSfrMobileFit" class="btn btn-primary btn-xs rounded-pill px-2.5 py-0.5 fw-semibold" style="font-size: 10.5px;" onclick="sfrToggleMobileSheetFit()">
                        <i class="fa-solid fa-magnifying-glass-plus me-1"></i> 100% Geser
                    </button>
                </div>
                <?php endif; ?>

                <div id="sfrDocsContainer">
                <?php if ($isSfr): ?>
                <div id="sfrBundleTopHeader" class="card-header bg-white py-1.5 px-3 border-bottom align-items-center justify-content-end gap-2 d-print-none" style="display: none;">
                    <?php if ($canSubmitDraft): ?>
                        <button type="button" class="btn btn-success btn-xs rounded-pill px-2.5 py-0.5 fw-semibold" style="font-size: 10.5px;" onclick="submitDraftFromDetail()" <?= !$isSfrBundleComplete ? 'disabled title="Lengkapi seluruh 5 berkas terlebih dahulu"' : '' ?>>
                            <i class="fa fa-paper-plane me-1"></i> Submit Laporan
                        </button>
                    <?php endif; ?>
                    <a href="print_sfr_bundle.php?id=<?= $report['id'] ?>&doc=all" target="_blank" class="btn btn-outline-primary btn-xs rounded-pill px-2.5 py-0.5" style="font-size: 10.5px;">
                        <i class="fa fa-print me-1"></i> Cetak Semua Berkas
                    </a>
                </div>
                <?php endif; ?>

                <!-- 0. DOKUMEN: LEMBAR DISPOSISI KABALMON -->
                <div id="docViewDisposisi" class="doc-view-item doc-collapse-card mb-2.5 <?= (!$ndKabalmonData && !$isSfr && !$isTvd && !$isMwl && !$isUnivMon) ? 'd-print-none' : '' ?>" style="display: <?= ($isSfr || $isTvd || $isMwl || $isUnivMon) ? 'block' : 'none' ?>;">
                    <div class="card border-0 shadow-sm overflow-hidden" style="border-radius: 10px; border: 1px solid #fee2e2;">
                        <?php if ($isSfr || $isTvd || $isMwl || $isUnivMon): ?>
                        <div class="card-header bg-white py-1.5 px-3 border-bottom d-flex align-items-center justify-content-end d-print-none sfr-single-doc-hdr">
                            <a href="<?= $isSfr ? 'print_sfr_bundle.php' : ($isTvd ? 'print_tvd_bundle.php' : ($isMwl ? 'print_mwl_bundle.php' : 'print_report_bundle.php')) ?>?id=<?= $report['id'] ?>&doc=disposisi" target="_blank" class="btn btn-outline-danger btn-xs rounded-pill px-2.5 py-0.5" style="font-size: 10.5px;">
                                <i class="fa fa-print me-1"></i> Cetak Lembar Ini
                            </a>
                        </div>
                        <?php else: ?>
                        <div class="card-header bg-white py-1.5 px-3 border-bottom d-flex align-items-center justify-content-between doc-collapse-header d-print-none" data-bs-toggle="collapse" data-bs-target="#collapseDisposisi" aria-expanded="true" aria-controls="collapseDisposisi">
                            <div class="d-flex align-items-center gap-2">
                                <span class="collapse-icon text-muted">
                                    <i class="fa fa-chevron-down fs-11"></i>
                                </span>
                                <div class="rounded-circle bg-danger bg-opacity-10 text-danger d-flex align-items-center justify-content-center" style="width: 24px; height: 24px;">
                                    <i class="fa fa-stamp" style="font-size: 11px;"></i>
                                </div>
                                <div>
                                    <div class="d-flex align-items-center gap-1.5 flex-wrap">
                                        <h6 class="fw-bold mb-0 text-dark" style="font-size: 11.5px;">Dokumen 1: Lembar Disposisi Kepala Balai (Kabalmon)</h6>
                                        <?php if ($ndKabalmonData): ?>
                                            <span class="badge bg-success text-white px-1.5 py-0.5" style="font-size: 8.5px;"><i class="fa fa-check me-0.5"></i> Disahkan</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary text-white px-1.5 py-0.5" style="font-size: 8.5px;">Menunggu Pengesahan</span>
                                        <?php endif; ?>
                                    </div>
                                    <span class="text-muted" style="font-size: 9.5px;">Lembar arahan &amp; instruksi pimpinan resmi</span>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-1.5">
                                <button type="button" class="btn btn-outline-danger btn-xs rounded-pill px-2 py-0.5" onclick="event.stopPropagation(); printSingleDoc('disposisi')" style="font-size: 10.5px;">
                                    <i class="fa fa-print me-1"></i> Cetak Lembar Ini
                                </button>
                            </div>
                        </div>
                        <?php endif; ?>
                        <div class="collapse show" id="collapseDisposisi">
                            <div class="card-body p-0">
                                <?= $isSfr ? renderSfrDisposisiKabalmonHtml($sfrOfficialCtx) : ($isTvd ? renderSfrDisposisiKabalmonHtml($tvdOfficialCtx) : ($isMwl ? renderSfrDisposisiKabalmonHtml($mwlOfficialCtx) : ($isUnivMon ? renderSfrDisposisiKabalmonHtml($univOfficialCtx) : renderLembarDisposisiKabalmonHtml($ndKabalmonData)))) ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="page-break <?= !$ndKabalmonData ? 'd-none' : 'd-none d-print-block' ?>" id="pbDisposisi"></div>

                <?php if ($isSfr || $isTvd || $isMwl || $isUnivMon): ?>
                <!-- 1B. DOKUMEN: NOTA DINAS KABALMON -->
                <div id="docViewNotaKabalmon" class="doc-view-item doc-collapse-card mb-2.5" style="display: none;">
                    <div class="card border-0 shadow-sm overflow-hidden" style="border-radius: 10px; border: 1px solid #bfdbfe;">
                        <div class="card-header bg-white py-1.5 px-3 border-bottom d-flex align-items-center justify-content-end d-print-none sfr-single-doc-hdr">
                            <a href="<?= $isSfr ? 'print_sfr_bundle.php' : ($isTvd ? 'print_tvd_bundle.php' : ($isMwl ? 'print_mwl_bundle.php' : 'print_report_bundle.php')) ?>?id=<?= $report['id'] ?>&doc=nota_kabalmon" target="_blank" class="btn btn-outline-primary btn-xs rounded-pill px-2.5 py-0.5" style="font-size: 10.5px;">
                                <i class="fa fa-print me-1"></i> Cetak Lembar Ini
                            </a>
                        </div>
                        <div class="collapse show" id="collapseNotaKabalmon">
                            <div class="card-body p-0">
                                <?= $isSfr ? renderSfrNotaDinasKabalmonHtml($sfrOfficialCtx) : ($isTvd ? renderTvdNotaDinasKabalmonHtml($tvdOfficialCtx) : ($isMwl ? renderMwlNotaDinasKabalmonHtml($mwlOfficialCtx) : renderUnivNotaDinasKabalmonHtml($univOfficialCtx))) ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="page-break d-none d-print-block" id="pbNotaKabalmon"></div>
                <?php endif; ?>

                <!-- 2. DOKUMEN: NOTA DINAS KATIM -->
                <div id="docViewNotaKatim" class="doc-view-item doc-collapse-card mb-2.5 <?= (!$ndKatimData && !$isSfr) ? 'd-print-none' : '' ?>" style="display: none;">
                    <div class="card border-0 shadow-sm overflow-hidden" style="border-radius: 10px; border: 1px solid #dcfce7;">
                        <?php if ($isSfr): ?>
                        <div class="card-header bg-white py-1.5 px-3 border-bottom d-flex align-items-center justify-content-end d-print-none sfr-single-doc-hdr">
                            <a href="print_sfr_bundle.php?id=<?= $report['id'] ?>&doc=nota_katim" target="_blank" class="btn btn-outline-success btn-xs rounded-pill px-2.5 py-0.5" style="font-size: 10.5px;">
                                <i class="fa fa-print me-1"></i> Cetak Lembar Ini
                            </a>
                        </div>
                        <?php else: ?>
                        <div class="card-header bg-white py-1.5 px-3 border-bottom d-flex align-items-center justify-content-between doc-collapse-header d-print-none" data-bs-toggle="collapse" data-bs-target="#collapseNotaKatim" aria-expanded="true" aria-controls="collapseNotaKatim">
                            <div class="d-flex align-items-center gap-2">
                                <span class="collapse-icon text-muted">
                                    <i class="fa fa-chevron-down fs-11"></i>
                                </span>
                                <div class="rounded-circle bg-success bg-opacity-10 text-success d-flex align-items-center justify-content-center" style="width: 24px; height: 24px;">
                                    <i class="fa fa-file-contract" style="font-size: 11px;"></i>
                                </div>
                                <div>
                                    <div class="d-flex align-items-center gap-1.5 flex-wrap">
                                        <h6 class="fw-bold mb-0 text-dark" style="font-size: 11.5px;">Dokumen 2: Nota Dinas Ketua Tim Kerja (Katim)</h6>
                                        <?php if ($ndKatimData): ?>
                                            <span class="badge bg-success text-white px-1.5 py-0.5" style="font-size: 8.5px;"><i class="fa fa-check me-0.5"></i> TTE Sah</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning text-dark px-1.5 py-0.5" style="font-size: 8.5px;">Menunggu Approval Katim</span>
                                        <?php endif; ?>
                                    </div>
                                    <span class="text-muted" style="font-size: 9.5px;">Penyampaian hasil pengukuran SFR kepada pimpinan</span>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-1.5">
                                <?php if ($isTvd || $isMwl || $isUnivMon): ?>
                                    <a href="<?= $isTvd ? 'print_tvd_bundle.php' : ($isMwl ? 'print_mwl_bundle.php' : 'print_report_bundle.php') ?>?id=<?= $report['id'] ?>&doc=nota_katim" target="_blank" class="btn btn-outline-success btn-xs rounded-pill px-2 py-0.5" style="font-size: 10.5px;">
                                        <i class="fa fa-print me-1"></i> Cetak Lembar Ini
                                    </a>
                                <?php else: ?>
                                    <button type="button" class="btn btn-outline-success btn-xs rounded-pill px-2 py-0.5" onclick="event.stopPropagation(); printSingleDoc('nota_katim')" style="font-size: 10.5px;">
                                        <i class="fa fa-print me-1"></i> Cetak Lembar Ini
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        <div class="collapse show" id="collapseNotaKatim">
                            <div class="card-body p-0">
                                <?= $isSfr ? renderSfrNotaDinasKatimHtml($sfrOfficialCtx) : ($isTvd ? renderTvdNotaDinasKatimHtml($tvdOfficialCtx) : ($isMwl ? renderMwlNotaDinasKatimHtml($mwlOfficialCtx) : ($isUnivMon ? renderUnivNotaDinasKatimHtml($univOfficialCtx) : renderNotaDinasKatimHtml($ndKatimData)))) ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="page-break <?= (!$ndKatimData && !$isSfr) ? 'd-none' : 'd-none d-print-block' ?>" id="pbNotaKatim"></div>

                <!-- 3. DOKUMEN: BUKU LAPORAN PENGUKURAN (BAB I - III) -->
                <div id="docViewReportBook" class="doc-view-item doc-collapse-card mb-2.5" style="display: <?= ($isSfr || $isTvd || $isMwl || $isUnivMon) ? 'none' : 'block' ?>;">
                    <div class="card border-0 shadow-sm overflow-hidden" style="border-radius: 10px; border: 1px solid #dbeafe;">
                        <?php if ($isSfr): ?>
                        <div class="card-header bg-white py-1.5 px-3 border-bottom d-flex align-items-center justify-content-between d-print-none sfr-single-doc-hdr">
                            <div class="d-inline-flex align-items-center gap-1 flex-wrap">
                                <button type="button" id="sfrPgPrevBtn" class="btn btn-light btn-xs rounded-circle border d-inline-flex align-items-center justify-content-center" onclick="sfrReportStepPage(-1)" title="Halaman Sebelumnya" aria-label="Halaman Sebelumnya" style="width:24px; height:24px; padding:0;" disabled>
                                    <i class="fa fa-chevron-left" style="font-size:10px;"></i>
                                </button>
                                <?php $sfrTotalReportPages = (int)($sfrOfficialCtx['report_page_count'] ?? 10); ?>
                                <?php for ($pNum = 1; $pNum <= $sfrTotalReportPages; $pNum++): ?>
                                    <button type="button" class="btn btn-xs rounded-circle border sfr-pg-num-btn <?= $pNum === 1 ? 'btn-primary text-white' : 'btn-light text-dark' ?>" data-pg-idx="<?= $pNum - 1 ?>" onclick="sfrReportGoPage(<?= $pNum - 1 ?>)" title="Halaman <?= $pNum ?>" style="width:24px; height:24px; padding:0; font-size:10px; font-weight:700;"><?= $pNum ?></button>
                                <?php endfor; ?>
                                <button type="button" id="sfrPgNextBtn" class="btn btn-light btn-xs rounded-circle border d-inline-flex align-items-center justify-content-center" onclick="sfrReportStepPage(1)" title="Halaman Berikutnya" aria-label="Halaman Berikutnya" style="width:24px; height:24px; padding:0;">
                                    <i class="fa fa-chevron-right" style="font-size:10px;"></i>
                                </button>
                                <span id="sfrPageCounter" class="text-muted ms-1 fw-semibold" style="font-size:10.5px;">Hal 1 / <?= $sfrTotalReportPages ?></span>
                            </div>
                            <a href="print_sfr_bundle.php?id=<?= $report['id'] ?>&doc=laporan" target="_blank" class="btn btn-outline-primary btn-xs rounded-pill px-2.5 py-0.5" style="font-size: 10.5px;">
                                <i class="fa fa-print me-1"></i> Cetak Lembar Ini
                            </a>
                        </div>
                        <?php else: ?>
                        <div class="card-header bg-white py-1.5 px-3 border-bottom d-flex align-items-center justify-content-between doc-collapse-header d-print-none" data-bs-toggle="collapse" data-bs-target="#collapseReportBook" aria-expanded="true" aria-controls="collapseReportBook">
                            <div class="d-flex align-items-center gap-2">
                                <span class="collapse-icon text-muted">
                                    <i class="fa fa-chevron-down fs-11"></i>
                                </span>
                                <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center" style="width: 24px; height: 24px;">
                                    <i class="fa fa-book" style="font-size: 11px;"></i>
                                </div>
                                <div>
                                    <div class="d-flex align-items-center gap-1.5 flex-wrap">
                                        <h6 class="fw-bold mb-0 text-dark" style="font-size: 11.5px;">Dokumen 3: Buku Laporan Hasil Pelaksanaan (BAB I - III)</h6>
                                        <span class="badge bg-primary bg-opacity-15 text-primary px-1.5 py-0.5" style="font-size: 8.5px;">Buku Laporan Resmi</span>
                                    </div>
                                    <span class="text-muted" style="font-size: 9.5px;">Cover resmi, Daftar Isi, Pendahuluan, Pelaksanaan &amp; Penutup</span>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-1.5 flex-wrap">
                                <?php if ($isTvd || $isMwl || $isUnivMon): ?>
                                    <a href="<?= $isTvd ? 'print_tvd_bundle.php' : ($isMwl ? 'print_mwl_bundle.php' : 'print_report_bundle.php') ?>?id=<?= $report['id'] ?>&doc=laporan" target="_blank" class="btn btn-outline-primary btn-xs rounded-pill px-2 py-0.5" style="font-size: 10.5px;">
                                        <i class="fa fa-print me-1"></i> Cetak Lembar Ini
                                    </a>
                                <?php else: ?>
                                    <button type="button" class="btn btn-outline-primary btn-xs rounded-pill px-2 py-0.5" onclick="event.stopPropagation(); printSingleDoc('report')" style="font-size: 10.5px;">
                                        <i class="fa fa-print me-1"></i> Cetak Lembar Ini
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        <div class="collapse show" id="collapseReportBook">
                            <?php if ($isSfr): ?>
                                <div class="card-body p-0 sfr-report-scrollbox" id="sfrLaporanScrollBox">
                                    <?= renderSfrLaporan15PitaHtml($sfrOfficialCtx) ?>
                                </div>
                            <?php elseif ($isTvd): ?>
                                <div class="card-body p-0">
                                    <?= renderTvdLaporanHtml($tvdOfficialCtx) ?>
                                </div>
                            <?php elseif ($isMwl): ?>
                                <div class="card-body p-0">
                                    <?= renderMwlLaporanHtml($mwlOfficialCtx) ?>
                                </div>
                            <?php elseif ($isUnivMon): ?>
                                <div class="card-body p-0">
                                    <?= renderUnivLaporanHtml($univOfficialCtx) ?>
                                </div>
                            <?php else: ?>
                                <div class="card-body p-0">
                                    <?= renderOfficialReportBookHtml($report) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="page-break d-none d-print-block" id="pbReportBook"></div>

                <?php if ($isSfr || $isTvd || $isMwl || $isUnivMon): ?>
                <!-- 4B. DOKUMEN: LAMPIRAN -->
                <div id="docViewLampiranSfr" class="doc-view-item doc-collapse-card mb-2.5" style="display: none;">
                    <div class="card border-0 shadow-sm overflow-hidden" style="border-radius: 10px; border: 1px solid #bae6fd;">
                        <div class="card-header bg-white py-1.5 px-3 border-bottom d-flex align-items-center justify-content-end d-print-none sfr-single-doc-hdr">
                            <a href="<?= $isSfr ? 'print_sfr_bundle.php' : ($isTvd ? 'print_tvd_bundle.php' : ($isMwl ? 'print_mwl_bundle.php' : 'print_report_bundle.php')) ?>?id=<?= $report['id'] ?>&doc=lampiran" target="_blank" class="btn btn-outline-info btn-xs rounded-pill px-2.5 py-0.5" style="font-size: 10.5px;">
                                <i class="fa fa-print me-1"></i> Cetak Lembar Ini
                            </a>
                        </div>
                        <div class="collapse show" id="collapseLampiranSfr">
                            <div class="card-body p-0">
                                <?= $isSfr ? renderSfrLampiran15PitaHtml($sfrOfficialCtx) : ($isTvd ? renderTvdLampiranHtml($tvdOfficialCtx) : ($isMwl ? renderMwlLampiranHtml($mwlOfficialCtx) : renderUnivLampiranHtml($univOfficialCtx))) ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="page-break d-none d-print-block" id="pbLampiranSfr"></div>
                <?php endif; ?>

                <?php if ($isTvd): ?>
                <!-- 6. DOKUMEN: LAMPIRAN GAMBAR HASIL PENGUKURAN TV DIGITAL -->
                <div id="docViewLampiranGambarTvd" class="doc-view-item doc-collapse-card mb-2.5" style="display: none;">
                    <div class="card border-0 shadow-sm overflow-hidden" style="border-radius: 10px; border: 1px solid #fde68a;">
                        <div class="card-header bg-white py-1.5 px-3 border-bottom d-flex align-items-center justify-content-end d-print-none sfr-single-doc-hdr">
                            <a href="print_tvd_bundle.php?id=<?= $report['id'] ?>&doc=lampiran_gambar" target="_blank" class="btn btn-outline-warning btn-xs rounded-pill px-2.5 py-0.5 text-dark" style="font-size: 10.5px;">
                                <i class="fa fa-print me-1"></i> Cetak Lembar Ini
                            </a>
                        </div>
                        <div class="collapse show" id="collapseLampiranGambarTvd">
                            <div class="card-body p-0">
                                <?= renderTvdLampiranGambarHtml($tvdOfficialCtx) ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="page-break d-none d-print-block" id="pbLampiranGambarTvd"></div>
                <?php endif; ?>

                <?php if ($isSfr): ?>
                <!-- 5. DOKUMEN: SURAT PERINTAH TUGAS (SPT — PERSIS SESUAI FILE YANG DIUNGGAH) -->
                <div id="docViewSptSfr" class="doc-view-item doc-collapse-card mb-2.5" style="display: none;">
                    <div class="card border-0 shadow-sm overflow-hidden" style="border-radius: 10px; border: 1px solid #fecaca;">
                        <div class="card-header bg-white py-1.5 px-3 border-bottom d-flex align-items-center justify-content-end gap-2 d-print-none sfr-single-doc-hdr">
                            <?php if ($isInSpt || (int)$report['user_id'] === (int)($currentUser['id'] ?? 0) || ($currentUser['role'] ?? '') === 'admin'): ?>
                                <input type="file" id="quickSptUploadInput" class="d-none" accept=".pdf,.jpg,.jpeg,.png" onchange="uploadSfrSptQuick(this, <?= (int)$report['id'] ?>)">
                                <button type="button" id="btnQuickSptUpload" class="btn btn-outline-primary btn-xs rounded-pill px-2.5 py-0.5 fw-semibold" style="font-size: 10.5px;" onclick="document.getElementById('quickSptUploadInput').click()">
                                    <i class="fa fa-upload me-1"></i> <?= !empty($sfrOfficialCtx['spt_scan']) ? 'Ganti File SPT' : 'Unggah File SPT' ?>
                                </button>
                            <?php endif; ?>
                            <?php if (!empty($sfrOfficialCtx['spt_scan']) && strtolower(pathinfo($sfrOfficialCtx['spt_scan'], PATHINFO_EXTENSION)) === 'pdf'): ?>
                                <a href="<?= htmlspecialchars($sfrOfficialCtx['spt_scan']) ?>" target="_blank" class="btn btn-outline-danger btn-xs rounded-pill px-2.5 py-0.5" style="font-size: 10.5px;">
                                    <i class="fa fa-print me-1"></i> Cetak / Buka PDF SPT
                                </a>
                            <?php else: ?>
                                <a href="print_sfr_bundle.php?id=<?= $report['id'] ?>&doc=spt" target="_blank" class="btn btn-outline-danger btn-xs rounded-pill px-2.5 py-0.5" style="font-size: 10.5px;">
                                    <i class="fa fa-print me-1"></i> Cetak Lembar Ini
                                </a>
                            <?php endif; ?>
                        </div>
                        <div class="collapse show" id="collapseSptSfr">
                            <div class="card-body p-0">
                                <?= renderSfrLampiranSptHtml($sfrOfficialCtx) ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="page-break d-none d-print-block" id="pbSptSfr"></div>
                <?php endif; ?>
                </div><!-- /#sfrDocsContainer -->

                <?php if (!$isSfr): ?>
                <!-- 4. DOKUMEN: DETAIL INPUT TEKNIS LAPANGAN & LAMPIRAN FORMULIR -->
                <div id="docViewDetailRaw" class="doc-view-item doc-collapse-card mb-2.5" style="display: none;">
                    <div class="card border-0 shadow-sm overflow-hidden" style="border-radius: 10px; border: 1px solid #e0f2fe !important;">
                        <div class="card-header bg-white py-1.5 px-3 border-bottom d-flex align-items-center justify-content-between doc-collapse-header d-print-none" data-bs-toggle="collapse" data-bs-target="#collapseDetailRaw" aria-expanded="true" aria-controls="collapseDetailRaw">
                            <div class="d-flex align-items-center gap-2">
                                <span class="collapse-icon text-muted">
                                    <i class="fa fa-chevron-down fs-11"></i>
                                </span>
                                <div class="rounded-circle bg-info bg-opacity-10 text-info d-flex align-items-center justify-content-center" style="width: 24px; height: 24px;">
                                    <i class="fa fa-table-list" style="font-size: 11px;"></i>
                                </div>
                                <div>
                                    <div class="d-flex align-items-center gap-1.5 flex-wrap">
                                        <h6 class="fw-bold mb-0 text-dark" style="font-size: 11.5px;">Dokumen 4: Formulir Teknis Pemancar &amp; Lampiran Spektrum</h6>
                                        <span class="badge bg-info bg-opacity-15 text-info px-1.5 py-0.5" style="font-size: 8.5px;">Data Input Lapangan</span>
                                    </div>
                                    <span class="text-muted" style="font-size: 9.5px;">Parameter teknis, spesifikasi &amp; verifikasi TTE 3 pihak</span>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-1.5">
                                <button type="button" class="btn btn-outline-info btn-xs rounded-pill px-2 py-0.5" onclick="event.stopPropagation(); printSingleDoc('detail')" style="font-size: 10.5px;">
                                    <i class="fa fa-print me-1"></i> Cetak Lembar Ini
                                </button>
                            </div>
                        </div>
                        <div class="collapse show" id="collapseDetailRaw">
                            <div class="card-body p-0">
                                <!-- Main Report Card -->
                                <div class="bg-white p-3 p-md-4 rounded-3 border print-area" style="max-width: 820px; width: 100%; margin: 0 auto; box-sizing: border-box;">
                        <!-- Official Letterhead (Kop Surat Resmi) -->
                        <div class="d-flex align-items-center justify-content-between border-bottom pb-2 mb-3">
                            <div class="d-flex align-items-center">
                                <div class="me-2 text-center d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                                    <img src="assets/images/logo_komdigi.png" alt="Logo Balmon" style="width: 100%; height: 100%; object-fit: contain;">
                                </div>
                                <div>
                                    <div class="text-uppercase fw-bold text-muted mb-0" style="font-size: 10.5px;">KEMENTERIAN KOMUNIKASI DAN DIGITAL REPUBLIK INDONESIA</div>
                                    <div class="fw-bold mb-0 text-dark" style="font-size: 11.5px;">DIREKTORAT JENDERAL INFRASTRUKTUR DIGITAL</div>
                                    <div class="text-primary fw-bold mb-0" style="font-size: 11.5px;">BALAI MONITOR SPEKTRUM FREKUENSI RADIO DAN INFRASTRUKTUR DIGITAL KELAS I SAMARINDA</div>
                                    <small class="text-muted" style="font-size: 9.5px;">Jl. Pemuda No. 01, Telp. (0541) 743123, Samarinda, Kalimantan Timur 75117</small>
                                </div>
                            </div>
                            <div class="text-end d-none d-sm-block">
                                <span class="badge badge-<?= $report['badge_color'] ?> light px-2 py-0.5 mb-0.5" style="font-size: 10.5px;"><?= htmlspecialchars($report['short_title']) ?></span>
                                <div class="font-monospace fw-bold text-dark" style="font-size: 12px;"><?= htmlspecialchars($report['report_code']) ?></div>
                            </div>
                        </div>

                        <!-- Title and Status Bar -->
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                            <div>
                                <h5 class="fw-bold text-dark mb-0.5" style="font-size: 13.5px;"><?= htmlspecialchars($report['title']) ?></h5>
                                <span class="text-muted" style="font-size: 11px;"><i class="fa fa-calendar-day me-1"></i> Tanggal Pengamatan: <strong><?= date('d F Y', strtotime($report['date_monitored'])) ?></strong></span>
                            </div>
                            <div>
                                <?php if ($report['status'] === 'verified'): ?>
                                    <span class="badge badge-success light px-2.5 py-1 status-badge" style="font-size: 11px;"><i class="fa fa-check-double text-success me-1"></i> Terverifikasi Sah (Katim & Kabalmon)</span>
                                <?php elseif ($report['status'] === 'verified_katim'): ?>
                                    <span class="badge badge-info light px-2.5 py-1 status-badge" style="font-size: 11px;"><i class="fa fa-user-check text-info me-1"></i> TTE Katim Selesai</span>
                                <?php elseif ($report['status'] === 'submitted'): ?>
                                    <span class="badge badge-warning light px-2.5 py-1 status-badge" style="font-size: 11px;"><i class="fa fa-clock text-warning me-1"></i> Menunggu Verifikasi & TTE Katim</span>
                                <?php elseif ($report['status'] === 'draft'): ?>
                                    <span class="badge badge-secondary light px-2.5 py-1 status-badge" style="font-size: 11px;"><i class="fa fa-file-pen text-secondary me-1"></i> Draft Laporan Pengukuran</span>
                                <?php elseif ($report['status'] === 'revision'): ?>
                                    <span class="badge badge-danger light px-2.5 py-1 status-badge" style="font-size: 11px;"><i class="fa fa-rotate-left text-danger me-1"></i> Perlu Revisi</span>
                                <?php else: ?>
                                    <span class="badge badge-secondary light px-2.5 py-1 status-badge" style="font-size: 11px;"><?= strtoupper($report['status']) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- General Information Grid -->
                        <div class="row g-2 mb-3">
                            <div class="col-sm-6">
                                <div class="p-2 px-2.5 bg-light rounded-2 border">
                                    <span class="text-muted d-block" style="font-size: 10px; margin-bottom: 2px;">Target / Nama Objek</span>
                                    <strong class="text-dark d-block" style="font-size: 12px;"><?= htmlspecialchars($report['target_name']) ?></strong>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="p-2 px-2.5 bg-light rounded-2 border">
                                    <span class="text-muted d-block" style="font-size: 10px; margin-bottom: 2px;">Frekuensi Kerja / Band</span>
                                    <strong class="text-primary d-block" style="font-size: 12px;"><?= htmlspecialchars($report['frequency'] ?: 'Multi-band') ?></strong>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="p-2 px-2.5 bg-light rounded-2 border">
                                    <span class="text-muted d-block" style="font-size: 10px; margin-bottom: 2px;">Lokasi Pemantauan / Alamat</span>
                                    <strong class="text-dark d-block" style="font-size: 12px;"><i class="fa fa-map-pin text-danger me-1"></i> <?= htmlspecialchars($report['location']) ?></strong>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="p-2 px-2.5 bg-light rounded-2 border">
                                    <span class="text-muted d-block" style="font-size: 10px; margin-bottom: 2px;">Koordinat GPS (WGS84)</span>
                                    <div class="d-flex align-items-center justify-content-between">
                                        <strong class="text-dark" style="font-size: 12px;"><?= htmlspecialchars($report['latitude']) ?>, <?= htmlspecialchars($report['longitude']) ?></strong>
                                        <a href="https://www.google.com/maps?q=<?= $report['latitude'] ?>,<?= $report['longitude'] ?>" target="_blank" class="badge badge-primary light py-0.5 px-1.5" style="font-size: 9.5px;">Buka Peta</a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <?php if ($report['category_id'] == 3 && (!empty($techData['station']) || !empty($techData['stations']) || !empty($techData['spt_data']))): 
                            $spt = $techData['spt_data'] ?? [];
                            $officers = $techData['officers'] ?? [];
                            $instruments = $techData['instruments'] ?? [];
                            $stationsList = $techData['stations'] ?? (!empty($techData['station']) ? [$techData['station']] : []);
                            if (empty($stationsList) && !empty($techData['station'])) {
                                $stationsList = [$techData['station']];
                            }
                        ?>
                            <!-- ============================================== -->
                            <!-- DETAIL KHUSUS STANDAR RADIO FM DITJEN KOMDIGI -->
                            <!-- ============================================== -->

                            <!-- SEKSI A: DATA SPT -->
                            <div class="mb-4 p-3 bg-light rounded-3 border">
                                <div class="d-flex align-items-center justify-content-between mb-2 pb-2 border-bottom">
                                    <h6 class="fw-bold mb-0 text-dark"><span class="badge bg-primary me-2">A</span> Data Surat Perintah Tugas (SPT)</h6>
                                    <span class="badge bg-primary bg-opacity-10 text-primary fs-11">Dasar Legalitas Pelaksanaan</span>
                                </div>
                                <div class="row g-2 fs-13">
                                    <div class="col-md-6"><strong>Nomor SPT:</strong> <span class="badge bg-white text-primary border border-primary border-opacity-25 fs-12 font-monospace"><?= htmlspecialchars($spt['spt_number'] ?? '-') ?></span></div>
                                    <div class="col-md-6"><strong>Tanggal SPT:</strong> <?= htmlspecialchars($spt['spt_date'] ?? '-') ?></div>
                                    <div class="col-md-6"><strong>Nama Kegiatan:</strong> <?= htmlspecialchars($spt['activity_name'] ?? 'Pengukuran Parameter Teknis Stasiun Radio Siaran FM') ?></div>
                                    <div class="col-md-6"><strong>Wilayah Tugas:</strong> <?= htmlspecialchars($spt['kab_kota'] ?? $report['location']) ?></div>
                                    <div class="col-md-6"><strong>Periode Pelaksanaan:</strong> <?= htmlspecialchars(($spt['start_date'] ?? '-') . ' s.d. ' . ($spt['end_date'] ?? '-')) ?></div>
                                    <div class="col-md-6">
                                        <strong>Jumlah Stasiun Terukur:</strong> 
                                        <span class="badge bg-primary text-white fs-12 px-2.5 py-0.5"><i class="fa fa-broadcast-tower me-1"></i> <?= count($stationsList) ?> Stasiun Radio</span>
                                    </div>
                                    <?php if (!empty($spt['spt_document'])): ?>
                                        <div class="col-12 mt-1">
                                            <strong>Dokumen SPT:</strong> 
                                            <a href="<?= htmlspecialchars($spt['spt_document']) ?>" target="_blank" class="badge bg-primary text-white"><i class="fa fa-file-pdf me-1"></i> Buka Dokumen SPT</a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- SEKSI B & C: TIM PETUGAS & ALAT UKUR -->
                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <div class="p-3 bg-light rounded-3 border h-100">
                                        <h6 class="fw-bold mb-2 pb-2 border-bottom text-dark"><span class="badge bg-info text-white me-2">B</span> Tim Petugas Pelaksana</h6>
                                        <ul class="list-unstyled mb-0 fs-12">
                                            <?php foreach ($officers as $off): ?>
                                                <?php if (!empty($off['name'])): ?>
                                                    <li class="mb-1"><i class="fa fa-user-check text-success me-1"></i> <strong><?= htmlspecialchars($off['role']) ?>:</strong> <?= htmlspecialchars($off['name']) ?></li>
                                                <?php endif; ?>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="p-3 bg-light rounded-3 border h-100">
                                        <h6 class="fw-bold mb-2 pb-2 border-bottom text-dark"><span class="badge bg-warning text-dark me-2">C</span> Peralatan Spektrum Kalibrasi</h6>
                                        <ul class="list-unstyled mb-0 fs-12">
                                            <?php foreach ($instruments as $inst): ?>
                                                <?php if (!empty($inst['name'])): ?>
                                                    <li class="mb-1"><i class="fa fa-wrench text-warning me-1"></i> <strong><?= htmlspecialchars($inst['type']) ?>:</strong> <?= htmlspecialchars($inst['name']) ?></li>
                                                <?php endif; ?>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                </div>
                            </div>

                            <!-- RINGKASAN STASIUN TERUKUR DALAM SPT -->
                            <div class="mb-4 p-3 bg-light rounded-3 border">
                                <div class="d-flex align-items-center justify-content-between mb-2 pb-2 border-bottom">
                                    <h6 class="fw-bold mb-0 text-dark"><i class="fa fa-list-check text-primary me-2"></i> Ringkasan Hasil Ukur Seluruh Stasiun (<?= count($stationsList) ?> Stasiun)</h6>
                                    <span class="badge bg-success bg-opacity-10 text-success fs-11">SPT No: <?= htmlspecialchars($spt['spt_number'] ?? '-') ?></span>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-bordered table-sm table-hover bg-white mb-0 align-middle" style="font-size: 11.5px;">
                                        <thead class="table-light text-center">
                                            <tr>
                                                <th style="width: 32px;">No</th>
                                                <th>Nama Penyelenggara / Stasiun</th>
                                                <th>Frekuensi (MHz)</th>
                                                <th>Offset (kHz)</th>
                                                <th>Level (dBm)</th>
                                                <th>Deviasi (kHz)</th>
                                                <th>Status Kepatuhan</th>
                                                <th style="width: 75px;">Detail</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($stationsList as $sIdx => $stItem): 
                                                $pName = $stItem['penyelenggara'] ?? ($stItem['client_name'] ?? ($stItem['station_name'] ?? '-'));
                                                $fVal = str_replace(['MHz', 'mhz', ' '], '', $stItem['measured_frequency'] ?? ($stItem['isr_frequency'] ?? '-'));
                                                $comp = $stItem['compliance_status'] ?? 'Hasil Pengukuran Sesuai Ketentuan Teknis';
                                                $isSesuai = (stripos($comp, 'sesuai') !== false);
                                            ?>
                                            <tr>
                                                <td class="text-center fw-bold"><?= ($sIdx + 1) ?></td>
                                                <td>
                                                    <strong class="text-dark"><?= htmlspecialchars($pName) ?></strong>
                                                    <?php if (!empty($stItem['station_name']) && strcasecmp(trim($pName), trim($stItem['station_name'])) !== 0): ?>
                                                        <span class="text-muted d-block" style="font-size: 10px;"><?= htmlspecialchars($stItem['station_name']) ?></span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-center font-monospace fw-bold text-primary"><?= htmlspecialchars($fVal) ?></td>
                                                <td class="text-center font-monospace"><?= htmlspecialchars($stItem['offset_khz'] ?? '0') ?></td>
                                                <td class="text-center font-monospace"><?= htmlspecialchars($stItem['received_level'] ?? '-') ?></td>
                                                <td class="text-center font-monospace"><?= htmlspecialchars($stItem['frequency_deviation'] ?? '-') ?></td>
                                                <td class="text-center">
                                                    <span class="badge <?= $isSesuai ? 'bg-success' : 'bg-warning text-dark' ?> px-2 py-0.5" style="font-size: 9.5px;"><?= htmlspecialchars($comp) ?></span>
                                                </td>
                                                <td class="text-center">
                                                    <button type="button" class="btn btn-outline-primary btn-xs rounded-pill px-2 py-0.5" onclick="selectStationTab(<?= $sIdx ?>)" style="font-size: 10px;">
                                                        <i class="fa fa-eye me-1"></i> Buka
                                                    </button>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- NAVIGASI TAB DETAIL PER STASIUN -->
                            <div class="mb-3 d-print-none">
                                <div class="fw-bold fs-12 text-muted mb-1.5"><i class="fa fa-sliders me-1 text-primary"></i> Pilih Stasiun untuk Memeriksa Detail Teknis &amp; Foto Lampiran Spektrum:</div>
                                <ul class="nav nav-pills gap-1 p-1 bg-light rounded-pill border" id="pillsStationTabs" role="tablist" style="overflow-x: auto; flex-wrap: nowrap;">
                                    <?php foreach ($stationsList as $sIdx => $stItem): 
                                        $pShort = $stItem['penyelenggara'] ?? ($stItem['client_name'] ?? ($stItem['station_name'] ?? 'Stn ' . ($sIdx + 1)));
                                        if (strlen($pShort) > 28) $pShort = substr($pShort, 0, 26) . '..';
                                        $fShort = str_replace(['MHz', 'mhz', ' '], '', $stItem['measured_frequency'] ?? '-');
                                    ?>
                                        <li class="nav-item" role="presentation">
                                            <button class="nav-link rounded-pill btn-xs py-1 px-2.5 <?= $sIdx === 0 ? 'active' : '' ?>" id="tab-stn-<?= $sIdx ?>" data-bs-toggle="pill" data-bs-target="#content-stn-<?= $sIdx ?>" type="button" role="tab" style="font-size: 11px; white-space: nowrap;">
                                                <span class="badge bg-white text-dark rounded-circle me-1" style="width: 16px; height: 16px; display: inline-flex; align-items: center; justify-content: center; font-size: 9px;"><?= ($sIdx + 1) ?></span>
                                                <?= htmlspecialchars($pShort) ?> (<?= htmlspecialchars($fShort) ?>)
                                            </button>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>

                            <div class="tab-content" id="pillsStationTabContent">
                                <?php foreach ($stationsList as $sIdx => $st): 
                                    $files = $st['files'] ?? [];
                                ?>
                                <div class="tab-pane fade <?= $sIdx === 0 ? 'show active' : '' ?> station-tab-pane" id="content-stn-<?= $sIdx ?>" role="tabpanel">
                                    <div class="alert alert-primary bg-primary bg-opacity-10 text-primary py-2 px-3 rounded-2 mb-3 d-flex align-items-center justify-content-between border border-primary border-opacity-25">
                                        <div>
                                            <strong>Stasiun #<?= ($sIdx + 1) ?> dari <?= count($stationsList) ?>:</strong> 
                                            <?= htmlspecialchars($st['penyelenggara'] ?? ($st['client_name'] ?? '-')) ?> 
                                            <span class="badge bg-primary text-white ms-1"><?= htmlspecialchars($st['measured_frequency'] ?? '-') ?> MHz</span>
                                        </div>
                                        <span class="badge bg-white text-primary border font-monospace"><?= htmlspecialchars($st['isr_number'] ?? '-') ?></span>
                                    </div>

                                    <!-- SEKSI D & E: IDENTITAS STASIUN & ISR -->
                                    <div class="p-3 bg-light rounded-3 border mb-4">
                                        <div class="row g-3 fs-13">
                                            <div class="col-md-6">
                                                <h6 class="fw-bold mb-2 pb-2 border-bottom text-dark"><span class="badge bg-success me-2">D</span> Identitas Pemegang Izin</h6>
                                                <div><strong>Nama Client:</strong> <?= htmlspecialchars($st['client_name'] ?? ($st['penyelenggara'] ?? $report['target_name'])) ?></div>
                                                <div><strong>Nama Stasiun / Callsign:</strong> <?= htmlspecialchars($st['station_name'] ?? '-') ?></div>
                                                <div><strong>Pimpinan / PIC:</strong> <?= htmlspecialchars($st['pic_name'] ?? '-') ?></div>
                                                <div><strong>Email / Telp:</strong> <?= htmlspecialchars(($st['email'] ?? '-') . ' / ' . ($st['phone'] ?? '-')) ?></div>
                                            </div>
                                            <div class="col-md-6">
                                                <h6 class="fw-bold mb-2 pb-2 border-bottom text-dark"><span class="badge bg-success me-2">E</span> Data ISR SIMS</h6>
                                                <div><strong>Nomor ISR:</strong> <?= htmlspecialchars($st['isr_number'] ?? '-') ?></div>
                                                <div><strong>Masa Laku ISR:</strong> <?= htmlspecialchars($st['isr_expiry'] ?? '-') ?></div>
                                                <div><strong>Frekuensi Penetapan:</strong> <span class="badge bg-primary text-white fs-12"><?= htmlspecialchars($st['isr_frequency'] ?? '-') ?> MHz</span></div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- SEKSI F: LOKASI PEMANCAR, STUDIO & TITIK UKUR -->
                                    <div class="p-3 bg-light rounded-3 border mb-4 fs-13">
                                        <h6 class="fw-bold mb-2 pb-2 border-bottom text-dark"><span class="badge bg-primary me-2">F</span> Lokasi Pemancar, Studio &amp; Titik Ukur</h6>
                                        <div class="row g-2">
                                            <div class="col-md-4">
                                                <div class="p-2 border rounded bg-white">
                                                    <strong>1. Lokasi Pemancar:</strong>
                                                    <div class="fs-12 text-muted"><?= htmlspecialchars($st['tx_address'] ?? '-') ?></div>
                                                    <div class="fs-11 text-primary">Ketinggian: <?= htmlspecialchars($st['tx_altitude'] ?? '-') ?> MDPL</div>
                                                    <div class="fs-11 font-monospace"><?= htmlspecialchars(($st['tx_lat'] ?? '-') . ', ' . ($st['tx_lng'] ?? '-')) ?></div>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="p-2 border rounded bg-white">
                                                    <strong>2. Lokasi Studio:</strong>
                                                    <div class="fs-12 text-muted"><?= htmlspecialchars($st['studio_address'] ?? '-') ?></div>
                                                    <div class="fs-11 font-monospace"><?= htmlspecialchars(($st['studio_lat'] ?? '-') . ', ' . ($st['studio_lng'] ?? '-')) ?></div>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="p-2 border rounded bg-white">
                                                    <strong>3. Titik Ukur Lapangan:</strong>
                                                    <div class="fs-12 text-muted"><?= htmlspecialchars($st['measure_pos_desc'] ?? '-') ?></div>
                                                    <div class="fs-11 font-monospace"><?= htmlspecialchars(($st['measure_lat'] ?? '-') . ', ' . ($st['measure_lng'] ?? '-')) ?></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- SEKSI G: SPESIFIKASI PERANGKAT & ANTENA -->
                                    <div class="p-3 bg-light rounded-3 border mb-4 fs-13">
                                        <h6 class="fw-bold mb-2 pb-2 border-bottom text-dark"><span class="badge bg-primary me-2">G</span> Spesifikasi Perangkat Pemancar, Antena &amp; STL</h6>
                                        <div class="row g-2">
                                            <div class="col-md-6">
                                                <div><strong>Jenis &amp; Merk Pemancar:</strong> <?= htmlspecialchars(($st['tx_type'] ?? '-') . ' - ' . ($st['tx_brand'] ?? '-') . ' (' . ($st['tx_model'] ?? '-') . ')') ?></div>
                                                <div><strong>Antena:</strong> <?= htmlspecialchars(($st['antenna_type'] ?? '-') . ' ' . ($st['antenna_brand'] ?? '-') . ', ' . ($st['bayCount'] ?? $st['bay_count'] ?? '-') . ' Bay') ?></div>
                                                <div><strong>Tinggi Tower &amp; Gain:</strong> <?= htmlspecialchars(($st['tower_height'] ?? '-') . ' m | Gain: ' . ($st['antenna_gain'] ?? '-') . ' dBd/dBi | Pol: ' . ($st['polarization'] ?? '-')) ?></div>
                                            </div>
                                            <div class="col-md-6">
                                                <div><strong>Kabel Coaxial:</strong> <?= htmlspecialchars(($st['coaxial_brand'] ?? '-') . ' (' . ($st['coaxial_length'] ?? '-') . ' m, Loss: ' . ($st['estimated_loss'] ?? '-') . ' dB)') ?></div>
                                                <div><strong>Perangkat STL:</strong> <?= htmlspecialchars(($st['stl_brand'] ?? '-') . ' | Frekuensi: ' . ($st['stl_frequency'] ?? '-') . ' MHz/GHz') ?></div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- SEKSI H: PARAMETER HASIL PENGUKURAN SPEKTRUM -->
                                    <h5 class="fw-bold mb-3 border-bottom pb-2 text-primary">
                                        <span class="badge bg-primary me-2">H</span> Parameter Teknis &amp; Hasil Pengukuran Spektrum
                                    </h5>
                                    <div class="table-responsive mb-4">
                                        <table class="table table-bordered table-striped align-middle">
                                            <thead class="bg-light fs-12 text-uppercase">
                                                <tr>
                                                    <th style="width: 45%;">Parameter / Item Pengujian</th>
                                                    <th style="width: 55%;">Hasil Pengukuran / Evaluasi Teknis</th>
                                                </tr>
                                            </thead>
                                            <tbody class="fs-13">
                                                <tr>
                                                    <td class="fw-semibold bg-light bg-opacity-50">Frekuensi Terukur (Center Frequency)</td>
                                                    <td class="fw-bold text-success fs-14"><?= htmlspecialchars($st['measured_frequency'] ?? '-') ?> MHz</td>
                                                </tr>
                                                <tr>
                                                    <td class="fw-semibold bg-light bg-opacity-50">Pergeseran / Carrier Offset (kHz)</td>
                                                    <td class="fw-bold font-monospace"><?= htmlspecialchars($st['offset_khz'] ?? '-') ?></td>
                                                </tr>
                                                <tr>
                                                    <td class="fw-semibold bg-light bg-opacity-50">Deviasi Frekuensi Maksimum (Standar: ≤ 75 kHz)</td>
                                                    <td class="fw-bold">
                                                        <?= htmlspecialchars($st['frequency_deviation'] ?? '-') ?> kHz
                                                        <?php if ((float)($st['frequency_deviation'] ?? 0) > 75): ?>
                                                            <span class="badge bg-danger text-white ms-2">Melebihi Batas 75 kHz</span>
                                                        <?php else: ?>
                                                            <span class="badge bg-success text-white ms-2">Normal</span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td class="fw-semibold bg-light bg-opacity-50">Bandwidth Terukur (Occupied Bandwidth / OBW)</td>
                                                    <td class="fw-bold"><?= htmlspecialchars($st['bandwidth'] ?? '-') ?></td>
                                                </tr>
                                                <tr>
                                                    <td class="fw-semibold bg-light bg-opacity-50">Level Penerimaan &amp; Kuat Medan (Field Strength)</td>
                                                    <td class="fw-bold"><?= htmlspecialchars($st['received_level'] ?? '-') ?> dBm | <?= htmlspecialchars($st['field_strength'] ?? '-') ?> dBµV/m</td>
                                                </tr>
                                                <tr>
                                                    <td class="fw-semibold bg-light bg-opacity-50">Daya Pemancar &amp; ERP Terhitung</td>
                                                    <td class="fw-bold"><?= htmlspecialchars($st['tx_power_watt'] ?? '-') ?> Watt | ERP: <?= htmlspecialchars($st['erp_calculated'] ?? '-') ?></td>
                                                </tr>
                                                <tr>
                                                    <td class="fw-semibold bg-light bg-opacity-50">Emisi Harmonisa (Harmonic Attenuation)</td>
                                                    <td class="fw-bold font-monospace">
                                                        <?php
                                                            $fmtH1 = $st['harmonic_1'] ?? '-';
                                                            if ($fmtH1 !== '-' && stripos($fmtH1, 'dBc') === false) $fmtH1 .= ' dBc';
                                                            $fmtH2 = $st['harmonic_2'] ?? '-';
                                                            if ($fmtH2 !== '-' && stripos($fmtH2, 'dBc') === false) $fmtH2 .= ' dBc';
                                                            $fmtH3 = $st['harmonic_3'] ?? '-';
                                                            if ($fmtH3 !== '-' && stripos($fmtH3, 'dBc') === false) $fmtH3 .= ' dBc';
                                                        ?>
                                                        H1 (2fo): <?= htmlspecialchars($fmtH1) ?> | 
                                                        H2 (3fo): <?= htmlspecialchars($fmtH2) ?> | 
                                                        H3 (4fo): <?= htmlspecialchars($fmtH3) ?>
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>

                                    <!-- SEKSI I: LAMPIRAN CAPTURE SPEKTRUM & FOTO DOKUMENTASI (12 ITEM) -->
                                    <h5 class="fw-bold mb-3 border-bottom pb-2 text-primary">
                                        <span class="badge bg-primary me-2">I</span> Lampiran Capture Spektrum &amp; Foto Dokumentasi
                                    </h5>
                                    <div class="row g-3 mb-4">
                                        <?php 
                                        $docLabels = [
                                            'capture_freq_center'   => 'Capture Frekuensi Center',
                                            'capture_deviation'     => 'Capture Deviasi Frekuensi',
                                            'capture_bandwidth'     => 'Capture Bandwidth (OBW)',
                                            'capture_spurious'      => 'Capture Level / Spurious',
                                            'capture_field_strength'=> 'Capture Kuat Medan (Field Strength)',
                                            'capture_harmonic'      => 'Capture Harmonisa',
                                            'foto_transmitter'      => 'Foto Transmitter / Rak Pemancar',
                                            'foto_antena'           => 'Foto Antena & Menara Tower',
                                            'foto_feeder'           => 'Foto Feeder / Kabel Koaksial',
                                            'foto_gps_tx'           => 'Foto GPS Titik Koordinat Pemancar',
                                            'foto_gps_studio'       => 'Foto GPS Titik Koordinat Studio',
                                            'foto_stl'              => 'Foto Perangkat Link STL'
                                        ];
                                        foreach ($docLabels as $docKey => $docTitle): 
                                            $hasFile = !empty($files[$docKey]);
                                            $filePath = $hasFile ? $files[$docKey] : '';
                                        ?>
                                            <div class="col-md-4 col-sm-6">
                                                <div class="card h-100 border rounded-3 p-2 text-center bg-light">
                                                    <div class="fs-12 fw-bold text-dark mb-2 text-truncate" title="<?= htmlspecialchars($docTitle) ?>"><?= htmlspecialchars($docTitle) ?></div>
                                                    <?php if ($hasFile): ?>
                                                        <?php $isImg = in_array(strtolower(pathinfo($filePath, PATHINFO_EXTENSION)), ['jpg','jpeg','png','webp','gif']); ?>
                                                        <?php if ($isImg): ?>
                                                            <a href="<?= htmlspecialchars($filePath) ?>" target="_blank">
                                                                <img src="<?= htmlspecialchars($filePath) ?>" alt="<?= htmlspecialchars($docTitle) ?>" class="img-fluid rounded border mb-2" style="max-height: 120px; object-fit: cover; width: 100%;">
                                                            </a>
                                                        <?php else: ?>
                                                            <div class="py-4"><i class="fa fa-file-pdf fs-36 text-danger"></i></div>
                                                        <?php endif; ?>
                                                        <a href="<?= htmlspecialchars($filePath) ?>" target="_blank" class="btn btn-outline-primary btn-xs rounded-pill">
                                                            <i class="fa fa-eye me-1"></i> Buka File
                                                        </a>
                                                    <?php else: ?>
                                                        <div class="py-3 text-muted">
                                                            <i class="fa fa-image fs-28 opacity-25 d-block mb-1"></i>
                                                            <span class="fs-11">Tidak ada file diunggah</span>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>

                                    <!-- SEKSI J: KESIMPULAN STATUS KEPATUHAN & CATATAN -->
                                    <div class="p-4 bg-light rounded-3 border border-2 border-success border-opacity-30 mb-4">
                                        <h6 class="fw-bold mb-2 pb-2 border-bottom text-success"><span class="badge bg-success me-2">J</span> Kesimpulan Kepatuhan &amp; Rekomendasi</h6>
                                        <div class="mb-2">
                                            <strong>Status Kepatuhan ISR:</strong> 
                                            <span class="badge bg-success text-white fs-12 px-3 py-1"><?= htmlspecialchars($st['compliance_status'] ?? $report['status']) ?></span>
                                        </div>
                                        <div>
                                            <strong>Catatan Teknis / Rekomendasi Petugas:</strong>
                                            <p class="fs-13 text-muted mb-0 mt-1"><?= nl2br(htmlspecialchars($st['notes'] ?? 'Tidak ada catatan khusus.')) ?></p>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>

                        <?php else: ?>
                            <?php if (!empty($techData['spt_data'])): 
                                $sptGen = $techData['spt_data'];
                            ?>
                                <div class="mb-4 p-3 bg-light rounded-3 border">
                                    <div class="d-flex align-items-center justify-content-between mb-2 pb-2 border-bottom">
                                        <h6 class="fw-bold mb-0 text-dark"><i class="fa fa-file-contract text-primary me-2"></i> Data Surat Perintah Tugas (SPT)</h6>
                                        <span class="badge bg-primary bg-opacity-10 text-primary fs-11">Dasar Legalitas Pelaksanaan</span>
                                    </div>
                                    <div class="row g-2 fs-13">
                                        <div class="col-md-6"><strong>Nomor SPT:</strong> <span class="badge bg-light text-primary border border-primary border-opacity-25 fs-12 font-monospace"><?= htmlspecialchars($sptGen['spt_number'] ?? '-') ?></span></div>
                                        <div class="col-md-6"><strong>Tanggal SPT:</strong> <?= htmlspecialchars($sptGen['spt_date'] ?? '-') ?></div>
                                        <div class="col-md-6"><strong>Nama Kegiatan:</strong> <?= htmlspecialchars($sptGen['activity_name'] ?? $report['title']) ?></div>
                                        <div class="col-md-6"><strong>Wilayah Penugasan:</strong> <?= htmlspecialchars($sptGen['kab_kota'] ?? $report['location']) ?></div>
                                        <?php if (!empty($sptGen['start_date'])): ?>
                                            <div class="col-md-6"><strong>Periode Pelaksanaan:</strong> <?= htmlspecialchars(($sptGen['start_date'] ?? '-') . ' s.d. ' . ($sptGen['end_date'] ?? '-')) ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <!-- Technical Parameter Specific Table (Default Fallback) -->
                            <h5 class="fw-bold mb-3 border-bottom pb-2 text-primary">
                                <i class="fa-solid <?= $report['category_icon'] ?> me-2"></i> Parameter Teknis & Hasil Pengukuran
                            </h5>
                            <div class="table-responsive mb-4">
                                <table class="table table-bordered table-striped align-middle">
                                    <thead class="bg-light fs-12 text-uppercase">
                                        <tr>
                                            <th style="width: 40%;">Parameter / Item Pengujian</th>
                                            <th style="width: 60%;">Hasil Pengukuran / Status Teknis</th>
                                        </tr>
                                    </thead>
                                    <tbody class="fs-13">
                                        <?php if (!empty($techFields)): ?>
                                            <?php foreach ($techFields as $tf): 
                                                $val = $techData[$tf['name']] ?? '-';
                                            ?>
                                                <tr>
                                                    <td class="fw-semibold text-muted bg-light bg-opacity-50"><?= htmlspecialchars($tf['label']) ?></td>
                                                    <td class="fw-bold text-dark"><?= nl2br(htmlspecialchars($val)) ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="2" class="text-center text-muted">Tidak ada data teknis spesifik.</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>

                        <!-- Verification & Approval Signatures (3 Pihak Resmi Balmon) -->
                        <div class="mt-4 pt-4 border-top">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <h6 class="fw-bold text-dark text-uppercase fs-12 mb-0">
                                    <i class="fa fa-signature text-primary me-2"></i> Pengesahan & Tanda Tangan Digital Resmi
                                </h6>
                                <span class="badge bg-light text-muted border fs-10 font-monospace">
                                    BALMON SAMARINDA &bull; KOMDIGI
                                </span>
                            </div>
                            
                            <div class="row g-3">
                                <!-- 1. Petugas Pelaksana Monitoring -->
                                <div class="col-md-4">
                                    <div class="card border rounded-3 p-3 text-center h-100 bg-light bg-opacity-40 shadow-none mb-0">
                                        <div class="d-flex align-items-center justify-content-between border-bottom pb-2 mb-2">
                                            <span class="fs-10 text-muted fw-bold text-uppercase">Pelaksana Lapangan</span>
                                            <span class="badge bg-secondary bg-opacity-15 text-dark fs-9 rounded-pill">Petugas</span>
                                        </div>
                                        <div class="py-1">
                                            <img src="<?= htmlspecialchars($report['officer_avatar'] ?: 'assets/images/avatar/1.jpg') ?>" class="rounded-circle mb-2 border p-1" width="50" height="50" alt="">
                                        </div>
                                        <span class="text-muted fs-11 d-block">Disusun & Diukur oleh:</span>
                                        <strong class="d-block fs-13 text-dark text-truncate" title="<?= htmlspecialchars($report['officer_name']) ?>">
                                            <?= htmlspecialchars($report['officer_name']) ?>
                                        </strong>
                                        <span class="fs-11 text-muted d-block font-monospace">NIP. <?= htmlspecialchars($report['officer_nip']) ?></span>
                                        <div class="mt-2 pt-2 border-top">
                                            <small class="text-muted fs-10 d-block"><?= htmlspecialchars($report['officer_jabatan'] ?: 'Pelaksana Teknis Monitoring') ?></small>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- 2. Ketua Tim Kerja (Katim) -->
                                <div class="col-md-4">
                                    <?= renderDigitalSignatureCard($report['katim_signature'], 'katim', !empty($report['katim_verified_at'])) ?>
                                </div>
                                
                                <!-- 3. Kepala Balai (Kabalmon) -->
                                <div class="col-md-4">
                                    <?= renderDigitalSignatureCard($report['kabalmon_signature'], 'kabalmon', !empty($report['kabalmon_verified_at'])) ?>
                                </div>
                            </div>
                        </div>

                        <!-- Catatan Verifikasi Katim / Kabalmon jika ada -->
                        <?php if (!empty($report['katim_notes']) || !empty($report['kabalmon_notes']) || !empty($report['verification_notes'])): ?>
                            <div class="mt-4 p-3 bg-light rounded-3 border-start border-4 border-info">
                                <h6 class="fw-bold mb-2 text-dark fs-12"><i class="fa fa-comments me-1 text-info"></i> Lembar Catatan Verifikasi:</h6>
                                <?php if (!empty($report['katim_notes'])): ?>
                                    <div class="mb-2">
                                        <span class="badge bg-success bg-opacity-15 text-success fs-10 fw-bold me-1">Katim</span>
                                        <span class="fs-12 text-dark"><?= nl2br(htmlspecialchars($report['katim_notes'])) ?></span>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($report['kabalmon_notes'])): ?>
                                    <div class="mb-2">
                                        <span class="badge bg-primary bg-opacity-15 text-primary fs-10 fw-bold me-1">Kabalmon</span>
                                        <span class="fs-12 text-dark"><?= nl2br(htmlspecialchars($report['kabalmon_notes'])) ?></span>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($report['verification_notes']) && $report['verification_notes'] !== $report['katim_notes'] && $report['verification_notes'] !== $report['kabalmon_notes']): ?>
                                    <div>
                                        <span class="badge bg-warning bg-opacity-15 text-dark fs-10 fw-bold me-1">Catatan Umum</span>
                                        <span class="fs-12 text-muted"><?= nl2br(htmlspecialchars($report['verification_notes'])) ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="page-break d-none d-print-block" id="pbDetailRaw"></div>

                <!-- 5. DOKUMEN: BERITA ACARA PEMERIKSAAN STASIUN RADIO (BAP) -->
                <div id="docViewBap" class="doc-view-item doc-collapse-card mb-2.5" style="display: none;">
                    <div class="card border-0 shadow-sm overflow-hidden" style="border-radius: 10px; border: 1px solid #fef3c7 !important;">
                        <div class="card-header bg-white py-1.5 px-3 border-bottom d-flex align-items-center justify-content-between doc-collapse-header d-print-none" data-bs-toggle="collapse" data-bs-target="#collapseBap" aria-expanded="true" aria-controls="collapseBap">
                            <div class="d-flex align-items-center gap-2">
                                <span class="collapse-icon text-muted">
                                    <i class="fa fa-chevron-down fs-11"></i>
                                </span>
                                <div class="rounded-circle bg-warning bg-opacity-15 text-dark d-flex align-items-center justify-content-center" style="width: 24px; height: 24px;">
                                    <i class="fa fa-clipboard-check" style="font-size: 11px;"></i>
                                </div>
                                <div>
                                    <div class="d-flex align-items-center gap-1.5 flex-wrap">
                                        <h6 class="fw-bold mb-0 text-dark" style="font-size: 11.5px;">Dokumen 5: Berita Acara Pemeriksaan Stasiun Radio (BAP)</h6>
                                        <span class="badge bg-warning text-dark px-1.5 py-0.5" style="font-size: 8.5px;">BAP Resmi Stasiun</span>
                                    </div>
                                    <span class="text-muted" style="font-size: 9.5px;">Identitas stasiun, temuan &amp; tanda tangan para pihak</span>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-1.5">
                                <?php if ($isTvd || $isMwl): ?>
                                    <a href="<?= $isTvd ? 'print_tvd_bundle.php' : 'print_mwl_bundle.php' ?>?id=<?= $report['id'] ?>&doc=bap" target="_blank" class="btn btn-outline-warning btn-xs rounded-pill px-2 py-0.5 text-dark fw-semibold" style="font-size: 10.5px;">
                                        <i class="fa fa-print me-1"></i> Cetak Lembar Ini
                                    </a>
                                <?php else: ?>
                                    <button type="button" class="btn btn-outline-warning btn-xs rounded-pill px-2 py-0.5 text-dark fw-semibold" onclick="event.stopPropagation(); printSingleDoc('bap')" style="font-size: 10.5px;">
                                        <i class="fa fa-print me-1"></i> Cetak Lembar Ini
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="collapse show" id="collapseBap">
                            <div class="card-body p-0">
                                <?= $isTvd ? renderTvdBapHtml($tvdOfficialCtx) : renderBeritaAcaraPemeriksaanHtml($report) ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($isPenertiban): ?>
                <?php if ($isApt): ?>
                <!-- DOKUMEN PENERTIBAN APT: BERITA ACARA PEMERIKSAAN APT -->
                <div id="docViewBaPeriksaApt" class="doc-view-item doc-collapse-card mb-2.5" style="display: block;">
                    <div class="card border-0 shadow-sm overflow-hidden" style="border-radius: 10px; border: 1px solid #bfdbfe !important;">
                        <div class="card-header bg-white py-1.5 px-3 border-bottom d-flex align-items-center justify-content-between doc-collapse-header d-print-none" data-bs-toggle="collapse" data-bs-target="#collapseBaPeriksaApt">
                            <div class="d-flex align-items-center gap-2">
                                <span class="collapse-icon text-muted"><i class="fa fa-chevron-down fs-11"></i></span>
                                <div class="rounded-circle bg-primary bg-opacity-15 text-primary d-flex align-items-center justify-content-center" style="width: 24px; height: 24px;">
                                    <i class="fa fa-clipboard-check" style="font-size: 11px;"></i>
                                </div>
                                <div>
                                    <div class="d-flex align-items-center gap-1.5 flex-wrap">
                                        <h6 class="fw-bold mb-0 text-dark" style="font-size: 11.5px;">Dokumen 1: Berita Acara Pemeriksaan APT</h6>
                                        <span class="badge bg-primary text-white px-1.5 py-0.5" style="font-size: 8.5px;">Format Resmi Ditjen SDPPI</span>
                                    </div>
                                    <span class="text-muted" style="font-size: 9.5px;">Pemeriksaan alat &amp; perangkat telekomunikasi (Bersertifikat vs Non-Sertifikat)</span>
                                </div>
                            </div>
                            <button type="button" class="btn btn-outline-primary btn-xs rounded-pill px-2 py-0.5" onclick="event.stopPropagation(); printSingleDoc('ba_periksa_apt')" style="font-size: 10.5px;">
                                <i class="fa fa-print me-1"></i> Cetak Lembar Ini
                            </button>
                        </div>
                        <div class="collapse show" id="collapseBaPeriksaApt">
                            <div class="card-body p-0">
                                <?= renderBaPemeriksaanAptHtml($report) ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- 6. DOKUMEN PENERTIBAN: SURAT UNDANGAN KLARIFIKASI -->
                <div id="docViewUndangan" class="doc-view-item doc-collapse-card mb-2.5" style="display: <?= $isApt ? 'none' : 'block' ?>;">
                    <div class="card border-0 shadow-sm overflow-hidden" style="border-radius: 10px; border: 1px solid #c7d2fe !important;">
                        <div class="card-header bg-white py-1.5 px-3 border-bottom d-flex align-items-center justify-content-between doc-collapse-header d-print-none" data-bs-toggle="collapse" data-bs-target="#collapseUndangan">
                            <div class="d-flex align-items-center gap-2">
                                <span class="collapse-icon text-muted"><i class="fa fa-chevron-down fs-11"></i></span>
                                <div class="rounded-circle bg-info bg-opacity-15 text-info d-flex align-items-center justify-content-center" style="width: 24px; height: 24px;">
                                    <i class="fa fa-envelope" style="font-size: 11px;"></i>
                                </div>
                                <div>
                                    <div class="d-flex align-items-center gap-1.5 flex-wrap">
                                        <h6 class="fw-bold mb-0 text-dark" style="font-size: 11.5px;">Dokumen 1: Surat Undangan Klarifikasi</h6>
                                        <span class="badge bg-info text-white px-1.5 py-0.5" style="font-size: 8.5px;">Resmi Panggilan</span>
                                    </div>
                                    <span class="text-muted" style="font-size: 9.5px;">Surat pemanggilan resmi klarifikasi PPNS Balmon</span>
                                </div>
                            </div>
                            <button type="button" class="btn btn-outline-info btn-xs rounded-pill px-2 py-0.5" onclick="event.stopPropagation(); printSingleDoc('undangan')" style="font-size: 10.5px;">
                                <i class="fa fa-print me-1"></i> Cetak Lembar Ini
                            </button>
                        </div>
                        <div class="collapse show" id="collapseUndangan">
                            <div class="card-body p-0">
                                <?= renderSuratUndanganKlarifikasiHtml($report) ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 7. DOKUMEN PENERTIBAN: SURAT TEGURAN RESMI (ttd Kabalmon) -->
                <div id="docViewTeguran" class="doc-view-item doc-collapse-card mb-2.5" style="display: none;">
                    <div class="card border-0 shadow-sm overflow-hidden" style="border-radius: 10px; border: 1px solid #fecaca !important;">
                        <div class="card-header bg-white py-1.5 px-3 border-bottom d-flex align-items-center justify-content-between doc-collapse-header d-print-none" data-bs-toggle="collapse" data-bs-target="#collapseTeguran">
                            <div class="d-flex align-items-center gap-2">
                                <span class="collapse-icon text-muted"><i class="fa fa-chevron-down fs-11"></i></span>
                                <div class="rounded-circle bg-danger bg-opacity-15 text-danger d-flex align-items-center justify-content-center" style="width: 24px; height: 24px;">
                                    <i class="fa fa-file-contract" style="font-size: 11px;"></i>
                                </div>
                                <div>
                                    <div class="d-flex align-items-center gap-1.5 flex-wrap">
                                        <h6 class="fw-bold mb-0 text-dark" style="font-size: 11.5px;">Dokumen 2: Surat Teguran Resmi (ttd Kabalmon)</h6>
                                        <span class="badge bg-danger text-white px-1.5 py-0.5" style="font-size: 8.5px;">TTE Kabalmon Sah</span>
                                    </div>
                                    <span class="text-muted" style="font-size: 9.5px;">Sanksi administratif resmi Ditjen SDPPI / Komdigi</span>
                                </div>
                            </div>
                            <button type="button" class="btn btn-outline-danger btn-xs rounded-pill px-2 py-0.5" onclick="event.stopPropagation(); printSingleDoc('teguran')" style="font-size: 10.5px;">
                                <i class="fa fa-print me-1"></i> Cetak Lembar Ini
                            </button>
                        </div>
                        <div class="collapse show" id="collapseTeguran">
                            <div class="card-body p-0">
                                <?= renderSuratTeguranHtml($report) ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 8. DOKUMEN PENERTIBAN: BA PENGHENTIAN -->
                <div id="docViewBaHenti" class="doc-view-item doc-collapse-card mb-2.5" style="display: none;">
                    <div class="card border-0 shadow-sm overflow-hidden" style="border-radius: 10px; border: 1px solid #fef3c7 !important;">
                        <div class="card-header bg-white py-1.5 px-3 border-bottom d-flex align-items-center justify-content-between doc-collapse-header d-print-none" data-bs-toggle="collapse" data-bs-target="#collapseBaHenti">
                            <div class="d-flex align-items-center gap-2">
                                <span class="collapse-icon text-muted"><i class="fa fa-chevron-down fs-11"></i></span>
                                <div class="rounded-circle bg-warning bg-opacity-15 text-dark d-flex align-items-center justify-content-center" style="width: 24px; height: 24px;">
                                    <i class="fa fa-ban" style="font-size: 11px;"></i>
                                </div>
                                <div>
                                    <div class="d-flex align-items-center gap-1.5 flex-wrap">
                                        <h6 class="fw-bold mb-0 text-dark" style="font-size: 11.5px;">Dokumen 3: Berita Acara Penghentian</h6>
                                        <span class="badge bg-warning text-dark px-1.5 py-0.5" style="font-size: 8.5px;">Penghentian Operasional</span>
                                    </div>
                                    <span class="text-muted" style="font-size: 9.5px;">Penghentian pancaran / penggunaan perangkat oleh pelanggar</span>
                                </div>
                            </div>
                            <button type="button" class="btn btn-outline-warning btn-xs rounded-pill px-2 py-0.5 text-dark" onclick="event.stopPropagation(); printSingleDoc('ba_henti')" style="font-size: 10.5px;">
                                <i class="fa fa-print me-1"></i> Cetak Lembar Ini
                            </button>
                        </div>
                        <div class="collapse show" id="collapseBaHenti">
                            <div class="card-body p-0">
                                <?= renderBaPenghentianHtml($report) ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 9. DOKUMEN PENERTIBAN: BA PENYEGELAN -->
                <div id="docViewBaSegel" class="doc-view-item doc-collapse-card mb-2.5" style="display: none;">
                    <div class="card border-0 shadow-sm overflow-hidden" style="border-radius: 10px; border: 1px solid #e2e8f0 !important;">
                        <div class="card-header bg-white py-1.5 px-3 border-bottom d-flex align-items-center justify-content-between doc-collapse-header d-print-none" data-bs-toggle="collapse" data-bs-target="#collapseBaSegel">
                            <div class="d-flex align-items-center gap-2">
                                <span class="collapse-icon text-muted"><i class="fa fa-chevron-down fs-11"></i></span>
                                <div class="rounded-circle bg-dark bg-opacity-10 text-dark d-flex align-items-center justify-content-center" style="width: 24px; height: 24px;">
                                    <i class="fa fa-lock" style="font-size: 11px;"></i>
                                </div>
                                <div>
                                    <div class="d-flex align-items-center gap-1.5 flex-wrap">
                                        <h6 class="fw-bold mb-0 text-dark" style="font-size: 11.5px;">Dokumen 4: Berita Acara Penyegelan Perangkat</h6>
                                        <span class="badge bg-dark text-white px-1.5 py-0.5" style="font-size: 8.5px;">Tindakan Pengamanan</span>
                                    </div>
                                    <span class="text-muted" style="font-size: 9.5px;">Penyegelan barang bukti dan perangkat pemancar</span>
                                </div>
                            </div>
                            <button type="button" class="btn btn-outline-dark btn-xs rounded-pill px-2 py-0.5" onclick="event.stopPropagation(); printSingleDoc('ba_segel')" style="font-size: 10.5px;">
                                <i class="fa fa-print me-1"></i> Cetak Lembar Ini
                            </button>
                        </div>
                        <div class="collapse show" id="collapseBaSegel">
                            <div class="card-body p-0">
                                <?= renderBaPenyegelanHtml($report) ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 10. DOKUMEN PENERTIBAN: BA KESANGGUPAN PEMENUHAN UU -->
                <div id="docViewBaSanggup" class="doc-view-item doc-collapse-card mb-2.5" style="display: none;">
                    <div class="card border-0 shadow-sm overflow-hidden" style="border-radius: 10px; border: 1px solid #dbeafe !important;">
                        <div class="card-header bg-white py-1.5 px-3 border-bottom d-flex align-items-center justify-content-between doc-collapse-header d-print-none" data-bs-toggle="collapse" data-bs-target="#collapseBaSanggup">
                            <div class="d-flex align-items-center gap-2">
                                <span class="collapse-icon text-muted"><i class="fa fa-chevron-down fs-11"></i></span>
                                <div class="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center" style="width: 24px; height: 24px;">
                                    <i class="fa fa-file-signature" style="font-size: 11px;"></i>
                                </div>
                                <div>
                                    <div class="d-flex align-items-center gap-1.5 flex-wrap">
                                        <h6 class="fw-bold mb-0 text-dark" style="font-size: 11.5px;">Dokumen 5: BA Klarifikasi Kesanggupan Pemenuhan UU</h6>
                                        <span class="badge bg-primary text-white px-1.5 py-0.5" style="font-size: 8.5px;">Pakta Kesanggupan</span>
                                    </div>
                                    <span class="text-muted" style="font-size: 9.5px;">Pernyataan tidak mengulangi dan komitmen perizinan</span>
                                </div>
                            </div>
                            <button type="button" class="btn btn-outline-primary btn-xs rounded-pill px-2 py-0.5" onclick="event.stopPropagation(); printSingleDoc('ba_sanggup')" style="font-size: 10.5px;">
                                <i class="fa fa-print me-1"></i> Cetak Lembar Ini
                            </button>
                        </div>
                        <div class="collapse show" id="collapseBaSanggup">
                            <div class="card-body p-0">
                                <?= renderBaKesanggupanUuHtml($report) ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 11. DOKUMEN PENERTIBAN: BA SERAH TERIMA -->
                <div id="docViewBaSerah" class="doc-view-item doc-collapse-card mb-2.5" style="display: none;">
                    <div class="card border-0 shadow-sm overflow-hidden" style="border-radius: 10px; border: 1px solid #dcfce7 !important;">
                        <div class="card-header bg-white py-1.5 px-3 border-bottom d-flex align-items-center justify-content-between doc-collapse-header d-print-none" data-bs-toggle="collapse" data-bs-target="#collapseBaSerah">
                            <div class="d-flex align-items-center gap-2">
                                <span class="collapse-icon text-muted"><i class="fa fa-chevron-down fs-11"></i></span>
                                <div class="rounded-circle bg-success bg-opacity-10 text-success d-flex align-items-center justify-content-center" style="width: 24px; height: 24px;">
                                    <i class="fa fa-handshake" style="font-size: 11px;"></i>
                                </div>
                                <div>
                                    <div class="d-flex align-items-center gap-1.5 flex-wrap">
                                        <h6 class="fw-bold mb-0 text-dark" style="font-size: 11.5px;">Dokumen 6: Berita Acara Serah Terima</h6>
                                        <span class="badge bg-success text-white px-1.5 py-0.5" style="font-size: 8.5px;">Penyerahan Perangkat</span>
                                    </div>
                                    <span class="text-muted" style="font-size: 9.5px;">Serah terima titipan perangkat &amp; kuasa pemusnahan 30 hari</span>
                                </div>
                            </div>
                            <button type="button" class="btn btn-outline-success btn-xs rounded-pill px-2 py-0.5" onclick="event.stopPropagation(); printSingleDoc('ba_serah')" style="font-size: 10.5px;">
                                <i class="fa fa-print me-1"></i> Cetak Lembar Ini
                            </button>
                        </div>
                        <div class="collapse show" id="collapseBaSerah">
                            <div class="card-body p-0">
                                <?= renderBaSerahTerimaHtml($report) ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>

        <!-- Actions Side Column -->
        <div class="col-xl-3 col-lg-4 sidebar-actions-col" id="docSidebarCol" style="align-self: flex-start !important;">
            <!-- Status Alur Nota Dinas & Approval Box -->
            <div class="card border-0 shadow-sm mb-3 status-alur-card" style="border-radius: 16px; background: #ffffff; border: 1px solid #e2e8f0; height: auto !important; min-height: 0 !important;">
                <div class="card-header border-0 pb-1 pt-3 px-3 bg-transparent">
                    <h6 class="fw-bold mb-0 fs-13 text-dark"><i class="fa fa-sitemap text-primary me-1"></i> Status Alur Nota Dinas</h6>
                </div>
                <div class="card-body p-3 fs-12" style="height: auto !important; flex: unset !important;">
                    <div class="alur-timeline">
                        <!-- Step 1 -->
                        <div class="d-flex align-items-start alur-step-item <?= $report['status'] !== 'draft' ? 'is-done' : '' ?>">
                            <?php if ($report['status'] !== 'draft'): ?>
                                <div class="rounded-circle bg-success text-white p-1 me-2 d-flex align-items-center justify-content-center flex-shrink-0 shadow-xs" style="width: 22px; height: 22px; z-index: 2;">
                                    <i class="fa fa-check fs-10"></i>
                                </div>
                                <div class="ps-1">
                                    <strong class="d-block text-dark fs-12" style="line-height: 1.3;">1. Submit Laporan Petugas</strong>
                                    <span class="text-muted fs-11">Diinput oleh <?= htmlspecialchars($makerUser['name']) ?></span>
                                </div>
                            <?php else: ?>
                                <div class="rounded-circle bg-warning text-dark p-1 me-2 d-flex align-items-center justify-content-center flex-shrink-0 shadow-xs" style="width: 22px; height: 22px; z-index: 2;">
                                    <i class="fa fa-file-pen fs-10"></i>
                                </div>
                                <div class="ps-1">
                                    <strong class="d-block text-warning fs-12" style="line-height: 1.3;">1. Draft Laporan Petugas</strong>
                                    <span class="text-muted fs-11">Disiapkan oleh <?= htmlspecialchars($makerUser['name']) ?> (belum disubmit)</span>
                                </div>
                            <?php endif; ?>
                        </div>
                        <!-- Step 2 -->
                        <div class="d-flex align-items-start alur-step-item <?= (!empty($report['katim_verified_at']) || $ndKatimData) ? 'is-done' : '' ?>">
                            <?php if (!empty($report['katim_verified_at']) || $ndKatimData): ?>
                                <div class="rounded-circle bg-success text-white p-1 me-2 d-flex align-items-center justify-content-center flex-shrink-0 shadow-xs" style="width: 22px; height: 22px; z-index: 2;">
                                    <i class="fa fa-check fs-10"></i>
                                </div>
                                <div class="ps-1">
                                    <strong class="d-block text-success fs-12" style="line-height: 1.3;">2. Nota Dinas Katim (Terbit)</strong>
                                    <span class="text-muted fs-11">Disetujui &amp; TTE Katim <?= htmlspecialchars($report['katim_name'] ?: $designatedKatim['name']) ?></span>
                                    <div><a href="javascript:void(0)" onclick="switchDocView('nota_katim')" class="badge bg-success bg-opacity-15 text-success d-inline-block mt-1">Lihat Lembar Nota Dinas</a></div>
                                </div>
                            <?php else: ?>
                                <div class="rounded-circle bg-warning text-dark p-1 me-2 d-flex align-items-center justify-content-center flex-shrink-0 shadow-xs" style="width: 22px; height: 22px; z-index: 2;">
                                    <i class="fa fa-clock fs-10"></i>
                                </div>
                                <div class="ps-1">
                                    <strong class="d-block text-warning fs-12" style="line-height: 1.3;">2. Menunggu Approval Katim</strong>
                                    <span class="text-muted fs-11">Kewenangan: <?= htmlspecialchars($designatedKatim['name']) ?> (<?= $designatedKatim['type_label'] ?>)</span>
                                </div>
                            <?php endif; ?>
                        </div>
                        <!-- Step 3 -->
                        <div class="d-flex align-items-start alur-step-item <?= (!empty($report['kabalmon_verified_at']) || $ndKabalmonData) ? 'is-done' : '' ?>">
                            <?php if (!empty($report['kabalmon_verified_at']) || $ndKabalmonData): ?>
                                <div class="rounded-circle bg-success text-white p-1 me-2 d-flex align-items-center justify-content-center flex-shrink-0 shadow-xs" style="width: 22px; height: 22px; z-index: 2;">
                                    <i class="fa fa-check fs-10"></i>
                                </div>
                                <div class="ps-1">
                                    <strong class="d-block text-success fs-12" style="line-height: 1.3;">3. Lembar Disposisi Kabalmon (Terbit)</strong>
                                    <span class="text-muted fs-11">Disahkan &amp; TTE Kabalmon <?= htmlspecialchars($report['kabalmon_name'] ?: $kabalmonUser['name']) ?></span>
                                    <div><a href="javascript:void(0)" onclick="switchDocView('disposisi')" class="badge bg-primary bg-opacity-15 text-primary d-inline-block mt-1">Lihat Lembar Disposisi</a></div>
                                </div>
                            <?php else: ?>
                                <div class="rounded-circle bg-secondary text-white p-1 me-2 d-flex align-items-center justify-content-center flex-shrink-0 shadow-xs" style="width: 22px; height: 22px; z-index: 2;">
                                    <i class="fa fa-lock fs-10"></i>
                                </div>
                                <div class="ps-1">
                                    <strong class="d-block text-muted fs-12" style="line-height: 1.3;">3. Lembar Disposisi Kabalmon</strong>
                                    <span class="text-muted fs-11">Disahkan oleh <?= htmlspecialchars($kabalmonUser['name']) ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Verification Panel (Tiered Katim -> Kabalmon) -->
            <?php if (in_array($report['status'], ['draft', 'revision'], true)):
                $isRevStatus = ($report['status'] === 'revision');
            ?>
                <!-- Draft / Revisi & Kelengkapan Berkas Submit Card -->
                <div class="card border-0 shadow-sm mb-3" style="border-radius: 18px; border-left: 5px solid <?= $isRevStatus ? '#dc2626' : ($isSfrBundleComplete ? '#10b981' : '#f59e0b') ?> !important;">
                    <div class="card-header border-0 pb-0 d-flex align-items-center justify-content-between">
                        <h6 class="fw-bold mb-0 <?= $isRevStatus ? 'text-danger' : ($isSfrBundleComplete ? 'text-success' : 'text-warning') ?>">
                            <i class="fa <?= $isRevStatus ? 'fa-rotate-left' : 'fa-clipboard-check' ?> me-1"></i>
                            <?= $isRevStatus ? 'Perlu Revisi &amp; Submit Ulang' : 'Kelengkapan &amp; Submit' ?>
                        </h6>
                        <?php if ($isSfr): ?>
                            <span class="badge <?= $isSfrBundleComplete ? 'bg-success' : 'bg-warning text-dark' ?> rounded-pill" style="font-size: 9.5px;"><?= $isSfrBundleComplete ? count($sfrBundleChecks) . '/' . count($sfrBundleChecks) . ' Lengkap' : 'Belum Lengkap' ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="card-body p-3">
                        <?php if ($isRevStatus && !empty($report['verification_notes'])): ?>
                            <div class="alert alert-danger py-2 px-2.5 mb-2.5 fs-11">
                                <strong class="d-block mb-0.5"><i class="fa fa-comment-dots me-1"></i> Catatan Revisi:</strong>
                                <?= nl2br(htmlspecialchars($report['verification_notes'])) ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($isSfr && !empty($sfrBundleChecks)): ?>
                            <div class="mb-2.5 p-2 rounded-3 bg-light border fs-11">
                                <?php foreach ($sfrBundleChecks as $chk): ?>
                                    <div class="d-flex align-items-center justify-content-between py-0.5">
                                        <span class="text-dark"><?= htmlspecialchars($chk['label']) ?></span>
                                        <?php if ($chk['ok']): ?>
                                            <span class="text-success fw-bold"><i class="fa fa-circle-check"></i></span>
                                        <?php else: ?>
                                            <span class="text-danger fw-bold"><i class="fa fa-circle-xmark"></i></span>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <?php if (!$isInSpt): ?>
                            <div class="alert alert-secondary py-1.5 px-2 mb-0 fs-11">
                                <i class="fa fa-lock me-1"></i> Hanya petugas yang tercantum pada <strong>Surat Tugas (SPT)</strong> yang dapat melakukan submit laporan ini.
                            </div>
                        <?php elseif (!$isSfr || $isSfrBundleComplete): ?>
                            <div class="form-check mb-2.5">
                                <input class="form-check-input" type="checkbox" id="chkConfirmComplete" onchange="document.getElementById('btnSubmitDraftMain').disabled = !this.checked;">
                                <label class="form-check-label fs-11 text-dark" for="chkConfirmComplete">
                                    <?= $isRevStatus ? 'Perbaikan telah dilakukan dan seluruh berkas sudah benar.' : 'Seluruh berkas sudah diperiksa, lengkap, dan benar.' ?>
                                </label>
                            </div>
                            <button type="button" id="btnSubmitDraftMain" class="btn <?= $isRevStatus ? 'btn-danger' : 'btn-success' ?> btn-sm w-100 fw-bold shadow-sm" onclick="submitDraftFromDetail()" disabled>
                                <i class="fa fa-paper-plane me-1"></i> <?= $isRevStatus ? 'Submit Ulang Laporan' : 'Submit Laporan' ?>
                            </button>
                        <?php else: ?>
                            <div class="alert alert-warning py-1.5 px-2 mb-0 fs-11">
                                <i class="fa fa-triangle-exclamation me-1"></i> Lengkapi seluruh berkas bertanda silang di atas terlebih dahulu sebelum submit.
                            </div>
                        <?php endif; ?>

                        <?php if ($report['category_id'] == 3): ?>
                            <a href="monitoring_radio_fm.php" class="btn btn-outline-secondary btn-xs w-100 mt-2">
                                <i class="fa fa-arrow-left me-1"></i> Buka Pengukuran Radio FM
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

            <?php elseif ($report['status'] === 'verified'): ?>
                <!-- Card Status Verified Penuh -->
                <div class="card border-0 shadow-sm mb-3" style="border-radius: 18px; border-left: 5px solid #10b981 !important; background: #f0fdf4;">
                    <div class="card-header border-0 pb-0 bg-transparent">
                        <h6 class="fw-bold mb-0 text-success"><i class="fa fa-circle-check me-1"></i> Dokumen Sah &amp; Terverifikasi</h6>
                    </div>
                    <div class="card-body p-3 fs-12">
                        <p class="text-muted mb-2">
                            Laporan ini telah disetujui bertahap oleh Katim dan disahkan secara resmi oleh Kepala Balai.
                        </p>
                        <div class="p-2 rounded-2 bg-white border mb-2">
                            <div class="fw-bold text-dark fs-11"><i class="fa fa-user-check text-success me-1"></i> Katim: <?= htmlspecialchars($report['katim_name'] ?: $designatedKatim['name']) ?></div>
                            <small class="text-muted"><?= !empty($report['katim_verified_at']) ? date('d/m/Y H:i', strtotime($report['katim_verified_at'])) . ' WITA' : 'TTE Sah' ?></small>
                        </div>
                        <div class="p-2 rounded-2 bg-white border mb-3">
                            <div class="fw-bold text-dark fs-11"><i class="fa fa-stamp text-primary me-1"></i> Kabalmon: <?= htmlspecialchars($report['kabalmon_name'] ?: $kabalmonUser['name']) ?></div>
                            <small class="text-muted"><?= !empty($report['kabalmon_verified_at']) ? date('d/m/Y H:i', strtotime($report['kabalmon_verified_at'])) . ' WITA' : 'Disahkan' ?></small>
                        </div>
                        <?php if ($isSfr || $isTvd || $isMwl || $isUnivMon): ?>
                        <a href="<?= $isSfr ? 'print_sfr_bundle.php' : ($isTvd ? 'print_tvd_bundle.php' : ($isMwl ? 'print_mwl_bundle.php' : 'print_report_bundle.php')) ?>?id=<?= $report['id'] ?>&doc=all" target="_blank" class="btn btn-success btn-sm w-100 fw-bold shadow-sm">
                            <i class="fa fa-print me-1"></i> Cetak Semua Berkas Sah
                        </a>
                        <?php else: ?>
                        <button type="button" class="btn btn-success btn-sm w-100 fw-bold shadow-sm" onclick="printSingleDoc('bundled')">
                            <i class="fa fa-print me-1"></i> Cetak Semua Berkas Sah
                        </button>
                        <?php endif; ?>
                    </div>
                </div>

            <?php elseif ($report['status'] === 'submitted'): ?>
                <!-- STATUS SUBMITTED: TAHAP 1 - VERIFIKASI KATIM (KHUSUS KATIM BERWENANG DI TAB NODIN KATIM) -->
                <?php if ($isDesignatedKatim): ?>
                    <!-- Form Verifikasi Katim Berwenang -->
                    <div id="panelVerifyKatim" class="card border-0 shadow-sm mb-3" style="border-radius: 18px; border-left: 5px solid #10b981 !important;<?= $isSfr ? ' display: none;' : '' ?>">
                        <div class="card-header border-0 pb-0 d-flex justify-content-between align-items-center">
                            <h6 class="fw-bold mb-0 text-dark"><i class="fa fa-signature text-success me-1"></i> Verifikasi Tahap 1: Katim</h6>
                            <span class="badge bg-success bg-opacity-10 text-success fs-10">TTE Katim</span>
                        </div>
                        <div class="card-body p-3">
                            <div class="p-2 mb-3 bg-light rounded-3 border">
                                <span class="fs-10 text-muted d-block fw-bold text-uppercase">Pejabat Verifikator (Katim):</span>
                                <strong class="fs-12 text-dark d-block"><?= htmlspecialchars($designatedKatim['name']) ?></strong>
                                <span class="fs-11 text-muted d-block"><?= htmlspecialchars($designatedKatim['jabatan']) ?></span>
                                <span class="badge bg-info bg-opacity-10 text-info fs-10 mt-1"><?= htmlspecialchars($designatedKatim['type_label']) ?> &bull; <?= htmlspecialchars($designatedKatim['tim_kerja']) ?></span>
                            </div>

                            <form onsubmit="submitPanelVerification(event)">
                                <input type="hidden" id="panelRoleType" value="katim">

                                <!-- Decision -->
                                <div class="mb-2">
                                    <label class="form-label fs-11 fw-bold text-muted mb-1">Keputusan Katim:</label>
                                    <select id="panelStatus" class="form-select form-select-sm fs-12">
                                        <option value="verified" selected>&#9989; Setujui &amp; Terbitkan Nota Dinas Katim</option>
                                        <option value="revision">&#128260; Kembalikan ke Petugas (Perlu Revisi)</option>
                                        <option value="rejected">&#10060; Tolak Laporan</option>
                                    </select>
                                </div>

                                <!-- Passphrase -->
                                <div class="mb-2">
                                    <label class="form-label fs-11 fw-bold text-muted mb-1">Passphrase TTE (Simulasi BSrE):</label>
                                    <input type="password" id="panelPassphrase" class="form-control form-control-sm font-monospace fs-12" value="Balmon@2026" placeholder="Masukkan Passphrase">
                                </div>

                                <!-- Notes -->
                                <div class="mb-3">
                                    <label class="form-label fs-11 fw-bold text-muted mb-1">Catatan / Evaluasi Teknis:</label>
                                    <textarea id="panelNotes" class="form-control form-control-sm fs-12" rows="2" placeholder="Catatan telaah teknis spektrum..."><?= htmlspecialchars($report['katim_notes'] ?? ($report['verification_notes'] ?? '')) ?></textarea>
                                </div>

                                <button type="submit" id="btnSubmitPanelVerify" class="btn btn-success btn-sm w-100 fw-bold shadow-sm">
                                    <i class="fa fa-file-signature me-1"></i> Setujui &amp; Teruskan ke Kabalmon
                                </button>
                            </form>
                        </div>
                    </div>

                <?php elseif ($isOtherKatim): ?>
                    <!-- Peringatan: Katim Lain Membuka Berkas -->
                    <div class="card border-0 shadow-sm mb-3" style="border-radius: 18px; border-left: 5px solid #f59e0b !important; background: #fffbeb;">
                        <div class="card-header border-0 pb-0 bg-transparent">
                            <h6 class="fw-bold mb-0 text-warning"><i class="fa fa-triangle-exclamation me-1"></i> Kewenangan Verifikasi Katim</h6>
                        </div>
                        <div class="card-body p-3 fs-12">
                            <p class="text-dark mb-2">
                                Kegiatan monitoring <strong><?= htmlspecialchars($report['category_name']) ?></strong> berada di bawah kewenangan verifikasi <strong><?= htmlspecialchars($designatedKatim['name']) ?></strong> (<?= htmlspecialchars($designatedKatim['type_label']) ?> &bull; <?= htmlspecialchars($designatedKatim['tim_kerja']) ?>).
                            </p>
                            <div class="p-2 rounded-2 bg-white border text-muted">
                                <small class="d-block"><i class="fa fa-info-circle text-warning me-1"></i> Akun Anda saat ini: <strong><?= htmlspecialchars($currentUser['name']) ?></strong>. Verifikasi hanya dapat dilakukan oleh Katim yang berwenang.</small>
                            </div>
                        </div>
                    </div>

                <?php elseif ($isKabalmon): ?>
                    <!-- Info untuk Kabalmon: Menunggu Katim -->
                    <div class="card border-0 shadow-sm mb-3" style="border-radius: 18px; border-left: 5px solid #0284c7 !important; background: #f0f9ff;">
                        <div class="card-header border-0 pb-0 bg-transparent">
                            <h6 class="fw-bold mb-0 text-primary"><i class="fa fa-hourglass-half me-1"></i> Menunggu Telaah Katim</h6>
                        </div>
                        <div class="card-body p-3 fs-12">
                            <p class="text-dark mb-2">
                                Laporan ini saat ini sedang dalam proses telaah teknis dan penerbitan <strong>Nota Dinas</strong> oleh Ketua Tim:
                            </p>
                            <div class="p-2 rounded-2 bg-white border mb-2">
                                <strong class="d-block text-dark"><?= htmlspecialchars($designatedKatim['name']) ?></strong>
                                <small class="text-muted d-block"><?= htmlspecialchars($designatedKatim['jabatan']) ?></small>
                            </div>
                            <small class="text-muted d-block">
                                Setelah Katim menandatangani Nota Dinas, berkas akan otomatis diteruskan kepada Anda untuk penandatanganan <strong>Lembar Disposisi Kepala Balai</strong>.
                            </small>
                        </div>
                    </div>

                <?php else: ?>
                    <!-- Info untuk Petugas Biasa -->
                    <div class="card border-0 shadow-sm mb-3" style="border-radius: 18px; border-left: 5px solid #64748b !important;">
                        <div class="card-header border-0 pb-0">
                            <h6 class="fw-bold mb-0 text-muted"><i class="fa fa-clock me-1"></i> Status Verifikasi</h6>
                        </div>
                        <div class="card-body p-3 fs-12">
                            <p class="text-muted mb-0">
                                Laporan sedang menunggu verifikasi dan penandatanganan Nota Dinas oleh Ketua Tim (<strong><?= htmlspecialchars($designatedKatim['name']) ?></strong>).
                            </p>
                        </div>
                    </div>
                <?php endif; ?>

            <?php elseif ($report['status'] === 'verified_katim'): ?>
                <!-- STATUS VERIFIED_KATIM: TAHAP 2 - PENGESAHAN KABALMON (KHUSUS KABALMON DI TAB NODIN KABALMON / DISPOSISI) -->
                <?php if ($isKabalmon): ?>
                    <!-- Form Pengesahan Kabalmon (Pak Edi) -->
                    <div id="panelVerifyKabalmon" class="card border-0 shadow-sm mb-3" style="border-radius: 18px; border-left: 5px solid #003C8C !important;">
                        <div class="card-header border-0 pb-0 d-flex justify-content-between align-items-center">
                            <h6 class="fw-bold mb-0 text-dark"><i class="fa fa-stamp text-primary me-1"></i> Pengesahan Akhir: Kabalmon</h6>
                            <span class="badge bg-primary bg-opacity-10 text-primary fs-10">TTE Kabalmon</span>
                        </div>
                        <div class="card-body p-3">
                            <div class="p-2 mb-2 bg-success bg-opacity-10 rounded-3 border border-success border-opacity-25 fs-11">
                                <i class="fa fa-check-circle text-success me-1"></i> <strong>Nota Dinas Katim telah Terbit</strong> oleh <?= htmlspecialchars($report['katim_name'] ?: $designatedKatim['name']) ?> (<?= !empty($report['katim_verified_at']) ? date('d/m/Y H:i', strtotime($report['katim_verified_at'])) : '-' ?>).
                            </div>

                            <div class="p-2 mb-3 bg-light rounded-3 border">
                                <span class="fs-10 text-muted d-block fw-bold text-uppercase">Pejabat Pengesah (Kabalmon):</span>
                                <strong class="fs-12 text-dark d-block"><?= htmlspecialchars($kabalmonUser['name']) ?></strong>
                                <span class="fs-11 text-muted d-block"><?= htmlspecialchars($kabalmonUser['jabatan']) ?></span>
                            </div>

                            <form onsubmit="submitPanelVerification(event)">
                                <input type="hidden" id="panelRoleType" value="kabalmon">

                                <!-- Decision -->
                                <div class="mb-2">
                                    <label class="form-label fs-11 fw-bold text-muted mb-1">Keputusan Kepala Balai:</label>
                                    <select id="panelStatus" class="form-select form-select-sm fs-12">
                                        <option value="verified" selected>&#9989; Sahkan &amp; Terbitkan Lembar Disposisi (Sah Penuh)</option>
                                        <option value="revision">&#128260; Kembalikan Laporan (Instruksi Revisi Pimpinan)</option>
                                        <option value="rejected">&#10060; Tolak Laporan</option>
                                    </select>
                                </div>

                                <!-- Passphrase -->
                                <div class="mb-2">
                                    <label class="form-label fs-11 fw-bold text-muted mb-1">Passphrase TTE (Simulasi BSrE):</label>
                                    <input type="password" id="panelPassphrase" class="form-control form-control-sm font-monospace fs-12" value="Balmon@2026" placeholder="Masukkan Passphrase">
                                </div>

                                <!-- Notes -->
                                <div class="mb-3">
                                    <label class="form-label fs-11 fw-bold text-muted mb-1">Catatan Disposisi / Petunjuk Pimpinan:</label>
                                    <textarea id="panelNotes" class="form-control form-control-sm fs-12" rows="2" placeholder="Tuliskan arahan disposisi tindak lanjut..."><?= htmlspecialchars($report['kabalmon_notes'] ?? '') ?></textarea>
                                </div>

                                <button type="submit" id="btnSubmitPanelVerify" class="btn btn-primary btn-sm w-100 fw-bold shadow-sm">
                                    <i class="fa fa-stamp me-1"></i> Sahkan &amp; Terbitkan Disposisi
                                </button>
                            </form>
                        </div>
                    </div>

                <?php else: ?>
                    <!-- Info untuk Katim atau Petugas Lain -->
                    <div class="card border-0 shadow-sm mb-3" style="border-radius: 18px; border-left: 5px solid #0284c7 !important; background: #f0f9ff;">
                        <div class="card-header border-0 pb-0 bg-transparent">
                            <h6 class="fw-bold mb-0 text-primary"><i class="fa fa-circle-check text-success me-1"></i> Nota Dinas Katim Selesai</h6>
                        </div>
                        <div class="card-body p-3 fs-12">
                            <p class="text-dark mb-2">
                                Nota Dinas Katim telah berhasil diterbitkan oleh <strong><?= htmlspecialchars($report['katim_name'] ?: $designatedKatim['name']) ?></strong>.
                            </p>
                            <div class="p-2 rounded-2 bg-white border text-muted">
                                <small class="d-block"><i class="fa fa-stamp text-primary me-1"></i> Saat ini menunggu pengesahan &amp; tanda tangan digital Lembar Disposisi oleh <strong>Kepala Balai (Pak Edi Mulyono)</strong>.</small>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

            <?php elseif ($report['status'] === 'revision'): ?>
                <!-- REVISION CARD -->
                <div class="card border-0 shadow-sm mb-3" style="border-radius: 18px; border-left: 5px solid #ef4444 !important; background: #fef2f2;">
                    <div class="card-header border-0 pb-0 bg-transparent">
                        <h6 class="fw-bold mb-0 text-danger"><i class="fa fa-rotate-left me-1"></i> Perlu Revisi Teknis</h6>
                    </div>
                    <div class="card-body p-3 fs-12">
                        <p class="text-dark mb-2">
                            Laporan ini dikembalikan untuk perbaikan data teknis.
                        </p>
                        <?php if (!empty($report['katim_notes']) || !empty($report['verification_notes'])): ?>
                            <div class="p-2 rounded-2 bg-white border border-danger border-opacity-25 mb-2">
                                <strong class="text-danger d-block fs-11">Catatan Koreksi:</strong>
                                <span class="text-dark fs-12"><?= nl2br(htmlspecialchars($report['katim_notes'] ?: $report['verification_notes'])) ?></span>
                            </div>
                        <?php endif; ?>
                        <?php if ($isInSpt): ?>
                            <button type="button" class="btn btn-warning btn-sm w-100 fw-bold shadow-sm" onclick="submitDraftFromDetail()">
                                <i class="fa fa-paper-plane me-1"></i> Submit Ulang Setelah Revisi
                            </button>
                        <?php else: ?>
                            <div class="p-2 rounded-2 bg-white border text-muted fs-11">
                                <i class="fa fa-lock me-1"></i> Hanya petugas yang tercantum pada <strong>Surat Tugas (SPT)</strong> yang dapat mensubmit ulang laporan ini.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            <?php endif; ?>

            <!-- Officer Info Card (Petugas Pembuat = Petugas yang sedang login) -->
            <div class="card border-0 shadow-sm" style="border-radius: 18px; height: auto !important; min-height: 0 !important;">
                <div class="card-header border-0 pb-0">
                    <h6 class="fw-bold mb-0">Petugas Pembuat</h6>
                </div>
                <div class="card-body p-3 text-center" style="height: auto !important; flex: unset !important;">
                    <img src="<?= htmlspecialchars($makerUser['avatar']) ?>" class="rounded-circle mb-2" width="60" height="60" alt="" style="object-fit: cover;">
                    <h6 class="fw-bold mb-0"><?= htmlspecialchars($makerUser['name']) ?></h6>
                    <?php if (!empty($makerUser['jabatan'])): ?>
                        <span class="fs-12 text-muted d-block"><?= htmlspecialchars($makerUser['jabatan']) ?></span>
                    <?php endif; ?>
                    <?php if (!empty($makerUser['nip'])): ?>
                        <small class="badge badge-primary light mt-1">NIP: <?= htmlspecialchars($makerUser['nip']) ?></small>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<style>
.doc-view-item {
    transition: all 0.2s ease-in-out;
}
.page-break {
    page-break-after: always;
    break-after: page;
}
@media print {
    body.printing-single .page-break {
        display: none !important;
        page-break-after: auto !important;
        break-after: auto !important;
        height: 0 !important;
    }
    body.printing-single .sfr-sheet,
    body.printing-single .sfr-sheet-a4,
    body.printing-single .sfr-sheet-nodin-kbm {
        height: auto !important;
        min-height: 0 !important;
        max-height: none !important;
        width: 100% !important;
        max-width: 210mm !important;
        page-break-after: auto !important;
        break-after: auto !important;
    }
    body.printing-single .sfr-sheet-nodin-kbm {
        padding: 16mm 18mm 10mm 18mm !important;
    }
}
</style>

<script>
const isPenertibanReport = <?= $isPenertiban ? 'true' : 'false' ?>;
const isAptReport = <?= $isApt ? 'true' : 'false' ?>;
const isSfrReport = <?= $isSfr ? 'true' : 'false' ?>;
const isTvdReport = <?= $isTvd ? 'true' : 'false' ?>;
const isMwlReport = <?= $isMwl ? 'true' : 'false' ?>;
const isUnivReport = <?= $isUnivMon ? 'true' : 'false' ?>;
let currentDocViewMode = isAptReport ? 'ba_periksa_apt' : (isPenertibanReport ? 'undangan' : ((isSfrReport || isTvdReport || isMwlReport || isUnivReport) ? 'disposisi' : 'report'));

function switchDocView(mode) {
    currentDocViewMode = mode;
    const views = ['disposisi', 'nota_kabalmon', 'nota_katim', 'report', 'lampiran', 'lampiran_gambar', 'spt', 'bap', 'detail', 'bundled', 'ba_periksa_apt', 'undangan', 'teguran', 'ba_henti', 'ba_segel', 'ba_sanggup', 'ba_serah'];
    views.forEach(v => {
        const btn = document.getElementById('btnView_' + v);
        if (btn) {
            if (v === mode) {
                btn.classList.add('active', (isPenertibanReport && v !== 'detail' && v !== 'bundled') ? 'btn-danger' : 'btn-primary', 'text-white');
                btn.classList.remove('btn-light', 'text-dark');
            } else {
                btn.classList.remove('active', 'btn-primary', 'btn-danger', 'text-white');
                btn.classList.add('btn-light', 'text-dark');
            }
        }
    });

    const secDisposisi = document.getElementById('docViewDisposisi');
    const secNotaKabalmon = document.getElementById('docViewNotaKabalmon');
    const secNotaKatim = document.getElementById('docViewNotaKatim');
    const secReportBook = document.getElementById('docViewReportBook');
    const secLampiranSfr = document.getElementById('docViewLampiranSfr');
    const secLampiranGambarTvd = document.getElementById('docViewLampiranGambarTvd');
    const secSptSfr = document.getElementById('docViewSptSfr');
    const secDetailRaw = document.getElementById('docViewDetailRaw');
    const secBap = document.getElementById('docViewBap');

    // Penertiban elements
    const secBaPeriksaApt = document.getElementById('docViewBaPeriksaApt');
    const secUndangan = document.getElementById('docViewUndangan');
    const secTeguran = document.getElementById('docViewTeguran');
    const secBaHenti = document.getElementById('docViewBaHenti');
    const secBaSegel = document.getElementById('docViewBaSegel');
    const secBaSanggup = document.getElementById('docViewBaSanggup');
    const secBaSerah = document.getElementById('docViewBaSerah');

    const sfrContainer = document.getElementById('sfrDocsContainer');
    const sfrBundleHdr = document.getElementById('sfrBundleTopHeader');
    if (sfrContainer && isSfrReport) {
        if (mode === 'bundled') {
            sfrContainer.classList.add('sfr-bundled-mode');
            if (sfrBundleHdr) sfrBundleHdr.style.display = 'flex';
        } else {
            sfrContainer.classList.remove('sfr-bundled-mode');
            if (sfrBundleHdr) sfrBundleHdr.style.display = 'none';
        }
    }

    // Panel Verifikasi kontekstual: Katim hanya tampil di tab Nodin Katim (atau Semua Berkas); Kabalmon di Nodin Kabalmon / Disposisi (atau Semua Berkas)
    if (isSfrReport) {
        const pKatim = document.getElementById('panelVerifyKatim');
        const pKabalmon = document.getElementById('panelVerifyKabalmon');
        if (pKatim) {
            pKatim.style.display = (mode === 'nota_katim' || mode === 'bundled') ? 'block' : 'none';
        }
        if (pKabalmon) {
            pKabalmon.style.display = (mode === 'nota_kabalmon' || mode === 'disposisi' || mode === 'bundled') ? 'block' : 'none';
        }
    }

    if (mode === 'bundled') {
        if (secDisposisi) secDisposisi.style.display = isPenertibanReport ? 'none' : 'block';
        if (secNotaKabalmon) secNotaKabalmon.style.display = isPenertibanReport ? 'none' : 'block';
        if (secNotaKatim) secNotaKatim.style.display = isPenertibanReport ? 'none' : 'block';
        if (secReportBook) secReportBook.style.display = isPenertibanReport ? 'none' : 'block';
        if (secLampiranSfr) secLampiranSfr.style.display = isPenertibanReport ? 'none' : 'block';
        if (secLampiranGambarTvd) secLampiranGambarTvd.style.display = isPenertibanReport ? 'none' : 'block';
        if (secSptSfr) secSptSfr.style.display = isPenertibanReport ? 'none' : 'block';
        if (secDetailRaw) secDetailRaw.style.display = isPenertibanReport ? 'none' : 'block';
        if (secBap) secBap.style.display = isPenertibanReport ? 'none' : 'block';
        if (isSfrReport) {
            ['collapseDisposisi','collapseNotaKabalmon','collapseNotaKatim','collapseReportBook','collapseLampiranSfr','collapseSptSfr'].forEach(cid => {
                const cel = document.getElementById(cid);
                if (cel) bootstrap.Collapse.getOrCreateInstance(cel, { toggle: false }).show();
            });
        }

        if (secBaPeriksaApt) secBaPeriksaApt.style.display = 'block';
        if (secUndangan) secUndangan.style.display = 'block';
        if (secTeguran) secTeguran.style.display = 'block';
        if (secBaHenti) secBaHenti.style.display = 'block';
        if (secBaSegel) secBaSegel.style.display = 'block';
        if (secBaSanggup) secBaSanggup.style.display = 'block';
        if (secBaSerah) secBaSerah.style.display = 'block';
    } else {
        if (secDisposisi) secDisposisi.style.display = 'none';
        if (secNotaKabalmon) secNotaKabalmon.style.display = 'none';
        if (secNotaKatim) secNotaKatim.style.display = 'none';
        if (secReportBook) secReportBook.style.display = 'none';
        if (secLampiranSfr) secLampiranSfr.style.display = 'none';
        if (secLampiranGambarTvd) secLampiranGambarTvd.style.display = 'none';
        if (secSptSfr) secSptSfr.style.display = 'none';
        if (secDetailRaw) secDetailRaw.style.display = 'none';
        if (secBap) secBap.style.display = 'none';

        if (secBaPeriksaApt) secBaPeriksaApt.style.display = 'none';
        if (secUndangan) secUndangan.style.display = 'none';
        if (secTeguran) secTeguran.style.display = 'none';
        if (secBaHenti) secBaHenti.style.display = 'none';
        if (secBaSegel) secBaSegel.style.display = 'none';
        if (secBaSanggup) secBaSanggup.style.display = 'none';
        if (secBaSerah) secBaSerah.style.display = 'none';

        if (mode === 'disposisi' && secDisposisi) {
            secDisposisi.style.display = 'block';
            const c = document.getElementById('collapseDisposisi');
            if (c) bootstrap.Collapse.getOrCreateInstance(c, { toggle: false }).show();
        }
        if (mode === 'nota_kabalmon' && secNotaKabalmon) {
            secNotaKabalmon.style.display = 'block';
            const c = document.getElementById('collapseNotaKabalmon');
            if (c) bootstrap.Collapse.getOrCreateInstance(c, { toggle: false }).show();
        }
        if (mode === 'nota_katim' && secNotaKatim) {
            secNotaKatim.style.display = 'block';
            const c = document.getElementById('collapseNotaKatim');
            if (c) bootstrap.Collapse.getOrCreateInstance(c, { toggle: false }).show();
        }
        if (mode === 'report' && secReportBook) {
            secReportBook.style.display = 'block';
            const c = document.getElementById('collapseReportBook');
            if (c) bootstrap.Collapse.getOrCreateInstance(c, { toggle: false }).show();
            if (typeof sfrFitLaporanPages === 'function') setTimeout(sfrFitLaporanPages, 60);
        }
        if (mode === 'lampiran' && secLampiranSfr) {
            secLampiranSfr.style.display = 'block';
            const c = document.getElementById('collapseLampiranSfr');
            if (c) bootstrap.Collapse.getOrCreateInstance(c, { toggle: false }).show();
        }
        if (mode === 'lampiran_gambar' && secLampiranGambarTvd) {
            secLampiranGambarTvd.style.display = 'block';
            const c = document.getElementById('collapseLampiranGambarTvd');
            if (c) bootstrap.Collapse.getOrCreateInstance(c, { toggle: false }).show();
        }
        if (mode === 'spt' && secSptSfr) {
            secSptSfr.style.display = 'block';
            const c = document.getElementById('collapseSptSfr');
            if (c) bootstrap.Collapse.getOrCreateInstance(c, { toggle: false }).show();
        }
        if (mode === 'detail' && secDetailRaw) {
            secDetailRaw.style.display = 'block';
            const c = document.getElementById('collapseDetailRaw');
            if (c) bootstrap.Collapse.getOrCreateInstance(c, { toggle: false }).show();
        }
        if (mode === 'bap' && secBap) {
            secBap.style.display = 'block';
            const c = document.getElementById('collapseBap');
            if (c) bootstrap.Collapse.getOrCreateInstance(c, { toggle: false }).show();
        }

        // Penertiban views
        if (mode === 'ba_periksa_apt' && secBaPeriksaApt) {
            secBaPeriksaApt.style.display = 'block';
            const c = document.getElementById('collapseBaPeriksaApt');
            if (c) bootstrap.Collapse.getOrCreateInstance(c, { toggle: false }).show();
        }
        if (mode === 'undangan' && secUndangan) {
            secUndangan.style.display = 'block';
            const c = document.getElementById('collapseUndangan');
            if (c) bootstrap.Collapse.getOrCreateInstance(c, { toggle: false }).show();
        }
        if (mode === 'teguran' && secTeguran) {
            secTeguran.style.display = 'block';
            const c = document.getElementById('collapseTeguran');
            if (c) bootstrap.Collapse.getOrCreateInstance(c, { toggle: false }).show();
        }
        if (mode === 'ba_henti' && secBaHenti) {
            secBaHenti.style.display = 'block';
            const c = document.getElementById('collapseBaHenti');
            if (c) bootstrap.Collapse.getOrCreateInstance(c, { toggle: false }).show();
        }
        if (mode === 'ba_segel' && secBaSegel) {
            secBaSegel.style.display = 'block';
            const c = document.getElementById('collapseBaSegel');
            if (c) bootstrap.Collapse.getOrCreateInstance(c, { toggle: false }).show();
        }
        if (mode === 'ba_sanggup' && secBaSanggup) {
            secBaSanggup.style.display = 'block';
            const c = document.getElementById('collapseBaSanggup');
            if (c) bootstrap.Collapse.getOrCreateInstance(c, { toggle: false }).show();
        }
        if (mode === 'ba_serah' && secBaSerah) {
            secBaSerah.style.display = 'block';
            const c = document.getElementById('collapseBaSerah');
            if (c) bootstrap.Collapse.getOrCreateInstance(c, { toggle: false }).show();
        }
    }
    if (typeof sfrFitResponsiveSheets === 'function') {
        setTimeout(sfrFitResponsiveSheets, 60);
    }
}

function toggleAllDocCollapses(show) {
    const collapseIds = [
        'collapseDisposisi', 'collapseNotaKabalmon', 'collapseNotaKatim', 'collapseReportBook', 'collapseLampiranSfr', 'collapseDetailRaw', 'collapseBap',
        'collapseBaPeriksaApt', 'collapseUndangan', 'collapseTeguran', 'collapseBaHenti', 'collapseBaSegel', 'collapseBaSanggup', 'collapseBaSerah'
    ];
    collapseIds.forEach(id => {
        const el = document.getElementById(id);
        if (el) {
            const inst = bootstrap.Collapse.getOrCreateInstance(el, { toggle: false });
            if (show) {
                inst.show();
            } else {
                inst.hide();
            }
        }
    });
}

function printSingleDoc(mode) {
    if (mode === 'bundled') {
        document.body.classList.remove('printing-single');
        document.querySelectorAll('.doc-view-item').forEach(el => el.classList.remove('d-print-none'));
        switchDocView('bundled');
    } else {
        document.body.classList.add('printing-single');
        switchDocView(mode);
        const targetMap = {
            'disposisi': 'docViewDisposisi',
            'nota_kabalmon': 'docViewNotaKabalmon',
            'nota_katim': 'docViewNotaKatim',
            'report': 'docViewReportBook',
            'lampiran': 'docViewLampiranSfr',
            'lampiran_gambar': 'docViewLampiranGambarTvd',
            'detail': 'docViewDetailRaw',
            'bap': 'docViewBap',
            'ba_periksa_apt': 'docViewBaPeriksaApt',
            'undangan': 'docViewUndangan',
            'teguran': 'docViewTeguran',
            'ba_henti': 'docViewBaHenti',
            'ba_segel': 'docViewBaSegel',
            'ba_sanggup': 'docViewBaSanggup',
            'ba_serah': 'docViewBaSerah'
        };
        const tid = targetMap[mode];
        document.querySelectorAll('.doc-view-item').forEach(el => {
            if (tid && el.id === tid) {
                el.classList.remove('d-print-none');
            } else {
                el.classList.add('d-print-none');
            }
        });
    }
    const cleanup = () => {
        document.body.classList.remove('printing-single');
        document.querySelectorAll('.doc-view-item').forEach(el => el.classList.remove('d-print-none'));
        window.removeEventListener('afterprint', cleanup);
    };
    window.addEventListener('afterprint', cleanup);
    setTimeout(() => {
        window.print();
    }, 200);
}

// Initial switch if penertiban or ?tab= query param
document.addEventListener('DOMContentLoaded', function() {
    if (isPenertibanReport) {
        switchDocView(isAptReport ? 'ba_periksa_apt' : 'undangan');
        return;
    }
    const urlTab = new URLSearchParams(window.location.search).get('tab');
    if (urlTab) {
        switchDocView(urlTab);
    }
});

function uploadSfrSptQuick(inputEl, reportId) {
    if (!inputEl || !inputEl.files || !inputEl.files[0]) return;
    const btn = document.getElementById('btnQuickSptUpload');
    const origHtml = btn ? btn.innerHTML : '';
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fa fa-spinner fa-spin me-1"></i> Mengunggah...';
    }
    const fd = new FormData();
    fd.append('report_id', String(reportId));
    fd.append('file_spt_scan', inputEl.files[0]);

    fetch('api/upload_sfr_spt.php', {
        method: 'POST',
        credentials: 'same-origin',
        body: fd
    })
    .then(r => r.json())
    .then(data => {
        if (data && data.ok) {
            const url = new URL(window.location.href);
            url.searchParams.set('tab', 'spt');
            window.location.href = url.toString();
        } else {
            alert((data && data.error) ? data.error : 'Gagal mengunggah file SPT.');
            if (btn) { btn.disabled = false; btn.innerHTML = origHtml; }
        }
    })
    .catch(() => {
        alert('Terjadi kesalahan koneksi saat mengunggah file SPT.');
        if (btn) { btn.disabled = false; btn.innerHTML = origHtml; }
    });
}

function submitDraftFromDetail() {
    if (!confirm('Submit laporan ini ke Menu Pelaporan agar dapat diverifikasi oleh Katim & Kabalmon?')) return;
    
    fetch('api/verification.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({
            action: 'submit_draft',
            report_ids: [<?= $report['id'] ?>]
        })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            alert(data.message || 'Laporan berhasil disubmit ke Menu Pelaporan!');
            location.reload();
        } else {
            alert(data.message || 'Gagal submit laporan.');
        }
    })
    .catch(err => alert('Terjadi kesalahan: ' + err.message));
}

function submitPanelVerification(e) {
    e.preventDefault();
    let roleType = 'katim';
    const roleElAdmin = document.getElementById('panelRoleTypeAdmin');
    const roleEl = document.getElementById('panelRoleType');
    if (roleElAdmin) {
        roleType = roleElAdmin.value;
    } else if (roleEl) {
        roleType = roleEl.value;
    }

    const status = document.getElementById('panelStatus').value;
    const passphrase = document.getElementById('panelPassphrase').value;
    const notes = document.getElementById('panelNotes').value;
    const btn = document.getElementById('btnSubmitPanelVerify');

    if (status === 'verified' && !passphrase) {
        alert('Silakan masukkan Passphrase TTE digital.');
        return;
    }

    btn.disabled = true;
    btn.innerHTML = '<i class="fa fa-spinner fa-spin me-1"></i> Memproses TTE...';

    fetch('api/verification.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({
            action: 'verify',
            report_id: <?= $report['id'] ?>,
            role_type: roleType,
            status: status,
            passphrase: passphrase,
            notes: notes
        })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            alert(data.message || 'Verifikasi dan Tanda Tangan Digital berhasil!');
            location.reload();
        } else {
            alert(data.message || 'Gagal memproses verifikasi.');
            btn.disabled = false;
            btn.innerHTML = '<i class="fa fa-fingerprint me-1"></i> Tanda Tangani & Simpan';
        }
    })
    .catch(err => {
        alert('Terjadi kesalahan: ' + err.message);
        btn.disabled = false;
        btn.innerHTML = '<i class="fa fa-fingerprint me-1"></i> Tanda Tangani & Simpan';
    });
}

function selectStationTab(idx) {
    var triggerEl = document.querySelector('#tab-stn-' + idx);
    if (triggerEl) {
        var tab = new bootstrap.Tab(triggerEl);
        tab.show();
        triggerEl.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
    }
}
const sfrReportPageIds = ['sfrPg1', 'sfrPg2', 'sfrPg3', 'sfrPg4', 'sfrPg5', 'sfrPg6', 'sfrPg7', 'sfrPg8', 'sfrPg9', 'sfrPg10'];
let sfrReportCurrentIdx = 0;

function sfrGetReportPages() {
    const box = document.getElementById('sfrLaporanScrollBox');
    if (box) {
        const dynamicSheets = Array.from(box.querySelectorAll('.sfr-sheet'));
        if (dynamicSheets.length) return dynamicSheets;
    }
    return sfrReportPageIds.map(id => document.getElementById(id)).filter(Boolean);
}
function sfrFitLaporanPages() {
    sfrReportGoPage(sfrReportCurrentIdx);
}
function sfrSyncReportPageIndicator() {
    var pages = sfrGetReportPages();
    if (!pages.length) return;
    var bestIdx = Math.max(0, Math.min(pages.length - 1, sfrReportCurrentIdx));
    var lbl = document.getElementById('sfrPageCounter');
    var prevBtn = document.getElementById('sfrPgPrevBtn');
    var nextBtn = document.getElementById('sfrPgNextBtn');
    if (lbl) lbl.textContent = 'Hal ' + (bestIdx + 1) + ' / ' + pages.length;
    if (prevBtn) prevBtn.disabled = (bestIdx <= 0);
    if (nextBtn) nextBtn.disabled = (bestIdx >= pages.length - 1);
    document.querySelectorAll('.sfr-pg-num-btn').forEach(function(b) {
        var idx = parseInt(b.getAttribute('data-pg-idx'), 10);
        if (idx === bestIdx) {
            b.classList.add('btn-primary', 'text-white');
            b.classList.remove('btn-light', 'text-dark');
        } else {
            b.classList.remove('btn-primary', 'text-white');
            b.classList.add('btn-light', 'text-dark');
        }
    });
}
function sfrReportGoPage(idx) {
    var pages = sfrGetReportPages();
    if (!pages.length) return;
    var clamped = Math.max(0, Math.min(pages.length - 1, idx));
    sfrReportCurrentIdx = clamped;
    pages.forEach(function(pg, i) {
        if (i === clamped) {
            pg.classList.remove('sfr-pg-hidden');
        } else {
            pg.classList.add('sfr-pg-hidden');
        }
    });
    sfrSyncReportPageIndicator();
    if (typeof sfrFitResponsiveSheets === 'function') {
        setTimeout(sfrFitResponsiveSheets, 30);
    }
}
function sfrScrollReportTo(pageId) {
    var pages = sfrGetReportPages();
    var idx = pages.findIndex(function(p) { return p.id === pageId; });
    if (idx >= 0) sfrReportGoPage(idx);
}
function sfrReportStepPage(delta) {
    sfrReportGoPage(sfrReportCurrentIdx + delta);
}

let sfrMobileFitMode = true;
function sfrClearSheetResponsiveScale() {
    document.querySelectorAll('.sfr-sheet-wrap .sfr-sheet').forEach(function(sheet) {
        sheet.style.zoom = '';
        sheet.style.width = '';
        sheet.style.minWidth = '';
        sheet.style.maxWidth = '';
    });
}
function sfrFitResponsiveSheets() {
    const sheets = document.querySelectorAll('.sfr-sheet-wrap .sfr-sheet');
    if (!sheets.length) return;
    const vw = window.innerWidth || document.documentElement.clientWidth || 1200;
    const pctEl = document.getElementById('sfrMobileZoomPct');
    const btnEl = document.getElementById('btnToggleSfrMobileFit');

    if (vw >= 900) {
        sfrClearSheetResponsiveScale();
        return;
    }

    if (!sfrMobileFitMode) {
        sheets.forEach(function(sheet) {
            const isLandscape = sheet.classList.contains('sfr-sheet-landscape');
            const baseW = isLandscape ? 1060 : 794;
            sheet.style.zoom = '1';
            sheet.style.width = baseW + 'px';
            sheet.style.minWidth = baseW + 'px';
            sheet.style.maxWidth = 'none';
        });
        if (pctEl) pctEl.textContent = '(100%)';
        if (btnEl) btnEl.innerHTML = '<i class="fa-solid fa-compress me-1"></i> Pas Layar';
        return;
    }

    let shownPct = null;
    sheets.forEach(function(sheet) {
        const wrap = sheet.closest('.sfr-sheet-wrap');
        if (!wrap) return;
        const wrapRect = wrap.getBoundingClientRect();
        if (wrapRect.width <= 0) return;
        const isLandscape = sheet.classList.contains('sfr-sheet-landscape');
        const baseW = isLandscape ? 1060 : 794;
        const availW = Math.max(220, wrap.clientWidth - 16);
        const scale = Math.min(1, Math.max(0.26, availW / baseW));
        sheet.style.width = baseW + 'px';
        sheet.style.minWidth = baseW + 'px';
        sheet.style.maxWidth = 'none';
        sheet.style.zoom = scale.toFixed(4);
        if (shownPct === null && !sheet.classList.contains('sfr-pg-hidden')) {
            shownPct = Math.round(scale * 100);
        }
    });
    if (pctEl) pctEl.textContent = shownPct ? '(' + shownPct + '%)' : '';
    if (btnEl) btnEl.innerHTML = '<i class="fa-solid fa-magnifying-glass-plus me-1"></i> 100% Geser';
}
function sfrToggleMobileSheetFit() {
    sfrMobileFitMode = !sfrMobileFitMode;
    sfrFitResponsiveSheets();
}
window.addEventListener('resize', function() {
    clearTimeout(window._sfrResizeTimer);
    window._sfrResizeTimer = setTimeout(sfrFitResponsiveSheets, 120);
});
window.addEventListener('beforeprint', sfrClearSheetResponsiveScale);
window.addEventListener('afterprint', function() { setTimeout(sfrFitResponsiveSheets, 100); });

document.addEventListener('DOMContentLoaded', function() {
    if (document.getElementById('sfrLaporanScrollBox')) {
        sfrReportGoPage(0);
    }
    setTimeout(sfrFitResponsiveSheets, 80);
});
</script>
<?php if ($isSfr):
    $fboModalReportId = (int)$report['id'];
    $fboModalInitialRows = $sfrOfficialCtx['fbo_rows'] ?? [];
    $fboModalSites = (($sfrOfficialCtx['sfr_sub_type'] ?? '') === 'rutin_transportable') ? ($sfrOfficialCtx['fbo_by_site'] ?? []) : [];
    require_once __DIR__ . '/includes/modules/monitoring_sfr/sfr_fbo_calculator_modal.php';
endif; ?>
