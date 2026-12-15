<?php
// Category 5: Monitoring HF (High Frequency) — Insighta Bento + Pulau Atas Watch Desk
require_once __DIR__ . '/_bento_widgets.php';
require_once __DIR__ . '/_sfr_style_tabs.php';
$accent = '#D97706';
$ttePct = $realizedCount > 0 ? round(($verifiedCount / $realizedCount) * 100) : 0;
$monthsMap = [];
$totalWeeklySpts = 0;
foreach ($reports as $r) {
    $t = json_decode($r['technical_data'], true) ?: [];
    $refDate = $t['spt_data']['start_date'] ?? $r['date_monitored'];
    $ym = substr((string)$refDate, 0, 7);
    $monthsMap[$ym] = $r;
    $totalWeeklySpts += max(1, count($t['spt_data']['spt_numbers'] ?? []));
}
$monthNames = ['01'=>'Jan','02'=>'Feb','03'=>'Mar','04'=>'Apr','05'=>'Mei','06'=>'Jun','07'=>'Jul','08'=>'Agu','09'=>'Sep','10'=>'Okt','11'=>'Nov','12'=>'Des'];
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
