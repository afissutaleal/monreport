<?php
// includes/reporting_apps.php
// Daftar Aplikasi Pelaporan Resmi Ditjen SDPPI / Balmon Samarinda

if (!function_exists('getOfficialReportingApps')) {
    function getOfficialReportingApps() {
        return [
            'rol' => [
                'id' => 'rol',
                'name' => 'PELAPORAN NEW ROL',
                'badge' => 'New ROL (Monitoring SFR & TV Digital)',
                'desc' => 'Monitoring Spektrum Frekuensi Radio (Obsmon) dan Pengukuran TV Digital',
                'url' => 'https://rol.postel.go.id/',
                'icon' => 'radar',
                'color' => '#1D4ED8',
                'categories' => [1, 4, 7, 9],
                'pk_codes' => ['PK.1', 'PK.6'],
            ],
            'apstard' => [
                'id' => 'apstard',
                'name' => 'PELAPORAN APSTARD',
                'badge' => 'APSTARD (apstard.postel.go.id)',
                'desc' => 'Pengukuran Stasiun Radio Siaran FM dan Inspeksi Microwavelink',
                'url' => 'https://apstard.postel.go.id/',
                'icon' => 'cell_tower',
                'color' => '#059669',
                'categories' => [2, 3],
                'pk_codes' => ['PK.2'],
            ],
            'smart' => [
                'id' => 'smart',
                'name' => 'PELAPORAN SMART',
                'badge' => 'SMART (Pendataan Perangkat)',
                'desc' => 'Pendataan Alat & Perangkat Telekomunikasi',
                'url' => 'https://smart.postel.go.id/auth/login',
                'icon' => 'devices',
                'color' => '#0891B2',
                'categories' => [6, 8],
                'pk_codes' => ['PK.4', 'PK.5'],
            ],
            'gangguan' => [
                'id' => 'gangguan',
                'name' => 'PELAPORAN GANGGUAN SFR',
                'badge' => 'Lapor Gangguan SFR',
                'desc' => 'Trouble Ticket & Penanganan Gangguan Frekuensi Radio',
                'url' => 'https://laporgangguansfr.postel.go.id/index.php?class=LoginForm',
                'icon' => 'warning_amber',
                'color' => '#DC2626',
                'categories' => [10],
                'pk_codes' => ['PK.3'],
            ],
            'mosfet' => [
                'id' => 'mosfet',
                'name' => 'HF : MOSFET',
                'badge' => 'MOSFET (Monitoring HF)',
                'desc' => 'Monitoring Frekuensi Radio HF (High Frequency)',
                'url' => 'https://mosfet.postel.go.id/account/login',
                'icon' => 'radio',
                'color' => '#D97706',
                'categories' => [5],
                'pk_codes' => [],
            ],
            'smartmon' => [
                'id' => 'smartmon',
                'name' => 'SMART MONITOR (KUALITAS LAYANAN)',
                'badge' => 'Smart Monitor (QoS / PMT)',
                'desc' => 'Pusat Monitoring Telekomunikasi (PMT) - Kualitas Layanan Seluler',
                'url' => 'https://smartmon-pmt.komdigi.go.id/smartmonitor/index.html#/dashboard',
                'icon' => 'speed',
                'color' => '#4F46E5',
                'categories' => [11],
                'pk_codes' => ['PK.8'],
            ],
            'denda' => [
                'id' => 'denda',
                'name' => 'APLIKASI DENDA ADMINISTRATIF',
                'badge' => 'Denda Administratif',
                'desc' => 'Pengelolaan Surat Penagihan Sanksi Denda Pelanggaran Frekuensi',
                'url' => 'https://denda.postel.go.id/',
                'icon' => 'gavel',
                'color' => '#991B1B',
                'categories' => [],
                'pk_codes' => ['PK.7'],
            ],
        ];
    }
}

if (!function_exists('getAppForPk')) {
    function getAppForPk($pkCode, $appReference = '') {
        $apps = getOfficialReportingApps();
        $code = strtoupper(trim((string)$pkCode));
        if ($code === 'PK.2') {
            return $apps['apstard'];
        }
        foreach ($apps as $app) {
            if (in_array($code, $app['pk_codes'])) {
                return $app;
            }
        }
        $ref = strtolower((string)$appReference);
        if (str_contains($ref, 'apstard')) return $apps['apstard'];
        if (str_contains($ref, 'rol') || str_contains($ref, 'report online')) return $apps['rol'];
        if (str_contains($ref, 'smart')) return $apps['smart'];
        if (str_contains($ref, 'gangguan') || str_contains($ref, 'trouble') || str_contains($ref, 'laporgangguan')) return $apps['gangguan'];
        if (str_contains($ref, 'mosfet') || str_contains($ref, 'hf')) return $apps['mosfet'];
        if (str_contains($ref, 'pmt') || str_contains($ref, 'qos') || str_contains($ref, 'smartmon')) return $apps['smartmon'];
        if (str_contains($ref, 'denda')) return $apps['denda'];
        return null;
    }
}

if (!function_exists('getAppForCategory')) {
    function getAppForCategory($categoryId) {
        $apps = getOfficialReportingApps();
        $cid = (int)$categoryId;
        foreach ($apps as $key => $app) {
            if (in_array($cid, $app['categories'])) {
                $categoryApp = $app;
                if ($key === 'apstard') {
                    if ($cid === 3) {
                        $categoryApp['badge'] = 'APSTARD (Radio FM)';
                    } elseif ($cid === 2) {
                        $categoryApp['badge'] = 'APSTARD (Microwavelink)';
                    }
                } elseif ($key === 'rol') {
                    if ($cid === 1) {
                        $categoryApp['badge'] = 'New ROL (Monitoring SFR)';
                    } elseif ($cid === 4) {
                        $categoryApp['badge'] = 'New ROL (TV Digital)';
                    }
                }
                return $categoryApp;
            }
        }
        return null;
    }
}

