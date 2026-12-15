<?php
// print_sfr_bundle.php
// Halaman cetak murni (Print / Save as PDF) dengan @page ukuran kertas & margin persis template resmi Balmon Samarinda
require_once __DIR__ . '/includes/auth.php';
requireAuth();
require_once __DIR__ . '/includes/nota_dinas_helper.php';
require_once __DIR__ . '/includes/sfr_official_docs_helper.php';

$pdo = getDbConnection();
$reportId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$doc = trim((string)($_GET['doc'] ?? 'all'));
if (!$reportId) die('ID laporan tidak valid.');

$stmt = $pdo->prepare("
    SELECT r.*, c.name as category_name,
           u.name as officer_name, u.nip as officer_nip, u.jabatan as officer_jabatan,
           ktm.name as katim_name, ktm.nip as katim_nip, ktm.jabatan as katim_jabatan,
           kbm.name as kabalmon_name, kbm.nip as kabalmon_nip, kbm.jabatan as kabalmon_jabatan
    FROM monitoring_reports r
    LEFT JOIN monitoring_categories c ON r.category_id = c.id
    LEFT JOIN users u ON r.user_id = u.id
    LEFT JOIN users ktm ON r.katim_verified_by = ktm.id
    LEFT JOIN users kbm ON r.kabalmon_verified_by = kbm.id
    WHERE r.id = ?
");
$stmt->execute([$reportId]);
$report = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$report) die('Laporan tidak ditemukan.');

$ndKatim    = !empty($report['nota_dinas_katim']) ? json_decode($report['nota_dinas_katim'], true) : null;
$ndKabalmon = !empty($report['nota_dinas_kabalmon']) ? json_decode($report['nota_dinas_kabalmon'], true) : null;
$ctx = sfrExtractOfficialContext($pdo, $report, $ndKatim, $ndKabalmon);

$isLandscape = ($doc === 'lampiran');
$pageRule = $isLandscape ? 'size: A4 landscape; margin: 7mm 8mm;' : 'size: A4 portrait; margin: 0;';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Cetak Dokumen Resmi SFR — <?= htmlspecialchars($report['report_code']) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <style>
        @page { <?= $pageRule ?> }
        @page sfrA4Portrait { size: A4 portrait; margin: 0; }
        @page sfrLandscape { size: A4 landscape; margin: 7mm 8mm; }
        body { margin: 0; padding: 0; background: #E2E8F0; font-family: Arial, Helvetica, sans-serif; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .print-toolbar {
            position: sticky; top: 0; z-index: 1000; background: #0F172A; color: #FFFFFF;
            padding: 10px 18px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;
            box-shadow: 0 4px 14px rgba(0,0,0,0.2);
        }
        .pt-btn {
            display: inline-flex; align-items: center; gap: 6px; padding: 6px 13px; border-radius: 999px;
            font-size: 12px; font-weight: 700; text-decoration: none; border: 1px solid rgba(255,255,255,0.2);
            color: #FFFFFF; background: rgba(255,255,255,0.1); cursor: pointer;
        }
        .pt-btn:hover { background: rgba(255,255,255,0.22); }
        .pt-btn-primary { background: #2563EB; border-color: #2563EB; }
        .pt-btn-primary:hover { background: #1D4ED8; }
        .pt-btn-green { background: #059669; border-color: #059669; }
        .print-stage { padding: 18px 16px 36px 16px; overflow-x: auto; }
        .print-stage .sfr-sheet-a4,
        .print-stage .sfr-sheet-letter { width: 210mm; min-height: 297mm; }
        .print-stage .sfr-sheet-landscape { width: 297mm; padding: 7mm 8mm; box-sizing: border-box; min-height: 210mm; }
        @media print {
            body { background: #FFFFFF !important; }
            .print-toolbar { display: none !important; }
            .print-stage { padding: 0 !important; overflow: visible !important; }
            .print-stage .sfr-sheet-a4,
            .print-stage .sfr-sheet-letter { width: 210mm !important; height: 297mm !important; min-height: 297mm !important; max-height: 297mm !important; overflow: hidden !important; page: sfrA4Portrait; }
            .print-stage .sfr-sheet-landscape { width: 100% !important; height: auto !important; min-height: auto !important; padding: 0 !important; page: sfrLandscape; }
        }
    </style>
</head>
<body>
    <div class="print-toolbar">
        <div>
            <strong><?= htmlspecialchars($report['report_code']) ?></strong>
            <span style="opacity:.75; font-size:12px; margin-left:8px;"><?= htmlspecialchars($ctx['location']) ?> &bull; <?= htmlspecialchars($ctx['date_range_dot']) ?></span>
        </div>
        <div style="display:flex; flex-wrap:wrap; gap:6px; align-items:center;">
            <button type="button" class="pt-btn pt-btn-primary" onclick="window.print()"><i class="fa-solid fa-print"></i> Cetak / Simpan PDF</button>
            <a href="api/export_sfr_official.php?id=<?= $reportId ?>&doc=nota_kabalmon" class="pt-btn"><i class="fa-solid fa-file-word"></i> ND Kabalmon (.docx)</a>
            <a href="api/export_sfr_official.php?id=<?= $reportId ?>&doc=nota_katim" class="pt-btn"><i class="fa-solid fa-file-word"></i> ND Katim (.docx)</a>
            <a href="api/export_sfr_official.php?id=<?= $reportId ?>&doc=laporan" class="pt-btn"><i class="fa-solid fa-file-word"></i> Laporan (.docx)</a>
            <a href="api/export_sfr_official.php?id=<?= $reportId ?>&doc=lampiran_rol" class="pt-btn pt-btn-green"><i class="fa-solid fa-file-excel"></i> Lampiran ROL (.xlsx)</a>
            <a href="report_detail.php?id=<?= $reportId ?>" class="pt-btn"><i class="fa-solid fa-arrow-left"></i> Kembali</a>
        </div>
    </div>

    <div class="print-stage">
        <?php
        if ($doc === 'disposisi' || $doc === 'all') echo renderSfrDisposisiKabalmonHtml($ctx, true);
        if ($doc === 'nota_kabalmon' || $doc === 'all') echo renderSfrNotaDinasKabalmonHtml($ctx, true);
        if ($doc === 'nota_katim' || $doc === 'all') echo renderSfrNotaDinasKatimHtml($ctx, true);
        if ($doc === 'laporan' || $doc === 'all') echo renderSfrLaporan15PitaHtml($ctx, true);
        if ($doc === 'lampiran' || $doc === 'all') echo renderSfrLampiran15PitaHtml($ctx, true);
        if ($doc === 'dokumentasi') echo renderSfrLampiranDokumentasiHtml($ctx, true);
        if ($doc === 'spt' || $doc === 'all') echo renderSfrLampiranSptHtml($ctx, true);
        ?>
    </div>
</body>
</html>
