<?php
// api/update_draft_report.php
// Endpoint untuk menyimpan perubahan draft laporan mencakup:
// 1. Laporan Utama (BAB I - III)
// 2. Nota Dinas Katim
// 3. Berita Acara Pemeriksaan (BAP)
// 4. Lampiran Hasil Ukur (Parameter Teknis Stasiun Radio FM)

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/auth.php';
requireAuth();
require_once __DIR__ . '/../includes/nota_dinas_helper.php';

$pdo = getDbConnection();
$currentUser = currentUser();

$input = (!empty($input) && is_array($input)) ? $input : (json_decode(file_get_contents('php://input'), true) ?? []);
$reportId = (int)($input['report_id'] ?? 0);

if (!$reportId) {
    echo json_encode(['success' => false, 'message' => 'ID draft laporan tidak valid.']);
    exit;
}

try {
    // 1. Validasi keberadaan & status draft laporan
    $stmt = $pdo->prepare("SELECT * FROM monitoring_reports WHERE id = ?");
    $stmt->execute([$reportId]);
    $report = $stmt->fetch();

    if (!$report) {
        echo json_encode(['success' => false, 'message' => 'Draft laporan tidak ditemukan.']);
        exit;
    }

    if ($report['status'] !== 'draft') {
        echo json_encode(['success' => false, 'message' => 'Hanya laporan berstatus draft yang dapat diedit. Status saat ini: ' . $report['status']]);
        exit;
    }

    $laporanUtama = $input['laporan_utama'] ?? [];
    $notaDinas    = $input['nota_dinas'] ?? [];
    $beritaAcara  = $input['berita_acara'] ?? [];
    $stationsInput = $input['stations'] ?? [];

    if (empty($stationsInput) || !is_array($stationsInput)) {
        echo json_encode(['success' => false, 'message' => 'Minimal satu data stasiun ukur harus disertakan dalam Lampiran Hasil Ukur.']);
        exit;
    }

    // 2. Decode existing technical data
    $tech = json_decode($report['technical_data'], true) ?? [];

    // Format & sanitasi daftar stasiun ukur
    $cleanStations = [];
    foreach ($stationsInput as $sIdx => $st) {
        $stName = trim($st['station_name'] ?? '');
        $clName = trim($st['client_name'] ?? ($st['penyelenggara'] ?? ''));
        if (empty($stName) && empty($clName)) {
            $stName = 'Stasiun FM #' . ($sIdx + 1);
            $clName = $stName;
        } elseif (empty($stName)) {
            $stName = $clName;
        } elseif (empty($clName)) {
            $clName = $stName;
        }

        $rawFreq = trim((string)($st['measured_frequency'] ?? '100'));
        $freqNum = str_replace(['MHz', 'mhz', ' '], '', $rawFreq);

        $cleanStations[] = [
            'station_name'        => $stName,
            'client_name'         => $clName,
            'penyelenggara'       => $clName,
            'isr_number'          => trim($st['isr_number'] ?? '01928374/BALMON.64'),
            'isr_expiry'          => trim($st['isr_expiry'] ?? 'Masih Berlaku'),
            'measured_frequency'  => $freqNum,
            'isr_frequency'       => $freqNum,
            'offset_khz'          => trim((string)($st['offset_khz'] ?? '0')),
            'frequency_deviation' => trim((string)($st['frequency_deviation'] ?? '72.5')),
            'received_level'      => trim((string)($st['received_level'] ?? '-9.53')),
            'field_strength'      => trim((string)($st['field_strength'] ?? '103.94')),
            'bandwidth'           => trim((string)($st['bandwidth'] ?? '135')),
            'tx_power_watt'       => trim((string)($st['tx_power_watt'] ?? '2349')),
            'erp_calculated'      => trim((string)($st['erp_calculated'] ?? '66.3638')),
            'harmonic_1'          => trim((string)($st['harmonic_1'] ?? '72.63')),
            'harmonic_2'          => trim((string)($st['harmonic_2'] ?? '72.25')),
            'harmonic_3'          => trim((string)($st['harmonic_3'] ?? '70.55')),
            'tx_lat'              => trim((string)($st['tx_lat'] ?? $report['latitude'])),
            'tx_lng'              => trim((string)($st['tx_lng'] ?? $report['longitude'])),
            'compliance_status'   => trim($st['compliance_status'] ?? 'Sesuai Ketentuan Teknis'),
            'notes'               => trim($st['notes'] ?? 'Pancaran stabil dan sesuai izin')
        ];
    }

    // 3. Update technical_data structure
    $location = trim($laporanUtama['location'] ?? ($report['location'] ?? 'Kota Balikpapan'));
    $startDate = trim($laporanUtama['start_date'] ?? ($report['date_monitored'] ?? date('Y-m-d')));
    $endDate = trim($laporanUtama['end_date'] ?? ($report['date_monitored'] ?? date('Y-m-d')));

    $sptData = $tech['spt_data'] ?? [];
    $sptData['spt_number'] = trim($laporanUtama['spt_number'] ?? ($sptData['spt_number'] ?? '59/BALMON.64/KP.01.06/04/2026'));
    $sptData['spt_date']   = trim($laporanUtama['spt_date'] ?? ($sptData['spt_date'] ?? '17 April 2026'));
    $sptData['start_date'] = $startDate;
    $sptData['end_date']   = $endDate;
    $sptData['kab_kota']   = $location;

    $bookData = [
        'maksud_tujuan' => trim($laporanUtama['maksud_tujuan'] ?? ''),
        'kesimpulan'    => trim($laporanUtama['kesimpulan'] ?? ''),
        'saran'         => trim($laporanUtama['saran'] ?? '')
    ];

    $bapData = [
        'no_bap'        => trim($beritaAcara['no_bap'] ?? ''),
        'bap_date'      => trim($beritaAcara['bap_date'] ?? formatIndonesianDate($endDate)),
        'pic_name'      => trim($beritaAcara['pic_name'] ?? 'Penanggung Jawab Stasiun'),
        'pic_jabatan'   => trim($beritaAcara['pic_jabatan'] ?? 'Pimpinan / Manager Penyelenggara'),
        'tx_address'    => trim($beritaAcara['tx_address'] ?? $location),
        'tx_kecamatan'  => trim($beritaAcara['tx_kecamatan'] ?? '-'),
        'phone'         => trim($beritaAcara['phone'] ?? '-'),
        'email'         => trim($beritaAcara['email'] ?? '-'),
        'temuan'        => trim($beritaAcara['temuan'] ?? ''),
        'tindak_lanjut' => trim($beritaAcara['tindak_lanjut'] ?? '')
    ];

    $tech['spt_data']   = $sptData;
    $tech['book_data']  = $bookData;
    $tech['bap_data']   = $bapData;
    $tech['stations']   = $cleanStations;
    $tech['station']    = $cleanStations[0]; // Compatibility fallback

    // 4. Update nota_dinas_katim data
    $ndData = null;
    if (!empty($report['nota_dinas_katim'])) {
        $ndData = json_decode($report['nota_dinas_katim'], true);
    }
    if (!$ndData) {
        $stmtKatim = $pdo->query("SELECT * FROM users WHERE role = 'koordinator' OR name LIKE '%Andreo%' LIMIT 1");
        $defaultKatim = $stmtKatim->fetch() ?: [
            'id' => 2,
            'name' => 'Andreo Yustiantoro Anjaya, ST',
            'nip' => '19770506 200803 1 001',
            'jabatan' => 'Ketua Tim Kerja Monitoring dan Penertiban SFR dan APT'
        ];
        $ndData = generateNotaDinasKatimData($pdo, $report, $defaultKatim, 'Draft Nota Dinas Katim');
    }

    $ndData['nomor_nota']      = trim($notaDinas['nomor_nota'] ?? ($ndData['nomor_nota'] ?? ''));
    $ndData['tanggal_display'] = trim($notaDinas['tanggal_display'] ?? ($ndData['tanggal_display'] ?? formatIndonesianDate(date('Y-m-d'))));
    $ndData['kepada']          = trim($notaDinas['kepada'] ?? ($ndData['kepada'] ?? 'Yth. Kepala Balai Monitor Samarinda'));
    $ndData['dari']            = trim($notaDinas['dari'] ?? ($ndData['dari'] ?? 'Ketua Tim Kerja Monitoring dan Penertiban SFR dan APT'));
    $ndData['hal']             = trim($notaDinas['hal'] ?? ($ndData['hal'] ?? ('Laporan Hasil Pelaksanaan Pengukuran Parameter Teknis Radio Siaran FM di ' . $location)));
    $ndData['pembuka']         = trim($notaDinas['pembuka'] ?? ($ndData['pembuka'] ?? ''));
    $ndData['telaah_teknis']   = trim($notaDinas['telaah_teknis'] ?? '');
    $ndData['rekomendasi']     = trim($notaDinas['rekomendasi'] ?? '');
    $ndData['lokasi']          = $location;
    $ndData['periode_kegiatan']= formatIndonesianDate($startDate) . ' s/d ' . formatIndonesianDate($endDate);

    // Sync station summaries in Nota Dinas
    $ndStationList = [];
    foreach ($cleanStations as $sIdx => $stItem) {
        $ndStationList[] = [
            'report_id'   => $reportId,
            'report_code' => $report['report_code'] . ' (Stn #' . ($sIdx + 1) . ')',
            'name'        => $stItem['client_name'] ?: ($stItem['penyelenggara'] ?: $stItem['station_name']),
            'frequency'   => $stItem['measured_frequency'],
            'result'      => $stItem['compliance_status']
        ];
    }
    $ndData['stations'] = $ndStationList;

    // 5. Update monitoring_reports table in DB
    $newTitle = trim($laporanUtama['title'] ?? ($report['title'] ?: 'Laporan Pengukuran Parameter Teknis Radio Siaran FM di ' . $location));
    $newDateMonitored = trim($laporanUtama['date_monitored'] ?? $endDate);
    $firstSt = $cleanStations[0];
    $newTarget = $firstSt['station_name'] ?: ($firstSt['client_name'] ?: $report['target_name']);
    $newFreq = $firstSt['measured_frequency'] . (stripos($firstSt['measured_frequency'], 'mhz') === false ? ' MHz' : '');
    $newLat = $firstSt['tx_lat'];
    $newLng = $firstSt['tx_lng'];

    $stmtUpdate = $pdo->prepare("
        UPDATE monitoring_reports SET 
            title = ?,
            target_name = ?,
            frequency = ?,
            location = ?,
            latitude = ?,
            longitude = ?,
            date_monitored = ?,
            technical_data = ?,
            nota_dinas_katim = ?,
            updated_at = CURRENT_TIMESTAMP
        WHERE id = ? AND status = 'draft'
    ");

    $stmtUpdate->execute([
        $newTitle,
        $newTarget,
        $newFreq,
        $location,
        $newLat,
        $newLng,
        $newDateMonitored,
        json_encode($tech, JSON_UNESCAPED_UNICODE),
        json_encode($ndData, JSON_UNESCAPED_UNICODE),
        $reportId
    ]);

    echo json_encode([
        'success'     => true,
        'message'     => 'Draft laporan berhasil diperbarui dan tersimpan.',
        'report_id'   => $reportId,
        'report_code' => $report['report_code']
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan saat menyimpan draft: ' . $e->getMessage()]);
}
