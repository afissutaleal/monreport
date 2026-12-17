<?php
// verification.php
// Menu Pelaporan - Pusat Verifikasi & Penandatanganan Digital oleh Katim & Kabalmon
require_once __DIR__ . '/includes/auth.php';
requireAuth();
require_once __DIR__ . '/includes/signature_helper.php';
require_once __DIR__ . '/includes/nota_dinas_helper.php';

$pdo = getDbConnection();
$currentUser = currentUser();
$pageTitle = "Menu Pelaporan & Verifikasi Digital";

$statusFilter = $_GET['status'] ?? '';
$catFilter = isset($_GET['cat']) ? (int)$_GET['cat'] : 0;
$officerFilter = isset($_GET['officer']) ? (int)$_GET['officer'] : 0;

$baseSelect = "
    SELECT r.*, c.name as category_name, c.code as category_code, c.short_title, c.badge_color,
           u.name as officer_name, u.nip as officer_nip, u.avatar as officer_avatar,
           ktm.name as katim_name, ktm.nip as katim_nip,
           kbm.name as kabalmon_name, kbm.nip as kabalmon_nip
    FROM monitoring_reports r
    JOIN monitoring_categories c ON r.category_id = c.id
    JOIN users u ON r.user_id = u.id
    LEFT JOIN users ktm ON r.katim_verified_by = ktm.id
    LEFT JOIN users kbm ON r.kabalmon_verified_by = kbm.id
";

// Filter tambahan kategori & petugas (berlaku untuk antrean resmi maupun Draft Saya)
$commonWhere = '';
$commonParams = [];
if (!empty($catFilter)) {
    $commonWhere .= " AND r.category_id = ?";
    $commonParams[] = $catFilter;
}
if (!empty($officerFilter)) {
    $stmtFindOff = $pdo->prepare("SELECT name FROM users WHERE id = ?");
    $stmtFindOff->execute([$officerFilter]);
    $filterOffName = $stmtFindOff->fetchColumn();
    if ($filterOffName) {
        $baseName = trim(explode(',', $filterOffName)[0]);
        $commonWhere .= " AND (r.user_id = ? OR r.technical_data LIKE ?)";
        $commonParams[] = $officerFilter;
        $commonParams[] = '%' . $baseName . '%';
    } else {
        $commonWhere .= " AND r.user_id = ?";
        $commonParams[] = $officerFilter;
    }
}

// Ambil Draft Saya: hanya draft buatan user login ATAU yang mencantumkan namanya di SPT
$stmtAllDrafts = $pdo->prepare($baseSelect . " WHERE r.status = 'draft'" . $commonWhere . " ORDER BY r.updated_at DESC, r.id DESC");
$stmtAllDrafts->execute($commonParams);
$myDraftReports = [];
foreach ($stmtAllDrafts->fetchAll() as $dr) {
    if ((int)($dr['user_id'] ?? 0) === (int)($currentUser['id'] ?? 0) || isUserInSptOfficers($currentUser, $dr)) {
        $myDraftReports[] = $dr;
    }
}
$myDraftCount = count($myDraftReports);

if ($statusFilter === 'draft') {
    $reports = $myDraftReports;
} else {
    $sql = $baseSelect . " WHERE r.status != 'draft'" . $commonWhere;
    $params = $commonParams;
    if (!empty($statusFilter)) {
        $sql .= " AND r.status = ?";
        $params[] = $statusFilter;
    }
    $sql .= " ORDER BY CASE 
                WHEN r.status = 'submitted' THEN 0 
                WHEN r.status = 'verified_katim' THEN 1 
                WHEN r.status = 'revision' THEN 2 
                ELSE 3 
              END, r.date_monitored DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $reports = $stmt->fetchAll();
}

// Categories List with complete metadata
$categories = $pdo->query("SELECT id, code, name, short_title, description, icon, badge_color, material_icon, target_annual, unit FROM monitoring_categories ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);

// Map categories by ID for fast lookup
$catMap = [];
foreach ($categories as $c) {
    $catMap[$c['id']] = $c;
}
$activeCategory = ($catFilter > 0 && isset($catMap[$catFilter])) ? $catMap[$catFilter] : null;

// Total counts per category (reports not in draft)
$categoryCounts = $pdo->query("SELECT category_id, COUNT(*) as cnt FROM monitoring_reports WHERE status != 'draft' GROUP BY category_id")->fetchAll(PDO::FETCH_KEY_PAIR);

// Define structured category grouping for neat display
$categoryGroups = [
    'Spektrum Frekuensi Radio (SFR)' => [
        'icon' => '📡',
        'ids' => [1, 2, 3, 4, 5]
    ],
    'Standardisasi & Perangkat (APT)' => [
        'icon' => '📱',
        'ids' => [6]
    ],
    'Operasi Penertiban & Penegakan Hukum' => [
        'icon' => '⚖️',
        'ids' => [7, 8]
    ],
    'Gangguan & Kualitas Layanan (QoS)' => [
        'icon' => '🔍',
        'ids' => [10, 11, 9]
    ]
];

// List of all officers & personnel
$officersList = [];
try {
    $stmtOff = $pdo->query("
        SELECT id, name, nip, jabatan, role 
        FROM users 
        ORDER BY name ASC
    ");
    $officersList = $stmtOff->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $officersList = [];
}

// Global total non-draft reports across all categories
$globalTotalAll = (int)$pdo->query("SELECT COUNT(*) FROM monitoring_reports WHERE status != 'draft'")->fetchColumn();

// Scoped status counts (if category is filtered, status counts reflect that category)
$statusCountsBaseSql = "SELECT COUNT(*) FROM monitoring_reports WHERE status != 'draft'";
$statusCountsBaseParams = [];
if ($catFilter > 0) {
    $statusCountsBaseSql .= " AND category_id = ?";
    $statusCountsBaseParams[] = $catFilter;
}

$cStmt = $pdo->prepare($statusCountsBaseSql);
$cStmt->execute($statusCountsBaseParams);
$totalAll = (int)$cStmt->fetchColumn();

$cStmt = $pdo->prepare($statusCountsBaseSql . " AND status = 'submitted'");
$cStmt->execute($statusCountsBaseParams);
$totalPendingKatim = (int)$cStmt->fetchColumn();

$cStmt = $pdo->prepare($statusCountsBaseSql . " AND status = 'verified_katim'");
$cStmt->execute($statusCountsBaseParams);
$totalPendingKabalmon = (int)$cStmt->fetchColumn();

$cStmt = $pdo->prepare($statusCountsBaseSql . " AND status = 'verified'");
$cStmt->execute($statusCountsBaseParams);
$totalVerified = (int)$cStmt->fetchColumn();

$cStmt = $pdo->prepare($statusCountsBaseSql . " AND status = 'revision'");
$cStmt->execute($statusCountsBaseParams);
$totalRevision = (int)$cStmt->fetchColumn();

// Analytics for Bento Dashboard: Monthly activity (Jan-Dec) & Top categories
$monthlyCounts = array_fill(1, 12, 0);
$monthlyVerifiedCounts = array_fill(1, 12, 0);
$heatmapMatrix = []; // [cat_id][month] => count
try {
    $stMon = $pdo->query("SELECT category_id, MONTH(date_monitored) as m, status, COUNT(*) as cnt FROM monitoring_reports WHERE status != 'draft' AND date_monitored IS NOT NULL GROUP BY category_id, MONTH(date_monitored), status");
    foreach ($stMon->fetchAll(PDO::FETCH_ASSOC) as $mr) {
        $m = (int)$mr['m'];
        $cid = (int)$mr['category_id'];
        $cnt = (int)$mr['cnt'];
        if ($m >= 1 && $m <= 12) {
            $monthlyCounts[$m] += $cnt;
            if ($mr['status'] === 'verified') {
                $monthlyVerifiedCounts[$m] += $cnt;
            }
            $heatmapMatrix[$cid][$m] = ($heatmapMatrix[$cid][$m] ?? 0) + $cnt;
        }
    }
} catch (Exception $e) {}

// Recent / Upcoming Schedules for middle Bento card
$bentoSchedules = [];
try {
    $bentoSchedules = $pdo->query("SELECT s.id, s.title, s.start_date, s.status, u.name as leader_name FROM monitoring_schedules s LEFT JOIN users u ON s.leader_id = u.id ORDER BY CASE WHEN s.status = 'in_progress' THEN 1 WHEN s.status = 'scheduled' THEN 2 ELSE 3 END, s.start_date DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// Recent Reports for Bottom-Middle Bento card
$bentoRecentReports = [];
try {
    $bentoRecentReports = $pdo->query("SELECT r.id, r.report_code, r.title, r.status, r.updated_at, r.date_monitored, u.name as officer_name, c.short_title FROM monitoring_reports r JOIN users u ON r.user_id = u.id JOIN monitoring_categories c ON r.category_id = c.id WHERE r.status != 'draft' ORDER BY r.updated_at DESC, r.id DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// Top Active Officers (Kontribusi Petugas)
$topActiveOfficers = [];
try {
    $topActiveOfficers = $pdo->query("
        SELECT u.id, u.name, u.avatar, u.jabatan,
               COUNT(r.id) as total_cnt,
               SUM(CASE WHEN r.status = 'verified' THEN 1 ELSE 0 END) as tte_cnt
        FROM users u
        JOIN monitoring_reports r ON r.user_id = u.id
        WHERE r.status != 'draft'
        GROUP BY u.id, u.name, u.avatar, u.jabatan
        ORDER BY total_cnt DESC, tte_cnt DESC
        LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// Priority Queue: Oldest reports waiting for TTE or stuck in revision
$priorityPendingReports = [];
try {
    $priorityPendingReports = $pdo->query("
        SELECT r.id, r.report_code, r.title, r.status, r.date_monitored, r.updated_at,
               c.short_title, DATEDIFF(CURDATE(), COALESCE(DATE(r.updated_at), r.date_monitored)) as wait_days
        FROM monitoring_reports r
        JOIN monitoring_categories c ON r.category_id = c.id
        WHERE r.status IN ('submitted', 'verified_katim', 'revision')
        ORDER BY COALESCE(r.updated_at, r.date_monitored) ASC
        LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// Helper to build URL preserving category, status, and officer filters
if (!function_exists('buildFilterUrl')) {
    function buildFilterUrl($newCat = null, $newStatus = null, $curCat = 0, $curStatus = '', $newOfficer = null, $curOfficer = 0) {
        $c = ($newCat !== null) ? $newCat : $curCat;
        $s = ($newStatus !== null) ? $newStatus : $curStatus;
        $o = ($newOfficer !== null) ? $newOfficer : $curOfficer;
        $params = [];
        if (!empty($s)) {
            $params['status'] = $s;
        }
        if ($c > 0) {
            $params['cat'] = (int)$c;
        }
        if ($o > 0) {
            $params['officer'] = (int)$o;
        }
        return 'verification.php' . (!empty($params) ? '?' . http_build_query($params) : '');
    }
}

// Helper to format string into Title Case (Capitalized First Letters) while preserving acronyms and stripping frequency
if (!function_exists('formatCapitalWords')) {
    function formatCapitalWords($string, $removeFreq = false) {
        if (empty($string) || trim($string) === '-') return '-';
        $string = trim($string);

        if ($removeFreq) {
            // Hapus frekuensi dalam kurung jika ada (misal: (90.1 MHz), (101.9 MHz))
            $string = preg_replace('/\s*\([\d\.]+\s*(?:MHz|GHz|kHz)\)/i', '', $string);
            // Hapus frekuensi dengan pemisah strip/titik dua jika ada
            $string = preg_replace('/\s*[-–—:]\s*[\d\.]+\s*(?:MHz|GHz|kHz)\b/i', '', $string);
        }
        // Hapus nomor SPT dalam kurung siku jika ada
        $string = preg_replace('/\s*\[[^\]]*(?:BALMON|KP\.\d+|SPT)[^\]]*\]/i', '', $string);

        // Jika string mengandung huruf kapital berturut-turut (misal teks all-caps dari input lama)
        if (preg_match('/[A-Z]{4,}/', $string)) {
            $words = explode(' ', $string);
            $standardAcronyms = ['RRI', 'TVRI', 'LPP', 'IKN', 'QOS', 'SPT', 'BTS', 'ISP', 'GSM', 'LTE', 'DVB-T2', 'UHF', 'VHF', 'HF', 'MUX', 'APT', 'RI', 'RT', 'RW', 'KIPP', 'ISR'];
            
            $newWords = [];
            foreach ($words as $w) {
                $cleanW = trim($w, '.,()➔');
                if (in_array(strtoupper($cleanW), $standardAcronyms)) {
                    $newWords[] = $w;
                } elseif (preg_match('/^[A-Z]{2,}$/', $cleanW)) {
                    if (strtoupper($cleanW) === 'PT') {
                        $newWords[] = 'PT.';
                    } elseif (strtoupper($cleanW) === 'CV') {
                        $newWords[] = 'CV.';
                    } elseif (strtoupper($cleanW) === 'UD') {
                        $newWords[] = 'UD.';
                    } else {
                        $leadingChar = '';
                        $trailingChar = '';
                        if (strpos($w, '(') === 0) $leadingChar = '(';
                        if (substr($w, -1) === ')') $trailingChar = ')';
                        if (substr($w, -1) === ',') $trailingChar = ',';
                        if (substr($w, -1) === '.') $trailingChar = '.';
                        
                        $newWords[] = $leadingChar . ucfirst(strtolower($cleanW)) . $trailingChar;
                    }
                } else {
                    $newWords[] = $w;
                }
            }
            $string = implode(' ', $newWords);
        }

        // Normalisasi huruf kapital pada awal kata (Title Case)
        $string = preg_replace_callback('/\b([a-z])/u', function($m) {
            return strtoupper($m[1]);
        }, $string);

        // Pertahankan huruf kecil untuk kata sambung / preposisi di tengah teks
        $lowercaseWords = ['dan', 'di', 'ke', 'dari', 'pada', 'untuk', 'yang', 'atau', 'serta'];
        foreach ($lowercaseWords as $lw) {
            $string = preg_replace('/\s+' . ucfirst($lw) . '\s+/u', ' ' . $lw . ' ', $string);
        }

        // Format standar penulisan alamat / badan usaha
        $string = preg_replace('/\bJl\b/i', 'Jl.', $string);
        $string = preg_replace('/\bGg\b/i', 'Gg.', $string);
        $string = preg_replace('/\bNo\b/i', 'No.', $string);
        $string = preg_replace('/\bRt\b/i', 'RT.', $string);
        $string = preg_replace('/\bRw\b/i', 'RW.', $string);
        $string = preg_replace('/\bPt\b/i', 'PT.', $string);
        $string = preg_replace('/\bPt\.\b/i', 'PT.', $string);

        // Bersihkan tanda baca ganda jika ada
        $string = str_replace('..', '.', $string);
        $string = str_replace(',.', ',', $string);

        return trim($string);
    }
}

// Category page routes mapping
$categoryPageMap = [
    1 => 'monitoring_spektrum.php',
    2 => 'monitoring_microwavelink.php',
    3 => 'monitoring_radio_fm.php',
    4 => 'monitoring_tv_digital.php',
    5 => 'monitoring_hf.php',
    6 => 'monitoring_alat.php',
    7 => 'monitoring_penertiban_frekuensi.php',
    8 => 'monitoring_penertiban_alat.php',
    9 => 'monitoring_penugasan_lainnya.php',
    10 => 'monitoring_penanganan_gangguan.php',
    11 => 'monitoring_kualitas_layanan.php',
];

$kabalmonInfo = getKabalmonUser();
$isUserKabalmon = ((int)($currentUser['id'] ?? 0) === (int)$kabalmonInfo['id'] || ($currentUser['role'] ?? '') === 'kepala_balai');
$isUserKatim = (($currentUser['role'] ?? '') === 'koordinator');

// Warna aksen ringan per kategori agar mudah dikenali sekilas
$catAccentMap = [
    1 => '#0070E0', 2 => '#0EA5E9', 3 => '#8B5CF6', 4 => '#6366F1', 5 => '#14B8A6',
    6 => '#EC4899', 7 => '#EF4444', 8 => '#F97316', 9 => '#64748B', 10 => '#EAB308', 11 => '#10B981'
];

// Siapkan daftar laporan siap render (termasuk hak TTE yang akurat per baris)
$preparedReports = [];
$reportsByCat = [];
foreach ($reports as $rep) {
    $cid = (int)$rep['category_id'];
    $tech = json_decode($rep['technical_data'] ?? '{}', true) ?: [];
    $sptNo = $tech['spt_data']['spt_number']
        ?? ($tech['raw_row']['spt_no']
        ?? ($tech['warrant_number']
        ?? ($tech['spt_number'] ?? '')));
    $cleanTitle = trim(preg_replace('/\s*\[[^\]]*(?:BALMON|KP\.\d+|SPT)[^\]]*\]/i', '', (string)$rep['title']));
    $formattedTitle = formatCapitalWords($cleanTitle, true);
    $formattedTarget = !empty($rep['target_name']) ? formatCapitalWords($rep['target_name']) : '';
    $formattedLoc = formatCapitalWords($rep['location'] ?: '-');
    $dateTxt = !empty($rep['date_monitored']) ? date('d M Y', strtotime($rep['date_monitored'])) : '-';
    $catShort = $catMap[$cid]['short_title'] ?? ($rep['short_title'] ?: $rep['category_name']);
    $catColor = $catAccentMap[$cid] ?? '#0070E0';

    $desKatim = getDesignatedKatimForReport($rep, $pdo);
    $canSignKatim = ($rep['status'] === 'submitted' && (int)($currentUser['id'] ?? 0) === (int)$desKatim['id']);
    $canSignKabalmon = ($rep['status'] === 'verified_katim' && $isUserKabalmon);
    $canSubmitDraft = (in_array($rep['status'], ['draft', 'revision'], true) && isUserInSptOfficers($currentUser, $rep));

    $item = [
        'raw'              => $rep,
        'id'               => (int)$rep['id'],
        'cat_id'           => $cid,
        'cat_short'        => $catShort,
        'cat_color'        => $catColor,
        'code'             => (string)$rep['report_code'],
        'title'            => $formattedTitle,
        'target'           => $formattedTarget,
        'location'         => $formattedLoc,
        'date_txt'         => $dateTxt,
        'officer_name'     => (string)($rep['officer_name'] ?: '-'),
        'spt_no'           => (string)$sptNo,
        'status'           => (string)$rep['status'],
        'can_sign_katim'   => $canSignKatim,
        'can_sign_kabalmon'=> $canSignKabalmon,
        'can_submit_draft' => $canSubmitDraft,
        'katim_name'       => (string)($rep['katim_name'] ?: $desKatim['name']),
        'search_blob'      => strtolower($rep['report_code'] . ' ' . $formattedTitle . ' ' . $formattedTarget . ' ' . $formattedLoc . ' ' . ($rep['officer_name'] ?? '') . ' ' . $catShort . ' ' . $sptNo),
    ];
    $preparedReports[] = $item;
    $reportsByCat[$cid][] = $item;
}

$orderedCatSections = [];
foreach ($categories as $catMeta) {
    $cid = (int)$catMeta['id'];
    if (!empty($reportsByCat[$cid])) {
        $orderedCatSections[] = ['meta' => $catMeta, 'items' => $reportsByCat[$cid]];
    }
}

$roleSubtitle = 'Pantau seluruh berkas pelaporan & progres verifikasi berjenjang secara ringkas';
if ($isUserKabalmon) {
    $roleSubtitle = $totalPendingKabalmon > 0
        ? "Ada {$totalPendingKabalmon} berkas menunggu pengesahan & TTE Kepala Balai"
        : 'Seluruh berkas yang masuk telah selesai disahkan';
} elseif ($isUserKatim) {
    $roleSubtitle = $totalPendingKatim > 0
        ? "Ada {$totalPendingKatim} berkas masuk menunggu telaah & TTE Nota Dinas Katim"
        : 'Seluruh berkas untuk tahap verifikasi Katim telah selesai';
}

require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/nav_header.php';
require_once __DIR__ . '/includes/chatbox.php';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<style>
/* Bento Command Center (Adapts Automatically to MonReport Light & Dark Themes) */
.rp-bento-root {
    color: var(--mr-ink, #0f172a);
}

.rp-card {
    background: var(--mr-surface, #ffffff);
    border: 1px solid var(--mr-border, #e2e8f0);
    border-radius: 16px;
    padding: 18px;
    height: 100%;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    box-shadow: var(--mr-shadow, 0 4px 20px rgba(15, 23, 42, 0.045));
}

.rp-card-title {
    font-size: 13.5px;
    font-weight: 700;
    color: var(--mr-ink, #0f172a);
    margin-bottom: 12px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}

.rp-ink { color: var(--mr-ink, #0f172a) !important; }
.rp-muted { color: var(--mr-muted, #64748b) !important; }
.rp-border-top { border-top: 1px solid var(--mr-border, #e2e8f0) !important; }
.rp-border-bottom { border-bottom: 1px solid var(--mr-border, #e2e8f0) !important; }
.rp-inset-row {
    background: var(--mr-surface-inset, #f8fafc);
    border: 1px solid var(--mr-border, #e2e8f0);
}

.rp-topbar-search {
    position: relative;
    min-width: 230px;
}
.rp-topbar-search i {
    position: absolute;
    left: 13px;
    top: 50%;
    transform: translateY(-50%);
    color: var(--mr-muted, #64748b);
    font-size: 12px;
}
.rp-topbar-search input {
    width: 100%;
    background: var(--mr-surface, #ffffff);
    border: 1px solid var(--mr-border, #e2e8f0);
    color: var(--mr-ink, #0f172a);
    border-radius: 10px;
    padding: 7px 12px 7px 34px;
    font-size: 12.5px;
    outline: none;
}
.rp-topbar-search input::placeholder { color: var(--mr-muted, #94a3b8); }
.rp-topbar-search input:focus { border-color: var(--mr-accent, #0070e0); }

.rp-btn-new {
    background: var(--mr-accent, #0070e0);
    color: #ffffff !important;
    border: none;
    border-radius: 10px;
    padding: 8px 15px;
    font-size: 12.5px;
    font-weight: 700;
    text-decoration: none !important;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    box-shadow: 0 4px 14px rgba(0, 112, 224, 0.25);
}
.rp-btn-new:hover { filter: brightness(1.08); }

/* Treemap Distribution Card */
.rp-treemap {
    display: grid;
    grid-template-columns: 1.15fr 1fr;
    grid-template-rows: 1fr 1fr;
    gap: 6px;
    min-height: 128px;
}
.rp-tm-tile {
    border-radius: 10px;
    padding: 10px 12px;
    color: #ffffff !important;
    text-decoration: none !important;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    transition: transform 0.15s ease, filter 0.15s ease;
}
.rp-tm-tile:hover { transform: translateY(-2px); filter: brightness(1.08); }
.rp-tm-tile.tm-big { grid-row: 1 / 3; background: linear-gradient(145deg, #7c3aed, #5b21b6); }
.rp-tm-tile.tm-blue { background: linear-gradient(145deg, #3b82f6, #1d4ed8); }
.rp-tm-subrow { display: grid; grid-template-columns: 1fr 1fr; gap: 6px; }
.rp-tm-tile.tm-green { background: linear-gradient(145deg, #10b981, #047857); }
.rp-tm-tile.tm-amber { background: linear-gradient(145deg, #f59e0b, #d97706); }

/* Mini Sparkline Bars */
.rp-spark-bars {
    display: flex;
    align-items: flex-end;
    gap: 3px;
    height: 44px;
}
.rp-spark-bar {
    width: 6px;
    border-radius: 3px 3px 0 0;
    min-height: 6px;
}
.rp-kv-row {
    display: flex;
    justify-content: space-between;
    font-size: 11.5px;
    color: var(--mr-muted, #64748b);
    padding: 2px 0;
}
.rp-kv-row strong { color: var(--mr-ink, #0f172a); }

/* Report Library Cards (Theme-Aware) */
.rp-lib-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(235px, 1fr));
    gap: 10px;
}
.rp-lib-item {
    background: var(--mr-surface-inset, #f8fafc);
    border: 1px solid var(--mr-border, #e2e8f0);
    border-radius: 12px;
    padding: 13px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 10px;
    transition: border-color 0.16s ease, box-shadow 0.16s ease;
}
.rp-lib-item:hover {
    border-color: var(--mr-accent, #0070e0);
    box-shadow: 0 6px 18px rgba(15, 23, 42, 0.06);
}
.rp-lib-icon {
    width: 32px;
    height: 32px;
    border-radius: 8px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
    flex-shrink: 0;
}
.rp-lib-tab {
    font-size: 12px;
    font-weight: 600;
    color: var(--mr-muted, #64748b);
    text-decoration: none !important;
    padding-bottom: 6px;
    border-bottom: 2px solid transparent;
}
.rp-lib-tab.active, .rp-lib-tab:hover {
    color: var(--mr-accent, #0070e0);
    border-bottom-color: var(--mr-accent, #0070e0);
}

/* AI Assistant Card (Theme-Aware Soft Accent) */
.rp-ai-card {
    background: linear-gradient(155deg, rgba(99, 102, 241, 0.09) 0%, rgba(139, 92, 246, 0.12) 100%);
    border: 1px solid rgba(99, 102, 241, 0.25);
    border-radius: 16px;
    padding: 18px;
    height: 100%;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}
body[data-theme-version="dark"] .rp-ai-card {
    background: linear-gradient(155deg, rgba(88, 28, 135, 0.45) 0%, rgba(49, 46, 129, 0.55) 100%);
    border-color: rgba(167, 139, 250, 0.35);
}
.rp-ai-textarea {
    width: 100%;
    background: var(--mr-surface, #ffffff);
    border: 1px solid var(--mr-border, #e2e8f0);
    border-radius: 10px;
    color: var(--mr-ink, #0f172a);
    font-size: 12px;
    padding: 10px;
    resize: none;
    outline: none;
}
.rp-ai-textarea::placeholder { color: var(--mr-muted, #94a3b8); }

/* Heatmap Grid */
.rp-heatmap-row {
    display: grid;
    grid-template-columns: 110px repeat(12, 1fr);
    gap: 4px;
    align-items: center;
    margin-bottom: 4px;
}
.rp-hm-cell {
    height: 18px;
    border-radius: 4px;
    background: var(--mr-surface-inset, #eef2f6);
    border: 1px solid var(--mr-border, rgba(15, 23, 42, 0.06));
}
.rp-hm-cell.lvl-1 { background: rgba(99, 102, 241, 0.28); }
.rp-hm-cell.lvl-2 { background: rgba(99, 102, 241, 0.52); }
.rp-hm-cell.lvl-3 { background: rgba(99, 102, 241, 0.78); }
.rp-hm-cell.lvl-4 { background: #6366f1; }

/* Theme-Aware Table & Controls inside Bento */
.rp-bento-root .vp-table th {
    background: var(--mr-surface-inset, #f8fafc);
    color: var(--mr-muted, #64748b);
    border-bottom: 1px solid var(--mr-border, #e2e8f0);
}
.rp-bento-root .vp-table td {
    color: var(--mr-ink, #0f172a);
    border-bottom: 1px solid var(--mr-border, #e2e8f0);
}
.rp-bento-root .vp-table tbody tr:hover {
    background: var(--mr-surface-inset, #f8fafc);
}
.rp-bento-root .vp-control {
    background: var(--mr-surface, #ffffff);
    border-color: var(--mr-border, #e2e8f0);
    color: var(--mr-ink, #0f172a);
}

.vp-shell {
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 16px;
    box-shadow: 0 2px 12px rgba(15, 23, 42, 0.04);
}
body[data-theme-version="dark"] .vp-shell {
    background: #11192B;
    border-color: rgba(148, 163, 184, 0.16);
}

/* View Mode Switcher */
.vp-mode-switch {
    display: inline-flex;
    align-items: center;
    background: #F1F5F9;
    border: 1px solid #E2E8F0;
    border-radius: 999px;
    padding: 3px;
    gap: 2px;
}
body[data-theme-version="dark"] .vp-mode-switch {
    background: #0B1220;
    border-color: rgba(148, 163, 184, 0.2);
}
.vp-mode-btn {
    border: 0;
    background: transparent;
    color: #475569;
    font-size: 12px;
    font-weight: 700;
    padding: 5px 13px;
    border-radius: 999px;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    cursor: pointer;
    transition: all 0.16s ease;
}
.vp-mode-btn:hover { color: #0F172A; }
.vp-mode-btn.active {
    background: #FFFFFF;
    color: #0070E0;
    box-shadow: 0 1px 4px rgba(15, 23, 42, 0.12);
}
body[data-theme-version="dark"] .vp-mode-btn { color: #94A3B8; }
body[data-theme-version="dark"] .vp-mode-btn.active { background: #1E293B; color: #60A5FA; }

/* Clickable Status KPI Tabs */
.vp-status-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
    gap: 10px;
    margin-bottom: 14px;
}
.vp-stat-tab {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 12px 15px;
    border-radius: 14px;
    background: #FFFFFF;
    border: 1.5px solid #E2E8F0;
    text-decoration: none !important;
    transition: all 0.16s ease;
    cursor: pointer;
}
.vp-stat-tab:hover {
    border-color: #94A3B8;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.05);
}
.vp-stat-tab.active {
    border-color: var(--st-accent, #0070E0);
    background: var(--st-bg, rgba(0, 112, 224, 0.05));
    box-shadow: 0 2px 10px rgba(0, 112, 224, 0.08);
}
body[data-theme-version="dark"] .vp-stat-tab {
    background: #11192B;
    border-color: rgba(148, 163, 184, 0.18);
}
.vp-stat-label {
    font-size: 11.5px;
    font-weight: 700;
    color: #64748B;
    display: flex;
    align-items: center;
    gap: 6px;
}
.vp-stat-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    flex-shrink: 0;
}
.vp-stat-num {
    font-size: 20px;
    font-weight: 800;
    line-height: 1.1;
    color: #0F172A;
}
body[data-theme-version="dark"] .vp-stat-num { color: #F8FAFC; }

/* Filter Bar */
.vp-filter-bar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
    padding: 12px 16px;
    border-bottom: 1px solid #EEF2F6;
}
body[data-theme-version="dark"] .vp-filter-bar { border-bottom-color: rgba(148, 163, 184, 0.14); }
.vp-input-wrap {
    position: relative;
    flex: 1 1 240px;
    min-width: 200px;
}
.vp-input-wrap i {
    position: absolute;
    left: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: #94A3B8;
    font-size: 12px;
    pointer-events: none;
}
.vp-control {
    height: 36px;
    border-radius: 10px;
    border: 1px solid #CBD5E1;
    font-size: 12.5px;
    font-weight: 600;
    padding: 0 12px;
    background-color: #FFFFFF;
    color: #1E293B;
}
.vp-input-wrap .vp-control { padding-left: 34px; width: 100%; }
.vp-control:focus { border-color: #0070E0; box-shadow: 0 0 0 3px rgba(0, 112, 224, 0.12); outline: none; }
body[data-theme-version="dark"] .vp-control {
    background-color: #0B1220;
    border-color: rgba(148, 163, 184, 0.22);
    color: #F1F5F9;
}

/* Unified Clean Table (View 1: Ringkas & View 3: Per Kegiatan) */
.vp-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    margin: 0;
}
.vp-table th {
    font-size: 10.5px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: #475569;
    padding: 12px 14px;
    border-bottom: 1.5px solid #E2E8F0;
    background: linear-gradient(180deg, #F8FAFC 0%, #F1F5F9 100%);
    white-space: nowrap;
}
.vp-table td {
    padding: 12px 14px;
    border-bottom: 1px solid #F1F5F9;
    font-size: 12.5px;
    vertical-align: middle;
    transition: background-color 0.14s ease;
}
.vp-table tbody tr:last-child td { border-bottom: none; }
.vp-table tbody tr:hover td { background: rgba(0, 112, 224, 0.035); }
body[data-theme-version="dark"] .vp-table th {
    background: #0B1220;
    border-bottom-color: rgba(148, 163, 184, 0.22);
    color: #94A3B8;
}
body[data-theme-version="dark"] .vp-table td {
    border-bottom-color: rgba(148, 163, 184, 0.12);
}
body[data-theme-version="dark"] .vp-table tbody tr:hover td { background: rgba(56, 189, 248, 0.06); }

@media (max-width: 767.98px) {
    .vp-status-grid {
        display: flex !important;
        flex-wrap: nowrap !important;
        overflow-x: auto !important;
        gap: 8px !important;
        padding-bottom: 6px;
        margin-bottom: 10px !important;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: none;
    }
    .vp-status-grid::-webkit-scrollbar { display: none; }
    .vp-stat-tab {
        flex: 0 0 auto;
        min-width: 128px;
        padding: 9px 12px !important;
        border-radius: 12px !important;
    }
    .vp-stat-num { font-size: 16px !important; }
    .vp-filter-bar {
        padding: 10px 12px !important;
        gap: 6px !important;
    }
    .vp-input-wrap {
        flex: 0 0 100% !important;
        min-width: 0 !important;
    }
    .vp-filter-bar select.vp-control {
        flex: 1 1 calc(50% - 4px) !important;
        min-width: 0 !important;
        font-size: 12px !important;
    }
    #vpView_ringkas .table-responsive,
    #vpView_kegiatan .table-responsive {
        overflow-x: visible !important;
    }
    .vp-table thead { display: none; }
    .vp-table, .vp-table tbody { display: block; width: 100%; }
    .vp-table tbody tr {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px 8px;
        margin: 10px 12px;
        padding: 13px 14px;
        border-radius: 16px;
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        box-shadow: 0 4px 14px rgba(15, 23, 42, 0.05);
    }
    body[data-theme-version="dark"] .vp-table tbody tr {
        background: #11192B;
        border-color: rgba(148, 163, 184, 0.18);
    }
    .vp-table tbody tr td {
        display: block;
        padding: 0 !important;
        border: 0 !important;
        background: transparent !important;
        max-width: 100%;
    }
    .vp-table tbody tr td:nth-child(1) { order: 1; }
    .vp-table tbody tr td:nth-child(3) { order: 2; }
    .vp-table tbody tr td:nth-child(7) { order: 3; margin-left: auto; text-align: right !important; }
    .vp-table tbody tr td:nth-child(2) { order: 4; flex: 0 0 100%; margin: 3px 0 2px; }
    .vp-table tbody tr td:nth-child(2) a { font-size: 13.5px !important; font-weight: 700 !important; }
    .vp-table tbody tr td:nth-child(4) { order: 5; font-size: 11.5px; }
    .vp-table tbody tr td:nth-child(5) { order: 6; font-size: 11.5px; }
    .vp-table tbody tr td:nth-child(6) { order: 7; font-size: 11.5px; }
    .vp-table tbody tr td:nth-child(5) span,
    .vp-table tbody tr td:nth-child(6) span { max-width: 100% !important; white-space: normal !important; }
    .vp-table tbody tr td:nth-child(8) {
        order: 8;
        flex: 0 0 100%;
        border-top: 1px dashed #E2E8F0 !important;
        padding-top: 9px !important;
        margin-top: 4px;
        text-align: right !important;
    }
    body[data-theme-version="dark"] .vp-table tbody tr td:nth-child(8) {
        border-top-color: rgba(148, 163, 184, 0.18) !important;
    }
}

/* 3-Step Visual Progress Dots */
.vp-steps {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    margin-top: 3px;
}
.vp-step-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: #CBD5E1;
}
.vp-step-dot.done { background: #10B981; }
.vp-step-dot.wait-katim { background: #F59E0B; }
.vp-step-dot.wait-kbm { background: #0EA5E9; }
.vp-step-dot.rev { background: #EF4444; }
.vp-step-line {
    width: 12px;
    height: 2px;
    background: #E2E8F0;
    border-radius: 2px;
}
.vp-step-line.done { background: #10B981; }

/* Card Grid (View 2: Kartu) */
.vp-card-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(310px, 1fr));
    gap: 14px;
    padding: 16px;
}
.vp-item-card {
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 14px;
    padding: 15px 16px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    gap: 10px;
    transition: all 0.16s ease;
    border-top: 3px solid var(--cat-c, #0070E0);
}
.vp-item-card:hover {
    border-color: #CBD5E1;
    border-top-color: var(--cat-c, #0070E0);
    box-shadow: 0 6px 18px rgba(15, 23, 42, 0.06);
    transform: translateY(-2px);
}
body[data-theme-version="dark"] .vp-item-card {
    background: #0F172A;
    border-color: rgba(148, 163, 184, 0.18);
}

/* Accordion Per Kegiatan (View 3: Per Kegiatan) */
.vp-acc-item {
    border-bottom: 1px solid #E2E8F0;
}
.vp-acc-item:last-child { border-bottom: none; }
.vp-acc-head {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 13px 16px;
    background: #FFFFFF;
    cursor: pointer;
    user-select: none;
    transition: background 0.15s ease;
}
.vp-acc-head:hover { background: #F8FAFC; }
body[data-theme-version="dark"] .vp-acc-head { background: #11192B; }
body[data-theme-version="dark"] .vp-acc-head:hover { background: rgba(255,255,255,0.03); }
.vp-acc-chevron {
    transition: transform 0.2s ease;
    color: #64748B;
}
.vp-acc-head.open .vp-acc-chevron { transform: rotate(180deg); }

.vp-pager {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 12px 16px;
    border-top: 1px solid #EEF2F6;
    font-size: 12px;
}
body[data-theme-version="dark"] .vp-pager { border-top-color: rgba(148, 163, 184, 0.14); }
</style>

<?php
if (!function_exists('vpRenderStatusHtml')) {
    function vpRenderStatusHtml(string $status): string {
        if ($status === 'verified') {
            return '<span class="badge rounded-pill fs-10.5 fw-bold px-2.5 py-1" style="background:rgba(16,185,129,.14);color:#059669;"><i class="fa fa-check-circle me-1"></i>Sudah di TTE</span>'
                 . '<div class="vp-steps" title="Petugas ✓ → Katim ✓ → Kabalmon ✓"><span class="vp-step-dot done"></span><span class="vp-step-line done"></span><span class="vp-step-dot done"></span><span class="vp-step-line done"></span><span class="vp-step-dot done"></span></div>';
        }
        if ($status === 'verified_katim') {
            return '<span class="badge rounded-pill fs-10.5 fw-bold px-2.5 py-1" style="background:rgba(14,165,233,.14);color:#0284C7;">Tunggu Kabalmon</span>'
                 . '<div class="vp-steps" title="Petugas ✓ → Katim ✓ → Menunggu Kabalmon"><span class="vp-step-dot done"></span><span class="vp-step-line done"></span><span class="vp-step-dot done"></span><span class="vp-step-line"></span><span class="vp-step-dot wait-kbm"></span></div>';
        }
        if ($status === 'submitted') {
            return '<span class="badge rounded-pill fs-10.5 fw-bold px-2.5 py-1" style="background:rgba(245,158,11,.16);color:#D97706;">Tunggu Katim</span>'
                 . '<div class="vp-steps" title="Petugas ✓ → Menunggu Katim → Kabalmon"><span class="vp-step-dot done"></span><span class="vp-step-line"></span><span class="vp-step-dot wait-katim"></span><span class="vp-step-line"></span><span class="vp-step-dot"></span></div>';
        }
        if ($status === 'revision') {
            return '<span class="badge rounded-pill fs-10.5 fw-bold px-2.5 py-1" style="background:rgba(239,68,68,.14);color:#DC2626;"><i class="fa fa-rotate-left me-1"></i>Revisi</span>'
                 . '<div class="vp-steps" title="Dikembalikan untuk revisi"><span class="vp-step-dot rev"></span><span class="vp-step-line"></span><span class="vp-step-dot"></span><span class="vp-step-line"></span><span class="vp-step-dot"></span></div>';
        }
        if ($status === 'draft') {
            return '<span class="badge rounded-pill fs-10.5 fw-bold px-2.5 py-1" style="background:rgba(124,58,237,.12);color:#7C3AED;"><i class="fa fa-file-pen me-1"></i>Draft</span>'
                 . '<div class="vp-steps" title="Draft — belum disubmit ke Katim"><span class="vp-step-dot"></span><span class="vp-step-line"></span><span class="vp-step-dot"></span><span class="vp-step-line"></span><span class="vp-step-dot"></span></div>';
        }
        return '<span class="badge bg-light text-muted border rounded-pill fs-10.5 px-2.5 py-1">' . strtoupper(htmlspecialchars($status)) . '</span>';
    }
}
if (!function_exists('vpRenderActionBtnsHtml')) {
    function vpRenderActionBtnsHtml(array $it): string {
        $id = (int)$it['id'];
        if ($it['status'] === 'draft') {
            $lbl = !empty($it['can_submit_draft']) ? 'Cek &amp; Submit' : 'Cek Berkas';
            return '<a href="report_detail.php?id=' . $id . '" class="btn btn-success btn-xs rounded-pill px-2.5 fw-bold"><i class="fa fa-clipboard-check me-1"></i>' . $lbl . '</a>';
        }
        if ($it['status'] === 'revision' && !empty($it['can_submit_draft'])) {
            return '<a href="report_detail.php?id=' . $id . '" class="btn btn-danger btn-xs rounded-pill px-2.5 fw-bold"><i class="fa fa-rotate-left me-1"></i>Submit Ulang</a>';
        }
        $out = '<a href="report_detail.php?id=' . $id . '" class="btn btn-outline-primary btn-xs rounded-pill px-2.5 fw-semibold">Buka</a>';
        if (!empty($it['can_sign_katim'])) {
            $out .= '<button type="button" class="btn btn-success btn-xs rounded-pill px-2.5 fw-bold" onclick="openVerifyModal(' . htmlspecialchars(json_encode($it['raw'])) . ')">TTE</button>';
        } elseif (!empty($it['can_sign_kabalmon'])) {
            $out .= '<button type="button" class="btn btn-primary btn-xs rounded-pill px-2.5 fw-bold" onclick="openVerifyModal(' . htmlspecialchars(json_encode($it['raw'])) . ')">Sahkan</button>';
        }
        return $out;
    }
}
?>

<?php
$pctVer = $totalAll > 0 ? round(($totalVerified / $totalAll) * 100) : 0;
$pctKatim = $totalAll > 0 ? round(($totalPendingKatim / $totalAll) * 100) : 0;
$pctKabalmon = $totalAll > 0 ? round(($totalPendingKabalmon / $totalAll) * 100) : 0;
$pctOther = max(0, 100 - $pctVer - $pctKatim - $pctKabalmon);
$maxMonthCnt = max(1, max($monthlyCounts));
$monthShorts = [1=>'Jan',2=>'Feb',3=>'Mar',4=>'Apr',5=>'Mei',6=>'Jun',7=>'Jul',8=>'Agu',9=>'Sep',10=>'Okt',11=>'Nov',12=>'Des'];

$myActionTteCount = 0;
$myActionSubmitCount = 0;
foreach ($preparedReports as $pr) {
    if (!empty($pr['can_sign_katim']) || !empty($pr['can_sign_kabalmon'])) $myActionTteCount++;
    if (!empty($pr['can_submit_draft'])) $myActionSubmitCount++;
}
$myTotalActionCount = $myActionTteCount + $myActionSubmitCount;
$myActionTargetUrl = $isUserKabalmon
    ? buildFilterUrl(null, 'verified_katim', $catFilter, $statusFilter, null, $officerFilter)
    : ($isUserKatim
        ? buildFilterUrl(null, 'submitted', $catFilter, $statusFilter, null, $officerFilter)
        : buildFilterUrl(null, 'draft', $catFilter, $statusFilter, null, $officerFilter));

// Top 6 categories sorted by progress or count for Capaian per Kategori card
$catProgressList = [];
foreach ($categories as $cat) {
    $cid = (int)$cat['id'];
    $realCnt = (int)($categoryCounts[$cid] ?? 0);
    $tarCnt = (int)($cat['target_annual'] ?? 0);
    $pctCat = $tarCnt > 0 ? min(100, round(($realCnt / $tarCnt) * 100)) : ($realCnt > 0 ? 100 : 0);
    $catProgressList[] = [
        'id' => $cid,
        'name' => $cat['short_title'] ?: $cat['name'],
        'real' => $realCnt,
        'target' => $tarCnt,
        'pct' => $pctCat,
        'color' => $catAccentMap[$cid] ?? '#0070E0'
    ];
}
usort($catProgressList, fn($a, $b) => $b['real'] <=> $a['real']);
$topCatProgress = array_slice($catProgressList, 0, 5);
?>
<div class="content-body" style="min-height: 75vh;">
    <div class="container-fluid">
        <div class="rp-bento-root">

            <!-- TOP HEADER BAR -->
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                <div>
                    <h2 class="fw-bold rp-ink mb-1 fs-22" style="letter-spacing: -0.02em;">Pelaporan &amp; Verifikasi Digital</h2>
                    <div class="fs-12.5 rp-muted"><?= htmlspecialchars($roleSubtitle) ?></div>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <div class="rp-topbar-search">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input type="text" id="verLiveSearch" placeholder="Cari kode, kegiatan, petugas..." oninput="filterVerItems(this.value)">
                    </div>
                    <div class="vp-mode-switch" role="group" aria-label="Mode Tampilan">
                        <button type="button" class="vp-mode-btn active" id="vpBtnMode_kartu" onclick="setVpViewMode('kartu')">
                            <i class="fa-solid fa-grip"></i> Kartu
                        </button>
                        <button type="button" class="vp-mode-btn" id="vpBtnMode_ringkas" onclick="setVpViewMode('ringkas')">
                            <i class="fa-solid fa-table-list"></i> Tabel
                        </button>
                    </div>
                    <a href="kegiatan_monitoring.php" class="rp-btn-new">
                        <i class="fa-solid fa-plus"></i> Laporan Baru
                    </a>
                </div>
            </div>

            <!-- ROW 1: 3 BENTO KPI CARDS -->
            <div class="row g-3 mb-3">
                <!-- Card 1: Distribusi Laporan (Treemap) -->
                <div class="col-xl-4 col-md-6">
                    <div class="rp-card">
                        <div class="rp-card-title">
                            <span>Distribusi Laporan</span>
                            <span class="fs-11" style="color:#94a3b8;">Klik untuk filter</span>
                        </div>
                        <div class="rp-treemap">
                            <a href="<?= htmlspecialchars(buildFilterUrl(null, 'verified', $catFilter, $statusFilter, null, $officerFilter)) ?>" class="rp-tm-tile tm-big">
                                <span class="fs-11 fw-semibold opacity-90"><i class="fa-solid fa-circle-check me-1"></i>Sudah di TTE</span>
                                <div>
                                    <div class="fs-22 fw-extrabold lh-1"><?= $pctVer ?>%</div>
                                    <div class="fs-10.5 opacity-75"><?= $totalVerified ?> berkas</div>
                                </div>
                            </a>
                            <a href="<?= htmlspecialchars(buildFilterUrl(null, 'submitted', $catFilter, $statusFilter, null, $officerFilter)) ?>" class="rp-tm-tile tm-blue">
                                <span class="fs-10.5 fw-semibold opacity-90">Tunggu Katim</span>
                                <div class="fs-16 fw-extrabold"><?= $pctKatim ?>% <span class="fs-10.5 fw-normal opacity-75">(<?= $totalPendingKatim ?>)</span></div>
                            </a>
                            <div class="rp-tm-subrow">
                                <a href="<?= htmlspecialchars(buildFilterUrl(null, 'verified_katim', $catFilter, $statusFilter, null, $officerFilter)) ?>" class="rp-tm-tile tm-green">
                                    <span class="fs-10 fw-semibold opacity-90">Kabalmon</span>
                                    <div class="fs-14 fw-extrabold"><?= $totalPendingKabalmon ?></div>
                                </a>
                                <a href="<?= htmlspecialchars(buildFilterUrl(null, 'draft', $catFilter, $statusFilter, null, $officerFilter)) ?>" class="rp-tm-tile tm-amber">
                                    <span class="fs-10 fw-semibold opacity-90">Draft</span>
                                    <div class="fs-14 fw-extrabold"><?= $myDraftCount ?></div>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card 2: Total Laporan Masuk + Sparkline -->
                <div class="col-xl-4 col-md-6">
                    <div class="rp-card">
                        <div class="rp-card-title">
                            <span>Laporan Masuk</span>
                            <a href="<?= htmlspecialchars(buildFilterUrl(null, '', $catFilter, $statusFilter, null, $officerFilter)) ?>" class="fs-11 text-decoration-none text-primary">Semua</a>
                        </div>
                        <div class="d-flex justify-content-between align-items-end mb-2">
                            <div>
                                <div class="fs-28 fw-extrabold rp-ink lh-1"><?= number_format($totalAll) ?></div>
                                <div class="fs-11 mt-1 text-success"><i class="fa-solid fa-arrow-trend-up me-1"></i><?= $globalTotalAll ?> total global</div>
                            </div>
                            <div class="rp-spark-bars">
                                <?php for ($m = 1; $m <= 12; $m++):
                                    $h = max(14, round(($monthlyCounts[$m] / $maxMonthCnt) * 100));
                                ?>
                                    <div class="rp-spark-bar" style="height:<?= $h ?>%; background: linear-gradient(180deg, #818cf8, #4f46e5);" title="<?= $monthShorts[$m] ?>: <?= $monthlyCounts[$m] ?>"></div>
                                <?php endfor; ?>
                            </div>
                        </div>
                        <div class="pt-2 rp-border-top">
                            <div class="rp-kv-row"><span>Menunggu Katim</span><strong><?= $totalPendingKatim ?></strong></div>
                            <div class="rp-kv-row"><span>Menunggu Kabalmon</span><strong><?= $totalPendingKabalmon ?></strong></div>
                            <div class="rp-kv-row"><span>Perlu Revisi</span><strong><?= $totalRevision ?></strong></div>
                        </div>
                    </div>
                </div>

                <!-- Card 3: Perlu Tindakan Anda (Personalized Action Queue) -->
                <div class="col-xl-4 col-md-12">
                    <div class="rp-card">
                        <div class="rp-card-title">
                            <span>Perlu Tindakan Anda</span>
                            <a href="<?= htmlspecialchars($myActionTargetUrl) ?>" class="fs-11 text-decoration-none text-primary">Buka Antrean <i class="fa-solid fa-arrow-right ms-1"></i></a>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div>
                                <div class="fs-28 fw-extrabold rp-ink lh-1"><?= number_format($myTotalActionCount) ?></div>
                                <div class="fs-11 mt-1 <?= $myTotalActionCount > 0 ? 'text-warning fw-semibold' : 'text-success' ?>">
                                    <i class="fa-solid <?= $myTotalActionCount > 0 ? 'fa-bell' : 'fa-circle-check' ?> me-1"></i>
                                    <?= $myTotalActionCount > 0 ? 'Menunggu otorisasi / submit Anda' : 'Semua tugas Anda beres' ?>
                                </div>
                            </div>
                            <div class="rp-lib-icon" style="width:46px;height:46px;border-radius:12px;background:rgba(245,158,11,0.14);color:#d97706;font-size:20px;">
                                <i class="fa-solid fa-signature"></i>
                            </div>
                        </div>
                        <div class="pt-2 rp-border-top">
                            <div class="rp-kv-row"><span>Siap Anda TTE / Sahkan</span><strong><?= $myActionTteCount ?></strong></div>
                            <div class="rp-kv-row"><span>Draft / Revisi Anda</span><strong><?= $myActionSubmitCount ?></strong></div>
                            <div class="rp-kv-row"><span>Peran Aktif</span><strong><?= $isUserKabalmon ? 'Kepala Balai' : ($isUserKatim ? 'Ketua Tim' : 'Petugas PFR') ?></strong></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ROW 2: PUSTAKA LAPORAN + JADWAL SPT -->
            <div class="row g-3 mb-3">
                <!-- Left: Pustaka Laporan (Report Library) -->
                <div class="col-xl-8">
                    <div class="rp-card">
                        <div>
                            <div class="rp-card-title mb-2">
                                <span><i class="fa-solid fa-folder-open text-primary me-2"></i>Pustaka Laporan</span>
                                <span class="fs-11.5 rp-muted"><?= count($preparedReports) ?> berkas</span>
                            </div>

                            <!-- Status Tabs + Dropdown Filters -->
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-2 mb-3 rp-border-bottom">
                                <div class="d-flex flex-wrap gap-3">
                                    <a href="<?= htmlspecialchars(buildFilterUrl(null, '', $catFilter, $statusFilter, null, $officerFilter)) ?>" class="rp-lib-tab <?= empty($statusFilter) ? 'active' : '' ?>">Semua</a>
                                    <a href="<?= htmlspecialchars(buildFilterUrl(null, 'submitted', $catFilter, $statusFilter, null, $officerFilter)) ?>" class="rp-lib-tab <?= $statusFilter === 'submitted' ? 'active' : '' ?>">Katim (<?= $totalPendingKatim ?>)</a>
                                    <a href="<?= htmlspecialchars(buildFilterUrl(null, 'verified_katim', $catFilter, $statusFilter, null, $officerFilter)) ?>" class="rp-lib-tab <?= $statusFilter === 'verified_katim' ? 'active' : '' ?>">Kabalmon (<?= $totalPendingKabalmon ?>)</a>
                                    <a href="<?= htmlspecialchars(buildFilterUrl(null, 'verified', $catFilter, $statusFilter, null, $officerFilter)) ?>" class="rp-lib-tab <?= $statusFilter === 'verified' ? 'active' : '' ?>">Sudah di TTE (<?= $totalVerified ?>)</a>
                                    <a href="<?= htmlspecialchars(buildFilterUrl(null, 'draft', $catFilter, $statusFilter, null, $officerFilter)) ?>" class="rp-lib-tab <?= $statusFilter === 'draft' ? 'active' : '' ?>">Draft (<?= $myDraftCount ?>)</a>
                                </div>

                                <div class="d-flex flex-wrap gap-1.5">
                                    <select class="form-select form-select-sm no-bootstrap-select vp-control" id="filterCatSelect" onchange="applyReportFilter()" style="width:auto; max-width:170px;">
                                        <option value="0" <?= $catFilter == 0 ? 'selected' : '' ?>>Semua Kegiatan</option>
                                        <?php foreach ($categories as $cat): $cId = (int)$cat['id']; ?>
                                            <option value="<?= $cId ?>" <?= $catFilter == $cId ? 'selected' : '' ?>><?= sprintf('%02d', $cId) ?>. <?= htmlspecialchars($cat['short_title'] ?: $cat['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <select class="form-select form-select-sm no-bootstrap-select vp-control" id="filterOfficerSelect" onchange="applyReportFilter()" style="width:auto; max-width:150px;">
                                        <option value="0" <?= $officerFilter == 0 ? 'selected' : '' ?>>Semua Petugas</option>
                                        <?php foreach ($officersList as $off): ?>
                                            <option value="<?= $off['id'] ?>" <?= $officerFilter == $off['id'] ? 'selected' : '' ?>><?= htmlspecialchars($off['name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <input type="hidden" id="filterStatusSelect" value="<?= htmlspecialchars($statusFilter) ?>">
                                </div>
                            </div>

                            <?php if (empty($preparedReports)): ?>
                                <div class="text-center py-5">
                                    <i class="fa fa-inbox fs-30 opacity-50 mb-2 d-block"></i>
                                    <div class="fw-bold mb-1">Tidak Ada Laporan Pada Filter Ini</div>
                                    <a href="verification.php" class="btn btn-sm btn-primary rounded-pill px-3 mt-2">Tampilkan Semua</a>
                                </div>
                            <?php else: ?>
                                <!-- MODE KARTU (Grid seperti Report Library) -->
                                <div id="vpView_kartu">
                                    <div class="rp-lib-grid" id="vpKartuGrid" style="max-height: 410px; overflow-y: auto; padding-right: 4px;">
                                        <?php foreach ($preparedReports as $it): ?>
                                            <div class="rp-lib-item vp-kartu-item" data-search="<?= htmlspecialchars($it['search_blob']) ?>">
                                                <div>
                                                    <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                                        <span class="rp-lib-icon" style="background: <?= $it['cat_color'] ?>28; color: <?= $it['cat_color'] ?>;">
                                                            <i class="fa-solid fa-file-lines"></i>
                                                        </span>
                                                        <span class="font-mono-code fs-10.5 fw-bold rp-muted"><?= htmlspecialchars($it['code']) ?></span>
                                                    </div>
                                                    <a href="report_detail.php?id=<?= $it['id'] ?>" class="text-decoration-none">
                                                        <div class="fw-bold rp-ink fs-13 mb-1" style="line-height: 1.35;"><?= htmlspecialchars($it['title']) ?></div>
                                                    </a>
                                                    <div class="fs-11 rp-muted">
                                                        <div class="text-truncate"><?= htmlspecialchars($it['cat_short']) ?> &bull; <?= htmlspecialchars($it['date_txt']) ?></div>
                                                        <div class="text-truncate"><?= htmlspecialchars($it['officer_name']) ?></div>
                                                    </div>
                                                </div>
                                                <div class="d-flex align-items-center justify-content-between gap-1 pt-2 rp-border-top">
                                                    <div><?= vpRenderStatusHtml($it['status']) ?></div>
                                                    <div class="d-flex align-items-center gap-1"><?= vpRenderActionBtnsHtml($it) ?></div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>

                                <!-- MODE TABEL (Ringkas + Pagination) -->
                                <div id="vpView_ringkas" style="display: none;">
                                    <div class="table-responsive" style="max-height: 360px; overflow-y: auto;">
                                        <table class="vp-table">
                                            <thead>
                                                <tr>
                                                    <th>Kode</th>
                                                    <th>Judul</th>
                                                    <th>Tanggal</th>
                                                    <th>Progres</th>
                                                    <th class="text-end">Aksi</th>
                                                </tr>
                                            </thead>
                                            <tbody id="vpRingkasTbody">
                                                <?php foreach ($preparedReports as $it): ?>
                                                    <tr class="vp-ringkas-row" data-search="<?= htmlspecialchars($it['search_blob']) ?>">
                                                        <td class="text-nowrap"><a href="report_detail.php?id=<?= $it['id'] ?>" class="font-mono-code fw-bold text-primary text-decoration-none fs-11.5"><?= htmlspecialchars($it['code']) ?></a></td>
                                                        <td><a href="report_detail.php?id=<?= $it['id'] ?>" class="rp-ink text-decoration-none fs-12 fw-semibold"><?= htmlspecialchars($it['title']) ?></a></td>
                                                        <td class="text-nowrap fs-11 rp-muted"><?= htmlspecialchars($it['date_txt']) ?></td>
                                                        <td><?= vpRenderStatusHtml($it['status']) ?></td>
                                                        <td class="text-end text-nowrap"><?= vpRenderActionBtnsHtml($it) ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="vp-pager" id="vpRingkasPager">
                                        <span class="rp-muted" id="vpPagerInfo">Menampilkan berkas...</span>
                                        <div class="d-flex align-items-center gap-1">
                                            <button type="button" class="btn btn-light btn-xs border rounded-pill px-2" id="vpPagePrev" onclick="vpStepPage(-1)"><i class="fa fa-chevron-left"></i></button>
                                            <span class="fw-bold px-2 rp-ink" id="vpPageNum">1 / 1</span>
                                            <button type="button" class="btn btn-light btn-xs border rounded-pill px-2" id="vpPageNext" onclick="vpStepPage(1)"><i class="fa fa-chevron-right"></i></button>
                                            <button type="button" class="btn btn-outline-secondary btn-xs rounded-pill px-2 ms-1" id="vpShowAllBtn" onclick="vpToggleShowAll()">Semua</button>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Right: Jadwal Monitoring & SPT (Scheduled Reports) -->
                <div class="col-xl-4">
                    <div class="rp-card">
                        <div>
                            <div class="rp-card-title">
                                <span><i class="fa-solid fa-calendar-check text-primary me-2"></i>Jadwal SPT</span>
                                <a href="schedules.php?view=calendar" class="fs-11 text-decoration-none text-primary">Lihat Semua</a>
                            </div>
                            <div class="d-flex flex-column gap-2">
                                <?php if (empty($bentoSchedules)): ?>
                                    <div class="fs-12 text-center py-4 rp-muted">Belum ada jadwal monitoring aktif.</div>
                                <?php else: foreach ($bentoSchedules as $sch):
                                    $schDate = !empty($sch['start_date']) ? date('d M Y', strtotime($sch['start_date'])) : '-';
                                    $schActive = ($sch['status'] === 'in_progress');
                                ?>
                                    <a href="schedules.php?view=calendar" class="d-flex align-items-center justify-content-between gap-2 p-2.5 rounded-3 text-decoration-none rp-inset-row">
                                        <div class="d-flex align-items-center gap-2.5 overflow-hidden">
                                            <div class="rp-lib-icon rounded-circle bg-primary bg-opacity-10 text-primary">
                                                <i class="fa-regular fa-calendar"></i>
                                            </div>
                                            <div class="overflow-hidden">
                                                <div class="fs-12 fw-bold rp-ink text-truncate"><?= htmlspecialchars($sch['title']) ?></div>
                                                <div class="fs-10.5 text-truncate rp-muted"><?= htmlspecialchars($schDate) ?> &bull; <?= htmlspecialchars($sch['leader_name'] ?: '-') ?></div>
                                            </div>
                                        </div>
                                        <span class="badge rounded-pill fs-10 <?= $schActive ? 'bg-success' : 'bg-secondary' ?>"><?= $schActive ? 'Jalan' : 'Jadwal' ?></span>
                                    </a>
                                <?php endforeach; endif; ?>
                            </div>
                        </div>
                        <div class="pt-3 mt-3 rp-border-top">
                            <a href="schedule_add.php" class="btn btn-sm btn-outline-primary w-100 rounded-pill fw-bold">
                                <i class="fa-solid fa-plus me-1"></i> Tambah Jadwal SPT
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ROW 3: BOTTOM OPERATIONAL INSIGHTS -->
            <div class="row g-3">
                <!-- Bottom Left: Capaian per Kategori Monitoring (Realisasi vs Target) -->
                <div class="col-xl-5">
                    <div class="rp-card">
                        <div class="rp-card-title">
                            <span><i class="fa-solid fa-bullseye text-primary me-2"></i>Capaian per Kategori</span>
                            <a href="kegiatan_monitoring.php" class="fs-11 text-decoration-none text-primary">11 Kegiatan</a>
                        </div>
                        <div class="d-flex flex-column gap-2.5">
                            <?php foreach ($topCatProgress as $cp): ?>
                                <a href="<?= htmlspecialchars(buildFilterUrl($cp['id'], $statusFilter, $catFilter, $statusFilter, null, $officerFilter)) ?>" class="text-decoration-none">
                                    <div class="d-flex justify-content-between align-items-center fs-12 mb-1">
                                        <span class="fw-semibold rp-ink text-truncate me-2"><?= htmlspecialchars($cp['name']) ?></span>
                                        <span class="font-mono-code fs-11 rp-muted flex-shrink-0">
                                            <strong class="rp-ink"><?= $cp['real'] ?></strong><?= $cp['target'] > 0 ? ' / ' . $cp['target'] : ' laporan' ?>
                                            <?= $cp['target'] > 0 ? ' (' . $cp['pct'] . '%)' : '' ?>
                                        </span>
                                    </div>
                                    <div class="progress" style="height: 6px; border-radius: 99px; background: var(--mr-surface-inset, #eef2f6);">
                                        <div class="progress-bar rounded-pill" style="width: <?= $cp['pct'] ?>%; background: <?= $cp['color'] ?>;"></div>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Bottom Middle: Kontribusi Petugas Teraktif -->
                <div class="col-xl-4 col-md-6">
                    <div class="rp-card">
                        <div class="rp-card-title">
                            <span><i class="fa-solid fa-users text-success me-2"></i>Kontribusi Petugas</span>
                            <span class="fs-11 rp-muted">Klik untuk filter</span>
                        </div>
                        <div class="d-flex flex-column gap-2">
                            <?php if (empty($topActiveOfficers)): ?>
                                <div class="fs-12 text-center py-4 rp-muted">Belum ada data kontribusi petugas.</div>
                            <?php else: foreach ($topActiveOfficers as $idx => $ao): ?>
                                <a href="<?= htmlspecialchars(buildFilterUrl(null, $statusFilter, $catFilter, $statusFilter, (int)$ao['id'], $officerFilter)) ?>"
                                   class="d-flex align-items-center justify-content-between gap-2 p-2 rounded-3 text-decoration-none rp-inset-row">
                                    <div class="d-flex align-items-center gap-2.5 overflow-hidden">
                                        <img src="<?= htmlspecialchars($ao['avatar'] ?: 'assets/images/avatar/1.jpg') ?>" class="rounded-circle border" width="30" height="30" style="object-fit:cover;" alt="">
                                        <div class="overflow-hidden">
                                            <div class="fs-12 fw-bold rp-ink text-truncate"><?= htmlspecialchars($ao['name']) ?></div>
                                            <div class="fs-10.5 rp-muted text-truncate"><?= (int)$ao['tte_cnt'] ?> Sudah di TTE</div>
                                        </div>
                                    </div>
                                    <span class="badge rounded-pill bg-primary bg-opacity-10 text-primary px-2.5 py-1 fs-11 fw-bold flex-shrink-0">
                                        <?= (int)$ao['total_cnt'] ?> Berkas
                                    </span>
                                </a>
                            <?php endforeach; endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Bottom Right: Antrean Prioritas (Menunggu Terlama / Revisi) -->
                <div class="col-xl-3 col-md-6">
                    <div class="rp-card">
                        <div class="rp-card-title">
                            <span><i class="fa-solid fa-hourglass-half text-warning me-2"></i>Antrean Prioritas</span>
                            <span class="fs-11 rp-muted">Terlama</span>
                        </div>
                        <div class="d-flex flex-column gap-2">
                            <?php if (empty($priorityPendingReports)): ?>
                                <div class="fs-12 text-center py-4 text-success fw-semibold">
                                    <i class="fa-solid fa-circle-check d-block fs-24 mb-2"></i>
                                    Tidak ada antrean tertunda!
                                </div>
                            <?php else: foreach ($priorityPendingReports as $pp):
                                $wDays = max(0, (int)($pp['wait_days'] ?? 0));
                                $stLbl = $pp['status'] === 'revision' ? 'Revisi' : ($pp['status'] === 'verified_katim' ? 'Tunggu Kabalmon' : 'Tunggu Katim');
                                $stCol = $pp['status'] === 'revision' ? '#ef4444' : ($pp['status'] === 'verified_katim' ? '#0284c7' : '#d97706');
                            ?>
                                <a href="report_detail.php?id=<?= (int)$pp['id'] ?>" class="d-flex align-items-center justify-content-between gap-2 p-2 rounded-3 text-decoration-none rp-inset-row">
                                    <div class="overflow-hidden">
                                        <div class="fs-11.5 fw-bold rp-ink text-truncate"><?= htmlspecialchars($pp['report_code']) ?> &bull; <?= htmlspecialchars($pp['short_title']) ?></div>
                                        <div class="fs-10.5 fw-semibold" style="color: <?= $stCol ?>;"><?= $stLbl ?></div>
                                    </div>
                                    <span class="badge rounded-pill px-2 py-1 fs-10 fw-bold flex-shrink-0" style="background: <?= $stCol ?>18; color: <?= $stCol ?>;">
                                        <?= $wDays > 0 ? $wDays . ' hr' : 'Baru' ?>
                                    </span>
                                </a>
                            <?php endforeach; endif; ?>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- MODAL VERIFIKASI & TANDA TANGAN DIGITAL OLEH KATIM & KABALMON -->
<div class="modal fade" id="verifyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 18px;">
            <div class="modal-header border-bottom p-4 bg-light bg-opacity-60">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle bg-primary bg-opacity-15 text-primary p-2 me-3 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                        <i class="fa-solid fa-signature fs-20"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold text-dark mb-0">Verifikasi & Penandatanganan Digital Laporan</h5>
                        <small class="text-muted">Proses pengesahan bertahap oleh Ketua Tim (Katim) dan Kepala Balai (Kabalmon)</small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <form id="verifyForm" onsubmit="submitVerification(event)">
                <input type="hidden" id="modalReportId" name="report_id">

                <div class="modal-body p-4 fs-13">
                    <!-- Ringkasan Info Laporan -->
                    <div class="p-3 bg-light rounded-3 mb-4 border">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="font-monospace fw-bold text-primary fs-14" id="modalReportCode">MON-2026-XXX</span>
                            <span class="badge badge-info light" id="modalCategory">Kategori</span>
                        </div>
                        <h6 class="fw-bold mb-1 text-dark" id="modalTitle">Judul Laporan</h6>
                        <div class="text-muted d-block" id="modalTarget">Target Stasiun</div>
                        <div class="text-muted d-block" id="modalOfficer">Petugas Pelapor: -</div>
                        <div class="text-primary fs-12 fw-semibold mt-1" id="modalSpt"></div>
                    </div>

                    <!-- Indikator Stepper Verifikasi Berjenjang -->
                    <div class="mb-4 p-3 rounded-3 border bg-white shadow-sm">
                        <h6 class="fw-bold text-dark mb-3"><i class="fa-solid fa-route me-1 text-primary"></i> Alur Penandatanganan Berjenjang:</h6>
                        <div class="row g-2">
                            <div class="col-md-6">
                                <div class="p-3 rounded-3 border" id="stepKatimBox" style="background: #f8fafc;">
                                    <div class="d-flex align-items-center justify-content-between mb-1">
                                        <strong class="fs-12 text-dark"><i class="fa fa-user-check me-1 text-primary"></i> 1. Ketua Tim (Katim)</strong>
                                        <span id="badgeStepKatim" class="badge bg-secondary fs-10">Memuat...</span>
                                    </div>
                                    <div class="fs-12 fw-semibold text-dark" id="modalKatimName">Andreo Yustiantoro Anjaya, ST</div>
                                    <small class="text-muted d-block fs-11" id="modalKatimNip">NIP. 19770506 200803 1 001</small>
                                    <span class="badge bg-info bg-opacity-10 text-info fs-10 mt-1 d-inline-block" id="modalKatimLabel">Katim Montib</span>
                                    <div class="fs-11 text-muted mt-1" id="timeStepKatim">-</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="p-3 rounded-3 border" id="stepKabalmonBox" style="background: #f8fafc;">
                                    <div class="d-flex align-items-center justify-content-between mb-1">
                                        <strong class="fs-12 text-dark"><i class="fa fa-stamp me-1 text-primary"></i> 2. Kepala Balai (Kabalmon)</strong>
                                        <span id="badgeStepKabalmon" class="badge bg-secondary fs-10">Memuat...</span>
                                    </div>
                                    <div class="fs-12 fw-semibold text-dark">Edi Mulyono, S.Kom, M.M</div>
                                    <small class="text-muted d-block fs-11">NIP. 19711129 199103 1 000</small>
                                    <span class="badge bg-primary bg-opacity-10 text-primary fs-10 mt-1 d-inline-block">Kepala Balai</span>
                                    <div class="fs-11 text-muted mt-1" id="timeStepKabalmon">-</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Alert Kewenangan Otorisasi -->
                    <div id="modalAuthAlert" class="alert alert-warning py-2 px-3 fs-12 mb-3" style="display: none;"></div>

                    <!-- Pilihan Peran Penandatangan -->
                    <div class="mb-3">
                        <label class="form-label font-w600 fs-13">Bertindak Sebagai Penandatangan: <span class="text-danger">*</span></label>
                        <select class="form-select" id="modalRoleType" onchange="adjustDecisionOptions()">
                        </select>
                    </div>

                    <!-- Keputusan Verifikasi -->
                    <div class="mb-3">
                        <label class="form-label font-w600 fs-13">Keputusan Verifikasi & TTE Digital: <span class="text-danger">*</span></label>
                        <select class="form-select" id="modalStatus" required>
                            <!-- Diisi dinamis oleh adjustDecisionOptions() -->
                        </select>
                    </div>

                    <!-- Catatan Evaluasi Teknis -->
                    <div class="mb-3">
                        <label class="form-label font-w600 fs-13">Catatan Verifikasi / Instruksi Teknis Pimpinan</label>
                        <textarea class="form-control" id="modalNotes" rows="3" placeholder="Tuliskan catatan kepatuhan teknis spektrum, tindak lanjut, atau arahan revisi..."></textarea>
                    </div>

                    <!-- Passphrase Keamanan TTE Digital -->
                    <div class="mb-3 p-3 rounded-3 border bg-light bg-opacity-40">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <label class="form-label font-w600 fs-13 mb-0">
                                <i class="fa fa-lock text-primary me-1"></i> Passphrase / PIN Tanda Tangan Elektronik
                            </label>
                            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 fs-11">
                                <i class="fa fa-shield-halved me-1"></i> Terenkripsi SHA-256
                            </span>
                        </div>
                        <input type="password" class="form-control form-control-sm font-monospace" id="modalPassphrase" value="BALMON2026" placeholder="Masukkan Passphrase Sertifikat Elektronik">
                        <small class="text-muted fs-11 mt-1 d-block">
                            Otorisasi tanda tangan digital diterbitkan secara sah atas nama Balai Monitor SFR Kelas I Samarinda sesuai standar Balai Sertifikasi Elektronik (BSrE).
                        </small>
                    </div>
                </div>

                <div class="modal-footer border-top p-3 d-flex justify-content-between">
                    <button type="button" class="btn btn-light btn-sm rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" id="btnSubmitVerify" class="btn btn-primary btn-sm rounded-pill px-4 fw-bold shadow-sm">
                        <i class="fa-solid fa-signature me-1"></i> Bubuhkan Tanda Tangan Digital
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<script>
const currentUserId = <?= (int)($currentUser['id'] ?? 0) ?>;
const currentUserRole = <?= json_encode($currentUser['role'] ?? '') ?>;
const currentUserName = <?= json_encode($currentUser['name'] ?? '') ?>;

let verifyModalInstance = null;
let currentReportData = null;

function openVerifyModal(report) {
    currentReportData = report;

    document.getElementById('modalReportId').value = report.id;
    document.getElementById('modalReportCode').innerText = report.report_code;
    document.getElementById('modalCategory').innerText = report.short_title;
    document.getElementById('modalTitle').innerText = report.title;
    document.getElementById('modalTarget').innerText = 'Target: ' + report.target_name + ' (' + (report.frequency || 'N/A') + ')';
    document.getElementById('modalOfficer').innerText = 'Petugas Pelapor: ' + report.officer_name;

    // Tentukan Katim yang berwenang berdasarkan kategori kegiatan
    const catId = parseInt(report.category_id || 0);
    const catCode = (report.category_code || report.code || '').toLowerCase();
    const catName = (report.category_name || report.name || report.short_title || '').toLowerCase();
    const isKualid = (catId === 2 || catId === 11 || catCode.includes('microwave') || catCode.includes('kualitas') || catName.includes('microwave') || catName.includes('kualitas'));

    const katimName = isKualid ? 'Muhammad Alif A.F, ST' : 'Andreo Yustiantoro Anjaya, ST';
    const katimNip = isKualid ? 'NIP. 19950215 201902 1 002' : 'NIP. 19770506 200803 1 001';
    const katimLabel = isKualid ? 'Katim Kualid' : 'Katim Montib';
    const designatedKatimId = isKualid ? 9 : 2;

    const modalKatimNameEl = document.getElementById('modalKatimName');
    const modalKatimNipEl = document.getElementById('modalKatimNip');
    const modalKatimLabelEl = document.getElementById('modalKatimLabel');

    if (modalKatimNameEl) modalKatimNameEl.innerText = katimName;
    if (modalKatimNipEl) modalKatimNipEl.innerText = katimNip;
    if (modalKatimLabelEl) modalKatimLabelEl.innerText = katimLabel;

    // Tampilkan informasi Surat Tugas (SPT)
    let sptText = '';
    if (report.technical_data) {
        try {
            const td = typeof report.technical_data === 'string' ? JSON.parse(report.technical_data) : report.technical_data;
            sptText = (td.spt_data && td.spt_data.spt_number) || (td.raw_row && td.raw_row.spt_no) || td.warrant_number || td.spt_number || '';
            if (sptText && td.spt_data && td.spt_data.spt_date) {
                sptText += ' (Tanggal: ' + td.spt_data.spt_date + ')';
            }
        } catch(e) {}
    }
    const modalSptEl = document.getElementById('modalSpt');
    if (modalSptEl) {
        modalSptEl.innerHTML = sptText ? '<i class="fa fa-file-contract text-primary me-1"></i> Dasar SPT: <span class="font-monospace text-dark fw-bold">' + sptText + '</span>' : '';
    }

    document.getElementById('modalNotes').value = report.verification_notes || '';

    // Cek status TTE Katim
    const hasKatim = report.katim_verified_at || report.katim_signature;
    const badgeKatim = document.getElementById('badgeStepKatim');
    const timeKatim = document.getElementById('timeStepKatim');
    const boxKatim = document.getElementById('stepKatimBox');

    if (hasKatim) {
        badgeKatim.className = 'badge bg-success text-white fs-10';
        badgeKatim.innerHTML = '<i class="fa fa-check me-1"></i> Sudah Ditandatangani';
        timeKatim.innerHTML = '<i class="fa fa-clock me-1 text-success"></i> Tgl: ' + (report.katim_verified_at || '-');
        boxKatim.style.borderColor = '#10b981';
        boxKatim.style.background = '#f0fdf4';
    } else {
        badgeKatim.className = 'badge bg-warning text-dark fs-10';
        badgeKatim.innerHTML = '<i class="fa fa-clock me-1"></i> Menunggu TTE Katim';
        timeKatim.innerHTML = '<span class="text-danger">Kewenangan: ' + katimName + '</span>';
        boxKatim.style.borderColor = '#f59e0b';
        boxKatim.style.background = '#fffbeb';
    }

    // Cek status TTE Kabalmon
    const hasKabalmon = report.kabalmon_verified_at || report.kabalmon_signature;
    const badgeKabalmon = document.getElementById('badgeStepKabalmon');
    const timeKabalmon = document.getElementById('timeStepKabalmon');
    const boxKabalmon = document.getElementById('stepKabalmonBox');

    if (hasKabalmon) {
        badgeKabalmon.className = 'badge bg-primary text-white fs-10';
        badgeKabalmon.innerHTML = '<i class="fa fa-stamp me-1"></i> Sudah Disahkan';
        timeKabalmon.innerHTML = '<i class="fa fa-clock me-1 text-primary"></i> Tgl: ' + (report.kabalmon_verified_at || '-');
        boxKabalmon.style.borderColor = '#0284c7';
        boxKabalmon.style.background = '#f0f9ff';
    } else if (hasKatim) {
        badgeKabalmon.className = 'badge bg-info text-white fs-10';
        badgeKabalmon.innerHTML = '<i class="fa fa-hourglass-half me-1"></i> Siap Disahkan Kabalmon';
        timeKabalmon.innerHTML = '<span class="text-primary fw-semibold">Menunggu Tanda Tangan Kepala Balai</span>';
        boxKabalmon.style.borderColor = '#38bdf8';
        boxKabalmon.style.background = '#f8fafc';
    } else {
        badgeKabalmon.className = 'badge bg-secondary text-white fs-10';
        badgeKabalmon.innerHTML = '<i class="fa fa-clock me-1"></i> Menunggu Tahap 1';
        timeKabalmon.innerHTML = '<span class="text-muted">Menunggu verifikasi Katim terlebih dahulu</span>';
        boxKabalmon.style.borderColor = '#e2e8f0';
        boxKabalmon.style.background = '#f8fafc';
    }

    // Otorisasi & Penyesuaian Role Selector
    const isUserAdmin = (currentUserRole === 'admin');
    const isUserKabalmon = (currentUserId === 1 || currentUserRole === 'kepala_balai');
    const isUserDesignatedKatim = (currentUserId === designatedKatimId);
    const isUserOtherKatim = (currentUserRole === 'koordinator' && !isUserDesignatedKatim && !isUserKabalmon);

    const roleSelect = document.getElementById('modalRoleType');
    const authAlert = document.getElementById('modalAuthAlert');
    const btnSubmit = document.getElementById('btnSubmitVerify');

    if (authAlert) authAlert.style.display = 'none';
    if (btnSubmit) {
        btnSubmit.disabled = false;
        btnSubmit.classList.remove('disabled');
    }

    if (roleSelect) {
        roleSelect.innerHTML = '';
        if (isUserKabalmon) {
            roleSelect.innerHTML = `
                <option value="kabalmon" selected>Kepala Balai (Edi Mulyono, S.Kom, M.M)</option>
            `;
            roleSelect.disabled = false;
            if (!hasKatim && authAlert) {
                authAlert.innerHTML = `<i class="fa fa-info-circle text-primary me-1"></i> Laporan ini saat ini menunggu telaah teknis &amp; Nota Dinas oleh Katim (<strong>${katimName}</strong>) sebelum pengesahan Kepala Balai.`;
                authAlert.style.display = 'block';
            }
        } else if (isUserDesignatedKatim) {
            roleSelect.innerHTML = `
                <option value="katim" selected>Ketua Tim (${katimName} - ${katimLabel})</option>
            `;
            roleSelect.disabled = false;
        } else if (isUserOtherKatim) {
            roleSelect.innerHTML = `
                <option value="" disabled selected>Bukan Bidang Tugas Anda</option>
            `;
            roleSelect.disabled = true;
            if (authAlert) {
                authAlert.innerHTML = `<i class="fa fa-triangle-exclamation text-warning me-1"></i> Verifikasi Katim untuk kegiatan ini merupakan kewenangan <strong>${katimName}</strong> (${katimLabel}). Akun Anda (${currentUserName}) tidak berwenang memverifikasi kategori ini.`;
                authAlert.style.display = 'block';
            }
            if (btnSubmit) {
                btnSubmit.disabled = true;
                btnSubmit.classList.add('disabled');
            }
        } else {
            roleSelect.innerHTML = `
                <option value="" disabled selected>Read-Only (Khusus Katim / Kabalmon)</option>
            `;
            roleSelect.disabled = true;
            if (btnSubmit) {
                btnSubmit.disabled = true;
                btnSubmit.classList.add('disabled');
            }
        }
    }

    adjustDecisionOptions();

    if (!verifyModalInstance) {
        verifyModalInstance = new bootstrap.Modal(document.getElementById('verifyModal'));
    }
    verifyModalInstance.show();
}

function adjustDecisionOptions() {
    const roleType = document.getElementById('modalRoleType')?.value || 'katim';
    const statusSelect = document.getElementById('modalStatus');
    const btnSubmit = document.getElementById('btnSubmitVerify');

    if (roleType === 'katim') {
        statusSelect.innerHTML = `
            <option value="verified_katim" selected>✅ Setujui &amp; TTE Katim (Otomatis Buat Nota Dinas Katim &amp; Teruskan ke Kabalmon)</option>
            <option value="revision">🔄 Kembalikan ke Petugas (Perlu Revisi / Perbaikan Data Teknis)</option>
            <option value="rejected">❌ Tolak Laporan</option>
        `;
        if (btnSubmit) {
            btnSubmit.className = 'btn btn-success btn-sm rounded-pill px-4 fw-bold shadow-sm';
            btnSubmit.innerHTML = '<i class="fa fa-file-signature me-1"></i> Setujui &amp; Terbitkan Nota Dinas Katim';
        }
    } else {
        statusSelect.innerHTML = `
            <option value="verified" selected>✅ Sahkan &amp; TTE Kabalmon (Otomatis Buat Lembar Disposisi Kabalmon &amp; Dokumen Sah)</option>
            <option value="revision">🔄 Kembalikan Laporan (Instruksi Revisi Pimpinan)</option>
            <option value="rejected">❌ Tolak Laporan</option>
        `;
        if (btnSubmit) {
            btnSubmit.className = 'btn btn-primary btn-sm rounded-pill px-4 fw-bold shadow-sm';
            btnSubmit.innerHTML = '<i class="fa fa-stamp me-1"></i> Sahkan &amp; Terbitkan Lembar Disposisi Kabalmon';
        }
    }
}

function submitVerification(e) {
    e.preventDefault();
    const id = document.getElementById('modalReportId').value;
    const roleType = document.getElementById('modalRoleType').value;
    const status = document.getElementById('modalStatus').value;
    const notes = document.getElementById('modalNotes').value;
    const passphrase = document.getElementById('modalPassphrase').value;

    const btnSubmit = document.getElementById('btnSubmitVerify');
    const originalText = btnSubmit.innerHTML;
    btnSubmit.disabled = true;
    btnSubmit.innerHTML = '<i class="fa fa-spinner fa-spin me-1"></i> Memproses Tanda Tangan Digital...';

    fetch('api/verification.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({
            report_id: id,
            role_type: roleType,
            status: status,
            notes: notes,
            passphrase: passphrase
        })
    })
    .then(res => res.json())
    .then(data => {
        btnSubmit.disabled = false;
        btnSubmit.innerHTML = originalText;
        if (data.success) {
            alert(data.message || 'Tanda tangan digital berhasil dibubuhkan!');
            location.reload();
        } else {
            alert(data.message || 'Gagal memproses verifikasi.');
        }
    })
    .catch(err => {
        btnSubmit.disabled = false;
        btnSubmit.innerHTML = originalText;
        alert('Terjadi kesalahan jaringan.');
    });
}

// Handler Filter Dropdown Pelaporan
function applyReportFilter() {
    const cat = document.getElementById('filterCatSelect') ? document.getElementById('filterCatSelect').value : 0;
    const status = document.getElementById('filterStatusSelect') ? document.getElementById('filterStatusSelect').value : '';
    const officer = document.getElementById('filterOfficerSelect') ? document.getElementById('filterOfficerSelect').value : 0;

    let params = [];
    if (cat && cat != '0') params.push('cat=' + encodeURIComponent(cat));
    if (status && status != '') params.push('status=' + encodeURIComponent(status));
    if (officer && officer != '0') params.push('officer=' + encodeURIComponent(officer));

    window.location.href = 'verification.php' + (params.length > 0 ? '?' + params.join('&') : '');
}

function selectCategory(catId) {
    const catSelect = document.getElementById('filterCatSelect');
    if (catSelect) {
        catSelect.value = catId;
        applyReportFilter();
    }
}

function resetCategoryFilter() {
    const catSelect = document.getElementById('filterCatSelect');
    if (catSelect) catSelect.value = '0';
    applyReportFilter();
}

function resetStatusFilter() {
    const statusSelect = document.getElementById('filterStatusSelect');
    if (statusSelect) statusSelect.value = '';
    applyReportFilter();
}

function resetOfficerFilter() {
    const offSelect = document.getElementById('filterOfficerSelect');
    if (offSelect) offSelect.value = '0';
    applyReportFilter();
}

let vpCurrentPage = 1;
const vpPageSize = 15;
let vpShowAll = false;
let vpCurrentQuery = '';

function setVpViewMode(mode) {
    ['ringkas', 'kartu'].forEach(m => {
        const panel = document.getElementById('vpView_' + m);
        const btn = document.getElementById('vpBtnMode_' + m);
        if (panel) panel.style.display = (m === mode) ? 'block' : 'none';
        if (btn) btn.classList.toggle('active', m === mode);
    });
    try { localStorage.setItem('monreport_ver_view', mode); } catch (e) {}
    if (mode === 'ringkas') vpRenderRingkasPage();
}

function vpRenderRingkasPage() {
    const rows = Array.from(document.querySelectorAll('#vpRingkasTbody .vp-ringkas-row'));
    if (!rows.length) return;
    const q = vpCurrentQuery;
    const matched = rows.filter(r => !q || (r.getAttribute('data-search') || '').indexOf(q) !== -1);
    const total = matched.length;
    const totalPages = vpShowAll ? 1 : Math.max(1, Math.ceil(total / vpPageSize));
    if (vpCurrentPage > totalPages) vpCurrentPage = totalPages;
    if (vpCurrentPage < 1) vpCurrentPage = 1;

    const start = vpShowAll ? 0 : (vpCurrentPage - 1) * vpPageSize;
    const end = vpShowAll ? total : start + vpPageSize;
    const visibleSet = new Set(matched.slice(start, end));

    rows.forEach(r => { r.style.display = visibleSet.has(r) ? '' : 'none'; });

    const info = document.getElementById('vpPagerInfo');
    const num = document.getElementById('vpPageNum');
    const prev = document.getElementById('vpPagePrev');
    const next = document.getElementById('vpPageNext');
    const allBtn = document.getElementById('vpShowAllBtn');

    if (info) {
        info.textContent = total === 0
            ? 'Tidak ada berkas cocok dengan pencarian.'
            : `Menampilkan ${start + 1}–${Math.min(end, total)} dari ${total} berkas`;
    }
    if (num) num.textContent = `${vpCurrentPage} / ${totalPages}`;
    if (prev) prev.disabled = (vpShowAll || vpCurrentPage <= 1);
    if (next) next.disabled = (vpShowAll || vpCurrentPage >= totalPages);
    if (allBtn) allBtn.textContent = vpShowAll ? 'Mode Per Halaman' : 'Lihat Semua';
}

function vpStepPage(delta) {
    vpCurrentPage += delta;
    vpRenderRingkasPage();
}

function vpToggleShowAll() {
    vpShowAll = !vpShowAll;
    vpCurrentPage = 1;
    vpRenderRingkasPage();
}

function filterVerItems(query) {
    vpCurrentQuery = (query || '').trim().toLowerCase();
    vpCurrentPage = 1;
    // 1. Ringkas table
    vpRenderRingkasPage();
    // 2. Kartu grid
    document.querySelectorAll('#vpKartuGrid .vp-kartu-item').forEach(card => {
        const blob = card.getAttribute('data-search') || '';
        card.style.display = (!vpCurrentQuery || blob.indexOf(vpCurrentQuery) !== -1) ? '' : 'none';
    });
}

function askBentoAi() {
    const input = document.getElementById('rpAiInput');
    const btn = document.getElementById('rpAiAskBtn');
    const box = document.getElementById('rpAiAnswerBox');
    const q = (input?.value || '').trim();
    if (!q || !box) return;

    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Memproses...';
    box.classList.remove('d-none');
    box.innerHTML = '<span style="color:#c4b5fd;">Menghubungi Asisten PFR...</span>';

    fetch('api/pfr_ai_tutor.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({ question: q, history: [] })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            box.innerHTML = (data.answer || '').replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>').replace(/\n/g, '<br>');
        } else {
            box.textContent = data.message || 'Gagal memproses pertanyaan.';
        }
    })
    .catch(() => {
        box.textContent = 'Tidak dapat terhubung ke server AI.';
    })
    .finally(() => {
        btn.disabled = false;
        btn.innerHTML = '<i class="fa-solid fa-sparkles me-1"></i> Tanya AI Sekarang';
    });
}

document.addEventListener('DOMContentLoaded', function() {
    let savedMode = 'kartu';
    try {
        const stored = localStorage.getItem('monreport_ver_view');
        if (stored && ['ringkas', 'kartu'].includes(stored)) savedMode = stored;
    } catch (e) {}
    setVpViewMode(savedMode);
});
</script>
