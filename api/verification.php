<?php
// api/verification.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/signature_helper.php';
require_once __DIR__ . '/../includes/nota_dinas_helper.php';

$pdo = getDbConnection();

$raw = file_get_contents('php://input');
$input = json_decode($raw, true) ?? $_POST;

$action = trim($input['action'] ?? 'verify');
$reportId = (int)($input['report_id'] ?? 0);
$status = trim($input['status'] ?? ''); // 'submitted', 'verified_katim', 'verified', 'revision', 'rejected'
$notes = trim($input['notes'] ?? '');
$roleType = trim($input['role_type'] ?? ''); // 'katim', 'kabalmon', or auto-detect
$passphrase = trim($input['passphrase'] ?? '');

$currentUserId = $_SESSION['user_id'] ?? ($input['verifier_id'] ?? 2);
$stmtUser = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmtUser->execute([$currentUserId]);
$user = $stmtUser->fetch();

if (!$user) {
    // Fallback to Katim or Kabalmon
    $user = [
        'id' => 2,
        'name' => 'Andreo Yustiantoro Anjaya, ST',
        'nip' => '19770506 200803 1 001',
        'jabatan' => 'Ketua Tim Kerja Montib SFR dan APT',
        'role' => 'koordinator'
    ];
}

// 1. ACTION: SUBMIT DRAFT TO PELAPORAN
if ($action === 'submit_draft') {
    $reportIds = $input['report_ids'] ?? [$reportId];
    if (empty($reportIds)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Tidak ada draft yang dipilih untuk disubmit.']);
        exit;
    }

    try {
        $inQuery = implode(',', array_fill(0, count($reportIds), '?'));
        // Validasi bahwa user yang login tercantum pada Surat Tugas (SPT) setiap laporan yang disubmit
        $stCheck = $pdo->prepare("SELECT id, report_code, user_id, technical_data FROM monitoring_reports WHERE id IN ($inQuery)");
        $stCheck->execute($reportIds);
        $targetReps = $stCheck->fetchAll(PDO::FETCH_ASSOC);
        foreach ($targetReps as $tr) {
            if (!isUserInSptOfficers($user, $tr)) {
                http_response_code(403);
                echo json_encode([
                    'success' => false,
                    'message' => "Akses ditolak: Hanya petugas yang namanya tercantum pada Surat Tugas (SPT) yang dapat mensubmit laporan {$tr['report_code']}."
                ]);
                exit;
            }
        }

        $stmtSubmit = $pdo->prepare("
            UPDATE monitoring_reports 
            SET status = 'submitted',
                user_id = ?,
                updated_at = datetime('now') 
            WHERE id IN ($inQuery) AND status IN ('draft', 'revision')
        ");
        $stmtSubmit->execute(array_merge([$currentUserId], $reportIds));
        $affected = $stmtSubmit->rowCount();

        // Notifikasi ke Katim & Kabalmon
        $stmtKoord = $pdo->query("SELECT id FROM users WHERE role IN ('koordinator', 'kepala_balai', 'admin')");
        $recipients = $stmtKoord->fetchAll(PDO::FETCH_COLUMN);

        foreach ($recipients as $recId) {
            $stmtNotif = $pdo->prepare("INSERT INTO notifications (user_id, title, message, link) VALUES (?, ?, ?, ?)");
            $stmtNotif->execute([
                $recId,
                "Laporan Masuk untuk Verifikasi",
                "Ada {$affected} laporan baru yang telah disubmit dan menunggu verifikasi serta tanda tangan digital Anda.",
                "verification.php?status=submitted"
            ]);
        }

        echo json_encode([
            'success' => true,
            'message' => "{$affected} laporan berhasil disubmit ke Menu Pelaporan!",
            'affected' => $affected
        ]);
        exit;
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Gagal submit laporan: ' . $e->getMessage()]);
        exit;
    }
}

// 2. ACTION: VERIFIKASI & TANDA TANGAN DIGITAL (KATIM / KABALMON)
if (!$reportId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ID laporan tidak valid.']);
    exit;
}

$stmtRep = $pdo->prepare("
    SELECT r.*, c.name as category_name, c.code as category_code
    FROM monitoring_reports r
    JOIN monitoring_categories c ON r.category_id = c.id
    WHERE r.id = ?
");
$stmtRep->execute([$reportId]);
$rep = $stmtRep->fetch();

if (!$rep) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Laporan tidak ditemukan.']);
    exit;
}

$designatedKatim = getDesignatedKatimForReport($rep, $pdo);
$kabalmonUser = getKabalmonUser();

$isUserKabalmon = ($user['id'] == $kabalmonUser['id'] || $user['role'] === 'kepala_balai');
$isUserDesignatedKatim = ($user['id'] == $designatedKatim['id']);
$isUserAdmin = ($user['role'] === 'admin');

// Auto detect roleType if not specified
if (empty($roleType)) {
    if ($isUserKabalmon) {
        $roleType = 'kabalmon';
    } else {
        $roleType = 'katim';
    }
}

// Otorisasi Hak Akses Verifikasi Berjenjang (ketat: hanya Katim berwenang untuk Nodin Katim & hanya Kabalmon untuk Nodin/Disposisi Kabalmon)
if ($roleType === 'kabalmon') {
    if (!$isUserKabalmon) {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'Akses ditolak: Verifikasi Kepala Balai (Kabalmon) hanya dapat dilakukan melalui akun resmi Kepala Balai (Pak Edi Mulyono, S.Kom, M.M).'
        ]);
        exit;
    }
} elseif ($roleType === 'katim') {
    if (!$isUserDesignatedKatim) {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => "Akses ditolak: Verifikasi Katim untuk kegiatan '{$rep['category_name']}' merupakan kewenangan {$designatedKatim['name']} ({$designatedKatim['type_label']})."
        ]);
        exit;
    }
}

// Objek data penandatangan resmi
$signerKatim = $designatedKatim;
if ($isUserDesignatedKatim && !empty($user['nip'])) {
    $signerKatim['name'] = $user['name'] ?: $designatedKatim['name'];
    $signerKatim['nip'] = $user['nip'] ?: $designatedKatim['nip'];
    $signerKatim['jabatan'] = $user['jabatan'] ?: $designatedKatim['jabatan'];
}

$signerKabalmon = $kabalmonUser;
if ($isUserKabalmon && !empty($user['nip'])) {
    $signerKabalmon['name'] = $user['name'] ?: $kabalmonUser['name'];
    $signerKabalmon['nip'] = $user['nip'] ?: $kabalmonUser['nip'];
    $signerKabalmon['jabatan'] = $user['jabatan'] ?: $kabalmonUser['jabatan'];
}

try {
    $now = date('Y-m-d H:i:s');

    if ($roleType === 'katim') {
        // --- VERIFIKASI OLEH KATIM ---
        if ($status === 'verified' || $status === 'verified_katim') {
            // Katim menyetujui -> status naik ke 'verified_katim' (menunggu Kabalmon)
            $targetStatus = 'verified_katim';
            $katimSig = generateDigitalSignature($signerKatim, $rep, 'katim', $notes);
            $notaDinasKatim = generateNotaDinasKatimData($pdo, $rep, $signerKatim, $notes);

            $stmtUp = $pdo->prepare("
                UPDATE monitoring_reports
                SET status = ?,
                    katim_verified_by = ?,
                    katim_verified_at = ?,
                    katim_signature = ?,
                    katim_notes = ?,
                    nota_dinas_katim = ?,
                    updated_at = ?
                WHERE id = ?
            ");
            $stmtUp->execute([
                $targetStatus,
                $signerKatim['id'],
                $now,
                json_encode($katimSig),
                $notes,
                json_encode($notaDinasKatim),
                $now,
                $reportId
            ]);

            // Kirim notifikasi ke Kepala Balai bahwa laporan telah siap disahkan
            $stmtKabal = $pdo->query("SELECT id FROM users WHERE role = 'kepala_balai' OR id = 1");
            while ($kbId = $stmtKabal->fetchColumn()) {
                $stmtNotif = $pdo->prepare("INSERT INTO notifications (user_id, title, message, link) VALUES (?, ?, ?, ?)");
                $stmtNotif->execute([
                    $kbId,
                    "Menunggu Pengesahan: " . $rep['report_code'],
                    "Laporan '{$rep['title']}' telah diverifikasi oleh Katim {$signerKatim['name']} dan menunggu pengesahan digital Anda.",
                    "report_detail.php?id=" . $reportId
                ]);
            }

            // Notifikasi ke petugas pembuat laporan
            $stmtNotifOwner = $pdo->prepare("INSERT INTO notifications (user_id, title, message, link) VALUES (?, ?, ?, ?)");
            $stmtNotifOwner->execute([
                $rep['user_id'],
                "Laporan Diverifikasi Katim: " . $rep['report_code'],
                "Laporan '{$rep['title']}' telah ditandatangani digital oleh Katim {$signerKatim['name']} dan diteruskan ke Kepala Balai.",
                "report_detail.php?id=" . $reportId
            ]);

            echo json_encode([
                'success' => true,
                'message' => "Laporan berhasil diverifikasi dan ditandatangani digital oleh Ketua Tim ({$signerKatim['name']})! Kini diteruskan ke Kepala Balai.",
                'status' => $targetStatus,
                'signature' => $katimSig
            ]);
            exit;

        } elseif ($status === 'revision') {
            // Katim mengembalikan untuk revisi
            $stmtUp = $pdo->prepare("
                UPDATE monitoring_reports
                SET status = 'revision',
                    katim_verified_by = ?,
                    katim_verified_at = ?,
                    katim_notes = ?,
                    verification_notes = ?,
                    updated_at = ?
                WHERE id = ?
            ");
            $stmtUp->execute([$signerKatim['id'], $now, $notes, $notes, $now, $reportId]);

            $stmtNotif = $pdo->prepare("INSERT INTO notifications (user_id, title, message, link) VALUES (?, ?, ?, ?)");
            $stmtNotif->execute([
                $rep['user_id'],
                "Perlu Revisi (Katim): " . $rep['report_code'],
                "Ketua Tim {$signerKatim['name']} menginstruksikan revisi pada laporan '{$rep['title']}'. Catatan: {$notes}",
                "report_detail.php?id=" . $reportId
            ]);

            echo json_encode([
                'success' => true,
                'message' => 'Laporan dikembalikan ke petugas untuk revisi teknis.',
                'status' => 'revision'
            ]);
            exit;

        } else {
            // Tolak
            $stmtUp = $pdo->prepare("
                UPDATE monitoring_reports
                SET status = 'rejected',
                    katim_notes = ?,
                    updated_at = ?
                WHERE id = ?
            ");
            $stmtUp->execute([$notes, $now, $reportId]);

            echo json_encode([
                'success' => true,
                'message' => 'Laporan telah ditolak.',
                'status' => 'rejected'
            ]);
            exit;
        }

    } elseif ($roleType === 'kabalmon') {
        // --- VERIFIKASI & PENGESAHAN OLEH KABALMON ---
        if ($status === 'verified') {
            $kabalmonSig = generateDigitalSignature($signerKabalmon, $rep, 'kabalmon', $notes);
            $notaDinasKabalmon = generateNotaDinasKabalmonData($pdo, $rep, $signerKabalmon, $notes);

            // Jika Katim belum menandatangani, buatkan signature Katim default dan Nota Dinas Katim secara dinamis
            $katimBy = $rep['katim_verified_by'] ?? $designatedKatim['id'];
            $katimAt = $rep['katim_verified_at'] ?? $now;
            $katimSigData = $rep['katim_signature'];
            $katimNotaDinasData = $rep['nota_dinas_katim'];

            if (empty($katimSigData)) {
                $katimSigData = json_encode(generateDigitalSignature($signerKatim, $rep, 'katim', 'Diverifikasi teknis.'));
            }
            if (empty($katimNotaDinasData)) {
                $katimNotaDinasData = json_encode(generateNotaDinasKatimData($pdo, $rep, $signerKatim, 'Diverifikasi teknis oleh Katim.'));
            }

            $stmtUp = $pdo->prepare("
                UPDATE monitoring_reports
                SET status = 'verified',
                    katim_verified_by = ?,
                    katim_verified_at = ?,
                    katim_signature = ?,
                    kabalmon_verified_by = ?,
                    kabalmon_verified_at = ?,
                    kabalmon_signature = ?,
                    kabalmon_notes = ?,
                    nota_dinas_katim = ?,
                    nota_dinas_kabalmon = ?,
                    verified_by = ?,
                    verified_at = ?,
                    verification_notes = ?,
                    updated_at = ?
                WHERE id = ?
            ");
            $stmtUp->execute([
                $katimBy,
                $katimAt,
                $katimSigData,
                $signerKabalmon['id'],
                $now,
                json_encode($kabalmonSig),
                $notes,
                $katimNotaDinasData,
                json_encode($notaDinasKabalmon),
                $signerKabalmon['id'],
                $now,
                $notes,
                $now,
                $reportId
            ]);

            // Notifikasi ke petugas dan katim bahwa laporan telah resmi disahkan
            $stmtNotifOwner = $pdo->prepare("INSERT INTO notifications (user_id, title, message, link) VALUES (?, ?, ?, ?)");
            $stmtNotifOwner->execute([
                $rep['user_id'],
                "Laporan Telah Disahkan Kabalmon: " . $rep['report_code'],
                "Laporan '{$rep['title']}' telah resmi disahkan dan ditandatangani digital oleh Kepala Balai Monitor Samarinda.",
                "report_detail.php?id=" . $reportId
            ]);

            echo json_encode([
                'success' => true,
                'message' => 'Laporan berhasil disahkan dan ditandatangani digital oleh Kepala Balai (Kabalmon)! Status: Sah & Terverifikasi Lengkap.',
                'status' => 'verified',
                'signature' => $kabalmonSig
            ]);
            exit;

        } elseif ($status === 'revision') {
            // Kabalmon minta revisi
            $stmtUp = $pdo->prepare("
                UPDATE monitoring_reports
                SET status = 'revision',
                    kabalmon_verified_by = ?,
                    kabalmon_verified_at = ?,
                    kabalmon_notes = ?,
                    verification_notes = ?,
                    updated_at = ?
                WHERE id = ?
            ");
            $stmtUp->execute([$signerKabalmon['id'], $now, $notes, $notes, $now, $reportId]);

            $stmtNotif = $pdo->prepare("INSERT INTO notifications (user_id, title, message, link) VALUES (?, ?, ?, ?)");
            $stmtNotif->execute([
                $rep['user_id'],
                "Perlu Revisi (Kepala Balai): " . $rep['report_code'],
                "Kepala Balai menginstruksikan revisi pada laporan '{$rep['title']}'. Catatan: {$notes}",
                "report_detail.php?id=" . $reportId
            ]);

            echo json_encode([
                'success' => true,
                'message' => 'Laporan dikembalikan oleh Kepala Balai untuk revisi.',
                'status' => 'revision'
            ]);
            exit;
        } else {
            // Tolak
            $stmtUp = $pdo->prepare("
                UPDATE monitoring_reports
                SET status = 'rejected',
                    kabalmon_notes = ?,
                    updated_at = ?
                WHERE id = ?
            ");
            $stmtUp->execute([$notes, $now, $reportId]);

            echo json_encode([
                'success' => true,
                'message' => 'Laporan ditolak oleh Kepala Balai.',
                'status' => 'rejected'
            ]);
            exit;
        }
    } else {
        // Fallback standard update
        $stmtUp = $pdo->prepare("
            UPDATE monitoring_reports
            SET status = ?,
                verified_by = ?,
                verified_at = ?,
                verification_notes = ?,
                updated_at = ?
            WHERE id = ?
        ");
        $stmtUp->execute([$status, $user['id'], $now, $notes, $now, $reportId]);

        echo json_encode([
            'success' => true,
            'message' => 'Status laporan berhasil diperbarui.',
            'status' => $status
        ]);
        exit;
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Gagal verifikasi: ' . $e->getMessage()]);
    exit;
}
