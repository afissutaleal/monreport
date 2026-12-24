<?php
// pk_view.php — Rincian Realisasi Capaian PK Tiap Indikator Sesuai Nota Dinas
require_once __DIR__ . '/includes/auth.php';
requireAuth();
require_once __DIR__ . '/includes/modules/monitoring_year_helper.php';
require_once __DIR__ . '/includes/modules/monitoring_budget_helper.php';
if (file_exists(__DIR__ . '/includes/reporting_apps.php')) {
    require_once __DIR__ . '/includes/reporting_apps.php';
}

$pdo = getDbConnection();
$currentUser = currentUser();
$selectedYear = monGetSelectedYear();
$availableYears = monGetAvailableYears();
$focusCode = strtoupper(trim((string)($_GET['code'] ?? '')));

$budgetData = monBudgetEnsureAndLoad($pdo, $selectedYear);
$budgetPagu = (float)($budgetData['total_pagu'] ?? 0);
$budgetReal = (float)($budgetData['total_real'] ?? 0);
$budgetSisa = (float)($budgetData['total_sisa'] ?? 0);
$budgetPct = (float)($budgetData['pct'] ?? 0);
$budgetRoCount = count($budgetData['rows'] ?? []);
$fmtRpShort = static function (float $val): string {
    if ($val >= 1000000000) {
        return 'Rp ' . number_format($val / 1000000000, 2, ',', '.') . ' M';
    }
    if ($val >= 1000000) {
        return 'Rp ' . number_format($val / 1000000, 1, ',', '.') . ' Jt';
    }
    if ($val >= 1000) {
        return 'Rp ' . number_format($val / 1000, 0, ',', '.') . ' Rb';
    }
    return 'Rp ' . number_format($val, 0, ',', '.');
};

$successMsg = '';
$errorMsg = '';

// Handle update realisasi & catatan PK langsung dari halaman rincian
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === 'update_pk_detail') {
    $pkId = (int)($_POST['pk_id'] ?? 0);
    $newReal = (float)($_POST['pk_realization'] ?? 0);
    $newNotes = trim((string)($_POST['pk_notes'] ?? ''));
    if ($pkId > 0) {
        $stUpd = $pdo->prepare("UPDATE perjanjian_kinerja SET realization = ?, notes = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        $stUpd->execute([$newReal, $newNotes, $pkId]);
        $successMsg = "Realisasi dan catatan indikator PK berhasil diperbarui.";
    }
}

$stmtYearMeta = $pdo->prepare("SELECT * FROM pk_years_meta WHERE year = ?");
$stmtYearMeta->execute([$selectedYear]);
$currentYearMeta = $stmtYearMeta->fetch(PDO::FETCH_ASSOC) ?: [
    'year' => $selectedYear,
    'title' => "Perjanjian Kinerja Tahun $selectedYear",
    'legal_basis' => "Nota Dinas Direktur Pengendalian Infrastruktur Digital Nomor: 224/DJID.6/PR.04.01/02/$selectedYear",
    'description' => "Rincian realisasi capaian Perjanjian Kinerja UPT Balai Monitor Kelas I Samarinda TA $selectedYear",
];

// Ambil seluruh indikator PK tahun terpilih
$stmtPk = $pdo->prepare("SELECT * FROM perjanjian_kinerja WHERE year = ? ORDER BY order_num ASC, id ASC");
$stmtPk->execute([$selectedYear]);
$pkList = $stmtPk->fetchAll(PDO::FETCH_ASSOC);

// Ambil rincian bulanan dari pk_monthly_rekap
$stmtMon = $pdo->prepare("
    SELECT pk_code, month_num, target_val, realization_val, cumulative_pct, activity_title, status
    FROM pk_monthly_rekap
    WHERE year = ?
    ORDER BY month_num ASC
");
$stmtMon->execute([$selectedYear]);
$monthlyByCode = [];
foreach ($stmtMon->fetchAll(PDO::FETCH_ASSOC) as $mr) {
    $monthlyByCode[$mr['pk_code']][(int)$mr['month_num']] = $mr;
}

$monthNames = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];

$totalScore = 0.0;
$achievedCount = 0;
$pkCount = count($pkList);
foreach ($pkList as &$pk) {
    $t = (float)$pk['target_annual'];
    $r = (float)$pk['realization'];
    $pct = $t > 0 ? min(100.0, round(($r / $t) * 100, 1)) : 0.0;
    $pk['pct'] = $pct;
    $pk['is_achieved'] = ($t > 0 && $r >= $t);
    if ($pk['is_achieved']) {
        $achievedCount++;
        $pk['st_key'] = 'achieved';
        $pk['st_label'] = 'Tercapai';
    } elseif ($pct >= 80) {
        $pk['st_key'] = 'ontrack';
        $pk['st_label'] = 'On Track';
    } else {
        $pk['st_key'] = 'progress';
        $pk['st_label'] = 'Proses';
    }
    $totalScore += $pct;
}
unset($pk);
$avgPk = $pkCount > 0 ? round($totalScore / $pkCount, 1) : 0.0;

$pageTitle = "Rincian Capaian PK (Nota Dinas) — TA $selectedYear";
$pageStyles = ['pages/monitoring.css', 'pages/category-workspaces.css', 'pages/monitoring-workspace.css'];

require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/nav_header.php';
require_once __DIR__ . '/includes/chatbox.php';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<div class="content-body">
    <div class="container-fluid mws-root" style="--mws-accent: #0EA5E9; --mws-accent-soft: rgba(14,165,233,0.14);">
        <!-- Breadcrumb & Toolbar Tahun -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <ol class="breadcrumb mb-1 fs-12">
                    <li class="breadcrumb-item"><a href="index.php?year=<?= (int)$selectedYear ?>" class="text-decoration-none text-muted"><i class="fa-solid fa-house-chimney me-1"></i> Dashboard</a></li>
                    <li class="breadcrumb-item active text-dark fw-bold">Rincian Capaian PK (TA <?= (int)$selectedYear ?>)</li>
                </ol>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <?= monRenderYearToolbar($selectedYear, $availableYears) ?>
            </div>
        </div>

        <?php if ($successMsg): ?>
            <div class="alert alert-success alert-dismissible fade show fs-13 py-2.5 mb-3">
                <i class="fa-solid fa-circle-check me-1"></i> <?= htmlspecialchars($successMsg) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- HEADER NOTA DINAS (EXECUTIVE HERO BANNER) -->
        <style>
        .pk-hero-banner {
            position: relative;
            overflow: hidden;
            border-radius: 22px;
            padding: 24px 26px;
            margin-bottom: 20px;
            background: linear-gradient(135deg, #091B36 0%, #0E3468 48%, #0070E0 100%);
            color: #FFFFFF;
            box-shadow: 0 16px 36px -8px rgba(0, 112, 224, 0.35), 0 4px 14px rgba(9, 27, 54, 0.18);
            border: 1px solid rgba(255, 255, 255, 0.14);
        }
        .pk-hero-ripples {
            position: absolute;
            right: -40px;
            top: -35px;
            width: 340px;
            height: 340px;
            pointer-events: none;
            opacity: 0.14;
        }
        .pk-hero-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.16);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.24);
            color: #FFFFFF;
            font-size: 11px;
            font-weight: 700;
        }
        .pk-hero-nd {
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 11.5px;
            color: rgba(226, 232, 240, 0.9);
            font-weight: 600;
        }
        .pk-hero-stat {
            background: rgba(255, 255, 255, 0.12);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.22);
            border-radius: 16px;
            padding: 12px 18px;
            min-width: 138px;
            text-align: center;
        }
        .pk-hero-stat-lbl {
            font-size: 10px;
            font-weight: 800;
            letter-spacing: .06em;
            text-transform: uppercase;
            color: rgba(226, 232, 240, 0.85);
            margin-bottom: 2px;
        }
        .pk-hero-stat-val {
            font-size: 24px;
            font-weight: 800;
            line-height: 1.15;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            color: #FFFFFF;
        }
        .pk-hero-bar {
            padding-top: 14px;
            margin-top: 16px;
            border-top: 1px solid rgba(255, 255, 255, 0.16);
        }
        .pk-hero-fbtn {
            border-radius: 999px;
            padding: 6px 14px;
            font-size: 12px;
            font-weight: 700;
            border: 1px solid rgba(255, 255, 255, 0.24);
            background: rgba(255, 255, 255, 0.10);
            color: rgba(255, 255, 255, 0.92);
            transition: all .16s ease;
        }
        .pk-hero-fbtn:hover {
            background: rgba(255, 255, 255, 0.22);
            color: #FFFFFF;
        }
        .pk-hero-fbtn.is-active {
            background: #FFFFFF;
            color: #0B2545;
            border-color: #FFFFFF;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.18);
        }
        .pk-hero-qbtn {
            border-radius: 999px;
            padding: 4px 10px;
            font-size: 11px;
            font-weight: 700;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            border: 1px solid rgba(255, 255, 255, 0.22);
            background: rgba(255, 255, 255, 0.10);
            color: #FFFFFF;
            transition: all .15s ease;
        }
        .pk-hero-qbtn:hover,
        .pk-hero-qbtn.is-focused {
            background: #38BDF8;
            border-color: #38BDF8;
            color: #091B36;
        }
        </style>

        <div class="pk-hero-banner">
            <svg class="pk-hero-ripples d-none d-md-block" viewBox="0 0 320 240" fill="none" xmlns="http://www.w3.org/2000/svg">
                <circle cx="170" cy="120" r="45" stroke="#FFFFFF" stroke-width="18"/>
                <circle cx="170" cy="120" r="95" stroke="#FFFFFF" stroke-width="18"/>
                <circle cx="170" cy="120" r="145" stroke="#FFFFFF" stroke-width="18"/>
                <circle cx="170" cy="120" r="195" stroke="#FFFFFF" stroke-width="18"/>
            </svg>

            <div class="position-relative" style="z-index: 2;">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div style="flex: 1 1 460px;">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                            <span class="pk-hero-pill">
                                <i class="fa-solid fa-file-contract text-warning"></i> Sesuai Nota Dinas PK
                            </span>
                            <span class="pk-hero-nd">
                                <?= htmlspecialchars((string)($currentYearMeta['legal_basis'] ?: 'Nota Dinas No: 224/DJID.6/PR.04.01/02/2026')) ?>
                            </span>
                            <?php if (!empty($currentYearMeta['nota_dinas_file'])): ?>
                                <a href="<?= htmlspecialchars((string)$currentYearMeta['nota_dinas_file']) ?>" target="_blank" class="pk-hero-pill text-decoration-none" style="background: rgba(16,185,129,0.22); border-color: rgba(110,231,183,0.45);">
                                    <i class="fa-solid fa-file-arrow-down text-success-emphasis"></i> Lihat Dokumen ND
                                </a>
                            <?php endif; ?>
                        </div>
                        <h3 class="fw-extrabold mb-1 text-white" style="font-size: 21px; letter-spacing: -0.01em;">
                            Rincian Realisasi Capaian PK Tiap Indikator — TA <?= (int)$selectedYear ?>
                        </h3>
                        <p class="mb-0 fs-12.5" style="color: rgba(226, 232, 240, 0.88);">
                            <?= htmlspecialchars((string)($currentYearMeta['description'] ?: "Perjanjian Kinerja UPT Balai Monitor Spektrum Frekuensi Radio dan Infrastruktur Digital Kelas I Samarinda Tahun Anggaran $selectedYear")) ?>
                        </p>
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-2.5">
                        <div class="pk-hero-stat">
                            <div class="pk-hero-stat-lbl">Rata-Rata PK</div>
                            <div class="pk-hero-stat-val"><?= $avgPk ?>%</div>
                        </div>
                        <div class="pk-hero-stat">
                            <div class="pk-hero-stat-lbl">Tercapai</div>
                            <div class="pk-hero-stat-val" style="color: #6EE7B7;"><?= $achievedCount ?> / <?= $pkCount ?></div>
                        </div>
                    </div>
                </div>

                <!-- FILTER & NAVIGASI CEPAT INDIKATOR -->
                <div class="pk-hero-bar d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="d-flex flex-wrap align-items-center gap-1.5">
                        <button type="button" class="pk-hero-fbtn is-active pk-filter-btn" onclick="filterPkList('all', this)">
                            Semua Indikator (<?= $pkCount ?>)
                        </button>
                        <button type="button" class="pk-hero-fbtn pk-filter-btn" onclick="filterPkList('achieved', this)">
                            Tercapai (<?= $achievedCount ?>)
                        </button>
                        <button type="button" class="pk-hero-fbtn pk-filter-btn" onclick="filterPkList('progress', this)">
                            Proses / On Track (<?= max(0, $pkCount - $achievedCount) ?>)
                        </button>
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-1">
                        <?php foreach ($pkList as $pkNav):
                            $isFoc = ($focusCode !== '' && strtoupper($pkNav['code']) === $focusCode);
                        ?>
                            <button type="button"
                                    onclick="openPkDetailModal('<?= htmlspecialchars($pkNav['code'], ENT_QUOTES) ?>')"
                                    class="pk-hero-qbtn <?= $isFoc ? 'is-focused' : '' ?>">
                                <?= htmlspecialchars($pkNav['code']) ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <style>
        .km-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 16px;
        }
        @media (max-width: 1399.98px) {
            .km-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        }
        @media (max-width: 991.98px) {
            .km-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 575.98px) {
            .km-grid { grid-template-columns: 1fr; }
        }
        .km-card {
            background: #FFFFFF;
            border: 1px solid var(--mr-card-border, #E2E8F0);
            border-radius: 20px;
            padding: 18px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 14px;
            box-shadow: 0 6px 20px rgba(10, 22, 40, 0.04);
            border-top: 4px solid var(--card-accent, #0070E0);
            transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
        }
        .km-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 26px rgba(0, 112, 224, 0.1);
        }
        .km-card.is-focused {
            box-shadow: 0 0 0 2px var(--card-accent, #0070E0), 0 12px 26px rgba(0, 112, 224, 0.16);
        }
        body[data-theme-version="dark"] .km-card {
            background: #11192B;
            border-color: rgba(148, 163, 184, 0.16);
            border-top-color: var(--card-accent, #0070E0);
        }
        .km-card-head {
            display: flex;
            align-items: flex-start;
            gap: 12px;
        }
        .km-icon-box {
            width: 42px;
            height: 42px;
            border-radius: 13px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #FFFFFF;
            flex-shrink: 0;
        }
        .km-card-title {
            font-size: 14.5px;
            font-weight: 800;
            line-height: 1.3;
            margin: 0 0 3px;
            color: var(--mr-ink, #0f172a);
        }
        .km-card-sub {
            font-size: 11.5px;
            color: #64748B;
            line-height: 1.35;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            min-height: 2.7em;
        }
        .km-mini-stats {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
        }
        .km-mini-box {
            background: #F8FAFC;
            border: 1px solid #E2E8F0;
            border-radius: 11px;
            padding: 8px 10px;
        }
        body[data-theme-version="dark"] .km-mini-box {
            background: #0B1220;
            border-color: rgba(148, 163, 184, 0.15);
        }
        .km-actions-row {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .km-app-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            height: 36px;
            padding: 0 11px;
            border-radius: 12px;
            font-size: 11.5px;
            font-weight: 700;
            white-space: nowrap;
            flex-shrink: 0;
            cursor: pointer;
            transition: all 0.18s ease;
            text-decoration: none !important;
        }
        .km-app-btn:hover {
            filter: brightness(0.95);
            transform: translateY(-1px);
        }
        .km-cta-btn {
            flex: 1 1 auto;
            min-width: 0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 6px;
            height: 36px;
            padding: 0 12px;
            border-radius: 12px;
            background: #F1F5F9;
            color: #0F172A;
            font-size: 12px;
            font-weight: 800;
            white-space: nowrap;
            border: none;
            cursor: pointer;
            transition: all 0.18s ease;
        }
        .km-cta-btn:hover {
            background: var(--card-accent, #0070E0);
            color: #FFFFFF !important;
        }
        body[data-theme-version="dark"] .km-cta-btn {
            background: #0B1220;
            color: #E2E8F0;
        }
        .pk-uf-crit-list {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .pk-uf-crit-item {
            display: flex;
            align-items: flex-start;
            gap: 9px;
            width: 100%;
            padding: 8px 12px;
            border-radius: 10px;
            background: var(--mr-surface-inset, #f8fafc);
            border: 1px solid var(--mr-border, #e2e8f0);
            font-size: 12px;
            line-height: 1.4;
            color: var(--mr-ink, #0f172a);
        }
        .pk-uf-crit-num {
            width: 20px;
            height: 20px;
            border-radius: 999px;
            background: rgba(16, 185, 129, 0.14);
            color: #059669;
            font-size: 10.5px;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            margin-top: 1px;
        }
        body[data-theme-version="dark"] .pk-uf-crit-item {
            background: #1A1D26;
            border-color: #262A36;
            color: #E2E8F0;
        }
        </style>

        <!-- DAFTAR RINCIAN CAPAIAN PK TIAP INDIKATOR (GAYA KEGIATAN MONITORING + POP-UP) -->
        <?php if (empty($pkList)): ?>
            <div class="mws-card p-5 text-center text-muted">
                Belum ada indikator Perjanjian Kinerja untuk TA <?= (int)$selectedYear ?>.
            </div>
        <?php else: ?>
            <?php
            $pkPayloadMap = [];
            $pkColorMap = [
                'PK.1' => '#1D4ED8',
                'PK.2' => '#EA580C',
                'PK.3' => '#DC2626',
                'PK.4' => '#0891B2',
                'PK.5' => '#0D9488',
                'PK.6' => '#059669',
                'PK.7' => '#7C3AED',
                'PK.8' => '#4F46E5',
            ];
            ?>
            <div class="km-grid">
                <?php foreach ($pkList as $pk):
                    $code = (string)$pk['code'];
                    $pct = (float)$pk['pct'];
                    $accentColor = $pkColorMap[strtoupper($code)] ?? '#0070E0';
                    $barColor = $pk['is_achieved'] ? '#10B981' : ($pct >= 80 ? '#0EA5E9' : '#F59E0B');
                    $stBadgeCls = $pk['is_achieved'] ? 'bg-success-subtle text-success' : ($pct >= 80 ? 'bg-info-subtle text-info' : 'bg-warning-subtle text-warning');
                    $appInfo = function_exists('getAppForPk') ? getAppForPk($code, (string)$pk['app_reference']) : null;
                    $mRows = $monthlyByCode[$code] ?? [];
                    $isFocused = ($focusCode !== '' && strtoupper($code) === $focusCode);

                    $pkCoreCriteria = [
                        'PK.1' => [
                            '80% Kab/Kota termonitor (min. 8 dari 10 Kab/Kota)',
                            '15 Pita Frekuensi Radio termonitor',
                            '60% ISR termonitor (1.312 dari 2.186 total ISR)',
                            '100% hasil monitor SFR teridentifikasi',
                            '100% tindak lanjut pengenaan sanksi pelanggaran',
                        ],
                        'PK.2' => [
                            'Total Target Pemeriksaan: 2.383 Stasiun',
                            'Radio Siaran FM: 50 stasiun',
                            'TV Digital (DVB-T2): 18 stasiun',
                            'Microwavelink Remote Site: 2.053 ISR',
                            'Microwavelink Open Shelter: 262 ISR',
                        ],
                        'PK.3' => [
                            '100% aduan gangguan tertangani via SPT',
                            'Respon 1×24 jam (dinas keselamatan) & 7×24 jam (non-keselamatan)',
                            '95% gangguan terselesaikan (status closed)',
                        ],
                        'PK.4' => [
                            'Target 300 perangkat APT termonitor per tahun',
                            'Cakupan min. 80% Kab/Kota wilayah kerja',
                            'Min. 5 kategori Tabel 1 (wajib standar teknis)',
                            'Min. 3 kategori Tabel 2 (fitur telekomunikasi)',
                        ],
                        'PK.5' => [
                            '100% pelanggaran APT ditindaklanjuti dengan Surat Teguran',
                            'Monitoring ulang kepatuhan 7 hari kalender pasca teguran',
                        ],
                        'PK.6' => [
                            'Stasiun Tetap & Transportable: upload okupansi SMSN min. 1×/minggu (4×/bulan)',
                            'Stasiun Bergerak: upload okupansi SMSN min. 1×/bulan',
                            'Ketersediaan perangkat utama & pendukung (target ≥ 86% SLA)',
                        ],
                        'PK.7' => [
                            'Pengelolaan Surat Tagihan denda pelanggaran IPFR / SFR / APT',
                            'Target bertahap: TW I ≥ 60%, TW II ≥ 65%, TW III ≥ 70%, TW IV ≥ 75%, Des 81%, Tahunan 85%',
                        ],
                        'PK.8' => [
                            'Cakupan pengukuran QoS di min. 80% Kab/Kota wilayah kerja',
                            'Drive Test minimal 5 jam per Kab/Kota (~40 km/jam)',
                            'Static Test minimal 3 Point of Interest (PoI) per Kab/Kota',
                        ],
                    ];

                    $codeUpper = strtoupper($code);
                    if (isset($pkCoreCriteria[$codeUpper])) {
                        $critClean = $pkCoreCriteria[$codeUpper];
                    } else {
                        $rawCrit = trim((string)$pk['manual_measurement']);
                        $critParts = preg_split('/(?=\b\d+\)\s*)/', $rawCrit, -1, PREG_SPLIT_NO_EMPTY);
                        if (count($critParts) <= 1) {
                            $critParts = array_filter(array_map('trim', explode(';', $rawCrit)));
                        }
                        $critClean = [];
                        foreach ($critParts as $cp) {
                            $cp = trim(preg_replace('/^\d+\)\s*/', '', $cp), " \t\n\r\0\x0B.;");
                            $cp = preg_replace('/^Parameter perhitungan:\s*/i', '', $cp);
                            if ($cp !== '') $critClean[] = $cp;
                        }
                    }

                    $monthlyArr = [];
                    foreach ($monthNames as $mNum => $mLbl) {
                        $mr = $mRows[$mNum] ?? null;
                        $monthlyArr[] = [
                            'month'    => $mLbl,
                            'target'   => $mr ? (string)$mr['target_val'] : '–',
                            'real'     => $mr ? (string)$mr['realization_val'] : '–',
                            'pct'      => $mr ? round((float)$mr['cumulative_pct'], 1) . '%' : '–',
                            'activity' => $mr && !empty($mr['activity_title']) ? (string)$mr['activity_title'] : '–',
                            'status'   => $mr ? strtolower((string)$mr['status']) : 'pending',
                        ];
                    }

                    $pkPayloadMap[$code] = [
                        'id'          => (int)$pk['id'],
                        'code'        => $code,
                        'title'       => (string)$pk['title'],
                        'indicator'   => (string)$pk['indicator'],
                        'target'      => (string)$pk['target_annual'],
                        'realization' => (string)$pk['realization'],
                        'unit'        => (string)$pk['unit'],
                        'pct'         => $pct,
                        'st_label'    => (string)$pk['st_label'],
                        'is_achieved' => (bool)$pk['is_achieved'],
                        'bar_color'   => $barColor,
                        'app_ref'     => (string)$pk['app_reference'],
                        'app_url'     => ($appInfo && !empty($appInfo['url'])) ? (string)$appInfo['url'] : '',
                        'formula'     => (string)$pk['formula'],
                        'notes'       => (string)$pk['notes'],
                        'criteria'    => $critClean,
                        'monthly'     => $monthlyArr,
                    ];
                ?>
                    <article class="km-card <?= $isFocused ? 'is-focused' : '' ?> pk-detail-item"
                             id="pk-card-<?= htmlspecialchars($code) ?>"
                             style="--card-accent: <?= $accentColor ?>;"
                             data-status="<?= $pk['is_achieved'] ? 'achieved' : 'progress' ?>">
                        <div class="d-flex flex-column gap-3">
                            <div class="d-flex justify-content-between align-items-center gap-2">
                                <span class="font-mono-code fs-11 fw-bold" style="color: <?= $accentColor ?>;"><?= htmlspecialchars($code) ?></span>
                                <span class="badge rounded-pill <?= $stBadgeCls ?> fw-bold px-2.5 py-1 fs-10.5">
                                    <?= htmlspecialchars($pk['st_label']) ?>
                                </span>
                            </div>

                            <div class="km-card-head">
                                <div class="km-icon-box" style="background: <?= $accentColor ?>;">
                                    <i class="material-symbols-outlined" style="font-size: 21px;"><?= htmlspecialchars($pk['icon'] ?: 'insights') ?></i>
                                </div>
                                <div class="overflow-hidden flex-grow-1">
                                    <h3 class="km-card-title" title="<?= htmlspecialchars($pk['title']) ?>">
                                        <?= htmlspecialchars($pk['title']) ?>
                                    </h3>
                                    <div class="km-card-sub" title="<?= htmlspecialchars($pk['indicator']) ?>">
                                        <?= htmlspecialchars($pk['indicator']) ?>
                                    </div>
                                </div>
                            </div>

                            <div class="km-mini-stats">
                                <div class="km-mini-box">
                                    <div class="text-muted fs-10 fw-bold text-uppercase">Target</div>
                                    <div class="fs-15 fw-extrabold font-monospace"><?= htmlspecialchars((string)$pk['target_annual']) ?> <span class="fs-10.5 fw-semibold text-muted"><?= htmlspecialchars((string)$pk['unit']) ?></span></div>
                                </div>
                                <div class="km-mini-box">
                                    <div class="fs-10 fw-bold text-uppercase" style="color: <?= $barColor ?>;">Realisasi (<?= $pct ?>%)</div>
                                    <div class="fs-15 fw-extrabold font-monospace" style="color: <?= $barColor ?>;"><?= htmlspecialchars((string)$pk['realization']) ?> <span class="fs-10.5 fw-semibold text-muted"><?= htmlspecialchars((string)$pk['unit']) ?></span></div>
                                </div>
                            </div>
                        </div>

                        <div class="km-actions-row">
                            <?php if ($appInfo && !empty($appInfo['url'])):
                                $shortAppLabel = trim((string)preg_replace('/\s*\(.*?\)\s*/', '', (string)($appInfo['badge'] ?? $pk['app_reference'])));
                                if ($shortAppLabel === '') $shortAppLabel = (string)$pk['app_reference'];
                            ?>
                                <button type="button"
                                        onclick="window.open('<?= htmlspecialchars($appInfo['url'], ENT_QUOTES) ?>', '_blank');"
                                        class="km-app-btn"
                                        title="<?= htmlspecialchars($pk['app_reference']) ?>"
                                        style="background: <?= $accentColor ?>14; color: <?= $accentColor ?>; border: 1px solid <?= $accentColor ?>35;">
                                    <span><?= htmlspecialchars($shortAppLabel) ?></span>
                                    <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 10px;"></i>
                                </button>
                            <?php endif; ?>
                            <button type="button" class="km-cta-btn" onclick="openPkDetailModal('<?= htmlspecialchars($code, ENT_QUOTES) ?>')">
                                <span class="text-truncate">Rincian Nota Dinas</span>
                                <i class="fa-solid fa-arrow-right flex-shrink-0"></i>
                            </button>
                        </div>
                    </article>
                <?php endforeach; ?>

                <?php
                $budgetAccent = '#10B981';
                $budgetBarColor = $budgetPct >= 95 ? '#10B981' : ($budgetPct >= 75 ? '#0EA5E9' : '#F59E0B');
                $budgetStLabel = $budgetPagu <= 0 ? 'Belum Diisi' : ($budgetPct >= 95 ? 'Optimal' : ($budgetPct >= 75 ? 'Berjalan' : 'Perlu Serapan'));
                $budgetStCls = $budgetPagu <= 0 ? 'bg-secondary-subtle text-secondary' : ($budgetPct >= 95 ? 'bg-success-subtle text-success' : ($budgetPct >= 75 ? 'bg-info-subtle text-info' : 'bg-warning-subtle text-warning'));
                ?>
                <article class="km-card pk-detail-item"
                         id="pk-card-ANGGARAN"
                         style="--card-accent: <?= $budgetAccent ?>;"
                         data-status="budget">
                    <div class="d-flex flex-column gap-3">
                        <div class="d-flex justify-content-between align-items-center gap-2">
                            <span class="font-mono-code fs-11 fw-bold" style="color: <?= $budgetAccent ?>;">ANGGARAN</span>
                            <span class="badge rounded-pill <?= $budgetStCls ?> fw-bold px-2.5 py-1 fs-10.5">
                                <?= htmlspecialchars($budgetStLabel) ?>
                            </span>
                        </div>

                        <div class="km-card-head">
                            <div class="km-icon-box" style="background: <?= $budgetAccent ?>;">
                                <i class="material-symbols-outlined" style="font-size: 21px;">account_balance_wallet</i>
                            </div>
                            <div class="overflow-hidden flex-grow-1">
                                <h3 class="km-card-title" title="Realisasi Anggaran Kegiatan Monitoring">
                                    Realisasi Anggaran
                                </h3>
                                <div class="km-card-sub" title="Serapan anggaran kegiatan monitoring, penertiban &amp; sarpras TA <?= (int)$selectedYear ?> (<?= $budgetRoCount ?> RO)">
                                    Serapan anggaran monitoring, penertiban &amp; sarpras (<?= $budgetRoCount ?> RO)
                                </div>
                            </div>
                        </div>

                        <div class="km-mini-stats">
                            <div class="km-mini-box" title="Total Pagu: Rp <?= number_format($budgetPagu, 0, ',', '.') ?>">
                                <div class="text-muted fs-10 fw-bold text-uppercase">Total Pagu</div>
                                <div class="fs-15 fw-extrabold font-monospace"><?= htmlspecialchars($fmtRpShort($budgetPagu)) ?></div>
                            </div>
                            <div class="km-mini-box" title="Dana Terpakai: Rp <?= number_format($budgetReal, 0, ',', '.') ?> (Sisa: Rp <?= number_format($budgetSisa, 0, ',', '.') ?>)">
                                <div class="fs-10 fw-bold text-uppercase" style="color: <?= $budgetBarColor ?>;">Realisasi (<?= number_format($budgetPct, 1, ',', '.') ?>%)</div>
                                <div class="fs-15 fw-extrabold font-monospace" style="color: <?= $budgetBarColor ?>;"><?= htmlspecialchars($fmtRpShort($budgetReal)) ?></div>
                            </div>
                        </div>
                    </div>

                    <div class="km-actions-row">
                        <span class="km-app-btn"
                              title="Sisa Anggaran: Rp <?= number_format($budgetSisa, 0, ',', '.') ?>"
                              style="background: <?= $budgetAccent ?>14; color: <?= $budgetAccent ?>; border: 1px solid <?= $budgetAccent ?>35; cursor: default;">
                            <span>Sisa: <?= htmlspecialchars($fmtRpShort($budgetSisa)) ?></span>
                        </span>
                        <a href="realisasi_anggaran.php?year=<?= (int)$selectedYear ?>" class="km-cta-btn text-decoration-none">
                            <span class="text-truncate">Rincian Anggaran</span>
                            <i class="fa-solid fa-arrow-right flex-shrink-0"></i>
                        </a>
                    </div>
                </article>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- MODAL POP-UP DETAIL INDIKATOR PK -->
<div class="modal fade" id="modalPkDetailView" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header border-bottom py-3 px-4">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span id="mdPkCode" class="badge rounded-pill bg-primary text-white font-monospace fw-bold px-3 py-1 fs-12">PK.1</span>
                    <span id="mdPkStatus" class="badge rounded-pill px-3 py-1 fs-11 fw-bold">Tercapai</span>
                    <span id="mdPkAppBadge" class="badge rounded-pill bg-light text-dark border fs-11"></span>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 pb-3 mb-3 border-bottom">
                    <div style="flex: 1 1 420px;">
                        <h5 id="mdPkTitle" class="fw-bold mb-1 fs-17" style="color: var(--mr-ink, #0f172a);"></h5>
                        <div id="mdPkIndicator" class="text-muted fs-12.5 lh-base"></div>
                    </div>
                    <div class="p-3 rounded-4 border" style="background: var(--mr-surface-inset, #f8fafc); min-width: 260px;">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="fs-11 fw-bold text-muted text-uppercase">Capaian Realisasi</span>
                            <span id="mdPkPct" class="badge rounded-pill font-monospace fw-bold fs-12 px-2.5 py-1">0%</span>
                        </div>
                        <div class="d-flex align-items-baseline gap-1.5 mb-2">
                            <span id="mdPkReal" class="fs-24 fw-bold font-monospace">0</span>
                            <span id="mdPkTarget" class="fs-12 text-muted font-monospace">/ 0</span>
                        </div>
                        <div class="mws-prog-track mb-2.5" style="height: 8px;">
                            <div id="mdPkBar" class="mws-prog-fill" style="width: 0%;"></div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center gap-2">
                            <a id="mdPkAppUrl" href="#" target="_blank" rel="noopener noreferrer" class="btn btn-xs btn-outline-primary rounded-pill px-2.5 fw-bold d-none">
                                Buka Aplikasi <i class="fa-solid fa-arrow-up-right-from-square ms-0.5"></i>
                            </a>
                            <button type="button" id="mdPkBtnEdit" class="btn btn-xs btn-light border rounded-pill px-2.5 fw-semibold ms-auto">
                                <i class="fa-solid fa-pen-to-square me-1"></i> Update
                            </button>
                        </div>
                    </div>
                </div>

                <!-- KRITERIA NOTA DINAS -->
                <div id="mdPkCritWrap" class="mb-3">
                    <div class="fs-11 fw-bold text-uppercase text-success mb-2">
                        <i class="fa-solid fa-list-check me-1"></i> Parameter &amp; Kriteria Pengukuran Nota Dinas
                    </div>
                    <div id="mdPkCritList" class="pk-uf-crit-list"></div>
                </div>

                <!-- FORMULA & CATATAN -->
                <div class="row g-2.5 mb-3">
                    <div class="col-md-6">
                        <div class="p-3 rounded-3 border h-100" style="background: rgba(14, 165, 233, 0.05);">
                            <div class="fs-11 fw-bold text-uppercase text-primary mb-1">
                                <i class="fa-solid fa-calculator me-1"></i> Rumus Perhitungan
                            </div>
                            <div id="mdPkFormula" class="fs-12 lh-base"></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-3 rounded-3 border h-100" style="background: rgba(245, 158, 11, 0.06);">
                            <div class="fs-11 fw-bold text-uppercase text-warning mb-1">
                                <i class="fa-solid fa-note-sticky me-1"></i> Catatan Realisasi
                            </div>
                            <div id="mdPkNotes" class="fs-12 lh-base"></div>
                        </div>
                    </div>
                </div>

                <!-- RINCIAN BULANAN -->
                <div id="mdPkMonthlyWrap">
                    <div class="fs-11.5 fw-bold text-uppercase text-primary mb-2">
                        <i class="fa-solid fa-calendar-days me-1"></i> Rincian Realisasi Bulanan (Januari – Desember <?= (int)$selectedYear ?>)
                    </div>
                    <div class="table-responsive border rounded-3">
                        <table class="table table-hover table-sm mws-pivot-table align-middle mb-0" style="font-size: 11.5px;">
                            <thead>
                                <tr>
                                    <th class="ps-3">Bulan</th>
                                    <th>Target</th>
                                    <th>Realisasi</th>
                                    <th class="text-end">Capaian</th>
                                    <th>Kegiatan / Keterangan</th>
                                    <th class="text-end pe-3">Status</th>
                                </tr>
                            </thead>
                            <tbody id="mdPkMonthlyBody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL UPDATE REALISASI PK -->
<div class="modal fade" id="modalEditPkDetail" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <form action="" method="POST">
                <input type="hidden" name="action" value="update_pk_detail">
                <input type="hidden" name="pk_id" id="editPkId" value="0">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold fs-15">
                        <i class="fa-solid fa-pen-to-square text-primary me-2"></i>Update <span id="editPkCode"></span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <div class="fw-bold fs-13 text-dark" id="editPkTitle"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold fs-12.5">Realisasi Saat Ini</label>
                        <input type="number" step="0.01" min="0" name="pk_realization" id="editPkReal" class="form-control" required>
                    </div>
                    <div class="mb-0">
                        <label class="form-label fw-semibold fs-12.5">Catatan Realisasi</label>
                        <textarea name="pk_notes" id="editPkNotes" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-light btn-sm px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm px-4 fw-bold"><i class="fa-solid fa-save me-1"></i> Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
const PK_DETAIL_DATA = <?= json_encode($pkPayloadMap ?? [], JSON_UNESCAPED_UNICODE) ?>;

function escPkHtml(str) {
    return String(str == null ? '' : str)
        .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
}

function openPkDetailModal(code) {
    const d = PK_DETAIL_DATA[code];
    if (!d) return;

    document.getElementById('mdPkCode').textContent = d.code;
    const stEl = document.getElementById('mdPkStatus');
    stEl.textContent = d.st_label;
    stEl.className = 'badge rounded-pill px-3 py-1 fs-11 fw-bold ' + (
        d.is_achieved ? 'bg-success-subtle text-success' : (d.pct >= 80 ? 'bg-info-subtle text-info' : 'bg-warning-subtle text-warning')
    );

    const appBadge = document.getElementById('mdPkAppBadge');
    if (d.app_ref) {
        appBadge.textContent = d.app_ref;
        appBadge.classList.remove('d-none');
    } else {
        appBadge.classList.add('d-none');
    }

    document.getElementById('mdPkTitle').textContent = d.title;
    document.getElementById('mdPkIndicator').textContent = d.indicator;

    const pctEl = document.getElementById('mdPkPct');
    pctEl.textContent = d.pct + '%';
    pctEl.style.background = d.bar_color + '20';
    pctEl.style.color = d.bar_color;

    document.getElementById('mdPkReal').textContent = d.realization;
    document.getElementById('mdPkTarget').textContent = '/ ' + d.target + ' ' + d.unit;
    const barEl = document.getElementById('mdPkBar');
    barEl.style.width = Math.min(100, d.pct) + '%';
    barEl.style.background = d.bar_color;

    const urlBtn = document.getElementById('mdPkAppUrl');
    if (d.app_url) {
        urlBtn.href = d.app_url;
        urlBtn.classList.remove('d-none');
    } else {
        urlBtn.classList.add('d-none');
    }

    document.getElementById('mdPkBtnEdit').onclick = function () {
        const viewModal = bootstrap.Modal.getInstance(document.getElementById('modalPkDetailView'));
        if (viewModal) viewModal.hide();
        openEditPkModal(d.id, d.code, d.title, d.realization, d.notes);
    };

    const critWrap = document.getElementById('mdPkCritWrap');
    const critList = document.getElementById('mdPkCritList');
    if (d.criteria && d.criteria.length > 0) {
        critWrap.classList.remove('d-none');
        critList.innerHTML = d.criteria.map((c, idx) =>
            `<div class="pk-uf-crit-item"><span class="pk-uf-crit-num">${idx + 1}</span><span>${escPkHtml(c)}</span></div>`
        ).join('');
    } else {
        critWrap.classList.add('d-none');
    }

    document.getElementById('mdPkFormula').textContent = d.formula || '-';
    document.getElementById('mdPkNotes').innerHTML = d.notes
        ? escPkHtml(d.notes).replace(/\n/g, '<br>')
        : '<span class="text-muted">Belum ada catatan tambahan.</span>';

    const mBody = document.getElementById('mdPkMonthlyBody');
    mBody.innerHTML = (d.monthly || []).map(m => {
        const badge = m.status === 'achieved'
            ? '<span class="badge bg-success-subtle text-success rounded-pill">Tercapai</span>'
            : ((parseFloat(m.pct) > 0 || m.status === 'in_progress')
                ? '<span class="badge bg-info-subtle text-info rounded-pill">Proses</span>'
                : '<span class="badge bg-light text-muted border rounded-pill">Belum</span>');
        return `<tr>
            <td class="ps-3 fw-semibold text-nowrap">${escPkHtml(m.month)}</td>
            <td class="font-monospace text-nowrap">${escPkHtml(m.target)}</td>
            <td class="font-monospace fw-bold text-nowrap">${escPkHtml(m.real)}</td>
            <td class="text-end font-monospace fw-bold text-nowrap">${escPkHtml(m.pct)}</td>
            <td style="white-space: normal; min-width: 220px;">${escPkHtml(m.activity)}</td>
            <td class="text-end pe-3 text-nowrap">${badge}</td>
        </tr>`;
    }).join('');

    const mEl = document.getElementById('modalPkDetailView');
    if (mEl && typeof bootstrap !== 'undefined') {
        bootstrap.Modal.getOrCreateInstance(mEl).show();
    }
}

function filterPkList(mode, btn) {
    document.querySelectorAll('.pk-filter-btn').forEach(b => b.classList.remove('is-active'));
    if (btn) btn.classList.add('is-active');
    document.querySelectorAll('.pk-detail-item').forEach(el => {
        el.style.display = (mode === 'all' || el.dataset.status === mode) ? '' : 'none';
    });
}

function openEditPkModal(id, code, title, real, notes) {
    document.getElementById('editPkId').value = id;
    document.getElementById('editPkCode').textContent = code;
    document.getElementById('editPkTitle').textContent = title;
    document.getElementById('editPkReal').value = real;
    document.getElementById('editPkNotes').value = notes || '';
    const mEl = document.getElementById('modalEditPkDetail');
    if (mEl && typeof bootstrap !== 'undefined') {
        bootstrap.Modal.getOrCreateInstance(mEl).show();
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
