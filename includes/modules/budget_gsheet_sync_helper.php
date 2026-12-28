<?php
// includes/modules/budget_gsheet_sync_helper.php
// Sinkronisasi Realisasi Anggaran RO U13-U19 & GL 078 Poin 103 dari Google Sheets (.xlsx)

define('DEFAULT_BUDGET_GSHEET_URL', 'https://docs.google.com/spreadsheets/d/16ZYTqRIqGu8If8_7MiionHeCg1X6xoNSzf-nKabMmss/edit?gid=1703670756#gid=1703670756');

function budgetGsheetBuildXlsxUrl(string $rawUrl): string {
    $u = trim($rawUrl);
    if ($u === '') {
        throw new InvalidArgumentException('Link Google Sheets belum diisi.');
    }
    if (preg_match('#https?://docs\.google\.com/spreadsheets/d/([a-zA-Z0-9-_]+)#i', $u, $m)) {
        return 'https://docs.google.com/spreadsheets/d/' . $m[1] . '/export?format=xlsx';
    }
    return $u;
}

function budgetGsheetDownloadBinary(string $url): string {
    $execCurl = static function (bool $verifySsl) use ($url): array {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_TIMEOUT => 35,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_USERAGENT => 'MonReport-Budget-Sync/1.0',
            CURLOPT_SSL_VERIFYPEER => $verifySsl,
        ]);
        $body = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $ct = (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
        $errno = curl_errno($ch);
        $err = curl_error($ch);
        curl_close($ch);
        return ['body' => $body, 'code' => $code, 'ct' => $ct, 'errno' => $errno, 'err' => $err];
    };

    $res = $execCurl(true);
    if ($res['errno'] === 60 || $res['errno'] === 77) {
        $res = $execCurl(false);
    }
    if ($res['errno'] !== 0) {
        throw new RuntimeException('Gagal mengunduh Google Sheets: ' . $res['err']);
    }
    if ($res['code'] !== 200) {
        throw new RuntimeException('Google Sheets mengembalikan HTTP ' . $res['code'] . '. Pastikan akses link disetel ke "Siapa saja yang memiliki link dapat melihat".');
    }
    $body = (string)$res['body'];
    if (stripos($res['ct'], 'text/html') !== false || stripos(ltrim($body), '<!DOCTYPE html') === 0 || stripos(ltrim($body), '<html') === 0) {
        throw new RuntimeException('Link mengembalikan halaman login/HTML, bukan file Excel. Pastikan Google Sheets dibagikan publik (Viewer).');
    }
    if (strlen($body) < 100) {
        throw new RuntimeException('File spreadsheet kosong atau tidak valid.');
    }
    return $body;
}

function budgetXlsxReadRows(ZipArchive $zip, array $sharedStrings, string $sheetPath): array {
    $rawXml = $zip->getFromName($sheetPath);
    if ($rawXml === false) {
        return [];
    }
    $xml = simplexml_load_string($rawXml);
    if (!$xml || !isset($xml->sheetData->row)) {
        return [];
    }
    $result = [];
    foreach ($xml->sheetData->row as $row) {
        $rowNum = (int)$row['r'];
        $cells = [];
        foreach ($row->c as $c) {
            $colRef = preg_replace('/[0-9]/', '', (string)$c['r']);
            $t = (string)$c['t'];
            $v = isset($c->v) ? (string)$c->v : '';
            if ($t === 's' && $v !== '') {
                $v = $sharedStrings[(int)$v] ?? '';
            } elseif ($t === 'inlineStr' && isset($c->is->t)) {
                $v = (string)$c->is->t;
            }
            $cells[$colRef] = trim($v);
        }
        $result[$rowNum] = $cells;
    }
    return $result;
}

function budgetXlsxNum(array $row, string $col): float {
    $val = $row[$col] ?? '';
    if ($val === '' || $val === '-') {
        return 0.0;
    }
    return is_numeric($val) ? (float)$val : 0.0;
}

function budgetSyncRoFromGoogleSheet(PDO $pdo, int $year = 2026, string $sheetUrl = DEFAULT_BUDGET_GSHEET_URL): array {
    $tmpFile = tempnam(sys_get_temp_dir(), 'mr_bgt_');
    try {
        if (!class_exists('ZipArchive')) {
            throw new RuntimeException('Ekstensi PHP ZipArchive tidak tersedia.');
        }
        $xlsxUrl = budgetGsheetBuildXlsxUrl($sheetUrl);
        $binary = budgetGsheetDownloadBinary($xlsxUrl);
        file_put_contents($tmpFile, $binary);

        $zip = new ZipArchive();
        if ($zip->open($tmpFile) !== true) {
            throw new RuntimeException('Gagal membuka file spreadsheet (.xlsx).');
        }

        $shared = [];
        if ($zip->locateName('xl/sharedStrings.xml') !== false) {
            $ss = simplexml_load_string($zip->getFromName('xl/sharedStrings.xml'));
            if ($ss && isset($ss->si)) {
                foreach ($ss->si as $si) {
                    $txt = '';
                    if (isset($si->t)) {
                        $txt = (string)$si->t;
                    } elseif (isset($si->r)) {
                        foreach ($si->r as $r) {
                            $txt .= (string)$r->t;
                        }
                    }
                    $shared[] = $txt;
                }
            }
        }

        $wb = simplexml_load_string($zip->getFromName('xl/workbook.xml'));
        $rels = simplexml_load_string($zip->getFromName('xl/_rels/workbook.xml.rels'));
        $relMap = [];
        foreach ($rels->Relationship as $rel) {
            $relMap[(string)$rel['Id']] = (string)$rel['Target'];
        }

        $sheetU13 = null;
        $sheet078 = null;
        foreach ($wb->sheets->sheet as $s) {
            $name = strtoupper(trim((string)$s['name']));
            $rid = (string)$s->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
            $target = 'xl/' . ltrim($relMap[$rid] ?? '', '/');
            if (str_contains($name, 'U13')) {
                $sheetU13 = $target;
            } elseif (str_contains($name, '078')) {
                $sheet078 = $target;
            }
        }

        if (!$sheetU13 || !$sheet078) {
            $zip->close();
            throw new RuntimeException('Tab "(GL) U13-U19" atau "(GL) 078" tidak ditemukan di Google Sheets.');
        }

        $rowsU13 = budgetXlsxReadRows($zip, $shared, $sheetU13);
        $rows078 = budgetXlsxReadRows($zip, $shared, $sheet078);
        $zip->close();

        $monthCols = ['D','E','F','G','H','I','J','K','L','M','N','O'];
        $parsedItems = [];
        $sortOrder = 1;

        // 1. Parse (GL) U13-U19
        $uCodeMap = [
            'U13' => 'RO 13',
            'U14' => 'RO 14',
            'U15' => 'RO 15',
            'U16' => 'RO 16',
            'U17' => 'RO 17',
            'U18' => 'RO 18',
            'U19' => 'RO U19',
        ];
        $currentIdx = -1;
        foreach ($rowsU13 as $r) {
            $colA = strtoupper(trim((string)($r['A'] ?? '')));
            $colB = trim((string)($r['B'] ?? ''));

            if ($colA === 'TOTAL') {
                break;
            }

            if (isset($uCodeMap[$colA])) {
                $pagu = budgetXlsxNum($r, 'C');
                $months = [];
                foreach ($monthCols as $mc) {
                    $months[] = budgetXlsxNum($r, $mc);
                }
                $real = budgetXlsxNum($r, 'P');
                $sisa = $pagu - $real;
                $pct = $pagu > 0 ? round(($real / $pagu) * 100, 2) : 0.0;

                $parsedItems[] = [
                    'ro_code' => $uCodeMap[$colA],
                    'ro_group' => 'monitoring',
                    'uraian' => $colB,
                    'pagu' => $pagu,
                    'months' => $months,
                    'realisasi' => $real,
                    'sisa' => $sisa,
                    'pct' => $pct,
                    'subs' => [],
                    'sort' => $sortOrder++,
                ];
                $currentIdx = count($parsedItems) - 1;
                continue;
            }

            if ($currentIdx >= 0 && str_starts_with($colB, '-')) {
                $subName = trim(ltrim($colB, '- '));
                $sp = budgetXlsxNum($r, 'C');
                $sr = budgetXlsxNum($r, 'P');
                if ($sp > 0 || $sr > 0) {
                    $parsedItems[$currentIdx]['subs'][] = [
                        'nama' => $subName,
                        'pagu' => $sp,
                        'realisasi' => $sr,
                        'sisa' => $sp - $sr,
                    ];
                }
            }
        }

        // 2. Parse (GL) 078 Poin 103 (A - F)
        $in103 = false;
        $currentIdx = -1;
        $valid103Letters = ['A','B','C','D','E','F'];
        foreach ($rows078 as $r) {
            $colA = strtoupper(trim((string)($r['A'] ?? '')));
            $colB = trim((string)($r['B'] ?? ''));

            if (!$in103) {
                if (str_starts_with($colA, '103')) {
                    $in103 = true;
                }
                continue;
            }

            if (preg_match('/^[0-9]+(\.0)?$/', $colA) && !str_starts_with($colA, '103')) {
                break;
            }

            if (in_array($colA, $valid103Letters, true)) {
                $pagu = budgetXlsxNum($r, 'C');
                $months = [];
                foreach ($monthCols as $mc) {
                    $months[] = budgetXlsxNum($r, $mc);
                }
                $real = budgetXlsxNum($r, 'P');
                $sisa = $pagu - $real;
                $pct = $pagu > 0 ? round(($real / $pagu) * 100, 2) : 0.0;

                $parsedItems[] = [
                    'ro_code' => 'GL 078 · 103.' . $colA,
                    'ro_group' => 'sarpras',
                    'uraian' => $colB,
                    'pagu' => $pagu,
                    'months' => $months,
                    'realisasi' => $real,
                    'sisa' => $sisa,
                    'pct' => $pct,
                    'subs' => [],
                    'sort' => $sortOrder++,
                ];
                $currentIdx = count($parsedItems) - 1;
                continue;
            }

            if ($colA === 'G' || str_contains(strtoupper($colB), 'TINDAK LANJUT')) {
                // Batas akhir 103.A - 103.F
                $currentIdx = -1;
                continue;
            }

            if ($currentIdx >= 0 && str_starts_with($colB, '-')) {
                $subName = trim(ltrim($colB, '- '));
                $sp = budgetXlsxNum($r, 'C');
                $sr = budgetXlsxNum($r, 'P');
                if ($sp > 0 || $sr > 0) {
                    $parsedItems[$currentIdx]['subs'][] = [
                        'nama' => $subName,
                        'pagu' => $sp,
                        'realisasi' => $sr,
                        'sisa' => $sp - $sr,
                    ];
                }
            }
        }

        if (empty($parsedItems)) {
            throw new RuntimeException('Tidak ada baris RO U13–U19 atau GL 078 · 103 yang terbaca dari Google Sheets.');
        }

        // Pastikan tabel ada dulu
        if (function_exists('monBudgetEnsureAndLoad')) {
            monBudgetEnsureAndLoad($pdo, $year);
        }

        $pdo->beginTransaction();
        $pdo->prepare("DELETE FROM monitoring_budget_ro WHERE year = ?")->execute([$year]);
        $ins = $pdo->prepare("
            INSERT INTO monitoring_budget_ro (year, ro_code, ro_group, uraian, pagu, monthly_json, realisasi, sisa, pct, sub_items_json, sort_order)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        foreach ($parsedItems as $s) {
            $ins->execute([
                $year,
                $s['ro_code'],
                $s['ro_group'],
                $s['uraian'],
                $s['pagu'],
                json_encode($s['months']),
                $s['realisasi'],
                $s['sisa'],
                $s['pct'],
                json_encode($s['subs'], JSON_UNESCAPED_UNICODE),
                $s['sort'],
            ]);
        }
        $pdo->commit();

        return ['ok' => true, 'count' => count($parsedItems)];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'error' => $e->getMessage()];
    } finally {
        if (is_file($tmpFile)) {
            @unlink($tmpFile);
        }
    }
}
