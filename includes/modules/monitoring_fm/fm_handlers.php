<?php
// includes/modules/monitoring_fm/fm_handlers.php
// Backend Controller & Form Submission Handlers untuk Radio Siaran FM

// Ensure uploads directory exists
$uploadBaseDir = __DIR__ . '/uploads/radio_fm';
if (!is_dir($uploadBaseDir)) {
    mkdir($uploadBaseDir, 0777, true);
}

// 2. Fetch Officers from Users Table
$officers = $pdo->query("SELECT id, name, nip, jabatan, role FROM users ORDER BY name ASC")->fetchAll();

// 3. Fetch existing schedules for autocomplete
$schedules = $pdo->query("SELECT id, spt_number, spt_date, title, location, start_date, end_date FROM monitoring_schedules ORDER BY id DESC LIMIT 100")->fetchAll();

// 4. Handle Form Submission
$successMsg = '';
$errorMsg = '';
$savedSptNumber = '';
$savedReportCodes = [];
$activeTab = $_GET['tab'] ?? 'map';

// Pengajuan (submit) draft dialihkan ke 1 pintu (report_detail.php) agar melalui pratinjau berkas & validasi SPT
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && in_array($_POST['action'], ['submit_draft_rfm', 'submit_all_drafts_rfm'], true)) {
    $subReportId = (int)($_POST['report_id'] ?? 0);
    if ($subReportId > 0) {
        header("Location: report_detail.php?id=" . $subReportId);
        exit;
    }
    $errorMsg = "Pengajuan (submit) laporan kini dilakukan melalui halaman pratinjau berkas (<strong>Cek &amp; Submit</strong>) oleh petugas yang namanya tercantum pada Surat Tugas (SPT).";
    $activeTab = 'draft';
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_radio_fm') {
    // A. Data SPT
    $sptNumber = trim($_POST['spt_number'] ?? '');
    $sptDate = trim($_POST['spt_date'] ?? date('Y-m-d'));
    $activityName = trim($_POST['activity_name'] ?? 'Pengukuran Parameter Teknis Stasiun Radio Siaran FM');
    $kabKota = trim($_POST['kab_kota'] ?? '');
    $startDate = trim($_POST['start_date'] ?? date('Y-m-d'));
    $endDate = trim($_POST['end_date'] ?? date('Y-m-d'));

    // Handle Upload SPT Document
    $sptDocPath = '';
    if (!empty($_FILES['spt_document']['name']) && $_FILES['spt_document']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['spt_document']['name'], PATHINFO_EXTENSION));
        $allowedExts = ['pdf', 'jpg', 'jpeg', 'png'];
        if (in_array($ext, $allowedExts)) {
            $fileName = 'SPT_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $sptNumber) . '_' . time() . '.' . $ext;
            $dest = $uploadBaseDir . '/' . $fileName;
            if (move_uploaded_file($_FILES['spt_document']['tmp_name'], $dest)) {
                $sptDocPath = 'uploads/radio_fm/' . $fileName;
            }
        }
    }

    // B. Tim Petugas Pelaksana
    $officer1 = trim($_POST['officer_1'] ?? '');
    $officer2 = trim($_POST['officer_2'] ?? '');
    $officer3 = trim($_POST['officer_3'] ?? '');
    $officer4 = trim($_POST['officer_4'] ?? '');
    $officer5 = trim($_POST['officer_5'] ?? '');

    $officersList = [
        ['role' => 'Petugas 1 (Koordinator / Ketua Tim)', 'name' => $officer1],
        ['role' => 'Petugas 2 (Anggota)', 'name' => $officer2],
        ['role' => 'Petugas 3 (Anggota)', 'name' => $officer3],
        ['role' => 'Petugas 4 (Anggota Pendukung)', 'name' => $officer4],
        ['role' => 'Petugas 5 (Anggota Pendukung)', 'name' => $officer5]
    ];

    // C. Peralatan Spektrum
    $inst1 = trim($_POST['instrument_1'] ?? '');
    $inst2 = trim($_POST['instrument_2'] ?? '');
    $inst3 = trim($_POST['instrument_3'] ?? '');

    $instrumentsList = [
        ['type' => 'Perangkat 1 (Spectrum Analyzer)', 'name' => $inst1],
        ['type' => 'Perangkat 2 (Antena Ukur Kalibrasi)', 'name' => $inst2],
        ['type' => 'Perangkat 3 (GPS / Penentu Posisi)', 'name' => $inst3]
    ];

    // D-J. Multi-Station Data
    $rawStations = $_POST['stations'] ?? [];

    if (empty($sptNumber) || empty($kabKota)) {
        $errorMsg = "Nomor SPT dan Kabupaten / Kota Lokasi Tugas wajib diisi!";
    } elseif (empty($rawStations) || !is_array($rawStations)) {
        $errorMsg = "Minimal harus ada 1 data stasiun radio FM yang diinput.";
    } else {
        try {
            $prefix = 'MON-RFM-' . date('Y');
            $stationsData = [];
            $rawRowsData = [];
            $clientNamesList = [];
            $lastMeasureDate = $startDate;

            foreach ($rawStations as $stIdx => $st) {
                // 1. IDENTITAS & ADMINISTRASI (7 Parameter)
                $idSims = trim($st['id_sims'] ?? ($st['station_index'] ?? ($stIdx + 1)));
                $isrNumber = trim($st['isr_no'] ?? ($st['isr_number'] ?? ''));
                $measureDate = trim($st['tanggal'] ?? ($st['measurement_date'] ?? $startDate));
                $lastMeasureDate = $measureDate ?: $lastMeasureDate;
                $isrExpiry = trim($st['isr_expiry'] ?? '');
                $stUpt = trim($st['upt'] ?? ($_POST['upt'] ?? 'Balai Monitor SFR Kelas I Samarinda'));
                $stProvinsi = trim($st['provinsi'] ?? ($_POST['provinsi'] ?? 'KALIMANTAN TIMUR'));
                $stKabKota = trim($st['kab_kota'] ?? $kabKota);

                // 2. STUDIO & PENYELENGGARA (7 Parameter)
                $penyelenggara = trim($st['penyelenggara'] ?? ($st['client_name'] ?? ''));
                $clientName = $penyelenggara;
                $stationName = trim($st['station_name'] ?? '');
                if (empty($clientName) && empty($stationName)) {
                    continue; // skip blank empty station rows
                }
                $picName = trim($st['pic_name'] ?? '');
                $studioAddress = trim($st['studio_alamat'] ?? ($st['studio_address'] ?? ''));
                $studioKelurahan = trim($st['studio_kelurahan'] ?? '');
                $studioKecamatan = trim($st['studio_kecamatan'] ?? '');
                $studioKotamadya = trim($st['studio_kotamadya'] ?? $stKabKota);
                $phone = trim($st['studio_telp'] ?? ($st['phone'] ?? ''));
                $email = trim($st['studio_email'] ?? ($st['email'] ?? ''));

                // 3. LOKASI PEMANCAR (TX) (9 Parameter)
                $txAddress = trim($st['tx_alamat'] ?? ($st['tx_address'] ?? ''));
                $txKelurahan = trim($st['tx_kelurahan'] ?? '');
                $txKecamatan = trim($st['tx_kecamatan'] ?? '');
                $txKotamadya = trim($st['tx_kotamadya'] ?? $stKabKota);
                $txTelp = trim($st['tx_telp'] ?? '');
                $txLat = (float)($st['tx_lat'] ?? -0.494823);
                $txLng = (float)($st['tx_lng'] ?? 117.143212);
                $txAltitude = trim($st['tx_tinggi_lokasi'] ?? ($st['tx_altitude'] ?? ''));
                $txTinggiGedung = trim($st['tx_tinggi_gedung'] ?? '0');
                $towerHeight = trim($st['tx_tinggi_menara'] ?? ($st['tower_height'] ?? ''));

                // 4. SPESIFIKASI PEMANCAR (TX) (10 Parameter)
                $txBrand = trim($st['tx_merk'] ?? ($st['tx_brand'] ?? ''));
                $txModel = trim($st['tx_type'] ?? ($st['tx_model'] ?? 'Solid State FM Transmitter'));
                $txType = $txModel;
                $txSerial = trim($st['tx_serial'] ?? '0');
                $txNegara = trim($st['tx_negara'] ?? '0');
                $txTahun = trim($st['tx_tahun'] ?? '0');
                $isrFreq = trim($st['tx_freq_isr'] ?? ($st['isr_frequency'] ?? ''));
                $txKelasEmisi = trim($st['tx_kelas_emisi'] ?? '300KF8EHF');
                $txBandwidth = trim($st['tx_bandwidth'] ?? '300');
                $txKedalamanModulasi = trim($st['tx_kedalaman_modulasi'] ?? '0');
                $txMaxPower = trim($st['tx_max_power'] ?? '');

                // 5. ANTENA & FEEDER (8 Parameter)
                $antennaType = trim($st['antena_jenis'] ?? ($st['antenna_type'] ?? 'ANTENA Dipole / Circular'));
                $polarization = trim($st['antena_polarisasi'] ?? ($st['polarization'] ?? 'Circular'));
                $bayCount = trim($st['antena_elemen'] ?? ($st['bay_count'] ?? ''));
                $antennaGain = trim($st['antena_gain'] ?? ($st['antenna_gain'] ?? ''));
                $antenaBeam = trim($st['antena_beam'] ?? '');
                $kabelJenis = trim($st['kabel_jenis'] ?? 'Coaxial');
                $coaxialBrand = trim($st['kabel_type'] ?? ($st['coaxial_brand'] ?? ''));
                $coaxialLength = trim($st['kabel_panjang'] ?? ($st['coaxial_length'] ?? ''));
                $estimatedLoss = trim($st['estimated_loss'] ?? '');

                // 6. HASIL UKUR SPEKTRUM (11 Parameter)
                $kanal = trim($st['kanal'] ?? '');
                $measuredFreq = trim($st['freq_ukur'] ?? ($st['measured_frequency'] ?? $isrFreq));
                $offsetKhz = trim($st['pergeseran'] ?? ($st['offset_khz'] ?? ''));
                $receivedLevel = trim($st['level'] ?? ($st['received_level'] ?? ''));
                $bandwidth = trim($st['bandwidth'] ?? '');
                $fieldStrength = trim($st['field_strength'] ?? '');
                $txPowerWatt = trim($st['daya_tx'] ?? ($st['tx_power_watt'] ?? ''));
                $kedalamanModulasi = trim($st['kedalaman_modulasi'] ?? '0');
                $freqDeviation = trim($st['deviasi'] ?? ($st['frequency_deviation'] ?? ''));
                $erpCalculated = trim($st['erp'] ?? ($st['erp_calculated'] ?? ''));
                $outputMax = trim($st['output_max'] ?? '0');

                // 7. HARMONISA SPEKTRUM (6 Parameter)
                $h1Freq = trim($st['h1_freq'] ?? '');
                $harmonic1 = trim($st['h1_level'] ?? ($st['harmonic_1'] ?? ''));
                $h2Freq = trim($st['h2_freq'] ?? '');
                $harmonic2 = trim($st['h2_level'] ?? ($st['harmonic_2'] ?? ''));
                $h3Freq = trim($st['h3_freq'] ?? '');
                $harmonic3 = trim($st['h3_level'] ?? ($st['harmonic_3'] ?? ''));

                // 8. LOKASI AKTUAL & TITIK UKUR (11 Parameter)
                $actualLat = trim($st['aktual_lat'] ?? $txLat);
                $actualLng = trim($st['aktual_lng'] ?? $txLng);
                $actualAddress = trim($st['aktual_alamat'] ?? $txAddress);
                $stl = trim($st['stl'] ?? ($st['stl_frequency'] ?? ($st['stl_brand'] ?? '')));
                $sptNo = trim($st['spt_no'] ?? $sptNumber);
                $sptTgl = trim($st['spt_tgl'] ?? $sptDate);
                $jenisSbk = trim($st['jenis_sbk'] ?? ($_POST['jenis_sbk'] ?? 'Pengukuran'));
                $ukurKecamatan = trim($st['ukur_kecamatan'] ?? '');
                $measurePosDesc = trim($st['ukur_jalan'] ?? ($st['measure_pos_desc'] ?? 'Monitoring Mobil Unit Balmon / Rooftop'));
                $measureLat = trim($st['ukur_lat'] ?? ($st['measure_lat'] ?? ''));
                $measureLng = trim($st['ukur_lng'] ?? ($st['measure_lng'] ?? ''));

                // 9. ALAT UKUR & STATUS KEPATUHAN (3 Parameter)
                $alatMerk = trim($st['alat_merk'] ?? (!empty($instrumentsList[0]['name']) ? explode(' ', $instrumentsList[0]['name'])[0] : 'KEYSIGHT'));
                $alatTipe = trim($st['alat_tipe'] ?? (!empty($instrumentsList[0]['name']) ? $instrumentsList[0]['name'] : 'N9951B'));
                $complianceStatus = trim($st['status'] ?? ($st['compliance_status'] ?? 'Sesuai ISR'));
                $notes = trim($st['notes'] ?? '');

                // I. Handle 12 File Uploads for this station
                $fileUploadSlots = [
                    'capture_freq_center'   => 'Capture Frekuensi Center',
                    'capture_deviation'     => 'Capture Deviasi Frekuensi',
                    'capture_bandwidth'     => 'Capture Bandwidth (OBW)',
                    'capture_spurious'      => 'Capture Level / Spurious',
                    'capture_field_strength'=> 'Capture Kuat Medan (Field Strength)',
                    'capture_harmonic'      => 'Capture Harmonisa',
                    'foto_transmitter'      => 'Foto Transmitter / Rak Pemancar',
                    'foto_antena'           => 'Foto Antena & Menara Tower',
                    'foto_feeder'           => 'Foto Feeder / Kabel Koaksial',
                    'foto_gps_tx'           => 'Foto GPS Titik Koordinat Pemancar',
                    'foto_gps_studio'       => 'Foto GPS Titik Koordinat Studio',
                    'foto_stl'              => 'Foto Perangkat Link STL'
                ];

                $stationFiles = [];
                foreach ($fileUploadSlots as $slotKey => $slotLabel) {
                    $inputName = "file_{$slotKey}_{$stIdx}";
                    if (!empty($_FILES[$inputName]['name']) && $_FILES[$inputName]['error'] === UPLOAD_ERR_OK) {
                        $fExt = strtolower(pathinfo($_FILES[$inputName]['name'], PATHINFO_EXTENSION));
                        if (in_array($fExt, ['jpg', 'jpeg', 'png', 'pdf', 'webp'])) {
                            $savedName = "ST_{$stIdx}_{$slotKey}_" . time() . '_' . rand(100, 999) . '.' . $fExt;
                            $targetPath = $uploadBaseDir . '/' . $savedName;
                            if (move_uploaded_file($_FILES[$inputName]['tmp_name'], $targetPath)) {
                                $stationFiles[$slotKey] = 'uploads/radio_fm/' . $savedName;
                            }
                        }
                    }
                }

                // Bangun Raw Row 72 Kolom Lengkap
                $rawRow = [
                    'no' => count($stationsData) + 1,
                    'id_sims' => $idSims,
                    'isr_no' => $isrNumber,
                    'upt' => $stUpt,
                    'tanggal' => $measureDate,
                    'provinsi' => $stProvinsi,
                    'kab_kota' => $stKabKota,
                    'penyelenggara' => $penyelenggara ?: $stationName,
                    'studio_alamat' => $studioAddress,
                    'studio_kelurahan' => $studioKelurahan,
                    'studio_kecamatan' => $studioKecamatan,
                    'studio_kotamadya' => $studioKotamadya,
                    'studio_telp' => $phone,
                    'studio_email' => $email,
                    'tx_koordinat' => "{$txLng}, {$txLat}",
                    'tx_alamat' => $txAddress,
                    'tx_kelurahan' => $txKelurahan,
                    'tx_kecamatan' => $txKecamatan,
                    'tx_kotamadya' => $txKotamadya,
                    'tx_telp' => $txTelp,
                    'tx_tinggi_lokasi' => $txAltitude,
                    'tx_tinggi_gedung' => $txTinggiGedung,
                    'tx_tinggi_menara' => $towerHeight,
                    'tx_merk' => $txBrand,
                    'tx_type' => $txModel,
                    'tx_serial' => $txSerial,
                    'tx_negara' => $txNegara,
                    'tx_tahun' => $txTahun,
                    'tx_freq_isr' => $isrFreq,
                    'tx_kelas_emisi' => $txKelasEmisi,
                    'tx_bandwidth' => $txBandwidth,
                    'tx_kedalaman_modulasi' => $txKedalamanModulasi,
                    'tx_max_power' => $txMaxPower ?: $erpCalculated,
                    'antena_jenis' => $antennaType,
                    'antena_polarisasi' => $polarization,
                    'antena_elemen' => $bayCount,
                    'antena_gain' => $antennaGain,
                    'antena_beam' => $antenaBeam,
                    'kabel_jenis' => $kabelJenis,
                    'kabel_type' => $coaxialBrand,
                    'kabel_panjang' => $coaxialLength,
                    'kanal' => $kanal,
                    'freq_ukur' => $measuredFreq,
                    'pergeseran' => $offsetKhz,
                    'level' => $receivedLevel,
                    'bandwidth' => $bandwidth,
                    'field_strength' => $fieldStrength,
                    'daya_tx' => $txPowerWatt,
                    'kedalaman_modulasi' => $kedalamanModulasi,
                    'deviasi' => $freqDeviation,
                    'erp' => $erpCalculated,
                    'output_max' => $outputMax,
                    'h1_freq' => $h1Freq,
                    'h1_level' => $harmonic1,
                    'h2_freq' => $h2Freq,
                    'h2_level' => $harmonic2,
                    'h3_freq' => $h3Freq,
                    'h3_level' => $harmonic3,
                    'aktual_lng' => $actualLng,
                    'aktual_lat' => $actualLat,
                    'aktual_alamat' => $actualAddress,
                    'stl' => $stl,
                    'spt_no' => $sptNo,
                    'spt_tgl' => $sptTgl,
                    'jenis_sbk' => $jenisSbk,
                    'ukur_kecamatan' => $ukurKecamatan,
                    'ukur_jalan' => $measurePosDesc,
                    'ukur_lat' => $measureLat,
                    'ukur_lng' => $measureLng,
                    'alat_merk' => $alatMerk,
                    'alat_tipe' => $alatTipe,
                    'status' => $complianceStatus
                ];

                // Single Station Structured Object
                $stationObj = [
                    'station_index'         => $stIdx + 1,
                    'id_sims'               => $idSims,
                    'client_name'           => $clientName,
                    'penyelenggara'         => $penyelenggara,
                    'station_name'          => $stationName,
                    'pic_name'              => $picName,
                    'email'                 => $email,
                    'phone'                 => $phone,
                    'measurement_date'      => $measureDate,
                    'isr_number'            => $isrNumber,
                    'isr_expiry'            => $isrExpiry,
                    'isr_frequency'         => $isrFreq,
                    'upt'                   => $stUpt,
                    'provinsi'              => $stProvinsi,
                    'kab_kota'              => $stKabKota,
                    'tx_address'            => $txAddress,
                    'tx_kelurahan'          => $txKelurahan,
                    'tx_kecamatan'          => $txKecamatan,
                    'tx_kotamadya'          => $txKotamadya,
                    'tx_telp'               => $txTelp,
                    'tx_altitude'           => $txAltitude,
                    'tx_tinggi_gedung'      => $txTinggiGedung,
                    'tx_lat'                => $txLat,
                    'tx_lng'                => $txLng,
                    'studio_address'        => $studioAddress,
                    'studio_kelurahan'      => $studioKelurahan,
                    'studio_kecamatan'      => $studioKecamatan,
                    'studio_kotamadya'      => $studioKotamadya,
                    'measure_pos_desc'      => $measurePosDesc,
                    'ukur_kecamatan'        => $ukurKecamatan,
                    'measure_lat'           => $measureLat,
                    'measure_lng'           => $measureLng,
                    'tx_type'               => $txType,
                    'tx_brand'              => $txBrand,
                    'tx_model'              => $txModel,
                    'tx_serial'             => $txSerial,
                    'tx_negara'             => $txNegara,
                    'tx_tahun'              => $txTahun,
                    'tx_kelas_emisi'        => $txKelasEmisi,
                    'tx_bandwidth'          => $txBandwidth,
                    'tx_kedalaman_modulasi' => $txKedalamanModulasi,
                    'tx_max_power'          => $txMaxPower,
                    'antenna_type'          => $antennaType,
                    'bay_count'             => $bayCount,
                    'tower_height'          => $towerHeight,
                    'antenna_gain'          => $antennaGain,
                    'polarization'          => $polarization,
                    'antena_beam'           => $antenaBeam,
                    'kabel_jenis'           => $kabelJenis,
                    'coaxial_brand'         => $coaxialBrand,
                    'coaxial_length'        => $coaxialLength,
                    'estimated_loss'        => $estimatedLoss,
                    'stl_brand'             => $stl,
                    'stl_frequency'         => $stl,
                    'kanal'                 => $kanal,
                    'measured_frequency'    => $measuredFreq,
                    'offset_khz'            => $offsetKhz,
                    'frequency_deviation'   => $freqDeviation,
                    'bandwidth'             => $bandwidth,
                    'received_level'        => $receivedLevel,
                    'field_strength'        => $fieldStrength,
                    'tx_power_watt'         => $txPowerWatt,
                    'kedalaman_modulasi'    => $kedalamanModulasi,
                    'erp_calculated'        => $erpCalculated,
                    'output_max'            => $outputMax,
                    'harmonic_1'            => $harmonic1,
                    'harmonic_1_freq'       => $h1Freq,
                    'harmonic_2'            => $harmonic2,
                    'harmonic_2_freq'       => $h2Freq,
                    'harmonic_3'            => $harmonic3,
                    'harmonic_3_freq'       => $h3Freq,
                    'aktual_lat'            => $actualLat,
                    'aktual_lng'            => $actualLng,
                    'aktual_alamat'         => $actualAddress,
                    'alat_merk'             => $alatMerk,
                    'alat_tipe'             => $alatTipe,
                    'files'                 => $stationFiles,
                    'compliance_status'     => $complianceStatus,
                    'notes'                 => $notes
                ];

                $stationsData[] = $stationObj;
                $rawRowsData[] = $rawRow;
                $clientNamesList[] = $stationName ?: $clientName;
            }

            $stationCount = count($stationsData);

            if ($stationCount > 0) {
                // Generate Sequential Report Code for this SPT (1 Report per Surat Perintah Tugas)
                $stmtMax = $pdo->query("SELECT report_code FROM monitoring_reports WHERE report_code LIKE '{$prefix}-%'");
                $maxSeq = 0;
                while ($rCode = $stmtMax->fetch(PDO::FETCH_ASSOC)) {
                    if (preg_match('/-(\d+)$/', $rCode['report_code'], $m)) {
                        $maxSeq = max($maxSeq, (int)$m[1]);
                    }
                }
                $seq = $maxSeq + 1;
                while (true) {
                    $reportCode = sprintf("%s-%03d", $prefix, $seq);
                    $chk = $pdo->prepare("SELECT COUNT(*) FROM monitoring_reports WHERE report_code = ?");
                    $chk->execute([$reportCode]);
                    if ((int)$chk->fetchColumn() === 0) {
                        break;
                    }
                    $seq++;
                }

                // Prepare Structured Technical Data with stations array
                $technicalData = [
                    'spt_data' => [
                        'spt_number'    => $sptNumber,
                        'spt_date'      => $sptDate,
                        'spt_document'  => $sptDocPath,
                        'activity_name' => $activityName ?: 'Pengukuran Parameter Teknis Stasiun Radio Siaran FM',
                        'kab_kota'      => $kabKota,
                        'start_date'    => $startDate,
                        'end_date'      => $endDate,
                        'upt'           => $stUpt ?? 'Balai Monitor SFR Kelas I Samarinda',
                        'provinsi'      => $stProvinsi ?? 'KALIMANTAN TIMUR',
                        'jenis_sbk'     => $jenisSbk ?? 'Pengukuran',
                        'total_stations'=> $stationCount
                    ],
                    'officers' => $officersList,
                    'instruments' => $instrumentsList,
                    'stations' => $stationsData,
                    'station' => $stationsData[0], // backward compatibility
                    'raw_rows' => $rawRowsData,
                    'raw_row' => $rawRowsData[0],  // backward compatibility
                    'service_area' => $kabKota,
                    'compliance_status' => 'Semua stasiun telah diverifikasi parameter teknisnya sesuai ISR'
                ];

                $cleanKab = ucwords(strtolower($kabKota));
                $reportTitle = "Pengukuran Parameter Teknis Stasiun Radio Siaran FM di {$cleanKab}";
                
                if ($stationCount > 1) {
                    $firstFew = array_slice($clientNamesList, 0, 2);
                    $targetDisplay = "{$stationCount} Stasiun Radio FM (" . implode(', ', $firstFew) . ", dll.)";
                    $freqDisplay = "87.5 - 108.0 MHz";
                } else {
                    $targetDisplay = $clientNamesList[0] ?? "Stasiun Radio FM {$cleanKab}";
                    $fVal = $stationsData[0]['measured_frequency'] ?: ($stationsData[0]['isr_frequency'] ?? '87.5');
                    $freqDisplay = $fVal . ' MHz';
                }

                $locationDisplay = $kabKota;
                $firstLat = $stationsData[0]['tx_lat'] ?? -0.494823;
                $firstLng = $stationsData[0]['tx_lng'] ?? 117.143212;

                // SIMPAN 1 LAPORAN PER SURAT TUGAS SEBAGAI DRAFT
                $stmtIns = $pdo->prepare("
                    INSERT INTO monitoring_reports (
                        report_code, category_id, title, user_id, target_name, frequency,
                        location, latitude, longitude, date_monitored, status, technical_data
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'draft', ?)
                ");
                $stmtIns->execute([
                    $reportCode,
                    $categoryId,
                    $reportTitle,
                    $currentUser['id'],
                    $targetDisplay,
                    $freqDisplay,
                    $locationDisplay,
                    $firstLat,
                    $firstLng,
                    $startDate,
                    json_encode($technicalData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
                ]);

                $newFmDraftId = (int)$pdo->lastInsertId();
                $savedSptNumber = $sptNumber;
                $successMsg = "Data hasil pengukuran radio FM berdasarkan SPT <strong>" . htmlspecialchars($sptNumber) . "</strong> (" . $stationCount . " Stasiun Radio, Kode: <strong>{$reportCode}</strong>) berhasil disimpan sebagai <strong>Draft</strong>. "
                            . "<a href='report_detail.php?id={$newFmDraftId}' class='btn btn-xs btn-success rounded-pill ms-2 fw-bold'><i class='fa fa-clipboard-check me-1'></i> Cek Berkas &amp; Submit</a> "
                            . "<a href='verification.php?status=draft' class='btn btn-xs btn-outline-primary rounded-pill ms-1 fw-semibold'>Lihat Draft Saya</a>";
                $activeTab = 'draft';
            } else {
                $errorMsg = "Tidak ada stasiun yang berhasil disimpan. Pastikan nama client atau nama stasiun terisi.";
            }
        } catch (Exception $e) {
            $errorMsg = "Gagal menyimpan data: " . $e->getMessage();
        }
    }
}

$selectedYear = isset($selectedYear) ? (int)$selectedYear : (function_exists('monGetSelectedYear') ? monGetSelectedYear() : (function_exists('getActiveAppYear') ? getActiveAppYear() : 2026));

// 5. Fetch Stats for Category 3
$stmtStats = $pdo->prepare("
    SELECT 
        COUNT(*) as total_count,
        SUM(CASE WHEN status = 'verified' THEN 1 ELSE 0 END) as verified_count,
        SUM(CASE WHEN status = 'verified_katim' THEN 1 ELSE 0 END) as verified_katim_count,
        SUM(CASE WHEN status = 'submitted' THEN 1 ELSE 0 END) as submitted_count,
        SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as draft_count,
        SUM(CASE WHEN status = 'revision' THEN 1 ELSE 0 END) as revision_count
    FROM monitoring_reports
    WHERE category_id = ? AND " . sqlYear('date_monitored') . " = ?
");
$stmtStats->execute([$categoryId, (string)$selectedYear]);
$stat = $stmtStats->fetch();

$realizedCount = (int)$stat['total_count'];
$verifiedCount = (int)$stat['verified_count'];
$submittedCount = (int)$stat['submitted_count'];
$draftCount = (int)($stat['draft_count'] ?? 0);
$revisionCount = (int)$stat['revision_count'];
$targetAnnual = (int)$category['target_annual'];
$pct = $targetAnnual > 0 ? min(100, round(($verifiedCount / $targetAnnual) * 100, 1)) : 0;

// 6. Fetch Draft Reports for Category 3 (Hanya Draft di Halaman Ini)
$stmtDrafts = $pdo->prepare("
    SELECT r.*, u.name as officer_name, u.avatar as officer_avatar
    FROM monitoring_reports r
    JOIN users u ON r.user_id = u.id
    WHERE r.category_id = ? AND r.status = 'draft' AND " . sqlYear('r.date_monitored') . " = ?
    ORDER BY r.id DESC
");
$stmtDrafts->execute([$categoryId, (string)$selectedYear]);
$draftReports = $stmtDrafts->fetchAll();

// 7. Fetch Existing Official/Submitted Radio FM Reports (Non-Draft)
$stmtReports = $pdo->prepare("
    SELECT r.*, u.name as officer_name, u.avatar as officer_avatar, v.name as verifier_name
    FROM monitoring_reports r
    JOIN users u ON r.user_id = u.id
    LEFT JOIN users v ON r.verified_by = v.id
    WHERE r.category_id = ? AND r.status != 'draft' AND " . sqlYear('r.date_monitored') . " = ?
    ORDER BY r.id ASC
");
$stmtReports->execute([$categoryId, (string)$selectedYear]);
$reports = $stmtReports->fetchAll();

// Helper to extract full 72 columns from all stations in report technical data
function getRadioFmFullRows($rep) {
    $tech = json_decode($rep['technical_data'], true) ?? [];
    $rawRows = $tech['raw_rows'] ?? (!empty($tech['raw_row']) ? [$tech['raw_row']] : []);
    $stations = $tech['stations'] ?? (!empty($tech['station']) ? [$tech['station']] : []);
    $spt = $tech['spt_data'] ?? [];

    $count = max(count($rawRows), count($stations), 1);
    $rows = [];

    for ($i = 0; $i < $count; $i++) {
        $raw = $rawRows[$i] ?? ($tech['raw_row'] ?? []);
        $st = $stations[$i] ?? ($tech['station'] ?? []);

        $rows[] = [
            'no' => $raw['no'] ?? ($i + 1),
            'id_sims' => $raw['id_sims'] ?? ($st['id_sims'] ?? ($st['station_index'] ?? ($i + 1))),
            'isr_no' => $raw['isr_no'] ?? ($st['isr_no'] ?? ($st['isr_number'] ?? ($tech['isr_number'] ?? '-'))),
            'upt' => $raw['upt'] ?? ($st['upt'] ?? ($spt['upt'] ?? 'Balai Monitor SFR Kelas I Samarinda')),
            'tanggal' => $raw['tanggal'] ?? ($st['tanggal'] ?? ($st['measurement_date'] ?? $rep['date_monitored'])),
            'provinsi' => $raw['provinsi'] ?? ($st['provinsi'] ?? ($spt['provinsi'] ?? 'KALIMANTAN TIMUR')),
            'kab_kota' => $raw['kab_kota'] ?? ($st['kab_kota'] ?? ($spt['kab_kota'] ?? $rep['location'])),
            'penyelenggara' => $raw['penyelenggara'] ?? ($st['penyelenggara'] ?? ($st['client_name'] ?? ($st['station_name'] ?? $rep['target_name']))),
            'studio_alamat' => $raw['studio_alamat'] ?? ($st['studio_alamat'] ?? ($st['studio_address'] ?? '-')),
            'studio_kelurahan' => $raw['studio_kelurahan'] ?? ($st['studio_kelurahan'] ?? '-'),
            'studio_kecamatan' => $raw['studio_kecamatan'] ?? ($st['studio_kecamatan'] ?? '-'),
            'studio_kotamadya' => $raw['studio_kotamadya'] ?? ($st['studio_kotamadya'] ?? ($spt['kab_kota'] ?? '-')),
            'studio_telp' => $raw['studio_telp'] ?? ($st['studio_telp'] ?? ($st['phone'] ?? '-')),
            'studio_email' => $raw['studio_email'] ?? ($st['studio_email'] ?? ($st['email'] ?? '-')),
            'tx_koordinat' => $raw['tx_koordinat'] ?? (($st['tx_lng'] ?? '') ? $st['tx_lng'].', '.$st['tx_lat'] : '-'),
            'tx_alamat' => $raw['tx_alamat'] ?? ($st['tx_alamat'] ?? ($st['tx_address'] ?? '-')),
            'tx_kelurahan' => $raw['tx_kelurahan'] ?? ($st['tx_kelurahan'] ?? '-'),
            'tx_kecamatan' => $raw['tx_kecamatan'] ?? ($st['tx_kecamatan'] ?? '-'),
            'tx_kotamadya' => $raw['tx_kotamadya'] ?? ($st['tx_kotamadya'] ?? ($spt['kab_kota'] ?? '-')),
            'tx_telp' => $raw['tx_telp'] ?? ($st['tx_telp'] ?? '-'),
            'tx_tinggi_lokasi' => $raw['tx_tinggi_lokasi'] ?? ($st['tx_tinggi_lokasi'] ?? ($st['tx_altitude'] ?? '-')),
            'tx_tinggi_gedung' => $raw['tx_tinggi_gedung'] ?? ($st['tx_tinggi_gedung'] ?? '0'),
            'tx_tinggi_menara' => $raw['tx_tinggi_menara'] ?? ($st['tx_tinggi_menara'] ?? ($st['tower_height'] ?? '-')),
            'tx_merk' => $raw['tx_merk'] ?? ($st['tx_merk'] ?? ($st['tx_brand'] ?? '-')),
            'tx_type' => $raw['tx_type'] ?? ($st['tx_type'] ?? ($st['tx_model'] ?? '-')),
            'tx_serial' => $raw['tx_serial'] ?? ($st['tx_serial'] ?? '-'),
            'tx_negara' => $raw['tx_negara'] ?? ($st['tx_negara'] ?? '-'),
            'tx_tahun' => $raw['tx_tahun'] ?? ($st['tx_tahun'] ?? '-'),
            'tx_freq_isr' => $raw['tx_freq_isr'] ?? ($st['tx_freq_isr'] ?? ($st['isr_frequency'] ?? '-')),
            'tx_kelas_emisi' => $raw['tx_kelas_emisi'] ?? ($st['tx_kelas_emisi'] ?? '300KF8EHF'),
            'tx_bandwidth' => $raw['tx_bandwidth'] ?? ($st['tx_bandwidth'] ?? '300'),
            'tx_kedalaman_modulasi' => $raw['tx_kedalaman_modulasi'] ?? ($st['tx_kedalaman_modulasi'] ?? '0'),
            'tx_max_power' => $raw['tx_max_power'] ?? ($st['tx_max_power'] ?? ($st['erp_calculated'] ?? '-')),
            'antena_jenis' => $raw['antena_jenis'] ?? ($st['antena_jenis'] ?? ($st['antenna_type'] ?? '-')),
            'antena_polarisasi' => $raw['antena_polarisasi'] ?? ($st['antena_polarisasi'] ?? ($st['polarization'] ?? 'Circular')),
            'antena_elemen' => $raw['antena_elemen'] ?? ($st['antena_elemen'] ?? ($st['bay_count'] ?? '-')),
            'antena_gain' => $raw['antena_gain'] ?? ($st['antena_gain'] ?? ($st['antenna_gain'] ?? '-')),
            'antena_beam' => $raw['antena_beam'] ?? ($st['antena_beam'] ?? '-'),
            'kabel_jenis' => $raw['kabel_jenis'] ?? ($st['kabel_jenis'] ?? 'Coaxial'),
            'kabel_type' => $raw['kabel_type'] ?? ($st['kabel_type'] ?? ($st['coaxial_brand'] ?? '-')),
            'kabel_panjang' => $raw['kabel_panjang'] ?? ($st['kabel_panjang'] ?? ($st['coaxial_length'] ?? '-')),
            'kanal' => $raw['kanal'] ?? ($st['kanal'] ?? '-'),
            'freq_ukur' => $raw['freq_ukur'] ?? ($st['freq_ukur'] ?? ($st['measured_frequency'] ?? ($rep['frequency'] ?? '-'))),
            'pergeseran' => $raw['pergeseran'] ?? ($st['pergeseran'] ?? ($st['offset_khz'] ?? '-')),
            'level' => $raw['level'] ?? ($st['level'] ?? ($st['received_level'] ?? '-')),
            'bandwidth' => $raw['bandwidth'] ?? ($st['bandwidth'] ?? '-'),
            'field_strength' => $raw['field_strength'] ?? ($st['field_strength'] ?? ($tech['field_strength'] ?? '-')),
            'daya_tx' => $raw['daya_tx'] ?? ($st['daya_tx'] ?? ($st['tx_power_watt'] ?? '-')),
            'kedalaman_modulasi' => $raw['kedalaman_modulasi'] ?? ($st['kedalaman_modulasi'] ?? '0'),
            'deviasi' => $raw['deviasi'] ?? ($st['deviasi'] ?? ($st['frequency_deviation'] ?? ($tech['freq_deviation'] ?? '-'))),
            'erp' => $raw['erp'] ?? ($st['erp'] ?? ($st['erp_calculated'] ?? '-')),
            'output_max' => $raw['output_max'] ?? ($st['output_max'] ?? '0'),
            'h1_freq' => $raw['h1_freq'] ?? ($st['harmonic_1_freq'] ?? ($st['h1_freq'] ?? '-')),
            'h1_level' => $raw['h1_level'] ?? ($st['harmonic_1'] ?? ($st['h1_level'] ?? '-')),
            'h2_freq' => $raw['h2_freq'] ?? ($st['harmonic_2_freq'] ?? ($st['h2_freq'] ?? '-')),
            'h2_level' => $raw['h2_level'] ?? ($st['harmonic_2'] ?? ($st['h2_level'] ?? '-')),
            'h3_freq' => $raw['h3_freq'] ?? ($st['harmonic_3_freq'] ?? ($st['h3_freq'] ?? '-')),
            'h3_level' => $raw['h3_level'] ?? ($st['harmonic_3'] ?? ($st['h3_level'] ?? '-')),
            'aktual_lng' => $raw['aktual_lng'] ?? ($st['aktual_lng'] ?? ($st['tx_lng'] ?? '-')),
            'aktual_lat' => $raw['aktual_lat'] ?? ($st['aktual_lat'] ?? ($st['tx_lat'] ?? '-')),
            'aktual_alamat' => $raw['aktual_alamat'] ?? ($st['aktual_alamat'] ?? ($st['tx_address'] ?? '-')),
            'stl' => $raw['stl'] ?? ($st['stl'] ?? ($st['stl_frequency'] ?? '-')),
            'spt_no' => $raw['spt_no'] ?? ($spt['spt_number'] ?? '-'),
            'spt_tgl' => $raw['spt_tgl'] ?? ($spt['spt_date'] ?? '-'),
            'jenis_sbk' => $raw['jenis_sbk'] ?? ($spt['jenis_sbk'] ?? 'Pengukuran'),
            'ukur_kecamatan' => $raw['ukur_kecamatan'] ?? ($st['ukur_kecamatan'] ?? '-'),
            'ukur_jalan' => $raw['ukur_jalan'] ?? ($st['ukur_jalan'] ?? ($st['measure_pos_desc'] ?? '-')),
            'ukur_lat' => $raw['ukur_lat'] ?? ($st['ukur_lat'] ?? ($st['measure_lat'] ?? '-')),
            'ukur_lng' => $raw['ukur_lng'] ?? ($st['ukur_lng'] ?? ($st['measure_lng'] ?? '-')),
            'alat_merk' => $raw['alat_merk'] ?? ($st['alat_merk'] ?? ($tech['instruments'][0]['name'] ?? 'KEYSIGHT')),
            'alat_tipe' => $raw['alat_tipe'] ?? ($st['alat_tipe'] ?? ($tech['instruments'][0]['type'] ?? 'N9951B')),
            'status' => $raw['status'] ?? ($st['status'] ?? ($st['compliance_status'] ?? ($tech['compliance_status'] ?? 'Sesuai ISR'))),
            'report_id' => $rep['id'],
            'report_code' => $rep['report_code']
        ];
    }
    return $rows;
}

function getRadioFmFullRow($rep, $idx = 0) {
    $rows = getRadioFmFullRows($rep);
    return $rows[0] ?? [];
}

// List 10 Kab/Kota Kaltim
$kaltimKabKota = [
    'Kota Samarinda',
    'Kota Balikpapan',
    'Kota Bontang',
    'Kabupaten Kutai Kartanegara',
    'Kabupaten Kutai Timur',
    'Kabupaten Kutai Barat',
    'Kabupaten Berau',
    'Kabupaten Paser',
    'Kabupaten Penajam Paser Utara',
    'Kabupaten Mahakam Ulu'
];

// Helper mapping Wilayah Layanan Penyiaran Radio Siaran FM Kaltim
$wilayahLayananMap = [
    'Kota Samarinda' => 'KALIMANTAN TIMUR - 1',
    'Kota Balikpapan' => 'KALIMANTAN TIMUR - 1',
    'Kabupaten Kutai Kartanegara' => 'KALIMANTAN TIMUR - 1',
    'Kabupaten Penajam Paser Utara' => 'KALIMANTAN TIMUR - 1',
    'Kota Bontang' => 'KALIMANTAN TIMUR - 2',
    'Kabupaten Kutai Timur' => 'KALIMANTAN TIMUR - 2',
    'Kabupaten Paser' => 'KALIMANTAN TIMUR - 3',
    'Kabupaten Berau' => 'KALIMANTAN TIMUR - 4',
    'Kabupaten Kutai Barat' => 'KALIMANTAN TIMUR - 5',
    'Kabupaten Mahakam Ulu' => 'KALIMANTAN TIMUR - 5',
];

$samarindaFallback = [
    142 => ['lat' => -0.4938, 'lng' => 117.1450],
    143 => ['lat' => -0.5020, 'lng' => 117.1580],
    144 => ['lat' => -0.4890, 'lng' => 117.1620],
    145 => ['lat' => -0.4965, 'lng' => 117.1540],
    146 => ['lat' => -0.4965, 'lng' => 117.1540],
];

if (!function_exists('getGisHaversineMeters')) {
    function getGisHaversineMeters($lat1, $lon1, $lat2, $lon2) {
        if (!$lat1 || !$lon1 || !$lat2 || !$lon2) return 0;
        $earthRadius = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat/2) * sin($dLat/2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon/2) * sin($dLon/2);
        $c = 2 * atan2(sqrt($a), sqrt(1-$a));
        return round($earthRadius * $c);
    }
}

// Build GIS stations dataset for Leaflet Map
$gisStations = [];
$uniqueFreqsList = [];
$stnGlobalIdx = 0;

foreach ($reports as $idx => $rep) {
    $tech = json_decode($rep['technical_data'], true) ?? [];
    $stationsList = $tech['stations'] ?? (!empty($tech['station']) ? [$tech['station']] : []);
    $rawRowsList = $tech['raw_rows'] ?? (!empty($tech['raw_row']) ? [$tech['raw_row']] : []);
    $spt = $tech['spt_data'] ?? [];

    $count = max(count($stationsList), count($rawRowsList), 1);

    for ($i = 0; $i < $count; $i++) {
        $st = $stationsList[$i] ?? ($tech['station'] ?? []);
        $raw = $rawRowsList[$i] ?? ($tech['raw_row'] ?? []);

        $id = (int)$rep['id'];
        $stnGlobalIdx++;
        $penyelenggara = $raw['penyelenggara'] ?? ($st['penyelenggara'] ?? ($st['client_name'] ?? ($st['station_name'] ?? $rep['target_name'])));
        $kabKota = trim($raw['kab_kota'] ?? ($st['kab_kota'] ?? ($spt['kab_kota'] ?? $rep['location'])));
        $wilayah = trim($raw['wilayah_layanan'] ?? ($st['wilayah_layanan'] ?? ($wilayahLayananMap[$kabKota] ?? 'KALIMANTAN TIMUR - 1')));
        $year = date('Y', strtotime($rep['date_monitored'] ?: '2026-01-01'));

        $freqUkur = (float)($raw['freq_ukur'] ?? ($st['freq_ukur'] ?? ($st['measured_frequency'] ?? 0)));
        $freqIsr = (float)($raw['tx_freq_isr'] ?? ($st['tx_freq_isr'] ?? ($st['isr_frequency'] ?? $freqUkur)));

        if ($freqUkur > 0) {
            $fKey = number_format($freqUkur, 2, '.', '');
            $uniqueFreqsList[$fKey] = $fKey . ' MHz';
        }

        // Actual coordinates (Terukur)
        $actLng = (float)($raw['aktual_lng'] ?? ($st['aktual_lng'] ?? ($st['studio_lng'] ?? 0)));
        $actLat = (float)($raw['aktual_lat'] ?? ($st['aktual_lat'] ?? ($st['studio_lat'] ?? 0)));

        // SIMS coordinates (Izin)
        $simsLng = (float)($st['tx_lng'] ?? 0);
        $simsLat = (float)($st['tx_lat'] ?? 0);
        if (!$simsLng && !empty($raw['tx_koordinat'])) {
            $parts = explode(',', $raw['tx_koordinat']);
            if (count($parts) === 2) {
                $simsLng = (float)trim($parts[0]);
                $simsLat = (float)trim($parts[1]);
            }
        }

        if ($simsLat == 0 && $actLat != 0) {
            $simsLat = $actLat;
            $simsLng = $actLng;
        }

        $offsetDist = getGisHaversineMeters($simsLat, $simsLng, $actLat, $actLng);

        $gisStations[] = [
            'id' => $stnGlobalIdx,
            'report_id' => $id,
            'code' => $rep['report_code'],
            'penyelenggara' => $penyelenggara,
            'kab_kota' => $kabKota,
            'wilayah_layanan' => $wilayah,
            'year' => $year,
            'tanggal' => $raw['tanggal'] ?? ($st['measurement_date'] ?? ($rep['date_monitored'] ?? '-')),
            'freq_isr' => $freqIsr > 0 ? number_format($freqIsr, 2, '.', '') : '-',
            'freq_ukur' => $freqUkur > 0 ? number_format($freqUkur, 2, '.', '') : '-',
            'id_sims' => $raw['id_sims'] ?? ($st['id_sims'] ?? ($st['station_index'] ?? ($i + 1))),
            'isr_no' => $raw['isr_no'] ?? ($st['isr_no'] ?? ($st['isr_number'] ?? '-')),
            'act_lat' => $actLat,
            'act_lng' => $actLng,
            'sims_lat' => $simsLat,
            'sims_lng' => $simsLng,
            'offset_m' => $offsetDist,
            'deviasi' => $raw['deviasi'] ?? ($st['deviasi'] ?? ($st['frequency_deviation'] ?? '-')),
            'field_strength' => $raw['field_strength'] ?? ($st['field_strength'] ?? '-'),
            'bandwidth' => $raw['bandwidth'] ?? ($st['bandwidth'] ?? '-'),
            'daya_tx' => $raw['daya_tx'] ?? ($st['daya_tx'] ?? ($st['tx_power_watt'] ?? '-')),
            'erp' => $raw['erp'] ?? ($st['erp'] ?? ($st['erp_calculated'] ?? '-')),
            'status' => $raw['status'] ?? ($st['status'] ?? ($st['compliance_status'] ?? 'Sesuai ISR')),
            'tx_alamat' => $raw['tx_alamat'] ?? ($st['tx_alamat'] ?? ($st['tx_address'] ?? ($raw['aktual_alamat'] ?? '-'))),
            'spt_no' => $raw['spt_no'] ?? ($spt['spt_number'] ?? '-')
        ];
    }
}

asort($uniqueFreqsList, SORT_NUMERIC);

// Helper normalisasi nama Kabupaten/Kota Kalimantan Timur untuk matching SIMS & form
if (!function_exists('normalizeFmKabKota')) {
    function normalizeFmKabKota($raw) {
        $v = strtoupper(trim((string)$raw));
        if ($v === '') return '';
        $map = [
            'KOTA SAMARINDA' => 'Kota Samarinda',
            'SAMARINDA' => 'Kota Samarinda',
            'KOTA BALIKPAPAN' => 'Kota Balikpapan',
            'BALIKPAPAN' => 'Kota Balikpapan',
            'KOTA BONTANG' => 'Kota Bontang',
            'BONTANG' => 'Kota Bontang',
            'KUTAI KARTANEGARA' => 'Kabupaten Kutai Kartanegara',
            'KAB. KUTAI KARTANEGARA' => 'Kabupaten Kutai Kartanegara',
            'KABUPATEN KUTAI KARTANEGARA' => 'Kabupaten Kutai Kartanegara',
            'KUTAI TIMUR' => 'Kabupaten Kutai Timur',
            'KAB. KUTAI TIMUR' => 'Kabupaten Kutai Timur',
            'KABUPATEN KUTAI TIMUR' => 'Kabupaten Kutai Timur',
            'KUTAI BARAT' => 'Kabupaten Kutai Barat',
            'KAB. KUTAI BARAT' => 'Kabupaten Kutai Barat',
            'KABUPATEN KUTAI BARAT' => 'Kabupaten Kutai Barat',
            'BERAU' => 'Kabupaten Berau',
            'KAB. BERAU' => 'Kabupaten Berau',
            'KABUPATEN BERAU' => 'Kabupaten Berau',
            'PASER' => 'Kabupaten Paser',
            'KAB. PASER' => 'Kabupaten Paser',
            'KABUPATEN PASER' => 'Kabupaten Paser',
            'PENAJAM PASER UTARA' => 'Kabupaten Penajam Paser Utara',
            'KAB. PENAJAM PASER UTARA' => 'Kabupaten Penajam Paser Utara',
            'KABUPATEN PENAJAM PASER UTARA' => 'Kabupaten Penajam Paser Utara',
            'MAHAKAM ULU' => 'Kabupaten Mahakam Ulu',
            'KAB. MAHAKAM ULU' => 'Kabupaten Mahakam Ulu',
            'KABUPATEN MAHAKAM ULU' => 'Kabupaten Mahakam Ulu',
        ];
        if (isset($map[$v])) return $map[$v];
        foreach ($map as $needle => $norm) {
            if (strpos($v, $needle) !== false) return $norm;
        }
        return ucwords(strtolower(trim((string)$raw)));
    }
}

if (!function_exists('deriveFmStationName')) {
    function deriveFmStationName($clientName, $kabNorm = '') {
        $c = trim((string)$clientName);
        if ($c === '') return '';
        if (stripos($c, 'REPUBLIK INDONESIA') !== false || stripos($c, 'RRI') !== false) {
            return 'RRI Pro FM ' . ($kabNorm ?: '');
        }
        if (preg_match('/^PT\.\s*(.+)$/i', $c, $m)) {
            return ucwords(strtolower(trim($m[1]))) . ' FM';
        }
        if (preg_match('/^(.+?),\s*PT\.?$/i', $c, $m)) {
            return ucwords(strtolower(trim($m[1]))) . ' FM';
        }
        return ucwords(strtolower($c));
    }
}

// Build Master SIMS Radio FM Catalog per Kab/Kota (CSV SIMS + DB cat=3 stations)
$simsFmStations = [];
$simsDedupKeys = [];

$csvSimsPath = __DIR__ . '/../../../database/data_pengukuran_radio_fm_2026.csv';
if (file_exists($csvSimsPath) && ($fh = fopen($csvSimsPath, 'r')) !== false) {
    for ($skip = 0; $skip < 5; $skip++) fgetcsv($fh);
    while (($line = fgetcsv($fh)) !== false) {
        if (empty($line) || empty($line[7])) continue;
        $idSims = trim((string)($line[1] ?? ''));
        $isrNo = trim((string)($line[2] ?? ''));
        $penyelenggara = trim((string)($line[7] ?? ''));
        $kabNorm = normalizeFmKabKota($line[6] ?? '');
        $freqIsr = trim((string)($line[28] ?? ''));

        $txLng = '';
        $txLat = '';
        $coordRaw = trim((string)($line[14] ?? ''));
        if (strpos($coordRaw, ',') !== false) {
            $parts = explode(',', $coordRaw);
            $lngNum = abs((float)trim($parts[0]));
            $latNum = (float)trim($parts[1]);
            if ($latNum != 0 && $lngNum != 0) {
                $txLat = (string)$latNum;
                $txLng = (string)$lngNum;
            }
        }
        $email = trim((string)($line[13] ?? ''));
        if ($email === '-@gmail.com' || $email === '-') $email = '';

        $dedupKey = strtolower($idSims . '|' . $isrNo . '|' . $kabNorm . '|' . $freqIsr);
        if (isset($simsDedupKeys[$dedupKey])) continue;
        $simsDedupKeys[$dedupKey] = true;

        $simsFmStations[] = [
            'key' => 'csv_' . count($simsFmStations),
            'id_sims' => $idSims,
            'isr_no' => $isrNo,
            'upt' => trim((string)($line[3] ?? '')) ?: 'Balai Monitor SFR Kelas I Samarinda',
            'provinsi' => trim((string)($line[5] ?? '')) ?: 'KALIMANTAN TIMUR',
            'kab_kota' => $kabNorm,
            'penyelenggara' => $penyelenggara,
            'station_name' => deriveFmStationName($penyelenggara, $kabNorm),
            'studio_alamat' => trim((string)($line[8] ?? '')),
            'studio_kelurahan' => trim((string)($line[9] ?? '')),
            'studio_kecamatan' => trim((string)($line[10] ?? '')),
            'studio_kotamadya' => normalizeFmKabKota($line[11] ?? $kabNorm),
            'studio_telp' => trim((string)($line[12] ?? '')),
            'studio_email' => $email,
            'tx_lat' => $txLat,
            'tx_lng' => $txLng,
            'tx_alamat' => trim((string)($line[15] ?? '')),
            'tx_kelurahan' => trim((string)($line[16] ?? '')),
            'tx_kecamatan' => trim((string)($line[17] ?? '')),
            'tx_kotamadya' => normalizeFmKabKota($line[18] ?? $kabNorm),
            'tx_telp' => trim((string)($line[19] ?? '')),
            'tx_tinggi_lokasi' => trim((string)($line[20] ?? '')),
            'tx_tinggi_gedung' => trim((string)($line[21] ?? '0')),
            'tx_tinggi_menara' => trim((string)($line[22] ?? '')),
            'tx_merk' => trim((string)($line[23] ?? '')),
            'tx_type' => trim((string)($line[24] ?? '')) ?: 'Solid State FM Transmitter',
            'tx_serial' => trim((string)($line[25] ?? '')),
            'tx_negara' => trim((string)($line[26] ?? '')),
            'tx_tahun' => trim((string)($line[27] ?? '')),
            'tx_freq_isr' => $freqIsr,
            'tx_kelas_emisi' => trim((string)($line[29] ?? '')) ?: '300KF8EHF',
            'tx_bandwidth' => trim((string)($line[30] ?? '')) ?: '300',
            'tx_kedalaman_modulasi' => ($line[31] ?? '0') !== '0' ? trim((string)$line[31]) : '100',
            'tx_max_power' => trim((string)($line[32] ?? '')),
            'antena_jenis' => trim((string)($line[33] ?? '')) ?: 'Dipole / Circular',
            'antena_polarisasi' => trim((string)($line[34] ?? '')) ?: 'Circular',
            'antena_elemen' => trim((string)($line[35] ?? '')),
            'antena_gain' => trim((string)($line[36] ?? '')),
            'antena_beam' => trim((string)($line[37] ?? '')),
            'kabel_jenis' => str_ireplace('Coaxlal', 'Coaxial', trim((string)($line[38] ?? ''))) ?: 'Coaxial',
            'kabel_type' => trim((string)($line[39] ?? '')),
            'kabel_panjang' => trim((string)($line[40] ?? '')),
            'stl' => trim((string)($line[61] ?? '')),
            'ukur_kecamatan' => trim((string)($line[65] ?? '')),
            'ukur_jalan' => trim((string)($line[66] ?? '')),
        ];
    }
    fclose($fh);
}

// Supplement with any distinct FM stations saved in monitoring_reports (category 3)
foreach ($reports as $rep) {
    $tech = json_decode($rep['technical_data'], true) ?? [];
    $stationsList = $tech['stations'] ?? [];
    $rawRowsList = $tech['raw_rows'] ?? [];
    $cnt = max(count($stationsList), count($rawRowsList));
    for ($i = 0; $i < $cnt; $i++) {
        $st = $stationsList[$i] ?? [];
        $raw = $rawRowsList[$i] ?? [];
        $penyelenggara = trim((string)($raw['penyelenggara'] ?? ($st['client_name'] ?? ($st['penyelenggara'] ?? ''))));
        if ($penyelenggara === '') continue;
        $idSims = trim((string)($raw['id_sims'] ?? ($st['id_sims'] ?? '')));
        $isrNo = trim((string)($raw['isr_no'] ?? ($st['isr_number'] ?? ($st['isr_no'] ?? ''))));
        $kabNorm = normalizeFmKabKota($raw['kab_kota'] ?? ($st['kab_kota'] ?? $rep['location']));
        $freqIsr = trim((string)($raw['tx_freq_isr'] ?? ($st['isr_frequency'] ?? ($st['tx_freq_isr'] ?? ''))));

        $dedupKey = strtolower($idSims . '|' . $isrNo . '|' . $kabNorm . '|' . $freqIsr);
        if (isset($simsDedupKeys[$dedupKey])) continue;
        // Also avoid duplicate if same isr_no & penyelenggara already loaded
        $dupIsr = false;
        foreach ($simsFmStations as $existing) {
            if ($isrNo !== '' && strcasecmp($existing['isr_no'], $isrNo) === 0 && strcasecmp($existing['kab_kota'], $kabNorm) === 0) {
                $dupIsr = true;
                break;
            }
        }
        if ($dupIsr) continue;
        $simsDedupKeys[$dedupKey] = true;

        $txLng = trim((string)($st['tx_lng'] ?? ''));
        $txLat = trim((string)($st['tx_lat'] ?? ''));
        if ((!$txLng || !$txLat) && !empty($raw['tx_koordinat']) && strpos($raw['tx_koordinat'], ',') !== false) {
            $parts = explode(',', $raw['tx_koordinat']);
            $txLng = (string)abs((float)trim($parts[0]));
            $txLat = (string)(float)trim($parts[1]);
        }

        $simsFmStations[] = [
            'key' => 'db_' . count($simsFmStations),
            'id_sims' => $idSims,
            'isr_no' => $isrNo,
            'upt' => trim((string)($raw['upt'] ?? 'Balai Monitor SFR Kelas I Samarinda')),
            'provinsi' => trim((string)($raw['provinsi'] ?? 'KALIMANTAN TIMUR')),
            'kab_kota' => $kabNorm,
            'penyelenggara' => $penyelenggara,
            'station_name' => trim((string)($st['station_name'] ?? '')) ?: deriveFmStationName($penyelenggara, $kabNorm),
            'studio_alamat' => trim((string)($raw['studio_alamat'] ?? ($st['studio_address'] ?? ''))),
            'studio_kelurahan' => trim((string)($raw['studio_kelurahan'] ?? '')),
            'studio_kecamatan' => trim((string)($raw['studio_kecamatan'] ?? '')),
            'studio_kotamadya' => normalizeFmKabKota($raw['studio_kotamadya'] ?? $kabNorm),
            'studio_telp' => trim((string)($raw['studio_telp'] ?? ($st['phone'] ?? ''))),
            'studio_email' => trim((string)($raw['studio_email'] ?? ($st['email'] ?? ''))),
            'tx_lat' => $txLat,
            'tx_lng' => $txLng,
            'tx_alamat' => trim((string)($raw['tx_alamat'] ?? ($st['tx_address'] ?? ''))),
            'tx_kelurahan' => trim((string)($raw['tx_kelurahan'] ?? '')),
            'tx_kecamatan' => trim((string)($raw['tx_kecamatan'] ?? '')),
            'tx_kotamadya' => normalizeFmKabKota($raw['tx_kotamadya'] ?? $kabNorm),
            'tx_telp' => trim((string)($raw['tx_telp'] ?? '')),
            'tx_tinggi_lokasi' => trim((string)($raw['tx_tinggi_lokasi'] ?? ($st['tx_altitude'] ?? ''))),
            'tx_tinggi_gedung' => trim((string)($raw['tx_tinggi_gedung'] ?? '0')),
            'tx_tinggi_menara' => trim((string)($raw['tx_tinggi_menara'] ?? ($st['tower_height'] ?? ''))),
            'tx_merk' => trim((string)($raw['tx_merk'] ?? ($st['tx_brand'] ?? ''))),
            'tx_type' => trim((string)($raw['tx_type'] ?? ($st['tx_model'] ?? 'Solid State FM Transmitter'))),
            'tx_serial' => trim((string)($raw['tx_serial'] ?? '')),
            'tx_negara' => trim((string)($raw['tx_negara'] ?? '')),
            'tx_tahun' => trim((string)($raw['tx_tahun'] ?? '')),
            'tx_freq_isr' => $freqIsr,
            'tx_kelas_emisi' => trim((string)($raw['tx_kelas_emisi'] ?? '300KF8EHF')),
            'tx_bandwidth' => trim((string)($raw['tx_bandwidth'] ?? '300')),
            'tx_kedalaman_modulasi' => trim((string)($raw['tx_kedalaman_modulasi'] ?? '100')),
            'tx_max_power' => trim((string)($raw['tx_max_power'] ?? '')),
            'antena_jenis' => trim((string)($raw['antena_jenis'] ?? ($st['antenna_type'] ?? 'Dipole / Circular'))),
            'antena_polarisasi' => trim((string)($raw['antena_polarisasi'] ?? ($st['polarization'] ?? 'Circular'))),
            'antena_elemen' => trim((string)($raw['antena_elemen'] ?? ($st['bay_count'] ?? ''))),
            'antena_gain' => trim((string)($raw['antena_gain'] ?? ($st['antenna_gain'] ?? ''))),
            'antena_beam' => trim((string)($raw['antena_beam'] ?? '')),
            'kabel_jenis' => trim((string)($raw['kabel_jenis'] ?? 'Coaxial')),
            'kabel_type' => trim((string)($raw['kabel_type'] ?? ($st['coaxial_brand'] ?? ''))),
            'kabel_panjang' => trim((string)($raw['kabel_panjang'] ?? ($st['coaxial_length'] ?? ''))),
            'stl' => trim((string)($raw['stl'] ?? ($st['stl_frequency'] ?? ''))),
            'ukur_kecamatan' => trim((string)($raw['ukur_kecamatan'] ?? '')),
            'ukur_jalan' => trim((string)($raw['ukur_jalan'] ?? '')),
        ];
    }
}

usort($simsFmStations, function ($a, $b) {
    $c1 = strcmp($a['kab_kota'], $b['kab_kota']);
    if ($c1 !== 0) return $c1;
    $fa = (float)$a['tx_freq_isr'];
    $fb = (float)$b['tx_freq_isr'];
    if ($fa != $fb) return ($fa < $fb) ? -1 : 1;
    return strcmp($a['penyelenggara'], $b['penyelenggara']);
});
