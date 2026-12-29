<?php
// includes/modules/monitoring_sfr/sfr_handlers.php
// Backend Handlers, Form Action, & New ROL Ingestion Logic untuk SFR


// Ensure uploads directories exist
$uploadBaseDir = __DIR__ . '/uploads/spektrum_frekuensi';
if (!is_dir($uploadBaseDir)) {
    mkdir($uploadBaseDir, 0777, true);
}
$uploadImportsDir = __DIR__ . '/uploads/imports';
if (!is_dir($uploadImportsDir)) {
    mkdir($uploadImportsDir, 0777, true);
}

// Ensure SQLite table for Target ISR Termonitor exists
function sfrEnsureTargetIsrTable(PDO $pdo): void {
    if (sqlTableExists($pdo, 'sfr_target_isr')) {
        return;
    }
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS sfr_target_isr (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            kab_kota TEXT NOT NULL,
            dinas TEXT NOT NULL,
            client TEXT NOT NULL,
            termonitor TEXT NOT NULL,
            freq TEXT DEFAULT '',
            freq_pair TEXT DEFAULT '',
            updated_at TEXT DEFAULT (datetime('now'))
        )
    ");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_sfr_target_isr_city ON sfr_target_isr(kab_kota)");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_sfr_target_isr_dinas ON sfr_target_isr(dinas)");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_sfr_target_isr_status ON sfr_target_isr(termonitor)");
}

function sfrImportTargetIsrFromFile(PDO $pdo, string $filePath, string $ext = 'xlsx'): array {
    sfrEnsureTargetIsrTable($pdo);
    $rows = SpreadsheetReader::parseFile($filePath, $ext);
    if (count($rows) < 2) {
        return ['total' => 0, 'v' => 0, 'x' => 0];
    }

    $hdr = array_map(fn($v) => strtolower(trim((string)$v)), $rows[0]);
    $colCity = 1; $colDinas = 2; $colClient = 3; $colStat = 4; $colFreq = 5; $colPair = 6;
    foreach ($hdr as $idx => $name) {
        if ($name === 'kab/kota' || strpos($name, 'kab') !== false || strpos($name, 'kota') !== false) $colCity = $idx;
        elseif ($name === 'dinas' || strpos($name, 'service') !== false) $colDinas = $idx;
        elseif ($name === 'client' || strpos($name, 'pemilik') !== false || strpos($name, 'stasiun') !== false) $colClient = $idx;
        elseif ($name === 'termonitor' || strpos($name, 'status') !== false) $colStat = $idx;
        elseif ($name === 'freq pair' || strpos($name, 'pair') !== false) $colPair = $idx;
        elseif ($name === 'freq' || strpos($name, 'frekuensi') !== false) $colFreq = $idx;
    }

    $pdo->beginTransaction();
    try {
        $pdo->exec("DELETE FROM sfr_target_isr");
        $stmt = $pdo->prepare("
            INSERT INTO sfr_target_isr (kab_kota, dinas, client, termonitor, freq, freq_pair, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, datetime('now'))
        ");
        $total = 0; $vCount = 0; $xCount = 0;
        for ($i = 1; $i < count($rows); $i++) {
            $r = $rows[$i];
            $city = strtoupper(trim((string)($r[$colCity] ?? '')));
            if ($city === '') continue;
            if ($city === 'KUTAI KARTANEGERA') $city = 'KUTAI KARTANEGARA';

            $dinas = trim((string)($r[$colDinas] ?? '-'));
            $client = trim((string)($r[$colClient] ?? '-'));
            $stat = strtolower(trim((string)($r[$colStat] ?? 'x')));
            if ($stat !== 'v') $stat = 'x';
            $freq = trim((string)($r[$colFreq] ?? ''));
            $freqPair = trim((string)($r[$colPair] ?? ''));

            $stmt->execute([$city, $dinas, $client, $stat, $freq, $freqPair]);
            $total++;
            if ($stat === 'v') $vCount++; else $xCount++;
        }
        $pdo->commit();
        return ['total' => $total, 'v' => $vCount, 'x' => $xCount];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

require_once __DIR__ . '/sims_helper.php';

sfrEnsureTargetIsrTable($pdo);
sfrEnsureSimsTables($pdo);

// Pastikan kolom tl_done (Sudah Tindak Lanjut) tersedia pada sfr_newrol_records
try {
    $rolColsChk = sqlTableColumns($pdo, 'sfr_newrol_records');
    if (!empty($rolColsChk) && !in_array('tl_done', $rolColsChk, true)) {
        $pdo->exec("ALTER TABLE sfr_newrol_records ADD COLUMN tl_done INTEGER DEFAULT 0");
    }
} catch (Throwable $eTlCol) {}

// ACTION: TANDAI SUDAH TINDAK LANJUT PER KAB/KOTA PADA TABEL REKAP ROL
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_rol_tl_city') {
    $tlCity = strtoupper(trim((string)($_POST['tl_city'] ?? '')));
    $tlVal  = ((int)($_POST['tl_done'] ?? 1) === 1) ? 1 : 0;
    $activeTab = 'newrol';
    if ($tlCity !== '') {
        $stUpdTl = $pdo->prepare("
            UPDATE sfr_newrol_records
            SET tl_done = ?
            WHERE UPPER(TRIM(city)) = ?
              AND (UPPER(TRIM(legality)) LIKE '%BELUM DIKETAHUI%'
                   OR UPPER(TRIM(legality)) LIKE '%ILEGAL%'
                   OR UPPER(TRIM(legality)) LIKE '%TIDAK BERIZIN%'
                   OR UPPER(TRIM(legality)) LIKE '%KADALUARSA%')
        ");
        $stUpdTl->execute([$tlVal, $tlCity]);
        $successMsg = "Status Tindak Lanjut untuk <strong>" . htmlspecialchars($tlCity) . "</strong> diperbarui menjadi <strong>" . ($tlVal ? 'Sudah Ditangani' : 'Belum Ditangani') . "</strong>.";
    }
}

// Initialize feedback state & active tab BEFORE upload handlers
$successMsg = '';
$errorMsg = '';
$activeTab = $_GET['tab'] ?? 'map';
if (in_array($activeTab, ['table', 'reports', '15pita'])) {
    $activeTab = 'map';
}

// ACTION: UPLOAD / UPDATE DATABASE SIMS (Portal SIMS Direktorat Layanan .xlsx / .csv)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload_sims_db') {
    $activeTab = 'map';
    if (!isset($_FILES['sims_db_file']) || $_FILES['sims_db_file']['error'] !== UPLOAD_ERR_OK) {
        $errCode = $_FILES['sims_db_file']['error'] ?? -1;
        $errorMsg = "Silakan pilih berkas Database SIMS (.xlsx / .csv) yang valid (kode upload: {$errCode}).";
    } else {
        $file = $_FILES['sims_db_file'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['xlsx', 'csv'], true)) {
            $errorMsg = "Format berkas Database SIMS tidak didukung. Gunakan file unduhan Portal SIMS berformat Excel (.xlsx) atau CSV (.csv).";
        } else {
            $destPath = $uploadImportsDir . '/SIMS_KALTIM_LATEST.' . $ext;
            if (move_uploaded_file($file['tmp_name'], $destPath)) {
                try {
                    $uploaderName = $currentUser['name'] ?? ($_SESSION['user_name'] ?? 'Petugas');
                    $simsNotes = trim((string)($_POST['sims_notes'] ?? ''));
                    $imp = sfrImportSimsFromFile($pdo, $destPath, $ext, $file['name'], $uploaderName, $simsNotes);
                    $tglBadge = $imp['tgl_query'] !== '' ? " &bull; TGL_QUERY Portal SIMS: <strong>" . htmlspecialchars($imp['tgl_query']) . "</strong>" : "";
                    $successMsg = "Database SIMS berhasil diperbarui dari <strong>" . htmlspecialchars($file['name']) . "</strong>: "
                        . "<strong>" . number_format($imp['total']) . "</strong> data ISR ("
                        . number_format($imp['granted']) . " Granted, "
                        . number_format($imp['canceled']) . " Prelim. Canceled) di <strong>"
                        . number_format($imp['distinct_sites']) . "</strong> titik situs &bull; "
                        . "<strong>" . number_format($imp['target_matched']) . "</strong> cocok dengan Target ISR" . $tglBadge . ".";
                } catch (Throwable $e) {
                    $errorMsg = "Gagal mengimpor Database SIMS: " . $e->getMessage();
                }
            } else {
                $errorMsg = "Gagal menyimpan berkas Database SIMS ke folder impor.";
            }
        }
    }
}

// ACTION: UPLOAD / UPDATE TARGET MONITORING ISR (.xlsx / .csv)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload_target_isr') {
    if (!isset($_FILES['target_isr_file']) || $_FILES['target_isr_file']['error'] !== UPLOAD_ERR_OK) {
        $errorMsg = "Silakan pilih berkas Target Monitoring ISR (.xlsx / .csv) yang valid.";
        $activeTab = 'map';
    } else {
        $file = $_FILES['target_isr_file'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['xlsx', 'csv', 'xls'], true)) {
            $errorMsg = "Format berkas tidak didukung. Gunakan Excel (.xlsx) atau CSV (.csv).";
            $activeTab = 'map';
        } else {
            $destPath = $uploadImportsDir . '/TARGET_MONITORING_ISR_LATEST.' . ($ext === 'csv' ? 'csv' : 'xlsx');
            if (move_uploaded_file($file['tmp_name'], $destPath)) {
                try {
                    $imp = sfrImportTargetIsrFromFile($pdo, $destPath, $ext);
                    $syncedSims = sfrSyncSimsTargetFlags($pdo);
                    $successMsg = "Dataset Target ISR Termonitor berhasil diperbarui: <strong>" . number_format($imp['total']) . "</strong> target (" . number_format($imp['v']) . " termonitor, " . number_format($imp['x']) . " belum termonitor) &bull; Sinkron peta SIMS: <strong>" . number_format($syncedSims) . "</strong> stasiun.";
                    $activeTab = 'map';
                } catch (Throwable $e) {
                    $errorMsg = "Gagal mengimpor Target ISR: " . htmlspecialchars($e->getMessage());
                    $activeTab = 'map';
                }
            } else {
                $errorMsg = "Gagal menyimpan berkas Target ISR.";
                $activeTab = 'map';
            }
        }
    }
}

// 2. Fetch petugas untuk dropdown penugasan
$officers = $pdo->query("SELECT id, name, nip, jabatan, role FROM users ORDER BY name ASC")->fetchAll();

// Tahun anggaran aktif untuk filter laporan monitoring
$selectedYear = isset($selectedYear) ? (int)$selectedYear : (function_exists('monGetSelectedYear') ? monGetSelectedYear() : (function_exists('getActiveAppYear') ? getActiveAppYear() : 2026));

// 3. Fetch jadwal SPT Kategori 1 (Monitoring SFR & 15 Pita) untuk autocomplete formulir
$stmtSched = $pdo->prepare("
    SELECT id, spt_number, spt_date, title, location, start_date, end_date, member_names, target_object
    FROM monitoring_schedules 
    WHERE (category_id = 1 OR category_ids LIKE '%1%')
      AND (" . sqlYear('start_date') . " = ? OR start_date IS NULL OR start_date = '')
    ORDER BY start_date DESC
");
$stmtSched->execute([(string)$selectedYear]);
$schedules = $stmtSched->fetchAll();

// 4. Handle Form Actions (preserve any upload feedback already set above)

// =====================================================================
// ACTION A & B: SUBMIT DRAFT DIALIHKAN KE 1 PINTU (report_detail.php)
// =====================================================================
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && in_array($_POST['action'], ['submit_draft_sfr', 'submit_all_drafts_sfr'], true)) {
    $subReportId = (int)($_POST['report_id'] ?? 0);
    if ($subReportId > 0) {
        header("Location: report_detail.php?id=" . $subReportId);
        exit;
    }
    $errorMsg = "Pengajuan (submit) laporan kini dilakukan melalui halaman pratinjau berkas (<strong>Cek Berkas &amp; Submit</strong>) oleh petugas yang namanya tercantum pada Surat Tugas (SPT).";
    $activeTab = 'drafts';
}

// =====================================================================
// ACTION C: DELETE DRAFT REPORT
// =====================================================================
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_draft_sfr') {
    $delId = (int)($_POST['report_id'] ?? 0);
    if ($delId) {
        $stmtDel = $pdo->prepare("DELETE FROM monitoring_reports WHERE id = ? AND category_id = ? AND status = 'draft'");
        $stmtDel->execute([$delId, $categoryId]);
        if ($stmtDel->rowCount() > 0) {
            $successMsg = "Draft data monitoring berhasil dihapus dari sistem.";
            $activeTab = 'drafts';
        } else {
            $errorMsg = "Gagal menghapus data. Pastikan laporan berstatus draft.";
        }
    }
}

// =====================================================================
// ACTION D: SAVE NEW DRAFT LAPORAN MONITORING SFR 15 PITA (3 SUB-JENIS)
// =====================================================================
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_sfr_report') {
    require_once __DIR__ . '/../../sfr_official_docs_helper.php';

    $subType = trim((string)($_POST['sfr_sub_type'] ?? 'pemantauan_15_pita'));
    if (!in_array($subType, ['pemantauan_15_pita', 'rutin_bergerak', 'rutin_transportable'], true)) {
        $subType = 'pemantauan_15_pita';
    }
    $isRoutine = in_array($subType, ['rutin_bergerak', 'rutin_transportable'], true);
    $isTrans   = ($subType === 'rutin_transportable');

    $indoMonthsHdr = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
        7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];
    $routineMonth = max(1, min(12, (int)($_POST['routine_month'] ?? date('n'))));
    $routineYear  = (int)($_POST['routine_year'] ?? date('Y'));
    $routineMonthName = $indoMonthsHdr[$routineMonth] ?? date('F');

    // A. SPT & Dasar Penugasan (Single SPT vs Multi-SPT Mingguan)
    $sptNumbersArr = [];
    if ($isRoutine) {
        $rawList = trim((string)($_POST['spt_numbers_list'] ?? ''));
        foreach (preg_split('/\r?\n|,/', $rawList) as $ln) {
            $ln = trim($ln);
            if ($ln !== '' && !in_array($ln, $sptNumbersArr, true)) {
                $sptNumbersArr[] = $ln;
            }
        }
        $sptNumber = $sptNumbersArr[0] ?? trim((string)($_POST['spt_number'] ?? ''));
    } else {
        $sptNumber = trim((string)($_POST['spt_number'] ?? ''));
        if ($sptNumber !== '') $sptNumbersArr = [$sptNumber];
    }
    $sptDate = trim($_POST['spt_date'] ?? date('Y-m-d'));
    $activityName = trim($_POST['activity_name'] ?? 'Pemantauan Spektrum Frekuensi Radio dan APT');
    $kabKota = trim($_POST['kab_kota'] ?? '');
    $startDate = trim($_POST['start_date'] ?? date('Y-m-d'));
    $endDate = trim($_POST['end_date'] ?? $startDate);
    $dateMonitored = $startDate ?: date('Y-m-d');

    // B. Tim Petugas Pelaksana (Single 4 dropdown vs Multi-Petugas sesuai SPT Bulanan)
    $officersList = [];
    if ($isRoutine) {
        $postedRoutineOff = $_POST['routine_officers'] ?? [];
        if (is_array($postedRoutineOff)) {
            foreach ($postedRoutineOff as $oi => $oName) {
                $oName = trim((string)$oName);
                if ($oName !== '') {
                    $officersList[] = [
                        'role' => ($oi === 0) ? 'Koordinator / Pelaksana' : 'Petugas Pelaksana (Sesuai SPT)',
                        'name' => $oName
                    ];
                }
            }
        }
        if (empty($officersList) && !empty($currentUser['name'])) {
            $officersList[] = ['role' => 'Petugas Pelaksana', 'name' => $currentUser['name']];
        }
    } else {
        $officerLeader = trim($_POST['officer_leader'] ?? '');
        $officer2 = trim($_POST['officer_2'] ?? '');
        $officer3 = trim($_POST['officer_3'] ?? '');
        $officer4 = trim($_POST['officer_4'] ?? '');
        $officer5 = trim($_POST['officer_5'] ?? '');
        $officer6 = trim($_POST['officer_6'] ?? '');

        if (!empty($officerLeader)) $officersList[] = ['role' => 'Ketua Tim / Koordinator', 'name' => $officerLeader];
        if (!empty($officer2)) $officersList[] = ['role' => 'Anggota (PFR / PPNS)', 'name' => $officer2];
        if (!empty($officer3)) $officersList[] = ['role' => 'Anggota (PFR / Teknisi)', 'name' => $officer3];
        if (!empty($officer4)) $officersList[] = ['role' => 'Anggota Tim 3', 'name' => $officer4];
        if (!empty($officer5)) $officersList[] = ['role' => 'Anggota Tim 4', 'name' => $officer5];
        if (!empty($officer6)) $officersList[] = ['role' => 'Anggota Tim 5', 'name' => $officer6];
    }

    // C. Instrumen & Sarana Monitoring (masuk ke BAB II 2.2 Peralatan)
    $instrumentReceiver = trim($_POST['instrument_receiver'] ?? 'Rohde & Schwarz PR200 Portable Receiver');
    $instrumentAntenna = trim($_POST['instrument_antenna'] ?? 'R&S HE400 Directional Antenna');
    $measurementVehicle = trim($_POST['measurement_vehicle'] ?? 'Pos Monitoring Bergerak / Handheld Portable Monitoring');
    $instrumentsArr = array_values(array_filter([
        $instrumentReceiver,
        $instrumentAntenna,
        'Laptop dengan R&S® Argus Software',
        $isTrans ? 'Sistem Monitoring Transportable 3 Site (Berau, Kutai Timur, Balikpapan)' : 'GPS Garmin 65S',
        $measurementVehicle,
    ]));

    // D. Titik Pemantauan Lapangan / 3 Site Transportable Tetap
    $transportableSites = [];
    $activeTransCities = [];
    $activeTransCityNorms = [];
    if ($isTrans) {
        $postedSites = $_POST['trans_sites'] ?? [];
        foreach (['berau', 'kutim', 'balikpapan'] as $sk) {
            $sd = is_array($postedSites[$sk] ?? null) ? $postedSites[$sk] : [];
            $sCity = trim((string)($sd['city'] ?? ucfirst($sk)));
            $sNorm = trim((string)($sd['city_norm'] ?? strtoupper($sCity)));
            $sLoc  = trim((string)($sd['location'] ?? $sCity));
            $sLat  = (float)($sd['lat'] ?? -0.502106);
            $sLng  = (float)($sd['lng'] ?? 117.153709);
            $sStat = (($sd['status'] ?? 'aktif') === 'kendala') ? 'kendala' : 'aktif';
            $sIss  = trim((string)($sd['issue_note'] ?? ''));
            $transportableSites[] = [
                'key'        => $sk,
                'city'       => $sCity,
                'city_norm'  => $sNorm,
                'location'   => $sLoc,
                'lat'        => $sLat,
                'lng'        => $sLng,
                'status'     => $sStat,
                'issue_note' => $sIss,
            ];
            if ($sStat === 'aktif') {
                $activeTransCities[] = str_replace(['Kabupaten ', 'Kota '], '', $sCity);
                $activeTransCityNorms[] = $sNorm;
            }
        }
        $location = !empty($activeTransCities)
            ? 'Site Transportable (' . implode(', ', $activeTransCities) . ')'
            : 'Site Transportable (Berau, Kutai Timur, Balikpapan)';
        $monitoringPoint = $location;
        $firstActive = null;
        foreach ($transportableSites as $ts) {
            if ($ts['status'] === 'aktif') { $firstActive = $ts; break; }
        }
        $lat = $firstActive ? (float)$firstActive['lat'] : -1.239960;
        $lng = $firstActive ? (float)$firstActive['lng'] : 116.891000;
    } else {
        $monitoringPoint = trim($_POST['monitoring_point'] ?? '');
        $location = $kabKota !== '' ? $kabKota : $monitoringPoint;
        $lat = (float)($_POST['latitude'] ?? -0.502106);
        $lng = (float)($_POST['longitude'] ?? 117.153709);
    }

    $notaDate = trim($_POST['nota_date'] ?? date('Y-m-d'));
    $targetIsrGoal = ($_POST['target_isr_goal'] ?? '') !== '' ? (int)$_POST['target_isr_goal'] : null;
    $targetIsrMon = ($_POST['target_isr_monitored'] ?? '') !== '' ? (int)$_POST['target_isr_monitored'] : null;

    // E. Data Okupansi 15 Pita (FBO) — Global + Per-Site untuk Monitoring Rutin Transportable
    $bandsSpec = sfrOfficial15BandsSpec();
    $postedFbo = $_POST['fbo_occ'] ?? [];
    $fboBySite = [];

    if ($isTrans) {
        $postedFboSite    = $_POST['fbo_occ_site'] ?? [];
        $postedSourceSite = $_POST['fbo_source_site'] ?? [];
        $postedOffsetSite = $_POST['fbo_offset_site'] ?? [];
        $activeSiteRowSets = [];

        foreach ($transportableSites as $ts) {
            $sk = $ts['key'];
            $sitePosted = is_array($postedFboSite[$sk] ?? null) ? $postedFboSite[$sk] : [];
            $siteRows = [];
            $sTotOcc = 0.0;
            $sTotBw  = 0.0;
            $sMaxBand = '';
            $sMaxOcc  = -1.0;

            foreach ($bandsSpec as $idx => $b) {
                $occVal = isset($sitePosted[$idx]) && is_numeric($sitePosted[$idx])
                    ? max(0.0, min(100.0, (float)$sitePosted[$idx]))
                    : (float)$b['default_occ'];
                $occVal = round($occVal, 2);
                $occSpec = round(($occVal / 100.0) * (float)$b['bw'], 3);
                $sTotOcc += $occSpec;
                $sTotBw  += (float)$b['bw'];
                if ($occVal > $sMaxOcc) {
                    $sMaxOcc  = $occVal;
                    $sMaxBand = $b['name'];
                }
                $siteRows[] = [
                    'no'           => (int)$b['no'],
                    'name'         => $b['name'],
                    'lower'        => (int)$b['lower'],
                    'upper'        => (int)$b['upper'],
                    'occ_pct'      => $occVal,
                    'avail_bw'     => (float)$b['bw'],
                    'occ_spectrum' => $occSpec,
                ];
            }
            $sAvgPct = $sTotBw > 0 ? round(($sTotOcc / $sTotBw) * 100.0, 2) : 0.0;
            $fboBySite[$sk] = [
                'key'           => $sk,
                'city'          => $ts['city'],
                'city_norm'     => $ts['city_norm'],
                'location'      => $ts['location'],
                'lat'           => $ts['lat'],
                'lng'           => $ts['lng'],
                'status'        => $ts['status'],
                'issue_note'    => $ts['issue_note'],
                'fbo_source'    => trim((string)($postedSourceSite[$sk] ?? 'Raw 1 & Raw 2')),
                'fbo_offset_db' => (float)($postedOffsetSite[$sk] ?? 4),
                'fbo_rows'      => $siteRows,
                'total_occ'     => round($sTotOcc, 3),
                'total_bw'      => round($sTotBw, 3),
                'avg_pct'       => $sAvgPct,
                'max_band'      => $sMaxBand,
                'max_pct'       => $sMaxOcc,
            ];
            if ($ts['status'] === 'aktif') {
                $activeSiteRowSets[] = $siteRows;
            }
        }

        // Hitung fbo_rows agregat (rata-rata seluruh site aktif) untuk kompatibilitas KPI & ringkasan
        $fboRows = [];
        $actCnt = count($activeSiteRowSets);
        foreach ($bandsSpec as $idx => $b) {
            if ($actCnt > 0) {
                $sumPct = 0.0;
                foreach ($activeSiteRowSets as $sr) {
                    $sumPct += (float)$sr[$idx]['occ_pct'];
                }
                $occVal = round($sumPct / $actCnt, 2);
            } else {
                $occVal = (float)$b['default_occ'];
            }
            $fboRows[] = [
                'no'           => (int)$b['no'],
                'name'         => $b['name'],
                'lower'        => (int)$b['lower'],
                'upper'        => (int)$b['upper'],
                'occ_pct'      => $occVal,
                'avail_bw'     => (float)$b['bw'],
                'occ_spectrum' => round(($occVal / 100.0) * (float)$b['bw'], 3),
            ];
        }
    } else {
        $fboRows = [];
        foreach ($bandsSpec as $idx => $b) {
            $occVal = isset($postedFbo[$idx]) && is_numeric($postedFbo[$idx])
                ? max(0.0, min(100.0, (float)$postedFbo[$idx]))
                : (float)$b['default_occ'];
            $fboRows[] = [
                'no'           => (int)$b['no'],
                'name'         => $b['name'],
                'lower'        => (int)$b['lower'],
                'upper'        => (int)$b['upper'],
                'occ_pct'      => round($occVal, 2),
                'avail_bw'     => (float)$b['bw'],
                'occ_spectrum' => round(($occVal / 100.0) * (float)$b['bw'], 3),
            ];
        }
    }

    // F. Catatan Analisis & Opsional Import File Lampiran ROL 24 Kolom (.xlsx/.csv)
    $analysisNotes = trim($_POST['analysis_notes'] ?? '');
    $importedRolCount = 0;

    // G. Upload Dokumentasi & Scan SPT (Single + Multi-SPT Mingguan)
    $saveUpload = function (string $field, string $prefix, array $allowedExts) use ($uploadBaseDir): string {
        if (!empty($_FILES[$field]['name']) && $_FILES[$field]['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));
            if (in_array($ext, $allowedExts, true)) {
                $fName = $prefix . '_' . time() . '_' . rand(100, 999) . '.' . $ext;
                $dest = $uploadBaseDir . '/' . $fName;
                if (move_uploaded_file($_FILES[$field]['tmp_name'], $dest)) {
                    return 'uploads/spektrum_frekuensi/' . $fName;
                }
            }
        }
        return '';
    };
    $docPhoto1 = $saveUpload('file_doc_photo_1', 'DOC1', ['jpg', 'jpeg', 'png']);
    $docPhoto2 = $saveUpload('file_doc_photo_2', 'DOC2', ['jpg', 'jpeg', 'png']);
    $sptScanPath = $saveUpload('file_spt_scan', 'SPT', ['pdf', 'docx', 'jpg', 'jpeg', 'png']);
    $sptScanName = $sptScanPath !== '' ? (string)($_FILES['file_spt_scan']['name'] ?? '') : '';

    // Multi-SPT Mingguan (untuk Rutin Bergerak & Transportable)
    $sptScansList = [];
    if ($sptScanPath !== '') {
        $sptScansList[] = ['path' => $sptScanPath, 'name' => $sptScanName, 'spt_number' => $sptNumber];
    }
    if (!empty($_FILES['file_spt_weekly']['name']) && is_array($_FILES['file_spt_weekly']['name'])) {
        $wCount = count($_FILES['file_spt_weekly']['name']);
        for ($wi = 0; $wi < $wCount; $wi++) {
            if (($_FILES['file_spt_weekly']['error'][$wi] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) continue;
            $wOrig = (string)$_FILES['file_spt_weekly']['name'][$wi];
            $wExt = strtolower(pathinfo($wOrig, PATHINFO_EXTENSION));
            if (!in_array($wExt, ['pdf', 'docx', 'jpg', 'jpeg', 'png'], true)) continue;
            $wSaved = 'SPT_W' . ($wi + 1) . '_' . time() . '_' . rand(100, 999) . '.' . $wExt;
            $wDest = $uploadBaseDir . '/' . $wSaved;
            if (move_uploaded_file($_FILES['file_spt_weekly']['tmp_name'][$wi], $wDest)) {
                $wRel = 'uploads/spektrum_frekuensi/' . $wSaved;
                $sptScansList[] = [
                    'path'       => $wRel,
                    'name'       => $wOrig,
                    'spt_number' => $sptNumbersArr[$wi] ?? $sptNumber,
                ];
                if ($sptScanPath === '') {
                    $sptScanPath = $wRel;
                    $sptScanName = $wOrig;
                }
            }
        }
    }

    if ($sptNumber === '' || (!$isTrans && $kabKota === '' && $monitoringPoint === '')) {
        $errorMsg = $isRoutine
            ? "Daftar Nomor SPT Mingguan bulan pelaksanaan wajib diisi!"
            : "Nomor SPT dan Kabupaten/Kota atau Titik Pemantauan wajib diisi!";
        $activeTab = 'form';
    } elseif ($isTrans && empty($activeTransCityNorms)) {
        $errorMsg = "Minimal 1 dari 3 site Transportable (Berau, Kutim, Balikpapan) harus berstatus Aktif agar data dapat dilaporkan.";
        $activeTab = 'form';
    } else {
        // Opsional: Impor file Lampiran ROL 24 Kolom (.xlsx/.csv) ke sfr_newrol_records
        if (!empty($_FILES['file_lampiran_rol']['name']) && $_FILES['file_lampiran_rol']['error'] === UPLOAD_ERR_OK) {
            $rolExt = strtolower(pathinfo($_FILES['file_lampiran_rol']['name'], PATHINFO_EXTENSION));
            if (in_array($rolExt, ['xlsx', 'csv'], true)) {
                $rolSavedName = 'ROL_DRAFT_' . time() . '_' . rand(100, 999) . '.' . $rolExt;
                $rolDest = $uploadImportsDir . '/' . $rolSavedName;
                if (move_uploaded_file($_FILES['file_lampiran_rol']['tmp_name'], $rolDest)) {
                    try {
                        $parsedRol = SpreadsheetReader::parseFile($rolDest, $rolExt);
                        $cityNorm = strtoupper($location);
                        if (stripos($cityNorm, 'MAHAKAM ULU') !== false || stripos($cityNorm, 'MAHULU') !== false) $cityNorm = 'MAHAKAM ULU';
                        elseif (stripos($cityNorm, 'KUTAI KARTANEGARA') !== false || stripos($cityNorm, 'KUKAR') !== false) $cityNorm = 'KUTAI KARTANEGARA';
                        elseif (stripos($cityNorm, 'KUTAI TIMUR') !== false || stripos($cityNorm, 'KUTIM') !== false) $cityNorm = 'KUTAI TIMUR';
                        elseif (stripos($cityNorm, 'KUTAI BARAT') !== false || stripos($cityNorm, 'KUBAR') !== false) $cityNorm = 'KUTAI BARAT';
                        elseif (stripos($cityNorm, 'PENAJAM') !== false || stripos($cityNorm, 'PPU') !== false) $cityNorm = 'PENAJAM PASER UTARA';
                        elseif (stripos($cityNorm, 'PASER') !== false) $cityNorm = 'PASER';
                        elseif (stripos($cityNorm, 'BERAU') !== false) $cityNorm = 'BERAU';
                        elseif (stripos($cityNorm, 'BALIKPAPAN') !== false) $cityNorm = 'KOTA BALIKPAPAN';
                        elseif (stripos($cityNorm, 'BONTANG') !== false) $cityNorm = 'KOTA BONTANG';
                        elseif (stripos($cityNorm, 'SAMARINDA') !== false) $cityNorm = 'KOTA SAMARINDA';

                        $hdrRowIdx = -1;
                        foreach ($parsedRol as $ri => $rArr) {
                            $joined = strtolower(implode(' ', $rArr));
                            if (strpos($joined, 'pita frekuensi') !== false && strpos($joined, 'legalitas') !== false) {
                                $hdrRowIdx = $ri;
                                break;
                            }
                        }
                        if ($hdrRowIdx >= 0) {
                            $batchTag = 'DRAFT_ROL_' . preg_replace('/[^A-Za-z0-9]/', '_', $sptNumber) . '_' . date('YmdHis');
                            $stmtRolIns = $pdo->prepare("
                                INSERT INTO sfr_newrol_records
                                (batch_name, upt, station_type, obs_date, obs_time, band, freq_band, frequency, service, sub_service, emission_class, station_class, azimuth, level_db, identification, legality, notes, province, city, district, village, latitude, longitude, spt_number, input_date, newrol_id)
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                            ");
                            $pdo->beginTransaction();
                            for ($ri = $hdrRowIdx + 1; $ri < count($parsedRol); $ri++) {
                                $row = $parsedRol[$ri];
                                $freqBandVal = trim((string)($row[6] ?? ''));
                                $freqVal = trim((string)($row[7] ?? ''));
                                if ($freqBandVal === '' && $freqVal === '') continue;
                                $rowCity = trim((string)($row[18] ?? '')) ?: $cityNorm;
                                $rowSpt = trim((string)($row[23] ?? '')) ?: $sptNumber;
                                $stmtRolIns->execute([
                                    $batchTag,
                                    trim((string)($row[1] ?? '')) ?: 'Balai Monitor Kelas I Samarinda',
                                    trim((string)($row[2] ?? '')) ?: 'Jinjing',
                                    trim((string)($row[3] ?? '')) ?: $startDate,
                                    trim((string)($row[4] ?? '')),
                                    trim((string)($row[5] ?? '')),
                                    $freqBandVal,
                                    is_numeric(str_replace(',', '.', $freqVal)) ? (float)str_replace(',', '.', $freqVal) : 0.0,
                                    trim((string)($row[8] ?? '')),
                                    trim((string)($row[9] ?? '')),
                                    trim((string)($row[10] ?? '')),
                                    trim((string)($row[11] ?? '')),
                                    trim((string)($row[12] ?? '')),
                                    trim((string)($row[13] ?? '')),
                                    trim((string)($row[14] ?? '')),
                                    trim((string)($row[15] ?? '')) ?: 'BELUM DIKETAHUI',
                                    trim((string)($row[16] ?? '')),
                                    trim((string)($row[17] ?? '')) ?: 'KALIMANTAN TIMUR',
                                    $rowCity,
                                    trim((string)($row[19] ?? '')),
                                    trim((string)($row[20] ?? '')),
                                    trim((string)($row[21] ?? '')) !== '' ? (float)str_replace(',', '.', (string)$row[21]) : $lat,
                                    trim((string)($row[22] ?? '')) !== '' ? (float)str_replace(',', '.', (string)$row[22]) : $lng,
                                    $rowSpt,
                                    date('Y-m-d'),
                                    ''
                                ]);
                                $importedRolCount++;
                            }
                            $pdo->commit();
                        }
                    } catch (Exception $eRol) {
                        if ($pdo->inTransaction()) $pdo->rollBack();
                    }
                }
            }
        }

        if ($subType === 'rutin_transportable') {
            $title = "Monitoring Rutin 15 Pita Frekuensi Radio Transportable (" . implode(', ', $activeTransCities) . ") — Bulan {$routineMonthName} {$routineYear}";
            $targetName = "Monitoring Rutin Transportable (" . implode(', ', $activeTransCities) . ")";
        } elseif ($subType === 'rutin_bergerak') {
            $title = "Monitoring Rutin 15 Pita Frekuensi Radio Bergerak di {$location} — Bulan {$routineMonthName} {$routineYear}";
            $targetName = "Monitoring Rutin Bergerak 15 Pita — {$location}";
        } else {
            $title = "Pemantauan Spektrum Frekuensi Radio dan APT di " . $location;
            $targetName = "Monitoring 15 Pita Frekuensi — " . $location;
        }
        $frequency = "15 Pita (87–2400 MHz)";

        $subTypeLabelMap = [
            'pemantauan_15_pita'  => 'Pemantauan 15 Pita',
            'rutin_bergerak'      => 'Monitoring Rutin 15 Pita Bergerak',
            'rutin_transportable' => 'Monitoring Rutin 15 Pita Transportable',
        ];

        $techDataArray = [
            'sfr_sub_type'          => $subType,
            'sfr_sub_type_label'    => $subTypeLabelMap[$subType] ?? 'Pemantauan 15 Pita',
            'monitoring_point'      => $monitoringPoint ?: $location,
            'transportable_sites'   => $transportableSites,
            'active_trans_cities'   => $activeTransCityNorms,
            'nota_date'             => $notaDate,
            'target_isr_goal'       => $targetIsrGoal,
            'target_isr_monitored'  => $targetIsrMon,
            'fbo_rows'              => $fboRows,
            'fbo_by_site'           => $fboBySite,
            'fbo_source'            => trim($_POST['fbo_source'] ?? 'Raw 1 & Raw 2'),
            'fbo_offset_db'         => (float)($_POST['fbo_offset_db'] ?? 4),
            'instruments'           => $instrumentsArr,
            'equipment_used'        => "{$instrumentReceiver} + {$instrumentAntenna}",
            'measurement_vehicle'   => $measurementVehicle,
            'analysis_notes'        => $analysisNotes,
            'recommendation'        => $analysisNotes,
            'compliance_status'     => $subTypeLabelMap[$subType] ?? '15 Pita SFR',
            'attachments'           => [
                'doc_photo_1'   => $docPhoto1,
                'doc_photo_2'   => $docPhoto2,
                'spt_scan'      => $sptScanPath,
                'spt_scan_name' => $sptScanName,
                'spt_scans'     => $sptScansList,
            ],
            'spt_data'              => [
                'spt_number'    => $sptNumber,
                'spt_numbers'   => $sptNumbersArr,
                'spt_date'      => $sptDate,
                'activity_name' => $activityName,
                'kab_kota'      => $location,
                'start_date'    => $startDate,
                'end_date'      => $endDate,
                'period_month'  => $isRoutine ? $routineMonth : null,
                'period_year'   => $isRoutine ? $routineYear : null,
                'period_label'  => $isRoutine ? "{$routineMonthName} {$routineYear}" : '',
            ],
            'officers'              => $officersList,
        ];

        $editReportId = (int)($_POST['edit_report_id'] ?? 0);
        $existingEditRow = null;
        if ($editReportId > 0) {
            $stChk = $pdo->prepare("SELECT * FROM monitoring_reports WHERE id = ? AND category_id = ? LIMIT 1");
            $stChk->execute([$editReportId, $categoryId]);
            $existingEditRow = $stChk->fetch(PDO::FETCH_ASSOC) ?: null;
            if ($existingEditRow) {
                $oldTech = json_decode((string)($existingEditRow['technical_data'] ?? ''), true);
                if (is_array($oldTech)) {
                    if (empty($techDataArray['spt_data']['spt_scans']) && !empty($oldTech['spt_data']['spt_scans'])) {
                        $techDataArray['spt_data']['spt_scans'] = $oldTech['spt_data']['spt_scans'];
                    }
                    if (empty($techDataArray['spt_data']['spt_scan_file']) && !empty($oldTech['spt_data']['spt_scan_file'])) {
                        $techDataArray['spt_data']['spt_scan_file'] = $oldTech['spt_data']['spt_scan_file'];
                    }
                    if (empty($techDataArray['fbo_data']) && !empty($oldTech['fbo_data'])) {
                        $techDataArray['fbo_data'] = $oldTech['fbo_data'];
                    }
                }
            }
        }

        $prefix = 'MON-SPF-' . date('Y');
        $stmtSeq = $pdo->prepare("SELECT COUNT(*) FROM monitoring_reports WHERE report_code LIKE ?");
        $stmtSeq->execute([$prefix . '%']);
        $seq = (int)$stmtSeq->fetchColumn() + 1;
        $reportCode = $existingEditRow ? (string)$existingEditRow['report_code'] : sprintf("%s-%03d", $prefix, $seq);

        try {
            if ($existingEditRow) {
                $nowStr = date('Y-m-d H:i:s');
                $stmtUpd = $pdo->prepare("
                    UPDATE monitoring_reports SET
                        title = ?, target_name = ?, frequency = ?, location = ?,
                        latitude = ?, longitude = ?, date_monitored = ?, technical_data = ?,
                        updated_at = ?
                    WHERE id = ?
                ");
                $stmtUpd->execute([
                    $title, $targetName, $frequency, $location,
                    $lat, $lng, $dateMonitored,
                    json_encode($techDataArray, JSON_UNESCAPED_UNICODE),
                    $nowStr, $editReportId
                ]);
                $newSfrDraftId = $editReportId;
            } else {
                $stmtIns = $pdo->prepare("
                    INSERT INTO monitoring_reports (
                        report_code, category_id, title, user_id, target_name, frequency,
                        location, latitude, longitude, date_monitored, status, technical_data,
                        created_at, updated_at
                    ) VALUES (
                        ?, ?, ?, ?, ?, ?,
                        ?, ?, ?, ?, ?, ?,
                        datetime('now'), datetime('now')
                    )
                ");
                $stmtIns->execute([
                    $reportCode,
                    $categoryId,
                    $title,
                    $currentUser['id'],
                    $targetName,
                    $frequency,
                    $location,
                    $lat,
                    $lng,
                    $dateMonitored,
                    'draft',
                    json_encode($techDataArray, JSON_UNESCAPED_UNICODE)
                ]);
                $newSfrDraftId = (int)$pdo->lastInsertId();
            }
            $rolNote = $importedRolCount > 0 ? " (+ <strong>{$importedRolCount}</strong> baris frekuensi ROL berhasil diimpor)" : "";

            $successMsg = "Draft Laporan SFR 15 Pita berhasil disimpan (<strong>$reportCode</strong>){$rolNote}. "
                        . "<a href='report_detail.php?id={$newSfrDraftId}' class='btn btn-xs btn-success rounded-pill ms-2 fw-bold'><i class='fa fa-clipboard-check me-1'></i> Cek Berkas &amp; Submit</a> "
                        . "<a href='verification.php?status=draft' class='btn btn-xs btn-outline-primary rounded-pill ms-1 fw-semibold'>Lihat Draft Saya</a>";
            $activeTab = 'drafts';
        } catch (Exception $e) {
            $errorMsg = "Gagal menyimpan draft laporan SFR: " . $e->getMessage();
            $activeTab = 'form';
        }
    }
}

// =====================================================================
// ACTION E: UPLOAD DATA EXCEL / CSV NEW ROL (RAW 24 KOLOM -> PETA & LAMPIRAN, PK WORKBOOK, ATAU REKAP 6 KOLOM)
// =====================================================================
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload_new_rol') {
    $activeTab = 'newrol';
    if (!isset($_FILES['new_rol_file']) || $_FILES['new_rol_file']['error'] !== UPLOAD_ERR_OK) {
        $errorMsg = "Gagal mengunggah berkas ROL. Pastikan berkas dipilih dengan benar.";
    } else {
        $file = $_FILES['new_rol_file'];
        $originalName = (string)$file['name'];
        $fileSize = (int)$file['size'];
        $tmpPath = $file['tmp_name'];
        $rolMonth = trim((string)($_POST['rol_month'] ?? 'Oktober'));
        $rolYear = (int)($_POST['rol_year'] ?? $selectedYear);
        if ($rolYear < 2020 || $rolYear > 2035) $rolYear = (int)$selectedYear;
        $importMode = trim((string)($_POST['import_mode'] ?? 'replace_year'));
        if (!in_array($importMode, ['replace_year', 'append', 'replace_all'], true)) {
            $importMode = 'replace_year';
        }
        $stationOverride = trim((string)($_POST['station_type_override'] ?? 'auto'));
        if (!in_array($stationOverride, ['auto', 'Jinjing', 'Bergerak', 'Transportable'], true)) {
            $stationOverride = 'auto';
        }
        $notes = trim((string)($_POST['notes'] ?? "Upload Berkas ROL ($originalName) Periode $rolMonth $rolYear"));
        if ($notes === '') $notes = "Upload Berkas ROL ($originalName) Periode $rolMonth $rolYear";

        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if (!in_array($ext, ['xlsx', 'xls', 'csv'], true)) {
            $errorMsg = "Format berkas tidak didukung. Harap unggah berkas .xlsx, .xls, atau .csv.";
        } else {
            $batchCode = 'IMP-ROL-' . date('Ymd-His') . '-' . substr(uniqid(), -4);
            $savedFilename = $batchCode . '.' . $ext;
            $dest = $uploadImportsDir . '/' . $savedFilename;
            $relPath = 'uploads/imports/' . $savedFilename;

            if (move_uploaded_file($tmpPath, $dest)) {
                try {
                    // Cek apakah workbook PK Multi-Sheet (.xlsx berisi sheet CAPAIAN PK / FEBRUARY..OCTOBER)
                    $isPkWorkbook = false;
                    if ($ext === 'xlsx' && class_exists('ZipArchive')) {
                        $zChk = new ZipArchive();
                        if ($zChk->open($dest) === true) {
                            $wbXmlStr = $zChk->getFromName('xl/workbook.xml');
                            if ($wbXmlStr && preg_match('/CAPAIAN PK|FEBRUARY|OCTOBER/i', $wbXmlStr)) {
                                $isPkWorkbook = true;
                            }
                            $zChk->close();
                        }
                    }

                    if ($isPkWorkbook) {
                        require_once __DIR__ . '/../../newrol_importer.php';
                        $impPk = NewRolImporter::processUpload($dest, $ext, $rolMonth, $rolYear, $batchCode);
                        $successMsg = "<strong>" . htmlspecialchars($impPk['message']) . "</strong>";
                    } else {
                        $rows = SpreadsheetReader::parseFile($dest, $ext);
                        if (empty($rows)) {
                            throw new Exception("Berkas kosong atau format tidak dapat dibaca.");
                        }

                        // Deteksi apakah ini berkas Export ROL 24 Kolom (berisi Frekuensi + Lat/Long atau Jenis Stasiun atau Legalitas)
                        $rawHeaderIdx = -1;
                        $scanLim = min(18, count($rows));
                        for ($hi = 0; $hi < $scanLim; $hi++) {
                            $rowJoin = strtolower(implode(' | ', array_map('strval', $rows[$hi])));
                            $hasFreq = (strpos($rowJoin, 'frekuensi') !== false || strpos($rowJoin, 'frequency') !== false);
                            $hasGeoOrRol = (
                                strpos($rowJoin, 'lat') !== false
                                || strpos($rowJoin, 'lintang') !== false
                                || strpos($rowJoin, 'jenis stasiun') !== false
                                || strpos($rowJoin, 'legalitas') !== false
                                || strpos($rowJoin, 'pita frekuensi') !== false
                            );
                            if ($hasFreq && $hasGeoOrRol) {
                                $rawHeaderIdx = $hi;
                                break;
                            }
                        }

                        if ($rawHeaderIdx >= 0) {
                            // ===========================================================
                            // MODE A: IMPORT BERKAS EXPORT ROL 24 KOLOM -> sfr_newrol_records
                            // ===========================================================
                            $hdrRow = $rows[$rawHeaderIdx];
                            $col = [
                                'upt' => 1, 'station_type' => 2, 'obs_date' => 3, 'obs_time' => 4,
                                'band' => 5, 'freq_band' => 6, 'frequency' => 7, 'service' => 8,
                                'sub_service' => 9, 'emission_class' => 10, 'station_class' => 11,
                                'azimuth' => 12, 'level_db' => 13, 'identification' => 14,
                                'legality' => 15, 'notes' => 16, 'province' => 17, 'city' => 18,
                                'district' => 19, 'village' => 20, 'latitude' => 21, 'longitude' => 22,
                                'spt_number' => 23, 'input_date' => 24, 'newrol_id' => 25,
                            ];

                            foreach ($hdrRow as $ci => $hRaw) {
                                $h = strtolower(preg_replace('/\s+/', ' ', trim((string)$hRaw)));
                                if ($h === '') continue;
                                if ($h === 'upt' || strpos($h, 'unit pelaksana') !== false) $col['upt'] = $ci;
                                elseif (strpos($h, 'jenis stasiun') !== false || strpos($h, 'station type') !== false || strpos($h, 'metode') !== false) $col['station_type'] = $ci;
                                elseif ($h === 'tanggal' || $h === 'tgl' || strpos($h, 'tgl observasi') !== false || strpos($h, 'obs date') !== false || strpos($h, 'tanggal ukur') !== false) $col['obs_date'] = $ci;
                                elseif ($h === 'waktu' || $h === 'jam' || strpos($h, 'obs time') !== false) $col['obs_time'] = $ci;
                                elseif ($h === 'band') $col['band'] = $ci;
                                elseif (strpos($h, 'pita frekuensi') !== false || strpos($h, 'freq band') !== false) $col['freq_band'] = $ci;
                                elseif ($h === 'frekuensi' || $h === 'frequency' || strpos($h, 'frekuensi (mhz)') !== false || strpos($h, 'freq (mhz)') !== false) $col['frequency'] = $ci;
                                elseif ($h === 'dinas' || $h === 'service') $col['service'] = $ci;
                                elseif (strpos($h, 'sub service') !== false || strpos($h, 'subservice') !== false || strpos($h, 'sub dinas') !== false) $col['sub_service'] = $ci;
                                elseif (strpos($h, 'emisi') !== false || strpos($h, 'emission') !== false) $col['emission_class'] = $ci;
                                elseif (strpos($h, 'kelas stasiun') !== false || strpos($h, 'station class') !== false) $col['station_class'] = $ci;
                                elseif (strpos($h, 'azimuth') !== false || strpos($h, 'azimut') !== false) $col['azimuth'] = $ci;
                                elseif ($h === 'level' || strpos($h, 'level') !== false || strpos($h, 'field') !== false) $col['level_db'] = $ci;
                                elseif (strpos($h, 'identifikasi') !== false || strpos($h, 'identification') !== false) $col['identification'] = $ci;
                                elseif (strpos($h, 'legalitas') !== false || strpos($h, 'legality') !== false) $col['legality'] = $ci;
                                elseif (strpos($h, 'keterangan') !== false || strpos($h, 'notes') !== false || strpos($h, 'catatan') !== false) $col['notes'] = $ci;
                                elseif (strpos($h, 'provinsi') !== false || strpos($h, 'province') !== false) $col['province'] = $ci;
                                elseif (strpos($h, 'kab/kota') !== false || strpos($h, 'kabupaten') !== false || $h === 'kota' || $h === 'city') $col['city'] = $ci;
                                elseif (strpos($h, 'kecamatan') !== false || strpos($h, 'district') !== false) $col['district'] = $ci;
                                elseif (strpos($h, 'kel/desa') !== false || strpos($h, 'kelurahan') !== false || strpos($h, 'desa') !== false || strpos($h, 'village') !== false) $col['village'] = $ci;
                                elseif ($h === 'lat' || strpos($h, 'latitude') !== false || strpos($h, 'lintang') !== false) $col['latitude'] = $ci;
                                elseif ($h === 'long' || $h === 'lng' || $h === 'lon' || strpos($h, 'longitude') !== false || strpos($h, 'bujur') !== false) $col['longitude'] = $ci;
                                elseif (strpos($h, 'spt') !== false) $col['spt_number'] = $ci;
                                elseif (strpos($h, 'tgl input') !== false || strpos($h, 'input date') !== false) $col['input_date'] = $ci;
                                elseif (strpos($h, 'newrol') !== false || $h === 'id rol') $col['newrol_id'] = $ci;
                            }

                            $monthNumMap = [
                                'januari' => '01', 'februari' => '02', 'maret' => '03', 'april' => '04',
                                'mei' => '05', 'juni' => '06', 'juli' => '07', 'agustus' => '08',
                                'september' => '09', 'oktober' => '10', 'november' => '11', 'desember' => '12'
                            ];
                            $defaultDate = sprintf('%04d-%s-01', $rolYear, $monthNumMap[strtolower($rolMonth)] ?? date('m'));

                            $parseRolDate = function ($raw) use ($defaultDate): string {
                                $s = trim((string)$raw);
                                if ($s === '') return $defaultDate;
                                if (is_numeric($s) && (float)$s > 30000 && (float)$s < 70000) {
                                    return gmdate('Y-m-d', (int)round(((float)$s - 25569) * 86400));
                                }
                                if (preg_match('/^(\d{4})[-\/](\d{1,2})[-\/](\d{1,2})/', $s, $m)) {
                                    return sprintf('%04d-%02d-%02d', (int)$m[1], (int)$m[2], (int)$m[3]);
                                }
                                if (preg_match('/^(\d{1,2})[-\/](\d{1,2})[-\/](\d{4})/', $s, $m)) {
                                    return sprintf('%04d-%02d-%02d', (int)$m[3], (int)$m[2], (int)$m[1]);
                                }
                                $ts = strtotime($s);
                                return $ts ? date('Y-m-d', $ts) : $defaultDate;
                            };

                            $parseRolCoord = function ($raw): ?float {
                                $s = trim((string)$raw);
                                if ($s === '' || $s === '-') return null;
                                // DMS format: e.g. 0°30'07.6"S or 117°09'13.4"E
                                if (preg_match('/(\d+)[°\s]+(\d+)[\'\s]+([\d.,]+)["\s]*([NSEW])?/i', $s, $m)) {
                                    $deg = (float)$m[1];
                                    $min = (float)$m[2];
                                    $sec = (float)str_replace(',', '.', $m[3]);
                                    $val = $deg + ($min / 60.0) + ($sec / 3600.0);
                                    $dir = strtoupper($m[4] ?? '');
                                    if ($dir === 'S' || $dir === 'W') $val = -$val;
                                    return round($val, 6);
                                }
                                $sNum = str_replace([' ', '°'], '', $s);
                                if (strpos($sNum, ',') !== false && strpos($sNum, '.') === false) {
                                    $sNum = str_replace(',', '.', $sNum);
                                }
                                return is_numeric($sNum) ? round((float)$sNum, 6) : null;
                            };

                            $normRolCity = function (string $cRaw): string {
                                $u = strtoupper(trim(preg_replace('/\s+/', ' ', $cRaw)));
                                if ($u === '') return '';
                                if (strpos($u, 'MAHAKAM ULU') !== false || strpos($u, 'MAHULU') !== false) return 'MAHAKAM ULU';
                                if (strpos($u, 'KUTAI KARTANEGARA') !== false || strpos($u, 'KUTAI KARTANEGERA') !== false || strpos($u, 'KUKAR') !== false) return 'KUTAI KARTANEGARA';
                                if (strpos($u, 'KUTAI TIMUR') !== false || strpos($u, 'KUTIM') !== false) return 'KUTAI TIMUR';
                                if (strpos($u, 'KUTAI BARAT') !== false || strpos($u, 'KUBAR') !== false) return 'KUTAI BARAT';
                                if (strpos($u, 'PENAJAM') !== false || strpos($u, 'PPU') !== false) return 'PENAJAM PASER UTARA';
                                if (strpos($u, 'PASER') !== false) return 'PASER';
                                if (strpos($u, 'BERAU') !== false) return 'BERAU';
                                if (strpos($u, 'BALIKPAPAN') !== false) return 'KOTA BALIKPAPAN';
                                if (strpos($u, 'BONTANG') !== false) return 'KOTA BONTANG';
                                if (strpos($u, 'SAMARINDA') !== false) return 'KOTA SAMARINDA';
                                return preg_replace('/^(KAB\.?\s*|KABUPATEN\s+)/i', '', $u);
                            };

                            $normStationType = function (string $stRaw) use ($stationOverride): string {
                                if ($stationOverride !== 'auto') return $stationOverride;
                                $low = strtolower(trim($stRaw));
                                if (strpos($low, 'transport') !== false) return 'Transportable';
                                if (strpos($low, 'bergerak') !== false || strpos($low, 'mobile') !== false || strpos($low, 'mumf') !== false) return 'Bergerak';
                                return 'Jinjing';
                            };

                            $pdo->beginTransaction();
                            try {
                                if ($importMode === 'replace_all') {
                                    $pdo->exec("DELETE FROM sfr_newrol_records");
                                } elseif ($importMode === 'replace_year') {
                                    $stDelYr = $pdo->prepare("DELETE FROM sfr_newrol_records WHERE " . sqlYear('obs_date') . " = ?");
                                    $stDelYr->execute([(string)$rolYear]);
                                }

                                $stInsRol = $pdo->prepare("
                                    INSERT INTO sfr_newrol_records
                                    (batch_name, upt, station_type, obs_date, obs_time, band, freq_band, frequency, service, sub_service, emission_class, station_class, azimuth, level_db, identification, legality, notes, province, city, district, village, latitude, longitude, spt_number, input_date, newrol_id)
                                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                                ");

                                $importedRows = 0;
                                $withCoords = 0;
                                $coordKeys = [];
                                $citiesSeen = [];
                                $stCounts = ['Jinjing' => 0, 'Bergerak' => 0, 'Transportable' => 0];

                                for ($ri = $rawHeaderIdx + 1; $ri < count($rows); $ri++) {
                                    $r = $rows[$ri];
                                    if (!is_array($r)) continue;
                                    $freqRaw = trim((string)($r[$col['frequency']] ?? ''));
                                    $bandRaw = trim((string)($r[$col['freq_band']] ?? ''));
                                    $cityRaw = trim((string)($r[$col['city']] ?? ''));
                                    if ($freqRaw === '' && $bandRaw === '' && $cityRaw === '') continue;
                                    if (stripos($cityRaw, 'total') !== false || stripos($bandRaw, 'total') !== false) continue;

                                    $cityNorm = $normRolCity($cityRaw);
                                    $stType = $normStationType((string)($r[$col['station_type']] ?? ''));
                                    $obsDate = $parseRolDate($r[$col['obs_date']] ?? '');
                                    $freqNum = (float)str_replace(',', '.', preg_replace('/[^0-9.,\-]/', '', $freqRaw));

                                    $latVal = $parseRolCoord($r[$col['latitude']] ?? null);
                                    $lngVal = $parseRolCoord($r[$col['longitude']] ?? null);
                                    // Perbaiki otomatis jika lat/lng tertukar (Kaltim: lat sekitar -3..+4, lng sekitar 113..120)
                                    if ($latVal !== null && $lngVal !== null && abs($latVal) > 50 && abs($lngVal) < 20) {
                                        $tmpC = $latVal;
                                        $latVal = $lngVal;
                                        $lngVal = $tmpC;
                                    }

                                    $azRaw = trim((string)($r[$col['azimuth']] ?? ''));
                                    $lvRaw = trim((string)($r[$col['level_db']] ?? ''));
                                    $azVal = ($azRaw !== '' && is_numeric(str_replace(',', '.', $azRaw))) ? (float)str_replace(',', '.', $azRaw) : null;
                                    $lvVal = ($lvRaw !== '' && is_numeric(str_replace(',', '.', $lvRaw))) ? (float)str_replace(',', '.', $lvRaw) : null;

                                    $stInsRol->execute([
                                        $batchCode,
                                        trim((string)($r[$col['upt']] ?? '')) ?: 'Balai Monitor Kelas I Samarinda',
                                        $stType,
                                        $obsDate,
                                        trim((string)($r[$col['obs_time']] ?? '')),
                                        trim((string)($r[$col['band']] ?? '')),
                                        $bandRaw,
                                        $freqNum,
                                        trim((string)($r[$col['service']] ?? '')),
                                        trim((string)($r[$col['sub_service']] ?? '')),
                                        trim((string)($r[$col['emission_class']] ?? '')),
                                        trim((string)($r[$col['station_class']] ?? '')),
                                        $azVal,
                                        $lvVal,
                                        trim((string)($r[$col['identification']] ?? '')),
                                        trim((string)($r[$col['legality']] ?? '')) ?: 'BELUM DIKETAHUI',
                                        trim((string)($r[$col['notes']] ?? '')),
                                        trim((string)($r[$col['province']] ?? '')) ?: 'KALIMANTAN TIMUR',
                                        $cityNorm,
                                        trim((string)($r[$col['district']] ?? '')),
                                        trim((string)($r[$col['village']] ?? '')),
                                        $latVal,
                                        $lngVal,
                                        trim((string)($r[$col['spt_number']] ?? '')),
                                        $parseRolDate($r[$col['input_date']] ?? date('Y-m-d')),
                                        trim((string)($r[$col['newrol_id']] ?? '')),
                                    ]);

                                    $importedRows++;
                                    $stCounts[$stType] = ($stCounts[$stType] ?? 0) + 1;
                                    if ($cityNorm !== '') $citiesSeen[$cityNorm] = true;
                                    if ($latVal !== null && $lngVal !== null && ($latVal != 0 || $lngVal != 0)) {
                                        $withCoords++;
                                        $coordKeys[$cityNorm . '|' . $stType . '|' . round($latVal, 3) . ',' . round($lngVal, 3)] = true;
                                    }
                                }

                                if ($importedRows === 0) {
                                    throw new Exception("Header ROL ditemukan di baris " . ($rawHeaderIdx + 1) . ", namun tidak ada baris data frekuensi yang valid untuk diimpor.");
                                }

                                // Catat ke riwayat impor (import_history)
                                $modeLabel = $importMode === 'append' ? 'Ditambahkan (Append)' : ($importMode === 'replace_all' ? 'Reset & Ganti Semua' : "Ganti Data Tahun {$rolYear}");
                                $summaryRes = sprintf(
                                    "Impor ROL (%s): %s baris frekuensi di %d titik koordinat (%d Kab/Kota) — Pemantauan SBK: %s, Rutin Bergerak: %s, Rutin Transportable: %s.",
                                    $modeLabel,
                                    number_format($importedRows),
                                    count($coordKeys),
                                    count($citiesSeen),
                                    number_format($stCounts['Jinjing']),
                                    number_format($stCounts['Bergerak']),
                                    number_format($stCounts['Transportable'])
                                );
                                $stmtHist = $pdo->prepare("
                                    INSERT INTO import_history (
                                        import_type, indicator_code, batch_code, original_filename,
                                        saved_filename, file_path, file_size, file_extension,
                                        total_rows, valid_rows, invalid_rows, realization_before,
                                        realization_after, summary_result, status, notes,
                                        user_id, uploader_name, uploader_nip, ip_address, created_at
                                    ) VALUES (
                                        'raw_newrol_records', 'PK.1', ?, ?,
                                        ?, ?, ?, ?,
                                        ?, ?, 0, 100,
                                        100, ?, 'success', ?,
                                        ?, ?, ?, ?, datetime('now')
                                    )
                                ");
                                $stmtHist->execute([
                                    $batchCode, $originalName, $savedFilename, $relPath, $fileSize, $ext,
                                    $importedRows, $withCoords, $summaryRes, $notes,
                                    $currentUser['id'] ?? 1, $currentUser['name'] ?? 'Petugas',
                                    $currentUser['nip'] ?? '-', $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
                                ]);

                                // Sinkronisasi otomatis tabel Rekapitulasi PK Bulanan (sfr_pk_monthly_summary) dari data ROL baru
                                // Mendukung penuh seluruh 12 bulan (Januari - Desember) secara kumulatif s.d. bulan terpilih
                                $monthNumSync = (int)($monthNumMap[strtolower($rolMonth)] ?? (int)date('n'));
                                if ($monthNumSync < 1 || $monthNumSync > 12) $monthNumSync = (int)date('n');
                                $monthNameMap = [
                                    1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',
                                    7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'
                                ];
                                $syncCities = [
                                    'BERAU', 'KOTA BALIKPAPAN', 'KOTA BONTANG', 'KOTA SAMARINDA', 'KUTAI BARAT',
                                    'KUTAI KARTANEGARA', 'KUTAI TIMUR', 'MAHAKAM ULU', 'PASER', 'PENAJAM PASER UTARA'
                                ];
                                // Ambil isr_total & isr_monitored baseline per kota dari file Target ISR (sfr_target_isr) — Target 60% sesuai ND 2026
                                $baseIsrMap = [];
                                $baseIsrMonMap = [];
                                foreach ($pdo->query("SELECT UPPER(TRIM(kab_kota)) c, COUNT(*) tot, SUM(CASE WHEN LOWER(termonitor) = 'v' THEN 1 ELSE 0 END) v_cnt FROM sfr_target_isr GROUP BY UPPER(TRIM(kab_kota))") as $tr) {
                                    $baseIsrMap[$tr['c']] = (int)$tr['tot'];
                                    $baseIsrMonMap[$tr['c']] = (int)$tr['v_cnt'];
                                }
                                if (empty($baseIsrMap)) {
                                    $stBasePk = $pdo->prepare("SELECT UPPER(TRIM(city)) c, MAX(isr_total) tot, MAX(isr_monitored) mon FROM sfr_pk_monthly_summary WHERE year = ? GROUP BY UPPER(TRIM(city))");
                                    $stBasePk->execute([$rolYear]);
                                    foreach ($stBasePk->fetchAll(PDO::FETCH_ASSOC) as $br) {
                                        $baseIsrMap[$br['c']] = (int)$br['tot'];
                                        $baseIsrMonMap[$br['c']] = (int)$br['mon'];
                                    }
                                }

                                // Ambil rekap bulan sebelumnya (jika ada) agar capaian kumulatif tidak turun untuk kota yang sudah termonitor sebelumnya (mis. Mahakam Ulu)
                                $prevMonthMap = [];
                                if ($monthNumSync > 1) {
                                    $stPrevPk = $pdo->prepare("
                                        SELECT UPPER(TRIM(city)) AS city_key, isr_total, isr_target, isr_monitored, band_monitored, iden_total, iden_identified
                                        FROM sfr_pk_monthly_summary
                                        WHERE year = ? AND month_num = (
                                            SELECT MAX(month_num) FROM sfr_pk_monthly_summary WHERE year = ? AND month_num < ?
                                        )
                                    ");
                                    $stPrevPk->execute([$rolYear, $rolYear, $monthNumSync]);
                                    foreach ($stPrevPk->fetchAll(PDO::FETCH_ASSOC) as $pr) {
                                        $prevMonthMap[$pr['city_key']] = $pr;
                                    }
                                }

                                $stRolCityAgg = $pdo->prepare("
                                    SELECT
                                        UPPER(TRIM(city)) AS city_key,
                                        COUNT(*) AS tot_rows,
                                        COUNT(DISTINCT CASE WHEN CAST(freq_band AS INTEGER) BETWEEN 1 AND 15 THEN CAST(freq_band AS INTEGER) END) AS bands_15,
                                        COUNT(DISTINCT CASE WHEN UPPER(TRIM(legality)) = 'BERIZIN' THEN ROUND(frequency, 4) || '|' || UPPER(TRIM(identification)) END) AS uniq_berizin,
                                        SUM(CASE WHEN UPPER(TRIM(legality)) = '' OR UPPER(TRIM(legality)) LIKE '%BELUM DIKETAHUI%' THEN 1 ELSE 0 END) AS unidentified_cnt,
                                        SUM(CASE WHEN UPPER(TRIM(legality)) LIKE '%BELUM DIKETAHUI%' OR UPPER(TRIM(legality)) LIKE '%ILEGAL%' OR UPPER(TRIM(legality)) LIKE '%TIDAK BERIZIN%' OR UPPER(TRIM(legality)) LIKE '%KADALUARSA%' THEN 1 ELSE 0 END) AS perlu_tl_cnt,
                                        SUM(CASE WHEN (UPPER(TRIM(legality)) LIKE '%BELUM DIKETAHUI%' OR UPPER(TRIM(legality)) LIKE '%ILEGAL%' OR UPPER(TRIM(legality)) LIKE '%TIDAK BERIZIN%' OR UPPER(TRIM(legality)) LIKE '%KADALUARSA%')
                                                 AND (COALESCE(tl_done, 0) = 1 OR LOWER(COALESCE(notes, '')) LIKE '%sudah%' OR LOWER(COALESCE(notes, '')) LIKE '%tindak%' OR LOWER(COALESCE(notes, '')) LIKE '%selesai%' OR LOWER(COALESCE(notes, '')) LIKE '%tegur%' OR LOWER(COALESCE(notes, '')) LIKE '%peringat%' OR LOWER(COALESCE(notes, '')) LIKE '%penertib%' OR LOWER(COALESCE(notes, '')) LIKE '%segel%')
                                            THEN 1 ELSE 0 END) AS sudah_tl_cnt
                                    FROM sfr_newrol_records
                                    WHERE " . sqlYear('obs_date') . " = ?
                                      AND " . sqlMonth('obs_date') . " <= ?
                                    GROUP BY UPPER(TRIM(city))
                                ");
                                $stRolCityAgg->execute([(string)$rolYear, $monthNumSync]);
                                $rolAggMap = [];
                                foreach ($stRolCityAgg->fetchAll(PDO::FETCH_ASSOC) as $ar) {
                                    $rolAggMap[$ar['city_key']] = $ar;
                                }

                                $stDelPkM = $pdo->prepare("DELETE FROM sfr_pk_monthly_summary WHERE year = ? AND month_num = ?");
                                $stDelPkM->execute([$rolYear, $monthNumSync]);
                                $stInsPkM = $pdo->prepare("
                                    INSERT INTO sfr_pk_monthly_summary
                                    (year, month_num, month_name, city, isr_total, isr_target, isr_monitored, isr_achieved, band_target, band_monitored, band_achieved, iden_total, iden_target, iden_identified, iden_achieved, pk_achieved)
                                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                                ");
                                foreach ($syncCities as $scity) {
                                    $ag      = $rolAggMap[$scity] ?? null;
                                    $prevC   = $prevMonthMap[$scity] ?? null;
                                    $isrTotC = (int)($baseIsrMap[$scity] ?? ($prevC['isr_total'] ?? 0));
                                    $isrTgtC = round($isrTotC * 0.6, 1); // Target 60% dari total ISR pada file Target ISR (ND 2026)
                                    $totR    = max($ag ? (int)$ag['tot_rows'] : 0, (int)($prevC['iden_total'] ?? 0));
                                    $uniqB   = $ag ? (int)$ag['uniq_berizin'] : 0;
                                    $targetV = (int)($baseIsrMonMap[$scity] ?? 0);
                                    $prevMon = (int)($prevC['isr_monitored'] ?? 0);
                                    $calcMon = ($totR > 0)
                                        ? ($targetV > 0 ? min($isrTotC, $targetV) : ($isrTotC > 0 ? min($isrTotC, $uniqB) : $uniqB))
                                        : 0;
                                    $isrMonC = max($prevMon, $calcMon);
                                    $isrAchC = ($isrTgtC > 0 && $isrMonC >= $isrTgtC) ? 1 : (($isrTotC === 0 && $totR > 0) ? 1 : 0);
                                    $bndMonC = max($ag ? min(15, (int)$ag['bands_15']) : 0, (int)($prevC['band_monitored'] ?? 0));
                                    $bndAchC = ($bndMonC >= 15) ? 1 : 0;
                                    $unidC   = $ag ? (int)$ag['unidentified_cnt'] : 0;
                                    $idIdent = max(0, $totR - $unidC);
                                    $idAchC  = ($totR > 0) ? (($idIdent >= $totR) ? 1 : 0) : 1;
                                    $ptlC    = $ag ? (int)$ag['perlu_tl_cnt'] : 0;
                                    $stlC    = $ag ? (int)$ag['sudah_tl_cnt'] : 0;
                                    $tlAchC  = ($totR > 0 && $stlC >= $ptlC) ? 1 : 0;
                                    $pkAchC  = ($isrAchC && $bndAchC && $idAchC && $tlAchC) ? 1 : 0;

                                    $stInsPkM->execute([
                                        $rolYear, $monthNumSync, $monthNameMap[$monthNumSync] ?? $rolMonth, $scity,
                                        $isrTotC, $isrTgtC, $isrMonC, $isrAchC,
                                        15, $bndMonC, $bndAchC,
                                        $totR, $totR, $idIdent, $idAchC, $pkAchC
                                    ]);
                                }

                                $pdo->commit();
                                $syncMonthLbl = $monthNameMap[$monthNumSync] ?? $rolMonth;
                                $successMsg = "Berkas ROL <strong>" . htmlspecialchars($originalName) . "</strong> berhasil diimpor &amp; direkap otomatis untuk periode <strong>" . htmlspecialchars($syncMonthLbl . ' ' . $rolYear) . "</strong>! 5 Kartu Capaian PK, Peta Sebaran, Tabel Rekapitulasi, &amp; Grafik Legalitas telah diperbarui. " . htmlspecialchars($summaryRes);
                            } catch (Throwable $eRolTx) {
                                if ($pdo->inTransaction()) $pdo->rollBack();
                                throw $eRolTx;
                            }
                        } else {
                            // ===========================================================
                            // MODE B: FALLBACK TABEL RINGKASAN 6 KOLOM (KAB/KOTA)
                            // ===========================================================
                            $cleanNum = function($val) {
                                $val = trim((string)$val);
                                $val = str_replace(['%', ' '], '', $val);
                                $val = str_replace(',', '.', $val);
                                if ($val === '') return 0.0;
                                $num = (float)$val;
                                if ($num > 0 && $num <= 1.0) $num = $num * 100;
                                return $num;
                            };

                            $colKab = 1; $colPita = 2; $colRol = 3; $colIden = 4; $colSanksi = 5; $colKet = 6;
                            $headerIdx = -1;
                            foreach ($rows as $idx => $r) {
                                $rowStr = strtolower(implode(' ', $r));
                                if (strpos($rowStr, 'kabupaten') !== false || strpos($rowStr, 'kota') !== false || strpos($rowStr, 'pita') !== false) {
                                    $headerIdx = $idx;
                                    foreach ($r as $cIdx => $cVal) {
                                        $cLow = strtolower(trim($cVal));
                                        if (strpos($cLow, 'kabupaten') !== false || strpos($cLow, 'kota') !== false) $colKab = $cIdx;
                                        if (strpos($cLow, 'pita') !== false) $colPita = $cIdx;
                                        if (strpos($cLow, 'rol') !== false || strpos($cLow, 'isr') !== false) $colRol = $cIdx;
                                        if (strpos($cLow, 'identifikasi') !== false || strpos($cLow, 'teridentifikasi') !== false) $colIden = $cIdx;
                                        if (strpos($cLow, 'sanksi') !== false) $colSanksi = $cIdx;
                                        if (strpos($cLow, 'keterangan') !== false || strpos($cLow, 'catatan') !== false) $colKet = $cIdx;
                                    }
                                    break;
                                }
                            }

                            $startIdx = ($headerIdx >= 0) ? $headerIdx + 1 : 1;
                            $monitoredCount = 0;
                            $processedCount = 0;
                            $parsedLogs = [];

                            for ($i = $startIdx; $i < count($rows); $i++) {
                                $r = $rows[$i];
                                $kabName = trim($r[$colKab] ?? '');
                                if ($kabName === '' || stripos($kabName, 'total') !== false || stripos($kabName, 'catatan') !== false) continue;

                                $pitaVal = (int)($r[$colPita] ?? 0);
                                $rolVal = $cleanNum($r[$colRol] ?? 0);
                                $idenVal = $cleanNum($r[$colIden] ?? 0);
                                $sanksiVal = $cleanNum($r[$colSanksi] ?? 0);
                                $ketVal = trim($r[$colKet] ?? '');

                                $syarat1 = ($pitaVal >= 15);
                                $syarat2 = ($rolVal >= 60.0);
                                $syarat3 = ($idenVal >= 100.0);
                                $syarat4 = ($sanksiVal >= 100.0);
                                $isMemenuhi = ($syarat1 && $syarat2 && $syarat3 && $syarat4);

                                if ($isMemenuhi) {
                                    $monitoredCount++;
                                    $evalNotes = "MEMENUHI 4 SYARAT: Pita ($pitaVal >= 15), ROL ($rolVal% >= 60%), Identifikasi ($idenVal% == 100%), Sanksi ($sanksiVal% == 100%)";
                                } else {
                                    $alasan = [];
                                    if (!$syarat1) $alasan[] = "Pita < 15 ($pitaVal)";
                                    if (!$syarat2) $alasan[] = "ROL < 60% ($rolVal%)";
                                    if (!$syarat3) $alasan[] = "Identifikasi < 100% ($idenVal%)";
                                    if (!$syarat4) $alasan[] = "Sanksi < 100% ($sanksiVal%)";
                                    $evalNotes = "BELUM MEMENUHI: " . implode(', ', $alasan);
                                }

                                $processedCount++;
                                $parsedLogs[] = [
                                    'row_number' => $processedCount,
                                    'row_identifier' => $kabName,
                                    'status' => 'valid',
                                    'evaluation_notes' => $evalNotes,
                                    'row_data' => json_encode([
                                        'kabupaten_kota' => $kabName,
                                        'pita_frekuensi' => $pitaVal,
                                        'persen_rol' => $rolVal . '%',
                                        'persen_identifikasi' => $idenVal . '%',
                                        'persen_sanksi' => $sanksiVal . '%',
                                        'memenuhi_syarat' => $isMemenuhi ? 'YA' : 'TIDAK',
                                        'keterangan' => $ketVal ?: ($isMemenuhi ? 'Lengkap' : 'Perlu pemenuhan target')
                                    ], JSON_UNESCAPED_UNICODE)
                                ];
                            }

                            $totalKabKota = ($processedCount > 0) ? $processedCount : 10;
                            $realizationPct = round(($monitoredCount / $totalKabKota) * 100, 1);
                            $summaryRes = "$monitoredCount dari $totalKabKota Kabupaten/Kota memenuhi seluruh 4 kriteria Nota Dinas No. 224 ($realizationPct%).";

                            $stmtHist = $pdo->prepare("
                                INSERT INTO import_history (
                                    import_type, indicator_code, batch_code, original_filename,
                                    saved_filename, file_path, file_size, file_extension,
                                    total_rows, valid_rows, invalid_rows, realization_before,
                                    realization_after, summary_result, status, notes,
                                    user_id, uploader_name, uploader_nip, ip_address, created_at
                                ) VALUES (
                                    'pk1_monitoring_sfr', 'PK.1', ?, ?,
                                    ?, ?, ?, ?,
                                    ?, ?, 0, ?,
                                    ?, ?, 'success', ?,
                                    ?, ?, ?, ?, datetime('now')
                                )
                            ");
                            $stmtHist->execute([
                                $batchCode, $originalName, $savedFilename, $relPath, $fileSize, $ext,
                                $processedCount, $monitoredCount, $realizationPct, $realizationPct,
                                $summaryRes, $notes, $currentUser['id'], $currentUser['name'],
                                $currentUser['nip'] ?? '-', $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
                            ]);
                            $importHistId = $pdo->lastInsertId();

                            $stmtLogIns = $pdo->prepare("
                                INSERT INTO import_history_logs (
                                    import_history_id, row_number, row_identifier, row_data,
                                    status, evaluation_notes, created_at
                                ) VALUES (?, ?, ?, ?, ?, ?, datetime('now'))
                            ");
                            foreach ($parsedLogs as $pl) {
                                $stmtLogIns->execute([
                                    $importHistId, $pl['row_number'], $pl['row_identifier'],
                                    $pl['row_data'], $pl['status'], $pl['evaluation_notes']
                                ]);
                            }

                            $successMsg = "Berkas ringkasan New ROL berhasil diunggah! <strong>$summaryRes</strong>";
                        }
                    }
                } catch (Throwable $e) {
                    $errorMsg = "Gagal memproses berkas ROL: " . $e->getMessage();
                }
            } else {
                $errorMsg = "Gagal memindahkan berkas yang diunggah.";
            }
        }
    }
}

// =====================================================================
// ACTION F: SAVE GENERATED OFFICIAL REPORT
// =====================================================================
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_generated_report') {
    $sptNum = trim($_POST['spt_number'] ?? '');
    $repTitle = trim($_POST['report_title'] ?? 'Laporan Hasil Pemantauan Spektrum Frekuensi Radio');
    $ndNum = trim($_POST['nota_dinas_number'] ?? '');
    $ndDate = trim($_POST['nota_dinas_date'] ?? date('Y-m-d'));
    $loc = trim($_POST['location'] ?? 'Wilayah Kerja Balmon Samarinda');
    $stDate = trim($_POST['start_date'] ?? date('Y-m-d'));
    $enDate = trim($_POST['end_date'] ?? date('Y-m-d'));
    $leaderName = trim($_POST['leader_name'] ?? 'Andreo Yustiantoro Anjaya, ST');
    $kabalmonName = trim($_POST['kabalmon_name'] ?? 'Edi Mulyono, S.Kom, M.M');

    $contentData = [
        'latar_belakang' => trim($_POST['latar_belakang'] ?? ''),
        'maksud_tujuan' => trim($_POST['maksud_tujuan'] ?? ''),
        'dasar_hukum' => trim($_POST['dasar_hukum'] ?? ''),
        'pelaksanaan' => trim($_POST['pelaksanaan'] ?? ''),
        'hasil_monitoring' => trim($_POST['hasil_monitoring'] ?? ''),
        'kesimpulan' => trim($_POST['kesimpulan'] ?? ''),
        'saran' => trim($_POST['saran'] ?? ''),
        'selected_report_codes' => $_POST['selected_stations'] ?? [],
        'photos' => [
            ['title' => 'Pengukuran Bergerak Menggunakan Mobil Unit Monitoring (MUMF)', 'caption' => 'Observasi sinyal spektrum frekuensi radio di wilayah kerja', 'url' => 'assets/images/extracted_kop/ba_apt_image1.jpg'],
            ['title' => 'Pemeriksaan Rak Pemancar & Antena Stasiun Radio', 'caption' => 'Verifikasi fisik parameter teknis antena pemancar', 'url' => 'assets/images/extracted_kop/ba_apt_image2.jpg'],
            ['title' => 'Tampilan Spektrum Waterfall Analyzer R&S PR100', 'caption' => 'Pemeriksaan bandwidth terukur dan emisi harmonisa sinyal', 'url' => 'assets/images/penertiban/img_segel_1772658864.jpg']
        ]
    ];

    if (empty($sptNum) || empty($repTitle)) {
        $errorMsg = "Nomor SPT dan Judul Laporan wajib diisi!";
        $activeTab = 'reports';
    } else {
        try {
            $stmtInsRep = $pdo->prepare("
                INSERT INTO sfr_reports_generated (
                    spt_number, report_title, nota_dinas_number, nota_dinas_date,
                    location, start_date, end_date, leader_name, kabalmon_name,
                    content_json, created_by, created_at, updated_at
                ) VALUES (
                    ?, ?, ?, ?,
                    ?, ?, ?, ?, ?,
                    ?, ?, datetime('now'), datetime('now')
                )
            ");
            $stmtInsRep->execute([
                $sptNum, $repTitle, $ndNum, $ndDate,
                $loc, $stDate, $enDate, $leaderName, $kabalmonName,
                json_encode($contentData, JSON_UNESCAPED_UNICODE),
                $currentUser['id']
            ]);

            $genId = $pdo->lastInsertId();
            $successMsg = "Buku Laporan Monitoring SFR berhasil disusun dan disimpan! Anda dapat melihat pratinjau lengkap dan mencetak dokumen naskah dinas A4. <a href='sfr_report_print.php?id=$genId' target='_blank' class='btn btn-xs btn-primary rounded-pill ms-2'><i class='fa fa-print me-1'></i> Cetak Dokumen A4</a>";
            $activeTab = 'reports';
        } catch (Exception $e) {
            $errorMsg = "Gagal menyimpan laporan: " . $e->getMessage();
            $activeTab = 'reports';
        }
    }
}

// =====================================================================
// ACTION G: DELETE GENERATED OFFICIAL REPORT
// =====================================================================
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_generated_report') {
    $delRepId = (int)($_POST['report_id'] ?? 0);
    if ($delRepId > 0) {
        $pdo->prepare("DELETE FROM sfr_reports_generated WHERE id = ?")->execute([$delRepId]);
        $successMsg = "Dokumen laporan berhasil dihapus dari sistem.";
        $activeTab = 'reports';
    }
}

// 4b. Auto-split any remaining combined (Transportable & Bergerak) routine reports into 2 separate reports & sync sub-team officers
try {
    $extractSubTeamOfficers = static function(PDO $pdo, array $sptNumbers, string $subTeam): array {
        if (empty($sptNumbers)) return [];
        static $schedMemCache = null;
        if ($schedMemCache === null) {
            $schedMemCache = [];
            foreach ($pdo->query("SELECT spt_number, member_names FROM monitoring_schedules WHERE spt_number IS NOT NULL AND member_names LIKE '%[Tim%'") as $sr) {
                $schedMemCache[trim((string)$sr['spt_number'])] = (string)$sr['member_names'];
            }
        }
        $cum = [];
        foreach ($sptNumbers as $sn) {
            $rawMem = $schedMemCache[trim((string)$sn)] ?? '';
            if ($rawMem === '') continue;
            if (preg_match_all('/\[Tim\s*\d+\s*-\s*([^\]]+)\]\s*([^|]+)/is', $rawMem, $ms, PREG_SET_ORDER)) {
                foreach ($ms as $m) {
                    $taskLow = strtolower($m[1]);
                    $hit = ($subTeam === 'transportable')
                        ? (strpos($taskLow, 'transportable') !== false || strpos($taskLow, 'transportabel') !== false)
                        : (strpos($taskLow, 'bergerak') !== false);
                    if (!$hit) continue;
                    $body = $m[2];
                    if (preg_match('/Ketua:\s*([^;\n]+)/i', $body, $km)) {
                        $kn = trim($km[1]);
                        if ($kn !== '') $cum[$kn] = $kn;
                    }
                    if (preg_match('/Anggota:\s*([^\n]+)/i', $body, $am)) {
                        foreach (explode(',', $am[1]) as $an) {
                            $an = trim($an);
                            if ($an !== '') $cum[$an] = $an;
                        }
                    }
                }
            }
        }
        $out = [];
        $idx = 0;
        foreach (array_values($cum) as $nm) {
            $out[] = ['name' => $nm, 'role' => $idx === 0 ? 'Ketua Tim' : 'Anggota'];
            $idx++;
        }
        return $out;
    };

    $combinedRows = $pdo->query("SELECT * FROM monitoring_reports WHERE category_id = 1 AND title LIKE '%Transportable%Bergerak%' ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    if (!empty($combinedRows)) {
        $maxMon = 0; $maxDrf = 0;
        foreach ($pdo->query("SELECT report_code FROM monitoring_reports WHERE report_code LIKE 'MON-SPF-2026-%' OR report_code LIKE 'DRF-SPF-2026-%'") as $c) {
            if (preg_match('/^MON-SPF-2026-(\d+)$/', $c['report_code'], $m)) $maxMon = max($maxMon, (int)$m[1]);
            if (preg_match('/^DRF-SPF-2026-(\d+)$/', $c['report_code'], $m)) $maxDrf = max($maxDrf, (int)$m[1]);
        }
        $splitCols = [
            'report_code', 'category_id', 'title', 'user_id', 'target_name', 'frequency',
            'location', 'latitude', 'longitude', 'date_monitored', 'status',
            'verified_by', 'verified_at', 'verification_notes', 'attachments', 'technical_data',
            'created_at', 'updated_at', 'katim_verified_by', 'katim_verified_at',
            'katim_signature', 'katim_notes', 'kabalmon_verified_by', 'kabalmon_verified_at',
            'kabalmon_signature', 'kabalmon_notes', 'nota_dinas_katim', 'nota_dinas_kabalmon'
        ];
        $insSplit = $pdo->prepare("INSERT INTO monitoring_reports (" . implode(', ', $splitCols) . ") VALUES (" . implode(', ', array_fill(0, count($splitCols), '?')) . ")");
        $updSplit = $pdo->prepare("UPDATE monitoring_reports SET title = ?, target_name = ?, technical_data = ? WHERE id = ?");
        $pdo->beginTransaction();
        foreach ($combinedRows as $cr) {
            $origTitle = (string)$cr['title'];
            $transTitle = preg_replace('/\(?Transportable\s*&\s*Bergerak\)?/i', 'Transportable (Rutin)', $origTitle);
            $bergTitle  = preg_replace('/\(?Transportable\s*&\s*Bergerak\)?/i', 'Bergerak (Rutin)', $origTitle);
            $tBase = json_decode((string)($cr['technical_data'] ?? ''), true);
            if (!is_array($tBase)) $tBase = [];
            $spts = $tBase['spt_data']['spt_numbers'] ?? [];
            $transOff = $extractSubTeamOfficers($pdo, $spts, 'transportable');
            $bergOff  = $extractSubTeamOfficers($pdo, $spts, 'bergerak');

            $tTrans = $tBase; $tTrans['sfr_activity_type'] = 'rutin_transportable'; $tTrans['activity_name'] = 'Monitoring 15 Pita Transportable (Rutin)';
            if (!empty($transOff)) { $tTrans['officers'] = $transOff; $tTrans['subteam_officers_synced'] = true; }
            $transTarget = !empty($transOff) ? ('Monitoring Rutin Bulanan (' . count($spts) . ' SPT) · ' . count($transOff) . ' Personel') : (string)$cr['target_name'];

            $tBerg  = $tBase; $tBerg['sfr_activity_type']  = 'rutin_bergerak';      $tBerg['activity_name']  = 'Monitoring 15 Pita Bergerak (Rutin)';
            if (!empty($bergOff)) { $tBerg['officers'] = $bergOff; $tBerg['subteam_officers_synced'] = true; }
            $bergTarget = !empty($bergOff) ? ('Monitoring Rutin Bulanan (' . count($spts) . ' SPT) · ' . count($bergOff) . ' Personel') : (string)$cr['target_name'];

            $updSplit->execute([$transTitle, $transTarget, json_encode($tTrans, JSON_UNESCAPED_UNICODE), $cr['id']]);
            $isDraft = ($cr['status'] === 'draft' || strpos((string)$cr['report_code'], 'DRF-') === 0);
            $newCode = $isDraft ? sprintf('DRF-SPF-2026-%03d', ++$maxDrf) : sprintf('MON-SPF-2026-%03d', ++$maxMon);
            $vals = [];
            foreach ($splitCols as $cn) {
                if ($cn === 'report_code') $vals[] = $newCode;
                elseif ($cn === 'title') $vals[] = $bergTitle;
                elseif ($cn === 'target_name') $vals[] = $bergTarget;
                elseif ($cn === 'technical_data') $vals[] = json_encode($tBerg, JSON_UNESCAPED_UNICODE);
                else $vals[] = $cr[$cn] ?? null;
            }
            $insSplit->execute($vals);
        }
        $pdo->commit();
    }

    // One-time sync for already-split routine reports whose officers haven't been synced per sub-team yet
    $unsyncedRoutine = $pdo->query("SELECT id, title, target_name, technical_data FROM monitoring_reports WHERE category_id = 1 AND (title LIKE '%Rutin%' OR technical_data LIKE '%rutin_%') AND technical_data NOT LIKE '%subteam_officers_synced%'")->fetchAll(PDO::FETCH_ASSOC);
    if (!empty($unsyncedRoutine)) {
        $updSync = $pdo->prepare("UPDATE monitoring_reports SET target_name = ?, technical_data = ? WHERE id = ?");
        foreach ($unsyncedRoutine as $ur) {
            $t = json_decode((string)$ur['technical_data'], true);
            if (!is_array($t)) continue;
            $subType = (string)($t['sfr_activity_type'] ?? '');
            $subTeam = ($subType === 'rutin_transportable' || stripos((string)$ur['title'], 'transportable') !== false)
                ? 'transportable'
                : (($subType === 'rutin_bergerak' || stripos((string)$ur['title'], 'bergerak') !== false) ? 'bergerak' : '');
            if ($subTeam === '') continue;
            $spts = $t['spt_data']['spt_numbers'] ?? [];
            $newOff = $extractSubTeamOfficers($pdo, $spts, $subTeam);
            if (!empty($newOff)) {
                $t['officers'] = $newOff;
                $t['subteam_officers_synced'] = true;
                $newTarget = 'Monitoring Rutin Bulanan (' . count($spts) . ' SPT) · ' . count($newOff) . ' Personel';
                $updSync->execute([$newTarget, json_encode($t, JSON_UNESCAPED_UNICODE), $ur['id']]);
            }
        }
    }
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
}

// 5. Fetch all reports for Category 1 (Monitoring SFR) filtered by selected year
$selectedMonth = isset($selectedMonth) ? max(0, min(12, (int)$selectedMonth)) : (isset($_GET['month']) && is_numeric($_GET['month']) ? max(0, min(12, (int)$_GET['month'])) : 0);
$stmtReports = $pdo->prepare("
    SELECT r.*, u.name as officer_name, u.avatar as officer_avatar, v.name as verifier_name
    FROM monitoring_reports r
    JOIN users u ON r.user_id = u.id
    LEFT JOIN users v ON r.verified_by = v.id
    WHERE r.category_id = ? AND " . sqlYear('r.date_monitored') . " = ?
    ORDER BY r.date_monitored DESC, r.id DESC
");
$stmtReports->execute([$categoryId, (string)$selectedYear]);
$reports = $stmtReports->fetchAll();

// 6. Hitung Statistik & Breakdown
$totalReports = count($reports);
$verifiedCount = 0; $submittedCount = 0; $draftCount = 0; $revisionCount = 0;
$countSesuaiIsr = 0; $countTidakSesuaiPartek = 0; $countTanpaIsr = 0;
$regionalStats = []; $bandGroupStats = []; $gisStations = [];

foreach ($reports as $r) {
    if ($r['status'] === 'verified') $verifiedCount++;
    elseif ($r['status'] === 'submitted') $submittedCount++;
    elseif ($r['status'] === 'draft') $draftCount++;
    elseif ($r['status'] === 'revision') $revisionCount++;

    $tech = json_decode($r['technical_data'] ?? '{}', true) ?: [];
    $comp = $tech['compliance_status'] ?? 'Sesuai ISR';

    if (stripos($comp, 'tanpa isr') !== false || stripos($comp, 'ilegal') !== false) {
        $countTanpaIsr++;
        $complianceType = 'ilegal';
    } elseif (stripos($comp, 'tidak sesuai') !== false || stripos($comp, 'parameter') !== false) {
        $countTidakSesuaiPartek++;
        $complianceType = 'partek';
    } else {
        $countSesuaiIsr++;
        $complianceType = 'compliant';
    }

    $kabKotaName = 'Wilayah Kaltim';
    $loc = $r['location'];
    if (stripos($loc, 'Samarinda') !== false) $kabKotaName = 'Kota Samarinda';
    elseif (stripos($loc, 'Balikpapan') !== false) $kabKotaName = 'Kota Balikpapan';
    elseif (stripos($loc, 'Kutai Kartanegara') !== false || stripos($loc, 'Kukar') !== false) $kabKotaName = 'Kab. Kutai Kartanegara';
    elseif (stripos($loc, 'Kutai Timur') !== false || stripos($loc, 'Kutim') !== false || stripos($loc, 'Sangatta') !== false) $kabKotaName = 'Kab. Kutai Timur';
    elseif (stripos($loc, 'Berau') !== false) $kabKotaName = 'Kab. Berau';
    elseif (stripos($loc, 'Paser') !== false) $kabKotaName = 'Kab. Paser';
    elseif (stripos($loc, 'Penajam') !== false || stripos($loc, 'PPU') !== false || stripos($loc, 'IKN') !== false || stripos($loc, 'Sepaku') !== false) $kabKotaName = 'Kab. PPU / IKN';
    elseif (stripos($loc, 'Kutai Barat') !== false || stripos($loc, 'Kubar') !== false) $kabKotaName = 'Kab. Kutai Barat';
    elseif (stripos($loc, 'Bontang') !== false) $kabKotaName = 'Kota Bontang';
    elseif (stripos($loc, 'Mahakam Ulu') !== false || stripos($loc, 'Mahulu') !== false) $kabKotaName = 'Kab. Mahakam Ulu';

    $regionalStats[$kabKotaName] = ($regionalStats[$kabKotaName] ?? 0) + 1;
    $band = $tech['band_group'] ?? 'LMR & Spektrum Rutin';
    $bandGroupStats[$band] = ($bandGroupStats[$band] ?? 0) + 1;

    if (!empty($r['latitude']) && !empty($r['longitude'])) {
        $gisStations[] = [
            'id'             => $r['id'],
            'report_code'    => $r['report_code'],
            'target_name'    => $r['target_name'],
            'frequency'      => $r['frequency'],
            'location'       => $r['location'],
            'lat'            => (float)$r['latitude'],
            'lng'            => (float)$r['longitude'],
            'status'         => $r['status'],
            'compliance'     => $comp,
            'compliance_type'=> $complianceType,
            'field_strength' => $tech['field_strength'] ?? '-',
            'isr_number'     => $tech['isr_number'] ?? '-',
            'service_type'   => $tech['service_type'] ?? 'LMR Swasta',
            'date_monitored' => date('d M Y', strtotime($r['date_monitored'])),
            'officer_name'   => $r['officer_name']
        ];
    }
}

arsort($regionalStats);
arsort($bandGroupStats);

$targetAnnual = (int)($category['target_annual'] ?? 120);
$realizedCount = $totalReports;
$pctKpi = $targetAnnual > 0 ? min(100, round(($realizedCount / $targetAnnual) * 100, 1)) : 0;
$complianceRate = $totalReports > 0 ? round(($countSesuaiIsr / $totalReports) * 100, 1) : 0;
$draftReports = array_filter($reports, fn($x) => $x['status'] === 'draft');

$sfrEditReport = null;
if (!empty($_GET['edit_id'])) {
    $reqEditId = (int)$_GET['edit_id'];
    if ($reqEditId > 0) {
        $stEdit = $pdo->prepare("SELECT * FROM monitoring_reports WHERE id = ? AND category_id = ? LIMIT 1");
        $stEdit->execute([$reqEditId, $categoryId]);
        $sfrEditReport = $stEdit->fetch(PDO::FETCH_ASSOC) ?: null;
        if ($sfrEditReport) {
            $activeTab = 'form';
        }
    }
}

// 7. Fetch data New ROL Bulanan dari Riwayat Impor
$rolBatches = $pdo->query("
    SELECT id, batch_code, original_filename, realization_after, summary_result, notes, created_at
    FROM import_history
    WHERE import_type = 'pk1_monitoring_sfr'
    ORDER BY id DESC
")->fetchAll();

$selectedBatchId = isset($_GET['rol_batch']) ? (int)$_GET['rol_batch'] : ($rolBatches[0]['id'] ?? 0);
$activeRolBatch = null;
$activeRolLogs = [];

if ($selectedBatchId > 0) {
    foreach ($rolBatches as $rb) {
        if ($rb['id'] == $selectedBatchId) {
            $activeRolBatch = $rb;
            break;
        }
    }
    $stmtLogs = $pdo->prepare("SELECT * FROM import_history_logs WHERE import_history_id = ? ORDER BY row_number ASC");
    $stmtLogs->execute([$selectedBatchId]);
    $activeRolLogs = $stmtLogs->fetchAll();
}

// =====================================================================
// DATA DASHBOARD NEW ROL - Dihitung dari Database SIMS Kaltim & Target Monitoring ISR
// Sumber: SIMS_10_NOVEMBER_2026.xlsx (database ISR aktif) & target_monitoring_isr.xlsx (target 15 pita)
// =====================================================================

// Koordinat pusat tiap Kab/Kota Kaltim (untuk peta sebaran)
$kabKotaCoords = [
    'BERAU'                => ['lat' => 2.1557,  'lng' => 117.4925],
    'KOTA BALIKPAPAN'      => ['lat' => -1.2425, 'lng' => 116.8942],
    'KOTA BONTANG'         => ['lat' => 0.1333,  'lng' => 117.5000],
    'KUTAI KARTANEGARA'    => ['lat' => -0.4357, 'lng' => 116.9912],
    'KUTAI TIMUR'          => ['lat' => 0.5050,  'lng' => 117.5886],
    'KUTAI BARAT'          => ['lat' => -0.2333, 'lng' => 115.7000],
    'KOTA SAMARINDA'       => ['lat' => -0.5021, 'lng' => 117.1537],
    'PASER'                => ['lat' => -1.8767, 'lng' => 116.1425],
    'PENAJAM PASER UTARA'  => ['lat' => -1.2333, 'lng' => 116.7167],
    'MAHAKAM ULU'          => ['lat' => 0.6000,  'lng' => 115.3000],
];

// --- MUAT SUMMARY DATABASE SIMS DARI SQLITE (CEPAT, TANPA PARSE EXCEL ULANG) ---
$simsSummary = sfrGetSimsSummary($pdo);
$simsPerCity = [];
$simsStatusGlobal = [
    'Granted'   => (int)$simsSummary['granted'],
    'Cancelled' => (int)$simsSummary['canceled'],
    'Other'     => max(0, (int)$simsSummary['total'] - (int)$simsSummary['granted'] - (int)$simsSummary['canceled']),
];
$simsServiceGlobal = [];
foreach ($simsSummary['services'] as $sr) {
    $simsServiceGlobal[$sr['service']] = (int)$sr['cnt'];
}
$stmtSimsCityAgg = $pdo->query("
    SELECT city,
           COUNT(*) AS all_cnt,
           SUM(CASE WHEN LOWER(status_simf) LIKE '%granted%' AND LOWER(status_simf) NOT LIKE '%cancel%' THEN 1 ELSE 0 END) AS granted_cnt,
           SUM(CASE WHEN LOWER(status_simf) LIKE '%cancel%' THEN 1 ELSE 0 END) AS cancel_cnt
    FROM sfr_sims_stations
    WHERE city != ''
    GROUP BY city
");
foreach ($stmtSimsCityAgg->fetchAll(PDO::FETCH_ASSOC) as $sc) {
    $simsPerCity[$sc['city']] = [
        'granted'   => (int)$sc['granted_cnt'],
        'all'       => (int)$sc['all_cnt'],
        'cancelled' => (int)$sc['cancel_cnt'],
    ];
}

// Ringkasan 15 Pita Monitoring SFR (sfr_newrol_records) untuk filter & badge Tab GIS
$stmt15PitaCnt = $pdo->prepare("SELECT COUNT(*) FROM sfr_newrol_records WHERE " . sqlYear('obs_date') . " = ?");
$stmt15PitaCnt->execute([(string)$selectedYear]);
$sfr15PitaTotalCount = (int)$stmt15PitaCnt->fetchColumn();

$stmt15PitaBands = $pdo->prepare("
    SELECT freq_band, COUNT(*) AS cnt
    FROM sfr_newrol_records
    WHERE " . sqlYear('obs_date') . " = ? AND freq_band != ''
    GROUP BY freq_band
    ORDER BY (freq_band + 0) ASC, freq_band ASC
");
$stmt15PitaBands->execute([(string)$selectedYear]);
$sfr15PitaBandsList = $stmt15PitaBands->fetchAll(PDO::FETCH_ASSOC);

// --- MUAT DATASET TARGET MONITORING ISR TERMONITOR (SQLite + Auto-Seed Excel) ---
$targetFilePath = __DIR__ . '/uploads/imports/TARGET_MONITORING_ISR_LATEST.xlsx';
$targetCsvFallback = __DIR__ . '/uploads/imports/TARGET_MONITORING_ISR_LATEST.csv';
$targetPerCity = [];
$targetIsrRows = [];
$targetIsrStats = [
    'total' => 0,
    'termonitor' => 0,
    'belum' => 0,
    'pct' => 0.0,
    'by_city' => [],
    'by_dinas' => [],
    'updated_at' => '',
];

$existingTargetCount = (int)$pdo->query("SELECT COUNT(*) FROM sfr_target_isr")->fetchColumn();
if ($existingTargetCount === 0) {
    if (file_exists($targetFilePath)) {
        sfrImportTargetIsrFromFile($pdo, $targetFilePath, 'xlsx');
    } elseif (file_exists($targetCsvFallback)) {
        sfrImportTargetIsrFromFile($pdo, $targetCsvFallback, 'csv');
    }
}

$targetIsrRows = $pdo->query("
    SELECT kab_kota AS c, dinas AS d, client AS cl, LOWER(termonitor) AS t, freq AS f, freq_pair AS p
    FROM sfr_target_isr
    ORDER BY id ASC
")->fetchAll(PDO::FETCH_ASSOC);

$targetIsrStats['updated_at'] = (string)($pdo->query("SELECT MAX(updated_at) FROM sfr_target_isr")->fetchColumn() ?: '');

foreach ($targetIsrRows as $tr) {
    $city = $tr['c'];
    $dinas = $tr['d'];
    $isMon = ($tr['t'] === 'v');

    $targetIsrStats['total']++;
    if ($isMon) $targetIsrStats['termonitor']++;
    else $targetIsrStats['belum']++;

    if (!isset($targetPerCity[$city])) {
        $targetPerCity[$city] = ['total' => 0, 'monitored' => 0, 'unmonitored' => 0];
    }
    $targetPerCity[$city]['total']++;
    if ($isMon) $targetPerCity[$city]['monitored']++;
    else $targetPerCity[$city]['unmonitored']++;

    if (!isset($targetIsrStats['by_dinas'][$dinas])) {
        $targetIsrStats['by_dinas'][$dinas] = ['total' => 0, 'v' => 0, 'x' => 0];
    }
    $targetIsrStats['by_dinas'][$dinas]['total']++;
    if ($isMon) $targetIsrStats['by_dinas'][$dinas]['v']++;
    else $targetIsrStats['by_dinas'][$dinas]['x']++;
}

foreach ($targetPerCity as $city => $cd) {
    $t60City = (int)ceil($cd['total'] * 0.6);
    $targetIsrStats['by_city'][$city] = [
        'total'           => $cd['total'],
        'target_60'       => $t60City,
        'v'               => $cd['monitored'],
        'x'               => $cd['unmonitored'],
        'pct'             => $cd['total'] > 0 ? round(($cd['monitored'] / $cd['total']) * 100, 1) : 0.0,
        'pct_vs_target60' => $t60City > 0 ? round(($cd['monitored'] / $t60City) * 100, 1) : 0.0,
        'achieved_60'     => ($t60City > 0 && $cd['monitored'] >= $t60City),
    ];
}
uasort($targetIsrStats['by_city'], fn($a, $b) => $b['total'] <=> $a['total']);
foreach ($targetIsrStats['by_dinas'] as $dinas => &$dd) {
    $dd['target_60'] = (int)ceil($dd['total'] * 0.6);
    $dd['pct'] = $dd['total'] > 0 ? round(($dd['v'] / $dd['total']) * 100, 1) : 0.0;
    $dd['pct_vs_target60'] = $dd['target_60'] > 0 ? round(($dd['v'] / $dd['target_60']) * 100, 1) : 0.0;
}
unset($dd);
uasort($targetIsrStats['by_dinas'], fn($a, $b) => $b['total'] <=> $a['total']);
$targetIsrStats['target_60'] = (int)ceil($targetIsrStats['total'] * 0.6);
$targetIsrStats['pct'] = $targetIsrStats['total'] > 0
    ? round(($targetIsrStats['termonitor'] / $targetIsrStats['total']) * 100, 1)
    : 0.0;
$targetIsrStats['pct_vs_target60'] = $targetIsrStats['target_60'] > 0
    ? round(($targetIsrStats['termonitor'] / $targetIsrStats['target_60']) * 100, 1)
    : 0.0;

// --- GABUNGKAN: Bangun $newRolDashboardData dari Database sfr_pk_monthly_summary (Data Resmi New ROL) ---
$stMaxPkMonth = $pdo->prepare("SELECT MAX(month_num) FROM sfr_pk_monthly_summary WHERE year = ?");
$stMaxPkMonth->execute([$selectedYear]);
$latestPkMonthNum = (int)$stMaxPkMonth->fetchColumn();
if ($latestPkMonthNum < 1 || $latestPkMonthNum > 12) $latestPkMonthNum = 11;

$selectedRolMonthNum = $selectedMonth > 0
    ? $selectedMonth
    : (isset($_GET['rol_month']) ? max(1, min(12, (int)$_GET['rol_month'])) : $latestPkMonthNum);

$stmtDbRol = $pdo->prepare("
    SELECT * FROM sfr_pk_monthly_summary 
    WHERE year = ? AND month_num = ? 
    ORDER BY city ASC
");
$stmtDbRol->execute([$selectedYear, $selectedRolMonthNum]);
$dbRolRows = $stmtDbRol->fetchAll(PDO::FETCH_ASSOC);
if (empty($dbRolRows) && $selectedMonth > 0) {
    // Jika bulan terpilih (mis. Desember) belum diunggah ke sfr_pk_monthly_summary, pakai daftar 10 kota kosong sebagai kerangka tabel
    $stmtDbRol->execute([$selectedYear, $latestPkMonthNum]);
    $dbRolRows = $stmtDbRol->fetchAll(PDO::FETCH_ASSOC);
}

// --- MUAT TITIK PENGUKURAN NYATA NEW ROL (sfr_newrol_records) UNTUK PETA SEBARAN UPT ---
$rolObsSites = [];
$rolObsByCity = [];
try {
    $obsSql = "
        SELECT
            UPPER(TRIM(city)) AS city_key,
            COALESCE(NULLIF(TRIM(district), ''), '-') AS district,
            COALESCE(NULLIF(TRIM(village), ''), '') AS village,
            COALESCE(NULLIF(TRIM(station_type), ''), 'Jinjing') AS station_type,
            ROUND(AVG(latitude), 5) AS lat,
            ROUND(AVG(longitude), 5) AS lng,
            COUNT(*) AS total_freqs,
            SUM(CASE WHEN UPPER(TRIM(legality)) = 'BERIZIN' THEN 1 ELSE 0 END) AS berizin,
            SUM(CASE WHEN UPPER(TRIM(legality)) = 'CLEAR' THEN 1 ELSE 0 END) AS clr,
            SUM(CASE WHEN UPPER(TRIM(legality)) NOT IN ('BERIZIN', 'CLEAR') THEN 1 ELSE 0 END) AS lainnya,
            COUNT(DISTINCT NULLIF(TRIM(freq_band), '')) AS bands_count,
            MIN(obs_date) AS first_date,
            MAX(obs_date) AS last_date,
            MAX(NULLIF(TRIM(spt_number), '')) AS spt_sample
        FROM sfr_newrol_records
        WHERE latitude IS NOT NULL AND longitude IS NOT NULL
          AND latitude != 0 AND longitude != 0
          AND " . sqlYear('obs_date') . " = ?
        GROUP BY
            UPPER(TRIM(city)),
            COALESCE(NULLIF(TRIM(district), ''), '-'),
            COALESCE(NULLIF(TRIM(village), ''), '-'),
            COALESCE(NULLIF(TRIM(station_type), ''), 'Jinjing'),
            ROUND(latitude, 3),
            ROUND(longitude, 3)
        ORDER BY total_freqs DESC
    ";
    $stObs = $pdo->prepare($obsSql);
    $stObs->execute([(string)$selectedYear]);
    $rawObsSites = $stObs->fetchAll(PDO::FETCH_ASSOC);
    if (empty($rawObsSites)) {
        $rawObsSites = $pdo->query(str_replace("AND " . sqlYear('obs_date') . " = ?", "", $obsSql))->fetchAll(PDO::FETCH_ASSOC);
    }

    foreach ($rawObsSites as $os) {
        $ck = strtoupper(trim((string)$os['city_key']));
        $stTypeRaw = trim((string)$os['station_type']);
        if (stripos($stTypeRaw, 'transport') !== false) $stType = 'Transportable';
        elseif (stripos($stTypeRaw, 'bergerak') !== false || stripos($stTypeRaw, 'mobile') !== false || stripos($stTypeRaw, 'mumf') !== false) $stType = 'Bergerak';
        else $stType = 'Jinjing';

        $entry = [
            'city'         => $ck,
            'district'     => (string)$os['district'],
            'village'      => (string)$os['village'],
            'station_type' => $stType,
            'lat'          => (float)$os['lat'],
            'lng'          => (float)$os['lng'],
            'total_freqs'  => (int)$os['total_freqs'],
            'berizin'      => (int)$os['berizin'],
            'clear'        => (int)$os['clr'],
            'lainnya'      => (int)$os['lainnya'],
            'bands_count'  => (int)$os['bands_count'],
            'first_date'   => (string)($os['first_date'] ?? ''),
            'last_date'    => (string)($os['last_date'] ?? ''),
            'spt_sample'   => (string)($os['spt_sample'] ?? ''),
        ];
        $rolObsSites[] = $entry;

        if (!isset($rolObsByCity[$ck])) {
            $rolObsByCity[$ck] = [
                'sites' => 0, 'freqs' => 0, 'berizin' => 0, 'clear' => 0, 'lainnya' => 0, 'types' => []
            ];
        }
        $rolObsByCity[$ck]['sites']++;
        $rolObsByCity[$ck]['freqs']   += $entry['total_freqs'];
        $rolObsByCity[$ck]['berizin'] += $entry['berizin'];
        $rolObsByCity[$ck]['clear']   += $entry['clear'];
        $rolObsByCity[$ck]['lainnya'] += $entry['lainnya'];
        if (!in_array($stType, $rolObsByCity[$ck]['types'], true)) {
            $rolObsByCity[$ck]['types'][] = $stType;
        }
    }
} catch (Throwable $eObs) {
    $rolObsSites = [];
    $rolObsByCity = [];
}

// --- AGREGASI REAL-TIME DARI sfr_newrol_records UNTUK TABEL REKAPITULASI & DONUT LEGALITAS ---
$rolLiveByCity = [];
$rolLiveLegality = [
    'berizin'  => 0,
    'clear'    => 0,
    'off_air'  => 0,
    'lainnya'  => 0,
    'total'    => 0,
];
try {
    $liveCitySql = "
        SELECT
            UPPER(TRIM(city)) AS city_key,
            COUNT(*) AS tot_rows,
            COUNT(DISTINCT CASE WHEN CAST(freq_band AS INTEGER) BETWEEN 1 AND 15 THEN CAST(freq_band AS INTEGER) END) AS bands_15,
            COUNT(DISTINCT CASE WHEN UPPER(TRIM(legality)) = 'BERIZIN' THEN ROUND(frequency, 4) || '|' || UPPER(TRIM(identification)) END) AS uniq_berizin,
            SUM(CASE WHEN UPPER(TRIM(legality)) = 'BERIZIN' THEN 1 ELSE 0 END) AS berizin_cnt,
            SUM(CASE WHEN UPPER(TRIM(legality)) = 'CLEAR' THEN 1 ELSE 0 END) AS clear_cnt,
            SUM(CASE WHEN UPPER(TRIM(legality)) LIKE '%OFF AIR%' THEN 1 ELSE 0 END) AS off_air_cnt,
            SUM(CASE WHEN UPPER(TRIM(legality)) NOT IN ('BERIZIN', 'CLEAR') AND UPPER(TRIM(legality)) NOT LIKE '%OFF AIR%' THEN 1 ELSE 0 END) AS lainnya_cnt,
            SUM(CASE WHEN UPPER(TRIM(legality)) = '' OR UPPER(TRIM(legality)) LIKE '%BELUM DIKETAHUI%' THEN 1 ELSE 0 END) AS unidentified_cnt,
            SUM(CASE WHEN UPPER(TRIM(legality)) LIKE '%BELUM DIKETAHUI%' OR UPPER(TRIM(legality)) LIKE '%ILEGAL%' OR UPPER(TRIM(legality)) LIKE '%TIDAK BERIZIN%' OR UPPER(TRIM(legality)) LIKE '%KADALUARSA%' THEN 1 ELSE 0 END) AS perlu_tl_cnt,
            SUM(CASE WHEN (UPPER(TRIM(legality)) LIKE '%BELUM DIKETAHUI%' OR UPPER(TRIM(legality)) LIKE '%ILEGAL%' OR UPPER(TRIM(legality)) LIKE '%TIDAK BERIZIN%' OR UPPER(TRIM(legality)) LIKE '%KADALUARSA%')
                     AND (COALESCE(tl_done, 0) = 1 OR LOWER(COALESCE(notes, '')) LIKE '%sudah%' OR LOWER(COALESCE(notes, '')) LIKE '%tindak%' OR LOWER(COALESCE(notes, '')) LIKE '%selesai%' OR LOWER(COALESCE(notes, '')) LIKE '%tegur%' OR LOWER(COALESCE(notes, '')) LIKE '%peringat%' OR LOWER(COALESCE(notes, '')) LIKE '%penertib%' OR LOWER(COALESCE(notes, '')) LIKE '%segel%')
                THEN 1 ELSE 0 END) AS sudah_tl_cnt
        FROM sfr_newrol_records
        WHERE " . sqlYear('obs_date') . " = ?
        GROUP BY UPPER(TRIM(city))
    ";
    $stLiveCity = $pdo->prepare($liveCitySql);
    $stLiveCity->execute([(string)$selectedYear]);
    $liveCityRows = $stLiveCity->fetchAll(PDO::FETCH_ASSOC);
    if (empty($liveCityRows)) {
        $liveCityRows = $pdo->query(str_replace("WHERE " . sqlYear('obs_date') . " = ?", "", $liveCitySql))->fetchAll(PDO::FETCH_ASSOC);
    }
    foreach ($liveCityRows as $lr) {
        $ck = (string)$lr['city_key'];
        $rolLiveByCity[$ck] = [
            'tot_rows'         => (int)$lr['tot_rows'],
            'bands_15'         => min(15, (int)$lr['bands_15']),
            'uniq_berizin'     => (int)$lr['uniq_berizin'],
            'berizin'          => (int)$lr['berizin_cnt'],
            'clear'            => (int)$lr['clear_cnt'],
            'off_air'          => (int)$lr['off_air_cnt'],
            'lainnya'          => (int)$lr['lainnya_cnt'],
            'unidentified_cnt' => (int)$lr['unidentified_cnt'],
            'perlu_tl_cnt'     => (int)$lr['perlu_tl_cnt'],
            'sudah_tl_cnt'     => (int)$lr['sudah_tl_cnt'],
        ];
        $rolLiveLegality['berizin'] += (int)$lr['berizin_cnt'];
        $rolLiveLegality['clear']   += (int)$lr['clear_cnt'];
        $rolLiveLegality['off_air'] += (int)$lr['off_air_cnt'];
        $rolLiveLegality['lainnya'] += (int)$lr['lainnya_cnt'];
        $rolLiveLegality['total']   += (int)$lr['tot_rows'];
    }
} catch (Throwable $eLive) {}

$hasLiveRolData = ($rolLiveLegality['total'] > 0);
$newRolDashboardData = [];

if (!empty($dbRolRows)) {
    foreach ($dbRolRows as $dbr) {
        $kk = strtoupper(trim($dbr['city']));
        $coords = $kabKotaCoords[$kk] ?? ['lat' => 0, 'lng' => 0];
        $obsCity = $rolObsByCity[$kk] ?? ['sites' => 0, 'freqs' => 0, 'berizin' => 0, 'clear' => 0, 'lainnya' => 0, 'types' => []];
        $liveC = $rolLiveByCity[$kk] ?? null;
        $tCity = $targetPerCity[$kk] ?? null;

        // Sesuai ND Penugasan Monitoring 2026: Jumlah ISR & Target 60% diambil langsung dari File Target ISR
        $isrTotal  = ($tCity && $tCity['total'] > 0) ? (int)$tCity['total'] : (int)$dbr['isr_total'];
        $isrTarget = (int)ceil($isrTotal * 0.6);

        if ($hasLiveRolData) {
            // Sinkron real-time dengan berkas ROL terbaru & status Target ISR
            $totR       = $liveC ? $liveC['tot_rows'] : 0;
            $uniqB      = $liveC ? $liveC['uniq_berizin'] : 0;
            $isrMon     = ($totR > 0)
                ? (($tCity && $tCity['monitored'] > 0) ? min($isrTotal, (int)$tCity['monitored']) : ($isrTotal > 0 ? min($isrTotal, $uniqB) : $uniqB))
                : 0;
            $isrAch     = ($isrTarget > 0 && $isrMon >= $isrTarget) ? 1 : (($isrTotal === 0 && $totR > 0) ? 1 : 0);
            $occBands   = $liveC ? $liveC['bands_15'] : 0;
            $occAch     = ($occBands >= 15) ? 1 : 0;
            $idenTotal  = $totR;
            $idenTarget = $totR;
            $idenIdent  = $liveC ? max(0, $totR - $liveC['unidentified_cnt']) : 0;
            $idenAch    = ($idenTotal > 0 && $idenIdent >= $idenTotal) ? 1 : 0;
            $perluTl    = $liveC ? $liveC['perlu_tl_cnt'] : 0;
            $sudahTl    = $liveC ? $liveC['sudah_tl_cnt'] : 0;
            $capaianTl  = ($totR > 0 && $sudahTl >= $perluTl) ? 1 : 0;
            $pkAch      = ($isrAch && $occAch && $idenAch && $capaianTl) ? 1 : 0;
        } else {
            $isrMon     = ($tCity && $tCity['monitored'] > 0) ? (int)$tCity['monitored'] : (int)$dbr['isr_monitored'];
            $isrAch     = ($isrTarget > 0 && $isrMon >= $isrTarget) ? 1 : 0;
            $occBands   = (int)$dbr['band_monitored'] ?: (int)$dbr['band_target'];
            $occAch     = (int)$dbr['band_achieved'];
            $idenTotal  = (int)$dbr['iden_total'];
            $idenTarget = (int)$dbr['iden_target'];
            $idenIdent  = (int)$dbr['iden_identified'];
            $idenAch    = (int)$dbr['iden_achieved'];
            $perluTl    = max(0, $idenTotal - $idenIdent);
            $sudahTl    = 0;
            $capaianTl  = ($perluTl === 0) ? 1 : 0;
            $pkAch      = ($isrAch && $occAch && $idenAch && $capaianTl) ? 1 : 0;
        }

        $newRolDashboardData[] = [
            'kabupaten_kota'         => $kk,
            'isrmon_jumlah_isr'      => $isrTotal,
            'isrmon_target'          => $isrTarget,
            'isrmon_termonitor'      => $isrMon,
            'isrmon_capaian'         => $isrAch,
            'target_pita'            => 15,
            'occ_target_pita'        => $occBands,
            'occ_capaian'            => $occAch,
            'iden_termonitor'        => $idenTotal,
            'iden_target'            => $idenTarget,
            'iden_teridentifikasi'   => $idenIdent,
            'iden_capaian'           => $idenAch,
            'perlu_tl'               => $perluTl,
            'sudah_tl'               => $sudahTl,
            'capaian_tl'             => $capaianTl,
            'capaian_pk_obs'         => $pkAch,
            'obs_sites_count'        => $obsCity['sites'],
            'rol_total_freqs'        => $obsCity['freqs'],
            'rol_berizin'            => $obsCity['berizin'],
            'rol_clear'              => $obsCity['clear'],
            'rol_lainnya'            => $obsCity['lainnya'],
            'station_types'          => $obsCity['types'],
            'lat'                    => $coords['lat'],
            'lng'                    => $coords['lng'],
        ];
    }
} else {
    // Fallback jika database summary kosong
    $allKabKota = array_unique(array_merge(array_keys($simsPerCity), array_keys($targetPerCity), array_keys($kabKotaCoords)));
    sort($allKabKota);

    foreach ($allKabKota as $kk) {
        $sims = $simsPerCity[$kk] ?? ['granted' => 0, 'all' => 0, 'cancelled' => 0];
        $target = $targetPerCity[$kk] ?? ['total' => 0, 'monitored' => 0];
        $coords = $kabKotaCoords[$kk] ?? ['lat' => 0, 'lng' => 0];
        $obsCity = $rolObsByCity[$kk] ?? ['sites' => 0, 'freqs' => 0, 'berizin' => 0, 'clear' => 0, 'lainnya' => 0, 'types' => []];
        $liveC = $rolLiveByCity[$kk] ?? null;

        $jumlahIsr = $sims['granted'];
        $isrTarget = ceil($jumlahIsr * 0.6);
        if ($hasLiveRolData) {
            $idenTotal = $liveC ? $liveC['tot_rows'] : 0;
            $idenMonitored = $liveC ? max(0, $idenTotal - $liveC['unidentified_cnt']) : 0;
            $isrMonC = ($idenTotal > 0) ? ($jumlahIsr > 0 ? min($jumlahIsr, $liveC['uniq_berizin']) : $liveC['uniq_berizin']) : 0;
            $occBands = $liveC ? $liveC['bands_15'] : 0;
            $belumMonitored = $liveC ? $liveC['perlu_tl_cnt'] : 0;
        } else {
            $idenTotal = $target['total'];
            $idenMonitored = $target['monitored'];
            $isrMonC = $idenMonitored;
            $occBands = 15;
            $belumMonitored = max(0, $idenTotal - $idenMonitored);
        }

        $isrCapaian = ($isrTarget > 0 && $isrMonC >= $isrTarget) ? 1 : 0;
        $occCapaian = ($occBands >= 15) ? 1 : 0;
        $idenCapaian = ($idenTotal > 0 && $idenMonitored >= $idenTotal) ? 1 : 0;
        $capaianTl = ($idenTotal > 0 && $belumMonitored === 0) ? 1 : 0;
        $capaianPkObs = ($isrCapaian && $occCapaian && $idenCapaian && $capaianTl) ? 1 : 0;

        $newRolDashboardData[] = [
            'kabupaten_kota'         => $kk,
            'isrmon_jumlah_isr'      => $jumlahIsr,
            'isrmon_target'          => $isrTarget,
            'isrmon_termonitor'      => $isrMonC,
            'isrmon_capaian'         => $isrCapaian,
            'target_pita'            => 15,
            'occ_target_pita'        => $occBands,
            'occ_capaian'            => $occCapaian,
            'iden_termonitor'        => $idenTotal,
            'iden_target'            => $idenTotal,
            'iden_teridentifikasi'   => $idenMonitored,
            'iden_capaian'           => $idenCapaian,
            'perlu_tl'               => $belumMonitored,
            'sudah_tl'               => 0,
            'capaian_tl'             => $capaianTl,
            'capaian_pk_obs'         => $capaianPkObs,
            'obs_sites_count'        => $obsCity['sites'],
            'rol_total_freqs'        => $obsCity['freqs'],
            'rol_berizin'            => $obsCity['berizin'],
            'rol_clear'              => $obsCity['clear'],
            'rol_lainnya'            => $obsCity['lainnya'],
            'station_types'          => $obsCity['types'],
            'lat'                    => $coords['lat'],
            'lng'                    => $coords['lng'],
        ];
    }
}

// Data legalitas untuk donut chart — langsung dari data aktual ROL (sfr_newrol_records)
$totalTargetMonitored = 0;
$totalTargetAll = 0;
$totalIsrSum = 0;

foreach ($newRolDashboardData as $nd) {
    $totalTargetMonitored += $nd['iden_teridentifikasi'];
    $totalTargetAll += $nd['iden_termonitor'];
    $totalIsrSum += $nd['isrmon_termonitor'];
}

if ($hasLiveRolData) {
    $legalBerizin      = $rolLiveLegality['berizin'];
    $legalClear        = $rolLiveLegality['clear'];
    $legalOffAir       = $rolLiveLegality['off_air'];
    $legalLainnya      = $rolLiveLegality['lainnya'];
    $legalTotal        = $rolLiveLegality['total'];
    // Alias untuk kompatibilitas variabel lama
    $legalBelumMonitor = $legalOffAir;
    $legalCancelled    = $legalLainnya;
} else {
    $legalBerizin      = $totalIsrSum;
    $legalClear        = $totalTargetMonitored;
    $legalOffAir       = max(0, $totalTargetAll - $totalTargetMonitored);
    $legalLainnya      = 0;
    $legalBelumMonitor = $legalOffAir;
    $legalCancelled    = $legalLainnya;
    $legalTotal        = $legalBerizin + $legalClear + $legalOffAir + $legalLainnya;
}

$legalitasBerizin = $legalBerizin;
$legalitasClear = $legalClear;
$legalitasServiceBreakdown = [];

// Hitung Akumulasi Total
$totJumlahIsr = 0;
$totTargetIsr = 0;
$totTermonitor = 0;
$totIsrCapaian = 0;
$totTargetPita = 15;
$totOccTargetPita = 15;
$totOccCapaian = 0;
$totIdenTermonitor = 0;
$totIdenTarget = 0;
$totIdenTeridentifikasi = 0;
$totIdenCapaian = 0;
$totPerluTl = 0;
$totSudahTl = 0;
$totCapaianTl = 0;
$totCapaianPkObs = 0;

foreach ($newRolDashboardData as $d) {
    $totJumlahIsr += $d['isrmon_jumlah_isr'];
    $totTargetIsr += $d['isrmon_target'];
    $totTermonitor += $d['isrmon_termonitor'];
    $totIsrCapaian += $d['isrmon_capaian'];
    $totOccCapaian += $d['occ_capaian'];
    $totIdenTermonitor += $d['iden_termonitor'];
    $totIdenTarget += $d['iden_target'];
    $totIdenTeridentifikasi += $d['iden_teridentifikasi'];
    $totIdenCapaian += $d['iden_capaian'];
    $totPerluTl += $d['perlu_tl'];
    $totSudahTl += $d['sudah_tl'];
    $totCapaianTl += $d['capaian_tl'];
    $totCapaianPkObs += $d['capaian_pk_obs'];
}

// --- DATA 5 KARTU CAPAIAN PK MONITORING SFR (PRELOAD SEMUA 12 BULAN — ZERO-LATENCY CLIENT SWITCH) ---
$pkCardMonthNames = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
];
$pkCityDisplayNames = [
    'KUTAI KARTANEGARA'   => 'Kab. Kutai Kartanegara',
    'KUTAI BARAT'         => 'Kab. Kutai Barat',
    'KOTA BONTANG'        => 'Kota Bontang',
    'KOTA BALIKPAPAN'     => 'Kota Balikpapan',
    'KOTA SAMARINDA'      => 'Kota Samarinda',
    'PASER'               => 'Kab. Paser',
    'KUTAI TIMUR'         => 'Kab. Kutai Timur',
    'BERAU'               => 'Kab. Berau',
    'PENAJAM PASER UTARA' => 'Kab. Penajam Paser Utara',
    'MAHAKAM ULU'         => 'Mahakam Ulu',
];
$pkCityDisplayOrder = array_keys($pkCityDisplayNames);

// Query 1: Ambil seluruh baris sfr_pk_monthly_summary tahun ini sekali saja
$stAllPkRows = $pdo->prepare("
    SELECT month_num, city, isr_total, isr_target, isr_monitored, isr_achieved,
           band_monitored, band_achieved, iden_total, iden_identified, iden_achieved, pk_achieved
    FROM sfr_pk_monthly_summary
    WHERE year = ?
    ORDER BY month_num ASC
");
$stAllPkRows->execute([$selectedYear]);
$pkRowsByMonth = [];
foreach ($stAllPkRows->fetchAll(PDO::FETCH_ASSOC) as $pr) {
    $m = (int)$pr['month_num'];
    $ck = strtoupper(trim((string)$pr['city']));
    $pkRowsByMonth[$m][$ck] = $pr;
}

// Query 2: Statistik pelanggaran & tindak lanjut ROL per bulan (diakumulasikan s.d. bulan terpilih)
$tlMonthlyRaw = [];
try {
    $stAllTl = $pdo->prepare("
        SELECT
            " . sqlMonth('obs_date') . " AS mnum,
            SUM(CASE WHEN UPPER(TRIM(legality)) LIKE '%BELUM DIKETAHUI%' OR UPPER(TRIM(legality)) LIKE '%ILEGAL%' OR UPPER(TRIM(legality)) LIKE '%TIDAK BERIZIN%' OR UPPER(TRIM(legality)) LIKE '%KADALUARSA%' THEN 1 ELSE 0 END) AS perlu_tl,
            SUM(CASE WHEN (UPPER(TRIM(legality)) LIKE '%BELUM DIKETAHUI%' OR UPPER(TRIM(legality)) LIKE '%ILEGAL%' OR UPPER(TRIM(legality)) LIKE '%TIDAK BERIZIN%' OR UPPER(TRIM(legality)) LIKE '%KADALUARSA%')
                     AND (COALESCE(tl_done, 0) = 1 OR LOWER(COALESCE(notes, '')) LIKE '%sudah%' OR LOWER(COALESCE(notes, '')) LIKE '%tindak%' OR LOWER(COALESCE(notes, '')) LIKE '%selesai%' OR LOWER(COALESCE(notes, '')) LIKE '%tegur%' OR LOWER(COALESCE(notes, '')) LIKE '%peringat%' OR LOWER(COALESCE(notes, '')) LIKE '%penertib%' OR LOWER(COALESCE(notes, '')) LIKE '%segel%')
                THEN 1 ELSE 0 END) AS sudah_tl
        FROM sfr_newrol_records
        WHERE " . sqlYear('obs_date') . " = ?
        GROUP BY mnum
    ");
    $stAllTl->execute([(string)$selectedYear]);
    foreach ($stAllTl->fetchAll(PDO::FETCH_ASSOC) as $tlr) {
        $tlMonthlyRaw[(int)$tlr['mnum']] = [
            'perlu' => (int)($tlr['perlu_tl'] ?? 0),
            'sudah' => (int)($tlr['sudah_tl'] ?? 0),
        ];
    }
} catch (Throwable $eAllTl) {}

$sfrPkAllMonthsData = [];
$runningTrendLabels = [];
$runningTrendValues = [];
$cumPerluTl = 0;
$cumSudahTl = 0;

for ($m = 1; $m <= 12; $m++) {
    $mName = $pkCardMonthNames[$m];
    $cumPerluTl += (int)($tlMonthlyRaw[$m]['perlu'] ?? 0);
    $cumSudahTl += (int)($tlMonthlyRaw[$m]['sudah'] ?? 0);

    $mMap = $pkRowsByMonth[$m] ?? [];
    $hasData = !empty($mMap);

    $pkCities = [];
    $occCnt = 0; $maxBands = 0;
    $isrTot = 0; $isrTgtRaw = 0.0; $isrMon = 0; $isrAch = 0;
    $idenTot = 0; $idenIdent = 0; $idenAch = 0;

    if ($hasData) {
        foreach ($pkCityDisplayOrder as $ck) {
            $cr = $mMap[$ck] ?? null;
            if (!$cr) continue;
            $isrTot    += (int)$cr['isr_total'];
            $isrTgtRaw += (float)$cr['isr_target'];
            $isrMon    += (int)$cr['isr_monitored'];
            $isrAch    += (int)$cr['isr_achieved'];
            $occCnt    += (int)$cr['band_achieved'];
            $maxBands   = max($maxBands, (int)$cr['band_monitored']);
            $idenTot   += (int)$cr['iden_total'];
            $idenIdent += (int)$cr['iden_identified'];
            $idenAch   += (int)$cr['iden_achieved'];
            if ((int)$cr['pk_achieved'] === 1) {
                $pkCities[] = $pkCityDisplayNames[$ck] ?? $ck;
            }
        }
        $runningTrendLabels[] = substr($mName, 0, 3);
        $runningTrendValues[] = $idenIdent;
    } else {
        $isrTot = 2186;
        $isrTgtRaw = 1312.0;
    }

    $isrTgt = (int)round($isrTgtRaw);
    if ($isrTot <= 0) $isrTot = 2186;
    if ($isrTgt <= 0) $isrTgt = (int)ceil($isrTot * 0.6);

    $mTrendLabels = !empty($runningTrendLabels) ? $runningTrendLabels : [substr($mName, 0, 3)];
    $mTrendValues = !empty($runningTrendValues) ? $runningTrendValues : [0];

    $sfrPkAllMonthsData[$m] = [
        'has_data'           => $hasData,
        'year'               => (int)$selectedYear,
        'month_num'          => $m,
        'month_name'         => $mName,
        'is_all_months'      => false,
        'pk_cities'          => $pkCities,
        'pk_count'           => count($pkCities),
        'pk_pct'             => (int)round((count($pkCities) / 10) * 100),
        'occ_count'          => $occCnt,
        'occ_pct'            => (int)round(($occCnt / 10) * 100),
        'max_bands'          => $maxBands,
        'isr_total'          => $isrTot,
        'isr_target'         => $isrTgt,
        'isr_monitored'      => $isrMon,
        'isr_ach_count'      => $isrAch,
        'isr_vs_target_pct'  => $isrTgt > 0 ? round(($isrMon / $isrTgt) * 100, 1) : 0.0,
        'iden_total'         => $idenTot,
        'iden_identified'    => $idenIdent,
        'iden_ach_count'     => $idenAch,
        'trend_labels'       => $mTrendLabels,
        'trend_values'       => $mTrendValues,
        'perlu_tl'           => $cumPerluTl,
        'sudah_tl'           => $cumSudahTl,
        'belum_tl'           => max(0, $cumPerluTl - $cumSudahTl),
    ];
}

// Key 0 = "Semua Bulan" -> menunjuk ke capaian kumulatif bulan terbaru yang tersedia
$sfrPkAllMonthsData[0] = $sfrPkAllMonthsData[$latestPkMonthNum] ?? $sfrPkAllMonthsData[11];
$sfrPkAllMonthsData[0]['is_all_months'] = true;

$sfrPkCardData = $sfrPkAllMonthsData[$selectedMonth] ?? $sfrPkAllMonthsData[0];

// 8. Fetch daftar laporan resmi yang telah di-generate
$generatedReports = $pdo->query("SELECT * FROM sfr_reports_generated ORDER BY id DESC")->fetchAll();

// 11 Warna Aksen & Gradien Selaras dengan Halaman Ikhtisar Utama
$catShortNames = [
    1  => 'SFR', 2 => 'Microwavelink', 3 => 'Radio FM', 4 => 'TV Digital',
    5  => 'HF', 6 => 'Perangkat APT', 7 => 'Tertib SFR', 8 => 'Tertib APT',
    9  => 'Penugasan', 10 => 'Gangguan', 11 => 'QoS',
];
$catColorById = [
    1 => '#1D4ED8', 2 => '#EA580C', 3 => '#059669', 4 => '#7C3AED',
    5 => '#D97706', 6 => '#0891B2', 7 => '#DC2626', 8 => '#0D9488',
    9 => '#DB2777', 10 => '#475569', 11 => '#4F46E5',
];
$catGradients = [
    1 => 'linear-gradient(135deg, #1E40AF 0%, #2563EB 55%, #1D4ED8 100%)',
    2 => 'linear-gradient(135deg, #C2410C 0%, #EA580C 55%, #F97316 100%)',
    3 => 'linear-gradient(135deg, #065F46 0%, #059669 55%, #10B981 100%)',
    4 => 'linear-gradient(135deg, #5B21B6 0%, #7C3AED 55%, #8B5CF6 100%)',
    5 => 'linear-gradient(135deg, #92400E 0%, #D97706 55%, #F59E0B 100%)',
    6 => 'linear-gradient(135deg, #0E7490 0%, #0891B2 55%, #06B6D4 100%)',
    7 => 'linear-gradient(135deg, #991B1B 0%, #DC2626 55%, #EF4444 100%)',
    8 => 'linear-gradient(135deg, #115E59 0%, #0D9488 55%, #14B8A6 100%)',
    9 => 'linear-gradient(135deg, #9D174D 0%, #DB2777 55%, #F43F5E 100%)',
    10 => 'linear-gradient(135deg, #0F172A 0%, #1E293B 55%, #334155 100%)',
    11 => 'linear-gradient(135deg, #312E81 0%, #4338CA 55%, #4F46E5 100%)',
];
$activeCatColor = $catColorById[$categoryId] ?? '#1D4ED8';
$activeCatGradient = $catGradients[$categoryId] ?? 'linear-gradient(135deg, #1E40AF 0%, #2563EB 55%, #1D4ED8 100%)';

$allCatStmt = $pdo->query("SELECT id, name, short_title FROM monitoring_categories ORDER BY id ASC");
$allCategoriesList = $allCatStmt ? $allCatStmt->fetchAll() : [];
$catUrlMap = [
    1 => 'monitoring_spektrum.php', 2 => 'monitoring_microwavelink.php', 3 => 'monitoring_radio_fm.php',
    4 => 'monitoring_tv_digital.php', 5 => 'monitoring_hf.php', 6 => 'monitoring_alat.php',
    7 => 'monitoring_penertiban_frekuensi.php', 8 => 'monitoring_penertiban_alat.php',
    9 => 'monitoring_penugasan_lainnya.php', 10 => 'monitoring_penanganan_gangguan.php',
    11 => 'monitoring_kualitas_layanan.php',
];

