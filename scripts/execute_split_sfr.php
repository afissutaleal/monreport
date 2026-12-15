<?php
// scripts/execute_split_sfr.php
$sourcePath = __DIR__ . '/../monitoring_spektrum.php';
$lines = file($sourcePath);
$total = count($lines);

// 1. Backend Handlers: from line 27 to line 855
$backendLines = array_slice($lines, 27, 855 - 27);
$handlerFile = "<?php\n"
             . "// includes/modules/monitoring_sfr/sfr_handlers.php\n"
             . "// Backend Handlers, Form Action, & New ROL Ingestion Logic untuk SFR\n\n"
             . implode("", $backendLines);
file_put_contents(__DIR__ . '/../includes/modules/monitoring_sfr/sfr_handlers.php', $handlerFile);
echo "Written includes/modules/monitoring_sfr/sfr_handlers.php (" . count($backendLines) . " lines)\n";

// 2. Tab Map: from line 1116 to line 1175
$mapLines = array_slice($lines, 1116, 1175 - 1116);
file_put_contents(__DIR__ . '/../includes/modules/monitoring_sfr/sfr_map_tab.php', implode("", $mapLines));
echo "Written includes/modules/monitoring_sfr/sfr_map_tab.php (" . count($mapLines) . " lines)\n";

// 3. Tab Form: from line 1175 to line 1497
$formLines = array_slice($lines, 1175, 1497 - 1175);
file_put_contents(__DIR__ . '/../includes/modules/monitoring_sfr/sfr_form_tab.php', implode("", $formLines));
echo "Written includes/modules/monitoring_sfr/sfr_form_tab.php (" . count($formLines) . " lines)\n";

// 4. Tab Drafts & New ROL: from line 1497 to line 1815
$draftRolLines = array_slice($lines, 1497, 1815 - 1497);
file_put_contents(__DIR__ . '/../includes/modules/monitoring_sfr/sfr_draft_newrol_tab.php', implode("", $draftRolLines));
echo "Written includes/modules/monitoring_sfr/sfr_draft_newrol_tab.php (" . count($draftRolLines) . " lines)\n";

// 5. Modals: from line 1815 to line 1935
$modalLines = array_slice($lines, 1815, 1935 - 1815);
file_put_contents(__DIR__ . '/../includes/modules/monitoring_sfr/sfr_modals.php', implode("", $modalLines));
echo "Written includes/modules/monitoring_sfr/sfr_modals.php (" . count($modalLines) . " lines)\n";

// 6. Rewrite monitoring_spektrum.php
$topLines = array_slice($lines, 0, 27);
$middleLines = array_slice($lines, 855, 1116 - 855);
$footerLines = array_slice($lines, 1935);

$compactSfr = implode("", $topLines)
            . "\n// Modular Backend Data Handlers & Ingestion\n"
            . "require_once __DIR__ . '/includes/modules/monitoring_sfr/sfr_handlers.php';\n\n"
            . implode("", $middleLines)
            . "\n            <!-- TAB 1: PETA GIS SEBARAN & STATUS KEPATUHAN ISR -->\n"
            . "            <?php require_once __DIR__ . '/includes/modules/monitoring_sfr/sfr_map_tab.php'; ?>\n\n"
            . "            <!-- TAB 2: FORMULIR INPUT HASIL UKUR SPEKTRUM & GENERATOR RESMI -->\n"
            . "            <?php require_once __DIR__ . '/includes/modules/monitoring_sfr/sfr_form_tab.php'; ?>\n\n"
            . "            <!-- TAB 3 & 4: DRAFT PELAPORAN & REKAP BULANAN NEW ROL KAB/KOTA -->\n"
            . "            <?php require_once __DIR__ . '/includes/modules/monitoring_sfr/sfr_draft_newrol_tab.php'; ?>\n"
            . "        </div>\n"
            . "    </div>\n"
            . "</div>\n\n"
            . "<!-- POP-UP MODAL DETAIL & DRAFT RESMI -->\n"
            . "<?php require_once __DIR__ . '/includes/modules/monitoring_sfr/sfr_modals.php'; ?>\n\n"
            . implode("", $footerLines);

file_put_contents($sourcePath, $compactSfr);
echo "Successfully compacted monitoring_spektrum.php from $total to " . count(file($sourcePath)) . " lines!\n";
