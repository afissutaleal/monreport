<?php
// Category 11: Pengukuran Kualitas Layanan (QoS) — Insighta Bento + Trend Chart + Benchmark
require_once __DIR__ . '/_bento_widgets.php';
require_once __DIR__ . '/_sfr_style_tabs.php';
$uniqueLocs = cwCountUniqueLocations($reports);
$accent = '#4F46E5';
$ttePct = $realizedCount > 0 ? round(($verifiedCount / $realizedCount) * 100) : 0;
$qosRutin = 0; $qosDriveTest = 0;
$monthlyChart = array_fill(1, 12, 0);
foreach ($reports as $r) {
    $t = json_decode($r['technical_data'], true) ?: [];
    if (stripos($t['spt_data']['sppd'] ?? '', 'rutin') !== false) $qosRutin++;
    else $qosDriveTest++;
    $refDate = $t['spt_data']['start_date'] ?? $r['date_monitored'];
    $m = (int)date('n', strtotime($refDate));
    if ($m >= 1 && $m <= 12) $monthlyChart[$m]++;
}
$cwPrep = cwSfrPrepareData($pdo, (int)$categoryId, (int)$selectedYear, $reports);
$cwActTab = in_array(($activeTab ?? ''), ['overview', 'form', 'drafts', 'rekap'], true) ? $activeTab : 'overview';

echo cwRenderSfrTopKpis((int)$categoryId, $accent, $category, $realizedCount, $verifiedCount, $submittedCount, count($cwPrep['draftReports']), $targetAnnual, $pct);
echo cwRenderSfrTabNav($cwActTab, $accent, count($cwPrep['draftReports']), count($reports), (int)$categoryId);
?>

<div class="tab-content mws-root" id="cwTabContent" style="--mws-accent: <?= $accent ?>; --mws-accent-soft: <?= $accent ?>1f;">
    <div class="tab-pane fade <?= $cwActTab === 'overview' ? 'show active' : '' ?>" id="cwTabOverview" role="tabpanel">
        <?= cwRenderSfrGisAndMatrix((int)$categoryId, $accent, $category, $reports, $cwPrep) ?>
    </div><!-- /#cwTabOverview -->

    <?= cwRenderSfrInputTab($cwActTab, $accent, $category, $technicalFields, $cwPrep['schedules'], $currentUser, (int)$selectedYear) ?>
    <?= cwRenderSfrDraftTab($cwActTab, $accent, $category, $cwPrep['draftReports'], $cwPrep['officialReports'], (int)$selectedYear) ?>
    <?= cwRenderSfrRekapTab($cwActTab, $accent, $category, $reports, $cwPrep, $realizedCount, $targetAnnual, $pct, (int)$selectedYear) ?>
</div>
<?= cwRenderSfrStyleScripts() ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const chartEl = document.getElementById('qosMonthlyChart');
    if (chartEl && typeof ApexCharts !== 'undefined') {
        const seriesData = <?= json_encode(array_values($monthlyChart)) ?>;
        const isDark = document.body.getAttribute('data-theme-version') === 'dark';
        new ApexCharts(chartEl, {
            chart: { type: 'area', height: 220, toolbar: { show: false }, background: 'transparent' },
            series: [{ name: 'Laporan QoS', data: seriesData }],
            xaxis: { categories: ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'], labels: { style: { colors: isDark ? '#9ca3af' : '#64748b' } } },
            yaxis: { labels: { style: { colors: isDark ? '#9ca3af' : '#64748b' } } },
            colors: ['#818CF8'],
            stroke: { curve: 'smooth', width: 3 },
            fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.42, opacityTo: 0.04 } },
            markers: { size: 4, colors: ['#ffffff'], strokeColors: '#4F46E5', strokeWidth: 2 },
            dataLabels: { enabled: false },
            grid: { borderColor: isDark ? '#272732' : '#f1f5f9', strokeDashArray: 4 },
            theme: { mode: isDark ? 'dark' : 'light' }
        }).render();
    }
});
</script>
