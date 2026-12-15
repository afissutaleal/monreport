<?php
// database/seed_sfr_pk_monthly_2026.php
// Seed resmi Rekapitulasi Bulanan Capaian PK Monitoring SFR Tahun 2026 (Januari - November 2026)
// Sumber: Rekapitulasi Bulanan Capaian PK Balmon Kelas I Samarinda TA 2026

require_once __DIR__ . '/../config/database.php';

$pdo = getDbConnection();

$pdo->exec("
    CREATE TABLE IF NOT EXISTS sfr_pk_monthly_summary (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        year INTEGER DEFAULT 2026,
        month_num INTEGER,
        month_name VARCHAR(30),
        city VARCHAR(100),
        isr_total INTEGER,
        isr_target REAL,
        isr_monitored INTEGER,
        isr_achieved INTEGER DEFAULT 0,
        band_target INTEGER DEFAULT 15,
        band_monitored INTEGER DEFAULT 0,
        band_achieved INTEGER DEFAULT 0,
        iden_total INTEGER DEFAULT 0,
        iden_target INTEGER DEFAULT 0,
        iden_identified INTEGER DEFAULT 0,
        iden_achieved INTEGER DEFAULT 0,
        pk_achieved INTEGER DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )
");

$baseIsr = [
    'KUTAI KARTANEGARA'   => [573, 343.8],
    'KUTAI TIMUR'         => [507, 304.2],
    'BERAU'               => [311, 186.6],
    'KOTA BALIKPAPAN'     => [160, 96.0],
    'KUTAI BARAT'         => [197, 118.2],
    'KOTA SAMARINDA'      => [112, 67.2],
    'PASER'               => [183, 109.8],
    'KOTA BONTANG'        => [81,  48.6],
    'PENAJAM PASER UTARA' => [49,  29.4],
    'MAHAKAM ULU'         => [13,  7.8],
];

// Format per kota: [isr_monitored, isr_achieved, band_monitored, band_achieved, iden_total, iden_achieved, pk_achieved, isr_target_override?]
$monthlyData = [
    1 => ['Januari', [
        'KUTAI KARTANEGARA'   => [0, 0, 0, 0, 0, 0, 0],
        'KUTAI TIMUR'         => [0, 0, 0, 0, 0, 0, 0],
        'BERAU'               => [0, 0, 0, 0, 0, 0, 0],
        'KOTA BALIKPAPAN'     => [0, 0, 0, 0, 0, 0, 0],
        'KUTAI BARAT'         => [0, 0, 0, 0, 0, 0, 0],
        'KOTA SAMARINDA'      => [0, 0, 0, 0, 0, 0, 0],
        'PASER'               => [0, 0, 0, 0, 0, 0, 0],
        'KOTA BONTANG'        => [0, 0, 0, 0, 0, 0, 0],
        'PENAJAM PASER UTARA' => [0, 0, 0, 0, 0, 0, 0],
        'MAHAKAM ULU'         => [0, 0, 0, 0, 0, 0, 0],
    ]],
    2 => ['Februari', [
        'KUTAI KARTANEGARA'   => [540, 1, 15, 1, 560, 1, 1],
        'KUTAI TIMUR'         => [22,  0, 15, 1, 40,  1, 0],
        'BERAU'               => [39,  0, 15, 1, 75,  1, 0],
        'KOTA BALIKPAPAN'     => [82,  0, 15, 1, 169, 1, 0],
        'KUTAI BARAT'         => [192, 1, 15, 1, 210, 1, 1],
        'KOTA SAMARINDA'      => [51,  0, 15, 1, 96,  1, 0],
        'PASER'               => [0,   0, 0,  0, 0,   1, 0],
        'KOTA BONTANG'        => [78,  1, 15, 1, 150, 1, 1],
        'PENAJAM PASER UTARA' => [0,   0, 0,  0, 0,   1, 0],
        'MAHAKAM ULU'         => [0,   0, 0,  0, 0,   1, 0],
    ]],
    3 => ['Maret', [
        'KUTAI KARTANEGARA'   => [483, 1, 15, 1, 560,  1, 1],
        'KUTAI TIMUR'         => [21,  0, 15, 1, 74,   1, 0],
        'BERAU'               => [35,  0, 15, 1, 131,  1, 0],
        'KOTA BALIKPAPAN'     => [112, 1, 15, 1, 1167, 1, 1],
        'KUTAI BARAT'         => [187, 1, 15, 1, 210,  1, 1],
        'KOTA SAMARINDA'      => [91,  1, 15, 1, 617,  1, 1],
        'PASER'               => [173, 1, 15, 1, 237,  1, 1, 110.0],
        'KOTA BONTANG'        => [72,  1, 15, 1, 168,  1, 1],
        'PENAJAM PASER UTARA' => [0,   0, 0,  0, 0,    1, 0],
        'MAHAKAM ULU'         => [0,   0, 0,  0, 0,    1, 0],
    ]],
    4 => ['April', [
        'KUTAI KARTANEGARA'   => [483, 1, 15, 1, 560,  1, 1],
        'KUTAI TIMUR'         => [441, 1, 15, 1, 583,  1, 1],
        'BERAU'               => [52,  0, 15, 1, 217,  1, 0],
        'KOTA BALIKPAPAN'     => [112, 1, 15, 1, 1258, 1, 1],
        'KUTAI BARAT'         => [187, 1, 15, 1, 210,  1, 1],
        'KOTA SAMARINDA'      => [94,  1, 15, 1, 698,  1, 1],
        'PASER'               => [173, 1, 15, 1, 237,  1, 1, 110.0],
        'KOTA BONTANG'        => [72,  1, 15, 1, 168,  1, 1],
        'PENAJAM PASER UTARA' => [0,   0, 0,  0, 0,    1, 0],
        'MAHAKAM ULU'         => [0,   0, 0,  0, 0,    1, 0],
    ]],
    5 => ['Mei', [
        'KUTAI KARTANEGARA'   => [483, 1, 15, 1, 560,  1, 1],
        'KUTAI TIMUR'         => [441, 1, 15, 1, 629,  1, 1],
        'BERAU'               => [52,  0, 15, 1, 217,  1, 0],
        'KOTA BALIKPAPAN'     => [112, 1, 15, 1, 1408, 1, 1],
        'KUTAI BARAT'         => [187, 1, 15, 1, 210,  1, 1],
        'KOTA SAMARINDA'      => [94,  1, 15, 1, 698,  1, 1],
        'PASER'               => [173, 1, 15, 1, 237,  1, 1, 110.0],
        'KOTA BONTANG'        => [72,  1, 15, 1, 168,  1, 1],
        'PENAJAM PASER UTARA' => [0,   0, 0,  0, 0,    1, 0],
        'MAHAKAM ULU'         => [0,   0, 0,  0, 0,    1, 0],
    ]],
    6 => ['Juni', [
        'KUTAI KARTANEGARA'   => [483, 1, 15, 1, 560,  1, 1],
        'KUTAI TIMUR'         => [441, 1, 15, 1, 675,  1, 1],
        'BERAU'               => [294, 1, 15, 1, 515,  1, 1],
        'KOTA BALIKPAPAN'     => [112, 1, 15, 1, 1515, 1, 1],
        'KUTAI BARAT'         => [187, 1, 15, 1, 210,  1, 1],
        'KOTA SAMARINDA'      => [95,  1, 15, 1, 750,  1, 1],
        'PASER'               => [173, 1, 15, 1, 237,  1, 1, 110.0],
        'KOTA BONTANG'        => [72,  1, 15, 1, 168,  1, 1],
        'PENAJAM PASER UTARA' => [0,   0, 0,  0, 0,    1, 0],
        'MAHAKAM ULU'         => [0,   0, 0,  0, 0,    1, 0],
    ]],
    7 => ['Juli', [
        'KUTAI KARTANEGARA'   => [483, 1, 15, 1, 560,  1, 1],
        'KUTAI TIMUR'         => [441, 1, 15, 1, 716,  1, 1],
        'BERAU'               => [294, 1, 15, 1, 515,  1, 1],
        'KOTA BALIKPAPAN'     => [112, 1, 15, 1, 1614, 1, 1],
        'KUTAI BARAT'         => [187, 1, 15, 1, 286,  1, 1],
        'KOTA SAMARINDA'      => [95,  1, 15, 1, 890,  1, 1],
        'PASER'               => [173, 1, 15, 1, 237,  1, 1, 110.0],
        'KOTA BONTANG'        => [72,  1, 15, 1, 168,  1, 1],
        'PENAJAM PASER UTARA' => [0,   0, 0,  0, 0,    1, 0],
        'MAHAKAM ULU'         => [0,   0, 0,  0, 0,    1, 0],
    ]],
    8 => ['Agustus', [
        'KUTAI KARTANEGARA'   => [483, 1, 15, 1, 560,  1, 1],
        'KUTAI TIMUR'         => [441, 1, 15, 1, 752,  1, 1],
        'BERAU'               => [294, 1, 15, 1, 515,  1, 1],
        'KOTA BALIKPAPAN'     => [112, 1, 15, 1, 1671, 1, 1],
        'KUTAI BARAT'         => [187, 1, 15, 1, 286,  1, 1],
        'KOTA SAMARINDA'      => [95,  1, 15, 1, 989,  1, 1],
        'PASER'               => [173, 1, 15, 1, 237,  1, 1, 110.0],
        'KOTA BONTANG'        => [72,  1, 15, 1, 168,  1, 1],
        'PENAJAM PASER UTARA' => [0,   0, 0,  0, 0,    1, 0],
        'MAHAKAM ULU'         => [0,   0, 0,  0, 0,    1, 0],
    ]],
    9 => ['September', [
        'KUTAI KARTANEGARA'   => [483, 1, 15, 1, 560,  1, 1],
        'KUTAI TIMUR'         => [442, 1, 15, 1, 819,  1, 1],
        'BERAU'               => [294, 1, 15, 1, 515,  1, 1],
        'KOTA BALIKPAPAN'     => [112, 1, 15, 1, 1861, 1, 1],
        'KUTAI BARAT'         => [187, 1, 15, 1, 286,  1, 1],
        'KOTA SAMARINDA'      => [95,  1, 15, 1, 989,  1, 1],
        'PASER'               => [173, 1, 15, 1, 237,  1, 1, 110.0],
        'KOTA BONTANG'        => [72,  1, 15, 1, 168,  1, 1],
        'PENAJAM PASER UTARA' => [42,  1, 15, 1, 137,  1, 1],
        'MAHAKAM ULU'         => [0,   0, 0,  0, 0,    1, 0],
    ]],
    10 => ['Oktober', [
        'KUTAI KARTANEGARA'   => [483, 1, 15, 1, 560,  1, 1],
        'KUTAI TIMUR'         => [442, 1, 15, 1, 862,  1, 1],
        'BERAU'               => [294, 1, 15, 1, 515,  1, 1],
        'KOTA BALIKPAPAN'     => [112, 1, 15, 1, 1967, 1, 1],
        'KUTAI BARAT'         => [187, 1, 15, 1, 286,  1, 1],
        'KOTA SAMARINDA'      => [95,  1, 15, 1, 1070, 1, 1],
        'PASER'               => [173, 1, 15, 1, 237,  1, 1, 110.0],
        'KOTA BONTANG'        => [72,  1, 15, 1, 168,  1, 1],
        'PENAJAM PASER UTARA' => [42,  1, 15, 1, 137,  1, 1],
        'MAHAKAM ULU'         => [13,  1, 15, 1, 29,   1, 1, 8.0],
    ]],
    11 => ['November', [
        'KUTAI KARTANEGARA'   => [483, 1, 15, 1, 560,  1, 1],
        'KUTAI TIMUR'         => [442, 1, 15, 1, 899,  1, 1],
        'BERAU'               => [294, 1, 15, 1, 515,  1, 1],
        'KOTA BALIKPAPAN'     => [112, 1, 15, 1, 2059, 1, 1],
        'KUTAI BARAT'         => [187, 1, 15, 1, 286,  1, 1],
        'KOTA SAMARINDA'      => [95,  1, 15, 1, 1210, 1, 1],
        'PASER'               => [173, 1, 15, 1, 237,  1, 1, 110.0],
        'KOTA BONTANG'        => [72,  1, 15, 1, 168,  1, 1],
        'PENAJAM PASER UTARA' => [42,  1, 15, 1, 137,  1, 1],
        'MAHAKAM ULU'         => [13,  1, 15, 1, 29,   1, 1, 8.0],
    ]],
];

$pdo->beginTransaction();
try {
    $stmtDel = $pdo->prepare("DELETE FROM sfr_pk_monthly_summary WHERE year = 2026 AND month_num BETWEEN 1 AND 11");
    $stmtDel->execute();

    $stmtIns = $pdo->prepare("
        INSERT INTO sfr_pk_monthly_summary
        (year, month_num, month_name, city, isr_total, isr_target, isr_monitored, isr_achieved, band_target, band_monitored, band_achieved, iden_total, iden_target, iden_identified, iden_achieved, pk_achieved)
        VALUES (2026, ?, ?, ?, ?, ?, ?, ?, 15, ?, ?, ?, ?, ?, ?, ?)
    ");

    foreach ($monthlyData as $mNum => [$mName, $cities]) {
        foreach ($cities as $city => $v) {
            [$isrTot, $isrTgtDef] = $baseIsr[$city];
            $isrTgt = isset($v[7]) ? (float)$v[7] : (float)$isrTgtDef;
            $stmtIns->execute([
                $mNum, $mName, $city,
                $isrTot, $isrTgt,
                $v[0], $v[1],
                $v[2], $v[3],
                $v[4], $v[4], $v[4], $v[5],
                $v[6]
            ]);
        }
    }

    $pdo->commit();
    echo "Berhasil memperbarui sfr_pk_monthly_summary TA 2026 (Januari - November: " . (count($monthlyData) * 10) . " baris).\n";
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    fwrite(STDERR, "Gagal seed: " . $e->getMessage() . "\n");
    exit(1);
}
