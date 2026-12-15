<?php
// Category 4: Pengukuran TV Digital (DVB-T2) — Insighta Bento + MUX Quality Gauge
require_once __DIR__ . '/_bento_widgets.php';
require_once __DIR__ . '/_sfr_style_tabs.php';
require_once __DIR__ . '/../monitoring_tvd/tvd_helper.php';
$uniqueLocs = cwCountUniqueLocations($reports);
$accent = '#7C3AED';
$ttePct = $realizedCount > 0 ? round(($verifiedCount / $realizedCount) * 100) : 0;
$cwPrep = cwSfrPrepareData($pdo, (int)$categoryId, (int)$selectedYear, $reports);
$tvdStats = tvdGetSummaryStats($pdo, (int)$selectedYear);
$cwActTab = in_array(($activeTab ?? ''), ['overview', 'form', 'drafts', 'rekap'], true) ? $activeTab : 'overview';

// Map New ROL TV Digital stations to GIS & Matriks when data exists
$tvdMapReports = $reports;
$tvdMapPrep = $cwPrep;
if (!empty($tvdStats['rows'])) {
    $tvdMapReports = [];
    foreach ($tvdStats['rows'] as $tr) {
        $isOn = ($tr['status'] ?? 'ON AIR') === 'ON AIR';
        $progCount = (int)($tr['jml_total'] ?? 0);
        $tvdMapReports[] = [
            'id' => (int)($tr['row_no'] ?? 0),
            'report_code' => $tr['no_spt'] ?: ('TVD-' . (int)($tr['row_no'] ?? 0)),
            'title' => ($tr['penyelenggara_mux'] ?: 'MUX') . ' — CH ' . ($tr['kanal'] ?: '-') . ' (' . ($tr['status'] ?: '-') . ')',
            'target_name' => $tr['penyelenggara_mux'] ?: '-',
            'location' => $tr['kab_kota'] ?: '-',
            'frequency' => 'CH ' . ($tr['kanal'] ?: '-') . ' • ' . ($tr['frekuensi_mhz'] !== null ? number_format((float)$tr['frekuensi_mhz'], 0, ',', '.') . ' MHz' : '-') . ' • ' . $progCount . ' Program',
            'status' => $isOn ? 'verified' : 'revision',
            'latitude' => $tr['latitude'],
            'longitude' => $tr['longitude'],
            'date_monitored' => $tr['tgl_pelaksanaan'] ?: date('Y-m-d'),
            'report_date' => $tr['tgl_pelaksanaan'] ?: '',
        ];
    }
    $tvdMapPrep['byCity'] = [];
    foreach ($tvdStats['by_city'] as $bc) {
        $tvdMapPrep['byCity'][] = [
            'city' => (string)$bc['city'],
            'total' => (int)$bc['total'],
            'verified' => (int)$bc['on_air'],
            'submitted' => (int)$bc['off_air'],
            'draft' => 0,
        ];
    }
}

$tvdRekapBadge = !empty($tvdStats['rows']) ? (int)$tvdStats['total'] : count($reports);
echo cwRenderSfrTopKpis((int)$categoryId, $accent, $category, $realizedCount, $verifiedCount, $submittedCount, count($cwPrep['draftReports']), $targetAnnual, $pct);
echo cwRenderSfrTabNav($cwActTab, $accent, count($cwPrep['draftReports']), $tvdRekapBadge, (int)$categoryId);
?>

<div class="tab-content mws-root" id="cwTabContent" style="--mws-accent: <?= $accent ?>; --mws-accent-soft: <?= $accent ?>1f;">
    <div class="tab-pane fade <?= $cwActTab === 'overview' ? 'show active' : '' ?>" id="cwTabOverview" role="tabpanel">
        <?= cwRenderSfrGisAndMatrix((int)$categoryId, $accent, $category, $tvdMapReports, $tvdMapPrep) ?>
    </div><!-- /#cwTabOverview -->

    <?= cwRenderSfrInputTab($cwActTab, $accent, $category, $technicalFields, $cwPrep['schedules'], $currentUser, (int)$selectedYear) ?>
    <?= cwRenderSfrDraftTab($cwActTab, $accent, $category, $cwPrep['draftReports'], $cwPrep['officialReports'], (int)$selectedYear) ?>

    <!-- TAB 4: REKAP APLIKASI NEW ROL — TV DIGITAL -->
    <div class="tab-pane fade <?= $cwActTab === 'rekap' ? 'show active' : '' ?>" id="cwTabRekap" role="tabpanel">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h5 class="fw-bold mb-1" style="color:var(--mr-ink);">
                    <i class="bi bi-broadcast me-2" style="color:<?= $accent ?>;"></i>Rekap Aplikasi New ROL — Pengukuran TV Digital (TA <?= (int)$selectedYear ?>)
                </h5>
                <div class="small text-muted">Data pengukuran parameter teknis layanan televisi siaran digital terestrial (DVB-T2) hasil ekspor New ROL.</div>
            </div>
            <div class="d-flex gap-2 align-items-center">
                <button type="button" class="btn btn-sm fw-semibold text-white" style="background:<?= $accent ?>;border-radius:10px;" data-bs-toggle="modal" data-bs-target="#modalTvdUpload">
                    <i class="bi bi-cloud-upload me-1"></i> Upload CSV / XLSX New ROL
                </button>
            </div>
        </div>

        <!-- KPI Summary Strip -->
        <div class="row g-3 mb-3">
            <div class="col-6 col-md-3">
                <div class="p-3 rounded-4 border h-100" style="background:var(--mr-surface);border-color:var(--mr-border);">
                    <div class="small text-muted fw-semibold">Total Pengukuran MUX</div>
                    <div class="fs-3 fw-bold mt-1" style="color:<?= $accent ?>;"><?= number_format((int)$tvdStats['total'], 0, ',', '.') ?></div>
                    <div class="small text-muted">Target PK 2026: <?= (int)$targetAnnual ?> MUX</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="p-3 rounded-4 border h-100" style="background:var(--mr-surface);border-color:var(--mr-border);">
                    <div class="small text-muted fw-semibold">Status ON AIR</div>
                    <div class="fs-3 fw-bold mt-1 text-success"><?= number_format((int)$tvdStats['on_air'], 0, ',', '.') ?></div>
                    <div class="small text-muted">Siaran aktif terukur</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="p-3 rounded-4 border h-100" style="background:var(--mr-surface);border-color:var(--mr-border);">
                    <div class="small text-muted fw-semibold">Status OFF AIR</div>
                    <div class="fs-3 fw-bold mt-1 text-danger"><?= number_format((int)$tvdStats['off_air'], 0, ',', '.') ?></div>
                    <div class="small text-muted">Tidak bersiaran / off</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="p-3 rounded-4 border h-100" style="background:var(--mr-surface);border-color:var(--mr-border);">
                    <div class="small text-muted fw-semibold">Total Program Siaran</div>
                    <div class="fs-3 fw-bold mt-1 text-primary"><?= number_format((int)$tvdStats['programs'], 0, ',', '.') ?></div>
                    <div class="small text-muted">Program HD &amp; SD terpantau</div>
                </div>
            </div>
        </div>

        <?php if (!empty($tvdStats['by_wilayah'])): ?>
        <div class="p-3 rounded-4 border mb-3" style="background:var(--mr-surface);border-color:var(--mr-border);">
            <div class="small fw-bold text-uppercase text-muted mb-2" style="letter-spacing:.04em;">Sebaran Wilayah Layanan &amp; Kab/Kota</div>
            <div class="d-flex flex-wrap gap-2">
                <?php foreach ($tvdStats['by_wilayah'] as $bw): ?>
                    <span class="badge rounded-pill px-3 py-2 border" style="background:var(--mr-surface-inset);color:var(--mr-ink);border-color:var(--mr-border) !important;font-weight:600;">
                        <?= htmlspecialchars((string)$bw['wilayah']) ?>
                        <span class="ms-1 text-success"><?= (int)$bw['on_air'] ?> ON</span>
                        <?php if ((int)$bw['off_air'] > 0): ?>
                            <span class="ms-1 text-danger"><?= (int)$bw['off_air'] ?> OFF</span>
                        <?php endif; ?>
                    </span>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if (empty($tvdStats['rows'])): ?>
            <div class="p-5 text-center rounded-4 border" style="background:var(--mr-surface);border-color:var(--mr-border);">
                <i class="bi bi-broadcast-pin fs-1 text-muted d-block mb-2"></i>
                <h6 class="fw-bold mb-1" style="color:var(--mr-ink);">Belum ada data New ROL TV Digital untuk TA <?= (int)$selectedYear ?></h6>
                <p class="small text-muted mb-3">Unggah file ekspor New ROL (.xlsx atau .csv) untuk menampilkan rekap pengukuran parameter teknis TV Digital.</p>
                <button type="button" class="btn btn-sm fw-semibold text-white" style="background:<?= $accent ?>;border-radius:10px;" data-bs-toggle="modal" data-bs-target="#modalTvdUpload">
                    <i class="bi bi-cloud-upload me-1"></i> Upload Data New ROL
                </button>
            </div>
        <?php else: ?>
            <div class="p-3 rounded-4 border" style="background:var(--mr-surface);border-color:var(--mr-border);">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div class="fw-bold" style="color:var(--mr-ink);">Daftar Pengukuran Parameter Teknis TV Digital (<?= count($tvdStats['rows']) ?> MUX)</div>
                    <div class="d-flex flex-wrap gap-2">
                        <input type="text" id="tvdSearchInput" class="form-control form-control-sm" style="width:230px;border-radius:10px;" placeholder="Cari SPT, Kab/Kota, MUX, Program...">
                        <select id="tvdStatusFilter" class="form-select form-select-sm" style="width:150px;border-radius:10px;">
                            <option value="">Semua Status</option>
                            <option value="ON AIR">ON AIR</option>
                            <option value="OFF AIR">OFF AIR</option>
                        </select>
                    </div>
                </div>
                <div class="table-responsive" style="max-height:620px;">
                    <table class="table table-sm table-hover align-middle mb-0" id="tvdNewRolTable">
                        <thead style="position:sticky;top:0;z-index:2;background:var(--mr-surface-inset);">
                            <tr class="small text-muted text-uppercase">
                                <th>#</th>
                                <th>No SPT &amp; Tgl</th>
                                <th>Wilayah / Kab-Kota</th>
                                <th>Penyelenggara MUX</th>
                                <th>Kanal / Freq</th>
                                <th>Level (dBm)</th>
                                <th>Modulasi / FFT / GI</th>
                                <th>Program Siaran (HD/SD)</th>
                                <th>Status</th>
                                <th>Kesimpulan</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($tvdStats['rows'] as $row):
                            $isOn = ($row['status'] ?? '') === 'ON AIR';
                            $progList = $row['programs'] ?? [];
                            $searchHay = strtolower(implode(' ', [
                                (string)($row['no_spt'] ?? ''),
                                (string)($row['wilayah_layanan'] ?? ''),
                                (string)($row['kab_kota'] ?? ''),
                                (string)($row['penyelenggara_mux'] ?? ''),
                                (string)($row['kanal'] ?? ''),
                                (string)($row['kesimpulan'] ?? ''),
                                implode(' ', array_map(static fn($p) => (string)($p['name'] ?? ''), $progList)),
                            ]));
                        ?>
                            <tr class="tvd-row" data-status="<?= htmlspecialchars((string)($row['status'] ?? '')) ?>" data-search="<?= htmlspecialchars($searchHay) ?>">
                                <td class="small text-muted fw-semibold"><?= (int)($row['row_no'] ?? 0) ?></td>
                                <td class="small" style="min-width:150px;">
                                    <div class="fw-semibold" style="color:var(--mr-ink);"><?= htmlspecialchars((string)($row['no_spt'] ?: '-')) ?></div>
                                    <div class="text-muted"><?= htmlspecialchars((string)($row['tgl_pelaksanaan'] ?: '-')) ?></div>
                                </td>
                                <td class="small" style="min-width:165px;">
                                    <div class="fw-semibold" style="color:var(--mr-ink);"><?= htmlspecialchars((string)($row['kab_kota'] ?: '-')) ?></div>
                                    <div class="text-muted"><?= htmlspecialchars((string)($row['wilayah_layanan'] ?: '-')) ?></div>
                                </td>
                                <td class="small fw-semibold" style="min-width:170px;color:var(--mr-ink);">
                                    <?= htmlspecialchars((string)($row['penyelenggara_mux'] ?: '-')) ?>
                                </td>
                                <td class="small" style="min-width:115px;">
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">CH <?= htmlspecialchars((string)($row['kanal'] ?: '-')) ?></span>
                                    <div class="text-muted mt-1"><?= $row['frekuensi_mhz'] !== null ? number_format((float)$row['frekuensi_mhz'], 0, ',', '.') . ' MHz' : '-' ?></div>
                                </td>
                                <td class="small fw-semibold" style="white-space:nowrap;">
                                    <?= $row['level_dbm'] !== null ? number_format((float)$row['level_dbm'], 2, ',', '.') . ' dBm' : '-' ?>
                                </td>
                                <td class="small" style="min-width:150px;">
                                    <div><?= htmlspecialchars((string)($row['modulasi'] ?: '-')) ?> • <?= htmlspecialchars((string)($row['code_rate'] ?: '-')) ?></div>
                                    <div class="text-muted">FFT <?= htmlspecialchars((string)($row['fft_mode'] ?: '-')) ?> • GI <?= htmlspecialchars((string)($row['guard_interval'] ?: '-')) ?></div>
                                </td>
                                <td class="small" style="min-width:220px;">
                                    <div class="d-flex flex-wrap gap-1">
                                        <?php if (empty($progList)): ?>
                                            <span class="text-muted">-</span>
                                        <?php else: ?>
                                            <?php foreach ($progList as $pg): ?>
                                                <span class="badge border" style="background:var(--mr-surface-inset);color:var(--mr-ink);border-color:var(--mr-border) !important;font-weight:500;">
                                                    <?= htmlspecialchars((string)($pg['name'] ?? '-')) ?>
                                                    <span class="text-muted ms-1">(<?= htmlspecialchars((string)($pg['standard'] ?? 'SD')) ?>)</span>
                                                </span>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge rounded-pill <?= $isOn ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-danger-subtle text-danger border border-danger-subtle' ?>">
                                        <?= htmlspecialchars((string)($row['status'] ?: '-')) ?>
                                    </span>
                                </td>
                                <td class="small" style="min-width:150px;">
                                    <?= htmlspecialchars((string)($row['kesimpulan'] ?: '-')) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div><!-- /#cwTabRekap -->

    <!-- Modal Upload CSV/XLSX New ROL TV Digital -->
    <div class="modal fade" id="modalTvdUpload" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" enctype="multipart/form-data" class="modal-content" style="background:var(--mr-surface);color:var(--mr-ink);border-color:var(--mr-border);">
                <input type="hidden" name="action" value="upload_tvd_newrol">
                <div class="modal-header" style="border-color:var(--mr-border);">
                    <h6 class="modal-title fw-bold"><i class="bi bi-cloud-upload me-2" style="color:<?= $accent ?>;"></i>Upload Rekap New ROL TV Digital (TA <?= (int)$selectedYear ?>)</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">File Ekspor New ROL (.xlsx atau .csv)</label>
                        <input type="file" name="tvd_file" class="form-control" accept=".xlsx,.csv" required>
                        <div class="form-text">Mendukung format baku <em>RekapitulasiPengukuranTvDigital_*.xlsx</em> (termasuk baris program siaran berlanjut). Data TA <?= (int)$selectedYear ?> akan diperbarui sesuai isi file.</div>
                    </div>
                </div>
                <div class="modal-footer" style="border-color:var(--mr-border);">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm text-white fw-semibold" style="background:<?= $accent ?>;">Proses &amp; Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
(function(){
    const searchEl = document.getElementById('tvdSearchInput');
    const statusEl = document.getElementById('tvdStatusFilter');
    function filterTvdRows() {
        const q = (searchEl ? searchEl.value : '').trim().toLowerCase();
        const st = (statusEl ? statusEl.value : '').trim();
        document.querySelectorAll('#tvdNewRolTable tbody tr.tvd-row').forEach(function(tr){
            const hay = tr.getAttribute('data-search') || '';
            const rowSt = tr.getAttribute('data-status') || '';
            const matchQ = !q || hay.indexOf(q) !== -1;
            const matchSt = !st || rowSt === st;
            tr.style.display = (matchQ && matchSt) ? '' : 'none';
        });
    }
    if (searchEl) searchEl.addEventListener('input', filterTvdRows);
    if (statusEl) statusEl.addEventListener('change', filterTvdRows);
})();
</script>
<?= cwRenderSfrStyleScripts() ?>
