<?php
// api/sfr_gis_data.php
// JSON API untuk Peta GIS Monitoring SFR:
// - mode=sims              : Database SIMS (Semua Stasiun ISR Portal SIMS)
// - mode=monitoring_15pita : Hasil Monitoring Pemantauan SFR 15 Pita di Semua Kab/Kota
// - action=site_detail     : Detail lengkap frekuensi/sinyal pada 1 titik koordinat (lazy load saat klik marker)

header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/modules/monitoring_sfr/sims_helper.php';

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Unauthorized']);
    exit;
}

$pdo = getDbConnection();
sfrEnsureSimsTables($pdo);

$action = trim((string)($_GET['action'] ?? 'points'));
$mode   = trim((string)($_GET['mode'] ?? 'sims'));
if (!in_array($mode, ['sims', 'monitoring_15pita'], true)) {
    $mode = 'sims';
}

$city         = trim((string)($_GET['city'] ?? ''));
$service      = trim((string)($_GET['service'] ?? ''));
$status       = trim((string)($_GET['status'] ?? 'all'));
$targetStatus = trim((string)($_GET['target_status'] ?? 'all'));
$band         = trim((string)($_GET['band'] ?? ''));
$legality     = trim((string)($_GET['legality'] ?? 'all'));
$subsource    = trim((string)($_GET['subsource'] ?? '15pita')); // '15pita' | 'spt'
$year         = (int)($_GET['year'] ?? 2026);
$month        = isset($_GET['month']) && is_numeric($_GET['month']) ? max(0, min(12, (int)$_GET['month'])) : 0;
$q            = trim((string)($_GET['q'] ?? ''));

function sfrBuildSimsWhere(string $mode, string $city, string $service, string $status, string $targetStatus, string $q): array {
    $where = ['latitude != 0', 'longitude != 0'];
    $params = [];

    if ($mode === 'target_isr') {
        $where[] = 'is_target_isr = 1';
        if ($targetStatus === 'v' || $targetStatus === 'x') {
            $where[] = 'target_status = ?';
            $params[] = $targetStatus;
        }
    }

    if ($city !== '') {
        $where[] = 'city = ?';
        $params[] = sfrNormCityName($city);
    }
    if ($service !== '') {
        $where[] = 'service = ?';
        $params[] = $service;
    }
    if ($status === 'granted') {
        $where[] = "LOWER(status_simf) LIKE '%granted%' AND LOWER(status_simf) NOT LIKE '%cancel%' AND LOWER(status_simf) NOT LIKE '%modification%'";
    } elseif ($status === 'mod') {
        $where[] = "LOWER(status_simf) LIKE '%modification%'";
    } elseif ($status === 'canceled') {
        $where[] = "LOWER(status_simf) LIKE '%cancel%'";
    }
    if ($q !== '') {
        $like = '%' . $q . '%';
        $where[] = '(clnt_name LIKE ? OR stn_name LIKE ? OR freq LIKE ? OR callsign LIKE ? OR curr_lic_num LIKE ? OR district LIKE ? OR subservice LIKE ?)';
        array_push($params, $like, $like, $like, $like, $like, $like, $like);
    }

    return [implode(' AND ', $where), $params];
}

try {
    // =========================================================================
    // ACTION 1: SITE DETAIL (Lazy popup detail when user clicks a map marker)
    // =========================================================================
    if ($action === 'site_detail') {
        $lat = isset($_GET['lat']) ? (float)$_GET['lat'] : 0.0;
        $lng = isset($_GET['lng']) ? (float)$_GET['lng'] : 0.0;

        if ($mode === 'sims' || $mode === 'target_isr') {
            [$wSql, $params] = sfrBuildSimsWhere($mode, $city, $service, $status, $targetStatus, $q);
            $wSql .= ' AND ROUND(latitude, 4) = ROUND(?, 4) AND ROUND(longitude, 4) = ROUND(?, 4)';
            $params[] = $lat;
            $params[] = $lng;

            $stmtCnt = $pdo->prepare("SELECT COUNT(*) FROM sfr_sims_stations WHERE $wSql");
            $stmtCnt->execute($params);
            $totalAtSite = (int)$stmtCnt->fetchColumn();

            $stmtRows = $pdo->prepare("
                SELECT id, clnt_name, stn_name, stn_addr, service, subservice, trans_type,
                       freq, freq_pair, bwidth, erp_pwr_dbm, bhp, callsign,
                       status_simf, curr_lic_num, masa_laku, city, district, village,
                       stasiun_lawan, is_target_isr, target_status, latitude, longitude, tgl_query
                FROM sfr_sims_stations
                WHERE $wSql
                ORDER BY is_target_isr DESC, target_status ASC, clnt_name ASC, CAST(freq AS REAL) ASC
                LIMIT 120
            ");
            $stmtRows->execute($params);
            $rows = $stmtRows->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode([
                'ok'    => true,
                'mode'  => $mode,
                'total' => $totalAtSite,
                'rows'  => $rows,
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        // mode === 'monitoring_15pita'
        $where = ['latitude IS NOT NULL', 'longitude IS NOT NULL', 'ROUND(latitude, 4) = ROUND(?, 4)', 'ROUND(longitude, 4) = ROUND(?, 4)'];
        $params = [$lat, $lng];
        if ($year > 0) {
            $where[] = "strftime('%Y', obs_date) = ?";
            $params[] = (string)$year;
        }
        if ($month > 0) {
            $where[] = "CAST(strftime('%m', obs_date) AS INTEGER) = ?";
            $params[] = $month;
        }
        if ($city !== '') {
            $where[] = 'UPPER(city) = ?';
            $params[] = sfrNormCityName($city);
        }
        if ($band !== '') {
            $where[] = 'freq_band = ?';
            $params[] = $band;
        }
        if ($legality !== '' && $legality !== 'all') {
            if ($legality === 'OFF AIR') {
                $where[] = "UPPER(legality) LIKE 'OFF AIR%'";
            } else {
                $where[] = 'UPPER(legality) = ?';
                $params[] = strtoupper($legality);
            }
        }
        if ($q !== '') {
            $like = '%' . $q . '%';
            $where[] = '(identification LIKE ? OR CAST(frequency AS TEXT) LIKE ? OR freq_band LIKE ? OR district LIKE ? OR spt_number LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like);
        }

        $wSql = implode(' AND ', $where);
        $stmtCnt = $pdo->prepare("SELECT COUNT(*) FROM sfr_newrol_records WHERE $wSql");
        $stmtCnt->execute($params);
        $totalAtSite = (int)$stmtCnt->fetchColumn();

        $stmtBands = $pdo->prepare("
            SELECT freq_band, COUNT(*) AS cnt,
                   SUM(CASE WHEN UPPER(legality) = 'BERIZIN' THEN 1 ELSE 0 END) AS berizin,
                   SUM(CASE WHEN UPPER(legality) = 'CLEAR' THEN 1 ELSE 0 END) AS clear_cnt
            FROM sfr_newrol_records
            WHERE $wSql
            GROUP BY freq_band
            ORDER BY cnt DESC
        ");
        $stmtBands->execute($params);
        $bandSummary = $stmtBands->fetchAll(PDO::FETCH_ASSOC);

        $stmtRows = $pdo->prepare("
            SELECT id, obs_date, obs_time, station_type, band, freq_band, frequency,
                   service, sub_service, level_db, identification, legality,
                   city, district, village, spt_number, latitude, longitude
            FROM sfr_newrol_records
            WHERE $wSql
            ORDER BY obs_date DESC, frequency ASC
            LIMIT 120
        ");
        $stmtRows->execute($params);
        $rows = $stmtRows->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'ok'           => true,
            'mode'         => 'monitoring_15pita',
            'total'        => $totalAtSite,
            'band_summary' => $bandSummary,
            'rows'         => $rows,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // =========================================================================
    // ACTION 2: MAP POINTS + AGGREGATIONS (Modes 1, 2, 3)
    // =========================================================================
    if ($mode === 'sims' || $mode === 'target_isr') {
        [$wSql, $params] = sfrBuildSimsWhere($mode, $city, $service, $status, $targetStatus, $q);

        // Site-level grouped points (super fast on Leaflet Canvas)
        $stmtSites = $pdo->prepare("
            SELECT
                ROUND(latitude, 4) AS lat,
                ROUND(longitude, 4) AS lng,
                city,
                MAX(district) AS district,
                MAX(stn_name) AS stn_name,
                MAX(clnt_name) AS clnt_name,
                MAX(service) AS service,
                MAX(freq) AS sample_freq,
                COUNT(*) AS cnt,
                SUM(CASE WHEN LOWER(status_simf) LIKE '%granted%' AND LOWER(status_simf) NOT LIKE '%cancel%' AND LOWER(status_simf) NOT LIKE '%modification%' THEN 1 ELSE 0 END) AS g_cnt,
                SUM(CASE WHEN LOWER(status_simf) LIKE '%modification%' THEN 1 ELSE 0 END) AS m_cnt,
                SUM(CASE WHEN LOWER(status_simf) LIKE '%cancel%' THEN 1 ELSE 0 END) AS c_cnt,
                SUM(CASE WHEN is_target_isr = 1 AND target_status = 'v' THEN 1 ELSE 0 END) AS tv_cnt,
                SUM(CASE WHEN is_target_isr = 1 AND target_status = 'x' THEN 1 ELSE 0 END) AS tx_cnt
            FROM sfr_sims_stations
            WHERE $wSql
            GROUP BY ROUND(latitude, 4), ROUND(longitude, 4)
        ");
        $stmtSites->execute($params);

        $sites = [];
        $cityAgg = [];
        $totRows = 0; $totGranted = 0; $totMod = 0; $totCanceled = 0; $totTv = 0; $totTx = 0;

        while ($r = $stmtSites->fetch(PDO::FETCH_ASSOC)) {
            $cnt = (int)$r['cnt'];
            $g   = (int)$r['g_cnt'];
            $m   = (int)$r['m_cnt'];
            $c   = (int)$r['c_cnt'];
            $tv  = (int)$r['tv_cnt'];
            $tx  = (int)$r['tx_cnt'];
            $ct  = (string)$r['city'];

            $totRows     += $cnt;
            $totGranted  += $g;
            $totMod      += $m;
            $totCanceled += $c;
            $totTv       += $tv;
            $totTx       += $tx;

            if (!isset($cityAgg[$ct])) {
                $cityAgg[$ct] = ['city' => $ct, 'rows' => 0, 'sites' => 0, 'granted' => 0, 'canceled' => 0, 'tv' => 0, 'tx' => 0];
            }
            $cityAgg[$ct]['rows']     += $cnt;
            $cityAgg[$ct]['sites']    += 1;
            $cityAgg[$ct]['granted']  += ($g + $m);
            $cityAgg[$ct]['canceled'] += $c;
            $cityAgg[$ct]['tv']       += $tv;
            $cityAgg[$ct]['tx']       += $tx;

            // Compact tuple for lean JSON payload:
            // [0:lat, 1:lng, 2:city, 3:district, 4:stn_name, 5:clnt_name, 6:service, 7:sample_freq, 8:cnt, 9:g, 10:m, 11:c, 12:tv, 13:tx]
            $sites[] = [
                (float)$r['lat'],
                (float)$r['lng'],
                $ct,
                (string)$r['district'],
                (string)$r['stn_name'],
                (string)$r['clnt_name'],
                (string)$r['service'],
                (string)$r['sample_freq'],
                $cnt, $g, $m, $c, $tv, $tx
            ];
        }

        usort($cityAgg, fn($a, $b) => $b['rows'] <=> $a['rows']);

        // Latest SIMS import meta
        $latestMeta = $pdo->query("SELECT filename, tgl_query, imported_at, uploaded_by FROM sfr_sims_imports ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC) ?: [];

        // Global (unfiltered by city/service/status) service counts for dropdown context
        $srvWhere = $mode === 'target_isr' ? 'WHERE is_target_isr = 1 AND latitude != 0 AND longitude != 0' : 'WHERE latitude != 0 AND longitude != 0';
        $servicesList = $pdo->query("SELECT service, COUNT(*) AS cnt FROM sfr_sims_stations $srvWhere AND service != '' GROUP BY service ORDER BY cnt DESC")->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'ok'       => true,
            'mode'     => $mode,
            'summary'  => [
                'total_rows'  => $totRows,
                'total_sites' => count($sites),
                'granted'     => $totGranted,
                'mod'         => $totMod,
                'canceled'    => $totCanceled,
                'target_v'    => $totTv,
                'target_x'    => $totTx,
                'tgl_query'   => (string)($latestMeta['tgl_query'] ?? ''),
                'imported_at' => (string)($latestMeta['imported_at'] ?? ''),
                'filename'    => (string)($latestMeta['filename'] ?? ''),
            ],
            'by_city'  => array_values($cityAgg),
            'services' => $servicesList,
            'sites'    => $sites,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // =========================================================================
    // MODE 3: HASIL MONITORING PEMANTAUAN SFR 15 PITA DI SEMUA KAB/KOTA
    // =========================================================================
    if ($subsource === 'spt') {
        // Laporan SPT Lapangan (monitoring_reports category_id = 1)
        $where = ['r.category_id = 1', 'r.latitude IS NOT NULL', 'r.longitude IS NOT NULL'];
        $params = [];
        if ($year > 0) {
            $where[] = "strftime('%Y', r.date_monitored) = ?";
            $params[] = (string)$year;
        }
        if ($q !== '') {
            $like = '%' . $q . '%';
            $where[] = '(r.target_name LIKE ? OR r.location LIKE ? OR r.frequency LIKE ? OR r.report_code LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }
        $wSql = implode(' AND ', $where);
        $stmt = $pdo->prepare("
            SELECT r.id, r.report_code, r.target_name, r.frequency, r.location,
                   r.latitude, r.longitude, r.date_monitored, r.technical_data, u.name AS officer_name
            FROM monitoring_reports r
            LEFT JOIN users u ON r.user_id = u.id
            WHERE $wSql
            ORDER BY r.date_monitored DESC, r.id DESC
        ");
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $sptPoints = [];
        $cityAgg = [];
        $cOk = 0; $cPartek = 0; $cIlegal = 0;
        foreach ($rows as $r) {
            $normCity = sfrNormCityName($r['location'] ?? '');
            // Map location strings like "Kabupaten Kutai Barat" or "Kota Samarinda"
            $loc = (string)$r['location'];
            if (stripos($loc, 'Samarinda') !== false) $normCity = 'KOTA SAMARINDA';
            elseif (stripos($loc, 'Balikpapan') !== false) $normCity = 'KOTA BALIKPAPAN';
            elseif (stripos($loc, 'Kartanegara') !== false || stripos($loc, 'Kukar') !== false) $normCity = 'KUTAI KARTANEGARA';
            elseif (stripos($loc, 'Kutai Timur') !== false || stripos($loc, 'Kutim') !== false) $normCity = 'KUTAI TIMUR';
            elseif (stripos($loc, 'Berau') !== false) $normCity = 'BERAU';
            elseif (stripos($loc, 'Paser') !== false && stripos($loc, 'Penajam') === false) $normCity = 'PASER';
            elseif (stripos($loc, 'Penajam') !== false || stripos($loc, 'PPU') !== false || stripos($loc, 'IKN') !== false) $normCity = 'PENAJAM PASER UTARA';
            elseif (stripos($loc, 'Kutai Barat') !== false || stripos($loc, 'Kubar') !== false) $normCity = 'KUTAI BARAT';
            elseif (stripos($loc, 'Bontang') !== false) $normCity = 'KOTA BONTANG';
            elseif (stripos($loc, 'Mahakam Ulu') !== false || stripos($loc, 'Mahulu') !== false) $normCity = 'MAHAKAM ULU';

            if ($city !== '' && $normCity !== sfrNormCityName($city)) continue;

            $tech = json_decode($r['technical_data'] ?? '{}', true) ?: [];
            $comp = $tech['compliance_status'] ?? 'Sesuai ISR';
            $ctype = 'compliant';
            if (stripos($comp, 'tanpa isr') !== false || stripos($comp, 'ilegal') !== false) { $ctype = 'ilegal'; $cIlegal++; }
            elseif (stripos($comp, 'tidak sesuai') !== false || stripos($comp, 'parameter') !== false) { $ctype = 'partek'; $cPartek++; }
            else { $cOk++; }

            if (!isset($cityAgg[$normCity])) {
                $cityAgg[$normCity] = ['city' => $normCity, 'rows' => 0, 'sites' => 0, 'berizin' => 0, 'clear' => 0, 'off_air' => 0, 'kadaluarsa' => 0, 'bands' => 15];
            }
            $cityAgg[$normCity]['rows']++;
            $cityAgg[$normCity]['sites']++;
            if ($ctype === 'compliant') $cityAgg[$normCity]['berizin']++;

            $sptPoints[] = [
                'id'            => (int)$r['id'],
                'lat'           => (float)$r['latitude'],
                'lng'           => (float)$r['longitude'],
                'report_code'   => $r['report_code'],
                'target_name'   => $r['target_name'],
                'frequency'     => $r['frequency'],
                'location'      => $r['location'],
                'city'          => $normCity,
                'date_monitored'=> date('d M Y', strtotime($r['date_monitored'])),
                'officer_name'  => $r['officer_name'] ?: '-',
                'compliance'    => $comp,
                'ctype'         => $ctype,
                'field_strength'=> $tech['field_strength'] ?? '-',
            ];
        }
        usort($cityAgg, fn($a, $b) => $b['rows'] <=> $a['rows']);

        echo json_encode([
            'ok'        => true,
            'mode'      => 'monitoring_15pita',
            'subsource' => 'spt',
            'summary'   => [
                'total_rows'  => count($sptPoints),
                'total_sites' => count($sptPoints),
                'compliant'   => $cOk,
                'partek'      => $cPartek,
                'ilegal'      => $cIlegal,
                'cities_cnt'  => count($cityAgg),
            ],
            'by_city'   => array_values($cityAgg),
            'spt_points'=> $sptPoints,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Default subsource = '15pita' (sfr_newrol_records + fallback SPT for cities not yet in newrol e.g. Mahakam Ulu)
    $where = ['latitude IS NOT NULL', 'longitude IS NOT NULL', 'latitude != 0', 'longitude != 0'];
    $params = [];
    if ($year > 0) {
        $where[] = "strftime('%Y', obs_date) = ?";
        $params[] = (string)$year;
    }
    if ($month > 0) {
        $where[] = "CAST(strftime('%m', obs_date) AS INTEGER) = ?";
        $params[] = $month;
    }
    if ($city !== '') {
        $where[] = 'UPPER(city) = ?';
        $params[] = sfrNormCityName($city);
    }
    if ($band !== '') {
        $where[] = 'freq_band = ?';
        $params[] = $band;
    }
    if ($legality !== '' && $legality !== 'all') {
        if ($legality === 'OFF AIR') {
            $where[] = "UPPER(legality) LIKE 'OFF AIR%'";
        } else {
            $where[] = 'UPPER(legality) = ?';
            $params[] = strtoupper($legality);
        }
    }
    if ($q !== '') {
        $like = '%' . $q . '%';
        $where[] = '(identification LIKE ? OR CAST(frequency AS TEXT) LIKE ? OR freq_band LIKE ? OR district LIKE ? OR spt_number LIKE ?)';
        array_push($params, $like, $like, $like, $like, $like);
    }
    $wSql = implode(' AND ', $where);

    $stmtSites = $pdo->prepare("
        SELECT
            ROUND(latitude, 4) AS lat,
            ROUND(longitude, 4) AS lng,
            UPPER(city) AS city,
            MAX(district) AS district,
            MAX(village) AS village,
            COUNT(*) AS cnt,
            COUNT(DISTINCT freq_band) AS bands_cnt,
            SUM(CASE WHEN UPPER(legality) = 'BERIZIN' THEN 1 ELSE 0 END) AS berizin,
            SUM(CASE WHEN UPPER(legality) = 'CLEAR' THEN 1 ELSE 0 END) AS clear_cnt,
            SUM(CASE WHEN UPPER(legality) LIKE 'OFF AIR%' THEN 1 ELSE 0 END) AS off_air,
            SUM(CASE WHEN UPPER(legality) = 'KADALUARSA' THEN 1 ELSE 0 END) AS kadaluarsa,
            MAX(obs_date) AS latest_date,
            MAX(spt_number) AS spt_number
        FROM sfr_newrol_records
        WHERE $wSql
        GROUP BY UPPER(city), ROUND(latitude, 4), ROUND(longitude, 4)
        ORDER BY cnt DESC
    ");
    $stmtSites->execute($params);

    $sites = [];
    $cityAgg = [];
    $totRows = 0; $totBerizin = 0; $totClear = 0; $totOffAir = 0; $totKadaluarsa = 0;

    while ($r = $stmtSites->fetch(PDO::FETCH_ASSOC)) {
        $ct = sfrNormCityName((string)$r['city']);
        $cnt = (int)$r['cnt'];
        $ber = (int)$r['berizin'];
        $clr = (int)$r['clear_cnt'];
        $off = (int)$r['off_air'];
        $kad = (int)$r['kadaluarsa'];
        $bc  = (int)$r['bands_cnt'];

        $totRows       += $cnt;
        $totBerizin    += $ber;
        $totClear      += $clr;
        $totOffAir     += $off;
        $totKadaluarsa += $kad;

        if (!isset($cityAgg[$ct])) {
            $cityAgg[$ct] = ['city' => $ct, 'rows' => 0, 'sites' => 0, 'berizin' => 0, 'clear' => 0, 'off_air' => 0, 'kadaluarsa' => 0, 'bands' => 0];
        }
        $cityAgg[$ct]['rows']       += $cnt;
        $cityAgg[$ct]['sites']      += 1;
        $cityAgg[$ct]['berizin']    += $ber;
        $cityAgg[$ct]['clear']      += $clr;
        $cityAgg[$ct]['off_air']    += $off;
        $cityAgg[$ct]['kadaluarsa'] += $kad;
        if ($bc > $cityAgg[$ct]['bands']) $cityAgg[$ct]['bands'] = $bc;

        // Compact tuple for 15-Pita monitoring site:
        // [0:lat, 1:lng, 2:city, 3:district, 4:village, 5:cnt, 6:bands_cnt, 7:berizin, 8:clear, 9:off_air, 10:kadaluarsa, 11:latest_date, 12:spt_number, 13:source]
        $sites[] = [
            (float)$r['lat'],
            (float)$r['lng'],
            $ct,
            (string)$r['district'],
            (string)$r['village'],
            $cnt, $bc, $ber, $clr, $off, $kad,
            (string)$r['latest_date'],
            (string)$r['spt_number'],
            'newrol'
        ];
    }

    // Supplement any Kab/Kota (e.g. Mahakam Ulu) that has SPT monitoring_reports in $year but not yet in sfr_newrol_records
    if ($band === '' && ($legality === '' || $legality === 'all') && $q === '') {
        $suppSql = "
            SELECT id, report_code, target_name, location, latitude, longitude, date_monitored
            FROM monitoring_reports
            WHERE category_id = 1 AND strftime('%Y', date_monitored) = ? AND latitude IS NOT NULL AND longitude IS NOT NULL
        ";
        $suppParams = [(string)$year];
        if ($month > 0) {
            $suppSql .= " AND CAST(strftime('%m', date_monitored) AS INTEGER) = ?";
            $suppParams[] = $month;
        }
        $stmtSupp = $pdo->prepare($suppSql);
        $stmtSupp->execute($suppParams);
        foreach ($stmtSupp->fetchAll(PDO::FETCH_ASSOC) as $sr) {
            $loc = (string)$sr['location'];
            $ct = '';
            if (stripos($loc, 'Mahakam Ulu') !== false || stripos($loc, 'Mahulu') !== false) $ct = 'MAHAKAM ULU';
            elseif (stripos($loc, 'Samarinda') !== false) $ct = 'KOTA SAMARINDA';
            elseif (stripos($loc, 'Balikpapan') !== false) $ct = 'KOTA BALIKPAPAN';
            elseif (stripos($loc, 'Bontang') !== false) $ct = 'KOTA BONTANG';
            elseif (stripos($loc, 'Berau') !== false) $ct = 'BERAU';
            elseif (stripos($loc, 'Paser') !== false && stripos($loc, 'Penajam') === false) $ct = 'PASER';
            elseif (stripos($loc, 'Penajam') !== false || stripos($loc, 'PPU') !== false) $ct = 'PENAJAM PASER UTARA';
            elseif (stripos($loc, 'Kutai Timur') !== false) $ct = 'KUTAI TIMUR';
            elseif (stripos($loc, 'Kutai Barat') !== false) $ct = 'KUTAI BARAT';
            elseif (stripos($loc, 'Kartanegara') !== false) $ct = 'KUTAI KARTANEGARA';

            if ($ct === '' || isset($cityAgg[$ct])) continue;
            if ($city !== '' && $ct !== sfrNormCityName($city)) continue;

            // Fetch official 15-pita summary from sfr_pk_monthly_summary if available
            $stmtPk = $pdo->prepare("SELECT isr_monitored, band_target, iden_identified FROM sfr_pk_monthly_summary WHERE year = ? AND UPPER(city) = ? ORDER BY month_num DESC LIMIT 1");
            $stmtPk->execute([$year, $ct]);
            $pkRow = $stmtPk->fetch(PDO::FETCH_ASSOC);
            $pkCnt = (int)($pkRow['iden_identified'] ?? 1);
            $pkBands = (int)($pkRow['band_target'] ?? 15);

            $cityAgg[$ct] = ['city' => $ct, 'rows' => $pkCnt, 'sites' => 1, 'berizin' => $pkCnt, 'clear' => 0, 'off_air' => 0, 'kadaluarsa' => 0, 'bands' => $pkBands];
            $totRows += $pkCnt;
            $totBerizin += $pkCnt;
            $sites[] = [
                (float)$sr['latitude'],
                (float)$sr['longitude'],
                $ct,
                'Laporan SPT (' . $sr['report_code'] . ')',
                $sr['target_name'],
                $pkCnt, $pkBands, $pkCnt, 0, 0, 0,
                (string)$sr['date_monitored'],
                (string)$sr['report_code'],
                'spt_fallback'
            ];
        }
    }

    // Distinct 15-pita list for dropdown
    $bandsListSql = "
        SELECT freq_band, COUNT(*) AS cnt
        FROM sfr_newrol_records
        WHERE strftime('%Y', obs_date) = ? AND freq_band != ''
    ";
    $bandsListParams = [(string)$year];
    if ($month > 0) {
        $bandsListSql .= " AND CAST(strftime('%m', obs_date) AS INTEGER) = ?";
        $bandsListParams[] = $month;
    }
    $bandsListSql .= " GROUP BY freq_band ORDER BY CAST(freq_band AS INTEGER) ASC, freq_band ASC";
    $stmtBandsList = $pdo->prepare($bandsListSql);
    $stmtBandsList->execute($bandsListParams);
    $bandsList = $stmtBandsList->fetchAll(PDO::FETCH_ASSOC);

    usort($cityAgg, fn($a, $b) => $b['rows'] <=> $a['rows']);

    echo json_encode([
        'ok'        => true,
        'mode'      => 'monitoring_15pita',
        'subsource' => '15pita',
        'summary'   => [
            'total_rows'  => $totRows,
            'total_sites' => count($sites),
            'berizin'     => $totBerizin,
            'clear'       => $totClear,
            'off_air'     => $totOffAir,
            'kadaluarsa'  => $totKadaluarsa,
            'cities_cnt'  => count($cityAgg),
        ],
        'by_city'   => array_values($cityAgg),
        'bands'     => $bandsList,
        'sites'     => $sites,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
