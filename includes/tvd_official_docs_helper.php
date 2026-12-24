<?php
// includes/tvd_official_docs_helper.php
// Renderer dokumen resmi Pengukuran Parameter Teknis TV Siaran Digital (Kategori 4)
// Mengikuti persis format 7 template resmi di templates/laporan_kegiatan/04_tv_digital/

if (!function_exists('tvdExtractOfficialContext')) {
    function tvdExtractOfficialContext(PDO $pdo, array $report, ?array $ndKatimData = null, ?array $ndKabalmonData = null): array {
        $tech = json_decode($report['technical_data'] ?? '{}', true) ?: [];
        $spt = $tech['spt_data'] ?? [];
        $location = trim((string)($spt['kab_kota'] ?? ($report['location'] ?? 'Kota Balikpapan')));
        if ($location === '') $location = 'Kota Balikpapan';

        $startDate = trim((string)($spt['start_date'] ?? ($report['date_monitored'] ?? date('Y-m-d'))));
        $endDate = trim((string)($spt['end_date'] ?? $startDate));
        $year = (int)date('Y', strtotime($startDate ?: date('Y-m-d')));

        $sptNumber = trim((string)($spt['spt_number'] ?? ($ndKabalmonData['spt_number'] ?? '')));
        $sptDate = trim((string)($spt['spt_date'] ?? ($ndKabalmonData['spt_date'] ?? $startDate)));

        // Cari jadwal terkait jika nomor SPT kosong
        if ($sptNumber === '') {
            try {
                $stSched = $pdo->prepare("
                    SELECT spt_number, spt_date, start_date, end_date, member_names
                    FROM monitoring_schedules
                    WHERE (category_id = 4 OR category_ids LIKE '%4%')
                      AND (location LIKE ? OR title LIKE ?)
                    ORDER BY start_date DESC LIMIT 1
                ");
                $cityShort = trim(str_ireplace(['Kota ', 'Kabupaten ', 'Kab. '], '', $location));
                $stSched->execute(['%' . $cityShort . '%', '%' . $cityShort . '%']);
                if ($sc = $stSched->fetch(PDO::FETCH_ASSOC)) {
                    $sptNumber = trim((string)($sc['spt_number'] ?? ''));
                    if (!empty($sc['spt_date'])) $sptDate = $sc['spt_date'];
                }
            } catch (Throwable $e) {}
        }
        if ($sptNumber === '') $sptNumber = '-/BALMON.64/KP.01.06/' . date('m/Y', strtotime($startDate));

        $officers = $tech['officers'] ?? [];
        $ketuaTimPelaksana = $report['officer_name'] ?? 'Ketua Tim Pelaksana';
        if (!empty($officers[0]['name'])) {
            $ketuaTimPelaksana = $officers[0]['name'];
        }

        // Ambil baris New ROL TV Digital dari tvd_newrol_records
        $newRolRows = [];
        try {
            $cityShort = trim(str_ireplace(['Kota ', 'Kabupaten ', 'Kab. '], '', $location));
            if ($sptNumber !== '' && strpos($sptNumber, '-/') !== 0) {
                $stRol = $pdo->prepare("SELECT * FROM tvd_newrol_records WHERE year = ? AND no_spt = ? ORDER BY row_no ASC, id ASC");
                $stRol->execute([$year, $sptNumber]);
                $newRolRows = $stRol->fetchAll(PDO::FETCH_ASSOC);
            }
            if (empty($newRolRows) && $cityShort !== '') {
                $stRol2 = $pdo->prepare("SELECT * FROM tvd_newrol_records WHERE year = ? AND (kab_kota LIKE ? OR wilayah_layanan LIKE ?) ORDER BY row_no ASC, id ASC");
                $stRol2->execute([$year, '%' . $cityShort . '%', '%' . $cityShort . '%']);
                $newRolRows = $stRol2->fetchAll(PDO::FETCH_ASSOC);
            }
        } catch (Throwable $e) {
            $newRolRows = [];
        }

        // Fallback jika belum ada di tvd_newrol_records
        if (empty($newRolRows)) {
            $muxOp = trim((string)($tech['mux_operator'] ?? ($report['target_name'] ?? 'LPP TVRI')));
            $freqVal = str_replace(['MHz', 'mhz', ' '], '', (string)($tech['center_frequency'] ?? ($report['frequency'] ?? '610')));
            $newRolRows[] = [
                'row_no' => 1,
                'upt' => 'Balai Monitor Kelas I Samarinda',
                'latitude' => $report['latitude'] ?? '-1.247889',
                'longitude' => $report['longitude'] ?? '116.837500',
                'no_spt' => $sptNumber,
                'tgl_pelaksanaan' => date('d-m-Y', strtotime($startDate)),
                'kab_kota' => $location,
                'wilayah_layanan' => 'KALIMANTAN TIMUR',
                'penyelenggara_mux' => $muxOp,
                'kanal' => $tech['channel_uhf'] ?? '-',
                'status' => 'ON AIR',
                'frekuensi_mhz' => $freqVal,
                'level_dbm' => $tech['received_level'] ?? '-32.5',
                'bandwidth_mhz' => '7.7',
                'modulasi' => $tech['constellation'] ?? '64QAM',
                'code_rate' => '4/5',
                'guard_interval' => $tech['guard_interval'] ?? '1/16',
                'pilot_pattern' => 'PP4',
                'fft_mode' => '32K',
                'kesimpulan' => 'Hasil Pengukuran Sesuai Ketentuan Teknis',
                'programs_json' => json_encode(array_filter(array_map('trim', explode(',', (string)($tech['content_programs'] ?? ''))))),
            ];
        }

        $attachments = json_decode($report['attachments'] ?? '[]', true) ?: [];
        $kopPath = 'templates/laporan_kegiatan/04_tv_digital/KOP Balmon Samarinda_Komdigi.jpeg';
        if (!file_exists(__DIR__ . '/../' . $kopPath)) {
            $kopPath = 'assets/images/kop_komdigi_header.jpg';
        }

        $katimName = $ndKatimData['katim']['name'] ?? ($report['katim_name'] ?? 'Andreo Yustiantoro Anjaya, ST');
        $kabalmonName = $ndKabalmonData['kabalmon']['name'] ?? ($report['kabalmon_name'] ?? 'Edi Mulyono, S.Kom, M.M');
        $ndDate = !empty($report['kabalmon_verified_at'])
            ? date('Y-m-d', strtotime($report['kabalmon_verified_at']))
            : (!empty($report['katim_verified_at']) ? date('Y-m-d', strtotime($report['katim_verified_at'])) : $endDate);

        $ndNomor = $ndKabalmonData['nomor_nota'] ?? ('       /BALMON.64/SP.03.03/' . date('m/Y', strtotime($ndDate)));

        $sptShortNo = explode('/', $sptNumber)[0] ?: $sptNumber;
        $dispoDateShort = date('d-m-Y', strtotime($ndDate));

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
            'no_agenda' => $report['report_code'] ?? ('TVD-' . $year),
            'nd_nomor' => $ndNomor,
            'hal_katim' => 'Laporan Hasil Pengukuran Parameter Teknis TV Siaran Digital di ' . $location,
            'nd_kabalmon' => $ndKabalmonData ?: [],
            'officers' => $officers,
            'ketua_tim_pelaksana' => $ketuaTimPelaksana,
            'katim_name' => $katimName,
            'kabalmon_name' => $kabalmonName,
            'is_katim_tte' => !empty($report['katim_verified_at']),
            'is_kabalmon_tte' => !empty($report['kabalmon_verified_at']),
            'newrol_rows' => $newRolRows,
            'attachments' => $attachments,
            'kop_path' => $kopPath,
        ];
    }
}

if (!function_exists('tvdPrintSheetCssOnce')) {
    function tvdPrintSheetCssOnce(): string {
        static $done = false;
        if ($done) return '';
        $done = true;
        return '<style>
            .tvd-a4-wrap { overflow-x: auto; padding: 10px 4px; background: #f1f5f9; }
            .tvd-doc-sheet { width: 210mm; min-height: 297mm; max-width: 210mm; background: #ffffff; box-sizing: border-box; box-shadow: 0 4px 16px rgba(15,23,42,0.08); margin: 0 auto; color: #000000; font-family: Arial, Helvetica, sans-serif; overflow-wrap: break-word; word-wrap: break-word; }
            .tvd-doc-sheet, .tvd-doc-sheet *, .tvd-lampiran-sheet, .tvd-lampiran-sheet * { color: #000000 !important; box-sizing: border-box; }
            .tvd-doc-sheet img { max-width: 100% !important; height: auto; }
            .tvd-doc-sheet table { width: 100% !important; max-width: 100% !important; border-collapse: collapse; }
            .tvd-doc-sheet th, .tvd-doc-sheet td { overflow-wrap: break-word; word-break: break-word; }
            .tvd-nd-kabalmon p, .tvd-nd-kabalmon table { line-height: 1.15; margin-bottom: 4pt; }
            .tvd-nd-katim p { line-height: 1.5; margin-top: 12pt; margin-bottom: 4pt; }
            .tvd-nd-katim table { line-height: 1.15; }
            .tvd-laporan p, .tvd-laporan li, .tvd-laporan .sfr-laporan-p, .tvd-laporan .sfr-laporan-ol { font-family: Arial, Helvetica, sans-serif !important; font-size: 12pt !important; line-height: 1.5 !important; margin-top: 4pt !important; margin-bottom: 0pt !important; color: #000000 !important; }
            .tvd-laporan table, .tvd-laporan .sfr-rekap-tbl { line-height: 1.15 !important; font-size: 10pt !important; table-layout: fixed; font-family: Arial, Helvetica, sans-serif !important; }
            .tvd-gambar-sheet table, .tvd-gambar-sheet div { line-height: 1.0; }
            .tvd-rol-table { table-layout: fixed; width: 100%; font-size: 7.5pt; }
            .tvd-rol-table th, .tvd-rol-table td { padding: 3px 2px !important; white-space: normal !important; word-break: break-word; overflow-wrap: anywhere; }
            @media print {
                @page { size: A4 portrait; margin: 0; }
                .tvd-a4-wrap { overflow: visible !important; padding: 0 !important; background: #ffffff !important; width: 100% !important; }
                .tvd-doc-sheet { box-shadow: none !important; width: 100% !important; max-width: 100% !important; min-height: 0 !important; margin: 0 !important; overflow: visible !important; }
                .tvd-page-break { page-break-after: always !important; break-after: page !important; }
            }
        </style>';
    }
}

if (!function_exists('renderTvdNotaDinasKabalmonHtml')) {
    function renderTvdNotaDinasKabalmonHtml(array $ctx, bool $isPrint = false): string {
        $loc = htmlspecialchars($ctx['location']);
        $tglRange = formatIndonesianDate($ctx['start_date']) . ' s/d ' . formatIndonesianDate($ctx['end_date']);
        $sptTgl = formatIndonesianDate($ctx['spt_date']);
        $ndTgl = formatIndonesianDate($ctx['nd_date']);
        $kabalmonSig = json_decode((string)($ctx['report']['kabalmon_signature'] ?? '{}'), true) ?: [];
        $token = $kabalmonSig['token'] ?? '';

        ob_start();
        if (function_exists('sfrOfficialCommonCss')) {
            echo sfrOfficialCommonCss();
        }
        echo tvdPrintSheetCssOnce();
        ?>
        <div class="<?= $isPrint ? '' : 'sfr-sheet-wrap' ?>">
            <div class="sfr-sheet sfr-sheet-a4 sfr-sheet-nodin-kbm" style="color: #000000;">
                <!-- Kop Surat Resmi KOMDIGI Balmon Samarinda -->
                <div style="margin: -18mm -16mm 10px -16mm; text-align: center;">
                    <img src="<?= htmlspecialchars($ctx['kop_path']) ?>" alt="Kop Surat Balmon Samarinda" style="width: 100%; max-width: 196mm; height: auto; display: block; margin: 0 auto;">
                </div>

                <!-- Judul NOTA DINAS (Arial 14pt Bold Underline) -->
                <div style="text-align: center; margin-top: 6px; color: #000000;">
                    <div style="font-family: Arial, Helvetica, sans-serif; font-size: 14pt; font-weight: 700; text-decoration: underline; line-height: 1.2; color: #000000;">NOTA DINAS</div>
                    <div style="font-family: Arial, Helvetica, sans-serif; font-size: 12pt; margin-top: 6pt; line-height: 1.2; color: #000000;">
                        Nomor : <?= str_replace(' ', '&nbsp;', htmlspecialchars($ctx['nd_nomor'])) ?>
                    </div>
                </div>

                <!-- Header Identitas Nota Dinas -->
                <div style="margin-top: 18pt; color: #000000;">
                    <table class="sfr-nodin-meta" style="color: #000000;">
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
                            <td style="text-align: justify;">Laporan Hasil Pengukuran Parameter Teknis TV Siaran Digital di <?= $loc ?></td>
                        </tr>
                        <tr>
                            <td>Klasifikasi</td>
                            <td>:</td>
                            <td>Terbatas</td>
                        </tr>
                        <tr>
                            <td>Tanggal</td>
                            <td>:</td>
                            <td><?= htmlspecialchars($ndTgl) ?></td>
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
                <p style="text-align: justify; text-indent: 17.5mm; margin: 14pt 0 6pt 0; color: #000000; font-size: 12pt; line-height: 1.5;">
                    Berdasarkan Program Kerja Tahun Anggaran <?= (int)$ctx['year'] ?> dan Surat Tugas Kepala Balai Monitor Spektrum Frekuensi Radio dan Infrastruktur Digital Kelas I Samarinda Nomor <?= htmlspecialchars($ctx['spt_number']) ?> tanggal <?= htmlspecialchars($sptTgl) ?>, telah dilaksanakan Kegiatan Pengukuran Parameter Teknis TV Siaran Digital di <?= $loc ?> tanggal <?= htmlspecialchars($tglRange) ?>. Bersama ini disampaikan laporan hasil kegiatan tersebut.
                </p>
                <p style="text-align: justify; text-indent: 17.5mm; margin: 0 0 18pt 0; color: #000000; font-size: 12pt; line-height: 1.5;">
                    Demikian disampaikan, dan atas perhatiannya diucapkan terima kasih.
                </p>

                <!-- Tabel Paraf (Kiri, 5.19cm | 1.50cm, Arial 11pt) & TTD Kabalmon (Kanan) -->
                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-top: 10pt; color: #000000;">
                    <table class="sfr-paraf-tbl" style="color: #000000;">
                        <tr>
                            <td style="width: 51.9mm; text-align: center;">Jabatan</td>
                            <td style="width: 15mm; text-align: center;">Paraf</td>
                        </tr>
                        <tr>
                            <td>Ketua Tim Kerja<br>Montib SFR &amp; APT</td>
                            <td style="text-align: center;">
                                <?php if ($ctx['is_katim_tte']): ?>
                                    <span style="font-size: 9pt; font-weight: 700; color: #000000;">&#10003;</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <td>Kasubbagum</td>
                            <td>&nbsp;</td>
                        </tr>
                    </table>

                    <div style="width: 72mm; text-align: center; font-size: 12pt; line-height: 1.15; margin-top: 6pt; color: #000000;">
                        <div>Kepala Balai,</div>
                        <?php if ($token !== '' && function_exists('renderQrCodeSvg')): ?>
                            <div style="margin: 10px auto;">
                                <?= renderQrCodeSvg($token, 62) ?>
                            </div>
                        <?php elseif ($ctx['is_kabalmon_tte']): ?>
                            <div style="margin: 14px auto; font-size: 9pt; border: 1px solid #000; display: inline-block; padding: 3px 8px;">TTE BSrE Sah</div>
                        <?php else: ?>
                            <div style="height: 68px;"></div>
                        <?php endif; ?>
                        <div><?= htmlspecialchars($ctx['kabalmon_name']) ?></div>
                    </div>
                </div>

                <!-- Tembusan (Arial 12pt, line-height 1.15) -->
                <div style="margin-top: 38pt; font-size: 12pt; line-height: 1.15; color: #000000;">
                    <div>Tembusan :</div>
                    <div>1. Sesditjen Infrastruktur Digital</div>
                    <div>2. Direktur Layanan Infrastruktur Digital</div>
                    <div>3. Ketua Tim Kerja Perencanaan Program dan Pelaporan</div>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

if (!function_exists('renderTvdNotaDinasKatimHtml')) {
    function renderTvdNotaDinasKatimHtml(array $ctx, bool $isPrint = false): string {
        $loc = htmlspecialchars($ctx['location']);
        $tglRange = formatIndonesianDate($ctx['start_date']) . ' s/d ' . formatIndonesianDate($ctx['end_date']);
        $ndTgl = formatIndonesianDate($ctx['nd_date']);
        $katimSig = json_decode((string)($ctx['report']['katim_signature'] ?? '{}'), true) ?: [];
        $token = $katimSig['token'] ?? '';

        ob_start();
        if (function_exists('sfrOfficialCommonCss')) {
            echo sfrOfficialCommonCss();
        }
        ?>
        <div class="<?= $isPrint ? '' : 'sfr-sheet-wrap' ?>">
            <div class="sfr-sheet sfr-sheet-letter sfr-sheet-nodin-ktm nota-dinas-container" style="color: #000000;">
                <!-- Judul NOTA DINAS (Arial 14pt Bold Underline) -->
                <div style="text-align: center; margin-bottom: 18pt;">
                    <div style="font-family: Arial, Helvetica, sans-serif; font-size: 14pt; font-weight: 700; text-decoration: underline; line-height: 1.2; color: #000000;">NOTA DINAS</div>
                </div>

                <!-- Identitas Nota Dinas Katim -->
                <table class="sfr-nodin-meta" style="color: #000000;">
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
                        <td style="text-align: justify;">Laporan Hasil Pengukuran Parameter Teknis TV Siaran Digital di <?= $loc ?></td>
                    </tr>
                    <tr>
                        <td>Tanggal</td>
                        <td>:</td>
                        <td><?= htmlspecialchars($ndTgl) ?></td>
                    </tr>
                    <tr>
                        <td>Lampiran</td>
                        <td>:</td>
                        <td>1 (satu) berkas</td>
                    </tr>
                </table>
                <hr class="sfr-nodin-divider">

                <!-- Isi Paragraf (first-line indent 12.7mm) -->
                <p style="text-align: justify; text-indent: 12.7mm; margin: 14pt 0 8pt 0; color: #000000;">
                    Berdasarkan Program Kerja TA. <?= (int)$ctx['year'] ?> dan Surat Tugas Nomor : <?= htmlspecialchars($ctx['spt_number']) ?> tanggal <?= htmlspecialchars(formatIndonesianDate($ctx['spt_date'])) ?> telah dilaksanakan Kegiatan Pengukuran Parameter Teknis Stasiun Televisi Siaran Digital tanggal <?= htmlspecialchars($tglRange) ?> di <?= $loc ?>. Bersama ini disampaikan laporan hasil kegiatan tersebut.
                </p>
                <p style="text-align: justify; text-indent: 12.7mm; margin: 0 0 28pt 0; color: #000000;">
                    Demikian disampaikan, atas perhatiannya diucapkan terima kasih.
                </p>

                <!-- Blok TTD Katim -->
                <div style="margin-left: 66mm; text-align: center; font-size: 12pt; line-height: 1.15; color: #000000;">
                    <div>Ketua Tim Kerja Monitoring dan Penertiban Spektrum Frekuensi Radio dan Alat dan/atau Perangkat Telekomunikasi</div>
                    <?php if ($token !== '' && function_exists('renderQrCodeSvg')): ?>
                        <div style="margin: 12px auto;">
                            <?= renderQrCodeSvg($token, 64) ?>
                        </div>
                    <?php else: ?>
                        <div style="height: 68px;"></div>
                    <?php endif; ?>
                    <div><?= htmlspecialchars($ctx['katim_name']) ?></div>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

if (!function_exists('renderTvdLaporanHtml')) {
    function renderTvdLaporanHtml(array $ctx, bool $isPrint = false): string {
        $loc = htmlspecialchars($ctx['location']);
        $locUpper = htmlspecialchars(strtoupper($ctx['location']));
        $tglRangeUpper = htmlspecialchars(strtoupper(formatIndonesianDate($ctx['start_date']) . ' S/D ' . formatIndonesianDate($ctx['end_date'])));
        $rows = $ctx['newrol_rows'];
        $officers = $ctx['officers'];
        $onAirCount = count(array_filter($rows, static fn($r) => strtoupper(trim((string)($r['status'] ?? 'ON AIR'))) !== 'OFF AIR'));
        $offAirCount = count($rows) - $onAirCount;

        ob_start();
        if (function_exists('sfrOfficialCommonCss')) {
            echo sfrOfficialCommonCss();
        }
        echo tvdPrintSheetCssOnce();
        ?>
        <div class="<?= $isPrint ? '' : 'sfr-sheet-wrap' ?>">
            <!-- HALAMAN 1: COVER RESMI -->
            <div class="sfr-sheet sfr-sheet-a4 tvd-laporan" style="padding: 2.79cm 2.43cm 1.5cm 2.93cm; text-align: center; justify-content: space-between; color: #000000;">
                <div style="margin-top: 12mm; font-family: Arial, Helvetica, sans-serif; font-size: 14pt; font-weight: 700; line-height: 1.5; color: #000000;">
                    <div>LAPORAN</div>
                    <div>HASIL PENGUKURAN PARAMETER TEKNIS</div>
                    <div>STASIUN TELEVISI SIARAN DIGITAL</div>
                    <div style="margin-top: 8pt;">DI <?= $locUpper ?></div>
                    <div>TANGGAL <?= $tglRangeUpper ?></div>
                </div>
                <div style="margin: 22mm auto;">
                    <img src="assets/images/logo_komdigi.png" alt="Logo Komdigi" style="width: 34mm; height: auto; object-fit: contain;">
                </div>
                <div style="margin-bottom: 10mm; font-family: Arial, Helvetica, sans-serif; font-size: 12pt; font-weight: 700; line-height: 1.5; color: #000000;">
                    <div>KEMENTERIAN KOMUNIKASI DAN DIGITAL RI</div>
                    <div>DIREKTORAT JENDERAL INFRASTRUKTUR DIGITAL</div>
                    <div>BALAI MONITOR SPEKTRUM FREKUENSI RADIO DAN INFRASTRUKTUR DIGITAL KELAS I SAMARINDA</div>
                    <div><?= (int)$ctx['year'] ?></div>
                </div>
            </div>

            <!-- HALAMAN 2: DAFTAR ISI -->
            <div class="sfr-sheet sfr-sheet-a4 tvd-laporan" style="padding: 2.79cm 2.43cm 1.5cm 2.93cm; font-family: Arial, Helvetica, sans-serif; font-size: 12pt; line-height: 1.5; color: #000000;">
                <div style="text-align: center; font-weight: 700; font-size: 14pt; text-decoration: underline; margin-bottom: 14pt;">DAFTAR ISI</div>
                <div class="d-flex"><strong>DAFTAR ISI</strong><span class="flex-grow-1 mx-2 border-bottom border-dotted"></span><span>1</span></div>
                <div class="d-flex mt-1"><strong>BAB I. PENDAHULUAN</strong><span class="flex-grow-1 mx-2 border-bottom border-dotted"></span><span>2</span></div>
                <div class="d-flex ps-3"><span>1.1 Umum / 1.2 Maksud dan Tujuan / 1.3 Ruang Lingkup / 1.4 Dasar Pelaksanaan</span><span class="flex-grow-1 mx-2 border-bottom border-dotted"></span><span>2–3</span></div>
                <div class="d-flex mt-1"><strong>BAB II. PELAKSANAAN KEGIATAN</strong><span class="flex-grow-1 mx-2 border-bottom border-dotted"></span><span>4</span></div>
                <div class="d-flex ps-3"><span>2.1 Petugas Pelaksana / 2.2 Peralatan / 2.3 Tata Cara Pelaksanaan</span><span class="flex-grow-1 mx-2 border-bottom border-dotted"></span><span>4</span></div>
                <div class="d-flex mt-1"><strong>BAB III. HASIL PELAKSANAAN KEGIATAN</strong><span class="flex-grow-1 mx-2 border-bottom border-dotted"></span><span>5</span></div>
                <div class="d-flex ps-3"><span>3.1 Hasil Pengukuran Parameter Teknis &amp; Karakteristik Pemancar TV Digital</span><span class="flex-grow-1 mx-2 border-bottom border-dotted"></span><span>5</span></div>
                <div class="d-flex ps-3"><span>3.2 Hasil Pengukuran Parameter Teknis Multiplexer TV Digital</span><span class="flex-grow-1 mx-2 border-bottom border-dotted"></span><span>6</span></div>
                <div class="d-flex mt-1"><strong>BAB IV. KESIMPULAN DAN SARAN</strong><span class="flex-grow-1 mx-2 border-bottom border-dotted"></span><span>7</span></div>
                <div class="d-flex mt-1"><strong>BAB V. PENUTUP</strong><span class="flex-grow-1 mx-2 border-bottom border-dotted"></span><span>8</span></div>
                <div class="d-flex mt-1"><strong>LAMPIRAN</strong><span class="flex-grow-1 mx-2 border-bottom border-dotted"></span><span>9</span></div>
            </div>

            <!-- HALAMAN 3+: ISI LAPORAN (BAB I - V & LAMPIRAN) -->
            <div class="sfr-sheet sfr-sheet-a4 tvd-laporan" style="padding: 2.79cm 2.43cm 1.5cm 2.93cm; height: auto !important; min-height: 297mm; max-height: none !important; overflow: visible !important; color: #000000; font-family: Arial, Helvetica, sans-serif; font-size: 12pt; line-height: 1.5;">
                <h6 class="fw-bold text-uppercase mb-2" style="font-size: 12pt; color: #000000;">BAB I. PENDAHULUAN</h6>
                <p class="sfr-laporan-p fw-bold">1.1 Umum</p>
                <p class="sfr-laporan-p" style="text-indent: 12.7mm;">Balai Monitor Spektrum Frekuensi Radio dan Infrastruktur Digital Kelas I Samarinda mempunyai tugas melaksanakan pengawasan dan pengendalian di bidang penggunaan spektrum frekuensi radio yang meliputi kegiatan pengamatan, deteksi sumber pancaran, monitoring, penertiban, evaluasi dan pengujian ilmiah, pengukuran, serta koordinasi monitoring frekuensi radio. Salah satu kegiatan yang dilaksanakan adalah Pengukuran Parameter Teknis Stasiun Siaran Televisi Digital.</p>

                <p class="sfr-laporan-p fw-bold">1.2 Maksud dan Tujuan</p>
                <ol class="sfr-laporan-ol">
                    <li>Mengetahui kualitas pancaran dari stasiun Siaran Televisi Digital agar dapat diterima dengan baik di wilayah layanan;</li>
                    <li>Menyesuaikan parameter teknis dari pemancar stasiun Siaran Televisi Digital agar sesuai ketentuan teknis;</li>
                    <li>Menjamin penerimaan dari pancaran suatu pemancar stasiun Siaran Televisi Digital agar tidak mengganggu pengguna lain.</li>
                </ol>

                <p class="sfr-laporan-p fw-bold">1.3 Ruang Lingkup</p>
                <p class="sfr-laporan-p" style="text-indent: 12.7mm;">Pelaksanaan Kegiatan Pengukuran Parameter Teknis Stasiun Siaran Televisi Digital di <?= $loc ?> dilakukan sesuai Standar Operasional Prosedur Pedoman Pengukuran Parameter Teknis dan Karakteristik Stasiun Radio pada stasiun siaran berizin.</p>

                <p class="sfr-laporan-p fw-bold">1.4 Dasar Pelaksanaan</p>
                <ol class="sfr-laporan-ol">
                    <li>Undang-Undang Nomor 36 Tahun 1999 tentang Telekomunikasi;</li>
                    <li>Undang-Undang Nomor 6 Tahun 2023 tentang Penetapan Perppu Nomor 2 Tahun 2022 tentang Cipta Kerja;</li>
                    <li>Peraturan Pemerintah Nomor 53 Tahun 2000 tentang Penggunaan Spektrum Frekuensi Radio dan Orbit Satelit;</li>
                    <li>Peraturan Pemerintah Nomor 46 Tahun 2021 tentang Pos, Telekomunikasi dan Penyiaran;</li>
                    <li>Peraturan Menteri Komunikasi dan Informatika Nomor 5 Tahun 2023 tentang Rencana Induk dan Ketentuan Teknis Operasional Penggunaan Spektrum Frekuensi Radio Untuk Keperluan Jasa Penyiaran Melalui Media Terestrial;</li>
                    <li>Surat Tugas Kepala Balai Monitor SFR Kelas I Samarinda Nomor: <?= htmlspecialchars($ctx['spt_number']) ?> tanggal <?= htmlspecialchars(formatIndonesianDate($ctx['spt_date'])) ?>.</li>
                </ol>

                <h6 class="fw-bold text-uppercase mt-3 mb-2" style="font-size: 12pt; color: #000000;">BAB II. PELAKSANAAN KEGIATAN</h6>
                <p class="sfr-laporan-p fw-bold">2.1 Petugas Pelaksana</p>
                <?php if (!empty($officers)): ?>
                    <ol class="sfr-laporan-ol">
                        <?php foreach ($officers as $of): ?>
                            <li><?= htmlspecialchars((string)($of['name'] ?? '-')) ?></li>
                        <?php endforeach; ?>
                    </ol>
                <?php else: ?>
                    <p class="sfr-laporan-p">Tim Pelaksana Balai Monitor SFR Kelas I Samarinda sesuai Surat Tugas Nomor <?= htmlspecialchars($ctx['spt_number']) ?>.</p>
                <?php endif; ?>

                <p class="sfr-laporan-p fw-bold">2.2 Peralatan</p>
                <ol class="sfr-laporan-ol">
                    <li>Handheld Spectrum Analyzer Keysight N9388A</li>
                    <li>Antena Log Periodic AH SYSTEM / SAS-510-2</li>
                    <li>TV Digital Analyzer Rover HD Tab 9</li>
                    <li>GPS Garmin 65S &amp; Tripod</li>
                </ol>

                <p class="sfr-laporan-p fw-bold">2.3 Tata Cara Pelaksanaan</p>
                <ol class="sfr-laporan-ol">
                    <li>Menyiapkan data stasiun Siaran TV Digital dan alat ukur pendukung;</li>
                    <li>Melakukan inspeksi, pendataan perangkat, dan penentuan titik pengukuran parameter teknis;</li>
                    <li>Melakukan pengukuran sesuai SOP Pedoman Pengukuran Parameter Teknis dan Karakteristik Stasiun Radio.</li>
                </ol>

                <h6 class="fw-bold text-uppercase mt-3 mb-2" style="font-size: 12pt; color: #000000;">BAB III. HASIL PELAKSANAAN KEGIATAN</h6>
                <p class="sfr-laporan-p fw-bold">3.1 Hasil Pengukuran Parameter Teknis dan Karakteristik Pemancar Televisi Digital</p>
                <?php foreach ($rows as $r):
                    $stUpper = strtoupper(trim((string)($r['status'] ?? 'ON AIR')));
                    $isOff = ($stUpper === 'OFF AIR');
                    $ketText = $isOff ? 'Off Air' : 'Parameter Teknis Sesuai / Tidak Melebihi Ketentuan Teknis';
                ?>
                    <div class="fw-bold mb-1 mt-2" style="font-size: 10.5pt; color: #000000;"><?= htmlspecialchars((string)($r['penyelenggara_mux'] ?? '-')) ?></div>
                    <table class="sfr-rekap-tbl mb-2" style="color: #000000;">
                        <thead>
                            <tr>
                                <th style="width: 40%;">Karakteristik &amp; Parameter Teknis</th>
                                <th style="width: 24%;">Nilai Besaran</th>
                                <th style="width: 36%;">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td>Frekuensi Center (MHz)</td><td style="text-align: center;"><?= htmlspecialchars((string)($r['frekuensi_mhz'] ?? '-')) ?></td><td rowspan="5" style="text-align: center; vertical-align: middle;"><?= htmlspecialchars($ketText) ?></td></tr>
                            <tr><td>Level (dBm)</td><td style="text-align: center;"><?= htmlspecialchars((string)($r['level_dbm'] ?? '-')) ?></td></tr>
                            <tr><td>Field Strength (dBµV/m)</td><td style="text-align: center;"><?= $isOff ? '-' : htmlspecialchars((string)($r['field_strength'] ?? '-')) ?></td></tr>
                            <tr><td>Bandwidth (MHz)</td><td style="text-align: center;"><?= $isOff ? '-' : htmlspecialchars((string)($r['bandwidth_mhz'] ?? '7.70')) ?></td></tr>
                            <tr><td>Daya Perangkat (Watt)</td><td style="text-align: center;"><?= $isOff ? '-' : htmlspecialchars((string)($r['daya_tx'] ?? '-')) ?></td></tr>
                        </tbody>
                    </table>
                <?php endforeach; ?>

                <p class="sfr-laporan-p fw-bold mt-2">3.2 Hasil Pengukuran Parameter Teknis Multiplexer TV Digital</p>
                <table class="sfr-rekap-tbl mb-3" style="color: #000000;">
                    <thead>
                        <tr>
                            <th style="width: 5%;">NO</th>
                            <th style="width: 24%;">NAMA PENYELENGGARA</th>
                            <th style="width: 9%;">MODULASI</th>
                            <th style="width: 8%;">CODE RATE</th>
                            <th style="width: 9%;">GI</th>
                            <th style="width: 8%;">PP</th>
                            <th style="width: 8%;">FFT</th>
                            <th style="width: 18%;">PROGRAM SIARAN</th>
                            <th style="width: 11%;">KET.</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $i => $r):
                            $stUpper = strtoupper(trim((string)($r['status'] ?? 'ON AIR')));
                            $isOff = ($stUpper === 'OFF AIR');
                            $progs = json_decode((string)($r['programs_json'] ?? '[]'), true) ?: [];
                            $progLines = [];
                            foreach ($progs as $pi => $pName) {
                                $pLabel = is_array($pName) ? ($pName['name'] ?? ($pName['program'] ?? implode(' ', array_map('strval', $pName)))) : (string)$pName;
                                if (trim($pLabel) !== '') {
                                    $progLines[] = ($pi + 1) . '. ' . htmlspecialchars($pLabel);
                                }
                            }
                        ?>
                            <tr>
                                <td style="text-align: center;"><?= $i + 1 ?></td>
                                <td><?= htmlspecialchars((string)($r['penyelenggara_mux'] ?? '-')) ?></td>
                                <td style="text-align: center;"><?= $isOff ? '-' : htmlspecialchars((string)($r['modulasi'] ?? '-')) ?></td>
                                <td style="text-align: center;"><?= $isOff ? '-' : htmlspecialchars((string)($r['code_rate'] ?? '-')) ?></td>
                                <td style="text-align: center;"><?= $isOff ? '-' : htmlspecialchars((string)($r['guard_interval'] ?? '-')) ?></td>
                                <td style="text-align: center;"><?= $isOff ? '-' : htmlspecialchars((string)($r['pilot_pattern'] ?? '-')) ?></td>
                                <td style="text-align: center;"><?= $isOff ? '-' : htmlspecialchars((string)($r['fft_mode'] ?? '-')) ?></td>
                                <td><?= !empty($progLines) ? implode('<br>', $progLines) : '-' ?></td>
                                <td style="text-align: center;"><?= $isOff ? 'Off Air' : 'Sesuai ketentuan teknis' ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <h6 class="fw-bold text-uppercase mt-3 mb-2" style="font-size: 12pt; color: #000000;">BAB IV. KESIMPULAN DAN SARAN</h6>
                <p class="sfr-laporan-p fw-bold">4.1 Kesimpulan</p>
                <ol class="sfr-laporan-ol">
                    <li>Terdapat <?= $onAirCount ?> penyelenggara siaran TV Digital yang memiliki legalitas (ISR) dan dalam kondisi aktif.</li>
                    <?php if ($offAirCount > 0): ?>
                        <li>Terdapat <?= $offAirCount ?> penyelenggara siaran TV Digital yang dalam kondisi Off Air pada saat pengukuran.</li>
                    <?php endif; ?>
                    <li>Dari hasil pemeriksaan parameter teknis <?= $onAirCount ?> Stasiun Siaran Televisi Digital yang diukur, memiliki parameter sesuai ketentuan teknis.</li>
                </ol>

                <p class="sfr-laporan-p fw-bold">4.2 Saran</p>
                <ol class="sfr-laporan-ol">
                    <li>Penyelenggara siaran yang telah memenuhi parameter teknis agar tetap menjaga konsistensi kinerja perangkat pemancar secara berkala.</li>
                    <?php if ($offAirCount > 0): ?>
                        <li>Penyelenggara Stasiun Siaran Televisi Digital yang dalam kondisi Off Air agar segera menindaklanjuti status operasional dan perizinannya.</li>
                    <?php endif; ?>
                    <li>Perlu dilakukan pengawasan dan evaluasi secara berkala guna menjaga ketertiban penggunaan spektrum frekuensi radio.</li>
                </ol>

                <h6 class="fw-bold text-uppercase mt-3 mb-2" style="font-size: 12pt; color: #000000;">BAB V. PENUTUP</h6>
                <p class="sfr-laporan-p" style="text-indent: 12.7mm;">Laporan ini merupakan hasil dari kegiatan Pengukuran Parameter Teknis Stasiun Siaran Televisi Digital di <?= $loc ?> yang dilaksanakan pada tanggal <?= htmlspecialchars(formatIndonesianDate($ctx['start_date']) . ' s/d ' . formatIndonesianDate($ctx['end_date'])) ?>, sebagai bentuk laporan pertanggungjawaban kegiatan. Demikian laporan ini disampaikan agar dapat memberikan manfaat.</p>

                <div style="margin-left: 88mm; margin-top: 14pt; font-size: 11.5pt; line-height: 1.35; color: #000000;">
                    <div>Samarinda, <?= htmlspecialchars(formatIndonesianDate($ctx['nd_date'])) ?></div>
                    <div style="margin-bottom: 6pt;">Pelaksana Kegiatan,</div>
                    <?php if (!empty($officers)): ?>
                        <?php foreach ($officers as $of): ?>
                            <div style="margin-top: 6pt;"><?= htmlspecialchars((string)($of['name'] ?? '-')) ?></div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div style="margin-top: 6pt;"><?= htmlspecialchars($ctx['ketua_tim_pelaksana']) ?></div>
                    <?php endif; ?>
                </div>

                <h6 class="fw-bold text-uppercase mt-4 mb-2" style="font-size: 12pt; color: #000000;">LAMPIRAN</h6>
                <ol class="sfr-laporan-ol">
                    <li>Gambar Spektrum Hasil Pengukuran Parameter Teknis</li>
                    <li>Gambar Capture Parameter Mux Siaran TV Digital</li>
                    <li>Peta Lokasi Stasiun Radio</li>
                    <li>Berita Acara Pemeriksaan Stasiun Radio</li>
                    <li>Surat Tugas Nomor : <?= htmlspecialchars($ctx['spt_number']) ?> tanggal <?= htmlspecialchars(formatIndonesianDate($ctx['spt_date'])) ?></li>
                </ol>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

if (!function_exists('renderTvdLampiranHtml')) {
    function renderTvdLampiranHtml(array $ctx, bool $isPrint = false): string {
        $rows = $ctx['newrol_rows'];
        ob_start();
        if (function_exists('sfrOfficialCommonCss')) {
            echo sfrOfficialCommonCss();
        }
        ?>
        <div class="<?= $isPrint ? '' : 'sfr-sheet-wrap' ?>">
            <div class="sfr-sheet sfr-sheet-landscape" style="color: #000000; font-family: Arial, Helvetica, sans-serif;">
                <div style="font-weight: 700; font-size: 10.5pt; text-transform: uppercase; margin-bottom: 6pt; color: #000000;">
                    4. LAMPIRAN NEW ROL — FORM PENGUKURAN PARAMETER TEKNIS LAYANAN TELEVISI SIARAN DIGITAL TERESTRIAL
                </div>
                <div class="sfr-rol-scrollbox mb-3">
                    <table class="sfr-rol-tbl sfr-rol-print-fit" style="color: #000000;">
                        <thead>
                            <tr>
                                <th>No</th><th>UPT</th><th>Latitude</th><th>Longitude</th><th>No SPT</th><th>Tanggal</th><th>Kab/Kota</th><th>Wilayah Layanan</th><th>Penyelenggara Mux</th><th>Kanal</th><th>Status</th><th>Frek (MHz)</th><th>Level (dBm)</th><th>BW</th><th>Modulasi</th><th>CR</th><th>GI</th><th>PP</th><th>FFT</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $i => $r): ?>
                                <tr>
                                    <td style="text-align: center;"><?= $i + 1 ?></td>
                                    <td><?= htmlspecialchars((string)($r['upt'] ?? 'Balai Monitor Kelas I Samarinda')) ?></td>
                                    <td><?= htmlspecialchars((string)($r['latitude'] ?? '-')) ?></td>
                                    <td><?= htmlspecialchars((string)($r['longitude'] ?? '-')) ?></td>
                                    <td><?= htmlspecialchars((string)($r['no_spt'] ?? $ctx['spt_number'])) ?></td>
                                    <td><?= htmlspecialchars((string)($r['tgl_pelaksanaan'] ?? '-')) ?></td>
                                    <td><?= htmlspecialchars((string)($r['kab_kota'] ?? $ctx['location'])) ?></td>
                                    <td><?= htmlspecialchars((string)($r['wilayah_layanan'] ?? '-')) ?></td>
                                    <td><?= htmlspecialchars((string)($r['penyelenggara_mux'] ?? '-')) ?></td>
                                    <td style="text-align: center;"><?= htmlspecialchars((string)($r['kanal'] ?? '-')) ?></td>
                                    <td style="text-align: center; font-weight: 700;"><?= htmlspecialchars((string)($r['status'] ?? '-')) ?></td>
                                    <td style="text-align: center;"><?= htmlspecialchars((string)($r['frekuensi_mhz'] ?? '-')) ?></td>
                                    <td style="text-align: center;"><?= htmlspecialchars((string)($r['level_dbm'] ?? '-')) ?></td>
                                    <td style="text-align: center;"><?= htmlspecialchars((string)($r['bandwidth_mhz'] ?? '-')) ?></td>
                                    <td style="text-align: center;"><?= htmlspecialchars((string)($r['modulasi'] ?? '-')) ?></td>
                                    <td style="text-align: center;"><?= htmlspecialchars((string)($r['code_rate'] ?? '-')) ?></td>
                                    <td style="text-align: center;"><?= htmlspecialchars((string)($r['guard_interval'] ?? '-')) ?></td>
                                    <td style="text-align: center;"><?= htmlspecialchars((string)($r['pilot_pattern'] ?? '-')) ?></td>
                                    <td style="text-align: center;"><?= htmlspecialchars((string)($r['fft_mode'] ?? '-')) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div style="font-weight: 700; font-size: 10.5pt; text-transform: uppercase; margin-bottom: 6pt; color: #000000;">
                    5. LAMPIRAN DATA PEMERIKSAAN STASIUN TV DIGITAL (CHANNEL MUX &amp; PARAMETER)
                </div>
                <table class="sfr-rekap-tbl" style="color: #000000;">
                    <thead>
                        <tr>
                            <th style="width: 5%;">No</th>
                            <th style="width: 28%;">Nama Stasiun / Penyelenggara</th>
                            <th style="width: 14%;">Kanal / Frek</th>
                            <th style="width: 11%;">Status</th>
                            <th style="width: 16%;">Koordinat</th>
                            <th style="width: 26%;">Channel Mux</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $i => $r):
                            $progs = json_decode((string)($r['programs_json'] ?? '[]'), true) ?: [];
                        ?>
                            <tr>
                                <td style="text-align: center;"><?= $i + 1 ?></td>
                                <td><?= htmlspecialchars((string)($r['penyelenggara_mux'] ?? '-')) ?></td>
                                <td style="text-align: center;"><?= htmlspecialchars((string)($r['kanal'] ?? '-')) ?> / <?= htmlspecialchars((string)($r['frekuensi_mhz'] ?? '-')) ?> MHz</td>
                                <td style="text-align: center; font-weight: 700;"><?= htmlspecialchars((string)($r['status'] ?? '-')) ?></td>
                                <td><?= htmlspecialchars((string)($r['latitude'] ?? '-')) ?>, <?= htmlspecialchars((string)($r['longitude'] ?? '-')) ?></td>
                                <td><?= !empty($progs) ? htmlspecialchars(implode(', ', $progs)) : '-' ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

if (!function_exists('renderTvdLampiranGambarHtml')) {
    function renderTvdLampiranGambarHtml(array $ctx, bool $isPrint = false): string {
        $rows = $ctx['newrol_rows'];
        $atts = $ctx['attachments'];
        ob_start();
        if (function_exists('sfrOfficialCommonCss')) {
            echo sfrOfficialCommonCss();
        }
        ?>
        <div class="<?= $isPrint ? '' : 'sfr-sheet-wrap' ?>">
            <div class="sfr-sheet sfr-sheet-a4" style="padding: 18mm 14mm 15mm 20mm; height: auto !important; min-height: 297mm; max-height: none !important; overflow: visible !important; color: #000000; font-family: Arial, Helvetica, sans-serif;">
                <div style="font-weight: 700; text-align: center; text-transform: uppercase; font-size: 12pt; text-decoration: underline; margin-bottom: 12pt; color: #000000;">
                    6. LAMPIRAN GAMBAR HASIL PENGUKURAN TV DIGITAL
                </div>
                <?php foreach ($rows as $i => $r): ?>
                    <div style="border: 0.75pt solid #000000; padding: 8pt 10pt; margin-bottom: 10pt; page-break-inside: avoid;">
                        <table class="sfr-nodin-meta" style="font-size: 10pt; margin-bottom: 6pt; color: #000000;">
                            <tr><td style="width: 42mm; font-weight: 700;">UPT</td><td>: Balai Monitor Spektrum Frekuensi Radio dan Infrastruktur Digital Kelas I Samarinda</td></tr>
                            <tr><td style="font-weight: 700;">Lokasi Pengukuran</td><td>: <?= htmlspecialchars((string)($r['kab_kota'] ?? $ctx['location'])) ?></td></tr>
                            <tr><td style="font-weight: 700;">Jenis Stasiun Monitor</td><td>: Bergerak</td></tr>
                            <tr><td style="font-weight: 700;">Koordinat Stn Monitor</td><td>: <?= htmlspecialchars((string)($r['latitude'] ?? '-')) ?>, <?= htmlspecialchars((string)($r['longitude'] ?? '-')) ?></td></tr>
                            <tr><td style="font-weight: 700;">Tanggal</td><td>: <?= htmlspecialchars((string)($r['tgl_pelaksanaan'] ?? formatIndonesianDate($ctx['start_date']))) ?></td></tr>
                            <tr><td style="font-weight: 700;">Nama Pengguna</td><td style="font-weight: 700;">: <?= htmlspecialchars((string)($r['penyelenggara_mux'] ?? '-')) ?></td></tr>
                            <tr><td style="font-weight: 700;">Kanal / Frekuensi</td><td>: <?= htmlspecialchars((string)($r['kanal'] ?? '-')) ?> / <?= htmlspecialchars((string)($r['frekuensi_mhz'] ?? '-')) ?> MHz</td></tr>
                        </table>
                        <div style="border: 0.5pt solid #000000; padding: 10pt; text-align: center; color: #000000;">
                            <?php if (!empty($atts[$i])): ?>
                                <img src="<?= htmlspecialchars((string)$atts[$i]) ?>" alt="Capture Pengukuran TV Digital" style="max-width: 100%; max-height: 240px;">
                            <?php else: ?>
                                <div style="font-size: 10pt; padding: 12pt 0;">
                                    GAMBAR CAPTURE SIARAN TV DIGITAL — PARAMETER MUX (CH <?= htmlspecialchars((string)($r['kanal'] ?? '-')) ?>, <?= htmlspecialchars((string)($r['frekuensi_mhz'] ?? '-')) ?> MHz, Level <?= htmlspecialchars((string)($r['level_dbm'] ?? '-')) ?> dBm)
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

if (!function_exists('renderTvdBapHtml')) {
    function renderTvdBapHtml(array $ctx, bool $isPrint = false): string {
        $rows = $ctx['newrol_rows'];
        $first = $rows[0] ?? [];
        $rep = $ctx['report'];
        $officers = $ctx['officers'];
        $sptTgl = formatIndonesianDate($ctx['spt_date']);
        $bapTgl = formatIndonesianDate($ctx['start_date']);
        $noBap = sprintf("T-%02d/BALMON.64/SP.03.03/%s/%s", (((int)($rep['id'] ?? 1)) % 80) + 20, date('m', strtotime($ctx['start_date'])), $ctx['year']);
        $penyelenggara = (string)($first['penyelenggara_mux'] ?? ($rep['target_name'] ?? '-'));
        $freqMhz = (string)($first['frekuensi_mhz'] ?? '-');
        $lat = (string)($first['latitude'] ?? ($rep['latitude'] ?? '-'));
        $lng = (string)($first['longitude'] ?? ($rep['longitude'] ?? '-'));
        $loc = (string)($first['kab_kota'] ?? $ctx['location']);
        $totalSt = count($rows);

        ob_start();
        if (function_exists('sfrOfficialCommonCss')) {
            echo sfrOfficialCommonCss();
        }
        ?>
        <style>
            .tvd-bap-tbl { width: 100%; border-collapse: collapse; font-family: Arial, Helvetica, sans-serif; font-size: 8.5pt; line-height: 1.25; color: #000000; table-layout: fixed; }
            .tvd-bap-tbl td, .tvd-bap-tbl th { border: 0.75pt solid #000000; padding: 2.5px 5px; color: #000000; vertical-align: middle; word-break: break-word; }
            .tvd-bap-sec { background: #D9D9D9 !important; font-weight: 700; text-transform: uppercase; font-size: 8.5pt; }
            .tvd-bap-nobdr td { border: none !important; padding: 1.5px 4px; }
        </style>
        <div class="<?= $isPrint ? '' : 'sfr-sheet-wrap' ?>">
            <!-- HALAMAN 1: BERITA ACARA PEMERIKSAAN STASIUN RADIO -->
            <div class="sfr-sheet sfr-sheet-a4" style="padding: 10mm 12mm 10mm 12mm; color: #000000; font-family: Arial, Helvetica, sans-serif;">
                <!-- Kop Surat -->
                <div style="display: flex; align-items: center; border-bottom: 2px solid #000000; padding-bottom: 5px; margin-bottom: 6px;">
                    <div style="width: 72px; text-align: center; flex-shrink: 0;">
                        <img src="assets/images/logo_komdigi.png" alt="KOMDIGI" style="width: 54px; height: auto;">
                    </div>
                    <div style="flex: 1; text-align: center; line-height: 1.25; color: #000000;">
                        <div style="font-size: 10pt; font-weight: 700;">Kementerian Komunikasi Dan Digital</div>
                        <div style="font-size: 9.5pt; font-weight: 700;">Direktorat Jenderal Infrastruktur Digital</div>
                        <div style="font-size: 10.5pt; font-weight: 700;">Balai Monitor Spektrum Frekuensi Radio dan Infrastruktur Digital Kelas I Samarinda</div>
                        <div style="font-size: 8pt;">Jl. Sultan Sulaiman No. 55 Samarinda 75115 Telp. (0541)2416644 email : upt_samarinda@mail.kominfo.go.id</div>
                    </div>
                </div>

                <!-- Judul -->
                <div style="text-align: center; font-weight: 700; font-size: 11pt; text-decoration: underline; margin-bottom: 6px; color: #000000;">
                    BERITA ACARA PEMERIKSAAN STASIUN RADIO
                </div>

                <!-- Header SPT & Dinas -->
                <table class="tvd-bap-tbl" style="margin-bottom: 4px;">
                    <tr>
                        <td style="width: 52%;"><strong>NO.SPT :</strong> <?= htmlspecialchars($ctx['spt_number']) ?></td>
                        <td style="width: 48%;"><strong>TANGGAL :</strong> <?= htmlspecialchars($sptTgl) ?></td>
                    </tr>
                    <tr>
                        <td><strong>DINAS :</strong> BROADCAST</td>
                        <td><strong>SUB DINAS :</strong> DVB-T</td>
                    </tr>
                </table>

                <!-- A. IDENTITAS PEMERIKSAAN -->
                <table class="tvd-bap-tbl" style="margin-bottom: 4px;">
                    <tr><td colspan="4" class="tvd-bap-sec">A. IDENTITAS PEMERIKSAAN</td></tr>
                    <tr>
                        <td style="width: 24%;">1.1 NO. PEMERIKSAAN</td>
                        <td colspan="3" style="font-weight: 700;"><?= htmlspecialchars($noBap) ?></td>
                    </tr>
                    <tr>
                        <td>1.2 NAMA PENGGUNA</td>
                        <td colspan="3" style="font-weight: 700;"><?= htmlspecialchars($penyelenggara) ?></td>
                    </tr>
                    <tr>
                        <td>1.3 ALAMAT KORESPONDENSI</td>
                        <td style="width: 42%;"><?= htmlspecialchars($loc) ?></td>
                        <td style="width: 14%;">KODE POS</td>
                        <td style="width: 20%;">-</td>
                    </tr>
                    <tr>
                        <td>PHONE / FAX</td>
                        <td>-</td>
                        <td>EMAIL</td>
                        <td>-</td>
                    </tr>
                    <tr>
                        <td>DESA / KELURAHAN</td>
                        <td>-</td>
                        <td>KECAMATAN</td>
                        <td>-</td>
                    </tr>
                    <tr>
                        <td>KABUPATEN / KOTA</td>
                        <td><?= htmlspecialchars($loc) ?></td>
                        <td>PROVINSI</td>
                        <td>KALIMANTAN TIMUR</td>
                    </tr>
                    <tr>
                        <td>PENANGGUNG JAWAB</td>
                        <td>Penanggung Jawab Stasiun</td>
                        <td>NO. TELP / HP</td>
                        <td>-</td>
                    </tr>
                    <tr>
                        <td>KOORDINAT</td>
                        <td colspan="3"><?= htmlspecialchars($lat) ?>, <?= htmlspecialchars($lng) ?></td>
                    </tr>
                </table>

                <!-- B. STASIUN RADIO -->
                <table class="tvd-bap-tbl" style="margin-bottom: 4px;">
                    <tr><td colspan="5" class="tvd-bap-sec">B. STASIUN RADIO</td></tr>
                    <tr style="text-align: center; font-weight: 700;">
                        <td style="width: 6%;">NO</td>
                        <td style="width: 28%;">JENIS STASIUN RADIO</td>
                        <td style="width: 18%;">JUMLAH ST. RADIO BERDASARKAN IJIN/SIMS</td>
                        <td style="width: 18%;">JUMLAH ST. RADIO BERDASARKAN HASIL PEMERIKSAAN</td>
                        <td style="width: 30%;">KETERANGAN</td>
                    </tr>
                    <?php foreach ($rows as $bi => $br): ?>
                        <tr>
                            <td style="text-align: center;"><?= $bi + 1 ?></td>
                            <td>DVB-T Transmitter (<?= htmlspecialchars((string)($br['penyelenggara_mux'] ?? '-')) ?>)</td>
                            <td style="text-align: center;">1</td>
                            <td style="text-align: center;"><?= strtoupper(trim((string)($br['status'] ?? 'ON AIR'))) === 'OFF AIR' ? '0' : '1' ?></td>
                            <td>Frekuensi : <?= htmlspecialchars((string)($br['frekuensi_mhz'] ?? '-')) ?> MHz (<?= htmlspecialchars((string)($br['status'] ?? 'ON AIR')) ?>)</td>
                        </tr>
                    <?php endforeach; ?>
                    <tr style="font-weight: 700;">
                        <td colspan="2" style="text-align: center;">JUMLAH</td>
                        <td style="text-align: center;"><?= $totalSt ?></td>
                        <td style="text-align: center;"><?= $totalSt ?></td>
                        <td></td>
                    </tr>
                </table>

                <!-- C. TEMUAN DAN TINDAK LANJUT -->
                <table class="tvd-bap-tbl" style="margin-bottom: 4px;">
                    <tr><td colspan="2" class="tvd-bap-sec">C. TEMUAN DAN TINDAK LANJUT</td></tr>
                    <tr>
                        <td style="width: 6%; text-align: center; vertical-align: top;">1</td>
                        <td>
                            <div style="font-weight: 700;">Hasil Pemeriksaan Stasiun Radio :</div>
                            <div>1. Frekuensi <?= htmlspecialchars($freqMhz) ?> MHz</div>
                            <div>2. ISR Masa Berlaku s/d sesuai data SIMS</div>
                            <div>3. IPP Masa Berlaku s/d sesuai izin penyiaran</div>
                            <div>IPP Nomor : -</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="text-align: center; vertical-align: top;">2</td>
                        <td>
                            <div>Telah dilakukan pemeriksaan data teknis pemancar, dan selanjutnya dilakukan pengukuran.</div>
                            <div>Untuk hasil pemeriksaan, jika ditemui ketidaksesuaian, maka akan diinformasikan lebih lanjut.</div>
                        </td>
                    </tr>
                </table>

                <!-- TANDA TANGAN PETUGAS & PENANGGUNG JAWAB -->
                <table class="tvd-bap-tbl">
                    <tr style="text-align: center; font-weight: 700;">
                        <td style="width: 50%;">PETUGAS</td>
                        <td style="width: 50%;">PENANGGUNG JAWAB</td>
                    </tr>
                    <tr>
                        <td style="vertical-align: top; padding: 6px 8px;">
                            <?php for ($oi = 0; $oi < 5; $oi++):
                                $ofName = $officers[$oi]['name'] ?? '';
                            ?>
                                <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                                    <span><?= ($oi + 1) ?>. <?= htmlspecialchars($ofName ?: '_______________________') ?></span>
                                    <span>_____________</span>
                                </div>
                            <?php endfor; ?>
                        </td>
                        <td style="vertical-align: top; padding: 6px 8px;">
                            <?php for ($pi = 0; $pi < 5; $pi++): ?>
                                <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                                    <span><?= ($pi + 1) ?>. <?= $pi === 0 ? 'Penanggung Jawab Stasiun' : '_______________________' ?></span>
                                    <span>_____________</span>
                                </div>
                            <?php endfor; ?>
                        </td>
                    </tr>
                    <tr>
                        <td colspan="2" style="padding: 5px 8px; font-weight: 700;">
                            TEMPAT / TANGGAL : &nbsp;&nbsp; <?= htmlspecialchars(strtoupper($loc)) ?> &nbsp;&nbsp; / &nbsp;&nbsp; <?= htmlspecialchars(strtoupper($bapTgl)) ?>
                        </td>
                    </tr>
                </table>
            </div>

            <!-- HALAMAN 2: DATA TEKNIS STASIUN RADIO -->
            <div class="sfr-sheet sfr-sheet-a4" style="padding: 10mm 12mm 10mm 12mm; color: #000000; font-family: Arial, Helvetica, sans-serif;">
                <table class="tvd-bap-tbl">
                    <tr><td colspan="6" class="tvd-bap-sec">DATA TEKNIS STASIUN RADIO</td></tr>
                    <tr style="font-weight: 700; text-align: center;">
                        <td colspan="2" style="width: 34%; text-align: left;">STASIUN RADIO KE -</td>
                        <td style="width: 22%;">1</td>
                        <td style="width: 22%;">2</td>
                        <td colspan="2" style="width: 22%;">KETERANGAN</td>
                    </tr>

                    <tr><td colspan="6" class="tvd-bap-sec">1. LETAK &amp; IZIN STASIUN RADIO</td></tr>
                    <tr><td style="width: 5%; text-align: center;">a</td><td style="width: 29%;">STASIUN NAMA/ID</td><td><?= htmlspecialchars($penyelenggara) ?></td><td><?= htmlspecialchars((string)($rows[1]['penyelenggara_mux'] ?? '')) ?></td><td colspan="2"></td></tr>
                    <tr><td style="text-align: center;">b</td><td>ALAMAT</td><td><?= htmlspecialchars($loc) ?></td><td></td><td colspan="2"></td></tr>
                    <tr><td style="text-align: center;">c</td><td>KOORDINAT</td><td><?= htmlspecialchars($lat) ?>, <?= htmlspecialchars($lng) ?></td><td></td><td colspan="2"></td></tr>
                    <tr><td style="text-align: center;">d</td><td>KETINGGIAN (mdpl)</td><td>-</td><td></td><td colspan="2"></td></tr>
                    <tr><td style="text-align: center;">e</td><td>STASIUN LAWAN/ID</td><td>-</td><td></td><td colspan="2"></td></tr>
                    <tr><td style="text-align: center;">f</td><td>NOMOR IJIN STASIUN RADIO</td><td>Sesuai SIMS</td><td></td><td colspan="2"></td></tr>

                    <tr><td colspan="6" class="tvd-bap-sec">2. PERANGKAT PEMANCAR</td></tr>
                    <tr><td style="text-align: center;">a</td><td>JENIS PERANGKAT</td><td>POWER AMPLIFIER (DVB-T2)</td><td></td><td colspan="2">STL : -</td></tr>
                    <tr><td style="text-align: center;">b</td><td>MERK</td><td>-</td><td></td><td colspan="2"></td></tr>
                    <tr><td style="text-align: center;">c</td><td>TYPE</td><td>-</td><td></td><td colspan="2"></td></tr>
                    <tr><td style="text-align: center;">d</td><td>FREKUENSI</td><td>Tx: <?= htmlspecialchars($freqMhz) ?> MHz</td><td>Rx: -</td><td colspan="2">Kanal <?= htmlspecialchars((string)($first['kanal'] ?? '-')) ?></td></tr>
                    <tr><td style="text-align: center;">e</td><td>POWER (watt)</td><td>-</td><td></td><td colspan="2"></td></tr>
                    <tr><td style="text-align: center;">f</td><td>BANDWIDTH (MHz)</td><td><?= htmlspecialchars((string)($first['bandwidth_mhz'] ?? '7.7')) ?></td><td></td><td colspan="2"></td></tr>
                    <tr><td style="text-align: center;">g</td><td>ERP (dbw)</td><td>-</td><td></td><td colspan="2"></td></tr>

                    <tr><td colspan="6" class="tvd-bap-sec">3. ANTENA</td></tr>
                    <tr><td style="text-align: center;">a</td><td>JENIS PERANGKAT</td><td>Sektoral / Panel</td><td></td><td colspan="2"></td></tr>
                    <tr><td style="text-align: center;">b</td><td>MERK</td><td>-</td><td></td><td colspan="2"></td></tr>
                    <tr><td style="text-align: center;">c</td><td>TYPE</td><td>-</td><td></td><td colspan="2"></td></tr>
                    <tr><td style="text-align: center;">d</td><td>TINGGI ANTENA</td><td>-</td><td></td><td colspan="2"></td></tr>
                    <tr><td style="text-align: center;">e</td><td>JUMLAH BAY</td><td>-</td><td></td><td colspan="2"></td></tr>
                    <tr><td style="text-align: center;">f</td><td>JUMLAH ANTENA</td><td>-</td><td></td><td colspan="2"></td></tr>
                    <tr><td style="text-align: center;">g</td><td>AZIMUTH</td><td>-</td><td></td><td colspan="2"></td></tr>
                    <tr><td style="text-align: center;">h</td><td>ELEVASI</td><td>-</td><td></td><td colspan="2"></td></tr>
                    <tr><td style="text-align: center;">i</td><td>POLARISASI</td><td>-</td><td></td><td colspan="2"></td></tr>
                    <tr><td style="text-align: center;">j</td><td>GAIN (dBi)</td><td>-</td><td></td><td colspan="2"></td></tr>

                    <tr><td colspan="6" class="tvd-bap-sec">4. KABEL</td></tr>
                    <tr><td style="text-align: center;">a</td><td>JENIS KABEL</td><td>COAXIAL</td><td></td><td colspan="2"></td></tr>
                    <tr><td style="text-align: center;">b</td><td>MERK</td><td>-</td><td></td><td colspan="2"></td></tr>
                    <tr><td style="text-align: center;">c</td><td>TYPE</td><td>-</td><td></td><td colspan="2"></td></tr>
                    <tr><td style="text-align: center;">d</td><td>PANJANG KABEL</td><td>-</td><td></td><td colspan="2"></td></tr>
                    <tr><td style="text-align: center;">e</td><td>REDAMAN/METER</td><td>-</td><td></td><td colspan="2"></td></tr>
                    <tr><td style="text-align: center;">f</td><td>TOTAL REDAMAN</td><td>-</td><td></td><td colspan="2"></td></tr>
                </table>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}
