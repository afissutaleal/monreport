<?php
// includes/penertiban_helper.php
// Helper resmi dokumen Operasi Penertiban SFR & Penertiban APT Balai Monitor Kelas I Samarinda Ditjen Komdigi
// Mendukung: Undangan Klarifikasi, Surat Teguran (ttd Kabalmon), BA Penghentian, BA Penyegelan, BA Kesanggupan UU, dan BA Serah Terima

require_once __DIR__ . '/signature_helper.php';
require_once __DIR__ . '/nota_dinas_helper.php';

if (!function_exists('bilanganIndo')) {
    function bilanganIndo($angka) {
        $angka = abs((int)$angka);
        $baca = ["", "Satu", "Dua", "Tiga", "Empat", "Lima", "Enam", "Tujuh", "Delapan", "Sembilan", "Sepuluh", "Sebelas"];
        if ($angka < 12) {
            return $baca[$angka];
        } elseif ($angka < 20) {
            return bilanganIndo($angka - 10) . " Belas";
        } elseif ($angka < 100) {
            return bilanganIndo(floor($angka / 10)) . " Puluh " . bilanganIndo($angka % 10);
        } elseif ($angka < 200) {
            return "Seratus " . bilanganIndo($angka - 100);
        } elseif ($angka < 1000) {
            return bilanganIndo(floor($angka / 100)) . " Ratus " . bilanganIndo($angka % 100);
        } elseif ($angka < 2000) {
            return "Seribu " . bilanganIndo($angka - 1000);
        } elseif ($angka < 1000000) {
            return bilanganIndo(floor($angka / 1000)) . " Ribu " . bilanganIndo($angka % 1000);
        }
        return (string)$angka;
    }
}

if (!function_exists('getHariIndonesia')) {
    function getHariIndonesia($dateStr) {
        $days = [
            'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'
        ];
        $dayEng = date('l', strtotime($dateStr));
        return $days[$dayEng] ?? 'Senin';
    }
}

if (!function_exists('getPenertibanData')) {
    /**
     * Parse & sanitize all penertiban data from a monitoring_reports row
     */
    function getPenertibanData($report, $override = []) {
        $tech = json_decode($report['technical_data'] ?? '{}', true) ?: [];
        $penData = $tech['penertiban_data'] ?? [];
        if (!empty($override)) {
            $penData = array_merge($penData, $override);
        }

        $catId = (int)($report['category_id'] ?? 7);
        $isApt = ($catId === 8);

        $defaultKasus = $isApt ? 'apt_tidak_bersertifikat' : (!empty($tech['violation_type']) && stripos($tech['violation_type'], 'partek') !== false ? 'tidak_sesuai_partek' : 'tanpa_isr');
        $kasus = $penData['jenis_kasus'] ?? $defaultKasus;

        $targetName = $report['target_name'] ?? 'Penyelenggara / Pihak Terperiksa';
        $location = $report['location'] ?? 'Kota Samarinda';
        $dateMon = $report['date_monitored'] ?? date('Y-m-d');
        $repId = (int)($report['id'] ?? 1);
        $romawiBulan = ['I','II','III','IV','V','VI','VII','VIII','IX','X','XI','XII'];
        $mIdx = (int)date('m', strtotime($dateMon)) - 1;
        $bulanRomawi = $romawiBulan[$mIdx] ?? 'X';
        $tahun = date('Y', strtotime($dateMon));

        // Default numbers
        $defaultNoUndangan = sprintf("T-%03d/BALMON.64/SP.03.03/%s/%s", ($repId % 800) + 100, $bulanRomawi, $tahun);
        $defaultNoTeguran  = sprintf("T-%03d/BALMON.64/SP.03.03/%s/%s", ($repId % 800) + 101, $bulanRomawi, $tahun);
        $defaultNoBaHenti  = sprintf("BA.HNT-%03d/BALMON.64/SP.03.03/%s/%s", ($repId % 800) + 102, $bulanRomawi, $tahun);
        $defaultNoBaSegel  = sprintf("BA.SGL-%03d/BALMON.64/SP.03.03/%s/%s", ($repId % 800) + 103, $bulanRomawi, $tahun);
        $defaultNoBaSanggup= sprintf("BA.KLP-%03d/BALMON.64/SP.03.03/%s/%s", ($repId % 800) + 104, $bulanRomawi, $tahun);
        $defaultNoBaSerah  = sprintf("BA.ST-%03d/BALMON.64/SP.03.03/%s/%s", ($repId % 800) + 105, $bulanRomawi, $tahun);
        $defaultNoBaPeriksaApt = sprintf("T-%03d/BALMON.64/SP.03.03/%02d/%s", ($repId % 800) + 170, (int)date('m', strtotime($dateMon)), $tahun);

        // Petugas Pihak 1 (PPNS / Petugas UPT Balmon Samarinda)
        $defaultP1Nama = $isApt ? 'Muhammad Hariadi, ST' : 'Andreo Yustiantoro Anjaya, ST';
        $defaultP1Pangkat = $isApt ? 'Penata Tk. I (III/d) / Pengendali Frekuensi Radio Ahli Muda' : 'Pembina (IV/a) / Pengendali Frekuensi Radio Ahli Madya';
        $defaultP1Jabatan = $isApt ? 'Pengendali Frekuensi Radio Ahli Muda' : 'PPNS Ditjen Infrastruktur Digital / Katim Montib SFR dan APT';

        $pihak1 = [
            'nama'          => $penData['pihak1_nama'] ?? $defaultP1Nama,
            'nip'           => $penData['pihak1_nip'] ?? ($isApt ? '19810815 200502 1 002' : '19770506 200803 1 001'),
            'pangkat'       => $penData['pihak1_pangkat'] ?? $defaultP1Pangkat,
            'jabatan'       => $penData['pihak1_jabatan'] ?? $defaultP1Jabatan,
            'jenis_kelamin' => $penData['pihak1_jk'] ?? 'Laki – Laki',
            'agama'         => $penData['pihak1_agama'] ?? 'Islam',
            'alamat'        => $penData['pihak1_alamat'] ?? 'Perum Puri Mas Asri Blok G2 No. 11 RT. 37 Kel. Sambutan, Kec. Sambutan, Kota Samarinda'
        ];

        // Pihak 2 (Pihak Terperiksa / Pelanggar)
        $pihak2 = [
            'nama'          => $penData['pihak2_nama'] ?? ($tech['violator_identity'] ?? ($isApt ? 'Idris Affandi' : 'Sdr. Penanggung Jawab Stasiun')),
            'nik'           => $penData['pihak2_nik'] ?? '6472010101850002',
            'jenis_kelamin' => $penData['pihak2_jk'] ?? 'Laki – Laki',
            'agama'         => $penData['pihak2_agama'] ?? 'Islam',
            'pekerjaan'     => $penData['pihak2_pekerjaan'] ?? 'Karyawan Swasta / Penanggung Jawab Teknis',
            'jabatan'       => $penData['pihak2_jabatan'] ?? ($isApt ? 'Group Leader' : 'Pimpinan / Penanggung Jawab'),
            'alamat'        => $penData['pihak2_alamat'] ?? ($location . ', Kalimantan Timur'),
            'perusahaan'    => $penData['perusahaan'] ?? $targetName,
            'alamat_perusahaan' => $penData['alamat_perusahaan'] ?? ($location . ', Kalimantan Timur')
        ];

        // Kabalmon
        $kabalmon = [
            'nama'    => 'Edi Mulyono, S.Kom, M.M',
            'nip'     => '19711129 199103 1 000',
            'jabatan' => 'Kepala Balai Monitor Spektrum Frekuensi Radio dan Infrastruktur Digital Kelas I Samarinda'
        ];

        // Saksi-saksi
        $saksi1 = [
            'nama' => $penData['saksi1_nama'] ?? 'Sri Sukisno, ST',
            'nip'  => $penData['saksi1_nip'] ?? '19831107 200502 1 001',
            'jabatan' => $penData['saksi1_jabatan'] ?? 'PFR Ahli Muda'
        ];
        $saksi2 = [
            'nama' => $penData['saksi2_nama'] ?? ($isApt ? 'Tantowi Pahala H.S, ST' : 'Rifani Tria Agustin, A.md.T'),
            'nip'  => $penData['saksi2_nip'] ?? ($isApt ? '19890412 201402 1 002' : '19970821 202203 2 004'),
            'jabatan' => $penData['saksi2_jabatan'] ?? ($isApt ? 'PFR Ahli Pertama' : 'PFR Terampil')
        ];
        $saksi3 = [
            'nama' => $penData['saksi3_nama'] ?? 'Muhammad Sulhan, A.Md',
            'nip'  => $penData['saksi3_nip'] ?? '19950715 201902 1 003',
            'jabatan' => $penData['saksi3_jabatan'] ?? 'PFR Terampil'
        ];

        // Perangkat Bukti (BA Penghentian / Segel / Serah Terima)
        $perangkatList = $penData['perangkat_list'] ?? [];
        if (empty($perangkatList)) {
            if ($isApt) {
                $perangkatList = [
                    [
                        'jenis'        => $tech['device_confiscated'] ?? 'Cellular Booster / Penguat Sinyal HP Liar',
                        'merk_type'    => $tech['brand'] ?? 'Lintratek Dual Band 900/1800 MHz',
                        'frekuensi'    => $report['frequency'] ?: '900 / 1800 MHz',
                        'serial_number'=> 'SN-LTE-9082731',
                        'lokasi_segel' => 'Lokasi Stasiun / Toko Perangkat'
                    ]
                ];
            } else {
                $perangkatList = [
                    [
                        'jenis'        => 'Exciter Transmitter Pemancar',
                        'merk_type'    => 'RVR / Falcon 150W',
                        'frekuensi'    => $report['frequency'] ?: '102.500 MHz',
                        'serial_number'=> 'SN-TX-2024098',
                        'lokasi_segel' => 'Lokasi Stasiun Pemancar'
                    ]
                ];
            }
        }

        // Perangkat untuk Tabel Lampiran BA Pemeriksaan APT (Format BA APT (Contoh).docx)
        $aptDevices = $penData['apt_devices'] ?? [];
        if (empty($aptDevices)) {
            $aptDevices = [
                [
                    'pemilik'          => $penData['perusahaan'] ?? $targetName,
                    'nama_perangkat'   => 'Portable Radio',
                    'merk'             => 'Motorola',
                    'tipe'             => 'CP1660',
                    'negara_pembuat'   => 'China',
                    'sertifikat'       => 'Ada',
                    'nomor_sertifikat' => '52271/SDPPI/2017',
                    'qr_code'          => 'Ada',
                    'label'            => 'Ada',
                    'distributor'      => 'HARRISMA INFORMATIKA JAYA, PT.'
                ],
                [
                    'pemilik'          => $penData['perusahaan'] ?? $targetName,
                    'nama_perangkat'   => 'Portable Radio',
                    'merk'             => 'Motorola',
                    'tipe'             => 'XiR C2660',
                    'negara_pembuat'   => 'Malaysia',
                    'sertifikat'       => 'Ada',
                    'nomor_sertifikat' => '95751/SDPPI/2023',
                    'qr_code'          => 'Ada',
                    'label'            => 'Ada',
                    'distributor'      => 'PT MOTOROLA SOLUTIONS INDONESIA'
                ]
            ];
            if ($kasus === 'apt_tidak_bersertifikat' || $kasus === 'apt_tidak_standar') {
                $aptDevices[] = [
                    'pemilik'          => $penData['perusahaan'] ?? $targetName,
                    'nama_perangkat'   => 'Cellular Repeater / Booster GSM Liar',
                    'merk'             => 'Lintratek',
                    'tipe'             => 'KW20L-GSM/DCS',
                    'negara_pembuat'   => 'China',
                    'sertifikat'       => 'Tidak',
                    'nomor_sertifikat' => '-',
                    'qr_code'          => 'Tidak',
                    'label'            => 'Tidak',
                    'distributor'      => '-'
                ];
            }
        }

        // Stasiun & Frekuensi untuk Tabel Lampiran Surat Teguran SFR (analog Format BA APT untuk SFR)
        $sfrItems = $penData['sfr_items'] ?? [];
        if (empty($sfrItems)) {
            $freqVal = $report['frequency'] ?: '102.500 MHz';
            $latVal = !empty($report['latitude']) ? (float)$report['latitude'] : -0.502106;
            $lngVal = !empty($report['longitude']) ? (float)$report['longitude'] : 117.153709;
            $koordinatStr = number_format(abs($latVal), 6) . '° ' . ($latVal < 0 ? 'LS' : 'LU') . ', ' . number_format($lngVal, 6) . '° BT';
            $stasiunName = $penData['perusahaan'] ?? ($report['target_name'] ?? 'Stasiun Pemancar');
            
            if ($kasus === 'tidak_sesuai_partek') {
                $sfrItems[] = [
                    'nama_stasiun' => $stasiunName,
                    'lokasi'       => $location,
                    'koordinat'    => $koordinatStr,
                    'frekuensi'    => $freqVal,
                    'bandwidth'    => $tech['bandwidth'] ?? '150 kHz',
                    'daya_pancar'  => $tech['power'] ?? '150 Watt',
                    'nomor_isr'    => $tech['isr_number'] ?? '01234567/ISR/2024',
                    'status_isr'   => 'Berizin (ISR Aktif)',
                    'temuan'       => $penData['detail_partek'] ?? 'Koordinat lokasi pemancar bergeser dari titik ISR dan daya pancar melebihi batas ketentuan'
                ];
            } else {
                $sfrItems[] = [
                    'nama_stasiun' => $stasiunName,
                    'lokasi'       => $location,
                    'koordinat'    => $koordinatStr,
                    'frekuensi'    => $freqVal,
                    'bandwidth'    => $tech['bandwidth'] ?? '200 kHz',
                    'daya_pancar'  => $tech['power'] ?? '100 Watt',
                    'nomor_isr'    => '-',
                    'status_isr'   => 'Tidak Memiliki ISR',
                    'temuan'       => 'Memancarkan spektrum frekuensi radio tanpa dilengkapi Izin Stasiun Radio (ISR)'
                ];
            }
        }

        // Hitung Ringkasan Bersertifikat vs Tidak Bersertifikat
        $countBersertifikat = 0;
        $countTidakBersertifikat = 0;
        foreach ($aptDevices as $dev) {
            $sert = strtolower(trim($dev['sertifikat'] ?? ''));
            if ($sert === 'ada' || $sert === 'ya' || $sert === 'bersertifikat') {
                $countBersertifikat++;
            } else {
                $countTidakBersertifikat++;
            }
        }
        $totalAptDevices = count($aptDevices);

        // Tanggal & Hari Terbilang
        $tsMon = strtotime($dateMon);
        $hariIndo = getHariIndonesia($dateMon);
        $tglIndoBilang = bilanganIndo((int)date('d', $tsMon));
        $blnIndo = [1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'][(int)date('m', $tsMon)] ?? 'Oktober';
        $thnIndoBilang = bilanganIndo((int)date('Y', $tsMon));

        // Tanggal Pelaksanaan Klarifikasi
        $tglKlarifikasi = $penData['tgl_klarifikasi'] ?? date('Y-m-d', strtotime('+3 days', $tsMon));
        $hariKlarifikasi = getHariIndonesia($tglKlarifikasi);
        $tglKlarifikasiDisplay = $hariKlarifikasi . ', ' . formatIndonesianDate($tglKlarifikasi);

        return [
            'category_id'          => $catId,
            'is_apt'               => $isApt,
            'jenis_kasus'          => $kasus, // 'tanpa_isr', 'tidak_sesuai_partek', 'apt_tidak_bersertifikat'
            'spt_number'           => $penData['spt_number'] ?? ($tech['warrant_number'] ?? ('93/BALMON.64/KP.01.06/' . date('m', $tsMon) . '/' . $tahun)),
            'spt_date'             => $penData['spt_date'] ?? $dateMon,
            'location'             => $location,
            'date_monitored'       => $dateMon,
            'date_monitored_display'=> formatIndonesianDate($dateMon),
            'hari_indo'            => $hariIndo,
            'tgl_indo_bilang'      => $tglIndoBilang,
            'bln_indo'             => $blnIndo,
            'thn_indo_bilang'      => $thnIndoBilang,
            'frekuensi'            => $report['frequency'] ?: '102.500 MHz',
            'detail_partek'        => $penData['detail_partek'] ?? 'koordinat lokasi pemancar bergeser dari titik ISR dan daya pancar melebihi batas yang diizinkan',
            'jenis_pelanggaran'    => $penData['jenis_pelanggaran'] ?? ($isApt ? 'Alat dan/atau Perangkat Telekomunikasi Tidak Bersertifikat dan Tidak Memenuhi Standar Teknis' : ($kasus === 'tanpa_isr' ? 'Penggunaan Spektrum Frekuensi Radio Tanpa Izin Stasiun Radio (ISR)' : 'Penggunaan Spektrum Frekuensi Radio Tidak Sesuai Parameter Teknis')),
            
            // Pihak
            'pihak1'               => $pihak1,
            'pihak2'               => $pihak2,
            'kabalmon'             => $kabalmon,
            'saksi1'               => $saksi1,
            'saksi2'               => $saksi2,
            'saksi3'               => $saksi3,
            'perangkat_list'       => $perangkatList,
            'apt_devices'          => $aptDevices,
            'sfr_items'            => $sfrItems,
            'count_bersertifikat'  => $countBersertifikat,
            'count_tidak_bersertifikat' => $countTidakBersertifikat,
            'total_apt_devices'    => $totalAptDevices,

            // Penomoran & Tanggal Dokumen
            'no_undangan'          => $penData['no_undangan'] ?? $defaultNoUndangan,
            'tgl_undangan'         => $penData['tgl_undangan'] ?? $dateMon,
            'tgl_klarifikasi'      => $tglKlarifikasi,
            'tgl_klarifikasi_display' => $tglKlarifikasiDisplay,
            'waktu_klarifikasi'    => $penData['waktu_klarifikasi'] ?? '09.00 WITA – selesai',
            'tempat_klarifikasi'   => $penData['tempat_klarifikasi'] ?? 'Ruang Penyidik PNS Balmon SFR dan ID Kelas I Samarinda, Jl. Sultan Sulaiman No. 55 Sambutan, Kota Samarinda',
            
            'no_teguran'           => $penData['no_teguran'] ?? $defaultNoTeguran,
            'tgl_teguran'          => $penData['tgl_teguran'] ?? $dateMon,

            'no_ba_penghentian'    => $penData['no_ba_penghentian'] ?? $defaultNoBaHenti,
            'tgl_ba_penghentian'   => $penData['tgl_ba_penghentian'] ?? $dateMon,

            'no_ba_penyegelan'     => $penData['no_ba_penyegelan'] ?? $defaultNoBaSegel,
            'tgl_ba_penyegelan'    => $penData['tgl_ba_penyegelan'] ?? $dateMon,

            'no_ba_kesanggupan'    => $penData['no_ba_kesanggupan'] ?? $defaultNoBaSanggup,
            'tgl_ba_kesanggupan'   => $penData['tgl_ba_kesanggupan'] ?? $dateMon,

            'no_ba_serah_terima'   => $penData['no_ba_serah_terima'] ?? $defaultNoBaSerah,
            'tgl_ba_serah_terima'  => $penData['tgl_ba_serah_terima'] ?? $dateMon,
            'tenggat_hari'         => $penData['tenggat_hari'] ?? 30,

            'no_ba_pemeriksaan_apt'=> $penData['no_ba_pemeriksaan_apt'] ?? $defaultNoBaPeriksaApt,
            'tgl_ba_pemeriksaan_apt'=> $penData['tgl_ba_pemeriksaan_apt'] ?? $dateMon
        ];
    }
}

if (!function_exists('renderKopSuratPenertibanHtml')) {
    /**
     * Render Kop Surat Resmi Balmon Samarinda Ditjen Komdigi
     */
    function renderKopSuratPenertibanHtml($useImage = true) {
        ob_start();
        $headerImgPath = 'assets/images/kop_balmon_penertiban_header.jpg';
        $hasImg = file_exists(__DIR__ . '/../' . $headerImgPath);
        ?>
        <?php if ($useImage && $hasImg): ?>
            <div class="text-center mb-3 kop-header-img-wrap">
                <img src="<?= $headerImgPath ?>" alt="Kop Surat Resmi Balmon Samarinda Ditjen Komdigi" class="img-fluid" style="width: 100%; max-width: 720px; display: block; margin: 0 auto;">
            </div>
        <?php else: ?>
            <div class="text-center pb-2 mb-3" style="border-bottom: 2.5px solid #000;">
                <div class="d-flex align-items-center justify-content-center mb-1">
                    <img src="assets/images/logo-monreport.png" alt="Logo" style="width: 48px; height: 48px; object-fit: contain; margin-right: 14px; flex-shrink: 0;">
                    <div>
                        <div class="fw-bold text-uppercase" style="font-size: 13px; letter-spacing: 0.5px;">Kementerian Komunikasi Dan Digital</div>
                        <div class="fw-bold text-uppercase" style="font-size: 11.5px; letter-spacing: 0.3px;">Direktorat Jenderal Infrastruktur Digital</div>
                        <div class="fw-bold text-uppercase" style="font-size: 12px; letter-spacing: 0.4px;">Balai Monitor Spektrum Frekuensi Radio Dan Infrastruktur Digital Kelas I Samarinda</div>
                    </div>
                </div>
                <div style="font-size: 10px; color: #334155;">Jl. Sultan Sulaiman No. 55 Samarinda 75115 Telp. (0541) 2416644 email : upt_samarinda@mail.kominfo.go.id</div>
            </div>
        <?php endif; ?>
        <?php
        return ob_get_clean();
    }
}

/**
 * 1. Render Dokumen: SURAT UNDANGAN KLARIFIKASI
 * Acuan: Format Undangan Klarifikasi.docx & Format Undangan Klarifikasi Partek.docx
 */
if (!function_exists('renderSuratUndanganKlarifikasiHtml')) {
    function renderSuratUndanganKlarifikasiHtml($report, $isPrint = false, $override = []) {
        $p = getPenertibanData($report, $override);
        $qrKabalmon = renderQrCodeSvg('VERIF-KOMDIGI-KBM-UNDANGAN:' . $p['no_undangan'] . '|' . $p['kabalmon']['nama'] . '|' . $p['tgl_undangan'], 70);

        // Teks isi berdasarkan skenario
        if ($p['is_apt']) {
            $agendaTxt = "Klarifikasi penggunaan alat telekomunikasi dan/atau perangkat telekomunikasi yang tidak bersertifikat dan/atau tidak memenuhi standar teknis.";
            $pembukaTxt = "Memperhatikan hasil pengawasan alat telekomunikasi dan/atau perangkat telekomunikasi pada tanggal " . $p['date_monitored_display'] . ", ditemukenali penggunaan alat telekomunikasi dan/atau perangkat telekomunikasi yang tidak bersertifikat dan/atau tidak memenuhi standar teknis yang dilakukan oleh Saudara/i. Sehubungan dengan hal tersebut bersama ini kami mengharapkan kehadiran Saudara/i pada:";
        } elseif ($p['jenis_kasus'] === 'tidak_sesuai_partek') {
            $agendaTxt = "Klarifikasi pelanggaran penggunaan spektrum frekuensi radio yang Tidak Sesuai Parameter teknis.";
            $pembukaTxt = "Memperhatikan hasil pengawasan penggunaan spektrum frekuensi radio pada tanggal " . $p['date_monitored_display'] . ", ditemukenali pelanggaran penggunaan spektrum frekuensi radio yang tidak sesuai dengan parameter teknis yang dilakukan oleh Saudara/i. Sehubungan dengan hal tersebut bersama ini kami mengharapkan kehadiran Saudara/i pada:";
        } else {
            $agendaTxt = "Klarifikasi penggunaan spektrum frekuensi radio yang tidak memiliki Izin Stasiun Radio (ISR).";
            $pembukaTxt = "Memperhatikan hasil pengawasan penggunaan spektrum frekuensi radio pada tanggal " . $p['date_monitored_display'] . ", ditemukenali pelanggaran penggunaan spektrum frekuensi radio tanpa Izin Stasiun Radio (ISR) yang dilakukan oleh Saudara/i. Sehubungan dengan hal tersebut bersama ini kami mengharapkan kehadiran Saudara/i pada:";
        }

        ob_start();
        ?>
        <div class="penertiban-doc-sheet bg-white p-4 <?= $isPrint ? 'printable-doc' : '' ?>" style="max-width: 760px; margin: 0 auto; color: #111827; font-family: Arial, Helvetica, sans-serif; font-size: 11pt; line-height: 1.4;">
            <?= renderKopSuratPenertibanHtml(true) ?>

            <!-- Baris Nomor Surat & Tanggal -->
            <table style="width: 100%; margin-bottom: 12px; font-size: 12.5px;">
                <tr>
                    <td style="width: 110px; vertical-align: top;">Nomor</td>
                    <td style="width: 10px; vertical-align: top;">:</td>
                    <td style="vertical-align: top; font-weight: bold; font-family: monospace;"><?= htmlspecialchars($p['no_undangan']) ?></td>
                    <td style="text-align: right; vertical-align: top;">Samarinda, <?= formatIndonesianDate($p['tgl_undangan']) ?></td>
                </tr>
                <tr>
                    <td style="vertical-align: top;">Klasifikasi</td>
                    <td style="vertical-align: top;">:</td>
                    <td style="vertical-align: top; font-weight: bold; color: #dc2626;">Sangat Rahasia</td>
                    <td></td>
                </tr>
                <tr>
                    <td style="vertical-align: top;">Lampiran</td>
                    <td style="vertical-align: top;">:</td>
                    <td style="vertical-align: top;">-</td>
                    <td></td>
                </tr>
                <tr>
                    <td style="vertical-align: top;">Perihal</td>
                    <td style="vertical-align: top;">:</td>
                    <td style="vertical-align: top; font-weight: bold;">Undangan Klarifikasi</td>
                    <td></td>
                </tr>
            </table>

            <!-- Tujuan Surat -->
            <div class="mb-3" style="line-height: 1.45;">
                <div>Kepada Yth.</div>
                <div class="fw-bold">Sdr. Pimpinan <?= htmlspecialchars($p['pihak2']['perusahaan']) ?></div>
                <div>di <?= htmlspecialchars($p['pihak2']['alamat_perusahaan']) ?></div>
            </div>

            <!-- Paragraf Pembuka -->
            <p style="text-align: justify; text-indent: 32px; margin-bottom: 12px;">
                <?= $pembukaTxt ?>
            </p>

            <!-- Tabel Agenda Waktu & Tempat -->
            <table style="width: 100%; margin-left: 24px; margin-bottom: 14px; font-size: 12.5px;">
                <tr>
                    <td style="width: 130px; vertical-align: top; padding: 2px 0;">Hari / Tanggal</td>
                    <td style="width: 12px; vertical-align: top; padding: 2px 0;">:</td>
                    <td style="vertical-align: top; font-weight: bold; padding: 2px 0;"><?= htmlspecialchars($p['tgl_klarifikasi_display']) ?></td>
                </tr>
                <tr>
                    <td style="vertical-align: top; padding: 2px 0;">Pukul</td>
                    <td style="vertical-align: top; padding: 2px 0;">:</td>
                    <td style="vertical-align: top; padding: 2px 0;"><?= htmlspecialchars($p['waktu_klarifikasi']) ?></td>
                </tr>
                <tr>
                    <td style="vertical-align: top; padding: 2px 0;">Tempat</td>
                    <td style="vertical-align: top; padding: 2px 0;">:</td>
                    <td style="vertical-align: top; padding: 2px 0;"><?= htmlspecialchars($p['tempat_klarifikasi']) ?></td>
                </tr>
                <tr>
                    <td style="vertical-align: top; padding: 2px 0;">Agenda</td>
                    <td style="vertical-align: top; padding: 2px 0;">:</td>
                    <td style="vertical-align: top; font-weight: bold; padding: 2px 0;"><?= htmlspecialchars($agendaTxt) ?></td>
                </tr>
            </table>

            <!-- Penutup -->
            <p style="text-align: justify; text-indent: 32px; margin-bottom: 24px;">
                Demikian disampaikan, mohon kehadirannya tepat waktu dan tidak diwakilkan. Atas perhatian dan kerjasamanya diucapkan terimakasih.
            </p>

            <!-- Tanda Tangan Kabalmon -->
            <div style="float: right; width: 280px; text-align: center; margin-top: 10px; margin-bottom: 20px;">
                <div class="fw-bold mb-1">Kepala Balai,</div>
                <div class="my-2 d-flex justify-content-center">
                    <?= $qrKabalmon ?>
                </div>
                <div class="fw-bold" style="text-decoration: underline; font-size: 13px;"><?= htmlspecialchars($p['kabalmon']['nama']) ?></div>
                <div style="font-size: 11px; color: #475569;">NIP. <?= htmlspecialchars($p['kabalmon']['nip']) ?></div>
            </div>
            <div style="clear: both;"></div>

            <!-- Tembusan -->
            <div style="font-size: 11.5px; border-top: 1px dashed #cbd5e1; padding-top: 8px; margin-top: 10px;">
                <div class="fw-bold">Tembusan:</div>
                <div>1. Direktur Jenderal Infrastruktur Digital</div>
                <div>2. Arsip</div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

/**
 * 2. Render Dokumen: SURAT TEGURAN RESMI (ttd Kabalmon)
 * Acuan: Format Surat Teguran Tanpa ISR.docx, Format Surat Teguran Tidak Sesuai Parameter Teknis.docx, & Format Surat Teguran APT.docx
 */
if (!function_exists('renderSuratTeguranHtml')) {
    function renderSuratTeguranHtml($report, $isPrint = false, $override = []) {
        $p = getPenertibanData($report, $override);
        $qrKabalmon = renderQrCodeSvg('VERIF-KOMDIGI-KBM-TEGURAN:' . $p['no_teguran'] . '|' . $p['kabalmon']['nama'] . '|' . $p['tgl_teguran'], 70);
        $qrPihak1 = renderQrCodeSvg('VERIF-PETUGAS-UPT-BALMON:' . $p['no_teguran'] . '|' . $p['pihak1']['nama'], 60);
        $qrPihak2 = renderQrCodeSvg('VERIF-PEMILIK-TERPERIKSA:' . $p['no_teguran'] . '|' . $p['pihak2']['nama'], 60);

        ob_start();
        ?>
        <div class="penertiban-doc-sheet bg-white p-4 <?= $isPrint ? 'printable-doc' : '' ?>" style="max-width: 760px; margin: 0 auto; color: #111827; font-family: Arial, Helvetica, sans-serif; font-size: 11.5px; line-height: 1.4;">
            <?= renderKopSuratPenertibanHtml(true) ?>

            <!-- Info Baris Nomor -->
            <table style="width: 100%; margin-bottom: 12px; font-size: 11.5px;">
                <tr>
                    <td style="width: 100px; vertical-align: top;">Nomor</td>
                    <td style="width: 10px; vertical-align: top;">:</td>
                    <td style="vertical-align: top; font-weight: bold; font-family: monospace;"><?= htmlspecialchars($p['no_teguran']) ?></td>
                    <td style="text-align: right; vertical-align: top;">Samarinda, <?= formatIndonesianDate($p['tgl_teguran']) ?></td>
                </tr>
                <tr>
                    <td style="vertical-align: top;">Klasifikasi</td>
                    <td style="vertical-align: top;">:</td>
                    <td style="vertical-align: top; font-weight: bold; color: #b91c1c;">Terbatas</td>
                    <td></td>
                </tr>
                <tr>
                    <td style="vertical-align: top;">Lampiran</td>
                    <td style="vertical-align: top;">:</td>
                    <td style="vertical-align: top;">1 (satu) Berkas</td>
                    <td></td>
                </tr>
                <tr>
                    <td style="vertical-align: top;">Perihal</td>
                    <td style="vertical-align: top;">:</td>
                    <td style="vertical-align: top; font-weight: bold; text-decoration: underline;">Surat Teguran</td>
                    <td></td>
                </tr>
            </table>

            <!-- Kepada Yth -->
            <div class="mb-3" style="line-height: 1.4;">
                <div>Kepada Yth.</div>
                <div class="fw-bold"><?= htmlspecialchars($p['pihak2']['perusahaan']) ?></div>
                <div>di <?= htmlspecialchars($p['pihak2']['alamat_perusahaan']) ?></div>
            </div>

            <!-- Poin 1: Dasar Hukum -->
            <div class="mb-2" style="text-align: justify;">
                <div class="fw-bold">1. Dasar Hukum:</div>
                <ol type="a" style="margin-left: 20px; margin-bottom: 6px; padding-left: 0;">
                    <li>Undang-Undang Nomor 36 Tahun 1999 tentang Telekomunikasi, sebagaimana telah diubah dengan Undang-Undang Nomor 6 Tahun 2023 tentang Penetapan Peraturan Pemerintah Pengganti Undang-Undang Nomor 2 Tahun 2022 tentang Cipta Kerja menjadi Undang-Undang;</li>
                    <li>Peraturan Pemerintah Nomor 28 Tahun 2025 tentang Penyelenggaraan Perizinan Berusaha Berbasis Risiko;</li>
                    <li>Peraturan Pemerintah Nomor 46 Tahun 2021 tentang Pos, Telekomunikasi, dan Penyiaran;</li>
                    <li>Peraturan Pemerintah Nomor 43 Tahun 2023 tentang Jenis dan Tarif Atas Jenis Penerimaan Negara Bukan Pajak yang Berlaku Pada Kementerian Komunikasi dan Informatika;</li>
                    <li>Peraturan Menteri Komunikasi dan Informatika Nomor 7 Tahun 2021 tentang Penggunaan Spektrum Frekuensi Radio;</li>
                    <li>Peraturan Menteri Komunikasi dan Informatika Nomor 9 Tahun 2023 tentang Petunjuk Pelaksanaan Penetapan Tarif Atas Jenis Penerimaan Negara Bukan Pajak Yang Berlaku Pada Sektor Sumber Daya Dan Perangkat Pos Dan Informatika;</li>
                    <li>Peraturan Menteri Komunikasi dan Informatika Nomor 3 Tahun 2024 tentang Sertifikasi Alat Telekomunikasi Dan/Atau Perangkat Telekomunikasi;</li>
                    <li>Peraturan Menteri Komunikasi dan Digital Nomor 2 Tahun 2025 tentang Perubahan Atas Peraturan Menteri Komunikasi dan Informatika Nomor 2 Tahun 2023 Tentang Penggunaan Spektrum Frekuensi Radio Berdasarkan Izin Kelas.</li>
                </ol>
            </div>

            <!-- Poin 2 s/d 6 -->
            <div style="text-align: justify;">
                <?php if ($p['is_apt']): ?>
                    <p class="mb-2"><strong>2.</strong> Merujuk pada ketentuan peraturan perundang-undangan sebagaimana dimaksud pada angka 1 (satu) huruf b Pasal 502, bersama ini disampaikan bahwa berdasarkan hasil pengawasan penggunaan spektrum frekuensi radio, ditemukenali penggunaan alat telekomunikasi dan/atau perangkat telekomunikasi yang <strong><?= htmlspecialchars($p['jenis_pelanggaran']) ?></strong>.</p>
                    <p class="mb-2"><strong>3.</strong> Berdasarkan hal tersebut, bersama ini kami peringatkan agar sejak diterimanya surat teguran ini, Saudara/i segera menghentikan penggunaan alat telekomunikasi dan/atau perangkat telekomunikasi yang <?= htmlspecialchars($p['jenis_pelanggaran']) ?>, sesuai data terlampir.</p>
                    <p class="mb-2"><strong>4.</strong> Dalam hal Saudara/i tetap ingin menggunakan dan/atau memperdagangkan perangkat telekomunikasi dimaksud, wajib memastikan alat dan perangkat telah tersertifikasi resmi Ditjen SDPPI Komdigi dan memenuhi standar teknis yang berlaku.</p>
                    <p class="mb-2"><strong>5.</strong> Dalam hal Saudara/i tidak mengindahkan surat teguran ini, kami akan melakukan proses penegakan hukum lanjutan sesuai dengan ketentuan peraturan perundang-undangan.</p>
                <?php elseif ($p['jenis_kasus'] === 'tidak_sesuai_partek'): ?>
                    <p class="mb-2"><strong>2.</strong> Merujuk pada ketentuan peraturan perundang-undangan sebagaimana dimaksud pada angka 1 (satu) huruf b Pasal 489, bersama ini disampaikan bahwa berdasarkan hasil pengawasan penggunaan spektrum frekuensi radio, ditemukenali penggunaan spektrum frekuensi radio yang <strong>tidak sesuai parameter teknis</strong>.</p>
                    <p class="mb-2"><strong>3.</strong> Berdasarkan hal tersebut, bersama ini kami peringatkan agar sejak diterimanya surat teguran ini, Saudara/i segera menghentikan penggunaan spektrum frekuensi radio <strong><?= htmlspecialchars($p['frekuensi']) ?></strong> yang tidak sesuai dengan parameter teknis berupa <em><?= htmlspecialchars($p['detail_partek']) ?></em> sebagaimana tercantum dalam Izin Stasiun Radio (ISR), sesuai data terlampir.</p>
                    <p class="mb-2"><strong>4.</strong> Dalam hal Saudara/i tetap ingin menggunakan spektrum frekuensi radio dimaksud, agar Saudara/i menyesuaikan parameter teknis pemancaran spektrum frekuensi radio dimaksud sesuai dengan Izin Stasiun Radio (ISR) yang dimiliki.</p>
                    <p class="mb-2"><strong>5.</strong> Dalam hal Saudara/i tidak mengindahkan surat teguran ini, kami akan melakukan proses penegakan hukum lebih lanjut sesuai dengan ketentuan peraturan perundang-undangan.</p>
                <?php else: ?>
                    <p class="mb-2"><strong>2.</strong> Merujuk pada ketentuan peraturan perundang-undangan sebagaimana dimaksud pada angka 1 (satu) huruf b Pasal 486, bersama ini disampaikan bahwa berdasarkan hasil pengawasan penggunaan spektrum frekuensi radio, ditemukenali pelanggaran <strong>penggunaan spektrum frekuensi radio tanpa Izin Stasiun Radio (ISR)</strong>.</p>
                    <p class="mb-2"><strong>3.</strong> Berdasarkan hal tersebut, bersama ini kami peringatkan agar sejak diterimanya surat ini, Saudara/i segera menghentikan penggunaan spektrum frekuensi radio <strong><?= htmlspecialchars($p['frekuensi']) ?></strong> yang tidak dilengkapi Izin Stasiun Radio (ISR), sesuai data terlampir.</p>
                    <p class="mb-2"><strong>4.</strong> Dalam hal Saudara/i tetap ingin menggunakan spektrum frekuensi radio dimaksud, agar Saudara/i melakukan pengurusan Izin Stasiun Radio (ISR) melalui website <strong>https://isr.postel.go.id</strong> secara online.</p>
                    <p class="mb-2"><strong>5.</strong> Apabila Saudara/i tidak mengindahkan surat teguran ini, kami akan melakukan proses penegakan hukum lebih lanjut sesuai dengan ketentuan peraturan perundang-undangan.</p>
                <?php endif; ?>
                <p class="mb-3"><strong>6.</strong> Demikian surat teguran ini disampaikan untuk dilaksanakan.</p>
            </div>

            <!-- TTD Kabalmon -->
            <div style="float: right; width: 300px; text-align: center; margin-top: 10px;">
                <div class="fw-bold">Kepala Balai Monitor Spektrum Frekuensi Radio dan Infrastruktur Digital Kelas I Samarinda</div>
                <div class="my-2 d-flex justify-content-center">
                    <?= $qrKabalmon ?>
                </div>
                <div class="fw-bold" style="text-decoration: underline; font-size: 13px;"><?= htmlspecialchars($p['kabalmon']['nama']) ?></div>
                <div style="font-size: 11px; color: #475569;">NIP. <?= htmlspecialchars($p['kabalmon']['nip']) ?></div>
            </div>
            <div style="clear: both;"></div>

            <!-- PAGE BREAK UNTUK LAMPIRAN SURAT TEGURAN -->
            <div class="page-break" style="page-break-before: always; margin-top: 35px; border-top: 2px dashed #9ca3af; padding-top: 25px;"></div>

            <?php if ($p['is_apt']): ?>
                <!-- LAMPIRAN SURAT TEGURAN APT (Pemeriksaan Alat & Perangkat) -->
                <div class="apt-lampiran-wrap">
                    <div class="text-center mb-3">
                        <div class="fw-bold text-uppercase" style="font-size: 11pt; letter-spacing: 0.5px;">LAMPIRAN SURAT TEGURAN</div>
                        <div style="font-size: 9.5pt;">NOMOR : <?= htmlspecialchars($p['no_teguran']) ?></div>
                        <div style="font-size: 9.5pt;">TANGGAL : <?= formatIndonesianDate($p['tgl_teguran']) ?></div>
                        <div class="fw-bold text-uppercase mt-2" style="font-size: 11pt; text-decoration: underline;">
                            DATA HASIL PEMERIKSAAN ALAT DAN/ATAU PERANGKAT TELEKOMUNIKASI
                        </div>
                    </div>

                    <table style="width: 100%; border-collapse: collapse; font-size: 8.5pt; margin-bottom: 8px;">
                        <thead>
                            <tr style="background-color: #f3f4f6; text-align: center; vertical-align: middle; font-weight: bold;">
                                <th rowspan="2" style="border: 1px solid #000; padding: 6px 4px; width: 4%;">NO</th>
                                <th rowspan="2" style="border: 1px solid #000; padding: 6px 6px; width: 18%;">PEMILIK / PENJUAL</th>
                                <th rowspan="2" style="border: 1px solid #000; padding: 6px 6px; width: 14%;">NAMA PERANGKAT</th>
                                <th rowspan="2" style="border: 1px solid #000; padding: 6px 5px; width: 10%;">MERK</th>
                                <th rowspan="2" style="border: 1px solid #000; padding: 6px 5px; width: 10%;">MODEL / TIPE</th>
                                <th rowspan="2" style="border: 1px solid #000; padding: 6px 5px; width: 9%;">NEGARA PEMBUAT</th>
                                <th colspan="4" style="border: 1px solid #000; padding: 4px 6px; width: 23%;">HASIL PEMERIKSAAN</th>
                                <th rowspan="2" style="border: 1px solid #000; padding: 6px 6px; width: 12%;">PERAKIT / DISTRIBUTOR</th>
                            </tr>
                            <tr style="background-color: #f3f4f6; text-align: center; vertical-align: middle; font-weight: bold;">
                                <th style="border: 1px solid #000; padding: 4px 4px;">SERTIFIKAT*</th>
                                <th style="border: 1px solid #000; padding: 4px 4px;">NOMOR SERTIFIKAT</th>
                                <th style="border: 1px solid #000; padding: 4px 4px;">QR CODE*</th>
                                <th style="border: 1px solid #000; padding: 4px 4px;">LABEL*</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($p['apt_devices'] as $idx => $dev): ?>
                                <tr>
                                    <td style="border: 1px solid #000; padding: 5px 4px; text-align: center; vertical-align: top;"><?= $idx + 1 ?></td>
                                    <td style="border: 1px solid #000; padding: 5px 6px; vertical-align: top; font-weight: bold;"><?= htmlspecialchars($dev['pemilik']) ?></td>
                                    <td style="border: 1px solid #000; padding: 5px 6px; vertical-align: top;"><?= htmlspecialchars($dev['nama_perangkat']) ?></td>
                                    <td style="border: 1px solid #000; padding: 5px 5px; vertical-align: top;"><?= htmlspecialchars($dev['merk']) ?></td>
                                    <td style="border: 1px solid #000; padding: 5px 5px; vertical-align: top;"><?= htmlspecialchars($dev['tipe']) ?></td>
                                    <td style="border: 1px solid #000; padding: 5px 5px; text-align: center; vertical-align: top;"><?= htmlspecialchars($dev['negara_pembuat']) ?></td>
                                    <td style="border: 1px solid #000; padding: 5px 4px; text-align: center; vertical-align: top;"><?= htmlspecialchars($dev['sertifikat']) ?></td>
                                    <td style="border: 1px solid #000; padding: 5px 4px; text-align: center; vertical-align: top; font-family: monospace; font-size: 8pt;"><?= htmlspecialchars($dev['nomor_sertifikat']) ?></td>
                                    <td style="border: 1px solid #000; padding: 5px 4px; text-align: center; vertical-align: top;"><?= htmlspecialchars($dev['qr_code']) ?></td>
                                    <td style="border: 1px solid #000; padding: 5px 4px; text-align: center; vertical-align: top;"><?= htmlspecialchars($dev['label']) ?></td>
                                    <td style="border: 1px solid #000; padding: 5px 6px; vertical-align: top; font-size: 8pt;"><?= htmlspecialchars($dev['distributor']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <div style="font-size: 8pt; color: #4b5563; margin-bottom: 20px;">
                        * Keterangan: Data hasil pengawasan alat/perangkat telekomunikasi diverifikasi terhadap database sertifikasi resmi Ditjen SDPPI Komdigi.
                    </div>

                    <!-- TTD Lampiran APT -->
                    <table style="width: 100%; border: none; font-size: 10pt; margin-top: 15px;">
                        <tr>
                            <td style="width: 50%; text-align: center; vertical-align: top; border: none;">
                                PETUGAS UPT<br>
                                <strong>BALAI MONITOR SFR DAN ID<br>KELAS I SAMARINDA<br>DITJEN INFRASTRUKTUR DIGITAL</strong>
                                <div class="my-2 d-flex justify-content-center"><?= $qrPihak1 ?></div>
                                <strong><u><?= htmlspecialchars($p['pihak1']['nama']) ?></u></strong><br>
                                NIP. <?= htmlspecialchars($p['pihak1']['nip'] ?? '-') ?>
                            </td>
                            <td style="width: 50%; text-align: center; vertical-align: top; border: none;">
                                <br>
                                <strong>PEMILIK / PENANGGUNG JAWAB</strong>
                                <div class="my-2 d-flex justify-content-center"><?= $qrPihak2 ?></div>
                                <strong><u><?= htmlspecialchars($p['pihak2']['nama']) ?></u></strong><br>
                                <?= htmlspecialchars($p['pihak2']['perusahaan']) ?>
                            </td>
                        </tr>
                    </table>
                </div>
            <?php else: ?>
                <!-- LAMPIRAN SURAT TEGURAN SFR (Data Pengawasan & Pengukuran SFR) -->
                <!-- Sesuai acuan format BA APT namun untuk SFR -->
                <div class="sfr-lampiran-wrap">
                    <div class="text-center mb-3">
                        <div class="fw-bold text-uppercase" style="font-size: 11pt; letter-spacing: 0.5px;">LAMPIRAN SURAT TEGURAN</div>
                        <div style="font-size: 9.5pt;">NOMOR : <?= htmlspecialchars($p['no_teguran']) ?></div>
                        <div style="font-size: 9.5pt;">TANGGAL : <?= formatIndonesianDate($p['tgl_teguran']) ?></div>
                        <div class="fw-bold text-uppercase mt-2" style="font-size: 11pt; text-decoration: underline;">
                            DATA HASIL PENGAWASAN DAN PENGUKURAN PENGGUNAAN SPEKTRUM FREKUENSI RADIO
                        </div>
                    </div>

                    <table style="width: 100%; border-collapse: collapse; font-size: 8.5pt; margin-bottom: 8px;">
                        <thead>
                            <tr style="background-color: #f3f4f6; text-align: center; vertical-align: middle; font-weight: bold;">
                                <th rowspan="2" style="border: 1px solid #000; padding: 6px 4px; width: 4%;">NO</th>
                                <th rowspan="2" style="border: 1px solid #000; padding: 6px 6px; width: 18%;">PEMILIK / PENYELENGGARA</th>
                                <th rowspan="2" style="border: 1px solid #000; padding: 6px 6px; width: 17%;">LOKASI & KOORDINAT PEMANCAR</th>
                                <th rowspan="2" style="border: 1px solid #000; padding: 6px 5px; width: 12%;">FREKUENSI TERUKUR</th>
                                <th rowspan="2" style="border: 1px solid #000; padding: 6px 5px; width: 9%;">LEBAR PITA</th>
                                <th rowspan="2" style="border: 1px solid #000; padding: 6px 5px; width: 9%;">DAYA PANCAR</th>
                                <th colspan="2" style="border: 1px solid #000; padding: 4px 6px; width: 16%;">HASIL PENGAWASAN</th>
                                <th rowspan="2" style="border: 1px solid #000; padding: 6px 6px; width: 15%;">URAIAN TEMUAN PELANGGARAN</th>
                            </tr>
                            <tr style="background-color: #f3f4f6; text-align: center; vertical-align: middle; font-weight: bold;">
                                <th style="border: 1px solid #000; padding: 4px 5px;">NOMOR ISR*</th>
                                <th style="border: 1px solid #000; padding: 4px 5px;">STATUS ISR*</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($p['sfr_items'] as $idx => $sfr): ?>
                                <tr>
                                    <td style="border: 1px solid #000; padding: 5px 4px; text-align: center; vertical-align: top;"><?= $idx + 1 ?></td>
                                    <td style="border: 1px solid #000; padding: 5px 6px; vertical-align: top; font-weight: bold;"><?= htmlspecialchars($sfr['nama_stasiun']) ?></td>
                                    <td style="border: 1px solid #000; padding: 5px 6px; vertical-align: top;">
                                        <?= htmlspecialchars($sfr['lokasi']) ?><br>
                                        <small class="text-muted font-monospace" style="font-size: 8pt;"><?= htmlspecialchars($sfr['koordinat']) ?></small>
                                    </td>
                                    <td style="border: 1px solid #000; padding: 5px 5px; text-align: center; vertical-align: top; font-weight: bold; font-family: monospace; color: #b91c1c;">
                                        <?= htmlspecialchars($sfr['frekuensi']) ?>
                                    </td>
                                    <td style="border: 1px solid #000; padding: 5px 5px; text-align: center; vertical-align: top;"><?= htmlspecialchars($sfr['bandwidth']) ?></td>
                                    <td style="border: 1px solid #000; padding: 5px 5px; text-align: center; vertical-align: top;"><?= htmlspecialchars($sfr['daya_pancar']) ?></td>
                                    <td style="border: 1px solid #000; padding: 5px 5px; text-align: center; vertical-align: top; font-family: monospace; font-size: 8.5pt;">
                                        <?= htmlspecialchars($sfr['nomor_isr']) ?>
                                    </td>
                                    <td style="border: 1px solid #000; padding: 5px 5px; text-align: center; vertical-align: top;">
                                        <?php if ($sfr['status_isr'] === 'Tidak Memiliki ISR'): ?>
                                            <span style="color: #dc2626; font-weight: bold;">Tidak Ada</span>
                                        <?php else: ?>
                                            <span style="color: #059669; font-weight: bold;"><?= htmlspecialchars($sfr['status_isr']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="border: 1px solid #000; padding: 5px 6px; vertical-align: top; font-size: 8.5pt;">
                                        <?= htmlspecialchars($sfr['temuan']) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <div style="font-size: 8pt; color: #4b5563; margin-bottom: 20px;">
                        * Keterangan: Data hasil pengawasan diverifikasi langsung terhadap Master Database Izin Stasiun Radio (SIMS) Ditjen Infrastruktur Digital.
                    </div>

                    <!-- Tanda Tangan Lampiran SFR (Sama seperti Format BA APT) -->
                    <table style="width: 100%; border: none; font-size: 10pt; margin-top: 15px;">
                        <tr>
                            <td style="width: 50%; text-align: center; vertical-align: top; border: none;">
                                PETUGAS UPT<br>
                                <strong>BALAI MONITOR SFR DAN ID<br>KELAS I SAMARINDA<br>DITJEN INFRASTRUKTUR DIGITAL</strong>
                                <div class="my-2 d-flex justify-content-center"><?= $qrPihak1 ?></div>
                                <strong><u><?= htmlspecialchars($p['pihak1']['nama']) ?></u></strong><br>
                                NIP. <?= htmlspecialchars($p['pihak1']['nip'] ?? '-') ?>
                            </td>
                            <td style="width: 50%; text-align: center; vertical-align: top; border: none;">
                                <br>
                                <strong>PEMILIK / PENANGGUNG JAWAB</strong>
                                <div class="my-2 d-flex justify-content-center"><?= $qrPihak2 ?></div>
                                <strong><u><?= htmlspecialchars($p['pihak2']['nama']) ?></u></strong><br>
                                <?= htmlspecialchars($p['pihak2']['perusahaan']) ?>
                            </td>
                        </tr>
                    </table>
                </div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }
}

/**
 * 3. Render Dokumen: BERITA ACARA PENGHENTIAN PEMANCARAN / PENGGUNAAN
 * Acuan: Format BA Penghentian.docx
 */
if (!function_exists('renderBaPenghentianHtml')) {
    function renderBaPenghentianHtml($report, $isPrint = false, $override = []) {
        $p = getPenertibanData($report, $override);
        $qrPihak1 = renderQrCodeSvg('VERIF-PPNS-BALMON-BA-HENTI:' . $p['no_ba_penghentian'] . '|' . $p['pihak1']['nama'], 65);
        $qrPihak2 = renderQrCodeSvg('VERIF-TERPERIKSA-BA-HENTI:' . $p['no_ba_penghentian'] . '|' . $p['pihak2']['nama'], 65);

        $judulDok = $p['is_apt'] ? "BERITA ACARA PENGHENTIAN PENGGUNAAN<br>ALAT DAN PERANGKAT TELEKOMUNIKASI" : "BERITA ACARA PENGHENTIAN PEMANCARAN<br>SPEKTRUM FREKUENSI RADIO";

        ob_start();
        ?>
        <div class="penertiban-doc-sheet bg-white p-4 <?= $isPrint ? 'printable-doc' : '' ?>" style="max-width: 760px; margin: 0 auto; color: #111827; font-family: Arial, Helvetica, sans-serif; font-size: 11pt; line-height: 1.4;">
            <?= renderKopSuratPenertibanHtml(true) ?>

            <!-- Judul BA -->
            <div class="text-center my-3">
                <h6 class="fw-bold text-uppercase mb-0" style="text-decoration: underline; font-size: 14px; letter-spacing: 0.5px;"><?= $judulDok ?></h6>
                <div style="font-size: 12px; margin-top: 3px;">Nomor : <span class="font-monospace fw-bold"><?= htmlspecialchars($p['no_ba_penghentian']) ?></span></div>
            </div>

            <p style="text-align: justify; margin-bottom: 12px;">
                Pada Hari ini <strong><?= htmlspecialchars($p['hari_indo']) ?></strong> tanggal <strong><?= htmlspecialchars($p['tgl_indo_bilang']) ?></strong> bulan <strong><?= htmlspecialchars($p['bln_indo']) ?></strong> tahun <strong><?= htmlspecialchars($p['thn_indo_bilang']) ?></strong> bertempat di <strong><?= htmlspecialchars($p['location']) ?></strong>, yang bertanda tangan di bawah ini:
            </p>

            <!-- Pihak 1 -->
            <table style="width: 100%; margin-bottom: 8px; margin-left: 15px; font-size: 12.5px;">
                <tr>
                    <td style="width: 15px; vertical-align: top;">1.</td>
                    <td style="width: 120px; vertical-align: top;">Nama</td>
                    <td style="width: 10px; vertical-align: top;">:</td>
                    <td style="vertical-align: top; font-weight: bold;"><?= htmlspecialchars($p['pihak1']['nama']) ?></td>
                </tr>
                <tr>
                    <td></td>
                    <td style="vertical-align: top;">NIP</td>
                    <td style="vertical-align: top;">:</td>
                    <td style="vertical-align: top;"><?= htmlspecialchars($p['pihak1']['nip']) ?></td>
                </tr>
                <tr>
                    <td></td>
                    <td style="vertical-align: top;">Jabatan</td>
                    <td style="vertical-align: top;">:</td>
                    <td style="vertical-align: top;"><?= htmlspecialchars($p['pihak1']['jabatan']) ?></td>
                </tr>
            </table>
            <div style="margin-left: 25px; margin-bottom: 10px;">Selanjutnya disebut sebagai <strong>PIHAK KESATU</strong>.</div>

            <!-- Pihak 2 -->
            <table style="width: 100%; margin-bottom: 8px; margin-left: 15px; font-size: 12.5px;">
                <tr>
                    <td style="width: 15px; vertical-align: top;">2.</td>
                    <td style="width: 120px; vertical-align: top;">Nama</td>
                    <td style="width: 10px; vertical-align: top;">:</td>
                    <td style="vertical-align: top; font-weight: bold;"><?= htmlspecialchars($p['pihak2']['nama']) ?></td>
                </tr>
                <tr>
                    <td></td>
                    <td style="vertical-align: top;">NIK</td>
                    <td style="vertical-align: top;">:</td>
                    <td style="vertical-align: top;"><?= htmlspecialchars($p['pihak2']['nik']) ?></td>
                </tr>
                <tr>
                    <td></td>
                    <td style="vertical-align: top;">Jabatan</td>
                    <td style="vertical-align: top;">:</td>
                    <td style="vertical-align: top;"><?= htmlspecialchars($p['pihak2']['jabatan']) ?></td>
                </tr>
                <tr>
                    <td></td>
                    <td style="vertical-align: top;">Atas Nama</td>
                    <td style="vertical-align: top;">:</td>
                    <td style="vertical-align: top; font-weight: bold;"><?= htmlspecialchars($p['pihak2']['perusahaan']) ?></td>
                </tr>
            </table>
            <div style="margin-left: 25px; margin-bottom: 12px;">Selanjutnya disebut sebagai <strong>PIHAK KEDUA</strong>.</div>

            <p style="margin-bottom: 8px;">Selanjutnya kedua belah pihak disebut sebagai <strong>PARA PIHAK</strong>.</p>
            <p style="margin-bottom: 8px;">PARA PIHAK menjelaskan hal – hal sebagai berikut :</p>
            
            <ol style="margin-left: 20px; margin-bottom: 18px; text-align: justify; line-height: 1.55;">
                <li>PIHAK KEDUA telah menghentikan <?= $p['is_apt'] ? 'penggunaan alat telekomunikasi dan/atau perangkat telekomunikasi' : ('pemancaran dan/atau penggunaan spektrum frekuensi radio <strong>' . htmlspecialchars($p['frekuensi']) . '</strong>') ?> sejak tanggal <strong><?= $p['date_monitored_display'] ?></strong>.</li>
                <li>Berdasarkan hasil pemeriksaan dan pengukuran di lapangan, PIHAK KESATU memastikan bahwa PIHAK KEDUA telah menghentikan <?= $p['is_apt'] ? 'pengoperasian alat dan perangkat telekomunikasi tersebut' : 'pemancaran dan/atau penggunaan spektrum frekuensi radionya' ?>.</li>
            </ol>

            <p style="text-align: justify; text-indent: 32px; margin-bottom: 24px;">
                Demikian Berita Acara ini dibuat oleh PARA PIHAK untuk dipergunakan sebagaimana mestinya.
            </p>

            <!-- Tanda Tangan Para Pihak -->
            <table style="width: 100%; text-align: center; font-size: 12px;">
                <tr>
                    <td style="width: 50%; vertical-align: top;">
                        <div class="fw-bold">PIHAK PERTAMA</div>
                        <div style="font-size: 11px;">Balai Monitor Spektrum Frekuensi Radio dan<br>Infrastruktur Digital Kelas I Samarinda</div>
                        <div class="my-2 d-flex justify-content-center"><?= $qrPihak1 ?></div>
                        <div class="fw-bold" style="text-decoration: underline;"><?= htmlspecialchars($p['pihak1']['nama']) ?></div>
                        <div style="font-size: 11px;">NIP. <?= htmlspecialchars($p['pihak1']['nip']) ?></div>
                    </td>
                    <td style="width: 50%; vertical-align: top;">
                        <div class="fw-bold">PIHAK KEDUA</div>
                        <div style="font-size: 11px;"><?= htmlspecialchars($p['pihak2']['perusahaan']) ?></div>
                        <div class="my-2 d-flex justify-content-center"><?= $qrPihak2 ?></div>
                        <div class="fw-bold" style="text-decoration: underline;"><?= htmlspecialchars($p['pihak2']['nama']) ?></div>
                        <div style="font-size: 11px;">NIK. <?= htmlspecialchars($p['pihak2']['nik']) ?></div>
                    </td>
                </tr>
            </table>
        </div>
        <?php
        return ob_get_clean();
    }
}

/**
 * 4. Render Dokumen: BERITA ACARA PENYEGELAN DAN/ATAU PENGAMANAN ALAT / PERANGKAT
 * Acuan: Format BA Segel Perangkat.docx
 */
if (!function_exists('renderBaPenyegelanHtml')) {
    function renderBaPenyegelanHtml($report, $isPrint = false, $override = []) {
        $p = getPenertibanData($report, $override);
        $qrPemeriksa = renderQrCodeSvg('VERIF-BA-SEGEL-PEMERIKSA:' . $p['no_ba_penyegelan'] . '|' . $p['pihak1']['nama'], 65);
        $qrPemilik = renderQrCodeSvg('VERIF-BA-SEGEL-PEMILIK:' . $p['no_ba_penyegelan'] . '|' . $p['pihak2']['nama'], 65);

        ob_start();
        ?>
        <div class="penertiban-doc-sheet bg-white p-4 <?= $isPrint ? 'printable-doc' : '' ?>" style="max-width: 760px; margin: 0 auto; color: #111827; font-family: Arial, Helvetica, sans-serif; font-size: 11pt; line-height: 1.4;">
            <?= renderKopSuratPenertibanHtml(true) ?>

            <div class="text-center my-2.5">
                <h6 class="fw-bold text-uppercase mb-0" style="text-decoration: underline; font-size: 13.5px; letter-spacing: 0.5px;">
                    BERITA ACARA PENYEGELAN DAN/ATAU PENGAMANAN<br>ALAT TELEKOMUNIKASI DAN/ATAU PERANGKAT TELEKOMUNIKASI
                </h6>
                <div style="font-size: 12px; margin-top: 3px;">Nomor : <span class="font-monospace fw-bold"><?= htmlspecialchars($p['no_ba_penyegelan']) ?></span></div>
            </div>

            <p style="text-align: justify; margin-bottom: 8px;">
                Pada Hari ini <strong><?= htmlspecialchars($p['hari_indo']) ?></strong> tanggal <strong><?= htmlspecialchars($p['tgl_indo_bilang']) ?></strong> bulan <strong><?= htmlspecialchars($p['bln_indo']) ?></strong> tahun <strong><?= htmlspecialchars($p['thn_indo_bilang']) ?></strong>, kami :
            </p>

            <!-- Tabel Petugas Pelaksana -->
            <table class="table table-bordered border-dark mb-2.5" style="font-size: 11.5px; width: 100%;">
                <thead class="bg-light text-center">
                    <tr>
                        <th style="padding: 4px; width: 45%;">Nama / NIP</th>
                        <th style="padding: 4px; width: 25%;">Pangkat/Gol</th>
                        <th style="padding: 4px; width: 30%;">Jabatan</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td style="padding: 4px 6px;">
                            <strong><?= htmlspecialchars($p['pihak1']['nama']) ?></strong><br>
                            NIP. <?= htmlspecialchars($p['pihak1']['nip']) ?>
                        </td>
                        <td style="padding: 4px 6px;"><?= htmlspecialchars($p['pihak1']['pangkat']) ?></td>
                        <td style="padding: 4px 6px;"><?= htmlspecialchars($p['pihak1']['jabatan']) ?></td>
                    </tr>
                </tbody>
            </table>

            <p style="text-align: justify; margin-bottom: 8px;">
                Dari Unit Pelaksana Teknis (UPT) pada Balai Monitor SFR Kelas I Samarinda, berdasarkan surat perintah pelaksanaan kegiatan penertiban/inspeksi Nomor : <strong><?= htmlspecialchars($p['spt_number']) ?></strong>, berdasarkan Peraturan Pemerintah Nomor 28 Tahun 2025 tentang Penyelenggaraan Perizinan Berusaha Berbasis Risiko, telah melakukan penyegelan terhadap barang alat telekomunikasi dan/atau perangkat telekomunikasi yang berada di lokasi stasiun pemancar / yang dibawa ke kantor Balai Monitor SFR Kelas I Samarinda berupa :
            </p>

            <!-- Tabel Barang yang Disegel -->
            <table class="table table-bordered border-dark mb-2.5" style="font-size: 11.5px; width: 100%;">
                <thead class="bg-light text-center">
                    <tr>
                        <th style="width: 30px; padding: 4px;">No</th>
                        <th style="padding: 4px;">Jenis Barang</th>
                        <th style="padding: 4px;">Merk / Type</th>
                        <th style="padding: 4px;">Frekuensi (MHz)</th>
                        <th style="padding: 4px;">Lokasi Segel</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($p['perangkat_list'] as $idx => $brg): ?>
                        <tr>
                            <td class="text-center" style="padding: 4px;"><?= $idx + 1 ?></td>
                            <td style="padding: 4px 6px; font-weight: bold;"><?= htmlspecialchars($brg['jenis'] ?? '-') ?></td>
                            <td style="padding: 4px 6px;"><?= htmlspecialchars($brg['merk_type'] ?? '-') ?></td>
                            <td class="text-center" style="padding: 4px 6px; font-family: monospace;"><?= htmlspecialchars($brg['frekuensi'] ?? '-') ?></td>
                            <td style="padding: 4px 6px;"><?= htmlspecialchars($brg['lokasi_segel'] ?? 'Lokasi Stasiun') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <p style="margin-bottom: 4px;">Yang dimiliki dan/atau dikuasai oleh:</p>
            <table style="width: 100%; margin-left: 15px; margin-bottom: 8px; font-size: 12px;">
                <tr>
                    <td style="width: 100px; vertical-align: top;">Nama</td>
                    <td style="width: 10px; vertical-align: top;">:</td>
                    <td style="vertical-align: top; font-weight: bold;"><?= htmlspecialchars($p['pihak2']['nama']) ?></td>
                </tr>
                <tr>
                    <td style="vertical-align: top;">NIK</td>
                    <td style="vertical-align: top;">:</td>
                    <td style="vertical-align: top;"><?= htmlspecialchars($p['pihak2']['nik']) ?></td>
                </tr>
                <tr>
                    <td style="vertical-align: top;">Alamat</td>
                    <td style="vertical-align: top;">:</td>
                    <td style="vertical-align: top;"><?= htmlspecialchars($p['pihak2']['alamat']) ?></td>
                </tr>
            </table>

            <p style="text-align: justify; margin-bottom: 12px;">
                Yang diduga telah melakukan <strong>PELANGGARAN <?= strtoupper($p['jenis_pelanggaran']) ?></strong>.
            </p>

            <p style="text-align: justify; text-indent: 32px; margin-bottom: 18px;">
                Demikian Berita Acara Penyegelan ini dibuat dengan sebenarnya sesuai dengan ketentuan peraturan perundang-undangan.
            </p>

            <!-- Tanda Tangan -->
            <table style="width: 100%; text-align: center; font-size: 11.5px; margin-bottom: 16px;">
                <tr>
                    <td style="width: 50%; vertical-align: top;">
                        <div class="fw-bold">Pemilik Barang / Yang Menguasai,</div>
                        <div class="my-2 d-flex justify-content-center"><?= $qrPemilik ?></div>
                        <div class="fw-bold" style="text-decoration: underline;"><?= htmlspecialchars($p['pihak2']['nama']) ?></div>
                    </td>
                    <td style="width: 50%; vertical-align: top;">
                        <div><?= htmlspecialchars($p['location']) ?>, <?= formatIndonesianDate($p['tgl_ba_penyegelan']) ?></div>
                        <div class="fw-bold">Pemeriksa,</div>
                        <div class="my-2 d-flex justify-content-center"><?= $qrPemeriksa ?></div>
                        <div class="fw-bold" style="text-decoration: underline;"><?= htmlspecialchars($p['pihak1']['nama']) ?></div>
                    </td>
                </tr>
            </table>

            <!-- Saksi-saksi -->
            <div style="border-top: 1px dashed #cbd5e1; padding-top: 8px;">
                <div class="fw-bold mb-1" style="font-size: 11.5px;">Saksi-saksi:</div>
                <table style="width: 100%; font-size: 11.5px;">
                    <tr>
                        <td style="width: 50%;">1. <?= htmlspecialchars($p['saksi1']['nama']) ?> (<?= htmlspecialchars($p['saksi1']['jabatan']) ?>) : ...........................</td>
                        <td style="width: 50%;">2. <?= htmlspecialchars($p['saksi2']['nama']) ?> (<?= htmlspecialchars($p['saksi2']['jabatan']) ?>) : ...........................</td>
                    </tr>
                </table>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}

/**
 * 5. Render Dokumen: BERITA ACARA KLARIFIKASI KESANGGUPAN PEMENUHAN KETENTUAN PERATURAN PERUNDANG-UNDANGAN
 * Acuan: BA Klarifikasi Kesanggupan UU Tanpa Izin & BA Klarifikasi Kesanggupan UU Tidak Sesuai Partek.docx
 */
if (!function_exists('renderBaKesanggupanUuHtml')) {
    function renderBaKesanggupanUuHtml($report, $isPrint = false, $override = []) {
        $p = getPenertibanData($report, $override);
        $qrPihak1 = renderQrCodeSvg('VERIF-BA-SANGGUP-P1:' . $p['no_ba_kesanggupan'] . '|' . $p['pihak1']['nama'], 65);
        $qrPihak2 = renderQrCodeSvg('VERIF-BA-SANGGUP-P2:' . $p['no_ba_kesanggupan'] . '|' . $p['pihak2']['nama'], 65);

        // Uraian pelanggaran angka 1 & 3
        if ($p['is_apt']) {
            $uraianPoin1 = "PIHAK KEDUA menyatakan telah mempergunakan dan/atau memperdagangkan alat telekomunikasi dan/atau perangkat telekomunikasi yang tidak memiliki sertifikat dan/atau tidak memenuhi standar teknis kepada PIHAK PERTAMA.";
            $uraianPoin3 = "PIHAK KEDUA bersedia tidak lagi mengulang perbuatan melanggar hukum yang sama dan atau yang serupa berupa penggunaan alat telekomunikasi dan/atau perangkat telekomunikasi yang tidak tersertifikasi oleh PIHAK PERTAMA.";
        } elseif ($p['jenis_kasus'] === 'tidak_sesuai_partek') {
            $uraianPoin1 = "PIHAK KEDUA menyatakan telah tanpa hak memancarkan dan/atau menggunakan Spektrum frekuensi Radio <strong>" . htmlspecialchars($p['frekuensi']) . "</strong> tidak sesuai dengan parameter teknis berupa <em>" . htmlspecialchars($p['detail_partek']) . "</em> kepada PIHAK PERTAMA.";
            $uraianPoin3 = "PIHAK KEDUA bersedia tidak lagi mengulang perbuatan melanggar hukum yang sama dan atau yang serupa berupa penggunaan frekuensi radio tidak sesuai dengan parameter teknis oleh PIHAK PERTAMA.";
        } else {
            $uraianPoin1 = "PIHAK KEDUA menyatakan telah tanpa hak memancarkan dan/atau menggunakan Spektrum frekuensi Radio <strong>" . htmlspecialchars($p['frekuensi']) . "</strong> tanpa dilengkapi dengan Izin Stasiun Radio (ISR) sejak tanggal dan sampai dengan tanggal sebagaimana terlampir dalam data lampiran kepada PIHAK PERTAMA.";
            $uraianPoin3 = "PIHAK KEDUA bersedia tidak lagi mengulang perbuatan melanggar hukum yang sama dan atau yang serupa berupa penggunaan frekuensi radio tanpa Izin dan/atau penggunaan perangkat telekomunikasi tidak tersertifikasi oleh PIHAK PERTAMA.";
        }

        ob_start();
        ?>
        <div class="penertiban-doc-sheet bg-white p-4 <?= $isPrint ? 'printable-doc' : '' ?>" style="max-width: 760px; margin: 0 auto; color: #111827; font-family: Arial, Helvetica, sans-serif; font-size: 11pt; line-height: 1.4;">
            <?= renderKopSuratPenertibanHtml(true) ?>

            <div class="text-center my-2.5">
                <h6 class="fw-bold text-uppercase mb-0" style="text-decoration: underline; font-size: 13px; letter-spacing: 0.5px;">
                    BERITA ACARA KLARIFIKASI KESANGGUPAN PEMENUHAN<br>KETENTUAN PERATURAN PERUNDANG-UNDANGAN
                </h6>
                <div style="font-size: 12px; margin-top: 3px;">Nomor : <span class="font-monospace fw-bold"><?= htmlspecialchars($p['no_ba_kesanggupan']) ?></span></div>
            </div>

            <p style="text-align: justify; margin-bottom: 8px;">
                Pada Hari ini <strong><?= htmlspecialchars($p['hari_indo']) ?></strong> tanggal <strong><?= htmlspecialchars($p['tgl_indo_bilang']) ?></strong> bulan <strong><?= htmlspecialchars($p['bln_indo']) ?></strong> tahun <strong><?= htmlspecialchars($p['thn_indo_bilang']) ?></strong> bertempat di <strong><?= htmlspecialchars($p['location']) ?></strong>, yang bertanda tangan di bawah ini:
            </p>

            <!-- Pihak Pertama -->
            <table style="width: 100%; margin-left: 10px; margin-bottom: 6px; font-size: 12px;">
                <tr>
                    <td style="width: 160px; vertical-align: top;">Nama</td>
                    <td style="width: 10px; vertical-align: top;">:</td>
                    <td style="vertical-align: top; font-weight: bold;"><?= htmlspecialchars($p['pihak1']['nama']) ?></td>
                </tr>
                <tr>
                    <td style="vertical-align: top;">NIP / NIK</td>
                    <td style="vertical-align: top;">:</td>
                    <td style="vertical-align: top;"><?= htmlspecialchars($p['pihak1']['nip']) ?></td>
                </tr>
                <tr>
                    <td style="vertical-align: top;">Jenis Kelamin</td>
                    <td style="vertical-align: top;">:</td>
                    <td style="vertical-align: top;"><?= htmlspecialchars($p['pihak1']['jenis_kelamin']) ?></td>
                </tr>
                <tr>
                    <td style="vertical-align: top;">Agama</td>
                    <td style="vertical-align: top;">:</td>
                    <td style="vertical-align: top;"><?= htmlspecialchars($p['pihak1']['agama']) ?></td>
                </tr>
                <tr>
                    <td style="vertical-align: top;">Pekerjaan dan Jabatan</td>
                    <td style="vertical-align: top;">:</td>
                    <td style="vertical-align: top;"><?= htmlspecialchars($p['pihak1']['jabatan']) ?></td>
                </tr>
                <tr>
                    <td style="vertical-align: top;">Alamat</td>
                    <td style="vertical-align: top;">:</td>
                    <td style="vertical-align: top;"><?= htmlspecialchars($p['pihak1']['alamat']) ?></td>
                </tr>
            </table>
            <div style="margin-left: 10px; margin-bottom: 10px; font-size: 11.5px;">
                Bertindak untuk dan atas nama KA UPT Balai Monitor SFR dan ID Kelas I Samarinda yang selanjutnya disebut dengan <strong>PIHAK PERTAMA</strong>.
            </div>

            <!-- Pihak Kedua -->
            <table style="width: 100%; margin-left: 10px; margin-bottom: 6px; font-size: 12px;">
                <tr>
                    <td style="width: 160px; vertical-align: top;">Nama</td>
                    <td style="width: 10px; vertical-align: top;">:</td>
                    <td style="vertical-align: top; font-weight: bold;"><?= htmlspecialchars($p['pihak2']['nama']) ?></td>
                </tr>
                <tr>
                    <td style="vertical-align: top;">NIK</td>
                    <td style="vertical-align: top;">:</td>
                    <td style="vertical-align: top;"><?= htmlspecialchars($p['pihak2']['nik']) ?></td>
                </tr>
                <tr>
                    <td style="vertical-align: top;">Jenis Kelamin</td>
                    <td style="vertical-align: top;">:</td>
                    <td style="vertical-align: top;"><?= htmlspecialchars($p['pihak2']['jenis_kelamin']) ?></td>
                </tr>
                <tr>
                    <td style="vertical-align: top;">Agama</td>
                    <td style="vertical-align: top;">:</td>
                    <td style="vertical-align: top;"><?= htmlspecialchars($p['pihak2']['agama']) ?></td>
                </tr>
                <tr>
                    <td style="vertical-align: top;">Pekerjaan dan Jabatan</td>
                    <td style="vertical-align: top;">:</td>
                    <td style="vertical-align: top;"><?= htmlspecialchars($p['pihak2']['pekerjaan']) ?> / <?= htmlspecialchars($p['pihak2']['jabatan']) ?></td>
                </tr>
                <tr>
                    <td style="vertical-align: top;">Alamat</td>
                    <td style="vertical-align: top;">:</td>
                    <td style="vertical-align: top;"><?= htmlspecialchars($p['pihak2']['alamat']) ?></td>
                </tr>
                <tr>
                    <td style="vertical-align: top;">Bertindak atas nama</td>
                    <td style="vertical-align: top;">:</td>
                    <td style="vertical-align: top; font-weight: bold;"><?= htmlspecialchars($p['pihak2']['perusahaan']) ?></td>
                </tr>
            </table>
            <div style="margin-left: 10px; margin-bottom: 10px; font-size: 11.5px;">
                yang selanjutnya disebut dengan <strong>PIHAK KEDUA</strong>.
            </div>

            <p style="text-align: justify; margin-bottom: 8px;">
                Menindaklanjuti hasil pengawasan penggunaan Spektrum Frekuensi Radio pada tanggal <strong><?= $p['date_monitored_display'] ?></strong> di <strong><?= htmlspecialchars($p['location']) ?></strong> oleh Balai Monitor SFR dan ID Kelas I Samarinda, dengan ini secara sadar kami menyatakan bahwa:
            </p>

            <ol style="margin-left: 20px; margin-bottom: 16px; text-align: justify; line-height: 1.5;">
                <li class="mb-1.5"><?= $uraianPoin1 ?></li>
                <li class="mb-1.5">Atas pelanggaran sebagaimana dimaksud pada angka 1 (satu), PIHAK KEDUA bersedia dikenai sanksi administratif sesuai dengan ketentuan peraturan perundang-undangan yang berlaku.</li>
                <li class="mb-1.5"><?= $uraianPoin3 ?></li>
                <li class="mb-1.5">PIHAK KEDUA bersedia untuk tidak memperjual belikan, mengalihkan dan/atau tidak menyerahkan secara sukarela ke pihak manapun terhadap alat dan/atau perangkat telekomunikasi yang dilakukan tindakan penyegelan kepada PIHAK PERTAMA.</li>
                <li class="mb-1.5">
                    Dalam hal telah memiliki Izin Stasiun Radio (ISR) PIHAK KEDUA menyatakan sanggup kepada PIHAK PERTAMA untuk :
                    <div style="margin-left: 15px; margin-top: 3px;">
                        a. menggunakan spektrum frekuensi radio sesuai dengan Izin Stasiun Radio (ISR) dan sertifikat alat telekomunikasi dan/atau perangkat telekomunikasi.<br>
                        b. menggunakan spektrum frekuensi radio dimaksud sesuai dengan peruntukannya, sesuai dengan parameter teknis yang diatur dalam Izin Stasiun Radio (ISR), dan tidak menimbulkan gangguan spektrum frekuensi radio yang merugikan (harmful interference) kepada pemegang izin penggunaan spektrum frekuensi radio lainnya.
                    </div>
                </li>
            </ol>

            <p style="text-align: justify; text-indent: 32px; margin-bottom: 20px;">
                Demikian berita acara ini dibuat tanpa adanya paksaan, kekhilafan, dan benar sesuai dengan fakta di lapangan.
            </p>

            <!-- Tanda Tangan -->
            <table style="width: 100%; text-align: center; font-size: 11.5px;">
                <tr>
                    <td style="width: 50%; vertical-align: top;">
                        <div class="fw-bold">PIHAK PERTAMA</div>
                        <div style="font-size: 11px;">Balai Monitor Spektrum Frekuensi Radio dan<br>Infrastruktur Digital Kelas I Samarinda</div>
                        <div class="my-2 d-flex justify-content-center"><?= $qrPihak1 ?></div>
                        <div class="fw-bold" style="text-decoration: underline;"><?= htmlspecialchars($p['pihak1']['nama']) ?></div>
                    </td>
                    <td style="width: 50%; vertical-align: top;">
                        <div class="fw-bold">PIHAK KEDUA</div>
                        <div style="font-size: 11px;"><?= htmlspecialchars($p['pihak2']['perusahaan']) ?></div>
                        <div class="my-2 d-flex justify-content-center"><?= $qrPihak2 ?></div>
                        <div class="fw-bold" style="text-decoration: underline;"><?= htmlspecialchars($p['pihak2']['nama']) ?></div>
                    </td>
                </tr>
            </table>
        </div>
        <?php
        return ob_get_clean();
    }
}

/**
 * 6. Render Dokumen: BERITA ACARA SERAH TERIMA
 * Acuan: BA Serah Terima.docx
 */
if (!function_exists('renderBaSerahTerimaHtml')) {
    function renderBaSerahTerimaHtml($report, $isPrint = false, $override = []) {
        $p = getPenertibanData($report, $override);
        $qrPenerima = renderQrCodeSvg('VERIF-BA-SERAHTERIMA-TERIMA:' . $p['no_ba_serah_terima'] . '|' . $p['pihak1']['nama'], 65);
        $qrPenyerah = renderQrCodeSvg('VERIF-BA-SERAHTERIMA-SERAH:' . $p['no_ba_serah_terima'] . '|' . $p['pihak2']['nama'], 65);

        ob_start();
        ?>
        <div class="penertiban-doc-sheet bg-white p-4 <?= $isPrint ? 'printable-doc' : '' ?>" style="max-width: 760px; margin: 0 auto; color: #111827; font-family: Arial, Helvetica, sans-serif; font-size: 11pt; line-height: 1.4;">
            <?= renderKopSuratPenertibanHtml(true) ?>

            <div class="text-center my-3">
                <h6 class="fw-bold text-uppercase mb-0" style="text-decoration: underline; font-size: 14px; letter-spacing: 0.5px;">BERITA ACARA SERAH TERIMA</h6>
                <div style="font-size: 12px; margin-top: 3px;">Nomor : <span class="font-monospace fw-bold"><?= htmlspecialchars($p['no_ba_serah_terima']) ?></span></div>
            </div>

            <p style="text-align: justify; margin-bottom: 10px;">
                Yang bertandatangan di bawah ini:
            </p>

            <table style="width: 100%; margin-left: 15px; margin-bottom: 8px; font-size: 12.5px;">
                <tr>
                    <td style="width: 20px; vertical-align: top;">1.</td>
                    <td style="width: 100px; vertical-align: top;">Nama</td>
                    <td style="width: 10px; vertical-align: top;">:</td>
                    <td style="vertical-align: top; font-weight: bold;"><?= htmlspecialchars($p['pihak1']['nama']) ?></td>
                </tr>
                <tr>
                    <td></td>
                    <td style="vertical-align: top;">NIP / NIK</td>
                    <td style="vertical-align: top;">:</td>
                    <td style="vertical-align: top;"><?= htmlspecialchars($p['pihak1']['nip']) ?></td>
                </tr>
                <tr>
                    <td></td>
                    <td style="vertical-align: top;">Jabatan</td>
                    <td style="vertical-align: top;">:</td>
                    <td style="vertical-align: top;"><?= htmlspecialchars($p['pihak1']['jabatan']) ?></td>
                </tr>
            </table>
            <div style="margin-left: 25px; margin-bottom: 12px;">
                Bertindak untuk dan atas nama KA UPT Balai Monitor Spektrum Frekuensi Radio dan Infrastruktur Digital Kelas I Samarinda yang selanjutnya disebut dengan <strong>PIHAK PERTAMA</strong>.
            </div>

            <table style="width: 100%; margin-left: 15px; margin-bottom: 8px; font-size: 12.5px;">
                <tr>
                    <td style="width: 20px; vertical-align: top;">2.</td>
                    <td style="width: 100px; vertical-align: top;">Nama</td>
                    <td style="width: 10px; vertical-align: top;">:</td>
                    <td style="vertical-align: top; font-weight: bold;"><?= htmlspecialchars($p['pihak2']['nama']) ?></td>
                </tr>
                <tr>
                    <td></td>
                    <td style="vertical-align: top;">NIK</td>
                    <td style="vertical-align: top;">:</td>
                    <td style="vertical-align: top;"><?= htmlspecialchars($p['pihak2']['nik']) ?></td>
                </tr>
                <tr>
                    <td></td>
                    <td style="vertical-align: top;">Alamat</td>
                    <td style="vertical-align: top;">:</td>
                    <td style="vertical-align: top;"><?= htmlspecialchars($p['pihak2']['alamat']) ?></td>
                </tr>
                <tr>
                    <td></td>
                    <td style="vertical-align: top;">Atas Nama</td>
                    <td style="vertical-align: top;">:</td>
                    <td style="vertical-align: top; font-weight: bold;"><?= htmlspecialchars($p['pihak2']['perusahaan']) ?></td>
                </tr>
            </table>
            <div style="margin-left: 25px; margin-bottom: 14px;">
                yang selanjutnya disebut dengan <strong>PIHAK KEDUA</strong>.
            </div>

            <p style="text-align: justify; margin-bottom: 8px;">
                PIHAK KEDUA menyerahkan alat telekomunikasi dan/atau perangkat telekomunikasi kepada PIHAK PERTAMA berupa:
            </p>

            <table class="table table-bordered border-dark mb-3" style="font-size: 12px; width: 100%;">
                <thead class="bg-light text-center">
                    <tr>
                        <th style="width: 35px; padding: 5px;">No</th>
                        <th style="padding: 5px;">Jenis Perangkat & Merk / Type</th>
                        <th style="padding: 5px; width: 160px;">Frekuensi / Serial Number</th>
                        <th style="padding: 5px; width: 80px;">Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($p['perangkat_list'] as $idx => $brg): ?>
                        <tr>
                            <td class="text-center" style="padding: 5px;"><?= $idx + 1 ?></td>
                            <td style="padding: 5px 8px;">
                                <strong><?= htmlspecialchars($brg['jenis'] ?? '-') ?></strong><br>
                                Merk / Tipe: <?= htmlspecialchars($brg['merk_type'] ?? '-') ?>
                            </td>
                            <td class="text-center" style="padding: 5px 8px; font-family: monospace;">
                                <?= htmlspecialchars($brg['frekuensi'] ?? '-') ?><br>
                                <span class="text-muted fs-11">S/N: <?= htmlspecialchars($brg['serial_number'] ?? '-') ?></span>
                            </td>
                            <td class="text-center" style="padding: 5px;">1 Unit</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <!-- Klausul Pemusnahan 30 Hari -->
            <p style="text-align: justify; text-indent: 32px; margin-bottom: 16px; line-height: 1.55;">
                Dalam hal PIHAK KEDUA tidak dapat memenuhi kewajiban yang dipersyaratkan oleh PIHAK PERTAMA terkait dengan pemenuhan ketentuan peraturan perundang-undangan sampai dengan batas waktu yang telah ditetapkan oleh PIHAK PERTAMA selama <strong><?= (int)$p['tenggat_hari'] ?> (Tiga Puluh) Hari</strong>, maka PIHAK KEDUA memberi kuasa kepada PIHAK PERTAMA untuk <strong>memusnahkan alat telekomunikasi dan/atau perangkat telekomunikasi</strong> sebagaimana dimaksud di atas tanpa ada kompensasi dalam bentuk apapun kepada PIHAK PERTAMA.
            </p>

            <p style="text-align: justify; text-indent: 32px; margin-bottom: 24px;">
                Demikian Berita Acara Penyerahan Alat Telekomunikasi dan/atau Perangkat Telekomunikasi ini dibuat dengan penuh kesadaran untuk dipertanggungjawabkan bersama.
            </p>

            <!-- Tanda Tangan -->
            <table style="width: 100%; text-align: center; font-size: 12px;">
                <tr>
                    <td style="width: 50%; vertical-align: top;">
                        <div class="fw-bold">Pihak Pertama,</div>
                        <div>Yang Menerima,</div>
                        <div class="my-2 d-flex justify-content-center"><?= $qrPenerima ?></div>
                        <div class="fw-bold" style="text-decoration: underline;"><?= htmlspecialchars($p['pihak1']['nama']) ?></div>
                        <div style="font-size: 11px;">NIP. <?= htmlspecialchars($p['pihak1']['nip']) ?></div>
                    </td>
                    <td style="width: 50%; vertical-align: top;">
                        <div><?= htmlspecialchars($p['location']) ?>, <?= formatIndonesianDate($p['tgl_ba_serah_terima']) ?></div>
                        <div class="fw-bold">Pihak Kedua,</div>
                        <div>Yang Menyerahkan,</div>
                        <div class="my-2 d-flex justify-content-center"><?= $qrPenyerah ?></div>
                        <div class="fw-bold" style="text-decoration: underline;"><?= htmlspecialchars($p['pihak2']['nama']) ?></div>
                        <div style="font-size: 11px;">NIK. <?= htmlspecialchars($p['pihak2']['nik']) ?></div>
                    </td>
                </tr>
            </table>
        </div>
        <?php
        return ob_get_clean();
    }
}

/**
 * 7. Render Dokumen: BERITA ACARA PEMERIKSAAN ALAT TELEKOMUNIKASI DAN/ATAU PERANGKAT TELEKOMUNIKASI
 * Acuan: Format BA APT (Contoh).docx
 */
if (!function_exists('renderBaPemeriksaanAptHtml')) {
    function renderBaPemeriksaanAptHtml($report, $isPrint = false, $override = []) {
        $p = getPenertibanData($report, $override);
        $qrPihak1 = renderQrCodeSvg('VERIF-BA-PEMERIKSAAN-APT-P1:' . $p['no_ba_pemeriksaan_apt'] . '|' . $p['pihak1']['nama'], 65);
        $qrPihak2 = renderQrCodeSvg('VERIF-BA-PEMERIKSAAN-APT-P2:' . $p['no_ba_pemeriksaan_apt'] . '|' . $p['pihak2']['nama'], 65);

        ob_start();
        ?>
        <div class="penertiban-doc-sheet bg-white p-4 <?= $isPrint ? 'printable-doc' : '' ?>" style="max-width: 760px; margin: 0 auto; color: #111827; font-family: Arial, Helvetica, sans-serif; font-size: 11pt; line-height: 1.4;">
            <?= renderKopSuratPenertibanHtml(true) ?>

            <div class="text-center my-3">
                <h6 class="fw-bold text-uppercase mb-0" style="text-decoration: underline; font-size: 13.5px; letter-spacing: 0.5px;">
                    BERITA ACARA PEMERIKSAAN ALAT TELEKOMUNIKASI DAN/ATAU PERANGKAT TELEKOMUNIKASI
                </h6>
                <div style="font-size: 12px; margin-top: 3px;">
                    Nomor : <span class="font-monospace fw-bold"><?= htmlspecialchars($p['no_ba_pemeriksaan_apt']) ?></span>
                </div>
            </div>

            <p style="margin-bottom: 4px; font-weight: bold;">Berdasarkan :</p>
            <ol style="margin-left: 20px; margin-bottom: 12px; padding-left: 0; line-height: 1.45; text-align: justify; font-size: 12px;">
                <li style="margin-bottom: 3px;">Undang-Undang Nomor 36 Tahun 1999 tentang Telekomunikasi;</li>
                <li style="margin-bottom: 3px;">Undang-Undang Nomor 6 Tahun 2023 Tentang Penetapan Peraturan Pemerintah Pengganti Undang-Undang Nomor 2 Tahun 2022 Tentang Cipta Kerja Menjadi Undang-Undang;</li>
                <li style="margin-bottom: 3px;">Peraturan Pemerintah Nomor 28 Tahun 2025 tentang Penyelenggaraan Perizinan Berusaha Berbasis Resiko;</li>
                <li style="margin-bottom: 3px;">Peraturan Pemerintah Nomor 46 Tahun 2021 tentang Pos, Telekomunikasi, dan Penyiaran;</li>
                <li style="margin-bottom: 3px;">Peraturan Pemerintah Nomor 43 Tahun 2023 tentang Jenis dan Tarif Atas Jenis Penerimaan Negara Bukan Pajak yang Berlaku pada Kementerian Komunikasi dan Informatika;</li>
                <li style="margin-bottom: 3px;">Peraturan Menteri Komunikasi dan Informatika Nomor 3 Tahun 2024 tentang Sertifikasi Alat Telekomunikasi dan/atau Perangkat Telekomunikasi;</li>
                <li style="margin-bottom: 3px;">Peraturan Menteri Komunikasi dan Informatika Nomor 9 Tahun 2023 tentang Petunjuk Pelaksanaan Penetapan Tarif Atas Jenis Penerimaan Negara Bukan Pajak yang Berlaku Pada Sektor Sumber Daya dan Perangkat Pos dan Informatika;</li>
                <li style="margin-bottom: 3px;">Peraturan Direktur Jenderal Sumber Daya dan Perangkat Pos dan Informatika Nomor 03 Tahun 2024 tentang Tata Cara Pembinaan, Pengawasan, Dan Pengenaan Sanksi Terhadap Pelanggaran Penggunaan Spektrum Frekuensi Radio, dan Alat Telekomunikasi Dan/Atau Perangkat Telekomunikasi;</li>
                <li style="margin-bottom: 3px;">Surat Tugas Kepala Balai Monitor Spektrum Frekuensi Radio Nomor: <strong><?= htmlspecialchars($p['spt_number']) ?></strong></li>
            </ol>

            <p style="text-align: justify; margin-bottom: 8px;">
                Pada hari ini, <strong><?= htmlspecialchars($p['hari_indo']) ?></strong> tanggal <strong><?= htmlspecialchars($p['tgl_indo_bilang']) ?></strong> bulan <strong><?= htmlspecialchars($p['bln_indo']) ?></strong> tahun <strong><?= htmlspecialchars($p['thn_indo_bilang']) ?></strong> bertempat di <strong><?= htmlspecialchars($p['location']) ?></strong> dengan ini telah dilaksanakan pemeriksaan alat telekomunikasi dan/atau perangkat telekomunikasi antara:
            </p>

            <table style="width: 100%; margin-left: 15px; margin-bottom: 4px; font-size: 12.5px;">
                <tr>
                    <td style="width: 90px; vertical-align: top;">Nama</td>
                    <td style="width: 10px; vertical-align: top;">:</td>
                    <td style="vertical-align: top; font-weight: bold;"><?= htmlspecialchars($p['pihak1']['nama']) ?></td>
                </tr>
                <tr>
                    <td style="vertical-align: top;">Jabatan</td>
                    <td style="vertical-align: top;">:</td>
                    <td style="vertical-align: top;"><?= htmlspecialchars($p['pihak1']['jabatan']) ?></td>
                </tr>
            </table>
            <div style="margin-left: 15px; margin-bottom: 8px;">
                Dalam hal ini bertindak untuk dan atas nama Balai Monitor SFR Kelas I Samarinda untuk selanjutnya dalam Berita Acara disebut sebagai <strong>PIHAK PERTAMA</strong>
            </div>

            <div style="margin-left: 15px; margin-bottom: 6px; font-style: italic;">dengan</div>

            <table style="width: 100%; margin-left: 15px; margin-bottom: 4px; font-size: 12.5px;">
                <tr>
                    <td style="width: 90px; vertical-align: top;">Nama</td>
                    <td style="width: 10px; vertical-align: top;">:</td>
                    <td style="vertical-align: top; font-weight: bold;"><?= htmlspecialchars($p['pihak2']['nama']) ?></td>
                </tr>
                <tr>
                    <td style="vertical-align: top;">Jabatan</td>
                    <td style="vertical-align: top;">:</td>
                    <td style="vertical-align: top;"><?= htmlspecialchars($p['pihak2']['jabatan']) ?></td>
                </tr>
            </table>
            <div style="margin-left: 15px; margin-bottom: 10px;">
                Dalam hal ini bertindak untuk dan atas nama <strong><?= htmlspecialchars($p['pihak2']['perusahaan']) ?></strong>, untuk selanjutnya dalam Berita Acara disebut sebagai <strong>PIHAK KEDUA</strong>.
            </div>

            <p style="text-align: justify; margin-bottom: 8px;">
                <strong>PIHAK PERTAMA</strong> dan <strong>PIHAK KEDUA</strong> secara bersama-sama selanjutnya disebut <strong>PARA PIHAK</strong>,
            </p>

            <p style="text-align: justify; margin-bottom: 6px;">
                Hasil pemeriksaan alat telekomunikasi dan/atau perangkat telekomunikasi sebagai berikut:
            </p>

            <ol style="margin-left: 20px; margin-bottom: 12px; padding-left: 0; line-height: 1.5; text-align: justify;">
                <li style="margin-bottom: 6px;">PARA PIHAK telah melakukan kegiatan pemeriksaan alat telekomunikasi dan/atau perangkat telekomunikasi milik PIHAK KEDUA;</li>
                <li style="margin-bottom: 6px;">
                    PIHAK KEDUA mengakui data hasil pemeriksaan alat telekomunikasi dan/atau perangkat telekomunikasi sebagaimana dimaksud pada angka 1, dengan rincian sebagai berikut:
                    <div class="my-2">
                        <table class="table table-bordered border-dark text-center mb-1" style="font-size: 12px; max-width: 480px; margin: 8px auto;">
                            <thead class="bg-light">
                                <tr>
                                    <th colspan="3" class="text-uppercase py-1 fw-bold">HASIL PEMERIKSAAN</th>
                                </tr>
                                <tr>
                                    <th style="width: 33%;" class="py-1">BERSERTIFIKAT</th>
                                    <th style="width: 33%;" class="py-1">TIDAK BERSERTIFIKAT</th>
                                    <th style="width: 34%;" class="py-1">TOTAL</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr class="fw-bold font-monospace fs-13">
                                    <td class="py-2 text-success"><?= $p['count_bersertifikat'] ?></td>
                                    <td class="py-2 text-danger"><?= $p['count_tidak_bersertifikat'] ?></td>
                                    <td class="py-2 text-primary"><?= $p['total_apt_devices'] ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </li>
                <li style="margin-bottom: 6px;">Hasil pemeriksaan alat telekomunikasi dan/atau perangkat telekomunikasi selengkapnya terlampir.</li>
                <li style="margin-bottom: 6px;">PIHAK KEDUA menyatakan kepada PIHAK PERTAMA bahwa data yang disampaikan adalah data yang sebenar-benarnya.</li>
                <li style="margin-bottom: 6px;">PIHAK KEDUA wajib menindaklanjuti temuan pelanggaran sesuai dengan ketentuan yang berlaku dan apabila PIHAK KEDUA telah menindaklanjuti hasil temuan pelanggaran dimaksud maka PIHAK KEDUA wajib melaporkan kepada PIHAK PERTAMA.</li>
                <li style="margin-bottom: 6px;">PIHAK KEDUA bersedia memberikan informasi tambahan kepada PIHAK PERTAMA jika diperlukan.</li>
            </ol>

            <p style="text-align: justify; text-indent: 32px; margin-bottom: 14px;">
                Demikian risalah hasil pemeriksaan alat telekomunikasi dan/atau perangkat telekomunikasi ini dibuat oleh PARA PIHAK untuk dipergunakan sebagaimana mestinya, kemudian ditutup di <?= htmlspecialchars($p['location']) ?> pada hari dan tanggal tersebut diatas.
            </p>

            <div class="text-end mb-2" style="font-size: 12.5px;"><?= htmlspecialchars($p['location']) ?>, <?= formatIndonesianDate($p['tgl_ba_pemeriksaan_apt']) ?></div>

            <table style="width: 100%; text-align: center; font-size: 12px; margin-bottom: 18px;">
                <tr>
                    <td style="width: 50%; vertical-align: top;">
                        <div class="fw-bold">PIHAK KEDUA</div>
                        <div class="my-2 d-flex justify-content-center"><?= $qrPihak2 ?></div>
                        <div class="fw-bold" style="text-decoration: underline;"><?= htmlspecialchars($p['pihak2']['nama']) ?></div>
                    </td>
                    <td style="width: 50%; vertical-align: top;">
                        <div class="fw-bold">PIHAK PERTAMA</div>
                        <div class="my-2 d-flex justify-content-center"><?= $qrPihak1 ?></div>
                        <div class="fw-bold" style="text-decoration: underline;"><?= htmlspecialchars($p['pihak1']['nama']) ?></div>
                    </td>
                </tr>
            </table>

            <!-- Saksi-saksi -->
            <div class="fw-bold mb-1" style="font-size: 12px;">Saksi-saksi:</div>
            <table class="table table-bordered border-dark mb-4" style="font-size: 11.5px; width: 100%;">
                <thead class="bg-light text-center">
                    <tr>
                        <th style="width: 35px; padding: 4px;">No</th>
                        <th style="padding: 4px;">Nama</th>
                        <th style="padding: 4px; width: 220px;">Instansi</th>
                        <th style="padding: 4px; width: 140px;">Tanda Tangan</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="text-center" style="padding: 4px;">1</td>
                        <td style="padding: 4px 8px; font-weight: 600;"><?= htmlspecialchars($p['saksi1']['nama']) ?></td>
                        <td style="padding: 4px 8px;">Balmon SFR Kelas I Samarinda</td>
                        <td class="text-center font-monospace" style="padding: 4px; font-size: 10px; color: #4b5563;">[TTE Terverifikasi]</td>
                    </tr>
                    <tr>
                        <td class="text-center" style="padding: 4px;">2</td>
                        <td style="padding: 4px 8px; font-weight: 600;"><?= htmlspecialchars($p['saksi2']['nama']) ?></td>
                        <td style="padding: 4px 8px;">Balmon SFR Kelas I Samarinda</td>
                        <td class="text-center font-monospace" style="padding: 4px; font-size: 10px; color: #4b5563;">[TTE Terverifikasi]</td>
                    </tr>
                    <tr>
                        <td class="text-center" style="padding: 4px;">3</td>
                        <td style="padding: 4px 8px; font-weight: 600;"><?= htmlspecialchars($p['saksi3']['nama']) ?></td>
                        <td style="padding: 4px 8px;">Balmon SFR Kelas I Samarinda</td>
                        <td class="text-center font-monospace" style="padding: 4px; font-size: 10px; color: #4b5563;">[TTE Terverifikasi]</td>
                    </tr>
                </tbody>
            </table>

            <!-- Page Break for Lampiran -->
            <div class="page-break" style="page-break-after: always; break-after: page; margin-top: 25px; border-top: 1px dashed #cbd5e1; padding-top: 25px;"></div>

            <!-- LAMPIRAN -->
            <div class="text-center mb-3">
                <div class="fw-bold" style="font-size: 13px;">LAMPIRAN</div>
                <div class="fw-bold text-uppercase" style="font-size: 13px; text-decoration: underline;">DATA HASIL PEMERIKSAAN ALAT DAN/ATAU PERANGKAT TELEKOMUNIKASI</div>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered border-dark mb-2" style="font-size: 11px; width: 100%; border-collapse: collapse;">
                    <thead class="bg-light text-center" style="vertical-align: middle;">
                        <tr>
                            <th rowspan="2" style="width: 25px; padding: 4px;">NO</th>
                            <th rowspan="2" style="padding: 4px;">PEMILIK / PENJUAL</th>
                            <th rowspan="2" style="padding: 4px;">NAMA PERANGKAT</th>
                            <th rowspan="2" style="padding: 4px;">MERK</th>
                            <th rowspan="2" style="padding: 4px;">MODEL / TIPE</th>
                            <th rowspan="2" style="padding: 4px;">NEGARA PEMBUAT</th>
                            <th colspan="4" style="padding: 4px;">HASIL PEMERIKSAAN</th>
                            <th rowspan="2" style="padding: 4px;">PERAKIT / DISTRIBUTOR / IMPORTIR **</th>
                        </tr>
                        <tr>
                            <th style="padding: 3px; width: 65px;">SERTIFIKAT*</th>
                            <th style="padding: 3px; width: 110px;">NOMOR SERTIFIKAT</th>
                            <th style="padding: 3px; width: 55px;">QR CODE*</th>
                            <th style="padding: 3px; width: 55px;">LABEL*</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($p['apt_devices'] as $i => $dev): 
                            $isCert = strtolower(trim($dev['sertifikat'] ?? '')) === 'ada' || strtolower(trim($dev['sertifikat'] ?? '')) === 'ya';
                        ?>
                            <tr>
                                <td class="text-center" style="padding: 4px;"><?= $i + 1 ?></td>
                                <td style="padding: 4px;"><?= htmlspecialchars($dev['pemilik'] ?? $p['pihak2']['perusahaan']) ?></td>
                                <td style="padding: 4px;"><?= htmlspecialchars($dev['nama_perangkat'] ?? '-') ?></td>
                                <td style="padding: 4px; font-weight: 600;"><?= htmlspecialchars($dev['merk'] ?? '-') ?></td>
                                <td style="padding: 4px;"><?= htmlspecialchars($dev['tipe'] ?? '-') ?></td>
                                <td class="text-center" style="padding: 4px;"><?= htmlspecialchars($dev['negara_pembuat'] ?? '-') ?></td>
                                <td class="text-center fw-bold <?= $isCert ? 'text-success' : 'text-danger' ?>" style="padding: 4px;">
                                    <?= htmlspecialchars($dev['sertifikat'] ?? 'Tidak') ?>
                                </td>
                                <td class="text-center font-monospace" style="padding: 4px;">
                                    <?= htmlspecialchars($dev['nomor_sertifikat'] ?? '-') ?>
                                </td>
                                <td class="text-center" style="padding: 4px;"><?= htmlspecialchars($dev['qr_code'] ?? 'Ada') ?></td>
                                <td class="text-center" style="padding: 4px;"><?= htmlspecialchars($dev['label'] ?? 'Ada') ?></td>
                                <td style="padding: 4px; font-size: 10px;"><?= htmlspecialchars($dev['distributor'] ?? '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div style="font-size: 10.5px; font-style: italic; margin-bottom: 20px;">
                * Diisi: Ada / Tidak<br>
                ** Diisi bila ada keterangan
            </div>

            <!-- Signatures Lampiran -->
            <table style="width: 100%; text-align: center; font-size: 11.5px;">
                <tr>
                    <td style="width: 50%; vertical-align: top;">
                        <div class="fw-bold">PETUGAS UPT</div>
                        <div class="fw-bold">BALAI MONITOR SFR KELAS I SAMARINDA</div>
                        <div style="font-size: 11px;">DITJEN INFRASTRUKTUR DIGITAL</div>
                        <div class="my-2 d-flex justify-content-center"><?= $qrPihak1 ?></div>
                        <div class="fw-bold" style="text-decoration: underline;"><?= htmlspecialchars($p['pihak1']['nama']) ?></div>
                    </td>
                    <td style="width: 50%; vertical-align: top;">
                        <div class="fw-bold">PEMILIK / PENANGGUNGJAWAB</div>
                        <div style="font-size: 11px;"><?= htmlspecialchars($p['pihak2']['perusahaan']) ?></div>
                        <div class="my-2 d-flex justify-content-center"><?= $qrPihak2 ?></div>
                        <div class="fw-bold" style="text-decoration: underline;"><?= htmlspecialchars($p['pihak2']['nama']) ?></div>
                    </td>
                </tr>
            </table>
        </div>
        <?php
        return ob_get_clean();
    }
}

/**
 * 8. Render All Penertiban Documents (Bundle for Printing)
 */
if (!function_exists('renderAllPenertibanDocsHtml')) {
    function renderAllPenertibanDocsHtml($report, $override = []) {
        $p = getPenertibanData($report, $override);
        $isApt = ((int)($report['category_id'] ?? 7) === 8);
        ob_start();
        ?>
        <div class="penertiban-bundle-wrap">
            <?php if ($isApt): ?>
                <!-- Dokumen 1: BA Pemeriksaan APT (Contoh Resmi Ditjen Komdigi) -->
                <div class="penertiban-doc-page mb-4">
                    <?= renderBaPemeriksaanAptHtml($report, true, $override) ?>
                </div>
                <div class="page-break" style="page-break-after: always; break-after: page;"></div>

                <!-- Dokumen 2: Surat Teguran (Kabalmon) -->
                <div class="penertiban-doc-page mb-4">
                    <?= renderSuratTeguranHtml($report, true, $override) ?>
                </div>
                <div class="page-break" style="page-break-after: always; break-after: page;"></div>

                <!-- Dokumen 3: BA Penyegelan -->
                <div class="penertiban-doc-page mb-4">
                    <?= renderBaPenyegelanHtml($report, true, $override) ?>
                </div>
                <div class="page-break" style="page-break-after: always; break-after: page;"></div>

                <!-- Dokumen 4: BA Serah Terima -->
                <div class="penertiban-doc-page mb-4">
                    <?= renderBaSerahTerimaHtml($report, true, $override) ?>
                </div>
                <div class="page-break" style="page-break-after: always; break-after: page;"></div>

                <!-- Dokumen 5: BA Kesanggupan UU -->
                <div class="penertiban-doc-page mb-4">
                    <?= renderBaKesanggupanUuHtml($report, true, $override) ?>
                </div>
                <div class="page-break" style="page-break-after: always; break-after: page;"></div>

                <!-- Dokumen 6: Undangan Klarifikasi -->
                <div class="penertiban-doc-page">
                    <?= renderSuratUndanganKlarifikasiHtml($report, true, $override) ?>
                </div>
            <?php else: ?>
                <!-- Dokumen 1: Undangan Klarifikasi -->
                <div class="penertiban-doc-page mb-4">
                    <?= renderSuratUndanganKlarifikasiHtml($report, true, $override) ?>
                </div>
                <div class="page-break" style="page-break-after: always; break-after: page;"></div>

                <!-- Dokumen 2: Surat Teguran -->
                <div class="penertiban-doc-page mb-4">
                    <?= renderSuratTeguranHtml($report, true, $override) ?>
                </div>
                <div class="page-break" style="page-break-after: always; break-after: page;"></div>

                <!-- Dokumen 3: BA Penghentian -->
                <div class="penertiban-doc-page mb-4">
                    <?= renderBaPenghentianHtml($report, true, $override) ?>
                </div>
                <div class="page-break" style="page-break-after: always; break-after: page;"></div>

                <!-- Dokumen 4: BA Penyegelan -->
                <div class="penertiban-doc-page mb-4">
                    <?= renderBaPenyegelanHtml($report, true, $override) ?>
                </div>
                <div class="page-break" style="page-break-after: always; break-after: page;"></div>

                <!-- Dokumen 5: BA Kesanggupan UU -->
                <div class="penertiban-doc-page mb-4">
                    <?= renderBaKesanggupanUuHtml($report, true, $override) ?>
                </div>
                <div class="page-break" style="page-break-after: always; break-after: page;"></div>

                <!-- Dokumen 6: BA Serah Terima -->
                <div class="penertiban-doc-page">
                    <?= renderBaSerahTerimaHtml($report, true, $override) ?>
                </div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }
}
