<?php
// diskusi_tim.php
require_once __DIR__ . '/includes/auth.php';
requireAuth();

$pdo = getDbConnection();
$currentUser = currentUser();

// Parameter Handling
$tab = $_GET['tab'] ?? '';
$targetUserId = isset($_GET['user_id']) ? (int)$_GET['user_id'] : null;
$room = $_GET['room'] ?? null;

if (empty($tab)) {
    $tab = 'chat';
}

if ($targetUserId && empty($room)) {
    $room = 'direct';
} elseif (empty($room)) {
    $room = 'all';
}

if ($room === 'team') {
    $room = 'all';
}

$pageTitle = ($tab === 'personil') ? "Personil Balmon Samarinda" : "Diskusi Tim & Pesan Interaksi";

// Fetch all officers
$officers = getActiveOfficersList();

// Categorize officers per Tim Kerja
$pimpinanOfficers = [];
$montibOfficers = [];
$sarprasOfficers = [];
$kualidOfficers = [];

foreach ($officers as $off) {
    $tk = $off['tim_kerja'] ?? '';
    if (stripos($tk, 'Kepala Balai') !== false || ($off['role'] ?? '') === 'kepala_balai') {
        $pimpinanOfficers[] = $off;
    } elseif (stripos($tk, 'Montib') !== false) {
        $montibOfficers[] = $off;
    } elseif (stripos($tk, 'Sarana') !== false || stripos($tk, 'Sarpras') !== false) {
        $sarprasOfficers[] = $off;
    } elseif (stripos($tk, 'Kualitas') !== false || stripos($tk, 'Kualid') !== false) {
        $kualidOfficers[] = $off;
    } else {
        $montibOfficers[] = $off;
    }
}

$onlineCount = count(array_filter($officers, fn($o) => !empty($o['is_online'])));
$montibCount = count($montibOfficers);
$sarprasCount = count($sarprasOfficers);
$kualidCount = count($kualidOfficers);
$pimpinanCount = count($pimpinanOfficers);

// Metadata for Team Discussion Rooms
$roomDefs = [
    'all' => [
        'key' => 'all',
        'title' => 'Diskusi Semua Tim Kerja',
        'short_name' => 'Semua Tim Kerja',
        'badge' => count($officers) . ' Personel',
        'desc' => 'Forum koordinasi umum seluruh tim kerja Balmon Kelas I Samarinda',
        'icon' => 'groups',
        'color' => '#38bdf8',
        'members' => $officers,
        'team_filter' => 'all',
    ],
    'sarpras' => [
        'key' => 'sarpras',
        'title' => 'Diskusi Tim Kerja Sarpras',
        'short_name' => 'Tim Kerja Sarpras',
        'badge' => count($sarprasOfficers) . ' Personel',
        'desc' => 'Sarana & prasarana, stasiun monitoring, genset, UPS, armada kendaraan & IT Balmon',
        'icon' => 'construction',
        'color' => '#f59e0b',
        'members' => array_merge($sarprasOfficers, $pimpinanOfficers),
        'team_filter' => 'Sarana',
    ],
    'montib' => [
        'key' => 'montib',
        'title' => 'Diskusi Tim Kerja Montib',
        'short_name' => 'Tim Kerja Montib',
        'badge' => count($montibOfficers) . ' Personel',
        'desc' => 'Monitoring dan Penertiban Spektrum Frekuensi Radio & Alat Perangkat Telekomunikasi',
        'icon' => 'radar',
        'color' => '#10b981',
        'members' => array_merge($montibOfficers, $pimpinanOfficers),
        'team_filter' => 'Montib',
    ],
    'kualid' => [
        'key' => 'kualid',
        'title' => 'Diskusi Tim Kerja Kualid',
        'short_name' => 'Tim Kerja Kualid',
        'badge' => count($kualidOfficers) . ' Personel',
        'desc' => 'Standardisasi perangkat telekomunikasi (SMART) & pengujian kualitas layanan digital',
        'icon' => 'verified',
        'color' => '#0284c7',
        'members' => array_merge($kualidOfficers, $pimpinanOfficers),
        'team_filter' => 'Kualitas',
    ],
];

// Target officer for direct chat
$targetOfficer = null;
if ($room === 'direct' && $targetUserId) {
    $stmtT = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmtT->execute([$targetUserId]);
    $targetOfficer = $stmtT->fetch();
}

$activeRoomDef = $roomDefs[$room] ?? $roomDefs['all'];
$activeRoomMembers = $activeRoomDef['members'] ?? $officers;

// Helper to render team badge
function renderTeamBadge($timKerja, $isSmall = false) {
    $fs = $isSmall ? 'fs-10 px-1 py-0' : 'fs-11 px-2 py-1';
    $iconFs = $isSmall ? 'fs-10 me-1' : 'fs-12 me-1';
    if (stripos($timKerja, 'Montib') !== false) {
        return '<span class="badge border ' . $fs . ' d-inline-flex align-items-center" style="background: rgba(16, 185, 129, 0.12); color: #10b981; border-color: rgba(16, 185, 129, 0.25);"><i class="material-symbols-outlined ' . $iconFs . '">radar</i>Tim Montib</span>';
    } elseif (stripos($timKerja, 'Sarana') !== false || stripos($timKerja, 'Sarpras') !== false) {
        return '<span class="badge border ' . $fs . ' d-inline-flex align-items-center" style="background: rgba(245, 158, 11, 0.12); color: #f59e0b; border-color: rgba(245, 158, 11, 0.25);"><i class="material-symbols-outlined ' . $iconFs . '">construction</i>Tim Sarpras</span>';
    } elseif (stripos($timKerja, 'Kualitas') !== false || stripos($timKerja, 'Kualid') !== false) {
        return '<span class="badge border ' . $fs . ' d-inline-flex align-items-center" style="background: rgba(168, 85, 247, 0.12); color: #a855f7; border-color: rgba(168, 85, 247, 0.25);"><i class="material-symbols-outlined ' . $iconFs . '">verified</i>Tim Kualid</span>';
    } else {
        return '<span class="badge border ' . $fs . ' d-inline-flex align-items-center" style="background: rgba(56, 189, 248, 0.12); color: #38bdf8; border-color: rgba(56, 189, 248, 0.25);"><i class="material-symbols-outlined ' . $iconFs . '">shield_person</i>Pimpinan</span>';
    }
}

require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/nav_header.php';
require_once __DIR__ . '/includes/chatbox.php';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/sidebar.php';
?>

<style>
.room-card-link {
    transition: all 0.2s ease-in-out;
    border: 1px solid rgba(255, 255, 255, 0.08);
    background: rgba(255, 255, 255, 0.03);
    text-decoration: none !important;
}
.room-card-link:hover {
    background: rgba(255, 255, 255, 0.07);
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
}
.room-card-link.is-active {
    background: rgba(56, 189, 248, 0.1) !important;
    border-color: #38bdf8 !important;
    box-shadow: 0 0 0 1px #38bdf8, 0 4px 14px rgba(56, 189, 248, 0.2);
}
.room-card-link.is-active-sarpras {
    background: rgba(245, 158, 11, 0.1) !important;
    border-color: #f59e0b !important;
    box-shadow: 0 0 0 1px #f59e0b, 0 4px 14px rgba(245, 158, 11, 0.2);
}
.room-card-link.is-active-montib {
    background: rgba(16, 185, 129, 0.1) !important;
    border-color: #10b981 !important;
    box-shadow: 0 0 0 1px #10b981, 0 4px 14px rgba(16, 185, 129, 0.2);
}
.room-card-link.is-active-kualid {
    background: rgba(2, 132, 199, 0.1) !important;
    border-color: #0284c7 !important;
    box-shadow: 0 0 0 1px #0284c7, 0 4px 14px rgba(2, 132, 199, 0.2);
}

.officer-item-link {
    transition: all 0.18s ease-in-out;
    border: 1px solid transparent;
    text-decoration: none !important;
}
.officer-item-link:hover {
    background: rgba(56, 189, 248, 0.06);
    border-color: rgba(56, 189, 248, 0.2);
}
.officer-item-link.is-active {
    background: rgba(56, 189, 248, 0.12) !important;
    border-color: #38bdf8 !important;
}

.filter-team-pill {
    font-size: 11px;
    font-weight: 600;
    padding: 3px 9px;
    border-radius: 20px;
    cursor: pointer;
    border: 1px solid rgba(255, 255, 255, 0.12);
    background: rgba(255, 255, 255, 0.04);
    color: #94a3b8;
    transition: all 0.15s ease-in-out;
}
.filter-team-pill:hover,
.filter-team-pill.active {
    color: #ffffff;
    background: #0284c7;
    border-color: #38bdf8;
    box-shadow: 0 2px 6px rgba(2, 132, 199, 0.3);
}

/* Polished Left Chat Sidebar */
.dt-sidebar {
    background: #f8fafc;
    max-height: 660px;
}
body[data-theme-version="dark"] .dt-sidebar {
    background: #0f172a;
}
.dt-search-box {
    position: relative;
}
.dt-search-box i {
    position: absolute;
    left: 14px;
    top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
    font-size: 13px;
    pointer-events: none;
}
.dt-search-input {
    padding: 9px 14px 9px 36px;
    font-size: 13.5px;
    border-radius: 12px;
    border: 1.5px solid #e2e8f0;
    background: #ffffff;
    transition: border-color 0.18s ease, box-shadow 0.18s ease;
}
.dt-search-input:focus {
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.12);
}
.dt-section-head {
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: #64748b;
}
.dt-mob-switcher {
    background: var(--mr-surface-inset, #f8fafc);
    border-bottom: 1px solid var(--mr-border, #e2e8f0);
    padding: 10px 12px;
    display: flex;
    align-items: center;
    gap: 8px;
}
.dt-mob-pill {
    position: relative;
    flex: 1 1 0;
    min-width: 0;
    height: 36px;
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 0 12px;
    background: var(--mr-surface, #ffffff);
    border: 1px solid var(--mr-border-strong, #dbe2ea);
    border-radius: 999px;
    box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
}
.dt-mob-pill:focus-within {
    border-color: var(--mr-accent, #0070e0);
    box-shadow: 0 0 0 3px rgba(0, 112, 224, 0.12);
}
.dt-mob-pill > i:first-child {
    font-size: 12.5px;
    flex-shrink: 0;
}
.dt-mob-pill .dt-mob-caret {
    position: absolute;
    right: 11px;
    font-size: 10px;
    color: var(--mr-muted, #64748b);
    pointer-events: none;
}
.dt-mob-select {
    width: 100%;
    min-width: 0;
    height: 34px !important;
    border: none !important;
    background: transparent !important;
    background-image: none !important;
    -webkit-appearance: none !important;
    -moz-appearance: none !important;
    appearance: none !important;
    box-shadow: none !important;
    padding: 0 16px 0 0 !important;
    font-size: 12px !important;
    font-weight: 700 !important;
    color: var(--mr-ink, #0f172a) !important;
    text-overflow: ellipsis;
    cursor: pointer;
    outline: none !important;
}
.dt-room-link {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 9px 12px;
    border-radius: 12px;
    font-size: 13.5px;
    font-weight: 600;
    color: #1e293b;
    text-decoration: none !important;
    transition: background 0.16s ease, transform 0.14s ease, box-shadow 0.16s ease;
}
.dt-room-link:hover {
    background: #eef2ff;
    color: #1d4ed8;
}
.dt-room-link.is-active {
    background: linear-gradient(135deg, #4f46e5 0%, #3b82f6 100%);
    color: #ffffff !important;
    font-weight: 700;
    box-shadow: 0 6px 14px rgba(59, 130, 246, 0.28);
}
.dt-room-dot {
    width: 10px;
    height: 10px;
    border-radius: 50%;
    flex-shrink: 0;
}
.dt-dm-link {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 10px;
    border-radius: 12px;
    color: #1e293b;
    text-decoration: none !important;
    transition: background 0.16s ease, transform 0.14s ease;
}
.dt-dm-link:hover {
    background: #ffffff;
    box-shadow: 0 3px 10px rgba(15, 23, 42, 0.05);
}
.dt-dm-link.is-active {
    background: linear-gradient(135deg, #4f46e5 0%, #3b82f6 100%);
    color: #ffffff !important;
    box-shadow: 0 6px 14px rgba(59, 130, 246, 0.26);
}
.dt-dm-name {
    font-size: 13.5px;
    font-weight: 600;
    line-height: 1.25;
}
.dt-dm-sub {
    font-size: 11.5px;
    color: #64748b;
    line-height: 1.2;
}
.dt-dm-link.is-active .dt-dm-sub {
    color: rgba(255, 255, 255, 0.82);
}
.dt-more-btn {
    width: 100%;
    margin-top: 8px;
    padding: 8px 12px;
    border-radius: 11px;
    border: 1.5px solid #e2e8f0;
    background: #ffffff;
    color: #475569;
    font-size: 12.5px;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    cursor: pointer;
    transition: all 0.16s ease;
}
.dt-more-btn:hover {
    border-color: #3b82f6;
    color: #2563eb;
    background: #eff6ff;
}
body[data-theme-version="dark"] .dt-room-link,
body[data-theme-version="dark"] .dt-dm-link {
    color: #e2e8f0;
}
body[data-theme-version="dark"] .dt-room-link:hover,
body[data-theme-version="dark"] .dt-dm-link:hover {
    background: rgba(255, 255, 255, 0.06);
}
body[data-theme-version="dark"] .dt-search-input,
body[data-theme-version="dark"] .dt-more-btn {
    background: #1e293b;
    border-color: rgba(148, 163, 184, 0.2);
    color: #e2e8f0;
}

.chat-bubble-me {
    background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
    color: #ffffff;
    border-radius: 16px 16px 3px 16px;
    box-shadow: 0 2px 8px rgba(2, 132, 199, 0.25);
}
.chat-bubble-other {
    background: #ffffff;
    color: #1e293b;
    border-radius: 16px 16px 16px 3px;
    border: 1px solid rgba(226, 232, 240, 0.8);
    box-shadow: 0 1px 4px rgba(0, 0, 0, 0.04);
}
[data-theme-version="dark"] .chat-bubble-other {
    background: #1e293b;
    color: #f1f5f9;
    border-color: rgba(255, 255, 255, 0.1);
}

.online-dot-pulse {
    width: 10px;
    height: 10px;
    background-color: #10b981;
    border-radius: 50%;
    display: inline-block;
    box-shadow: 0 0 0 2px #ffffff;
}
[data-theme-version="dark"] .online-dot-pulse {
    box-shadow: 0 0 0 2px #0f172a;
}
.offline-dot {
    width: 10px;
    height: 10px;
    background-color: #94a3b8;
    border-radius: 50%;
    display: inline-block;
    box-shadow: 0 0 0 2px #ffffff;
}
[data-theme-version="dark"] .offline-dot {
    box-shadow: 0 0 0 2px #0f172a;
}

.custom-chat-nav .nav-link {
    color: #64748b;
    border: none;
    transition: all 0.2s ease-in-out;
}
.custom-chat-nav .nav-link:hover {
    color: #0284c7;
    background: rgba(2, 132, 199, 0.06);
}
.custom-chat-nav .nav-link.active {
    color: #ffffff !important;
    background: #0284c7 !important;
    box-shadow: 0 4px 12px rgba(2, 132, 199, 0.25);
}
[data-theme-version="dark"] .custom-chat-nav {
    background: #1e293b !important;
    border-color: rgba(255, 255, 255, 0.1) !important;
}
[data-theme-version="dark"] .custom-chat-nav .nav-link {
    color: #94a3b8;
}
[data-theme-version="dark"] .custom-chat-nav .nav-link.active {
    background: #0284c7 !important;
    color: #ffffff !important;
}
.personnel-table-row {
    transition: background-color 0.15s ease-in-out;
}
.personnel-table-row:hover {
    background-color: rgba(2, 132, 199, 0.04);
}
[data-theme-version="dark"] .personnel-table-row:hover {
    background-color: rgba(255, 255, 255, 0.03);
}
</style>

<div class="content-body">
    <div class="container-fluid">
        <!-- Mode Switcher Minimalis: Chat Tim vs Personil -->
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <h4 class="fw-bold mb-0 text-dark fs-18">
                <i class="fa-solid fa-comments text-primary me-2"></i>Diskusi Tim
            </h4>
            <div class="d-flex align-items-center gap-2">
                <div class="btn-group btn-group-sm" role="group">
                    <a href="diskusi_tim.php?tab=chat<?= ($room && $room !== 'all') ? '&room='.urlencode($room) : '' ?><?= $targetUserId ? '&user_id='.$targetUserId : '' ?>"
                       class="btn <?= $tab !== 'personil' ? 'btn-primary' : 'btn-outline-primary' ?> fw-bold px-3">
                        Obrolan
                    </a>
                    <a href="diskusi_tim.php?tab=personil"
                       class="btn <?= $tab === 'personil' ? 'btn-primary' : 'btn-outline-primary' ?> fw-bold px-3">
                        Personil (<?= count($officers) ?>)
                    </a>
                </div>
            </div>
        </div>

        <?php if ($tab === 'personil'): ?>
        <!-- TAB 2: PERSONIL BALMON SAMARINDA -->
        <div class="row mb-3 d-none d-lg-flex">
            <!-- 5 Quick Stat Cards -->
            <div class="col-xl-3 col-sm-6 mb-3">
                <div class="card border-0 shadow-sm h-100" style="border-radius: 16px;">
                    <div class="card-body p-3 d-flex align-items-center">
                        <div class="rounded-3 d-flex align-items-center justify-content-center me-3 flex-shrink-0" style="width: 48px; height: 48px; background: rgba(56, 189, 248, 0.12); color: #0284c7;">
                            <i class="material-symbols-outlined fs-24">group</i>
                        </div>
                        <div>
                            <span class="fs-11 text-muted text-uppercase fw-bold d-block">Total Personil</span>
                            <h4 class="fw-bold mb-0 text-dark"><?= count($officers) ?> <small class="fs-12 text-muted fw-normal">Pegawai</small></h4>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-sm-6 mb-3">
                <div class="card border-0 shadow-sm h-100" style="border-radius: 16px;">
                    <div class="card-body p-3 d-flex align-items-center">
                        <div class="rounded-3 d-flex align-items-center justify-content-center me-3 flex-shrink-0" style="width: 48px; height: 48px; background: rgba(16, 185, 129, 0.12); color: #10b981;">
                            <i class="material-symbols-outlined fs-24">sensors</i>
                        </div>
                        <div>
                            <span class="fs-11 text-muted text-uppercase fw-bold d-block">Online Sekarang</span>
                            <h4 class="fw-bold mb-0 text-success"><?= $onlineCount ?> <small class="fs-12 text-muted fw-normal">Petugas Aktif</small></h4>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-2 col-sm-4 mb-3">
                <div class="card border-0 shadow-sm h-100" style="border-radius: 16px;">
                    <div class="card-body p-3 d-flex align-items-center">
                        <div class="rounded-3 d-flex align-items-center justify-content-center me-2 flex-shrink-0" style="width: 42px; height: 42px; background: rgba(16, 185, 129, 0.12); color: #10b981;">
                            <i class="material-symbols-outlined fs-20">radar</i>
                        </div>
                        <div>
                            <span class="fs-11 text-muted text-uppercase fw-bold d-block">Tim Montib</span>
                            <h5 class="fw-bold mb-0 text-dark"><?= $montibCount ?> <small class="fs-11 text-muted fw-normal">Org</small></h5>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-2 col-sm-4 mb-3">
                <div class="card border-0 shadow-sm h-100" style="border-radius: 16px;">
                    <div class="card-body p-3 d-flex align-items-center">
                        <div class="rounded-3 d-flex align-items-center justify-content-center me-2 flex-shrink-0" style="width: 42px; height: 42px; background: rgba(245, 158, 11, 0.12); color: #f59e0b;">
                            <i class="material-symbols-outlined fs-20">construction</i>
                        </div>
                        <div>
                            <span class="fs-11 text-muted text-uppercase fw-bold d-block">Tim Sarpras</span>
                            <h5 class="fw-bold mb-0 text-dark"><?= $sarprasCount ?> <small class="fs-11 text-muted fw-normal">Org</small></h5>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-xl-2 col-sm-4 mb-3">
                <div class="card border-0 shadow-sm h-100" style="border-radius: 16px;">
                    <div class="card-body p-3 d-flex align-items-center">
                        <div class="rounded-3 d-flex align-items-center justify-content-center me-2 flex-shrink-0" style="width: 42px; height: 42px; background: rgba(168, 85, 247, 0.12); color: #a855f7;">
                            <i class="material-symbols-outlined fs-20">verified</i>
                        </div>
                        <div>
                            <span class="fs-11 text-muted text-uppercase fw-bold d-block">Tim Kualid</span>
                            <h5 class="fw-bold mb-0 text-dark"><?= $kualidCount ?> <small class="fs-11 text-muted fw-normal">Org</small></h5>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Card: Tabel Personel Resmi Balmon -->
        <div class="row">
            <div class="col-12">
                <div class="card border-0 shadow-sm" style="border-radius: 18px;">
                    <div class="card-header border-0 pb-0 d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div class="d-none d-lg-block">
                            <h5 class="fw-bold mb-0 text-dark d-flex align-items-center">
                                <i class="material-symbols-outlined text-primary fs-22 me-2">badge</i> Daftar Tim Monitoring Balmon Samarinda
                            </h5>
                            <small class="text-muted">Balai Monitor Spektrum Frekuensi Radio dan Infrastruktur Digital Kelas I Samarinda - Ditjend Infrastruktur Digital</small>
                        </div>

                        <div class="d-flex align-items-center gap-2 flex-grow-1 flex-lg-grow-0">
                            <span class="badge badge-primary light fs-12 py-2 px-3 d-none d-lg-inline-block" id="personnelCountBadge"><?= count($officers) ?> Personel Ditampilkan</span>
                            <!-- Search Input -->
                            <div class="input-group input-group-sm w-100" style="min-width: 220px;">
                                <span class="input-group-text bg-light border-end-0"><i class="fa fa-search text-muted fs-11"></i></span>
                                <input type="text" id="personnelSearchInput" class="form-control border-start-0" placeholder="Cari nama pegawai..." onkeyup="filterPersonnelTable()">
                            </div>
                        </div>
                    </div>

                    <div class="card-body pt-3">
                        <!-- Filter Tim Buttons -->
                        <div class="d-flex flex-nowrap flex-lg-wrap gap-2 align-items-center mb-3 pb-2 border-bottom overflow-auto">
                            <span class="fs-12 fw-bold text-muted me-1 d-none d-lg-inline"><i class="fa-solid fa-filter me-1"></i> Filter Tim Kerja:</span>
                            <button type="button" class="btn btn-sm btn-primary rounded-pill px-3 personnel-filter-btn active flex-shrink-0" onclick="setPersonnelTeamFilter('all', this)">
                                Semua (<?= count($officers) ?>)
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-info rounded-pill px-3 personnel-filter-btn flex-shrink-0" onclick="setPersonnelTeamFilter('montib', this)">
                                <i class="material-symbols-outlined fs-14 align-middle me-1">radar</i> Montib (<?= $montibCount ?>)
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-warning rounded-pill px-3 personnel-filter-btn flex-shrink-0" onclick="setPersonnelTeamFilter('sarpras', this)">
                                <i class="material-symbols-outlined fs-14 align-middle me-1">construction</i> Sarpras (<?= $sarprasCount ?>)
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-purple rounded-pill px-3 personnel-filter-btn flex-shrink-0" style="color: #a855f7; border-color: #a855f7;" onclick="setPersonnelTeamFilter('kualid', this)">
                                <i class="material-symbols-outlined fs-14 align-middle me-1">verified</i> Kualid (<?= $kualidCount ?>)
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 personnel-filter-btn flex-shrink-0" onclick="setPersonnelTeamFilter('pimpinan', this)">
                                <i class="material-symbols-outlined fs-14 align-middle me-1">shield_person</i> Pimpinan (<?= $pimpinanCount ?>)
                            </button>
                        </div>

                        <!-- Mobile Compact List (Langsung Nama Pegawai) -->
                        <div class="d-lg-none d-flex flex-column gap-2 mb-2" id="personnelMobileList">
                            <?php foreach ($officers as $off):
                                $tkOff = $off['tim_kerja'] ?? '';
                                $teamCat = 'montib';
                                if (stripos($tkOff, 'Kepala Balai') !== false || ($off['role'] ?? '') === 'kepala_balai') {
                                    $teamCat = 'pimpinan';
                                } elseif (stripos($tkOff, 'Sarana') !== false || stripos($tkOff, 'Sarpras') !== false) {
                                    $teamCat = 'sarpras';
                                } elseif (stripos($tkOff, 'Kualitas') !== false || stripos($tkOff, 'Kualid') !== false) {
                                    $teamCat = 'kualid';
                                }
                                $isMe = ($off['id'] == $currentUser['id']);
                            ?>
                                <a href="diskusi_tim.php?tab=chat&room=direct&user_id=<?= (int)$off['id'] ?>"
                                   class="personnel-mobile-row d-flex align-items-center justify-content-between gap-2 p-2.5 rounded-3 border text-decoration-none"
                                   style="background: var(--mr-surface-inset, #f8fafc); border-color: var(--mr-border, #e2e8f0) !important;"
                                   data-team="<?= $teamCat ?>"
                                   data-search="<?= strtolower(htmlspecialchars($off['name'] . ' ' . $off['nip'] . ' ' . $off['jabatan'] . ' ' . $off['tim_kerja'])) ?>">
                                    <div class="d-flex align-items-center gap-2.5 min-w-0">
                                        <div class="position-relative flex-shrink-0">
                                            <img src="<?= htmlspecialchars($off['avatar'] ?: 'assets/images/avatar/1.jpg') ?>" class="rounded-circle border" width="38" height="38" style="object-fit: cover;" alt="">
                                            <span class="position-absolute bottom-0 end-0 <?= $off['is_online'] ? 'online-dot-pulse' : 'offline-dot' ?>"></span>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="fw-bold fs-13 text-truncate" style="color: var(--mr-ink, #0f172a);">
                                                <?= htmlspecialchars($off['name']) ?><?= $isMe ? ' <span class="text-primary fs-11">(Anda)</span>' : '' ?>
                                            </div>
                                            <div class="text-muted text-truncate" style="font-size: 0.65rem; line-height: 1.25;">
                                                <?= htmlspecialchars($off['jabatan'] ?: ($off['is_online'] ? 'Online' : 'Offline')) ?>
                                            </div>
                                        </div>
                                    </div>
                                    <span class="btn btn-xs btn-primary rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 32px; height: 32px;" title="Chat" aria-label="Chat">
                                        <i class="fa-solid fa-comment-dots fs-12"></i>
                                    </span>
                                </a>
                            <?php endforeach; ?>
                        </div>

                        <!-- Table (Desktop) -->
                        <div class="table-responsive d-none d-lg-block">
                            <table class="table table-hover align-middle mb-0" id="personnelTable">
                                <thead class="bg-light fs-12 text-uppercase text-muted">
                                    <tr>
                                        <th style="width: 40px;" class="text-center">No</th>
                                        <th>Nama Personil</th>
                                        <th>NIP Dinas</th>
                                        <th>Pangkat / Golongan</th>
                                        <th>Jabatan Kedinasan</th>
                                        <th>Tim Kerja</th>
                                        <th>Status Kehadiran</th>
                                        <th class="text-center" style="width: 130px;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="fs-13">
                                    <?php 
                                    $no = 1; 
                                    foreach ($officers as $off): 
                                        $tkOff = $off['tim_kerja'] ?? '';
                                        $teamCat = 'montib';
                                        if (stripos($tkOff, 'Kepala Balai') !== false || ($off['role'] ?? '') === 'kepala_balai') {
                                            $teamCat = 'pimpinan';
                                        } elseif (stripos($tkOff, 'Sarana') !== false || stripos($tkOff, 'Sarpras') !== false) {
                                            $teamCat = 'sarpras';
                                        } elseif (stripos($tkOff, 'Kualitas') !== false || stripos($tkOff, 'Kualid') !== false) {
                                            $teamCat = 'kualid';
                                        }
                                        $isMe = ($off['id'] == $currentUser['id']);
                                    ?>
                                        <tr class="personnel-table-row" data-team="<?= $teamCat ?>" data-search="<?= strtolower(htmlspecialchars($off['name'] . ' ' . $off['nip'] . ' ' . $off['jabatan'] . ' ' . $off['tim_kerja'])) ?>">
                                            <td class="text-center fw-bold text-muted"><?= $no++ ?></td>
                                            <td>
                                                <div class="d-flex align-items-center text-nowrap">
                                                    <div class="position-relative me-2 flex-shrink-0">
                                                        <img src="<?= htmlspecialchars($off['avatar'] ?: 'assets/images/avatar/1.jpg') ?>" class="rounded-circle" width="38" height="38" alt="">
                                                        <span class="position-absolute bottom-0 end-0 <?= $off['is_online'] ? 'online-dot-pulse' : 'offline-dot' ?>"></span>
                                                    </div>
                                                    <div>
                                                        <strong class="text-dark d-block fs-13 text-nowrap">
                                                            <?= htmlspecialchars($off['name']) ?>
                                                            <?= $isMe ? '<span class="badge bg-primary-subtle text-primary ms-1 fs-10">Anda</span>' : '' ?>
                                                        </strong>
                                                        <small class="text-muted fs-11 text-nowrap"><?= htmlspecialchars($off['email']) ?></small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="font-monospace fw-bold text-primary fs-12 text-nowrap"><?= htmlspecialchars($off['nip']) ?></span>
                                            </td>
                                            <td>
                                                <span class="badge badge-light text-dark fw-bold px-2 py-1 text-nowrap">
                                                    <?= htmlspecialchars($off['pangkat_gol'] ?: '-') ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="truncate-md fw-bold text-dark fs-13" title="<?= htmlspecialchars($off['jabatan']) ?>">
                                                    <?= htmlspecialchars($off['jabatan']) ?>
                                                </div>
                                                <span class="badge badge-xs badge-outline-secondary text-uppercase text-nowrap">
                                                    <?= htmlspecialchars($off['role']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?= renderTeamBadge($off['tim_kerja']) ?>
                                            </td>
                                            <td>
                                                <?php if ($off['is_online']): ?>
                                                    <span class="badge badge-success light status-badge text-nowrap">
                                                        <span class="online-dot me-1"></span> ONLINE (<?= strtoupper($off['device_type'] ?? 'WEB') ?>)
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge badge-light text-muted status-badge text-nowrap">Offline</span>
                                                    <small class="text-muted d-inline-block fs-11 ms-1 text-nowrap"><?= date('d/m H:i', strtotime($off['last_active'])) ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center text-nowrap">
                                                <?php if (!$isMe): ?>
                                                    <a href="diskusi_tim.php?tab=chat&room=direct&user_id=<?= $off['id'] ?>" class="btn btn-sm btn-primary rounded-pill px-3 py-1 fs-12 fw-semibold d-inline-flex align-items-center shadow-sm" title="Mulai Obrolan Langsung">
                                                        <i class="material-symbols-outlined fs-14 me-1">chat</i> Chat
                                                    </a>
                                                <?php else: ?>
                                                    <span class="badge bg-light text-muted fs-11 px-3 py-1">Akun Anda</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            
                            <div id="personnelNoData" class="text-center py-5 text-muted" style="display: none;">
                                <i class="material-symbols-outlined fs-36 text-muted mb-2">person_search</i>
                                <h6 class="fw-bold">Tidak ada personil yang sesuai filter pencarian</h6>
                                <p class="fs-12 text-muted">Silakan ubah kata kunci pencarian atau ganti filter tim kerja.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php else: ?>
        <!-- TAB 1: RUANG PERCAKAPAN & CHAT TIM (SIMPLE) -->
        <div class="row">
            <div class="col-12">
                <div class="card border shadow-sm" style="border-radius: 16px; overflow: hidden; min-height: 610px;">
                    <div class="row g-0 h-100">

                        <!-- Left Panel: Simpel Grup Tim & Personil (Desktop) -->
                        <div class="col-xl-3 col-lg-4 border-end d-none d-lg-flex flex-column dt-sidebar">
                            <div class="p-3 border-bottom bg-white">
                                <div class="dt-search-box">
                                    <i class="fa-solid fa-magnifying-glass"></i>
                                    <input type="text" id="officerSearchInput" class="form-control dt-search-input" placeholder="Cari grup atau nama..." onkeyup="filterOfficersList()">
                                </div>
                            </div>

                            <!-- Grup Tim Kerja (Ringkas) -->
                            <div class="p-3 border-bottom">
                                <div class="dt-section-head px-1 mb-2">Grup Tim</div>
                                <div class="d-flex flex-column gap-1">
                                    <?php
                                    $simpleRooms = [
                                        ['key' => 'all',     'label' => 'Semua Tim Kerja', 'dot' => '#0ea5e9'],
                                        ['key' => 'sarpras', 'label' => 'Tim Sarpras',     'dot' => '#f59e0b'],
                                        ['key' => 'montib',  'label' => 'Tim Montib',      'dot' => '#10b981'],
                                        ['key' => 'kualid',  'label' => 'Tim Kualid',      'dot' => '#8b5cf6'],
                                    ];
                                    foreach ($simpleRooms as $sr):
                                        $isAct = ($room === $sr['key']);
                                    ?>
                                        <a href="diskusi_tim.php?room=<?= $sr['key'] ?>" class="dt-room-link <?= $isAct ? 'is-active' : '' ?>">
                                            <span class="dt-room-dot" style="background:<?= $isAct ? '#fff' : $sr['dot'] ?>; box-shadow: 0 0 0 3px <?= $isAct ? 'rgba(255,255,255,0.25)' : $sr['dot'] . '24' ?>;"></span>
                                            <span class="text-truncate"><?= $sr['label'] ?></span>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <!-- Pesan Langsung (Ringkas: 5 Teratas + Panah Lainnya) -->
                            <div class="p-3 flex-grow-1 d-flex flex-column overflow-hidden">
                                <div class="d-flex align-items-center justify-content-between px-1 mb-2">
                                    <span class="dt-section-head">Pesan Langsung</span>
                                    <?php if (count($officers) > 5): ?>
                                        <span class="badge rounded-pill bg-primary bg-opacity-10 text-primary px-2 py-1 fs-10.5 fw-bold"><?= count($officers) ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="flex-grow-1 pe-1" id="officersListContainer" style="overflow-y: auto;">
                                    <?php
                                    $topOfficers = array_slice($officers, 0, 5);
                                    $extraOfficers = array_slice($officers, 5);
                                    $hasActiveInExtra = false;
                                    foreach ($extraOfficers as $eo) {
                                        if ($room === 'direct' && $targetUserId == $eo['id']) {
                                            $hasActiveInExtra = true;
                                            break;
                                        }
                                    }
                                    ?>
                                    <ul class="list-unstyled d-flex flex-column gap-1 mb-0" id="officersUl">
                                        <?php foreach ($topOfficers as $off):
                                            $isMe = ($off['id'] == $currentUser['id']);
                                            $isTargetActive = ($room === 'direct' && $targetUserId == $off['id']);
                                        ?>
                                            <li class="officer-item-row" data-team="all" data-name="<?= strtolower(htmlspecialchars($off['name'] . ' ' . $off['jabatan'])) ?>">
                                                <a href="diskusi_tim.php?user_id=<?= $off['id'] ?>&room=direct" class="dt-dm-link <?= $isTargetActive ? 'is-active' : '' ?>">
                                                    <div class="position-relative flex-shrink-0">
                                                        <img src="<?= htmlspecialchars($off['avatar'] ?: 'assets/images/avatar/1.jpg') ?>" class="rounded-circle border border-2 border-white shadow-sm" width="34" height="34" style="object-fit: cover;" alt="">
                                                        <span class="position-absolute bottom-0 end-0 <?= $off['is_online'] ? 'online-dot-pulse' : 'offline-dot' ?>" style="width:9px;height:9px;"></span>
                                                    </div>
                                                    <div class="overflow-hidden">
                                                        <div class="dt-dm-name text-truncate"><?= htmlspecialchars($off['name']) ?><?= $isMe ? ' (Anda)' : '' ?></div>
                                                        <div class="dt-dm-sub text-truncate"><?= !empty($off['jabatan']) ? htmlspecialchars($off['jabatan']) : ($off['is_online'] ? 'Online' : 'Offline') ?></div>
                                                    </div>
                                                </a>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>

                                    <?php if (!empty($extraOfficers)): ?>
                                        <ul class="list-unstyled d-flex flex-column gap-1 mt-1 mb-0 <?= $hasActiveInExtra ? '' : 'd-none' ?>" id="officersExtraUl">
                                            <?php foreach ($extraOfficers as $off):
                                                $isMe = ($off['id'] == $currentUser['id']);
                                                $isTargetActive = ($room === 'direct' && $targetUserId == $off['id']);
                                            ?>
                                                <li class="officer-item-row" data-team="all" data-name="<?= strtolower(htmlspecialchars($off['name'] . ' ' . $off['jabatan'])) ?>">
                                                    <a href="diskusi_tim.php?user_id=<?= $off['id'] ?>&room=direct" class="dt-dm-link <?= $isTargetActive ? 'is-active' : '' ?>">
                                                        <div class="position-relative flex-shrink-0">
                                                            <img src="<?= htmlspecialchars($off['avatar'] ?: 'assets/images/avatar/1.jpg') ?>" class="rounded-circle border border-2 border-white shadow-sm" width="34" height="34" style="object-fit: cover;" alt="">
                                                            <span class="position-absolute bottom-0 end-0 <?= $off['is_online'] ? 'online-dot-pulse' : 'offline-dot' ?>" style="width:9px;height:9px;"></span>
                                                        </div>
                                                        <div class="overflow-hidden">
                                                            <div class="dt-dm-name text-truncate"><?= htmlspecialchars($off['name']) ?><?= $isMe ? ' (Anda)' : '' ?></div>
                                                            <div class="dt-dm-sub text-truncate"><?= !empty($off['jabatan']) ? htmlspecialchars($off['jabatan']) : ($off['is_online'] ? 'Online' : 'Offline') ?></div>
                                                        </div>
                                                    </a>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                        <button type="button"
                                                class="dt-more-btn"
                                                id="toggleExtraOfficersBtn"
                                                onclick="toggleExtraOfficers()">
                                            <span id="toggleExtraOfficersLabel"><?= $hasActiveInExtra ? 'Sembunyikan' : 'Lainnya (' . count($extraOfficers) . ')' ?></span>
                                            <i class="fa-solid <?= $hasActiveInExtra ? 'fa-chevron-up' : 'fa-chevron-down' ?> fs-11" id="toggleExtraOfficersIcon"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Right Area: Chat Content, Messages, and Inputs -->
                        <div class="col-xl-9 col-lg-8 d-flex flex-column" style="min-height: 610px;">
                            <!-- Mobile Compact Switcher: Grup Tim & Pesan Langsung -->
                            <div class="d-lg-none dt-mob-switcher">
                                <div class="dt-mob-pill">
                                    <i class="fa-solid fa-users text-primary"></i>
                                    <select class="form-select form-select-sm no-bootstrap-select dt-mob-select" aria-label="Pilih Grup Tim" onchange="if(this.value) window.location.href='diskusi_tim.php?room=' + encodeURIComponent(this.value)">
                                        <option value="all" <?= $room === 'all' ? 'selected' : '' ?>>Semua Tim</option>
                                        <option value="sarpras" <?= $room === 'sarpras' ? 'selected' : '' ?>>Tim Sarpras</option>
                                        <option value="montib" <?= $room === 'montib' ? 'selected' : '' ?>>Tim Montib</option>
                                        <option value="kualid" <?= $room === 'kualid' ? 'selected' : '' ?>>Tim Kualid</option>
                                        <?php if ($room === 'direct'): ?>
                                            <option value="" selected disabled>Mode: DM</option>
                                        <?php endif; ?>
                                    </select>
                                    <i class="fa-solid fa-chevron-down dt-mob-caret"></i>
                                </div>
                                <div class="dt-mob-pill">
                                    <i class="fa-solid fa-comment-dots text-success"></i>
                                    <select class="form-select form-select-sm no-bootstrap-select dt-mob-select" aria-label="Pilih Pesan Langsung" onchange="if(this.value) window.location.href='diskusi_tim.php?user_id=' + encodeURIComponent(this.value) + '&room=direct'">
                                        <option value="">Pesan Langsung</option>
                                        <?php foreach ($officers as $off): ?>
                                            <option value="<?= (int)$off['id'] ?>" <?= ($room === 'direct' && (int)$targetUserId === (int)$off['id']) ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($off['name']) ?><?= ($off['id'] == $currentUser['id']) ? ' (Anda)' : '' ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <i class="fa-solid fa-chevron-down dt-mob-caret"></i>
                                </div>
                            </div>
                            
                            <!-- Chat Active Header -->
                            <div class="p-3 border-bottom bg-light bg-opacity-50 d-flex align-items-center justify-content-between">
                                <div class="d-flex align-items-center overflow-hidden">
                                    <?php if ($room !== 'direct'): ?>
                                        <!-- Room Header -->
                                        <div class="rounded-3 d-flex align-items-center justify-content-center me-3 flex-shrink-0" style="width: 44px; height: 44px; background: <?= htmlspecialchars($activeRoomDef['color']) ?>20; border: 1px solid <?= htmlspecialchars($activeRoomDef['color']) ?>50;">
                                            <i class="material-symbols-outlined" style="color: <?= htmlspecialchars($activeRoomDef['color']) ?>; font-size: 26px;">
                                                <?= htmlspecialchars($activeRoomDef['icon']) ?>
                                            </i>
                                        </div>
                                        <div class="overflow-hidden">
                                            <div class="d-flex align-items-center gap-2">
                                                <h6 class="fw-bold mb-0 text-truncate text-dark fs-14"><?= htmlspecialchars($activeRoomDef['title']) ?></h6>
                                                <span class="badge bg-secondary-subtle text-secondary fs-10"><?= htmlspecialchars($activeRoomDef['badge']) ?></span>
                                            </div>
                                        </div>
                                    <?php elseif ($targetOfficer): ?>
                                        <!-- Direct Officer Header -->
                                        <div class="position-relative me-3 flex-shrink-0">
                                            <img src="<?= htmlspecialchars($targetOfficer['avatar'] ?: 'assets/images/avatar/1.jpg') ?>" class="rounded-circle" width="44" height="44" alt="">
                                            <span class="position-absolute bottom-0 end-0 <?= in_array($targetOfficer['id'], array_column(array_filter($officers, fn($o)=>$o['is_online']), 'id')) ? 'online-dot-pulse' : 'offline-dot' ?>"></span>
                                        </div>
                                        <div class="overflow-hidden">
                                            <div class="d-flex align-items-center gap-2">
                                                <h6 class="fw-bold mb-0 text-truncate text-dark fs-14" title="<?= htmlspecialchars($targetOfficer['name']) ?>"><?= htmlspecialchars($targetOfficer['name']) ?></h6>
                                                <?= renderTeamBadge($targetOfficer['tim_kerja']) ?>
                                            </div>
                                            <small class="text-muted d-block text-truncate fs-11" title="<?= htmlspecialchars($targetOfficer['jabatan']) ?> (NIP: <?= htmlspecialchars($targetOfficer['nip']) ?>)">
                                                <?= htmlspecialchars($targetOfficer['jabatan']) ?> • NIP: <?= htmlspecialchars($targetOfficer['nip']) ?>
                                            </small>
                                        </div>
                                    <?php else: ?>
                                        <!-- Direct Chat Default (No Officer Selected) -->
                                        <div class="rounded-3 d-flex align-items-center justify-content-center me-3 flex-shrink-0 bg-primary bg-opacity-10 text-primary" style="width: 44px; height: 44px;">
                                            <i class="material-symbols-outlined fs-24">chat</i>
                                        </div>
                                        <div>
                                            <h6 class="fw-bold mb-0 text-dark fs-14">Pesan Langsung (Direct Chat)</h6>
                                            <small class="text-muted fs-11">Pilih salah satu personil di sebelah kiri untuk memulai obrolan langsung</small>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                    <?php if ($room !== 'direct'): ?>
                                        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 py-1 fs-11 d-flex align-items-center" data-bs-toggle="modal" data-bs-target="#modalRoomMembers">
                                            <i class="material-symbols-outlined fs-14 me-1">group</i> Anggota (<?= count($activeRoomMembers) ?>)
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Messages Scroll Container -->
                            <div class="p-3 p-md-4 flex-grow-1 dlab-scroll" id="mainChatContainer" style="height: 480px; overflow-y: auto;">
                                <?php if ($room === 'direct' && !$targetOfficer): ?>
                                    <!-- Welcome Screen for Direct Chat with Team Directory -->
                                    <div class="text-center py-4">
                                        <div class="rounded-circle d-inline-flex align-items-center justify-content-center bg-primary bg-opacity-10 text-primary mb-3" style="width: 60px; height: 60px;">
                                            <i class="material-symbols-outlined fs-32">forum</i>
                                        </div>
                                        <h5 class="fw-bold text-dark">Pilih Personil Balmon untuk Memulai Pesan Langsung</h5>
                                        <p class="text-muted fs-12 mb-4" style="max-width: 480px; margin: 0 auto;">
                                            Silakan klik nama personil pada daftar di samping kiri, atau pilih langsung dari perwakilan masing-masing tim kerja di bawah ini:
                                        </p>

                                        <div class="row g-3 justify-content-center text-start">
                                            <!-- Pimpinan -->
                                            <div class="col-md-6 col-xl-3">
                                                <div class="card border h-100 shadow-none bg-light bg-opacity-25 p-2">
                                                    <span class="fs-11 fw-bold text-primary mb-2 d-block"><i class="material-symbols-outlined fs-12 align-middle">shield_person</i> Pimpinan Balai</span>
                                                    <?php foreach ($pimpinanOfficers as $p): ?>
                                                        <a href="diskusi_tim.php?user_id=<?= $p['id'] ?>&room=direct" class="text-decoration-none d-flex align-items-center p-1 rounded hover-bg text-dark">
                                                            <img src="<?= htmlspecialchars($p['avatar'] ?: 'assets/images/avatar/1.jpg') ?>" class="rounded-circle me-2" width="28" height="28" alt="">
                                                            <div class="overflow-hidden">
                                                                <span class="fs-11 fw-bold d-block text-truncate"><?= htmlspecialchars($p['name']) ?></span>
                                                                <span class="fs-10 text-muted d-block text-truncate">Kepala Balai</span>
                                                            </div>
                                                        </a>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>

                                            <!-- Montib -->
                                            <div class="col-md-6 col-xl-3">
                                                <div class="card border h-100 shadow-none bg-light bg-opacity-25 p-2">
                                                    <span class="fs-11 fw-bold text-success mb-2 d-block"><i class="material-symbols-outlined fs-12 align-middle">radar</i> Tim Montib (<?= count($montibOfficers) ?>)</span>
                                                    <?php foreach (array_slice($montibOfficers, 0, 3) as $m): ?>
                                                        <a href="diskusi_tim.php?user_id=<?= $m['id'] ?>&room=direct" class="text-decoration-none d-flex align-items-center p-1 rounded hover-bg text-dark mb-1">
                                                            <img src="<?= htmlspecialchars($m['avatar'] ?: 'assets/images/avatar/1.jpg') ?>" class="rounded-circle me-2" width="28" height="28" alt="">
                                                            <div class="overflow-hidden">
                                                                <span class="fs-11 fw-bold d-block text-truncate"><?= htmlspecialchars($m['name']) ?></span>
                                                                <span class="fs-10 text-muted d-block text-truncate"><?= htmlspecialchars($m['jabatan']) ?></span>
                                                            </div>
                                                        </a>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>

                                            <!-- Sarpras -->
                                            <div class="col-md-6 col-xl-3">
                                                <div class="card border h-100 shadow-none bg-light bg-opacity-25 p-2">
                                                    <span class="fs-11 fw-bold text-warning mb-2 d-block"><i class="material-symbols-outlined fs-12 align-middle">construction</i> Tim Sarpras (<?= count($sarprasOfficers) ?>)</span>
                                                    <?php foreach (array_slice($sarprasOfficers, 0, 3) as $s): ?>
                                                        <a href="diskusi_tim.php?user_id=<?= $s['id'] ?>&room=direct" class="text-decoration-none d-flex align-items-center p-1 rounded hover-bg text-dark mb-1">
                                                            <img src="<?= htmlspecialchars($s['avatar'] ?: 'assets/images/avatar/1.jpg') ?>" class="rounded-circle me-2" width="28" height="28" alt="">
                                                            <div class="overflow-hidden">
                                                                <span class="fs-11 fw-bold d-block text-truncate"><?= htmlspecialchars($s['name']) ?></span>
                                                                <span class="fs-10 text-muted d-block text-truncate"><?= htmlspecialchars($s['jabatan']) ?></span>
                                                            </div>
                                                        </a>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>

                                            <!-- Kualid -->
                                            <div class="col-md-6 col-xl-3">
                                                <div class="card border h-100 shadow-none bg-light bg-opacity-25 p-2">
                                                    <span class="fs-11 fw-bold text-purple mb-2 d-block" style="color: #a855f7;"><i class="material-symbols-outlined fs-12 align-middle">verified</i> Tim Kualid (<?= count($kualidOfficers) ?>)</span>
                                                    <?php foreach (array_slice($kualidOfficers, 0, 3) as $k): ?>
                                                        <a href="diskusi_tim.php?user_id=<?= $k['id'] ?>&room=direct" class="text-decoration-none d-flex align-items-center p-1 rounded hover-bg text-dark mb-1">
                                                            <img src="<?= htmlspecialchars($k['avatar'] ?: 'assets/images/avatar/1.jpg') ?>" class="rounded-circle me-2" width="28" height="28" alt="">
                                                            <div class="overflow-hidden">
                                                                <span class="fs-11 fw-bold d-block text-truncate"><?= htmlspecialchars($k['name']) ?></span>
                                                                <span class="fs-10 text-muted d-block text-truncate"><?= htmlspecialchars($k['jabatan']) ?></span>
                                                            </div>
                                                        </a>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-5 text-muted">
                                        <i class="fa fa-spinner fa-spin fa-2x mb-2 text-primary"></i>
                                        <p class="fs-13">Memuat riwayat percakapan...</p>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Chat Input Form -->
                            <?php if ($room !== 'direct' || $targetOfficer): ?>
                                <div class="p-3 border-top bg-light bg-opacity-50">
                                    <form id="mainChatForm" onsubmit="sendMainChatMessage(event)">
                                        <div class="input-group">
                                            <?php
                                            $placeholder = 'Ketik pesan koordinasi...';
                                            if ($room === 'all') {
                                                $placeholder = 'Ketik pesan koordinasi untuk seluruh Tim Kerja Balmon...';
                                            } elseif ($room === 'sarpras') {
                                                $placeholder = 'Ketik pesan koordinasi untuk Tim Kerja Sarpras...';
                                            } elseif ($room === 'montib') {
                                                $placeholder = 'Ketik pesan koordinasi untuk Tim Kerja Montib SFR & APT...';
                                            } elseif ($room === 'kualid') {
                                                $placeholder = 'Ketik pesan koordinasi untuk Tim Kerja Kualid...';
                                            } elseif ($targetOfficer) {
                                                $placeholder = 'Ketik pesan langsung ke ' . htmlspecialchars($targetOfficer['name']) . '...';
                                            }
                                            ?>
                                            <input type="text" id="mainChatInput" class="form-control" placeholder="<?= $placeholder ?>" required autocomplete="off">
                                            <button type="submit" class="btn btn-primary px-4 fw-bold shadow-sm d-flex align-items-center">
                                                <i class="fa-solid fa-paper-plane me-2"></i> Kirim
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </div>

                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Anggota Tim Resmi -->
<?php if ($room !== 'direct'): ?>
<div class="modal fade" id="modalRoomMembers" tabindex="-1" aria-labelledby="modalRoomMembersLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-bottom py-3">
                <div class="d-flex align-items-center">
                    <div class="rounded-3 d-flex align-items-center justify-content-center me-2" style="width: 36px; height: 36px; background: <?= htmlspecialchars($activeRoomDef['color']) ?>20; border: 1px solid <?= htmlspecialchars($activeRoomDef['color']) ?>40;">
                        <i class="material-symbols-outlined" style="color: <?= htmlspecialchars($activeRoomDef['color']) ?>; font-size: 20px;">
                            <?= htmlspecialchars($activeRoomDef['icon']) ?>
                        </i>
                    </div>
                    <div>
                        <h6 class="modal-title fw-bold mb-0 text-dark" id="modalRoomMembersLabel">
                            Daftar Anggota: <?= htmlspecialchars($activeRoomDef['title']) ?>
                        </h6>
                        <small class="text-muted fs-11">Total <?= count($activeRoomMembers) ?> Personel terdaftar di ruang koordinasi ini</small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3">
                <div class="row g-2">
                    <?php foreach ($activeRoomMembers as $m): ?>
                        <div class="col-md-6">
                            <div class="card border h-100 shadow-none mb-0 p-2 d-flex flex-row align-items-center justify-content-between">
                                <div class="d-flex align-items-center overflow-hidden me-2">
                                    <div class="position-relative me-2 flex-shrink-0">
                                        <img src="<?= htmlspecialchars($m['avatar'] ?: 'assets/images/avatar/1.jpg') ?>" class="rounded-circle" width="40" height="40" alt="">
                                        <span class="position-absolute bottom-0 end-0 <?= $m['is_online'] ? 'online-dot-pulse' : 'offline-dot' ?>"></span>
                                    </div>
                                    <div class="overflow-hidden">
                                        <strong class="fs-12 text-dark text-truncate d-block" title="<?= htmlspecialchars($m['name']) ?>">
                                            <?= htmlspecialchars($m['name']) ?>
                                        </strong>
                                        <small class="text-muted d-block text-truncate fs-11" title="<?= htmlspecialchars($m['jabatan']) ?>">
                                            <?= htmlspecialchars($m['jabatan']) ?>
                                        </small>
                                        <div class="mt-1">
                                            <?= renderTeamBadge($m['tim_kerja'], true) ?>
                                        </div>
                                    </div>
                                </div>
                                <?php if ($m['id'] != $currentUser['id']): ?>
                                    <a href="diskusi_tim.php?user_id=<?= $m['id'] ?>&room=direct" class="btn btn-xs btn-outline-primary rounded-pill px-2 py-1 fs-11 flex-shrink-0" title="Kirim Pesan Langsung">
                                        <i class="material-symbols-outlined fs-12 align-middle">chat</i> Chat
                                    </a>
                                <?php else: ?>
                                    <span class="badge bg-light text-muted fs-10 flex-shrink-0">Anda</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="modal-footer border-top py-2">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

<script>
const currentRoom = '<?= $room ?>';
const targetUserId = <?= $targetUserId ? (int)$targetUserId : 'null' ?>;
const myUserId = <?= (int)$currentUser['id'] ?>;
let lastMessageCount = 0;
let currentOfficerFilter = 'all';

function escapeHtml(str) {
    if (!str) return '';
    return str.replace(/[&<>"']/g, function(m) {
        return {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        }[m];
    });
}

function renderSenderTeamBadge(timKerja) {
    if (!timKerja) return '';
    let tk = timKerja.toLowerCase();
    if (tk.indexOf('montib') !== -1) {
        return '<span class="badge ms-1 px-1 py-0 fs-10" style="background: rgba(16, 185, 129, 0.15); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.3);">Tim Montib</span>';
    } else if (tk.indexOf('sarana') !== -1 || tk.indexOf('sarpras') !== -1) {
        return '<span class="badge ms-1 px-1 py-0 fs-10" style="background: rgba(245, 158, 11, 0.15); color: #f59e0b; border: 1px solid rgba(245, 158, 11, 0.3);">Tim Sarpras</span>';
    } else if (tk.indexOf('kualitas') !== -1 || tk.indexOf('kualid') !== -1) {
        return '<span class="badge ms-1 px-1 py-0 fs-10" style="background: rgba(168, 85, 247, 0.15); color: #a855f7; border: 1px solid rgba(168, 85, 247, 0.3);">Tim Kualid</span>';
    } else if (tk.indexOf('kepala') !== -1) {
        return '<span class="badge ms-1 px-1 py-0 fs-10" style="background: rgba(56, 189, 248, 0.15); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.3);">Kepala Balai</span>';
    }
    return '';
}

function fetchChatMessages() {
    if (currentRoom === 'direct' && !targetUserId) {
        return; // No officer selected yet
    }

    let url = 'api/diskusi_tim.php?limit=100';
    if (currentRoom !== 'direct') {
        url += '&room=' + encodeURIComponent(currentRoom);
    } else if (targetUserId) {
        url += '&user_id=' + targetUserId;
    }

    fetch(url)
        .then(res => res.json())
        .then(data => {
            if (data.success && data.messages) {
                renderMessages(data.messages);
            }
        })
        .catch(err => console.log('Chat fetch error:', err));
}

function renderMessages(messages) {
    const container = document.getElementById('mainChatContainer');
    if (!container) return;

    if (messages.length === 0) {
        container.innerHTML = `
            <div class="text-center py-5 text-muted">
                <i class="fa-regular fa-comment-dots fa-3x mb-3 text-muted"></i>
                <h6 class="fw-bold">Belum ada percakapan di ruang ini.</h6>
                <p class="fs-12 text-muted">Mulai diskusi atau koordinasi kegiatan monitoring sekarang.</p>
            </div>
        `;
        return;
    }

    let html = '';
    messages.forEach(msg => {
        const isMe = msg.sender_id === myUserId;
        html += `
            <div class="d-flex justify-content-${isMe ? 'end' : 'start'} mb-3">
                ${!isMe ? `
                    <div class="me-2 flex-shrink-0">
                        <img src="${msg.avatar || 'assets/images/avatar/1.jpg'}" class="rounded-circle" width="34" height="34" alt="">
                    </div>
                ` : ''}
                <div style="max-width: 72%;">
                    ${!isMe ? `
                        <div class="d-flex align-items-center mb-1">
                            <span class="fw-bold fs-11 text-dark">${escapeHtml(msg.sender_name)}</span>
                            ${renderSenderTeamBadge(msg.sender_tim_kerja)}
                        </div>
                    ` : ''}
                    <div class="p-3 shadow-sm ${isMe ? 'chat-bubble-me' : 'chat-bubble-other'}">
                        <div class="fs-13" style="word-break: break-word; line-height: 1.5;">${escapeHtml(msg.message)}</div>
                    </div>
                    <small class="fs-10 text-muted d-block mt-1 ${isMe ? 'text-end' : 'text-start'}">
                        ${msg.time_formatted || ''}
                    </small>
                </div>
            </div>
        `;
    });

    const isAtBottom = container.scrollHeight - container.scrollTop <= container.clientHeight + 100;
    container.innerHTML = html;

    if (messages.length !== lastMessageCount || isAtBottom) {
        container.scrollTop = container.scrollHeight;
        lastMessageCount = messages.length;
    }
}

function sendMainChatMessage(e) {
    e.preventDefault();
    const input = document.getElementById('mainChatInput');
    const msg = input.value.trim();
    if (!msg) return;

    const payload = {
        is_team: (currentRoom !== 'direct') ? 1 : 0,
        room_key: currentRoom,
        receiver_id: targetUserId,
        message: msg
    };

    fetch('api/diskusi_tim.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(payload)
    })
    .then(res => res.json())
    .then(res => {
        if (res.success) {
            input.value = '';
            fetchChatMessages();
        } else {
            alert(res.message || 'Gagal mengirim pesan.');
        }
    })
    .catch(() => alert('Gagal mengirim pesan. Periksa koneksi Anda.'));
}

// Client-side filtering of officers in Direct Chat section
function setOfficerFilter(team, btnEl) {
    currentOfficerFilter = team;
    document.querySelectorAll('.filter-team-pill').forEach(el => el.classList.remove('active'));
    if (btnEl) btnEl.classList.add('active');
    filterOfficersList();
}

function toggleExtraOfficers() {
    const extraUl = document.getElementById('officersExtraUl');
    const lbl = document.getElementById('toggleExtraOfficersLabel');
    const icon = document.getElementById('toggleExtraOfficersIcon');
    if (!extraUl) return;
    const isHidden = extraUl.classList.toggle('d-none');
    const extraCount = extraUl.querySelectorAll('.officer-item-row').length;
    if (lbl) lbl.textContent = isHidden ? `Lainnya (${extraCount})` : 'Sembunyikan';
    if (icon) icon.className = isHidden ? 'fa-solid fa-chevron-down fs-10' : 'fa-solid fa-chevron-up fs-10';
}

function filterOfficersList() {
    const searchVal = (document.getElementById('officerSearchInput').value || '').toLowerCase().trim();
    const extraUl = document.getElementById('officersExtraUl');
    if (extraUl && searchVal) {
        extraUl.classList.remove('d-none');
    }
    const rows = document.querySelectorAll('.officer-item-row');

    rows.forEach(row => {
        const rowTeam = row.getAttribute('data-team');
        const rowName = row.getAttribute('data-name');

        const matchTeam = (currentOfficerFilter === 'all') || (rowTeam === currentOfficerFilter);
        const matchSearch = (!searchVal) || (rowName.indexOf(searchVal) !== -1);

        if (matchTeam && matchSearch) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

// Personnel Balmon Table Filter Functions
let currentPersonnelTeam = 'all';

function setPersonnelTeamFilter(team, btnEl) {
    currentPersonnelTeam = team;
    document.querySelectorAll('.personnel-filter-btn').forEach(btn => {
        btn.classList.remove('btn-primary', 'btn-info', 'btn-warning', 'btn-success', 'active');
        btn.classList.add('btn-outline-primary', 'btn-outline-info', 'btn-outline-warning', 'btn-outline-success');
    });
    if (btnEl) {
        btnEl.classList.remove('btn-outline-primary', 'btn-outline-info', 'btn-outline-warning', 'btn-outline-success');
        btnEl.classList.add('btn-primary', 'active');
    }
    filterPersonnelTable();
}

function filterPersonnelTable() {
    const inputEl = document.getElementById('personnelSearchInput');
    const searchVal = (inputEl ? inputEl.value : '').toLowerCase().trim();
    const rows = document.querySelectorAll('.personnel-table-row');
    let visibleCount = 0;

    rows.forEach(row => {
        const rowTeam = (row.getAttribute('data-team') || '').toLowerCase();
        const rowSearch = (row.getAttribute('data-search') || '').toLowerCase();

        const matchTeam = (currentPersonnelTeam === 'all') || (rowTeam === currentPersonnelTeam);
        const matchSearch = (!searchVal) || (rowSearch.indexOf(searchVal) !== -1);

        if (matchTeam && matchSearch) {
            row.style.display = '';
            visibleCount++;
        } else {
            row.style.display = 'none';
        }
    });

    document.querySelectorAll('.personnel-mobile-row').forEach(item => {
        const rowTeam = (item.getAttribute('data-team') || '').toLowerCase();
        const rowSearch = (item.getAttribute('data-search') || '').toLowerCase();
        const matchTeam = (currentPersonnelTeam === 'all') || (rowTeam === currentPersonnelTeam);
        const matchSearch = (!searchVal) || (rowSearch.indexOf(searchVal) !== -1);
        item.style.setProperty('display', (matchTeam && matchSearch) ? 'flex' : 'none', 'important');
    });

    const noDataEl = document.getElementById('personnelNoData');
    if (noDataEl) {
        noDataEl.style.display = (visibleCount === 0) ? '' : 'none';
    }
    const countBadge = document.getElementById('personnelCountBadge');
    if (countBadge) {
        countBadge.textContent = visibleCount + ' Personel Ditampilkan';
    }
}

// Initial fetch and auto-refresh every 3 seconds for chat container
document.addEventListener('DOMContentLoaded', function() {
    if (document.getElementById('mainChatContainer')) {
        fetchChatMessages();
        setInterval(fetchChatMessages, 3000);
    }
});
</script>
