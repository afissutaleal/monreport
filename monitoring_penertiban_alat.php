<?php
// monitoring_penertiban_alat.php
// Halaman Operasi Penertiban Alat & Perangkat Telekomunikasi (Penertiban APT)
// Terintegrasi dengan Surat Teguran (ttd Kabalmon), Undangan Klarifikasi, BA Penghentian, BA Penyegelan, BA Kesanggupan UU, dan BA Serah Terima

require_once __DIR__ . '/includes/auth.php';
requireAuth();
require_once __DIR__ . '/includes/category_definitions.php';
require_once __DIR__ . '/includes/modules/monitoring_year_helper.php';
require_once __DIR__ . '/includes/penertiban_helper.php';
require_once __DIR__ . '/includes/modules/monitoring_smart/smart_apt_helper.php';

$categoryId = 8; // Penertiban Alat Telekomunikasi
$pdo = getDbConnection();
$currentUser = currentUser();
$selectedYear = monGetSelectedYear();
$availableYears = monGetAvailableYears();

$smartUploadErr = '';
$smartUploadOk = '';
$penAptActTabForce = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload_smart_apt') {
    $penAptActTabForce = 'rekap';
    if (!isset($_FILES['smart_file']) || ($_FILES['smart_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $smartUploadErr = 'Pilih file CSV atau XLSX hasil ekspor Kepatuhan APT SMART terlebih dahulu.';
    } else {
        $origName = (string)($_FILES['smart_file']['name'] ?? 'smart_kepatuhan.csv');
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!in_array($ext, ['csv', 'xlsx'], true)) {
            $smartUploadErr = 'Format file tidak didukung. Gunakan file .csv atau .xlsx dari Aplikasi SMART.';
        } else {
            try {
                $cnt = smartAptImportFile($pdo, (string)$_FILES['smart_file']['tmp_name'], $ext, (int)$selectedYear, 'kepatuhan_apt', $origName);
                if ($cnt > 0) {
                    $smartUploadOk = 'Berhasil mengimpor ' . number_format($cnt, 0, ',', '.') . ' baris Kepatuhan APT dari ' . $origName . ' (TA ' . (int)$selectedYear . ').';
                } else {
                    $smartUploadErr = 'Tidak ada baris valid yang ditemukan di file ' . $origName . '.';
                }
            } catch (Throwable $e) {
                $smartUploadErr = 'Gagal memproses file SMART: ' . $e->getMessage();
            }
        }
    }
}

// 1. Fetch metadata kategori
$stmtCat = $pdo->prepare("SELECT * FROM monitoring_categories WHERE id = ?");
$stmtCat->execute([$categoryId]);
$category = $stmtCat->fetch();
if (!$category) {
    die("Kategori Penertiban APT tidak ditemukan.");
}

$pageTitle = "Operasi Penertiban Alat & Perangkat Telekomunikasi (Penertiban APT)";
$pageStyles = ['pages/monitoring.css', 'pages/category-workspaces.css', 'pages/monitoring-workspace.css'];

// 2. Fetch petugas untuk dropdown
$officers = $pdo->query("SELECT id, name, nip, jabatan, role FROM users ORDER BY name ASC")->fetchAll();

// 3. Fetch list laporan penertiban APT (filtered by selected year)
$stmtReports = $pdo->prepare("
    SELECT r.*, u.name as officer_name, u.avatar as officer_avatar, v.name as verifier_name
    FROM monitoring_reports r
    JOIN users u ON r.user_id = u.id
    LEFT JOIN users v ON r.verified_by = v.id
    WHERE r.category_id = ? AND " . sqlYear('r.date_monitored') . " = ?
    ORDER BY r.date_monitored DESC, r.id DESC
");
$stmtReports->execute([$categoryId, (string)$selectedYear]);
$reports = $stmtReports->fetchAll();

// 4. Hitung Statistik Kasus APT
$totalKasus = count($reports);
$countNonCert = 0;
$countNonStandar = 0;
$countVerified = 0;

foreach ($reports as $r) {
    $tech = json_decode($r['technical_data'] ?? '{}', true) ?: [];
    $pen = $tech['penertiban_data'] ?? [];
    $jKasus = $pen['jenis_kasus'] ?? 'apt_tidak_bersertifikat';
    if ($jKasus === 'apt_tidak_standar') {
        $countNonStandar++;
    } else {
        $countNonCert++;
    }
    if ($r['status'] === 'verified') {
        $countVerified++;
    }
}

$targetAnnual = (int)($category['target_annual'] ?? 10);
$pctReal = $targetAnnual > 0 ? min(100, round(($totalKasus / $targetAnnual) * 100, 1)) : 0;

// 11 Warna Aksen & Gradien Selaras dengan Halaman Ikhtisar Utama
$catShortNames = [
    1  => 'SFR',
    2  => 'Microwavelink',
    3  => 'Radio FM',
    4  => 'TV Digital',
    5  => 'HF',
    6  => 'Perangkat APT',
    7  => 'Tertib SFR',
    8  => 'Tertib APT',
    9  => 'Penugasan',
    10 => 'Gangguan',
    11 => 'QoS',
];

$catColorById = [
    1  => '#1D4ED8',
    2  => '#EA580C',
    3  => '#059669',
    4  => '#7C3AED',
    5  => '#D97706',
    6  => '#0891B2',
    7  => '#DC2626',
    8  => '#0D9488',
    9  => '#DB2777',
    10 => '#475569',
    11 => '#4F46E5',
];

$catGradients = [
    1  => 'linear-gradient(135deg, #1E40AF 0%, #2563EB 55%, #1D4ED8 100%)',
    2  => 'linear-gradient(135deg, #C2410C 0%, #EA580C 55%, #F97316 100%)',
    3  => 'linear-gradient(135deg, #065F46 0%, #059669 55%, #10B981 100%)',
    4  => 'linear-gradient(135deg, #5B21B6 0%, #7C3AED 55%, #8B5CF6 100%)',
    5  => 'linear-gradient(135deg, #92400E 0%, #D97706 55%, #F59E0B 100%)',
    6  => 'linear-gradient(135deg, #0E7490 0%, #0891B2 55%, #06B6D4 100%)',
    7  => 'linear-gradient(135deg, #991B1B 0%, #DC2626 55%, #EF4444 100%)',
    8  => 'linear-gradient(135deg, #115E59 0%, #0D9488 55%, #14B8A6 100%)',
    9  => 'linear-gradient(135deg, #9D174D 0%, #DB2777 55%, #F43F5E 100%)',
    10 => 'linear-gradient(135deg, #0F172A 0%, #1E293B 55%, #334155 100%)',
    11 => 'linear-gradient(135deg, #312E81 0%, #4338CA 55%, #4F46E5 100%)',
];

$activeCatColor = $catColorById[$categoryId] ?? '#0D9488';
$activeCatGradient = $catGradients[$categoryId] ?? 'linear-gradient(135deg, #115E59 0%, #0D9488 55%, #14B8A6 100%)';

$allCatStmt = $pdo->query("SELECT id, name, short_title FROM monitoring_categories ORDER BY id ASC");
$allCategoriesList = $allCatStmt ? $allCatStmt->fetchAll() : [];
$catUrlMap = [
    1 => 'monitoring_spektrum.php',
    2 => 'monitoring_microwavelink.php',
    3 => 'monitoring_radio_fm.php',
    4 => 'monitoring_tv_digital.php',
    5 => 'monitoring_hf.php',
    6 => 'monitoring_alat.php',
    7 => 'monitoring_penertiban_frekuensi.php',
    8 => 'monitoring_penertiban_alat.php',
    9 => 'monitoring_penugasan_lainnya.php',
    10 => 'monitoring_penanganan_gangguan.php',
    11 => 'monitoring_kualitas_layanan.php',
];

require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/nav_header.php';
require_once __DIR__ . '/includes/chatbox.php';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<div class="content-body">
    <div class="container-fluid">
                <!-- Styling khusus banner & modul telah dipindahkan ke assets/css/pages/monitoring.css (Cachable) -->
        <style>
        .cat-hero-banner {
            background: <?= $activeCatGradient ?> !important;
            box-shadow: 0 12px 32px <?= $activeCatColor ?>35, 0 2px 8px rgba(0, 0, 0, 0.05) !important;
        }
        .btn-cat-white {
            color: <?= $activeCatColor ?> !important;
        }
        </style>

        <!-- Breadcrumb & Dropdown Ganti Kategori -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <ol class="breadcrumb mb-1 fs-12">
                    <li class="breadcrumb-item"><a href="index.php?year=<?= (int)$selectedYear ?>" class="text-decoration-none text-muted"><i class="fa-solid fa-house-chimney me-1"></i> Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="kegiatan_monitoring.php?year=<?= (int)$selectedYear ?>" class="text-decoration-none text-muted">Kegiatan Monitoring</a></li>
                    <li class="breadcrumb-item active text-dark fw-bold"><?= htmlspecialchars($category['short_title'] ?: $category['name']) ?> (TA <?= (int)$selectedYear ?>)</li>
                </ol>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <?= monRenderYearToolbar($selectedYear, $availableYears) ?>
            </div>
        </div>

        <?php if (!empty($_GET['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show fs-13 py-2 mb-3">
                <i class="fa fa-check-circle me-1"></i> <?= htmlspecialchars($_GET['success']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (!empty($smartUploadOk)): ?>
            <div class="alert alert-success alert-dismissible fade show border-0 shadow-xs mb-3" role="alert">
                <i class="fa fa-check-circle me-1"></i> <?= htmlspecialchars($smartUploadOk) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if (!empty($smartUploadErr)): ?>
            <div class="alert alert-danger alert-dismissible fade show border-0 shadow-xs mb-3" role="alert">
                <i class="fa fa-exclamation-triangle me-1"></i> <?= htmlspecialchars($smartUploadErr) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php
        require_once __DIR__ . '/includes/modules/category_workspaces/_bento_widgets.php';
        require_once __DIR__ . '/includes/modules/category_workspaces/_sfr_style_tabs.php';
        $penAptAccent = '#0D9488';
        $penAptPrep = cwSfrPrepareData($pdo, (int)$categoryId, (int)$selectedYear, $reports);
        $smartKepStats = smartAptGetSummaryStats($pdo, (int)$selectedYear, 'kepatuhan_apt');
        [$penAptMapReports, $penAptMapPrep] = smartAptBuildMapInputs($smartKepStats, $reports, $penAptPrep);
        $penAptActTab = $penAptActTabForce !== '' ? $penAptActTabForce : (in_array(($_GET['tab'] ?? ''), ['overview', 'form', 'drafts', 'rekap'], true) ? $_GET['tab'] : 'overview');
        $penAptRekapBadge = !empty($smartKepStats['rows']) ? (int)$smartKepStats['total'] : count($reports);
        echo cwRenderSfrTabNav($penAptActTab, $penAptAccent, count($penAptPrep['draftReports']), $penAptRekapBadge, (int)$categoryId);
        ?>

        <div class="tab-content mws-root" id="cwTabContent" style="--mws-accent: <?= $penAptAccent ?>; --mws-accent-soft: <?= $penAptAccent ?>1f;">
            <div class="tab-pane fade <?= $penAptActTab === 'overview' ? 'show active' : '' ?>" id="cwTabOverview" role="tabpanel">
                <?= cwRenderSfrGisAndMatrix((int)$categoryId, $penAptAccent, $category, $penAptMapReports, $penAptMapPrep) ?>

        <!-- Filter Skenario & Data Table Card -->
        <div class="row">
            <div class="col-12">
                <div class="card border-0 shadow-sm" style="border-radius: 14px;">
                    <div class="card-header border-0 pb-0 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <h5 class="fw-bold mb-0 text-dark">Data Kasus Penertiban APT &amp; Kelengkapan Berita Acara</h5>
                            <small class="text-muted">Hasil penindakan pasar, instalasi booster &amp; perangkat telekomunikasi ilegal</small>
                        </div>
                        <!-- Filter Tabs & Table Actions -->
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <div class="btn-group btn-group-sm" role="group">
                                <button type="button" class="btn btn-outline-warning active filter-btn" onclick="filterTableKasusApt('all', this)">Semua (<?= $totalKasus ?>)</button>
                                <button type="button" class="btn btn-outline-warning filter-btn" onclick="filterTableKasusApt('apt_tidak_bersertifikat', this)">Non-Sertifikat (<?= $countNonCert ?>)</button>
                                <button type="button" class="btn btn-outline-warning filter-btn" onclick="filterTableKasusApt('apt_tidak_standar', this)">Non-Standar Teknis (<?= $countNonStandar ?>)</button>
                            </div>
                            <a href="export.php?category_id=8" class="btn btn-light border btn-sm rounded-pill px-3 fw-semibold">
                                <i class="fa fa-file-excel text-success me-1"></i> Ekspor
                            </a>
                            <button type="button" class="btn cw-btn-action-accent btn-sm rounded-pill px-3 fw-bold" style="--cw-accent:#0D9488;" onclick="openModalTambahPenertibanApt()">
                                <i class="fa fa-plus-circle me-1"></i> Buat Berkas APT
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle data-table-balmon mb-0" id="tablePenertibanApt">
                                <thead class="bg-light fs-12 text-uppercase text-muted">
                                    <tr>
                                        <th style="width: 135px;">Kode</th>
                                        <th style="width: 100px;">Tanggal</th>
                                        <th>Target / Pihak</th>
                                        <th>Perangkat</th>
                                        <th>Pelanggaran</th>
                                        <th>Lokasi</th>
                                        <th class="text-center">Berkas</th>
                                        <th>Petugas PPNS</th>
                                        <th class="text-center" style="width: 155px;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="fs-13">
                                    <?php if (empty($reports)): ?>
                                        <tr>
                                            <td colspan="9" class="text-center py-4 text-muted">
                                                <i class="fa fa-folder-open fs-2 mb-2 d-block text-secondary"></i>
                                                Belum ada data kasus penertiban APT yang diinput. Klik tombol <strong>Buat Berkas Penertiban APT</strong> di atas.
                                            </td>
                                        </tr>
                                    <?php endif; ?>

                                    <?php foreach ($reports as $idx => $rep): 
                                        $tech = json_decode($rep['technical_data'] ?? '{}', true) ?: [];
                                        $pen = $tech['penertiban_data'] ?? [];
                                        $jKasus = $pen['jenis_kasus'] ?? 'apt_tidak_bersertifikat';
                                    ?>
                                        <tr class="row-kasus-apt" data-kasus="<?= $jKasus ?>">
                                            <td class="text-nowrap">
                                                <strong class="font-monospace fs-12" style="color: #ea580c;"><?= htmlspecialchars($rep['report_code']) ?></strong>
                                            </td>
                                            <td class="font-mono-code fs-12 text-nowrap"><?= date('d/m/Y', strtotime($rep['date_monitored'])) ?></td>
                                            <td style="min-width: 200px; max-width: 260px;">
                                                <div class="fw-bold text-dark text-wrap" style="white-space: normal; word-break: break-word; line-height: 1.38;" title="<?= htmlspecialchars($rep['target_name'] . ' — ' . $rep['title']) ?>"><?= htmlspecialchars($rep['target_name']) ?></div>
                                            </td>
                                            <td class="text-nowrap">
                                                <span class="badge bg-light text-dark border fs-11">
                                                    <?= htmlspecialchars($tech['device_confiscated'] ?? ($rep['frequency'] ?: 'Booster / Repeater Liar')) ?>
                                                </span>
                                            </td>
                                            <td class="text-nowrap">
                                                <?php if ($jKasus === 'apt_tidak_standar'): ?>
                                                    <span class="badge bg-warning bg-opacity-15 text-dark border border-warning border-opacity-50 fs-11">Non-Standar</span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger bg-opacity-15 text-danger border border-danger border-opacity-50 fs-11">Non-Sertifikat</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-nowrap fs-12"><?= htmlspecialchars($rep['location']) ?></td>
                                            <td class="text-center text-nowrap">
                                                <button type="button" class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 fs-11 rounded-pill px-2.5 py-1" onclick="bukaModalBerkasPenertibanApt(<?= $rep['id'] ?>)">
                                                    6/6 Dokumen
                                                </button>
                                            </td>
                                            <td class="fs-12 text-truncate" style="max-width: 150px;">
                                                <?= htmlspecialchars($pen['pihak1_nama'] ?? ($tech['ppns_officer'] ?? 'Andreo Yustiantoro Anjaya, ST')) ?>
                                            </td>
                                            <td class="text-center text-nowrap">
                                                <!-- Buka Modal Preview Berkas Lengkap -->
                                                <button type="button" class="btn btn-warning text-white btn-xs rounded-pill px-2.5 fw-semibold shadow-xs me-1" style="background-color: #f97316; border-color: #ea580c;" onclick="bukaModalBerkasPenertibanApt(<?= $rep['id'] ?>)" title="Lihat & Cetak 6 Dokumen Penertiban APT">
                                                    <i class="fa fa-file-signature me-1"></i> Dokumen &amp; BA
                                                </button>
                                                <!-- Edit Form -->
                                                <button type="button" class="btn btn-outline-secondary btn-xs sharp" onclick="editKasusPenertibanApt(<?= $rep['id'] ?>)" title="Edit Data Penertiban APT">
                                                    <i class="fa fa-pen"></i>
                                                </button>
                                                <!-- Link Detail -->
                                                <a href="report_detail.php?id=<?= $rep['id'] ?>" class="btn btn-outline-primary btn-xs sharp" title="Buka Detail Laporan">
                                                    <i class="fa fa-eye"></i>
                                                </a>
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
            </div><!-- /#cwTabOverview -->

            <!-- TAB 2: INPUT LAPORAN PENERTIBAN APT -->
            <div class="tab-pane fade <?= $penAptActTab === 'form' ? 'show active' : '' ?>" id="cwTabForm" role="tabpanel">
                <div class="cw-bento-card p-4 mb-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 pb-3 mb-3 border-bottom">
                        <div>
                            <h5 class="fw-bold mb-0 fs-15"><i class="fa-solid fa-shield-halved text-success me-1.5"></i> Input Berkas Operasi Penertiban APT (6 Dokumen Resmi)</h5>
                            <small class="text-muted fs-11.5">Buat berkas penindakan Alat &amp; Perangkat Telekomunikasi (Non-Sertifikat SDPPI / Non-Standar Teknis) beserta Berita Acara lengkap.</small>
                        </div>
                        <button type="button" class="btn btn-sm rounded-pill px-4 fw-bold mws-btn-accent" style="--mws-accent: #0D9488;" onclick="openModalTambahPenertibanApt()">
                            <i class="fa-solid fa-plus-circle me-1"></i> Buka Formulir Penertiban APT
                        </button>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="p-3 rounded-3 border" style="background: var(--mr-surface-inset, #f8fafc);">
                                <span class="badge bg-danger mb-2">Pasal 502 PP 28/2025</span>
                                <h6 class="fw-bold mb-1">APT Tanpa Sertifikat / Non-Label SDPPI</h6>
                                <p class="text-muted fs-12 mb-0">Booster seluler ilegal, signal jammer, fake BTS, maupun perangkat radio tanpa sertifikat Komdigi/SDPPI.</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 rounded-3 border" style="background: var(--mr-surface-inset, #f8fafc);">
                                <span class="badge bg-warning text-dark mb-2">Standar Teknis</span>
                                <h6 class="fw-bold mb-1">APT Tidak Memenuhi Standar Teknis</h6>
                                <p class="text-muted fs-12 mb-0">Perangkat yang mengalami modifikasi atau emisi tidak sesuai standar teknis yang berlaku.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?= cwRenderSfrDraftTab($penAptActTab, $penAptAccent, $category, $penAptPrep['draftReports'], $penAptPrep['officialReports'], (int)$selectedYear, "openModalTambahPenertibanApt()") ?>
            <?= smartAptRenderRekapPane($penAptActTab, $penAptAccent, (int)$selectedYear, 'kepatuhan_apt', $smartKepStats, 'Rekap Aplikasi SMART — Kepatuhan & Penertiban APT', 'Data pelanggaran sertifikat/label & tindak lanjut (Surat Teguran, BA Pemeriksaan, BA Segel, BA Serah Terima) dari Aplikasi SMART.') ?>
        </div>
        <?= cwRenderSfrStyleScripts() ?>
    </div>
</div>

<!-- ============================================================== -->
<!-- MODAL: DOKUMEN & BERITA ACARA PENERTIBAN APT (VIEW & PRINT SUITE) -->
<!-- ============================================================== -->
<div class="modal fade" id="modalBerkasPenertibanApt" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            <div class="modal-header bg-white border-bottom py-2.5 px-4 d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center">
                    <div class="rounded-3 bg-warning bg-opacity-10 text-warning p-2 me-2.5">
                        <i class="material-symbols-outlined fs-20" style="color: #f97316;">security</i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold text-dark mb-0" id="modalBerkasAptTitle">Berkas Dokumen Penertiban APT</h5>
                        <small class="text-muted" id="modalBerkasAptSub">Kelengkapan 6 Berkas Resmi Balai Monitor Samarinda</small>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-outline-warning btn-sm rounded-pill px-3 fw-bold" style="color: #ea580c; border-color: #f97316;" onclick="cetakDocAktifApt()">
                        <i class="fa fa-print me-1.5"></i> Cetak Lembar Ini
                    </button>
                    <button type="button" class="btn btn-warning text-white btn-sm rounded-pill px-3 fw-bold shadow-xs" style="background-color: #f97316; border-color: #ea580c;" onclick="cetakBundleSemuaDocApt()">
                        <i class="fa fa-copy me-1.5"></i> Cetak Semua Berkas (Bundle)
                    </button>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>

            <!-- Tab Bar Navigasi 6 Dokumen APT -->
            <div class="bg-light px-4 pt-2 border-bottom">
                <ul class="nav nav-tabs border-0 flex-nowrap" id="tabDocsPenertibanApt" role="tablist" style="overflow-x: auto; gap: 4px;">
                    <li class="nav-item">
                        <button class="nav-link active fw-semibold fs-12 py-2 px-3 text-nowrap rounded-top text-primary" id="tab-ba-periksa-apt-btn" data-bs-toggle="tab" data-bs-target="#tab-ba-periksa-apt" role="tab">
                            📋 1. BA Pemeriksaan APT
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link fw-semibold fs-12 py-2 px-3 text-nowrap rounded-top text-danger" id="tab-teguran-apt-btn" data-bs-toggle="tab" data-bs-target="#tab-teguran-apt" role="tab">
                            📄 2. Surat Teguran (Kabalmon)
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link fw-semibold fs-12 py-2 px-3 text-nowrap rounded-top" id="tab-ba-segel-apt-btn" data-bs-toggle="tab" data-bs-target="#tab-ba-segel-apt" role="tab">
                            🔒 3. BA Penyegelan
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link fw-semibold fs-12 py-2 px-3 text-nowrap rounded-top" id="tab-ba-serah-apt-btn" data-bs-toggle="tab" data-bs-target="#tab-ba-serah-apt" role="tab">
                            🤝 4. BA Serah Terima
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link fw-semibold fs-12 py-2 px-3 text-nowrap rounded-top" id="tab-ba-sanggup-apt-btn" data-bs-toggle="tab" data-bs-target="#tab-ba-sanggup-apt" role="tab">
                            📝 5. BA Kesanggupan UU
                        </button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link fw-semibold fs-12 py-2 px-3 text-nowrap rounded-top" id="tab-undangan-apt-btn" data-bs-toggle="tab" data-bs-target="#tab-undangan-apt" role="tab">
                            ✉️ 6. Undangan Klarifikasi
                        </button>
                    </li>
                </ul>
            </div>

            <!-- Isi Dokumen (Preview HTML Asli) -->
            <div class="modal-body p-3 p-md-4 bg-light" style="min-height: 500px;">
                <div id="modalLoadingSpinnerApt" class="text-center py-5">
                    <div class="spinner-border text-warning" role="status"></div>
                    <div class="text-muted fs-13 mt-2">Memuat seluruh berkas penertiban APT...</div>
                </div>

                <div class="tab-content" id="tabDocsContentApt" style="display: none;">
                    <div class="tab-pane fade show active" id="tab-ba-periksa-apt" role="tabpanel">
                        <div id="docBaPeriksaAptContainer" class="bg-white shadow-sm rounded-3 p-2"></div>
                    </div>
                    <div class="tab-pane fade" id="tab-teguran-apt" role="tabpanel">
                        <div id="docTeguranContainerApt" class="bg-white shadow-sm rounded-3 p-2"></div>
                    </div>
                    <div class="tab-pane fade" id="tab-ba-segel-apt" role="tabpanel">
                        <div id="docBaSegelContainerApt" class="bg-white shadow-sm rounded-3 p-2"></div>
                    </div>
                    <div class="tab-pane fade" id="tab-ba-serah-apt" role="tabpanel">
                        <div id="docBaSerahContainerApt" class="bg-white shadow-sm rounded-3 p-2"></div>
                    </div>
                    <div class="tab-pane fade" id="tab-ba-sanggup-apt" role="tabpanel">
                        <div id="docBaSanggupContainerApt" class="bg-white shadow-sm rounded-3 p-2"></div>
                    </div>
                    <div class="tab-pane fade" id="tab-undangan-apt" role="tabpanel">
                        <div id="docUndanganContainerApt" class="bg-white shadow-sm rounded-3 p-2"></div>
                    </div>
                </div>

                <!-- Hidden Bundle Container for Print All -->
                <div id="docBundleHiddenContainerApt" style="display: none;"></div>
            </div>

            <div class="modal-footer bg-white border-top py-2 px-4 d-flex justify-content-between align-items-center">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-warning btn-sm" style="color: #ea580c; border-color: #f97316;" id="btnEditDariModalApt" onclick="editDariModalPreviewApt()">
                        <i class="fa fa-pen me-1"></i> Edit Data / Penomoran Dokumen APT
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ============================================================== -->
<!-- MODAL: FORMULIR INPUT & EDIT DATA PENERTIBAN APT LENGKAP -->
<!-- ============================================================== -->
<div class="modal fade" id="modalFormPenertibanApt" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            <div class="modal-header bg-white border-bottom py-3 px-4">
                <div class="d-flex align-items-center">
                    <div class="rounded-3 text-white p-2 me-2.5" style="background-color: #f97316;">
                        <i class="fa fa-shield-alt"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold text-dark mb-0" id="formModalAptTitle">Formulir Berkas Penertiban APT</h5>
                        <small class="text-muted">Penerbitan BA Pemeriksaan APT (Format Ditjen SDPPI), Surat Teguran &amp; Berita Acara Lengkap</small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form id="formPenertibanApt" onsubmit="simpanDataPenertibanApt(event)">
                <input type="hidden" name="action" value="save_penertiban">
                <input type="hidden" name="category_id" value="8">
                <input type="hidden" name="report_id" id="form_apt_report_id" value="0">

                <div class="modal-body p-4 fs-13">
                    <!-- SEKSI 1: PILIHAN SKENARIO PELANGGARAN APT -->
                    <div class="p-3 mb-3 rounded-3 border" style="background: #fffaf5; border-color: #ffedd5 !important;">
                        <label class="form-label fw-bold d-block mb-2" style="color: #ea580c;">
                            <i class="fa fa-list-check me-1"></i> Skenario Pelanggaran Alat &amp; Perangkat Telekomunikasi (APT) <span class="text-danger">*</span>
                        </label>
                        <div class="row g-2">
                            <div class="col-md-6">
                                <div class="form-check custom-radio-box p-2.5 rounded-3 border bg-white cursor-pointer h-100">
                                    <input class="form-check-input ms-0 me-2" type="radio" name="jenis_kasus" id="kasus_apt_noncert" value="apt_tidak_bersertifikat" checked>
                                    <label class="form-check-label fw-bold text-dark cursor-pointer" for="kasus_apt_noncert">
                                        1. Tidak Bersertifikat Resmi Ditjen SDPPI
                                        <small class="d-block text-muted fw-normal mt-0.5">Tidak memiliki sertifikat tipe / label palsu / impor ilegal (Pasal 502 PP 28/2025)</small>
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check custom-radio-box p-2.5 rounded-3 border bg-white cursor-pointer h-100">
                                    <input class="form-check-input ms-0 me-2" type="radio" name="jenis_kasus" id="kasus_apt_nonstandar" value="apt_tidak_standar">
                                    <label class="form-check-label fw-bold text-dark cursor-pointer" for="kasus_apt_nonstandar">
                                        2. Tidak Memenuhi Standar Teknis
                                        <small class="d-block text-muted fw-normal mt-0.5">Cellular booster liar, jammer, frekuensi tidak sesuai peruntukan</small>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- SEKSI 2: INFORMASI OPERASI & SPT -->
                    <h6 class="fw-bold mb-2.5 pb-1 border-bottom" style="color: #ea580c;">
                        <i class="fa fa-clipboard-list me-1"></i> A. Informasi SPT &amp; Lokasi Operasi Pasar / Lapangan
                    </h6>
                    <div class="row g-2 mb-3">
                        <?php
                        $aptSpts = [];
                        try {
                            $aptSpts = $pdo->query("SELECT id, spt_number, spt_date, title, location, start_date FROM monitoring_schedules ORDER BY start_date DESC, id DESC")->fetchAll(PDO::FETCH_ASSOC);
                        } catch (Throwable $e) { $aptSpts = []; }
                        ?>
                        <div class="col-md-6">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label fw-semibold mb-0">Pilih dari Jadwal SPT <span class="text-danger">*</span></label>
                                <a href="schedules.php?view=calendar" target="_blank" class="fs-11 text-primary text-decoration-none fw-semibold"><i class="fa-solid fa-plus-circle me-0.5"></i> Tambah SPT</a>
                            </div>
                            <select name="spt_number" id="form_apt_spt_number" class="form-select no-bootstrap-select" required onchange="var o=this.options[this.selectedIndex]; if(o && o.value){ if(o.dataset.sptdate) document.getElementById('form_apt_spt_date').value=o.dataset.sptdate; if(o.dataset.loc && !document.getElementById('form_apt_location').value) document.getElementById('form_apt_location').value=o.dataset.loc; if(o.dataset.date) document.getElementById('form_apt_date_monitored').value=o.dataset.date; }">
                                <option value="">-- Pilih Jadwal SPT (Wajib) --</option>
                                <?php foreach ($aptSpts as $ps): $sn = (string)($ps['spt_number'] ?? ''); if ($sn === '') continue; ?>
                                    <option value="<?= htmlspecialchars($sn) ?>" data-sptdate="<?= htmlspecialchars((string)($ps['spt_date'] ?? $ps['start_date'] ?? '')) ?>" data-loc="<?= htmlspecialchars((string)($ps['location'] ?? '')) ?>" data-date="<?= htmlspecialchars(substr((string)($ps['start_date'] ?? ''), 0, 10)) ?>">
                                        <?= htmlspecialchars($sn . ' — ' . ($ps['title'] ?? '')) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Tanggal SPT <span class="text-danger">*</span></label>
                            <input type="date" name="spt_date" id="form_apt_spt_date" class="form-control bg-light" value="<?= date('Y-m-d') ?>" readonly required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Lokasi / Toko / Alamat Objek <span class="text-danger">*</span></label>
                            <input type="text" name="location" id="form_apt_location" class="form-control" placeholder="Jl. Jakarta, Kel. Loa Bakung, Kota Samarinda" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Tanggal Pelaksanaan Tindakan <span class="text-danger">*</span></label>
                            <input type="date" name="date_monitored" id="form_apt_date_monitored" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                    </div>

                    <!-- SEKSI 3: IDENTITAS PIHAK TERPERIKSA (PEMILIK / TOKO / DISTRIBUTOR) -->
                    <h6 class="fw-bold mb-2.5 pb-1 border-bottom" style="color: #ea580c;">
                        <i class="fa fa-store me-1"></i> B. Identitas Pihak Terperiksa / Pemilik Perangkat (Pihak II)
                    </h6>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Nama Pemilik / Pimpinan Toko <span class="text-danger">*</span></label>
                            <input type="text" name="pihak2_nama" id="form_apt_pihak2_nama" class="form-control" placeholder="Nama pemilik barang / pengelola" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">NIK (Nomor Induk Kependudukan)</label>
                            <input type="text" name="pihak2_nik" id="form_apt_pihak2_nik" class="form-control" placeholder="6472010101850002">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Nama Toko / Distributor / Perusahaan <span class="text-danger">*</span></label>
                            <input type="text" name="target_name" id="form_apt_target_name" class="form-control" placeholder="Contoh: PT. Pamapersada Nusantara / Toko Elektronik Jaya" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Jabatan di Usaha / Perusahaan</label>
                            <input type="text" name="pihak2_jabatan" id="form_apt_pihak2_jabatan" class="form-control" value="Group Leader / Penanggung Jawab">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Alamat Lengkap Terperiksa</label>
                            <textarea name="pihak2_alamat" id="form_apt_pihak2_alamat" class="form-control" rows="2" placeholder="Alamat lengkap toko / pemilik"></textarea>
                        </div>
                    </div>

                    <!-- SEKSI 4: PETUGAS PEMERIKSA & SAKSI BALAI MONITOR -->
                    <h6 class="fw-bold mb-2.5 pb-1 border-bottom d-flex justify-content-between align-items-center" style="color: #ea580c;">
                        <span><i class="fa fa-user-shield me-1"></i> C. Petugas Pemeriksa (Pihak I) &amp; Saksi-Saksi Balai Monitor</span>
                        <button type="button" class="btn btn-xs btn-outline-secondary py-0" data-bs-toggle="collapse" data-bs-target="#collapseAptOfficers">
                            <i class="fa fa-sliders me-1"></i> Sesuaikan Petugas / NIP
                        </button>
                    </h6>
                    <div class="collapse show mb-3" id="collapseAptOfficers">
                        <div class="p-3 bg-light rounded-3 border">
                            <div class="row g-2 mb-2">
                                <div class="col-md-4">
                                    <label class="form-label fs-11 fw-bold text-dark mb-0.5">Petugas Pemeriksa (Pihak I)</label>
                                    <input type="text" name="pihak1_nama" id="form_apt_pihak1_nama" class="form-control form-control-sm" value="Muhammad Hariadi, ST" placeholder="Nama Petugas">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fs-11 fw-bold text-dark mb-0.5">NIP Petugas Pemeriksa</label>
                                    <input type="text" name="pihak1_nip" id="form_apt_pihak1_nip" class="form-control form-control-sm" value="19810815 200502 1 002">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fs-11 fw-bold text-dark mb-0.5">Jabatan Pemeriksa</label>
                                    <input type="text" name="pihak1_jabatan" id="form_apt_pihak1_jabatan" class="form-control form-control-sm" value="Pengendali Frekuensi Radio Ahli Muda">
                                </div>
                            </div>
                            <div class="row g-2">
                                <div class="col-md-4">
                                    <label class="form-label fs-11 text-muted mb-0.5">Saksi 1 (PFR Ahli Muda)</label>
                                    <input type="text" name="saksi1_nama" id="form_apt_saksi1_nama" class="form-control form-control-sm" value="Sri Sukisno, ST">
                                    <input type="hidden" name="saksi1_nip" id="form_apt_saksi1_nip" value="19831107 200502 1 001">
                                    <input type="hidden" name="saksi1_jabatan" id="form_apt_saksi1_jabatan" value="PFR Ahli Muda">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fs-11 text-muted mb-0.5">Saksi 2 (PFR Ahli Pertama)</label>
                                    <input type="text" name="saksi2_nama" id="form_apt_saksi2_nama" class="form-control form-control-sm" value="Tantowi Pahala H.S, ST">
                                    <input type="hidden" name="saksi2_nip" id="form_apt_saksi2_nip" value="19890412 201402 1 002">
                                    <input type="hidden" name="saksi2_jabatan" id="form_apt_saksi2_jabatan" value="PFR Ahli Pertama">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fs-11 text-muted mb-0.5">Saksi 3 (PFR Terampil)</label>
                                    <input type="text" name="saksi3_nama" id="form_apt_saksi3_nama" class="form-control form-control-sm" value="Muhammad Sulhan, A.Md">
                                    <input type="hidden" name="saksi3_nip" id="form_apt_saksi3_nip" value="19950715 201902 1 003">
                                    <input type="hidden" name="saksi3_jabatan" id="form_apt_saksi3_jabatan" value="PFR Terampil">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- SEKSI 5: DATA HASIL PEMERIKSAAN PERANGKAT (TABEL LAMPIRAN FORMAT BA APT) -->
                    <div class="d-flex justify-content-between align-items-center mb-2 pb-1 border-bottom">
                        <h6 class="fw-bold mb-0" style="color: #ea580c;">
                            <i class="fa fa-boxes-stacked me-1"></i> D. Rincian Perangkat Hasil Pemeriksaan (Lampiran BA Pemeriksaan APT)
                        </h6>
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 fs-11">
                                Bersertifikat: <strong id="counterAptCert">0</strong>
                            </span>
                            <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 fs-11">
                                Non-Sertifikat: <strong id="counterAptNonCert">0</strong>
                            </span>
                            <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 fs-11">
                                Total: <strong id="counterAptTotal">0</strong>
                            </span>
                            <button type="button" class="btn btn-warning text-white btn-xs px-2.5 py-1 fw-bold shadow-xs" style="background-color: #f97316; border-color: #ea580c;" onclick="tambahBarisAptDevice()">
                                <i class="fa fa-plus me-1"></i> Tambah Perangkat
                            </button>
                        </div>
                    </div>
                    <div class="table-responsive mb-3 border rounded-3 bg-white" style="max-height: 280px;">
                        <table class="table table-sm table-bordered align-middle mb-0 fs-11" id="tableInputAptDevices">
                            <thead class="bg-light text-center text-dark sticky-top">
                                <tr>
                                    <th style="width: 30px;">No</th>
                                    <th style="min-width: 140px;">Nama Perangkat</th>
                                    <th style="min-width: 110px;">Merk</th>
                                    <th style="min-width: 110px;">Model / Tipe</th>
                                    <th style="min-width: 90px;">Negara</th>
                                    <th style="min-width: 90px;">Sertifikat</th>
                                    <th style="min-width: 130px;">No. Sertifikat</th>
                                    <th style="min-width: 75px;">QR Code</th>
                                    <th style="min-width: 75px;">Label</th>
                                    <th style="min-width: 130px;">Distributor / Importir</th>
                                    <th style="width: 35px;"></th>
                                </tr>
                            </thead>
                            <tbody id="tbodyAptDevices">
                                <!-- Baris dinamis di-render via JavaScript -->
                            </tbody>
                        </table>
                    </div>

                    <!-- SEKSI 6: BARANG BUKTI DISEGEL / DIAMANKAN (BA PENYEGELAN & BA SERAH TERIMA) -->
                    <h6 class="fw-bold mb-2.5 pb-1 border-bottom d-flex justify-content-between align-items-center" style="color: #ea580c;">
                        <span><i class="fa fa-lock me-1"></i> E. Alat &amp; Perangkat Yang Disegel / Diamankan (BA Penyegelan &amp; BA Serah Terima)</span>
                        <button type="button" class="btn btn-outline-warning btn-xs py-0.5 px-2" style="color: #ea580c; border-color: #f97316;" onclick="tambahBarisPerangkatApt()">
                            <i class="fa fa-plus me-1"></i> Tambah Barang Sita/Segel
                        </button>
                    </h6>
                    <div class="row g-2 mb-2">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Frekuensi Pita Kerja Perangkat</label>
                            <input type="text" name="frequency" id="form_apt_frequency" class="form-control" placeholder="Contoh: 900 MHz / 1800 MHz (Uplink Booster)">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Uraian Pelanggaran Spesifik</label>
                            <input type="text" name="jenis_pelanggaran" id="form_apt_jenis_pelanggaran" class="form-control" value="Alat dan/atau Perangkat Telekomunikasi Tidak Bersertifikat dan Tidak Memenuhi Standar Teknis">
                        </div>
                    </div>
                    <div class="table-responsive mb-3">
                        <table class="table table-bordered table-sm mb-0 fs-12" id="tableInputPerangkatApt">
                            <thead class="bg-light text-center">
                                <tr>
                                    <th>Jenis Perangkat</th>
                                    <th>Merk / Type</th>
                                    <th>Frekuensi</th>
                                    <th>Lokasi Tindakan Segel</th>
                                    <th style="width: 30px;"></th>
                                </tr>
                            </thead>
                            <tbody id="tbodyPerangkatApt">
                                <tr>
                                    <td><input type="text" name="perangkat_jenis[]" class="form-control form-control-sm" value="Cellular Repeater / Booster Sinyal Liar" required></td>
                                    <td><input type="text" name="perangkat_merk[]" class="form-control form-control-sm" value="Lintratek Dual Band 900/1800 MHz" placeholder="Merk & Tipe"></td>
                                    <td><input type="text" name="perangkat_freq[]" class="form-control form-control-sm" value="900 / 1800 MHz"></td>
                                    <td>
                                        <select name="perangkat_lokasi[]" class="form-select form-select-sm">
                                            <option value="Lokasi Stasiun Pemancar">Lokasi Tempat Pemeriksaan</option>
                                            <option value="Dibawa ke Kantor Balai Monitor SFR Samarinda" selected>Dibawa ke Kantor Balai Monitor Samarinda</option>
                                        </select>
                                    </td>
                                    <td class="text-center"><button type="button" class="btn btn-danger btn-xs p-1" onclick="hapusBarisPerangkatApt(this)"><i class="fa fa-trash"></i></button></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- SEKSI 7: JADWAL KLARIFIKASI -->
                    <h6 class="fw-bold mb-2.5 pb-1 border-bottom" style="color: #ea580c;">
                        <i class="fa fa-calendar-check me-1"></i> F. Jadwal Undangan Klarifikasi APT
                    </h6>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Tanggal Pelaksanaan Klarifikasi</label>
                            <input type="date" name="tgl_klarifikasi" id="form_apt_tgl_klarifikasi" class="form-control" value="<?= date('Y-m-d', strtotime('+3 days')) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Pukul / Waktu Pertemuan</label>
                            <input type="text" name="waktu_klarifikasi" id="form_apt_waktu_klarifikasi" class="form-control" value="09.00 WITA – selesai">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Tempat Klarifikasi</label>
                            <input type="text" name="tempat_klarifikasi" id="form_apt_tempat_klarifikasi" class="form-control" value="Ruang Penyidik PNS Balmon SFR dan ID Kelas I Samarinda, Jl. Sultan Sulaiman No. 55 Sambutan, Kota Samarinda">
                        </div>
                    </div>

                    <!-- SEKSI 8: PENOMORAN DOKUMEN APT (SESUAI CONTOH KOP DITJEN SDPPI) -->
                    <h6 class="fw-bold mb-2.5 pb-1 border-bottom" style="color: #ea580c;">
                        <i class="fa fa-hashtag me-1"></i> G. Penomoran Dokumen Berkas APT (Auto-Generated / Custom)
                    </h6>
                    <div class="row g-2 mb-2">
                        <div class="col-md-6">
                            <label class="form-label fs-12 mb-0.5 fw-semibold text-primary">No. BA Pemeriksaan APT (Format SDPPI)</label>
                            <input type="text" name="no_ba_pemeriksaan_apt" id="form_apt_no_ba_pemeriksaan_apt" class="form-control form-control-sm font-monospace" placeholder="T-170/BALMON.64/SP.03.03/06/2026">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fs-12 mb-0.5 fw-semibold text-danger">No. Surat Teguran APT (ttd Kabalmon)</label>
                            <input type="text" name="no_teguran" id="form_apt_no_teguran" class="form-control form-control-sm font-monospace" placeholder="T-xxx/BALMON.64/SP.03.03/...">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fs-12 mb-0.5">No. BA Penyegelan / Pengamanan APT</label>
                            <input type="text" name="no_ba_penyegelan" id="form_apt_no_ba_penyegelan" class="form-control form-control-sm font-monospace" placeholder="BA.SGL-xxx/BALMON.64/SP.03.03/...">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fs-12 mb-0.5">No. BA Serah Terima</label>
                            <input type="text" name="no_ba_serah_terima" id="form_apt_no_ba_serah_terima" class="form-control form-control-sm font-monospace" placeholder="BA.ST-xxx/BALMON.64/SP.03.03/...">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fs-12 mb-0.5">No. BA Kesanggupan Pemenuhan UU</label>
                            <input type="text" name="no_ba_kesanggupan" id="form_apt_no_ba_kesanggupan" class="form-control form-control-sm font-monospace" placeholder="BA.KLP-xxx/BALMON.64/SP.03.03/...">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fs-12 mb-0.5">No. Surat Undangan Klarifikasi APT</label>
                            <input type="text" name="no_undangan" id="form_apt_no_undangan" class="form-control form-control-sm font-monospace" placeholder="T-xxx/BALMON.64/SP.03.03/...">
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-light border-top py-2.5 px-4 d-flex justify-content-between">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn text-white btn-sm px-4 fw-bold shadow-xs" style="background-color: #f97316; border-color: #ea580c;" id="btnSubmitFormPenertibanApt">
                        <i class="fa fa-save me-1.5"></i> Simpan &amp; Terbitkan Berkas APT
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Filter Skenario Kasus APT
function filterTableKasusApt(type, btn) {
    document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');

    const rows = document.querySelectorAll('#tablePenertibanApt .row-kasus-apt');
    rows.forEach(r => {
        if (type === 'all' || r.getAttribute('data-kasus') === type) {
            r.style.display = '';
        } else {
            r.style.display = 'none';
        }
    });
}

function tambahBarisPerangkatApt() {
    const tbody = document.getElementById('tbodyPerangkatApt');
    const tr = document.createElement('tr');
    tr.innerHTML = `
        <td><input type="text" name="perangkat_jenis[]" class="form-control form-control-sm" placeholder="Jenis perangkat" required></td>
        <td><input type="text" name="perangkat_merk[]" class="form-control form-control-sm" placeholder="Merk & Tipe"></td>
        <td><input type="text" name="perangkat_freq[]" class="form-control form-control-sm" placeholder="Frekuensi"></td>
        <td>
            <select name="perangkat_lokasi[]" class="form-select form-select-sm">
                <option value="Lokasi Stasiun Pemancar">Lokasi Tempat Pemeriksaan</option>
                <option value="Dibawa ke Kantor Balai Monitor SFR Samarinda" selected>Dibawa ke Kantor Balai Monitor Samarinda</option>
            </select>
        </td>
        <td class="text-center"><button type="button" class="btn btn-danger btn-xs p-1" onclick="hapusBarisPerangkatApt(this)"><i class="fa fa-trash"></i></button></td>
    `;
    tbody.appendChild(tr);
}

function hapusBarisPerangkatApt(btn) {
    const tr = btn.closest('tr');
    const tbody = document.getElementById('tbodyPerangkatApt');
    if (tbody.querySelectorAll('tr').length > 1) {
        tr.remove();
    } else {
        alert('Minimal harus ada 1 barang bukti yang disegel / diamankan.');
    }
}

let activeReportIdModalApt = 0;

// Buka Modal Tambah Penertiban APT Baru
function openModalTambahPenertibanApt() {
    document.getElementById('formPenertibanApt').reset();
    document.getElementById('form_apt_report_id').value = '0';
    document.getElementById('formModalAptTitle').innerHTML = 'Buat Berkas Penertiban APT Baru';

    // Inisialisasi daftar perangkat pemeriksaan APT default sesuai template
    const tbodyApt = document.getElementById('tbodyAptDevices');
    tbodyApt.innerHTML = '';
    tambahBarisAptDevice({
        nama_perangkat: 'Portable Radio',
        merk: 'Motorola',
        tipe: 'CP1660',
        negara_pembuat: 'China',
        sertifikat: 'Ada',
        nomor_sertifikat: '52271/SDPPI/2017',
        qr_code: 'Ada',
        label: 'Ada',
        distributor: 'HARRISMA INFORMATIKA JAYA, PT.'
    });
    tambahBarisAptDevice({
        nama_perangkat: 'Cellular Repeater / Booster Liar',
        merk: 'Lintratek',
        tipe: 'Dual Band 900/1800',
        negara_pembuat: 'China',
        sertifikat: 'Tidak',
        nomor_sertifikat: '-',
        qr_code: 'Tidak',
        label: 'Tidak',
        distributor: '-'
    });

    const modal = new bootstrap.Modal(document.getElementById('modalFormPenertibanApt'));
    modal.show();
}

// Buka Modal Berkas Preview Lengkap APT
function bukaModalBerkasPenertibanApt(reportId) {
    activeReportIdModalApt = reportId;
    const modal = new bootstrap.Modal(document.getElementById('modalBerkasPenertibanApt'));
    modal.show();

    document.getElementById('modalLoadingSpinnerApt').style.display = 'block';
    document.getElementById('tabDocsContentApt').style.display = 'none';

    fetch('api/penertiban_api.php?action=get_docs&id=' + reportId)
        .then(res => res.json())
        .then(res => {
            document.getElementById('modalLoadingSpinnerApt').style.display = 'none';
            if (!res.success) {
                alert(res.message || 'Gagal memuat dokumen.');
                return;
            }

            document.getElementById('modalBerkasAptTitle').innerHTML = 'Berkas Penertiban APT: ' + (res.target_name || '');
            document.getElementById('modalBerkasAptSub').innerHTML = 'Kode: ' + res.report_code + ' • Lokasi: ' + (res.data.location || '-');

            // Set HTML containers untuk 6 Berkas Penertiban APT
            document.getElementById('docBaPeriksaAptContainer').innerHTML = res.docs.ba_periksa_apt || '';
            document.getElementById('docTeguranContainerApt').innerHTML = res.docs.teguran || '';
            document.getElementById('docBaSegelContainerApt').innerHTML = res.docs.ba_segel || '';
            document.getElementById('docBaSerahContainerApt').innerHTML = res.docs.ba_serah || '';
            document.getElementById('docBaSanggupContainerApt').innerHTML = res.docs.ba_sanggup || '';
            document.getElementById('docUndanganContainerApt').innerHTML = res.docs.undangan || '';
            document.getElementById('docBundleHiddenContainerApt').innerHTML = res.docs.bundle || '';

            document.getElementById('tabDocsContentApt').style.display = 'block';
        })
        .catch(err => {
            document.getElementById('modalLoadingSpinnerApt').style.display = 'none';
            alert('Terjadi kesalahan jaringan: ' + err.message);
        });
}

function editDariModalPreviewApt() {
    const modalBerkas = bootstrap.Modal.getInstance(document.getElementById('modalBerkasPenertibanApt'));
    if (modalBerkas) modalBerkas.hide();
    editKasusPenertibanApt(activeReportIdModalApt);
}

// Helper: Tambah Baris Perangkat Audit APT (Tabel Lampiran Format BA APT)
function tambahBarisAptDevice(dev = {}) {
    const tbody = document.getElementById('tbodyAptDevices');
    const rowIdx = tbody.querySelectorAll('tr').length + 1;
    const tr = document.createElement('tr');
    
    const nama = dev.nama_perangkat || 'Portable Radio';
    const merk = dev.merk || 'Motorola';
    const tipe = dev.tipe || 'CP1660';
    const negara = dev.negara_pembuat || 'China';
    const sertifikat = dev.sertifikat || 'Ada';
    const noSert = dev.nomor_sertifikat || '';
    const qr = dev.qr_code || 'Ada';
    const label = dev.label || 'Ada';
    const dist = dev.distributor || '';

    tr.innerHTML = `
        <td class="text-center fw-bold text-muted row-number">${rowIdx}</td>
        <td><input type="text" name="apt_nama_perangkat[]" class="form-control form-control-sm" value="${nama}" placeholder="Jenis perangkat" required></td>
        <td><input type="text" name="apt_merk[]" class="form-control form-control-sm" value="${merk}" placeholder="Merk"></td>
        <td><input type="text" name="apt_tipe[]" class="form-control form-control-sm" value="${tipe}" placeholder="Model/Tipe"></td>
        <td><input type="text" name="apt_negara[]" class="form-control form-control-sm" value="${negara}" placeholder="Negara"></td>
        <td>
            <select name="apt_sertifikat[]" class="form-select form-select-sm apt-select-sertifikat" onchange="updateRingkasanAptDevices()">
                <option value="Ada" ${sertifikat === 'Ada' ? 'selected' : ''}>Ada</option>
                <option value="Tidak" ${sertifikat === 'Tidak' ? 'selected' : ''}>Tidak</option>
            </select>
        </td>
        <td><input type="text" name="apt_nomor_sertifikat[]" class="form-control form-control-sm font-monospace fs-10" value="${noSert}" placeholder="70566/SDPPI/2020"></td>
        <td>
            <select name="apt_qr_code[]" class="form-select form-select-sm">
                <option value="Ada" ${qr === 'Ada' ? 'selected' : ''}>Ada</option>
                <option value="Tidak" ${qr === 'Tidak' ? 'selected' : ''}>Tidak</option>
            </select>
        </td>
        <td>
            <select name="apt_label[]" class="form-select form-select-sm">
                <option value="Ada" ${label === 'Ada' ? 'selected' : ''}>Ada</option>
                <option value="Tidak" ${label === 'Tidak' ? 'selected' : ''}>Tidak</option>
            </select>
        </td>
        <td><input type="text" name="apt_distributor[]" class="form-control form-control-sm" value="${dist}" placeholder="PT Distributor / Pemilik"></td>
        <td class="text-center">
            <button type="button" class="btn btn-outline-danger btn-xs p-1" onclick="hapusBarisAptDevice(this)" title="Hapus Perangkat">
                <i class="fa fa-trash"></i>
            </button>
        </td>
    `;
    tbody.appendChild(tr);
    updateRingkasanAptDevices();
}

function hapusBarisAptDevice(btn) {
    const tbody = document.getElementById('tbodyAptDevices');
    if (tbody.querySelectorAll('tr').length <= 1) {
        alert('Minimal harus ada 1 perangkat dalam daftar pemeriksaan APT.');
        return;
    }
    btn.closest('tr').remove();
    tbody.querySelectorAll('tr').forEach((r, idx) => {
        const numCell = r.querySelector('.row-number');
        if (numCell) numCell.textContent = (idx + 1);
    });
    updateRingkasanAptDevices();
}

function updateRingkasanAptDevices() {
    const tbody = document.getElementById('tbodyAptDevices');
    if (!tbody) return;
    const rows = tbody.querySelectorAll('tr');
    let cert = 0, nonCert = 0;
    rows.forEach(r => {
        const sel = r.querySelector('.apt-select-sertifikat');
        if (sel && sel.value === 'Ada') {
            cert++;
        } else {
            nonCert++;
        }
    });
    const total = rows.length;
    const elCert = document.getElementById('counterAptCert');
    const elNon = document.getElementById('counterAptNonCert');
    const elTot = document.getElementById('counterAptTotal');
    if (elCert) elCert.textContent = cert;
    if (elNon) elNon.textContent = nonCert;
    if (elTot) elTot.textContent = total;
}

// Edit Kasus Penertiban APT
function editKasusPenertibanApt(reportId) {
    fetch('api/penertiban_api.php?action=get_docs&id=' + reportId)
        .then(res => res.json())
        .then(res => {
            if (!res.success) {
                alert(res.message || 'Gagal mengambil data.');
                return;
            }

            const d = res.data;
            document.getElementById('form_apt_report_id').value = res.report_id;
            document.getElementById('formModalAptTitle').innerHTML = 'Edit Berkas Penertiban APT: ' + res.report_code;

            if (d.jenis_kasus === 'apt_tidak_standar') {
                document.getElementById('kasus_apt_nonstandar').checked = true;
            } else {
                document.getElementById('kasus_apt_noncert').checked = true;
            }

            document.getElementById('form_apt_spt_number').value = d.spt_number || '';
            document.getElementById('form_apt_spt_date').value = d.spt_date || '';
            document.getElementById('form_apt_location').value = d.location || '';
            document.getElementById('form_apt_date_monitored').value = d.date_monitored || '';

            document.getElementById('form_apt_pihak2_nama').value = d.pihak2.nama || '';
            document.getElementById('form_apt_pihak2_nik').value = d.pihak2.nik || '';
            document.getElementById('form_apt_target_name').value = d.pihak2.perusahaan || res.target_name || '';
            document.getElementById('form_apt_pihak2_jabatan').value = d.pihak2.jabatan || '';
            document.getElementById('form_apt_pihak2_alamat').value = d.pihak2.alamat || '';

            // Petugas Pemeriksa & Saksi
            if (d.pihak1) {
                if (document.getElementById('form_apt_pihak1_nama')) document.getElementById('form_apt_pihak1_nama').value = d.pihak1.nama || 'Muhammad Hariadi, ST';
                if (document.getElementById('form_apt_pihak1_nip')) document.getElementById('form_apt_pihak1_nip').value = d.pihak1.nip || '19810815 200502 1 002';
                if (document.getElementById('form_apt_pihak1_jabatan')) document.getElementById('form_apt_pihak1_jabatan').value = d.pihak1.jabatan || 'Pengendali Frekuensi Radio Ahli Muda';
            }
            if (d.saksi1 && document.getElementById('form_apt_saksi1_nama')) document.getElementById('form_apt_saksi1_nama').value = d.saksi1.nama || 'Sri Sukisno, ST';
            if (d.saksi2 && document.getElementById('form_apt_saksi2_nama')) document.getElementById('form_apt_saksi2_nama').value = d.saksi2.nama || 'Tantowi Pahala H.S, ST';
            if (d.saksi3 && document.getElementById('form_apt_saksi3_nama')) document.getElementById('form_apt_saksi3_nama').value = d.saksi3.nama || 'Muhammad Sulhan, A.Md';

            document.getElementById('form_apt_frequency').value = d.frekuensi || res.frequency || '';
            document.getElementById('form_apt_jenis_pelanggaran').value = d.jenis_pelanggaran || '';

            document.getElementById('form_apt_tgl_klarifikasi').value = d.tgl_klarifikasi || '';
            document.getElementById('form_apt_waktu_klarifikasi').value = d.waktu_klarifikasi || '';
            document.getElementById('form_apt_tempat_klarifikasi').value = d.tempat_klarifikasi || '';

            // Penomoran Dokumen APT
            if (document.getElementById('form_apt_no_ba_pemeriksaan_apt')) document.getElementById('form_apt_no_ba_pemeriksaan_apt').value = d.no_ba_pemeriksaan_apt || '';
            document.getElementById('form_apt_no_teguran').value = d.no_teguran || '';
            document.getElementById('form_apt_no_ba_penyegelan').value = d.no_ba_penyegelan || '';
            document.getElementById('form_apt_no_ba_serah_terima').value = d.no_ba_serah_terima || '';
            document.getElementById('form_apt_no_ba_kesanggupan').value = d.no_ba_kesanggupan || '';
            document.getElementById('form_apt_no_undangan').value = d.no_undangan || '';

            // Daftar Barang Bukti Sita/Segel
            const tbody = document.getElementById('tbodyPerangkatApt');
            tbody.innerHTML = '';
            if (d.perangkat_list && d.perangkat_list.length > 0) {
                d.perangkat_list.forEach(p => {
                    const tr = document.createElement('tr');
                    tr.innerHTML = `
                        <td><input type="text" name="perangkat_jenis[]" class="form-control form-control-sm" value="${p.jenis || ''}" required></td>
                        <td><input type="text" name="perangkat_merk[]" class="form-control form-control-sm" value="${p.merk_type || ''}"></td>
                        <td><input type="text" name="perangkat_freq[]" class="form-control form-control-sm" value="${p.frekuensi || ''}"></td>
                        <td>
                            <select name="perangkat_lokasi[]" class="form-select form-select-sm">
                                <option value="Lokasi Stasiun Pemancar" ${p.lokasi_segel === 'Lokasi Stasiun Pemancar' ? 'selected' : ''}>Lokasi Tempat Pemeriksaan</option>
                                <option value="Dibawa ke Kantor Balai Monitor SFR Samarinda" ${p.lokasi_segel !== 'Lokasi Stasiun Pemancar' ? 'selected' : ''}>Dibawa ke Kantor Balai Monitor Samarinda</option>
                            </select>
                        </td>
                        <td class="text-center"><button type="button" class="btn btn-danger btn-xs p-1" onclick="hapusBarisPerangkatApt(this)"><i class="fa fa-trash"></i></button></td>
                    `;
                    tbody.appendChild(tr);
                });
            } else {
                tambahBarisPerangkatApt();
            }

            // Daftar Perangkat Pemeriksaan APT (Lampiran Format BA APT)
            const tbodyApt = document.getElementById('tbodyAptDevices');
            tbodyApt.innerHTML = '';
            if (d.apt_devices && d.apt_devices.length > 0) {
                d.apt_devices.forEach(item => {
                    tambahBarisAptDevice(item);
                });
            } else {
                tambahBarisAptDevice({
                    nama_perangkat: 'Portable Radio',
                    merk: 'Motorola',
                    tipe: 'CP1660',
                    negara_pembuat: 'China',
                    sertifikat: 'Ada',
                    nomor_sertifikat: '52271/SDPPI/2017',
                    qr_code: 'Ada',
                    label: 'Ada',
                    distributor: 'HARRISMA INFORMATIKA JAYA, PT.'
                });
            }
            updateRingkasanAptDevices();

            const modal = new bootstrap.Modal(document.getElementById('modalFormPenertibanApt'));
            modal.show();
        });
}

// Simpan Data Penertiban APT via AJAX
function simpanDataPenertibanApt(e) {
    e.preventDefault();
    const btn = document.getElementById('btnSubmitFormPenertibanApt');
    btn.disabled = true;
    btn.innerHTML = '<i class="fa fa-spinner fa-spin me-1.5"></i> Menyimpan...';

    const form = document.getElementById('formPenertibanApt');
    const formData = new FormData(form);

    fetch('api/penertiban_api.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(res => {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa fa-save me-1.5"></i> Simpan &amp; Terbitkan Berkas APT';

        if (res.success) {
            const modalForm = bootstrap.Modal.getInstance(document.getElementById('modalFormPenertibanApt'));
            if (modalForm) modalForm.hide();
            
            window.location.href = 'monitoring_penertiban_alat.php?success=' + encodeURIComponent(res.message);
        } else {
            alert(res.message || 'Gagal menyimpan data.');
        }
    })
    .catch(err => {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa fa-save me-1.5"></i> Simpan &amp; Terbitkan Berkas APT';
        alert('Terjadi kesalahan jaringan: ' + err.message);
    });
}

// Cetak Lembar Aktif APT
function cetakDocAktifApt() {
    const activeTab = document.querySelector('#tabDocsContentApt .tab-pane.active');
    if (!activeTab) return;
    const activeDoc = activeTab.querySelector('.penertiban-doc-sheet');
    if (!activeDoc) return;

    printSnippetNodeApt(activeDoc, 'Dokumen Penertiban APT');
}

// Cetak Bundle Semua Dokumen APT
function cetakBundleSemuaDocApt() {
    const bundle = document.getElementById('docBundleHiddenContainerApt');
    if (!bundle) return;
    printSnippetNodeApt(bundle, 'Berkas Bundle Penertiban APT - Balai Monitor Samarinda');
}

function printSnippetNodeApt(node, title) {
    const win = window.open('', '', 'left=0,top=0,width=850,height=900,toolbar=0,scrollbars=0,status=0');
    win.document.write('<html><head><title>' + title + '</title>');
    win.document.write('<link rel="stylesheet" href="assets/css/style.min.css">');
    win.document.write('<style>');
    win.document.write('body { background: #fff !important; margin: 0; padding: 20px; color: #111827; font-family: Arial, Helvetica, sans-serif; font-size: 11pt; }');
    win.document.write('.penertiban-doc-sheet { box-shadow: none !important; padding: 0 !important; width: 100% !important; max-width: 100% !important; }');
    win.document.write('@media print { body { padding: 0; } .page-break { page-break-after: always; break-after: page; } }');
    win.document.write('</style>');
    win.document.write('</head><body>');
    win.document.write(node.innerHTML);
    win.document.write('</body></html>');
    win.document.close();
    win.focus();
    setTimeout(() => {
        win.print();
        win.close();
    }, 500);
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
