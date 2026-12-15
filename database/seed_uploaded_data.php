<?php
require_once __DIR__ . '/../config/database.php';

$uploadDir = 'C:/Users/adeul/.gemini/antigravity/brain/c1121c37-632f-47aa-8181-cc22d2a3a571/.user_uploaded';
$db = getDbConnection();

// =========================================================================
// PART 1: Import PK Monthly Workbook (media_1794365947619_dbedf1f4.xlsx)
// =========================================================================
$pkFile = $uploadDir . '/media_1794365947619_dbedf1f4.xlsx';
if (file_exists($pkFile)) {
    echo "=== Importing PK Monthly Summary from " . basename($pkFile) . " ===\n";
    $zip = new ZipArchive();
    if ($zip->open($pkFile) === TRUE) {
        // Read shared strings
        $sharedStrings = [];
        $ssContent = $zip->getFromName('xl/sharedStrings.xml');
        if ($ssContent) {
            $xml = simplexml_load_string($ssContent);
            foreach ($xml->si as $val) {
                $t = '';
                if (isset($val->t)) $t = (string)$val->t;
                elseif (isset($val->r)) {
                    foreach ($val->r as $r) $t .= (string)$r->t;
                }
                $sharedStrings[] = $t;
            }
        }

        // Sheet mapping
        $monthSheets = [
            'sheet2.xml' => ['num' => 2, 'name' => 'Februari'],
            'sheet3.xml' => ['num' => 3, 'name' => 'Maret'],
            'sheet4.xml' => ['num' => 4, 'name' => 'April'],
            'sheet5.xml' => ['num' => 5, 'name' => 'Mei'],
            'sheet6.xml' => ['num' => 6, 'name' => 'Juni'],
            'sheet7.xml' => ['num' => 7, 'name' => 'Juli'],
            'sheet8.xml' => ['num' => 8, 'name' => 'Agustus'],
            'sheet9.xml' => ['num' => 9, 'name' => 'September'],
            'sheet10.xml' => ['num' => 10, 'name' => 'Oktober']
        ];

        $db->beginTransaction();
        $db->exec("DELETE FROM sfr_pk_monthly_summary WHERE year = 2026");

        $stmt = $db->prepare("
            INSERT INTO sfr_pk_monthly_summary 
            (year, month_num, month_name, city, isr_total, isr_target, isr_monitored, isr_achieved, band_target, band_monitored, band_achieved, iden_total, iden_target, iden_identified, iden_achieved, pk_achieved)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $totalPkRows = 0;
        foreach ($monthSheets as $sheetFile => $mInfo) {
            $content = $zip->getFromName('xl/worksheets/' . $sheetFile);
            if (!$content) continue;

            $sXml = simplexml_load_string($content);
            $rowNum = 0;
            foreach ($sXml->sheetData->row as $r) {
                $rowNum++;
                // Kab/Kota rows are typically rows 5 through 14
                if ($rowNum < 5 || $rowNum > 14) continue;

                $cells = [];
                foreach ($r->c as $c) {
                    $attr = $c->attributes();
                    $ref = preg_replace('/\d+/', '', (string)$attr['r']); // Column letter: A, B, C...
                    $type = isset($attr['t']) ? (string)$attr['t'] : '';
                    $val = isset($c->v) ? (string)$c->v : '';
                    if ($type === 's' && isset($sharedStrings[(int)$val])) {
                        $val = $sharedStrings[(int)$val];
                    }
                    $cells[$ref] = trim($val);
                }

                $city = isset($cells['A']) ? $cells['A'] : '';
                if (empty($city)) continue;

                $isrTotal = isset($cells['B']) ? (int)$cells['B'] : 0;
                $isrTarget = isset($cells['C']) ? (float)$cells['C'] : 0.0;
                $isrMonitored = isset($cells['D']) ? (int)$cells['D'] : 0;
                $isrAchieved = isset($cells['E']) ? (int)$cells['E'] : 0;
                $bandTarget = isset($cells['F']) ? (int)$cells['F'] : 15;
                $bandMonitored = isset($cells['G']) ? (int)$cells['G'] : 0;
                $bandAchieved = isset($cells['H']) ? (int)$cells['H'] : 0;
                $idenTotal = isset($cells['I']) ? (int)$cells['I'] : 0;
                $idenTarget = isset($cells['J']) ? (int)$cells['J'] : 0;
                $idenIdentified = isset($cells['K']) ? (int)$cells['K'] : 0;
                $idenAchieved = isset($cells['L']) ? (int)$cells['L'] : 0;
                $pkAchieved = isset($cells['M']) ? (int)$cells['M'] : 0;

                $stmt->execute([
                    2026,
                    $mInfo['num'],
                    $mInfo['name'],
                    $city,
                    $isrTotal,
                    $isrTarget,
                    $isrMonitored,
                    $isrAchieved,
                    $bandTarget,
                    $bandMonitored,
                    $bandAchieved,
                    $idenTotal,
                    $idenTarget,
                    $idenIdentified,
                    $idenAchieved,
                    $pkAchieved
                ]);
                $totalPkRows++;
            }
        }
        $db->commit();
        $zip->close();
        echo "Successfully imported $totalPkRows rows into sfr_pk_monthly_summary!\n";
    }
}

// =========================================================================
// PART 2: Import New ROL Records (media_1794365937908_a82329f1.xlsx)
// =========================================================================
$rolFile = $uploadDir . '/media_1794365937908_a82329f1.xlsx';
if (file_exists($rolFile)) {
    echo "=== Importing New ROL Data from " . basename($rolFile) . " ===\n";
    $zip = new ZipArchive();
    if ($zip->open($rolFile) === TRUE) {
        $sharedStrings = [];
        $ssContent = $zip->getFromName('xl/sharedStrings.xml');
        if ($ssContent) {
            $xml = simplexml_load_string($ssContent);
            foreach ($xml->si as $val) {
                $t = '';
                if (isset($val->t)) $t = (string)$val->t;
                elseif (isset($val->r)) {
                    foreach ($val->r as $r) $t .= (string)$r->t;
                }
                $sharedStrings[] = $t;
            }
        }

        $content = $zip->getFromName('xl/worksheets/sheet1.xml');
        if ($content) {
            $sXml = simplexml_load_string($content);

            $db->beginTransaction();
            $batchName = 'New ROL Cutoff 05 Okt 2026';
            $db->exec("DELETE FROM sfr_newrol_records WHERE batch_name = '$batchName'");

            $insertSql = "
                INSERT INTO sfr_newrol_records 
                (batch_name, upt, station_type, obs_date, obs_time, band, freq_band, frequency, service, sub_service, emission_class, station_class, azimuth, level_db, identification, legality, notes, province, city, district, village, latitude, longitude, spt_number, input_date, newrol_id)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ";
            $stmt = $db->prepare($insertSql);

            $importedCount = 0;
            $rowIndex = 0;
            foreach ($sXml->sheetData->row as $r) {
                $rowIndex++;
                if ($rowIndex == 1) continue; // Skip header row

                $cells = [];
                foreach ($r->c as $c) {
                    $attr = $c->attributes();
                    $colRef = preg_replace('/\d+/', '', (string)$attr['r']);
                    $type = isset($attr['t']) ? (string)$attr['t'] : '';
                    $val = isset($c->v) ? (string)$c->v : '';
                    if ($type === 's' && isset($sharedStrings[(int)$val])) {
                        $val = $sharedStrings[(int)$val];
                    }
                    $cells[$colRef] = trim($val);
                }

                // Map columns:
                // B: UPT, C: Jenis Stasiun Monitor, D: Tanggal, E: Waktu, F: Band, G: Pita Frekuensi,
                // H: Frekuensi, I: Dinas, J: Sub Service, K: Kelas Emisi, L: Kelas Stasiun, M: Azimuth,
                // N: Level, O: Identifikasi, P: Legalitas, Q: Keterangan, R: Provinsi, S: Kab/Kota,
                // T: Kecamatan, U: Kel/Desa, V: Lat, W: Long, X: No SPT, Y: Tgl Input, Z: Catatan, AA: id
                $upt = isset($cells['B']) ? $cells['B'] : 'Balai Monitor Kelas I Samarinda';
                $stType = isset($cells['C']) ? $cells['C'] : '';
                $obsDate = isset($cells['D']) ? $cells['D'] : null;
                $obsTime = isset($cells['E']) ? $cells['E'] : null;
                $band = isset($cells['F']) ? $cells['F'] : '';
                $freqBand = isset($cells['G']) ? $cells['G'] : '';
                $frequency = isset($cells['H']) ? (float)$cells['H'] : 0.0;
                $service = isset($cells['I']) ? $cells['I'] : '';
                $subService = isset($cells['J']) ? $cells['J'] : '';
                $emission = isset($cells['K']) ? $cells['K'] : '';
                $stClass = isset($cells['L']) ? $cells['L'] : '';
                $azimuth = isset($cells['M']) && is_numeric($cells['M']) ? (float)$cells['M'] : null;
                $levelDb = isset($cells['N']) && is_numeric($cells['N']) ? (float)$cells['N'] : null;
                $ident = isset($cells['O']) ? $cells['O'] : '';
                $legality = isset($cells['P']) ? $cells['P'] : '';
                $notes = isset($cells['Q']) ? $cells['Q'] : (isset($cells['Z']) ? $cells['Z'] : '');
                $prov = isset($cells['R']) ? $cells['R'] : 'KALIMANTAN TIMUR';
                $city = isset($cells['S']) ? $cells['S'] : '';
                $dist = isset($cells['T']) ? $cells['T'] : '';
                $vill = isset($cells['U']) ? $cells['U'] : '';
                $lat = isset($cells['V']) && is_numeric($cells['V']) ? (float)$cells['V'] : null;
                $lng = isset($cells['W']) && is_numeric($cells['W']) ? (float)$cells['W'] : null;
                $spt = isset($cells['X']) ? $cells['X'] : '';
                $inputDate = isset($cells['Y']) ? $cells['Y'] : null;
                $newrolId = isset($cells['AA']) ? $cells['AA'] : '';

                if (empty($freqBand) && empty($city)) continue;

                $stmt->execute([
                    $batchName,
                    $upt,
                    $stType,
                    $obsDate,
                    $obsTime,
                    $band,
                    $freqBand,
                    $frequency,
                    $service,
                    $subService,
                    $emission,
                    $stClass,
                    $azimuth,
                    $levelDb,
                    $ident,
                    $legality,
                    $notes,
                    $prov,
                    $city,
                    $dist,
                    $vill,
                    $lat,
                    $lng,
                    $spt,
                    $inputDate,
                    $newrolId
                ]);
                $importedCount++;
            }
            $db->commit();
            echo "Successfully imported $importedCount rows into sfr_newrol_records!\n";
        }
        $zip->close();
    }
}

