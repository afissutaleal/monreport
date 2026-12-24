<?php
// includes/pk_views/pk_data_official.php
// Data Master Resmi Tabel PK.1 - PK.8 & Perhitungan Real-time Bulanan

// Meta navigasi & subtitle untuk ke-8 indikator PK
$pkNavMeta = [
    'PK.1' => [
        'num' => 1,
        'short_nav' => '1. Monitoring SFR',
        'sub_nav' => 'Kab/Kota & Sanksi',
        'icon' => 'radar',
        'cat_name' => 'Spektrum Frekuensi Radio',
        'badge_color' => 'primary'
    ],
    'PK.2' => [
        'num' => 2,
        'short_nav' => '2. Pemeriksaan Stasiun',
        'sub_nav' => 'Sampling & Sanksi',
        'icon' => 'settings_input_antenna',
        'cat_name' => 'Stasiun Radio & Penyiaran',
        'badge_color' => 'info'
    ],
    'PK.3' => [
        'num' => 3,
        'short_nav' => '3. Gangguan SFR',
        'sub_nav' => 'Trouble Ticket SFR',
        'icon' => 'warning_amber',
        'cat_name' => 'Penanganan Interferensi',
        'badge_color' => 'danger'
    ],
    'PK.4' => [
        'num' => 4,
        'short_nav' => '4. Monitoring APT',
        'sub_nav' => 'Pengawasan Pasar & SMART',
        'icon' => 'devices_other',
        'cat_name' => 'Alat & Perangkat Telko',
        'badge_color' => 'warning'
    ],
    'PK.5' => [
        'num' => 5,
        'short_nav' => '5. Tertib APT',
        'sub_nav' => 'Standar Teknis & Sanksi',
        'icon' => 'gavel',
        'cat_name' => 'Kepatuhan & Penertiban',
        'badge_color' => 'dark'
    ],
    'PK.6' => [
        'num' => 6,
        'short_nav' => '6. SLA SMFR',
        'sub_nav' => 'Sensor Tetap/Bergerak',
        'icon' => 'cell_tower',
        'cat_name' => 'Stasiun Monitor Frekuensi',
        'badge_color' => 'success'
    ],
    'PK.7' => [
        'num' => 7,
        'short_nav' => '7. Sanksi Denda',
        'sub_nav' => 'Optimalisasi PNBP & SPP',
        'icon' => 'payments',
        'cat_name' => 'Denda Administratif',
        'badge_color' => 'secondary'
    ],
    'PK.8' => [
        'num' => 8,
        'short_nav' => '8. QOS',
        'sub_nav' => 'Drive Test & PMT Seluler',
        'icon' => 'speed',
        'cat_name' => 'Kualitas Layanan Telekomunikasi',
        'badge_color' => 'info'
    ],
];

// ============================================================
// DATA KHUSUS RESMI PK.2: PEMERIKSAAN STASIUN RADIO TAHUN 2026
// Sumber: Rekapitulasi Bulanan Capaian PK Pemeriksaan Stasiun Radio Balmon Samarinda
// Total Target: 2.383 Stasiun (FM: 50, TV: 18, Remote: 2053, Shelter: 262)
// Realisasi s.d. September 2026: 2.188 Stasiun (91.82%)
// ============================================================
$pk2OfficialTable = [
    1 => [
        'month_name' => 'Januari',
        'fm_target' => 50, 'fm_capaian' => 0, 'fm_pct' => 0.00,
        'tv_target' => 18, 'tv_capaian' => 0, 'tv_pct' => 0.00,
        'remote_target' => 2053, 'remote_capaian' => 0, 'remote_pct' => 0.00,
        'shelter_target' => 262, 'shelter_capaian' => 0, 'shelter_pct' => 0.00,
        'total_capaian' => 0,
        'pk_pct' => 0.00,
        'status' => 'pending'
    ],
    2 => [
        'month_name' => 'Februari',
        'fm_target' => 50, 'fm_capaian' => 19, 'fm_pct' => 38.00,
        'tv_target' => 18, 'tv_capaian' => 2, 'tv_pct' => 11.11,
        'remote_target' => 2053, 'remote_capaian' => 0, 'remote_pct' => 0.00,
        'shelter_target' => 262, 'shelter_capaian' => 0, 'shelter_pct' => 0.00,
        'total_capaian' => 21,
        'pk_pct' => 0.88,
        'status' => 'achieved'
    ],
    3 => [
        'month_name' => 'Maret',
        'fm_target' => 50, 'fm_capaian' => 23, 'fm_pct' => 46.00,
        'tv_target' => 18, 'tv_capaian' => 4, 'tv_pct' => 22.22,
        'remote_target' => 2053, 'remote_capaian' => 0, 'remote_pct' => 0.00,
        'shelter_target' => 262, 'shelter_capaian' => 0, 'shelter_pct' => 0.00,
        'total_capaian' => 27,
        'pk_pct' => 1.13,
        'status' => 'achieved'
    ],
    4 => [
        'month_name' => 'April',
        'fm_target' => 50, 'fm_capaian' => 32, 'fm_pct' => 64.00,
        'tv_target' => 18, 'tv_capaian' => 10, 'tv_pct' => 55.56,
        'remote_target' => 2053, 'remote_capaian' => 377, 'remote_pct' => 18.37,
        'shelter_target' => 262, 'shelter_capaian' => 180, 'shelter_pct' => 68.65,
        'total_capaian' => 599,
        'pk_pct' => 25.14,
        'status' => 'achieved'
    ],
    5 => [
        'month_name' => 'Mei',
        'fm_target' => 50, 'fm_capaian' => 42, 'fm_pct' => 84.00,
        'tv_target' => 18, 'tv_capaian' => 10, 'tv_pct' => 55.56,
        'remote_target' => 2053, 'remote_capaian' => 470, 'remote_pct' => 22.90,
        'shelter_target' => 262, 'shelter_capaian' => 180, 'shelter_pct' => 68.65,
        'total_capaian' => 702,
        'pk_pct' => 29.46,
        'status' => 'achieved'
    ],
    6 => [
        'month_name' => 'Juni',
        'fm_target' => 50, 'fm_capaian' => 50, 'fm_pct' => 100.00,
        'tv_target' => 18, 'tv_capaian' => 12, 'tv_pct' => 66.67,
        'remote_target' => 2053, 'remote_capaian' => 1087, 'remote_pct' => 52.95,
        'shelter_target' => 262, 'shelter_capaian' => 262, 'shelter_pct' => 100.00,
        'total_capaian' => 1411,
        'pk_pct' => 59.21,
        'status' => 'achieved'
    ],
    7 => [
        'month_name' => 'Juli',
        'fm_target' => 50, 'fm_capaian' => 50, 'fm_pct' => 100.00,
        'tv_target' => 18, 'tv_capaian' => 17, 'tv_pct' => 94.44,
        'remote_target' => 2053, 'remote_capaian' => 1415, 'remote_pct' => 68.93,
        'shelter_target' => 262, 'shelter_capaian' => 262, 'shelter_pct' => 100.00,
        'total_capaian' => 1744,
        'pk_pct' => 73.19,
        'status' => 'achieved'
    ],
    8 => [
        'month_name' => 'Agustus',
        'fm_target' => 50, 'fm_capaian' => 50, 'fm_pct' => 100.00,
        'tv_target' => 18, 'tv_capaian' => 17, 'tv_pct' => 94.44,
        'remote_target' => 2053, 'remote_capaian' => 1415, 'remote_pct' => 68.93,
        'shelter_target' => 262, 'shelter_capaian' => 330, 'shelter_pct' => 125.86,
        'total_capaian' => 1812,
        'pk_pct' => 76.04,
        'status' => 'achieved'
    ],
    9 => [
        'month_name' => 'September',
        'fm_target' => 50, 'fm_capaian' => 50, 'fm_pct' => 100.00,
        'tv_target' => 18, 'tv_capaian' => 17, 'tv_pct' => 94.44,
        'remote_target' => 2053, 'remote_capaian' => 1791, 'remote_pct' => 87.25,
        'shelter_target' => 262, 'shelter_capaian' => 330, 'shelter_pct' => 125.86,
        'total_capaian' => 2188,
        'pk_pct' => 91.82,
        'status' => 'achieved'
    ],
    10 => [
        'month_name' => 'Oktober',
        'fm_target' => 50, 'fm_capaian' => 0, 'fm_pct' => 0.00,
        'tv_target' => 18, 'tv_capaian' => 0, 'tv_pct' => 0.00,
        'remote_target' => 2053, 'remote_capaian' => 0, 'remote_pct' => 0.00,
        'shelter_target' => 262, 'shelter_capaian' => 0, 'shelter_pct' => 0.00,
        'total_capaian' => 0,
        'pk_pct' => 0.00,
        'status' => 'in_progress'
    ],
    11 => [
        'month_name' => 'November',
        'fm_target' => 50, 'fm_capaian' => 0, 'fm_pct' => 0.00,
        'tv_target' => 18, 'tv_capaian' => 0, 'tv_pct' => 0.00,
        'remote_target' => 2053, 'remote_capaian' => 0, 'remote_pct' => 0.00,
        'shelter_target' => 262, 'shelter_capaian' => 0, 'shelter_pct' => 0.00,
        'total_capaian' => 0,
        'pk_pct' => 0.00,
        'status' => 'pending'
    ],
    12 => [
        'month_name' => 'Desember',
        'fm_target' => 50, 'fm_capaian' => 0, 'fm_pct' => 0.00,
        'tv_target' => 18, 'tv_capaian' => 0, 'tv_pct' => 0.00,
        'remote_target' => 2053, 'remote_capaian' => 0, 'remote_pct' => 0.00,
        'shelter_target' => 262, 'shelter_capaian' => 0, 'shelter_pct' => 0.00,
        'total_capaian' => 0,
        'pk_pct' => 0.00,
        'status' => 'pending'
    ],
];

// Auto-sync PK.2 dengan data resmi Balmon Samarinda 2026 jika belum tersinkronisasi
if ($selectedCode === 'PK.2' && $selectedYear === 2026) {
    try {
        $pdo->prepare("
            UPDATE perjanjian_kinerja SET 
                title = 'Pemeriksaan Stasiun', 
                realization = 91.82, 
                formula = '(Total Capaian Pemeriksaan Stasiun (FM + TV + Remote Site + Open Shelter) / Total Target 2.383) x 100%', 
                notes = 'Total Target: 2.383 Stasiun. Realisasi s.d. September: 2.188 Stasiun (91.82%). Komponen: FM 50/50 (100%), TV 17/18 (94.44%), Remote Site 1.791/2.053 (87.25%), Open Shelter 330/262 (125.86%).' 
            WHERE code = 'PK.2' AND year = ?
        ")->execute([$selectedYear]);
        $activePk['realization'] = 91.82;
        $activePk['title'] = 'Pemeriksaan Stasiun';

        $checkMonth = $pdo->prepare("SELECT cumulative_pct FROM pk_monthly_rekap WHERE pk_code = 'PK.2' AND year = ? AND month_num = 9");
        $checkMonth->execute([$selectedYear]);
        $currPct = (float)$checkMonth->fetchColumn();
        if ($currPct != 91.82) {
            $stmtUpdM = $pdo->prepare("UPDATE pk_monthly_rekap SET target_val = ?, realization_val = ?, cumulative_pct = ?, activity_title = ?, activity_detail = ?, status = ? WHERE pk_code = 'PK.2' AND year = ? AND month_num = ?");
            foreach ($pk2OfficialTable as $mNum => $rRow) {
                $targetVal = '2.383 Stn';
                $realVal = $rRow['total_capaian'] > 0 ? number_format($rRow['total_capaian'], 0, ',', '.') . ' Stasiun' : '0 Stasiun';
                $actTitle = $rRow['total_capaian'] > 0 ? "Pemeriksaan {$rRow['total_capaian']} Stasiun" : "Persiapan Pemeriksaan Stasiun";
                $actDetail = "FM: {$rRow['fm_capaian']}/{$rRow['fm_target']} ({$rRow['fm_pct']}%), TV: {$rRow['tv_capaian']}/{$rRow['tv_target']} ({$rRow['tv_pct']}%), Remote: {$rRow['remote_capaian']}/{$rRow['remote_target']} ({$rRow['remote_pct']}%), Shelter: {$rRow['shelter_capaian']}/{$rRow['shelter_target']} ({$rRow['shelter_pct']}%)";
                $stmtUpdM->execute([$targetVal, $realVal, $rRow['pk_pct'], $actTitle, $actDetail, $rRow['status'], $selectedYear, $mNum]);
            }
        }
    } catch (\Exception $e) {}
}

// ============================================================
// DATA RESMI PK.4: PENGAWASAN ALAT & PERANGKAT TELEKOMUNIKASI (APT) 2026
// Sumber: Laporan Capaian PK Pengawasan Alat dan/atau Perangkat Telekomunikasi
// Balai Monitor Spektrum Frekuensi Radio dan Infrastruktur Digital Kelas I Samarinda
// Periode: Bulan September 2026 (Cutoff Data per Tanggal 01 Oktober 2026)
// Ditandatangani oleh Kepala Balai Monitor Edi Mulyono tanggal 05 Oktober 2026
// ============================================================
$pk4OfficialReport = [
    'title' => 'Capaian Perjanjian Kinerja (PK) Pengawasan Alat dan/atau Perangkat Telekomunikasi',
    'upt_name' => 'Balai Monitor SFR dan Infrastruktur Digital Kelas I Samarinda',
    'period' => 'Bulan September 2026 (Cutoff Data per Tanggal 01 Oktober 2026)',
    'report_date' => '05 Oktober 2026',
    'signer' => 'Edi Mulyono',
    'signer_role' => 'Kepala Balai Monitor SFR & ID Kelas I Samarinda',
    'legal_basis' => 'Nota Dinas Direktur Pengendalian Infrastruktur Digital No: 224/DJID.6/PR.04.01/02/2026 tanggal 03 Februari 2026',
    'target_regions' => 8,
    'realized_regions' => 8,
    'target_units' => 300,
    'realized_units' => 1052,
    'certified_units' => 1052,
    'violation_units' => 0,
    'achievement_pct' => 100.00,
    'formula_text' => '((1.052 Perangkat bersertifikat + 0 Pelanggaran Perangkat) / 300 Perangkat termonitor) x 100% = 100%'
];

// Tabel 1. Jumlah Alat dan/atau Perangkat Telekomunikasi Termonitor (Hal. 5 Dokumen Resmi)
$pk4Table1Official = [
    1 => ['wilayah' => 'Kutai Barat', 'termonitor' => 158, 'bersertifikasi' => 158, 'tidak_bersertifikasi' => 0, 'spt' => '14 & 107', 'pct' => 100.0],
    2 => ['wilayah' => 'Kabupaten Kutai Kartanegara', 'termonitor' => 370, 'bersertifikasi' => 370, 'tidak_bersertifikasi' => 0, 'spt' => '12 & 107', 'pct' => 100.0],
    3 => ['wilayah' => 'Kota Bontang', 'termonitor' => 35, 'bersertifikasi' => 35, 'tidak_bersertifikasi' => 0, 'spt' => '22', 'pct' => 100.0],
    4 => ['wilayah' => 'Kabupaten Paser', 'termonitor' => 1, 'bersertifikasi' => 1, 'tidak_bersertifikasi' => 0, 'spt' => '27', 'pct' => 100.0],
    5 => ['wilayah' => 'Kabupaten Kutai Timur', 'termonitor' => 251, 'bersertifikasi' => 251, 'tidak_bersertifikasi' => 0, 'spt' => '71, 89, 109', 'pct' => 100.0],
    6 => ['wilayah' => 'Kota Samarinda', 'termonitor' => 35, 'bersertifikasi' => 35, 'tidak_bersertifikasi' => 0, 'spt' => '72, 95, 97', 'pct' => 100.0],
    7 => ['wilayah' => 'Kabupaten Berau', 'termonitor' => 183, 'bersertifikasi' => 183, 'tidak_bersertifikasi' => 0, 'spt' => '86, 93, 109', 'pct' => 100.0],
    8 => ['wilayah' => 'Kabupaten Penajam Paser Utara', 'termonitor' => 19, 'bersertifikasi' => 19, 'tidak_bersertifikasi' => 0, 'spt' => '141', 'pct' => 100.0],
];

// 16 Jenis Perangkat Resmi yang Dimonitor (dengan 3 Prioritas Utama sesuai Hal. 4 Dokumen)
$pk4PriorityDevices = [
    1 => ['name' => 'Mobile Transceiver / Radio Rig', 'target' => 20, 'realisasi' => 12, 'compliant' => 12, 'violation' => 0, 'category' => 'Prioritas Utama', 'icon' => 'directions_car', 'is_priority' => true],
    2 => ['name' => 'Handy Talkie (HT)', 'target' => 35, 'realisasi' => 38, 'compliant' => 38, 'violation' => 0, 'category' => 'Prioritas Utama', 'icon' => 'phone_in_talk', 'is_priority' => true],
    3 => ['name' => 'Wireless Access Point (Wifi Extender/Repeater)', 'target' => 40, 'realisasi' => 75, 'compliant' => 75, 'violation' => 0, 'category' => 'Prioritas Utama', 'icon' => 'wifi', 'is_priority' => true],
    4 => ['name' => 'Microwave Link (IDU/ODU)', 'target' => 100, 'realisasi' => 738, 'compliant' => 738, 'violation' => 0, 'category' => 'Transmisi & BTS', 'icon' => 'settings_input_antenna', 'is_priority' => false],
    5 => ['name' => 'Perangkat Low Power (TWS, Mic, Speaker, Smartwatch)', 'target' => 35, 'realisasi' => 132, 'compliant' => 132, 'violation' => 0, 'category' => 'Aksesoris & IoT', 'icon' => 'headphones', 'is_priority' => false],
    6 => ['name' => 'Pemancar FM & TV Digital', 'target' => 10, 'realisasi' => 8, 'compliant' => 8, 'violation' => 0, 'category' => 'Penyiaran', 'icon' => 'podcasts', 'is_priority' => false],
    7 => ['name' => 'Set Top Box (STB)', 'target' => 15, 'realisasi' => 3, 'compliant' => 3, 'violation' => 0, 'category' => 'Penyiaran', 'icon' => 'tv', 'is_priority' => false],
    8 => ['name' => 'HF All Band Transceiver', 'target' => 5, 'realisasi' => 0, 'compliant' => 0, 'violation' => 0, 'category' => 'Radio HF', 'icon' => 'radio', 'is_priority' => false],
    9 => ['name' => 'Radio POC (Push-to-Talk Over Cellular)', 'target' => 10, 'realisasi' => 0, 'compliant' => 0, 'violation' => 0, 'category' => 'Komrad', 'icon' => 'cell_wifi', 'is_priority' => false],
    10 => ['name' => 'GPS Tracker', 'target' => 10, 'realisasi' => 0, 'compliant' => 0, 'violation' => 0, 'category' => 'Navigasi', 'icon' => 'location_on', 'is_priority' => false],
    11 => ['name' => 'Repeater GSM / Penguat Sinyal Seluler', 'target' => 5, 'realisasi' => 0, 'compliant' => 0, 'violation' => 0, 'category' => 'Seluler', 'icon' => 'signal_cellular_alt', 'is_priority' => false],
    12 => ['name' => 'Simbox / Modempool', 'target' => 5, 'realisasi' => 0, 'compliant' => 0, 'violation' => 0, 'category' => 'Telekomunikasi', 'icon' => 'sim_card', 'is_priority' => false],
    13 => ['name' => 'Optical Line Terminal (OLT) & ONT', 'target' => 5, 'realisasi' => 0, 'compliant' => 0, 'violation' => 0, 'category' => 'Fiber Optic', 'icon' => 'router', 'is_priority' => false],
    14 => ['name' => 'Fake BTS / IMSI Catcher', 'target' => 2, 'realisasi' => 0, 'compliant' => 0, 'violation' => 0, 'category' => 'Pengawasan Khusus', 'icon' => 'cell_tower', 'is_priority' => false],
    15 => ['name' => 'Jammer', 'target' => 2, 'realisasi' => 0, 'compliant' => 0, 'violation' => 0, 'category' => 'Pengawasan Khusus', 'icon' => 'do_not_disturb_on', 'is_priority' => false],
    16 => ['name' => 'Alat Perangkat Telekomunikasi Rakitan', 'target' => 2, 'realisasi' => 0, 'compliant' => 0, 'violation' => 0, 'category' => 'Rakitan', 'icon' => 'build', 'is_priority' => false]
];

// Sebaran 8 Kabupaten/Kota Sesuai Tabel 1 Laporan Resmi
$pk4KaltimRegions = [
    'Kutai Barat' => ['target_lokasi' => 5, 'realisasi_lokasi' => 5, 'unit_target' => 45, 'unit_realisasi' => 158, 'status' => 'Selesai', 'bap' => 'SPT 14 & 107/BALMON.64/2026'],
    'Kabupaten Kutai Kartanegara' => ['target_lokasi' => 6, 'realisasi_lokasi' => 6, 'unit_target' => 60, 'unit_realisasi' => 370, 'status' => 'Selesai', 'bap' => 'SPT 12 & 107/BALMON.64/2026'],
    'Kota Bontang' => ['target_lokasi' => 3, 'realisasi_lokasi' => 3, 'unit_target' => 30, 'unit_realisasi' => 35, 'status' => 'Selesai', 'bap' => 'SPT 22/BALMON.64/KP.01.06/02/2026'],
    'Kabupaten Paser' => ['target_lokasi' => 2, 'realisasi_lokasi' => 2, 'unit_target' => 15, 'unit_realisasi' => 1, 'status' => 'Selesai', 'bap' => 'SPT 27/BALMON.64/KP.01.06/03/2026'],
    'Kabupaten Kutai Timur' => ['target_lokasi' => 5, 'realisasi_lokasi' => 5, 'unit_target' => 50, 'unit_realisasi' => 251, 'status' => 'Selesai', 'bap' => 'SPT 71, 89, 109/BALMON.64/2026'],
    'Kota Samarinda' => ['target_lokasi' => 4, 'realisasi_lokasi' => 4, 'unit_target' => 40, 'unit_realisasi' => 35, 'status' => 'Selesai', 'bap' => 'SPT 72, 95, 97/BALMON.64/2026'],
    'Kabupaten Berau' => ['target_lokasi' => 4, 'realisasi_lokasi' => 4, 'unit_target' => 40, 'unit_realisasi' => 183, 'status' => 'Selesai', 'bap' => 'SPT 86, 93, 109/BALMON.64/2026'],
    'Kabupaten Penajam Paser Utara' => ['target_lokasi' => 3, 'realisasi_lokasi' => 3, 'unit_target' => 20, 'unit_realisasi' => 19, 'status' => 'Selesai', 'bap' => 'SPT 141/BALMON.64/KP.01.06/09/2026']
];

// Rincian Pelaksanaan 8 Paket Penugasan SPT (Sesuai Lampiran Detail 1.052 Perangkat Termonitor)
$pk4SptDetails = [
    [
        'spt' => '14/BALMON.64/KP.01.06/02/2026',
        'dates' => '10-02-2026 s.d. 14-02-2026',
        'month' => 'Februari 2026',
        'kab_kota' => 'Kab. Kutai Barat',
        'targets' => 'MAIRIN CENTRAL & Putra Family Computer (Barong Tongkok, Simpang Raya)',
        'category' => 'Seller (Ritel Komputer & Elektronik)',
        'devices_count' => 22,
        'devices_sample' => 'Xiaomi LED TV, Asus Laptop, TP-Link Tapo C200, Logitech Transceiver, Robot KM3000, Modem Brovi, Acer Laptop, Asus Laptop, TP-Link WR840N, CPE210, Robot RB120, Ezviz H8c, Tapo P100, Archer AX12, EAP110, RE305',
        'compliance' => '100% Bersertifikasi (0 Pelanggaran)',
        'smart_status' => 'Terinput SMART'
    ],
    [
        'spt' => '12/BALMON.64/KP.01.06/02/2026',
        'dates' => '10-02-2026 s.d. 14-02-2026',
        'month' => 'Februari 2026',
        'kab_kota' => 'Kab. Kutai Kartanegara',
        'targets' => 'Erafone Tenggarong, Anton cell 3, UD DUO HATI COMPUTER (Tenggarong)',
        'category' => 'Seller (Gerai Ponsel & Aksesoris)',
        'devices_count' => 27,
        'devices_sample' => 'Redmi Smartwatch, Samsung Bluetooth Headset, Robot Encobuds, Robot RB220, TP-Link Switch, Robot Quite E1, HP Printer, Targus Mouse, Philips TAA1708, Oppo ETEK1, TP-Link WN722N, Archer C54, CPE220, JBL TUNE520BT, JBL Flip 6',
        'compliance' => '100% Bersertifikasi (0 Pelanggaran)',
        'smart_status' => 'Terinput SMART'
    ],
    [
        'spt' => '22/BALMON.64/KP.01.06/02/2026',
        'dates' => '24-02-2026 s.d. 28-02-2026',
        'month' => 'Februari 2026',
        'kab_kota' => 'Kota Bontang',
        'targets' => 'Maxam Computer & Erafone Citimall Bontang (Bontang Selatan & Utara)',
        'category' => 'Seller (Pusat Komputer & Mall Ritel)',
        'devices_count' => 35,
        'devices_sample' => 'Lenovo IdeaPad, TP-Link WR840N, SF1008D, WN722N, RE305, WA854RE, Robot M370, Miniso LW-13, MR100, Dynabook T120, WN727N, HP Mouse, Archer T2U, Logitech MR0087, Vivan Life 110, Garmin A04162, DJI Mini 3 Pro, JBL GO4D',
        'compliance' => '100% Bersertifikasi (0 Pelanggaran)',
        'smart_status' => 'Terinput SMART'
    ],
    [
        'spt' => '27/BALMON.64/KP.01.06/03/2026',
        'dates' => '10-03-2026 s.d. 14-03-2026',
        'month' => 'Maret 2026',
        'kab_kota' => 'Kab. Paser',
        'targets' => 'Mitra Kita Kandilo Plaza (Tanah Grogot)',
        'category' => 'Seller (Pusat Perbelanjaan)',
        'devices_count' => 1,
        'devices_sample' => 'Handy Talky (HT) Baofeng UV-82 (No Sertifikat: 71323/SDPPI/2020)',
        'compliance' => '100% Bersertifikasi (0 Pelanggaran)',
        'smart_status' => 'Terinput SMART'
    ],
    [
        'spt' => '71 & 72/BALMON.64/KP.01.06/04/2026',
        'dates' => '04-05-2026 s.d. 07-05-2026',
        'month' => 'Mei 2026',
        'kab_kota' => 'Kota Samarinda & Kab. Kutai Timur',
        'targets' => 'PT. Best Camp Prima Data, PT. Lintas Maya Multimedia, PT. Patria Lintas Jaya, PT. Perdana Teknologi Persada',
        'category' => 'User (Penyelenggara Jaringan & ISP)',
        'devices_count' => 7,
        'devices_sample' => 'Ubiquiti AF-5XHD (x3), MikroTik NetBox 5, Mikrotik BaseBox 5, Mikrotik NetMetal 5, Mikrotik NetMetal ac²',
        'compliance' => '100% Bersertifikasi (0 Pelanggaran)',
        'smart_status' => 'Terinput SMART'
    ],
    [
        'spt' => '86, 89, 93, 95, 97/BALMON.64/KP.01.06/06/2026',
        'dates' => '08-06-2026 s.d. 02-07-2026',
        'month' => 'Juni 2026',
        'kab_kota' => 'Kab. Berau, Kota Samarinda, Kab. Kutai Timur',
        'targets' => 'Counter Free Cell, HALUP CELL, Robinson com, Sarana Komunikasi, Java Komputer, Radio Siaran (7 Stasiun), Stasiun TV Digital (GTV, Trans7, SCM), PT Hamparan Anugrah Abadi, PT Pamapersada',
        'category' => 'Seller & User (Ritel, Radio Siaran FM, TV Digital, Tambang)',
        'devices_count' => 66,
        'devices_sample' => 'Ponsel Infinix/Redmi/Vivo/Oppo/Samsung, Alinco DR-CS10 Rig, Icom IC-V3500 Rig, Motorola XiR M3688 Rig, HT WLN, HT Alinco, HT Motorola, Pemancar FM Falcon, RVR TEX 30, TV Transmitter SYES Slim5, Rohde & Schwarz THU9evo',
        'compliance' => '100% Bersertifikasi (0 Pelanggaran)',
        'smart_status' => 'Terinput SMART'
    ],
    [
        'spt' => '107/BALMON.64/KP.01.06/07/2026',
        'dates' => '27-07-2026 s.d. 30-07-2026',
        'month' => 'Juli 2026',
        'kab_kota' => 'Kab. Kutai Kartanegara (343 Unit) & Kab. Kutai Barat (136 Unit)',
        'targets' => 'Site BTS & Hop Microwave Operator Seluler: PT. Telekomunikasi Indonesia, PT. Telekomunikasi Selular, PT. Indosat Tbk, PT. XL Smart Telecom Sejahtera',
        'category' => 'User (Infrastruktur Transmisi Seluler BTS)',
        'devices_count' => 479,
        'devices_sample' => 'NEC iPasolink VR4, NEC iPasolink VR10, NEC iPasolink 400 (7/8/15/23 GHz), NEC iPasolink 1000, NEC iPasolink 200, ZTE ZXMW NR8120, SIAE Microelettronica AGS Series',
        'compliance' => '100% Bersertifikasi (0 Pelanggaran)',
        'smart_status' => 'Terinput SMART'
    ],
    [
        'spt' => '109/BALMON.64/KP.01.06/07/2026',
        'dates' => '03-08-2026 s.d. 06-08-2026',
        'month' => 'Agustus 2026',
        'kab_kota' => 'Kab. Kutai Timur (241 Unit) & Kab. Berau (155 Unit)',
        'targets' => 'Site BTS & Hop Microwave Operator Seluler: PT. Telekomunikasi Indonesia, PT. Telekomunikasi Selular, PT. Indosat Tbk, PT. XL Smart Telecom Sejahtera',
        'category' => 'User (Infrastruktur Transmisi Seluler BTS)',
        'devices_count' => 396,
        'devices_sample' => 'NEC iPasolink VR4, NEC iPasolink VR10, NEC iPasolink 400 (7/8/15/23 GHz), NEC iPasolink 1000, ZTE ZXMW HRUT3D, ZTE ZXMW NR8250, Ceragon IP-20 LH, SIAE AGS Series',
        'compliance' => '100% Bersertifikasi (0 Pelanggaran)',
        'smart_status' => 'Terinput SMART'
    ],
    [
        'spt' => '141/BALMON.64/KP.01.06/09/2026',
        'dates' => '27-09-2026 s.d. 01-10-2026',
        'month' => 'September 2026',
        'kab_kota' => 'Kab. Penajam Paser Utara (Kawasan IKN)',
        'targets' => 'Toko Aulia Elektronik & Anita Cell (Giri Mukti, Petung - Penajam)',
        'category' => 'Seller (Toko Elektronik & Aksesoris)',
        'devices_count' => 19,
        'devices_sample' => 'Mic Wireless dat DM-1800, vivo V2538, Redmi 2510DRA23E, realme RMX5388, Huawei B320-923 LTE CPE, Vivan VS16, Robot M330, Tecno KN3, Infinix X6840, Tecno T1002, Robot Enco Buds 2, Redmi Pad, STB Matrix Burger DVB-T2, STB K-Vision KV3000, Ezviz H1c, STB Matrix Apple DVB-T2, Ugreen WS207 TWS, realme RMX5366, Oppo CPH2895',
        'compliance' => '100% Bersertifikasi (0 Pelanggaran)',
        'smart_status' => 'Terinput SMART'
    ]
];

// ============================================================
// DATA RESMI PK.6: TERJAGANYA OPERASIONAL & FUNGSI SMFR (SLA SMFR) 2026
// Sumber: Laporan Capaian Kinerja Perangkat SMFR Periode Januari s.d. Mei 2026
// Balai Monitor Spektrum Frekuensi Radio dan Infrastruktur Digital Kelas I Samarinda
// Ditandatangani oleh Kepala Balai Monitor Warko & Plh. Widhy Baskoro
// ============================================================
$pk6OfficialTable = [
    1 => [
        'month_name' => 'Januari',
        'nd_number' => '60/BALMON.64/SP.03.01/02/2026',
        'nd_date' => '02 Feb 2026',
        'signer' => 'Warko (Kepala Balmon)',
        'target_pct' => 85.00,
        'vuhf_tetap_pct' => 80.00,
        'bpp_transp_pct' => 100.00,
        'berau_transp_pct' => 100.00,
        'kutim_transp_pct' => 75.00,
        'avg_tetap_transp' => 88.75,
        'mobile_df_pct' => 100.00,
        'sla_gabungan' => 94.38,
        'quality_pct' => 100.00,
        'status' => 'achieved',
        'okupansi_count' => 4,
        'okupansi_dates' => '07, 14, 21, 28 Jan 2026',
        'spt_usage' => '14 Hari Transportable (SPT 02, 07, 08) & 4 Hari Portable Samarinda (SPT 07)'
    ],
    2 => [
        'month_name' => 'Februari',
        'nd_number' => '127/BALMON.64/SP.03.01/03/2026',
        'nd_date' => '03 Mar 2026',
        'signer' => 'Warko (Kepala Balmon)',
        'target_pct' => 86.00,
        'vuhf_tetap_pct' => 80.00,
        'bpp_transp_pct' => 100.00,
        'berau_transp_pct' => 100.00,
        'kutim_transp_pct' => 100.00,
        'avg_tetap_transp' => 95.00,
        'mobile_df_pct' => 90.00,
        'sla_gabungan' => 92.50,
        'quality_pct' => 100.00,
        'status' => 'achieved',
        'okupansi_count' => 6,
        'okupansi_dates' => '02, 03, 11, 19, 23, 24 Feb 2026',
        'spt_usage' => '10 Hari Transportable, 5 Hari Kukar (SPT 12, 13), 5 Hari Kubar (SPT 14, 15), 5 Hari Bontang (SPT 22, 23)'
    ],
    3 => [
        'month_name' => 'Maret',
        'nd_number' => '178/BALMON.64/SP.03.01/04/2026',
        'nd_date' => '01 Apr 2026',
        'signer' => 'Warko (Kepala Balmon)',
        'target_pct' => 86.00,
        'vuhf_tetap_pct' => 80.00,
        'bpp_transp_pct' => 100.00,
        'berau_transp_pct' => 100.00,
        'kutim_transp_pct' => 100.00,
        'avg_tetap_transp' => 95.00,
        'mobile_df_pct' => 90.00,
        'sla_gabungan' => 92.50,
        'quality_pct' => 100.00,
        'status' => 'achieved',
        'okupansi_count' => 4,
        'okupansi_dates' => '03, 09, 21, 25 Mar 2026',
        'spt_usage' => '10 Hari Transportable (SPT 25, 26, 32), 5 Hari Paser (SPT 27, 28), Posko Ramadan/Idul Fitri Bpp & Smd (SPT 31, 34, 37, 39, 40, 41, 42, 43)'
    ],
    4 => [
        'month_name' => 'April',
        'nd_number' => '246/BALMON.64/SP.03.01/05/2026',
        'nd_date' => '04 Mei 2026',
        'signer' => 'Warko (Kepala Balmon)',
        'target_pct' => 86.00,
        'vuhf_tetap_pct' => 80.00,
        'bpp_transp_pct' => 100.00,
        'berau_transp_pct' => 100.00,
        'kutim_transp_pct' => 100.00,
        'avg_tetap_transp' => 95.00,
        'mobile_df_pct' => 90.00,
        'sla_gabungan' => 92.50,
        'quality_pct' => 100.00,
        'status' => 'achieved',
        'okupansi_count' => 4,
        'okupansi_dates' => '01, 06, 13, 20 Apr 2026',
        'spt_usage' => '13 Hari Transportable (SPT 49, 53, 61, 69), 5 Hari Paser Ggn Kideco (SPT 46), 3 Hari Smd QoS (SPT 53), 4 Hari Kukar QoS (SPT 57), 4 Hari Bpp FM (SPT 59), 4 Hari Kutim Okupansi (SPT 60)'
    ],
    5 => [
        'month_name' => 'Mei',
        'nd_number' => '313/BALMON.64/SP.03.01/06/2026',
        'nd_date' => '03 Jun 2026',
        'signer' => 'Widhy Baskoro (Plh. Kepala Balmon)',
        'target_pct' => 86.00,
        'vuhf_tetap_pct' => 80.00,
        'bpp_transp_pct' => 100.00,
        'berau_transp_pct' => 75.00,
        'kutim_transp_pct' => 100.00,
        'avg_tetap_transp' => 88.75,
        'mobile_df_pct' => 90.00,
        'sla_gabungan' => 89.38,
        'quality_pct' => 100.00,
        'status' => 'achieved',
        'okupansi_count' => 4,
        'okupansi_dates' => '05, 11, 18, 25 Mei 2026',
        'spt_usage' => '11 Hari Transportable (SPT 73, 75, 80, 82), 4 Hari Kutim Penertiban I (SPT 71), 4 Hari Smd Penertiban I (SPT 72), 3 Hari Smd 15 Pita (SPT 75)'
    ],
    6 => ['month_name' => 'Juni', 'nd_number' => '-', 'nd_date' => '-', 'signer' => '-', 'target_pct' => 86.00, 'vuhf_tetap_pct' => 0, 'bpp_transp_pct' => 0, 'berau_transp_pct' => 0, 'kutim_transp_pct' => 0, 'avg_tetap_transp' => 0, 'mobile_df_pct' => 0, 'sla_gabungan' => 0, 'quality_pct' => 0, 'status' => 'pending', 'okupansi_count' => 0, 'okupansi_dates' => '-', 'spt_usage' => '-'],
    7 => ['month_name' => 'Juli', 'nd_number' => '-', 'nd_date' => '-', 'signer' => '-', 'target_pct' => 86.00, 'vuhf_tetap_pct' => 0, 'bpp_transp_pct' => 0, 'berau_transp_pct' => 0, 'kutim_transp_pct' => 0, 'avg_tetap_transp' => 0, 'mobile_df_pct' => 0, 'sla_gabungan' => 0, 'quality_pct' => 0, 'status' => 'pending', 'okupansi_count' => 0, 'okupansi_dates' => '-', 'spt_usage' => '-'],
    8 => ['month_name' => 'Agustus', 'nd_number' => '-', 'nd_date' => '-', 'signer' => '-', 'target_pct' => 86.00, 'vuhf_tetap_pct' => 0, 'bpp_transp_pct' => 0, 'berau_transp_pct' => 0, 'kutim_transp_pct' => 0, 'avg_tetap_transp' => 0, 'mobile_df_pct' => 0, 'sla_gabungan' => 0, 'quality_pct' => 0, 'status' => 'pending', 'okupansi_count' => 0, 'okupansi_dates' => '-', 'spt_usage' => '-'],
    9 => ['month_name' => 'September', 'nd_number' => '-', 'nd_date' => '-', 'signer' => '-', 'target_pct' => 86.00, 'vuhf_tetap_pct' => 0, 'bpp_transp_pct' => 0, 'berau_transp_pct' => 0, 'kutim_transp_pct' => 0, 'avg_tetap_transp' => 0, 'mobile_df_pct' => 0, 'sla_gabungan' => 0, 'quality_pct' => 0, 'status' => 'pending', 'okupansi_count' => 0, 'okupansi_dates' => '-', 'spt_usage' => '-'],
    10 => ['month_name' => 'Oktober', 'nd_number' => '-', 'nd_date' => '-', 'signer' => '-', 'target_pct' => 86.00, 'vuhf_tetap_pct' => 0, 'bpp_transp_pct' => 0, 'berau_transp_pct' => 0, 'kutim_transp_pct' => 0, 'avg_tetap_transp' => 0, 'mobile_df_pct' => 0, 'sla_gabungan' => 0, 'quality_pct' => 0, 'status' => 'in_progress', 'okupansi_count' => 0, 'okupansi_dates' => '-', 'spt_usage' => '-'],
    11 => ['month_name' => 'November', 'nd_number' => '-', 'nd_date' => '-', 'signer' => '-', 'target_pct' => 86.00, 'vuhf_tetap_pct' => 0, 'bpp_transp_pct' => 0, 'berau_transp_pct' => 0, 'kutim_transp_pct' => 0, 'avg_tetap_transp' => 0, 'mobile_df_pct' => 0, 'sla_gabungan' => 0, 'quality_pct' => 0, 'status' => 'pending', 'okupansi_count' => 0, 'okupansi_dates' => '-', 'spt_usage' => '-'],
    12 => ['month_name' => 'Desember', 'nd_number' => '-', 'nd_date' => '-', 'signer' => '-', 'target_pct' => 86.00, 'vuhf_tetap_pct' => 0, 'bpp_transp_pct' => 0, 'berau_transp_pct' => 0, 'kutim_transp_pct' => 0, 'avg_tetap_transp' => 0, 'mobile_df_pct' => 0, 'sla_gabungan' => 0, 'quality_pct' => 0, 'status' => 'pending', 'okupansi_count' => 0, 'okupansi_dates' => '-', 'spt_usage' => '-']
];

// Pemanfaatan Perangkat SMFR Berdasarkan Surat Perintah Tugas (SPT) Resmi
$pk6SptUtilization = [
    [
        'spt' => '02/BALMON.64/KP.01.06/01/2026',
        'dates' => '05 & 12 Jan 2026',
        'period' => 'Januari 2026',
        'station' => 'Stasiun Tetap HF & Transportable',
        'location' => 'Pulau Atas & Site CCU Samarinda, Berau, Kutim, Balikpapan',
        'equipment' => 'EM.100 R&S, LS Telcom CCU, FMU 306 Berau/Kutim/Bpp',
        'activity' => 'Monitoring Rutin HF/VHF, 15 Pita Frekuensi Bergerak, Monitoring Rutin HF',
        'duration' => '14 Hari',
        'output' => 'Laporan monitoring rutin harian, 15 pita frekuensi, dan monitoring HF Januari 2026'
    ],
    [
        'spt' => '07/BALMON.64/KP.01.06/01/2026',
        'dates' => '20 s.d. 23 Jan 2026',
        'period' => 'Januari 2026',
        'station' => 'Stasiun Portable',
        'location' => 'Kota Samarinda',
        'equipment' => 'Rohde & Schwarz PR200, HE400, Lenovo ThinkPad 14s Yoga',
        'activity' => 'Monitoring 15 Pita Frekuensi / Transportable',
        'duration' => '4 Hari',
        'output' => 'Laporan monitoring 15 pita frekuensi di Kota Samarinda'
    ],
    [
        'spt' => '12/BALMON.64/KP.01.06/02/2026',
        'dates' => '10 s.d. 14 Feb 2026',
        'period' => 'Februari 2026',
        'station' => 'Stasiun Portable',
        'location' => 'Kabupaten Kutai Kartanegara',
        'equipment' => 'R&S DDF007, Garmin GPSMAP 65S',
        'activity' => 'Pemantauan Spektrum Frekuensi Radio & Pengawasan APT',
        'duration' => '5 Hari',
        'output' => 'Laporan hasil pemantauan SFR dan APT di Kab. Kutai Kartanegara'
    ],
    [
        'spt' => '14/BALMON.64/KP.01.06/02/2026',
        'dates' => '10 s.d. 14 Feb 2026',
        'period' => 'Februari 2026',
        'station' => 'Stasiun Portable',
        'location' => 'Kabupaten Kutai Barat',
        'equipment' => 'R&S PR200, HE400, Lenovo ThinkPad 14s Yoga',
        'activity' => 'Pemantauan Spektrum Frekuensi Radio & Pengawasan APT',
        'duration' => '5 Hari',
        'output' => 'Laporan hasil pemantauan SFR dan APT di Kab. Kutai Barat'
    ],
    [
        'spt' => '22/BALMON.64/KP.01.06/02/2026',
        'dates' => '23 s.d. 28 Feb 2026',
        'period' => 'Februari 2026',
        'station' => 'Stasiun Portable & Mobile',
        'location' => 'Kota Bontang',
        'equipment' => 'MUMF Hilux, R&S PR200, GPSMAP 65S, Samsung Tab S9+',
        'activity' => 'Pemantauan Spektrum, Pengawasan APT & Pengukuran Radio FM',
        'duration' => '5 Hari',
        'output' => 'Laporan pemantauan SFR, APT dan pengukuran siaran FM Kota Bontang'
    ],
    [
        'spt' => '27/BALMON.64/KP.01.06/03/2026',
        'dates' => '10 s.d. 14 Mar 2026',
        'period' => 'Maret 2026',
        'station' => 'Stasiun Portable',
        'location' => 'Kabupaten Paser',
        'equipment' => 'R&S PR200, HE400, Garmin GPSMAP 65S',
        'activity' => 'Pemantauan Spektrum Frekuensi Radio & Pengawasan Perangkat Telekomunikasi',
        'duration' => '5 Hari',
        'output' => 'Laporan pemantauan SFR dan APT di Kab. Paser'
    ],
    [
        'spt' => '31/BALMON.64/KP.01.06/02/2026',
        'dates' => '15 s.d. 17 Mar 2026',
        'period' => 'Maret 2026',
        'station' => 'Stasiun Portable',
        'location' => 'Kota Balikpapan',
        'equipment' => 'R&S DDF007, Lenovo ThinkPad',
        'activity' => 'Monitoring Frekuensi & Kualitas Layanan Posko Ramadan & Idul Fitri',
        'duration' => '3 Hari',
        'output' => 'Laporan monitoring SFR dan QoS posko Ramadan/Idul Fitri Balikpapan'
    ],
    [
        'spt' => '46/BALMON.64/KP.01.06/04/2026',
        'dates' => '07 s.d. 11 Apr 2026',
        'period' => 'April 2026',
        'station' => 'Stasiun Portable & DF',
        'location' => 'Kabupaten Paser (PT. Kideco Jaya Agung)',
        'equipment' => 'R&S PR100, PR200, Anritsu MS2090A, HE300, HE400UWB, GPSMAP 65S',
        'activity' => 'Penanganan Gangguan Frekuensi Radio atas Pengaduan PT. Kideco Jaya Agung',
        'duration' => '5 Hari',
        'output' => 'Laporan kegiatan & BAP Penanganan Gangguan T-67 & T-68 PT Kideco'
    ],
    [
        'spt' => '57/BALMON.64/KP.01.06/04/2026',
        'dates' => '20 s.d. 23 Apr 2026',
        'period' => 'April 2026',
        'station' => 'Stasiun Portable QoS',
        'location' => 'Kabupaten Kutai Kartanegara',
        'equipment' => 'Hp Kualitas Layanan 3 Unit, Alat Ukur PMT',
        'activity' => 'Pengukuran Kualitas Layanan Infrastruktur Digital (QoS)',
        'duration' => '4 Hari',
        'output' => 'Laporan pengukuran kualitas layanan infrastruktur digital di Kab. Kukar'
    ],
    [
        'spt' => '71/BALMON.64/KP.01.06/04/2026',
        'dates' => '05 s.d. 08 Mei 2026',
        'period' => 'Mei 2026',
        'station' => 'Stasiun Portable',
        'location' => 'Kabupaten Kutai Timur',
        'equipment' => 'R&S PR200, HE400, Lenovo ThinkPad, Epson WF100',
        'activity' => 'Operasi Penertiban Terpadu Serentak Nasional Tahap I SFR & Standar Perangkat',
        'duration' => '4 Hari',
        'output' => 'Laporan hasil operasi Penertiban Terpadu Tahap I Kutai Timur'
    ],
    [
        'spt' => '72/BALMON.64/KP.01.06/04/2026',
        'dates' => '05 s.d. 08 Mei 2026',
        'period' => 'Mei 2026',
        'station' => 'Stasiun Portable',
        'location' => 'Kota Samarinda',
        'equipment' => 'Garmin GPSMAP 65S, SPA TIPE 1 Keysight N9951B',
        'activity' => 'Operasi Penertiban Terpadu Serentak Nasional Tahap I SFR & Standar Perangkat',
        'duration' => '4 Hari',
        'output' => 'Laporan hasil operasi Penertiban Terpadu Tahap I Kota Samarinda'
    ]
];

// Ringkasan Kondisi Inventaris BMN SMFR (148 Unit Perangkat)
$pk6InventoryStats = [
    'total_bmn' => 148,
    'total_baik' => 142,
    'total_rusak' => 6,
    'persentase_baik' => 95.95,
    'kategori' => [
        'Perangkat Utama SMFR' => ['total' => 28, 'baik' => 22, 'rusak' => 6, 'pct' => 78.57],
        'Perangkat Pendukung SMFR' => ['total' => 97, 'baik' => 97, 'rusak' => 0, 'pct' => 100.0],
        'Alat Komunikasi Operasional' => ['total' => 23, 'baik' => 23, 'rusak' => 0, 'pct' => 100.0]
    ],
    'stasiun' => [
        'Stasiun Tetap VUHF Samarinda' => ['lokasi' => 'Jl. Sultan Sulaiman Samarinda', 'total' => 16, 'baik' => 14, 'rusak' => 2, 'catatan' => 'R&S DDF 255 & Antena UHF Rusak (ND 141/2025)'],
        'Stasiun Fixed HF Pulau Atas' => ['lokasi' => 'Pulau Atas, Samarinda', 'total' => 14, 'baik' => 11, 'rusak' => 3, 'catatan' => 'Receiver TCI Scorpio, DF Array, Server Rusak (BA 112/2023)'],
        'Stasiun Transportable Balikpapan' => ['lokasi' => 'Site Balikpapan', 'total' => 5, 'baik' => 5, 'rusak' => 0, 'catatan' => 'Operasional Prima (SLA 100%)'],
        'Stasiun Transportable Berau' => ['lokasi' => 'Site Berau', 'total' => 5, 'baik' => 4, 'rusak' => 1, 'catatan' => 'All Band Receiver FMU 306 Rusak per 25 Mei 2026 (ND 292/2026)'],
        'Stasiun Transportable Kutai Timur' => ['lokasi' => 'Site Sangatta, Kutim', 'total' => 5, 'baik' => 5, 'rusak' => 0, 'catatan' => 'Operasional Prima (SLA 100%)'],
        'Stasiun Transportable Kutai Barat' => ['lokasi' => 'Site Sendawar, Kubar', 'total' => 5, 'baik' => 5, 'rusak' => 0, 'catatan' => 'Operasional Prima'],
        'Stasiun CCU Samarinda' => ['lokasi' => 'Kantor Balmon Samarinda', 'total' => 4, 'baik' => 4, 'rusak' => 0, 'catatan' => 'Central Control Unit Berfungsi Normal'],
        'Stasiun Bergerak Mobil Mon DF' => ['lokasi' => 'Toyota Hilux KT 1344 MZ', 'total' => 19, 'baik' => 18, 'rusak' => 1, 'catatan' => 'R&S ESMD DF Front Panel Rusak per Feb 2026 (SLA 90%)'],
        'Peralatan Portable & Pengukuran' => ['lokasi' => 'Laboratorium & Gudang Balmon', 'total' => 75, 'baik' => 75, 'rusak' => 0, 'catatan' => 'PR100, PR200, Anritsu MS2090A, Keysight, Handheld Antena Baik']
    ]
];

// Auto-sync PK.6 dengan data resmi Balmon Samarinda 2026 jika belum tersinkronisasi
if ($selectedCode === 'PK.6' && $selectedYear === 2026) {
    try {
        $pdo->prepare("
            UPDATE perjanjian_kinerja SET 
                realization = 92.25, 
                target_annual = 86, 
                notes = 'Realisasi rata-rata s.d. Mei 2026: 92.25% (Target: 86%, Kualitas: 100%). Januari: 94.38%, Februari: 92.50%, Maret: 92.50%, April: 92.50%, Mei: 89.38%. Terjaganya operasional 3 Stasiun Transportable, 1 Stasiun Bergerak DF, dan Stasiun Tetap VUHF Samarinda.' 
            WHERE code = 'PK.6' AND year = ?
        ")->execute([$selectedYear]);
        $activePk['realization'] = 92.25;
        $activePk['target_annual'] = 86;
    } catch (\Exception $e) {}
}

// Auto-sync PK.3 dengan data resmi Balmon Samarinda 2026 jika belum tersinkronisasi
if ($selectedCode === 'PK.3' && $selectedYear === 2026) {
    try {
        $pdo->prepare("
            UPDATE perjanjian_kinerja SET 
                realization = 100.0, 
                target_annual = 100, 
                notes = 'Realisasi TA 2026: 100.0% (Target: 100%). Total 2 kasus pengaduan resmi (PT. Kideco Jaya Agung di Kab. Paser pada April 2026 dan PT. Multi Harapan Utama di Kab. Kukar pada Agustus 2026), keduanya tertangani dan terselesaikan tuntas 100% (Clean - Bebas Gangguan) dengan penerbitan BAP dan penghentian sumber gangguan. Bulan lainnya nihil/tidak ada kegiatan penanganan gangguan.' 
            WHERE code = 'PK.3' AND year = ?
        ")->execute([$selectedYear]);
        $activePk['realization'] = 100.0;
        $activePk['target_annual'] = 100;
    } catch (\Exception $e) {}
}

// ============================================================
// DATA KHUSUS RESMI PK.3: PENANGANAN GANGGUAN FREKUENSI RADIO TAHUN 2026
// Sumber: Laporan Penanganan Gangguan, BAP & SPT Balai Monitor Kelas I Samarinda
// Berdasarkan Trouble Ticket SFR (laporgangguansfr.postel.go.id) & SOP Ditjen SDPPI
// Total Kasus: 2 Kasus Aduan Resmi (100% Selesai Tuntas - Bebas Gangguan)
// ============================================================
$pk3OfficialCases = [
    [
        'id' => 1,
        'case_no' => '01/GANGGUAN/2026',
        'month_num' => 4,
        'month_name' => 'April',
        'pelapor' => 'PT. Kideco Jaya Agung',
        'complaint_number' => '145/180/C/III/2026-01',
        'complaint_date' => '13 Maret 2026',
        'spt_number' => '46/BALMON.64/KP.01.06/04/2026',
        'spt_date' => '14 April 2026',
        'execution_dates' => '07 s.d. 11 April 2026 (5 Hari)',
        'location' => 'Kabupaten Paser',
        'sub_location' => 'Kec. Batu Sopang, Site SIMS, Desa Songka',
        'frequency' => '173.675 MHz & 173.250 MHz',
        'affected_service' => 'Radio Komunikasi Tambang Land Mobile (Private)',
        'isr_numbers' => '03037474-000SU/2620252030 (173.675 MHz) & 03037508-000SU/2620252030 (173.250 MHz)',
        'source_identified' => 'Intermodulasi frekuensi 173.625 MHz & 173.675 MHz serta external noise induksi Gardu Induk PLN Batu Sopang pada 173.250 MHz',
        'action_taken' => 'Pelacakan sinyal (DF) di 13 titik ukur di area konsesi tambang, pengukuran rasio proteksi & level noise floor dengan R&S PR100 & Anritsu MS2090A. Diterbitkan BAP Pemeriksaan & Penanganan Gangguan dengan rekomendasi modifikasi kanal ISR & filter.',
        'resolution_status' => 'Terselesaikan Tuntas (Clean - Bebas Gangguan)',
        'resolution_badge' => 'Clean 100%',
        'bap_number' => 'T-67/BALMON.64/SP.03.05/04/2026 & T-68/BALMON.64/SP.03.03/04/2026',
        'bap_date' => '11 April 2026',
        'teguran_number' => '-',
        'team_leader' => 'Sri Sukisno, ST (NIP: 19831107 200502 1 001)',
        'team_members' => 'Rifani Tria Agustin, A.md.T, Rendy Tri Atmadja, ST',
        'equipment_used' => 'R&S PR100, Anritsu MS2090A, R&S HE300, HE400UWB, Laptop R&S Argus, GPS Garmin GPSMAP-65S',
        'disposition' => 'Disposisi Kepala Balai: Tindaklanjuti dan diselesaikan, input laporan secara online, file sebagai lampiran pertanggungjawaban periodik.',
        'sla_compliance' => '< 24 Jam (SOP Penerbitan SPT & Penanganan Cepat)',
        'badge_color' => 'success'
    ],
    [
        'id' => 2,
        'case_no' => '02/GANGGUAN/2026',
        'month_num' => 8,
        'month_name' => 'Agustus',
        'pelapor' => 'PT. Multi Harapan Utama (MHU)',
        'complaint_number' => '0458/OL/MHU-KTT/VII/2026',
        'complaint_date' => '27 Juli 2026',
        'spt_number' => '113/BALMON.64/KP.01.06/08/2026',
        'spt_date' => '04 Agustus 2026',
        'execution_dates' => '10 s.d. 13 Agustus 2026 (4 Hari)',
        'location' => 'Kabupaten Kutai Kartanegara',
        'sub_location' => 'Kec. Loa Kulu, Desa Loa Duri, Desa Bakungan',
        'frequency' => 'Tx 159.250 MHz / Rx 154.250 MHz',
        'affected_service' => 'Radio Repeater Komunikasi Tambang MHU (Land Mobile)',
        'isr_numbers' => '03112651-000SU/2620262031 (Repeater Stasiun)',
        'source_identified' => 'Kebocoran Booster Penyelenggara Siaran TV Kabel (Surya Kabel TV Digital & TV Kabel Haji Amir) pada Channel S08 (154.250 MHz)',
        'action_taken' => 'Pelacakan sumber interferensi menggunakan Mobil Monitoring & DF Toyota Hilux (R&S ESMD & PR100). Ditemukan radiasi liar kebocoran amplifier booster TV kabel di Loa Janan & Loa Kulu. Diterbitkan Surat Teguran T-444/BALMON.64/SP.03.03/08/2026 dan penghentian pancaran hingga frekuensi Rx 154.250 MHz & Tx 159.250 MHz clear 100%.',
        'resolution_status' => 'Terselesaikan Tuntas (Clean - Bebas Gangguan)',
        'resolution_badge' => 'Clean 100%',
        'bap_number' => 'T-228/BALMON.64/SP.03.03/08/2026 & T-229/BALMON.64/SP.03.03/08/2026',
        'bap_date' => '13 Agustus 2026',
        'teguran_number' => 'T-444/BALMON.64/SP.03.03/08/2026 (05 Ags 2026)',
        'team_leader' => 'Andreo Yustiantoro Anjaya, ST (NIP: 19770506 200803 1 001)',
        'team_members' => 'Warko, S.Kom, M.Si, Sri Sukisno, ST, Tantowi Pahala Hamonangan S, S.Kom',
        'equipment_used' => 'Mobil Monitoring & DF Toyota Hilux, R&S PR100, R&S ESMD DF Mode (20 MHz - 3 GHz), HE300, HE600, Laptop Argus, Garmin GPSMAP-65S',
        'disposition' => 'Disposisi Kepala Balai: Dilakukan pemantauan dan koordinasi lebih lanjut ke pihak terganggu terkait hasil penanganan gangguan. Laporan disimpan dan diarsipkan sebagai pertanggungjawaban perjalanan dinas.',
        'sla_compliance' => '< 24 Jam (SOP Penerbitan SPT & Penanganan Cepat)',
        'badge_color' => 'success'
    ]
];

$pk3OfficialTable = [
    1 => ['month_name' => 'Januari', 'kegiatan' => 'Tidak Ada Kegiatan Penanganan Gangguan', 'ket' => 'Tidak ada laporan pengaduan gangguan spektrum frekuensi radio yang masuk pada bulan Januari 2026 (Kondisi spektrum kondusif)', 'target_val' => '-', 'realization_val' => '-', 'cum_pct' => 100.0, 'status' => 'achieved', 'doc_number' => '-', 'doc_date' => 'Jan 2026', 'has_case' => false, 'case_id' => 0],
    2 => ['month_name' => 'Februari', 'kegiatan' => 'Tidak Ada Kegiatan Penanganan Gangguan', 'ket' => 'Tidak ada laporan pengaduan gangguan spektrum frekuensi radio yang masuk pada bulan Februari 2026 (Kondisi spektrum kondusif)', 'target_val' => '-', 'realization_val' => '-', 'cum_pct' => 100.0, 'status' => 'achieved', 'doc_number' => '-', 'doc_date' => 'Feb 2026', 'has_case' => false, 'case_id' => 0],
    3 => ['month_name' => 'Maret', 'kegiatan' => 'Tidak Ada Kegiatan Penanganan Gangguan', 'ket' => 'Tidak ada laporan pengaduan gangguan spektrum frekuensi radio yang masuk pada bulan Maret 2026 (Kondisi spektrum kondusif)', 'target_val' => '-', 'realization_val' => '-', 'cum_pct' => 100.0, 'status' => 'achieved', 'doc_number' => '-', 'doc_date' => 'Mar 2026', 'has_case' => false, 'case_id' => 0],
    4 => ['month_name' => 'April', 'kegiatan' => 'Penanganan Gangguan Frekuensi Radio PT. Kideco Jaya Agung', 'ket' => 'Kab. Paser • Aduan radio komunikasi tambang (173.675 & 173.250 MHz): pelacakan DF 13 titik ukur, eliminasi intermodulasi & noise PLN Batu Sopang (BAP T-67 & T-68)', 'target_val' => '1 Aduan', 'realization_val' => '1 Selesai', 'cum_pct' => 100.0, 'status' => 'achieved', 'doc_number' => 'T-67/BALMON.64/SP.03.05/04/2026', 'doc_date' => '14 Apr 2026', 'has_case' => true, 'case_id' => 1],
    5 => ['month_name' => 'Mei', 'kegiatan' => 'Tidak Ada Kegiatan Penanganan Gangguan', 'ket' => 'Tidak ada laporan pengaduan gangguan spektrum frekuensi radio yang masuk pada bulan Mei 2026 (Kondisi spektrum kondusif)', 'target_val' => '-', 'realization_val' => '-', 'cum_pct' => 100.0, 'status' => 'achieved', 'doc_number' => '-', 'doc_date' => 'Mei 2026', 'has_case' => false, 'case_id' => 0],
    6 => ['month_name' => 'Juni', 'kegiatan' => 'Tidak Ada Kegiatan Penanganan Gangguan', 'ket' => 'Tidak ada laporan pengaduan gangguan spektrum frekuensi radio yang masuk pada bulan Juni 2026 (Kondisi spektrum kondusif)', 'target_val' => '-', 'realization_val' => '-', 'cum_pct' => 100.0, 'status' => 'achieved', 'doc_number' => '-', 'doc_date' => 'Jun 2026', 'has_case' => false, 'case_id' => 0],
    7 => ['month_name' => 'Juli', 'kegiatan' => 'Tidak Ada Kegiatan Penanganan Gangguan', 'ket' => 'Tidak ada laporan pengaduan gangguan spektrum frekuensi radio yang masuk pada bulan Juli 2026 (Kondisi spektrum kondusif)', 'target_val' => '-', 'realization_val' => '-', 'cum_pct' => 100.0, 'status' => 'achieved', 'doc_number' => '-', 'doc_date' => 'Jul 2026', 'has_case' => false, 'case_id' => 0],
    8 => ['month_name' => 'Agustus', 'kegiatan' => 'Penanganan Gangguan Frekuensi Radio PT. Multi Harapan Utama', 'ket' => 'Kab. Kutai Kartanegara • Aduan repeater radio tambang Tx 159.250 / Rx 154.250 MHz: DF Mobil Hilux ESMD, eliminasi kebocoran booster TV kabel Loa Janan (BAP T-228 & T-229)', 'target_val' => '1 Aduan', 'realization_val' => '1 Selesai', 'cum_pct' => 100.0, 'status' => 'achieved', 'doc_number' => 'T-228/BALMON.64/SP.03.03/08/2026', 'doc_date' => '13 Ags 2026', 'has_case' => true, 'case_id' => 2],
    9 => ['month_name' => 'September', 'kegiatan' => 'Tidak Ada Kegiatan Penanganan Gangguan', 'ket' => 'Tidak ada laporan pengaduan gangguan spektrum frekuensi radio yang masuk pada bulan September 2026 (Kondisi spektrum kondusif)', 'target_val' => '-', 'realization_val' => '-', 'cum_pct' => 100.0, 'status' => 'achieved', 'doc_number' => '-', 'doc_date' => 'Sep 2026', 'has_case' => false, 'case_id' => 0],
    10 => ['month_name' => 'Oktober', 'kegiatan' => 'Tidak Ada Kegiatan Penanganan Gangguan', 'ket' => 'Tidak ada laporan pengaduan gangguan spektrum frekuensi radio yang masuk pada bulan Oktober 2026 (Kondisi spektrum kondusif)', 'target_val' => '-', 'realization_val' => '-', 'cum_pct' => 100.0, 'status' => 'achieved', 'doc_number' => '-', 'doc_date' => 'Okt 2026', 'has_case' => false, 'case_id' => 0],
    11 => ['month_name' => 'November', 'kegiatan' => 'Tidak Ada Kegiatan Penanganan Gangguan', 'ket' => 'Siaga monitoring & respon cepat penanganan gangguan frekuensi radio 1x24 jam (dinas keselamatan) / 7x24 jam (non-keselamatan)', 'target_val' => '-', 'realization_val' => '-', 'cum_pct' => 100.0, 'status' => 'pending', 'doc_number' => 'SOP Respon Cepat', 'doc_date' => 'Nov 2026', 'has_case' => false, 'case_id' => 0],
    12 => ['month_name' => 'Desember', 'kegiatan' => 'Tidak Ada Kegiatan Penanganan Gangguan', 'ket' => 'Rekonsiliasi tahunan trouble ticket laporgangguansfr.postel.go.id dan evaluasi penanganan gangguan frekuensi radio TA 2026', 'target_val' => '-', 'realization_val' => '-', 'cum_pct' => 100.0, 'status' => 'pending', 'doc_number' => 'Laporan Tahunan', 'doc_date' => 'Des 2026', 'has_case' => false, 'case_id' => 0]
];

// ============================================================
// DATA KHUSUS RESMI PK.7: PENANGANAN SANKSI DENDA ADMINISTRATIF TAHUN 2026
// Sumber: Surat Tagihan Denda Administratif (Tagihan Bulan ke-1)
// Balai Monitor Spektrum Frekuensi Radio dan Infrastruktur Digital Kelas I Samarinda
// Berdasarkan PP No. 43/2023, PP No. 28/2025, dan Perdirjen SDPPI No. 3/2024
// Total Ketetapan Denda: Rp 201.258.400 (4 Surat Tagihan Denda Resmi)
// ============================================================
$pk7OfficialInvoices = [
    [
        'no' => 1,
        'spt_number' => '12 & 14/BALMON.64/KP.01.06/02/2026',
        'teguran_number' => 'T-82/BALMON.64/SP.03.03/02/2026',
        'teguran_date' => '09 Februari 2026',
        'ba_number' => 'T-13/BALMON.64/SP.03.03/02/2026 (BA Klarifikasi)',
        'ba_date' => '09 Februari 2026',
        'tagihan_number' => '2000361/BALMON.64/KU.03.02/02/2026',
        'tagihan_date' => '20 Februari 2026',
        'tagihan_bulan_ke' => 1,
        'badan_hukum' => 'PLN (PERSERO)',
        'client_id' => '00103494',
        'alamat' => 'JL. TRUNOJOYO BLOK M 1 NO.135',
        'nik_nib' => '- / 8120003820135',
        'npwp' => '-',
        'no_invoice' => '3003186',
        'no_aplikasi' => '-',
        'kode_billing' => '820260220370222',
        'tipe_pelanggaran' => 'Penggunaan Spektrum Frekuensi Radio tanpa Perizinan Berusaha dan/atau persetujuan dari Menteri (PP 28/2025)',
        'wilayah_cakupan' => 'Kutai Timur, Samarinda, Balikpapan, Kutai Kartanegara, Bontang',
        'jumlah_objek' => 17,
        'denda_pokok' => 135935800,
        'denda_keterlambatan' => 0,
        'total_denda' => 135935800,
        'terbilang' => 'Seratus Tiga Puluh Lima Juta Sembilan Ratus Tiga Puluh Lima Ribu Delapan Ratus Rupiah',
        'jatuh_tempo' => '19 Maret 2026',
        'penandatangan' => 'Warko (Kepala Balmon Kelas I Samarinda)',
        'status' => 'Tagihan Bulan Ke-1',
        'items' => [
            ['no' => 1, 'wilayah' => 'Kutai Timur', 'layanan' => 'Bergerak Darat (Private)', 'sub' => 'Radio Konvensional (Standard) - HT', 'unit' => 1, 'zona' => 3, 'tgl_operasi' => '01 September 2025', 'max_poin' => 7000, 'tarif_poin' => 100000, 'bobot' => '33%', 'indeks' => '0.0018', 'denda' => 415800],
            ['no' => 2, 'wilayah' => 'Kota Samarinda', 'layanan' => 'Bergerak Darat (Private)', 'sub' => 'Radio Konvensional (Standard) - RP', 'unit' => 1, 'zona' => 2, 'tgl_operasi' => '01 September 2025', 'max_poin' => 7000, 'tarif_poin' => 100000, 'bobot' => '33%', 'indeks' => '0.044', 'denda' => 10164000],
            ['no' => 3, 'wilayah' => 'Kota Balikpapan', 'layanan' => 'Bergerak Darat (Private)', 'sub' => 'Radio Konvensional (Standard) - RP', 'unit' => 1, 'zona' => 2, 'tgl_operasi' => '01 September 2025', 'max_poin' => 7000, 'tarif_poin' => 100000, 'bobot' => '33%', 'indeks' => '0.044', 'denda' => 10164000],
            ['no' => 4, 'wilayah' => 'Kota Balikpapan', 'layanan' => 'Bergerak Darat (Private)', 'sub' => 'Radio Konvensional (Standard) - RP', 'unit' => 1, 'zona' => 2, 'tgl_operasi' => '01 September 2025', 'max_poin' => 7000, 'tarif_poin' => 100000, 'bobot' => '33%', 'indeks' => '0.044', 'denda' => 10164000],
            ['no' => 5, 'wilayah' => 'Kutai Kartanegara', 'layanan' => 'Bergerak Darat (Private)', 'sub' => 'Radio Konvensional (Standard) - RP', 'unit' => 1, 'zona' => 3, 'tgl_operasi' => '01 September 2025', 'max_poin' => 7000, 'tarif_poin' => 100000, 'bobot' => '33%', 'indeks' => '0.033', 'denda' => 7623000],
            ['no' => 6, 'wilayah' => 'Kutai Kartanegara', 'layanan' => 'Bergerak Darat (Private)', 'sub' => 'Radio Konvensional (Standard) - RP', 'unit' => 1, 'zona' => 3, 'tgl_operasi' => '22 Oktober 2021', 'max_poin' => 7000, 'tarif_poin' => 100000, 'bobot' => '100%', 'indeks' => '0.033', 'denda' => 23100000],
            ['no' => 7, 'wilayah' => 'Kutai Kartanegara', 'layanan' => 'Bergerak Darat (Private)', 'sub' => 'Radio Konvensional (Standard) - BS', 'unit' => 1, 'zona' => 3, 'tgl_operasi' => '22 Oktober 2021', 'max_poin' => 7000, 'tarif_poin' => 100000, 'bobot' => '100%', 'indeks' => '0.022', 'denda' => 15400000],
            ['no' => 8, 'wilayah' => 'Kutai Kartanegara', 'layanan' => 'Bergerak Darat (Private)', 'sub' => 'Radio Konvensional (Standard) - BS', 'unit' => 1, 'zona' => 3, 'tgl_operasi' => '01 September 2025', 'max_poin' => 7000, 'tarif_poin' => 100000, 'bobot' => '33%', 'indeks' => '0.022', 'denda' => 5082000],
            ['no' => 9, 'wilayah' => 'Kota Samarinda', 'layanan' => 'Bergerak Darat (Private)', 'sub' => 'Radio Konvensional (Standard) - BS', 'unit' => 1, 'zona' => 2, 'tgl_operasi' => '01 September 2025', 'max_poin' => 7000, 'tarif_poin' => 100000, 'bobot' => '33%', 'indeks' => '0.029', 'denda' => 6699000],
            ['no' => 10, 'wilayah' => 'Kutai Kartanegara', 'layanan' => 'Bergerak Darat (Private)', 'sub' => 'Radio Konvensional (Standard) - BS', 'unit' => 1, 'zona' => 3, 'tgl_operasi' => '01 September 2025', 'max_poin' => 7000, 'tarif_poin' => 100000, 'bobot' => '33%', 'indeks' => '0.022', 'denda' => 5082000],
            ['no' => 11, 'wilayah' => 'Kota Samarinda', 'layanan' => 'Bergerak Darat (Private)', 'sub' => 'Radio Konvensional (Standard) - BS', 'unit' => 1, 'zona' => 2, 'tgl_operasi' => '01 September 2025', 'max_poin' => 7000, 'tarif_poin' => 100000, 'bobot' => '33%', 'indeks' => '0.029', 'denda' => 6699000],
            ['no' => 12, 'wilayah' => 'Kutai Kartanegara', 'layanan' => 'Bergerak Darat (Private)', 'sub' => 'Radio Konvensional (Standard) - BS', 'unit' => 1, 'zona' => 3, 'tgl_operasi' => '01 September 2025', 'max_poin' => 7000, 'tarif_poin' => 100000, 'bobot' => '33%', 'indeks' => '0.022', 'denda' => 5082000],
            ['no' => 13, 'wilayah' => 'Kota Balikpapan', 'layanan' => 'Bergerak Darat (Private)', 'sub' => 'Radio Konvensional (Standard) - BS', 'unit' => 1, 'zona' => 2, 'tgl_operasi' => '01 September 2025', 'max_poin' => 7000, 'tarif_poin' => 100000, 'bobot' => '33%', 'indeks' => '0.029', 'denda' => 6699000],
            ['no' => 14, 'wilayah' => 'Kota Balikpapan', 'layanan' => 'Bergerak Darat (Private)', 'sub' => 'Radio Konvensional (Standard) - BS', 'unit' => 1, 'zona' => 2, 'tgl_operasi' => '01 September 2025', 'max_poin' => 7000, 'tarif_poin' => 100000, 'bobot' => '33%', 'indeks' => '0.029', 'denda' => 6699000],
            ['no' => 15, 'wilayah' => 'Kota Balikpapan', 'layanan' => 'Bergerak Darat (Private)', 'sub' => 'Radio Konvensional (Standard) - BS', 'unit' => 1, 'zona' => 2, 'tgl_operasi' => '01 September 2025', 'max_poin' => 7000, 'tarif_poin' => 100000, 'bobot' => '33%', 'indeks' => '0.029', 'denda' => 6699000],
            ['no' => 16, 'wilayah' => 'Kota Bontang', 'layanan' => 'Bergerak Darat (Private)', 'sub' => 'Radio Konvensional (Standard) - BS', 'unit' => 1, 'zona' => 3, 'tgl_operasi' => '01 September 2025', 'max_poin' => 7000, 'tarif_poin' => 100000, 'bobot' => '33%', 'indeks' => '0.022', 'denda' => 5082000],
            ['no' => 17, 'wilayah' => 'Kutai Kartanegara', 'layanan' => 'Bergerak Darat (Private)', 'sub' => 'Radio Konvensional (Standard) - BS', 'unit' => 1, 'zona' => 3, 'tgl_operasi' => '01 September 2025', 'max_poin' => 7000, 'tarif_poin' => 100000, 'bobot' => '33%', 'indeks' => '0.022', 'denda' => 5082000],
        ]
    ],
    [
        'no' => 2,
        'spt_number' => '72/BALMON.64/KP.01.06/04/2026 (Operasi Penertiban Terpadu Samarinda)',
        'teguran_number' => 'T-254/BALMON.64/SP.03.03/05/2026',
        'teguran_date' => '05 Mei 2026',
        'ba_number' => 'T-100/BALMON.64/SP.03.03/05/2026 (BA Penghentian SFR)',
        'ba_date' => '05 Mei 2026',
        'tagihan_number' => '2003409/BALMON.64/KU.03.02/05/2026',
        'tagihan_date' => '13 Mei 2026',
        'tagihan_bulan_ke' => 1,
        'badan_hukum' => 'LINTASMAYA MULTI MEDIA, PT .',
        'client_id' => '00120014',
        'alamat' => 'JL. CENDANA GG. 4 NO. 24',
        'nik_nib' => '- / 8120009851800',
        'npwp' => '852693399722000',
        'no_invoice' => '-',
        'no_aplikasi' => '00740020526',
        'kode_billing' => '820260513325337',
        'tipe_pelanggaran' => 'Penggunaan Spektrum Frekuensi Radio tanpa Perizinan Berusaha dan/atau persetujuan dari Menteri (PP 28/2025)',
        'wilayah_cakupan' => 'Kota Samarinda',
        'jumlah_objek' => 1,
        'denda_pokok' => 20097000,
        'denda_keterlambatan' => 0,
        'total_denda' => 20097000,
        'terbilang' => 'Dua Puluh Juta Sembilan Puluh Tujuh Ribu Rupiah',
        'jatuh_tempo' => '12 Juni 2026',
        'penandatangan' => 'Warko (Kepala Balmon Kelas I Samarinda)',
        'status' => 'Tagihan Bulan Ke-1',
        'items' => [
            ['no' => 1, 'wilayah' => 'Kota Samarinda', 'layanan' => 'Dinas Tetap', 'sub' => 'Point To Point (Pp) 5700 MHz', 'unit' => 1, 'zona' => 2, 'tgl_operasi' => '05 Juli 2025', 'max_poin' => 7000, 'tarif_poin' => 100000, 'bobot' => '33%', 'indeks' => '0.087', 'denda' => 20097000]
        ]
    ],
    [
        'no' => 3,
        'spt_number' => '71/BALMON.64/KP.01.06/04/2026 (Operasi Penertiban Terpadu Kutim)',
        'teguran_number' => 'T-256/BALMON.64/SP.03.03/05/2026',
        'teguran_date' => '05 Mei 2026',
        'ba_number' => 'T-106/BALMON.64/SP.03.03/05/2026 (BA Penghentian SFR)',
        'ba_date' => '05 Mei 2026',
        'tagihan_number' => '2000397/BALMON.64/KU.03.02/05/2026',
        'tagihan_date' => '13 Mei 2026',
        'tagihan_bulan_ke' => 1,
        'badan_hukum' => 'PERDANA TEKNOLOGI PERSADA, PT .',
        'client_id' => '00122134',
        'alamat' => 'Jl. Soekarno Hatta Ruko 5 No. 5 RT. 26, Kel. Teluk Lingga, Kec. Sangatta Utara, Kab. Kutai Timur',
        'nik_nib' => '- / 9120006182763',
        'npwp' => '759075518724000',
        'no_invoice' => '-',
        'no_aplikasi' => '00750020526',
        'kode_billing' => '820260513325436',
        'tipe_pelanggaran' => 'Penggunaan Spektrum Frekuensi Radio tanpa Perizinan Berusaha dan/atau persetujuan dari Menteri (PP 28/2025)',
        'wilayah_cakupan' => 'Kabupaten Kutai Timur',
        'jumlah_objek' => 2,
        'denda_pokok' => 30030000,
        'denda_keterlambatan' => 0,
        'total_denda' => 30030000,
        'terbilang' => 'Tiga Puluh Juta Tiga Puluh Ribu Rupiah',
        'jatuh_tempo' => '12 Juni 2026',
        'penandatangan' => 'Warko (Kepala Balmon Kelas I Samarinda)',
        'status' => 'Tagihan Bulan Ke-1',
        'items' => [
            ['no' => 1, 'wilayah' => 'Kutai Timur', 'layanan' => 'Dinas Tetap', 'sub' => 'Point To Point (Pp) 5825 MHz - Mikrotik NetMetal ac2', 'unit' => 1, 'zona' => 3, 'tgl_operasi' => '01 Agustus 2025', 'max_poin' => 7000, 'tarif_poin' => 100000, 'bobot' => '33%', 'indeks' => '0.065', 'denda' => 15015000],
            ['no' => 2, 'wilayah' => 'Kutai Timur', 'layanan' => 'Dinas Tetap', 'sub' => 'Point To Point (Pp) 5700 MHz - Ubiquiti AF-5XHD', 'unit' => 1, 'zona' => 3, 'tgl_operasi' => '01 Agustus 2025', 'max_poin' => 7000, 'tarif_poin' => 100000, 'bobot' => '33%', 'indeks' => '0.065', 'denda' => 15015000]
        ]
    ],
    [
        'no' => 4,
        'spt_number' => '93 & 96/BALMON.64/KP.01.06/06/2026 (Operasi Penertiban Berau)',
        'teguran_number' => 'T-339/BALMON.64/SP.03.03/06/2026',
        'teguran_date' => '23 Juni 2026',
        'ba_number' => 'T-156/BALMON.64/SP.03.03/06/2026 (BA Penghentian SFR)',
        'ba_date' => '23 Juni 2026',
        'tagihan_number' => '2000417/BALMON.64/KU.03.02/07/2026',
        'tagihan_date' => '06 Juli 2026',
        'tagihan_bulan_ke' => 1,
        'badan_hukum' => 'PT. Hamparan Anugrah Abadi',
        'client_id' => '-',
        'alamat' => 'Jl. Pulau Manimbora No.88, Kel. Tanjung Redeb, Kec. Tanjung Redeb, Kab. Berau',
        'nik_nib' => '- / 9120300192116',
        'npwp' => '023937394727000',
        'no_invoice' => '-',
        'no_aplikasi' => '00030020726',
        'kode_billing' => '820260706982766',
        'tipe_pelanggaran' => 'Penggunaan Spektrum Frekuensi Radio tanpa Perizinan Berusaha dan/atau persetujuan dari Menteri (PP 28/2025)',
        'wilayah_cakupan' => 'Kabupaten Berau',
        'jumlah_objek' => 4,
        'denda_pokok' => 15195600,
        'denda_keterlambatan' => 0,
        'total_denda' => 15195600,
        'terbilang' => 'Lima Belas Juta Seratus Sembilan Puluh Lima Ribu Enam Ratus Rupiah',
        'jatuh_tempo' => '05 Agustus 2026',
        'penandatangan' => 'Warko (Kepala Balmon Kelas I Samarinda)',
        'status' => 'Tagihan Bulan Ke-1',
        'items' => [
            ['no' => 1, 'wilayah' => 'Kab. Berau', 'layanan' => 'Bergerak Darat (Private)', 'sub' => 'Radio Konvensional (Standard) Ht/Mobile Unit 167.750 MHz', 'unit' => 9, 'zona' => 4, 'tgl_operasi' => '30 Juli 2024', 'max_poin' => 7000, 'tarif_poin' => 100000, 'bobot' => '67%', 'indeks' => '0.0009', 'denda' => 3798900],
            ['no' => 2, 'wilayah' => 'Kab. Berau', 'layanan' => 'Bergerak Darat (Private)', 'sub' => 'Radio Konvensional (Standard) Ht/Mobile Unit 167.525 MHz', 'unit' => 9, 'zona' => 4, 'tgl_operasi' => '30 Juli 2024', 'max_poin' => 7000, 'tarif_poin' => 100000, 'bobot' => '67%', 'indeks' => '0.0009', 'denda' => 3798900],
            ['no' => 3, 'wilayah' => 'Kab. Berau', 'layanan' => 'Bergerak Darat (Private)', 'sub' => 'Radio Konvensional (Standard) Ht/Mobile Unit 151.725 MHz', 'unit' => 9, 'zona' => 4, 'tgl_operasi' => '30 Juli 2024', 'max_poin' => 7000, 'tarif_poin' => 100000, 'bobot' => '67%', 'indeks' => '0.0009', 'denda' => 3798900],
            ['no' => 4, 'wilayah' => 'Kab. Berau', 'layanan' => 'Bergerak Darat (Private)', 'sub' => 'Radio Konvensional (Standard) Ht/Mobile Unit 160.250 MHz', 'unit' => 9, 'zona' => 4, 'tgl_operasi' => '30 Juli 2024', 'max_poin' => 7000, 'tarif_poin' => 100000, 'bobot' => '67%', 'indeks' => '0.0009', 'denda' => 3798900],
        ]
    ]
];

$pk7OfficialTable = [
    1 => [
        'month_name' => 'Januari',
        'kegiatan' => 'Verifikasi Data Pelanggaran SFR & Penyiapan Berkas Administrasi Penindakan Hukum',
        'target_val' => 'Persiapan Berkas',
        'realization_val' => '1 Selesai',
        'cum_pct' => 60.0,
        'doc_number' => 'Internal / Rutin Balmon',
        'doc_date' => '31 Jan 2026',
        'status' => 'achieved',
        'nilai_denda' => 0,
        'ket' => 'Inventarisasi indikasi stasiun tanpa ISR dan penyiapan instrumen teguran'
    ],
    2 => [
        'month_name' => 'Februari',
        'kegiatan' => 'Penerbitan Surat Tagihan Denda I No. 2000361 kepada PLN (PERSERO) (17 Objek Pelanggaran)',
        'target_val' => '1 Surat Tagihan',
        'realization_val' => '1 Terbit (17 Stasiun)',
        'cum_pct' => 70.0,
        'doc_number' => '2000361/BALMON.64/KU.03.02/02/2026',
        'doc_date' => '20 Feb 2026',
        'status' => 'achieved',
        'nilai_denda' => 135935800,
        'ket' => 'Kode Billing: 820260220370222 • Nilai: Rp 135.935.800 • Jatuh tempo 19 Mar 2026'
    ],
    3 => [
        'month_name' => 'Maret',
        'kegiatan' => 'Monitoring Pembayaran SIMPONI & Evaluasi Jatuh Tempo Surat Tagihan PLN',
        'target_val' => 'Monitoring Bayar',
        'realization_val' => '1 SPP Dipantau',
        'cum_pct' => 72.5,
        'doc_number' => 'T-82 & T-13/BALMON.64/SP.03.03',
        'doc_date' => '19 Mar 2026',
        'status' => 'achieved',
        'nilai_denda' => 0,
        'ket' => 'Evaluasi status invoice 3003186 dan konfirmasi billing MPN G3'
    ],
    4 => [
        'month_name' => 'April',
        'kegiatan' => 'Rekonsiliasi Penerimaan PNBP Denda Triwulan I & Penyiapan Berkas Operasi Terpadu',
        'target_val' => 'Rekonsiliasi TW I',
        'realization_val' => '1 Selesai',
        'cum_pct' => 75.0,
        'doc_number' => 'Laporan Rekonsiliasi TW I',
        'doc_date' => '30 Apr 2026',
        'status' => 'achieved',
        'nilai_denda' => 0,
        'ket' => 'Pemberkasan hasil klarifikasi lapangan menjelang Operasi Penertiban Serentak'
    ],
    5 => [
        'month_name' => 'Mei',
        'kegiatan' => 'Penerbitan Surat Tagihan I No. 2003409 (PT Lintasmaya) & No. 2000397 (PT Perdana Tekno)',
        'target_val' => '2 Surat Tagihan',
        'realization_val' => '2 Terbit (3 Link)',
        'cum_pct' => 85.0,
        'doc_number' => '2003409 & 2000397/BALMON.64/05/2026',
        'doc_date' => '13 Mei 2026',
        'status' => 'achieved',
        'nilai_denda' => 50127000,
        'ket' => 'Lintasmaya Rp 20.097.000 (Billing 820260513325337) & Perdana Rp 30.030.000 (Billing 820260513325436)'
    ],
    6 => [
        'month_name' => 'Juni',
        'kegiatan' => 'Monitoring Pembayaran Tagihan Mei & Rekonsiliasi PNBP Sanksi Denda Semester I',
        'target_val' => 'Rekonsiliasi Sem I',
        'realization_val' => '1 Selesai',
        'cum_pct' => 85.0,
        'doc_number' => 'BA Penghentian T-100 & T-106',
        'doc_date' => '30 Jun 2026',
        'status' => 'achieved',
        'nilai_denda' => 0,
        'ket' => 'Pemantauan penghentian pemancar ilegal 5.7 & 5.8 GHz pasca jatuh tempo 12 Juni 2026'
    ],
    7 => [
        'month_name' => 'Juli',
        'kegiatan' => 'Penerbitan Surat Tagihan I No. 2000417 kepada PT Hamparan Anugrah Abadi (Berau)',
        'target_val' => '1 Surat Tagihan',
        'realization_val' => '1 Terbit (4 Freq)',
        'cum_pct' => 90.0,
        'doc_number' => '2000417/BALMON.64/KU.03.02/07/2026',
        'doc_date' => '06 Jul 2026',
        'status' => 'achieved',
        'nilai_denda' => 15195600,
        'ket' => 'Kode Billing: 820260706982766 • Nilai: Rp 15.195.600 • 36 Unit HT VHF • Jatuh tempo 05 Ags 2026'
    ],
    8 => [
        'month_name' => 'Agustus',
        'kegiatan' => 'Monitoring Jatuh Tempo Tagihan Berau & Pembinaan Wajib Bayar Pengajuan Izin ISR',
        'target_val' => 'Monitoring Bayar',
        'realization_val' => '1 SPP Dipantau',
        'cum_pct' => 92.5,
        'doc_number' => 'T-339 & T-156/BALMON.64/SP.03.03',
        'doc_date' => '31 Ags 2026',
        'status' => 'achieved',
        'nilai_denda' => 0,
        'ket' => 'Pendampingan proses perizinan berusaha spektrum frekuensi radio di OSS-RBA'
    ],
    9 => [
        'month_name' => 'September',
        'kegiatan' => 'Rekonsiliasi Triwulan III Penerimaan Kas Negara Sanksi Denda & Evaluasi Penegakan Hukum',
        'target_val' => 'Rekonsiliasi TW III',
        'realization_val' => '1 Selesai',
        'cum_pct' => 95.0,
        'doc_number' => 'Laporan Rekonsiliasi TW III',
        'doc_date' => '30 Sep 2026',
        'status' => 'achieved',
        'nilai_denda' => 0,
        'ket' => 'Total ketetapan 4 SPP: Rp 201.258.400 terevaluasi lengkap dalam pelaporan TW III'
    ],
    10 => [
        'month_name' => 'Oktober',
        'kegiatan' => 'Optimalisasi Penagihan Berjalan & Koordinasi Wajib Bayar Terkait Denda Keterlambatan 2%',
        'target_val' => 'Optimalisasi Aktif',
        'realization_val' => 'Proses',
        'cum_pct' => 95.0,
        'doc_number' => 'Koordinasi Penagihan Okt 2026',
        'doc_date' => '24 Okt 2026',
        'status' => 'in_progress',
        'nilai_denda' => 0,
        'ket' => 'Penyiapan surat tagihan bulan ke-2 bagi tagihan yang melewati jatuh tempo'
    ],
    11 => [
        'month_name' => 'November',
        'kegiatan' => 'Pemberkasan Piutang & Evaluasi Kepatuhan Pembayaran Sanksi Denda Administratif',
        'target_val' => 'Pemberkasan Piutang',
        'realization_val' => 'Rencana',
        'cum_pct' => 95.0,
        'doc_number' => 'Draft Nota Dinas Penagihan',
        'doc_date' => 'Nov 2026',
        'status' => 'pending',
        'nilai_denda' => 0,
        'ket' => 'Penyusunan berkas penyerahan piutang macet ke KPKNL apabila tidak dilunasi'
    ],
    12 => [
        'month_name' => 'Desember',
        'kegiatan' => 'Laporan Akhir Tahunan Pengelolaan Sanksi Denda Administratif Balmon Samarinda TA 2026',
        'target_val' => 'Laporan Tahunan',
        'realization_val' => 'Rencana',
        'cum_pct' => 95.0,
        'doc_number' => 'Lap. Tahunan Denda 2026',
        'doc_date' => 'Des 2026',
        'status' => 'pending',
        'nilai_denda' => 0,
        'ket' => 'Tutup buku penerimaan kas negara PNBP denda administrasi TA 2026'
    ]
];

// Auto-sync PK.7 dengan data resmi Balmon Samarinda 2026 jika belum tersinkronisasi
if ($selectedCode === 'PK.7' && $selectedYear === 2026) {
    try {
        $pdo->prepare("
            UPDATE perjanjian_kinerja SET 
                realization = 95.0, 
                target_annual = 85.0,
                notes = 'Total Ketetapan Denda TA 2026: Rp 201.258.400 (4 Surat Tagihan Denda SPP I: PLN Rp 135.935.800, PT Lintasmaya Rp 20.097.000, PT Perdana Tekno Rp 30.030.000, PT Hamparan Anugrah Abadi Rp 15.195.600). 100% dari 4 Surat Tagihan diterbitkan & ditindaklanjuti sesuai prosedur PP 43/2023, PP 28/2025, dan Perdirjen SDPPI 3/2024.' 
            WHERE code = 'PK.7' AND year = ?
        ")->execute([$selectedYear]);
        $activePk['realization'] = 95.0;
        $activePk['target_annual'] = 85.0;
    } catch (\Exception $e) {}
}

// ============================================================
// DATA KHUSUS RESMI PK.8: KUALITAS LAYANAN INFRASTRUKTUR DIGITAL (QOS) 2026
// Sumber: Laporan Hasil Kegiatan Pengukuran Kualitas Layanan Infrastruktur Digital
// Balai Monitor Spektrum Frekuensi Radio & Perangkat Digital Kelas I Samarinda
// Berdasarkan Peraturan Dirjen PPI No. 7 Tahun 2024 & Nota Dinas No. 224/DJID.6/PR.04.01/02/2026
// ============================================================
$pk8OfficialTable = [
    1 => [
        'month_name' => 'Januari',
        'wilayah' => 'Provinsi Kalimantan Timur',
        'kegiatan' => 'Persiapan Teknis, Verifikasi & Kalibrasi Instrumen Pengukuran PMT / Probe Seluler TA 2026',
        'target_val' => 'Persiapan',
        'realization_val' => '1 Selesai',
        'cum_pct' => 0.0,
        'spt' => 'Internal / Rutin',
        'nd_number' => 'Verifikasi Teknis PMT',
        'nd_date' => '31 Jan 2026',
        'status' => 'achieved'
    ],
    2 => [
        'month_name' => 'Februari',
        'wilayah' => 'Kota Bontang & Kab. Kutai Timur',
        'kegiatan' => 'Drive Test (min. 5 jam/wilayah) & Static Test di 8 POI (5 POI Bontang & 3 POI Sangatta Kutim)',
        'target_val' => '2 Kab/Kota',
        'realization_val' => '2 Selesai',
        'cum_pct' => 25.0,
        'spt' => '24/BALMON.64/KP.01.06/02/2026',
        'nd_number' => '142/BALMON.64/SP.02.06/03/2026',
        'nd_date' => '05 Mar 2026',
        'status' => 'achieved'
    ],
    3 => [
        'month_name' => 'Maret',
        'wilayah' => 'Kota Balikpapan',
        'kegiatan' => 'Pengukuran Kualitas Layanan Infrastruktur Digital di Kota Balikpapan (Drive Test & Static Test di 3 POI)',
        'target_val' => '1 Kab/Kota',
        'realization_val' => '1 Selesai',
        'cum_pct' => 37.5,
        'spt' => '40/BALMON.64/KP.01.06/03/2026',
        'nd_number' => 'Lap. QoS Digital Balikpapan',
        'nd_date' => '25 Mar 2026',
        'status' => 'achieved'
    ],
    4 => [
        'month_name' => 'April',
        'wilayah' => 'Kab. Kutai Kartanegara',
        'kegiatan' => 'Drive Test Poros Samarinda-Tenggarong & Static Test di 3 POI Kab. Kutai Kartanegara',
        'target_val' => '1 Kab/Kota',
        'realization_val' => '1 Selesai',
        'cum_pct' => 50.0,
        'spt' => '57/BALMON.64/KP.01.06/04/2026',
        'nd_number' => '238/BALMON.64/SP.02.06/04/2026',
        'nd_date' => '30 Apr 2026',
        'status' => 'achieved'
    ],
    5 => [
        'month_name' => 'Mei',
        'wilayah' => 'Kab. Penajam Paser Utara & Kawasan IKN',
        'kegiatan' => 'Drive Test Jalur Logistik & Static Test di 5 POI KIPP IKN & Pelabuhan Ferry Penajam',
        'target_val' => '1 Kab/Kota',
        'realization_val' => '1 Selesai',
        'cum_pct' => 62.5,
        'spt' => '78/BALMON.64/KP.01.06/05/2026',
        'nd_number' => '301/BALMON.64/SP.02.06/06/2026',
        'nd_date' => '02 Jun 2026',
        'status' => 'achieved'
    ],
    6 => [
        'month_name' => 'Juni',
        'wilayah' => 'Provinsi Kalimantan Timur',
        'kegiatan' => 'Rekapitulasi Evaluasi Semester I Kualitas Layanan Seluler & Verifikasi Sinkronisasi Data PMT',
        'target_val' => 'Evaluasi Sem I',
        'realization_val' => '1 Selesai',
        'cum_pct' => 62.5,
        'spt' => 'Internal / Evaluasi',
        'nd_number' => 'Laporan Rekapitulasi Sem I',
        'nd_date' => '30 Jun 2026',
        'status' => 'achieved'
    ],
    7 => [
        'month_name' => 'Juli',
        'wilayah' => 'Kab. Kutai Barat',
        'kegiatan' => 'Drive Test (5 jam), Static Test di 4 POI & Inspeksi Validasi 328 MWL Open Shelter',
        'target_val' => '1 Kab/Kota',
        'realization_val' => '1 Selesai',
        'cum_pct' => 75.0,
        'spt' => '104/BALMON.64/KP.01.06/07/2026',
        'nd_number' => '415/BALMON.64/SP.02.06/07/2026',
        'nd_date' => '31 Jul 2026',
        'status' => 'achieved'
    ],
    8 => [
        'month_name' => 'Agustus',
        'wilayah' => 'Kota Samarinda & Kab. Berau',
        'kegiatan' => 'Drive Test & Static Test Berau (5 POI, SPT 122) dan Samarinda (3 POI, SPT 120)',
        'target_val' => '2 Kab/Kota',
        'realization_val' => '2 Selesai',
        'cum_pct' => 100.0,
        'spt' => '120 & 122/BALMON.64/KP.01.06/08/2026',
        'nd_number' => 'ND Tgl 02 September 2026',
        'nd_date' => '02 Sep 2026',
        'status' => 'achieved'
    ],
    9 => [
        'month_name' => 'September',
        'wilayah' => 'Kota Samarinda (Tahap II)',
        'kegiatan' => 'Pengukuran Lanjutan Drive Test Protokol & Static Test di 4 POI Kota Samarinda (Penguatan Wilayah)',
        'target_val' => 'Penguatan Wilayah',
        'realization_val' => '1 Selesai',
        'cum_pct' => 100.0,
        'spt' => '133/BALMON.64/KP.01.06/09/2026',
        'nd_number' => 'ND Tgl 28 September 2026',
        'nd_date' => '28 Sep 2026',
        'status' => 'achieved'
    ],
    10 => [
        'month_name' => 'Oktober',
        'wilayah' => 'Kab. Paser',
        'kegiatan' => 'Drive Test Rute Tanah Grogot & Static Test di 5 POI Kabupaten Paser (112.5% Capaian Kumulatif)',
        'target_val' => '1 Kab/Kota',
        'realization_val' => '1 Selesai (112.5%)',
        'cum_pct' => 112.5,
        'spt' => '142/BALMON.64/KP.01.06/09/2026',
        'nd_number' => '526/BALMON.64/SP.02.06/10/2026',
        'nd_date' => '06 Okt 2026',
        'status' => 'achieved'
    ],
    11 => [
        'month_name' => 'November',
        'wilayah' => 'Diseminasi Hasil & Evaluasi',
        'kegiatan' => 'Rapat Koordinasi Evaluasi Bersama Operator Seluler Terkait Temuan Coverage & Throughput',
        'target_val' => '1 Rekomendasi',
        'realization_val' => 'Rencana',
        'cum_pct' => 112.5,
        'spt' => 'Rakor Operator',
        'nd_number' => 'Agenda Triwulan IV',
        'nd_date' => 'Nov 2026',
        'status' => 'pending'
    ],
    12 => [
        'month_name' => 'Desember',
        'wilayah' => 'Penyusunan Laporan Tahunan',
        'kegiatan' => 'Laporan Akhir Tahunan Kualitas Layanan Seluler (QoS) Balmon Samarinda TA 2026',
        'target_val' => '8 Kab/Kota',
        'realization_val' => 'Rencana',
        'cum_pct' => 112.5,
        'spt' => 'Lap. Tahunan QoS',
        'nd_number' => 'Laporan Kinerja Tahunan',
        'nd_date' => 'Des 2026',
        'status' => 'pending'
    ]
];

// 9 Laporan Pengukuran Kualitas Layanan Seluler Resmi Sesuai Berkas Dokumen dan Surat Perintah Tugas (SPT)
$pk8OfficialReportsList = [
    [
        'no' => 1,
        'bulan' => 'Februari 2026',
        'wilayah' => 'Kota Bontang & Kab. Kutai Timur',
        'spt_number' => '24/BALMON.64/KP.01.06/02/2026',
        'spt_date' => '23 Feb 2026',
        'pelaksanaan' => '24 s/d 28 Feb 2026',
        'nd_number' => '142/BALMON.64/SP.02.06/03/2026',
        'nd_date' => '05 Mar 2026',
        'petugas' => 'Fathul Mufiidah, S.Si (Ketua), Tantowi Pahala H.S., S.Kom, Ahmad Anwar',
        'lingkup' => 'Drive Test Kota Bontang & Kutim (min 5 jam/wilayah) & Static Test di 8 POI (5 Bontang, 3 Sangatta)',
        'report_code' => 'MON-QOS-2026-008',
        'summary_speed' => 'XL DL 88.60 Mbps | Tsel DL 85.20 Mbps | Isat DL 72.40 Mbps',
        'status' => 'Selesai'
    ],
    [
        'no' => 2,
        'bulan' => 'Maret 2026',
        'wilayah' => 'Kota Balikpapan',
        'spt_number' => '40/BALMON.64/KP.01.06/03/2026',
        'spt_date' => '16 Mar 2026',
        'pelaksanaan' => '23 s/d 24 Mar 2026',
        'nd_number' => 'Laporan Pengukuran QoS Balikpapan',
        'nd_date' => '25 Mar 2026',
        'petugas' => 'Andreo Yustiantoro Anjaya (Ketua), Rifyal, Muhammad Alif Anhasdio Fajri, Rusdino',
        'lingkup' => 'Drive Test Rute Protokol Kota Balikpapan & Static Test di 3 POI (Bandara SAMS Sepinggan, Pelabuhan Semayang, Kawasan Sudirman)',
        'report_code' => 'MON-QOS-2026-009',
        'summary_speed' => 'XL DL 96.40 Mbps | Tsel DL 94.12 Mbps | Isat DL 71.30 Mbps',
        'status' => 'Selesai'
    ],
    [
        'no' => 3,
        'bulan' => 'April 2026',
        'wilayah' => 'Kab. Kutai Kartanegara',
        'spt_number' => '57/BALMON.64/KP.01.06/04/2026',
        'spt_date' => '17 Apr 2026',
        'pelaksanaan' => '20 s/d 23 Apr 2026',
        'nd_number' => '238/BALMON.64/SP.02.06/04/2026',
        'nd_date' => '30 Apr 2026',
        'petugas' => 'Rendy Tri Atmadja, ST & Muclis Ependi, SH',
        'lingkup' => 'Drive Test Poros Samarinda-Tenggarong (2 jam) & Static Test di 3 POI (Taman Tanjong, Kantor Bupati Kukar, RSUD AM Parikesit)',
        'report_code' => 'MON-QOS-2026-006',
        'summary_speed' => 'XL DL 92.20 Mbps | Tsel DL 71.77 Mbps | Isat DL 68.58 Mbps',
        'status' => 'Selesai'
    ],
    [
        'no' => 4,
        'bulan' => 'Mei 2026',
        'wilayah' => 'Kab. Penajam Paser Utara & Kawasan IKN',
        'spt_number' => '78/BALMON.64/KP.01.06/05/2026',
        'spt_date' => '13 Mei 2026',
        'pelaksanaan' => '18 s/d 21 Mei 2026',
        'nd_number' => '301/BALMON.64/SP.02.06/06/2026',
        'nd_date' => '02 Jun 2026',
        'petugas' => 'Muhammad Alif Anhasdio Fajri, ST & Maksudi',
        'lingkup' => 'Drive Test Jalur Logistik (2 jam) & Static Test di 5 POI (Pelabuhan Ferry Penajam, Rusun ASN IKN, Perkantoran IKN, Nusantara Park, Kemenko IKN)',
        'report_code' => 'MON-QOS-2026-005',
        'summary_speed' => 'XL DL 98.29 Mbps | Tsel DL 92.59 Mbps | Isat DL 52.12 Mbps',
        'status' => 'Selesai'
    ],
    [
        'no' => 5,
        'bulan' => 'Juli 2026',
        'wilayah' => 'Kab. Kutai Barat',
        'spt_number' => '104/BALMON.64/KP.01.06/07/2026',
        'spt_date' => '17 Jul 2026',
        'pelaksanaan' => '20 s/d 23 Jul 2026',
        'nd_number' => '415/BALMON.64/SP.02.06/07/2026',
        'nd_date' => '31 Jul 2026',
        'petugas' => 'Fathul Mufiidah, S.Si, Binti Herwindasari, A.md, Ahmad Anwar',
        'lingkup' => 'Drive Test (5 jam) & Static Test di 4 POI (RSUD Harapan Insan, Islamic Center, Pelabuhan Tering, Business Center) & Validasi 328 MWL',
        'report_code' => 'MON-QOS-2026-007',
        'summary_speed' => 'Isat DL 79.84 Mbps | XL DL 60.51 Mbps | Tsel DL 56.47 Mbps',
        'status' => 'Selesai'
    ],
    [
        'no' => 6,
        'bulan' => 'Agustus 2026',
        'wilayah' => 'Kota Samarinda (Tahap I)',
        'spt_number' => '120/BALMON.64/KP.01.06/08/2026',
        'spt_date' => '18 Ags 2026',
        'pelaksanaan' => '19 s/d 20 Ags 2026',
        'nd_number' => 'Nota Dinas Tgl 02 September 2026',
        'nd_date' => '02 Sep 2026',
        'petugas' => 'Andreo Y., Sri Sukisno, M. Alif Anhasdio, Taman Dwi, Fathul M., Binti H., Rendy Tri, Tantowi, Maryono, Togap S.',
        'lingkup' => 'Drive Test Rute Protokol Samarinda & Static Test di 3 POI (Bukit Alaya Junction, Bandara APT Pranoto, Pelabuhan Samarinda)',
        'report_code' => 'MON-QOS-2026-001',
        'summary_speed' => 'XL DL 137.48 Mbps | Tsel DL 104.52 Mbps | Isat DL 87.31 Mbps',
        'status' => 'Selesai'
    ],
    [
        'no' => 7,
        'bulan' => 'Agustus 2026',
        'wilayah' => 'Kab. Berau',
        'spt_number' => '122/BALMON.64/KP.01.06/08/2026',
        'spt_date' => '21 Ags 2026',
        'pelaksanaan' => '24 s/d 27 Ags 2026',
        'nd_number' => 'Nota Dinas Tgl 02 September 2026',
        'nd_date' => '02 Sep 2026',
        'petugas' => 'Duiyanti Milo Rundupadang, Binti Herwindasari, Tantowi Pahala H.S., Rusdino',
        'lingkup' => 'Drive Test & Static Test di 5 POI (Bandara Kalimarau, Business Center, Masjid Baitul Hikmah, Pusat Kuliner Murjani, Perkantoran Berau)',
        'report_code' => 'MON-QOS-2026-002',
        'summary_speed' => 'XL DL 91.08 Mbps | Tsel DL 89.66 Mbps | Isat DL 49.96 Mbps',
        'status' => 'Selesai'
    ],
    [
        'no' => 8,
        'bulan' => 'September 2026',
        'wilayah' => 'Kota Samarinda (Tahap II)',
        'spt_number' => '133/BALMON.64/KP.01.06/09/2026',
        'spt_date' => '11 Sep 2026',
        'pelaksanaan' => '14 s/d 17 Sep 2026',
        'nd_number' => 'Nota Dinas Tgl 28 September 2026',
        'nd_date' => '28 Sep 2026',
        'petugas' => 'M. Alif Anhasdio, Roy Mallombasi, Rifyal, Erlangga Hari, Binti H., Tantowi, Maryono',
        'lingkup' => 'Drive Test Protokol Lanjutan & Static Test di 4 POI (Bandara APT Pranoto, Balai Kota, Univ. Mulawarman, Pelabuhan Samarinda)',
        'report_code' => 'MON-QOS-2026-003',
        'summary_speed' => 'XL DL 126.05 Mbps | Tsel DL 89.69 Mbps | Isat DL 67.80 Mbps',
        'status' => 'Selesai'
    ],
    [
        'no' => 9,
        'bulan' => 'Oktober 2026',
        'wilayah' => 'Kab. Paser',
        'spt_number' => '142/BALMON.64/KP.01.06/09/2026',
        'spt_date' => '25 Sep 2026',
        'pelaksanaan' => '27 Sep s/d 01 Okt 2026',
        'nd_number' => '526/BALMON.64/SP.02.06/10/2026',
        'nd_date' => '06 Okt 2026',
        'petugas' => 'Roy Mallombasi (Ketua Tim), Binti Herwindasari, Rendy Tri Atmadja, Ode Nurhasanah',
        'lingkup' => 'Drive Test Tanah Grogot & Static Test di 5 POI (MPP Km 5, RSUD Panglima Sebaya, Masjid Nurul Falah, SMA Muhammadiyah, Area Kuliner)',
        'report_code' => 'MON-QOS-2026-004',
        'summary_speed' => 'XL DL 126.58 Mbps | Tsel DL 83.57 Mbps | Isat DL 61.41 Mbps',
        'status' => 'Selesai'
    ]
];

// Detail Hasil Uji Pengukuran Kualitas Layanan di 8 Sesi Pengujian Resmi
$pk8MeasurementsDetail = [
    'Bontang_Kutim_Feb' => [
        'lokasi' => 'Kota Bontang & Kab. Kutai Timur (24-28 Februari 2026)',
        'spt' => '24/BALMON.64/KP.01.06/02/2026',
        'nd' => '142/BALMON.64/SP.02.06/03/2026 (06 Maret 2026)',
        'petugas' => 'Fathul Mufiidah, S.Si (Ketua Tim), Tantowi Pahala H. S., S.Kom, Ahmad Anwar',
        'poi_count' => 8,
        'poi_list' => '5 POI Bontang (Pelabuhan Loktuan, Walikota, RSUD Taman Husada, Ramayana, Pantai Berbas) & 3 POI Sangatta (Perkantoran Bukit Pelangi, RSUD Kudungga, Pasar Induk)',
        'operators' => [
            'XL' => [
                'dl_speed' => 88.60, 'ul_speed' => 32.10, 'speed_sr' => 89.70, 'rank_dl' => 1,
                'yt_sr' => 95.20, 'yt_vq' => 4.22, 'yt_720p' => 88.50,
                'ig_pic_sr' => 85.00, 'ig_vid_sr' => 82.50,
                'rsrp' => -91.20, 'rsrq' => -11.50, 'sinr' => 12.40, 'bad_rsrp' => 10.30, 'bad_sinr' => 26.10
            ],
            'Telkomsel' => [
                'dl_speed' => 85.20, 'ul_speed' => 28.40, 'speed_sr' => 95.00, 'rank_dl' => 2,
                'yt_sr' => 98.40, 'yt_vq' => 4.28, 'yt_720p' => 96.10,
                'ig_pic_sr' => 96.50, 'ig_vid_sr' => 95.00,
                'rsrp' => -84.60, 'rsrq' => -11.20, 'sinr' => 10.80, 'bad_rsrp' => 5.00, 'bad_sinr' => 35.20
            ],
            'Indosat' => [
                'dl_speed' => 72.40, 'ul_speed' => 22.60, 'speed_sr' => 98.60, 'rank_dl' => 3,
                'yt_sr' => 96.10, 'yt_vq' => 4.24, 'yt_720p' => 86.40,
                'ig_pic_sr' => 82.00, 'ig_vid_sr' => 80.00,
                'rsrp' => -89.80, 'rsrq' => -12.10, 'sinr' => 7.90, 'bad_rsrp' => 1.40, 'bad_sinr' => 44.50
            ]
        ]
    ],
    'Balikpapan_Mar' => [
        'lokasi' => 'Kota Balikpapan (23-24 Maret 2026)',
        'spt' => '40/BALMON.64/KP.01.06/03/2026',
        'nd' => 'Laporan Pengukuran Kualitas Layanan Digital Kota Balikpapan (25 Maret 2026)',
        'petugas' => 'Andreo Yustiantoro Anjaya (Ketua Tim), Rifyal, Muhammad Alif Anhasdio Fajri, Rusdino',
        'poi_count' => 3,
        'poi_list' => 'Bandara Internasional SAMS Sepinggan, Pelabuhan Semayang Balikpapan, Kawasan Pusat Bisnis Jl. Jend. Sudirman',
        'operators' => [
            'XL' => [
                'dl_speed' => 96.40, 'ul_speed' => 48.20, 'speed_sr' => 94.50, 'rank_dl' => 1,
                'yt_sr' => 96.20, 'yt_vq' => 4.24, 'yt_720p' => 82.50,
                'ig_pic_sr' => 92.40, 'ig_vid_sr' => 90.10,
                'rsrp' => -88.50, 'rsrq' => -11.40, 'sinr' => 12.80, 'bad_rsrp' => 8.50, 'bad_sinr' => 28.20
            ],
            'Telkomsel' => [
                'dl_speed' => 94.12, 'ul_speed' => 36.50, 'speed_sr' => 96.80, 'rank_dl' => 2,
                'yt_sr' => 98.70, 'yt_vq' => 4.27, 'yt_720p' => 94.60,
                'ig_pic_sr' => 96.20, 'ig_vid_sr' => 94.80,
                'rsrp' => -83.20, 'rsrq' => -11.10, 'sinr' => 11.40, 'bad_rsrp' => 6.20, 'bad_sinr' => 32.10
            ],
            'Indosat' => [
                'dl_speed' => 71.30, 'ul_speed' => 24.10, 'speed_sr' => 92.40, 'rank_dl' => 3,
                'yt_sr' => 94.80, 'yt_vq' => 4.22, 'yt_720p' => 76.80,
                'ig_pic_sr' => 85.50, 'ig_vid_sr' => 83.20,
                'rsrp' => -91.10, 'rsrq' => -12.30, 'sinr' => 7.60, 'bad_rsrp' => 12.40, 'bad_sinr' => 48.50
            ]
        ]
    ],
    'Kukar_Apr' => [
        'lokasi' => 'Kabupaten Kutai Kartanegara (20-23 April 2026)',
        'spt' => '57/BALMON.64/KP.01.06/04/2026',
        'nd' => '238/BALMON.64/SP.02.06/04/2026 (30 April 2026)',
        'petugas' => 'Rendy Tri Atmadja, ST & Muclis Ependi, SH',
        'poi_count' => 3,
        'poi_list' => 'Taman Tanjong Tenggarong, Kantor Bupati Kukar, RSUD AM Parikesit',
        'operators' => [
            'XL' => [
                'dl_speed' => 92.20, 'ul_speed' => 24.82, 'speed_sr' => 81.47, 'rank_dl' => 1,
                'yt_sr' => 96.20, 'yt_vq' => 4.24, 'yt_720p' => 94.77,
                'ig_pic_sr' => 80.00, 'ig_vid_sr' => 78.50,
                'rsrp' => -105.53, 'rsrq' => -14.10, 'sinr' => 8.50, 'bad_rsrp' => 0.29, 'bad_sinr' => 45.20
            ],
            'Telkomsel' => [
                'dl_speed' => 71.77, 'ul_speed' => 12.31, 'speed_sr' => 92.08, 'rank_dl' => 2,
                'yt_sr' => 98.50, 'yt_vq' => 4.30, 'yt_720p' => 98.23,
                'ig_pic_sr' => 95.00, 'ig_vid_sr' => 94.20,
                'rsrp' => -88.54, 'rsrq' => -12.50, 'sinr' => 9.80, 'bad_rsrp' => 0.15, 'bad_sinr' => 38.60
            ],
            'Indosat' => [
                'dl_speed' => 68.58, 'ul_speed' => 18.53, 'speed_sr' => 87.15, 'rank_dl' => 3,
                'yt_sr' => 98.10, 'yt_vq' => 4.26, 'yt_720p' => 98.31,
                'ig_pic_sr' => 88.00, 'ig_vid_sr' => 85.00,
                'rsrp' => -94.23, 'rsrq' => -12.40, 'sinr' => 7.20, 'bad_rsrp' => 0.11, 'bad_sinr' => 49.80
            ]
        ]
    ],
    'PPU_Mei' => [
        'lokasi' => 'Kabupaten Penajam Paser Utara & KIPP IKN (18-21 Mei 2026)',
        'spt' => '78/BALMON.64/KP.01.06/05/2026',
        'nd' => '301/BALMON.64/SP.02.06/06/2026 (02 Juni 2026)',
        'petugas' => 'Muhammad Alif Anhasdio Fajri, ST & Maksudi',
        'poi_count' => 5,
        'poi_list' => 'Pelabuhan Ferry Penajam, Rusun ASN IKN, Perkantoran IKN, Nusantara Park, Perkantoran Kemenko IKN',
        'operators' => [
            'XL' => [
                'dl_speed' => 98.29, 'ul_speed' => 35.01, 'speed_sr' => 82.40, 'rank_dl' => 1,
                'yt_sr' => 91.24, 'yt_vq' => 4.27, 'yt_720p' => 77.09,
                'ig_pic_sr' => 0, 'ig_vid_sr' => 0,
                'rsrp' => -105.53, 'rsrq' => -14.10, 'sinr' => 3.08, 'bad_rsrp' => 37.91, 'bad_sinr' => 62.21
            ],
            'Telkomsel' => [
                'dl_speed' => 92.59, 'ul_speed' => 34.27, 'speed_sr' => 90.21, 'rank_dl' => 2,
                'yt_sr' => 91.60, 'yt_vq' => 4.37, 'yt_720p' => 94.93,
                'ig_pic_sr' => 0, 'ig_vid_sr' => 0,
                'rsrp' => -88.54, 'rsrq' => -12.56, 'sinr' => 8.23, 'bad_rsrp' => 14.79, 'bad_sinr' => 44.32
            ],
            'Indosat' => [
                'dl_speed' => 52.12, 'ul_speed' => 7.81, 'speed_sr' => 96.88, 'rank_dl' => 3,
                'yt_sr' => 98.05, 'yt_vq' => 4.31, 'yt_720p' => 75.13,
                'ig_pic_sr' => 0, 'ig_vid_sr' => 0,
                'rsrp' => -94.23, 'rsrq' => -12.39, 'sinr' => 6.05, 'bad_rsrp' => 13.62, 'bad_sinr' => 55.49
            ]
        ]
    ],
    'Kubar_Jul' => [
        'lokasi' => 'Kabupaten Kutai Barat (20-23 Juli 2026)',
        'spt' => '104/BALMON.64/KP.01.06/07/2026',
        'nd' => '415/BALMON.64/SP.02.06/07/2026 (31 Juli 2026)',
        'petugas' => 'Fathul Mufiidah, S.Si, Binti Herwindasari, A.md, Ahmad Anwar',
        'poi_count' => 4,
        'poi_list' => 'RSUD Harapan Insan Sendawar, Al-Muttaqin Islamic Center, Pelabuhan Tering, Business Center Barong Tongkok',
        'operators' => [
            'Indosat' => [
                'dl_speed' => 79.84, 'ul_speed' => 34.56, 'speed_sr' => 90.14, 'rank_dl' => 1,
                'yt_sr' => 91.49, 'yt_vq' => 4.28, 'yt_720p' => 73.13,
                'ig_pic_sr' => 10.0, 'ig_vid_sr' => 10.26,
                'rsrp' => -90.98, 'rsrq' => -10.17, 'sinr' => 11.77, 'bad_rsrp' => 18.43, 'bad_sinr' => 30.75
            ],
            'XL' => [
                'dl_speed' => 60.51, 'ul_speed' => 22.31, 'speed_sr' => 53.23, 'rank_dl' => 2,
                'yt_sr' => 69.39, 'yt_vq' => 4.23, 'yt_720p' => 40.12,
                'ig_pic_sr' => 0, 'ig_vid_sr' => 0,
                'rsrp' => -94.81, 'rsrq' => -11.80, 'sinr' => 11.90, 'bad_rsrp' => 48.55, 'bad_sinr' => 56.05
            ],
            'Telkomsel' => [
                'dl_speed' => 56.47, 'ul_speed' => 24.65, 'speed_sr' => 88.44, 'rank_dl' => 3,
                'yt_sr' => 90.00, 'yt_vq' => 4.22, 'yt_720p' => 96.73,
                'ig_pic_sr' => 33.33, 'ig_vid_sr' => 33.33,
                'rsrp' => -87.28, 'rsrq' => -13.97, 'sinr' => 7.86, 'bad_rsrp' => 23.88, 'bad_sinr' => 56.54
            ]
        ]
    ],
    'Samarinda_Ags' => [
        'lokasi' => 'Kota Samarinda - Tahap I (19-20 Agustus 2026)',
        'spt' => '120/BALMON.64/KP.01.06/08/2026',
        'nd' => 'Nota Dinas Tgl 02 September 2026',
        'petugas' => 'Andreo Y., Sri Sukisno, M. Alif Anhasdio, Taman Dwi, Fathul M., Binti H., Rendy Tri, Tantowi, Maryono, Togap S.',
        'poi_count' => 3,
        'poi_list' => 'Bukit Alaya Junction, Bandara APT Pranoto, Pelabuhan Samarinda',
        'operators' => [
            'XL' => [
                'dl_speed' => 137.48, 'ul_speed' => 77.55, 'speed_sr' => 100.0, 'rank_dl' => 1,
                'yt_sr' => 100.0, 'yt_vq' => 4.14, 'yt_720p' => 65.0,
                'ig_pic_sr' => 0, 'ig_vid_sr' => 0,
                'rsrp' => -81.44, 'rsrq' => -11.26, 'sinr' => 15.14, 'bad_rsrp' => 10.18, 'bad_sinr' => 34.25
            ],
            'Telkomsel' => [
                'dl_speed' => 104.52, 'ul_speed' => 28.77, 'speed_sr' => 98.82, 'rank_dl' => 2,
                'yt_sr' => 99.41, 'yt_vq' => 4.25, 'yt_720p' => 93.96,
                'ig_pic_sr' => 100.0, 'ig_vid_sr' => 100.0,
                'rsrp' => -82.13, 'rsrq' => -11.55, 'sinr' => 9.40, 'bad_rsrp' => 11.07, 'bad_sinr' => 51.88
            ],
            'Indosat' => [
                'dl_speed' => 87.31, 'ul_speed' => 30.92, 'speed_sr' => 76.14, 'rank_dl' => 3,
                'yt_sr' => 93.18, 'yt_vq' => 4.24, 'yt_720p' => 78.51,
                'ig_pic_sr' => 0, 'ig_vid_sr' => 0,
                'rsrp' => -90.79, 'rsrq' => -11.10, 'sinr' => 8.54, 'bad_rsrp' => 15.93, 'bad_sinr' => 45.95
            ]
        ]
    ],
    'Berau_Ags' => [
        'lokasi' => 'Kabupaten Berau (24-27 Agustus 2026)',
        'spt' => '122/BALMON.64/KP.01.06/08/2026',
        'nd' => 'Nota Dinas Tgl 02 September 2026',
        'petugas' => 'Duiyanti M. Rundupadang, Binti Herwindasari, Tantowi Pahala H. S., Rusdino',
        'poi_count' => 5,
        'poi_list' => 'Bandara Kalimarau, Business Center Berau, Masjid Agung Baitul Hikmah, Pusat Kuliner Jl Murjani, Area Perkantoran Berau',
        'operators' => [
            'XL' => [
                'dl_speed' => 91.08, 'ul_speed' => 46.13, 'speed_sr' => 93.39, 'rank_dl' => 1,
                'yt_sr' => 96.46, 'yt_vq' => 4.25, 'yt_720p' => 74.75,
                'ig_pic_sr' => 0, 'ig_vid_sr' => 0,
                'rsrp' => -96.70, 'rsrq' => -11.92, 'sinr' => 10.25, 'bad_rsrp' => 36.09, 'bad_sinr' => 47.04
            ],
            'Telkomsel' => [
                'dl_speed' => 89.66, 'ul_speed' => 31.10, 'speed_sr' => 94.90, 'rank_dl' => 2,
                'yt_sr' => 93.37, 'yt_vq' => 4.26, 'yt_720p' => 95.43,
                'ig_pic_sr' => 98.36, 'ig_vid_sr' => 98.25,
                'rsrp' => -85.21, 'rsrq' => -11.99, 'sinr' => 10.28, 'bad_rsrp' => 14.72, 'bad_sinr' => 45.51
            ],
            'Indosat' => [
                'dl_speed' => 49.96, 'ul_speed' => 15.39, 'speed_sr' => 98.70, 'rank_dl' => 3,
                'yt_sr' => 97.83, 'yt_vq' => 4.25, 'yt_720p' => 56.66,
                'ig_pic_sr' => 0, 'ig_vid_sr' => 0,
                'rsrp' => -99.52, 'rsrq' => -13.59, 'sinr' => 4.17, 'bad_rsrp' => 29.08, 'bad_sinr' => 73.37
            ]
        ]
    ],
    'Samarinda_Sep' => [
        'lokasi' => 'Kota Samarinda - Tahap II (14-17 September 2026)',
        'spt' => '133/BALMON.64/KP.01.06/09/2026',
        'nd' => 'Nota Dinas Tgl 28 September 2026',
        'petugas' => 'M. Alif Anhasdio, Roy Mallombasi, Rifyal, Erlangga Hari, Binti H., Tantowi, Maryono',
        'poi_count' => 4,
        'poi_list' => 'Bandara APT Pranoto, Balai Kota Samarinda, Universitas Mulawarman, Pelabuhan Samarinda',
        'operators' => [
            'XL' => [
                'dl_speed' => 126.05, 'ul_speed' => 85.48, 'speed_sr' => 96.89, 'rank_dl' => 1,
                'yt_sr' => 98.96, 'yt_vq' => 4.26, 'yt_720p' => 92.90,
                'ig_pic_sr' => 0, 'ig_vid_sr' => 0,
                'rsrp' => -82.51, 'rsrq' => -11.27, 'sinr' => 13.18, 'bad_rsrp' => 4.29, 'bad_sinr' => 31.03
            ],
            'Telkomsel' => [
                'dl_speed' => 89.69, 'ul_speed' => 25.66, 'speed_sr' => 96.24, 'rank_dl' => 2,
                'yt_sr' => 99.53, 'yt_vq' => 4.25, 'yt_720p' => 96.72,
                'ig_pic_sr' => 0, 'ig_vid_sr' => 98.21,
                'rsrp' => -83.19, 'rsrq' => -12.02, 'sinr' => 10.75, 'bad_rsrp' => 10.26, 'bad_sinr' => 46.64
            ],
            'Indosat' => [
                'dl_speed' => 67.80, 'ul_speed' => 30.97, 'speed_sr' => 97.39, 'rank_dl' => 3,
                'yt_sr' => 100.0, 'yt_vq' => 4.25, 'yt_720p' => 72.74,
                'ig_pic_sr' => 0, 'ig_vid_sr' => 0,
                'rsrp' => -90.85, 'rsrq' => -12.06, 'sinr' => 6.20, 'bad_rsrp' => 11.98, 'bad_sinr' => 56.18
            ]
        ]
    ],
    'Paser_Okt' => [
        'lokasi' => 'Kabupaten Paser (27 September - 01 Oktober 2026)',
        'spt' => '142/BALMON.64/KP.01.06/09/2026',
        'nd' => '526/BALMON.64/SP.02.06/10/2026 (06 Okt 2026)',
        'petugas' => 'Roy Mallombasi (Ketua Tim), Binti Herwindasari, Rendy Tri Atmadja, Ode Nurhasanah',
        'poi_count' => 5,
        'poi_list' => 'Mall Pelayanan Publik Km 5, RSUD Panglima Sebaya, Masjid Agung Nurul Falah, SMA Muhammadiyah Tanah Grogot, Area Kuliner Tanah Grogot',
        'operators' => [
            'XL' => [
                'dl_speed' => 126.58, 'ul_speed' => 55.37, 'speed_sr' => 86.64, 'rank_dl' => 1,
                'yt_sr' => 92.92, 'yt_vq' => 4.25, 'yt_720p' => 82.98,
                'ig_pic_sr' => 0, 'ig_vid_sr' => 0,
                'rsrp' => -91.32, 'rsrq' => -12.77, 'sinr' => 10.36, 'bad_rsrp' => 13.66, 'bad_sinr' => 41.26
            ],
            'Telkomsel' => [
                'dl_speed' => 83.57, 'ul_speed' => 23.95, 'speed_sr' => 66.40, 'rank_dl' => 2,
                'yt_sr' => 96.31, 'yt_vq' => 4.25, 'yt_720p' => 93.45,
                'ig_pic_sr' => 98.67, 'ig_vid_sr' => 95.65,
                'rsrp' => -85.70, 'rsrq' => -11.05, 'sinr' => 8.03, 'bad_rsrp' => 18.63, 'bad_sinr' => 43.89
            ],
            'Indosat' => [
                'dl_speed' => 61.41, 'ul_speed' => 19.03, 'speed_sr' => 45.75, 'rank_dl' => 3,
                'yt_sr' => 93.07, 'yt_vq' => 4.24, 'yt_720p' => 55.80,
                'ig_pic_sr' => 36.21, 'ig_vid_sr' => 92.59,
                'rsrp' => -96.30, 'rsrq' => -13.93, 'sinr' => 3.19, 'bad_rsrp' => 23.67, 'bad_sinr' => 67.50
            ]
        ]
    ]
];

// Ringkasan 38 Titik Uji Static Test (Point of Interest / POI) di 9 Wilayah Kerja
$pk8PoiList = [
    // Kota Balikpapan (3 POI - SPT 40)
    ['kab' => 'Kota Balikpapan', 'nama' => 'Bandara Internasional SAMS Sepinggan', 'kategori' => 'Transportasi Udara', 'kecamatan' => 'Balikpapan Selatan', 'sinyal_4g' => 'Baik Sekali'],
    ['kab' => 'Kota Balikpapan', 'nama' => 'Pelabuhan Semayang', 'kategori' => 'Transportasi Laut & Logistik', 'kecamatan' => 'Balikpapan Kota', 'sinyal_4g' => 'Baik Sekali'],
    ['kab' => 'Kota Balikpapan', 'nama' => 'Kawasan Bisnis & Perkantoran Jl. Jend. Sudirman', 'kategori' => 'Pusat Bisnis & Niaga', 'kecamatan' => 'Balikpapan Kota', 'sinyal_4g' => 'Baik Sekali'],

    // Kota Samarinda (5 POI)
    ['kab' => 'Kota Samarinda', 'nama' => 'Bandara APT Pranoto', 'kategori' => 'Transportasi Udara', 'kecamatan' => 'Samarinda Utara', 'sinyal_4g' => 'Baik Sekali'],
    ['kab' => 'Kota Samarinda', 'nama' => 'Balai Kota Samarinda', 'kategori' => 'Pusat Pemerintahan', 'kecamatan' => 'Samarinda Kota', 'sinyal_4g' => 'Baik Sekali'],
    ['kab' => 'Kota Samarinda', 'nama' => 'Universitas Mulawarman (UNMUL)', 'kategori' => 'Pusat Pendidikan', 'kecamatan' => 'Gunung Kelua', 'sinyal_4g' => 'Baik Sekali'],
    ['kab' => 'Kota Samarinda', 'nama' => 'Pelabuhan Samarinda', 'kategori' => 'Transportasi Air', 'kecamatan' => 'Karang Mumus', 'sinyal_4g' => 'Baik Sekali'],
    ['kab' => 'Kota Samarinda', 'nama' => 'Bukit Alaya Junction', 'kategori' => 'Kawasan Pemukiman & Bisnis', 'kecamatan' => 'Sungai Pinang', 'sinyal_4g' => 'Baik Sekali'],
    
    // Kabupaten Berau (5 POI)
    ['kab' => 'Kabupaten Berau', 'nama' => 'Bandara Kalimarau', 'kategori' => 'Transportasi Udara', 'kecamatan' => 'Teluk Bayur', 'sinyal_4g' => 'Baik Sekali'],
    ['kab' => 'Kabupaten Berau', 'nama' => 'Business Center Berau (Jl. Pemuda)', 'kategori' => 'Kawasan Bisnis & Niaga', 'kecamatan' => 'Tanjung Redeb', 'sinyal_4g' => 'Baik Sekali'],
    ['kab' => 'Kabupaten Berau', 'nama' => 'Masjid Agung Baitul Hikmah', 'kategori' => 'Pusat Ibadah & Komunitas', 'kecamatan' => 'Tanjung Redeb', 'sinyal_4g' => 'Baik Sekali'],
    ['kab' => 'Kabupaten Berau', 'nama' => 'Pusat Kuliner Jl. Dr. Murjani II', 'kategori' => 'Perekonomian & Wisata', 'kecamatan' => 'Tanjung Redeb', 'sinyal_4g' => 'Baik'],
    ['kab' => 'Kabupaten Berau', 'nama' => 'Area Perkantoran Berau (Jl. APT Pranoto)', 'kategori' => 'Pusat Pemerintahan', 'kecamatan' => 'Tanjung Redeb', 'sinyal_4g' => 'Baik Sekali'],
    
    // Kabupaten Paser (5 POI)
    ['kab' => 'Kabupaten Paser', 'nama' => 'Mall Pelayanan Publik (MPP Km 5)', 'kategori' => 'Pusat Layanan Publik', 'kecamatan' => 'Tanah Grogot', 'sinyal_4g' => 'Baik Sekali'],
    ['kab' => 'Kabupaten Paser', 'nama' => 'RSUD Panglima Sebaya', 'kategori' => 'Fasilitas Kesehatan', 'kecamatan' => 'Tanah Grogot', 'sinyal_4g' => 'Baik Sekali'],
    ['kab' => 'Kabupaten Paser', 'nama' => 'Masjid Agung Nurul Falah', 'kategori' => 'Pusat Ibadah & Komunitas', 'kecamatan' => 'Tanah Grogot', 'sinyal_4g' => 'Baik Sekali'],
    ['kab' => 'Kabupaten Paser', 'nama' => 'SMA Muhammadiyah Tanah Grogot', 'kategori' => 'Pusat Pendidikan', 'kecamatan' => 'Tanah Grogot', 'sinyal_4g' => 'Baik Sekali'],
    ['kab' => 'Kabupaten Paser', 'nama' => 'Area Kuliner Jl. Sultan Ibrahim', 'kategori' => 'Perekonomian & UMKM', 'kecamatan' => 'Tanah Grogot', 'sinyal_4g' => 'Baik Sekali'],
    
    // Kab. Penajam Paser Utara & Kawasan Inti IKN (5 POI - SPT 78)
    ['kab' => 'Kab. Penajam Paser Utara', 'nama' => 'Pelabuhan Ferry Penajam', 'kategori' => 'Transportasi Penyeberangan', 'kecamatan' => 'Penajam', 'sinyal_4g' => 'Baik Sekali'],
    ['kab' => 'Kawasan Inti IKN Nusantara', 'nama' => 'Area Rusun ASN IKN', 'kategori' => 'Kawasan Hunian ASN & Hankam', 'kecamatan' => 'Sepaku (KIPP IKN)', 'sinyal_4g' => 'Baik Sekali'],
    ['kab' => 'Kawasan Inti IKN Nusantara', 'nama' => 'Area Perkantoran IKN', 'kategori' => 'Pusat Pemerintahan Nasional', 'kecamatan' => 'Sepaku (KIPP IKN)', 'sinyal_4g' => 'Baik Sekali'],
    ['kab' => 'Kawasan Inti IKN Nusantara', 'nama' => 'Area Nusantara Park', 'kategori' => 'Pusat Publik & Ruang Terbuka', 'kecamatan' => 'Sepaku (KIPP IKN)', 'sinyal_4g' => 'Baik Sekali'],
    ['kab' => 'Kawasan Inti IKN Nusantara', 'nama' => 'Area Perkantoran Kemenko IKN', 'kategori' => 'Pusat Pemerintahan Kemenko', 'kecamatan' => 'Sepaku (KIPP IKN)', 'sinyal_4g' => 'Baik Sekali'],
    
    // Kabupaten Kutai Barat (4 POI - SPT 104)
    ['kab' => 'Kabupaten Kutai Barat', 'nama' => 'RSUD Harapan Insan Sendawar', 'kategori' => 'Fasilitas Kesehatan Utama', 'kecamatan' => 'Sekolaq Joleq', 'sinyal_4g' => 'Baik Sekali'],
    ['kab' => 'Kabupaten Kutai Barat', 'nama' => 'Al-Muttaqin Islamic Center', 'kategori' => 'Pusat Ibadah & Sosial', 'kecamatan' => 'Barong Tongkok', 'sinyal_4g' => 'Baik Sekali'],
    ['kab' => 'Kabupaten Kutai Barat', 'nama' => 'Pelabuhan Tering', 'kategori' => 'Transportasi Sungai & Logistik', 'kecamatan' => 'Tering', 'sinyal_4g' => 'Baik'],
    ['kab' => 'Kabupaten Kutai Barat', 'nama' => 'Business Center Barong Tongkok', 'kategori' => 'Kawasan Bisnis & UMKM', 'kecamatan' => 'Barong Tongkok', 'sinyal_4g' => 'Baik Sekali'],
    
    // Kota Bontang (5 POI - SPT 24)
    ['kab' => 'Kota Bontang', 'nama' => 'Pelabuhan Loktuan', 'kategori' => 'Transportasi Laut & Logistik', 'kecamatan' => 'Bontang Utara', 'sinyal_4g' => 'Baik Sekali'],
    ['kab' => 'Kota Bontang', 'nama' => 'Kantor Walikota Bontang', 'kategori' => 'Pusat Pemerintahan', 'kecamatan' => 'Bontang Selatan', 'sinyal_4g' => 'Baik Sekali'],
    ['kab' => 'Kota Bontang', 'nama' => 'RSUD Taman Husada Bontang', 'kategori' => 'Fasilitas Kesehatan Utama', 'kecamatan' => 'Bontang Barat', 'sinyal_4g' => 'Baik Sekali'],
    ['kab' => 'Kota Bontang', 'nama' => 'Ramayana Mall Bontang', 'kategori' => 'Pusat Perbelanjaan & Niaga', 'kecamatan' => 'Bontang Utara', 'sinyal_4g' => 'Baik'],
    ['kab' => 'Kota Bontang', 'nama' => 'Kawasan Wisata Pantai Berbas', 'kategori' => 'Destinasi Pariwisata', 'kecamatan' => 'Bontang Selatan', 'sinyal_4g' => 'Baik Sekali'],
    
    // Kabupaten Kutai Timur (3 POI - SPT 24)
    ['kab' => 'Kabupaten Kutai Timur', 'nama' => 'Perkantoran Bukit Pelangi Sangatta', 'kategori' => 'Pusat Pemerintahan Daerah', 'kecamatan' => 'Sangatta Utara', 'sinyal_4g' => 'Baik Sekali'],
    ['kab' => 'Kabupaten Kutai Timur', 'nama' => 'RSUD Kudungga Sangatta', 'kategori' => 'Fasilitas Kesehatan Utama', 'kecamatan' => 'Sangatta Utara', 'sinyal_4g' => 'Baik Sekali'],
    ['kab' => 'Kabupaten Kutai Timur', 'nama' => 'Pasar Induk Sangatta', 'kategori' => 'Pusat Perdagangan & UMKM', 'kecamatan' => 'Sangatta Utara', 'sinyal_4g' => 'Baik Sekali'],
    
    // Kabupaten Kutai Kartanegara (3 POI - SPT 57)
    ['kab' => 'Kabupaten Kutai Kartanegara', 'nama' => 'Taman Tanjong Tenggarong', 'kategori' => 'Ruang Terbuka Hijau & Wisata', 'kecamatan' => 'Tenggarong', 'sinyal_4g' => 'Baik Sekali'],
    ['kab' => 'Kabupaten Kutai Kartanegara', 'nama' => 'Kantor Bupati Kutai Kartanegara', 'kategori' => 'Pusat Pemerintahan Daerah', 'kecamatan' => 'Tenggarong', 'sinyal_4g' => 'Baik Sekali'],
    ['kab' => 'Kabupaten Kutai Kartanegara', 'nama' => 'RSUD Aji Muhammad Parikesit', 'kategori' => 'Fasilitas Kesehatan Utama', 'kecamatan' => 'Tenggarong Seberang', 'sinyal_4g' => 'Baik Sekali']
];

// Auto-sync PK.8 dengan data resmi Balmon Samarinda 2026 jika belum tersinkronisasi
if ($selectedCode === 'PK.8' && $selectedYear === 2026) {
    try {
        $pdo->prepare("
            UPDATE perjanjian_kinerja SET 
                realization = 100.0, 
                target_annual = 100.0,
                unit = '% Kab/Kota',
                notes = 'Realisasi s.d. Oktober 2026: 100.0% (Target: 100% / 8 Kab/Kota wilayah kerja). Telah terlaksana pengukuran Drive Test & Static Test di 8 Kabupaten/Kota (Samarinda, Balikpapan, Kukar, Bontang, PPU/IKN, Kutim, Berau, Paser) serta validasi integrasi PMT Komdigi.' 
            WHERE code = 'PK.8' AND year = ?
        ")->execute([$selectedYear]);
        $activePk['realization'] = 100.0;
        $activePk['target_annual'] = 100.0;
    } catch (\Exception $e) {}
}

// Auto-sync PK.1 dengan data resmi Balmon Samarinda 2026 (Rekapitulasi Bulanan Capaian PK Monitoring Penggunaan SFR)
if ($selectedCode === 'PK.1' && $selectedYear === 2026) {
    try {
        $pdo->prepare("
            UPDATE perjanjian_kinerja SET 
                realization = 100.0, 
                target_annual = 80.0,
                unit = '%',
                notes = 'Realisasi kumulatif s.d. Oktober 2026: 100.0% (10 dari 10 Kab/Kota di Kalimantan Timur telah termonitor, 1.913 ISR dari target 1.312 ISR, 5.831 pengguna teridentifikasi, 0 temuan sanksi).' 
            WHERE code = 'PK.1' AND year = ?
        ")->execute([$selectedYear]);
        $activePk['realization'] = 100.0;
        $activePk['target_annual'] = 80.0;
    } catch (\Exception $e) {}
}

// Ambil Rekap Bulanan dari tabel pk_monthly_rekap
$stmtMonthly = $pdo->prepare("
    SELECT * FROM pk_monthly_rekap 
    WHERE pk_code = ? AND year = ? 
    ORDER BY month_num ASC
");
$stmtMonthly->execute([$selectedCode, $selectedYear]);
$monthlyRecords = $stmtMonthly->fetchAll();

// Mapping record bulanan (1 - 12)
$monthlyMap = [];
foreach ($monthlyRecords as $row) {
    $monthlyMap[$row['month_num']] = $row;
}

// Nama-nama bulan
$monthNames = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];

$monthShort = [
    1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
    5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Ags',
    9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
];

$pctTarget = (float)$activePk['target_annual'] > 0 ? round(((float)$activePk['realization'] / (float)$activePk['target_annual']) * 100, 1) : 0;

// ============================================================
// DATA KHUSUS RESMI PK.1: MONITORING SFR DI KABUPATEN/KOTA
// ============================================================
$wilayahKerjaList = [
    ['name' => 'Samarinda', 'status' => 'termonitor', 'since' => 'Maret 2026', 'icon' => 'apartment', 'type' => 'Kota'],
    ['name' => 'Balikpapan', 'status' => 'termonitor', 'since' => 'Maret 2026', 'icon' => 'location_city', 'type' => 'Kota'],
    ['name' => 'Bontang', 'status' => 'termonitor', 'since' => 'Februari 2026', 'icon' => 'factory', 'type' => 'Kota'],
    ['name' => 'Kutai Kartanegara', 'status' => 'termonitor', 'since' => 'Februari 2026', 'icon' => 'domain', 'type' => 'Kabupaten'],
    ['name' => 'Kutai Barat', 'status' => 'termonitor', 'since' => 'Februari 2026', 'icon' => 'terrain', 'type' => 'Kabupaten'],
    ['name' => 'Paser', 'status' => 'termonitor', 'since' => 'Maret 2026', 'icon' => 'nature_people', 'type' => 'Kabupaten'],
    ['name' => 'Kutai Timur', 'status' => 'termonitor', 'since' => 'April 2026', 'icon' => 'forest', 'type' => 'Kabupaten'],
    ['name' => 'Berau', 'status' => 'termonitor', 'since' => 'Juni 2026', 'icon' => 'sailing', 'type' => 'Kabupaten'],
    ['name' => 'Penajam Paser Utara', 'status' => 'termonitor', 'since' => 'Agustus 2026', 'icon' => 'foundation', 'type' => 'Kabupaten'],
    ['name' => 'Mahakam Ulu', 'status' => 'termonitor', 'since' => 'Oktober 2026', 'icon' => 'water', 'type' => 'Kabupaten']
];

$wilayahTermonitorCount = 0;
foreach ($wilayahKerjaList as $w) {
    if ($w['status'] === 'termonitor') $wilayahTermonitorCount++;
}
$wilayahBelumCount = count($wilayahKerjaList) - $wilayahTermonitorCount;
$wilayahPct = ($wilayahTermonitorCount / count($wilayahKerjaList)) * 100;

$pk1MonthlyDetails = [
    1 => [
        'kab_count' => 0,
        'kab_list' => 'Belum ada kegiatan monitoring lapangan pada bulan Januari',
        'isr' => 0,
        'users' => 0,
        'capaian_pct' => 0.0,
        'sanksi' => 0,
        'signer' => 'Warko, S.Kom, M.Si',
        'signer_title' => 'Kepala Balai Monitor SFR Kelas I Samarinda',
        'report_no' => 'Laporan Capaian PK SFR Januari 2026',
        'report_date' => '31 Januari 2026'
    ],
    2 => [
        'kab_count' => 3,
        'kab_list' => 'Kutai Kartanegara, Kutai Barat dan Kota Bontang',
        'isr' => 1004,
        'users' => 1300,
        'capaian_pct' => 30.0,
        'sanksi' => 0,
        'signer' => 'Warko, S.Kom, M.Si',
        'signer_title' => 'Kepala Balai Monitor SFR Kelas I Samarinda',
        'report_no' => 'Laporan Capaian PK SFR Februari 2026',
        'report_date' => '28 Februari 2026'
    ],
    3 => [
        'kab_count' => 6,
        'kab_list' => 'Kutai Kartanegara, Kutai Barat, Kota Bontang, Kota Balikpapan, Kota Samarinda dan Paser',
        'isr' => 1174,
        'users' => 3164,
        'capaian_pct' => 60.0,
        'sanksi' => 0,
        'signer' => 'Warko, S.Kom, M.Si',
        'signer_title' => 'Kepala Balai Monitor SFR Kelas I Samarinda',
        'report_no' => 'Laporan Capaian PK SFR Maret 2026',
        'report_date' => '31 Maret 2026'
    ],
    4 => [
        'kab_count' => 7,
        'kab_list' => 'Kutai Kartanegara, Kutai Barat, Kota Bontang, Kota Balikpapan, Kota Samarinda, Paser dan Kutai Timur',
        'isr' => 1614,
        'users' => 3931,
        'capaian_pct' => 70.0,
        'sanksi' => 0,
        'signer' => 'Warko, S.Kom, M.Si',
        'signer_title' => 'Kepala Balai Monitor SFR Kelas I Samarinda',
        'report_no' => 'Laporan Capaian PK SFR April 2026',
        'report_date' => '30 April 2026'
    ],
    5 => [
        'kab_count' => 7,
        'kab_list' => 'Kutai Kartanegara, Kutai Barat, Kota Bontang, Kota Balikpapan, Kota Samarinda, Paser dan Kutai Timur',
        'isr' => 1614,
        'users' => 4127,
        'capaian_pct' => 70.0,
        'sanksi' => 0,
        'signer' => 'Widhy Baskoro S.T',
        'signer_title' => 'Plh. Kepala Balai Monitor SFR Kelas I Samarinda',
        'report_no' => 'Laporan Capaian PK SFR Mei 2026',
        'report_date' => '31 Mei 2026'
    ],
    6 => [
        'kab_count' => 8,
        'kab_list' => 'Kutai Kartanegara, Kutai Barat, Kota Bontang, Kota Balikpapan, Kota Samarinda, Paser, Kutai Timur dan Berau',
        'isr' => 1857,
        'users' => 4630,
        'capaian_pct' => 80.0,
        'sanksi' => 0,
        'signer' => 'Widhy Baskoro S.T',
        'signer_title' => 'Plh. Kepala Balai Monitor SFR Kelas I Samarinda',
        'report_no' => 'Laporan Capaian PK SFR No. 441/BALMON.64/SP.02.10/06/2026',
        'report_date' => '30 Juni 2026'
    ],
    7 => [
        'kab_count' => 8,
        'kab_list' => 'Kutai Kartanegara, Kutai Barat, Kota Bontang, Kota Balikpapan, Kota Samarinda, Paser, Kutai Timur dan Berau',
        'isr' => 1857,
        'users' => 4986,
        'capaian_pct' => 80.0,
        'sanksi' => 0,
        'signer' => 'Widhy Baskoro S.T',
        'signer_title' => 'Plh. Kepala Balai Monitor SFR Kelas I Samarinda',
        'report_no' => 'Laporan Capaian PK SFR No. 512/BALMON.64/SP.02.10/07/2026',
        'report_date' => '31 Juli 2026'
    ],
    8 => [
        'kab_count' => 8,
        'kab_list' => 'Kutai Kartanegara, Kutai Barat, Kota Bontang, Kota Balikpapan, Kota Samarinda, Paser, Kutai Timur dan Berau',
        'isr' => 1857,
        'users' => 5178,
        'capaian_pct' => 80.0,
        'sanksi' => 0,
        'signer' => 'Widhy Baskoro S.T',
        'signer_title' => 'Plh. Kepala Balai Monitor SFR Kelas I Samarinda',
        'report_no' => 'Laporan Capaian PK SFR No. 594/BALMON.64/SP.02.10/08/2026',
        'report_date' => '31 Agustus 2026'
    ],
    9 => [
        'kab_count' => 9,
        'kab_list' => 'Kutai Kartanegara, Kutai Barat, Kota Bontang, Kota Balikpapan, Kota Samarinda, Paser, Kutai Timur, Berau dan Penajam Paser Utara',
        'isr' => 1900,
        'users' => 5572,
        'capaian_pct' => 90.0,
        'sanksi' => 0,
        'signer' => 'Widhy Baskoro S.T',
        'signer_title' => 'Plh. Kepala Balai Monitor SFR Kelas I Samarinda',
        'report_no' => 'Laporan Capaian PK SFR No. 678/BALMON.64/SP.02.10/09/2026',
        'report_date' => '30 September 2026'
    ],
    10 => [
        'kab_count' => 10,
        'kab_list' => 'Kutai Kartanegara, Kutai Barat, Kota Bontang, Kota Balikpapan, Kota Samarinda, Paser, Kutai Timur, Berau, Penajam Paser Utara dan Mahakam Ulu',
        'isr' => 1913,
        'users' => 5831,
        'capaian_pct' => 100.0,
        'sanksi' => 0,
        'signer' => 'Widhy Baskoro S.T',
        'signer_title' => 'Plh. Kepala Balai Monitor SFR Kelas I Samarinda',
        'report_no' => 'Laporan Capaian PK SFR No. 742/BALMON.64/SP.02.10/10/2026',
        'report_date' => '31 Oktober 2026',
        'status' => 'achieved'
    ],
    11 => [
        'kab_count' => null,
        'kab_list' => 'Menunggu pelaksanaan observasi spektrum frekuensi radio bulan berjalan',
        'isr' => null,
        'users' => null,
        'capaian_pct' => null,
        'sanksi' => 0,
        'signer' => '-',
        'signer_title' => 'Menunggu Pelaksanaan',
        'report_no' => 'Menunggu Laporan Bulan Berjalan',
        'report_date' => 'Tahun 2026',
        'status' => 'pending'
    ],
    12 => [
        'kab_count' => null,
        'kab_list' => 'Menunggu pelaksanaan observasi spektrum frekuensi radio bulan berjalan',
        'isr' => null,
        'users' => null,
        'capaian_pct' => null,
        'sanksi' => 0,
        'signer' => '-',
        'signer_title' => 'Menunggu Pelaksanaan',
        'report_no' => 'Menunggu Laporan Bulan Berjalan',
        'report_date' => 'Tahun 2026',
        'status' => 'pending'
    ],
];

// Data 1 Tahun Penuh (Jan - Des) untuk Chart ISR dan Pengguna PK.1 (Okt - Des = null / menunggu bulan berjalan)
$pk1IsrChartData = [];
$pk1UsersChartData = [];
foreach ($pk1MonthlyDetails as $mNum => $d) {
    $pk1IsrChartData[] = [
        'x' => $monthShort[$mNum],
        'y' => ($d['isr'] !== null) ? (int)$d['isr'] : null
    ];
    $pk1UsersChartData[] = [
        'x' => $monthShort[$mNum],
        'y' => ($d['users'] !== null) ? (int)$d['users'] : null
    ];
}

// Data untuk Chart ApexCharts
$chartCategories = [];
$chartCapaianSeries = [];

foreach ($monthlyRecords as $row) {
    $mNum = (int)$row['month_num'];
    $chartCategories[] = $monthShort[$mNum];
    
    if ($selectedCode === 'PK.2') {
        $chartCapaianSeries[] = isset($pk2OfficialTable[$mNum]) ? (float)$pk2OfficialTable[$mNum]['pk_pct'] : (float)$row['cumulative_pct'];
    } elseif ($selectedCode === 'PK.3') {
        $chartCapaianSeries[] = isset($pk3OfficialTable[$mNum]) ? (float)$pk3OfficialTable[$mNum]['cum_pct'] : (float)$row['cumulative_pct'];
    } elseif ($selectedCode === 'PK.6') {
        $chartCapaianSeries[] = isset($pk6OfficialTable[$mNum]) && $pk6OfficialTable[$mNum]['sla_gabungan'] > 0 ? (float)$pk6OfficialTable[$mNum]['sla_gabungan'] : null;
    } elseif ($selectedCode === 'PK.7') {
        $chartCapaianSeries[] = isset($pk7OfficialTable[$mNum]) ? (float)$pk7OfficialTable[$mNum]['cum_pct'] : (float)$row['cumulative_pct'];
    } elseif ($selectedCode === 'PK.8') {
        $chartCapaianSeries[] = isset($pk8OfficialTable[$mNum]) ? (float)$pk8OfficialTable[$mNum]['cum_pct'] : (float)$row['cumulative_pct'];
    } else {
        $chartCapaianSeries[] = (float)$row['cumulative_pct'];
    }
}

// Data Spotlight / Stat Cards Bulan Terpilih
if ($selectedMonth > 0 && isset($monthlyMap[$selectedMonth])) {
    $currentStat = $monthlyMap[$selectedMonth];
    $activeMonthName = $monthNames[$selectedMonth];
    $activeInfoLabel = "Pelaksanaan Bulan " . $activeMonthName . " {$selectedYear}";
} else {
    // Mode Semua Bulan (Overview)
    $activeMonthName = ($selectedCode === 'PK.3') 
        ? "Kumulatif TA 2026" 
        : (($selectedCode === 'PK.6') 
            ? "Kumulatif s.d. Mei" 
            : (($selectedCode === 'PK.7') 
                ? "Kumulatif s.d. Oktober" 
                : (($selectedCode === 'PK.8') 
                    ? "Kumulatif s.d. Oktober" 
                    : "Kumulatif s.d. September")));

    $activeInfoLabel = ($selectedCode === 'PK.2') 
        ? "Rekapitulasi Kumulatif s.d. Bulan September {$selectedYear} (91.82%)" 
        : (($selectedCode === 'PK.3')
            ? "Rekapitulasi Kinerja Penanganan Gangguan SFR TA {$selectedYear} (100.0% - 2 Aduan Selesai Tuntas)"
            : (($selectedCode === 'PK.4')
                ? "Rekapitulasi Kumulatif s.d. Bulan September {$selectedYear} (100.0% - 1.052 Unit di 8 Kab/Kota)"
                : (($selectedCode === 'PK.6')
                    ? "Rekapitulasi Kumulatif s.d. Bulan Mei {$selectedYear} (92.25% SLA - 5 Stasiun Monitor)"
                    : (($selectedCode === 'PK.7')
                        ? "Rekapitulasi Kumulatif s.d. Bulan Oktober {$selectedYear} (4 Surat Tagihan Denda - Rp 201.258.400)"
                        : (($selectedCode === 'PK.8')
                            ? "Rekapitulasi Kumulatif s.d. Bulan Oktober {$selectedYear} (100.0% - 8 dari 8 Kab/Kota Terukur)"
                            : "Rekapitulasi Kumulatif s.d. Bulan Oktober {$selectedYear} (100.0% - 1.913 ISR)")))));
}

// ============================================================
// DYNAMIC COMPONENT / PARAMETER DATA BERDASARKAN FILTER BULAN
// ============================================================
if ($selectedCode === 'PK.1') {
    if ($selectedMonth > 0 && isset($pk1MonthlyDetails[$selectedMonth])) {
        $p1 = $pk1MonthlyDetails[$selectedMonth];
        $isPendingMonth = ($p1['isr'] === null);

        if ($isPendingMonth) {
            $p1KabCount = 0;
            $p1KabPct = 0.0;
            $p1KabList = 'Menunggu pelaksanaan observasi spektrum frekuensi radio bulan berjalan';
            $p1Pita = 0;
            $p1Isr = 0;
            $p1IsrPct = 0.0;
            $p1Users = 0;
            $p1Sanksi = 0;
            $p1ReportNo = 'Menunggu Laporan Bulan Berjalan';
            $p1ReportDate = 'Tahun ' . $selectedYear;
            $p1Signer = '-';
            $p1SignerTitle = 'Dalam Pelaksanaan';
            $filterPeriodLabel = "Bulan " . $monthNames[$selectedMonth] . " {$selectedYear} (Menunggu Bulan Berjalan)";
        } else {
            $p1KabCount = (int)$p1['kab_count'];
            $p1KabPct = (float)$p1['capaian_pct'];
            $p1KabList = $p1['kab_list'];
            $p1Pita = ($selectedMonth >= 8) ? 18 : 15;
            $p1Isr = (int)$p1['isr'];
            $p1IsrPct = round(($p1Isr / 1312) * 100, 1);
            $p1Users = (int)$p1['users'];
            $p1Sanksi = (int)($p1['sanksi'] ?? 0);
            $p1ReportNo = $p1['report_no'];
            $p1ReportDate = $p1['report_date'];
            $p1Signer = $p1['signer'];
            $p1SignerTitle = $p1['signer_title'];
            $filterPeriodLabel = "Bulan " . $monthNames[$selectedMonth] . " {$selectedYear} (Capaian: {$p1KabPct}% - " . number_format($p1Isr, 0, ',', '.') . " ISR)";
        }
    } else {
        // Mode Akumulatif s.d. Oktober 2026 (Bulan terakhir terealisasi)
        $isPendingMonth = false;
        $p1KabCount = 10;
        $p1KabPct = 100.0;
        $p1KabList = 'Kutai Kartanegara, Kutai Barat, Kota Bontang, Kota Balikpapan, Kota Samarinda, Paser, Kutai Timur, Berau, Penajam Paser Utara dan Mahakam Ulu';
        $p1Pita = 15;
        $p1Isr = 1913;
        $p1IsrPct = round((1913 / 1312) * 100, 1);
        $p1Users = 5831;
        $p1Sanksi = 0;
        $p1ReportNo = 'Rekapitulasi Kumulatif s.d. Oktober (ROL)';
        $p1ReportDate = '31 Oktober ' . $selectedYear;
        $p1Signer = 'Widhy Baskoro S.T';
        $p1SignerTitle = 'Plh. Kepala Balai Monitor SFR Kelas I Samarinda';
        $filterPeriodLabel = "Akumulatif s.d. Oktober {$selectedYear} (100% - 1.913 ISR)";
    }
} elseif ($selectedCode === 'PK.2') {
    if ($selectedMonth > 0 && isset($pk2OfficialTable[$selectedMonth])) {
        $p2 = $pk2OfficialTable[$selectedMonth];
        $p2FmCapaian = (int)$p2['fm_capaian'];
        $p2FmPct = (float)$p2['fm_pct'];
        $p2TvCapaian = (int)$p2['tv_capaian'];
        $p2TvPct = (float)$p2['tv_pct'];
        $p2RemoteCapaian = (int)$p2['remote_capaian'];
        $p2RemotePct = (float)$p2['remote_pct'];
        $p2ShelterCapaian = (int)$p2['shelter_capaian'];
        $p2ShelterPct = (float)$p2['shelter_pct'];
        $p2TotalStn = (int)$p2['total_capaian'];
        $p2PkPct = (float)$p2['pk_pct'];
        $filterPeriodLabel = "Bulan " . $monthNames[$selectedMonth] . " {$selectedYear} (Capaian: " . number_format($p2PkPct, 2) . "% - " . number_format($p2TotalStn, 0, ',', '.') . " Stn)";
    } else {
        // Akumulatif s.d. September
        $p2FmCapaian = 50;
        $p2FmPct = 100.00;
        $p2TvCapaian = 17;
        $p2TvPct = 94.44;
        $p2RemoteCapaian = 1791;
        $p2RemotePct = 87.25;
        $p2ShelterCapaian = 330;
        $p2ShelterPct = 125.86;
        $p2TotalStn = 2188;
        $p2PkPct = 91.82;
        $filterPeriodLabel = "Akumulatif s.d. September {$selectedYear} (91.82% - 2.188 Stn)";
    }
} else {
    if ($selectedMonth > 0 && isset($monthlyMap[$selectedMonth])) {
        $filterPeriodLabel = "Bulan " . $monthNames[$selectedMonth] . " {$selectedYear} ({$monthlyMap[$selectedMonth]['cumulative_pct']}%)";
    } else {
        $filterPeriodLabel = "Akumulatif Tahunan {$selectedYear} ({$activePk['realization']}{$activePk['unit']})";
    }
}

// ============================================================
// DATA CLIENT-SIDE UNTUK PERGANTIAN BULAN INSTAN REALTIME (0ms)
// ============================================================
$pkRealtimeData = [];

if ($selectedCode === 'PK.1') {
    // Month 0 (Akumulatif s.d. September)
    $pkRealtimeData[0] = [
        'period_label' => "Akumulatif s.d. Oktober {$selectedYear} (100% - 1.913 ISR)",
        'section_title' => "4 Parameter Kunci Evaluasi Monitoring SFR (Akumulatif s.d. Oktober)",
        'section_subtitle' => "Realisasi s.d. Oktober {$selectedYear}: <strong>10 dari 10 Kab/Kota (100%), 1.913 ISR</strong>",
        'param1_badge_class' => 'bg-success text-white',
        'param1_badge_text' => '<i class="fa fa-check me-1"></i>Tercapai 100%',
        'param1_value' => '10 / 10 <small class="fs-11 text-muted">Kab/Kota</small>',
        'param1_title' => '100% Kab/Kota Termonitor',
        'param1_desc' => 'Kutai Kartanegara, Kutai Barat, Kota Bontang, Kota Balikpapan, Kota Samarinda, Paser, Kutai Timur, Berau, Penajam Paser Utara dan Mahakam Ulu',
        'param2_badge_class' => 'bg-success text-white',
        'param2_badge_text' => '145.8%',
        'param2_value' => '1.913 <small class="fs-11 text-muted">/ 1.312 ISR</small>',
        'param2_value_class' => 'text-success',
        'param2_title' => 'Target Terlampaui',
        'param2_title_class' => 'text-success',
        'param3_badge_class' => 'bg-success text-white',
        'param3_badge_text' => '<i class="fa fa-check me-1"></i>100%',
        'param3_value' => '5.831 <small class="fs-11 text-muted">Pengguna</small>',
        'param3_title' => '100% Teridentifikasi',
        'param4_badge_class' => 'bg-success text-white',
        'param4_badge_text' => '<i class="fa fa-shield me-1"></i>Tertib',
        'param4_value' => '0 <small class="fs-11 text-muted">Pelanggaran</small>',
        'strip_html' => '',
        'chart_isr_badge' => '<span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 fs-10 px-2 py-1"><i class="fa fa-arrow-up me-1"></i>s.d. Oktober: 1.913 ISR (145.8% - Target Terlampaui)</span>',
        'chart_users_badge' => '<span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 fs-10 px-2 py-1"><i class="fa fa-users me-1"></i>s.d. Oktober: 5.831 Pengguna Terdata</span>'
    ];

    for ($m = 1; $m <= 12; $m++) {
        $p = $pk1MonthlyDetails[$m] ?? null;
        if (!$p) continue;
        $mName = $monthNames[$m];
        $isPending = ($p['isr'] === null);

        if ($isPending) {
            $pkRealtimeData[$m] = [
                'period_label' => "Bulan {$mName} {$selectedYear} (Menunggu Bulan Berjalan)",
                'section_title' => "4 Parameter Kunci Evaluasi Monitoring SFR (Bulan {$mName})",
                'section_subtitle' => '<span class="text-warning fw-semibold"><i class="fa fa-clock me-1"></i>Menunggu pelaksanaan bulan berjalan</span>',
                'param1_badge_class' => 'bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25',
                'param1_badge_text' => '<i class="fa fa-clock me-1"></i>Menunggu',
                'param1_value' => '- <small class="fs-11 text-muted">/ 10 Kab/Kota</small>',
                'param1_title' => 'Menunggu Bulan Berjalan',
                'param1_desc' => $p['kab_list'],
                'param2_badge_class' => 'bg-light text-muted border',
                'param2_badge_text' => 'Menunggu',
                'param2_value' => '- <small class="fs-11 text-muted">/ 1.312 ISR</small>',
                'param2_value_class' => 'text-muted',
                'param2_title' => 'Menunggu Realisasi',
                'param2_title_class' => 'text-muted',
                'param3_badge_class' => 'bg-light text-muted border',
                'param3_badge_text' => 'Menunggu',
                'param3_value' => '- <small class="fs-11 text-muted">Pengguna</small>',
                'param3_title' => 'Menunggu Realisasi',
                'param4_badge_class' => 'bg-light text-muted border',
                'param4_badge_text' => 'Menunggu',
                'param4_value' => '-',
                'strip_html' => '',
                'chart_isr_badge' => '<span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 fs-10 px-2 py-1"><i class="fa fa-clock me-1"></i>' . htmlspecialchars($mName) . ': Menunggu Bulan Berjalan</span>',
                'chart_users_badge' => '<span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 fs-10 px-2 py-1"><i class="fa fa-clock me-1"></i>' . htmlspecialchars($mName) . ': Menunggu Bulan Berjalan</span>'
            ];
        } else {
            $pIsr = (int)$p['isr'];
            $pIsrPct = round(($pIsr / 1312) * 100, 1);
            $pUsers = (int)$p['users'];
            $pKabCount = (int)$p['kab_count'];
            $pKabPct = (float)$p['capaian_pct'];

            $pkRealtimeData[$m] = [
                'period_label' => "Bulan {$mName} {$selectedYear} (Capaian: {$pKabPct}% - " . number_format($pIsr, 0, ',', '.') . " ISR)",
                'section_title' => "4 Parameter Kunci Evaluasi Monitoring SFR (Bulan {$mName})",
                'section_subtitle' => "Capaian: {$pKabPct}% (Target UPT: 80%)",
                'param1_badge_class' => ($pKabPct >= 80) ? 'bg-success text-white' : 'bg-primary text-white',
                'param1_badge_text' => ($pKabPct >= 80) ? '<i class="fa fa-check me-1"></i>Tercapai' : 'Progres',
                'param1_value' => "{$pKabCount} / 10 <small class=\"fs-11 text-muted\">Kab/Kota</small>",
                'param1_title' => "{$pKabPct}% Kab/Kota Termonitor",
                'param1_desc' => $p['kab_list'],
                'param2_badge_class' => ($pIsrPct >= 100) ? 'bg-success text-white' : 'bg-primary text-white',
                'param2_badge_text' => "{$pIsrPct}%",
                'param2_value' => number_format($pIsr, 0, ',', '.') . ' <small class="fs-11 text-muted">/ 1.312 ISR</small>',
                'param2_value_class' => 'text-success',
                'param2_title' => ($pIsrPct >= 100) ? 'Target Terlampaui' : 'Progres Target',
                'param2_title_class' => 'text-success',
                'param3_badge_class' => 'bg-success text-white',
                'param3_badge_text' => '<i class="fa fa-check me-1"></i>100%',
                'param3_value' => number_format($pUsers, 0, ',', '.') . ' <small class="fs-11 text-muted">Pengguna</small>',
                'param3_title' => '100% Teridentifikasi',
                'param4_badge_class' => 'bg-success text-white',
                'param4_badge_text' => '<i class="fa fa-shield me-1"></i>Tertib',
                'param4_value' => '0 <small class="fs-11 text-muted">Pelanggaran</small>',
                'strip_html' => '',
                'chart_isr_badge' => '<span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 fs-10 px-2 py-1"><i class="fa fa-arrow-up me-1"></i>' . htmlspecialchars($mName) . ': ' . number_format($pIsr, 0, ',', '.') . ' ISR (' . round(($pIsr / 1312) * 100, 1) . '%)</span>',
                'chart_users_badge' => '<span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 fs-10 px-2 py-1"><i class="fa fa-users me-1"></i>' . htmlspecialchars($mName) . ': ' . number_format($pUsers, 0, ',', '.') . ' Pengguna</span>'
            ];
        }
    }
} elseif ($selectedCode === 'PK.2') {
    // PK.2
    $pkRealtimeData[0] = [
        'period_label' => "Akumulatif s.d. September {$selectedYear} (91.82% - 2.188 Stn)",
        'section_title' => "4 Komponen Sasaran Pemeriksaan Stasiun Radio (Akumulatif)",
        'section_subtitle' => 'Realisasi Kumulatif s.d. September ' . $selectedYear . ': <strong>2.188 Stasiun (91.82%)</strong>',
        'fm_capaian' => '50 / 50 <small class="fs-11 text-muted">Stasiun</small>',
        'fm_pct_text' => 'Radio FM Siaran (100.00%)',
        'fm_pct_val' => 100,
        'fm_badge' => '<i class="fa fa-check me-1"></i>100% Tercapai',
        'fm_badge_class' => 'bg-success text-white',
        'fm_desc' => 'Target 50 stasiun telah terpenuhi tuntas sejak bulan Juni 2026.',
        'tv_capaian' => '17 / 18 <small class="fs-11 text-muted">Stasiun</small>',
        'tv_pct_text' => 'TV Digital DVB-T2 (94.44%)',
        'tv_pct_val' => 94.44,
        'tv_badge' => '94.4% On-Track',
        'tv_badge_class' => 'bg-info text-white',
        'tv_desc' => 'Realisasi 17 dari target 18 stasiun TV Digital (sisa 1 stasiun).',
        'remote_capaian' => '1.791 / 2.053 <small class="fs-11 text-muted">Site</small>',
        'remote_pct_text' => 'Microwave Link Remote (87.25%)',
        'remote_pct_val' => 87.25,
        'remote_badge' => '87.3% On-Track',
        'remote_badge_class' => 'bg-primary text-white',
        'shelter_capaian' => '330 / 262 <small class="fs-11 text-muted">Shelter</small>',
        'shelter_pct_text' => 'Open Shelter (125.86%)',
        'shelter_pct_val' => 100,
        'shelter_badge' => '<i class="fa fa-arrow-up me-1"></i>125.9%',
        'shelter_badge_class' => 'bg-success text-white',
        'shelter_desc' => 'Melampaui target 262 shelter dengan surplus 68 shelter terinspeksi.',
        'strip_html' => ''
    ];

    for ($m = 1; $m <= 12; $m++) {
        $r = $pk2OfficialTable[$m] ?? null;
        if (!$r) continue;
        $mName = $monthNames[$m];
        $totalStn = (int)$r['total_capaian'];
        $pkPct = (float)$r['pk_pct'];
        $fmCap = (int)$r['fm_capaian'];
        $fmPct = (float)$r['fm_pct'];
        $tvCap = (int)$r['tv_capaian'];
        $tvPct = (float)$r['tv_pct'];
        $remCap = (int)$r['remote_capaian'];
        $remPct = (float)$r['remote_pct'];
        $shCap = (int)$r['shelter_capaian'];
        $shPct = (float)$r['shelter_pct'];

        $pkRealtimeData[$m] = [
            'period_label' => "Bulan {$mName} {$selectedYear} (Capaian: " . number_format($pkPct, 2) . "% - " . number_format($totalStn, 0, ',', '.') . " Stn)",
            'section_title' => "4 Komponen Sasaran Pemeriksaan Stasiun Radio (Bulan {$mName})",
            'section_subtitle' => 'Realisasi Bulan ' . $mName . ': <strong>' . number_format($totalStn, 0, ',', '.') . ' Stasiun (' . number_format($pkPct, 2) . '%)</strong>',
            'fm_capaian' => "{$fmCap} / 50 <small class=\"fs-11 text-muted\">Stasiun</small>",
            'fm_pct_text' => 'Radio FM Siaran (' . number_format($fmPct, 2) . '%)',
            'fm_pct_val' => min(100, $fmPct),
            'fm_badge' => ($fmPct >= 100) ? '<i class="fa fa-check me-1"></i>100% Tercapai' : number_format($fmPct, 1) . '%',
            'fm_badge_class' => ($fmPct >= 100) ? 'bg-success text-white' : 'bg-primary text-white',
            'fm_desc' => ($fmPct >= 100) ? 'Target 50 stasiun telah terpenuhi tuntas sejak bulan Juni 2026.' : 'Target tahunan 50 stasiun radio FM di wilayah kerja Kaltim.',
            'tv_capaian' => "{$tvCap} / 18 <small class=\"fs-11 text-muted\">Stasiun</small>",
            'tv_pct_text' => 'TV Digital DVB-T2 (' . number_format($tvPct, 2) . '%)',
            'tv_pct_val' => min(100, $tvPct),
            'tv_badge' => ($tvPct >= 100) ? '<i class="fa fa-check me-1"></i>100%' : number_format($tvPct, 1) . '% On-Track',
            'tv_badge_class' => ($tvPct >= 100) ? 'bg-success text-white' : 'bg-info text-white',
            'tv_desc' => "Realisasi {$tvCap} dari target 18 stasiun TV Digital (sisa " . max(0, 18 - $tvCap) . " stasiun).",
            'remote_capaian' => number_format($remCap, 0, ',', '.') . ' / 2.053 <small class="fs-11 text-muted">Site</small>',
            'remote_pct_text' => 'Microwave Link Remote (' . number_format($remPct, 2) . '%)',
            'remote_pct_val' => min(100, $remPct),
            'remote_badge' => ($remPct >= 100) ? '<i class="fa fa-check me-1"></i>100%' : number_format($remPct, 1) . '% On-Track',
            'remote_badge_class' => ($remPct >= 100) ? 'bg-success text-white' : 'bg-primary text-white',
            'shelter_capaian' => number_format($shCap, 0, ',', '.') . ' / 262 <small class="fs-11 text-muted">Shelter</small>',
            'shelter_pct_text' => 'Open Shelter (' . number_format($shPct, 2) . '%)',
            'shelter_pct_val' => min(100, $shPct),
            'shelter_badge' => ($shPct >= 100) ? '<i class="fa fa-arrow-up me-1"></i>' . number_format($shPct, 1) . '%' : number_format($shPct, 1) . '%',
            'shelter_badge_class' => ($shPct >= 100) ? 'bg-success text-white' : 'bg-primary text-white',
            'shelter_desc' => ($shPct >= 100) ? 'Melampaui target 262 shelter dengan surplus ' . ($shCap - 262) . ' shelter terinspeksi.' : 'Pemeriksaan fisik shelter perangkat stasiun radio di lapangan.',
            'strip_html' => ''
        ];
    }
} elseif ($selectedCode === 'PK.3' && $selectedYear === 2026) {
    // PK.3: Penanganan Gangguan Frekuensi Radio
    $pkRealtimeData[0] = [
        'period_label' => "Akumulatif Tahunan {$selectedYear} (100.0% - 2 Kasus Selesai Tuntas)",
        'section_title' => "4 Parameter Kunci Evaluasi Penanganan Gangguan SFR (Akumulatif)",
        'section_subtitle' => 'Realisasi Kinerja TA ' . $selectedYear . ': <strong>100.0% Penyelesaian</strong> (2 dari 2 Aduan Selesai Tuntas)',
        'aduan_masuk' => '2 <small class="fs-11 text-muted">Aduan Resmi</small>',
        'aduan_badge' => '<i class="fa fa-file-shield me-1"></i>2 Aduan Masuk',
        'aduan_badge_class' => 'bg-danger text-white',
        'selesai_capaian' => '2 / 2 <small class="fs-11 text-muted">Kasus (100%)</small>',
        'selesai_badge' => '<i class="fa fa-check-circle me-1"></i>100% Bebas Gangguan',
        'selesai_badge_class' => 'bg-success text-white',
        'entitas_lindung' => '2 <small class="fs-11 text-muted">Badan Usaha</small>',
        'entitas_desc' => 'PT. Kideco Jaya Agung & PT. Multi Harapan Utama',
        'sla_capaian' => '< 24 Jam <small class="fs-11 text-muted">Respon</small>',
        'sla_badge' => '<i class="fa fa-bolt me-1"></i>100% SOP Terpenuhi',
        'sla_badge_class' => 'bg-success text-white',
        'strip_html' => ''
    ];

    for ($m = 1; $m <= 12; $m++) {
        $r = $pk3OfficialTable[$m] ?? null;
        if (!$r) continue;
        $mName = $monthNames[$m];
        if ($r['has_case']) {
            $cId = $r['case_id'];
            $caseData = $pk3OfficialCases[$cId - 1] ?? null;
            $pkRealtimeData[$m] = [
                'period_label' => "Bulan {$mName} {$selectedYear} (1 Kasus Selesai - 100%)",
                'section_title' => "4 Parameter Penanganan Gangguan SFR (Bulan {$mName})",
                'section_subtitle' => "Realisasi Bulan {$mName}: <strong>1 Aduan Masuk & 1 Selesai Tuntas (100.0%)</strong>",
                'aduan_masuk' => '1 <small class="fs-11 text-muted">Aduan Resmi</small>',
                'aduan_badge' => '<i class="fa fa-file-shield me-1"></i>1 Aduan',
                'aduan_badge_class' => 'bg-danger text-white',
                'selesai_capaian' => '1 / 1 <small class="fs-11 text-muted">Kasus (100%)</small>',
                'selesai_badge' => '<i class="fa fa-check-circle me-1"></i>Selesai Tuntas',
                'selesai_badge_class' => 'bg-success text-white',
                'entitas_lindung' => '1 <small class="fs-11 text-muted">Badan Usaha</small>',
                'entitas_desc' => $caseData['pelapor'] ?? 'Pemegang Hak ISR',
                'sla_capaian' => '< 24 Jam <small class="fs-11 text-muted">Respon</small>',
                'sla_badge' => '<i class="fa fa-bolt me-1"></i>SOP Terpenuhi',
                'sla_badge_class' => 'bg-success text-white',
                'strip_html' => ''
            ];
        } else {
            $pkRealtimeData[$m] = [
                'period_label' => "Bulan {$mName} {$selectedYear} (Nihil Aduan Gangguan)",
                'section_title' => "4 Parameter Penanganan Gangguan SFR (Bulan {$mName})",
                'section_subtitle' => '<span class="text-success fw-semibold"><i class="fa fa-shield-halved me-1"></i>Tidak ada kegiatan penanganan gangguan (Spektrum Kondusif)</span>',
                'aduan_masuk' => '0 <small class="fs-11 text-muted">Aduan</small>',
                'aduan_badge' => '<i class="fa fa-shield me-1"></i>Nihil Aduan',
                'aduan_badge_class' => 'bg-success text-white',
                'selesai_capaian' => '- <small class="fs-11 text-muted">Tidak Ada Kasus</small>',
                'selesai_badge' => 'Kondusif',
                'selesai_badge_class' => 'bg-light text-muted border',
                'entitas_lindung' => '- <small class="fs-11 text-muted">Nihil</small>',
                'entitas_desc' => 'Tidak ada laporan gangguan yang masuk',
                'sla_capaian' => 'Siaga 24 Jam <small class="fs-11 text-muted">Standby</small>',
                'sla_badge' => 'Siaga Reaksi Cepat',
                'sla_badge_class' => 'bg-info bg-opacity-10 text-info border border-info border-opacity-25',
                'strip_html' => ''
            ];
        }
    }
} else {
    // PK.3 - PK.8
    $pkRealtimeData[0] = [
        'period_label' => "Akumulatif Tahunan {$selectedYear} ({$activePk['realization']}{$activePk['unit']})"
    ];
    for ($m = 1; $m <= 12; $m++) {
        $mName = $monthNames[$m];
        $pct = isset($monthlyMap[$m]) ? $monthlyMap[$m]['cumulative_pct'] : 0;
        $pkRealtimeData[$m] = [
            'period_label' => "Bulan {$mName} {$selectedYear} ({$pct}%)"
        ];
    }
}

