<?php
// scripts/execute_split_fm.php
$sourcePath = __DIR__ . '/../monitoring_radio_fm.php';
$lines = file($sourcePath);

// 1. Extract Form & Draft JS (line 2634 to 3685)
$jsFormDraft = array_slice($lines, 2634, 3686 - 2634); // line index 2634 to 3685
$jsFormDraftStr = implode("", $jsFormDraft);
// Remove enclosing <script> and </script>
$jsFormDraftStr = preg_replace('/^\s*<script[^>]*>\s*/i', '', $jsFormDraftStr);
$jsFormDraftStr = preg_replace('/\s*<\/script>\s*$/i', '', $jsFormDraftStr);

// 2. Extract GIS Map JS (line 4285 to 4958)
$jsMap = array_slice($lines, 4285, 4959 - 4285);
$jsMapStr = implode("", $jsMap);
$jsMapStr = preg_replace('/^\s*<script[^>]*>\s*/i', '', $jsMapStr);
$jsMapStr = preg_replace('/\s*<\/script>\s*$/i', '', $jsMapStr);

// Combine both JS into assets/js/pages/monitoring-fm.js
$fullJs = "/**\n * assets/js/pages/monitoring-fm.js\n * Logika Form Pengukuran, Preview Draft & Leaflet Map Radio FM\n */\n\n"
        . "// ============================================================\n"
        . "// BAGIAN 1: FORM PENGUKURAN, AUTOFILL, OFFSET & PREVIEW DRAFT\n"
        . "// ============================================================\n"
        . trim($jsFormDraftStr) . "\n\n"
        . "// ============================================================\n"
        . "// BAGIAN 2: LEAFLET GIS MAP RADIO FM CONTROLLER\n"
        . "// ============================================================\n"
        . trim($jsMapStr) . "\n";

file_put_contents(__DIR__ . '/../assets/js/pages/monitoring-fm.js', $fullJs);
echo "Written assets/js/pages/monitoring-fm.js (" . strlen($fullJs) . " bytes)\n";

// 3. Extract Modals (line 3687 to 4280)
$modalsLines = array_slice($lines, 3686, 4281 - 3686);
file_put_contents(__DIR__ . '/../includes/modules/monitoring_fm/fm_modals.php', implode("", $modalsLines));
echo "Written includes/modules/monitoring_fm/fm_modals.php (" . count($modalsLines) . " lines)\n";

// 4. Extract Tab Draft & List (line 2144 to 2633)
$draftListLines = array_slice($lines, 2144, 2634 - 2144);
file_put_contents(__DIR__ . '/../includes/modules/monitoring_fm/fm_draft_list_tab.php', implode("", $draftListLines));
echo "Written includes/modules/monitoring_fm/fm_draft_list_tab.php (" . count($draftListLines) . " lines)\n";

// 5. Extract Tab Form (line 1314 to 2143)
$formLines = array_slice($lines, 1314, 2144 - 1314);
file_put_contents(__DIR__ . '/../includes/modules/monitoring_fm/fm_form_tab.php', implode("", $formLines));
echo "Written includes/modules/monitoring_fm/fm_form_tab.php (" . count($formLines) . " lines)\n";

// 6. Extract Tab Map (line 1115 to 1313)
$mapLines = array_slice($lines, 1115, 1314 - 1115);
file_put_contents(__DIR__ . '/../includes/modules/monitoring_fm/fm_map_tab.php', implode("", $mapLines));
echo "Written includes/modules/monitoring_fm/fm_map_tab.php (" . count($mapLines) . " lines)\n";

// 7. Now rewrite monitoring_radio_fm.php
// Keep header up to line 1114
$headerLines = array_slice($lines, 0, 1115);

$modularContent = implode("", $headerLines)
    . "\n            <!-- TAB 1: PETA SEBARAN GIS & STATISTIK -->\n"
    . "            <?php require_once __DIR__ . '/includes/modules/monitoring_fm/fm_map_tab.php'; ?>\n\n"
    . "            <!-- TAB 2: FORMULIR PENGUKURAN TEKNIS (SEKSI A - J) -->\n"
    . "            <?php require_once __DIR__ . '/includes/modules/monitoring_fm/fm_form_tab.php'; ?>\n\n"
    . "            <!-- TAB 3 & 4: DRAFT PELAPORAN & LOG PENGUKURAN -->\n"
    . "            <?php require_once __DIR__ . '/includes/modules/monitoring_fm/fm_draft_list_tab.php'; ?>\n"
    . "        </div>\n"
    . "    </div>\n"
    . "</div>\n\n"
    . "<!-- MODALS PREVIEW & EDIT DRAFT LAPORAN -->\n"
    . "<?php require_once __DIR__ . '/includes/modules/monitoring_fm/fm_modals.php'; ?>\n\n"
    . "<!-- Leaflet.js Assets for GIS Map -->\n"
    . "<link rel=\"stylesheet\" href=\"https://unpkg.com/leaflet@1.9.4/dist/leaflet.css\" integrity=\"sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=\" crossorigin=\"\" />\n"
    . "<script src=\"https://unpkg.com/leaflet@1.9.4/dist/leaflet.js\" integrity=\"sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=\" crossorigin=\"\"></script>\n\n"
    . "<!-- Data GIS Ringan & Script Modular Monitoring FM -->\n"
    . "<script>\n"
    . "    const rfmStationsData = <?php echo json_encode(\$gisStations, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;\n"
    . "</script>\n"
    . "<script src=\"assets/js/pages/monitoring-fm.js?v=<?= filemtime(__DIR__ . '/assets/js/pages/monitoring-fm.js') ?>\"></script>\n\n"
    . "<?php require_once __DIR__ . '/includes/footer.php'; ?>\n";

file_put_contents($sourcePath, $modularContent);
echo "Successfully rewrote monitoring_radio_fm.php!\n";
echo "New total lines: " . count(file($sourcePath)) . " lines (reduced from $total lines)\n";
