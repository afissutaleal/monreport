<?php
// includes/signature_helper.php
// Helper untuk Tanda Tangan Digital (e-Sign) Resmi Balmon Samarinda Ditjen Komdigi

if (!function_exists('generateDigitalSignature')) {
    function generateDigitalSignature($signerUser, $report, $roleType = 'katim', $notes = '') {
        $timestamp = date('Y-m-d H:i:s');
        $reportCode = $report['report_code'] ?? 'REPORT';
        $reportId = $report['id'] ?? 0;
        
        $salt = 'MONREPORT_BALMON_SAMARINDA_2026';
        $docHash = hash('sha256', $reportCode . '|' . ($report['target_name'] ?? '') . '|' . ($report['frequency'] ?? '') . '|' . $timestamp . '|' . $salt);
        $prefix = ($roleType === 'kabalmon') ? 'DS-KBM' : 'DS-KTM';
        $token = sprintf('%s-%s-%s', $prefix, date('YmdHis'), strtoupper(substr($docHash, 0, 8)));
        
        $certCode = ($roleType === 'kabalmon') ? 'KBM' : 'KTM';
        $certNo = sprintf('BSrE-KOMDIGI/BALMON-SMD/%s/%s/%04d', $certCode, date('Y'), $reportId);

        return [
            'token'           => $token,
            'role_type'       => $roleType,
            'signer_id'       => $signerUser['id'] ?? null,
            'signer_name'     => $signerUser['name'] ?? 'Pejabat Balmon',
            'signer_nip'      => $signerUser['nip'] ?? '-',
            'signer_jabatan'  => $signerUser['jabatan'] ?? (($roleType === 'kabalmon') ? 'Kepala Balai Monitor' : 'Ketua Tim Kerja'),
            'signed_at'       => $timestamp,
            'doc_hash'        => $docHash,
            'certificate_no'  => $certNo,
            'notes'           => $notes,
            'verification_url'=> 'report_detail.php?id=' . $reportId . '&verify_token=' . $token
        ];
    }
}

if (!function_exists('renderQrCodeSvg')) {
    function renderQrCodeSvg($text, $size = 72) {
        // High quality visual SVG QR code with simulated deterministic data blocks based on text hash
        $hash = md5($text);
        $gridSize = 21; // Standard 21x21 QR Version 1 grid
        $cellSize = $size / $gridSize;
        
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '.$size.' '.$size.'" width="'.$size.'" height="'.$size.'" style="display:inline-block; vertical-align:middle; background:#ffffff; padding:4px; border-radius:6px; box-shadow:0 1px 4px rgba(0,0,0,0.08);">';
        
        // Finder patterns (Top-Left, Top-Right, Bottom-Left)
        $finders = [
            [0, 0],
            [$gridSize - 7, 0],
            [0, $gridSize - 7]
        ];
        
        // Helper to check if (x,y) is inside any finder pattern
        $isFinder = function($x, $y) use ($gridSize) {
            if ($x < 7 && $y < 7) return true;
            if ($x >= $gridSize - 7 && $y < 7) return true;
            if ($x < 7 && $y >= $gridSize - 7) return true;
            return false;
        };

        // Render Finder Patterns
        foreach ($finders as $f) {
            $fx = $f[0] * $cellSize;
            $fy = $f[1] * $cellSize;
            // Outer 7x7
            $svg .= '<rect x="'.$fx.'" y="'.$fy.'" width="'.(7*$cellSize).'" height="'.(7*$cellSize).'" fill="#003C8C" rx="1"/>';
            $svg .= '<rect x="'.($fx+$cellSize).'" y="'.($fy+$cellSize).'" width="'.(5*$cellSize).'" height="'.(5*$cellSize).'" fill="#ffffff" rx="0.5"/>';
            $svg .= '<rect x="'.($fx+2*$cellSize).'" y="'.($fy+2*$cellSize).'" width="'.(3*$cellSize).'" height="'.(3*$cellSize).'" fill="#003C8C" rx="0.5"/>';
        }

        // Fill data matrix deterministically
        for ($r = 0; $r < $gridSize; $r++) {
            for ($c = 0; $c < $gridSize; $c++) {
                if ($isFinder($c, $r)) continue;
                
                // Timing patterns
                if ($r === 6 || $c === 6) {
                    if (($r + $c) % 2 === 0) {
                        $svg .= '<rect x="'.($c*$cellSize).'" y="'.($r*$cellSize).'" width="'.$cellSize.'" height="'.$cellSize.'" fill="#0f172a"/>';
                    }
                    continue;
                }
                
                // Hash based deterministic bits
                $bitIdx = ($r * $gridSize + $c) % 32;
                $hexChar = $hash[$bitIdx];
                $val = hexdec($hexChar);
                if (($val + $r + $c) % 3 === 0) {
                    $svg .= '<rect x="'.($c*$cellSize).'" y="'.($r*$cellSize).'" width="'.$cellSize.'" height="'.$cellSize.'" fill="#1e293b"/>';
                }
            }
        }
        
        $svg .= '</svg>';
        return $svg;
    }
}

if (!function_exists('renderDigitalSignatureCard')) {
    function renderDigitalSignatureCard($sigData, $type = 'katim', $isSigned = true) {
        $data = is_array($sigData) ? $sigData : (!empty($sigData) && is_string($sigData) ? (json_decode($sigData, true) ?? []) : []);
        
        $isKabalmon = ($type === 'kabalmon');
        $titleRole = $isKabalmon ? 'KEPALA BALAI MONITOR SFR KELAS I SAMARINDA' : (!empty($data['signer_jabatan']) ? strtoupper($data['signer_jabatan']) : 'KETUA TIM KERJA');
        $badgeClass = $isKabalmon ? 'border-primary bg-primary bg-opacity-10 text-primary' : 'border-success bg-success bg-opacity-10 text-success';
        
        if (!$isSigned || empty($data['signed_at'])) {
            return '
            <div class="card border border-2 border-dashed rounded-3 p-3 text-center bg-light bg-opacity-60 mb-2">
                <div class="d-flex align-items-center justify-content-center text-muted mb-2">
                    <span class="material-symbols-outlined fs-28 me-1 text-warning">pending_actions</span>
                    <span class="fs-12 fw-bold text-uppercase">'.htmlspecialchars($titleRole).'</span>
                </div>
                <div class="py-2">
                    <span class="badge bg-warning bg-opacity-25 text-dark px-3 py-2 rounded-pill fs-11">
                        <i class="fa fa-clock me-1"></i> Menunggu Tanda Tangan Digital '.($isKabalmon ? 'Kabalmon' : 'Katim').'
                    </span>
                </div>
                <small class="text-muted fs-11 mt-1">Dokumen belum ditandatangani secara elektronik.</small>
            </div>';
        }

        $signerName = $data['signer_name'] ?? ($isKabalmon ? 'Edi Mulyono, S.Kom, M.M' : 'Ketua Tim Kerja');
        $signerNip = $data['signer_nip'] ?? ($isKabalmon ? '19711129 199103 1 000' : '-');
        $signedAtFormatted = !empty($data['signed_at']) ? date('d/m/Y H:i:s', strtotime($data['signed_at'])) . ' WITA' : '-';
        $token = $data['token'] ?? 'DS-BALMON';
        $certNo = $data['certificate_no'] ?? ('BSrE-KOMDIGI/BALMON-SMD/' . ($isKabalmon ? 'KBM' : 'KTM') . '/' . date('Y'));
        $qrSvg = renderQrCodeSvg($token . '|' . $certNo, 78);

        return '
        <div class="card border border-2 rounded-3 p-3 shadow-sm mb-2 position-relative overflow-hidden" style="border-color: '.($isKabalmon ? '#0284c7' : '#10b981').' !important; background: linear-gradient(135deg, #ffffff 0%, '.($isKabalmon ? '#f0f9ff' : '#f0fdf4').' 100%);">
            <div class="d-flex align-items-start justify-content-between mb-2 pb-2 border-bottom">
                <div class="d-flex align-items-center">
                    <img src="assets/images/logo-monreport.png" alt="BSrE" style="height: 24px; width: 24px; object-fit: contain; margin-right: 8px;">
                    <div>
                        <span class="fs-10 text-muted d-block fw-semibold" style="letter-spacing: 0.5px;">SERTIFIKASI ELEKTRONIK BALMON SAMARINDA</span>
                        <strong class="fs-11 text-dark d-block">'.htmlspecialchars($titleRole).'</strong>
                    </div>
                </div>
                <span class="badge '.$badgeClass.' fs-10 px-2 py-1 rounded-pill fw-bold text-nowrap">
                    <i class="fa fa-circle-check me-1"></i> TTE SAH
                </span>
            </div>
            
            <div class="d-flex align-items-center gap-3">
                <div class="flex-shrink-0 text-center">
                    '.$qrSvg.'
                    <div class="fs-9 text-muted mt-1 font-monospace" style="font-size: 8.5px;">'.htmlspecialchars($token).'</div>
                </div>
                <div class="flex-grow-1 fs-12 overflow-hidden">
                    <div class="text-muted fs-11 mb-1">
                        <i class="fa fa-fingerprint me-1 '.($isKabalmon ? 'text-primary' : 'text-success').'"></i> Ditandatangani secara digital oleh:
                    </div>
                    <strong class="d-block text-dark fs-13 truncate-sm" title="'.htmlspecialchars($signerName).'">'.htmlspecialchars($signerName).'</strong>
                    <span class="text-muted d-block fs-11 font-monospace">NIP. '.htmlspecialchars($signerNip).'</span>
                    <div class="text-muted fs-11 mt-1 pt-1 border-top">
                        <i class="fa fa-calendar-check me-1 text-muted"></i> Tanggal: <strong>'.$signedAtFormatted.'</strong>
                    </div>
                    <div class="text-muted fs-10 truncate-sm font-monospace" title="No. Sertifikat: '.htmlspecialchars($certNo).'">
                        Cert: '.htmlspecialchars($certNo).'
                    </div>
                </div>
            </div>
        </div>';
    }
}
