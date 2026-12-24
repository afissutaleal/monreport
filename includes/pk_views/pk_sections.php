        <?php if ($selectedCode === 'PK.1' && $selectedYear === 2026): ?>
            <!-- ============================================================ -->
            <!-- SECTION KHUSUS PK.1: MONITORING SFR DI KABUPATEN/KOTA -->
            <!-- ============================================================ -->
            <div class="d-flex align-items-center justify-content-between mb-2">
                <h5 class="fw-bold text-dark fs-14 mb-0 d-flex align-items-center" id="pk1-section-title">
                    <i class="material-symbols-outlined text-primary fs-18 me-1">checklist</i>
                    4 Parameter Kunci Evaluasi Monitoring SFR <?= ($selectedMonth === 0) ? '(Akumulatif s.d. September)' : '(Bulan ' . $monthNames[$selectedMonth] . ')' ?>
                </h5>
                <span class="fs-11 text-muted" id="pk1-section-subtitle">
                    <?= ($selectedMonth === 0) 
                        ? 'Realisasi s.d. September 2026: <strong>9 dari 10 Kab/Kota (90%), 2.015 ISR</strong>' 
                        : ($isPendingMonth 
                            ? '<span class="text-warning fw-semibold"><i class="fa fa-clock me-1"></i>Menunggu pelaksanaan bulan berjalan</span>' 
                            : 'Capaian: ' . $p1KabPct . '% (Target UPT: 80%)') ?>
                </span>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-xl-3 col-md-6 col-sm-6">
                    <div class="pk-param-card">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge badge-soft-primary fs-10 fw-bold">PARAM 1</span>
                            <?php if ($isPendingMonth): ?>
                                <span id="pk1-param1-badge" class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 fs-10 px-2 py-0.5 rounded-pill"><i class="fa fa-clock me-1"></i>Menunggu</span>
                            <?php else: ?>
                                <span id="pk1-param1-badge" class="badge <?= ($p1KabPct >= 80) ? 'bg-success text-white' : 'bg-primary text-white' ?> fs-10 px-2 py-0.5 rounded-pill">
                                    <?= ($p1KabPct >= 80) ? '<i class="fa fa-check me-1"></i>Tercapai' : 'Progres' ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <h4 class="fw-bold text-dark mb-1" id="pk1-param1-value">
                            <?= $isPendingMonth ? '- <small class="fs-11 text-muted">/ 10 Kab/Kota</small>' : $p1KabCount . ' / 10 <small class="fs-11 text-muted">Kab/Kota</small>' ?>
                        </h4>
                        <div class="fs-12 fw-semibold text-primary mb-1" id="pk1-param1-title">
                            <?= $isPendingMonth ? 'Menunggu Bulan Berjalan' : $p1KabPct . '% Kab/Kota Termonitor' ?>
                        </div>
                        <p class="fs-11 text-muted mb-0" id="pk1-param1-desc" title="<?= htmlspecialchars($p1KabList) ?>" style="line-height: 1.35; white-space: normal; word-break: normal;">
                            <?= htmlspecialchars($p1KabList) ?>
                        </p>
                    </div>
                </div>

                <div class="col-xl-3 col-md-6 col-sm-6">
                    <div class="pk-param-card">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge bg-success bg-opacity-10 text-success fs-10 fw-bold">PARAM 2</span>
                            <?php if ($isPendingMonth): ?>
                                <span id="pk1-param2-badge" class="badge bg-light text-muted border fs-10 px-2 py-0.5 rounded-pill">Menunggu</span>
                            <?php else: ?>
                                <span id="pk1-param2-badge" class="badge <?= ($p1IsrPct >= 100) ? 'bg-success text-white' : 'bg-primary text-white' ?> fs-10 px-2 py-0.5 rounded-pill">
                                    <?= $p1IsrPct ?>%
                                </span>
                            <?php endif; ?>
                        </div>
                        <h4 id="pk1-param2-value" class="fw-bold <?= $isPendingMonth ? 'text-muted' : 'text-success' ?> mb-1">
                            <?= $isPendingMonth ? '- <small class="fs-11 text-muted">/ 1.312 ISR</small>' : number_format($p1Isr, 0, ',', '.') . ' <small class="fs-11 text-muted">/ 1.312 ISR</small>' ?>
                        </h4>
                        <div id="pk1-param2-title" class="fs-12 fw-semibold <?= $isPendingMonth ? 'text-muted' : 'text-success' ?> mb-1">
                            <?= $isPendingMonth ? 'Menunggu Realisasi' : (($p1IsrPct >= 100) ? 'Target Terlampaui' : 'Progres Target') ?>
                        </div>
                        <p class="fs-11 text-muted mb-0" style="line-height: 1.3;">Target: 1.312 ISR (60% dari total 2.186 ISR di Kaltim).</p>
                    </div>
                </div>

                <div class="col-xl-3 col-md-6 col-sm-6">
                    <div class="pk-param-card">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge bg-warning bg-opacity-10 text-warning fs-10 fw-bold">PARAM 3</span>
                            <span id="pk1-param3-badge" class="badge <?= $isPendingMonth ? 'bg-light text-muted border' : 'bg-success text-white' ?> fs-10 px-2 py-0.5 rounded-pill">
                                <?= $isPendingMonth ? 'Menunggu' : '<i class="fa fa-check me-1"></i>100%' ?>
                            </span>
                        </div>
                        <h4 class="fw-bold text-dark mb-1" id="pk1-param3-value">
                            <?= $isPendingMonth ? '- <small class="fs-11 text-muted">Pengguna</small>' : number_format($p1Users, 0, ',', '.') . ' <small class="fs-11 text-muted">Pengguna</small>' ?>
                        </h4>
                        <div class="fs-12 fw-semibold text-dark mb-1" id="pk1-param3-title">
                            <?= $isPendingMonth ? 'Menunggu Realisasi' : '100% Teridentifikasi' ?>
                        </div>
                        <p class="fs-11 text-muted mb-0" style="line-height: 1.3;">Seluruh sinyal & pengguna frekuensi terdata dalam aplikasi ROL.</p>
                    </div>
                </div>

                <div class="col-xl-3 col-md-6 col-sm-6">
                    <div class="pk-param-card">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge bg-secondary bg-opacity-10 text-secondary fs-10 fw-bold">PARAM 4</span>
                            <span id="pk1-param4-badge" class="badge <?= $isPendingMonth ? 'bg-light text-muted border' : 'bg-success text-white' ?> fs-10 px-2 py-0.5 rounded-pill">
                                <?= $isPendingMonth ? 'Menunggu' : '<i class="fa fa-shield me-1"></i>Tertib' ?>
                            </span>
                        </div>
                        <h4 class="fw-bold text-dark mb-1" id="pk1-param4-value">
                            <?= $isPendingMonth ? '-' : $p1Sanksi ?> <small class="fs-11 text-muted">Pelanggaran</small>
                        </h4>
                        <div class="fs-12 fw-semibold text-secondary mb-1">Tindak Lanjut Sanksi</div>
                        <p class="fs-11 text-muted mb-0" style="line-height: 1.3;">Tidak ditemukenali pelanggaran tidak berizin (Sanksi = 0).</p>
                    </div>
                </div>
            </div>

            <!-- Strip Container PK.1 -->
            <div id="pk1-strip-container"></div>

            <!-- Charts PK.1 -->
            <div class="row g-3 mb-4">
                <div class="col-xl-8 col-lg-7">
                    <div class="card pk-chart-card p-3">
                        <div class="d-flex flex-wrap align-items-center justify-content-between mb-3 pb-2 border-bottom">
                            <div>
                                <h6 class="fw-bold text-dark mb-0 fs-13 d-flex align-items-center">
                                    <i class="material-symbols-outlined text-primary fs-18 me-1">trending_up</i>
                                    Grafik Tren Capaian Kumulatif (%) vs Target PK (80%)
                                </h6>
                                <span class="fs-11 text-muted">Progres akumulasi jumlah Kabupaten/Kota yang telah diobservasi spektrumnya</span>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge badge-soft-primary border fs-10 px-2 py-1">
                                    <i class="fa fa-bullseye me-1"></i>Target PK: 80% (8 Kab/Kota)
                                </span>
                                <span class="badge bg-success text-white fs-10 px-2 py-1">
                                    <i class="fa fa-check me-1"></i>Realisasi September: 90%
                                </span>
                            </div>
                        </div>
                        <div id="chart-sfr-capaian" style="min-height: 270px;"></div>
                    </div>
                </div>

                <div class="col-xl-4 col-lg-5">
                    <div class="card pk-chart-card p-3">
                        <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
                            <div>
                                <h6 class="fw-bold text-dark mb-0 fs-13 d-flex align-items-center">
                                    <i class="material-symbols-outlined text-success fs-18 me-1">map</i>
                                    Status 10 Kab/Kota Wilayah Kerja
                                </h6>
                                <span class="fs-11 text-muted"><?= $wilayahTermonitorCount ?> Termonitor (<?= $wilayahPct ?>%), <?= $wilayahBelumCount ?> Belum Termonitor</span>
                            </div>
                            <span class="badge bg-success text-white fs-11 px-2.5 py-1 rounded-pill"><?= $wilayahTermonitorCount ?> / 10 (<?= $wilayahPct ?>%)</span>
                        </div>

                        <div class="mb-3">
                            <div class="d-flex justify-content-between fs-11 fw-semibold mb-1">
                                <span class="text-success"><i class="fa fa-circle-check me-1"></i>Cakupan Termonitor</span>
                                <span class="text-dark fw-bold"><?= $wilayahPct ?>% dari Total Wilayah Kerja</span>
                            </div>
                            <div class="progress" style="height: 10px; border-radius: 6px; background-color: #e2e8f0;">
                                <div class="progress-bar bg-success progress-bar-striped progress-bar-animated" role="progressbar" style="width: <?= $wilayahPct ?>%;"></div>
                            </div>
                        </div>

                        <div class="d-flex flex-column gap-1.5" style="max-height: 270px; overflow-y: auto; padding-right: 4px;">
                            <?php foreach ($wilayahKerjaList as $w): ?>
                                <div class="wilayah-item <?= $w['status'] ?> d-flex align-items-center justify-content-between py-1.5 px-2.5">
                                    <div class="d-flex align-items-center me-2 text-truncate">
                                        <i class="material-symbols-outlined fs-15 me-2 <?= ($w['status'] === 'termonitor') ? 'text-success' : 'text-muted' ?>">
                                            <?= ($w['status'] === 'termonitor') ? 'check_circle' : 'schedule' ?>
                                        </i>
                                        <span class="fs-12 fw-semibold text-dark text-truncate"><?= htmlspecialchars($w['name']) ?></span>
                                    </div>
                                    <span class="badge fs-10 px-2 py-0.5 rounded-pill <?= ($w['status'] === 'termonitor') ? 'bg-success text-white' : 'bg-light text-muted border' ?>">
                                        <?= ($w['status'] === 'termonitor') ? '✓ ' . $w['since'] : $w['since'] ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-xl-6 col-lg-6">
                    <div class="card pk-chart-card p-3">
                        <div class="d-flex flex-wrap align-items-center justify-content-between mb-2 pb-2 border-bottom">
                            <div>
                                <h6 class="fw-bold text-dark mb-0 fs-13 d-flex align-items-center">
                                    <i class="material-symbols-outlined text-info fs-18 me-1">cell_tower</i>
                                    Pertumbuhan ISR Termonitor vs Target (1.312 ISR)
                                </h6>
                                <span class="fs-11 text-muted">Target 60% ISR (1.312 dari 2.186 ISR) &bull; Jan - Sep Realisasi, Okt - Des Menunggu Bulan Berjalan</span>
                            </div>
                            <div id="chart-isr-badge-container">
                                <?php if ($selectedMonth > 0 && isset($pk1MonthlyDetails[$selectedMonth])): ?>
                                    <?php if ($isPendingMonth): ?>
                                        <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 fs-10 px-2 py-1">
                                            <i class="fa fa-clock me-1"></i><?= $monthNames[$selectedMonth] ?>: Menunggu Bulan Berjalan
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 fs-10 px-2 py-1">
                                            <i class="fa fa-arrow-up me-1"></i><?= $monthNames[$selectedMonth] ?>: <?= number_format($pk1MonthlyDetails[$selectedMonth]['isr'], 0, ',', '.') ?> ISR (<?= round(($pk1MonthlyDetails[$selectedMonth]['isr'] / 1312) * 100, 1) ?>%)
                                        </span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 fs-10 px-2 py-1">
                                        <i class="fa fa-arrow-up me-1"></i>s.d. September: 2.015 ISR (153.6% - Target Terlampaui)
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div id="chart-sfr-isr" style="min-height: 250px;"></div>
                    </div>
                </div>

                <div class="col-xl-6 col-lg-6">
                    <div class="card pk-chart-card p-3">
                        <div class="d-flex flex-wrap align-items-center justify-content-between mb-2 pb-2 border-bottom">
                            <div>
                                <h6 class="fw-bold text-dark mb-0 fs-13 d-flex align-items-center">
                                    <i class="material-symbols-outlined text-warning fs-18 me-1">group</i>
                                    Tren Pengguna Frekuensi Radio Teridentifikasi
                                </h6>
                                <span class="fs-11 text-muted">Akumulasi stasiun/pengguna frekuensi dalam ROL &bull; Jan - Sep Realisasi, Okt - Des Menunggu Bulan Berjalan</span>
                            </div>
                            <div id="chart-users-badge-container">
                                <?php if ($selectedMonth > 0 && isset($pk1MonthlyDetails[$selectedMonth])): ?>
                                    <?php if ($isPendingMonth): ?>
                                        <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 fs-10 px-2 py-1">
                                            <i class="fa fa-clock me-1"></i><?= $monthNames[$selectedMonth] ?>: Menunggu Bulan Berjalan
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 fs-10 px-2 py-1">
                                            <i class="fa fa-users me-1"></i><?= $monthNames[$selectedMonth] ?>: <?= number_format($pk1MonthlyDetails[$selectedMonth]['users'], 0, ',', '.') ?> Pengguna
                                        </span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 fs-10 px-2 py-1">
                                        <i class="fa fa-users me-1"></i>s.d. September: 5.080 Pengguna Terdata
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div id="chart-sfr-users" style="min-height: 250px;"></div>
                    </div>
                </div>
            </div>

        <?php elseif ($selectedCode === 'PK.2' && $selectedYear === 2026): ?>
            <!-- ============================================================ -->
            <!-- SECTION KHUSUS PK.2: PEMERIKSAAN STASIUN (DATA RESMI 2026) -->
            <!-- ============================================================ -->
            <div class="d-flex align-items-center justify-content-between mb-2">
                <h5 class="fw-bold text-dark fs-14 mb-0 d-flex align-items-center" id="pk2-section-title">
                    <i class="material-symbols-outlined text-info fs-18 me-1">domain_verification</i>
                    4 Komponen Sasaran Pemeriksaan Stasiun Radio <?= ($selectedMonth === 0) ? '(Akumulatif)' : '(Bulan ' . $monthNames[$selectedMonth] . ')' ?>
                </h5>
                <span class="fs-11 text-muted" id="pk2-section-subtitle">
                    <?= ($selectedMonth === 0) 
                        ? 'Realisasi Kumulatif s.d. September 2026: <strong>2.188 Stasiun (91.82%)</strong>' 
                        : 'Realisasi Bulan ' . $monthNames[$selectedMonth] . ': <strong>' . number_format($p2TotalStn, 0, ',', '.') . ' Stasiun (' . number_format($p2PkPct, 2) . '%)</strong>' ?>
                </span>
            </div>

            <div class="row g-3 mb-3">
                <!-- Komponen 1: FM Siaran -->
                <div class="col-xl-3 col-sm-6">
                    <div class="pk-param-card">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge badge-soft-primary fs-10 fw-bold">PENGUKURAN SIARAN</span>
                            <span id="pk2-fm-badge" class="badge <?= ($p2FmPct >= 100) ? 'bg-success text-white' : 'bg-primary text-white' ?> fs-10 px-2 py-0.5 rounded-pill">
                                <?= ($p2FmPct >= 100) ? '<i class="fa fa-check me-1"></i>100% Tercapai' : number_format($p2FmPct, 1) . '%' ?>
                            </span>
                        </div>
                        <h4 class="fw-bold text-dark mb-1" id="pk2-fm-value"><?= $p2FmCapaian ?> / 50 <small class="fs-11 text-muted">Stasiun</small></h4>
                        <div class="fs-12 fw-semibold text-primary mb-1" id="pk2-fm-title">Radio FM Siaran (<?= number_format($p2FmPct, 2) ?>%)</div>
                        <div class="progress mb-2" style="height: 6px;">
                            <div id="pk2-fm-bar" class="progress-bar bg-primary" role="progressbar" style="width: <?= min(100, $p2FmPct) ?>%;"></div>
                        </div>
                        <p class="fs-11 text-muted mb-0" id="pk2-fm-desc" style="line-height: 1.3;">
                            <?= ($p2FmPct >= 100) ? 'Target 50 stasiun telah terpenuhi tuntas sejak bulan Juni 2026.' : 'Target tahunan 50 stasiun radio FM di wilayah kerja Kaltim.' ?>
                        </p>
                    </div>
                </div>

                <!-- Komponen 2: TV Digital -->
                <div class="col-xl-3 col-sm-6">
                    <div class="pk-param-card">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge bg-info bg-opacity-10 text-info fs-10 fw-bold">PENGUKURAN SIARAN</span>
                            <span id="pk2-tv-badge" class="badge <?= ($p2TvPct >= 100) ? 'bg-success text-white' : 'bg-info text-white' ?> fs-10 px-2 py-0.5 rounded-pill">
                                <?= ($p2TvPct >= 100) ? '<i class="fa fa-check me-1"></i>100%' : number_format($p2TvPct, 1) . '% On-Track' ?>
                            </span>
                        </div>
                        <h4 class="fw-bold text-dark mb-1" id="pk2-tv-value"><?= $p2TvCapaian ?> / 18 <small class="fs-11 text-muted">Stasiun</small></h4>
                        <div class="fs-12 fw-semibold text-info mb-1" id="pk2-tv-title">TV Digital DVB-T2 (<?= number_format($p2TvPct, 2) ?>%)</div>
                        <div class="progress mb-2" style="height: 6px;">
                            <div id="pk2-tv-bar" class="progress-bar bg-info" role="progressbar" style="width: <?= min(100, $p2TvPct) ?>%;"></div>
                        </div>
                        <p class="fs-11 text-muted mb-0" id="pk2-tv-desc" style="line-height: 1.3;">
                            Realisasi <?= $p2TvCapaian ?> dari target 18 stasiun TV Digital (sisa <?= max(0, 18 - $p2TvCapaian) ?> stasiun).
                        </p>
                    </div>
                </div>

                <!-- Komponen 3: Remote Site -->
                <div class="col-xl-3 col-sm-6">
                    <div class="pk-param-card">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge bg-warning bg-opacity-10 text-warning fs-10 fw-bold">REMOTE SITE</span>
                            <span id="pk2-remote-badge" class="badge <?= ($p2RemotePct >= 100) ? 'bg-success text-white' : 'bg-primary text-white' ?> fs-10 px-2 py-0.5 rounded-pill">
                                <?= ($p2RemotePct >= 100) ? '<i class="fa fa-check me-1"></i>100%' : number_format($p2RemotePct, 1) . '% On-Track' ?>
                            </span>
                        </div>
                        <h4 class="fw-bold text-dark mb-1" id="pk2-remote-value"><?= number_format($p2RemoteCapaian, 0, ',', '.') ?> / 2.053 <small class="fs-11 text-muted">Site</small></h4>
                        <div class="fs-12 fw-semibold text-dark mb-1" id="pk2-remote-title">Microwave Link Remote (<?= number_format($p2RemotePct, 2) ?>%)</div>
                        <div class="progress mb-2" style="height: 6px;">
                            <div id="pk2-remote-bar" class="progress-bar bg-primary" role="progressbar" style="width: <?= min(100, $p2RemotePct) ?>%;"></div>
                        </div>
                        <p class="fs-11 text-muted mb-0" style="line-height: 1.3;">Inspeksi parameter teknis microwave link operator via APSTARD.</p>
                    </div>
                </div>

                <!-- Komponen 4: Open Shelter -->
                <div class="col-xl-3 col-sm-6">
                    <div class="pk-param-card">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge bg-success bg-opacity-10 text-success fs-10 fw-bold">OPEN SHELTER</span>
                            <span id="pk2-shelter-badge" class="badge <?= ($p2ShelterPct >= 100) ? 'bg-success text-white' : 'bg-primary text-white' ?> fs-10 px-2 py-0.5 rounded-pill">
                                <?= ($p2ShelterPct >= 100) ? '<i class="fa fa-arrow-up me-1"></i>' . number_format($p2ShelterPct, 1) . '%' : number_format($p2ShelterPct, 1) . '%' ?>
                            </span>
                        </div>
                        <h4 class="fw-bold <?= ($p2ShelterPct >= 100) ? 'text-success' : 'text-dark' ?> mb-1" id="pk2-shelter-value">
                            <?= number_format($p2ShelterCapaian, 0, ',', '.') ?> / 262 <small class="fs-11 text-muted">Shelter</small>
                        </h4>
                        <div class="fs-12 fw-semibold text-success mb-1" id="pk2-shelter-title">Open Shelter (<?= number_format($p2ShelterPct, 2) ?>%)</div>
                        <div class="progress mb-2" style="height: 6px;">
                            <div id="pk2-shelter-bar" class="progress-bar bg-success" role="progressbar" style="width: <?= min(100, $p2ShelterPct) ?>%;"></div>
                        </div>
                        <p class="fs-11 text-muted mb-0" id="pk2-shelter-desc" style="line-height: 1.3;">
                            <?= ($p2ShelterPct >= 100) 
                                ? 'Melampaui target 262 shelter dengan surplus ' . ($p2ShelterCapaian - 262) . ' shelter terinspeksi.' 
                                : 'Pemeriksaan fisik shelter perangkat stasiun radio di lapangan.' ?>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Strip Container PK.2 (Dihapus) -->
            <div id="pk2-strip-container"></div>

            <!-- Charts PK.2: Tren Capaian & Komposisi Realisasi Komponen -->
            <div class="row g-3 mb-4">
                <!-- Grafik 1: Tren Capaian (%) Bulanan s.d. September -->
                <div class="col-xl-8 col-lg-7">
                    <div class="card pk-chart-card p-3">
                        <div class="d-flex flex-wrap align-items-center justify-content-between mb-3 pb-2 border-bottom">
                            <div>
                                <h6 class="fw-bold text-dark mb-0 fs-13 d-flex align-items-center">
                                    <i class="material-symbols-outlined text-primary fs-18 me-1">trending_up</i>
                                    Grafik Tren Capaian PK Pemeriksaan Stasiun (Target: 100%)
                                </h6>
                                <span class="fs-11 text-muted">Perkembangan persentase kumulatif pemeriksaan terhadap total target 2.383 stasiun</span>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge badge-soft-primary border fs-10 px-2 py-1">
                                    <i class="fa fa-bullseye me-1"></i>Target PK: 100% (2.383 Stn)
                                </span>
                                <span class="badge bg-success text-white fs-10 px-2 py-1">
                                    <i class="fa fa-check me-1"></i>Realisasi September: 91.82%
                                </span>
                            </div>
                        </div>
                        <div id="chart-pk2-capaian" style="min-height: 270px;"></div>
                    </div>
                </div>

                <!-- Status Komposisi 4 Komponen Stasiun -->
                <div class="col-xl-4 col-lg-5">
                    <div class="card pk-chart-card p-3">
                        <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
                            <div>
                                <h6 class="fw-bold text-dark mb-0 fs-13 d-flex align-items-center">
                                    <i class="material-symbols-outlined text-info fs-18 me-1">pie_chart</i>
                                    Ringkasan Komposisi Realisasi
                                </h6>
                                <span class="fs-11 text-muted">2.188 dari total 2.383 stasiun</span>
                            </div>
                            <span class="badge bg-success text-white fs-11 px-2.5 py-1 rounded-pill">91.82%</span>
                        </div>

                        <!-- Progress Bar Total 91.82% -->
                        <div class="mb-3">
                            <div class="d-flex justify-content-between fs-11 fw-semibold mb-1">
                                <span class="text-success"><i class="fa fa-circle-check me-1"></i>Total Ketercapaian</span>
                                <span class="text-dark fw-bold">2.188 / 2.383 Stasiun</span>
                            </div>
                            <div class="progress" style="height: 10px; border-radius: 6px; background-color: #e2e8f0;">
                                <div class="progress-bar bg-success progress-bar-striped progress-bar-animated" role="progressbar" style="width: 91.82%;"></div>
                            </div>
                        </div>

                        <!-- Detail Tiap Komponen -->
                        <div class="d-flex flex-column gap-2" style="max-height: 270px; overflow-y: auto;">
                            <div class="p-2 rounded border bg-light d-flex align-items-center justify-content-between">
                                <div>
                                    <span class="fs-11 fw-bold text-dark d-block">Remote Site Microwave</span>
                                    <small class="fs-10 text-muted">Target: 2.053 | Realisasi: 1.791 Site</small>
                                </div>
                                <span class="badge bg-primary text-white fs-10 px-2 py-1 rounded-pill">87.25%</span>
                            </div>

                            <div class="p-2 rounded border bg-light d-flex align-items-center justify-content-between">
                                <div>
                                    <span class="fs-11 fw-bold text-dark d-block">Open Shelter</span>
                                    <small class="fs-10 text-muted">Target: 262 | Realisasi: 330 Shelter</small>
                                </div>
                                <span class="badge bg-success text-white fs-10 px-2 py-1 rounded-pill">125.86%</span>
                            </div>

                            <div class="p-2 rounded border bg-light d-flex align-items-center justify-content-between">
                                <div>
                                    <span class="fs-11 fw-bold text-dark d-block">Radio FM Siaran</span>
                                    <small class="fs-10 text-muted">Target: 50 | Realisasi: 50 Stasiun</small>
                                </div>
                                <span class="badge bg-success text-white fs-10 px-2 py-1 rounded-pill">100.00%</span>
                            </div>

                            <div class="p-2 rounded border bg-light d-flex align-items-center justify-content-between">
                                <div>
                                    <span class="fs-11 fw-bold text-dark d-block">TV Digital DVB-T2</span>
                                    <small class="fs-10 text-muted">Target: 18 | Realisasi: 17 Stasiun</small>
                                </div>
                                <span class="badge bg-info text-white fs-10 px-2 py-1 rounded-pill">94.44%</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Charts PK.2 Row 2: Perbandingan Target vs Realisasi Komponen & Akumulasi Stasiun -->
            <div class="row g-3 mb-4">
                <div class="col-xl-6 col-lg-6">
                    <div class="card pk-chart-card p-3">
                        <div class="d-flex flex-wrap align-items-center justify-content-between mb-2 pb-2 border-bottom">
                            <div>
                                <h6 class="fw-bold text-dark mb-0 fs-13 d-flex align-items-center">
                                    <i class="material-symbols-outlined text-info fs-18 me-1">bar_chart</i>
                                    Komparasi Target vs Realisasi per Komponen (Stasiun)
                                </h6>
                                <span class="fs-11 text-muted">Perbandingan volume target sasaran dan realisasi s.d. September</span>
                            </div>
                        </div>
                        <div id="chart-pk2-components" style="min-height: 240px;"></div>
                    </div>
                </div>

                <div class="col-xl-6 col-lg-6">
                    <div class="card pk-chart-card p-3">
                        <div class="d-flex flex-wrap align-items-center justify-content-between mb-2 pb-2 border-bottom">
                            <div>
                                <h6 class="fw-bold text-dark mb-0 fs-13 d-flex align-items-center">
                                    <i class="material-symbols-outlined text-success fs-18 me-1">show_chart</i>
                                    Pertumbuhan Total Stasiun Terperiksa (Jan - Des)
                                </h6>
                                <span class="fs-11 text-muted">Lonjakan pemeriksaan stasiun radio hingga 2.188 stasiun</span>
                            </div>
                            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 fs-10 px-2 py-1">
                                <i class="fa fa-check me-1"></i>Total: 2.188 Stn
                            </span>
                        </div>
                        <div id="chart-pk2-stations" style="min-height: 240px;"></div>
                    </div>
                </div>
            </div>

        <?php elseif ($selectedCode === 'PK.3' && $selectedYear === 2026): ?>
            <!-- ============================================================ -->
            <!-- SECTION KHUSUS PK.3: PENANGANAN GANGGUAN FREKUENSI RADIO 2026 -->
            <!-- Sumber: 2 Laporan Penanganan Gangguan, BAP & SPT Balmon Samarinda -->
            <!-- Berdasarkan Sistem Trouble Ticket (laporgangguansfr.postel.go.id) -->
            <!-- ============================================================ -->
            <?php
            $filteredCases = [];
            if ($selectedMonth > 0) {
                foreach ($pk3OfficialCases as $c) {
                    if ($c['month_num'] === $selectedMonth) {
                        $filteredCases[] = $c;
                    }
                }
            } else {
                $filteredCases = $pk3OfficialCases;
            }
            ?>
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <div>
                    <h5 class="fw-bold text-dark fs-15 mb-0 d-flex align-items-center">
                        <i class="material-symbols-outlined text-danger fs-20 me-1.5">warning_amber</i>
                        Capaian Penanganan Gangguan Spektrum Frekuensi Radio (TA 2026)
                    </h5>
                    <span class="fs-11 text-muted">
                        Sumber Resmi: 2 Kasus Aduan Terverifikasi • SPT 46/2026 & SPT 113/2026 • BAP T-67 & T-228 • Balai Monitor SFR Kelas I Samarinda
                    </span>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-success text-white fs-12 px-3 py-1.5 rounded-pill shadow-sm">
                        <i class="fa fa-circle-check me-1"></i>Realisasi: 100.0% (Target: 100%)
                    </span>
                    <a href="monitoring_penanganan_gangguan.php" class="btn btn-outline-danger btn-sm rounded-pill px-3">
                        <i class="material-symbols-outlined fs-16 align-middle me-1">report_problem</i> Menu Penanganan Gangguan
                    </a>
                    <a href="https://laporgangguansfr.postel.go.id" target="_blank" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                        <i class="material-symbols-outlined fs-16 align-middle me-1">troubleshoot</i> Portal Trouble Ticket SFR
                    </a>
                </div>
            </div>

            <!-- 4 KARTU PARAMETER EKSEKUTIF PENANGANAN GANGGUAN SFR -->
            <div class="row g-3 mb-4">
                <!-- Param 1: Total Pengaduan Masuk -->
                <div class="col-xl-3 col-sm-6">
                    <div class="pk-param-card h-100 p-3 rounded-3" style="background: #ffffff; border: 1px solid rgba(10, 22, 40, 0.08); box-shadow: 0 1px 3px rgba(10, 22, 40, 0.03);">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge bg-danger bg-opacity-10 text-danger fs-10 fw-bold">PENGADUAN MASUK</span>
                            <span id="pk3-param1-badge" class="badge bg-danger text-white fs-10 px-2 py-0.5 rounded-pill">
                                <?= ($selectedMonth === 0) ? '2 Aduan Resmi' : (($selectedMonth === 4 || $selectedMonth === 8) ? '1 Aduan Resmi' : 'Nihil Aduan') ?>
                            </span>
                        </div>
                        <h4 class="fw-bold text-dark mb-1" id="pk3-param1-val">
                            <?= ($selectedMonth === 0) ? '2 <small class="fs-13 text-muted">/ 2 Aduan</small>' : (($selectedMonth === 4 || $selectedMonth === 8) ? '1 <small class="fs-13 text-muted">Aduan Masuk</small>' : '0 <small class="fs-13 text-muted">Aduan</small>') ?>
                        </h4>
                        <div class="fs-12 fw-semibold text-danger mb-1">Pengaduan Pemegang IPFR/ISR</div>
                        <div class="progress mb-2" style="height: 6px;">
                            <div class="progress-bar bg-danger" role="progressbar" style="width: <?= ($selectedMonth === 0 || $selectedMonth === 4 || $selectedMonth === 8) ? '100' : '0' ?>%;"></div>
                        </div>
                        <p class="fs-11 text-muted mb-0" id="pk3-param1-desc" style="line-height: 1.35;">
                            <?= ($selectedMonth === 0) ? 'PT. Kideco Jaya Agung (April) dan PT. Multi Harapan Utama (Agustus).' : (($selectedMonth === 4) ? 'Laporan Pengaduan No. 145/180/C/III/2026-01 PT. Kideco Jaya Agung.' : (($selectedMonth === 8) ? 'Laporan Pengaduan No. 0458/OL/MHU-KTT/VII/2026 PT. Multi Harapan Utama.' : 'Tidak ada laporan pengaduan gangguan frekuensi pada bulan ' . ($monthNames[$selectedMonth] ?? '') . ' 2026.')) ?>
                        </p>
                    </div>
                </div>

                <!-- Param 2: Tingkat Penyelesaian Gangguan -->
                <div class="col-xl-3 col-sm-6">
                    <div class="pk-param-card h-100 p-3 rounded-3" style="background: #ffffff; border: 1px solid rgba(10, 22, 40, 0.08); box-shadow: 0 1px 3px rgba(10, 22, 40, 0.03);">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge bg-success bg-opacity-10 text-success fs-10 fw-bold">STATUS PENYELESAIAN</span>
                            <span id="pk3-param2-badge" class="badge bg-success text-white fs-10 px-2 py-0.5 rounded-pill">
                                <i class="fa fa-check-circle me-1"></i>Clean 100%
                            </span>
                        </div>
                        <h4 class="fw-bold text-success mb-1" id="pk3-param2-val">
                            100.0% <small class="fs-13 text-muted"><?= ($selectedMonth === 0) ? '(2/2 Kasus)' : (($selectedMonth === 4 || $selectedMonth === 8) ? '(1/1 Kasus)' : '(Kondusif)') ?></small>
                        </h4>
                        <div class="fs-12 fw-semibold text-success mb-1">Terselesaikan Tuntas</div>
                        <div class="progress mb-2" style="height: 6px;">
                            <div class="progress-bar bg-success" role="progressbar" style="width: 100%;"></div>
                        </div>
                        <p class="fs-11 text-muted mb-0" id="pk3-param2-desc" style="line-height: 1.35;">
                            Seluruh gangguan berhasil dilokalisir, dieliminasi sumbernya, dan diterbitkan Berita Acara Pemeriksaan (BAP) bebas gangguan.
                        </p>
                    </div>
                </div>

                <!-- Param 3: Entitas & Layanan Terlindungi -->
                <div class="col-xl-3 col-sm-6">
                    <div class="pk-param-card h-100 p-3 rounded-3" style="background: #ffffff; border: 1px solid rgba(10, 22, 40, 0.08); box-shadow: 0 1px 3px rgba(10, 22, 40, 0.03);">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge bg-primary bg-opacity-10 text-primary fs-10 fw-bold">ENTITAS TERLINDUNGI</span>
                            <span id="pk3-param3-badge" class="badge bg-primary text-white fs-10 px-2 py-0.5 rounded-pill">
                                <?= ($selectedMonth === 0) ? '2 Perusahaan' : (($selectedMonth === 4 || $selectedMonth === 8) ? '1 Perusahaan' : 'Kondusif') ?>
                            </span>
                        </div>
                        <h4 class="fw-bold text-dark mb-1" id="pk3-param3-val">
                            <?= ($selectedMonth === 0) ? '2 <small class="fs-13 text-muted">Badan Usaha</small>' : (($selectedMonth === 4) ? 'PT. Kideco' : (($selectedMonth === 8) ? 'PT. MHU' : '- <small class="fs-13 text-muted">Nihil</small>')) ?>
                        </h4>
                        <div class="fs-12 fw-semibold text-primary mb-1">Radio Komunikasi Tambang</div>
                        <div class="progress mb-2" style="height: 6px;">
                            <div class="progress-bar bg-primary" role="progressbar" style="width: <?= ($selectedMonth === 0 || $selectedMonth === 4 || $selectedMonth === 8) ? '100' : '0' ?>%;"></div>
                        </div>
                        <p class="fs-11 text-muted mb-0" id="pk3-param3-desc" style="line-height: 1.35;">
                            Perlindungan kontinuitas frekuensi radio keselamatan kerja operasional pertambangan vital di Kab. Paser & Kab. Kutai Kartanegara.
                        </p>
                    </div>
                </div>

                <!-- Param 4: Kepatuhan Respon & SLA -->
                <div class="col-xl-3 col-sm-6">
                    <div class="pk-param-card h-100 p-3 rounded-3" style="background: #ffffff; border: 1px solid rgba(10, 22, 40, 0.08); box-shadow: 0 1px 3px rgba(10, 22, 40, 0.03);">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge bg-info bg-opacity-10 text-info fs-10 fw-bold">KEPATUHAN SLA</span>
                            <span id="pk3-param4-badge" class="badge bg-info text-white fs-10 px-2 py-0.5 rounded-pill">
                                <i class="fa fa-bolt me-1"></i>SOP Terpenuhi
                            </span>
                        </div>
                        <h4 class="fw-bold text-dark mb-1" id="pk3-param4-val">
                            &lt; 24 Jam <small class="fs-13 text-muted">Respon</small>
                        </h4>
                        <div class="fs-12 fw-semibold text-info mb-1">Standar Layanan Ditjen SDPPI</div>
                        <div class="progress mb-2" style="height: 6px;">
                            <div class="progress-bar bg-info" role="progressbar" style="width: 100%;"></div>
                        </div>
                        <p class="fs-11 text-muted mb-0" id="pk3-param4-desc" style="line-height: 1.35;">
                            Penerbitan Surat Perintah Tugas (SPT) dan koordinasi penanganan lapangan dilaksanakan cepat dengan durasi penanganan 4–5 hari kerja.
                        </p>
                    </div>
                </div>
            </div>

            <!-- 2 DATA KASUS PENANGANAN GANGGUAN FREKUENSI RADIO RIIL 2026 -->
            <div class="card border rounded-3 mb-4 overflow-hidden" style="border: 1px solid rgba(10, 22, 40, 0.08) !important; box-shadow: 0 1px 3px rgba(10, 22, 40, 0.03);">
                <div class="p-3 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2" style="background: #fef2f2;">
                    <div>
                        <h6 class="fw-bold text-danger mb-1 fs-13 d-flex align-items-center">
                            <i class="material-symbols-outlined text-danger fs-18 me-1.5">fact_check</i>
                            Daftar 2 Kasus Riil Penanganan Gangguan Frekuensi Radio Resmi Balmon Samarinda TA 2026
                        </h6>
                        <span class="fs-11 text-muted">
                            Data resmi penanganan aduan gangguan spektrum frekuensi radio berdasarkan surat pengaduan pemohon, SPT, dan Berita Acara Pemeriksaan (BAP).
                        </span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-danger text-white fs-11 px-2.5 py-1 rounded-pill">
                            <i class="fa fa-radio me-1"></i>2 Kasus Pengaduan
                        </span>
                        <span class="badge bg-success text-white fs-11 px-2.5 py-1 rounded-pill">
                            <i class="fa fa-check-double me-1"></i>100% Selesai Tuntas
                        </span>
                    </div>
                </div>

                <div class="p-3">
                    <?php if (empty($filteredCases)): ?>
                        <div class="text-center py-4 my-2">
                            <div class="rounded-circle bg-light d-inline-flex align-items-center justify-content-center mb-2" style="width: 50px; height: 50px;">
                                <i class="material-symbols-outlined fs-24 text-muted">verified</i>
                            </div>
                            <h6 class="fw-bold text-dark fs-13 mb-1">Tidak Ada Kegiatan Penanganan Gangguan pada Bulan <?= htmlspecialchars($monthNames[$selectedMonth] ?? '') ?></h6>
                            <p class="fs-12 text-muted mb-2">Pada bulan ini tidak terdapat laporan pengaduan gangguan frekuensi radio dari pemegang izin (Spektrum Kondusif).</p>
                            <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3" onclick="selectMonthRealtime(0)">
                                Tampilkan Semua Kasus (2 Kasus TA 2026)
                            </button>
                        </div>
                    <?php else: ?>
                        <div class="row g-3">
                            <?php foreach ($filteredCases as $case): ?>
                                <div class="col-xl-6 col-12" id="case-card-<?= $case['id'] ?>">
                                    <div class="card h-100 border rounded-3 p-3 position-relative" style="background: #ffffff; border: 1px solid rgba(10, 22, 40, 0.1) !important; box-shadow: 0 2px 4px rgba(10,22,40,0.04);">
                                        <div class="d-flex align-items-start justify-content-between mb-2">
                                            <div>
                                                <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                                                    <span class="badge bg-danger text-white fs-10 px-2 py-0.5 rounded-pill font-monospace">
                                                        KASUS #<?= str_pad($case['id'], 2, '0', STR_PAD_LEFT) ?>
                                                    </span>
                                                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 fs-10 px-2 py-0.5 rounded-pill">
                                                        Bulan <?= htmlspecialchars($case['month_name']) ?> 2026
                                                    </span>
                                                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 fs-10 px-2 py-0.5 rounded-pill">
                                                        <i class="fa fa-check me-0.5"></i><?= htmlspecialchars($case['resolution_badge']) ?>
                                                    </span>
                                                </div>
                                                <h5 class="fw-bold text-dark fs-14 mb-0">
                                                    <?= htmlspecialchars($case['pelapor']) ?>
                                                </h5>
                                                <span class="fs-11 text-muted">
                                                    <i class="fa fa-location-dot me-1 text-danger"></i><?= htmlspecialchars($case['location']) ?> (<?= htmlspecialchars($case['sub_location']) ?>)
                                                </span>
                                            </div>
                                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-2.5 py-1 fs-11" onclick="showKasusDetail(<?= $case['id'] ?>)">
                                                <i class="fa fa-eye me-1"></i>Detail BAP
                                            </button>
                                        </div>

                                        <div class="p-2.5 rounded-3 bg-light border mb-2.5 fs-11">
                                            <div class="row g-2">
                                                <div class="col-sm-6">
                                                    <span class="text-muted d-block fs-10 text-uppercase fw-semibold">Surat Pengaduan:</span>
                                                    <strong class="text-dark font-monospace"><?= htmlspecialchars($case['complaint_number']) ?></strong>
                                                    <div class="text-muted fs-10">Tgl: <?= htmlspecialchars($case['complaint_date']) ?></div>
                                                </div>
                                                <div class="col-sm-6">
                                                    <span class="text-muted d-block fs-10 text-uppercase fw-semibold">Surat Perintah Tugas (SPT):</span>
                                                    <strong class="text-primary font-monospace"><?= htmlspecialchars($case['spt_number']) ?></strong>
                                                    <div class="text-muted fs-10">Pelaksanaan: <?= htmlspecialchars($case['execution_dates']) ?></div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="fs-11 mb-2">
                                            <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                                                <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 fs-10 font-monospace">
                                                    <i class="fa fa-wave-square me-1"></i>Frekuensi: <?= htmlspecialchars($case['frequency']) ?>
                                                </span>
                                                <span class="badge bg-light text-dark border fs-10">
                                                    <?= htmlspecialchars($case['affected_service']) ?>
                                                </span>
                                            </div>
                                            <div class="text-muted fs-10 mb-1">
                                                No. ISR: <span class="font-monospace text-dark"><?= htmlspecialchars($case['isr_numbers']) ?></span>
                                            </div>
                                        </div>

                                        <div class="p-2 rounded border mb-2" style="background: #fef2f2; border-color: #fecaca !important;">
                                            <span class="text-danger fw-bold fs-10 d-block text-uppercase"><i class="fa fa-triangle-exclamation me-1"></i>Sumber Interferensi / Gangguan Teridentifikasi:</span>
                                            <span class="fs-11 text-dark" style="line-height: 1.35;"><?= htmlspecialchars($case['source_identified']) ?></span>
                                        </div>

                                        <div class="p-2 rounded border mb-2" style="background: #f0fdf4; border-color: #bbf7d0 !important;">
                                            <span class="text-success fw-bold fs-10 d-block text-uppercase"><i class="fa fa-screwdriver-wrench me-1"></i>Tindakan Lokalisir & Penanganan Teknis:</span>
                                            <span class="fs-11 text-dark" style="line-height: 1.35;"><?= htmlspecialchars($case['action_taken']) ?></span>
                                        </div>

                                        <div class="mt-auto pt-2 border-top d-flex flex-wrap align-items-center justify-content-between gap-2 fs-11 text-muted">
                                            <div>
                                                <span class="d-block">Ketua Tim: <strong class="text-dark"><?= explode(' (', $case['team_leader'])[0] ?></strong></span>
                                                <small class="text-muted fs-10">BAP: <?= htmlspecialchars($case['bap_number']) ?></small>
                                            </div>
                                            <button type="button" class="btn btn-sm btn-success text-white rounded-pill px-3 py-1 fs-11 shadow-sm fw-semibold" onclick="showKasusDetail(<?= $case['id'] ?>)">
                                                <i class="fa fa-file-circle-check me-1"></i>Lihat Lembar Verifikasi
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- GRAFIK KOMPARASI & STATUS TROUBLE TICKET PK.3 -->
            <div class="row g-3 mb-4">
                <div class="col-xl-8 col-lg-7">
                    <div class="card pk-chart-card p-3 h-100">
                        <div class="d-flex flex-wrap align-items-center justify-content-between mb-3 pb-2 border-bottom">
                            <div>
                                <h6 class="fw-bold text-dark mb-0 fs-13 d-flex align-items-center">
                                    <i class="material-symbols-outlined text-danger fs-18 me-1">analytics</i>
                                    Distribusi Trouble Ticket & Penanganan Gangguan SFR per Bulan (TA 2026)
                                </h6>
                                <span class="fs-11 text-muted">Perbandingan laporan pengaduan masuk dan aduan yang berhasil diselesaikan tuntas (Clean Status)</span>
                            </div>
                            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 fs-10 px-2 py-1">
                                <i class="fa fa-circle-check me-1"></i>100% Selesai Tuntas
                            </span>
                        </div>
                        <div id="chart-pk3-gangguan" style="min-height: 250px;"></div>
                    </div>
                </div>

                <div class="col-xl-4 col-lg-5">
                    <div class="card pk-chart-card p-3 h-100">
                        <div class="d-flex flex-wrap align-items-center justify-content-between mb-3 pb-2 border-bottom">
                            <div>
                                <h6 class="fw-bold text-dark mb-0 fs-13 d-flex align-items-center">
                                    <i class="material-symbols-outlined text-info fs-18 me-1">verified_user</i>
                                    Kepatuhan SOP & Standar Layanan
                                </h6>
                                <span class="fs-11 text-muted">Indeks Kinerja Penanganan Aduan UPT</span>
                            </div>
                            <span class="badge bg-primary text-white fs-10 px-2 py-0.5 rounded-pill">SOP Ditjen SDPPI</span>
                        </div>

                        <div class="d-flex flex-column gap-2.5">
                            <div class="p-2.5 rounded border bg-light">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="fs-11 fw-bold text-dark">Rasio Penyelesaian (Resolution Rate)</span>
                                    <span class="badge bg-success text-white fs-10">100.0%</span>
                                </div>
                                <div class="progress mb-1" style="height: 6px;">
                                    <div class="progress-bar bg-success" style="width: 100%;"></div>
                                </div>
                                <small class="text-muted fs-10">2 dari 2 aduan selesai 100% tanpa tunggakan tiket.</small>
                            </div>

                            <div class="p-2.5 rounded border bg-light">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="fs-11 fw-bold text-dark">Waktu Tanggap Penerbitan SPT</span>
                                    <span class="badge bg-primary text-white fs-10">&lt; 24 Jam</span>
                                </div>
                                <div class="progress mb-1" style="height: 6px;">
                                    <div class="progress-bar bg-primary" style="width: 100%;"></div>
                                </div>
                                <small class="text-muted fs-10">SOP dinas keselamatan: max 1x24 jam, dinas lainnya: max 7x24 jam.</small>
                            </div>

                            <div class="p-2.5 rounded border bg-light">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="fs-11 fw-bold text-dark">Kelengkapan Berita Acara (BAP)</span>
                                    <span class="badge bg-success text-white fs-10">100% Lengkap</span>
                                </div>
                                <div class="progress mb-1" style="height: 6px;">
                                    <div class="progress-bar bg-success" style="width: 100%;"></div>
                                </div>
                                <small class="text-muted fs-10">BAP T-67, T-68, T-228, T-229 & Teguran T-444 tervalidasi.</small>
                            </div>

                            <div class="p-2.5 rounded border bg-light">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="fs-11 fw-bold text-dark">Status Sistem Trouble Ticket</span>
                                    <span class="badge bg-dark text-white fs-10">All Closed</span>
                                </div>
                                <small class="text-muted fs-10">Tiket laporgangguansfr.postel.go.id tertutup sempurna.</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        <?php elseif ($selectedCode === 'PK.4' && $selectedYear === 2026): ?>
            <!-- ============================================================ -->
            <!-- SECTION KHUSUS PK.4: PENGAWASAN ALAT & PERANGKAT TELEKOMUNIKASI (APT) 2026 -->
            <!-- Sumber: Laporan Capaian PK APT Periode September 2026 (Cutoff 01 Oktober 2026) -->
            <!-- ============================================================ -->
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <div>
                    <h5 class="fw-bold text-dark fs-15 mb-0 d-flex align-items-center">
                        <i class="material-symbols-outlined text-warning fs-20 me-1.5">devices_other</i>
                        Capaian PK Pengawasan Alat dan/atau Perangkat Telekomunikasi (TA 2026)
                    </h5>
                    <span class="fs-11 text-muted">
                        Sumber Resmi: Laporan Capaian PK APT Cutoff 01 Oktober 2026 • Ditandatangani Kepala Balai Monitor <strong>Edi Mulyono</strong> (05 Oktober 2026)
                    </span>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-warning text-dark btn-sm rounded-pill px-3 shadow-sm fw-bold" data-bs-toggle="modal" data-bs-target="#modalInputMonApt">
                        <i class="material-symbols-outlined fs-16 align-middle me-1">add_circle</i> + Input Data Monitoring APT
                    </button>
                    <a href="monitoring_alat.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                        <i class="material-symbols-outlined fs-16 align-middle me-1">list_alt</i> Menu Monitoring Alat
                    </a>
                    <a href="https://smart.postel.go.id" target="_blank" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                        <i class="material-symbols-outlined fs-16 align-middle me-1">open_in_new</i> Portal SMART
                    </a>
                </div>
            </div>

            <!-- 4 Parameter Kunci PK.4 Sesuai Laporan Resmi -->
            <div class="row g-3 mb-4">
                <!-- Komponen 1: 16 Jenis Perangkat & 3 Prioritas Utama -->
                <div class="col-xl-3 col-sm-6">
                    <div class="pk-param-card h-100">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge bg-warning bg-opacity-10 text-dark fs-10 fw-bold">JENIS PERANGKAT</span>
                            <span class="badge bg-success text-white fs-10 px-2 py-0.5 rounded-pill">
                                <i class="fa fa-check me-1"></i>16 Kategori
                            </span>
                        </div>
                        <h4 class="fw-bold text-dark mb-1">16 <small class="fs-11 text-muted">Kategori</small></h4>
                        <div class="fs-12 fw-semibold text-warning mb-1">3 Prioritas Utama Terpenuhi</div>
                        <div class="progress mb-2" style="height: 6px;">
                            <div class="progress-bar bg-warning" role="progressbar" style="width: 100%;"></div>
                        </div>
                        <p class="fs-11 text-muted mb-0" style="line-height: 1.35;">
                            Prioritas: <strong>Mobile Transceiver/Rig, Handy Talkie, Wireless Access Point</strong>, didukung Microwavelink & Low Power.
                        </p>
                    </div>
                </div>

                <!-- Komponen 2: Cakupan Wilayah Kerja (8 Kab/Kota) -->
                <div class="col-xl-3 col-sm-6">
                    <div class="pk-param-card h-100">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge bg-primary bg-opacity-10 text-primary fs-10 fw-bold">CAKUPAN WILAYAH</span>
                            <span class="badge bg-success text-white fs-10 px-2 py-0.5 rounded-pill">
                                <i class="fa fa-circle-check me-1"></i>100% Target
                            </span>
                        </div>
                        <h4 class="fw-bold text-success mb-1">8 / 8 <small class="fs-11 text-muted">Kab/Kota</small></h4>
                        <div class="fs-12 fw-semibold text-success mb-1">Target Wilayah di-Monitor (100%)</div>
                        <div class="progress mb-2" style="height: 6px;">
                            <div class="progress-bar bg-success" role="progressbar" style="width: 100%;"></div>
                        </div>
                        <p class="fs-11 text-muted mb-0" style="line-height: 1.35;">
                            Target 8 kali / 8 Kab/Kota di-monitor telah tercapai penuh s.d. September 2026.
                        </p>
                    </div>
                </div>

                <!-- Komponen 3: Sampling Unit Perangkat (1.052 / 300) -->
                <div class="col-xl-3 col-sm-6">
                    <div class="pk-param-card h-100">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge bg-info bg-opacity-10 text-info fs-10 fw-bold">VOLUME SAMPLING</span>
                            <span class="badge bg-success text-white fs-10 px-2 py-0.5 rounded-pill">
                                100% Bobot PK
                            </span>
                        </div>
                        <h4 class="fw-bold text-dark mb-1">1.052 / 300 <small class="fs-11 text-muted">Perangkat</small></h4>
                        <div class="fs-12 fw-semibold text-primary mb-1">Termonitor (350.7% Realisasi Fisik)</div>
                        <div class="progress mb-2" style="height: 6px;">
                            <div class="progress-bar bg-primary" role="progressbar" style="width: 100%;"></div>
                        </div>
                        <p class="fs-11 text-muted mb-0" style="line-height: 1.35;">
                            Target 300 perangkat terlampaui dengan 1.052 unit termonitor di gerai ritel, BTS, & transmisi.
                        </p>
                    </div>
                </div>

                <!-- Komponen 4: Kepatuhan & Sertifikasi (100% Patuh) -->
                <div class="col-xl-3 col-sm-6">
                    <div class="pk-param-card h-100">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge bg-success bg-opacity-10 text-success fs-10 fw-bold">SERTIFIKASI & KEPATUHAN</span>
                            <span class="badge bg-success text-white fs-10 px-2 py-0.5 rounded-pill">
                                <i class="fa fa-shield me-1"></i>0 Pelanggaran
                            </span>
                        </div>
                        <h4 class="fw-bold text-success mb-1">1.052 <small class="fs-11 text-muted">Unit Bersertifikat</small></h4>
                        <div class="fs-12 fw-semibold text-success mb-1">Tingkat Kepatuhan (100.0%)</div>
                        <div class="progress mb-2" style="height: 6px;">
                            <div class="progress-bar bg-success" role="progressbar" style="width: 100%;"></div>
                        </div>
                        <p class="fs-11 text-muted mb-0" style="line-height: 1.35;">
                            Seluruh 1.052 perangkat memiliki sertifikat resmi SDPPI, dilaporkan di Aplikasi SMART.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Box Rumus & Analisa Hasil Pengukuran Resmi (Sesuai Hal. 5 & 6 Dokumen) -->
            <div class="card border rounded-3 p-3 mb-4" style="background: linear-gradient(135deg, #f0fdf4 0%, #ffffff 100%); border: 1px solid #bbf7d0 !important; box-shadow: 0 2px 6px rgba(16, 185, 129, 0.08);">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-success text-white fs-11 px-2.5 py-1 rounded-pill">
                            <i class="fa fa-calculator me-1"></i> Rumus Perhitungan Bobot Capaian PK (Hal. 5 & 6)
                        </span>
                        <span class="fs-12 text-muted fw-semibold">
                            Nota Dinas Direktur Pengendalian Infrastruktur Digital No: 224/DJID.6/PR.04.01/02/2026
                        </span>
                    </div>
                    <span class="badge bg-success text-white fs-12 px-3 py-1 rounded-pill fw-bold">
                        <i class="fa fa-circle-check me-1"></i> Capaian Kinerja PK.4 = 100.00%
                    </span>
                </div>

                <div class="p-3 bg-white rounded-3 border text-center my-2 shadow-sm">
                    <div class="fs-14 fw-bold text-dark font-monospace mb-1">
                        ( <span class="text-primary">1.052 Perangkat bersertifikat</span> + <span class="text-secondary">0 Pelanggaran Perangkat</span> ) ÷ <span class="text-danger">300 Target Perangkat termonitor</span> × 100% = <span class="text-success fs-16 fw-bolder">100%</span>
                    </div>
                    <small class="text-muted fs-11 fst-italic d-block">
                        "Hasil capaian untuk perhitungan Alat dan/atau Perangkat Telekomunikasi di 8 (Delapan) Kabupaten atau Kota dengan jumlah termonitor sebanyak 1052 Perangkat, Maka Persentase (%) capaian kegiatan monitoring Alat Telekomunikasi dan/atau Perangkat Telekomunikasi berdasarkan rumus perhitungan PK monitoring bahwa bobot capaian kegiatan pemeriksaan sebesar 100%."
                    </small>
                </div>

                <div class="d-flex flex-wrap align-items-center justify-content-between fs-11 text-muted pt-2 border-top">
                    <div>
                        <i class="fa fa-file-signature text-primary me-1"></i>
                        <strong>Penandatangan:</strong> Edi Mulyono (Kepala Balai Monitor SFR & ID Kelas I Samarinda)
                    </div>
                    <div>
                        <i class="fa fa-calendar-check text-success me-1"></i>
                        <strong>Tanggal Dokumen:</strong> Samarinda, 05 Oktober 2026 (Cutoff Data per Tanggal 01 Oktober 2026)
                    </div>
                </div>
            </div>

            <!-- Tabel 1. Jumlah Alat dan/atau Perangkat Telekomunikasi Termonitor (Hal. 5 Dokumen Resmi) -->
            <div class="card border rounded-3 p-3 mb-4" style="background: #ffffff; border: 1px solid rgba(10, 22, 40, 0.08) !important; box-shadow: 0 1px 3px rgba(10, 22, 40, 0.03);">
                <div class="d-flex flex-wrap align-items-center justify-content-between pb-2 mb-3 border-bottom">
                    <div>
                        <h6 class="fw-bold text-dark mb-0 fs-13 d-flex align-items-center">
                            <i class="material-symbols-outlined text-primary fs-18 me-1.5">table_chart</i>
                            Tabel 1. Jumlah Alat dan/atau Perangkat Telekomunikasi Termonitor (Sesuai Laporan Resmi)
                        </h6>
                        <span class="fs-11 text-muted">Rekapitulasi resmi pengawasan di 8 Kabupaten/Kota wilayah kerja Balai Monitor Samarinda s.d. September 2026</span>
                    </div>
                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 fs-11 px-2.5 py-1">
                        Total 1.052 Perangkat • 100% Bersertifikasi
                    </span>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover table-sm align-middle fs-12 mb-0">
                        <thead class="bg-light text-dark">
                            <tr>
                                <th class="text-center" style="width: 45px;">No</th>
                                <th>Wilayah Kabupaten / Kota</th>
                                <th class="text-center">Jumlah Perangkat Termonitor</th>
                                <th class="text-center text-success">Perangkat Bersertifikasi</th>
                                <th class="text-center text-danger">Perangkat Tidak Bersertifikasi</th>
                                <th class="text-center">Tingkat Kepatuhan</th>
                                <th>Dasar SPT Pelaksanaan</th>
                                <th class="text-center">Status SMART</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pk4Table1Official as $noT1 => $t1): ?>
                                <tr>
                                    <td class="text-center fw-bold text-muted"><?= $noT1 ?></td>
                                    <td class="fw-bold text-dark">
                                        <i class="material-symbols-outlined fs-15 text-primary align-middle me-1">location_on</i>
                                        <?= htmlspecialchars($t1['wilayah']) ?>
                                    </td>
                                    <td class="text-center fw-bold text-dark fs-13">
                                        <?= number_format($t1['termonitor'], 0, ',', '.') ?> Unit
                                    </td>
                                    <td class="text-center fw-bold text-success fs-13">
                                        <?= number_format($t1['bersertifikasi'], 0, ',', '.') ?> Unit
                                    </td>
                                    <td class="text-center fw-bold text-muted">
                                        <?= $t1['tidak_bersertifikasi'] ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 fs-11 px-2 py-0.5 rounded-pill">
                                            100% Patuh
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border fs-10 font-monospace">
                                            SPT <?= htmlspecialchars($t1['spt']) ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-success text-white fs-10 px-2 py-0.5 rounded-pill">
                                            <i class="fa fa-check me-1"></i>Terinput SMART
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="bg-light fw-bold text-dark" style="border-top: 2px solid #cbd5e1;">
                            <tr>
                                <td colspan="2" class="text-center text-uppercase fs-12">Total Termonitor</td>
                                <td class="text-center fs-14 text-primary fw-bolder">1.052 Unit</td>
                                <td class="text-center fs-14 text-success fw-bolder">1.052 Unit</td>
                                <td class="text-center fs-14 text-muted fw-bolder">0</td>
                                <td class="text-center text-success fs-12">100.0%</td>
                                <td><span class="badge bg-primary text-white fs-10">8 Paket SPT</span></td>
                                <td class="text-center"><span class="badge bg-success text-white fs-10">100% SMART</span></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <!-- Rincian Pelaksanaan 8 Paket Penugasan SPT (Sesuai Lampiran Detail 1.052 Perangkat) -->
            <div class="card border rounded-3 p-3 mb-4" style="background: #ffffff; border: 1px solid rgba(10, 22, 40, 0.08) !important; box-shadow: 0 1px 3px rgba(10, 22, 40, 0.03);">
                <div class="d-flex flex-wrap align-items-center justify-content-between pb-2 mb-3 border-bottom">
                    <div>
                        <h6 class="fw-bold text-dark mb-0 fs-13 d-flex align-items-center">
                            <i class="material-symbols-outlined text-primary fs-18 me-1.5">assignment</i>
                            Rincian Pelaksanaan 8 Paket Penugasan SPT Pengawasan APT (Periode 01 Januari s.d. 01 Oktober 2026)
                        </h6>
                        <span class="fs-11 text-muted">Daftar Surat Perintah Tugas (SPT) pelaksanaan pemantauan gerai pedagang, stasiun penyiaran, dan hop link seluler</span>
                    </div>
                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 fs-11 px-2.5 py-1">
                        8 Pelaksanaan SPT • 1.052 Unit
                    </span>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover table-sm align-middle fs-12 mb-0">
                        <thead class="bg-light text-dark">
                            <tr>
                                <th class="text-center" style="width: 40px;">No</th>
                                <th style="min-width: 170px;">Nomor SPT & Periode</th>
                                <th style="min-width: 140px;">Wilayah & Bulan</th>
                                <th style="min-width: 180px;">Target Pelaku Usaha / Stasiun</th>
                                <th class="text-center" style="width: 85px;">Kategori</th>
                                <th class="text-center" style="width: 90px;">Jumlah</th>
                                <th style="min-width: 250px;">Sampel Perangkat Diperiksa</th>
                                <th class="text-center" style="width: 100px;">Kepatuhan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pk4SptDetails as $noSpt => $sptItem): ?>
                                <tr>
                                    <td class="text-center fw-bold text-muted"><?= $noSpt + 1 ?></td>
                                    <td>
                                        <div class="fw-bold text-dark font-monospace fs-11"><?= htmlspecialchars($sptItem['spt']) ?></div>
                                        <small class="text-muted fs-10"><i class="fa fa-calendar-alt me-1"></i><?= htmlspecialchars($sptItem['dates']) ?></small>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-primary fs-12"><?= htmlspecialchars($sptItem['kab_kota']) ?></div>
                                        <small class="text-muted fs-10"><?= htmlspecialchars($sptItem['month']) ?></small>
                                    </td>
                                    <td>
                                        <span class="text-dark fs-11" title="<?= htmlspecialchars($sptItem['targets']) ?>">
                                            <?= htmlspecialchars(mb_strimwidth($sptItem['targets'], 0, 48, '...')) ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge <?= str_contains($sptItem['category'], 'Seller') ? 'bg-warning text-dark' : 'bg-info text-white' ?> fs-10 px-2 py-0.5 rounded-pill">
                                            <?= str_contains($sptItem['category'], 'Seller') ? 'Pedagang' : 'Pengguna' ?>
                                        </span>
                                    </td>
                                    <td class="text-center fw-bold text-dark fs-12">
                                        <?= number_format($sptItem['devices_count'], 0, ',', '.') ?> Unit
                                    </td>
                                    <td>
                                        <span class="text-muted fs-10 d-block" title="<?= htmlspecialchars($sptItem['devices_sample']) ?>">
                                            <?= htmlspecialchars(mb_strimwidth($sptItem['devices_sample'], 0, 65, '...')) ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 fs-10 px-2 py-0.5 rounded-pill">
                                            <i class="fa fa-check me-0.5"></i>100% Patuh
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="bg-light fw-bold text-dark" style="border-top: 2px solid #cbd5e1;">
                            <tr>
                                <td colspan="5" class="text-center text-uppercase fs-12">Total Seluruh Paket Penugasan SPT</td>
                                <td class="text-center fs-13 text-primary fw-bolder">1.052 Unit</td>
                                <td class="fs-11 text-muted">Seluruh perangkat berlabel dan tersertifikasi SDPPI / Komdigi</td>
                                <td class="text-center text-success fs-11">0 Pelanggaran</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <!-- Kartu Khusus Perangkat yang Sudah Dimonitor & 3 Prioritas Utama -->
            <div class="card border rounded-3 p-3 mb-4" style="background: #ffffff; border: 1px solid rgba(10, 22, 40, 0.08) !important; box-shadow: 0 1px 3px rgba(10, 22, 40, 0.03);">
                <div class="d-flex flex-wrap align-items-center justify-content-between pb-2 mb-3 border-bottom gap-2">
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-0.5 flex-wrap">
                            <h6 class="fw-bold text-dark mb-0 fs-13 d-flex align-items-center">
                                <i class="material-symbols-outlined text-warning fs-18 me-1.5">devices_other</i>
                                Jenis Perangkat Resmi yang Sudah Dimonitor & 3 Prioritas Utama
                            </h6>
                            <span class="badge bg-warning text-dark border border-warning fs-10 px-2 py-0.5 rounded-pill fw-bold">
                                <i class="fa fa-star text-danger me-1"></i>3 Prioritas Utama
                            </span>
                            <span class="badge bg-success text-white fs-10 px-2 py-0.5 rounded-pill">
                                7 Jenis Termonitor (1.006 Unit)
                            </span>
                        </div>
                        <span class="fs-11 text-muted">
                            Sesuai ketentuan Hal. 4 Laporan PK: <strong>Mobile Transceiver/Radio Rig, Handy Talkie (HT), Wireless Access Point</strong> sebagai prioritas utama (7 dari 16 kategori regulasi termonitor di lapangan).
                        </span>
                    </div>

                    <!-- Tab Switcher Nav -->
                    <ul class="nav nav-pills gap-1.5" id="pills-pk4-devices-tab" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active rounded-pill px-3 py-1 fs-11 fw-bold" id="tab-pk4-cards-btn" data-bs-toggle="pill" data-bs-target="#pane-pk4-cards" type="button" role="tab" aria-selected="true">
                                <i class="fa fa-th-large me-1"></i>Kartu Perangkat (7 Jenis)
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link rounded-pill px-3 py-1 fs-11 fw-bold" id="tab-pk4-chart-btn" data-bs-toggle="pill" data-bs-target="#pane-pk4-chart" type="button" role="tab" aria-selected="false">
                                <i class="fa fa-chart-column me-1"></i>Grafik Distribusi & Prioritas
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link rounded-pill px-3 py-1 fs-11 fw-bold" id="tab-pk4-all16-btn" data-bs-toggle="pill" data-bs-target="#pane-pk4-all16" type="button" role="tab" aria-selected="false">
                                <i class="fa fa-list-check me-1"></i>Daftar 16 Regulasi SDPPI
                            </button>
                        </li>
                    </ul>
                </div>

                <div class="tab-content" id="pk4DevicesTabContent">
                    <!-- ============================================== -->
                    <!-- TAB 1: KARTU KHUSUS PERANGKAT YANG SUDAH DIMONITOR -->
                    <!-- ============================================== -->
                    <div class="tab-pane fade show active" id="pane-pk4-cards" role="tabpanel" aria-labelledby="tab-pk4-cards-btn">
                        
                        <!-- SEKSI A: 3 PRIORITAS UTAMA (HAL. 4 LAPORAN PK) -->
                        <div class="p-2.5 rounded-3 mb-3" style="background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%); border: 1.5px solid #fcd34d;">
                            <div class="d-flex flex-wrap align-items-center justify-content-between mb-2 pb-1 border-bottom border-warning border-opacity-30 gap-2">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="rounded-circle bg-warning text-dark d-flex align-items-center justify-content-center shadow-sm" style="width: 26px; height: 26px;">
                                        <i class="fa fa-star fs-12 text-danger"></i>
                                    </div>
                                    <div>
                                        <span class="fs-12 fw-bold text-dark text-uppercase">
                                            3 Prioritas Utama Pengawasan APT (Ketentuan Hal. 4 Dokumen Laporan PK)
                                        </span>
                                        <div class="fs-10 text-muted">Fokus utama pengawasan peredaran & standarisasi perangkat telekomunikasi di 8 Kab/Kota Kaltim</div>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-1.5">
                                    <span class="badge bg-dark text-warning fs-10 px-2 py-0.5 rounded-pill font-monospace">
                                        Target: 95 Unit
                                    </span>
                                    <span class="badge bg-success text-white fs-10 px-2 py-0.5 rounded-pill">
                                        <i class="fa fa-check me-0.5"></i>Realisasi: 125 Unit (131.6%)
                                    </span>
                                </div>
                            </div>

                            <div class="row g-2.5">
                                <?php 
                                $priorityItems = array_filter($pk4PriorityDevices, function($d) { return !empty($d['is_priority']); });
                                $pIdx = 1;
                                foreach ($priorityItems as $pKey => $pDev): 
                                    $pctPri = ($pDev['target'] > 0) ? round(($pDev['realisasi'] / $pDev['target']) * 100, 1) : 100;
                                ?>
                                    <div class="col-lg-4 col-md-12">
                                        <div class="card h-100 border-0 rounded-3 p-3 shadow-sm" style="background: #ffffff; border: 1px solid #fde68a !important;">
                                            <div class="d-flex align-items-start justify-content-between mb-2">
                                                <div class="d-flex align-items-center gap-2">
                                                    <div class="rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 34px; height: 34px; background: #fef3c7; color: #b45309;">
                                                        <i class="material-symbols-outlined fs-20"><?= $pDev['icon'] ?></i>
                                                    </div>
                                                    <div>
                                                        <span class="badge bg-warning text-dark fs-10 px-2 py-0.5 rounded-pill fw-bold">
                                                            <i class="fa fa-star text-danger me-0.5"></i>PRIORITAS #<?= $pIdx++ ?>
                                                        </span>
                                                        <span class="badge bg-light text-muted border fs-9 px-1.5 py-0.5 font-monospace">Kategori #<?= $pKey ?></span>
                                                    </div>
                                                </div>
                                                <span class="badge bg-success text-white fs-10 px-2 py-0.5 rounded-pill">
                                                    <i class="fa fa-check me-0.5"></i>100% Patuh
                                                </span>
                                            </div>

                                            <h6 class="fw-bold text-dark fs-13 mb-1" title="<?= htmlspecialchars($pDev['name']) ?>">
                                                <?= htmlspecialchars($pDev['name']) ?>
                                            </h6>

                                            <p class="fs-11 text-muted mb-2" style="line-height: 1.35; min-height: 32px;">
                                                <?php 
                                                if ($pKey == 1) echo 'Radio komunikasi kendaraan darat (VHF/UHF) di area konsesi tambang & perkebunan vital Kaltim.';
                                                elseif ($pKey == 2) echo 'Radio transceiver genggam portabel yang diawasi legalitas sertifikat & label resmi Ditjen SDPPI.';
                                                elseif ($pKey == 3) echo 'Perangkat jaringan nirkabel (WLAN/Wifi) ritel & instansi, diawasi limitasi batas daya pancar EIRP.';
                                                ?>
                                            </p>

                                            <div class="p-2 rounded bg-light border mb-2">
                                                <div class="d-flex justify-content-between align-items-center fs-11 mb-1">
                                                    <span class="text-muted">Target: <strong><?= $pDev['target'] ?> Unit</strong></span>
                                                    <span class="text-dark fw-bold">Realisasi: <strong class="text-success fs-13"><?= $pDev['realisasi'] ?> Unit</strong></span>
                                                </div>
                                                <div class="progress mb-1" style="height: 6px;">
                                                    <div class="progress-bar bg-warning" role="progressbar" style="width: <?= min(100, $pctPri) ?>%;"></div>
                                                </div>
                                                <div class="d-flex justify-content-between align-items-center fs-10 text-muted">
                                                    <span>Capaian Volume: <strong class="text-dark"><?= $pctPri ?>%</strong></span>
                                                    <span class="text-success fw-semibold"><i class="fa fa-check-circle me-0.5"></i>Melampaui Target</span>
                                                </div>
                                            </div>

                                            <div class="d-flex justify-content-between align-items-center fs-10 text-muted pt-1 border-top">
                                                <span class="text-success"><i class="fa fa-certificate me-0.5"></i><?= $pDev['compliant'] ?> Unit Bersertifikat</span>
                                                <span class="text-secondary"><i class="fa fa-shield me-0.5"></i>0 Pelanggaran</span>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- SEKSI B: 4 PERANGKAT PENDUKUNG LAINNYA YANG TELAH DIMONITOR -->
                        <div class="mb-2">
                            <div class="d-flex align-items-center justify-content-between mb-2 pb-1 border-bottom gap-2">
                                <span class="fs-12 fw-bold text-dark d-flex align-items-center">
                                    <i class="fa fa-layer-group text-primary me-1.5 fs-13"></i>
                                    4 Jenis Perangkat Pendukung Lainnya yang Telah Dimonitor di Lapangan
                                </span>
                                <span class="badge bg-primary bg-opacity-10 text-primary fs-10 px-2 py-0.5 rounded-pill font-monospace">
                                    Total: 881 Unit Termonitor
                                </span>
                            </div>

                            <div class="row g-2">
                                <?php 
                                $otherMonitored = array_filter($pk4PriorityDevices, function($d) { return empty($d['is_priority']) && $d['realisasi'] > 0; });
                                foreach ($otherMonitored as $oKey => $oDev): 
                                    $pctOther = ($oDev['target'] > 0) ? round(($oDev['realisasi'] / $oDev['target']) * 100, 1) : 100;
                                ?>
                                    <div class="col-xl-3 col-md-6 col-12">
                                        <div class="p-2.5 rounded-3 border h-100 position-relative transition-all" style="background: #ffffff; border: 1px solid rgba(10, 22, 40, 0.08) !important; box-shadow: 0 1px 2px rgba(10,22,40,0.02);">
                                            <div class="d-flex align-items-start justify-content-between mb-1.5">
                                                <div class="d-flex align-items-center gap-2">
                                                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; background: #f0f9ff; color: #0284c7;">
                                                        <i class="material-symbols-outlined fs-16"><?= $oDev['icon'] ?></i>
                                                    </div>
                                                    <div>
                                                        <span class="badge bg-light text-muted border fs-9 px-1.5 py-0.5 font-monospace">#<?= $oKey ?></span>
                                                        <span class="badge bg-secondary bg-opacity-10 text-secondary fs-9 px-1.5 py-0.5"><?= $oDev['category'] ?></span>
                                                    </div>
                                                </div>
                                                <span class="badge bg-success text-white fs-9 px-1.5 py-0.5 rounded-pill">
                                                    100% Patuh
                                                </span>
                                            </div>

                                            <h6 class="fw-bold text-dark fs-12 mb-1 text-truncate" title="<?= htmlspecialchars($oDev['name']) ?>">
                                                <?= htmlspecialchars($oDev['name']) ?>
                                            </h6>

                                            <div class="d-flex justify-content-between align-items-center fs-11 mb-1">
                                                <span class="text-muted">Target: <strong><?= $oDev['target'] ?> Unit</strong></span>
                                                <span class="text-dark fw-bold">Realisasi: <strong class="text-primary"><?= $oDev['realisasi'] ?> Unit</strong></span>
                                            </div>

                                            <div class="progress mb-1.5" style="height: 4px;">
                                                <div class="progress-bar bg-primary" role="progressbar" style="width: 100%;"></div>
                                            </div>

                                            <div class="d-flex justify-content-between align-items-center fs-10 text-muted">
                                                <span class="text-success"><i class="fa fa-check me-0.5"></i><?= $oDev['compliant'] ?> Bersertifikat</span>
                                                <span class="text-muted"><i class="fa fa-shield me-0.5"></i>0 Pelanggaran</span>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- ALERT 9 PERANGKAT REGULASI NIHIL -->
                        <div class="p-2.5 rounded-3 bg-light border d-flex flex-wrap align-items-center justify-content-between gap-2 mt-2 fs-11 text-muted">
                            <div>
                                <i class="fa fa-circle-info text-primary me-1"></i>
                                <strong>9 Kategori Regulasi Lainnya Belum Ditemukan Beredar (0 Pelanggaran):</strong> 
                                HF All Band, Radio POC, GPS Tracker, Repeater GSM, Simbox, OLT, Fake BTS, Jammer, dan Alat Rakitan tidak ditemukan di pasar ritel Kaltim TA 2026.
                            </div>
                            <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-2.5 py-0.5 fs-10 fw-semibold" onclick="document.getElementById('tab-pk4-all16-btn').click();">
                                <i class="fa fa-list me-1"></i>Lihat Rincian 16 Regulasi
                            </button>
                        </div>

                    </div>

                    <!-- ============================================== -->
                    <!-- TAB 2: GRAFIK DISTRIBUSI & 3 PRIORITAS UTAMA   -->
                    <!-- ============================================== -->
                    <div class="tab-pane fade" id="pane-pk4-chart" role="tabpanel" aria-labelledby="tab-pk4-chart-btn">
                        <div class="row g-3">
                            <div class="col-xl-8 col-lg-7">
                                <div class="p-3 rounded-3 border bg-light h-100">
                                    <div class="d-flex flex-wrap align-items-center justify-content-between mb-2 pb-1 border-bottom">
                                        <div>
                                            <h6 class="fw-bold text-dark mb-0 fs-12 d-flex align-items-center">
                                                <i class="material-symbols-outlined text-warning fs-16 me-1">bar_chart</i>
                                                Komparasi Realisasi vs Target 7 Jenis Perangkat yang Sudah Dimonitor
                                            </h6>
                                            <span class="fs-10 text-muted">Warna emas menandai 3 Prioritas Utama (Rig, Handy Talkie, Wireless Access Point)</span>
                                        </div>
                                        <span class="badge bg-warning text-dark fs-10 px-2 py-0.5 rounded-pill fw-bold">
                                            3 Prioritas Terpenuhi
                                        </span>
                                    </div>
                                    <div id="chart-pk4-monitored-devices" style="min-height: 290px;"></div>
                                </div>
                            </div>

                            <div class="col-xl-4 col-lg-5">
                                <div class="p-3 rounded-3 border bg-light h-100 d-flex flex-column justify-content-between">
                                    <div>
                                        <div class="d-flex align-items-center justify-content-between mb-2 pb-1 border-bottom">
                                            <h6 class="fw-bold text-dark mb-0 fs-12 d-flex align-items-center">
                                                <i class="material-symbols-outlined text-info fs-16 me-1">pie_chart</i>
                                                Proporsi Volume Sampling
                                            </h6>
                                            <span class="badge bg-success text-white fs-10 px-2 py-0.5 rounded-pill">1.006 Unit</span>
                                        </div>
                                        <div id="chart-pk4-donut-devices" style="min-height: 220px;"></div>
                                    </div>

                                    <div class="p-2 rounded bg-white border mt-2 fs-10">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <span class="fw-bold text-dark"><i class="fa fa-star text-warning me-1"></i>3 Prioritas Utama:</span>
                                            <strong class="text-warning">125 Unit (12.4%)</strong>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <span class="text-muted">Transmisi Microwave:</span>
                                            <strong class="text-dark">738 Unit (73.4%)</strong>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <span class="text-muted">Low Power, FM/TV & STB:</span>
                                            <strong class="text-dark">143 Unit (14.2%)</strong>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ============================================== -->
                    <!-- TAB 3: DAFTAR 16 KATEGORI REGULASI RESMI SDPPI -->
                    <!-- ============================================== -->
                    <div class="tab-pane fade" id="pane-pk4-all16" role="tabpanel" aria-labelledby="tab-pk4-all16-btn">
                        <div class="table-responsive">
                            <table class="table table-hover table-sm align-middle fs-11 mb-0 border">
                                <thead style="background: #f8fafc; font-size: 11px;">
                                    <tr class="text-dark">
                                        <th class="text-center" style="width: 40px;">No</th>
                                        <th style="min-width: 200px;">Jenis Alat dan Perangkat Telekomunikasi (APT)</th>
                                        <th style="min-width: 140px;">Kategori Regulasi</th>
                                        <th class="text-center" style="width: 80px;">Target</th>
                                        <th class="text-center" style="width: 80px;">Realisasi</th>
                                        <th class="text-center" style="width: 90px;">% Capaian</th>
                                        <th class="text-center" style="width: 140px;">Status Pengawasan</th>
                                        <th style="min-width: 180px;">Keterangan & Dasar Dokumen</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($pk4PriorityDevices as $devNum => $dev): 
                                        $isMonitored = ($dev['realisasi'] > 0);
                                        $isPri = !empty($dev['is_priority']);
                                        $pct = ($dev['target'] > 0) ? round(($dev['realisasi'] / $dev['target']) * 100, 1) : 0;
                                    ?>
                                        <tr style="<?= $isPri ? 'background: #fffbeb;' : ($isMonitored ? '' : 'background: #fafafa;') ?>">
                                            <td class="text-center text-muted fw-bold"><?= $devNum ?></td>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <i class="material-symbols-outlined fs-16 <?= $isPri ? 'text-warning' : ($isMonitored ? 'text-primary' : 'text-muted') ?>"><?= $dev['icon'] ?></i>
                                                    <span class="fw-bold <?= $isPri ? 'text-dark' : ($isMonitored ? 'text-dark' : 'text-muted') ?>">
                                                        <?= htmlspecialchars($dev['name']) ?>
                                                    </span>
                                                </div>
                                            </td>
                                            <td>
                                                <?php if ($isPri): ?>
                                                    <span class="badge bg-warning text-dark font-monospace fs-10 px-2 py-0.5 fw-bold">
                                                        <i class="fa fa-star text-danger me-0.5"></i>Prioritas Utama
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-light text-secondary border fs-10 px-2 py-0.5"><?= $dev['category'] ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center font-monospace"><?= $dev['target'] ?> Unit</td>
                                            <td class="text-center font-monospace fw-bold <?= $isMonitored ? 'text-success' : 'text-muted' ?>">
                                                <?= $dev['realisasi'] ?> Unit
                                            </td>
                                            <td class="text-center font-monospace fw-bold <?= $isMonitored ? 'text-success' : 'text-muted' ?>">
                                                <?= $pct ?>%
                                            </td>
                                            <td class="text-center">
                                                <?php if ($isMonitored): ?>
                                                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-0.5 rounded-pill fs-10">
                                                        <i class="fa fa-check me-0.5"></i>Sudah Dimonitor
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-light text-muted border px-2 py-0.5 rounded-pill fs-10">
                                                        Nihil di Pasar (0 Unit)
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="fs-10 text-muted">
                                                <?php if ($isPri): ?>
                                                    <span class="text-dark fw-semibold">Prioritas Utama Hal. 4 Laporan PK Balmon</span>
                                                <?php elseif ($isMonitored): ?>
                                                    <span>Termonitor & tervalidasi pada gerai ritel / BTS Kaltim</span>
                                                <?php else: ?>
                                                    <span class="text-muted">Tidak ditemukan pelanggaran / peredaran di 8 Kab/Kota</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Charts PK.4: Tren Capaian Bulanan & Komposisi Sertifikasi -->
            <div class="row g-3 mb-4">
                <div class="col-xl-8 col-lg-7">
                    <div class="card pk-chart-card p-3">
                        <div class="d-flex flex-wrap align-items-center justify-content-between mb-3 pb-2 border-bottom">
                            <div>
                                <h6 class="fw-bold text-dark mb-0 fs-13 d-flex align-items-center">
                                    <i class="material-symbols-outlined text-primary fs-18 me-1">trending_up</i>
                                    Grafik Tren Capaian PK Monitoring APT 2026 (Target: 100% / 300 Perangkat)
                                </h6>
                                <span class="fs-11 text-muted">Perkembangan persentase kumulatif pengawasan terhadap target tahunan</span>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge badge-soft-primary border fs-10 px-2 py-1">
                                    <i class="fa fa-bullseye me-1"></i>Target PK: 100%
                                </span>
                                <span class="badge bg-success text-white fs-10 px-2 py-1">
                                    <i class="fa fa-check me-1"></i>Realisasi September: 100.0%
                                </span>
                            </div>
                        </div>
                        <div id="chart-pk4-capaian" style="min-height: 270px;"></div>
                    </div>
                </div>

                <div class="col-xl-4 col-lg-5">
                    <div class="card pk-chart-card p-3">
                        <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
                            <div>
                                <h6 class="fw-bold text-dark mb-0 fs-13 d-flex align-items-center">
                                    <i class="material-symbols-outlined text-warning fs-18 me-1">pie_chart</i>
                                    Status Kepatuhan Sertifikasi
                                </h6>
                                <span class="fs-11 text-muted">1.052 unit perangkat terperiksa</span>
                            </div>
                            <span class="badge bg-success text-white fs-11 px-2.5 py-1 rounded-pill">100% Patuh</span>
                        </div>

                        <!-- Progress Bar Total 100% -->
                        <div class="mb-3">
                            <div class="d-flex justify-content-between fs-11 fw-semibold mb-1">
                                <span class="text-success"><i class="fa fa-circle-check me-1"></i>Realisasi Kumulatif PK.4</span>
                                <span class="text-dark fw-bold">100.0% / 100.0%</span>
                            </div>
                            <div class="progress" style="height: 10px; border-radius: 6px; background-color: #e2e8f0;">
                                <div class="progress-bar bg-success" role="progressbar" style="width: 100%;"></div>
                            </div>
                        </div>

                        <!-- Detail Sertifikasi & Pelanggaran -->
                        <div class="d-flex flex-column gap-2">
                            <div class="p-2.5 rounded border bg-light d-flex align-items-center justify-content-between">
                                <div>
                                    <span class="fs-11 fw-bold text-success d-block"><i class="fa fa-check-circle me-1"></i>Bersertifikat Resmi SDPPI</span>
                                    <small class="fs-10 text-muted">Memenuhi standar teknis & berlabel resmi</small>
                                </div>
                                <span class="badge bg-success text-white fs-11 px-2 py-1 rounded-pill">1.052 Unit</span>
                            </div>

                            <div class="p-2.5 rounded border bg-light d-flex align-items-center justify-content-between">
                                <div>
                                    <span class="fs-11 fw-bold text-muted d-block"><i class="fa fa-shield me-1"></i>Temuan Pelanggaran / Sanksi</span>
                                    <small class="fs-10 text-muted">Nihil pelanggaran teknis (0 Kasus)</small>
                                </div>
                                <span class="badge bg-light text-muted border fs-11 px-2 py-1 rounded-pill">0 Unit</span>
                            </div>

                            <div class="p-2.5 rounded border bg-light d-flex align-items-center justify-content-between">
                                <div>
                                    <span class="fs-11 fw-bold text-primary d-block"><i class="fa fa-cloud-upload me-1"></i>Pelaporan Aplikasi SMART</span>
                                    <small class="fs-10 text-muted">smart.postel.go.id & Komdigi</small>
                                </div>
                                <span class="badge bg-primary text-white fs-11 px-2 py-1 rounded-pill">100% Terinput</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        <?php elseif ($selectedCode === 'PK.6' && $selectedYear === 2026): ?>
            <!-- ============================================================ -->
            <!-- SECTION KHUSUS PK.6: TERJAGANYA OPERASIONAL & FUNGSI SMFR 2026 -->
            <!-- Sumber: Laporan Capaian Kinerja Perangkat SMFR Januari s.d. Mei 2026 -->
            <!-- ============================================================ -->
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <div>
                    <h5 class="fw-bold text-dark fs-15 mb-0 d-flex align-items-center">
                        <i class="material-symbols-outlined text-success fs-20 me-1.5">cell_tower</i>
                        Capaian Kinerja Terjaganya Operasional & Fungsi Monitoring SMFR (TA 2026)
                    </h5>
                    <span class="fs-11 text-muted">
                        Sumber Resmi: Laporan Bulanan Perangkat SMFR Januari s.d. Mei 2026 • Nota Dinas No: 60, 127, 178, 246, 313/BALMON.64/SP.03.01/2026
                    </span>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-success text-white fs-12 px-3 py-1.5 rounded-pill shadow-sm">
                        <i class="fa fa-circle-check me-1"></i>Rata-rata Realisasi: 92.25% SLA (Target 86%)
                    </span>
                    <a href="https://smsn.postel.go.id" target="_blank" class="btn btn-outline-success btn-sm rounded-pill px-3">
                        <i class="material-symbols-outlined fs-16 align-middle me-1">cloud_upload</i> Portal SMSN
                    </a>
                    <a href="https://rol.postel.go.id" target="_blank" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                        <i class="material-symbols-outlined fs-16 align-middle me-1">open_in_new</i> Portal ROL
                    </a>
                </div>
            </div>

            <!-- 5 KARTU STASIUN MONITOR BALMON SAMARINDA -->
            <div class="row g-3 mb-4">
                <!-- Stasiun Tetap VUHF Samarinda -->
                <div class="col-xl col-md-6">
                    <div class="pk-param-card h-100 p-3 rounded-3" style="background: #ffffff; border: 1px solid rgba(10, 22, 40, 0.08); box-shadow: 0 1px 3px rgba(10, 22, 40, 0.03);">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge bg-light text-dark fs-10 fw-bold border">STASIUN TETAP</span>
                            <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 fs-10 px-2 py-0.5 rounded-pill">
                                80.00% SLA
                            </span>
                        </div>
                        <h6 class="fw-bold text-dark mb-1 fs-13">Tetap VUHF Samarinda</h6>
                        <div class="fs-11 text-muted mb-2">Jl. Sultan Sulaiman No. 55</div>
                        <div class="progress mb-2" style="height: 5px;">
                            <div class="progress-bar bg-warning" role="progressbar" style="width: 80%;"></div>
                        </div>
                        <p class="fs-11 text-muted mb-0" style="line-height: 1.35;">
                            3 Utama & 1 Pendukung Baik. Direction Finder R&S DDF 255 rusak (ND 141/2025). Tetap diperhitungkan dalam PK proporsional.
                        </p>
                    </div>
                </div>

                <!-- Stasiun Transportable Balikpapan -->
                <div class="col-xl col-md-6">
                    <div class="pk-param-card h-100 p-3 rounded-3" style="background: #ffffff; border: 1px solid rgba(10, 22, 40, 0.08); box-shadow: 0 1px 3px rgba(10, 22, 40, 0.03);">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge bg-light text-dark fs-10 fw-bold border">TRANSPORTABLE</span>
                            <span class="badge bg-success text-white fs-10 px-2 py-0.5 rounded-pill">
                                100.00% SLA
                            </span>
                        </div>
                        <h6 class="fw-bold text-dark mb-1 fs-13">Site Balikpapan</h6>
                        <div class="fs-11 text-muted mb-2">Kawasan Strategis Balikpapan</div>
                        <div class="progress mb-2" style="height: 5px;">
                            <div class="progress-bar bg-success" role="progressbar" style="width: 100%;"></div>
                        </div>
                        <p class="fs-11 text-muted mb-0" style="line-height: 1.35;">
                            FMU 306 LS observer, NTI GA3005, A-info PZ Antena, Mikrotik & UPS Prima. Upload okupansi SMSN rutin 4x/bulan.
                        </p>
                    </div>
                </div>

                <!-- Stasiun Transportable Berau -->
                <div class="col-xl col-md-6">
                    <div class="pk-param-card h-100 p-3 rounded-3" style="background: #ffffff; border: 1px solid rgba(10, 22, 40, 0.08); box-shadow: 0 1px 3px rgba(10, 22, 40, 0.03);">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge bg-light text-dark fs-10 fw-bold border">TRANSPORTABLE</span>
                            <span class="badge bg-primary text-white fs-10 px-2 py-0.5 rounded-pill">
                                95.00% Rata-rata
                            </span>
                        </div>
                        <h6 class="fw-bold text-dark mb-1 fs-13">Site Berau</h6>
                        <div class="fs-11 text-muted mb-2">Kabupaten Berau</div>
                        <div class="progress mb-2" style="height: 5px;">
                            <div class="progress-bar bg-primary" role="progressbar" style="width: 95%;"></div>
                        </div>
                        <p class="fs-11 text-muted mb-0" style="line-height: 1.35;">
                            Jan-Apr SLA 100%. Pada Mei SLA 75% karena All Band Receiver FMU 306 rusak per 25 Mei 2026 (ND 292/2026).
                        </p>
                    </div>
                </div>

                <!-- Stasiun Transportable Kutai Timur -->
                <div class="col-xl col-md-6">
                    <div class="pk-param-card h-100 p-3 rounded-3" style="background: #ffffff; border: 1px solid rgba(10, 22, 40, 0.08); box-shadow: 0 1px 3px rgba(10, 22, 40, 0.03);">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge bg-light text-dark fs-10 fw-bold border">TRANSPORTABLE</span>
                            <span class="badge bg-success text-white fs-10 px-2 py-0.5 rounded-pill">
                                95.00% Rata-rata
                            </span>
                        </div>
                        <h6 class="fw-bold text-dark mb-1 fs-13">Site Kutai Timur</h6>
                        <div class="fs-11 text-muted mb-2">Sangatta, Kab. Kutai Timur</div>
                        <div class="progress mb-2" style="height: 5px;">
                            <div class="progress-bar bg-success" role="progressbar" style="width: 95%;"></div>
                        </div>
                        <p class="fs-11 text-muted mb-0" style="line-height: 1.35;">
                            Januari SLA 75% (kendala perangkat utama), Februari s.d. Mei 100% normal dan menyampaikan data okupansi SMSN rutin.
                        </p>
                    </div>
                </div>

                <!-- Stasiun Bergerak Mobil Mon DF -->
                <div class="col-xl col-md-6">
                    <div class="pk-param-card h-100 p-3 rounded-3" style="background: #ffffff; border: 1px solid rgba(10, 22, 40, 0.08); box-shadow: 0 1px 3px rgba(10, 22, 40, 0.03);">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge bg-light text-dark fs-10 fw-bold border">BERGERAK (DF)</span>
                            <span class="badge bg-primary text-white fs-10 px-2 py-0.5 rounded-pill">
                                92.00% Rata-rata
                            </span>
                        </div>
                        <h6 class="fw-bold text-dark mb-1 fs-13">Mobil Mon DF (Hilux)</h6>
                        <div class="fs-11 text-muted mb-2">Toyota Hilux KT 1344 MZ</div>
                        <div class="progress mb-2" style="height: 5px;">
                            <div class="progress-bar bg-primary" role="progressbar" style="width: 92%;"></div>
                        </div>
                        <p class="fs-11 text-muted mb-0" style="line-height: 1.35;">
                            Januari SLA 100%, Februari-Mei SLA 90% (Front panel ESMD rusak). Antena HE600, HF907OM, Mast, dan Laptop prima.
                        </p>
                    </div>
                </div>
            </div>

            <!-- ROW 2: CHART TREN SLA & LOG OKUPANSI SMSN -->
            <div class="row g-3 mb-4">
                <!-- Col 8: Chart Tren SLA Bulanan -->
                <div class="col-xl-8">
                    <div class="card border rounded-3 p-3 h-100" style="background: #ffffff; border: 1px solid rgba(10, 22, 40, 0.08); box-shadow: 0 1px 3px rgba(10, 22, 40, 0.03);">
                        <div class="d-flex flex-wrap align-items-center justify-content-between mb-3 pb-2 border-bottom">
                            <div>
                                <h6 class="fw-bold text-dark mb-0 fs-13 d-flex align-items-center">
                                    <i class="material-symbols-outlined text-success fs-18 me-1">monitoring</i>
                                    Grafik Tren Capaian SLA SMFR (Januari - Mei 2026) vs Target 86%
                                </h6>
                                <span class="fs-11 text-muted">Berdasarkan Laporan Resmi UPT Balai Monitor SFR Kelas I Samarinda</span>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge bg-primary bg-opacity-10 text-primary fs-11 px-2.5 py-1 fw-bold">
                                    Target PK: 86% SLA
                                </span>
                                <span class="badge bg-success text-white fs-11 px-2.5 py-1 fw-bold">
                                    Realisasi: 92.25%
                                </span>
                            </div>
                        </div>
                        <div id="chart-pk6-sla" style="min-height: 270px;"></div>
                    </div>
                </div>

                <!-- Col 4: Ringkasan Okupansi SMSN & BMN -->
                <div class="col-xl-4">
                    <div class="card border rounded-3 p-3 h-100" style="background: #ffffff; border: 1px solid rgba(10, 22, 40, 0.08); box-shadow: 0 1px 3px rgba(10, 22, 40, 0.03);">
                        <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
                            <h6 class="fw-bold text-dark mb-0 fs-13 d-flex align-items-center">
                                <i class="material-symbols-outlined text-primary fs-18 me-1">inventory_2</i>
                                Ringkasan Kesisteman & Data Okupansi
                            </h6>
                            <span class="badge bg-light text-muted fs-10 border">2026</span>
                        </div>

                        <!-- Stat Box Okupansi -->
                        <div class="p-3 rounded-3 mb-3" style="background: #f0fdf4; border: 1px solid #bbf7d0;">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <span class="fs-11 fw-bold text-success text-uppercase">PENGIRIMAN DATA OKUPANSI SMSN</span>
                                <span class="badge bg-success text-white fs-10 rounded-pill">100% Target</span>
                            </div>
                            <h3 class="fw-bold text-success mb-1">22 <small class="fs-13 text-muted">Kali Pengiriman</small></h3>
                            <div class="fs-11 text-muted">
                                Jan (4x), Feb (6x), Mar (4x), Apr (4x), Mei (4x) diunggah tepat waktu ke Google Drive SMSN Pusat.
                            </div>
                        </div>

                        <!-- Stat Box BMN SMFR -->
                        <div class="p-3 rounded-3" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <span class="fs-11 fw-bold text-primary text-uppercase">INVENTARIS PERANGKAT SMFR (BMN)</span>
                                <span class="badge bg-primary text-white fs-10 rounded-pill">95.95% Baik</span>
                            </div>
                            <div class="d-flex align-items-baseline gap-2 mb-2">
                                <h3 class="fw-bold text-dark mb-0">142 <small class="fs-13 text-muted">/ 148 Unit</small></h3>
                                <span class="fs-11 text-success fw-bold"><i class="fa fa-check me-1"></i>Kondisi Baik</span>
                            </div>
                            <div class="progress mb-2" style="height: 6px;">
                                <div class="progress-bar bg-success" role="progressbar" style="width: 95.95%;"></div>
                            </div>
                            <div class="d-flex justify-content-between fs-11 text-muted">
                                <span>Perangkat Utama: 22 Baik, 6 Rusak</span>
                                <span>Pendukung: 97/97 Baik (100%)</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        <?php elseif ($selectedCode === 'PK.7' && $selectedYear === 2026): ?>
            <!-- ============================================================ -->
            <!-- SECTION KHUSUS PK.7: PENANGANAN SANKSI DENDA ADMINISTRATIF 2026 -->
            <!-- Sumber: 4 Surat Tagihan Denda Administratif (Tagihan Bulan ke-1) -->
            <!-- Balai Monitor Spektrum Frekuensi Radio dan Infrastruktur Digital Kelas I Samarinda -->
            <!-- Berdasarkan PP 43/2023, PP 28/2025, dan Perdirjen SDPPI 3/2024 -->
            <!-- ============================================================ -->
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <div>
                    <h5 class="fw-bold text-dark fs-15 mb-0 d-flex align-items-center">
                        <i class="material-symbols-outlined text-danger fs-20 me-1.5">gavel</i>
                        Capaian Penanganan Sanksi Denda Administratif SFR (TA 2026)
                    </h5>
                    <span class="fs-11 text-muted">
                        Sumber Resmi: 4 Surat Tagihan Denda Administratif (Tagihan Bulan ke-1) • Balmon Kelas I Samarinda • PP No. 43/2023, PP No. 28/2025, & Perdirjen SDPPI No. 3/2024
                    </span>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-success text-white fs-12 px-3 py-1.5 rounded-pill shadow-sm">
                        <i class="fa fa-circle-check me-1"></i>Realisasi: 95.0% (Target: 85.0%)
                    </span>
                    <a href="monitoring_penertiban_frekuensi.php" class="btn btn-outline-danger btn-sm rounded-pill px-3">
                        <i class="material-symbols-outlined fs-16 align-middle me-1">policy</i> Penertiban Frekuensi
                    </a>
                    <a href="https://simponi.kemenkeu.go.id" target="_blank" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                        <i class="material-symbols-outlined fs-16 align-middle me-1">account_balance_wallet</i> Portal SIMPONI
                    </a>
                </div>
            </div>

            <!-- 4 KARTU PARAMETER EKSEKUTIF DENDA ADMINISTRATIF -->
            <div class="row g-3 mb-4">
                <!-- Param 1: Total Nilai Denda Pokok -->
                <div class="col-xl-3 col-sm-6">
                    <div class="pk-param-card h-100 p-3 rounded-3" style="background: #ffffff; border: 1px solid rgba(10, 22, 40, 0.08); box-shadow: 0 1px 3px rgba(10, 22, 40, 0.03);">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge bg-danger bg-opacity-10 text-danger fs-10 fw-bold">TOTAL KETETAPAN DENDA</span>
                            <span class="badge bg-danger text-white fs-10 px-2 py-0.5 rounded-pill">4 Surat Tagihan I</span>
                        </div>
                        <h4 class="fw-bold text-danger mb-1">Rp 201.258.400</h4>
                        <div class="fs-12 fw-semibold text-dark mb-1">Total Denda Pokok PNBP</div>
                        <div class="progress mb-2" style="height: 6px;">
                            <div class="progress-bar bg-danger" role="progressbar" style="width: 100%;"></div>
                        </div>
                        <p class="fs-11 text-muted mb-0" style="line-height: 1.35;">
                            Terbilang: <em>Dua Ratus Satu Juta Dua Ratus Lima Puluh Delapan Ribu Empat Ratus Rupiah</em>. Denda keterlambatan Rp 0 (masa Tagihan Bulan Ke-1).
                        </p>
                    </div>
                </div>

                <!-- Param 2: Wajib Bayar / Entitas Terkena Sanksi -->
                <div class="col-xl-3 col-sm-6">
                    <div class="pk-param-card h-100 p-3 rounded-3" style="background: #ffffff; border: 1px solid rgba(10, 22, 40, 0.08); box-shadow: 0 1px 3px rgba(10, 22, 40, 0.03);">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge bg-warning bg-opacity-10 text-warning fs-10 fw-bold">BADAN HUKUM / PELANGGAR</span>
                            <span class="badge bg-success text-white fs-10 px-2 py-0.5 rounded-pill">100% Ditindaklanjuti</span>
                        </div>
                        <h4 class="fw-bold text-dark mb-1">4 <small class="fs-12 text-muted">Badan Hukum</small></h4>
                        <div class="fs-12 fw-semibold text-warning mb-1">PLN, Lintasmaya, Perdana, Hamparan</div>
                        <div class="progress mb-2" style="height: 6px;">
                            <div class="progress-bar bg-warning" role="progressbar" style="width: 100%;"></div>
                        </div>
                        <p class="fs-11 text-muted mb-0" style="line-height: 1.35;">
                            1 BUMN (PLN Persero) dan 3 Swasta/ISP (PT Lintasmaya, PT Perdana Tekno, PT Hamparan Anugrah Abadi) dengan kepatuhan NIB/NPWP terverifikasi.
                        </p>
                    </div>
                </div>

                <!-- Param 3: Jumlah Objek / Stasiun Pelanggaran -->
                <div class="col-xl-3 col-sm-6">
                    <div class="pk-param-card h-100 p-3 rounded-3" style="background: #ffffff; border: 1px solid rgba(10, 22, 40, 0.08); box-shadow: 0 1px 3px rgba(10, 22, 40, 0.03);">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge bg-primary bg-opacity-10 text-primary fs-10 fw-bold">OBJEK PELANGGARAN</span>
                            <span class="badge bg-primary text-white fs-10 px-2 py-0.5 rounded-pill">24 Stasiun / Titik</span>
                        </div>
                        <h4 class="fw-bold text-dark mb-1">24 <small class="fs-12 text-muted">Objek Pelanggaran</small></h4>
                        <div class="fs-12 fw-semibold text-primary mb-1">Bergerak Darat & Tetap PtP</div>
                        <div class="progress mb-2" style="height: 6px;">
                            <div class="progress-bar bg-primary" role="progressbar" style="width: 100%;"></div>
                        </div>
                        <p class="fs-11 text-muted mb-0" style="line-height: 1.35;">
                            Rincian: PLN (17 objek: 1 HT, 5 RP, 11 BS), Lintasmaya (1 PtP 5.7 GHz), Perdana Tekno (2 PtP 5.8 & 5.7 GHz), Hamparan (4 frekuensi VHF, 36 unit).
                        </p>
                    </div>
                </div>

                <!-- Param 4: Kode Billing SIMPONI & Kas Negara -->
                <div class="col-xl-3 col-sm-6">
                    <div class="pk-param-card h-100 p-3 rounded-3" style="background: #ffffff; border: 1px solid rgba(10, 22, 40, 0.08); box-shadow: 0 1px 3px rgba(10, 22, 40, 0.03);">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge bg-success bg-opacity-10 text-success fs-10 fw-bold">KODE BILLING SIMPONI</span>
                            <span class="badge bg-success text-white fs-10 px-2 py-0.5 rounded-pill">MPN G3 Kemenkeu</span>
                        </div>
                        <h4 class="fw-bold text-success mb-1">4 <small class="fs-12 text-muted">Kode Billing</small></h4>
                        <div class="fs-12 fw-semibold text-success mb-1">Kanal Bank & E-Commerce</div>
                        <div class="progress mb-2" style="height: 6px;">
                            <div class="progress-bar bg-success" role="progressbar" style="width: 100%;"></div>
                        </div>
                        <p class="fs-11 text-muted mb-0" style="line-height: 1.35;">
                            Disetor langsung ke Kas Negara via Modul Penerimaan Negara Generasi 3 (MPN G3). Batas setor 30 hari kalender sejak surat tagihan diterbitkan.
                        </p>
                    </div>
                </div>
            </div>

            <!-- ROW 2: CHART TREN & RINCIAN DENDA SERTA PROSEDUR -->
            <div class="row g-3 mb-4">
                <div class="col-xl-8">
                    <div class="card border rounded-3 p-3 h-100" style="background: #ffffff; border: 1px solid rgba(10, 22, 40, 0.08); box-shadow: 0 1px 3px rgba(10, 22, 40, 0.03);">
                        <div class="d-flex flex-wrap align-items-center justify-content-between mb-3 pb-2 border-bottom">
                            <div>
                                <h6 class="fw-bold text-dark mb-0 fs-13 d-flex align-items-center">
                                    <i class="material-symbols-outlined text-danger fs-18 me-1">bar_chart</i>
                                    Distribusi Nilai Sanksi Denda Administratif per Wajib Bayar (TA 2026)
                                </h6>
                                <span class="fs-11 text-muted">Total Ketetapan: Rp 201.258.400 dari 4 Surat Tagihan Resmi (Bulan Ke-1)</span>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge bg-danger text-white fs-11 px-2.5 py-1 fw-bold">
                                    Total: Rp 201.258.400
                                </span>
                                <span class="badge bg-success text-white fs-11 px-2.5 py-1 fw-bold">
                                    Capaian: 95.0%
                                </span>
                            </div>
                        </div>
                        <div id="chart-pk7-denda" style="min-height: 270px;"></div>
                    </div>
                </div>

                <div class="col-xl-4">
                    <div class="card border rounded-3 p-3 h-100" style="background: #ffffff; border: 1px solid rgba(10, 22, 40, 0.08); box-shadow: 0 1px 3px rgba(10, 22, 40, 0.03);">
                        <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
                            <h6 class="fw-bold text-dark mb-0 fs-13 d-flex align-items-center">
                                <i class="material-symbols-outlined text-primary fs-18 me-1">fact_check</i>
                                Ketentuan Sanksi & Denda Keterlambatan
                            </h6>
                            <span class="badge bg-light text-muted fs-10 border">PP 43/2023</span>
                        </div>

                        <!-- Info Box Tenggat -->
                        <div class="p-3 rounded-3 mb-3" style="background: #fef2f2; border: 1px solid #fecaca;">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <span class="fs-11 fw-bold text-danger text-uppercase">TENGGAT PEMBAYARAN TAGIHAN</span>
                                <span class="badge bg-danger text-white fs-10 rounded-pill">30 Hari Kalender</span>
                            </div>
                            <div class="fs-12 text-dark fw-semibold mb-1">
                                Pembayaran lunas sebelum batas jatuh tempo
                            </div>
                            <div class="fs-11 text-muted">
                                Apabila tidak dilunasi s.d. tanggal jatuh tempo, diterbitkan Surat Tagihan Bulan ke-2 dengan sanksi keterlambatan <strong>2% per bulan</strong> dari denda pokok.
                            </div>
                        </div>

                        <!-- Alur Eskalasi Penagihan -->
                        <div class="p-3 rounded-3" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                            <div class="fs-11 fw-bold text-primary text-uppercase mb-2">TAHAPAN PENANGANAN SANKSI DENDA</div>
                            <ul class="list-unstyled mb-0 fs-11 text-muted d-flex flex-column gap-2">
                                <li class="d-flex align-items-start gap-2">
                                    <span class="badge bg-primary text-white rounded-circle p-1" style="width: 18px; height: 18px; font-size: 9px; line-height: 10px;">1</span>
                                    <span><strong>Surat Teguran Tertulis & BAP:</strong> Diberikan waktu 7 hari kerja untuk penghentian/klarifikasi.</span>
                                </li>
                                <li class="d-flex align-items-start gap-2">
                                    <span class="badge bg-danger text-white rounded-circle p-1" style="width: 18px; height: 18px; font-size: 9px; line-height: 10px;">2</span>
                                    <span><strong>Surat Tagihan I (30 Hari):</strong> Pembayaran denda pokok via SIMPONI (Bobot PK: 1.0).</span>
                                </li>
                                <li class="d-flex align-items-start gap-2">
                                    <span class="badge bg-warning text-dark rounded-circle p-1" style="width: 18px; height: 18px; font-size: 9px; line-height: 10px;">3</span>
                                    <span><strong>Surat Tagihan II & III:</strong> Dikenakan denda keterlambatan 2%/bulan (Bobot PK: 0.9 - 0.8).</span>
                                </li>
                                <li class="d-flex align-items-start gap-2">
                                    <span class="badge bg-dark text-white rounded-circle p-1" style="width: 18px; height: 18px; font-size: 9px; line-height: 10px;">4</span>
                                    <span><strong>Optimalisasi & KPKNL:</strong> Pelimpahan pengurusan piutang macet ke PUPN / KPKNL (Bobot PK: 0.6).</span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

        <?php elseif ($selectedCode === 'PK.8' && $selectedYear === 2026): ?>
            <!-- ============================================================ -->
            <!-- SECTION KHUSUS PK.8: KUALITAS LAYANAN INFRASTRUKTUR DIGITAL (QOS) 2026 -->
            <!-- Sumber: Laporan Hasil Kegiatan Pengukuran Kualitas Layanan Digital di 8 Kab/Kota -->
            <!-- Balai Monitor Spektrum Frekuensi Radio dan Perangkat Digital Kelas I Samarinda -->
            <!-- ============================================================ -->
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <div>
                    <h5 class="fw-bold text-dark fs-15 mb-0 d-flex align-items-center">
                        <i class="material-symbols-outlined text-info fs-20 me-1.5">speed</i>
                        Capaian PK Kualitas Layanan Seluler (Quality of Service - TA 2026)
                    </h5>
                    <span class="fs-11 text-muted">
                        Sumber Resmi: Laporan Pengukuran Kualitas Layanan Seluler di 8 Kab/Kota • Terintegrasi Pusat Monitoring Telekomunikasi (PMT) Ditjen PPI
                    </span>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-success text-white fs-12 px-3 py-1.5 rounded-pill shadow-sm">
                        <i class="fa fa-circle-check me-1"></i>Realisasi: 100.0% (8 dari 8 Kab/Kota Terukur)
                    </span>
                    <a href="monitoring_kualitas_layanan.php" class="btn btn-outline-info btn-sm rounded-pill px-3">
                        <i class="material-symbols-outlined fs-16 align-middle me-1">speed</i> Menu Kualitas Layanan
                    </a>
                    <a href="https://pmt.postel.go.id" target="_blank" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                        <i class="material-symbols-outlined fs-16 align-middle me-1">open_in_new</i> Portal PMT
                    </a>
                </div>
            </div>

            <!-- 4 KARTU PARAMETER EKSEKUTIF QOS -->
            <div class="row g-3 mb-4">
                <!-- Parameter 1: Cakupan Wilayah Kerja -->
                <div class="col-xl-3 col-sm-6">
                    <div class="pk-param-card h-100 p-3 rounded-3" style="background: #ffffff; border: 1px solid rgba(10, 22, 40, 0.08); box-shadow: 0 1px 3px rgba(10, 22, 40, 0.03);">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge bg-primary bg-opacity-10 text-primary fs-10 fw-bold">WILAYAH KERJA</span>
                            <span class="badge bg-success text-white fs-10 px-2 py-0.5 rounded-pill">
                                <i class="fa fa-check me-1"></i>100% Target
                            </span>
                        </div>
                        <h4 class="fw-bold text-dark mb-1">8 / 8 <small class="fs-11 text-muted">Kab/Kota</small></h4>
                        <div class="fs-12 fw-semibold text-primary mb-1">80% Wilayah Kerja Terukur</div>
                        <div class="progress mb-2" style="height: 6px;">
                            <div class="progress-bar bg-success" role="progressbar" style="width: 100%;"></div>
                        </div>
                        <p class="fs-11 text-muted mb-0" style="line-height: 1.35;">
                            Samarinda, Balikpapan, Kukar, Bontang, PPU/IKN, Kutim, Berau, dan Paser selesai diukur via Drive Test & Static Test.
                        </p>
                    </div>
                </div>

                <!-- Parameter 2: Operator Tercepat (Bandwidth) -->
                <div class="col-xl-3 col-sm-6">
                    <div class="pk-param-card h-100 p-3 rounded-3" style="background: #ffffff; border: 1px solid rgba(10, 22, 40, 0.08); box-shadow: 0 1px 3px rgba(10, 22, 40, 0.03);">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge bg-info bg-opacity-10 text-info fs-10 fw-bold">TOP THROUGHPUT</span>
                            <span class="badge bg-info text-white fs-10 px-2 py-0.5 rounded-pill">Rank #1 Speed</span>
                        </div>
                        <h4 class="fw-bold text-dark mb-1">XL Axiata <small class="fs-11 text-muted">120.3 Mbps</small></h4>
                        <div class="fs-12 fw-semibold text-info mb-1">Download & Upload Tertinggi</div>
                        <div class="progress mb-2" style="height: 6px;">
                            <div class="progress-bar bg-info" role="progressbar" style="width: 100%;"></div>
                        </div>
                        <p class="fs-11 text-muted mb-0" style="line-height: 1.35;">
                            Rata-rata DL 120.30 Mbps dan UL 66.13 Mbps di Samarinda, Berau, & Paser. Tingkat keberhasilan speedtest hingga 100%.
                        </p>
                    </div>
                </div>

                <!-- Parameter 3: Operator Paling Stabil & Video -->
                <div class="col-xl-3 col-sm-6">
                    <div class="pk-param-card h-100 p-3 rounded-3" style="background: #ffffff; border: 1px solid rgba(10, 22, 40, 0.08); box-shadow: 0 1px 3px rgba(10, 22, 40, 0.03);">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge bg-danger bg-opacity-10 text-danger fs-10 fw-bold">VIDEO & APLIKASI</span>
                            <span class="badge bg-danger text-white fs-10 px-2 py-0.5 rounded-pill">Rank #1 Stabil</span>
                        </div>
                        <h4 class="fw-bold text-dark mb-1">Telkomsel <small class="fs-11 text-muted">99.4% SR</small></h4>
                        <div class="fs-12 fw-semibold text-danger mb-1">Layanan YouTube & IG Unggul</div>
                        <div class="progress mb-2" style="height: 6px;">
                            <div class="progress-bar bg-danger" role="progressbar" style="width: 99.4%;"></div>
                        </div>
                        <p class="fs-11 text-muted mb-0" style="line-height: 1.35;">
                            Dominasi resolusi HD 720p (93.5% - 96.7%), IG Post Video SR hingga 98.3%, serta kekuatan sinyal 4G paling konsisten.
                        </p>
                    </div>
                </div>

                <!-- Parameter 4: Kondisi Sinyal 4G LTE -->
                <div class="col-xl-3 col-sm-6">
                    <div class="pk-param-card h-100 p-3 rounded-3" style="background: #ffffff; border: 1px solid rgba(10, 22, 40, 0.08); box-shadow: 0 1px 3px rgba(10, 22, 40, 0.03);">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="badge bg-success bg-opacity-10 text-success fs-10 fw-bold">CAKUPAN RADIO 4G</span>
                            <span class="badge bg-success text-white fs-10 px-2 py-0.5 rounded-pill">Baik Sekali</span>
                        </div>
                        <h4 class="fw-bold text-dark mb-1">4G LTE <small class="fs-11 text-muted">Dominan</small></h4>
                        <div class="fs-12 fw-semibold text-success mb-1">RSRP -81 s.d. -96 dBm</div>
                        <div class="progress mb-2" style="height: 6px;">
                            <div class="progress-bar bg-success" role="progressbar" style="width: 100%;"></div>
                        </div>
                        <p class="fs-11 text-muted mb-0" style="line-height: 1.35;">
                            100% rute protokol terlayani 4G LTE. Temuan interferensi SINR tercatat dan diteruskan ke PMT Pusat untuk evaluasi.
                        </p>
                    </div>
                </div>
            </div>

            <!-- ROW 2: CHART THROUGHPUT & RINGKASAN METODOLOGI PMT -->
            <div class="row g-3 mb-4">
                <!-- Col 8: Chart Komparasi Kecepatan 3 Operator -->
                <div class="col-xl-8">
                    <div class="card border rounded-3 p-3 h-100" style="background: #ffffff; border: 1px solid rgba(10, 22, 40, 0.08); box-shadow: 0 1px 3px rgba(10, 22, 40, 0.03);">
                        <div class="d-flex flex-wrap align-items-center justify-content-between mb-3 pb-2 border-bottom">
                            <div>
                                <h6 class="fw-bold text-dark mb-0 fs-13 d-flex align-items-center">
                                    <i class="material-symbols-outlined text-info fs-18 me-1">bar_chart</i>
                                    Komparasi Throughput Download & Upload 3 Operator (Samarinda, Berau, Paser)
                                </h6>
                                <span class="fs-11 text-muted">Hasil pengujian resmi Drive Test & Static Test (Software SmartMon / Freerider Backpack Gen 4)</span>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge bg-light text-dark border fs-10">XL: #1 Speed</span>
                                <span class="badge bg-light text-dark border fs-10">Tsel: #1 Coverage</span>
                                <span class="badge bg-light text-dark border fs-10">Isat: #3 Speed</span>
                            </div>
                        </div>
                        <div id="chart-pk8-throughput" style="min-height: 270px;"></div>
                    </div>
                </div>

                <!-- Col 4: Ringkasan Metodologi & Temuan Teknis -->
                <div class="col-xl-4">
                    <div class="card border rounded-3 p-3 h-100" style="background: #ffffff; border: 1px solid rgba(10, 22, 40, 0.08); box-shadow: 0 1px 3px rgba(10, 22, 40, 0.03);">
                        <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
                            <h6 class="fw-bold text-dark mb-0 fs-13 d-flex align-items-center">
                                <i class="material-symbols-outlined text-primary fs-18 me-1">verified_user</i>
                                Metodologi Uji & Temuan Sinyal
                            </h6>
                            <span class="badge bg-success text-white fs-10 rounded-pill">PMT Komdigi</span>
                        </div>

                        <!-- Metodologi Box -->
                        <div class="p-3 rounded-3 mb-3" style="background: #f0f9ff; border: 1px solid #bae6fd;">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <span class="fs-11 fw-bold text-primary text-uppercase">STANDAR PENGUJIAN REGULER</span>
                                <span class="badge bg-primary text-white fs-10 rounded-pill">Perdirjen PPI 7/2024</span>
                            </div>
                            <div class="fs-12 text-dark fw-semibold mb-1">
                                Drive Test min. 5 Jam (±40 km/jam) di Jam Sibuk
                            </div>
                            <div class="fs-11 text-muted" style="line-height: 1.4;">
                                Static Test 1 jam di minimal 3 titik POI. Pengukuran mencakup Youtube Live Streaming, Browsing, Speedtest, HTTP DL/UL, Ping, WA Call/Message.
                            </div>
                        </div>

                        <!-- Temuan SINR Box -->
                        <div class="p-3 rounded-3" style="background: #fef2f2; border: 1px solid #fecaca;">
                            <div class="d-flex align-items-center justify-content-between mb-1">
                                <span class="fs-11 fw-bold text-danger text-uppercase">TEMUAN INTERFERENSI SINR 4G</span>
                                <span class="badge bg-danger text-white fs-10 rounded-pill">Perlu Optimalisasi</span>
                            </div>
                            <div class="fs-11 text-dark mb-1">
                                Persentase <em>Bad SINR</em> tercatat: Indosat (45.9% - 67.5%), Telkomsel (43.8% - 51.9%), XL (31.0% - 41.3%).
                            </div>
                            <div class="fs-10 text-muted fst-italic">
                                Sinyal 5G belum terukur (No Data). Temuan interferensi diteruskan ke PMT dan operator terkait untuk tindak lanjut.
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <!-- Fallback Chart Sederhana untuk PK.3 - PK.8 -->
            <div class="card pk-chart-card p-3 mb-4">
                <div class="d-flex flex-wrap align-items-center justify-content-between mb-3 pb-2 border-bottom">
                    <div>
                        <h6 class="fw-bold text-dark mb-0 fs-13 d-flex align-items-center">
                            <i class="material-symbols-outlined text-primary fs-18 me-1">trending_up</i>
                            Grafik Capaian Bulanan - <?= htmlspecialchars($activePk['title']) ?>
                        </h6>
                        <span class="fs-11 text-muted">Perkembangan realisasi kumulatif bulanan tahun <?= $selectedYear ?></span>
                    </div>
                    <span class="badge bg-primary text-white fs-11 px-2.5 py-1">
                        Realisasi s.d. Saat Ini: <?= $activePk['realization'] ?><?= $activePk['unit'] ?> (<?= $pctTarget ?>%)
                    </span>
                </div>
                <div id="chart-sfr-capaian" style="min-height: 260px;"></div>
            </div>
        <?php endif; ?>
