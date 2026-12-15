<?php
// includes/hub_utama_view.php — Spatial Bento Command Hub
$catPages = [
    1  => 'monitoring_spektrum.php',
    2  => 'monitoring_microwavelink.php',
    3  => 'monitoring_radio_fm.php',
    4  => 'monitoring_tv_digital.php',
    5  => 'monitoring_hf.php',
    6  => 'monitoring_alat.php',
    7  => 'monitoring_penertiban_frekuensi.php',
    8  => 'monitoring_penertiban_alat.php',
    9  => 'monitoring_penugasan_lainnya.php',
    10 => 'monitoring_penanganan_gangguan.php',
    11 => 'monitoring_kualitas_layanan.php',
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
    10 => '#EF4444',
    11 => '#4F46E5',
];

$firstPkCode = !empty($perjanjianKinerja) ? $perjanjianKinerja[0]['code'] : 'PK.1';
$pkHrefAll = "pk_view.php?code=" . urlencode($firstPkCode) . "&year=" . $selectedYear;
$overallVerPct = $totalRealized > 0 ? round(($totalVerified / $totalRealized) * 100) : 0;
$activeCatsCount = count(array_filter($categories, fn($c) => (int)$c['realized'] > 0));

// Realisasi Anggaran Khusus Kegiatan Monitoring (RO 13 - 18, 102 & 103)
require_once __DIR__ . '/modules/monitoring_budget_helper.php';
$budgetPagu = 0.0;
$budgetReal = 0.0;
$budgetPct  = 0.0;
if (isset($pdo) && $pdo instanceof PDO) {
    try {
        $monBudget = monBudgetEnsureAndLoad($pdo, (int)$selectedYear);
        $budgetPagu = (float)$monBudget['total_pagu'];
        $budgetReal = (float)$monBudget['total_real'];
        $budgetPct  = round((float)$monBudget['pct'], 1);
    } catch (Throwable $e) {
        // fallback silent
    }
}
?>

<style>
.hub-shell-bar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 16px;
}
.hub-title {
    font-family: 'Plus Jakarta Sans', sans-serif !important;
    font-size: 1.85rem;
    font-weight: 800;
    color: var(--mr-ink);
    margin: 0;
    line-height: 1.2;
    letter-spacing: -0.025em;
}
.mr-year-group {
    display: inline-flex;
    align-items: center;
    background: var(--mr-surface);
    border: 1px solid var(--mr-border);
    border-radius: 999px;
    padding: 3px;
    gap: 2px;
}
.mr-year-chip {
    padding: 5px 12px;
    border-radius: 999px;
    font-size: 11.5px;
    font-weight: 700;
    color: var(--mr-muted);
    text-decoration: none !important;
    transition: all 0.16s ease;
}
.mr-year-chip.active {
    background: linear-gradient(135deg, #0070E0 0%, #0EA5E9 100%);
    color: #FFFFFF !important;
}
.mr-pill-action {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    height: 34px;
    padding: 0 13px;
    border-radius: 999px;
    background: var(--mr-surface);
    border: 1px solid var(--mr-border);
    color: var(--mr-ink) !important;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none !important;
    cursor: pointer;
    transition: all 0.16s ease;
}
.mr-pill-action:hover {
    border-color: var(--mr-accent);
    transform: translateY(-1px);
}
.hub-bento-stat {
    background: var(--mr-surface);
    border: 1px solid var(--mr-border);
    border-radius: 20px;
    padding: 17px 19px;
    box-shadow: var(--mr-shadow);
    height: 100%;
    position: relative;
    overflow: hidden;
    transition: transform 0.2s ease, box-shadow 0.2s ease, filter 0.2s ease;
}
.hub-pop-card {
    color: #FFFFFF !important;
    border: 1px solid rgba(255, 255, 255, 0.18) !important;
}
.hub-pop-card:hover {
    transform: translateY(-5px) scale(1.012);
    filter: brightness(1.04);
}
.hub-pop-blue {
    background: linear-gradient(135deg, #062147 0%, #0B4188 52%, #0EA5E9 100%) !important;
    box-shadow: 0 14px 30px -8px rgba(14, 165, 233, 0.45), 0 4px 12px rgba(6, 33, 71, 0.22) !important;
}
.hub-pop-emerald {
    background: linear-gradient(135deg, #064E3B 0%, #059669 52%, #10B981 100%) !important;
    box-shadow: 0 14px 30px -8px rgba(16, 185, 129, 0.42), 0 4px 12px rgba(6, 78, 59, 0.22) !important;
}
.hub-pop-indigo {
    background: linear-gradient(135deg, #312E81 0%, #4F46E5 52%, #7C3AED 100%) !important;
    box-shadow: 0 14px 30px -8px rgba(99, 102, 241, 0.44), 0 4px 12px rgba(49, 46, 129, 0.22) !important;
}
.hub-pop-amber {
    background: linear-gradient(135deg, #7C2D12 0%, #C2410C 52%, #F59E0B 100%) !important;
    box-shadow: 0 14px 30px -8px rgba(245, 158, 11, 0.44), 0 4px 12px rgba(124, 45, 18, 0.22) !important;
}
.hub-pop-pill {
    background: rgba(255, 255, 255, 0.20) !important;
    backdrop-filter: blur(8px);
    color: #FFFFFF !important;
    border: 1px solid rgba(255, 255, 255, 0.25);
}
}
.hub-bento-stat:hover {
    transform: translateY(-2px);
    border-color: rgba(14, 165, 233, 0.4);
}
.hub-bento-stat-glow {
    background: linear-gradient(135deg, #0B1E38 0%, #0050B4 55%, #0EA5E9 100%);
    border-color: transparent;
    color: #FFFFFF;
}
.hub-panel {
    background: var(--mr-surface);
    border: 1px solid var(--mr-border);
    border-radius: 20px;
    padding: 16px 18px;
    height: 100%;
    box-shadow: var(--mr-shadow);
    display: flex;
    flex-direction: column;
    gap: 12px;
}
.hub-panel-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding-bottom: 10px;
    border-bottom: 1px solid var(--mr-border);
}
.hub-pk-list {
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.hub-pk-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding: 8px 11px;
    border-radius: 12px;
    background: var(--mr-surface-inset);
    border: 1px solid var(--mr-border);
    text-decoration: none !important;
    color: var(--mr-ink);
    transition: border-color 0.16s ease, transform 0.14s ease;
}
.hub-pk-row:hover {
    border-color: #0EA5E9;
    transform: translateX(2px);
}
.hub-pk-code {
    font-family: 'JetBrains Mono', monospace;
    font-size: 10.5px;
    font-weight: 700;
    padding: 2px 7px;
    border-radius: 6px;
    background: rgba(0, 112, 224, 0.12);
    color: #0EA5E9;
    flex-shrink: 0;
}
.hub-pk-name {
    font-size: 12.5px;
    font-weight: 700;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.hub-mon-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 9px;
}
@media (max-width: 1199.98px) { .hub-mon-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 575.98px) { .hub-mon-grid { grid-template-columns: 1fr; } }
.hub-mon-tile {
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 8px;
    padding: 11px 12px;
    border-radius: 14px;
    background: var(--mr-surface-inset);
    border: 1px solid var(--mr-border);
    text-decoration: none !important;
    color: var(--mr-ink);
    transition: all 0.16s ease;
}
.hub-mon-tile:hover {
    border-color: var(--tile-accent, #0EA5E9);
    transform: translateY(-2px);
    box-shadow: 0 8px 18px rgba(0, 0, 0, 0.08);
}
.hub-mon-icon {
    width: 32px;
    height: 32px;
    border-radius: 10px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    color: #FFFFFF;
    flex-shrink: 0;
}
.hub-mon-name {
    font-size: 12.5px;
    font-weight: 700;
    line-height: 1.25;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
</style>

<div class="content-body">
    <div class="container-fluid">

        <!-- BARIS HEADER COMMAND -->
        <div class="hub-shell-bar">
            <div>
                <h1 class="hub-title">Dashboard Capaian Kinerja dan Kegiatan Monitoring</h1>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2 hub-actions-desktop">
                <div class="mr-year-group" title="Pilih Tahun Anggaran">
                    <?php foreach ($availableYears as $ay): ?>
                        <a href="index.php?year=<?= (int)$ay['year'] ?>" class="mr-year-chip <?= ((int)$ay['year'] === $selectedYear) ? 'active' : '' ?>">
                            TA <?= (int)$ay['year'] ?>
                        </a>
                    <?php endforeach; ?>
                </div>

                <a href="#" data-bs-toggle="modal" data-bs-target="#modalInfoNotaDinas" class="mr-pill-action">
                    <i class="fa-solid fa-file-contract text-warning"></i> Nota Dinas
                </a>

                <div class="dropdown">
                    <button class="mr-pill-action dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="fa-solid fa-sliders text-primary"></i> Kelola PK
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end rounded-4 p-2">
                        <li><button type="button" class="dropdown-item rounded-3 py-2 fs-12 fw-semibold" onclick="openEditAllPkModal()"><i class="fa-solid fa-pen-to-square me-2 text-primary"></i> Update Realisasi Massal</button></li>
                        <li><button type="button" class="dropdown-item rounded-3 py-2 fs-12 fw-semibold" onclick="openAddIndicatorModal(<?= $selectedYear ?>)"><i class="fa-solid fa-plus me-2 text-success"></i> Tambah Indikator PK</button></li>
                        <li><button type="button" class="dropdown-item rounded-3 py-2 fs-12 fw-semibold" onclick="openCopyYearModal()"><i class="fa-solid fa-copy me-2 text-warning"></i> Buka / Salin Tahun Baru</button></li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- 4 BENTO METRIC CARDS -->
        <div class="row g-2 g-md-3 mb-3 hub-kpi-row">
            <div class="col-xl-3 col-sm-6">
                <a href="<?= $pkHrefAll ?>" class="hub-bento-stat hub-pop-card hub-pop-blue d-flex flex-column justify-content-between text-decoration-none" title="Buka Halaman Capaian PK">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fs-11.5 fw-bold opacity-85">Rata-Rata Capaian PK <?= $selectedYear ?></span>
                        <span class="badge rounded-pill fs-10 fw-bold hub-pop-pill">Capaian PK ↗</span>
                    </div>
                    <div class="d-flex align-items-baseline gap-2">
                        <span class="fs-28 fw-extrabold font-comfortaa text-white"><?= round($averagePkScore) ?>%</span>
                        <span class="fs-11.5 opacity-85"><?= $pkAchievedCount ?>/<?= $pkCount ?> target tercapai</span>
                    </div>
                </a>
            </div>
            <div class="col-xl-3 col-sm-6">
                <a href="realisasi_anggaran.php?year=<?= (int)$selectedYear ?>" class="hub-bento-stat hub-pop-card hub-pop-emerald d-flex flex-column justify-content-between text-decoration-none" title="Buka Halaman Realisasi Anggaran">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fs-11.5 fw-bold opacity-85">Realisasi Anggaran</span>
                        <span class="badge rounded-pill fs-10.5 fw-bold hub-pop-pill"><?= $budgetPct ?>% ↗</span>
                    </div>
                    <div>
                        <div class="d-flex align-items-baseline gap-2">
                            <span class="fs-28 fw-extrabold font-comfortaa text-white"><?= $budgetPct ?>%</span>
                            <span class="fs-11.5 opacity-85 text-truncate">
                                <?php if ($budgetPagu > 0): ?>
                                    Rp <?= number_format($budgetReal, 0, ',', '.') ?>
                                <?php else: ?>
                                    Lihat rincian
                                <?php endif; ?>
                            </span>
                        </div>
                        <?php if ($budgetPagu > 0): ?>
                            <div class="fs-10.5 opacity-75 mt-0.5 text-truncate">Pagu: Rp <?= number_format($budgetPagu, 0, ',', '.') ?></div>
                        <?php endif; ?>
                    </div>
                </a>
            </div>
            <div class="col-xl-3 col-sm-6">
                <a href="verification.php" class="hub-bento-stat hub-pop-card hub-pop-indigo d-flex flex-column justify-content-between text-decoration-none" title="Buka Halaman Pelaporan">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fs-11.5 fw-bold opacity-85">Jumlah Laporan Masuk</span>
                        <span class="badge rounded-pill fs-10 fw-bold hub-pop-pill">Pelaporan ↗</span>
                    </div>
                    <div class="d-flex align-items-baseline gap-2">
                        <span class="fs-28 fw-extrabold font-comfortaa text-white"><?= number_format($totalRealized) ?></span>
                        <span class="fs-11.5 opacity-85"><?= number_format($totalVerified) ?> selesai / <?= number_format($totalRealized) ?> laporan masuk</span>
                    </div>
                </a>
            </div>
            <div class="col-xl-3 col-sm-6">
                <a href="schedules.php?view=calendar" class="hub-bento-stat hub-pop-card hub-pop-amber d-flex flex-column justify-content-between text-decoration-none" title="Buka Jadwal &amp; Kalender SPT">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fs-11.5 fw-bold opacity-85">Jadwal &amp; Kalender SPT</span>
                        <span class="badge rounded-pill fs-10 fw-bold hub-pop-pill">Timeline ↗</span>
                    </div>
                    <div class="d-flex align-items-baseline gap-2">
                        <span class="fs-20 fw-bold text-white">Lihat Kalender Kegiatan</span>
                    </div>
                </a>
            </div>
        </div>

        <!-- MOBILE APP LAUNCHER GRID (Android/iOS Style — hanya tampil di HP <= 767px) -->
        <?php
        $mobileShortNames = [
            1  => 'Mon SFR',
            2  => 'Microwavelink',
            3  => 'Radio FM',
            4  => 'TV Digital',
            5  => 'Mon HF',
            6  => 'Mon APT',
            7  => 'Penertiban SFR',
            8  => 'Penertiban APT',
            9  => 'Tugas Lain',
            10 => 'Gangguan',
            11 => 'Kualitas QoS',
        ];
        ?>
        <section class="mr-mobile-app-launcher" aria-label="Menu Cepat Aplikasi Mobile">
            <div class="mr-mobile-app-head">
                <span class="mr-mobile-app-title"><i class="fa-solid fa-grid-2 me-1 text-primary"></i> Menu Aplikasi</span>
                <span class="mr-mobile-app-sub">TA <?= (int)$selectedYear ?></span>
            </div>
            <div class="mr-mobile-app-grid">
                <?php foreach ($categories as $cat):
                    $cid = (int)$cat['id'];
                    $url = $catPages[$cid] ?? ('category_view.php?cat=' . $cid);
                    $color = $catColorById[$cid] ?? '#0EA5E9';
                    $lbl = $mobileShortNames[$cid] ?? ($cat['short_title'] ?: $cat['name']);
                    $cnt = (int)$cat['realized'];
                ?>
                    <a href="<?= $url ?>" class="mr-app-tile" title="<?= htmlspecialchars($cat['name']) ?>">
                        <span class="mr-app-squircle" style="background: linear-gradient(145deg, <?= $color ?>, <?= $color ?>CC);">
                            <i class="fa-solid <?= htmlspecialchars($cat['icon'] ?: 'fa-tower-broadcast') ?>"></i>
                            <?php if ($cnt > 0): ?>
                                <span class="mr-app-badge"><?= $cnt ?></span>
                            <?php endif; ?>
                        </span>
                        <span class="mr-app-label"><?= htmlspecialchars($lbl) ?></span>
                    </a>
                <?php endforeach; ?>
                <a href="<?= $pkHrefAll ?>" class="mr-app-tile">
                    <span class="mr-app-squircle" style="background: linear-gradient(145deg, #2563EB, #0EA5E9);">
                        <i class="fa-solid fa-bullseye"></i>
                    </span>
                    <span class="mr-app-label">Capaian PK</span>
                </a>
                <a href="realisasi_anggaran.php?year=<?= (int)$selectedYear ?>" class="mr-app-tile">
                    <span class="mr-app-squircle" style="background: linear-gradient(145deg, #059669, #10B981);">
                        <i class="fa-solid fa-wallet"></i>
                    </span>
                    <span class="mr-app-label">Anggaran</span>
                </a>
                <a href="schedules.php?view=calendar" class="mr-app-tile">
                    <span class="mr-app-squircle" style="background: linear-gradient(145deg, #D97706, #F59E0B);">
                        <i class="fa-solid fa-calendar-days"></i>
                    </span>
                    <span class="mr-app-label">Kalender SPT</span>
                </a>
                <a href="verification.php" class="mr-app-tile">
                    <span class="mr-app-squircle" style="background: linear-gradient(145deg, #4F46E5, #6366F1);">
                        <i class="fa-solid fa-file-shield"></i>
                    </span>
                    <span class="mr-app-label">Pelaporan</span>
                </a>
                <a href="diskusi_tim.php" class="mr-app-tile">
                    <span class="mr-app-squircle" style="background: linear-gradient(145deg, #DB2777, #EC4899);">
                        <i class="fa-solid fa-comments"></i>
                    </span>
                    <span class="mr-app-label">Diskusi Tim</span>
                </a>
            </div>
        </section>

        <!-- 2 PANEL BERDAMPINGAN: KIRI (8 CAPAIAN PK) | KANAN (11 KEGIATAN LAUNCHER) -->
        <div class="row g-3 align-items-stretch">
            <div class="col-xl-5">
                <section class="hub-panel" id="section-capaian-kinerja-komdigi">
                    <div class="hub-panel-head">
                        <div>
                            <div class="fw-bold fs-14">8 Sasaran Perjanjian Kinerja</div>
                        </div>
                        <a href="<?= $pkHrefAll ?>" class="badge rounded-pill px-3 py-1.5 fs-11 fw-bold text-decoration-none" style="background: rgba(0,112,224,0.12); color: #0EA5E9;">
                            Semua PK →
                        </a>
                    </div>

                    <div class="hub-pk-list">
                        <?php foreach ($perjanjianKinerja as $pk):
                            $code = $pk['code'];
                            $targetNum = (float)$pk['target_annual'];
                            $realNum = (float)$pk['realization'];
                            $pct = (float)$pk['percent_of_target'];
                            $isMet = ($realNum >= $targetNum && $targetNum > 0);
                            $barColor = $isMet ? '#10B981' : ($pct >= 80 ? '#0EA5E9' : '#F59E0B');
                            $shortName = function_exists('getPkShortTitle') ? getPkShortTitle($selectedYear, $code, $pk['title']) : $pk['title'];
                        ?>
                            <a href="pk_view.php?code=<?= urlencode($code) ?>&year=<?= $selectedYear ?>"
                               class="hub-pk-row"
                               title="<?= htmlspecialchars($pk['title']) ?> (Target: <?= $targetNum ?>, Realisasi: <?= $realNum ?>)">
                                <div class="d-flex align-items-center gap-2 overflow-hidden flex-grow-1">
                                    <span class="hub-pk-code"><?= htmlspecialchars($code) ?></span>
                                    <span class="hub-pk-name"><?= htmlspecialchars($shortName) ?></span>
                                </div>
                                <div class="d-flex align-items-center gap-2 flex-shrink-0" style="width: 105px;">
                                    <div class="progress flex-grow-1" style="height: 5px; border-radius: 99px;">
                                        <div class="progress-bar rounded-pill" style="width: <?= min(100, max(0, $pct)) ?>%; background: <?= $barColor ?>;"></div>
                                    </div>
                                    <span class="fs-11.5 fw-bold font-mono-code text-end" style="width: 38px; color: <?= $barColor ?>;">
                                        <?= round($pct) ?>%
                                    </span>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </section>
            </div>

            <div class="col-xl-7">
                <section class="hub-panel" id="section-ringkasan-monitoring">
                    <div class="hub-panel-head">
                        <div>
                            <div class="fw-bold fs-14">11 Kegiatan Monitoring Lapangan</div>
                        </div>
                        <a href="kegiatan_monitoring.php" class="badge rounded-pill px-3 py-1.5 fs-11 fw-bold text-decoration-none" style="background: rgba(16,185,129,0.12); color: #10B981;">
                            Tampilan Penuh →
                        </a>
                    </div>

                    <div class="hub-mon-grid">
                        <?php foreach ($categories as $cat):
                            $cid = (int)$cat['id'];
                            $url = $catPages[$cid] ?? ('category_view.php?cat=' . $cid);
                            $color = $catColorById[$cid] ?? '#0EA5E9';
                            $catTitle = $cat['short_title'] ?: $cat['name'];
                        ?>
                            <a href="<?= $url ?>" class="hub-mon-tile" style="--tile-accent: <?= $color ?>;" title="<?= htmlspecialchars($cat['name']) ?>">
                                <div class="d-flex align-items-center justify-content-between gap-2">
                                    <span class="hub-mon-icon" style="background: <?= $color ?>;">
                                        <i class="fa-solid <?= htmlspecialchars($cat['icon'] ?: 'fa-tower-broadcast') ?> fs-13"></i>
                                    </span>
                                    <span class="badge rounded-pill font-mono-code fs-10.5 fw-bold px-2 py-0.5" style="background: <?= $color ?>1F; color: <?= $color ?>;">
                                        <?= (int)$cat['realized'] ?>
                                    </span>
                                </div>
                                <div>
                                    <div class="hub-mon-name"><?= htmlspecialchars($catTitle) ?></div>
                                    <div class="fs-10.5 text-muted mt-1"><?= (int)$cat['verified'] ?> Sah &bull; Cat #<?= $cid ?></div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                        <a href="verification.php" class="hub-mon-tile justify-content-center align-items-center text-center" style="--tile-accent: #0EA5E9; border-style: dashed;">
                            <span class="hub-mon-icon" style="background: rgba(14,165,233,0.15); color: #0EA5E9;">
                                <i class="fa-solid fa-file-shield fs-14"></i>
                            </span>
                            <div>
                                <div class="hub-mon-name text-primary">Pelaporan &amp; TTE</div>
                                <div class="fs-10.5 text-muted mt-0.5">Lihat semua <?= $totalRealized ?> berkas</div>
                            </div>
                        </a>
                    </div>
                </section>
            </div>
        </div>

    </div>
</div>

<!-- FLOATING ACTION MENU (KHUSUS HP <= 767px: TA, Nota Dinas, Kelola PK) -->
<div class="mr-mobile-fab-wrap" id="mrMobileHubFab">
    <div class="mr-mobile-fab-menu" id="mrMobileFabMenu" aria-hidden="true">
        <div class="mr-fab-section-label">Tahun Anggaran</div>
        <div class="d-flex flex-wrap gap-1.5 mb-2">
            <?php foreach ($availableYears as $ay): ?>
                <a href="index.php?year=<?= (int)$ay['year'] ?>" class="mr-year-chip <?= ((int)$ay['year'] === $selectedYear) ? 'active' : '' ?>">
                    TA <?= (int)$ay['year'] ?>
                </a>
            <?php endforeach; ?>
        </div>
        <div class="mr-fab-divider"></div>
        <button type="button" class="mr-fab-item" data-bs-toggle="modal" data-bs-target="#modalInfoNotaDinas" onclick="mrToggleHubFab(false)">
            <i class="fa-solid fa-file-contract text-warning"></i>
            <span>Nota Dinas PK</span>
        </button>
        <div class="mr-fab-divider"></div>
        <div class="mr-fab-section-label">Kelola PK</div>
        <button type="button" class="mr-fab-item" onclick="mrToggleHubFab(false); openEditAllPkModal();">
            <i class="fa-solid fa-pen-to-square text-primary"></i>
            <span>Update Realisasi Massal</span>
        </button>
        <button type="button" class="mr-fab-item" onclick="mrToggleHubFab(false); openAddIndicatorModal(<?= $selectedYear ?>);">
            <i class="fa-solid fa-plus text-success"></i>
            <span>Tambah Indikator PK</span>
        </button>
        <button type="button" class="mr-fab-item" onclick="mrToggleHubFab(false); openCopyYearModal();">
            <i class="fa-solid fa-copy text-warning"></i>
            <span>Buka / Salin Tahun Baru</span>
        </button>
    </div>
    <button type="button" class="mr-mobile-fab-btn" onclick="mrToggleHubFab()" aria-label="Menu Tahun, Nota Dinas & Kelola PK" title="Pengaturan TA, Nota Dinas & Kelola PK">
        <i class="fa-solid fa-sliders"></i>
        <span class="mr-fab-yr"><?= $selectedYear ?></span>
    </button>
</div>
<script>
function mrToggleHubFab(forceState) {
    var wrap = document.getElementById('mrMobileHubFab');
    var menu = document.getElementById('mrMobileFabMenu');
    if (!wrap || !menu) return;
    var isOpen = (typeof forceState === 'boolean') ? forceState : !wrap.classList.contains('is-open');
    wrap.classList.toggle('is-open', isOpen);
    menu.setAttribute('aria-hidden', isOpen ? 'false' : 'true');
}
document.addEventListener('click', function(e) {
    var wrap = document.getElementById('mrMobileHubFab');
    if (wrap && wrap.classList.contains('is-open') && !wrap.contains(e.target)) {
        mrToggleHubFab(false);
    }
});
</script>

<!-- MODAL EDIT REALISASI ANGGARAN -->
<div class="modal fade" id="modalEditAnggaran" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <form action="" method="POST">
                <input type="hidden" name="action" value="save_budget_realization">
                <input type="hidden" name="budget_year" value="<?= (int)$selectedYear ?>">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold fs-15">
                        <i class="fa-solid fa-wallet text-success me-2"></i>Realisasi Anggaran TA <?= (int)$selectedYear ?>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold fs-12.5">Total Pagu Anggaran (Rp)</label>
                        <input type="number" step="1" min="0" name="budget_pagu" class="form-control" value="<?= (int)$budgetPagu ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold fs-12.5">Total Realisasi Anggaran (Rp)</label>
                        <input type="number" step="1" min="0" name="budget_realisasi" class="form-control" value="<?= (int)$budgetReal ?>" required>
                    </div>
                    <div class="mb-0">
                        <label class="form-label fw-semibold fs-12.5">Catatan (Opsional)</label>
                        <input type="text" name="budget_catatan" class="form-control" value="<?= htmlspecialchars($budgetNote) ?>" placeholder="Contoh: Perjalanan Dinas & Operasional s.d. Desember">
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-light btn-sm px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success btn-sm px-4 fw-bold">
                        <i class="fa-solid fa-save me-1"></i> Simpan Realisasi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
