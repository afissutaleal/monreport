<?php
// includes/universal_official_docs_helper.php
// Renderer dokumen resmi bergaya seragam Monitoring SFR (0. Disposisi, 1. Nodin Kabalmon, 2. Nodin Katim, 3. Laporan, 4. Lampiran)
// untuk seluruh kategori kegiatan monitoring selain SFR (1) dan TV Digital (4).

if (!function_exists('univExtractOfficialContext')) {
    function univExtractOfficialContext(PDO $pdo, array $report, ?array $ndKatimData = null, ?array $ndKabalmonData = null): array {
        $tech = json_decode($report['technical_data'] ?? '{}', true) ?: [];
        $spt = $tech['spt_data'] ?? [];
        $catName = trim((string)($report['category_name'] ?? 'Kegiatan Monitoring Spektrum Frekuensi Radio'));
        $location = trim((string)($spt['kab_kota'] ?? ($report['location'] ?? 'Kalimantan Timur')));
        if ($location === '') $location = 'Kalimantan Timur';

        $startDate = trim((string)($spt['start_date'] ?? ($report['date_monitored'] ?? date('Y-m-d'))));
        $endDate = trim((string)($spt['end_date'] ?? $startDate));
        $year = (int)date('Y', strtotime($startDate ?: date('Y-m-d')));

        $sptNumber = trim((string)($spt['spt_number'] ?? ($ndKabalmonData['spt_number'] ?? '')));
        $sptDate = trim((string)($spt['spt_date'] ?? ($ndKabalmonData['spt_date'] ?? $startDate)));
        if ($sptNumber === '') {
            $sptNumber = '-/BALMON.64/KP.01.06/' . date('m/Y', strtotime($startDate));
        }

        $officers = $tech['officers'] ?? [];
        $ketuaTimPelaksana = $report['officer_name'] ?? 'Ketua Tim Pelaksana';
        if (!empty($officers[0]['name'])) {
            $ketuaTimPelaksana = $officers[0]['name'];
        }

        $stations = $tech['stations'] ?? (!empty($tech['station']) ? [$tech['station']] : []);
        $kopPath = 'assets/images/templates_sfr/kabalmon_image1.jpeg';
        if (!file_exists(__DIR__ . '/../' . $kopPath)) {
            $kopPath = 'templates/laporan_kegiatan/04_tv_digital/KOP Balmon Samarinda_Komdigi.jpeg';
        }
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
        $halText = 'Laporan Hasil Kegiatan ' . $catName . ' di ' . $location;
        $hfMonths = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
        $hfPeriod = ($hfMonths[(int)date('n', strtotime($startDate ?: 'now'))] ?? date('F')) . ' ' . $year;

        return [
            'report' => $report,
            'tech' => $tech,
            'category_id' => (int)($report['category_id'] ?? 0),
            'hf_period' => $hfPeriod,
            'category_name' => $catName,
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
            'no_agenda' => $report['report_code'] ?? ('MON-' . $year),
            'nd_nomor' => $ndNomor,
            'hal_katim' => $halText,
            'hal_kabalmon' => $halText,
            'nd_kabalmon' => $ndKabalmonData ?: [],
            'nd_katim' => $ndKatimData ?: [],
            'officers' => $officers,
            'ketua_tim_pelaksana' => $ketuaTimPelaksana,
            'katim_name' => $katimName,
            'kabalmon_name' => $kabalmonName,
            'is_katim_tte' => !empty($report['katim_verified_at']),
            'is_kabalmon_tte' => !empty($report['kabalmon_verified_at']),
            'stations' => $stations,
            'kop_path' => $kopPath,
        ];
    }
}

if (!function_exists('renderUnivNotaDinasKabalmonHtml')) {
    function renderUnivNotaDinasKabalmonHtml(array $ctx, bool $isPrint = false): string {
        $loc = htmlspecialchars($ctx['location']);
        $catName = htmlspecialchars($ctx['category_name']);
        $tglRange = formatIndonesianDate($ctx['start_date']) . ' s/d ' . formatIndonesianDate($ctx['end_date']);
        $sptTgl = formatIndonesianDate($ctx['spt_date']);
        $ndTgl = formatIndonesianDate($ctx['nd_date']);
        $kabalmonSig = json_decode((string)($ctx['report']['kabalmon_signature'] ?? '{}'), true) ?: [];
        $token = $kabalmonSig['token'] ?? '';

        ob_start();
        if (function_exists('sfrOfficialCommonCss')) echo sfrOfficialCommonCss();
        ?>
        <div class="<?= $isPrint ? '' : 'sfr-sheet-wrap' ?>">
            <div class="sfr-sheet sfr-sheet-a4 sfr-sheet-nodin-kbm" style="color: #000000;">
                <div style="margin: -18mm -16mm 10px -16mm; text-align: center;">
                    <img src="<?= htmlspecialchars($ctx['kop_path']) ?>" alt="Kop Surat Balmon Samarinda" style="width: 100%; max-width: 196mm; height: auto; display: block; margin: 0 auto;">
                </div>
                <div style="text-align: center; margin-top: 6px; color: #000000;">
                    <div style="font-family: Arial, Helvetica, sans-serif; font-size: 14pt; font-weight: 700; text-decoration: underline; line-height: 1.2;">NOTA DINAS</div>
                    <div style="font-family: Arial, Helvetica, sans-serif; font-size: 12pt; margin-top: 6pt; line-height: 1.2;">
                        Nomor : <?= str_replace(' ', '&nbsp;', htmlspecialchars($ctx['nd_nomor'])) ?>
                    </div>
                </div>
                <div style="margin-top: 18pt; color: #000000;">
                    <?php $isHf = ((int)($ctx['category_id'] ?? 0) === 5); ?>
                    <table class="sfr-nodin-meta" style="color: #000000;">
                        <tr><td style="width: 31mm;">Kepada Yth.</td><td style="width: 6.5mm;">:</td><td><?= $isHf ? 'Kepala Balai Monitor SFR dan Infrastruktur Digital Kelas II Merauke' : 'Direktur Pengendalian Infrastruktur Digital' ?></td></tr>
                        <tr><td>Dari</td><td>:</td><td><?= $isHf ? 'Kepala Balai Monitor SFR dan Infrastruktur Digital Kelas I Samarinda' : 'Kepala Balai Monitor SFR &amp; Infradigi Kelas I Samarinda' ?></td></tr>
                        <tr><td>Hal</td><td>:</td><td style="text-align: justify;"><?= $isHf ? ('Laporan Monitoring HF Internasional MSPA-Samarinda Bulan ' . htmlspecialchars($ctx['hf_period'])) : htmlspecialchars($ctx['hal_kabalmon']) ?></td></tr>
                        <tr><td>Klasifikasi</td><td>:</td><td><?= $isHf ? '-' : 'Biasa' ?></td></tr>
                        <tr><td>Tanggal</td><td>:</td><td><?= htmlspecialchars($ndTgl) ?></td></tr>
                        <tr><td>Lampiran</td><td>:</td><td>1 (satu) berkas</td></tr>
                    </table>
                    <hr class="sfr-nodin-divider">
                </div>
                <p style="text-align: justify; text-indent: 17.5mm; margin: 14pt 0 6pt 0; color: #000000; font-size: 12pt; line-height: 1.5;">
                    <?php if ($isHf): ?>
                        Memperhatikan program monitoring BR-ITU pada pita frekuensi 2250 &ndash; 28000 kHz dan program monitoring HF Nasional, bersama ini perkenankanlah kami menyampaikan laporan Monitoring HF Internasional MSPA-Samarinda bulan <?= htmlspecialchars($ctx['hf_period']) ?>.
                    <?php else: ?>
                        Berdasarkan Program Kerja TA. <?= (int)$ctx['year'] ?> dan Surat Tugas Nomor : <?= htmlspecialchars($ctx['spt_number']) ?> tanggal <?= htmlspecialchars($sptTgl) ?> telah dilaksanakan Kegiatan <?= $catName ?> tanggal <?= htmlspecialchars($tglRange) ?> di <?= $loc ?>. Bersama ini disampaikan laporan hasil kegiatan tersebut.
                    <?php endif; ?>
                </p>
                <p style="text-align: justify; text-indent: 17.5mm; margin: 0 0 18pt 0; color: #000000; font-size: 12pt; line-height: 1.5;">
                    Demikian disampaikan, atas perhatiannya diucapkan terima kasih.
                </p>
                <div style="display: flex; justify-content: flex-end; align-items: flex-start; margin-top: 10pt; color: #000000;">
                    <div style="width: 72mm; text-align: center; font-size: 12pt; line-height: 1.15; margin-top: 6pt; color: #000000;">
                        <div>Kepala Balai,</div>
                        <?php if ($token !== '' && function_exists('renderQrCodeSvg')): ?>
                            <div style="margin: 10px auto;"><?= renderQrCodeSvg($token, 62) ?></div>
                        <?php elseif ($ctx['is_kabalmon_tte']): ?>
                            <div style="margin: 14px auto; font-size: 9pt; border: 1px solid #000; display: inline-block; padding: 3px 8px;">TTE BSrE Sah</div>
                        <?php else: ?>
                            <div style="height: 68px;"></div>
                        <?php endif; ?>
                        <?php $kbmNoGelar = trim((string)preg_replace(['/^(?:(?:Prof|Dr|Drs|Dra|Ir|H|Hj)\.\s*)+/iu', '/,\s*(?:S\.|M\.|A\.Md|B\.|Ph\.D|ST\b|MT\b|SE\b|SH\b|MM\b|MSc\b|Drs?\b).*$/iu'], '', (string)$ctx['kabalmon_name'])); ?>
                        <div><?= htmlspecialchars($kbmNoGelar) ?></div>
                    </div>
                </div>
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

if (!function_exists('renderUnivNotaDinasKatimHtml')) {
    function renderUnivNotaDinasKatimHtml(array $ctx, bool $isPrint = false): string {
        $loc = htmlspecialchars($ctx['location']);
        $catName = htmlspecialchars($ctx['category_name']);
        $tglRange = formatIndonesianDate($ctx['start_date']) . ' s/d ' . formatIndonesianDate($ctx['end_date']);
        $ndTgl = formatIndonesianDate($ctx['nd_date']);
        $katimSig = json_decode((string)($ctx['report']['katim_signature'] ?? '{}'), true) ?: [];
        $token = $katimSig['token'] ?? '';

        ob_start();
        if (function_exists('sfrOfficialCommonCss')) echo sfrOfficialCommonCss();
        ?>
        <div class="<?= $isPrint ? '' : 'sfr-sheet-wrap' ?>">
            <div class="sfr-sheet sfr-sheet-letter sfr-sheet-nodin-ktm nota-dinas-container" style="color: #000000;">
                <div style="text-align: center; margin-bottom: 18pt;">
                    <div style="font-family: Arial, Helvetica, sans-serif; font-size: 14pt; font-weight: 700; text-decoration: underline; line-height: 1.2;">NOTA DINAS</div>
                </div>
                <?php $isHf = ((int)($ctx['category_id'] ?? 0) === 5); ?>
                <table class="sfr-nodin-meta" style="color: #000000;">
                    <tr><td style="width: 31mm;">Kepada Yth.</td><td style="width: 6.5mm;">:</td><td><?= $isHf ? 'Kepala Balai Monitor SFR dan Infrastruktur Digital Kelas I Samarinda' : 'Kepala Balai Monitor SFR &amp; ID Kelas I Samarinda' ?></td></tr>
                    <tr><td>Dari</td><td>:</td><td><?= $isHf ? 'Ketua Tim Kerja Montib SFR dan APT Balmon Samarinda' : 'Ketua Tim Kerja Monitoring dan Penertiban SFR/APT' ?></td></tr>
                    <tr><td>Hal</td><td>:</td><td style="text-align: justify;"><?= $isHf ? ('Laporan Monitoring HF Internasional MSPA-Samarinda Bulan ' . htmlspecialchars($ctx['hf_period'])) : htmlspecialchars($ctx['hal_katim']) ?></td></tr>
                    <tr><td>Tanggal</td><td>:</td><td><?= htmlspecialchars($ndTgl) ?></td></tr>
                    <tr><td>Lampiran</td><td>:</td><td>1 (satu) berkas</td></tr>
                </table>
                <hr class="sfr-nodin-divider">
                <p style="text-align: justify; text-indent: 17.5mm; margin: 14pt 0 8pt 0; color: #000000;">
                    <?php if ($isHf): ?>
                        Memperhatikan program monitoring BR-ITU pada pita frekuensi 2250 &ndash; 28000 kHz dan program monitoring HF Nasional, bersama ini perkenankanlah kami menyampaikan laporan Monitoring HF Internasional MSPA-Samarinda bulan <?= htmlspecialchars($ctx['hf_period']) ?>.
                    <?php else: ?>
                        Berdasarkan Program Kerja TA. <?= (int)$ctx['year'] ?> dan Surat Tugas Nomor : <?= htmlspecialchars($ctx['spt_number']) ?> tanggal <?= htmlspecialchars(formatIndonesianDate($ctx['spt_date'])) ?> telah dilaksanakan Kegiatan <?= $catName ?> tanggal <?= htmlspecialchars($tglRange) ?> di <?= $loc ?>. Bersama ini disampaikan laporan hasil kegiatan tersebut.
                    <?php endif; ?>
                </p>
                <p style="text-align: justify; text-indent: 17.5mm; margin: 0 0 28pt 0; color: #000000;">
                    Demikian disampaikan, atas perhatiannya diucapkan terima kasih.
                </p>
                <div style="margin-left: 66mm; text-align: center; font-size: 12pt; line-height: 1.15; color: #000000;">
                    <div>Ketua Tim Kerja Monitoring dan Penertiban Spektrum Frekuensi Radio dan Alat dan/atau Perangkat Telekomunikasi</div>
                    <?php if ($token !== '' && function_exists('renderQrCodeSvg')): ?>
                        <div style="margin: 12px auto;"><?= renderQrCodeSvg($token, 64) ?></div>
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

if (!function_exists('renderUnivLaporanHtml')) {
    function renderUnivLaporanHtml(array $ctx, bool $isPrint = false): string {
        $rep = $ctx['report'];
        $loc = htmlspecialchars($ctx['location']);
        $locUpper = htmlspecialchars(strtoupper($ctx['location']));
        $catUpper = htmlspecialchars(strtoupper($ctx['category_name']));
        $tglRangeUpper = htmlspecialchars(strtoupper(formatIndonesianDate($ctx['start_date']) . ' S/D ' . formatIndonesianDate($ctx['end_date'])));
        $officers = $ctx['officers'];
        $stations = $ctx['stations'];
        $logoPath = file_exists(__DIR__ . '/../assets/images/templates_sfr/laporan_image1.png') ? 'assets/images/templates_sfr/laporan_image1.png' : 'assets/images/logo_komdigi.png';

        ob_start();
        if (function_exists('sfrOfficialCommonCss')) echo sfrOfficialCommonCss();
        ?>
        <div class="<?= $isPrint ? '' : 'sfr-sheet-wrap' ?>">
            <!-- HALAMAN 1: COVER RESMI -->
            <div class="sfr-sheet sfr-sheet-a4" style="padding: 28mm 25mm 24mm 28mm; text-align: center; justify-content: space-between; color: #000000;">
                <div style="margin-top: 12mm; font-family: Arial, Helvetica, sans-serif; font-size: 14pt; font-weight: 700; line-height: 1.45; color: #000000;">
                    <div>LAPORAN</div>
                    <div>HASIL PELAKSANAAN KEGIATAN</div>
                    <div><?= $catUpper ?></div>
                    <div style="margin-top: 8pt;">DI <?= $locUpper ?></div>
                    <div>TANGGAL <?= $tglRangeUpper ?></div>
                </div>
                <div style="margin: 22mm auto;">
                    <img src="<?= htmlspecialchars($logoPath) ?>" alt="Logo Komdigi" style="width: 34mm; height: auto; object-fit: contain;">
                </div>
                <div style="margin-bottom: 10mm; font-family: Arial, Helvetica, sans-serif; font-size: 12pt; font-weight: 700; line-height: 1.45; color: #000000;">
                    <div>KEMENTERIAN KOMUNIKASI DAN DIGITAL RI</div>
                    <div>DIREKTORAT JENDERAL INFRASTRUKTUR DIGITAL</div>
                    <div>BALAI MONITOR SPEKTRUM FREKUENSI RADIO DAN INFRASTRUKTUR DIGITAL KELAS I SAMARINDA</div>
                    <div><?= (int)$ctx['year'] ?></div>
                </div>
            </div>

            <!-- HALAMAN 2: DAFTAR ISI -->
            <div class="sfr-sheet sfr-sheet-a4" style="padding: 25mm 24mm 22mm 28mm; font-family: Arial, Helvetica, sans-serif; font-size: 12pt; line-height: 1.5; color: #000000;">
                <div style="text-align: center; font-weight: 700; font-size: 14pt; text-decoration: underline; margin-bottom: 14pt;">DAFTAR ISI</div>
                <div class="d-flex"><strong>DAFTAR ISI</strong><span class="flex-grow-1 mx-2 border-bottom border-dotted"></span><span>1</span></div>
                <div class="d-flex mt-1"><strong>BAB I. PENDAHULUAN</strong><span class="flex-grow-1 mx-2 border-bottom border-dotted"></span><span>2</span></div>
                <div class="d-flex ps-3"><span>1.1 Umum / 1.2 Maksud dan Tujuan / 1.3 Ruang Lingkup / 1.4 Dasar Pelaksanaan</span><span class="flex-grow-1 mx-2 border-bottom border-dotted"></span><span>2–3</span></div>
                <div class="d-flex mt-1"><strong>BAB II. PELAKSANAAN KEGIATAN</strong><span class="flex-grow-1 mx-2 border-bottom border-dotted"></span><span>4</span></div>
                <div class="d-flex ps-3"><span>2.1 Petugas Pelaksana / 2.2 Peralatan / 2.3 Tata Cara Pelaksanaan</span><span class="flex-grow-1 mx-2 border-bottom border-dotted"></span><span>4</span></div>
                <div class="d-flex mt-1"><strong>BAB III. HASIL PELAKSANAAN KEGIATAN</strong><span class="flex-grow-1 mx-2 border-bottom border-dotted"></span><span>5</span></div>
                <div class="d-flex mt-1"><strong>BAB IV. KESIMPULAN DAN SARAN</strong><span class="flex-grow-1 mx-2 border-bottom border-dotted"></span><span>6</span></div>
                <div class="d-flex mt-1"><strong>BAB V. PENUTUP</strong><span class="flex-grow-1 mx-2 border-bottom border-dotted"></span><span>7</span></div>
                <div class="d-flex mt-1"><strong>LAMPIRAN</strong><span class="flex-grow-1 mx-2 border-bottom border-dotted"></span><span>8</span></div>
            </div>

            <!-- HALAMAN 3+: ISI LAPORAN -->
            <div class="sfr-sheet sfr-sheet-a4" style="padding: 25mm 24mm 22mm 28mm; height: auto !important; min-height: 297mm; max-height: none !important; overflow: visible !important; color: #000000; font-family: Arial, Helvetica, sans-serif; font-size: 12pt; line-height: 1.5;">
                <h6 class="fw-bold text-uppercase mb-2" style="font-size: 12pt; color: #000000;">BAB I. PENDAHULUAN</h6>
                <p class="sfr-laporan-p fw-bold" style="line-height: 1.5;">1.1 Umum</p>
                <p class="sfr-laporan-p" style="text-indent: 12.7mm; line-height: 1.5;">Balai Monitor Spektrum Frekuensi Radio dan Infrastruktur Digital Kelas I Samarinda mempunyai tugas melaksanakan pengawasan dan pengendalian di bidang penggunaan spektrum frekuensi radio dan infrastruktur digital. Salah satu kegiatan yang dilaksanakan adalah <?= htmlspecialchars($ctx['category_name']) ?>.</p>
                <p class="sfr-laporan-p fw-bold" style="line-height: 1.5;">1.2 Maksud dan Tujuan</p>
                <ol class="sfr-laporan-ol" style="line-height: 1.5;">
                    <li>Melaksanakan pengawasan dan pengendalian teknis sesuai ketentuan perundang-undangan yang berlaku;</li>
                    <li>Memastikan kepatuhan penggunaan spektrum frekuensi radio serta kelayakan perangkat telekomunikasi di wilayah layanan <?= $loc ?>.</li>
                </ol>
                <p class="sfr-laporan-p fw-bold" style="line-height: 1.5;">1.3 Dasar Pelaksanaan</p>
                <ol class="sfr-laporan-ol" style="line-height: 1.5;">
                    <li>Undang-Undang Nomor 36 Tahun 1999 tentang Telekomunikasi jo. Undang-Undang Nomor 6 Tahun 2023;</li>
                    <li>Peraturan Pemerintah Nomor 53 Tahun 2000 tentang Penggunaan Spektrum Frekuensi Radio dan Orbit Satelit;</li>
                    <li>Surat Tugas Kepala Balai Monitor SFR Kelas I Samarinda Nomor: <?= htmlspecialchars($ctx['spt_number']) ?> tanggal <?= htmlspecialchars(formatIndonesianDate($ctx['spt_date'])) ?>.</li>
                </ol>

                <h6 class="fw-bold text-uppercase mt-3 mb-2" style="font-size: 12pt; color: #000000;">BAB II. PELAKSANAAN KEGIATAN</h6>
                <p class="sfr-laporan-p fw-bold" style="line-height: 1.5;">2.1 Petugas Pelaksana</p>
                <?php if (!empty($officers)): ?>
                    <ol class="sfr-laporan-ol" style="line-height: 1.5;">
                        <?php foreach ($officers as $of): ?>
                            <li><?= htmlspecialchars((string)($of['name'] ?? '-')) ?></li>
                        <?php endforeach; ?>
                    </ol>
                <?php else: ?>
                    <p class="sfr-laporan-p" style="line-height: 1.5;">Tim Pelaksana Balai Monitor SFR Kelas I Samarinda (<?= htmlspecialchars($rep['officer_name'] ?? '-') ?>).</p>
                <?php endif; ?>

                <h6 class="fw-bold text-uppercase mt-3 mb-2" style="font-size: 12pt; color: #000000;">BAB III. HASIL PELAKSANAAN KEGIATAN</h6>
                <table class="sfr-rekap-tbl mb-3" style="color: #000000;">
                    <thead>
                        <tr>
                            <th style="width: 6%;">No</th>
                            <th style="width: 34%;">Objek / Target Kegiatan</th>
                            <th style="width: 18%;">Frekuensi / Kanal</th>
                            <th style="width: 22%;">Lokasi</th>
                            <th style="width: 20%;">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($stations)): ?>
                            <?php foreach ($stations as $si => $st): ?>
                                <tr>
                                    <td style="text-align: center;"><?= $si + 1 ?></td>
                                    <td><?= htmlspecialchars((string)($st['penyelenggara'] ?? ($st['client_name'] ?? ($st['station_name'] ?? ($rep['target_name'] ?? '-'))))) ?></td>
                                    <td style="text-align: center;"><?= htmlspecialchars((string)($st['measured_frequency'] ?? ($st['isr_frequency'] ?? ($rep['frequency'] ?? '-')))) ?></td>
                                    <td><?= htmlspecialchars((string)($st['kab_kota'] ?? $loc)) ?></td>
                                    <td style="text-align: center;"><?= htmlspecialchars((string)($st['status_kepatuhan'] ?? ($st['status'] ?? 'Sesuai Ketentuan'))) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td style="text-align: center;">1</td>
                                <td><?= htmlspecialchars((string)($rep['target_name'] ?? '-')) ?></td>
                                <td style="text-align: center;"><?= htmlspecialchars((string)($rep['frequency'] ?? '-')) ?></td>
                                <td><?= $loc ?></td>
                                <td style="text-align: center;">Terlaksana</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>

                <h6 class="fw-bold text-uppercase mt-3 mb-2" style="font-size: 12pt; color: #000000;">BAB IV. KESIMPULAN DAN PENUTUP</h6>
                <p class="sfr-laporan-p" style="text-indent: 12.7mm; line-height: 1.5;">Kegiatan <?= htmlspecialchars($ctx['category_name']) ?> di <?= $loc ?> pada tanggal <?= htmlspecialchars(formatIndonesianDate($ctx['start_date']) . ' s/d ' . formatIndonesianDate($ctx['end_date'])) ?> telah dilaksanakan dengan baik dan hasilnya terlampir dalam dokumen ini.</p>

                <div style="margin-left: 88mm; margin-top: 14pt; font-size: 12pt; line-height: 1.35; color: #000000;">
                    <div>Samarinda, <?= htmlspecialchars(formatIndonesianDate($ctx['nd_date'])) ?></div>
                    <div style="margin-bottom: 6pt;">Pelaksana Kegiatan,</div>
                    <div style="margin-top: 14pt;"><?= htmlspecialchars($ctx['ketua_tim_pelaksana']) ?></div>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

if (!function_exists('renderHfItuLampiranHtml')) {
    function renderHfItuLampiranHtml(array $ctx, bool $isPrint = false): string {
        $tech = $ctx['tech'];
        $rep = $ctx['report'];
        $hfMonthsUpper = [
            1 => 'JANUARI', 2 => 'FEBRUARI', 3 => 'MARET', 4 => 'APRIL',
            5 => 'MEI', 6 => 'JUNI', 7 => 'JULI', 8 => 'AGUSTUS',
            9 => 'SEPTEMBER', 10 => 'OKTOBER', 11 => 'NOVEMBER', 12 => 'DESEMBER'
        ];
        $startTs = strtotime((string)($ctx['start_date'] ?: ($rep['date_monitored'] ?? 'now')));
        $monthNum = (int)date('n', $startTs);
        $dayNum = (int)date('j', $startTs);
        $hfMonthUpper = $hfMonthsUpper[$monthNum] ?? strtoupper(date('F', $startTs));
        $year = (int)$ctx['year'];

        $logoPath = file_exists(__DIR__ . '/../assets/images/logo_komdigi.png')
            ? 'assets/images/logo_komdigi.png'
            : 'assets/images/kop_komdigi_header.jpg';

        $katimSig = json_decode((string)($rep['katim_signature'] ?? '{}'), true) ?: [];
        $katimToken = $katimSig['token'] ?? '';
        $katimNoGelar = trim((string)preg_replace(
            ['/^(?:(?:Prof|Dr|Drs|Dra|Ir|H|Hj)\.\s*)+/iu', '/,\s*(?:S\.|M\.|A\.Md|B\.|Ph\.D|ST\b|MT\b|SE\b|SH\b|MM\b|MSc\b|Drs?\b).*$/iu'],
            '',
            (string)$ctx['katim_name']
        ));
        $ttdDate = formatIndonesianDate($ctx['nd_date']);

        $rawRows = [];
        foreach (['hf_rows', 'itu_rows', 'raw_rows', 'stations'] as $key) {
            if (!empty($tech[$key]) && is_array($tech[$key])) {
                $rawRows = $tech[$key];
                break;
            }
        }

        // Helper untuk normalisasi satu baris data ITU 23 kolom
        $ituRows = [];
        if (!empty($rawRows)) {
            foreach ($rawRows as $r) {
                if (!is_array($r)) continue;
                $emisiRaw = (string)($r['kelas_emisi'] ?? ($r['emission_mode'] ?? ''));
                $kelasEmisi = $emisiRaw;
                if (preg_match('/^([A-Z0-9]{3})/i', trim($emisiRaw), $m)) {
                    $kelasEmisi = strtoupper($m[1]);
                }
                $lebarBand = (string)($r['lebar_band'] ?? ($r['bandwidth'] ?? ''));
                if ($lebarBand === '' && $kelasEmisi === 'J3E') $lebarBand = '2K70E';
                elseif ($lebarBand === '' && $kelasEmisi === 'A3E') $lebarBand = '9K00E';

                $ituRows[] = [
                    'ad' => (string)($r['ad'] ?? 'INS'),
                    'stasiun_monitor' => (string)($r['stasiun_monitor'] ?? 'MSPA-SAMARINDA'),
                    'frekuensi_khz' => (string)($r['frekuensi_khz'] ?? ($r['frequency'] ?? ($r['measured_frequency'] ?? ''))),
                    'tanggal' => (string)($r['tanggal'] ?? ($r['day'] ?? $dayNum)),
                    'bulan' => (string)($r['bulan'] ?? ($r['month'] ?? $monthNum)),
                    'mulai' => (string)($r['mulai'] ?? ($r['start_utc'] ?? '')),
                    'akhir' => (string)($r['akhir'] ?? ($r['end_utc'] ?? '')),
                    'kuat_medan' => (string)($r['kuat_medan'] ?? ($r['field_strength'] ?? ($r['level'] ?? ''))),
                    'identifikasi' => (string)($r['identifikasi'] ?? ($r['observed_stations'] ?? ($r['station_name'] ?? ($r['client_name'] ?? '')))),
                    'administrasi_termonitor' => (string)($r['administrasi_termonitor'] ?? ($r['admin'] ?? '')),
                    'kelas_stasiun' => (string)($r['kelas_stasiun'] ?? ($r['station_class'] ?? '')),
                    'lebar_band' => $lebarBand,
                    'kelas_emisi' => $kelasEmisi,
                    'long_deg' => (string)($r['long_deg'] ?? ''),
                    'ew' => (string)($r['ew'] ?? ''),
                    'long_min' => (string)($r['long_min'] ?? ''),
                    'lat_deg' => (string)($r['lat_deg'] ?? ''),
                    'ns' => (string)($r['ns'] ?? ''),
                    'lat_min' => (string)($r['lat_min'] ?? ''),
                    'north_bearing' => (string)($r['north_bearing'] ?? ($r['direction_finding_azimuth'] ?? '')),
                    'akurasi' => (string)($r['akurasi'] ?? ''),
                    'tidak_sesuai_rr' => (string)($r['tidak_sesuai_rr'] ?? ''),
                    'informasi_tambahan' => (string)($r['informasi_tambahan'] ?? ($r['recommendation'] ?? ($r['notes'] ?? ''))),
                ];
            }
        } else {
            // Fallback dari field form kategori 5 jika belum ada data tabel baris per frekuensi
            $emisiRaw = (string)($tech['emission_mode'] ?? '');
            $kelasEmisi = '';
            if (preg_match('/^([A-Z0-9]{3})/i', trim($emisiRaw), $m)) {
                $kelasEmisi = strtoupper($m[1]);
            }
            $lebarBand = ($kelasEmisi === 'J3E') ? '2K70E' : (($kelasEmisi === 'A3E') ? '9K00E' : '');

            $utcRaw = (string)($tech['utc_time'] ?? '');
            $mulai = '';
            if (preg_match('/(\d{2})[:.]?(\d{2})\s*UTC/i', $utcRaw, $um)) {
                $mulai = $um[1] . $um[2];
            }

            $notesParts = array_filter([
                trim((string)($tech['signal_characteristics'] ?? '')),
                trim((string)($tech['interference_detected'] ?? '')) !== '' && trim((string)($tech['interference_detected'] ?? '')) !== 'Nihil / Bersih'
                    ? 'Gangguan: ' . trim((string)$tech['interference_detected'])
                    : '',
                trim((string)($tech['recommendation'] ?? '')),
            ]);

            $ituRows[] = [
                'ad' => 'INS',
                'stasiun_monitor' => 'MSPA-SAMARINDA',
                'frekuensi_khz' => (string)($rep['frequency'] ?? ''),
                'tanggal' => (string)$dayNum,
                'bulan' => (string)$monthNum,
                'mulai' => $mulai,
                'akhir' => '',
                'kuat_medan' => '',
                'identifikasi' => (string)($tech['observed_stations'] ?? ''),
                'administrasi_termonitor' => '',
                'kelas_stasiun' => '',
                'lebar_band' => $lebarBand,
                'kelas_emisi' => $kelasEmisi,
                'long_deg' => '',
                'ew' => '',
                'long_min' => '',
                'lat_deg' => '',
                'ns' => '',
                'lat_min' => '',
                'north_bearing' => (string)($tech['direction_finding_azimuth'] ?? ''),
                'akurasi' => '',
                'tidak_sesuai_rr' => (isset($tech['interference_detected']) && $tech['interference_detected'] === 'Penggunaan Ilegal Kanal Darurat') ? 'X' : '',
                'informasi_tambahan' => implode(' | ', $notesParts),
            ];
        }

        ob_start();
        if (function_exists('sfrOfficialCommonCss')) echo sfrOfficialCommonCss();
        ?>
        <style>
            .hf-itu-sheet {
                font-family: Arial, Helvetica, sans-serif;
                color: #000000;
                padding: 8mm 8mm 10mm 8mm !important;
                min-height: 190mm !important;
                height: auto !important;
                max-height: none !important;
                overflow: visible !important;
            }
            .hf-itu-kop {
                display: flex;
                align-items: center;
                justify-content: space-between;
                border-bottom: 1.5px solid #000000;
                padding-bottom: 4px;
                margin-bottom: 3px;
            }
            .hf-itu-kop-logo {
                width: 34mm;
                text-align: center;
            }
            .hf-itu-kop-logo img {
                height: 15mm;
                width: auto;
                object-fit: contain;
            }
            .hf-itu-kop-text {
                flex: 1;
                text-align: center;
                line-height: 1.2;
            }
            .hf-itu-kop-spacer {
                width: 34mm;
            }
            .hf-itu-title {
                text-align: center;
                font-weight: 700;
                font-size: 8.5pt;
                letter-spacing: 0.2px;
                padding: 3px 0;
                border-top: 1px solid #000000;
                border-left: 1px solid #000000;
                border-right: 1px solid #000000;
                background: #FFFFFF;
            }
            .hf-itu-table {
                width: 100%;
                border-collapse: collapse;
                table-layout: fixed;
                font-size: 6pt;
                color: #000000;
            }
            .hf-itu-table thead {
                display: table-header-group;
            }
            .hf-itu-table th,
            .hf-itu-table td {
                border: 1px solid #000000;
                padding: 2px 2px;
                vertical-align: middle;
                word-wrap: break-word;
                overflow-wrap: break-word;
                line-height: 1.15;
            }
            .hf-itu-table th {
                text-align: center;
                font-weight: 700;
                font-size: 5.5pt;
                background: #FFFFFF;
            }
            .hf-itu-table tr.hf-itu-colnums th {
                font-size: 5.5pt;
                font-weight: 400;
                padding: 1.5px 1px;
            }
            .hf-itu-table td {
                text-align: center;
                height: 16px;
            }
            .hf-itu-table td.hf-left {
                text-align: left;
                padding-left: 3px;
                padding-right: 3px;
            }
            .hf-itu-sign-box {
                border-left: 1px solid #000000;
                border-right: 1px solid #000000;
                border-bottom: 1px solid #000000;
                padding: 8px 18mm 10px 0;
                display: flex;
                justify-content: flex-end;
                page-break-inside: avoid;
            }
            .hf-itu-sign-inner {
                text-align: center;
                font-size: 7.5pt;
                line-height: 1.3;
                min-width: 58mm;
            }
        </style>
        <div class="<?= $isPrint ? '' : 'sfr-sheet-wrap' ?>">
            <div class="sfr-sheet sfr-sheet-landscape hf-itu-sheet">
                <?php if (!$isPrint): ?>
                    <div class="d-flex justify-content-end mb-1 d-print-none">
                        <span class="sfr-landscape-pill"><i class="fa-solid fa-print"></i> Format A4 Landscape &bull; ITU HF Monitoring</span>
                    </div>
                <?php endif; ?>

                <div class="hf-itu-kop">
                    <div class="hf-itu-kop-logo">
                        <img src="<?= htmlspecialchars($logoPath) ?>" alt="Logo Komdigi">
                    </div>
                    <div class="hf-itu-kop-text">
                        <div style="font-size: 8.5pt;">Kementerian Komunikasi Dan Digital RI</div>
                        <div style="font-size: 8.5pt;">Direktorat Jenderal Infrastruktur Digital</div>
                        <div style="font-size: 10.5pt; font-weight: 600; letter-spacing: 0.4px;">Balai Monitor Spektrum Frekuensi Radio dan Infrastruktur Digital Kelas I Samarinda</div>
                        <div style="font-size: 7.5pt;">Jl. Sultan Sulaiman No. 55 Samarinda 75115 Telp. (0541) 241644</div>
                    </div>
                    <div class="hf-itu-kop-spacer"></div>
                </div>

                <div class="hf-itu-title">
                    LAPORAN MONITORING HF STASIUN PULAU ATAS BULAN <?= htmlspecialchars($hfMonthUpper) ?> TAHUN <?= $year ?>
                </div>

                <table class="hf-itu-table">
                    <colgroup>
                        <col style="width: 2.3%;">  <!-- 1: AD -->
                        <col style="width: 7.2%;">  <!-- 2: STASIUN MONITOR -->
                        <col style="width: 4.5%;">  <!-- 3: FREKUENSI (kHz) -->
                        <col style="width: 3.1%;">  <!-- 4: TANGGAL -->
                        <col style="width: 2.6%;">  <!-- 5: BULAN -->
                        <col style="width: 2.7%;">  <!-- 6: MULAI -->
                        <col style="width: 2.7%;">  <!-- 7: AKHIR -->
                        <col style="width: 4.1%;">  <!-- 8: KUAT MEDAN -->
                        <col style="width: 11.5%;"> <!-- 9: IDENTIFIKASI -->
                        <col style="width: 4.8%;">  <!-- 10: ADMINISTRASI TERMONITOR -->
                        <col style="width: 3.3%;">  <!-- 11: KELAS STASIUN -->
                        <col style="width: 3.3%;">  <!-- 12: LEBAR BAND -->
                        <col style="width: 3.0%;">  <!-- 13: KELAS EMISI -->
                        <col style="width: 2.8%;">  <!-- 14: LONG (0-180) -->
                        <col style="width: 2.0%;">  <!-- 15: E / W -->
                        <col style="width: 2.8%;">  <!-- 16: LONG (0-59) -->
                        <col style="width: 2.8%;">  <!-- 17: LAT (0-90) -->
                        <col style="width: 2.0%;">  <!-- 18: N / S -->
                        <col style="width: 2.8%;">  <!-- 19: LAT (0-59) -->
                        <col style="width: 3.3%;">  <!-- 20: NORTH BEARING -->
                        <col style="width: 3.1%;">  <!-- 21: AKURASI -->
                        <col style="width: 3.0%;">  <!-- 22: TIDAK SESUAI RR -->
                        <col style="width: 20.3%;"> <!-- 23: INFORMASI TAMBAHAN -->
                    </colgroup>
                    <thead>
                        <tr>
                            <th rowspan="3">AD</th>
                            <th rowspan="3">STASIUN MONITOR</th>
                            <th rowspan="3">FREKUENSI<br>(kHz)</th>
                            <th colspan="2" rowspan="2">WAKTU PENGAMATAN</th>
                            <th colspan="2" rowspan="2">JAM<br>PENGAMATAN</th>
                            <th rowspan="3">KUAT<br>MEDAN<br>(dB&mu;V/m)</th>
                            <th colspan="14">KETERANGAN DARI STASIUN YANG DIMONITOR</th>
                            <th rowspan="3">INFORMASI TAMBAHAN</th>
                        </tr>
                        <tr>
                            <th rowspan="2">IDENTIFIKASI</th>
                            <th rowspan="2">ADMINISTRASI<br>TERMONITOR</th>
                            <th rowspan="2">KELAS<br>STASIUN</th>
                            <th rowspan="2">LEBAR<br>BAND</th>
                            <th rowspan="2">KELAS<br>EMISI</th>
                            <th colspan="6">PERKIRAAN LOKASI SUMBER PANCARAN</th>
                            <th rowspan="2">NORTH<br>BEARING</th>
                            <th rowspan="2">AKURASI</th>
                            <th rowspan="2">TIDAK<br>SESUAI<br>RR</th>
                        </tr>
                        <tr>
                            <th>TANGGAL</th>
                            <th>BULAN</th>
                            <th>MULAI</th>
                            <th>AKHIR</th>
                            <th>LONG<br>(0-180)</th>
                            <th>E / W</th>
                            <th>LONG<br>(0-59)</th>
                            <th>LAT<br>(0-90)</th>
                            <th>N / S</th>
                            <th>LAT<br>(0-59)</th>
                        </tr>
                        <tr class="hf-itu-colnums">
                            <?php for ($c = 1; $c <= 23; $c++): ?>
                                <th><?= $c ?></th>
                            <?php endfor; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ituRows as $row): ?>
                            <tr>
                                <td><?= htmlspecialchars($row['ad']) ?></td>
                                <td><?= htmlspecialchars($row['stasiun_monitor']) ?></td>
                                <td><?= htmlspecialchars($row['frekuensi_khz']) ?></td>
                                <td><?= htmlspecialchars($row['tanggal']) ?></td>
                                <td><?= htmlspecialchars($row['bulan']) ?></td>
                                <td><?= htmlspecialchars($row['mulai']) ?></td>
                                <td><?= htmlspecialchars($row['akhir']) ?></td>
                                <td><?= htmlspecialchars($row['kuat_medan']) ?></td>
                                <td class="hf-left"><?= htmlspecialchars($row['identifikasi']) ?></td>
                                <td><?= htmlspecialchars($row['administrasi_termonitor']) ?></td>
                                <td><?= htmlspecialchars($row['kelas_stasiun']) ?></td>
                                <td><?= htmlspecialchars($row['lebar_band']) ?></td>
                                <td><?= htmlspecialchars($row['kelas_emisi']) ?></td>
                                <td><?= htmlspecialchars($row['long_deg']) ?></td>
                                <td><?= htmlspecialchars($row['ew']) ?></td>
                                <td><?= htmlspecialchars($row['long_min']) ?></td>
                                <td><?= htmlspecialchars($row['lat_deg']) ?></td>
                                <td><?= htmlspecialchars($row['ns']) ?></td>
                                <td><?= htmlspecialchars($row['lat_min']) ?></td>
                                <td><?= htmlspecialchars($row['north_bearing']) ?></td>
                                <td><?= htmlspecialchars($row['akurasi']) ?></td>
                                <td><?= htmlspecialchars($row['tidak_sesuai_rr']) ?></td>
                                <td class="hf-left"><?= htmlspecialchars($row['informasi_tambahan']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <div class="hf-itu-sign-box">
                    <div class="hf-itu-sign-inner">
                        <div>Samarinda, <?= htmlspecialchars($ttdDate) ?></div>
                        <div>Mengetahui,</div>
                        <div style="font-weight: 700;">Ketua Tim Kerja Monitoring dan Penertiban</div>
                        <?php if ($katimToken !== '' && function_exists('renderQrCodeSvg')): ?>
                            <div style="margin: 6px auto;"><?= renderQrCodeSvg($katimToken, 48) ?></div>
                        <?php elseif ($ctx['is_katim_tte']): ?>
                            <div style="margin: 8px auto; font-size: 7pt; border: 1px solid #000; display: inline-block; padding: 2px 6px;">TTE BSrE Sah</div>
                        <?php else: ?>
                            <div style="height: 36px;"></div>
                        <?php endif; ?>
                        <div style="font-weight: 700;"><?= htmlspecialchars($katimNoGelar) ?></div>
                    </div>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

if (!function_exists('renderUnivLampiranHtml')) {
    function renderUnivLampiranHtml(array $ctx, bool $isPrint = false): string {
        if ((int)($ctx['category_id'] ?? 0) === 5) {
            return renderHfItuLampiranHtml($ctx, $isPrint);
        }
        $tech = $ctx['tech'];
        $rep = $ctx['report'];
        $skipKeys = ['spt_data', 'officers', 'instruments', 'stations', 'station', 'raw_rows', 'raw_row', 'bap_data'];
        $kvRows = [];
        foreach ($tech as $k => $v) {
            if (in_array($k, $skipKeys, true)) continue;
            if (is_array($v)) $v = json_encode($v, JSON_UNESCAPED_UNICODE);
            $kvRows[] = ['key' => ucwords(str_replace('_', ' ', (string)$k)), 'val' => (string)$v];
        }

        ob_start();
        if (function_exists('sfrOfficialCommonCss')) echo sfrOfficialCommonCss();
        ?>
        <div class="<?= $isPrint ? '' : 'sfr-sheet-wrap' ?>">
            <div class="sfr-sheet sfr-sheet-a4" style="padding: 20mm 18mm 18mm 20mm; height: auto !important; min-height: 297mm; max-height: none !important; overflow: visible !important; color: #000000; font-family: Arial, Helvetica, sans-serif;">
                <div style="font-weight: 700; text-align: center; text-transform: uppercase; font-size: 12pt; text-decoration: underline; margin-bottom: 12pt; color: #000000;">
                    4. LAMPIRAN DATA TEKNIS — <?= htmlspecialchars(strtoupper($ctx['category_name'])) ?>
                </div>
                <table class="sfr-rekap-tbl mb-3" style="color: #000000;">
                    <thead>
                        <tr><th style="width: 6%;">No</th><th style="width: 36%;">Parameter Teknis</th><th style="width: 58%;">Nilai / Keterangan</th></tr>
                    </thead>
                    <tbody>
                        <tr><td style="text-align:center;">1</td><td>Kode Laporan</td><td><?= htmlspecialchars((string)($rep['report_code'] ?? '-')) ?></td></tr>
                        <tr><td style="text-align:center;">2</td><td>Target / Objek</td><td><?= htmlspecialchars((string)($rep['target_name'] ?? '-')) ?></td></tr>
                        <tr><td style="text-align:center;">3</td><td>Lokasi</td><td><?= htmlspecialchars($ctx['location']) ?></td></tr>
                        <tr><td style="text-align:center;">4</td><td>Nomor SPT</td><td><?= htmlspecialchars($ctx['spt_number']) ?></td></tr>
                        <?php foreach ($kvRows as $idx => $kv): ?>
                            <tr>
                                <td style="text-align: center;"><?= $idx + 5 ?></td>
                                <td><?= htmlspecialchars($kv['key']) ?></td>
                                <td><?= htmlspecialchars($kv['val']) ?></td>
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
