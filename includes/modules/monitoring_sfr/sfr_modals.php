<div class="modal fade" id="modalUploadNewRol" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-success text-white p-3">
                <div class="d-flex align-items-center">
                    <i class="fa-solid fa-cloud-arrow-up fs-20 me-2.5"></i>
                    <div>
                        <h5 class="modal-title fw-bold text-white mb-0">Upload Berkas ROL (Peta &amp; Rekap)</h5>
                        <small class="text-white-50 fs-11">Mendukung Export ROL 24 Kolom (.xlsx / .csv) &amp; Workbook Rekap PK</small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="monitoring_spektrum.php?year=<?= (int)$selectedYear ?>&tab=newrol" method="POST" enctype="multipart/form-data" onsubmit="const b=this.querySelector('button[type=submit]'); if(b){b.disabled=true; b.innerHTML='<i class=\'fa-solid fa-spinner fa-spin me-1\'></i> Memproses Berkas ROL...';}">
                <input type="hidden" name="action" value="upload_new_rol">
                <div class="modal-body p-4 fs-12">
                    <div class="alert alert-info border p-2.5 mb-3 fs-11">
                        <i class="fa-solid fa-circle-info me-1"></i>
                        Unggah file hasil export <strong>ROL 24 Kolom (.xlsx / .csv)</strong> setiap awal bulan untuk <strong>merekap otomatis</strong> 5 Kartu Capaian PK bulanan (ISRMon, OCC 15 Pita, IDEN, &amp; PK Obsmon), memperbarui <strong>Peta Sebaran Monitoring SFR UPT</strong>, serta <strong>Tabel Rekap ROL</strong>.
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold mb-1">Mode Pembaruan Data Peta ROL:</label>
                        <select name="import_mode" class="form-select form-select-sm no-bootstrap-select sfr-select">
                            <option value="replace_year" selected>Ganti Data Tahun <?= (int)$selectedYear ?> (Replace Tahun Ini)</option>
                            <option value="append">Tambahkan ke Data Peta Existing (Append)</option>
                            <option value="replace_all">Reset &amp; Ganti Seluruh Data Peta ROL</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold mb-1">Jenis Kegiatan / Stasiun:</label>
                        <select name="station_type_override" class="form-select form-select-sm no-bootstrap-select sfr-select">
                            <option value="auto" selected>Otomatis dari Kolom Jenis Stasiun pada Berkas ROL</option>
                            <option value="Jinjing">Pemantauan SBK (Jinjing)</option>
                            <option value="Bergerak">Rutin Bergerak (MUMF)</option>
                            <option value="Transportable">Rutin Transportable</option>
                        </select>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-bold mb-1">Periode Bulan:</label>
                            <select name="rol_month" class="form-select form-select-sm no-bootstrap-select sfr-select">
                                <?php 
                                $monthsIndo = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
                                $defaultRolMonthName = $monthsIndo[max(0, min(11, (int)date('n') - 1))];
                                foreach ($monthsIndo as $m): ?>
                                    <option value="<?= $m ?>" <?= ($m === $defaultRolMonthName) ? 'selected' : '' ?>><?= $m ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-bold mb-1">Tahun:</label>
                            <input type="number" name="rol_year" class="form-control form-control-sm" value="<?= (int)$selectedYear ?>">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold mb-1">Pilih Berkas ROL (.xlsx / .csv) <span class="text-danger">*</span>:</label>
                        <input type="file" name="new_rol_file" class="form-control" accept=".xlsx,.xls,.csv" required>
                    </div>

                    <div class="mb-2">
                        <label class="form-label fw-bold mb-1">Catatan (Opsional):</label>
                        <textarea name="notes" class="form-control form-control-sm" rows="2" placeholder="Contoh: Export ROL Monitoring SFR Kaltim TA <?= (int)$selectedYear ?>"></textarea>
                    </div>
                </div>
                <div class="modal-footer p-2.5 bg-light d-flex justify-content-between">
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success btn-sm rounded-pill px-4 fw-bold">
                        <i class="fa-solid fa-upload me-1"></i> Unggah &amp; Perbarui Peta ROL
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ============================================================ -->
<!-- MODAL UPLOAD / UPDATE DATABASE SIMS (PORTAL SIMS DIT. LAYANAN) -->
<!-- ============================================================ -->
<div class="modal fade" id="modalUploadSims" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-primary text-white p-3">
                <div class="d-flex align-items-center">
                    <i class="fa-solid fa-database fs-20 me-2.5"></i>
                    <div>
                        <h5 class="modal-title fw-bold text-white mb-0">Update Database SIMS (Portal SIMS Direktorat Layanan)</h5>
                        <small class="text-white-50 fs-11">Unggah berkas Excel (.xlsx) atau CSV (.csv) unduhan resmi Portal SIMS untuk memperbarui seluruh titik peta ISR</small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="monitoring_spektrum.php?year=<?= (int)$selectedYear ?>&tab=map" method="POST" enctype="multipart/form-data" id="formUploadSimsDb">
                <input type="hidden" name="action" value="upload_sims_db">
                <div class="modal-body p-4 fs-12">
                    <div class="alert alert-info border p-2.5 mb-3 fs-11.5">
                        <i class="fa-solid fa-circle-info me-1"></i>
                        <strong>Pembaruan Berkala SIMS:</strong> Berkas hasil unduhan Portal SIMS (berisi kolom standar <code>CLNT_NAME</code>, <code>STATUS_SIMF</code>, <code>SERVICE</code>, <code>FREQ</code>, <code>SID_LAT</code>, <code>SID_LONG</code>, <code>CITY</code>, <code>CURR_LIC_NUM</code>, <code>TGL_QUERY</code>) akan langsung menggantikan database SIMS aktif dan otomatis disinkronkan dengan daftar <strong>Target ISR</strong>.
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold mb-1">Pilih Berkas Database SIMS (.xlsx / .csv) <span class="text-danger">*</span>:</label>
                        <input type="file" name="sims_db_file" id="simsDbFileInput" class="form-control" accept=".xlsx,.csv" required>
                        <div class="form-text fs-11">Mendukung berkas besar hingga 40 MB (17.000+ baris). Proses impor streaming memakan waktu &plusmn;20&ndash;50 detik.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold mb-1">Catatan Pembaruan (Opsional):</label>
                        <input type="text" name="sims_notes" class="form-control form-control-sm" placeholder="Contoh: Update rutin Portal SIMS Kaltim tanggal <?= date('d M Y') ?>">
                    </div>

                    <?php $simsHistory = $simsSummary['history'] ?? []; ?>
                    <?php if (!empty($simsHistory)): ?>
                        <div class="mt-3 pt-3 border-top">
                            <h6 class="fw-bold fs-12 mb-2"><i class="fa-solid fa-clock-rotate-left text-primary me-1"></i> Riwayat Pembaruan Database SIMS Terakhir</h6>
                            <div class="table-responsive" style="max-height: 200px; overflow-y: auto;">
                                <table class="table table-sm table-hover align-middle mb-0 fs-11">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Waktu Impor</th>
                                            <th>Nama Berkas</th>
                                            <th>TGL_QUERY</th>
                                            <th class="text-end">Total ISR</th>
                                            <th class="text-end">Situs</th>
                                            <th class="text-end">Target Cocok</th>
                                            <th>Petugas</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($simsHistory as $h): ?>
                                            <tr>
                                                <td class="text-nowrap font-monospace"><?= htmlspecialchars(date('d/m/Y H:i', strtotime($h['imported_at']))) ?></td>
                                                <td class="text-truncate" style="max-width:170px;" title="<?= htmlspecialchars($h['filename']) ?>"><?= htmlspecialchars($h['filename']) ?></td>
                                                <td class="font-monospace fw-bold text-primary"><?= htmlspecialchars($h['tgl_query'] ?: '-') ?></td>
                                                <td class="text-end font-monospace fw-bold"><?= number_format((int)$h['total_rows']) ?></td>
                                                <td class="text-end font-monospace"><?= number_format((int)$h['distinct_sites']) ?></td>
                                                <td class="text-end font-monospace text-success fw-bold"><?= number_format((int)$h['target_matched']) ?></td>
                                                <td><?= htmlspecialchars($h['uploaded_by'] ?: '-') ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer p-2.5 bg-light d-flex justify-content-between">
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" id="btnSubmitSimsDb" class="btn btn-primary btn-sm rounded-pill px-4 fw-bold">
                        <i class="fa-solid fa-cloud-arrow-up me-1"></i> Unggah &amp; Perbarui Database SIMS
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ============================================================ -->
<!-- MODAL UPLOAD / UPDATE DATASET TARGET ISR TERMONITOR          -->
<!-- ============================================================ -->
<div class="modal fade" id="modalUploadTargetIsr" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-primary text-white p-3">
                <div class="d-flex align-items-center">
                    <i class="fa-solid fa-bullseye fs-20 me-2.5"></i>
                    <div>
                        <h5 class="modal-title fw-bold text-white mb-0">Update Data Target ISR Termonitor</h5>
                        <small class="text-white-50 fs-11">Kolom: Kab/Kota, Dinas, Client, Termonitor (v/x), Freq, Freq Pair</small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="upload_target_isr">
                <div class="modal-body p-4 fs-12">
                    <div class="alert alert-info border p-2.5 mb-3 fs-11">
                        <i class="fa-solid fa-info-circle me-1"></i> Berkas Excel (<code>.xlsx</code>) atau CSV (<code>.csv</code>) akan menggantikan daftar Target ISR Termonitor di sistem secara instan.
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-bold mb-1">Pilih Berkas Target Monitoring ISR <span class="text-danger">*</span>:</label>
                        <input type="file" name="target_isr_file" class="form-control" accept=".xlsx,.xls,.csv" required>
                    </div>
                </div>
                <div class="modal-footer p-2.5 bg-light d-flex justify-content-between">
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm rounded-pill px-4 fw-bold">
                        <i class="fa-solid fa-upload me-1"></i> Impor Target ISR
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ============================================================ -->
<!-- MODAL DETAIL & LEMBAR HASIL PENGUKURAN SPEKTRUM               -->
<!-- ============================================================ -->
<div class="modal fade" id="sfrDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-primary text-white p-3">
                <div class="d-flex align-items-center">
                    <div class="rounded-circle bg-white text-primary p-2 me-2.5 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                        <i class="fa-solid fa-tower-broadcast fs-16"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold text-white mb-0" id="modalSfrTitle">Detail Pengukuran SFR</h5>
                        <small class="text-white-50 fs-11" id="modalSfrCode">Kode: MON-SPF-2026-000</small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4" id="modalSfrBody"></div>
            <div class="modal-footer p-2 bg-light d-flex justify-content-between">
                <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">Tutup</button>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-bold" onclick="printSfrDetailReport()">
                        <i class="fa-solid fa-print me-1"></i> Cetak Lembar Ukur A4
                    </button>
                    <a href="#" id="modalBtnFullReport" class="btn btn-primary btn-sm rounded-pill px-3 fw-bold">
                        <i class="fa-solid fa-external-link me-1"></i> Buka Detail Lengkap
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ============================================================ -->
<!-- MODAL PRATINJAU DOKUMEN LAPORAN RESMI (NOTA DINAS & BUKU)     -->
<!-- ============================================================ -->
<div class="modal fade" id="modalPreviewReport" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-dark text-white p-3">
                <div class="d-flex align-items-center">
                    <i class="fa-solid fa-file-pdf fs-20 me-2.5 text-danger"></i>
                    <div>
                        <h5 class="modal-title fw-bold text-white mb-0" id="prevRepTitle">Pratinjau Dokumen Laporan Monitoring SFR</h5>
                        <small class="text-white-50 fs-11" id="prevRepMeta">Balmon Samarinda</small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 bg-light" id="prevRepBody">
                <!-- Dynamic Content Generated by JS -->
            </div>
            <div class="modal-footer p-2.5 bg-light d-flex justify-content-between">
                <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">Tutup</button>
                <a href="#" id="prevRepPrintLink" target="_blank" class="btn btn-primary btn-sm rounded-pill px-4 fw-bold">
                    <i class="fa-solid fa-print me-1.5"></i> Buka Tampilan Cetak A4 Penuh
                </a>
            </div>
        </div>
    </div>
</div>

<?php
$fboModalReportId = 0;
$fboModalReportList = $reports ?? [];
$fboModalInitialRows = [];
require_once __DIR__ . '/sfr_fbo_calculator_modal.php';
?>
