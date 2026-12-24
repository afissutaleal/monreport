<?php
// export.php
require_once __DIR__ . '/includes/auth.php';
requireAuth();

$pdo = getDbConnection();
$currentUser = currentUser();

$catId = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;
$format = $_GET['format'] ?? 'view'; // 'excel', 'view'

$sql = "
    SELECT r.*, c.name as category_name, c.short_title,
           u.name as officer_name, u.nip as officer_nip,
           v.name as verifier_name
    FROM monitoring_reports r
    JOIN monitoring_categories c ON r.category_id = c.id
    JOIN users u ON r.user_id = u.id
    LEFT JOIN users v ON r.verified_by = v.id
    WHERE 1=1
";
$params = [];
if ($catId > 0) {
    $sql .= " AND r.category_id = ?";
    $params[] = $catId;
}
if ($catId == 3) {
    $sql .= " ORDER BY r.id ASC";
} else {
    $sql .= " ORDER BY r.date_monitored DESC";
}
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reports = $stmt->fetchAll();

if (!function_exists('getRadioFmFullRows')) {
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
                'ukur_lat' => $raw['ukur_lat'] ?? ($st['measure_lat'] ?? '-'),
                'ukur_lng' => $raw['ukur_lng'] ?? ($st['measure_lng'] ?? '-'),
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
}

if ($format === 'excel') {
    if ($catId == 3) {
        $filename = "Rekap_Hasil_Ukur_Radio_FM_Balmon_Samarinda_" . date('Ymd_His') . ".xls";
        header("Content-Type: application/vnd.ms-excel; charset=utf-8");
        header("Content-Disposition: attachment; filename=\"$filename\"");
        header("Pragma: no-cache");
        header("Expires: 0");

        echo "<table border='1'>";
        // Baris 1: 9 Kelompok Kategori Utama Sesuai Standar Kemkomdigi
        echo "<tr style='background-color:#1e3a8a; color:white; font-weight:bold; text-align:center;'>";
        echo "<th colspan='7'>IDENTITAS & ADMINISTRASI</th>";
        echo "<th colspan='7'>NAMA STASIUN RADIO SIARAN (STUDIO)</th>";
        echo "<th colspan='9'>LOKASI PEMANCAR (TX)</th>";
        echo "<th colspan='10'>SPESIFIKASI PEMANCAR (TX)</th>";
        echo "<th colspan='8'>ANTENA & FEEDER</th>";
        echo "<th colspan='11'>HASIL UKUR SPEKTRUM</th>";
        echo "<th colspan='6'>HARMONISA SPEKTRUM</th>";
        echo "<th colspan='11'>LOKASI AKTUAL & TITIK UKUR</th>";
        echo "<th colspan='3'>ALAT UKUR & STATUS</th>";
        echo "</tr>";

        // Baris 2: Seluruh 72 Nama Kolom Parameter Standar
        echo "<tr style='background-color:#f1f5f9; color:#1e293b; font-weight:bold; font-size:11px;'>";
        // 1. Administrasi (7)
        echo "<th>NO</th><th>ID</th><th>ISR NO</th><th>UPT</th><th>TANGGAL</th><th>PROVINSI</th><th>KAB/KOTA</th>";
        // 2. Studio (7)
        echo "<th>PENYELENGGARA</th><th>ALAMAT STUDIO</th><th>KELURAHAN</th><th>KECAMATAN</th><th>KOTA MADYA</th><th>TELP/FAX</th><th>E-MAIL</th>";
        // 3. Lokasi Tx (9)
        echo "<th>KOORDINAT TX</th><th>ALAMAT PEMANCAR</th><th>KELURAHAN</th><th>KECAMATAN</th><th>KOTA MADYA</th><th>TELP/FAX</th><th>TINGGI LOKASI</th><th>TINGGI GEDUNG</th><th>TINGGI MENARA</th>";
        // 4. Spek Tx (10)
        echo "<th>MERK</th><th>JENIS/TYPE</th><th>NOMOR SERI</th><th>NEGARA PEMBUAT</th><th>TAHUN PEMBUATAN</th><th>FREKUENSI ISR</th><th>KELAS EMISI</th><th>BANDWIDTH</th><th>KEDALAMAN MODULASI</th><th>MAX POWER</th>";
        // 5. Antena (8)
        echo "<th>JENIS ANTENA</th><th>POLARISASI</th><th>JUMLAH ELEMEN</th><th>GAIN</th><th>BEAM ANTENA/ARAH</th><th>JENIS KABEL</th><th>TYPE KABEL</th><th>PANJANG KABEL</th>";
        // 6. Hasil Ukur (11)
        echo "<th>KANAL</th><th>FREKUENSI TERUKUR</th><th>PERGESERAN</th><th>LEVEL</th><th>BANDWIDTH</th><th>FIELD STRENGTH</th><th>DAYA TERUKUR TX</th><th>KEDALAMAN MODULASI</th><th>DEVIASI FREKUENSI</th><th>ERP</th><th>OUTPUT MAX</th>";
        // 7. Harmonisa (6)
        echo "<th>FREKUENSI H1</th><th>LEVEL H1</th><th>FREKUENSI H2</th><th>LEVEL H2</th><th>FREKUENSI H3</th><th>LEVEL H3</th>";
        // 8. Titik Ukur (11)
        echo "<th>AKTUAL LONGITUDE</th><th>AKTUAL LATITUDE</th><th>AKTUAL ALAMAT</th><th>STUDIO TO TRANSMITTER (STL)</th><th>NO SPT</th><th>TGL SPT</th><th>JENIS SBK</th><th>KECAMATAN UKUR</th><th>JALAN TITIK UKUR</th><th>LATITUDE UKUR</th><th>LONGITUDE UKUR</th>";
        // 9. Alat & Status (3)
        echo "<th>MERK ALAT UKUR</th><th>TIPE ALAT UKUR</th><th>STATUS</th>";
        echo "</tr>";

        $stExportNo = 1;
        foreach ($reports as $r) {
            $rows = getRadioFmFullRows($r);
            foreach ($rows as $row) {
                $row['no'] = $stExportNo++;
                echo "<tr>";
                echo "<td>" . htmlspecialchars($row['no']) . "</td>";
                echo "<td>" . htmlspecialchars($row['id_sims']) . "</td>";
                echo "<td>" . htmlspecialchars($row['isr_no']) . "</td>";
                echo "<td>" . htmlspecialchars($row['upt']) . "</td>";
                echo "<td>" . htmlspecialchars($row['tanggal']) . "</td>";
                echo "<td>" . htmlspecialchars($row['provinsi']) . "</td>";
                echo "<td>" . htmlspecialchars($row['kab_kota']) . "</td>";

                echo "<td>" . htmlspecialchars($row['penyelenggara']) . "</td>";
                echo "<td>" . htmlspecialchars($row['studio_alamat']) . "</td>";
                echo "<td>" . htmlspecialchars($row['studio_kelurahan']) . "</td>";
                echo "<td>" . htmlspecialchars($row['studio_kecamatan']) . "</td>";
                echo "<td>" . htmlspecialchars($row['studio_kotamadya']) . "</td>";
                echo "<td>'" . htmlspecialchars($row['studio_telp']) . "</td>";
                echo "<td>" . htmlspecialchars($row['studio_email']) . "</td>";

                echo "<td>" . htmlspecialchars($row['tx_koordinat']) . "</td>";
                echo "<td>" . htmlspecialchars($row['tx_alamat']) . "</td>";
                echo "<td>" . htmlspecialchars($row['tx_kelurahan']) . "</td>";
                echo "<td>" . htmlspecialchars($row['tx_kecamatan']) . "</td>";
                echo "<td>" . htmlspecialchars($row['tx_kotamadya']) . "</td>";
                echo "<td>'" . htmlspecialchars($row['tx_telp']) . "</td>";
                echo "<td>" . htmlspecialchars($row['tx_tinggi_lokasi']) . "</td>";
                echo "<td>" . htmlspecialchars($row['tx_tinggi_gedung']) . "</td>";
                echo "<td>" . htmlspecialchars($row['tx_tinggi_menara']) . "</td>";

                echo "<td>" . htmlspecialchars($row['tx_merk']) . "</td>";
                echo "<td>" . htmlspecialchars($row['tx_type']) . "</td>";
                echo "<td>" . htmlspecialchars($row['tx_serial']) . "</td>";
                echo "<td>" . htmlspecialchars($row['tx_negara']) . "</td>";
                echo "<td>" . htmlspecialchars($row['tx_tahun']) . "</td>";
                echo "<td>" . htmlspecialchars($row['tx_freq_isr']) . "</td>";
                echo "<td>" . htmlspecialchars($row['tx_kelas_emisi']) . "</td>";
                echo "<td>" . htmlspecialchars($row['tx_bandwidth']) . "</td>";
                echo "<td>" . htmlspecialchars($row['tx_kedalaman_modulasi']) . "</td>";
                echo "<td>" . htmlspecialchars($row['tx_max_power']) . "</td>";

                echo "<td>" . htmlspecialchars($row['antena_jenis']) . "</td>";
                echo "<td>" . htmlspecialchars($row['antena_polarisasi']) . "</td>";
                echo "<td>" . htmlspecialchars($row['antena_elemen']) . "</td>";
                echo "<td>" . htmlspecialchars($row['antena_gain']) . "</td>";
                echo "<td>" . htmlspecialchars($row['antena_beam']) . "</td>";
                echo "<td>" . htmlspecialchars($row['kabel_jenis']) . "</td>";
                echo "<td>" . htmlspecialchars($row['kabel_type']) . "</td>";
                echo "<td>" . htmlspecialchars($row['kabel_panjang']) . "</td>";

                echo "<td>" . htmlspecialchars($row['kanal']) . "</td>";
                echo "<td>" . htmlspecialchars($row['freq_ukur']) . "</td>";
                echo "<td>" . htmlspecialchars($row['pergeseran']) . "</td>";
                echo "<td>" . htmlspecialchars($row['level']) . "</td>";
                echo "<td>" . htmlspecialchars($row['bandwidth']) . "</td>";
                echo "<td>" . htmlspecialchars($row['field_strength']) . "</td>";
                echo "<td>" . htmlspecialchars($row['daya_tx']) . "</td>";
                echo "<td>" . htmlspecialchars($row['kedalaman_modulasi']) . "</td>";
                echo "<td>" . htmlspecialchars($row['deviasi']) . "</td>";
                echo "<td>" . htmlspecialchars($row['erp']) . "</td>";
                echo "<td>" . htmlspecialchars($row['output_max']) . "</td>";

                echo "<td>" . htmlspecialchars($row['h1_freq']) . "</td>";
                echo "<td>" . htmlspecialchars($row['h1_level']) . "</td>";
                echo "<td>" . htmlspecialchars($row['h2_freq']) . "</td>";
                echo "<td>" . htmlspecialchars($row['h2_level']) . "</td>";
                echo "<td>" . htmlspecialchars($row['h3_freq']) . "</td>";
                echo "<td>" . htmlspecialchars($row['h3_level']) . "</td>";

                echo "<td>" . htmlspecialchars($row['aktual_lng']) . "</td>";
                echo "<td>" . htmlspecialchars($row['aktual_lat']) . "</td>";
                echo "<td>" . htmlspecialchars($row['aktual_alamat']) . "</td>";
                echo "<td>" . htmlspecialchars($row['stl']) . "</td>";
                echo "<td>" . htmlspecialchars($row['spt_no']) . "</td>";
                echo "<td>" . htmlspecialchars($row['spt_tgl']) . "</td>";
                echo "<td>" . htmlspecialchars($row['jenis_sbk']) . "</td>";
                echo "<td>" . htmlspecialchars($row['ukur_kecamatan']) . "</td>";
                echo "<td>" . htmlspecialchars($row['ukur_jalan']) . "</td>";
                echo "<td>" . htmlspecialchars($row['ukur_lat']) . "</td>";
                echo "<td>" . htmlspecialchars($row['ukur_lng']) . "</td>";

                echo "<td>" . htmlspecialchars($row['alat_merk']) . "</td>";
                echo "<td>" . htmlspecialchars($row['alat_tipe']) . "</td>";
                echo "<td>" . htmlspecialchars($row['status']) . "</td>";
                echo "</tr>";
            }
        }
        echo "</table>";
        exit;
    }

    $filename = "Rekap_Monitoring_Balmon_Samarinda_" . date('Ymd_His') . ".xls";
    header("Content-Type: application/vnd.ms-excel; charset=utf-8");
    header("Content-Disposition: attachment; filename=\"$filename\"");
    header("Pragma: no-cache");
    header("Expires: 0");

    echo "<table border='1'>";
    echo "<tr style='background-color:#0070E0; color:white; font-weight:bold;'>";
    echo "<th>No</th><th>Kode Laporan</th><th>Kategori</th><th>Judul</th><th>Target Objek</th><th>Frekuensi</th><th>Lokasi</th><th>Tanggal</th><th>Petugas</th><th>NIP</th><th>Status</th><th>Verifikator</th><th>Catatan</th>";
    echo "</tr>";
    $no = 1;
    foreach ($reports as $r) {
        echo "<tr>";
        echo "<td>" . $no++ . "</td>";
        echo "<td>" . htmlspecialchars($r['report_code']) . "</td>";
        echo "<td>" . htmlspecialchars($r['short_title']) . "</td>";
        echo "<td>" . htmlspecialchars($r['title']) . "</td>";
        echo "<td>" . htmlspecialchars($r['target_name']) . "</td>";
        echo "<td>" . htmlspecialchars($r['frequency']) . "</td>";
        echo "<td>" . htmlspecialchars($r['location']) . "</td>";
        echo "<td>" . htmlspecialchars($r['date_monitored']) . "</td>";
        echo "<td>" . htmlspecialchars($r['officer_name']) . "</td>";
        echo "<td>'" . htmlspecialchars($r['officer_nip']) . "</td>";
        echo "<td>" . strtoupper($r['status']) . "</td>";
        echo "<td>" . htmlspecialchars($r['verifier_name'] ?? '-') . "</td>";
        echo "<td>" . htmlspecialchars($r['verification_notes'] ?? '') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    exit;
}

$pageTitle = "Cetak & Ekspor Data Monitoring";
$categories = $pdo->query("SELECT id, short_title FROM monitoring_categories ORDER BY id ASC")->fetchAll();

require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/nav_header.php';
require_once __DIR__ . '/includes/chatbox.php';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<div class="content-body">
    <div class="container-fluid">
        <!-- Breadcrumb -->
        <div class="row page-titles mb-3">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                <li class="breadcrumb-item active"><a href="javascript:void(0)">Cetak & Ekspor Data</a></li>
            </ol>
        </div>

        <div class="row mb-4">
            <div class="col-12">
                <div class="card border-0 shadow-sm" style="border-radius: 18px;">
                    <div class="card-body p-4 d-flex flex-wrap justify-content-between align-items-center">
                        <div>
                            <h4 class="fw-bold mb-1"><i class="fa fa-print text-primary me-2"></i> Rekapitulasi & Ekspor Laporan</h4>
                            <p class="text-muted fs-13 mb-0">Cetak dokumen resmi atau unduh berkas spreadsheet Microsoft Excel hasil monitoring</p>
                        </div>
                        <div class="d-flex gap-2 mt-3 mt-sm-0">
                            <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3" onclick="window.print()">
                                <i class="fa fa-print me-1"></i> Cetak Halaman (Print PDF)
                            </button>
                            <a href="export.php?format=excel<?= $catId ? '&category_id='.$catId : '' ?>" class="btn btn-success btn-sm rounded-pill px-3 shadow-sm">
                                <i class="fa fa-file-excel me-1"></i> Unduh File Excel (.XLS)
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Printable Report Sheet -->
        <div class="row">
            <div class="col-12">
                <div class="card border-0 shadow-sm" style="border-radius: 18px;">
                    <div class="card-body p-4 p-md-5">
                        <!-- Kop Balmon Samarinda -->
                        <div class="text-center border-bottom pb-4 mb-4">
                            <h6 class="text-uppercase fw-bold text-muted mb-0 fs-12">KEMENTERIAN KOMUNIKASI DAN DIGITAL REPUBLIK INDONESIA</h6>
                            <h5 class="fw-bold mb-0">DIREKTORAT JENDERAL INFRASTRUKTUR DIGITAL</h5>
                            <h4 class="text-primary fw-bold mb-1">BALAI MONITOR SPEKTRUM FREKUENSI RADIO DAN INFRASTRUKTUR DIGITAL KELAS I SAMARINDA</h4>
                            <p class="fs-12 text-muted mb-0">REKAPITULASI CAPAIAN DAN HASIL MONITORING TAHUN 2026</p>
                            <small class="text-muted fs-11">Dicetak pada: <?= date('d F Y, H:i') ?> WITA oleh <?= htmlspecialchars($currentUser['name']) ?></small>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered table-striped align-middle table-nowrap data-table-balmon fs-12 mb-0">
                                <thead class="bg-light text-uppercase">
                                    <tr>
                                        <th style="width: 40px;" class="text-center">No</th>
                                        <th>Kode Laporan</th>
                                        <th>Kategori Kegiatan</th>
                                        <th>Target / Stasiun</th>
                                        <th>Frekuensi</th>
                                        <th>Lokasi</th>
                                        <th>Tanggal</th>
                                        <th>Petugas Pelapor</th>
                                        <th>Status Verifikasi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $no = 1; foreach ($reports as $r): ?>
                                        <tr>
                                            <td class="text-center text-nowrap"><?= $no++ ?></td>
                                            <td class="font-monospace fw-bold text-primary text-nowrap"><?= htmlspecialchars($r['report_code']) ?></td>
                                            <td class="text-nowrap"><?= htmlspecialchars($r['short_title']) ?></td>
                                            <td><div class="fw-bold truncate-md" title="<?= htmlspecialchars($r['target_name']) ?>"><?= htmlspecialchars($r['target_name']) ?></div></td>
                                            <td class="text-nowrap"><?= htmlspecialchars($r['frequency'] ?: '-') ?></td>
                                            <td><div class="truncate-md" title="<?= htmlspecialchars($r['location']) ?>"><?= htmlspecialchars($r['location']) ?></div></td>
                                            <td class="text-nowrap"><?= date('d/m/Y', strtotime($r['date_monitored'])) ?></td>
                                            <td><span class="truncate-sm d-inline-block align-middle" title="<?= htmlspecialchars($r['officer_name']) ?>"><?= htmlspecialchars($r['officer_name']) ?></span></td>
                                            <td class="text-nowrap">
                                                <span class="badge badge-<?= $r['status'] === 'verified' ? 'success' : ($r['status'] === 'submitted' ? 'warning' : 'danger') ?> light">
                                                    <?= strtoupper($r['status']) ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
