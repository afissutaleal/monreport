<?php
// includes/pfr_knowledge_data.php
// Bank pengetahuan & referensi pembelajaran PFR (Pengendali Frekuensi Radio)

function getPfrKnowledgeCategories(): array {
    return [
        'all' => ['label' => 'Semua Materi', 'icon' => 'fa-layer-group', 'color' => '#0f6858'],
        'regulasi_nasional' => ['label' => 'Regulasi Nasional', 'icon' => 'fa-scale-balanced', 'color' => '#2563eb'],
        'itu_wrc' => ['label' => 'ITU & WRC', 'icon' => 'fa-globe', 'color' => '#7c3aed'],
        'spektrum' => ['label' => 'Spektrum & Propagasi', 'icon' => 'fa-wave-square', 'color' => '#059669'],
        'teknologi' => ['label' => 'Teknologi & Infrastruktur', 'icon' => 'fa-tower-cell', 'color' => '#ea580c'],
        'lapangan' => ['label' => 'Teknis Lapangan PFR', 'icon' => 'fa-location-crosshairs', 'color' => '#dc2626'],
    ];
}

function getPfrKnowledgeItems(): array {
    return [
        [
            'id' => 'spektrum-dasar',
            'cat' => 'spektrum',
            'category' => 'Spektrum & Propagasi',
            'icon' => 'fa-wave-square',
            'badge' => '3 kHz – 3000 GHz',
            'title' => 'Spektrum Frekuensi Radio sebagai Sumber Daya Terbatas',
            'summary' => 'Susunan pita frekuensi gelombang elektromagnetik di bawah 3000 GHz yang merambat di ruang bebas tanpa pemandu fisik dan dikelola negara.',
            'relevance' => 'PFR bertugas mengawasi, mengukur, dan menertibkan pemanfaatan spektrum agar bebas dari gangguan dan tepat guna.',
            'reference' => 'UU No. 36 Tahun 1999 jo. UU Cipta Kerja; PP No. 46 Tahun 2021',
            'details' => [
                'Spektrum frekuensi radio merupakan gelombang elektromagnetik dengan rentang frekuensi 3 kHz hingga 3000 GHz yang digunakan untuk berbagai layanan radiokomunikasi.',
                'Berbeda dengan kabel atau serat optik, spektrum bersifat terbatas (finite natural resource) dan tidak mengenal batas wilayah administratif, sehingga penggunaannya harus diatur secara ketat agar tidak saling mengganggu.',
                'Pembagian pita utama menurut ITU meliputi VLF (3–30 kHz), LF (30–300 kHz), MF (300–3000 kHz), HF (3–30 MHz), VHF (30–300 MHz), UHF (300–3000 MHz), SHF (3–30 GHz), dan EHF (30–300 GHz).'
            ],
            'key_points' => [
                'Spektrum dikuasai negara dan penggunaannya wajib memiliki izin (ISR/IPFR) kecuali pita izin kelas.',
                'Semakin tinggi frekuensi, kapasitas bandwidth makin besar namun jangkauan makin pendek dan rentan redaman.',
                'Koordinasi lintas batas diperlukan untuk wilayah perbatasan seperti Kalimantan.'
            ]
        ],
        [
            'id' => 'wrc-itu',
            'cat' => 'itu_wrc',
            'category' => 'ITU & WRC',
            'icon' => 'fa-globe',
            'badge' => 'ITU-R • 3–4 Tahun Sekali',
            'title' => 'WRC (World Radiocommunication Conference)',
            'summary' => 'Konferensi tingkat dunia oleh ITU setiap 3–4 tahun untuk meninjau dan merevisi Radio Regulations yang mengatur spektrum dan orbit satelit global.',
            'relevance' => 'Hasil WRC menjadi dasar pembaruan Tabel Alokasi Spektrum Frekuensi Radio (TASFR) nasional yang diawasi PFR.',
            'reference' => 'ITU Constitution & Convention; WRC-23 / Menuju WRC-27',
            'details' => [
                'World Radiocommunication Conference (WRC) adalah forum tertinggi sektor radiokomunikasi ITU (ITU-R) yang dihadiri negara-negara anggota PBB, regulator, operator, dan industri.',
                'Setiap WRC membahas agenda item spesifik seperti identifikasi pita baru untuk IMT (5G/6G), alokasi satelit non-GSO, komunikasi maritim/penerbangan, hingga proteksi layanan pasif sains/cuaca.',
                'Keputusan WRC dituangkan dalam revisi Radio Regulations (RR) yang bersifat mengikat secara internasional bagi negara anggota.'
            ],
            'key_points' => [
                'Diselenggarakan setiap 3 hingga 4 tahun sekali oleh ITU-R.',
                'Indonesia berada di ITU Region 3 (Asia-Pasifik) dan aktif menyuarakan kepentingan nasional melalui delegasi Komdigi.',
                'Revisi alokasi dari WRC diturunkan ke regulasi nasional (PM TASFR).'
            ]
        ],
        [
            'id' => 'itu-regions',
            'cat' => 'itu_wrc',
            'category' => 'ITU & WRC',
            'icon' => 'fa-landmark',
            'badge' => 'ITU Region 1, 2 & 3',
            'title' => 'Pembagian Wilayah ITU & Radio Regulations (RR)',
            'summary' => 'ITU membagi dunia ke dalam 3 wilayah alokasi frekuensi (Region 1, 2, dan 3) yang diatur dalam perjanjian internasional Radio Regulations.',
            'relevance' => 'Koordinasi interferensi lintas batas di Kalimantan (Indonesia–Malaysia) mengacu pada ketentuan ITU Region 3.',
            'reference' => 'ITU Radio Regulations Article 5 (Table of Frequency Allocations)',
            'details' => [
                'Region 1 mencakup Eropa, Afrika, Timur Tengah, dan sebagian Asia Utara. Region 2 mencakup benua Amerika. Region 3 mencakup Asia-Pasifik termasuk Indonesia.',
                'Radio Regulations (RR) terdiri dari berbagai Artikel (Article 1–59), Lampiran (Appendices), dan Resolusi yang mengatur definisi istilah, tabel alokasi, kelas emisi, prosedur koordinasi satelit, serta penanganan gangguan berbahaya (harmful interference).'
            ],
            'key_points' => [
                'Article 5 RR berisi Tabel Alokasi Frekuensi Internasional dan Footnotes khusus negara.',
                'Article 15 RR mengatur tata cara pelaporan dan penyelesaian harmful interference antarnegara.',
                'Indonesia masuk dalam ITU Region 3.'
            ]
        ],
        [
            'id' => 'tasfr-nasional',
            'cat' => 'regulasi_nasional',
            'category' => 'Regulasi Nasional',
            'icon' => 'fa-table-cells',
            'badge' => 'Alokasi Nasional',
            'title' => 'TASFR (Tabel Alokasi Spektrum Frekuensi Radio Indonesia)',
            'summary' => 'Peta resmi pembagian pita frekuensi nasional dari 8,3 kHz hingga 3000 GHz untuk berbagai dinas radiokomunikasi di Indonesia.',
            'relevance' => 'TASFR menjadi rujukan hukum utama PFR untuk menentukan apakah suatu pancaran berada di pita yang sesuai peruntukannya.',
            'reference' => 'Peraturan Menteri Kominfo tentang Tabel Alokasi Spektrum Frekuensi Radio Indonesia',
            'details' => [
                'TASFR mengadopsi tabel alokasi ITU Region 3 yang disesuaikan dengan kebijakan dan kebutuhan strategis nasional Indonesia.',
                'Setiap pita frekuensi menetapkan dinas primer (Primary Service) dan dinas sekunder (Secondary Service). Dinas sekunder tidak boleh menimbulkan gangguan terhadap dinas primer dan tidak dapat menuntut proteksi dari dinas primer.',
                'Catatan kaki (Indonesia Footnotes / INS) memberikan aturan khusus penggunaan pita tertentu di wilayah NKRI.'
            ],
            'key_points' => [
                'Dinas Primer ditulis dengan HURUF KAPITAL dalam tabel alokasi; Dinas Sekunder dengan huruf kecil/title case.',
                'Penggunaan frekuensi di luar alokasi TASFR merupakan pelanggaran regulasi spektrum.',
                'Diperbarui secara berkala mengikuti hasil WRC terbaru.'
            ]
        ],
        [
            'id' => 'isr-ipfr-class',
            'cat' => 'regulasi_nasional',
            'category' => 'Regulasi Nasional',
            'icon' => 'fa-file-shield',
            'badge' => 'ISR • IPFR • Izin Kelas',
            'title' => 'Jenis Perizinan Spektrum: ISR, IPFR, dan Izin Kelas',
            'summary' => 'Tiga skema utama legalitas penggunaan spektrum di Indonesia berdasarkan jenis stasiun, pita frekuensi, dan karakteristik perangkat.',
            'relevance' => 'Saat inspeksi dan penertiban, PFR memverifikasi legalitas stasiun berdasarkan jenis izin dan parameter teknisnya.',
            'reference' => 'PP No. 46 Tahun 2021 tentang Pos, Telekomunikasi, dan Penyiaran',
            'details' => [
                'ISR (Izin Stasiun Radio): Izin untuk setiap stasiun radio pada kanal tertentu (misalnya Microwave Link, Radio FM, TV, Maritim, Penerbangan, Komunikasi Radio Konvensional). Wajib membayar BHP Frekuensi per stasiun.',
                'IPFR (Izin Pita Frekuensi Radio): Izin penggunaan satu pita frekuensi secara eksklusif di wilayah tertentu (misalnya operator seluler 4G/5G pada pita 900, 1800, 2100, 2300 MHz).',
                'Izin Kelas (Class License): Penggunaan spektrum tanpa ISR individu bagi perangkat berdaya pancar rendah (SRD, Wi-Fi, Bluetooth, RFID) selama perangkat bersertifikat dan memenuhi batas daya serta pita yang ditentukan.'
            ],
            'key_points' => [
                'ISR = per stasiun/kanal; IPFR = per pita eksklusif; Izin Kelas = bebas ISR dengan syarat teknis ketat.',
                'Pemegang ISR wajib menjaga parameter sesuai data izin (frekuensi, bandwidth, ERP/EIRP, koordinat).',
                'Pelanggaran izin dapat dikenai sanksi administratif hingga penyegelan perangkat.'
            ]
        ],
        [
            'id' => 'sertifikasi-alat',
            'cat' => 'regulasi_nasional',
            'category' => 'Regulasi Nasional',
            'icon' => 'fa-microchip',
            'badge' => 'Standar Perangkat',
            'title' => 'Sertifikasi Alat dan Perangkat Telekomunikasi',
            'summary' => 'Kewajiban pemenuhan standar teknis dan label sertifikat resmi bagi setiap perangkat pemancar/telekomunikasi yang beredar di Indonesia.',
            'relevance' => 'Dalam operasi penertiban APT, PFR memeriksa label sertifikasi dan menguji emisi perangkat untuk mencegah gangguan spektrum.',
            'reference' => 'PP No. 46 Tahun 2021; PM Kominfo tentang Sertifikasi Alat dan/atau Perangkat Telekomunikasi',
            'details' => [
                'Setiap alat dan/atau perangkat telekomunikasi yang dibuat, dirakit, atau dimasukkan untuk diperdagangkan dan/atau digunakan di wilayah NKRI wajib memenuhi standar teknis yang dibuktikan dengan sertifikat resmi.',
                'Perangkat ilegal/non-sertifikat (seperti booster/repeater seluler ilegal, HT frekuensi bebas tanpa batas, atau pemancar rakitan) sering memancarkan spurious emission dan mengacaukan BTS atau pita penerbangan.',
                'Pemeriksaan QR Code / Nomor Sertifikat membantu petugas memastikan keaslian sertifikasi perangkat di lapangan.'
            ],
            'key_points' => [
                'Repeater/penguat sinyal seluler ilegal adalah salah satu penyebab utama gangguan BTS.',
                'Label sertifikat wajib tercantum pada perangkat atau kemasan.',
                'Penertiban dilakukan terhadap pengguna maupun penjual/distributor perangkat ilegal.'
            ]
        ],
        [
            'id' => 'bts-seluler',
            'cat' => 'teknologi',
            'category' => 'Teknologi & Infrastruktur',
            'icon' => 'fa-tower-cell',
            'badge' => '2G / 4G LTE / 5G NR',
            'title' => 'BTS (Base Transceiver Station) & Jaringan Seluler',
            'summary' => 'Infrastruktur pemancar-penerima radio yang menghubungkan perangkat seluler pengguna dengan jaringan inti operator telekomunikasi.',
            'relevance' => 'PFR memverifikasi parameter teknis BTS, menangani gangguan pita seluler, serta melaksanakan uji kualitas layanan (QoS).',
            'reference' => 'Alokasi Pita Seluler Indonesia (850, 900, 1800, 2100, 2300 MHz)',
            'details' => [
                'BTS (atau eNodeB pada 4G LTE dan gNodeB pada 5G NR) terdiri dari perangkat baseband (BBU), unit radio (RRU), serta antena sektoral yang membagi cakupan menjadi beberapa sektor (umumnya 3 sektor per site).',
                'Teknologi dupleksing terbagi menjadi FDD (Frequency Division Duplex — uplink dan downlink di frekuensi berbeda, misal 900/1800/2100 MHz) dan TDD (Time Division Duplex — berbagi waktu di pita sama, misal 2300 MHz).',
                'Pada 5G NR, penggunaan Massive MIMO dan Beamforming meningkatkan kapasitas dan efisiensi spektrum secara signifikan.'
            ],
            'key_points' => [
                'Operator seluler menggunakan skema IPFR pada pita seluler dan ISR untuk link transmisi microwave-nya.',
                'Gangguan pada uplink BTS (misal dari repeater ilegal) menurunkan performa seluruh pelanggan di sektor tersebut.',
                'Pengukuran QoS seluler mengevaluasi RSRP, SINR, throughput, dan keberhasilan panggilan/data.'
            ]
        ],
        [
            'id' => 'microwave-link',
            'cat' => 'teknologi',
            'category' => 'Teknologi & Infrastruktur',
            'icon' => 'fa-satellite-dish',
            'badge' => 'SHF • Point-to-Point',
            'title' => 'Microwave Link (Transmisi Gelombang Mikro)',
            'summary' => 'Sistem komunikasi radio titik-ke-titik berkapasitas tinggi pada pita SHF/EHF (umumnya 6–38 GHz) sebagai backhaul menara BTS atau jaringan privat.',
            'relevance' => 'PFR memeriksa kesesuaian frekuensi TX/RX, polarisasi (V/H), daya pancar, dan diameter antena parabola di lapangan.',
            'reference' => 'Kanalisasi Microwave Link Point-to-Point; ITU-R F-Series',
            'details' => [
                'Microwave link menghubungkan dua titik secara langsung menggunakan antena parabola directional ber-gain tinggi dengan jalur bebas hambatan (Line of Sight / LoS).',
                'Setiap link menggunakan pasangan frekuensi TX dan RX dengan jarak dupleks tertentu. Pengukuran di lapangan harus memperhatikan zona Fresnel pertama agar sinyal tidak terhalang gedung atau pepohonan.',
                'Pada frekuensi di atas 10 GHz (misal 15, 18, 23, 38 GHz), redaman hujan (rain attenuation) menjadi faktor penting dalam perencanaan link budget.'
            ],
            'key_points' => [
                'Wajib memiliki ISR untuk setiap hop/link pemancar.',
                'Teknologi XPIC memungkinkan pengiriman dua sinyal sekaligus pada frekuensi sama dengan polarisasi berbeda (Vertikal & Horizontal).',
                'E-Band (70/80 GHz) semakin banyak dipakai untuk backhaul 5G berkapasitas multi-gigabit.'
            ]
        ],
        [
            'id' => 'tv-digital-dvbt2',
            'cat' => 'teknologi',
            'category' => 'Teknologi & Infrastruktur',
            'icon' => 'fa-tv',
            'badge' => 'UHF 478–694 MHz • DVB-T2',
            'title' => 'TV Digital (DVB-T2) & Digital Dividend 700 MHz',
            'summary' => 'Standar penyiaran televisi digital terestrial di Indonesia yang memungkinkan efisiensi kanal UHF dan membebaskan pita 700 MHz untuk broadband.',
            'relevance' => 'PFR memantau kanal MUX TV Digital agar bebas dari gangguan dan memastikan pita 700 MHz bersih dari pancaran TV analog.',
            'reference' => 'UU Cipta Kerja (ASO); Standar DVB-T2 Indonesia',
            'details' => [
                'Berbeda dengan TV analog (1 kanal UHF 8 MHz hanya untuk 1 program), teknologi DVB-T2 mampu menyiarkan 6 hingga 12 program TV HD dalam satu kanal multipleks (MUX).',
                'Penghapusan siaran analog (Analog Switch Off / ASO) menata ulang kanal TV ke pita 478–694 MHz (Kanal 22–48 UHF), sehingga pita 694–806 MHz (700 MHz) dapat dimanfaatkan sebagai Digital Dividend untuk layanan seluler 4G/5G.',
                'Penerapan Single Frequency Network (SFN) memungkinkan beberapa pemancar di wilayah layanan sama menggunakan frekuensi identik tanpa saling mengganggu.'
            ],
            'key_points' => [
                'Lebar satu kanal TV UHF di Indonesia adalah 8 MHz.',
                'Pita 700 MHz memiliki penetrasi dalam ruangan dan jangkauan luas sehingga sangat bernilai bagi 4G/5G.',
                'PFR memantau parameter SFN, MER, serta emisi out-of-band pemancar MUX.'
            ]
        ],
        [
            'id' => 'radio-fm',
            'cat' => 'teknologi',
            'category' => 'Teknologi & Infrastruktur',
            'icon' => 'fa-radio',
            'badge' => '87,5 – 108 MHz',
            'title' => 'Penyiaran Radio FM & Proteksi Kanal',
            'summary' => 'Layanan penyiaran audio pada pita VHF 87,5–108 MHz dengan lebar kanal 200 kHz dan deviasi frekuensi maksimum ±75 kHz.',
            'relevance' => 'PFR rutin memantau okupansi, deviasi frekuensi, ERP, dan memastikan tidak ada harmonik/spurious yang mengganggu pita penerbangan.',
            'reference' => 'Masterplan Frekuensi Radio Siaran FM; ITU-R BS.450',
            'details' => [
                'Radio siaran FM menggunakan modulasi frekuensi dengan jarak antarkanal standar dan deviasi puncak ±75 kHz (plus pilot tone stereo 19 kHz dan RDS 57 kHz).',
                'Pemancar FM yang mengalami over-deviation atau tidak memiliki bandpass filter keluaran yang baik dapat menghasilkan emisi spurious pada pita 108–137 MHz yang tepat berada di atas pita FM.',
                'Selain itu, pemancar FM tanpa ISR (radio gelap) sering mengokupasi kanal kosong atau menabrak kanal radio berizin.'
            ],
            'key_points' => [
                'Kode kelas emisi standar FM Stereo adalah 200KF8E (atau 256KF8E).',
                'Batas atas FM (108 MHz) berbatasan langsung dengan pita navigasi penerbangan VOR/ILS (108–117,975 MHz).',
                'Pengukuran lapangan mencakup frekuensi tengah, occupied bandwidth (OBW), deviasi, dan daya pancar.'
            ]
        ],
        [
            'id' => 'satelit-gso-ngso',
            'cat' => 'teknologi',
            'category' => 'Teknologi & Infrastruktur',
            'icon' => 'fa-satellite',
            'badge' => 'GSO & NGSO (LEO/MEO)',
            'title' => 'Komunikasi Satelit & Pita Frekuensi Satelit',
            'summary' => 'Infrastruktur telekomunikasi berbasis orbit Geostasioner (GSO) dan Non-Geostasioner (LEO/MEO) untuk menjangkau wilayah terpencil dan maritim.',
            'relevance' => 'PFR mengawasi stasiun bumi (VSAT/Gateway), koordinasi pita C-Band vs 5G, serta potensi interferensi satelit.',
            'reference' => 'ITU-R S-Series; Pita C, Ku, Ka-Band',
            'details' => [
                'Satelit GSO mengorbit pada ketinggian ~35.786 km di atas ekuator sehingga tampak diam dari bumi. Satelit NGSO (seperti konstelasi LEO di ketinggian 500–1.200 km) bergerak cepat dan memberikan latensi sangat rendah.',
                'Pita frekuensi satelit utama: C-Band (4/6 GHz — tahan hujan, banyak dipakai di daerah tropis), Ku-Band (12/14 GHz — antena lebih kecil), dan Ka-Band (20/30 GHz — kapasitas sangat tinggi, sensitif redaman hujan).',
                'Penggunaan antena VSAT/stasiun bumi tetap maupun bergerak (ESIM) wajib memenuhi ketentuan perizinan dan koordinasi spektrum nasional.'
            ],
            'key_points' => [
                'C-Band (3,4–4,2 GHz) memiliki tantangan koeksistensi antara layanan satelit dan IMT/5G di beberapa bagian pita.',
                'LEO/NGSO membutuhkan koordinasi EPFD agar tidak mengganggu jaringan satelit GSO.',
                'Setiap terminal stasiun bumi gateway memiliki parameter teknis yang diawasi regulator.'
            ]
        ],
        [
            'id' => 'propagasi-hf',
            'cat' => 'spektrum',
            'category' => 'Spektrum & Propagasi',
            'icon' => 'fa-earth-asia',
            'badge' => '3 – 30 MHz • Sky Wave',
            'title' => 'Propagasi Gelombang Radio & Pita HF',
            'summary' => 'Mekanisme perambatan gelombang radio (ground wave, sky wave, space wave) dan keunikan pita HF yang mampu memantul melalui lapisan ionosfer.',
            'relevance' => 'Di Kalimantan, pemantauan pita HF penting untuk keselamatan pelayaran sungai/laut, penerbangan jarak jauh, dan komunikasi darurat.',
            'reference' => 'ITU-R P-Series (Propagation); Pita HF 3–30 MHz',
            'details' => [
                'Ground Wave (gelombang permukaan) mengikuti kelengkungan bumi pada frekuensi rendah (LF/MF). Sky Wave (gelombang langit) memantul di lapisan ionosfer pada pita HF (3–30 MHz) sehingga dapat menjangkau ribuan kilometer.',
                'Space Wave (gelombang ruang/Line of Sight) dominan pada frekuensi VHF ke atas (30 MHz – GHz), di mana sinyal merambat lurus dan dipengaruhi oleh ketinggian antena serta kontur medan.',
                'Kondisi aktivitas matahari dan waktu (siang vs malam) memengaruhi frekuensi maksimum yang dapat dipantulkan ionosfer (MUF).'
            ],
            'key_points' => [
                'Pita HF banyak menggunakan modulasi SSB (Single Sideband, kode emisi J3E) untuk efisiensi daya dan bandwidth (~2,7 kHz).',
                'Frekuensi malam hari pada HF umumnya lebih rendah dibanding siang hari akibat perubahan kerapatan ionosfer.',
                'Komunikasi HF tetap menjadi tulang punggung cadangan saat bencana alam ketika infrastruktur seluler padam.'
            ]
        ],
        [
            'id' => 'interferensi-radio',
            'cat' => 'spektrum',
            'category' => 'Spektrum & Propagasi',
            'icon' => 'fa-bolt',
            'badge' => 'Harmful Interference',
            'title' => 'Jenis-Jenis Interferensi (Gangguan) Frekuensi',
            'summary' => 'Pemahaman teknis penyebab gangguan sinyal radio: co-channel, adjacent-channel, intermodulasi, harmonik, dan spurious emission.',
            'relevance' => 'Analisis jenis gangguan mempercepat tim PFR mengidentifikasi sumber masalah menggunakan spectrum analyzer.',
            'reference' => 'ITU Radio Regulations Article 1 & Article 15; ITU-R SM.1139',
            'details' => [
                'Co-Channel Interference: Dua pemancar bekerja pada frekuensi yang sama di area cakupan yang saling bertumpuk.',
                'Adjacent-Channel Interference: Sinyal pemancar meluber ke kanal tetangga akibat bandwidth berlebih atau filter penerima yang kurang selektif.',
                'Intermodulation (IMD): Pencampuran dua atau lebih sinyal kuat pada komponen non-linear (seperti konektor berkarat, penguat daya jenuh, atau pagar logam) yang melahirkan frekuensi baru (misal 2f1 - f2).',
                'Harmonic & Spurious: Pancaran kelipatan bulat dari frekuensi dasar (2f, 3f) atau pancaran liar di luar pita yang seharusnya diredam oleh filter.'
            ],
            'key_points' => [
                'Intermodulasi pasif (PIM) sering terjadi pada menara BTS dengan banyak antena dan konektor tua.',
                'Harmonik ke-2 dari FM 54–68 MHz (jarang) atau pancaran liar dekat 108 MHz sangat berbahaya bagi Airband.',
                'Mengidentifikasi pola spektrum (lebar pita, periodisitas, harmonik) membantu mempersempit jenis perangkat sumber gangguan.'
            ]
        ],
        [
            'id' => 'kelas-emisi',
            'cat' => 'itu_wrc',
            'category' => 'ITU & WRC',
            'icon' => 'fa-code',
            'badge' => 'Kode Emisi ITU',
            'title' => 'Cara Membaca Kelas Emisi Radio (Contoh: 200KF8E)',
            'summary' => 'Sistem notasi standar internasional ITU untuk mendeskripsikan lebar pita, jenis modulasi, sifat sinyal pemodulasi, dan tipe informasi pancaran.',
            'relevance' => 'Kelas emisi tercantum di data ISR dan menjadi acuan PFR saat memverifikasi kesesuaian sinyal pada receiver monitoring.',
            'reference' => 'ITU Radio Regulations Appendix 1 (Classification of Emissions)',
            'details' => [
                'Notasi terdiri dari 4 karakter lebar pita (misal 200K = 200 kHz, 16K0 = 16 kHz, 2K70 = 2,7 kHz) diikuti minimal 3 karakter klasifikasi dasar.',
                'Karakter ke-1 (Modulasi Pembawa): A = Amplitudo (AM), F = Frekuensi (FM), G = Fasa (PM), J = SSB Suppressed Carrier, D = Amplitudo & Sudut (QAM).',
                'Karakter ke-2 (Sifat Sinyal Pemodulasi): 1 = Satu kanal digital tanpa subcarrier, 2 = Satu kanal digital dengan subcarrier, 3 = Satu kanal analog, 7 = Dua/lebih kanal digital, 8 = Dua/lebih kanal analog.',
                'Karakter ke-3 (Tipe Informasi): A = Telegrafi aural, B = Telegrafi otomatis, C = Faksimili, D = Transmisi data/telemetri, E = Telefoni (suara/siaran), W = Kombinasi.'
            ],
            'key_points' => [
                '16K0F3E = Radio komunikasi suara FM analog konvensional (HT/rig) dengan bandwidth 16 kHz.',
                '200KF8E = Siaran radio FM stereo (multiplexed analog audio) dengan bandwidth 200 kHz.',
                '2K70J3E = Komunikasi suara HF Single Sideband (SSB) dengan bandwidth 2,7 kHz.'
            ]
        ],
        [
            'id' => 'airband-safety',
            'cat' => 'lapangan',
            'category' => 'Teknis Lapangan PFR',
            'icon' => 'fa-plane-up',
            'badge' => '108 – 137 MHz • Safety of Life',
            'title' => 'Proteksi Pita Penerbangan (Airband) & Maritim',
            'summary' => 'Penanganan prioritas tertinggi atas gangguan pada pita navigasi/komunikasi penerbangan (108–137 MHz) dan keselamatan maritim (GMDSS).',
            'relevance' => 'Laporan gangguan dari AirNav/Bandara harus segera ditindaklanjuti PFR (respon cepat) karena menyangkut keselamatan jiwa.',
            'reference' => 'ITU RR Article 4.10 (Safety Services); ICAO Annex 10',
            'details' => [
                'Pita 108–117,975 MHz digunakan untuk sistem navigasi presisi pesawat (VOR dan ILS Localizer) saat mendarat. Pita 118–137 MHz digunakan untuk komunikasi suara VHF antara pilot dan Air Traffic Control (ATC) menggunakan modulasi AM (A3E).',
                'Di sektor maritim, kanal VHF Marine Channel 16 (156,800 MHz) dan frekuensi distress HF/MF (2182 kHz, 4125 kHz, DSC) wajib selalu bersih untuk panggilan darurat.',
                'Sumber gangguan tersering berasal dari pemancar radio FM rusak, kabel distribusi TV/CCTV bocor, LED/switching power supply berkualitas buruk, hingga perangkat maritim ilegal.'
            ],
            'key_points' => [
                'Layanan keselamatan (Safety of Life) tidak boleh terganggu dalam kondisi apa pun.',
                'Modulasi komunikasi suara Airband menggunakan AM (A3E) agar sinyal lemah tetap terdengar dan tidak tertindih capture effect FM.',
                'Tim Montib PFR melakukan pemantauan rutin di sekitar bandara dan pelabuhan.'
            ]
        ],
        [
            'id' => 'direction-finding',
            'cat' => 'lapangan',
            'category' => 'Teknis Lapangan PFR',
            'icon' => 'fa-location-crosshairs',
            'badge' => 'AOA • TDOA • Triangulasi',
            'title' => 'Teknik Direction Finding (DF) & Pelacakan Sumber Sinyal',
            'summary' => 'Metode penentuan arah dan titik koordinat sumber pemancar ilegal atau sumber gangguan menggunakan AOA, TDOA, serta antena directional.',
            'relevance' => 'Keterampilan inti petugas PFR di mobil monitoring maupun saat berjalan kaki (homing) menuju lokasi pemancar.',
            'reference' => 'ITU Handbook on Spectrum Monitoring',
            'details' => [
                'AOA (Angle of Arrival / Watson-Watt / Interferometer): Mengukur sudut datang gelombang radio dari minimal dua atau tiga lokasi berbeda (triangulasi) untuk mendapatkan titik potong posisi pemancar di peta.',
                'TDOA (Time Difference of Arrival): Menggunakan minimal 3 sensor monitoring tersinkronisasi GPS untuk menghitung selisih waktu tiba sinyal. Sangat efektif untuk sinyal digital/pulsed berdurasi singkat.',
                'Homing (Pelacakan Jarak Dekat): Menggunakan spectrum analyzer portabel dan antena Yagi/Log-Periodic di lapangan dengan memperhatikan kekuatan sinyal dan efek pantulan (multipath) di area padat bangunan.'
            ],
            'key_points' => [
                'Perhatikan pantulan bangunan (multipath) saat melakukan bearing di area perkotaan.',
                'Kombinasi sensor tetap (Fixed Monitoring Station) dan mobil monitoring mempercepat lokalisasi gangguan.',
                'Selalu dokumentasikan koordinat, level sinyal, dan rekaman spektrum sebagai barang bukti.'
            ]
        ],
        [
            'id' => 'qos-okupansi',
            'cat' => 'lapangan',
            'category' => 'Teknis Lapangan PFR',
            'icon' => 'fa-signal',
            'badge' => 'QoS & Okupansi Spektrum',
            'title' => 'Pengukuran Okupansi Spektrum & Uji QoS Seluler',
            'summary' => 'Metode evaluasi tingkat kepadatan penggunaan kanal frekuensi (okupansi) serta pengukuran kualitas layanan seluler di lapangan.',
            'relevance' => 'Data okupansi menjadi dasar evaluasi efisiensi spektrum, sedangkan uji QoS memastikan kualitas layanan bagi masyarakat.',
            'reference' => 'ITU-R SM.1880 (Spectrum Occupancy Measurement)',
            'details' => [
                'Pengukuran Okupansi Spektrum (Frequency Channel Occupancy / FCO & Frequency Band Occupancy / FBO) menghitung persentase waktu suatu kanal digunakan di atas ambang batas (threshold) tertentu selama periode pengamatan.',
                'Dalam uji Quality of Service (QoS) seluler, parameter radio yang diukur meliputi RSRP (Reference Signal Received Power, ideal > -95 dBm), RSRQ, dan SINR (kualitas rasio sinyal terhadap gangguan).',
                'Selain parameter radio, uji layanan mengevaluasi kecepatan unduh/unggah (throughput), latensi (ping), serta tingkat keberhasilan akses data dan panggilan suara.'
            ],
            'key_points' => [
                'Penentuan threshold yang tepat sangat krusial dalam pengukuran okupansi agar noise tidak terhitung sebagai sinyal.',
                'SINR tinggi menghasilkan modulasi tinggi (64QAM/256QAM) sehingga kecepatan data pengguna meningkat.',
                'Hasil pengukuran dituangkan dalam laporan teknis monitoring Balmon.'
            ]
        ],
        [
            'id' => 'wifi-iot-srd',
            'cat' => 'teknologi',
            'category' => 'Teknologi & Infrastruktur',
            'icon' => 'fa-wifi',
            'badge' => '2,4 / 5 / 6 GHz • Sub-1 GHz',
            'title' => 'Wi-Fi 6/6E, IoT (LoRaWAN/NB-IoT) & Perangkat Izin Kelas',
            'summary' => 'Perkembangan teknologi nirkabel berdaya rendah seperti Wi-Fi generasi terbaru dan Internet of Things yang beroperasi pada pita izin kelas maupun seluler.',
            'relevance' => 'PFR mengawasi kepatuhan batas daya pancar (EIRP) dan pita frekuensi perangkat izin kelas agar tidak meluber ke dinas berizin.',
            'reference' => 'Regulasi Perangkat Short Range Devices (SRD) & RLAN Indonesia',
            'details' => [
                'Wi-Fi beroperasi pada pita ISM 2,4 GHz dan 5 GHz, serta perkembangan terbaru Wi-Fi 6E/7 yang memanfaatkan sebagian pita 6 GHz secara indoor berdaya rendah (Low Power Indoor / LPI).',
                'Teknologi IoT LPWAN terbagi menjadi jalur berizin seluler (NB-IoT, LTE-M) dan jalur pita izin kelas (LoRaWAN pada sub-1 GHz, misal pita 920–923 MHz di Indonesia).',
                'Perangkat izin kelas wajib mengikuti aturan duty cycle dan batas daya maksimum agar ribuan perangkat dapat berbagi spektrum secara harmonis.'
            ],
            'key_points' => [
                'Pita LoRaWAN di Indonesia ditetapkan pada 920–923 MHz (AS923-2) dengan batas teknis tertentu.',
                'Penggunaan perangkat Wi-Fi luar ruang (outdoor) dengan daya berlebih di pita 5 GHz dapat mengganggu radar cuaca (5,6 GHz) jika fitur DFS dimatikan.',
                'Dynamic Frequency Selection (DFS) wajib aktif pada pita 5 GHz tertentu untuk melindungi radar.'
            ]
        ],
        [
            'id' => 'amplitude-modulation',
            'cat' => 'spektrum',
            'category' => 'Spektrum & Propagasi',
            'icon' => 'fa-wave-square',
            'badge' => 'AM • A3E & J3E (SSB)',
            'title' => 'Amplitude Modulation (AM) & Varian Single Sideband (SSB)',
            'summary' => 'Teknik modulasi di mana amplitudo gelombang pembawa divariasikan mengikuti sinyal informasi, digunakan luas pada siaran MW/SW, pita HF, dan komunikasi penerbangan (Airband).',
            'relevance' => 'PFR memantau sinyal AM/SSB pada pita HF dan Airband (118–137 MHz), termasuk memeriksa indeks modulasi dan emisi sideband.',
            'reference' => 'ITU Radio Regulations Appendix 1; ITU-R SM.328',
            'details' => [
                'Pada Amplitude Modulation (AM) konvensional (DSB-FC / kode emisi A3E), frekuensi pembawa (carrier) tetap konstan sementara amplitudonya berubah sebanding dengan sinyal audio. Spektrumnya terdiri dari carrier, Upper Sideband (USB), dan Lower Sideband (LSB) dengan lebar pita sekitar 2 × f_max.',
                'Untuk efisiensi daya dan spektrum pada pita HF (3–30 MHz), digunakan varian SSB Suppressed Carrier (kode emisi J3E) yang hanya memancarkan salah satu sideband (USB atau LSB) tanpa carrier sehingga bandwidth menyempit menjadi ~2,7 kHz.',
                'Komunikasi suara penerbangan VHF Airband (118–137 MHz) sengaja tetap memakai AM (A3E) karena tidak memiliki capture effect seperti FM—jika dua pesawat memancar bersamaan, sinyal yang lebih lemah masih dapat terdengar oleh ATC.'
            ],
            'key_points' => [
                'Indeks modulasi AM (m) ideal berada di bawah 100% (0 < m ≤ 1); over-modulation (>100%) menimbulkan distorsi dan splatter ke kanal sebelah.',
                'A3E = AM Double Sideband Full Carrier (Siaran MW/SW & Airband); J3E = SSB Suppressed Carrier (Komunikasi HF Maritim/Darat).',
                'Sinyal AM lebih rentan terhadap derau (noise) atmosfer dan interferensi listrik dibanding FM.'
            ]
        ],
        [
            'id' => 'frequency-modulation',
            'cat' => 'spektrum',
            'category' => 'Spektrum & Propagasi',
            'icon' => 'fa-broadcast-tower',
            'badge' => 'FM • F3E & F8E',
            'title' => 'Frequency Modulation (FM) & Aturan Carson Bandwidth',
            'summary' => 'Teknik modulasi yang mengubah frekuensi sesaat gelombang pembawa sesuai amplitudo sinyal informasi, menghasilkan audio jernih dan tahan terhadap gangguan amplitudo.',
            'relevance' => 'PFR rutin mengukur deviasi frekuensi maksimum (±75 kHz untuk FM siaran, ±2,5/5 kHz untuk komunikasi VHF/UHF) dan occupied bandwidth.',
            'reference' => 'ITU-R BS.450; ITU-R SM.328 (Carson’s Rule)',
            'details' => [
                'Pada Frequency Modulation (FM), amplitudo gelombang pembawa dijaga konstan, sedangkan frekuensinya bergeser naik-turun (deviasi frekuensi, Δf) mengikuti tegangan sinyal informasi.',
                'Lebar pita sinyal FM dapat diperkirakan menggunakan Aturan Carson: BW ≈ 2 × (Δf + f_m), di mana Δf adalah deviasi puncak dan f_m adalah frekuensi tertinggi sinyal pemodulasi. Untuk Radio Siaran FM Stereo (Δf = 75 kHz, f_m dengan RDS ~57 kHz), bandwidth-nya sekitar 200–256 kHz.',
                'FM memiliki karakteristik "Capture Effect", yaitu penerima akan mengunci sinyal yang lebih kuat dan menekan sinyal lemah pada frekuensi sama—sangat baik untuk kualitas audio, namun tidak cocok untuk Airband.'
            ],
            'key_points' => [
                'Narrowband FM (NBFM, misal 16K0F3E atau 11K0F3E) dipakai pada radio komunikasi HT/rig VHF dan UHF.',
                'Wideband FM (WBFM, misal 200KF8E) dipakai pada penyiaran radio FM 87,5–108 MHz.',
                'Over-deviation pada pemancar FM menyebabkan pelebaran spektrum dan berpotensi mengganggu kanal tetangga atau Airband.'
            ]
        ],
        [
            'id' => 'teknis-ukur-bandwidth',
            'cat' => 'lapangan',
            'category' => 'Teknis Lapangan PFR',
            'icon' => 'fa-ruler-horizontal',
            'badge' => 'OBW 99% • x-dB • ITU-R SM.443',
            'title' => 'Teknis Pengukuran Bandwidth (OBW, x-dB & Necessary BW)',
            'summary' => 'Prosedur standar ITU untuk mengukur lebar pita emisi radio di lapangan menggunakan Spectrum Analyzer: metode Occupied Bandwidth (99%) dan metode x-dB (-26 dB).',
            'relevance' => 'Menjadi parameter wajib dalam inspeksi teknis stasiun radio dan verifikasi kesesuaian izin (ISR) oleh petugas PFR.',
            'reference' => 'ITU-R SM.328; ITU-R SM.443 (Bandwidth Measurement at Monitoring Stations)',
            'details' => [
                'Radio Regulations membedakan Necessary Bandwidth (lebar pita minimum yang dibutuhkan agar informasi tersampaikan sesuai kelas emisi) dan Occupied Bandwidth (OBW), yaitu lebar pita di mana di luar batas bawah dan atasnya masing-masing hanya tersisa 0,5% dari total daya rata-rata pancaran (metode β/2 = 0,5% atau 99% power bandwidth).',
                'Metode x-dB (umumnya -26 dB di bawah puncak atau referensi 0 dB sinyal) mengukur jarak frekuensi antara titik kiri dan kanan spektrum yang turun sebesar 26 dB. Metode ini cepat dipakai di lapangan saat sinyal bebas dari gangguan kanal sebelah.',
                'Pengaturan Spectrum Analyzer yang tepat sangat menentukan akurasi: RBW (Resolution Bandwidth) umumnya disetel 1%–3% dari perkiraan bandwidth sinyal, VBW ≥ 3× RBW, dan menggunakan detektor RMS atau Peak sesuai standar modulasi.'
            ],
            'key_points' => [
                'OBW 99% (β/2 = 0,5%) adalah metode utama sesuai definisi ITU Radio Regulations Article 1.153.',
                'Jika RBW terlalu besar, hasil ukur bandwidth akan tampak lebih lebar dari aslinya; jika terlalu kecil, waktu sapuan (sweep time) menjadi sangat lambat.',
                'Bandingkan hasil ukur OBW di lapangan dengan nilai bandwidth pada kode kelas emisi di ISR (misal 16K0 = 16 kHz, 200K = 200 kHz).'
            ]
        ],
        [
            'id' => 'identifikasi-sinpo',
            'cat' => 'lapangan',
            'category' => 'Teknis Lapangan PFR',
            'icon' => 'fa-clipboard-check',
            'badge' => 'Kode SINPO • ITU-R SM.1135',
            'title' => 'Identifikasi & Penilaian Kualitas Sinyal Radio dengan SINPO',
            'summary' => 'Sistem pelaporan standar ITU menggunakan 5 parameter skala 1–5 (Signal, Interference, Noise, Propagation, Overall) untuk menilai penerimaan stasiun radio.',
            'relevance' => 'Digunakan PFR saat melakukan monitoring pendengaran (aural monitoring), identifikasi stasiun HF/FM, dan pembuatan laporan pemantauan.',
            'reference' => 'ITU-R SM.1135 (SINPO and SINPFEMO Codes)',
            'details' => [
                'SINPO adalah singkatan dari 5 komponen penilaian masing-masing berskala 1 (terburuk) hingga 5 (terbaik): S (Signal Strength / Kekuatan Sinyal), I (Interference / Gangguan dari stasiun lain), N (Noise / Derau atmosfer atau elektrik), P (Propagation Disturbance / Fading atau gangguan propagasi), dan O (Overall Merit / Nilai kualitas keseluruhan).',
                'Contoh pembacaan: SINPO 45444 berarti sinyal kuat (4), tanpa interferensi stasiun lain (5), sedikit noise (4), propagasi stabil (4), dan kualitas keseluruhan baik (4). Nilai "O" tidak pernah lebih tinggi dari nilai terendah pada S, I, N, atau P.',
                'Untuk pemantauan yang lebih rinci pada jaringan komunikasi tetap/suara, ITU juga menyediakan variasi kode SINPFEMO yang menambahkan penilaian Frequency of fading, Modulation quality, dan Modulation depth.'
            ],
            'key_points' => [
                'Skala I, N, P bernilai 5 artinya TIDAK ADA gangguan/noise/fading (kondisi paling bersih), sedangkan 1 artinya sangat parah/ekstrem.',
                'Kode SINPO sangat berguna saat mengidentifikasi stasiun siaran internasional HF atau memantau kejelasan komunikasi suara maritim/penerbangan.',
                'Catat juga waktu UTC, frekuensi, lokasi pemantauan, dan rekaman audio/call sign sebagai pelengkap laporan SINPO.'
            ]
        ],
        [
            'id' => 'kelas-stasiun-itu',
            'cat' => 'itu_wrc',
            'category' => 'ITU & WRC',
            'icon' => 'fa-tags',
            'badge' => 'Class of Station • ITU RR',
            'title' => 'Kelas Stasiun Radio (Class of Station) dalam Regulasi ITU',
            'summary' => 'Kode dua huruf standar ITU Radio Regulations untuk mengklasifikasikan jenis dan fungsi stasiun radio dalam administrasi frekuensi dan ISR.',
            'relevance' => 'Kode kelas stasiun muncul dalam dokumen ISR, SIMF, dan koordinasi ITU (BR IFIC) yang diperiksa PFR saat verifikasi data stasiun.',
            'reference' => 'ITU Radio Regulations Appendix 4 & Preface to the IFL',
            'details' => [
                'ITU menetapkan simbol kelas stasiun dua huruf untuk membedakan peran setiap stasiun dalam suatu dinas radiokomunikasi.',
                'Dinas Tetap & Bergerak Darat: FX (Fixed Station — titik-ke-titik seperti Microwave Link), FB (Base Station — stasiun induk darat/BTS/repeater), ML (Land Mobile Station — HT/rig kendaraan).',
                'Dinas Penyiaran, Maritim, Penerbangan & Satelit: BC (Sound Broadcasting / Radio FM-AM), BT (Television Broadcasting / TV Digital), FC (Coast Station / Stasiun Pantai), MS (Ship Station / Kapal), FA (Aeronautical Station / ATC), MA (Aircraft Station / Pesawat), serta TC/EC (Earth Station Satelit).'
            ],
            'key_points' => [
                'FX = Fixed (Antar titik tetap); FB = Base (Stasiun pangkal); ML = Land Mobile (Bergerak darat).',
                'BC = Radio Siaran; BT = TV Siaran; FC/MS = Maritim Pantai/Kapal; FA/MA = Penerbangan Darat/Pesawat.',
                'Mengetahui kelas stasiun membantu PFR memastikan kesesuaian antara fungsi perangkat di lapangan dan peruntukan izin.'
            ]
        ],
        [
            'id' => 'callsign-identifikasi',
            'cat' => 'itu_wrc',
            'category' => 'ITU & WRC',
            'icon' => 'fa-id-card',
            'badge' => 'ITU RR Art. 19 • YBA–YBZ',
            'title' => 'Tanda Panggilan (Call Sign) & Identifikasi Pancaran Radio',
            'summary' => 'Ketentuan internasional ITU mengenai kewajiban setiap stasiun radio memancarkan identitas resmi dan alokasi blok prefiks call sign untuk Indonesia.',
            'relevance' => 'Membantu PFR mengidentifikasi asal negara, jenis dinas, dan legalitas stasiun saat melakukan pemantauan spektrum.',
            'reference' => 'ITU Radio Regulations Article 19 (Identification of Stations) & Appendix 42',
            'details' => [
                'Berdasarkan Article 19 ITU Radio Regulations, semua transmisi radio dilarang memancarkan sinyal tanpa identitas yang jelas atau menggunakan identitas palsu/menyesatkan. Stasiun wajib menyebutkan call sign atau identitas resminya secara berkala.',
                'Blok seri call sign internasional yang dialokasikan ITU untuk Indonesia adalah: JZA–JZZ, PKA–POZ, YBA–YBZ, 7AA–7IZ, dan 8AA–8IZ.',
                'Dalam praktiknya di Indonesia: prefiks YB, YC, YD, YE, YF, YG, YH digunakan untuk Amatir Radio (ORARI) sesuai tingkat kecakapan; PK dipakai untuk registrasi pesawat udara; sedangkan stasiun pantai/kapal dan siaran memiliki format identifikasi khusus sesuai dinasnya.'
            ],
            'key_points' => [
                'Pemancar tanpa identitas/call sign (unidentified emission) menjadi indikator awal pancaran ilegal saat monitoring.',
                'Prefiks JZ, PK–PO, YB, 7A–7I, dan 8A–8I adalah blok resmi milik Indonesia di ITU.',
                'Untuk komunikasi maritim modern (AIS/DSC) dan penerbangan (ADS-B/SELCAL), identifikasi juga menggunakan kode MMSI (9 digit) atau ICAO 24-bit address.'
            ]
        ],
        [
            'id' => 'fresnel-zone',
            'cat' => 'spektrum',
            'category' => 'Spektrum & Propagasi',
            'icon' => 'fa-bullseye',
            'badge' => 'Line of Sight • Zona Fresnel',
            'title' => 'Zona Fresnel & Syarat Line of Sight (LoS)',
            'summary' => 'Area elipsoid di sekitar garis lurus antara antena pemancar dan penerima yang minimal 60% bagiannya harus bebas hambatan agar sinyal tidak melemah.',
            'relevance' => 'Saat survei atau verifikasi microwave link, PFR mengevaluasi ketinggian antena dan potensi halangan bangunan/pepohonan pada Zona Fresnel.',
            'reference' => 'ITU-R P.530 (Propagation data for terrestrial line-of-sight systems)',
            'details' => [
                'Meskipun dua antena terlihat saling berhadapan secara visual (Line of Sight), gelombang radio tidak merambat dalam garis tipis melainkan membentuk volume elipsoid tiga dimensi yang disebut Zona Fresnel.',
                'Jika bangunan, bukit, atau tajuk pohon masuk melebihi 40% dari radius Zona Fresnel pertama (F1), gelombang akan mengalami difraksi dan pantulan yang menyebabkan redaman sinyal (fading) cukup besar.',
                'Radius Zona Fresnel bergantung pada jarak lintasan dan frekuensi kerja: semakin rendah frekuensi atau semakin panjang jarak, semakin lebar pula radius Zona Fresnel yang harus dibebaskan.'
            ],
            'key_points' => [
                'Standar rekayasa link microwave mensyaratkan minimal 60% Zona Fresnel pertama bebas dari penghalang (obstacle).',
                'Pantulan permukaan air atau tanah datar di sepanjang lintasan dapat memicu multipath fading.',
                'Penggunaan diversity (space/frequency diversity) membantu menjaga keandalan tautan jarak jauh.'
            ]
        ],
        [
            'id' => 'komunikasi-maritim-gmdss',
            'cat' => 'regulasi_nasional',
            'category' => 'Regulasi Nasional',
            'icon' => 'fa-ship',
            'badge' => '156,8 MHz • Ch. 16 & GMDSS',
            'title' => 'Dinas Bergerak Maritim, VHF Channel 16 & GMDSS',
            'summary' => 'Frekuensi marabahaya dan keselamatan pelayaran internasional di pita VHF maritim (156,800 MHz / Channel 16) serta sistem GMDSS.',
            'relevance' => 'Balmon Samarinda aktif mengawasi dan menertibkan gangguan pada pita maritim mengingat tingginya lalu lintas kapal di Sungai Mahakam dan Selat Makassar.',
            'reference' => 'ITU RR Chapter VII (Distress and Safety) & Appendix 18; SOLAS Chapter IV',
            'details' => [
                'Global Maritime Distress and Safety System (GMDSS) adalah sistem keselamatan pelayaran internasional yang memadukan komunikasi satelit (Inmarsat/Iridium) dan terestrial (MF/HF serta VHF Maritim).',
                'VHF Channel 16 (156,800 MHz) dan DSC Channel 70 (156,525 MHz) dikhususkan untuk panggilan marabahaya (distress), urgensi, dan keselamatan kapal.',
                'Penggunaan perangkat radio maritim oleh pihak tidak berizin atau kebocoran sinyal di sekitar pelabuhan dan alur sungai berisiko membahayakan navigasi kapal.'
            ],
            'key_points' => [
                'Channel 16 (156,8 MHz) wajib dijaga tetap bersih dari komunikasi non-darurat atau pancaran ilegal.',
                'Setiap kapal wajib memiliki MMSI (Maritime Mobile Service Identity) yang terdaftar resmi.',
                'Automatic Identification System (AIS) beroperasi pada 161,975 MHz dan 162,025 MHz untuk pelacakan posisi kapal.'
            ]
        ],
        [
            'id' => 'eirp-erp-dbm',
            'cat' => 'lapangan',
            'category' => 'Teknis Lapangan PFR',
            'icon' => 'fa-gauge-high',
            'badge' => 'dBm • dBi • ERP vs EIRP',
            'title' => 'Memahami dBm, dBi, ERP, dan EIRP dalam Pengukuran',
            'summary' => 'Satuan logaritmik daya pancar dan penguatan antena yang digunakan PFR untuk menilai apakah daya radiasi pemancar sesuai izin ISR.',
            'relevance' => 'Dalam inspeksi pemancar FM, TV, dan microwave, PFR menghitung ERP/EIRP dari daya TX, rugi-rugi kabel (feeder loss), dan gain antena.',
            'reference' => 'ITU-R V.574; Pedoman Pengukuran Parameter Teknis Stasiun Radio',
            'details' => [
                'dBm menyatakan daya absolut terhadap 1 miliwatt (0 dBm = 1 mW; 30 dBm = 1 Watt; 60 dBm = 1 kW), sehingga memudahkan perhitungan perkalian/pembagian daya menjadi penjumlahan/pengurangan.',
                'EIRP (Effective Isotropic Radiated Power) dihitung sebagai: Daya TX (dBm) − Rugi Kabel/Konektor (dB) + Gain Antena (dBi).',
                'ERP (Effective Radiated Power) menggunakan referensi antena dipol setengah gelombang (dBd), dengan selisih konversi EIRP (dBm) = ERP (dBm) + 2,15 dB.'
            ],
            'key_points' => [
                'Setiap kenaikan +3 dB berarti daya berlipat 2 kali, sedangkan +10 dB berarti daya berlipat 10 kali.',
                'EIRP lebih tinggi 2,15 dB dibandingkan ERP untuk pancaran yang sama.',
                'Melebihi batas EIRP/ERP pada ISR dapat memperluas cakupan secara ilegal dan menimbulkan interferensi ke wilayah layanan lain.'
            ]
        ],
        [
            'id' => 'teknologi-5g-imt',
            'cat' => 'teknologi',
            'category' => 'Teknologi & Infrastruktur',
            'icon' => 'fa-bolt-lightning',
            'badge' => '5G NR • Low / Mid / High Band',
            'title' => 'Teknologi 5G NR, Massive MIMO & Spektrum IMT',
            'summary' => 'Arsitektur radio generasi kelima (5G New Radio) dengan lebar pita lebar, Massive MIMO, dan beamforming pada pita Low, Mid, serta mmWave.',
            'relevance' => 'PFR memantau kesiapan pita IMT (seperti 2,3 GHz, 2,6 GHz, 3,5 GHz, dan 700 MHz) agar bebas gangguan menjelang dan selama penggelaran 5G.',
            'reference' => 'ITU-R M.2083 (IMT-2020); 3GPP TS 38.101',
            'details' => [
                '5G New Radio (NR) dirancang untuk tiga skenario utama: eMBB (kecepatan data ultra-tinggi), URLLC (latensi sangat rendah untuk industri/otomasi), dan mMTC (konektivitas masif perangkat IoT).',
                'Spektrum 5G dibagi menjadi tiga lapisan: Low-band (<1 GHz, cakupan luas), Mid-band (1–6 GHz seperti 2,3 GHz & 3,5 GHz, keseimbangan kapasitas dan jangkauan), serta High-band/mmWave (>24 GHz, kapasitas sangat besar).',
                'Penggunaan antena aktif Massive MIMO memungkinkan beamforming—mengarahkan berkas sinyal langsung ke perangkat pengguna sehingga lebih efisien dan minim interferensi.'
            ],
            'key_points' => [
                'TDD (Time Division Duplex) mendominasi pita Mid-band 5G sehingga sinkronisasi frame antar-operator sangat krusial.',
                'Ketidaksinkronan TDD antarpemancar dapat memicu cross-slot interference.',
                'Pengujian 5G di lapangan memerlukan analyzer yang mendukung demodulasi SSB/5G NR.'
            ]
        ],
        [
            'id' => 'izin-amatir-krapi',
            'cat' => 'regulasi_nasional',
            'category' => 'Regulasi Nasional',
            'icon' => 'fa-walkie-talkie',
            'badge' => 'IAR (ORARI) & IKRAP (RAPI)',
            'title' => 'Izin Amatir Radio (IAR) & IKRAP dalam Pengawasan',
            'summary' => 'Perbedaan peruntukan, pita frekuensi, dan aturan penggunaan antara kegiatan Amatir Radio (ORARI) dan Komunikasi Radio Antar Penduduk (RAPI).',
            'relevance' => 'PFR membina dan menertibkan pengguna radio komunitas/amatir agar tidak keluar dari pita izin maupun menyalahgunakan perangkat untuk kepentingan komersial.',
            'reference' => 'Permenkominfo No. 17 Tahun 2018 tentang Kegiatan Amatir Radio dan KRAP',
            'details' => [
                'Izin Amatir Radio (IAR) diberikan kepada perorangan (anggota ORARI) dengan tingkatan Siaga, Penggalang, dan Penegak untuk tujuan eksperimen teknik radio, komunikasi darurat/bencana, dan latih diri.',
                'Izin Komunikasi Radio Antar Penduduk (IKRAP) diberikan kepada anggota RAPI untuk komunikasi sosial kemasyarakatan pada pita frekuensi khusus HF (26,965–27,405 MHz / 11 meter) dan VHF (142,000–143,600 MHz).',
                'Baik IAR maupun IKRAP dilarang keras digunakan untuk menyiarkan berita komersial, hiburan musik/siaran, ataupun memancarkan sinyal di luar alokasi band-plan resminya.'
            ],
            'key_points' => [
                'Pemegang IAR menggunakan call sign prefiks YB/YC/YD/YE/YF/YG/YH, sedangkan IKRAP menggunakan prefiks JZ.',
                'Dalam kondisi bencana alam, komunitas amatir dan RAPI menjadi mitra strategis komunikasi darurat (CORE/Bankom).',
                'Penggunaan power amplifier (booster) melebihi batas daya izin sering menjadi penyebab gangguan TV/radio sekitar.'
            ]
        ],
        [
            'id' => 'smfr-sensor-tetap',
            'cat' => 'lapangan',
            'category' => 'Teknis Lapangan PFR',
            'icon' => 'fa-tower-broadcast',
            'badge' => 'SMFR • Stasiun Tetap & Mobile',
            'title' => 'Sistem Monitor Frekuensi Radio (SMFR) Tetap & Bergerak',
            'summary' => 'Jaringan stasiun pemantauan spektrum otomatis (Fixed Monitoring Station) dan mobil monitoring (Mobile Station) untuk pengawasan 24/7.',
            'relevance' => 'Operator dan PFR Balmon mengoperasikan stasiun tetap maupun mobil monitoring untuk memantau okupansi pita dan melokalisasi pemancar ilegal.',
            'reference' => 'ITU-R Handbook on Spectrum Monitoring (Edisi Terbaru)',
            'details' => [
                'Stasiun Monitor Tetap (Fixed Station) ditempatkan secara strategis di lokasi tinggi atau dekat kawasan padat spektrum untuk merekam spektrum secara kontinu (24/7), mengukur parameter sinyal, serta menyediakan data arah (bearing) jarak jauh.',
                'Stasiun Monitor Bergerak (Mobil Monitoring / Mobile Station) dilengkapi antena teleskopis, receiver sensitivitas tinggi, dan sistem DF bergerak untuk mendatangi langsung area sumber gangguan.',
                'Integrasi beberapa stasiun tetap memungkinkan teknik geolokasi TDOA/AOA secara remote sebelum tim lapangan turun melakukan penertiban fisik.'
            ],
            'key_points' => [
                'Kalibrasi antena dan receiver SMFR wajib dijaga agar hasil pengukuran memiliki kekuatan pembuktian teknis dan hukum.',
                'Pemantauan jarak jauh mempercepat respons awal sebelum tim lapangan diberangkatkan.',
                'Data rekaman spektrum historis membantu membedakan gangguan intermiten (muncul berkala) dan gangguan kontinu.'
            ]
        ]
    ];
}
