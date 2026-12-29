            <div class="tab-pane fade <?= ($activeTab === 'drafts') ? 'show active' : '' ?>" id="tab-drafts" role="tabpanel">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header border-0 pb-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <h5 class="fw-bold mb-0 fs-15 text-dark"><i class="fa-solid fa-file-invoice text-info me-1.5"></i> Antrian Draft Monitoring SFR</h5>
                        </div>
                        <a href="verification.php?status=draft" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-bold">
                            <i class="fa-solid fa-folder-open me-1"></i> Lihat Semua Draft Saya
                        </a>
                    </div>

                    <div class="card-body pt-1">
                        <?php if (empty($draftReports)): ?>
                            <div class="text-center py-5">
                                <div class="rounded-circle bg-light d-inline-flex p-4 mb-3 text-muted">
                                    <i class="fa-solid fa-folder-open fs-36"></i>
                                </div>
                                <h6 class="fw-bold text-dark mb-1">Tidak Ada Draft Pengukuran yang Tertunda</h6>
                                <p class="text-muted fs-12 mb-3">Seluruh hasil pengukuran SFR telah diajukan ke Menu Pelaporan atau belum ada draft baru yang diinput.</p>
                                <button type="button" onclick="switchSfrTab('form')" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                    <i class="fa-solid fa-plus me-1"></i> Buat Laporan Pengukuran Baru
                                </button>
                            </div>
                        <?php else: ?>
                            <!-- MOBILE CARD LIST (< 768px) -->
                            <div class="d-md-none d-flex flex-column gap-2">
                                <?php foreach ($draftReports as $drp):
                                    $drpTech = json_decode($drp['technical_data'], true) ?? [];
                                    $drpNamaKeg = trim((string)($drpTech['activity_name'] ?? '')) ?: $drp['target_name'];
                                    $drpSptNo = trim((string)($drpTech['spt_number'] ?? ''));
                                    if ($drpSptNo === '' && !empty($drpTech['spt_numbers']) && is_array($drpTech['spt_numbers'])) {
                                        $drpSptNo = implode(', ', $drpTech['spt_numbers']);
                                    }
                                    $drpMulai = !empty($drpTech['start_date']) ? date('d M Y', strtotime($drpTech['start_date'])) : (!empty($drp['date_monitored']) ? date('d M Y', strtotime($drp['date_monitored'])) : '-');
                                    $drpSelesai = !empty($drpTech['end_date']) ? date('d M Y', strtotime($drpTech['end_date'])) : $drpMulai;
                                    $drpKabKota = trim((string)($drpTech['kab_kota'] ?? '')) ?: ($drp['location'] ?: '-');
                                    $drpTglInput = !empty($drp['created_at']) ? date('d M Y', strtotime($drp['created_at'])) : '-';
                                    $drpStMap = ['verified' => ['bg-success','Disahkan'], 'verified_katim' => ['bg-info','Acc Katim'], 'submitted' => ['bg-warning text-dark','Menunggu'], 'draft' => ['bg-secondary','Draft']];
                                    $drpSt = $drpStMap[$drp['status'] ?? 'draft'] ?? ['bg-secondary', ucfirst((string)($drp['status'] ?? 'Draft'))];
                                ?>
                                    <a href="report_detail.php?id=<?= (int)$drp['id'] ?>" class="d-block p-2.5 rounded-3 border bg-light bg-opacity-50 text-decoration-none">
                                        <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                                            <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 font-monospace fs-10.5 px-2 py-0.5">
                                                <?= htmlspecialchars($drp['report_code']) ?>
                                            </span>
                                            <span class="badge <?= $drpSt[0] ?> rounded-pill fs-10"><?= htmlspecialchars($drpSt[1]) ?></span>
                                        </div>
                                        <div class="fw-bold text-dark fs-12.5 lh-sm mb-1"><?= htmlspecialchars($drpNamaKeg) ?></div>
                                        <div class="fs-11 text-muted mb-1">
                                            <span class="fw-semibold text-primary font-monospace">SPT: <?= htmlspecialchars($drpSptNo ?: '-') ?></span>
                                            <span> &bull; <?= htmlspecialchars($drpKabKota) ?></span>
                                        </div>
                                        <div class="d-flex flex-wrap justify-content-between gap-1 fs-10.5 text-muted">
                                            <span>Pelaksanaan: <?= htmlspecialchars($drpMulai) ?> – <?= htmlspecialchars($drpSelesai) ?></span>
                                            <span>Input: <?= htmlspecialchars($drpTglInput) ?></span>
                                        </div>
                                    </a>
                                <?php endforeach; ?>
                            </div>

                            <!-- DESKTOP TABLE (>= 768px) -->
                            <div class="table-responsive d-none d-md-block">
                                <table class="table table-hover align-middle mb-0 fs-12">
                                    <thead class="fs-11 text-uppercase text-muted" style="background: #F8FAFC;">
                                        <tr>
                                            <th class="ps-3 py-2.5">Kode</th>
                                            <th class="py-2.5">Nama Kegiatan</th>
                                            <th class="py-2.5">Nomor SPT</th>
                                            <th class="py-2.5">Tanggal Mulai</th>
                                            <th class="py-2.5">Tanggal Selesai</th>
                                            <th class="py-2.5">Kab/Kota</th>
                                            <th class="py-2.5">Tanggal Input</th>
                                            <th class="pe-3 py-2.5 text-center">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody class="fs-12.5">
                                        <?php foreach ($draftReports as $drp): 
                                            $drpTech = json_decode($drp['technical_data'], true) ?? [];
                                            $drpNamaKeg = trim((string)($drpTech['activity_name'] ?? '')) ?: $drp['target_name'];
                                            $drpSptNo = trim((string)($drpTech['spt_number'] ?? ''));
                                            if ($drpSptNo === '' && !empty($drpTech['spt_numbers']) && is_array($drpTech['spt_numbers'])) {
                                                $drpSptNo = implode(', ', $drpTech['spt_numbers']);
                                            }
                                            $drpMulai = !empty($drpTech['start_date']) ? date('d M Y', strtotime($drpTech['start_date'])) : (!empty($drp['date_monitored']) ? date('d M Y', strtotime($drp['date_monitored'])) : '-');
                                            $drpSelesai = !empty($drpTech['end_date']) ? date('d M Y', strtotime($drpTech['end_date'])) : $drpMulai;
                                            $drpKabKota = trim((string)($drpTech['kab_kota'] ?? '')) ?: ($drp['location'] ?: '-');
                                            $drpTglInput = !empty($drp['created_at']) ? date('d M Y', strtotime($drp['created_at'])) : '-';
                                            $drpStMap = ['verified' => ['bg-success','Disahkan'], 'verified_katim' => ['bg-info','Acc Katim'], 'submitted' => ['bg-warning text-dark','Menunggu'], 'draft' => ['bg-secondary','Draft']];
                                            $drpSt = $drpStMap[$drp['status'] ?? 'draft'] ?? ['bg-secondary', ucfirst((string)($drp['status'] ?? 'Draft'))];
                                        ?>
                                            <tr>
                                                <td class="ps-3 py-2.5 text-nowrap">
                                                    <a href="report_detail.php?id=<?= (int)$drp['id'] ?>" class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 font-monospace fs-11 px-2 py-1 text-decoration-none">
                                                        <?= htmlspecialchars($drp['report_code']) ?>
                                                    </a>
                                                </td>
                                                <td class="py-2.5 fw-bold text-dark" style="min-width: 200px; white-space: normal;">
                                                    <a href="report_detail.php?id=<?= (int)$drp['id'] ?>" class="text-dark text-decoration-none">
                                                        <?= htmlspecialchars($drpNamaKeg) ?>
                                                    </a>
                                                </td>
                                                <td class="py-2.5 font-monospace text-primary fs-11.5"><?= htmlspecialchars($drpSptNo ?: '-') ?></td>
                                                <td class="py-2.5 text-nowrap fs-11.5"><?= htmlspecialchars($drpMulai) ?></td>
                                                <td class="py-2.5 text-nowrap fs-11.5"><?= htmlspecialchars($drpSelesai) ?></td>
                                                <td class="py-2.5 text-muted fs-11.5"><?= htmlspecialchars($drpKabKota) ?></td>
                                                <td class="py-2.5 text-muted text-nowrap fs-11.5"><?= htmlspecialchars($drpTglInput) ?></td>
                                                <td class="pe-3 py-2.5 text-center text-nowrap">
                                                    <span class="badge <?= $drpSt[0] ?> rounded-pill fs-10.5"><?= htmlspecialchars($drpSt[1]) ?></span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- DAFTAR PELAPORAN RESMI MONITORING SFR (FORMAT TEMPLATE BALMON SAMARINDA) -->
                <div class="card border-0 shadow-sm rounded-3 mt-3">
                    <div class="card-header border-0 pb-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <h5 class="fw-bold mb-0 fs-15 text-dark">
                                <i class="fa-solid fa-file-word text-primary me-1.5"></i> Pelaporan Monitoring SFR
                            </h5>
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <button type="button" class="btn btn-success btn-sm rounded-pill px-3 fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#modalSfrFboCalculator">
                                <i class="fa-solid fa-calculator me-1"></i> Kalkulator FBO 15 Pita (CSV / SMSN)
                            </button>
                            <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-1 fs-11 font-monospace fw-bold"><?= count($reports) ?> Laporan</span>
                        </div>
                    </div>
                    <div class="card-body pt-1">
                        <?php if (empty($reports)): ?>
                            <div class="text-center text-muted py-4 fs-12">Belum ada laporan Monitoring SFR untuk TA <?= (int)$selectedYear ?>.</div>
                        <?php else: ?>
                            <!-- MOBILE CARD LIST (< 768px) -->
                            <div class="d-md-none d-flex flex-column gap-2">
                                <?php foreach ($reports as $rp):
                                    $rpTech = json_decode($rp['technical_data'] ?? '', true) ?? [];
                                    $rpNamaKeg = trim((string)($rpTech['activity_name'] ?? '')) ?: $rp['target_name'];
                                    $rpSptNo = trim((string)($rpTech['spt_number'] ?? ''));
                                    if ($rpSptNo === '' && !empty($rpTech['spt_numbers']) && is_array($rpTech['spt_numbers'])) {
                                        $rpSptNo = implode(', ', $rpTech['spt_numbers']);
                                    }
                                    $rpMulai = !empty($rpTech['start_date']) ? date('d M Y', strtotime($rpTech['start_date'])) : (!empty($rp['date_monitored']) ? date('d M Y', strtotime($rp['date_monitored'])) : '-');
                                    $rpSelesai = !empty($rpTech['end_date']) ? date('d M Y', strtotime($rpTech['end_date'])) : $rpMulai;
                                    $rpKabKota = trim((string)($rpTech['kab_kota'] ?? '')) ?: ($rp['location'] ?: '-');
                                    $rpTglInput = !empty($rp['created_at']) ? date('d M Y', strtotime($rp['created_at'])) : '-';
                                    $stMap = ['verified' => ['bg-success','Disahkan'], 'verified_katim' => ['bg-info','Acc Katim'], 'submitted' => ['bg-warning text-dark','Menunggu'], 'draft' => ['bg-secondary','Draft']];
                                    $stInfo = $stMap[$rp['status']] ?? ['bg-light text-dark', $rp['status']];
                                ?>
                                    <div class="p-2.5 rounded-3 border bg-light bg-opacity-50">
                                        <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                                            <a href="report_detail.php?id=<?= (int)$rp['id'] ?>" class="badge bg-primary-subtle text-primary font-monospace fw-bold fs-10.5 text-decoration-none"><?= htmlspecialchars($rp['report_code']) ?></a>
                                            <span class="badge <?= $stInfo[0] ?> rounded-pill fs-10"><?= $stInfo[1] ?></span>
                                        </div>
                                        <div class="fw-bold text-dark fs-12.5 lh-sm mb-1">
                                            <a href="report_detail.php?id=<?= (int)$rp['id'] ?>" class="text-dark text-decoration-none"><?= htmlspecialchars($rpNamaKeg) ?></a>
                                        </div>
                                        <div class="fs-11 text-muted mb-1">
                                            <span class="fw-semibold text-primary font-monospace">SPT: <?= htmlspecialchars($rpSptNo ?: '-') ?></span>
                                            <span> &bull; <?= htmlspecialchars($rpKabKota) ?></span>
                                        </div>
                                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 fs-10.5 text-muted">
                                            <div>
                                                <div>Pelaksanaan: <?= htmlspecialchars($rpMulai) ?> – <?= htmlspecialchars($rpSelesai) ?></div>
                                                <div>Input: <?= htmlspecialchars($rpTglInput) ?></div>
                                            </div>
                                            <div class="btn-group">
                                                <button type="button" class="btn btn-xs btn-outline-primary rounded-pill px-2.5 py-1 dropdown-toggle fw-semibold" data-bs-toggle="dropdown" aria-expanded="false">
                                                    <i class="fa-solid fa-download me-1"></i> Unduh
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-3 p-1.5 fs-11.5" style="min-width:230px;">
                                                    <li><a class="dropdown-item rounded-2 py-1" href="api/export_sfr_official.php?id=<?= (int)$rp['id'] ?>&doc=nota_kabalmon"><i class="fa-solid fa-file-word text-primary me-1.5"></i>1. ND Kabalmon (.docx)</a></li>
                                                    <li><a class="dropdown-item rounded-2 py-1" href="api/export_sfr_official.php?id=<?= (int)$rp['id'] ?>&doc=nota_katim"><i class="fa-solid fa-file-word text-primary me-1.5"></i>2. ND Katim (.docx)</a></li>
                                                    <li><a class="dropdown-item rounded-2 py-1" href="api/export_sfr_official.php?id=<?= (int)$rp['id'] ?>&doc=laporan"><i class="fa-solid fa-file-word text-primary me-1.5"></i>3. Laporan 15 Pita (.docx)</a></li>
                                                    <li><hr class="dropdown-divider my-1"></li>
                                                    <li><a class="dropdown-item rounded-2 py-1" href="api/export_sfr_official.php?id=<?= (int)$rp['id'] ?>&doc=analisa_okupansi"><i class="fa-solid fa-file-excel text-success me-1.5"></i>4. Analisa Okupansi (.xlsx)</a></li>
                                                    <li><a class="dropdown-item rounded-2 py-1" href="api/export_sfr_official.php?id=<?= (int)$rp['id'] ?>&doc=lampiran_rol"><i class="fa-solid fa-file-excel text-success me-1.5"></i>5. Lampiran ROL 15 Pita (.xlsx)</a></li>
                                                    <li><hr class="dropdown-divider my-1"></li>
                                                    <li><a class="dropdown-item rounded-2 py-1" href="print_sfr_bundle.php?id=<?= (int)$rp['id'] ?>&doc=all" target="_blank"><i class="fa-solid fa-print text-danger me-1.5"></i>Cetak Bundel PDF</a></li>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <!-- DESKTOP TABLE (>= 768px) -->
                            <div class="table-responsive d-none d-md-block">
                                <table class="table table-hover align-middle mb-0 fs-12">
                                    <thead class="fs-11 text-uppercase text-muted" style="background: #F8FAFC;">
                                        <tr>
                                            <th class="ps-3 py-2">Kode</th>
                                            <th class="py-2">Nama Kegiatan</th>
                                            <th class="py-2">Nomor SPT</th>
                                            <th class="py-2">Tanggal Mulai</th>
                                            <th class="py-2">Tanggal Selesai</th>
                                            <th class="py-2">Kab/Kota</th>
                                            <th class="py-2">Tanggal Input</th>
                                            <th class="py-2 text-center">Status</th>
                                            <th class="text-end pe-3 py-2">Unduh</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($reports as $rp):
                                            $rpTech = json_decode($rp['technical_data'] ?? '', true) ?? [];
                                            $rpNamaKeg = trim((string)($rpTech['activity_name'] ?? '')) ?: $rp['target_name'];
                                            $rpSptNo = trim((string)($rpTech['spt_number'] ?? ''));
                                            if ($rpSptNo === '' && !empty($rpTech['spt_numbers']) && is_array($rpTech['spt_numbers'])) {
                                                $rpSptNo = implode(', ', $rpTech['spt_numbers']);
                                            }
                                            $rpMulai = !empty($rpTech['start_date']) ? date('d M Y', strtotime($rpTech['start_date'])) : (!empty($rp['date_monitored']) ? date('d M Y', strtotime($rp['date_monitored'])) : '-');
                                            $rpSelesai = !empty($rpTech['end_date']) ? date('d M Y', strtotime($rpTech['end_date'])) : $rpMulai;
                                            $rpKabKota = trim((string)($rpTech['kab_kota'] ?? '')) ?: ($rp['location'] ?: '-');
                                            $rpTglInput = !empty($rp['created_at']) ? date('d M Y', strtotime($rp['created_at'])) : '-';
                                            $stMap = ['verified' => ['bg-success','Disahkan'], 'verified_katim' => ['bg-info','Acc Katim'], 'submitted' => ['bg-warning text-dark','Menunggu'], 'draft' => ['bg-secondary','Draft']];
                                            $stInfo = $stMap[$rp['status']] ?? ['bg-light text-dark', $rp['status']];
                                        ?>
                                            <tr>
                                                <td class="ps-3 py-2 text-nowrap">
                                                    <a href="report_detail.php?id=<?= (int)$rp['id'] ?>" class="badge bg-primary-subtle text-primary font-monospace fw-bold text-decoration-none"><?= htmlspecialchars($rp['report_code']) ?></a>
                                                </td>
                                                <td class="py-2 fw-bold text-dark" style="min-width: 200px; white-space: normal;">
                                                    <a href="report_detail.php?id=<?= (int)$rp['id'] ?>" class="text-dark text-decoration-none"><?= htmlspecialchars($rpNamaKeg) ?></a>
                                                </td>
                                                <td class="py-2 font-monospace text-primary fs-11.5"><?= htmlspecialchars($rpSptNo ?: '-') ?></td>
                                                <td class="py-2 text-nowrap fs-11.5"><?= htmlspecialchars($rpMulai) ?></td>
                                                <td class="py-2 text-nowrap fs-11.5"><?= htmlspecialchars($rpSelesai) ?></td>
                                                <td class="py-2 text-muted fs-11.5"><?= htmlspecialchars($rpKabKota) ?></td>
                                                <td class="py-2 text-muted text-nowrap fs-11.5"><?= htmlspecialchars($rpTglInput) ?></td>
                                                <td class="py-2 text-center text-nowrap">
                                                    <span class="badge <?= $stInfo[0] ?> rounded-pill fs-10"><?= $stInfo[1] ?></span>
                                                </td>
                                                <td class="text-end pe-3 py-2 text-nowrap">
                                                    <div class="btn-group">
                                                        <button type="button" class="btn btn-xs btn-outline-primary rounded-pill px-2.5 py-1 dropdown-toggle fw-semibold" data-bs-toggle="dropdown" aria-expanded="false">
                                                            <i class="fa-solid fa-download me-1"></i> Unduh
                                                        </button>
                                                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-3 p-1.5 fs-11.5" style="min-width:240px;">
                                                            <li><a class="dropdown-item rounded-2 py-1" href="api/export_sfr_official.php?id=<?= (int)$rp['id'] ?>&doc=nota_kabalmon"><i class="fa-solid fa-file-word text-primary me-1.5"></i>1. ND Kabalmon (.docx)</a></li>
                                                            <li><a class="dropdown-item rounded-2 py-1" href="api/export_sfr_official.php?id=<?= (int)$rp['id'] ?>&doc=nota_katim"><i class="fa-solid fa-file-word text-primary me-1.5"></i>2. ND Katim (.docx)</a></li>
                                                            <li><a class="dropdown-item rounded-2 py-1" href="api/export_sfr_official.php?id=<?= (int)$rp['id'] ?>&doc=laporan"><i class="fa-solid fa-file-word text-primary me-1.5"></i>3. Laporan 15 Pita (.docx)</a></li>
                                                            <li><hr class="dropdown-divider my-1"></li>
                                                            <li><a class="dropdown-item rounded-2 py-1" href="api/export_sfr_official.php?id=<?= (int)$rp['id'] ?>&doc=analisa_okupansi"><i class="fa-solid fa-file-excel text-success me-1.5"></i>4. Analisa Okupansi (.xlsx)</a></li>
                                                            <li><a class="dropdown-item rounded-2 py-1" href="api/export_sfr_official.php?id=<?= (int)$rp['id'] ?>&doc=lampiran_rol"><i class="fa-solid fa-file-excel text-success me-1.5"></i>5. Lampiran ROL 15 Pita (.xlsx)</a></li>
                                                            <li><hr class="dropdown-divider my-1"></li>
                                                            <li><a class="dropdown-item rounded-2 py-1" href="print_sfr_bundle.php?id=<?= (int)$rp['id'] ?>&doc=all" target="_blank"><i class="fa-solid fa-print text-danger me-1.5"></i>Cetak Bundel PDF</a></li>
                                                        </ul>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- TAB 5: REKAP NEW ROL KAB/KOTA (BULANAN) & GRAFIK -->
            <div class="tab-pane fade <?= ($activeTab === 'newrol') ? 'show active' : '' ?>" id="tab-newrol" role="tabpanel">
                <div class="card border-0 shadow-sm rounded-3 mb-4">
                    <div class="card-header border-0 pb-2 d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <h5 class="fw-bold mb-0 fs-16 text-dark">
                                <i class="fa-solid fa-chart-line text-success me-1.5"></i> Dashboard New ROL - Capaian PK Monitoring
                            </h5>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <button type="button" class="btn btn-success btn-sm rounded-pill px-3 fw-bold shadow-sm" data-bs-toggle="modal" data-bs-target="#modalUploadNewRol">
                                <i class="fa-solid fa-file-arrow-up me-1.5"></i> Upload Data New ROL
                            </button>
                            <a href="api/download_template.php?type=pk1_sfr_xls" class="btn btn-outline-secondary btn-sm rounded-pill px-3" title="Unduh format tabel Excel">
                                <i class="fa-solid fa-file-excel text-success me-1"></i> Template Excel
                            </a>
                        </div>
                    </div>

                    <div class="card-body pt-1">
                        <!-- 1. CAPAIAN PK MONITORING (PROGRESS BAR 100% SCALE SESUAI GAMBAR 2) -->
                        <div class="bg-white p-3 rounded-3 border mb-3 shadow-none">
                            <div class="d-flex flex-wrap align-items-center gap-3">
                                <div class="fw-bold text-dark fs-13" style="min-width: 170px;">
                                    Capaian PK Monitoring
                                </div>
                                <div class="flex-grow-1" style="min-width: 300px;">
                                    <div class="d-flex justify-content-between text-muted fs-11 px-1 mb-1 font-monospace">
                                        <span>0%</span>
                                        <span>10%</span>
                                        <span>20%</span>
                                        <span>30%</span>
                                        <span>40%</span>
                                        <span>50%</span>
                                        <span>60%</span>
                                        <span>70%</span>
                                        <span>80%</span>
                                        <span>90%</span>
                                        <span>100%</span>
                                    </div>
                                    <div class="progress" style="height: 18px; border-radius: 4px; background-color: #E2E8F0;">
                                        <div class="progress-bar bg-primary font-monospace fw-bold fs-11" role="progressbar" style="width: 100%;" aria-valuenow="100" aria-valuemin="0" aria-valuemax="100">
                                            100
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 2. JUDUL REKAPITULASI EXCEL (SESUAI GAMBAR 1) -->
                        <div class="text-center py-2 mb-2">
                            <div class="fw-bold text-dark fs-14 text-uppercase">REKAPITULASI BULANAN CAPAIAN PK MONITORING PENGGUNAAN SFR</div>
                            <div class="fw-bold text-dark fs-14 text-uppercase">BALAI MONITOR SPEKTRUM FREKUENSI RADIO DAN INFRASTRUKTUR DIGITAL KELAS I SAMARINDA</div>
                            <div class="fw-bold text-muted fs-13 text-uppercase">TAHUN <?= date('Y') ?></div>
                        </div>

                        <!-- 3. TABEL 16 KOLOM WARNA-WARNI (SESUAI GAMBAR 1 & GAMBAR 2) -->
                        <div class="table-responsive mb-2 border rounded-2">
                            <table class="table table-bordered table-sm align-middle mb-0 table-newrol" id="tableNewRolDashboard">
                                <thead>
                                    <tr>
                                        <th class="th-green" style="min-width: 130px;">Kab/Kota</th>
                                        <th class="th-green" style="min-width: 75px;">ISRMON<br>Jumlah ISR</th>
                                        <th class="th-green" style="min-width: 75px;">ISRMON<br>Target</th>
                                        <th class="th-teal" style="min-width: 80px;">ISRMON<br>Termonitor</th>
                                        <th class="th-teal" style="min-width: 70px;">ISRMON<br>Capaian</th>
                                        <th class="th-blue" style="min-width: 70px;">Target Pita</th>
                                        <th class="th-blue" style="min-width: 75px;">OCC Target<br>Pita</th>
                                        <th class="th-darkblue" style="min-width: 70px;">OCC<br>Capaian</th>
                                        <th class="th-amber" style="min-width: 80px;">IDEN Jumlah<br>Termonitor</th>
                                        <th class="th-amber" style="min-width: 75px;">IDEN<br>Target</th>
                                        <th class="th-amber" style="min-width: 85px;">IDEN<br>Teridentifikasi</th>
                                        <th class="th-darkamber" style="min-width: 70px;">IDEN<br>Capaian</th>
                                        <th class="th-pink" style="min-width: 75px;">Perlu Tindak<br>Lanjut</th>
                                        <th class="th-pink" style="min-width: 75px;">Sudah Tindak<br>Lanjut</th>
                                        <th class="th-pink" style="min-width: 80px;">Capaian Tindak<br>Lanjut</th>
                                        <th class="th-green" style="min-width: 75px;">Capaian PK<br>Obs</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($newRolDashboardData as $idx => $r): ?>
                                        <tr class="rol-data-row" data-index="<?= $idx ?>">
                                            <td class="text-start fw-bold text-dark ps-2">
                                                <a href="javascript:void(0)" class="text-dark text-decoration-none d-inline-flex align-items-center gap-1" onclick="focusRolMapCity('<?= htmlspecialchars($r['kabupaten_kota'], ENT_QUOTES) ?>', true)" title="Lihat titik sebaran di Peta Monitoring UPT">
                                                    <i class="fa-solid fa-location-dot text-primary" style="font-size:10px;"></i>
                                                    <span><?= htmlspecialchars($r['kabupaten_kota']) ?></span>
                                                </a>
                                            </td>
                                            <td class="font-monospace"><?= number_format($r['isrmon_jumlah_isr']) ?></td>
                                            <td class="font-monospace"><?= number_format($r['isrmon_target']) ?></td>
                                            <td class="font-monospace"><?= number_format($r['isrmon_termonitor']) ?></td>
                                            <td class="font-monospace fw-bold"><?= $r['isrmon_capaian'] ?></td>
                                            <td class="font-monospace"><?= $r['target_pita'] ?></td>
                                            <td class="font-monospace"><?= $r['occ_target_pita'] ?></td>
                                            <td class="font-monospace fw-bold"><?= $r['occ_capaian'] ?></td>
                                            <td class="font-monospace"><?= number_format($r['iden_termonitor']) ?></td>
                                            <td class="font-monospace"><?= number_format($r['iden_target']) ?></td>
                                            <td class="font-monospace"><?= number_format($r['iden_teridentifikasi']) ?></td>
                                            <td class="font-monospace fw-bold"><?= $r['iden_capaian'] ?></td>
                                            <td class="font-monospace"><?= $r['perlu_tl'] ?></td>
                                            <td class="font-monospace">
                                                <?php if ((int)$r['perlu_tl'] > 0): ?>
                                                    <form method="POST" action="monitoring_spektrum.php?year=<?= (int)$selectedYear ?>&tab=newrol" class="d-inline">
                                                        <input type="hidden" name="action" value="toggle_rol_tl_city">
                                                        <input type="hidden" name="tl_city" value="<?= htmlspecialchars($r['kabupaten_kota']) ?>">
                                                        <input type="hidden" name="tl_done" value="<?= ((int)$r['sudah_tl'] >= (int)$r['perlu_tl']) ? 0 : 1 ?>">
                                                        <button type="submit" class="btn btn-xs p-0 border-0 bg-transparent font-monospace fw-bold <?= ((int)$r['sudah_tl'] >= (int)$r['perlu_tl']) ? 'text-success' : 'text-warning' ?>" title="Klik untuk ubah status Sudah Tindak Lanjut">
                                                            <?= (int)$r['sudah_tl'] ?> <i class="fa-solid <?= ((int)$r['sudah_tl'] >= (int)$r['perlu_tl']) ? 'fa-circle-check' : 'fa-clock' ?> ms-0.5" style="font-size:10px;"></i>
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <?= (int)$r['sudah_tl'] ?>
                                                <?php endif; ?>
                                            </td>
                                            <td class="font-monospace fw-bold"><?= $r['capaian_tl'] ?></td>
                                            <td class="font-monospace fw-bold"><?= $r['capaian_pk_obs'] ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot>
                                    <tr style="border-top: 2px solid #000;">
                                        <td class="text-start fw-bold text-dark ps-2" style="background: #F1F5F9;">TOTAL</td>
                                        <td class="font-monospace fw-bold" style="background: #F1F5F9;"><?= number_format($totJumlahIsr) ?></td>
                                        <td class="font-monospace fw-bold" style="background: #F1F5F9;"><?= number_format($totTargetIsr) ?></td>
                                        <td class="td-green-highlight font-monospace"><?= number_format($totTermonitor) ?></td>
                                        <td class="td-yellow-highlight font-monospace"><?= $totIsrCapaian ?></td>
                                        <td class="font-monospace" style="background: #F1F5F9;">-</td>
                                        <td class="font-monospace" style="background: #F1F5F9;">-</td>
                                        <td class="td-yellow-highlight font-monospace"><?= $totOccCapaian ?></td>
                                        <td class="td-green-highlight font-monospace"><?= number_format($totIdenTermonitor) ?></td>
                                        <td class="td-green-highlight font-monospace"><?= number_format($totIdenTarget) ?></td>
                                        <td class="td-green-highlight font-monospace"><?= number_format($totIdenTeridentifikasi) ?></td>
                                        <td class="td-yellow-highlight font-monospace"><?= $totIdenCapaian ?></td>
                                        <td class="font-monospace" style="background: #F1F5F9;"><?= $totPerluTl ?></td>
                                        <td class="font-monospace" style="background: #F1F5F9;"><?= $totSudahTl ?></td>
                                        <td class="font-monospace fw-bold" style="background: #F1F5F9;"><?= $totCapaianTl ?></td>
                                        <td class="td-orange-highlight font-monospace"><?= $totCapaianPkObs ?></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                        <!-- 4. KONTROL PAGINASI TABEL (SESUAI GAMBAR 2) -->
                        <div class="d-flex justify-content-between align-items-center flex-wrap px-2 py-1 mb-3">
                            <div id="rolPaginationNav" class="d-flex align-items-center flex-wrap gap-1 fs-12">
                                <!-- Populated dynamically by JS -->
                            </div>
                            <div class="d-flex align-items-center gap-1 text-muted fs-11">
                                <i class="fa-solid fa-sort-up text-muted"></i>
                                <i class="fa-solid fa-sort-down text-muted"></i>
                            </div>
                        </div>

                        <!-- 5. RUMUS CAPAIAN KINERJA (DINAMIS DARI DATA ROL) -->
                        <?php
                        $totalKabWilayah = max(1, count($newRolDashboardData));
                        $pkObsRealPct = round(($totCapaianPkObs / $totalKabWilayah) * 100, 1);
                        ?>
                        <div class="d-flex justify-content-center my-3">
                            <div class="px-4 py-2.5 bg-light rounded-3 border text-center shadow-none" style="font-family: 'Times New Roman', Times, serif;">
                                <div class="d-inline-flex align-items-center gap-2 fs-15">
                                    <div class="text-center d-inline-block">
                                        <div class="border-bottom border-dark pb-1 px-3 fst-italic">Jumlah Kabupaten Kota termonitor (<?= (int)$totCapaianPkObs ?>)</div>
                                        <div class="pt-1 px-3 fst-italic">Jumlah Kabupaten Kota Wilayah Kerja UPT (<?= (int)$totalKabWilayah ?>)</div>
                                    </div>
                                    <span class="fs-15">&times; 100% = <strong class="<?= $pkObsRealPct >= 100 ? 'text-success' : 'text-primary' ?> fs-18 fw-bold"><?= $pkObsRealPct ?>%</strong></span>
                                </div>
                            </div>
                        </div>

                        <!-- 6. WIDGET BAWAH BERDAMPINGAN: PETA GIS SEBARAN & DONUT CHART LEGALITAS (SESUAI GAMBAR 2) -->
                        <div class="row g-3 mt-1">
                            <!-- WIDGET KIRI: PETA GIS SEBARAN HASIL MONITORING UPT -->
                            <div class="col-lg-6">
                                <style>
                                    .rol-map-card {
                                        overflow: hidden;
                                        border-color: var(--mr-border, #E2E8F0) !important;
                                    }
                                    .rol-map-header {
                                        background: var(--mr-surface, #FFFFFF);
                                        border-bottom: 1px solid var(--mr-border, #E2E8F0);
                                        padding: 12px 16px;
                                        display: flex;
                                        justify-content: space-between;
                                        align-items: center;
                                        flex-wrap: wrap;
                                        gap: 8px;
                                    }
                                    .rol-map-toolbar {
                                        background: var(--mr-surface-inset, #F8FAFC);
                                        border-bottom: 1px solid var(--mr-border, #E2E8F0);
                                        padding: 11px 14px;
                                        display: flex;
                                        flex-direction: column;
                                        gap: 9px;
                                    }
                                    .rol-map-segbar {
                                        display: grid;
                                        grid-template-columns: repeat(3, minmax(0, 1fr));
                                        gap: 5px;
                                        padding: 4px;
                                        border-radius: 12px;
                                        background: #E9EFF7;
                                        border: 1px solid #DCE5F2;
                                    }
                                    .rol-map-segbtn {
                                        border: 1px solid transparent;
                                        background: transparent;
                                        color: #475569;
                                        font-size: 11.5px;
                                        font-weight: 700;
                                        padding: 7px 10px;
                                        border-radius: 9px;
                                        display: inline-flex;
                                        align-items: center;
                                        justify-content: center;
                                        gap: 6px;
                                        cursor: pointer;
                                        transition: all .16s ease;
                                        white-space: nowrap;
                                        min-width: 0;
                                    }
                                    .rol-map-segbtn:hover {
                                        color: #0F172A;
                                        background: rgba(255, 255, 255, 0.7);
                                    }
                                    .rol-map-segdot {
                                        width: 7px;
                                        height: 7px;
                                        border-radius: 50%;
                                        flex-shrink: 0;
                                        transition: background-color .16s ease;
                                    }
                                    .rol-map-segbtn.is-active {
                                        color: #FFFFFF;
                                        box-shadow: 0 3px 10px rgba(15, 23, 42, 0.16);
                                    }
                                    .rol-map-segbtn.is-active .rol-map-segdot {
                                        background: #FFFFFF !important;
                                    }
                                    .rol-map-segbtn.seg-sbk.is-active {
                                        background: #1D4ED8;
                                        box-shadow: 0 3px 10px rgba(29, 78, 216, 0.28);
                                    }
                                    .rol-map-segbtn.seg-bergerak.is-active {
                                        background: #059669;
                                        box-shadow: 0 3px 10px rgba(5, 150, 105, 0.28);
                                    }
                                    .rol-map-segbtn.seg-transpo.is-active {
                                        background: #7C3AED;
                                        box-shadow: 0 3px 10px rgba(124, 58, 237, 0.28);
                                    }
                                    .rol-map-ctrlbar {
                                        display: flex;
                                        align-items: center;
                                        gap: 8px;
                                    }
                                    .rol-map-ctrlbar .sfr-select {
                                        flex: 1 1 auto;
                                        min-width: 0;
                                        height: 34px !important;
                                    }
                                    .rol-map-actions {
                                        display: inline-flex;
                                        align-items: center;
                                        gap: 6px;
                                        flex-shrink: 0;
                                    }
                                    .rol-map-btn {
                                        height: 34px;
                                        padding: 0 12px;
                                        border-radius: 10px;
                                        border: 1.5px solid #CBD8EE;
                                        background: #FFFFFF;
                                        color: #334155;
                                        font-size: 11.5px;
                                        font-weight: 700;
                                        display: inline-flex;
                                        align-items: center;
                                        justify-content: center;
                                        gap: 6px;
                                        cursor: pointer;
                                        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
                                        transition: all .15s ease;
                                        white-space: nowrap;
                                    }
                                    .rol-map-btn i {
                                        color: #1D4ED8;
                                        font-size: 12px;
                                    }
                                    .rol-map-btn:hover {
                                        border-color: #3B82F6;
                                        background: #EFF6FF;
                                        color: #1E40AF;
                                    }
                                    .rol-map-btn.is-active {
                                        border-color: #1D4ED8;
                                        background: #1D4ED8;
                                        color: #FFFFFF;
                                    }
                                    .rol-map-btn.is-active i {
                                        color: #FFFFFF;
                                    }
                                    .rol-map-btn-icon {
                                        width: 34px;
                                        padding: 0;
                                    }
                                    /* Google Maps-style Basemap Thumbnail Switcher (Bottom-Left inside Map) */
                                    .rol-gmap-layer-btn {
                                        position: absolute;
                                        left: 12px;
                                        bottom: 14px;
                                        z-index: 420;
                                        width: 66px;
                                        height: 66px;
                                        padding: 0;
                                        border: 2.5px solid #FFFFFF;
                                        border-radius: 10px;
                                        overflow: hidden;
                                        cursor: pointer;
                                        background: #1B3B2B;
                                        box-shadow: 0 3px 10px rgba(15, 23, 42, 0.38), 0 0 0 1px rgba(15, 23, 42, 0.14);
                                        transition: transform .16s ease, box-shadow .16s ease, border-color .16s ease;
                                    }
                                    .rol-gmap-layer-btn:hover {
                                        transform: translateY(-1px) scale(1.04);
                                        box-shadow: 0 6px 16px rgba(15, 23, 42, 0.45), 0 0 0 1.5px rgba(255, 255, 255, 0.9);
                                    }
                                    .rol-gmap-layer-btn:active {
                                        transform: scale(0.97);
                                    }
                                    .rol-gmap-thumb {
                                        position: absolute;
                                        inset: 0;
                                        background-size: cover;
                                        background-position: center;
                                        transition: opacity .18s ease;
                                    }
                                    /* Preview Satelit (tampil saat peta sedang di mode Peta Jalan) */
                                    .rol-gmap-thumb-sat {
                                        opacity: 1;
                                        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 68 68'%3E%3Cdefs%3E%3ClinearGradient id='g1' x1='0' y1='0' x2='1' y2='1'%3E%3Cstop offset='0%25' stop-color='%231e4231'/%3E%3Cstop offset='55%25' stop-color='%2327533b'/%3E%3Cstop offset='100%25' stop-color='%23163529'/%3E%3C/linearGradient%3E%3C/defs%3E%3Crect width='68' height='68' fill='url(%23g1)'/%3E%3Cpath d='M42 0 C40 16, 48 26, 68 34 L68 0 Z' fill='%2312344d'/%3E%3Cpath d='M0 44 C18 40, 26 28, 45 20 C52 17, 58 18, 68 22' stroke='%231a4969' stroke-width='6' fill='none'/%3E%3Ccircle cx='18' cy='18' r='11' fill='%232e6344' opacity='0.75'/%3E%3Ccircle cx='30' cy='50' r='13' fill='%23336b48' opacity='0.65'/%3E%3Cpath d='M4 12 L24 30 L52 46' stroke='%23a3b899' stroke-width='1.1' stroke-opacity='0.45' fill='none'/%3E%3C/svg%3E");
                                    }
                                    /* Preview Peta Jalan (tampil saat peta sedang di mode Satelit) */
                                    .rol-gmap-thumb-map {
                                        opacity: 0;
                                        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 68 68'%3E%3Crect width='68' height='68' fill='%23f2efe9'/%3E%3Cpath d='M42 0 C40 18, 48 28, 68 35 L68 0 Z' fill='%239cc0f9'/%3E%3Crect x='6' y='6' width='22' height='16' rx='3' fill='%23c8e6c9'/%3E%3Crect x='36' y='40' width='24' height='18' rx='3' fill='%23d7efd8'/%3E%3Cpath d='M0 30 L68 18' stroke='%23ffffff' stroke-width='5' fill='none'/%3E%3Cpath d='M24 0 L18 68' stroke='%23ffffff' stroke-width='4.5' fill='none'/%3E%3Cpath d='M0 50 L68 38' stroke='%23fbbc04' stroke-width='3.5' fill='none'/%3E%3Cpath d='M0 30 L68 18' stroke='%23e2e8f0' stroke-width='1' fill='none'/%3E%3C/svg%3E");
                                    }
                                    .rol-gmap-layer-btn.is-sat .rol-gmap-thumb-sat {
                                        opacity: 0;
                                    }
                                    .rol-gmap-layer-btn.is-sat .rol-gmap-thumb-map {
                                        opacity: 1;
                                    }
                                    .rol-gmap-layer-label {
                                        position: absolute;
                                        left: 0;
                                        right: 0;
                                        bottom: 0;
                                        padding: 10px 4px 4px;
                                        background: linear-gradient(to top, rgba(15, 23, 42, 0.84) 0%, rgba(15, 23, 42, 0.45) 65%, transparent 100%);
                                        color: #FFFFFF;
                                        font-size: 10.5px;
                                        font-weight: 700;
                                        line-height: 1.1;
                                        letter-spacing: 0.01em;
                                        display: flex;
                                        align-items: center;
                                        justify-content: center;
                                        gap: 4px;
                                        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.65);
                                    }
                                    .rol-gmap-layer-label i {
                                        font-size: 10px;
                                    }
                                    .rol-map-footer {
                                        background: var(--mr-surface, #FFFFFF);
                                        border-top: 1px solid var(--mr-border, #E2E8F0);
                                        padding: 9px 14px;
                                        display: flex;
                                        flex-wrap: wrap;
                                        align-items: center;
                                        gap: 14px;
                                        font-size: 11px;
                                        font-weight: 600;
                                        color: var(--mr-muted, #64748B);
                                    }
                                    @media (max-width: 575.98px) {
                                        .rol-map-segbar {
                                            display: flex;
                                            overflow-x: auto;
                                        }
                                        .rol-map-segbtn {
                                            flex: 1 0 auto;
                                        }
                                    }
                                    body[data-theme-version="dark"] .rol-map-header,
                                    body[data-theme-version="dark"] .rol-map-footer {
                                        background: var(--mr-surface, #13151B);
                                        border-color: var(--mr-border, #262A36);
                                        color: #94A3B8;
                                    }
                                    body[data-theme-version="dark"] .rol-map-toolbar {
                                        background: var(--mr-surface-inset, #1A1D26);
                                        border-color: var(--mr-border, #262A36);
                                    }
                                    body[data-theme-version="dark"] .rol-map-segbar {
                                        background: #111520;
                                        border-color: #262E40;
                                    }
                                    body[data-theme-version="dark"] .rol-map-segbtn {
                                        color: #94A3B8;
                                    }
                                    body[data-theme-version="dark"] .rol-map-segbtn:hover {
                                        color: #F8FAFC;
                                        background: rgba(255, 255, 255, 0.06);
                                    }
                                    body[data-theme-version="dark"] .rol-map-btn {
                                        background: #141A29;
                                        border-color: #2B3954;
                                        color: #E2E8F0;
                                    }
                                    body[data-theme-version="dark"] .rol-map-btn i {
                                        color: #60A5FA;
                                    }
                                    body[data-theme-version="dark"] .rol-map-btn:hover {
                                        border-color: #60A5FA;
                                        background: rgba(37, 99, 235, 0.2);
                                        color: #FFFFFF;
                                    }
                                </style>
                                <div class="card border rounded-3 h-100 shadow-none mb-0 rol-map-card">
                                    <div class="rol-map-header">
                                        <h6 class="fw-bold mb-0 fs-13 text-dark d-flex align-items-center gap-2">
                                            <i class="fa-solid fa-map-location-dot text-primary"></i>
                                            <span>Peta Sebaran Monitoring SFR UPT</span>
                                        </h6>
                                        <span id="rolMapLiveStats" class="fw-bold fs-12 text-dark">
                                            <span class="text-primary font-monospace fs-13"><?= count($rolObsSites ?? []) ?></span> Titik Ukur &bull; <span class="text-primary font-monospace fs-13"><?= count($newRolDashboardData) ?></span> Kab/Kota
                                        </span>
                                    </div>
                                    <!-- Toolbar Filter Peta Sebaran Monitoring UPT -->
                                    <div class="rol-map-toolbar">
                                        <div class="rol-map-segbar" role="group" aria-label="Jenis Monitoring Peta ROL">
                                            <button type="button" id="btnRolTypeSbk" class="rol-map-segbtn seg-sbk is-active" aria-pressed="true" onclick="setRolMapCategory('Jinjing')">
                                                <span class="rol-map-segdot" style="background:#2563EB;"></span>
                                                <span class="text-truncate">Pemantauan SBK</span>
                                            </button>
                                            <button type="button" id="btnRolTypeBergerak" class="rol-map-segbtn seg-bergerak" aria-pressed="false" onclick="setRolMapCategory('Bergerak')">
                                                <span class="rol-map-segdot" style="background:#059669;"></span>
                                                <span class="text-truncate">Rutin Bergerak</span>
                                            </button>
                                            <button type="button" id="btnRolTypeTranspo" class="rol-map-segbtn seg-transpo" aria-pressed="false" onclick="setRolMapCategory('Transportable')">
                                                <span class="rol-map-segdot" style="background:#7C3AED;"></span>
                                                <span class="text-truncate">Rutin Transportable</span>
                                            </button>
                                        </div>
                                        <div class="rol-map-ctrlbar">
                                            <select id="rolMapCityFilter" class="form-select form-select-sm no-bootstrap-select sfr-select" onchange="focusRolMapCity(this.value, false)">
                                                <option value="">Semua Kab/Kota (10)</option>
                                                <?php foreach ($newRolDashboardData as $rCityOpt): ?>
                                                    <option value="<?= htmlspecialchars($rCityOpt['kabupaten_kota']) ?>"><?= htmlspecialchars($rCityOpt['kabupaten_kota']) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <div class="rol-map-actions">
                                                <button type="button" class="rol-map-btn rol-map-btn-icon" onclick="resetRolMapView()" title="Reset Tampilan Peta" aria-label="Reset Tampilan Peta">
                                                    <i class="fa-solid fa-crosshairs"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="card-body p-0 position-relative">
                                        <div id="rolGisMap" style="height: 410px; width: 100%;"></div>
                                        <!-- Tombol Layer Satelit / Peta gaya Google Maps -->
                                        <button type="button" id="btnRolBasemap" class="rol-gmap-layer-btn" onclick="event.stopPropagation(); toggleRolMapBasemap();" title="Ubah Tampilan ke Satelit" aria-label="Ubah Tampilan Peta / Satelit">
                                            <span class="rol-gmap-thumb rol-gmap-thumb-sat" aria-hidden="true"></span>
                                            <span class="rol-gmap-thumb rol-gmap-thumb-map" aria-hidden="true"></span>
                                            <span class="rol-gmap-layer-label" id="btnRolBasemapLabel">
                                                <i class="fa-solid fa-layer-group"></i><span>Satelit</span>
                                            </span>
                                        </button>
                                    </div>
                                    <!-- Legenda Jenis Monitoring -->
                                    <div class="rol-map-footer">
                                        <span><i class="fa-solid fa-location-dot me-1.5" style="color:#2563EB;"></i>Pemantauan SBK</span>
                                        <span><i class="fa-solid fa-location-dot me-1.5" style="color:#059669;"></i>Rutin Bergerak</span>
                                        <span><i class="fa-solid fa-location-dot me-1.5" style="color:#7C3AED;"></i>Rutin Transportable</span>
                                    </div>
                                </div>
                            </div>

                            <!-- WIDGET KANAN: DONUT CHART LEGALITAS HASIL MONITORING UPT -->
                            <div class="col-lg-6">
                                <div class="card border rounded-3 h-100 shadow-none mb-0">
                                    <div class="card-header bg-white border-bottom py-2.5 d-flex justify-content-between align-items-center">
                                        <h6 class="fw-bold mb-0 fs-13 text-dark">
                                            <i class="fa-solid fa-chart-pie text-success me-1.5"></i> Legalitas Hasil Monitoring UPT
                                        </h6>
                                        <span class="fw-bold fs-12 text-dark">
                                            Jumlah Frekuensi: <span class="text-primary font-monospace fs-13"><?= number_format($legalTotal) ?></span>
                                        </span>
                                    </div>
                                    <div class="card-body p-3 d-flex flex-column justify-content-center">
                                        <div id="chartRolLegalitas" style="min-height: 290px;"></div>
                                        <div class="row g-2 pt-2 text-center border-top mt-2">
                                            <?php
                                            // Legalitas breakdown aktual dari berkas ROL (sfr_newrol_records)
                                            $pctBerizin = ($legalTotal > 0) ? round(($legalBerizin / $legalTotal) * 100, 1) : 0;
                                            $pctClear = ($legalTotal > 0) ? round(($legalClear / $legalTotal) * 100, 1) : 0;
                                            $pctOffAir = ($legalTotal > 0) ? round(($legalOffAir / $legalTotal) * 100, 1) : 0;
                                            $pctLainnya = ($legalTotal > 0) ? round(($legalLainnya / $legalTotal) * 100, 1) : 0;
                                            ?>
                                            <div class="col-3">
                                                <span class="d-inline-block rounded-circle me-1" style="width: 10px; height: 10px; background: #00A86B;"></span>
                                                <span class="fs-11 fw-bold text-dark d-block">Berizin (ISR)</span>
                                                <small class="text-muted font-monospace fs-11"><?= number_format($legalBerizin) ?> (<?= $pctBerizin ?>%)</small>
                                            </div>
                                            <div class="col-3">
                                                <span class="d-inline-block rounded-circle me-1" style="width: 10px; height: 10px; background: #00BFA5;"></span>
                                                <span class="fs-11 fw-bold text-dark d-block">Clear</span>
                                                <small class="text-muted font-monospace fs-11"><?= number_format($legalClear) ?> (<?= $pctClear ?>%)</small>
                                            </div>
                                            <div class="col-3">
                                                <span class="d-inline-block rounded-circle me-1" style="width: 10px; height: 10px; background: #FF9100;"></span>
                                                <span class="fs-11 fw-bold text-dark d-block">Off Air</span>
                                                <small class="text-muted font-monospace fs-11"><?= number_format($legalOffAir) ?> (<?= $pctOffAir ?>%)</small>
                                            </div>
                                            <div class="col-3">
                                                <span class="d-inline-block rounded-circle me-1" style="width: 10px; height: 10px; background: #EF4444;"></span>
                                                <span class="fs-11 fw-bold text-dark d-block">Kadaluarsa / Lain</span>
                                                <small class="text-muted font-monospace fs-11"><?= number_format($legalLainnya) ?> (<?= $pctLainnya ?>%)</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
<!-- ============================================================ -->
<!-- MODAL UPLOAD DATA EXCEL / CSV NEW ROL (BULANAN)              -->
<!-- ============================================================ -->
