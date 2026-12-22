<?php
// print_tvd_bundle.php
// Halaman cetak murni (Print / Save as PDF) untuk Pelaporan TV Digital (Kategori 4)
// Mengikuti format & layout A4/Landscape resmi Balmon Samarinda
require_once __DIR__ . '/includes/auth.php';
requireAuth();
require_once __DIR__ . '/includes/nota_dinas_helper.php';
require_once __DIR__ . '/includes/sfr_official_docs_helper.php';
require_once __DIR__ . '/includes/tvd_official_docs_helper.php';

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
$ctx = tvdExtractOfficialContext($pdo, $report, $ndKatim, $ndKabalmon);

$isLandscape = ($doc === 'lampiran');
$pageRule = $isLandscape ? 'size: A4 landscape; margin: 7mm 8mm;' : 'size: A4 portrait; margin: 0;';
$tglRange = formatIndonesianDate($ctx['start_date']) . ' – ' . formatIndonesianDate($ctx['end_date']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Cetak Dokumen Resmi TV Digital — <?= htmlspecialchars($report['report_code']) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <style>
        @page { <?= $pageRule ?> }
        @page sfrA4Portrait { size: A4 portrait; margin: 0; }
        @page sfrLandscape { size: A4 landscape; margin: 7mm 8mm; }
        body { margin: 0; padding: 0; background: #E2E8F0; font-family: Arial, Helvetica, sans-serif; color: #000000; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .print-toolbar {
            position: sticky; top: 0; z-index: 1000; background: #0F172A; color: #FFFFFF;
            padding: 10px 18px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px;
            box-shadow: 0 4px 14px rgba(0,0,0,0.2);
        }
        .pt-btn {
            display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 999px;
            font-size: 11.5px; font-weight: 700; text-decoration: none; border: 1px solid rgba(255,255,255,0.2);
            color: #FFFFFF; background: rgba(255,255,255,0.1); cursor: pointer;
        }
        .pt-btn:hover { background: rgba(255,255,255,0.22); }
        .pt-btn-primary { background: #2563EB; border-color: #2563EB; }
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
            .print-stage .sfr-sheet-letter {
                width: 100% !important;
                max-width: 210mm !important;
                height: auto !important;
                min-height: 0 !important;
                max-height: none !important;
                overflow: visible !important;
                margin: 0 auto !important;
                page: <?= $doc === 'all' ? 'sfrA4Portrait' : 'auto' ?> !important;
            }
            .print-stage .sfr-sheet-landscape { width: 100% !important; height: auto !important; min-height: auto !important; padding: 0 !important; page: sfrLandscape; }
        }
    </style>
</head>
<body>
    <div class="print-toolbar">
        <div>
            <strong><?= htmlspecialchars($report['report_code']) ?></strong>
            <span style="opacity:.75; font-size:12px; margin-left:8px;"><?= htmlspecialchars($ctx['location']) ?> &bull; <?= htmlspecialchars($tglRange) ?></span>
        </div>
        <div style="display:flex; flex-wrap:wrap; gap:6px;">
            <a class="pt-btn <?= $doc === 'all' ? 'pt-btn-primary' : '' ?>" href="?id=<?= $reportId ?>&doc=all">Semua (0–7)</a>
            <a class="pt-btn <?= $doc === 'disposisi' ? 'pt-btn-primary' : '' ?>" href="?id=<?= $reportId ?>&doc=disposisi">0. Disposisi</a>
            <a class="pt-btn <?= $doc === 'nota_kabalmon' ? 'pt-btn-primary' : '' ?>" href="?id=<?= $reportId ?>&doc=nota_kabalmon">1. Nodin Kabalmon</a>
            <a class="pt-btn <?= $doc === 'nota_katim' ? 'pt-btn-primary' : '' ?>" href="?id=<?= $reportId ?>&doc=nota_katim">2. Nodin Katim</a>
            <a class="pt-btn <?= $doc === 'laporan' ? 'pt-btn-primary' : '' ?>" href="?id=<?= $reportId ?>&doc=laporan">3. Laporan</a>
            <a class="pt-btn <?= $doc === 'lampiran' ? 'pt-btn-primary' : '' ?>" href="?id=<?= $reportId ?>&doc=lampiran">4–5. Lampiran</a>
            <a class="pt-btn <?= $doc === 'lampiran_gambar' ? 'pt-btn-primary' : '' ?>" href="?id=<?= $reportId ?>&doc=lampiran_gambar">6. Gambar</a>
            <a class="pt-btn <?= $doc === 'bap' ? 'pt-btn-primary' : '' ?>" href="?id=<?= $reportId ?>&doc=bap">7. BAP</a>
            <button type="button" class="pt-btn pt-btn-green" onclick="window.print()"><i class="fa-solid fa-print"></i> Cetak / Simpan PDF</button>
            <a class="pt-btn" href="report_detail.php?id=<?= $reportId ?>"><i class="fa-solid fa-arrow-left"></i> Kembali</a>
        </div>
    </div>

    <div class="print-stage">
        <?php
        if ($doc === 'all' || $doc === 'disposisi') {
            echo renderSfrDisposisiKabalmonHtml($ctx, true);
        }
        if ($doc === 'all' || $doc === 'nota_kabalmon') {
            echo renderTvdNotaDinasKabalmonHtml($ctx, true);
        }
        if ($doc === 'all' || $doc === 'nota_katim') {
            echo renderTvdNotaDinasKatimHtml($ctx, true);
        }
        if ($doc === 'all' || $doc === 'laporan') {
            echo renderTvdLaporanHtml($ctx, true);
        }
        if ($doc === 'all' || $doc === 'lampiran') {
            echo renderTvdLampiranHtml($ctx, true);
        }
        if ($doc === 'all' || $doc === 'lampiran_gambar') {
            echo renderTvdLampiranGambarHtml($ctx, true);
        }
        if ($doc === 'all' || $doc === 'bap') {
            echo renderTvdBapHtml($ctx, true);
        }
        ?>
    </div>
    <style>
        @media print {
            @page { <?= $pageRule ?> }
            html, body { background: #FFFFFF !important; margin: 0 !important; padding: 0 !important; width: 100% !important; height: auto !important; }
            .print-toolbar { display: none !important; }
            .print-stage { padding: 0 !important; margin: 0 !important; overflow: visible !important; width: 100% !important; }
            .print-stage .sfr-sheet-a4,
            .print-stage .sfr-sheet-letter {
                page: auto !important;
                width: 100% !important;
                max-width: 210mm !important;
                height: auto !important;
                min-height: 0 !important;
                max-height: none !important;
                overflow: visible !important;
                margin: 0 auto !important;
                box-shadow: none !important;
                border: none !important;
            }
            .print-stage .sfr-sheet-landscape {
                page: sfrLandscape !important;
                width: 100% !important;
                height: auto !important;
                min-height: 0 !important;
                max-height: none !important;
                padding: 0 !important;
                overflow: visible !important;
            }
        }
    </style>
</body>
</html>
