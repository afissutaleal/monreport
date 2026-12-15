<?php
// Category 6: Monitoring APT — Insighta Bento + SDPPI / SMART Compliance
require_once __DIR__ . '/_bento_widgets.php';
require_once __DIR__ . '/_sfr_style_tabs.php';
require_once __DIR__ . '/../monitoring_smart/smart_apt_helper.php';
$uniqueLocs = cwCountUniqueLocations($reports);
$accent = '#0891B2';
$ttePct = $realizedCount > 0 ? round(($verifiedCount / $realizedCount) * 100) : 0;
$cwPrep = cwSfrPrepareData($pdo, (int)$categoryId, (int)$selectedYear, $reports);
$smartStats = smartAptGetSummaryStats($pdo, (int)$selectedYear, 'mon_apt');
[$smartMapReports, $smartMapPrep] = smartAptBuildMapInputs($smartStats, $reports, $cwPrep);
$cwActTab = in_array(($activeTab ?? ''), ['overview', 'form', 'drafts', 'rekap'], true) ? $activeTab : 'overview';
$smartRekapBadge = !empty($smartStats['rows']) ? (int)$smartStats['total'] : count($reports);

echo cwRenderSfrTopKpis((int)$categoryId, $accent, $category, $realizedCount, $verifiedCount, $submittedCount, count($cwPrep['draftReports']), $targetAnnual, $pct);
echo cwRenderSfrTabNav($cwActTab, $accent, count($cwPrep['draftReports']), $smartRekapBadge, (int)$categoryId);
?>

<div class="tab-content mws-root" id="cwTabContent" style="--mws-accent: <?= $accent ?>; --mws-accent-soft: <?= $accent ?>1f;">
    <div class="tab-pane fade <?= $cwActTab === 'overview' ? 'show active' : '' ?>" id="cwTabOverview" role="tabpanel">
        <?= cwRenderSfrGisAndMatrix((int)$categoryId, $accent, $category, $smartMapReports, $smartMapPrep) ?>
    </div><!-- /#cwTabOverview -->

    <?= cwRenderSfrInputTab($cwActTab, $accent, $category, $technicalFields, $cwPrep['schedules'], $currentUser, (int)$selectedYear) ?>
    <?= cwRenderSfrDraftTab($cwActTab, $accent, $category, $cwPrep['draftReports'], $cwPrep['officialReports'], (int)$selectedYear) ?>
    <?= smartAptRenderRekapPane($cwActTab, $accent, (int)$selectedYear, 'mon_apt', $smartStats, 'Rekap Aplikasi SMART — Monitoring APT', 'Data pemeriksaan alat & perangkat telekomunikasi (Pengguna & Penjual) dari Aplikasi SMART.') ?>
</div>
<?= cwRenderSfrStyleScripts() ?>
