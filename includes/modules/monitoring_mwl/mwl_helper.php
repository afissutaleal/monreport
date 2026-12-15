<?php
// includes/modules/monitoring_mwl/mwl_helper.php
// Helper for Microwavelink Target & Realization (Remote Site & Open Shelter)

require_once __DIR__ . '/../../SpreadsheetReader.php';

if (!function_exists('mwlEnsureSchema')) {
    function mwlEnsureSchema(PDO $pdo): void {
        if (!sqlTableExists($pdo, 'mwl_target_stations')) {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS mwl_target_stations (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    year INTEGER NOT NULL DEFAULT 2026,
                    site_category TEXT NOT NULL,
                    row_no INTEGER,
                    apstard_id TEXT,
                    no_isr TEXT,
                    client_name TEXT,
                    client_id TEXT,
                    stasiun TEXT,
                    stasiun_lawan TEXT,
                    link_id TEXT,
                    longitude REAL,
                    latitude REAL,
                    freq REAL,
                    freq_pair REAL,
                    bandwidth REAL,
                    device_type TEXT,
                    status TEXT,
                    city TEXT,
                    dataset_label TEXT,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
                )
            ");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_mwl_yr_cat ON mwl_target_stations(year, site_category)");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_mwl_yr_cat_st ON mwl_target_stations(year, site_category, status)");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_mwl_yr_city ON mwl_target_stations(year, city)");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_mwl_yr_cli ON mwl_target_stations(year, client_name)");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_mwl_yr_isr ON mwl_target_stations(year, no_isr)");
        }

        if (!sqlTableExists($pdo, 'mwl_import_logs')) {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS mwl_import_logs (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    year INTEGER NOT NULL DEFAULT 2026,
                    site_category TEXT NOT NULL,
                    dataset_label TEXT,
                    source_file TEXT,
                    total_rows INTEGER DEFAULT 0,
                    checked_rows INTEGER DEFAULT 0,
                    pending_rows INTEGER DEFAULT 0,
                    uploaded_by TEXT,
                    uploaded_at DATETIME DEFAULT CURRENT_TIMESTAMP
                )
            ");
        }
    }
}

if (!function_exists('mwlShortClientName')) {
    function mwlShortClientName(string $name): string {
        $u = strtoupper(trim($name));
        if (strpos($u, 'INDOSAT') !== false || $u === 'IOH') return 'IOH';
        if (strpos($u, 'SELULAR') !== false || strpos($u, 'TELKOMSEL') !== false) return 'Telkomsel';
        if (strpos($u, 'XLSMART') !== false || strpos($u, 'XL AXIATA') !== false) return 'XLSmart';
        if (strpos($u, 'TELEKOMUNIKASI INDONESIA') !== false || $u === 'TELKOM') return 'Telkom';
        return trim($name) ?: 'Lainnya';
    }
}

if (!function_exists('mwlClientFilterSql')) {
    function mwlClientFilterSql(string $client): array {
        $norm = mwlShortClientName($client);
        if ($norm === 'Telkom') {
            return ["(UPPER(client_name) LIKE '%TELEKOMUNIKASI INDONESIA%' AND UPPER(client_name) NOT LIKE '%SELULAR%')", []];
        }
        if ($norm === 'IOH') {
            return ["UPPER(client_name) LIKE '%INDOSAT%'", []];
        }
        if ($norm === 'Telkomsel') {
            return ["(UPPER(client_name) LIKE '%SELULAR%' OR UPPER(client_name) LIKE '%TELKOMSEL%')", []];
        }
        if ($norm === 'XLSmart') {
            return ["(UPPER(client_name) LIKE '%XLSMART%' OR UPPER(client_name) LIKE '%XL AXIATA%')", []];
        }
        return ['client_name = ?', [$client]];
    }
}

if (!function_exists('mwlReadXlsxAllSheets')) {
    /**
     * Reads all sheets from an XLSX file using ZipArchive + SimpleXML.
     * Needed because APSTARD exports often put Pivot tables in Sheet2 as the first sheet.
     */
    function mwlReadXlsxAllSheets(string $filePath): array {
        if (!class_exists('ZipArchive')) {
            return ['Sheet1' => SpreadsheetReader::parseXlsx($filePath)];
        }
        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new Exception("Gagal membuka file XLSX. Pastikan file tidak rusak atau terproteksi.");
        }

        $sharedStrings = [];
        $ssXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($ssXml !== false) {
            $xml = @simplexml_load_string($ssXml);
            if ($xml && isset($xml->si)) {
                foreach ($xml->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string)$si->t;
                    } elseif (isset($si->r)) {
                        $text = '';
                        foreach ($si->r as $r) {
                            $text .= (string)$r->t;
                        }
                        $sharedStrings[] = $text;
                    } else {
                        $sharedStrings[] = '';
                    }
                }
            }
        }

        $rels = [];
        $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if ($relsXml !== false) {
            $rxml = @simplexml_load_string($relsXml);
            if ($rxml && isset($rxml->Relationship)) {
                foreach ($rxml->Relationship as $rel) {
                    $rels[(string)$rel['Id']] = (string)$rel['Target'];
                }
            }
        }

        $sheets = [];
        $wbXml = $zip->getFromName('xl/workbook.xml');
        if ($wbXml !== false) {
            $wb = @simplexml_load_string($wbXml);
            if ($wb && isset($wb->sheets->sheet)) {
                foreach ($wb->sheets->sheet as $sh) {
                    $sheetName = (string)$sh['name'];
                    $attrs = $sh->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
                    $rid = (string)($attrs['id'] ?? '');
                    $target = $rels[$rid] ?? '';
                    if ($target === '') continue;
                    $target = ltrim($target, '/');
                    if (strpos($target, 'xl/') !== 0) {
                        $target = 'xl/' . $target;
                    }
                    $sx = $zip->getFromName($target);
                    if ($sx === false) continue;

                    $sxml = @simplexml_load_string($sx);
                    if (!$sxml || !isset($sxml->sheetData->row)) continue;

                    $rows = [];
                    foreach ($sxml->sheetData->row as $rowNode) {
                        $rowCells = [];
                        $currentCol = 0;
                        foreach ($rowNode->c as $cell) {
                            $ref = (string)$cell['r'];
                            $letters = preg_replace('/[0-9]/', '', $ref);
                            $colIdx = 0;
                            $len = strlen($letters);
                            for ($i = 0; $i < $len; $i++) {
                                $colIdx = $colIdx * 26 + (ord(strtoupper($letters[$i])) - ord('A') + 1);
                            }
                            $colIdx = max(0, $colIdx - 1);
                            while ($currentCol < $colIdx) {
                                $rowCells[] = '';
                                $currentCol++;
                            }
                            $type = (string)$cell['t'];
                            $val = '';
                            if (isset($cell->v)) {
                                $raw = (string)$cell->v;
                                if ($type === 's') {
                                    $val = $sharedStrings[(int)$raw] ?? '';
                                } elseif ($type === 'b') {
                                    $val = ($raw === '1') ? 'TRUE' : 'FALSE';
                                } else {
                                    $val = $raw;
                                }
                            } elseif (isset($cell->is->t)) {
                                $val = (string)$cell->is->t;
                            }
                            $rowCells[] = trim($val);
                            $currentCol++;
                        }
                        $hasAny = false;
                        foreach ($rowCells as $cv) {
                            if ($cv !== '') { $hasAny = true; break; }
                        }
                        if ($hasAny) {
                            $rows[] = $rowCells;
                        }
                    }
                    $sheets[$sheetName] = $rows;
                }
            }
        }
        $zip->close();
        return $sheets;
    }
}

if (!function_exists('mwlParseTargetFile')) {
    /**
     * Parses an APSTARD Microwavelink target export (.xlsx / .csv / .xls).
     * Automatically finds the sheet & header row containing NO ISR / STASIUN / STATUS.
     */
    function mwlParseTargetFile(string $filePath, string $extension, ?string $forcedCategory = null): array {
        $ext = strtolower(trim($extension));
        if ($ext === 'xlsx') {
            $sheets = mwlReadXlsxAllSheets($filePath);
        } else {
            $sheets = ['Sheet1' => SpreadsheetReader::parseFile($filePath, $ext)];
        }

        $bestRows = null;
        $headerIdx = -1;
        $colMap = [];
        $datasetLabel = '';

        foreach ($sheets as $sheetName => $rows) {
            $scanLimit = min(15, count($rows));
            for ($i = 0; $i < $scanLimit; $i++) {
                $norm = array_map(function($c) {
                    return strtoupper(preg_replace('/\s+/', ' ', trim((string)$c)));
                }, $rows[$i]);

                $hasIsr = in_array('NO ISR', $norm, true) || in_array('NO_ISR', $norm, true);
                $hasStasiun = in_array('STASIUN', $norm, true) || in_array('NAMA STASIUN', $norm, true);
                $hasStatus = in_array('STATUS', $norm, true);

                if ($hasIsr && $hasStasiun) {
                    $bestRows = $rows;
                    $headerIdx = $i;
                    foreach ($norm as $idx => $h) {
                        $colMap[$h] = $idx;
                    }
                    if ($i > 0 && !empty($rows[0][0])) {
                        $datasetLabel = trim((string)$rows[0][0]);
                    }
                    break 2;
                }
            }
        }

        if ($bestRows === null || $headerIdx < 0) {
            throw new Exception("Header tabel APSTARD (NO ISR, STASIUN, STATUS) tidak ditemukan di dalam file.");
        }

        $category = $forcedCategory;
        if (!$category || !in_array($category, ['remote_site', 'open_shelter'], true)) {
            $probe = strtolower($datasetLabel . ' ' . basename($filePath));
            if (strpos($probe, 'open') !== false && strpos($probe, 'shelter') !== false) {
                $category = 'open_shelter';
            } else {
                $category = 'remote_site';
            }
        }

        $pick = function(array $row, array $candidates, int $fallback = -1) use ($colMap): string {
            foreach ($candidates as $c) {
                if (isset($colMap[$c])) {
                    return trim((string)($row[$colMap[$c]] ?? ''));
                }
            }
            if ($fallback >= 0 && isset($row[$fallback])) {
                return trim((string)$row[$fallback]);
            }
            return '';
        };

        $toFloat = function(string $v): ?float {
            $v = trim(str_replace(',', '.', $v));
            if ($v === '' || !is_numeric($v)) return null;
            return (float)$v;
        };

        $records = [];
        $rowCounter = 0;
        for ($i = $headerIdx + 1; $i < count($bestRows); $i++) {
            $r = $bestRows[$i];
            $noIsr = $pick($r, ['NO ISR', 'NO_ISR'], 2);
            $stasiun = $pick($r, ['STASIUN', 'NAMA STASIUN'], 5);
            if ($noIsr === '' && $stasiun === '') continue;

            $rowCounter++;
            $rawNo = $pick($r, ['NO'], 0);
            $rawStatus = $pick($r, ['STATUS'], 14);
            $stLower = strtolower($rawStatus);
            if (strpos($stLower, 'sudah') !== false || strpos($stLower, 'selesai') !== false || strpos($stLower, 'done') !== false) {
                $status = 'Sudah Diperiksa';
            } else {
                $status = 'Belum Diperiksa';
            }

            $city = strtoupper(preg_replace('/\s+/', ' ', $pick($r, ['KOTA/KAB', 'KAB/KOTA', 'KOTA', 'WILAYAH'], 15)));

            $records[] = [
                'row_no' => is_numeric($rawNo) ? (int)$rawNo : $rowCounter,
                'apstard_id' => $pick($r, ['ID'], 1),
                'no_isr' => $noIsr,
                'client_name' => $pick($r, ['CLIENT NAME', 'OPERATOR', 'CLIENT'], 3),
                'client_id' => $pick($r, ['CLIENT ID'], 4),
                'stasiun' => $stasiun,
                'stasiun_lawan' => $pick($r, ['STASIUN LAWAN'], 6),
                'link_id' => $pick($r, ['LINK ID'], 7),
                'longitude' => $toFloat($pick($r, ['LONGITUDE', 'LNG', 'LON'], 8)),
                'latitude' => $toFloat($pick($r, ['LATITUDE', 'LAT'], 9)),
                'freq' => $toFloat($pick($r, ['FREQ', 'FREKUENSI'], 10)),
                'freq_pair' => $toFloat($pick($r, ['FREQ PAIR'], 11)),
                'bandwidth' => $toFloat($pick($r, ['BANDWIDTH', 'BW'], 12)),
                'device_type' => $pick($r, ['TIPE PERANGKAT', 'PERANGKAT'], 13),
                'status' => $status,
                'city' => $city ?: 'TIDAK DIKETAHUI',
            ];
        }

        if (empty($records)) {
            throw new Exception("Tidak ada baris data stasiun yang valid ditemukan di dalam berkas.");
        }

        if ($datasetLabel === '') {
            $datasetLabel = ($category === 'open_shelter' ? 'Open Shelter' : 'Remote Site') . ' • ' . date('d M Y');
        }

        return [
            'site_category' => $category,
            'dataset_label' => $datasetLabel,
            'records' => $records,
        ];
    }
}

if (!function_exists('mwlReplaceDataset')) {
    function mwlReplaceDataset(
        PDO $pdo,
        int $year,
        string $siteCategory,
        array $records,
        string $datasetLabel,
        string $sourceFile = '',
        string $uploadedBy = 'System'
    ): array {
        mwlEnsureSchema($pdo);
        $checked = 0;
        $pending = 0;

        $pdo->beginTransaction();
        try {
            $del = $pdo->prepare("DELETE FROM mwl_target_stations WHERE year = ? AND site_category = ?");
            $del->execute([$year, $siteCategory]);

            $ins = $pdo->prepare("
                INSERT INTO mwl_target_stations (
                    year, site_category, row_no, apstard_id, no_isr, client_name, client_id,
                    stasiun, stasiun_lawan, link_id, longitude, latitude,
                    freq, freq_pair, bandwidth, device_type, status, city, dataset_label
                ) VALUES (
                    ?, ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?, ?, ?
                )
            ");

            foreach ($records as $rec) {
                $st = $rec['status'] === 'Sudah Diperiksa' ? 'Sudah Diperiksa' : 'Belum Diperiksa';
                if ($st === 'Sudah Diperiksa') $checked++;
                else $pending++;

                $ins->execute([
                    $year,
                    $siteCategory,
                    $rec['row_no'],
                    $rec['apstard_id'],
                    $rec['no_isr'],
                    $rec['client_name'],
                    $rec['client_id'],
                    $rec['stasiun'],
                    $rec['stasiun_lawan'],
                    $rec['link_id'],
                    $rec['longitude'],
                    $rec['latitude'],
                    $rec['freq'],
                    $rec['freq_pair'],
                    $rec['bandwidth'],
                    $rec['device_type'],
                    $st,
                    $rec['city'],
                    $datasetLabel,
                ]);
            }

            $log = $pdo->prepare("
                INSERT INTO mwl_import_logs (year, site_category, dataset_label, source_file, total_rows, checked_rows, pending_rows, uploaded_by)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $log->execute([$year, $siteCategory, $datasetLabel, $sourceFile, count($records), $checked, $pending, $uploadedBy]);

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }

        return [
            'site_category' => $siteCategory,
            'dataset_label' => $datasetLabel,
            'total' => count($records),
            'checked' => $checked,
            'pending' => $pending,
            'pct' => count($records) > 0 ? round(($checked / count($records)) * 100, 1) : 0.0,
        ];
    }
}

if (!function_exists('mwlGetSummaryStats')) {
    function mwlGetSummaryStats(PDO $pdo, int $year = 2026): array {
        mwlEnsureSchema($pdo);

        $emptyCat = [
            'total' => 0, 'checked' => 0, 'pending' => 0, 'pct' => 0.0,
            'unique_sites' => 0, 'cities_count' => 0, 'clients_count' => 0,
            'dataset_label' => '', 'updated_at' => '',
        ];
        $cats = [
            'remote_site' => $emptyCat,
            'open_shelter' => $emptyCat,
        ];

        $stmt = $pdo->prepare("
            SELECT
                site_category,
                COUNT(*) AS total,
                SUM(CASE WHEN status = 'Sudah Diperiksa' THEN 1 ELSE 0 END) AS checked,
                SUM(CASE WHEN status != 'Sudah Diperiksa' THEN 1 ELSE 0 END) AS pending,
                COUNT(DISTINCT ROUND(latitude, 4) || ',' || ROUND(longitude, 4)) AS unique_sites,
                COUNT(DISTINCT city) AS cities_count,
                COUNT(DISTINCT client_name) AS clients_count,
                MAX(dataset_label) AS dataset_label
            FROM mwl_target_stations
            WHERE year = ?
            GROUP BY site_category
        ");
        $stmt->execute([$year]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $k = $row['site_category'];
            if (!isset($cats[$k])) continue;
            $tot = (int)$row['total'];
            $chk = (int)$row['checked'];
            $cats[$k] = [
                'total' => $tot,
                'checked' => $chk,
                'pending' => (int)$row['pending'],
                'pct' => $tot > 0 ? round(($chk / $tot) * 100, 1) : 0.0,
                'unique_sites' => (int)$row['unique_sites'],
                'cities_count' => (int)$row['cities_count'],
                'clients_count' => (int)$row['clients_count'],
                'dataset_label' => (string)$row['dataset_label'],
                'updated_at' => '',
            ];
        }

        // Last import logs per category
        $lStmt = $pdo->prepare("
            SELECT site_category, uploaded_at, source_file
            FROM mwl_import_logs
            WHERE year = ?
            ORDER BY id DESC
        ");
        $lStmt->execute([$year]);
        $seen = [];
        foreach ($lStmt->fetchAll(PDO::FETCH_ASSOC) as $lr) {
            $k = $lr['site_category'];
            if (isset($cats[$k]) && !isset($seen[$k])) {
                $cats[$k]['updated_at'] = $lr['uploaded_at'];
                $seen[$k] = true;
            }
        }

        $totalAll = $cats['remote_site']['total'] + $cats['open_shelter']['total'];
        $checkedAll = $cats['remote_site']['checked'] + $cats['open_shelter']['checked'];
        $pendingAll = $cats['remote_site']['pending'] + $cats['open_shelter']['pending'];

        // Cities breakdown
        $cStmt = $pdo->prepare("
            SELECT
                city,
                COUNT(*) AS total,
                SUM(CASE WHEN status = 'Sudah Diperiksa' THEN 1 ELSE 0 END) AS checked,
                SUM(CASE WHEN site_category = 'remote_site' THEN 1 ELSE 0 END) AS rs_total,
                SUM(CASE WHEN site_category = 'remote_site' AND status = 'Sudah Diperiksa' THEN 1 ELSE 0 END) AS rs_checked,
                SUM(CASE WHEN site_category = 'open_shelter' THEN 1 ELSE 0 END) AS os_total,
                SUM(CASE WHEN site_category = 'open_shelter' AND status = 'Sudah Diperiksa' THEN 1 ELSE 0 END) AS os_checked
            FROM mwl_target_stations
            WHERE year = ?
            GROUP BY city
            ORDER BY total DESC, city ASC
        ");
        $cStmt->execute([$year]);
        $cities = $cStmt->fetchAll(PDO::FETCH_ASSOC);

        // Clients breakdown (merged by canonical operator name, e.g. Telkom Tbk + Telkom PT -> Telkom)
        $clStmt = $pdo->prepare("
            SELECT
                client_name,
                COUNT(*) AS total,
                SUM(CASE WHEN status = 'Sudah Diperiksa' THEN 1 ELSE 0 END) AS checked,
                SUM(CASE WHEN site_category = 'remote_site' THEN 1 ELSE 0 END) AS rs_total,
                SUM(CASE WHEN site_category = 'remote_site' AND status = 'Sudah Diperiksa' THEN 1 ELSE 0 END) AS rs_checked,
                SUM(CASE WHEN site_category = 'open_shelter' THEN 1 ELSE 0 END) AS os_total,
                SUM(CASE WHEN site_category = 'open_shelter' AND status = 'Sudah Diperiksa' THEN 1 ELSE 0 END) AS os_checked
            FROM mwl_target_stations
            WHERE year = ?
            GROUP BY client_name
        ");
        $clStmt->execute([$year]);
        $clientsMap = [];
        foreach ($clStmt->fetchAll(PDO::FETCH_ASSOC) as $cl) {
            $short = mwlShortClientName((string)$cl['client_name']);
            if (!isset($clientsMap[$short])) {
                $clientsMap[$short] = [
                    'client_name' => $short,
                    'short_name'  => $short,
                    'total'       => 0,
                    'checked'     => 0,
                    'rs_total'    => 0,
                    'rs_checked'  => 0,
                    'os_total'    => 0,
                    'os_checked'  => 0,
                ];
            }
            $clientsMap[$short]['total']      += (int)$cl['total'];
            $clientsMap[$short]['checked']    += (int)$cl['checked'];
            $clientsMap[$short]['rs_total']   += (int)$cl['rs_total'];
            $clientsMap[$short]['rs_checked'] += (int)$cl['rs_checked'];
            $clientsMap[$short]['os_total']   += (int)$cl['os_total'];
            $clientsMap[$short]['os_checked'] += (int)$cl['os_checked'];
        }
        $clients = array_values($clientsMap);
        usort($clients, function($a, $b) {
            return $b['total'] <=> $a['total'];
        });

        // Pivot Kab/Kota x Operator (merged by canonical operator name)
        $pStmt = $pdo->prepare("
            SELECT
                site_category,
                city,
                client_name,
                COUNT(*) AS total,
                SUM(CASE WHEN status = 'Sudah Diperiksa' THEN 1 ELSE 0 END) AS checked
            FROM mwl_target_stations
            WHERE year = ?
            GROUP BY site_category, city, client_name
        ");
        $pStmt->execute([$year]);
        $pivotMerged = [];
        foreach ($pStmt->fetchAll(PDO::FETCH_ASSOC) as $pr) {
            $short = mwlShortClientName((string)$pr['client_name']);
            $pk = $pr['site_category'] . '|' . $pr['city'] . '|' . $short;
            if (!isset($pivotMerged[$pk])) {
                $pivotMerged[$pk] = [
                    'site_category' => $pr['site_category'],
                    'city'          => $pr['city'],
                    'client_name'   => $short,
                    'total'         => 0,
                    'checked'       => 0,
                ];
            }
            $pivotMerged[$pk]['total']   += (int)$pr['total'];
            $pivotMerged[$pk]['checked'] += (int)$pr['checked'];
        }
        $pivotRaw = array_values($pivotMerged);

        return [
            'year' => $year,
            'total' => $totalAll,
            'checked' => $checkedAll,
            'pending' => $pendingAll,
            'pct' => $totalAll > 0 ? round(($checkedAll / $totalAll) * 100, 1) : 0.0,
            'remote_site' => $cats['remote_site'],
            'open_shelter' => $cats['open_shelter'],
            'cities' => $cities,
            'clients' => $clients,
            'pivot_raw' => $pivotRaw,
        ];
    }
}
