<?php
require_once __DIR__ . '/../config/database.php';

$db = getDbConnection();

// Clear existing seeded reports
$db->exec("DELETE FROM sfr_reports_generated WHERE id IN (1, 2)");

// -------------------------------------------------------------
// REPORT 1: Laporan Kegiatan Monitoring Stasiun Bergerak di Kota Samarinda Bulan Agustus 2026 (SPT 120)
// -------------------------------------------------------------
$report1_content = [
    "dasar_pelaksanaan" => "Surat Perintah Tugas (SPT) Kepala Balai Monitor Spektrum Frekuensi Radio dan Infrastruktur Digital Kelas I Samarinda Nomor: 120/BALMON.64/KP.01.06/08/2026 tanggal 18 Agustus 2026 tentang Pelaksanaan Monitoring Spektrum Frekuensi Radio Stasiun Bergerak di Wilayah Kota Samarinda.",
    "maksud_tujuan" => "1. Melaksanakan pengawasan dan pengendalian spektrum frekuensi radio di wilayah Kota Samarinda guna menjamin tertib penggunaan frekuensi radio.\n2. Melakukan observasi dan pengukuran parameter teknis terhadap seluruh stasiun radio pada 15 pita frekuensi prioritas nasional.\n3. Mengidentifikasi legalitas izin stasiun radio (ISR) serta mendeteksi potensi interferensi atau penggunaan frekuensi tanpa izin (ilegal).\n4. Menyusun bahan evaluasi dan tindak lanjut penertiban spektrum frekuensi radio.",
    "ruang_lingkup" => "Pengamatan spektrum frekuensi radio dinas siaran radio (FM), televisi siaran digital (DVB-T2), dinas bergerak darat (komrad swasta/pemerintah), seluler downlink (800, 900, 1800, 2100, 2300 MHz), dan dinas keselamatan penerbangan/maritim di wilayah Kecamatan Samarinda Ulu dan sekitarnya.",
    "metode_pelaksanaan" => "Monitoring stasiun bergerak (Mobile Unit Monitoring Frekuensi / MUMF) serta pengukuran jinjing (portable receiver) dengan orientasi omnidirectional dan directional antenna. Data hasil observasi diverifikasi langsung terhadap database SIMS / New ROL Ditjen SDPPI.",
    "personel" => [
        ["nama" => "Taman Dwi Wijayanti", "nip" => "19850412 200912 2 003", "jabatan" => "Pengendali Frekuensi Radio Ahli Muda / Petugas Monitor"],
        ["nama" => "Fathul Mufiidah", "nip" => "19920815 201801 2 002", "jabatan" => "Pengendali Frekuensi Radio Ahli Pertama / Petugas Monitor"],
        ["nama" => "Rendy Tri Atmadja", "nip" => "19900320 201503 1 004", "jabatan" => "Teknisi Siaran / Operator MUMF"],
        ["nama" => "Sri Sukisno", "nip" => "19780614 200604 1 008", "jabatan" => "Pengendali Frekuensi Radio Ahli Muda / Petugas Identifikasi & Rekapitulasi"]
    ],
    "peralatan" => [
        "Mobil Unit Monitoring Frekuensi (MUMF) Balmon Samarinda No. Pol KT-1048-MZ",
        "Receiver Monitoring Jinjing Rohde & Schwarz PR100 / PR200 (9 kHz - 7.5 GHz)",
        "Antena Directional Handheld HE400 & Antena Mobil Omnidirectional",
        "Spectrum Analyzer Anritsu MS2090A Field Master Pro",
        "Perangkat Laptop Analis New ROL & GPS Receiver Garmin Montana"
    ],
    "hasil_monitoring" => "Berdasarkan hasil monitoring bergerak yang dilaksanakan pada tanggal 19 s.d 22 Agustus 2026 di titik ukur Teluk Lerong Ilir, Kecamatan Samarinda Ulu, Kota Samarinda (Lat: -0.50066667, Long: 117.1333611), telah diobservasi dan diidentifikasi sebanyak 97 stasiun/kanal frekuensi radio yang mencakup 15 pita frekuensi prioritas nasional. Rincian legalitas menunjukkan bahwa 93 stasiun berstatus BERIZIN dan aktif beroperasi sesuai parameter teknis, 4 kanal berstatus CLEAR (noise floor/tidak terdapat emisi ilegal), dan 0 stasiun tidak berizin. Seluruh 15 pita frekuensi prioritas telah terpenuhi 100%.",
    "kesimpulan_saran" => "1. Pemanfaatan spektrum frekuensi radio di wilayah Kota Samarinda secara umum berada dalam kondisi tertib dan teratur dengan tingkat kepatuhan legalitas mencapai 100% pada kanal yang teridentifikasi.\n2. Tidak ditemukan indikasi interferensi yang membahayakan pada pita penerbangan VHF (108 - 137 MHz) maupun dinas keselamatan maritim.\n3. Disarankan untuk tetap melaksanakan monitoring rutin berkala guna mengantisipasi kemunculan pemancar ilegal baru pasca peralihan siaran digital dan ekspansi jaringan seluler di Kalimantan Timur.",
    "rekap_15_pita" => [
        ["no" => 1, "band" => "1. Radio FM, DRM (87 – 108 MHz)", "berizin" => 20, "clear" => 0, "intl" => 0, "unknown" => 0, "offair" => 0, "total" => 20],
        ["no" => 2, "band" => "2. Penerbangan VHF (108 – 137 MHz)", "berizin" => 1, "clear" => 0, "intl" => 0, "unknown" => 0, "offair" => 0, "total" => 1],
        ["no" => 3, "band" => "3. Komrad VHF, Instansi Pemerintah / Swasta, Maritim VHF (137 – 174 MHz)", "berizin" => 17, "clear" => 0, "intl" => 0, "unknown" => 0, "offair" => 0, "total" => 17],
        ["no" => 4, "band" => "4. DRM, DAB (174 – 230 MHz)", "berizin" => 0, "clear" => 1, "intl" => 0, "unknown" => 0, "offair" => 0, "total" => 1],
        ["no" => 5, "band" => "5. Tetap, Bergerak, Marabahaya (300 – 430 MHz)", "berizin" => 28, "clear" => 0, "intl" => 0, "unknown" => 0, "offair" => 0, "total" => 28],
        ["no" => 6, "band" => "6. Komrad UHF (430 – 460 MHz)", "berizin" => 2, "clear" => 0, "intl" => 0, "unknown" => 0, "offair" => 0, "total" => 2],
        ["no" => 7, "band" => "7. Tetap, Bergerak (460 – 470 MHz)", "berizin" => 0, "clear" => 1, "intl" => 0, "unknown" => 0, "offair" => 0, "total" => 1],
        ["no" => 8, "band" => "8. Televisi UHF, IMT (478 – 806 MHz)", "berizin" => 5, "clear" => 0, "intl" => 0, "unknown" => 0, "offair" => 0, "total" => 5],
        ["no" => 9, "band" => "9. Trunking, Downlink Selular 800 (806 – 880 MHz)", "berizin" => 1, "clear" => 0, "intl" => 0, "unknown" => 0, "offair" => 0, "total" => 1],
        ["no" => 10, "band" => "10. Downlink Seluler 900 (925 – 960 MHz)", "berizin" => 4, "clear" => 0, "intl" => 0, "unknown" => 0, "offair" => 0, "total" => 4],
        ["no" => 11, "band" => "11. IMT (1427 – 1518 MHz)", "berizin" => 0, "clear" => 1, "intl" => 0, "unknown" => 0, "offair" => 0, "total" => 1],
        ["no" => 12, "band" => "12. Downlink Seluler 1800 (1805 – 1880 MHz)", "berizin" => 6, "clear" => 0, "intl" => 0, "unknown" => 0, "offair" => 0, "total" => 6],
        ["no" => 13, "band" => "13. Downlink Seluler 2100 (2110 – 2170 MHz)", "berizin" => 4, "clear" => 0, "intl" => 0, "unknown" => 0, "offair" => 0, "total" => 4],
        ["no" => 14, "band" => "14. IMT (2170 – 2200 MHz)", "berizin" => 0, "clear" => 1, "intl" => 0, "unknown" => 0, "offair" => 0, "total" => 1],
        ["no" => 15, "band" => "15. Selular, Broadband 2.3 GHz (2300 – 2400 MHz)", "berizin" => 5, "clear" => 0, "intl" => 0, "unknown" => 0, "offair" => 0, "total" => 5]
    ],
    "rekap_pembuat" => "Sri Sukisno",
    "identifikasi_petugas" => "Sri Sukisno",
    "monitoring_petugas" => ["Taman Dwi Wijayanti", "Fathul Mufiidah", "Rendy Tri Atmadja"]
];

$disposition1 = [
    "index" => "BIASA",
    "agenda_num" => "669",
    "received_date" => "2026-09-03",
    "letter_num" => "ND-120/BALMON.64/TU.02.01/09/2026",
    "letter_date" => "2026-09-02",
    "sender" => "Andreo Yustiantoro Anjaya, ST",
    "sender_title" => "Ketua Tim Kerja Monitoring dan Penertiban SFR dan APT",
    "summary" => "Laporan Kegiatan Monitoring Stasiun Bergerak di Kota Samarinda bulan Agustus 2026",
    "forward_to" => "KEPALA SUBBAGIAN TATA USAHA",
    "disposition_actions" => ["Dipelajari/dievaluasi dan ditindaklanjuti", "Disimpan/arsip"],
    "disposition_note" => "Terima kasih, laporan telah diterima dan dievaluasi. Tindak lanjuti rekapitulasi ke dalam laporan capaian bulanan Ditjen.",
    "kabalmon_signed_date" => "2026-09-07"
];

$stmt1 = $db->prepare("
    INSERT INTO sfr_reports_generated
    (id, report_type, spt_number, report_title, nota_dinas_number, nota_dinas_date, location, start_date, end_date, leader_name, kabalmon_name, content_json, disposition_json, created_by, created_at, updated_at)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, datetime('now'), datetime('now'))
");
$stmt1->execute([
    1,
    'spt',
    '120/BALMON.64/KP.01.06/08/2026',
    'Laporan Kegiatan Monitoring Stasiun Bergerak di Kota Samarinda Bulan Agustus 2026',
    'ND-120/BALMON.64/TU.02.01/09/2026',
    '2026-09-02',
    'Kota Samarinda (Samarinda Ulu / Teluk Lerong Ilir)',
    '2026-08-19',
    '2026-08-22',
    'Andreo Yustiantoro Anjaya, ST',
    'Edi Mulyono, S.Kom, M.M',
    json_encode($report1_content, JSON_UNESCAPED_UNICODE),
    json_encode($disposition1, JSON_UNESCAPED_UNICODE)
]);
echo "Seeded Report ID 1 (SPT Monitoring Bergerak Kota Samarinda)\n";

// -------------------------------------------------------------
// REPORT 2: Laporan Capaian PK Monitoring Spektrum Frekuensi Radio di Kab/Kota Bulan Oktober 2026
// -------------------------------------------------------------
$report2_content = [
    "dasar_hukum" => [
        "Undang-undang Nomor 36 Tahun 1999 tentang Telekomunikasi;",
        "Undang-Undang Nomor 6 Tahun 2023 tentang Penetapan Peraturan Pemerintah Pengganti Undang-Undang Nomor 2 Tahun 2022 tentang Cipta Kerja Menjadi Undang-Undang;",
        "Peraturan Pemerintah Nomor 28 Tahun 2025 tentang Perizinan Berusaha Berbasis Risiko;",
        "Peraturan Pemerintah Nomor 46 Tahun 2021 tentang Pos, Telekomunikasi dan Penyiaran;",
        "Peraturan Pemerintah Nomor 52 Tahun 2000 tentang Penyelenggaraan Telekomunikasi (Lembaran Negara Republik Indonesia Tahun 2000 Nomor 107, Tambahan Lembaran Negara Republik Indonesia Nomor 3980);",
        "Peraturan Pemerintah Nomor 53 Tahun 2000 tentang Spektrum Frekuensi Radio dan Orbit Satelit (Lembaran Negara Republik Indonesia Tahun 2000 Nomor 108, Tambahan Lembaran Negara Republik Indonesia Nomor 3981);",
        "Peraturan Menteri Kominfo Nomor 7 Tahun 2021 tentang Penggunaan Spektrum Frekuensi Radio; dan",
        "Peraturan Dirjen SDPPI Nomor 6 Tahun 2020 tentang Monitoring dan Penanganan Gangguan Spektrum Frekuensi Radio."
    ],
    "latar_belakang" => "Spektrum frekuensi radio merupakan sumber daya alam terbatas yang memerlukan pengawasan dan pengendalian secara terencana, terukur, dan berkelanjutan. Pengawasan dan pengendalian tersebut diperlukan untuk memastikan pemanfaatan spektrum frekuensi radio berlangsung secara efektif, efisien, serta sesuai dengan ketentuan peraturan perundang-undangan.\n\nPerkembangan penggunaan frekuensi radio untuk kebutuhan telekomunikasi terus meningkat, baik untuk layanan publik seperti seluler dan Broadband Wireless Access (BWA), maupun untuk kebutuhan operasional internal berbagai institusi. Dengan kondisi geografis Indonesia yang luas dan terdiri atas wilayah kepulauan, tantangan utama yang dihadapi adalah bagaimana membangun serta mengoptimalkan sistem monitoring atau sensor elektronik yang mampu mengumpulkan data pemanfaatan spektrum secara komprehensif dan berkesinambungan. Oleh karena itu, diperlukan perencanaan yang matang terkait metode monitoring, strategi penempatan perangkat, serta penguatan kompetensi Jabatan Fungsional Pengendali Frekuensi Radio.\n\nDirektorat Jenderal Infrastruktur Digital sebagai institusi yang bertanggung jawab dalam pengelolaan spektrum frekuensi radio memiliki fungsi pengawasan dan pengendalian yang dilaksanakan oleh Direktorat Pengendalian Infrastruktur Digital bersama jajaran Unit Pelaksana Teknis (UPT) di setiap provinsi. UPT memiliki kewenangan untuk melakukan observasi dan monitoring penggunaan spektrum, melaksanakan pengukuran teknis, melakukan inspeksi guna memastikan kesesuaian penggunaan stasiun radio dengan data perizinan, serta melakukan penertiban dan penanganan pengaduan dari pengguna berizin.",
    "maksud_tujuan" => "Kegiatan ini bertujuan untuk meningkatkan ketajaman analisis terhadap hasil monitoring serta menghasilkan informasi yang lebih presisi, komprehensif, dan berbasis data mengenai pemanfaatan spektrum frekuensi radio yang sedang diamati. Dengan pendekatan yang sistematis dan berbasis teknologi, hasil monitoring tidak hanya berhenti pada tahap pengumpulan data, tetapi juga diarahkan untuk mendukung pengambilan keputusan yang lebih tepat.\n\nPemrosesan data secara elektronik tidak hanya meningkatkan tingkat akurasi, tetapi juga memungkinkan penyajian data dalam berbagai format visual dan dashboard interaktif yang informatif serta mudah dipahami oleh para pemangku kepentingan. Pengelolaan data monitoring spektrum frekuensi radio secara nasional diperlukan guna memperoleh data yang terstruktur, terdokumentasi dengan baik, dan dapat dipertanggungjawabkan secara administratif maupun teknis. Proses ini mencakup tahapan perencanaan kegiatan monitoring, pengumpulan dan validasi data lapangan, analisis teknis, hingga evaluasi menyeluruh atas hasil monitoring yang dilaksanakan oleh Ditjen Infrastruktur Digital, khususnya Direktorat Pengendalian Infrastruktur Digital.\n\nData hasil monitoring pada dasarnya merupakan data mentah yang memerlukan proses verifikasi, klasifikasi, serta pengolahan lanjutan agar dapat menghasilkan informasi yang bernilai tambah dan relevan dengan kebutuhan kebijakan. Informasi tersebut selanjutnya dapat dimanfaatkan sebagai dasar dalam penyusunan strategi dan perencanaan monitoring berikutnya, perumusan kebijakan pengendalian spektrum, serta untuk penyusunan profil pengguna dan analisis pola pemanfaatan spektrum frekuensi radio di Indonesia secara berkelanjutan.",
    "hasil_analisa" => "Laporan capaian Perjanjian Kinerja (PK) Unit Pelaksana Teknis (UPT) untuk seluruh kegiatan bidang monitoring spektrum frekuensi radio merujuk pada Perjanjian Kinerja Unit Pelaksana Teknis (UPT) Tahun 2026 dan Nota Dinas Direktur Pengendalian Infrastruktur Digital Nomor: 224/DJID.6/PR.04.01/02/2026 tanggal 03 Februari 2026 perihal Penyampaian Perjanjian Kinerja (PK) UPT Bidang Monitoring dan Pengendalian Spektrum Frekuensi Radio, Perangkat Digital dan Kualitas Layanan Telekomunikasi Tahun 2026.\n\nRincian hasil capaian PK Persentase (%) Monitoring Penggunaan Spektrum Frekuensi Radio dan Pengenaan Sanksi Terhadap Pengguna Spektrum Frekuensi Radio di Kabupaten/Kota adalah sebagai berikut:\n\nMonitoring Pita Frekuensi Radio di Kabupaten/Kota dilaksanakan melalui kegiatan observasi dan identifikasi spektrum frekuensi radio dengan menggunakan Stasiun Tetap dan Stasiun Jinjing dan dilaporkan melalui Aplikasi Report Online (ROL). Pita frekuensi radio yang dimonitor mencakup dinas siaran, bergerak darat, dinas tetap (selain microwave link), serta dinas-dinas yang mencakup marabahaya (dinas maritim dan dinas penerbangan). Selain dinas-dinas tersebut, observasi dan identifikasi juga dilakukan terhadap pita frekuensi yang akan dilakukan penerapan teknologi baru atau kebutuhan stakeholders terkait.\n\nAdapun perhitungan capaian monitoring pita frekuensi radio di Kabupaten/Kota mengacu pada parameter perhitungan:\n1) 80% Kabupaten/Kota termonitor;\n2) 15 Pita Frekuensi Radio Termonitor;\n3) 60% ISR Termonitor;\n4) 100% Hasil Monitor SFR harus Teridentifikasi;\n5) 100% melakukan tindak lanjut pengenaan sanksi terhadap seluruh pelanggaran dari hasil monitoring SFR teridentifikasi (jika ditemukenali adanya temuan pelanggaran).\n\nMetode pengukuran capaian monitoring pita frekuensi radio di Kabupaten/Kota yaitu Jumlah Kab/Kota Termonitor dibagi Jumlah Kab/Kota Wilayah Kerja UPT. Wilayah Kerja Balai Monitor SFR Kelas I Samarinda meliputi 10 Kab/Kota yaitu Kota Samarinda, Kota Balikpapan, Kota Bontang, Kab. Berau, Kab. Paser, Kab. Penajam Paser Utara, Kab. Kutai Timur, Kab. Kutai Barat, Kab. Kutai Kartanegara dan Kab. Mahakam Ulu.",
    "hasil_capaian_rincian" => [
        "bulan" => "Oktober 2026",
        "kab_kota_termonitor" => 10,
        "kab_kota_total" => 10,
        "kab_kota_list" => ["Kab. Kutai Kartanegara", "Kab. Kutai Barat", "Kota Bontang", "Kota Balikpapan", "Kota Samarinda", "Kab. Paser", "Kab. Kutai Timur", "Kab. Berau", "Kab. Penajam Paser Utara", "Kab. Mahakam Ulu"],
        "pita_termonitor" => 15,
        "pita_target" => 15,
        "isr_termonitor" => 1913,
        "isr_target" => 1312,
        "isr_total" => 2186,
        "isr_pct" => 87.5,
        "teridentifikasi_jumlah" => 5831,
        "teridentifikasi_target" => 5831,
        "teridentifikasi_pct" => 100.0,
        "pelanggaran_sanksi" => 0,
        "capaian_akhir_pct" => 100.0
    ],
    "penutup" => "Mengacu pada Perjanjian Kinerja (PK) UPT Bidang Monitoring dan Pengendalian Spektrum Frekuensi Radio, Perangkat Digital, dan Kualitas Layanan Telekomunikasi Tahun 2026, perhitungan persentase capaian indikator Monitoring Penggunaan Spektrum Frekuensi Radio serta Pengenaan Sanksi terhadap Pengguna Spektrum Frekuensi Radio di tingkat Kabupaten/Kota didasarkan pada laporan hasil pelaksanaan kegiatan yang telah disampaikan. Berdasarkan laporan tersebut, capaian indikator pada bulan Oktober 2026 yaitu sebesar 100%."
];

$disposition2 = [
    "index" => "BIASA",
    "agenda_num" => "842",
    "received_date" => "2026-11-03",
    "letter_num" => "ND-341/BALMON.64/TU.02.01/11/2026",
    "letter_date" => "2026-11-02",
    "sender" => "Andreo Yustiantoro Anjaya, ST",
    "sender_title" => "Ketua Tim Kerja Monitoring dan Penertiban SFR dan APT",
    "summary" => "Penyampaian Laporan Bulanan Capaian PK Monitoring Penggunaan SFR di Kab/Kota Balai Monitor SFR Kelas I Samarinda Bulan Oktober 2026",
    "forward_to" => "KEPALA BALAI MONITOR SFR KELAS I SAMARINDA",
    "disposition_actions" => ["Dipelajari/dievaluasi dan ditindaklanjuti", "Diteruskan kepada Direktorat Pengendalian"],
    "disposition_note" => "Setuju dilaporkan ke Kantor Pusat Ditjen Infrastruktur Digital / Direktorat Pengendalian.",
    "kabalmon_signed_date" => "2026-11-05"
];

$stmt2 = $db->prepare("
    INSERT INTO sfr_reports_generated
    (id, report_type, spt_number, report_title, nota_dinas_number, nota_dinas_date, location, start_date, end_date, leader_name, kabalmon_name, content_json, disposition_json, created_by, created_at, updated_at)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, datetime('now'), datetime('now'))
");
$stmt2->execute([
    2,
    'monthly_pk',
    'ND-224/DJID.6/PR.04.01/02/2026',
    'Laporan Capaian Monitoring Pita Frekuensi Radio di Kabupaten / Kota Bulan Oktober 2026',
    'ND-341/BALMON.64/TU.02.01/11/2026',
    '2026-11-02',
    '10 Kabupaten/Kota Provinsi Kalimantan Timur',
    '2026-10-01',
    '2026-10-31',
    'Andreo Yustiantoro Anjaya, ST',
    'Edi Mulyono, S.Kom, M.M',
    json_encode($report2_content, JSON_UNESCAPED_UNICODE),
    json_encode($disposition2, JSON_UNESCAPED_UNICODE)
]);
echo "Seeded Report ID 2 (Laporan Bulanan Capaian PK Bulan Oktober 2026)\n";
