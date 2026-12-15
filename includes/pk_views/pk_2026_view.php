<?php
// includes/pk_views/pk_2026_view.php
// Tampilan TA 2026 Ramah Awam: Ringkasan Mudah Dipahami + Status Visual + Mode Detail Opsional
require_once __DIR__ . '/pk_2026_janjikinerja_data.php';

$pk2026ChartLabels = [];
$pk2026ChartValues = [];
$pk2026ChartPkPcts = [];

foreach ($pk2026MonthlySummary as $mNum => $mRow) {
    $pk2026ChartLabels[] = $mRow['short'];
    $pk2026ChartValues[] = $mRow['ang_val'];
    $pk2026ChartPkPcts[] = $mRow['pk_pct'] > 0 ? $mRow['pk_pct'] : null;
}

$latestActiveMonth = 11; // November (data PK terbaru sebelum Desember rilis)
$latestPkPct = $pk2026MonthlySummary[$latestActiveMonth]['pk_pct'] ?? 99.62;
$latestMonthName = $pk2026MonthlySummary[$latestActiveMonth]['name'] ?? 'November';
$sisaMiliar = max(0, $pk2026SaktiMeta['total_pagu'] - $pk2026SaktiMeta['total_realisasi']);

$pk2026JsPayload = [
    'meta'       => $pk2026SaktiMeta,
    'months'     => $pk2026MonthlySummary,
    'indicators' => $pk2026IndicatorsMaster,
    'matrix'     => $pk2026MonthlyMatrix,
];
?>

<style>
.pk26-hero-card {
    background: #FFFFFF;
    border: 1px solid var(--mr-card-border, #E2E8F0);
    border-radius: 22px;
    padding: 20px 22px;
    margin-bottom: 20px;
    box-shadow: 0 6px 24px rgba(10, 22, 40, 0.04);
}

body[data-theme-version="dark"] .pk26-hero-card {
    background: #11192B;
    border-color: rgba(148, 163, 184, 0.16);
}

.pk26-kpi-card {
    background: #F8FAFC;
    border: 1px solid #E2E8F0;
    border-radius: 16px;
    padding: 14px 16px;
    height: 100%;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}

body[data-theme-version="dark"] .pk26-kpi-card {
    background: #0B1220;
    border-color: rgba(148, 163, 184, 0.16);
}

.pk26-m-sub {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 11px;
    font-weight: 600;
    color: #64748B;
    gap: 6px;
}

.pk-m-card.active .pk26-m-sub {
    color: rgba(255, 255, 255, 0.88) !important;
}

.pk26-filter-pill {
    border: 1px solid #CBD5E1;
    background: #FFFFFF;
    color: #334155;
    border-radius: 999px;
    padding: 6px 14px;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.18s ease;
}

.pk26-filter-pill:hover {
    border-color: #0070E0;
    color: #0070E0;
}

.pk26-filter-pill.active {
    background: #0070E0;
    border-color: #0070E0;
    color: #FFFFFF;
}

body[data-theme-version="dark"] .pk26-filter-pill {
    background: #0B1220;
    border-color: rgba(148, 163, 184, 0.22);
    color: #CBD5E1;
}

body[data-theme-version="dark"] .pk26-filter-pill.active {
    background: #0070E0;
    border-color: #0070E0;
    color: #FFFFFF;
}

.pk26-view-toggle {
    display: inline-flex;
    padding: 3px;
    border-radius: 999px;
    background: #F1F5F9;
    border: 1px solid #E2E8F0;
    gap: 2px;
}

body[data-theme-version="dark"] .pk26-view-toggle {
    background: #0B1220;
    border-color: rgba(148, 163, 184, 0.2);
}

.pk26-view-btn {
    border: none;
    background: transparent;
    color: #475569;
    border-radius: 999px;
    padding: 5px 12px;
    font-size: 11.5px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.16s ease;
}

.pk26-view-btn.active {
    background: #0070E0;
    color: #FFFFFF;
}

body[data-theme-version="dark"] .pk26-view-btn {
    color: #94A3B8;
}

body[data-theme-version="dark"] .pk26-view-btn.active {
    color: #FFFFFF;
}

.pk26-groups-wrap {
    display: flex;
    flex-direction: column;
    gap: 24px;
}

.pk26-group-divider {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 12px 16px;
    margin-bottom: 14px;
    border-radius: 14px;
    background: #F1F5F9;
    border: 1px solid #E2E8F0;
    border-left: 4px solid #0070E0;
}

.pk26-group-divider.is-layanan {
    border-left-color: #0EA5E9;
    background: #F0F9FF;
    border-color: #BAE6FD;
}

.pk26-group-divider.is-sk2 {
    border-left-color: #7C3AED;
    background: #F5F3FF;
    border-color: #DDD6FE;
}

body[data-theme-version="dark"] .pk26-group-divider {
    background: #0F172A;
    border-color: rgba(148, 163, 184, 0.2);
}

body[data-theme-version="dark"] .pk26-group-divider.is-layanan {
    background: rgba(14, 165, 233, 0.08);
    border-color: rgba(14, 165, 233, 0.25);
}

body[data-theme-version="dark"] .pk26-group-divider.is-sk2 {
    background: rgba(124, 58, 237, 0.08);
    border-color: rgba(124, 58, 237, 0.25);
}

.pk26-ind-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 14px;
}

@media (max-width: 1399.98px) {
    .pk26-ind-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}

@media (max-width: 767.98px) {
    .pk26-ind-grid { grid-template-columns: 1fr; }
}

.pk26-simple-card {
    background: #FFFFFF;
    border: 1.5px solid #E2E8F0;
    border-radius: 18px;
    padding: 16px 17px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 12px;
    transition: border-color 0.2s ease, transform 0.2s ease, box-shadow 0.2s ease;
}

.pk26-simple-card:hover {
    border-color: #0070E0;
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(0, 112, 224, 0.08);
}

body[data-theme-version="dark"] .pk26-simple-card {
    background: #0B1220;
    border-color: rgba(148, 163, 184, 0.18);
}

.pk26-simple-title {
    font-size: 14px;
    font-weight: 700;
    line-height: 1.4;
    margin: 0;
    color: #0F172A;
}

body[data-theme-version="dark"] .pk26-simple-title {
    color: #F1F5F9;
}

.pk26-simple-score {
    font-size: 22px;
    font-weight: 800;
    line-height: 1;
    letter-spacing: -0.02em;
}

.pk26-budget-pill {
    background: #F8FAFC;
    border: 1px solid #E2E8F0;
    border-radius: 11px;
    padding: 8px 11px;
    font-size: 12px;
}

body[data-theme-version="dark"] .pk26-budget-pill {
    background: #141E33;
    border-color: rgba(148, 163, 184, 0.16);
}

.pk26-detail-box {
    background: #F8FAFC;
    border: 1px dashed #CBD5E1;
    border-radius: 11px;
    padding: 8px 10px;
    font-size: 11.5px;
}

body[data-theme-version="dark"] .pk26-detail-box {
    background: #141E33;
    border-color: rgba(148, 163, 184, 0.25);
}
</style>

<!-- Header Ramah Awam -->
<div class="pk-month-head">
    <div class="d-flex flex-wrap align-items-center gap-2.5">
        <div>
            <h2 class="font-comfortaa fw-bold mb-0 fs-18">
                Ringkasan Kinerja &amp; Anggaran Tahun 2026
            </h2>
            <small class="text-muted fs-12">Pantau pencapaian target kerja dan pemakaian dana Balmon Samarinda secara mudah per bulan</small>
        </div>
    </div>

    <span class="badge bg-info bg-opacity-10 text-info rounded-pill px-3 py-1.5 fs-11 fw-bold">
        <i class="fa-solid fa-rotate me-1"></i> <?= htmlspecialchars($pk2026SaktiMeta['sync_label']) ?>
    </span>
</div>

<!-- Ringkasan Eksekutif Mudah Dipahami -->
<div class="pk26-hero-card">
    <div class="row g-3 align-items-center">
        <div class="col-xl-5">
            <div class="row g-2.5">
                <!-- KPI 1: Capaian Kerja -->
                <div class="col-sm-6">
                    <div class="pk26-kpi-card">
                        <div>
                            <div class="text-muted fs-11 fw-bold mb-1">Capaian Target Kerja</div>
                            <div class="fs-24 fw-bold text-success font-comfortaa"><?= str_replace('.', ',', number_format($latestPkPct, 2)) ?>%</div>
                        </div>
                        <div class="mt-2">
                            <span class="badge rounded-pill px-2.5 py-1 fs-11 fw-bold" style="background: rgba(16, 185, 129, 0.14); color: #059669;">
                                <i class="fa-solid fa-circle-check me-1"></i> Sangat Baik (<?= htmlspecialchars($latestMonthName) ?>)
                            </span>
                        </div>
                    </div>
                </div>

                <!-- KPI 2: Dana Terpakai -->
                <div class="col-sm-6">
                    <div class="pk26-kpi-card">
                        <div>
                            <div class="text-muted fs-11 fw-bold mb-1">Anggaran Terpakai</div>
                            <div class="fs-24 fw-bold text-primary font-comfortaa">Rp <?= str_replace('.', ',', number_format($pk2026SaktiMeta['total_realisasi'], 1)) ?> M</div>
                        </div>
                        <div class="mt-2">
                            <div class="d-flex justify-content-between fs-11 fw-bold mb-1">
                                <span class="text-muted">dari Rp <?= str_replace('.', ',', number_format($pk2026SaktiMeta['total_pagu'], 1)) ?> M</span>
                                <span class="text-primary"><?= str_replace('.', ',', number_format($pk2026SaktiMeta['total_pct'], 1)) ?>%</span>
                            </div>
                            <div class="progress" style="height: 6px; border-radius: 99px;">
                                <div class="progress-bar rounded-pill bg-primary" style="width: <?= min(100, $pk2026SaktiMeta['total_pct']) ?>%;"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- KPI 3: Sisa & Jumlah Indikator -->
                <div class="col-12">
                    <div class="pk26-kpi-card d-flex flex-row flex-wrap align-items-center justify-content-between gap-2 py-2.5">
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge rounded-pill px-2.5 py-1 fs-11 fw-bold" style="background: rgba(0,112,224,0.1); color: #0070E0;">16 Target Kerja</span>
                            <span class="fs-12 text-muted">8 Pengawasan · 6 Layanan · 2 Keuangan</span>
                        </div>
                        <span class="fs-12 fw-bold text-muted">
                            Sisa dana: <strong class="text-dark">Rp <?= str_replace('.', ',', number_format($sisaMiliar, 1)) ?> M</strong>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-7">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="fs-12 fw-bold text-muted">Perkembangan Kinerja &amp; Pemakaian Anggaran (Januari – Desember 2026)</span>
            </div>
            <div id="pk2026SaktiChart" style="min-height: 195px;"></div>
        </div>
    </div>
</div>

<!-- Langkah 1: Pilih Bulan -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
    <h5 class="font-comfortaa fw-bold mb-0 fs-15">
        <i class="fa-regular fa-calendar me-1 text-primary"></i> Pilih Bulan untuk Melihat Rincian Target
    </h5>
    <small class="text-muted fs-12">Klik salah satu kotak bulan di bawah</small>
</div>

<div class="pk-m-grid" id="pkMonthSelectorGrid">
    <?php foreach ($pk2026MonthlySummary as $mNum => $mInfo):
        $pkPct  = $mInfo['pk_pct'];
        $angPct = $mInfo['ang_pct'];
        $isActive = ($selectedMonth === $mNum);
        $hasPkData = $pkPct > 0;
        $barWidth = $hasPkData ? $pkPct : $angPct;
        $barClr = $pkPct >= 95 ? '#10B981' : ($pkPct > 0 ? '#0070E0' : '#0EA5E9');
    ?>
        <button type="button"
                class="pk-m-card <?= $isActive ? 'active' : '' ?>"
                data-month="<?= $mNum ?>"
                onclick="selectPk2026Month(<?= $mNum ?>, this)">
            <div class="d-flex justify-content-between align-items-center w-100">
                <span class="pk-m-num"><?= sprintf('%02d', $mNum) ?></span>
                <span class="pk-m-pct"><?= $hasPkData ? str_replace('.', ',', number_format($pkPct, 1)) . '%' : 'Menunggu' ?></span>
            </div>
            <div class="pk-m-name"><?= htmlspecialchars($mInfo['name']) ?></div>
            <div class="pk26-m-sub w-100">
                <span>Dana terpakai</span>
                <span><?= str_replace('.', ',', number_format($angPct, 0)) ?>% (Rp <?= str_replace('.', ',', number_format($mInfo['ang_val'], 1)) ?>M)</span>
            </div>
            <div class="progress w-100" style="height: 5px; border-radius: 99px; background: rgba(148, 163, 184, 0.25);">
                <div class="progress-bar rounded-pill" style="width: <?= min(100, max(0, $barWidth)) ?>%; background: <?= $isActive ? '#FFFFFF' : $barClr ?>;"></div>
            </div>
        </button>
    <?php endforeach; ?>
</div>

<!-- Prompt Sebelum Bulan Diklik -->
<div class="pk-ind-panel text-center py-5 <?= $selectedMonth > 0 ? 'd-none' : '' ?>" id="pkMonthPrompt">
    <i class="fa-regular fa-hand-pointer fa-2x text-primary mb-2 opacity-75"></i>
    <h5 class="font-comfortaa fw-bold mb-1 fs-16">Silakan Pilih Bulan di Atas</h5>
    <p class="text-muted fs-13 mb-3">Klik bulan mana saja untuk melihat status masing-masing target kerja dan pemakaian dananya.</p>
    <button type="button"
            class="btn btn-primary rounded-pill px-4 py-2 fs-13 fw-bold"
            onclick="jumpToMonth(<?= $latestActiveMonth ?>)">
        <i class="fa-solid fa-bolt me-1"></i> Lihat Bulan Terbaru (<?= htmlspecialchars($latestMonthName) ?>)
    </button>
</div>

<!-- Panel 16 Indikator PK Ramah Awam -->
<div class="pk-ind-panel <?= $selectedMonth > 0 ? '' : 'd-none' ?>" id="pkMonthIndicatorsPanel">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 pb-3 mb-3 border-bottom">
        <div>
            <h4 class="font-comfortaa fw-bold mb-1 fs-17" id="pkPanelMonthTitle">
                Laporan Bulan <?= $selectedMonth > 0 ? htmlspecialchars($pk2026MonthlySummary[$selectedMonth]['name']) : '' ?> 2026
            </h4>
            <div class="d-flex flex-wrap align-items-center gap-2 fs-12" id="pkPanelHumanSummary">
                <span class="badge rounded-pill px-2.5 py-1 fw-bold" style="background: rgba(16, 185, 129, 0.14); color: #059669;" id="pkSumTercapai">-</span>
                <span class="badge rounded-pill px-2.5 py-1 fw-bold" style="background: rgba(245, 158, 11, 0.15); color: #D97706;" id="pkSumProses">-</span>
                <span class="badge rounded-pill px-2.5 py-1 fw-bold" style="background: rgba(100, 116, 139, 0.14); color: #475569;" id="pkSumBelum">-</span>
            </div>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <!-- Toggle Mode Ringkas (Awam) vs Detail -->
            <div class="pk26-view-toggle" id="pk26ViewModeGroup">
                <button type="button" class="pk26-view-btn active" onclick="setPk26ViewMode('simple', this)">Mode Ringkas</button>
                <button type="button" class="pk26-view-btn" onclick="setPk26ViewMode('detail', this)">Detail Angka</button>
            </div>
        </div>
    </div>

    <!-- Filter Kategori -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="d-flex flex-wrap align-items-center gap-1.5" id="pk26SkFilterGroup">
            <button type="button" class="pk26-filter-pill active" data-sk="ALL" onclick="setPk26SkFilter('ALL', this)">Semua Target (16)</button>
            <button type="button" class="pk26-filter-pill" data-sk="DITDAL" onclick="setPk26SkFilter('DITDAL', this)">Pengawasan · PK 1–8 (8)</button>
            <button type="button" class="pk26-filter-pill" data-sk="LAYANAN" onclick="setPk26SkFilter('LAYANAN', this)">Pelayanan Publik · PK 9–14 (6)</button>
            <button type="button" class="pk26-filter-pill" data-sk="SK2" onclick="setPk26SkFilter('SK2', this)">Keuangan · SK.2 (2)</button>
        </div>

        <div class="d-flex align-items-center gap-2">
            <span class="badge rounded-pill px-3 py-1.5 fs-12 fw-bold" style="background: rgba(16, 185, 129, 0.14); color: #059669;" id="pkPanelPkBadge">-</span>
            <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-3 py-1.5 fs-12 fw-bold" id="pkPanelAngBadge">-</span>
        </div>
    </div>

    <div class="pk26-groups-wrap" id="pkIndGridContainer"></div>
</div>

<script>
const pk2026Data = <?= json_encode($pk2026JsPayload, JSON_UNESCAPED_UNICODE) ?>;
let pk2026ActiveMonth = <?= (int)$selectedMonth ?>;
let pk2026ActiveSk = 'ALL';
let pk2026ViewMode = 'simple';

const pk2026GroupsMeta = [
    {
        key: 'DITDAL',
        title: '1. Tugas Pengawasan Lapangan (PK 1–8 · Ditdal)',
        subtitle: 'Pemantauan spektrum frekuensi, pemeriksaan stasiun, penanganan gangguan & penertiban',
        icon: 'fa-solid fa-tower-broadcast text-primary',
        dividerClass: '',
        badgeStyle: 'background: rgba(0,112,224,0.12); color: #0070E0;',
        codes: ['IKSK.1.1','IKSK.1.2','IKSK.1.3','IKSK.1.4','IKSK.1.5','IKSK.1.6','IKSK.1.7','IKSK.1.8']
    },
    {
        key: 'LAYANAN',
        title: '2. Tugas Pelayanan Publik (PK 9–14 · Dit Layanan)',
        subtitle: 'Sertifikasi operator radio, piutang BHP, survei kepuasan & zona integritas',
        icon: 'fa-solid fa-headset text-info',
        dividerClass: 'is-layanan',
        badgeStyle: 'background: rgba(14,165,233,0.14); color: #0284C7;',
        codes: ['IKSK.1.9','IKSK.1.10','IKSK.1.11','IKSK.1.12','IKSK.1.13','IKSK.1.14']
    },
    {
        key: 'SK2',
        title: '3. Kinerja Anggaran & Keuangan (SK.2)',
        subtitle: 'Nilai kinerja anggaran dan kualitas pelaporan keuangan unit',
        icon: 'fa-solid fa-file-invoice-dollar text-purple',
        dividerClass: 'is-sk2',
        badgeStyle: 'background: rgba(124,58,237,0.12); color: #7C3AED;',
        codes: ['IKSK.2.1','IKSK.2.2']
    }
];

function formatMoneyHuman(strM) {
    const numM = parseFloat(String(strM || '0').replace('M', '').trim()) || 0;
    if (numM <= 0) return 'Rp 0';
    if (numM >= 1) {
        return 'Rp ' + numM.toFixed(2).replace(/\.00$/, '').replace('.', ',') + ' M';
    }
    const jt = numM * 1000;
    if (jt >= 1) {
        return 'Rp ' + jt.toFixed(1).replace(/\.0$/, '').replace('.', ',') + ' Jt';
    }
    return 'Rp ' + Math.round(jt * 1000) + ' Rb';
}

function getFriendlyStatus(tBln, cBln, pctBln, cSd, pctThn) {
    const t = parseFloat(tBln) || 0;
    const c = parseFloat(cBln) || 0;
    const cs = parseFloat(cSd) || 0;
    const pb = Number(pctBln) || 0;
    const pt = Number(pctThn) || 0;

    if (t === 0 && c === 0 && cs === 0) {
        return {
            key: 'scheduled',
            label: 'Belum Jadwal',
            bg: 'rgba(148,163,184,0.16)',
            fg: '#64748B',
            bar: '#CBD5E1',
            displayPct: 0,
            hint: 'Belum ada target kegiatan di bulan ini'
        };
    }
    if (pb >= 100 || pt >= 100) {
        return {
            key: 'achieved',
            label: 'Tercapai ✓',
            bg: 'rgba(16,185,129,0.15)',
            fg: '#059669',
            bar: '#10B981',
            displayPct: pb > 0 ? pb : pt,
            hint: 'Target bulan ini sudah terpenuhi'
        };
    }
    if (pb >= 80) {
        return {
            key: 'good',
            label: 'Hampir Tercapai',
            bg: 'rgba(0,112,224,0.14)',
            fg: '#0070E0',
            bar: '#0070E0',
            displayPct: pb,
            hint: 'Progres berjalan sangat baik'
        };
    }
    if (pb > 0 || cs > 0) {
        return {
            key: 'progress',
            label: 'Sedang Berjalan',
            bg: 'rgba(245,158,11,0.16)',
            fg: '#D97706',
            bar: '#F59E0B',
            displayPct: pb > 0 ? pb : pt,
            hint: 'Kegiatan sedang dalam proses'
        };
    }
    return {
        key: 'pending',
        label: 'Belum Tercapai',
        bg: 'rgba(239,68,68,0.13)',
        fg: '#DC2626',
        bar: '#EF4444',
        displayPct: 0,
        hint: 'Ada target bulan ini namun belum terealisasi'
    };
}

function getPkFriendlyBadge(code) {
    if (code.startsWith('IKSK.1.')) {
        const num = parseInt(code.replace('IKSK.1.', ''), 10);
        return `PK ${num}`;
    }
    return code.replace('IKSK.', 'SK ');
}

function formatMeasure(val, unit) {
    if (unit === '%') return `${val}%`;
    if (unit === '% Progress') return `${val}%`;
    return `Skor ${val}`;
}

function setPk26SkFilter(sk, btn) {
    pk2026ActiveSk = sk;
    document.querySelectorAll('#pk26SkFilterGroup .pk26-filter-pill').forEach(p => p.classList.remove('active'));
    if (btn) btn.classList.add('active');
    if (pk2026ActiveMonth >= 1 && pk2026ActiveMonth <= 12) {
        renderPk2026Month(pk2026ActiveMonth);
    }
}

function setPk26ViewMode(mode, btn) {
    pk2026ViewMode = mode;
    document.querySelectorAll('#pk26ViewModeGroup .pk26-view-btn').forEach(b => b.classList.remove('active'));
    if (btn) btn.classList.add('active');
    if (pk2026ActiveMonth >= 1 && pk2026ActiveMonth <= 12) {
        renderPk2026Month(pk2026ActiveMonth);
    }
}

function renderPk2026Card(code, mRows, grpBadgeStyle) {
    const meta = pk2026Data.indicators[code];
    if (!meta) return '';
    const row = mRows[code] || ['0.00', '0.00', 0, '0.00', 0, '0.00M', 0];
    const [tBln, cBln, pctBln, cSd, pctThn, realAng, pctAng] = row;

    const st = getFriendlyStatus(tBln, cBln, pctBln, cSd, pctThn);
    const barW = Math.min(100, Math.max(0, st.displayPct));
    const hasPagu = meta.pagu !== '0.00M';
    const wAng = Math.min(100, Math.max(0, Number(pctAng) || 0));

    const simpleMainLine = st.key === 'scheduled'
        ? st.hint
        : `Capaian: <strong>${formatMeasure(cBln, meta.unit_bln)}</strong> dari target <strong>${formatMeasure(tBln, meta.unit_bln)}</strong>`;

    const budgetHtml = hasPagu ? `
        <div class="pk26-budget-pill">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="text-muted fw-bold fs-11"><i class="fa-solid fa-wallet me-1 text-primary"></i>Dana Terpakai</span>
                <span class="fw-bold text-primary fs-11">${Number(pctAng).toFixed(0)}%</span>
            </div>
            <div class="d-flex justify-content-between align-items-center fs-12 mb-1">
                <span class="fw-bold text-success">${formatMoneyHuman(realAng)}</span>
                <span class="text-muted">dari ${formatMoneyHuman(meta.pagu)}</span>
            </div>
            <div class="progress" style="height: 4px; border-radius: 99px;">
                <div class="progress-bar rounded-pill bg-success" style="width: ${wAng}%;"></div>
            </div>
        </div>
    ` : `
        <div class="pk26-budget-pill d-flex justify-content-between align-items-center">
            <span class="text-muted fs-11"><i class="fa-regular fa-circle-dot me-1"></i>Anggaran</span>
            <span class="text-muted fs-11 fw-bold">Tanpa dana khusus</span>
        </div>
    `;

    const detailHtml = pk2026ViewMode === 'detail' ? `
        <div class="pk26-detail-box">
            <div class="d-flex justify-content-between">
                <span class="text-muted">Kode Resmi:</span>
                <span class="font-mono-code fw-bold">${code}</span>
            </div>
            <div class="d-flex justify-content-between">
                <span class="text-muted">Bulan (${meta.unit_bln}):</span>
                <span class="font-mono-code fw-bold">${cBln} / ${tBln} (${Number(pctBln).toFixed(2)}%)</span>
            </div>
            <div class="d-flex justify-content-between">
                <span class="text-muted">s/d Bulan (${meta.unit_thn}):</span>
                <span class="font-mono-code fw-bold text-primary">${cSd} / ${meta.t_thn} (${Number(pctThn).toFixed(2)}%)</span>
            </div>
        </div>
    ` : '';

    return `
        <div class="pk26-simple-card">
            <div>
                <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                    <span class="badge rounded-pill px-2.5 py-1 fs-11 fw-bold" style="${grpBadgeStyle}">
                        ${getPkFriendlyBadge(code)}
                    </span>
                    <span class="badge rounded-pill px-2.5 py-1 fs-11 fw-bold" style="background: ${st.bg}; color: ${st.fg};">
                        ${st.label}
                    </span>
                </div>
                <h6 class="pk26-simple-title">${meta.title}</h6>
            </div>

            <div class="d-flex flex-column gap-2">
                <!-- Progress Utama Kinerja -->
                <div>
                    <div class="d-flex justify-content-between align-items-baseline mb-1">
                        <span class="fs-11.5 text-muted fw-bold">Pencapaian Kerja</span>
                        <span class="pk26-simple-score" style="color: ${st.fg};">
                            ${st.key === 'scheduled' ? '—' : Math.round(st.displayPct) + '%'}
                        </span>
                    </div>
                    <div class="progress mb-1.5" style="height: 7px; border-radius: 99px; background: rgba(148,163,184,0.2);">
                        <div class="progress-bar rounded-pill" style="width: ${barW}%; background: ${st.bar};"></div>
                    </div>
                    <div class="fs-11.5 text-muted">${simpleMainLine}</div>
                </div>

                ${budgetHtml}
                ${detailHtml}
            </div>
        </div>
    `;
}

function renderPk2026Month(monthNum) {
    const mInfo = pk2026Data.months[monthNum];
    const mRows = pk2026Data.matrix[monthNum];
    if (!mInfo || !mRows) return;

    pk2026ActiveMonth = monthNum;
    document.getElementById('pkMonthPrompt')?.classList.add('d-none');
    document.getElementById('pkMonthIndicatorsPanel')?.classList.remove('d-none');

    document.getElementById('pkPanelMonthTitle').textContent = `Laporan Bulan ${mInfo.name} 2026`;
    document.getElementById('pkPanelPkBadge').textContent = mInfo.pk_pct > 0
        ? `Rata-rata Kinerja: ${Number(mInfo.pk_pct).toFixed(1).replace('.', ',')}%`
        : `Kinerja: Belum Rilis`;
    document.getElementById('pkPanelAngBadge').textContent = `Dana Terpakai: Rp ${Number(mInfo.ang_val).toFixed(1).replace('.', ',')} M (${Number(mInfo.ang_pct).toFixed(0)}%)`;

    // Hitung ringkasan status ramah awam dari 16 indikator bulan terpilih
    let countOk = 0, countProg = 0, countSched = 0;
    Object.keys(pk2026Data.indicators).forEach(code => {
        const r = mRows[code] || ['0.00', '0.00', 0, '0.00', 0, '0.00M', 0];
        const st = getFriendlyStatus(r[0], r[1], r[2], r[3], r[4]);
        if (st.key === 'achieved' || st.key === 'good') countOk++;
        else if (st.key === 'scheduled') countSched++;
        else countProg++;
    });

    document.getElementById('pkSumTercapai').textContent = `${countOk} Target Tercapai`;
    document.getElementById('pkSumProses').textContent = `${countProg} Masih Proses`;
    document.getElementById('pkSumBelum').textContent = `${countSched} Belum Jadwal`;

    const gridWrap = document.getElementById('pkIndGridContainer');
    const visibleGroups = pk2026GroupsMeta.filter(grp => pk2026ActiveSk === 'ALL' || grp.key === pk2026ActiveSk);

    gridWrap.innerHTML = visibleGroups.map(grp => {
        const cardsHtml = grp.codes
            .filter(code => !!pk2026Data.indicators[code])
            .map(code => renderPk2026Card(code, mRows, grp.badgeStyle))
            .join('');

        return `
            <div class="pk26-group-section" data-group="${grp.key}">
                <div class="pk26-group-divider ${grp.dividerClass}">
                    <div class="d-flex align-items-center gap-2.5">
                        <i class="${grp.icon} fs-16"></i>
                        <div>
                            <div class="fw-bold fs-14 font-comfortaa">${grp.title}</div>
                            <small class="text-muted fs-11.5">${grp.subtitle}</small>
                        </div>
                    </div>
                    <span class="badge rounded-pill px-3 py-1 fs-11 fw-bold" style="${grp.badgeStyle}">
                        ${grp.codes.length} Target
                    </span>
                </div>
                <div class="pk26-ind-grid">
                    ${cardsHtml}
                </div>
            </div>
        `;
    }).join('');
}

function selectPk2026Month(monthNum, btn) {
    document.querySelectorAll('#pkMonthSelectorGrid .pk-m-card').forEach(c => c.classList.remove('active'));
    if (btn) btn.classList.add('active');
    renderPk2026Month(monthNum);

    try {
        const url = new URL(window.location.href);
        url.searchParams.set('year', 2026);
        url.searchParams.set('month', monthNum);
        window.history.replaceState({}, '', url.toString());
    } catch (e) {}
}

function jumpToMonth(monthNum) {
    const btn = document.querySelector(`#pkMonthSelectorGrid .pk-m-card[data-month="${monthNum}"]`);
    selectPk2026Month(monthNum, btn);
    document.getElementById('pkMonthIndicatorsPanel')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

document.addEventListener('DOMContentLoaded', function() {
    if (pk2026ActiveMonth >= 1 && pk2026ActiveMonth <= 12) {
        renderPk2026Month(pk2026ActiveMonth);
    }

    const chartEl = document.getElementById('pk2026SaktiChart');
    if (chartEl && typeof ApexCharts !== 'undefined') {
        const isDark = document.body.getAttribute('data-theme-version') === 'dark';
        const chart = new ApexCharts(chartEl, {
            chart: {
                type: 'line',
                height: 205,
                toolbar: { show: false },
                background: 'transparent',
                fontFamily: 'inherit'
            },
            series: [
                {
                    name: 'Anggaran Terpakai (Miliar Rp)',
                    type: 'area',
                    data: <?= json_encode($pk2026ChartValues) ?>
                },
                {
                    name: 'Capaian Target Kerja (%)',
                    type: 'line',
                    data: <?= json_encode($pk2026ChartPkPcts) ?>
                }
            ],
            stroke: {
                width: [2.5, 3],
                curve: 'smooth'
            },
            fill: {
                type: ['gradient', 'solid'],
                gradient: {
                    shadeIntensity: 1,
                    opacityFrom: 0.32,
                    opacityTo: 0.04
                }
            },
            colors: ['#0070E0', '#10B981'],
            xaxis: {
                categories: <?= json_encode($pk2026ChartLabels) ?>,
                labels: {
                    style: {
                        colors: isDark ? '#94A3B8' : '#64748B',
                        fontSize: '11px'
                    }
                }
            },
            yaxis: [
                {
                    title: { text: 'Dana (Miliar Rp)', style: { fontSize: '10px', color: '#0070E0' } },
                    min: 0,
                    max: 15,
                    tickAmount: 5,
                    labels: {
                        formatter: val => 'Rp ' + Number(val || 0).toFixed(0) + 'M',
                        style: { colors: isDark ? '#94A3B8' : '#64748B', fontSize: '10px' }
                    }
                },
                {
                    opposite: true,
                    title: { text: 'Kinerja (%)', style: { fontSize: '10px', color: '#10B981' } },
                    min: 0,
                    max: 100,
                    tickAmount: 5,
                    labels: {
                        formatter: val => (val == null ? '-' : Number(val).toFixed(0) + '%'),
                        style: { colors: isDark ? '#94A3B8' : '#64748B', fontSize: '10px' }
                    }
                }
            ],
            grid: {
                borderColor: isDark ? 'rgba(148,163,184,0.14)' : '#E2E8F0',
                strokeDashArray: 4
            },
            legend: {
                position: 'top',
                horizontalAlign: 'right',
                fontSize: '11.5px',
                labels: { colors: isDark ? '#CBD5E1' : '#334155' }
            },
            tooltip: {
                theme: isDark ? 'dark' : 'light'
            }
        });
        chart.render();
    }
});
</script>
