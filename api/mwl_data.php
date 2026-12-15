<?php
// api/mwl_data.php
// JSON API for Monitoring Microwavelink (Remote Site & Open Shelter)
// Supports:
// - GET  ?action=summary      : KPI summary, cities, clients, pivot breakdown
// - GET  ?action=map          : Grouped coordinate markers for fast Canvas Leaflet GIS
// - GET  ?action=site_detail  : Individual hop/ISR records at a clicked coordinate
// - GET  ?action=table        : Server-side paginated & searchable target station list
// - POST action=upload        : Upload & replace Remote Site / Open Shelter Excel/CSV target file

header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/modules/monitoring_mwl/mwl_helper.php';

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Sesi login tidak aktif. Silakan login kembali.']);
    exit;
}

$pdo = getDbConnection();
mwlEnsureSchema($pdo);

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = trim((string)($_POST['action'] ?? $_GET['action'] ?? 'summary'));
$year   = (int)($_POST['year'] ?? $_GET['year'] ?? 2026);
if ($year < 2020 || $year > 2035) $year = 2026;

// Helper to build common WHERE filter
function mwlBuildWhere(int $year, array $src): array {
    $where = ['year = ?'];
    $params = [$year];

    $cat = trim((string)($src['category'] ?? 'all'));
    if (in_array($cat, ['remote_site', 'open_shelter'], true)) {
        $where[] = 'site_category = ?';
        $params[] = $cat;
    }

    $status = trim((string)($src['status'] ?? 'all'));
    if ($status === 'Sudah Diperiksa' || $status === 'done') {
        $where[] = "status = 'Sudah Diperiksa'";
    } elseif ($status === 'Belum Diperiksa' || $status === 'pending') {
        $where[] = "status != 'Sudah Diperiksa'";
    }

    $city = trim((string)($src['city'] ?? ''));
    if ($city !== '' && strtoupper($city) !== 'ALL') {
        $where[] = 'city = ?';
        $params[] = strtoupper($city);
    }

    $client = trim((string)($src['client'] ?? ''));
    if ($client !== '' && strtoupper($client) !== 'ALL') {
        [$cSql, $cParams] = mwlClientFilterSql($client);
        $where[] = $cSql;
        foreach ($cParams as $cp) $params[] = $cp;
    }

    $q = trim((string)($src['q'] ?? ''));
    if ($q !== '') {
        $like = '%' . $q . '%';
        $where[] = '(no_isr LIKE ? OR stasiun LIKE ? OR stasiun_lawan LIKE ? OR client_name LIKE ? OR device_type LIKE ? OR city LIKE ? OR link_id LIKE ?)';
        array_push($params, $like, $like, $like, $like, $like, $like, $like);
    }

    return [implode(' AND ', $where), $params];
}

try {
    // 1. UPLOAD EXCEL/CSV TARGET
    if ($method === 'POST' && $action === 'upload') {
        if (!isset($_FILES['mwl_file']) || $_FILES['mwl_file']['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('File tidak terunggah atau rusak. Pilih file .xlsx / .xls / .csv.');
        }
        $origName = (string)$_FILES['mwl_file']['name'];
        $tmpPath  = (string)$_FILES['mwl_file']['tmp_name'];
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!in_array($ext, ['xlsx', 'xls', 'csv'], true)) {
            throw new Exception("Format .$ext tidak didukung. Gunakan file .xlsx, .xls, atau .csv.");
        }

        $forcedCat = trim((string)($_POST['site_category'] ?? 'auto'));
        if (!in_array($forcedCat, ['remote_site', 'open_shelter'], true)) {
            $forcedCat = null;
        }

        $parsed = mwlParseTargetFile($tmpPath, $ext, $forcedCat);
        $user = getCurrentUser();
        $uploader = $user['full_name'] ?? $user['username'] ?? 'Petugas';

        $importResult = mwlReplaceDataset(
            $pdo,
            $year,
            $parsed['site_category'],
            $parsed['records'],
            $parsed['dataset_label'],
            $origName,
            $uploader
        );

        echo json_encode([
            'ok' => true,
            'import' => $importResult,
            'summary' => mwlGetSummaryStats($pdo, $year),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 2. SUMMARY STATS
    if ($action === 'summary') {
        echo json_encode([
            'ok' => true,
            'summary' => mwlGetSummaryStats($pdo, $year),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 3. MAP MARKERS (GROUPED BY SITE COORD + CATEGORY)
    if ($action === 'map') {
        [$whereSql, $params] = mwlBuildWhere($year, $_GET);
        $sql = "
            SELECT
                ROUND(latitude, 4) AS rlat,
                ROUND(longitude, 4) AS rlng,
                site_category,
                MAX(stasiun) AS stasiun,
                MAX(city) AS city,
                COUNT(*) AS total_isr,
                SUM(CASE WHEN status = 'Sudah Diperiksa' THEN 1 ELSE 0 END) AS checked_isr,
                SUM(CASE WHEN status != 'Sudah Diperiksa' THEN 1 ELSE 0 END) AS pending_isr,
                GROUP_CONCAT(DISTINCT client_name) AS clients_raw
            FROM mwl_target_stations
            WHERE $whereSql
              AND latitude IS NOT NULL AND longitude IS NOT NULL
              AND latitude BETWEEN -10 AND 10
              AND longitude BETWEEN 100 AND 130
            GROUP BY ROUND(latitude, 4), ROUND(longitude, 4), site_category
            ORDER BY total_isr DESC
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $points = [];
        $sumIsr = 0;
        $sumChecked = 0;
        foreach ($rows as $r) {
            $tot = (int)$r['total_isr'];
            $chk = (int)$r['checked_isr'];
            $sumIsr += $tot;
            $sumChecked += $chk;

            $cliList = [];
            foreach (explode(',', (string)$r['clients_raw']) as $c) {
                $sc = mwlShortClientName($c);
                if ($sc && !in_array($sc, $cliList, true)) $cliList[] = $sc;
            }
            $points[] = [
                'lat' => (float)$r['rlat'],
                'lng' => (float)$r['rlng'],
                'cat' => $r['site_category'],
                'st'  => (string)$r['stasiun'],
                'ct'  => (string)$r['city'],
                'tot' => $tot,
                'chk' => $chk,
                'pnd' => (int)$r['pending_isr'],
                'op'  => implode(', ', array_slice($cliList, 0, 3)),
            ];
        }

        echo json_encode([
            'ok' => true,
            'sites_count' => count($points),
            'total_isr' => $sumIsr,
            'checked_isr' => $sumChecked,
            'pending_isr' => $sumIsr - $sumChecked,
            'points' => $points,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 4. SITE DETAIL (LAZY POPUP ON MARKER CLICK)
    if ($action === 'site_detail') {
        $lat = isset($_GET['lat']) ? round((float)$_GET['lat'], 4) : null;
        $lng = isset($_GET['lng']) ? round((float)$_GET['lng'], 4) : null;
        $cat = trim((string)($_GET['site_category'] ?? ''));

        if ($lat === null || $lng === null) {
            throw new Exception('Koordinat tidak valid.');
        }

        $where = ['year = ?', 'ROUND(latitude, 4) = ?', 'ROUND(longitude, 4) = ?'];
        $params = [$year, $lat, $lng];
        if (in_array($cat, ['remote_site', 'open_shelter'], true)) {
            $where[] = 'site_category = ?';
            $params[] = $cat;
        }
        $status = trim((string)($_GET['status'] ?? 'all'));
        if ($status === 'Sudah Diperiksa' || $status === 'done') {
            $where[] = "status = 'Sudah Diperiksa'";
        } elseif ($status === 'Belum Diperiksa' || $status === 'pending') {
            $where[] = "status != 'Sudah Diperiksa'";
        }
        $client = trim((string)($_GET['client'] ?? ''));
        if ($client !== '' && strtoupper($client) !== 'ALL') {
            [$cSql, $cParams] = mwlClientFilterSql($client);
            $where[] = $cSql;
            foreach ($cParams as $cp) $params[] = $cp;
        }

        $stmt = $pdo->prepare("
            SELECT no_isr, client_name, stasiun, stasiun_lawan, link_id, freq, freq_pair, bandwidth, device_type, status, city, site_category
            FROM mwl_target_stations
            WHERE " . implode(' AND ', $where) . "
            ORDER BY status DESC, freq ASC
            LIMIT 60
        ");
        $stmt->execute($params);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($items as &$it) {
            $it['short_client'] = mwlShortClientName((string)$it['client_name']);
        }
        unset($it);

        echo json_encode([
            'ok' => true,
            'lat' => $lat,
            'lng' => $lng,
            'count' => count($items),
            'items' => $items,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 5. PAGINATED TARGET TABLE
    if ($action === 'table') {
        [$whereSql, $params] = mwlBuildWhere($year, $_GET);
        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = max(10, min(100, (int)($_GET['per_page'] ?? 25)));
        $offset = ($page - 1) * $perPage;

        $cntStmt = $pdo->prepare("SELECT COUNT(*) FROM mwl_target_stations WHERE $whereSql");
        $cntStmt->execute($params);
        $total = (int)$cntStmt->fetchColumn();

        $sql = "
            SELECT id, row_no, site_category, no_isr, client_name, stasiun, stasiun_lawan, link_id,
                   longitude, latitude, freq, freq_pair, bandwidth, device_type, status, city
            FROM mwl_target_stations
            WHERE $whereSql
            ORDER BY site_category ASC, row_no ASC
            LIMIT $perPage OFFSET $offset
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$r) {
            $r['short_client'] = mwlShortClientName((string)$r['client_name']);
        }
        unset($r);

        echo json_encode([
            'ok' => true,
            'page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'total_pages' => max(1, (int)ceil($total / $perPage)),
            'rows' => $rows,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    throw new Exception('Action API tidak dikenali.');
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
}
