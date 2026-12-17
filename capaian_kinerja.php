<?php
// capaian_kinerja.php
// Hub Pilih Tahun Anggaran Perjanjian Kinerja (PK) Multi-Tahun — Balmon Kelas I Samarinda
require_once __DIR__ . '/includes/auth.php';
requireAuth();

$pdo = getDbConnection();
$currentUser = currentUser();
$pageTitle = "Capaian Kinerja (Pilih Tahun)";

// Fetch all registered PK years
$availableYears = $pdo->query("SELECT * FROM pk_years_meta WHERE year != 2025 ORDER BY year ASC")->fetchAll(PDO::FETCH_ASSOC);
if (empty($availableYears)) {
    $availableYears = [
        [
            'year' => 2026,
            'title' => 'Perjanjian Kinerja Tahun 2026',
            'legal_basis' => 'Nota Dinas No: 224/DJID.6/PR.04.01/02/2026',
            'status' => 'active',
            'description' => 'Target dan realisasi capaian kinerja Balmon Samarinda TA 2026'
        ]
    ];
}

$yearCards = [];
foreach ($availableYears as $ym) {
    $y = (int)$ym['year'];
    $st = $pdo->prepare("SELECT code, title, target_annual, realization, unit FROM perjanjian_kinerja WHERE year = ? ORDER BY order_num ASC, id ASC");
    $st->execute([$y]);
    $items = $st->fetchAll(PDO::FETCH_ASSOC);

    $cnt = count($items);
    $achieved = 0;
    $sumPct = 0;
    $firstCode = $cnt > 0 ? $items[0]['code'] : 'PK.1';

    foreach ($items as &$it) {
        $tar = (float)$it['target_annual'];
        $rel = (float)$it['realization'];
        $pct = $tar > 0 ? min(100, round(($rel / $tar) * 100, 1)) : 0;
        $it['pct'] = $pct;
        $it['is_met'] = ($tar > 0 && $rel >= $tar);
        if ($it['is_met']) $achieved++;
        $sumPct += $pct;
    }
    unset($it);

    $avgScore = $cnt > 0 ? round($sumPct / $cnt, 1) : 0;

    $yearCards[] = [
        'year' => $y,
        'title' => $ym['title'] ?: "Perjanjian Kinerja Tahun $y",
        'legal_basis' => $ym['legal_basis'] ?: "Nota Dinas Penetapan PK TA $y",
        'status' => $ym['status'] ?: 'active',
        'description' => $ym['description'] ?: '',
        'count' => $cnt,
        'achieved' => $achieved,
        'avg_score' => $avgScore,
        'first_code' => $firstCode,
        'items' => $items,
    ];
}

// Default focus: active year first, otherwise first year
$defaultHeroIndex = 0;
foreach ($yearCards as $idx => $yc) {
    if ($yc['status'] === 'active') {
        $defaultHeroIndex = $idx;
        break;
    }
}
$heroYear = $yearCards[$defaultHeroIndex] ?? $yearCards[0];

require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/nav_header.php';
require_once __DIR__ . '/includes/chatbox.php';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<style>
:root {
    --ck-cream: #fcf9f2;
    --ck-blob: #fdecc8;
    --ck-navy: #141b38;
    --ck-coral: #f95b3d;
    --ck-coral-dark: #e24629;
    --ck-amber: #f5a60a;
    --ck-amber-dark: #df9300;
}

/* Interactive Playful Hero Banner */
.ck-showcase-hero {
    position: relative;
    border-radius: 28px;
    background: var(--ck-cream);
    border: 1.5px solid rgba(245, 166, 10, 0.22);
    padding: 34px 36px 32px;
    overflow: hidden;
    box-shadow: 0 18px 42px rgba(20, 27, 56, 0.07);
    margin-bottom: 24px;
}

body[data-theme-version="dark"] .ck-showcase-hero {
    background: #131c2e;
    border-color: rgba(245, 166, 10, 0.25);
}

.ck-blob-right {
    position: absolute;
    top: -60px;
    right: -50px;
    width: 48%;
    height: 125%;
    background: var(--ck-blob);
    border-radius: 48% 52% 38% 62% / 58% 40% 60% 42%;
    z-index: 1;
    pointer-events: none;
}

.ck-blob-bottom-left {
    position: absolute;
    bottom: -75px;
    left: -45px;
    width: 260px;
    height: 160px;
    background: var(--ck-blob);
    border-radius: 60% 40% 55% 45%;
    z-index: 1;
    pointer-events: none;
}

.ck-sun-half {
    position: absolute;
    bottom: -28px;
    left: 24%;
    width: 68px;
    height: 68px;
    border-radius: 50%;
    background: var(--ck-amber);
    z-index: 2;
    pointer-events: none;
}

body[data-theme-version="dark"] .ck-blob-right,
body[data-theme-version="dark"] .ck-blob-bottom-left {
    background: rgba(245, 166, 10, 0.08);
}

.ck-doodle-layer {
    position: absolute;
    inset: 0;
    pointer-events: none;
    z-index: 2;
}

.ck-hero-content {
    position: relative;
    z-index: 4;
}

.ck-hero-heading {
    font-size: clamp(1.8rem, 3.1vw, 2.65rem);
    font-weight: 800;
    line-height: 1.12;
    letter-spacing: -0.03em;
    color: var(--ck-navy);
    margin-bottom: 10px;
}

body[data-theme-version="dark"] .ck-hero-heading {
    color: #ffffff;
}

.ck-hero-highlight {
    font-size: 15px;
    font-weight: 800;
    color: var(--ck-coral);
    margin-bottom: 8px;
}

.ck-hero-desc {
    font-size: 13.5px;
    line-height: 1.6;
    color: #556078;
    max-width: 480px;
    margin-bottom: 22px;
}

body[data-theme-version="dark"] .ck-hero-desc {
    color: #cbd5e1;
}

.ck-pill-amber {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 11px 24px;
    border-radius: 999px;
    background: var(--ck-amber);
    color: var(--ck-navy) !important;
    font-size: 13.5px;
    font-weight: 800;
    border: none;
    text-decoration: none !important;
    box-shadow: 0 8px 20px rgba(245, 166, 10, 0.32);
    transition: transform 0.18s ease, background 0.18s ease;
    cursor: pointer;
}

.ck-pill-amber:hover {
    background: var(--ck-amber-dark);
    transform: translateY(-2px);
}

.ck-pill-coral-outline {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 22px;
    border-radius: 999px;
    background: transparent;
    color: var(--ck-coral);
    border: 1.8px solid var(--ck-coral);
    font-size: 13.5px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.18s ease;
}

.ck-pill-coral-outline:hover {
    background: var(--ck-coral);
    color: #ffffff;
    transform: translateY(-2px);
}

/* Right Visual: Coral Stat Card + Top Indikator */
.ck-right-stage {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: flex-end;
    min-height: 230px;
}

.ck-coral-stat-box {
    position: relative;
    background: var(--ck-coral);
    color: #ffffff;
    border-radius: 34px 18px 24px 18px;
    padding: 24px 28px;
    min-width: 220px;
    box-shadow: 0 18px 36px rgba(249, 91, 61, 0.32);
    z-index: 3;
}

.ck-coral-label {
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    opacity: 0.92;
}

.ck-coral-big {
    font-size: 2.55rem;
    font-weight: 800;
    line-height: 1.05;
    margin: 4px 0 6px;
}

.ck-coral-sub {
    font-size: 12.5px;
    font-weight: 600;
    opacity: 0.95;
}

.ck-illus-card {
    position: relative;
    margin-left: -24px;
    background: #ffffff;
    border-radius: 22px;
    padding: 18px 20px;
    width: 235px;
    box-shadow: 0 16px 38px rgba(20, 27, 56, 0.14);
    z-index: 4;
    border: 1px solid rgba(20, 27, 56, 0.06);
}

body[data-theme-version="dark"] .ck-illus-card {
    background: #1c273e;
    border-color: rgba(255, 255, 255, 0.1);
}

/* PAPER PLANE FLIGHT TIMELINE STAGE */
.ck-flight-stage {
    position: relative;
    border-radius: 26px;
    background: #ffffff;
    border: 1.5px solid #eef2f6;
    padding: 28px 30px;
    box-shadow: 0 12px 32px rgba(20, 27, 56, 0.06);
    overflow: hidden;
    margin-bottom: 24px;
}

body[data-theme-version="dark"] .ck-flight-stage {
    background: #11192B;
    border-color: rgba(148, 163, 184, 0.18);
}

.ck-flight-sky {
    position: relative;
    background: linear-gradient(180deg, #fcf9f2 0%, #fffaf0 100%);
    border: 1.5px dashed rgba(245, 166, 10, 0.35);
    border-radius: 20px;
    padding: 20px 24px;
    margin-bottom: 22px;
    overflow: hidden;
}

body[data-theme-version="dark"] .ck-flight-sky {
    background: linear-gradient(180deg, #0d1526 0%, #131f36 100%);
    border-color: rgba(245, 166, 10, 0.25);
}

.ck-flight-svg {
    width: 100%;
    height: 185px;
    display: block;
    overflow: visible;
}

.ck-waypoint-group {
    cursor: pointer;
    transition: transform 0.2s ease;
}

.ck-waypoint-group:hover .ck-wp-ring {
    r: 30;
}

.ck-wp-ring {
    transition: all 0.25s ease;
}

.ck-plane-sprite {
    cursor: pointer;
    filter: drop-shadow(0 8px 12px rgba(20, 27, 56, 0.22));
}

/* Selected Year Destination Panel */
.ck-dest-panel {
    background: #fcf9f2;
    border: 1.5px solid rgba(245, 166, 10, 0.24);
    border-radius: 20px;
    padding: 22px 24px;
    transition: opacity 0.2s ease;
}

body[data-theme-version="dark"] .ck-dest-panel {
    background: #0d1526;
    border-color: rgba(148, 163, 184, 0.16);
}

.ck-mini-pk-strip {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.ck-mini-pk-chip {
    font-family: 'JetBrains Mono', monospace;
    font-size: 11.5px;
    font-weight: 700;
    padding: 6px 11px;
    border-radius: 10px;
    text-decoration: none !important;
    border: 1px solid transparent;
    transition: transform 0.15s ease, filter 0.15s ease;
}

.ck-mini-pk-chip:hover {
    transform: translateY(-2px);
    filter: brightness(0.95);
}

@media (max-width: 991px) {
    .ck-showcase-hero {
        padding: 24px 20px;
    }
    .ck-right-stage {
        justify-content: flex-start;
        margin-top: 20px;
        min-height: 190px;
    }
    .ck-flight-stage {
        padding: 20px 16px;
    }
}
</style>

<div class="content-body">
    <div class="container-fluid">

        <!-- INTERACTIVE SHOWCASE HERO -->
        <section class="ck-showcase-hero">
            <div class="ck-blob-right"></div>
            <div class="ck-blob-bottom-left"></div>
            <div class="ck-sun-half"></div>

            <!-- Line-Art Doodles -->
            <svg class="ck-doodle-layer" viewBox="0 0 1100 360" fill="none" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="xMidYMid slice">
                <g stroke="#141b38" stroke-width="1.6" stroke-linecap="round" opacity="0.6">
                    <path d="M470 64h58a14 14 0 0 0 0-28 18 18 0 0 0-34-6 14 14 0 0 0-24 12 11 11 0 0 0 0 22z"/>
                    <line x1="435" y1="48" x2="462" y2="48"/>
                </g>
                <path d="M715 44l4 10 10 4-10 4-4 10-4-10-10-4 10-4 4-10z" fill="#141b38" opacity="0.72"/>
                <path d="M995 190l3 7 7 3-7 3-3 7-3-7-7-3 7-3 3-7z" fill="#141b38" opacity="0.72"/>
            </svg>

            <div class="row align-items-center ck-hero-content">
                <div class="col-lg-6">
                    <h1 class="ck-hero-heading">
                        Capaian Kinerja<br>Tahun <span id="heroYearSpan"><?= $heroYear['year'] ?></span>
                    </h1>
                    <div class="ck-hero-highlight" id="heroHighlight">
                        <?= $heroYear['status'] === 'active' ? 'Tahun Berjalan · Aktif' : ($heroYear['status'] === 'archived' ? 'Arsip · Tutup Buku' : 'Perencanaan · Proyeksi') ?>
                        • <?= $heroYear['achieved'] ?> dari <?= $heroYear['count'] ?> Indikator Tercapai
                    </div>
                    <p class="ck-hero-desc" id="heroDesc">
                        <strong><?= htmlspecialchars($heroYear['legal_basis']) ?>.</strong>
                        <?= htmlspecialchars($heroYear['description'] ?: 'Terbangkan pesawat kertas pada jalur tahun di bawah untuk menjelajahi capaian PK tiap tahun.') ?>
                    </p>

                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <a href="pk_view.php?code=<?= urlencode($heroYear['first_code']) ?>&year=<?= $heroYear['year'] ?>" class="ck-pill-amber" id="heroOpenBtn">
                            <span>Buka Rincian PK <span id="heroBtnYear"><?= $heroYear['year'] ?></span></span>
                            <i class="fa-solid fa-arrow-right"></i>
                        </a>
                        <button type="button" class="ck-pill-coral-outline" onclick="openCopyYearModal()">
                            <i class="fa-solid fa-plus"></i>
                            <span>Salin Tahun Baru</span>
                        </button>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="ck-right-stage">
                        <div class="ck-coral-stat-box">
                            <div class="ck-coral-label">RATA-RATA PK <span id="coralYearLabel"><?= $heroYear['year'] ?></span></div>
                            <div class="ck-coral-big" id="coralScoreVal"><?= $heroYear['avg_score'] ?>%</div>
                            <div class="ck-coral-sub" id="coralSubVal"><?= $heroYear['achieved'] ?> / <?= $heroYear['count'] ?> Indikator Memenuhi</div>
                        </div>

                        <div class="ck-illus-card">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fs-11 fw-bold text-uppercase text-muted">Top Indikator</span>
                                <span class="badge bg-warning text-dark rounded-pill fs-10 fw-bold" id="illusCountBadge"><?= $heroYear['count'] ?> PK</span>
                            </div>
                            <div id="illusTopList" class="d-flex flex-column gap-2">
                                <?php foreach (array_slice($heroYear['items'], 0, 3) as $topIt): ?>
                                    <div class="p-2 rounded-3 bg-light-subtle border">
                                        <div class="d-flex justify-content-between fs-11 fw-bold mb-1">
                                            <span><?= htmlspecialchars($topIt['code']) ?></span>
                                            <span style="color: #f95b3d;"><?= $topIt['pct'] ?>%</span>
                                        </div>
                                        <div class="progress" style="height: 5px;">
                                            <div class="progress-bar" style="width: <?= min(100, $topIt['pct']) ?>%; background: #f5a60a;"></div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- PAPER PLANE FLIGHT TIMELINE (Replaces 2026 & 2027 Cards) -->
        <section class="ck-flight-stage">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h4 class="fw-bold mb-1 fs-17" style="color: var(--mr-ink, #141b38);">
                        <i class="fa-solid fa-paper-plane me-2" style="color: #f95b3d;"></i>Penerbangan PK Lintas Tahun
                    </h4>
                    <p class="text-muted fs-12.5 mb-0">
                        Klik titik tahun pada lintasan atau tombol <strong>Terbangkan Pesawat</strong> untuk berpindah dari satu tahun ke tahun lainnya.
                    </p>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <button type="button" class="ck-pill-amber py-2 px-3 fs-12" onclick="flyToNextYear()">
                        <i class="fa-solid fa-paper-plane"></i>
                        <span>Terbangkan Pesawat</span>
                    </button>
                </div>
            </div>

            <!-- Interactive Flight Sky Canvas -->
            <div class="ck-flight-sky">
                <svg class="ck-flight-svg" id="flightSvg" viewBox="0 0 1000 185" preserveAspectRatio="xMidYMid meet">
                    <!-- Decorative Clouds -->
                    <g stroke="#141b38" stroke-width="1.5" stroke-linecap="round" fill="none" opacity="0.35">
                        <path d="M95 50h44a10 10 0 0 0 0-20 14 14 0 0 0-26-4 10 10 0 0 0-18 8 8 8 0 0 0 0 16z"/>
                        <path d="M480 42h52a11 11 0 0 0 0-22 15 15 0 0 0-29-5 11 11 0 0 0-23 9 9 9 0 0 0 0 18z"/>
                        <path d="M845 55h46a10 10 0 0 0 0-20 14 14 0 0 0-27-4 10 10 0 0 0-19 8 8 8 0 0 0 0 16z"/>
                    </g>

                    <!-- Sparkle Stars -->
                    <path d="M310 35l3 7 7 3-7 3-3 7-3-7-7-3 7-3 3-7z" fill="#f5a60a" opacity="0.8"/>
                    <path d="M690 32l3 7 7 3-7 3-3 7-3-7-7-3 7-3 3-7z" fill="#f95b3d" opacity="0.75"/>

                    <!-- Main Curved Dashed Flight Path -->
                    <path id="flightTrackPath"
                          d="M 160 120 C 330 35, 670 35, 840 120"
                          fill="none"
                          stroke="#141b38"
                          stroke-width="2.5"
                          stroke-dasharray="7 7"
                          opacity="0.35"/>

                    <!-- Active Progress Glow Path (drawn dynamically) -->
                    <path id="flightActivePath"
                          d="M 160 120 C 330 35, 670 35, 840 120"
                          fill="none"
                          stroke="#f95b3d"
                          stroke-width="3"
                          stroke-linecap="round"
                          opacity="0.7"/>

                    <!-- Waypoint Nodes (Populated by JS along exact path positions) -->
                    <g id="flightWaypointsLayer"></g>

                    <!-- Flying Paper Plane Sprite -->
                    <g id="paperPlaneSprite" class="ck-plane-sprite" onclick="flyToNextYear()">
                        <g transform="translate(-22, -20)">
                            <path d="M4 18 L42 6 L28 36 L21 23 Z" fill="#ffffff" stroke="#141b38" stroke-width="2.2" stroke-linejoin="round"/>
                            <path d="M42 6 L21 23 L24 31 Z" fill="#fdecc8" stroke="#141b38" stroke-width="1.8" stroke-linejoin="round"/>
                            <path d="M4 18 L42 6" stroke="#f95b3d" stroke-width="2" stroke-linecap="round"/>
                        </g>
                    </g>
                </svg>
            </div>

            <!-- Destination Year Detail Panel (Updates as plane lands!) -->
            <div class="ck-dest-panel" id="destPanel">
                <div class="row align-items-center g-3">
                    <div class="col-lg-5">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <span class="badge rounded-pill px-3 py-1 fs-11 fw-bold" id="destStatusBadge" style="background: rgba(249, 91, 61, 0.14); color: #e24629;">
                                Tahun Berjalan · Aktif
                            </span>
                            <span class="fs-12 fw-bold text-muted" id="destLegalShort"><?= htmlspecialchars($heroYear['legal_basis']) ?></span>
                        </div>
                        <h3 class="fw-bold mb-1" id="destTitle"><?= htmlspecialchars($heroYear['title']) ?></h3>
                        <p class="text-muted fs-13 mb-3" id="destDesc">
                            <?= htmlspecialchars($heroYear['description'] ?: 'Klik salah satu indikator di samping untuk langsung membuka rincian capaian PK.') ?>
                        </p>
                        <div class="d-flex flex-wrap align-items-center gap-3">
                            <div>
                                <div class="fs-11 text-uppercase fw-bold text-muted">Capaian Rata-Rata</div>
                                <div class="fs-22 fw-extrabold" style="color: #f95b3d;" id="destScore"><?= $heroYear['avg_score'] ?>%</div>
                            </div>
                            <div class="vr"></div>
                            <div>
                                <div class="fs-11 text-uppercase fw-bold text-muted">Indikator Memenuhi</div>
                                <div class="fs-18 fw-bold" id="destAchieved"><?= $heroYear['achieved'] ?> / <?= $heroYear['count'] ?></div>
                            </div>
                            <a href="pk_view.php?code=<?= urlencode($heroYear['first_code']) ?>&year=<?= $heroYear['year'] ?>" class="ck-pill-amber ms-auto" id="destOpenBtn">
                                <span>Buka PK <?= $heroYear['year'] ?></span>
                                <i class="fa-solid fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>

                    <div class="col-lg-7">
                        <div class="fs-11 fw-bold text-uppercase text-muted mb-2">
                            Klik Indikator untuk Buka Rincian (<span id="destPkCount"><?= $heroYear['count'] ?></span> PK):
                        </div>
                        <div class="ck-mini-pk-strip" id="destPkChips">
                            <?php foreach ($heroYear['items'] as $item):
                                $chipBg = $item['is_met'] ? 'rgba(16, 185, 129, 0.14)' : ($item['pct'] >= 80 ? 'rgba(249, 91, 61, 0.12)' : 'rgba(148, 163, 184, 0.14)');
                                $chipClr = $item['is_met'] ? '#059669' : ($item['pct'] >= 80 ? '#e24629' : '#64748B');
                                $chipHref = "pk_view.php?code=" . urlencode($item['code']) . "&year=" . $heroYear['year'];
                            ?>
                                <a href="<?= $chipHref ?>" class="ck-mini-pk-chip" style="background: <?= $chipBg ?>; color: <?= $chipClr ?>;" title="<?= htmlspecialchars($item['title']) ?> (<?= $item['pct'] ?>%)">
                                    <?= htmlspecialchars($item['code']) ?> · <?= $item['pct'] ?>%
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </section>

    </div>
</div>

<!-- Modal Buka / Salin Tahun Baru -->
<div class="modal fade" id="modalCopyYear" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header text-white py-3 px-4" style="background: #141b38;">
                <h5 class="modal-title fw-bold text-white mb-0">
                    <i class="fa-solid fa-copy me-2 text-warning"></i>Salin / Buka Perjanjian Kinerja Tahun Baru
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="formCopyYear" onsubmit="submitCopyYear(event)">
                <div class="modal-body p-4 fs-13">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Salin Dari Tahun Acuan *</label>
                            <select class="form-select" id="copySourceYear" name="source_year" required>
                                <?php foreach ($availableYears as $ay): ?>
                                    <option value="<?= (int)$ay['year'] ?>" <?= ((int)$ay['year'] === 2026) ? 'selected' : '' ?>>
                                        Tahun <?= (int)$ay['year'] ?> (<?= htmlspecialchars($ay['title']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <?php $nextYr = max(array_column($availableYears, 'year')) + 1; ?>
                            <label class="form-label fw-bold">Tahun Anggaran Baru *</label>
                            <input type="number" class="form-control fw-bold font-monospace" id="copyTargetYear" name="target_year" min="2020" max="2035" value="<?= $nextYr ?>" required oninput="updateCopyTitles(this.value)">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">Judul Dokumen PK *</label>
                            <input type="text" class="form-control" id="copyTargetTitle" name="target_title" value="Perjanjian Kinerja Tahun <?= $nextYr ?>" required>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label fw-bold">Dasar Hukum / Nota Dinas</label>
                            <input type="text" class="form-control" id="copyTargetLegal" name="target_legal_basis" value="Nota Dinas Penetapan PK TA <?= $nextYr ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Status Tahun Baru</label>
                            <select class="form-select" id="copyTargetStatus" name="target_status">
                                <option value="planning" selected>Perencanaan</option>
                                <option value="active">Aktif Berjalan</option>
                                <option value="archived">Arsip</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <div class="form-check p-2 bg-light rounded-3 border ps-4">
                                <input class="form-check-input ms-0 me-2" type="checkbox" id="copyResetRealization" checked>
                                <label class="form-check-label fw-bold text-dark fs-12.5" for="copyResetRealization">
                                    Reset nilai realisasi ke 0% untuk tahun baru
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 bg-light py-2 px-4">
                    <button type="button" class="btn btn-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning btn-sm rounded-pill px-4 fw-bold text-dark" id="btnSubmitCopyYear">
                        <i class="fa fa-copy me-1"></i> Buat Tahun Baru
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<script>
const yearCardsData = <?= json_encode($yearCards, JSON_UNESCAPED_UNICODE) ?>;
let currentIdx = <?= (int) $defaultHeroIndex ?>;
let currentPathFrac = 0;
let planeAnimFrame = null;

function getPathFractionForIndex(idx, total) {
    if (total <= 1) return 0.5;
    return idx / (total - 1);
}

function positionPlaneAtFraction(frac, prevFrac) {
    const path = document.getElementById('flightTrackPath');
    const activePath = document.getElementById('flightActivePath');
    const plane = document.getElementById('paperPlaneSprite');
    if (!path || !plane) return;

    const totalLen = path.getTotalLength();
    const dist = Math.max(0, Math.min(totalLen, frac * totalLen));
    const pt = path.getPointAtLength(dist);

    // Compute tangent angle
    const delta = frac >= prevFrac ? 2 : -2;
    const pt2 = path.getPointAtLength(Math.max(0, Math.min(totalLen, dist + delta)));
    let angle = Math.atan2(pt2.y - pt.y, pt2.x - pt.x) * (180 / Math.PI);
    // Adjust sprite orientation (base SVG nose points slightly up-right ~ -15 deg)
    const visualAngle = angle + 14;

    plane.setAttribute('transform', `translate(${pt.x}, ${pt.y}) rotate(${visualAngle})`);

    if (activePath) {
        activePath.setAttribute('stroke-dasharray', `${dist} ${totalLen}`);
    }
}

function renderWaypoints() {
    const path = document.getElementById('flightTrackPath');
    const layer = document.getElementById('flightWaypointsLayer');
    if (!path || !layer) return;

    const totalLen = path.getTotalLength();
    const total = yearCardsData.length;
    layer.innerHTML = '';

    yearCardsData.forEach((yc, idx) => {
        const frac = getPathFractionForIndex(idx, total);
        const pt = path.getPointAtLength(frac * totalLen);
        const isActive = (idx === currentIdx);

        const g = document.createElementNS('http://www.w3.org/2000/svg', 'g');
        g.setAttribute('class', 'ck-waypoint-group');
        g.setAttribute('onclick', `flyToYearIndex(${idx})`);

        const outerColor = isActive ? '#f95b3d' : '#141b38';
        const fillColor = isActive ? '#f5a60a' : '#ffffff';
        const textColor = isActive ? '#f95b3d' : '#141b38';

        g.innerHTML = `
            <circle class="ck-wp-ring" cx="${pt.x}" cy="${pt.y}" r="${isActive ? 28 : 22}" fill="${outerColor}" opacity="${isActive ? 0.16 : 0.08}"/>
            <circle cx="${pt.x}" cy="${pt.y}" r="${isActive ? 17 : 14}" fill="${fillColor}" stroke="${outerColor}" stroke-width="3"/>
            <text x="${pt.x}" y="${pt.y + 42}" text-anchor="middle" font-size="18" font-weight="800" fill="${textColor}">${yc.year}</text>
            <text x="${pt.x}" y="${pt.y + 60}" text-anchor="middle" font-size="12" font-weight="700" fill="#64748b">${yc.avg_score}% • ${yc.achieved}/${yc.count} PK</text>
        `;
        layer.appendChild(g);
    });
}

function updateSelectedYearUI(yc) {
    const statusText = yc.status === 'active'
        ? 'Tahun Berjalan · Aktif'
        : (yc.status === 'archived' ? 'Arsip · Tutup Buku' : 'Perencanaan · Proyeksi');

    // Update Hero Banner
    document.getElementById('heroYearSpan').textContent = yc.year;
    document.getElementById('heroHighlight').textContent = `${statusText} • ${yc.achieved} dari ${yc.count} Indikator Tercapai`;
    document.getElementById('heroDesc').innerHTML = `<strong>${yc.legal_basis}.</strong> ${yc.description || 'Terbangkan pesawat kertas pada jalur tahun di bawah untuk menjelajahi capaian PK tiap tahun.'}`;

    const openBtn = document.getElementById('heroOpenBtn');
    openBtn.href = `pk_view.php?code=${encodeURIComponent(yc.first_code)}&year=${yc.year}`;
    document.getElementById('heroBtnYear').textContent = yc.year;

    document.getElementById('coralYearLabel').textContent = yc.year;
    document.getElementById('coralScoreVal').textContent = yc.avg_score + '%';
    document.getElementById('coralSubVal').textContent = `${yc.achieved} / ${yc.count} Indikator Memenuhi`;
    document.getElementById('illusCountBadge').textContent = `${yc.count} PK`;

    const topItems = (yc.items || []).slice(0, 3);
    document.getElementById('illusTopList').innerHTML = topItems.map(it => `
        <div class="p-2 rounded-3 bg-light-subtle border">
            <div class="d-flex justify-content-between fs-11 fw-bold mb-1">
                <span>${it.code}</span>
                <span style="color: #f95b3d;">${it.pct}%</span>
            </div>
            <div class="progress" style="height: 5px;">
                <div class="progress-bar" style="width: ${Math.min(100, it.pct)}%; background: #f5a60a;"></div>
            </div>
        </div>
    `).join('');

    // Update Destination Panel
    document.getElementById('destStatusBadge').textContent = statusText;
    document.getElementById('destLegalShort').textContent = yc.legal_basis;
    document.getElementById('destTitle').textContent = yc.title;
    document.getElementById('destDesc').textContent = yc.description || 'Klik salah satu indikator di samping untuk langsung membuka rincian capaian PK.';
    document.getElementById('destScore').textContent = yc.avg_score + '%';
    document.getElementById('destAchieved').textContent = `${yc.achieved} / ${yc.count}`;
    document.getElementById('destPkCount').textContent = yc.count;

    const destBtn = document.getElementById('destOpenBtn');
    destBtn.href = `pk_view.php?code=${encodeURIComponent(yc.first_code)}&year=${yc.year}`;
    destBtn.querySelector('span').textContent = `Buka PK ${yc.year}`;

    document.getElementById('destPkChips').innerHTML = (yc.items || []).map(it => {
        const bg = it.is_met ? 'rgba(16, 185, 129, 0.14)' : (it.pct >= 80 ? 'rgba(249, 91, 61, 0.12)' : 'rgba(148, 163, 184, 0.14)');
        const clr = it.is_met ? '#059669' : (it.pct >= 80 ? '#e24629' : '#64748B');
        const href = `pk_view.php?code=${encodeURIComponent(it.code)}&year=${yc.year}`;
        return `<a href="${href}" class="ck-mini-pk-chip" style="background: ${bg}; color: ${clr};" title="${it.title} (${it.pct}%)">${it.code} · ${it.pct}%</a>`;
    }).join('');
}

function flyToYearIndex(targetIdx) {
    if (targetIdx < 0 || targetIdx >= yearCardsData.length) return;
    if (planeAnimFrame) cancelAnimationFrame(planeAnimFrame);

    const startFrac = currentPathFrac;
    const endFrac = getPathFractionForIndex(targetIdx, yearCardsData.length);
    currentIdx = targetIdx;
    renderWaypoints();

    const duration = 750;
    const startTime = performance.now();

    function step(now) {
        const t = Math.min(1, (now - startTime) / duration);
        // Ease in-out cubic
        const eased = t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2;
        const frac = startFrac + (endFrac - startFrac) * eased;
        currentPathFrac = frac;
        positionPlaneAtFraction(frac, startFrac);

        if (t < 1) {
            planeAnimFrame = requestAnimationFrame(step);
        } else {
            currentPathFrac = endFrac;
            updateSelectedYearUI(yearCardsData[targetIdx]);
        }
    }

    planeAnimFrame = requestAnimationFrame(step);
}

function flyToNextYear() {
    if (yearCardsData.length <= 1) return;
    const nextIdx = (currentIdx + 1) % yearCardsData.length;
    flyToYearIndex(nextIdx);
}

function openCopyYearModal() {
    new bootstrap.Modal(document.getElementById('modalCopyYear')).show();
}

function updateCopyTitles(val) {
    const y = parseInt(val, 10);
    if (y >= 2020) {
        document.getElementById('copyTargetTitle').value = 'Perjanjian Kinerja Tahun ' + y;
        document.getElementById('copyTargetLegal').value = 'Nota Dinas Penetapan PK TA ' + y;
    }
}

function submitCopyYear(e) {
    e.preventDefault();
    const btn = document.getElementById('btnSubmitCopyYear');
    btn.disabled = true;
    btn.innerHTML = '<i class="fa fa-spinner fa-spin me-1"></i> Menyalin...';

    fetch('api/update_pk.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({
            action: 'copy_year',
            source_year: parseInt(document.getElementById('copySourceYear').value, 10),
            target_year: parseInt(document.getElementById('copyTargetYear').value, 10),
            target_title: document.getElementById('copyTargetTitle').value,
            target_legal_basis: document.getElementById('copyTargetLegal').value,
            target_status: document.getElementById('copyTargetStatus').value,
            reset_realization: document.getElementById('copyResetRealization').checked
        })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            window.location.href = 'pk_view.php?code=PK.1&year=' + (data.target_year || document.getElementById('copyTargetYear').value);
        } else {
            alert(data.message || 'Gagal membuat tahun baru.');
            btn.disabled = false;
            btn.innerHTML = '<i class="fa fa-copy me-1"></i> Buat Tahun Baru';
        }
    })
    .catch(() => {
        alert('Terjadi kesalahan koneksi.');
        btn.disabled = false;
        btn.innerHTML = '<i class="fa fa-copy me-1"></i> Buat Tahun Baru';
    });
}

document.addEventListener('DOMContentLoaded', function() {
    currentPathFrac = getPathFractionForIndex(currentIdx, yearCardsData.length);
    renderWaypoints();
    positionPlaneAtFraction(currentPathFrac, 0);
});
</script>
