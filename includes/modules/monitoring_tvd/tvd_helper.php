<?php
// includes/modules/monitoring_tvd/tvd_helper.php
// Helper & Auto-Seed Data New ROL TV Digital Terestrial (Kategori 4)

require_once __DIR__ . '/../../SpreadsheetReader.php';

if (!function_exists('tvdEnsureSchemaAndSeed')) {
    function tvdEnsureSchemaAndSeed(PDO $pdo, int $year = 2026): void {
        if (!sqlTableExists($pdo, 'tvd_newrol_records')) {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS tvd_newrol_records (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    year INTEGER NOT NULL DEFAULT 2026,
                    row_no INTEGER,
                    upt TEXT,
                    latitude REAL,
                    longitude REAL,
                    no_spt TEXT,
                    tgl_pelaksanaan TEXT,
                    wilayah_layanan TEXT,
                    kab_kota TEXT,
                    penyelenggara_mux TEXT,
                    kanal TEXT,
                    status TEXT,
                    frekuensi_mhz REAL,
                    level_dbm REAL,
                bandwidth_mhz REAL,
                modulasi TEXT,
                code_rate TEXT,
                guard_interval TEXT,
                pilot_pattern TEXT,
                fft_mode TEXT,
                kesimpulan TEXT,
                jml_hd INTEGER DEFAULT 0,
                jml_sd INTEGER DEFAULT 0,
                jml_total INTEGER DEFAULT 0,
                programs_json TEXT DEFAULT '[]',
                source_file TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_tvd_yr ON tvd_newrol_records(year)");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_tvd_city ON tvd_newrol_records(year, kab_kota)");
        }

        $chk = $pdo->prepare("SELECT COUNT(*) FROM tvd_newrol_records WHERE year = ?");
        $chk->execute([$year]);
        if ((int)$chk->fetchColumn() === 0 && $year === 2026) {
            $seedRows = [
                [1, 'Balai Monitor Kelas I Samarinda', 0.230743, 115.815568, '15/BALMON.64/KP.01.06/02/2026', '2026-02-11', 'KALIMANTAN TIMUR - 5', 'KUTAI BARAT', 'LEMBAGA PENYIARAN PUBLIK TELEVISI REPUBLIK INDONESIA - MELAK', '30', 'ON AIR', 546, -27.93, 7.7, '64QAM', '4/5', '1/16', 'PP4', '32K', 'Sesuai', 4, 0, 4, [['TVRI KALTIM','HD'],['TVRI WORLD','HD'],['TVRI SPORT','HD'],['TVRI NASIONAL','HD']]],
                [2, 'Balai Monitor Kelas I Samarinda', 0.148269, 117.454006, '23/BALMON.64/KP.01.06/02/2026', '2026-02-27', 'KALIMANTAN TIMUR - 1', 'KOTA BONTANG', 'LATIVI MEDIAKARYA MANADO DAN SAMARINDA, PT. - TV ONE KALTIM - 1 (BONTANG)', '47', 'OFF AIR', 682, 0, 0, '0', '0', '0', '0', '0', 'TIDAK AKTIF', 5, 0, 5, [['ANTV','HD'],['TV ONE','HD'],['PKTV','HD'],['VTV','HD'],['JAGANTARA','HD']]],
                [3, 'Balai Monitor Kelas I Samarinda', -1.909833, 116.19677, '27/BALMON.64/KP.01.06/03/2026', '2026-03-11', 'KALIMANTAN TIMUR - 7', 'PASER', 'TRANS7 PONTIANAK SAMARINDA, PT. - TRANS7', '37', 'ON AIR', 602, -27.97, 7.7, '64QAM', '4/5', '1/16', 'PP4', '32K', 'Sesuai', 2, 0, 2, [['TRANS 7 HD','HD'],['TRANS TV HD','HD']]],
                [4, 'Balai Monitor Kelas I Samarinda', -1.88325, 116.189597, '27/BALMON.64/KP.01.06/03/2026', '2026-03-11', 'KALIMANTAN TIMUR - 7', 'PASER', 'MEDIA TELEVISI BANJARMASIN, PT. - METRO TV KALIMANTAN TIMUR 7', '40', 'OFF AIR', 626, 0, 0, '0', '0', '0', '0', '0', 'TIDAK AKTIF', 0, 4, 4, [['METRO TV','SD'],['MAGNA TV','SD'],['BNTV','SD'],['GARUDA TV','SD']]],
                [5, 'Balai Monitor Kelas I Samarinda', -1.20525, 116.861806, '58/BALMON.64/KP.01.06/04/2026', '2026-04-21', 'KALIMANTAN TIMUR - 2', 'KOTA BALIKPAPAN', 'LEMBAGA PENYIARAN PUBLIK TELEVISI REPUBLIK INDONESIA - TVRI BALIKPAPAN', '38', 'ON AIR', 610, -27.7, 7.7, '64QAM', '4/5', '1/16', 'PP4', '32K', 'Sesuai', 6, 0, 6, [['TVRI KALTIM','HD'],['TVRI WORLD','HD'],['TVRI SPORT','HD'],['TVRI NASIONAL','HD'],['EWS','HD'],['BTV','HD']]],
                [6, 'Balai Monitor Kelas I Samarinda', -1.247889, 116.8375, '58/BALMON.64/KP.01.06/04/2026', '2026-04-22', 'KALIMANTAN TIMUR - 2', 'KOTA BALIKPAPAN', 'MEDIA TELEVISI BANJARMASIN, PT. - METRO TV KALIMANTAN TIMUR 2', '29', 'ON AIR', 538, -32.84, 7.73, '64QAM', '4/5', '1/16', 'PP4', '32K', 'Sesuai', 4, 0, 4, [['METRO TV','HD'],['GARUDA TV','HD'],['NUSANTARA TV','HD'],['MDTV','HD']]],
                [7, 'Balai Monitor Kelas I Samarinda', -1.247889, 116.8375, '58/BALMON.64/KP.01.06/04/2026', '2026-04-22', 'KALIMANTAN TIMUR - 2', 'KOTA BALIKPAPAN', 'LATIVI MEDIAKARYA MANADO DAN SAMARINDA, PT. - TVONE BALIKPAPAN', '41', 'OFF AIR', 634, 0, 0, '', '', '', '', '', 'TIDAK AKTIF', 0, 0, 0, []],
                [8, 'Balai Monitor Kelas I Samarinda', -1.247889, 116.8375, '58/BALMON.64/KP.01.06/04/2026', '2026-04-22', 'KALIMANTAN TIMUR - 2', 'KOTA BALIKPAPAN', 'SURYA CITRA MULTIKREASI, PT. - MUX SCTV BALIKPAPAN', '35', 'ON AIR', 586, -17.77, 7.73, '64QAM', '4/5', '1/16', 'PP4', '32K', 'Sesuai', 7, 0, 7, [['SCTV','HD'],['INDOSIAR','HD'],['MOJI','HD'],['MENTARI','HD'],['RTV','HD'],['KOMPAS TV','HD'],['EWS','HD']]],
                [9, 'Balai Monitor Kelas I Samarinda', -1.247889, 116.8375, '58/BALMON.64/KP.01.06/04/2026', '2026-04-22', 'KALIMANTAN TIMUR - 2', 'KOTA BALIKPAPAN', 'TRANS7 PONTIANAK SAMARINDA, PT. - TRANS7 SAMARINDA', '44', 'ON AIR', 658, -30.54, 7.7, '64QAM', '4/5', '1/16', 'PP4', '32K', 'Sesuai', 6, 0, 6, [['BALIKPAPAN TV','HD'],['RTV','HD'],['TRANS 7','HD'],['TRANS TV','HD'],['CNBC INDONESIA','HD'],['CNN INDONESIA','HD']]],
                [10, 'Balai Monitor Kelas I Samarinda', -1.247889, 116.8375, '58/BALMON.64/KP.01.06/04/2026', '2026-04-22', 'KALIMANTAN TIMUR - 2', 'KOTA BALIKPAPAN', 'GTV TUJUH, PT. - GTV', '32', 'ON AIR', 562, -25.04, 7.7, '64QAM', '4/5', '1/16', 'PP4', '32K', 'Sesuai', 9, 0, 9, [['RCTI','HD'],['MNCTV','HD'],['GTV','HD'],['iNews','HD'],['EWS','HD'],['ANTV','HD'],['TVONE','HD'],['VTV','HD'],['JAGANTARA','HD']]],
                [11, 'Balai Monitor Kelas I Samarinda', 2.150431, 117.482506, '87/BALMON.64/KP.01.06/06/2026', '2026-06-09', 'KALIMANTAN TIMUR - 4', 'BERAU', 'LEMBAGA PENYIARAN PUBLIK TELEVISI REPUBLIK INDONESIA - TVRI SATUAN TRANSMISI BERAU', '28', 'ON AIR', 530, -35.38, 7.68, '64QAM', '4/5', '1/16', 'PP4', '32K', 'Sesuai', 4, 0, 4, [['TVRI Nasional','HD'],['TVRI World','HD'],['TVRI Sport','HD'],['TVRI Kalimantan','HD']]],
                [12, 'Balai Monitor Kelas I Samarinda', 2.14963889, 117.48216667, '87/BALMON.64/KP.01.06/06/2026', '2026-06-09', 'KALIMANTAN TIMUR - 4', 'BERAU', 'TRANS7 PONTIANAK SAMARINDA, PT. - TRANS7 KALTIM - 4', '34', 'ON AIR', 578, -28.23, 7.55, '64QAM', '4/5', '1/16', 'PP4', '32K', 'Sesuai', 2, 0, 2, [['Trans TV','HD'],['Trans 7','HD']]],
                [13, 'Balai Monitor Kelas I Samarinda', -0.538611, 117.147778, '92/BALMON.64/KP.01.06/06/2026', '2026-06-24', 'KALIMANTAN TIMUR - 1', 'KOTA SAMARINDA', 'GTV TUJUH, PT. - GTV', '27', 'ON AIR', 522, -32.11, 7.76, '64QAM', '4/5', '1/16', 'PP4', '32K', 'Sesuai', 4, 0, 4, [['RCTI','HD'],['MNCTV','HD'],['GTV','HD'],['iNews','HD']]],
                [14, 'Balai Monitor Kelas I Samarinda', -0.538611, 117.147778, '92/BALMON.64/KP.01.06/06/2026', '2026-06-24', 'KALIMANTAN TIMUR - 1', 'KOTA SAMARINDA', 'TRANS7 PONTIANAK SAMARINDA, PT. - TRANS7 SAMARINDA', '31', 'ON AIR', 554, -38.84, 7.7, '64QAM', '4/5', '1/16', 'PP4', '32K', 'Sesuai', 4, 1, 5, [['Trans TV','HD'],['CNN INDONESIA','HD'],['CNBC INDONESIA','HD'],['TRANS 7','HD'],['SAMARINDA TV','SD']]],
                [15, 'Balai Monitor Kelas I Samarinda', -0.538611, 117.147778, '92/BALMON.64/KP.01.06/06/2026', '2026-06-24', 'KALIMANTAN TIMUR - 1', 'KOTA SAMARINDA', 'SURYA CITRA MULTIKREASI, PT. - MUX SCTV SAMARINDA', '37', 'ON AIR', 602, -29.65, 7.08, '64QAM', '4/5', '1/16', 'PP4', '32K', 'Sesuai', 7, 0, 7, [['SCTV','HD'],['INDOSIAR','HD'],['MOJI','HD'],['MENTARI','HD'],['Ajwa','HD'],['SIN PO','HD'],['KOMPASTV','HD']]],
                [16, 'Balai Monitor Kelas I Samarinda', -0.538611, 117.147778, '92/BALMON.64/KP.01.06/06/2026', '2026-06-24', 'KALIMANTAN TIMUR - 1', 'KOTA SAMARINDA', 'MEDIA TELEVISI BANJARMASIN, PT. - METRO TV KALIMANTAN TIMUR 1', '43', 'ON AIR', 650, -49.06, 7.75, '64QAM', '4/5', '1/16', 'PP4', '32K', 'Sesuai', 4, 0, 4, [['BN TV','HD'],['MAGNA CHANNEL','HD'],['GARUDA TV','HD'],['METRO TV','HD']]],
                [17, 'Balai Monitor Kelas I Samarinda', -0.538611, 117.147778, '120/BALMON.64/KP.01.06/08/2026', '2026-08-19', 'KALIMANTAN TIMUR - 1', 'KOTA SAMARINDA', 'LATIVI MEDIAKARYA MANADO DAN SAMARINDA, PT. - TVONE SAMARINDA', '47', 'ON AIR', 682, -50.79, 7.68, '64QAM', '4/5', '1/16', 'PP4', '32K', 'Sesuai', 4, 0, 4, [['ANTV','HD'],['VTV','HD'],['JAGANTARA','HD'],['TVONE','HD']]],
                [18, 'Balai Monitor Kelas I Samarinda', -0.538611, 117.147778, '145/BALMON.64/KP.01.06/10/2026', '2026-10-05', 'KALIMANTAN TIMUR - 1', 'KOTA SAMARINDA', 'LEMBAGA PENYIARAN PUBLIK TELEVISI REPUBLIK INDONESIA - LPP TVRI GUNUNG LAMPU', '28', 'ON AIR', 530, -38.98, 7.74, '64QAM', '4/5', '1/16', 'PP4', '32K', 'Sesuai', 6, 0, 6, [['TVRI Nasional','HD'],['TVRI KALTIM','HD'],['TVRI WORLD','HD'],['TVRI Sport','HD'],['MDTV','HD'],['RTV','HD']]],
            ];

            $ins = $pdo->prepare("
                INSERT INTO tvd_newrol_records (
                    year, row_no, upt, latitude, longitude, no_spt, tgl_pelaksanaan,
                    wilayah_layanan, kab_kota, penyelenggara_mux, kanal, status,
                    frekuensi_mhz, level_dbm, bandwidth_mhz, modulasi, code_rate,
                    guard_interval, pilot_pattern, fft_mode, kesimpulan,
                    jml_hd, jml_sd, jml_total, programs_json, source_file
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            foreach ($seedRows as $sr) {
                $progs = array_map(fn($p) => ['name' => $p[0], 'standard' => $p[1]], $sr[23]);
                $ins->execute([
                    $year, $sr[0], $sr[1], $sr[2], $sr[3], $sr[4], $sr[5],
                    $sr[6], $sr[7], $sr[8], $sr[9], $sr[10],
                    $sr[11], $sr[12], $sr[13], $sr[14], $sr[15],
                    $sr[16], $sr[17], $sr[18], $sr[19],
                    $sr[20], $sr[21], $sr[22], json_encode($progs, JSON_UNESCAPED_UNICODE),
                    'New ROL TV Digital TA 2026'
                ]);
            }
        }
    }
}

if (!function_exists('tvdImportNewRolFile')) {
    function tvdImportNewRolFile(PDO $pdo, string $filePath, string $ext, int $year, string $sourceName): int {
        tvdEnsureSchemaAndSeed($pdo, $year);
        $rawRows = ($ext === 'csv')
            ? SpreadsheetReader::parseCsv($filePath)
            : SpreadsheetReader::parseXlsx($filePath);

        $parsed = [];
        foreach ($rawRows as $r) {
            $no = trim((string)($r[0] ?? ''));
            if (!is_numeric($no)) continue;
            $progs = [];
            for ($p = 23; $p + 1 < count($r); $p += 2) {
                $pn = trim((string)($r[$p] ?? ''));
                $ps = trim((string)($r[$p + 1] ?? ''));
                if ($pn !== '') {
                    $progs[] = ['name' => $pn, 'standard' => $ps ?: 'HD'];
                }
            }
            $parsed[] = [
                'row_no'          => (int)$no,
                'upt'             => trim((string)($r[1] ?? '')),
                'latitude'        => (float)str_replace(',', '.', (string)($r[2] ?? 0)),
                'longitude'       => (float)str_replace(',', '.', (string)($r[3] ?? 0)),
                'no_spt'          => preg_replace('/\s+/', '', trim((string)($r[4] ?? ''))),
                'tgl_pelaksanaan' => trim((string)($r[5] ?? '')),
                'wilayah_layanan' => trim((string)($r[6] ?? '')),
                'kab_kota'        => strtoupper(trim((string)($r[7] ?? ''))),
                'penyelenggara'   => trim((string)($r[8] ?? '')),
                'kanal'           => trim((string)($r[9] ?? '')),
                'status'          => strtoupper(trim((string)($r[10] ?? 'ON AIR'))),
                'freq'            => (float)str_replace(',', '.', (string)($r[11] ?? 0)),
                'level'           => (float)str_replace(',', '.', (string)($r[12] ?? 0)),
                'bw'              => abs((float)str_replace(',', '.', (string)($r[13] ?? 0))),
                'mod'             => trim((string)($r[14] ?? '')),
                'cr'              => trim((string)($r[15] ?? '')),
                'gi'              => trim((string)($r[16] ?? '')),
                'pp'              => trim((string)($r[17] ?? '')),
                'fft'             => trim((string)($r[18] ?? '')),
                'kesimpulan'      => trim((string)($r[19] ?? '')),
                'hd'              => (int)($r[20] ?? 0),
                'sd'              => (int)($r[21] ?? 0),
                'tot'             => (int)($r[22] ?? count($progs)),
                'programs'        => $progs,
            ];
        }

        if (empty($parsed)) {
            throw new Exception("Tidak ada baris data TV Digital yang valid pada file tersebut.");
        }

        $pdo->beginTransaction();
        try {
            $pdo->prepare("DELETE FROM tvd_newrol_records WHERE year = ?")->execute([$year]);
            $ins = $pdo->prepare("
                INSERT INTO tvd_newrol_records (
                    year, row_no, upt, latitude, longitude, no_spt, tgl_pelaksanaan,
                    wilayah_layanan, kab_kota, penyelenggara_mux, kanal, status,
                    frekuensi_mhz, level_dbm, bandwidth_mhz, modulasi, code_rate,
                    guard_interval, pilot_pattern, fft_mode, kesimpulan,
                    jml_hd, jml_sd, jml_total, programs_json, source_file
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            foreach ($parsed as $pr) {
                $ins->execute([
                    $year, $pr['row_no'], $pr['upt'], $pr['latitude'], $pr['longitude'],
                    $pr['no_spt'], $pr['tgl_pelaksanaan'], $pr['wilayah_layanan'], $pr['kab_kota'],
                    $pr['penyelenggara'], $pr['kanal'], $pr['status'], $pr['freq'], $pr['level'],
                    $pr['bw'], $pr['mod'], $pr['cr'], $pr['gi'], $pr['pp'], $pr['fft'],
                    $pr['kesimpulan'], $pr['hd'], $pr['sd'], $pr['tot'],
                    json_encode($pr['programs'], JSON_UNESCAPED_UNICODE), $sourceName
                ]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
        return count($parsed);
    }
}

if (!function_exists('tvdGetSummaryStats')) {
    function tvdGetSummaryStats(PDO $pdo, int $year = 2026): array {
        tvdEnsureSchemaAndSeed($pdo, $year);
        $st = $pdo->prepare("SELECT * FROM tvd_newrol_records WHERE year = ? ORDER BY row_no ASC, id ASC");
        $st->execute([$year]);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);

        $onAir = 0;
        $offAir = 0;
        $totalProgs = 0;
        $byCity = [];
        $byWilayah = [];

        foreach ($rows as &$r) {
            $r['programs'] = json_decode($r['programs_json'] ?? '[]', true) ?: [];
            $isOn = (strtoupper(trim((string)$r['status'])) === 'ON AIR');
            if ($isOn) $onAir++; else $offAir++;
            $totalProgs += (int)$r['jml_total'];

            $city = trim((string)($r['kab_kota'] ?? 'Lainnya'));
            if (!isset($byCity[$city])) {
                $byCity[$city] = ['city' => $city, 'total' => 0, 'on_air' => 0, 'off_air' => 0, 'programs' => 0];
            }
            $byCity[$city]['total']++;
            if ($isOn) $byCity[$city]['on_air']++; else $byCity[$city]['off_air']++;
            $byCity[$city]['programs'] += (int)$r['jml_total'];

            $wil = trim((string)($r['wilayah_layanan'] ?? 'Lainnya'));
            if (!isset($byWilayah[$wil])) {
                $byWilayah[$wil] = ['wilayah' => $wil, 'total' => 0, 'on_air' => 0, 'off_air' => 0];
            }
            $byWilayah[$wil]['total']++;
            if ($isOn) $byWilayah[$wil]['on_air']++; else $byWilayah[$wil]['off_air']++;
        }
        unset($r);

        uasort($byCity, fn($a, $b) => $b['total'] <=> $a['total']);
        ksort($byWilayah);

        return [
            'total'      => count($rows),
            'on_air'     => $onAir,
            'off_air'    => $offAir,
            'programs'   => $totalProgs,
            'by_city'    => array_values($byCity),
            'by_wilayah' => array_values($byWilayah),
            'rows'       => $rows,
        ];
    }
}
