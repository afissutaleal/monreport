<?php
// includes/modules/spt_import_helper.php
// Importer CSV/XLSX Jadwal SPT (mendukung format NOMOR SPT DAN SPD 2026 [JAN-DES] dan format ekspor standar)

function sptIsAllowedMonitoringActivity(string $title): bool {
    $t = strtolower(trim($title));
    if ($t === '' || in_array($t, ['januari','februari','maret','april','mei','juni','juli','agustus','september','oktober','november','desember'], true)) {
        return false;
    }
    if (preg_match('/(koordinasi|pelayanan\s+publik|plh\.|beasiswa|laporan\s+keuangan|uji\s+kompetensi|orientation\s+training|lelang\s+barang|halal\s+bihalal|rakerwil|menghadiri\s+undangan|mengikuti\s+rapat|sosialisasi|pemeliharaan\/pengecekan)/i', $t)) {
        return false;
    }
    return (bool)preg_match('/(bergerak|transportable|monitoring\s+hf|\bhf\b|15\s*pita|pemantauan\s+spektrum|inspeksi|penertiban|tibnas|gangguan|radio\s+fm|fm\s+siaran|tv\s+digital|dvb|pengukuran\s+tv|kualitas\s+layanan|\bqos\b|monitoring\s+apt|pendataan\s+apt|mon\s+apt|penertiban\s+apt|\bapt\b|microwavelink|validasi\s+data\s+isr|posko|ramadan|idul\s+fitri|natal|tahun\s+baru|nataru)/i', $t);
}

function ensureSptFileUrlColumn(PDO $pdo): void {
    static $done = false;
    if ($done) return;
    $done = true;
    try {
        $isMysql = function_exists('dbIsMysql') ? dbIsMysql() : ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql');
        if ($isMysql) {
            $cols = $pdo->query("SHOW COLUMNS FROM monitoring_schedules LIKE 'spt_file_url'")->fetchAll();
            if (empty($cols)) {
                $pdo->exec("ALTER TABLE monitoring_schedules ADD COLUMN spt_file_url TEXT NULL");
            }
        } else {
            $cols = $pdo->query("PRAGMA table_info(monitoring_schedules)")->fetchAll(PDO::FETCH_ASSOC);
            $has = false;
            foreach ($cols as $c) {
                if (($c['name'] ?? '') === 'spt_file_url') { $has = true; break; }
            }
            if (!$has) {
                $pdo->exec("ALTER TABLE monitoring_schedules ADD COLUMN spt_file_url TEXT");
            }
        }
    } catch (Throwable $e) {}
}

function sptImportSpreadsheetFile(PDO $pdo, string $filePath, string $ext, int $fallbackLeaderId): int {
    ensureSptFileUrlColumn($pdo);
    $rawRows = [];
    $rawLinks = [];
    if ($ext === 'xlsx') {
        if (!class_exists('ZipArchive')) {
            throw new RuntimeException('Ekstensi PHP ZipArchive tidak tersedia.');
        }
        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new RuntimeException('Gagal membuka file XLSX.');
        }
        $ss = [];
        if (($ssXml = $zip->getFromName('xl/sharedStrings.xml')) !== false && ($sx = @simplexml_load_string($ssXml))) {
            foreach ($sx->si as $si) {
                $txt = isset($si->t) ? (string)$si->t : '';
                if ($txt === '' && isset($si->r)) {
                    foreach ($si->r as $r) $txt .= (string)$r->t;
                }
                $ss[] = $txt;
            }
        }
        $sheetNames = [];
        for ($si = 0; $si < $zip->numFiles; $si++) {
            $fn = $zip->getNameIndex($si);
            if (preg_match('#^xl/worksheets/sheet\d+\.xml$#', (string)$fn)) {
                $sheetNames[] = (string)$fn;
            }
        }
        natsort($sheetNames);
        $allSheetsRows = [];
        $allSheetsLinks = [];
        foreach ($sheetNames as $sn) {
            $sheetXml = $zip->getFromName($sn);
            if ($sheetXml === false || !($xml = @simplexml_load_string($sheetXml))) continue;

            // Parse cell hyperlinks from worksheet & rels
            $cellRefLinks = [];
            $relsName = str_replace('worksheets/', 'worksheets/_rels/', $sn) . '.rels';
            $relsXml = $zip->getFromName($relsName);
            $relMap = [];
            if ($relsXml !== false && ($rx = @simplexml_load_string($relsXml))) {
                foreach ($rx->Relationship as $rel) {
                    $relMap[(string)$rel['Id']] = (string)$rel['Target'];
                }
            }
            $ns = $xml->getNamespaces(true);
            $rNs = $ns['r'] ?? 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
            if (isset($xml->hyperlinks->hyperlink)) {
                foreach ($xml->hyperlinks->hyperlink as $hl) {
                    $rid = (string)$hl->attributes($rNs)['id'];
                    $ref = (string)$hl['ref'];
                    if ($rid !== '' && isset($relMap[$rid]) && preg_match('/^https?:\/\//i', $relMap[$rid])) {
                        $cellRefLinks[$ref] = $relMap[$rid];
                    }
                }
            }

            $sRows = [];
            $sLinks = [];
            foreach ($xml->sheetData->row as $row) {
                $arr = [];
                $rowLinkMap = [];
                foreach ($row->c as $c) {
                    $ref = (string)$c['r'];
                    $colLetters = preg_replace('/\d+/', '', $ref);
                    $idx = 0;
                    for ($i = 0; $i < strlen($colLetters); $i++) $idx = $idx * 26 + (ord($colLetters[$i]) - 64);
                    $idx--;
                    while (count($arr) < $idx) $arr[] = '';
                    $t = (string)$c['t'];
                    $arr[$idx] = trim($t === 's' ? ($ss[(int)$c->v] ?? '') : ($t === 'inlineStr' ? (string)$c->is->t : (string)($c->v ?? '')));
                    if ($ref !== '' && isset($cellRefLinks[$ref])) {
                        $rowLinkMap[$idx] = $cellRefLinks[$ref];
                    }
                }
                if (implode('', $arr) !== '') {
                    $sRows[] = $arr;
                    $sLinks[] = $rowLinkMap;
                }
            }
            if (!empty($sRows)) {
                $allSheetsRows[] = $sRows;
                $allSheetsLinks[] = $sLinks;
            }
        }
        $zip->close();

        $rawRows = $allSheetsRows[0] ?? [];
        $rawLinks = $allSheetsLinks[0] ?? [];
        foreach ($allSheetsRows as $sIdx => $sRows) {
            foreach (array_slice($sRows, 0, 20) as $sr) {
                $j = strtolower(implode(' ', $sr));
                if (strpos($j, 'spt') !== false && (strpos($j, 'dalam rangka') !== false || strpos($j, 'judul') !== false || strpos($j, 'kegiatan') !== false || strpos($j, 'uraian') !== false || strpos($j, 'perihal') !== false || strpos($j, 'tugas') !== false)) {
                    $rawRows = $sRows;
                    $rawLinks = $allSheetsLinks[$sIdx] ?? [];
                    break 2;
                }
            }
        }
    } else {
        if (($h = fopen($filePath, 'rb')) !== false) {
            $firstLine = fgets($h);
            rewind($h);
            $delim = ($firstLine !== false && substr_count($firstLine, ';') > substr_count($firstLine, ',')) ? ';' : ',';
            while (($d = fgetcsv($h, 0, $delim)) !== false) {
                if ($d !== [null] && !empty($d)) {
                    $rawRows[] = array_map(static fn($v) => trim((string)$v), $d);
                }
            }
            fclose($h);
        }
    }

    // Detect header row & map columns
    $colMap = [];
    $dataStartIdx = -1;
    $isJanDesFormat = false;
    foreach ($rawRows as $ri => $r) {
        $joined = strtolower(implode(' ', $r));
        if (strpos($joined, 'spt') !== false && (strpos($joined, 'dalam rangka') !== false || strpos($joined, 'judul') !== false || strpos($joined, 'kegiatan') !== false || strpos($joined, 'uraian') !== false || strpos($joined, 'perihal') !== false || strpos($joined, 'tugas') !== false || strpos($joined, 'title') !== false)) {
            if (strpos($joined, 'dalam rangka') !== false) {
                $isJanDesFormat = true;
            }
            foreach ($r as $ci => $hName) {
                $hn = strtolower(trim((string)$hName));
                if ($hn === '') continue;
                if (!isset($colMap['spt_number']) && strpos($hn, 'spt') !== false && (strpos($hn, 'no') !== false || strpos($hn, 'nomor') !== false || $hn === 'spt_number' || $hn === 'spt')) $colMap['spt_number'] = $ci;
                elseif (!isset($colMap['spt_date']) && (strpos($hn, 'keluar') !== false || $hn === 'spt_date' || strpos($hn, 'tgl spt') !== false || strpos($hn, 'tanggal spt') !== false)) $colMap['spt_date'] = $ci;
                elseif ($hn === 'dalam rangka' || (!isset($colMap['title']) && strpos($hn, 'renlak') === false && (strpos($hn, 'judul') !== false || strpos($hn, 'kegiatan') !== false || strpos($hn, 'uraian') !== false || strpos($hn, 'perihal') !== false || strpos($hn, 'tugas') !== false || $hn === 'title'))) $colMap['title'] = $ci;
                elseif (!isset($colMap['location']) && (strpos($hn, 'tujuan') !== false || strpos($hn, 'lokasi') !== false || strpos($hn, 'kota') !== false || strpos($hn, 'tempat') !== false || $hn === 'location')) $colMap['location'] = $ci;
                elseif (!isset($colMap['target_object']) && (strpos($hn, 'objek') !== false || strpos($hn, 'target') !== false)) $colMap['target_object'] = $ci;
                elseif (!isset($colMap['start_date']) && (strpos($hn, 'mulai') !== false || strpos($hn, 'awal') !== false || strpos($hn, 'berangkat') !== false || strpos($hn, 'dari') !== false || $hn === 'start_date')) $colMap['start_date'] = $ci;
                elseif (!isset($colMap['end_date']) && (strpos($hn, 'selesai') !== false || strpos($hn, 'akhir') !== false || strpos($hn, 'kembali') !== false || strpos($hn, 'sampai') !== false || $hn === 'end_date' || ($isJanDesFormat && $hn === 'tanggal'))) $colMap['end_date'] = $ci;
                elseif (!isset($colMap['leader']) && ($hn === 'nama' || strpos($hn, 'ketua') !== false)) $colMap['leader'] = $ci;
                elseif (!isset($colMap['member_names']) && (strpos($hn, 'anggota') !== false || strpos($hn, 'petugas') !== false || strpos($hn, 'pelaksana') !== false || $hn === 'member_names')) $colMap['member_names'] = $ci;
                elseif (!isset($colMap['sppd']) && $hn === 'sppd') $colMap['sppd'] = $ci;
                elseif (!isset($colMap['status']) && $hn === 'status') $colMap['status'] = $ci;
                elseif (!isset($colMap['notes']) && (strpos($hn, 'ket') !== false || $hn === 'notes')) $colMap['notes'] = $ci;
            }
            $dataStartIdx = $ri + 1;
            break;
        }
    }

    if ($dataStartIdx < 0 || !isset($colMap['spt_number']) || !isset($colMap['title'])) {
        throw new RuntimeException('Header kolom SPT (Nomor SPT & Dalam Rangka / Judul Kegiatan) tidak ditemukan di file.');
    }

    $idMonths = [
        'januari' => 'January', 'februari' => 'February', 'pebruari' => 'February',
        'maret' => 'March', 'april' => 'April', 'mei' => 'May', 'juni' => 'June',
        'juli' => 'July', 'agustus' => 'August', 'agu' => 'August', 'agt' => 'August',
        'september' => 'September', 'oktober' => 'October', 'okt' => 'October',
        'november' => 'November', 'nopember' => 'November', 'nop' => 'November',
        'desember' => 'December', 'des' => 'December',
    ];
    $normDate = static function (string $val) use ($idMonths): ?string {
        $v = trim($val);
        if ($v === '' || $v === '-') return null;
        if (is_numeric($v) && (float)$v > 20000) {
            return gmdate('Y-m-d', (int)(($v - 25569) * 86400));
        }
        $v = strtr(strtolower(str_replace('/', '-', $v)), $idMonths);
        $ts = strtotime($v);
        return $ts ? date('Y-m-d', $ts) : null;
    };

    // Build users lookup for leader_id resolution
    $usersByName = [];
    foreach ($pdo->query("SELECT id, name FROM users")->fetchAll(PDO::FETCH_ASSOC) as $u) {
        $usersByName[strtolower(trim((string)$u['name']))] = (int)$u['id'];
    }
    $resolveLeader = static function (string $name) use ($usersByName, $fallbackLeaderId): int {
        $n = strtolower(trim($name));
        if ($n === '') return $fallbackLeaderId;
        if (isset($usersByName[$n])) return $usersByName[$n];
        foreach ($usersByName as $uName => $uid) {
            if (strpos($uName, $n) !== false || strpos($n, $uName) !== false) return $uid;
        }
        return $fallbackLeaderId;
    };

    $detectCats = static function (string $title): array {
        $t = strtolower($title);
        if (preg_match('/\b(posko|ramadan|idul\s+fitri|rafi|natal|tahun\s+baru|nataru)\b/i', $t)) {
            return [9];
        }
        $tPen = preg_replace('/(mencari\s+)?target\s+operasi\s+penertiban/i', '', $t);
        $cids = [];
        $hasPenertiban = (strpos($tPen, 'penertiban') !== false || strpos($tPen, 'tibnas') !== false);
        if ($hasPenertiban && (strpos($tPen, 'apt') !== false || strpos($tPen, 'alat perangkat') !== false || strpos($tPen, 'perangkat') !== false)) {
            $cids[] = 8;
        } elseif ($hasPenertiban) {
            $cids[] = 7;
        }
        $hasMicrowave = (strpos($t, 'microwave') !== false);
        if ($hasMicrowave) $cids[] = 2;
        if (strpos($t, '15 pita') !== false || strpos($t, 'bergerak') !== false || strpos($t, 'transportable') !== false || (!$hasMicrowave && (strpos($t, 'inspeksi') !== false || (!$hasPenertiban && (strpos($t, 'spektrum') !== false || strpos($t, 'isr') !== false || strpos($t, 'sfr') !== false))))) $cids[] = 1;
        if (strpos($t, 'radio fm') !== false || strpos($t, 'fm siaran') !== false) $cids[] = 3;
        if (strpos($t, 'tv digital') !== false || strpos($t, 'dvb') !== false || strpos($t, 'pengukuran tv') !== false) $cids[] = 4;
        if (strpos($t, 'monitoring hf') !== false || preg_match('/\bhf\b/', $t)) $cids[] = 5;
        if (!$hasPenertiban && (strpos($t, 'alat perangkat') !== false || strpos($t, 'perangkat telekomunikasi') !== false || strpos($t, 'apt') !== false)) $cids[] = 6;
        if (strpos($t, 'gangguan') !== false) $cids[] = 10;
        if (strpos($t, 'kualitas layanan') !== false || strpos($t, 'qos') !== false) $cids[] = 11;
        return !empty($cids) ? array_values(array_unique($cids)) : [1];
    };

    // First pass: group multi-row entries (when Nama has extra rows with empty Nomor SPT)
    $entries = [];
    $curIdx = -1;
    for ($ri = $dataStartIdx; $ri < count($rawRows); $ri++) {
        $r = $rawRows[$ri];
        $sptNo = trim((string)($r[$colMap['spt_number']] ?? ''));
        $ttl = trim((string)($r[$colMap['title']] ?? ''));
        // Skip month banner rows & non-monitoring (pelayanan publik / rapat / sosialisasi) activities
        if ($sptNo !== '' && !preg_match('/\d/', $sptNo)) {
            continue;
        }
        if ($sptNo !== '' && $ttl !== '') {
            if (!sptIsAllowedMonitoringActivity($ttl)) {
                $curIdx = -1;
                continue;
            }
            $leaderName = isset($colMap['leader']) ? trim((string)($r[$colMap['leader']] ?? '')) : '';
            $membersInit = isset($colMap['member_names']) ? trim((string)($r[$colMap['member_names']] ?? '')) : '';
            $rowLinks = $rawLinks[$ri] ?? [];
            $sptFileUrl = trim((string)($rowLinks[$colMap['spt_number']] ?? ''));
            if ($sptFileUrl === '' && !empty($rowLinks)) {
                $sptFileUrl = trim((string)reset($rowLinks));
            }
            $entries[] = [
                'spt_number'    => $sptNo,
                'spt_file_url'  => $sptFileUrl,
                'spt_date'      => isset($colMap['spt_date']) ? $normDate((string)($r[$colMap['spt_date']] ?? '')) : null,
                'title'         => $ttl,
                'location'      => isset($colMap['location']) ? trim((string)($r[$colMap['location']] ?? '')) : '',
                'target_object' => isset($colMap['target_object']) ? trim((string)($r[$colMap['target_object']] ?? '')) : '',
                'start_date'    => isset($colMap['start_date']) ? $normDate((string)($r[$colMap['start_date']] ?? '')) : null,
                'end_date'      => isset($colMap['end_date']) ? $normDate((string)($r[$colMap['end_date']] ?? '')) : null,
                'leader_name'   => $leaderName,
                'members'       => $membersInit !== '' ? [$membersInit] : [],
                'teams'         => [
                    [
                        'task'    => $ttl,
                        'leader'  => $leaderName,
                        'members' => $membersInit !== '' ? [$membersInit] : [],
                    ]
                ],
                'sppd'          => isset($colMap['sppd']) ? trim((string)($r[$colMap['sppd']] ?? '')) : '',
                'status_raw'    => isset($colMap['status']) ? strtolower(trim((string)($r[$colMap['status']] ?? ''))) : '',
                'notes'         => isset($colMap['notes']) ? trim((string)($r[$colMap['notes']] ?? '')) : '',
            ];
            $curIdx = count($entries) - 1;
        } elseif ($sptNo === '' && $curIdx >= 0 && isset($colMap['leader'])) {
            $extraPerson = trim((string)($r[$colMap['leader']] ?? ''));
            $rowStart = isset($colMap['start_date']) ? $normDate((string)($r[$colMap['start_date']] ?? '')) : null;
            $rowEnd = isset($colMap['end_date']) ? $normDate((string)($r[$colMap['end_date']] ?? '')) : null;
            if ($rowStart !== null && ($entries[$curIdx]['start_date'] === null || $rowStart < $entries[$curIdx]['start_date'])) {
                $entries[$curIdx]['start_date'] = $rowStart;
            }
            if ($rowEnd !== null && ($entries[$curIdx]['end_date'] === null || $rowEnd > $entries[$curIdx]['end_date'])) {
                $entries[$curIdx]['end_date'] = $rowEnd;
            } elseif ($rowStart !== null && ($entries[$curIdx]['end_date'] === null || $rowStart > $entries[$curIdx]['end_date'])) {
                $entries[$curIdx]['end_date'] = $rowStart;
            }
            if ($ttl !== '') {
                // Sub-tim baru di dalam SPT yang sama (misal Monitoring Rutin: Transportable / HF / Bergerak / Posko)
                if (sptIsAllowedMonitoringActivity($ttl)) {
                    $entries[$curIdx]['teams'][] = [
                        'task'    => $ttl,
                        'leader'  => $extraPerson,
                        'members' => [],
                    ];
                }
            } elseif ($extraPerson !== '') {
                $entries[$curIdx]['members'][] = $extraPerson;
                $tLast = count($entries[$curIdx]['teams']) - 1;
                if ($tLast >= 0) {
                    $entries[$curIdx]['teams'][$tLast]['members'][] = $extraPerson;
                }
            }
        }
    }

    $upserted = 0;
    $today = date('Y-m-d');
    $selChk = $pdo->prepare("SELECT id FROM monitoring_schedules WHERE spt_number = ? LIMIT 1");
    $updStmt = $pdo->prepare("
        UPDATE monitoring_schedules
        SET spt_date = COALESCE(?, spt_date),
            title = ?,
            category_id = ?,
            category_ids = ?,
            location = COALESCE(NULLIF(?, ''), location),
            target_object = COALESCE(NULLIF(?, ''), target_object),
            member_names = COALESCE(NULLIF(?, ''), member_names),
            start_date = COALESCE(?, start_date),
            end_date = COALESCE(?, end_date),
            leader_id = ?,
            status = ?,
            notes = COALESCE(NULLIF(?, ''), notes),
            spt_file_url = COALESCE(NULLIF(?, ''), spt_file_url)
        WHERE id = ?
    ");
    $insStmt = $pdo->prepare("
        INSERT INTO monitoring_schedules
        (spt_number, spt_date, title, category_id, category_ids, location, target_object, member_names, start_date, end_date, leader_id, status, notes, spt_file_url)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $pdo->beginTransaction();
    try {
        foreach ($entries as $e) {
            $sd = $e['start_date'] ?? $e['spt_date'] ?? $today;
            $ed = $e['end_date'] ?? $sd;
            $loc = $e['location'] !== '' ? $e['location'] : 'Kalimantan Timur';
            $tgt = $e['target_object'] !== '' ? $e['target_object'] : $loc;
            $teams = $e['teams'] ?? [];
            $allCats = [];
            $allTitles = [];
            foreach ($teams as $tm) {
                $tTask = trim((string)($tm['task'] ?? ''));
                if ($tTask !== '') {
                    $allTitles[] = $tTask;
                    foreach ($detectCats($tTask) as $cid) {
                        $allCats[] = $cid;
                    }
                }
            }
            $cids = !empty($allCats) ? array_values(array_unique($allCats)) : $detectCats($e['title']);
            $catId = $cids[0];
            $catIdsJson = json_encode($cids);

            if (count($teams) > 1) {
                $teamParts = [];
                foreach ($teams as $tIdx => $tm) {
                    $tmLabel = 'Tim ' . ($tIdx + 1);
                    $tmTask = trim((string)($tm['task'] ?? ''));
                    $tmLead = trim((string)($tm['leader'] ?? ''));
                    $tmMems = implode(', ', $tm['members'] ?? []);
                    $line = "[{$tmLabel}";
                    if ($tmTask !== '') $line .= " - {$tmTask}";
                    $line .= "] ";
                    if ($tmLead !== '') $line .= "Ketua: {$tmLead}";
                    if ($tmMems !== '') $line .= ($tmLead !== '' ? '; ' : '') . "Anggota: {$tmMems}";
                    $teamParts[] = $line;
                }
                $membersStr = implode(" | ", $teamParts);
                $combinedTitle = implode(' + ', array_values(array_unique($allTitles)));
            } else {
                $membersStr = implode(', ', $e['members']);
                $combinedTitle = $e['title'];
            }
            $leaderId = $resolveLeader($e['leader_name']);
            $e['title'] = $combinedTitle;

            if (in_array($e['status_raw'], ['selesai', 'completed'], true)) {
                $st = 'completed';
            } elseif (in_array($e['status_raw'], ['berjalan', 'in_progress', 'proses'], true)) {
                $st = 'in_progress';
            } else {
                $st = ($ed < $today) ? 'completed' : (($sd <= $today && $ed >= $today) ? 'in_progress' : 'scheduled');
            }
            $notes = $e['notes'] !== '' ? $e['notes'] : ($e['sppd'] !== '' ? 'SPPD: ' . $e['sppd'] : '');

            $selChk->execute([$e['spt_number']]);
            $existId = $selChk->fetchColumn();
            $sptFileUrl = trim((string)($e['spt_file_url'] ?? ''));
            if ($existId) {
                $updStmt->execute([$e['spt_date'], $e['title'], $catId, $catIdsJson, $loc, $tgt, $membersStr, $sd, $ed, $leaderId, $st, $notes, $sptFileUrl, (int)$existId]);
            } else {
                $insStmt->execute([$e['spt_number'], $e['spt_date'], $e['title'], $catId, $catIdsJson, $loc, $tgt, $membersStr, $sd, $ed, $leaderId, $st, $notes, $sptFileUrl]);
            }
            $upserted++;
        }
        $pdo->commit();
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $ex;
    }

    return $upserted;
}
