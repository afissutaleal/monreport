<?php
// includes/modules/monitoring_year_helper.php
// Shared Multi-Year Selector & Query Filter Helper untuk 11 Kegiatan Monitoring Lapangan

if (!function_exists('monGetSelectedYear')) {
    function monGetSelectedYear(): int {
        if (function_exists('getActiveAppYear')) {
            return (int)getActiveAppYear();
        }
        return isset($_GET['year']) && is_numeric($_GET['year']) ? (int)$_GET['year'] : 2026;
    }
}

if (!function_exists('monGetAvailableYears')) {
    function monGetAvailableYears(): array {
        if (function_exists('getAvailableAppYears')) {
            $years = getAvailableAppYears();
            if (!empty($years)) {
                return $years;
            }
        }
        return [
            ['year' => 2027, 'title' => 'Tahun Anggaran 2027', 'status' => 'planning'],
            ['year' => 2026, 'title' => 'Tahun Anggaran 2026', 'status' => 'active'],
        ];
    }
}

if (!function_exists('monAppendYearParam')) {
    function monAppendYearParam(string $url, int $year): string {
        if (strpos($url, 'year=') !== false) {
            return preg_replace('/([?&])year=\d+/', '$1year=' . $year, $url);
        }
        $sep = (strpos($url, '?') !== false) ? '&' : '?';
        return $url . $sep . 'year=' . $year;
    }
}

if (!function_exists('monCurrentUrlWithYear')) {
    function monCurrentUrlWithYear(int $year): string {
        $path = basename($_SERVER['PHP_SELF'] ?? 'kegiatan_monitoring.php');
        $params = $_GET;
        unset($params['pick_year']);
        $params['year'] = $year;
        return $path . '?' . http_build_query($params);
    }
}

if (!function_exists('monRenderYearToolbar')) {
    /**
     * Renders PK-style inline Year Selector ("Pilih Tahun" + TA chips) for monitoring pages.
     */
    function monRenderYearToolbar(int $selectedYear, array $availableYears, string $pickYearUrl = 'kegiatan_monitoring.php?pick_year=1'): string {
        $chips = '';
        foreach ($availableYears as $ay) {
            $y = (int)($ay['year'] ?? 0);
            if ($y <= 0) continue;
            $href = htmlspecialchars(monCurrentUrlWithYear($y));
            $activeCls = ($y === $selectedYear) ? ' active' : '';
            $chips .= '<a href="' . $href . '" class="mr-year-chip' . $activeCls . '">TA ' . $y . '</a>';
        }

        return '<div class="d-inline-flex flex-wrap align-items-center gap-2">'
            . '<div class="mr-year-group" title="Pilih Tahun Kegiatan Monitoring">' . $chips . '</div>'
            . '</div>';
    }
}
