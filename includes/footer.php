<?php
// includes/footer.php
?>
        <!-- Footer start -->
        <div class="footer footer-outer">
            <div class="copyright">
                <p>Copyright © 2026 <strong>Balai Monitor Spektrum Frekuensi Radio dan Infrastruktur Digital Kelas I Samarinda</strong>. All rights reserved.</p>
            </div>
        </div>
        <!-- Footer end -->
    </div>
    <!-- Main wrapper end -->

    <!-- ============================================================ -->
    <!-- POPUP MODAL: PEMBARUAN APLIKASI (CHANGELOG / WHAT'S NEW)     -->
    <!-- ============================================================ -->
    <div class="modal fade mr-theme-modal" id="modalAppUpdates" tabindex="-1" aria-labelledby="modalAppUpdatesTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header border-bottom px-4 py-3">
                    <div class="d-flex align-items-center gap-2.5">
                        <div class="mr-changelog-ico bg-primary-subtle text-primary">
                            <i class="fa-solid fa-rocket"></i>
                        </div>
                        <div>
                            <h5 class="modal-title fw-bold mb-0 fs-15" id="modalAppUpdatesTitle">Pembaruan Aplikasi</h5>
                            <div class="fs-11 text-muted">MonReport Balmon Kelas I Samarinda &bull; <span class="badge bg-primary-subtle text-primary rounded-pill fs-10 fw-bold">v2.6 · Des 2026</span></div>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-4 d-flex flex-column gap-2.5">
                    <div class="mr-changelog-item">
                        <div class="mr-changelog-ico bg-info-subtle text-info">
                            <i class="fa-solid fa-calendar-check"></i>
                        </div>
                        <div>
                            <div class="fw-bold fs-12.5">Filter Pilih Bulan &amp; Auto-Rekap PK SFR</div>
                            <div class="fs-11.5 text-muted">5 kartu capaian PK Monitoring SFR kini tersinkron langsung dengan rekap bulanan (Jan&ndash;Nov 2026), perpindahan bulan instan tanpa reload halaman, serta rekap otomatis setiap awal bulan saat unggah berkas ROL.</div>
                        </div>
                    </div>
                    <div class="mr-changelog-item">
                        <div class="mr-changelog-ico bg-success-subtle text-success">
                            <i class="fa-solid fa-map-location-dot"></i>
                        </div>
                        <div>
                            <div class="fw-bold fs-12.5">Peta GIS SIMS &amp; Switcher Satelit Gaya Google Maps</div>
                            <div class="fs-11.5 text-muted">Tampilan toolbar Peta Sebaran Monitoring SFR UPT lebih ringkas, kontrol Satelit/Peta kini berupa thumbnail di pojok kiri bawah peta, serta peta GIS difokuskan ke Database SIMS dan Monitoring 15 Pita.</div>
                        </div>
                    </div>
                    <div class="mr-changelog-item">
                        <div class="mr-changelog-ico bg-warning-subtle text-warning">
                            <i class="fa-solid fa-palette"></i>
                        </div>
                        <div>
                            <div class="fw-bold fs-12.5">Multi-Tema Tampilan Aplikasi (8 Pilihan Tema)</div>
                            <div class="fs-11.5 text-muted">Kini tersedia 4 tema terang (Nordic Blue, Emerald Fresh, Warm Paper, Royal Violet) dan 4 tema gelap (Obsidian Dark, Midnight Ocean, Forest Night, Rose Graphite) melalui popup pemilih tema.</div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top px-4 py-2.5 d-flex justify-content-between align-items-center">
                    <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold" onclick="window.location.reload(true)">
                        <i class="fa-solid fa-arrows-rotate me-1"></i> Muat Ulang Aplikasi
                    </button>
                    <button type="button" class="btn btn-sm btn-primary rounded-pill px-4 fw-semibold" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <!-- ============================================================ -->
    <!-- POPUP MODAL: PILIH TEMA TAMPILAN (8 PRESET TERANG & GELAP)   -->
    <!-- ============================================================ -->
    <div class="modal fade mr-theme-modal" id="modalThemePicker" tabindex="-1" aria-labelledby="modalThemePickerTitle" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header border-bottom px-4 py-3">
                    <div class="d-flex align-items-center gap-2.5">
                        <div class="mr-changelog-ico bg-primary-subtle text-primary">
                            <i class="fa-solid fa-palette"></i>
                        </div>
                        <div>
                            <h5 class="modal-title fw-bold mb-0 fs-15" id="modalThemePickerTitle">Pilih Tema Tampilan</h5>
                            <div class="fs-11 text-muted">Pilih nuansa warna yang paling nyaman untuk bekerja — perubahan diterapkan langsung</div>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="fs-11 fw-bold text-uppercase text-muted mb-2 d-flex align-items-center gap-1.5">
                        <i class="fa-solid fa-sun text-warning"></i> Tema Terang (Light)
                    </div>
                    <div class="mr-theme-grid mb-4">
                        <button type="button" class="mr-theme-option" data-preset="nordic-light" onclick="setThemePreset('nordic-light')">
                            <span class="mr-theme-check"><i class="fa-solid fa-check"></i></span>
                            <div class="mr-theme-swatch" style="background:#F4F6FA;">
                                <div class="mr-theme-swatch-rail" style="background:#FFFFFF; border:1px solid #E2E8F0;"></div>
                                <div class="mr-theme-swatch-main">
                                    <div class="mr-theme-swatch-bar" style="background:#FFFFFF;"><span class="mr-theme-swatch-dot" style="background:#0070E0;"></span></div>
                                    <div class="mr-theme-swatch-cards">
                                        <div class="mr-theme-swatch-card" style="background:#FFFFFF; border:1px solid #E2E8F0;"></div>
                                        <div class="mr-theme-swatch-card" style="background:#DBEAFE;"></div>
                                    </div>
                                </div>
                            </div>
                            <div>
                                <div class="mr-theme-name">Nordic Blue</div>
                                <div class="mr-theme-sub">Bersih &amp; Resmi</div>
                            </div>
                        </button>

                        <button type="button" class="mr-theme-option" data-preset="emerald-breeze" onclick="setThemePreset('emerald-breeze')">
                            <span class="mr-theme-check"><i class="fa-solid fa-check"></i></span>
                            <div class="mr-theme-swatch" style="background:#F1F7F4;">
                                <div class="mr-theme-swatch-rail" style="background:#FFFFFF; border:1px solid #D1FAE5;"></div>
                                <div class="mr-theme-swatch-main">
                                    <div class="mr-theme-swatch-bar" style="background:#FFFFFF;"><span class="mr-theme-swatch-dot" style="background:#059669;"></span></div>
                                    <div class="mr-theme-swatch-cards">
                                        <div class="mr-theme-swatch-card" style="background:#FFFFFF; border:1px solid #D1FAE5;"></div>
                                        <div class="mr-theme-swatch-card" style="background:#D1FAE5;"></div>
                                    </div>
                                </div>
                            </div>
                            <div>
                                <div class="mr-theme-name">Emerald Fresh</div>
                                <div class="mr-theme-sub">Segar &amp; Sejuk</div>
                            </div>
                        </button>

                        <button type="button" class="mr-theme-option" data-preset="warm-sand" onclick="setThemePreset('warm-sand')">
                            <span class="mr-theme-check"><i class="fa-solid fa-check"></i></span>
                            <div class="mr-theme-swatch" style="background:#F7F3EC;">
                                <div class="mr-theme-swatch-rail" style="background:#FFFDF9; border:1px solid #E9DEC9;"></div>
                                <div class="mr-theme-swatch-main">
                                    <div class="mr-theme-swatch-bar" style="background:#FFFDF9;"><span class="mr-theme-swatch-dot" style="background:#D97706;"></span></div>
                                    <div class="mr-theme-swatch-cards">
                                        <div class="mr-theme-swatch-card" style="background:#FFFDF9; border:1px solid #E9DEC9;"></div>
                                        <div class="mr-theme-swatch-card" style="background:#FEF3C7;"></div>
                                    </div>
                                </div>
                            </div>
                            <div>
                                <div class="mr-theme-name">Warm Paper</div>
                                <div class="mr-theme-sub">Nyaman di Mata</div>
                            </div>
                        </button>

                        <button type="button" class="mr-theme-option" data-preset="lavender-mist" onclick="setThemePreset('lavender-mist')">
                            <span class="mr-theme-check"><i class="fa-solid fa-check"></i></span>
                            <div class="mr-theme-swatch" style="background:#F4F2FC;">
                                <div class="mr-theme-swatch-rail" style="background:#FFFFFF; border:1px solid #E2DDF5;"></div>
                                <div class="mr-theme-swatch-main">
                                    <div class="mr-theme-swatch-bar" style="background:#FFFFFF;"><span class="mr-theme-swatch-dot" style="background:#6366F1;"></span></div>
                                    <div class="mr-theme-swatch-cards">
                                        <div class="mr-theme-swatch-card" style="background:#FFFFFF; border:1px solid #E2DDF5;"></div>
                                        <div class="mr-theme-swatch-card" style="background:#E0E7FF;"></div>
                                    </div>
                                </div>
                            </div>
                            <div>
                                <div class="mr-theme-name">Royal Violet</div>
                                <div class="mr-theme-sub">Modern &amp; Elegan</div>
                            </div>
                        </button>
                    </div>

                    <div class="fs-11 fw-bold text-uppercase text-muted mb-2 mt-3 d-flex align-items-center gap-1.5">
                        <i class="fa-solid fa-circle-half-stroke text-primary"></i> Perpaduan Gelap &amp; Terang (Hybrid)
                    </div>
                    <div class="mr-theme-grid mb-3">
                        <button type="button" class="mr-theme-option" data-preset="slate-hybrid" onclick="setThemePreset('slate-hybrid')">
                            <span class="mr-theme-check"><i class="fa-solid fa-check"></i></span>
                            <div class="mr-theme-swatch" style="background:#F1F5F9;">
                                <div class="mr-theme-swatch-rail" style="background:#18223A; border:1px solid #334155;"></div>
                                <div class="mr-theme-swatch-main">
                                    <div class="mr-theme-swatch-bar" style="background:#18223A;"><span class="mr-theme-swatch-dot" style="background:#38BDF8;"></span></div>
                                    <div class="mr-theme-swatch-cards">
                                        <div class="mr-theme-swatch-card" style="background:#FFFFFF; border:1px solid #CBD5E1;"></div>
                                        <div class="mr-theme-swatch-card" style="background:#DBEAFE;"></div>
                                    </div>
                                </div>
                            </div>
                            <div>
                                <div class="mr-theme-name">Slate Hybrid</div>
                                <div class="mr-theme-sub">Navigasi Gelap + Isi Terang</div>
                            </div>
                        </button>

                        <button type="button" class="mr-theme-option" data-preset="soft-dusk" onclick="setThemePreset('soft-dusk')">
                            <span class="mr-theme-check"><i class="fa-solid fa-check"></i></span>
                            <div class="mr-theme-swatch" style="background:#1E293B;">
                                <div class="mr-theme-swatch-rail" style="background:#172033; border:1px solid #334155;"></div>
                                <div class="mr-theme-swatch-main">
                                    <div class="mr-theme-swatch-bar" style="background:#273549;"><span class="mr-theme-swatch-dot" style="background:#818CF8;"></span></div>
                                    <div class="mr-theme-swatch-cards">
                                        <div class="mr-theme-swatch-card" style="background:#273549; border:1px solid #475569;"></div>
                                        <div class="mr-theme-swatch-card" style="background:#4338CA;"></div>
                                    </div>
                                </div>
                            </div>
                            <div>
                                <div class="mr-theme-name">Soft Dusk</div>
                                <div class="mr-theme-sub">Gelap Lembut (Tidak Pekat)</div>
                            </div>
                        </button>
                    </div>

                    <div class="fs-11 fw-bold text-uppercase text-muted mb-2 d-flex align-items-center gap-1.5">
                        <i class="fa-solid fa-moon text-info"></i> Tema Gelap (Dark)
                    </div>
                    <div class="mr-theme-grid">
                        <button type="button" class="mr-theme-option" data-preset="obsidian-dark" onclick="setThemePreset('obsidian-dark')">
                            <span class="mr-theme-check"><i class="fa-solid fa-check"></i></span>
                            <div class="mr-theme-swatch" style="background:#090A0F;">
                                <div class="mr-theme-swatch-rail" style="background:#13151B; border:1px solid #262A36;"></div>
                                <div class="mr-theme-swatch-main">
                                    <div class="mr-theme-swatch-bar" style="background:#13151B;"><span class="mr-theme-swatch-dot" style="background:#3B82F6;"></span></div>
                                    <div class="mr-theme-swatch-cards">
                                        <div class="mr-theme-swatch-card" style="background:#13151B; border:1px solid #262A36;"></div>
                                        <div class="mr-theme-swatch-card" style="background:#1E3A8A;"></div>
                                    </div>
                                </div>
                            </div>
                            <div>
                                <div class="mr-theme-name">Obsidian Dark</div>
                                <div class="mr-theme-sub">Gelap Studio</div>
                            </div>
                        </button>

                        <button type="button" class="mr-theme-option" data-preset="midnight-ocean" onclick="setThemePreset('midnight-ocean')">
                            <span class="mr-theme-check"><i class="fa-solid fa-check"></i></span>
                            <div class="mr-theme-swatch" style="background:#081121;">
                                <div class="mr-theme-swatch-rail" style="background:#0F1C33; border:1px solid #1E3A5F;"></div>
                                <div class="mr-theme-swatch-main">
                                    <div class="mr-theme-swatch-bar" style="background:#0F1C33;"><span class="mr-theme-swatch-dot" style="background:#0EA5E9;"></span></div>
                                    <div class="mr-theme-swatch-cards">
                                        <div class="mr-theme-swatch-card" style="background:#0F1C33; border:1px solid #1E3A5F;"></div>
                                        <div class="mr-theme-swatch-card" style="background:#0C4A6E;"></div>
                                    </div>
                                </div>
                            </div>
                            <div>
                                <div class="mr-theme-name">Midnight Ocean</div>
                                <div class="mr-theme-sub">Biru Laut Malam</div>
                            </div>
                        </button>

                        <button type="button" class="mr-theme-option" data-preset="forest-night" onclick="setThemePreset('forest-night')">
                            <span class="mr-theme-check"><i class="fa-solid fa-check"></i></span>
                            <div class="mr-theme-swatch" style="background:#081310;">
                                <div class="mr-theme-swatch-rail" style="background:#0F201B; border:1px solid #1D3E34;"></div>
                                <div class="mr-theme-swatch-main">
                                    <div class="mr-theme-swatch-bar" style="background:#0F201B;"><span class="mr-theme-swatch-dot" style="background:#10B981;"></span></div>
                                    <div class="mr-theme-swatch-cards">
                                        <div class="mr-theme-swatch-card" style="background:#0F201B; border:1px solid #1D3E34;"></div>
                                        <div class="mr-theme-swatch-card" style="background:#064E3B;"></div>
                                    </div>
                                </div>
                            </div>
                            <div>
                                <div class="mr-theme-name">Forest Night</div>
                                <div class="mr-theme-sub">Hijau Zamrud Gelap</div>
                            </div>
                        </button>

                        <button type="button" class="mr-theme-option" data-preset="rose-graphite" onclick="setThemePreset('rose-graphite')">
                            <span class="mr-theme-check"><i class="fa-solid fa-check"></i></span>
                            <div class="mr-theme-swatch" style="background:#110E16;">
                                <div class="mr-theme-swatch-rail" style="background:#1B1624; border:1px solid #352947;"></div>
                                <div class="mr-theme-swatch-main">
                                    <div class="mr-theme-swatch-bar" style="background:#1B1624;"><span class="mr-theme-swatch-dot" style="background:#A855F7;"></span></div>
                                    <div class="mr-theme-swatch-cards">
                                        <div class="mr-theme-swatch-card" style="background:#1B1624; border:1px solid #352947;"></div>
                                        <div class="mr-theme-swatch-card" style="background:#581C87;"></div>
                                    </div>
                                </div>
                            </div>
                            <div>
                                <div class="mr-theme-name">Rose Graphite</div>
                                <div class="mr-theme-sub">Ungu Grafit Gelap</div>
                            </div>
                        </button>
                    </div>
                </div>
                <div class="modal-footer border-top px-4 py-2.5 d-flex justify-content-between align-items-center">
                    <span class="fs-11 text-muted" id="mrActiveThemeStatus">Tema aktif: <strong>Nordic Blue</strong></span>
                    <button type="button" class="btn btn-sm btn-primary rounded-pill px-4 fw-semibold" data-bs-dismiss="modal">Selesai</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Core Scripts from Akademi Template -->
    <script>var asset_url = 'assets/';</script>
    <script src="assets/vendor/global/global.min.js"></script>
    <script src="assets/vendor/bootstrap-select/dist/js/bootstrap-select.min.js"></script>
    <script src="assets/vendor/datatables/js/jquery.dataTables.min.js"></script>
    <script src="assets/vendor/apexchart/apexchart.js"></script>
    <script src="assets/vendor/bootstrap-datetimepicker/js/moment.js"></script>
    <script src="assets/vendor/datepicker/js/bootstrap-datepicker.min.js"></script>
    <script src="assets/js/custom.js?v=<?= filemtime(__DIR__ . '/../assets/js/custom.js') ?>"></script>
    <script src="assets/js/dlabnav-init.js?v=<?= filemtime(__DIR__ . '/../assets/js/dlabnav-init.js') ?>"></script>

    <!-- Global Application Scripts for Balmon Samarinda -->
    <script>
    // Multi-theme engine with 8 curated presets + backend/localStorage persistence
    const MR_THEME_PRESETS = {
        'nordic-light':   { base: 'light', label: 'Nordic Blue' },
        'emerald-breeze': { base: 'light', label: 'Emerald Fresh' },
        'warm-sand':      { base: 'light', label: 'Warm Paper' },
        'lavender-mist':  { base: 'light', label: 'Royal Violet' },
        'slate-hybrid':   { base: 'light', label: 'Slate Hybrid' },
        'soft-dusk':      { base: 'dark',  label: 'Soft Dusk' },
        'obsidian-dark':  { base: 'dark',  label: 'Obsidian Dark' },
        'midnight-ocean': { base: 'dark',  label: 'Midnight Ocean' },
        'forest-night':   { base: 'dark',  label: 'Forest Night' },
        'rose-graphite':  { base: 'dark',  label: 'Rose Graphite' }
    };

    window.syncThemePickerUi = function(presetId) {
        const meta = MR_THEME_PRESETS[presetId] || MR_THEME_PRESETS['nordic-light'];
        document.querySelectorAll('#modalThemePicker .mr-theme-option').forEach(btn => {
            btn.classList.toggle('is-active', btn.getAttribute('data-preset') === presetId);
        });
        const statusEl = document.getElementById('mrActiveThemeStatus');
        if (statusEl) {
            statusEl.innerHTML = 'Tema aktif: <strong>' + meta.label + '</strong>';
        }
    };

    window.setThemePreset = function(presetId, skipApi = false) {
        const meta = MR_THEME_PRESETS[presetId];
        if (!meta) return;
        const theme = meta.base;

        const body = document.querySelector('body');
        if (body) {
            body.setAttribute('data-theme-preset', presetId);
            body.setAttribute('data-theme-version', theme);
        }
        document.documentElement.setAttribute('data-theme-preset', presetId);
        document.documentElement.setAttribute('data-theme-version', theme);
        if (typeof jQuery !== 'undefined') {
            jQuery('body').attr('data-theme-preset', presetId).attr('data-theme-version', theme);
            jQuery('html').attr('data-theme-preset', presetId).attr('data-theme-version', theme);
        }

        try { localStorage.setItem('monreport_theme_preset', presetId); } catch (e) {}
        document.cookie = "version=" + theme + "; path=/; max-age=" + (365*24*60*60);
        document.cookie = "mr_theme_preset=" + presetId + "; path=/; max-age=" + (365*24*60*60);

        if (typeof dlabSettingsOptions !== 'undefined') {
            dlabSettingsOptions.version = theme;
        }

        document.querySelectorAll('.dz-theme-mode').forEach(btn => {
            btn.classList.toggle('active', theme === 'dark');
        });
        window.syncThemePickerUi(presetId);

        // Sync radio buttons on profile page if present
        const radioLight = document.getElementById('themeLight');
        const radioDark = document.getElementById('themeDark');
        if (radioLight && radioDark) {
            radioLight.checked = (theme === 'light');
            radioDark.checked = (theme === 'dark');
            const optLight = document.getElementById('themeCardLight');
            const optDark = document.getElementById('themeCardDark');
            if (optLight && optDark) {
                optDark.classList.toggle('active-theme-card', theme === 'dark');
                optLight.classList.toggle('active-theme-card', theme !== 'dark');
            }
        }
        const themeDisplay = document.getElementById('profileThemeTextDisplay');
        if (themeDisplay) {
            themeDisplay.textContent = meta.label;
        }

        if (typeof jQuery !== 'undefined') {
            jQuery('#theme_version').val(theme);
            if (jQuery.fn.selectpicker) {
                jQuery('.default-select').selectpicker('refresh');
            }
        }

        if (!skipApi) {
            fetch('api/toggle_theme.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({ theme: theme, preset: presetId })
            }).catch(err => console.log('Theme sync error:', err));
        }
    };

    let isThemeSwitching = false;
    window.setThemeMode = function(theme, skipApi = false) {
        if (!theme || (theme !== 'light' && theme !== 'dark')) return;
        const presetId = (theme === 'dark') ? 'obsidian-dark' : 'nordic-light';
        window.setThemePreset(presetId, skipApi);
    };

    window.toggleTheme = function() {
        if (isThemeSwitching) return;
        isThemeSwitching = true;
        setTimeout(function() { isThemeSwitching = false; }, 300);
        const body = document.querySelector('body');
        const currentTheme = body ? (body.getAttribute('data-theme-version') || 'light') : 'light';
        window.setThemeMode((currentTheme === 'dark') ? 'light' : 'dark');
    };

    document.addEventListener('DOMContentLoaded', function() {
        const curPreset = document.body.getAttribute('data-theme-preset') || 'nordic-light';
        window.syncThemePickerUi(curPreset);

        // App Updates dot indicator (cleared once user views v2.6 changelog)
        const updDot = document.getElementById('mrAppUpdateDot');
        const updModal = document.getElementById('modalAppUpdates');
        try {
            if (updDot && localStorage.getItem('monreport_seen_ver') === 'v2.6') {
                updDot.classList.add('d-none');
            }
        } catch (e) {}
        if (updModal) {
            updModal.addEventListener('shown.bs.modal', function() {
                try { localStorage.setItem('monreport_seen_ver', 'v2.6'); } catch (e) {}
                if (updDot) updDot.classList.add('d-none');
            });
        }
    });

    document.addEventListener('DOMContentLoaded', function() {

        // Initialize DataTable if present
        if (typeof jQuery !== 'undefined' && jQuery.fn.DataTable && jQuery('.data-table-balmon').length > 0) {
            jQuery('.data-table-balmon').DataTable({
                language: {
                    search: "Cari Data:",
                    lengthMenu: "Tampilkan _MENU_ baris",
                    info: "Menampilkan _START_ s/d _END_ dari _TOTAL_ data",
                    paginate: {
                        next: '<i class="fa fa-angle-right"></i>',
                        previous: '<i class="fa fa-angle-left"></i>'
                    }
                }
            });
        }

        // Offcanvas Chat Lifecycle & Polling
        const offcanvasChatEl = document.getElementById('offcanvasChat');
        let quickChatPollTimer = null;

        if (offcanvasChatEl) {
            offcanvasChatEl.addEventListener('shown.bs.offcanvas', function() {
                loadQuickTeamChat();
                refreshOffcanvasOfficers();
                if (!quickChatPollTimer) {
                    quickChatPollTimer = setInterval(loadQuickTeamChat, 4000);
                }
            });

            offcanvasChatEl.addEventListener('hidden.bs.offcanvas', function() {
                if (quickChatPollTimer) {
                    clearInterval(quickChatPollTimer);
                    quickChatPollTimer = null;
                }
            });
        }

        // Tab switch auto-scroll
        const teamTabBtn = document.getElementById('tab-offcanvas-team-btn');
        if (teamTabBtn) {
            teamTabBtn.addEventListener('shown.bs.tab', function() {
                const chatBox = document.getElementById('quickTeamChatBody');
                if (chatBox) chatBox.scrollTop = chatBox.scrollHeight;
            });
        }

        // Quick team chat lazy-loads when #offcanvasChat is opened (avoids extra request on every page load)
    });

    // Global functions to open offcanvas with specific tab
    window.openOffcanvasOfficers = function() {
        const tabBtn = document.getElementById('tab-offcanvas-officers-btn');
        if (tabBtn) {
            if (typeof bootstrap !== 'undefined' && bootstrap.Tab) {
                bootstrap.Tab.getOrCreateInstance(tabBtn).show();
            } else if (typeof jQuery !== 'undefined') {
                jQuery(tabBtn).tab('show');
            }
        }
        const offcanvasEl = document.getElementById('offcanvasChat');
        if (offcanvasEl) {
            if (typeof bootstrap !== 'undefined' && bootstrap.Offcanvas) {
                bootstrap.Offcanvas.getOrCreateInstance(offcanvasEl).show();
            } else if (typeof jQuery !== 'undefined') {
                jQuery(offcanvasEl).offcanvas('show');
            }
        }
    };

    window.openOffcanvasTeamChat = function() {
        const tabBtn = document.getElementById('tab-offcanvas-team-btn');
        if (tabBtn) {
            if (typeof bootstrap !== 'undefined' && bootstrap.Tab) {
                bootstrap.Tab.getOrCreateInstance(tabBtn).show();
            } else if (typeof jQuery !== 'undefined') {
                jQuery(tabBtn).tab('show');
            }
        }
        const offcanvasEl = document.getElementById('offcanvasChat');
        if (offcanvasEl) {
            if (typeof bootstrap !== 'undefined' && bootstrap.Offcanvas) {
                bootstrap.Offcanvas.getOrCreateInstance(offcanvasEl).show();
            } else if (typeof jQuery !== 'undefined') {
                jQuery(offcanvasEl).offcanvas('show');
            }
        }
    };

    // Heartbeat for online status (runs every 60s)
    setInterval(function() {
        fetch('api/heartbeat.php', {method: 'POST'}).catch(() => {});
    }, 60000);

    // Filter Pegawai Aktif in Offcanvas Sidebar
    function filterOffcanvasOfficers(query) {
        query = (query || '').toLowerCase().trim();
        const items = document.querySelectorAll('#offcanvasOfficersUl .officer-item');
        let visibleCount = 0;
        
        items.forEach(item => {
            const name = (item.getAttribute('data-name') || '').toLowerCase();
            const nip = (item.getAttribute('data-nip') || '').toLowerCase();
            if (!query || name.includes(query) || nip.includes(query)) {
                item.style.setProperty('display', 'flex', 'important');
                visibleCount++;
            } else {
                item.style.setProperty('display', 'none', 'important');
            }
        });

        let noResultEl = document.getElementById('offcanvasOfficerNoResult');
        if (!noResultEl) {
            noResultEl = document.createElement('li');
            noResultEl.id = 'offcanvasOfficerNoResult';
            noResultEl.className = 'text-center text-muted fs-12 py-3';
            noResultEl.innerHTML = '<i class="fa fa-circle-exclamation me-1"></i> Tidak ada pegawai yang cocok.';
            const ul = document.getElementById('offcanvasOfficersUl');
            if (ul) ul.appendChild(noResultEl);
        }
        noResultEl.style.display = (visibleCount === 0) ? 'block' : 'none';
    }

    // Refresh online status in offcanvas
    function refreshOffcanvasOfficers() {
        fetch('api/active_users.php')
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    const badge = document.getElementById('offcanvasOnlineCount');
                    if (badge) badge.textContent = data.online_count;
                }
            })
            .catch(() => {});
    }

    // Quick team chat loader
    function loadQuickTeamChat() {
        const chatBox = document.getElementById('quickTeamChatBody');
        if (!chatBox) return;

        fetch('api/diskusi_tim.php?room=team&limit=15')
            .then(res => res.json())
            .then(data => {
                if (data.success && data.messages) {
                    const wasScrolledToBottom = (chatBox.scrollHeight - chatBox.clientHeight) <= (chatBox.scrollTop + 50);
                    let html = '';
                    data.messages.forEach(msg => {
                        const isMe = msg.is_me;
                        html += `
                            <div class="d-flex justify-content-${isMe ? 'end' : 'start'} mb-3">
                                ${!isMe ? `<div class="img_cont_msg me-2"><img src="${msg.avatar || 'assets/images/avatar/1.jpg'}" class="rounded-circle user_img_msg" width="30" height="30" alt=""></div>` : ''}
                                <div class="${isMe ? 'msg_cotainer_send bg-primary text-white' : 'msg_cotainer bg-light'}" style="padding: 8px 12px; border-radius: 12px; max-width: 78%; word-break: break-word;">
                                    <div class="fw-bold fs-11 ${isMe ? 'text-white text-opacity-75' : 'text-primary'}">${escapeHtml(msg.sender_name)}</div>
                                    <div class="fs-12">${escapeHtml(msg.message)}</div>
                                    <span class="fs-10 text-muted d-block text-end mt-1">${escapeHtml(msg.time_formatted || '')}</span>
                                </div>
                            </div>
                        `;
                    });
                    chatBox.innerHTML = html || '<p class="text-center text-muted fs-12 my-3"><i class="fa fa-info-circle me-1"></i> Belum ada percakapan tim.</p>';
                    if (wasScrolledToBottom || !chatBox.dataset.loaded) {
                        chatBox.scrollTop = chatBox.scrollHeight;
                        chatBox.dataset.loaded = 'true';
                    }
                }
            })
            .catch(() => {});
    }

    function sendQuickTeamMessage(e) {
        e.preventDefault();
        const input = document.getElementById('quickTeamInput');
        const text = input.value.trim();
        if (!text) return;

        const btn = e.target.querySelector('button[type="submit"]');
        if (btn) btn.disabled = true;

        fetch('api/diskusi_tim.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({
                is_team: 1,
                message: text
            })
        })
        .then(res => res.json())
        .then(res => {
            if (btn) btn.disabled = false;
            if (res.success) {
                input.value = '';
                loadQuickTeamChat();
                const chatBox = document.getElementById('quickTeamChatBody');
                if (chatBox) {
                    setTimeout(() => { chatBox.scrollTop = chatBox.scrollHeight; }, 100);
                }
            } else {
                alert(res.message || 'Gagal mengirim pesan.');
            }
        })
        .catch(() => {
            if (btn) btn.disabled = false;
        });
    }

    function escapeHtml(str) {
        if (!str) return '';
        return str.replace(/[&<>"']/g, function(m) {
            return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'}[m];
        });
    }

    // Rail Pin / Visibility Bridge + Clean Native Select Guard
    window.syncSidebarToggleUi = function() {};
    window.toggleSidebarVisibility = function() {
        if (typeof window.mrToggleRailPin === 'function') window.mrToggleRailPin();
    };
    window.mrUnwrapNativeSelects = function() {
        if (typeof jQuery === 'undefined') return;
        jQuery('.bootstrap-select > select.no-bootstrap-select').each(function() {
            var $sel = jQuery(this);
            var $wrap = $sel.closest('.bootstrap-select');
            if ($wrap.length) {
                $wrap.children('button, .dropdown-menu').remove();
                $sel.unwrap();
            }
            $sel.removeClass('bs-select-hidden').css({display: 'block', visibility: 'visible', opacity: '1'});
        });
    };
    document.addEventListener('DOMContentLoaded', function() {
        setTimeout(window.mrUnwrapNativeSelects, 50);
        setTimeout(window.mrUnwrapNativeSelects, 400);
    });
    if (typeof jQuery !== 'undefined') {
        jQuery(window).on('load', function() {
            setTimeout(window.mrUnwrapNativeSelects, 60);
            setTimeout(window.mrUnwrapNativeSelects, 300);
        });
    }
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function() {
            navigator.serviceWorker.register('sw.js').catch(function() {});
        });
    }
    // Instant hover/touch prefetching for faster menu navigation
    (function() {
        var prefetched = new Set();
        var doPrefetch = function(e) {
            var a = e.target && e.target.closest ? e.target.closest('a[href]') : null;
            if (!a) return;
            var href = a.getAttribute('href') || '';
            if (!href || href.startsWith('#') || href.startsWith('javascript:') || href.includes('logout') || a.target === '_blank') return;
            try {
                var url = new URL(href, window.location.href);
                if (url.origin !== window.location.origin || prefetched.has(url.href) || url.href === window.location.href) return;
                prefetched.add(url.href);
                var link = document.createElement('link');
                link.rel = 'prefetch';
                link.href = url.href;
                document.head.appendChild(link);
            } catch (err) {}
        };
        document.addEventListener('mouseover', doPrefetch, { passive: true });
        document.addEventListener('touchstart', doPrefetch, { passive: true });
    })();
    // Mobile UX: lipat otomatis Matriks Kab/Kota & Progress Bar di tab Peta/Overview agar tidak scroll panjang
    document.addEventListener('DOMContentLoaded', function() {
        if (window.innerWidth > 767) return;
        var selectors = '.mws-pivot-table, .mwl-pivot-table, .mws-prog-item, .mwl-prog-item';
        document.querySelectorAll('.tab-pane .mws-card, .tab-pane .card').forEach(function(card) {
            if (card.querySelector('.mws-map-wrap, .mwl-map-wrap, #sfrGisMap, #fmGisMap')) return;
            if (!card.querySelector(selectors)) return;
            var head = card.querySelector('.mws-card-head, .card-header');
            if (!head || head.querySelector('.mr-mob-collapse-toggle')) return;
            var body = card.querySelector('.table-responsive, .card-body, .p-3');
            if (!body) return;
            body.classList.add('mr-mob-collapsed-body');
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'mr-mob-collapse-toggle';
            btn.innerHTML = '<span>Lihat</span><i class="fa-solid fa-chevron-down"></i>';
            btn.addEventListener('click', function() {
                var isHidden = body.classList.toggle('mr-mob-collapsed-body');
                btn.innerHTML = isHidden
                    ? '<span>Lihat</span><i class="fa-solid fa-chevron-down"></i>'
                    : '<span>Tutup</span><i class="fa-solid fa-chevron-up"></i>';
            });
            head.style.display = 'flex';
            head.style.alignItems = 'center';
            head.style.justifyContent = 'space-between';
            head.style.gap = '8px';
            head.appendChild(btn);
        });
    });
    </script>
</body>
</html>
