/**
 * assets/js/pages/monitoring-sfr.js
 * Logika interaktif modul Monitoring Spektrum Frekuensi Radio:
 * - Leaflet Map GIS (Sebaran Pengukuran SFR & New ROL)
 * - ApexCharts Legalitas Frekuensi New ROL
 * - Paginasi Dinamis Tabel New ROL
 * - Kalkulasi Real-time Frekuensi Offset & Kepatuhan ISR
 * - Filter Tabel & Modal Detail Laporan
 */

let sfrMapInstance = null;
let sfrCanvasRenderer = null;
let sfrMarkersLayer = null;
let sfrBasemapLayers = {};
let sfrActiveBasemapKey = 'street';
let sfrLastBounds = [];
let sfrCurrentMapMode = 'sims';        // 'sims' | 'monitoring_15pita'
let sfrMapSearchTimer = null;
let sfrMapFetchSeq = 0;
let rolMapInstance = null;
let chartRolLegalitasInstance = null;
let rolCurrentPage = 1;
const rolRowsPerPage = 10;
let rolShowAllRows = true;
let currentModalReport = null;

document.addEventListener('DOMContentLoaded', function() {
    initSfrMap();
    renderNewRolPagination();
    initRolLegalitasChart();
    initRolGisMap();

    const mapTabBtn = document.getElementById('tab-map-btn');
    if (mapTabBtn) {
        mapTabBtn.addEventListener('shown.bs.tab', function() {
            if (sfrMapInstance) {
                setTimeout(function() {
                    sfrMapInstance.invalidateSize(true);
                    if (sfrCanvasRenderer && typeof sfrCanvasRenderer._update === 'function') {
                        sfrCanvasRenderer._update();
                    }
                    fitSfrMapBounds();
                }, 150);
            }
        });
    }

    const simsForm = document.getElementById('formUploadSimsDb');
    if (simsForm) {
        simsForm.addEventListener('submit', function() {
            const btn = document.getElementById('btnSubmitSimsDb');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1.5"></i> Mengimpor Database SIMS... (Mohon tunggu)';
            }
        });
    }

    const rolTabBtn = document.getElementById('tab-newrol-btn');
    if (rolTabBtn) {
        rolTabBtn.addEventListener('shown.bs.tab', function() {
            setTimeout(function() {
                if (!rolMapInstance) {
                    initRolGisMap();
                } else {
                    rolMapInstance.invalidateSize();
                }
                if (!chartRolLegalitasInstance) {
                    initRolLegalitasChart();
                } else {
                    chartRolLegalitasInstance.render();
                }
                renderNewRolPagination();
            }, 100);
        });
    }
    
    // Auto-init on page load if newrol tab is active
    if (document.getElementById('tab-newrol') && document.getElementById('tab-newrol').classList.contains('active')) {
        setTimeout(function() {
            initRolGisMap();
            initRolLegalitasChart();
            renderNewRolPagination();
        }, 150);
    }

    initTargetIsrTable();
    initSfrAkumulatifCharts();
});

function resetSfrGisZoom() {
    if (!sfrMapInstance) return;
    if (Array.isArray(sfrLastBounds) && sfrLastBounds.length > 1) {
        sfrMapInstance.fitBounds(sfrLastBounds, { padding: [26, 26], maxZoom: 12 });
    } else if (Array.isArray(sfrLastBounds) && sfrLastBounds.length === 1) {
        sfrMapInstance.setView(sfrLastBounds[0], 11);
    } else {
        sfrMapInstance.setView([0.35, 116.85], 7);
    }
}

function escapeGisHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function fmtNumId(n) {
    return Number(n || 0).toLocaleString('id-ID');
}

function initSfrMap() {
    const mapContainer = document.getElementById('sfrGisMap');
    if (!mapContainer || typeof L === 'undefined') return;

    sfrCanvasRenderer = L.canvas({ padding: 0.5 });
    sfrMapInstance = L.map('sfrGisMap', {
        preferCanvas: true
    }).setView([0.15, 116.85], 7);

    // 4 Pilihan Basemap GIS: Peta Jalan, Satelit (+Label Wilayah), Terrain (Topografi), Gelap
    sfrBasemapLayers = {
        street: L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap &bull; Balmon Samarinda'
        }),
        satellite: L.layerGroup([
            L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
                maxZoom: 19,
                attribution: '&copy; Esri World Imagery &bull; Balmon Samarinda'
            }),
            L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}', {
                maxZoom: 19,
                opacity: 0.9
            })
        ]),
        terrain: L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Topo_Map/MapServer/tile/{z}/{y}/{x}', {
            maxZoom: 19,
            attribution: '&copy; Esri World Terrain/Topo &bull; Balmon Samarinda'
        }),
        dark: L.tileLayer('https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png', {
            maxZoom: 19,
            attribution: '&copy; CARTO &amp; OpenStreetMap &bull; Balmon Samarinda'
        })
    };

    let savedBm = 'street';
    try {
        const storedBm = localStorage.getItem('monreport_sfr_gis_basemap');
        if (storedBm && sfrBasemapLayers[storedBm]) savedBm = storedBm;
    } catch (e) {}
    setSfrGisBasemap(savedBm);

    document.addEventListener('click', function(ev) {
        const dock = document.getElementById('sfrGisLayerDock');
        if (dock && !dock.contains(ev.target)) {
            dock.classList.remove('is-open');
        }
    });

    // Ikon tombol Reset Zoom langsung di dalam peta (tepat di bawah tombol + / -)
    const ResetZoomCtrl = L.Control.extend({
        options: { position: 'topleft' },
        onAdd: function() {
            const container = L.DomUtil.create('div', 'leaflet-bar leaflet-control');
            const btn = L.DomUtil.create('a', '', container);
            btn.href = '#';
            btn.title = 'Reset Zoom';
            btn.setAttribute('role', 'button');
            btn.setAttribute('aria-label', 'Reset Zoom');
            btn.style.display = 'flex';
            btn.style.alignItems = 'center';
            btn.style.justifyContent = 'center';
            btn.style.color = '#334155';
            btn.innerHTML = '<i class="fa-solid fa-crosshairs" style="font-size:13px;"></i>';
            L.DomEvent.disableClickPropagation(container);
            L.DomEvent.on(btn, 'click', function(e) {
                L.DomEvent.preventDefault(e);
                fitSfrMapBounds();
            });
            return container;
        }
    });
    new ResetZoomCtrl().addTo(sfrMapInstance);

    sfrMarkersLayer = L.layerGroup().addTo(sfrMapInstance);
    loadSfrGisMap(true);
}

function toggleSfrGisLayerMenu(ev) {
    if (ev) ev.stopPropagation();
    const dock = document.getElementById('sfrGisLayerDock');
    if (dock) dock.classList.toggle('is-open');
}

function setSfrGisBasemap(key, ev) {
    if (ev) ev.stopPropagation();
    if (!sfrMapInstance || !sfrBasemapLayers[key]) return;

    Object.keys(sfrBasemapLayers).forEach(function(k) {
        if (sfrMapInstance.hasLayer(sfrBasemapLayers[k])) {
            sfrMapInstance.removeLayer(sfrBasemapLayers[k]);
        }
    });
    sfrBasemapLayers[key].addTo(sfrMapInstance);
    if (sfrMarkersLayer && typeof sfrMarkersLayer.bringToFront === 'function') {
        sfrMarkersLayer.bringToFront();
    }
    sfrActiveBasemapKey = key;
    try { localStorage.setItem('monreport_sfr_gis_basemap', key); } catch (e) {}

    // Sinkronisasi thumbnail & label aktif pada switcher Google Maps
    const meta = {
        street:    { thumb: 'sfr-thumb-satellite', label: 'Peta' },
        satellite: { thumb: 'sfr-thumb-street',    label: 'Satelit' },
        terrain:   { thumb: 'sfr-thumb-terrain',   label: 'Terrain' },
        dark:      { thumb: 'sfr-thumb-dark',      label: 'Gelap' }
    }[key] || { thumb: 'sfr-thumb-satellite', label: 'Lapisan' };

    const trigThumb = document.getElementById('sfrGisTrigThumb');
    const trigLbl = document.getElementById('sfrGisTrigLbl');
    if (trigThumb) trigThumb.className = 'sfr-gmap-trig-thumb ' + meta.thumb;
    if (trigLbl) trigLbl.innerHTML = '<i class="fa-solid fa-layer-group"></i><span>' + meta.label + '</span>';

    const dock = document.getElementById('sfrGisLayerDock');
    if (dock) {
        dock.querySelectorAll('.sfr-gmap-opt').forEach(function(btn) {
            btn.classList.toggle('is-active', btn.getAttribute('data-basemap') === key);
        });
        if (ev) dock.classList.remove('is-open');
    }
}

function setSfrMapMode(mode) {
    sfrCurrentMapMode = (mode === 'monitoring_15pita') ? 'monitoring_15pita' : 'sims';

    // Mode buttons active state
    document.getElementById('btnModeSims')?.classList.toggle('active', sfrCurrentMapMode === 'sims');
    document.getElementById('btnMode15Pita')?.classList.toggle('active', sfrCurrentMapMode === 'monitoring_15pita');

    // Mode-specific filter groups
    const fgSims = document.getElementById('sfrFilterGroupSims');
    const fg15 = document.getElementById('sfrFilterGroup15Pita');

    if (fgSims) {
        fgSims.classList.toggle('d-none', sfrCurrentMapMode !== 'sims');
        fgSims.classList.toggle('d-flex', sfrCurrentMapMode === 'sims');
    }
    if (fg15) {
        fg15.classList.toggle('d-none', sfrCurrentMapMode !== 'monitoring_15pita');
        fg15.classList.toggle('d-flex', sfrCurrentMapMode === 'monitoring_15pita');
    }

    // Update titles & legend
    const titleEl = document.getElementById('sfrMapTitleText');
    const searchEl = document.getElementById('sfrMapSearchInput');
    const legendEl = document.getElementById('sfrMapLegend');

    if (sfrCurrentMapMode === 'sims') {
        if (titleEl) titleEl.textContent = 'Peta Database SIMS — Sebaran Stasiun ISR Kalimantan Timur';
        if (searchEl) searchEl.placeholder = 'Cari klien / stasiun / freq / No. ISR...';
        if (legendEl) {
            legendEl.innerHTML = `
                <div>
                    <strong class="me-2">Legenda:</strong>
                    <span class="me-3"><span class="sfr-gis-dot" style="background:#10B981;"></span>Granted (Aktif)</span>
                    <span class="me-3"><span class="sfr-gis-dot" style="background:#F59E0B;"></span>Under Modification</span>
                    <span><span class="sfr-gis-dot" style="background:#EF4444;"></span>Prelim. Canceled</span>
                </div>`;
        }
    } else {
        if (titleEl) titleEl.textContent = 'Peta Hasil Monitoring Pemantauan SFR 15 Pita — Semua Kab/Kota';
        if (searchEl) searchEl.placeholder = 'Cari identifikasi / freq / kecamatan / SPT...';
        if (legendEl) {
            legendEl.innerHTML = `
                <div>
                    <strong class="me-2">Legenda Monitoring 15 Pita:</strong>
                    <span class="me-3"><span class="sfr-gis-dot" style="background:#10B981;"></span>BERIZIN / Sesuai ISR</span>
                    <span class="me-3"><span class="sfr-gis-dot" style="background:#0EA5E9;"></span>CLEAR (Kosong/Bersih)</span>
                    <span class="me-3"><span class="sfr-gis-dot" style="background:#F59E0B;"></span>Terdapat OFF AIR / Deviasi</span>
                    <span><span class="sfr-gis-dot" style="background:#EF4444;"></span>Terdapat KADALUARSA / Ilegal</span>
                </div>`;
        }
    }

    loadSfrGisMap(true);
}

function selectSfrMapCity(cityName) {
    const sel = document.getElementById('sfrMapCitySel');
    if (sel) sel.value = cityName || '';
    loadSfrGisMap(true);
}

function onSfrMapSearchInput() {
    clearTimeout(sfrMapSearchTimer);
    sfrMapSearchTimer = setTimeout(function() {
        loadSfrGisMap(false);
    }, 320);
}

function buildSfrMapQueryParams() {
    const params = new URLSearchParams();
    params.set('mode', sfrCurrentMapMode);
    params.set('year', String((typeof sfrMapConfig !== 'undefined' && sfrMapConfig.year) ? sfrMapConfig.year : 2026));

    const city = document.getElementById('sfrMapCitySel')?.value || '';
    const q = (document.getElementById('sfrMapSearchInput')?.value || '').trim();
    if (city) params.set('city', city);
    if (q) params.set('q', q);

    if (sfrCurrentMapMode === 'sims') {
        params.set('status', document.getElementById('sfrSimsStatusSel')?.value || 'all');
        const srv = document.getElementById('sfrSimsServiceSel')?.value || '';
        if (srv) params.set('service', srv);
    } else {
        const band = document.getElementById('sfr15PitaBandSel')?.value || '';
        const leg = document.getElementById('sfr15PitaLegalitySel')?.value || 'all';
        if (band) params.set('band', band);
        if (leg && leg !== 'all') params.set('legality', leg);
    }
    return params;
}

function syncSfrSelectHighlight() {
    const mapFilterIds = [
        { id: 'sfrSimsStatusSel', def: 'all' },
        { id: 'sfrSimsServiceSel', def: '' },
        { id: 'sfr15PitaBandSel', def: '' },
        { id: 'sfr15PitaLegalitySel', def: 'all' },
        { id: 'sfrMapCitySel', def: '' },
        { id: 'tisrFilterCity', def: '' },
        { id: 'tisrFilterDinas', def: '' }
    ];
    mapFilterIds.forEach(function(item) {
        const el = document.getElementById(item.id);
        if (el) {
            el.classList.toggle('is-filtered', el.value !== item.def);
        }
    });
}

function loadSfrGisMap(shouldFitBounds) {
    syncSfrSelectHighlight();
    if (!sfrMapInstance || !sfrMarkersLayer) return;

    const overlay = document.getElementById('sfrMapLoadingOverlay');
    if (overlay) overlay.classList.add('is-visible');

    const mySeq = ++sfrMapFetchSeq;
    const apiBase = (typeof sfrMapConfig !== 'undefined' && sfrMapConfig.apiUrl) ? sfrMapConfig.apiUrl : 'api/sfr_gis_data.php';
    const params = buildSfrMapQueryParams();

    fetch(apiBase + '?' + params.toString(), { credentials: 'same-origin' })
        .then(function(resp) { return resp.json(); })
        .then(function(data) {
            if (mySeq !== sfrMapFetchSeq) return;
            if (!data || !data.ok) {
                throw new Error((data && data.error) ? data.error : 'Gagal memuat data GIS.');
            }
            renderSfrGisResponse(data, shouldFitBounds);
        })
        .catch(function(err) {
            if (mySeq !== sfrMapFetchSeq) return;
            const infoEl = document.getElementById('sfrMapRenderInfo');
            if (infoEl) infoEl.textContent = 'Gagal memuat peta: ' + (err.message || 'Error');
        })
        .finally(function() {
            if (mySeq === sfrMapFetchSeq && overlay) {
                overlay.classList.remove('is-visible');
            }
        });
}

function updateSfrMapKpis(data) {
    const s = data.summary || {};
    const kpiStrip = document.getElementById('sfrMapKpiStrip');
    const kpiBox4 = document.getElementById('kpiBox4');
    const setKpi = function(n, lbl, val, cls) {
        const lEl = document.getElementById('kpiLbl' + n);
        const vEl = document.getElementById('kpiVal' + n);
        if (lEl) lEl.textContent = lbl;
        if (vEl) {
            vEl.textContent = val;
            vEl.className = 'sfr-gis-kpi-num ' + (cls || '');
        }
    };

    if (data.mode === 'sims') {
        if (kpiStrip) kpiStrip.classList.add('is-3col');
        if (kpiBox4) kpiBox4.classList.add('d-none');
        setKpi(1, 'Total Data ISR', fmtNumId(s.total_rows), 'text-primary');
        setKpi(2, 'Granted (Aktif)', fmtNumId((s.granted || 0) + (s.mod || 0)), 'text-success');
        setKpi(3, 'Prelim. Canceled', fmtNumId(s.canceled), 'text-danger');
    } else {
        if (kpiStrip) kpiStrip.classList.remove('is-3col');
        if (kpiBox4) kpiBox4.classList.remove('d-none');
        setKpi(1, 'Sinyal Terukur 15 Pita', fmtNumId(s.total_rows), 'text-primary');
        setKpi(2, 'Cakupan Wilayah', fmtNumId(s.cities_cnt || 0) + ' / 10 Kab/Kota', 'text-info');
        setKpi(3, 'BERIZIN / CLEAR', fmtNumId((s.berizin || 0) + (s.clear || 0)), 'text-success');
        setKpi(4, 'OFF AIR / KADALUARSA', fmtNumId((s.off_air || 0) + (s.kadaluarsa || 0)), 'text-warning');
    }
}

function renderSfrSidebarCities(data) {
    const listEl = document.getElementById('sfrMapCityList');
    if (!listEl) return;
    const activeCity = (document.getElementById('sfrMapCitySel')?.value || '').toUpperCase();
    const cities = data.by_city || [];

    if (cities.length === 0) {
        listEl.innerHTML = '<div class="text-center text-muted py-4 fs-12">Tidak ada data pada filter ini.</div>';
        return;
    }

    let html = '';
    cities.forEach(function(c) {
        const isActive = activeCity !== '' && c.city.toUpperCase() === activeCity;
        let subInfo = fmtNumId(c.sites) + ' titik';
        if (data.mode === 'monitoring_15pita') {
            subInfo = fmtNumId(c.sites) + ' titik · ' + (c.bands || 0) + ' pita';
        }
        const badgeCls = 'bg-primary-subtle text-primary';

        html += `
            <button type="button" class="sfr-gis-city-btn ${isActive ? 'is-active' : ''}" onclick="selectSfrMapCity('${escapeGisHtml(c.city)}')">
                <div class="text-truncate" style="min-width:0;">
                    <div class="text-truncate fs-11.5 fw-bold">
                        <i class="fa-solid fa-location-dot text-primary fs-10 me-1"></i>${escapeGisHtml(c.city)}
                    </div>
                    <div class="fs-10 text-muted ps-3">${subInfo}</div>
                </div>
                <span class="badge ${badgeCls} font-monospace fw-bold rounded-pill px-2 py-0.5 fs-10.5 flex-shrink-0">${fmtNumId(c.rows)}</span>
            </button>`;
    });
    listEl.innerHTML = html;
}

function renderSfrGisResponse(data, shouldFitBounds) {
    sfrMarkersLayer.clearLayers();
    sfrLastBounds = [];

    updateSfrMapKpis(data);
    renderSfrSidebarCities(data);

    const infoEl = document.getElementById('sfrMapRenderInfo');

    const sites = data.sites || [];
    if (data.mode === 'sims') {
        // Tuple: [0:lat, 1:lng, 2:city, 3:district, 4:stn_name, 5:clnt_name, 6:service, 7:sample_freq, 8:cnt, 9:g, 10:m, 11:c, 12:tv, 13:tx]
        sites.forEach(function(pt) {
            const lat = pt[0], lng = pt[1], cnt = pt[8], g = pt[9], m = pt[10], c = pt[11];
            let color = '#10B981';
            if (c > 0 && g === 0 && m === 0) color = '#EF4444';
            else if (m > 0 && g === 0) color = '#F59E0B';
            else color = '#10B981';

            const radius = Math.min(13, Math.max(4.5, 4 + Math.log2(cnt + 1) * 1.8));
            const marker = L.circleMarker([lat, lng], {
                renderer: sfrCanvasRenderer,
                radius: radius,
                color: '#FFFFFF',
                weight: 1.2,
                fillColor: color,
                fillOpacity: 0.85
            });

            marker.bindTooltip(
                '<strong>' + escapeGisHtml(pt[4] || pt[5] || pt[2]) + '</strong><br>' +
                escapeGisHtml(pt[2]) + (pt[3] ? ' · ' + escapeGisHtml(pt[3]) : '') + '<br>' +
                fmtNumId(cnt) + ' ISR',
                { direction: 'top', opacity: 0.94 }
            );

            marker.on('click', function() {
                openSfrSiteDetailPopup(marker, data.mode, lat, lng, pt);
            });

            sfrMarkersLayer.addLayer(marker);
            sfrLastBounds.push([lat, lng]);
        });
    } else {
        // Mode 3: Monitoring 15 Pita
        // Tuple: [0:lat, 1:lng, 2:city, 3:district, 4:village, 5:cnt, 6:bands_cnt, 7:berizin, 8:clear, 9:off_air, 10:kadaluarsa, 11:latest_date, 12:spt_number, 13:source]
        sites.forEach(function(pt) {
            const lat = pt[0], lng = pt[1], cnt = pt[5], bandsCnt = pt[6], ber = pt[7], clr = pt[8], off = pt[9], kad = pt[10];
            let color = '#10B981';
            if (kad > 0) color = '#EF4444';
            else if (off > 0) color = '#F59E0B';
            else if (ber === 0 && clr > 0) color = '#0EA5E9';

            const radius = Math.min(16, Math.max(7, 6 + Math.log2(cnt + 1) * 1.5));
            const marker = L.circleMarker([lat, lng], {
                renderer: sfrCanvasRenderer,
                radius: radius,
                color: '#FFFFFF',
                weight: 2,
                fillColor: color,
                fillOpacity: 0.9
            });

            marker.bindTooltip(
                '<strong>' + escapeGisHtml(pt[2]) + (pt[3] ? ' — ' + escapeGisHtml(pt[3]) : '') + '</strong><br>' +
                fmtNumId(cnt) + ' sinyal · ' + bandsCnt + ' pita frekuensi',
                { direction: 'top', opacity: 0.94 }
            );

            marker.on('click', function() {
                openSfrSiteDetailPopup(marker, 'monitoring_15pita', lat, lng, pt);
            });

            sfrMarkersLayer.addLayer(marker);
            sfrLastBounds.push([lat, lng]);
        });
    }

    if (infoEl) {
        infoEl.textContent = fmtNumId(sites.length) + ' titik situs (' + fmtNumId((data.summary || {}).total_rows || 0) + ' rekaman)';
    }
    if (shouldFitBounds) {
        fitSfrMapBounds();
    }
}

function openSfrSiteDetailPopup(marker, mode, lat, lng, pt) {
    const loadingHtml = `
        <div style="min-width:280px; font-family:'Plus Jakarta Sans',sans-serif;" class="p-1">
            <div class="fw-bold fs-12 text-primary mb-1"><i class="fa-solid fa-spinner fa-spin me-1"></i> Memuat detail titik...</div>
            <div class="fs-10.5 text-muted font-monospace">${lat.toFixed(4)}, ${lng.toFixed(4)}</div>
        </div>`;

    marker.bindPopup(loadingHtml, { maxWidth: 440, minWidth: 310 }).openPopup();

    // Fallback SPT point for Kab/Kota not yet in sfr_newrol_records (e.g. Mahakam Ulu)
    if (mode === 'monitoring_15pita' && pt[13] === 'spt_fallback') {
        const html = `
            <div style="font-family:'Plus Jakarta Sans',sans-serif;">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="badge bg-primary font-monospace fs-10">${escapeGisHtml(pt[2])}</span>
                    <span class="badge bg-success fs-10">${pt[6]} Pita Terpantau</span>
                </div>
                <div class="fw-bold fs-12.5 text-dark mb-1">${escapeGisHtml(pt[4] || pt[3])}</div>
                <div class="fs-11 text-muted mb-1"><i class="fa-solid fa-file-lines me-1"></i>${escapeGisHtml(pt[3])} &bull; ${escapeGisHtml(pt[11])}</div>
                <div class="fs-11 text-muted font-monospace">Koordinat: ${lat.toFixed(4)}, ${lng.toFixed(4)} &bull; Total Identifikasi PK: <strong>${fmtNumId(pt[5])}</strong></div>
            </div>`;
        marker.setPopupContent(html);
        return;
    }

    const apiBase = (typeof sfrMapConfig !== 'undefined' && sfrMapConfig.apiUrl) ? sfrMapConfig.apiUrl : 'api/sfr_gis_data.php';
    const params = buildSfrMapQueryParams();
    params.set('action', 'site_detail');
    params.set('lat', String(lat));
    params.set('lng', String(lng));

    fetch(apiBase + '?' + params.toString(), { credentials: 'same-origin' })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (!res || !res.ok) throw new Error((res && res.error) || 'Gagal memuat detail');
            const rows = res.rows || [];
            if (mode === 'sims') {
                const first = rows[0] || {};
                const headerName = first.stn_name || pt[4] || pt[5] || pt[2];
                const addr = [first.district || pt[3], first.city || pt[2]].filter(Boolean).join(', ');
                let trHtml = '';
                rows.forEach(function(r) {
                    const stLow = String(r.status_simf || '').toLowerCase();
                    const stBadge = stLow.includes('cancel')
                        ? '<span class="badge bg-danger fs-9">Canceled</span>'
                        : (stLow.includes('modification')
                            ? '<span class="badge bg-warning text-dark fs-9">Modification</span>'
                            : '<span class="badge bg-success fs-9">Granted</span>');
                    const freqStr = escapeGisHtml(r.freq) + (r.freq_pair ? ' / ' + escapeGisHtml(r.freq_pair) : '');
                    trHtml += `
                        <tr>
                            <td>
                                <div class="fw-bold text-truncate" style="max-width:145px;" title="${escapeGisHtml(r.clnt_name)}">${escapeGisHtml(r.clnt_name)}</div>
                                <div class="text-muted fs-9">${escapeGisHtml(r.service)}${r.subservice ? ' · ' + escapeGisHtml(r.subservice) : ''}</div>
                                ${r.curr_lic_num ? '<div class="font-monospace text-muted fs-9">' + escapeGisHtml(r.curr_lic_num) + '</div>' : ''}
                            </td>
                            <td class="font-monospace fw-bold text-primary text-nowrap">${freqStr} MHz</td>
                            <td class="text-nowrap">${stBadge}<div class="fs-9 text-muted mt-0.5">${escapeGisHtml(r.masa_laku || '')}</div></td>
                        </tr>`;
                });

                const truncNote = res.total > rows.length
                    ? `<div class="fs-9.5 text-muted mt-1">Menampilkan ${rows.length} dari ${fmtNumId(res.total)} ISR di titik ini.</div>`
                    : '';

                const html = `
                    <div style="font-family:'Plus Jakarta Sans',sans-serif;">
                        <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                            <span class="badge bg-primary font-monospace fs-10">${fmtNumId(res.total)} ISR di Titik Ini</span>
                            <span class="fs-9.5 text-muted font-monospace">${lat.toFixed(4)}, ${lng.toFixed(4)}</span>
                        </div>
                        <div class="fw-bold fs-12.5 text-dark mb-0.5">${escapeGisHtml(headerName)}</div>
                        <div class="fs-10.5 text-muted mb-2"><i class="fa-solid fa-location-dot text-danger me-1"></i>${escapeGisHtml(addr)}</div>
                        <div class="sfr-gis-popup-scroll">
                            <table class="sfr-gis-popup-table">
                                <thead><tr><th>Klien / Dinas</th><th>Frekuensi</th><th>Status</th></tr></thead>
                                <tbody>${trHtml}</tbody>
                            </table>
                        </div>
                        ${truncNote}
                    </div>`;
                marker.setPopupContent(html);
            } else {
                // Monitoring 15 Pita detail popup
                const bands = res.band_summary || [];
                let bandChips = '';
                bands.slice(0, 8).forEach(function(b) {
                    const shortLabel = String(b.freq_band || '').split('(')[0].trim();
                    bandChips += `<span class="badge bg-light text-dark border fs-9 me-1 mb-1">${escapeGisHtml(shortLabel)} (${b.cnt})</span>`;
                });

                let trHtml = '';
                rows.slice(0, 60).forEach(function(r) {
                    const leg = String(r.legality || '');
                    const legCls = leg === 'BERIZIN' ? 'bg-success' : (leg === 'CLEAR' ? 'bg-info text-dark' : (leg.startsWith('OFF AIR') ? 'bg-warning text-dark' : 'bg-danger'));
                    trHtml += `
                        <tr>
                            <td class="font-monospace fw-bold text-primary text-nowrap">${escapeGisHtml(r.frequency)} MHz</td>
                            <td>
                                <div class="fw-bold text-truncate" style="max-width:140px;" title="${escapeGisHtml(r.identification)}">${escapeGisHtml(r.identification || '-')}</div>
                                <div class="text-muted fs-9">${escapeGisHtml(r.service || '')}${r.level_db ? ' · ' + escapeGisHtml(r.level_db) + ' dBµV' : ''}</div>
                            </td>
                            <td class="text-nowrap"><span class="badge ${legCls} fs-9">${escapeGisHtml(leg)}</span><div class="fs-9 text-muted">${escapeGisHtml(r.obs_date || '')}</div></td>
                        </tr>`;
                });

                const html = `
                    <div style="font-family:'Plus Jakarta Sans',sans-serif;">
                        <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                            <span class="badge bg-primary font-monospace fs-10">${fmtNumId(res.total)} Sinyal · ${bands.length} Pita</span>
                            <span class="fs-9.5 text-muted font-monospace">${lat.toFixed(4)}, ${lng.toFixed(4)}</span>
                        </div>
                        <div class="fw-bold fs-12.5 text-dark mb-0.5">${escapeGisHtml(pt[2])}${pt[3] ? ' — Kec. ' + escapeGisHtml(pt[3]) : ''}</div>
                        <div class="fs-10.5 text-muted mb-1.5">${pt[4] ? 'Kel/Desa ' + escapeGisHtml(pt[4]) + ' · ' : ''}SPT: ${escapeGisHtml(pt[12] || '-')}</div>
                        <div class="mb-1.5">${bandChips}</div>
                        <div class="sfr-gis-popup-scroll">
                            <table class="sfr-gis-popup-table">
                                <thead><tr><th>Frekuensi</th><th>Identifikasi</th><th>Legalitas</th></tr></thead>
                                <tbody>${trHtml}</tbody>
                            </table>
                        </div>
                    </div>`;
                marker.setPopupContent(html);
            }
        })
        .catch(function(err) {
            marker.setPopupContent('<div class="text-danger fs-11 p-1">Gagal memuat detail titik: ' + escapeGisHtml(err.message) + '</div>');
        });
}

function fitSfrMapBounds() {
    if (sfrMapInstance && sfrLastBounds.length > 0) {
        sfrMapInstance.fitBounds(sfrLastBounds, { padding: [36, 36], maxZoom: 12 });
    }
}

function switchSfrTab(tabName) {
    const tabBtn = document.getElementById('tab-' + tabName + '-btn');
    if (tabBtn) {
        const bsTab = new bootstrap.Tab(tabBtn);
        bsTab.show();
    }
}

function openTargetIsrFiltered(status, city) {
    switchSfrTab('map');
    const citySel = document.getElementById('tisrFilterCity');
    const dinasSel = document.getElementById('tisrFilterDinas');
    const qEl = document.getElementById('tisrSearchInput');
    if (qEl) qEl.value = '';
    if (dinasSel) dinasSel.value = '';
    if (citySel) citySel.value = city || '';
    tisrActiveStatus = status || 'all';
    setTimeout(function() {
        filterTargetIsrTable(true);
        const secEl = document.getElementById('sfrTargetTableSection') || document.getElementById('sfrTargetMatrixSection');
        if (secEl) secEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }, 120);
}

function renderNewRolPagination() {
    const rows = document.querySelectorAll('.rol-data-row');
    const totalRows = rows.length;
    if (totalRows === 0) return;
    const totalPages = Math.ceil(totalRows / rolRowsPerPage);
    
    rows.forEach((row, idx) => {
        if (rolShowAllRows) {
            row.style.display = '';
        } else {
            const pageOfRow = Math.floor(idx / rolRowsPerPage) + 1;
            row.style.display = (pageOfRow === rolCurrentPage) ? '' : 'none';
        }
    });

    const pageNav = document.getElementById('rolPaginationNav');
    if (pageNav) {
        if (rolShowAllRows) {
            pageNav.innerHTML = `<span class="text-muted fs-12">Menampilkan seluruh <strong>${totalRows}</strong> baris Kabupaten/Kota</span>`;
            return;
        }

        let html = '<span class="fw-semibold text-muted me-2">Pages:</span>';
        for (let p = 1; p <= totalPages; p++) {
            if (p === rolCurrentPage) {
                html += `<span class="badge bg-primary text-white px-2 py-1 mx-0.5" style="cursor:default;">${p}</span>`;
            } else {
                html += `<a href="javascript:void(0)" onclick="setNewRolPage(${p})" class="text-decoration-none text-dark px-1.5 py-0.5 mx-0.5 fw-bold fs-12">${p}</a>`;
            }
        }
        if (rolCurrentPage < totalPages) {
            html += `<a href="javascript:void(0)" onclick="setNewRolPage(${rolCurrentPage + 1})" class="text-decoration-none text-primary px-1.5 py-0.5 mx-1 fw-bold fs-12">Next</a>`;
        }
        html += `<a href="javascript:void(0)" onclick="setNewRolPage(${totalPages})" class="text-decoration-none text-muted px-1.5 py-0.5 mx-1 fs-12">Last</a>`;
        html += `<span class="ms-3 text-muted fs-12 font-monospace">${rolCurrentPage} of ${totalPages} Total rows: ${totalRows}</span>`;
        pageNav.innerHTML = html;
    }
}

function setNewRolPage(p) {
    rolCurrentPage = p;
    rolShowAllRows = false;
    renderNewRolPagination();
}

function toggleNewRolAllRows() {
    rolShowAllRows = !rolShowAllRows;
    const btn = document.getElementById('btnToggleRolRows');
    if (btn) {
        btn.innerHTML = rolShowAllRows ? '<i class="fa fa-compress me-1"></i> Mode Paginasi (3 per halaman)' : '<i class="fa fa-expand me-1"></i> Lihat Semua (10 Kab/Kota)';
    }
    renderNewRolPagination();
}

let rolMapCategory = 'Jinjing'; // 'Jinjing' (Pemantauan SBK) | 'Bergerak' (Rutin Bergerak) | 'Transportable' (Rutin Transportable)
let rolMapBasemapMode = 'street'; // 'street' | 'satellite'
let rolStreetTileLayer = null;
let rolSatTileLayer = null;
let rolCityLayerGroup = null;
let rolSitesLayerGroup = null;
let rolCityMarkerMap = {};

function getRolStationStyle(stType) {
    const t = String(stType || 'Jinjing').toLowerCase();
    if (t.includes('transport')) {
        return { label: 'Rutin Transportable', color: '#7C3AED', bg: '#F3E8FF', icon: 'fa-tower-cell' };
    }
    if (t.includes('bergerak') || t.includes('mumf')) {
        return { label: 'Rutin Bergerak', color: '#059669', bg: '#ECFDF5', icon: 'fa-van-shuttle' };
    }
    return { label: 'Pemantauan SBK', color: '#2563EB', bg: '#EFF6FF', icon: 'fa-walkie-talkie' };
}

function initRolGisMap() {
    const mapEl = document.getElementById('rolGisMap');
    if (!mapEl || typeof L === 'undefined' || typeof rolDashboardData === 'undefined') return;
    if (rolMapInstance) {
        rolMapInstance.invalidateSize();
        return;
    }

    rolMapInstance = L.map('rolGisMap', { zoomControl: true }).setView([0.35, 116.55], 7);

    rolStreetTileLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 18,
        attribution: '&copy; OpenStreetMap &bull; Balmon Samarinda'
    }).addTo(rolMapInstance);

    rolSatTileLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
        maxZoom: 18,
        attribution: 'Tiles &copy; Esri &bull; Balmon Samarinda'
    });

    rolCityLayerGroup = L.layerGroup().addTo(rolMapInstance);
    rolSitesLayerGroup = L.layerGroup().addTo(rolMapInstance);

    renderRolGisLayers(true);
}

function setRolMapCategory(cat) {
    rolMapCategory = (cat === 'Bergerak' || cat === 'Transportable') ? cat : 'Jinjing';
    const catBtns = {
        Jinjing: document.getElementById('btnRolTypeSbk'),
        Bergerak: document.getElementById('btnRolTypeBergerak'),
        Transportable: document.getElementById('btnRolTypeTranspo')
    };
    Object.keys(catBtns).forEach(k => {
        const b = catBtns[k];
        if (!b) return;
        const isAct = (k === rolMapCategory);
        b.classList.toggle('is-active', isAct);
        b.setAttribute('aria-pressed', isAct ? 'true' : 'false');
    });
    renderRolGisLayers(true);
}

function toggleRolMapBasemap() {
    if (!rolMapInstance || !rolStreetTileLayer || !rolSatTileLayer) return;
    const btn = document.getElementById('btnRolBasemap');
    const lbl = document.getElementById('btnRolBasemapLabel');
    if (rolMapBasemapMode === 'street') {
        rolMapInstance.removeLayer(rolStreetTileLayer);
        rolSatTileLayer.addTo(rolMapInstance);
        rolMapBasemapMode = 'satellite';
        if (btn) {
            btn.classList.add('is-sat');
            btn.title = 'Ubah Tampilan ke Peta Jalan';
        }
        if (lbl) lbl.innerHTML = '<i class="fa-solid fa-layer-group"></i><span>Peta</span>';
    } else {
        rolMapInstance.removeLayer(rolSatTileLayer);
        rolStreetTileLayer.addTo(rolMapInstance);
        rolMapBasemapMode = 'street';
        if (btn) {
            btn.classList.remove('is-sat');
            btn.title = 'Ubah Tampilan ke Satelit';
        }
        if (lbl) lbl.innerHTML = '<i class="fa-solid fa-layer-group"></i><span>Satelit</span>';
    }
}

function createGoogleMapsPinIcon(fillColor, strokeColor) {
    const stroke = strokeColor || '#FFFFFF';
    const svg = `
        <svg xmlns="http://www.w3.org/2000/svg" width="30" height="40" viewBox="0 0 30 40" style="filter: drop-shadow(0 3px 4px rgba(15,23,42,0.35)); display:block;">
            <path d="M15 1.5C7.82 1.5 2 7.32 2 14.5C2 23.65 13.45 36.75 14.32 37.72C14.68 38.12 15.32 38.12 15.68 37.72C16.55 36.75 28 23.65 28 14.5C28 7.32 22.18 1.5 15 1.5Z" fill="${fillColor}" stroke="${stroke}" stroke-width="2"/>
            <circle cx="15" cy="14.2" r="4.8" fill="#FFFFFF"/>
        </svg>`;
    return L.divIcon({
        className: 'custom-gmaps-pin',
        html: svg,
        iconSize: [30, 40],
        iconAnchor: [15, 39],
        popupAnchor: [0, -36]
    });
}

function renderRolGisLayers(shouldFit) {
    if (!rolMapInstance || !rolCityLayerGroup || !rolSitesLayerGroup) return;
    rolCityLayerGroup.clearLayers();
    rolSitesLayerGroup.clearLayers();
    rolCityMarkerMap = {};

    const citySelEl = document.getElementById('rolMapCityFilter');
    const cityFilter = (citySelEl?.value || '').trim().toUpperCase();
    if (citySelEl) citySelEl.classList.toggle('is-filtered', cityFilter !== '');
    const obsList = (typeof rolObsSitesData !== 'undefined' && Array.isArray(rolObsSitesData)) ? rolObsSitesData : [];
    const activeCat = rolMapCategory || 'Jinjing';
    const activeCatStyle = getRolStationStyle(activeCat);

    const bounds = [];
    let visibleSites = 0;
    let visibleFreqs = 0;
    const matchedCityCoords = {}; // cityUpper -> { sumLat, sumLng, cnt, maxLat }

    // 1. Layer Pinpoint Google Maps sesuai koordinat lokasi ukur nyata pada ROL
    if (obsList.length > 0) {
        obsList.forEach(function(pt) {
            if (!pt.lat || !pt.lng) return;
            const cityUpper = String(pt.city || '').toUpperCase();
            if (cityFilter && cityUpper !== cityFilter) return;
            if (pt.station_type !== activeCat) return;

            visibleSites++;
            visibleFreqs += Number(pt.total_freqs || 0);
            if (!matchedCityCoords[cityUpper]) {
                matchedCityCoords[cityUpper] = { sumLat: 0, sumLng: 0, cnt: 0, maxLat: -999, anchorLng: pt.lng };
            }
            const mc = matchedCityCoords[cityUpper];
            mc.sumLat += Number(pt.lat);
            mc.sumLng += Number(pt.lng);
            mc.cnt++;
            if (Number(pt.lat) > mc.maxLat) {
                mc.maxLat = Number(pt.lat);
                mc.anchorLng = Number(pt.lng);
            }

            const st = getRolStationStyle(pt.station_type);
            const berPct = pt.total_freqs > 0 ? Math.round((pt.berizin / pt.total_freqs) * 100) : 0;
            const clrPct = pt.total_freqs > 0 ? Math.round((pt.clear / pt.total_freqs) * 100) : 0;
            const othPct = Math.max(0, 100 - berPct - clrPct);

            const siteMarker = L.marker([pt.lat, pt.lng], {
                icon: createGoogleMapsPinIcon(st.color, '#FFFFFF'),
                zIndexOffset: 300
            });

            const locSub = [pt.village && pt.village !== '-' ? ('Kel/Desa ' + pt.village) : '', pt.district && pt.district !== '-' ? ('Kec. ' + pt.district) : ''].filter(Boolean).join(', ');
            const periodTxt = (pt.first_date && pt.last_date && pt.first_date !== pt.last_date)
                ? (pt.first_date + ' s.d. ' + pt.last_date)
                : (pt.last_date || pt.first_date || '-');
            const gmapsUrl = `https://www.google.com/maps?q=${Number(pt.lat).toFixed(6)},${Number(pt.lng).toFixed(6)}`;

            const sitePopup = `
                <div style="font-family:'Plus Jakarta Sans',sans-serif;min-width:250px;font-size:11.5px;">
                    <div class="d-flex align-items-center justify-content-between gap-2 border-bottom pb-1.5 mb-1.5">
                        <div>
                            <div class="fw-bold text-dark fs-12">${escapeGisHtml(pt.city)}</div>
                            ${locSub ? `<div class="text-muted" style="font-size:10.5px;">${escapeGisHtml(locSub)}</div>` : ''}
                        </div>
                        <span style="padding:2px 8px;border-radius:999px;font-size:10px;font-weight:700;background:${st.bg};color:${st.color};white-space:nowrap;">
                            ${st.label}
                        </span>
                    </div>
                    <div class="d-flex justify-content-between mb-0.5"><span class="text-muted">Total Frekuensi Ukur:</span><strong class="text-primary">${fmtNumId(pt.total_freqs)} rekaman</strong></div>
                    <div class="d-flex justify-content-between mb-0.5"><span class="text-muted">Pita Terukur:</span><strong>${pt.bands_count || 0} / 15 Pita</strong></div>
                    <div class="d-flex justify-content-between mb-0.5"><span class="text-muted">Periode Ukur:</span><span>${escapeGisHtml(periodTxt)}</span></div>
                    <div class="d-flex justify-content-between align-items-center mb-1.5">
                        <span class="text-muted">Koordinat ROL:</span>
                        <a href="${gmapsUrl}" target="_blank" rel="noopener" class="font-monospace text-primary text-decoration-none" style="font-size:10.5px;" title="Buka titik di Google Maps">
                            ${Number(pt.lat).toFixed(5)}, ${Number(pt.lng).toFixed(5)} <i class="fa-solid fa-arrow-up-right-from-square ms-0.5" style="font-size:9px;"></i>
                        </a>
                    </div>
                    <div style="height:6px;display:flex;border-radius:99px;overflow:hidden;background:#E2E8F0;margin-bottom:5px;">
                        <div style="width:${berPct}%;background:#10B981;" title="Berizin ${berPct}%"></div>
                        <div style="width:${clrPct}%;background:#0EA5E9;" title="Clear ${clrPct}%"></div>
                        <div style="width:${othPct}%;background:#F59E0B;" title="Lainnya ${othPct}%"></div>
                    </div>
                    <div class="d-flex justify-content-between" style="font-size:10.5px;">
                        <span style="color:#059669;"><strong>${fmtNumId(pt.berizin)}</strong> Berizin</span>
                        <span style="color:#0284C7;"><strong>${fmtNumId(pt.clear)}</strong> Clear</span>
                        <span style="color:#D97706;"><strong>${fmtNumId(pt.lainnya)}</strong> Lainnya</span>
                    </div>
                    ${pt.spt_sample ? `<div class="border-top mt-1.5 pt-1 text-muted" style="font-size:10px;">SPT: <strong>${escapeGisHtml(pt.spt_sample)}</strong></div>` : ''}
                </div>
            `;

            siteMarker.bindPopup(sitePopup);
            const tipLoc = [pt.village && pt.village !== '-' ? pt.village : '', pt.district && pt.district !== '-' ? pt.district : ''].filter(Boolean).join(', ');
            siteMarker.bindTooltip(`${pt.city}${tipLoc ? ' — ' + tipLoc : ''} (${fmtNumId(pt.total_freqs)} freq)`, {
                direction: 'top',
                offset: [0, -34]
            });
            siteMarker.addTo(rolSitesLayerGroup);
            bounds.push([pt.lat, pt.lng]);
        });
    }

    // 2. Layer Label Kab/Kota (mengikuti posisi koordinat lokasi ukur ROL wilayah tersebut)
    const matchedCityKeys = Object.keys(matchedCityCoords);
    if (Array.isArray(rolDashboardData)) {
        rolDashboardData.forEach(function(item) {
            const cityUpper = String(item.kabupaten_kota || '').toUpperCase();
            if (cityFilter && cityUpper !== cityFilter) return;
            if (!cityFilter && matchedCityKeys.length > 0 && !matchedCityCoords[cityUpper]) return;

            const mc = matchedCityCoords[cityUpper];
            const lblLat = mc ? (mc.sumLat / mc.cnt) : Number(item.lat || 0);
            const lblLng = mc ? (mc.sumLng / mc.cnt) : Number(item.lng || 0);
            if (!lblLat || !lblLng) return;

            const isrPct = item.isrmon_target > 0
                ? Math.min(100, Math.round((item.isrmon_termonitor / item.isrmon_target) * 100))
                : 100;
            const idenPct = item.iden_termonitor > 0
                ? Math.min(100, Math.round((item.iden_teridentifikasi / item.iden_termonitor) * 100))
                : 100;
            const pkOk = Number(item.capaian_pk_obs) === 1;

            const typesHtml = (Array.isArray(item.station_types) && item.station_types.length)
                ? item.station_types.map(t => {
                    const st = getRolStationStyle(t);
                    return `<span style="display:inline-block;padding:1px 6px;border-radius:999px;font-size:9.5px;font-weight:700;background:${st.bg};color:${st.color};margin-right:3px;">${st.label}</span>`;
                }).join('')
                : '<span class="text-muted">Pemantauan SBK</span>';

            const shortName = cityUpper.replace(/^KOTA\s+/, '').replace(/^KABUPATEN\s+/, '');
            const cityIcon = L.divIcon({
                className: 'custom-rol-city-pin',
                html: `<div style="display:inline-flex;align-items:center;gap:4px;background:rgba(15,23,42,0.88);color:#FFFFFF;border:1.5px solid #FFFFFF;border-radius:999px;padding:1.5px 7px;font-family:'Plus Jakarta Sans',sans-serif;font-size:9.5px;font-weight:700;white-space:nowrap;box-shadow:0 2px 8px rgba(15,23,42,0.28);transform:translate(-50%, 6px);">
                    <span style="width:6px;height:6px;border-radius:50%;background:${activeCatStyle.color};flex-shrink:0;"></span>
                    <span>${escapeGisHtml(shortName)}</span>
                </div>`,
                iconSize: [0, 0],
                iconAnchor: [0, 0],
                popupAnchor: [0, 4]
            });

            const cityPopup = `
                <div style="font-family:'Plus Jakarta Sans',sans-serif;min-width:245px;font-size:11.5px;">
                    <div class="d-flex align-items-center justify-content-between gap-2 border-bottom pb-1.5 mb-2">
                        <strong class="text-primary fs-12">${escapeGisHtml(item.kabupaten_kota)}</strong>
                        <span style="padding:1px 7px;border-radius:999px;font-size:10px;font-weight:700;background:${pkOk ? '#DCFCE7' : '#FEF3C7'};color:${pkOk ? '#15803D' : '#B45309'};">
                            ${pkOk ? 'PK 100%' : 'Proses'}
                        </span>
                    </div>
                    <div class="mb-1.5">${typesHtml} <span class="text-muted" style="font-size:10.5px;">&bull; <strong>${mc ? mc.cnt : (item.obs_sites_count || 0)}</strong> titik lokasi ukur</span></div>
                    <div class="d-flex justify-content-between mb-0.5"><span class="text-muted">ISR (SIMS) / Target 60%:</span><strong>${fmtNumId(item.isrmon_jumlah_isr)} / ${fmtNumId(item.isrmon_target)}</strong></div>
                    <div class="d-flex justify-content-between mb-1"><span class="text-muted">ISR Termonitor:</span><strong class="text-primary">${fmtNumId(item.isrmon_termonitor)} (${isrPct}%)</strong></div>
                    <div style="height:5px;background:#E2E8F0;border-radius:99px;overflow:hidden;margin-bottom:7px;">
                        <div style="width:${isrPct}%;height:100%;background:#2563EB;"></div>
                    </div>
                    <div class="d-flex justify-content-between mb-0.5"><span class="text-muted">IDEN Teridentifikasi:</span><strong class="text-success">${fmtNumId(item.iden_teridentifikasi)} / ${fmtNumId(item.iden_termonitor)} (${idenPct}%)</strong></div>
                    <div class="d-flex justify-content-between mb-0.5"><span class="text-muted">Rekaman ROL Nyata:</span><strong>${fmtNumId(item.rol_total_freqs || 0)} freq</strong></div>
                    <div class="d-flex justify-content-between"><span class="text-muted">Target Okupansi Pita:</span><strong class="text-success">${item.occ_target_pita || 15} / 15 Pita</strong></div>
                </div>
            `;

            const cm = L.marker([lblLat, lblLng], { icon: cityIcon, zIndexOffset: 150 }).bindPopup(cityPopup);
            cm.addTo(rolCityLayerGroup);
            rolCityMarkerMap[cityUpper] = cm;
            if (!mc) bounds.push([lblLat, lblLng]);
        });
    }

    // Update statistik peta (selaras dengan gaya Jumlah Frekuensi)
    const statsEl = document.getElementById('rolMapLiveStats');
    if (statsEl) {
        statsEl.innerHTML = `${escapeGisHtml(activeCatStyle.label)} &bull; <span class="text-primary font-monospace fs-13">${fmtNumId(visibleSites)}</span> Titik &bull; <span class="text-primary font-monospace fs-13">${fmtNumId(visibleFreqs)}</span> Frekuensi`;
    }

    if (shouldFit && bounds.length > 0) {
        const maxZ = cityFilter ? 13 : (activeCat === 'Bergerak' ? 12 : 8);
        rolMapInstance.fitBounds(bounds, { padding: [40, 40], maxZoom: maxZ });
    }
}

function focusRolMapCity(cityName, scrollIntoView) {
    const sel = document.getElementById('rolMapCityFilter');
    const norm = String(cityName || '').trim().toUpperCase();
    if (sel) sel.value = norm;
    if (!rolMapInstance) initRolGisMap();
    renderRolGisLayers(true);

    if (norm && rolCityMarkerMap[norm]) {
        setTimeout(() => {
            try { rolCityMarkerMap[norm].openPopup(); } catch (e) {}
        }, 250);
    }
    if (scrollIntoView) {
        const mapEl = document.getElementById('rolGisMap');
        if (mapEl) mapEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
}

function resetRolMapView() {
    const cSel = document.getElementById('rolMapCityFilter');
    if (cSel) cSel.value = '';
    setRolMapCategory('Jinjing');
}

function initRolLegalitasChart() {
    const chartEl = document.querySelector("#chartRolLegalitas");
    if (!chartEl || typeof ApexCharts === 'undefined' || typeof rolLegalitasConfig === 'undefined') return;
    if (chartRolLegalitasInstance) {
        chartRolLegalitasInstance.destroy();
    }

    const cfg = rolLegalitasConfig;
    const offAirVal = (cfg.off_air !== undefined) ? cfg.off_air : (cfg.belum || 0);
    const lainnyaVal = (cfg.lainnya !== undefined) ? cfg.lainnya : (cfg.cancelled || 0);
    const options = {
        series: [cfg.berizin, cfg.clear, offAirVal, lainnyaVal],
        labels: ['Berizin (ISR)', 'Clear', 'Off Air', 'Kadaluarsa / Lainnya'],
        colors: ['#00A86B', '#00BFA5', '#FF9100', '#EF4444'],
        chart: {
            type: 'donut',
            height: 290,
            toolbar: { show: false }
        },
        plotOptions: {
            pie: {
                donut: {
                    size: '68%',
                    labels: {
                        show: true,
                        name: {
                            show: true,
                            fontSize: '13px',
                            fontWeight: 600,
                            color: '#64748B'
                        },
                        value: {
                            show: true,
                            fontSize: '22px',
                            fontWeight: 800,
                            color: '#0F172A',
                            formatter: function (val) {
                                return Number(val).toLocaleString('id-ID');
                            }
                        },
                        total: {
                            show: true,
                            showAlways: true,
                            label: 'Total Frekuensi',
                            fontSize: '12px',
                            fontWeight: 600,
                            color: '#64748B',
                            formatter: function () {
                                return Number(cfg.total).toLocaleString('id-ID');
                            }
                        }
                    }
                }
            }
        },
        dataLabels: { enabled: false },
        legend: {
            show: true,
            position: 'bottom',
            fontSize: '11px',
            markers: { radius: 12 },
            itemMargin: { horizontal: 8, vertical: 4 }
        },
        tooltip: {
            y: {
                formatter: function (val) {
                    const total = cfg.total || 1;
                    const pct = ((val / total) * 100).toFixed(1);
                    return Number(val).toLocaleString('id-ID') + ' Frekuensi (' + pct + '%)';
                }
            }
        },
        stroke: {
            width: 2,
            colors: ['#ffffff']
        }
    };

    chartRolLegalitasInstance = new ApexCharts(chartEl, options);
    chartRolLegalitasInstance.render();
}

function setSfrSubType(subType) {
    const subInput = document.getElementById('inputSfrSubType');
    if (subInput) subInput.value = subType;
    const mobSel = document.getElementById('sfrSubTypeSelectMobile');
    if (mobSel && mobSel.value !== subType) mobSel.value = subType;

    // Highlight active pill
    document.querySelectorAll('.sfr-subtype-btn').forEach(btn => {
        const isAct = (btn.dataset.subtype === subType);
        btn.classList.toggle('active', isAct);
        btn.classList.toggle('btn-primary', isAct);
        btn.classList.toggle('btn-outline-primary', !isAct);
    });

    const isRoutine = (subType === 'rutin_bergerak' || subType === 'rutin_transportable');
    const isTrans   = (subType === 'rutin_transportable');

    const toggleEl = (id, show) => {
        const el = document.getElementById(id);
        if (el) el.style.display = show ? '' : 'none';
    };

    toggleEl('sfrRoutinePeriodBlock', isRoutine);
    toggleEl('sfrSingleSptUploadWrap', !isRoutine);
    toggleEl('sfrSingleSptNumWrap', !isRoutine);
    toggleEl('sfrOfficersSingleWrap', !isRoutine);
    toggleEl('sfrOfficersRoutineWrap', isRoutine);
    toggleEl('sfrRoutineOffBadge', isRoutine);
    toggleEl('sfrStandardPointWrap', !isTrans);
    toggleEl('sfrTransportableSitesWrap', isTrans);
    toggleEl('sfrKabKotaWrap', !isTrans);
    toggleEl('sfrTransFboSiteBar', isTrans);
    const fboSiteBanner = document.getElementById('sfrFboActiveSiteBanner');
    if (fboSiteBanner) {
        if (isTrans) {
            fboSiteBanner.style.removeProperty('display');
            fboSiteBanner.style.display = 'flex';
        } else {
            fboSiteBanner.style.setProperty('display', 'none', 'important');
        }
    }
    if (typeof sfrFboSyncTransportableSiteTabs === 'function') {
        sfrFboSyncTransportableSiteTabs();
    }

    // Adjust HTML5 required attributes based on active mode
    const setReq = (id, req) => {
        const el = document.getElementById(id);
        if (el) el.required = !!req;
    };
    setReq('inputSptNumber', !isRoutine);
    setReq('inputSptNumbersList', isRoutine);
    setReq('inputOfficerLeader', !isRoutine);
    setReq('inputKabKota', !isTrans);
    setReq('inputMonitoringPoint', !isTrans);
    setReq('inputLat', !isTrans);
    setReq('inputLng', !isTrans);

    // Update section labels & equipment presets
    const badgeEl = document.getElementById('sfrSptModeBadge');
    const secDTitle = document.getElementById('sfrSecDTitle');
    const actEl = document.getElementById('inputActivityName');
    const recEl = document.getElementById('inputInstrumentReceiver');
    const antEl = document.getElementById('inputInstrumentAntenna');
    const vehEl = document.getElementById('inputMeasurementVehicle');
    const kabEl = document.getElementById('inputKabKota');
    const ptEl  = document.getElementById('inputMonitoringPoint');

    if (subType === 'pemantauan_15_pita') {
        if (badgeEl) badgeEl.textContent = 'Upload SPT untuk Auto-Isi Otomatis';
        if (secDTitle) secDTitle.textContent = 'Titik Pemantauan Lapangan & Data Laporan (BAB II & Nota Dinas)';
        if (actEl) actEl.value = 'Pemantauan Spektrum Frekuensi Radio dan Alat dan/atau Perangkat Telekomunikasi';
        if (recEl) recEl.value = 'Rohde & Schwarz PR200 Portable Receiver';
        if (antEl) antEl.value = 'R&S HE400 Directional Antenna';
        if (vehEl) vehEl.value = 'Pos Monitoring Bergerak / Handheld Portable Monitoring';
    } else if (subType === 'rutin_bergerak') {
        if (badgeEl) badgeEl.textContent = 'Periode Bulanan · Multi-SPT Mingguan (MUMF)';
        if (secDTitle) secDTitle.textContent = 'Titik Pemantauan Bergerak (MUMF) & Data Laporan (BAB II & Nota Dinas)';
        if (actEl) actEl.value = 'Monitoring Rutin 15 Pita Frekuensi Radio Bergerak';
        if (recEl) recEl.value = 'Rohde & Schwarz ESMD Wideband Monitoring Receiver';
        if (antEl) antEl.value = 'R&S ADD196 / ADD295 DF Antenna Array (MUMF)';
        if (vehEl) vehEl.value = 'Mobil Unit Monitoring Frekuensi (MUMF No. Pol KT-1082-BM)';
        if (kabEl && !kabEl.value.trim()) kabEl.value = 'Kota Samarinda';
        if (ptEl && !ptEl.value.trim()) ptEl.value = 'Kota Samarinda (Rute Monitoring Bergerak MUMF)';
        loadSfrRoutineMonthFromTable();
    } else if (subType === 'rutin_transportable') {
        if (badgeEl) badgeEl.textContent = 'Periode Bulanan · 3 Site Transportable Tetap · Multi-SPT Mingguan';
        if (secDTitle) secDTitle.textContent = 'Status 3 Site Transportable Tetap (Berau, Kutim, Balikpapan) & Data Laporan';
        if (actEl) actEl.value = 'Monitoring Rutin 15 Pita Frekuensi Radio Transportable (Berau, Kutai Timur, Balikpapan)';
        if (recEl) recEl.value = 'Rohde & Schwarz ESMD Wideband Monitoring Receiver';
        if (antEl) antEl.value = 'Calibrated Broadband Dipole & Biconical Antenna';
        if (vehEl) vehEl.value = 'Stasiun Transportable 3 Site (Berau, Kutai Timur, Balikpapan)';
        loadSfrRoutineMonthFromTable();
    }
}

function updateSfrRoutineOffCount() {
    const chks = document.querySelectorAll('.sfr-routine-off-chk:checked');
    const badge = document.getElementById('sfrRoutineOffBadge');
    if (badge) {
        badge.textContent = chks.length + ' Petugas Sesuai SPT';
    }
}

function loadSfrRoutineMonthFromTable() {
    const mEl = document.getElementById('inputRoutineMonth');
    const yEl = document.getElementById('inputRoutineYear');
    const listEl = document.getElementById('inputSptNumbersList');
    const stEl = document.getElementById('sptWeeklyStatus');
    if (!mEl || !yEl) return;

    const yr = String(yEl.value || '2026');
    const mo = String(mEl.value || '1').padStart(2, '0');
    const key = yr + '-' + mo;
    const dataMap = window.sfrRoutineSchedulesByMonth || {};
    const entry = dataMap[key] || null;

    if (entry) {
        if (listEl) {
            listEl.value = (entry.spts || []).join('\n');
            sfrFlashAutoFilled(listEl);
        }
        const sptNumSingle = document.getElementById('inputSptNumber');
        if (sptNumSingle && entry.spts && entry.spts[0]) sptNumSingle.value = entry.spts[0];
        const sdEl = document.getElementById('inputStartDate');
        const edEl = document.getElementById('inputEndDate');
        const tglSptEl = document.getElementById('inputSptDate');
        if (sdEl && entry.start_date) { sdEl.value = entry.start_date; sfrFlashAutoFilled(sdEl); }
        if (edEl && entry.end_date) { edEl.value = entry.end_date; sfrFlashAutoFilled(edEl); }
        if (tglSptEl && entry.start_date) tglSptEl.value = entry.start_date;

        // Auto-centang petugas sesuai pembagian pada tabel SPT bulan ini
        const targetNames = (entry.officers || []).map(n => String(n).split(',')[0].trim().toLowerCase()).filter(Boolean);
        let checkedCnt = 0;
        document.querySelectorAll('.sfr-routine-off-chk').forEach(chk => {
            const valBase = String(chk.value || '').split(',')[0].trim().toLowerCase();
            const match = targetNames.some(tn => valBase.includes(tn) || tn.includes(valBase));
            chk.checked = match;
            if (match) checkedCnt++;
        });
        updateSfrRoutineOffCount();

        if (stEl) {
            stEl.innerHTML = '<span class="text-success fw-semibold"><i class="fa-solid fa-circle-check me-1"></i>Ditemukan <strong>' + (entry.spts || []).length + ' SPT mingguan</strong> &amp; <strong>' + checkedCnt + ' petugas</strong> dari tabel SPT untuk periode <strong>' + mEl.options[mEl.selectedIndex].text + ' ' + yr + '</strong>. Silakan unggah file SPT mingguan (PDF/JPG/PNG) bila sudah siap.</span>';
        }
    } else {
        if (listEl) listEl.value = '';
        document.querySelectorAll('.sfr-routine-off-chk').forEach(chk => { chk.checked = false; });
        updateSfrRoutineOffCount();
        if (stEl) {
            stEl.innerHTML = '<span class="text-muted"><i class="fa-solid fa-circle-info me-1"></i>Belum ada data jadwal SPT rutin pada tabel SPT untuk bulan <strong>' + mEl.options[mEl.selectedIndex].text + ' ' + yr + '</strong>. Unggah file SPT mingguan untuk membaca nomor SPT &amp; petugas otomatis.</span>';
        }
    }
}

async function parseUploadedWeeklySpts(inputEl) {
    const stEl = document.getElementById('sptWeeklyStatus');
    const listEl = document.getElementById('inputSptNumbersList');
    if (!inputEl || !inputEl.files || inputEl.files.length === 0) return;

    const files = Array.from(inputEl.files);
    if (stEl) {
        stEl.innerHTML = '<span class="text-primary fw-semibold"><i class="fa-solid fa-spinner fa-spin me-1"></i> Membaca ' + files.length + ' file SPT mingguan...</span>';
    }

    const existingNums = listEl ? listEl.value.split(/\r?\n/).map(s => s.trim()).filter(Boolean) : [];
    const foundNums = new Set(existingNums);
    const foundOfficers = new Set();
    let minStart = '';
    let maxEnd = '';

    for (let i = 0; i < files.length; i++) {
        const fd = new FormData();
        fd.append('file_spt_scan', files[i]);
        try {
            const resp = await fetch('api/parse_sfr_spt.php', { method: 'POST', credentials: 'same-origin', body: fd });
            const txt = await resp.text();
            const res = JSON.parse(txt);
            if (res && res.ok && res.data) {
                const d = res.data;
                if (d.spt_number) foundNums.add(d.spt_number);
                if (d.start_date && (!minStart || d.start_date < minStart)) minStart = d.start_date;
                if (d.end_date && (!maxEnd || d.end_date > maxEnd)) maxEnd = d.end_date;
                if (Array.isArray(d.officers)) {
                    d.officers.forEach(o => foundOfficers.add(String(o).split(',')[0].trim().toLowerCase()));
                }
            }
        } catch (e) {
            // Lanjutkan file berikutnya
        }
    }

    const numsArr = Array.from(foundNums);
    if (listEl && numsArr.length > 0) {
        listEl.value = numsArr.join('\n');
        sfrFlashAutoFilled(listEl);
    }
    if (minStart) {
        const sdEl = document.getElementById('inputStartDate');
        if (sdEl) { sdEl.value = minStart; sfrFlashAutoFilled(sdEl); }
    }
    if (maxEnd) {
        const edEl = document.getElementById('inputEndDate');
        if (edEl) { edEl.value = maxEnd; sfrFlashAutoFilled(edEl); }
    }
    if (foundOfficers.size > 0) {
        document.querySelectorAll('.sfr-routine-off-chk').forEach(chk => {
            const valBase = String(chk.value || '').split(',')[0].trim().toLowerCase();
            for (const tn of foundOfficers) {
                if (valBase.includes(tn) || tn.includes(valBase)) {
                    chk.checked = true;
                    break;
                }
            }
        });
        updateSfrRoutineOffCount();
    }

    if (stEl) {
        stEl.innerHTML = '<span class="text-success fw-semibold"><i class="fa-solid fa-circle-check me-1"></i><strong>' + files.length + ' file SPT mingguan</strong> siap dilampirkan ke tab <strong>5. SPT</strong>' + (numsArr.length > 0 ? ' (' + numsArr.length + ' Nomor SPT terdata)' : '') + '.</span>';
    }
}

function toggleTransportableSiteStatus(siteKey) {
    const sel = document.getElementById('transStatus_' + siteKey);
    const issueWrap = document.getElementById('transIssueWrap_' + siteKey);
    const card = document.getElementById('transSiteCard_' + siteKey);
    if (!sel) return;
    const isKendala = (sel.value === 'kendala');
    if (issueWrap) issueWrap.style.display = isKendala ? 'block' : 'none';
    if (card) {
        card.style.borderColor = isKendala ? '#FCA5A5' : '';
        card.style.backgroundColor = isKendala ? '#FEF2F2' : '#FFFFFF';
    }
    if (typeof sfrFboSyncTransportableSiteTabs === 'function') {
        sfrFboSyncTransportableSiteTabs();
    }
}

function toggleTransportableSiteLoc(siteKey) {
    ['transLoc_', 'transLat_', 'transLng_'].forEach(prefix => {
        const el = document.getElementById(prefix + siteKey);
        if (!el) return;
        const wasReadOnly = el.readOnly;
        el.readOnly = !wasReadOnly;
        el.classList.toggle('bg-light', !wasReadOnly);
    });
}

function sfrFlashAutoFilled(el) {
    if (!el) return;
    el.style.transition = 'box-shadow 0.25s ease, border-color 0.25s ease';
    el.style.borderColor = '#10B981';
    el.style.boxShadow = '0 0 0 3px rgba(16, 185, 129, 0.18)';
    setTimeout(() => {
        el.style.borderColor = '';
        el.style.boxShadow = '';
    }, 1800);
}

async function parseUploadedSfrSpt(inputEl) {
    const statusEl = document.getElementById('sptParseStatus');
    if (!inputEl || !inputEl.files || !inputEl.files[0]) return;
    const file = inputEl.files[0];

    if (statusEl) {
        statusEl.innerHTML = '<span class="text-primary fw-semibold"><i class="fa-solid fa-spinner fa-spin me-1"></i> Membaca isi file SPT <strong>' + file.name + '</strong>...</span>';
    }

    const fd = new FormData();
    fd.append('file_spt_scan', file);

    try {
        const resp = await fetch('api/parse_sfr_spt.php', {
            method: 'POST',
            credentials: 'same-origin',
            body: fd
        });
        const rawRespText = await resp.text();
        let res = null;
        try {
            res = JSON.parse(rawRespText);
        } catch (parseErr) {
            throw new Error('Respons server tidak valid saat membaca SPT (HTTP ' + resp.status + '). File tetap terlampir ke formulir, silakan isi kolom di bawah secara manual.');
        }
        if (!res || !res.ok) {
            throw new Error((res && res.error) ? res.error : 'Gagal membaca file SPT.');
        }

        const d = res.data || {};
        const appliedLabels = [];
        const applyField = (id, val, label) => {
            if (!val) return;
            const el = document.getElementById(id);
            if (el) {
                el.value = val;
                sfrFlashAutoFilled(el);
                if (label) appliedLabels.push(label);
            }
        };

        applyField('inputSptNumber', d.spt_number, 'Nomor SPT');
        applyField('inputSptDate', d.spt_date, 'Tanggal SPT');
        applyField('inputActivityName', d.activity_name, 'Agenda');
        applyField('inputKabKota', d.kab_kota, 'Kab/Kota');
        if (d.kab_kota) {
            const ptEl = document.getElementById('inputMonitoringPoint');
            if (ptEl && !ptEl.value.trim()) {
                ptEl.value = d.kab_kota;
                sfrFlashAutoFilled(ptEl);
            }
        }
        applyField('inputStartDate', d.start_date, 'Tgl Mulai');
        applyField('inputEndDate', d.end_date, 'Tgl Selesai');

        // Auto-pilih anggota tim jika ditemukan di teks SPT
        if (Array.isArray(d.officers) && d.officers.length > 0) {
            const selIds = ['inputOfficerLeader', 'inputOfficer2', 'inputOfficer3', 'inputOfficer4', 'inputOfficer5', 'inputOfficer6'];
            let matchedOff = 0;
            selIds.forEach((selId, idx) => {
                const sel = document.getElementById(selId);
                if (!sel) return;
                if (!d.officers[idx]) {
                    if (idx > 0) sel.selectedIndex = 0;
                    return;
                }
                const targetName = String(d.officers[idx]).split(',')[0].trim().toLowerCase();
                for (let i = 0; i < sel.options.length; i++) {
                    if (sel.options[i].text.toLowerCase().includes(targetName)) {
                        sel.selectedIndex = i;
                        sfrFlashAutoFilled(sel);
                        matchedOff++;
                        break;
                    }
                }
            });
            if (matchedOff > 0) appliedLabels.push(matchedOff + ' Petugas');
        }

        if (statusEl) {
            if (appliedLabels.length > 0) {
                statusEl.innerHTML = '<span class="text-success fw-semibold"><i class="fa-solid fa-circle-check me-1"></i>Berhasil membaca SPT (<strong>' + appliedLabels.join(', ') + '</strong>). Periksa kembali bila ada yang perlu disesuaikan.</span>';
            } else {
                statusEl.innerHTML = '<span class="text-warning fw-semibold"><i class="fa-solid fa-triangle-exclamation me-1"></i>File SPT berhasil dilampirkan (akan tampil di tab <strong>5. SPT</strong>), namun dokumen berupa scan gambar tanpa teks. Silakan lengkapi kolom di bawah secara manual.</span>';
            }
        }
    } catch (err) {
        if (statusEl) {
            statusEl.innerHTML = '<span class="text-danger"><i class="fa-solid fa-circle-exclamation me-1"></i>' + (err.message || 'Gagal membaca SPT.') + '</span>';
        }
    }
}

function autoFillSptData(jsonStr) {
    if (!jsonStr) return;
    try {
        const sch = JSON.parse(jsonStr);
        const setVal = (id, v) => { const el = document.getElementById(id); if (el) el.value = v || ''; };
        setVal('inputSptNumber', sch.spt_number);
        setVal('inputSptDate', sch.spt_date);
        setVal('inputActivityName', sch.title || 'Pemantauan Spektrum Frekuensi Radio dan APT');
        setVal('inputKabKota', sch.location);
        setVal('inputMonitoringPoint', sch.location);
        setVal('inputStartDate', sch.start_date);
        setVal('inputEndDate', sch.end_date);

        if (sch.member_names) {
            const members = sch.member_names.split(',').map(s => s.trim()).filter(Boolean);
            const selIds = ['inputOfficerLeader', 'inputOfficer2', 'inputOfficer3', 'inputOfficer4', 'inputOfficer5', 'inputOfficer6'];
            selIds.forEach((selId, idx) => {
                const sel = document.getElementById(selId);
                if (!sel) return;
                if (!members[idx]) {
                    if (idx > 0) sel.selectedIndex = 0;
                    return;
                }
                const targetName = members[idx].toLowerCase();
                for (let i = 0; i < sel.options.length; i++) {
                    if (sel.options[i].text.toLowerCase().includes(targetName)) {
                        sel.selectedIndex = i;
                        break;
                    }
                }
            });
        }
    } catch (e) {
        console.error('Error parsing SPT JSON', e);
    }
}

function recalcSfrFormFbo(skipSiteSync) {
    const inputs = document.querySelectorAll('.sfr-fbo-input');
    if (!inputs.length) return;
    let totBw = 0;
    let totOcc = 0;
    inputs.forEach(inp => {
        const bw = parseFloat(inp.dataset.bw || '0') || 0;
        let pct = parseFloat(inp.value);
        if (isNaN(pct) || pct < 0) pct = 0;
        if (pct > 100) pct = 100;
        const occ = (pct / 100) * bw;
        totBw += bw;
        totOcc += occ;
        const cell = inp.closest('tr') ? inp.closest('tr').querySelector('.sfr-fbo-occ-cell') : null;
        if (cell) cell.textContent = occ.toFixed(3);
        const disp = inp.closest('tr') ? inp.closest('tr').querySelector('.sfr-fbo-pct-display') : null;
        if (disp) disp.textContent = pct.toFixed(2).replace('.', ',') + '%';
    });
    const avgPct = totBw > 0 ? (totOcc / totBw) * 100 : 0;
    const elBw = document.getElementById('sfrFboTotBw');
    const elAvg = document.getElementById('sfrFboAvgPct');
    const elOcc = document.getElementById('sfrFboTotOcc');
    if (elBw) elBw.textContent = totBw.toFixed(1) + ' MHz';
    if (elAvg) elAvg.textContent = avgPct.toFixed(2) + '%';
    if (elOcc) elOcc.textContent = totOcc.toFixed(3) + ' MHz';
    if (!skipSiteSync && typeof sfrFboSyncCurrentTableToSiteState === 'function') {
        sfrFboSyncCurrentTableToSiteState();
    }
}

function resetSfrFboDefaults() {
    document.querySelectorAll('.sfr-fbo-input').forEach(inp => {
        if (inp.dataset.default !== undefined) inp.value = inp.dataset.default;
    });
    recalcSfrFormFbo();
}

function autoFillReportBuilderSpt(jsonStr) {
    if (!jsonStr) return;
    try {
        const sch = JSON.parse(jsonStr);
        document.getElementById('repBldSptNum').value = sch.spt_number || '';
        document.getElementById('repBldTitle').value = 'Laporan Hasil ' + (sch.title || 'Pemantauan Spektrum Frekuensi Radio');
        document.getElementById('repBldLoc').value = sch.location || '';
        document.getElementById('repBldStDate').value = sch.start_date || '';
        document.getElementById('repBldEnDate').value = sch.end_date || '';
    } catch (e) {
        console.error('Error parsing SPT JSON for Report Builder', e);
    }
}

function toggleSelectAllStations() {
    const checks = document.querySelectorAll('.station-check-item');
    const allChecked = Array.from(checks).every(c => c.checked);
    checks.forEach(c => c.checked = !allChecked);
}

function calculateOffset() {
    const authVal = parseFloat(document.getElementById('authFreqInput').value);
    const measVal = parseFloat(document.getElementById('measFreqInput').value);
    const offsetInput = document.getElementById('offsetResult');
    const compSelect = document.getElementById('complianceSelect');
    const summaryInput = document.getElementById('hiddenFreqSummary');

    if (!isNaN(measVal)) summaryInput.value = measVal + ' MHz';

    if (!isNaN(authVal) && !isNaN(measVal)) {
        const diffMHz = measVal - authVal;
        const diffHz = Math.round(diffMHz * 1000000);

        if (Math.abs(diffHz) === 0) {
            offsetInput.value = '0 Hz (Tepat)';
            offsetInput.className = 'form-control font-monospace bg-light fw-bold text-success';
        } else if (Math.abs(diffHz) <= 2500) {
            offsetInput.value = (diffHz > 0 ? '+' : '') + diffHz + ' Hz (Memenuhi Toleransi)';
            offsetInput.className = 'form-control font-monospace bg-light fw-bold text-success';
        } else {
            const diffKhz = (diffHz / 1000).toFixed(2);
            offsetInput.value = (diffKhz > 0 ? '+' : '') + diffKhz + ' kHz (Melebihi Toleransi SDPPI)';
            offsetInput.className = 'form-control font-monospace bg-light fw-bold text-danger';
            if (compSelect.value === 'Sesuai ISR') compSelect.value = 'Tidak Sesuai Parameter ISR';
        }
    } else {
        offsetInput.value = '';
    }
}

function submitSfrForm(type) {
    if (typeof sfrFboSyncCurrentTableToSiteState === 'function') {
        sfrFboSyncCurrentTableToSiteState();
    }
    document.getElementById('sfrSubmitType').value = type;
    const form = document.getElementById('sfrForm');
    if (form.checkValidity()) form.submit();
    else form.reportValidity();
}

function resetSfrForm() {
    if (confirm('Kosongkan isi formulir penyusunan draft laporan SFR?')) {
        document.getElementById('sfrForm').reset();
        resetSfrFboDefaults();
    }
}

function applySfrTableFilters() {
    const compFilter = document.getElementById('filterCompliance').value.toLowerCase();
    const regFilter = document.getElementById('filterRegion').value.toLowerCase();
    const statusFilter = document.getElementById('filterStatus').value.toLowerCase();
    const searchVal = document.getElementById('searchSfrTable').value.toLowerCase();

    const rows = document.querySelectorAll('#sfrDataTable tbody tr');
    rows.forEach(function(row) {
        const comp = (row.getAttribute('data-compliance') || '').toLowerCase();
        const loc = (row.getAttribute('data-location') || '').toLowerCase();
        const status = (row.getAttribute('data-status') || '').toLowerCase();
        const text = row.textContent.toLowerCase();

        const matchComp = !compFilter || comp.includes(compFilter);
        const matchReg = !regFilter || loc.includes(regFilter);
        const matchStatus = !statusFilter || status === statusFilter;
        const matchSearch = !searchVal || text.includes(searchVal);

        row.style.display = (matchComp && matchReg && matchStatus && matchSearch) ? '' : 'none';
    });
}

function showSfrDetailModal(report) {
    currentModalReport = report;
    let tech = {};
    try {
        tech = typeof report.technical_data === 'string' ? JSON.parse(report.technical_data) : (report.technical_data || {});
    } catch (e) { tech = {}; }

    document.getElementById('modalSfrTitle').textContent = report.title || report.target_name;
    document.getElementById('modalSfrCode').textContent = 'Kode Laporan: ' + report.report_code + ' | Tanggal: ' + report.date_monitored;
    document.getElementById('modalBtnFullReport').href = 'report_detail.php?id=' + report.id;

    const modalBody = document.getElementById('modalSfrBody');
    modalBody.innerHTML = `
        <div class="row g-3">
            <div class="col-md-6">
                <div class="p-3 bg-light rounded-3 h-100 border">
                    <h6 class="fw-bold text-primary mb-2 fs-12 text-uppercase"><i class="fa-solid fa-building me-1"></i> Identitas Stasiun & Lokasi</h6>
                    <div class="fs-13 mb-1"><strong>Nama Target:</strong> ${report.target_name}</div>
                    <div class="fs-12 text-muted mb-1"><strong>Dinas:</strong> ${tech.service_type || 'Land Mobile Radio'}</div>
                    <div class="fs-12 text-muted mb-1"><strong>Call Sign:</strong> ${tech.call_sign || '-'}</div>
                    <div class="fs-12 text-muted mb-1"><strong>Lokasi:</strong> ${report.location}</div>
                    <div class="fs-12 font-monospace text-muted"><strong>Koordinat:</strong> ${report.latitude}, ${report.longitude}</div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="p-3 bg-light rounded-3 h-100 border">
                    <h6 class="fw-bold text-primary mb-2 fs-12 text-uppercase"><i class="fa-solid fa-stamp me-1"></i> Perizinan (ISR)</h6>
                    <div class="fs-13 mb-1"><strong>Nomor ISR:</strong> <span class="font-monospace text-primary fw-bold">${tech.isr_number || '-'}</span></div>
                    <div class="fs-12 text-muted mb-1"><strong>Masa Berlaku:</strong> ${tech.isr_expiry || '-'}</div>
                    <div class="fs-12 mb-1">
                        <strong>Kepatuhan:</strong> 
                        <span class="badge ${tech.compliance_status === 'Sesuai ISR' ? 'badge-sfr-compliant' : (tech.compliance_status?.includes('Tanpa ISR') ? 'badge-sfr-ilegal' : 'badge-sfr-partek')} rounded-pill px-2 py-0.5">${tech.compliance_status || 'Sesuai ISR'}</span>
                    </div>
                    <div class="fs-12 text-muted"><strong>SPT:</strong> ${tech.spt_data?.spt_number || '-'}</div>
                </div>
            </div>
            <div class="col-12">
                <div class="card border mb-0">
                    <div class="card-header bg-light py-2">
                        <h6 class="fw-bold text-dark mb-0 fs-12 text-uppercase"><i class="fa-solid fa-sliders me-1"></i> Hasil Pengukuran Parameter Teknis Spektrum</h6>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm mb-0 fs-12">
                            <thead class="bg-light">
                                <tr>
                                    <th>Parameter Teknis</th>
                                    <th>Data Izin (ISR)</th>
                                    <th>Hasil Pengukuran</th>
                                    <th>Keterangan / Evaluasi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td class="fw-bold">Frekuensi Radio</td>
                                    <td class="font-monospace">${tech.authorized_freq || report.frequency}</td>
                                    <td class="font-monospace text-primary fw-bold">${tech.measured_freq || report.frequency}</td>
                                    <td>Offset: <strong class="${tech.frequency_offset?.includes('Melebihi') ? 'text-danger' : 'text-success'}">${tech.frequency_offset || '0 Hz'}</strong></td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Bandwidth / OBW</td>
                                    <td>${tech.bandwidth || '12.5 kHz'}</td>
                                    <td>${tech.obw_measured ? tech.obw_measured : tech.bandwidth}</td>
                                    <td>${tech.obw_measured ? 'Memenuhi Mask Emisi' : 'Sesuai Standar'}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Kuat Medan (Field Strength)</td>
                                    <td>Standar Wilayah</td>
                                    <td class="fw-bold text-success">${tech.field_strength || '-'}</td>
                                    <td>Level Daya: ${tech.signal_level || '-'}</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Daya Pancar / Mode Emisi</td>
                                    <td>${tech.power_output || '-'}</td>
                                    <td>${tech.emission_mode || '11K0F3E'}</td>
                                    <td>Spurious: ${tech.spurious_emission || '-60 dBc'}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            ${tech.recommendation ? `
                <div class="col-12">
                    <div class="alert alert-info border mb-0 p-2.5 fs-12">
                        <strong><i class="fa-solid fa-lightbulb me-1"></i> Catatan & Rekomendasi Petugas:</strong><br>
                        ${tech.recommendation}
                    </div>
                </div>
            ` : ''}
        </div>
    `;

    const myModal = new bootstrap.Modal(document.getElementById('sfrDetailModal'));
    myModal.show();
}

function printSfrDetailReport() {
    if (!currentModalReport) return;
    const printUrl = 'report_detail.php?id=' + currentModalReport.id + '&action=print';
    window.open(printUrl, '_blank');
}

function previewGeneratedReport(rep) {
    let content = {};
    try {
        content = typeof rep.content_json === 'string' ? JSON.parse(rep.content_json) : (rep.content_json || {});
    } catch(e) { content = {}; }

    document.getElementById('prevRepTitle').textContent = rep.report_title;
    document.getElementById('prevRepMeta').textContent = 'SPT: ' + rep.spt_number + ' | Nota Dinas: ' + rep.nota_dinas_number;
    document.getElementById('prevRepPrintLink').href = 'sfr_report_print.php?id=' + rep.id;

    const bodyEl = document.getElementById('prevRepBody');
    bodyEl.innerHTML = `
        <div class="report-doc-card">
            <div class="report-section-title"><i class="fa-solid fa-envelope me-1.5"></i> Ringkasan Nota Dinas Katim</div>
            <table class="table table-sm table-bordered fs-12 mb-3">
                <tr><th style="width: 140px;">Nomor Nota Dinas</th><td>${rep.nota_dinas_number}</td></tr>
                <tr><th>Tanggal</th><td>${rep.nota_dinas_date}</td></tr>
                <tr><th>Kepada</th><td>Yth. Kepala Balai Monitor SFR Kelas I Samarinda (${rep.kabalmon_name})</td></tr>
                <tr><th>Dari</th><td>Ketua Tim Kerja Monitoring dan Penertiban (${rep.leader_name})</td></tr>
                <tr><th>Hal</th><td>${rep.report_title} di ${rep.location}</td></tr>
            </table>

            <div class="report-section-title"><i class="fa-solid fa-book me-1.5"></i> Ringkasan Bab I s.d. IV Buku Laporan</div>
            <div class="mb-2"><strong>1. Latar Belakang:</strong><p class="text-muted fs-12 mb-2">${content.latar_belakang || '-'}</p></div>
            <div class="mb-2"><strong>2. Pelaksanaan:</strong><p class="text-muted fs-12 mb-2">${content.pelaksanaan || '-'}</p></div>
            <div class="mb-2"><strong>3. Hasil Pemantauan:</strong><p class="text-muted fs-12 mb-2">${content.hasil_monitoring || '-'}</p></div>
            <div class="mb-2"><strong>4. Kesimpulan:</strong><p class="text-muted fs-12 mb-2">${content.kesimpulan || '-'}</p></div>
            <div><strong>5. Saran / Rekomendasi:</strong><p class="text-muted fs-12 mb-0">${content.saran || '-'}</p></div>
        </div>
    `;

    const modal = new bootstrap.Modal(document.getElementById('modalPreviewReport'));
    modal.show();
}

// ============================================================
// TARGET ISR TERMONITOR — FILTERING, PAGINASI, & EKSPOR CSV
// ============================================================
let tisrCurrentPage = 1;
let tisrActiveStatus = 'all';
let tisrFilteredCache = [];
let sfrPivotMetric = 'total'; // 'total' | 'granted' | 'canceled'

function shortSfrDinasLabel(dinas) {
    const s = String(dinas || '').trim();
    const u = s.toUpperCase();
    if (u.includes('LAND MOBILE') && u.includes('PRIVATE')) return 'LM Private';
    if (u.includes('LAND MOBILE') && u.includes('PUBLIC')) return 'LM Public';
    if (u.includes('LAND MOBILE')) return 'Land Mobile';
    if (u.includes('BROADCAST')) return 'Broadcast';
    if (u.includes('FIXED')) return 'Fixed';
    if (u.includes('MARITIME')) return 'Maritime';
    if (u.includes('AERO')) return 'Aero';
    if (u.includes('OTHER')) return 'Other';
    if (u.includes('SATELLITE')) return 'Satellite';
    return s.length > 14 ? s.slice(0, 13) + '…' : s;
}

function setSfrPivotMetric(metric) {
    sfrPivotMetric = metric || 'total';
    document.querySelectorAll('.sfr-pivot-metric-btn').forEach(function(btn) {
        btn.classList.toggle('is-active', btn.getAttribute('data-metric') === sfrPivotMetric);
    });
    renderSfrTargetPivot();
}

function renderSfrTargetPivot() {
    const thead = document.getElementById('sfrPivotHead');
    const tbody = document.getElementById('sfrPivotBody');
    const rows = window.sfrSimsPivotRows || [];
    if (!thead || !tbody) return;

    const matrix = {};
    const dinasTotals = {};
    let grandTotal = 0;

    rows.forEach(function(r) {
        const val = sfrPivotMetric === 'granted'
            ? Number(r.granted || 0)
            : (sfrPivotMetric === 'canceled' ? Number(r.canceled || 0) : Number(r.total || 0));
        if (val <= 0) return;

        const city = r.city || 'Lainnya';
        const dinas = r.service || 'Lainnya';
        if (!matrix[city]) matrix[city] = { _total: 0 };
        matrix[city][dinas] = (matrix[city][dinas] || 0) + val;
        matrix[city]._total += val;
        dinasTotals[dinas] = (dinasTotals[dinas] || 0) + val;
        grandTotal += val;
    });

    const activeDinas = Object.keys(dinasTotals).sort(function(a, b) {
        return (dinasTotals[b] || 0) - (dinasTotals[a] || 0);
    });
    const cityNames = Object.keys(matrix).sort(function(a, b) {
        return (matrix[b]._total || 0) - (matrix[a]._total || 0);
    });

    let headHtml = '<tr><th class="ps-3">Kab / Kota</th>';
    activeDinas.forEach(function(d) {
        headHtml += `<th class="text-end" title="${escapeTisrHtml(d)}">${escapeTisrHtml(shortSfrDinasLabel(d))}</th>`;
    });
    headHtml += '<th class="text-end pe-3">Total</th></tr>';
    thead.innerHTML = headHtml;

    if (cityNames.length === 0) {
        tbody.innerHTML = `<tr><td colspan="${activeDinas.length + 2}" class="text-center text-muted py-4">Tidak ada data SIMS untuk status ini.</td></tr>`;
        return;
    }

    let bodyHtml = '';
    cityNames.forEach(function(city) {
        const safeCityJs = escapeTisrHtml(city).replace(/'/g, "\\'");
        bodyHtml += `<tr><td class="ps-3"><button type="button" class="sfr-pivot-city-btn" onclick="selectSfrMapCity('${safeCityJs}'); setTargetIsrCityChip('${safeCityJs}');">${escapeTisrHtml(city)}</button></td>`;
        activeDinas.forEach(function(d) {
            const v = matrix[city][d] || 0;
            bodyHtml += `<td class="text-end font-monospace ${v ? '' : 'opacity-25'}">${v ? v.toLocaleString('id-ID') : '–'}</td>`;
        });
        bodyHtml += `<td class="text-end pe-3 fw-bold font-monospace">${matrix[city]._total.toLocaleString('id-ID')}</td></tr>`;
    });

    bodyHtml += '<tr class="sfr-pivot-total"><td class="ps-3 fw-bold">Grand Total</td>';
    activeDinas.forEach(function(d) {
        bodyHtml += `<td class="text-end fw-bold font-monospace">${(dinasTotals[d] || 0).toLocaleString('id-ID')}</td>`;
    });
    bodyHtml += `<td class="text-end pe-3 fw-bold font-monospace">${grandTotal.toLocaleString('id-ID')}</td></tr>`;
    tbody.innerHTML = bodyHtml;
}

function escapeTisrHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function initTargetIsrTable() {
    if (typeof window.mrUnwrapNativeSelects === 'function') {
        window.mrUnwrapNativeSelects();
        setTimeout(window.mrUnwrapNativeSelects, 250);
    }
    if (typeof sfrTargetIsrRows === 'undefined') return;
    renderSfrTargetPivot();
    if (!document.getElementById('tisrTableBody')) return;
    filterTargetIsrTable(true);
}

function syncTargetIsrChipStates() {
    const selectedCity = document.getElementById('tisrFilterCity')?.value || '';
    const selectedDinas = document.getElementById('tisrFilterDinas')?.value || '';

    document.querySelectorAll('.tisr-city-chip').forEach(function(el) {
        el.classList.toggle('active', el.getAttribute('data-city') === selectedCity && selectedCity !== '');
    });
    document.querySelectorAll('.tisr-dinas-chip').forEach(function(el) {
        el.classList.toggle('active', el.getAttribute('data-dinas') === selectedDinas && selectedDinas !== '');
    });
    document.querySelectorAll('[data-tisr-status]').forEach(function(btn) {
        btn.classList.toggle('active', btn.getAttribute('data-tisr-status') === tisrActiveStatus);
    });
}

function setTargetIsrStatusFilter(status) {
    tisrActiveStatus = status || 'all';
    syncTargetIsrChipStates();
    filterTargetIsrTable(true);
}

function setTargetIsrCityChip(city) {
    const citySel = document.getElementById('tisrFilterCity');
    if (citySel) {
        citySel.value = (citySel.value === city) ? '' : city;
    }
    syncTargetIsrChipStates();
    filterTargetIsrTable(true);
}

function setTargetIsrDinasChip(dinas) {
    const dinasSel = document.getElementById('tisrFilterDinas');
    if (dinasSel) {
        dinasSel.value = (dinasSel.value === dinas) ? '' : dinas;
    }
    syncTargetIsrChipStates();
    filterTargetIsrTable(true);
}

function resetTargetIsrFilters() {
    const qEl = document.getElementById('tisrSearchInput');
    const cEl = document.getElementById('tisrFilterCity');
    const dEl = document.getElementById('tisrFilterDinas');
    if (qEl) qEl.value = '';
    if (cEl) cEl.value = '';
    if (dEl) dEl.value = '';
    tisrActiveStatus = 'all';
    syncTargetIsrChipStates();
    filterTargetIsrTable(true);
}

function setTargetIsrPage(page) {
    tisrCurrentPage = Math.max(1, page);
    renderTargetIsrRows();
}

function filterTargetIsrTable(resetPage) {
    if (typeof syncSfrSelectHighlight === 'function') syncSfrSelectHighlight();
    if (typeof sfrTargetIsrRows === 'undefined') return;
    if (resetPage) tisrCurrentPage = 1;

    const q = (document.getElementById('tisrSearchInput')?.value || '').trim().toLowerCase();
    const city = document.getElementById('tisrFilterCity')?.value || '';
    const dinas = document.getElementById('tisrFilterDinas')?.value || '';

    syncTargetIsrChipStates();

    tisrFilteredCache = sfrTargetIsrRows.filter(function(r) {
        if (city && r.c !== city) return false;
        if (dinas && r.d !== dinas) return false;
        if (tisrActiveStatus !== 'all' && r.t !== tisrActiveStatus) return false;
        if (q) {
            const hay = (r.cl + ' ' + r.c + ' ' + r.d + ' ' + r.f + ' ' + r.p).toLowerCase();
            if (hay.indexOf(q) === -1) return false;
        }
        return true;
    });

    renderTargetIsrRows();
}

function renderTargetIsrRows() {
    const tbody = document.getElementById('tisrTableBody');
    const infoEl = document.getElementById('tisrResultInfo');
    const pagEl = document.getElementById('tisrPagination');
    if (!tbody) return;

    const pageSize = parseInt(document.getElementById('tisrPageSize')?.value || '25', 10) || 25;
    const total = tisrFilteredCache.length;
    const totalPages = Math.max(1, Math.ceil(total / pageSize));
    if (tisrCurrentPage > totalPages) tisrCurrentPage = totalPages;

    const startIdx = (tisrCurrentPage - 1) * pageSize;
    const slice = tisrFilteredCache.slice(startIdx, startIdx + pageSize);

    if (slice.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" class="text-center py-4 text-muted">Tidak ada data Target ISR yang sesuai dengan filter saat ini.</td></tr>';
    } else {
        tbody.innerHTML = slice.map(function(r, idx) {
            const no = startIdx + idx + 1;
            const isV = r.t === 'v';
            const badge = isV
                ? '<span class="sfr-status-pill is-v"><i class="fa-solid fa-check"></i> Termonitor (v)</span>'
                : '<span class="sfr-status-pill is-x"><i class="fa-solid fa-xmark"></i> Belum (x)</span>';

            return `<tr>
                <td class="text-center font-monospace text-muted">${no}</td>
                <td class="fw-semibold">${escapeTisrHtml(r.c)}</td>
                <td>${escapeTisrHtml(r.d)}</td>
                <td class="sfr-tisr-client-cell fw-semibold">${escapeTisrHtml(r.cl)}</td>
                <td class="text-center">${badge}</td>
                <td class="text-end font-monospace">${escapeTisrHtml(r.f || '-')}</td>
                <td class="text-end font-monospace">${escapeTisrHtml(r.p || '-')}</td>
            </tr>`;
        }).join('');
    }

    if (infoEl) {
        const showFrom = total === 0 ? 0 : startIdx + 1;
        const showTo = Math.min(total, startIdx + pageSize);
        infoEl.textContent = `Menampilkan ${showFrom.toLocaleString('id-ID')}–${showTo.toLocaleString('id-ID')} dari ${total.toLocaleString('id-ID')} target ISR`;
    }

    if (pagEl) {
        if (totalPages <= 1) {
            pagEl.innerHTML = '';
            return;
        }
        let html = `<li class="page-item ${tisrCurrentPage === 1 ? 'disabled' : ''}">
            <a class="page-link" href="javascript:void(0)" onclick="setTargetIsrPage(${tisrCurrentPage - 1})">&laquo;</a>
        </li>`;

        const winStart = Math.max(1, tisrCurrentPage - 2);
        const winEnd = Math.min(totalPages, tisrCurrentPage + 2);
        if (winStart > 1) {
            html += `<li class="page-item"><a class="page-link" href="javascript:void(0)" onclick="setTargetIsrPage(1)">1</a></li>`;
            if (winStart > 2) html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
        }
        for (let p = winStart; p <= winEnd; p++) {
            html += `<li class="page-item ${p === tisrCurrentPage ? 'active' : ''}">
                <a class="page-link" href="javascript:void(0)" onclick="setTargetIsrPage(${p})">${p}</a>
            </li>`;
        }
        if (winEnd < totalPages) {
            if (winEnd < totalPages - 1) html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
            html += `<li class="page-item"><a class="page-link" href="javascript:void(0)" onclick="setTargetIsrPage(${totalPages})">${totalPages}</a></li>`;
        }

        html += `<li class="page-item ${tisrCurrentPage === totalPages ? 'disabled' : ''}">
            <a class="page-link" href="javascript:void(0)" onclick="setTargetIsrPage(${tisrCurrentPage + 1})">&raquo;</a>
        </li>`;
        pagEl.innerHTML = html;
    }
}

function exportTargetIsrCsv() {
    const rows = tisrFilteredCache.length ? tisrFilteredCache : (typeof sfrTargetIsrRows !== 'undefined' ? sfrTargetIsrRows : []);
    if (!rows.length) return;
    const esc = (v) => '"' + String(v ?? '').replace(/"/g, '""') + '"';
    const lines = [['No', 'Kab/Kota', 'Dinas', 'Client', 'Termonitor', 'Freq (MHz)', 'Freq Pair (MHz)'].map(esc).join(',')];
    rows.forEach(function(r, idx) {
        lines.push([idx + 1, r.c, r.d, r.cl, r.t, r.f, r.p].map(esc).join(','));
    });
    const blob = new Blob(["\uFEFF" + lines.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'target_isr_termonitor_filtered.csv';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);
}

// ============================================================
// CAPAIAN AKUMULATIF SFR — GRAFIK & DIAGRAM APEXCHARTS
// ============================================================
let sfrAkumChartInstances = [];
let sfrAkumChartIsr = null;
let sfrAkumChartPita = null;
let sfrAkumChartUsers = null;
let sfrAkumFadeTimer = null;

function initSfrAkumulatifCharts() {
    if (typeof ApexCharts === 'undefined') return;

    sfrAkumChartInstances.forEach(function(inst) {
        try { inst.destroy(); } catch (e) {}
    });
    sfrAkumChartInstances = [];
    sfrAkumChartIsr = null;
    sfrAkumChartPita = null;
    sfrAkumChartUsers = null;

    const isDark = document.body.getAttribute('data-theme-version') === 'dark';
    const inkColor = isDark ? '#E2E8F0' : '#334155';

    // 1. Diagram Kolom Ringkas Target ISR (60% dari File Target) vs Termonitor vs Total ISR
    const isrEl = document.getElementById('chartAkumIsrRealisasi');
    if (isrEl) {
        const isrD = (typeof sfrAkumIsrChartData !== 'undefined') ? sfrAkumIsrChartData : { target60: 1312, termonitor: 1913, total: 2186 };
        const isrMax = Math.max(100, Math.ceil(Math.max(isrD.target60, isrD.termonitor, isrD.total) * 1.24));
        const c1 = new ApexCharts(isrEl, {
            series: [{
                name: 'Jumlah ISR',
                data: [isrD.target60, isrD.termonitor, isrD.total]
            }],
            chart: {
                type: 'bar',
                height: 88,
                sparkline: { enabled: true },
                background: 'transparent',
                fontFamily: 'Plus Jakarta Sans, sans-serif',
                animations: { enabled: true, speed: 220 }
            },
            plotOptions: {
                bar: {
                    horizontal: false,
                    distributed: true,
                    columnWidth: '58%',
                    borderRadius: 5,
                    dataLabels: { position: 'top' }
                }
            },
            colors: ['#F59E0B', '#2563EB', '#10B981'],
            dataLabels: {
                enabled: true,
                offsetY: -15,
                style: { fontSize: '10px', fontWeight: 700, colors: [inkColor] },
                formatter: function(val) { return val.toLocaleString('id-ID'); }
            },
            xaxis: {
                categories: ['Target 60%', 'Termonitor', 'Total ISR']
            },
            yaxis: { max: isrMax },
            tooltip: {
                theme: isDark ? 'dark' : 'light',
                x: { show: true },
                y: { formatter: function(val) { return val.toLocaleString('id-ID') + ' ISR'; } }
            }
        });
        c1.render();
        sfrAkumChartIsr = c1;
        sfrAkumChartInstances.push(c1);
    }

    // 2. Radial Gauge 15 Pita Frekuensi Radio (OCC Capaian Bulanan)
    const pitaEl = document.getElementById('chartAkumPitaRadial');
    if (pitaEl) {
        const pitaD = (typeof sfrAkumPitaChartData !== 'undefined') ? sfrAkumPitaChartData : { pct: 100, occCities: 10, pitaCount: 15 };
        const pitaColor = pitaD.pct >= 100 ? '#10B981' : (pitaD.pct > 0 ? '#2563EB' : '#94A3B8');
        const c2 = new ApexCharts(pitaEl, {
            series: [pitaD.pct],
            chart: {
                type: 'radialBar',
                height: 102,
                sparkline: { enabled: true },
                background: 'transparent',
                animations: { enabled: true, speed: 220 }
            },
            plotOptions: {
                radialBar: {
                    hollow: { size: '60%' },
                    track: { background: isDark ? '#262A36' : '#E2E8F0' },
                    dataLabels: {
                        name: { show: false },
                        value: {
                            offsetY: 5,
                            fontSize: '15px',
                            fontWeight: 800,
                            color: inkColor,
                            formatter: function() { return (sfrAkumPitaChartData ? sfrAkumPitaChartData.pitaCount : pitaD.pitaCount) + ' Pita'; }
                        }
                    }
                }
            },
            colors: [pitaColor],
            labels: [pitaD.pct + '%']
        });
        c2.render();
        sfrAkumChartPita = c2;
        sfrAkumChartInstances.push(c2);
    }

    // 3. Area Chart Pertumbuhan Identifikasi Akumulatif Bulanan (Riil dari Rekap PK)
    const usersEl = document.getElementById('chartAkumPenggunaSpark');
    if (usersEl) {
        const usrD = (typeof sfrAkumPenggunaChartData !== 'undefined' && Array.isArray(sfrAkumPenggunaChartData.values) && sfrAkumPenggunaChartData.values.length)
            ? sfrAkumPenggunaChartData
            : { labels: ['Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Ags', 'Sep', 'Okt', 'Nov'], values: [1300, 3164, 3931, 4127, 4630, 4986, 5178, 5572, 5831, 6100] };
        const sparkVals = usrD.values.length === 1 ? [usrD.values[0], usrD.values[0]] : usrD.values;
        const sparkLbls = usrD.labels.length === 1 ? [usrD.labels[0], usrD.labels[0]] : usrD.labels;
        const c3 = new ApexCharts(usersEl, {
            series: [{
                name: 'Teridentifikasi',
                data: sparkVals
            }],
            chart: {
                type: 'area',
                height: 68,
                sparkline: { enabled: true },
                background: 'transparent',
                animations: { enabled: true, speed: 220 }
            },
            stroke: { curve: 'smooth', width: 2.5 },
            fill: {
                type: 'gradient',
                gradient: { shadeIntensity: 1, opacityFrom: 0.35, opacityTo: 0.04 }
            },
            colors: ['#0EA5E9'],
            xaxis: { categories: sparkLbls },
            tooltip: {
                theme: isDark ? 'dark' : 'light',
                x: { show: true },
                y: {
                    formatter: function(val) { return val.toLocaleString('id-ID') + ' Frekuensi'; }
                }
            }
        });
        c3.render();
        sfrAkumChartUsers = c3;
        sfrAkumChartInstances.push(c3);
    }
}

function updateSfrAkumCardsForMonth(monthNum) {
    if (typeof sfrPkAllMonthsData === 'undefined') return;
    const mKey = (monthNum >= 1 && monthNum <= 12) ? monthNum : 0;
    const d = sfrPkAllMonthsData[mKey] || sfrPkAllMonthsData[0];
    if (!d) return;

    const year = d.year || (typeof sfrMapConfig !== 'undefined' ? sfrMapConfig.year : 2026);
    const rowEl = document.getElementById('sfrAkumCardsRow');

    // Update Dropdown UI & Breadcrumb
    const btnEl = document.getElementById('dropdownMonMonth');
    const btnLbl = document.getElementById('dropdownMonMonthLabel');
    if (btnEl) btnEl.classList.toggle('is-active-month', mKey > 0);
    if (btnLbl) btnLbl.textContent = mKey > 0 ? ('Bulan: ' + d.month_name) : 'Pilih Bulan (Semua)';

    const menuEl = document.getElementById('sfrMonthDropdownMenu');
    if (menuEl) {
        menuEl.querySelectorAll('a[data-month]').forEach(function(a) {
            const isAct = Number(a.getAttribute('data-month')) === mKey;
            a.classList.toggle('active', isAct);
            a.classList.toggle('bg-primary', isAct);
            a.classList.toggle('text-white', isAct);
            const chk = a.querySelector('.sfr-month-check');
            if (chk) chk.classList.toggle('d-none', !isAct);
        });
    }

    // Tutup dropdown otomatis jika terbuka
    if (btnEl && typeof bootstrap !== 'undefined' && bootstrap.Dropdown) {
        try {
            const dd = bootstrap.Dropdown.getInstance(btnEl);
            if (dd) dd.hide();
        } catch (e) {}
    }

    const bcEl = document.getElementById('sfrBreadcrumbPeriod');
    if (bcEl) {
        bcEl.textContent = mKey > 0 ? ('Monitoring SFR (' + d.month_name + ' ' + year + ')') : ('Monitoring SFR (TA ' + year + ')');
    }

    // Sinkronkan URL tanpa reload halaman
    if (window.history && typeof window.history.replaceState === 'function') {
        const params = new URLSearchParams(window.location.search);
        params.set('year', String(year));
        if (mKey > 0) params.set('month', String(mKey));
        else params.delete('month');
        window.history.replaceState(null, '', 'monitoring_spektrum.php?' + params.toString());
    }

    const applyUpdate = function() {
        const filteredCities = (d.pk_cities || []).filter(c => String(c).toLowerCase().indexOf('berau') === -1);
        const pkCntVal = filteredCities.length;
        const pkPctVal = pkCntVal > 0 ? Math.min(100, Math.round((pkCntVal / 9) * 100)) : 0;
        const pkBadgeCls  = pkCntVal >= 9 ? 'bg-success-subtle text-success' : (pkCntVal > 0 ? 'bg-primary-subtle text-primary' : 'bg-secondary-subtle text-secondary');
        const occBadgeCls = d.occ_pct >= 100 ? 'bg-success-subtle text-success' : (d.occ_pct > 0 ? 'bg-primary-subtle text-primary' : 'bg-secondary-subtle text-secondary');
        const isrBadgeCls = d.isr_vs_target_pct >= 100 ? 'bg-success-subtle text-success' : (d.isr_vs_target_pct > 0 ? 'bg-warning-subtle text-warning' : 'bg-secondary-subtle text-secondary');

        // Card 1: Kab/Kota (9 Kab/Kota Kaltim pasca SOTK Baru Agustus 2026)
        const pkBadge = document.getElementById('akumPkBadge');
        if (pkBadge) { pkBadge.className = 'badge rounded-pill ' + pkBadgeCls + ' font-monospace fw-bold fs-10'; pkBadge.textContent = pkCntVal + '/9'; }
        const pkCnt = document.getElementById('akumPkCount');
        if (pkCnt) pkCnt.textContent = String(pkCntVal);
        const pkPctLbl = document.getElementById('akumPkPctLabel');
        if (pkPctLbl) pkPctLbl.textContent = 'Tercapai (' + pkPctVal + '%)';
        const pkBar = document.getElementById('akumPkProgressBar');
        if (pkBar) {
            pkBar.className = 'progress-bar ' + (pkCntVal >= 9 ? 'bg-success' : 'bg-primary');
            pkBar.style.width = pkPctVal + '%';
        }
        const pkList = document.getElementById('akumPkCityList');
        if (pkList) {
            if (!d.has_data) {
                pkList.innerHTML = 'Belum ada rekap bulan <strong>' + escapeGisHtml(d.month_name) + '</strong>. Unggah data ROL untuk rekap otomatis.';
            } else if (filteredCities.length === 0) {
                pkList.innerHTML = 'Belum ada Kab/Kota memenuhi target PK pada <strong>' + escapeGisHtml(d.month_name) + ' ' + year + '</strong>.';
            } else {
                const abbrMap = {
                    'Kutai Kartanegara': 'Kukar',
                    'Kutai Barat': 'Kubar',
                    'Kutai Timur': 'Kutim',
                    'Penajam Paser Utara': 'PPU',
                    'Mahakam Ulu': 'Mahulu'
                };
                const shortList = filteredCities.map(c => {
                    const clean = String(c).replace(/^(Kabupaten|Kab\.|Kota)\s+/i, '').trim();
                    return abbrMap[clean] || clean;
                });
                pkList.innerHTML = escapeGisHtml(shortList.join(', ')) + '.' +
                    '<div class="mt-1 text-muted" style="font-size: 9.5px; line-height: 1.3;">' +
                    '<i class="fa-solid fa-circle-info text-info me-1"></i>Per Agustus 2026, Berau masuk wilayah Kaltara (SOTK baru).</div>';
            }
        }

        // Card 2: Pita SFR
        const occBadge = document.getElementById('akumOccBadge');
        if (occBadge) { occBadge.className = 'badge rounded-pill ' + occBadgeCls + ' font-monospace fw-bold fs-10'; occBadge.textContent = d.occ_pct + '%'; }
        const pitaCnt = d.occ_count > 0 ? (d.max_bands || 15) : 0;
        const occSub = document.getElementById('akumOccSubtitle');
        if (occSub) {
            const occCap = Math.min(9, Number(d.occ_count || 0));
            occSub.innerHTML = occCap > 0
                ? '<strong class="text-primary font-monospace">' + pitaCnt + ' Pita</strong> di <strong class="font-monospace">' + occCap + '/9</strong> Kab/Kota'
                : '<strong class="font-monospace">0/9</strong> Kab/Kota Termonitor (' + escapeGisHtml(d.month_name) + ')';
        }

        // Card 3: ISR Monitor
        const isrBadge = document.getElementById('akumIsrBadge');
        if (isrBadge) { isrBadge.className = 'badge rounded-pill ' + isrBadgeCls + ' font-monospace fw-bold fs-10'; isrBadge.textContent = d.isr_vs_target_pct + '%'; }
        const isrMonEl = document.getElementById('akumIsrTermonitor');
        if (isrMonEl) isrMonEl.textContent = fmtNumId(d.isr_monitored);
        const isrTgtEl = document.getElementById('akumIsrTarget');
        if (isrTgtEl) isrTgtEl.textContent = '/ ' + fmtNumId(d.isr_target) + ' Target';
        const isrSub = document.getElementById('akumIsrSubtitle');
        if (isrSub) isrSub.innerHTML = 'Target 60% &times; ' + fmtNumId(d.isr_total) + ' ISR';

        // Card 4: Pengguna
        const uBadge = document.getElementById('akumUserMonthBadge');
        if (uBadge) uBadge.textContent = d.month_name;
        const uCnt = document.getElementById('akumUserCount');
        if (uCnt) uCnt.textContent = fmtNumId(d.iden_identified);
        const uSub = document.getElementById('akumUserSubtitle');
        if (uSub) {
            uSub.innerHTML = d.has_data
                ? 'Rekap kumulatif s.d. <strong>' + escapeGisHtml(d.month_name) + ' ' + year + '</strong>'
                : 'Data bulan <strong>' + escapeGisHtml(d.month_name) + '</strong> belum diunggah.';
        }

        // Card 5: Sanksi
        const sIcon = document.getElementById('akumSanksiIcon');
        const sBadge = document.getElementById('akumSanksiBadge');
        const sKpi = document.getElementById('akumSanksiKpi');
        const sKpiLbl = document.getElementById('akumSanksiKpiLabel');
        const sDesc = document.getElementById('akumSanksiDesc');
        const hasPending = d.belum_tl > 0;
        if (sIcon) sIcon.className = 'fa-solid fa-gavel ' + (hasPending ? 'text-warning' : 'text-success') + ' me-1';
        if (sBadge) {
            sBadge.className = 'badge rounded-pill ' + (hasPending ? 'bg-warning-subtle text-warning' : 'bg-success-subtle text-success') + ' fw-bold fs-10';
            sBadge.textContent = d.perlu_tl === 0 ? 'Nihil' : (hasPending ? (d.belum_tl + ' Perlu TL') : '100% Ditangani');
        }
        if (sKpi) {
            sKpi.className = 'sfr-cmd-kpi font-monospace ' + (hasPending ? 'text-warning' : 'text-success');
            sKpi.textContent = d.perlu_tl === 0 ? '0' : (d.sudah_tl + '/' + d.perlu_tl);
        }
        if (sKpiLbl) sKpiLbl.textContent = d.perlu_tl === 0 ? 'Pelanggaran' : 'Ditangani';
        if (sDesc) {
            if (d.perlu_tl === 0) {
                sDesc.textContent = 'Tidak ada pelanggaran spektrum teridentifikasi pada data ROL s.d. ' + d.month_name + '.';
            } else if (!hasPending) {
                sDesc.innerHTML = 'Seluruh <strong>' + d.perlu_tl + '</strong> pelanggaran pada ROL sudah ditindaklanjuti.';
            } else {
                sDesc.innerHTML = 'Tersisa <strong>' + d.belum_tl + '</strong> pelanggaran belum ditindaklanjuti.';
            }
        }

        // Update state global chart + update ApexCharts in-place (instan tanpa rebuild DOM)
        if (typeof sfrAkumIsrChartData !== 'undefined') {
            sfrAkumIsrChartData.target60 = d.isr_target;
            sfrAkumIsrChartData.termonitor = d.isr_monitored;
            sfrAkumIsrChartData.total = d.isr_total;
        }
        if (typeof sfrAkumPitaChartData !== 'undefined') {
            sfrAkumPitaChartData.pct = d.occ_pct;
            sfrAkumPitaChartData.occCities = d.occ_count;
            sfrAkumPitaChartData.pitaCount = pitaCnt;
        }
        if (typeof sfrAkumPenggunaChartData !== 'undefined') {
            sfrAkumPenggunaChartData.labels = d.trend_labels || [];
            sfrAkumPenggunaChartData.values = d.trend_values || [];
        }

        if (sfrAkumChartIsr) {
            const isrMax = Math.max(100, Math.ceil(Math.max(d.isr_target, d.isr_monitored, d.isr_total) * 1.24));
            sfrAkumChartIsr.updateOptions({ yaxis: { max: isrMax } }, false, false);
            sfrAkumChartIsr.updateSeries([{ name: 'Jumlah ISR', data: [d.isr_target, d.isr_monitored, d.isr_total] }], true);
        }
        if (sfrAkumChartPita) {
            const pColor = d.occ_pct >= 100 ? '#10B981' : (d.occ_pct > 0 ? '#2563EB' : '#94A3B8');
            sfrAkumChartPita.updateOptions({
                colors: [pColor],
                labels: [d.occ_pct + '%']
            }, false, false);
            sfrAkumChartPita.updateSeries([d.occ_pct], true);
        }
        if (sfrAkumChartUsers) {
            const vals = (d.trend_values && d.trend_values.length) ? d.trend_values : [0];
            const lbls = (d.trend_labels && d.trend_labels.length) ? d.trend_labels : [d.month_name.slice(0, 3)];
            const sVals = vals.length === 1 ? [vals[0], vals[0]] : vals;
            const sLbls = lbls.length === 1 ? [lbls[0], lbls[0]] : lbls;
            sfrAkumChartUsers.updateOptions({ xaxis: { categories: sLbls } }, false, false);
            sfrAkumChartUsers.updateSeries([{ name: 'Teridentifikasi', data: sVals }], true);
        }

        if (rowEl) rowEl.classList.remove('is-updating');
    };

    if (rowEl) {
        clearTimeout(sfrAkumFadeTimer);
        rowEl.classList.add('is-updating');
        sfrAkumFadeTimer = setTimeout(applyUpdate, 70);
    } else {
        applyUpdate();
    }
}

// Re-render charts nicely on Light/Dark theme switch
if (typeof MutationObserver !== 'undefined') {
    const mrThemeObs = new MutationObserver(function(muts) {
        muts.forEach(function(m) {
            if (m.attributeName === 'data-theme-version') {
                setTimeout(initSfrAkumulatifCharts, 50);
            }
        });
    });
    if (document.body) {
        mrThemeObs.observe(document.body, { attributes: true, attributeFilter: ['data-theme-version'] });
    }
}
