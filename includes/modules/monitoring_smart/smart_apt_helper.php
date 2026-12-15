<?php
// includes/modules/monitoring_smart/smart_apt_helper.php
// Modul terintegrasi untuk data Aplikasi SMART (Monitoring APT & Kepatuhan / Penertiban APT)

function smartAptCityCoords(string $kota): array {
    $k = strtoupper(trim($kota));
    $map = [
        'KOTA SAMARINDA'          => [-0.502106, 117.153709],
        'KOTA BALIKPAPAN'         => [-1.237927, 116.852852],
        'KOTA BONTANG'            => [0.133333, 117.500000],
        'KAB. KUTAI KARTANEGARA'  => [-0.440190, 116.981390],
        'KAB. KUTAI TIMUR'        => [0.517700, 117.530000],
        'KAB. KUTAI BARAT'        => [-0.235400, 115.691500],
        'KAB. BERAU'              => [2.150000, 117.483300],
        'KAB. PASER'              => [-1.911400, 116.197200],
        'KAB. PENAJAM PASER UTARA'=> [-1.258000, 116.727000],
        'KAB. MAHAKAM ULU'        => [0.680000, 115.380000],
    ];
    foreach ($map as $key => $coords) {
        if ($k === $key || strpos($k, str_replace(['KAB. ', 'KOTA '], '', $key)) !== false) {
            return $coords;
        }
    }
    return [-0.502106, 117.153709];
}

function smartAptEnsureSchemaAndSeed(PDO $pdo, int $year = 2026): void {
    static $checked = [];
    if (isset($checked[$year])) {
        return;
    }
    $checked[$year] = true;

    $hasTable = (int)$pdo->query("SELECT COUNT(*) FROM sqlite_master WHERE type='table' AND name='smart_apt_records'")->fetchColumn() > 0;
    if (!$hasTable) {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS smart_apt_records (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                year INTEGER NOT NULL DEFAULT 2026,
                scope TEXT NOT NULL DEFAULT 'mon_apt',
                row_no INTEGER NOT NULL DEFAULT 0,
                upt TEXT,
                jenis_kegiatan TEXT,
                no_spt TEXT,
                tgl_awal TEXT,
                tgl_akhir TEXT,
                nama_pelaku_usaha TEXT,
                alamat TEXT,
                kota TEXT,
                provinsi TEXT,
                kategori_pelaku TEXT,
                nama_perangkat TEXT,
                kategori_perangkat TEXT,
                merk TEXT,
                model_tipe TEXT,
                negara_buatan TEXT,
                jumlah_unit INTEGER DEFAULT 0,
                nomor_sertifikat TEXT,
                status_sertifikat TEXT,
                qr_label TEXT,
                keterangan TEXT,
                ba_pemeriksaan TEXT,
                keterangan_2 TEXT,
                surat_teguran TEXT,
                ba_tindak_lanjut TEXT,
                ba_segel TEXT,
                ba_penyegelan_sfr TEXT,
                ba_serah_terima TEXT,
                latitude REAL,
                longitude REAL,
                source_file TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_smart_apt_year_scope ON smart_apt_records(year, scope)");
    }

    if ($year !== 2026) {
        return;
    }

    $chk = $pdo->prepare("SELECT COUNT(*) FROM smart_apt_records WHERE year = 2026 AND scope = ?");
    $seeds = [
        'kepatuhan_apt' => __DIR__ . '/seed_kepatuhan_apt_2026.csv',
        'mon_apt'       => __DIR__ . '/seed_mon_apt_2026.csv',
    ];
    foreach ($seeds as $scope => $csvPath) {
        $chk->execute([$scope]);
        if ((int)$chk->fetchColumn() === 0 && is_file($csvPath)) {
            try {
                smartAptImportFile($pdo, $csvPath, 'csv', 2026, $scope, basename($csvPath));
            } catch (Throwable $e) {
                // ignore seed error
            }
        }
    }
}

function smartAptParseXlsxRows(string $filePath): array {
    if (!class_exists('ZipArchive')) {
        throw new RuntimeException('Ekstensi PHP ZipArchive tidak tersedia untuk membaca XLSX.');
    }
    $zip = new ZipArchive();
    if ($zip->open($filePath) !== true) {
        throw new RuntimeException('Gagal membuka file XLSX.');
    }
    $sharedStrings = [];
    $ssXml = $zip->getFromName('xl/sharedStrings.xml');
    if ($ssXml !== false) {
        $sx = @simplexml_load_string($ssXml);
        if ($sx !== false) {
            foreach ($sx->si as $si) {
                if (isset($si->t)) {
                    $sharedStrings[] = (string)$si->t;
                } else {
                    $txt = '';
                    foreach ($si->r as $r) {
                        $txt .= (string)$r->t;
                    }
                    $sharedStrings[] = $txt;
                }
            }
        }
    }
    $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
    $zip->close();
    if ($sheetXml === false) {
        throw new RuntimeException('Sheet1 tidak ditemukan dalam file XLSX.');
    }
    $xml = @simplexml_load_string($sheetXml);
    if ($xml === false) {
        throw new RuntimeException('Format XML sheet XLSX tidak valid.');
    }
    $rows = [];
    foreach ($xml->sheetData->row as $row) {
        $rowArr = [];
        foreach ($row->c as $c) {
            $ref = (string)$c['r'];
            $colLetters = preg_replace('/\d+/', '', $ref);
            $colIdx = 0;
            for ($i = 0; $i < strlen($colLetters); $i++) {
                $colIdx = $colIdx * 26 + (ord($colLetters[$i]) - ord('A') + 1);
            }
            $colIdx--;
            while (count($rowArr) < $colIdx) {
                $rowArr[] = '';
            }
            $type = (string)$c['t'];
            $val = '';
            if ($type === 's') {
                $idx = (int)$c->v;
                $val = $sharedStrings[$idx] ?? '';
            } elseif ($type === 'inlineStr') {
                $val = (string)$c->is->t;
            } else {
                $val = isset($c->v) ? (string)$c->v : '';
            }
            $rowArr[$colIdx] = trim($val);
        }
        $rows[] = $rowArr;
    }
    return $rows;
}

function smartAptParseCsvRows(string $filePath): array {
    $rows = [];
    if (($h = fopen($filePath, 'rb')) === false) {
        throw new RuntimeException('Gagal membuka file CSV.');
    }
    while (($data = fgetcsv($h)) !== false) {
        if ($data === [null] || empty($data)) {
            continue;
        }
        $rows[] = array_map(static fn($v) => trim((string)$v), $data);
    }
    fclose($h);
    return $rows;
}

function smartAptImportFile(PDO $pdo, string $filePath, string $ext, int $year, string $scope, string $sourceName): int {
    smartAptEnsureSchemaAndSeed($pdo, $year);
    $rawRows = ($ext === 'xlsx') ? smartAptParseXlsxRows($filePath) : smartAptParseCsvRows($filePath);
    if (empty($rawRows)) {
        return 0;
    }

    $parsed = [];
    foreach ($rawRows as $r) {
        $c0 = trim((string)($r[0] ?? ''));
        $c1 = trim((string)($r[1] ?? ''));
        // Skip header & subheader rows
        if ($c0 === '' || !ctype_digit($c0)) {
            continue;
        }
        if (stripos($c1, 'Unit Pelaksana') !== false) {
            continue;
        }
        $kota = trim((string)($r[8] ?? ''));
        [$lat, $lng] = smartAptCityCoords($kota);
        // Add tiny deterministic jitter per row so overlapping markers in same city remain clickable
        $rowNo = (int)$c0;
        $angle = ($rowNo % 36) * 0.1745;
        $radius = 0.002 + (($rowNo % 7) * 0.0012);
        $latJ = $lat + sin($angle) * $radius;
        $lngJ = $lng + cos($angle) * $radius;

        $parsed[] = [
            'row_no'             => $rowNo,
            'upt'                => $c1,
            'jenis_kegiatan'     => trim((string)($r[2] ?? '')),
            'no_spt'             => trim((string)($r[3] ?? '')),
            'tgl_awal'           => trim((string)($r[4] ?? '')),
            'tgl_akhir'          => trim((string)($r[5] ?? '')),
            'nama_pelaku_usaha'  => trim((string)($r[6] ?? '')),
            'alamat'             => trim((string)($r[7] ?? '')),
            'kota'               => $kota,
            'provinsi'           => trim((string)($r[9] ?? '')),
            'kategori_pelaku'    => trim((string)($r[10] ?? '')),
            'nama_perangkat'     => trim((string)($r[11] ?? '')),
            'kategori_perangkat' => trim((string)($r[12] ?? '')),
            'merk'               => trim((string)($r[13] ?? '')),
            'model_tipe'         => trim((string)($r[14] ?? '')),
            'negara_buatan'      => trim((string)($r[15] ?? '')),
            'jumlah_unit'        => (int)preg_replace('/\D+/', '', (string)($r[16] ?? '0')),
            'nomor_sertifikat'   => trim((string)($r[17] ?? '')),
            'status_sertifikat'  => trim((string)($r[18] ?? '')),
            'qr_label'           => trim((string)($r[19] ?? '')),
            'keterangan'         => trim((string)($r[20] ?? '')),
            'ba_pemeriksaan'     => trim((string)($r[21] ?? '')),
            'keterangan_2'       => trim((string)($r[22] ?? '')),
            'surat_teguran'      => trim((string)($r[23] ?? '')),
            'ba_tindak_lanjut'   => trim((string)($r[24] ?? '')),
            'ba_segel'           => trim((string)($r[25] ?? '')),
            'ba_penyegelan_sfr'  => trim((string)($r[26] ?? '')),
            'ba_serah_terima'    => trim((string)($r[27] ?? '')),
            'latitude'           => $latJ,
            'longitude'          => $lngJ,
        ];
    }

    if (empty($parsed)) {
        return 0;
    }

    $pdo->beginTransaction();
    try {
        $del = $pdo->prepare("DELETE FROM smart_apt_records WHERE year = ? AND scope = ?");
        $del->execute([$year, $scope]);

        $ins = $pdo->prepare("
            INSERT INTO smart_apt_records (
                year, scope, row_no, upt, jenis_kegiatan, no_spt, tgl_awal, tgl_akhir,
                nama_pelaku_usaha, alamat, kota, provinsi, kategori_pelaku, nama_perangkat,
                kategori_perangkat, merk, model_tipe, negara_buatan, jumlah_unit,
                nomor_sertifikat, status_sertifikat, qr_label, keterangan, ba_pemeriksaan,
                keterangan_2, surat_teguran, ba_tindak_lanjut, ba_segel, ba_penyegelan_sfr,
                ba_serah_terima, latitude, longitude, source_file
            ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
        ");
        foreach ($parsed as $p) {
            $ins->execute([
                $year, $scope, $p['row_no'], $p['upt'], $p['jenis_kegiatan'], $p['no_spt'],
                $p['tgl_awal'], $p['tgl_akhir'], $p['nama_pelaku_usaha'], $p['alamat'],
                $p['kota'], $p['provinsi'], $p['kategori_pelaku'], $p['nama_perangkat'],
                $p['kategori_perangkat'], $p['merk'], $p['model_tipe'], $p['negara_buatan'],
                $p['jumlah_unit'], $p['nomor_sertifikat'], $p['status_sertifikat'],
                $p['qr_label'], $p['keterangan'], $p['ba_pemeriksaan'], $p['keterangan_2'],
                $p['surat_teguran'], $p['ba_tindak_lanjut'], $p['ba_segel'],
                $p['ba_penyegelan_sfr'], $p['ba_serah_terima'], $p['latitude'],
                $p['longitude'], $sourceName
            ]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    return count($parsed);
}

function smartAptGetSummaryStats(PDO $pdo, int $year = 2026, string $scope = 'mon_apt'): array {
    smartAptEnsureSchemaAndSeed($pdo, $year);
    $stmt = $pdo->prepare("SELECT * FROM smart_apt_records WHERE year = ? AND scope = ? ORDER BY row_no ASC, id ASC");
    $stmt->execute([$year, $scope]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $total = count($rows);
    $bersertifikat = 0;
    $tidakBersertifikat = 0;
    $totalUnit = 0;
    $pelakuSet = [];
    $sptSet = [];
    $cityMap = [];
    $katMap = [];

    foreach ($rows as $r) {
        $st = strtolower(trim((string)($r['status_sertifikat'] ?? '')));
        $isCert = ($st === 'bersertifikat');
        if ($isCert) {
            $bersertifikat++;
        } else {
            $tidakBersertifikat++;
        }
        $totalUnit += (int)($r['jumlah_unit'] ?? 0);
        $pelaku = trim((string)($r['nama_pelaku_usaha'] ?? ''));
        if ($pelaku !== '') {
            $pelakuSet[$pelaku] = true;
        }
        $spt = trim((string)($r['no_spt'] ?? ''));
        if ($spt !== '' && $spt !== '-') {
            $sptSet[$spt] = true;
        }
        $city = trim((string)($r['kota'] ?? '')) ?: 'LAINNYA';
        if (!isset($cityMap[$city])) {
            $cityMap[$city] = ['city' => $city, 'total' => 0, 'bersertifikat' => 0, 'tidak_bersertifikat' => 0];
        }
        $cityMap[$city]['total']++;
        if ($isCert) {
            $cityMap[$city]['bersertifikat']++;
        } else {
            $cityMap[$city]['tidak_bersertifikat']++;
        }
        $kat = trim((string)($r['kategori_pelaku'] ?? '')) ?: 'Lainnya';
        $katMap[$kat] = ($katMap[$kat] ?? 0) + 1;
    }

    usort($cityMap, static fn($a, $b) => $b['total'] <=> $a['total']);
    arsort($katMap);

    return [
        'total'                => $total,
        'bersertifikat'        => $bersertifikat,
        'tidak_bersertifikat'  => $tidakBersertifikat,
        'total_unit'           => $totalUnit,
        'unique_pelaku'        => count($pelakuSet),
        'unique_spt'           => count($sptSet),
        'by_city'              => array_values($cityMap),
        'by_kategori'          => $katMap,
        'rows'                 => $rows,
    ];
}

function smartAptBuildMapInputs(array $stats, array $fallbackReports, array $fallbackPrep): array {
    if (empty($stats['rows'])) {
        return [$fallbackReports, $fallbackPrep];
    }
    // Group by (kota + nama_pelaku_usaha) so GIS map stays fast & informative even with 1000+ rows
    $grouped = [];
    foreach ($stats['rows'] as $r) {
        $city = trim((string)($r['kota'] ?? '')) ?: 'LAINNYA';
        $pelaku = trim((string)($r['nama_pelaku_usaha'] ?? '')) ?: '-';
        $key = $city . '||' . $pelaku;
        $isCert = strtolower(trim((string)($r['status_sertifikat'] ?? ''))) === 'bersertifikat';
        if (!isset($grouped[$key])) {
            $grouped[$key] = [
                'id' => (int)($r['row_no'] ?? 0),
                'report_code' => $r['no_spt'] ?: ('SMART-' . (int)($r['row_no'] ?? 0)),
                'title' => $pelaku,
                'target_name' => $pelaku,
                'location' => $city,
                'cert' => 0,
                'non_cert' => 0,
                'total' => 0,
                'latitude' => $r['latitude'],
                'longitude' => $r['longitude'],
                'date_monitored' => $r['tgl_awal'] ? date('Y-m-d', strtotime(str_replace('/', '-', (string)$r['tgl_awal']))) : date('Y-m-d'),
            ];
        }
        $grouped[$key]['total']++;
        if ($isCert) {
            $grouped[$key]['cert']++;
        } else {
            $grouped[$key]['non_cert']++;
        }
    }

    $mapReports = [];
    foreach ($grouped as $g) {
        $g['frequency'] = $g['total'] . ' Perangkat (' . $g['cert'] . ' Bersertifikat, ' . $g['non_cert'] . ' Tidak)';
        $g['status'] = ($g['non_cert'] > 0) ? 'revision' : 'verified';
        $mapReports[] = $g;
    }

    $prep = $fallbackPrep;
    $prep['byCity'] = [];
    foreach ($stats['by_city'] as $bc) {
        $prep['byCity'][] = [
            'city' => (string)$bc['city'],
            'total' => (int)$bc['total'],
            'verified' => (int)$bc['bersertifikat'],
            'submitted' => (int)$bc['tidak_bersertifikat'],
            'draft' => 0,
        ];
    }
    return [$mapReports, $prep];
}

function smartAptRenderRekapPane(string $actTab, string $accent, int $year, string $scope, array $stats, string $heading, string $subHeading): string {
    $isKepatuhan = ($scope === 'kepatuhan_apt');
    $uid = $isKepatuhan ? 'smartKep' : 'smartMon';
    ob_start();
    ?>
    <div class="tab-pane fade <?= $actTab === 'rekap' ? 'show active' : '' ?>" id="cwTabRekap" role="tabpanel">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h5 class="fw-bold mb-1" style="color:var(--mr-ink);">
                    <i class="bi bi-cpu me-2" style="color:<?= $accent ?>;"></i><?= htmlspecialchars($heading) ?> (TA <?= (int)$year ?>)
                </h5>
                <div class="small text-muted"><?= htmlspecialchars($subHeading) ?></div>
            </div>
            <button type="button" class="btn btn-sm fw-semibold text-white" style="background:<?= $accent ?>;border-radius:10px;" data-bs-toggle="modal" data-bs-target="#modalSmartAptUpload">
                <i class="bi bi-cloud-upload me-1"></i> Upload CSV / XLSX SMART
            </button>
        </div>

        <!-- KPI Summary -->
        <div class="row g-3 mb-3">
            <div class="col-6 col-md-3">
                <div class="p-3 rounded-4 border h-100" style="background:var(--mr-surface);border-color:var(--mr-border);">
                    <div class="small text-muted fw-semibold">Total Item Perangkat</div>
                    <div class="fs-3 fw-bold mt-1" style="color:<?= $accent ?>;"><?= number_format((int)$stats['total'], 0, ',', '.') ?></div>
                    <div class="small text-muted"><?= number_format((int)$stats['total_unit'], 0, ',', '.') ?> unit tercatat</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="p-3 rounded-4 border h-100" style="background:var(--mr-surface);border-color:var(--mr-border);">
                    <div class="small text-muted fw-semibold">Bersertifikat</div>
                    <div class="fs-3 fw-bold mt-1 text-success"><?= number_format((int)$stats['bersertifikat'], 0, ',', '.') ?></div>
                    <div class="small text-muted">Ber-QR Code &amp; Label SDPPI/DJID</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="p-3 rounded-4 border h-100" style="background:var(--mr-surface);border-color:var(--mr-border);">
                    <div class="small text-muted fw-semibold">Tidak Bersertifikat</div>
                    <div class="fs-3 fw-bold mt-1 text-danger"><?= number_format((int)$stats['tidak_bersertifikat'], 0, ',', '.') ?></div>
                    <div class="small text-muted">Non-sertifikat / tindak lanjut</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="p-3 rounded-4 border h-100" style="background:var(--mr-surface);border-color:var(--mr-border);">
                    <div class="small text-muted fw-semibold">Pelaku Usaha &amp; SPT</div>
                    <div class="fs-3 fw-bold mt-1 text-primary"><?= number_format((int)$stats['unique_pelaku'], 0, ',', '.') ?></div>
                    <div class="small text-muted"><?= number_format((int)$stats['unique_spt'], 0, ',', '.') ?> No. SPT</div>
                </div>
            </div>
        </div>

        <?php if (!empty($stats['by_city'])): ?>
        <div class="p-3 rounded-4 border mb-3" style="background:var(--mr-surface);border-color:var(--mr-border);">
            <div class="small fw-bold text-uppercase text-muted mb-2" style="letter-spacing:.04em;">Sebaran Kab/Kota (SMART)</div>
            <div class="d-flex flex-wrap gap-2">
                <?php foreach ($stats['by_city'] as $bc): ?>
                    <span class="badge rounded-pill px-3 py-2 border" style="background:var(--mr-surface-inset);color:var(--mr-ink);border-color:var(--mr-border) !important;font-weight:600;">
                        <?= htmlspecialchars((string)$bc['city']) ?>:
                        <span class="ms-1"><?= number_format((int)$bc['total'], 0, ',', '.') ?></span>
                        <?php if ((int)$bc['tidak_bersertifikat'] > 0): ?>
                            <span class="ms-1 text-danger">(<?= (int)$bc['tidak_bersertifikat'] ?> Non-Sert)</span>
                        <?php endif; ?>
                    </span>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if (empty($stats['rows'])): ?>
            <div class="p-5 text-center rounded-4 border" style="background:var(--mr-surface);border-color:var(--mr-border);">
                <i class="bi bi-file-earmark-spreadsheet fs-1 text-muted d-block mb-2"></i>
                <h6 class="fw-bold mb-1" style="color:var(--mr-ink);">Belum ada data SMART untuk TA <?= (int)$year ?></h6>
                <p class="small text-muted mb-3">Unggah file ekspor Aplikasi SMART (.csv atau .xlsx) untuk menampilkan rekapitulasi perangkat &amp; kepatuhan APT.</p>
                <button type="button" class="btn btn-sm fw-semibold text-white" style="background:<?= $accent ?>;border-radius:10px;" data-bs-toggle="modal" data-bs-target="#modalSmartAptUpload">
                    <i class="bi bi-cloud-upload me-1"></i> Upload Data SMART
                </button>
            </div>
        <?php else: ?>
            <div class="p-3 rounded-4 border" style="background:var(--mr-surface);border-color:var(--mr-border);">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div class="fw-bold" style="color:var(--mr-ink);">
                        Daftar Perangkat Terperiksa (<span id="<?= $uid ?>ShownCount"><?= number_format(count($stats['rows']), 0, ',', '.') ?></span> / <?= number_format(count($stats['rows']), 0, ',', '.') ?> baris)
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <input type="text" id="<?= $uid ?>Search" class="form-control form-control-sm" style="width:220px;border-radius:10px;" placeholder="Cari pelaku usaha, merk, sertifikat...">
                        <select id="<?= $uid ?>CityFilter" class="form-select form-select-sm" style="width:185px;border-radius:10px;">
                            <option value="">Semua Kab/Kota</option>
                            <?php foreach ($stats['by_city'] as $bc): ?>
                                <option value="<?= htmlspecialchars((string)$bc['city']) ?>"><?= htmlspecialchars((string)$bc['city']) ?> (<?= (int)$bc['total'] ?>)</option>
                            <?php endforeach; ?>
                        </select>
                        <select id="<?= $uid ?>StatusFilter" class="form-select form-select-sm" style="width:165px;border-radius:10px;">
                            <option value="">Semua Status</option>
                            <option value="Bersertifikat">Bersertifikat</option>
                            <option value="Tidak Bersertifikat">Tidak Bersertifikat</option>
                        </select>
                    </div>
                </div>
                <div class="table-responsive" style="max-height:600px;">
                    <table class="table table-sm table-hover align-middle mb-0" id="<?= $uid ?>Table">
                        <thead style="position:sticky;top:0;z-index:2;background:var(--mr-surface-inset);">
                            <tr class="small text-muted text-uppercase">
                                <th>No</th>
                                <th>No. SPT &amp; Tgl</th>
                                <th>Pelaku Usaha &amp; Kota</th>
                                <th>Perangkat (Merk / Tipe)</th>
                                <th>No. Sertifikat</th>
                                <th>Status</th>
                                <th>BA Pemeriksaan</th>
                                <?php if ($isKepatuhan): ?>
                                    <th>Tindak Lanjut</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody id="<?= $uid ?>Tbody"></tbody>
                    </table>
                </div>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-3 mt-2 border-top" style="border-color:var(--mr-border) !important;">
                    <div class="small text-muted" id="<?= $uid ?>PageInfo">Menampilkan 0–0 dari 0 baris</div>
                    <div class="btn-group btn-group-sm">
                        <button type="button" class="btn btn-outline-secondary" id="<?= $uid ?>PrevBtn">« Sebelumnya</button>
                        <button type="button" class="btn btn-outline-secondary" id="<?= $uid ?>NextBtn">Berikutnya »</button>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div><!-- /#cwTabRekap -->

    <!-- Modal Upload CSV/XLSX SMART -->
    <div class="modal fade" id="modalSmartAptUpload" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" enctype="multipart/form-data" class="modal-content" style="background:var(--mr-surface);color:var(--mr-ink);border-color:var(--mr-border);">
                <input type="hidden" name="action" value="upload_smart_apt">
                <input type="hidden" name="smart_scope" value="<?= htmlspecialchars($scope) ?>">
                <div class="modal-header" style="border-color:var(--mr-border);">
                    <h6 class="modal-title fw-bold"><i class="bi bi-cloud-upload me-2" style="color:<?= $accent ?>;"></i>Upload Data Aplikasi SMART (TA <?= (int)$year ?>)</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">File Ekspor SMART (.csv atau .xlsx)</label>
                        <input type="file" name="smart_file" class="form-control" accept=".csv,.xlsx" required>
                        <div class="form-text">Mendukung format ekspor Aplikasi SMART (kolom No, UPT, Jenis Kegiatan, No. SPT, Data Pelaku Usaha, Data Perangkat, Sertifikat &amp; Tindak Lanjut).</div>
                    </div>
                </div>
                <div class="modal-footer" style="border-color:var(--mr-border);">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm text-white fw-semibold" style="background:<?= $accent ?>;">Proses &amp; Simpan</button>
                </div>
            </form>
        </div>
    </div>
    <?php
    $compactRows = [];
    foreach ($stats['rows'] as $row) {
        $compactRows[] = [
            'no'   => (int)($row['row_no'] ?? 0),
            'spt'  => (string)($row['no_spt'] ?: '-'),
            'tgl'  => trim((string)($row['tgl_awal'] ?: '-') . ' s/d ' . (string)($row['tgl_akhir'] ?: '-')),
            'pel'  => (string)($row['nama_pelaku_usaha'] ?: '-'),
            'kota' => (string)($row['kota'] ?: '-'),
            'katp' => (string)($row['kategori_pelaku'] ?: '-'),
            'merk' => trim((string)($row['merk'] ?: '-') . ' ' . (string)($row['model_tipe'] ?: '')),
            'dev'  => (string)($row['nama_perangkat'] ?: '-'),
            'unit' => (int)($row['jumlah_unit'] ?? 0),
            'cert' => (string)($row['nomor_sertifikat'] ?: '-'),
            'st'   => (string)($row['status_sertifikat'] ?: '-'),
            'ba'   => (string)($row['ba_pemeriksaan'] ?: '-'),
            'teg'  => (string)($row['surat_teguran'] ?? ''),
            'batl' => (string)($row['ba_tindak_lanjut'] ?? ''),
            'seg'  => (string)($row['ba_segel'] ?? ''),
            'ket'  => (string)($row['keterangan'] ?? ''),
        ];
    }
    ?>
    <script>
    (function(){
        const ALL_ROWS = <?= json_encode($compactRows, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
        const IS_KEP = <?= $isKepatuhan ? 'true' : 'false' ?>;
        const PAGE_SIZE = 50;
        let curPage = 1;
        let filtered = ALL_ROWS;

        const tbody = document.getElementById('<?= $uid ?>Tbody');
        const sEl = document.getElementById('<?= $uid ?>Search');
        const cEl = document.getElementById('<?= $uid ?>CityFilter');
        const stEl = document.getElementById('<?= $uid ?>StatusFilter');
        const cntEl = document.getElementById('<?= $uid ?>ShownCount');
        const infoEl = document.getElementById('<?= $uid ?>PageInfo');
        const prevBtn = document.getElementById('<?= $uid ?>PrevBtn');
        const nextBtn = document.getElementById('<?= $uid ?>NextBtn');

        function esc(v) {
            return String(v || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
        }

        function renderPage() {
            if (!tbody) return;
            const total = filtered.length;
            const maxPage = Math.max(1, Math.ceil(total / PAGE_SIZE));
            if (curPage > maxPage) curPage = maxPage;
            const start = (curPage - 1) * PAGE_SIZE;
            const slice = filtered.slice(start, start + PAGE_SIZE);
            let html = '';
            for (let i = 0; i < slice.length; i++) {
                const r = slice[i];
                const isCert = r.st.toLowerCase() === 'bersertifikat';
                const badgeCls = isCert ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-danger-subtle text-danger border border-danger-subtle';
                let tlHtml = '';
                if (IS_KEP) {
                    let parts = [];
                    if (r.teg && r.teg !== '-') parts.push('<div><strong>Teguran:</strong> ' + esc(r.teg) + '</div>');
                    if (r.batl && r.batl !== '-') parts.push('<div><strong>BA TL:</strong> ' + esc(r.batl) + '</div>');
                    if (r.seg && r.seg !== '-') parts.push('<div><strong>BA Segel:</strong> ' + esc(r.seg) + '</div>');
                    if (r.ket && r.ket !== '-') parts.push('<div class="text-muted">' + esc(r.ket) + '</div>');
                    tlHtml = '<td class="small" style="min-width:200px;">' + (parts.join('') || '-') + '</td>';
                }
                html += '<tr>'
                    + '<td class="small text-muted fw-semibold">' + r.no + '</td>'
                    + '<td class="small" style="min-width:165px;"><div class="fw-semibold" style="color:var(--mr-ink);">' + esc(r.spt) + '</div><div class="text-muted">' + esc(r.tgl) + '</div></td>'
                    + '<td class="small" style="min-width:210px;"><div class="fw-semibold" style="color:var(--mr-ink);">' + esc(r.pel) + '</div><div class="text-muted">' + esc(r.kota) + ' • ' + esc(r.katp) + '</div></td>'
                    + '<td class="small" style="min-width:220px;"><div class="fw-semibold" style="color:var(--mr-ink);">' + esc(r.merk) + '</div><div class="text-muted">' + esc(r.dev) + ' (' + r.unit + ' unit)</div></td>'
                    + '<td class="small font-monospace" style="min-width:140px;">' + esc(r.cert) + '</td>'
                    + '<td><span class="badge rounded-pill ' + badgeCls + '">' + esc(r.st) + '</span></td>'
                    + '<td class="small" style="min-width:150px;">' + esc(r.ba) + '</td>'
                    + tlHtml
                    + '</tr>';
            }
            tbody.innerHTML = html || '<tr><td colspan="' + (IS_KEP ? 8 : 7) + '" class="text-center py-4 text-muted">Tidak ada data yang cocok dengan filter.</td></tr>';
            if (cntEl) cntEl.textContent = total.toLocaleString('id-ID');
            if (infoEl) {
                const from = total === 0 ? 0 : start + 1;
                const to = Math.min(total, start + PAGE_SIZE);
                infoEl.textContent = 'Menampilkan ' + from + '–' + to + ' dari ' + total.toLocaleString('id-ID') + ' baris (Hal. ' + curPage + '/' + maxPage + ')';
            }
            if (prevBtn) prevBtn.disabled = curPage <= 1;
            if (nextBtn) nextBtn.disabled = curPage >= maxPage;
        }

        function applySmartFilter() {
            const q = (sEl ? sEl.value : '').trim().toLowerCase();
            const city = (cEl ? cEl.value : '').trim();
            const st = (stEl ? stEl.value : '').trim();
            filtered = ALL_ROWS.filter(function(r) {
                if (city && r.kota !== city) return false;
                if (st && r.st !== st) return false;
                if (q) {
                    const hay = (r.spt + ' ' + r.pel + ' ' + r.kota + ' ' + r.dev + ' ' + r.merk + ' ' + r.cert + ' ' + r.ba).toLowerCase();
                    if (hay.indexOf(q) === -1) return false;
                }
                return true;
            });
            curPage = 1;
            renderPage();
        }

        if (sEl) sEl.addEventListener('input', applySmartFilter);
        if (cEl) cEl.addEventListener('change', applySmartFilter);
        if (stEl) stEl.addEventListener('change', applySmartFilter);
        if (prevBtn) prevBtn.addEventListener('click', function(){ if (curPage > 1) { curPage--; renderPage(); } });
        if (nextBtn) nextBtn.addEventListener('click', function(){ curPage++; renderPage(); });
        renderPage();
    })();
    </script>
    <?php
    return ob_get_clean();
}
