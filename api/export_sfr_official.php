<?php
// api/export_sfr_official.php
// Ekspor Resmi Dokumen Pelaporan Monitoring SFR 15 Pita (Persis Settingan Dokumen Asli Balmon Samarinda):
// - doc=nota_kabalmon    -> .docx (clones 1. NOTA DINAS KABALMON.docx: A4, Margin 2.8/2.75/1.5/2.7cm, Arial 12/14pt, Kop Resmi)
// - doc=nota_katim       -> .docx (clones 2. NOTA DINAS KATIM.docx: Letter, Margin 2.54cm, Arial 12/14pt, Spasi 1.5)
// - doc=laporan          -> .docx (clones 3. LAPORAN PEMANTAUAN SFR...docx: Cover TNR 16pt + Logo KOMDIGI, BAB I-III Arial 12pt, Tabel FBO)
// - doc=analisa_okupansi -> .xlsx (persis 4. ANALISA OKUPANSI.xlsx)
// - doc=lampiran_rol     -> .xlsx (persis 5. LAMPIRAN ROL FIX.xlsx: Sheet 1 Data ROL 24 Kolom Landscape + Sheet 2 Rekap Legalitas 15 Pita)

require_once __DIR__ . '/../includes/auth.php';
requireAuth();
require_once __DIR__ . '/../includes/nota_dinas_helper.php';
require_once __DIR__ . '/../includes/sfr_official_docs_helper.php';

$pdo = getDbConnection();
$reportId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$docType  = trim((string)($_GET['doc'] ?? 'laporan'));

if (!$reportId) {
    http_response_code(400);
    die('Parameter id laporan tidak valid.');
}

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
if (!$report) {
    http_response_code(404);
    die('Laporan tidak ditemukan.');
}

$ndKatim    = !empty($report['nota_dinas_katim']) ? json_decode($report['nota_dinas_katim'], true) : null;
$ndKabalmon = !empty($report['nota_dinas_kabalmon']) ? json_decode($report['nota_dinas_kabalmon'], true) : null;
$ctx = sfrExtractOfficialContext($pdo, $report, $ndKatim, $ndKabalmon);

$tplDir = __DIR__ . '/../templates/laporan_kegiatan/01_spektrum_frekuensi';
$safeLoc = preg_replace('/[^A-Za-z0-9_-]+/', '_', $ctx['location_upper']);
$safeCode = preg_replace('/[^A-Za-z0-9_-]+/', '_', $report['report_code'] ?? ('SFR_' . $reportId));

/**
 * Safely replace text across split <w:r><w:t> runs within each paragraph of WordprocessingML XML,
 * preserving the exact first-run <w:rPr> formatting, paragraph <w:pPr>, margins, fonts, and drawings.
 */
function sfrDocxReplaceParagraphs(string $xmlStr, array $replacements): string {
    $dom = new DOMDocument();
    $dom->preserveWhiteSpace = true;
    $dom->formatOutput = false;
    if (!@$dom->loadXML($xmlStr)) {
        return $xmlStr;
    }
    $xpath = new DOMXPath($dom);
    $wNs = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
    $xpath->registerNamespace('w', $wNs);

    foreach ($xpath->query('//w:p') as $p) {
        // Skip paragraphs containing drawings/images so we never disturb Kop Surat or logos
        if ($xpath->query('.//w:drawing', $p)->length > 0) {
            continue;
        }
        $tNodes = $xpath->query('.//w:t', $p);
        if ($tNodes->length === 0) continue;

        $full = '';
        foreach ($tNodes as $tn) {
            $full .= $tn->nodeValue;
        }
        $updated = $full;
        foreach ($replacements as $search => $replace) {
            if ($search !== '' && strpos($updated, $search) !== false) {
                $updated = str_replace($search, $replace, $updated);
            }
        }
        if ($updated !== $full) {
            // Put updated text into the first <w:t> node (keeping its exact rPr font/size/bold/color) and clear trailing <w:t> nodes
            $first = $tNodes->item(0);
            $first->nodeValue = '';
            $first->appendChild($dom->createTextNode($updated));
            $first->setAttributeNS('http://www.w3.org/XML/1998/namespace', 'xml:space', 'preserve');
            for ($i = 1; $i < $tNodes->length; $i++) {
                $tNodes->item($i)->nodeValue = '';
            }
        }
    }
    return $dom->saveXML();
}

/**
 * Update the 15-subservis FBO table cells in 3. LAPORAN...docx directly from dynamic $ctx['fbo_rows']
 * while preserving exact Word cell styling, widths, borders, and Arial font runs.
 */
function sfrDocxUpdateFboTable(string $xmlStr, array $ctx): string {
    $dom = new DOMDocument();
    $dom->preserveWhiteSpace = true;
    $dom->formatOutput = false;
    if (!@$dom->loadXML($xmlStr)) return $xmlStr;

    $xpath = new DOMXPath($dom);
    $wNs = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
    $xpath->registerNamespace('w', $wNs);

    $setCellText = function (DOMNode $tc, string $text) use ($dom, $xpath): void {
        $tNodes = $xpath->query('.//w:t', $tc);
        if ($tNodes->length > 0) {
            $first = $tNodes->item(0);
            $first->nodeValue = '';
            $first->appendChild($dom->createTextNode($text));
            for ($i = 1; $i < $tNodes->length; $i++) {
                $tNodes->item($i)->nodeValue = '';
            }
        }
    };

    foreach ($xpath->query('//w:tbl') as $tbl) {
        $rows = $xpath->query('./w:tr', $tbl);
        if ($rows->length < 20) continue;
        // Identify FBO table by checking row 1 text contains "Sub Service"
        $r0Text = '';
        foreach ($xpath->query('.//w:t', $rows->item(0)) as $tn) $r0Text .= $tn->nodeValue;
        if (stripos($r0Text, 'Sub Service') === false) continue;

        // Rows index 2..16 correspond to subservis 1..15; cols: 0=No, 1=SubService, 2=Lower, 3=Upper, 4=AvgOcc%, 5=AvailBW, 6=OccupiedSpec
        foreach ($ctx['fbo_rows'] as $idx => $fr) {
            $tr = $rows->item(2 + $idx);
            if (!$tr) continue;
            $tcs = $xpath->query('./w:tc', $tr);
            if ($tcs->length >= 7) {
                $setCellText($tcs->item(4), number_format((float)$fr['occ_pct'], 2, ',', '.'));
                $setCellText($tcs->item(6), number_format((float)$fr['occ_spectrum'], 3, ',', '.'));
            }
        }
        // Summary rows: index 17 = Total Occupied Spectrum, 18 = Total Available BW, 19 = Average Spectrum Usage
        if ($tr17 = $rows->item(17)) {
            $tcs = $xpath->query('./w:tc', $tr17);
            if ($tcs->length >= 2) $setCellText($tcs->item(1), number_format((float)$ctx['fbo_total_occ'], 3, ',', '.'));
        }
        if ($tr18 = $rows->item(18)) {
            $tcs = $xpath->query('./w:tc', $tr18);
            if ($tcs->length >= 2) $setCellText($tcs->item(1), number_format((float)$ctx['fbo_total_bw'], 3, ',', '.'));
        }
        if ($tr19 = $rows->item(19)) {
            $tcs = $xpath->query('./w:tc', $tr19);
            if ($tcs->length >= 2) $setCellText($tcs->item(1), number_format((float)$ctx['fbo_avg_pct'], 2, ',', '.'));
        }
        break;
    }

    return $dom->saveXML();
}

function sfrCloneAndSendDocx(string $templatePath, string $downloadName, array $replacements, ?array $fboCtx = null): void {
    if (!file_exists($templatePath)) {
        http_response_code(404);
        die('Template DOCX tidak ditemukan: ' . basename($templatePath));
    }
    $tmp = tempnam(sys_get_temp_dir(), 'sfr_docx_') . '.docx';
    copy($templatePath, $tmp);

    $zip = new ZipArchive();
    if ($zip->open($tmp) === true) {
        $docXml = $zip->getFromName('word/document.xml');
        if ($docXml !== false) {
            $newXml = sfrDocxReplaceParagraphs($docXml, $replacements);
            if ($fboCtx !== null) {
                $newXml = sfrDocxUpdateFboTable($newXml, $fboCtx);
            }
            $zip->addFromString('word/document.xml', $newXml);
        }
        $zip->close();
    }

    header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    header('Content-Disposition: attachment; filename="' . $downloadName . '"');
    header('Content-Length: ' . filesize($tmp));
    header('Cache-Control: no-store, no-cache, must-revalidate');
    readfile($tmp);
    @unlink($tmp);
    exit;
}

function sfrXmlEsc($v): string {
    return htmlspecialchars((string)$v, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

function sfrColLetter(int $colNum): string {
    $l = '';
    while ($colNum > 0) {
        $m = ($colNum - 1) % 26;
        $l = chr(65 + $m) . $l;
        $colNum = (int)(($colNum - $m - 1) / 26);
    }
    return $l;
}

/**
 * Lightweight native OpenXML (.xlsx) multi-sheet builder with exact pageSetup, margins, fonts & styled headers
 */
function sfrBuildAndSendXlsx(string $downloadName, array $sheets): void {
    $tmp = tempnam(sys_get_temp_dir(), 'sfr_xlsx_') . '.xlsx';
    $zip = new ZipArchive();
    if ($zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        http_response_code(500);
        die('Gagal membuat file XLSX.');
    }

    $ctOverrides = '';
    $wbSheets = '';
    $wbRels = '';
    foreach ($sheets as $idx => $sh) {
        $n = $idx + 1;
        $ctOverrides .= '<Override PartName="/xl/worksheets/sheet' . $n . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        $wbSheets .= '<sheet name="' . sfrXmlEsc($sh['name']) . '" sheetId="' . $n . '" r:id="rId' . $n . '"/>';
        $wbRels .= '<Relationship Id="rId' . $n . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $n . '.xml"/>';
    }
    $styleRelId = count($sheets) + 1;
    $wbRels .= '<Relationship Id="rId' . $styleRelId . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

    $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
        . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
        . $ctOverrides . '</Types>');

    $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
        . '</Relationships>');

    $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<sheets>' . $wbSheets . '</sheets></workbook>');

    $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' . $wbRels . '</Relationships>');

    // Styles: 0=default Calibri 11, 1=Title 14pt Bold Center, 2=Header Blue Bold Center Border, 3=Data Border Left, 4=Data Border Center, 5=Total Blue Bold Border, 6=Header Green Bold Center Border, 7=Plain Bold
    $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
  <fonts count="4">
    <font><sz val="11"/><name val="Calibri"/></font>
    <font><b/><sz val="14"/><name val="Calibri"/></font>
    <font><b/><sz val="11"/><name val="Calibri"/></font>
    <font><sz val="10"/><name val="Arial"/></font>
  </fonts>
  <fills count="4">
    <fill><patternFill patternType="none"/></fill>
    <fill><patternFill patternType="gray125"/></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFD9E1F2"/></patternFill></fill>
    <fill><patternFill patternType="solid"><fgColor rgb="FFE2EFDA"/></patternFill></fill>
  </fills>
  <borders count="2">
    <border><left/><right/><top/><bottom/><diagonal/></border>
    <border><left style="thin"/><right style="thin"/><top style="thin"/><bottom style="thin"/><diagonal/></border>
  </borders>
  <cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>
  <cellXfs count="8">
    <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
    <xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <xf numFmtId="0" fontId="2" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <xf numFmtId="0" fontId="2" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
    <xf numFmtId="0" fontId="2" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
    <xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>
  </cellXfs>
</styleSheet>';
    $zip->addFromString('xl/styles.xml', $stylesXml);

    foreach ($sheets as $idx => $sh) {
        $n = $idx + 1;
        $colsXml = '';
        if (!empty($sh['widths'])) {
            $colsXml = '<cols>';
            foreach ($sh['widths'] as $ci => $w) {
                $col1 = $ci + 1;
                $colsXml .= '<col min="' . $col1 . '" max="' . $col1 . '" width="' . $w . '" customWidth="1"/>';
            }
            $colsXml .= '</cols>';
        }

        $rowsXml = '';
        foreach ($sh['rows'] as $rNum => $cells) {
            $rowsXml .= '<row r="' . $rNum . '">';
            foreach ($cells as $col1 => $cell) {
                $ref = sfrColLetter($col1) . $rNum;
                $val = is_array($cell) ? ($cell['v'] ?? '') : $cell;
                $st  = is_array($cell) ? (int)($cell['s'] ?? 0) : 0;
                $isNum = is_array($cell) ? !empty($cell['num']) : (is_int($val) || is_float($val));
                if ($isNum && is_numeric($val)) {
                    $rowsXml .= '<c r="' . $ref . '" s="' . $st . '"><v>' . $val . '</v></c>';
                } else {
                    $rowsXml .= '<c r="' . $ref . '" t="inlineStr" s="' . $st . '"><is><t>' . sfrXmlEsc($val) . '</t></is></c>';
                }
            }
            $rowsXml .= '</row>';
        }

        $mergesXml = '';
        if (!empty($sh['merges'])) {
            $mergesXml = '<mergeCells count="' . count($sh['merges']) . '">';
            foreach ($sh['merges'] as $mg) {
                $mergesXml .= '<mergeCell ref="' . $mg . '"/>';
            }
            $mergesXml .= '</mergeCells>';
        }

        $m = $sh['margins'] ?? ['l' => 0.7, 'r' => 0.7, 't' => 0.75, 'b' => 0.75];
        $orient = $sh['orient'] ?? 'portrait';
        $hasFit = isset($sh['fitToWidth']) || isset($sh['fitToHeight']);
        $sheetPrXml = $hasFit ? '<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>' : '';
        $fitAttrs = $hasFit
            ? ' fitToWidth="' . (int)($sh['fitToWidth'] ?? 1) . '" fitToHeight="' . (int)($sh['fitToHeight'] ?? 0) . '"'
            : '';
        $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . $sheetPrXml
            . $colsXml
            . '<sheetData>' . $rowsXml . '</sheetData>'
            . $mergesXml
            . '<pageMargins left="' . $m['l'] . '" right="' . $m['r'] . '" top="' . $m['t'] . '" bottom="' . $m['b'] . '" header="0.3" footer="0.3"/>'
            . '<pageSetup paperSize="9" orientation="' . $orient . '"' . $fitAttrs . '/>'
            . '</worksheet>';
        $zip->addFromString("xl/worksheets/sheet{$n}.xml", $sheetXml);
    }

    $zip->close();
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $downloadName . '"');
    header('Content-Length: ' . filesize($tmp));
    header('Cache-Control: no-store, no-cache, must-revalidate');
    readfile($tmp);
    @unlink($tmp);
    exit;
}

// =========================================================================
// DISPATCH EXPORT BY DOCUMENT TYPE
// =========================================================================
if ($docType === 'nota_kabalmon') {
    $tpl = $tplDir . '/1. NOTA DINAS KABALMON.docx';
    $repl = [
        '/BALMON.64/SP.03.03/10/2026' => '/BALMON.64/SP.03.03/' . $ctx['month_num'] . '/' . $ctx['year'],
        '150/BALMON.64/KP.01.06/10/2026' => $ctx['spt_number'],
        '09 Oktober 2026' => $ctx['spt_date_id'],
        '20 Oktober 2026' => $ctx['nota_date_id'],
        '11 s.d. 15 Oktober 2026' => $ctx['date_range_dot'],
        'Kabupaten Mahakam Ulu' => $ctx['location'],
        'TA. 2026' => 'TA. ' . $ctx['year'],
    ];
    sfrCloneAndSendDocx($tpl, "1_NOTA_DINAS_KABALMON_{$safeLoc}_{$safeCode}.docx", $repl);
}

if ($docType === 'nota_katim') {
    $tpl = $tplDir . '/2. NOTA DINAS KATIM.docx';
    $repl = [
        '150/BALMON.64/KP.01.06/10/2026' => $ctx['spt_number'],
        '09 Oktober 2026' => $ctx['spt_date_id'],
        '20 Oktober 2026' => $ctx['nota_date_id'],
        '11 s.d. 15 Oktober 2026' => $ctx['date_range_dot'],
        'Kabupaten Mahakam Ulu' => $ctx['location'],
        'TA. 2026' => 'TA. ' . $ctx['year'],
        'Andreo Yustiantoro Anjaya' => $ctx['katim_name'],
    ];
    sfrCloneAndSendDocx($tpl, "2_NOTA_DINAS_KATIM_{$safeLoc}_{$safeCode}.docx", $repl);
}

if ($docType === 'laporan') {
    $matches = glob($tplDir . '/3. LAPORAN*.docx');
    $tpl = !empty($matches) ? $matches[0] : '';
    $repl = [
        'DI KABUPATEN MAHAKAM ULU' => 'DI ' . $ctx['location_upper'],
        'TANGGAL 11 S/D 15 OKTOBER 2026' => 'TANGGAL ' . $ctx['date_range_slash'],
        'Kabupaten Mahakam Ulu' => $ctx['location'],
        '11 s.d 15 Oktober 2026' => $ctx['date_range_dot'],
        '11 s.d. 15 Oktober 2026' => $ctx['date_range_dot'],
        '150/BALMON.64/KP.01.06/10/2026' => $ctx['spt_number'],
        '09 Oktober 2026' => $ctx['spt_date_id'],
        '20 Oktober 2026' => $ctx['nota_date_id'],
        'Tahun 2026.' => 'Tahun ' . $ctx['year'] . '.',
        'G6FM+VQP Ujoh Bilang, Kabupaten Mahakam Ulu, Kalimantan Timur (Koordinat: 0°31\'29.0"S 115°14\'04.1").' => $ctx['location'] . ', Kalimantan Timur (Koordinat: ' . $ctx['coord_dms'] . ').',
        'yaitu sebesar 261.700 MHz dari total bandwidth yang tersedia sebesar 1106 MHz atau sebesar 23.66%.' => 'yaitu sebesar ' . number_format((float)$ctx['fbo_total_occ'], 3, '.', '') . ' MHz dari total bandwidth yang tersedia sebesar ' . number_format((float)$ctx['fbo_total_bw'], 0, '.', '') . ' MHz atau sebesar ' . number_format((float)$ctx['fbo_avg_pct'], 2, '.', '') . '%.',
        'subservis Selular, Broadbandr 2,3 GHz sebesar 46.45%.' => 'subservis ' . $ctx['fbo_max_band'] . ' sebesar ' . number_format((float)$ctx['fbo_max_pct'], 2, '.', '') . '%.',
        '29 frekuensi termonitor dengan 29 teridentifikasi sehingga tingkat identifikasi terhadap frekuensi termonitor sebesar 100 % dan data target termonitor sebesar 13 atau 100%.' => $ctx['freq_monitored'] . ' frekuensi termonitor dengan ' . $ctx['freq_identified'] . ' teridentifikasi sehingga tingkat identifikasi terhadap frekuensi termonitor sebesar ' . $ctx['ident_pct'] . ' % dan data target termonitor sebesar ' . $ctx['target_mon_cnt'] . ' atau ' . $ctx['target_mon_pct'] . '%.',
    ];
    // Replace default 4 officer names if report has custom officers
    $defOffs = ['Andreo Yustiantoro Anjaya', 'Erlangga Hari Prasetyo', 'Tantowi Pahala Hamonangan Sianipar', 'Andri Yanto'];
    $defShort = ['Andreo Yustiantoro A', 'Erlangga Hari P', 'Tantowi Pahala H S', 'Andri Yanto'];
    foreach ($defOffs as $oi => $dName) {
        if (!empty($ctx['officers'][$oi])) {
            $repl[$dName] = $ctx['officers'][$oi];
            $repl[$defShort[$oi]] = $ctx['officers'][$oi];
        }
    }
    sfrCloneAndSendDocx($tpl, "3_LAPORAN_PEMANTAUAN_SFR_{$safeLoc}_{$safeCode}.docx", $repl, $ctx);
}

if ($docType === 'analisa_okupansi') {
    $buildFboSheet = function (string $title, array $fboList, float $totOcc, float $totBw, float $avgPct): array {
        $rows = [];
        $rows[2] = [
            2 => ['v' => 'No', 's' => 2],
            3 => ['v' => 'Sub Service', 's' => 2],
            4 => ['v' => 'Freq Span (MHz)', 's' => 2],
            5 => ['v' => '', 's' => 2],
            6 => ['v' => "Average Band Occ\n(%)", 's' => 2],
            7 => ['v' => "Available BW\n(MHz)", 's' => 2],
            8 => ['v' => "Occupied\nSpectrum (MHz)", 's' => 2],
        ];
        $rows[3] = [
            2 => ['v' => '', 's' => 2], 3 => ['v' => '', 's' => 2],
            4 => ['v' => 'Lower', 's' => 2], 5 => ['v' => 'Upper', 's' => 2],
            6 => ['v' => '', 's' => 2], 7 => ['v' => '', 's' => 2], 8 => ['v' => '', 's' => 2],
        ];
        $rNum = 4;
        foreach ($fboList as $fr) {
            $rows[$rNum] = [
                2 => ['v' => (int)$fr['no'], 's' => 4, 'num' => true],
                3 => ['v' => $fr['name'], 's' => 3],
                4 => ['v' => (int)$fr['lower'], 's' => 4, 'num' => true],
                5 => ['v' => (int)$fr['upper'], 's' => 4, 'num' => true],
                6 => ['v' => round((float)$fr['occ_pct'], 2), 's' => 4, 'num' => true],
                7 => ['v' => round((float)$fr['avail_bw'], 1), 's' => 4, 'num' => true],
                8 => ['v' => round((float)$fr['occ_spectrum'], 3), 's' => 4, 'num' => true],
            ];
            $rNum++;
        }
        $rows[19] = [2 => ['v' => 'Total Occupied Spectrum (MHz)', 's' => 5], 3=>['v'=>'','s'=>5], 4=>['v'=>'','s'=>5], 5=>['v'=>'','s'=>5], 6=>['v'=>'','s'=>5], 7 => ['v' => $totOcc, 's' => 5, 'num' => true], 8=>['v'=>'','s'=>5]];
        $rows[20] = [2 => ['v' => 'Total Available Bandwidth (MHz)', 's' => 5], 3=>['v'=>'','s'=>5], 4=>['v'=>'','s'=>5], 5=>['v'=>'','s'=>5], 6=>['v'=>'','s'=>5], 7 => ['v' => $totBw, 's' => 5, 'num' => true], 8=>['v'=>'','s'=>5]];
        $rows[21] = [2 => ['v' => 'Average Spectrum Usage (%)', 's' => 5], 3=>['v'=>'','s'=>5], 4=>['v'=>'','s'=>5], 5=>['v'=>'','s'=>5], 6=>['v'=>'','s'=>5], 7 => ['v' => $avgPct, 's' => 5, 'num' => true], 8=>['v'=>'','s'=>5]];

        return [
            'name'    => substr(preg_replace('/[^A-Za-z0-9 ]/', '', $title), 0, 28) ?: 'OKUPANSI',
            'orient'  => 'portrait',
            'margins' => ['l' => 0.7, 'r' => 0.7, 't' => 0.75, 'b' => 0.75],
            'widths'  => [3, 6, 52, 11, 11, 18, 16, 18],
            'merges'  => ['B2:B3', 'C2:C3', 'D2:E2', 'F2:F3', 'G2:G3', 'H2:H3', 'B19:F19', 'G19:H19', 'B20:F20', 'G20:H20', 'B21:F21', 'G21:H21'],
            'rows'    => $rows,
        ];
    };

    $sheets = [];
    if (($ctx['sfr_sub_type'] ?? '') === 'rutin_transportable' && !empty($ctx['active_fbo_sites'])) {
        foreach ($ctx['active_fbo_sites'] as $siteFbo) {
            $sTitle = str_replace(['KABUPATEN ', 'KOTA '], '', strtoupper((string)($siteFbo['city'] ?? $siteFbo['key'])));
            $sheets[] = $buildFboSheet($sTitle, $siteFbo['fbo_rows'], (float)$siteFbo['total_occ'], (float)$siteFbo['total_bw'], (float)$siteFbo['avg_pct']);
        }
        if (count($ctx['active_fbo_sites']) > 1) {
            $sheets[] = $buildFboSheet('REKAP RATA-RATA', $ctx['fbo_rows'], (float)$ctx['fbo_total_occ'], (float)$ctx['fbo_total_bw'], (float)$ctx['fbo_avg_pct']);
        }
    } else {
        $sheets[] = $buildFboSheet($ctx['city_norm'], $ctx['fbo_rows'], (float)$ctx['fbo_total_occ'], (float)$ctx['fbo_total_bw'], (float)$ctx['fbo_avg_pct']);
    }

    sfrBuildAndSendXlsx("4_ANALISA_OKUPANSI_{$safeLoc}_{$safeCode}.xlsx", $sheets);
}

if ($docType === 'lampiran_rol') {
    // Sheet 1: DATA ROL 24 KOLOM (A4 Landscape, persis 5. LAMPIRAN ROL FIX.xlsx Sheet 1)
    $s1Rows = [];
    $s1Rows[1] = [1 => ['v' => 'LAMPIRAN HASIL MONITORING SPEKTRUM FREKUENSI RADIO', 's' => 1]];
    $s1Rows[2] = [1 => ['v' => 'DI ' . $ctx['location_upper'] . ' TANGGAL ' . $ctx['date_range_slash'], 's' => 1]];
    $hdrs24 = ['No', 'UPT', 'Jenis Stasiun Monitor', 'Tanggal', 'Waktu', 'Band', 'Pita Frekuensi', 'Frekuensi', 'Dinas', 'Sub Service', 'Kelas Emisi', 'Kelas Stasiun', 'Azimuth', 'Level', 'Identifikasi', 'Legalitas', 'Keterangan', 'Provinsi', 'Kab/Kota', 'Kecamatan', 'Kel/Desa', 'Lat', 'Long', 'No SPT'];
    $s1Rows[5] = [];
    foreach ($hdrs24 as $hi => $hLbl) {
        $s1Rows[5][$hi + 1] = ['v' => $hLbl, 's' => 6];
    }
    $rn = 6;
    foreach ($ctx['rol_rows'] as $idx => $rr) {
        $s1Rows[$rn] = [
            1  => ['v' => $idx + 1, 's' => 4, 'num' => true],
            2  => ['v' => $rr['upt'] ?: 'Balai Monitor Kelas I Samarinda', 's' => 3],
            3  => ['v' => $rr['station_type'] ?: 'Jinjing', 's' => 4],
            4  => ['v' => $rr['obs_date'] ?? '', 's' => 4],
            5  => ['v' => $rr['obs_time'] ?? '', 's' => 4],
            6  => ['v' => $rr['band'] ?? '', 's' => 4],
            7  => ['v' => $rr['freq_band'] ?? '', 's' => 3],
            8  => ['v' => is_numeric($rr['frequency']) ? (float)$rr['frequency'] : ($rr['frequency'] ?? ''), 's' => 4, 'num' => is_numeric($rr['frequency'])],
            9  => ['v' => $rr['service'] ?? '', 's' => 3],
            10 => ['v' => $rr['sub_service'] ?? '', 's' => 4],
            11 => ['v' => $rr['emission_class'] ?? '', 's' => 4],
            12 => ['v' => $rr['station_class'] ?? '', 's' => 4],
            13 => ['v' => $rr['azimuth'] ?? '', 's' => 4],
            14 => ['v' => is_numeric($rr['level_db']) ? (float)$rr['level_db'] : ($rr['level_db'] ?? ''), 's' => 4, 'num' => is_numeric($rr['level_db'])],
            15 => ['v' => $rr['identification'] ?? '', 's' => 3],
            16 => ['v' => $rr['legality'] ?? '', 's' => 4],
            17 => ['v' => $rr['notes'] ?? '', 's' => 3],
            18 => ['v' => $rr['province'] ?: 'KALIMANTAN TIMUR', 's' => 3],
            19 => ['v' => $rr['city'] ?: $ctx['city_norm'], 's' => 3],
            20 => ['v' => $rr['district'] ?? '', 's' => 3],
            21 => ['v' => $rr['village'] ?? '', 's' => 3],
            22 => ['v' => is_numeric($rr['latitude']) ? (float)$rr['latitude'] : '', 's' => 4, 'num' => is_numeric($rr['latitude'])],
            23 => ['v' => is_numeric($rr['longitude']) ? (float)$rr['longitude'] : '', 's' => 4, 'num' => is_numeric($rr['longitude'])],
            24 => ['v' => $rr['spt_number'] ?: $ctx['spt_number'], 's' => 3],
        ];
        $rn++;
    }
    // Blok Tanda Tangan Sheet 1 (Kiri: Mengetahui Katim, Kanan: Petugas Pelaksana Kegiatan)
    $s1SigStart = $rn + 1;
    $s1Rows[$s1SigStart] = [
        2  => ['v' => 'Mengetahui,', 's' => 0],
        15 => ['v' => 'Samarinda, ' . $ctx['nota_date_id'], 's' => 0],
    ];
    $s1Rows[$s1SigStart + 1] = [
        2  => ['v' => 'Ketua Tim Kerja Monitoring & Penertiban SFR/APT', 's' => 0],
        15 => ['v' => 'Petugas Pelaksana Kegiatan', 's' => 7],
    ];
    $s1OffRow = $s1SigStart + 2;
    foreach ($ctx['officers'] as $oi => $oName) {
        $s1Rows[$s1OffRow] = [
            15 => ['v' => ($oi + 1) . '. ' . $oName, 's' => 0],
            22 => ['v' => '( ................. )', 's' => 0],
        ];
        $s1OffRow++;
    }
    $s1KatimRow = max($s1SigStart + 6, $s1OffRow - 1);
    if (!isset($s1Rows[$s1KatimRow])) $s1Rows[$s1KatimRow] = [];
    $s1Rows[$s1KatimRow][2] = ['v' => $ctx['katim_name'], 's' => 7];

    // Sheet 2: REKAP KEPATUHAN & LEGALITAS 15 PITA (A4 Landscape, persis 5. LAMPIRAN ROL FIX.xlsx Sheet 2)
    $s2Rows = [];
    $s2Rows[2] = [2 => ['v' => 'REKAPITULASI KEPATUHAN & LEGALITAS HASIL MONITORING DI ' . $ctx['location_upper'], 's' => 1]];
    $s2Rows[4] = [
        2 => ['v' => 'PITA FREKUENSI RADIO', 's' => 2],
        3 => ['v' => 'BERIZIN', 's' => 2],
        4 => ['v' => 'CLEAR', 's' => 2],
        5 => ['v' => 'INTERNASIONAL', 's' => 2],
        6 => ['v' => 'BELUM DIKETAHUI', 's' => 2],
        7 => ['v' => 'OFF AIR', 's' => 2],
        8 => ['v' => 'Grand Total', 's' => 2],
    ];
    $r2 = 5;
    foreach ($ctx['rekap_by_band'] as $rb) {
        $s2Rows[$r2] = [
            2 => ['v' => $rb['label'], 's' => 3],
            3 => ['v' => (int)$rb['berizin'], 's' => 4, 'num' => true],
            4 => ['v' => (int)$rb['clear'], 's' => 4, 'num' => true],
            5 => ['v' => (int)$rb['internasional'], 's' => 4, 'num' => true],
            6 => ['v' => (int)$rb['belum_diketahui'], 's' => 4, 'num' => true],
            7 => ['v' => (int)$rb['off_air'], 's' => 4, 'num' => true],
            8 => ['v' => (int)$rb['total'], 's' => 5, 'num' => true],
        ];
        $r2++;
    }
    $g = $ctx['rekap_grand'];
    $s2Rows[20] = [
        2 => ['v' => 'Grand Total', 's' => 5],
        3 => ['v' => (int)$g['berizin'], 's' => 5, 'num' => true],
        4 => ['v' => (int)$g['clear'], 's' => 5, 'num' => true],
        5 => ['v' => (int)$g['internasional'], 's' => 5, 'num' => true],
        6 => ['v' => (int)$g['belum_diketahui'], 's' => 5, 'num' => true],
        7 => ['v' => (int)$g['off_air'], 's' => 5, 'num' => true],
        8 => ['v' => (int)$g['total'], 's' => 5, 'num' => true],
    ];
    $s2Rows[22] = [
        2 => ['v' => 'Mengetahui,', 's' => 0],
        5 => ['v' => 'Samarinda, ' . $ctx['nota_date_id'], 's' => 0],
    ];
    $s2Rows[23] = [
        2 => ['v' => 'Ketua Tim Kerja Monitoring & Penertiban SFR/APT', 's' => 0],
        5 => ['v' => 'Petugas Pelaksana Kegiatan', 's' => 7],
    ];
    $offRow = 24;
    foreach ($ctx['officers'] as $oi => $oName) {
        $s2Rows[$offRow] = [
            5 => ['v' => ($oi + 1) . '. ' . $oName, 's' => 0],
            8 => ['v' => '( ................. )', 's' => 0],
        ];
        $offRow++;
    }
    $katimRow = max(28, $offRow - 1);
    if (!isset($s2Rows[$katimRow])) $s2Rows[$katimRow] = [];
    $s2Rows[$katimRow][2] = ['v' => $ctx['katim_name'], 's' => 7];

    $shortCity = substr(preg_replace('/[^A-Za-z0-9 ]/', '', $ctx['city_norm']), 0, 20) ?: 'DATA';
    sfrBuildAndSendXlsx("5_LAMPIRAN_ROL_15PITA_{$safeLoc}_{$safeCode}.xlsx", [
        [
            'name'        => $shortCity,
            'orient'      => 'landscape',
            'fitToWidth'  => 1,
            'fitToHeight' => 0,
            'margins'     => ['l' => 0.15, 'r' => 0.15, 't' => 0.5, 'b' => 0.5],
            'widths'      => [5, 28, 12, 12, 10, 7, 38, 11, 20, 14, 10, 10, 8, 9, 30, 13, 14, 18, 20, 18, 18, 12, 12, 26],
            'merges'      => ['A1:X1', 'A2:X2'],
            'rows'        => $s1Rows,
        ],
        [
            'name'        => 'REKAP ' . substr($shortCity, 0, 22),
            'orient'      => 'landscape',
            'fitToWidth'  => 1,
            'fitToHeight' => 1,
            'margins'     => ['l' => 0.24, 'r' => 0.24, 't' => 0.39, 'b' => 0.25],
            'widths'      => [3, 62, 12, 11, 16, 18, 11, 13],
            'merges'      => ['B2:H2'],
            'rows'        => $s2Rows,
        ],
    ]);
}

http_response_code(400);
die('Jenis dokumen tidak dikenal.');
