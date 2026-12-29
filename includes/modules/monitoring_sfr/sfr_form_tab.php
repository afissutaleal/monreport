            <?php
            require_once __DIR__ . '/../../sfr_official_docs_helper.php';
            $sfr15BandsForm = sfrOfficial15BandsSpec();

            // Siapkan pengelompokan SPT Mingguan Rutin (Bergerak & Transportable) per Bulan dari tabel monitoring_schedules
            $sfrRoutineByMonth = [];
            foreach ($schedules as $schRow) {
                $tLow = strtolower((string)($schRow['title'] ?? ''));
                $isRoutineSpt = (strpos($tLow, 'transportable') !== false || strpos($tLow, 'bergerak') !== false || strpos($tLow, 'rutin') !== false);
                if (!$isRoutineSpt) continue;
                $sd = (string)($schRow['start_date'] ?? '');
                if (!preg_match('/^(\d{4})-(\d{2})/', $sd, $ymM)) continue;
                $ymKey = $ymM[1] . '-' . $ymM[2];
                if (!isset($sfrRoutineByMonth[$ymKey])) {
                    $sfrRoutineByMonth[$ymKey] = [
                        'year'       => (int)$ymM[1],
                        'month'      => (int)$ymM[2],
                        'spts'       => [],
                        'start_date' => $sd,
                        'end_date'   => (string)($schRow['end_date'] ?: $sd),
                        'officers'   => [],
                    ];
                }
                $sptNum = trim((string)($schRow['spt_number'] ?? ''));
                if ($sptNum !== '' && !in_array($sptNum, $sfrRoutineByMonth[$ymKey]['spts'], true)) {
                    $sfrRoutineByMonth[$ymKey]['spts'][] = $sptNum;
                }
                if ($sd !== '' && $sd < $sfrRoutineByMonth[$ymKey]['start_date']) {
                    $sfrRoutineByMonth[$ymKey]['start_date'] = $sd;
                }
                $ed = (string)($schRow['end_date'] ?: $sd);
                if ($ed !== '' && $ed > $sfrRoutineByMonth[$ymKey]['end_date']) {
                    $sfrRoutineByMonth[$ymKey]['end_date'] = $ed;
                }
                foreach (explode(',', (string)($schRow['member_names'] ?? '')) as $mn) {
                    $mn = trim($mn);
                    if ($mn !== '' && !in_array($mn, $sfrRoutineByMonth[$ymKey]['officers'], true)) {
                        $sfrRoutineByMonth[$ymKey]['officers'][] = $mn;
                    }
                }
            }

            // 3 Site Transportable Tetap Balmon Samarinda (koordinat aktual dari database ROL)
            $sfrTransportableSitesDef = [
                'berau' => [
                    'city'      => 'Kabupaten Berau',
                    'city_norm' => 'BERAU',
                    'location'  => 'Kel. Tanjung Redeb, Kec. Tanjung Redeb, Kab. Berau',
                    'lat'       => '2.152280',
                    'lng'       => '117.488000',
                ],
                'kutim' => [
                    'city'      => 'Kabupaten Kutai Timur',
                    'city_norm' => 'KUTAI TIMUR',
                    'location'  => 'Kel. Singa Gembara, Kec. Sangatta Utara, Kab. Kutai Timur',
                    'lat'       => '0.547033',
                    'lng'       => '117.621000',
                ],
                'balikpapan' => [
                    'city'      => 'Kota Balikpapan',
                    'city_norm' => 'KOTA BALIKPAPAN',
                    'location'  => 'Kel. Sepinggan Baru, Kec. Balikpapan Selatan, Kota Balikpapan',
                    'lat'       => '-1.239960',
                    'lng'       => '116.891000',
                ],
            ];
            $indoMonthsForm = [
                1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
                7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
            ];
            ?>
            <script>
                window.sfrRoutineSchedulesByMonth = <?= json_encode($sfrRoutineByMonth, JSON_UNESCAPED_UNICODE) ?>;
            </script>
            <div class="tab-pane fade <?= ($activeTab === 'form') ? 'show active' : '' ?>" id="tab-form" role="tabpanel">
                <div class="card border-0 shadow-sm rounded-3">
                    <div class="card-header border-0 pb-2">
                        <div class="d-flex align-items-center">
                            <div class="me-3 d-inline-flex align-items-center justify-content-center text-white flex-shrink-0" style="background: <?= $activeCatGradient ?>; width: 42px; height: 42px; border-radius: 12px; box-shadow: 0 4px 12px rgba(29, 78, 216, 0.24);">
                                <i class="fa-solid fa-file-pen" style="font-size: 18px;"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold mb-0 fs-16 text-dark">Formulir Penyusunan Draft Laporan Monitoring SFR 15 Pita</h5>
                            </div>
                        </div>
                    </div>

                    <form action="" method="POST" enctype="multipart/form-data" id="sfrForm">
                        <input type="hidden" name="action" value="save_sfr_report">
                        <input type="hidden" name="edit_report_id" value="<?= !empty($sfrEditReport['id']) ? (int)$sfrEditReport['id'] : 0 ?>">
                        <input type="hidden" name="submit_type" id="sfrSubmitType" value="draft">
                        <input type="hidden" name="sfr_sub_type" id="inputSfrSubType" value="pemantauan_15_pita">

                        <div class="card-body p-4 pt-2">
                            <?php if (!empty($sfrEditReport)): ?>
                                <div class="alert alert-warning border-warning d-flex flex-wrap justify-content-between align-items-center gap-2 py-2 px-3 mb-3 rounded-3 fs-12">
                                    <div>
                                        <i class="fa-solid fa-pen-to-square me-1.5"></i>
                                        Sedang mengedit draft <strong><?= htmlspecialchars($sfrEditReport['report_code'] ?? '') ?></strong> — ubah data yang diperlukan lalu simpan.
                                    </div>
                                    <a href="monitoring_spektrum.php?tab=drafts" class="btn btn-xs btn-outline-dark rounded-pill px-2.5">Batal Edit</a>
                                </div>
                            <?php endif; ?>
                            <!-- PILIH JENIS KEGIATAN MONITORING SFR (3 MODE) -->
                            <div class="mb-3 mb-md-4">
                                <label class="form-label fs-12 fw-bold text-dark mb-2">Jenis Kegiatan Monitoring SFR 15 Pita <span class="text-danger">*</span></label>
                                <div class="d-md-none">
                                    <select id="sfrSubTypeSelectMobile" class="form-select form-select-sm no-bootstrap-select sfr-select fw-bold" onchange="setSfrSubType(this.value)">
                                        <option value="pemantauan_15_pita" selected>Pemantauan 15 Pita</option>
                                        <option value="rutin_bergerak">Monitoring Rutin Bergerak</option>
                                        <option value="rutin_transportable">Monitoring Rutin Transportable</option>
                                    </select>
                                </div>
                                <div class="row g-2 d-none d-md-flex" id="sfrSubTypeSelector">
                                    <div class="col-md-4">
                                        <button type="button" class="btn btn-primary w-100 text-start p-2.5 rounded-3 border sfr-subtype-btn active" data-subtype="pemantauan_15_pita" onclick="setSfrSubType('pemantauan_15_pita')">
                                            <div class="fw-bold fs-12.5"><i class="fa-solid fa-walkie-talkie me-1.5"></i>Pemantauan 15 Pita</div>
                                        </button>
                                    </div>
                                    <div class="col-md-4">
                                        <button type="button" class="btn btn-outline-primary w-100 text-start p-2.5 rounded-3 border sfr-subtype-btn" data-subtype="rutin_bergerak" onclick="setSfrSubType('rutin_bergerak')">
                                            <div class="fw-bold fs-12.5"><i class="fa-solid fa-truck-fast me-1.5"></i>Monitoring Rutin Bergerak</div>
                                        </button>
                                    </div>
                                    <div class="col-md-4">
                                        <button type="button" class="btn btn-outline-primary w-100 text-start p-2.5 rounded-3 border sfr-subtype-btn" data-subtype="rutin_transportable" onclick="setSfrSubType('rutin_transportable')">
                                            <div class="fw-bold fs-12.5"><i class="fa-solid fa-tower-broadcast me-1.5"></i>Monitoring Rutin Transportable</div>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- A. DASAR PENUGASAN & SPT -->
                            <div class="mb-4">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 border-bottom pb-2">
                                    <h6 class="fw-bold text-primary mb-0">
                                        <i class="fa-solid fa-file-contract me-1.5"></i> A. Dasar Penugasan Lapangan (Surat Perintah Tugas / SPT)
                                    </h6>
                                </div>

                                <!-- Blok Khusus Periode Bulanan + Multi-SPT Mingguan (tampil untuk Rutin Bergerak & Transportable) -->
                                <div id="sfrRoutinePeriodBlock" class="row g-3 mb-3" style="display:none;">
                                    <div class="col-md-4">
                                        <label class="form-label fs-12 fw-bold text-dark">Bulan Pelaksanaan <span class="text-danger">*</span></label>
                                        <select name="routine_month" id="inputRoutineMonth" class="form-select no-bootstrap-select sfr-select" onchange="loadSfrRoutineMonthFromTable()">
                                            <?php $curM = (int)date('n'); foreach ($indoMonthsForm as $mNum => $mLbl): ?>
                                                <option value="<?= $mNum ?>" <?= ($mNum === $curM) ? 'selected' : '' ?>><?= $mLbl ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label fs-12 fw-bold text-dark">Tahun</label>
                                        <input type="number" name="routine_year" id="inputRoutineYear" class="form-control" value="<?= (int)$selectedYear ?>" min="2024" max="2030" onchange="loadSfrRoutineMonthFromTable()">
                                    </div>
                                    <div class="col-md-5">
                                        <label class="form-label fs-12 fw-bold text-dark">
                                            <i class="fa-solid fa-files text-primary me-1"></i> Unggah File SPT Mingguan (Bisa 1–5 File Sekaligus)
                                        </label>
                                        <input type="file" name="file_spt_weekly[]" id="inputSptWeeklyUpload" class="form-control" accept=".pdf,.docx,.jpg,.jpeg,.png" multiple onchange="parseUploadedWeeklySpts(this)">
                                    </div>
                                    <div class="col-md-12">
                                        <div id="sptWeeklyStatus" class="fs-11 text-muted">
                                            Pilih bulan pelaksanaan untuk menarik daftar SPT mingguan &amp; pembagian petugas dari tabel SPT, lalu unggah file SPT minggu 1–4/5 (semua file SPT tampil berurutan di tab <strong>5. SPT</strong>).
                                        </div>
                                    </div>
                                    <div class="col-md-12">
                                        <label class="form-label fs-12 fw-bold">Daftar Nomor SPT Mingguan Bulan Ini (1 Nomor per Baris) <span class="text-danger">*</span></label>
                                        <textarea name="spt_numbers_list" id="inputSptNumbersList" class="form-control font-monospace fs-12" rows="3" placeholder="01/BALMON.64/KP.01.06/01/2026&#10;02/BALMON.64/KP.01.06/01/2026&#10;07/BALMON.64/KP.01.06/01/2026"></textarea>
                                    </div>
                                </div>

                                <div class="row g-3">
                                    <div class="col-md-12" id="sfrCalendarSptWrap">
                                        <label class="form-label fs-12 fw-bold text-dark">
                                            <i class="fa-solid fa-calendar-check text-success me-1"></i> Pilih dari Jadwal SPT di Kalender
                                        </label>
                                        <select id="selectCalendarSpt" class="form-select form-select-sm no-bootstrap-select sfr-select" onchange="applyCalendarSptToSfrForm(this)">
                                            <option value="">-- Pilih SPT dari Kalender (atau isi manual di bawah) --</option>
                                            <?php foreach ($schedules as $sch):
                                                $schSpt = trim((string)($sch['spt_number'] ?? ''));
                                                $schTitle = trim((string)($sch['title'] ?? ''));
                                                $schLoc = trim((string)($sch['location'] ?? ''));
                                                $schStart = trim((string)($sch['start_date'] ?? ''));
                                                $schEnd = trim((string)($sch['end_date'] ?? $schStart));
                                                $schSptDate = trim((string)($sch['spt_date'] ?? $schStart));
                                                $schLabel = ($schSpt !== '' ? $schSpt . ' — ' : '') . ($schTitle ?: 'Kegiatan Monitoring') . ($schLoc !== '' ? ' (' . $schLoc . ')' : '') . ($schStart !== '' ? ' · ' . date('d M Y', strtotime($schStart)) : '');
                                                $schPayload = json_encode([
                                                    'spt_number' => $schSpt,
                                                    'spt_date' => $schSptDate,
                                                    'title' => $schTitle,
                                                    'location' => $schLoc,
                                                    'start_date' => $schStart,
                                                    'end_date' => $schEnd,
                                                    'member_names' => (string)($sch['member_names'] ?? ''),
                                                ], JSON_UNESCAPED_UNICODE);
                                            ?>
                                                <option value="<?= (int)$sch['id'] ?>" data-spt="<?= htmlspecialchars($schPayload, ENT_QUOTES) ?>">
                                                    <?= htmlspecialchars($schLabel) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div id="sptCalendarStatus" class="fs-11 text-muted mt-1"></div>
                                    </div>
                                    <div class="col-md-12" id="sfrSingleSptUploadWrap">
                                        <label class="form-label fs-12 fw-bold text-dark">
                                            <i class="fa-solid fa-file-arrow-up text-primary me-1"></i> Unggah File Surat Perintah Tugas (SPT)
                                        </label>
                                        <input type="file" name="file_spt_scan" id="inputSptFileUpload" class="form-control" accept=".pdf,.docx,.jpg,.jpeg,.png" onchange="parseUploadedSfrSpt(this)">
                                        <div id="sptParseStatus" class="fs-11 text-muted mt-1"></div>
                                    </div>
                                    <div class="col-md-6" id="sfrSingleSptNumWrap">
                                        <label class="form-label fs-12 fw-bold">Nomor SPT Resmi <span class="text-danger">*</span></label>
                                        <input type="text" name="spt_number" id="inputSptNumber" class="form-control" placeholder="Contoh: 150/BALMON.64/KP.01.06/10/2026" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fs-12 fw-bold">Tanggal SPT</label>
                                        <input type="date" name="spt_date" id="inputSptDate" class="form-control" value="<?= date('Y-m-d') ?>">
                                    </div>
                                    <div class="col-md-12">
                                        <label class="form-label fs-12 fw-bold">Nama Agenda / Kegiatan Tugas</label>
                                        <input type="text" name="activity_name" id="inputActivityName" class="form-control" value="Pemantauan Spektrum Frekuensi Radio">
                                    </div>
                                    <div class="col-md-4" id="sfrKabKotaWrap">
                                        <label class="form-label fs-12 fw-bold">Kabupaten / Kota Penugasan <span class="text-danger">*</span></label>
                                        <input type="text" name="kab_kota" id="inputKabKota" class="form-control" placeholder="Contoh: Kabupaten Mahakam Ulu" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fs-12 fw-bold">Tanggal Mulai Tugas</label>
                                        <input type="date" name="start_date" id="inputStartDate" class="form-control" value="<?= date('Y-m-d') ?>">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label fs-12 fw-bold">Tanggal Selesai Tugas</label>
                                        <input type="date" name="end_date" id="inputEndDate" class="form-control" value="<?= date('Y-m-d') ?>">
                                    </div>
                                </div>
                                <script>
                                function applyCalendarSptToSfrForm(sel) {
                                    var opt = sel && sel.options ? sel.options[sel.selectedIndex] : null;
                                    var stEl = document.getElementById('sptCalendarStatus');
                                    if (!opt || !opt.value) {
                                        if (stEl) stEl.textContent = '';
                                        return;
                                    }
                                    try {
                                        var d = JSON.parse(opt.getAttribute('data-spt') || '{}');
                                        var setVal = function(id, v) {
                                            var el = document.getElementById(id);
                                            if (el && v !== undefined && v !== null && String(v).trim() !== '') el.value = String(v).trim();
                                        };
                                        setVal('inputSptNumber', d.spt_number);
                                        setVal('inputSptDate', d.spt_date);
                                        setVal('inputActivityName', d.title);
                                        setVal('inputKabKota', d.location);
                                        setVal('inputStartDate', d.start_date);
                                        setVal('inputEndDate', d.end_date || d.start_date);

                                        if (d.member_names) {
                                            var names = String(d.member_names).split(/[,;\n]+/).map(function(s){ return s.trim(); }).filter(Boolean);
                                            var slots = ['inputOfficerLeader', 'inputOfficer2', 'inputOfficer3', 'inputOfficer4', 'inputOfficer5', 'inputOfficer6'];
                                            slots.forEach(function(slotId, idx) {
                                                var selEl = document.getElementById(slotId);
                                                if (!selEl || !names[idx]) return;
                                                var targetLow = names[idx].toLowerCase();
                                                for (var i = 0; i < selEl.options.length; i++) {
                                                    if (selEl.options[i].value.toLowerCase().indexOf(targetLow) !== -1 || targetLow.indexOf(selEl.options[i].value.toLowerCase()) !== -1 && selEl.options[i].value !== '') {
                                                        selEl.selectedIndex = i;
                                                        break;
                                                    }
                                                }
                                            });
                                        }
                                        if (stEl) {
                                            stEl.innerHTML = '<span class="text-success fw-semibold"><i class="fa-solid fa-circle-check me-1"></i>Data SPT dari kalender berhasil diisi otomatis.</span>';
                                        }
                                    } catch (e) {}
                                }
                                </script>
                            </div>

                            <!-- B. TIM PETUGAS & C. SARANA PERALATAN -->
                            <div class="row g-4 mb-4">
                                <div class="col-lg-6">
                                    <div class="h-100">
                                        <div class="d-flex align-items-center justify-content-between mb-3 border-bottom pb-2">
                                            <h6 class="fw-bold text-primary mb-0"><i class="fa-solid fa-users me-1.5"></i> B. Tim Petugas Pelaksana</h6>
                                            <span class="badge bg-primary bg-opacity-10 text-primary fs-10.5" id="sfrRoutineOffBadge" style="display:none;">Sesuai Tabel SPT</span>
                                        </div>

                                        <!-- Mode 1: 4 Slot Dropdown (Pemantauan 15 Pita) -->
                                        <div id="sfrOfficersSingleWrap">
                                            <div class="mb-2">
                                                <label class="form-label fs-12 fw-bold mb-1">Ketua Tim / Koordinator <span class="text-danger">*</span></label>
                                                <select name="officer_leader" id="inputOfficerLeader" class="form-select form-select-sm no-bootstrap-select sfr-select" required>
                                                    <option value="">-- Pilih Ketua Tim --</option>
                                                    <?php foreach ($officers as $off): ?>
                                                        <option value="<?= htmlspecialchars($off['name']) ?>" <?= ($off['id'] == $currentUser['id']) ? 'selected' : '' ?>>
                                                            <?= htmlspecialchars($off['name']) ?> (<?= htmlspecialchars($off['jabatan'] ?: 'PFR') ?>)
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="mb-2">
                                                <label class="form-label fs-12 fw-bold mb-1">Anggota Tim 1 (PFR / PPNS)</label>
                                                <select name="officer_2" id="inputOfficer2" class="form-select form-select-sm no-bootstrap-select sfr-select">
                                                    <option value="">-- Pilih Anggota Tim --</option>
                                                    <?php foreach ($officers as $off): ?>
                                                        <option value="<?= htmlspecialchars($off['name']) ?>"><?= htmlspecialchars($off['name']) ?> (<?= htmlspecialchars($off['jabatan'] ?: 'PFR') ?>)</option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="mb-2">
                                                <label class="form-label fs-12 fw-bold mb-1">Anggota Tim 2 (PFR / Teknisi)</label>
                                                <select name="officer_3" id="inputOfficer3" class="form-select form-select-sm no-bootstrap-select sfr-select">
                                                    <option value="">-- Pilih Anggota Tim --</option>
                                                    <?php foreach ($officers as $off): ?>
                                                        <option value="<?= htmlspecialchars($off['name']) ?>"><?= htmlspecialchars($off['name']) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="mb-2">
                                                <label class="form-label fs-12 fw-bold mb-1">Anggota Tim 3 / Pendukung (Opsional)</label>
                                                <select name="officer_4" id="inputOfficer4" class="form-select form-select-sm no-bootstrap-select sfr-select">
                                                    <option value="">-- Pilih Anggota Tim --</option>
                                                    <?php foreach ($officers as $off): ?>
                                                        <option value="<?= htmlspecialchars($off['name']) ?>"><?= htmlspecialchars($off['name']) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="mb-2">
                                                <label class="form-label fs-12 fw-bold mb-1">Anggota Tim 4 (Opsional)</label>
                                                <select name="officer_5" id="inputOfficer5" class="form-select form-select-sm no-bootstrap-select sfr-select">
                                                    <option value="">-- Pilih Anggota Tim --</option>
                                                    <?php foreach ($officers as $off): ?>
                                                        <option value="<?= htmlspecialchars($off['name']) ?>"><?= htmlspecialchars($off['name']) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="form-label fs-12 fw-bold mb-1">Anggota Tim 5 (Opsional)</label>
                                                <select name="officer_6" id="inputOfficer6" class="form-select form-select-sm no-bootstrap-select sfr-select">
                                                    <option value="">-- Pilih Anggota Tim --</option>
                                                    <?php foreach ($officers as $off): ?>
                                                        <option value="<?= htmlspecialchars($off['name']) ?>"><?= htmlspecialchars($off['name']) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>

                                        <!-- Mode 2 & 3: Checklist Multi-Petugas Sesuai SPT Bulanan (Bergerak & Transportable) -->
                                        <div id="sfrOfficersRoutineWrap" style="display:none;">
                                            <div class="fs-11 text-muted mb-2">
                                                Petugas dicentang otomatis sesuai pembagian pada tabel SPT bulan terpilih (tetap bisa disesuaikan bila ada perubahan tim).
                                            </div>
                                            <div class="border rounded-3 p-2" style="max-height: 215px; overflow-y: auto;">
                                                <div class="row g-1">
                                                    <?php foreach ($officers as $oi => $off): ?>
                                                        <div class="col-sm-6">
                                                            <label class="d-flex align-items-center gap-1.5 fs-11.5 mb-0 py-0.5 px-1 rounded" style="cursor:pointer;">
                                                                <input type="checkbox" name="routine_officers[]" value="<?= htmlspecialchars($off['name']) ?>" class="form-check-input mt-0 sfr-routine-off-chk" onchange="updateSfrRoutineOffCount()">
                                                                <span class="text-truncate" title="<?= htmlspecialchars($off['name']) ?>"><?= htmlspecialchars($off['name']) ?></span>
                                                            </label>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-lg-6">
                                    <div class="h-100">
                                        <h6 class="fw-bold text-primary mb-3 border-bottom pb-2"><i class="fa-solid fa-toolbox me-1.5"></i> C. Sarana &amp; Peralatan Monitoring</h6>
                                        <div class="mb-2">
                                            <label class="form-label fs-12 fw-bold mb-1">Receiver / Spectrum Analyzer <span class="text-danger">*</span></label>
                                            <select name="instrument_receiver" id="inputInstrumentReceiver" class="form-select form-select-sm no-bootstrap-select sfr-select">
                                                <option value="Rohde & Schwarz PR100 Portable Receiver">Rohde & Schwarz PR100 Portable Receiver</option>
                                                <option value="Rohde & Schwarz PR200 Portable Receiver" selected>Rohde & Schwarz PR200 Portable Receiver</option>
                                                <option value="Rohde & Schwarz ESMD Wideband Monitoring Receiver">Rohde & Schwarz ESMD Wideband Monitoring Receiver</option>
                                                <option value="Keysight FieldFox N9951B Spectrum Analyzer (50 GHz)">Keysight FieldFox N9951B Spectrum Analyzer (50 GHz)</option>
                                                <option value="Anritsu MS2090A Field Master Pro (54 GHz)">Anritsu MS2090A Field Master Pro (54 GHz)</option>
                                            </select>
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label fs-12 fw-bold mb-1">Antena Ukur / Direction Finding (DF)</label>
                                            <select name="instrument_antenna" id="inputInstrumentAntenna" class="form-select form-select-sm no-bootstrap-select sfr-select">
                                                <option value="R&S HE300 Handheld Directional Antenna (20 MHz - 7.5 GHz)">R&S HE300 Handheld Directional Antenna (20 MHz - 7.5 GHz)</option>
                                                <option value="R&S HE400 Directional Antenna" selected>R&S HE400 Directional Antenna</option>
                                                <option value="R&S ADD196 / ADD295 DF Antenna Array (MUMF)">R&S ADD196 / ADD295 DF Antenna Array (MUMF)</option>
                                                <option value="Calibrated Broadband Dipole & Biconical Antenna">Calibrated Broadband Dipole & Biconical Antenna</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="form-label fs-12 fw-bold mb-1">Sarana Kendaraan / Metode Monitoring</label>
                                            <select name="measurement_vehicle" id="inputMeasurementVehicle" class="form-select form-select-sm no-bootstrap-select sfr-select">
                                                <option value="Pos Monitoring Bergerak / Handheld Portable Monitoring" selected>Pos Monitoring Bergerak / Handheld Portable Monitoring</option>
                                                <option value="Mobil Unit Monitoring Frekuensi (MUMF No. Pol KT-1082-BM)">Mobil Unit Monitoring Frekuensi (MUMF No. Pol KT-1082-BM)</option>
                                                <option value="Stasiun Transportable 3 Site (Berau, Kutai Timur, Balikpapan)">Stasiun Transportable 3 Site (Berau, Kutai Timur, Balikpapan)</option>
                                                <option value="Stasiun Monitoring Tetap (Fixed Station Balmon)">Stasiun Monitoring Tetap (Fixed Station Balmon)</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- D. TITIK PEMANTAUAN, STATUS 3 SITE TRANSPORTABLE & DATA LAPORAN -->
                            <h6 class="fw-bold text-primary mb-3 border-bottom pb-2">
                                <i class="fa-solid fa-location-crosshairs me-1.5"></i> D. <span id="sfrSecDTitle">Titik Pemantauan Lapangan &amp; Data Laporan (BAB II &amp; Nota Dinas)</span>
                            </h6>

                            <!-- Mode Standar (Pemantauan 15 Pita & Rutin Bergerak) -->
                            <div class="row g-3 mb-3" id="sfrStandardPointWrap">
                                <div class="col-md-6">
                                    <label class="form-label fs-12 fw-bold">Titik / Lokasi Pemantauan Lapangan <span class="text-danger">*</span></label>
                                    <input type="text" name="monitoring_point" id="inputMonitoringPoint" class="form-control" placeholder="Contoh: Ujoh Bilang, Kec. Long Bagun, Kab. Mahakam Ulu" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label fs-12 fw-bold">Koordinat Latitude <span class="text-danger">*</span></label>
                                    <input type="text" name="latitude" id="inputLat" class="form-control font-monospace" value="-0.502106" placeholder="-0.502106" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label fs-12 fw-bold">Koordinat Longitude <span class="text-danger">*</span></label>
                                    <input type="text" name="longitude" id="inputLng" class="form-control font-monospace" value="117.153709" placeholder="117.153709" required>
                                </div>
                            </div>

                            <!-- Mode Khusus Transportable: 3 Site Tetap (Berau, Kutim, Balikpapan) -->
                            <div id="sfrTransportableSitesWrap" class="mb-3" style="display:none;">
                                <div class="fs-11.5 text-muted mb-2">
                                    1 laporan Transportable mencakup <strong>3 site tetap</strong> (Berau, Kutai Timur, Balikpapan). Lokasi tidak berubah kecuali ada pemindahan site. Jika ada site yang rusak/terkendala, ubah statusnya menjadi <strong>Kendala / Rusak</strong> agar data hanya diambil dari site yang aktif.
                                </div>
                                <div class="row g-3">
                                    <?php foreach ($sfrTransportableSitesDef as $sKey => $sd): ?>
                                        <div class="col-md-4">
                                            <div class="border rounded-3 p-3 h-100 bg-white" id="transSiteCard_<?= $sKey ?>">
                                                <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                                    <span class="fw-bold text-dark fs-12.5">
                                                        <i class="fa-solid fa-tower-cell text-primary me-1"></i><?= htmlspecialchars($sd['city']) ?>
                                                    </span>
                                                    <button type="button" class="btn btn-light btn-xs border rounded-pill px-2 text-muted" style="font-size:10px;" onclick="toggleTransportableSiteLoc('<?= $sKey ?>')" title="Aktifkan jika ada pemindahan lokasi site">
                                                        <i class="fa fa-pen me-1"></i>Ubah Lokasi
                                                    </button>
                                                </div>
                                                <input type="hidden" name="trans_sites[<?= $sKey ?>][city]" value="<?= htmlspecialchars($sd['city']) ?>">
                                                <input type="hidden" name="trans_sites[<?= $sKey ?>][city_norm]" value="<?= htmlspecialchars($sd['city_norm']) ?>">
                                                <div class="mb-2">
                                                    <label class="form-label fs-11 fw-bold text-muted mb-1">Status Operasional Site</label>
                                                    <select name="trans_sites[<?= $sKey ?>][status]" id="transStatus_<?= $sKey ?>" class="form-select form-select-sm no-bootstrap-select sfr-select fw-bold" onchange="toggleTransportableSiteStatus('<?= $sKey ?>')">
                                                        <option value="aktif" selected>Aktif (Data Diambil)</option>
                                                        <option value="kendala">Kendala / Rusak (Tidak Diambil)</option>
                                                    </select>
                                                </div>
                                                <div class="mb-2" id="transIssueWrap_<?= $sKey ?>" style="display:none;">
                                                    <label class="form-label fs-11 fw-bold text-danger mb-1">Keterangan Kendala / Kerusakan</label>
                                                    <input type="text" name="trans_sites[<?= $sKey ?>][issue_note]" id="transIssue_<?= $sKey ?>" class="form-control form-control-sm" placeholder="Contoh: Perangkat rusak / koneksi VPN mati">
                                                </div>
                                                <div class="mb-2">
                                                    <label class="form-label fs-11 fw-bold text-muted mb-1">Lokasi Site Tetap</label>
                                                    <input type="text" name="trans_sites[<?= $sKey ?>][location]" id="transLoc_<?= $sKey ?>" class="form-control form-control-sm bg-light" value="<?= htmlspecialchars($sd['location']) ?>" readonly>
                                                </div>
                                                <div class="row g-1.5">
                                                    <div class="col-6">
                                                        <label class="form-label fs-10.5 text-muted mb-0.5">Latitude</label>
                                                        <input type="text" name="trans_sites[<?= $sKey ?>][lat]" id="transLat_<?= $sKey ?>" class="form-control form-control-sm font-monospace bg-light" value="<?= $sd['lat'] ?>" readonly>
                                                    </div>
                                                    <div class="col-6">
                                                        <label class="form-label fs-10.5 text-muted mb-0.5">Longitude</label>
                                                        <input type="text" name="trans_sites[<?= $sKey ?>][lng]" id="transLng_<?= $sKey ?>" class="form-control form-control-sm font-monospace bg-light" value="<?= $sd['lng'] ?>" readonly>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <div class="row g-3 mb-4">
                                <div class="col-md-4">
                                    <label class="form-label fs-12 fw-bold">Tanggal Penyusunan Laporan / Nota Dinas</label>
                                    <input type="date" name="nota_date" id="inputNotaDate" class="form-control" value="<?= date('Y-m-d') ?>">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fs-12 fw-bold">Jumlah Target ISR di Lokasi (Opsional)</label>
                                    <input type="number" name="target_isr_goal" id="inputTargetIsrGoal" class="form-control" min="0" placeholder="Otomatis dari data PK/ROL jika kosong">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fs-12 fw-bold">Jumlah Target ISR Termonitor (Opsional)</label>
                                    <input type="number" name="target_isr_monitored" id="inputTargetIsrMon" class="form-control" min="0" placeholder="Otomatis dari data PK/ROL jika kosong">
                                </div>
                            </div>

                            <!-- BAGIAN E: PERHITUNGAN FBO 15 PITA OTOMATIS DARI RAW 1 & RAW 2 (BAB II 2.4 & GRAFIK) -->
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2 border-bottom pb-2">
                                <h6 class="fw-bold text-primary mb-0">
                                    <i class="fa-solid fa-wave-square me-1.5"></i> E. Hitung FBO 15 Pita Otomatis dari File Raw 1 &amp; Raw 2 (BAB II 2.4)
                                </h6>
                                <span class="badge bg-primary bg-opacity-10 text-primary fs-11">ITU-R SM.2256 &bull; Calculated Threshold 20%</span>
                            </div>

                            <!-- Khusus Transportable: Pilih Site (Berau / Kutim / Balikpapan) untuk Hitung FBO Per Site -->
                            <div id="sfrTransFboSiteBar" class="p-2.5 px-3 rounded-3 border mb-2.5 bg-white" style="display:none; border-color: rgba(37,99,235,0.28) !important;">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                    <div class="fs-11.5 fw-bold text-primary">
                                        <i class="fa-solid fa-tower-cell me-1"></i> FBO Per Site Transportable:
                                    </div>
                                    <div class="d-flex flex-wrap align-items-center gap-1.5">
                                        <?php foreach ($sfrTransportableSitesDef as $sKey => $sd): ?>
                                            <button type="button"
                                                id="btnFboSite_<?= $sKey ?>"
                                                class="btn btn-xs rounded-pill px-2.5 py-1 fw-bold d-inline-flex align-items-center gap-1.5 <?= $sKey === 'berau' ? 'btn-primary text-white' : 'btn-outline-primary' ?>"
                                                data-site-key="<?= $sKey ?>"
                                                onclick="sfrFboSelectTransportableSite('<?= $sKey ?>')">
                                                <span><?= htmlspecialchars(str_replace(['Kabupaten ', 'Kota '], '', $sd['city'])) ?></span>
                                                <span id="badgeFboSite_<?= $sKey ?>" class="badge rounded-pill bg-white text-primary" style="font-size:9.5px;">Default</span>
                                            </button>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>

                            <div class="p-3 rounded-3 border mb-3 bg-white">
                                <div id="sfrFboActiveSiteBanner" class="mb-2.5 pb-2 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2" style="display:none !important;">
                                    <span class="fs-12 fw-bold text-dark">
                                        <i class="fa-solid fa-location-dot text-primary me-1"></i>
                                        Input Raw 1 &amp; Raw 2 untuk Site: <span id="sfrFboActiveSiteName" class="text-primary">Kabupaten Berau</span>
                                    </span>
                                    <span class="fs-11 text-muted">Setiap site aktif memiliki file Raw 1, Raw 2 &amp; tabel FBO 15 pita masing-masing</span>
                                </div>
                                <div class="row g-3 align-items-end">
                                    <div class="col-md-5">
                                        <label class="form-label fs-12 fw-bold text-dark mb-1">
                                            <span class="badge bg-primary me-1">RAW 1</span> Subservis 1–9 (87 – 880 MHz)
                                        </label>
                                        <input type="file" id="sfrRaw1File" class="form-control form-control-sm" accept=".csv,.txt" onchange="sfrFboFormProcessRawFiles()">
                                        <small class="text-muted fs-10.5">Pengambilan data 1 (durasi 2 jam, step 6.25 kHz) — format CSV</small>
                                    </div>
                                    <div class="col-md-5">
                                        <label class="form-label fs-12 fw-bold text-dark mb-1">
                                            <span class="badge bg-info me-1">RAW 2</span> Subservis 10–15 (925 – 2400 MHz)
                                        </label>
                                        <input type="file" id="sfrRaw2File" class="form-control form-control-sm" accept=".csv,.txt" onchange="sfrFboFormProcessRawFiles()">
                                        <small class="text-muted fs-10.5">Pengambilan data 2 (durasi 10 menit, step 100 kHz) — format CSV</small>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label fs-11 fw-bold text-muted mb-1">Margin Threshold</label>
                                        <select name="fbo_offset_db" id="sfrFormOffsetDb" class="form-select form-select-sm no-bootstrap-select sfr-select" onchange="sfrFboFormRecalcOffset()">
                                            <option value="3">+3 dB</option>
                                            <option value="4" selected>+4 dB</option>
                                            <option value="5">+5 dB</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-2.5 pt-2 border-top">
                                    <div id="sfrFormRawStatus" class="fs-11.5 text-muted">
                                        <i class="fa-solid fa-circle-info me-1 text-primary"></i>
                                        Pilih file <strong>Raw 1</strong> &amp; <strong>Raw 2</strong> (CSV), sistem akan otomatis memetakan frekuensi dan menghitung % FBO tiap pita di browser tanpa batas ukuran file.
                                    </div>
                                    <div class="d-flex align-items-center gap-1.5">
                                        <button type="button" id="btnSfrFormCalcRaw" class="btn btn-primary btn-xs rounded-pill px-3 fw-bold" onclick="sfrFboFormProcessRawFiles()">
                                            <i class="fa-solid fa-calculator me-1"></i> Hitung FBO 15 Pita
                                        </button>
                                        <button type="button" id="btnToggleSfrFboManual" class="btn btn-outline-secondary btn-xs rounded-pill px-2.5" onclick="sfrFboFormToggleManualEdit()">
                                            <i class="fa fa-pen me-1"></i> Edit Manual
                                        </button>
                                    </div>
                                </div>

                                <div class="progress mt-2" id="sfrFormRawProgWrap" style="height: 6px; display: none;">
                                    <div id="sfrFormRawProgBar" class="progress-bar progress-bar-striped progress-bar-animated bg-primary" style="width: 0%;"></div>
                                </div>
                                <input type="hidden" name="fbo_source" id="sfrFormFboSource" value="Standar Awal">
                                <!-- Hidden Per-Site FBO Storage untuk Monitoring Rutin Transportable (Berau, Kutim, Balikpapan) -->
                                <div id="sfrTransFboHiddenInputs" class="d-none">
                                    <?php foreach ($sfrTransportableSitesDef as $sKey => $sd): ?>
                                        <input type="hidden" name="fbo_source_site[<?= $sKey ?>]" id="fboSourceSite_<?= $sKey ?>" value="Standar Awal">
                                        <input type="hidden" name="fbo_offset_site[<?= $sKey ?>]" id="fboOffsetSite_<?= $sKey ?>" value="4">
                                        <?php foreach ($sfr15BandsForm as $bIdx => $bf): ?>
                                            <input type="hidden" name="fbo_occ_site[<?= $sKey ?>][<?= $bIdx ?>]" id="fboOccSite_<?= $sKey ?>_<?= $bIdx ?>" value="<?= number_format((float)$bf['default_occ'], 2, '.', '') ?>">
                                        <?php endforeach; ?>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <!-- Tabel Hasil Otomatis FBO 15 Pita (Ringkas 100% Lebar Tanpa Scroll Kanan di Desktop, Geser Halus di Mobile) -->
                            <div class="border rounded-3 mb-4 table-responsive sfr-fbo-table-wrap">
                                <table class="table table-sm table-bordered align-middle mb-0" id="sfrFormFboTable" style="table-layout: fixed; width: 100%; font-size: 10.5px;">
                                    <colgroup>
                                        <col style="width: 4%;">
                                        <col style="width: 39%;">
                                        <col style="width: 11%;">
                                        <col style="width: 8%;">
                                        <col style="width: 8%;">
                                        <col style="width: 8%;">
                                        <col style="width: 11%;">
                                        <col style="width: 11%;">
                                    </colgroup>
                                    <thead style="background: #F8FAFC;">
                                        <tr class="text-center text-muted" style="font-size: 10px;">
                                            <th class="px-1 py-1">No</th>
                                            <th class="text-start px-2 py-1">Sub Service (15 Pita Resmi)</th>
                                            <th class="px-1 py-1">Span (MHz)</th>
                                            <th class="px-1 py-1">BW</th>
                                            <th class="px-1 py-1">Sampel</th>
                                            <th class="px-1 py-1">Thr</th>
                                            <th class="px-1 py-1">FBO (%)</th>
                                            <th class="px-1 py-1">Occ (MHz)</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $initTotBw = 0.0;
                                        $initTotOcc = 0.0;
                                        foreach ($sfr15BandsForm as $bIdx => $bf):
                                            $occDef = (float)$bf['default_occ'];
                                            $bwVal  = (float)$bf['bw'];
                                            $occSpec = round(($occDef / 100.0) * $bwVal, 3);
                                            $initTotBw += $bwVal;
                                            $initTotOcc += $occSpec;
                                            $rawTag = ($bIdx < 9) ? 'Raw 1' : 'Raw 2';
                                        ?>
                                            <tr data-band-idx="<?= $bIdx ?>">
                                                <td class="text-center fw-bold text-muted px-1 py-1"><?= (int)$bf['no'] ?></td>
                                                <td class="px-2 py-1" style="white-space: normal; word-break: break-word; line-height: 1.25;">
                                                    <span class="fw-semibold text-dark"><?= htmlspecialchars($bf['name']) ?></span>
                                                    <span class="badge rounded-pill ms-1" style="font-size:8.5px; padding:1px 5px; background:<?= $bIdx < 9 ? 'rgba(37,99,235,0.1);color:#2563EB;' : 'rgba(14,165,233,0.12);color:#0284C7;' ?>"><?= $rawTag ?></span>
                                                </td>
                                                <td class="text-center font-monospace text-muted px-1 py-1"><?= (int)$bf['lower'] ?>&ndash;<?= (int)$bf['upper'] ?></td>
                                                <td class="text-center font-monospace px-1 py-1"><?= number_format($bwVal, 0) ?></td>
                                                <td class="text-center font-monospace text-muted px-1 py-1 sfr-fbo-smp-cell">-</td>
                                                <td class="text-center font-monospace text-muted px-1 py-1 sfr-fbo-thr-cell">-</td>
                                                <td class="text-center px-1 py-1">
                                                    <span class="font-monospace fw-bold text-dark sfr-fbo-pct-display"><?= number_format($occDef, 2, ',', '.') ?>%</span>
                                                    <input type="number"
                                                           step="0.01" min="0" max="100"
                                                           name="fbo_occ[<?= $bIdx ?>]"
                                                           class="form-control form-control-sm text-center font-monospace fw-bold sfr-fbo-input px-1 py-0"
                                                           style="display:none; width:100%; height:24px; font-size:10.5px;"
                                                           data-bw="<?= $bwVal ?>"
                                                           data-default="<?= number_format($occDef, 2, '.', '') ?>"
                                                           value="<?= number_format($occDef, 2, '.', '') ?>"
                                                           oninput="recalcSfrFormFbo()">
                                                </td>
                                                <td class="text-center font-monospace fw-semibold text-primary px-1 py-1 sfr-fbo-occ-cell"><?= number_format($occSpec, 3) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                    <tfoot style="background: #EFF6FF;">
                                        <tr class="fw-bold">
                                            <td colspan="3" class="text-end px-2 py-1.5">Total / Rata-rata 15 Pita:</td>
                                            <td class="text-center font-monospace px-1 py-1.5" id="sfrFboTotBw"><?= number_format($initTotBw, 0) ?></td>
                                            <td colspan="2" class="text-center text-muted px-1 py-1.5" style="font-size:10px;">Rata-rata FBO:</td>
                                            <td class="text-center font-monospace text-primary px-1 py-1.5" id="sfrFboAvgPct"><?= number_format($initTotBw > 0 ? ($initTotOcc / $initTotBw) * 100 : 0, 2) ?>%</td>
                                            <td class="text-center font-monospace text-primary px-1 py-1.5" id="sfrFboTotOcc"><?= number_format($initTotOcc, 3) ?></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>

                            <!-- BAGIAN F: DATA LAMPIRAN ROL 24 KOLOM & CATATAN ANALISIS -->
                            <h6 class="fw-bold text-primary mb-3 border-bottom pb-2">
                                <i class="fa-solid fa-table-list me-1.5"></i> F. Data Lampiran ROL 15 Pita &amp; Catatan Analisis
                            </h6>
                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <label class="form-label fs-12 fw-bold">Unggah File Lampiran ROL 24 Kolom (Opsional)</label>
                                    <input type="file" name="file_lampiran_rol" class="form-control" accept=".xlsx,.csv">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fs-12 fw-bold">Catatan Analisis / Temuan Tambahan (Opsional)</label>
                                    <textarea name="analysis_notes" class="form-control" rows="3" placeholder="Contoh: Terdapat 2 pancaran belum teridentifikasi pada pita VHF yang direkomendasikan untuk validasi lanjutan..."></textarea>
                                </div>
                            </div>

                            <!-- G. DOKUMENTASI PELAKSANAAN (4. LAMPIRAN) -->
                            <h6 class="fw-bold text-primary mb-3 border-bottom pb-2">
                                <i class="fa-solid fa-camera me-1.5"></i> G. Dokumentasi Pelaksanaan (4. Lampiran)
                            </h6>
                            <div class="row g-3 mb-2">
                                <div class="col-md-6">
                                    <label class="form-label fs-12 fw-bold">Dokumentasi — Foto 1 (Tim / Perangkat)</label>
                                    <input type="file" name="file_doc_photo_1" class="form-control" accept=".jpg,.jpeg,.png">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fs-12 fw-bold">Dokumentasi — Foto 2 (Antena / Lokasi / Layar)</label>
                                    <input type="file" name="file_doc_photo_2" class="form-control" accept=".jpg,.jpeg,.png">
                                </div>
                            </div>
                        </div>

                        <!-- Footer Form Tombol Aksi (1 Pintu: Simpan sebagai Draft -> Cek Berkas & Submit di report_detail.php) -->
                        <div class="card-footer bg-light p-3 d-flex flex-wrap justify-content-between align-items-center gap-2 sfr-submit-actions">
                            <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" onclick="resetSfrForm()">
                                <i class="fa-solid fa-arrow-rotate-left me-1"></i> Reset Formulir
                            </button>
                            <div class="d-flex align-items-center gap-2">
                                <small class="text-muted fs-11 d-none d-md-inline">Draft dapat dicek 5 berkasnya sebelum submit ke Katim</small>
                                <button type="button" class="btn btn-primary btn-sm rounded-pill px-4 fw-bold" onclick="submitSfrForm('draft')">
                                    <i class="fa-solid fa-floppy-disk me-1"></i> Simpan Sebagai Draft
                                </button>
                            </div>
                        </div>
                    </form>
                    <?php if (!empty($sfrEditReport)):
                        $edTech = json_decode((string)($sfrEditReport['technical_data'] ?? ''), true);
                        if (!is_array($edTech)) $edTech = [];
                        $edSpt = is_array($edTech['spt_data'] ?? null) ? $edTech['spt_data'] : [];
                        $edSubType = (string)($edTech['sfr_activity_type'] ?? 'pemantauan_15_pita');
                        if (!in_array($edSubType, ['pemantauan_15_pita', 'rutin_bergerak', 'rutin_transportable'], true)) {
                            $tLowEd = strtolower((string)($sfrEditReport['title'] ?? ''));
                            $edSubType = strpos($tLowEd, 'transportable') !== false ? 'rutin_transportable' : (strpos($tLowEd, 'bergerak') !== false ? 'rutin_bergerak' : 'pemantauan_15_pita');
                        }
                        $edPayload = [
                            'sub_type'       => $edSubType,
                            'routine_month'  => (int)($edTech['routine_period']['period_month'] ?? date('n', strtotime((string)($sfrEditReport['date_monitored'] ?: 'now')))),
                            'routine_year'   => (int)($edTech['routine_period']['period_year'] ?? date('Y', strtotime((string)($sfrEditReport['date_monitored'] ?: 'now')))),
                            'spt_numbers'    => is_array($edSpt['spt_numbers'] ?? null) ? $edSpt['spt_numbers'] : [],
                            'spt_number'     => (string)($edSpt['spt_number'] ?? ''),
                            'spt_date'       => (string)($edSpt['spt_date'] ?? ''),
                            'activity_name'  => (string)($edTech['activity_name'] ?? ($edSpt['activity_name'] ?? ($sfrEditReport['title'] ?? ''))),
                            'kab_kota'       => (string)($edTech['kab_kota'] ?? ($sfrEditReport['location'] ?? '')),
                            'start_date'     => (string)($edSpt['start_date'] ?? ($sfrEditReport['date_monitored'] ?? '')),
                            'end_date'       => (string)($edSpt['end_date'] ?? ($sfrEditReport['date_monitored'] ?? '')),
                            'analysis_notes' => (string)($edTech['analysis_notes'] ?? ''),
                            'officers'       => array_values(array_map(fn($o) => is_array($o) ? (string)($o['name'] ?? '') : (string)$o, is_array($edTech['officers'] ?? null) ? $edTech['officers'] : [])),
                        ];
                    ?>
                    <script>
                    document.addEventListener('DOMContentLoaded', function() {
                        var ed = <?= json_encode($edPayload, JSON_UNESCAPED_UNICODE) ?>;
                        if (typeof setSfrSubType === 'function' && ed.sub_type) {
                            setSfrSubType(ed.sub_type);
                        }
                        var setVal = function(id, v) {
                            var el = document.getElementById(id);
                            if (el && v !== undefined && v !== null && String(v) !== '') el.value = String(v);
                        };
                        setVal('inputRoutineMonth', ed.routine_month);
                        setVal('inputRoutineYear', ed.routine_year);
                        if (Array.isArray(ed.spt_numbers) && ed.spt_numbers.length) {
                            setVal('inputSptNumbersList', ed.spt_numbers.join('\n'));
                        }
                        setVal('inputSptNumber', ed.spt_number);
                        setVal('inputSptDate', ed.spt_date);
                        setVal('inputActivityName', ed.activity_name);
                        setVal('inputKabKota', ed.kab_kota);
                        setVal('inputStartDate', ed.start_date);
                        setVal('inputEndDate', ed.end_date);
                        var notesEl = document.querySelector('#sfrForm textarea[name="analysis_notes"]');
                        if (notesEl && ed.analysis_notes) notesEl.value = ed.analysis_notes;

                        if (Array.isArray(ed.officers)) {
                            var slots = ['inputOfficerLeader', 'inputOfficer2', 'inputOfficer3', 'inputOfficer4', 'inputOfficer5', 'inputOfficer6'];
                            slots.forEach(function(slotId, idx) {
                                var selEl = document.getElementById(slotId);
                                var nm = ed.officers[idx] ? String(ed.officers[idx]).trim().toLowerCase() : '';
                                if (!selEl || !nm) return;
                                for (var i = 0; i < selEl.options.length; i++) {
                                    var ov = selEl.options[i].value.toLowerCase();
                                    if (ov !== '' && (ov.indexOf(nm) !== -1 || nm.indexOf(ov) !== -1)) {
                                        selEl.selectedIndex = i;
                                        break;
                                    }
                                }
                            });
                            var lowNames = ed.officers.map(function(n) { return String(n || '').trim().toLowerCase(); }).filter(Boolean);
                            if (lowNames.length) {
                                document.querySelectorAll('#sfrOfficersRoutineWrap input[name="routine_officers[]"]').forEach(function(cb) {
                                    var cv = String(cb.value || '').trim().toLowerCase();
                                    cb.checked = lowNames.some(function(n) { return n === cv || cv.indexOf(n) !== -1 || n.indexOf(cv) !== -1; });
                                });
                            }
                        }
                    });
                    </script>
                    <?php endif; ?>
                </div>
            </div>

            <!-- TAB 4: DRAFT SIAP DIAJUKAN -->
