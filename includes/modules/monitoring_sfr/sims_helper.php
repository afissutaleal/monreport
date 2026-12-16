<?php
// includes/modules/monitoring_sfr/sims_helper.php
// Database SIMS (Portal SIMS Direktorat Layanan) — Schema, Streaming XLSX/CSV Importer, Target ISR Sync, & Stats

if (!function_exists('sfrNormCityName')) {
    function sfrNormCityName(string $city): string {
        $c = strtoupper(trim($city));
        $c = preg_replace('/\s+/', ' ', $c);
        $c = preg_replace('/^(KABUPATEN|KAB\.?)\s+/', '', $c);
        $map = [
            'KUTAI KARTANEGERA' => 'KUTAI KARTANEGARA',
            'KUKAR'             => 'KUTAI KARTANEGARA',
            'KUTIM'             => 'KUTAI TIMUR',
            'KUBAR'             => 'KUTAI BARAT',
            'PPU'               => 'PENAJAM PASER UTARA',
            'MAHULU'            => 'MAHAKAM ULU',
            'SAMARINDA'         => 'KOTA SAMARINDA',
            'BALIKPAPAN'        => 'KOTA BALIKPAPAN',
            'BONTANG'           => 'KOTA BONTANG',
        ];
        return $map[$c] ?? $c;
    }
}

if (!function_exists('sfrNormClientKey')) {
    function sfrNormClientKey(string $name): string {
        $s = strtoupper(trim($name));
        // Normalize punctuation & whitespace for reliable matching between SIMS and Target ISR
        $s = str_replace(['.', ',', '-', '/', '(', ')'], ' ', $s);
        $s = preg_replace('/\s+/', ' ', trim($s));
        return $s;
    }
}

if (!function_exists('sfrNormFreqKey')) {
    function sfrNormFreqKey(string $freq): string {
        $f = trim(str_replace(',', '.', $freq));
        if ($f === '' || !is_numeric($f)) {
            return strtoupper($f);
        }
        return rtrim(rtrim(sprintf('%.6f', (float)$f), '0'), '.');
    }
}

if (!function_exists('sfrEnsureSimsTables')) {
    function sfrEnsureSimsTables(PDO $pdo): void {
        if (!sqlTableExists($pdo, 'sfr_sims_stations')) {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS sfr_sims_stations (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    clnt_id TEXT DEFAULT '',
                    no_simf TEXT DEFAULT '',
                    appl_id TEXT DEFAULT '',
                    site_id TEXT DEFAULT '',
                    clnt_name TEXT DEFAULT '',
                    clnt_norm TEXT DEFAULT '',
                    status_simf TEXT DEFAULT '',
                    service TEXT DEFAULT '',
                    subservice TEXT DEFAULT '',
                    trans_type TEXT DEFAULT '',
                    freq TEXT DEFAULT '',
                    freq_norm TEXT DEFAULT '',
                    freq_pair TEXT DEFAULT '',
                    freq_pair_norm TEXT DEFAULT '',
                    erp_pwr_dbm TEXT DEFAULT '',
                    bwidth TEXT DEFAULT '',
                    bhp REAL DEFAULT 0,
                    stn_name TEXT DEFAULT '',
                    stn_addr TEXT DEFAULT '',
                    callsign TEXT DEFAULT '',
                    latitude REAL DEFAULT 0,
                    longitude REAL DEFAULT 0,
                    curr_lic_num TEXT DEFAULT '',
                    licence_date TEXT DEFAULT '',
                    validity_date TEXT DEFAULT '',
                    masa_laku TEXT DEFAULT '',
                    city TEXT DEFAULT '',
                    district TEXT DEFAULT '',
                    village TEXT DEFAULT '',
                    province TEXT DEFAULT '',
                    stasiun_lawan TEXT DEFAULT '',
                    tgl_query TEXT DEFAULT '',
                    is_target_isr INTEGER DEFAULT 0,
                    target_status TEXT DEFAULT ''
                )
            ");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_sims_city ON sfr_sims_stations(city)");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_sims_service ON sfr_sims_stations(service)");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_sims_status ON sfr_sims_stations(status_simf)");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_sims_target ON sfr_sims_stations(is_target_isr, target_status)");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_sims_coords ON sfr_sims_stations(latitude, longitude)");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_sims_match ON sfr_sims_stations(city, clnt_norm, freq_norm)");
        }

        if (!sqlTableExists($pdo, 'sfr_sims_imports')) {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS sfr_sims_imports (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    filename TEXT NOT NULL,
                    tgl_query TEXT DEFAULT '',
                    total_rows INTEGER DEFAULT 0,
                    granted_count INTEGER DEFAULT 0,
                    canceled_count INTEGER DEFAULT 0,
                    other_count INTEGER DEFAULT 0,
                    with_coords INTEGER DEFAULT 0,
                    distinct_sites INTEGER DEFAULT 0,
                    target_matched INTEGER DEFAULT 0,
                    uploaded_by TEXT DEFAULT '',
                    notes TEXT DEFAULT '',
                    imported_at TEXT DEFAULT (datetime('now', '+8 hours'))
                )
            ");
        }
    }
}

if (!function_exists('sfrColRefToIdx')) {
    function sfrColRefToIdx(string $ref): int {
        $letters = preg_replace('/[0-9]/', '', $ref);
        $idx = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $idx = $idx * 26 + (ord(strtoupper($letters[$i])) - 64);
        }
        return max(0, $idx - 1);
    }
}

if (!function_exists('sfrDmsToDecimal')) {
    function sfrDmsToDecimal($deg, $min, $sec, $dir): ?float {
        if ($deg === '' || !is_numeric($deg)) return null;
        $val = abs((float)$deg) + (is_numeric($min) ? abs((float)$min) / 60.0 : 0.0) + (is_numeric($sec) ? abs((float)$sec) / 3600.0 : 0.0);
        $d = strtoupper(trim((string)$dir));
        if ($d === 'S' || $d === 'W' || (float)$deg < 0) {
            $val = -$val;
        }
        return $val;
    }
}

/**
 * Sync is_target_isr and target_status ('v' or 'x') on sfr_sims_stations from sfr_target_isr.
 * Matches exact (city + normalized client + freq/freq_pair), with fallback to (city + normalized client)
 * for any remaining unmatched target entries that have matching service.
 */
if (!function_exists('sfrSyncSimsTargetFlags')) {
    function sfrSyncSimsTargetFlags(PDO $pdo): int {
        sfrEnsureSimsTables($pdo);

        $hasTargetTable = sqlTableExists($pdo, 'sfr_target_isr');
        if (!$hasTargetTable) {
            return 0;
        }

        $targets = $pdo->query("SELECT kab_kota, dinas, client, LOWER(termonitor) AS t, freq, freq_pair FROM sfr_target_isr")->fetchAll(PDO::FETCH_ASSOC);
        if (empty($targets)) {
            $pdo->exec("UPDATE sfr_sims_stations SET is_target_isr = 0, target_status = ''");
            return 0;
        }

        // Map (city|clnt_norm|freq_norm) => 'v' or 'x' (prefer 'v' if multiple)
        $exactMap = [];
        $cityClientDinasMap = [];
        foreach ($targets as $tr) {
            $city = sfrNormCityName($tr['kab_kota'] ?? '');
            $cl   = sfrNormClientKey($tr['client'] ?? '');
            $din  = strtoupper(trim((string)($tr['dinas'] ?? '')));
            $st   = ($tr['t'] === 'v') ? 'v' : 'x';
            $f1   = sfrNormFreqKey($tr['freq'] ?? '');
            $f2   = sfrNormFreqKey($tr['freq_pair'] ?? '');

            if ($f1 !== '') {
                $k = "$city|$cl|$f1";
                if (!isset($exactMap[$k]) || $st === 'v') $exactMap[$k] = $st;
            }
            if ($f2 !== '') {
                $k2 = "$city|$cl|$f2";
                if (!isset($exactMap[$k2]) || $st === 'v') $exactMap[$k2] = $st;
            }
            $kcd = "$city|$cl|$din";
            if (!isset($cityClientDinasMap[$kcd]) || $st === 'v') {
                $cityClientDinasMap[$kcd] = $st;
            }
        }

        $pdo->beginTransaction();
        try {
            $pdo->exec("UPDATE sfr_sims_stations SET is_target_isr = 0, target_status = ''");

            $stmtSel = $pdo->query("SELECT id, city, clnt_norm, service, freq_norm, freq_pair_norm FROM sfr_sims_stations");
            $stmtUpd = $pdo->prepare("UPDATE sfr_sims_stations SET is_target_isr = 1, target_status = ? WHERE id = ?");

            $matched = 0;
            while ($row = $stmtSel->fetch(PDO::FETCH_ASSOC)) {
                $city = $row['city'];
                $cl   = $row['clnt_norm'];
                $f1   = $row['freq_norm'];
                $f2   = $row['freq_pair_norm'];

                $foundStatus = null;
                if ($f1 !== '' && isset($exactMap["$city|$cl|$f1"])) {
                    $foundStatus = $exactMap["$city|$cl|$f1"];
                } elseif ($f2 !== '' && isset($exactMap["$city|$cl|$f2"])) {
                    $foundStatus = $exactMap["$city|$cl|$f2"];
                }

                if ($foundStatus !== null) {
                    $stmtUpd->execute([$foundStatus, $row['id']]);
                    $matched++;
                }
            }
            $pdo->commit();
            return $matched;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }
}

/**
 * Stream-import Portal SIMS Excel (.xlsx) or CSV (.csv) directly into SQLite sfr_sims_stations.
 * Uses XMLReader streaming (~14MB peak RAM for 17k+ rows / 54MB XML).
 */
if (!function_exists('sfrImportSimsFromFile')) {
    function sfrImportSimsFromFile(PDO $pdo, string $filePath, string $ext = 'xlsx', string $originalFilename = '', string $uploadedBy = '', string $notes = ''): array {
        @ini_set('memory_limit', '512M');
        @set_time_limit(180);

        sfrEnsureSimsTables($pdo);
        $ext = strtolower(trim($ext));
        if (!file_exists($filePath)) {
            throw new Exception("Berkas SIMS tidak ditemukan: " . basename($filePath));
        }

        $insertSql = "
            INSERT INTO sfr_sims_stations (
                clnt_id, no_simf, appl_id, site_id, clnt_name, clnt_norm,
                status_simf, service, subservice, trans_type,
                freq, freq_norm, freq_pair, freq_pair_norm,
                erp_pwr_dbm, bwidth, bhp, stn_name, stn_addr, callsign,
                latitude, longitude, curr_lic_num, licence_date, validity_date, masa_laku,
                city, district, village, province, stasiun_lawan, tgl_query
            ) VALUES (
                ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?,
                ?, ?, ?, ?,
                ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?, ?
            )
        ";

        $resolveColumns = function (array $headerRow): array {
            $map = [];
            foreach ($headerRow as $idx => $name) {
                $k = strtoupper(trim((string)$name));
                $k = preg_replace('/\s+/', '_', $k);
                $map[$k] = $idx;
            }
            $pick = function (array $aliases) use ($map) {
                foreach ($aliases as $a) {
                    if (isset($map[$a])) return $map[$a];
                }
                return null;
            };
            return [
                'clnt_id'       => $pick(['CLNT_ID', 'CLIENT_ID']),
                'no_simf'       => $pick(['NO_SIMF', 'SIMF_NO']),
                'appl_id'       => $pick(['APPL_ID']),
                'site_id'       => $pick(['SITE_ID']),
                'clnt_name'     => $pick(['CLNT_NAME', 'CLIENT_NAME', 'CLIENT', 'NAMA_KLIEN', 'PEMILIK']),
                'status_simf'   => $pick(['STATUS_SIMF', 'STATUS', 'STATUS_ISR']),
                'service'       => $pick(['SERVICE', 'DINAS']),
                'subservice'    => $pick(['SUBSERVICE', 'SUB_SERVICE', 'SUB_DINAS']),
                'trans_type'    => $pick(['TRANS_TYPE']),
                'freq'          => $pick(['FREQ', 'FREKUENSI', 'TX_FREQ']),
                'freq_pair'     => $pick(['FREQ_PAIR', 'RX_FREQ']),
                'erp_pwr_dbm'   => $pick(['ERP_PWR_DBM', 'ERP']),
                'bwidth'        => $pick(['BWIDTH', 'BANDWIDTH']),
                'bhp'           => $pick(['BHP']),
                'stn_name'      => $pick(['STN_NAME', 'STATION_NAME', 'NAMA_STASIUN']),
                'stn_addr'      => $pick(['STN_ADDR', 'ALAMAT_STASIUN', 'ADDRESS']),
                'callsign'      => $pick(['CALLSIGN', 'CALL_SIGN']),
                'sid_lat'       => $pick(['SID_LAT', 'LATITUDE', 'LAT']),
                'sid_long'      => $pick(['SID_LONG', 'LONGITUDE', 'LONG', 'LNG']),
                'lat_deg'       => $pick(['LAT_DEG']),
                'lat_min'       => $pick(['LAT_MIN']),
                'lat_sec'       => $pick(['LAT_SEC']),
                'lat_dir'       => $pick(['LAT_DIR_IND']),
                'long_deg'      => $pick(['LONG_DEG']),
                'long_min'      => $pick(['LONG_MIN']),
                'long_sec'      => $pick(['LONG_SEC']),
                'long_dir'      => $pick(['LONG_DIR_IND']),
                'curr_lic_num'  => $pick(['CURR_LIC_NUM', 'NO_ISR', 'LICENCE_NO']),
                'licence_date'  => $pick(['LICENCE_DATE']),
                'validity_date' => $pick(['VALIDITY_DATE']),
                'masa_laku'     => $pick(['MASA_LAKU']),
                'city'          => $pick(['CITY', 'KAB/KOTA', 'KAB_KOTA', 'KOTA']),
                'district'      => $pick(['DISTRICT', 'KECAMATAN']),
                'village'       => $pick(['VILLAGE', 'KELURAHAN', 'DESA']),
                'province'      => $pick(['PROVINCE', 'PROVINSI']),
                'stasiun_lawan' => $pick(['STASIUN_LAWAN']),
                'tgl_query'     => $pick(['TGL_QUERY', 'QUERY_DATE']),
            ];
        };

        $stats = [
            'total'          => 0,
            'granted'        => 0,
            'canceled'       => 0,
            'other'          => 0,
            'with_coords'    => 0,
            'distinct_sites' => 0,
            'target_matched' => 0,
            'tgl_query'      => '',
        ];
        $siteKeys = [];

        $processRow = function (array $vals, array $cols, PDOStatement $stmt) use (&$stats, &$siteKeys): void {
            $g = fn(string $key): string => ($cols[$key] !== null && isset($vals[$cols[$key]])) ? trim((string)$vals[$cols[$key]]) : '';

            $cityRaw = $g('city');
            $clntName = $g('clnt_name');
            $stnName = $g('stn_name');
            $freq = $g('freq');
            if ($cityRaw === '' && $clntName === '' && $stnName === '' && $freq === '') {
                return;
            }

            $city = sfrNormCityName($cityRaw);
            $status = $g('status_simf');
            $service = $g('service');
            $subservice = $g('subservice');
            $freqPair = $g('freq_pair');
            $tglQuery = $g('tgl_query');
            if ($tglQuery !== '' && $stats['tgl_query'] === '') {
                $stats['tgl_query'] = $tglQuery;
            }

            // Parse coordinates (SID_LAT/SID_LONG primary, DMS fallback)
            $latRaw = str_replace(',', '.', $g('sid_lat'));
            $lngRaw = str_replace(',', '.', $g('sid_long'));
            $lat = (is_numeric($latRaw) && (float)$latRaw != 0.0) ? (float)$latRaw : null;
            $lng = (is_numeric($lngRaw) && (float)$lngRaw != 0.0) ? (float)$lngRaw : null;

            if ($lat === null) {
                $lat = sfrDmsToDecimal($g('lat_deg'), $g('lat_min'), $g('lat_sec'), $g('lat_dir'));
            }
            if ($lng === null) {
                $lng = sfrDmsToDecimal($g('long_deg'), $g('long_min'), $g('long_sec'), $g('long_dir'));
            }

            // Validate reasonable bounds for Indonesia (-12..7 lat, 94..142 lng)
            if ($lat !== null && $lng !== null && $lat >= -12.0 && $lat <= 7.0 && $lng >= 94.0 && $lng <= 142.0) {
                $stats['with_coords']++;
                $siteKeys[round($lat, 4) . ',' . round($lng, 4)] = true;
            } else {
                $lat = 0.0;
                $lng = 0.0;
            }

            $bhpRaw = str_replace(',', '.', $g('bhp'));
            $bhpVal = is_numeric($bhpRaw) ? (float)$bhpRaw : 0.0;

            $stmt->execute([
                $g('clnt_id'),
                $g('no_simf'),
                $g('appl_id'),
                $g('site_id'),
                $clntName,
                sfrNormClientKey($clntName),
                $status,
                $service,
                $subservice,
                $g('trans_type'),
                $freq,
                sfrNormFreqKey($freq),
                $freqPair,
                sfrNormFreqKey($freqPair),
                $g('erp_pwr_dbm'),
                $g('bwidth'),
                $bhpVal,
                $stnName,
                $g('stn_addr'),
                $g('callsign'),
                $lat,
                $lng,
                $g('curr_lic_num'),
                $g('licence_date'),
                $g('validity_date'),
                $g('masa_laku'),
                $city,
                $g('district'),
                $g('village'),
                $g('province'),
                $g('stasiun_lawan'),
                $tglQuery,
            ]);

            $stats['total']++;
            if (stripos($status, 'Cancel') !== false) {
                $stats['canceled']++;
            } elseif (stripos($status, 'Granted') !== false) {
                $stats['granted']++;
            } else {
                $stats['other']++;
            }
        };

        $pdo->beginTransaction();
        try {
            $pdo->exec("DELETE FROM sfr_sims_stations");
            $stmt = $pdo->prepare($insertSql);

            if ($ext === 'csv') {
                $fh = fopen($filePath, 'r');
                if (!$fh) throw new Exception("Tidak dapat membuka berkas CSV SIMS.");

                $firstLine = fgets($fh);
                if ($firstLine === false) {
                    fclose($fh);
                    throw new Exception("Berkas CSV SIMS kosong.");
                }
                // Strip UTF-8 BOM
                $firstLine = preg_replace('/^\xEF\xBB\xBF/', '', $firstLine);
                $comma = substr_count($firstLine, ',');
                $semi  = substr_count($firstLine, ';');
                $tab   = substr_count($firstLine, "\t");
                $delim = ',';
                if ($semi > $comma && $semi > $tab) $delim = ';';
                elseif ($tab > $comma && $tab > $semi) $delim = "\t";

                $headers = str_getcsv($firstLine, $delim);
                $cols = $resolveColumns($headers);
                if ($cols['clnt_name'] === null && $cols['city'] === null && $cols['freq'] === null) {
                    fclose($fh);
                    throw new Exception("Kolom standar Portal SIMS (CLNT_NAME / CITY / FREQ / SID_LAT / SID_LONG) tidak ditemukan di header CSV.");
                }

                while (($row = fgetcsv($fh, 0, $delim)) !== false) {
                    if (count($row) === 1 && trim((string)$row[0]) === '') continue;
                    $processRow($row, $cols, $stmt);
                }
                fclose($fh);
            } else {
                if (!class_exists('ZipArchive') || !class_exists('XMLReader')) {
                    throw new Exception("Ekstensi PHP ZipArchive/XMLReader diperlukan untuk membaca berkas .xlsx.");
                }
                $zip = new ZipArchive();
                if ($zip->open($filePath) !== true) {
                    throw new Exception("Tidak dapat membuka berkas XLSX SIMS. Pastikan format berkas valid (.xlsx).");
                }

                $sheetEntry = 'xl/worksheets/sheet1.xml';
                if ($zip->locateName($sheetEntry) === false) {
                    $sheetEntry = null;
                    for ($i = 0; $i < $zip->numFiles; $i++) {
                        $st = $zip->statIndex($i);
                        if (preg_match('#^xl/worksheets/sheet\d+\.xml$#i', $st['name'])) {
                            $sheetEntry = $st['name'];
                            break;
                        }
                    }
                }
                if (!$sheetEntry) {
                    $zip->close();
                    throw new Exception("Worksheet tidak ditemukan dalam berkas XLSX.");
                }

                $tmpDir = sys_get_temp_dir() . '/sfr_sims_imp_' . uniqid();
                mkdir($tmpDir, 0777, true);
                $extractList = [$sheetEntry];
                $hasShared = ($zip->locateName('xl/sharedStrings.xml') !== false);
                if ($hasShared) $extractList[] = 'xl/sharedStrings.xml';
                $zip->extractTo($tmpDir, $extractList);
                $zip->close();

                try {
                    // 1. Load shared strings via streaming XMLReader
                    $ss = [];
                    $ssPath = $tmpDir . '/xl/sharedStrings.xml';
                    if ($hasShared && file_exists($ssPath)) {
                        $xr = new XMLReader();
                        $xr->open($ssPath);
                        while ($xr->read()) {
                            if ($xr->nodeType === XMLReader::ELEMENT && $xr->localName === 'si') {
                                $node = @simplexml_load_string($xr->readOuterXML());
                                if ($node) {
                                    if (isset($node->t)) {
                                        $ss[] = (string)$node->t;
                                    } elseif (isset($node->r)) {
                                        $txt = '';
                                        foreach ($node->r as $r) $txt .= (string)$r->t;
                                        $ss[] = $txt;
                                    } else {
                                        $ss[] = '';
                                    }
                                }
                            }
                        }
                        $xr->close();
                    }

                    // 2. Stream worksheet rows
                    $sheetPath = $tmpDir . '/' . $sheetEntry;
                    $xr = new XMLReader();
                    $xr->open($sheetPath);

                    $cols = null;
                    $neededIdx = [];
                    $rowNum = 0;

                    while ($xr->read()) {
                        if ($xr->nodeType === XMLReader::ELEMENT && $xr->localName === 'row') {
                            do {
                                $rowNum++;
                                $rowNode = @simplexml_load_string($xr->readOuterXML());
                                if (!$rowNode) continue;

                                if ($rowNum === 1) {
                                    $headers = [];
                                    foreach ($rowNode->c as $cell) {
                                        $ci = sfrColRefToIdx((string)$cell['r']);
                                        $t = (string)$cell['t'];
                                        $v = isset($cell->v) ? (string)$cell->v : '';
                                        if ($t === 's') $v = $ss[(int)$v] ?? '';
                                        elseif (isset($cell->is->t)) $v = (string)$cell->is->t;
                                        $headers[$ci] = trim($v);
                                    }
                                    $cols = $resolveColumns($headers);
                                    if ($cols['clnt_name'] === null && $cols['city'] === null && $cols['freq'] === null) {
                                        $xr->close();
                                        throw new Exception("Header standar Portal SIMS (CLNT_NAME / CITY / FREQ / SID_LAT / SID_LONG) tidak ditemukan pada baris pertama.");
                                    }
                                    foreach ($cols as $idx) {
                                        if ($idx !== null) $neededIdx[$idx] = true;
                                    }
                                    continue;
                                }

                                $rowVals = [];
                                foreach ($rowNode->c as $cell) {
                                    $ci = sfrColRefToIdx((string)$cell['r']);
                                    if (!isset($neededIdx[$ci])) continue;
                                    $t = (string)$cell['t'];
                                    $v = isset($cell->v) ? (string)$cell->v : '';
                                    if ($t === 's') $v = $ss[(int)$v] ?? '';
                                    elseif (isset($cell->is->t)) $v = (string)$cell->is->t;
                                    $rowVals[$ci] = trim($v);
                                }

                                $processRow($rowVals, $cols, $stmt);
                            } while ($xr->next('row'));
                            break;
                        }
                    }
                    $xr->close();
                } finally {
                    @unlink($tmpDir . '/xl/sharedStrings.xml');
                    @unlink($tmpDir . '/' . $sheetEntry);
                    @rmdir($tmpDir . '/xl/worksheets');
                    @rmdir($tmpDir . '/xl');
                    @rmdir($tmpDir);
                }
            }

            if ($stats['total'] === 0) {
                throw new Exception("Tidak ada baris data SIMS yang valid ditemukan pada berkas.");
            }

            $stats['distinct_sites'] = count($siteKeys);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }

        // Sync with sfr_target_isr
        $stats['target_matched'] = sfrSyncSimsTargetFlags($pdo);

        // Record import history
        $stmtLog = $pdo->prepare("
            INSERT INTO sfr_sims_imports (
                filename, tgl_query, total_rows, granted_count, canceled_count, other_count,
                with_coords, distinct_sites, target_matched, uploaded_by, notes, imported_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, datetime('now', '+8 hours'))
        ");
        $stmtLog->execute([
            $originalFilename ?: basename($filePath),
            $stats['tgl_query'],
            $stats['total'],
            $stats['granted'],
            $stats['canceled'],
            $stats['other'],
            $stats['with_coords'],
            $stats['distinct_sites'],
            $stats['target_matched'],
            $uploadedBy ?: 'Sistem',
            $notes,
        ]);

        return $stats;
    }
}

if (!function_exists('sfrGetSimsSummary')) {
    function sfrGetSimsSummary(PDO $pdo): array {
        sfrEnsureSimsTables($pdo);

        $row = $pdo->query("
            SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN LOWER(status_simf) LIKE '%granted%' AND LOWER(status_simf) NOT LIKE '%cancel%' THEN 1 ELSE 0 END) AS granted,
                SUM(CASE WHEN LOWER(status_simf) LIKE '%cancel%' THEN 1 ELSE 0 END) AS canceled,
                SUM(CASE WHEN latitude != 0 AND longitude != 0 THEN 1 ELSE 0 END) AS with_coords,
                SUM(CASE WHEN is_target_isr = 1 THEN 1 ELSE 0 END) AS target_total,
                SUM(CASE WHEN is_target_isr = 1 AND target_status = 'v' THEN 1 ELSE 0 END) AS target_v,
                SUM(CASE WHEN is_target_isr = 1 AND target_status = 'x' THEN 1 ELSE 0 END) AS target_x,
                MAX(tgl_query) AS tgl_query
            FROM sfr_sims_stations
        ")->fetch(PDO::FETCH_ASSOC) ?: [];

        $distinctSites = (int)$pdo->query("
            SELECT COUNT(*) FROM (
                SELECT 1 FROM sfr_sims_stations
                WHERE latitude != 0 AND longitude != 0
                GROUP BY ROUND(latitude, 4), ROUND(longitude, 4)
            ) AS t
        ")->fetchColumn();

        $services = $pdo->query("
            SELECT service, COUNT(*) AS cnt
            FROM sfr_sims_stations
            WHERE service != ''
            GROUP BY service
            ORDER BY cnt DESC
        ")->fetchAll(PDO::FETCH_ASSOC);

        $cities = $pdo->query("
            SELECT city, COUNT(*) AS cnt
            FROM sfr_sims_stations
            WHERE city != ''
            GROUP BY city
            ORDER BY cnt DESC
        ")->fetchAll(PDO::FETCH_ASSOC);

        $history = $pdo->query("
            SELECT * FROM sfr_sims_imports
            ORDER BY id DESC
            LIMIT 8
        ")->fetchAll(PDO::FETCH_ASSOC);

        $latestImport = $history[0] ?? null;

        return [
            'total'          => (int)($row['total'] ?? 0),
            'granted'        => (int)($row['granted'] ?? 0),
            'canceled'       => (int)($row['canceled'] ?? 0),
            'with_coords'    => (int)($row['with_coords'] ?? 0),
            'distinct_sites' => $distinctSites,
            'target_total'   => (int)($row['target_total'] ?? 0),
            'target_v'       => (int)($row['target_v'] ?? 0),
            'target_x'       => (int)($row['target_x'] ?? 0),
            'tgl_query'      => (string)($latestImport['tgl_query'] ?? ($row['tgl_query'] ?? '')),
            'imported_at'    => (string)($latestImport['imported_at'] ?? ''),
            'filename'       => (string)($latestImport['filename'] ?? ''),
            'services'       => $services,
            'cities'         => $cities,
            'history'        => $history,
        ];
    }
}
