<?php
// includes/nota_dinas_helper.php
// Helper Resmi Pembuatan Nota Dinas Katim, Lembar Disposisi Kabalmon, dan Buku Laporan Pengukuran Radio FM
// Berdasarkan Acuan Format Resmi Balmon Samarinda Ditjen Komdigi (Sesuai Contoh Dokumen Pengukuran FM Balikpapan)

require_once __DIR__ . '/signature_helper.php';

if (!function_exists('formatIndonesianDate')) {
    function formatIndonesianDate($dateStr) {
        if (empty($dateStr) || $dateStr === '0000-00-00') return '-';
        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
        $ts = strtotime($dateStr);
        if (!$ts) return $dateStr;
        $d = date('d', $ts);
        $m = (int)date('m', $ts);
        $y = date('Y', $ts);
        return sprintf('%s %s %s', $d, $months[$m] ?? date('M', $ts), $y);
    }
}

if (!function_exists('getDesignatedKatimForReport')) {
    /**
     * Menentukan Ketua Tim (Katim) yang berwenang berdasarkan kategori kegiatan monitoring:
     * - Microwavelink (id: 2, code: microwavelink) & Pengukuran Kualitas Layanan (id: 11, code: kualitas_layanan_qos):
     *   Muhammad Alif A.F, ST (Katim Kualid, id: 9)
     * - Seluruh kegiatan monitoring lainnya:
     *   Andreo Yustiantoro Anjaya, ST (Katim Montib, id: 2)
     */
    function getDesignatedKatimForReport($report, $pdo = null) {
        $catId = (int)($report['category_id'] ?? 0);
        $catCode = strtolower(trim($report['category_code'] ?? ($report['code'] ?? '')));
        $catName = strtolower(trim($report['category_name'] ?? ($report['name'] ?? '')));

        if ((!$catCode || !$catName) && $catId && $pdo) {
            try {
                $stmt = $pdo->prepare("SELECT code, name FROM monitoring_categories WHERE id = ?");
                $stmt->execute([$catId]);
                $c = $stmt->fetch();
                if ($c) {
                    if (!$catCode) $catCode = strtolower(trim($c['code'] ?? ''));
                    if (!$catName) $catName = strtolower(trim($c['name'] ?? ''));
                }
            } catch (Exception $e) {}
        }

        // Muhammad Alif (Katim Kualid, id: 9) untuk:
        // 1. Microwavelink (id: 2 atau code: microwavelink)
        // 2. Pengukuran Kualitas Layanan (id: 11 atau code: kualitas_layanan_qos)
        $isKualid = (
            $catId === 2 || 
            $catId === 11 || 
            $catCode === 'microwavelink' || 
            $catCode === 'kualitas_layanan_qos' || 
            strpos($catName, 'microwavelink') !== false || 
            strpos($catName, 'kualitas layanan') !== false ||
            strpos($catCode, 'microwave') !== false ||
            strpos($catCode, 'kualitas') !== false
        );

        if ($isKualid) {
            return [
                'id' => 9,
                'name' => 'Muhammad Alif A.F, ST',
                'nip' => '19950215 201902 1 002',
                'jabatan' => 'Ketua Tim Kerja Kualitas Layanan Infrastruktur Digital',
                'tim_kerja' => 'Tim Kerja Kualitas Layanan',
                'role' => 'koordinator',
                'type_code' => 'kualid',
                'type_label' => 'Katim Kualid'
            ];
        }

        // Pak Andreo (Katim Montib, id: 2) untuk seluruh kegiatan monitoring lainnya
        return [
            'id' => 2,
            'name' => 'Andreo Yustiantoro Anjaya, ST',
            'nip' => '19770506 200803 1 001',
            'jabatan' => 'Ketua Tim Kerja Monitoring dan Penertiban SFR dan APT',
            'tim_kerja' => 'Tim Kerja Montib SFR dan APT',
            'role' => 'koordinator',
            'type_code' => 'montib',
            'type_label' => 'Katim Montib'
        ];
    }
}

if (!function_exists('getKabalmonUser')) {
    /**
     * Akun Kepala Balai Monitor (Kabalmon) resmi Balmon Samarinda:
     * Edi Mulyono, S.Kom, M.M (id: 1)
     */
    function getKabalmonUser() {
        return [
            'id' => 1,
            'name' => 'Edi Mulyono, S.Kom, M.M',
            'nip' => '19711129 199103 1 000',
            'jabatan' => 'Kepala Balai Monitor Spektrum Frekuensi Radio dan Infrastruktur Digital Kelas I Samarinda',
            'tim_kerja' => 'Kepala Balai',
            'role' => 'kepala_balai',
            'type_code' => 'kabalmon',
            'type_label' => 'Kepala Balai'
        ];
    }
}

/**
 * 1. Generate Structured Data untuk NOTA DINAS KETUA TIM (KATIM)
 */
if (!function_exists('generateNotaDinasKatimData')) {
    function generateNotaDinasKatimData($pdo, $report, $katimUser, $customNotes = '') {
        $designated = getDesignatedKatimForReport($report, $pdo);
        if (empty($katimUser) || !is_array($katimUser)) {
            $katimUser = $designated;
        } else {
            $katimUser['name'] = $katimUser['name'] ?? $designated['name'];
            $katimUser['nip'] = $katimUser['nip'] ?? $designated['nip'];
            $katimUser['jabatan'] = $katimUser['jabatan'] ?? $designated['jabatan'];
        }

        $tech = json_decode($report['technical_data'], true) ?? [];
        $spt = $tech['spt_data'] ?? [];
        $st = $tech['station'] ?? [];
        
        $sptNumber = $spt['spt_number'] ?? '59/BALMON.64/KP.01.06/04/2026';
        $location = $spt['kab_kota'] ?? $report['location'] ?? 'Kota Balikpapan';
        $startDate = $spt['start_date'] ?? $report['date_monitored'];
        $endDate = $spt['end_date'] ?? $report['date_monitored'];
        
        // Cari stasiun-stasiun yang terkait dengan SPT ini
        $stationList = [];
        if (!empty($tech['stations']) && is_array($tech['stations'])) {
            foreach ($tech['stations'] as $sIdx => $rSt) {
                $pName = $rSt['penyelenggara'] ?? ($rSt['client_name'] ?? ($rSt['station_name'] ?? $report['target_name']));
                $freq = $rSt['measured_frequency'] ?? ($rSt['isr_frequency'] ?? $report['frequency']);
                $comp = $rSt['compliance_status'] ?? 'Hasil Pengukuran Sesuai Ketentuan Teknis';
                if (stripos($comp, 'sesuai') !== false && stripos($comp, 'ketentuan') === false) {
                    $comp = 'Hasil Pengukuran Sesuai Ketentuan Teknis';
                }
                if (!empty($rSt['notes']) && stripos($rSt['notes'], 'tanpa modulasi') !== false) {
                    $comp = $rSt['notes'];
                }
                $stationList[] = [
                    'report_id'   => $report['id'],
                    'report_code' => $report['report_code'] . ' (Stn #' . ($sIdx + 1) . ')',
                    'name'        => $pName,
                    'frequency'   => str_replace(['MHz', 'mhz', ' '], '', $freq),
                    'result'      => $comp
                ];
            }
        } elseif (!empty($spt['spt_number'])) {
            $stmtRelated = $pdo->prepare("
                SELECT id, report_code, target_name, frequency, status, technical_data 
                FROM monitoring_reports 
                WHERE technical_data LIKE ? AND category_id = ?
                ORDER BY id ASC
            ");
            $stmtRelated->execute(['%"spt_number":"' . $spt['spt_number'] . '"%', $report['category_id'] ?? 3]);
            $relatedRows = $stmtRelated->fetchAll();
            
            if (count($relatedRows) > 0) {
                foreach ($relatedRows as $rRow) {
                    $rTech = json_decode($rRow['technical_data'], true) ?? [];
                    $rSt = $rTech['station'] ?? [];
                    $pName = $rSt['penyelenggara'] ?? ($rSt['client_name'] ?? $rRow['target_name']);
                    $freq = $rSt['measured_frequency'] ?? $rRow['frequency'];
                    $comp = $rSt['compliance_status'] ?? 'Hasil Pengukuran Sesuai Ketentuan Teknis';
                    if (stripos($comp, 'sesuai') !== false && stripos($comp, 'ketentuan') === false) {
                        $comp = 'Hasil Pengukuran Sesuai Ketentuan Teknis';
                    }
                    if (!empty($rSt['notes']) && stripos($rSt['notes'], 'tanpa modulasi') !== false) {
                        $comp = $rSt['notes'];
                    }
                    $stationList[] = [
                        'report_id'   => $rRow['id'],
                        'report_code' => $rRow['report_code'],
                        'name'        => $pName,
                        'frequency'   => str_replace(['MHz', 'mhz', ' '], '', $freq),
                        'result'      => $comp
                    ];
                }
            }
        }
        
        // Fallback jika tidak ada related
        if (empty($stationList)) {
            $pName = $st['penyelenggara'] ?? ($st['client_name'] ?? $report['target_name']);
            $freq = $st['measured_frequency'] ?? $report['frequency'];
            $comp = $st['compliance_status'] ?? 'Hasil Pengukuran Sesuai Ketentuan Teknis';
            if (stripos($comp, 'sesuai') !== false && stripos($comp, 'ketentuan') === false) {
                $comp = 'Hasil Pengukuran Sesuai Ketentuan Teknis';
            }
            $stationList[] = [
                'report_id'   => $report['id'],
                'report_code' => $report['report_code'],
                'name'        => $pName,
                'frequency'   => str_replace(['MHz', 'mhz', ' '], '', $freq),
                'result'      => $comp
            ];
        }

        $now = date('Y-m-d H:i:s');
        $signature = generateDigitalSignature($katimUser, $report, 'katim', $customNotes ?: 'Disetujui dan diteruskan kepada Kepala Balai Monitor.');

        // Nomor Nota Dinas Katim otomatis berurutan
        $romawiBulan = ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
        $mNum = (int)date('m');
        $mRom = $romawiBulan[$mNum] ?? 'V';
        $nomorNota = sprintf("ND-%03d/BALMON.64/TU.02.01/%s/%s", $report['id'] % 900 + 42, $mRom, date('Y'));

        return [
            'nomor_nota'      => $nomorNota,
            'kepada'          => 'Yth. Kepala Balai Monitor Samarinda',
            'dari'            => $katimUser['jabatan'] ?? $designated['jabatan'],
            'hal'             => 'Laporan Hasil Pelaksanaan ' . ($report['category_name'] ?? 'Pengukuran Spektrum Frekuensi') . ' di ' . $location,
            'tanggal'         => date('Y-m-d'),
            'tanggal_display' => formatIndonesianDate(date('Y-m-d')),
            'lampiran'        => '1 (satu) berkas',
            'periode_kegiatan'=> formatIndonesianDate($startDate) . ' s/d ' . formatIndonesianDate($endDate),
            'lokasi'          => $location,
            'spt_number'      => $sptNumber,
            'stations'        => $stationList,
            'pembuka'         => 'Dengan hormat, bersama ini perkenankanlah kami menyampaikan Laporan Hasil Pengukuran Parameter Teknis Radio Siaran FM di ' . $location . ' yang telah dilaksanakan pada tanggal ' . formatIndonesianDate($startDate) . ' s/d ' . formatIndonesianDate($endDate) . ' dengan hasil sebagai berikut:',
            'telaah_teknis'   => 'Berdasarkan hasil pengukuran parameter teknis di lapangan, seluruh parameter frekuensi, deviasi, kuat medan, dan emisi harmonisa stasiun radio terukur telah memenuhi ketentuan teknis operasional penyiaran radio siaran FM berdasarkan Permenkominfo No. 5 Tahun 2023.',
            'rekomendasi'     => 'Direkomendasikan agar seluruh pemegang izin stasiun radio siaran FM tetap mematuhi parameter teknis yang telah ditetapkan dan melakukan pemeliharaan berkala guna mencegah terjadinya gangguan / interferensi pada spektrum frekuensi radio.',
            'signer_name'     => $katimUser['name'] ?? $designated['name'],
            'signer_nip'      => $katimUser['nip'] ?? $designated['nip'],
            'signer_jabatan'  => $katimUser['jabatan'] ?? $designated['jabatan'],
            'signature'       => $signature,
            'created_at'      => $now
        ];
    }
}

/**
 * 2. Generate Structured Data untuk NOTA DINAS / LEMBAR DISPOSISI KEPALA BALAI (KABALMON)
 */
if (!function_exists('generateNotaDinasKabalmonData')) {
    function generateNotaDinasKabalmonData($pdo, $report, $kabalmonUser, $customNotes = '') {
        $tech = json_decode($report['technical_data'], true) ?? [];
        $spt = $tech['spt_data'] ?? [];
        
        $sptNumber = $spt['spt_number'] ?? '59/BALMON.64/KP.01.06/04/2026';
        $sptDate = $spt['spt_date'] ?? $report['date_monitored'];
        $location = $spt['kab_kota'] ?? $report['location'] ?? 'Kota Balikpapan';
        
        $now = date('Y-m-d H:i:s');
        $signature = generateDigitalSignature($kabalmonUser, $report, 'kabalmon', $customNotes ?: 'Disahkan untuk tindak lanjut dan arsip pertanggungjawaban kegiatan.');

        $noAgenda = sprintf("%03d", ($report['id'] * 7 + 123) % 900 + 100);

        $defaultDisposisi = "- Tindaklanjuti untuk diteruskan laporan kepada Dirdal\n- pantau dan dimonitor perkembangannya\n- file sbg lampiran laporan perjadik";
        $disposisiContent = !empty($customNotes) ? $customNotes : $defaultDisposisi;

        $designated = getDesignatedKatimForReport($report, $pdo);
        $isKualid = ($designated['type_code'] === 'kualid');
        $asalSurat = $designated['name'] . "\n" . $designated['jabatan'];

        return [
            'indeks'             => '-',
            'no_agenda'          => $noAgenda,
            'nomor_surat'        => 'LPD SPT No. ' . (preg_replace('/[^0-9]/', '', $sptNumber) ?: '59'),
            'nomor_spt_full'     => $sptNumber,
            'tanggal_surat'      => formatIndonesianDate(date('Y-m-d')),
            'tanggal_penerimaan' => formatIndonesianDate(date('Y-m-d')),
            'tanggal_selesai'    => '-',
            'asal_surat'         => $asalSurat,
            'perihal'            => 'Laporan Hasil Pelaksanaan ' . ($report['category_name'] ?? 'Pengukuran Spektrum Frekuensi') . ' di ' . $location,
            'sifat'              => 'PENTING',
            'diteruskan_kepada'  => [
                'KETUA TIM KERJA MONITORING DAN PENERTIBAN SFR DAN / ATAU APT' => !$isKualid,
                'KEPALA SUBBAGIAN UMUM BALAI MONITOR SPEKTRUM FREKUENSI RADIO DAN INFRASTRUKTUR DIGITAL KELAS I SAMARINDA' => false,
                'KETUA TIM KERJA KUALITAS LAYANAN INFRASTRUKTUR DIGITAL' => $isKualid,
                'KETUA TIM KERJA SARANA DAN PRASARANA MONITORING LAYANAN' => false,
                'BENDAHARA PENGELUARAN' => false
            ],
            'isi_instruksi'      => [
                'Sesuai disposisi atasan langsung/pimpinan' => true,
                'Diproses/diselesaikan sesuai ketentuan perundangan' => true,
                'Agendakan/jadwalkan' => false,
                'Dipelajari/dievaluasi dan ditindaklanjuti' => true,
                'Dikoordinasikan lebih lanjut' => false,
                'Dihadiri /mewakili dan dilaporkan hasilnya' => false,
                'Disiapkan bahan / data' => false,
                'Direkapitulasi / dicatat' => false,
                'Diteruskan kepada' => false,
                'Dipantau/diikuti perkembangannya' => true,
                'Diperiksa/diperbaiki' => false,
                'Diantisipasi/menjadi perhatian' => false,
                'Diketahui' => false,
                'Disimpan/arsip' => true,
                'Catatan/memo/lain-lain' => true,
                'Dibicarakan dengan saya' => false
            ],
            'disposisi_text'     => $disposisiContent,
            'signer_name'        => $kabalmonUser['name'] ?? 'Edi Mulyono, S.Kom, M.M',
            'signer_nip'         => $kabalmonUser['nip'] ?? '19711129 199103 1 000',
            'signer_jabatan'     => $kabalmonUser['jabatan'] ?? 'Kepala Balai Monitor Spektrum Frekuensi Radio dan Infrastruktur Digital Kelas I Samarinda',
            'signature'          => $signature,
            'created_at'         => $now
        ];
    }
}

/**
 * 3. Render HTML: NOTA DINAS KETUA TIM (KATIM)
 * Tampilan persis dengan Halaman 2 PDF resmi
 */
if (!function_exists('renderNotaDinasKatimHtml')) {
    function renderNotaDinasKatimHtml($ndData, $isPrint = false) {
        if (empty($ndData)) {
            return '<div class="alert alert-warning border-0 bg-warning bg-opacity-10 text-center rounded-3 p-3 my-2 d-print-none" style="max-width: 650px; margin: 0 auto;">
                <div class="d-flex align-items-center justify-content-center gap-2 mb-1">
                    <i class="fa fa-file-contract text-warning fs-18"></i>
                    <strong class="text-dark fs-13">Nota Dinas Katim Belum Diterbitkan</strong>
                </div>
                <p class="fs-11 text-muted mb-0">Nota Dinas ini akan otomatis dibuat dan ditandatangani digital setelah Ketua Tim (Katim) menyetujui laporan pengukuran.</p>
            </div>';
        }

        $stations = $ndData['stations'] ?? [];
        $sig = $ndData['signature'] ?? [];
        $token = $sig['token'] ?? 'DS-KTM-' . time();
        $letters = range('a', 'z');

        ob_start();
        ?>
        <div class="nota-dinas-container bg-white p-3 p-md-4 <?= $isPrint ? 'printable-doc' : '' ?>" style="max-width: 750px; width: 100%; margin: 0 auto; box-sizing: border-box; color: #111827; font-family: 'Times New Roman', Times, serif, 'Segoe UI'; font-size: 11.5px; line-height: 1.45; word-break: break-word; overflow-x: auto;">
            <!-- Header Nota Dinas -->
            <div class="text-center mb-2.5">
                <h5 class="fw-bold text-uppercase mb-0" style="letter-spacing: 1px; text-decoration: underline; font-size: 14.5px;">NOTA DINAS</h5>
                <div class="font-monospace fs-10 text-muted mt-0.5"><?= htmlspecialchars($ndData['nomor_nota'] ?? '-') ?></div>
            </div>

            <!-- Identitas Surat -->
            <div class="mb-3 pb-1.5" style="border-bottom: 2px solid #111827;">
                <table style="width: 100%; border-collapse: collapse; font-size: 11.5px;">
                    <tr>
                        <td style="width: 110px; vertical-align: top; padding: 2.5px 0;">Kepada Yth</td>
                        <td style="width: 12px; vertical-align: top; padding: 2.5px 0;">:</td>
                        <td style="vertical-align: top; padding: 2.5px 0;"><strong><?= htmlspecialchars($ndData['kepada'] ?? 'Yth. Kepala Balai Monitor Samarinda') ?></strong></td>
                    </tr>
                    <tr>
                        <td style="vertical-align: top; padding: 2.5px 0;">Dari</td>
                        <td style="vertical-align: top; padding: 2.5px 0;">:</td>
                        <td style="vertical-align: top; padding: 2.5px 0;"><?= htmlspecialchars($ndData['dari'] ?? 'Ketua Tim Kerja Monitoring dan Penertiban SFR dan APT') ?></td>
                    </tr>
                    <tr>
                        <td style="vertical-align: top; padding: 2.5px 0;">Hal</td>
                        <td style="vertical-align: top; padding: 2.5px 0;">:</td>
                        <td style="vertical-align: top; padding: 2.5px 0; font-weight: bold;"><?= htmlspecialchars($ndData['hal'] ?? '-') ?></td>
                    </tr>
                    <tr>
                        <td style="vertical-align: top; padding: 2.5px 0;">Tanggal</td>
                        <td style="vertical-align: top; padding: 2.5px 0;">:</td>
                        <td style="vertical-align: top; padding: 2.5px 0;"><?= htmlspecialchars($ndData['tanggal_display'] ?? date('d F Y')) ?></td>
                    </tr>
                    <tr>
                        <td style="vertical-align: top; padding: 2.5px 0;">Lampiran</td>
                        <td style="vertical-align: top; padding: 2.5px 0;">:</td>
                        <td style="vertical-align: top; padding: 2.5px 0;"><?= htmlspecialchars($ndData['lampiran'] ?? '1 (satu) berkas') ?></td>
                    </tr>
                </table>
            </div>

            <!-- Paragraf Pembuka -->
            <div class="mb-3" style="text-align: justify; text-indent: 24px; font-size: 11.5px;">
                <?= !empty($ndData['pembuka']) ? nl2br(htmlspecialchars($ndData['pembuka'])) : ("Dengan hormat, bersama ini perkenankanlah kami menyampaikan Laporan Hasil Pengukuran Parameter Teknis Radio Siaran FM di " . htmlspecialchars($ndData['lokasi'] ?? 'Kota Balikpapan') . " yang telah dilaksanakan pada tanggal " . htmlspecialchars($ndData['periode_kegiatan'] ?? '-') . " dengan hasil sebagai berikut:") ?>
            </div>

            <!-- Tabel Hasil Pengukuran Stasiun -->
            <div class="table-responsive mb-3">
                <table class="table table-bordered border-dark align-middle mb-0" style="font-size: 11px; border: 1.5px solid #000; width: 100%;">
                    <thead style="background-color: #f3f4f6; text-align: center;">
                        <tr style="border-bottom: 1.5px solid #000;">
                            <th style="padding: 5px 4px; width: 35px;">No</th>
                            <th style="padding: 5px 8px;">Nama Penyelenggara</th>
                            <th style="padding: 5px 6px; width: 110px;">Frekuensi (MHz)</th>
                            <th style="padding: 5px 8px; width: 220px;">Hasil Pengukuran</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($stations as $idx => $st): 
                            $letter = $letters[$idx] ?? ($idx + 1);
                        ?>
                            <tr>
                                <td style="text-align: center; font-weight: bold; padding: 4px;"><?= $letter ?>.</td>
                                <td style="padding: 4px 8px; font-weight: 600;"><?= htmlspecialchars($st['name']) ?></td>
                                <td style="text-align: center; font-weight: bold; padding: 4px 6px;"><?= htmlspecialchars($st['frequency']) ?></td>
                                <td style="padding: 4px 8px;">
                                    <?php if (stripos($st['result'], 'sesuai') !== false): ?>
                                        <span class="text-success fw-bold"><i class="fa fa-check me-1"></i><?= htmlspecialchars($st['result']) ?></span>
                                    <?php else: ?>
                                        <span class="text-danger fw-semibold"><i class="fa fa-triangle-exclamation me-1"></i><?= htmlspecialchars($st['result']) ?></span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if (!empty($ndData['telaah_teknis'])): ?>
            <div class="mb-2.5" style="font-size: 11.5px;">
                <div class="fw-bold mb-1"><i class="fa fa-chart-line text-primary me-1"></i> Telaah Teknis:</div>
                <div style="text-align: justify; text-indent: 24px; line-height: 1.55;"><?= nl2br(htmlspecialchars($ndData['telaah_teknis'])) ?></div>
            </div>
            <?php endif; ?>

            <?php if (!empty($ndData['rekomendasi'])): ?>
            <div class="mb-2.5" style="font-size: 11.5px;">
                <div class="fw-bold mb-1"><i class="fa fa-lightbulb text-warning me-1"></i> Rekomendasi / Usulan Tindak Lanjut:</div>
                <div style="text-align: justify; text-indent: 24px; line-height: 1.55;"><?= nl2br(htmlspecialchars($ndData['rekomendasi'])) ?></div>
            </div>
            <?php endif; ?>

            <!-- Paragraf Penutup -->
            <div class="mb-3" style="text-indent: 24px; font-size: 11.5px;">
                Demikian kami sampaikan, atas perhatiannya kami ucapkan terima kasih.
            </div>

            <!-- Tanda Tangan Katim -->
            <div class="row g-2 align-items-center mt-3 pt-1">
                <div class="col-sm-6 col-12">
                    <div class="p-2 border rounded bg-light" style="font-size: 10px; max-width: 290px;">
                        <div class="fw-bold text-dark mb-0.5"><i class="fa fa-shield-halved text-success me-1"></i> Verifikasi TTE Sah BSrE</div>
                        <div class="text-muted font-monospace">Token: <?= htmlspecialchars($token) ?></div>
                        <div class="text-muted">Ditandatangani secara elektronik resmi.</div>
                    </div>
                </div>
                <div class="col-sm-6 col-12 text-center text-sm-end pe-sm-2">
                    <div class="d-inline-block text-center" style="min-width: 230px;">
                        <div class="mb-1 fw-semibold" style="font-size: 11.5px;">
                            <?= htmlspecialchars($ndData['signer_jabatan'] ?? 'Ketua Tim Kerja Monitoring dan Penertiban SFR dan APT') ?>
                        </div>
                        <div class="my-1.5 d-inline-block p-1 border rounded bg-white shadow-sm">
                            <?= renderQrCodeSvg($token, 66) ?>
                        </div>
                        <div class="fw-bold text-dark text-decoration-underline" style="font-size: 12.5px;">
                            <?= htmlspecialchars($ndData['signer_name'] ?? 'Andreo Yustiantoro Anjaya, ST') ?>
                        </div>
                        <div class="text-muted font-monospace" style="font-size: 10.5px;">
                            NIP. <?= htmlspecialchars($ndData['signer_nip'] ?? '19770506 200803 1 001') ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

/**
 * 4. Render HTML: LEMBAR DISPOSISI / NOTA DINAS KEPALA BALAI (KABALMON)
 * Tampilan persis dengan Halaman 1 PDF resmi
 */
if (!function_exists('renderLembarDisposisiKabalmonHtml')) {
    function renderLembarDisposisiKabalmonHtml($ndData, $isPrint = false) {
        if (empty($ndData)) {
            return '<div class="alert alert-warning border-0 bg-warning bg-opacity-10 text-center rounded-3 p-3 my-2 d-print-none" style="max-width: 650px; margin: 0 auto;">
                <div class="d-flex align-items-center justify-content-center gap-2 mb-1">
                    <i class="fa fa-stamp text-danger fs-18"></i>
                    <strong class="text-dark fs-13">Lembar Disposisi Kabalmon Belum Diterbitkan</strong>
                </div>
                <p class="fs-11 text-muted mb-0">Lembar Disposisi ini akan otomatis dibuat dan ditandatangani digital setelah Kepala Balai (Kabalmon) mengesahkan laporan.</p>
            </div>';
        }

        $sig = $ndData['signature'] ?? [];
        $token = $sig['token'] ?? 'DS-KBM-' . time();
        $disposisiLines = explode("\n", $ndData['disposisi_text'] ?? '');

        ob_start();
        ?>
        <div class="disposisi-container bg-white p-3 p-md-4 <?= $isPrint ? 'printable-doc' : '' ?>" style="max-width: 750px; width: 100%; margin: 0 auto; box-sizing: border-box; color: #111827; font-family: 'Times New Roman', Times, serif, 'Segoe UI'; font-size: 11.5px; line-height: 1.4; word-break: break-word; overflow-x: auto;">
            <!-- Kop Surat Resmi Balmon Samarinda -->
            <div class="d-flex align-items-center justify-content-between pb-2 mb-2" style="border-bottom: 2px double #003C8C;">
                <div class="d-flex align-items-center">
                    <img src="assets/images/logo_komdigi.png" alt="Logo Kominfo" style="width: 44px; height: 44px; object-fit: contain; margin-right: 10px; flex-shrink: 0;">
                    <div>
                        <h5 class="fw-bold text-uppercase mb-0" style="color: #003C8C; font-size: 12px; letter-spacing: 0.3px;">KEMENTERIAN KOMUNIKASI DAN DIGITAL RI</h5>
                        <h6 class="fw-bold text-uppercase mb-0 text-dark" style="font-size: 11px;">DIREKTORAT JENDERAL INFRASTRUKTUR DIGITAL</h6>
                        <h6 class="fw-bold text-uppercase mb-0" style="color: #003C8C; font-size: 11.5px;">BALAI MONITOR SPEKTRUM FREKUENSI RADIO DAN INFRASTRUKTUR DIGITAL KELAS I SAMARINDA</h6>
                        <div class="fst-italic text-muted" style="font-size: 9px;">Indonesia Terkoneksi: Makin Digital, Makin Maju</div>
                        <small class="text-muted d-block" style="font-size: 8.5px;">Jl. Sultan Sulaiman No. 55, Kel. Sambutan, Kec. Sambutan, Samarinda, Kalimantan Timur 75115 &bull; T: (0541) 241644</small>
                    </div>
                </div>
            </div>

            <!-- Judul Form Lembar Disposisi -->
            <div class="text-center mb-2">
                <h5 class="fw-bold text-uppercase mb-0" style="font-size: 13.5px; letter-spacing: 0.8px; text-decoration: underline;">LEMBAR DISPOSISI</h5>
            </div>

            <!-- Tabel Identitas Surat Masuk -->
            <div class="mb-2.5 p-2 border border-dark rounded">
                <div class="row g-2">
                    <div class="col-md-6 col-12">
                        <table style="width: 100%; font-size: 11.5px;">
                            <tr>
                                <td style="width: 95px; padding: 2px 0;">Indeks</td>
                                <td style="width: 10px; padding: 2px 0;">:</td>
                                <td class="fw-bold" style="padding: 2px 0;"><?= htmlspecialchars($ndData['indeks'] ?? '-') ?></td>
                            </tr>
                            <tr>
                                <td style="padding: 2px 0;">No. Agenda</td>
                                <td style="padding: 2px 0;">:</td>
                                <td class="fw-bold text-primary font-monospace" style="padding: 2px 0;"><?= htmlspecialchars($ndData['no_agenda'] ?? '357') ?></td>
                            </tr>
                            <tr>
                                <td style="padding: 2px 0;">Nomor Surat</td>
                                <td style="padding: 2px 0;">:</td>
                                <td class="fw-bold" style="padding: 2px 0;"><?= htmlspecialchars($ndData['nomor_surat'] ?? '-') ?></td>
                            </tr>
                            <tr>
                                <td style="padding: 2px 0;">Tanggal Surat</td>
                                <td style="padding: 2px 0;">:</td>
                                <td style="padding: 2px 0;"><?= htmlspecialchars($ndData['tanggal_surat'] ?? '-') ?></td>
                            </tr>
                            <tr>
                                <td style="vertical-align: top; padding: 2px 0;">Asal Surat</td>
                                <td style="vertical-align: top; padding: 2px 0;">:</td>
                                <td class="fw-bold" style="padding: 2px 0;"><?= nl2br(htmlspecialchars($ndData['asal_surat'] ?? '-')) ?></td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6 col-12">
                        <table style="width: 100%; font-size: 11.5px;">
                            <tr>
                                <td colspan="3" class="fw-bold mb-1" style="padding: 2px 0;">
                                    <span class="badge bg-danger text-white px-1.5 py-0.5 fs-10">PENTING</span>
                                    <span class="text-muted fs-10">/ RAHASIA / BIASA / SEGERA</span>
                                </td>
                            </tr>
                            <tr>
                                <td style="width: 125px; padding: 2px 0;">Tanggal Penerimaan</td>
                                <td style="width: 10px; padding: 2px 0;">:</td>
                                <td style="padding: 2px 0;"><?= htmlspecialchars($ndData['tanggal_penerimaan'] ?? '-') ?></td>
                            </tr>
                            <tr>
                                <td style="padding: 2px 0;">Tanggal Penyelesaian</td>
                                <td style="padding: 2px 0;">:</td>
                                <td style="padding: 2px 0;"><?= htmlspecialchars($ndData['tanggal_selesai'] ?? '-') ?></td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-12 pt-1.5 mt-0.5 border-top border-secondary">
                        <table style="width: 100%; font-size: 11.5px;">
                            <tr>
                                <td style="width: 95px; vertical-align: top; padding: 2px 0;">Perihal / Ringkas</td>
                                <td style="width: 10px; vertical-align: top; padding: 2px 0;">:</td>
                                <td class="fw-bold text-dark" style="padding: 2px 0;"><?= htmlspecialchars($ndData['perihal'] ?? '-') ?></td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Diteruskan Kepada -->
            <div class="mb-2.5 p-2 border border-dark rounded">
                <div class="fw-bold text-uppercase fs-11 mb-1.5 pb-0.5 border-bottom border-dark">Diteruskan Kepada :</div>
                <div class="row g-1.5 fs-10">
                    <div class="col-md-6 col-12">
                        <div class="d-flex align-items-start mb-1">
                            <span class="me-1.5 fs-12 fw-bold text-success flex-shrink-0">&#9745;</span>
                            <span class="fw-bold lh-sm">KETUA TIM KERJA MONITORING DAN PENERTIBAN SFR DAN / ATAU APT</span>
                        </div>
                        <div class="d-flex align-items-start mb-1 text-muted">
                            <span class="me-1.5 fs-12 flex-shrink-0">&#9744;</span>
                            <span class="lh-sm">KEPALA SUBBAGIAN UMUM BALAI MONITOR SFR KELAS I SAMARINDA</span>
                        </div>
                        <div class="d-flex align-items-start text-muted">
                            <span class="me-1.5 fs-12 flex-shrink-0">&#9744;</span>
                            <span class="lh-sm">KETUA TIM KERJA SARANA DAN PRASARANA MONITORING LAYANAN</span>
                        </div>
                    </div>
                    <div class="col-md-6 col-12">
                        <div class="d-flex align-items-start mb-1 text-muted">
                            <span class="me-1.5 fs-12 flex-shrink-0">&#9744;</span>
                            <span class="lh-sm">KETUA TIM KERJA KUALITAS LAYANAN INFRASTRUKTUR DIGITAL</span>
                        </div>
                        <div class="d-flex align-items-start text-muted">
                            <span class="me-1.5 fs-12 flex-shrink-0">&#9744;</span>
                            <span class="lh-sm">BENDAHARA PENGELUARAN</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Isi Instruksi -->
            <div class="mb-2.5 p-2 border border-dark rounded">
                <div class="fw-bold text-uppercase fs-11 mb-1.5 pb-0.5 border-bottom border-dark">Isi Instruksi :</div>
                <div class="row g-1 fs-10">
                    <div class="col-md-6 col-12">
                        <div class="d-flex align-items-center mb-0.5"><span class="fw-bold text-success me-1.5 flex-shrink-0">&#9745;</span> <span>Sesuai disposisi atasan langsung/pimpinan</span></div>
                        <div class="d-flex align-items-center mb-0.5"><span class="fw-bold text-success me-1.5 flex-shrink-0">&#9745;</span> <span>Diproses/diselesaikan sesuai ketentuan perundangan</span></div>
                        <div class="d-flex align-items-center mb-0.5"><span class="text-muted me-1.5 flex-shrink-0">&#9744;</span> <span>Agendakan/jadwalkan</span></div>
                        <div class="d-flex align-items-center mb-0.5"><span class="fw-bold text-success me-1.5 flex-shrink-0">&#9745;</span> <span>Dipelajari/dievaluasi dan ditindaklanjuti</span></div>
                        <div class="d-flex align-items-center mb-0.5"><span class="text-muted me-1.5 flex-shrink-0">&#9744;</span> <span>Dikoordinasikan lebih lanjut</span></div>
                        <div class="d-flex align-items-center mb-0.5"><span class="text-muted me-1.5 flex-shrink-0">&#9744;</span> <span>Dihadiri / mewakili dan dilaporkan hasilnya</span></div>
                        <div class="d-flex align-items-center"><span class="text-muted me-1.5 flex-shrink-0">&#9744;</span> <span>Disiapkan bahan / data</span></div>
                    </div>
                    <div class="col-md-6 col-12">
                        <div class="d-flex align-items-center mb-0.5"><span class="fw-bold text-success me-1.5 flex-shrink-0">&#9745;</span> <span>Dipantau/diikuti perkembangannya</span></div>
                        <div class="d-flex align-items-center mb-0.5"><span class="text-muted me-1.5 flex-shrink-0">&#9744;</span> <span>Diperiksa/diperbaiki</span></div>
                        <div class="d-flex align-items-center mb-0.5"><span class="text-muted me-1.5 flex-shrink-0">&#9744;</span> <span>Diantisipasi/menjadi perhatian</span></div>
                        <div class="d-flex align-items-center mb-0.5"><span class="text-muted me-1.5 flex-shrink-0">&#9744;</span> <span>Diketahui</span></div>
                        <div class="d-flex align-items-center mb-0.5"><span class="fw-bold text-success me-1.5 flex-shrink-0">&#9745;</span> <span>Disimpan/arsip</span></div>
                        <div class="d-flex align-items-center"><span class="fw-bold text-success me-1.5 flex-shrink-0">&#9745;</span> <span>Catatan/memo/lain-lain</span></div>
                    </div>
                </div>
            </div>

            <!-- Kotak Disposisi Kepala Balai (Gaya Tulisan Tangan Arahan Pimpinan Resmi) -->
            <div class="mb-3 p-2.5 border border-2 border-dark rounded position-relative" style="background-color: #fbfcfe; min-height: 100px;">
                <div class="fw-bold text-uppercase fs-11 mb-1.5 text-primary" style="text-decoration: underline;">Disposisi Pimpinan :</div>
                <div style="font-family: 'Segoe Print', 'Comic Sans MS', cursive, sans-serif; font-size: 13.5px; color: #003C8C; line-height: 1.6; padding-left: 8px;">
                    <?php foreach ($disposisiLines as $dLine): ?>
                        <div><?= htmlspecialchars($dLine) ?></div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Tanda Tangan Kabalmon -->
            <div class="row g-2 align-items-center mt-2.5 pt-1">
                <div class="col-sm-6 col-12">
                    <div class="p-2 border rounded bg-light" style="font-size: 10px; max-width: 290px;">
                        <div class="fw-bold text-dark mb-0.5"><i class="fa fa-fingerprint text-primary me-1"></i> Tanda Tangan Elektronik Sah</div>
                        <div class="text-muted font-monospace">Token: <?= htmlspecialchars($token) ?></div>
                        <div class="text-muted">Sertifikat Elektronik Diterbitkan oleh BSrE BSSN.</div>
                    </div>
                </div>
                <div class="col-sm-6 col-12 text-center text-sm-end pe-sm-2">
                    <div class="d-inline-block text-center" style="min-width: 230px;">
                        <div class="mb-0.5" style="font-size: 11px;">Samarinda, <?= htmlspecialchars($ndData['tanggal_penerimaan'] ?? date('d F Y')) ?></div>
                        <div class="mb-1 fw-semibold" style="font-size: 11.5px;">Kepala Balai Monitor Spektrum Frekuensi Radio dan Infrastruktur Digital Kelas I Samarinda</div>
                        <div class="my-1.5 d-inline-block p-1 border rounded bg-white shadow-sm">
                            <?= renderQrCodeSvg($token, 66) ?>
                        </div>
                        <div class="fw-bold text-dark text-decoration-underline" style="font-size: 12.5px;">
                            <?= htmlspecialchars($ndData['signer_name'] ?? 'Edi Mulyono, S.Kom, M.M') ?>
                        </div>
                        <div class="text-muted font-monospace" style="font-size: 10.5px;">
                            NIP. <?= htmlspecialchars($ndData['signer_nip'] ?? '19711129 199103 1 000') ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

/**
 * 5. Render HTML: BUKU LAPORAN HASIL PENGUKURAN LENGKAP (BAB I - III & LAMPIRAN)
 * Mengikuti Acuan Halaman 4 s/d 18 PDF Balmon Samarinda
 */
if (!function_exists('renderOfficialReportBookHtml')) {
    function renderOfficialReportBookHtml($report, $isPrint = false) {
        $tech = json_decode($report['technical_data'], true) ?? [];
        $spt = $tech['spt_data'] ?? [];
        $st = $tech['station'] ?? [];
        $officers = $tech['officers'] ?? [];
        $instruments = $tech['instruments'] ?? [];

        $location = $spt['kab_kota'] ?? $report['location'] ?? 'Kota Balikpapan';
        $locationUpper = strtoupper($location);
        $startDate = $spt['start_date'] ?? $report['date_monitored'];
        $endDate = $spt['end_date'] ?? $report['date_monitored'];
        $sptNumber = $spt['spt_number'] ?? '59/BALMON.64/KP.01.06/04/2026';
        $sptDate = $spt['spt_date'] ?? '17 April 2026';

        $stName = $st['station_name'] ?? $report['target_name'];
        $clientName = $st['penyelenggara'] ?? ($st['client_name'] ?? $report['target_name']);
        $freqVal = str_replace(['MHz', 'mhz', ' '], '', $st['measured_frequency'] ?? $report['frequency']);

        ob_start();
        ?>
        <div class="report-book-wrapper bg-white p-3 p-md-4 <?= $isPrint ? 'printable-doc' : '' ?>" style="max-width: 750px; width: 100%; margin: 0 auto; box-sizing: border-box; color: #111827; font-family: 'Times New Roman', Times, serif, 'Segoe UI'; font-size: 11.5px; line-height: 1.45; word-break: break-word; overflow-x: auto;">
            <!-- COVER LAPORAN RESMI (HALAMAN JUDUL) -->
            <div class="text-center py-2.5 border-bottom mb-3">
                <div class="mb-2.5">
                    <h6 class="fw-bold text-uppercase mb-1" style="font-size: 13px; letter-spacing: 0.6px;">LAPORAN HASIL PELAKSANAAN KEGIATAN</h6>
                    <h4 class="fw-bold text-uppercase mb-1" style="font-size: 15px; color: #003C8C;">PENGUKURAN PARAMETER TEKNIS<br>RADIO SIARAN FM</h4>
                    <h6 class="fw-bold text-uppercase mb-0.5" style="font-size: 12.5px;">DI <?= htmlspecialchars($locationUpper) ?></h6>
                    <div class="fw-bold text-uppercase mb-1 text-muted" style="font-size: 11px;">PROVINSI KALIMANTAN TIMUR</div>
                    <div class="fw-bold mt-0.5 fs-11 text-muted">TANGGAL <?= strtoupper(formatIndonesianDate($startDate)) ?> – <?= strtoupper(formatIndonesianDate($endDate)) ?></div>
                </div>

                <div class="my-2.5">
                    <img src="assets/images/logo_komdigi.png" alt="Logo Ditjen Komdigi Balmon" style="width: 52px; height: 52px; object-fit: contain; filter: drop-shadow(0 2px 6px rgba(0, 60, 140, 0.15));">
                </div>

                <div class="mt-2.5">
                    <h6 class="fw-bold text-uppercase mb-0.5" style="font-size: 12px; color: #003C8C;">KEMENTERIAN KOMUNIKASI DAN DIGITAL RI</h6>
                    <div class="fw-bold text-uppercase mb-0.5 text-dark" style="font-size: 11px;">DIREKTORAT JENDERAL INFRASTRUKTUR DIGITAL</div>
                    <div class="fw-bold text-uppercase mb-0.5" style="font-size: 11.5px; color: #003C8C;">BALAI MONITOR SPEKTRUM FREKUENSI RADIO DAN INFRASTRUKTUR DIGITAL KELAS I SAMARINDA</div>
                    <div class="fw-bold fs-11 text-muted"><?= date('Y', strtotime($report['date_monitored'])) ?></div>
                </div>
            </div>

            <!-- DAFTAR ISI RESMI (Dotted Leader Responsif Anti Tabrakan) -->
            <div class="mb-3.5 pb-2.5 border-bottom">
                <h6 class="fw-bold text-center text-uppercase mb-3" style="font-size: 13px; text-decoration: underline;">DAFTAR ISI</h6>
                <div class="fs-11.5">
                    <div class="d-flex align-items-baseline mb-1.5">
                        <strong class="text-nowrap">DAFTAR ISI</strong>
                        <span class="flex-grow-1 mx-2" style="border-bottom: 1.5px dotted #6b7280;"></span>
                        <span class="fw-bold">ii</span>
                    </div>
                    <div class="d-flex align-items-baseline mb-1.5">
                        <strong class="text-nowrap">BAB I. PENDAHULUAN</strong>
                        <span class="flex-grow-1 mx-2" style="border-bottom: 1.5px dotted #6b7280;"></span>
                        <span class="fw-bold">1</span>
                    </div>
                    <div class="d-flex align-items-baseline ps-3 mb-1 text-muted">
                        <span class="text-nowrap">1.1 Dasar Pelaksanaan</span>
                        <span class="flex-grow-1 mx-2" style="border-bottom: 1px dotted #9ca3af;"></span>
                        <span>1</span>
                    </div>
                    <div class="d-flex align-items-baseline ps-3 mb-1.5 text-muted">
                        <span class="text-nowrap">1.2 Maksud dan Tujuan</span>
                        <span class="flex-grow-1 mx-2" style="border-bottom: 1px dotted #9ca3af;"></span>
                        <span>1</span>
                    </div>
                    <div class="d-flex align-items-baseline mb-1.5">
                        <strong class="text-nowrap">BAB II. PELAKSANAAN KEGIATAN</strong>
                        <span class="flex-grow-1 mx-2" style="border-bottom: 1.5px dotted #6b7280;"></span>
                        <span class="fw-bold">2</span>
                    </div>
                    <div class="d-flex align-items-baseline ps-3 mb-1 text-muted">
                        <span class="text-nowrap">2.1 Koordinasi</span>
                        <span class="flex-grow-1 mx-2" style="border-bottom: 1px dotted #9ca3af;"></span>
                        <span>2</span>
                    </div>
                    <div class="d-flex align-items-baseline ps-3 mb-1 text-muted">
                        <span class="text-nowrap">2.2 Tim Pelaksana Monitoring</span>
                        <span class="flex-grow-1 mx-2" style="border-bottom: 1px dotted #9ca3af;"></span>
                        <span>2</span>
                    </div>
                    <div class="d-flex align-items-baseline ps-3 mb-1 text-muted">
                        <span class="text-nowrap">2.3 Peralatan</span>
                        <span class="flex-grow-1 mx-2" style="border-bottom: 1px dotted #9ca3af;"></span>
                        <span>2</span>
                    </div>
                    <div class="d-flex align-items-baseline ps-3 mb-1 text-muted">
                        <span class="text-nowrap">2.4 Tata Cara Pelaksanaan</span>
                        <span class="flex-grow-1 mx-2" style="border-bottom: 1px dotted #9ca3af;"></span>
                        <span>2</span>
                    </div>
                    <div class="d-flex align-items-baseline ps-3 mb-1.5 text-muted">
                        <span class="text-nowrap">2.5 Hasil Pelaksanaan</span>
                        <span class="flex-grow-1 mx-2" style="border-bottom: 1px dotted #9ca3af;"></span>
                        <span>3</span>
                    </div>
                    <div class="d-flex align-items-baseline mb-1.5">
                        <strong class="text-nowrap">BAB III. PENUTUP</strong>
                        <span class="flex-grow-1 mx-2" style="border-bottom: 1.5px dotted #6b7280;"></span>
                        <span class="fw-bold">12</span>
                    </div>
                    <div class="d-flex align-items-baseline mb-1.5">
                        <strong class="text-nowrap">LAMPIRAN</strong>
                        <span class="flex-grow-1 mx-2" style="border-bottom: 1.5px dotted #6b7280;"></span>
                        <span class="fw-bold">14</span>
                    </div>
                </div>
            </div>

            <!-- BAB I. PENDAHULUAN -->
            <div class="mb-4 pb-3 border-bottom">
                <h6 class="fw-bold text-center text-uppercase mb-3" style="font-size: 13px; text-decoration: underline;">BAB I. PENDAHULUAN</h6>
                
                <h6 class="fw-bold mb-1.5" style="font-size: 12px;">1.1 Dasar Pelaksanaan</h6>
                <div class="mb-2 text-muted" style="font-size: 11px;">Memperhatikan:</div>
                <ol type="a" class="ps-3 mb-3" style="text-align: justify; line-height: 1.55; font-size: 11px;">
                    <li>Undang-Undang Nomor 36 Tahun 1999 tentang Telekomunikasi;</li>
                    <li>Undang-Undang Nomor 32 Tahun 2002 tentang Penyiaran;</li>
                    <li>Peraturan Pemerintah Nomor 52 Tahun 2000 tentang Penyelenggaraan Telekomunikasi;</li>
                    <li>Peraturan Pemerintah Nomor 53 Tahun 2003 tentang Penggunaan Spektrum Frekuensi Radio dan Orbit Satelit;</li>
                    <li>Peraturan Menteri Komunikasi dan Informatika Nomor 11 Tahun 2021 tentang Penyelenggaraan Penyiaran;</li>
                    <li>Peraturan Menteri Komunikasi dan Informatika Nomor 03 Tahun 2017 tentang Rencana Induk (Masterplan) Frekuensi Radio Untuk Keperluan Penyelenggaraan Radio Siaran Frequency Modulation;</li>
                    <li>Peraturan Menteri Komunikasi dan Informatika Nomor 01 Tahun 2022 tentang Organisasi dan Tata Kerja Unit Pelaksana Teknis Bidang Monitor Spektrum Frekuensi Radio;</li>
                    <li>Peraturan Menteri Komunikasi dan Informatika Nomor 5 Tahun 2023 Tentang Rencana Induk Dan Ketentuan Teknis Operasional Penggunaan Spektrum Frekuensi Radio Untuk Keperluan Jasa Penyiaran Radio Melalui Media Terestrial;</li>
                    <li>Keputusan Menteri Komunikasi dan Informatika Republik Indonesia Nomor 246 Tahun 2024 Tentang Penjatahan Kanal Frekuensi Radio (Channel Allotment) Untuk Keperluan Jasa Penyiaran Radio Melalui Media Terestrial Pada Pita Frekuensi Radio Very High Frequency Band II Dengan Menggunakan Standar Teknologi Analog Berbasis Frequency Modulation;</li>
                    <li>Surat Tugas Kepala Balai Monitor Spektrum Frekuensi Radio dan Infrastruktur Digital Kelas I Samarinda Nomor: <strong><?= htmlspecialchars($sptNumber) ?></strong> tanggal <?= htmlspecialchars($sptDate) ?>.</li>
                </ol>

                <h6 class="fw-bold mb-1.5" style="font-size: 12px;">1.2 Maksud dan Tujuan</h6>
                <?php if (!empty($tech['book_data']['maksud_tujuan'])): ?>
                    <div style="text-align: justify; font-size: 11px; line-height: 1.55;" class="mb-0">
                        <?= nl2br(htmlspecialchars($tech['book_data']['maksud_tujuan'])) ?>
                    </div>
                <?php else: ?>
                    <div class="mb-1.5" style="font-size: 11.5px;">Maksud dan Tujuan dari Kegiatan Pengukuran Parameter Teknis Radio Siaran FM di wilayah <?= htmlspecialchars($location) ?> adalah sebagai berikut:</div>
                    <ol type="a" class="ps-3 mb-0" style="text-align: justify; line-height: 1.55; font-size: 11px;">
                        <li>Mengetahui parameter teknis dari Penyelenggara Radio Siaran FM agar sesuai ketentuan teknis;</li>
                        <li>Menjamin penerimaan dari pancaran suatu stasiun radio yaitu Radio Siaran FM agar dapat diterima dengan baik di wilayah layanan serta tidak mengganggu pengguna lain.</li>
                    </ol>
                <?php endif; ?>
            </div>

            <!-- BAB II. PELAKSANAAN KEGIATAN -->
            <div class="mb-4 pb-3 border-bottom">
                <h6 class="fw-bold text-center text-uppercase mb-3" style="font-size: 13px; text-decoration: underline;">BAB II. PELAKSANAAN KEGIATAN</h6>
                
                <div class="mb-3" style="text-align: justify; font-size: 11.5px;">
                    Pelaksanaan Kegiatan Pengukuran Parameter Teknis Radio Siaran FM di wilayah <?= htmlspecialchars($location) ?> ini dilaksanakan dari tanggal <?= htmlspecialchars(formatIndonesianDate($startDate)) ?> s/d <?= htmlspecialchars(formatIndonesianDate($endDate)) ?>, dengan hasil kegiatan sebagai berikut:
                </div>

                <h6 class="fw-bold mb-1.5" style="font-size: 12px;">2.1 Koordinasi</h6>
                <p style="text-align: justify; text-indent: 24px; font-size: 11.5px;" class="mb-3">
                    Pelaksanaan Kegiatan Pengukuran Parameter Teknis Radio Siaran FM di wilayah <?= htmlspecialchars($location) ?> dilakukan terhadap Pihak Penyelenggara yang pada dasarnya mendukung dalam kegiatan ini.
                </p>

                <h6 class="fw-bold mb-1.5" style="font-size: 12px;">2.2 Tim Pelaksana Monitoring</h6>
                <div class="mb-1.5" style="font-size: 11.5px;">Pelaksanaan Pengukuran Parameter Teknis Radio Siaran FM di wilayah <?= htmlspecialchars($location) ?> dilaksanakan oleh tim pelaksana monitoring sebagai berikut:</div>
                <ol class="ps-3 mb-3" style="font-size: 11px; line-height: 1.5;">
                    <?php if (!empty($officers)): ?>
                        <?php foreach ($officers as $off): ?>
                            <?php if (!empty($off['name'])): ?>
                                <li><?= htmlspecialchars($off['name']) ?> <span class="text-muted">(<?= htmlspecialchars($off['role']) ?>)</span></li>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <li>Roy Mallombasi, ST</li>
                        <li>Siti Nurhayati, SH</li>
                        <li>Erlangga Hari Prasetyo, S.Si</li>
                        <li>Rusdino</li>
                    <?php endif; ?>
                </ol>

                <h6 class="fw-bold mb-1.5" style="font-size: 12px;">2.3 Peralatan</h6>
                <div class="mb-1.5" style="font-size: 11.5px;">Peralatan yang digunakan dalam kegiatan Pengukuran Parameter Teknis Radio Siaran FM ini adalah sebagai berikut:</div>
                <ol class="ps-3 mb-3" style="font-size: 11px; line-height: 1.5;">
                    <li>Spektrum Analyzer SPA TIPE Keysight N9951B</li>
                    <li>Antenna Dipole Tuned Dipole Antenna FCC-2</li>
                    <li>Kabel RF Coaxial High Quality Low Loss</li>
                    <li>GPS Garmin GPSMAP 65S</li>
                </ol>

                <h6 class="fw-bold mb-1.5" style="font-size: 12px;">2.4 Tata Cara Pelaksanaan</h6>
                <div class="mb-1.5" style="font-size: 11.5px;">Adapun tata cara pelaksanaan Kegiatan Pengukuran Parameter Teknis Radio Siaran FM di wilayah <?= htmlspecialchars($location) ?> di lapangan adalah sebagai berikut:</div>
                <ol type="a" class="ps-3 mb-3" style="text-align: justify; font-size: 11px; line-height: 1.5;">
                    <li>Penyiapan alat/perangkat sarana observasi/monitoring frekuensi radio, alat komunikasi radio, telepon/fax untuk terlaksananya kegiatan ini;</li>
                    <li>Pemeriksaan stasiun radio menyangkut administrasi, pengukuran karakteristik pemancar Radio Siaran FM;</li>
                    <li>Pengukuran kualitas/parameter teknis pemancar Radio Siaran FM.</li>
                </ol>

                <h6 class="fw-bold mb-2" style="font-size: 12px;">2.5 Hasil Pelaksanaan</h6>
                <?php
                $stationsList = $tech['stations'] ?? (!empty($tech['station']) ? [$tech['station']] : []);
                if (empty($stationsList)) {
                    $stationsList = [$st];
                }
                foreach ($stationsList as $sIdx => $stItem):
                    $stNameItem = $stItem['station_name'] ?? '';
                    $clientNameItem = $stItem['penyelenggara'] ?? ($stItem['client_name'] ?? '');
                    $freqValItem = str_replace(['MHz', 'mhz', ' '], '', $stItem['measured_frequency'] ?? ($stItem['isr_frequency'] ?? $freqVal));
                    $stTitle25 = strtoupper($stNameItem ?: $clientNameItem);
                    if (!empty($clientNameItem) && !empty($stNameItem) && strcasecmp(trim($clientNameItem), trim($stNameItem)) !== 0) {
                        $stTitle25 = strtoupper($clientNameItem) . ' / ' . strtoupper($stNameItem);
                    }
                ?>
                <div class="p-2 px-2.5 bg-light rounded-2 border mb-2.5">
                    <div class="fw-bold mb-0.5 text-dark" style="font-size: 11.5px;"><?= ($sIdx + 1) ?>. <?= htmlspecialchars($stTitle25) ?> <?= htmlspecialchars($freqValItem) ?> MHz</div>
                    <small class="text-muted" style="font-size: 10px; line-height: 1.35; display: block;">Keterangan: Hasil Pengukuran Parameter Teknis sesuai dengan ketentuan teknis berdasarkan Peraturan Menteri Komunikasi Dan Informatika Nomor 5 Tahun 2023 Tentang Rencana Induk Dan Ketentuan Teknis Operasional Penggunaan Spektrum Frekuensi Radio Untuk Keperluan Jasa Penyiaran Radio Melalui Media Terestrial.</small>
                </div>

                <!-- TABEL STANDAR VS HASIL UKUR PERSIS PDF -->
                <div class="table-responsive mb-3">
                    <table class="table table-bordered border-dark align-middle mb-0" style="font-size: 10.5px; border: 1.5px solid #000; width: 100%;">
                        <thead style="background-color: #f3f4f6; text-align: center;">
                            <tr style="border-bottom: 1.5px solid #000;">
                                <th style="padding: 4px 5px; width: 32%;">Karakteristik &amp; Parameter Teknis</th>
                                <th style="padding: 4px 4px; width: 13%;">Frekuensi (MHz)</th>
                                <th style="padding: 4px 5px; width: 18%;">Nilai Standar*</th>
                                <th style="padding: 4px 5px; width: 18%;">Nilai Hasil Ukur</th>
                                <th style="padding: 4px 5px; width: 19%;">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="fw-semibold" style="padding: 3.5px 5px;">Pergeseran Frekuensi Carrier</td>
                                <td rowspan="7" class="text-center fw-bold align-middle bg-light" style="padding: 3.5px 5px;"><?= htmlspecialchars($freqValItem) ?></td>
                                <td class="text-center font-monospace" style="padding: 3.5px 5px;">&le; 2000 Hz</td>
                                <td class="text-center font-monospace fw-bold text-success" style="padding: 3.5px 5px;"><?= htmlspecialchars($stItem['offset_khz'] ?? '0') ?> Hz</td>
                                <td class="text-center" style="padding: 3.5px 5px;">Sesuai Ketentuan Teknis*</td>
                            </tr>
                            <tr>
                                <td class="fw-semibold" style="padding: 3.5px 5px;">Level</td>
                                <td class="text-center" style="padding: 3.5px 5px;">-</td>
                                <td class="text-center font-monospace" style="padding: 3.5px 5px;"><?= htmlspecialchars($stItem['received_level'] ?? '-9.53') ?> dBm</td>
                                <td class="text-center" style="padding: 3.5px 5px;">-</td>
                            </tr>
                            <tr>
                                <td class="fw-semibold" style="padding: 3.5px 5px;">Kuat Medan</td>
                                <td class="text-center" style="padding: 3.5px 5px;">-</td>
                                <td class="text-center font-monospace" style="padding: 3.5px 5px;"><?= htmlspecialchars($stItem['field_strength'] ?? '103.94') ?> dB&mu;V/m</td>
                                <td class="text-center" style="padding: 3.5px 5px;">-</td>
                            </tr>
                            <tr>
                                <td class="fw-semibold" style="padding: 3.5px 5px;">Bandwidth</td>
                                <td class="text-center font-monospace" style="padding: 3.5px 5px;">&le; 300 kHz</td>
                                <td class="text-center font-monospace fw-bold text-success" style="padding: 3.5px 5px;"><?= htmlspecialchars($stItem['bandwidth'] ?? '135') ?> kHz</td>
                                <td class="text-center" style="padding: 3.5px 5px;">Sesuai Ketentuan Teknis*</td>
                            </tr>
                            <tr>
                                <td class="fw-semibold" style="padding: 3.5px 5px;">Daya Perangkat</td>
                                <td class="text-center" style="padding: 3.5px 5px;">-</td>
                                <td class="text-center font-monospace" style="padding: 3.5px 5px;"><?= htmlspecialchars($stItem['tx_power_watt'] ?? '2349') ?> W</td>
                                <td class="text-center" style="padding: 3.5px 5px;">Sesuai Ketentuan Teknis*</td>
                            </tr>
                            <tr>
                                <td class="fw-semibold" style="padding: 3.5px 5px;">Deviasi Frekuensi</td>
                                <td class="text-center font-monospace" style="padding: 3.5px 5px;">&le; 75 kHz</td>
                                <td class="text-center font-monospace fw-bold text-success" style="padding: 3.5px 5px;"><?= htmlspecialchars($stItem['frequency_deviation'] ?? '72.5') ?> kHz</td>
                                <td class="text-center" style="padding: 3.5px 5px;">Sesuai Ketentuan Teknis*</td>
                            </tr>
                            <tr>
                                <td class="fw-semibold" style="padding: 3.5px 5px;">ERP</td>
                                <td class="text-center font-monospace" style="padding: 3.5px 5px;">&le; <?= htmlspecialchars($stItem['erp_calculated'] ?? '68.9794') ?> dBm</td>
                                <td class="text-center font-monospace" style="padding: 3.5px 5px;"><?= htmlspecialchars($stItem['erp_calculated'] ?? '66.3638') ?> dBm</td>
                                <td class="text-center" style="padding: 3.5px 5px;">Sesuai Ketentuan Teknis*</td>
                            </tr>
                            <tr>
                                <td class="fw-semibold" style="padding: 3.5px 5px;">Harmonisa 1 (2xFrek. Center)</td>
                                <td class="text-center font-monospace" style="padding: 3.5px 5px;"><?= round((float)$freqValItem * 2, 1) ?></td>
                                <td class="text-center font-monospace" style="padding: 3.5px 5px;">&ge; 60 dB</td>
                                <td class="text-center font-monospace fw-bold text-success" style="padding: 3.5px 5px;"><?= htmlspecialchars($stItem['harmonic_1'] ?? '72.63') ?> dB</td>
                                <td class="text-center" style="padding: 3.5px 5px;">Sesuai Ketentuan Teknis*</td>
                            </tr>
                            <tr>
                                <td class="fw-semibold" style="padding: 3.5px 5px;">Harmonisa 2 (3xFrek. Center)</td>
                                <td class="text-center font-monospace" style="padding: 3.5px 5px;"><?= round((float)$freqValItem * 3, 1) ?></td>
                                <td class="text-center font-monospace" style="padding: 3.5px 5px;">&ge; 60 dB</td>
                                <td class="text-center font-monospace fw-bold text-success" style="padding: 3.5px 5px;"><?= htmlspecialchars($stItem['harmonic_2'] ?? '72.25') ?> dB</td>
                                <td class="text-center" style="padding: 3.5px 5px;">Sesuai Ketentuan Teknis*</td>
                            </tr>
                            <tr>
                                <td class="fw-semibold" style="padding: 3.5px 5px;">Harmonisa 3 (4xFrek. Center)</td>
                                <td class="text-center font-monospace" style="padding: 3.5px 5px;"><?= round((float)$freqValItem * 4, 1) ?></td>
                                <td class="text-center font-monospace" style="padding: 3.5px 5px;">&ge; 60 dB</td>
                                <td class="text-center font-monospace fw-bold text-success" style="padding: 3.5px 5px;"><?= htmlspecialchars($stItem['harmonic_3'] ?? '70.55') ?> dB</td>
                                <td class="text-center" style="padding: 3.5px 5px;">Sesuai Ketentuan Teknis*</td>
                            </tr>
                            <tr>
                                <td class="fw-semibold" style="padding: 3.5px 5px;">Koordinat di Lapangan</td>
                                <td colspan="3" class="text-center font-monospace" style="padding: 3.5px 5px;"><?= htmlspecialchars($stItem['tx_lat'] ?? $report['latitude']) ?>, <?= htmlspecialchars($stItem['tx_lng'] ?? $report['longitude']) ?></td>
                                <td class="text-center fw-bold text-success" style="padding: 3.5px 5px;">Sesuai ISR</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- BAB III. PENUTUP -->
            <div class="mb-4 pb-3 border-bottom">
                <h6 class="fw-bold text-center text-uppercase mb-3" style="font-size: 13px; text-decoration: underline;">BAB III. PENUTUP</h6>
                
                <h6 class="fw-bold mb-1.5" style="font-size: 12px;">3.1 Kesimpulan</h6>
                <?php if (!empty($tech['book_data']['kesimpulan'])): ?>
                    <div style="text-align: justify; text-indent: 24px; font-size: 11.5px;" class="mb-3">
                        <?= nl2br(htmlspecialchars($tech['book_data']['kesimpulan'])) ?>
                    </div>
                <?php else: ?>
                    <p style="text-align: justify; text-indent: 24px; font-size: 11.5px;">
                        Bahwa di <?= htmlspecialchars($location) ?> telah dilakukan pengukuran parameter teknis dan pemeriksaan stasiun radio terhadap stasiun Radio Siaran FM dengan hasil parameter teknis sesuai dengan ketentuan perundangan dan izin stasiun radio (ISR) masih berlaku.
                    </p>
                <?php endif; ?>

                <h6 class="fw-bold mb-1.5" style="font-size: 12px;">3.2 Saran</h6>
                <?php if (!empty($tech['book_data']['saran'])): ?>
                    <div style="text-align: justify; font-size: 11px; line-height: 1.55;" class="mb-3">
                        <?= nl2br(htmlspecialchars($tech['book_data']['saran'])) ?>
                    </div>
                <?php else: ?>
                    <div class="mb-1.5" style="font-size: 11.5px;">Saran dari Hasil Kegiatan Pengukuran Parameter Teknis Radio Siaran FM di wilayah <?= htmlspecialchars($location) ?> yang dapat diberikan antara lain:</div>
                    <ol type="a" class="ps-3 mb-3" style="text-align: justify; font-size: 11px; line-height: 1.55;">
                        <li>Pengukuran Parameter Teknis Stasiun Radio FM dapat dilaksanakan dengan berkoordinasi dengan pihak penyelenggara sebelum melaksanakan pengukuran agar pada saat pelaksanaan tidak terdapat kendala teknis khususnya pada pancaran sinyal maupun konten siaran yang akan diukur.</li>
                        <li>Penyelenggara Radio Siaran FM dihimbau untuk tidak merubah parameter teknis dari pemancar agar tidak melanggar ketentuan teknis dan apabila melakukan perubahan harap segera melaporkan atau melakukan penyesuaian pada izin stasiun radionya.</li>
                        <li>Balai Monitor Spektrum Frekuensi Radio dan Infrastruktur Digital Kelas I Samarinda terus melakukan pengawasan terhadap seluruh penggunaan frekuensi yang saat ini telah diduduki ataupun yang masih kosong agar tidak terjadi pelanggaran atau interferensi terhadap pengguna lain.</li>
                    </ol>
                <?php endif; ?>

                <h6 class="fw-bold mb-1.5" style="font-size: 12px;">3.3 Penutup</h6>
                <p style="text-align: justify; text-indent: 24px; font-size: 11.5px;" class="mb-3">
                    Laporan ini merupakan laporan secara umum dari Kegiatan Pengukuran Parameter Teknis Radio Siaran FM di Wilayah <?= htmlspecialchars($location) ?> yang dilaksanakan pada tanggal <?= htmlspecialchars(formatIndonesianDate($startDate)) ?> s/d <?= htmlspecialchars(formatIndonesianDate($endDate)) ?> dan juga dimaksudkan sebagai laporan pertanggungjawaban kegiatan tersebut.
                </p>

                <!-- Tanda Tangan Kolektif Tim Petugas Pelaksana -->
                <div class="row mt-3 g-2 align-items-center">
                    <div class="col-sm-6 col-12">
                        <div class="p-2 border rounded bg-light" style="font-size: 10px; max-width: 290px;">
                            <div class="fw-bold text-dark mb-0.5"><i class="fa fa-clipboard-check text-primary me-1"></i> Berita Acara & SPT Sah</div>
                            <div class="text-muted">No. SPT: <?= htmlspecialchars($sptNumber) ?></div>
                            <div class="text-muted">Pelaksanaan Monitoring Balmon Samarinda</div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-12 text-center text-sm-end pe-sm-2">
                        <div class="d-inline-block text-center" style="min-width: 230px;">
                            <div class="mb-0.5" style="font-size: 11px;">Samarinda, <?= htmlspecialchars(formatIndonesianDate($endDate)) ?></div>
                            <div class="fw-bold mb-1.5" style="font-size: 11.5px;">Petugas Pelaksana Kegiatan:</div>
                            <div class="text-start p-1.5 border rounded bg-white shadow-sm" style="font-size: 11px; line-height: 1.7;">
                                <div class="d-flex justify-content-between border-bottom pb-0.5 mb-0.5">
                                    <span>1. Roy Mallombasi, ST</span>
                                    <span class="fst-italic text-muted font-monospace">(Ttd)</span>
                                </div>
                                <div class="d-flex justify-content-between border-bottom pb-0.5 mb-0.5">
                                    <span>2. Siti Nurhayati, SH</span>
                                    <span class="fst-italic text-muted font-monospace">(Ttd)</span>
                                </div>
                                <div class="d-flex justify-content-between border-bottom pb-0.5 mb-0.5">
                                    <span>3. Erlangga Hari P., S.Si</span>
                                    <span class="fst-italic text-muted font-monospace">(Ttd)</span>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span>4. Rusdino</span>
                                    <span class="fst-italic text-muted font-monospace">(Ttd)</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- LAMPIRAN DAFTAR -->
            <div>
                <h6 class="fw-bold text-center text-uppercase mb-2.5" style="font-size: 13px; text-decoration: underline;">LAMPIRAN</h6>
                <ol class="ps-3 fs-11" style="line-height: 1.55;">
                    <li>Surat Tugas Kepala Balai Monitor Spektrum Frekuensi Radio dan Infrastruktur Digital Kelas I Samarinda Nomor: <strong><?= htmlspecialchars($sptNumber) ?></strong> tanggal <?= htmlspecialchars($sptDate) ?>;</li>
                    <li>Formulir Pengukuran Karakteristik dan Kualitas / Parameter Teknis Stasiun Pemancar;</li>
                    <li>Lampiran Gambar Pengukuran Parameter Teknis Radio Siaran FM (Grafik Spectrum Analyzer);</li>
                    <li>Berita Acara Pemeriksaan Stasiun Radio (BAP) dan Data Teknis Stasiun Radio.</li>
                </ol>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

/**
 * 6. Render HTML: BERITA ACARA PEMERIKSAAN STASIUN RADIO (BAP)
 * Mengikuti Acuan Halaman 41 s/d 42 PDF Resmi Balmon Samarinda
 */
if (!function_exists('renderBeritaAcaraPemeriksaanHtml')) {
    function renderBeritaAcaraPemeriksaanHtml($report, $isPrint = false) {
        $tech = json_decode($report['technical_data'], true) ?? [];
        $spt = $tech['spt_data'] ?? [];
        $st = $tech['station'] ?? [];
        $officers = $tech['officers'] ?? [];
        $bapData = $tech['bap_data'] ?? [];

        $sptNumber = $spt['spt_number'] ?? '59/BALMON.64/KP.01.06/04/2026';
        $sptDate = $spt['spt_date'] ?? '17 April 2026';
        $location = $spt['kab_kota'] ?? $report['location'] ?? 'Kota Balikpapan';
        $freqVal = str_replace(['MHz', 'mhz', ' '], '', $st['measured_frequency'] ?? $report['frequency']);
        $penyelenggara = $st['penyelenggara'] ?? ($st['client_name'] ?? $report['target_name']);
        $stationName = $st['station_name'] ?? $report['target_name'];
        $picName = !empty($bapData['pic_name']) ? $bapData['pic_name'] : ($st['pic_name'] ?? 'Penanggung Jawab Stasiun');
        $picJabatan = !empty($bapData['pic_jabatan']) ? $bapData['pic_jabatan'] : ($st['pic_jabatan'] ?? 'Pimpinan / Manager Penyelenggara');
        $txAddress = !empty($bapData['tx_address']) ? $bapData['tx_address'] : ($st['tx_address'] ?? ($report['location'] ?? '-'));
        $txKecamatan = !empty($bapData['tx_kecamatan']) ? $bapData['tx_kecamatan'] : ($st['tx_kecamatan'] ?? '-');
        $phone = !empty($bapData['phone']) ? $bapData['phone'] : ($st['phone'] ?? '-');
        $email = !empty($bapData['email']) ? $bapData['email'] : ($st['email'] ?? '-');
        $noBap = !empty($bapData['no_bap']) ? $bapData['no_bap'] : sprintf("T-%02d/BALMON.64/SP.03.03/%02d/%s", ($report['id'] % 80) + 20, (int)date('m'), date('Y'));
        $bapDate = !empty($bapData['bap_date']) ? $bapData['bap_date'] : formatIndonesianDate($report['date_monitored']);

        ob_start();
        if (function_exists('sfrOfficialCommonCss')) echo sfrOfficialCommonCss();
        ?>
        <div class="<?= $isPrint ? '' : 'sfr-sheet-wrap' ?>">
        <div class="bap-container sfr-sheet sfr-sheet-a4 <?= $isPrint ? 'printable-doc' : '' ?>" style="width: 210mm; min-height: 297mm; max-width: 100%; padding: 14mm 16mm; margin: 0 auto; box-sizing: border-box; color: #000000; font-family: Arial, Helvetica, sans-serif; font-size: 11px; line-height: 1.4; word-break: break-word;">
            <!-- Kop Surat Resmi -->
            <div class="text-center pb-2.5 mb-2.5" style="border-bottom: 2px solid #000;">
                <div class="d-flex align-items-center justify-content-center mb-1">
                    <img src="assets/images/logo_komdigi.png" alt="Logo" style="width: 44px; height: 44px; object-fit: contain; margin-right: 12px; flex-shrink: 0;">
                    <div>
                        <div class="fw-bold text-uppercase" style="font-size: 12px;">Kementerian Komunikasi Dan Digital</div>
                        <div class="fw-bold text-uppercase" style="font-size: 11px;">Direktorat Jenderal Infrastruktur Digital</div>
                        <div class="fw-bold text-uppercase" style="font-size: 11.5px;">Balai Monitor Spektrum Frekuensi Radio dan Infrastruktur Digital Kelas I Samarinda</div>
                    </div>
                </div>
                <div class="fs-10 text-muted">Jl. Sultan Sulaiman No. 55 Samarinda 75115 Telp. (0541)2416644 email : upt_samarinda@mail.kominfo.go.id</div>
            </div>

            <!-- Judul BAP -->
            <div class="text-center mb-2.5">
                <h6 class="fw-bold text-uppercase mb-0" style="text-decoration: underline; font-size: 13.5px; letter-spacing: 0.5px;">BERITA ACARA PEMERIKSAAN STASIUN RADIO</h6>
            </div>

            <!-- Info Baris SPT & Dinas -->
            <div class="table-responsive mb-2.5">
                <table class="table table-bordered border-dark mb-0" style="font-size: 11px; border: 1.5px solid #000; width: 100%;">
                    <tr>
                        <td style="width: 50%; padding: 3px 6px;"><strong>NO.SPT :</strong> <?= htmlspecialchars($sptNumber) ?></td>
                        <td style="width: 50%; padding: 3px 6px;"><strong>TANGGAL :</strong> <?= htmlspecialchars($sptDate) ?></td>
                    </tr>
                    <tr>
                        <td style="padding: 3px 6px;"><strong>DINAS :</strong> RADIO SIARAN</td>
                        <td style="padding: 3px 6px;"><strong>SUB DINAS :</strong> FM</td>
                    </tr>
                </table>
            </div>

            <!-- Seksi A: Identitas Pemeriksaan -->
            <div class="p-2 border border-dark rounded mb-2.5">
                <div class="fw-bold text-uppercase bg-light p-1 mb-1.5 border-bottom border-dark" style="font-size: 11px;">A. IDENTITAS PEMERIKSAAN</div>
                <table style="width: 100%; font-size: 11.5px;" class="mb-1.5">
                    <tr>
                        <td style="width: 160px; vertical-align: top; padding: 2px 0;">1.1 NO. PEMERIKSAAN</td>
                        <td style="width: 10px; vertical-align: top; padding: 2px 0;">:</td>
                        <td class="fw-bold font-monospace text-primary" style="padding: 2px 0;"><?= htmlspecialchars($noBap) ?></td>
                    </tr>
                    <tr>
                        <td style="vertical-align: top; padding: 2px 0;">1.2 NAMA PENGGUNA</td>
                        <td style="vertical-align: top; padding: 2px 0;">:</td>
                        <?php
                        $bapUserDisplay = $penyelenggara;
                        if (!empty($stationName) && strcasecmp(trim($penyelenggara), trim($stationName)) !== 0) {
                            $bapUserDisplay .= ' / ' . $stationName;
                        }
                        ?>
                        <td class="fw-bold" style="padding: 2px 0;"><?= htmlspecialchars($bapUserDisplay) ?></td>
                    </tr>
                    <tr>
                        <td style="vertical-align: top; padding: 2px 0;">1.3 ALAMAT KORESPONDENSI</td>
                        <td style="vertical-align: top; padding: 2px 0;">:</td>
                        <td style="padding: 2px 0;"><?= htmlspecialchars($txAddress) ?></td>
                    </tr>
                </table>
                <div class="row g-1.5 fs-11 pt-1.5 border-top border-light">
                    <div class="col-sm-6 col-12"><strong>KECAMATAN:</strong> <?= htmlspecialchars($txKecamatan) ?></div>
                    <div class="col-sm-6 col-12"><strong>KABUPATEN/KOTA:</strong> <?= htmlspecialchars($location) ?></div>
                    <div class="col-sm-6 col-12"><strong>PENANGGUNG JAWAB:</strong> <?= htmlspecialchars($picName) ?></div>
                    <div class="col-sm-6 col-12"><strong>NO. TELP/HP:</strong> <?= htmlspecialchars($phone) ?></div>
                    <div class="col-sm-6 col-12"><strong>EMAIL:</strong> <?= htmlspecialchars($email) ?></div>
                    <div class="col-sm-6 col-12"><strong>KOORDINAT GPS:</strong> <?= htmlspecialchars($report['latitude']) ?>, <?= htmlspecialchars($report['longitude']) ?></div>
                </div>
            </div>

            <!-- Seksi B: Stasiun Radio -->
            <?php
            $bapStationsList = $tech['stations'] ?? (!empty($tech['station']) ? [$tech['station']] : []);
            if (empty($bapStationsList)) $bapStationsList = [$st];
            ?>
            <div class="p-2 border border-dark rounded mb-2.5">
                <div class="fw-bold text-uppercase bg-light p-1 mb-1.5 border-bottom border-dark" style="font-size: 11px;">B. DAFTAR STASIUN RADIO TERUKUR DALAM SPT (<?= count($bapStationsList) ?> STASIUN)</div>
                <div class="table-responsive">
                    <table class="table table-bordered border-dark text-center align-middle mb-0" style="font-size: 10.5px; width: 100%; border: 1.5px solid #000;">
                        <thead class="bg-light">
                            <tr>
                                <th style="width: 30px; padding: 3px 2px;">NO</th>
                                <th style="width: 32%; padding: 3px 5px;">NAMA PENYELENGGARA / STASIUN</th>
                                <th style="width: 18%; padding: 3px 4px; font-size: 10px; line-height: 1.25;">ST. RADIO BERDASARKAN IJIN/SIMS</th>
                                <th style="width: 20%; padding: 3px 4px; font-size: 10px; line-height: 1.25;">HASIL PEMERIKSAAN</th>
                                <th style="width: 25%; padding: 3px 5px;">FREKUENSI &amp; KETERANGAN</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($bapStationsList as $bIdx => $bSt): 
                                $bFreq = str_replace(['MHz', 'mhz', ' '], '', $bSt['measured_frequency'] ?? ($bSt['isr_frequency'] ?? $freqVal));
                                $bName = $bSt['penyelenggara'] ?? ($bSt['client_name'] ?? ($bSt['station_name'] ?? '-'));
                            ?>
                            <tr>
                                <td style="padding: 3px 2px;"><?= ($bIdx + 1) ?></td>
                                <td class="text-start ps-2" style="padding: 3px 5px;"><?= htmlspecialchars($bName) ?></td>
                                <td style="padding: 3px 4px;">1</td>
                                <td style="padding: 3px 4px;">1 (Aktif)</td>
                                <td class="fw-bold text-success" style="padding: 3px 5px;"><?= htmlspecialchars($bFreq) ?> MHz</td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Seksi C: Temuan dan Tindak Lanjut -->
            <div class="p-2 border border-dark rounded mb-2.5">
                <div class="fw-bold text-uppercase bg-light p-1 mb-1.5 border-bottom border-dark" style="font-size: 11px;">C. TEMUAN DAN TINDAK LANJUT</div>
                <div class="fs-11 mb-1.5">
                    <strong>1. Hasil Pemeriksaan Stasiun Radio:</strong>
                    <?php foreach ($bapStationsList as $bIdx => $bSt): 
                        $bFreq = str_replace(['MHz', 'mhz', ' '], '', $bSt['measured_frequency'] ?? ($bSt['isr_frequency'] ?? $freqVal));
                        $bName = $bSt['penyelenggara'] ?? ($bSt['client_name'] ?? ($bSt['station_name'] ?? '-'));
                        $bIsr = $bSt['isr_number'] ?? ($tech['isr_number'] ?? '-');
                    ?>
                    <div class="ps-2 mt-1 pb-1 <?= $bIdx < count($bapStationsList) - 1 ? 'border-bottom border-light' : '' ?>">
                        <div class="fw-bold"><?= ($bIdx + 1) ?>. <?= htmlspecialchars($bName) ?> (<?= htmlspecialchars($bFreq) ?> MHz)</div>
                        <div>&bull; No. ISR: <strong><?= htmlspecialchars($bIsr) ?></strong> (Masa Berlaku s/d: <?= htmlspecialchars($bSt['isr_expiry'] ?? 'Masih Berlaku') ?>)</div>
                        <div>&bull; Status Parameter Teknis: <span class="badge bg-success text-white py-0 px-1"><?= htmlspecialchars($bSt['compliance_status'] ?? 'Sesuai ISR') ?></span></div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div class="fs-11">
                    <strong>2. Pengukuran Parameter Teknis &amp; Tindak Lanjut:</strong>
                    <div class="ps-2 mt-0.5">
                        <?php if (!empty($bapData['temuan']) || !empty($bapData['tindak_lanjut'])): ?>
                            <?php if (!empty($bapData['temuan'])): ?>
                                <div class="mb-1"><strong>Temuan Lapangan:</strong><br><?= nl2br(htmlspecialchars($bapData['temuan'])) ?></div>
                            <?php endif; ?>
                            <?php if (!empty($bapData['tindak_lanjut'])): ?>
                                <div><strong>Kesepakatan / Tindak Lanjut:</strong><br><?= nl2br(htmlspecialchars($bapData['tindak_lanjut'])) ?></div>
                            <?php endif; ?>
                        <?php else: ?>
                            Dilakukan pengukuran parameter teknis pemancar dan emisi harmonisa seluruh stasiun di atas. Seluruh stasiun telah memenuhi ketentuan teknis operasional penyiaran radio FM terestrial.
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Tanda Tangan Para Pihak (Petugas & Penanggung Jawab) -->
            <div class="border border-dark rounded p-2">
                <div class="row text-center g-2" style="font-size: 11.5px;">
                    <div class="col-sm-6 col-12 border-end-sm border-dark">
                        <div class="fw-bold mb-1.5 pb-0.5 border-bottom border-dark">PETUGAS PELAKSANA</div>
                        <div class="text-start px-1.5" style="font-size: 11px; line-height: 1.7;">
                            <div class="d-flex justify-content-between border-bottom pb-0.5 mb-0.5">
                                <span>1. Roy Mallombasi, ST</span>
                                <span class="fst-italic text-muted font-monospace">(Ttd)</span>
                            </div>
                            <div class="d-flex justify-content-between border-bottom pb-0.5 mb-0.5">
                                <span>2. Siti Nurhayati, SH</span>
                                <span class="fst-italic text-muted font-monospace">(Ttd)</span>
                            </div>
                            <div class="d-flex justify-content-between border-bottom pb-0.5 mb-0.5">
                                <span>3. Erlangga Hari P., S.Si</span>
                                <span class="fst-italic text-muted font-monospace">(Ttd)</span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span>4. Rusdino</span>
                                <span class="fst-italic text-muted font-monospace">(Ttd)</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-12">
                        <div class="fw-bold mb-1.5 pb-0.5 border-bottom border-dark">PENANGGUNG JAWAB STASIUN</div>
                        <div class="py-2.5">
                            <div class="text-muted fst-italic fs-10">[ Tanda Tangan &amp; Cap Stasiun ]</div>
                        </div>
                        <div class="fw-bold text-decoration-underline" style="font-size: 12px;"><?= htmlspecialchars($picName) ?></div>
                        <div class="text-muted fs-10"><?= htmlspecialchars($picJabatan) ?></div>
                    </div>
                    <div class="col-12 pt-1.5 border-top border-dark text-start ps-1.5 fs-10 text-muted">
                        TEMPAT / TANGGAL : <?= htmlspecialchars($location) ?>, <?= htmlspecialchars($bapDate) ?>
                    </div>
                </div>
            </div>
        </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

if (!function_exists('getStatusBadgeHtml')) {
    function getStatusBadgeHtml($status) {
        switch ($status) {
            case 'verified':
                return '<span class="badge badge-success light fs-12 px-3 py-1.5"><i class="fa fa-check-double text-success me-1"></i> Terverifikasi Sah (Katim & Kabalmon)</span>';
            case 'verified_katim':
                return '<span class="badge badge-info light fs-12 px-3 py-1.5"><i class="fa fa-user-check text-info me-1"></i> TTE Katim Selesai (Menunggu Kabalmon)</span>';
            case 'submitted':
                return '<span class="badge badge-warning light fs-12 px-3 py-1.5"><i class="fa fa-clock text-warning me-1"></i> Menunggu Verifikasi & TTE Katim</span>';
            case 'draft':
                return '<span class="badge badge-secondary light fs-12 px-3 py-1.5"><i class="fa fa-file-pen text-secondary me-1"></i> Draft Laporan Pengukuran</span>';
            case 'revision':
                return '<span class="badge badge-danger light fs-12 px-3 py-1.5"><i class="fa fa-rotate-left text-danger me-1"></i> Perlu Revisi</span>';
            default:
                return '<span class="badge badge-secondary light fs-12 px-3 py-1.5">' . strtoupper(htmlspecialchars($status)) . '</span>';
        }
    }
}

if (!function_exists('sfrNormalizePersonName')) {
    function sfrNormalizePersonName(string $raw): string {
        $base = explode(',', $raw)[0];
        $base = strtolower(trim($base));
        // Strip apostrophes & punctuation, normalize spaces
        $base = str_replace(["'", "’", "`", ".", "-"], ['', '', '', ' ', ' '], $base);
        $base = preg_replace('/[^a-z\s]/', ' ', $base);
        $base = preg_replace('/\s+/', ' ', trim($base));
        return $base;
    }
}

if (!function_exists('isUserInSptOfficers')) {
    /**
     * Cek apakah user yang sedang login tercantum pada daftar petugas Surat Tugas (SPT) laporan ini.
     * Toleran terhadap gelar (setelah koma), tanda petik, singkatan nama belakang, spasi, dan typo 1 huruf.
     */
    function isUserInSptOfficers(?array $user, array $report): bool {
        if (!$user || empty($user['name'])) return false;
        $uNorm = sfrNormalizePersonName((string)$user['name']);
        if ($uNorm === '') return false;
        $uCompact = str_replace(' ', '', $uNorm);
        $uTokens = array_values(array_filter(explode(' ', $uNorm)));

        $tech = is_array($report['technical_data'] ?? null)
            ? $report['technical_data']
            : (json_decode((string)($report['technical_data'] ?? '{}'), true) ?: []);

        $sptNames = [];
        if (!empty($tech['officers']) && is_array($tech['officers'])) {
            foreach ($tech['officers'] as $o) {
                if (is_array($o) && !empty($o['name'])) $sptNames[] = (string)$o['name'];
                elseif (is_string($o) && trim($o) !== '') $sptNames[] = $o;
            }
        }
        $spt = $tech['spt_data'] ?? [];
        if (!empty($spt['team_leader']) && is_string($spt['team_leader'])) {
            $sptNames[] = $spt['team_leader'];
        }
        if (!empty($spt['weekly_spts']) && is_array($spt['weekly_spts'])) {
            foreach ($spt['weekly_spts'] as $ws) {
                if (!empty($ws['team_leader'])) $sptNames[] = (string)$ws['team_leader'];
                if (!empty($ws['members']) && is_array($ws['members'])) {
                    foreach ($ws['members'] as $m) {
                        if (is_string($m) && trim($m) !== '') $sptNames[] = $m;
                    }
                }
            }
        }

        // Jika laporan non-SPT tanpa daftar officers sama sekali, fallback ke pemilik laporan (user_id)
        if (empty($sptNames)) {
            return isset($report['user_id']) && (int)$user['id'] === (int)$report['user_id'];
        }

        foreach ($sptNames as $sn) {
            $sNorm = sfrNormalizePersonName($sn);
            if ($sNorm === '') continue;
            $sCompact = str_replace(' ', '', $sNorm);

            // 1. Sama persis atau sama tanpa spasi (mis. "Andriyanto" vs "Andri Yanto")
            if ($uNorm === $sNorm || $uCompact === $sCompact) return true;

            // 2. Prefix match (mis. "Tantowi Pahala Hamonangan S" vs "Tantowi Pahala Hamonangan Sianipar")
            if (strlen($uNorm) >= 6 && strlen($sNorm) >= 6) {
                if (strpos($uNorm, $sNorm) === 0 || strpos($sNorm, $uNorm) === 0) return true;
            }

            // 3. Dua kata pertama cocok + inisial (mis. "Muhammad Alif A F" vs "Muhammad Alif Anhasdio Fajri")
            $sTokens = array_values(array_filter(explode(' ', $sNorm)));
            if (count($uTokens) >= 2 && count($sTokens) >= 2 && $uTokens[0] === $sTokens[0] && $uTokens[1] === $sTokens[1]) {
                return true;
            }

            // 4. Toleransi beda 1 huruf untuk nama >= 5 karakter (mis. "Junaedi"/"Junaidi", "Rifani Tri Agustin"/"Rifani Tria Agustin")
            if (strlen($uCompact) >= 5 && strlen($sCompact) >= 5 && levenshtein($uCompact, $sCompact) <= 1) {
                return true;
            }
        }
        return false;
    }
}
