<?php
// includes/modules/monitoring_fm/fm_rekap_apstard_tab.php
// Tab 4: Data Output & Rekapitulasi Lengkap 72 Kolom Format Upload APSTARD Kemkomdigi
$allRfmRows = [];
if (!empty($reports)) {
    $stRowSeq = 1;
    foreach ($reports as $rep) {
        foreach (getRadioFmFullRows($rep) as $row) {
            $row['no'] = $stRowSeq++;
            $allRfmRows[] = $row;
        }
    }
}
$totalRfmStations = count($allRfmRows);
?>
            <div class="tab-pane fade <?= ($cwActTab ?? $activeTab ?? '') === 'rekap' ? 'show active' : '' ?>" id="cwTabRekap" role="tabpanel">
                <div class="card border-0 shadow-sm" style="border-radius: 18px;" id="rekapTableArea">
                    <div class="card-header bg-white border-bottom p-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
                        <div>
                            <h5 class="fw-bold mb-0 text-dark">Data Output &amp; Rekapitulasi Lengkap Pengukuran Radio FM (Format APSTARD)</h5>
                            <small class="text-muted">Seluruh 72 parameter teknis standar Ditjen Infrastruktur Digital / Komdigi (TA <?= (int)$selectedYear ?>).</small>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <button type="button" class="btn btn-success btn-sm rounded-pill px-3 fw-bold" onclick="showTab('form')">
                                <i class="fa fa-plus me-1"></i> Input Data Baru
                            </button>
                            <a href="export.php?category_id=3&format=excel" class="btn btn-outline-success btn-sm rounded-pill px-3 shadow-sm" title="Unduh Seluruh 72 Kolom ke Format Excel">
                                <i class="fa fa-file-excel me-1"></i> Ekspor Semua 72 Kolom (.xls)
                            </a>
                        </div>
                    </div>

                    <div class="card-body p-4">
                        <!-- Toolbar Filter & Pencarian -->
                        <div class="row g-2 align-items-center mb-3 p-3 bg-light rounded-3 border">
                            <div class="col-md-4 col-sm-12">
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-white border-end-0"><i class="fa fa-search text-muted"></i></span>
                                    <input type="text" id="rfmSearchInput" class="form-control border-start-0" placeholder="Cari nama stasiun, no ISR, no SPT, frekuensi..." onkeyup="filterRfmTable()">
                                </div>
                            </div>
                            <div class="col-md-3 col-sm-6">
                                <select id="rfmKabKotaFilter" class="form-select form-select-sm no-bootstrap-select" onchange="filterRfmTable()">
                                    <option value="">-- Semua Wilayah (Kab/Kota) --</option>
                                    <option value="samarinda">Kota Samarinda</option>
                                    <option value="balikpapan">Kota Balikpapan</option>
                                    <option value="bontang">Kota Bontang</option>
                                    <option value="kutai kartanegara">Kab. Kutai Kartanegara</option>
                                    <option value="berau">Kab. Berau</option>
                                    <option value="paser">Kab. Paser</option>
                                    <option value="kutai barat">Kab. Kutai Barat</option>
                                    <option value="kutai timur">Kab. Kutai Timur</option>
                                    <option value="penajam">Kab. Penajam Paser Utara</option>
                                    <option value="mahakam">Kab. Mahakam Ulu</option>
                                </select>
                            </div>
                            <div class="col-md-3 col-sm-6">
                                <select id="rfmStatusFilter" class="form-select form-select-sm no-bootstrap-select" onchange="filterRfmTable()">
                                    <option value="">-- Semua Status Kepatuhan --</option>
                                    <option value="compliant">Sesuai ISR (Compliant)</option>
                                    <option value="offair">Off Air / Tidak Aktif</option>
                                </select>
                            </div>
                            <div class="col-md-2 col-sm-12 d-flex justify-content-end gap-2">
                                <button type="button" class="btn btn-outline-secondary btn-sm w-100 rounded-pill" onclick="resetRfmFilter()">
                                    <i class="fa fa-refresh me-1"></i> Reset
                                </button>
                            </div>
                        </div>

                        <!-- Bar Petunjuk & Status Tampilan -->
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 px-1">
                            <div class="fs-12 text-muted">
                                <i class="fa fa-list-check text-primary me-1"></i> Menampilkan <strong id="rfmVisibleCount" class="text-primary"><?= $totalRfmStations ?></strong> dari <?= $totalRfmStations ?> stasiun radio FM (<?= count($reports) ?> Laporan SPT)
                            </div>
                            <div class="badge bg-light text-dark border fs-11 px-3 py-2 rounded-pill">
                                <i class="fa fa-arrows-left-right text-success me-1"></i> Kolom <strong>No</strong>, <strong>ID SIMS</strong>, dan <strong>No. ISR</strong> tersemat (sticky) di sisi kiri. Geser tabel ke kanan untuk melihat seluruh 72 parameter teknis.
                            </div>
                        </div>

                        <!-- Container Tabel 72 Kolom dengan Horizontal & Vertical Scroll -->
                        <div class="rfm-table-container shadow-sm">
                            <table class="rfm-full-table table-hover" id="rfmFullTable">
                                <thead>
                                    <!-- Tier 1: 9 Kelompok Kategori Utama Sesuai Standar Kemkomdigi -->
                                    <tr>
                                        <th colspan="7" class="grp-admin"><i class="fa fa-id-card me-1"></i> IDENTITAS &amp; ADMINISTRASI</th>
                                        <th colspan="7" class="grp-studio"><i class="fa fa-broadcast-tower me-1"></i> STUDIO &amp; PENYELENGGARA</th>
                                        <th colspan="9" class="grp-tx-loc"><i class="fa fa-location-dot me-1"></i> LOKASI PEMANCAR (TX)</th>
                                        <th colspan="10" class="grp-tx-spec"><i class="fa fa-microchip me-1"></i> SPESIFIKASI PEMANCAR (TX)</th>
                                        <th colspan="8" class="grp-ant"><i class="fa fa-satellite-dish me-1"></i> ANTENA &amp; FEEDER</th>
                                        <th colspan="11" class="grp-meas"><i class="fa fa-chart-line me-1"></i> HASIL UKUR SPEKTRUM</th>
                                        <th colspan="6" class="grp-harm"><i class="fa fa-wave-square me-1"></i> HARMONISA SPEKTRUM</th>
                                        <th colspan="11" class="grp-point"><i class="fa fa-map-pin me-1"></i> LOKASI AKTUAL &amp; TITIK UKUR</th>
                                        <th colspan="3" class="grp-status"><i class="fa fa-clipboard-check me-1"></i> ALAT UKUR &amp; STATUS</th>
                                        <th rowspan="2" class="grp-action text-center"><i class="fa fa-cog me-1"></i> AKSI</th>
                                    </tr>

                                    <!-- Tier 2: Seluruh 72 Nama Kolom Parameter Standar Resmi -->
                                    <tr>
                                        <th class="sticky-col-1">No</th>
                                        <th class="sticky-col-2">ID SIMS</th>
                                        <th class="sticky-col-3">No. ISR</th>
                                        <th>UPT Pelaksana</th>
                                        <th>Tanggal Ukur</th>
                                        <th>Provinsi</th>
                                        <th>Kab / Kota</th>

                                        <th>Nama Penyelenggara</th>
                                        <th>Alamat Studio</th>
                                        <th>Kelurahan</th>
                                        <th>Kecamatan</th>
                                        <th>Kota Madya</th>
                                        <th>Telp / WA</th>
                                        <th>E-Mail</th>

                                        <th>Koordinat Tx</th>
                                        <th>Alamat Pemancar</th>
                                        <th>Kelurahan Tx</th>
                                        <th>Kecamatan Tx</th>
                                        <th>Kota Madya Tx</th>
                                        <th>Telp Tx</th>
                                        <th>Tinggi Lokasi</th>
                                        <th>Tinggi Gedung</th>
                                        <th>Tinggi Menara</th>

                                        <th>Merk Pemancar</th>
                                        <th>Jenis / Tipe</th>
                                        <th>Nomor Seri</th>
                                        <th>Negara Pembuat</th>
                                        <th>Tahun</th>
                                        <th>Frekuensi ISR</th>
                                        <th>Kelas Emisi</th>
                                        <th>Bandwidth</th>
                                        <th>Kedalaman Modulasi</th>
                                        <th>Max Power</th>

                                        <th>Jenis Antena</th>
                                        <th>Polarisasi</th>
                                        <th>Jumlah Elemen</th>
                                        <th>Gain Antena</th>
                                        <th>Beam Arah</th>
                                        <th>Jenis Kabel</th>
                                        <th>Tipe Kabel</th>
                                        <th>Panjang Kabel</th>

                                        <th>Kanal</th>
                                        <th>Frekuensi Terukur</th>
                                        <th>Pergeseran</th>
                                        <th>Level (dBm)</th>
                                        <th>Bandwidth OBW</th>
                                        <th>Field Strength</th>
                                        <th>Daya Terukur Tx</th>
                                        <th>Kedalaman Modulasi</th>
                                        <th>Deviasi Frekuensi</th>
                                        <th>ERP Terhitung</th>
                                        <th>Output Max</th>

                                        <th>Frekuensi H1</th>
                                        <th>Level H1</th>
                                        <th>Frekuensi H2</th>
                                        <th>Level H2</th>
                                        <th>Frekuensi H3</th>
                                        <th>Level H3</th>

                                        <th>Aktual Longitude</th>
                                        <th>Aktual Latitude</th>
                                        <th>Aktual Alamat</th>
                                        <th>Link STL</th>
                                        <th>Nomor SPT</th>
                                        <th>Tanggal SPT</th>
                                        <th>Jenis SBK</th>
                                        <th>Kecamatan Ukur</th>
                                        <th>Jalan Titik Ukur</th>
                                        <th>Latitude Ukur</th>
                                        <th>Longitude Ukur</th>

                                        <th>Merk Alat</th>
                                        <th>Tipe Alat</th>
                                        <th>Status Kepatuhan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($allRfmRows)): ?>
                                        <?php foreach ($allRfmRows as $row):
                                            $isCompliant = (stripos($row['status'], 'Sesuai') !== false || stripos($row['status'], 'Memenuhi') !== false);
                                            $isOffAir = (stripos($row['status'], 'Off Air') !== false || stripos($row['status'], 'Tidak Aktif') !== false || stripos($row['status'], 'Tidak Mengudara') !== false);
                                            $deviasiVal = is_numeric($row['deviasi']) ? (float)$row['deviasi'] : null;
                                        ?>
                                            <tr class="rfm-data-row"
                                                data-kab="<?= htmlspecialchars(strtolower($row['kab_kota'])) ?>"
                                                data-status="<?= $isCompliant ? 'compliant' : ($isOffAir ? 'offair' : 'other') ?>"
                                                data-search="<?= htmlspecialchars(strtolower($row['penyelenggara'] . ' ' . $row['isr_no'] . ' ' . $row['spt_no'] . ' ' . $row['kab_kota'] . ' ' . $row['tx_freq_isr'] . ' ' . $row['freq_ukur'] . ' ' . $row['id_sims'])) ?>">
                                                <td class="sticky-col-1 fw-bold text-center text-muted"><?= htmlspecialchars($row['no']) ?></td>
                                                <td class="sticky-col-2 font-monospace text-muted"><?= htmlspecialchars($row['id_sims']) ?></td>
                                                <td class="sticky-col-3 font-monospace fw-bold text-primary">
                                                    <?= htmlspecialchars($row['isr_no']) ?>
                                                    <small class="d-block text-muted fs-10 font-monospace"><?= htmlspecialchars($row['report_code']) ?></small>
                                                </td>
                                                <td><small class="text-truncate d-inline-block" style="max-width: 140px;" title="<?= htmlspecialchars($row['upt']) ?>"><?= htmlspecialchars($row['upt']) ?></small></td>
                                                <td><?= htmlspecialchars($row['tanggal']) ?></td>
                                                <td><?= htmlspecialchars($row['provinsi']) ?></td>
                                                <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($row['kab_kota']) ?></span></td>

                                                <td class="fw-bold text-dark" style="min-width: 200px;">
                                                    <a href="report_detail.php?id=<?= $row['report_id'] ?>" class="text-dark text-decoration-none hover-primary">
                                                        <?= htmlspecialchars($row['penyelenggara']) ?>
                                                    </a>
                                                </td>
                                                <td><small class="text-muted text-truncate d-inline-block" style="max-width: 180px;" title="<?= htmlspecialchars($row['studio_alamat']) ?>"><?= htmlspecialchars($row['studio_alamat']) ?></small></td>
                                                <td><?= htmlspecialchars($row['studio_kelurahan']) ?></td>
                                                <td><?= htmlspecialchars($row['studio_kecamatan']) ?></td>
                                                <td><?= htmlspecialchars($row['studio_kotamadya']) ?></td>
                                                <td><?= htmlspecialchars($row['studio_telp']) ?></td>
                                                <td><?= htmlspecialchars($row['studio_email']) ?></td>

                                                <td class="font-monospace fs-11 text-muted"><?= htmlspecialchars($row['tx_koordinat']) ?></td>
                                                <td><small class="text-muted text-truncate d-inline-block" style="max-width: 180px;" title="<?= htmlspecialchars($row['tx_alamat']) ?>"><?= htmlspecialchars($row['tx_alamat']) ?></small></td>
                                                <td><?= htmlspecialchars($row['tx_kelurahan']) ?></td>
                                                <td><?= htmlspecialchars($row['tx_kecamatan']) ?></td>
                                                <td><?= htmlspecialchars($row['tx_kotamadya']) ?></td>
                                                <td><?= htmlspecialchars($row['tx_telp']) ?></td>
                                                <td class="text-center"><?= htmlspecialchars($row['tx_tinggi_lokasi']) ?></td>
                                                <td class="text-center"><?= htmlspecialchars($row['tx_tinggi_gedung']) ?></td>
                                                <td class="text-center"><?= htmlspecialchars($row['tx_tinggi_menara']) ?> m</td>

                                                <td class="fw-semibold"><?= htmlspecialchars($row['tx_merk']) ?></td>
                                                <td><?= htmlspecialchars($row['tx_type']) ?></td>
                                                <td class="font-monospace fs-11 text-muted"><?= htmlspecialchars($row['tx_serial']) ?></td>
                                                <td><?= htmlspecialchars($row['tx_negara']) ?></td>
                                                <td class="text-center"><?= htmlspecialchars($row['tx_tahun']) ?></td>
                                                <td class="text-center"><span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25"><?= htmlspecialchars($row['tx_freq_isr']) ?> MHz</span></td>
                                                <td class="font-monospace fs-11"><?= htmlspecialchars($row['tx_kelas_emisi']) ?></td>
                                                <td class="text-center"><?= htmlspecialchars($row['tx_bandwidth']) ?></td>
                                                <td class="text-center"><?= htmlspecialchars($row['tx_kedalaman_modulasi']) ?></td>
                                                <td class="text-center"><?= htmlspecialchars($row['tx_max_power']) ?></td>

                                                <td><?= htmlspecialchars($row['antena_jenis']) ?></td>
                                                <td><?= htmlspecialchars($row['antena_polarisasi']) ?></td>
                                                <td class="text-center"><?= htmlspecialchars($row['antena_elemen']) ?> Bay</td>
                                                <td class="text-center"><?= htmlspecialchars($row['antena_gain']) ?> dBd</td>
                                                <td><?= htmlspecialchars($row['antena_beam']) ?></td>
                                                <td><?= htmlspecialchars($row['kabel_jenis']) ?></td>
                                                <td><small class="font-monospace fs-11"><?= htmlspecialchars($row['kabel_type']) ?></small></td>
                                                <td class="text-center"><?= htmlspecialchars($row['kabel_panjang']) ?> m</td>

                                                <td class="text-center font-monospace"><?= htmlspecialchars($row['kanal']) ?></td>
                                                <td class="text-center"><span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 fw-bold"><?= htmlspecialchars($row['freq_ukur']) ?> MHz</span></td>
                                                <td class="text-center"><?= htmlspecialchars($row['pergeseran']) ?></td>
                                                <td class="text-center"><?= htmlspecialchars($row['level']) ?> dBm</td>
                                                <td class="text-center"><?= htmlspecialchars($row['bandwidth']) ?></td>
                                                <td class="text-center fw-semibold"><?= htmlspecialchars($row['field_strength']) ?> dBµV/m</td>
                                                <td class="text-center"><?= htmlspecialchars($row['daya_tx']) ?> W</td>
                                                <td class="text-center"><?= htmlspecialchars($row['kedalaman_modulasi']) ?></td>
                                                <td class="text-center">
                                                    <?php if ($deviasiVal !== null && $deviasiVal > 75): ?>
                                                        <span class="badge bg-danger text-white"><?= htmlspecialchars($row['deviasi']) ?> kHz</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-light text-dark border"><?= htmlspecialchars($row['deviasi']) ?> kHz</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-center"><?= htmlspecialchars($row['erp']) ?></td>
                                                <td class="text-center"><?= htmlspecialchars($row['output_max']) ?></td>

                                                <td class="text-center font-monospace fs-11"><?= htmlspecialchars($row['h1_freq']) ?></td>
                                                <td class="text-center"><?= htmlspecialchars($row['h1_level']) ?> dBc</td>
                                                <td class="text-center font-monospace fs-11"><?= htmlspecialchars($row['h2_freq']) ?></td>
                                                <td class="text-center"><?= htmlspecialchars($row['h2_level']) ?> dBc</td>
                                                <td class="text-center font-monospace fs-11"><?= htmlspecialchars($row['h3_freq']) ?></td>
                                                <td class="text-center"><?= htmlspecialchars($row['h3_level']) ?> dBc</td>

                                                <td class="font-monospace fs-11"><?= htmlspecialchars($row['aktual_lng']) ?></td>
                                                <td class="font-monospace fs-11"><?= htmlspecialchars($row['aktual_lat']) ?></td>
                                                <td><small class="text-muted text-truncate d-inline-block" style="max-width: 180px;" title="<?= htmlspecialchars($row['aktual_alamat']) ?>"><?= htmlspecialchars($row['aktual_alamat']) ?></small></td>
                                                <td class="text-center"><?= htmlspecialchars($row['stl']) ?></td>
                                                <td><span class="badge bg-light text-muted border fs-10 font-monospace"><?= htmlspecialchars($row['spt_no']) ?></span></td>
                                                <td><?= htmlspecialchars($row['spt_tgl']) ?></td>
                                                <td><?= htmlspecialchars($row['jenis_sbk']) ?></td>
                                                <td><?= htmlspecialchars($row['ukur_kecamatan']) ?></td>
                                                <td><small class="text-truncate d-inline-block" style="max-width: 160px;" title="<?= htmlspecialchars($row['ukur_jalan']) ?>"><?= htmlspecialchars($row['ukur_jalan']) ?></small></td>
                                                <td class="font-monospace fs-11"><?= htmlspecialchars($row['ukur_lat']) ?></td>
                                                <td class="font-monospace fs-11"><?= htmlspecialchars($row['ukur_lng']) ?></td>

                                                <td><span class="badge bg-dark text-white fs-10"><?= htmlspecialchars($row['alat_merk']) ?></span></td>
                                                <td><span class="badge bg-light text-dark border font-monospace fs-10"><?= htmlspecialchars($row['alat_tipe']) ?></span></td>
                                                <td>
                                                    <?php if ($isCompliant): ?>
                                                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1 fs-11">
                                                            <i class="fa fa-check-circle me-1"></i> Sesuai ISR
                                                        </span>
                                                    <?php elseif ($isOffAir): ?>
                                                        <span class="badge bg-warning bg-opacity-10 text-dark border border-warning border-opacity-50 px-2 py-1 fs-11">
                                                            <i class="fa fa-power-off text-muted me-1"></i> Off Air / Tidak Aktif
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="badge bg-secondary bg-opacity-10 text-secondary border px-2 py-1 fs-11">
                                                            <?= htmlspecialchars($row['status']) ?>
                                                        </span>
                                                    <?php endif; ?>
                                                </td>

                                                <td class="text-center">
                                                    <div class="d-flex justify-content-center gap-1">
                                                        <a href="report_detail.php?id=<?= $row['report_id'] ?>" class="btn btn-primary btn-xs sharp" title="Lihat Detail Lengkap &amp; Berita Acara">
                                                            <i class="fa fa-eye"></i>
                                                        </a>
                                                        <a href="export.php?id=<?= $row['report_id'] ?>" class="btn btn-outline-secondary btn-xs sharp" title="Ekspor Excel">
                                                            <i class="fa fa-file-excel"></i>
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="73" class="text-center py-5 text-muted">
                                                <i class="fa fa-inbox fs-32 d-block mb-2 text-muted opacity-50"></i>
                                                Belum ada data pengukuran Radio FM yang tersimpan untuk TA <?= (int)$selectedYear ?>. Silakan isi formulir di tab Input Laporan.
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
