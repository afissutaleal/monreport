<?php
// includes/sfr_official_docs_helper.php
// Renderer Dokumen Resmi Pelaporan Monitoring SFR 15 Pita (Persis Template Resmi Balmon Samarinda):
// 0. Lembar Disposisi Kabalmon        (0. DISPOSISI KABALMON.pdf)
// 1. Nota Dinas Kabalmon              (1. NOTA DINAS KABALMON.docx)
// 2. Nota Dinas Katim                 (2. NOTA DINAS KATIM.docx)
// 3. Laporan Pemantauan SFR 15 Pita   (3. LAPORAN PEMANTAUAN SFR...docx)
// 4. Lampiran Rekap 15 Pita & ROL     (4. ANALISA OKUPANSI.xlsx & 5. LAMPIRAN ROL FIX.xlsx)

require_once __DIR__ . '/signature_helper.php';
require_once __DIR__ . '/modules/spt_link_helper.php';

if (!function_exists('sfrOfficial15BandsSpec')) {
    function sfrOfficial15BandsSpec(): array {
        return [
            ['no' => 1,  'name' => 'Radio FM, DRM (87 – 108 MHz)', 'rol_label' => '1. Radio FM, DRM (87 – 108 MHz)', 'lower' => 87, 'upper' => 108, 'bw' => 21.0, 'default_occ' => 35.55],
            ['no' => 2,  'name' => 'Penerbangan VHF (108 – 137 MHz)', 'rol_label' => '2. Penerbangan VHF (108 – 137 MHz)', 'lower' => 108, 'upper' => 137, 'bw' => 29.0, 'default_occ' => 44.94],
            ['no' => 3,  'name' => 'Komrad VHF, Instansi Pemerintah/Badan Usaha Keperluan Publik, Maritim VHF (137 - 174 MHz)', 'rol_label' => '3. Komrad VHF, Instansi Pemerintah atau Badan Usaha, Maritim VHF (137 – 174 MHz)', 'lower' => 137, 'upper' => 174, 'bw' => 37.0, 'default_occ' => 18.09],
            ['no' => 4,  'name' => 'DRM, DAB (174 – 230 MHz)', 'rol_label' => '4. DRM, DAB (174 – 230 MHz)', 'lower' => 174, 'upper' => 230, 'bw' => 56.0, 'default_occ' => 16.22],
            ['no' => 5,  'name' => 'Tetap, Bergerak, Marabahaya (300 - 430 MHz)', 'rol_label' => '5. Tetap, Bergerak, Marabahaya (300 – 430 MHz)', 'lower' => 300, 'upper' => 430, 'bw' => 130.0, 'default_occ' => 48.90],
            ['no' => 6,  'name' => 'Komrad UHF (430 – 460 MHz)', 'rol_label' => '6. Komrad UHF (430 – 460 MHz)', 'lower' => 430, 'upper' => 460, 'bw' => 30.0, 'default_occ' => 0.44],
            ['no' => 7,  'name' => 'Tetap, Bergerak (460-470 MHz)', 'rol_label' => '7. Tetap, Bergerak (460 – 470 MHz)', 'lower' => 460, 'upper' => 470, 'bw' => 10.0, 'default_occ' => 1.13],
            ['no' => 8,  'name' => 'Televisi UHF (478 - 806 MHz)', 'rol_label' => '8. Televisi UHF, IMT (478 – 806 MHz)', 'lower' => 478, 'upper' => 806, 'bw' => 328.0, 'default_occ' => 16.47],
            ['no' => 9,  'name' => 'Trunking, Downlink Seluler 800 (806 - 880 MHz)', 'rol_label' => '9. Trunking, Downlink Selular 800 (806 – 880 MHz)', 'lower' => 806, 'upper' => 880, 'bw' => 74.0, 'default_occ' => 11.67],
            ['no' => 10, 'name' => 'Downlink Seluler 900 (925 - 960 MHz)', 'rol_label' => '10. Downlink Seluler 900 (925 – 960 MHz)', 'lower' => 925, 'upper' => 960, 'bw' => 35.0, 'default_occ' => 33.62],
            ['no' => 11, 'name' => 'International Mobile Telecommunications - IMT (1427 - 1518 MHz)', 'rol_label' => '11. IMT (1427 – 1518 MHz)', 'lower' => 1427, 'upper' => 1518, 'bw' => 91.0, 'default_occ' => 0.33],
            ['no' => 12, 'name' => 'Downlink Seluler 1800 (1805 - 1880)', 'rol_label' => '12. Downlink Seluler 1800 (1805 – 1880 MHz)', 'lower' => 1805, 'upper' => 1880, 'bw' => 75.0, 'default_occ' => 29.29],
            ['no' => 13, 'name' => 'Downlink Seluler 2100 (2110 - 2170 MHz)', 'rol_label' => '13. Downlink Seluler 2100 (2110 – 2170 MHz)', 'lower' => 2110, 'upper' => 2170, 'bw' => 60.0, 'default_occ' => 30.78],
            ['no' => 14, 'name' => 'International Mobile Telecommunications - IMT (2170 - 2200 MHz)', 'rol_label' => '14. IMT (2170 – 2200 MHz)', 'lower' => 2170, 'upper' => 2200, 'bw' => 30.0, 'default_occ' => 0.00],
            ['no' => 15, 'name' => 'Selular, Broadband 2.3 GHz (2300 – 2400 MHz)', 'rol_label' => '15. Selular, Broadband 2.3 GHz (2300 – 2400 MHz)', 'lower' => 2300, 'upper' => 2400, 'bw' => 100.0, 'default_occ' => 46.45],
        ];
    }
}

if (!function_exists('sfrFmtIdDate')) {
    function sfrFmtIdDate(?string $dateStr): string {
        if (!$dateStr) return date('d F Y');
        $ts = strtotime($dateStr);
        if (!$ts) return $dateStr;
        $bulan = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
        return date('d', $ts) . ' ' . $bulan[(int)date('n', $ts)] . ' ' . date('Y', $ts);
    }
}

if (!function_exists('sfrFmtShortEnDate')) {
    function sfrFmtShortEnDate(?string $dateStr): string {
        if (!$dateStr) return date('d M Y');
        $ts = strtotime($dateStr);
        return $ts ? date('d M Y', $ts) : $dateStr;
    }
}

if (!function_exists('sfrFmtDateRange')) {
    function sfrFmtDateRange(?string $startDate, ?string $endDate, string $sep = 's.d.'): string {
        $ts1 = $startDate ? strtotime($startDate) : false;
        $ts2 = $endDate ? strtotime($endDate) : false;
        if (!$ts1 && !$ts2) return date('d') . " $sep " . sfrFmtIdDate(date('Y-m-d'));
        if (!$ts1) return sfrFmtIdDate($endDate);
        if (!$ts2 || date('Y-m-d', $ts1) === date('Y-m-d', $ts2)) return sfrFmtIdDate($startDate);
        if (date('Y-m', $ts1) === date('Y-m', $ts2)) {
            return date('d', $ts1) . " $sep " . sfrFmtIdDate($endDate);
        }
        return sfrFmtIdDate($startDate) . " $sep " . sfrFmtIdDate($endDate);
    }
}

if (!function_exists('sfrDecimalToDms')) {
    function sfrDecimalToDms(float $val, bool $isLat): string {
        $dir = $isLat ? ($val < 0 ? 'S' : 'N') : ($val < 0 ? 'W' : 'E');
        $abs = abs($val);
        $deg = floor($abs);
        $minF = ($abs - $deg) * 60;
        $min = floor($minF);
        $sec = ($minF - $min) * 60;
        return sprintf('%d°%02d\'%04.1f"%s', (int)$deg, (int)$min, $sec, $dir);
    }
}

if (!function_exists('sfrExtractOfficialContext')) {
    function sfrExtractOfficialContext(PDO $pdo, array $report, ?array $ndKatim = null, ?array $ndKabalmon = null): array {
        $tech = json_decode($report['technical_data'] ?? '{}', true) ?: [];
        $spt = $tech['spt_data'] ?? [];

        $location = trim((string)($spt['kab_kota'] ?? ($report['location'] ?? 'Kota Samarinda')));
        if ($location === '') $location = 'Kota Samarinda';
        $locUpper = strtoupper($location);

        // Normalize city name to match sfr_newrol_records / sfr_pk_monthly_summary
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

        $startDate = (string)($spt['start_date'] ?? $report['date_monitored'] ?? date('Y-m-d'));
        $endDate   = (string)($spt['end_date'] ?? $report['date_monitored'] ?? $startDate);
        $sptNumber = trim((string)($spt['spt_number'] ?? '150/BALMON.64/KP.01.06/' . date('m/Y', strtotime($startDate ?: 'now'))));
        $sptDateRaw = (string)($spt['spt_date'] ?? $startDate);
        $reportDateRaw = (string)($report['date_monitored'] ?? $endDate);
        $year = date('Y', strtotime($reportDateRaw ?: 'now'));
        $monthNum = date('m', strtotime($reportDateRaw ?: 'now'));

        // Extract short SPT number (e.g., "150" from "150/BALMON.64/...")
        $sptShortNo = '150';
        if (preg_match('/^(\d+)/', $sptNumber, $m)) {
            $sptShortNo = $m[1];
        }

        // Officers list (supports both string array and assoc array)
        $officers = [];
        $subTypeCtx = strtolower(trim((string)($tech['sfr_activity_type'] ?? '')));
        $titleCtxLow = strtolower((string)($report['title'] ?? ''));
        $subTeamTarget = '';
        if ($subTypeCtx === 'rutin_transportable' || (strpos($titleCtxLow, 'rutin') !== false && strpos($titleCtxLow, 'transportable') !== false && strpos($titleCtxLow, 'bergerak') === false)) {
            $subTeamTarget = 'transportable';
        } elseif ($subTypeCtx === 'rutin_bergerak' || (strpos($titleCtxLow, 'rutin') !== false && strpos($titleCtxLow, 'bergerak') !== false && strpos($titleCtxLow, 'transportable') === false)) {
            $subTeamTarget = 'bergerak';
        }
        $sptNumsCtx = is_array($sptData['spt_numbers'] ?? null) ? $sptData['spt_numbers'] : [];
        if ($subTeamTarget !== '' && !empty($sptNumsCtx)) {
            try {
                $ph = implode(',', array_fill(0, count($sptNumsCtx), '?'));
                $stMem = $pdo->prepare("SELECT member_names FROM monitoring_schedules WHERE spt_number IN ({$ph}) AND member_names LIKE '%[Tim%'");
                $stMem->execute(array_values($sptNumsCtx));
                $cum = [];
                foreach ($stMem->fetchAll(PDO::FETCH_COLUMN) as $rawMem) {
                    if (preg_match_all('/\[Tim\s*\d+\s*-\s*([^\]]+)\]\s*([^|]+)/is', (string)$rawMem, $ms, PREG_SET_ORDER)) {
                        foreach ($ms as $m) {
                            $tLow = strtolower($m[1]);
                            $hit = ($subTeamTarget === 'transportable')
                                ? (strpos($tLow, 'transportable') !== false || strpos($tLow, 'transportabel') !== false)
                                : (strpos($tLow, 'bergerak') !== false);
                            if (!$hit) continue;
                            if (preg_match('/Ketua:\s*([^;\n]+)/i', $m[2], $km)) {
                                $kn = trim($km[1]);
                                if ($kn !== '') $cum[$kn] = $kn;
                            }
                            if (preg_match('/Anggota:\s*([^\n]+)/i', $m[2], $am)) {
                                foreach (explode(',', $am[1]) as $an) {
                                    $an = trim($an);
                                    if ($an !== '') $cum[$an] = $an;
                                }
                            }
                        }
                    }
                }
                if (!empty($cum)) {
                    $officers = array_values($cum);
                }
            } catch (Throwable $e) {}
        }

        if (empty($officers)) {
            $rawOff = $tech['officers'] ?? [];
            if (is_array($rawOff)) {
                foreach ($rawOff as $o) {
                    if (is_array($o) && !empty($o['name'])) {
                        $officers[] = trim((string)$o['name']);
                    } elseif (is_string($o) && trim($o) !== '') {
                        $officers[] = trim($o);
                    }
                }
            }
        }
        if (empty($officers)) {
            $officers = !empty($report['officer_name']) ? [$report['officer_name']] : [
                'Andreo Yustiantoro Anjaya',
                'Erlangga Hari Prasetyo',
                'Tantowi Pahala Hamonangan Sianipar',
                'Andri Yanto',
            ];
        }

        // Instruments
        $instruments = [];
        if (!empty($tech['instruments']) && is_array($tech['instruments'])) {
            foreach ($tech['instruments'] as $val) {
                if (is_string($val) && trim($val) !== '') $instruments[] = trim($val);
            }
        }
        if (empty($instruments)) {
            $instruments = [
                'R&S® PR 200',
                'Antenna R&S® HE400UWB',
                'Laptop dengan R&S® Argus Software',
                'GPS Garmin 65S',
            ];
        }

        // Coordinates
        $lat = (float)($report['latitude'] ?? -0.502106);
        $lng = (float)($report['longitude'] ?? 117.153709);
        $coordDms = sfrDecimalToDms($lat, true) . ' ' . sfrDecimalToDms($lng, false);

        $sfrSubType = trim((string)($tech['sfr_sub_type'] ?? 'pemantauan_15_pita'));
        $transportableSites = is_array($tech['transportable_sites'] ?? null) ? $tech['transportable_sites'] : [];
        $activeTransCities = [];
        foreach ($transportableSites as $ts) {
            if (($ts['status'] ?? 'aktif') === 'aktif' && !empty($ts['city_norm'])) {
                $activeTransCities[] = strtoupper(trim((string)$ts['city_norm']));
            }
        }
        $activeTransCities = array_values(array_unique($activeTransCities));

        // Fetch matching New ROL 15-Pita records accurately for this specific report/SPT:
        $rolRows = [];
        $sptList = [];
        if (!empty($spt['spt_numbers']) && is_array($spt['spt_numbers'])) {
            foreach ($spt['spt_numbers'] as $sn) {
                $sn = trim((string)$sn);
                if ($sn !== '') $sptList[] = $sn;
            }
        }
        if ($sptNumber !== '') {
            $sptList[] = $sptNumber;
        }
        $sptList = array_values(array_unique($sptList));

        $ymScope = substr($reportDateRaw ?: $startDate, 0, 7);
        if (!empty($spt['period_year']) && !empty($spt['period_month'])) {
            $ymScope = sprintf('%04d-%02d', (int)$spt['period_year'], (int)$spt['period_month']);
        }

        if ($sfrSubType === 'rutin_transportable' && !empty($activeTransCities)) {
            // Khusus Monitoring Rutin Transportable: ambil HANYA dari site aktif (Berau / Kutim / Balikpapan)
            $cPh = implode(',', array_fill(0, count($activeTransCities), '?'));
            if (!empty($sptList)) {
                $sPh = implode(',', array_fill(0, count($sptList), '?'));
                $stTr = $pdo->prepare("SELECT * FROM sfr_newrol_records WHERE station_type = 'Transportable' AND spt_number IN ($sPh) AND UPPER(city) IN ($cPh) ORDER BY city ASC, CAST(freq_band AS INTEGER) ASC, frequency ASC");
                $stTr->execute(array_merge($sptList, $activeTransCities));
                $rolRows = $stTr->fetchAll(PDO::FETCH_ASSOC);
            }
            if (empty($rolRows) && preg_match('/^\d{4}-\d{2}$/', $ymScope)) {
                $stTrYm = $pdo->prepare("SELECT * FROM sfr_newrol_records WHERE station_type = 'Transportable' AND UPPER(city) IN ($cPh) AND SUBSTR(obs_date, 1, 7) = ? ORDER BY city ASC, (freq_band + 0) ASC, frequency ASC");
                $stTrYm->execute(array_merge($activeTransCities, [$ymScope]));
                $rolRows = $stTrYm->fetchAll(PDO::FETCH_ASSOC);
            }
            if (empty($rolRows)) {
                $stTrFb = $pdo->prepare("
                    SELECT * FROM (
                        SELECT * FROM sfr_newrol_records
                        WHERE station_type = 'Transportable' AND UPPER(city) IN ($cPh) AND " . sqlYear('obs_date') . " = ?
                        ORDER BY obs_date DESC, id DESC
                        LIMIT 250
                    ) sub
                    ORDER BY city ASC, (freq_band + 0) ASC, frequency ASC
                ");
                $stTrFb->execute(array_merge($activeTransCities, [$year]));
                $rolRows = $stTrFb->fetchAll(PDO::FETCH_ASSOC);
            }
        } elseif ($sfrSubType === 'rutin_bergerak') {
            // Khusus Monitoring Rutin Bergerak: prioritaskan station_type = 'Bergerak' pada bulan/SPT tersebut
            if (!empty($sptList)) {
                $sPh = implode(',', array_fill(0, count($sptList), '?'));
                $stBg = $pdo->prepare("SELECT * FROM sfr_newrol_records WHERE station_type = 'Bergerak' AND spt_number IN ($sPh) AND UPPER(city) = ? ORDER BY (freq_band + 0) ASC, frequency ASC");
                $stBg->execute(array_merge($sptList, [$cityNorm]));
                $rolRows = $stBg->fetchAll(PDO::FETCH_ASSOC);
            }
            if (empty($rolRows) && preg_match('/^\d{4}-\d{2}$/', $ymScope)) {
                $stBgYm = $pdo->prepare("SELECT * FROM sfr_newrol_records WHERE station_type = 'Bergerak' AND UPPER(city) = ? AND SUBSTR(obs_date, 1, 7) = ? ORDER BY (freq_band + 0) ASC, frequency ASC");
                $stBgYm->execute([$cityNorm, $ymScope]);
                $rolRows = $stBgYm->fetchAll(PDO::FETCH_ASSOC);
            }
            if (empty($rolRows)) {
                $stBgFb = $pdo->prepare("
                    SELECT * FROM (
                        SELECT * FROM sfr_newrol_records
                        WHERE station_type = 'Bergerak' AND UPPER(city) = ? AND " . sqlYear('obs_date') . " = ?
                        ORDER BY obs_date DESC, id DESC
                        LIMIT 250
                    ) sub
                    ORDER BY (freq_band + 0) ASC, frequency ASC
                ");
                $stBgFb->execute([$cityNorm, $year]);
                $rolRows = $stBgFb->fetchAll(PDO::FETCH_ASSOC);
            }
        }

        if (empty($rolRows) && !empty($sptList)) {
            $ph = implode(',', array_fill(0, count($sptList), '?'));
            $stSpt = $pdo->prepare("SELECT * FROM sfr_newrol_records WHERE spt_number IN ($ph) AND UPPER(city) = ? ORDER BY (freq_band + 0) ASC, frequency ASC");
            $stSpt->execute(array_merge($sptList, [$cityNorm]));
            $rolRows = $stSpt->fetchAll(PDO::FETCH_ASSOC);
        }
        if (empty($rolRows) && $startDate !== '' && $endDate !== '') {
            $stRange = $pdo->prepare("SELECT * FROM sfr_newrol_records WHERE UPPER(city) = ? AND obs_date BETWEEN ? AND ? ORDER BY (freq_band + 0) ASC, frequency ASC");
            $stRange->execute([$cityNorm, $startDate, $endDate]);
            $rolRows = $stRange->fetchAll(PDO::FETCH_ASSOC);
        }
        if (empty($rolRows)) {
            if (preg_match('/^\d{4}-\d{2}$/', $ymScope)) {
                $stYm = $pdo->prepare("SELECT * FROM sfr_newrol_records WHERE UPPER(city) = ? AND SUBSTR(obs_date, 1, 7) = ? ORDER BY (freq_band + 0) ASC, frequency ASC");
                $stYm->execute([$cityNorm, $ymScope]);
                $rolRows = $stYm->fetchAll(PDO::FETCH_ASSOC);
            }
        }
        if (empty($rolRows)) {
            $stCity = $pdo->prepare("
                SELECT * FROM (
                    SELECT * FROM sfr_newrol_records
                    WHERE UPPER(city) = ? AND " . sqlYear('obs_date') . " = ?
                    ORDER BY obs_date DESC, id DESC
                    LIMIT 250
                ) sub
                ORDER BY (freq_band + 0) ASC, frequency ASC
            ");
            $stCity->execute([$cityNorm, $year]);
            $rolRows = $stCity->fetchAll(PDO::FETCH_ASSOC);
        }

        // Build 15-band Rekapitulasi Legalitas (exact columns from 5. LAMPIRAN ROL FIX.xlsx Sheet 2)
        $bandsSpec = sfrOfficial15BandsSpec();
        $rekapByBand = [];
        foreach ($bandsSpec as $b) {
            $rekapByBand[$b['no']] = [
                'no'              => $b['no'],
                'label'           => $b['rol_label'],
                'berizin'         => 0,
                'clear'           => 0,
                'internasional'   => 0,
                'belum_diketahui' => 0,
                'off_air'         => 0,
                'total'           => 0,
            ];
        }
        foreach ($rolRows as $rr) {
            $fb = (string)($rr['freq_band'] ?? '');
            $bNo = 0;
            if (preg_match('/^(\d+)\./', trim($fb), $bm)) {
                $bNo = (int)$bm[1];
            }
            if ($bNo < 1 || $bNo > 15) continue;
            $leg = strtoupper(trim((string)($rr['legality'] ?? '')));
            if ($leg === 'BERIZIN') $rekapByBand[$bNo]['berizin']++;
            elseif ($leg === 'CLEAR') $rekapByBand[$bNo]['clear']++;
            elseif (strpos($leg, 'INTERNASIONAL') !== false) $rekapByBand[$bNo]['internasional']++;
            elseif (strpos($leg, 'OFF AIR') !== false) $rekapByBand[$bNo]['off_air']++;
            else $rekapByBand[$bNo]['belum_diketahui']++;
            $rekapByBand[$bNo]['total']++;
        }

        $rekapGrand = ['berizin' => 0, 'clear' => 0, 'internasional' => 0, 'belum_diketahui' => 0, 'off_air' => 0, 'total' => 0];
        foreach ($rekapByBand as $rb) {
            $rekapGrand['berizin']         += $rb['berizin'];
            $rekapGrand['clear']           += $rb['clear'];
            $rekapGrand['internasional']   += $rb['internasional'];
            $rekapGrand['belum_diketahui'] += $rb['belum_diketahui'];
            $rekapGrand['off_air']         += $rb['off_air'];
            $rekapGrand['total']           += $rb['total'];
        }

        // Build 15-Subservis FBO Table (exact format from 3. LAPORAN & 4. ANALISA OKUPANSI.xlsx)
        $savedFbo = $tech['fbo_rows'] ?? null;
        $fboRows = [];
        $totOccSpectrum = 0.0;
        $totAvailBw = 0.0;
        $maxBandName = '';
        $maxBandOcc = -1.0;

        foreach ($bandsSpec as $idx => $b) {
            $occPct = (is_array($savedFbo) && isset($savedFbo[$idx]['occ_pct']))
                ? (float)$savedFbo[$idx]['occ_pct']
                : (float)$b['default_occ'];
            $occSpec = round(($occPct / 100.0) * $b['bw'], 3);
            $totOccSpectrum += $occSpec;
            $totAvailBw += $b['bw'];
            if ($occPct > $maxBandOcc) {
                $maxBandOcc = $occPct;
                $maxBandName = $b['name'];
            }
            $fboRows[] = [
                'no'           => $b['no'],
                'name'         => $b['name'],
                'lower'        => $b['lower'],
                'upper'        => $b['upper'],
                'occ_pct'      => $occPct,
                'avail_bw'     => $b['bw'],
                'occ_spectrum' => $occSpec,
            ];
        }
        $avgUsagePct = $totAvailBw > 0 ? round(($totOccSpectrum / $totAvailBw) * 100.0, 2) : 0.0;

        // Build Per-Site FBO Table untuk Monitoring Rutin 15 Pita Transportable (Berau, Kutai Timur, Balikpapan)
        $fboBySite = [];
        $activeFboSites = [];
        if ($sfrSubType === 'rutin_transportable') {
            $savedFboBySite = is_array($tech['fbo_by_site'] ?? null) ? $tech['fbo_by_site'] : [];
            $sitesSrc = !empty($transportableSites) ? $transportableSites : [
                ['key' => 'berau', 'city' => 'Kabupaten Berau', 'city_norm' => 'BERAU', 'location' => 'Site Transportable Berau', 'lat' => 2.15228, 'lng' => 117.488, 'status' => 'aktif', 'issue_note' => ''],
                ['key' => 'kutim', 'city' => 'Kabupaten Kutai Timur', 'city_norm' => 'KUTAI TIMUR', 'location' => 'Site Transportable Kutai Timur', 'lat' => 0.547033, 'lng' => 117.621, 'status' => 'aktif', 'issue_note' => ''],
                ['key' => 'balikpapan', 'city' => 'Kota Balikpapan', 'city_norm' => 'KOTA BALIKPAPAN', 'location' => 'Site Transportable Balikpapan', 'lat' => -1.23996, 'lng' => 116.891, 'status' => 'aktif', 'issue_note' => ''],
            ];
            foreach ($sitesSrc as $ts) {
                $sk = (string)($ts['key'] ?? '');
                if ($sk === '') continue;
                $rawSite = is_array($savedFboBySite[$sk] ?? null) ? $savedFboBySite[$sk] : [];
                $rawSiteRows = is_array($rawSite['fbo_rows'] ?? null) ? $rawSite['fbo_rows'] : null;
                $sRows = [];
                $sTotOcc = 0.0;
                $sTotBw = 0.0;
                $sMaxBand = '';
                $sMaxOcc = -1.0;
                foreach ($bandsSpec as $idx => $b) {
                    $sPct = (is_array($rawSiteRows) && isset($rawSiteRows[$idx]['occ_pct']))
                        ? (float)$rawSiteRows[$idx]['occ_pct']
                        : (float)$fboRows[$idx]['occ_pct'];
                    $sOccSpec = round(($sPct / 100.0) * $b['bw'], 3);
                    $sTotOcc += $sOccSpec;
                    $sTotBw  += $b['bw'];
                    if ($sPct > $sMaxOcc) { $sMaxOcc = $sPct; $sMaxBand = $b['name']; }
                    $sRows[] = [
                        'no'           => $b['no'],
                        'name'         => $b['name'],
                        'lower'        => $b['lower'],
                        'upper'        => $b['upper'],
                        'occ_pct'      => round($sPct, 2),
                        'avail_bw'     => $b['bw'],
                        'occ_spectrum' => $sOccSpec,
                        'threshold_db' => $rawSiteRows[$idx]['threshold_db'] ?? null,
                        'samples'      => (int)($rawSiteRows[$idx]['samples'] ?? 0),
                    ];
                }
                $sAvg = $sTotBw > 0 ? round(($sTotOcc / $sTotBw) * 100.0, 2) : 0.0;
                $siteEntry = [
                    'key'        => $sk,
                    'city'       => (string)($ts['city'] ?? ($rawSite['city'] ?? ucfirst($sk))),
                    'city_norm'  => (string)($ts['city_norm'] ?? ($rawSite['city_norm'] ?? strtoupper($sk))),
                    'location'   => (string)($ts['location'] ?? ($rawSite['location'] ?? '')),
                    'lat'        => (float)($ts['lat'] ?? 0),
                    'lng'        => (float)($ts['lng'] ?? 0),
                    'status'     => (($ts['status'] ?? 'aktif') === 'kendala') ? 'kendala' : 'aktif',
                    'issue_note' => (string)($ts['issue_note'] ?? ''),
                    'fbo_source' => (string)($rawSite['fbo_source'] ?? 'Raw 1 & Raw 2'),
                    'fbo_rows'   => $sRows,
                    'total_occ'  => round($sTotOcc, 3),
                    'total_bw'   => round($sTotBw, 3),
                    'avg_pct'    => $sAvg,
                    'max_band'   => $sMaxBand,
                    'max_pct'    => $sMaxOcc,
                ];
                $fboBySite[$sk] = $siteEntry;
                if ($siteEntry['status'] === 'aktif') {
                    $activeFboSites[] = $siteEntry;
                }
            }
        }
        $reportPageCount = ($sfrSubType === 'rutin_transportable' && count($activeFboSites) > 0)
            ? (8 + 2 * count($activeFboSites))
            : 10;

        // Target ISR & Identification summary from PK monthly summary if available
        $stPk = $pdo->prepare("SELECT isr_monitored, isr_target, iden_total, iden_identified FROM sfr_pk_monthly_summary WHERE year = ? AND UPPER(city) = ? ORDER BY month_num DESC LIMIT 1");
        $stPk->execute([(int)$year, $cityNorm]);
        $pkSum = $stPk->fetch(PDO::FETCH_ASSOC) ?: [];

        $freqMonitoredCnt = $rekapGrand['total'] > 0 ? $rekapGrand['total'] : (int)($pkSum['iden_total'] ?? 29);
        $freqIdentCnt     = $rekapGrand['total'] > 0 ? ($rekapGrand['berizin'] + $rekapGrand['clear']) : (int)($pkSum['iden_identified'] ?? $freqMonitoredCnt);
        $identPct         = $freqMonitoredCnt > 0 ? round(($freqIdentCnt / $freqMonitoredCnt) * 100, 1) : 100;
        $targetMonCnt     = isset($tech['target_isr_monitored']) && $tech['target_isr_monitored'] !== null && $tech['target_isr_monitored'] !== ''
            ? (int)$tech['target_isr_monitored']
            : (int)($pkSum['isr_monitored'] ?? max(1, $rekapGrand['berizin']));
        $targetGoalCnt    = isset($tech['target_isr_goal']) && $tech['target_isr_goal'] !== null && $tech['target_isr_goal'] !== ''
            ? (int)$tech['target_isr_goal']
            : (int)($pkSum['isr_target'] ?? $targetMonCnt);
        $targetMonPct     = $targetGoalCnt > 0 ? min(100, round(($targetMonCnt / $targetGoalCnt) * 100, 1)) : 100;

        // Katim & Kabalmon signer info
        $katimName = trim((string)($ndKatim['signer_name'] ?? ($report['katim_name'] ?? 'Andreo Yustiantoro Anjaya')));
        $katimNameClean = preg_replace('/,\s*ST\.?$/i', '', $katimName);
        $kabalmonName = trim((string)($ndKabalmon['signer_name'] ?? ($report['kabalmon_name'] ?? 'Edi Mulyono')));
        $kabalmonShort = trim(explode(',', $kabalmonName)[0]);

        $dateRangeDot   = sfrFmtDateRange($startDate, $endDate, 's.d.');
        $dateRangeSlash = strtoupper(sfrFmtDateRange($startDate, $endDate, 'S/D'));
        $halText = "Laporan Kegiatan Pemantauan Spektrum Frekuensi Radio dan Alat dan/atau Perangkat Telekomunikasi, tanggal {$dateRangeDot} di {$location}";
        $halKatim = "Laporan Kegiatan Pemantauan Spektrum Frekuensi Radio dan Alat Telekomunikasi dan/atau Perangkat Telekomunikasi Tanggal {$dateRangeDot} di {$location}";

        $tglNotaRaw = (string)($ndKatim['created_at'] ?? (!empty($tech['nota_date']) ? $tech['nota_date'] : $reportDateRaw));
        $tglDispoRaw = (string)($ndKabalmon['created_at'] ?? date('Y-m-d', strtotime($tglNotaRaw . ' +1 day')));

        $monitoringPoint = trim((string)($tech['monitoring_point'] ?? '')) ?: $location;
        $analysisNotes = trim((string)($tech['analysis_notes'] ?? ($tech['recommendation'] ?? '')));
        $att = is_array($tech['attachments'] ?? null) ? $tech['attachments'] : [];
        $docPhotos = array_values(array_filter([
            trim((string)($att['doc_photo_1'] ?? '')),
            trim((string)($att['doc_photo_2'] ?? '')),
            trim((string)($att['station_photo'] ?? '')),
            trim((string)($att['spectrum_capture'] ?? '')),
        ]));
        $sptScan = trim((string)($att['spt_scan'] ?? ''));
        $sptScans = [];
        if (!empty($att['spt_scans']) && is_array($att['spt_scans'])) {
            foreach ($att['spt_scans'] as $sc) {
                if (is_array($sc) && !empty($sc['path'])) {
                    $sptScans[] = [
                        'path'       => trim((string)$sc['path']),
                        'name'       => trim((string)($sc['name'] ?? basename((string)$sc['path']))),
                        'spt_number' => trim((string)($sc['spt_number'] ?? '')),
                    ];
                }
            }
        }
        if (empty($sptScans) && $sptScan !== '') {
            $sptScans[] = [
                'path'       => $sptScan,
                'name'       => trim((string)($att['spt_scan_name'] ?? basename($sptScan))),
                'spt_number' => $sptNumber,
            ];
        }

        return [
            'report'              => $report,
            'tech'                => $tech,
            'sfr_sub_type'        => $sfrSubType,
            'transportable_sites' => $transportableSites,
            'active_trans_cities' => $activeTransCities,
            'nd_katim'            => $ndKatim,
            'nd_kabalmon'         => $ndKabalmon,
            'location'            => $location,
            'location_upper'      => $locUpper,
            'monitoring_point'    => $monitoringPoint,
            'analysis_notes'      => $analysisNotes,
            'doc_photos'          => $docPhotos,
            'spt_scan'            => $sptScan,
            'spt_scans'           => $sptScans,
            'spt_drive_links'     => monResolveReportSptLinks($pdo, $report, $tech),
            'spt_numbers'         => $sptList,
            'city_norm'        => $cityNorm,
            'year'             => $year,
            'month_num'        => $monthNum,
            'start_date'       => $startDate,
            'end_date'         => $endDate,
            'date_range_dot'   => $dateRangeDot,
            'date_range_slash' => $dateRangeSlash,
            'spt_number'       => $sptNumber,
            'spt_short_no'     => $sptShortNo,
            'spt_date_id'      => sfrFmtIdDate($sptDateRaw),
            'nota_date_id'     => sfrFmtIdDate($tglNotaRaw),
            'nota_date_short'  => sfrFmtShortEnDate($tglNotaRaw),
            'dispo_date_short' => sfrFmtShortEnDate($tglDispoRaw),
            'no_agenda'        => (string)($ndKabalmon['no_agenda'] ?? (700 + ((int)($report['id'] ?? 100)))),
            'nomor_nodin_kbm'  => "       /BALMON.64/SP.03.03/{$monthNum}/{$year}",
            'hal_kabalmon'     => $halText,
            'hal_katim'        => $halKatim,
            'officers'         => $officers,
            'instruments'      => $instruments,
            'lat'              => $lat,
            'lng'              => $lng,
            'coord_dms'        => $coordDms,
            'katim_name'       => $katimNameClean,
            'kabalmon_name'    => $kabalmonShort,
            'fbo_rows'         => $fboRows,
            'fbo_by_site'      => $fboBySite,
            'active_fbo_sites' => $activeFboSites,
            'report_page_count'=> $reportPageCount,
            'fbo_total_occ'    => round($totOccSpectrum, 3),
            'fbo_total_bw'     => round($totAvailBw, 3),
            'fbo_avg_pct'      => $avgUsagePct,
            'fbo_max_band'     => $maxBandName,
            'fbo_max_pct'      => $maxBandOcc,
            'freq_monitored'   => $freqMonitoredCnt,
            'freq_identified'  => $freqIdentCnt,
            'ident_pct'        => $identPct,
            'target_mon_cnt'   => $targetMonCnt,
            'target_mon_pct'   => $targetMonPct,
            'rol_rows'         => $rolRows,
            'rekap_by_band'    => array_values($rekapByBand),
            'rekap_grand'      => $rekapGrand,
        ];
    }
}

if (!function_exists('sfrOfficialCommonCss')) {
    function sfrOfficialCommonCss(): string {
        static $emitted = false;
        if ($emitted) return '';
        $emitted = true;
        return '<style>
        @page sfrA4Portrait {
            size: A4 portrait;
            margin: 0;
        }
        @page sfrLandscape {
            size: A4 landscape;
            margin: 7mm 8mm;
        }
        .sfr-sheet-wrap {
            background: #ECEFF4;
            padding: 16px;
            overflow-x: auto;
        }
        body[data-theme-version="dark"] .sfr-sheet-wrap {
            background: #1A1F2E;
        }
        .sfr-sheet {
            background: #FFFFFF;
            color: #000000;
            margin: 0 auto 18px auto;
            box-sizing: border-box;
            box-shadow: 0 4px 18px rgba(15, 23, 42, 0.10);
            border: 1px solid #D8DEE9;
            position: relative;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .sfr-sheet:last-child { margin-bottom: 0; }
        .sfr-sheet-a4 { width: 210mm; max-width: 100%; min-height: 297mm; page: sfrA4Portrait; }
        .sfr-sheet-letter { width: 210mm; max-width: 100%; min-height: 297mm; page: sfrA4Portrait; }
        .sfr-sheet-landscape { width: 297mm; max-width: 100%; min-height: 185mm; page: sfrLandscape; }
        .sfr-sheet-wrap .sfr-sheet-a4,
        .sfr-sheet-wrap .sfr-sheet-letter {
            width: 100% !important;
            max-width: 100% !important;
        }
        .sfr-sheet-wrap .sfr-sheet-landscape {
            width: 100% !important;
            max-width: 100% !important;
            min-height: auto !important;
            box-sizing: border-box;
            overflow: hidden;
        }
        .sfr-sheet-dispo { padding: 12mm 12mm 14mm 12mm; font-family: Arial, Helvetica, sans-serif; font-size: 9.5pt; line-height: 1.35; }
        .sfr-sheet-nodin-kbm { padding: 28mm 27.5mm 15mm 27mm; font-family: Arial, Helvetica, sans-serif; font-size: 12pt; line-height: 1.5; color: #000000; }
        .sfr-sheet-nodin-ktm { padding: 25.4mm; font-family: Arial, Helvetica, sans-serif; font-size: 12pt; line-height: 1.5; color: #000000; }
        .sfr-sheet p { color: #000000 !important; }
        .sfr-sheet-cover { padding: 30mm 25mm 20mm 30mm; font-family: "Times New Roman", Times, serif; }
        .sfr-sheet-body { padding: 28mm 22.5mm 15mm 27mm; font-family: Arial, Helvetica, sans-serif; font-size: 12pt; line-height: 1.15; display: flex; flex-direction: column; }
        .sfr-sheet-rekap { padding: 9mm 9mm 9mm 9mm; font-family: Calibri, Arial, Helvetica, sans-serif; font-size: 10pt; line-height: 1.3; }
        .sfr-rol-scrollbox {
            max-height: 520px;
            overflow-y: auto;
            overflow-x: hidden;
            border: 0.75pt solid #94A3B8;
            scrollbar-width: thin;
            scrollbar-color: #94A3B8 #E2E8F0;
        }
        .sfr-rol-scrollbox::-webkit-scrollbar { width: 8px; height: 8px; }
        .sfr-rol-scrollbox::-webkit-scrollbar-track { background: #E2E8F0; }
        .sfr-rol-scrollbox::-webkit-scrollbar-thumb { background: #94A3B8; border-radius: 5px; }
        .sfr-rol-scrollbox .sfr-rol-tbl thead th {
            position: sticky;
            top: 0;
            z-index: 2;
            box-shadow: inset 0 -1px 0 #000000;
        }
        .sfr-landscape-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 8.5pt;
            font-weight: 700;
            color: #0369A1;
            background: #E0F2FE;
            border: 1px solid #BAE6FD;
            border-radius: 999px;
            padding: 2px 10px;
            margin-bottom: 8px;
        }
        .sfr-dispo-tbl { width: 100%; border-collapse: collapse; margin-bottom: 10px; font-size: 9pt; }
        .sfr-dispo-tbl td, .sfr-dispo-tbl th { border: 1px solid #000000; padding: 4px 7px; vertical-align: top; color: #000000; }
        .sfr-dispo-hdr { font-weight: 700; background: #FFFFFF; font-size: 9.5pt; }
        .sfr-chk-box { display: inline-block; width: 11px; height: 11px; border: 1px solid #111; text-align: center; line-height: 10px; font-size: 9px; font-weight: 700; margin-right: 5px; vertical-align: middle; }
        .sfr-nodin-meta { width: 100%; border-collapse: collapse; font-family: Arial, Helvetica, sans-serif; font-size: 12pt; line-height: 1.5; }
        .sfr-nodin-meta td { vertical-align: top; padding: 1px 0; color: #000000; }
        .sfr-nodin-divider { border: none; border-bottom: 1.5pt solid #000000; margin: 4px 0 14px 0; }
        .sfr-paraf-tbl { border-collapse: collapse; font-family: Arial, Helvetica, sans-serif; font-size: 11pt; margin-top: 14px; }
        .sfr-paraf-tbl td { border: 0.5pt solid #000000; padding: 4px 8px; color: #000000; vertical-align: middle; }
        .sfr-fbo-tbl { width: 100%; border-collapse: collapse; font-family: Arial, Helvetica, sans-serif; font-size: 9.5pt; line-height: 1.25; }
        .sfr-fbo-tbl th, .sfr-fbo-tbl td { border: 0.75pt solid #000000; padding: 4px 5px; color: #000000; vertical-align: middle; }
        .sfr-fbo-tbl th { font-weight: 700; text-align: center; background: #F8FAFC; }
        .sfr-rekap-tbl { width: 100%; max-width: 100%; table-layout: fixed; border-collapse: collapse; font-family: Calibri, Arial, sans-serif; font-size: 8.8pt; line-height: 1.15; }
        .sfr-rekap-tbl th, .sfr-rekap-tbl td { border: 0.75pt solid #000000; padding: 2.5px 5px; color: #000000; word-wrap: break-word; overflow-wrap: break-word; }
        .sfr-rekap-tbl thead th { background: #D9E1F2; font-weight: 700; text-align: center; font-size: 8.5pt; padding: 3.5px 5px; }
        .sfr-rol-tbl { table-layout: fixed; width: 100%; max-width: 100%; border-collapse: collapse; font-family: Calibri, Arial, sans-serif; font-size: 5.2pt; line-height: 1.15; }
        .sfr-rol-tbl th, .sfr-rol-tbl td { border: 0.5pt solid #000000; padding: 2px 2px; color: #000000; vertical-align: middle; word-break: break-word; overflow-wrap: anywhere; }
        .sfr-rol-tbl thead th { background: #E2EFDA; font-weight: 700; text-align: center; white-space: normal; }
        .sfr-rol-col-wide { min-width: 0; }
        .sfr-rol-nowrap { white-space: normal; }
        .sfr-rol-tbl.sfr-rol-print-fit { font-size: 5.5pt; line-height: 1.15; }
        .sfr-rol-tbl.sfr-rol-print-fit th,
        .sfr-rol-tbl.sfr-rol-print-fit td { padding: 1.5px 2px !important; }
        .sfr-page-footer { margin-top: auto; padding-top: 10px; border-top: 0.75pt solid #000000; text-align: right; font-family: Arial, sans-serif; font-size: 10pt; color: #000000; }
        .sfr-laporan-p { text-align: justify; margin: 0 0 6pt 0; font-family: Arial, Helvetica, sans-serif; font-size: 12pt; line-height: 1.15; color: #000000; }
        .sfr-laporan-ol { margin: 0 0 8pt 0; padding-left: 24px; text-align: justify; font-family: Arial, Helvetica, sans-serif; font-size: 12pt; line-height: 1.15; color: #000000; }
        .sfr-laporan-ol li { margin-bottom: 3pt; }
        @media print {
            .sfr-sheet-wrap { background: #FFFFFF !important; padding: 0 !important; overflow: visible !important; }
            .sfr-sheet { box-shadow: none !important; border: none !important; margin: 0 !important; page-break-after: always; break-after: page; }
            .sfr-sheet:last-child { page-break-after: auto; break-after: auto; }
            .sfr-sheet-a4, .sfr-sheet-letter {
                page: sfrA4Portrait;
                width: 210mm !important;
                height: 297mm !important;
                min-height: 297mm !important;
                max-height: 297mm !important;
                overflow: hidden !important;
            }
            .sfr-sheet-landscape {
                page: sfrLandscape;
                width: 100% !important;
                height: auto !important;
                min-height: auto !important;
                padding: 0 !important;
                overflow: visible !important;
            }
            .sfr-rol-scrollbox { max-height: none !important; overflow: visible !important; border: none !important; }
            .sfr-rol-scrollbox .sfr-rol-tbl thead th { position: static !important; box-shadow: none !important; }
            .sfr-rol-tbl { table-layout: fixed !important; width: 100% !important; max-width: 100% !important; font-size: 5.4pt !important; line-height: 1.15 !important; }
            .sfr-rol-tbl th, .sfr-rol-tbl td { padding: 1.5px 2px !important; white-space: normal !important; word-break: break-word !important; overflow-wrap: anywhere !important; }
            .sfr-rol-col-wide { min-width: 0 !important; }
            .sfr-rol-tbl thead { display: table-header-group; }
            .sfr-rol-tbl tr { page-break-inside: avoid; break-inside: avoid; }
            .sfr-rekap-tbl { font-size: 8.5pt !important; line-height: 1.12 !important; }
            .sfr-rekap-tbl th, .sfr-rekap-tbl td { padding: 2px 5px !important; }
            .sfr-screen-only { display: none !important; }
        }
        </style>';
    }
}

/**
 * 0. LEMBAR DISPOSISI KABALMON (Persis 0. DISPOSISI KABALMON.pdf)
 */
if (!function_exists('renderSfrDisposisiKabalmonHtml')) {
    function renderSfrDisposisiKabalmonHtml(array $ctx, bool $isPrint = false): string {
        $ndKbm = $ctx['nd_kabalmon'] ?? [];
        $instruksi = $ndKbm['isi_instruksi'] ?? [];
        $disposisiText = trim((string)($ndKbm['disposisi_text'] ?? ''));

        $leftItems = [
            'Sesuai disposisi atasan langsung/pimpinan',
            'Diproses/diselesaikan sesuai ketentuan perundangan',
            'Agendakan/Jadwalkan',
            'Dipelajari/dievaluasi dan ditindaklanjuti',
            'Dikoordinasikan lebih lanjut',
            'Dihadiri/mewakili dan dilaporkan hasilnya',
            'Disiapkan bahan/data',
            'Direkapitulasi/dicatat',
            'Diteruskan kepada',
        ];
        $rightItems = [
            'Dipantau/diikuti perkembangannya',
            'Diperiksa/diperbaiki',
            'Diantisipasi/menjadi perhatian',
            'Diketahui',
            'Disimpan/arsip',
            'Catatan/memo/lain-lain',
            'Dibicarakan dengan Saya',
            'Dikaji dan dilaporkan',
        ];
        $isChecked = function (string $lbl) use ($instruksi): bool {
            if (empty($instruksi)) {
                return ($lbl === 'Diketahui');
            }
            foreach ($instruksi as $k => $v) {
                if ($v && strcasecmp(trim($k), trim($lbl)) === 0) return true;
            }
            return ($lbl === 'Diketahui' && !in_array(true, $instruksi, true));
        };

        $logoPath = 'assets/images/templates_sfr/laporan_image1.png';
        if (!file_exists(__DIR__ . '/../' . $logoPath)) {
            $logoPath = 'assets/images/logo_komdigi.png';
        }

        ob_start();
        echo sfrOfficialCommonCss();
        ?>
        <div class="<?= $isPrint ? '' : 'sfr-sheet-wrap' ?>">
            <div class="sfr-sheet sfr-sheet-a4 sfr-sheet-dispo disposisi-container">
                <!-- Header Centered persis 0. DISPOSISI KABALMON.pdf -->
                <div style="text-align: center; margin-bottom: 10px;">
                    <img src="<?= htmlspecialchars($logoPath) ?>" alt="Logo KOMDIGI" style="height: 46px; object-fit: contain; margin-bottom: 6px;">
                    <div style="font-weight: 800; font-size: 11.5pt; letter-spacing: 0.2px; color: #111827;">
                        BALAI MONITOR SPEKTRUM FREKUENSI RADIO DAN INFRASTRUKTUR DIGITAL KELAS I SAMARINDA
                    </div>
                    <div style="font-size: 10.5pt; color: #374151; margin-top: 3px;">Lembar Disposisi</div>
                </div>

                <!-- Box 1: Identitas Surat -->
                <table class="sfr-dispo-tbl">
                    <tr>
                        <td style="width: 15%;">Index</td>
                        <td style="width: 21%;"></td>
                        <td style="width: 64%;">BIASA</td>
                    </tr>
                    <tr>
                        <td>No Agenda</td>
                        <td><?= htmlspecialchars($ctx['no_agenda']) ?></td>
                        <td>Tanggal Penerimaan: <?= htmlspecialchars($ctx['dispo_date_short']) ?></td>
                    </tr>
                    <tr>
                        <td>No Surat</td>
                        <td colspan="2">LPD SPT No <?= htmlspecialchars($ctx['spt_short_no']) ?></td>
                    </tr>
                    <tr>
                        <td>Tgl Surat</td>
                        <td colspan="2"><?= htmlspecialchars($ctx['nota_date_short']) ?></td>
                    </tr>
                    <tr>
                        <td>Asal Surat</td>
                        <td colspan="2">
                            <?= htmlspecialchars($ctx['katim_name']) ?><br>
                            <strong>Ketua Tim Kerja Monitoring dan Penertiban SFR APT</strong>
                        </td>
                    </tr>
                    <tr>
                        <td>Isi Singkat</td>
                        <td colspan="2"><?= htmlspecialchars($ctx['hal_katim']) ?></td>
                    </tr>
                </table>

                <!-- Box 2: Diteruskan Kepada Yth. -->
                <table class="sfr-dispo-tbl">
                    <tr><td colspan="2" class="sfr-dispo-hdr">Diteruskan Kepada Yth.</td></tr>
                    <tr>
                        <td style="width: 50%;"><span class="sfr-chk-box">&#10003;</span> KEPALA SUBBAGIAN TATA USAHA</td>
                        <td style="width: 50%;"></td>
                    </tr>
                </table>

                <!-- Box 3: Yth. Sekretaris / Tatausaha Unit -->
                <table class="sfr-dispo-tbl">
                    <tr><td class="sfr-dispo-hdr">Yth. Sekretaris / Tatausaha Unit</td></tr>
                    <tr><td><span class="sfr-chk-box">&#10003;</span> NUR HAIRUNISA</td></tr>
                </table>

                <!-- Box 4: Untuk (17 item exact 2 kolom) -->
                <table class="sfr-dispo-tbl">
                    <tr><td colspan="2" class="sfr-dispo-hdr">Untuk</td></tr>
                    <tr>
                        <td style="width: 50%; padding: 6px 8px;">
                            <?php foreach ($leftItems as $it): $chk = $isChecked($it); ?>
                                <div style="margin-bottom: 3.5px;">
                                    <span class="sfr-chk-box"><?= $chk ? '&#10003;' : '&nbsp;' ?></span><?= htmlspecialchars($it) ?>
                                </div>
                            <?php endforeach; ?>
                        </td>
                        <td style="width: 50%; padding: 6px 8px;">
                            <?php foreach ($rightItems as $it): $chk = $isChecked($it); ?>
                                <div style="margin-bottom: 3.5px;">
                                    <span class="sfr-chk-box"><?= $chk ? '&#10003;' : '&nbsp;' ?></span><?= htmlspecialchars($it) ?>
                                </div>
                            <?php endforeach; ?>
                        </td>
                    </tr>
                </table>

                <!-- Box 5: Disposisi -->
                <table class="sfr-dispo-tbl">
                    <tr><td class="sfr-dispo-hdr">Disposisi</td></tr>
                    <tr>
                        <td style="height: 78px; padding: 8px 10px;">
                            <?= $disposisiText !== '' ? nl2br(htmlspecialchars($disposisiText)) : '&nbsp;' ?>
                        </td>
                    </tr>
                </table>

                <!-- Tanda Tangan Kabalmon (kanan bawah persis PDF) -->
                <div style="text-align: right; margin-top: 16px; padding-right: 18px; font-size: 9.5pt;">
                    <div>Samarinda, <?= htmlspecialchars($ctx['dispo_date_short']) ?></div>
                    <?php if (!empty($ndKbm['signature']['token'])): ?>
                        <div style="margin: 8px 10px 6px auto; display: inline-block;">
                            <?= renderQrCodeSvg($ndKbm['signature']['token'], 58) ?>
                        </div>
                    <?php else: ?>
                        <div style="height: 62px;"></div>
                    <?php endif; ?>
                    <div style="padding-right: 14px;"><?= htmlspecialchars($ctx['kabalmon_name']) ?></div>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

/**
 * 1. NOTA DINAS KABALMON (Persis 1. NOTA DINAS KABALMON.docx)
 * A4 Portrait | Margin: Top 2.80cm, Right 2.75cm, Bottom 1.50cm, Left 2.70cm | Arial 12pt, Line-height 1.5
 */
if (!function_exists('renderSfrNotaDinasKabalmonHtml')) {
    function renderSfrNotaDinasKabalmonHtml(array $ctx, bool $isPrint = false): string {
        $kopImg = 'assets/images/templates_sfr/kabalmon_image1.jpeg';
        $ndKbm = $ctx['nd_kabalmon'] ?? [];

        ob_start();
        echo sfrOfficialCommonCss();
        ?>
        <div class="<?= $isPrint ? '' : 'sfr-sheet-wrap' ?>">
            <div class="sfr-sheet sfr-sheet-a4 sfr-sheet-nodin-kbm">
                <!-- Kop Surat Resmi KOMDIGI Balmon Samarinda -->
                <?php if (file_exists(__DIR__ . '/../' . $kopImg)): ?>
                    <div style="margin: -18mm -16mm 10px -16mm; text-align: center;">
                        <img src="<?= htmlspecialchars($kopImg) ?>" alt="Kop Surat Balmon Samarinda" style="width: 100%; max-width: 196mm; height: auto; display: block; margin: 0 auto;">
                    </div>
                <?php endif; ?>

                <!-- Judul NOTA DINAS (Arial 14pt Bold Underline) -->
                <div style="text-align: center; margin-top: 6px;">
                    <div style="font-family: Arial, Helvetica, sans-serif; font-size: 14pt; font-weight: 700; text-decoration: underline; line-height: 1.2;">NOTA DINAS</div>
                    <div style="font-family: Arial, Helvetica, sans-serif; font-size: 12pt; margin-top: 6pt; line-height: 1.2;">
                        Nomor : <?= str_replace(' ', '&nbsp;', htmlspecialchars($ctx['nomor_nodin_kbm'])) ?>
                    </div>
                </div>

                <!-- Header Identitas Nota Dinas -->
                <div style="margin-top: 18pt;">
                    <table class="sfr-nodin-meta">
                        <tr>
                            <td style="width: 31mm;">Kepada Yth.</td>
                            <td style="width: 6.5mm;">:</td>
                            <td>Direktur Pengendalian Infrastruktur Digital</td>
                        </tr>
                        <tr>
                            <td>Dari</td>
                            <td>:</td>
                            <td>Kepala Balai Monitor SFR &amp; Infradigi Kelas I Samarinda</td>
                        </tr>
                        <tr>
                            <td>Hal</td>
                            <td>:</td>
                            <td style="text-align: justify;"><?= htmlspecialchars($ctx['hal_kabalmon']) ?></td>
                        </tr>
                        <tr>
                            <td>Klasifikasi</td>
                            <td>:</td>
                            <td>Biasa</td>
                        </tr>
                        <tr>
                            <td>Tanggal</td>
                            <td>:</td>
                            <td><?= htmlspecialchars($ctx['nota_date_id']) ?></td>
                        </tr>
                        <tr>
                            <td>Lampiran</td>
                            <td>:</td>
                            <td>1 (satu) berkas</td>
                        </tr>
                    </table>
                    <hr class="sfr-nodin-divider">
                </div>

                <!-- Isi Paragraf (Arial 12pt, line-height 1.5, first-line indent 17.5mm) -->
                <p style="text-align: justify; text-indent: 17.5mm; margin: 14pt 0 6pt 0; color: #000000;">
                    Berdasarkan Program Kerja TA. <?= htmlspecialchars($ctx['year']) ?> dan Surat Tugas Nomor : <?= htmlspecialchars($ctx['spt_number']) ?> tanggal <?= htmlspecialchars($ctx['spt_date_id']) ?> telah dilaksanakan Kegiatan Pemantauan Spektrum Frekuensi Radio dan Alat dan/atau Perangkat Telekomunikasi tanggal <?= htmlspecialchars($ctx['date_range_dot']) ?> di <?= htmlspecialchars($ctx['location']) ?>. Bersama ini disampaikan laporan hasil kegiatan tersebut.
                </p>
                <p style="text-align: justify; text-indent: 17.5mm; margin: 0 0 18pt 0; color: #000000;">
                    Demikian disampaikan, atas perhatiannya diucapkan terima kasih.
                </p>

                <!-- TTD Kabalmon (Kanan) -->
                <div style="display: flex; justify-content: flex-end; align-items: flex-start; margin-top: 10pt;">
                    <div style="width: 72mm; text-align: center; font-size: 12pt; line-height: 1.15; margin-top: 6pt;">
                        <div>Kepala Balai,</div>
                        <?php if (!empty($ndKbm['signature']['token'])): ?>
                            <div style="margin: 10px auto;">
                                <?= renderQrCodeSvg($ndKbm['signature']['token'], 62) ?>
                            </div>
                        <?php else: ?>
                            <div style="height: 68px;"></div>
                        <?php endif; ?>
                        <?php $kbmNoGelar = trim((string)preg_replace(['/^(?:(?:Prof|Dr|Drs|Dra|Ir|H|Hj)\.\s*)+/iu', '/,\s*(?:S\.|M\.|A\.Md|B\.|Ph\.D|ST\b|MT\b|SE\b|SH\b|MM\b|MSc\b|Drs?\b).*$/iu'], '', (string)$ctx['kabalmon_name'])); ?>
                        <div><?= htmlspecialchars($kbmNoGelar) ?></div>
                    </div>
                </div>

                <!-- Tembusan (Arial 12pt, line-height 1.15) -->
                <div style="margin-top: 38pt; font-size: 12pt; line-height: 1.15;">
                    <div>Tembusan :</div>
                    <div>1. Sesditjen Infrastruktur Digital</div>
                    <div>2. Direktur Layanan Infrastruktur Digital</div>
                    <div>3. Koordinator Perencanaan Program dan Pelaporan</div>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

/**
 * 2. NOTA DINAS KATIM (Persis 2. NOTA DINAS KATIM.docx)
 * Letter Portrait | Margin 2.54cm all sides | Arial 12pt, Line-height 1.5, Title Arial 14pt Bold Underline
 */
if (!function_exists('renderSfrNotaDinasKatimHtml')) {
    function renderSfrNotaDinasKatimHtml(array $ctx, bool $isPrint = false): string {
        $ndKtm = $ctx['nd_katim'] ?? [];

        ob_start();
        echo sfrOfficialCommonCss();
        ?>
        <div class="<?= $isPrint ? '' : 'sfr-sheet-wrap' ?>">
            <div class="sfr-sheet sfr-sheet-letter sfr-sheet-nodin-ktm nota-dinas-container">
                <!-- Judul NOTA DINAS (Arial 14pt Bold Underline) -->
                <div style="text-align: center; margin-bottom: 18pt;">
                    <div style="font-family: Arial, Helvetica, sans-serif; font-size: 14pt; font-weight: 700; text-decoration: underline; line-height: 1.2;">NOTA DINAS</div>
                </div>

                <!-- Identitas Nota Dinas Katim -->
                <table class="sfr-nodin-meta">
                    <tr>
                        <td style="width: 31mm;">Kepada Yth.</td>
                        <td style="width: 6.5mm;">:</td>
                        <td>Kepala Balai Monitor SFR &amp; ID Kelas I Samarinda</td>
                    </tr>
                    <tr>
                        <td>Dari</td>
                        <td>:</td>
                        <td>Ketua Tim Kerja Monitoring dan Penertiban SFR/APT</td>
                    </tr>
                    <tr>
                        <td>Hal</td>
                        <td>:</td>
                        <td style="text-align: justify;"><?= htmlspecialchars($ctx['hal_katim']) ?></td>
                    </tr>
                    <tr>
                        <td>Tanggal</td>
                        <td>:</td>
                        <td><?= htmlspecialchars($ctx['nota_date_id']) ?></td>
                    </tr>
                    <tr>
                        <td>Lampiran</td>
                        <td>:</td>
                        <td>1 (satu) berkas</td>
                    </tr>
                </table>
                <hr class="sfr-nodin-divider">

                <!-- Isi Paragraf (first-line indent 17.5mm) -->
                <p style="text-align: justify; text-indent: 17.5mm; margin: 14pt 0 8pt 0; color: #000000;">
                    Berdasarkan Program Kerja TA. <?= htmlspecialchars($ctx['year']) ?> dan Surat Tugas Nomor : <?= htmlspecialchars($ctx['spt_number']) ?> tanggal <?= htmlspecialchars($ctx['spt_date_id']) ?> telah dilaksanakan Kegiatan Pemantauan Spektrum Frekuensi Radio dan Alat dan/atau Perangkat Telekomunikasi Radio tanggal <?= htmlspecialchars($ctx['date_range_dot']) ?> di <?= htmlspecialchars($ctx['location']) ?>. Bersama ini disampaikan laporan hasil kegiatan tersebut.
                </p>
                <p style="text-align: justify; text-indent: 17.5mm; margin: 0 0 28pt 0; color: #000000;">
                    Demikian disampaikan, atas perhatiannya diucapkan terima kasih.
                </p>

                <!-- Blok TTD Katim (right-centered persis indent 3780-4230 twips) -->
                <div style="margin-left: 66mm; text-align: center; font-size: 12pt; line-height: 1.15;">
                    <div>Ketua Tim Kerja Monitoring dan Penertiban Spektrum Frekuensi Radio dan Alat dan/atau Perangkat Telekomunikasi</div>
                    <?php if (!empty($ndKtm['signature']['token'])): ?>
                        <div style="margin: 12px auto;">
                            <?= renderQrCodeSvg($ndKtm['signature']['token'], 64) ?>
                        </div>
                    <?php else: ?>
                        <div style="height: 68px;"></div>
                    <?php endif; ?>
                    <?php $ktmNoGelar = trim((string)preg_replace(['/^(?:(?:Prof|Dr|Drs|Dra|Ir|H|Hj)\.\s*)+/iu', '/,\s*(?:S\.|M\.|A\.Md|B\.|Ph\.D|ST\b|MT\b|SE\b|SH\b|MM\b|MSc\b|Drs?\b).*$/iu'], '', (string)$ctx['katim_name'])); ?>
                    <div><?= htmlspecialchars($ktmNoGelar) ?></div>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

/**
 * Render crisp print-safe SVG Bar Chart untuk Grafik Rekapitulasi Perhitungan FBO 15 Subservis
 */
if (!function_exists('sfrRenderFboSvgChart')) {
    function sfrRenderFboSvgChart(array $fboRows): string {
        $w = 640; $h = 330;
        $padL = 46; $padR = 16; $padT = 26; $padB = 78;
        $plotW = $w - $padL - $padR;
        $plotH = $h - $padT - $padB;
        $maxVal = 60.0;
        foreach ($fboRows as $r) {
            if ($r['occ_pct'] > $maxVal) $maxVal = ceil($r['occ_pct'] / 10) * 10;
        }
        $n = max(1, count($fboRows));
        $barStep = $plotW / $n;
        $barW = max(12, $barStep * 0.62);

        $svg = '<svg viewBox="0 0 ' . $w . ' ' . $h . '" width="100%" style="max-width:163mm; display:block; margin:8px auto; font-family:Arial,sans-serif;">';
        $svg .= '<rect x="0" y="0" width="' . $w . '" height="' . $h . '" fill="#FFFFFF" stroke="#CBD5E1" stroke-width="1"/>';
        $svg .= '<text x="' . ($w / 2) . '" y="17" text-anchor="middle" font-size="11" font-weight="700" fill="#0F172A">Average Band Occupancy (%) per 15 Subservis</text>';

        // Grid lines
        for ($i = 0; $i <= 6; $i++) {
            $yv = ($maxVal / 6) * $i;
            $y = $padT + $plotH - ($yv / $maxVal) * $plotH;
            $svg .= '<line x1="' . $padL . '" y1="' . round($y, 1) . '" x2="' . ($w - $padR) . '" y2="' . round($y, 1) . '" stroke="#E2E8F0" stroke-width="1"/>';
            $svg .= '<text x="' . ($padL - 6) . '" y="' . round($y + 3, 1) . '" text-anchor="end" font-size="9" fill="#475569">' . round($yv) . '%</text>';
        }
        // Axes
        $svg .= '<line x1="' . $padL . '" y1="' . $padT . '" x2="' . $padL . '" y2="' . ($padT + $plotH) . '" stroke="#334155" stroke-width="1"/>';
        $svg .= '<line x1="' . $padL . '" y1="' . ($padT + $plotH) . '" x2="' . ($w - $padR) . '" y2="' . ($padT + $plotH) . '" stroke="#334155" stroke-width="1"/>';

        foreach ($fboRows as $idx => $r) {
            $x = $padL + $idx * $barStep + ($barStep - $barW) / 2;
            $bh = ($r['occ_pct'] / $maxVal) * $plotH;
            $y = $padT + $plotH - $bh;
            $svg .= '<rect x="' . round($x, 1) . '" y="' . round($y, 1) . '" width="' . round($barW, 1) . '" height="' . round(max(1, $bh), 1) . '" fill="#2563EB" rx="2"/>';
            $svg .= '<text x="' . round($x + $barW / 2, 1) . '" y="' . round($y - 4, 1) . '" text-anchor="middle" font-size="8" font-weight="700" fill="#1E3A8A">' . number_format($r['occ_pct'], 1, ',', '.') . '</text>';
            $lx = round($x + $barW / 2, 1);
            $ly = $padT + $plotH + 12;
            $short = 'Pita ' . $r['no'] . ' (' . $r['lower'] . '-' . $r['upper'] . ')';
            $svg .= '<text x="' . $lx . '" y="' . $ly . '" text-anchor="end" font-size="8" fill="#1E293B" transform="rotate(-38 ' . $lx . ' ' . $ly . ')">' . htmlspecialchars($short) . '</text>';
        }
        $svg .= '</svg>';
        return $svg;
    }
}

/**
 * 3. BUKU LAPORAN PEMANTAUAN SFR 15 PITA (Persis 3. LAPORAN PEMANTAUAN SFR DAN APT...docx)
 * Cover: Times New Roman 16pt + Logo KOMDIGI (8.83cm x 6.26cm) + Margin 3/2.5/2/3 cm
 * Isi BAB I-III & Lampiran: Arial 12pt, Line-height 1.15, Margin 2.8/2.25/1.5/2.7 cm
 */
if (!function_exists('renderSfrLaporan15PitaHtml')) {
    function renderSfrLaporan15PitaHtml(array $ctx, bool $isPrint = false): string {
        $coverLogo = 'assets/images/templates_sfr/laporan_image1.png';
        if (!file_exists(__DIR__ . '/../' . $coverLogo)) {
            $coverLogo = 'assets/images/logo_komdigi.png';
        }
        $loc = $ctx['location'];
        $locUp = $ctx['location_upper'];

        ob_start();
        echo sfrOfficialCommonCss();
        ?>
        <div class="<?= $isPrint ? '' : 'sfr-sheet-wrap' ?> report-book-wrapper">
            <!-- HALAMAN 1: COVER RESMI (A4 210x297mm, Times New Roman 16pt, Margin 30/25/20/30mm) -->
            <div id="sfrPg1" class="sfr-sheet sfr-sheet-a4 sfr-sheet-cover" style="display:flex; flex-direction:column; justify-content:space-between; text-align:center;">
                <div style="font-family:'Times New Roman', Times, serif; font-size:16pt; line-height:1.25; color:#000000;">
                    <div>LAPORAN KEGIATAN PEMANTAUAN SPEKTRUM FREKUENSI RADIO DAN ALAT DAN/ATAU PERANGKAT TELEKOMUNIKASI</div>
                    <div style="margin-top:4pt;">DI <?= htmlspecialchars($locUp) ?></div>
                    <div style="margin-top:4pt;">TANGGAL <?= htmlspecialchars($ctx['date_range_slash']) ?></div>
                </div>

                <div style="margin: 18mm auto;">
                    <img src="<?= htmlspecialchars($coverLogo) ?>" alt="Logo KOMDIGI" style="width: 88.3mm; height: 62.6mm; object-fit: contain;">
                </div>

                <div style="font-family:'Times New Roman', Times, serif; font-size:16pt; font-weight:700; line-height:1.25; color:#000000;">
                    <div>KEMENTERIAN KOMUNIKASI DAN DIGITAL</div>
                    <div>DIREKTORAT JENDERAL INFRASTRUKTUR DIGITAL</div>
                    <div>BALAI MONITOR SPEKTRUM FREKUENSI RADIO</div>
                    <div>DAN INFRASTRUKTUR DIGITAL KELAS I SAMARINDA</div>
                    <div><?= htmlspecialchars($ctx['year']) ?></div>
                </div>
            </div>

            <!-- HALAMAN 2 (i): DAFTAR ISI (A4 210x297mm, Arial 12pt) -->
            <div id="sfrPg2" class="sfr-sheet sfr-sheet-a4 sfr-sheet-body" style="line-height: 1.35;">
                <div>
                    <div style="text-align:center; font-weight:700; font-size:12pt; margin-bottom:18pt;">DAFTAR ISI</div>
                    <?php
                    $activeFboSitesList = (($ctx['sfr_sub_type'] ?? '') === 'rutin_transportable' && !empty($ctx['active_fbo_sites']))
                        ? $ctx['active_fbo_sites']
                        : [];
                    $isTransPerSiteFbo = !empty($activeFboSitesList);
                    $bab3PageNum = $isTransPerSiteFbo ? (5 + 2 * count($activeFboSitesList)) : 7;
                    $lampPageNum = $bab3PageNum + 1;
                    $tocItems = [
                        ['DAFTAR ISI', 'i', true, 0],
                        ['BAB I PENDAHULUAN', '1', true, 0],
                        ['1.1 Umum', '1', false, 18],
                        ['1.2 Maksud dan Tujuan', '1', false, 18],
                        ['1.3 Ruang Lingkup', '1', false, 18],
                        ['1.4 Dasar Pelaksanaan', '2', false, 18],
                        ['BAB II PELAKSANAAN KEGIATAN', '3', true, 0],
                        ['2.1 Tim Pelaksana Monitoring', '3', false, 18],
                        ['2.2 Peralatan', '3', false, 18],
                        ['2.3 Metode Monitoring', '3', false, 18],
                        ['2.4 Hasil Pelaksanaan dan Analisa', '5', false, 18],
                        ['BAB III PENUTUP', (string)$bab3PageNum, true, 0],
                        ['3.1 Kesimpulan', (string)$bab3PageNum, false, 18],
                        ['3.2 Penutup', (string)$bab3PageNum, false, 18],
                        ['LAMPIRAN', (string)$lampPageNum, true, 0],
                    ];
                    foreach ($tocItems as [$lbl, $pg, $bold, $pad]): ?>
                        <div style="display:flex; align-items:baseline; margin-bottom:5pt; padding-left:<?= $pad ?>px; font-weight:<?= $bold ? '700' : '400' ?>;">
                            <span><?= htmlspecialchars($lbl) ?></span>
                            <span style="flex:1; border-bottom:1px dotted #334155; margin:0 8px;"></span>
                            <span><?= $pg ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="sfr-page-footer">i</div>
            </div>

            <!-- HALAMAN 3 (1): BAB I PENDAHULUAN (1.1 - 1.3) -->
            <div id="sfrPg3" class="sfr-sheet sfr-sheet-a4 sfr-sheet-body">
                <div>
                    <div style="text-align:center; font-weight:700; font-size:12pt; margin-bottom:14pt;">
                        <div>BAB I</div>
                        <div>PENDAHULUAN</div>
                    </div>

                    <div style="font-weight:700; margin-bottom:4pt;">1.1 Umum</div>
                    <p class="sfr-laporan-p" style="padding-left:10mm; text-indent:10mm;">
                        Balai Monitor Spektrum Frekuensi Radio dan Infrastruktur Digital Kelas I Samarinda mempunyai tugas melaksanakan pengawasan dan pengendalian di bidang penggunaan spektrum frekuensi radio serta infrastruktur digital yang meliputi kegiatan pengamatan, deteksi sumber pancaran, monitoring, penertiban, evaluasi dan pengujian ilmiah, pengukuran, koordinasi monitoring spektrum frekuensi radio, penyusunan rencana dan program, pemeliharaan dan perbaikan perangkat, serta urusan ketatausahaan dan kerumahtanggaan.
                    </p>
                    <p class="sfr-laporan-p" style="padding-left:10mm; text-indent:10mm;">
                        Pemantauan spektrum frekuensi radio dan alat perangkat telekomunikasi adalah kegiatan pemantauan terhadap pengguna spektrum frekuensi radio dan alat perangkat telekomunikasi agar terwujudnya tertib pengguna frekuensi radio di wilayah <?= htmlspecialchars($loc) ?>. Hasil dari kegiatan ini diharapkan dapat dijadikan dasar atau bahan kajian dalam pelaksanaan kegiatan rutin selanjutnya yaitu validasi data pengguna spektrum frekuensi radio dan penertiban pengguna spektrum frekuensi radio di wilayah <?= htmlspecialchars($loc) ?>.
                    </p>

                    <div style="font-weight:700; margin:10pt 0 4pt 0;">1.2 Maksud dan Tujuan</div>
                    <p class="sfr-laporan-p" style="padding-left:10mm; text-indent:10mm;">
                        Kegiatan pemantauan spektrum frekuensi radio dan alat perangkat telekomunikasi di wilayah <?= htmlspecialchars($loc) ?> memiliki maksud dan tujuan sebagai berikut:
                    </p>
                    <ol type="a" class="sfr-laporan-ol" style="padding-left:18mm;">
                        <li>Mengidentifikasi penggunaan spektrum frekuensi legal dan interferensi guna melindungi pengguna spektrum frekuensi legal serta dalam rangka menertibkan dan pemanfaatan spektrum frekuensi radio yang efisien.</li>
                        <li>Penghentian terhadap pengguna spektrum frekuensi radio apabila berpotensi mengganggu pengguna spektrum frekuensi radio lain.</li>
                        <li>Mengetahui secara teknis penggunaan spektrum frekuensi radio telah sesuai dengan ketentuan teknis dan peruntukan yang telah ditetapkan.</li>
                        <li>Memonitor implementasi penetapan alokasi spektrum frekuensi radio yang sesuai dengan alokasi spektrum frekuensi radio di Indonesia dan ketentuan internasional yang proporsional untuk setiap wilayah.</li>
                    </ol>

                    <div style="font-weight:700; margin:10pt 0 4pt 0;">1.3 Ruang Lingkup</div>
                    <p class="sfr-laporan-p" style="padding-left:10mm; text-indent:10mm;">
                        Pelaksanaan kegiatan pemantauan spektrum frekuensi radio dan alat perangkat telekomunikasi di <?= htmlspecialchars($loc) ?> tanggal <?= htmlspecialchars($ctx['date_range_dot']) ?> terdiri dari mengidentifikasi penggunaan frekuensi legal dan illegal guna melindungi pengguna frekuensi legal serta dalam rangka menertibkan dan pemanfaatan spektrum frekuensi radio yang efisien di <?= htmlspecialchars($loc) ?>.
                    </p>
                </div>
                <div class="sfr-page-footer">1</div>
            </div>

            <!-- HALAMAN 4 (2): 1.4 DASAR PELAKSANAAN -->
            <div id="sfrPg4" class="sfr-sheet sfr-sheet-a4 sfr-sheet-body">
                <div>
                    <div style="font-weight:700; margin:0 0 6pt 0;">1.4 Dasar Pelaksanaan</div>
                    <p class="sfr-laporan-p" style="padding-left:10mm;">Memperhatikan:</p>
                    <ol type="a" class="sfr-laporan-ol" style="padding-left:18mm;">
                        <li>Undang &ndash; Undang Nomor 36 Tahun 1999 tentang Telekomunikasi,</li>
                        <li>Undang &ndash; Undang Nomor 32 Tahun 2002 tentang Penyiaran,</li>
                        <li>Peraturan Pemerintah Nomor 52 Tahun 2000 tentang Penyelenggaraan Telekomunikasi,</li>
                        <li>Peraturan Pemerintah Nomor 53 Tahun 2003 tentang Penggunaan Spektrum Frekuensi Radio dan Orbit Satelit,</li>
                        <li>Undang-Undang Nomor 6 Tahun 2023 tentang Penetapan Peraturan Pemerintah Pengganti Undang-Undang Nomor 2 Tahun 2022 tentang Cipta Kerja menjadi Undang-Undang,</li>
                        <li>Peraturan Menteri Komunikasi dan Informatika Nomor 1 Tahun 2022 tentang Organisasi dan Tata Kerja Unit Pelaksana Teknis Bidang Monitor Spektrum Frekuensi Radio,</li>
                        <li>Peraturan Direktur Jenderal Sumber Daya dan Perangkat Pos dan Informatika Nomor 6 Tahun 2020 tentang Monitoring dan Penanganan Gangguan Spektrum Frekuensi Radio,</li>
                        <li>Nota Dinas Nomor: 224/DJID.6/PR.04.01/02/2026 perihal Penyampaian Perjanjian Kinerja (PK) UPT Bidang Monitoring dan Pengendalian Spektrum Frekuensi Radio, Perangkat Digital dan Kualitas Layanan Telekomunikasi Tahun <?= htmlspecialchars($ctx['year']) ?>.</li>
                        <li>
                            Surat Perintah Tugas Kepala Balai Monitor SFR dan Infradigi Kelas I Samarinda
                            <?php if (count($ctx['spt_numbers'] ?? []) > 1): ?>
                                (SPT Mingguan):
                                <strong><?= htmlspecialchars(implode('; ', $ctx['spt_numbers'])) ?></strong>.
                            <?php else: ?>
                                Nomor: <?= htmlspecialchars($ctx['spt_number']) ?> tanggal <?= htmlspecialchars($ctx['spt_date_id']) ?>.
                            <?php endif; ?>
                        </li>
                    </ol>
                </div>
                <div class="sfr-page-footer">2</div>
            </div>

            <!-- HALAMAN 5 (3): BAB II PELAKSANAAN KEGIATAN (2.1, 2.2, 2.3.a) -->
            <div id="sfrPg5" class="sfr-sheet sfr-sheet-a4 sfr-sheet-body">
                <div>
                    <div style="text-align:center; font-weight:700; font-size:12pt; margin-bottom:14pt;">
                        <div>BAB II</div>
                        <div>PELAKSANAAN KEGIATAN</div>
                    </div>

                    <p class="sfr-laporan-p" style="text-indent:10mm;">
                        Adapun pelaksanaan pemantauan frekuensi radio dan alat perangkat telekomunikasi di <?= htmlspecialchars($loc) ?> tanggal <?= htmlspecialchars($ctx['date_range_dot']) ?> adalah sebagai berikut:
                    </p>

                    <div style="font-weight:700; margin:10pt 0 4pt 0;">2.1 Tim Pelaksana Monitoring</div>
                    <p class="sfr-laporan-p" style="padding-left:10mm; text-indent:9.5mm;">
                        Pelaksanaan kegiatan dilaksanakan oleh tim pelaksana monitoring sebagai berikut:
                    </p>
                    <ol class="sfr-laporan-ol" style="padding-left:18mm;">
                        <?php foreach ($ctx['officers'] as $off): ?>
                            <li><?= htmlspecialchars($off) ?></li>
                        <?php endforeach; ?>
                    </ol>

                    <div style="font-weight:700; margin:10pt 0 4pt 0;">2.2 Peralatan</div>
                    <p class="sfr-laporan-p" style="padding-left:10mm; text-indent:8mm;">
                        Peralatan yang digunakan adalah perangkat monitoring bergerak/jinjing dengan rincian sebagai berikut:
                    </p>
                    <ol class="sfr-laporan-ol" style="padding-left:18mm;">
                        <?php foreach ($ctx['instruments'] as $inst): ?>
                            <li><?= htmlspecialchars($inst) ?></li>
                        <?php endforeach; ?>
                    </ol>

                    <div style="font-weight:700; margin:10pt 0 4pt 0;">2.3 Metode Monitoring</div>
                    <div style="padding-left:10mm;">
                        <div style="font-weight:700; margin-bottom:3pt;">a. Penentuan Lokasi Pemantauan</div>
                        <p class="sfr-laporan-p" style="padding-left:6mm;">Pemilihan lokasi pemantauan dilakukan dengan mempertimbangkan hal-hal sebagai berikut:</p>
                        <ol class="sfr-laporan-ol" style="padding-left:14mm;">
                            <li>Jauh dari obstacle, struktur, atau bangunan yang dapat menyebabkan refleksi.</li>
                            <li>Jauh dari transmisi radio yang kuat/besar.</li>
                            <li>Berada dalam area layanan dari sistem radio/stasiun radio yang di monitor.</li>
                            <li>Jauh dari sumber-sumber noise listrik dan noise-noise lain di luar noise dalam sistem perangkat monitoring.</li>
                        </ol>
                        <p class="sfr-laporan-p" style="padding-left:6mm;">Pemantauan di <?= htmlspecialchars($loc) ?> dilakukan di lokasi berikut:</p>
                        <?php if (!empty($ctx['transportable_sites'])): ?>
                            <ol class="sfr-laporan-ol" style="padding-left:14mm;">
                                <?php foreach ($ctx['transportable_sites'] as $ts):
                                    $tsDms = sfrDecimalToDms((float)$ts['lat'], true) . ' ' . sfrDecimalToDms((float)$ts['lng'], false);
                                    $isAktifTs = (($ts['status'] ?? 'aktif') === 'aktif');
                                ?>
                                    <li>
                                        <strong><?= htmlspecialchars($ts['city']) ?></strong> &mdash; <?= htmlspecialchars($ts['location']) ?>
                                        (Koordinat: <?= htmlspecialchars($tsDms) ?> / <?= number_format((float)$ts['lat'], 6) ?>, <?= number_format((float)$ts['lng'], 6) ?>)
                                        &bull; Status: <strong><?= $isAktifTs ? 'Aktif (Data Diambil)' : 'Kendala / Tidak Aktif' . (!empty($ts['issue_note']) ? ' (' . htmlspecialchars($ts['issue_note']) . ')' : '') ?></strong>.
                                    </li>
                                <?php endforeach; ?>
                            </ol>
                        <?php else: ?>
                            <p class="sfr-laporan-p" style="padding-left:14mm; font-weight:600;">
                                &bull; <?= htmlspecialchars($ctx['monitoring_point'] ?: $loc) ?>, Kalimantan Timur (Koordinat: <?= htmlspecialchars($ctx['coord_dms']) ?> / <?= number_format($ctx['lat'], 6) ?>, <?= number_format($ctx['lng'], 6) ?>).
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="sfr-page-footer">3</div>
            </div>

            <!-- HALAMAN 6 (4): 2.3 METODE MONITORING (b, c, d) -->
            <div id="sfrPg6" class="sfr-sheet sfr-sheet-a4 sfr-sheet-body">
                <div style="padding-left:10mm;">
                    <p class="sfr-laporan-p" style="padding-left:6mm;">
                        Pemantauan di lokasi dilakukan dengan 2 kali pengambilan data yaitu pada subservis 1-9 (87 &ndash; 880 MHz) dengan durasi 2 jam. Pengambilan data kedua pada subservis 10-15 (925 &ndash; 2400 MHz) dengan durasi 10 menit. Waktu pengukuran mempertimbangkan propagasi dan jam sibuk dari dinas yang dimonitor.
                    </p>

                    <div style="font-weight:700; margin:10pt 0 4pt 0;">b. Pengaturan parameter teknis perangkat monitoring</div>
                    <p class="sfr-laporan-p" style="padding-left:6mm;">
                        Penentuan nilai <em>step width</em> pada range frekuensi 87-880 MHz sebesar 6.25 kHz dan range frekuensi 925-2400 MHz sebesar 100 kHz.
                    </p>

                    <div style="font-weight:700; margin:10pt 0 4pt 0;">c. Perhitungan nilai threshold</div>
                    <p class="sfr-laporan-p" style="padding-left:6mm;">
                        Perhitungan nilai threshold menggunakan metode <em>calculated threshold (20%)</em> sesuai ITU-R SM 2256 <em>spectrum occupancy measurements and evaluation</em> dan ITU-R SM 1753 <em>methods for measurements of radio noise</em>. Pada metode ini, nilai threshold didapat dari 20% data dengan nilai level terendah lalu dirata-ratakan dan ditambahkan 3 hingga 5 dB. Perhitungan nilai threshold pada microsoft excel menggunakan formula <em>if average</em>.
                    </p>

                    <div style="font-weight:700; margin:10pt 0 4pt 0;">d. Perhitungan Frekuensi Band Occupancy (FBO)</div>
                    <p class="sfr-laporan-p" style="padding-left:6mm;">
                        Perhitungan nilai persentase pendudukan pita frekuensi (% FBO) pada microsoft excel dengan memilih seluruh cell pada table microsoft excel yang memuat data level. Nilai level yang berada di atas nilai threshold dianggap sebagai terduduki, sementara yang berada di bawah nilai threshold dianggap tidak terduduki. Jumlah pendudukan per kanal per satuan waktu kemudian akan dirata-ratakan dengan seluruh jumlah sampling yang ada. Nilai ini menunjukkan rata-rata tingkat pendudukan pada subservis yang dimaksud.
                    </p>
                </div>
                <div class="sfr-page-footer">4</div>
            </div>

            <?php if ($isTransPerSiteFbo): ?>
                <?php
                $curSheetId = 7;
                $curBodyPg  = 5;
                foreach ($activeFboSitesList as $sIdx => $siteFbo):
                    $siteLabel = (string)($siteFbo['city'] ?? 'Site Transportable');
                    $siteLoc   = (string)($siteFbo['location'] ?? $siteLabel);
                ?>
                <!-- HALAMAN <?= $curSheetId ?> (<?= $curBodyPg ?>): 2.4 TABEL FBO 15 SUBSERVIS — SITE <?= strtoupper($siteLabel) ?> -->
                <div id="sfrPg<?= $curSheetId ?>" class="sfr-sheet sfr-sheet-a4 sfr-sheet-body">
                    <div>
                        <?php if ($sIdx === 0): ?>
                            <div style="font-weight:700; margin-bottom:4pt;">2.4 Hasil Pelaksanaan dan Analisa</div>
                            <div style="padding-left:10mm; font-weight:700; margin-bottom:4pt;">a. Hasil Observasi Okupansi 15 Pita Frekuensi Per Site Transportable</div>
                            <p class="sfr-laporan-p" style="padding-left:10mm;">
                                Adapun hasil observasi dan monitoring dengan metode okupansi pada 15 subservis untuk masing-masing site Transportable yang aktif adalah sebagai berikut:
                            </p>
                        <?php endif; ?>

                        <div style="text-align:center; font-weight:700; font-size:11pt; margin:<?= $sIdx === 0 ? '6pt' : '2pt' ?> 0 2pt 0;">
                            Tabel Rekapitulasi Perhitungan FBO 15 Subservis &mdash; Site Transportable <?= htmlspecialchars($siteLabel) ?>
                        </div>
                        <div style="text-align:center; font-size:9pt; margin-bottom:6pt; color:#000000;">
                            Lokasi: <?= htmlspecialchars($siteLoc) ?>
                        </div>

                        <table class="sfr-fbo-tbl">
                            <thead>
                                <tr>
                                    <th rowspan="2" style="width:6%;">No</th>
                                    <th rowspan="2" style="width:31%;">Sub Service</th>
                                    <th colspan="2" style="width:22%;">Freq Span (MHz)</th>
                                    <th rowspan="2" style="width:13%;">Average Band Occ (%)</th>
                                    <th rowspan="2" style="width:13%;">Available BW (MHz)</th>
                                    <th rowspan="2" style="width:15%;">Occupied Spectrum (MHz)</th>
                                </tr>
                                <tr>
                                    <th style="width:11%;">Lower</th>
                                    <th style="width:11%;">Upper</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($siteFbo['fbo_rows'] as $fr): ?>
                                    <tr>
                                        <td style="text-align:center;"><?= (int)$fr['no'] ?></td>
                                        <td><?= htmlspecialchars($fr['name']) ?></td>
                                        <td style="text-align:center;"><?= (int)$fr['lower'] ?></td>
                                        <td style="text-align:center;"><?= (int)$fr['upper'] ?></td>
                                        <td style="text-align:center;"><?= number_format($fr['occ_pct'], 2, ',', '.') ?></td>
                                        <td style="text-align:center;"><?= number_format($fr['avail_bw'], 1, '.', '') ?></td>
                                        <td style="text-align:center;"><?= number_format($fr['occ_spectrum'], 3, ',', '.') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <tr style="font-weight:700; background:#F8FAFC;">
                                    <td colspan="5">Total Occupied Spectrum (MHz)</td>
                                    <td colspan="2" style="text-align:center;"><?= number_format($siteFbo['total_occ'], 3, ',', '.') ?></td>
                                </tr>
                                <tr style="font-weight:700; background:#F8FAFC;">
                                    <td colspan="5">Total Available Bandwidth (MHz)</td>
                                    <td colspan="2" style="text-align:center;"><?= number_format($siteFbo['total_bw'], 3, ',', '.') ?></td>
                                </tr>
                                <tr style="font-weight:700; background:#EFF6FF;">
                                    <td colspan="5">Average Spectrum Usage (%)</td>
                                    <td colspan="2" style="text-align:center;"><?= number_format($siteFbo['avg_pct'], 2, ',', '.') ?></td>
                                </tr>
                            </tbody>
                        </table>
                        <div style="font-family:Arial,sans-serif; font-size:8pt; margin-top:4pt; color:#000000;">
                            * Catatan: Average Band Occupancy (%) per pita diisi berdasarkan perhitungan FBO Site Transportable <?= htmlspecialchars($siteLabel) ?>
                        </div>
                    </div>
                    <div class="sfr-page-footer"><?= $curBodyPg ?></div>
                </div>
                <?php $curSheetId++; $curBodyPg++; ?>

                <!-- HALAMAN <?= $curSheetId ?> (<?= $curBodyPg ?>): GRAFIK FBO — SITE <?= strtoupper($siteLabel) ?> -->
                <div id="sfrPg<?= $curSheetId ?>" class="sfr-sheet sfr-sheet-a4 sfr-sheet-body">
                    <div>
                        <div style="text-align:center; font-weight:700; font-size:11.5pt; margin:6pt 0 10pt 0;">
                            Grafik Rekapitulasi Perhitungan FBO 15 Subservis &mdash; Site Transportable <?= htmlspecialchars($siteLabel) ?>
                        </div>
                        <?= sfrRenderFboSvgChart($siteFbo['fbo_rows']) ?>
                        <p class="sfr-laporan-p" style="margin-top:14pt; padding-left:6mm;">
                            Berdasarkan tabel dan grafik rekapitulasi perhitungan FBO pada <strong>Site Transportable <?= htmlspecialchars($siteLabel) ?></strong> di atas, total spektrum terduduki pada 15 subservis adalah sebesar <strong><?= number_format($siteFbo['total_occ'], 3, ',', '.') ?> MHz</strong> dari total bandwidth tersedia <strong><?= number_format($siteFbo['total_bw'], 0, ',', '.') ?> MHz</strong> (rata-rata okupansi <strong><?= number_format($siteFbo['avg_pct'], 2, ',', '.') ?>%</strong>), dengan okupansi tertinggi pada pita <strong><?= htmlspecialchars($siteFbo['max_band']) ?></strong> sebesar <strong><?= number_format($siteFbo['max_pct'], 2, ',', '.') ?>%</strong>.
                        </p>
                    </div>
                    <div class="sfr-page-footer"><?= $curBodyPg ?></div>
                </div>
                <?php $curSheetId++; $curBodyPg++; ?>
                <?php endforeach; ?>
            <?php else: ?>
            <!-- HALAMAN 7 (5): 2.4 HASIL PELAKSANAAN DAN ANALISA (TABEL FBO 15 SUBSERVIS) -->
            <div id="sfrPg7" class="sfr-sheet sfr-sheet-a4 sfr-sheet-body">
                <div>
                    <div style="font-weight:700; margin-bottom:4pt;">2.4 Hasil Pelaksanaan dan Analisa</div>
                    <div style="padding-left:10mm; font-weight:700; margin-bottom:4pt;">a. Hasil Observasi Okupansi 15 Pita Frekuensi</div>
                    <p class="sfr-laporan-p" style="padding-left:10mm;">
                        Adapun hasil observasi dan monitoring dengan metode okupansi pada 15 subservis adalah sebagai berikut:
                    </p>

                    <div style="text-align:center; font-weight:700; font-size:11pt; margin:8pt 0 6pt 0;">
                        Tabel Rekapitulasi Perhitungan FBO untuk semua subservis
                    </div>

                    <!-- Tabel FBO 7 kolom persis lebar template DOCX -->
                    <table class="sfr-fbo-tbl">
                        <thead>
                            <tr>
                                <th rowspan="2" style="width:6%;">No</th>
                                <th rowspan="2" style="width:31%;">Sub Service</th>
                                <th colspan="2" style="width:22%;">Freq Span (MHz)</th>
                                <th rowspan="2" style="width:13%;">Average Band Occ (%)</th>
                                <th rowspan="2" style="width:13%;">Available BW (MHz)</th>
                                <th rowspan="2" style="width:15%;">Occupied Spectrum (MHz)</th>
                            </tr>
                            <tr>
                                <th style="width:11%;">Lower</th>
                                <th style="width:11%;">Upper</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($ctx['fbo_rows'] as $fr): ?>
                                <tr>
                                    <td style="text-align:center;"><?= (int)$fr['no'] ?></td>
                                    <td><?= htmlspecialchars($fr['name']) ?></td>
                                    <td style="text-align:center;"><?= (int)$fr['lower'] ?></td>
                                    <td style="text-align:center;"><?= (int)$fr['upper'] ?></td>
                                    <td style="text-align:center;"><?= number_format($fr['occ_pct'], 2, ',', '.') ?></td>
                                    <td style="text-align:center;"><?= number_format($fr['avail_bw'], 1, '.', '') ?></td>
                                    <td style="text-align:center;"><?= number_format($fr['occ_spectrum'], 3, ',', '.') ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <tr style="font-weight:700; background:#F8FAFC;">
                                <td colspan="5">Total Occupied Spectrum (MHz)</td>
                                <td colspan="2" style="text-align:center;"><?= number_format($ctx['fbo_total_occ'], 3, ',', '.') ?></td>
                            </tr>
                            <tr style="font-weight:700; background:#F8FAFC;">
                                <td colspan="5">Total Available Bandwidth (MHz)</td>
                                <td colspan="2" style="text-align:center;"><?= number_format($ctx['fbo_total_bw'], 3, ',', '.') ?></td>
                            </tr>
                            <tr style="font-weight:700; background:#EFF6FF;">
                                <td colspan="5">Average Spectrum Usage (%)</td>
                                <td colspan="2" style="text-align:center;"><?= number_format($ctx['fbo_avg_pct'], 2, ',', '.') ?></td>
                            </tr>
                        </tbody>
                    </table>
                    <div style="font-family:Arial,sans-serif; font-size:8pt; margin-top:4pt; color:#000000;">
                        * Catatan: Average Band Occupancy (%) per pita diisi berdasarkan perhitungan FBO per pita
                    </div>
                </div>
                <div class="sfr-page-footer">5</div>
            </div>

            <!-- HALAMAN 8 (6): GRAFIK REKAPITULASI PERHITUNGAN FBO -->
            <div id="sfrPg8" class="sfr-sheet sfr-sheet-a4 sfr-sheet-body">
                <div>
                    <div style="text-align:center; font-weight:700; font-size:11.5pt; margin:6pt 0 10pt 0;">
                        Grafik Rekapitulasi Perhitungan FBO untuk semua subservis
                    </div>
                    <?= sfrRenderFboSvgChart($ctx['fbo_rows']) ?>
                    <p class="sfr-laporan-p" style="margin-top:14pt; padding-left:6mm;">
                        Berdasarkan tabel dan grafik rekapitulasi perhitungan FBO di atas, total spektrum terduduki pada 15 subservis adalah sebesar <strong><?= number_format($ctx['fbo_total_occ'], 3, ',', '.') ?> MHz</strong> dari total bandwidth tersedia <strong><?= number_format($ctx['fbo_total_bw'], 0, ',', '.') ?> MHz</strong> (rata-rata okupansi <strong><?= number_format($ctx['fbo_avg_pct'], 2, ',', '.') ?>%</strong>), dengan okupansi tertinggi pada pita <strong><?= htmlspecialchars($ctx['fbo_max_band']) ?></strong> sebesar <strong><?= number_format($ctx['fbo_max_pct'], 2, ',', '.') ?>%</strong>.
                    </p>
                </div>
                <div class="sfr-page-footer">6</div>
            </div>
            <?php endif; ?>

            <!-- HALAMAN BAB III PENUTUP & TTD PETUGAS -->
            <div id="sfrPg<?= $isTransPerSiteFbo ? $curSheetId : 9 ?>" class="sfr-sheet sfr-sheet-a4 sfr-sheet-body">
                <div>
                    <div style="text-align:center; font-weight:700; font-size:12pt; margin-bottom:14pt;">
                        <div>BAB III</div>
                        <div>PENUTUP</div>
                    </div>

                    <div style="font-weight:700; margin-bottom:4pt;">3.1 Kesimpulan</div>
                    <p class="sfr-laporan-p" style="padding-left:10mm; text-indent:8mm;">
                        Dari hasil pemantauan spektrum frekuensi radio di <?= htmlspecialchars($loc) ?> tanggal <?= htmlspecialchars($ctx['date_range_dot']) ?> dapat disimpulkan sebagai berikut:
                    </p>
                    <ol class="sfr-laporan-ol" style="padding-left:18mm;">
                        <?php if ($isTransPerSiteFbo): ?>
                            <?php foreach ($activeFboSitesList as $siteFbo): ?>
                                <li>Pendudukan pita frekuensi/<em>frequency band occupancy (FBO)</em> pada <strong>Site Transportable <?= htmlspecialchars($siteFbo['city']) ?></strong> yaitu sebesar <?= number_format($siteFbo['total_occ'], 3, '.', '') ?> MHz dari total bandwidth <?= number_format($siteFbo['total_bw'], 0, '.', '') ?> MHz (rata-rata <?= number_format($siteFbo['avg_pct'], 2, '.', '') ?>%), dengan okupansi terbesar pada subservis <?= htmlspecialchars($siteFbo['max_band']) ?> sebesar <?= number_format($siteFbo['max_pct'], 2, '.', '') ?>%.</li>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <li>Pendudukan pita frekuensi/<em>frequency band occupancy (FBO)</em> pada 15 subservis yaitu sebesar <?= number_format($ctx['fbo_total_occ'], 3, '.', '') ?> MHz dari total bandwidth yang tersedia sebesar <?= number_format($ctx['fbo_total_bw'], 0, '.', '') ?> MHz atau sebesar <?= number_format($ctx['fbo_avg_pct'], 2, '.', '') ?>%. <?= $ctx['fbo_avg_pct'] < 50 ? 'Hal ini dapat dinyatakan bahwa penggunaan SFR belum optimal.' : 'Hal ini menunjukkan tingkat pemanfaatan SFR sudah cukup optimal.' ?></li>
                            <li>Persentase pendudukan pita frekuensi terbesar adalah subservis <?= htmlspecialchars($ctx['fbo_max_band']) ?> sebesar <?= number_format($ctx['fbo_max_pct'], 2, '.', '') ?>%.</li>
                        <?php endif; ?>
                        <li>Telah dilakukan monitoring spektrum frekuensi radio dengan jumlah termonitor penggunaan frekuensi radio sebanyak <?= number_format($ctx['freq_monitored']) ?> frekuensi termonitor dengan <?= number_format($ctx['freq_identified']) ?> teridentifikasi sehingga tingkat identifikasi terhadap frekuensi termonitor sebesar <?= $ctx['ident_pct'] ?> % dan data target termonitor sebesar <?= number_format($ctx['target_mon_cnt']) ?> atau <?= $ctx['target_mon_pct'] ?>%.</li>
                        <?php
                        $kendalaSites = array_values(array_filter($ctx['transportable_sites'] ?? [], fn($ts) => ($ts['status'] ?? 'aktif') !== 'aktif'));
                        if (!empty($kendalaSites)):
                            $kDesc = array_map(fn($ts) => $ts['city'] . (!empty($ts['issue_note']) ? ' (' . $ts['issue_note'] . ')' : ''), $kendalaSites);
                        ?>
                            <li>Pada periode ini terdapat kendala teknis pada site Transportable <?= htmlspecialchars(implode(', ', $kDesc)) ?>, sehingga pengambilan data monitoring hanya dilaksanakan pada site Transportable yang aktif.</li>
                        <?php endif; ?>
                        <?php if (!empty($ctx['analysis_notes'])): ?>
                            <li><?= nl2br(htmlspecialchars($ctx['analysis_notes'])) ?></li>
                        <?php endif; ?>
                    </ol>

                    <div style="font-weight:700; margin:12pt 0 4pt 0;">3.2 Penutup</div>
                    <p class="sfr-laporan-p" style="padding-left:10mm; text-indent:8mm;">
                        Laporan ini merupakan hasil dari kegiatan Pemantauan Spektrum Frekuensi Radio dan Alat Telekomunikasi dan/atau Perangkat Telekomunikasi Radio tanggal <?= htmlspecialchars($ctx['date_range_dot']) ?> dan juga merupakan laporan pertanggungjawaban kegiatan ini.
                    </p>

                    <!-- Blok Tanda Tangan Petugas Pelaksana (persis 2 kolom 7.13cm | 10.13cm) -->
                    <div style="display:flex; justify-content:flex-end; margin-top:26pt;">
                        <div style="width: 101.3mm; font-family: Arial, Helvetica, sans-serif; font-size: 12pt; line-height: 1.55;">
                            <div>Samarinda, <?= htmlspecialchars($ctx['nota_date_id']) ?></div>
                            <div style="margin-bottom: 10pt;">Petugas Pelaksana Kegiatan</div>
                            <table style="width:100%; border-collapse:collapse; font-size:12pt;">
                                <?php foreach ($ctx['officers'] as $oi => $oName): ?>
                                    <tr>
                                        <td style="width:22px; padding:5pt 0; vertical-align:bottom;"><?= ($oi + 1) ?>.</td>
                                        <td style="padding:5pt 0; vertical-align:bottom;"><?= htmlspecialchars($oName) ?></td>
                                        <td style="width:32%; padding:5pt 0; border-bottom:1px dotted #94A3B8; text-align:right; color:#64748B; font-size:9pt;">( ............ )</td>
                                    </tr>
                                <?php endforeach; ?>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="sfr-page-footer"><?= $bab3PageNum ?></div>
            </div>

            <!-- HALAMAN LAMPIRAN -->
            <div id="sfrPg<?= $isTransPerSiteFbo ? ($curSheetId + 1) : 10 ?>" class="sfr-sheet sfr-sheet-a4 sfr-sheet-body">
                <div>
                    <div style="text-align:center; font-weight:700; font-size:12pt; margin-bottom:16pt;">LAMPIRAN</div>
                    <ol class="sfr-laporan-ol" style="padding-left:14mm;">
                        <li>Surat Perintah Tugas Kepala Balai Monitor Spektrum Frekuensi Radio dan Infrastruktur Digital Kelas I Samarinda Nomor: <?= htmlspecialchars($ctx['spt_number']) ?> tanggal <?= htmlspecialchars($ctx['spt_date_id']) ?>.</li>
                        <li>Lampiran Hasil Monitoring Spektrum Frekuensi Radio (Rincian Hasil Monitoring Per Frekuensi ROL &amp; Rekapitulasi Kepatuhan 15 Pita).</li>
                        <?php if (!empty($ctx['doc_photos'])): ?>
                            <li>Dokumentasi Pelaksanaan Kegiatan Pemantauan Spektrum Frekuensi Radio di <?= htmlspecialchars($loc) ?>.</li>
                        <?php endif; ?>
                    </ol>
                    <?php
                    $validPhotos = [];
                    foreach (($ctx['doc_photos'] ?? []) as $pPath) {
                        $extP = strtolower(pathinfo($pPath, PATHINFO_EXTENSION));
                        if (in_array($extP, ['jpg', 'jpeg', 'png'], true) && file_exists(__DIR__ . '/../' . $pPath)) {
                            $validPhotos[] = $pPath;
                        }
                    }
                    if (!empty($validPhotos)):
                    ?>
                        <div style="margin-top:16pt; display:grid; grid-template-columns: repeat(<?= min(2, count($validPhotos)) ?>, 1fr); gap:10px;">
                            <?php foreach (array_slice($validPhotos, 0, 2) as $pi => $pPath): ?>
                                <div style="border:1px solid #CBD5E1; padding:6px; text-align:center;">
                                    <img src="<?= htmlspecialchars($pPath) ?>" alt="Dokumentasi <?= ($pi + 1) ?>" style="max-width:100%; max-height:78mm; object-fit:contain;">
                                    <div style="font-size:9pt; margin-top:4px; color:#334155;">Dokumentasi Pelaksanaan <?= ($pi + 1) ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="sfr-page-footer"><?= $lampPageNum ?></div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

/**
 * Blok Tanda Tangan Lampiran (Kiri: Mengetahui Katim, Kanan: Daftar Petugas Pelaksana Kegiatan)
 */
if (!function_exists('renderSfrLampiranSignatureBlock')) {
    function renderSfrLampiranSignatureBlock(array $ctx): string {
        $lampOfficers = $ctx['officers'] ?? [];
        $useTwoColsOff = count($lampOfficers) > 5;
        ob_start();
        ?>
        <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:18px; margin-top:10pt; page-break-inside:avoid; break-inside:avoid;">
            <!-- Kiri: Mengetahui Ketua Tim Kerja -->
            <div style="text-align:left; font-size:10pt; line-height:1.35; min-width:78mm; padding-left:4mm;">
                <div>Mengetahui,</div>
                <div>Ketua Tim Kerja Monitoring &amp; Penertiban SFR/APT</div>
                <div style="height:72px;"></div>
                <div style="font-weight:700;"><?= htmlspecialchars($ctx['katim_name']) ?></div>
            </div>

            <!-- Kanan: Tanda Tangan Setiap Anggota Pelaksana -->
            <div style="text-align:left; font-size:9.5pt; line-height:1.35; flex:1; max-width:<?= $useTwoColsOff ? '155mm' : '110mm' ?>; padding-right:4mm;">
                <div>Samarinda, <?= htmlspecialchars($ctx['nota_date_id']) ?></div>
                <div style="font-weight:700; margin-bottom:5pt;">Petugas Pelaksana Kegiatan</div>
                <?php if ($useTwoColsOff):
                    $half = (int)ceil(count($lampOfficers) / 2);
                    $colA = array_slice($lampOfficers, 0, $half, true);
                    $colB = array_slice($lampOfficers, $half, null, true);
                ?>
                    <div style="display:flex; gap:12px;">
                        <?php foreach ([$colA, $colB] as $colList): ?>
                            <table style="width:50%; border-collapse:collapse; font-size:9pt;">
                                <?php foreach ($colList as $oi => $oName): ?>
                                    <tr>
                                        <td style="width:18px; padding:4pt 2px 2pt 0; vertical-align:bottom;"><?= ($oi + 1) ?>.</td>
                                        <td style="padding:4pt 4px 2pt 0; vertical-align:bottom;"><?= htmlspecialchars($oName) ?></td>
                                        <td style="width:58px; padding:4pt 0 2pt 0; border-bottom:1px dotted #94A3B8; text-align:right; color:#64748B; font-size:8pt; white-space:nowrap;">( ......... )</td>
                                    </tr>
                                <?php endforeach; ?>
                            </table>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <table style="width:100%; border-collapse:collapse; font-size:9.5pt;">
                        <?php foreach ($lampOfficers as $oi => $oName): ?>
                            <tr>
                                <td style="width:20px; padding:5pt 2px 2pt 0; vertical-align:bottom;"><?= ($oi + 1) ?>.</td>
                                <td style="padding:5pt 6px 2pt 0; vertical-align:bottom;"><?= htmlspecialchars($oName) ?></td>
                                <td style="width:32%; padding:5pt 0 2pt 0; border-bottom:1px dotted #94A3B8; text-align:right; color:#64748B; font-size:8.5pt; white-space:nowrap;">( ............ )</td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                <?php endif; ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

/**
 * 4. LAMPIRAN HASIL REKAP MONITORING 15 PITA (Persis 5. LAMPIRAN ROL FIX.xlsx — A4 Landscape)
 * Lembar 1 (Sheet 1): TABEL RINCIAN HASIL MONITORING PER FREKUENSI DARI ROL (24 KOLOM, A4 Landscape)
 * Lembar 2 (Sheet 2): TABEL REKAP KEPATUHAN / LEGALITAS 15 PITA + Mengetahui Katim (A4 Landscape)
 */
if (!function_exists('renderSfrLampiran15PitaHtml')) {
    function renderSfrLampiran15PitaHtml(array $ctx, bool $isPrint = false): string {
        $rekap = $ctx['rekap_by_band'] ?? [];
        $grand = $ctx['rekap_grand'] ?? ['berizin'=>0,'clear'=>0,'internasional'=>0,'belum_diketahui'=>0,'off_air'=>0,'total'=>0];
        $rolRows = $ctx['rol_rows'] ?? [];
        $totalRol = count($rolRows);
        $displayRows = $rolRows;
        $patuhCnt = (int)$grand['berizin'] + (int)$grand['clear'] + (int)$grand['internasional'];
        $patuhPct = $grand['total'] > 0 ? round(($patuhCnt / $grand['total']) * 100, 1) : 0.0;

        ob_start();
        echo sfrOfficialCommonCss();
        ?>
        <div class="<?= $isPrint ? '' : 'sfr-sheet-wrap' ?>">
            <!-- TABEL 1 (LEMBAR 1): RINCIAN HASIL MONITORING PER FREKUENSI DARI ROL — 24 KOLOM (A4 LANDSCAPE) -->
            <div id="sfrLampRol" class="sfr-sheet sfr-sheet-landscape sfr-sheet-rekap">
                <div style="text-align:right; font-size:8.5pt; color:#334155; margin-bottom:4px;">
                    Total Termonitor: <strong><?= number_format($totalRol) ?></strong> frekuensi
                </div>
                <div style="text-align:center; font-weight:700; font-size:12pt; text-transform:uppercase;">
                    LAMPIRAN HASIL MONITORING SPEKTRUM FREKUENSI RADIO
                </div>
                <div style="text-align:center; font-weight:700; font-size:11pt; margin-bottom:7pt; text-transform:uppercase;">
                    DI <?= htmlspecialchars($ctx['location_upper']) ?> TANGGAL <?= htmlspecialchars($ctx['date_range_slash']) ?>
                </div>

                <?php if (empty($rolRows)): ?>
                    <div style="padding:22px; text-align:center; border:1px dashed #94A3B8; color:#475569; font-size:10pt; border-radius:6px;">
                        Belum ada data rincian hasil monitoring per frekuensi (ROL) untuk <strong><?= htmlspecialchars($ctx['location']) ?></strong> TA <?= htmlspecialchars($ctx['year']) ?> di tabel <code>sfr_newrol_records</code>.
                    </div>
                <?php else: ?>
                    <div class="<?= $isPrint ? '' : 'sfr-rol-scrollbox' ?>">
                        <table class="sfr-rol-tbl <?= $isPrint ? 'sfr-rol-print-fit' : '' ?>">
                            <colgroup>
                                <col style="width:2.0%;">
                                <col style="width:5.5%;">
                                <col style="width:3.5%;">
                                <col style="width:4.2%;">
                                <col style="width:3.4%;">
                                <col style="width:2.4%;">
                                <col style="width:8.5%;">
                                <col style="width:4.0%;">
                                <col style="width:5.0%;">
                                <col style="width:3.5%;">
                                <col style="width:2.6%;">
                                <col style="width:2.6%;">
                                <col style="width:2.2%;">
                                <col style="width:2.8%;">
                                <col style="width:8.8%;">
                                <col style="width:4.2%;">
                                <col style="width:4.0%;">
                                <col style="width:4.5%;">
                                <col style="width:4.5%;">
                                <col style="width:4.3%;">
                                <col style="width:4.3%;">
                                <col style="width:4.0%;">
                                <col style="width:4.2%;">
                                <col style="width:5.0%;">
                            </colgroup>
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>UPT</th>
                                    <th>Jenis Stasiun Monitor</th>
                                    <th>Tanggal</th>
                                    <th>Waktu</th>
                                    <th>Band</th>
                                    <th>Pita Frekuensi</th>
                                    <th>Frekuensi</th>
                                    <th>Dinas</th>
                                    <th>Sub Service</th>
                                    <th>Kelas Emisi</th>
                                    <th>Kelas Stasiun</th>
                                    <th>Azimuth</th>
                                    <th>Level</th>
                                    <th>Identifikasi</th>
                                    <th>Legalitas</th>
                                    <th>Keterangan</th>
                                    <th>Provinsi</th>
                                    <th>Kab/Kota</th>
                                    <th>Kecamatan</th>
                                    <th>Kel/Desa</th>
                                    <th>Lat</th>
                                    <th>Long</th>
                                    <th>No SPT</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($displayRows as $ri => $rr):
                                    $legUp = strtoupper(trim((string)($rr['legality'] ?? '')));
                                    $legColor = '#1E293B';
                                    if ($legUp === 'BERIZIN') $legColor = '#15803D';
                                    elseif ($legUp === 'CLEAR') $legColor = '#0369A1';
                                    elseif (strpos($legUp, 'BELUM') !== false || strpos($legUp, 'ILEGAL') !== false) $legColor = '#B91C1C';
                                    elseif (strpos($legUp, 'OFF') !== false) $legColor = '#64748B';
                                ?>
                                    <tr>
                                        <td style="text-align:center;"><?= ($ri + 1) ?></td>
                                        <td><?= htmlspecialchars($rr['upt'] ?: 'Balai Monitor Kelas I Samarinda') ?></td>
                                        <td style="text-align:center;"><?= htmlspecialchars($rr['station_type'] ?: 'Jinjing') ?></td>
                                        <td class="sfr-rol-nowrap" style="text-align:center;"><?= htmlspecialchars($rr['obs_date'] ?? '') ?></td>
                                        <td class="sfr-rol-nowrap" style="text-align:center;"><?= htmlspecialchars($rr['obs_time'] ?? '') ?></td>
                                        <td style="text-align:center;"><?= htmlspecialchars($rr['band'] ?? '') ?></td>
                                        <td class="sfr-rol-col-wide"><?= htmlspecialchars($rr['freq_band'] ?? '') ?></td>
                                        <td class="sfr-rol-nowrap" style="text-align:right; font-family:monospace;"><?= htmlspecialchars($rr['frequency'] ?? '') ?></td>
                                        <td><?= htmlspecialchars($rr['service'] ?? '') ?></td>
                                        <td style="text-align:center;"><?= htmlspecialchars($rr['sub_service'] ?? '') ?></td>
                                        <td style="text-align:center;"><?= htmlspecialchars($rr['emission_class'] ?? '') ?></td>
                                        <td style="text-align:center;"><?= htmlspecialchars($rr['station_class'] ?? '') ?></td>
                                        <td style="text-align:center;"><?= htmlspecialchars($rr['azimuth'] ?? '') ?></td>
                                        <td class="sfr-rol-nowrap" style="text-align:right;"><?= htmlspecialchars($rr['level_db'] ?? '') ?></td>
                                        <td class="sfr-rol-col-wide"><?= htmlspecialchars($rr['identification'] ?? '') ?></td>
                                        <td class="sfr-rol-nowrap" style="text-align:center; font-weight:700; color:<?= $legColor ?>;"><?= htmlspecialchars($rr['legality'] ?? '') ?></td>
                                        <td><?= htmlspecialchars($rr['notes'] ?? '') ?></td>
                                        <td class="sfr-rol-nowrap"><?= htmlspecialchars($rr['province'] ?: 'KALIMANTAN TIMUR') ?></td>
                                        <td class="sfr-rol-nowrap"><?= htmlspecialchars($rr['city'] ?: $ctx['city_norm']) ?></td>
                                        <td class="sfr-rol-nowrap"><?= htmlspecialchars($rr['district'] ?? '') ?></td>
                                        <td class="sfr-rol-nowrap"><?= htmlspecialchars($rr['village'] ?? '') ?></td>
                                        <td class="sfr-rol-nowrap" style="font-family:monospace;"><?= htmlspecialchars($rr['latitude'] ?? '') ?></td>
                                        <td class="sfr-rol-nowrap" style="font-family:monospace;"><?= htmlspecialchars($rr['longitude'] ?? '') ?></td>
                                        <td class="sfr-rol-nowrap"><?= htmlspecialchars($rr['spt_number'] ?: $ctx['spt_number']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

                <?= renderSfrLampiranSignatureBlock($ctx) ?>
            </div>

            <!-- TABEL 2 (LEMBAR 2): REKAP KEPATUHAN & LEGALITAS HASIL MONITORING 15 PITA (A4 LANDSCAPE) -->
            <div id="sfrLampKepatuhan" class="sfr-sheet sfr-sheet-landscape sfr-sheet-rekap" style="padding: 5mm 8mm 6mm 8mm;">
                <div style="text-align:right; font-size:8pt; color:#334155; margin-bottom:2px;">
                    Total Termonitor: <strong><?= number_format((int)$grand['total']) ?></strong> frekuensi &nbsp;|&nbsp; Teridentifikasi / Patuh: <strong><?= number_format($patuhPct, 1, ',', '.') ?>%</strong> (<?= number_format($patuhCnt) ?> / <?= number_format((int)$grand['total']) ?>)
                </div>
                <div style="text-align:center; font-weight:700; font-size:11.5pt; margin-bottom:1pt; text-transform:uppercase;">
                    REKAPITULASI KEPATUHAN &amp; LEGALITAS HASIL MONITORING DI <?= htmlspecialchars($ctx['location_upper']) ?>
                </div>
                <div style="text-align:center; font-size:9pt; color:#334155; margin-bottom:5pt;">
                    15 Pita Frekuensi Radio &bull; Tanggal <?= htmlspecialchars($ctx['date_range_dot']) ?>
                </div>

                <table class="sfr-rekap-tbl">
                    <thead>
                        <tr>
                            <th style="width:44%; text-align:left;">PITA FREKUENSI RADIO</th>
                            <th style="width:9%;">BERIZIN</th>
                            <th style="width:8%;">CLEAR</th>
                            <th style="width:12%;">INTERNASIONAL</th>
                            <th style="width:12%;">BELUM DIKETAHUI</th>
                            <th style="width:6.5%;">OFF AIR</th>
                            <th style="width:8.5%;">Grand Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rekap as $rb): ?>
                            <tr>
                                <td><?= htmlspecialchars($rb['label']) ?></td>
                                <td style="text-align:center;"><?= (int)$rb['berizin'] ?></td>
                                <td style="text-align:center;"><?= (int)$rb['clear'] ?></td>
                                <td style="text-align:center;"><?= (int)$rb['internasional'] ?></td>
                                <td style="text-align:center;"><?= (int)$rb['belum_diketahui'] ?></td>
                                <td style="text-align:center;"><?= (int)$rb['off_air'] ?></td>
                                <td style="text-align:center; font-weight:700;"><?= (int)$rb['total'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr style="font-weight:700; background:#D9E1F2;">
                            <td>Grand Total</td>
                            <td style="text-align:center;"><?= (int)$grand['berizin'] ?></td>
                            <td style="text-align:center;"><?= (int)$grand['clear'] ?></td>
                            <td style="text-align:center;"><?= (int)$grand['internasional'] ?></td>
                            <td style="text-align:center;"><?= (int)$grand['belum_diketahui'] ?></td>
                            <td style="text-align:center;"><?= (int)$grand['off_air'] ?></td>
                            <td style="text-align:center;"><?= (int)$grand['total'] ?></td>
                        </tr>
                    </tbody>
                </table>

                <div style="margin-top:5pt; font-size:8.5pt; color:#1E293B;">
                    <strong>Ringkasan Kepatuhan:</strong>
                    Total Termonitor: <strong><?= number_format((int)$grand['total']) ?></strong> &nbsp;&bull;&nbsp;
                    Berizin / Clear / Internasional: <strong><?= number_format($patuhCnt) ?></strong> (<strong><?= number_format($patuhPct, 1, ',', '.') ?>%</strong>) &nbsp;&bull;&nbsp;
                    Belum Diketahui: <strong><?= number_format((int)$grand['belum_diketahui']) ?></strong> &nbsp;&bull;&nbsp;
                    Off Air: <strong><?= number_format((int)$grand['off_air']) ?></strong>
                </div>

                <?= renderSfrLampiranSignatureBlock($ctx) ?>
            </div>

            <!-- LEMBAR 3: LAMPIRAN DOKUMENTASI PELAKSANAAN KEGIATAN (A4 PORTRAIT) -->
            <?= renderSfrLampiranDokumentasiHtml($ctx, $isPrint, true) ?>
        </div>
        <?php
        return ob_get_clean();
    }
}

/**
 * LAMPIRAN DOKUMENTASI PELAKSANAAN KEGIATAN (A4 Portrait — bagian dari 4. Lampiran)
 */
if (!function_exists('renderSfrLampiranDokumentasiHtml')) {
    function renderSfrLampiranDokumentasiHtml(array $ctx, bool $isPrint = false, bool $innerOnly = false): string {
        $validPhotos = [];
        foreach (($ctx['doc_photos'] ?? []) as $pPath) {
            $ext = strtolower(pathinfo($pPath, PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png'], true) && file_exists(__DIR__ . '/../' . $pPath)) {
                $validPhotos[] = $pPath;
            }
        }
        $loc = $ctx['location'] ?? '';
        $locUp = $ctx['location_upper'] ?? strtoupper($loc);
        $pt = $ctx['monitoring_point'] ?: $loc;

        ob_start();
        if (!$innerOnly) {
            echo sfrOfficialCommonCss();
            echo '<div class="' . ($isPrint ? '' : 'sfr-sheet-wrap') . '">';
        }
        ?>
            <div id="sfrLampDokumentasi" class="sfr-sheet sfr-sheet-a4 sfr-sheet-body">
                <div>
                    <div style="text-align:center; font-weight:700; font-size:12pt; text-transform:uppercase; line-height:1.3; margin-bottom:10pt;">
                        <div>LAMPIRAN DOKUMENTASI PELAKSANAAN KEGIATAN</div>
                        <div>PEMANTAUAN SPEKTRUM FREKUENSI RADIO DAN APT</div>
                        <div>DI <?= htmlspecialchars($locUp) ?> TANGGAL <?= htmlspecialchars($ctx['date_range_slash']) ?></div>
                    </div>

                    <table style="width:100%; border-collapse:collapse; font-size:10pt; margin-bottom:12pt;">
                        <tr>
                            <td style="width:24%; padding:3px 6px; border:0.5pt solid #000; background:#F8FAFC; font-weight:700;">Nomor SPT</td>
                            <td style="padding:3px 6px; border:0.5pt solid #000;"><?= htmlspecialchars($ctx['spt_number']) ?> (Tanggal <?= htmlspecialchars($ctx['spt_date_id']) ?>)</td>
                        </tr>
                        <tr>
                            <td style="padding:3px 6px; border:0.5pt solid #000; background:#F8FAFC; font-weight:700;">Lokasi Pemantauan</td>
                            <td style="padding:3px 6px; border:0.5pt solid #000;"><?= htmlspecialchars($pt) ?>, Kalimantan Timur</td>
                        </tr>
                        <tr>
                            <td style="padding:3px 6px; border:0.5pt solid #000; background:#F8FAFC; font-weight:700;">Koordinat Titik Ukur</td>
                            <td style="padding:3px 6px; border:0.5pt solid #000;"><?= htmlspecialchars($ctx['coord_dms']) ?> (<?= number_format((float)$ctx['lat'], 6) ?>, <?= number_format((float)$ctx['lng'], 6) ?>)</td>
                        </tr>
                    </table>

                    <?php if (!empty($validPhotos)): ?>
                        <div style="display:grid; grid-template-columns: 1fr; gap:12pt;">
                            <?php foreach (array_slice($validPhotos, 0, 2) as $pi => $pPath):
                                $caption = ($pi === 0)
                                    ? 'Dokumentasi 1: Pelaksanaan Monitoring &amp; Perangkat Ukur di ' . htmlspecialchars($pt)
                                    : 'Dokumentasi 2: Antena / Tampilan Spectrum / Lokasi Pemantauan di ' . htmlspecialchars($pt);
                            ?>
                                <div style="border:0.75pt solid #000000; padding:8px; text-align:center;">
                                    <img src="<?= htmlspecialchars($pPath) ?>" alt="Dokumentasi <?= ($pi + 1) ?>" style="max-width:100%; max-height:90mm; object-fit:contain; display:block; margin:0 auto;">
                                    <div style="font-size:9.5pt; margin-top:6px; font-weight:600; color:#000000;"><?= $caption ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div style="display:grid; grid-template-columns: 1fr; gap:12pt;">
                            <div style="border:1pt dashed #64748B; padding:26mm 10mm; text-align:center; color:#475569; font-size:10pt;">
                                <div style="font-weight:700; margin-bottom:4px;">Foto Dokumentasi 1 (Tim Pelaksana / Perangkat Ukur)</div>
                                <div>Belum ada foto dokumentasi yang diunggah pada poin G formulir Monitoring SFR.</div>
                            </div>
                            <div style="border:1pt dashed #64748B; padding:26mm 10mm; text-align:center; color:#475569; font-size:10pt;">
                                <div style="font-weight:700; margin-bottom:4px;">Foto Dokumentasi 2 (Antena / Layar Spectrum / Lokasi)</div>
                                <div>Unggah file foto (.jpg / .png) pada poin G agar tampil otomatis di halaman ini.</div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="sfr-page-footer">Lampiran Dokumentasi</div>
            </div>
        <?php if (!$innerOnly): ?></div><?php endif; ?>
        <?php
        return ob_get_clean();
    }
}

/**
 * 5. SURAT PERINTAH TUGAS / SPT (A4 Portrait — Menampilkan Persis 1 atau Multi File SPT Mingguan yang Diunggah)
 */
if (!function_exists('renderSfrLampiranSptHtml')) {
    function renderSfrLampiranSptHtml(array $ctx, bool $isPrint = false): string {
        $validScans = [];
        foreach (($ctx['spt_scans'] ?? []) as $sc) {
            $p = trim((string)($sc['path'] ?? ''));
            if ($p !== '' && file_exists(__DIR__ . '/../' . $p)) {
                $validScans[] = [
                    'path'       => $p,
                    'ext'        => strtolower(pathinfo($p, PATHINFO_EXTENSION)),
                    'name'       => trim((string)($sc['name'] ?? basename($p))),
                    'spt_number' => trim((string)($sc['spt_number'] ?? '')),
                ];
            }
        }
        if (empty($validScans) && !empty($ctx['spt_drive_links']) && function_exists('monRenderScheduleSptPreviewHtml')) {
            return monRenderScheduleSptPreviewHtml($ctx['spt_drive_links'], (string)($ctx['spt_number'] ?? ''), $isPrint);
        }
        $loc = $ctx['location'] ?? '';
        $sptNums = $ctx['spt_numbers'] ?? [$ctx['spt_number']];

        ob_start();
        echo sfrOfficialCommonCss();
        ?>
        <div class="<?= $isPrint ? '' : 'sfr-sheet-wrap' ?>">
            <?php if (!empty($validScans)): ?>
                <?php foreach ($validScans as $si => $sc): ?>
                    <div id="sfrLampSpt<?= $si > 0 ? '_' . ($si + 1) : '' ?>" class="sfr-sheet sfr-sheet-a4 sfr-sheet-body" style="padding: 8mm;">
                        <?php if (count($validScans) > 1): ?>
                            <div class="sfr-screen-only" style="font-size:9pt; font-weight:700; color:#1E40AF; margin-bottom:6px;">
                                SPT Mingguan <?= ($si + 1) ?> dari <?= count($validScans) ?><?= $sc['spt_number'] !== '' ? ' &bull; ' . htmlspecialchars($sc['spt_number']) : '' ?>
                            </div>
                        <?php endif; ?>
                        <?php if (in_array($sc['ext'], ['jpg', 'jpeg', 'png'], true)): ?>
                            <div style="text-align:center; width:100%;">
                                <img src="<?= htmlspecialchars($sc['path']) ?>" alt="Surat Perintah Tugas <?= ($si + 1) ?>" style="max-width:100%; max-height:276mm; object-fit:contain; display:block; margin:0 auto;">
                            </div>
                        <?php elseif ($sc['ext'] === 'pdf'): ?>
                            <div class="sfr-screen-only" style="display:flex; align-items:center; justify-content:space-between; gap:10px; padding:6px 10px; margin-bottom:8px; background:#F8FAFC; border:1px solid #CBD5E1; border-radius:8px; font-size:9.5pt;">
                                <span><i class="fa-solid fa-file-pdf" style="color:#DC2626; margin-right:6px;"></i><strong><?= htmlspecialchars($sc['name']) ?></strong></span>
                                <a href="<?= htmlspecialchars($sc['path']) ?>" target="_blank" style="padding:4px 12px; background:#DC2626; color:#FFFFFF; border-radius:999px; text-decoration:none; font-weight:700; font-size:8.5pt;">Buka / Cetak PDF Asli</a>
                            </div>
                            <?php if (!$isPrint): ?>
                                <iframe src="<?= htmlspecialchars($sc['path']) ?>#toolbar=1&navpanes=0" style="width:100%; height:264mm; border:1px solid #E2E8F0; border-radius:4px; background:#FFFFFF;"></iframe>
                            <?php else: ?>
                                <div style="text-align:center; padding:30mm 15mm; border:1pt solid #94A3B8; color:#000000;">
                                    <div style="font-weight:700; font-size:13pt; margin-bottom:8pt;">LAMPIRAN SURAT PERINTAH TUGAS (SPT<?= count($validScans) > 1 ? ' #' . ($si + 1) : '' ?>)</div>
                                    <div style="font-size:11pt; margin-bottom:6pt;">Nomor SPT: <strong><?= htmlspecialchars($sc['spt_number'] ?: $ctx['spt_number']) ?></strong></div>
                                    <div style="font-size:10pt; color:#334155;">Berkas SPT terlampir dalam format PDF: <strong><?= htmlspecialchars($sc['name']) ?></strong></div>
                                </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <div style="text-align:center; padding:30mm 15mm; border:1pt solid #CBD5E1; color:#0F172A;">
                                <div style="font-weight:700; font-size:12pt; margin-bottom:6pt;">Berkas SPT Terlampir (<?= strtoupper(htmlspecialchars($sc['ext'])) ?>)</div>
                                <div style="font-size:10pt; margin-bottom:10pt;"><?= htmlspecialchars($sc['name']) ?></div>
                                <a href="<?= htmlspecialchars($sc['path']) ?>" target="_blank" class="sfr-screen-only" style="padding:6px 14px; background:#2563EB; color:#FFF; border-radius:999px; text-decoration:none; font-weight:700; font-size:9.5pt;">Unduh File SPT</a>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div id="sfrLampSpt" class="sfr-sheet sfr-sheet-a4 sfr-sheet-body">
                    <div style="display:flex; flex-direction:column; justify-content:center; align-items:center; text-align:center; min-height:220mm; padding:18mm 12mm; border:1pt dashed #94A3B8; border-radius:6px; color:#334155;">
                        <div style="font-size:13pt; font-weight:700; color:#0F172A; margin-bottom:6pt;">Belum Ada File SPT yang Diunggah</div>
                        <div style="font-size:10.5pt; margin-bottom:10pt; max-width:135mm; line-height:1.5;">
                            Tab <strong>5. SPT</strong> menampilkan persis dokumen <strong>Surat Perintah Tugas (PDF / JPG / PNG)</strong> yang diunggah saat input laporan Monitoring SFR (termasuk seluruh SPT mingguan untuk monitoring rutin).
                        </div>
                        <div style="font-size:10pt; background:#F8FAFC; border:1px solid #E2E8F0; border-radius:8px; padding:8px 14px; margin-bottom:12pt; text-align:left;">
                            <div><strong>Nomor SPT:</strong> <?= htmlspecialchars(implode(', ', array_filter($sptNums))) ?></div>
                            <div><strong>Tanggal SPT:</strong> <?= htmlspecialchars($ctx['spt_date_id']) ?></div>
                            <div><strong>Lokasi:</strong> <?= htmlspecialchars($loc) ?></div>
                        </div>
                        <div style="font-size:9.5pt; color:#64748B;">
                            Unggah file SPT pada poin <strong>A. Dasar Penugasan (Upload SPT)</strong> saat input laporan atau gunakan tombol <strong>Unggah File SPT</strong> di pojok kanan atas tab ini.
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }
}
