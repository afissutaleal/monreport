<?php
// database/seed_pengukuran_radio_fm_2026.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

$pdo = getDbConnection();
$csvFile = __DIR__ . '/data_pengukuran_radio_fm_2026.csv';

if (!file_exists($csvFile)) {
    die("CSV file not found: $csvFile\n");
}

echo "=== MEMULAI IMPORT DATA RESMI PENGUKURAN RADIO FM 2026 (PER SURAT TUGAS) ===\n";

$sptOfficersMap = [
    '13/BALMON.64/KP.01.06/02/2026' => [
        'user_id' => 14, // Erlangga Hari Prasetyo
        'officers' => [
            ['name' => 'Erlangga Hari Prasetyo, S.Kom', 'role' => 'Koordinator / Ketua Tim', 'nip' => '199208152022031002', 'jabatan' => 'Pengendali Frekuensi Radio Ahli Pertama'],
            ['name' => 'Andreo Yustiantoro Anjaya, ST', 'role' => 'Anggota', 'nip' => '198405102009121003', 'jabatan' => 'Pengendali Frekuensi Radio Ahli Madya/PPNS'],
            ['name' => 'Siti Nurhayati, SH', 'role' => 'Anggota', 'nip' => '198703142010122002', 'jabatan' => 'Analis Sumber Daya Monitor Spektrum Frekuensi Radio Level 2/PPNS'],
            ['name' => 'Muhammad Sulhan', 'role' => 'Anggota Pendukung', 'nip' => '199002152018011001', 'jabatan' => 'Petugas Lapangan'],
            ['name' => 'Junaedi', 'role' => 'Anggota Pendukung', 'nip' => '198205122008011009', 'jabatan' => 'Pengadministrasi Perkantoran']
        ]
    ],
    '15/BALMON.64/KP.01.06/02/2026' => [
        'user_id' => 12, // Tantowi Pahala Hamonangan S
        'officers' => [
            ['name' => 'Tantowi Pahala Hamonangan Sianipar, S.Kom', 'role' => 'Koordinator / Ketua Tim', 'nip' => '199307202022031003', 'jabatan' => 'Pengendali Frekuensi Radio Ahli Pertama'],
            ['name' => 'Andreo Yustiantoro Anjaya, ST', 'role' => 'Anggota', 'nip' => '198405102009121003', 'jabatan' => 'Pengendali Frekuensi Radio Ahli Madya/PPNS'],
            ['name' => 'Erlangga Hari Prasetyo, S.Kom', 'role' => 'Anggota', 'nip' => '199208152022031002', 'jabatan' => 'Pengendali Frekuensi Radio Ahli Pertama'],
            ['name' => 'Nur Syamsul Bahri', 'role' => 'Anggota Pendukung', 'nip' => '198409182009121001', 'jabatan' => 'Pengadministrasi Perkantoran'],
            ['name' => 'Hadi Sucipto', 'role' => 'Anggota Pendukung', 'nip' => '198004122007011004', 'jabatan' => 'Pengadministrasi Perkantoran']
        ]
    ],
    '23/BALMON.64/KP.01.06/02/2026' => [
        'user_id' => 7, // Siti Nurhayati
        'officers' => [
            ['name' => 'Siti Nurhayati, SH', 'role' => 'Koordinator / Ketua Tim', 'nip' => '198703142010122002', 'jabatan' => 'Analis Sumber Daya Monitor Spektrum Frekuensi Radio Level 2/PPNS'],
            ['name' => 'Andreo Yustiantoro Anjaya, ST', 'role' => 'Anggota', 'nip' => '198405102009121003', 'jabatan' => 'Pengendali Frekuensi Radio Ahli Madya/PPNS'],
            ['name' => 'Datin Annaba', 'role' => 'Anggota', 'nip' => '199104102019032005', 'jabatan' => 'Pengendali Frekuensi Radio Pertama'],
            ['name' => 'Togap Sihite', 'role' => 'Anggota Pendukung', 'nip' => '198108152006041005', 'jabatan' => 'Pengadministrasi Perkantoran'],
            ['name' => 'Mustopo', 'role' => 'Anggota Pendukung', 'nip' => '197906102005011003', 'jabatan' => 'Pengadministrasi Perkantoran']
        ]
    ],
    '27/BALMON.64/KP.01.06/03/2026' => [
        'user_id' => 2, // Andreo Yustiantoro Anjaya
        'officers' => [
            ['name' => 'Andreo Yustiantoro Anjaya, ST', 'role' => 'Koordinator / Ketua Tim', 'nip' => '198405102009121003', 'jabatan' => 'Pengendali Frekuensi Radio Ahli Madya/PPNS'],
            ['name' => 'Maksudi', 'role' => 'Anggota', 'nip' => '198811202015031002', 'jabatan' => 'Pengendali Frekuensi Radio Ahli Muda'],
            ['name' => 'Erlangga Hari Prasetyo, S.Kom', 'role' => 'Anggota', 'nip' => '199208152022031002', 'jabatan' => 'Pengendali Frekuensi Radio Ahli Pertama'],
            ['name' => 'Maryono', 'role' => 'Anggota Pendukung', 'nip' => '198303122009011002', 'jabatan' => 'Pengadministrasi Perkantoran'],
            ['name' => 'Andriyanto', 'role' => 'Anggota Pendukung', 'nip' => '198510222010011005', 'jabatan' => 'Pengadministrasi Perkantoran']
        ]
    ],
    '59/BALMON.64/KP.01.06/04/2026' => [
        'user_id' => 7, // Siti Nurhayati
        'officers' => [
            ['name' => 'Siti Nurhayati, SH', 'role' => 'Koordinator / Ketua Tim', 'nip' => '198703142010122002', 'jabatan' => 'Analis Sumber Daya Monitor Spektrum Frekuensi Radio Level 2/PPNS'],
            ['name' => 'Erlangga Hari Prasetyo, S.Kom', 'role' => 'Anggota', 'nip' => '199208152022031002', 'jabatan' => 'Pengendali Frekuensi Radio Ahli Pertama'],
            ['name' => 'Rusdino', 'role' => 'Anggota', 'nip' => '198604152014021001', 'jabatan' => 'Petugas Monitoring Spektrum'],
            ['name' => 'Andreo Yustiantoro Anjaya, ST', 'role' => 'Anggota Pendukung', 'nip' => '198405102009121003', 'jabatan' => 'Pengendali Frekuensi Radio Ahli Madya/PPNS'],
            ['name' => 'Junaedi', 'role' => 'Anggota Pendukung', 'nip' => '198205122008011009', 'jabatan' => 'Pengadministrasi Perkantoran']
        ]
    ],
    '80/BALMON.64/KP.01.06/05/2026' => [
        'user_id' => 5, // Sri Sukisno
        'officers' => [
            ['name' => 'Sri Sukisno, S.T', 'role' => 'Koordinator / Ketua Tim', 'nip' => '197805122006041003', 'jabatan' => 'Pengendali Frekuensi Radio Ahli Muda/PPNS'],
            ['name' => 'Taman Dwi Wijayanti, A.md', 'role' => 'Anggota', 'nip' => '198906202014022001', 'jabatan' => 'Pengendali Frekuensi Radio Terampil'],
            ['name' => 'Fathul Mufiidah', 'role' => 'Anggota', 'nip' => '199504102022032004', 'jabatan' => 'Pengendali Frekuensi Radio Ahli Pertama'],
            ['name' => 'Muhammad Hariadi', 'role' => 'Anggota', 'nip' => '199108122019031003', 'jabatan' => 'Petugas Monitoring Lapangan'],
            ['name' => 'Ade Ulfah Laelatussifa, Amd', 'role' => 'Anggota Pendukung', 'nip' => '199311252019032008', 'jabatan' => 'Pengendali Frekuensi Radio Terampil Mahir']
        ]
    ],
    '87/BALMON.64/KP.01.06/06/2026' => [
        'user_id' => 14, // Erlangga Hari Prasetyo
        'officers' => [
            ['name' => 'Erlangga Hari Prasetyo, S.Kom', 'role' => 'Koordinator / Ketua Tim', 'nip' => '199208152022031002', 'jabatan' => 'Pengendali Frekuensi Radio Ahli Pertama'],
            ['name' => 'Siti Nurhayati, SH', 'role' => 'Anggota', 'nip' => '198703142010122002', 'jabatan' => 'Analis Sumber Daya Monitor Spektrum Frekuensi Radio Level 2/PPNS'],
            ['name' => 'Andreo Yustiantoro Anjaya, ST', 'role' => 'Anggota', 'nip' => '198405102009121003', 'jabatan' => 'Pengendali Frekuensi Radio Ahli Madya/PPNS'],
            ['name' => 'Nur Syamsul Bahri', 'role' => 'Anggota Pendukung', 'nip' => '198409182009121001', 'jabatan' => 'Pengadministrasi Perkantoran'],
            ['name' => 'Hadi Sucipto', 'role' => 'Anggota Pendukung', 'nip' => '198004122007011004', 'jabatan' => 'Pengadministrasi Perkantoran']
        ]
    ],
    '92/BALMON.64/KP.01.06/06/2026' => [
        'user_id' => 5, // Sri Sukisno
        'officers' => [
            ['name' => 'Sri Sukisno, S.T', 'role' => 'Koordinator / Ketua Tim', 'nip' => '197805122006041003', 'jabatan' => 'Pengendali Frekuensi Radio Ahli Muda/PPNS'],
            ['name' => 'Taman Dwi Wijayanti, A.md', 'role' => 'Anggota', 'nip' => '198906202014022001', 'jabatan' => 'Pengendali Frekuensi Radio Terampil'],
            ['name' => 'Erlangga Hari Prasetyo, S.Kom', 'role' => 'Anggota', 'nip' => '199208152022031002', 'jabatan' => 'Pengendali Frekuensi Radio Ahli Pertama'],
            ['name' => 'Muhammad Hariadi', 'role' => 'Anggota', 'nip' => '199108122019031003', 'jabatan' => 'Petugas Monitoring Lapangan'],
            ['name' => 'Ade Ulfah Laelatussifa, Amd', 'role' => 'Anggota Pendukung', 'nip' => '199311252019032008', 'jabatan' => 'Pengendali Frekuensi Radio Terampil Mahir']
        ]
    ]
];

// Helper to format title/capital words
function formatCapitalWordsLocal($string) {
    if (empty($string) || trim($string) === '-') return '-';
    $string = trim($string);

    $string = preg_replace('/\s*\([\d\.]+\s*(?:MHz|GHz|kHz)\)/i', '', $string);
    $string = preg_replace('/\s*\[[^\]]*(?:BALMON|KP\.\d+|SPT)[^\]]*\]/i', '', $string);

    if (preg_match('/[A-Z]{4,}/', $string)) {
        $words = explode(' ', $string);
        $standardAcronyms = ['RRI', 'TVRI', 'LPP', 'IKN', 'QOS', 'SPT', 'BTS', 'ISP', 'GSM', 'LTE', 'DVB-T2', 'UHF', 'VHF', 'HF', 'MUX', 'APT', 'RI', 'RT', 'RW', 'KIPP', 'ISR'];
        $newWords = [];
        foreach ($words as $w) {
            $cleanW = trim($w, '.,()➔');
            if (in_array(strtoupper($cleanW), $standardAcronyms)) {
                $newWords[] = $w;
            } elseif (preg_match('/^[A-Z]{2,}$/', $cleanW)) {
                if (strtoupper($cleanW) === 'PT') {
                    $newWords[] = 'PT.';
                } elseif (strtoupper($cleanW) === 'CV') {
                    $newWords[] = 'CV.';
                } elseif (strtoupper($cleanW) === 'UD') {
                    $newWords[] = 'UD.';
                } else {
                    $leadingChar = '';
                    $trailingChar = '';
                    if (strpos($w, '(') === 0) $leadingChar = '(';
                    if (substr($w, -1) === ')') $trailingChar = ')';
                    if (substr($w, -1) === ',') $trailingChar = ',';
                    if (substr($w, -1) === '.') $trailingChar = '.';
                    $newWords[] = $leadingChar . ucfirst(strtolower($cleanW)) . $trailingChar;
                }
            } else {
                $newWords[] = $w;
            }
        }
        $string = implode(' ', $newWords);
    }

    $string = preg_replace_callback('/\b([a-z])/u', function($m) {
        return strtoupper($m[1]);
    }, $string);

    $lowercaseWords = ['dan', 'di', 'ke', 'dari', 'pada', 'untuk', 'yang', 'atau', 'serta'];
    foreach ($lowercaseWords as $lw) {
        $string = preg_replace('/\s+' . ucfirst($lw) . '\s+/u', ' ' . $lw . ' ', $string);
    }

    $string = preg_replace('/\bJl\b/i', 'Jl.', $string);
    $string = preg_replace('/\bGg\b/i', 'Gg.', $string);
    $string = preg_replace('/\bNo\b/i', 'No.', $string);
    $string = preg_replace('/\bRt\b/i', 'RT.', $string);
    $string = preg_replace('/\bRw\b/i', 'RW.', $string);
    $string = preg_replace('/\bPt\b/i', 'PT.', $string);
    $string = preg_replace('/\bPt\.\b/i', 'PT.', $string);
    $string = str_replace('..', '.', $string);
    $string = str_replace(',.', ',', $string);

    return trim($string);
}

// 1. Read CSV and group rows by SPT
$f = fopen($csvFile, 'r');
for ($i=0; $i<5; $i++) fgetcsv($f); // skip headers

$sptGroups = [];
while (($line = fgetcsv($f)) !== false) {
    if (empty($line) || empty($line[0])) continue;
    $sptNo = trim($line[62]);
    if (!isset($sptGroups[$sptNo])) {
        $sptGroups[$sptNo] = [];
    }
    $sptGroups[$sptNo][] = $line;
}
fclose($f);

// Sort SPTs by date
$sptOrder = [
    '13/BALMON.64/KP.01.06/02/2026',
    '15/BALMON.64/KP.01.06/02/2026',
    '23/BALMON.64/KP.01.06/02/2026',
    '27/BALMON.64/KP.01.06/03/2026',
    '59/BALMON.64/KP.01.06/04/2026',
    '80/BALMON.64/KP.01.06/05/2026',
    '92/BALMON.64/KP.01.06/06/2026',
    '87/BALMON.64/KP.01.06/06/2026'
];

// Clean existing category 3 reports
echo "Membersihkan data lama kategori 3...\n";
$pdo->exec("DELETE FROM monitoring_reports WHERE category_id = 3");

$stmtIns = $pdo->prepare("
    INSERT INTO monitoring_reports (
        report_code, category_id, title, user_id, target_name, frequency,
        location, latitude, longitude, date_monitored, status, verified_by,
        verified_at, verification_notes, technical_data,
        katim_verified_by, katim_verified_at, katim_signature, katim_notes,
        kabalmon_verified_by, kabalmon_verified_at, kabalmon_signature, kabalmon_notes,
        created_at, updated_at
    ) VALUES (
        ?, 3, ?, ?, ?, ?,
        ?, ?, ?, ?, ?, ?,
        ?, ?, ?,
        ?, ?, ?, ?,
        ?, ?, ?, ?,
        ?, ?
    )
");

$reportSeq = 1;
foreach ($sptOrder as $sptNo) {
    if (!isset($sptGroups[$sptNo])) continue;
    $lines = $sptGroups[$sptNo];

    $firstLine = $lines[0];
    $kabRaw = trim($firstLine[6]);
    $kabNorm = ucwords(strtolower($kabRaw));
    if ($kabNorm === 'Berau') $kabNorm = 'Kabupaten Berau';
    if ($kabNorm === 'Paser') $kabNorm = 'Kabupaten Paser';
    if ($kabNorm === 'Kutai Kartanegara') $kabNorm = 'Kabupaten Kutai Kartanegara';
    if ($kabNorm === 'Kutai Barat') $kabNorm = 'Kabupaten Kutai Barat';

    $tglSpt = substr(trim($firstLine[63]), 0, 10);
    $sptInfo = $sptOfficersMap[$sptNo] ?? [
        'user_id' => 5,
        'officers' => []
    ];

    $dates = [];
    $stationsData = [];
    $rawRowsData = [];
    $clientNamesList = [];

    $firstLat = 0;
    $firstLng = 0;
    $firstLoc = '';

    foreach ($lines as $stIdx => $line) {
        $no = (int)$line[0];
        $simsId = trim($line[1]);
        $isrNo = trim($line[2]);
        $upt = trim($line[3]);
        $tglUkur = substr(trim($line[4]), 0, 10);
        if (!in_array($tglUkur, $dates)) $dates[] = $tglUkur;

        $clientName = trim($line[7]);
        $formattedClient = formatCapitalWordsLocal($clientName);
        if (!in_array($formattedClient, $clientNamesList)) {
            $clientNamesList[] = $formattedClient;
        }

        // Deduce station name
        $stationName = '';
        if (stripos($clientName, 'REPUBLIK INDONESIA') !== false || stripos($clientName, 'RRI') !== false) {
            $stationName = 'RRI Pro FM ' . $kabNorm;
        } elseif (preg_match('/PT\.\s*(.+)/i', $clientName, $m)) {
            $stationName = ucwords(strtolower(trim($m[1]))) . ' FM';
        } elseif (preg_match('/(.+),\s*PT/i', $clientName, $m)) {
            $stationName = ucwords(strtolower(trim($m[1]))) . ' FM';
        } else {
            $stationName = ucwords(strtolower($clientName));
        }

        $studioAddress = trim($line[8]);
        $studioKel = trim($line[9]);
        $studioKec = trim($line[10]);
        $fullStudioAddr = trim("$studioAddress, Kel. $studioKel, Kec. $studioKec, $kabNorm");
        $phone = trim($line[12]);
        $email = trim($line[13]) === '-@gmail.com' ? '' : trim($line[13]);

        $coordRaw = trim($line[14]);
        $txLng = 0;
        $txLat = 0;
        if (strpos($coordRaw, ',') !== false) {
            $parts = explode(',', $coordRaw);
            $txLng = abs((float)trim($parts[0]));
            $txLat = (float)trim($parts[1]);
        }

        $txAddress = trim($line[15]);
        $txKel = trim($line[16]);
        $txKec = trim($line[17]);
        $fullTxAddress = trim("$txAddress, Kel. $txKel, Kec. $txKec, $kabNorm");
        $txAltitude = (int)trim($line[20]);
        $towerHeight = (int)trim($line[22]);

        $txBrand = trim($line[23]);
        $txModel = trim($line[24]);
        $freqIsr = (float)trim($line[28]);
        $emisiClass = trim($line[29]);
        $bwIsr = (float)trim($line[30]);
        $maxPower = trim($line[32]);

        $antType = trim($line[33]);
        $antPolar = trim($line[34]);
        $bayCount = (int)trim($line[35]);
        $antGain = (float)trim($line[36]);
        $coaxType = trim($line[38] . ' ' . $line[39]);
        $coaxLen = (int)trim($line[40]);
        $lossEst = $coaxLen > 0 ? round($coaxLen * 0.02, 2) : 1.2;

        $freqUkur = (float)trim($line[42]);
        $offsetRaw = trim($line[43]);
        $offsetKhz = round(($freqUkur - $freqIsr) * 1000, 2);
        $offsetStr = ($offsetKhz >= 0 ? '+' : '') . number_format($offsetKhz, 2) . ' kHz';

        $levelDbm = trim($line[44]);
        $obw = trim($line[45]);
        $fieldStrength = trim($line[46]);
        $txPower = trim($line[47]);
        $deviasi = (float)trim($line[49]);
        $erp = trim($line[50]);

        $h1Freq = trim($line[52]);
        $h1Lvl = trim($line[53]);
        $h2Freq = trim($line[54]);
        $h2Lvl = trim($line[55]);
        $h3Freq = trim($line[56]);
        $h3Lvl = trim($line[57]);

        $actLng = abs((float)trim($line[58]));
        $actLat = (float)trim($line[59]);
        $actAddr = trim($line[60]);

        $stl = trim($line[61]);
        $ukurKec = trim($line[65]);
        $ukurJalan = trim($line[66]);
        $ukurLat = (float)trim($line[67]);
        $ukurLng = abs((float)trim($line[68]));

        $curLat = $ukurLat != 0 ? $ukurLat : ($actLat != 0 ? $actLat : $txLat);
        $curLng = $ukurLng != 0 ? $ukurLng : ($actLng != 0 ? $actLng : $txLng);
        $curLoc = $actAddr ?: ($ukurJalan ? "$ukurJalan, $kabNorm" : $fullTxAddress);

        if ($firstLat == 0 && $curLat != 0) $firstLat = $curLat;
        if ($firstLng == 0 && $curLng != 0) $firstLng = $curLng;
        if (empty($firstLoc)) $firstLoc = $curLoc;

        $alatMerk = trim($line[69]);
        $alatTipe = trim($line[70]);
        $statusRaw = trim($line[71]);
        $isCompliant = (stripos($statusRaw, 'Sesuai') !== false);
        $complianceStatus = $isCompliant 
            ? 'Sesuai Parameter Teknis & ISR (Compliant)' 
            : 'Off Air / Tidak Memancar Saat Diukur';

        $notes = $isCompliant
            ? "Parameter teknis frekuensi terukur ({$freqUkur} MHz), deviasi ({$deviasi} kHz < 75 kHz), dan harmonisa memenuhi ketentuan teknis Ditjen Infrastruktur Digital Kemkomdigi."
            : "Stasiun radio tidak aktif / off air saat tim monitoring Balmon Samarinda melaksanakan kegiatan pengukuran parameter teknis.";

        $stObj = [
            'station_index'         => $stIdx + 1,
            'client_name'           => $formattedClient,
            'station_name'          => $stationName,
            'pic_name'              => 'Pimpinan / Penanggung Jawab Stasiun',
            'email'                 => $email,
            'phone'                 => $phone,
            'measurement_date'      => $tglUkur,
            'isr_number'            => $isrNo,
            'isr_expiry'            => '2026-12-31',
            'isr_frequency'         => (string)$freqIsr,
            'tx_address'            => $fullTxAddress,
            'tx_altitude'           => (string)$txAltitude,
            'tx_lat'                => (string)$txLat,
            'tx_lng'                => (string)$txLng,
            'studio_address'        => $fullStudioAddr,
            'studio_lat'            => (string)$actLat,
            'studio_lng'            => (string)$actLng,
            'measure_pos_desc'      => $ukurJalan ? "$ukurJalan, Kec. $ukurKec" : 'Monitoring Mobil Unit Balmon / Rooftop',
            'measure_lat'           => (string)$ukurLat,
            'measure_lng'           => (string)$ukurLng,
            'tx_type'               => $txModel ?: 'Solid State FM Transmitter',
            'tx_brand'              => $txBrand ?: 'RVR',
            'tx_model'              => $txModel,
            'antenna_type'          => $antType ?: 'Circular',
            'antenna_brand'         => $antType,
            'bay_count'             => (string)$bayCount,
            'tower_height'          => (string)$towerHeight,
            'antenna_gain'          => (string)$antGain,
            'polarization'          => $antPolar ?: 'Circular',
            'coaxial_brand'         => $coaxType,
            'coaxial_length'        => (string)$coaxLen,
            'estimated_loss'        => (string)$lossEst,
            'stl_brand'             => ($stl && $stl !== '0' && $stl !== '-') ? 'Microwave Link' : '-',
            'stl_frequency'         => ($stl && $stl !== '0' && $stl !== '-') ? $stl : '-',
            'measured_frequency'    => (string)$freqUkur,
            'offset_khz'            => $offsetStr,
            'frequency_deviation'   => (string)$deviasi,
            'bandwidth'             => (string)$obw,
            'received_level'        => (string)$levelDbm,
            'field_strength'        => (string)$fieldStrength,
            'tx_power_watt'         => (string)$txPower,
            'erp_calculated'        => (string)$erp,
            'harmonic_1'            => $h1Lvl ? "-{$h1Lvl} dBc ({$h1Freq} MHz)" : '-',
            'harmonic_2'            => $h2Lvl ? "-{$h2Lvl} dBc ({$h2Freq} MHz)" : '-',
            'harmonic_3'            => $h3Lvl ? "-{$h3Lvl} dBc ({$h3Freq} MHz)" : '-',
            'files'                 => [],
            'compliance_status'     => $complianceStatus,
            'notes'                 => $notes
        ];

        $rawRowObj = [
            'no' => $stIdx + 1,
            'id_sims' => $simsId,
            'isr_no' => $isrNo,
            'upt' => $upt,
            'tanggal' => $tglUkur,
            'provinsi' => trim($line[5]),
            'kab_kota' => $kabNorm,
            'penyelenggara' => $formattedClient,
            'studio_alamat' => $studioAddress,
            'studio_kelurahan' => $studioKel,
            'studio_kecamatan' => $studioKec,
            'studio_kotamadya' => trim($line[11]),
            'studio_telp' => $phone,
            'studio_email' => $email,
            'tx_koordinat' => $coordRaw,
            'tx_alamat' => $txAddress,
            'tx_kelurahan' => $txKel,
            'tx_kecamatan' => $txKec,
            'tx_kotamadya' => trim($line[18]),
            'tx_telp' => trim($line[19]),
            'tx_tinggi_lokasi' => $txAltitude,
            'tx_tinggi_gedung' => trim($line[21]),
            'tx_tinggi_menara' => $towerHeight,
            'tx_merk' => $txBrand,
            'tx_type' => $txModel,
            'tx_serial' => trim($line[25]),
            'tx_negara' => trim($line[26]),
            'tx_tahun' => trim($line[27]),
            'tx_freq_isr' => $freqIsr,
            'tx_kelas_emisi' => $emisiClass,
            'tx_bandwidth' => $bwIsr,
            'tx_kedalaman_modulasi' => '0',
            'tx_max_power' => $maxPower,
            'antena_jenis' => $antType,
            'antena_polarisasi' => $antPolar,
            'antena_elemen' => $bayCount,
            'antena_gain' => $antGain,
            'antena_beam' => trim($line[37]),
            'kabel_jenis' => trim($line[38]),
            'kabel_type' => trim($line[39]),
            'kabel_panjang' => $coaxLen,
            'kanal' => trim($line[41]),
            'freq_ukur' => $freqUkur,
            'pergeseran' => $offsetRaw,
            'level' => $levelDbm,
            'bandwidth' => $obw,
            'field_strength' => $fieldStrength,
            'daya_tx' => $txPower,
            'kedalaman_modulasi' => trim($line[48]),
            'deviasi' => $deviasi,
            'erp' => $erp,
            'output_max' => trim($line[51]),
            'h1_freq' => $h1Freq,
            'h1_level' => $h1Lvl,
            'h2_freq' => $h2Freq,
            'h2_level' => $h2Lvl,
            'h3_freq' => $h3Freq,
            'h3_level' => $h3Lvl,
            'aktual_lng' => $actLng,
            'aktual_lat' => $actLat,
            'aktual_alamat' => $actAddr,
            'stl' => $stl,
            'spt_no' => $sptNo,
            'spt_tgl' => $tglSpt,
            'jenis_sbk' => trim($line[64]),
            'ukur_kecamatan' => $ukurKec,
            'ukur_jalan' => $ukurJalan,
            'ukur_lat' => $ukurLat,
            'ukur_lng' => $ukurLng,
            'alat_merk' => $alatMerk,
            'alat_tipe' => $alatTipe,
            'status' => $statusRaw
        ];

        $stationsData[] = $stObj;
        $rawRowsData[] = $rawRowObj;
    }

    sort($dates);
    $startDate = $dates[0] ?? $tglSpt;
    $endDate = end($dates) ?: $startDate;
    $stationCount = count($stationsData);

    $reportCode = sprintf("MON-RFM-2026-%03d", $reportSeq);
    $reportTitle = "Pengukuran Parameter Teknis Stasiun Radio Siaran FM di {$kabNorm}";
    
    // Target display: e.g. "7 Stasiun Radio FM (PT. Radio Gema Baya Persada, dll.)"
    if ($stationCount > 1) {
        $firstFew = array_slice($clientNamesList, 0, 2);
        $targetDisplay = "{$stationCount} Stasiun Radio FM (" . implode(', ', $firstFew) . ", dll.)";
    } else {
        $targetDisplay = $clientNamesList[0] ?? "Stasiun Radio FM {$kabNorm}";
    }

    $freqDisplay = "87.5 - 108.0 MHz";
    $locDisplay = $kabNorm;

    $instruments = [
        ['type' => 'Perangkat 1 (Spectrum Analyzer)', 'name' => 'KEYSIGHT N9951B (Handheld RF Spectrum Analyzer)'],
        ['type' => 'Perangkat 2 (Antena Ukur Kalibrasi)', 'name' => 'Rohde & Schwarz HE300 Active Directional Antenna (20 MHz - 7.5 GHz)'],
        ['type' => 'Perangkat 3 (GPS / Penentu Posisi)', 'name' => 'Garmin GPSMAP 65S Multi-Band GNSS Handheld (Datum WGS84)']
    ];

    $technicalData = [
        'spt_data' => [
            'spt_number'    => $sptNo,
            'spt_date'      => $tglSpt,
            'spt_document'  => '',
            'activity_name' => 'Pengukuran Parameter Teknis Stasiun Radio Siaran FM',
            'kab_kota'      => $kabNorm,
            'start_date'    => $startDate,
            'end_date'      => $endDate,
            'total_stations'=> $stationCount
        ],
        'officers' => $sptInfo['officers'],
        'instruments' => $instruments,
        'stations' => $stationsData,
        'station' => $stationsData[0], // backward compatibility
        'raw_rows' => $rawRowsData,
        'raw_row' => $rawRowsData[0],  // backward compatibility
        'service_area' => $kabNorm,
        'compliance_status' => 'Semua stasiun telah diverifikasi parameter teknisnya sesuai ISR'
    ];

    // Status workflow per SPT
    // SPT 1-4: verified (Sah)
    // SPT 5-6: verified_katim (Menunggu Kabalmon)
    // SPT 7-8: submitted (Menunggu Katim)
    $createdAt = $startDate . ' 08:30:00';
    $katimVerifiedAt = null;
    $katimSig = null;
    $katimNotes = null;
    $kabalmonVerifiedAt = null;
    $kabalmonSig = null;
    $kabalmonNotes = null;
    $reportStatus = 'submitted';
    $verifiedBy = null;
    $verifiedAt = null;
    $verifNotes = null;

    if ($reportSeq <= 4) {
        $reportStatus = 'verified';
        $katimVerifiedAt = date('Y-m-d H:i:s', strtotime($endDate . ' +1 day 10:00:00'));
        $kabalmonVerifiedAt = date('Y-m-d H:i:s', strtotime($endDate . ' +2 day 14:00:00'));
        $verifiedAt = $kabalmonVerifiedAt;
        $verifiedBy = 1; // Kabalmon Edi Mulyono

        $katimSig = json_encode([
            'token' => 'DS-KTM-' . md5($reportCode . '2' . $katimVerifiedAt),
            'signer_name' => 'Andreo Yustiantoro Anjaya, ST',
            'signer_nip' => '19770506 200803 1 001',
            'signer_role' => 'Ketua Tim Kerja Montib SFR dan APT',
            'signed_at' => $katimVerifiedAt,
            'status' => 'VERIFIED_BY_KATIM',
            'certificate' => 'BSrE-BALMON-SMD/KTM/2026/' . $reportSeq
        ]);

        $kabalmonSig = json_encode([
            'token' => 'DS-KBM-' . md5($reportCode . '1' . $kabalmonVerifiedAt),
            'signer_name' => 'Edi Mulyono, S.Kom, M.M',
            'signer_nip' => '19711129 199103 1 000',
            'signer_role' => 'Kepala Balai Monitor SFR dan ID Kelas I Samarinda',
            'signed_at' => $kabalmonVerifiedAt,
            'status' => 'APPROVED_BY_KABALMON',
            'certificate' => 'BSrE-BALMON-SMD/KBM/2026/' . $reportSeq
        ]);

        $katimNotes = 'Laporan pengukuran radio siaran FM telah diperiksa parameter teknisnya dan disetujui untuk pengesahan Kepala Balai.';
        $kabalmonNotes = 'Disahkan untuk bahan evaluasi spektrum dan tertib administrasi penyiaran Ditjen Infrastruktur Digital.';
        $verifNotes = $kabalmonNotes;
    } elseif ($reportSeq <= 6) {
        $reportStatus = 'verified_katim';
        $katimVerifiedAt = date('Y-m-d H:i:s', strtotime($endDate . ' +1 day 10:00:00'));
        $katimSig = json_encode([
            'token' => 'DS-KTM-' . md5($reportCode . '2' . $katimVerifiedAt),
            'signer_name' => 'Andreo Yustiantoro Anjaya, ST',
            'signer_nip' => '19770506 200803 1 001',
            'signer_role' => 'Ketua Tim Kerja Montib SFR dan APT',
            'signed_at' => $katimVerifiedAt,
            'status' => 'VERIFIED_BY_KATIM',
            'certificate' => 'BSrE-BALMON-SMD/KTM/2026/' . $reportSeq
        ]);
        $katimNotes = 'Laporan hasil pengukuran telah diverifikasi secara teknis dan diteruskan ke Kepala Balai untuk pengesahan digital.';
    } else {
        $reportStatus = 'submitted';
    }

    $stmtIns->execute([
        $reportCode,
        $reportTitle,
        $sptInfo['user_id'],
        $targetDisplay,
        $freqDisplay,
        $locDisplay,
        $firstLat ?: -0.4948,
        $firstLng ?: 117.1432,
        $startDate,
        $reportStatus,
        $verifiedBy,
        $verifiedAt,
        $verifNotes,
        json_encode($technicalData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        $reportStatus !== 'submitted' ? 2 : null,
        $katimVerifiedAt,
        $katimSig,
        $katimNotes,
        $reportStatus === 'verified' ? 1 : null,
        $kabalmonVerifiedAt,
        $kabalmonSig,
        $kabalmonNotes,
        $createdAt,
        $createdAt
    ]);

    echo " [+] Laporan SPT {$reportSeq}/8 ({$sptNo}) -> {$stationCount} stasiun di {$kabNorm} berhasil di-generate!\n";
    $reportSeq++;
}

echo "=== SELESAI IMPORT: 8 LAPORAN RESMI PER SURAT TUGAS BERHASIL DIBUAT! ===\n";
