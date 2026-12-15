<?php
// includes/modules/monitoring_sfr/sfr_fbo_calculator_modal.php
// Modal Reusable: Kalkulator & Editor Analisa Okupansi (FBO) 15 Pita (ITU-R SM.2256 / SMSN Paste)
// Variabel opsional sebelum include:
//   $fboModalReportId   (int)   -> ID laporan aktif (jika di report_detail.php)
//   $fboModalReportList (array) -> Daftar laporan SFR (jika di monitoring_spektrum.php)
//   $fboModalInitialRows(array) -> Nilai FBO awal 15 subservis (opsional)

require_once __DIR__ . '/../../sfr_official_docs_helper.php';
$fboBandsSpec = sfrOfficial15BandsSpec();
$fboTargetId  = isset($fboModalReportId) ? (int)$fboModalReportId : 0;
$fboReports   = isset($fboModalReportList) && is_array($fboModalReportList) ? $fboModalReportList : [];
$fboInitRows  = isset($fboModalInitialRows) && is_array($fboModalInitialRows) ? $fboModalInitialRows : [];
$fboSitesMap  = isset($fboModalSites) && is_array($fboModalSites) ? $fboModalSites : [];
$fboActiveSites = array_values(array_filter($fboSitesMap, fn($s) => ($s['status'] ?? 'aktif') === 'aktif'));
$fboFirstSiteKey = !empty($fboActiveSites) ? (string)$fboActiveSites[0]['key'] : '';
if ($fboFirstSiteKey !== '' && !empty($fboActiveSites[0]['fbo_rows'])) {
    $fboInitRows = $fboActiveSites[0]['fbo_rows'];
}
?>
<div class="modal fade" id="modalSfrFboCalculator" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
            <div class="modal-header bg-primary text-white py-3 px-4">
                <div class="d-flex align-items-center gap-2.5">
                    <div class="rounded-circle bg-white bg-opacity-20 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                        <i class="fa-solid fa-wave-square fs-16"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold text-white mb-0">Kalkulator &amp; Editor Analisa Okupansi (FBO) 15 Pita</h5>
                        <small class="text-white-50 fs-11">Hitung otomatis dari multi-CSV R&amp;S Argus (ITU-R SM.2256: 20% Calculated Threshold) atau Paste cepat dari SMSN / Excel</small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body p-3 p-md-4 fs-12">
                <!-- PILIH LAPORAN TARGET (jika dibuka dari monitoring_spektrum.php) -->
                <?php if ($fboTargetId > 0): ?>
                    <input type="hidden" id="fboTargetReportId" value="<?= $fboTargetId ?>">
                <?php else: ?>
                    <div class="p-2.5 px-3 rounded-3 border mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2" style="background: rgba(37,99,235,0.05); border-color: rgba(37,99,235,0.22) !important;">
                        <div class="fw-bold text-primary fs-12"><i class="fa-solid fa-file-lines me-1.5"></i> Simpan Hasil FBO ke Laporan SFR:</div>
                        <select id="fboTargetReportId" class="form-select form-select-sm no-bootstrap-select sfr-select" style="min-width: 310px; max-width: 460px;">
                            <?php foreach ($fboReports as $frp): ?>
                                <option value="<?= (int)$frp['id'] ?>">
                                    <?= htmlspecialchars($frp['report_code']) ?> &bull; <?= htmlspecialchars($frp['location']) ?> (<?= date('d M Y', strtotime($frp['date_monitored'])) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>

                <?php if (!empty($fboActiveSites)): ?>
                    <input type="hidden" id="fboTargetSiteKey" value="<?= htmlspecialchars($fboFirstSiteKey) ?>">
                    <div class="p-2.5 px-3 rounded-3 border mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2" style="background: rgba(37,99,235,0.05); border-color: rgba(37,99,235,0.24) !important;">
                        <div class="fw-bold text-primary fs-12">
                            <i class="fa-solid fa-tower-cell me-1.5"></i> Pilih Site Transportable yang Dihitung / Diedit FBO-nya:
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-1.5">
                            <?php foreach ($fboSitesMap as $sk => $sObj):
                                $isAktifM = (($sObj['status'] ?? 'aktif') === 'aktif');
                                $isFirstM = ($sk === $fboFirstSiteKey);
                                $shortCityM = str_replace(['Kabupaten ', 'Kota '], '', (string)($sObj['city'] ?? $sk));
                            ?>
                                <button type="button"
                                    class="btn btn-xs rounded-pill px-2.5 py-1 fw-bold fbo-modal-site-btn <?= !$isAktifM ? 'btn-outline-danger opacity-50' : ($isFirstM ? 'btn-primary text-white' : 'btn-outline-primary') ?>"
                                    data-site-key="<?= htmlspecialchars($sk) ?>"
                                    <?= !$isAktifM ? 'disabled title="Site berstatus Kendala / Tidak Aktif"' : '' ?>
                                    onclick="sfrFboSwitchModalSite('<?= htmlspecialchars($sk) ?>')">
                                    <?= htmlspecialchars($shortCityM) ?>
                                    <span class="ms-1 opacity-75" style="font-size:10px;"><?= $isAktifM ? number_format((float)($sObj['avg_pct'] ?? 0), 2, ',', '.') . '%' : '(Kendala)' ?></span>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <script>window.sfrModalSitesFboMap = <?= json_encode($fboSitesMap, JSON_UNESCAPED_UNICODE) ?>;</script>
                <?php endif; ?>

                <!-- 2 JALUR INPUT CEPAT: UPLOAD CSV MENTAH & PASTE DARI SMSN/EXCEL -->
                <div class="row g-3 mb-3">
                    <!-- JALUR 1: UPLOAD RAW 1 & RAW 2 (STREAMING) -->
                    <div class="col-lg-7">
                        <div class="p-3 rounded-3 border h-100" style="background: var(--mr-surface-inset, #F8FAFC);">
                            <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                                <span class="fw-bold text-primary fs-12.5"><i class="fa-solid fa-file-csv me-1.5"></i> 1. Hitung Otomatis dari Raw 1 &amp; Raw 2 (CSV)</span>
                                <span class="badge bg-primary-subtle text-primary fs-10 fw-bold">ITU-R SM.2256</span>
                            </div>
                            <div class="row g-2 mb-2">
                                <div class="col-sm-6">
                                    <label class="fs-11 fw-bold text-dark mb-1"><span class="badge bg-primary me-1">RAW 1</span> Pita 1–9 (87–880 MHz)</label>
                                    <input type="file" id="fboRaw1Input" class="form-control form-control-sm" accept=".csv,.txt" onchange="sfrFboProcessCsvFiles()">
                                </div>
                                <div class="col-sm-6">
                                    <label class="fs-11 fw-bold text-dark mb-1"><span class="badge bg-info me-1">RAW 2</span> Pita 10–15 (925–2400 MHz)</label>
                                    <input type="file" id="fboRaw2Input" class="form-control form-control-sm" accept=".csv,.txt" onchange="sfrFboProcessCsvFiles()">
                                </div>
                            </div>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <label class="fs-11 fw-bold text-muted mb-0">Margin Threshold (20% terendah +):</label>
                                <select id="fboOffsetDbSel" class="form-select form-select-sm no-bootstrap-select sfr-select" style="width: 108px;" onchange="sfrFboRecalculateFromMemory()">
                                    <option value="3">+3 dB</option>
                                    <option value="4" selected>+4 dB</option>
                                    <option value="5">+5 dB</option>
                                </select>
                                <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 fw-bold ms-auto" id="btnRunFboCsvCalc" onclick="sfrFboProcessCsvFiles()">
                                    <i class="fa-solid fa-calculator me-1"></i> Hitung FBO dari Raw 1 &amp; Raw 2
                                </button>
                            </div>
                            <div id="fboCsvStatusMsg" class="fs-11 mt-2 text-muted"></div>
                        </div>
                    </div>

                    <!-- JALUR 2: PASTE CEPAT DARI SMSN / EXCEL -->
                    <div class="col-lg-5">
                        <div class="p-3 rounded-3 border h-100" style="background: var(--mr-surface-inset, #F8FAFC);">
                            <div class="d-flex justify-content-between align-items-center mb-1.5">
                                <span class="fw-bold text-success fs-12.5"><i class="fa-solid fa-paste me-1.5"></i> 2. Paste Cepat dari SMSN / Excel</span>
                                <span class="badge bg-success-subtle text-success fs-10 fw-bold">15 Angka %</span>
                            </div>
                            <textarea id="fboSmsnPasteBox" class="form-control form-control-sm font-monospace mb-2" rows="3" placeholder="Tempel 15 nilai Average Band Occ (%) dari SMSN atau Excel (1 angka per baris, koma/titik otomatis terbaca)...&#10;Contoh:&#10;35,55&#10;44,94&#10;18,09 ..."></textarea>
                            <div class="d-flex justify-content-between align-items-center gap-2">
                                <button type="button" class="btn btn-outline-secondary btn-xs rounded-pill px-2.5" onclick="sfrFboResetZeros()" title="Kosongkan semua menjadi 0%">
                                    <i class="fa-solid fa-eraser me-1"></i> Nolkan
                                </button>
                                <button type="button" class="btn btn-success btn-sm rounded-pill px-3 fw-bold" onclick="sfrFboApplyPastedValues()">
                                    <i class="fa-solid fa-check-double me-1"></i> Terapkan 15 Nilai
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- RINGKASAN LIVE KPI -->
                <div class="row g-2 mb-3">
                    <div class="col-md-3 col-6">
                        <div class="p-2.5 rounded-3 border bg-white">
                            <div class="fs-10 fw-bold text-uppercase text-muted">Total Occupied Spectrum</div>
                            <div class="fs-17 fw-bold font-monospace text-primary" id="fboSumOccMHz">0,000 MHz</div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="p-2.5 rounded-3 border bg-white">
                            <div class="fs-10 fw-bold text-uppercase text-muted">Total Available Bandwidth</div>
                            <div class="fs-17 fw-bold font-monospace text-dark" id="fboSumAvailBw">1.106,0 MHz</div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="p-2.5 rounded-3 border bg-white">
                            <div class="fs-10 fw-bold text-uppercase text-muted">Average Spectrum Usage</div>
                            <div class="fs-17 fw-bold font-monospace text-success" id="fboSumAvgPct">0,00 %</div>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="p-2.5 rounded-3 border bg-white">
                            <div class="fs-10 fw-bold text-uppercase text-muted">Pita Pendudukan Tertinggi</div>
                            <div class="fs-12 fw-bold text-truncate text-danger mt-0.5" id="fboSumTopBand">-</div>
                        </div>
                    </div>
                </div>

                <!-- TABEL INTERAKTIF 15 SUBSERVIS FBO (100% Lebar Tanpa Scroll Kanan) -->
                <div class="border rounded-3 mb-3 overflow-hidden">
                    <table class="table table-sm table-hover align-middle mb-0" id="tableSfrFboEditor" style="table-layout: fixed; width: 100%; font-size: 10.5px;">
                        <colgroup>
                            <col style="width: 4%;">
                            <col style="width: 36%;">
                            <col style="width: 11%;">
                            <col style="width: 8%;">
                            <col style="width: 8%;">
                            <col style="width: 14%;">
                            <col style="width: 8%;">
                            <col style="width: 11%;">
                        </colgroup>
                        <thead class="table-light text-center" style="font-size: 10px;">
                            <tr>
                                <th class="px-1 py-1">No</th>
                                <th class="text-start px-2 py-1">Sub Service (15 Pita Resmi)</th>
                                <th class="px-1 py-1">Span</th>
                                <th class="px-1 py-1">Sampel</th>
                                <th class="px-1 py-1">Thr</th>
                                <th class="px-1 py-1">Avg Occ (%)</th>
                                <th class="px-1 py-1">BW</th>
                                <th class="px-1 py-1">Occ (MHz)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($fboBandsSpec as $idx => $b):
                                $initPct = isset($fboInitRows[$idx]['occ_pct']) ? (float)$fboInitRows[$idx]['occ_pct'] : (float)$b['default_occ'];
                                $initThr = isset($fboInitRows[$idx]['threshold_db']) && $fboInitRows[$idx]['threshold_db'] !== null ? number_format((float)$fboInitRows[$idx]['threshold_db'], 1) . ' dB' : '-';
                                $initSamp = isset($fboInitRows[$idx]['samples']) ? (int)$fboInitRows[$idx]['samples'] : 0;
                            ?>
                                <tr data-band-idx="<?= $idx ?>" data-lower="<?= (float)$b['lower'] ?>" data-upper="<?= (float)$b['upper'] ?>" data-bw="<?= (float)$b['bw'] ?>">
                                    <td class="text-center fw-bold px-1 py-1"><?= $b['no'] ?></td>
                                    <td class="fw-semibold px-2 py-1" style="white-space: normal; word-break: break-word; line-height: 1.25;"><?= htmlspecialchars($b['name']) ?></td>
                                    <td class="text-center font-monospace text-muted px-1 py-1"><?= $b['lower'] ?>–<?= $b['upper'] ?></td>
                                    <td class="text-center font-monospace text-muted px-1 py-1 fbo-samples-cell"><?= $initSamp > 0 ? number_format($initSamp) : '-' ?></td>
                                    <td class="text-center font-monospace text-muted px-1 py-1 fbo-thr-cell"><?= htmlspecialchars($initThr) ?></td>
                                    <td class="text-center px-1 py-1">
                                        <div class="input-group input-group-sm">
                                            <input type="number" step="0.01" min="0" max="100"
                                                   class="form-control form-control-sm text-end font-monospace fw-bold text-primary fbo-occ-input px-1 py-0"
                                                   style="height: 24px; font-size: 10.5px;"
                                                   data-band-idx="<?= $idx ?>"
                                                   value="<?= number_format($initPct, 2, '.', '') ?>"
                                                   oninput="sfrFboUpdateTotals()">
                                            <span class="input-group-text px-1 py-0" style="font-size: 9.5px;">%</span>
                                        </div>
                                    </td>
                                    <td class="text-center font-monospace px-1 py-1"><?= number_format($b['bw'], 0) ?></td>
                                    <td class="text-end font-monospace fw-bold pe-2 py-1 fbo-occ-mhz-cell">0,000</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- PREVIEW GRAFIK LIVE SVG -->
                <div id="fboLiveChartWrap" class="p-2 rounded-3 border bg-white text-center"></div>
            </div>

            <div class="modal-footer bg-light py-2.5 px-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div id="fboSaveFeedback" class="fs-11.5 fw-semibold"></div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">Tutup</button>
                    <button type="button" id="btnSaveSfrFbo" class="btn btn-primary btn-sm rounded-pill px-4 fw-bold shadow-sm" onclick="sfrFboSaveToReport()">
                        <i class="fa-solid fa-floppy-disk me-1"></i> Simpan FBO ke Laporan (PDF, Word &amp; Excel)
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="assets/js/pages/sfr-fbo-calculator.js?v=<?= file_exists(__DIR__ . '/../../../assets/js/pages/sfr-fbo-calculator.js') ? filemtime(__DIR__ . '/../../../assets/js/pages/sfr-fbo-calculator.js') : time() ?>"></script>
