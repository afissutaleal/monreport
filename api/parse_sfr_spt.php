<?php
// api/parse_sfr_spt.php
// Membaca file Surat Perintah Tugas (SPT) (.pdf / .docx / .txt / gambar) yang diunggah di poin A
// dan mengekstrak otomatis: Nomor SPT, Tanggal SPT, Nama Agenda/Kegiatan, Kab/Kota, Tanggal Mulai & Selesai, serta daftar Petugas.
@ini_set('display_errors', '0');
@ini_set('memory_limit', '256M');
ob_start();

require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json; charset=utf-8');

function sptSendJson(array $payload, int $statusCode = 200): void {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code($statusCode);
    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    if ($json === false) {
        $json = json_encode(['ok' => false, 'error' => 'Gagal mengkodekan hasil baca SPT.']);
    }
    echo $json;
    exit;
}

if (!isLoggedIn()) {
    sptSendJson(['ok' => false, 'error' => 'Sesi login berakhir. Silakan muat ulang halaman dan login kembali.'], 401);
}

/**
 * Ekstrak teks mentah dari file DOCX (ZIP word/document.xml)
 */
function sptExtractTextFromDocx(string $path): string {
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
    $text = strip_tags($xml);
    return html_entity_decode($text, ENT_QUOTES | ENT_XML1, 'UTF-8');
}

/**
 * Decode string PDF literal (...) dengan escape standar
 */
function sptDecodePdfLiteral(string $s): string {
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
                for ($k = 0; $k < 2 && $i + 1 < $len && ctype_digit($s[$i + 1]); $k++) {
                    $oct .= $s[++$i];
                }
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

/**
 * Bangun peta ToUnicode CMap dari stream PDF (untuk PDF ekspor Word/LibreOffice/Srikandi)
 */
function sptParseToUnicodeCMap(string $stream): array {
    $map = [];
    if (preg_match_all('/beginbfchar\s*(.*?)\s*endbfchar/s', $stream, $blocks)) {
        foreach ($blocks[1] as $blk) {
            if (preg_match_all('/<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>/', $blk, $pairs, PREG_SET_ORDER)) {
                foreach ($pairs as $p) {
                    $code = strtoupper($p[1]);
                    $hex = $p[2];
                    $bin = @hex2bin(strlen($hex) % 2 ? '0' . $hex : $hex);
                    if ($bin !== false) {
                        $utf8 = (strlen($bin) >= 2 && strlen($bin) % 2 === 0)
                            ? @iconv('UTF-16BE', 'UTF-8//IGNORE', $bin)
                            : $bin;
                        if ($utf8 !== false && $utf8 !== '') $map[$code] = $utf8;
                    }
                }
            }
        }
    }
    if (preg_match_all('/beginbfrange\s*(.*?)\s*endbfrange/s', $stream, $blocks)) {
        foreach ($blocks[1] as $blk) {
            if (preg_match_all('/<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>/', $blk, $ranges, PREG_SET_ORDER)) {
                foreach ($ranges as $r) {
                    $start = hexdec($r[1]);
                    $end = hexdec($r[2]);
                    $dest = hexdec($r[3]);
                    $padLen = strlen($r[1]);
                    if ($end - $start > 2048) continue;
                    for ($c = $start; $c <= $end; $c++) {
                        $code = strtoupper(str_pad(dechex($c), $padLen, '0', STR_PAD_LEFT));
                        $uCode = $dest + ($c - $start);
                        $uHex = str_pad(dechex($uCode), 4, '0', STR_PAD_LEFT);
                        $bin = @hex2bin(strlen($uHex) % 2 ? '0' . $uHex : $uHex);
                        if ($bin !== false) {
                            $utf8 = @iconv('UTF-16BE', 'UTF-8//IGNORE', $bin);
                            if ($utf8 !== false && $utf8 !== '') $map[$code] = $utf8;
                        }
                    }
                }
            }
        }
    }
    return $map;
}

function sptDecodePdfHex(string $hex, array $cmap): string {
    $hex = strtoupper(preg_replace('/\s+/', '', $hex));
    if ($hex === '') return '';
    if (!empty($cmap)) {
        $out = '';
        $len = strlen($hex);
        // Coba 4-hex (2-byte CID) dulu, lalu 2-hex (1-byte)
        if ($len % 4 === 0) {
            $matched = 0;
            $tmp = '';
            for ($i = 0; $i < $len; $i += 4) {
                $k = substr($hex, $i, 4);
                if (isset($cmap[$k])) {
                    $tmp .= $cmap[$k];
                    $matched++;
                }
            }
            if ($matched > 0) return $tmp;
        }
        if ($len % 2 === 0) {
            $matched = 0;
            $tmp = '';
            for ($i = 0; $i < $len; $i += 2) {
                $k = substr($hex, $i, 2);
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
    if (substr($bin, 0, 2) === "\xFE\xFF") {
        return (string)@iconv('UTF-16BE', 'UTF-8//IGNORE', substr($bin, 2));
    }
    if (strpos($bin, "\x00") !== false && strlen($bin) % 2 === 0) {
        return (string)@iconv('UTF-16BE', 'UTF-8//IGNORE', $bin);
    }
    return (string)@iconv('Windows-1252', 'UTF-8//IGNORE', $bin);
}

/**
 * Ekstrak teks dari file PDF murni PHP (mendukung FlateDecode, ToUnicode CMap, Tj, TJ)
 */
function sptExtractTextFromPdf(string $path): string {
    $raw = @file_get_contents($path);
    if ($raw === false || $raw === '') return '';

    $streams = [];
    if (preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $raw, $m)) {
        foreach ($m[1] as $st) {
            // Lewati stream gambar mentah (JPEG / PNG) atau stream terlalu besar (> 4 MB)
            if (strlen($st) > 4 * 1024 * 1024) continue;
            if (substr($st, 0, 3) === "\xFF\xD8\xFF" || substr($st, 0, 4) === "\x89PNG") continue;
            $dec = @gzuncompress($st);
            if ($dec === false) $dec = @gzinflate($st);
            if ($dec === false && strlen($st) > 2) $dec = @gzinflate(substr($st, 2));
            $content = ($dec !== false) ? $dec : $st;
            if (strlen($content) > 4 * 1024 * 1024) continue;
            // Simpan hanya stream yang mengandung operator teks PDF atau ToUnicode CMap
            if (
                strpos($content, 'beginbfchar') !== false
                || strpos($content, 'beginbfrange') !== false
                || (strpos($content, 'BT') !== false && strpos($content, 'ET') !== false)
            ) {
                $streams[] = $content;
            }
        }
    }

    // Gabungkan semua ToUnicode CMap
    $globalCmap = [];
    foreach ($streams as $st) {
        if (strpos($st, 'beginbfchar') !== false || strpos($st, 'beginbfrange') !== false) {
            $cm = sptParseToUnicodeCMap($st);
            if (!empty($cm)) {
                $globalCmap = $globalCmap + $cm;
            }
        }
    }

    $chunks = [];
    foreach ($streams as $st) {
        if (strpos($st, 'BT') === false || strpos($st, 'ET') === false) continue;
        if (strpos($st, 'beginbfchar') !== false) continue;

        if (preg_match_all('/BT(.*?)ET/s', $st, $btBlocks)) {
            foreach ($btBlocks[1] as $blk) {
                $buf = '';
                // Tangkap operator teks (TJ, Tj, ', ") DAN pergerakan posisi (Td, TD, Tm, T*) secara berurutan
                $pattern = '/(\[(?:[^\[\]]|\((?:\\\\.|[^\\\\()])*\))*\]|\((?:\\\\.|[^\\\\()])*\)|<[0-9A-Fa-f\s]+>)\s*(TJ|Tj|\'|")|(-?\d+(?:\.\d+)?)\s+(-?\d+(?:\.\d+)?)\s+(Td|TD)|T\*/s';
                if (preg_match_all($pattern, $blk, $ops, PREG_SET_ORDER)) {
                    foreach ($ops as $op) {
                        if (!empty($op[5])) {
                            // Td / TD: cek apakah pindah baris (dy != 0) atau geser horizontal jauh (dx > 12)
                            $dx = (float)$op[3];
                            $dy = (float)$op[4];
                            if (abs($dy) > 2) {
                                $buf .= "\n";
                            } elseif ($dx > 12 && $buf !== '' && substr($buf, -1) !== ' ') {
                                $buf .= ' ';
                            }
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
                                    if ($el[0] === '(') {
                                        $buf .= sptDecodePdfLiteral(substr($el, 1, -1));
                                    } elseif ($el[0] === '<') {
                                        $buf .= sptDecodePdfHex(substr($el, 1, -1), $globalCmap);
                                    } else {
                                        $kern = (float)$el;
                                        if ($kern < -180) $buf .= ' ';
                                    }
                                }
                            }
                        } elseif ($arg[0] === '(') {
                            $buf .= sptDecodePdfLiteral(substr($arg, 1, -1));
                        } elseif ($arg[0] === '<') {
                            $buf .= sptDecodePdfHex(substr($arg, 1, -1), $globalCmap);
                        }
                    }
                }
                if (trim($buf) !== '') {
                    $chunks[] = $buf;
                }
            }
        }
    }

    $text = implode("\n", $chunks);
    $text = str_replace("\x00", '', $text);
    // Pastikan string 100% valid UTF-8 sebelum regex /u agar preg_replace tidak pernah mengembalikan null di PHP 8.1
    if (function_exists('mb_convert_encoding')) {
        $text = (string)@mb_convert_encoding($text, 'UTF-8', 'UTF-8');
    } else {
        $text = (string)@iconv('UTF-8', 'UTF-8//IGNORE', $text);
    }
    $cleanText = @preg_replace('/[\x01-\x08\x0B\x0C\x0E-\x1F\x7F]+/', ' ', $text);
    if (is_string($cleanText)) $text = $cleanText;
    $cleanText2 = @preg_replace('/[ \t]{2,}/', ' ', $text);
    if (is_string($cleanText2)) $text = $cleanText2;
    // Jika PDF menaruh 1 glyph per blok BT..ET sehingga terbentuk pola "B A L A I", rapatkan
    if (preg_match_all('/(?:\b[A-Za-z0-9]\s){4,}/', $text) >= 2) {
        $collapsed = @preg_replace_callback('/(?:\b[A-Za-z0-9\/.,:-]\s){3,}[A-Za-z0-9\/.,:-]\b/', function ($m) {
            return str_replace(' ', '', $m[0]);
        }, $text);
        if (is_string($collapsed)) $text = $collapsed;
    }
    return trim($text);
}

/**
 * Konversi tanggal Indonesia (mis. "09 Oktober 2026" atau "11/10/2026") ke YYYY-MM-DD
 */
function sptIndoDateToIso(string $dayStr, string $monthStr, string $yearStr): string {
    $months = [
        'januari' => 1, 'jan' => 1,
        'februari' => 2, 'pebruari' => 2, 'feb' => 2,
        'maret' => 3, 'mar' => 3,
        'april' => 4, 'apr' => 4,
        'mei' => 5, 'may' => 5,
        'juni' => 6, 'jun' => 6,
        'juli' => 7, 'jul' => 7,
        'agustus' => 8, 'agu' => 8, 'ags' => 8, 'aug' => 8,
        'september' => 9, 'sep' => 9, 'sept' => 9,
        'oktober' => 10, 'okt' => 10, 'oct' => 10,
        'november' => 11, 'nopember' => 11, 'nov' => 11, 'nop' => 11,
        'desember' => 12, 'des' => 12, 'dec' => 12,
    ];
    $d = (int)$dayStr;
    $y = (int)$yearStr;
    if ($y < 100) $y += 2000;
    $mKey = strtolower(trim($monthStr));
    $m = is_numeric($mKey) ? (int)$mKey : ($months[$mKey] ?? 0);
    if ($d >= 1 && $d <= 31 && $m >= 1 && $m <= 12 && $y >= 2020 && $y <= 2035) {
        return sprintf('%04d-%02d-%02d', $y, $m, $d);
    }
    return '';
}

/**
 * Parser field SPT resmi Balmon Samarinda dari teks mentah + nama file + cross-check DB
 */
function sptParseFieldsFromText(string $text, string $origFilename, PDO $pdo): array {
    $norm = preg_replace('/\r\n?/', "\n", $text);
    $flat = preg_replace('/\s+/', ' ', $norm);

    $monthPattern = '(Januari|Februari|Pebruari|Maret|April|Mei|Juni|Juli|Agustus|September|Oktober|November|Nopember|Desember|Jan|Feb|Mar|Apr|Jun|Jul|Agu|Ags|Sep|Sept|Okt|Nov|Nop|Des)';

    $result = [
        'spt_number'    => '',
        'spt_date'      => '',
        'activity_name' => '',
        'kab_kota'      => '',
        'start_date'    => '',
        'end_date'      => '',
        'officers'      => [],
        'matched_schedule' => false,
    ];

    // 1. NOMOR SPT (prioritas: format BALMON / DJID / SDPPI / KP.01.06)
    if (preg_match('/Nomor\s*[:.]?\s*([A-Z0-9.\-]+\/[A-Z0-9.\-]+\/[A-Z0-9.\-]+\/\d{1,2}\/\d{4})/i', $flat, $m)) {
        $result['spt_number'] = trim($m[1]);
    } elseif (preg_match('/\b(\d{1,4}\/(?:BALMON\.?64|DJID|SDPPI|KOMDIGI)[A-Z0-9.\-\/]*\/\d{4})\b/i', $flat, $m)) {
        $result['spt_number'] = trim($m[1]);
    } elseif (preg_match('/Nomor\s*[:.]?\s*([A-Z0-9.\-\/]{8,50})/i', $flat, $m)) {
        $cand = trim($m[1], " .,;:");
        if (strpos($cand, '/') !== false) $result['spt_number'] = $cand;
    }

    // 2. KABUPATEN / KOTA PENUGASAN (10 Kab/Kota Kalimantan Timur)
    $kaltimMap = [
        'Kabupaten Mahakam Ulu'       => '/(?:Kabupaten|Kab\.?)\s+Mahakam\s+Ulu|\bMahakam\s+Ulu\b|\bMahulu\b/i',
        'Kabupaten Kutai Kartanegara' => '/(?:Kabupaten|Kab\.?)\s+Kutai\s+Kartanegara|\bKutai\s+Kartanegara\b|\bKukar\b/i',
        'Kabupaten Kutai Timur'       => '/(?:Kabupaten|Kab\.?)\s+Kutai\s+Timur|\bKutai\s+Timur\b|\bKutim\b/i',
        'Kabupaten Kutai Barat'       => '/(?:Kabupaten|Kab\.?)\s+Kutai\s+Barat|\bKutai\s+Barat\b|\bKubar\b/i',
        'Kabupaten Penajam Paser Utara' => '/(?:Kabupaten|Kab\.?)\s+Penajam\s+Paser\s+Utara|\bPenajam\s+Paser\s+Utara\b|\bPPU\b/i',
        'Kabupaten Paser'             => '/(?:Kabupaten|Kab\.?)\s+Paser\b|\bTanah\s+Grogot\b/i',
        'Kabupaten Berau'             => '/(?:Kabupaten|Kab\.?)\s+Berau\b|\bTanjung\s+Redeb\b/i',
        'Kota Balikpapan'             => '/Kota\s+Balikpapan|\bBalikpapan\b/i',
        'Kota Bontang'                => '/Kota\s+Bontang|\bBontang\b/i',
        'Kota Samarinda'              => '/di\s+Kota\s+Samarinda|wilayah\s+Kota\s+Samarinda/i',
    ];
    // Cari di bagian "Untuk" terlebih dahulu agar "Dikeluarkan di Samarinda" tidak mengalahkan kota tujuan
    $untukScope = $flat;
    if (preg_match('/Untuk\s*[:.]?\s*(.+)$/i', $flat, $mu)) {
        $untukScope = $mu[1];
        // Potong sebelum "Dikeluarkan di" / "Ditetapkan di"
        $untukScope = preg_replace('/(?:Dikeluarkan|Ditetapkan)\s+di\s+.*/i', '', $untukScope);
    }
    foreach ($kaltimMap as $stdCity => $rx) {
        if (preg_match($rx, $untukScope)) {
            $result['kab_kota'] = $stdCity;
            break;
        }
    }
    if ($result['kab_kota'] === '') {
        // Cek seluruh teks & nama file (selain "Dikeluarkan di Samarinda")
        $searchPool = preg_replace('/(?:Dikeluarkan|Ditetapkan)\s+di\s*[:.]?\s*Samarinda/i', '', $flat) . ' ' . $origFilename;
        foreach ($kaltimMap as $stdCity => $rx) {
            if (preg_match($rx, $searchPool)) {
                $result['kab_kota'] = $stdCity;
                break;
            }
        }
        if ($result['kab_kota'] === '' && preg_match('/\bSamarinda\b/i', $untukScope . ' ' . $origFilename)) {
            $result['kab_kota'] = 'Kota Samarinda';
        }
    }

    // 3. TANGGAL MULAI & SELESAI TUGAS (di bagian Untuk / rentang tanggal)
    // Format A: "11 s.d. 15 Oktober 2026" / "11 s/d 15 Oktober 2026" / "11 - 15 Oktober 2026" / "11 sampai dengan 15 Oktober 2026"
    if (preg_match('/(\d{1,2})\s*(?:s\.?d\.?|s\/d|sampai\s+dengan|hingga|\-|–|—)\s*(\d{1,2})\s+' . $monthPattern . '\s+(\d{4})/i', $untukScope, $m)) {
        $result['start_date'] = sptIndoDateToIso($m[1], $m[3], $m[4]);
        $result['end_date']   = sptIndoDateToIso($m[2], $m[3], $m[4]);
    }
    // Format B: lintas bulan "29 September s.d. 02 Oktober 2026"
    elseif (preg_match('/(\d{1,2})\s+' . $monthPattern . '\s*(?:s\.?d\.?|s\/d|sampai\s+dengan|hingga|\-|–|—)\s*(\d{1,2})\s+' . $monthPattern . '\s+(\d{4})/i', $untukScope, $m)) {
        $result['start_date'] = sptIndoDateToIso($m[1], $m[2], $m[5]);
        $result['end_date']   = sptIndoDateToIso($m[3], $m[4], $m[5]);
    }
    // Format C: lintas tahun "29 Desember 2025 s.d. 02 Januari 2026"
    elseif (preg_match('/(\d{1,2})\s+' . $monthPattern . '\s+(\d{4})\s*(?:s\.?d\.?|s\/d|sampai\s+dengan|hingga|\-|–|—)\s*(\d{1,2})\s+' . $monthPattern . '\s+(\d{4})/i', $untukScope, $m)) {
        $result['start_date'] = sptIndoDateToIso($m[1], $m[2], $m[3]);
        $result['end_date']   = sptIndoDateToIso($m[4], $m[5], $m[6]);
    }
    // Format D: numerik "11/10/2026 s.d. 15/10/2026"
    elseif (preg_match('/(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})\s*(?:s\.?d\.?|s\/d|\-|–)\s*(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})/i', $untukScope, $m)) {
        $result['start_date'] = sptIndoDateToIso($m[1], $m[2], $m[3]);
        $result['end_date']   = sptIndoDateToIso($m[4], $m[5], $m[6]);
    }
    // Format E: tanggal tunggal pada bagian Untuk ("pada tanggal 15 Oktober 2026")
    elseif (preg_match('/(?:tanggal|tgl\.?)\s+(\d{1,2})\s+' . $monthPattern . '\s+(\d{4})/i', $untukScope, $m)) {
        $dIso = sptIndoDateToIso($m[1], $m[2], $m[3]);
        $result['start_date'] = $dIso;
        $result['end_date']   = $dIso;
    }

    // 4. TANGGAL SPT (biasanya di bagian penutup: "Pada tanggal : 09 Oktober 2026" / "Samarinda, 09 Oktober 2026")
    if (preg_match('/(?:Pada\s+tanggal|Ditetapkan\s+di\s+[A-Za-z\s]+pada\s+tanggal|Samarinda\s*,)\s*[:.]?\s*(\d{1,2})\s+' . $monthPattern . '\s+(\d{4})/i', $flat, $m)) {
        $result['spt_date'] = sptIndoDateToIso($m[1], $m[2], $m[3]);
    } elseif (preg_match('/(?:Pada\s+tanggal|Samarinda\s*,)\s*[:.]?\s*(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})/i', $flat, $m)) {
        $result['spt_date'] = sptIndoDateToIso($m[1], $m[2], $m[3]);
    } elseif ($result['start_date'] !== '') {
        // Fallback halus jika tanggal terbit SPT tidak terbaca
        $result['spt_date'] = $result['start_date'];
    }

    // 5. NAMA AGENDA / KEGIATAN TUGAS
    if (preg_match('/(?:Melaksanakan\s+kegiatan|Melaksanakan\s+tugas|Melaksanakan)\s+([^.\n]{10,180})/i', $untukScope, $m)) {
        $act = trim($m[1]);
        $act = preg_replace('/\s+(?:di\s+(?:Kabupaten|Kab\.?|Kota|Wilayah)|pada\s+tanggal|tanggal\s+\d|selama\s+\d).*/i', '', $act);
        $act = trim($act, " .,;:-");
        if (strlen($act) >= 8) {
            $result['activity_name'] = $act;
        }
    }
    if ($result['activity_name'] === '' && stripos($flat, 'Pemantauan Spektrum Frekuensi Radio') !== false) {
        $result['activity_name'] = 'Pemantauan Spektrum Frekuensi Radio dan Alat dan/atau Perangkat Telekomunikasi';
    }

    // 6. DAFTAR PETUGAS PELAKSANA (cocokkan nama user terdaftar Balmon yang muncul di teks SPT)
    $allUsers = $pdo->query("SELECT id, name FROM users ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
    $foundOfficers = [];
    foreach ($allUsers as $u) {
        $fullName = trim((string)$u['name']);
        $baseName = trim(explode(',', $fullName)[0]);
        if (strlen($baseName) < 5) continue;
        $pos = stripos($flat, $baseName);
        if ($pos !== false) {
            // Hindari Kepala Balai penanda tangan di bagian bawah ("Kepala Balai ... Edi Mulyono")
            $before = substr($flat, max(0, $pos - 90), 90);
            if (preg_match('/Kepala\s+Balai|Plt\.\s*Kepala/i', $before)) continue;
            $foundOfficers[$pos] = $fullName;
        }
    }
    if (!empty($foundOfficers)) {
        ksort($foundOfficers);
        $result['officers'] = array_values(array_slice(array_unique($foundOfficers), 0, 4));
    }

    // 7. CROSS-CHECK TABEL MONITORING_SCHEDULES (jika Nomor SPT cocok, lengkapi kolom yang masih kosong!)
    $schRow = null;
    try {
        if ($result['spt_number'] !== '') {
            $stSch = $pdo->prepare("SELECT * FROM monitoring_schedules WHERE spt_number = ? OR spt_number LIKE ? LIMIT 1");
            $stSch->execute([$result['spt_number'], '%' . $result['spt_number'] . '%']);
            $schRow = $stSch->fetch(PDO::FETCH_ASSOC) ?: null;
        } elseif (preg_match('/\b(\d{1,4})\b/', $origFilename, $fnM)) {
            $stSch = $pdo->prepare("SELECT * FROM monitoring_schedules WHERE spt_number LIKE ? LIMIT 1");
            $stSch->execute([$fnM[1] . '/%']);
            $candSch = $stSch->fetch(PDO::FETCH_ASSOC);
            if ($candSch && ($result['kab_kota'] === '' || stripos($candSch['location'] ?? '', str_replace(['Kabupaten ', 'Kota '], '', $result['kab_kota'])) !== false)) {
                $schRow = $candSch;
            }
        }
    } catch (Exception $eSch) {
        $schRow = null;
    }

    if ($schRow) {
        $result['matched_schedule'] = true;
        if ($result['spt_number'] === '' && !empty($schRow['spt_number'])) $result['spt_number'] = $schRow['spt_number'];
        if ($result['spt_date'] === '' && !empty($schRow['spt_date'])) $result['spt_date'] = $schRow['spt_date'];
        if ($result['activity_name'] === '' && !empty($schRow['title'])) $result['activity_name'] = $schRow['title'];
        if ($result['kab_kota'] === '' && !empty($schRow['location'])) $result['kab_kota'] = $schRow['location'];
        if ($result['start_date'] === '' && !empty($schRow['start_date'])) $result['start_date'] = $schRow['start_date'];
        if ($result['end_date'] === '' && !empty($schRow['end_date'])) $result['end_date'] = $schRow['end_date'];
        if (empty($result['officers']) && !empty($schRow['member_names'])) {
            $result['officers'] = array_values(array_filter(array_map('trim', explode(',', $schRow['member_names']))));
        }
    }

    return $result;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    try {
        $pdo = getDbConnection();
        if (empty($_FILES['file_spt_scan']['name']) || $_FILES['file_spt_scan']['error'] !== UPLOAD_ERR_OK) {
            sptSendJson(['ok' => false, 'error' => 'File SPT belum dipilih atau gagal diunggah.'], 400);
        }

        $origName = (string)$_FILES['file_spt_scan']['name'];
        $tmpPath  = (string)$_FILES['file_spt_scan']['tmp_name'];
        $ext      = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

        if (!in_array($ext, ['pdf', 'docx', 'txt', 'jpg', 'jpeg', 'png'], true)) {
            sptSendJson(['ok' => false, 'error' => 'Format file SPT harus PDF, DOCX, JPG, atau PNG.'], 400);
        }

        $rawText = '';
        if ($ext === 'pdf') {
            $rawText = sptExtractTextFromPdf($tmpPath);
        } elseif ($ext === 'docx') {
            $rawText = sptExtractTextFromDocx($tmpPath);
        } elseif ($ext === 'txt') {
            $rawText = (string)@file_get_contents($tmpPath);
        }

        $parsed = sptParseFieldsFromText($rawText, $origName, $pdo);
        $filledFields = [];
        foreach (['spt_number', 'spt_date', 'activity_name', 'kab_kota', 'start_date', 'end_date'] as $fk) {
            if (!empty($parsed[$fk])) $filledFields[] = $fk;
        }

        sptSendJson([
            'ok'             => true,
            'filename'       => $origName,
            'ext'            => $ext,
            'has_text_layer' => strlen(trim($rawText)) >= 20,
            'filled_count'   => count($filledFields),
            'filled_fields'  => $filledFields,
            'data'           => $parsed,
            'text_preview'   => mb_substr(preg_replace('/\s+/', ' ', $rawText), 0, 220, 'UTF-8')
        ]);
    } catch (Throwable $e) {
        sptSendJson(['ok' => false, 'error' => 'Gagal membaca isi SPT: ' . $e->getMessage()], 500);
    }
}

sptSendJson(['ok' => false, 'error' => 'Method not allowed.'], 405);
