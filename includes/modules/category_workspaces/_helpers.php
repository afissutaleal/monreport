<?php
// includes/modules/category_workspaces/_helpers.php
if (!function_exists('cwRenderStatusBadge')) {
    function cwRenderStatusBadge($status) {
        switch ($status) {
            case 'verified':
                return '<span class="badge rounded-pill bg-success bg-opacity-10 text-success border border-success border-opacity-25 fs-11 px-2.5 py-1 fw-semibold text-nowrap"><i class="fa-solid fa-circle-check me-1"></i>Sah</span>';
            case 'verified_katim':
                return '<span class="badge rounded-pill bg-info bg-opacity-10 text-info border border-info border-opacity-25 fs-11 px-2.5 py-1 fw-semibold text-nowrap"><i class="fa-solid fa-signature me-1"></i>TTE Kabalmon</span>';
            case 'submitted':
                return '<span class="badge rounded-pill bg-warning bg-opacity-15 text-warning border border-warning border-opacity-25 fs-11 px-2.5 py-1 fw-semibold text-nowrap"><i class="fa-solid fa-clock me-1"></i>Menunggu Katim</span>';
            case 'revision':
                return '<span class="badge rounded-pill bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 fs-11 px-2.5 py-1 fw-semibold text-nowrap"><i class="fa-solid fa-rotate-left me-1"></i>Revisi</span>';
            default:
                return '<span class="badge rounded-pill bg-light text-muted border fs-11 px-2.5 py-1 text-nowrap">' . htmlspecialchars(strtoupper((string)$status)) . '</span>';
        }
    }
}

if (!function_exists('cwExtractSpt')) {
    function cwExtractSpt($tech) {
        return $tech['spt_data']['spt_number']
            ?? ($tech['raw_row']['spt_no']
            ?? ($tech['warrant_number']
            ?? ($tech['spt_number'] ?? '-')));
    }
}

if (!function_exists('cwExtractReportRowFields')) {
    /**
     * Ekstrak field seragam untuk tabel Antrian Draft & Pelaporan di semua jenis kegiatan.
     */
    function cwExtractReportRowFields(array $r): array {
        static $sptTitleMap = null;
        if ($sptTitleMap === null) {
            $sptTitleMap = [];
            try {
                if (function_exists('getDbConnection')) {
                    $pdo = getDbConnection();
                    foreach ($pdo->query("SELECT spt_number, title FROM monitoring_schedules WHERE spt_number IS NOT NULL AND spt_number != ''") as $row) {
                        $sn = trim((string)$row['spt_number']);
                        $st = trim((string)$row['title']);
                        if ($sn !== '' && $st !== '') {
                            $sptTitleMap[$sn] = $st;
                        }
                    }
                }
            } catch (Throwable $e) {
                $sptTitleMap = [];
            }
        }

        $tech = json_decode((string)($r['technical_data'] ?? ''), true);
        if (!is_array($tech)) $tech = [];

        $sptNo = trim((string)($tech['spt_number'] ?? ($tech['spt_data']['spt_number'] ?? ($tech['raw_row']['spt_no'] ?? ($tech['warrant_number'] ?? '')))));
        if ($sptNo === '' && !empty($tech['spt_numbers']) && is_array($tech['spt_numbers'])) {
            $sptNo = implode(', ', $tech['spt_numbers']);
        }
        if ($sptNo !== '') {
            $sptNo = preg_replace('/\(\s*\d+\s*SPT\s+Mingguan\s*[·•]\s*/iu', '(', $sptNo);
            $sptNo = preg_replace('/^SPT\s*No\.?\s*/iu', '', trim($sptNo));
        } else {
            $sptNo = '-';
        }

        $namaKeg = '';
        if ($sptNo !== '-') {
            if (isset($sptTitleMap[$sptNo])) {
                $namaKeg = $sptTitleMap[$sptNo];
            } else {
                foreach (array_map('trim', explode(',', $sptNo)) as $singleSpt) {
                    if ($singleSpt !== '' && isset($sptTitleMap[$singleSpt])) {
                        $namaKeg = $sptTitleMap[$singleSpt];
                        break;
                    }
                }
            }
        }
        if ($namaKeg === '') {
            $namaKeg = trim((string)($tech['activity_name'] ?? ($tech['spt_data']['activity_name'] ?? '')));
        }
        if ($namaKeg === '') {
            $namaKeg = trim((string)($r['title'] ?? '')) ?: trim((string)($r['target_name'] ?? '')) ?: '-';
        }

        // Ringkas nama kegiatan untuk SPT rutin agar tidak terlalu panjang
        $catId = (int)($r['category_id'] ?? 0);
        $rawTitle = trim((string)($r['title'] ?? ''));
        $subType = strtolower(trim((string)($tech['sfr_activity_type'] ?? ($tech['activity_type'] ?? ($tech['jenis_kegiatan'] ?? ($tech['sub_type'] ?? ''))))));
        $isRoutine = (
            strpos($namaKeg, ' + ') !== false
            || stripos($namaKeg, 'monitoring rutin') !== false
            || (stripos($namaKeg, '15 pita') !== false && (stripos($namaKeg, 'transportable') !== false || stripos($namaKeg, 'bergerak') !== false))
            || stripos($rawTitle, 'monitoring rutin') !== false
            || in_array($subType, ['rutin_bergerak', 'rutin_transportable'], true)
        );
        if ($isRoutine) {
            if ($catId === 5 || (stripos($rawTitle, 'hf') !== false && stripos($rawTitle, '15 pita') === false) || (stripos($namaKeg, 'monitoring rutin hf') !== false && strpos($namaKeg, ' + ') === false)) {
                $namaKeg = 'Monitoring HF (Rutin)';
            } elseif ($catId === 6) {
                $namaKeg = 'Monitoring APT (Rutin)';
            } elseif ($catId === 9 && stripos($rawTitle, 'posko') === false) {
                $namaKeg = 'Monitoring Lainnya (Rutin)';
            } elseif ($subType === 'rutin_transportable' || (stripos($rawTitle, 'transportable') !== false && stripos($rawTitle, 'bergerak') === false) || (stripos($namaKeg, '15 pita') !== false && stripos($namaKeg, 'transportable') !== false && stripos($namaKeg, 'bergerak') === false)) {
                $namaKeg = 'Monitoring 15 Pita Transportable (Rutin)';
            } elseif ($subType === 'rutin_bergerak' || (stripos($rawTitle, 'bergerak') !== false && stripos($rawTitle, 'transportable') === false) || (stripos($namaKeg, '15 pita') !== false && stripos($namaKeg, 'bergerak') !== false && stripos($namaKeg, 'transportable') === false)) {
                $namaKeg = 'Monitoring 15 Pita Bergerak (Rutin)';
            } elseif ($catId === 11 || stripos($rawTitle, 'kualitas layanan') !== false) {
                $namaKeg = 'Monitoring Kualitas Layanan (Rutin)';
            } elseif ($catId === 1 && stripos($rawTitle, 'transportable') !== false && stripos($rawTitle, 'bergerak') !== false) {
                $namaKeg = 'Monitoring 15 Pita Transportable & Bergerak (Rutin)';
            }
        } else {
            $namaKeg = preg_replace('/^(?:Melaksanakan\s+(?:kegiatan\s+)?(?:operasi\s+)?|Dalam\s+rangka\s+)/iu', '', trim($namaKeg));
            $namaKeg = preg_replace('/\s+/u', ' ', trim((string)$namaKeg));
            if ($namaKeg !== '') {
                $namaKeg = mb_strtoupper(mb_substr($namaKeg, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($namaKeg, 1, null, 'UTF-8');
                if (mb_strlen($namaKeg, 'UTF-8') > 78) {
                    $namaKeg = mb_strimwidth($namaKeg, 0, 75, '...', 'UTF-8');
                }
            }
        }

        $rawMulai = $tech['start_date'] ?? ($tech['spt_data']['start_date'] ?? ($r['date_monitored'] ?? ''));
        $mulai = !empty($rawMulai) && strtotime((string)$rawMulai) ? date('d M Y', strtotime((string)$rawMulai)) : '-';

        $rawSelesai = $tech['end_date'] ?? ($tech['spt_data']['end_date'] ?? '');
        $selesai = !empty($rawSelesai) && strtotime((string)$rawSelesai) ? date('d M Y', strtotime((string)$rawSelesai)) : $mulai;

        $kabKota = trim((string)($tech['kab_kota'] ?? ($tech['spt_data']['kab_kota'] ?? '')));
        if ($kabKota === '') $kabKota = trim((string)($r['location'] ?? '')) ?: '-';
        if ($kabKota !== '-') {
            $kabKota = trim((string)preg_replace('/\b(?:Kabupaten|Kab\.?|Kota)\s+/iu', '', $kabKota));
            if ($kabKota === '') $kabKota = '-';
        }

        $rawInput = $r['created_at'] ?? ($r['date_monitored'] ?? '');
        $tglInput = !empty($rawInput) && strtotime((string)$rawInput) ? date('d M Y', strtotime((string)$rawInput)) : '-';

        $stMap = [
            'verified'       => ['bg-success', 'TTE Kabalmon'],
            'verified_katim' => ['bg-info', 'Acc Katim'],
            'submitted'      => ['bg-warning text-dark', 'Submitted'],
            'revision'       => ['bg-danger', 'Revisi'],
            'draft'          => ['bg-secondary', 'Draft'],
        ];
        $stKey = (string)($r['status'] ?? 'draft');
        $st = $stMap[$stKey] ?? ['bg-secondary', ucfirst($stKey ?: 'Draft')];

        return [
            'nama_kegiatan' => $namaKeg,
            'spt_number'    => $sptNo,
            'tgl_mulai'     => $mulai,
            'tgl_selesai'   => $selesai,
            'kab_kota'      => $kabKota,
            'tgl_input'     => $tglInput,
            'status_class'  => $st[0],
            'status_label'  => $st[1],
        ];
    }
}

if (!function_exists('cwRenderDraftRowActions')) {
    /**
     * Tombol aksi khusus baris berstatus Draft di tabel Pelaporan: Edit, Preview, Submit.
     */
    function cwRenderDraftRowActions(int $reportId, int $categoryId = 0): string {
        static $scriptRendered = false;
        $btnStyle = 'width:26px;height:26px;padding:0;display:inline-flex;align-items:center;justify-content:center;background:transparent;border:0;box-shadow:none;';
        $previewUrl = ($categoryId === 1)
            ? ('print_sfr_bundle.php?id=' . $reportId . '&doc=all')
            : ('report_detail.php?id=' . $reportId . '#print');
        $html = '<div class="d-inline-flex align-items-center gap-1 flex-nowrap">'
            . '<button type="button" onclick="cwOpenDraftFormTab(' . $reportId . ', ' . $categoryId . ')" class="text-warning" style="' . $btnStyle . '" title="Edit di Formulir" aria-label="Edit di Formulir"><i class="fa-solid fa-pen-to-square fs-13"></i></button>'
            . '<a href="' . $previewUrl . '" target="_blank" class="text-info text-decoration-none" style="' . $btnStyle . '" title="Preview Dokumen (Tab Baru)" aria-label="Preview Dokumen"><i class="fa-solid fa-eye fs-13"></i></a>'
            . '<button type="button" onclick="cwSubmitDraftRow(' . $reportId . ', this)" class="text-success" style="' . $btnStyle . '" title="Submit Langsung ke Katim" aria-label="Submit Langsung ke Katim"><i class="fa-solid fa-paper-plane fs-13"></i></button>'
            . '</div>';
        if (!$scriptRendered) {
            $scriptRendered = true;
            $html .= '<script>
            if (typeof window.cwOpenDraftFormTab !== "function") {
                window.cwOpenDraftFormTab = function(reportId, catId) {
                    var u = new URL(window.location.href);
                    u.searchParams.set("tab", "form");
                    u.searchParams.set("edit_id", String(reportId));
                    window.location.href = u.toString();
                };
            }
            if (typeof window.cwSubmitDraftRow !== "function") {
                window.cwSubmitDraftRow = function(reportId, btn) {
                    if (!confirm("Submit laporan draft ini ke Katim?")) return;
                    if (btn) btn.disabled = true;
                    fetch("api/verification.php", {
                        method: "POST",
                        headers: {"Content-Type": "application/json"},
                        body: JSON.stringify({ action: "submit_draft", report_ids: [reportId] })
                    })
                    .then(function(r) { return r.json(); })
                    .then(function(d) {
                        if (d && d.success) {
                            location.reload();
                        } else {
                            alert((d && d.message) ? d.message : "Gagal submit laporan.");
                            if (btn) btn.disabled = false;
                        }
                    })
                    .catch(function(err) {
                        alert("Terjadi kesalahan: " + err.message);
                        if (btn) btn.disabled = false;
                    });
                };
            }
            </script>';
        }
        return $html;
    }
}

if (!function_exists('cwRenderPelaporanRowActions')) {
    /**
     * Render tombol aksi tabel Pelaporan sesuai status:
     * - draft: Edit, Preview, Submit
     * - verified (selesai): Unduh Laporan Lengkap (PDF)
     * - submitted / verified_katim / revision: hanya Preview
     */
    function cwRenderPelaporanRowActions(int $reportId, string $status, int $categoryId, string $dlUrl): string {
        if ($status === 'draft') {
            return cwRenderDraftRowActions($reportId, $categoryId);
        }
        $btnStyle = 'width:26px;height:26px;padding:0;display:inline-flex;align-items:center;justify-content:center;background:transparent;border:0;box-shadow:none;';
        if ($status === 'verified') {
            return '<a href="' . htmlspecialchars($dlUrl) . '" target="_blank" class="text-primary text-decoration-none" style="' . $btnStyle . '" title="Unduh Laporan Lengkap (PDF)" aria-label="Unduh Laporan Lengkap (PDF)"><i class="fa-solid fa-download fs-13"></i></a>';
        }
        return '<a href="report_detail.php?id=' . $reportId . '" class="text-info text-decoration-none" style="' . $btnStyle . '" title="Preview Berkas" aria-label="Preview Berkas"><i class="fa-solid fa-eye fs-13"></i></a>';
    }
}

if (!function_exists('cwRenderPelaporanTableCss')) {
    /**
     * CSS tabel Pelaporan seragam mengikuti tampilan tabel Laporan Kegiatan Monitoring (verification.php).
     */
    function cwRenderPelaporanTableCss(): string {
        static $done = false;
        if ($done) return '';
        $done = true;
        return '<style>
        .cw-pel-table { width: 100%; border-collapse: separate; border-spacing: 0; margin: 0; }
        .cw-pel-table th {
            font-size: 9.5px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.04em;
            color: var(--mr-muted, #475569); padding: 8px 10px;
            border-bottom: 1.5px solid var(--mr-border, #E2E8F0);
            background: linear-gradient(180deg, var(--mr-surface-inset, #F8FAFC) 0%, var(--mr-surface-inset, #F1F5F9) 100%);
            white-space: nowrap;
        }
        .cw-pel-table td {
            padding: 8px 10px; border-bottom: 1px solid var(--mr-border, #F1F5F9);
            font-size: 11px; vertical-align: middle; transition: background-color 0.14s ease;
            color: var(--mr-ink, #0F172A);
        }
        .cw-pel-table tbody tr:last-child td { border-bottom: none; }
        .cw-pel-table tbody tr:hover td { background: rgba(0, 112, 224, 0.035); }
        .cw-pel-table a.cw-pel-link { color: var(--mr-ink, #0F172A); }
        body[data-theme-version="dark"] .cw-pel-table tbody tr:hover td { background: rgba(56, 189, 248, 0.06); }
        </style>';
    }
}

if (!function_exists('cwCountUniqueLocations')) {
    function cwCountUniqueLocations($reports) {
        $locs = [];
        foreach ($reports as $r) {
            $parts = preg_split('/\s*(?:\/|&|dan|,)\s*/i', trim((string)$r['location']));
            foreach ($parts as $p) {
                $p = trim($p);
                if ($p !== '') $locs[strtolower($p)] = $p;
            }
        }
        return array_values($locs);
    }
}
