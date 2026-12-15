<?php
// database/seed_sfr_reports.php
require_once __DIR__ . '/../config/database.php';
$pdo = getDbConnection();

echo "=== SEEDING REALISTIC MONITORING SFR REPORTS (CATEGORY 1) ===\n";

$sfrReports = [
    [
        'report_code' => 'MON-SPF-2026-001', // Already existing, ensure full data
        'title' => 'Pemantauan Spektrum Frekuensi Radio Kawasan Pertambangan PT. Pertamina Hulu Mahakam',
        'target_name' => 'PT. Pertamina Hulu Mahakam (Site Senipah)',
        'frequency' => '456.250 MHz',
        'location' => 'Kec. Samboja & Senipah, Kab. Kutai Kartanegara',
        'latitude' => -1.034500,
        'longitude' => 117.021500,
        'date_monitored' => '2026-02-14',
        'status' => 'verified',
        'spt_number' => '12/BALMON.64/KP.01.06/02/2026',
        'tech_data' => [
            'service_type' => 'Land Mobile Radio (LMR) Swasta / Migas',
            'authorized_freq' => '456.250 MHz',
            'measured_freq' => '456.2502 MHz',
            'frequency_offset' => '+200 Hz',
            'bandwidth' => '12.5 kHz (OBW: 11.2 kHz)',
            'field_strength' => '68.4 dBuV/m',
            'signal_level' => '-64.5 dBm',
            'power_output' => '25 Watt (Sesuai ISR)',
            'emission_mode' => '11K0F3E (FM Voice)',
            'spurious_emission' => '-62 dBc (Memenuhi standar ITU-R SM.329)',
            'polarization' => 'Vertical',
            'antenna_type' => 'Omnidirectional 6 dBi',
            'call_sign' => 'PHM-SNP-01',
            'isr_number' => '01882912-001/LMR/2024',
            'isr_expiry' => '2027-11-20',
            'compliance_status' => 'Sesuai ISR',
            'band_group' => 'UHF Land Mobile (400-470 MHz)',
            'equipment_used' => 'Rohde & Schwarz PR100 + Antena HE300 + GPS Garmin',
            'measurement_vehicle' => 'Mobil Unit Monitoring Frekuensi (MUMF No. Pol KT-1082-BM)',
            'recommendation' => 'Parameter teknis pancaran pemancar sesuai izin dan tidak terdeteksi indikasi spurious berbahaya.',
            'spt_data' => [
                'spt_number' => '12/BALMON.64/KP.01.06/02/2026',
                'spt_date' => '2026-02-09',
                'activity_name' => 'Pemantauan Spektrum Frekuensi Radio Kawasan Pertambangan & Perkebunan',
                'kab_kota' => 'Kabupaten Kutai Kartanegara',
                'start_date' => '2026-02-10',
                'end_date' => '2026-02-14'
            ],
            'officers' => [
                ['name' => 'Rendy Tri Atmadja', 'role' => 'Koordinator / Ketua Tim', 'nip' => '199305312024211001', 'jabatan' => 'Pengendali Frekuensi Radio Ahli Pertama'],
                ['name' => 'Sri Sukisno, S.T', 'role' => 'Anggota', 'nip' => '198311072005021001', 'jabatan' => 'Pengendali Frekuensi Radio Ahli Muda/PPNS'],
                ['name' => 'Ade Ulfah Laelatussifa, Amd', 'role' => 'Anggota', 'nip' => '199603102019022006', 'jabatan' => 'Pengendali Frekuensi Radio Terampil Mahir']
            ]
        ]
    ],
    [
        'report_code' => 'MON-SPF-2026-002',
        'title' => 'Monitoring Spektrum Frekuensi Radio Komunikasi Tambang Batubara PT. Multi Harapan Utama',
        'target_name' => 'PT. Multi Harapan Utama (Site Loa Kulu)',
        'frequency' => '159.250 MHz',
        'location' => 'Desa Loa Duri Ilir, Kec. Loa Kulu, Kab. Kutai Kartanegara',
        'latitude' => -0.564200,
        'longitude' => 117.032100,
        'date_monitored' => '2026-02-12',
        'status' => 'verified',
        'spt_number' => '12/BALMON.64/KP.01.06/02/2026',
        'tech_data' => [
            'service_type' => 'Land Mobile Radio (LMR) Pertambangan',
            'authorized_freq' => '159.250 MHz',
            'measured_freq' => '159.2498 MHz',
            'frequency_offset' => '-200 Hz',
            'bandwidth' => '12.5 kHz (OBW: 10.8 kHz)',
            'field_strength' => '74.2 dBuV/m',
            'signal_level' => '-58.0 dBm',
            'power_output' => '45 Watt',
            'emission_mode' => '11K0F3E (Analog FM)',
            'spurious_emission' => '-65 dBc',
            'polarization' => 'Vertical',
            'antenna_type' => 'Folded Dipole Array (4 Bay)',
            'call_sign' => 'MHU-DISPATCH-01',
            'isr_number' => '02918233-001/LMR/2025',
            'isr_expiry' => '2028-05-15',
            'compliance_status' => 'Sesuai ISR',
            'band_group' => 'VHF High Band Land Mobile (138-174 MHz)',
            'equipment_used' => 'Keysight FieldFox N9951B + Antena Calibrated Dipole',
            'measurement_vehicle' => 'Mobil Unit Monitoring Frekuensi (MUMF Balmon)',
            'recommendation' => 'Pancaran stabil, deviasi frekuensi dalam batas toleransi SDPPI (+/- 2.5 kHz).',
            'spt_data' => [
                'spt_number' => '12/BALMON.64/KP.01.06/02/2026',
                'spt_date' => '2026-02-09',
                'activity_name' => 'Pemantauan Spektrum Frekuensi Radio Kawasan Pertambangan & Perkebunan',
                'kab_kota' => 'Kabupaten Kutai Kartanegara',
                'start_date' => '2026-02-10',
                'end_date' => '2026-02-14'
            ],
            'officers' => [
                ['name' => 'Rendy Tri Atmadja', 'role' => 'Koordinator / Ketua Tim', 'nip' => '199305312024211001', 'jabatan' => 'Pengendali Frekuensi Radio Ahli Pertama'],
                ['name' => 'Sri Sukisno, S.T', 'role' => 'Anggota', 'nip' => '198311072005021001', 'jabatan' => 'Pengendali Frekuensi Radio Ahli Muda/PPNS']
            ]
        ]
    ],
    [
        'report_code' => 'MON-SPF-2026-003',
        'title' => 'Pengawasan Spektrum Frekuensi VHF Maritim Keselamatan Pelayaran Selat Makassar',
        'target_name' => 'KSOP Kelas I Balikpapan / Pelabuhan Semayang',
        'frequency' => '156.800 MHz (VHF Ch 16)',
        'location' => 'Kawasan Pelabuhan Semayang, Kota Balikpapan',
        'latitude' => -1.278900,
        'longitude' => 116.824500,
        'date_monitored' => '2026-03-12',
        'status' => 'verified',
        'spt_number' => '30/BALMON.64/KP.01.06/03/2026',
        'tech_data' => [
            'service_type' => 'Maritime Mobile Service (Kanal Darurat & Maritim)',
            'authorized_freq' => '156.800 MHz',
            'measured_freq' => '156.8001 MHz',
            'frequency_offset' => '+100 Hz',
            'bandwidth' => '16.0 kHz (OBW: 14.5 kHz)',
            'field_strength' => '82.5 dBuV/m',
            'signal_level' => '-51.2 dBm',
            'power_output' => '25 Watt (Kanal Maritim Internasional)',
            'emission_mode' => '16K0G3E (Phase Modulation Maritime)',
            'spurious_emission' => '-70 dBc',
            'polarization' => 'Vertical',
            'antenna_type' => 'Fiberglass Marine Collinear 6 dBd',
            'call_sign' => 'BALIKPAPAN RADIO / PKJ',
            'isr_number' => '01429910-001/MARITIM/2023',
            'isr_expiry' => '2028-12-31',
            'compliance_status' => 'Sesuai ISR',
            'band_group' => 'VHF Maritim (156-162 MHz)',
            'equipment_used' => 'R&S ESMD Wideband Receiver + Antena HE300',
            'measurement_vehicle' => 'Pos Monitoring Bergerak Balmon Samarinda',
            'recommendation' => 'Kanal darurat 156.800 MHz (Ch 16) bersih dari interferensi liar, modulasi prima sesuai standar IMO/ITU-R M.493.',
            'spt_data' => [
                'spt_number' => '30/BALMON.64/KP.01.06/03/2026',
                'spt_date' => '2026-03-09',
                'activity_name' => 'Pemantauan Spektrum Frekuensi Radio Kota Balikpapan',
                'kab_kota' => 'Kota Balikpapan',
                'start_date' => '2026-03-10',
                'end_date' => '2026-03-13'
            ],
            'officers' => [
                ['name' => 'Muhammad Hariadi', 'role' => 'Koordinator Tim', 'nip' => '198006122008121002', 'jabatan' => 'Pengendali Frekuensi Radio Ahli Muda'],
                ['name' => 'Roy Mallombasi', 'role' => 'Anggota', 'nip' => '198704202010121001', 'jabatan' => 'Teknisi Siaran']
            ]
        ]
    ],
    [
        'report_code' => 'MON-SPF-2026-004',
        'title' => 'Pengukuran Spektrum Frekuensi Radio Penerbangan Tower ATC Bandara APT Pranoto',
        'target_name' => 'AirNav Indonesia Unit Samarinda / Bandara APT Pranoto',
        'frequency' => '122.400 MHz (Aero TWR)',
        'location' => 'Bandar Udara Aji Pangeran Tumenggung Pranoto, Kota Samarinda',
        'latitude' => -0.378900,
        'longitude' => 117.251200,
        'date_monitored' => '2026-01-22',
        'status' => 'verified',
        'spt_number' => '07/BALMON.64/KP.01.06/01/2026',
        'tech_data' => [
            'service_type' => 'Aeronautical Mobile Route Service (AMRS)',
            'authorized_freq' => '122.400 MHz',
            'measured_freq' => '122.4000 MHz',
            'frequency_offset' => '0 Hz (Tepat)',
            'bandwidth' => '25.0 kHz (DSB-AM)',
            'field_strength' => '86.1 dBuV/m',
            'signal_level' => '-47.8 dBm',
            'power_output' => '50 Watt',
            'emission_mode' => '6K00A3E (AM Voice)',
            'spurious_emission' => '-72 dBc',
            'polarization' => 'Vertical',
            'antenna_type' => 'Bicone Ground Plane Aero Antenna',
            'call_sign' => 'PRANOTO TOWER',
            'isr_number' => '01992011-002/AERO/2024',
            'isr_expiry' => '2029-08-10',
            'compliance_status' => 'Sesuai ISR',
            'band_group' => 'VHF Aeronautical (118-137 MHz)',
            'equipment_used' => 'R&S PR200 Portable Receiver + R&S HE400 Antenna',
            'measurement_vehicle' => 'Mobil Unit Monitoring Frekuensi (MUMF)',
            'recommendation' => 'Kanal VHF Aviasi sangat kondusif, parameter sesuai standar ICAO Annex 10 & SDPPI.',
            'spt_data' => [
                'spt_number' => '07/BALMON.64/KP.01.06/01/2026',
                'spt_date' => '2026-01-19',
                'activity_name' => 'Monitoring 15 Pita Frekuensi Transportable & Bergerak Periode III',
                'kab_kota' => 'Kota Samarinda',
                'start_date' => '2026-01-20',
                'end_date' => '2026-01-23'
            ],
            'officers' => [
                ['name' => 'Sri Sukisno, S.T', 'role' => 'Ketua Tim', 'nip' => '198311072005021001', 'jabatan' => 'PFR Ahli Muda/PPNS'],
                ['name' => 'Rendy Tri Atmadja', 'role' => 'Anggota', 'nip' => '199305312024211001', 'jabatan' => 'PFR Ahli Pertama']
            ]
        ]
    ],
    [
        'report_code' => 'MON-SPF-2026-005',
        'title' => 'Pemantauan Spektrum Radio DMR Digital Trunking PT. Berau Coal Site Lati',
        'target_name' => 'PT. Berau Coal (Site Lati)',
        'frequency' => '452.125 MHz',
        'location' => 'Kecamatan Gunung Tabur & Sambaliung, Kab. Berau',
        'latitude' => 2.183400,
        'longitude' => 117.521000,
        'date_monitored' => '2026-02-27',
        'status' => 'verified',
        'spt_number' => '22/BALMON.64/KP.01.06/02/2026',
        'tech_data' => [
            'service_type' => 'Digital Mobile Radio (DMR) Tier III Trunking',
            'authorized_freq' => '452.125 MHz',
            'measured_freq' => '452.1253 MHz',
            'frequency_offset' => '+300 Hz',
            'bandwidth' => '12.5 kHz (OBW: 8.4 kHz DMR 4FSK)',
            'field_strength' => '71.5 dBuV/m',
            'signal_level' => '-62.0 dBm',
            'power_output' => '40 Watt',
            'emission_mode' => '7K60FXD / 7K60FXE (2-Slot TDMA Digital)',
            'spurious_emission' => '-64 dBc',
            'polarization' => 'Vertical',
            'antenna_type' => 'Yagi Array 9 dBd',
            'call_sign' => 'BERAU-LATI-TRK02',
            'isr_number' => '02881944-001/LMR/2025',
            'isr_expiry' => '2028-09-30',
            'compliance_status' => 'Sesuai ISR',
            'band_group' => 'UHF Land Mobile (400-470 MHz)',
            'equipment_used' => 'Anritsu MS2090A Field Master Pro Spectrum Analyzer',
            'measurement_vehicle' => 'Unit Kendaraan Operasional Lapangan Berau',
            'recommendation' => 'Modulasi digital DMR terdeteksi sangat baik, slot TDMA sinkron, parameter sesuai ketentuan perizinan.',
            'spt_data' => [
                'spt_number' => '22/BALMON.64/KP.01.06/02/2026',
                'spt_date' => '2026-02-23',
                'activity_name' => 'Pemantauan Spektrum Frekuensi Radio dan Perangkat di Berau',
                'kab_kota' => 'Kabupaten Berau',
                'start_date' => '2026-02-24',
                'end_date' => '2026-02-28'
            ],
            'officers' => [
                ['name' => 'Sri Sukisno, S.T', 'role' => 'Ketua Tim', 'nip' => '198311072005021001', 'jabatan' => 'PFR Ahli Muda/PPNS'],
                ['name' => 'Binti Herwindasari', 'role' => 'Anggota', 'nip' => '198908152014022001', 'jabatan' => 'PFR Ahli Pertama']
            ]
        ]
    ],
    [
        'report_code' => 'MON-SPF-2026-006',
        'title' => 'Monitoring Spektrum Komunikasi Operasional Tambang Terbuka PT. Kaltim Prima Coal',
        'target_name' => 'PT. Kaltim Prima Coal (KPC Sangatta)',
        'frequency' => '168.450 MHz',
        'location' => 'Pit Pelikan & Pit Hatari, Sangatta, Kab. Kutai Timur',
        'latitude' => 0.548900,
        'longitude' => 117.512300,
        'date_monitored' => '2026-05-18',
        'status' => 'verified',
        'spt_number' => '70/BALMON.64/KP.01.06/05/2026',
        'tech_data' => [
            'service_type' => 'Land Mobile Radio (LMR) Swasta Dispatch',
            'authorized_freq' => '168.450 MHz',
            'measured_freq' => '168.4497 MHz',
            'frequency_offset' => '-300 Hz',
            'bandwidth' => '12.5 kHz (OBW: 10.9 kHz)',
            'field_strength' => '78.9 dBuV/m',
            'signal_level' => '-54.6 dBm',
            'power_output' => '50 Watt',
            'emission_mode' => '11K0F3E (Analog FM Voice)',
            'spurious_emission' => '-66 dBc',
            'polarization' => 'Vertical',
            'antenna_type' => 'Omni Collinear 5.5 dBd',
            'call_sign' => 'KPC-SGT-DSP04',
            'isr_number' => '01776512-003/LMR/2024',
            'isr_expiry' => '2027-04-12',
            'compliance_status' => 'Sesuai ISR',
            'band_group' => 'VHF High Band Land Mobile (138-174 MHz)',
            'equipment_used' => 'R&S PR100 + HE300 Portable DF',
            'measurement_vehicle' => 'MUMF Balmon Samarinda',
            'recommendation' => 'Pancaran radio komunikasi dalam keadaan prima dan mematuhi batas wilayah izin.',
            'spt_data' => [
                'spt_number' => '70/BALMON.64/KP.01.06/05/2026',
                'spt_date' => '2026-05-12',
                'activity_name' => 'Pemantauan Spektrum Frekuensi Radio Kabupaten Kutai Timur',
                'kab_kota' => 'Kabupaten Kutai Timur',
                'start_date' => '2026-05-15',
                'end_date' => '2026-05-19'
            ],
            'officers' => [
                ['name' => 'Rendy Tri Atmadja', 'role' => 'Ketua Tim', 'nip' => '199305312024211001', 'jabatan' => 'PFR Ahli Pertama'],
                ['name' => 'Muhammad Alif Anhasdio Fajri', 'role' => 'Anggota', 'nip' => '199812042022031002', 'jabatan' => 'PFR Ahli Pertama']
            ]
        ]
    ],
    [
        'report_code' => 'MON-SPF-2026-007',
        'title' => 'Pengukuran Deviasi Frekuensi Pemancar Radio Konsesi PT. Gunung Bayan Pratama Coal',
        'target_name' => 'PT. Gunung Bayan Pratama Coal (Site Muara Tae)',
        'frequency' => '149.775 MHz',
        'location' => 'Kecamatan Siluq Ngurai & Muara Pahu, Kab. Kutai Barat',
        'latitude' => -0.412500,
        'longitude' => 115.823400,
        'date_monitored' => '2026-07-22',
        'status' => 'verified',
        'spt_number' => '103/BALMON.64/KP.01.06/07/2026',
        'tech_data' => [
            'service_type' => 'Land Mobile Radio (LMR) Pertambangan',
            'authorized_freq' => '149.775 MHz',
            'measured_freq' => '149.7798 MHz',
            'frequency_offset' => '+4.8 kHz (Melebihi Toleransi)',
            'bandwidth' => '16.0 kHz (Terukur melebar ke 18.5 kHz)',
            'field_strength' => '65.2 dBuV/m',
            'signal_level' => '-68.5 dBm',
            'power_output' => '35 Watt',
            'emission_mode' => '16K0F3E (Analog Wideband)',
            'spurious_emission' => '-54 dBc (Mendekati ambang batas)',
            'polarization' => 'Vertical',
            'antenna_type' => 'Folded Dipole 2 Bay',
            'call_sign' => 'GBPC-TAE-02',
            'isr_number' => '03112901-001/LMR/2025',
            'isr_expiry' => '2028-02-14',
            'compliance_status' => 'Tidak Sesuai Parameter ISR',
            'band_group' => 'VHF High Band Land Mobile (138-174 MHz)',
            'equipment_used' => 'Keysight FieldFox N9951B',
            'measurement_vehicle' => 'MUMF Balmon Samarinda',
            'recommendation' => 'Pemancar mengalami pergeseran osilator frekuensi (+4.8 kHz) dan modulasi melebar. Diberikan catatan rekomendasi kalibrasi tuning ulang pemancar kepada teknisi PT. GBPC.',
            'spt_data' => [
                'spt_number' => '103/BALMON.64/KP.01.06/07/2026',
                'spt_date' => '2026-07-16',
                'activity_name' => 'Pemantauan Spektrum Frekuensi Radio di Kabupaten Kutai Barat',
                'kab_kota' => 'Kabupaten Kutai Barat',
                'start_date' => '2026-07-20',
                'end_date' => '2026-07-23'
            ],
            'officers' => [
                ['name' => 'Sri Sukisno, S.T', 'role' => 'Ketua Tim', 'nip' => '198311072005021001', 'jabatan' => 'PFR Ahli Muda/PPNS'],
                ['name' => 'Erlangga Hari Prasetyo', 'role' => 'Anggota', 'nip' => '199203152019021003', 'jabatan' => 'PFR Terampil']
            ]
        ]
    ],
    [
        'report_code' => 'MON-SPF-2026-008',
        'title' => 'Deteksi & Pelacakan Direction Finding (DF) Stasiun Repeater Swasta Ilegal Bukit Soeharto',
        'target_name' => 'Stasiun Repeater Komunikasi Ilegal (Tanpa Pemilik Resmi)',
        'frequency' => '146.900 MHz',
        'location' => 'Kawasan Hutan Lindung Bukit Soeharto, Kec. Samboja Barat, Kab. Kutai Kartanegara',
        'latitude' => -0.985600,
        'longitude' => 116.984500,
        'date_monitored' => '2026-10-13',
        'status' => 'verified',
        'spt_number' => '148/BALMON.64/KP.01.06/10/2026',
        'tech_data' => [
            'service_type' => 'Repeater Komunikasi Tidak Berizin (Ilegal)',
            'authorized_freq' => 'Tidak Ada (Tanpa ISR)',
            'measured_freq' => '146.9000 MHz',
            'frequency_offset' => '0 Hz',
            'bandwidth' => '16.0 kHz (OBW: 15.2 kHz)',
            'field_strength' => '85.4 dBuV/m (Sangat Kuat)',
            'signal_level' => '-48.2 dBm',
            'power_output' => 'Terukur sekitar 65 Watt (High Power)',
            'emission_mode' => '16K0F3E',
            'spurious_emission' => '-45 dBc (Tinggi / Melebihi Batas -60 dBc)',
            'polarization' => 'Vertical',
            'antenna_type' => 'Omnidirectional High Gain 3x 5/8 Wave',
            'call_sign' => 'Tidak Menggunakan Call Sign Resmi',
            'isr_number' => '-',
            'isr_expiry' => '-',
            'compliance_status' => 'Tanpa ISR (Ilegal)',
            'band_group' => 'VHF High Band Land Mobile (138-174 MHz)',
            'equipment_used' => 'R&S PR100 + HE300 Direction Finding Antenna + GPS',
            'measurement_vehicle' => 'MUMF Balmon Samarinda',
            'recommendation' => 'Terbukti stasiun liar tanpa ISR memancarkan daya tinggi di bukit pemancar liar. Telah dibuat Berita Acara Temuan dan diteruskan kepada Seksi Penertiban / PPNS Balmon Samarinda untuk operasi penyegelan.',
            'spt_data' => [
                'spt_number' => '148/BALMON.64/KP.01.06/10/2026',
                'spt_date' => '2026-10-08',
                'activity_name' => 'Pemantauan Spektrum Frekuensi Radio di Kab. Kutai Kartanegara',
                'kab_kota' => 'Kabupaten Kutai Kartanegara',
                'start_date' => '2026-10-11',
                'end_date' => '2026-10-15'
            ],
            'officers' => [
                ['name' => 'Sri Sukisno, S.T', 'role' => 'Ketua Tim/PPNS', 'nip' => '198311072005021001', 'jabatan' => 'PFR Ahli Muda/PPNS'],
                ['name' => 'Rendy Tri Atmadja', 'role' => 'Anggota', 'nip' => '199305312024211001', 'jabatan' => 'PFR Ahli Pertama']
            ]
        ]
    ],
    [
        'report_code' => 'MON-SPF-2026-009',
        'title' => 'Monitoring Spektrum Frekuensi Radio Pengamanan Wilayah & Kehutanan IKN Nusantara',
        'target_name' => 'PT. ITCI Hutani Manunggal (IHM) Sepaku',
        'frequency' => '462.375 MHz',
        'location' => 'Kawasan Hutan Tanaman Industri Sepaku, Kab. Penajam Paser Utara (IKN)',
        'latitude' => -0.923400,
        'longitude' => 116.782300,
        'date_monitored' => '2026-09-29',
        'status' => 'verified',
        'spt_number' => '141/BALMON.64/KP.01.06/09/2026',
        'tech_data' => [
            'service_type' => 'Land Mobile Radio (LMR) Kehutanan & Patroli',
            'authorized_freq' => '462.375 MHz',
            'measured_freq' => '462.3751 MHz',
            'frequency_offset' => '+100 Hz',
            'bandwidth' => '12.5 kHz (OBW: 10.4 kHz)',
            'field_strength' => '70.8 dBuV/m',
            'signal_level' => '-63.2 dBm',
            'power_output' => '30 Watt',
            'emission_mode' => '11K0F3E (FM Voice)',
            'spurious_emission' => '-68 dBc',
            'polarization' => 'Vertical',
            'antenna_type' => 'Omni Dipole 4.5 dBd',
            'call_sign' => 'IHM-SPK-01',
            'isr_number' => '02451992-001/LMR/2025',
            'isr_expiry' => '2028-07-22',
            'compliance_status' => 'Sesuai ISR',
            'band_group' => 'UHF Land Mobile (400-470 MHz)',
            'equipment_used' => 'Anritsu MS2090A + R&S HE300',
            'measurement_vehicle' => 'MUMF Balmon Samarinda',
            'recommendation' => 'Kondisi pancaran memenuhi persyaratan teknis, koordinasi frekuensi di lingkar IKN berjalan aman.',
            'spt_data' => [
                'spt_number' => '141/BALMON.64/KP.01.06/09/2026',
                'spt_date' => '2026-09-24',
                'activity_name' => 'Pemantauan Spektrum Frekuensi Radio di Penajam Paser Utara',
                'kab_kota' => 'Kabupaten Penajam Paser Utara',
                'start_date' => '2026-09-27',
                'end_date' => '2026-10-01'
            ],
            'officers' => [
                ['name' => 'Muhammad Hariadi', 'role' => 'Ketua Tim', 'nip' => '198006122008121002', 'jabatan' => 'PFR Ahli Muda'],
                ['name' => 'Duiyanti Milo Rundupadang', 'role' => 'Anggota', 'nip' => '199511182019022005', 'jabatan' => 'PFR Terampil']
            ]
        ]
    ],
    [
        'report_code' => 'MON-SPF-2026-010',
        'title' => 'Deteksi Penggunaan Frekuensi HT Non-Standar PMR446 Kawasan Pergudangan Palaran',
        'target_name' => 'CV. Borneo Jaya Logistik (Kawasan Pergudangan Palaran)',
        'frequency' => '446.00625 MHz (Kanal PMR446 Non-Standar)',
        'location' => 'Jalan Gotong Royong, Kec. Palaran, Kota Samarinda',
        'latitude' => -0.578900,
        'longitude' => 117.189200,
        'date_monitored' => '2026-07-21',
        'status' => 'verified',
        'spt_number' => '106/BALMON.64/KP.01.06/07/2026',
        'tech_data' => [
            'service_type' => 'Handy Talkie (HT) Non-Standar / Tanpa Izin',
            'authorized_freq' => 'Tidak Ada (Kanal Impor Ilegal)',
            'measured_freq' => '446.0062 MHz',
            'frequency_offset' => '0 Hz',
            'bandwidth' => '12.5 kHz',
            'field_strength' => '64.1 dBuV/m',
            'signal_level' => '-70.2 dBm',
            'power_output' => '5 Watt',
            'emission_mode' => '11K0F3E',
            'spurious_emission' => '-52 dBc',
            'polarization' => 'Vertical',
            'antenna_type' => 'Rubber Duck Helical Antenna',
            'call_sign' => 'LOGISTIK-GUDANG-3',
            'isr_number' => '-',
            'isr_expiry' => '-',
            'compliance_status' => 'Tanpa ISR (Ilegal)',
            'band_group' => 'UHF Land Mobile (400-470 MHz)',
            'equipment_used' => 'R&S PR100 Portable Receiver + Direction Finding Antenna',
            'measurement_vehicle' => 'Pos Monitoring Bergerak Samarinda',
            'recommendation' => 'Penggunaan HT standar Eropa PMR446 tanpa sertifikasi dan tanpa ISR Indonesia. Diberikan pembinaan dan surat imbauan penghentian penggunaan perangkat.',
            'spt_data' => [
                'spt_number' => '106/BALMON.64/KP.01.06/07/2026',
                'spt_date' => '2026-07-16',
                'activity_name' => 'Monitoring 15 Pita Transportable 3 Site, HF & Bergerak Samarinda',
                'kab_kota' => 'Kota Samarinda',
                'start_date' => '2026-07-20',
                'end_date' => '2026-07-23'
            ],
            'officers' => [
                ['name' => 'Rendy Tri Atmadja', 'role' => 'Ketua Tim', 'nip' => '199305312024211001', 'jabatan' => 'PFR Ahli Pertama'],
                ['name' => 'Ade Ulfah Laelatussifa, Amd', 'role' => 'Anggota', 'nip' => '199603102019022006', 'jabatan' => 'PFR Terampil Mahir']
            ]
        ]
    ],
    [
        'report_code' => 'MON-SPF-2026-011',
        'title' => 'Pemantauan Spektrum Frekuensi Radio Komunikasi Tambang PT. Singlurus Pratama',
        'target_name' => 'PT. Singlurus Pratama (Site Samboja Barat)',
        'frequency' => '153.625 MHz',
        'location' => 'Desa Tani Bakti, Kec. Samboja Barat, Kab. Kutai Kartanegara',
        'latitude' => -0.952100,
        'longitude' => 116.945200,
        'date_monitored' => '2026-10-14',
        'status' => 'submitted', // Ready for verification in Menu Pelaporan
        'spt_number' => '148/BALMON.64/KP.01.06/10/2026',
        'tech_data' => [
            'service_type' => 'Land Mobile Radio (LMR) Pertambangan',
            'authorized_freq' => '153.625 MHz',
            'measured_freq' => '153.6251 MHz',
            'frequency_offset' => '+100 Hz',
            'bandwidth' => '12.5 kHz (OBW: 10.7 kHz)',
            'field_strength' => '72.3 dBuV/m',
            'signal_level' => '-61.4 dBm',
            'power_output' => '45 Watt',
            'emission_mode' => '11K0F3E (Analog FM)',
            'spurious_emission' => '-64 dBc',
            'polarization' => 'Vertical',
            'antenna_type' => 'Folded Dipole 4 Bay Array',
            'call_sign' => 'SLP-DISP-01',
            'isr_number' => '02773419-002/LMR/2025',
            'isr_expiry' => '2028-06-30',
            'compliance_status' => 'Sesuai ISR',
            'band_group' => 'VHF High Band Land Mobile (138-174 MHz)',
            'equipment_used' => 'Keysight FieldFox N9951B + Antena Calibrated Dipole',
            'measurement_vehicle' => 'MUMF Balmon Samarinda',
            'recommendation' => 'Pancaran stabil dan sesuai parameter ISR. Menunggu verifikasi Katim & persetujuan Kabalmon.',
            'spt_data' => [
                'spt_number' => '148/BALMON.64/KP.01.06/10/2026',
                'spt_date' => '2026-10-08',
                'activity_name' => 'Pemantauan Spektrum Frekuensi Radio di Kab. Kutai Kartanegara',
                'kab_kota' => 'Kabupaten Kutai Kartanegara',
                'start_date' => '2026-10-11',
                'end_date' => '2026-10-15'
            ],
            'officers' => [
                ['name' => 'Sri Sukisno, S.T', 'role' => 'Ketua Tim/PPNS', 'nip' => '198311072005021001', 'jabatan' => 'PFR Ahli Muda/PPNS'],
                ['name' => 'Rendy Tri Atmadja', 'role' => 'Anggota', 'nip' => '199305312024211001', 'jabatan' => 'PFR Ahli Pertama']
            ]
        ]
    ],
    [
        'report_code' => 'MON-SPF-2026-012',
        'title' => 'Pengukuran Frekuensi Radio Land Mobile PT. Baramulti Sukses Sarana Loa Janan',
        'target_name' => 'PT. Baramulti Sukses Sarana (BSSR Site Loa Janan)',
        'frequency' => '457.850 MHz',
        'location' => 'Kec. Loa Janan, Kab. Kutai Kartanegara',
        'latitude' => -0.612400,
        'longitude' => 117.089400,
        'date_monitored' => '2026-10-14',
        'status' => 'draft', // Draft ready to be submitted!
        'spt_number' => '148/BALMON.64/KP.01.06/10/2026',
        'tech_data' => [
            'service_type' => 'Land Mobile Radio (LMR) Swasta / Hauling',
            'authorized_freq' => '457.850 MHz',
            'measured_freq' => '457.8502 MHz',
            'frequency_offset' => '+200 Hz',
            'bandwidth' => '12.5 kHz (OBW: 11.0 kHz)',
            'field_strength' => '69.8 dBuV/m',
            'signal_level' => '-63.8 dBm',
            'power_output' => '30 Watt',
            'emission_mode' => '11K0F3E (Analog FM)',
            'spurious_emission' => '-63 dBc',
            'polarization' => 'Vertical',
            'antenna_type' => 'Omni Collinear 6 dBi',
            'call_sign' => 'BSSR-HAUL-01',
            'isr_number' => '02998341-001/LMR/2025',
            'isr_expiry' => '2028-04-18',
            'compliance_status' => 'Sesuai ISR',
            'band_group' => 'UHF Land Mobile (400-470 MHz)',
            'equipment_used' => 'R&S PR100 + HE300 Antena',
            'measurement_vehicle' => 'MUMF Balmon Samarinda',
            'recommendation' => 'Pengukuran selesai dilakukan oleh tim lapangan, data berstatus draft siap diajukan ke menu pelaporan.',
            'spt_data' => [
                'spt_number' => '148/BALMON.64/KP.01.06/10/2026',
                'spt_date' => '2026-10-08',
                'activity_name' => 'Pemantauan Spektrum Frekuensi Radio di Kab. Kutai Kartanegara',
                'kab_kota' => 'Kabupaten Kutai Kartanegara',
                'start_date' => '2026-10-11',
                'end_date' => '2026-10-15'
            ],
            'officers' => [
                ['name' => 'Sri Sukisno, S.T', 'role' => 'Ketua Tim/PPNS', 'nip' => '198311072005021001', 'jabatan' => 'PFR Ahli Muda/PPNS'],
                ['name' => 'Rendy Tri Atmadja', 'role' => 'Anggota', 'nip' => '199305312024211001', 'jabatan' => 'PFR Ahli Pertama']
            ]
        ]
    ]
];

$checkStmt = $pdo->prepare("SELECT id FROM monitoring_reports WHERE report_code = ?");
$updateStmt = $pdo->prepare("
    UPDATE monitoring_reports SET
        category_id = 1,
        title = :title,
        user_id = 5,
        target_name = :target_name,
        frequency = :frequency,
        location = :location,
        latitude = :latitude,
        longitude = :longitude,
        date_monitored = :date_monitored,
        status = :status,
        technical_data = :technical_data,
        updated_at = datetime('now')
    WHERE id = :id
");

$insertStmt = $pdo->prepare("
    INSERT INTO monitoring_reports (
        report_code, category_id, title, user_id, target_name, frequency,
        location, latitude, longitude, date_monitored, status, verified_by,
        verified_at, verification_notes, technical_data, created_at, updated_at
    ) VALUES (
        :report_code, 1, :title, 5, :target_name, :frequency,
        :location, :latitude, :longitude, :date_monitored, :status, :verified_by,
        :verified_at, :verification_notes, :technical_data, datetime('now'), datetime('now')
    )
");

foreach ($sfrReports as $rep) {
    $checkStmt->execute([$rep['report_code']]);
    $existingId = $checkStmt->fetchColumn();
    $techJson = json_encode($rep['tech_data'], JSON_UNESCAPED_UNICODE);

    if ($existingId) {
        $updateStmt->execute([
            ':title' => $rep['title'],
            ':target_name' => $rep['target_name'],
            ':frequency' => $rep['frequency'],
            ':location' => $rep['location'],
            ':latitude' => $rep['latitude'],
            ':longitude' => $rep['longitude'],
            ':date_monitored' => $rep['date_monitored'],
            ':status' => $rep['status'],
            ':technical_data' => $techJson,
            ':id' => $existingId
        ]);
        echo "Updated report: {$rep['report_code']} (ID: {$existingId})\n";
    } else {
        $verifiedBy = ($rep['status'] === 'verified') ? 1 : null;
        $verifiedAt = ($rep['status'] === 'verified') ? ($rep['date_monitored'] . ' 14:00:00') : null;
        $vNotes = ($rep['status'] === 'verified') ? 'Data hasil monitoring spektrum frekuensi radio telah diverifikasi dan disetujui sesuai parameter teknis.' : null;

        $insertStmt->execute([
            ':report_code' => $rep['report_code'],
            ':title' => $rep['title'],
            ':target_name' => $rep['target_name'],
            ':frequency' => $rep['frequency'],
            ':location' => $rep['location'],
            ':latitude' => $rep['latitude'],
            ':longitude' => $rep['longitude'],
            ':date_monitored' => $rep['date_monitored'],
            ':status' => $rep['status'],
            ':verified_by' => $verifiedBy,
            ':verified_at' => $verifiedAt,
            ':verification_notes' => $vNotes,
            ':technical_data' => $techJson
        ]);
        $newId = $pdo->lastInsertId();
        echo "Inserted report: {$rep['report_code']} (ID: {$newId})\n";
    }
}

echo "=== SEEDING COMPLETED SUCCESSFULLY ===\n";

