            <?php if ($selectedCode === 'PK.2' && $selectedYear === 2026): ?>
                <!-- TABEL KHUSUS PK.2 PERSIS SESUAI DOKUMEN RESMI BALMON -->
                <div class="table-responsive">
                    <table class="pk-table-clean">
                        <thead>
                            <tr>
                                <th rowspan="2" class="text-center align-middle" style="width: 40px; border-right: 1px solid #bae6fd;">No</th>
                                <th rowspan="2" class="align-middle" style="width: 100px; border-right: 1px solid #bae6fd;">Bulan</th>
                                <th colspan="3" class="text-center" style="border-right: 1px solid #bae6fd; background: #e0f2fe;">Pengukuran FM Siaran</th>
                                <th colspan="3" class="text-center" style="border-right: 1px solid #bae6fd; background: #e0f2fe;">Pengukuran TV Digital</th>
                                <th colspan="3" class="text-center" style="border-right: 1px solid #bae6fd; background: #fef3c7; color: #92400e;">Remote Site</th>
                                <th colspan="3" class="text-center" style="border-right: 1px solid #bae6fd; background: #dcfce7; color: #166534;">Open Shelter</th>
                                <th rowspan="2" class="text-center align-middle" style="width: 100px; border-right: 1px solid #bae6fd; background: #eff6ff;">Total Capaian (Stn)</th>
                                <th rowspan="2" class="text-center align-middle" style="width: 100px; background: #eff6ff;">Capaian PK (%)</th>
                            </tr>
                            <tr>
                                <!-- FM -->
                                <th class="text-center" style="font-size: 10px; width: 55px;">Target</th>
                                <th class="text-center" style="font-size: 10px; width: 55px;">Capaian</th>
                                <th class="text-center" style="font-size: 10px; width: 60px; border-right: 1px solid #bae6fd;">%</th>
                                <!-- TV -->
                                <th class="text-center" style="font-size: 10px; width: 55px;">Target</th>
                                <th class="text-center" style="font-size: 10px; width: 55px;">Capaian</th>
                                <th class="text-center" style="font-size: 10px; width: 60px; border-right: 1px solid #bae6fd;">%</th>
                                <!-- Remote Site -->
                                <th class="text-center" style="font-size: 10px; width: 60px;">Target</th>
                                <th class="text-center" style="font-size: 10px; width: 65px;">Capaian</th>
                                <th class="text-center" style="font-size: 10px; width: 60px; border-right: 1px solid #bae6fd;">%</th>
                                <!-- Open Shelter -->
                                <th class="text-center" style="font-size: 10px; width: 55px;">Target</th>
                                <th class="text-center" style="font-size: 10px; width: 55px;">Capaian</th>
                                <th class="text-center" style="font-size: 10px; width: 60px; border-right: 1px solid #bae6fd;">%</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pk2OfficialTable as $mNum => $r): ?>
                                <?php $isRowActive = ($selectedMonth === $mNum); ?>
                                <tr data-table-month="<?= $mNum ?>" class="<?= $isRowActive ? 'row-active' : '' ?>">
                                    <td class="text-center text-muted fw-bold"><?= $mNum ?></td>
                                    <td class="fw-bold">
                                        <a href="pk_view.php?code=PK.2&year=<?= $selectedYear ?>&month=<?= $mNum ?>" onclick="selectMonthRealtime(<?= $mNum ?>); return false;" class="text-decoration-none <?= $isRowActive ? 'text-primary' : 'text-dark' ?>">
                                            <?= htmlspecialchars($r['month_name']) ?>
                                            <span class="row-active-dot badge bg-primary rounded-circle p-1 ms-1" style="width: 5px; height: 5px; display: <?= $isRowActive ? 'inline-block' : 'none' ?>;"></span>
                                        </a>
                                    </td>
                                    <!-- FM Siaran -->
                                    <td class="text-center text-muted"><?= $r['fm_target'] ?></td>
                                    <td class="text-center fw-semibold text-dark"><?= $r['fm_capaian'] ?></td>
                                    <td class="text-center fw-bold <?= ($r['fm_pct'] >= 100) ? 'text-success' : 'text-primary' ?>"><?= number_format($r['fm_pct'], 2) ?>%</td>
                                    <!-- TV Digital -->
                                    <td class="text-center text-muted"><?= $r['tv_target'] ?></td>
                                    <td class="text-center fw-semibold text-dark"><?= $r['tv_capaian'] ?></td>
                                    <td class="text-center fw-bold <?= ($r['tv_pct'] >= 90) ? 'text-success' : 'text-info' ?>"><?= number_format($r['tv_pct'], 2) ?>%</td>
                                    <!-- Remote Site -->
                                    <td class="text-center text-muted"><?= number_format($r['remote_target'], 0, ',', '.') ?></td>
                                    <td class="text-center fw-semibold text-dark"><?= number_format($r['remote_capaian'], 0, ',', '.') ?></td>
                                    <td class="text-center fw-bold text-dark"><?= number_format($r['remote_pct'], 2) ?>%</td>
                                    <!-- Open Shelter -->
                                    <td class="text-center text-muted"><?= $r['shelter_target'] ?></td>
                                    <td class="text-center fw-semibold text-dark"><?= $r['shelter_capaian'] ?></td>
                                    <td class="text-center fw-bold <?= ($r['shelter_pct'] >= 100) ? 'text-success' : 'text-dark' ?>"><?= number_format($r['shelter_pct'], 2) ?>%</td>
                                    <!-- Total Capaian -->
                                    <td class="text-center fw-bold text-primary fs-13"><?= number_format($r['total_capaian'], 0, ',', '.') ?></td>
                                    <!-- Capaian PK -->
                                    <td class="text-center fw-bold <?= ($r['pk_pct'] >= 90) ? 'text-success' : (($r['pk_pct'] > 0) ? 'text-primary' : 'text-muted') ?> fs-13">
                                        <?= number_format($r['pk_pct'], 2) ?>%
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="2" class="text-uppercase text-dark">TOTAL TARGET / REALISASI:</td>
                                <td class="text-center text-muted">50</td>
                                <td class="text-center fw-bold text-success">50</td>
                                <td class="text-center text-success">100%</td>
                                <td class="text-center text-muted">18</td>
                                <td class="text-center fw-bold text-info">17</td>
                                <td class="text-center text-info">94.44%</td>
                                <td class="text-center text-muted">2.053</td>
                                <td class="text-center fw-bold text-primary">1.791</td>
                                <td class="text-center text-primary">87.25%</td>
                                <td class="text-center text-muted">262</td>
                                <td class="text-center fw-bold text-success">330</td>
                                <td class="text-center text-success">125.86%</td>
                                <td class="text-center fw-bold text-dark fs-14">2.188 <small class="fs-10 text-muted">/ 2.383</small></td>
                                <td class="text-center fw-bold text-success fs-14">91.82%</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            <?php elseif ($selectedCode === 'PK.1' && $selectedYear === 2026): ?>
                <!-- TABEL KOMPREHENSIF PK.1 (4 PARAMETER KUNCI EVALUASI MONITORING SFR) -->
                <div class="table-responsive">
                    <table class="pk-table-clean">
                        <thead>
                            <tr>
                                <th rowspan="2" class="text-center align-middle" style="width: 40px; border-right: 1px solid #bae6fd;">No</th>
                                <th rowspan="2" class="align-middle" style="width: 95px; border-right: 1px solid #bae6fd;">Bulan</th>
                                <th colspan="3" class="text-center" style="border-right: 1px solid #bae6fd; background: #e0f2fe; color: #0369a1;">Param 1: Wilayah Observasi</th>
                                <th colspan="3" class="text-center" style="border-right: 1px solid #bae6fd; background: #dcfce7; color: #166534;">Param 2: ISR Termonitor</th>
                                <th colspan="2" class="text-center" style="border-right: 1px solid #bae6fd; background: #fef3c7; color: #92400e;">Param 3: Pengguna</th>
                                <th colspan="2" class="text-center" style="border-right: 1px solid #bae6fd; background: #ede9fe; color: #5b21b6;">Param 4: Sanksi</th>
                                <th rowspan="2" class="text-center align-middle" style="width: 95px; border-right: 1px solid #bae6fd; background: #eff6ff; color: #1d4ed8;">Capaian PK (%)</th>
                                <th rowspan="2" class="align-middle" style="min-width: 220px;">Rincian Daerah Terobservasi</th>
                            </tr>
                            <tr>
                                <!-- Param 1: Kab/Kota -->
                                <th class="text-center" style="font-size: 10px; width: 55px;">Target</th>
                                <th class="text-center" style="font-size: 10px; width: 55px;">Realisasi</th>
                                <th class="text-center" style="font-size: 10px; width: 60px; border-right: 1px solid #bae6fd;">% PK</th>
                                <!-- Param 2: ISR -->
                                <th class="text-center" style="font-size: 10px; width: 60px;">Target</th>
                                <th class="text-center" style="font-size: 10px; width: 65px;">Realisasi</th>
                                <th class="text-center" style="font-size: 10px; width: 65px; border-right: 1px solid #bae6fd;">% Capaian</th>
                                <!-- Param 3: Pengguna -->
                                <th class="text-center" style="font-size: 10px; width: 65px;">Terdata</th>
                                <th class="text-center" style="font-size: 10px; width: 65px; border-right: 1px solid #bae6fd;">Identifikasi</th>
                                <!-- Param 4: Sanksi -->
                                <th class="text-center" style="font-size: 10px; width: 50px;">Target</th>
                                <th class="text-center" style="font-size: 10px; width: 55px; border-right: 1px solid #bae6fd;">Realisasi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php for ($mNum = 1; $mNum <= 12; $mNum++): ?>
                                <?php 
                                    $r = $pk1MonthlyDetails[$mNum] ?? null;
                                    if (!$r) continue;
                                    $isRowActive = ($selectedMonth === $mNum);
                                    $isPending = ($r['isr'] === null);
                                    $pIsrPct = $isPending ? null : round(($r['isr'] / 1312) * 100, 1);
                                ?>
                                <tr data-table-month="<?= $mNum ?>" class="<?= $isRowActive ? 'row-active' : '' ?>">
                                    <td class="text-center text-muted fw-bold"><?= $mNum ?></td>
                                    <td class="fw-bold">
                                        <a href="pk_view.php?code=PK.1&year=<?= $selectedYear ?>&month=<?= $mNum ?>" onclick="selectMonthRealtime(<?= $mNum ?>); return false;" class="text-decoration-none <?= $isRowActive ? 'text-primary' : 'text-dark' ?>">
                                            <?= htmlspecialchars($monthNames[$mNum]) ?>
                                            <span class="row-active-dot badge bg-primary rounded-circle p-1 ms-1" style="width: 5px; height: 5px; display: <?= $isRowActive ? 'inline-block' : 'none' ?>;"></span>
                                        </a>
                                    </td>
                                    <!-- Param 1: Wilayah / Kab.Kota -->
                                    <td class="text-center text-muted">8</td>
                                    <td class="text-center fw-semibold text-dark"><?= $isPending ? '-' : $r['kab_count'] ?></td>
                                    <td class="text-center fw-bold <?= (!$isPending && $r['capaian_pct'] >= 80) ? 'text-success' : 'text-primary' ?>">
                                        <?= $isPending ? '-' : number_format($r['capaian_pct'], 1) . '%' ?>
                                    </td>
                                    <!-- Param 2: ISR Termonitor -->
                                    <td class="text-center text-muted">1.312</td>
                                    <td class="text-center fw-semibold text-dark"><?= $isPending ? '-' : number_format($r['isr'], 0, ',', '.') ?></td>
                                    <td class="text-center fw-bold <?= (!$isPending && $pIsrPct >= 100) ? 'text-success' : 'text-primary' ?>">
                                        <?= $isPending ? '-' : number_format($pIsrPct, 1) . '%' ?>
                                    </td>
                                    <!-- Param 3: Pengguna -->
                                    <td class="text-center fw-semibold text-dark"><?= $isPending ? '-' : number_format($r['users'], 0, ',', '.') ?></td>
                                    <td class="text-center fw-bold <?= $isPending ? 'text-muted' : 'text-success' ?>"><?= $isPending ? '-' : '100%' ?></td>
                                    <!-- Param 4: Sanksi -->
                                    <td class="text-center text-muted">0</td>
                                    <td class="text-center fw-bold text-success"><?= $isPending ? '-' : ($r['sanksi'] ?? 0) ?></td>
                                    <!-- Capaian Kumulatif PK -->
                                    <td class="text-center fw-bold <?= (!$isPending && $r['capaian_pct'] >= 80) ? 'text-success' : 'text-primary' ?> fs-13">
                                        <?= $isPending ? '-' : number_format($r['capaian_pct'], 1) . '%' ?>
                                    </td>
                                    <!-- Rincian Daerah -->
                                    <td class="fs-11 <?= $isPending ? 'text-muted fst-italic' : 'text-dark' ?>">
                                        <?= $isPending ? 'Menunggu pelaksanaan observasi bulan berjalan' : htmlspecialchars($r['kab_list']) ?>
                                    </td>
                                </tr>
                            <?php endfor; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="2" class="text-uppercase text-dark fw-bold">TOTAL / REALISASI S.D. OKTOBER:</td>
                                <!-- Param 1 -->
                                <td class="text-center text-muted">8</td>
                                <td class="text-center fw-bold text-primary">10</td>
                                <td class="text-center fw-bold text-success">100.0%</td>
                                <!-- Param 2: ISR -->
                                <td class="text-center text-muted">1.312</td>
                                <td class="text-center fw-bold text-success">1.913</td>
                                <td class="text-center fw-bold text-success">145.8%</td>
                                <!-- Param 3: Pengguna -->
                                <td class="text-center fw-bold text-dark">5.831</td>
                                <td class="text-center fw-bold text-success">100%</td>
                                <!-- Param 4: Sanksi -->
                                <td class="text-center text-muted">0</td>
                                <td class="text-center fw-bold text-success">0</td>
                                <!-- Capaian PK -->
                                <td class="text-center fw-bold text-success fs-14">100.0%</td>
                                <!-- Rincian -->
                                <td class="fs-11 text-muted fw-semibold">
                                    10 dari 10 Wilayah Kerja Terobservasi (Kaltim) - Lengkap
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            <?php elseif ($selectedCode === 'PK.6' && $selectedYear === 2026): ?>
                <!-- ============================================================ -->
                <!-- TABEL KHUSUS PK.6: CAPAIAN SLA SMFR, PEMANFAATAN SPT & BMN 2026 -->
                <!-- ============================================================ -->
                
                <!-- Nav Tab Pemisah -->
                <ul class="nav nav-pills mb-3 gap-2" id="pk6Tabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active rounded-pill px-3 py-1.5 fs-12 fw-bold" id="tab-sla-tab" data-bs-toggle="pill" data-bs-target="#tab-sla" type="button" role="tab" aria-selected="true">
                            <i class="material-symbols-outlined fs-16 align-middle me-1">speed</i>
                            1. Rekapitulasi SLA Stasiun Bulanan (Jan - Mei 2026)
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link rounded-pill px-3 py-1.5 fs-12 fw-bold" id="tab-spt-tab" data-bs-toggle="pill" data-bs-target="#tab-spt" type="button" role="tab" aria-selected="false">
                            <i class="material-symbols-outlined fs-16 align-middle me-1">assignment</i>
                            2. Pemanfaatan Perangkat Berdasarkan SPT Resmi
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link rounded-pill px-3 py-1.5 fs-12 fw-bold" id="tab-bmn-tab" data-bs-toggle="pill" data-bs-target="#tab-bmn" type="button" role="tab" aria-selected="false">
                            <i class="material-symbols-outlined fs-16 align-middle me-1">inventory</i>
                            3. Kondisi 148 Unit Inventaris BMN SMFR (95.95% Baik)
                        </button>
                    </li>
                </ul>

                <div class="tab-content" id="pk6TabContent">
                    <!-- ========================================== -->
                    <!-- TAB 1: REKAPITULASI SLA STASIUN BULANAN   -->
                    <!-- ========================================== -->
                    <div class="tab-pane fade show active" id="tab-sla" role="tabpanel" aria-labelledby="tab-sla-tab">
                        <div class="table-responsive">
                            <table class="pk-table-clean">
                                <thead>
                                    <tr>
                                        <th rowspan="2" class="text-center align-middle" style="width: 40px; border-right: 1px solid #bae6fd;">No</th>
                                        <th rowspan="2" class="align-middle" style="width: 100px; border-right: 1px solid #bae6fd;">Bulan</th>
                                        <th rowspan="2" class="text-center align-middle" style="width: 75px; border-right: 1px solid #bae6fd;">Target (%)</th>
                                        <th colspan="5" class="text-center" style="border-right: 1px solid #bae6fd; background: #e0f2fe; color: #0369a1;">
                                            SLA Stasiun Tetap & Transportable
                                        </th>
                                        <th rowspan="2" class="text-center align-middle" style="width: 95px; border-right: 1px solid #bae6fd; background: #fef3c7; color: #92400e;">
                                            Stasiun Bergerak<br><small class="fw-normal">Mobil DF</small>
                                        </th>
                                        <th rowspan="2" class="text-center align-middle" style="width: 95px; border-right: 1px solid #bae6fd; background: #dcfce7; color: #166534;">
                                            SLA Gabungan<br><small class="fw-normal">Capaian UPT</small>
                                        </th>
                                        <th rowspan="2" class="text-center align-middle" style="width: 75px; border-right: 1px solid #bae6fd;">Kualitas</th>
                                        <th rowspan="2" class="text-center align-middle" style="width: 95px; border-right: 1px solid #bae6fd;">Upload SMSN</th>
                                        <th rowspan="2" class="align-middle" style="min-width: 200px;">Dokumen Laporan Resmi</th>
                                        <th rowspan="2" class="text-center align-middle" style="width: 85px;">Status</th>
                                    </tr>
                                    <tr>
                                        <!-- Sub-kolom Stasiun Tetap & Transportable -->
                                        <th class="text-center" style="font-size: 10px; width: 80px;" title="Stasiun Tetap VUHF Samarinda">VUHF Smd</th>
                                        <th class="text-center" style="font-size: 10px; width: 80px;" title="Transportable Balikpapan">Balikpapan</th>
                                        <th class="text-center" style="font-size: 10px; width: 80px;" title="Transportable Berau">Berau</th>
                                        <th class="text-center" style="font-size: 10px; width: 80px;" title="Transportable Kutai Timur">Kutai Timur</th>
                                        <th class="text-center" style="font-size: 10px; width: 85px; border-right: 1px solid #bae6fd; background: #bae6fd; color: #0369a1;">Rata-rata</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($pk6OfficialTable as $mNum => $rowSla): ?>
                                        <?php 
                                            $isRealized = in_array($mNum, [1, 2, 3, 4, 5]);
                                            $isRowSelected = ($selectedMonth === $mNum);
                                        ?>
                                        <tr data-table-month="<?= $mNum ?>" class="<?= $isRowSelected ? 'row-active' : '' ?>">
                                            <td class="text-center fw-bold text-muted"><?= $mNum ?></td>
                                            <td class="fw-bold text-dark">
                                                <a href="pk_view.php?code=PK.6&year=2026&month=<?= $mNum ?>" onclick="selectMonthRealtime(<?= $mNum ?>); return false;" class="text-decoration-none <?= $isRowSelected ? 'text-primary' : 'text-dark' ?>">
                                                    <?= $rowSla['month_name'] ?>
                                                    <span class="row-active-dot badge bg-primary rounded-circle p-1 ms-1" style="width: 6px; height: 6px; display: <?= $isRowSelected ? 'inline-block' : 'none' ?>;"></span>
                                                </a>
                                            </td>
                                            <td class="text-center text-muted fw-semibold fs-11">
                                                <?= number_format($rowSla['target_pct'], 0) ?>%
                                            </td>
                                            
                                            <!-- VUHF Samarinda (80%) -->
                                            <td class="text-center fs-11">
                                                <?php if ($isRealized): ?>
                                                    <span class="badge bg-warning bg-opacity-10 text-dark border border-warning border-opacity-25 px-1.5 py-0.5 rounded" title="3 Utama Baik, 1 Pendukung Baik, R&S DDF 255 Rusak">
                                                        <?= number_format($rowSla['vuhf_tetap_pct'], 1) ?>%
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>

                                            <!-- Balikpapan (100%) -->
                                            <td class="text-center fs-11">
                                                <?php if ($isRealized): ?>
                                                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-1.5 py-0.5 rounded">
                                                        <?= number_format($rowSla['bpp_transp_pct'], 0) ?>%
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>

                                            <!-- Berau (100% / 75%) -->
                                            <td class="text-center fs-11">
                                                <?php if ($isRealized): ?>
                                                    <span class="badge <?= $rowSla['berau_transp_pct'] < 100 ? 'bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25' : 'bg-success bg-opacity-10 text-success border border-success border-opacity-25' ?> px-1.5 py-0.5 rounded" title="<?= $rowSla['berau_transp_pct'] < 100 ? 'FMU 306 Rusak per 25 Mei' : 'Prima' ?>">
                                                        <?= number_format($rowSla['berau_transp_pct'], 1) ?>%
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>

                                            <!-- Kutai Timur (75% / 100%) -->
                                            <td class="text-center fs-11">
                                                <?php if ($isRealized): ?>
                                                    <span class="badge <?= $rowSla['kutim_transp_pct'] < 100 ? 'bg-warning bg-opacity-10 text-dark border border-warning border-opacity-25' : 'bg-success bg-opacity-10 text-success border border-success border-opacity-25' ?> px-1.5 py-0.5 rounded" title="<?= $rowSla['kutim_transp_pct'] < 100 ? 'Kendala Perangkat Utama Jan' : 'Prima' ?>">
                                                        <?= number_format($rowSla['kutim_transp_pct'], 1) ?>%
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>

                                            <!-- Rata-rata Tetap & Transp -->
                                            <td class="text-center fw-bold text-primary fs-11" style="background: #f0f9ff;">
                                                <?= $isRealized ? number_format($rowSla['avg_tetap_transp'], 2) . '%' : '-' ?>
                                            </td>

                                            <!-- Mobile DF (100% / 90%) -->
                                            <td class="text-center fs-11">
                                                <?php if ($isRealized): ?>
                                                    <span class="badge <?= $rowSla['mobile_df_pct'] < 100 ? 'bg-warning bg-opacity-10 text-dark border border-warning border-opacity-25' : 'bg-success bg-opacity-10 text-success border border-success border-opacity-25' ?> px-1.5 py-0.5 rounded" title="<?= $rowSla['mobile_df_pct'] < 100 ? 'Front Panel ESMD Rusak' : 'Prima' ?>">
                                                        <?= number_format($rowSla['mobile_df_pct'], 1) ?>%
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>

                                            <!-- SLA Gabungan UPT -->
                                            <td class="text-center fs-12 fw-bold" style="background: #f0fdf4;">
                                                <?php if ($isRealized): ?>
                                                    <span class="text-success fs-13">
                                                        <?= number_format($rowSla['sla_gabungan'], 2) ?>%
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>

                                            <!-- Kualitas -->
                                            <td class="text-center fs-11 fw-semibold text-muted">
                                                <?= $isRealized ? number_format($rowSla['quality_pct'], 0) . '%' : '-' ?>
                                            </td>

                                            <!-- Upload SMSN -->
                                            <td class="text-center fs-11">
                                                <?php if ($isRealized): ?>
                                                    <span class="badge bg-light text-dark border px-2 py-0.5 rounded-pill" title="<?= htmlspecialchars($rowSla['okupansi_dates']) ?>">
                                                        <i class="fa fa-cloud-arrow-up text-success me-1"></i><?= $rowSla['okupansi_count'] ?>x
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>

                                            <!-- Dokumen Laporan -->
                                            <td>
                                                <?php if ($isRealized): ?>
                                                    <div class="fw-bold text-dark fs-11 text-truncate" style="max-width: 240px;" title="<?= htmlspecialchars($rowSla['nd_number']) ?>">
                                                        <i class="fa fa-file-pdf text-danger me-1"></i>ND: <?= htmlspecialchars($rowSla['nd_number']) ?>
                                                    </div>
                                                    <small class="text-muted fs-10">Tgl: <?= htmlspecialchars($rowSla['nd_date']) ?> • <?= htmlspecialchars($rowSla['signer']) ?></small>
                                                <?php else: ?>
                                                    <span class="text-muted fs-11 fst-italic">Laporan belum periode berjalan</span>
                                                <?php endif; ?>
                                            </td>

                                            <!-- Status -->
                                            <td class="text-center">
                                                <?php if ($isRealized): ?>
                                                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 fs-10 px-2 py-0.5 rounded-pill">
                                                        <i class="fa fa-check me-1"></i>Tercapai
                                                    </span>
                                                <?php elseif ($mNum === 10): ?>
                                                    <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 fs-10 px-2 py-0.5 rounded-pill">
                                                        <i class="fa fa-clock me-1"></i>Proses
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-light text-muted border fs-10 px-2 py-0.5 rounded-pill">
                                                        Rencana
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr class="fw-bold" style="background: #f8fafc; border-top: 2px solid #cbd5e1;">
                                        <td colspan="3" class="text-uppercase text-dark fs-11">RATA-RATA REALISASI s.d. MEI 2026:</td>
                                        <td class="text-center text-dark fs-11">80.00%</td>
                                        <td class="text-center text-success fs-11">100.00%</td>
                                        <td class="text-center text-primary fs-11">95.00%</td>
                                        <td class="text-center text-primary fs-11">95.00%</td>
                                        <td class="text-center fw-bold text-primary fs-12" style="background: #e0f2fe;">92.50%</td>
                                        <td class="text-center fw-bold text-dark fs-12">92.00%</td>
                                        <td class="text-center fw-bold text-success fs-14" style="background: #dcfce7;">92.25%</td>
                                        <td class="text-center fw-bold text-success fs-11">100%</td>
                                        <td class="text-center fw-bold text-primary fs-11">22x Upload</td>
                                        <td colspan="2" class="fs-11 text-success fw-semibold">
                                            <i class="fa fa-check-double me-1"></i>Target Tahunan 86% Berhasil Terlampaui (+6.25%)
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>

                    <!-- ========================================== -->
                    <!-- TAB 2: PEMANFAATAN PERANGKAT SESUAI SPT    -->
                    <!-- ========================================== -->
                    <div class="tab-pane fade" id="tab-spt" role="tabpanel" aria-labelledby="tab-spt-tab">
                        <div class="table-responsive">
                            <table class="table table-hover table-sm align-middle fs-12 mb-0">
                                <thead class="bg-light text-dark">
                                    <tr>
                                        <th class="text-center" style="width: 45px;">No</th>
                                        <th style="min-width: 170px;">Nomor SPT & Tanggal</th>
                                        <th style="width: 90px;">Periode</th>
                                        <th style="width: 130px;">Kelas & Lokasi</th>
                                        <th style="min-width: 170px;">Perangkat SMFR</th>
                                        <th>Rincian Kegiatan</th>
                                        <th class="text-center" style="width: 80px;">Durasi</th>
                                        <th style="min-width: 220px;">Output Kegiatan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($pk6SptUtilization as $idxSpt => $sptRow): ?>
                                        <tr>
                                            <td class="text-center fw-bold text-muted"><?= $idxSpt + 1 ?></td>
                                            <td>
                                                <div class="fw-bold text-dark fs-11">
                                                    <?= htmlspecialchars($sptRow['spt']) ?>
                                                </div>
                                                <small class="text-muted fs-10"><?= htmlspecialchars($sptRow['dates']) ?></small>
                                            </td>
                                            <td>
                                                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 fs-10">
                                                    <?= htmlspecialchars($sptRow['period']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="fw-semibold text-dark fs-11"><?= htmlspecialchars($sptRow['station']) ?></div>
                                                <small class="text-muted fs-10"><?= htmlspecialchars($sptRow['location']) ?></small>
                                            </td>
                                            <td>
                                                <span class="badge bg-light text-dark border fs-10 font-monospace text-wrap text-start">
                                                    <?= htmlspecialchars($sptRow['equipment']) ?>
                                                </span>
                                            </td>
                                            <td class="fs-11 text-dark">
                                                <?= htmlspecialchars($sptRow['activity']) ?>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 fs-11 fw-bold">
                                                    <?= htmlspecialchars($sptRow['duration']) ?>
                                                </span>
                                            </td>
                                            <td class="fs-11 text-muted">
                                                <?= htmlspecialchars($sptRow['output']) ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- ========================================== -->
                    <!-- TAB 3: KONDISI 148 BMN SMFR                -->
                    <!-- ========================================== -->
                    <div class="tab-pane fade" id="tab-bmn" role="tabpanel" aria-labelledby="tab-bmn-tab">
                        <!-- Stat Box BMN SMFR -->
                        <div class="row g-3 mb-3">
                            <div class="col-md-3">
                                <div class="p-3 rounded-3 bg-light border text-center">
                                    <span class="fs-10 text-muted fw-bold text-uppercase d-block mb-1">Total Unit BMN</span>
                                    <h3 class="fw-bold text-dark mb-0">148 <small class="fs-12 text-muted">Unit</small></h3>
                                    <span class="fs-11 text-muted">Seluruh Aset SMFR</span>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="p-3 rounded-3 bg-light border text-center">
                                    <span class="fs-10 text-muted fw-bold text-uppercase d-block mb-1">Perangkat Kondisi Baik</span>
                                    <h3 class="fw-bold text-success mb-0">142 <small class="fs-12 text-muted">Unit</small></h3>
                                    <span class="badge bg-success text-white fs-10 rounded-pill">95.95% Berfungsi</span>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="p-3 rounded-3 bg-light border text-center">
                                    <span class="fs-10 text-muted fw-bold text-uppercase d-block mb-1">Perangkat Kondisi Rusak</span>
                                    <h3 class="fw-bold text-danger mb-0">6 <small class="fs-12 text-muted">Unit</small></h3>
                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 fs-10 rounded-pill">4.05% Teridentifikasi</span>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="p-3 rounded-3 bg-light border text-center">
                                    <span class="fs-10 text-muted fw-bold text-uppercase d-block mb-1">Kelompok Aset</span>
                                    <h3 class="fw-bold text-primary mb-0">3 <small class="fs-12 text-muted">Kategori</small></h3>
                                    <span class="fs-11 text-muted">Utama, Pendukung & Komunikasi</span>
                                </div>
                            </div>
                        </div>

                        <!-- Tabel Sebaran Kondisi per Stasiun / Site -->
                        <div class="table-responsive">
                            <table class="table table-hover table-sm align-middle fs-12 mb-0">
                                <thead class="bg-light text-dark">
                                    <tr>
                                        <th class="text-center" style="width: 45px;">No</th>
                                        <th>Nama Stasiun / Site Monitoring</th>
                                        <th>Lokasi Penempatan</th>
                                        <th class="text-center" style="width: 100px;">Total Unit</th>
                                        <th class="text-center text-success" style="width: 100px;">Kondisi Baik</th>
                                        <th class="text-center text-danger" style="width: 100px;">Kondisi Rusak</th>
                                        <th>Catatan & Nomor Surat Pelaporan Kerusakan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $noStn = 1; foreach ($pk6InventoryStats['stasiun'] as $stnName => $stnInfo): ?>
                                        <tr>
                                            <td class="text-center fw-bold text-muted"><?= $noStn++ ?></td>
                                            <td class="fw-bold text-dark">
                                                <i class="material-symbols-outlined fs-15 text-primary align-middle me-1">cell_tower</i>
                                                <?= htmlspecialchars($stnName) ?>
                                            </td>
                                            <td class="text-muted"><?= htmlspecialchars($stnInfo['lokasi']) ?></td>
                                            <td class="text-center fw-bold text-dark"><?= $stnInfo['total'] ?> Unit</td>
                                            <td class="text-center fw-bold text-success"><?= $stnInfo['baik'] ?> Unit</td>
                                            <td class="text-center fw-bold <?= $stnInfo['rusak'] > 0 ? 'text-danger' : 'text-muted' ?>">
                                                <?= $stnInfo['rusak'] > 0 ? $stnInfo['rusak'] . ' Unit' : '-' ?>
                                            </td>
                                            <td class="fs-11">
                                                <?php if ($stnInfo['rusak'] > 0): ?>
                                                    <span class="badge bg-warning bg-opacity-10 text-dark border border-warning border-opacity-25 px-2 py-0.5 rounded">
                                                        <i class="fa fa-triangle-exclamation text-warning me-1"></i><?= htmlspecialchars($stnInfo['catatan']) ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-success"><i class="fa fa-circle-check me-1"></i><?= htmlspecialchars($stnInfo['catatan']) ?></span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php elseif ($selectedCode === 'PK.3' && $selectedYear === 2026): ?>
                <!-- ============================================================ -->
                <!-- TABEL & RINCIAN KHUSUS PK.3: PENANGANAN GANGGUAN FREKUENSI RADIO 2026 -->
                <!-- Berdasarkan 2 Laporan Penanganan Gangguan Resmi & BAP Balmon Samarinda -->
                <!-- Sesuai Trouble Ticket laporgangguansfr.postel.go.id & SOP Ditjen SDPPI -->
                <!-- ============================================================ -->
                
                <!-- Nav Tab Pemisah -->
                <ul class="nav nav-pills mb-3 gap-2" id="pk3Tabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active rounded-pill px-3 py-1.5 fs-12 fw-bold" id="tab-pk3-rekap-tab" data-bs-toggle="pill" data-bs-target="#tab-pk3-rekap" type="button" role="tab" aria-selected="true">
                            <i class="material-symbols-outlined fs-16 align-middle me-1">calendar_month</i>
                            1. Rekapitulasi 12 Bulan Riil & Status Penanganan Gangguan
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link rounded-pill px-3 py-1.5 fs-12 fw-bold" id="tab-pk3-kasus-tab" data-bs-toggle="pill" data-bs-target="#tab-pk3-kasus" type="button" role="tab" aria-selected="false">
                            <i class="material-symbols-outlined fs-16 align-middle me-1">troubleshoot</i>
                            2. Komparasi Teknis 2 Kasus Aduan Riil (PT. Kideco & PT. MHU)
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link rounded-pill px-3 py-1.5 fs-12 fw-bold" id="tab-pk3-sop-tab" data-bs-toggle="pill" data-bs-target="#tab-pk3-sop" type="button" role="tab" aria-selected="false">
                            <i class="material-symbols-outlined fs-16 align-middle me-1">verified_user</i>
                            3. SOP Penanganan Gangguan, Waktu Respon & Regulasi SDPPI
                        </button>
                    </li>
                </ul>

                <div class="tab-content" id="pk3TabContent">
                    <!-- ========================================== -->
                    <!-- TAB 1: REKAPITULASI 12 BULAN RIIL          -->
                    <!-- ========================================== -->
                    <div class="tab-pane fade show active" id="tab-pk3-rekap" role="tabpanel" aria-labelledby="tab-pk3-rekap-tab">
                        
                        <!-- BANNER SUMMARY CAPAIAN -->
                        <div class="row g-2 mb-3">
                            <div class="col-md-3 col-6">
                                <div class="p-2.5 rounded-3 border bg-light">
                                    <div class="text-muted fs-11 text-uppercase fw-semibold mb-0.5">Target Kinerja</div>
                                    <div class="fs-14 fw-bold text-dark">100% Selesai</div>
                                    <small class="text-muted fs-10">Penyelesaian aduan masuk</small>
                                </div>
                            </div>
                            <div class="col-md-3 col-6">
                                <div class="p-2.5 rounded-3 border bg-light">
                                    <div class="text-muted fs-11 text-uppercase fw-semibold mb-0.5">Aduan Masuk (Riil)</div>
                                    <div class="fs-14 fw-bold text-danger">2 Pengaduan Resmi</div>
                                    <small class="text-muted fs-10">April (Kideco) & Ags (MHU)</small>
                                </div>
                            </div>
                            <div class="col-md-3 col-6">
                                <div class="p-2.5 rounded-3 border bg-light">
                                    <div class="text-muted fs-11 text-uppercase fw-semibold mb-0.5">Aduan Selesai Tuntas</div>
                                    <div class="fs-14 fw-bold text-success">2 Kasus (100% Clean)</div>
                                    <small class="text-muted fs-10">BAP T-67, 68, 228, 229</small>
                                </div>
                            </div>
                            <div class="col-md-3 col-6">
                                <div class="p-2.5 rounded-3 border bg-light">
                                    <div class="text-muted fs-11 text-uppercase fw-semibold mb-0.5">Bulan Tanpa Kegiatan</div>
                                    <div class="fs-14 fw-bold text-primary">10 Bulan Kondusif</div>
                                    <small class="text-muted fs-10">Nihil aduan / spektrum tertib</small>
                                </div>
                            </div>
                        </div>

                        <!-- TABEL REKAPITULASI 12 BULAN PERSIS KONDISI SESUNGGUHNYA -->
                        <div class="card border rounded-3 mb-4 overflow-hidden" style="border: 1px solid rgba(10, 22, 40, 0.08) !important; box-shadow: 0 1px 3px rgba(10, 22, 40, 0.03);">
                            <div class="p-3 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2" style="background: #ffffff;">
                                <div>
                                    <h6 class="fw-bold text-dark mb-1 fs-13 d-flex align-items-center">
                                        <i class="material-symbols-outlined text-warning fs-18 me-1.5">table_view</i>
                                        Tabel Rekapitulasi Bulanan Penanganan Gangguan Frekuensi Radio Tahun 2026
                                    </h6>
                                    <span class="fs-11 text-muted">
                                        Disesuaikan dengan kondisi sesungguhnya: 2 kegiatan penanganan pada April & Agustus, serta 10 bulan dengan keterangan spektrum kondusif.
                                    </span>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge bg-success text-white fs-11 px-2.5 py-1 rounded-pill">
                                        <i class="fa fa-circle-check me-1"></i>Realisasi Kumulatif: 100.0%
                                    </span>
                                </div>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-hover table-sm align-middle fs-12 mb-0">
                                    <thead style="background: #f8fafc; font-size: 11px;">
                                        <tr class="text-dark">
                                            <th class="text-center" style="width: 45px;">No</th>
                                            <th style="min-width: 100px;">Bulan</th>
                                            <th style="min-width: 250px;">Uraian Kegiatan Penanganan Gangguan</th>
                                            <th style="min-width: 280px;">Rincian Lokasi & Keterangan Kondisi</th>
                                            <th class="text-center" style="min-width: 80px;">Target</th>
                                            <th class="text-center" style="min-width: 80px;">Realisasi</th>
                                            <th class="text-center" style="min-width: 90px;">Capaian (%)</th>
                                            <th class="text-center" style="min-width: 130px;">Status Pelaksanaan</th>
                                            <th style="min-width: 180px;">Dasar Dokumen / BAP</th>
                                            <th class="text-center" style="min-width: 100px;">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $totTargetAduan = 0;
                                        $totRealAduan = 0;
                                        foreach ($pk3OfficialTable as $mNum => $mRow): 
                                            $isActionMonth = ($mRow['has_case'] === true);
                                            if ($isActionMonth) {
                                                $totTargetAduan += 1;
                                                $totRealAduan += 1;
                                            }
                                        ?>
                                            <tr style="<?= $isActionMonth ? 'background: #f0fdf4;' : '' ?>">
                                                <td class="text-center text-muted fw-semibold"><?= $mNum ?></td>
                                                <td>
                                                    <span class="fw-bold <?= $isActionMonth ? 'text-primary' : 'text-dark' ?>">
                                                        <?= htmlspecialchars($mRow['month_name']) ?>
                                                    </span>
                                                    <?php if ($isActionMonth): ?>
                                                        <span class="badge bg-danger text-white fs-9 px-1.5 py-0.5 rounded-pill d-block mt-0.5" style="width: fit-content;">Ada Kasus</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($isActionMonth): ?>
                                                        <div class="fw-bold text-dark fs-12 mb-0.5">
                                                            <i class="fa fa-radio text-danger me-1"></i><?= htmlspecialchars($mRow['kegiatan']) ?>
                                                        </div>
                                                        <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 fs-10 px-2 py-0.2 rounded-pill font-monospace">
                                                            Kasus #0<?= $mRow['case_id'] ?>
                                                        </span>
                                                    <?php else: ?>
                                                        <div class="text-secondary fw-semibold fs-11">
                                                            <i class="fa fa-shield-halved text-success me-1"></i><?= htmlspecialchars($mRow['kegiatan']) ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="fs-11">
                                                    <?php if ($isActionMonth): ?>
                                                        <div class="text-dark" style="line-height: 1.4;">
                                                            <?= htmlspecialchars($mRow['ket']) ?>
                                                        </div>
                                                    <?php else: ?>
                                                        <span class="text-muted" style="line-height: 1.35;">
                                                            <?= htmlspecialchars($mRow['ket']) ?>
                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-center font-monospace <?= $isActionMonth ? 'fw-bold text-dark' : 'text-muted' ?>">
                                                    <?= htmlspecialchars($mRow['target_val']) ?>
                                                </td>
                                                <td class="text-center font-monospace <?= $isActionMonth ? 'fw-bold text-success' : 'text-muted' ?>">
                                                    <?= htmlspecialchars($mRow['realization_val']) ?>
                                                </td>
                                                <td class="text-center font-monospace fw-bold text-success">
                                                    <?= number_format($mRow['cum_pct'], 1) ?>%
                                                </td>
                                                <td class="text-center">
                                                    <?php if ($isActionMonth): ?>
                                                        <span class="badge bg-success bg-opacity-15 text-success border border-success border-opacity-30 px-2 py-1 rounded-pill fs-10 fw-semibold">
                                                            <i class="fa fa-circle-check me-1"></i>Selesai Tuntas (Clean 100%)
                                                        </span>
                                                    <?php elseif ($mNum <= 10): ?>
                                                        <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 px-2 py-1 rounded-pill fs-10">
                                                            <i class="fa fa-circle-check text-success me-1"></i>Nihil Aduan (Kondusif)
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="badge bg-light text-muted border px-2 py-1 rounded-pill fs-10">
                                                            <i class="fa fa-clock me-1"></i>Siaga Monitoring
                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="fs-11">
                                                    <?php if ($isActionMonth): ?>
                                                        <span class="font-monospace text-primary fw-semibold d-block fs-10">
                                                            <?= htmlspecialchars($mRow['doc_number']) ?>
                                                        </span>
                                                        <small class="text-muted fs-10"><?= htmlspecialchars($mRow['doc_date']) ?></small>
                                                    <?php else: ?>
                                                        <span class="text-muted fs-11">-</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-center">
                                                    <?php if ($isActionMonth): ?>
                                                        <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-2.5 py-0.5 fs-11 fw-semibold shadow-sm" onclick="showKasusDetail(<?= $mRow['case_id'] ?>)">
                                                            <i class="fa fa-eye me-1"></i>Detail Kasus
                                                        </button>
                                                    <?php else: ?>
                                                        <span class="text-muted fs-11">-</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                    <tfoot style="background: #f8fafc; font-weight: bold; font-size: 11px;">
                                        <tr>
                                            <td colspan="4" class="text-end text-dark py-2">
                                                TOTAL REKAPITULASI TAHUN 2026 (PK.3 PENANGANAN GANGGUAN):
                                            </td>
                                            <td class="text-center font-monospace text-dark py-2"><?= $totTargetAduan ?> Aduan</td>
                                            <td class="text-center font-monospace text-success py-2"><?= $totRealAduan ?> Selesai</td>
                                            <td class="text-center font-monospace text-success py-2">100.0%</td>
                                            <td class="text-center py-2">
                                                <span class="badge bg-success text-white px-2 py-0.5 rounded-pill fs-10">
                                                    TERCAPAI PENUH (100%)
                                                </span>
                                            </td>
                                            <td colspan="2" class="text-muted fs-10 py-2">
                                                Formula: [2 Selesai ÷ 2 Masuk] × 100% = 100.0%
                                            </td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>

                    </div>

                    <!-- ========================================== -->
                    <!-- TAB 2: KOMPARASI TEKNIS 2 KASUS ADUAN RIIL -->
                    <!-- ========================================== -->
                    <div class="tab-pane fade" id="tab-pk3-kasus" role="tabpanel" aria-labelledby="tab-pk3-kasus-tab">
                        <div class="card border rounded-3 mb-4 overflow-hidden" style="border: 1px solid rgba(10, 22, 40, 0.08) !important; box-shadow: 0 1px 3px rgba(10, 22, 40, 0.03);">
                            <div class="p-3 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2" style="background: #eff6ff;">
                                <div>
                                    <h6 class="fw-bold text-primary mb-1 fs-13 d-flex align-items-center">
                                        <i class="material-symbols-outlined text-primary fs-18 me-1.5">compare_arrows</i>
                                        Komparasi Teknis 2 Kasus Aduan Gangguan Spektrum Frekuensi Radio Resmi Balmon Samarinda 2026
                                    </h6>
                                    <span class="fs-11 text-muted">
                                        Matriks komparasi data surat pengaduan, investigasi Direction Finding (DF), temuan sumber interferensi, tindakan lokalisir, dan nomor BAP.
                                    </span>
                                </div>
                                <span class="badge bg-primary text-white fs-11 px-2.5 py-1 rounded-pill">
                                    <i class="fa fa-shield-halved me-1"></i>2 Objek Kasus Terlindungi
                                </span>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-bordered table-sm align-middle fs-12 mb-0">
                                    <thead style="background: #f8fafc; font-size: 11px;">
                                        <tr class="text-dark">
                                            <th style="width: 220px;" class="bg-light">Parameter Penanganan</th>
                                            <th style="min-width: 320px;" class="text-primary fw-bold">
                                                <i class="fa fa-building me-1"></i>KASUS #01: PT. KIDECO JAYA AGUNG
                                            </th>
                                            <th style="min-width: 320px;" class="text-primary fw-bold">
                                                <i class="fa fa-building me-1"></i>KASUS #02: PT. MULTI HARAPAN UTAMA (MHU)
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td class="fw-semibold text-muted bg-light">Bulan Pelaksanaan</td>
                                            <td><span class="badge bg-primary bg-opacity-10 text-primary px-2 py-0.5 rounded">April 2026</span> (Pelaksanaan: 07 s.d. 11 April 2026)</td>
                                            <td><span class="badge bg-primary bg-opacity-10 text-primary px-2 py-0.5 rounded">Agustus 2026</span> (Pelaksanaan: 10 s.d. 13 Agustus 2026)</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-semibold text-muted bg-light">Surat Pengaduan Pemohon</td>
                                            <td>
                                                <strong class="font-monospace text-dark">145/180/C/III/2026-01</strong>
                                                <div class="text-muted fs-10">Tanggal: 13 Maret 2026</div>
                                            </td>
                                            <td>
                                                <strong class="font-monospace text-dark">0458/OL/MHU-KTT/VII/2026</strong>
                                                <div class="text-muted fs-10">Tanggal: 27 Juli 2026</div>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="fw-semibold text-muted bg-light">Surat Perintah Tugas (SPT)</td>
                                            <td>
                                                <span class="font-monospace text-primary fw-semibold">46/BALMON.64/KP.01.06/04/2026</span>
                                                <div class="text-muted fs-10">Tgl Terbit: 14 April 2026 (Durasi: 5 Hari)</div>
                                            </td>
                                            <td>
                                                <span class="font-monospace text-primary fw-semibold">113/BALMON.64/KP.01.06/08/2026</span>
                                                <div class="text-muted fs-10">Tgl Terbit: 04 Agustus 2026 (Durasi: 4 Hari)</div>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="fw-semibold text-muted bg-light">Wilayah Kerja / Lokasi</td>
                                            <td>Kabupaten Paser (Kec. Batu Sopang, Site SIMS, Desa Songka)</td>
                                            <td>Kabupaten Kutai Kartanegara (Kec. Loa Kulu, Desa Loa Duri & Desa Bakungan)</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-semibold text-muted bg-light">Frekuensi & Izin ISR Terganggu</td>
                                            <td>
                                                <div class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 font-monospace mb-1">
                                                    173.675 MHz & 173.250 MHz
                                                </div>
                                                <div class="text-muted fs-10 font-monospace">ISR: 03037474 & 03037508-000SU/2620252030</div>
                                                <small class="text-muted d-block">Radio Komunikasi Tambang Land Mobile</small>
                                            </td>
                                            <td>
                                                <div class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 font-monospace mb-1">
                                                    Tx 159.250 MHz / Rx 154.250 MHz
                                                </div>
                                                <div class="text-muted fs-10 font-monospace">ISR: 03112651-000SU/2620262031</div>
                                                <small class="text-muted d-block">Radio Repeater Komunikasi Tambang</small>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="fw-semibold text-muted bg-light">Sumber Gangguan / Interferensi</td>
                                            <td>
                                                <div class="p-2 rounded border bg-danger bg-opacity-10 text-danger fs-11">
                                                    <strong>Intermodulasi 173.625 MHz & 173.675 MHz</strong> serta noise induksi eksternal dari instalasi Gardu Induk PLN Batu Sopang pada 173.250 MHz.
                                                </div>
                                            </td>
                                            <td>
                                                <div class="p-2 rounded border bg-danger bg-opacity-10 text-danger fs-11">
                                                    <strong>Kebocoran Booster Penguat Sinyal TV Kabel</strong> (Surya Kabel TV Digital & TV Kabel Haji Amir) yang meradiasi Channel S08 (154.250 MHz).
                                                </div>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="fw-semibold text-muted bg-light">Alat Ukur / Kendaraan DF</td>
                                            <td>R&S PR100, Anritsu MS2090A, Antena HE300, HE400UWB, Laptop Argus, Garmin GPSMAP-65S</td>
                                            <td>Mobil Monitoring & DF Toyota Hilux (R&S ESMD DF Mode 20 MHz–3 GHz), R&S PR100, Antena HE300 & HE600</td>
                                        </tr>
                                        <tr>
                                            <td class="fw-semibold text-muted bg-light">Tindakan Penanganan & Hasil</td>
                                            <td>
                                                <div class="p-2 rounded border bg-success bg-opacity-10 text-dark fs-11">
                                                    Pelacakan DF pada 13 titik ukur di area tambang, rekomendasi modifikasi kanal ISR & pemasangan band-pass filter. Frekuensi pulih jernih 100%.
                                                </div>
                                            </td>
                                            <td>
                                                <div class="p-2 rounded border bg-success bg-opacity-10 text-dark fs-11">
                                                    Penerbitan Surat Teguran T-444, penataan kembali booster TV kabel, isolasi kabel bocor, penghentian interferensi. Frekuensi Rx 154.250 MHz clear 100%.
                                                </div>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="fw-semibold text-muted bg-light">Nomor Berita Acara (BAP)</td>
                                            <td>
                                                <strong class="font-monospace text-success">T-67/BALMON.64/SP.03.05/04/2026</strong> & <strong>T-68</strong>
                                                <div class="text-muted fs-10">Tanggal: 11 April 2026</div>
                                            </td>
                                            <td>
                                                <strong class="font-monospace text-success">T-228/BALMON.64/SP.03.03/08/2026</strong> & <strong>T-229</strong>
                                                <div class="text-muted fs-10">Tanggal: 13 Agustus 2026</div>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="fw-semibold text-muted bg-light">Tim Pelaksana Teknis</td>
                                            <td>
                                                <strong>Sri Sukisno, ST</strong> (Ketua Tim)<br>
                                                <small class="text-muted">Anggota: Rifani Tria Agustin, A.md.T, Rendy Tri Atmadja, ST</small>
                                            </td>
                                            <td>
                                                <strong>Andreo Yustiantoro Anjaya, ST</strong> (Ketua Tim)<br>
                                                <small class="text-muted">Anggota: Warko, S.Kom, M.Si, Sri Sukisno, ST, Tantowi Pahala H.S, S.Kom</small>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="fw-semibold text-muted bg-light">Status Akhir & Verifikasi</td>
                                            <td>
                                                <span class="badge bg-success text-white px-2.5 py-1 rounded-pill mb-1">
                                                    <i class="fa fa-check-double me-1"></i>Selesai Tuntas (Clean 100%)
                                                </span>
                                                <div class="text-muted fs-10">Laporan disetujui & diarsipkan sebagai pertanggungjawaban dinas.</div>
                                            </td>
                                            <td>
                                                <span class="badge bg-success text-white px-2.5 py-1 rounded-pill mb-1">
                                                    <i class="fa fa-check-double me-1"></i>Selesai Tuntas (Clean 100%)
                                                </span>
                                                <div class="text-muted fs-10">Laporan disetujui & diarsipkan sebagai pertanggungjawaban dinas.</div>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="fw-semibold text-muted bg-light">Aksi Berkas</td>
                                            <td>
                                                <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 py-1 fs-11" onclick="showKasusDetail(1)">
                                                    <i class="fa fa-folder-open me-1"></i>Buka Lembar Verifikasi Kasus 1
                                                </button>
                                            </td>
                                            <td>
                                                <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 py-1 fs-11" onclick="showKasusDetail(2)">
                                                    <i class="fa fa-folder-open me-1"></i>Buka Lembar Verifikasi Kasus 2
                                                </button>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- ========================================== -->
                    <!-- TAB 3: SOP PENANGANAN GANGGUAN & REGULASI  -->
                    <!-- ========================================== -->
                    <div class="tab-pane fade" id="tab-pk3-sop" role="tabpanel" aria-labelledby="tab-pk3-sop-tab">
                        <div class="row g-3 mb-4">
                            <div class="col-lg-7">
                                <div class="card border rounded-3 p-3 h-100" style="border: 1px solid rgba(10, 22, 40, 0.08) !important;">
                                    <h6 class="fw-bold text-dark mb-2 fs-13 d-flex align-items-center">
                                        <i class="material-symbols-outlined text-warning fs-18 me-1.5">schema</i>
                                        5 Tahapan Alur Trouble Ticket Penanganan Gangguan SFR Ditjen SDPPI
                                    </h6>
                                    <div class="d-flex flex-column gap-2.5 fs-11 mt-2">
                                        <div class="p-2.5 rounded border bg-light d-flex align-items-start gap-2.5">
                                            <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center fw-bold fs-11" style="width: 24px; height: 24px; flex-shrink: 0;">1</div>
                                            <div>
                                                <strong class="text-dark d-block">Penerimaan Aduan (Trouble Ticket):</strong>
                                                Laporan pengaduan diterima melalui portal <em>laporgangguansfr.postel.go.id</em> atau surat resmi dari pemegang Izin Stasiun Radio (ISR).
                                            </div>
                                        </div>
                                        <div class="p-2.5 rounded border bg-light d-flex align-items-start gap-2.5">
                                            <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center fw-bold fs-11" style="width: 24px; height: 24px; flex-shrink: 0;">2</div>
                                            <div>
                                                <strong class="text-dark d-block">Verifikasi Administrasi & Validasi ISR:</strong>
                                                Pemeriksaan keabsahan ISR pemohon, masa berlaku izin, koordinat stasiun, dan parameter teknis frekuensi terganggu pada database SIMS SDPPI.
                                            </div>
                                        </div>
                                        <div class="p-2.5 rounded border bg-light d-flex align-items-start gap-2.5">
                                            <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center fw-bold fs-11" style="width: 24px; height: 24px; flex-shrink: 0;">3</div>
                                            <div>
                                                <strong class="text-dark d-block">Penerbitan SPT & Investigasi Lapangan (Direction Finding):</strong>
                                                Kepala UPT menerbitkan SPT. Tim teknis diterjunkan membawa perangkat Direction Finder (R&S PR100 / Mobil DF ESMD) untuk pelacakan azimuth arah sinyal gangguan.
                                            </div>
                                        </div>
                                        <div class="p-2.5 rounded border bg-light d-flex align-items-start gap-2.5">
                                            <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center fw-bold fs-11" style="width: 24px; height: 24px; flex-shrink: 0;">4</div>
                                            <div>
                                                <strong class="text-dark d-block">Lokalisir & Eliminasi Sumber Interferensi:</strong>
                                                Penentuan titik sumber interferensi, tindakan penghentian pancaran ilegal, perbaikan filter, atau penerbitan Surat Peringatan/Teguran resmi.
                                            </div>
                                        </div>
                                        <div class="p-2.5 rounded border bg-light d-flex align-items-start gap-2.5">
                                            <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center fw-bold fs-11" style="width: 24px; height: 24px; flex-shrink: 0;">5</div>
                                            <div>
                                                <strong class="text-dark d-block">Penerbitan BAP & Penutupan Tiket (Status Clean 100%):</strong>
                                                Penandatanganan Berita Acara Pemeriksaan (BAP) bersama pemohon dan pihak sumber, verifikasi frekuensi bersih, disposisi pimpinan, dan penutupan tiket online.
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-5">
                                <div class="card border rounded-3 p-3 h-100" style="border: 1px solid rgba(10, 22, 40, 0.08) !important;">
                                    <h6 class="fw-bold text-dark mb-2 fs-13 d-flex align-items-center">
                                        <i class="material-symbols-outlined text-info fs-18 me-1.5">timer</i>
                                        Standar Layanan Waktu Respon (SLA)
                                    </h6>
                                    <div class="d-flex flex-column gap-2 fs-11 mt-2">
                                        <div class="p-2.5 rounded border" style="background: #fef2f2; border-color: #fecaca !important;">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <strong class="text-danger">Dinas Keselamatan (Safety of Life)</strong>
                                                <span class="badge bg-danger text-white fs-10">Maks. 1x24 Jam</span>
                                            </div>
                                            <span class="text-muted fs-10">Meliputi frekuensi penerbangan (Aeronautical), pelayaran (Maritime SAR), dan kebencanaan. Respon darurat segera.</span>
                                        </div>

                                        <div class="p-2.5 rounded border" style="background: #f0fdf4; border-color: #bbf7d0 !important;">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <strong class="text-success">Dinas Non-Keselamatan (Land Mobile / Swasta)</strong>
                                                <span class="badge bg-success text-white fs-10">Maks. 7 Hari Kerja</span>
                                            </div>
                                            <span class="text-muted fs-10">Meliputi frekuensi pertambangan, perkebunan, penyiaran, dan telekomunikasi seluler. Balmon Samarinda merespon rata-rata &lt; 24 jam.</span>
                                        </div>

                                        <div class="p-2.5 rounded border bg-light">
                                            <strong class="text-dark d-block mb-1">Dasar Hukum Penanganan Gangguan:</strong>
                                            <ul class="mb-0 ps-3 text-muted fs-10" style="line-height: 1.5;">
                                                <li>Undang-Undang No. 36 Tahun 1999 tentang Telekomunikasi</li>
                                                <li>PP No. 46 Tahun 2021 tentang Pos, Telekomunikasi dan Penyiaran</li>
                                                <li>Permen Kominfo No. 5 Tahun 2021 tentang Penyelenggaraan Telekomunikasi</li>
                                                <li>SOP Penanganan Gangguan Spektrum Frekuensi Radio Balmon Samarinda</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php elseif ($selectedCode === 'PK.7' && $selectedYear === 2026): ?>
                <!-- ============================================================ -->
                <!-- TABEL & RINCIAN KHUSUS PK.7: PENANGANAN SANKSI DENDA ADMINISTRATIF 2026 -->
                <!-- Berdasarkan 4 Surat Tagihan Denda Administratif (Tagihan Bulan ke-1) -->
                <!-- Balai Monitor Spektrum Frekuensi Radio dan Infrastruktur Digital Kelas I Samarinda -->
                <!-- ============================================================ -->
                
                <!-- Nav Tab Pemisah -->
                <ul class="nav nav-pills mb-3 gap-2" id="pk7Tabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active rounded-pill px-3 py-1.5 fs-12 fw-bold" id="tab-pk7-tagihan-tab" data-bs-toggle="pill" data-bs-target="#tab-pk7-tagihan" type="button" role="tab" aria-selected="true">
                            <i class="material-symbols-outlined fs-16 align-middle me-1">receipt_long</i>
                            1. Rekapitulasi 4 Surat Tagihan Denda (Bulan ke-1) & Progres Bulanan
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link rounded-pill px-3 py-1.5 fs-12 fw-bold" id="tab-pk7-objek-tab" data-bs-toggle="pill" data-bs-target="#tab-pk7-objek" type="button" role="tab" aria-selected="false">
                            <i class="material-symbols-outlined fs-16 align-middle me-1">warning</i>
                            2. Rincian 24 Objek Pelanggaran Spektrum Frekuensi Radio
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link rounded-pill px-3 py-1.5 fs-12 fw-bold" id="tab-pk7-regulasi-tab" data-bs-toggle="pill" data-bs-target="#tab-pk7-regulasi" type="button" role="tab" aria-selected="false">
                            <i class="material-symbols-outlined fs-16 align-middle me-1">gavel</i>
                            3. Alur Penagihan Sanksi, Formula Bobot & Regulasi PNBP
                        </button>
                    </li>
                </ul>

                <div class="tab-content" id="pk7TabContent">
                    <!-- ========================================== -->
                    <!-- TAB 1: 4 SURAT TAGIHAN DENDA & 12 BULAN    -->
                    <!-- ========================================== -->
                    <div class="tab-pane fade show active" id="tab-pk7-tagihan" role="tabpanel" aria-labelledby="tab-pk7-tagihan-tab">
                        <!-- BAGIAN A: 4 SURAT TAGIHAN DENDA ADMINISTRATIF RESMI -->
                        <div class="card border rounded-3 mb-4 overflow-hidden" style="border: 1px solid rgba(10, 22, 40, 0.08) !important; box-shadow: 0 1px 3px rgba(10, 22, 40, 0.03);">
                            <div class="p-3 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2" style="background: #fef2f2;">
                                <div>
                                    <h6 class="fw-bold text-danger mb-1 fs-13 d-flex align-items-center">
                                        <i class="material-symbols-outlined text-danger fs-18 me-1.5">fact_check</i>
                                        Daftar 4 Surat Tagihan Denda Administratif (Tagihan Bulan Ke-1) Resmi Balmon Samarinda TA 2026
                                    </h6>
                                    <span class="fs-11 text-muted">
                                        Total Ketetapan: <strong>Rp 201.258.400</strong> untuk 24 Objek Pelanggaran SFR • Seluruhnya berstatus Tagihan Bulan ke-1 dengan Kode Billing SIMPONI aktif.
                                    </span>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge bg-danger text-white fs-11 px-2.5 py-1 rounded-pill">
                                        <i class="fa fa-file-invoice-dollar me-1"></i>Total: Rp 201.258.400
                                    </span>
                                    <span class="badge bg-success text-white fs-11 px-2.5 py-1 rounded-pill">
                                        <i class="fa fa-check me-1"></i>4 Surat Tagihan Terbit
                                    </span>
                                </div>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-hover table-sm align-middle fs-12 mb-0">
                                    <thead style="background: #f8fafc; font-size: 11px;">
                                        <tr class="text-dark">
                                            <th class="text-center" style="width: 40px;">No</th>
                                            <th style="min-width: 190px;">Badan Hukum / Wajib Bayar</th>
                                            <th style="min-width: 200px;">Nomor Surat Tagihan & Tanggal</th>
                                            <th style="min-width: 170px;">Dasar Teguran & BAP</th>
                                            <th style="min-width: 160px;">Kode Billing SIMPONI</th>
                                            <th class="text-center" style="width: 90px;">Objek</th>
                                            <th class="text-end" style="width: 140px;">Nilai Denda Pokok</th>
                                            <th style="width: 130px;">Jatuh Tempo</th>
                                            <th class="text-center" style="width: 90px;">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($pk7OfficialInvoices as $idx => $inv): ?>
                                            <tr>
                                                <td class="text-center fw-bold text-muted"><?= $inv['no'] ?></td>
                                                <td>
                                                    <div class="fw-bold text-dark fs-12 d-flex align-items-center gap-1">
                                                        <i class="material-symbols-outlined fs-15 text-danger">apartment</i>
                                                        <?= htmlspecialchars($inv['badan_hukum']) ?>
                                                    </div>
                                                    <div class="fs-10 text-muted mt-0.5">
                                                        <?php if ($inv['client_id'] !== '-'): ?>
                                                            <span>Client ID: <strong class="text-dark"><?= htmlspecialchars($inv['client_id']) ?></strong> • </span>
                                                        <?php endif; ?>
                                                        <span>NIB: <?= htmlspecialchars($inv['nik_nib']) ?></span>
                                                    </div>
                                                    <div class="fs-10 text-muted text-truncate" style="max-width: 250px;" title="<?= htmlspecialchars($inv['alamat']) ?>">
                                                        <i class="fa fa-location-dot me-0.5 text-muted"></i><?= htmlspecialchars($inv['alamat']) ?>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="d-block fw-bold text-dark fs-11 font-monospace">
                                                        <?= htmlspecialchars($inv['tagihan_number']) ?>
                                                    </span>
                                                    <div class="fs-10 text-muted mt-0.5">
                                                        <i class="fa fa-calendar-days me-1"></i>Tanggal: <strong><?= htmlspecialchars($inv['tagihan_date']) ?></strong>
                                                    </div>
                                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 fs-10 px-1.5 py-0.5 rounded mt-0.5">
                                                        <?= htmlspecialchars($inv['status']) ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="fs-11 text-dark fw-semibold" title="<?= htmlspecialchars($inv['teguran_number']) ?>">
                                                        Teguran: <?= htmlspecialchars($inv['teguran_number']) ?>
                                                    </div>
                                                    <div class="fs-10 text-muted">Tgl: <?= htmlspecialchars($inv['teguran_date']) ?></div>
                                                    <div class="fs-10 text-muted mt-0.5" title="<?= htmlspecialchars($inv['ba_number']) ?>">
                                                        BA: <?= htmlspecialchars($inv['ba_number']) ?>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="d-flex align-items-center gap-1">
                                                        <span class="fw-bold text-primary font-monospace fs-12"><?= htmlspecialchars($inv['kode_billing']) ?></span>
                                                        <button type="button" class="btn btn-xs btn-outline-secondary p-0.5 px-1 rounded" title="Salin Kode Billing" onclick="copyBillingCode('<?= $inv['kode_billing'] ?>')">
                                                            <i class="fa fa-copy fs-10"></i>
                                                        </button>
                                                    </div>
                                                    <div class="fs-10 text-muted mt-0.5">
                                                        <?php if ($inv['no_invoice'] !== '-'): ?>
                                                            Invoice: <strong><?= htmlspecialchars($inv['no_invoice']) ?></strong>
                                                        <?php else: ?>
                                                            Aplikasi: <strong><?= htmlspecialchars($inv['no_aplikasi']) ?></strong>
                                                        <?php endif; ?>
                                                    </div>
                                                    <span class="badge bg-light text-muted border fs-9 px-1">MPN G3 / SIMPONI</span>
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge bg-warning bg-opacity-10 text-dark border border-warning border-opacity-25 fs-11 fw-bold px-2 py-1 rounded-pill">
                                                        <?= $inv['jumlah_objek'] ?> Objek
                                                    </span>
                                                    <div class="fs-9 text-muted mt-0.5"><?= htmlspecialchars($inv['wilayah_cakupan']) ?></div>
                                                </td>
                                                <td class="text-end">
                                                    <div class="fw-bold text-danger fs-12 font-monospace">
                                                        Rp <?= number_format($inv['denda_pokok'], 0, ',', '.') ?>
                                                    </div>
                                                    <div class="fs-10 text-muted">Denda Keterlambatan: Rp 0</div>
                                                </td>
                                                <td>
                                                    <span class="badge bg-danger text-white fs-10 px-2 py-0.5 rounded-pill">
                                                        <?= htmlspecialchars($inv['jatuh_tempo']) ?>
                                                    </span>
                                                    <div class="fs-10 text-muted mt-0.5">Tenggat 30 Hari</div>
                                                </td>
                                                <td class="text-center">
                                                    <button type="button" class="btn btn-xs btn-outline-primary rounded-pill px-2 py-1" onclick="showInvoiceDetail(<?= $idx ?>)">
                                                        <i class="fa fa-eye me-0.5"></i> Detail
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                    <tfoot style="background: #f8fafc; border-top: 2px solid #e2e8f0;">
                                        <tr class="align-middle fw-bold">
                                            <td colspan="5" class="text-end text-dark pe-3">
                                                TOTAL KETETAPAN SANKSI DENDA ADMINISTRATIF TA 2026:
                                            </td>
                                            <td class="text-center text-dark">24 Objek</td>
                                            <td class="text-end text-danger fs-13 font-monospace">Rp 201.258.400</td>
                                            <td colspan="2" class="text-success fs-11">
                                                <span class="badge bg-success text-white rounded-pill px-2 py-0.5">100% Ditagihkan</span>
                                                Realisasi PK: 95.0%
                                            </td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>

                        <!-- BAGIAN B: TABEL 12 BULAN PELAKSANAAN RESMI SESUAI PK -->
                        <div class="card border rounded-3 overflow-hidden" style="border: 1px solid rgba(10, 22, 40, 0.08) !important; box-shadow: 0 1px 3px rgba(10, 22, 40, 0.03);">
                            <div class="p-3 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2" style="background: #f8fafc;">
                                <div>
                                    <h6 class="fw-bold text-dark mb-1 fs-13 d-flex align-items-center">
                                        <i class="material-symbols-outlined text-primary fs-18 me-1.5">calendar_month</i>
                                        Progres Bulanan Pelaksanaan Pengelolaan Sanksi Denda Administratif (Januari - Desember 2026)
                                    </h6>
                                    <span class="fs-11 text-muted">
                                        Tracking target bulanan, realisasi penerbitan surat tagihan denda, akumulasi nilai ketetapan PNBP, serta persentase capaian PK.
                                    </span>
                                </div>
                                <span class="badge bg-success text-white fs-11 px-2.5 py-1 rounded-pill">
                                    Target PK: 85.0% • Realisasi: 95.0%
                                </span>
                            </div>

                            <div class="table-responsive">
                                <table class="pk-table-clean">
                                    <thead>
                                        <tr>
                                            <th class="text-center" style="width: 45px;">No</th>
                                            <th style="width: 110px;">Bulan</th>
                                            <th>Pelaksanaan & Rincian Penanganan Sanksi Denda</th>
                                            <th class="text-center" style="width: 100px;">Target</th>
                                            <th class="text-center" style="width: 110px;">Realisasi</th>
                                            <th class="text-end" style="width: 140px;">Ketetapan Denda (Rp)</th>
                                            <th class="text-center" style="width: 85px;">Capaian (%)</th>
                                            <th class="text-center" style="width: 95px;">Status</th>
                                            <th style="min-width: 210px;">Dokumen Tagihan / Laporan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($pk7OfficialTable as $mNum => $r): 
                                            $isRowActive = ($selectedMonth === $mNum);
                                        ?>
                                            <tr data-table-month="<?= $mNum ?>" class="<?= $isRowActive ? 'row-active' : '' ?>">
                                                <td class="text-center fw-bold text-muted"><?= $mNum ?></td>
                                                <td class="fw-bold">
                                                    <a href="pk_view.php?code=PK.7&year=<?= $selectedYear ?>&month=<?= $mNum ?>" onclick="selectMonthRealtime(<?= $mNum ?>); return false;" class="text-decoration-none <?= $isRowActive ? 'text-primary' : 'text-dark' ?>">
                                                        <?= htmlspecialchars($r['month_name']) ?>
                                                        <span class="row-active-dot badge bg-primary rounded-circle p-1 ms-1" style="width: 5px; height: 5px; display: <?= $isRowActive ? 'inline-block' : 'none' ?>;"></span>
                                                    </a>
                                                </td>
                                                <td>
                                                    <div class="fw-semibold text-dark fs-12"><?= htmlspecialchars($r['kegiatan']) ?></div>
                                                    <small class="text-muted fs-11"><?= htmlspecialchars($r['ket']) ?></small>
                                                </td>
                                                <td class="text-center text-muted fw-semibold fs-11"><?= htmlspecialchars($r['target_val']) ?></td>
                                                <td class="text-center fw-bold text-success fs-11"><?= htmlspecialchars($r['realization_val']) ?></td>
                                                <td class="text-end fw-bold font-monospace <?= $r['nilai_denda'] > 0 ? 'text-danger' : 'text-muted' ?> fs-11">
                                                    <?= $r['nilai_denda'] > 0 ? 'Rp ' . number_format($r['nilai_denda'], 0, ',', '.') : '-' ?>
                                                </td>
                                                <td class="text-center fw-bold <?= ($r['cum_pct'] >= 85) ? 'text-success' : (($r['cum_pct'] > 0) ? 'text-primary' : 'text-muted') ?> fs-12">
                                                    <?= number_format($r['cum_pct'], 1) ?>%
                                                </td>
                                                <td class="text-center">
                                                    <?php if ($r['status'] === 'achieved'): ?>
                                                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 fs-10 px-2 py-0.5 rounded-pill">
                                                            <i class="fa fa-check me-0.5"></i>Selesai
                                                        </span>
                                                    <?php elseif ($r['status'] === 'in_progress'): ?>
                                                        <span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 fs-10 px-2 py-0.5 rounded-pill">
                                                            <i class="fa fa-clock me-0.5"></i>Proses
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 fs-10 px-2 py-0.5 rounded-pill">
                                                            Rencana
                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <span class="d-block text-dark fw-bold fs-11 text-truncate" style="max-width: 220px;" title="<?= htmlspecialchars($r['doc_number']) ?>">
                                                        <?= htmlspecialchars($r['doc_number']) ?>
                                                    </span>
                                                    <small class="text-muted fs-10"><?= htmlspecialchars($r['doc_date']) ?></small>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                    <tfoot style="background: #f8fafc; border-top: 2px solid #cbd5e1;">
                                        <tr class="align-middle fw-bold">
                                            <td colspan="5" class="text-end text-dark pe-3">TOTAL REKAPITULASI KINERJA PENANGANAN SANKSI TA 2026:</td>
                                            <td class="text-end text-danger fs-12 font-monospace">Rp 201.258.400</td>
                                            <td class="text-center text-success fs-13">95.0%</td>
                                            <td colspan="2" class="text-success fs-11">
                                                <span class="badge bg-success text-white rounded-pill px-2 py-0.5">TERCAPAI 95.0%</span>
                                                Melampaui Target PK 85.0%
                                            </td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- ========================================== -->
                    <!-- TAB 2: RINCIAN 24 OBJEK PELANGGARAN SFR    -->
                    <!-- ========================================== -->
                    <div class="tab-pane fade" id="tab-pk7-objek" role="tabpanel" aria-labelledby="tab-pk7-objek-tab">
                        <div class="p-3 mb-3 rounded-3" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <div>
                                    <h6 class="fw-bold text-dark mb-1 fs-13 d-flex align-items-center">
                                        <i class="material-symbols-outlined text-warning fs-18 me-1">format_list_bulleted</i>
                                        Rincian Komprehensif 24 Objek Pelanggaran Spektrum Frekuensi Radio
                                    </h6>
                                    <span class="fs-11 text-muted">
                                        Berdasarkan Lampiran Proses Pelanggaran pada 4 Surat Tagihan Denda Administratif Balmon Samarinda TA 2026.
                                    </span>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge bg-warning bg-opacity-10 text-dark border border-warning fs-11 px-2.5 py-1 rounded-pill">
                                        Tarif per Poin: Rp 100.000 • Max Poin: 7.000
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover table-sm align-middle fs-11 mb-0 border">
                                <thead style="background: #f1f5f9; font-size: 11px;">
                                    <tr class="text-dark">
                                        <th class="text-center" style="width: 35px;">No</th>
                                        <th style="min-width: 140px;">Wajib Bayar</th>
                                        <th style="min-width: 120px;">Kabupaten / Kota</th>
                                        <th style="min-width: 140px;">Layanan & Subservice</th>
                                        <th style="min-width: 150px;">Perangkat & Frekuensi</th>
                                        <th class="text-center" style="width: 50px;">Zona</th>
                                        <th style="width: 110px;">Mulai Operasi</th>
                                        <th class="text-center" style="width: 60px;">Bobot</th>
                                        <th class="text-center" style="width: 65px;">Indeks</th>
                                        <th class="text-end" style="width: 115px;">Denda Pokok (Rp)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $itemCounter = 1;
                                    foreach ($pk7OfficialInvoices as $inv): 
                                        foreach ($inv['items'] as $it):
                                    ?>
                                        <tr>
                                            <td class="text-center fw-bold text-muted"><?= $itemCounter++ ?></td>
                                            <td class="fw-bold text-dark">
                                                <?= htmlspecialchars($inv['badan_hukum']) ?>
                                                <div class="fs-9 text-muted font-monospace">Surat: <?= explode('/', $inv['tagihan_number'])[0] ?></div>
                                            </td>
                                            <td>
                                                <span class="badge bg-light text-dark border fs-10"><?= htmlspecialchars($it['wilayah']) ?></span>
                                            </td>
                                            <td>
                                                <div class="fw-semibold text-dark"><?= htmlspecialchars($it['sub']) ?></div>
                                                <small class="text-muted fs-9"><?= htmlspecialchars($it['layanan']) ?></small>
                                            </td>
                                            <td>
                                                <?php if (isset($it['perangkat']) && $it['perangkat'] !== '-'): ?>
                                                    <div class="fw-bold text-primary"><?= htmlspecialchars($it['perangkat']) ?></div>
                                                <?php endif; ?>
                                                <?php if (isset($it['frekuensi']) && $it['frekuensi'] !== '-'): ?>
                                                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 fs-9">
                                                        <?= htmlspecialchars($it['frekuensi']) ?>
                                                    </span>
                                                <?php endif; ?>
                                                <span class="badge bg-secondary bg-opacity-10 text-secondary fs-9">
                                                    <?= $it['unit'] ?> Unit
                                                </span>
                                            </td>
                                            <td class="text-center fw-bold"><?= $it['zona'] ?></td>
                                            <td class="text-muted"><?= htmlspecialchars($it['tgl_operasi']) ?></td>
                                            <td class="text-center fw-bold <?= $it['bobot'] === '100%' ? 'text-danger' : 'text-primary' ?>">
                                                <?= htmlspecialchars($it['bobot']) ?>
                                            </td>
                                            <td class="text-center font-monospace"><?= htmlspecialchars($it['indeks']) ?></td>
                                            <td class="text-end fw-bold text-danger font-monospace">
                                                Rp <?= number_format($it['denda'], 0, ',', '.') ?>
                                            </td>
                                        </tr>
                                    <?php 
                                        endforeach;
                                    endforeach; 
                                    ?>
                                </tbody>
                                <tfoot style="background: #f8fafc; border-top: 2px solid #e2e8f0;">
                                    <tr class="align-middle fw-bold">
                                        <td colspan="7" class="text-end text-dark pe-3">TOTAL 24 OBJEK PELANGGARAN SFR:</td>
                                        <td colspan="2" class="text-center text-muted">Tarif: Rp 100.000 / Poin</td>
                                        <td class="text-end text-danger fs-12 font-monospace">Rp 201.258.400</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>

                    <!-- ========================================== -->
                    <!-- TAB 3: PROSEDUR, FORMULA & REGULASI        -->
                    <!-- ========================================== -->
                    <div class="tab-pane fade" id="tab-pk7-regulasi" role="tabpanel" aria-labelledby="tab-pk7-regulasi-tab">
                        <div class="row g-3">
                            <!-- Kolom Kiri: Alur Prosedur & Formula Bobot -->
                            <div class="col-lg-7">
                                <div class="card border rounded-3 p-3 h-100" style="background: #ffffff; border: 1px solid rgba(10, 22, 40, 0.08); box-shadow: 0 1px 3px rgba(10, 22, 40, 0.03);">
                                    <h6 class="fw-bold text-dark mb-2 fs-13 d-flex align-items-center">
                                        <i class="material-symbols-outlined text-primary fs-18 me-1.5">schema</i>
                                        Tahapan Prosedur Penanganan Sanksi Denda Administratif
                                    </h6>
                                    <p class="fs-11 text-muted mb-3">
                                        Mengacu pada Peraturan Direktur Jenderal SDPPI Nomor 3 Tahun 2024 tentang Tata Cara Pengawasan, Pembinaan, dan Pengenaan Sanksi terhadap Pelanggaran Penggunaan Spektrum Frekuensi Radio.
                                    </p>

                                    <!-- Step 1 to 5 -->
                                    <div class="d-flex flex-column gap-2 mb-3">
                                        <div class="p-2.5 rounded border bg-light d-flex align-items-start gap-2.5">
                                            <span class="badge bg-primary text-white rounded-pill px-2 py-1 fs-11">Tahap 1</span>
                                            <div>
                                                <strong class="text-dark fs-12 d-block">Pemeriksaan Lapangan, Klarifikasi & Surat Teguran</strong>
                                                <span class="fs-11 text-muted">Ditemukan penggunaan SFR tanpa izin (ISR) -> Penyusunan BAP Klarifikasi / Penghentian -> Penerbitan Surat Teguran Tertulis (Tenggat 7 Hari Kerja).</span>
                                            </div>
                                        </div>

                                        <div class="p-2.5 rounded border bg-light d-flex align-items-start gap-2.5">
                                            <span class="badge bg-danger text-white rounded-pill px-2 py-1 fs-11">Tahap 2</span>
                                            <div>
                                                <strong class="text-dark fs-12 d-block">Penerbitan Surat Tagihan Denda Bulan Ke-1 (Bobot: 1.0)</strong>
                                                <span class="fs-11 text-muted">Diterbitkan Surat Tagihan Denda I disertai Kode Billing SIMPONI dengan tenggat pembayaran 30 hari kalender. Realisasi PK dihitung bobot 1.0.</span>
                                            </div>
                                        </div>

                                        <div class="p-2.5 rounded border bg-light d-flex align-items-start gap-2.5">
                                            <span class="badge bg-warning text-dark rounded-pill px-2 py-1 fs-11">Tahap 3</span>
                                            <div>
                                                <strong class="text-dark fs-12 d-block">Surat Tagihan Bulan Ke-2 (+ Bunga 2%/Bulan, Bobot: 0.9)</strong>
                                                <span class="fs-11 text-muted">Jika belum lunas s.d. jatuh tempo Tagihan I, diterbitkan Tagihan Bulan ke-2 dengan tambahan denda keterlambatan 2% per bulan dari denda pokok.</span>
                                            </div>
                                        </div>

                                        <div class="p-2.5 rounded border bg-light d-flex align-items-start gap-2.5">
                                            <span class="badge bg-secondary text-white rounded-pill px-2 py-1 fs-11">Tahap 4</span>
                                            <div>
                                                <strong class="text-dark fs-12 d-block">Surat Tagihan Bulan Ke-3 (+ Denda Bunga Kumulatif, Bobot: 0.8)</strong>
                                                <span class="fs-11 text-muted">Peringatan tagihan terakhir sebelum dilakukan optimalisasi penagihan aktif atau penyerahan berkas piutang negara.</span>
                                            </div>
                                        </div>

                                        <div class="p-2.5 rounded border bg-light d-flex align-items-start gap-2.5">
                                            <span class="badge bg-dark text-white rounded-pill px-2 py-1 fs-11">Tahap 5</span>
                                            <div>
                                                <strong class="text-dark fs-12 d-block">Optimalisasi Penagihan & Pelimpahan ke KPKNL / PUPN (Bobot: 0.7 - 0.6)</strong>
                                                <span class="fs-11 text-muted">Optimalisasi penagihan langsung (Bobot 0.7) atau pelimpahan pengurusan piutang macet ke Panitia Urusan Piutang Negara (PUPN) / KPKNL Kemenkeu (Bobot 0.6).</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Kolom Kanan: Dasar Hukum & Kode Rekening PNBP -->
                            <div class="col-lg-5">
                                <div class="card border rounded-3 p-3 h-100" style="background: #ffffff; border: 1px solid rgba(10, 22, 40, 0.08); box-shadow: 0 1px 3px rgba(10, 22, 40, 0.03);">
                                    <h6 class="fw-bold text-dark mb-2 fs-13 d-flex align-items-center">
                                        <i class="material-symbols-outlined text-success fs-18 me-1.5">policy</i>
                                        Landasan Hukum Pengenaan Sanksi PNBP
                                    </h6>
                                    
                                    <div class="p-2.5 rounded border bg-light mb-2 fs-11 text-muted">
                                        <strong class="text-dark d-block mb-1"><i class="fa fa-book me-1 text-primary"></i>Dasar Regulasi Resmi:</strong>
                                        <ul class="mb-0 ps-3">
                                            <li>UU No. 36/1999 jo UU No. 6/2023 (Cipta Kerja)</li>
                                            <li>PP No. 5/2021 tentang Perizinan Berusaha Berbasis Risiko</li>
                                            <li>PP No. 46/2021 tentang Pos, Telekomunikasi, dan Penyiaran</li>
                                            <li>PP No. 43/2023 tentang Jenis dan Tarif Atas Jenis PNBP Kominfo</li>
                                            <li>PP No. 28/2025 tentang Perizinan Berusaha Berbasis Risiko</li>
                                            <li>PP No. 44/2025 tentang Penetapan Tarif & Pengelolaan PNBP</li>
                                            <li>Permen Kominfo No. 7/2021 & No. 9/2023</li>
                                            <li>Perdirjen SDPPI No. 3/2024 tentang Tata Cara Pengawasan & Sanksi</li>
                                        </ul>
                                    </div>

                                    <div class="p-2.5 rounded border mb-2" style="background: #f0fdf4; border-color: #bbf7d0 !important;">
                                        <div class="fw-bold text-success fs-12 mb-1">
                                            <i class="fa fa-calculator me-1"></i>Komponen Formula Denda Administratif
                                        </div>
                                        <div class="fs-11 text-muted">
                                            <div class="font-monospace fw-bold text-dark mb-1">Denda Pokok = Indeks Tagihan × Bobot × (Max Poin × Tarif per Poin)</div>
                                            Di mana:
                                            <br>• Max Poin = <strong>7.000 Poin</strong>
                                            <br>• Tarif per Poin = <strong>Rp 100.000</strong>
                                            <br>• Nilai Maksimal Dasar = <strong>Rp 700.000.000</strong>
                                            <br>• Indeks Tagihan disesuaikan band frekuensi, daya, dan zona geografis
                                        </div>
                                    </div>

                                    <div class="p-2.5 rounded border" style="background: #eff6ff; border-color: #bfdbfe !important;">
                                        <div class="fw-bold text-primary fs-12 mb-1">
                                            <i class="fa fa-building-columns me-1"></i>Penyetoran Kas Negara (MPN G3)
                                        </div>
                                        <div class="fs-11 text-muted">
                                            Pembayaran wajib dilakukan melalui Bank Persepsi, Kantor Pos, ATM, Internet Banking, atau E-Commerce resmi menggunakan <strong>15 Digit Nomor Kode Billing SIMPONI</strong> sebelum tanggal jatuh tempo.
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php elseif ($selectedCode === 'PK.8' && $selectedYear === 2026): ?>
                <!-- ============================================================ -->
                <!-- TABEL KHUSUS PK.8: REKAPITULASI PENGUKURAN QOS SELULER 2026 -->
                <!-- Berdasarkan 4 Laporan Resmi Pengukuran Kualitas Layanan Digital -->
                <!-- ============================================================ -->
                
                <!-- Nav Tab Pemisah -->
                <ul class="nav nav-pills mb-3 gap-2" id="pk8Tabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active rounded-pill px-3 py-1.5 fs-12 fw-bold" id="tab-pk8-rekap-tab" data-bs-toggle="pill" data-bs-target="#tab-pk8-rekap" type="button" role="tab" aria-selected="true">
                            <i class="material-symbols-outlined fs-16 align-middle me-1">calendar_month</i>
                            1. Rekapitulasi Pengukuran QoS (8 Laporan Resmi & Progres Bulanan)
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link rounded-pill px-3 py-1.5 fs-12 fw-bold" id="tab-pk8-operator-tab" data-bs-toggle="pill" data-bs-target="#tab-pk8-operator" type="button" role="tab" aria-selected="false">
                            <i class="material-symbols-outlined fs-16 align-middle me-1">signal_cellular_alt</i>
                            2. Hasil Uji Kinerja Layanan 3 Operator (8 Sesi Pengujian Lapangan)
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link rounded-pill px-3 py-1.5 fs-12 fw-bold" id="tab-pk8-poi-tab" data-bs-toggle="pill" data-bs-target="#tab-pk8-poi" type="button" role="tab" aria-selected="false">
                            <i class="material-symbols-outlined fs-16 align-middle me-1">pin_drop</i>
                            3. Sebaran 35 Titik Uji Static Test (Point of Interest / POI)
                        </button>
                    </li>
                </ul>

                <div class="tab-content" id="pk8TabContent">
                    <!-- ========================================== -->
                    <!-- TAB 1: REKAPITULASI RESMI & PROGRES BULANAN -->
                    <!-- ========================================== -->
                    <div class="tab-pane fade show active" id="tab-pk8-rekap" role="tabpanel" aria-labelledby="tab-pk8-rekap-tab">
                        <!-- BAGIAN A: REKAPITULASI 8 BERKAS DOKUMEN LAPORAN RESMI QOS -->
                        <div class="card border rounded-3 mb-4 overflow-hidden" style="border: 1px solid rgba(10, 22, 40, 0.08) !important; box-shadow: 0 1px 3px rgba(10, 22, 40, 0.03);">
                            <div class="p-3 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2" style="background: #f0fdf4;">
                                <div>
                                    <h6 class="fw-bold text-success mb-1 fs-13 d-flex align-items-center">
                                        <i class="material-symbols-outlined text-success fs-18 me-1.5">verified</i>
                                        Rekapitulasi 8 Laporan Resmi Pengukuran Kualitas Layanan (QoS) Balai Monitor Kelas I Samarinda TA 2026
                                    </h6>
                                    <span class="fs-11 text-muted">
                                        Kompilasi seluruh berkas Nota Dinas, Surat Perintah Tugas (SPT), dan hasil uji lapangan Drive Test & Static Test di 8 Kabupaten/Kota wilayah kerja.
                                    </span>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge bg-success text-white fs-11 px-2.5 py-1 rounded-pill">
                                        <i class="fa fa-check me-1"></i>8 Laporan Terverifikasi (100% Target)
                                    </span>
                                </div>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-hover table-sm align-middle fs-12 mb-0">
                                    <thead style="background: #f8fafc; font-size: 11px;">
                                        <tr class="text-dark">
                                            <th class="text-center" style="width: 40px;">No</th>
                                            <th style="width: 170px;">Bulan & Wilayah Kerja</th>
                                            <th style="width: 210px;">Dasar Surat Tugas (SPT)</th>
                                            <th style="width: 220px;">Nota Dinas Laporan Resmi</th>
                                            <th>Tim Petugas Penguji</th>
                                            <th>Lingkup Pengujian</th>
                                            <th style="width: 180px;">Throughput Kecepatan</th>
                                            <th class="text-center" style="width: 80px;">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($pk8OfficialReportsList as $rep): ?>
                                            <tr>
                                                <td class="text-center fw-bold text-muted"><?= $rep['no'] ?></td>
                                                <td>
                                                    <div class="fw-bold text-dark"><?= htmlspecialchars($rep['wilayah']) ?></div>
                                                    <small class="badge bg-light text-primary border px-1.5 py-0.5 mt-0.5"><?= htmlspecialchars($rep['bulan']) ?></small>
                                                </td>
                                                <td class="fs-11">
                                                    <div class="fw-bold text-dark font-monospace"><?= htmlspecialchars($rep['spt_number']) ?></div>
                                                    <div class="text-muted mt-0.5">
                                                        <i class="material-symbols-outlined fs-12 align-middle">calendar_today</i> Tgl: <?= htmlspecialchars($rep['spt_date']) ?>
                                                    </div>
                                                    <div class="text-muted">
                                                        <i class="material-symbols-outlined fs-12 align-middle">event</i> Uji: <?= htmlspecialchars($rep['pelaksanaan']) ?>
                                                    </div>
                                                </td>
                                                <td class="fs-11">
                                                    <div class="fw-bold text-dark font-monospace"><?= htmlspecialchars($rep['nd_number']) ?></div>
                                                    <div class="text-muted mt-0.5">
                                                        <i class="material-symbols-outlined fs-12 align-middle">schedule</i> Tanggal ND: <?= htmlspecialchars($rep['nd_date']) ?>
                                                    </div>
                                                    <div class="mt-1">
                                                        <a href="monitoring_kualitas_layanan.php" class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 text-decoration-none px-2 py-0.5">
                                                            <i class="fa fa-file-lines me-1"></i><?= htmlspecialchars($rep['report_code']) ?>
                                                        </a>
                                                    </div>
                                                </td>
                                                <td class="fs-11 text-muted">
                                                    <i class="material-symbols-outlined fs-13 align-middle text-secondary me-0.5">group</i>
                                                    <?= htmlspecialchars($rep['petugas']) ?>
                                                </td>
                                                <td class="fs-11 text-muted">
                                                    <?= htmlspecialchars($rep['lingkup']) ?>
                                                </td>
                                                <td class="fs-11">
                                                    <span class="badge bg-info bg-opacity-10 text-dark border px-2 py-1 d-block text-start" style="line-height: 1.4;">
                                                        <?= htmlspecialchars($rep['summary_speed']) ?>
                                                    </span>
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 fs-10 px-2 py-0.5 rounded-pill">
                                                        <i class="fa fa-check me-1"></i><?= htmlspecialchars($rep['status']) ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- BAGIAN B: TABEL PROGRES CAPAIAN KINERJA BULANAN (12 BULAN) -->
                        <div class="p-3 mb-3 rounded-3" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <div>
                                    <h6 class="fw-bold text-dark mb-0 fs-13 d-flex align-items-center">
                                        <i class="material-symbols-outlined text-primary fs-18 me-1">calendar_view_month</i>
                                        Tabel Progres Capaian Kinerja Bulanan PK.8 TA 2026 (Januari s.d. Desember)
                                    </h6>
                                    <span class="fs-11 text-muted">
                                        Penetapan realisasi kumulatif terhadap target Perjanjian Kinerja (Target: 8 Kab/Kota = 100% Wilayah Kerja).
                                    </span>
                                </div>
                                <span class="badge bg-primary text-white fs-11 px-2.5 py-1 rounded-pill">
                                    Target PK.8: 8 Kab/Kota (100%)
                                </span>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="pk-table-clean">
                                <thead>
                                    <tr>
                                        <th class="text-center align-middle" style="width: 45px; border-right: 1px solid #bae6fd;">No</th>
                                        <th class="align-middle" style="width: 105px; border-right: 1px solid #bae6fd;">Bulan</th>
                                        <th class="align-middle" style="width: 170px; border-right: 1px solid #bae6fd;">Wilayah Sasaran</th>
                                        <th class="align-middle">Rincian Pelaksanaan Pengukuran QoS</th>
                                        <th class="text-center align-middle" style="width: 95px; border-right: 1px solid #bae6fd;">Target</th>
                                        <th class="text-center align-middle" style="width: 95px; border-right: 1px solid #bae6fd;">Realisasi</th>
                                        <th class="text-center align-middle" style="width: 90px; border-right: 1px solid #bae6fd;">Capaian (%)</th>
                                        <th class="align-middle" style="min-width: 200px; border-right: 1px solid #bae6fd;">Dasar SPT & Nota Dinas</th>
                                        <th class="text-center align-middle" style="width: 85px;">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $runningQos = 0;
                                    foreach ($pk8OfficialTable as $mNum => $row): 
                                        $isRowActive = ($selectedMonth === $mNum);
                                        $isAchieved = ($row['status'] === 'achieved');
                                    ?>
                                        <tr class="<?= $isRowActive ? 'table-primary bg-primary bg-opacity-10 fw-semibold' : '' ?>">
                                            <td class="text-center fw-bold text-muted"><?= $mNum ?></td>
                                            <td>
                                                <a href="pk_view.php?code=PK.8&year=<?= $selectedYear ?>&month=<?= $mNum ?>" onclick="selectMonthRealtime(<?= $mNum ?>); return false;" class="text-decoration-none <?= $isRowActive ? 'text-primary fw-bold' : 'text-dark' ?>">
                                                    <?= $row['month_name'] ?>
                                                </a>
                                            </td>
                                            <td class="fw-bold text-dark">
                                                <i class="material-symbols-outlined fs-15 text-info align-middle me-1">location_on</i>
                                                <?= htmlspecialchars($row['wilayah']) ?>
                                            </td>
                                            <td class="fs-12 text-muted">
                                                <?= htmlspecialchars($row['kegiatan']) ?>
                                            </td>
                                            <td class="text-center text-muted fw-semibold fs-11">
                                                <?= htmlspecialchars($row['target_val']) ?>
                                            </td>
                                            <td class="text-center fw-bold <?= $isAchieved ? 'text-success' : 'text-secondary' ?> fs-12">
                                                <?= htmlspecialchars($row['realization_val']) ?>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge <?= $row['cum_pct'] >= 100 ? 'bg-success' : 'bg-primary' ?> text-white fs-11 px-2 py-0.5 rounded-pill">
                                                    <?= number_format($row['cum_pct'], 1) ?>%
                                                </span>
                                            </td>
                                            <td class="fs-11">
                                                <div class="fw-bold text-dark">
                                                    <?= htmlspecialchars($row['nd_number']) ?>
                                                </div>
                                                <div class="text-muted d-flex align-items-center gap-1 mt-0.5">
                                                    <i class="material-symbols-outlined fs-13">assignment</i>
                                                    <span>SPT: <?= htmlspecialchars($row['spt']) ?></span>
                                                    <span>• <?= htmlspecialchars($row['nd_date']) ?></span>
                                                </div>
                                            </td>
                                            <td class="text-center">
                                                <?php if ($isAchieved): ?>
                                                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 fs-10 px-2 py-0.5 rounded-pill">
                                                        <i class="fa fa-check me-1"></i>Selesai
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 fs-10 px-2 py-0.5 rounded-pill">
                                                        Rencana
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot class="border-top-2" style="background: #f8fafc;">
                                    <tr class="align-middle fw-bold">
                                        <td colspan="4" class="text-end text-dark pe-3">
                                            TOTAL CAPAIAN KINERJA PK.8 (TA 2026):
                                        </td>
                                        <td class="text-center text-dark">8 Kab/Kota</td>
                                        <td class="text-center text-success">9 Terukur</td>
                                        <td class="text-center text-success fs-13">112.5%</td>
                                        <td colspan="2" class="text-muted fs-11">
                                            <span class="badge bg-success text-white rounded-pill px-2 py-0.5">TERCAPAI 112.5%</span>
                                            Melampaui Target Tahunan (9 dari 8 Kab/Kota Wilayah Kerja)
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                        <!-- ======================================================== -->
                        <!-- REKAPITULASI BERKAS DOKUMEN LAPORAN & SURAT TUGAS (SPT)  -->
                        <!-- ======================================================== -->
                        <div class="mt-4 pt-2">
                            <div class="p-3 mb-3 rounded-3" style="background: #f0fdf4; border: 1px solid #bbf7d0;">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                    <div>
                                        <h6 class="fw-bold text-success mb-1 fs-13 d-flex align-items-center">
                                            <i class="material-symbols-outlined text-success fs-18 me-1.5">verified</i>
                                            Rekapitulasi Berkas Dokumen Laporan Pengukuran Resmi & Surat Perintah Tugas (SPT)
                                        </h6>
                                        <span class="fs-11 text-muted">
                                            Sinkronisasi komprehensif 9 agenda pengukuran lapangan sesuai Nota Dinas, Laporan Pengukuran QoS, dan Master Surat Tugas Balai Monitor Kelas I Samarinda TA 2026.
                                        </span>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="badge bg-success text-white fs-11 px-2.5 py-1 rounded-pill">
                                            <i class="fa fa-file-circle-check me-1"></i>9 Sesi Pengujian Tervalidasi
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div class="table-responsive">
                                <table class="pk-table-clean">
                                    <thead>
                                        <tr>
                                            <th class="text-center align-middle" style="width: 40px; border-right: 1px solid #bae6fd;">No</th>
                                            <th class="align-middle" style="width: 115px; border-right: 1px solid #bae6fd;">Bulan & Jadwal</th>
                                            <th class="align-middle" style="width: 180px; border-right: 1px solid #bae6fd;">Wilayah Pengukuran</th>
                                            <th class="align-middle" style="min-width: 190px; border-right: 1px solid #bae6fd;">Surat Perintah Tugas (SPT)</th>
                                            <th class="align-middle" style="min-width: 190px; border-right: 1px solid #bae6fd;">Nota Dinas & Tanggal</th>
                                            <th class="align-middle" style="min-width: 180px; border-right: 1px solid #bae6fd;">Tim Petugas / Penguji</th>
                                            <th class="align-middle" style="min-width: 220px; border-right: 1px solid #bae6fd;">Lingkup Pengukuran & POI</th>
                                            <th class="align-middle" style="min-width: 180px; border-right: 1px solid #bae6fd;">Hasil Throughput Rata-rata</th>
                                            <th class="text-center align-middle" style="width: 85px;">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($pk8OfficialReportsList as $rep): ?>
                                            <tr>
                                                <td class="text-center fw-bold text-muted"><?= $rep['no'] ?></td>
                                                <td>
                                                    <div class="fw-bold text-dark fs-12"><?= htmlspecialchars($rep['bulan']) ?></div>
                                                    <div class="text-muted fs-10 d-flex align-items-center gap-1 mt-0.5">
                                                        <i class="material-symbols-outlined fs-12 text-secondary">calendar_today</i>
                                                        <?= htmlspecialchars($rep['pelaksanaan']) ?>
                                                    </div>
                                                </td>
                                                <td class="fw-bold text-dark">
                                                    <i class="material-symbols-outlined fs-15 text-info align-middle me-1">location_on</i>
                                                    <?= htmlspecialchars($rep['wilayah']) ?>
                                                    <div class="mt-0.5">
                                                        <span class="badge bg-light text-secondary border fs-10 px-1.5 py-0.5 font-monospace">
                                                            <?= htmlspecialchars($rep['report_code']) ?>
                                                        </span>
                                                    </div>
                                                </td>
                                                <td class="fs-11">
                                                    <div class="fw-bold text-primary">
                                                        <?= htmlspecialchars($rep['spt_number']) ?>
                                                    </div>
                                                    <div class="text-muted fs-10 mt-0.5 d-flex align-items-center gap-1">
                                                        <i class="material-symbols-outlined fs-12 text-muted">date_range</i>
                                                        Tgl SPT: <?= htmlspecialchars($rep['spt_date']) ?>
                                                    </div>
                                                </td>
                                                <td class="fs-11">
                                                    <div class="fw-bold text-dark">
                                                        <?= htmlspecialchars($rep['nd_number']) ?>
                                                    </div>
                                                    <div class="text-muted fs-10 mt-0.5 d-flex align-items-center gap-1">
                                                        <i class="material-symbols-outlined fs-12 text-muted">event_available</i>
                                                        Tgl ND: <?= htmlspecialchars($rep['nd_date']) ?>
                                                    </div>
                                                </td>
                                                <td class="fs-11 text-muted">
                                                    <div class="d-flex align-items-start gap-1">
                                                        <i class="material-symbols-outlined fs-14 text-secondary mt-0.5">group</i>
                                                        <span><?= htmlspecialchars($rep['petugas']) ?></span>
                                                    </div>
                                                </td>
                                                <td class="fs-11 text-muted">
                                                    <?= htmlspecialchars($rep['lingkup']) ?>
                                                </td>
                                                <td class="fs-11">
                                                    <span class="badge bg-light text-dark border fs-10 px-2 py-1 font-monospace d-inline-block text-wrap" style="line-height: 1.4;">
                                                        <?= htmlspecialchars($rep['summary_speed']) ?>
                                                    </span>
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 fs-10 px-2 py-0.5 rounded-pill">
                                                        <i class="fa fa-check me-1"></i><?= htmlspecialchars($rep['status']) ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                    <tfoot class="border-top-2" style="background: #f8fafc;">
                                        <tr class="align-middle fw-bold">
                                            <td colspan="3" class="text-end text-dark pe-3">
                                                TOTAL DAFTAR PENUGASAN RESMI:
                                            </td>
                                            <td colspan="2" class="text-primary fs-12">
                                                9 Dokumen SPT & Nota Dinas Lengkap
                                            </td>
                                            <td colspan="2" class="text-muted fs-11">
                                                9 Wilayah Kabupaten/Kota Teruji
                                            </td>
                                            <td colspan="2" class="text-center">
                                                <span class="badge bg-success text-white rounded-pill px-2.5 py-1 fs-11">
                                                    100% Selesai & Terverifikasi
                                                </span>
                                            </td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- ========================================== -->
                    <!-- TAB 2: KOMPARASI HASIL UJI 3 OPERATOR     -->
                    <!-- ========================================== -->
                    <div class="tab-pane fade" id="tab-pk8-operator" role="tabpanel" aria-labelledby="tab-pk8-operator-tab">
                        <div class="p-3 mb-3 rounded-3" style="background: #f8fafc; border: 1px solid #e2e8f0;">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <div>
                                    <h6 class="fw-bold text-dark mb-1 fs-13 d-flex align-items-center">
                                        <i class="material-symbols-outlined text-primary fs-18 me-1">analytics</i>
                                        Rincian Hasil Pengujian Kualitas Layanan Seluler 3 Operator Berdasarkan Laporan Resmi
                                    </h6>
                                    <span class="fs-11 text-muted">
                                        Data komparatif pengujian Speedtest HTTP DL/UL, Video Streaming YouTube (1 Menit), Instagram, serta Sinyal Radio (RSRP, RSRQ, SINR).
                                    </span>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge bg-info text-white fs-11 px-2.5 py-1 rounded-pill">
                                        Software: SmartMon & Freerider Gen 4
                                    </span>
                                </div>
                            </div>
                        </div>

                        <?php foreach ($pk8MeasurementsDetail as $mKey => $mDetail): ?>
                            <div class="card border rounded-3 mb-4 overflow-hidden" style="border: 1px solid rgba(10, 22, 40, 0.08) !important; box-shadow: 0 1px 3px rgba(10, 22, 40, 0.03);">
                                <div class="p-3 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2" style="background: #f0f9ff;">
                                    <div>
                                        <div class="fw-bold text-dark fs-13 d-flex align-items-center">
                                            <i class="material-symbols-outlined text-info fs-18 me-1.5">share_location</i>
                                            <?= htmlspecialchars($mDetail['lokasi']) ?>
                                        </div>
                                        <div class="fs-11 text-muted mt-0.5">
                                            <span>SPT: <strong><?= htmlspecialchars($mDetail['spt']) ?></strong></span>
                                            <span class="mx-1">•</span>
                                            <span>ND: <strong><?= htmlspecialchars($mDetail['nd']) ?></strong></span>
                                            <span class="mx-1">•</span>
                                            <span>POI: <strong><?= $mDetail['poi_count'] ?> Titik Uji</strong> (<?= htmlspecialchars($mDetail['poi_list']) ?>)</span>
                                        </div>
                                    </div>
                                    <div class="fs-11 text-muted">
                                        <i class="material-symbols-outlined fs-14 align-middle me-1">group</i>
                                        Tim Penguji: <?= htmlspecialchars($mDetail['petugas']) ?>
                                    </div>
                                </div>

                                <div class="table-responsive">
                                    <table class="table table-hover table-sm align-middle fs-12 mb-0">
                                        <thead style="background: #f8fafc; font-size: 11px;">
                                            <tr class="text-dark">
                                                <th rowspan="2" class="text-center align-middle" style="width: 140px; border-right: 1px solid #e2e8f0;">Operator Seluler</th>
                                                <th colspan="3" class="text-center" style="border-right: 1px solid #e2e8f0; background: #e0f2fe; color: #0369a1;">Throughput & Speedtest</th>
                                                <th colspan="3" class="text-center" style="border-right: 1px solid #e2e8f0; background: #fef3c7; color: #92400e;">Streaming YouTube (1 Menit)</th>
                                                <th colspan="4" class="text-center" style="background: #dcfce7; color: #166534;">Kualitas Sinyal Radio 4G LTE</th>
                                            </tr>
                                            <tr class="text-muted" style="font-size: 10.5px;">
                                                <th class="text-center" style="width: 100px;">Download</th>
                                                <th class="text-center" style="width: 90px;">Upload</th>
                                                <th class="text-center" style="width: 80px; border-right: 1px solid #e2e8f0;">Success Rate</th>
                                                <th class="text-center" style="width: 85px;">Success Rate</th>
                                                <th class="text-center" style="width: 75px;">MOS Visual</th>
                                                <th class="text-center" style="width: 85px; border-right: 1px solid #e2e8f0;">Resolusi 720p</th>
                                                <th class="text-center" style="width: 80px;">RSRP (dBm)</th>
                                                <th class="text-center" style="width: 75px;">RSRQ (dB)</th>
                                                <th class="text-center" style="width: 75px;">SINR (dB)</th>
                                                <th class="text-center" style="width: 95px;">Bad SINR (<0dB)</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($mDetail['operators'] as $opName => $opData): 
                                                $badgeClass = ($opName === 'XL') ? 'bg-info' : (($opName === 'Telkomsel') ? 'bg-danger' : 'bg-warning text-dark');
                                            ?>
                                                <tr>
                                                    <td class="fw-bold border-right" style="border-right: 1px solid #e2e8f0;">
                                                        <span class="badge <?= $badgeClass ?> me-1.5 px-2 py-1 rounded">
                                                            <?= htmlspecialchars($opName) ?>
                                                        </span>
                                                        <?php if ($opData['rank_dl'] === 1): ?>
                                                            <span class="badge bg-success text-white fs-10 px-1 py-0.2 rounded" title="Peringkat 1 Kecepatan Download">
                                                                <i class="fa fa-trophy"></i> #1
                                                            </span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <!-- Download -->
                                                    <td class="text-center fw-bold text-dark">
                                                        <?= number_format($opData['dl_speed'], 2) ?> <small class="text-muted fw-normal">Mbps</small>
                                                    </td>
                                                    <!-- Upload -->
                                                    <td class="text-center fw-semibold text-secondary">
                                                        <?= number_format($opData['ul_speed'], 2) ?> <small class="text-muted fw-normal">Mbps</small>
                                                    </td>
                                                    <!-- Speed SR -->
                                                    <td class="text-center border-right" style="border-right: 1px solid #e2e8f0;">
                                                        <span class="badge <?= $opData['speed_sr'] >= 90 ? 'bg-success bg-opacity-10 text-success' : 'bg-warning bg-opacity-10 text-warning' ?> fs-10">
                                                            <?= number_format($opData['speed_sr'], 1) ?>%
                                                        </span>
                                                    </td>
                                                    <!-- YT SR -->
                                                    <td class="text-center">
                                                        <span class="badge <?= $opData['yt_sr'] >= 95 ? 'bg-success bg-opacity-10 text-success' : 'bg-primary bg-opacity-10 text-primary' ?> fs-10">
                                                            <?= number_format($opData['yt_sr'], 1) ?>%
                                                        </span>
                                                    </td>
                                                    <!-- YT Visual -->
                                                    <td class="text-center fw-semibold text-dark">
                                                        <?= number_format($opData['yt_vq'], 2) ?>
                                                    </td>
                                                    <!-- YT 720p HD -->
                                                    <td class="text-center border-right" style="border-right: 1px solid #e2e8f0;">
                                                        <span class="badge <?= $opData['yt_720p'] >= 90 ? 'bg-success text-white' : 'bg-light text-dark border' ?> fs-10">
                                                            <?= number_format($opData['yt_720p'], 1) ?>%
                                                        </span>
                                                    </td>
                                                    <!-- RSRP -->
                                                    <td class="text-center <?= $opData['rsrp'] >= -85 ? 'text-success fw-bold' : 'text-dark' ?>">
                                                        <?= number_format($opData['rsrp'], 1) ?>
                                                    </td>
                                                    <!-- RSRQ -->
                                                    <td class="text-center text-muted">
                                                        <?= number_format($opData['rsrq'], 1) ?>
                                                    </td>
                                                    <!-- SINR -->
                                                    <td class="text-center fw-bold <?= $opData['sinr'] >= 10 ? 'text-success' : 'text-primary' ?>">
                                                        <?= number_format($opData['sinr'], 1) ?>
                                                    </td>
                                                    <!-- Bad SINR -->
                                                    <td class="text-center">
                                                        <span class="badge <?= $opData['bad_sinr'] <= 35 ? 'bg-success bg-opacity-10 text-success' : ($opData['bad_sinr'] <= 50 ? 'bg-warning bg-opacity-10 text-warning' : 'bg-danger bg-opacity-10 text-danger') ?> fs-10">
                                                            <?= number_format($opData['bad_sinr'], 1) ?>%
                                                        </span>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- ========================================== -->
                    <!-- TAB 3: SEBARAN 24 TITIK STATIC TEST (POI) -->
                    <!-- ========================================== -->
                    <div class="tab-pane fade" id="tab-pk8-poi" role="tabpanel" aria-labelledby="tab-pk8-poi-tab">
                        <!-- KPI Box POI -->
                        <div class="row g-3 mb-3">
                            <div class="col-sm-3">
                                <div class="p-3 rounded-3 bg-white border">
                                    <span class="fs-10 text-muted fw-bold text-uppercase d-block mb-1">Total Titik Uji POI</span>
                                    <h3 class="fw-bold text-primary mb-0"><?= count($pk8PoiList) ?> <small class="fs-12 text-muted">Lokasi</small></h3>
                                    <span class="fs-11 text-muted">Static Test min. 1 Jam / Titik</span>
                                </div>
                            </div>
                            <div class="col-sm-3">
                                <div class="p-3 rounded-3 bg-white border">
                                    <span class="fs-10 text-muted fw-bold text-uppercase d-block mb-1">Sebaran Kab/Kota</span>
                                    <h3 class="fw-bold text-success mb-0"><?= count(array_unique(array_column($pk8PoiList, 'kab'))) ?> <small class="fs-12 text-muted">Daerah Uji</small></h3>
                                    <span class="fs-11 text-muted">8 Kab/Kota: Samarinda, Berau, Paser, PPU/IKN, Kubar, Bontang, Kutim, Kukar</span>
                                </div>
                            </div>
                            <div class="col-sm-3">
                                <div class="p-3 rounded-3 bg-white border">
                                    <span class="fs-10 text-muted fw-bold text-uppercase d-block mb-1">Standar Kualitas 4G</span>
                                    <h3 class="fw-bold text-info mb-0">100% <small class="fs-12 text-muted">Memenuhi</small></h3>
                                    <span class="fs-11 text-muted">Predikat Baik & Baik Sekali</span>
                                </div>
                            </div>
                            <div class="col-sm-3">
                                <div class="p-3 rounded-3 bg-white border">
                                    <span class="fs-10 text-muted fw-bold text-uppercase d-block mb-1">Status Integrasi</span>
                                    <h3 class="fw-bold text-dark mb-0">PMT <small class="fs-12 text-muted">Pusat</small></h3>
                                    <span class="fs-11 text-success"><i class="fa fa-circle-check me-1"></i>Tersinkronisasi Ditjen PPI</span>
                                </div>
                            </div>
                        </div>

                        <!-- Tabel Sebaran 15 Titik POI -->
                        <div class="table-responsive">
                            <table class="table table-hover table-sm align-middle fs-12 mb-0">
                                <thead class="bg-light text-dark">
                                    <tr>
                                        <th class="text-center" style="width: 45px;">No</th>
                                        <th style="width: 170px;">Kabupaten / Kota</th>
                                        <th>Nama Point of Interest (POI)</th>
                                        <th>Kategori Fasilitas</th>
                                        <th>Kecamatan</th>
                                        <th class="text-center" style="width: 130px;">Kualitas Sinyal 4G</th>
                                        <th class="text-center" style="width: 140px;">Durasi Pengujian</th>
                                        <th class="text-center" style="width: 110px;">Status PMT</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $noPoi = 1; foreach ($pk8PoiList as $poi): ?>
                                        <tr>
                                            <td class="text-center fw-bold text-muted"><?= $noPoi++ ?></td>
                                            <td class="fw-bold text-dark">
                                                <i class="material-symbols-outlined fs-15 text-primary align-middle me-1">location_city</i>
                                                <?= htmlspecialchars($poi['kab']) ?>
                                            </td>
                                            <td class="fw-bold text-dark">
                                                <i class="material-symbols-outlined fs-15 text-danger align-middle me-1">pin_drop</i>
                                                <?= htmlspecialchars($poi['nama']) ?>
                                            </td>
                                            <td class="text-muted">
                                                <span class="badge bg-light text-dark border fs-11">
                                                    <?= htmlspecialchars($poi['kategori']) ?>
                                                </span>
                                            </td>
                                            <td class="text-muted"><?= htmlspecialchars($poi['kecamatan']) ?></td>
                                            <td class="text-center">
                                                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-0.5 rounded-pill">
                                                    <i class="fa fa-circle-check me-1"></i><?= htmlspecialchars($poi['sinyal_4g']) ?>
                                                </span>
                                            </td>
                                            <td class="text-center text-muted fs-11">
                                                <i class="material-symbols-outlined fs-13 align-middle me-0.5">timer</i> Min. 1 Jam Statis
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 fs-10 px-2 py-0.5 rounded-pill">
                                                    Terunggah PMT
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <!-- TABEL STANDAR UNTUK PK.1 DAN LAINNYA -->
                <div class="table-responsive">
                    <table class="pk-table-clean">
                        <thead>
                            <tr>
                                <th class="text-center" style="width: 50px;">No</th>
                                <th style="width: 110px;">Bulan</th>
                                <th>Pelaksanaan & Rincian Kegiatan</th>
                                <th class="text-center" style="width: 100px;">Target</th>
                                <th class="text-center" style="width: 110px;">Realisasi</th>
                                <th class="text-center" style="width: 90px;">Capaian (%)</th>
                                <th class="text-center" style="width: 100px;">Status</th>
                                <th style="min-width: 220px;">Dokumen Laporan / ND</th>
                                <th class="text-center" style="width: 60px;">Detail</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($monthlyRecords)): ?>
                                <tr>
                                    <td colspan="9" class="text-center py-4 text-muted">
                                        Belum ada data rekap bulanan untuk indikator ini pada tahun <?= $selectedYear ?>.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($monthlyRecords as $idx => $mRow): ?>
                                    <?php 
                                        $isRowSelected = ($selectedMonth === (int)$mRow['month_num']);
                                        $statusBadge = match($mRow['status']) {
                                            'achieved' => '<span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 fs-10 px-2 py-0.5 rounded-pill"><i class="fa fa-check me-1"></i>Tercapai</span>',
                                            'in_progress' => '<span class="badge bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25 fs-10 px-2 py-0.5 rounded-pill"><i class="fa fa-clock me-1"></i>Proses</span>',
                                            'pending' => '<span class="badge bg-light text-muted border fs-10 px-2 py-0.5 rounded-pill">Rencana</span>',
                                            default => '<span class="badge bg-light text-muted fs-10 px-2 py-0.5">-</span>'
                                        };
                                    ?>
                                    <tr data-table-month="<?= (int)$mRow['month_num'] ?>" class="<?= $isRowSelected ? 'row-active' : '' ?>">
                                        <td class="text-center fw-bold text-muted"><?= $mRow['month_num'] ?></td>
                                        <td class="fw-bold text-dark">
                                            <a href="pk_view.php?code=<?= $selectedCode ?>&year=<?= $selectedYear ?>&month=<?= $mRow['month_num'] ?>" onclick="selectMonthRealtime(<?= (int)$mRow['month_num'] ?>); return false;" class="text-decoration-none <?= $isRowSelected ? 'text-primary' : 'text-dark' ?>">
                                                <?= htmlspecialchars($mRow['month_name']) ?>
                                                <span class="row-active-dot badge bg-primary rounded-circle p-1 ms-1" style="width: 6px; height: 6px; display: <?= $isRowSelected ? 'inline-block' : 'none' ?>;"></span>
                                            </a>
                                        </td>
                                        <td>
                                            <div class="fw-semibold text-dark fs-13 mb-0">
                                                <?= htmlspecialchars($mRow['activity_title']) ?>
                                            </div>
                                            <small class="text-muted fs-11">
                                                <?= htmlspecialchars($mRow['activity_detail']) ?>
                                            </small>
                                        </td>
                                        <td class="text-center text-muted fw-semibold fs-12">
                                            <?= htmlspecialchars($mRow['target_val']) ?>
                                        </td>
                                        <td class="text-center fw-bold text-success fs-12">
                                            <?= htmlspecialchars($mRow['realization_val']) ?>
                                        </td>
                                        <td class="text-center fw-bold <?= ((float)$mRow['cumulative_pct'] >= 80.0 && $selectedCode === 'PK.1') ? 'text-success' : 'text-primary' ?> fs-12">
                                            <?= $mRow['cumulative_pct'] ?>%
                                        </td>
                                        <td class="text-center">
                                            <?= $statusBadge ?>
                                        </td>
                                        <td>
                                            <span class="d-block text-dark fw-bold fs-11 text-truncate" style="max-width: 230px;" title="<?= htmlspecialchars($mRow['report_number']) ?>">
                                                <?= htmlspecialchars($mRow['report_number']) ?>
                                            </span>
                                            <small class="text-muted fs-10"><?= htmlspecialchars($mRow['report_date']) ?></small>
                                        </td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-xs btn-outline-primary rounded-circle p-1" title="Lihat Detail Bulan Ini" onclick="showMonthDetail(<?= htmlspecialchars(json_encode($mRow)) ?>)">
                                                <i class="fa fa-eye"></i>
                                            </button>
                                            <?php if ($selectedCode === 'PK.4' && $selectedYear === 2026): ?>
                                                <button type="button" class="btn btn-xs btn-warning rounded-circle p-1 ms-1 text-dark" title="Input / Edit Realisasi APT Bulan Ini" onclick='openInputForMonth(<?= htmlspecialchars(json_encode($mRow)) ?>)'>
                                                    <i class="fa fa-pencil"></i>
                                                </button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
