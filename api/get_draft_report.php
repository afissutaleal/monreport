<?php
// api/get_draft_report.php
// Endpoint untuk memuat seluruh struktur data draft laporan agar dapat diedit secara komprehensif
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/auth.php';
requireAuth();
require_once __DIR__ . '/../includes/nota_dinas_helper.php';

$pdo = getDbConnection();
$reportId = (int)($_GET['id'] ?? 0);

if (!$reportId) {
    echo json_encode(['success' => false, 'message' => 'ID laporan tidak valid.']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT r.*, 
               u.name as officer_name, u.nip as officer_nip, u.jabatan as officer_jabatan,
               c.name as category_name
        FROM monitoring_reports r
        LEFT JOIN users u ON r.user_id = u.id
        LEFT JOIN monitoring_categories c ON r.category_id = c.id
        WHERE r.id = ?
    ");
    $stmt->execute([$reportId]);
    $report = $stmt->fetch();

    if (!$report) {
        echo json_encode(['success' => false, 'message' => 'Laporan tidak ditemukan.']);
        exit;
    }

    if ($report['status'] !== 'draft') {
        echo json_encode(['success' => false, 'message' => 'Hanya draft laporan yang dapat diedit. Laporan ini berstatus: ' . $report['status']]);
        exit;
    }

    $tech = json_decode($report['technical_data'], true) ?? [];
    $spt = $tech['spt_data'] ?? [];
    $stations = $tech['stations'] ?? (!empty($tech['station']) ? [$tech['station']] : []);
    if (empty($stations)) {
        $stations = [[
            'penyelenggara'       => $report['target_name'],
            'station_name'        => $report['target_name'],
            'client_name'         => $report['target_name'],
            'isr_number'          => $tech['isr_number'] ?? '01928374/BALMON.64',
            'isr_expiry'          => 'Masih Berlaku',
            'measured_frequency'  => str_replace(['MHz', 'mhz', ' '], '', $report['frequency']),
            'offset_khz'          => '0',
            'frequency_deviation' => '72.5',
            'received_level'      => '-9.53',
            'field_strength'      => '103.94',
            'bandwidth'           => '135',
            'tx_power_watt'       => '2349',
            'erp_calculated'      => '66.3638',
            'harmonic_1'          => '72.63',
            'harmonic_2'          => '72.25',
            'harmonic_3'          => '70.55',
            'tx_lat'              => $report['latitude'],
            'tx_lng'              => $report['longitude'],
            'compliance_status'   => 'Sesuai Ketentuan Teknis',
            'notes'               => 'Pancaran stabil dan sesuai izin'
        ]];
    }

    $bookData = $tech['book_data'] ?? [];
    $bapData = $tech['bap_data'] ?? [];

    $location = $spt['kab_kota'] ?? $report['location'] ?? 'Kota Balikpapan';
    $startDate = $spt['start_date'] ?? $report['date_monitored'];
    $endDate = $spt['end_date'] ?? $report['date_monitored'];
    $sptNumber = $spt['spt_number'] ?? '59/BALMON.64/KP.01.06/04/2026';
    $sptDate = $spt['spt_date'] ?? '17 April 2026';

    // 1. Data Laporan Utama (BAB I - III)
    $laporanUtama = [
        'title'          => $report['title'] ?: 'Laporan Pengukuran Parameter Teknis Radio Siaran FM di ' . $location,
        'location'       => $location,
        'date_monitored' => $report['date_monitored'],
        'spt_number'     => $sptNumber,
        'spt_date'       => $sptDate,
        'start_date'     => $startDate,
        'end_date'       => $endDate,
        'maksud_tujuan'  => $bookData['maksud_tujuan'] ?? "a. Mengetahui parameter teknis dari Penyelenggara Radio Siaran FM agar sesuai ketentuan teknis;\nb. Menjamin penerimaan dari pancaran suatu stasiun radio yaitu Radio Siaran FM agar dapat diterima dengan baik di wilayah layanan serta tidak mengganggu pengguna lain.",
        'kesimpulan'     => $bookData['kesimpulan'] ?? "Bahwa di {$location} telah dilakukan pengukuran parameter teknis dan pemeriksaan stasiun radio terhadap stasiun Radio Siaran FM dengan hasil parameter teknis sesuai dengan ketentuan perundangan dan izin stasiun radio (ISR) masih berlaku.",
        'saran'          => $bookData['saran'] ?? "a. Pengukuran Parameter Teknis Stasiun Radio FM dapat dilaksanakan dengan berkoordinasi dengan pihak penyelenggara sebelum melaksanakan pengukuran agar pada saat pelaksanaan tidak terdapat kendala teknis khususnya pada pancaran sinyal maupun konten siaran yang akan diukur.\nb. Penyelenggara Radio Siaran FM dihimbau untuk tidak merubah parameter teknis dari pemancar agar tidak melanggar ketentuan teknis dan apabila melakukan perubahan harap segera melaporkan atau melakukan penyesuaian pada izin stasiun radionya.\nc. Balai Monitor Spektrum Frekuensi Radio dan Infrastruktur Digital Kelas I Samarinda terus melakukan pengawasan terhadap seluruh penggunaan frekuensi yang saat ini telah diduduki ataupun yang masih kosong agar tidak terjadi pelanggaran atau interferensi terhadap pengguna lain."
    ];

    // 2. Data Nota Dinas Katim
    $ndKatimData = null;
    if (!empty($report['nota_dinas_katim'])) {
        $ndKatimData = json_decode($report['nota_dinas_katim'], true);
    }
    if (!$ndKatimData) {
        $stmtKatim = $pdo->query("SELECT * FROM users WHERE role = 'koordinator' OR name LIKE '%Andreo%' LIMIT 1");
        $defaultKatim = $stmtKatim->fetch() ?: [
            'id' => 2,
            'name' => 'Andreo Yustiantoro Anjaya, ST',
            'nip' => '19770506 200803 1 001',
            'jabatan' => 'Ketua Tim Kerja Monitoring dan Penertiban SFR dan APT'
        ];
        $ndKatimData = generateNotaDinasKatimData($pdo, $report, $defaultKatim, 'Draft Nota Dinas Katim');
    }

    $notaDinas = [
        'nomor_nota'      => $ndKatimData['nomor_nota'] ?? ('ND-' . sprintf('%03d', $report['id'] % 900 + 42) . '/BALMON.64/TU.02.01/IV/' . date('Y')),
        'tanggal_display' => $ndKatimData['tanggal_display'] ?? formatIndonesianDate(date('Y-m-d')),
        'kepada'          => $ndKatimData['kepada'] ?? 'Yth. Kepala Balai Monitor Samarinda',
        'dari'            => $ndKatimData['dari'] ?? 'Ketua Tim Kerja Monitoring dan Penertiban SFR dan APT',
        'hal'             => $ndKatimData['hal'] ?? ('Laporan Hasil Pelaksanaan Pengukuran Parameter Teknis Radio Siaran FM di ' . $location),
        'pembuka'         => $ndKatimData['pembuka'] ?? ("Dengan hormat, bersama ini perkenankanlah kami menyampaikan Laporan Hasil Pengukuran Parameter Teknis Radio Siaran FM di " . $location . " yang telah dilaksanakan pada tanggal " . formatIndonesianDate($startDate) . " s/d " . formatIndonesianDate($endDate) . " dengan hasil sebagai berikut:"),
        'telaah_teknis'   => $ndKatimData['telaah_teknis'] ?? "Berdasarkan hasil pengukuran parameter teknis di lapangan, seluruh parameter frekuensi, deviasi, kuat medan, dan emisi harmonisa stasiun radio terukur telah memenuhi ketentuan teknis operasional penyiaran radio siaran FM berdasarkan Permenkominfo No. 5 Tahun 2023.",
        'rekomendasi'     => $ndKatimData['rekomendasi'] ?? "Direkomendasikan agar seluruh pemegang izin stasiun radio siaran FM tetap mematuhi parameter teknis yang telah ditetapkan dan melakukan pemeliharaan berkala guna mencegah terjadinya gangguan / interferensi pada spektrum frekuensi radio."
    ];

    // 3. Data Berita Acara (BAP)
    $stFirst = $stations[0] ?? [];
    $beritaAcara = [
        'no_bap'        => $bapData['no_bap'] ?? sprintf("T-%02d/BALMON.64/SP.03.03/%02d/%s", ($report['id'] % 80) + 20, (int)date('m'), date('Y')),
        'bap_date'      => $bapData['bap_date'] ?? formatIndonesianDate($report['date_monitored']),
        'pic_name'      => $bapData['pic_name'] ?? ($stFirst['pic_name'] ?? 'Penanggung Jawab Stasiun'),
        'pic_jabatan'   => $bapData['pic_jabatan'] ?? ($stFirst['pic_jabatan'] ?? 'Pimpinan / Manager Penyelenggara'),
        'tx_address'    => $bapData['tx_address'] ?? ($stFirst['tx_address'] ?? $location),
        'tx_kecamatan'  => $bapData['tx_kecamatan'] ?? ($stFirst['tx_kecamatan'] ?? '-'),
        'phone'         => $bapData['phone'] ?? ($stFirst['phone'] ?? '-'),
        'email'         => $bapData['email'] ?? ($stFirst['email'] ?? '-'),
        'temuan'        => $bapData['temuan'] ?? "Dilakukan pemeriksaan administrasi izin stasiun radio (ISR) dan pengukuran parameter teknis pemancar secara langsung di lokasi pemancar stasiun radio siaran FM. Seluruh perangkat beroperasi normal.",
        'tindak_lanjut' => $bapData['tindak_lanjut'] ?? "Pihak penyelenggara berkomitmen menjaga kesesuaian parameter teknis pemancar sesuai dengan izin stasiun radio (ISR) yang berlaku dan memelihara keandalan perangkat pemancar."
    ];

    echo json_encode([
        'success'       => true,
        'report_id'     => $report['id'],
        'report_code'   => $report['report_code'],
        'laporan_utama' => $laporanUtama,
        'nota_dinas'    => $notaDinas,
        'berita_acara'  => $beritaAcara,
        'stations'      => $stations
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan: ' . $e->getMessage()]);
}
