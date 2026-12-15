<?php
// api/penertiban_api.php
// API endpoint untuk memuat, menyimpan, dan memperbarui seluruh berkas dokumen Penertiban SFR & Penertiban APT

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/auth.php';
requireAuth();
require_once __DIR__ . '/../includes/penertiban_helper.php';

$pdo = getDbConnection();
$currentUser = currentUser();

$action = $_GET['action'] ?? ($_POST['action'] ?? '');
if (!$action && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? '';
}

try {
    // 1. GET DOCS: Mengambil HTML render & data mentah untuk preview modal
    if ($action === 'get_docs') {
        $reportId = (int)($_GET['id'] ?? 0);
        if (!$reportId) {
            echo json_encode(['success' => false, 'message' => 'ID laporan tidak valid.']);
            exit;
        }

        $stmt = $pdo->prepare("SELECT * FROM monitoring_reports WHERE id = ?");
        $stmt->execute([$reportId]);
        $report = $stmt->fetch();

        if (!$report) {
            echo json_encode(['success' => false, 'message' => 'Data laporan penertiban tidak ditemukan.']);
            exit;
        }

        $pData = getPenertibanData($report);

        $htmlUndangan   = renderSuratUndanganKlarifikasiHtml($report, false);
        $htmlTeguran    = renderSuratTeguranHtml($report, false);
        $htmlBaHenti    = renderBaPenghentianHtml($report, false);
        $htmlBaSegel    = renderBaPenyegelanHtml($report, false);
        $htmlBaSanggup  = renderBaKesanggupanUuHtml($report, false);
        $htmlBaSerah    = renderBaSerahTerimaHtml($report, false);
        $htmlBaPeriksaApt = renderBaPemeriksaanAptHtml($report, false);
        $htmlBundle     = renderAllPenertibanDocsHtml($report);

        echo json_encode([
            'success'     => true,
            'report_id'   => $report['id'],
            'report_code' => $report['report_code'],
            'title'       => $report['title'],
            'target_name' => $report['target_name'],
            'frequency'   => $report['frequency'],
            'category_id' => $report['category_id'],
            'data'        => $pData,
            'docs'        => [
                'undangan'        => $htmlUndangan,
                'teguran'         => $htmlTeguran,
                'ba_henti'        => $htmlBaHenti,
                'ba_segel'        => $htmlBaSegel,
                'ba_sanggup'      => $htmlBaSanggup,
                'ba_serah'        => $htmlBaSerah,
                'ba_periksa_apt'  => $htmlBaPeriksaApt,
                'bundle'          => $htmlBundle
            ]
        ]);
        exit;
    }

    // 2. SAVE OR UPDATE PENERTIBAN REPORT
    if ($action === 'save_penertiban') {
        $data = !empty($_POST) ? $_POST : (json_decode(file_get_contents('php://input'), true) ?? []);

        $reportId     = (int)($data['report_id'] ?? 0);
        $categoryId   = (int)($data['category_id'] ?? 7);
        $targetName   = trim($data['target_name'] ?? '');
        $frequency    = trim($data['frequency'] ?? '');
        $location     = trim($data['location'] ?? 'Kota Samarinda');
        $dateMon      = !empty($data['date_monitored']) ? $data['date_monitored'] : date('Y-m-d');
        $title        = trim($data['title'] ?? '');
        $jenisKasus   = trim($data['jenis_kasus'] ?? ($categoryId === 8 ? 'apt_tidak_bersertifikat' : 'tanpa_isr'));

        if (empty($targetName)) {
            echo json_encode(['success' => false, 'message' => 'Nama Target / Penyelenggara / Perusahaan wajib diisi.']);
            exit;
        }

        if (empty($title)) {
            if ($categoryId === 8) {
                $title = "Penertiban Perangkat Telekomunikasi Tidak Memenuhi Standar Teknis - " . $targetName;
            } elseif ($jenisKasus === 'tidak_sesuai_partek') {
                $title = "Penertiban Penggunaan Spektrum Frekuensi Radio Tidak Sesuai Parameter Teknis - " . $targetName;
            } else {
                $title = "Penertiban Penggunaan Spektrum Frekuensi Radio Tanpa Izin (Tanpa ISR) - " . $targetName;
            }
        }

        // Perangkat list
        $perangkatList = [];
        if (!empty($data['perangkat_jenis']) && is_array($data['perangkat_jenis'])) {
            foreach ($data['perangkat_jenis'] as $i => $jns) {
                if (!empty(trim($jns))) {
                    $perangkatList[] = [
                        'jenis'        => trim($jns),
                        'merk_type'    => trim($data['perangkat_merk'][$i] ?? ''),
                        'frekuensi'    => trim($data['perangkat_freq'][$i] ?? $frequency),
                        'serial_number'=> trim($data['perangkat_sn'][$i] ?? '-'),
                        'lokasi_segel' => trim($data['perangkat_lokasi'][$i] ?? 'Lokasi Stasiun Pemancar')
                    ];
                }
            }
        }
        if (empty($perangkatList) && !empty($data['perangkat_list']) && is_array($data['perangkat_list'])) {
            $perangkatList = $data['perangkat_list'];
        }

        // Perangkat untuk Tabel Lampiran BA Pemeriksaan APT (Format BA APT (Contoh).docx)
        $aptDevices = [];
        if (!empty($data['apt_nama_perangkat']) && is_array($data['apt_nama_perangkat'])) {
            foreach ($data['apt_nama_perangkat'] as $i => $devName) {
                if (!empty(trim($devName))) {
                    $aptDevices[] = [
                        'pemilik'          => trim($data['apt_pemilik'][$i] ?? $targetName),
                        'nama_perangkat'   => trim($devName),
                        'merk'             => trim($data['apt_merk'][$i] ?? ''),
                        'tipe'             => trim($data['apt_tipe'][$i] ?? ''),
                        'negara_pembuat'   => trim($data['apt_negara'][$i] ?? 'China'),
                        'sertifikat'       => trim($data['apt_sertifikat'][$i] ?? 'Tidak'),
                        'nomor_sertifikat' => trim($data['apt_nomor_sertifikat'][$i] ?? '-'),
                        'qr_code'          => trim($data['apt_qr_code'][$i] ?? 'Tidak'),
                        'label'            => trim($data['apt_label'][$i] ?? 'Tidak'),
                        'distributor'      => trim($data['apt_distributor'][$i] ?? '-')
                    ];
                }
            }
        }
        if (empty($aptDevices) && !empty($data['apt_devices']) && is_array($data['apt_devices'])) {
            $aptDevices = $data['apt_devices'];
        }

        // Stasiun & Frekuensi untuk Tabel Lampiran Surat Teguran SFR (Format BA APT namun untuk SFR)
        $sfrItems = [];
        if (!empty($data['sfr_nama_stasiun']) && is_array($data['sfr_nama_stasiun'])) {
            foreach ($data['sfr_nama_stasiun'] as $i => $stName) {
                if (!empty(trim($stName))) {
                    $sfrItems[] = [
                        'nama_stasiun' => trim($stName),
                        'lokasi'       => trim($data['sfr_lokasi'][$i] ?? $location),
                        'koordinat'    => trim($data['sfr_koordinat'][$i] ?? '-'),
                        'frekuensi'    => trim($data['sfr_frekuensi'][$i] ?? $frequency),
                        'bandwidth'    => trim($data['sfr_bandwidth'][$i] ?? '200 kHz'),
                        'daya_pancar'  => trim($data['sfr_daya'][$i] ?? '100 Watt'),
                        'nomor_isr'    => trim($data['sfr_nomor_isr'][$i] ?? '-'),
                        'status_isr'   => trim($data['sfr_status_isr'][$i] ?? 'Tidak Memiliki ISR'),
                        'temuan'       => trim($data['sfr_temuan'][$i] ?? 'Memancarkan spektrum frekuensi radio tanpa dilengkapi Izin Stasiun Radio (ISR)')
                    ];
                }
            }
        }
        if (empty($sfrItems) && !empty($data['sfr_items']) && is_array($data['sfr_items'])) {
            $sfrItems = $data['sfr_items'];
        }

        // Susun struktur penertiban_data
        $penertibanData = [
            'jenis_kasus'         => $jenisKasus,
            'spt_number'          => trim($data['spt_number'] ?? ''),
            'spt_date'            => trim($data['spt_date'] ?? $dateMon),
            'detail_partek'       => trim($data['detail_partek'] ?? ''),
            'jenis_pelanggaran'   => trim($data['jenis_pelanggaran'] ?? ''),

            // Pihak 1 (Petugas PPNS / PFR)
            'pihak1_nama'         => trim($data['pihak1_nama'] ?? ($categoryId === 8 ? 'Muhammad Hariadi, ST' : 'Andreo Yustiantoro Anjaya, ST')),
            'pihak1_nip'          => trim($data['pihak1_nip'] ?? ($categoryId === 8 ? '19810815 200502 1 002' : '19770506 200803 1 001')),
            'pihak1_pangkat'      => trim($data['pihak1_pangkat'] ?? ($categoryId === 8 ? 'Penata Tk. I (III/d) / Pengendali Frekuensi Radio Ahli Muda' : 'Pembina (IV/a) / Pengendali Frekuensi Radio Ahli Madya')),
            'pihak1_jabatan'      => trim($data['pihak1_jabatan'] ?? ($categoryId === 8 ? 'Pengendali Frekuensi Radio Ahli Muda' : 'PPNS Ditjen Infrastruktur Digital / Katim Montib SFR dan APT')),
            'pihak1_jk'           => trim($data['pihak1_jk'] ?? 'Laki – Laki'),
            'pihak1_agama'        => trim($data['pihak1_agama'] ?? 'Islam'),
            'pihak1_alamat'       => trim($data['pihak1_alamat'] ?? 'Perum Puri Mas Asri Blok G2 No. 11 RT. 37 Kel. Sambutan, Samarinda'),

            // Pihak 2 (Pihak Terperiksa)
            'pihak2_nama'         => trim($data['pihak2_nama'] ?? ''),
            'pihak2_nik'          => trim($data['pihak2_nik'] ?? ''),
            'pihak2_jk'           => trim($data['pihak2_jk'] ?? 'Laki – Laki'),
            'pihak2_agama'        => trim($data['pihak2_agama'] ?? 'Islam'),
            'pihak2_pekerjaan'    => trim($data['pihak2_pekerjaan'] ?? 'Karyawan Swasta'),
            'pihak2_jabatan'      => trim($data['pihak2_jabatan'] ?? ($categoryId === 8 ? 'Group Leader' : 'Pimpinan / Penanggung Jawab')),
            'pihak2_alamat'       => trim($data['pihak2_alamat'] ?? $location),
            'perusahaan'          => $targetName,
            'alamat_perusahaan'   => trim($data['alamat_perusahaan'] ?? $location),

            // Saksi
            'saksi1_nama'         => trim($data['saksi1_nama'] ?? 'Sri Sukisno, ST'),
            'saksi1_nip'          => trim($data['saksi1_nip'] ?? '19831107 200502 1 001'),
            'saksi1_jabatan'      => trim($data['saksi1_jabatan'] ?? 'PFR Ahli Muda'),
            'saksi2_nama'         => trim($data['saksi2_nama'] ?? ($categoryId === 8 ? 'Tantowi Pahala H.S, ST' : 'Rifani Tria Agustin, A.md.T')),
            'saksi2_nip'          => trim($data['saksi2_nip'] ?? ($categoryId === 8 ? '19890412 201402 1 002' : '19970821 202203 2 004')),
            'saksi2_jabatan'      => trim($data['saksi2_jabatan'] ?? ($categoryId === 8 ? 'PFR Ahli Pertama' : 'PFR Terampil')),
            'saksi3_nama'         => trim($data['saksi3_nama'] ?? 'Muhammad Sulhan, A.Md'),
            'saksi3_nip'          => trim($data['saksi3_nip'] ?? '19950715 201902 1 003'),
            'saksi3_jabatan'      => trim($data['saksi3_jabatan'] ?? 'PFR Terampil'),

            // Perangkat
            'perangkat_list'      => $perangkatList,
            'apt_devices'         => $aptDevices,
            'sfr_items'           => $sfrItems,

            // Dokumen Penomoran & Tanggal
            'no_undangan'         => trim($data['no_undangan'] ?? ''),
            'tgl_undangan'        => trim($data['tgl_undangan'] ?? $dateMon),
            'tgl_klarifikasi'     => trim($data['tgl_klarifikasi'] ?? date('Y-m-d', strtotime('+3 days', strtotime($dateMon)))),
            'waktu_klarifikasi'   => trim($data['waktu_klarifikasi'] ?? '09.00 WITA – selesai'),
            'tempat_klarifikasi'  => trim($data['tempat_klarifikasi'] ?? 'Ruang Penyidik PNS Balmon SFR dan ID Kelas I Samarinda, Jl. Sultan Sulaiman No. 55 Sambutan, Kota Samarinda'),

            'no_teguran'          => trim($data['no_teguran'] ?? ''),
            'tgl_teguran'         => trim($data['tgl_teguran'] ?? $dateMon),

            'no_ba_penghentian'   => trim($data['no_ba_penghentian'] ?? ''),
            'tgl_ba_penghentian'  => trim($data['tgl_ba_penghentian'] ?? $dateMon),

            'no_ba_penyegelan'    => trim($data['no_ba_penyegelan'] ?? ''),
            'tgl_ba_penyegelan'   => trim($data['tgl_ba_penyegelan'] ?? $dateMon),

            'no_ba_kesanggupan'   => trim($data['no_ba_kesanggupan'] ?? ''),
            'tgl_ba_kesanggupan'  => trim($data['tgl_ba_kesanggupan'] ?? $dateMon),

            'no_ba_serah_terima'  => trim($data['no_ba_serah_terima'] ?? ''),
            'tgl_ba_serah_terima' => trim($data['tgl_ba_serah_terima'] ?? $dateMon),
            'tenggat_hari'        => (int)($data['tenggat_hari'] ?? 30),

            'no_ba_pemeriksaan_apt'=> trim($data['no_ba_pemeriksaan_apt'] ?? ''),
            'tgl_ba_pemeriksaan_apt'=> trim($data['tgl_ba_pemeriksaan_apt'] ?? $dateMon)
        ];

        // Format technical_data
        $techData = [
            'warrant_number'     => $penertibanData['spt_number'],
            'violation_type'     => $penertibanData['jenis_pelanggaran'] ?: ($jenisKasus === 'tidak_sesuai_partek' ? 'Tidak Sesuai Parameter Teknis' : 'Tanpa ISR'),
            'violator_identity'  => $penertibanData['pihak2_nama'] . ' / ' . $targetName,
            'action_type'        => 'Penghentian & Penyegelan Perangkat',
            'bap_number'         => $penertibanData['no_ba_penyegelan'] ?: $penertibanData['no_ba_penghentian'],
            'ppns_officer'       => $penertibanData['pihak1_nama'] . ' / PPNS Balmon Samarinda',
            'penertiban_data'    => $penertibanData
        ];

        if ($reportId > 0) {
            // Update existing
            $stmtUpd = $pdo->prepare("
                UPDATE monitoring_reports SET
                    title = ?,
                    target_name = ?,
                    frequency = ?,
                    location = ?,
                    date_monitored = ?,
                    technical_data = ?,
                    updated_at = datetime('now')
                WHERE id = ?
            ");
            $stmtUpd->execute([
                $title, $targetName, $frequency, $location, $dateMon,
                json_encode($techData, JSON_UNESCAPED_UNICODE), $reportId
            ]);
            $savedId = $reportId;
            $msg = "Berkas dokumen penertiban berhasil diperbarui!";
        } else {
            // Insert new report
            $prefix = ($categoryId === 8) ? 'PEN-APT-' . date('Y') : 'PEN-SPF-' . date('Y');
            $stmtSeq = $pdo->prepare("SELECT COUNT(*) FROM monitoring_reports WHERE report_code LIKE ?");
            $stmtSeq->execute([$prefix . '%']);
            $seq = (int)$stmtSeq->fetchColumn() + 1;
            $reportCode = sprintf("%s-%03d", $prefix, $seq);

            $stmtIns = $pdo->prepare("
                INSERT INTO monitoring_reports (
                    report_code, category_id, title, user_id, target_name, frequency,
                    location, latitude, longitude, date_monitored, status, technical_data,
                    created_at, updated_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'draft', ?, datetime('now'), datetime('now'))
            ");
            $stmtIns->execute([
                $reportCode, $categoryId, $title, $currentUser['id'], $targetName, $frequency,
                $location, -0.502106, 117.153709, $dateMon, json_encode($techData, JSON_UNESCAPED_UNICODE)
            ]);
            $savedId = (int)$pdo->lastInsertId();
            $msg = "Draft berkas penertiban berhasil disimpan (<strong>$reportCode</strong>). Buka halaman Cek Berkas untuk memeriksa kelengkapan sebelum submit ke Katim.";
        }

        echo json_encode([
            'success'           => true,
            'message'           => $msg,
            'report_id'         => $savedId,
            'report_detail_url' => 'report_detail.php?id=' . $savedId
        ]);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Action tidak dikenali.']);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan server: ' . $e->getMessage()]);
}
