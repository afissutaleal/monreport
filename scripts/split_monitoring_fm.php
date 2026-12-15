<?php
// scripts/split_monitoring_fm.php
$sourcePath = __DIR__ . '/../monitoring_radio_fm.php';
$lines = file($sourcePath);
$total = count($lines);

echo "Total lines in monitoring_radio_fm.php: $total\n";

// We will find boundaries:
// 1. Script 2 (line 4285 to 4958) -> assets/js/pages/monitoring-fm.js
// 2. Modals (line 3688 to 4280) -> includes/modules/monitoring_fm/fm_modals.php
// 3. Tab Draft & List (line 2145 to 3687) -> includes/modules/monitoring_fm/fm_draft_list_tab.php
// 4. Tab Form (line 1315 to 2144) -> includes/modules/monitoring_fm/fm_form_tab.php
// 5. Tab Map (line 1116 to 1314) -> includes/modules/monitoring_fm/fm_map_tab.php

$lineMapStart = 0;
$lineFormStart = 0;
$lineDraftStart = 0;
$lineModalsStart = 0;
$lineJsStart = 0;

foreach ($lines as $i => $line) {
    if (strpos($line, 'id="tabContentMap"') !== false && $lineMapStart === 0) {
        $lineMapStart = $i;
    }
    if (strpos($line, 'id="tabContentForm"') !== false && $lineFormStart === 0) {
        $lineFormStart = $i;
    }
    if (strpos($line, 'id="tabContentDraft"') !== false && $lineDraftStart === 0) {
        $lineDraftStart = $i;
    }
    if (strpos($line, 'id="modalDraftPreview"') !== false && $lineModalsStart === 0) {
        $lineModalsStart = $i;
    }
    if (strpos($line, 'rfmStationsData = <?php echo json_encode') !== false && $lineJsStart === 0) {
        $lineJsStart = $i - 1; // around <script>
    }
}

echo "Boundaries detected:\n";
echo "Map Tab: line $lineMapStart\n";
echo "Form Tab: line $lineFormStart\n";
echo "Draft/List Tab: line $lineDraftStart\n";
echo "Modals: line $lineModalsStart\n";
echo "JS Start: line $lineJsStart\n";
