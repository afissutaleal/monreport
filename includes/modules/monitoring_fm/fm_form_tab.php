            <div class="tab-pane fade <?= ($cwActTab ?? $activeTab) === 'form' ? 'show active' : '' ?>" id="cwTabForm" role="tabpanel">
                <div class="card border-0 shadow-sm" style="border-radius: 18px;" id="formPengukuranFM">
                    <!-- Form Header Banner -->
                    <div class="card-header bg-white border-bottom p-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
                        <div class="d-flex align-items-center">
                            <div class="p-2 rounded-3 bg-success bg-opacity-10 text-success me-3">
                                <i class="fa fa-tower-broadcast fs-24"></i>
                            </div>
                            <div>
                                <h4 class="fw-bold mb-0 text-dark">Formulir Pengukuran Radio FM</h4>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-2.5 py-1" onclick="toggleAllFormSections(true)" title="Buka Semua Seksi (A - J)">
                                <i class="fa fa-angles-down"></i>
                            </button>
                            <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-2.5 py-1" onclick="toggleAllFormSections(false)" title="Tutup Semua Seksi (A - J)">
                                <i class="fa fa-angles-up"></i>
                            </button>
                            <button type="reset" form="formRadioFmMain" class="btn btn-outline-secondary btn-sm rounded-pill px-3" onclick="resetFormConfirmation()">
                                <i class="fa fa-rotate-left me-1"></i> Reset
                            </button>
                        </div>
                    </div>

                    <form action="monitoring_radio_fm.php" method="POST" enctype="multipart/form-data" id="formRadioFmMain">
                        <input type="hidden" name="action" value="save_radio_fm">

                        <div class="card-body p-4 p-md-5">

                            <!-- ============================================================== -->
                            <!-- SEKSI FORMULIR TERPADU: A, B, C, DAN D–J (ACCORDION SEAMLESS)  -->
                            <!-- ============================================================== -->
                            <div class="rounded-3 border bg-white shadow-xs overflow-hidden mb-4" id="formSectionsWrapper">

                                <!-- SEKSI A: DATA SURAT PERINTAH TUGAS (SPT) -->
                                <div class="section-container" id="cardSeksiA">
                                    <div class="p-3 bg-light bg-opacity-60 border-bottom d-flex align-items-center justify-content-between form-collapse-header" data-bs-toggle="collapse" data-bs-target="#collapseSeksiA" aria-expanded="true" aria-controls="collapseSeksiA" role="button">
                                        <div class="d-flex align-items-center">
                                            <span class="section-letter-badge bg-primary text-white fw-bold me-2.5">A</span>
                                            <div>
                                                <h5 class="fw-bold mb-0 text-dark fs-14">Data Surat Perintah Tugas (SPT)</h5>
                                            </div>
                                        </div>
                                        <span class="collapse-icon text-primary"><i class="fa fa-chevron-down"></i></span>
                                    </div>

                                    <div class="collapse show p-4 border-bottom" id="collapseSeksiA">
                                        <div class="row g-3">
                                    <div class="col-md-5">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <label class="form-label fs-13 fw-bold text-dark mb-0">
                                                Pilih dari Jadwal SPT <span class="text-danger">*</span>
                                            </label>
                                            <a href="schedules.php?view=calendar" target="_blank" class="fs-11 text-primary text-decoration-none fw-semibold"><i class="fa-solid fa-plus-circle me-0.5"></i> Tambah SPT</a>
                                        </div>
                                        <?php $preSpt = (string)($_GET['spt_number'] ?? ''); ?>
                                        <select name="spt_number" id="sptNumber" class="form-select no-bootstrap-select" required onchange="var o=this.options[this.selectedIndex]; if(o && o.dataset.sptdate){ document.getElementById('sptDate').value=o.dataset.sptdate; } syncSptToStations(this.value);">
                                            <option value="">-- Pilih Jadwal SPT Radio FM (Wajib) --</option>
                                            <?php foreach ($schedules as $sch): $sn = (string)($sch['spt_number'] ?? ''); ?>
                                                <option value="<?= htmlspecialchars($sn) ?>" data-sptdate="<?= htmlspecialchars((string)($sch['spt_date'] ?? $sch['start_date'] ?? '')) ?>" <?= ($preSpt !== '' && $preSpt === $sn) ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars(($sn !== '' ? $sn . ' — ' : '') . ($sch['location'] ?? '') . ' (' . ($sch['title'] ?? '') . ')') ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="col-md-3">
                                        <label class="form-label fs-13 fw-bold text-dark mb-1">Tanggal SPT</label>
                                        <input type="date" name="spt_date" id="sptDate" class="form-control bg-light" value="<?= htmlspecialchars($_GET['spt_date'] ?? date('Y-m-d')) ?>" readonly>
                                    </div>

                                    <div class="col-md-4">
                                        <label class="form-label fs-13 fw-bold text-dark mb-1">Upload Dokumen SPT (PDF/JPG)</label>
                                        <input type="file" name="spt_document" id="sptDocument" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
                                    </div>

                                    <div class="col-md-4">
                                        <label class="form-label fs-13 fw-bold text-dark mb-1">UPT Pelaksana</label>
                                        <input type="text" name="upt" id="sptUpt" class="form-control" value="Balai Monitor SFR Kelas I Samarinda">
                                    </div>

                                    <div class="col-md-4">
                                        <label class="form-label fs-13 fw-bold text-dark mb-1">Provinsi</label>
                                        <input type="text" name="provinsi" id="sptProvinsi" class="form-control" value="KALIMANTAN TIMUR">
                                    </div>

                                    <div class="col-md-4">
                                        <label class="form-label fs-13 fw-bold text-dark mb-1">Jenis SBK</label>
                                        <input type="text" name="jenis_sbk" id="sptJenisSbk" class="form-control" value="Pengukuran">
                                    </div>

                                    <div class="col-md-12">
                                        <label class="form-label fs-13 fw-bold text-dark mb-1">Nama Kegiatan</label>
                                        <input type="text" name="activity_name" id="activityName" class="form-control" value="<?= htmlspecialchars($_GET['activity_name'] ?? 'Pengukuran Parameter Teknis Stasiun Radio Siaran FM') ?>" placeholder="Pengukuran Parameter Teknis Stasiun Radio Siaran FM">
                                    </div>

                                    <div class="col-md-4">
                                        <label class="form-label fs-13 fw-bold text-dark mb-1">
                                             Kabupaten / Kota Lokasi Tugas <span class="text-danger">*</span>
                                        </label>
                                        <select name="kab_kota" id="kabKota" class="form-select no-bootstrap-select" required onchange="syncLocationToStations(this.value)">
                                            <option value="">-- Pilih Wilayah Kab/Kota --</option>
                                            <?php foreach ($kaltimKabKota as $kab): ?>
                                                <option value="<?= htmlspecialchars($kab) ?>" <?= (isset($_GET['kab_kota']) && $_GET['kab_kota'] === $kab) ? 'selected' : '' ?>><?= htmlspecialchars($kab) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="col-md-4">
                                        <label class="form-label fs-13 fw-bold text-dark mb-1">Tanggal Mulai Pengukuran</label>
                                        <input type="date" name="start_date" id="startDate" class="form-control" value="<?= htmlspecialchars($_GET['start_date'] ?? date('Y-m-d')) ?>">
                                    </div>

                                    <div class="col-md-4">
                                        <label class="form-label fs-13 fw-bold text-dark mb-1">Tanggal Selesai Pengukuran</label>
                                        <input type="date" name="end_date" id="endDate" class="form-control" value="<?= htmlspecialchars($_GET['end_date'] ?? date('Y-m-d')) ?>">
                                    </div>
                                </div>
                            </div>
                        </div>

                            <!-- SEKSI B: TIM PETUGAS PELAKSANA LAPANGAN -->
                            <div class="section-container" id="cardSeksiB">
                                <div class="p-3 bg-light bg-opacity-60 border-bottom d-flex align-items-center justify-content-between form-collapse-header" data-bs-toggle="collapse" data-bs-target="#collapseSeksiB" aria-expanded="true" aria-controls="collapseSeksiB" role="button">
                                    <div class="d-flex align-items-center">
                                        <span class="section-letter-badge bg-info text-white fw-bold me-2.5">B</span>
                                        <div>
                                            <h5 class="fw-bold mb-0 text-dark fs-14">Tim Petugas Pelaksana Lapangan</h5>
                                        </div>
                                    </div>
                                    <span class="collapse-icon text-info"><i class="fa fa-chevron-down"></i></span>
                                </div>

                                <div class="collapse show p-4 border-bottom" id="collapseSeksiB">
                                    <div class="row g-3">
                                    <div class="col-md-4">
                                        <label class="form-label fs-13 fw-bold text-dark mb-1">Petugas 1 (Koordinator / Ketua Tim)</label>
                                        <select name="officer_1" id="officer1" class="form-select no-bootstrap-select">
                                            <option value="">-- Pilih Petugas --</option>
                                            <?php foreach ($officers as $off): ?>
                                                <option value="<?= htmlspecialchars($off['name']) ?>" <?= (stripos($off['name'], 'Andreo') !== false) ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($off['name']) ?> (<?= htmlspecialchars($off['jabatan']) ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="col-md-4">
                                        <label class="form-label fs-13 fw-bold text-dark mb-1">Petugas 2 (Anggota)</label>
                                        <select name="officer_2" id="officer2" class="form-select no-bootstrap-select">
                                            <option value="">-- Pilih Petugas --</option>
                                            <?php foreach ($officers as $off): ?>
                                                <option value="<?= htmlspecialchars($off['name']) ?>">
                                                    <?= htmlspecialchars($off['name']) ?> (<?= htmlspecialchars($off['jabatan']) ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="col-md-4">
                                        <label class="form-label fs-13 fw-bold text-dark mb-1">Petugas 3 (Anggota)</label>
                                        <select name="officer_3" id="officer3" class="form-select no-bootstrap-select">
                                            <option value="">-- Pilih Petugas --</option>
                                            <?php foreach ($officers as $off): ?>
                                                <option value="<?= htmlspecialchars($off['name']) ?>">
                                                    <?= htmlspecialchars($off['name']) ?> (<?= htmlspecialchars($off['jabatan']) ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label fs-13 fw-bold text-dark mb-1">Petugas 4 (Anggota Pendukung)</label>
                                        <select name="officer_4" id="officer4" class="form-select no-bootstrap-select">
                                            <option value="">-- Pilih Petugas --</option>
                                            <?php foreach ($officers as $off): ?>
                                                <option value="<?= htmlspecialchars($off['name']) ?>">
                                                    <?= htmlspecialchars($off['name']) ?> (<?= htmlspecialchars($off['jabatan']) ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="col-md-6">
                                        <label class="form-label fs-13 fw-bold text-dark mb-1">Petugas 5 (Anggota Pendukung)</label>
                                        <select name="officer_5" id="officer5" class="form-select no-bootstrap-select">
                                            <option value="">-- Pilih Petugas --</option>
                                            <?php foreach ($officers as $off): ?>
                                                <option value="<?= htmlspecialchars($off['name']) ?>">
                                                    <?= htmlspecialchars($off['name']) ?> (<?= htmlspecialchars($off['jabatan']) ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>

                            <!-- SEKSI C: PERALATAN SPEKTRUM & INSTRUMEN UKUR -->
                            <div class="section-container" id="cardSeksiC">
                                <div class="p-3 bg-light bg-opacity-60 border-bottom d-flex align-items-center justify-content-between form-collapse-header" data-bs-toggle="collapse" data-bs-target="#collapseSeksiC" aria-expanded="true" aria-controls="collapseSeksiC" role="button">
                                    <div class="d-flex align-items-center">
                                        <span class="section-letter-badge bg-warning text-dark fw-bold me-2.5">C</span>
                                        <div>
                                            <h5 class="fw-bold mb-0 text-dark fs-14">Peralatan Spektrum &amp; Instrumen Ukur</h5>
                                        </div>
                                    </div>
                                    <span class="collapse-icon text-warning"><i class="fa fa-chevron-down"></i></span>
                                </div>

                                <div class="collapse show p-4 border-bottom" id="collapseSeksiC">
                                    <div class="row g-3">
                                    <div class="col-md-3">
                                        <label class="form-label fs-13 fw-bold text-dark mb-1">Perangkat 1 (Spectrum Analyzer)</label>
                                        <select name="instrument_1" id="inst1" class="form-select no-bootstrap-select">
                                            <option value="Spektrum Analyzer SPA TIPE Keysight N995 1B" selected>Spektrum Analyzer SPA TIPE Keysight N995 1B (Balmon Ref)</option>
                                            <option value="Rohde & Schwarz PR100 (Portable Receiver & Spectrum Analyzer)">Rohde & Schwarz PR100 (Portable Receiver & Spectrum)</option>
                                            <option value="Rohde & Schwarz PR200 (Handheld Receiver & Spectrum Analyzer)">Rohde & Schwarz PR200 (Handheld Receiver)</option>
                                            <option value="Anritsu MS2090A Field Master Pro (9 kHz - 54 GHz)">Anritsu MS2090A Field Master Pro</option>
                                            <option value="Rohde & Schwarz FSC6 Spectrum Analyzer (9 kHz - 6 GHz)">Rohde & Schwarz FSC6 Spectrum Analyzer</option>
                                            <option value="Keysight FieldFox N9918B RF Spectrum Analyzer">Keysight FieldFox N9918B RF Analyzer</option>
                                        </select>
                                    </div>

                                    <div class="col-md-3">
                                        <label class="form-label fs-13 fw-bold text-dark mb-1">Perangkat 2 (Antena Ukur)</label>
                                        <select name="instrument_2" id="inst2" class="form-select no-bootstrap-select">
                                            <option value="Antenna Dipole Tuned Dipole Antenna FCC-2" selected>Antenna Dipole Tuned Dipole Antenna FCC-2 (Balmon Ref)</option>
                                            <option value="Rohde & Schwarz HE300 Active Directional Antenna (20 MHz - 7.5 GHz)">Rohde & Schwarz HE300 Active Directional Antenna</option>
                                            <option value="Rohde & Schwarz HE400UWB Handheld Directional Antenna">Rohde & Schwarz HE400UWB Handheld Antenna</option>
                                            <option value="Rohde & Schwarz HK116 Biconical VHF Antenna (20 MHz - 300 MHz)">Rohde & Schwarz HK116 Biconical VHF Antenna</option>
                                            <option value="Antena Teleskopik Kalibrasi FM Band (87.5 - 108.0 MHz)">Antena Teleskopik Kalibrasi FM Band</option>
                                        </select>
                                    </div>

                                    <div class="col-md-3">
                                        <label class="form-label fs-13 fw-bold text-dark mb-1">Perangkat 3 (Kabel & Feeder RF)</label>
                                        <select name="instrument_feeder" id="instFeeder" class="form-select no-bootstrap-select">
                                            <option value="Kabel RF Coaxial 50 Ohm Low Loss" selected>Kabel RF Coaxial 50 Ohm Low Loss (Balmon Ref)</option>
                                            <option value="Andrew Heliax LDF-50A 7/8 Low Loss Coaxial">Andrew Heliax LDF-50A 7/8 Coaxial</option>
                                            <option value="RG-213 Coaxial RF Cable">RG-213 Coaxial RF Cable</option>
                                        </select>
                                    </div>

                                    <div class="col-md-3">
                                        <label class="form-label fs-13 fw-bold text-dark mb-1">Perangkat 4 (GPS / Penentu Posisi)</label>
                                        <select name="instrument_3" id="inst3" class="form-select no-bootstrap-select">
                                            <option value="GPS Garmin GPSMAP 65S" selected>GPS Garmin GPSMAP 65S (Balmon Ref)</option>
                                            <option value="Garmin GPSMAP 64sc Precision Compass Handheld">Garmin GPSMAP 64sc Precision Compass</option>
                                            <option value="Garmin Montana 700 Rugged Touchscreen GPS">Garmin Montana 700 Rugged GPS</option>
                                            <option value="Integrated GPS Receiver Mobile Monitoring Unit (MUMF)">Integrated GPS Receiver MUMF</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>

                            <!-- SEKSI D–J: PARAMETER TEKNIS FREKUENSI STASIUN (MULTI-STASIUN) -->
                            <div class="section-container" id="cardSeksiDJ">
                                <div class="p-3 bg-light bg-opacity-60 border-bottom d-flex align-items-center justify-content-between form-collapse-header" data-bs-toggle="collapse" data-bs-target="#collapseSeksiDJ" aria-expanded="true" aria-controls="collapseSeksiDJ" role="button">
                                    <div class="d-flex align-items-center">
                                        <span class="section-letter-badge bg-success text-white fw-bold me-2.5" style="width: auto; min-width: 38px; padding: 0 8px;">D–J</span>
                                        <div>
                                            <h5 class="fw-bold mb-0 text-dark fs-14">Parameter Teknis Frekuensi Stasiun Radio</h5>
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <button type="button" class="btn btn-outline-success btn-xs rounded-pill fw-bold px-2.5 shadow-sm" onclick="event.stopPropagation(); addNewStationCard();" title="Tambah stasiun baru ke dalam SPT ini">
                                            <i class="fa fa-plus me-1"></i> Tambah Stasiun
                                        </button>
                                        <span class="collapse-icon text-success ms-1"><i class="fa fa-chevron-down"></i></span>
                                    </div>
                                </div>

                                <div class="collapse show p-3 p-md-4" id="collapseSeksiDJ">
                                    <!-- Container for Dynamic Station Cards -->
                                    <div id="stationsContainer">
                                <!-- STASIUN #1 (INITIAL) -->
                                <div class="station-card mb-4 rounded-3 border border-2 border-success border-opacity-40 p-4 bg-white shadow-sm" id="stationCard_0" data-index="0">
                                    <div class="station-header d-flex align-items-center justify-content-between border-bottom pb-3 mb-3">
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="badge bg-success text-white fs-13 px-3 py-2 rounded-pill station-label-badge">
                                                <i class="fa fa-radio me-1"></i> Stasiun #1
                                            </span>
                                        </div>
                                        <button type="button" class="btn btn-outline-danger btn-xs rounded-pill px-3 btn-remove-station" onclick="removeStationCard(0)" style="display: none;">
                                            <i class="fa fa-trash me-1"></i> Hapus Stasiun Ini
                                        </button>
                                    </div>

                                    <!-- PILIHAN STASIUN RADIO FM BERDASARKAN KAB/KOTA (AUTO-FILL DATA SIMS) -->
                                    <div class="mb-4 p-3 rounded-3 border border-primary border-opacity-25" style="background: linear-gradient(135deg, #f0f9ff 0%, #f8fafc 100%);">
                                        <div class="row g-2 align-items-center">
                                            <div class="col-md-7">
                                                <label class="form-label fs-12 fw-bold text-primary mb-1 d-flex align-items-center gap-1.5">
                                                    <i class="fa fa-database"></i>
                                                    <span>Pilih Stasiun Radio FM (Data SIMS per Kab/Kota)</span>
                                                </label>
                                                <select id="simsStationSelect_0" class="form-select form-select-sm no-bootstrap-select border-primary border-opacity-50 fw-medium" onchange="applySimsStationToCard(0, this.value)">
                                                    <option value="">-- Pilih Kab/Kota dahulu untuk melihat daftar Radio FM --</option>
                                                </select>
                                            </div>
                                            <div class="col-md-5">
                                                <div class="d-flex flex-column gap-1 mt-md-3">
                                                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 fs-11 px-2.5 py-1.5 text-start text-wrap" id="simsCountBadge_0">
                                                        <i class="fa fa-circle-info me-1"></i> Pilih Kabupaten/Kota di Seksi A atau kolom Kab/Kota di bawah
                                                    </span>
                                                    <span class="fs-11 text-success fw-semibold d-none" id="simsAutoBadge_0">
                                                        <i class="fa fa-pen-to-square me-1"></i> Data SIMS terisi otomatis &amp; tetap dapat diedit jika ada perubahan lapangan
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- 1. IDENTITAS & ADMINISTRASI -->
                                    <div class="mb-4 p-3 rounded-3 border bg-light bg-opacity-30">
                                        <h6 class="fw-bold mb-3 pb-2 border-bottom d-flex align-items-center gap-2" style="color: #1e3a8a;">
                                            <span class="badge text-white px-2 py-1 fs-12" style="background: #1e3a8a;"><i class="fa fa-id-card me-1"></i> 1</span>
                                            <span>IDENTITAS & ADMINISTRASI</span>
                                        </h6>
                                        <div class="row g-3">
                                            <div class="col-md-2">
                                                <label class="form-label fs-12 fw-bold text-dark mb-1">ID SIMS</label>
                                                <input type="text" name="stations[0][id_sims]" id="idSims_0" class="form-control form-control-sm" placeholder="mis. 88219" value="1">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label fs-12 fw-bold text-dark mb-1">Nomor ISR <span class="text-danger">*</span></label>
                                                <input type="text" name="stations[0][isr_no]" id="isrNo_0" class="form-control form-control-sm" placeholder="mis. 01827364-001">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label fs-12 fw-bold text-dark mb-1">UPT Pelaksana</label>
                                                <input type="text" name="stations[0][upt]" id="upt_0" class="form-control form-control-sm" value="Balai Monitor SFR Kelas I Samarinda">
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label fs-12 fw-bold text-dark mb-1">Tanggal Ukur</label>
                                                <input type="date" name="stations[0][tanggal]" id="tanggalUkur_0" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>">
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label fs-12 fw-bold text-dark mb-1">Provinsi</label>
                                                <input type="text" name="stations[0][provinsi]" id="provinsi_0" class="form-control form-control-sm" value="KALIMANTAN TIMUR">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fs-12 fw-bold text-dark mb-1">Kabupaten / Kota</label>
                                                <select name="stations[0][kab_kota]" id="kabKota_0" class="form-select form-select-sm no-bootstrap-select" onchange="onStationKabKotaChange(0, this.value)">
                                                    <option value="">-- Pilih Kab/Kota --</option>
                                                    <?php foreach ($kaltimKabKota as $kab): ?>
                                                        <option value="<?= htmlspecialchars($kab) ?>"><?= htmlspecialchars($kab) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fs-12 fw-bold text-dark mb-1">Masa Laku ISR</label>
                                                <input type="date" name="stations[0][isr_expiry]" id="isrExpiry_0" class="form-control form-control-sm">
                                            </div>
                                        </div>
                                    </div>

                                    <!-- 2. STUDIO & PENYELENGGARA -->
                                    <div class="mb-4 p-3 rounded-3 border bg-light bg-opacity-30">
                                        <h6 class="fw-bold mb-3 pb-2 border-bottom d-flex align-items-center gap-2" style="color: #3730a3;">
                                            <span class="badge text-white px-2 py-1 fs-12" style="background: #3730a3;"><i class="fa fa-broadcast-tower me-1"></i> 2</span>
                                            <span>STUDIO & PENYELENGGARA</span>
                                        </h6>
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <label class="form-label fs-12 fw-bold text-dark mb-1">Nama Penyelenggara / Badan Hukum <span class="text-danger">*</span></label>
                                                <input type="text" name="stations[0][penyelenggara]" id="penyelenggara_0" class="form-control form-control-sm" placeholder="mis. PT. Radio Suara Mahakam" value="<?= htmlspecialchars($_GET['station_name'] ?? '') ?>" required>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fs-12 fw-bold text-dark mb-1">Nama Stasiun / Sebutan Udara</label>
                                                <input type="text" name="stations[0][station_name]" id="stationName_0" class="form-control form-control-sm" placeholder="mis. Suara Mahakam FM" value="<?= htmlspecialchars($_GET['station_name'] ?? '') ?>">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fs-12 text-muted mb-1">Alamat Studio</label>
                                                <input type="text" name="stations[0][studio_alamat]" id="studioAlamat_0" class="form-control form-control-sm" placeholder="Jl. P. Hidayatullah No. 12">
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label fs-12 text-muted mb-1">Kelurahan</label>
                                                <input type="text" name="stations[0][studio_kelurahan]" id="studioKelurahan_0" class="form-control form-control-sm" placeholder="Kelurahan Studio">
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label fs-12 text-muted mb-1">Kecamatan</label>
                                                <input type="text" name="stations[0][studio_kecamatan]" id="studioKecamatan_0" class="form-control form-control-sm" placeholder="Kecamatan Studio">
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label fs-12 text-muted mb-1">Kota Madya</label>
                                                <input type="text" name="stations[0][studio_kotamadya]" id="studioKotamadya_0" class="form-control form-control-sm" placeholder="Kota Madya Studio">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fs-12 text-muted mb-1">Nama Pimpinan / PIC</label>
                                                <input type="text" name="stations[0][pic_name]" id="picName_0" class="form-control form-control-sm" placeholder="Nama Pimpinan Stasiun">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fs-12 text-muted mb-1">Telp / WhatsApp</label>
                                                <input type="text" name="stations[0][studio_telp]" id="studioTelp_0" class="form-control form-control-sm" placeholder="0812xxxxxxx">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fs-12 text-muted mb-1">E-Mail</label>
                                                <input type="email" name="stations[0][studio_email]" id="studioEmail_0" class="form-control form-control-sm" placeholder="kontak@stasiun.com">
                                            </div>
                                        </div>
                                    </div>

                                    <!-- 3. LOKASI PEMANCAR (TX) -->
                                    <div class="mb-4 p-3 rounded-3 border bg-light bg-opacity-30">
                                        <h6 class="fw-bold mb-3 pb-2 border-bottom d-flex align-items-center gap-2" style="color: #0f766e;">
                                            <span class="badge text-white px-2 py-1 fs-12" style="background: #0f766e;"><i class="fa fa-location-dot me-1"></i> 3</span>
                                            <span>LOKASI PEMANCAR (TX)</span>
                                        </h6>
                                        <div class="row g-3">
                                            <div class="col-md-3">
                                                <label class="form-label fs-12 fw-bold text-dark mb-1">Latitude Pemancar</label>
                                                <input type="text" name="stations[0][tx_lat]" id="txLat_0" class="form-control form-control-sm" placeholder="-0.494823" value="<?= htmlspecialchars($_GET['tx_lat'] ?? '-0.494823') ?>">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label fs-12 fw-bold text-dark mb-1">Longitude Pemancar</label>
                                                <input type="text" name="stations[0][tx_lng]" id="txLng_0" class="form-control form-control-sm" placeholder="117.143212" value="<?= htmlspecialchars($_GET['tx_lng'] ?? '117.143212') ?>">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fs-12 text-muted mb-1">Alamat Pemancar</label>
                                                <input type="text" name="stations[0][tx_alamat]" id="txAlamat_0" class="form-control form-control-sm" placeholder="Jl. Gn. Kelua No. 12">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label fs-12 text-muted mb-1">Kelurahan Tx</label>
                                                <input type="text" name="stations[0][tx_kelurahan]" id="txKelurahan_0" class="form-control form-control-sm" placeholder="Kelurahan Tx">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label fs-12 text-muted mb-1">Kecamatan Tx</label>
                                                <input type="text" name="stations[0][tx_kecamatan]" id="txKecamatan_0" class="form-control form-control-sm" placeholder="Kecamatan Tx">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label fs-12 text-muted mb-1">Kota Madya Tx</label>
                                                <input type="text" name="stations[0][tx_kotamadya]" id="txKotamadya_0" class="form-control form-control-sm" placeholder="Kota Madya Tx">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label fs-12 text-muted mb-1">Telp Tx</label>
                                                <input type="text" name="stations[0][tx_telp]" id="txTelp_0" class="form-control form-control-sm" placeholder="Telp Lokasi Tx">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fs-12 text-muted mb-1">Tinggi Lokasi (MDPL)</label>
                                                <div class="input-group input-group-sm">
                                                    <input type="number" name="stations[0][tx_tinggi_lokasi]" id="txTinggiLokasi_0" class="form-control form-control-sm" placeholder="75">
                                                    <span class="input-group-text fs-11">m</span>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fs-12 text-muted mb-1">Tinggi Gedung</label>
                                                <div class="input-group input-group-sm">
                                                    <input type="number" name="stations[0][tx_tinggi_gedung]" id="txTinggiGedung_0" class="form-control form-control-sm" placeholder="0" value="0">
                                                    <span class="input-group-text fs-11">m</span>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fs-12 text-muted mb-1">Tinggi Menara / Tower</label>
                                                <div class="input-group input-group-sm">
                                                    <input type="number" name="stations[0][tx_tinggi_menara]" id="txTinggiMenara_0" class="form-control form-control-sm" placeholder="60">
                                                    <span class="input-group-text fs-11">m</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- 4. SPESIFIKASI PEMANCAR (TX) -->
                                    <div class="mb-4 p-3 rounded-3 border bg-light bg-opacity-30">
                                        <h6 class="fw-bold mb-3 pb-2 border-bottom d-flex align-items-center gap-2" style="color: #854d0e;">
                                            <span class="badge text-white px-2 py-1 fs-12" style="background: #854d0e;"><i class="fa fa-microchip me-1"></i> 4</span>
                                            <span>SPESIFIKASI PEMANCAR (TX)</span>
                                        </h6>
                                        <div class="row g-3">
                                            <div class="col-md-4">
                                                <label class="form-label fs-12 text-muted mb-1">Merk Pemancar</label>
                                                <input type="text" name="stations[0][tx_merk]" id="txMerk_0" class="form-control form-control-sm" placeholder="RVR / DB / Elenos">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fs-12 text-muted mb-1">Jenis / Tipe Pemancar</label>
                                                <input type="text" name="stations[0][tx_type]" id="txType_0" class="form-control form-control-sm" placeholder="Solid State FM Transmitter" value="Solid State FM Transmitter">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fs-12 text-muted mb-1">Nomor Seri</label>
                                                <input type="text" name="stations[0][tx_serial]" id="txSerial_0" class="form-control form-control-sm" placeholder="SN-xxx">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label fs-12 text-muted mb-1">Negara Pembuat</label>
                                                <input type="text" name="stations[0][tx_negara]" id="txNegara_0" class="form-control form-control-sm" placeholder="ITALIA">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label fs-12 text-muted mb-1">Tahun Pembuatan</label>
                                                <input type="text" name="stations[0][tx_tahun]" id="txTahun_0" class="form-control form-control-sm" placeholder="2020">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label fs-12 fw-bold text-dark mb-1">Frekuensi ISR (MHz) <span class="text-danger">*</span></label>
                                                <div class="input-group input-group-sm">
                                                    <input type="number" step="0.001" name="stations[0][tx_freq_isr]" id="isrFrequency_0" class="form-control form-control-sm" placeholder="98.500" value="<?= htmlspecialchars($_GET['freq'] ?? '') ?>" oninput="calcFrequencyOffset(0)">
                                                    <span class="input-group-text fs-11 fw-bold bg-light">MHz</span>
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label fs-12 text-muted mb-1">Kelas Emisi</label>
                                                <input type="text" name="stations[0][tx_kelas_emisi]" id="txKelasEmisi_0" class="form-control form-control-sm" value="300KF8EHF">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fs-12 text-muted mb-1">Bandwidth ISR (kHz)</label>
                                                <input type="text" name="stations[0][tx_bandwidth]" id="txBandwidth_0" class="form-control form-control-sm" value="300">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fs-12 text-muted mb-1">Kedalaman Modulasi Tx (%)</label>
                                                <input type="text" name="stations[0][tx_kedalaman_modulasi]" id="txKedalamanModulasi_0" class="form-control form-control-sm" value="100">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fs-12 text-muted mb-1">Max Power (Watt)</label>
                                                <div class="input-group input-group-sm">
                                                    <input type="number" name="stations[0][tx_max_power]" id="txMaxPower_0" class="form-control form-control-sm" placeholder="1000" oninput="calcErpEstimate(0)">
                                                    <span class="input-group-text fs-11">W</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- 5. ANTENA & FEEDER -->
                                    <div class="mb-4 p-3 rounded-3 border bg-light bg-opacity-30">
                                        <h6 class="fw-bold mb-3 pb-2 border-bottom d-flex align-items-center gap-2" style="color: #6b21a8;">
                                            <span class="badge text-white px-2 py-1 fs-12" style="background: #6b21a8;"><i class="fa fa-satellite-dish me-1"></i> 5</span>
                                            <span>ANTENA & FEEDER</span>
                                        </h6>
                                        <div class="row g-3">
                                            <div class="col-md-4">
                                                <label class="form-label fs-12 text-muted mb-1">Jenis Antena</label>
                                                <input type="text" name="stations[0][antena_jenis]" id="antenaJenis_0" class="form-control form-control-sm" value="Dipole / Circular">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fs-12 text-muted mb-1">Polarisasi</label>
                                                <input type="text" name="stations[0][antena_polarisasi]" id="antenaPolarisasi_0" class="form-control form-control-sm" value="Circular">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fs-12 text-muted mb-1">Jumlah Elemen / Bay</label>
                                                <input type="number" name="stations[0][antena_elemen]" id="antenaElemen_0" class="form-control form-control-sm" placeholder="4">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label fs-12 text-muted mb-1">Gain Antena (dBd/dBi)</label>
                                                <input type="text" name="stations[0][antena_gain]" id="antenaGain_0" class="form-control form-control-sm" placeholder="5.2" oninput="calcErpEstimate(0)">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label fs-12 text-muted mb-1">Beam Arah (Azimuth °)</label>
                                                <input type="text" name="stations[0][antena_beam]" id="antenaBeam_0" class="form-control form-control-sm" placeholder="Omni / 180°">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label fs-12 text-muted mb-1">Jenis Kabel Feeder</label>
                                                <input type="text" name="stations[0][kabel_jenis]" id="kabelJenis_0" class="form-control form-control-sm" value="Coaxial">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label fs-12 text-muted mb-1">Tipe / Merk Kabel</label>
                                                <input type="text" name="stations[0][kabel_type]" id="kabelType_0" class="form-control form-control-sm" placeholder="Andrew Heliax 7/8 inch">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fs-12 text-muted mb-1">Panjang Kabel (m)</label>
                                                <input type="number" name="stations[0][kabel_panjang]" id="kabelPanjang_0" class="form-control form-control-sm" placeholder="60">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fs-12 text-muted mb-1">Estimasi Loss Kabel (dB)</label>
                                                <input type="text" name="stations[0][estimated_loss]" id="estimatedLoss_0" class="form-control form-control-sm" placeholder="1.2" oninput="calcErpEstimate(0)">
                                            </div>
                                        </div>
                                    </div>

                                    <!-- 6. HASIL UKUR SPEKTRUM -->
                                    <div class="mb-4 p-3 rounded-3 border bg-light bg-opacity-30">
                                        <h6 class="fw-bold mb-3 pb-2 border-bottom d-flex align-items-center gap-2" style="color: #065f46;">
                                            <span class="badge text-white px-2 py-1 fs-12" style="background: #065f46;"><i class="fa fa-chart-line me-1"></i> 6</span>
                                            <span>HASIL UKUR SPEKTRUM</span>
                                        </h6>
                                        <div class="row g-3">
                                            <div class="col-md-3">
                                                <label class="form-label fs-12 text-muted mb-1">Kanal Frekuensi</label>
                                                <input type="text" name="stations[0][kanal]" id="kanal_0" class="form-control form-control-sm" placeholder="FM-52">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fs-12 fw-bold text-dark mb-1">Frekuensi Terukur (MHz) <span class="text-danger">*</span></label>
                                                <div class="input-group input-group-sm">
                                                    <input type="number" step="0.001" name="stations[0][freq_ukur]" id="measuredFrequency_0" class="form-control form-control-sm" placeholder="98.502" value="<?= htmlspecialchars($_GET['freq'] ?? '') ?>" required oninput="calcFrequencyOffset(0)">
                                                    <span class="input-group-text fs-11 fw-bold bg-light">MHz</span>
                                                </div>
                                            </div>
                                            <div class="col-md-5">
                                                <label class="form-label fs-12 fw-bold text-dark mb-1">Pergeseran / Offset (kHz)</label>
                                                <div class="input-group input-group-sm">
                                                    <input type="text" name="stations[0][pergeseran]" id="offsetKhz_0" class="form-control form-control-sm bg-light fw-bold" placeholder="Dihitung otomatis" readonly>
                                                    <span class="input-group-text fs-11 bg-light text-muted" id="offsetStatusBadge_0"><i class="fa fa-calculator me-1"></i> Auto</span>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fs-12 text-muted mb-1">Level Penerimaan (dBm)</label>
                                                <input type="text" name="stations[0][level]" id="receivedLevel_0" class="form-control form-control-sm" placeholder="-48.2">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fs-12 text-muted mb-1">Bandwidth OBW (kHz / MHz)</label>
                                                <input type="text" name="stations[0][bandwidth]" id="bandwidth_0" class="form-control form-control-sm" placeholder="0.285" value="<?= htmlspecialchars($_GET['bandwidth'] ?? '') ?>">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fs-12 text-muted mb-1">Field Strength (dBµV/m)</label>
                                                <input type="text" name="stations[0][field_strength]" id="fieldStrength_0" class="form-control form-control-sm" placeholder="68.5" value="<?= htmlspecialchars($_GET['field_strength'] ?? '') ?>">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fs-12 text-muted mb-1">Daya Terukur Tx (Watt)</label>
                                                <input type="number" name="stations[0][daya_tx]" id="txPowerWatt_0" class="form-control form-control-sm" placeholder="1000" oninput="calcErpEstimate(0)">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fs-12 text-muted mb-1">Kedalaman Modulasi (%)</label>
                                                <input type="text" name="stations[0][kedalaman_modulasi]" id="kedalamanModulasi_0" class="form-control form-control-sm" placeholder="100" value="100">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fs-12 fw-bold text-dark mb-1">Deviasi Frekuensi (kHz)</label>
                                                <div class="input-group input-group-sm">
                                                    <input type="number" step="0.1" name="stations[0][deviasi]" id="freqDeviation_0" class="form-control form-control-sm" placeholder="72.4" value="<?= htmlspecialchars($_GET['deviasi'] ?? '') ?>" oninput="checkDeviationLimit(0)">
                                                    <span class="input-group-text fs-11 bg-light">kHz</span>
                                                </div>
                                                <div id="devLimitBadge_0" class="mt-1"></div>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fs-12 text-muted mb-1">ERP Terhitung (dBm / kW)</label>
                                                <input type="text" name="stations[0][erp]" id="erpCalculated_0" class="form-control form-control-sm" placeholder="mis. 62.5 kW">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fs-12 text-muted mb-1">Output Daya Max (Watt)</label>
                                                <input type="text" name="stations[0][output_max]" id="outputMax_0" class="form-control form-control-sm" placeholder="1000">
                                            </div>
                                        </div>
                                    </div>

                                    <!-- 7. HARMONISA SPEKTRUM -->
                                    <div class="mb-4 p-3 rounded-3 border bg-light bg-opacity-30">
                                        <h6 class="fw-bold mb-3 pb-2 border-bottom d-flex align-items-center gap-2" style="color: #9f1239;">
                                            <span class="badge text-white px-2 py-1 fs-12" style="background: #9f1239;"><i class="fa fa-wave-square me-1"></i> 7</span>
                                            <span>HARMONISA SPEKTRUM</span>
                                        </h6>
                                        <div class="row g-3">
                                            <div class="col-md-4">
                                                <label class="form-label fs-12 text-muted mb-1">Frekuensi H1 (2x F0)</label>
                                                <div class="input-group input-group-sm">
                                                    <input type="text" name="stations[0][h1_freq]" id="h1Freq_0" class="form-control form-control-sm" placeholder="197.000">
                                                    <span class="input-group-text fs-11">MHz</span>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fs-12 text-muted mb-1">Frekuensi H2 (3x F0)</label>
                                                <div class="input-group input-group-sm">
                                                    <input type="text" name="stations[0][h2_freq]" id="h2Freq_0" class="form-control form-control-sm" placeholder="295.500">
                                                    <span class="input-group-text fs-11">MHz</span>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fs-12 text-muted mb-1">Frekuensi H3 (4x F0)</label>
                                                <div class="input-group input-group-sm">
                                                    <input type="text" name="stations[0][h3_freq]" id="h3Freq_0" class="form-control form-control-sm" placeholder="394.000">
                                                    <span class="input-group-text fs-11">MHz</span>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fs-12 text-muted mb-1">Level H1 (dBc)</label>
                                                <input type="text" name="stations[0][h1_level]" id="h1Level_0" class="form-control form-control-sm" placeholder="-52.1">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fs-12 text-muted mb-1">Level H2 (dBc)</label>
                                                <input type="text" name="stations[0][h2_level]" id="h2Level_0" class="form-control form-control-sm" placeholder="-58.4">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fs-12 text-muted mb-1">Level H3 (dBc)</label>
                                                <input type="text" name="stations[0][h3_level]" id="h3Level_0" class="form-control form-control-sm" placeholder="-64.0">
                                            </div>
                                        </div>
                                    </div>

                                    <!-- 8. LOKASI AKTUAL & TITIK UKUR -->
                                    <div class="mb-4 p-3 rounded-3 border bg-light bg-opacity-30">
                                        <h6 class="fw-bold mb-3 pb-2 border-bottom d-flex align-items-center gap-2" style="color: #0369a1;">
                                            <span class="badge text-white px-2 py-1 fs-12" style="background: #0369a1;"><i class="fa fa-map-pin me-1"></i> 8</span>
                                            <span>LOKASI AKTUAL & TITIK UKUR</span>
                                        </h6>
                                        <div class="row g-3">
                                            <div class="col-md-3">
                                                <label class="form-label fs-12 text-muted mb-1">Aktual Latitude Tx</label>
                                                <input type="text" name="stations[0][aktual_lat]" id="aktualLat_0" class="form-control form-control-sm" placeholder="-0.494823" value="-0.494823">
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label fs-12 text-muted mb-1">Aktual Longitude Tx</label>
                                                <input type="text" name="stations[0][aktual_lng]" id="aktualLng_0" class="form-control form-control-sm" placeholder="117.143212" value="117.143212">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fs-12 text-muted mb-1">Alamat Aktual Pemancar</label>
                                                <input type="text" name="stations[0][aktual_alamat]" id="aktualAlamat_0" class="form-control form-control-sm" placeholder="Bukit Selili No. 45">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fs-12 text-muted mb-1">Perangkat / Link STL</label>
                                                <input type="text" name="stations[0][stl]" id="stl_0" class="form-control form-control-sm" placeholder="STL UHF 315.500 MHz">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fs-12 text-muted mb-1">Nomor SPT</label>
                                                <input type="text" name="stations[0][spt_no]" id="sptNo_0" class="form-control form-control-sm bg-light" placeholder="012/SPT/BALMON.64/01/2026">
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label fs-12 text-muted mb-1">Tanggal SPT</label>
                                                <input type="date" name="stations[0][spt_tgl]" id="sptTgl_0" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>">
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label fs-12 text-muted mb-1">Jenis SBK</label>
                                                <input type="text" name="stations[0][jenis_sbk]" id="jenisSbk_0" class="form-control form-control-sm" value="Pengukuran">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fs-12 text-muted mb-1">Kecamatan Titik Ukur</label>
                                                <input type="text" name="stations[0][ukur_kecamatan]" id="ukurKecamatan_0" class="form-control form-control-sm" placeholder="Kecamatan Titik Ukur">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fs-12 text-muted mb-1">Jalan / Alamat Titik Posisi Ukur</label>
                                                <input type="text" name="stations[0][ukur_jalan]" id="ukurJalan_0" class="form-control form-control-sm" placeholder="Jl. Gn. Kelua (Monitoring Mobil Unit Balmon)">
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label fs-12 text-muted mb-1">Latitude Titik Ukur</label>
                                                <input type="text" name="stations[0][ukur_lat]" id="ukurLat_0" class="form-control form-control-sm" placeholder="-0.491200">
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label fs-12 text-muted mb-1">Longitude Titik Ukur</label>
                                                <input type="text" name="stations[0][ukur_lng]" id="ukurLng_0" class="form-control form-control-sm" placeholder="117.140500">
                                            </div>
                                        </div>
                                    </div>

                                    <!-- 9. ALAT UKUR & STATUS -->
                                    <div class="mb-4 p-3 rounded-3 border bg-light bg-opacity-30">
                                        <h6 class="fw-bold mb-3 pb-2 border-bottom d-flex align-items-center gap-2" style="color: #334155;">
                                            <span class="badge text-white px-2 py-1 fs-12" style="background: #334155;"><i class="fa fa-clipboard-check me-1"></i> 9</span>
                                            <span>ALAT UKUR & STATUS KEPATUHAN</span>
                                        </h6>
                                        <div class="row g-3">
                                            <div class="col-md-4">
                                                <label class="form-label fs-12 text-muted mb-1">Merk Alat Ukur</label>
                                                <input type="text" name="stations[0][alat_merk]" id="alatMerk_0" class="form-control form-control-sm" value="ROHDE & SCHWARZ">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fs-12 text-muted mb-1">Tipe Alat Ukur</label>
                                                <input type="text" name="stations[0][alat_tipe]" id="alatTipe_0" class="form-control form-control-sm" value="PR100">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label fs-12 fw-bold text-dark mb-1">Status Kepatuhan ISR <span class="text-danger">*</span></label>
                                                <select name="stations[0][status]" id="complianceStatus_0" class="form-select form-select-sm no-bootstrap-select" required>
                                                    <option value="">-- Pilih Status Kesesuaian --</option>
                                                    <option value="Sesuai ISR" selected>Sesuai ISR (Compliant)</option>
                                                    <option value="Deviasi > batasan">Deviasi Melebihi Batas (>75 kHz)</option>
                                                    <option value="Pergeseran > batasan">Pergeseran Frekuensi (Offset) Melebihi Batas</option>
                                                    <option value="Emisi Harmonisa Melebihi Batas">Emisi Harmonisa Melebihi Batas</option>
                                                    <option value="Daya Melebihi Batas">Daya Pancar Melebihi Penetapan ISR</option>
                                                    <option value="Masa Laku Habis">Masa Laku ISR Telah Habis / Perpanjangan</option>
                                                    <option value="Tanpa ISR">Stasiun Radio FM Tanpa ISR (Ilegal)</option>
                                                    <option value="Off Air">Off Air / Tidak Memancar Saat Diukur</option>
                                                </select>
                                            </div>
                                            <div class="col-md-12">
                                                <label class="form-label fs-12 fw-bold text-dark mb-1">Catatan Teknis / Rekomendasi Petugas</label>
                                                <textarea name="stations[0][notes]" id="notes_0" class="form-control form-control-sm" rows="2" placeholder="mis. Frekuensi terpantau stabil; deviasi modulasi dalam batas wajar toleransi teknis Kemkomdigi."></textarea>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- 10. LAMPIRAN BUKTI UKUR SPEKTRUM & FOTO DOKUMENTASI -->
                                    <div class="mb-2 p-3 rounded-3 border bg-light bg-opacity-30">
                                        <h6 class="fw-bold mb-3 pb-2 border-bottom d-flex align-items-center gap-2" style="color: #1e293b;">
                                            <span class="badge text-white px-2 py-1 fs-12" style="background: #1e293b;"><i class="fa fa-camera me-1"></i> 10</span>
                                            <span>LAMPIRAN BUKTI UKUR SPEKTRUM & FOTO DOKUMENTASI</span>
                                        </h6>
                                        <div class="row g-3">
                                            <!-- 1. Capture Frekuensi Center -->
                                            <div class="col-md-4 col-sm-6">
                                                <label class="form-label fs-11 fw-semibold text-dark mb-1">1. Capture Frekuensi Center</label>
                                                <input type="file" name="file_capture_freq_center_0" class="form-control form-control-sm" accept="image/*,.pdf">
                                            </div>
                                            <!-- 2. Capture Deviasi Frekuensi -->
                                            <div class="col-md-4 col-sm-6">
                                                <label class="form-label fs-11 fw-semibold text-dark mb-1">2. Capture Deviasi Frekuensi</label>
                                                <input type="file" name="file_capture_deviation_0" class="form-control form-control-sm" accept="image/*,.pdf">
                                            </div>
                                            <!-- 3. Capture Bandwidth (OBW) -->
                                            <div class="col-md-4 col-sm-6">
                                                <label class="form-label fs-11 fw-semibold text-dark mb-1">3. Capture Bandwidth (OBW)</label>
                                                <input type="file" name="file_capture_bandwidth_0" class="form-control form-control-sm" accept="image/*,.pdf">
                                            </div>
                                            <!-- 4. Capture Level / Spurious -->
                                            <div class="col-md-4 col-sm-6">
                                                <label class="form-label fs-11 fw-semibold text-dark mb-1">4. Capture Level / Spurious</label>
                                                <input type="file" name="file_capture_spurious_0" class="form-control form-control-sm" accept="image/*,.pdf">
                                            </div>
                                            <!-- 5. Capture Kuat Medan (Field Strength) -->
                                            <div class="col-md-4 col-sm-6">
                                                <label class="form-label fs-11 fw-semibold text-dark mb-1">5. Capture Kuat Medan</label>
                                                <input type="file" name="file_capture_field_strength_0" class="form-control form-control-sm" accept="image/*,.pdf">
                                            </div>
                                            <!-- 6. Capture Harmonisa -->
                                            <div class="col-md-4 col-sm-6">
                                                <label class="form-label fs-11 fw-semibold text-dark mb-1">6. Capture Harmonisa</label>
                                                <input type="file" name="file_capture_harmonic_0" class="form-control form-control-sm" accept="image/*,.pdf">
                                            </div>
                                            <!-- 7. Foto Transmitter / Rak Pemancar -->
                                            <div class="col-md-4 col-sm-6">
                                                <label class="form-label fs-11 fw-semibold text-dark mb-1">7. Foto Transmitter / Rak</label>
                                                <input type="file" name="file_foto_transmitter_0" class="form-control form-control-sm" accept="image/*,.pdf">
                                            </div>
                                            <!-- 8. Foto Antena & Menara Tower -->
                                            <div class="col-md-4 col-sm-6">
                                                <label class="form-label fs-11 fw-semibold text-dark mb-1">8. Foto Antena & Tower</label>
                                                <input type="file" name="file_foto_antena_0" class="form-control form-control-sm" accept="image/*,.pdf">
                                            </div>
                                            <!-- 9. Foto Feeder / Kabel Koaksial -->
                                            <div class="col-md-4 col-sm-6">
                                                <label class="form-label fs-11 fw-semibold text-dark mb-1">9. Foto Feeder / Kabel</label>
                                                <input type="file" name="file_foto_feeder_0" class="form-control form-control-sm" accept="image/*,.pdf">
                                            </div>
                                            <!-- 10. Foto GPS Titik Koordinat Pemancar -->
                                            <div class="col-md-4 col-sm-6">
                                                <label class="form-label fs-11 fw-semibold text-dark mb-1">10. Foto GPS Titik Pemancar</label>
                                                <input type="file" name="file_foto_gps_tx_0" class="form-control form-control-sm" accept="image/*,.pdf">
                                            </div>
                                            <!-- 11. Foto GPS Titik Koordinat Studio -->
                                            <div class="col-md-4 col-sm-6">
                                                <label class="form-label fs-11 fw-semibold text-dark mb-1">11. Foto GPS Titik Studio</label>
                                                <input type="file" name="file_foto_gps_studio_0" class="form-control form-control-sm" accept="image/*,.pdf">
                                            </div>
                                            <!-- 12. Foto Perangkat Link STL -->
                                            <div class="col-md-4 col-sm-6">
                                                <label class="form-label fs-11 fw-semibold text-dark mb-1">12. Foto Perangkat STL</label>
                                                <input type="file" name="file_foto_stl_0" class="form-control form-control-sm" accept="image/*,.pdf">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div> <!-- /#formSectionsWrapper -->

            <!-- Bottom Action Buttons -->
                            <div class="p-4 rounded-3 border bg-white shadow-sm d-flex flex-wrap align-items-center justify-content-between gap-3 mt-4">
                                <div class="d-flex align-items-center gap-2">
                                    <button type="button" class="btn btn-outline-success btn-sm rounded-pill fw-bold px-3" onclick="addNewStationCard()">
                                        <i class="fa fa-plus-circle me-1"></i> Tambah Stasiun #<span id="nextStationNum">2</span>
                                    </button>
                                </div>

                                <div class="d-flex align-items-center gap-2">
                                    <button type="button" class="btn btn-light btn-sm rounded-pill px-4" onclick="showTab('listTab')">
                                        Batal / Kembali
                                    </button>
                                    <button type="submit" class="btn btn-success btn-md rounded-pill px-5 fw-bold shadow">
                                        <i class="fa fa-save me-1"></i> Simpan Data Pengukuran Radio FM
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- TAB 2: DRAFT LAPORAN PENGUKURAN RADIO FM (BELUM DISUBMIT) -->
