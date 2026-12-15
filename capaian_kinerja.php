<?php
// capaian_kinerja.php
// Hub Pilih Tahun Anggaran Perjanjian Kinerja (PK) Multi-Tahun — Balmon Kelas I Samarinda
require_once __DIR__ . '/includes/auth.php';
requireAuth();

$pdo = getDbConnection();
$currentUser = currentUser();
$pageTitle = "Capaian Kinerja (Pilih Tahun)";

// Fetch all registered PK years
$availableYears = $pdo->query("SELECT * FROM pk_years_meta WHERE year != 2025 ORDER BY year DESC")->fetchAll(PDO::FETCH_ASSOC);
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

// Sort ascending for chart comparison
$chartYears = array_reverse($yearCards);

require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/nav_header.php';
require_once __DIR__ . '/includes/chatbox.php';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<style>
.ck-hero-bar {
    display: flex;
    flex-wrap: wrap;
    align-items: flex-end;
    justify-content: space-between;
    gap: 16px;
    margin-bottom: 24px;
}

.ck-pill-tag {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 5px 14px;
    border-radius: 999px;
    background: rgba(0, 112, 224, 0.1);
    border: 1px solid var(--mr-ice-border, #DCE7F5);
    color: var(--mr-blue, #0070E0);
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    margin-bottom: 8px;
}

.ck-page-title {
    font-family: 'Comfortaa', 'Plus Jakarta Sans', sans-serif !important;
    font-size: clamp(1.4rem, 2.3vw, 1.9rem);
    font-weight: 700;
    color: var(--mr-navy, #0B1E38);
    margin-bottom: 4px;
}

body[data-theme-version="dark"] .ck-page-title {
    color: #F8FAFC;
}

/* Large Clickable Year Cards */
.ck-year-card {
    position: relative;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    height: 100%;
    border-radius: 26px;
    padding: 26px;
    background: #FFFFFF;
    border: 1.5px solid var(--mr-card-border, #E2E8F0);
    box-shadow: 0 10px 28px rgba(10, 22, 40, 0.05);
    text-decoration: none !important;
    color: inherit;
    overflow: hidden;
    transition: transform 0.26s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.26s ease, border-color 0.26s ease;
}

.ck-year-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 6px;
    background: var(--ck-accent, #0070E0);
}

.ck-year-card:hover {
    transform: translateY(-7px);
    border-color: var(--ck-accent, #0070E0);
    box-shadow: 0 22px 44px -12px rgba(0, 112, 224, 0.22);
}

.ck-year-card.is-active-year {
    border-color: rgba(0, 112, 224, 0.45);
    box-shadow: 0 14px 34px rgba(0, 112, 224, 0.12);
}

body[data-theme-version="dark"] .ck-year-card {
    background: #11192B;
    border-color: rgba(148, 163, 184, 0.18);
    box-shadow: 0 12px 30px rgba(0, 0, 0, 0.38);
}

body[data-theme-version="dark"] .ck-year-card:hover {
    background: #15213A;
    border-color: var(--ck-accent, #00C8FF);
}

.ck-year-number {
    font-family: 'Comfortaa', 'Plus Jakarta Sans', sans-serif !important;
    font-size: 2.65rem;
    font-weight: 700;
    line-height: 1;
    letter-spacing: -0.03em;
    color: var(--mr-navy, #0B1E38);
}

body[data-theme-version="dark"] .ck-year-number {
    color: #FFFFFF;
}

.ck-score-hero {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    padding: 16px 18px;
    border-radius: 18px;
    background: #F4F7FB;
    border: 1px solid var(--mr-ice-border, #DCE7F5);
    margin: 16px 0;
}

body[data-theme-version="dark"] .ck-score-hero {
    background: #0B1220;
    border-color: rgba(148, 163, 184, 0.15);
}

.ck-score-big {
    font-family: 'Comfortaa', 'Plus Jakarta Sans', sans-serif !important;
    font-size: 2.1rem;
    font-weight: 700;
    line-height: 1;
}

.ck-mini-pk-strip {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-bottom: 18px;
}

.ck-mini-pk-chip {
    font-family: 'JetBrains Mono', monospace;
    font-size: 10.5px;
    font-weight: 700;
    padding: 4px 9px;
    border-radius: 8px;
    border: 1px solid transparent;
}

.ck-cta-footer {
    width: 100%;
    padding: 12px 18px;
    border-radius: 14px;
    font-size: 12.5px;
    font-weight: 800;
    letter-spacing: 0.05em;
    text-transform: uppercase;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    transition: all 0.2s ease;
}

.ck-year-card:hover .ck-cta-footer {
    filter: brightness(1.06);
}
</style>

<div class="content-body">
    <div class="container-fluid">

        <!-- Header -->
        <div class="ck-hero-bar">
            <div>
                <div class="ck-pill-tag">
                    <i class="fa-solid fa-bullseye"></i> PERJANJIAN KINERJA MULTI-TAHUN
                </div>
                <h1 class="ck-page-title">Capaian Kinerja Balmon Samarinda</h1>
                <p class="text-muted fs-13.5 mb-0">
                    Pilih salah satu <strong>Card Tahun Anggaran</strong> di bawah ini untuk membuka rincian indikator PK, grafik capaian, dan rekapitulasi bulanan.
                </p>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <button type="button" class="mr-nav-pill-btn" onclick="openCopyYearModal()">
                    <i class="fa-solid fa-plus text-primary"></i> Buka / Salin Tahun Baru
                </button>
            </div>
        </div>

        <!-- LARGE CLICKABLE CARDS PER YEAR -->
        <div class="row g-4 mb-4">
            <?php foreach ($yearCards as $yc):
                $status = $yc['status'];
                if ($status === 'active') {
                    $accent = '#0070E0';
                    $badgeBg = 'rgba(16, 185, 129, 0.14)';
                    $badgeColor = '#059669';
                    $statusLabel = 'Tahun Berjalan · Aktif';
                    $statusIcon = 'fa-circle-check';
                    $ctaBg = 'linear-gradient(135deg, #0070E0 0%, #0050B4 100%)';
                    $ctaColor = '#FFFFFF';
                } elseif ($status === 'archived') {
                    $accent = '#0F766E';
                    $badgeBg = 'rgba(15, 118, 110, 0.12)';
                    $badgeColor = '#0F766E';
                    $statusLabel = 'Arsip · Tutup Buku';
                    $statusIcon = 'fa-box-archive';
                    $ctaBg = 'linear-gradient(135deg, #0F172A 0%, #1E293B 100%)';
                    $ctaColor = '#FFFFFF';
                } else {
                    $accent = '#0284C7';
                    $badgeBg = 'rgba(2, 132, 199, 0.12)';
                    $badgeColor = '#0284C7';
                    $statusLabel = 'Perencanaan · Proyeksi';
                    $statusIcon = 'fa-compass';
                    $ctaBg = 'linear-gradient(135deg, #0284C7 0%, #0369A1 100%)';
                    $ctaColor = '#FFFFFF';
                }
                $scoreColor = $yc['avg_score'] >= 90 ? '#10B981' : ($yc['avg_score'] > 0 ? '#0070E0' : '#64748B');
                $targetHref = "pk_view.php?code=" . urlencode($yc['first_code']) . "&year=" . $yc['year'];
                $colClass = count($yearCards) === 2 ? 'col-xl-6 col-lg-6' : (count($yearCards) === 1 ? 'col-12' : 'col-xl-4 col-lg-6');
            ?>
                <div class="<?= $colClass ?>">
                    <a href="<?= $targetHref ?>" class="ck-year-card <?= $status === 'active' ? 'is-active-year' : '' ?>" style="--ck-accent: <?= $accent ?>;">
                        <div>
                            <!-- Top Row: Big Year + Status Badge -->
                            <div class="d-flex align-items-start justify-content-between gap-2 mb-3">
                                <div>
                                    <div class="fs-11 fw-bold text-uppercase text-muted mb-1" style="letter-spacing: 0.06em;">Tahun Anggaran</div>
                                    <div class="ck-year-number"><?= $yc['year'] ?></div>
                                </div>
                                <span class="badge rounded-pill px-3 py-1.5 fs-11 fw-bold" style="background: <?= $badgeBg ?>; color: <?= $badgeColor ?>;">
                                    <i class="fa-solid <?= $statusIcon ?> me-1"></i><?= $statusLabel ?>
                                </span>
                            </div>

                            <!-- Title & Legal Basis -->
                            <h4 class="fw-bold fs-16 mb-1"><?= htmlspecialchars($yc['title']) ?></h4>
                            <div class="fs-11.5 fw-semibold text-primary mb-2">
                                <i class="fa-solid fa-file-contract me-1"></i><?= htmlspecialchars($yc['legal_basis']) ?>
                            </div>
                            <?php if (!empty($yc['description'])): ?>
                                <p class="text-muted fs-12.5 mb-0" style="line-height: 1.5;">
                                    <?= htmlspecialchars($yc['description']) ?>
                                </p>
                            <?php endif; ?>

                            <!-- Score Hero Box -->
                            <div class="ck-score-hero">
                                <div>
                                    <div class="fs-10.5 fw-bold text-uppercase text-muted mb-1">Rata-rata Capaian PK</div>
                                    <div class="ck-score-big" style="color: <?= $scoreColor ?>;">
                                        <?= $yc['avg_score'] ?>%
                                    </div>
                                </div>
                                <div class="text-end">
                                    <div class="fs-14 fw-extrabold"><?= $yc['achieved'] ?> / <?= $yc['count'] ?></div>
                                    <div class="fs-11 text-muted fw-semibold">Indikator Memenuhi</div>
                                </div>
                            </div>

                            <!-- Progress Bar -->
                            <div class="progress mb-3" style="height: 7px; border-radius: 99px; background: rgba(148, 163, 184, 0.2);">
                                <div class="progress-bar rounded-pill" style="width: <?= min(100, $yc['avg_score']) ?>%; background: <?= $accent ?>;"></div>
                            </div>

                            <!-- Mini Preview of PK Indicators -->
                            <div class="fs-10.5 fw-bold text-uppercase text-muted mb-2">Daftar Indikator (<?= $yc['count'] ?> PK):</div>
                            <div class="ck-mini-pk-strip">
                                <?php foreach ($yc['items'] as $item):
                                    $chipBg = $item['is_met'] ? 'rgba(16, 185, 129, 0.14)' : ($item['pct'] >= 80 ? 'rgba(0, 112, 224, 0.12)' : 'rgba(148, 163, 184, 0.14)');
                                    $chipClr = $item['is_met'] ? '#059669' : ($item['pct'] >= 80 ? '#0070E0' : '#64748B');
                                ?>
                                    <span class="ck-mini-pk-chip" style="background: <?= $chipBg ?>; color: <?= $chipClr ?>;" title="<?= htmlspecialchars($item['title']) ?> (<?= $item['pct'] ?>%)">
                                        <?= htmlspecialchars($item['code']) ?> · <?= $item['pct'] ?>%
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Full-Width Clickable CTA -->
                        <div class="ck-cta-footer" style="background: <?= $ctaBg ?>; color: <?= $ctaColor ?>;">
                            <span>Buka Halaman PK <?= $yc['year'] ?></span>
                            <i class="fa-solid fa-arrow-right"></i>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Multi-Year Comparison Chart -->
        <div class="card p-4 mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h5 class="font-comfortaa fw-bold mb-0 fs-16">
                        <i class="fa-solid fa-chart-line text-primary me-2"></i>Perbandingan Capaian Rata-Rata PK Lintas Tahun
                    </h5>
                    <small class="text-muted fs-12">Rekap skor rata-rata pemenuhan target dari seluruh tahun anggaran terdaftar</small>
                </div>
                <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-3 py-1.5 fs-11 fw-bold">
                    <?= count($yearCards) ?> Tahun Anggaran Terdaftar
                </span>
            </div>
            <div id="ckMultiYearChart" style="min-height: 240px;"></div>
        </div>

    </div>
</div>

<!-- Modal Buka / Salin Tahun Baru -->
<div class="modal fade" id="modalCopyYear" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white py-3 px-4">
                <h5 class="modal-title fw-bold text-white mb-0">
                    <i class="fa-solid fa-copy me-2"></i>Salin / Buka Perjanjian Kinerja Tahun Baru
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
                    <button type="submit" class="btn btn-primary btn-sm rounded-pill px-4 fw-bold" id="btnSubmitCopyYear">
                        <i class="fa fa-copy me-1"></i> Buat Tahun Baru
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<script>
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
    const el = document.getElementById('ckMultiYearChart');
    if (el && typeof ApexCharts !== 'undefined') {
        const labels = <?= json_encode(array_map(fn($c) => 'TA ' . $c['year'], $chartYears)) ?>;
        const scores = <?= json_encode(array_map(fn($c) => $c['avg_score'], $chartYears)) ?>;
        new ApexCharts(el, {
            series: [{ name: 'Rata-rata Capaian PK (%)', data: scores }],
            chart: { type: 'bar', height: 240, toolbar: { show: false } },
            plotOptions: { bar: { borderRadius: 10, columnWidth: '42%', distributed: true } },
            colors: ['#0F766E', '#0070E0', '#0284C7'],
            legend: { show: false },
            dataLabels: { enabled: true, formatter: v => v + '%' },
            xaxis: { categories: labels },
            yaxis: { max: 110, labels: { formatter: v => v + '%' } },
            grid: { borderColor: 'rgba(148,163,184,0.16)' }
        }).render();
    }
});
</script>
