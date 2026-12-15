<?php
// Category 9: Monitoring Lainnya — Insighta Bento + Posko RAFI & Mission Control
require_once __DIR__ . '/_bento_widgets.php';
require_once __DIR__ . '/_sfr_style_tabs.php';
$accent = '#DB2777';
$ttePct = $realizedCount > 0 ? round(($verifiedCount / $realizedCount) * 100) : 0;
$rafiCount = 0; $internalCount = 0;
foreach ($reports as $r) {
    if (stripos($r['title'], 'posko') !== false || stripos($r['title'], 'ramadan') !== false) $rafiCount++;
    else $internalCount++;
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
