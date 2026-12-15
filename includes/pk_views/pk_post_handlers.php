<?php
// ============================================================
// POST HANDLER: INPUT & UPDATE REALISASI MONITORING APT (PK.4)
// ============================================================
$flashSuccess = '';
$flashError = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_pk_mon_apt') {
    $postMonth = (int)($_POST['month_num'] ?? 1);
    $postKab = trim($_POST['kab_kota'] ?? 'Samarinda');
    $postDeviceType = trim($_POST['device_type'] ?? 'Handy Talkie (HT)');
    $postTargetUnits = (int)($_POST['target_units'] ?? 20);
    $postRealizedUnits = (int)($_POST['realized_units'] ?? 0);
    $postCumulativePct = (float)($_POST['cumulative_pct'] ?? 0);
    $postSptNumber = trim($_POST['spt_number'] ?? '');
    $postReportDate = trim($_POST['report_date'] ?? date('d M Y'));
    $postStatus = trim($_POST['status'] ?? 'achieved');
    $postActivityTitle = trim($_POST['activity_title'] ?? "Pengawasan APT di $postKab");
    $postActivityDetail = trim($_POST['activity_detail'] ?? "Sampling $postRealizedUnits unit $postDeviceType di $postKab");
    $postSmartReport = trim($_POST['smart_report'] ?? 'Aplikasi SMART');
    $postCertStatus = trim($_POST['cert_status'] ?? 'Bersertifikat');

    try {
        $monthNamesArr = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];

        // Cek record bulanan di pk_monthly_rekap
        $stmtChk = $pdo->prepare("SELECT id FROM pk_monthly_rekap WHERE pk_code = 'PK.4' AND year = ? AND month_num = ?");
        $stmtChk->execute([$selectedYear, $postMonth]);
        $existingId = $stmtChk->fetchColumn();

        if ($existingId) {
            $stmtUpd = $pdo->prepare("
                UPDATE pk_monthly_rekap SET
                    activity_title = ?,
                    activity_detail = ?,
                    target_val = ?,
                    realization_val = ?,
                    cumulative_pct = ?,
                    status = ?,
                    report_number = ?,
                    report_date = ?,
                    app_link = ?
                WHERE id = ?
            ");
            $stmtUpd->execute([
                $postActivityTitle,
                $postActivityDetail,
                $postTargetUnits . ' Unit',
                $postRealizedUnits . ' Unit',
                $postCumulativePct,
                $postStatus,
                $postSptNumber,
                $postReportDate,
                $postSmartReport,
                $existingId
            ]);
        } else {
            $stmtIns = $pdo->prepare("
                INSERT INTO pk_monthly_rekap (
                    pk_code, year, month_num, month_name, activity_title, activity_detail,
                    target_val, realization_val, cumulative_pct, status, report_number, report_date, app_link
                ) VALUES ('PK.4', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmtIns->execute([
                $selectedYear,
                $postMonth,
                $monthNamesArr[$postMonth] ?? 'Bulan ' . $postMonth,
                $postActivityTitle,
                $postActivityDetail,
                $postTargetUnits . ' Unit',
                $postRealizedUnits . ' Unit',
                $postCumulativePct,
                $postStatus,
                $postSptNumber,
                $postReportDate,
                $postSmartReport
            ]);
        }

        // Simpan juga ke monitoring_reports (Kategori 6 - APT) jika opsi sinkronisasi dipilih
        if (!empty($_POST['sync_to_reports'])) {
            $repPrefix = 'MON-APT-' . $selectedYear;
            $stmtSeq = $pdo->prepare("SELECT COUNT(*) FROM monitoring_reports WHERE report_code LIKE ?");
            $stmtSeq->execute([$repPrefix . '%']);
            $seq = (int)$stmtSeq->fetchColumn() + 1;
            $reportCode = sprintf("%s-%03d", $repPrefix, $seq);

            $techData = json_encode([
                'device_type' => $postDeviceType,
                'brand_model' => trim($_POST['brand_model'] ?? 'Berbagai Merek'),
                'certification_sdppi' => $postCertStatus,
                'store_type' => trim($_POST['store_type'] ?? 'Toko / Distributor Elektronik'),
                'units_observed' => $postRealizedUnits,
                'compliance_status' => ($postStatus === 'achieved') ? 'Memenuhi Standar Teknis' : 'Perlu Pembinaan & Edukasi',
                'ba_number' => $postSptNumber,
                'smart_reported' => 'Sudah Dilaporkan di SMART',
                'action_taken' => 'Dokumentasi BAP dan sinkronisasi ke Capaian PK.4'
            ]);

            $stmtRep = $pdo->prepare("
                INSERT INTO monitoring_reports (
                    report_code, category_id, title, user_id, target_name, frequency,
                    location, latitude, longitude, date_monitored, status, technical_data
                ) VALUES (?, 6, ?, ?, ?, '-', ?, -0.502106, 117.153709, ?, 'verified', ?)
            ");
            $stmtRep->execute([
                $reportCode,
                $postActivityTitle,
                $currentUser['id'] ?? 1,
                trim($_POST['target_name'] ?? "Pemeriksaan Perangkat $postKab"),
                $postKab . ', Kalimantan Timur',
                date('Y-m-d'),
                $techData
            ]);
        }

        // Perbarui nilai realisasi tahunan di perjanjian_kinerja untuk PK.4
        $stmtMaxPct = $pdo->prepare("SELECT MAX(cumulative_pct) FROM pk_monthly_rekap WHERE pk_code = 'PK.4' AND year = ? AND status = 'achieved'");
        $stmtMaxPct->execute([$selectedYear]);
        $latestRealization = (float)$stmtMaxPct->fetchColumn() ?: $postCumulativePct;

        $pdo->prepare("UPDATE perjanjian_kinerja SET realization = ?, updated_at = CURRENT_TIMESTAMP WHERE code = 'PK.4' AND year = ?")
            ->execute([$latestRealization, $selectedYear]);
        
        $activePk['realization'] = $latestRealization;
        $flashSuccess = "Data Pengawasan APT Bulan " . ($monthNamesArr[$postMonth] ?? $postMonth) . " berhasil disimpan dan disinkronkan ke Capaian PK.4 ({$latestRealization}%)!";
    } catch (\Exception $e) {
        $flashError = "Gagal menyimpan data: " . $e->getMessage();
    }
}
