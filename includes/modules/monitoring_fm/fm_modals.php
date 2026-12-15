<!-- MODAL PRATINJAU DRAFT PENGUKURAN RADIO FM BERSTANDAR RESMI BALMON -->
<div class="modal fade" id="modalDraftPreview" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px; overflow: hidden;">
            <!-- Modal Header -->
            <div class="modal-header border-bottom p-4 bg-white">
                <div class="d-flex align-items-center gap-3">
                    <div class="p-2.5 rounded-3 bg-primary bg-opacity-10 text-primary">
                        <i class="fa fa-book-bookmark fs-24"></i>
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <span class="badge bg-warning text-dark px-2.5 py-1 fs-11 font-monospace fw-bold">DRAFT LAPORAN</span>
                            <span class="fw-bold font-monospace text-primary fs-14" id="pvDraftCode">MON-RFM-2026-XXX</span>
                            <span class="badge bg-light text-muted border fs-11" id="pvDraftTarget">-</span>
                        </div>
                        <h5 class="modal-title fw-bold text-dark mb-0" id="pvDraftTitle">Draft Laporan Pengukuran Parameter Teknis Radio FM</h5>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-warning btn-sm rounded-pill px-3 fw-bold shadow-sm" onclick="openEditDraftFromPreview()" title="Edit Laporan Utama, Nota Dinas, BAP, &amp; Parameter Hasil Ukur">
                        <i class="fa fa-pen-to-square me-1"></i> Edit Berkas Ini
                    </button>
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" onclick="printActiveDraftDoc()" title="Cetak dokumen tab yang aktif">
                        <i class="fa fa-print me-1"></i> Cetak Dokumen
                    </button>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>

            <!-- Workflow Status Banner -->
            <div class="bg-light px-4 py-2.5 border-bottom">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 fs-12">
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-primary text-white rounded-pill px-2.5 py-1 fw-bold">Alur Persetujuan</span>
                        <span class="text-muted">Status Saat Ini: <strong class="text-warning">1. Draft Petugas Lapangan</strong></span>
                    </div>
                    <div class="d-flex align-items-center gap-3 text-muted">
                        <span class="text-warning fw-bold"><i class="fa fa-circle-dot me-1"></i> 1. Draft Petugas</span>
                        <i class="fa fa-arrow-right fs-10 text-muted"></i>
                        <span><i class="fa fa-circle me-1"></i> 2. Katim Approve &amp; Auto Nota Dinas</span>
                        <i class="fa fa-arrow-right fs-10 text-muted"></i>
                        <span><i class="fa fa-circle me-1"></i> 3. Kabalmon Disposisi &amp; Auto TTE</span>
                        <i class="fa fa-arrow-right fs-10 text-muted"></i>
                        <span><i class="fa fa-circle-check me-1"></i> 4. Dokumen Sah</span>
                    </div>
                </div>
            </div>

            <!-- Modal Nav Tabs & Controls -->
            <div class="px-4 pt-3 bg-white border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
                <ul class="nav nav-tabs border-bottom-0 gap-2" id="modalDraftTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active rounded-top-3 px-3 py-2 fs-13 fw-bold" data-bs-toggle="tab" data-bs-target="#tabPvAllCollapse" type="button" role="tab">
                            <i class="fa fa-layer-group me-1.5 text-primary"></i> Semua Berkas (Buka / Tutup)
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link rounded-top-3 px-3 py-2 fs-13 fw-bold" data-bs-toggle="tab" data-bs-target="#tabPvBook" type="button" role="tab">
                            <i class="fa fa-book me-1.5 text-primary"></i> Buku Laporan (BAB I - III)
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link rounded-top-3 px-3 py-2 fs-13 fw-bold" data-bs-toggle="tab" data-bs-target="#tabPvKatim" type="button" role="tab">
                            <i class="fa fa-file-signature me-1.5 text-success"></i> Nodin Katim
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link rounded-top-3 px-3 py-2 fs-13 fw-bold" data-bs-toggle="tab" data-bs-target="#tabPvKabalmon" type="button" role="tab">
                            <i class="fa fa-stamp me-1.5 text-danger"></i> Disposisi Kabalmon
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link rounded-top-3 px-3 py-2 fs-13 fw-bold" data-bs-toggle="tab" data-bs-target="#tabPvBap" type="button" role="tab">
                            <i class="fa fa-clipboard-check me-1.5 text-warning"></i> Berita Acara (BAP)
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link rounded-top-3 px-3 py-2 fs-13 fw-bold" data-bs-toggle="tab" data-bs-target="#tabPvTech" type="button" role="tab">
                            <i class="fa fa-chart-line me-1.5 text-secondary"></i> Parameter Teknis
                        </button>
                    </li>
                </ul>
                <div class="d-flex align-items-center gap-1 mb-2">
                    <button type="button" class="btn btn-outline-secondary btn-xs rounded-pill px-2.5 fw-semibold" onclick="toggleAllDraftModalCollapses(true)" title="Buka seluruh bagian draft">
                        <i class="fa fa-angles-down text-primary me-1"></i> Buka Semua
                    </button>
                    <button type="button" class="btn btn-outline-secondary btn-xs rounded-pill px-2.5 fw-semibold" onclick="toggleAllDraftModalCollapses(false)" title="Tutup seluruh bagian draft">
                        <i class="fa fa-angles-up text-secondary me-1"></i> Tutup Semua
                    </button>
                </div>
            </div>

            <!-- Modal Body Content -->
            <div class="modal-body p-4 bg-light bg-opacity-40">
                <div class="tab-content" id="modalDraftTabsContent">
                    <!-- Tab 0: Semua Berkas Lengkap dengan Fitur Buka/Tutup (Collapse/Accordion) -->
                    <div class="tab-pane fade show active" id="tabPvAllCollapse" role="tabpanel">
                        <!-- 1. Simulasi Lembar Disposisi Kabalmon -->
                        <div class="card border-0 shadow-sm overflow-hidden mb-3" style="border-radius: 16px; border: 1px solid #fee2e2 !important;">
                            <div class="card-header bg-white p-3 border-bottom d-flex align-items-center justify-content-between doc-collapse-header" data-bs-toggle="collapse" data-bs-target="#colPvDisposisi" aria-expanded="true" aria-controls="colPvDisposisi">
                                <div class="d-flex align-items-center gap-2.5">
                                    <span class="collapse-icon text-muted"><i class="fa fa-chevron-down"></i></span>
                                    <div class="rounded-circle bg-danger bg-opacity-10 text-danger p-2 d-flex align-items-center justify-content-center" style="width: 34px; height: 34px;">
                                        <i class="fa fa-stamp fs-13"></i>
                                    </div>
                                    <div>
                                        <div class="d-flex align-items-center gap-2 flex-wrap">
                                            <h6 class="fw-bold mb-0 text-dark fs-13">1. Simulasi Lembar Disposisi Kepala Balai (Kabalmon)</h6>
                                            <span class="badge bg-danger text-white fs-10 px-2 py-0.5">Auto-Generate Kabalmon</span>
                                        </div>
                                        <span class="text-muted fs-11">Lembar disposisi &amp; arahan pimpinan resmi &bull; Klik header untuk buka/tutup</span>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <button type="button" class="btn btn-outline-danger btn-xs rounded-pill px-2.5" onclick="event.stopPropagation(); printSnippet('pvDocAllDisposisi', 'Lembar Disposisi Kabalmon')">
                                        <i class="fa fa-print me-1"></i> Cetak
                                    </button>
                                </div>
                            </div>
                            <div class="collapse show" id="colPvDisposisi">
                                <div class="card-body p-3 p-md-4 bg-light bg-opacity-30" id="pvDocAllDisposisi">
                                    <div class="text-center py-4 text-muted"><i class="fa fa-spinner fa-spin me-2"></i> Memuat Lembar Disposisi...</div>
                                </div>
                            </div>
                        </div>

                        <!-- 2. Simulasi Nota Dinas Katim -->
                        <div class="card border-0 shadow-sm overflow-hidden mb-3" style="border-radius: 16px; border: 1px solid #dcfce7 !important;">
                            <div class="card-header bg-white p-3 border-bottom d-flex align-items-center justify-content-between doc-collapse-header" data-bs-toggle="collapse" data-bs-target="#colPvKatim" aria-expanded="true" aria-controls="colPvKatim">
                                <div class="d-flex align-items-center gap-2.5">
                                    <span class="collapse-icon text-muted"><i class="fa fa-chevron-down"></i></span>
                                    <div class="rounded-circle bg-success bg-opacity-10 text-success p-2 d-flex align-items-center justify-content-center" style="width: 34px; height: 34px;">
                                        <i class="fa fa-file-contract fs-13"></i>
                                    </div>
                                    <div>
                                        <div class="d-flex align-items-center gap-2 flex-wrap">
                                            <h6 class="fw-bold mb-0 text-dark fs-13">2. Simulasi Nota Dinas Ketua Tim Kerja (Katim)</h6>
                                            <span class="badge bg-success text-white fs-10 px-2 py-0.5">Auto-Generate Katim</span>
                                        </div>
                                        <span class="text-muted fs-11">Penyampaian hasil pengukuran SFR ke Kabalmon &bull; Klik header untuk buka/tutup</span>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <button type="button" class="btn btn-outline-success btn-xs rounded-pill px-2.5" onclick="event.stopPropagation(); printSnippet('pvDocAllKatim', 'Nota Dinas Katim')">
                                        <i class="fa fa-print me-1"></i> Cetak
                                    </button>
                                </div>
                            </div>
                            <div class="collapse show" id="colPvKatim">
                                <div class="card-body p-3 p-md-4 bg-light bg-opacity-30" id="pvDocAllKatim">
                                    <div class="text-center py-4 text-muted"><i class="fa fa-spinner fa-spin me-2"></i> Memuat Nota Dinas...</div>
                                </div>
                            </div>
                        </div>

                        <!-- 3. Draft Buku Laporan Pengukuran (BAB I - III) -->
                        <div class="card border-0 shadow-sm overflow-hidden mb-3" style="border-radius: 16px; border: 1px solid #dbeafe !important;">
                            <div class="card-header bg-white p-3 border-bottom d-flex align-items-center justify-content-between doc-collapse-header" data-bs-toggle="collapse" data-bs-target="#colPvBook" aria-expanded="true" aria-controls="colPvBook">
                                <div class="d-flex align-items-center gap-2.5">
                                    <span class="collapse-icon text-muted"><i class="fa fa-chevron-down"></i></span>
                                    <div class="rounded-circle bg-primary bg-opacity-10 text-primary p-2 d-flex align-items-center justify-content-center" style="width: 34px; height: 34px;">
                                        <i class="fa fa-book fs-13"></i>
                                    </div>
                                    <div>
                                        <div class="d-flex align-items-center gap-2 flex-wrap">
                                            <h6 class="fw-bold mb-0 text-dark fs-13">3. Draft Buku Laporan Hasil Pelaksanaan (BAB I - III)</h6>
                                            <span class="badge bg-primary bg-opacity-15 text-primary fs-10 px-2 py-0.5">Format Acuan Resmi Balmon</span>
                                        </div>
                                        <span class="text-muted fs-11">Cover, Daftar Isi, Pendahuluan, Pelaksanaan &amp; Penutup &bull; Klik header untuk buka/tutup</span>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <button type="button" class="btn btn-outline-primary btn-xs rounded-pill px-2.5" onclick="event.stopPropagation(); printSnippet('pvDocAllBook', 'Buku Laporan Pengukuran')">
                                        <i class="fa fa-print me-1"></i> Cetak
                                    </button>
                                </div>
                            </div>
                            <div class="collapse show" id="colPvBook">
                                <div class="card-body p-3 p-md-4 bg-light bg-opacity-30" id="pvDocAllBook">
                                    <div class="text-center py-4 text-muted"><i class="fa fa-spinner fa-spin me-2"></i> Memuat Buku Laporan...</div>
                                </div>
                            </div>
                        </div>

                        <!-- 4. Draft Berita Acara Pemeriksaan (BAP) -->
                        <div class="card border-0 shadow-sm overflow-hidden mb-3" style="border-radius: 16px; border: 1px solid #fef3c7 !important;">
                            <div class="card-header bg-white p-3 border-bottom d-flex align-items-center justify-content-between doc-collapse-header" data-bs-toggle="collapse" data-bs-target="#colPvBap" aria-expanded="true" aria-controls="colPvBap">
                                <div class="d-flex align-items-center gap-2.5">
                                    <span class="collapse-icon text-muted"><i class="fa fa-chevron-down"></i></span>
                                    <div class="rounded-circle bg-warning bg-opacity-15 text-dark p-2 d-flex align-items-center justify-content-center" style="width: 34px; height: 34px;">
                                        <i class="fa fa-clipboard-check fs-13"></i>
                                    </div>
                                    <div>
                                        <div class="d-flex align-items-center gap-2 flex-wrap">
                                            <h6 class="fw-bold mb-0 text-dark fs-13">4. Draft Berita Acara Pemeriksaan Stasiun Radio (BAP)</h6>
                                            <span class="badge bg-warning text-dark fs-10 px-2 py-0.5">BAP Resmi Stasiun</span>
                                        </div>
                                        <span class="text-muted fs-11">Identitas stasiun, temuan, tindak lanjut &amp; tanda tangan para pihak &bull; Klik header untuk buka/tutup</span>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <button type="button" class="btn btn-outline-warning btn-xs rounded-pill px-2.5 text-dark fw-bold" onclick="event.stopPropagation(); printSnippet('pvDocAllBap', 'Berita Acara Pemeriksaan BAP')">
                                        <i class="fa fa-print me-1"></i> Cetak
                                    </button>
                                </div>
                            </div>
                            <div class="collapse show" id="colPvBap">
                                <div class="card-body p-3 p-md-4 bg-light bg-opacity-30" id="pvDocAllBap">
                                    <div class="text-center py-4 text-muted"><i class="fa fa-spinner fa-spin me-2"></i> Memuat Berita Acara...</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Tab 1: Buku Laporan Resmi -->
                    <div class="tab-pane fade" id="tabPvBook" role="tabpanel">
                        <div id="pvDocBook"></div>
                    </div>

                    <!-- Tab 2: Simulasi Nota Dinas Katim -->
                    <div class="tab-pane fade" id="tabPvKatim" role="tabpanel">
                        <div id="pvDocKatim"></div>
                    </div>

                    <!-- Tab 3: Simulasi Disposisi Kabalmon -->
                    <div class="tab-pane fade" id="tabPvKabalmon" role="tabpanel">
                        <div id="pvDocKabalmon"></div>
                    </div>

                    <!-- Tab 4: Berita Acara (BAP) -->
                    <div class="tab-pane fade" id="tabPvBap" role="tabpanel">
                        <div id="pvDocBap"></div>
                    </div>

                    <!-- Tab 5: Quick Parameter Teknis -->
                    <div class="tab-pane fade" id="tabPvTech" role="tabpanel">
                        <div class="bg-white p-4 rounded-3 border shadow-sm">
                            <div class="p-3 bg-light rounded-3 mb-3 border">
                                <div class="row g-2 fs-13">
                                    <div class="col-md-6"><strong>Nomor SPT:</strong> <span id="pvQuickSpt">-</span></div>
                                    <div class="col-md-6"><strong>Tanggal SPT:</strong> <span id="pvQuickSptDate">-</span></div>
                                    <div class="col-md-6"><strong>Target Stasiun:</strong> <span id="pvQuickTarget" class="fw-bold text-dark">-</span></div>
                                    <div class="col-md-6"><strong>Nomor ISR:</strong> <span id="pvQuickIsr" class="font-monospace">-</span></div>
                                    <div class="col-md-6"><strong>Petugas Pelapor:</strong> <span id="pvQuickOfficer">-</span></div>
                                    <div class="col-md-6"><strong>Status Kepatuhan:</strong> <span id="pvQuickCompliance" class="badge bg-success text-white">-</span></div>
                                </div>
                            </div>

                            <h6 class="fw-bold text-primary mb-2 border-bottom pb-1"><i class="fa fa-chart-line me-1"></i> Parameter Hasil Ukur Spektrum</h6>
                            <div class="table-responsive mb-3">
                                <table class="table table-bordered table-sm align-middle mb-0 fs-13">
                                    <tbody>
                                        <tr>
                                            <td class="bg-light fw-semibold" style="width: 45%;">Frekuensi Terukur</td>
                                            <td class="fw-bold text-success fs-14" id="pvQuickFreq">-</td>
                                        </tr>
                                        <tr>
                                            <td class="bg-light fw-semibold">Carrier Offset / Pergeseran (Standar ≤ 2000 Hz)</td>
                                            <td class="font-monospace" id="pvQuickOffset">-</td>
                                        </tr>
                                        <tr>
                                            <td class="bg-light fw-semibold">Deviasi Frekuensi Maksimum (Standar ≤ 75 kHz)</td>
                                            <td class="fw-bold" id="pvQuickDeviasi">-</td>
                                        </tr>
                                        <tr>
                                            <td class="bg-light fw-semibold">Occupied Bandwidth / OBW (Standar ≤ 300 kHz)</td>
                                            <td id="pvQuickObw">-</td>
                                        </tr>
                                        <tr>
                                            <td class="bg-light fw-semibold">Level Penerimaan (dBm)</td>
                                            <td id="pvQuickLevel">-</td>
                                        </tr>
                                        <tr>
                                            <td class="bg-light fw-semibold">Kuat Medan / Field Strength (dBµV/m)</td>
                                            <td id="pvQuickField">-</td>
                                        </tr>
                                        <tr>
                                            <td class="bg-light fw-semibold">Daya Terukur Tx (Watt)</td>
                                            <td id="pvQuickPower">-</td>
                                        </tr>
                                        <tr>
                                            <td class="bg-light fw-semibold">Effective Radiated Power (ERP)</td>
                                            <td id="pvQuickErp">-</td>
                                        </tr>
                                        <tr>
                                            <td class="bg-light fw-semibold">Harmonisa Spektrum H1, H2, H3 (Standar ≥ 60 dB)</td>
                                            <td class="font-monospace" id="pvQuickHarmonic">-</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <h6 class="fw-bold text-primary mb-2 border-bottom pb-1"><i class="fa fa-map-pin me-1"></i> Lokasi Pemancar (TX)</h6>
                            <div class="p-3 bg-light rounded-3 mb-2 fs-13">
                                <div class="mb-1"><strong>Alamat Pemancar:</strong> <span id="pvQuickLocation">-</span></div>
                                <div><strong>Koordinat GPS (WGS84):</strong> <span id="pvQuickCoords" class="font-monospace">-</span></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="modal-footer border-top p-3 bg-white d-flex justify-content-between align-items-center">
                <button type="button" class="btn btn-light btn-sm rounded-pill px-4" data-bs-dismiss="modal">
                    Tutup
                </button>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-warning btn-sm rounded-pill px-3 fw-bold shadow-sm" onclick="openEditDraftFromPreview()" title="Edit Laporan Utama, Nota Dinas, BAP, &amp; Parameter Hasil Ukur">
                        <i class="fa fa-pen-to-square me-1"></i> Edit Dokumen
                    </button>
                    <button type="button" class="btn btn-outline-info btn-sm rounded-pill px-3" onclick="if(currentDraftViewingId){ window.open('report_detail.php?id=' + currentDraftViewingId, '_blank'); }">
                        <i class="fa fa-arrow-up-right-from-square me-1"></i> Buka Dokumen Penuh
                    </button>
                    <button type="button" class="btn btn-outline-danger btn-sm rounded-pill px-3" onclick="if(currentDraftViewingId && currentDraftViewingCode){ draftPreviewModalInstance.hide(); deleteDraftReport(currentDraftViewingId, currentDraftViewingCode); }">
                        <i class="fa fa-trash me-1"></i> Hapus Draft
                    </button>
                    <button type="button" class="btn btn-primary btn-sm rounded-pill px-4 fw-bold shadow-sm" onclick="submitDraftFromModal()">
                        <i class="fa fa-paper-plane me-1"></i> Submit Laporan ke Menu Pelaporan
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL EDIT DRAFT LAPORAN (LAPORAN UTAMA, NOTA DINAS, BAP, & LAMPIRAN HASIL UKUR) -->
<div class="modal fade" id="modalEditDraftReport" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px; overflow: hidden;">
            <!-- Modal Header -->
            <div class="modal-header border-bottom p-3.5 bg-white d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-3">
                    <div class="p-2.5 rounded-3 bg-warning bg-opacity-15 text-warning-emphasis">
                        <i class="fa fa-pen-to-square fs-22 text-warning"></i>
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-0.5">
                            <span class="badge bg-warning text-dark px-2.5 py-0.5 fs-11 font-monospace fw-bold">EDIT DRAFT LAPORAN</span>
                            <span class="fw-bold font-monospace text-primary fs-14" id="editDraftReportCode">MON-RFM-2026-XXX</span>
                        </div>
                        <h5 class="modal-title fw-bold text-dark mb-0 fs-16">Edit Berkas Dokumen Resmi Pengukuran Radio FM</h5>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-light btn-sm rounded-pill px-3" data-bs-dismiss="modal">
                        <i class="fa fa-xmark me-1"></i> Batal
                    </button>
                    <button type="button" class="btn btn-success btn-sm rounded-pill px-4 fw-bold shadow-sm" id="btnSaveDraftTop" onclick="saveDraftReportChanges()">
                        <i class="fa fa-floppy-disk me-1"></i> Simpan Perubahan
                    </button>
                </div>
            </div>

            <!-- Tab Navigation (4 Dokumen Resmi) -->
            <div class="px-4 pt-2.5 bg-white border-bottom">
                <ul class="nav nav-tabs border-bottom-0 gap-1.5" id="modalEditDraftTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active rounded-top-3 px-3.5 py-2 fs-13 fw-bold" data-bs-toggle="tab" data-bs-target="#tabEditBook" type="button" role="tab">
                            <i class="fa fa-book me-1.5 text-primary"></i> 1. Laporan Utama (BAB I - III)
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link rounded-top-3 px-3.5 py-2 fs-13 fw-bold" data-bs-toggle="tab" data-bs-target="#tabEditKatim" type="button" role="tab">
                            <i class="fa fa-file-signature me-1.5 text-success"></i> 2. Nota Dinas Katim
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link rounded-top-3 px-3.5 py-2 fs-13 fw-bold" data-bs-toggle="tab" data-bs-target="#tabEditBap" type="button" role="tab">
                            <i class="fa fa-clipboard-check me-1.5 text-warning"></i> 3. Berita Acara (BAP)
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link rounded-top-3 px-3.5 py-2 fs-13 fw-bold" data-bs-toggle="tab" data-bs-target="#tabEditStations" type="button" role="tab">
                            <i class="fa fa-table-list me-1.5 text-info"></i> 4. Lampiran Hasil Ukur (<span id="editStationsBadgeCount">1 Stasiun</span>)
                        </button>
                    </li>
                </ul>
            </div>

            <!-- Body Content -->
            <div class="modal-body p-4 bg-light bg-opacity-50">
                <input type="hidden" id="editDraftReportId" value="">
                
                <div class="tab-content" id="modalEditDraftTabsContent">
                    <!-- TAB 1: LAPORAN UTAMA (BAB I - III) -->
                    <div class="tab-pane fade show active" id="tabEditBook" role="tabpanel">
                        <div class="card border-0 shadow-sm p-4 rounded-4 bg-white mb-3">
                            <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">
                                <i class="fa fa-heading text-primary me-2"></i> Identitas &amp; Pengesahan Laporan
                            </h6>
                            <div class="row g-3">
                                <div class="col-md-8 col-12">
                                    <label class="form-label fw-semibold fs-12 mb-1">Judul Dokumen Laporan</label>
                                    <input type="text" class="form-control form-control-sm" id="editBookTitle" placeholder="Laporan Hasil Pelaksanaan Kegiatan Pengukuran Parameter Teknis Radio Siaran FM...">
                                </div>
                                <div class="col-md-4 col-12">
                                    <label class="form-label fw-semibold fs-12 mb-1">Lokasi Wilayah / Kab-Kota</label>
                                    <input type="text" class="form-control form-control-sm" id="editBookLocation" placeholder="Kota Balikpapan">
                                </div>
                                <div class="col-md-4 col-12">
                                    <label class="form-label fw-semibold fs-12 mb-1">Nomor Surat Perintah Tugas (SPT)</label>
                                    <input type="text" class="form-control form-control-sm font-monospace" id="editBookSptNumber" placeholder="59/BALMON.64/KP.01.06/04/2026">
                                </div>
                                <div class="col-md-4 col-12">
                                    <label class="form-label fw-semibold fs-12 mb-1">Tanggal Surat Tugas (SPT)</label>
                                    <input type="text" class="form-control form-control-sm" id="editBookSptDate" placeholder="17 April 2026">
                                </div>
                                <div class="col-md-4 col-12">
                                    <label class="form-label fw-semibold fs-12 mb-1">Tanggal Pengukuran (Sistem)</label>
                                    <input type="date" class="form-control form-control-sm" id="editBookDateMonitored">
                                </div>
                                <div class="col-md-6 col-12">
                                    <label class="form-label fw-semibold fs-12 mb-1">Tanggal Awal Kegiatan Monitoring</label>
                                    <input type="date" class="form-control form-control-sm" id="editBookStartDate">
                                </div>
                                <div class="col-md-6 col-12">
                                    <label class="form-label fw-semibold fs-12 mb-1">Tanggal Akhir Kegiatan Monitoring</label>
                                    <input type="date" class="form-control form-control-sm" id="editBookEndDate">
                                </div>
                            </div>
                        </div>

                        <div class="card border-0 shadow-sm p-4 rounded-4 bg-white mb-3">
                            <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">
                                <i class="fa fa-book-open text-primary me-2"></i> BAB I - 1.2 Maksud dan Tujuan
                            </h6>
                            <div class="mb-0">
                                <label class="form-label fw-semibold fs-12 mb-1">Uraian Maksud dan Tujuan Pelaksanaan</label>
                                <textarea class="form-control form-control-sm font-monospace" id="editBookMaksudTujuan" rows="3" style="font-size: 12px;"></textarea>
                            </div>
                        </div>

                        <div class="card border-0 shadow-sm p-4 rounded-4 bg-white">
                            <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">
                                <i class="fa fa-clipboard-check text-primary me-2"></i> BAB III - Kesimpulan &amp; Saran
                            </h6>
                            <div class="mb-3">
                                <label class="form-label fw-semibold fs-12 mb-1">3.1 Kesimpulan Hasil Pengukuran</label>
                                <textarea class="form-control form-control-sm font-monospace" id="editBookKesimpulan" rows="3" style="font-size: 12px;"></textarea>
                            </div>
                            <div class="mb-0">
                                <label class="form-label fw-semibold fs-12 mb-1">3.2 Saran dan Rekomendasi Tindak Lanjut</label>
                                <textarea class="form-control form-control-sm font-monospace" id="editBookSaran" rows="4" style="font-size: 12px;"></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- TAB 2: NOTA DINAS KATIM -->
                    <div class="tab-pane fade" id="tabEditKatim" role="tabpanel">
                        <div class="card border-0 shadow-sm p-4 rounded-4 bg-white mb-3">
                            <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">
                                <i class="fa fa-envelope-open-text text-success me-2"></i> Tajuk &amp; Identitas Nota Dinas
                            </h6>
                            <div class="row g-3">
                                <div class="col-md-6 col-12">
                                    <label class="form-label fw-semibold fs-12 mb-1">Nomor Nota Dinas</label>
                                    <input type="text" class="form-control form-control-sm font-monospace" id="editNdNomor" placeholder="ND-042/BALMON.64/TU.02.01/IV/2026">
                                </div>
                                <div class="col-md-6 col-12">
                                    <label class="form-label fw-semibold fs-12 mb-1">Tanggal Terbit Nota Dinas</label>
                                    <input type="text" class="form-control form-control-sm" id="editNdTanggal" placeholder="23 April 2026">
                                </div>
                                <div class="col-md-6 col-12">
                                    <label class="form-label fw-semibold fs-12 mb-1">Kepada Yth</label>
                                    <input type="text" class="form-control form-control-sm" id="editNdKepada" value="Yth. Kepala Balai Monitor Samarinda">
                                </div>
                                <div class="col-md-6 col-12">
                                    <label class="form-label fw-semibold fs-12 mb-1">Dari</label>
                                    <input type="text" class="form-control form-control-sm" id="editNdDari" value="Ketua Tim Kerja Monitoring dan Penertiban SFR dan APT">
                                </div>
                                <div class="col-12">
                                    <label class="form-label fw-semibold fs-12 mb-1">Hal / Perihal</label>
                                    <input type="text" class="form-control form-control-sm" id="editNdHal" placeholder="Laporan Hasil Pelaksanaan Pengukuran Parameter Teknis Radio Siaran FM...">
                                </div>
                            </div>
                        </div>

                        <div class="card border-0 shadow-sm p-4 rounded-4 bg-white">
                            <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">
                                <i class="fa fa-file-pen text-success me-2"></i> Substansi Telaah &amp; Rekomendasi Katim
                            </h6>
                            <div class="mb-3">
                                <label class="form-label fw-semibold fs-12 mb-1">Paragraf Pengantar / Pembuka</label>
                                <textarea class="form-control form-control-sm font-monospace" id="editNdPembuka" rows="3" style="font-size: 12px;"></textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-semibold fs-12 mb-1">Telaah Teknis Katim</label>
                                <textarea class="form-control form-control-sm font-monospace" id="editNdTelaah" rows="3" style="font-size: 12px;"></textarea>
                            </div>
                            <div class="mb-0">
                                <label class="form-label fw-semibold fs-12 mb-1">Rekomendasi / Usulan Tindak Lanjut</label>
                                <textarea class="form-control form-control-sm font-monospace" id="editNdRekomendasi" rows="3" style="font-size: 12px;"></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- TAB 3: BERITA ACARA PEMERIKSAAN (BAP) -->
                    <div class="tab-pane fade" id="tabEditBap" role="tabpanel">
                        <div class="card border-0 shadow-sm p-4 rounded-4 bg-white mb-3">
                            <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">
                                <i class="fa fa-id-card text-warning me-2"></i> Nomor &amp; Identitas Penanggung Jawab Stasiun (PIC)
                            </h6>
                            <div class="row g-3">
                                <div class="col-md-6 col-12">
                                    <label class="form-label fw-semibold fs-12 mb-1">Nomor Berita Acara Pemeriksaan (BAP)</label>
                                    <input type="text" class="form-control form-control-sm font-monospace" id="editBapNomor" placeholder="T-24/BALMON.64/SP.03.03/04/2026">
                                </div>
                                <div class="col-md-6 col-12">
                                    <label class="form-label fw-semibold fs-12 mb-1">Tanggal Pelaksanaan BAP</label>
                                    <input type="text" class="form-control form-control-sm" id="editBapTanggal" placeholder="23 April 2026">
                                </div>
                                <div class="col-md-6 col-12">
                                    <label class="form-label fw-semibold fs-12 mb-1">Nama Penanggung Jawab / Perwakilan Stasiun (PIC)</label>
                                    <input type="text" class="form-control form-control-sm" id="editBapPicName" placeholder="Nama Penanggung Jawab">
                                </div>
                                <div class="col-md-6 col-12">
                                    <label class="form-label fw-semibold fs-12 mb-1">Jabatan PIC Stasiun</label>
                                    <input type="text" class="form-control form-control-sm" id="editBapPicJabatan" placeholder="Pimpinan / Station Manager / Teknisi">
                                </div>
                                <div class="col-md-6 col-12">
                                    <label class="form-label fw-semibold fs-12 mb-1">Nomor Telepon / HP PIC</label>
                                    <input type="text" class="form-control form-control-sm font-monospace" id="editBapPhone" placeholder="0812-XXXX-XXXX">
                                </div>
                                <div class="col-md-6 col-12">
                                    <label class="form-label fw-semibold fs-12 mb-1">Email Resmi Stasiun</label>
                                    <input type="email" class="form-control form-control-sm" id="editBapEmail" placeholder="radiostation@example.com">
                                </div>
                                <div class="col-md-8 col-12">
                                    <label class="form-label fw-semibold fs-12 mb-1">Alamat Korespondensi / Lokasi Pemancar TX</label>
                                    <input type="text" class="form-control form-control-sm" id="editBapTxAddress" placeholder="Jl. Pemancar No. 1, Balikpapan">
                                </div>
                                <div class="col-md-4 col-12">
                                    <label class="form-label fw-semibold fs-12 mb-1">Kecamatan Lokasi TX</label>
                                    <input type="text" class="form-control form-control-sm" id="editBapTxKecamatan" placeholder="Balikpapan Kota">
                                </div>
                            </div>
                        </div>

                        <div class="card border-0 shadow-sm p-4 rounded-4 bg-white">
                            <h6 class="fw-bold text-dark border-bottom pb-2 mb-3">
                                <i class="fa fa-handshake text-warning me-2"></i> Temuan Lapangan &amp; Kesepakatan Tindak Lanjut
                            </h6>
                            <div class="mb-3">
                                <label class="form-label fw-semibold fs-12 mb-1">Temuan Lapangan / Hasil Pemeriksaan Stasiun</label>
                                <textarea class="form-control form-control-sm font-monospace" id="editBapTemuan" rows="3" style="font-size: 12px;"></textarea>
                            </div>
                            <div class="mb-0">
                                <label class="form-label fw-semibold fs-12 mb-1">Kesepakatan / Tindak Lanjut Bersama Penyelenggara</label>
                                <textarea class="form-control form-control-sm font-monospace" id="editBapTindakLanjut" rows="3" style="font-size: 12px;"></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- TAB 4: LAMPIRAN HASIL UKUR (PARAMETER TEKNIS) -->
                    <div class="tab-pane fade" id="tabEditStations" role="tabpanel">
                        <div class="d-flex align-items-center justify-content-between mb-3 bg-white p-3 rounded-4 shadow-sm border">
                            <div>
                                <h6 class="fw-bold text-dark mb-0">
                                    <i class="fa fa-wave-square text-info me-2"></i> Data Parameter Teknis Stasiun Radio Siaran FM
                                </h6>
                                <small class="text-muted">Parameter teknis terukur di lapangan sesuai standar Permenkominfo No. 5 Tahun 2023.</small>
                            </div>
                            <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-bold" onclick="addStationInEditModal()">
                                <i class="fa fa-plus me-1"></i> Tambah Stasiun Ukur
                            </button>
                        </div>

                        <div id="editDraftStationsContainer">
                            <!-- Stasiun-stasiun terukur akan di-generate di sini -->
                        </div>
                    </div>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="modal-footer border-top p-3 bg-white d-flex justify-content-between align-items-center">
                <div class="text-muted fs-11">
                    <i class="fa fa-info-circle text-primary me-1"></i> Perubahan tersimpan sebagai draft dan langsung memperbarui seluruh dokumen pratinjau.
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-light btn-sm rounded-pill px-4" data-bs-dismiss="modal">
                        Batal
                    </button>
                    <button type="button" class="btn btn-success btn-sm rounded-pill px-4 fw-bold shadow-sm" id="btnSaveDraftBottom" onclick="saveDraftReportChanges()">
                        <i class="fa fa-floppy-disk me-1"></i> Simpan Perubahan Draft
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Leaflet.js Assets for GIS Map -->
