<?php
/**
 * Helper terpusat untuk menghubungkan Lampiran SPT pada laporan & Pelaporan/TTE
 * dengan link PDF/Google Drive dari tabel monitoring_schedules (hasil sinkronisasi spreadsheet kalender).
 */

if (!function_exists('monConvertDriveUrl')) {
    function monConvertDriveUrl(string $rawUrl): array {
        $u = trim($rawUrl);
        if ($u === '') {
            return ['raw_url' => '', 'preview_url' => '', 'download_url' => ''];
        }
        if (preg_match('~/file/d/([a-zA-Z0-9_-]+)~', $u, $m) || preg_match('~[?&]id=([a-zA-Z0-9_-]+)~', $u, $m)) {
            $id = $m[1];
            return [
                'raw_url'      => $u,
                'preview_url'  => 'https://drive.google.com/file/d/' . $id . '/preview',
                'download_url' => 'https://drive.google.com/uc?export=download&id=' . $id,
            ];
        }
        return [
            'raw_url'      => $u,
            'preview_url'  => $u,
            'download_url' => $u,
        ];
    }
}

if (!function_exists('monGetScheduleSptUrlMap')) {
    function monGetScheduleSptUrlMap(PDO $pdo): array {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }
        $cache = [];
        try {
            $rows = $pdo->query("SELECT spt_number, spt_file_url FROM monitoring_schedules WHERE spt_file_url IS NOT NULL AND TRIM(spt_file_url) != '' ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $r) {
                $num = strtolower(preg_replace('/\s+/', '', trim((string)($r['spt_number'] ?? ''))));
                $url = trim((string)($r['spt_file_url'] ?? ''));
                if ($num !== '' && $url !== '' && !isset($cache[$num])) {
                    $cache[$num] = $url;
                }
            }
        } catch (Throwable $e) {
            // Abaikan jika kolom spt_file_url belum tersedia
        }
        return $cache;
    }
}

if (!function_exists('monExtractReportSptNumbers')) {
    function monExtractReportSptNumbers(array $report, array $tech): array {
        $candidates = [];
        $push = function ($val) use (&$candidates) {
            $s = trim((string)$val);
            if ($s !== '' && $s !== '-' && !in_array($s, $candidates, true)) {
                $candidates[] = $s;
            }
        };

        if (!empty($tech['spt_data']['spt_numbers']) && is_array($tech['spt_data']['spt_numbers'])) {
            foreach ($tech['spt_data']['spt_numbers'] as $sn) {
                $push($sn);
            }
        }
        if (!empty($tech['spt_data']['weekly_spts']) && is_array($tech['spt_data']['weekly_spts'])) {
            foreach ($tech['spt_data']['weekly_spts'] as $ws) {
                if (is_array($ws) && !empty($ws['spt_number'])) {
                    $push($ws['spt_number']);
                }
            }
        }
        $push($tech['spt_data']['spt_number'] ?? '');
        $push($tech['raw_row']['spt_no'] ?? '');
        $push($tech['warrant_number'] ?? '');
        $push($tech['spt_number'] ?? '');

        if (!empty($report['title']) && preg_match('/\b(\d+\/BALMON\.64\/[^\s\]\)]+)/i', (string)$report['title'], $m)) {
            $push($m[1]);
        }

        return $candidates;
    }
}

if (!function_exists('monResolveReportSptLinks')) {
    function monResolveReportSptLinks(PDO $pdo, array $report, array $tech): array {
        $urlMap = monGetScheduleSptUrlMap($pdo);
        if (empty($urlMap)) {
            return [];
        }
        $nums = monExtractReportSptNumbers($report, $tech);
        $links = [];
        $seenUrls = [];
        foreach ($nums as $sn) {
            $norm = strtolower(preg_replace('/\s+/', '', $sn));
            if ($norm !== '' && isset($urlMap[$norm])) {
                $rawUrl = $urlMap[$norm];
                if (isset($seenUrls[$rawUrl])) {
                    continue;
                }
                $seenUrls[$rawUrl] = true;
                $conv = monConvertDriveUrl($rawUrl);
                $links[] = [
                    'spt_number'   => $sn,
                    'raw_url'      => $conv['raw_url'],
                    'preview_url'  => $conv['preview_url'],
                    'download_url' => $conv['download_url'],
                ];
            }
        }
        return $links;
    }
}

if (!function_exists('monRenderScheduleSptPreviewHtml')) {
    function monRenderScheduleSptPreviewHtml(array $sptLinks, string $fallbackSpt = '', bool $isPrint = false): string {
        ob_start();
        if (function_exists('sfrOfficialCommonCss')) {
            echo sfrOfficialCommonCss();
        }
        ?>
        <div class="<?= $isPrint ? '' : 'sfr-sheet-wrap' ?>">
            <?php if (!empty($sptLinks)): ?>
                <?php foreach ($sptLinks as $idx => $lk): ?>
                    <div class="sfr-sheet sfr-sheet-a4 sfr-sheet-body" style="padding: 8mm;">
                        <div class="sfr-screen-only" style="display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap; padding:6px 10px; margin-bottom:8px; background:#F8FAFC; border:1px solid #CBD5E1; border-radius:8px; font-size:9.5pt;">
                            <span>
                                <i class="fa-solid fa-file-pdf" style="color:#DC2626; margin-right:6px;"></i>
                                <strong>SPT <?= count($sptLinks) > 1 ? ($idx + 1) . '/' . count($sptLinks) . ' — ' : '' ?><?= htmlspecialchars($lk['spt_number']) ?></strong>
                                <span style="margin-left:6px; font-size:8pt; color:#059669; font-weight:700;">&bull; Sumber: Spreadsheet Kalender SPT</span>
                            </span>
                            <span style="display:inline-flex; gap:6px;">
                                <a href="<?= htmlspecialchars($lk['download_url']) ?>" target="_blank" rel="noopener" style="padding:4px 10px; background:#2563EB; color:#FFFFFF; border-radius:999px; text-decoration:none; font-weight:700; font-size:8.5pt;">Unduh PDF</a>
                                <a href="<?= htmlspecialchars($lk['raw_url']) ?>" target="_blank" rel="noopener" style="padding:4px 10px; background:#DC2626; color:#FFFFFF; border-radius:999px; text-decoration:none; font-weight:700; font-size:8.5pt;">Buka Drive</a>
                            </span>
                        </div>
                        <?php if (!$isPrint): ?>
                            <iframe src="<?= htmlspecialchars($lk['preview_url']) ?>" allow="autoplay" style="width:100%; height:264mm; border:1px solid #E2E8F0; border-radius:4px; background:#FFFFFF;"></iframe>
                        <?php else: ?>
                            <div style="text-align:center; padding:30mm 15mm; border:1pt solid #94A3B8; color:#000000;">
                                <div style="font-weight:700; font-size:13pt; margin-bottom:8pt;">LAMPIRAN SURAT PERINTAH TUGAS (SPT)</div>
                                <div style="font-size:11pt; margin-bottom:6pt;">Nomor SPT: <strong><?= htmlspecialchars($lk['spt_number']) ?></strong></div>
                                <div style="font-size:9.5pt; color:#334155;">Tautan Berkas Spreadsheet Kalender: <?= htmlspecialchars($lk['raw_url']) ?></div>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="sfr-sheet sfr-sheet-a4 sfr-sheet-body">
                    <div style="display:flex; flex-direction:column; justify-content:center; align-items:center; text-align:center; min-height:180mm; padding:18mm 12mm; border:1pt dashed #94A3B8; border-radius:6px; color:#334155;">
                        <div style="font-size:13pt; font-weight:700; color:#0F172A; margin-bottom:6pt;">Link Berkas SPT Belum Tersedia di Spreadsheet Kalender</div>
                        <div style="font-size:10.5pt; max-width:135mm; line-height:1.5;">
                            <?= $fallbackSpt !== '' ? 'Nomor SPT <strong>' . htmlspecialchars($fallbackSpt) . '</strong> belum memiliki tautan file PDF pada spreadsheet Kalender SPT.' : 'Laporan ini belum terhubung dengan nomor SPT yang memiliki tautan file PDF di spreadsheet Kalender SPT.' ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }
}
