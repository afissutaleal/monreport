            <div class="tab-pane fade <?= ($cwActTab ?? $activeTab ?? 'overview') === 'overview' ? 'show active' : '' ?>" id="cwTabOverview" role="tabpanel">
                <div class="card border-0 shadow-sm" style="border-radius: 18px;" id="gisMapArea">
                    <!-- Map Header Banner -->
                    <div class="card-header bg-white border-bottom p-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
                        <div class="d-flex align-items-center">
                            <div class="p-2.5 rounded-3 bg-primary bg-opacity-10 text-primary me-3 shadow-sm d-flex align-items-center justify-content-center" style="width: 52px; height: 52px;">
                                <i class="fa fa-map-location-dot fs-24"></i>
                            </div>
                            <div>
                                <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                                    <h4 class="fw-bold mb-0 text-dark">Peta Sebaran Pengukuran & Pemancar Spektrum</h4>
                                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-2.5 py-1 rounded-pill fs-11 fw-bold">
                                        <i class="fa fa-map-pin fs-11 align-middle me-1"></i> GIS Balmon Samarinda
                                    </span>
                                </div>
                                <span class="fs-12 text-muted">
                                    Geospasial pemancar radio siaran FM terukur, data izin SIMS SDPPI, batas wilayah layanan penyiaran, dan analisis radius operasional se-Kalimantan Timur.
                                </span>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span class="badge bg-light text-dark border px-3 py-2 rounded-pill fs-12 font-monospace" id="mapCounterBadge">
                                Menampilkan: <strong class="text-primary" id="mapShownCount"><?= count($gisStations) ?></strong> / <?= count($gisStations) ?> Stasiun
                            </span>
                            <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" onclick="resetMapFilter()">
                                <i class="fa fa-rotate-left me-1"></i> Reset
                            </button>
                            <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 shadow-sm" onclick="fitMapBounds()">
                                <i class="fa fa-expand me-1"></i> Zoom Kaltim
                            </button>
                        </div>
                    </div>

                    <!-- Filter & Pencarian Bar (Satu Baris Kompak & Presisi - Anti Menabrak) -->
                    <div class="rfm-filter-bar-wrapper">
                        <div class="rfm-filter-grid">
                            <!-- 1. Tahun Map -->
                            <div class="rfm-filter-col">
                                <label class="rfm-filter-label" for="filterMapTahun">
                                    <i class="fa fa-calendar-days text-primary"></i>
                                    <span>Tahun Map</span>
                                </label>
                                <select id="filterMapTahun" class="form-select form-select-sm no-bootstrap-select rfm-filter-control" onchange="applyMapFilter()">
                                    <option value="">Semua</option>
                                    <option value="2026" selected>2026</option>
                                    <option value="2025">2025</option>
                                    <option value="2024">2024</option>
                                </select>
                            </div>

                            <!-- 2. Kabupaten / Kota -->
                            <div class="rfm-filter-col">
                                <label class="rfm-filter-label" for="filterMapKabKota">
                                    <i class="fa fa-city text-info"></i>
                                    <span>Kabupaten / Kota</span>
                                </label>
                                <select id="filterMapKabKota" class="form-select form-select-sm no-bootstrap-select rfm-filter-control" onchange="applyMapFilter()">
                                    <option value="">Semua Kab/Kota</option>
                                    <?php foreach ($kaltimKabKota as $kab): ?>
                                        <option value="<?= htmlspecialchars($kab) ?>"><?= htmlspecialchars($kab) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- 3. Wilayah Layanan -->
                            <div class="rfm-filter-col">
                                <label class="rfm-filter-label" for="filterMapWilayah">
                                    <i class="fa fa-tower-broadcast text-success"></i>
                                    <span>Wilayah Layanan</span>
                                </label>
                                <select id="filterMapWilayah" class="form-select form-select-sm no-bootstrap-select rfm-filter-control" onchange="applyMapFilter()">
                                    <option value="">Semua Wilayah</option>
                                    <option value="KALIMANTAN TIMUR - 1">KALTIM - 1</option>
                                    <option value="KALIMANTAN TIMUR - 2">KALTIM - 2</option>
                                    <option value="KALIMANTAN TIMUR - 3">KALTIM - 3</option>
                                    <option value="KALIMANTAN TIMUR - 4">KALTIM - 4</option>
                                    <option value="KALIMANTAN TIMUR - 5">KALTIM - 5</option>
                                </select>
                            </div>

                            <!-- 4. Frekuensi -->
                            <div class="rfm-filter-col">
                                <label class="rfm-filter-label" for="filterMapFreq">
                                    <i class="fa fa-wave-square text-warning"></i>
                                    <span>Frekuensi</span>
                                </label>
                                <select id="filterMapFreq" class="form-select form-select-sm no-bootstrap-select rfm-filter-control" onchange="applyMapFilter()">
                                    <option value="">Semua Frekuensi</option>
                                    <?php foreach ($uniqueFreqsList as $fVal => $fLabel): ?>
                                        <option value="<?= htmlspecialchars($fVal) ?>"><?= htmlspecialchars($fLabel) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- 5. Cari Stasiun -->
                            <div class="rfm-filter-col">
                                <label class="rfm-filter-label" for="filterMapSearch">
                                    <i class="fa fa-search text-secondary"></i>
                                    <span>Cari Stasiun</span>
                                </label>
                                <div class="input-group input-group-sm rfm-search-group">
                                    <span class="input-group-text"><i class="fa fa-search text-muted"></i></span>
                                    <input type="text" id="filterMapSearch" list="stationSearchList" class="form-control form-control-sm shadow-none" placeholder="Ketik nama / frek..." oninput="onSearchInput(this.value)">
                                    <datalist id="stationSearchList"></datalist>
                                    <button type="button" class="btn btn-outline-secondary btn-clear" onclick="clearSearchInput()" title="Bersihkan">
                                        <i class="fa fa-times"></i>
                                    </button>
                                </div>
                            </div>

                            <!-- 6. Pilih Stasiun Pemancar -->
                            <div class="rfm-filter-col">
                                <div class="d-flex align-items-center justify-content-between mb-0.5" style="min-height: 16px;">
                                    <label class="rfm-filter-label mb-0" for="filterMapStation">
                                        <i class="fa fa-radio text-primary"></i>
                                        <span>Pilih Stasiun Pemancar</span>
                                    </label>
                                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-1.5 py-0 font-monospace rounded-pill" id="stationCountBadge" style="font-size: 9px; font-weight: 600; line-height: 1.2;">
                                        <?= count($gisStations) ?> Stasiun
                                    </span>
                                </div>
                                <select id="filterMapStation" class="form-select form-select-sm no-bootstrap-select rfm-filter-control border-primary border-opacity-50 text-dark fw-medium" onchange="onStationSelectChange(this.value)">
                                    <option value="">-- Semua Stasiun Pemancar --</option>
                                    <!-- Populated dynamically and synchronized -->
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Ketentuan Radius & Legend Callout Bar -->
                    <div class="p-3 border-bottom bg-white">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                            <div class="d-flex align-items-center text-dark fs-12 px-3 py-2 rounded-3" style="background: #f0f9ff; border: 1px solid #bae6fd;">
                                <i class="fa fa-circle-info text-info fs-16 me-2"></i>
                                <span><strong>Ketentuan Radius:</strong> <strong>10 km</strong> = Batas radius operasional, <strong>12 km</strong> = Batas maksimum wilayah layanan FM. <span class="text-primary fw-bold ms-1">(Pusat radius: Titik Lokasi Pemancar Database SIMS).</span></span>
                            </div>

                            <div class="d-flex flex-wrap align-items-center gap-3">
                                <div class="form-check form-check-inline me-0 mb-0">
                                    <input class="form-check-input cursor-pointer" type="checkbox" id="toggleLayerTerukur" checked onchange="toggleMapLayers()">
                                    <label class="form-check-label fs-12 fw-bold text-dark d-flex align-items-center cursor-pointer" for="toggleLayerTerukur">
                                        <span class="legend-circle bg-primary me-1.5" style="width:12px; height:12px; border-radius:50%; display:inline-block; border: 2px solid #fff; box-shadow: 0 0 0 1.5px #0284c7;"></span>
                                        Pemancar Terukur
                                    </label>
                                </div>
                                <div class="form-check form-check-inline me-0 mb-0">
                                    <input class="form-check-input cursor-pointer" type="checkbox" id="toggleLayerSims" checked onchange="toggleMapLayers()">
                                    <label class="form-check-label fs-12 fw-bold text-dark d-flex align-items-center cursor-pointer" for="toggleLayerSims">
                                        <span class="legend-circle bg-success me-1.5" style="width:12px; height:12px; border-radius:50%; display:inline-block; border: 2px solid #fff; box-shadow: 0 0 0 1.5px #16a34a;"></span>
                                        SIMS Izin
                                    </label>
                                </div>
                                <div class="form-check form-check-inline me-0 mb-0">
                                    <input class="form-check-input cursor-pointer" type="checkbox" id="toggleLayerRadius" checked onchange="toggleMapLayers()">
                                    <label class="form-check-label fs-12 fw-bold text-dark d-flex align-items-center cursor-pointer" for="toggleLayerRadius">
                                        <span class="legend-circle me-1.5" style="width:12px; height:12px; border-radius:50%; display:inline-block; border: 2px dashed #0284c7; background: rgba(2, 132, 199, 0.2);"></span>
                                        Lingkar Radius (10 & 12 km)
                                    </label>
                                </div>
                                <div class="form-check form-check-inline me-0 mb-0">
                                    <input class="form-check-input cursor-pointer" type="checkbox" id="toggleLayerLines" checked onchange="toggleMapLayers()">
                                    <label class="form-check-label fs-12 fw-bold text-dark d-flex align-items-center cursor-pointer" for="toggleLayerLines">
                                        <span class="legend-line me-1.5" style="width:16px; height:3px; background:#ea580c; display:inline-block; border-radius:2px;"></span>
                                        Pergeseran Titik (Garis Orange)
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Map Body: Full Width Interactive GIS Map -->
                    <div class="card-body p-0 position-relative">
                        <div id="rfmGisMap" style="height: 660px; width: 100%; z-index: 1;"></div>
                        
                        <!-- Floating Active Station Info Card (appears when a station is focused) -->
                        <div id="floatingStationCard" class="position-absolute top-0 end-0 m-3 p-3 bg-white bg-opacity-95 rounded-3 shadow border fs-11 d-none" style="z-index: 999; backdrop-filter: blur(8px); max-width: 330px; border-left: 4px solid #0070E0 !important;">
                            <!-- Populated dynamically via showFloatingStationCard() -->
                        </div>

                        <!-- Floating Quick Map Tools (Bottom Left) -->
                        <div class="position-absolute bottom-0 start-0 m-3 p-2 bg-white bg-opacity-95 rounded-3 shadow border fs-11" style="z-index: 999; backdrop-filter: blur(8px); max-width: 320px;">
                            <div class="fw-bold text-dark mb-1 d-flex align-items-center justify-content-between">
                                <span><i class="fa fa-compass text-primary me-1"></i> Navigasi Cepat Wilayah:</span>
                            </div>
                            <div class="d-flex flex-wrap gap-1">
                                <button type="button" class="btn btn-xs btn-light border rounded-pill px-2 py-0.5 fs-10" onclick="panToCity(-0.502, 117.153, 11)">Samarinda</button>
                                <button type="button" class="btn btn-xs btn-light border rounded-pill px-2 py-0.5 fs-10" onclick="panToCity(-1.265, 116.831, 11)">Balikpapan</button>
                                <button type="button" class="btn btn-xs btn-light border rounded-pill px-2 py-0.5 fs-10" onclick="panToCity(0.133, 117.498, 11)">Bontang</button>
                                <button type="button" class="btn btn-xs btn-light border rounded-pill px-2 py-0.5 fs-10" onclick="panToCity(-0.414, 116.985, 10)">Kukar</button>
                                <button type="button" class="btn btn-xs btn-light border rounded-pill px-2 py-0.5 fs-10" onclick="panToCity(2.150, 117.495, 11)">Berau</button>
                                <button type="button" class="btn btn-xs btn-light border rounded-pill px-2 py-0.5 fs-10" onclick="panToCity(-1.890, 116.140, 10)">Paser</button>
                                <button type="button" class="btn btn-xs btn-light border rounded-pill px-2 py-0.5 fs-10" onclick="panToCity(-0.231, 115.711, 10)">Kubar</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 2: FORMULIR INPUT LENGKAP -->
