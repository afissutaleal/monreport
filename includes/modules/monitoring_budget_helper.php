<?php
// includes/modules/monitoring_budget_helper.php
// Realisasi Anggaran Khusus Kegiatan Monitoring (RO 13 - 18, 102, dan 103)

if (!function_exists('monBudgetEnsureAndLoad')) {
    function monBudgetEnsureAndLoad(PDO $pdo, int $year = 2026): array {
        if (!sqlTableExists($pdo, 'monitoring_budget_ro')) {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS monitoring_budget_ro (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    year INTEGER NOT NULL DEFAULT 2026,
                    ro_code TEXT NOT NULL,
                    ro_group TEXT NOT NULL,
                    uraian TEXT NOT NULL,
                    pagu REAL NOT NULL DEFAULT 0,
                    monthly_json TEXT NOT NULL DEFAULT '{}',
                    realisasi REAL NOT NULL DEFAULT 0,
                    sisa REAL NOT NULL DEFAULT 0,
                    pct REAL NOT NULL DEFAULT 0,
                    sub_items_json TEXT NOT NULL DEFAULT '[]',
                    sort_order INTEGER NOT NULL DEFAULT 0,
                    UNIQUE(year, ro_code)
                )
            ");
        }

        $chk = $pdo->prepare("SELECT COUNT(*) FROM monitoring_budget_ro WHERE year = ?");
        $chk->execute([$year]);
        $chkOld = $pdo->prepare("SELECT COUNT(*) FROM monitoring_budget_ro WHERE year = ? AND (ro_code = 'RO 102' OR ro_code = 'GL 078 · 103' OR ro_code = 'GL 078 · 103 (A–F)')");
        $chkOld->execute([$year]);
        if (((int)$chk->fetchColumn() === 0 || (int)$chkOld->fetchColumn() > 0) && $year === 2026) {
            $pdo->prepare("DELETE FROM monitoring_budget_ro WHERE year = ?")->execute([$year]);
            $seed = [
                [
                    'ro_code' => 'RO 13',
                    'ro_group' => 'monitoring',
                    'uraian' => 'Pemantauan, Pengukuran & Penanganan Gangguan Frekuensi Radio Dalam Kota Wilayah Kalimantan',
                    'pagu' => 10938000,
                    'months' => [0, 1880000, 0, 900015, 0, 0, 0, 0, 0, 0, 0, 0],
                    'realisasi' => 2780015,
                    'sisa' => 8157985,
                    'pct' => 25.42,
                    'subs' => [
                        ['nama' => 'BBM Operasional', 'pagu' => 2458000, 'realisasi' => 1100015, 'sisa' => 1357985],
                        ['nama' => 'Belanja Perjalanan Dinas Biasa', 'pagu' => 8480000, 'realisasi' => 1680000, 'sisa' => 6800000],
                    ],
                    'sort' => 1,
                ],
                [
                    'ro_code' => 'RO 14',
                    'ro_group' => 'monitoring',
                    'uraian' => 'Pemantauan, Pengukuran & Penanganan Gangguan Frekuensi Radio Luar Kota Transportasi Darat Wilayah Kalimantan',
                    'pagu' => 217752000,
                    'months' => [0, 36588130, 25380000, 50286105, 3386740, 0, 13480000, 855166, 15330246, 21640000, 0, 15384436],
                    'realisasi' => 182330823,
                    'sisa' => 35421177,
                    'pct' => 83.73,
                    'subs' => [
                        ['nama' => 'BBM Operasional', 'pagu' => 19275000, 'realisasi' => 13830272, 'sisa' => 5444728],
                        ['nama' => 'Belanja Perjalanan Dinas Biasa', 'pagu' => 198477000, 'realisasi' => 168500551, 'sisa' => 29976449],
                    ],
                    'sort' => 2,
                ],
                [
                    'ro_code' => 'RO 15',
                    'ro_group' => 'monitoring',
                    'uraian' => 'Pemantauan, Pengukuran & Penanganan Gangguan Frekuensi Radio Luar Kota Transportasi Udara Wilayah Kalimantan',
                    'pagu' => 30311000,
                    'months' => [0, 0, 0, 0, 0, 30310338, 0, 0, 0, 0, 0, 0],
                    'realisasi' => 30310338,
                    'sisa' => 662,
                    'pct' => 100.00,
                    'subs' => [
                        ['nama' => 'Sewa Kendaraan Roda 4', 'pagu' => 1800000, 'realisasi' => 1800000, 'sisa' => 0],
                        ['nama' => 'Belanja Perjalanan Dinas Biasa', 'pagu' => 28511000, 'realisasi' => 28510338, 'sisa' => 662],
                    ],
                    'sort' => 3,
                ],
                [
                    'ro_code' => 'RO 16',
                    'ro_group' => 'monitoring',
                    'uraian' => 'Pemantauan, Pengukuran & Penanganan Gangguan Frekuensi Radio Luar Kota Transportasi Laut/Sungai Wilayah Kalimantan',
                    'pagu' => 79285000,
                    'months' => [0, 0, 19421255, 14424915, 1100000, 0, 0, 0, 0, 44338525, 0, 0],
                    'realisasi' => 79284695,
                    'sisa' => 305,
                    'pct' => 100.00,
                    'subs' => [
                        ['nama' => 'BBM Operasional', 'pagu' => 10154000, 'realisasi' => 10153817, 'sisa' => 183],
                        ['nama' => 'Belanja Perjalanan Dinas Biasa', 'pagu' => 69131000, 'realisasi' => 69130878, 'sisa' => 122],
                    ],
                    'sort' => 4,
                ],
                [
                    'ro_code' => 'RO 17',
                    'ro_group' => 'monitoring',
                    'uraian' => 'Penertiban Frekuensi Radio dan Standar Perangkat Pos dan Informatika Dalam Kota Wilayah Kalimantan',
                    'pagu' => 15980000,
                    'months' => [0, 0, 0, 0, 6660000, 0, 0, 0, 0, 0, 9320000, 0],
                    'realisasi' => 15980000,
                    'sisa' => 0,
                    'pct' => 100.00,
                    'subs' => [
                        ['nama' => 'Belanja Bahan (Makan & Snack Rapat)', 'pagu' => 3240000, 'realisasi' => 3240000, 'sisa' => 0],
                        ['nama' => 'Honorarium Tim Instansi Luar', 'pagu' => 300000, 'realisasi' => 300000, 'sisa' => 0],
                        ['nama' => 'BBM Operasional', 'pagu' => 3600000, 'realisasi' => 3600000, 'sisa' => 0],
                        ['nama' => 'Belanja Perjalanan Dinas Dalam Kota', 'pagu' => 8840000, 'realisasi' => 8840000, 'sisa' => 0],
                    ],
                    'sort' => 5,
                ],
                [
                    'ro_code' => 'RO 18',
                    'ro_group' => 'monitoring',
                    'uraian' => 'Penertiban Frekuensi Radio dan Standar Perangkat Pos dan Informatika Luar Kota Transportasi Darat Wilayah Kalimantan',
                    'pagu' => 51838000,
                    'months' => [0, 0, 0, 0, 18807062, 0, 0, 0, 0, 0, 32450000, 0],
                    'realisasi' => 51257062,
                    'sisa' => 580938,
                    'pct' => 98.88,
                    'subs' => [
                        ['nama' => 'Belanja Bahan (Makan & Snack Rapat)', 'pagu' => 1080000, 'realisasi' => 1080000, 'sisa' => 0],
                        ['nama' => 'Honorarium Tim Instansi Luar', 'pagu' => 300000, 'realisasi' => 300000, 'sisa' => 0],
                        ['nama' => 'BBM Operasional', 'pagu' => 3297000, 'realisasi' => 3296062, 'sisa' => 938],
                        ['nama' => 'Sewa Kendaraan Roda 4', 'pagu' => 4050000, 'realisasi' => 4050000, 'sisa' => 0],
                        ['nama' => 'Belanja Perjalanan Dinas Biasa', 'pagu' => 43111000, 'realisasi' => 42531000, 'sisa' => 580000],
                    ],
                    'sort' => 6,
                ],
                [
                    'ro_code' => 'RO U19',
                    'ro_group' => 'monitoring',
                    'uraian' => 'Penertiban Frekuensi Radio dan Standar Perangkat Pos dan Informatika Luar Kota Transportasi Udara Wilayah Kalimantan',
                    'pagu' => 35910000,
                    'months' => [0, 0, 0, 0, 0, 21819200, 7210000, 0, 6880000, 0, 0, 0],
                    'realisasi' => 35909200,
                    'sisa' => 800,
                    'pct' => 100.00,
                    'subs' => [
                        ['nama' => 'Belanja Bahan (Makan & Snack Rapat)', 'pagu' => 1080000, 'realisasi' => 1080000, 'sisa' => 0],
                        ['nama' => 'Honorarium Tim Instansi Luar', 'pagu' => 300000, 'realisasi' => 300000, 'sisa' => 0],
                        ['nama' => 'Sewa Kendaraan Roda 4', 'pagu' => 4470000, 'realisasi' => 4470000, 'sisa' => 0],
                        ['nama' => 'Belanja Perjalanan Dinas Biasa', 'pagu' => 28700000, 'realisasi' => 28699200, 'sisa' => 800],
                        ['nama' => 'Belanja Perjalanan Dinas Dalam Kota', 'pagu' => 1360000, 'realisasi' => 1360000, 'sisa' => 0],
                    ],
                    'sort' => 7,
                ],
                [
                    'ro_code' => 'GL 078 · 103.A',
                    'ro_group' => 'sarpras',
                    'uraian' => 'Inspeksi Dalam Rangka Validasi Data Izin Stasiun Radio Luar Kota Transportasi Darat',
                    'pagu' => 49525000,
                    'months' => [0, 0, 0, 7140000, 1000000, 13609338, 7860000, 1419579, 0, 0, 18493861, 0],
                    'realisasi' => 49522778,
                    'sisa' => 2222,
                    'pct' => 100.00,
                    'subs' => [
                        ['nama' => 'BBM Operasional', 'pagu' => 5100000, 'realisasi' => 5097603, 'sisa' => 2397],
                        ['nama' => 'Belanja Perjalanan Dinas Biasa', 'pagu' => 44425000, 'realisasi' => 44425175, 'sisa' => -175],
                    ],
                    'sort' => 8,
                ],
                [
                    'ro_code' => 'GL 078 · 103.B',
                    'ro_group' => 'sarpras',
                    'uraian' => 'Inspeksi Dalam Rangka Validasi Data Izin Stasiun Radio Luar Kota Transportasi Udara',
                    'pagu' => 19124000,
                    'months' => [0, 0, 0, 0, 0, 0, 0, 16528000, 2596000, 0, 0, 0],
                    'realisasi' => 19124000,
                    'sisa' => 0,
                    'pct' => 100.00,
                    'subs' => [
                        ['nama' => 'BBM Operasional', 'pagu' => 2596000, 'realisasi' => 2596000, 'sisa' => 0],
                        ['nama' => 'Belanja Perjalanan Dinas Biasa', 'pagu' => 16528000, 'realisasi' => 16528000, 'sisa' => 0],
                    ],
                    'sort' => 9,
                ],
                [
                    'ro_code' => 'GL 078 · 103.C',
                    'ro_group' => 'sarpras',
                    'uraian' => 'Inspeksi Dalam Rangka Validasi Data Izin Stasiun Radio Luar Kota Transportasi Laut',
                    'pagu' => 29767000,
                    'months' => [0, 0, 0, 0, 6938036, 1900278, 0, 0, 0, 0, 18428000, 1975985],
                    'realisasi' => 29242299,
                    'sisa' => 524701,
                    'pct' => 98.24,
                    'subs' => [
                        ['nama' => 'BBM Operasional', 'pagu' => 3300000, 'realisasi' => 2974278, 'sisa' => 325722],
                        ['nama' => 'Belanja Perjalanan Dinas Biasa', 'pagu' => 26467000, 'realisasi' => 26268021, 'sisa' => 198979],
                    ],
                    'sort' => 10,
                ],
                [
                    'ro_code' => 'GL 078 · 103.D',
                    'ro_group' => 'sarpras',
                    'uraian' => 'Pengukuran Kualitas Layanan Infrastruktur Digital Luar Kota Transportasi Darat',
                    'pagu' => 47398000,
                    'months' => [0, 0, 15617000, 7715224, 1000000, 0, 0, 0, 0, 0, 0, 0],
                    'realisasi' => 24332224,
                    'sisa' => 23065776,
                    'pct' => 51.34,
                    'subs' => [
                        ['nama' => 'BBM Operasional', 'pagu' => 4250000, 'realisasi' => 2650000, 'sisa' => 1600000],
                        ['nama' => 'Belanja Perjalanan Dinas Biasa', 'pagu' => 43148000, 'realisasi' => 21682224, 'sisa' => 21465776],
                    ],
                    'sort' => 11,
                ],
                [
                    'ro_code' => 'GL 078 · 103.E',
                    'ro_group' => 'sarpras',
                    'uraian' => 'Pengukuran Kualitas Layanan Infrastruktur Digital Luar Kota Transportasi Udara',
                    'pagu' => 18429000,
                    'months' => [0, 0, 0, 0, 0, 0, 0, 16000000, 2429000, 0, 0, 0],
                    'realisasi' => 18429000,
                    'sisa' => 0,
                    'pct' => 100.00,
                    'subs' => [
                        ['nama' => 'BBM Operasional', 'pagu' => 2429000, 'realisasi' => 2429000, 'sisa' => 0],
                        ['nama' => 'Belanja Perjalanan Dinas Biasa', 'pagu' => 16000000, 'realisasi' => 16000000, 'sisa' => 0],
                    ],
                    'sort' => 12,
                ],
                [
                    'ro_code' => 'GL 078 · 103.F',
                    'ro_group' => 'sarpras',
                    'uraian' => 'Pengukuran Kualitas Layanan Infrastruktur Digital Luar Kota Transportasi Laut',
                    'pagu' => 28114000,
                    'months' => [0, 0, 0, 0, 6938036, 0, 0, 0, 18200000, 2974052, 0, 0],
                    'realisasi' => 28112088,
                    'sisa' => 1912,
                    'pct' => 99.99,
                    'subs' => [
                        ['nama' => 'BBM Operasional', 'pagu' => 1897000, 'realisasi' => 1896067, 'sisa' => 933],
                        ['nama' => 'Belanja Perjalanan Dinas Biasa', 'pagu' => 26217000, 'realisasi' => 26216021, 'sisa' => 979],
                    ],
                    'sort' => 13,
                ],
            ];

            $ins = $pdo->prepare("
                INSERT INTO monitoring_budget_ro (year, ro_code, ro_group, uraian, pagu, monthly_json, realisasi, sisa, pct, sub_items_json, sort_order)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            foreach ($seed as $s) {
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
        }

        $st = $pdo->prepare("SELECT * FROM monitoring_budget_ro WHERE year = ? ORDER BY sort_order ASC, id ASC");
        $st->execute([$year]);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);

        $totalPagu = 0.0;
        $totalReal = 0.0;
        $totalSisa = 0.0;
        $monthlyTotals = array_fill(0, 12, 0.0);

        foreach ($rows as &$r) {
            $r['months'] = json_decode($r['monthly_json'] ?? '[]', true) ?: array_fill(0, 12, 0);
            $r['subs'] = json_decode($r['sub_items_json'] ?? '[]', true) ?: [];
            $totalPagu += (float)$r['pagu'];
            $totalReal += (float)$r['realisasi'];
            $totalSisa += (float)$r['sisa'];
            for ($i = 0; $i < 12; $i++) {
                $monthlyTotals[$i] += (float)($r['months'][$i] ?? 0);
            }
        }
        unset($r);

        return [
            'rows'           => $rows,
            'total_pagu'     => $totalPagu,
            'total_real'     => $totalReal,
            'total_sisa'     => $totalSisa,
            'pct'            => $totalPagu > 0 ? round(($totalReal / $totalPagu) * 100, 2) : 0.0,
            'monthly_totals' => $monthlyTotals,
        ];
    }
}
