<?php
// api/save_sfr_fbo.php
// Simpan hasil perhitungan Analisa Okupansi (FBO) 15 Subservis ke monitoring_reports.technical_data['fbo_rows']
header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/sfr_official_docs_helper.php';

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Unauthorized']);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
    exit;
}

$raw = file_get_contents('php://input');
$input = json_decode($raw, true);
if (!is_array($input)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Payload JSON tidak valid.']);
    exit;
}

$reportId = (int)($input['report_id'] ?? 0);
$fboInput = $input['fbo_rows'] ?? null;
if ($reportId <= 0 || !is_array($fboInput) || count($fboInput) !== 15) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'report_id dan 15 data subservis FBO wajib diisi.']);
    exit;
}

try {
    $pdo = getDbConnection();
    $stmt = $pdo->prepare("SELECT id, category_id, technical_data FROM monitoring_reports WHERE id = ?");
    $stmt->execute([$reportId]);
    $report = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$report) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'Laporan tidak ditemukan.']);
        exit;
    }

    $spec = sfrOfficial15BandsSpec();
    $cleanRows = [];
    $totOcc = 0.0;
    $totBw  = 0.0;
    $maxBand = '';
    $maxOcc = -1.0;

    foreach ($spec as $idx => $b) {
        $rowIn = $fboInput[$idx] ?? [];
        $pct = isset($rowIn['occ_pct']) ? (float)$rowIn['occ_pct'] : 0.0;
        if ($pct < 0) $pct = 0.0;
        if ($pct > 100) $pct = 100.0;
        $pct = round($pct, 2);
        $occSpec = round(($pct / 100.0) * $b['bw'], 3);

        $totOcc += $occSpec;
        $totBw  += $b['bw'];
        if ($pct > $maxOcc) {
            $maxOcc = $pct;
            $maxBand = $b['name'];
        }

        $cleanRows[] = [
            'no'           => $b['no'],
            'name'         => $b['name'],
            'lower'        => $b['lower'],
            'upper'        => $b['upper'],
            'occ_pct'      => $pct,
            'avail_bw'     => $b['bw'],
            'occ_spectrum' => $occSpec,
            'threshold_db' => isset($rowIn['threshold_db']) && is_numeric($rowIn['threshold_db']) ? round((float)$rowIn['threshold_db'], 2) : null,
            'samples'      => isset($rowIn['samples']) ? (int)$rowIn['samples'] : 0,
        ];
    }

    $avgUsage = $totBw > 0 ? round(($totOcc / $totBw) * 100.0, 2) : 0.0;

    $tech = json_decode($report['technical_data'] ?? '{}', true);
    if (!is_array($tech)) $tech = [];

    $siteKey = trim((string)($input['site_key'] ?? ''));
    $isTransReport = (($tech['sfr_sub_type'] ?? '') === 'rutin_transportable');

    if ($isTransReport && in_array($siteKey, ['berau', 'kutim', 'balikpapan'], true)) {
        if (!isset($tech['fbo_by_site']) || !is_array($tech['fbo_by_site'])) {
            $tech['fbo_by_site'] = [];
        }
        $siteMeta = $tech['fbo_by_site'][$siteKey] ?? [];
        if (empty($siteMeta) && !empty($tech['transportable_sites']) && is_array($tech['transportable_sites'])) {
            foreach ($tech['transportable_sites'] as $ts) {
                if (($ts['key'] ?? '') === $siteKey) {
                    $siteMeta = $ts;
                    break;
                }
            }
        }
        $tech['fbo_by_site'][$siteKey] = array_merge($siteMeta, [
            'key'           => $siteKey,
            'city'          => $siteMeta['city'] ?? ucfirst($siteKey),
            'city_norm'     => $siteMeta['city_norm'] ?? strtoupper($siteKey),
            'location'      => $siteMeta['location'] ?? ucfirst($siteKey),
            'status'        => $siteMeta['status'] ?? 'aktif',
            'fbo_rows'      => $cleanRows,
            'total_occ'     => round($totOcc, 3),
            'total_bw'      => round($totBw, 3),
            'avg_pct'       => $avgUsage,
            'max_band'      => $maxBand,
            'max_pct'       => $maxOcc,
            'fbo_offset_db' => isset($input['threshold_offset']) ? (float)$input['threshold_offset'] : 4.0,
            'fbo_source'    => trim((string)($input['source_files'] ?? 'Input Manual / CSV')),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);

        // Hitung ulang fbo_rows rata-rata lintas site aktif
        $activeSets = [];
        foreach ($tech['fbo_by_site'] as $sObj) {
            if (($sObj['status'] ?? 'aktif') === 'aktif' && !empty($sObj['fbo_rows'])) {
                $activeSets[] = $sObj['fbo_rows'];
            }
        }
        if (!empty($activeSets)) {
            $aggRows = [];
            $aTotOcc = 0.0;
            $aTotBw = 0.0;
            $aMaxBand = '';
            $aMaxOcc = -1.0;
            $cntA = count($activeSets);
            foreach ($spec as $idx => $b) {
                $sumP = 0.0;
                foreach ($activeSets as $as) {
                    $sumP += (float)($as[$idx]['occ_pct'] ?? 0);
                }
                $avgP = round($sumP / $cntA, 2);
                $occS = round(($avgP / 100.0) * $b['bw'], 3);
                $aTotOcc += $occS;
                $aTotBw  += $b['bw'];
                if ($avgP > $aMaxOcc) { $aMaxOcc = $avgP; $aMaxBand = $b['name']; }
                $aggRows[] = [
                    'no'           => $b['no'],
                    'name'         => $b['name'],
                    'lower'        => $b['lower'],
                    'upper'        => $b['upper'],
                    'occ_pct'      => $avgP,
                    'avail_bw'     => $b['bw'],
                    'occ_spectrum' => $occS,
                ];
            }
            $tech['fbo_rows'] = $aggRows;
            $tech['fbo_meta'] = [
                'total_occupied_mhz' => round($aTotOcc, 3),
                'total_avail_bw_mhz' => round($aTotBw, 3),
                'avg_usage_pct'      => $aTotBw > 0 ? round(($aTotOcc / $aTotBw) * 100.0, 2) : 0.0,
                'max_band'           => $aMaxBand,
                'max_band_pct'       => $aMaxOcc,
                'threshold_offset'   => isset($input['threshold_offset']) ? (float)$input['threshold_offset'] : 4.0,
                'calc_method'        => trim((string)($input['calc_method'] ?? 'ITU-R SM.2256 (20% Calculated Threshold)')),
                'source_files'       => trim((string)($input['source_files'] ?? 'Per-Site Transportable')),
                'updated_by'         => $_SESSION['user_name'] ?? 'Petugas',
                'updated_at'         => date('Y-m-d H:i:s'),
            ];
        }
    } else {
        $tech['fbo_rows'] = $cleanRows;
        $tech['fbo_meta'] = [
            'total_occupied_mhz' => round($totOcc, 3),
            'total_avail_bw_mhz' => round($totBw, 3),
            'avg_usage_pct'      => $avgUsage,
            'max_band'           => $maxBand,
            'max_band_pct'       => $maxOcc,
            'threshold_offset'   => isset($input['threshold_offset']) ? (float)$input['threshold_offset'] : 4.0,
            'calc_method'        => trim((string)($input['calc_method'] ?? 'ITU-R SM.2256 (20% Calculated Threshold)')),
            'source_files'       => trim((string)($input['source_files'] ?? 'Input Manual / CSV')),
            'updated_by'         => $_SESSION['user_name'] ?? 'Petugas',
            'updated_at'         => date('Y-m-d H:i:s'),
        ];
    }

    $stmtUpd = $pdo->prepare("UPDATE monitoring_reports SET technical_data = ?, updated_at = datetime('now') WHERE id = ?");
    $stmtUpd->execute([json_encode($tech, JSON_UNESCAPED_UNICODE), $reportId]);

    echo json_encode([
        'ok'       => true,
        'site_key' => $siteKey,
        'summary'  => [
            'total_occupied_mhz' => round($totOcc, 3),
            'total_avail_bw_mhz' => round($totBw, 3),
            'avg_usage_pct'      => $avgUsage,
        ],
        'rows'     => $cleanRows,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
