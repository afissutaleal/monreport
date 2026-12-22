<?php
// api/upload_pk_nota_dinas.php
// Upload dokumen Nota Dinas PK (.pdf, .docx, .xlsx, .csv, .txt), ekstrak Nomor ND & indikator PK,
// lalu otomatis memperbarui data Perjanjian Kinerja pada tahun terkait.
@ini_set('display_errors', '0');
@ini_set('memory_limit', '256M');
ob_start();

require_once __DIR__ . '/../includes/auth.php';
if (file_exists(__DIR__ . '/../config/ai_config.php')) {
    require_once __DIR__ . '/../config/ai_config.php';
}

header('Content-Type: application/json; charset=utf-8');

function ndSendJson(array $payload, int $statusCode = 200): void {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if (!isLoggedIn()) {
    ndSendJson(['success' => false, 'message' => 'Sesi login berakhir. Silakan login kembali.'], 401);
}

$currentUser = currentUser();
if (!in_array($currentUser['role'] ?? '', ['admin', 'koordinator', 'kepala_balai'], true)) {
    ndSendJson(['success' => false, 'message' => 'Akses ditolak. Hanya Admin, Koordinator, atau Kepala Balai yang dapat mengunggah Nota Dinas PK.'], 403);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    ndSendJson(['success' => false, 'message' => 'Metode tidak diizinkan.'], 405);
}

$year = (int)($_POST['year'] ?? 0);
if ($year < 2020 || $year > 2035) {
    ndSendJson(['success' => false, 'message' => 'Tahun anggaran PK tidak valid.'], 400);
}

if (empty($_FILES['nota_dinas_file']) || ($_FILES['nota_dinas_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    ndSendJson(['success' => false, 'message' => 'File Nota Dinas wajib dipilih dan berhasil diunggah.'], 400);
}

$file = $_FILES['nota_dinas_file'];
$origName = (string)($file['name'] ?? 'nota_dinas');
$ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
$allowedExt = ['pdf', 'docx', 'xlsx', 'csv', 'txt'];
if (!in_array($ext, $allowedExt, true)) {
    ndSendJson(['success' => false, 'message' => 'Format file tidak didukung. Gunakan PDF, DOCX, XLSX, CSV, atau TXT.'], 400);
}

if (($file['size'] ?? 0) > 15 * 1024 * 1024) {
    ndSendJson(['success' => false, 'message' => 'Ukuran file maksimal 15 MB.'], 400);
}

$uploadDir = __DIR__ . '/../uploads/nota_dinas_pk';
if (!is_dir($uploadDir)) {
    @mkdir($uploadDir, 0775, true);
}

$safeFileName = 'nd_pk_' . $year . '_' . date('Ymd_His') . '.' . $ext;
$destPath = $uploadDir . '/' . $safeFileName;
if (!@move_uploaded_file($file['tmp_name'], $destPath)) {
    ndSendJson(['success' => false, 'message' => 'Gagal menyimpan file Nota Dinas ke server.'], 500);
}
$relUrl = 'uploads/nota_dinas_pk/' . $safeFileName;

// --- Text Extractors ---
function ndExtractDocxText(string $path): string {
    if (!class_exists('ZipArchive')) return '';
    $zip = new ZipArchive();
    if ($zip->open($path) !== true) return '';
    $xml = $zip->getFromName('word/document.xml');
    $zip->close();
    if (!$xml) return '';
    $xml = preg_replace('/<\/w:p>/', "\n", $xml);
    $xml = preg_replace('/<\/w:tr>/', "\n", $xml);
    $xml = preg_replace('/<\/w:tc>/', " | ", $xml);
    $xml = preg_replace('/<w:tab[^>]*\/>/', "\t", $xml);
    return html_entity_decode(strip_tags($xml), ENT_QUOTES | ENT_XML1, 'UTF-8');
}

function ndExtractXlsxText(string $path): string {
    if (!class_exists('ZipArchive')) return '';
    $zip = new ZipArchive();
    if ($zip->open($path) !== true) return '';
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
    $lines = [];
    for ($si = 0; $si < $zip->numFiles; $si++) {
        $fn = (string)$zip->getNameIndex($si);
        if (!preg_match('#^xl/worksheets/sheet\d+\.xml$#', $fn)) continue;
        $sheetXml = $zip->getFromName($fn);
        if ($sheetXml === false || !($xml = @simplexml_load_string($sheetXml))) continue;
        foreach ($xml->sheetData->row as $row) {
            $cells = [];
            foreach ($row->c as $c) {
                $t = (string)$c['t'];
                $val = $t === 's' ? ($ss[(int)$c->v] ?? '') : ($t === 'inlineStr' ? (string)$c->is->t : (string)($c->v ?? ''));
                $val = trim($val);
                if ($val !== '') $cells[] = $val;
            }
            if (!empty($cells)) $lines[] = implode(' | ', $cells);
        }
    }
    $zip->close();
    return implode("\n", $lines);
}

function ndDecodePdfLiteral(string $s): string {
    $out = '';
    $len = strlen($s);
    for ($i = 0; $i < $len; $i++) {
        $ch = $s[$i];
        if ($ch === '\\' && $i + 1 < $len) {
            $next = $s[++$i];
            if ($next === 'n') $out .= "\n";
            elseif ($next === 'r') $out .= "\r";
            elseif ($next === 't') $out .= "\t";
            elseif ($next === '(' || $next === ')' || $next === '\\') $out .= $next;
            elseif (ctype_digit($next)) {
                $oct = $next;
                for ($k = 0; $k < 2 && $i + 1 < $len && ctype_digit($s[$i + 1]); $k++) $oct .= $s[++$i];
                $out .= chr(octdec($oct) & 0xFF);
            } else {
                $out .= $next;
            }
        } else {
            $out .= $ch;
        }
    }
    return $out;
}

function ndParseToUnicodeCMap(string $stream): array {
    $map = [];
    if (preg_match_all('/beginbfchar\s*(.*?)\s*endbfchar/s', $stream, $blocks)) {
        foreach ($blocks[1] as $blk) {
            if (preg_match_all('/<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>/', $blk, $pairs, PREG_SET_ORDER)) {
                foreach ($pairs as $p) {
                    $bin = @hex2bin(strlen($p[2]) % 2 ? '0' . $p[2] : $p[2]);
                    if ($bin !== false) {
                        $utf8 = (strlen($bin) >= 2 && strlen($bin) % 2 === 0) ? @iconv('UTF-16BE', 'UTF-8//IGNORE', $bin) : $bin;
                        if ($utf8 !== false && $utf8 !== '') $map[strtoupper($p[1])] = $utf8;
                    }
                }
            }
        }
    }
    return $map;
}

function ndDecodePdfHex(string $hex, array $cmap): string {
    $hex = strtoupper(preg_replace('/\s+/', '', $hex));
    if ($hex === '') return '';
    if (!empty($cmap)) {
        foreach ([4, 2] as $step) {
            if (strlen($hex) % $step !== 0) continue;
            $tmp = '';
            $matched = 0;
            for ($i = 0; $i < strlen($hex); $i += $step) {
                $k = substr($hex, $i, $step);
                if (isset($cmap[$k])) {
                    $tmp .= $cmap[$k];
                    $matched++;
                }
            }
            if ($matched > 0) return $tmp;
        }
    }
    $bin = @hex2bin(strlen($hex) % 2 ? $hex . '0' : $hex);
    if ($bin === false) return '';
    if (substr($bin, 0, 2) === "\xFE\xFF") return (string)@iconv('UTF-16BE', 'UTF-8//IGNORE', substr($bin, 2));
    if (strpos($bin, "\x00") !== false && strlen($bin) % 2 === 0) return (string)@iconv('UTF-16BE', 'UTF-8//IGNORE', $bin);
    return (string)@iconv('Windows-1252', 'UTF-8//IGNORE', $bin);
}

function ndExtractPdfText(string $path): string {
    $raw = @file_get_contents($path);
    if ($raw === false || $raw === '') return '';
    $streams = [];
    if (preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $raw, $m)) {
        foreach ($m[1] as $st) {
            if (strlen($st) > 4 * 1024 * 1024) continue;
            if (substr($st, 0, 3) === "\xFF\xD8\xFF" || substr($st, 0, 4) === "\x89PNG") continue;
            $dec = @gzuncompress($st);
            if ($dec === false) $dec = @gzinflate($st);
            if ($dec === false && strlen($st) > 2) $dec = @gzinflate(substr($st, 2));
            $content = ($dec !== false) ? $dec : $st;
            if (strlen($content) > 4 * 1024 * 1024) continue;
            if (strpos($content, 'beginbfchar') !== false || (strpos($content, 'BT') !== false && strpos($content, 'ET') !== false)) {
                $streams[] = $content;
            }
        }
    }
    $globalCmap = [];
    foreach ($streams as $st) {
        if (strpos($st, 'beginbfchar') !== false) {
            $globalCmap += ndParseToUnicodeCMap($st);
        }
    }
    $chunks = [];
    foreach ($streams as $st) {
        if (strpos($st, 'BT') === false || strpos($st, 'beginbfchar') !== false) continue;
        if (preg_match_all('/BT(.*?)ET/s', $st, $btBlocks)) {
            foreach ($btBlocks[1] as $blk) {
                $buf = '';
                $pattern = '/(\[(?:[^\[\]]|\((?:\\\\.|[^\\\\()])*\))*\]|\((?:\\\\.|[^\\\\()])*\)|<[0-9A-Fa-f\s]+>)\s*(TJ|Tj|\'|")|(-?\d+(?:\.\d+)?)\s+(-?\d+(?:\.\d+)?)\s+(Td|TD)|T\*/s';
                if (preg_match_all($pattern, $blk, $ops, PREG_SET_ORDER)) {
                    foreach ($ops as $op) {
                        if (!empty($op[5])) {
                            $dx = (float)$op[3];
                            $dy = (float)$op[4];
                            if (abs($dy) > 2) $buf .= "\n";
                            elseif ($dx > 12 && $buf !== '' && substr($buf, -1) !== ' ') $buf .= ' ';
                            continue;
                        }
                        if (trim($op[0]) === 'T*') {
                            $buf .= "\n";
                            continue;
                        }
                        $arg = trim($op[1] ?? '');
                        if ($arg === '') continue;
                        if ($arg[0] === '[') {
                            if (preg_match_all('/\((?:\\\\.|[^\\\\()])*\)|<[0-9A-Fa-f\s]+>|-?\d+(?:\.\d+)?/', $arg, $elems)) {
                                foreach ($elems[0] as $el) {
                                    if ($el[0] === '(') $buf .= ndDecodePdfLiteral(substr($el, 1, -1));
                                    elseif ($el[0] === '<') $buf .= ndDecodePdfHex(substr($el, 1, -1), $globalCmap);
                                    elseif ((float)$el < -180) $buf .= ' ';
                                }
                            }
                        } elseif ($arg[0] === '(') {
                            $buf .= ndDecodePdfLiteral(substr($arg, 1, -1));
                        } elseif ($arg[0] === '<') {
                            $buf .= ndDecodePdfHex(substr($arg, 1, -1), $globalCmap);
                        }
                    }
                }
                if (trim($buf) !== '') $chunks[] = $buf;
            }
        }
    }
    return implode("\n", $chunks);
}

$rawText = '';
if ($ext === 'docx') {
    $rawText = ndExtractDocxText($destPath);
} elseif ($ext === 'xlsx') {
    $rawText = ndExtractXlsxText($destPath);
} elseif ($ext === 'pdf') {
    $rawText = ndExtractPdfText($destPath);
} else {
    $rawText = (string)@file_get_contents($destPath);
}
$rawText = trim(preg_replace("/\r\n|\r/", "\n", $rawText));

function ndParseNumber(string $numStr): float {
    $s = trim(str_replace(['%', ' '], '', $numStr));
    if (preg_match('/^\d{1,3}(\.\d{3})+(,\d+)?$/', $s)) {
        $s = str_replace('.', '', $s);
        $s = str_replace(',', '.', $s);
    } else {
        $s = str_replace(',', '.', $s);
    }
    return (float)$s;
}

// Optional Gemini AI extraction if key is configured
$aiParsed = null;
$apiKey = defined('GEMINI_API_KEY') ? trim((string)GEMINI_API_KEY) : '';
if ($apiKey !== '' && $rawText !== '' && function_exists('curl_init')) {
    $model = defined('GEMINI_MODEL') ? GEMINI_MODEL : 'gemini-2.5-flash';
    $prompt = "Ekstrak data Perjanjian Kinerja (PK) dari teks Nota Dinas berikut untuk Tahun Anggaran $year. "
        . "Kembalikan JSON dengan struktur: "
        . "{\"legal_basis\": string (nomor nota dinas), \"items\": [{\"code\": \"PK.1\", \"title\": string, \"indicator\": string, \"target_annual\": number, \"realization\": number|null, \"unit\": string}]}. "
        . "Teks Nota Dinas:\n" . mb_substr($rawText, 0, 14000);
    $payload = [
        'contents' => [['parts' => [['text' => $prompt]]]],
        'generationConfig' => ['responseMimeType' => 'application/json', 'temperature' => 0.1],
    ];
    $ch = curl_init("https://generativelanguage.googleapis.com/v1beta/models/" . urlencode($model) . ":generateContent?key=" . urlencode($apiKey));
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_TIMEOUT => 20,
    ]);
    $resp = curl_exec($ch);
    curl_close($ch);
    if ($resp) {
        $jr = json_decode($resp, true);
        $txt = $jr['candidates'][0]['content']['parts'][0]['text'] ?? '';
        $parsedJson = json_decode($txt, true);
        if (is_array($parsedJson) && (!empty($parsedJson['legal_basis']) || !empty($parsedJson['items']))) {
            $aiParsed = $parsedJson;
        }
    }
}

// Offline deterministic parser (fallback or primary when Gemini key is absent)
$legalBasis = '';
if (!empty($aiParsed['legal_basis'])) {
    $legalBasis = trim((string)$aiParsed['legal_basis']);
} elseif ($rawText !== '') {
    if (preg_match('/(?:Nota\s+Dinas[^:\n]*Nomor|Nomor\s+Nota\s+Dinas|Nomor|No\.?)\s*[:.]?\s*([0-9A-Z.\-\/]+\/[0-9A-Z.\-\/]+\/[0-9A-Z.\-\/]+)/i', $rawText, $mNd)) {
        $legalBasis = 'Nota Dinas No: ' . trim($mNd[1]);
    } elseif (preg_match('/([0-9]{1,5}\/[A-Z0-9.]+\/[A-Z0-9.]+\/[0-9]{2}\/[0-9]{4})/', $rawText, $mNd2)) {
        $legalBasis = 'Nota Dinas No: ' . trim($mNd2[1]);
    }
}

$parsedItemsMap = [];
if (!empty($aiParsed['items']) && is_array($aiParsed['items'])) {
    foreach ($aiParsed['items'] as $it) {
        $c = strtoupper(trim((string)($it['code'] ?? '')));
        if (!preg_match('/^PK\.?\d+$/', $c)) continue;
        if (strpos($c, '.') === false) $c = preg_replace('/^PK(\d+)$/', 'PK.$1', $c);
        $parsedItemsMap[$c] = [
            'code' => $c,
            'title' => trim((string)($it['title'] ?? '')),
            'indicator' => trim((string)($it['indicator'] ?? '')),
            'target_annual' => isset($it['target_annual']) ? (float)$it['target_annual'] : null,
            'realization' => (isset($it['realization']) && $it['realization'] !== null) ? (float)$it['realization'] : null,
            'unit' => trim((string)($it['unit'] ?? '%')) ?: '%',
        ];
    }
}

if (empty($parsedItemsMap) && $rawText !== '') {
    $lines = explode("\n", $rawText);
    foreach ($lines as $idx => $line) {
        $lineTrim = trim($line);
        if ($lineTrim === '') continue;
        if (preg_match('/\b(PK\.?\s*(\d{1,2}))\b/i', $lineTrim, $mPk)) {
            $code = 'PK.' . (int)$mPk[2];
            $window = $lineTrim;
            if (isset($lines[$idx + 1])) $window .= ' ' . trim($lines[$idx + 1]);

            $pctMatches = [];
            preg_match_all('/(\d+(?:[.,]\d+)?)\s*%/', $window, $pm);
            if (!empty($pm[1])) {
                foreach ($pm[1] as $valStr) $pctMatches[] = ndParseNumber($valStr);
            }

            $parts = array_values(array_filter(array_map('trim', explode('|', $lineTrim))));
            $titleGuess = '';
            foreach ($parts as $p) {
                if (!preg_match('/^PK\.?\s*\d+$/i', $p) && !preg_match('/^\d+(?:[.,]\d+)?\s*%?$/', $p) && mb_strlen($p) > 6) {
                    $titleGuess = $p;
                    break;
                }
            }

            $parsedItemsMap[$code] = [
                'code' => $code,
                'title' => $titleGuess,
                'indicator' => '',
                'target_annual' => $pctMatches[0] ?? null,
                'realization' => $pctMatches[1] ?? null,
                'unit' => '%',
            ];
        }
    }
}

$pdo = getDbConnection();
try {
    // Ensure nota_dinas_file column exists on pk_years_meta
    try {
        $cols = $pdo->query("PRAGMA table_info(pk_years_meta)")->fetchAll(PDO::FETCH_COLUMN, 1);
        if (!in_array('nota_dinas_file', $cols, true)) {
            $pdo->exec("ALTER TABLE pk_years_meta ADD COLUMN nota_dinas_file TEXT DEFAULT ''");
        }
    } catch (Throwable $e) {
        // Ignore for MySQL or if column already exists
    }

    // Update or create pk_years_meta
    $stMeta = $pdo->prepare("SELECT * FROM pk_years_meta WHERE year = ?");
    $stMeta->execute([$year]);
    $existingMeta = $stMeta->fetch(PDO::FETCH_ASSOC);

    $finalLegal = $legalBasis !== '' ? $legalBasis : ($existingMeta['legal_basis'] ?? "Nota Dinas Penetapan PK TA $year");
    $finalTitle = $existingMeta['title'] ?? "Perjanjian Kinerja Tahun $year";
    $finalStatus = $existingMeta['status'] ?? 'active';
    $finalDesc = $existingMeta['description'] ?? "Target dan realisasi capaian kinerja Balmon Samarinda TA $year";

    $stUpdMeta = $pdo->prepare("
        INSERT INTO pk_years_meta (year, title, legal_basis, status, description, nota_dinas_file, updated_at)
        VALUES (?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
        ON CONFLICT(year) DO UPDATE SET
            legal_basis = excluded.legal_basis,
            nota_dinas_file = excluded.nota_dinas_file,
            updated_at = CURRENT_TIMESTAMP
    ");
    $stUpdMeta->execute([$year, $finalTitle, $finalLegal, $finalStatus, $finalDesc, $relUrl]);

    // Update matching perjanjian_kinerja rows (or insert if year has none)
    $stExistingPk = $pdo->prepare("SELECT * FROM perjanjian_kinerja WHERE year = ? ORDER BY order_num ASC, id ASC");
    $stExistingPk->execute([$year]);
    $existingPkRows = $stExistingPk->fetchAll(PDO::FETCH_ASSOC);
    $existingByCode = [];
    foreach ($existingPkRows as $er) {
        $existingByCode[strtoupper($er['code'])] = $er;
    }

    $updatedItems = [];
    $stUpdPk = $pdo->prepare("
        UPDATE perjanjian_kinerja
        SET title = ?, indicator = ?, target_annual = ?, realization = ?, unit = ?, updated_at = CURRENT_TIMESTAMP
        WHERE year = ? AND code = ?
    ");
    $stInsPk = $pdo->prepare("
        INSERT INTO perjanjian_kinerja (
            year, code, title, indicator, target_annual, unit, realization,
            formula, manual_measurement, app_reference, icon, badge_color, order_num, notes
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, '', 'insights', 'primary', ?, ?)
    ");

    $order = count($existingPkRows) + 1;
    foreach ($parsedItemsMap as $code => $item) {
        if (isset($existingByCode[$code])) {
            $cur = $existingByCode[$code];
            $newTitle = $item['title'] !== '' ? $item['title'] : $cur['title'];
            $newInd = $item['indicator'] !== '' ? $item['indicator'] : $cur['indicator'];
            $newTarget = $item['target_annual'] !== null ? (float)$item['target_annual'] : (float)$cur['target_annual'];
            $newReal = $item['realization'] !== null ? (float)$item['realization'] : (float)$cur['realization'];
            $newUnit = $item['unit'] !== '' ? $item['unit'] : $cur['unit'];
            $stUpdPk->execute([$newTitle, $newInd, $newTarget, $newReal, $newUnit, $year, $code]);
            $updatedItems[] = [
                'code' => $code,
                'title' => $newTitle,
                'target_annual' => $newTarget,
                'realization' => $newReal,
                'unit' => $newUnit,
            ];
        } else {
            $newTitle = $item['title'] !== '' ? $item['title'] : "Indikator $code";
            $newInd = $item['indicator'] !== '' ? $item['indicator'] : $newTitle;
            $newTarget = $item['target_annual'] !== null ? (float)$item['target_annual'] : 100.0;
            $newReal = $item['realization'] !== null ? (float)$item['realization'] : 0.0;
            $newUnit = $item['unit'] !== '' ? $item['unit'] : '%';
            $stInsPk->execute([$year, $code, $newTitle, $newInd, $newTarget, $newUnit, $newReal, '-', '-', $order++, "Diimpor dari $finalLegal"]);
            $updatedItems[] = [
                'code' => $code,
                'title' => $newTitle,
                'target_annual' => $newTarget,
                'realization' => $newReal,
                'unit' => $newUnit,
            ];
        }
    }

    $msg = "Nota Dinas berhasil diunggah ($finalLegal). ";
    $msg .= count($updatedItems) > 0
        ? count($updatedItems) . " indikator PK otomatis diperbarui sesuai dokumen."
        : "Dokumen tersimpan dan dasar hukum diperbarui (indikator PK mempertahankan template tahun acuan).";

    ndSendJson([
        'success' => true,
        'year' => $year,
        'legal_basis' => $finalLegal,
        'file_url' => $relUrl,
        'parsed_count' => count($updatedItems),
        'updated_items' => $updatedItems,
        'message' => $msg,
    ]);
} catch (Throwable $e) {
    ndSendJson(['success' => false, 'message' => 'Gagal memproses Nota Dinas: ' . $e->getMessage()], 500);
}
