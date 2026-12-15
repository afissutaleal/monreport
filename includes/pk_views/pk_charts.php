<!-- ApexCharts Script: Grafik-Grafik yang Diperlukan -->
<script>
window.addEventListener('load', function() {
    if (typeof ApexCharts === 'undefined') {
        console.warn('ApexCharts is not available.');
        return;
    }

    <?php if ($selectedCode === 'PK.1'): ?>
    // ----------------------------------------------------
    // CHART 1 PK.1: Tren Capaian (%) Kumulatif vs Target 80%
    // ----------------------------------------------------
    const chartCapaianEl = document.querySelector("#chart-sfr-capaian");
    if (chartCapaianEl) {
        const capaianData = <?= json_encode($chartCapaianSeries) ?>;
        const categories = <?= json_encode($chartCategories) ?>;
        const targetVal = <?= (float)$activePk['target_annual'] ?>;

        const optionsCapaian = {
            series: [{
                name: 'Capaian Kumulatif',
                data: capaianData
            }],
            chart: {
                height: 270,
                type: 'area',
                toolbar: { show: false },
                zoom: { enabled: false }
            },
            colors: ['#0070E0'],
            dataLabels: {
                enabled: true,
                formatter: function (val) {
                    if (val === null || val === undefined) return '';
                    return val + "%";
                },
                offsetY: -6,
                style: {
                    fontSize: '10px',
                    fontWeight: 700,
                    colors: ['#0A1628']
                },
                background: {
                    enabled: true,
                    foreColor: '#fff',
                    borderRadius: 4,
                    padding: 3,
                    opacity: 0.85
                }
            },
            stroke: {
                curve: 'smooth',
                width: 3
            },
            fill: {
                type: 'gradient',
                gradient: {
                    shadeIntensity: 1,
                    opacityFrom: 0.45,
                    opacityTo: 0.05,
                    stops: [0, 95, 100]
                }
            },
            markers: {
                size: 4,
                colors: ['#0070E0'],
                strokeColors: '#ffffff',
                strokeWidth: 2,
                hover: { size: 6 }
            },
            xaxis: {
                categories: categories,
                labels: {
                    style: { colors: '#64748b', fontSize: '11px', fontWeight: 600 }
                },
                axisBorder: { show: false }
            },
            yaxis: {
                min: 0,
                max: 100,
                tickAmount: 5,
                labels: {
                    formatter: function(val) { return val + "%"; },
                    style: { colors: '#64748b', fontSize: '11px' }
                }
            },
            annotations: {
                yaxis: [{
                    y: targetVal,
                    borderColor: '#ef4444',
                    borderWidth: 2,
                    strokeDashArray: 4,
                    label: {
                        borderColor: '#ef4444',
                        style: {
                            color: '#ffffff',
                            background: '#ef4444',
                            fontSize: '11px',
                            fontWeight: 700
                        },
                        text: 'Target PK: ' + targetVal + '%'
                    }
                }]
            },
            grid: {
                borderColor: '#f1f5f9',
                strokeDashArray: 3
            },
            tooltip: {
                theme: 'dark',
                y: {
                    formatter: function(val) {
                        if (val === null || val === undefined) return "Menunggu bulan berjalan (belum ada data)";
                        return val + "% (Target: " + targetVal + "%)";
                    }
                }
            }
        };

        new ApexCharts(chartCapaianEl, optionsCapaian).render();
    }

    // CHART 2 PK.1: ISR Termonitor vs Target (1.312 ISR) - 1 Tahun Penuh (Jan - Des)
    const chartIsrEl = document.querySelector("#chart-sfr-isr");
    if (chartIsrEl) {
        const isrData = <?= json_encode($pk1IsrChartData) ?>;

        const optionsIsr = {
            series: [{
                name: 'ISR Termonitor',
                data: isrData
            }],
            chart: {
                height: 250,
                type: 'bar',
                toolbar: { show: false }
            },
            colors: ['#0284c7'],
            plotOptions: {
                bar: {
                    borderRadius: 4,
                    columnWidth: '50%',
                    dataLabels: {
                        position: 'top'
                    }
                }
            },
            dataLabels: {
                enabled: true,
                formatter: function (val) {
                    if (val === null || val === undefined) return '';
                    return val.toLocaleString('id-ID');
                },
                offsetY: -18,
                style: {
                    fontSize: '10px',
                    fontWeight: 700,
                    colors: ['#0A1628']
                }
            },
            annotations: {
                yaxis: [{
                    y: 1312,
                    borderColor: '#10b981',
                    borderWidth: 2,
                    strokeDashArray: 4,
                    label: {
                        borderColor: '#10b981',
                        style: {
                            color: '#ffffff',
                            background: '#10b981',
                            fontSize: '10px',
                            fontWeight: 700
                        },
                        text: 'Target: 1.312 ISR (60%)'
                    }
                }]
            },
            xaxis: {
                labels: {
                    style: { colors: '#64748b', fontSize: '11px', fontWeight: 600 }
                }
            },
            yaxis: {
                min: 0,
                max: 2400,
                tickAmount: 4,
                labels: {
                    formatter: function(val) { return val.toLocaleString('id-ID'); },
                    style: { colors: '#64748b', fontSize: '11px' }
                }
            },
            grid: {
                borderColor: '#f1f5f9',
                strokeDashArray: 3
            },
            tooltip: {
                theme: 'dark',
                y: {
                    formatter: function(val) {
                        if (val === null || val === undefined) return "Menunggu bulan berjalan (belum ada data)";
                        return val.toLocaleString('id-ID') + " ISR (Target: 1.312 ISR)";
                    }
                }
            }
        };

        new ApexCharts(chartIsrEl, optionsIsr).render();
    }

    // CHART 3 PK.1: Tren Pengguna Teridentifikasi - 1 Tahun Penuh (Jan - Des)
    const chartUsersEl = document.querySelector("#chart-sfr-users");
    if (chartUsersEl) {
        const usersData = <?= json_encode($pk1UsersChartData) ?>;

        const optionsUsers = {
            series: [{
                name: 'Pengguna Teridentifikasi',
                data: usersData
            }],
            chart: {
                height: 250,
                type: 'area',
                toolbar: { show: false }
            },
            colors: ['#f59e0b'],
            stroke: {
                curve: 'smooth',
                width: 3
            },
            fill: {
                type: 'gradient',
                gradient: {
                    shadeIntensity: 1,
                    opacityFrom: 0.4,
                    opacityTo: 0.05,
                    stops: [0, 95, 100]
                }
            },
            markers: {
                size: 4,
                colors: ['#f59e0b'],
                strokeColors: '#ffffff',
                strokeWidth: 2
            },
            dataLabels: {
                enabled: true,
                formatter: function (val) {
                    if (val === null || val === undefined) return '';
                    return val.toLocaleString('id-ID');
                },
                offsetY: -8,
                style: {
                    fontSize: '10px',
                    fontWeight: 700,
                    colors: ['#0A1628']
                }
            },
            xaxis: {
                labels: {
                    style: { colors: '#64748b', fontSize: '11px', fontWeight: 600 }
                }
            },
            yaxis: {
                min: 0,
                max: 6000,
                tickAmount: 4,
                labels: {
                    formatter: function(val) { return val.toLocaleString('id-ID'); },
                    style: { colors: '#64748b', fontSize: '11px' }
                }
            },
            grid: {
                borderColor: '#f1f5f9',
                strokeDashArray: 3
            },
            tooltip: {
                theme: 'dark',
                y: {
                    formatter: function(val) {
                        if (val === null || val === undefined) return "Menunggu bulan berjalan (belum ada data)";
                        return val.toLocaleString('id-ID') + " Pengguna (100% Teridentifikasi)";
                    }
                }
            }
        };

        new ApexCharts(chartUsersEl, optionsUsers).render();
    }

    <?php elseif ($selectedCode === 'PK.2'): ?>
    // ----------------------------------------------------
    // CHART 1 PK.2: Tren Capaian (%) Bulanan vs Target 100%
    // ----------------------------------------------------
    const chartPk2CapaianEl = document.querySelector("#chart-pk2-capaian");
    if (chartPk2CapaianEl) {
        const pk2Months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Ags', 'Sep'];
        const pk2Data = [0.00, 0.88, 1.13, 25.14, 29.46, 59.21, 73.19, 76.04, 91.82];

        const optionsPk2Capaian = {
            series: [{
                name: 'Capaian PK Pemeriksaan Stasiun',
                data: pk2Data
            }],
            chart: {
                height: 270,
                type: 'area',
                toolbar: { show: false },
                zoom: { enabled: false }
            },
            colors: ['#0284c7'],
            dataLabels: {
                enabled: true,
                formatter: function (val) {
                    return val + "%";
                },
                offsetY: -6,
                style: {
                    fontSize: '10px',
                    fontWeight: 700,
                    colors: ['#0A1628']
                },
                background: {
                    enabled: true,
                    foreColor: '#fff',
                    borderRadius: 4,
                    padding: 3,
                    opacity: 0.9
                }
            },
            stroke: {
                curve: 'smooth',
                width: 3
            },
            fill: {
                type: 'gradient',
                gradient: {
                    shadeIntensity: 1,
                    opacityFrom: 0.45,
                    opacityTo: 0.05,
                    stops: [0, 95, 100]
                }
            },
            markers: {
                size: 4,
                colors: ['#0284c7'],
                strokeColors: '#ffffff',
                strokeWidth: 2,
                hover: { size: 6 }
            },
            xaxis: {
                categories: pk2Months,
                labels: {
                    style: { colors: '#64748b', fontSize: '11px', fontWeight: 600 }
                }
            },
            yaxis: {
                min: 0,
                max: 105,
                tickAmount: 5,
                labels: {
                    formatter: function(val) { return val + "%"; },
                    style: { colors: '#64748b', fontSize: '11px' }
                }
            },
            annotations: {
                yaxis: [{
                    y: 100,
                    borderColor: '#ef4444',
                    borderWidth: 2,
                    strokeDashArray: 4,
                    label: {
                        borderColor: '#ef4444',
                        style: {
                            color: '#ffffff',
                            background: '#ef4444',
                            fontSize: '11px',
                            fontWeight: 700
                        },
                        text: 'Target Tahunan: 100%'
                    }
                }]
            },
            grid: {
                borderColor: '#f1f5f9',
                strokeDashArray: 3
            },
            tooltip: {
                theme: 'dark',
                y: {
                    formatter: function(val) {
                        return val + "% (dari Target 2.383 Stasiun)";
                    }
                }
            }
        };

        new ApexCharts(chartPk2CapaianEl, optionsPk2Capaian).render();
    }

    // CHART 2 PK.2: Komparasi Target vs Realisasi Tiap Komponen
    const chartPk2CompEl = document.querySelector("#chart-pk2-components");
    if (chartPk2CompEl) {
        const compOptions = {
            series: [
                {
                    name: 'Target Sasaran',
                    data: [50, 18, 262, 2053]
                },
                {
                    name: 'Realisasi s.d. September',
                    data: [50, 17, 330, 1791]
                }
            ],
            chart: {
                type: 'bar',
                height: 240,
                toolbar: { show: false }
            },
            plotOptions: {
                bar: {
                    horizontal: false,
                    columnWidth: '50%',
                    borderRadius: 4
                }
            },
            colors: ['#94a3b8', '#0070E0'],
            dataLabels: {
                enabled: false
            },
            stroke: {
                show: true,
                width: 2,
                colors: ['transparent']
            },
            xaxis: {
                categories: ['Radio FM', 'TV Digital', 'Open Shelter', 'Remote Site'],
                labels: {
                    style: { colors: '#64748b', fontSize: '11px', fontWeight: 600 }
                }
            },
            yaxis: {
                labels: {
                    formatter: function(val) { return val.toLocaleString('id-ID'); },
                    style: { colors: '#64748b', fontSize: '11px' }
                }
            },
            grid: {
                borderColor: '#f1f5f9',
                strokeDashArray: 3
            },
            tooltip: {
                theme: 'dark',
                y: {
                    formatter: function (val) {
                        return val.toLocaleString('id-ID') + " Stasiun";
                    }
                }
            }
        };

        new ApexCharts(chartPk2CompEl, compOptions).render();
    }

    // CHART 3 PK.2: Akumulasi Stasiun Terperiksa per Bulan
    const chartPk2StationsEl = document.querySelector("#chart-pk2-stations");
    if (chartPk2StationsEl) {
        const stationsData = [0, 21, 27, 599, 702, 1411, 1744, 1812, 2188];
        const stationMonths = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Ags', 'Sep'];

        const stationsOptions = {
            series: [{
                name: 'Total Stasiun Terperiksa',
                data: stationsData
            }],
            chart: {
                height: 240,
                type: 'area',
                toolbar: { show: false }
            },
            colors: ['#10b981'],
            stroke: {
                curve: 'smooth',
                width: 3
            },
            fill: {
                type: 'gradient',
                gradient: {
                    shadeIntensity: 1,
                    opacityFrom: 0.45,
                    opacityTo: 0.05,
                    stops: [0, 95, 100]
                }
            },
            markers: {
                size: 4,
                colors: ['#10b981'],
                strokeColors: '#ffffff',
                strokeWidth: 2
            },
            dataLabels: {
                enabled: true,
                formatter: function (val) {
                    return val > 0 ? val.toLocaleString('id-ID') : '';
                },
                offsetY: -8,
                style: {
                    fontSize: '10px',
                    fontWeight: 700,
                    colors: ['#0A1628']
                }
            },
            xaxis: {
                categories: stationMonths,
                labels: {
                    style: { colors: '#64748b', fontSize: '11px', fontWeight: 600 }
                }
            },
            yaxis: {
                min: 0,
                max: 2500,
                tickAmount: 5,
                labels: {
                    formatter: function(val) { return val.toLocaleString('id-ID'); },
                    style: { colors: '#64748b', fontSize: '11px' }
                }
            },
            annotations: {
                yaxis: [{
                    y: 2383,
                    borderColor: '#f59e0b',
                    borderWidth: 2,
                    strokeDashArray: 4,
                    label: {
                        borderColor: '#f59e0b',
                        style: {
                            color: '#ffffff',
                            background: '#f59e0b',
                            fontSize: '10px',
                            fontWeight: 700
                        },
                        text: 'Target Total: 2.383 Stn'
                    }
                }]
            },
            grid: {
                borderColor: '#f1f5f9',
                strokeDashArray: 3
            },
            tooltip: {
                theme: 'dark',
                y: {
                    formatter: function(val) {
                        return val.toLocaleString('id-ID') + " Stasiun (Target: 2.383)";
                    }
                }
            }
        };

        new ApexCharts(chartPk2StationsEl, stationsOptions).render();
    }
    <?php elseif ($selectedCode === 'PK.3' && $selectedYear === 2026): ?>
    // ----------------------------------------------------
    // CHART PK.3: Distribusi Trouble Ticket & Penanganan Gangguan SFR 2026
    // ----------------------------------------------------
    const chartPk3El = document.querySelector("#chart-pk3-gangguan");
    if (chartPk3El) {
        const monthsPk3 = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Ags', 'Sep', 'Okt', 'Nov', 'Des'];
        const aduanMasuk = [0, 0, 0, 1, 0, 0, 0, 1, 0, 0, 0, 0];
        const aduanSelesai = [0, 0, 0, 1, 0, 0, 0, 1, 0, 0, 0, 0];

        const optionsPk3 = {
            series: [
                {
                    name: 'Pengaduan Masuk (Trouble Ticket)',
                    data: aduanMasuk
                },
                {
                    name: 'Gangguan Diselesaikan (Clean 100%)',
                    data: aduanSelesai
                }
            ],
            chart: {
                height: 270,
                type: 'bar',
                toolbar: { show: false }
            },
            plotOptions: {
                bar: {
                    horizontal: false,
                    columnWidth: '40%',
                    borderRadius: 4
                }
            },
            dataLabels: {
                enabled: true,
                formatter: function(val) {
                    return val > 0 ? val + " Kasus" : "";
                },
                offsetY: -20,
                style: {
                    fontSize: '10px',
                    colors: ["#304758"]
                }
            },
            colors: ['#ef4444', '#10b981'],
            stroke: {
                show: true,
                width: 2,
                colors: ['transparent']
            },
            xaxis: {
                categories: monthsPk3,
                labels: { style: { fontSize: '11px' } }
            },
            yaxis: {
                title: { 
                    text: 'Jumlah Kasus Gangguan',
                    style: { fontSize: '11px' }
                },
                min: 0,
                max: 2,
                tickAmount: 2
            },
            fill: { opacity: 1 },
            tooltip: {
                y: {
                    formatter: function(val, { dataPointIndex }) {
                        if (val === 0) return '0 Kasus (Spektrum Kondusif / Bebas Gangguan)';
                        return val + ' Kasus Gangguan (' + (dataPointIndex === 3 ? 'PT. Kideco Jaya Agung' : 'PT. Multi Harapan Utama') + ')';
                    }
                }
            },
            legend: {
                position: 'top',
                horizontalAlign: 'right',
                fontSize: '11px',
                markers: { radius: 12 }
            }
        };

        new ApexCharts(chartPk3El, optionsPk3).render();
    }

    // Global array data kasus untuk JS modal verifikasi
    const pk3CasesData = <?= json_encode($pk3OfficialCases) ?>;

    function showKasusDetail(caseId) {
        const c = pk3CasesData.find(item => item.id == caseId);
        if (!c) return;

        document.getElementById('modalKasusTitle').textContent = 'Lembar Verifikasi Kasus #' + c.case_no + ' • ' + c.pelapor;
        document.getElementById('modalKasusNo').textContent = 'KASUS #' + (c.id < 10 ? '0' + c.id : c.id);
        document.getElementById('modalKasusPelapor').textContent = c.pelapor;
        document.getElementById('modalKasusSuratAduan').textContent = c.complaint_number + ' (' + c.complaint_date + ')';
        document.getElementById('modalKasusFrekuensi').textContent = c.frequency;
        document.getElementById('modalKasusISR').textContent = c.isr_numbers;
        document.getElementById('modalKasusLayanan').textContent = c.affected_service;
        document.getElementById('modalKasusSPT').textContent = c.spt_number + ' (' + c.spt_date + ')';
        document.getElementById('modalKasusWaktu').textContent = c.execution_dates;
        document.getElementById('modalKasusLokasi').textContent = c.location + ' (' + c.sub_location + ')';
        document.getElementById('modalKasusAlat').textContent = c.equipment_used;
        document.getElementById('modalKasusSumber').textContent = c.source_identified;
        document.getElementById('modalKasusTindakan').textContent = c.action_taken;
        document.getElementById('modalKasusBAP').textContent = c.bap_number + ' (' + c.bap_date + ')';
        document.getElementById('modalKasusTeguran').textContent = c.teguran_number;
        document.getElementById('modalKasusKetua').textContent = c.team_leader;
        document.getElementById('modalKasusAnggota').textContent = c.team_members;
        document.getElementById('modalKasusDisposisi').textContent = c.disposition;
        document.getElementById('modalKasusSLA').textContent = c.sla_compliance;
        document.getElementById('modalKasusStatus').textContent = c.resolution_status;

        const modalEl = document.getElementById('modalDetailKasusGangguan');
        const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
        modal.show();
    }
    <?php elseif ($selectedCode === 'PK.4' && $selectedYear === 2026): ?>
    // ----------------------------------------------------
    // CHART 1 PK.4: Tren Capaian (%) Bulanan vs Target 90%
    // ----------------------------------------------------
    const chartPk4CapaianEl = document.querySelector("#chart-pk4-capaian");
    if (chartPk4CapaianEl) {
        <?php
        $pk4MonthsJson = json_encode(['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Ags', 'Sep', 'Okt', 'Nov', 'Des']);
        $pk4ChartSeries = [];
        for ($m = 1; $m <= 12; $m++) {
            if (isset($monthlyMap[$m]) && in_array($monthlyMap[$m]['status'], ['achieved', 'in_progress'])) {
                $pk4ChartSeries[] = (float)$monthlyMap[$m]['cumulative_pct'];
            } else {
                $pk4ChartSeries[] = null;
            }
        }
        $pk4SeriesJson = json_encode($pk4ChartSeries);
        ?>
        const pk4Months = <?= $pk4MonthsJson ?>;
        const pk4Data = <?= $pk4SeriesJson ?>;

        const optionsPk4Capaian = {
            series: [{
                name: 'Capaian Kumulatif PK.4 (Monitoring APT)',
                data: pk4Data
            }],
            chart: {
                height: 270,
                type: 'area',
                toolbar: { show: false },
                zoom: { enabled: false }
            },
            colors: ['#f59e0b'],
            dataLabels: {
                enabled: true,
                formatter: function (val) {
                    if (val === null || val === undefined) return '';
                    return val + "%";
                },
                offsetY: -6,
                style: {
                    fontSize: '10px',
                    fontWeight: 700,
                    colors: ['#0A1628']
                },
                background: {
                    enabled: true,
                    foreColor: '#fff',
                    borderRadius: 4,
                    padding: 3,
                    opacity: 0.9
                }
            },
            stroke: {
                curve: 'smooth',
                width: 3
            },
            fill: {
                type: 'gradient',
                gradient: {
                    shadeIntensity: 1,
                    opacityFrom: 0.45,
                    opacityTo: 0.05,
                    stops: [0, 95, 100]
                }
            },
            markers: {
                size: 4,
                colors: ['#f59e0b'],
                strokeColors: '#ffffff',
                strokeWidth: 2,
                hover: { size: 6 }
            },
            xaxis: {
                categories: pk4Months,
                labels: {
                    style: { colors: '#64748b', fontSize: '11px', fontWeight: 600 }
                }
            },
            yaxis: {
                min: 0,
                max: 105,
                tickAmount: 5,
                labels: {
                    formatter: function(val) { return val + "%"; },
                    style: { colors: '#64748b', fontSize: '11px' }
                }
            },
            annotations: {
                yaxis: [{
                    y: 100,
                    borderColor: '#10b981',
                    borderWidth: 2,
                    strokeDashArray: 4,
                    label: {
                        borderColor: '#10b981',
                        style: {
                            color: '#ffffff',
                            background: '#10b981',
                            fontSize: '11px',
                            fontWeight: 700
                        },
                        text: 'Target Tahunan: 100% (300 Perangkat)'
                    }
                }]
            },
            grid: {
                borderColor: '#f1f5f9',
                strokeDashArray: 3
            },
            tooltip: {
                theme: 'dark',
                y: {
                    formatter: function(val) {
                        if (val === null || val === undefined) return "Rencana / Belum Terealisasi";
                        return val + "% (Target Tahunan: 100% / 300 Perangkat)";
                    }
                }
            }
        };

        new ApexCharts(chartPk4CapaianEl, optionsPk4Capaian).render();
    }

    // ----------------------------------------------------
    // CHART 2 PK.4: Komparasi Realisasi vs Target 7 Jenis Perangkat yang Sudah Dimonitor
    // ----------------------------------------------------
    const chartPk4MonitoredEl = document.querySelector("#chart-pk4-monitored-devices");
    if (chartPk4MonitoredEl) {
        const pk4DeviceCategories = [
            '★ Radio Rig (Prioritas #1)',
            '★ Handy Talkie (Prioritas #2)',
            '★ Wireless AP (Prioritas #3)',
            'Microwave Link',
            'Low Power (TWS/IoT)',
            'Pemancar FM & TV',
            'Set Top Box (STB)'
        ];

        const optionsPk4Monitored = {
            series: [
                {
                    name: 'Realisasi Lapangan (Unit)',
                    data: [12, 38, 75, 738, 132, 8, 3]
                },
                {
                    name: 'Target Rencana (Unit)',
                    data: [20, 35, 40, 100, 35, 10, 15]
                }
            ],
            chart: {
                type: 'bar',
                height: 310,
                toolbar: { show: false }
            },
            plotOptions: {
                bar: {
                    horizontal: true,
                    dataLabels: {
                        position: 'top',
                    },
                    barHeight: '70%',
                    borderRadius: 4
                }
            },
            colors: ['#f59e0b', '#94a3b8'],
            dataLabels: {
                enabled: true,
                offsetX: 28,
                style: {
                    fontSize: '11px',
                    fontWeight: 700,
                    colors: ['#0f172a']
                },
                formatter: function (val) {
                    return val + " Unit";
                }
            },
            stroke: {
                show: true,
                width: 1,
                colors: ['#fff']
            },
            xaxis: {
                categories: pk4DeviceCategories,
                labels: {
                    formatter: function (val) {
                        return val;
                    },
                    style: { colors: '#64748b', fontSize: '11px' }
                }
            },
            yaxis: {
                labels: {
                    style: {
                        colors: ['#b45309', '#b45309', '#b45309', '#334155', '#334155', '#334155', '#334155'],
                        fontWeight: 600,
                        fontSize: '11px'
                    }
                }
            },
            legend: {
                position: 'top',
                horizontalAlign: 'right',
                fontSize: '11px',
                markers: { radius: 12 }
            },
            grid: {
                borderColor: '#e2e8f0',
                strokeDashArray: 3
            },
            tooltip: {
                theme: 'dark',
                y: {
                    formatter: function (val) {
                        return val + " Unit";
                    }
                }
            }
        };

        const chartPk4Monitored = new ApexCharts(chartPk4MonitoredEl, optionsPk4Monitored);
        chartPk4Monitored.render();
    }

    // ----------------------------------------------------
    // CHART 3 PK.4: Proporsi Volume Sampling 7 Perangkat (Total 1.006 Unit)
    // ----------------------------------------------------
    const chartPk4DonutEl = document.querySelector("#chart-pk4-donut-devices");
    if (chartPk4DonutEl) {
        const optionsPk4Donut = {
            series: [12, 38, 75, 738, 132, 8, 3],
            labels: [
                'Radio Rig (Prioritas #1)',
                'Handy Talkie (Prioritas #2)',
                'Wireless AP (Prioritas #3)',
                'Microwave Link',
                'Low Power (TWS/IoT)',
                'Pemancar FM & TV',
                'Set Top Box (STB)'
            ],
            chart: {
                type: 'donut',
                height: 250
            },
            colors: ['#f59e0b', '#d97706', '#b45309', '#0284c7', '#06b6d4', '#8b5cf6', '#64748b'],
            plotOptions: {
                pie: {
                    donut: {
                        size: '65%',
                        labels: {
                            show: true,
                            name: { fontSize: '11px', fontWeight: 600 },
                            value: {
                                fontSize: '15px',
                                fontWeight: 700,
                                formatter: function (val) {
                                    return val + ' Unit';
                                }
                            },
                            total: {
                                show: true,
                                label: 'Total Termonitor',
                                fontSize: '10px',
                                formatter: function (w) {
                                    return '1.006 Unit';
                                }
                            }
                        }
                    }
                }
            },
            dataLabels: {
                enabled: false
            },
            legend: {
                position: 'bottom',
                fontSize: '10px',
                markers: { radius: 10 }
            },
            tooltip: {
                theme: 'dark',
                y: {
                    formatter: function (val) {
                        const total = 1006;
                        const pct = ((val / total) * 100).toFixed(1);
                        return val + " Unit (" + pct + "%)";
                    }
                }
            }
        };

        const chartPk4Donut = new ApexCharts(chartPk4DonutEl, optionsPk4Donut);
        chartPk4Donut.render();
    }

    // Trigger resize saat tab chart dibuka agar ApexCharts me-render ukuran secara presisi
    const tabPk4ChartBtn = document.getElementById('tab-pk4-chart-btn');
    if (tabPk4ChartBtn) {
        tabPk4ChartBtn.addEventListener('shown.bs.tab', function () {
            window.dispatchEvent(new Event('resize'));
        });
    }
    <?php elseif ($selectedCode === 'PK.6' && $selectedYear === 2026): ?>
    // ----------------------------------------------------
    // CHART PK.6: Tren Capaian SLA SMFR (Jan-Mei 2026) vs Target 86%
    // ----------------------------------------------------
    const chartPk6SlaEl = document.querySelector("#chart-pk6-sla");
    if (chartPk6SlaEl) {
        const pk6Months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Ags', 'Sep', 'Okt', 'Nov', 'Des'];
        const pk6DataGabungan = [94.38, 92.50, 92.50, 92.50, 89.38, null, null, null, null, null, null, null];
        const pk6DataTetapTransp = [88.75, 95.00, 95.00, 95.00, 88.75, null, null, null, null, null, null, null];
        const pk6DataBergerak = [100.00, 90.00, 90.00, 90.00, 90.00, null, null, null, null, null, null, null];

        const optionsPk6Sla = {
            series: [
                {
                    name: 'SLA Gabungan UPT (Capaian PK)',
                    type: 'area',
                    data: pk6DataGabungan
                },
                {
                    name: 'Rata-rata Tetap & Transportable',
                    type: 'line',
                    data: pk6DataTetapTransp
                },
                {
                    name: 'Stasiun Bergerak (Mobil Mon DF)',
                    type: 'line',
                    data: pk6DataBergerak
                }
            ],
            chart: {
                height: 270,
                type: 'line',
                toolbar: { show: false },
                zoom: { enabled: false }
            },
            colors: ['#10b981', '#0070E0', '#f59e0b'],
            stroke: {
                curve: 'smooth',
                width: [3, 2, 2],
                dashArray: [0, 0, 3]
            },
            fill: {
                type: ['gradient', 'solid', 'solid'],
                gradient: {
                    shadeIntensity: 1,
                    opacityFrom: 0.35,
                    opacityTo: 0.05,
                    stops: [0, 95, 100]
                }
            },
            dataLabels: {
                enabled: true,
                enabledOnSeries: [0],
                formatter: function (val) {
                    if (val === null || val === undefined) return '';
                    return val + "%";
                },
                offsetY: -6,
                style: {
                    fontSize: '11px',
                    fontWeight: 700,
                    colors: ['#0A1628']
                },
                background: {
                    enabled: true,
                    foreColor: '#fff',
                    borderRadius: 4,
                    padding: 3,
                    opacity: 0.9
                }
            },
            markers: {
                size: [5, 4, 4],
                strokeColors: '#ffffff',
                strokeWidth: 2,
                hover: { size: 7 }
            },
            xaxis: {
                categories: pk6Months,
                labels: {
                    style: { colors: '#64748b', fontSize: '11px', fontWeight: 600 }
                }
            },
            yaxis: {
                min: 70,
                max: 105,
                tickAmount: 7,
                labels: {
                    formatter: function(val) { return val + "%"; },
                    style: { colors: '#64748b', fontSize: '11px' }
                }
            },
            annotations: {
                yaxis: [{
                    y: 86,
                    borderColor: '#ef4444',
                    borderWidth: 2,
                    strokeDashArray: 4,
                    label: {
                        borderColor: '#ef4444',
                        style: {
                            color: '#ffffff',
                            background: '#ef4444',
                            fontSize: '10px',
                            fontWeight: 700
                        },
                        text: 'Target PK: 86% SLA'
                    }
                }]
            },
            grid: {
                borderColor: '#f1f5f9',
                strokeDashArray: 3
            },
            legend: {
                position: 'top',
                horizontalAlign: 'right',
                fontSize: '11px',
                markers: { radius: 12 }
            },
            tooltip: {
                theme: 'dark',
                y: {
                    formatter: function(val) {
                        if (val === null || val === undefined) return "Rencana";
                        return val + "% SLA";
                    }
                }
            }
        };

        new ApexCharts(chartPk6SlaEl, optionsPk6Sla).render();
    }
    <?php elseif ($selectedCode === 'PK.7' && $selectedYear === 2026): ?>
    // ----------------------------------------------------
    // CHART PK.7: Distribusi Sanksi Denda per Entitas & Objek (2026)
    // ----------------------------------------------------
    const chartPk7El = document.querySelector("#chart-pk7-denda");
    if (chartPk7El) {
        const pk7Labels = [
            'PLN (Persero)',
            'PT Lintasmaya Multi Media',
            'PT Perdana Teknologi Persada',
            'PT Hamparan Anugrah Abadi'
        ];
        const pk7Amounts = [135935800, 20097000, 30030000, 15195600];
        const pk7Objects = [17, 1, 2, 4];

        const optionsPk7 = {
            series: [
                {
                    name: 'Nilai Denda Pokok (Rp)',
                    type: 'column',
                    data: pk7Amounts
                },
                {
                    name: 'Jumlah Objek Pelanggaran',
                    type: 'line',
                    data: pk7Objects
                }
            ],
            chart: {
                height: 275,
                type: 'line',
                toolbar: { show: false }
            },
            stroke: {
                width: [0, 3],
                curve: 'smooth'
            },
            plotOptions: {
                bar: {
                    columnWidth: '40%',
                    borderRadius: 4,
                    dataLabels: {
                        position: 'top'
                    }
                }
            },
            dataLabels: {
                enabled: true,
                enabledOnSeries: [0],
                formatter: function (val) {
                    return 'Rp ' + (val / 1000000).toFixed(1) + ' Jt';
                },
                offsetY: -15,
                style: {
                    fontSize: '10px',
                    fontWeight: 700,
                    colors: ['#0A1628']
                }
            },
            colors: ['#ef4444', '#f59e0b'],
            xaxis: {
                categories: pk7Labels,
                labels: {
                    style: {
                        fontSize: '11px',
                        fontWeight: 600,
                        colors: '#334155'
                    }
                }
            },
            yaxis: [
                {
                    title: {
                        text: 'Nilai Denda (Rupiah)',
                        style: { fontSize: '11px', fontWeight: 600, color: '#ef4444' }
                    },
                    labels: {
                        formatter: function (val) {
                            return 'Rp ' + (val / 1000000).toFixed(0) + ' Jt';
                        },
                        style: { fontSize: '10px', colors: '#64748b' }
                    }
                },
                {
                    opposite: true,
                    title: {
                        text: 'Jumlah Objek / Stasiun',
                        style: { fontSize: '11px', fontWeight: 600, color: '#f59e0b' }
                    },
                    min: 0,
                    max: 20,
                    tickAmount: 4,
                    labels: {
                        formatter: function (val) {
                            return val + ' Objek';
                        },
                        style: { fontSize: '10px', colors: '#64748b' }
                    }
                }
            ],
            grid: {
                borderColor: '#f1f5f9',
                strokeDashArray: 3
            },
            legend: {
                position: 'top',
                horizontalAlign: 'right',
                fontSize: '11px',
                markers: { radius: 12 }
            },
            tooltip: {
                theme: 'dark',
                shared: true,
                intersect: false,
                y: {
                    formatter: function (val, { seriesIndex }) {
                        if (seriesIndex === 0) {
                            return 'Rp ' + new Intl.NumberFormat('id-ID').format(val);
                        }
                        return val + ' Objek Stasiun';
                    }
                }
            }
        };

        new ApexCharts(chartPk7El, optionsPk7).render();
    }
    <?php elseif ($selectedCode === 'PK.8' && $selectedYear === 2026): ?>
    // ----------------------------------------------------
    // CHART PK.8: Komparasi Throughput Download & Upload 3 Operator (2026)
    // ----------------------------------------------------
    const chartPk8El = document.querySelector("#chart-pk8-throughput");
    if (chartPk8El) {
        const pk8Categories = [
            'PPU & IKN (Mei 2026)',
            'Kubar (Juli 2026)',
            'Samarinda (Ags 2026)',
            'Berau (Ags 2026)',
            'Samarinda (Sep 2026)',
            'Paser (Okt 2026)'
        ];

        const optionsPk8Throughput = {
            series: [
                {
                    name: 'XL Axiata (Download)',
                    data: [98.29, 60.51, 137.48, 91.08, 126.05, 126.58]
                },
                {
                    name: 'Telkomsel (Download)',
                    data: [92.59, 56.47, 104.52, 89.66, 89.69, 83.57]
                },
                {
                    name: 'Indosat Ooredoo (Download)',
                    data: [52.12, 79.84, 87.31, 49.96, 67.80, 61.41]
                },
                {
                    name: 'XL Axiata (Upload)',
                    data: [35.01, 22.31, 77.55, 46.13, 85.48, 55.37]
                },
                {
                    name: 'Telkomsel (Upload)',
                    data: [34.27, 24.65, 28.77, 31.10, 25.66, 23.95]
                },
                {
                    name: 'Indosat Ooredoo (Upload)',
                    data: [7.81, 34.56, 30.92, 15.39, 30.97, 19.03]
                }
            ],
            chart: {
                type: 'bar',
                height: 310,
                toolbar: { show: false }
            },
            plotOptions: {
                bar: {
                    horizontal: false,
                    columnWidth: '55%',
                    borderRadius: 3,
                    dataLabels: {
                        position: 'top'
                    }
                }
            },
            dataLabels: {
                enabled: true,
                formatter: function (val) {
                    return val.toFixed(1);
                },
                offsetY: -16,
                style: {
                    fontSize: '9px',
                    fontWeight: 700,
                    colors: ['#0A1628']
                }
            },
            colors: ['#0284c7', '#ef4444', '#f59e0b', '#38bdf8', '#f87171', '#fbbf24'],
            stroke: {
                show: true,
                width: 1,
                colors: ['#fff']
            },
            xaxis: {
                categories: pk8Categories,
                labels: {
                    style: {
                        fontSize: '11px',
                        fontWeight: 600,
                        colors: '#334155'
                    }
                }
            },
            yaxis: {
                title: {
                    text: 'Kecepatan Rata-rata (Mbps)',
                    style: { fontSize: '11px', fontWeight: 600, color: '#64748b' }
                },
                max: 160,
                labels: {
                    formatter: function (val) {
                        return val + ' Mbps';
                    },
                    style: { fontSize: '10px', colors: '#64748b' }
                }
            },
            grid: {
                borderColor: '#f1f5f9',
                strokeDashArray: 3
            },
            legend: {
                position: 'top',
                horizontalAlign: 'center',
                fontSize: '11px',
                markers: { radius: 12 }
            },
            tooltip: {
                theme: 'dark',
                y: {
                    formatter: function (val) {
                        return val + " Mbps";
                    }
                }
            }
        };

        new ApexCharts(chartPk8El, optionsPk8Throughput).render();
    }
    <?php endif; ?>
});
</script>
