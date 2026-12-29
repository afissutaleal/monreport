<?php
// pengetahuan_pfr.php — Pusat Pengetahuan & Pembelajaran Pengendali Frekuensi Radio (PFR)
require_once __DIR__ . '/includes/auth.php';
requireAuth();
require_once __DIR__ . '/includes/pfr_knowledge_data.php';
if (file_exists(__DIR__ . '/includes/pfr_knowledge_data_en.php')) {
    require_once __DIR__ . '/includes/pfr_knowledge_data_en.php';
}
if (file_exists(__DIR__ . '/config/ai_config.php')) {
    require_once __DIR__ . '/config/ai_config.php';
}
$hasGeminiKey = defined('GEMINI_API_KEY') && trim((string)GEMINI_API_KEY) !== '';
$isEn = (($_COOKIE['monreport_lang'] ?? 'id') === 'en');

$pdo = getDbConnection();
$currentUser = currentUser();
$selectedYear = function_exists('getActiveAppYear') ? getActiveAppYear() : (int)($_GET['year'] ?? 2026);
$pageTitle = $isEn ? "PFR Knowledge Center" : "Pusat Pengetahuan PFR";
$pageStyles = ['pages/monitoring.css', 'pages/monitoring-workspace.css'];

$categories = ($isEn && function_exists('getPfrKnowledgeCategoriesEn')) ? getPfrKnowledgeCategoriesEn() : getPfrKnowledgeCategories();
$knowledgeItems = ($isEn && function_exists('getPfrKnowledgeItemsEn')) ? getPfrKnowledgeItemsEn() : getPfrKnowledgeItems();

// Today's featured knowledge (synced with daily rotation)
$daysSinceEpoch = (int) floor(strtotime(date('Y-m-d')) / 86400);
$dailyIndex = $daysSinceEpoch % count($knowledgeItems);
$todayKnowledge = $knowledgeItems[$dailyIndex];

// Count per category
$catCounts = ['all' => count($knowledgeItems)];
foreach ($knowledgeItems as $item) {
    $c = $item['cat'];
    $catCounts[$c] = ($catCounts[$c] ?? 0) + 1;
}

require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/nav_header.php';
require_once __DIR__ . '/includes/chatbox.php';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<style>
.pfr-hero {
    background: linear-gradient(135deg, #0b3a2e 0%, #0f6858 55%, #16806c 100%);
    border-radius: 18px;
    padding: 26px 28px;
    color: #ffffff;
    position: relative;
    overflow: hidden;
    box-shadow: 0 14px 32px rgba(11, 58, 46, 0.18);
}

.pfr-hero-wave {
    position: absolute;
    right: -20px;
    top: -20px;
    width: 320px;
    height: 220px;
    opacity: 0.12;
    pointer-events: none;
}

.pfr-progress-pill {
    background: rgba(255, 255, 255, 0.14);
    border: 1px solid rgba(255, 255, 255, 0.22);
    border-radius: 12px;
    padding: 12px 16px;
    backdrop-filter: blur(6px);
}

.pfr-mode-tabs .nav-link {
    border-radius: 10px;
    font-weight: 700;
    font-size: 13px;
    padding: 9px 16px;
    color: var(--mr-muted, #64748b);
    border: 1px solid var(--mr-border, rgba(15, 23, 42, 0.09));
    background: var(--mr-surface, #ffffff);
}

.pfr-mode-tabs .nav-link.active {
    background: #0f6858;
    color: #ffffff;
    border-color: #0f6858;
}

.pfr-cat-pill {
    border: 1px solid var(--mr-border, rgba(15, 23, 42, 0.1));
    background: var(--mr-surface, #ffffff);
    color: var(--mr-ink, #1e293b);
    border-radius: 999px;
    padding: 7px 14px;
    font-size: 12.5px;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 7px;
    transition: all 0.18s ease;
}

.pfr-cat-pill:hover {
    border-color: #0f6858;
    color: #0f6858;
}

.pfr-cat-pill.active {
    background: #0f6858;
    color: #ffffff;
    border-color: #0f6858;
}

.pfr-cat-pill .cnt {
    font-size: 11px;
    padding: 1px 7px;
    border-radius: 999px;
    background: rgba(15, 23, 42, 0.07);
}

.pfr-cat-pill.active .cnt {
    background: rgba(255, 255, 255, 0.22);
    color: #ffffff;
}

.pfr-card {
    background: var(--mr-surface, #ffffff);
    border: 1px solid var(--mr-border, rgba(15, 23, 42, 0.08));
    border-radius: 16px;
    padding: 20px;
    height: 100%;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
}

.pfr-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 12px 28px rgba(15, 104, 88, 0.1);
    border-color: rgba(15, 104, 88, 0.32);
}

.pfr-card-icon {
    width: 42px;
    height: 42px;
    border-radius: 11px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 17px;
    flex-shrink: 0;
}

.pfr-badge-mono {
    font-family: 'JetBrains Mono', monospace;
    font-size: 11px;
    font-weight: 600;
    padding: 3px 9px;
    border-radius: 6px;
    background: rgba(15, 104, 88, 0.09);
    color: #0f6858;
}

[data-theme-version="dark"] .pfr-badge-mono {
    background: rgba(52, 211, 153, 0.14);
    color: #6ee7b7;
}

.pfr-relevance-box {
    background: rgba(245, 183, 22, 0.1);
    border-left: 3px solid #f5b716;
    border-radius: 8px;
    padding: 9px 12px;
    font-size: 12px;
    line-height: 1.5;
    color: var(--mr-ink, #334155);
}

.pfr-learned-chip {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-size: 11px;
    font-weight: 700;
    color: #059669;
    background: rgba(5, 150, 105, 0.12);
    padding: 3px 9px;
    border-radius: 999px;
}

.pfr-quiz-option {
    width: 100%;
    text-align: left;
    padding: 12px 15px;
    border-radius: 10px;
    border: 1.5px solid var(--mr-border, #e2e8f0);
    background: var(--mr-surface, #ffffff);
    color: var(--mr-ink, #0f172a);
    font-size: 13.5px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.15s ease;
    margin-bottom: 9px;
}

.pfr-quiz-option:hover:not(:disabled) {
    border-color: #0f6858;
    background: rgba(15, 104, 88, 0.05);
}

.pfr-quiz-option.is-correct {
    border-color: #10b981;
    background: rgba(16, 185, 129, 0.14);
    color: #065f46;
}

.pfr-quiz-option.is-wrong {
    border-color: #ef4444;
    background: rgba(239, 68, 68, 0.12);
    color: #991b1b;
}

[data-theme-version="dark"] .pfr-quiz-option.is-correct {
    color: #6ee7b7;
}

[data-theme-version="dark"] .pfr-quiz-option.is-wrong {
    color: #fca5a5;
}
</style>

<div class="content-body">
    <div class="container-fluid mws-root" style="--mws-accent: #0f6858; --mws-accent-soft: rgba(15,104,88,0.14);">
        <!-- Breadcrumb -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <ol class="breadcrumb mb-0 fs-12">
                <li class="breadcrumb-item">
                    <a href="index.php?year=<?= (int)$selectedYear ?>" class="text-decoration-none text-muted">
                        <i class="fa-solid fa-house-chimney me-1"></i> Dashboard
                    </a>
                </li>
                <li class="breadcrumb-item active text-dark fw-bold">Pusat Pengetahuan PFR</li>
            </ol>
            <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill fs-11.5">
                <i class="fa-solid fa-graduation-cap me-1"></i> Modul Belajar Mandiri Pengendali Frekuensi Radio
            </span>
        </div>

        <!-- Hero Banner -->
        <div class="pfr-hero mb-4">
            <svg class="pfr-hero-wave" viewBox="0 0 320 220" fill="none">
                <circle cx="230" cy="70" r="45" stroke="#fff" stroke-width="1.5"/>
                <circle cx="230" cy="70" r="85" stroke="#fff" stroke-width="1.2"/>
                <circle cx="230" cy="70" r="130" stroke="#fff" stroke-width="1"/>
                <path d="M10 180 Q 65 130, 120 180 T 230 180 T 340 180" stroke="#fff" stroke-width="2" fill="none"/>
            </svg>
            <div class="row align-items-center g-3 position-relative" style="z-index: 2;">
                <div class="col-lg-8">
                    <div class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill mb-2 fs-11.5 fw-bold" style="background: rgba(245,183,22,0.2); color: #fde68a; border: 1px solid rgba(245,183,22,0.4);">
                        <i class="fa-solid fa-tower-broadcast"></i> <?= $isEn ? 'BALMON SAMARINDA INTERNAL ACADEMY' : 'AKADEMI INTERNAL BALMON SAMARINDA' ?>
                    </div>
                    <h3 class="fw-bold text-white mb-2"><?= $isEn ? 'PFR Knowledge &amp; Regulation Center' : 'Pusat Pengetahuan &amp; Regulasi PFR' ?></h3>
                    <p class="mb-3 fs-13.5" style="color: rgba(235, 248, 243, 0.9); max-width: 700px;">
                        <?= $isEn ? 'Learn radio frequency spectrum fundamentals, national regulations (TASFR, ISR, IPFR, APT Certification), global ITU &amp; WRC provisions, digital infrastructure technologies, and field measurement techniques.' : 'Pelajari dasar spektrum frekuensi radio, regulasi nasional (TASFR, ISR, IPFR, Sertifikasi APT), ketentuan global ITU &amp; WRC, hingga teknologi infrastruktur digital dan teknik pengukuran lapangan.' ?>
                    </p>
                    <div class="d-flex flex-wrap align-items-center gap-2 fs-12">
                        <span class="badge bg-white text-dark px-3 py-2 rounded-pill">
                            <i class="fa-solid fa-book-open text-success me-1"></i> <?= count($knowledgeItems) ?> <?= $isEn ? 'Curated Materials' : 'Materi Terkurasi' ?>
                        </span>
                        <button type="button" class="btn btn-sm btn-warning fw-bold rounded-pill px-3" onclick="openKnowledgeModal('<?= htmlspecialchars($todayKnowledge['id']) ?>')">
                            <i class="fa-solid fa-sparkles me-1"></i> <?= $isEn ? "Today's Insight:" : 'Baca Wawasan Hari Ini:' ?> <?= htmlspecialchars($todayKnowledge['title']) ?>
                        </button>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="pfr-progress-pill">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="fs-12 fw-semibold" style="color: #d1fae5;"><?= $isEn ? 'Your Learning Progress' : 'Progres Belajar Anda' ?></span>
                            <span class="fs-13 fw-bold text-white" id="learnedProgressText">0 / <?= count($knowledgeItems) ?></span>
                        </div>
                        <div class="progress mb-2" style="height: 8px; background: rgba(255,255,255,0.2); border-radius: 999px;">
                            <div class="progress-bar bg-warning" id="learnedProgressBar" role="progressbar" style="width: 0%; border-radius: 999px;"></div>
                        </div>
                        <div class="fs-11" style="color: rgba(255,255,255,0.78);">
                            <?= $isEn ? 'Mark each topic you have mastered inside the reading detail.' : 'Tandai setiap materi yang sudah Anda pahami di dalam detail bacaan.' ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Mode Navigation Tabs -->
        <ul class="nav nav-pills pfr-mode-tabs gap-2 mb-4" id="pfrModeTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="tab-materi" data-bs-toggle="pill" data-bs-target="#pane-materi" type="button" role="tab">
                    <i class="fa-solid fa-book-journal-whills me-1"></i> <?= $isEn ? 'Knowledge Materials' : 'Materi Pengetahuan' ?> (<?= count($knowledgeItems) ?>)
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-referensi" data-bs-toggle="pill" data-bs-target="#pane-referensi" type="button" role="tab">
                    <i class="fa-solid fa-calculator me-1"></i> <?= $isEn ? 'ITU Band Table &amp; Frequency Calculator' : 'Tabel Pita ITU &amp; Kalkulator Frekuensi' ?>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-kuis" data-bs-toggle="pill" data-bs-target="#pane-kuis" type="button" role="tab">
                    <i class="fa-solid fa-circle-question me-1"></i> <?= $isEn ? 'PFR Comprehension Quiz' : 'Kuis Uji Pemahaman PFR' ?>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-ai" data-bs-toggle="pill" data-bs-target="#pane-ai" type="button" role="tab">
                    <i class="fa-solid fa-robot me-1"></i> <?= $isEn ? 'Ask PFR AI Tutor' : 'Tanya AI Tutor PFR' ?>
                </button>
            </li>
        </ul>

        <div class="tab-content">
            <!-- TAB 1: MATERI PENGETAHUAN -->
            <div class="tab-pane fade show active" id="pane-materi" role="tabpanel">
                <!-- Search & Category Filter -->
                <div class="mws-card p-3 mb-4">
                    <div class="row g-3 align-items-center">
                        <div class="col-lg-7">
                            <div class="input-group">
                                <span class="input-group-text bg-transparent"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                                <input type="text" class="form-control" id="knowledgeSearch" placeholder="<?= $isEn ? 'Search topics: WRC, TASFR, BTS, AM/FM, SINPO, Bandwidth...' : 'Cari topik: WRC, TASFR, BTS, AM/FM, SINPO, Bandwidth...' ?>">
                            </div>
                        </div>
                        <div class="col-lg-5">
                            <div class="input-group">
                                <span class="input-group-text bg-transparent"><i class="fa-solid fa-filter text-success"></i></span>
                                <select class="form-select fw-semibold" id="categoryFilterSelect" onchange="filterCategory(this.value)" aria-label="Filter Kategori Materi PFR">
                                    <?php foreach ($categories as $catKey => $catMeta): ?>
                                        <option value="<?= htmlspecialchars($catKey) ?>" <?= $catKey === 'all' ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($catMeta['label']) ?> (<?= (int)($catCounts[$catKey] ?? 0) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Cards Grid -->
                <div class="row g-3" id="knowledgeGrid">
                    <?php foreach ($knowledgeItems as $item):
                        $catColor = $categories[$item['cat']]['color'] ?? '#0f6858';
                    ?>
                        <div class="col-md-6 col-xl-4 knowledge-col"
                             data-cat="<?= htmlspecialchars($item['cat']) ?>"
                             data-search="<?= htmlspecialchars(strtolower($item['title'] . ' ' . $item['summary'] . ' ' . $item['category'] . ' ' . $item['badge'] . ' ' . $item['relevance'])) ?>">
                            <div class="pfr-card">
                                <div>
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="pfr-card-icon" style="background: <?= $catColor ?>1a; color: <?= $catColor ?>;">
                                                <i class="fa-solid <?= htmlspecialchars($item['icon']) ?>"></i>
                                            </div>
                                            <div>
                                                <div class="fs-11 fw-bold text-uppercase" style="color: <?= $catColor ?>; letter-spacing: 0.04em;">
                                                    <?= htmlspecialchars($item['category']) ?>
                                                </div>
                                                <span class="pfr-badge-mono"><?= htmlspecialchars($item['badge']) ?></span>
                                            </div>
                                        </div>
                                        <span class="pfr-learned-chip d-none" id="learnedBadge_<?= htmlspecialchars($item['id']) ?>">
                                            <i class="fa-solid fa-check-circle"></i> <?= $isEn ? 'Learned' : 'Dipelajari' ?>
                                        </span>
                                    </div>

                                    <h5 class="fw-bold mb-2 fs-15.5" style="color: var(--mr-ink, #0f172a); line-height: 1.38;">
                                        <?= htmlspecialchars($item['title']) ?>
                                    </h5>
                                    <p class="text-muted fs-13 mb-3" style="line-height: 1.6;">
                                        <?= htmlspecialchars($item['summary']) ?>
                                    </p>
                                </div>

                                <div>
                                    <div class="pfr-relevance-box mb-3">
                                        <strong><?= $isEn ? 'PFR Relevance:' : 'Relevansi PFR:' ?></strong> <?= htmlspecialchars($item['relevance']) ?>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                        <span class="fs-11 text-muted text-truncate me-2" title="<?= htmlspecialchars($item['reference']) ?>">
                                            <i class="fa-solid fa-bookmark me-1"></i><?= htmlspecialchars($item['reference']) ?>
                                        </span>
                                        <button type="button" class="btn btn-sm btn-outline-success fw-bold rounded-pill px-3 flex-shrink-0" onclick="openKnowledgeModal('<?= htmlspecialchars($item['id']) ?>')">
                                            <?= $isEn ? 'Read More' : 'Baca Lengkap' ?> <i class="fa-solid fa-arrow-right ms-1"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div id="emptySearchState" class="text-center py-5 d-none">
                    <i class="fa-solid fa-magnifying-glass fa-2x text-muted mb-2"></i>
                    <h6 class="fw-bold"><?= $isEn ? 'No materials found' : 'Materi tidak ditemukan' ?></h6>
                    <p class="text-muted fs-13"><?= $isEn ? 'Try another keyword or select "All Materials".' : 'Coba kata kunci lain atau pilih kategori "Semua Materi".' ?></p>
                </div>
            </div>

            <!-- TAB 2: TABEL PITA ITU & KALKULATOR FREKUENSI -->
            <div class="tab-pane fade" id="pane-referensi" role="tabpanel">
                <div class="row g-3">
                    <!-- Quick Wavelength Calculator -->
                    <div class="col-lg-5">
                        <div class="mws-card p-4 h-100">
                            <h5 class="fw-bold mb-1"><i class="fa-solid fa-calculator text-success me-2"></i><?= $isEn ? 'Frequency &amp; Wavelength Calculator' : 'Kalkulator Frekuensi &amp; Panjang Gelombang' ?></h5>
                            <p class="text-muted fs-12.5 mb-3"><?= $isEn ? 'Quickly calculate wavelength (&lambda; = c / f), quarter-wave antenna (&lambda;/4), and ITU band classification.' : 'Hitung cepat panjang gelombang (&lambda; = c / f), seperempat panjang gelombang antena (&lambda;/4), dan klasifikasi pita ITU.' ?></p>

                            <div class="mb-3">
                                <label class="form-label fs-12 fw-bold"><?= $isEn ? 'Enter Frequency' : 'Masukkan Frekuensi' ?></label>
                                <div class="input-group">
                                    <input type="number" step="any" class="form-control" id="calcFreqInput" value="98.5" oninput="calculateWavelength()">
                                    <select class="form-select" id="calcUnitSelect" style="max-width: 110px;" onchange="calculateWavelength()">
                                        <option value="1e3">kHz</option>
                                        <option value="1e6" selected>MHz</option>
                                        <option value="1e9">GHz</option>
                                    </select>
                                </div>
                            </div>

                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <div class="p-3 rounded-3 border bg-light-subtle">
                                        <div class="fs-11 text-muted fw-semibold"><?= $isEn ? 'Wavelength (&lambda;)' : 'Panjang Gelombang (&lambda;)' ?></div>
                                        <div class="fs-16 fw-bold font-monospace text-success" id="resLambda">3.04 m</div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="p-3 rounded-3 border bg-light-subtle">
                                        <div class="fs-11 text-muted fw-semibold"><?= $isEn ? '&lambda;/4 Antenna (Monopole)' : 'Antena &lambda;/4 (Monopole)' ?></div>
                                        <div class="fs-16 fw-bold font-monospace text-primary" id="resQuarter">76.1 cm</div>
                                    </div>
                                </div>
                            </div>

                            <div class="p-3 rounded-3 border" style="background: rgba(15, 104, 88, 0.06);">
                                <div class="fs-11 text-muted fw-semibold"><?= $isEn ? 'ITU Band Classification' : 'Klasifikasi Pita ITU' ?></div>
                                <div class="fs-14 fw-bold" id="resBandInfo">VHF (Very High Frequency • 30–300 MHz)</div>
                            </div>

                            <hr class="my-3">
                            <h6 class="fw-bold fs-13 mb-2"><?= $isEn ? 'Popular Band Presets:' : 'Contoh Cepat Pita Populer:' ?></h6>
                            <div class="d-flex flex-wrap gap-1">
                                <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill" onclick="setCalcFreq(7.05, '1e6')">7.05 MHz (HF)</button>
                                <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill" onclick="setCalcFreq(98.5, '1e6')">98.5 MHz (FM)</button>
                                <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill" onclick="setCalcFreq(121.5, '1e6')">121.5 MHz (Airband)</button>
                                <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill" onclick="setCalcFreq(1800, '1e6')">1800 MHz (LTE)</button>
                                <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill" onclick="setCalcFreq(15, '1e9')">15 GHz (Microwave)</button>
                            </div>
                        </div>
                    </div>

                    <!-- ITU Frequency Bands Table -->
                    <div class="col-lg-7">
                        <div class="mws-card p-4 h-100">
                            <h5 class="fw-bold mb-1"><i class="fa-solid fa-table-list text-primary me-2"></i><?= $isEn ? 'Radio Frequency Spectrum Band Classification (ITU)' : 'Klasifikasi Pita Spektrum Frekuensi Radio (ITU)' ?></h5>
                            <p class="text-muted fs-12.5 mb-3"><?= $isEn ? 'Standard band naming reference based on ITU Radio Regulations Article 2.' : 'Acuan standar penamaan pita frekuensi berdasarkan ITU Radio Regulations Article 2.' ?></p>
                            <div class="table-responsive">
                                <table class="table table-sm table-hover align-middle fs-12.5 mb-0">
                                    <thead>
                                        <tr>
                                            <th><?= $isEn ? 'Band' : 'Pita' ?></th>
                                            <th><?= $isEn ? 'Abbr.' : 'Singkatan' ?></th>
                                            <th><?= $isEn ? 'Frequency Range' : 'Rentang Frekuensi' ?></th>
                                            <th><?= $isEn ? 'Example Usage in Indonesia' : 'Contoh Pemanfaatan di Indonesia' ?></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr><td>Band 4</td><td><strong>VLF</strong></td><td class="font-monospace">3 – 30 kHz</td><td><?= $isEn ? 'Submarine maritime navigation, time signals' : 'Navigasi maritim bawah air, standar waktu' ?></td></tr>
                                        <tr><td>Band 5</td><td><strong>LF</strong></td><td class="font-monospace">30 – 300 kHz</td><td><?= $isEn ? 'Navigation radio beacons (NDB), maritime' : 'Radio beacon navigasi (NDB), maritim' ?></td></tr>
                                        <tr><td>Band 6</td><td><strong>MF</strong></td><td class="font-monospace">300 – 3000 kHz</td><td><?= $isEn ? 'AM broadcast, maritime 2182 kHz, NDB' : 'Siaran AM, maritim 2182 kHz, NDB' ?></td></tr>
                                        <tr><td>Band 7</td><td><strong>HF</strong></td><td class="font-monospace">3 – 30 MHz</td><td><?= $isEn ? 'Long-range maritime, aviation, amateur radio' : 'Komunikasi jarak jauh maritim, penerbangan, amatir radio' ?></td></tr>
                                        <tr><td>Band 8</td><td><strong>VHF</strong></td><td class="font-monospace">30 – 300 MHz</td><td><?= $isEn ? 'FM Radio (87.5–108 MHz), Airband (108–137 MHz), VHF Marine' : 'Radio FM (87,5–108 MHz), Airband (108–137 MHz), VHF Marine' ?></td></tr>
                                        <tr><td>Band 9</td><td><strong>UHF</strong></td><td class="font-monospace">300 – 3000 MHz</td><td><?= $isEn ? 'DVB-T2 Digital TV, 4G/5G Cellular (700–2600 MHz), Wi-Fi 2.4 GHz' : 'TV Digital DVB-T2, Seluler 4G/5G (700–2600 MHz), Wi-Fi 2,4 GHz' ?></td></tr>
                                        <tr><td>Band 10</td><td><strong>SHF</strong></td><td class="font-monospace">3 – 30 GHz</td><td><?= $isEn ? 'Microwave Link, C/Ku/Ka-Band Satellite, Wi-Fi 5/6 GHz, Radar' : 'Microwave Link, Satelit C/Ku/Ka-Band, Wi-Fi 5/6 GHz, Radar' ?></td></tr>
                                        <tr><td>Band 11</td><td><strong>EHF</strong></td><td class="font-monospace">30 – 300 GHz</td><td><?= $isEn ? 'E-Band Microwave (70/80 GHz), 5G mmWave' : 'Microwave E-Band (70/80 GHz), 5G mmWave' ?></td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 3: KUIS UJI PEMAHAMAN PFR -->
            <div class="tab-pane fade" id="pane-kuis" role="tabpanel">
                <div class="row justify-content-center">
                    <div class="col-lg-8">
                        <div class="mws-card p-4" id="quizContainer">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <span class="badge bg-success-subtle text-success rounded-pill px-3 py-1 fs-11.5 fw-bold" id="quizProgressBadge"><?= $isEn ? 'Question 1 of 6' : 'Soal 1 dari 6' ?></span>
                                </div>
                                <div class="fs-13 fw-bold text-success" id="quizScoreBadge"><?= $isEn ? 'Score: 0' : 'Skor: 0' ?></div>
                            </div>

                            <h5 class="fw-bold mb-3" id="quizQuestionText" style="line-height: 1.45;"><?= $isEn ? 'Loading question...' : 'Memuat soal...' ?></h5>
                            <div id="quizOptionsBox"></div>
                            <div class="alert d-none mt-3 fs-13" id="quizFeedbackBox"></div>

                            <div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top">
                                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" onclick="resetQuiz()">
                                    <i class="fa-solid fa-rotate-right me-1"></i> <?= $isEn ? 'Restart Quiz' : 'Ulangi Kuis' ?>
                                </button>
                                <button type="button" class="btn btn-sm btn-success rounded-pill px-4 fw-bold d-none" id="quizNextBtn" onclick="nextQuizQuestion()">
                                    <?= $isEn ? 'Next Question' : 'Soal Berikutnya' ?> <i class="fa-solid fa-arrow-right ms-1"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 4: TANYA AI TUTOR PFR (HYBRID) -->
            <div class="tab-pane fade" id="pane-ai" role="tabpanel">
                <div class="row justify-content-center">
                    <div class="col-lg-10">
                        <div class="mws-card p-4">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-3 mb-3 border-bottom">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="pfr-card-icon" style="background: rgba(15,104,88,0.12); color: #0f6858;">
                                        <i class="fa-solid fa-robot"></i>
                                    </div>
                                    <div>
                                        <h5 class="fw-bold mb-0"><?= $isEn ? 'PFR AI Tutor (Hybrid Mode)' : 'AI Tutor PFR (Mode Hybrid)' ?></h5>
                                        <div class="fs-12 text-muted"><?= $isEn ? 'Ask about ITU regulations, WRC, TASFR, AM/FM, OBW, SINPO, or field techniques.' : 'Tanyakan materi regulasi ITU, WRC, TASFR, AM/FM, OBW, SINPO, atau teknis lapangan.' ?></div>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge rounded-pill px-3 py-2 fs-11 fw-bold <?= $hasGeminiKey ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-dark' ?>" id="aiModeBadge">
                                        <i class="fa-solid <?= $hasGeminiKey ? 'fa-sparkles' : 'fa-microchip' ?> me-1"></i>
                                        <?= $hasGeminiKey ? ($isEn ? 'Gemini AI Active' : 'Gemini AI Aktif') : ($isEn ? 'Local Mode Active (Offline Ready)' : 'Mode Lokal Aktif (Siap Offline)') ?>
                                    </span>
                                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" onclick="clearAiChat()">
                                        <i class="fa-solid fa-trash-can me-1"></i> <?= $isEn ? 'Clear' : 'Bersihkan' ?>
                                    </button>
                                </div>
                            </div>

                            <?php if (!$hasGeminiKey): ?>
                                <div class="alert alert-info py-2 px-3 fs-12 mb-3">
                                    <i class="fa-solid fa-circle-info me-1"></i>
                                    <?= $isEn ? 'Currently running with the <strong>Local Knowledge Assistant</strong> (no API key). To enable full generative responses from Gemini AI, set <code>GEMINI_API_KEY</code> in <code>config/ai_config.php</code>.' : 'Saat ini berjalan dengan <strong>Asisten Pengetahuan Lokal</strong> (tanpa API Key). Untuk mengaktifkan jawaban generatif penuh dari Gemini AI, isi <code>GEMINI_API_KEY</code> di <code>config/ai_config.php</code>.' ?>
                                </div>
                            <?php endif; ?>

                            <!-- Suggested Prompts -->
                            <div class="mb-3">
                                <div class="fs-11 fw-bold text-uppercase text-muted mb-2"><?= $isEn ? 'Quick Sample Questions:' : 'Contoh Pertanyaan Cepat:' ?></div>
                                <div class="d-flex flex-wrap gap-2">
                                    <button type="button" class="btn btn-xs btn-outline-success rounded-pill px-3 py-1" onclick="askPresetQuestion('Apa perbedaan OBW 99% dan metode -26 dB saat mengukur bandwidth?')"><?= $isEn ? 'OBW 99% vs -26 dB' : 'Beda OBW 99% &amp; -26 dB' ?></button>
                                    <button type="button" class="btn btn-xs btn-outline-success rounded-pill px-3 py-1" onclick="askPresetQuestion('Jelaskan arti kode SINPO dalam monitoring radio')"><?= $isEn ? 'SINPO Code' : 'Kode SINPO' ?></button>
                                    <button type="button" class="btn btn-xs btn-outline-success rounded-pill px-3 py-1" onclick="askPresetQuestion('Apa arti kelas stasiun FX, FB, ML, dan BC di ITU Regulation?')"><?= $isEn ? 'ITU Station Classes' : 'Kelas Stasiun ITU' ?></button>
                                    <button type="button" class="btn btn-xs btn-outline-success rounded-pill px-3 py-1" onclick="askPresetQuestion('Mengapa komunikasi Airband memakai modulasi AM bukan FM?')"><?= $isEn ? 'Why Airband Uses AM?' : 'Mengapa Airband Pakai AM?' ?></button>
                                    <button type="button" class="btn btn-xs btn-outline-success rounded-pill px-3 py-1" onclick="askPresetQuestion('Apa fungsi WRC dan hubungannya dengan TASFR?')"><?= $isEn ? 'WRC &amp; TASFR Role' : 'Fungsi WRC &amp; TASFR' ?></button>
                                </div>
                            </div>

                            <!-- Chat Messages Box -->
                            <div id="aiChatMessages" class="p-3 rounded-3 border bg-light-subtle mb-3" style="height: 360px; overflow-y: auto;">
                                <div class="d-flex gap-2 mb-3">
                                    <div class="pfr-card-icon flex-shrink-0" style="width: 34px; height: 34px; font-size: 14px; background: #0f6858; color: #fff;">
                                        <i class="fa-solid fa-robot"></i>
                                    </div>
                                    <div class="p-3 rounded-3 border bg-white text-dark fs-13" style="max-width: 85%; line-height: 1.6;">
                                        <?= $isEn ? 'Hello! I am <strong>PFR AI Tutor</strong>. Ask me anything about spectrum regulations, ITU Radio Regulations, WRC, AM/FM, bandwidth measurement, SINPO, station classes, or field monitoring techniques.' : 'Halo! Saya <strong>AI Tutor PFR</strong>. Silakan ajukan pertanyaan seputar regulasi spektrum, ITU Radio Regulations, WRC, AM/FM, pengukuran bandwidth, SINPO, kelas stasiun, atau teknis monitoring lapangan.' ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Input Form -->
                            <form id="aiTutorForm" onsubmit="submitAiQuestion(event)" class="d-flex gap-2">
                                <input type="text" class="form-control" id="aiQuestionInput" placeholder="<?= $isEn ? 'Type your question here...' : 'Ketik pertanyaan Anda di sini...' ?>" autocomplete="off" required>
                                <button type="submit" class="btn btn-success fw-bold px-4 rounded-pill flex-shrink-0" id="aiSendBtn">
                                    <i class="fa-solid fa-paper-plane me-1"></i> <?= $isEn ? 'Send' : 'Kirim' ?>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Detail Materi -->
<div class="modal fade" id="knowledgeDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            <div class="modal-header border-bottom px-4 py-3">
                <div>
                    <span class="badge bg-success-subtle text-success rounded-pill mb-1" id="modalCategoryLabel"><?= $isEn ? 'Category' : 'Kategori' ?></span>
                    <span class="pfr-badge-mono ms-1" id="modalBadgeLabel">Badge</span>
                    <h5 class="modal-title fw-bold mt-1" id="modalTitleLabel"><?= $isEn ? 'Topic Title' : 'Judul Materi' ?></h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?= $isEn ? 'Close' : 'Tutup' ?>"></button>
            </div>
            <div class="modal-body px-4 py-3">
                <div id="modalDetailsParagraphs" class="fs-14" style="line-height: 1.7;"></div>

                <div class="mt-3 p-3 rounded-3 border bg-light-subtle">
                    <h6 class="fw-bold fs-13 mb-2"><i class="fa-solid fa-list-check text-success me-2"></i><?= $isEn ? 'Key Takeaways for PFR' : 'Poin Penting untuk PFR' ?></h6>
                    <ul class="mb-0 ps-3 fs-13" id="modalKeyPoints" style="line-height: 1.65;"></ul>
                </div>

                <div class="pfr-relevance-box mt-3">
                    <strong><?= $isEn ? 'PFR Field Implementation:' : 'Implementasi Tugas PFR:' ?></strong> <span id="modalRelevanceText"></span>
                </div>

                <div class="mt-3 fs-12 text-muted">
                    <i class="fa-solid fa-scale-balanced me-1"></i> <strong><?= $isEn ? 'Legal Basis / Reference:' : 'Dasar Hukum / Referensi:' ?></strong> <span id="modalRefText"></span>
                </div>
            </div>
            <div class="modal-footer border-top px-4 py-3 d-flex justify-content-between">
                <button type="button" class="btn btn-outline-success rounded-pill px-3 fw-bold" id="modalToggleLearnedBtn" onclick="toggleCurrentLearned()">
                    <i class="fa-regular fa-circle-check me-1"></i> <?= $isEn ? 'Mark as Learned' : 'Tandai Sudah Dipelajari' ?>
                </button>
                <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal"><?= $isEn ? 'Close' : 'Tutup' ?></button>
            </div>
        </div>
    </div>
</div>

<script>
const pfrItems = <?= json_encode($knowledgeItems, JSON_UNESCAPED_UNICODE) ?>;
const pfrItemMap = {};
pfrItems.forEach(it => pfrItemMap[it.id] = it);

let activeCategory = 'all';
let currentModalItemId = null;

function getLearnedSet() {
    try {
        const raw = localStorage.getItem('monreport_pfr_learned_ids');
        return new Set(raw ? JSON.parse(raw) : []);
    } catch (e) {
        return new Set();
    }
}

function saveLearnedSet(setObj) {
    try {
        localStorage.setItem('monreport_pfr_learned_ids', JSON.stringify(Array.from(setObj)));
    } catch (e) {}
}

function refreshLearnedUI() {
    const learned = getLearnedSet();
    pfrItems.forEach(it => {
        const badge = document.getElementById('learnedBadge_' + it.id);
        if (badge) {
            badge.classList.toggle('d-none', !learned.has(it.id));
        }
    });
    const count = learned.size;
    const total = pfrItems.length;
    const pct = total > 0 ? Math.round((count / total) * 100) : 0;
    const txt = document.getElementById('learnedProgressText');
    const bar = document.getElementById('learnedProgressBar');
    if (txt) txt.textContent = count + ' / ' + total;
    if (bar) bar.style.width = pct + '%';
}

function filterCategory(cat) {
    activeCategory = cat || 'all';
    const sel = document.getElementById('categoryFilterSelect');
    if (sel && sel.value !== activeCategory) {
        sel.value = activeCategory;
    }
    applyKnowledgeFilter();
}

function applyKnowledgeFilter() {
    const query = (document.getElementById('knowledgeSearch')?.value || '').trim().toLowerCase();
    let visibleCount = 0;
    document.querySelectorAll('.knowledge-col').forEach(col => {
        const matchCat = (activeCategory === 'all' || col.dataset.cat === activeCategory);
        const matchSearch = (!query || (col.dataset.search || '').includes(query));
        const show = matchCat && matchSearch;
        col.style.display = show ? '' : 'none';
        if (show) visibleCount++;
    });
    const emptyEl = document.getElementById('emptySearchState');
    if (emptyEl) emptyEl.classList.toggle('d-none', visibleCount > 0);
}

document.getElementById('knowledgeSearch')?.addEventListener('input', applyKnowledgeFilter);

function openKnowledgeModal(id) {
    const item = pfrItemMap[id];
    if (!item) return;
    currentModalItemId = id;

    document.getElementById('modalCategoryLabel').textContent = item.category;
    document.getElementById('modalBadgeLabel').textContent = item.badge;
    document.getElementById('modalTitleLabel').textContent = item.title;
    document.getElementById('modalRelevanceText').textContent = item.relevance;
    document.getElementById('modalRefText').textContent = item.reference;

    const detailsBox = document.getElementById('modalDetailsParagraphs');
    detailsBox.innerHTML = (item.details || []).map(p => `<p class="mb-2">${p}</p>`).join('');

    const kpBox = document.getElementById('modalKeyPoints');
    kpBox.innerHTML = (item.key_points || []).map(k => `<li class="mb-1">${k}</li>`).join('');

    updateModalLearnedBtn();
    const modalEl = document.getElementById('knowledgeDetailModal');
    if (modalEl && typeof bootstrap !== 'undefined') {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
}

function updateModalLearnedBtn() {
    const btn = document.getElementById('modalToggleLearnedBtn');
    if (!btn || !currentModalItemId) return;
    const isLearned = getLearnedSet().has(currentModalItemId);
    if (isLearned) {
        btn.className = 'btn btn-success rounded-pill px-3 fw-bold';
        btn.innerHTML = '<i class="fa-solid fa-circle-check me-1"></i> Sudah Dipelajari';
    } else {
        btn.className = 'btn btn-outline-success rounded-pill px-3 fw-bold';
        btn.innerHTML = '<i class="fa-regular fa-circle-check me-1"></i> Tandai Sudah Dipelajari';
    }
}

function toggleCurrentLearned() {
    if (!currentModalItemId) return;
    const setObj = getLearnedSet();
    if (setObj.has(currentModalItemId)) {
        setObj.delete(currentModalItemId);
    } else {
        setObj.add(currentModalItemId);
    }
    saveLearnedSet(setObj);
    updateModalLearnedBtn();
    refreshLearnedUI();
}

// Wavelength Calculator
function setCalcFreq(val, mult) {
    document.getElementById('calcFreqInput').value = val;
    document.getElementById('calcUnitSelect').value = mult;
    calculateWavelength();
}

function calculateWavelength() {
    const val = parseFloat(document.getElementById('calcFreqInput').value);
    const mult = parseFloat(document.getElementById('calcUnitSelect').value);
    const resL = document.getElementById('resLambda');
    const resQ = document.getElementById('resQuarter');
    const resB = document.getElementById('resBandInfo');

    if (!val || val <= 0) {
        resL.textContent = '-';
        resQ.textContent = '-';
        resB.textContent = 'Masukkan frekuensi positif';
        return;
    }

    const freqHz = val * mult;
    const c = 299792458; // m/s
    const lambda = c / freqHz;
    const quarter = lambda / 4;

    const fmtLen = (m) => {
        if (m >= 1000) return (m / 1000).toFixed(2) + ' km';
        if (m >= 1) return m.toFixed(2) + ' m';
        if (m >= 0.01) return (m * 100).toFixed(2) + ' cm';
        return (m * 1000).toFixed(2) + ' mm';
    };

    resL.textContent = fmtLen(lambda);
    resQ.textContent = fmtLen(quarter);

    let band = 'Di luar rentang standar (3 kHz – 300 GHz)';
    if (freqHz >= 3e3 && freqHz < 30e3) band = 'VLF (Very Low Frequency • 3–30 kHz)';
    else if (freqHz >= 30e3 && freqHz < 300e3) band = 'LF (Low Frequency • 30–300 kHz)';
    else if (freqHz >= 300e3 && freqHz < 3e6) band = 'MF (Medium Frequency • 300–3000 kHz)';
    else if (freqHz >= 3e6 && freqHz < 30e6) band = 'HF (High Frequency • 3–30 MHz)';
    else if (freqHz >= 30e6 && freqHz < 300e6) band = 'VHF (Very High Frequency • 30–300 MHz)';
    else if (freqHz >= 300e6 && freqHz < 3e9) band = 'UHF (Ultra High Frequency • 300–3000 MHz)';
    else if (freqHz >= 3e9 && freqHz < 30e9) band = 'SHF (Super High Frequency • 3–30 GHz)';
    else if (freqHz >= 30e9 && freqHz <= 300e9) band = 'EHF (Extremely High Frequency • 30–300 GHz)';
    resB.textContent = band;
}

// Mini Quiz PFR
const isEnLang = <?= $isEn ? 'true' : 'false' ?>;
const pfrQuizData = isEnLang ? [
    {
        q: 'Which ITU frequency allocation region does Indonesia belong to?',
        options: ['ITU Region 1', 'ITU Region 2', 'ITU Region 3', 'ITU Region 4'],
        answer: 2,
        explain: 'Indonesia is located in ITU Region 3, which covers the Asia-Pacific region.'
    },
    {
        q: 'The 108 – 137 MHz band with highest Safety of Life protection priority is used for which service?',
        options: ['FM Radio Broadcasting', 'Aeronautical Navigation & Communication (Airband)', 'DVB-T2 Digital Television', 'LoRaWAN Communications'],
        answer: 1,
        explain: '108–117.975 MHz is used for aeronautical navigation (VOR/ILS) and 118–137 MHz for pilot–ATC voice communications.'
    },
    {
        q: 'What is the global conference held by the ITU every 3–4 years to revise the Radio Regulations called?',
        options: ['WRC (World Radiocommunication Conference)', 'TASFR Summit', 'ASEAN Postel Forum', 'ITU-T Plenipotentiary'],
        answer: 0,
        explain: 'WRC (World Radiocommunication Conference) is the official ITU-R forum for updating the Radio Regulations globally.'
    },
    {
        q: 'In the emission class notation "200KF8E" for Stereo FM Radio, what does "200K" indicate?',
        options: ['200 Watt transmit power', '200 MHz center frequency', '200 kHz necessary bandwidth', '200 km coverage range'],
        answer: 2,
        explain: 'The first four characters of an ITU emission code always indicate the necessary bandwidth (200K = 200 kHz).'
    },
    {
        q: 'The 700 MHz band (Digital Dividend) used for 4G/5G expansion in Indonesia was freed by transitioning which service?',
        options: ['Point-to-Point Microwave Link', 'Analog TV to Digital TV Migration (ASO)', 'HF Broadcast Radio', 'C-Band Satellite Earth Station'],
        answer: 1,
        explain: 'Analog Switch Off (ASO) and migration to DVB-T2 freed the 700 MHz band for mobile broadband services.'
    },
    {
        q: 'Which Direction Finding method uses signal arrival time differences across at least 3 GPS-synchronized sensors?',
        options: ['TDOA (Time Difference of Arrival)', 'FDD (Frequency Division Duplex)', 'ERP (Effective Radiated Power)', 'XPIC (Cross-Polarization)'],
        answer: 0,
        explain: 'TDOA computes arrival time differences between sensors to determine the transmitter coordinates.'
    }
] : [
    {
        q: 'Indonesia termasuk dalam wilayah alokasi frekuensi ITU mana?',
        options: ['ITU Region 1', 'ITU Region 2', 'ITU Region 3', 'ITU Region 4'],
        answer: 2,
        explain: 'Indonesia berada di ITU Region 3 yang mencakup wilayah Asia-Pasifik.'
    },
    {
        q: 'Pita frekuensi 108 – 137 MHz yang memiliki prioritas proteksi keselamatan jiwa (Safety of Life) digunakan untuk dinas apa?',
        options: ['Siaran Radio FM', 'Navigasi & Komunikasi Penerbangan (Airband)', 'Televisi Digital DVB-T2', 'Komunikasi LoRaWAN'],
        answer: 1,
        explain: '108–117,975 MHz digunakan untuk navigasi penerbangan (VOR/ILS) dan 118–137 MHz untuk komunikasi suara pilot–ATC.'
    },
    {
        q: 'Konferensi tingkat dunia yang diselenggarakan ITU setiap 3–4 tahun untuk merevisi Radio Regulations disebut?',
        options: ['WRC (World Radiocommunication Conference)', 'TASFR Summit', 'ASEAN Postel Forum', 'ITU-T Plenipotentiary'],
        answer: 0,
        explain: 'WRC (World Radiocommunication Conference) adalah forum resmi ITU-R untuk memperbarui Radio Regulations secara global.'
    },
    {
        q: 'Pada notasi kelas emisi "200KF8E" untuk siaran Radio FM Stereo, angka "200K" menunjukkan apa?',
        options: ['Daya pancar 200 Watt', 'Frekuensi tengah 200 MHz', 'Lebar pita (bandwidth) 200 kHz', 'Jarak jangkau 200 km'],
        answer: 2,
        explain: 'Empat karakter pertama pada kode emisi ITU selalu menyatakan necessary bandwidth (200K = 200 kHz).'
    },
    {
        q: 'Pita 700 MHz (Digital Dividend) yang digunakan untuk perluasan 4G/5G di Indonesia berasal dari penataan ulang layanan apa?',
        options: ['Microwave Link Point-to-Point', 'Migrasi TV Analog ke TV Digital (ASO)', 'Radio Siaran HF', 'Stasiun Bumi Satelit C-Band'],
        answer: 1,
        explain: 'Penghentian siaran TV analog (ASO) dan migrasi ke DVB-T2 membebaskan pita 700 MHz untuk layanan broadband seluler.'
    },
    {
        q: 'Metode pelacakan sumber sinyal (Direction Finding) yang memanfaatkan selisih waktu tiba sinyal di minimal 3 sensor tersinkronisasi GPS adalah?',
        options: ['TDOA (Time Difference of Arrival)', 'FDD (Frequency Division Duplex)', 'ERP (Effective Radiated Power)', 'XPIC (Cross-Polarization)'],
        answer: 0,
        explain: 'TDOA menghitung perbedaan waktu kedatangan sinyal antar-sensor untuk menentukan koordinat sumber pemancar.'
    }
];

let quizIdx = 0;
let quizScore = 0;
let quizAnswered = false;

function renderQuizQuestion() {
    const item = pfrQuizData[quizIdx];
    const badge = document.getElementById('quizProgressBadge');
    const qText = document.getElementById('quizQuestionText');
    const optBox = document.getElementById('quizOptionsBox');
    const fbBox = document.getElementById('quizFeedbackBox');
    const nextBtn = document.getElementById('quizNextBtn');

    quizAnswered = false;
    badge.textContent = isEnLang ? `Question ${quizIdx + 1} of ${pfrQuizData.length}` : `Soal ${quizIdx + 1} dari ${pfrQuizData.length}`;
    document.getElementById('quizScoreBadge').textContent = (isEnLang ? 'Score: ' : 'Skor: ') + quizScore;
    qText.textContent = item.q;
    fbBox.className = 'alert d-none mt-3 fs-13';
    nextBtn.classList.add('d-none');

    optBox.innerHTML = item.options.map((opt, idx) =>
        `<button type="button" class="pfr-quiz-option" onclick="selectQuizOption(${idx}, this)">${String.fromCharCode(65 + idx)}. ${opt}</button>`
    ).join('');
}

function selectQuizOption(idx, btn) {
    if (quizAnswered) return;
    quizAnswered = true;
    const item = pfrQuizData[quizIdx];
    const buttons = document.querySelectorAll('#quizOptionsBox .pfr-quiz-option');
    buttons.forEach((b, i) => {
        b.disabled = true;
        if (i === item.answer) b.classList.add('is-correct');
    });

    const fbBox = document.getElementById('quizFeedbackBox');
    if (idx === item.answer) {
        quizScore++;
        fbBox.className = 'alert alert-success mt-3 fs-13';
        fbBox.innerHTML = `<strong><i class="fa-solid fa-circle-check me-1"></i>${isEnLang ? 'Correct!' : 'Benar!'}</strong> ${item.explain}`;
    } else {
        btn.classList.add('is-wrong');
        fbBox.className = 'alert alert-danger mt-3 fs-13';
        fbBox.innerHTML = `<strong><i class="fa-solid fa-circle-xmark me-1"></i>${isEnLang ? 'Not quite right.' : 'Kurang tepat.'}</strong> ${item.explain}`;
    }

    document.getElementById('quizScoreBadge').textContent = (isEnLang ? 'Score: ' : 'Skor: ') + quizScore;
    const nextBtn = document.getElementById('quizNextBtn');
    nextBtn.textContent = (quizIdx + 1 < pfrQuizData.length)
        ? (isEnLang ? 'Next Question' : 'Soal Berikutnya')
        : (isEnLang ? 'View Final Result' : 'Lihat Hasil Akhir');
    nextBtn.classList.remove('d-none');
}

function nextQuizQuestion() {
    if (quizIdx + 1 < pfrQuizData.length) {
        quizIdx++;
        renderQuizQuestion();
    } else {
        const pct = Math.round((quizScore / pfrQuizData.length) * 100);
        document.getElementById('quizQuestionText').textContent = isEnLang
            ? `Quiz Completed! Your Score: ${quizScore} / ${pfrQuizData.length} (${pct}%)`
            : `Kuis Selesai! Nilai Anda: ${quizScore} / ${pfrQuizData.length} (${pct}%)`;
        document.getElementById('quizOptionsBox').innerHTML = `
            <div class="p-4 text-center rounded-3 border bg-light-subtle">
                <i class="fa-solid fa-award fa-3x text-warning mb-2"></i>
                <p class="mb-0 fs-14 fw-semibold">${pct >= 80
                    ? (isEnLang ? 'Excellent! Your understanding of PFR regulations and engineering is outstanding.' : 'Luar biasa! Pemahaman regulasi dan teknis PFR Anda sangat baik.')
                    : (isEnLang ? 'Keep reviewing the Knowledge Materials tab to deepen your PFR expertise.' : 'Terus pelajari materi di tab Pengetahuan untuk memperdalam wawasan PFR.')}</p>
            </div>
        `;
        document.getElementById('quizFeedbackBox').classList.add('d-none');
        document.getElementById('quizNextBtn').classList.add('d-none');
    }
}

function resetQuiz() {
    quizIdx = 0;
    quizScore = 0;
    renderQuizQuestion();
}

// Hybrid AI Tutor Chat
let aiChatHistory = [];

function escapeHtmlAi(str) {
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');
}

function formatAiMarkdown(text) {
    let html = escapeHtmlAi(text);
    html = html.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>');
    html = html.replace(/`([^`]+)`/g, '<code>$1</code>');
    html = html.replace(/^\-\s+(.+)$/gm, '<li class="mb-1">$1</li>');
    html = html.replace(/(<li.*<\/li>)/gs, '<ul class="mb-2 ps-3">$1</ul>');
    html = html.replace(/\n\n/g, '<br><br>').replace(/\n/g, '<br>');
    return html;
}

function appendAiMessage(sender, text, metaLabel, relatedItems) {
    const box = document.getElementById('aiChatMessages');
    if (!box) return;

    const wrap = document.createElement('div');
    wrap.className = sender === 'user' ? 'd-flex justify-content-end mb-3' : 'd-flex gap-2 mb-3';

    if (sender === 'user') {
        wrap.innerHTML = `
            <div class="p-3 rounded-3 text-white fs-13" style="max-width: 80%; background: #0f6858; line-height: 1.55;">
                ${escapeHtmlAi(text)}
            </div>
        `;
    } else {
        const relHtml = (relatedItems && relatedItems.length)
            ? '<div class="mt-2 pt-2 border-top d-flex flex-wrap gap-1">' +
              relatedItems.map(r => `<button type="button" class="btn btn-xs btn-outline-success rounded-pill" onclick="openKnowledgeModal('${r.id}')"><i class="fa-solid fa-book-open me-1"></i>${escapeHtmlAi(r.title)}</button>`).join('') +
              '</div>'
            : '';

        wrap.innerHTML = `
            <div class="pfr-card-icon flex-shrink-0" style="width: 34px; height: 34px; font-size: 14px; background: #0f6858; color: #fff;">
                <i class="fa-solid fa-robot"></i>
            </div>
            <div class="p-3 rounded-3 border bg-white text-dark fs-13" style="max-width: 85%; line-height: 1.6;">
                ${metaLabel ? `<div class="fs-10.5 fw-bold text-success mb-1"><i class="fa-solid fa-bolt me-1"></i>${escapeHtmlAi(metaLabel)}</div>` : ''}
                <div>${formatAiMarkdown(text)}</div>
                ${relHtml}
            </div>
        `;
    }

    box.appendChild(wrap);
    box.scrollTop = box.scrollHeight;
}

function askPresetQuestion(q) {
    const input = document.getElementById('aiQuestionInput');
    if (input) {
        input.value = q;
        submitAiQuestion(new Event('submit'));
    }
}

function submitAiQuestion(e) {
    if (e) e.preventDefault();
    const input = document.getElementById('aiQuestionInput');
    const btn = document.getElementById('aiSendBtn');
    const q = (input?.value || '').trim();
    if (!q) return;

    appendAiMessage('user', q);
    input.value = '';
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Berpikir...';

    fetch('api/pfr_ai_tutor.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ question: q, history: aiChatHistory })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            aiChatHistory.push({ role: 'user', text: q });
            aiChatHistory.push({ role: 'model', text: data.answer });
            appendAiMessage('model', data.answer, data.mode_label || '', data.related || []);
        } else {
            appendAiMessage('model', data.message || 'Maaf, terjadi kendala saat memproses pertanyaan.');
        }
    })
    .catch(() => {
        appendAiMessage('model', 'Maaf, tidak dapat terhubung ke server AI Tutor.');
    })
    .finally(() => {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-paper-plane me-1"></i> Kirim';
        input.focus();
    });
}

function clearAiChat() {
    aiChatHistory = [];
    const box = document.getElementById('aiChatMessages');
    if (box) {
        box.innerHTML = `
            <div class="d-flex gap-2 mb-3">
                <div class="pfr-card-icon flex-shrink-0" style="width: 34px; height: 34px; font-size: 14px; background: #0f6858; color: #fff;">
                    <i class="fa-solid fa-robot"></i>
                </div>
                <div class="p-3 rounded-3 border bg-white text-dark fs-13" style="max-width: 85%; line-height: 1.6;">
                    Riwayat chat dibersihkan. Silakan ajukan pertanyaan baru seputar PFR!
                </div>
            </div>
        `;
    }
}

document.addEventListener('DOMContentLoaded', function() {
    refreshLearnedUI();
    calculateWavelength();
    renderQuizQuestion();
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
