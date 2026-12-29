<?php
// includes/header.php — Spatial Glass Command Topbar
$currentUser = currentUser();
$unreadCount = $currentUser ? getUnreadMessagesCount($currentUser['id']) : 0;
$currentThemeMode = $themeVersion ?? ($currentUser['theme_mode'] ?? ($_COOKIE['version'] ?? 'light'));
$hdrVerifiedCnt = 0; $hdrTotalCnt = 0;
try {
    $pdoHdr = getDbConnection();
    $hdrRow = $pdoHdr->query("SELECT COUNT(*) as tot, SUM(CASE WHEN status='verified' THEN 1 ELSE 0 END) as ver FROM monitoring_reports")->fetch();
    $hdrTotalCnt = (int)($hdrRow['tot'] ?? 0);
    $hdrVerifiedCnt = (int)($hdrRow['ver'] ?? 0);
} catch (Exception $e) {}
?>
<div class="header">
    <div class="header-content">
        <nav class="navbar navbar-expand">
            <div class="collapse navbar-collapse justify-content-between gap-2">
                <!-- Left: Mobile Drawer Button + Home Icon Button -->
                <div class="header-left d-flex align-items-center gap-2 min-w-0">
                    <button type="button" class="mr-icon-btn d-inline-flex d-lg-none flex-shrink-0" onclick="mrToggleMobileRail()" title="Menu Navigasi">
                        <i class="fa-solid fa-bars"></i>
                    </button>

                    <a href="index.php" class="mr-icon-btn d-none d-lg-inline-flex" title="Beranda / Dashboard" aria-label="Beranda">
                        <i class="fa-solid fa-house fs-14"></i>
                    </a>
                </div>

                <!-- Right: Spotlight Search + Live Telemetry + Quick Input + Utilities -->
                <ul class="navbar-nav header-right d-flex align-items-center gap-2 flex-row ms-auto">
                    <!-- Spotlight Command Bar -->
                    <li class="nav-item header-search-nav-item d-none d-md-flex align-items-center">
                        <div class="header-search-wrapper position-relative" id="headerGlobalSearchWrapper">
                            <div class="header-search-box d-flex align-items-center">
                                <span class="search-icon-left text-muted me-2">
                                    <i class="fa-solid fa-magnifying-glass fs-12"></i>
                                </span>
                                <input type="text"
                                       id="headerGlobalSearchInput"
                                       class="search-input-field border-0 flex-grow-1"
                                       placeholder="Cari kegiatan, PK, SPT..."
                                       autocomplete="off"
                                       aria-label="Spotlight Command Search">
                                <div class="search-actions-right d-flex align-items-center gap-1">
                                    <button type="button" id="headerSearchClearBtn" class="search-clear-btn d-none border-0 bg-transparent text-muted" title="Hapus pencarian">
                                        <i class="fa-solid fa-xmark"></i>
                                    </button>
                                </div>
                            </div>

                            <!-- Floating Search Results Dropdown -->
                            <div class="header-search-dropdown shadow-lg d-none" id="headerSearchDropdown">
                                <div class="search-dropdown-header px-3 py-2 border-bottom d-flex justify-content-between align-items-center">
                                    <span class="fs-11 fw-bold text-uppercase text-muted tracking-wider" id="searchCategoryLabel">Akses Cepat</span>
                                </div>
                                <div class="search-results-list py-1" id="searchResultsList" style="max-height: 390px; overflow-y: auto;"></div>
                                <div class="search-dropdown-footer px-3 py-1.5 border-top d-flex justify-content-between align-items-center fs-11 text-muted">
                                    <span><i class="fa-solid fa-arrow-turn-down me-1"></i> Enter untuk buka</span>
                                    <span><i class="fa-solid fa-arrows-up-down me-1"></i> Navigasi</span>
                                </div>
                            </div>
                        </div>
                    </li>

                    <!-- Compact Live Verification Capsule -->
                    <li class="nav-item d-none d-xxl-flex align-items-center">
                        <a href="verification.php" class="mr-kpi-capsule" title="Rekap Laporan Terverifikasi">
                            <span class="mr-kpi-dot"></span>
                            <span><?= $hdrVerifiedCnt ?>/<?= $hdrTotalCnt ?> Sah</span>
                        </a>
                    </li>

                    <!-- Pilih Tema Tampilan (Popup Multi-Tema - Desktop) -->
                    <li class="nav-item d-none d-lg-flex align-items-center">
                        <button type="button" class="mr-icon-btn dz-theme-mode <?= ($currentThemeMode === 'dark') ? 'active' : '' ?>" id="themeToggleBtn" data-bs-toggle="modal" data-bs-target="#modalThemePicker" title="Pilih Tema Tampilan" aria-label="Pilih Tema Tampilan">
                            <i class="fa-solid fa-palette fs-14"></i>
                        </button>
                    </li>

                    <!-- Team Chat & Online Officers Offcanvas -->
                    <li class="nav-item d-none d-lg-flex align-items-center">
                        <a class="mr-icon-btn" href="javascript:void(0);" data-bs-toggle="offcanvas" data-bs-target="#offcanvasChat" aria-controls="offcanvasChat" title="Diskusi Tim & Petugas Online">
                            <i class="fa-solid fa-comment-dots fs-14"></i>
                            <?php if ($unreadCount > 0): ?>
                                <span class="badge rounded-pill bg-danger position-absolute top-0 start-100 translate-middle" style="font-size: 9px; padding: 2px 5px;"><?= $unreadCount ?></span>
                            <?php endif; ?>
                        </a>
                    </li>

                    <!-- Language Switcher (ID / EN) -->
                    <li class="nav-item dropdown notranslate" id="mrLangSwitcherLi">
                        <a class="d-inline-flex align-items-center gap-1.5 px-2.5 py-1 rounded-pill border text-decoration-none" style="border-color: var(--mr-border) !important; background: var(--mr-surface-inset); color: var(--mr-ink); height: 36px;" href="javascript:void(0);" role="button" data-bs-toggle="dropdown" aria-expanded="false" title="Pilih Bahasa / Select Language" aria-label="Select Language">
                            <span id="mrLangCurrentFlag" class="d-inline-flex align-items-center flex-shrink-0" style="width: 18px; height: 13px; border-radius: 2px; overflow: hidden; border: 1px solid rgba(0,0,0,0.18);">
                                <svg viewBox="0 0 24 16" width="18" height="13" xmlns="http://www.w3.org/2000/svg"><rect width="24" height="8" y="0" fill="#CE1126"/><rect width="24" height="8" y="8" fill="#FFFFFF"/></svg>
                            </span>
                            <span id="mrLangCurrentCode" class="fs-11 fw-bold" style="letter-spacing: 0.3px;">ID</span>
                            <i class="fa-solid fa-chevron-down fs-9 text-muted d-none d-sm-inline"></i>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end rounded-4 p-1.5 shadow-lg" style="min-width: 185px;">
                            <div class="px-2.5 py-1 fs-10 fw-bold text-uppercase text-muted" style="letter-spacing: 0.5px;">Language / Bahasa</div>
                            <a href="javascript:void(0);" class="dropdown-item rounded-3 py-1.5 px-2.5 fs-12 d-flex align-items-center justify-content-between" data-mr-lang="id">
                                <span class="d-inline-flex align-items-center gap-2">
                                    <span class="d-inline-flex align-items-center flex-shrink-0" style="width: 18px; height: 13px; border-radius: 2px; overflow: hidden; border: 1px solid rgba(0,0,0,0.18);">
                                        <svg viewBox="0 0 24 16" width="18" height="13" xmlns="http://www.w3.org/2000/svg"><rect width="24" height="8" y="0" fill="#CE1126"/><rect width="24" height="8" y="8" fill="#FFFFFF"/></svg>
                                    </span>
                                    <span>Indonesia (ID)</span>
                                </span>
                                <i class="fa-solid fa-check text-primary fs-11 mr-lang-check" style="opacity: 1;"></i>
                            </a>
                            <a href="javascript:void(0);" class="dropdown-item rounded-3 py-1.5 px-2.5 fs-12 d-flex align-items-center justify-content-between" data-mr-lang="en">
                                <span class="d-inline-flex align-items-center gap-2">
                                    <span class="d-inline-flex align-items-center flex-shrink-0" style="width: 18px; height: 13px; border-radius: 2px; overflow: hidden; border: 1px solid rgba(0,0,0,0.18);">
                                        <svg viewBox="0 0 60 40" width="18" height="13" xmlns="http://www.w3.org/2000/svg"><rect width="60" height="40" fill="#012169"/><path d="M0,0 L60,40 M60,0 L0,40" stroke="#FFFFFF" stroke-width="8"/><path d="M0,0 L60,40 M60,0 L0,40" stroke="#C8102E" stroke-width="4"/><path d="M30,0 V40 M0,20 H60" stroke="#FFFFFF" stroke-width="12"/><path d="M30,0 V40 M0,20 H60" stroke="#C8102E" stroke-width="7"/></svg>
                                    </span>
                                    <span>English (EN)</span>
                                </span>
                                <i class="fa-solid fa-check text-primary fs-11 mr-lang-check" style="opacity: 0;"></i>
                            </a>
                        </div>
                    </li>

                    <!-- Officer Profile Dropdown -->
                    <li class="nav-item dropdown header-profile2">
                        <a class="d-inline-flex align-items-center gap-2 p-1 pe-2 rounded-pill border text-decoration-none" style="border-color: var(--mr-border) !important; background: var(--mr-surface-inset);" href="javascript:void(0);" role="button" data-bs-toggle="dropdown" aria-expanded="false" title="<?= htmlspecialchars($currentUser['name'] ?? 'Petugas Balmon') ?>">
                            <img src="<?= htmlspecialchars($currentUser['avatar'] ?? 'assets/images/avatar/1.jpg') ?>" class="rounded-circle flex-shrink-0" width="28" height="28" alt="">
                            <span class="d-none d-xl-inline fs-11.5 fw-bold text-truncate" style="max-width: 110px; color: var(--mr-ink);">
                                <?= htmlspecialchars(explode(' ', trim($currentUser['name'] ?? 'PFR'))[0]) ?>
                            </span>
                            <i class="fa-solid fa-chevron-down fs-9 text-muted d-none d-xl-inline"></i>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end pb-0 rounded-4" style="min-width: 245px;">
                            <div class="p-3 border-bottom" style="border-color: var(--mr-border) !important;">
                                <div class="d-flex align-items-center gap-2.5">
                                    <img src="<?= htmlspecialchars($currentUser['avatar'] ?? 'assets/images/avatar/1.jpg') ?>" class="rounded-circle flex-shrink-0 border" width="42" height="42" alt="">
                                    <div class="overflow-hidden">
                                        <h6 class="mb-0 fw-bold fs-13 text-truncate"><?= htmlspecialchars($currentUser['name'] ?? '') ?></h6>
                                        <small class="text-primary fw-semibold d-block fs-11">NIP: <?= htmlspecialchars($currentUser['nip'] ?? '') ?></small>
                                    </div>
                                </div>
                            </div>
                            <div class="p-2">
                                <a href="profile.php" class="dropdown-item rounded-3 py-2 fs-12"><i class="fa-solid fa-user me-2 text-primary"></i> Profil Saya</a>
                                <a href="kalender_pribadi.php" class="dropdown-item rounded-3 py-2 fs-12"><i class="fa-solid fa-calendar-check me-2 text-warning"></i> Kalender Pribadi &amp; To-Do</a>
                                <button type="button" class="dropdown-item rounded-3 py-2 fs-12 d-lg-none" data-bs-toggle="modal" data-bs-target="#modalThemePicker"><i class="fa-solid fa-palette me-2 text-info"></i> Pilih Tema</button>
                                <hr class="dropdown-divider my-1">
                                <a href="logout.php" class="dropdown-item rounded-3 py-2 fs-12 text-danger fw-bold"><i class="fa-solid fa-right-from-bracket me-2"></i> Logout</a>
                            </div>
                        </div>
                    </li>
                </ul>
            </div>
        </nav>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchWrapper = document.getElementById('headerGlobalSearchWrapper');
    const searchInput = document.getElementById('headerGlobalSearchInput');
    const searchDropdown = document.getElementById('headerSearchDropdown');
    const searchResultsList = document.getElementById('searchResultsList');
    const searchClearBtn = document.getElementById('headerSearchClearBtn');
    const searchCatLabel = document.getElementById('searchCategoryLabel');

    if (!searchWrapper || !searchInput || !searchDropdown) return;

    const searchCatalog = [
        // Navigasi Utama & Aksi Cepat
        { title: 'Kalender Kegiatan Timeline (Minggu / Hari / Bulan)', subtitle: 'Tampilan visual jadwal SPT & realisasi laporan per hari dan jam', category: 'Navigasi Utama', url: 'schedules.php?view=calendar', icon: 'fa-calendar-days', color: '#84CC16', tags: 'kalender timeline minggu hari bulan jadwal spt' },
        { title: 'Kalender Pribadi & To-Do List Harian', subtitle: 'Pantau kegiatan pribadi 1 tahun penuh & catatan pekerjaan harian pegawai', category: 'Navigasi Utama', url: 'kalender_pribadi.php', icon: 'fa-calendar-check', color: '#F97316', tags: 'kalender pribadi pegawai 1 tahun todo list harian catatan pekerjaan' },
        { title: 'Dashboard', subtitle: 'Ringkasan capaian PK, target RKT, dan 11 kegiatan operasional', category: 'Navigasi Utama', url: 'index.php', icon: 'fa-house-chimney', color: '#0070E0', tags: 'home beranda dashboard hub utama ringkasan eksekutif ikhtisar' },
        { title: '11 Kegiatan Monitoring Lapangan', subtitle: 'Daftar lengkap 11 kategori kegiatan monitoring lapangan Balmon', category: 'Navigasi Utama', url: 'kegiatan_monitoring.php', icon: 'fa-layer-group', color: '#0891B2', tags: '11 kegiatan monitoring kategori lapangan bento' },
        { title: 'Menu Pelaporan & Verifikasi Digital', subtitle: 'Pemeriksaan laporan, paraf Katim, dan tanda tangan digital Kabalmon', category: 'Navigasi Utama', url: 'verification.php', icon: 'fa-file-shield', color: '#10B981', tags: 'verifikasi tanda tangan digital paraf laporan approve validasi pelaporan' },
        { title: 'Rekap Jadwal & Agenda SPT', subtitle: 'Tabel & grid Surat Perintah Tugas monitoring lapangan', category: 'Navigasi Utama', url: 'schedules.php', icon: 'fa-list-check', color: '#F59E0B', tags: 'spt jadwal agenda tugas surat perintah surat tugas' },
        { title: 'Terbitkan Jadwal SPT Baru', subtitle: 'Input Surat Perintah Tugas tim PFR baru', category: 'Navigasi Utama', url: 'schedule_add.php', icon: 'fa-calendar-plus', color: '#0EA5E9', tags: 'tambah spt buat jadwal baru' },
        { title: 'Impor Data & Tracing Capaian', subtitle: 'Pembaruan otomatis dari Excel/CSV & jejak audit', category: 'Navigasi Utama', url: 'import_data.php', icon: 'fa-file-import', color: '#8B5CF6', tags: 'import impor excel csv upload bukti tracing' },
        { title: 'Pesan & Diskusi Tim Balmon', subtitle: 'Forum koordinasi internal tim kerja Sarpras, Montib, Kualid', category: 'Navigasi Utama', url: 'diskusi_tim.php', icon: 'fa-comments', color: '#06B6D4', tags: 'chat pesan diskusi tim komunikasi pegawai' },
        { title: 'Profil & Preferensi Personel', subtitle: 'Foto profil, email dinas, dan pengaturan tema tampilan', category: 'Navigasi Utama', url: 'profile.php', icon: 'fa-user-gear', color: '#64748B', tags: 'profil akun user password tema gelap terang' },

        // 11 Kategori Monitoring Lapangan
        { title: '1. Monitoring Spektrum Frekuensi (SFR)', subtitle: 'Kategori 1 - Observasi & pemantauan pita frekuensi radio', category: 'Kegiatan Monitoring', url: 'monitoring_spektrum.php', icon: 'fa-tower-broadcast', color: '#0070E0', tags: 'sfr spektrum frekuensi radio pita observasi' },
        { title: '2. Monitoring Microwave Link', subtitle: 'Kategori 2 - Pengawasan stasiun transmisi microwave point-to-point', category: 'Kegiatan Monitoring', url: 'monitoring_microwavelink.php', icon: 'fa-arrows-split-up-and-left', color: '#0284C7', tags: 'mwl microwave link p2p transmisi stasiun' },
        { title: '3. Monitoring Radio Siaran FM', subtitle: 'Kategori 3 - Pengukuran deviasi, daya pancar & harmonisa siaran FM', category: 'Kegiatan Monitoring', url: 'monitoring_radio_fm.php', icon: 'fa-radio', color: '#10B981', tags: 'rfm radio fm siaran deviasi daya modulasi broadcaster' },
        { title: '4. Monitoring Televisi Digital (DVB-T2)', subtitle: 'Kategori 4 - Pengukuran MER, BER, level daya TV digital terestrial', category: 'Kegiatan Monitoring', url: 'monitoring_tv_digital.php', icon: 'fa-tv', color: '#F59E0B', tags: 'tvd tv digital dvb-t2 siaran televisi mer ber multiplexer' },
        { title: '5. Monitoring Frekuensi HF', subtitle: 'Kategori 5 - Pemantauan komunikasi maritim, penerbangan, & darat HF', category: 'Kegiatan Monitoring', url: 'monitoring_hf.php', icon: 'fa-water', color: '#06B6D4', tags: 'hfr hf high frequency maritim penerbangan nelayan' },
        { title: '6. Pengawasan Perangkat Standardisasi (SMART)', subtitle: 'Kategori 6 - Pemeriksaan label sertifikasi SDPPI pada gerai/distributor', category: 'Kegiatan Monitoring', url: 'monitoring_alat.php', icon: 'fa-box-archive', color: '#8B5CF6', tags: 'apt alat perangkat pos telekomunikasi smart sertifikasi label gerai' },
        { title: '7. Penertiban Spektrum Frekuensi Radio', subtitle: 'Kategori 7 - Operasi penertiban stasiun radio ilegal tanpa ISR', category: 'Kegiatan Monitoring', url: 'monitoring_penertiban_frekuensi.php', icon: 'fa-gavel', color: '#EF4444', tags: 'psf penertiban razia operasi ilegal isr sanksi' },
        { title: '8. Penertiban Alat Telekomunikasi', subtitle: 'Kategori 8 - Penindakan perangkat telekomunikasi tanpa sertifikat SDPPI', category: 'Kegiatan Monitoring', url: 'monitoring_penertiban_alat.php', icon: 'fa-shield-halved', color: '#DC2626', tags: 'pat tertib alat penertiban perangkat sita tanpa izin' },
        { title: '9. Monitoring Penugasan Khusus & Lainnya', subtitle: 'Kategori 9 - Pengamanan frekuensi VVIP, event nasional & internasional', category: 'Kegiatan Monitoring', url: 'monitoring_penugasan_lainnya.php', icon: 'fa-clipboard-list', color: '#64748B', tags: 'tgs penugasan khusus vvip ktt event ikn pengamanan' },
        { title: '10. Penanganan Gangguan Frekuensi (Interferensi)', subtitle: 'Kategori 10 - Penyelidikan aduan gangguan frekuensi penerbangan & seluler', category: 'Kegiatan Monitoring', url: 'monitoring_penanganan_gangguan.php', icon: 'fa-triangle-exclamation', color: '#D97706', tags: 'ggn gangguan interferensi aduan komplain bandara penerbangan' },
        { title: '11. Pengukuran Kualitas Layanan Seluler (QoS)', subtitle: 'Kategori 11 - Drive test & pengukuran coverage 4G/5G operator seluler', category: 'Kegiatan Monitoring', url: 'monitoring_kualitas_layanan.php', icon: 'fa-signal', color: '#059669', tags: 'qos kualitas layanan drive test throughput sinyal seluler telkomsel indosat xl smartfren' },

        // 8 Sasaran Kinerja (PK)
        { title: 'PK.1 - Pemantauan Spektrum Frekuensi Radio', subtitle: 'Capaian indikator PK 1 (Target RKT & Formula)', category: 'Sasaran Kinerja (PK)', url: 'pk_view.php?code=PK.1', icon: 'fa-bullseye', color: '#0070E0', tags: 'pk1 pk.1 indikator 1 perjanjian kinerja spektrum' },
        { title: 'PK.2 - Pemeriksaan Stasiun Radio', subtitle: 'Capaian indikator PK 2 (Target RKT & Formula)', category: 'Sasaran Kinerja (PK)', url: 'pk_view.php?code=PK.2', icon: 'fa-bullseye', color: '#0284C7', tags: 'pk2 pk.2 indikator 2 perjanjian kinerja stasiun radio' },
        { title: 'PK.3 - Penanganan Gangguan Frekuensi Radio', subtitle: 'Capaian indikator PK 3 (Target RKT & Formula)', category: 'Sasaran Kinerja (PK)', url: 'pk_view.php?code=PK.3', icon: 'fa-bullseye', color: '#10B981', tags: 'pk3 pk.3 indikator 3 penanganan gangguan sla' },
        { title: 'PK.4 - Pengawasan Perangkat Telekomunikasi (APT)', subtitle: 'Capaian indikator PK 4 (Target RKT & Formula)', category: 'Sasaran Kinerja (PK)', url: 'pk_view.php?code=PK.4', icon: 'fa-bullseye', color: '#F59E0B', tags: 'pk4 pk.4 indikator 4 perangkat apt sertifikasi' },
        { title: 'PK.5 - Kepatuhan Standar Teknis Perangkat', subtitle: 'Capaian indikator PK 5 (Target RKT & Formula)', category: 'Sasaran Kinerja (PK)', url: 'pk_view.php?code=PK.5', icon: 'fa-bullseye', color: '#06B6D4', tags: 'pk5 pk.5 indikator 5 kepatuhan standar teknis' },
        { title: 'PK.6 - Ketersediaan Sistem Monitoring (SMFR)', subtitle: 'Capaian indikator PK 6 (Target RKT & Formula)', category: 'Sasaran Kinerja (PK)', url: 'pk_view.php?code=PK.6', icon: 'fa-bullseye', color: '#8B5CF6', tags: 'pk6 pk.6 indikator 6 ketersediaan uptime smfr sensor' },
        { title: 'PK.7 - Kepatuhan Pembayaran Sanksi Denda', subtitle: 'Capaian indikator PK 7 (Target RKT & Formula)', category: 'Sasaran Kinerja (PK)', url: 'pk_view.php?code=PK.7', icon: 'fa-bullseye', color: '#EF4444', tags: 'pk7 pk.7 indikator 7 sanksi denda pnbp piutang' },
        { title: 'PK.8 - Pengukuran QoS Seluler', subtitle: 'Capaian indikator PK 8 (Target RKT & Formula)', category: 'Sasaran Kinerja (PK)', url: 'pk_view.php?code=PK.8', icon: 'fa-bullseye', color: '#059669', tags: 'pk8 pk.8 indikator 8 qos seluler kepatuhan operator' }
    ];

    let selectedIndex = -1;
    let visibleItems = [];

    function renderDropdown(items, query = '') {
        visibleItems = items;
        selectedIndex = -1;
        if (!searchResultsList) return;

        if (items.length === 0) {
            searchResultsList.innerHTML = `
                <div class="text-center py-4 px-3 text-muted">
                    <i class="fa-solid fa-magnifying-glass fa-2x mb-2 opacity-25"></i>
                    <p class="fs-12 mb-0">Tidak ada hasil yang cocok dengan "<strong>${escapeHtml(query)}</strong>"</p>
                    <small class="fs-11 text-muted d-block mt-1">Coba kata kunci lain seperti <em>frekuensi, spt, verifikasi, radio</em></small>
                </div>
            `;
            if (searchCatLabel) searchCatLabel.textContent = 'Hasil Pencarian';
            return;
        }

        if (searchCatLabel) {
            searchCatLabel.textContent = query.trim() ? `Hasil Pencarian (${items.length})` : 'Akses Cepat & Navigasi';
        }

        let html = '';
        let currentCategory = '';

        items.forEach((item, idx) => {
            if (item.category !== currentCategory) {
                currentCategory = item.category;
                html += `<div class="search-section-divider">${currentCategory}</div>`;
            }

            const iconBg = item.color ? `${item.color}15` : 'rgba(0,112,224,0.1)';
            const iconColor = item.color || '#0070E0';

            html += `
                <a href="${item.url}" class="search-item-link" data-index="${idx}">
                    <div class="search-item-icon" style="background: ${iconBg}; color: ${iconColor};">
                        <i class="fa-solid ${item.icon}"></i>
                    </div>
                    <div class="overflow-hidden flex-grow-1">
                        <div class="search-item-title text-truncate">${item.title}</div>
                        <div class="search-item-subtitle text-truncate">${item.subtitle}</div>
                    </div>
                    <i class="fa-solid fa-arrow-right fs-10 text-muted opacity-50 ms-2"></i>
                </a>
            `;
        });

        searchResultsList.innerHTML = html;

        // Attach click handlers
        searchResultsList.querySelectorAll('.search-item-link').forEach(link => {
            link.addEventListener('mouseenter', function() {
                const idx = parseInt(this.getAttribute('data-index'), 10);
                highlightItem(idx);
            });
        });
    }

    function highlightItem(index) {
        selectedIndex = index;
        const links = searchResultsList.querySelectorAll('.search-item-link');
        links.forEach((l, i) => {
            if (i === index) {
                l.classList.add('is-selected');
                l.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
            } else {
                l.classList.remove('is-selected');
            }
        });
    }

    function filterItems(query) {
        const q = query.trim().toLowerCase();
        if (!q) {
            // Default view: show top items
            return searchCatalog.slice(0, 8);
        }
        return searchCatalog.filter(item => {
            return item.title.toLowerCase().includes(q) ||
                   item.subtitle.toLowerCase().includes(q) ||
                   item.category.toLowerCase().includes(q) ||
                   (item.tags && item.tags.toLowerCase().includes(q));
        });
    }

    function openDropdown() {
        const filtered = filterItems(searchInput.value);
        renderDropdown(filtered, searchInput.value);
        searchDropdown.classList.remove('d-none');
    }

    function closeDropdown() {
        searchDropdown.classList.add('d-none');
        selectedIndex = -1;
    }

    function escapeHtml(text) {
        const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return text.replace(/[&<>"']/g, m => map[m]);
    }

    // Input events
    searchInput.addEventListener('focus', function() {
        openDropdown();
    });

    searchInput.addEventListener('input', function() {
        const val = this.value;
        if (searchClearBtn) {
            if (val.length > 0) searchClearBtn.classList.remove('d-none');
            else searchClearBtn.classList.add('d-none');
        }
        const filtered = filterItems(val);
        renderDropdown(filtered, val);
    });

    if (searchClearBtn) {
        searchClearBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            searchInput.value = '';
            searchClearBtn.classList.add('d-none');
            searchInput.focus();
            openDropdown();
        });
    }

    // Keyboard navigation
    searchInput.addEventListener('keydown', function(e) {
        if (searchDropdown.classList.contains('d-none')) {
            if (e.key === 'ArrowDown' || e.key === 'Enter') {
                openDropdown();
                return;
            }
        }

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            if (visibleItems.length === 0) return;
            let nextIndex = selectedIndex + 1;
            if (nextIndex >= visibleItems.length) nextIndex = 0;
            highlightItem(nextIndex);
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            if (visibleItems.length === 0) return;
            let prevIndex = selectedIndex - 1;
            if (prevIndex < 0) prevIndex = visibleItems.length - 1;
            highlightItem(prevIndex);
        } else if (e.key === 'Enter') {
            e.preventDefault();
            if (selectedIndex >= 0 && selectedIndex < visibleItems.length) {
                window.location.href = visibleItems[selectedIndex].url;
            } else if (visibleItems.length > 0) {
                window.location.href = visibleItems[0].url;
            }
        } else if (e.key === 'Escape') {
            closeDropdown();
            searchInput.blur();
        }
    });

    // Close on click outside
    document.addEventListener('click', function(e) {
        if (!searchWrapper.contains(e.target)) {
            closeDropdown();
        }
    });
});
</script>
