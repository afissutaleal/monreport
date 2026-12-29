<?php
// includes/mwl_official_docs_helper.php
// Renderer dokumen resmi Inspeksi Validasi Data ISR Microwave Link (Kategori 2)
// Mengikuti format template resmi di templates/laporan_kegiatan/02_microwavelink/
// dan standar layout Monitoring SFR (Disposisi -> Nodin Kabalmon -> Nodin Katim -> Laporan -> Lampiran).

if (!function_exists('mwlExtractOfficialContext')) {
    function mwlExtractOfficialContext(PDO $pdo, array $report, ?array $ndKatimData = null, ?array $ndKabalmonData = null): array {
        $tech = json_decode($report['technical_data'] ?? '{}', true) ?: [];
        $spt = $tech['spt_data'] ?? [];
        $location = trim((string)($spt['kab_kota'] ?? ($report['location'] ?? 'Kota Samarinda')));
        if ($location === '') {
            $location = 'Kota Samarinda';
        }

        $startDate = trim((string)($spt['start_date'] ?? ($report['date_monitored'] ?? date('Y-m-d'))));
        $endDate = trim((string)($spt['end_date'] ?? $startDate));
        $year = (int)date('Y', strtotime($startDate ?: date('Y-m-d')));

        $sptNumber = trim((string)($spt['spt_number'] ?? ($ndKabalmonData['spt_number'] ?? '')));
        $sptDate = trim((string)($spt['spt_date'] ?? ($ndKabalmonData['spt_date'] ?? $startDate)));

        if ($sptNumber === '') {
            try {
                $stSched = $pdo->prepare("
                    SELECT spt_number, spt_date, start_date, end_date, member_names
                    FROM monitoring_schedules
                    WHERE (category_id = 2 OR category_ids LIKE '%2%')
                      AND (location LIKE ? OR title LIKE ?)
                    ORDER BY start_date DESC LIMIT 1
                ");
                $cityShort = trim(str_ireplace(['Kota ', 'Kabupaten ', 'Kab. '], '', $location));
                $stSched->execute(['%' . $cityShort . '%', '%' . $cityShort . '%']);
                if ($sc = $stSched->fetch(PDO::FETCH_ASSOC)) {
                    $sptNumber = trim((string)($sc['spt_number'] ?? ''));
                    if (!empty($sc['spt_date'])) {
                        $sptDate = $sc['spt_date'];
                    }
                }
            } catch (Throwable $e) {
            }
        }
        if ($sptNumber === '') {
            $sptNumber = '-/BALMON.64/KP.01.06/' . date('m/Y', strtotime($startDate));
        }

        // Normalisasi daftar pelaksana
        $rawOfficers = $tech['officers'] ?? [];
        $officers = [];
        if (is_array($rawOfficers)) {
            foreach ($rawOfficers as $o) {
                if (is_array($o) && !empty($o['name'])) {
                    $officers[] = $o['name'];
                } elseif (is_string($o) && trim($o) !== '') {
                    $officers[] = trim($o);
                }
            }
        }
        if (empty($officers) && !empty($spt['weekly_spts'][0]['members']) && is_array($spt['weekly_spts'][0]['members'])) {
            $officers = array_values(array_filter(array_map('trim', $spt['weekly_spts'][0]['members'])));
        }
        if (empty($officers) && !empty($report['officer_name'])) {
            $officers = [$report['officer_name']];
        }
        if (empty($officers)) {
            $officers = ['Tim Pelaksana Kegiatan'];
        }
        $ketuaTimPelaksana = trim((string)($spt['team_leader'] ?? $officers[0]));
        if ($ketuaTimPelaksana === '') {
            $ketuaTimPelaksana = $officers[0];
        }

        // Tentukan kategori site (open_shelter vs remote_site) dari judul/target
        $haystack = strtolower(($report['title'] ?? '') . ' ' . ($report['target_name'] ?? '') . ' ' . ($spt['dalam_rangka_raw'] ?? ''));
        $isRemoteSite = (strpos($haystack, 'remote') !== false);
        $siteCategory = $isRemoteSite ? 'remote_site' : 'open_shelter';
        $siteLabel = $isRemoteSite ? 'Remote Site' : 'Open Shelter';

        // Ambil data stasiun dari mwl_target_stations berdasarkan kota dan kategori site
        $cityClean = strtoupper(trim(str_ireplace(['Kabupaten ', 'Kab. '], '', $location)));
        $stations = [];
        try {
            $stMwl = $pdo->prepare("
                SELECT * FROM mwl_target_stations
                WHERE year = ? AND site_category = ? AND UPPER(city) LIKE ?
                ORDER BY client_name ASC, stasiun ASC, row_no ASC
            ");
            $stMwl->execute([$year, $siteCategory, '%' . $cityClean . '%']);
            $stations = $stMwl->fetchAll(PDO::FETCH_ASSOC);

            // Jika open_shelter kosong untuk kota tsb, coba tanpa filter site_category
            if (empty($stations)) {
                $stMwl2 = $pdo->prepare("
                    SELECT * FROM mwl_target_stations
                    WHERE year = ? AND UPPER(city) LIKE ?
                    ORDER BY client_name ASC, stasiun ASC, row_no ASC
                ");
                $stMwl2->execute([$year, '%' . $cityClean . '%']);
                $stations = $stMwl2->fetchAll(PDO::FETCH_ASSOC);
            }
        } catch (Throwable $e) {
            $stations = [];
        }

        // Rekapitulasi per operator (client_name)
        $rekapMap = [];
        foreach ($stations as $st) {
            $op = trim((string)($st['client_name'] ?? 'Lainnya'));
            if ($op === '') {
                $op = 'Lainnya';
            }
            if (!isset($rekapMap[$op])) {
                $rekapMap[$op] = [
                    'client_name' => $op,
                    'sites' => [],
                    'sesuai_isr' => 0,
                    'tidak_sesuai' => 0,
                    'tidak_berizin' => 0,
                    'tidak_aktif' => 0,
                    'total' => 0,
                    'sertifikat_ada' => 0,
                    'sertifikat_tidak' => 0,
                ];
            }
            $siteKey = trim((string)($st['stasiun'] ?? ''));
            if ($siteKey !== '') {
                $rekapMap[$op]['sites'][$siteKey] = true;
            }
            $statusLower = strtolower(trim((string)($st['status'] ?? '')));
            if (strpos($statusLower, 'tidak aktif') !== false || strpos($statusLower, 'off') !== false) {
                $rekapMap[$op]['tidak_aktif']++;
            } elseif (strpos($statusLower, 'tidak berizin') !== false) {
                $rekapMap[$op]['tidak_berizin']++;
            } elseif (strpos($statusLower, 'tidak sesuai') !== false) {
                $rekapMap[$op]['tidak_sesuai']++;
            } else {
                $rekapMap[$op]['sesuai_isr']++;
            }
            $rekapMap[$op]['total']++;
            $rekapMap[$op]['sertifikat_ada']++;
        }

        $rekapRows = [];
        foreach ($rekapMap as $op => $row) {
            $row['site_count'] = max(1, count($row['sites']));
            unset($row['sites']);
            $rekapRows[] = $row;
        }

        // Fallback jika tabel mwl_target_stations belum punya data untuk kota tersebut
        if (empty($rekapRows)) {
            $rekapRows[] = [
                'client_name' => $report['target_name'] ?: 'Penyelenggara Telekomunikasi',
                'site_count' => 1,
                'sesuai_isr' => 1,
                'tidak_sesuai' => 0,
                'tidak_berizin' => 0,
                'tidak_aktif' => 0,
                'total' => 1,
                'sertifikat_ada' => 1,
                'sertifikat_tidak' => 0,
            ];
        }

        $katimName = $ndKatimData['signer_name'] ?? 'Muhammad Alif A.F, ST';
        if (!empty($report['katim_signature'])) {
            $ks = json_decode($report['katim_signature'], true);
            if (!empty($ks['signer_name'])) {
                $katimName = $ks['signer_name'];
            }
        }
        $kabalmonName = 'Edi Mulyono, S.Kom, M.M';
        if (!empty($report['kabalmon_signature'])) {
            $kbs = json_decode($report['kabalmon_signature'], true);
            if (!empty($kbs['signer_name'])) {
                $kabalmonName = $kbs['signer_name'];
            }
        }

        $attachments = json_decode($report['attachments'] ?? '[]', true);
        if (!is_array($attachments)) {
            $attachments = [];
        }

        $ndDate = $ndKabalmonData['tanggal_nota'] ?? date('Y-m-d', strtotime($endDate . ' +3 days'));
        $ndNomor = $ndKabalmonData['nomor_nota'] ?? ('       /BALMON.64/SP.02.06/' . date('m/Y', strtotime($ndDate)));
        $sptShortNo = explode('/', $sptNumber)[0] ?: $sptNumber;
        $dispoDateShort = date('d-m-Y', strtotime($ndDate));

        $halText = 'Laporan Kegiatan Inspeksi Validasi Data Izin Stasiun Radio Microwave Link (' . $siteLabel . ') di ' . $location;

        return [
            'report' => $report,
            'tech' => $tech,
            'location' => $location,
            'year' => $year,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'spt_number' => $sptNumber,
            'spt_short_no' => $sptShortNo,
            'spt_date' => $sptDate,
            'nd_date' => $ndDate,
            'dispo_date_short' => $dispoDateShort,
            'nota_date_short' => $dispoDateShort,
            'no_agenda' => $report['report_code'] ?? ('MWL-' . $year),
            'nd_nomor' => $ndNomor,
            'hal_katim' => $halText,
            'site_category' => $siteCategory,
            'site_label' => $siteLabel,
            'nd_kabalmon' => $ndKabalmonData ?: [],
            'officers' => $officers,
            'ketua_tim_pelaksana' => $ketuaTimPelaksana,
            'katim_name' => $katimName,
            'kabalmon_name' => $kabalmonName,
            'is_katim_tte' => !empty($report['katim_verified_at']),
            'is_kabalmon_tte' => !empty($report['kabalmon_verified_at']),
            'rekap_rows' => $rekapRows,
            'stations' => $stations,
            'attachments' => $attachments,
        ];
    }
}

if (!function_exists('mwlPrintSheetCssOnce')) {
    function mwlPrintSheetCssOnce(): string {
        static $done = false;
        if ($done) {
            return '';
        }
        $done = true;
        return '<style>
            .mwl-doc-sheet, .mwl-doc-sheet *, .mwl-laporan, .mwl-laporan * { color: #000000 !important; box-sizing: border-box; font-family: Arial, Helvetica, sans-serif; }
            .mwl-doc-sheet img, .mwl-laporan img { max-width: 100% !important; height: auto; }
            .mwl-doc-sheet table, .mwl-laporan table { width: 100% !important; max-width: 100% !important; border-collapse: collapse; }
            .mwl-doc-sheet th, .mwl-doc-sheet td, .mwl-laporan th, .mwl-laporan td { overflow-wrap: break-word; word-break: normal; color: #000000 !important; }
            .mwl-meta-tbl td:nth-child(1) { width: 105px; white-space: nowrap; vertical-align: top; }
            .mwl-meta-tbl td:nth-child(2) { width: 14px; white-space: nowrap; vertical-align: top; text-align: center; }
            .mwl-meta-tbl td:nth-child(3) { vertical-align: top; text-align: justify; }
            .mwl-nd-kabalmon p, .mwl-nd-kabalmon div { font-size: 11pt; line-height: 1.5; }
            .mwl-nd-katim p, .mwl-nd-katim div { font-size: 11pt; line-height: 1.35; }
            .mwl-laporan p { font-size: 10.5pt !important; line-height: 1.45 !important; margin: 0 0 6pt 0 !important; color: #000000 !important; text-align: justify; text-indent: 12.7mm; }
            .mwl-laporan li { font-size: 10.5pt !important; line-height: 1.4 !important; margin: 0 0 2.5pt 0 !important; color: #000000 !important; text-align: justify; }
            .mwl-rekap-tbl { width: 100%; border-collapse: collapse; font-size: 8pt; line-height: 1.2; }
            .mwl-rekap-tbl th, .mwl-rekap-tbl td { border: 1px solid #000000; padding: 3px 4px; vertical-align: middle; }
            .mwl-rekap-tbl th { text-align: center; font-weight: 700; background: #f8fafc; }
            .mwl-station-tbl { width: 100%; border-collapse: collapse; font-size: 7.5pt; line-height: 1.2; table-layout: fixed; }
            .mwl-station-tbl th, .mwl-station-tbl td { border: 1px solid #000000; padding: 3px 3px; vertical-align: middle; word-break: break-word; overflow-wrap: anywhere; }
            .mwl-station-tbl th { text-align: center; font-weight: 700; background: #f8fafc; }
            @media print {
                .mwl-page-break { page-break-after: always !important; break-after: page !important; }
            }
        </style>';
    }
}

if (!function_exists('renderMwlRekapTableHtml')) {
    function renderMwlRekapTableHtml(array $rekapRows): string {
        $totSite = 0;
        $totSesuai = 0;
        $totTdkSesuai = 0;
        $totTdkBerizin = 0;
        $totTdkAktif = 0;
        $totAll = 0;
        $totSertAda = 0;
        $totSertTidak = 0;

        ob_start();
        ?>
        <table class="mwl-rekap-tbl">
            <thead>
                <tr>
                    <th rowspan="2" style="width: 26px;">No</th>
                    <th rowspan="2">Nama Pengguna</th>
                    <th rowspan="2" style="width: 38px;">Site</th>
                    <th colspan="4">Hasil Pemeriksaan Stasiun Radio</th>
                    <th rowspan="2" style="width: 42px;">Total</th>
                    <th colspan="2">Sertifikat Perangkat</th>
                    <th rowspan="2" style="width: 42px;">Total</th>
                </tr>
                <tr>
                    <th style="width: 48px;">Sesuai ISR</th>
                    <th style="width: 58px;">Tidak Sesuai Parameter Teknis</th>
                    <th style="width: 48px;">Tidak Berizin</th>
                    <th style="width: 46px;">Tidak Aktif</th>
                    <th style="width: 38px;">Ada</th>
                    <th style="width: 38px;">Tidak</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rekapRows as $idx => $r):
                    $totSite += (int)$r['site_count'];
                    $totSesuai += (int)$r['sesuai_isr'];
                    $totTdkSesuai += (int)$r['tidak_sesuai'];
                    $totTdkBerizin += (int)$r['tidak_berizin'];
                    $totTdkAktif += (int)$r['tidak_aktif'];
                    $totAll += (int)$r['total'];
                    $totSertAda += (int)$r['sertifikat_ada'];
                    $totSertTidak += (int)$r['sertifikat_tidak'];
                ?>
                <tr>
                    <td style="text-align: center;"><?= $idx + 1 ?></td>
                    <td><?= htmlspecialchars($r['client_name']) ?></td>
                    <td style="text-align: center;"><?= (int)$r['site_count'] ?></td>
                    <td style="text-align: center;"><?= (int)$r['sesuai_isr'] ?></td>
                    <td style="text-align: center;"><?= (int)$r['tidak_sesuai'] ?></td>
                    <td style="text-align: center;"><?= (int)$r['tidak_berizin'] ?></td>
                    <td style="text-align: center;"><?= (int)$r['tidak_aktif'] ?></td>
                    <td style="text-align: center; font-weight: 700;"><?= (int)$r['total'] ?></td>
                    <td style="text-align: center;"><?= (int)$r['sertifikat_ada'] ?></td>
                    <td style="text-align: center;"><?= (int)$r['sertifikat_tidak'] === 0 ? '-' : (int)$r['sertifikat_tidak'] ?></td>
                    <td style="text-align: center; font-weight: 700;"><?= (int)$r['total'] ?></td>
                </tr>
                <?php endforeach; ?>
                <tr style="font-weight: 700; background: #f8fafc;">
                    <td colspan="2" style="text-align: center;">TOTAL</td>
                    <td style="text-align: center;"><?= $totSite ?></td>
                    <td style="text-align: center;"><?= $totSesuai ?></td>
                    <td style="text-align: center;"><?= $totTdkSesuai ?></td>
                    <td style="text-align: center;"><?= $totTdkBerizin ?></td>
                    <td style="text-align: center;"><?= $totTdkAktif ?></td>
                    <td style="text-align: center;"><?= $totAll ?></td>
                    <td style="text-align: center;"><?= $totSertAda ?></td>
                    <td style="text-align: center;"><?= $totSertTidak === 0 ? '-' : $totSertTidak ?></td>
                    <td style="text-align: center;"><?= $totAll ?></td>
                </tr>
            </tbody>
        </table>
        <?php
        return ob_get_clean();
    }
}

if (!function_exists('renderMwlNotaDinasKabalmonHtml')) {
    function renderMwlNotaDinasKabalmonHtml(array $ctx, bool $isPrint = false): string {
        $loc = htmlspecialchars($ctx['location']);
        $tglRange = formatIndonesianDate($ctx['start_date']) . ' s/d ' . formatIndonesianDate($ctx['end_date']);
        $sptTgl = formatIndonesianDate($ctx['spt_date']);
        $ndTgl = formatIndonesianDate($ctx['nd_date']);
        $ndNomor = htmlspecialchars($ctx['nd_nomor']);
        $halText = htmlspecialchars($ctx['hal_katim']);

        ob_start();
        if (function_exists('sfrOfficialCommonCss')) {
            echo sfrOfficialCommonCss();
        }
        echo mwlPrintSheetCssOnce();
        ?>
        <div class="<?= $isPrint ? '' : 'sfr-sheet-wrap' ?>">
            <div class="sfr-sheet sfr-sheet-a4 mwl-doc-sheet mwl-nd-kabalmon" style="padding: 2.54cm; font-size: 11pt; line-height: 1.5; color: #000000;">
                <?= function_exists('sfrRenderKop') ? sfrRenderKop() : '' ?>
                <div style="text-align: center; margin-top: 8pt; margin-bottom: 12pt;">
                    <div style="font-size: 12pt; font-weight: 700; letter-spacing: 3px;">N O T A &nbsp; D I N A S</div>
                    <div style="font-size: 11pt;">Nomor: <?= $ndNomor ?></div>
                </div>

                <table class="mwl-meta-tbl" style="width: 100%; border-collapse: collapse; margin-bottom: 12pt; font-size: 11pt; line-height: 1.5;">
                    <tr><td style="width: 110px; vertical-align: top;">Kepada Yth.</td><td style="width: 14px; vertical-align: top;">:</td><td>Direktur Pengendalian Infrastruktur Digital</td></tr>
                    <tr><td style="vertical-align: top;">Dari</td><td style="vertical-align: top;">:</td><td>Kepala Balai Monitor SFR Kelas I Samarinda</td></tr>
                    <tr><td style="vertical-align: top;">Perihal</td><td style="vertical-align: top;">:</td><td><?= $halText ?></td></tr>
                    <tr><td style="vertical-align: top;">Klasifikasi</td><td style="vertical-align: top;">:</td><td>Biasa</td></tr>
                    <tr><td style="vertical-align: top;">Tanggal</td><td style="vertical-align: top;">:</td><td><?= htmlspecialchars($ndTgl) ?></td></tr>
                    <tr><td style="vertical-align: top;">Lampiran</td><td style="vertical-align: top;">:</td><td>1 (satu) Berkas</td></tr>
                </table>

                <div style="border-top: 1.5px solid #000000; margin-bottom: 12pt;"></div>

                <p style="text-align: justify; text-indent: 17.5mm; margin: 0 0 10pt 0; line-height: 1.5;">
                    Berdasarkan Program Kerja Balai Monitor Spektrum Frekuensi Radio dan Infrastruktur Digital Kelas I Samarinda Tahun Anggaran <?= (int)$ctx['year'] ?> dan Surat Tugas Kepala Balai Monitor Spektrum Frekuensi Radio Samarinda Nomor: <?= htmlspecialchars($ctx['spt_number']) ?> tanggal <?= htmlspecialchars($sptTgl) ?>, telah dilaksanakan Kegiatan Inspeksi Validasi Data Izin Stasiun Radio Microwave Link (<?= htmlspecialchars($ctx['site_label']) ?>) tanggal <?= htmlspecialchars($tglRange) ?> di <?= $loc ?>. Bersama ini, kami sampaikan laporan hasil kegiatan tersebut.
                </p>
                <p style="text-align: justify; text-indent: 17.5mm; margin: 0 0 22pt 0; line-height: 1.5;">
                    Demikian disampaikan dan atas perhatiannya diucapkan terima kasih.
                </p>

                <div style="display: flex; justify-content: flex-end; align-items: flex-end; margin-top: 12pt;">
                    <div style="width: 38%; text-align: center; font-size: 11pt; line-height: 1.35;">
                        <?php if ($ctx['is_kabalmon_tte']): ?>
                            <div style="font-size: 8.5pt; font-style: italic; margin-bottom: 4px;">Ditandatangani secara elektronik oleh:</div>
                            <div style="height: 46px;"></div>
                        <?php else: ?>
                            <div style="height: 60px;"></div>
                        <?php endif; ?>
                        <?php $kbmNoGelar = trim((string)preg_replace(['/^(?:(?:Prof|Dr|Drs|Dra|Ir|H|Hj)\.\s*)+/iu', '/,\s*(?:S\.|M\.|A\.Md|B\.|Ph\.D|ST\b|MT\b|SE\b|SH\b|MM\b|MSc\b|Drs?\b).*$/iu'], '', (string)$ctx['kabalmon_name'])); ?>
                        <div style="font-weight: 700;"><?= htmlspecialchars($kbmNoGelar) ?></div>
                    </div>
                </div>

                <div style="margin-top: 24pt; font-size: 10pt; line-height: 1.35;">
                    <div>Tembusan Yth:</div>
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

if (!function_exists('renderMwlNotaDinasKatimHtml')) {
    function renderMwlNotaDinasKatimHtml(array $ctx, bool $isPrint = false): string {
        $loc = htmlspecialchars($ctx['location']);
        $tglRange = formatIndonesianDate($ctx['start_date']) . ' s/d ' . formatIndonesianDate($ctx['end_date']);
        $ndTgl = formatIndonesianDate($ctx['nd_date']);
        $halText = htmlspecialchars($ctx['hal_katim']);

        ob_start();
        if (function_exists('sfrOfficialCommonCss')) {
            echo sfrOfficialCommonCss();
        }
        echo mwlPrintSheetCssOnce();
        ?>
        <div class="<?= $isPrint ? '' : 'sfr-sheet-wrap' ?>">
            <div class="sfr-sheet sfr-sheet-a4 mwl-doc-sheet mwl-nd-katim" style="padding: 2.01cm 2.01cm 1.8cm 2.54cm; font-size: 11pt; line-height: 1.35; color: #000000;">
                <?= function_exists('sfrRenderKop') ? sfrRenderKop() : '' ?>
                <div style="text-align: center; font-size: 14pt; font-weight: 700; margin-top: 8pt; margin-bottom: 12pt;">NOTA DINAS</div>

                <table class="mwl-meta-tbl" style="width: 100%; border-collapse: collapse; margin-bottom: 10pt; font-size: 11pt; line-height: 1.35;">
                    <tr><td style="width: 95px; vertical-align: top;">Kepada</td><td style="width: 14px; vertical-align: top;">:</td><td>Kepala Balai Monitor SFR Kelas I Samarinda</td></tr>
                    <tr><td style="vertical-align: top;">Dari</td><td style="vertical-align: top;">:</td><td>Ketua Tim Kualitas Layanan Infrastruktur Digital</td></tr>
                    <tr><td style="vertical-align: top;">Hal</td><td style="vertical-align: top;">:</td><td><?= $halText ?></td></tr>
                    <tr><td style="vertical-align: top;">Klasifikasi</td><td style="vertical-align: top;">:</td><td>Biasa</td></tr>
                    <tr><td style="vertical-align: top;">Tanggal</td><td style="vertical-align: top;">:</td><td><?= htmlspecialchars($ndTgl) ?></td></tr>
                    <tr><td style="vertical-align: top;">Lampiran</td><td style="vertical-align: top;">:</td><td>1 (satu) Berkas</td></tr>
                </table>

                <div style="border-top: 1.5px solid #000000; margin-bottom: 10pt;"></div>

                <p style="text-align: justify; text-indent: 17.5mm; margin: 0 0 10pt 0; line-height: 1.5;">
                    Dengan hormat, bersama ini perkenankanlah kami menyampaikan <?= $halText ?> yang dilaksanakan pada tanggal <?= htmlspecialchars($tglRange) ?> dengan hasil sebagai berikut:
                </p>

                <div style="margin: 8pt 0 12pt 0;">
                    <?= renderMwlRekapTableHtml($ctx['rekap_rows']) ?>
                </div>

                <p style="text-align: justify; text-indent: 17.5mm; margin: 0 0 18pt 0; line-height: 1.5;">
                    Laporan lengkap hasil kegiatan terlampir. Demikian disampaikan, atas perhatiannya diucapkan terima kasih.
                </p>

                <div style="display: flex; justify-content: flex-end; margin-top: 16pt;">
                    <div style="width: 45%; text-align: center; font-size: 11pt; line-height: 1.35;">
                        <?php if ($ctx['is_katim_tte']): ?>
                            <div style="font-size: 8.5pt; font-style: italic; margin-bottom: 4px;">Ditandatangani secara elektronik oleh:</div>
                            <div style="height: 46px;"></div>
                        <?php else: ?>
                            <div style="height: 60px;"></div>
                        <?php endif; ?>
                        <?php $ktmNoGelar = trim((string)preg_replace(['/^(?:(?:Prof|Dr|Drs|Dra|Ir|H|Hj)\.\s*)+/iu', '/,\s*(?:S\.|M\.|A\.Md|B\.|Ph\.D|ST\b|MT\b|SE\b|SH\b|MM\b|MSc\b|Drs?\b).*$/iu'], '', (string)$ctx['katim_name'])); ?>
                        <div style="font-weight: 700;"><?= htmlspecialchars($ktmNoGelar) ?></div>
                    </div>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

if (!function_exists('renderMwlLaporanHtml')) {
    function renderMwlLaporanHtml(array $ctx, bool $isPrint = false): string {
        $loc = htmlspecialchars($ctx['location']);
        $locUpper = htmlspecialchars(strtoupper($ctx['location']));
        $tglRange = formatIndonesianDate($ctx['start_date']) . ' s/d ' . formatIndonesianDate($ctx['end_date']);
        $tglRangeUpper = htmlspecialchars(strtoupper($tglRange));
        $sptTgl = formatIndonesianDate($ctx['spt_date']);
        $ndTgl = formatIndonesianDate($ctx['nd_date']);
        $siteLabelUpper = htmlspecialchars(strtoupper($ctx['site_label']));
        $rekapRows = $ctx['rekap_rows'];
        $officers = $ctx['officers'];

        $totalAll = 0;
        $totalSesuai = 0;
        $totalTdkAktif = 0;
        foreach ($rekapRows as $rr) {
            $totalAll += (int)$rr['total'];
            $totalSesuai += (int)$rr['sesuai_isr'];
            $totalTdkAktif += (int)$rr['tidak_aktif'];
        }

        ob_start();
        if (function_exists('sfrOfficialCommonCss')) {
            echo sfrOfficialCommonCss();
        }
        echo mwlPrintSheetCssOnce();
        ?>
        <div class="<?= $isPrint ? '' : 'sfr-sheet-wrap' ?>">
            <!-- HALAMAN 1: COVER -->
            <div class="sfr-sheet sfr-sheet-a4 mwl-laporan" style="padding: 2.2cm 2.0cm 2.0cm 2.5cm; text-align: center; display: flex; flex-direction: column; justify-content: space-between; min-height: 297mm; color: #000000;">
                <div style="margin-top: 8mm; font-size: 14pt; font-weight: 700; line-height: 1.5;">
                    <div>LAPORAN HASIL KEGIATAN</div>
                    <div>INSPEKSI VALIDASI DATA IZIN STASIUN RADIO</div>
                    <div>MICROWAVE LINK (<?= $siteLabelUpper ?>)</div>
                    <div style="margin-top: 8pt;">DI <?= $locUpper ?></div>
                    <div>TANGGAL <?= $tglRangeUpper ?></div>
                </div>
                <div style="margin: auto;">
                    <?php $mwlCoverLogo = file_exists(__DIR__ . '/../assets/images/templates_sfr/laporan_image1.png') ? 'assets/images/templates_sfr/laporan_image1.png' : 'assets/images/logo_komdigi.png'; ?>
                    <img src="<?= htmlspecialchars($mwlCoverLogo) ?>" alt="Logo Komdigi" style="width: 58mm; height: auto; object-fit: contain;">
                </div>
                <div style="margin-bottom: 0; font-size: 11.5pt; font-weight: 700; line-height: 1.45;">
                    <div>KEMENTERIAN KOMUNIKASI DAN DIGITAL RI</div>
                    <div>DIREKTORAT JENDERAL INFRASTRUKTUR DIGITAL</div>
                    <div>BALAI MONITOR SPEKTRUM FREKUENSI RADIO DAN INFRASTRUKTUR</div>
                    <div>DIGITAL KELAS I SAMARINDA</div>
                    <div style="margin-top: 4pt;"><?= (int)$ctx['year'] ?></div>
                </div>
            </div>

            <!-- HALAMAN 2: NOTA DINAS TIM PELAKSANA -->
            <div class="sfr-sheet sfr-sheet-a4 mwl-laporan" style="padding: 2.01cm 2.01cm 1.8cm 2.54cm; font-size: 11pt; line-height: 1.5;">
                <?= function_exists('sfrRenderKop') ? sfrRenderKop() : '' ?>
                <div style="text-align: center; font-size: 14pt; font-weight: 700; text-decoration: underline; margin-top: 8pt; margin-bottom: 12pt;">NOTA DINAS</div>
                <table class="mwl-meta-tbl" style="width: 100%; border-collapse: collapse; margin-bottom: 10pt; font-size: 11pt; line-height: 1.4;">
                    <tr><td>Kepada</td><td>:</td><td>Ketua Tim Kualitas Layanan Infrastruktur Digital</td></tr>
                    <tr><td>Dari</td><td>:</td><td>Tim Pelaksana Kegiatan</td></tr>
                    <tr><td>Hal</td><td>:</td><td><?= htmlspecialchars($ctx['hal_katim']) ?></td></tr>
                    <tr><td>Klasifikasi</td><td>:</td><td>Biasa</td></tr>
                    <tr><td>Tanggal</td><td>:</td><td><?= htmlspecialchars($ndTgl) ?></td></tr>
                    <tr><td>Lampiran</td><td>:</td><td>1 (satu) Berkas</td></tr>
                </table>
                <div style="border-top: 1.5px solid #000000; margin-bottom: 12pt;"></div>
                <p>Dengan hormat, bersama ini perkenankanlah kami menyampaikan <?= htmlspecialchars($ctx['hal_katim']) ?> yang dilaksanakan pada tanggal <?= htmlspecialchars($tglRange) ?>.</p>
                <p>Laporan lengkap hasil kegiatan tersebut terlampir. Demikian disampaikan, atas perhatiannya diucapkan terima kasih.</p>
                <div style="display: flex; justify-content: flex-end; margin-top: 28pt;">
                    <div style="width: 48%; text-align: center; font-size: 11pt;">
                        <div>Ketua Tim Pelaksana,</div>
                        <div style="height: 55px;"></div>
                        <div style="font-weight: 700;"><?= htmlspecialchars($ctx['ketua_tim_pelaksana']) ?></div>
                    </div>
                </div>
            </div>

            <!-- HALAMAN 3: BAB I PENDAHULUAN & PELAKSANAAN -->
            <div class="sfr-sheet sfr-sheet-a4 mwl-laporan" style="padding: 2.01cm 2.01cm 1.8cm 2.54cm; font-size: 11pt; line-height: 1.5;">
                <div style="text-align: center; font-weight: 700; font-size: 12pt; line-height: 1.4; margin-bottom: 14pt;">
                    <div>LAPORAN HASIL KEGIATAN</div>
                    <div>INSPEKSI VALIDASI DATA IZIN STASIUN RADIO</div>
                    <div>MICROWAVE LINK (<?= $siteLabelUpper ?>)</div>
                    <div>DI <?= $locUpper ?></div>
                </div>

                <div style="font-weight: 700; margin: 8pt 0 4pt 0;">I. PENDAHULUAN</div>
                <div style="font-weight: 700; margin: 6pt 0 3pt 6mm;">1. Dasar Pelaksanaan</div>
                <ol style="margin: 0 0 8pt 12mm; padding-left: 6mm;">
                    <li>Undang-Undang Nomor 36 Tahun 1999 tentang Telekomunikasi;</li>
                    <li>Peraturan Pemerintah Nomor 53 Tahun 2000 tentang Penggunaan Spektrum Frekuensi Radio dan Orbit Satelit;</li>
                    <li>Peraturan Menteri Komunikasi dan Informatika Nomor 7 Tahun 2021 tentang Penggunaan Spektrum Frekuensi Radio;</li>
                    <li>Peraturan Dirjen SDPPI Nomor 6 Tahun 2020 tentang Monitoring dan Penanganan Gangguan Spektrum Frekuensi Radio;</li>
                    <li>Peraturan Dirjen SDPPI Nomor 3 Tahun 2024 tentang Tata Cara Pembinaan, Pengawasan, dan Pengenaan Sanksi Terhadap Pelanggaran Penggunaan Spektrum Frekuensi Radio;</li>
                    <li>Program Kerja Balai Monitor Spektrum Frekuensi Radio dan Infrastruktur Digital Kelas I Samarinda Tahun Anggaran <?= (int)$ctx['year'] ?>;</li>
                    <li>Surat Perintah Tugas Kepala Balai Monitor SFR Kelas I Samarinda Nomor: <?= htmlspecialchars($ctx['spt_number']) ?> tanggal <?= htmlspecialchars($sptTgl) ?>.</li>
                </ol>

                <div style="font-weight: 700; margin: 8pt 0 3pt 6mm;">2. Kegiatan &amp; Pelaksanaan</div>
                <p style="padding-left: 12mm; text-indent: 10mm;">Kegiatan Inspeksi Validasi Data Izin Stasiun Radio Microwave Link (<?= htmlspecialchars($ctx['site_label']) ?>) dilaksanakan di <?= $loc ?>, tanggal <?= htmlspecialchars($tglRange) ?>. Sasaran utama kegiatan ini adalah BTS Microwave Link pada database SIMS di <?= $loc ?>.</p>

                <div style="font-weight: 700; margin: 8pt 0 3pt 6mm;">3. Maksud dan Tujuan</div>
                <p style="padding-left: 12mm; text-indent: 10mm;">Kegiatan ini dimaksudkan untuk melakukan inspeksi validasi data BTS dengan data yang terdapat dalam database SIMS melalui verifikasi terhadap alamat lokasi site, titik koordinat, frekuensi transmisi radio link, jumlah frekuensi, bandwidth, serta perangkat radio yang digunakan guna mengetahui kesesuaian data dan ada tidaknya penyimpangan penggunaan spektrum frekuensi radio.</p>

                <div style="font-weight: 700; margin: 8pt 0 3pt 6mm;">4. Tim Pelaksana</div>
                <ol style="margin: 0 0 8pt 12mm; padding-left: 6mm;">
                    <?php foreach ($officers as $off): ?>
                        <li><?= htmlspecialchars($off) ?></li>
                    <?php endforeach; ?>
                </ol>

                <div style="font-weight: 700; margin: 8pt 0 3pt 6mm;">5. Transportasi, Peralatan &amp; Dukungan Dana</div>
                <p style="padding-left: 12mm; text-indent: 10mm;">Sarana transportasi menggunakan kendaraan dinas operasional dengan peralatan GPS Garmin 65S dan Laptop. Dukungan dana bersumber dari Daftar Isian Pelaksanaan Anggaran (DIPA) Balmon Samarinda TA. <?= (int)$ctx['year'] ?>.</p>
            </div>

            <!-- HALAMAN 4: DATA HASIL LAPANGAN, ANALISA, EVALUASI & PENUTUP -->
            <div class="sfr-sheet sfr-sheet-a4 mwl-laporan" style="padding: 2.01cm 2.01cm 1.8cm 2.54cm; font-size: 11pt; line-height: 1.5;">
                <div style="font-weight: 700; margin: 4pt 0 4pt 0;">II. DATA HASIL LAPANGAN</div>
                <p style="padding-left: 6mm; text-indent: 10mm; text-align: justify; margin: 0 0 6pt 0;">Dari hasil pelaksanaan Kegiatan Inspeksi Validasi Stasiun Radio Microwave Link di <?= $loc ?> terhadap <?= count($rekapRows) ?> penyelenggara telekomunikasi (total <?= $totalAll ?> link), diperoleh rekapitulasi hasil sebagai berikut:</p>
                <div style="margin: 6pt 0 10pt 6mm;">
                    <div style="font-size: 9.5pt; font-weight: 700; margin-bottom: 4pt;">Tabel 1. Rekapitulasi Hasil Kegiatan Inspeksi Validasi Data Stasiun Radio Microwave Link di <?= $loc ?></div>
                    <?= renderMwlRekapTableHtml($rekapRows) ?>
                </div>

                <div style="font-weight: 700; margin: 10pt 0 4pt 0;">III. ANALISA DAN EVALUASI</div>
                <ol style="margin: 0 0 6pt 6mm; padding-left: 6mm; text-align: justify;">
                    <?php foreach ($rekapRows as $rr): ?>
                        <li style="margin-bottom: 3pt;">
                            <strong><?= htmlspecialchars($rr['client_name']) ?></strong>:
                            Jumlah microwave link sebanyak <?= (int)$rr['total'] ?> link pada <?= (int)$rr['site_count'] ?> site
                            (<?= (int)$rr['sesuai_isr'] ?> link sesuai ISR, <?= (int)$rr['tidak_aktif'] ?> link tidak aktif/Off Air, <?= (int)$rr['tidak_sesuai'] ?> tidak sesuai parameter teknis, <?= (int)$rr['tidak_berizin'] ?> tidak berizin).
                        </li>
                    <?php endforeach; ?>
                </ol>
                <p style="padding-left: 6mm; text-indent: 10mm; text-align: justify; margin: 6pt 0 4pt 0;">Sesuai Pasal 33 ayat (1) dan (2) UU Nomor 36 Tahun 1999 tentang Telekomunikasi, penggunaan spektrum frekuensi radio wajib mendapatkan izin Pemerintah dan sesuai peruntukannya. Stasiun yang berstatus tidak aktif perlu ditindaklanjuti melalui klarifikasi kepada penyelenggara untuk pemutakhiran database SIMS.</p>

                <div style="font-weight: 700; margin: 10pt 0 4pt 0;">IV. KESIMPULAN DAN PENUTUP</div>
                <p style="padding-left: 6mm; text-indent: 10mm; text-align: justify; margin: 0 0 6pt 0;">Dari hasil kegiatan terhadap <?= $totalAll ?> stasiun radio microwave link di <?= $loc ?>, sebanyak <?= $totalSesuai ?> link aktif telah sesuai data ISR dan memiliki sertifikat perangkat yang berlaku, sedangkan <?= $totalTdkAktif ?> link berstatus tidak aktif. Demikian laporan hasil kegiatan ini disampaikan, atas perhatiannya diucapkan terima kasih.</p>

                <div style="display: flex; justify-content: flex-end; margin-top: 22pt;">
                    <div style="width: 55%; font-size: 10.5pt; line-height: 1.5;">
                        <div>Samarinda, <?= htmlspecialchars($ndTgl) ?></div>
                        <div style="font-weight: 700; margin-bottom: 8pt;">Pelaksana Kegiatan:</div>
                        <table style="width: 100%; border-collapse: collapse; font-size: 10.5pt;">
                            <?php foreach ($officers as $oi => $off): ?>
                            <tr>
                                <td style="width: 22px; padding: 4pt 0; vertical-align: bottom;"><?= ($oi + 1) ?>.</td>
                                <td style="padding: 4pt 0; vertical-align: bottom;"><?= htmlspecialchars($off) ?></td>
                                <td style="width: 34%; padding: 4pt 0; text-align: right; color: #64748B;">( ...................... )</td>
                            </tr>
                            <?php endforeach; ?>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

if (!function_exists('renderMwlLampiranHtml')) {
    function renderMwlLampiranHtml(array $ctx, bool $isPrint = false): string {
        $loc = htmlspecialchars($ctx['location']);
        $stations = $ctx['stations'];
        $attachments = $ctx['attachments'];
        $chunks = !empty($stations) ? array_chunk($stations, 22) : [[]];

        ob_start();
        if (function_exists('sfrOfficialCommonCss')) {
            echo sfrOfficialCommonCss();
        }
        echo mwlPrintSheetCssOnce();
        ?>
        <div class="<?= $isPrint ? '' : 'sfr-sheet-wrap' ?>">
            <?php foreach ($chunks as $pIdx => $pageRows): ?>
            <div class="sfr-sheet sfr-sheet-landscape sfr-sheet-rekap mwl-laporan" style="padding: 7mm 8mm; color: #000000;">
                <div class="d-flex justify-content-between align-items-center mb-2 d-print-none">
                    <span class="sfr-landscape-pill"><i class="fa-solid fa-panorama"></i> Format A4 Landscape</span>
                </div>
                <div style="text-align: center; font-weight: 700; font-size: 11pt; margin-bottom: 8pt;">
                    LAMPIRAN DATA STASIUN RADIO MICROWAVE LINK (<?= htmlspecialchars(strtoupper($ctx['site_label'])) ?>) — <?= htmlspecialchars(strtoupper($ctx['location'])) ?>
                    <?php if (count($chunks) > 1): ?>
                        (Halaman <?= $pIdx + 1 ?> dari <?= count($chunks) ?>)
                    <?php endif; ?>
                </div>
                <table class="mwl-station-tbl">
                    <thead>
                        <tr>
                            <th style="width: 3%;">No</th>
                            <th style="width: 13%;">No ISR</th>
                            <th style="width: 14%;">Nama Pengguna</th>
                            <th style="width: 11%;">Stasiun</th>
                            <th style="width: 11%;">Stasiun Lawan</th>
                            <th style="width: 10%;">Koordinat</th>
                            <th style="width: 7%;">Freq (MHz)</th>
                            <th style="width: 7%;">Pair (MHz)</th>
                            <th style="width: 6%;">BW (kHz)</th>
                            <th style="width: 10%;">Perangkat</th>
                            <th style="width: 8%;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($pageRows)): ?>
                            <tr><td colspan="11" style="text-align: center; padding: 14px;">Belum ada rincian data stasiun pada database APSTARD/MWL untuk <?= $loc ?>.</td></tr>
                        <?php else: ?>
                            <?php foreach ($pageRows as $rIdx => $st):
                                $no = ($pIdx * 22) + $rIdx + 1;
                                $coord = (!empty($st['latitude']) && !empty($st['longitude']))
                                    ? number_format((float)$st['latitude'], 5) . ', ' . number_format((float)$st['longitude'], 5)
                                    : '-';
                            ?>
                            <tr>
                                <td style="text-align: center;"><?= $no ?></td>
                                <td><?= htmlspecialchars((string)($st['no_isr'] ?? '-')) ?></td>
                                <td><?= htmlspecialchars((string)($st['client_name'] ?? '-')) ?></td>
                                <td><?= htmlspecialchars((string)($st['stasiun'] ?? '-')) ?></td>
                                <td><?= htmlspecialchars((string)($st['stasiun_lawan'] ?? '-')) ?></td>
                                <td style="text-align: center;"><?= htmlspecialchars($coord) ?></td>
                                <td style="text-align: right;"><?= htmlspecialchars((string)($st['freq'] ?? '-')) ?></td>
                                <td style="text-align: right;"><?= htmlspecialchars((string)($st['freq_pair'] ?? '-')) ?></td>
                                <td style="text-align: right;"><?= htmlspecialchars((string)($st['bandwidth'] ?? '-')) ?></td>
                                <td><?= htmlspecialchars((string)($st['device_type'] ?? '-')) ?></td>
                                <td style="text-align: center;"><?= htmlspecialchars((string)($st['status'] ?? '-')) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php endforeach; ?>

            <?php if (!empty($attachments)): ?>
            <div class="sfr-sheet sfr-sheet-a4 mwl-laporan" style="padding: 2.01cm 2.01cm 1.8cm 2.54cm; color: #000000;">
                <div style="text-align: center; font-weight: 700; font-size: 12pt; margin-bottom: 12pt;">DOKUMENTASI KEGIATAN INSPEKSI MICROWAVE LINK</div>
                <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 10pt;">
                    <?php foreach ($attachments as $att):
                        $imgSrc = is_string($att) ? $att : ($att['path'] ?? ($att['url'] ?? ''));
                        if ($imgSrc === '') continue;
                    ?>
                        <div style="border: 1px solid #000000; padding: 4pt; text-align: center;">
                            <img src="<?= htmlspecialchars($imgSrc) ?>" alt="Dokumentasi" style="max-height: 70mm; width: auto; object-fit: contain;">
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }
}
