// assets/js/pages/monitoring-mwl.js
// Interactive GIS Map, Pivot Matrix, Paginated Target Table, Upload & Link Budget for Microwavelink

(function () {
    'use strict';

    const cfg = window.MWL_CONFIG || { year: 2026 };
    let summaryData = window.MWL_INITIAL_SUMMARY || null;

    // Map state
    let mwlMap = null;
    let mwlCanvasRenderer = null;
    let mwlMarkerLayer = null;
    let mwlBasemapLayers = {};
    let mwlActiveBasemap = 'street';
    let mwlMapBounds = null;
    let mwlMapFilter = {
        category: 'all',
        status: 'all',
        city: '',
        client: '',
        q: ''
    };

    // Pivot state
    let pivotCat = 'remote_site';
    let pivotMetric = 'checked'; // 'checked' | 'total' | 'pending'

    // Table state
    let tblState = {
        loaded: false,
        page: 1,
        per_page: 25,
        category: 'all',
        status: 'all',
        city: '',
        client: '',
        q: ''
    };

    function fmtNum(n) {
        return Number(n || 0).toLocaleString('id-ID');
    }

    function escHtml(str) {
        return String(str == null ? '' : str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function shortClient(name) {
        const u = String(name || '').toUpperCase();
        if (u.includes('INDOSAT') || u === 'IOH') return 'IOH';
        if (u.includes('SELULAR') || u.includes('TELKOMSEL')) return 'Telkomsel';
        if (u.includes('XLSMART') || u.includes('XL AXIATA')) return 'XLSmart';
        if (u.includes('TELEKOMUNIKASI INDONESIA') || u === 'TELKOM') return 'Telkom';
        return name || 'Lainnya';
    }

    function catBadgeHtml(cat) {
        if (cat === 'open_shelter') {
            return '<span class="mwl-cat-badge mwl-cat-os"><i class="fa-solid fa-house-signal"></i> Open Shelter</span>';
        }
        return '<span class="mwl-cat-badge mwl-cat-rs"><i class="fa-solid fa-tower-broadcast"></i> Remote Site</span>';
    }

    function statusBadgeHtml(st) {
        if (st === 'Sudah Diperiksa') {
            return '<span class="mwl-st-badge mwl-st-done"><i class="fa-solid fa-circle-check"></i> Sudah</span>';
        }
        return '<span class="mwl-st-badge mwl-st-pending"><i class="fa-regular fa-clock"></i> Belum</span>';
    }

    // =========================================================================
    // 1. GIS MAP (Canvas Leaflet + Google Maps-style 4-layer basemap dock)
    // =========================================================================
    function initBasemaps() {
        mwlBasemapLayers = {
            street: L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap'
            }),
            satellite: L.layerGroup([
                L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
                    maxZoom: 19,
                    attribution: '&copy; Esri Imagery'
                }),
                L.tileLayer('https://services.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}', {
                    maxZoom: 19,
                    opacity: 0.9
                })
            ]),
            terrain: L.tileLayer('https://{s}.tile.opentopomap.org/{z}/{x}/{y}.png', {
                maxZoom: 17,
                attribution: '&copy; OpenTopoMap'
            }),
            dark: L.tileLayer('https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png', {
                maxZoom: 19,
                attribution: '&copy; CARTO'
            })
        };
    }

    function setMwlBasemap(key) {
        if (!mwlMap || !mwlBasemapLayers[key]) return;
        Object.keys(mwlBasemapLayers).forEach(k => {
            if (mwlMap.hasLayer(mwlBasemapLayers[k])) {
                mwlMap.removeLayer(mwlBasemapLayers[k]);
            }
        });
        mwlBasemapLayers[key].addTo(mwlMap);
        mwlActiveBasemap = key;
        try { localStorage.setItem('mwlGisBasemap', key); } catch (e) {}

        // Update dock UI
        document.querySelectorAll('.mwl-gm-opt').forEach(btn => {
            btn.classList.toggle('is-active', btn.dataset.layer === key);
        });
        const thumb = document.getElementById('mwlGmThumb');
        const label = document.getElementById('mwlGmLabel');
        const meta = {
            street:    { label: 'Peta', cls: 'bm-street' },
            satellite: { label: 'Satelit', cls: 'bm-satellite' },
            terrain:   { label: 'Terrain', cls: 'bm-terrain' },
            dark:      { label: 'Gelap', cls: 'bm-dark' }
        };
        if (thumb && meta[key]) {
            thumb.className = 'mwl-gm-thumb ' + meta[key].cls;
        }
        if (label && meta[key]) {
            label.textContent = meta[key].label;
        }
    }

    function initMap() {
        const el = document.getElementById('mwlGisMap');
        if (!el || typeof L === 'undefined') return;

        mwlMap = L.map(el, {
            center: [0.35, 116.85],
            zoom: 7,
            zoomControl: true,
            preferCanvas: true
        });
        mwlCanvasRenderer = L.canvas({ padding: 0.5 });
        initBasemaps();

        let saved = null;
        try { saved = localStorage.getItem('mwlGisBasemap'); } catch (e) {}
        const isDark = document.body.getAttribute('data-theme-version') === 'dark';
        const initialBm = (saved && mwlBasemapLayers[saved]) ? saved : (isDark ? 'dark' : 'street');
        setMwlBasemap(initialBm);

        mwlMarkerLayer = L.layerGroup().addTo(mwlMap);

        // Basemap dock toggle
        const dock = document.getElementById('mwlGmDock');
        const toggleBtn = document.getElementById('mwlGmToggle');
        if (toggleBtn && dock) {
            toggleBtn.addEventListener('click', function (ev) {
                ev.stopPropagation();
                dock.classList.toggle('is-open');
            });
            document.addEventListener('click', function (ev) {
                if (!dock.contains(ev.target)) dock.classList.remove('is-open');
            });
        }
        document.querySelectorAll('.mwl-gm-opt').forEach(btn => {
            btn.addEventListener('click', function (ev) {
                ev.stopPropagation();
                setMwlBasemap(this.dataset.layer);
                if (dock) dock.classList.remove('is-open');
            });
        });

        loadMapPoints(true);
    }

    function buildQueryParams(obj) {
        const p = new URLSearchParams();
        p.set('year', String(cfg.year || 2026));
        Object.keys(obj).forEach(k => {
            if (obj[k] !== '' && obj[k] != null) p.set(k, String(obj[k]));
        });
        return p.toString();
    }

    async function loadMapPoints(autoFit) {
        if (!mwlMap || !mwlMarkerLayer) return;
        const statsEl = document.getElementById('mwlMapLiveStats');
        if (statsEl) statsEl.textContent = 'Memuat titik sebaran...';

        try {
            const qs = buildQueryParams({
                action: 'map',
                category: mwlMapFilter.category,
                status: mwlMapFilter.status,
                city: mwlMapFilter.city,
                client: mwlMapFilter.client,
                q: mwlMapFilter.q
            });
            const res = await fetch('api/mwl_data.php?' + qs, { credentials: 'same-origin' });
            const data = await res.json();
            if (!data.ok) throw new Error(data.error || 'Gagal memuat peta');

            mwlMarkerLayer.clearLayers();
            const bounds = [];

            (data.points || []).forEach(pt => {
                const lat = pt.lat;
                const lng = pt.lng;
                if (!isFinite(lat) || !isFinite(lng)) return;
                bounds.push([lat, lng]);

                let fillColor = '#ef4444'; // belum
                if (pt.chk === pt.tot) fillColor = '#10b981'; // semua sudah
                else if (pt.chk > 0) fillColor = '#f59e0b'; // sebagian

                const ringColor = pt.cat === 'open_shelter' ? '#0284c7' : '#c2410c';
                const radius = Math.min(11, Math.max(5.5, 4.5 + Math.sqrt(pt.tot) * 1.15));

                const marker = L.circleMarker([lat, lng], {
                    renderer: mwlCanvasRenderer,
                    radius: radius,
                    color: ringColor,
                    weight: 2,
                    fillColor: fillColor,
                    fillOpacity: 0.88
                });

                const catLbl = pt.cat === 'open_shelter' ? 'Open Shelter' : 'Remote Site';
                marker.bindTooltip(
                    `<div style="font-size:12px;line-height:1.35;">
                        <strong>${escHtml(pt.st)}</strong> <span style="opacity:.75;">(${catLbl})</span><br>
                        <span>${escHtml(pt.ct)}</span> &bull; <strong>${pt.chk}/${pt.tot}</strong> ISR Diperiksa<br>
                        <span style="opacity:.8;">${escHtml(pt.op)}</span>
                    </div>`,
                    { direction: 'top', offset: [0, -4] }
                );

                marker.on('click', function () {
                    openSiteDetailPopup(marker, pt);
                });

                marker.addTo(mwlMarkerLayer);
            });

            mwlMapBounds = bounds.length ? L.latLngBounds(bounds) : null;
            if (autoFit && mwlMapBounds) {
                mwlMap.fitBounds(mwlMapBounds, { padding: [26, 26], maxZoom: 12 });
            }

            const catTitle = mwlMapFilter.category === 'open_shelter'
                ? 'Open Shelter'
                : (mwlMapFilter.category === 'remote_site' ? 'Remote Site' : 'Semua Kategori');
            if (statsEl) {
                statsEl.textContent = `${catTitle} • ${fmtNum(data.sites_count)} Titik • ${fmtNum(data.checked_isr)}/${fmtNum(data.total_isr)} ISR Diperiksa`;
            }
        } catch (err) {
            if (statsEl) statsEl.textContent = 'Gagal memuat peta: ' + err.message;
        }
    }

    async function openSiteDetailPopup(marker, pt) {
        const catLbl = pt.cat === 'open_shelter' ? 'Open Shelter' : 'Remote Site';
        const loadingHtml = `
            <div class="mwl-popup-box">
                <div class="mwl-popup-head">
                    <strong>${escHtml(pt.st)}</strong>
                    <span class="mwl-popup-tag ${pt.cat === 'open_shelter' ? 'is-os' : 'is-rs'}">${catLbl}</span>
                </div>
                <div class="mwl-popup-meta">${escHtml(pt.ct)} &bull; ${pt.lat.toFixed(4)}, ${pt.lng.toFixed(4)}</div>
                <div class="py-2 text-center text-muted" style="font-size:12px;">
                    <i class="fa-solid fa-spinner fa-spin me-1"></i> Memuat rincian hop ISR...
                </div>
            </div>`;
        marker.bindPopup(loadingHtml, { maxWidth: 380, minWidth: 290 }).openPopup();

        try {
            const qs = buildQueryParams({
                action: 'site_detail',
                lat: pt.lat,
                lng: pt.lng,
                site_category: pt.cat,
                status: mwlMapFilter.status,
                client: mwlMapFilter.client
            });
            const res = await fetch('api/mwl_data.php?' + qs, { credentials: 'same-origin' });
            const data = await res.json();
            if (!data.ok) throw new Error(data.error || 'Gagal memuat detail');

            const rowsHtml = (data.items || []).map(it => {
                const freqTxt = it.freq ? (it.freq_pair ? `${it.freq} / ${it.freq_pair} MHz` : `${it.freq} MHz`) : '-';
                const bwTxt = it.bandwidth ? `${fmtNum(it.bandwidth)} kHz` : '-';
                const isDone = it.status === 'Sudah Diperiksa';
                return `
                    <div class="mwl-popup-item">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div class="fw-bold" style="font-size:11.5px;line-height:1.3;">
                                ${escHtml(it.stasiun)} <i class="fa-solid fa-arrow-right-long mx-1 opacity-50"></i> ${escHtml(it.stasiun_lawan || '-')}
                            </div>
                            <span class="mwl-st-dot ${isDone ? 'is-done' : 'is-pending'}" title="${escHtml(it.status)}"></span>
                        </div>
                        <div style="font-size:11px;opacity:.82;margin-top:2px;">
                            <span class="font-monospace">${escHtml(it.no_isr)}</span> &bull; ${escHtml(it.short_client)}
                        </div>
                        <div style="font-size:10.5px;opacity:.72;margin-top:1px;">
                            Freq: <strong>${escHtml(freqTxt)}</strong> &bull; BW: ${escHtml(bwTxt)} &bull; ${escHtml(it.device_type || '-')}
                        </div>
                    </div>`;
            }).join('');

            const html = `
                <div class="mwl-popup-box">
                    <div class="mwl-popup-head">
                        <strong>${escHtml(pt.st)}</strong>
                        <span class="mwl-popup-tag ${pt.cat === 'open_shelter' ? 'is-os' : 'is-rs'}">${catLbl}</span>
                    </div>
                    <div class="mwl-popup-meta">
                        ${escHtml(pt.ct)} &bull; ${pt.chk}/${pt.tot} Diperiksa &bull;
                        <a href="https://www.google.com/maps?q=${pt.lat},${pt.lng}" target="_blank" rel="noopener">Google Maps</a>
                    </div>
                    <div class="mwl-popup-list">${rowsHtml || '<div class="text-muted py-2">Tidak ada data</div>'}</div>
                </div>`;
            marker.setPopupContent(html);
        } catch (err) {
            marker.setPopupContent(`<div class="p-2 text-danger" style="font-size:12px;">${escHtml(err.message)}</div>`);
        }
    }

    window.mwlFlyToSite = function (lat, lng, cat) {
        const mapTabBtn = document.querySelector('[data-bs-target="#mwlTabGis"]');
        if (mapTabBtn && typeof bootstrap !== 'undefined') {
            bootstrap.Tab.getOrCreateInstance(mapTabBtn).show();
        }
        setTimeout(() => {
            if (!mwlMap) return;
            mwlMap.invalidateSize();
            mwlMap.setView([lat, lng], 13, { animate: true });
        }, 200);
    };

    // =========================================================================
    // 2. PIVOT MATRIX (Kab/Kota x Operator) & PROGRESS BARS
    // =========================================================================
    function renderPivotAndBars() {
        if (!summaryData) return;

        // Collect all clients ordered by total desc
        const clients = (summaryData.clients || []).map(c => ({
            raw: c.client_name,
            short: c.short_name || shortClient(c.client_name)
        }));

        // Aggregate pivot_raw by current pivotCat & pivotMetric
        const matrix = {}; // city -> { client -> val, _total -> val }
        const colTotals = {};
        let grandTotal = 0;

        clients.forEach(c => { colTotals[c.raw] = 0; });

        (summaryData.pivot_raw || []).forEach(r => {
            if (pivotCat !== 'all' && r.site_category !== pivotCat) return;
            const tot = Number(r.total || 0);
            const chk = Number(r.checked || 0);
            const pnd = tot - chk;
            const val = pivotMetric === 'checked' ? chk : (pivotMetric === 'pending' ? pnd : tot);
            if (val <= 0) return;

            const city = r.city;
            const cli = r.client_name;
            if (!matrix[city]) matrix[city] = { _total: 0 };
            matrix[city][cli] = (matrix[city][cli] || 0) + val;
            matrix[city]._total += val;
            colTotals[cli] = (colTotals[cli] || 0) + val;
            grandTotal += val;
        });

        const activeClients = clients.filter(c => (colTotals[c.raw] || 0) > 0);
        const cityNames = Object.keys(matrix).sort((a, b) => (matrix[b]._total || 0) - (matrix[a]._total || 0));

        const thead = document.getElementById('mwlPivotHead');
        const tbody = document.getElementById('mwlPivotBody');
        if (thead && tbody) {
            let headHtml = '<tr><th class="ps-3">Kab / Kota</th>';
            activeClients.forEach(c => {
                headHtml += `<th class="text-end" title="${escHtml(c.raw)}">${escHtml(c.short)}</th>`;
            });
            headHtml += '<th class="text-end pe-3">Total</th></tr>';
            thead.innerHTML = headHtml;

            if (!cityNames.length) {
                tbody.innerHTML = `<tr><td colspan="${activeClients.length + 2}" class="text-center text-muted py-4">Tidak ada data untuk kombinasi filter ini.</td></tr>`;
            } else {
                let bodyHtml = '';
                cityNames.forEach(city => {
                    bodyHtml += `<tr><td class="ps-3 fw-semibold">${escHtml(city)}</td>`;
                    activeClients.forEach(c => {
                        const v = matrix[city][c.raw] || 0;
                        bodyHtml += `<td class="text-end font-monospace ${v ? '' : 'opacity-25'}">${v ? fmtNum(v) : '–'}</td>`;
                    });
                    bodyHtml += `<td class="text-end pe-3 fw-bold font-monospace">${fmtNum(matrix[city]._total)}</td></tr>`;
                });

                bodyHtml += `<tr class="mwl-pivot-total"><td class="ps-3 fw-bold">Grand Total</td>`;
                activeClients.forEach(c => {
                    bodyHtml += `<td class="text-end fw-bold font-monospace">${fmtNum(colTotals[c.raw] || 0)}</td>`;
                });
                bodyHtml += `<td class="text-end pe-3 fw-bold font-monospace">${fmtNum(grandTotal)}</td></tr>`;
                tbody.innerHTML = bodyHtml;
            }
        }

        // Render Kab/Kota progress bars (sync with pivotCat)
        const cityBarsEl = document.getElementById('mwlCityBars');
        if (cityBarsEl) {
            const list = (summaryData.cities || []).map(c => {
                const tot = pivotCat === 'remote_site' ? Number(c.rs_total) : (pivotCat === 'open_shelter' ? Number(c.os_total) : Number(c.total));
                const chk = pivotCat === 'remote_site' ? Number(c.rs_checked) : (pivotCat === 'open_shelter' ? Number(c.os_checked) : Number(c.checked));
                return { name: c.city, tot, chk, pct: tot > 0 ? Math.round((chk / tot) * 1000) / 10 : 0 };
            }).filter(x => x.tot > 0).sort((a, b) => b.tot - a.tot);

            cityBarsEl.innerHTML = list.map(item => {
                const barCls = item.pct >= 85 ? 'bg-success' : (item.pct >= 50 ? 'bg-warning' : 'bg-danger');
                return `
                    <div class="mwl-prog-row">
                        <div class="d-flex justify-content-between align-items-center mb-1" style="font-size:12px;">
                            <span class="fw-semibold text-truncate me-2">${escHtml(item.name)}</span>
                            <span class="font-monospace text-nowrap"><strong>${fmtNum(item.chk)}</strong>/${fmtNum(item.tot)} <span class="text-muted">(${item.pct}%)</span></span>
                        </div>
                        <div class="mwl-prog-track"><div class="mwl-prog-fill ${barCls}" style="width:${Math.min(100, item.pct)}%"></div></div>
                    </div>`;
            }).join('') || '<div class="text-muted text-center py-3" style="font-size:12px;">Belum ada data</div>';
        }

        // Render Operator progress bars (sync with pivotCat)
        const cliBarsEl = document.getElementById('mwlClientBars');
        if (cliBarsEl) {
            const list = (summaryData.clients || []).map(c => {
                const tot = pivotCat === 'remote_site' ? Number(c.rs_total) : (pivotCat === 'open_shelter' ? Number(c.os_total) : Number(c.total));
                const chk = pivotCat === 'remote_site' ? Number(c.rs_checked) : (pivotCat === 'open_shelter' ? Number(c.os_checked) : Number(c.checked));
                return { name: c.short_name || shortClient(c.client_name), raw: c.client_name, tot, chk, pct: tot > 0 ? Math.round((chk / tot) * 1000) / 10 : 0 };
            }).filter(x => x.tot > 0).sort((a, b) => b.tot - a.tot);

            cliBarsEl.innerHTML = list.map(item => {
                const barCls = item.pct >= 85 ? 'bg-success' : (item.pct >= 50 ? 'bg-primary' : 'bg-danger');
                return `
                    <div class="mwl-prog-row">
                        <div class="d-flex justify-content-between align-items-center mb-1" style="font-size:12px;">
                            <span class="fw-semibold text-truncate me-2" title="${escHtml(item.raw)}">${escHtml(item.name)}</span>
                            <span class="font-monospace text-nowrap"><strong>${fmtNum(item.chk)}</strong>/${fmtNum(item.tot)} <span class="text-muted">(${item.pct}%)</span></span>
                        </div>
                        <div class="mwl-prog-track"><div class="mwl-prog-fill ${barCls}" style="width:${Math.min(100, item.pct)}%"></div></div>
                    </div>`;
            }).join('') || '<div class="text-muted text-center py-3" style="font-size:12px;">Belum ada data</div>';
        }
    }

    // =========================================================================
    // 3. PAGINATED TARGET ISR TABLE
    // =========================================================================
    async function loadTargetTable(page) {
        if (page) tblState.page = page;
        const tbody = document.getElementById('mwlTargetTbody');
        const infoEl = document.getElementById('mwlTableInfo');
        const pagerEl = document.getElementById('mwlTablePager');
        if (!tbody) return;

        tbody.innerHTML = '<tr><td colspan="10" class="text-center py-4 text-muted"><i class="fa-solid fa-spinner fa-spin me-2"></i>Memuat daftar stasiun target...</td></tr>';

        try {
            const qs = buildQueryParams({
                action: 'table',
                page: tblState.page,
                per_page: tblState.per_page,
                category: tblState.category,
                status: tblState.status,
                city: tblState.city,
                client: tblState.client,
                q: tblState.q
            });
            const res = await fetch('api/mwl_data.php?' + qs, { credentials: 'same-origin' });
            const data = await res.json();
            if (!data.ok) throw new Error(data.error || 'Gagal memuat tabel');
            tblState.loaded = true;

            if (!data.rows || !data.rows.length) {
                tbody.innerHTML = '<tr><td colspan="10" class="text-center py-4 text-muted">Tidak ada data target yang cocok dengan filter.</td></tr>';
            } else {
                const startNo = (data.page - 1) * data.per_page;
                tbody.innerHTML = data.rows.map((r, idx) => {
                    const freqTxt = r.freq ? (r.freq_pair ? `${r.freq} / ${r.freq_pair}` : `${r.freq}`) : '-';
                    const bwTxt = r.bandwidth ? fmtNum(r.bandwidth) : '-';
                    const hasCoord = r.latitude != null && r.longitude != null;
                    const pinBtn = hasCoord
                        ? `<button type="button" class="btn btn-sm mwl-pin-btn" title="Lihat di Peta" onclick="mwlFlyToSite(${Number(r.latitude)}, ${Number(r.longitude)}, '${escHtml(r.site_category)}')"><i class="fa-solid fa-location-dot"></i></button>`
                        : '';
                    return `
                        <tr>
                            <td class="ps-3 font-monospace text-muted">${startNo + idx + 1}</td>
                            <td class="text-nowrap">${catBadgeHtml(r.site_category)}</td>
                            <td class="font-monospace text-nowrap fw-semibold" style="font-size:11.5px;">${escHtml(r.no_isr)}</td>
                            <td style="font-size:12px;" title="${escHtml(r.client_name)}">${escHtml(r.short_client)}</td>
                            <td style="min-width:210px;">
                                <div class="fw-semibold" style="font-size:12px;line-height:1.3;">${escHtml(r.stasiun)}</div>
                                <div class="text-muted" style="font-size:11px;"><i class="fa-solid fa-right-long me-1 opacity-50"></i>${escHtml(r.stasiun_lawan || '-')}</div>
                            </td>
                            <td class="font-monospace text-nowrap" style="font-size:11.5px;">${escHtml(freqTxt)}</td>
                            <td class="font-monospace text-end text-nowrap" style="font-size:11.5px;">${escHtml(bwTxt)}</td>
                            <td style="font-size:11.5px;max-width:170px;" class="text-truncate" title="${escHtml(r.device_type)}">${escHtml(r.device_type || '-')}</td>
                            <td class="text-nowrap" style="font-size:11.5px;">${escHtml(r.city)}</td>
                            <td class="pe-3 text-nowrap">
                                <div class="d-flex align-items-center justify-content-end gap-2">
                                    ${statusBadgeHtml(r.status)}
                                    ${pinBtn}
                                </div>
                            </td>
                        </tr>`;
                }).join('');
            }

            const fromN = data.total === 0 ? 0 : ((data.page - 1) * data.per_page + 1);
            const toN = Math.min(data.total, data.page * data.per_page);
            if (infoEl) {
                infoEl.textContent = `Menampilkan ${fmtNum(fromN)}–${fmtNum(toN)} dari ${fmtNum(data.total)} ISR target`;
            }

            if (pagerEl) {
                const cur = data.page;
                const tp = data.total_pages;
                let pHtml = '';
                pHtml += `<button class="btn btn-sm mwl-pg-btn" ${cur <= 1 ? 'disabled' : ''} data-pg="${cur - 1}"><i class="fa-solid fa-chevron-left"></i></button>`;
                const startP = Math.max(1, cur - 2);
                const endP = Math.min(tp, cur + 2);
                if (startP > 1) pHtml += `<button class="btn btn-sm mwl-pg-btn" data-pg="1">1</button>${startP > 2 ? '<span class="px-1 text-muted">…</span>' : ''}`;
                for (let p = startP; p <= endP; p++) {
                    pHtml += `<button class="btn btn-sm mwl-pg-btn ${p === cur ? 'is-active' : ''}" data-pg="${p}">${p}</button>`;
                }
                if (endP < tp) pHtml += `${endP < tp - 1 ? '<span class="px-1 text-muted">…</span>' : ''}<button class="btn btn-sm mwl-pg-btn" data-pg="${tp}">${tp}</button>`;
                pHtml += `<button class="btn btn-sm mwl-pg-btn" ${cur >= tp ? 'disabled' : ''} data-pg="${cur + 1}"><i class="fa-solid fa-chevron-right"></i></button>`;
                pagerEl.innerHTML = pHtml;
                pagerEl.querySelectorAll('[data-pg]').forEach(b => {
                    b.addEventListener('click', () => loadTargetTable(Number(b.dataset.pg)));
                });
            }
        } catch (err) {
            tbody.innerHTML = `<tr><td colspan="10" class="text-center py-4 text-danger">${escHtml(err.message)}</td></tr>`;
        }
    }

    // =========================================================================
    // 4. UPDATE KPI DOM IN-PLACE AFTER UPLOAD
    // =========================================================================
    function refreshKpisFromSummary(s) {
        if (!s) return;
        summaryData = s;
        const setTxt = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = v; };
        const setW = (id, pct) => { const el = document.getElementById(id); if (el) el.style.width = Math.min(100, pct) + '%'; };

        setTxt('kpiMwlTotal', fmtNum(s.total));
        setTxt('kpiMwlChecked', fmtNum(s.checked));
        setTxt('kpiMwlPending', fmtNum(s.pending));
        setTxt('kpiMwlPct', s.pct + '%');
        setW('kpiMwlBar', s.pct);

        setTxt('kpiRsChecked', fmtNum(s.remote_site.checked));
        setTxt('kpiRsTotal', fmtNum(s.remote_site.total));
        setTxt('kpiRsPending', fmtNum(s.remote_site.pending));
        setTxt('kpiRsPct', s.remote_site.pct + '%');
        setW('kpiRsBar', s.remote_site.pct);

        setTxt('kpiOsChecked', fmtNum(s.open_shelter.checked));
        setTxt('kpiOsTotal', fmtNum(s.open_shelter.total));
        setTxt('kpiOsPending', fmtNum(s.open_shelter.pending));
        setTxt('kpiOsPct', s.open_shelter.pct + '%');
        setW('kpiOsBar', s.open_shelter.pct);

        renderPivotAndBars();
        loadMapPoints(false);
        if (tblState.loaded) loadTargetTable(1);
    }

    // =========================================================================
    // 5. UPLOAD EXCEL / CSV HANDLER
    // =========================================================================
    function initUploadForm() {
        const form = document.getElementById('mwlUploadForm');
        if (!form) return;
        form.addEventListener('submit', async function (ev) {
            ev.preventDefault();
            const btn = document.getElementById('mwlUploadSubmitBtn');
            const alertBox = document.getElementById('mwlUploadAlert');
            const fileInput = document.getElementById('mwlFileInput');

            if (!fileInput || !fileInput.files || !fileInput.files.length) {
                if (alertBox) {
                    alertBox.className = 'alert alert-warning py-2 px-3 mb-3';
                    alertBox.textContent = 'Pilih file Excel (.xlsx/.xls) atau CSV dari APSTARD terlebih dahulu.';
                    alertBox.classList.remove('d-none');
                }
                return;
            }

            const origHtml = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i>Memproses & Merekap...';
            if (alertBox) alertBox.classList.add('d-none');

            try {
                const fd = new FormData(form);
                fd.append('action', 'upload');
                fd.append('year', String(cfg.year || 2026));
                const res = await fetch('api/mwl_data.php', {
                    method: 'POST',
                    body: fd,
                    credentials: 'same-origin'
                });
                const data = await res.json();
                if (!data.ok) throw new Error(data.error || 'Gagal mengimpor file');

                const imp = data.import;
                const catName = imp.site_category === 'open_shelter' ? 'Open Shelter' : 'Remote Site';
                if (alertBox) {
                    alertBox.className = 'alert alert-success py-2 px-3 mb-3';
                    alertBox.innerHTML = `<i class="fa-solid fa-circle-check me-1"></i> <strong>Berhasil memperbarui ${catName}:</strong> ${fmtNum(imp.total)} ISR (${fmtNum(imp.checked)} Sudah Diperiksa / ${imp.pct}%, ${fmtNum(imp.pending)} Belum).`;
                    alertBox.classList.remove('d-none');
                }
                form.reset();
                refreshKpisFromSummary(data.summary);
            } catch (err) {
                if (alertBox) {
                    alertBox.className = 'alert alert-danger py-2 px-3 mb-3';
                    alertBox.innerHTML = `<i class="fa-solid fa-triangle-exclamation me-1"></i> ${escHtml(err.message)}`;
                    alertBox.classList.remove('d-none');
                }
            } finally {
                btn.disabled = false;
                btn.innerHTML = origHtml;
            }
        });
    }

    // =========================================================================
    // 6. LINK BUDGET & FSPL CALCULATOR
    // =========================================================================
    window.calcMwlBudget = function () {
        const f = parseFloat(document.getElementById('mwlFreqGhz')?.value) || 0;
        const d = parseFloat(document.getElementById('mwlDistKm')?.value) || 0;
        const tx = parseFloat(document.getElementById('mwlTxDbm')?.value) || 0;
        const g = parseFloat(document.getElementById('mwlGainDbi')?.value) || 0;
        if (f <= 0 || d <= 0) return;
        const fspl = 92.45 + 20 * Math.log10(f) + 20 * Math.log10(d);
        const rsl = tx + g - fspl - 2;
        const fOut = document.getElementById('mwlFsplOut');
        const rOut = document.getElementById('mwlRslOut');
        const b = document.getElementById('mwlBudgetBadge');
        if (fOut) fOut.textContent = fspl.toFixed(1) + ' dB';
        if (rOut) rOut.textContent = rsl.toFixed(1) + ' dBm';
        if (b) {
            if (rsl >= -55) { b.className = 'badge bg-success rounded-pill'; b.textContent = 'Memenuhi (> -55 dBm)'; }
            else if (rsl >= -70) { b.className = 'badge bg-warning text-dark rounded-pill'; b.textContent = 'Margin Tipis'; }
            else { b.className = 'badge bg-danger rounded-pill'; b.textContent = 'Risiko Fading'; }
        }
    };

    // =========================================================================
    // 7. WIRE UP CONTROLS ON DOMContentLoaded
    // =========================================================================
    document.addEventListener('DOMContentLoaded', function () {
        initMap();
        renderPivotAndBars();
        initUploadForm();
        window.calcMwlBudget();

        // Map category segmented pills
        document.querySelectorAll('.mwl-map-cat-btn').forEach(btn => {
            btn.addEventListener('click', function () {
                document.querySelectorAll('.mwl-map-cat-btn').forEach(b => b.classList.remove('is-active'));
                this.classList.add('is-active');
                mwlMapFilter.category = this.dataset.cat;
                loadMapPoints(true);
            });
        });

        const bindMapSelect = (id, key) => {
            const el = document.getElementById(id);
            if (!el) return;
            el.addEventListener('change', function () {
                mwlMapFilter[key] = this.value;
                loadMapPoints(true);
            });
        };
        bindMapSelect('mwlMapStatus', 'status');
        bindMapSelect('mwlMapCity', 'city');
        bindMapSelect('mwlMapClient', 'client');

        let mapSearchTimer = null;
        const mapSearch = document.getElementById('mwlMapSearch');
        if (mapSearch) {
            mapSearch.addEventListener('input', function () {
                clearTimeout(mapSearchTimer);
                const v = this.value.trim();
                mapSearchTimer = setTimeout(() => {
                    mwlMapFilter.q = v;
                    loadMapPoints(true);
                }, 320);
            });
        }

        const resetZoomBtn = document.getElementById('mwlResetZoom');
        if (resetZoomBtn) {
            resetZoomBtn.addEventListener('click', function () {
                if (mwlMap && mwlMapBounds) {
                    mwlMap.fitBounds(mwlMapBounds, { padding: [26, 26], maxZoom: 12 });
                } else if (mwlMap) {
                    mwlMap.setView([0.35, 116.85], 7);
                }
            });
        }

        // Pivot toggles
        document.querySelectorAll('.mwl-pivot-cat-btn').forEach(btn => {
            btn.addEventListener('click', function () {
                document.querySelectorAll('.mwl-pivot-cat-btn').forEach(b => b.classList.remove('is-active'));
                this.classList.add('is-active');
                pivotCat = this.dataset.cat;
                renderPivotAndBars();
            });
        });
        document.querySelectorAll('.mwl-pivot-metric-btn').forEach(btn => {
            btn.addEventListener('click', function () {
                document.querySelectorAll('.mwl-pivot-metric-btn').forEach(b => b.classList.remove('is-active'));
                this.classList.add('is-active');
                pivotMetric = this.dataset.metric;
                renderPivotAndBars();
            });
        });

        // Target table filters
        const bindTblSelect = (id, key) => {
            const el = document.getElementById(id);
            if (!el) return;
            el.addEventListener('change', function () {
                tblState[key] = key === 'per_page' ? Number(this.value) : this.value;
                loadTargetTable(1);
            });
        };
        bindTblSelect('mwlTblCat', 'category');
        bindTblSelect('mwlTblStatus', 'status');
        bindTblSelect('mwlTblCity', 'city');
        bindTblSelect('mwlTblClient', 'client');
        bindTblSelect('mwlTblPerPage', 'per_page');

        let tblSearchTimer = null;
        const tblSearch = document.getElementById('mwlTblSearch');
        if (tblSearch) {
            tblSearch.addEventListener('input', function () {
                clearTimeout(tblSearchTimer);
                const v = this.value.trim();
                tblSearchTimer = setTimeout(() => {
                    tblState.q = v;
                    loadTargetTable(1);
                }, 320);
            });
        }

        // Lazy load Target Table on Rekap Apstard tab switch + invalidate map size when switching back to GIS tab
        document.querySelectorAll('[data-bs-toggle="tab"][data-bs-target^="#mwlTab"]').forEach(tabBtn => {
            tabBtn.addEventListener('shown.bs.tab', function (ev) {
                const target = ev.target.getAttribute('data-bs-target');
                if (target === '#mwlTabApstard' && !tblState.loaded) {
                    loadTargetTable(1);
                } else if (target === '#mwlTabGis' && mwlMap) {
                    setTimeout(() => mwlMap.invalidateSize(), 80);
                }
            });
        });
        if (document.getElementById('mwlTabApstard')?.classList.contains('active') && !tblState.loaded) {
            loadTargetTable(1);
        }

        window.switchMwlTab = function (tabKey) {
            const btn = document.getElementById('tab-mwl-' + tabKey + '-btn');
            if (btn && typeof bootstrap !== 'undefined') {
                bootstrap.Tab.getOrCreateInstance(btn).show();
            } else if (btn) {
                btn.click();
            }
        };

        window.onMwlScheduleSelect = function (sel) {
            const opt = sel && sel.options ? sel.options[sel.selectedIndex] : null;
            if (!opt || !opt.value) return;
            const setVal = (id, val) => {
                const el = document.getElementById(id);
                if (el && val) el.value = val;
            };
            setVal('mwlFrmSpt', opt.dataset.spt || '');
            setVal('mwlFrmSptDate', opt.dataset.sptdate || '');
            setVal('mwlFrmTitle', opt.dataset.title || '');
            setVal('mwlFrmLoc', opt.dataset.loc || '');
            setVal('mwlFrmDate', opt.dataset.date || '');
            setVal('mwlFrmMembers', opt.dataset.members || '');
            setVal('mwlFrmTarget', opt.dataset.target || '');
        };
    });
})();
