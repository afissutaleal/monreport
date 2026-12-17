<?php
// api/pfr_ai_tutor.php
// Endpoint Hybrid AI Tutor PFR (Gemini API + Fallback Asisten Lokal)
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/auth.php';
requireAuth();
require_once __DIR__ . '/../includes/pfr_knowledge_data.php';
if (file_exists(__DIR__ . '/../config/ai_config.php')) {
    require_once __DIR__ . '/../config/ai_config.php';
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$raw = file_get_contents('php://input');
$payload = json_decode($raw, true);
$question = trim((string)($payload['question'] ?? ''));
$history = is_array($payload['history'] ?? null) ? $payload['history'] : [];

if ($question === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Pertanyaan tidak boleh kosong.']);
    exit;
}

$apiKey = defined('GEMINI_API_KEY') ? trim((string)GEMINI_API_KEY) : '';
$model = defined('GEMINI_MODEL') ? trim((string)GEMINI_MODEL) : 'gemini-2.5-flash';

// 1. Try Gemini API if API Key is configured and cURL is available
if ($apiKey !== '' && function_exists('curl_init')) {
    $systemPrompt = "Anda adalah AI Tutor PFR (Pengendali Frekuensi Radio) untuk petugas Balai Monitor Spektrum Frekuensi Radio (Balmon) di Indonesia (Kementerian Komunikasi dan Digital / DJID).\n"
        . "Tugas Anda adalah membantu petugas belajar secara jelas, akurat, terstruktur, dan praktis dalam bahasa Indonesia tentang:\n"
        . "- Regulasi Nasional (UU Telekomunikasi, PP No. 46 Tahun 2021, TASFR, ISR, IPFR, Izin Kelas, BHP Frekuensi, Sertifikasi Alat/Perangkat).\n"
        . "- Regulasi Global ITU (ITU-R, WRC, Radio Regulations, Region 1/2/3, Class of Station seperti FX/FB/ML/BC/BT/FC/MS/FA/MA, Classification of Emissions, Article 19 Call Sign).\n"
        . "- Konsep Teknis Spektrum (AM, FM, SSB, Carson's Rule, propagasi ground/sky/space wave, interferensi co-channel/adjacent/IMD/harmonik).\n"
        . "- Teknis Pengukuran Lapangan (Occupied Bandwidth 99% vs x-dB -26 dB sesuai ITU-R SM.328/SM.443, SINPO sesuai ITU-R SM.1135, Direction Finding AOA/TDOA, Drive Test QoS, Okupansi Spektrum FCO/FBO).\n"
        . "- Infrastruktur Digital (BTS 4G/5G, Microwave Link, TV Digital DVB-T2 & 700 MHz, Radio FM, Satelit GSO/NGSO, Wi-Fi 6/6E, LoRaWAN).\n"
        . "Jawab dengan ringkas namun padat, gunakan poin-poin bila perlu, dan selalu kaitkan dengan praktik kerja PFR di lapangan.";

    $contents = [];
    foreach (array_slice($history, -6) as $msg) {
        $role = ($msg['role'] ?? '') === 'model' ? 'model' : 'user';
        $text = trim((string)($msg['text'] ?? ''));
        if ($text !== '') {
            $contents[] = ['role' => $role, 'parts' => [['text' => $text]]];
        }
    }
    $contents[] = ['role' => 'user', 'parts' => [['text' => $question]]];

    $body = json_encode([
        'systemInstruction' => ['parts' => [['text' => $systemPrompt]]],
        'contents' => $contents,
        'generationConfig' => [
            'temperature' => 0.4,
            'maxOutputTokens' => 900,
        ],
    ]);

    $url = "https://generativelanguage.googleapis.com/v1beta/models/" . rawurlencode($model) . ":generateContent?key=" . rawurlencode($apiKey);
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_TIMEOUT => 20,
    ]);
    $resp = curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($resp !== false && $httpCode >= 200 && $httpCode < 300) {
        $data = json_decode($resp, true);
        $aiText = $data['candidates'][0]['content']['parts'][0]['text'] ?? '';
        if (trim($aiText) !== '') {
            echo json_encode([
                'success' => true,
                'mode' => 'gemini',
                'mode_label' => 'Gemini AI',
                'answer' => trim($aiText),
                'related' => [],
            ]);
            exit;
        }
    }
}

// 2. Local Smart Knowledge Assistant Fallback (Offline-ready)
$items = getPfrKnowledgeItems();
$qLower = mb_strtolower($question, 'UTF-8');

// Quick Glossary for short technical terms
$glossary = [
    'erp' => '**ERP (Effective Radiated Power)** adalah daya pancar efektif relatif terhadap antena dipol setengah gelombang (dBd). Umumnya tercantum pada izin stasiun radio siaran FM/TV.',
    'eirp' => '**EIRP (Equivalent Isotropically Radiated Power)** adalah daya pancar efektif relatif terhadap antena isotropis (dBi): `EIRP (dBm) = P_tx (dBm) - Loss Kabel (dB) + Gain Antena (dBi)`.',
    'rbw' => '**RBW (Resolution Bandwidth)** adalah lebar filter IF pada Spectrum Analyzer yang menentukan ketajaman pemisahan dua sinyal berdekatan. Untuk ukur OBW, RBW disetel sekitar 1%–3% dari bandwidth sinyal.',
    'vbw' => '**VBW (Video Bandwidth)** adalah filter penghalus (averaging) tampilan spektrum setelah detektor pada Spectrum Analyzer. Untuk pengukuran bandwidth, biasanya disetel `VBW ≥ 3 × RBW`.',
    'vswr' => '**VSWR (Voltage Standing Wave Ratio)** mengukur kecocokan impedansi antara pemancar, kabel koaksial, dan antena. Nilai ideal mendekati `1.0 : 1` (umumnya `< 1.5 : 1` agar daya pantul minimal).',
    'bhp' => '**BHP Frekuensi (Biaya Hak Penggunaan)** adalah Penerimaan Negara Bukan Pajak (PNBP) yang wajib dibayar oleh pemegang ISR atau IPFR setiap tahun sesuai peraturan pemerintah.',
    'fbo' => '**FBO (Frequency Band Occupancy)** adalah persentase waktu atau kanal yang terpakai dalam satu pita frekuensi tertentu selama periode pengamatan.',
    'fco' => '**FCO (Frequency Channel Occupancy)** adalah persentase waktu penggunaan suatu kanal frekuensi tertentu di atas ambang batas (threshold) yang ditetapkan.',
    'dbm' => '**dBm** adalah satuan tingkat daya dalam desibel relatif terhadap 1 miliwatt (`0 dBm = 1 mW`, `30 dBm = 1 Watt`, `-95 dBm` umum dipakai sebagai acuan kekuatan sinyal RSRP seluler).',
];

$tokens = preg_split('/[\s,?.!;:()\/\-]+/u', $qLower, -1, PREG_SPLIT_NO_EMPTY);
$stopWords = ['apa', 'itu', 'yang', 'dan', 'atau', 'di', 'ke', 'dari', 'untuk', 'dengan', 'bagaimana', 'cara', 'mengapa', 'kenapa', 'adalah', 'jelaskan', 'beda', 'perbedaan', 'tentang', 'seputar', 'pada', 'dalam', 'bisa', 'saat'];
$keywords = array_values(array_filter($tokens, fn($t) => mb_strlen($t, 'UTF-8') >= 2 && !in_array($t, $stopWords, true)));

$scored = [];
foreach ($items as $it) {
    $haystackTitle = mb_strtolower($it['title'] . ' ' . $it['badge'] . ' ' . $it['category'], 'UTF-8');
    $haystackBody = mb_strtolower($it['summary'] . ' ' . $it['relevance'] . ' ' . implode(' ', $it['details']) . ' ' . implode(' ', $it['key_points']) . ' ' . $it['reference'], 'UTF-8');

    $score = 0;
    foreach ($keywords as $kw) {
        if (mb_strpos($haystackTitle, $kw) !== false) $score += 5;
        if (mb_strpos($haystackBody, $kw) !== false) $score += 2;
    }
    if ($score > 0) {
        $scored[] = ['score' => $score, 'item' => $it];
    }
}

usort($scored, fn($a, $b) => $b['score'] <=> $a['score']);

$glossaryHits = [];
foreach ($glossary as $gKey => $gDesc) {
    if (in_array($gKey, $keywords, true) || mb_strpos($qLower, $gKey) !== false) {
        $glossaryHits[] = $gDesc;
    }
}

$answerParts = [];
$related = [];

if (!empty($glossaryHits)) {
    $answerParts[] = "**Istilah Teknis Terkait:**\n" . implode("\n", array_map(fn($g) => "- " . $g, $glossaryHits));
}

if (!empty($scored)) {
    $top = $scored[0]['item'];
    $answerParts[] = "**{$top['title']}** *({$top['category']} • {$top['badge']})*\n\n"
        . $top['details'][0]
        . (isset($top['details'][1]) ? "\n\n" . $top['details'][1] : '')
        . "\n\n**Poin Kunci PFR:**\n" . implode("\n", array_map(fn($k) => "- " . $k, $top['key_points']))
        . "\n\n**Relevansi Tugas PFR:** {$top['relevance']}\n"
        . "**Referensi:** {$top['reference']}";

    foreach (array_slice($scored, 0, 3) as $s) {
        $related[] = ['id' => $s['item']['id'], 'title' => $s['item']['title']];
    }
} elseif (empty($glossaryHits)) {
    $answerParts[] = "Saya belum menemukan kecocokan persis di bank materi lokal untuk pertanyaan tersebut. Coba gunakan kata kunci seperti **AM**, **FM**, **OBW / Bandwidth**, **SINPO**, **Kelas Stasiun**, **Call Sign**, **WRC**, **TASFR**, **ISR**, **BTS**, **Airband**, atau **TDOA**.\n\n"
        . "*(Tip: Anda juga dapat mengisi `GEMINI_API_KEY` di `config/ai_config.php` agar AI Tutor dapat menjawab pertanyaan bebas secara generatif.)*";
}

echo json_encode([
    'success' => true,
    'mode' => 'local',
    'mode_label' => 'Asisten Lokal (Offline)',
    'answer' => implode("\n\n", $answerParts),
    'related' => $related,
]);
