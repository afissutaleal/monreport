<?php
// includes/newrol_importer.php
// Dedicated parser & importer for New ROL Monthly Downloads and PK Performance Recaps
// Handles:
// 1. Raw New ROL Monthly Cutoff Export (5,000+ rows) -> sfr_newrol_records
// 2. PK Monthly Recap Workbook (Feb-Oct sheets)      -> sfr_pk_monthly_summary
// 3. Summary CSV/Excel (10 Kab/Kota summary)         -> import_history & logs

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/SpreadsheetReader.php';

class NewRolImporter {

    public static function processUpload(string $filePath, string $ext, string $monthName, int $year, string $batchName): array {
        $pdo = getDbConnection();
        $ext = strtolower($ext);

        if ($ext === 'xlsx') {
            return self::processXlsx($pdo, $filePath, $monthName, $year, $batchName);
        } else {
            return self::processCsvOrTable($pdo, $filePath, $ext, $monthName, $year, $batchName);
        }
    }

    private static function processXlsx(PDO $pdo, string $filePath, string $monthName, int $year, string $batchName): array {
        $zip = new ZipArchive();
        if ($zip->open($filePath) !== TRUE) {
            throw new Exception("Tidak dapat membuka berkas XLSX.");
        }

        // 1. Ambil daftar sheet
        $wbContent = $zip->getFromName('xl/workbook.xml');
        $sheetNames = [];
        if ($wbContent) {
            $wbXml = simplexml_load_string($wbContent);
            if (isset($wbXml->sheets->sheet)) {
                foreach ($wbXml->sheets->sheet as $s) {
                    $sheetNames[(string)$s['sheetId']] = (string)$s['name'];
                }
            }
        }

        // 2. Ambil sharedStrings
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

        // Cek tipe berkas:
        // A) Jika memiliki sheet "CAPAIAN PK 2026" atau "OCTOBER" -> Workbook Rekap PK
        // B) Jika memiliki kolom "Pita Frekuensi", "Identifikasi", "Legalitas" -> Raw New ROL Export
        $isPkWorkbook = false;
        foreach ($sheetNames as $sn) {
            if (stripos($sn, 'CAPAIAN PK') !== false || stripos($sn, 'FEBRUARY') !== false || stripos($sn, 'OCTOBER') !== false) {
                $isPkWorkbook = true;
                break;
            }
        }

        if ($isPkWorkbook) {
            $result = self::importPkWorkbook($pdo, $zip, $sheetNames, $sharedStrings, $year);
            $zip->close();
            return $result;
        } else {
            $result = self::importRawNewRol($pdo, $zip, $sharedStrings, $batchName, $monthName, $year);
            $zip->close();
            return $result;
        }
    }

    private static function importPkWorkbook(PDO $pdo, ZipArchive $zip, array $sheetNames, array $sharedStrings, int $year): array {
        $monthMap = [
            'FEBRUARY' => ['num' => 2, 'name' => 'Februari'],
            'MARCH' => ['num' => 3, 'name' => 'Maret'],
            'APRIL' => ['num' => 4, 'name' => 'April'],
            'MAY' => ['num' => 5, 'name' => 'Mei'],
            'JUNE' => ['num' => 6, 'name' => 'Juni'],
            'JULY' => ['num' => 7, 'name' => 'Juli'],
            'AUGUST' => ['num' => 8, 'name' => 'Agustus'],
            'SEPTEMBER' => ['num' => 9, 'name' => 'September'],
            'OCTOBER' => ['num' => 10, 'name' => 'Oktober']
        ];

        $pdo->beginTransaction();
        $pdo->exec("DELETE FROM sfr_pk_monthly_summary WHERE year = $year");

        $stmt = $pdo->prepare("
            INSERT INTO sfr_pk_monthly_summary 
            (year, month_num, month_name, city, isr_total, isr_target, isr_monitored, isr_achieved, band_target, band_monitored, band_achieved, iden_total, iden_target, iden_identified, iden_achieved, pk_achieved)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $totalRows = 0;
        $sheetIndex = 0;
        for ($i = 1; $i <= $zip->numFiles; $i++) {
            $sheetFile = "xl/worksheets/sheet{$i}.xml";
            $content = $zip->getFromName($sheetFile);
            if (!$content) continue;

            $sheetIndex++;
            $sheetNameUpper = strtoupper($sheetNames[$i] ?? '');
            $mInfo = null;
            foreach ($monthMap as $mKey => $info) {
                if (stripos($sheetNameUpper, $mKey) !== false) {
                    $mInfo = $info;
                    break;
                }
            }
            if (!$mInfo) continue;

            $sXml = simplexml_load_string($content);
            $rowNum = 0;
            foreach ($sXml->sheetData->row as $r) {
                $rowNum++;
                if ($rowNum < 5 || $rowNum > 14) continue; // Kab/Kota row 5-14

                $cells = [];
                foreach ($r->c as $c) {
                    $attr = $c->attributes();
                    $ref = preg_replace('/\d+/', '', (string)$attr['r']);
                    $type = isset($attr['t']) ? (string)$attr['t'] : '';
                    $val = isset($c->v) ? (string)$c->v : '';
                    if ($type === 's' && isset($sharedStrings[(int)$val])) {
                        $val = $sharedStrings[(int)$val];
                    }
                    $cells[$ref] = trim($val);
                }

                $city = $cells['A'] ?? '';
                if (empty($city)) continue;

                $isrTotal = (int)($cells['B'] ?? 0);
                $isrTarget = (float)($cells['C'] ?? 0.0);
                $isrMon = (int)($cells['D'] ?? 0);
                $isrAch = (int)($cells['E'] ?? 0);
                $bandTarget = (int)($cells['F'] ?? 15);
                $bandMon = (int)($cells['G'] ?? 0);
                $bandAch = (int)($cells['H'] ?? 0);
                $idenTotal = (int)($cells['I'] ?? 0);
                $idenTarget = (int)($cells['J'] ?? 0);
                $idenIdent = (int)($cells['K'] ?? 0);
                $idenAch = (int)($cells['L'] ?? 0);
                $pkAch = (int)($cells['M'] ?? 0);

                $stmt->execute([
                    $year, $mInfo['num'], $mInfo['name'], $city,
                    $isrTotal, $isrTarget, $isrMon, $isrAch,
                    $bandTarget, $bandMon, $bandAch,
                    $idenTotal, $idenTarget, $idenIdent, $idenAch,
                    $pkAch
                ]);
                $totalRows++;
            }
        }
        $pdo->commit();

        return [
            'type' => 'pk_workbook',
            'imported_rows' => $totalRows,
            'message' => "Workbook Rekapitulasi Capaian PK Tahun $year berhasil diimpor ($totalRows baris pada seluruh bulan)!"
        ];
    }

    private static function importRawNewRol(PDO $pdo, ZipArchive $zip, array $sharedStrings, string $batchName, string $monthName, int $year): array {
        $sheetContent = $zip->getFromName('xl/worksheets/sheet1.xml');
        if (!$sheetContent) {
            throw new Exception("Sheet data New ROL tidak ditemukan.");
        }

        $sXml = simplexml_load_string($sheetContent);

        $pdo->beginTransaction();
        $pdo->exec("DELETE FROM sfr_newrol_records WHERE batch_name = '$batchName'");

        $insertSql = "
            INSERT INTO sfr_newrol_records 
            (batch_name, upt, station_type, obs_date, obs_time, band, freq_band, frequency, service, sub_service, emission_class, station_class, azimuth, level_db, identification, legality, notes, province, city, district, village, latitude, longitude, spt_number, input_date, newrol_id)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ";
        $stmt = $pdo->prepare($insertSql);

        $imported = 0;
        $rowIdx = 0;

        foreach ($sXml->sheetData->row as $r) {
            $rowIdx++;
            if ($rowIdx == 1) continue; // Header

            $cells = [];
            foreach ($r->c as $c) {
                $attr = $c->attributes();
                $ref = preg_replace('/\d+/', '', (string)$attr['r']);
                $type = isset($attr['t']) ? (string)$attr['t'] : '';
                $val = isset($c->v) ? (string)$c->v : '';
                if ($type === 's' && isset($sharedStrings[(int)$val])) {
                    $val = $sharedStrings[(int)$val];
                }
                $cells[$ref] = trim($val);
            }

            $upt = $cells['B'] ?? 'Balai Monitor Kelas I Samarinda';
            $stType = $cells['C'] ?? 'Jinjing';
            $obsDate = $cells['D'] ?? null;
            $obsTime = $cells['E'] ?? null;
            $band = $cells['F'] ?? '';
            $freqBand = $cells['G'] ?? '';
            $frequency = (float)($cells['H'] ?? 0.0);
            $service = $cells['I'] ?? '';
            $subService = $cells['J'] ?? '';
            $emission = $cells['K'] ?? '';
            $stClass = $cells['L'] ?? '';
            $azimuth = isset($cells['M']) && is_numeric($cells['M']) ? (float)$cells['M'] : null;
            $levelDb = isset($cells['N']) && is_numeric($cells['N']) ? (float)$cells['N'] : null;
            $ident = $cells['O'] ?? '';
            $legality = $cells['P'] ?? '';
            $notes = $cells['Q'] ?? ($cells['Z'] ?? '');
            $prov = $cells['R'] ?? 'KALIMANTAN TIMUR';
            $city = $cells['S'] ?? '';
            $dist = $cells['T'] ?? '';
            $vill = $cells['U'] ?? '';
            $lat = isset($cells['V']) && is_numeric($cells['V']) ? (float)$cells['V'] : null;
            $lng = isset($cells['W']) && is_numeric($cells['W']) ? (float)$cells['W'] : null;
            $spt = $cells['X'] ?? '';
            $inputDate = $cells['Y'] ?? null;
            $newrolId = $cells['AA'] ?? '';

            if (empty($freqBand) && empty($city)) continue;

            $stmt->execute([
                $batchName, $upt, $stType, $obsDate, $obsTime,
                $band, $freqBand, $frequency, $service, $subService,
                $emission, $stClass, $azimuth, $levelDb, $ident,
                $legality, $notes, $prov, $city, $dist,
                $vill, $lat, $lng, $spt, $inputDate, $newrolId
            ]);
            $imported++;
        }
        $pdo->commit();

        return [
            'type' => 'raw_newrol',
            'imported_rows' => $imported,
            'message' => "Data pengukuran New ROL berhasil diunggah! Sebanyak $imported rekaman data stasiun tersimpan."
        ];
    }

    private static function processCsvOrTable(PDO $pdo, string $filePath, string $ext, string $monthName, int $year, string $batchName): array {
        $rows = SpreadsheetReader::parseFile($filePath, $ext);
        if (empty($rows)) {
            throw new Exception("Berkas kosong atau tidak dapat dibaca.");
        }

        // Cek header apakah raw New ROL atau summary
        $firstRowStr = strtolower(implode(' ', $rows[0] ?? []));
        if (strpos($firstRowStr, 'frekuensi') !== false && (strpos($firstRowStr, 'legalitas') !== false || strpos($firstRowStr, 'identifikasi') !== false)) {
            // Raw records in CSV
            $pdo->beginTransaction();
            $pdo->exec("DELETE FROM sfr_newrol_records WHERE batch_name = '$batchName'");
            $stmt = $pdo->prepare("
                INSERT INTO sfr_newrol_records 
                (batch_name, upt, station_type, obs_date, obs_time, band, freq_band, frequency, service, sub_service, emission_class, station_class, azimuth, level_db, identification, legality, notes, province, city, district, village, latitude, longitude, spt_number, input_date, newrol_id)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $count = 0;
            for ($i = 1; $i < count($rows); $i++) {
                $r = $rows[$i];
                if (empty($r[6]) && empty($r[18])) continue;
                $stmt->execute([
                    $batchName, $r[1] ?? 'Balai Monitor Kelas I Samarinda', $r[2] ?? 'Jinjing', $r[3] ?? null, $r[4] ?? null,
                    $r[5] ?? '', $r[6] ?? '', (float)($r[7] ?? 0.0), $r[8] ?? '', $r[9] ?? '',
                    $r[10] ?? '', $r[11] ?? '', (float)($r[12] ?? 0.0), (float)($r[13] ?? 0.0), $r[14] ?? '',
                    $r[15] ?? '', $r[16] ?? '', $r[17] ?? 'KALIMANTAN TIMUR', $r[18] ?? '', $r[19] ?? '',
                    $r[20] ?? '', (float)($r[21] ?? 0.0), (float)($r[22] ?? 0.0), $r[23] ?? '', $r[24] ?? null, $r[25] ?? ''
                ]);
                $count++;
            }
            $pdo->commit();
            return [
                'type' => 'raw_newrol_csv',
                'imported_rows' => $count,
                'message' => "Berkas CSV New ROL berhasil diproses ($count baris pengukuran)."
            ];
        }

        return [
            'type' => 'table_generic',
            'imported_rows' => count($rows),
            'message' => "Berkas berhasil diproses (" . count($rows) . " baris)."
        ];
    }
}

