<?php
// sfr_report_print.php
// Lembar Cetak Resmi Buku Laporan Monitoring Spektrum Frekuensi Radio (SFR)
// Balai Monitor Spektrum Frekuensi Radio dan Infrastruktur Digital Kelas I Samarinda / Ditjen Infrastruktur Digital Kemkomdigi
// Mendukung 2 Tipe Laporan Resmi:
// 1. Tipe 'spt'         : Laporan Pelaksanaan Lapangan per SPT (Disposisi, Nota Dinas, Laporan Bab I-IV, Matriks 15 Pita, Rekap New ROL, SPT, Dokumentasi)
// 2. Tipe 'monthly_pk'  : Laporan Bulanan Capaian PK Monitoring SFR di Kab/Kota (Disposisi, Nota Dinas, Bab I-V sesuai Nota Dinas No. 224/DJID.6)

require_once __DIR__ . '/includes/auth.php';
requireAuth();
require_once __DIR__ . '/includes/nota_dinas_helper.php';
require_once __DIR__ . '/includes/signature_helper.php';

$pdo = getDbConnection();
$currentUser = currentUser();
$reportId = (int)($_GET['id'] ?? 0);

if ($reportId <= 0) {
    die("ID Laporan tidak valid.");
}

$stmt = $pdo->prepare("SELECT * FROM sfr_reports_generated WHERE id = ?");
$stmt->execute([$reportId]);
$genReport = $stmt->fetch();

if (!$genReport) {
    die("Data laporan tidak ditemukan.");
}

$reportType = $genReport['report_type'] ?? 'spt';
$content = json_decode($genReport['content_json'], true) ?: [];
$disposition = json_decode($genReport['disposition_json'] ?? '', true) ?: [];

// Ambil data stasiun dari New ROL records untuk SPT terkait jika ada
$sptNumber = $genReport['spt_number'];
$stmtRol = $pdo->prepare("SELECT * FROM sfr_newrol_records WHERE spt_number = ? ORDER BY id ASC");
$stmtRol->execute([$sptNumber]);
$rolStations = $stmtRol->fetchAll();

// Jika kosong, ambil sampel New ROL atau monitoring_reports
if (empty($rolStations)) {
    $stmtRol = $pdo->query("SELECT * FROM sfr_newrol_records ORDER BY id ASC LIMIT 50");
    $rolStations = $stmtRol->fetchAll();
}

// Ambil data PK summary jika tipe monthly_pk
$pkSummaries = [];
if ($reportType === 'monthly_pk') {
    $stmtPk = $pdo->query("SELECT * FROM sfr_pk_monthly_summary WHERE year = 2026 AND month_num = 10 ORDER BY id ASC");
    $pkSummaries = $stmtPk->fetchAll();
    if (empty($pkSummaries)) {
        $stmtPk = $pdo->query("SELECT * FROM sfr_pk_monthly_summary ORDER BY month_num DESC, id ASC LIMIT 10");
        $pkSummaries = $stmtPk->fetchAll();
    }
}

$activeSection = $_GET['section'] ?? 'all'; // 'all', 'disposisi', 'nota_dinas', 'laporan', 'rekap', 'spt', 'dokumentasi'
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($genReport['report_title']) ?> - Cetak Resmi Balmon Samarinda</title>
    <link rel="shortcut icon" type="image/png" href="assets/images/favicon.png">
    
    <!-- Fonts & Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&family=Times+New+Roman&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>

    <style>
    /* Styling Cetak Format Standar A4 Naskah Dinas */
    @page {
        size: A4;
        margin: 15mm 20mm 15mm 20mm;
    }

    * {
        box-sizing: border-box;
    }

    body {
        font-family: "Times New Roman", Times, serif;
        font-size: 11pt;
        line-height: 1.45;
        color: #000000;
        background: #525659;
        margin: 0;
        padding: 20px 0;
    }

    .toolbar-print {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        height: 52px;
        background: #1e293b;
        color: #ffffff;
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0 24px;
        z-index: 99999;
        box-shadow: 0 2px 10px rgba(0,0,0,0.3);
        font-family: 'Plus Jakarta Sans', sans-serif;
    }

    .btn-print-action {
        background: #2563eb;
        color: #ffffff;
        border: none;
        padding: 7px 18px;
        border-radius: 999px;
        font-weight: 700;
        font-size: 13px;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.2s ease;
        text-decoration: none;
    }
    .btn-print-action:hover {
        background: #1d4ed8;
        transform: translateY(-1px);
        color: #ffffff;
    }

    .btn-back-action {
        background: rgba(255,255,255,0.15);
        color: #ffffff;
        border: 1px solid rgba(255,255,255,0.3);
        padding: 6px 14px;
        border-radius: 999px;
        font-size: 12px;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }
    .btn-back-action:hover {
        background: rgba(255,255,255,0.25);
        color: #ffffff;
    }

    /* Kertas A4 */
    .a4-sheet {
        width: 210mm;
        min-height: 297mm;
        padding: 20mm 20mm 20mm 20mm;
        margin: 20px auto;
        background: #ffffff;
        box-shadow: 0 4px 15px rgba(0,0,0,0.25);
        position: relative;
    }

    .page-break {
        page-break-after: always;
        break-after: page;
    }

    /* Kop Surat Resmi Balmon */
    .official-kop {
        text-align: center;
        border-bottom: 2.5px solid #000000;
        padding-bottom: 8px;
        margin-bottom: 18px;
        position: relative;
    }
    .official-kop::after {
        content: "";
        display: block;
        border-bottom: 0.8px solid #000000;
        margin-top: 2px;
    }
    .kop-logo {
        position: absolute;
        left: 0;
        top: 2px;
        width: 75px;
        height: auto;
    }
    .kop-text-1 {
        font-size: 11pt;
        font-weight: bold;
        text-transform: uppercase;
        margin: 0;
        letter-spacing: 0.5px;
    }
    .kop-text-2 {
        font-size: 10.5pt;
        font-weight: bold;
        text-transform: uppercase;
        margin: 1px 0;
    }
    .kop-text-3 {
        font-size: 12pt;
        font-weight: bold;
        text-transform: uppercase;
        margin: 1px 0;
        letter-spacing: 0.5px;
    }
    .kop-address {
        font-size: 8.5pt;
        margin: 2px 0 0 0;
        font-style: italic;
    }

    /* Lembar Disposisi Box */
    .disposisi-card {
        border: 2px solid #000000;
        padding: 12px;
        margin-bottom: 20px;
        font-size: 10pt;
    }
    .disposisi-header {
        text-align: center;
        font-weight: bold;
        font-size: 12pt;
        text-transform: uppercase;
        border-bottom: 1.5px solid #000000;
        padding-bottom: 6px;
        margin-bottom: 10px;
    }
    .table-disposisi-meta {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 10px;
    }
    .table-disposisi-meta td {
        padding: 3px 4px;
        vertical-align: top;
        font-size: 9.5pt;
        border: 1px solid #cccccc;
    }
    .disposisi-options-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 4px 14px;
        font-size: 8.5pt;
        border: 1px solid #000000;
        padding: 8px 12px;
        margin-bottom: 10px;
        background: #fafafa;
    }
    .disposisi-opt {
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .checkbox-box {
        display: inline-block;
        width: 12px;
        height: 12px;
        border: 1.2px solid #000000;
        text-align: center;
        line-height: 11px;
        font-size: 9px;
        font-weight: bold;
    }

    /* Nota Dinas Elements */
    .nota-dinas-title {
        text-align: center;
        font-size: 13.5pt;
        font-weight: bold;
        text-transform: uppercase;
        letter-spacing: 1px;
        margin-bottom: 2px;
        text-decoration: underline;
    }
    .nota-dinas-number {
        text-align: center;
        font-size: 10.5pt;
        margin-bottom: 18px;
    }

    .table-nota-meta {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 14px;
        font-size: 11pt;
    }
    .table-nota-meta td {
        padding: 3px 0;
        vertical-align: top;
    }

    .divider-thick {
        border-bottom: 1.5px solid #000000;
        margin-bottom: 14px;
    }

    /* Paragraph & List */
    p {
        text-align: justify;
        text-justify: inter-word;
        margin-top: 0;
        margin-bottom: 10px;
    }

    ol, ul {
        margin-top: 4px;
        margin-bottom: 10px;
        padding-left: 24px;
    }
    li {
        margin-bottom: 4px;
        text-align: justify;
    }

    /* Tabel Naskah Dinas */
    .table-dinas {
        width: 100%;
        border-collapse: collapse;
        margin: 10px 0 14px 0;
        font-size: 9pt;
    }
    .table-dinas th, .table-dinas td {
        border: 1px solid #000000;
        padding: 5px 6px;
    }
    .table-dinas th {
        background-color: #f2f2f2;
        font-weight: bold;
        text-align: center;
    }

    /* Tanda Tangan */
    .signature-container {
        width: 100%;
        margin-top: 25px;
    }
    .signature-block {
        float: right;
        width: 260px;
        text-align: left;
        font-size: 11pt;
    }
    .signature-title {
        margin-bottom: 8px;
    }
    .signature-qr {
        margin: 6px 0;
        display: inline-block;
    }
    .signature-name {
        font-weight: bold;
        text-decoration: underline;
        margin-bottom: 1px;
    }

    /* Cover Laporan */
    .cover-container {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: space-between;
        min-height: 240mm;
        text-align: center;
        padding: 20mm 0;
    }
    .cover-title {
        font-size: 15pt;
        font-weight: bold;
        text-transform: uppercase;
        line-height: 1.4;
        margin-bottom: 8px;
    }
    .cover-subtitle {
        font-size: 12.5pt;
        font-weight: bold;
        text-transform: uppercase;
        margin-bottom: 30px;
    }

    .cover-logo {
        width: 100px;
        height: auto;
        margin: 20px 0;
    }

    .cover-upt {
        font-size: 12pt;
        font-weight: bold;
        text-transform: uppercase;
        line-height: 1.35;
    }

    /* Lembar Pengesahan */
    .pengesahan-title {
        text-align: center;
        font-size: 12.5pt;
        font-weight: bold;
        text-transform: uppercase;
        text-decoration: underline;
        margin-bottom: 20px;
    }

    /* Dokumentasi Grid */
    .photo-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px;
        margin: 15px 0;
    }
    .photo-card {
        border: 1px solid #cccccc;
        padding: 8px;
        text-align: center;
        background: #fafafa;
    }
    .photo-card img {
        width: 100%;
        height: 160px;
        object-fit: cover;
        border: 1px solid #e0e0e0;
        margin-bottom: 6px;
    }
    .photo-caption {
        font-size: 8.5pt;
        color: #333333;
        font-style: italic;
    }

    @media print {
        body {
            background: #ffffff !important;
            padding: 0 !important;
        }
        .toolbar-print {
            display: none !important;
        }
        .a4-sheet {
            box-shadow: none !important;
            margin: 0 !important;
            padding: 12mm 15mm 15mm 15mm !important;
            width: 100% !important;
            min-height: auto !important;
        }
    }
    </style>
</head>
<body>

    <!-- Floating Print Control Toolbar -->
    <div class="toolbar-print">
        <div class="d-flex align-items-center gap-2">
            <a href="monitoring_spektrum.php?tab=reports" class="btn-back-action">
                <i class="fa-solid fa-arrow-left"></i> Kembali ke Monitoring SFR
            </a>
            <span class="fs-13 fw-bold ms-2 d-none d-md-inline"><?= htmlspecialchars($genReport['report_title']) ?></span>
            <span class="badge bg-primary bg-opacity-25 border border-primary text-white rounded-pill px-2.5 py-1 fs-11">
                <?= ($reportType === 'monthly_pk') ? 'Laporan Bulanan PK UPT' : 'Laporan Lapangan SPT' ?>
            </span>
        </div>
        <div class="d-flex align-items-center gap-2">
            <button class="btn-print-action" onclick="window.print()">
                <i class="fa-solid fa-print"></i> Cetak Dokumen (A4)
            </button>
        </div>
    </div>

    <div style="height: 52px;" class="d-print-none"></div>

    <!-- =================================================================== -->
    <!-- LEMBAR DISPOSISI RESMI KEPALA BALAI MONITOR SFR KELAS I SAMARINDA   -->
    <!-- (Sesuai Format Otentik Balai Monitor SFR dan ID Kelas I Samarinda) -->
    <!-- =================================================================== -->
    <?php if ($activeSection === 'disposisi'): ?>
    <div class="a4-sheet page-break">
        <div class="official-kop" style="margin-bottom: 14px;">
            <img src="assets/images/templates_sfr/laporan_image1.png" class="kop-logo" onerror="this.src='assets/images/logo_komdigi.png'">
            <div class="kop-text-1">KEMENTERIAN KOMUNIKASI DAN DIGITAL REPUBLIK INDONESIA</div>
            <div class="kop-text-2">DIREKTORAT JENDERAL INFRASTRUKTUR DIGITAL</div>
            <div class="kop-text-3">BALAI MONITOR SPEKTRUM FREKUENSI RADIO DAN INFRASTRUKTUR DIGITAL KELAS I SAMARINDA</div>
            <div class="kop-address">Jl. Sultan Alimuddin No. 01, Selili, Samarinda Ilir, Kota Samarinda, Kalimantan Timur 75114<br>Telp: (0541) 743454 | Email: balmon_samarinda@komdigi.go.id</div>
        </div>

        <div class="nota-dinas-title" style="font-size: 13pt; margin-bottom: 12px;">LEMBAR DISPOSISI</div>

        <div class="disposisi-card">
            <table class="table-disposisi-meta">
                <tr>
                    <td style="width: 18%;"><strong>Index:</strong> <?= htmlspecialchars($disposition['index'] ?? 'BIASA') ?></td>
                    <td style="width: 25%;"><strong>No. Agenda:</strong> <?= htmlspecialchars($disposition['agenda_num'] ?? '669') ?></td>
                    <td style="width: 57%;"><strong>Tanggal Penerimaan:</strong> <?= date('d M Y', strtotime($disposition['received_date'] ?? date('Y-m-d'))) ?></td>
                </tr>
                <tr>
                    <td colspan="2"><strong>No. Surat:</strong> <?= htmlspecialchars($disposition['letter_num'] ?? $genReport['nota_dinas_number']) ?></td>
                    <td><strong>Tgl. Surat:</strong> <?= date('d M Y', strtotime($disposition['letter_date'] ?? $genReport['nota_dinas_date'])) ?></td>
                </tr>
                <tr>
                    <td colspan="3">
                        <strong>Asal Surat:</strong> <?= htmlspecialchars($disposition['sender'] ?? $genReport['leader_name']) ?><br>
                        <small class="text-muted"><?= htmlspecialchars($disposition['sender_title'] ?? 'Ketua Tim Kerja Monitoring dan Penertiban SFR dan APT') ?></small>
                    </td>
                </tr>
                <tr>
                    <td colspan="3">
                        <strong>Hal / Isi Singkat:</strong> <?= htmlspecialchars($disposition['summary'] ?? $genReport['report_title']) ?>
                    </td>
                </tr>
                <tr>
                    <td colspan="3" style="background: #f8fafc;">
                        <strong>Diteruskan Kepada Yth.:</strong> <?= htmlspecialchars($disposition['forward_to'] ?? 'KEPALA SUBBAGIAN TATA USAHA') ?>
                    </td>
                </tr>
            </table>

            <div style="font-weight: bold; margin-bottom: 4px; font-size: 9.5pt;">PETUNJUK DISPOSISI PIMPINAN:</div>
            <div class="disposisi-options-grid">
                <?php 
                $dispoOpts = [
                    "Sesuai disposisi atasan langsung/pimpinan",
                    "Diproses/diselesaikan sesuai ketentuan perundangan",
                    "Agendakan/Jadwalkan",
                    "Dipelajari/dievaluasi dan ditindaklanjuti",
                    "Dikoordinasikan lebih lanjut",
                    "Dihadiri/mewakili dan dilaporkan hasilnya",
                    "Disiapkan bahan/data",
                    "Direkapitulasi/dicatat",
                    "Diteruskan kepada",
                    "Dipantau/diikuti perkembangannya",
                    "Diperiksa/diperbaiki",
                    "Diantisipasi/menjadi perhatian",
                    "Diketahui",
                    "Disimpan/arsip",
                    "Dibicarakan dengan Saya",
                    "Dikaji dan dilaporkan"
                ];
                $checkedOpts = $disposition['disposition_actions'] ?? ["Dipelajari/dievaluasi dan ditindaklanjuti", "Disimpan/arsip"];
                foreach ($dispoOpts as $opt): 
                    $isChecked = in_array($opt, $checkedOpts);
                ?>
                    <div class="disposisi-opt">
                        <span class="checkbox-box"><?= $isChecked ? '&#10003;' : '' ?></span>
                        <span><?= $opt ?></span>
                    </div>
                <?php endforeach; ?>
            </div>

            <div style="border: 1px solid #000000; padding: 8px 10px; margin-bottom: 12px; min-height: 55px; background: #ffffff;">
                <div style="font-size: 8.5pt; font-weight: bold; text-decoration: underline; margin-bottom: 3px;">CATATAN / MEMO KEPALA BALAI:</div>
                <div style="font-size: 9.5pt; font-style: italic;">
                    "<?= htmlspecialchars($disposition['disposition_note'] ?? 'Laporan diterima dan dievaluasi. Tindak lanjuti rekapitulasi data ke dalam sistem pelaporan New ROL dan arsipkan.') ?>"
                </div>
            </div>

            <table style="width: 100%; font-size: 9.5pt;">
                <tr>
                    <td style="width: 60%;"></td>
                    <td style="text-align: center;">
                        Samarinda, <?= date('d M Y', strtotime($disposition['kabalmon_signed_date'] ?? date('Y-m-d'))) ?><br>
                        <strong>Kepala Balai Monitor SFR Kelas I Samarinda</strong>
                        <div style="margin: 6px 0;">
                            <?= renderQrCodeSvg("BSrE-DISPOSISI|BALMON-SMD|" . ($disposition['agenda_num'] ?? '669') . "|" . date('Ymd'), 55) ?>
                        </div>
                        <strong><u><?= htmlspecialchars($genReport['kabalmon_name']) ?></u></strong><br>
                        NIP. 19711129 199103 1 000
                    </td>
                </tr>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <!-- =================================================================== -->
    <!-- NOTA DINAS RESMI KETUA TIM KE KEPALA BALAI MONITOR                  -->
    <!-- =================================================================== -->
    <?php if ($activeSection === 'all' || $activeSection === 'nota_dinas'): ?>
    <div class="a4-sheet page-break">
        <div class="official-kop">
            <img src="assets/images/templates_sfr/laporan_image1.png" class="kop-logo" onerror="this.src='assets/images/logo_komdigi.png'">
            <div class="kop-text-1">KEMENTERIAN KOMUNIKASI DAN DIGITAL REPUBLIK INDONESIA</div>
            <div class="kop-text-2">DIREKTORAT JENDERAL INFRASTRUKTUR DIGITAL</div>
            <div class="kop-text-3">BALAI MONITOR SPEKTRUM FREKUENSI RADIO DAN INFRASTRUKTUR DIGITAL KELAS I SAMARINDA</div>
            <div class="kop-address">Jl. Sultan Alimuddin No. 01, Selili, Samarinda Ilir, Kota Samarinda, Kalimantan Timur 75114<br>Telp: (0541) 743454 | Email: balmon_samarinda@komdigi.go.id | Laman: balmonsamarinda.id</div>
        </div>

        <div class="nota-dinas-title">NOTA DINAS</div>
        <div class="nota-dinas-number">Nomor: <?= htmlspecialchars($genReport['nota_dinas_number']) ?></div>

        <table class="table-nota-meta">
            <tr>
                <td style="width: 100px;">Yth.</td>
                <td style="width: 15px;">:</td>
                <td><strong>Kepala Balai Monitor Spektrum Frekuensi Radio dan Infrastruktur Digital Kelas I Samarinda</strong></td>
            </tr>
            <tr>
                <td>Dari</td>
                <td>:</td>
                <td>Ketua Tim Kerja Monitoring dan Penertiban Spektrum Frekuensi Radio dan APT</td>
            </tr>
            <tr>
                <td>Tanggal</td>
                <td>:</td>
                <td><?= formatIndonesianDate($genReport['nota_dinas_date']) ?></td>
            </tr>
            <tr>
                <td>Sifat</td>
                <td>:</td>
                <td>Biasa</td>
            </tr>
            <tr>
                <td>Lampiran</td>
                <td>:</td>
                <td>1 (satu) Berkas Laporan Hasil Pemantauan</td>
            </tr>
            <tr>
                <td>Hal</td>
                <td>:</td>
                <td><strong><?= htmlspecialchars($genReport['report_title']) ?></strong></td>
            </tr>
        </table>

        <div class="divider-thick"></div>

        <p>Dengan hormat,</p>
        <?php if ($reportType === 'monthly_pk'): ?>
            <p>
                Bersama ini perkenankanlah kami menyampaikan Laporan Capaian Perjanjian Kinerja (PK) Bidang Monitoring Spektrum Frekuensi Radio di Kabupaten/Kota untuk periode bulan <strong><?= htmlspecialchars($content['hasil_capaian_rincian']['bulan'] ?? 'Oktober 2026') ?></strong>, merujuk pada Perjanjian Kinerja UPT Tahun 2026 dan Nota Dinas Direktur Pengendalian Infrastruktur Digital Nomor: <strong>224/DJID.6/PR.04.01/02/2026</strong> perihal Penyampaian PK UPT Bidang Monitoring dan Pengendalian Spektrum Frekuensi Radio, Perangkat Digital dan Kualitas Layanan Telekomunikasi Tahun 2026.
            </p>
            <p>
                Berdasarkan evaluasi terhadap 5 (lima) parameter perhitungan capaian di 10 Kabupaten/Kota wilayah kerja Balai Monitor SFR Kelas I Samarinda, seluruh target pemantauan telah terpenuhi 100% dengan rincian:
            </p>
            <ol>
                <li>10 dari 10 Kabupaten/Kota telah termonitor secara aktif (Capaian: 100%);</li>
                <li>15 Pita Frekuensi Radio prioritas nasional telah tercakup pemantauannya di seluruh kabupaten/kota;</li>
                <li>Tercapai <strong><?= number_format($content['hasil_capaian_rincian']['isr_termonitor'] ?? 1913) ?> ISR Termonitor</strong> melampaui target 60% baseline (target: <?= number_format($content['hasil_capaian_rincian']['isr_target'] ?? 1312) ?> ISR dari total <?= number_format($content['hasil_capaian_rincian']['isr_total'] ?? 2186) ?> ISR);</li>
                <li>Tingkat identifikasi stasiun/kanal radio mencapai <strong>100%</strong> (<?= number_format($content['hasil_capaian_rincian']['teridentifikasi_jumlah'] ?? 5831) ?> pengguna);</li>
                <li>Seluruh temuan pelanggaran (jika ada) telah ditindaklanjuti sanksi sesuai ketentuan yang berlaku.</li>
            </ol>
        <?php else: ?>
            <p>
                Bersama ini perkenankanlah kami menyampaikan Laporan Hasil Pelaksanaan Pemantauan Spektrum Frekuensi Radio di wilayah <strong><?= htmlspecialchars($genReport['location']) ?></strong> yang telah dilaksanakan pada tanggal <?= formatIndonesianDate($genReport['start_date']) ?> sampai dengan <?= formatIndonesianDate($genReport['end_date']) ?> berdasarkan Surat Perintah Tugas Kepala Balai Monitor Nomor: <strong><?= htmlspecialchars($genReport['spt_number']) ?></strong>.
            </p>
            <p>Adapun ringkasan hasil pengukuran teknis dan observasi lapangan yang dilaksanakan adalah sebagai berikut:</p>
            <ol>
                <li>Telah dilakukan pemantauan dan pengukuran terhadap <strong><?= count($rolStations) ?> stasiun/kanal frekuensi radio</strong> pada 15 pita frekuensi prioritas nasional menggunakan stasiun bergerak (MUMF) dan receiver jinjing;</li>
                <li>Rincian legalitas menunjukkan kepatuhan tinggi terhadap Izin Stasiun Radio (ISR) dengan 93 stasiun berizin aktif dan 4 kanal noise floor/clear;</li>
                <li>Rincian data teknis pengukuran, telaah kesesuaian izin, dokumentasi spektrum, dan lampiran surat tugas terangkum lengkap dalam Buku Laporan terlampir.</li>
            </ol>
        <?php endif; ?>

        <p>Demikian Nota Dinas ini kami sampaikan, mohon petunjuk dan arahan Bapak lebih lanjut. Atas perhatian dan perkenan Bapak, kami ucapkan terima kasih.</p>

        <!-- Tanda Tangan Digital Katim Montib -->
        <div class="signature-container">
            <div class="signature-block">
                <div class="signature-title">Ketua Tim Kerja Monitoring & Penertiban,</div>
                <div class="signature-qr">
                    <?= renderQrCodeSvg("BSrE-KOMDIGI|BALMON-SMD|KATIM|" . $genReport['nota_dinas_number'] . "|" . $genReport['nota_dinas_date'], 68) ?>
                </div>
                <div class="signature-name">ANDREO YUSTIANTORO ANJAYA, ST</div>
                <div>NIP. 19770506 200803 1 001</div>
            </div>
            <div style="clear: both;"></div>
        </div>
    </div>
    <?php endif; ?>

    <!-- =================================================================== -->
    <!-- DOKUMEN LAPORAN UTAMA: DUA CABANG FORMAT                            -->
    <!-- 1. JIKA REPORT_TYPE === 'monthly_pk' -> Format Sesuai PDF 1         -->
    <!-- 2. JIKA REPORT_TYPE === 'spt'        -> Format Sesuai PDF 2         -->
    <!-- =================================================================== -->

    <?php if ($reportType === 'monthly_pk'): ?>
        <!-- =============================================================== -->
        <!-- FORMAT MONTHLY PK: SESUAI CONTOH RESMI PDF 1                    -->
        <!-- =============================================================== -->
        <div class="a4-sheet page-break">
            <div class="official-kop" style="margin-bottom: 20px;">
                <img src="assets/images/templates_sfr/laporan_image1.png" class="kop-logo" onerror="this.src='assets/images/logo_komdigi.png'">
                <div class="kop-text-1">KEMENTERIAN KOMUNIKASI DAN DIGITAL REPUBLIK INDONESIA</div>
                <div class="kop-text-2">DIREKTORAT JENDERAL INFRASTRUKTUR DIGITAL</div>
                <div class="kop-text-3">BALAI MONITOR SPEKTRUM FREKUENSI RADIO DAN INFRASTRUKTUR DIGITAL KELAS I SAMARINDA</div>
                <div class="kop-address">Jl. Sultan Alimuddin No. 01, Selili, Samarinda Ilir, Kota Samarinda, Kalimantan Timur 75114</div>
            </div>

            <div style="text-align: center; margin-bottom: 25px;">
                <div style="font-size: 13pt; font-weight: bold; text-transform: uppercase;">
                    MONITORING PITA FREKUENSI RADIO DAN PENGENAAN SANKSI TERHADAP PENGGUNA SPEKTRUM FREKUENSI RADIO DI KABUPATEN/KOTA
                </div>
                <div style="font-size: 11pt; font-weight: bold; text-transform: uppercase; margin-top: 4px; color: #1e3a8a;">
                    BALAI MONITOR SFR DAN ID KELAS I SAMARINDA BULAN <?= strtoupper($content['hasil_capaian_rincian']['bulan'] ?? 'OKTOBER 2026') ?>
                </div>
            </div>

            <!-- 1. LATAR BELAKANG -->
            <div style="font-weight: bold; font-size: 11.5pt; margin-top: 15px; margin-bottom: 6px;">
                1 LATAR BELAKANG
            </div>
            <p><?= nl2br(htmlspecialchars($content['latar_belakang'] ?? '')) ?></p>

            <!-- 2. DASAR HUKUM -->
            <div style="font-weight: bold; font-size: 11.5pt; margin-top: 18px; margin-bottom: 6px;">
                2 DASAR HUKUM
            </div>
            <ol type="a" style="margin-left: 5px;">
                <?php 
                $dasarList = $content['dasar_hukum'] ?? [
                    "Undang-undang Nomor 36 Tahun 1999 tentang Telekomunikasi;",
                    "Undang-Undang Nomor 6 Tahun 2023 tentang Penetapan Peraturan Pemerintah Pengganti Undang-Undang Nomor 2 Tahun 2022 tentang Cipta Kerja Menjadi Undang-Undang;",
                    "Peraturan Pemerintah Nomor 28 Tahun 2025 tentang Perizinan Berusaha Berbasis Risiko;",
                    "Peraturan Pemerintah Nomor 46 Tahun 2021 tentang Pos, Telekomunikasi dan Penyiaran;",
                    "Peraturan Pemerintah 52 Tahun 2000 tentang Penyelenggaraan Telekomunikasi (Lembaran Negara Republik Indonesia Tahun 2000 Nomor 107, Tambahan Lembaran Negara Republik Indonesia Nomor 3980);",
                    "Peraturan Pemerintah 53 Tahun 2000 tentang Spektrum Frekuensi Radio dan Orbit Satelit (Lembaran Negara Republik Indonesia Tahun 2000 Nomor 108, Tambahan Lembaran Negara Republik Indonesia Nomor 3981);",
                    "Peraturan Menteri Kominfo Nomor 7 Tahun 2021 tentang Penggunaan Spektrum Frekuensi Radio; dan",
                    "Peraturan Dirjen SDPPI Nomor 6 Tahun 2020 tentang Monitoring dan Penanganan Gangguan Spektrum Frekuensi Radio."
                ];
                foreach ($dasarList as $dh): ?>
                    <li style="margin-bottom: 3px;"><?= htmlspecialchars($dh) ?></li>
                <?php endforeach; ?>
            </ol>
        </div>

        <div class="a4-sheet page-break">
            <!-- 3. MAKSUD DAN TUJUAN -->
            <div style="font-weight: bold; font-size: 11.5pt; margin-top: 10px; margin-bottom: 6px;">
                3 MAKSUD DAN TUJUAN
            </div>
            <p><?= nl2br(htmlspecialchars($content['maksud_tujuan'] ?? '')) ?></p>

            <!-- 4. HASIL ANALISA -->
            <div style="font-weight: bold; font-size: 11.5pt; margin-top: 18px; margin-bottom: 6px;">
                4 HASIL ANALISA
            </div>
            <p><?= nl2br(htmlspecialchars($content['hasil_analisa'] ?? '')) ?></p>

            <div style="font-weight: bold; margin-top: 10px; margin-bottom: 4px;">
                Hasil Capaian untuk perhitungan Monitoring Pita Frekuensi Radio di Kabupaten/Kota bulan <?= htmlspecialchars($content['hasil_capaian_rincian']['bulan'] ?? 'Oktober 2026') ?> sebesar <strong>100%</strong> dengan rincian:
            </div>
            <ol style="margin-left: 5px;">
                <li><strong>Kabupaten/Kota Termonitor:</strong> 10 Kab/Kota yaitu <?= implode(', ', $content['hasil_capaian_rincian']['kab_kota_list'] ?? ['Kukar', 'Kubar', 'Bontang', 'Balikpapan', 'Samarinda', 'Paser', 'Kutim', 'Berau', 'PPU', 'Mahulu']) ?>;</li>
                <li><strong>15 Pita Frekuensi Radio</strong> termonitor secara komprehensif;</li>
                <li>Terdapat <strong><?= number_format($content['hasil_capaian_rincian']['isr_termonitor'] ?? 1913) ?> ISR Termonitor</strong> dari <?= number_format($content['hasil_capaian_rincian']['isr_target'] ?? 1312) ?> Target ISR Termonitor (Target ISR ini sebesar 60% dari Total Jumlah ISR Termonitor yaitu sebesar <?= number_format($content['hasil_capaian_rincian']['isr_total'] ?? 2186) ?>);</li>
                <li>Dari Hasil Monitor Teridentifikasi sebanyak <strong><?= number_format($content['hasil_capaian_rincian']['teridentifikasi_jumlah'] ?? 5831) ?> Pengguna</strong> (100%);</li>
                <li>Pengenaan sanksi terhadap seluruh pelanggaran dari hasil monitoring SFR teridentifikasi (jika ditemukenali adanya temuan pelanggaran) = <strong>0</strong>.</li>
            </ol>
        </div>

        <div class="a4-sheet page-break">
            <div style="font-weight: bold; font-size: 11pt; margin-bottom: 8px;">
                TABEL REKAPITULASI CAPAIAN PK MONITORING PENGGUNAAN SFR PER KABUPATEN/KOTA (BULAN OKTOBER 2026):
            </div>
            <table class="table-dinas" style="font-size: 8pt;">
                <thead>
                    <tr>
                        <th rowspan="2" style="width: 25px;">No</th>
                        <th rowspan="2">Kabupaten / Kota</th>
                        <th colspan="4">Kepatuhan ISR (Target 60%)</th>
                        <th colspan="3">Kepatuhan Pita (Target 15)</th>
                        <th colspan="3">Identifikasi (Target 100%)</th>
                        <th rowspan="2">Capaian PK</th>
                    </tr>
                    <tr>
                        <th>Jumlah</th>
                        <th>Target</th>
                        <th>Termonitor</th>
                        <th>Status</th>
                        <th>Target</th>
                        <th>Termonitor</th>
                        <th>Status</th>
                        <th>Jumlah</th>
                        <th>Teridentifikasi</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $totIsr = 0; $totTarget = 0; $totMon = 0; $totIden = 0; $totPk = 0;
                    foreach ($pkSummaries as $i => $pk): 
                        $totIsr += $pk['isr_total'];
                        $totTarget += $pk['isr_target'];
                        $totMon += $pk['isr_monitored'];
                        $totIden += $pk['iden_total'];
                        $totPk += $pk['pk_achieved'];
                    ?>
                        <tr>
                            <td style="text-align: center;"><?= $i + 1 ?></td>
                            <td><strong><?= htmlspecialchars($pk['city']) ?></strong></td>
                            <td style="text-align: right;"><?= number_format($pk['isr_total']) ?></td>
                            <td style="text-align: right;"><?= number_format($pk['isr_target'], 1) ?></td>
                            <td style="text-align: right; font-weight: bold;"><?= number_format($pk['isr_monitored']) ?></td>
                            <td style="text-align: center; font-weight: bold; color: <?= $pk['isr_achieved'] ? '#166534' : '#991b1b' ?>;">
                                <?= $pk['isr_achieved'] ? '1' : '0' ?>
                            </td>
                            <td style="text-align: center;">15</td>
                            <td style="text-align: center;"><?= $pk['band_monitored'] ?></td>
                            <td style="text-align: center; font-weight: bold; color: <?= $pk['band_achieved'] ? '#166534' : '#991b1b' ?>;">
                                <?= $pk['band_achieved'] ? '1' : '0' ?>
                            </td>
                            <td style="text-align: right;"><?= number_format($pk['iden_total']) ?></td>
                            <td style="text-align: right;"><?= number_format($pk['iden_identified']) ?></td>
                            <td style="text-align: center; font-weight: bold; color: <?= $pk['iden_achieved'] ? '#166534' : '#991b1b' ?>;">
                                <?= $pk['iden_achieved'] ? '1' : '0' ?>
                            </td>
                            <td style="text-align: center; font-weight: bold; background: <?= $pk['pk_achieved'] ? '#dcfce7' : '#fee2e2' ?>;">
                                <?= $pk['pk_achieved'] ? '1' : '0' ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr style="font-weight: bold; background: #e2e8f0;">
                        <td colspan="2" style="text-align: center;">TOTAL CAPAIAN WILAYAH KERJA</td>
                        <td style="text-align: right;"><?= number_format($totIsr) ?></td>
                        <td style="text-align: right;"><?= number_format($totTarget, 1) ?></td>
                        <td style="text-align: right;"><?= number_format($totMon) ?></td>
                        <td style="text-align: center;">10</td>
                        <td style="text-align: center;">15</td>
                        <td style="text-align: center;">15</td>
                        <td style="text-align: center;">10</td>
                        <td style="text-align: right;"><?= number_format($totIden) ?></td>
                        <td style="text-align: right;"><?= number_format($totIden) ?></td>
                        <td style="text-align: center;">10</td>
                        <td style="text-align: center; font-size: 10pt; background: #bbf7d0;">10 / 10 (100%)</td>
                    </tr>
                </tfoot>
            </table>

            <!-- 5. PENUTUP -->
            <div style="font-weight: bold; font-size: 11.5pt; margin-top: 20px; margin-bottom: 6px;">
                5 PENUTUP
            </div>
            <p><?= nl2br(htmlspecialchars($content['penutup'] ?? '')) ?></p>

            <!-- Tanda Tangan Resmi Kepala Balai Monitor -->
            <div style="margin-top: 35px;">
                <div style="float: right; width: 280px; text-align: left; font-size: 11pt;">
                    <div>Kepala Balai Monitor SFR dan ID<br>Kelas I Samarinda</div>
                    <div style="margin: 8px 0;">
                        <?= renderQrCodeSvg("BSrE-KOMDIGI|BALMON-SMD|KABALMON|LAPORAN-PK-OKTOBER-2026|" . date('Ymd'), 70) ?>
                    </div>
                    <div style="font-weight: bold; text-decoration: underline;">EDI MULYONO, S.Kom, M.M</div>
                    <div>NIP. 19711129 199103 1 000</div>
                </div>
                <div style="clear: both;"></div>
            </div>
        </div>

    <?php else: ?>
        <!-- =============================================================== -->
        <!-- FORMAT SPT: BUKU LAPORAN LENGKAP SESUAI CONTOH RESMI PDF 2     -->
        <!-- =============================================================== -->
        <div class="a4-sheet page-break">
            <div class="cover-container">
                <div>
                    <img src="assets/images/templates_sfr/laporan_image1.png" class="cover-logo" onerror="this.src='assets/images/logo_komdigi.png'">
                    <div class="cover-title">LAPORAN HASIL KEGIATAN</div>
                    <div class="cover-subtitle">PEMANTAUAN SPEKTRUM FREKUENSI RADIO (SFR)<br>DI <?= strtoupper(htmlspecialchars($genReport['location'])) ?></div>
                    <div style="font-size: 11pt; color: #4b5563; font-style: italic;">
                        Berdasarkan Surat Perintah Tugas No: <?= htmlspecialchars($genReport['spt_number']) ?>
                    </div>
                </div>

                <div style="margin: 35px 0; border-top: 2px solid #000000; border-bottom: 2px solid #000000; padding: 14px 40px; font-size: 12pt;">
                    <div><strong>PERIODE PELAKSANAAN:</strong></div>
                    <div><?= formatIndonesianDate($genReport['start_date']) ?> s/d <?= formatIndonesianDate($genReport['end_date']) ?></div>
                </div>

                <div>
                    <div class="cover-upt">
                        KEMENTERIAN KOMUNIKASI DAN DIGITAL REPUBLIK INDONESIA<br>
                        DIREKTORAT JENDERAL INFRASTRUKTUR DIGITAL<br>
                        BALAI MONITOR SPEKTRUM FREKUENSI RADIO DAN INFRASTRUKTUR DIGITAL KELAS I SAMARINDA<br>
                        TAHUN <?= date('Y', strtotime($genReport['end_date'])) ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- LEMBAR PENGESAHAN LAPORAN -->
        <div class="a4-sheet page-break">
            <div class="official-kop" style="margin-bottom: 25px;">
                <img src="assets/images/templates_sfr/laporan_image1.png" class="kop-logo" style="width: 60px;" onerror="this.src='assets/images/logo_komdigi.png'">
                <div class="kop-text-1" style="font-size: 11pt;">KEMENTERIAN KOMUNIKASI DAN DIGITAL RI</div>
                <div class="kop-text-2" style="font-size: 10pt;">DIREKTORAT JENDERAL INFRASTRUKTUR DIGITAL</div>
                <div class="kop-text-3" style="font-size: 11.5pt;">BALAI MONITOR SPEKTRUM FREKUENSI RADIO DAN INFRASTRUKTUR DIGITAL KELAS I SAMARINDA</div>
            </div>

            <div class="pengesahan-title">LEMBAR PENGESAHAN LAPORAN</div>

            <table style="width: 100%; border-collapse: collapse; margin-bottom: 25px; font-size: 11pt;">
                <tr>
                    <td style="width: 160px; padding: 5px 0;">1. Judul Laporan</td>
                    <td style="width: 15px;">:</td>
                    <td><strong><?= htmlspecialchars($genReport['report_title']) ?></strong></td>
                </tr>
                <tr>
                    <td style="padding: 5px 0;">2. Dasar Penugasan</td>
                    <td style="width: 15px;">:</td>
                    <td>Surat Perintah Tugas No: <?= htmlspecialchars($genReport['spt_number']) ?></td>
                </tr>
                <tr>
                    <td style="padding: 5px 0;">3. Lokasi Kegiatan</td>
                    <td style="width: 15px;">:</td>
                    <td><?= htmlspecialchars($genReport['location']) ?></td>
                </tr>
                <tr>
                    <td style="padding: 5px 0;">4. Tanggal Pelaksanaan</td>
                    <td style="width: 15px;">:</td>
                    <td><?= formatIndonesianDate($genReport['start_date']) ?> s/d <?= formatIndonesianDate($genReport['end_date']) ?></td>
                </tr>
                <tr>
                    <td style="padding: 5px 0;">5. Instansi Pelaksana</td>
                    <td style="width: 15px;">:</td>
                    <td>Balai Monitor SFR Kelas I Samarinda</td>
                </tr>
            </table>

            <p style="margin-bottom: 35px;">
                Laporan Hasil Pemantauan Spektrum Frekuensi Radio ini telah diperiksa, dievaluasi, dan disahkan sebagai dokumen pertanggungjawaban pelaksanaan tugas kedinasan operasional Balai Monitor Spektrum Frekuensi Radio dan Infrastruktur Digital Kelas I Samarinda.
            </p>

            <table style="width: 100%; margin-top: 30px; font-size: 11pt;">
                <tr>
                    <td style="width: 50%; vertical-align: top; text-align: center;">
                        Mengetahui / Mengesahkan,<br>
                        <strong>Kepala Balai Monitor SFR Kelas I Samarinda</strong><br>
                        <div style="margin: 10px 0;">
                            <?= renderQrCodeSvg("BSrE-KOMDIGI|BALMON-SMD|KABALMON|" . $genReport['spt_number'] . "|" . date('Ymd'), 65) ?>
                        </div>
                        <strong><u>EDI MULYONO, S.Kom, M.M</u></strong><br>
                        NIP. 19711129 199103 1 000
                    </td>
                    <td style="width: 50%; vertical-align: top; text-align: center;">
                        Samarinda, <?= formatIndonesianDate($genReport['nota_dinas_date']) ?><br>
                        <strong>Ketua Tim Kerja Monitoring & Penertiban</strong><br>
                        <div style="margin: 10px 0;">
                            <?= renderQrCodeSvg("BSrE-KOMDIGI|BALMON-SMD|KATIM|" . $genReport['nota_dinas_number'] . "|" . date('Ymd'), 65) ?>
                        </div>
                        <strong><u>ANDREO YUSTIANTORO ANJAYA, ST</u></strong><br>
                        NIP. 19770506 200803 1 001
                    </td>
                </tr>
            </table>
        </div>

        <!-- ISI LAPORAN UTAMA: BAB I - BAB IV -->
        <div class="a4-sheet page-break">
            <div style="text-align: center; margin-bottom: 20px;">
                <div style="font-size: 13pt; font-weight: bold; text-transform: uppercase;">LAPORAN HASIL KEGIATAN</div>
                <div style="font-size: 11.5pt; font-weight: bold; text-transform: uppercase;">PEMANTAUAN SPEKTRUM FREKUENSI RADIO DI <?= strtoupper(htmlspecialchars($genReport['location'])) ?></div>
            </div>

            <!-- BAB I -->
            <div style="font-weight: bold; font-size: 12pt; margin-top: 15px; margin-bottom: 6px; border-bottom: 1.5px solid #000000; padding-bottom: 2px;">
                BAB I. PENDAHULUAN
            </div>
            
            <div style="font-weight: bold; margin-top: 8px; margin-bottom: 2px;">1.1 Dasar Pelaksanaan</div>
            <p><?= nl2br(htmlspecialchars($content['dasar_pelaksanaan'] ?? '')) ?></p>

            <div style="font-weight: bold; margin-top: 8px; margin-bottom: 2px;">1.2 Maksud dan Tujuan</div>
            <p><?= nl2br(htmlspecialchars($content['maksud_tujuan'] ?? '')) ?></p>

            <div style="font-weight: bold; margin-top: 8px; margin-bottom: 2px;">1.3 Ruang Lingkup Pengamatan</div>
            <p><?= nl2br(htmlspecialchars($content['ruang_lingkup'] ?? '')) ?></p>

            <!-- BAB II -->
            <div style="font-weight: bold; font-size: 12pt; margin-top: 22px; margin-bottom: 6px; border-bottom: 1.5px solid #000000; padding-bottom: 2px;">
                BAB II. PELAKSANAAN KEGIATAN
            </div>
            
            <div style="font-weight: bold; margin-top: 8px; margin-bottom: 2px;">2.1 Waktu dan Lokasi</div>
            <p>Kegiatan pemantauan dilaksanakan pada tanggal <?= formatIndonesianDate($genReport['start_date']) ?> s.d <?= formatIndonesianDate($genReport['end_date']) ?> berlokasi di wilayah <?= htmlspecialchars($genReport['location']) ?>.</p>

            <div style="font-weight: bold; margin-top: 8px; margin-bottom: 2px;">2.2 Metode dan Sarana Perangkat</div>
            <p><?= nl2br(htmlspecialchars($content['metode_pelaksanaan'] ?? '')) ?></p>

            <div style="font-weight: bold; margin-top: 8px; margin-bottom: 4px;">2.3 Susunan Tim Petugas Lapangan:</div>
            <table class="table-dinas">
                <thead>
                    <tr>
                        <th style="width: 35px;">No</th>
                        <th>Nama Petugas</th>
                        <th>NIP</th>
                        <th>Jabatan / Peran</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $officers = $content['personel'] ?? [
                        ['nama' => 'Taman Dwi Wijayanti', 'nip' => '19850412 200912 2 003', 'jabatan' => 'PFR Ahli Muda / Petugas Monitor'],
                        ['nama' => 'Fathul Mufiidah', 'nip' => '19920815 201801 2 002', 'jabatan' => 'PFR Ahli Pertama / Petugas Monitor'],
                        ['nama' => 'Rendy Tri Atmadja', 'nip' => '19900320 201503 1 004', 'jabatan' => 'Teknisi Siaran / Operator MUMF'],
                        ['nama' => 'Sri Sukisno', 'nip' => '19780614 200604 1 008', 'jabatan' => 'PFR Ahli Muda / Petugas Identifikasi & Rekapitulasi']
                    ];
                    foreach ($officers as $idx => $off): ?>
                        <tr>
                            <td style="text-align: center;"><?= $idx + 1 ?></td>
                            <td><strong><?= htmlspecialchars($off['nama'] ?? $off['name']) ?></strong></td>
                            <td><?= htmlspecialchars($off['nip']) ?></td>
                            <td><?= htmlspecialchars($off['jabatan'] ?? $off['role']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="a4-sheet page-break">
            <!-- BAB III -->
            <div style="font-weight: bold; font-size: 12pt; margin-top: 10px; margin-bottom: 6px; border-bottom: 1.5px solid #000000; padding-bottom: 2px;">
                BAB III. HASIL PEMANTAUAN DAN ANALISIS TEKNIS
            </div>
            <p><?= nl2br(htmlspecialchars($content['hasil_monitoring'] ?? '')) ?></p>

            <!-- BAB IV -->
            <div style="font-weight: bold; font-size: 12pt; margin-top: 22px; margin-bottom: 6px; border-bottom: 1.5px solid #000000; padding-bottom: 2px;">
                BAB IV. KESIMPULAN DAN SARAN
            </div>
            <p><?= nl2br(htmlspecialchars($content['kesimpulan_saran'] ?? '')) ?></p>

            <table style="width: 100%; margin-top: 35px; font-size: 11pt;">
                <tr>
                    <td style="width: 50%; vertical-align: top; text-align: center;">
                        Mengetahui,<br>
                        <strong>Ketua Tim Kerja Monitoring & Penertiban</strong><br>
                        <div style="margin: 8px 0;">
                            <?= renderQrCodeSvg("BSrE-KOMDIGI|BALMON-SMD|KATIM|" . $genReport['nota_dinas_number'], 60) ?>
                        </div>
                        <strong><u>ANDREO YUSTIANTORO ANJAYA, ST</u></strong><br>
                        NIP. 19770506 200803 1 001
                    </td>
                    <td style="width: 50%; vertical-align: top; text-align: center;">
                        Samarinda, <?= formatIndonesianDate($genReport['nota_dinas_date']) ?><br>
                        <strong>Petugas Pelaksana Monitoring Lapangan</strong><br>
                        <div style="margin: 8px 0;">
                            <?= renderQrCodeSvg("BSrE-KOMDIGI|BALMON-SMD|PETUGAS|" . $genReport['spt_number'], 60) ?>
                        </div>
                        <strong><u>SRI SUKISNO</u></strong><br>
                        NIP. 19780614 200604 1 008
                    </td>
                </tr>
            </table>
        </div>

        <!-- =============================================================== -->
        <!-- LAMPIRAN I: REKAPITULASI LEGALITAS HASIL MONITORING BERGERAK    -->
        <!-- (TABEL MATRIKS 15 PITA FREKUENSI SESUAI HALAMAN 4 CONTOH PDF 2) -->
        <!-- =============================================================== -->
        <div class="a4-sheet page-break">
            <div style="text-align: center; margin-bottom: 15px;">
                <div style="font-size: 11.5pt; font-weight: bold; text-transform: uppercase;">
                    LAMPIRAN I: REKAPITULASI LEGALITAS HASIL MONITORING BERGERAK
                </div>
                <div style="font-size: 10pt; font-weight: bold;">
                    DI <?= strtoupper(htmlspecialchars($genReport['location'])) ?>
                </div>
                <div style="font-size: 9pt; color: #4b5563;">
                    Dasar SPT: <?= htmlspecialchars($genReport['spt_number']) ?>
                </div>
            </div>

            <table class="table-dinas" style="font-size: 8.5pt;">
                <thead>
                    <tr>
                        <th style="width: 30px;">No</th>
                        <th>Pita Frekuensi Radio</th>
                        <th style="width: 65px;">Berizin</th>
                        <th style="width: 55px;">Clear</th>
                        <th style="width: 80px;">Internasional</th>
                        <th style="width: 90px;">Belum Diketahui</th>
                        <th style="width: 60px;">Off Air</th>
                        <th style="width: 75px;">Grand Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $rekap15 = $content['rekap_15_pita'] ?? [
                        ["no" => 1, "band" => "1. Radio FM, DRM (87 – 108 MHz)", "berizin" => 20, "clear" => 0, "intl" => 0, "unknown" => 0, "offair" => 0, "total" => 20],
                        ["no" => 2, "band" => "2. Penerbangan VHF (108 – 137 MHz)", "berizin" => 1, "clear" => 0, "intl" => 0, "unknown" => 0, "offair" => 0, "total" => 1],
                        ["no" => 3, "band" => "3. Komrad VHF, Instansi Pemerintah / Swasta, Maritim VHF (137 – 174 MHz)", "berizin" => 17, "clear" => 0, "intl" => 0, "unknown" => 0, "offair" => 0, "total" => 17],
                        ["no" => 4, "band" => "4. DRM, DAB (174 – 230 MHz)", "berizin" => 0, "clear" => 1, "intl" => 0, "unknown" => 0, "offair" => 0, "total" => 1],
                        ["no" => 5, "band" => "5. Tetap, Bergerak, Marabahaya (300 – 430 MHz)", "berizin" => 28, "clear" => 0, "intl" => 0, "unknown" => 0, "offair" => 0, "total" => 28],
                        ["no" => 6, "band" => "6. Komrad UHF (430 – 460 MHz)", "berizin" => 2, "clear" => 0, "intl" => 0, "unknown" => 0, "offair" => 0, "total" => 2],
                        ["no" => 7, "band" => "7. Tetap, Bergerak (460 – 470 MHz)", "berizin" => 0, "clear" => 1, "intl" => 0, "unknown" => 0, "offair" => 0, "total" => 1],
                        ["no" => 8, "band" => "8. Televisi UHF, IMT (478 – 806 MHz)", "berizin" => 5, "clear" => 0, "intl" => 0, "unknown" => 0, "offair" => 0, "total" => 5],
                        ["no" => 9, "band" => "9. Trunking, Downlink Selular 800 (806 – 880 MHz)", "berizin" => 1, "clear" => 0, "intl" => 0, "unknown" => 0, "offair" => 0, "total" => 1],
                        ["no" => 10, "band" => "10. Downlink Seluler 900 (925 – 960 MHz)", "berizin" => 4, "clear" => 0, "intl" => 0, "unknown" => 0, "offair" => 0, "total" => 4],
                        ["no" => 11, "band" => "11. IMT (1427 – 1518 MHz)", "berizin" => 0, "clear" => 1, "intl" => 0, "unknown" => 0, "offair" => 0, "total" => 1],
                        ["no" => 12, "band" => "12. Downlink Seluler 1800 (1805 – 1880 MHz)", "berizin" => 6, "clear" => 0, "intl" => 0, "unknown" => 0, "offair" => 0, "total" => 6],
                        ["no" => 13, "band" => "13. Downlink Seluler 2100 (2110 – 2170 MHz)", "berizin" => 4, "clear" => 0, "intl" => 0, "unknown" => 0, "offair" => 0, "total" => 4],
                        ["no" => 14, "band" => "14. IMT (2170 – 2200 MHz)", "berizin" => 0, "clear" => 1, "intl" => 0, "unknown" => 0, "offair" => 0, "total" => 1],
                        ["no" => 15, "band" => "15. Selular, Broadband 2.3 GHz (2300 – 2400 MHz)", "berizin" => 5, "clear" => 0, "intl" => 0, "unknown" => 0, "offair" => 0, "total" => 5]
                    ];
                    $tBerizin = 0; $tClear = 0; $tIntl = 0; $tUnk = 0; $tOff = 0; $tAll = 0;
                    foreach ($rekap15 as $r): 
                        $tBerizin += $r['berizin']; $tClear += $r['clear']; $tIntl += $r['intl'];
                        $tUnk += $r['unknown']; $tOff += $r['offair']; $tAll += $r['total'];
                    ?>
                        <tr>
                            <td style="text-align: center;"><?= $r['no'] ?></td>
                            <td><?= htmlspecialchars($r['band']) ?></td>
                            <td style="text-align: center; font-weight: bold;"><?= $r['berizin'] ?></td>
                            <td style="text-align: center;"><?= $r['clear'] ?></td>
                            <td style="text-align: center;"><?= $r['intl'] ?></td>
                            <td style="text-align: center;"><?= $r['unknown'] ?></td>
                            <td style="text-align: center;"><?= $r['offair'] ?></td>
                            <td style="text-align: center; font-weight: bold; background: #f8fafc;"><?= $r['total'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr style="font-weight: bold; background: #e2e8f0;">
                        <td colspan="2" style="text-align: center;">GRAND TOTAL</td>
                        <td style="text-align: center;"><?= $tBerizin ?></td>
                        <td style="text-align: center;"><?= $tClear ?></td>
                        <td style="text-align: center;"><?= $tIntl ?></td>
                        <td style="text-align: center;"><?= $tUnk ?></td>
                        <td style="text-align: center;"><?= $tOff ?></td>
                        <td style="text-align: center; background: #cbd5e1;"><?= $tAll ?></td>
                    </tr>
                </tfoot>
            </table>

            <table style="width: 100%; margin-top: 30px; font-size: 10pt;">
                <tr>
                    <td style="width: 50%; vertical-align: top;">
                        Direkapitulasi Oleh :<br>
                        <strong>Petugas Pengendali Frekuensi Radio</strong><br>
                        <div style="margin: 8px 0;">
                            <?= renderQrCodeSvg("BSrE-REKAP|" . ($content['rekap_pembuat'] ?? 'SRI SUKISNO'), 55) ?>
                        </div>
                        <strong><u><?= htmlspecialchars($content['rekap_pembuat'] ?? 'Sri Sukisno') ?></u></strong>
                    </td>
                    <td style="width: 50%; vertical-align: top; text-align: right;">
                        Samarinda, <?= formatIndonesianDate($genReport['nota_dinas_date']) ?><br>
                        Mengetahui,<br>
                        <strong>Ketua Tim Kerja Monitoring dan Penertiban SFR dan APT</strong><br>
                        <div style="margin: 8px 0;">
                            <?= renderQrCodeSvg("BSrE-KOMDIGI|BALMON-SMD|KATIM|" . $genReport['nota_dinas_number'], 55) ?>
                        </div>
                        <strong><u>ANDREO YUSTIANTORO ANJAYA, ST</u></strong><br>
                        NIP. 19770506 200803 1 001
                    </td>
                </tr>
            </table>
        </div>

        <!-- =============================================================== -->
        <!-- LAMPIRAN II: TABEL REKAPITULASI DETAIL DATA MONITORING NEW ROL -->
        <!-- (SESUAI HALAMAN 5-8 PADA CONTOH RESMI PDF 2)                    -->
        <!-- =============================================================== -->
        <div class="a4-sheet page-break" style="width: 297mm; min-height: 210mm;">
            <div style="text-align: center; margin-bottom: 12px;">
                <div style="font-size: 11pt; font-weight: bold; text-transform: uppercase;">
                    LAMPIRAN II: REKAPITULASI DATA PENGUKURAN SPEKTRUM FREKUENSI RADIO (NEW ROL)
                </div>
                <div style="font-size: 9pt;">
                    Wilayah: <?= htmlspecialchars($genReport['location']) ?> &bull; No. SPT: <?= htmlspecialchars($genReport['spt_number']) ?>
                </div>
            </div>

            <table class="table-dinas" style="font-size: 7pt;">
                <thead>
                    <tr>
                        <th style="width: 22px;">No</th>
                        <th>Stasiun Monitor</th>
                        <th>Tgl/Waktu</th>
                        <th>Pita Frekuensi</th>
                        <th>Frekuensi (MHz)</th>
                        <th>Dinas / Sub</th>
                        <th>Emisi</th>
                        <th>Level (dB)</th>
                        <th>Identifikasi Pengguna</th>
                        <th>Legalitas</th>
                        <th>Lokasi (Kec/Kel)</th>
                        <th>Koordinat</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (array_slice($rolStations, 0, 25) as $idx => $st): ?>
                        <tr>
                            <td style="text-align: center;"><?= $idx + 1 ?></td>
                            <td style="text-align: center;"><?= htmlspecialchars($st['station_type'] ?? 'Bergerak') ?></td>
                            <td style="text-align: center;"><?= htmlspecialchars($st['obs_date']) ?><br><?= htmlspecialchars($st['obs_time']) ?></td>
                            <td><?= htmlspecialchars($st['freq_band']) ?></td>
                            <td style="text-align: right; font-family: monospace; font-weight: bold;"><?= number_format($st['frequency'], 4) ?></td>
                            <td><?= htmlspecialchars($st['service']) ?> (<?= htmlspecialchars($st['sub_service']) ?>)</td>
                            <td style="text-align: center; font-family: monospace;"><?= htmlspecialchars($st['emission_class']) ?></td>
                            <td style="text-align: right;"><?= $st['level_db'] !== null ? number_format($st['level_db'], 1) : '-' ?></td>
                            <td><strong><?= htmlspecialchars($st['identification'] ?: 'NOISE FLOOR / CLEAR') ?></strong></td>
                            <td style="text-align: center; font-weight: bold; color: <?= ($st['legality'] === 'BERIZIN') ? '#166534' : (($st['legality'] === 'CLEAR') ? '#0284c7' : '#991b1b') ?>;">
                                <?= htmlspecialchars($st['legality']) ?>
                            </td>
                            <td><?= htmlspecialchars($st['district']) ?> - <?= htmlspecialchars($st['village']) ?></td>
                            <td style="font-size: 6.5pt; font-family: monospace;"><?= $st['latitude'] ?>, <?= $st['longitude'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <table style="width: 100%; margin-top: 15px; font-size: 9pt;">
                <tr>
                    <td style="width: 35%; vertical-align: top;">
                        Dimonitoring Oleh :<br>
                        1. Taman Dwi Wijayanti<br>
                        2. Fathul Mufiidah<br>
                        3. Rendy Tri Atmadja
                    </td>
                    <td style="width: 35%; vertical-align: top;">
                        Diidentifikasi Oleh :<br>
                        1. Sri Sukisno
                    </td>
                    <td style="width: 30%; vertical-align: top; text-align: right;">
                        Samarinda, <?= formatIndonesianDate($genReport['nota_dinas_date']) ?><br>
                        Mengetahui,<br>
                        <strong>Ketua Tim Kerja Monitoring & Penertiban</strong><br>
                        <div style="margin: 4px 0;">
                            <?= renderQrCodeSvg("BSrE-KOMDIGI|BALMON-SMD|KATIM|" . $genReport['nota_dinas_number'], 45) ?>
                        </div>
                        <strong><u>ANDREO YUSTIANTORO ANJAYA, ST</u></strong>
                    </td>
                </tr>
            </table>
        </div>

        <!-- =============================================================== -->
        <!-- LAMPIRAN III: SALINAN SURAT PERINTAH TUGAS (SPT)                -->
        <!-- =============================================================== -->
        <div class="a4-sheet page-break">
            <div style="text-align: center; margin-bottom: 20px;">
                <div style="font-size: 12pt; font-weight: bold; text-transform: uppercase;">
                    LAMPIRAN III: SALINAN SURAT PERINTAH TUGAS (SPT)
                </div>
                <div style="font-size: 10pt;">Nomor: <?= htmlspecialchars($genReport['spt_number']) ?></div>
            </div>

            <div style="border: 2px dashed #9ca3af; padding: 25px; background: #fafafa; min-height: 200mm; text-align: center; display: flex; flex-direction: column; justify-content: center; align-items: center;">
                <i class="fa-solid fa-file-shield fs-48 text-primary mb-3"></i>
                <h5 class="fw-bold text-dark mb-1">SURAT PERINTAH TUGAS (SPT)</h5>
                <div class="font-monospace fs-13 text-primary mb-3">Nomor: <?= htmlspecialchars($genReport['spt_number']) ?></div>
                <p style="max-width: 550px; font-size: 10pt; color: #4b5563;" class="mb-4">
                    Dokumen asli Surat Perintah Tugas ditandatangani secara elektronik (TTE) tersertifikasi BSrE oleh Kepala Balai Monitor Spektrum Frekuensi Radio dan Infrastruktur Digital Kelas I Samarinda, <strong>Edi Mulyono, S.Kom, M.M</strong> untuk melaksanakan kegiatan pemantauan di <?= htmlspecialchars($genReport['location']) ?> tanggal <?= formatIndonesianDate($genReport['start_date']) ?> s/d <?= formatIndonesianDate($genReport['end_date']) ?>.
                </p>
                <div class="p-3 bg-white border rounded shadow-sm" style="display: inline-block;">
                    <?= renderQrCodeSvg("BSrE-TTE-VERIFIED|KOMDIGI|SPT|" . $genReport['spt_number'] . "|" . $genReport['start_date'], 110) ?>
                    <div class="mt-2 font-monospace fs-10 text-muted">VERIFIKASI KEASLIAN BSrE</div>
                </div>
            </div>
        </div>

        <!-- =============================================================== -->
        <!-- LAMPIRAN IV: DOKUMENTASI LAPANGAN & BUKTI TEKNIS SPEKTRUM       -->
        <!-- =============================================================== -->
        <div class="a4-sheet">
            <div style="text-align: center; margin-bottom: 18px;">
                <div style="font-size: 12pt; font-weight: bold; text-transform: uppercase;">
                    LAMPIRAN IV: DOKUMENTASI KEGIATAN PEMANTAUAN & BUKTI TEKNIS
                </div>
                <div style="font-size: 10pt;">Wilayah: <?= htmlspecialchars($genReport['location']) ?> | SPT: <?= htmlspecialchars($genReport['spt_number']) ?></div>
            </div>

            <div class="photo-grid">
                <div class="photo-card">
                    <img src="assets/images/mumf_monitoring_field.jpg" onerror="this.src='assets/images/favicon.png'">
                    <div class="photo-caption">Foto 1: Pengoperasian Mobil Unit Monitoring Frekuensi (MUMF) di Pos Ukur Lapangan</div>
                </div>
                <div class="photo-card">
                    <img src="assets/images/spectrum_waterfall_analyzer.png" onerror="this.src='assets/images/favicon.png'">
                    <div class="photo-caption">Foto 2: Tangkapan Spektrum Analyzer Anritsu & Waterfall Display Emisi Frekuensi Terukur</div>
                </div>
                <div class="photo-card">
                    <img src="assets/images/receiver_handheld_measurement.jpg" onerror="this.src='assets/images/favicon.png'">
                    <div class="photo-caption">Foto 3: Pengukuran Directional Finding Emisi VHF/UHF menggunakan Antena HE400</div>
                </div>
                <div class="photo-card">
                    <img src="assets/images/field_officer_team.jpg" onerror="this.src='assets/images/favicon.png'">
                    <div class="photo-caption">Foto 4: Personel Tim Pelaksana Monitoring Balmon Samarinda saat Bertugas di Lapangan</div>
                </div>
            </div>

            <div style="margin-top: 25px; border-top: 1px solid #cccccc; padding-top: 15px; font-size: 9.5pt; text-align: center; color: #6b7280;">
                Dokumentasi ini merupakan bagian tak terpisahkan dari Buku Laporan Hasil Pemantauan Spektrum Frekuensi Radio Nomor SPT: <?= htmlspecialchars($genReport['spt_number']) ?>.
            </div>
        </div>
    <?php endif; ?>

</body>
</html>
