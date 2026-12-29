/**
 * MonReport Bilingual Switcher (Indonesia / English)
 * Client-side DOM & attribute translator with lossless ID restoration & SVG flags.
 */
(function () {
    'use strict';

    var STORAGE_KEY = 'monreport_lang';

    var FLAG_SVGS = {
        id: '<svg viewBox="0 0 24 16" width="18" height="13" xmlns="http://www.w3.org/2000/svg"><rect width="24" height="8" y="0" fill="#CE1126"/><rect width="24" height="8" y="8" fill="#FFFFFF"/></svg>',
        en: '<svg viewBox="0 0 60 40" width="18" height="13" xmlns="http://www.w3.org/2000/svg"><rect width="60" height="40" fill="#012169"/><path d="M0,0 L60,40 M60,0 L0,40" stroke="#FFFFFF" stroke-width="8"/><path d="M0,0 L60,40 M60,0 L0,40" stroke="#C8102E" stroke-width="4"/><path d="M30,0 V40 M0,20 H60" stroke="#FFFFFF" stroke-width="12"/><path d="M30,0 V40 M0,20 H60" stroke="#C8102E" stroke-width="7"/></svg>'
    };

    // Multi-word & exact UI phrases (longest-first matching)
    var PHRASES = {
        // Headbar & Profile
        'Menu Navigasi': 'Navigation Menu',
        'Beranda / Dashboard': 'Home / Dashboard',
        'Cari kegiatan, PK, SPT...': 'Search activities, KPI, SPT...',
        'Hapus pencarian': 'Clear search',
        'Akses Cepat': 'Quick Access',
        'Enter untuk buka': 'Enter to open',
        'Navigasi': 'Navigate',
        'Rekap Laporan Terverifikasi': 'Verified Reports Summary',
        'Pilih Tema Tampilan': 'Choose Display Theme',
        'Pilih Tema': 'Choose Theme',
        'Pilih nuansa warna yang paling nyaman untuk bekerja — perubahan diterapkan langsung': 'Choose the most comfortable color palette for working — changes apply immediately',
        'Tema Terang (Light)': 'Light Themes',
        'Bersih & Resmi': 'Clean & Official',
        'Segar & Sejuk': 'Fresh & Cool',
        'Nyaman di Mata': 'Easy on the Eyes',
        'Modern & Elegan': 'Modern & Elegant',
        'Perpaduan Gelap & Terang (Hybrid)': 'Dark & Light Blend (Hybrid)',
        'Navigasi Gelap + Isi Terang': 'Dark Navigation + Light Content',
        'Gelap Lembut (Tidak Pekat)': 'Soft Dark (Not Pitch Black)',
        'Tema Gelap (Dark)': 'Dark Themes',
        'Gelap Studio': 'Studio Dark',
        'Biru Laut Malam': 'Midnight Ocean Blue',
        'Hijau Zamrud Gelap': 'Deep Emerald Green',
        'Ungu Grafit Gelap': 'Deep Graphite Purple',
        'Tema aktif:': 'Active theme:',
        'Diskusi Tim & Petugas Online': 'Team Discussion & Online Officers',
        'Profil Saya': 'My Profile',
        'Kalender Pribadi & To-Do': 'Personal Calendar & To-Do',
        'Kalender Pribadi': 'Personal Calendar',
        'Bahasa Indonesia': 'Indonesian',
        'Pilih Bahasa': 'Select Language',
        'Keluar': 'Logout',

        // Sidebar & Categories
        'Beranda': 'Home',
        'Hub Utama': 'Main Hub',
        'Menu Aplikasi': 'App Menu',
        'Capaian Kinerja': 'Performance Achievement',
        'Capaian PK': 'KPI Achievement',
        'Data Monitoring': 'Monitoring Data',
        'Kegiatan Monitoring': 'Monitoring Activities',
        'Pelaporan dan TTE': 'Reports & E-Sign',
        'Pelaporan & TTE': 'Reports & E-Sign',
        'Pengetahuan PFR': 'PFR Knowledge',
        'Diskusi Tim': 'Team Discussion',
        'Akun Saya': 'My Account',
        'Aplikasi Mobile': 'Mobile App',
        '1. Spektrum SFR': '1. SFR Spectrum',
        '2. Microwave Link': '2. Microwave Link',
        '3. Radio Siaran FM': '3. FM Broadcast Radio',
        '4. TV Digital DVB-T2': '4. DVB-T2 Digital TV',
        '5. Monitor HF': '5. HF Monitoring',
        '6. Perangkat APT': '6. Telecom Devices',
        '7. Penertiban SFR': '7. SFR Enforcement',
        '8. Penertiban APT': '8. Device Enforcement',
        '9. Penugasan Khusus': '9. Special Assignments',
        '10. Gangguan SFR': '10. SFR Interference',
        '11. Kualitas QoS': '11. QoS Quality',
        'Spektrum SFR': 'SFR Spectrum',
        'Radio FM': 'FM Radio',
        'TV Digital': 'Digital TV',
        'Monitor HF': 'HF Monitor',
        'Alat Telkom': 'Telecom Devices',
        'Penertiban SFR': 'SFR Enforcement',
        'Penertiban Alat': 'Device Enforcement',
        'Tugas Lain': 'Other Tasks',
        'Kualitas QoS': 'QoS Quality',
        'Monitoring Spektrum Frekuensi Radio': 'Radio Frequency Spectrum Monitoring',
        'Monitoring Radio Siaran FM': 'FM Broadcast Radio Monitoring',
        'Monitoring TV Digital': 'Digital TV Monitoring',
        'Monitoring HF': 'HF Monitoring',
        'Alat Telekomunikasi': 'Telecom Devices',
        'Penertiban Frekuensi': 'Frequency Enforcement',
        'Penugasan Lainnya': 'Other Assignments',
        'Penanganan Gangguan': 'Interference Handling',
        'Kualitas Layanan (QoS)': 'Quality of Service (QoS)',
        'Pengukuran Kualitas Layanan (QoS)': 'Quality of Service (QoS) Measurement',
        'Inspeksi Microwavelink': 'Microwave Link Inspection',
        'Pengukuran Stasiun Radio Siaran FM': 'FM Broadcast Radio Station Measurement',
        'Pengukuran Stasiun TV Digital': 'Digital TV Station Measurement',
        'Monitoring APT (Alat & Perangkat Telekomunikasi)': 'Telecom Devices Monitoring (APT)',
        'Akses username & password': 'Username & password access',
        'Lapor Gangguan': 'Report Interference',
        'Buka akses akun': 'Open account access',
        'akun terisi': 'accounts filled',
        'Laporan Kegiatan Monitoring': 'Monitoring Activity Reports',
        'Laporan Kegiatan': 'Activity Reports',
        'Verifikasi & TTE': 'Verification & E-Sign',
        'Kalender SPT': 'SPT Calendar',
        'Jadwal SPT': 'SPT Schedule',

        // PK Short & Long Titles & Capaian Kinerja Page
        '8 Sasaran Perjanjian Kinerja': '8 Performance Agreement Targets',
        'Perjanjian Kinerja': 'Performance Agreement',
        'Semua PK': 'All KPIs',
        'Kelola PK': 'Manage KPIs',
        'Buka PK': 'Open KPI',
        'Penerbangan PK Lintas Tahun': 'Cross-Year KPI Flight',
        'Klik titik tahun pada lintasan atau tombol': 'Click a year point on the track or the',
        'untuk berpindah dari satu tahun ke tahun lainnya.': 'button to switch from one year to another.',
        'Terbangkan Pesawat': 'Fly Plane',
        'Salin Tahun Baru': 'Copy New Year',
        'Target dan realisasi Capaian Kinerja Balmon Samarinda': 'Performance Achievement targets and realization for Balmon Samarinda',
        'Informasi Dokumen Penetapan PK Tahun': 'KPI Determination Document Information Year',
        'Kementerian Komunikasi dan Digital RI': 'Ministry of Communication and Digital Affairs of the Republic of Indonesia',
        'UPT Balmon Kelas I Samarinda': 'Balmon Class I Samarinda Technical Implementation Unit',
        'Rincian Realisasi Capaian PK Tiap Indikator': 'KPI Realization Details per Indicator',
        'Rincian Capaian PK': 'KPI Achievement Details',
        'Semua Indikator': 'All Indicators',
        'Capaian Rata-Rata': 'Average Achievement',
        'Indikator Memenuhi': 'Indicators Met',
        'Klik Indikator untuk Buka Rincian': 'Click Indicator to Open Details',
        'Anggaran Monitoring': 'Monitoring Budget',
        'Realisasi Anggaran TA': 'Budget Realization FY',
        'Serapan anggaran kegiatan pemantauan, pengukuran, penertiban & sarpras pengawasan.': 'Budget absorption for monitoring, measurement, enforcement & supervision infrastructure activities.',
        'Total Pagu': 'Total Ceiling',
        'Dana Terpakai': 'Used Funds',
        'Tampilan Penuh': 'Full View',
        'Monitoring SFR': 'SFR Monitoring',
        'Pemeriksaan Stasiun': 'Station Inspection',
        'Gangguan SFR': 'SFR Interference',
        'Monitoring APT': 'APT Monitoring',
        'Tertib APT': 'APT Enforcement',
        'SLA SMFR': 'SMFR SLA',
        'Sanksi Denda': 'Fine Sanctions',
        'QoS Seluler': 'Cellular QoS',

        // Dashboard, Budget & Cards
        'Dashboard Capaian Kinerja dan Kegiatan Monitoring': 'Performance & Monitoring Activities Dashboard',
        'Pilih Tahun Anggaran': 'Select Fiscal Year',
        'Tahun Anggaran': 'Fiscal Year',
        'Rata-Rata Capaian PK': 'Average KPI Achievement',
        'Realisasi Anggaran': 'Budget Realization',
        'Total Pagu Anggaran (Rp)': 'Total Budget Ceiling (Rp)',
        'Total Realisasi Anggaran (Rp)': 'Total Budget Realization (Rp)',
        'Catatan (Opsional)': 'Notes (Optional)',
        'Simpan Realisasi': 'Save Realization',
        'Perjalanan Dinas & Operasional': 'Official Travel & Operations',
        'Jumlah Laporan Masuk': 'Total Incoming Reports',
        'Lihat Kalender Kegiatan': 'View Activity Calendar',
        'Lihat Kalender': 'View Calendar',
        'Target ISR Termonitor': 'Monitored ISR Targets',
        'Matriks Sebaran Kab/Kota × Dinas': 'Regency/City × Service Matrix',
        'Realisasi per Kab/Kota': 'Realization per Regency/City',
        'Realisasi per Dinas': 'Realization per Service',
        'Total Laporan': 'Total Reports',
        'Laporan Masuk': 'Incoming Reports',
        'Laporan Selesai': 'Completed Reports',
        'Laporan selesai': 'completed reports',
        'Menunggu Verifikasi': 'Awaiting Verification',
        'Terverifikasi': 'Verified',
        'Target Tercapai': 'Target Achieved',
        'Tercapai': 'Achieved',
        'Belum Tercapai': 'Not Yet Achieved',
        'Rekap Kumulatif': 'Cumulative Summary',
        'Rekapitulasi': 'Recapitulation',

        // Filters, Status & Actions
        'Semua Bulan': 'All Months',
        'Pilih Bulan': 'Select Month',
        'Semua Kab/Kota': 'All Regency/City',
        'Semua Dinas': 'All Services',
        'Semua Kegiatan': 'All Activities',
        'Semua Petugas': 'All Officers',
        'Semua Status': 'All Statuses',
        'TTE Kabalmon': 'Head E-Sign',
        'ACC Katim': 'Team Lead Approved',
        'Update Target ISR': 'Update ISR Target',
        'Ekspor CSV': 'Export CSV',
        'Cetak Lembar Ini': 'Print This Sheet',
        'Lihat Semua': 'View All',
        'Tambah Laporan': 'Add Report',
        'Buat Laporan': 'Create Report',
        'Simpan Perubahan': 'Save Changes',
        'Simpan Draft': 'Save Draft',
        'Kirim Laporan': 'Submit Report',
        'Tidak ada data': 'No data available',
        'Belum ada data': 'No data yet',

        // Verification & Queue Page
        'Distribusi Laporan': 'Report Distribution',
        'Klik untuk filter': 'Click to filter',
        'Sudah di TTE': 'E-Signed',
        'Sudah TTE': 'E-Signed',
        'Tunggu Katim': 'Await Team Lead',
        'Menunggu Katim': 'Awaiting Team Lead',
        'Menunggu Kabalmon': 'Awaiting Head',
        'Perlu Revisi': 'Needs Revision',
        'Perlu Tindakan Anda': 'Action Required',
        'Buka Antrean': 'Open Queue',
        'Semua tugas Anda beres': 'All your tasks are done',
        'Siap Anda TTE / Sahkan': 'Ready for E-Sign / Approval',
        'Draft / Revisi Anda': 'Your Drafts / Revisions',
        'Peran Aktif': 'Active Role',
        'Petugas PFR': 'PFR Officer',
        'total global': 'global total',

        // Personal Calendar & Agenda Page
        'Kalender & Agenda Terpadu': 'Integrated Calendar & Agenda',
        'Hari Tugas Tahun': 'Duty Days Year',
        'Kalender Saya': 'My Calendar',
        'Hari Ini': 'Today',
        'Tgl Ini': 'Today',
        'To-Do Harian': 'Daily To-Do',
        'Catatan pekerjaan harian...': 'Daily work notes...',
        'Cari SPT / agenda / to-do...': 'Search SPT / agenda / to-do...',
        'Belum ada catatan pekerjaan.': 'No work notes yet.',
        'Rekap Penugasan SPT Tahun': 'SPT Assignment Summary Year',
        'SPT Jadwal Kantor': 'Office SPT Schedule',
        'Tgl SPT': 'SPT Date',
        'Untuk / Uraian': 'Purpose / Description',
        'Tujuan / Lokasi': 'Destination / Location',
        'Tgl Berangkat': 'Departure Date',
        'Tgl Kembali': 'Return Date',
        'Pelaksana / Tim': 'Officers / Team',
        'Posko Natal dan Tahun Baru': 'Christmas & New Year Post',

        // Profile / My Account Page
        'Profil Petugas': 'Officer Profile',
        'Pilih Foto Baru': 'Choose New Photo',
        'Ganti Foto Profil': 'Change Profile Photo',
        'Kembalikan ke avatar default': 'Restore default avatar',
        'Foto baru dipilih': 'New photo selected',
        'Simpan Foto Sekarang': 'Save Photo Now',
        'Belum diisi': 'Not filled yet',
        'Pengaturan Data Akun': 'Account Data Settings',
        'Perbarui foto profil, kontak dinas, dan kata sandi akun Anda': 'Update your profile photo, official contact, and account password',
        'Nama Lengkap': 'Full Name',
        'NIP Dinas': 'Official Employee ID (NIP)',
        'Email Dinas (Komdigi)': 'Official Email (Komdigi)',
        'Nomor Telepon / WhatsApp (Opsional)': 'Phone / WhatsApp Number (Optional)',
        'Ganti Kata Sandi (Opsional)': 'Change Password (Optional)',
        'Kata Sandi Saat Ini': 'Current Password',
        'Isi hanya jika ingin ganti password': 'Fill only if changing password',
        'Kata Sandi Baru': 'New Password',
        'Kata sandi baru': 'New password',
        'Simpan Perubahan Profil': 'Save Profile Changes',

        // Team Discussion Page
        'Obrolan': 'Chat',
        'Total Personil': 'Total Personnel',
        'Online Sekarang': 'Online Now',
        'Petugas Aktif': 'Active Officers',
        'Tim Montib': 'Montib Team',
        'Tim Sarpras': 'Sarpras Team',
        'Tim Kualid': 'Kualid Team',
        'Daftar Tim Monitoring Balmon Samarinda': 'Balmon Samarinda Monitoring Team Directory',
        'Personel Ditampilkan': 'Personnel Shown',
        'Cari nama pegawai...': 'Search staff name...',
        'Filter Tim Kerja:': 'Filter Work Team:',
        'Tidak ada personil yang sesuai filter': 'No personnel match the filter',
        'Pilih Personil Balmon': 'Select Balmon Personnel',
        'Interaksi & Komunikasi': 'Interaction & Communication',
        'Forum Koordinasi Tim': 'Team Coordination Forum',
        'Semua Petugas menerima pesan ini': 'All Officers receive this message',
        'Semua pegawai menerima pesan ini': 'All staff receive this message',
        'Pegawai Aktif': 'Active Staff',
        'Grup Tim': 'Team Groups',
        'Semua Tim Kerja': 'All Work Teams',
        'Pesan Langsung': 'Direct Messages',
        'Cari grup atau nama...': 'Search group or name...',
        'Ketik pesan untuk tim...': 'Type a message for the team...',
        'Ketik pesan koordinasi...': 'Type a coordination message...',
        'Ketik pesan koordinasi untuk seluruh Tim Kerja Balmon...': 'Type a coordination message for all Balmon Work Teams...',
        'Memuat riwayat percakapan...': 'Loading chat history...',
        'Anggota': 'Members',

        // Mobile App Download Page
        'Unduh file APK resmi MonReport untuk perangkat Android 7.0+': 'Download the official MonReport APK file for Android 7.0+ devices',
        'Unduh Android': 'Download Android',
        'Buka MonReport di browser Safari iPhone/iPad, ketuk ikon Bagikan (Share), lalu pilih Add to Home Screen untuk memasang di layar utama.': 'Open MonReport in the iPhone/iPad Safari browser, tap the Share icon, then select Add to Home Screen to install on your home screen.',
        'layar utama': 'home screen',
        'Infrastruktur Digital': 'Digital Infrastructure',
        'Tahun Baru': 'New Year',
        'dalam rangka': 'for',
        'Melaksanakan': 'Conducting',
        '(Saya)': '(Me)',

        // Table Headers
        'Nama Kegiatan': 'Activity Name',
        'Nomor SPT': 'SPT Number',
        'Tanggal Mulai': 'Start Date',
        'Tanggal Selesai': 'End Date',
        'Tanggal Input': 'Input Date',
        'Kab/Kota': 'Regency/City',
        'Tim Pelaksana': 'Execution Team',
        'Unit Kerja': 'Work Unit',
        'Jenis Kegiatan': 'Activity Type',

        // Form Sections
        'Dasar Penugasan Lapangan': 'Field Assignment Basis',
        'Surat Perintah Tugas': 'Assignment Order',
        'Petugas Pelaksana': 'Field Officers',
        'Data Teknis': 'Technical Data',
        'Dokumentasi': 'Documentation',
        'Lampiran': 'Attachment',

        // Months
        'Januari': 'January',
        'Februari': 'February',
        'Maret': 'March',
        'April': 'April',
        'Mei': 'May',
        'Juni': 'June',
        'Juli': 'July',
        'Agustus': 'August',
        'September': 'September',
        'Oktober': 'October',
        'November': 'November',
        'Desember': 'December'
    };

    // Word-level fallback dictionary (Indonesian -> English, lowercase keys)
    var WORDS = {
        'sisa': 'remaining',
        'informasi': 'information',
        'penetapan': 'determination',
        'ukuran': 'size',
        'resmi': 'official',
        'ketuk': 'tap',
        'ikon': 'icon',
        'bagikan': 'share',
        'lalu': 'then',
        'memasang': 'install',
        'layar': 'screen',
        'utama': 'main',
        'personil': 'personnel',
        'personel': 'personnel',
        'pimpinan': 'leadership',
        'obrolan': 'chat',
        'org': 'staff',
        'opsional': 'optional',
        'terpadu': 'integrated',
        'harian': 'daily',
        'pekerjaan': 'work',
        'saya': 'me',
        'sn': 'mo',
        'sl': 'tu',
        'rb': 'we',
        'km': 'th',
        'jm': 'fr',
        'sb': 'sa',
        'mg': 'su',
        'sel': 'tue',
        'des': 'dec',
        'distribusi': 'distribution',
        'tindakan': 'action',
        'antrean': 'queue',
        'tugas': 'tasks',
        'beres': 'done',
        'siap': 'ready',
        'peran': 'role',
        'tunggu': 'wait',
        'perlu': 'needs',
        'sahkan': 'approve',
        'akun': 'account',
        'akses': 'access',
        'terisi': 'filled',
        'lapor': 'report',
        'alat': 'device',
        'telekomunikasi': 'telecommunications',
        'inspeksi': 'inspection',
        'dana': 'funds',
        'terpakai': 'used',
        'kelola': 'manage',
        'salin': 'copy',
        'klik': 'click',
        'memenuhi': 'met',
        'pemantauan': 'monitoring',
        'pengukuran': 'measurement',
        'pengawasan': 'supervision',
        'sarpras': 'infrastructure',
        'serapan': 'absorption',
        'penerbangan': 'flight',
        'lintas': 'cross',
        'lintasan': 'track',
        'titik': 'point',
        'tombol': 'button',
        'terbangkan': 'fly',
        'pesawat': 'plane',
        'berpindah': 'switch',
        'satu': 'one',
        'baru': 'new',
        'semua': 'all',
        'rutin': 'routine',
        'termonitor': 'monitored',
        'belum': 'pending',
        'sudah': 'already',
        'selesai': 'completed',
        'proses': 'in progress',
        'menunggu': 'waiting',
        'ditolak': 'rejected',
        'revisi': 'revision',
        'disahkan': 'approved',
        'sah': 'verified',
        'unduh': 'download',
        'hapus': 'delete',
        'simpan': 'save',
        'batal': 'cancel',
        'tutup': 'close',
        'kembali': 'back',
        'kirim': 'submit',
        'cetak': 'print',
        'cari': 'search',
        'buka': 'open',
        'lihat': 'view',
        'tambah': 'add',
        'buat': 'create',
        'ubah': 'edit',
        'unggah': 'upload',
        'pilih': 'select',
        'laporan': 'report',
        'pelaporan': 'reports',
        'kegiatan': 'activity',
        'kalender': 'calendar',
        'jadwal': 'schedule',
        'anggaran': 'budget',
        'pagu': 'ceiling',
        'realisasi': 'realization',
        'capaian': 'achievement',
        'kinerja': 'performance',
        'indikator': 'indicator',
        'sasaran': 'target',
        'perjanjian': 'agreement',
        'persentase': 'percentage',
        'grafik': 'chart',
        'tabel': 'table',
        'kartu': 'card',
        'statistik': 'statistics',
        'ringkasan': 'summary',
        'rincian': 'details',
        'detail': 'detail',
        'catatan': 'notes',
        'keterangan': 'notes',
        'dokumen': 'document',
        'berkas': 'files',
        'formulir': 'form',
        'judul': 'title',
        'tanggal': 'date',
        'bulan': 'month',
        'tahun': 'year',
        'minggu': 'week',
        'hari': 'day',
        'jam': 'hour',
        'lokasi': 'location',
        'frekuensi': 'frequency',
        'spektrum': 'spectrum',
        'stasiun': 'station',
        'pemeriksaan': 'inspection',
        'penertiban': 'enforcement',
        'gangguan': 'interference',
        'kualitas': 'quality',
        'layanan': 'service',
        'penugasan': 'assignment',
        'khusus': 'special',
        'lainnya': 'other',
        'perangkat': 'devices',
        'siaran': 'broadcast',
        'dinas': 'service',
        'petugas': 'officer',
        'pegawai': 'staff',
        'anggota': 'member',
        'progres': 'progress',
        'aksi': 'action',
        'masuk': 'incoming',
        'keluar': 'outgoing',
        'aktif': 'active',
        'nonaktif': 'inactive',
        'tersedia': 'available',
        'kosong': 'empty',
        'berhasil': 'succeeded',
        'gagal': 'failed',
        'wajib': 'required',
        'opsional': 'optional',
        'halaman': 'page',
        'baris': 'rows',
        'menampilkan': 'showing',
        'entri': 'entries',
        'sebelumnya': 'previous',
        'berikutnya': 'next',
        'pertama': 'first',
        'terakhir': 'last',
        'terbaru': 'latest',
        'selengkapnya': 'read more',
        'notifikasi': 'notifications',
        'pesan': 'messages',
        'profil': 'profile',
        'pengaturan': 'settings',
        'akun': 'account',
        'aplikasi': 'app',
        'tampilan': 'view',
        'penuh': 'full',
        'cepat': 'quick',
        'daftar': 'list',
        'jumlah': 'total',
        'rata-rata': 'average',
        'contoh': 'example',
        'dan': 'and',
        'atau': 'or',
        'untuk': 'for',
        'dengan': 'with',
        'tanpa': 'without',
        'dari': 'from',
        'pada': 'on',
        'oleh': 'by',
        'yang': 'that',
        'di': 'in',
        'ke': 'to',
        'sampai': 'to',
        'hingga': 'until',
        'per': 'per',
        'ini': 'this',
        'itu': 'that',
        'anda': 'you',
        'kami': 'we',
        'tidak': 'not',
        'ada': 'available'
    };

    var PHRASE_KEYS = Object.keys(PHRASES).sort(function (a, b) {
        return b.length - a.length;
    });

    var WORD_KEYS = Object.keys(WORDS).sort(function (a, b) {
        return b.length - a.length;
    });
    var WORD_REGEX = new RegExp('\\b(' + WORD_KEYS.map(function (w) {
        return w.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    }).join('|') + ')\\b', 'gi');

    var originalTextMap = new WeakMap();
    var observer = null;
    var applyTimer = null;

    function getLang() {
        try {
            var v = localStorage.getItem(STORAGE_KEY);
            if (v === 'en' || v === 'id') return v;
        } catch (e) {}
        var m = document.cookie.match(/(?:^|;\s*)monreport_lang=(en|id)/);
        return m ? m[1] : 'id';
    }

    function setLang(lang) {
        lang = (lang === 'en') ? 'en' : 'id';
        try { localStorage.setItem(STORAGE_KEY, lang); } catch (e) {}
        document.cookie = 'monreport_lang=' + lang + '; path=/; max-age=31536000; SameSite=Lax';
        document.documentElement.setAttribute('lang', lang);
        if (window.location.pathname.indexOf('pengetahuan_pfr.php') !== -1) {
            window.location.reload();
            return;
        }
        updateSwitcherUI(lang);
        applyLanguage(lang);
    }

    function matchCase(source, replacement) {
        if (!source) return replacement;
        if (source === source.toUpperCase() && source !== source.toLowerCase()) {
            return replacement.toUpperCase();
        }
        var first = source.charAt(0);
        if (first === first.toUpperCase() && first !== first.toLowerCase()) {
            return replacement.charAt(0).toUpperCase() + replacement.slice(1);
        }
        return replacement;
    }

    function translateString(str) {
        if (!str || !str.trim()) return str;
        var trimmed = str.trim();

        // 1. Exact phrase match
        if (Object.prototype.hasOwnProperty.call(PHRASES, trimmed)) {
            return str.replace(trimmed, PHRASES[trimmed]);
        }

        // 2. Longest-first phrase replacement using placeholder tokens
        var tokens = [];
        var work = str;
        for (var i = 0; i < PHRASE_KEYS.length; i++) {
            var k = PHRASE_KEYS[i];
            if (work.toLowerCase().indexOf(k.toLowerCase()) === -1) continue;
            var escaped = k.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
            var re = new RegExp('(^|[\\s(\\[,:;/•-])(' + escaped + ')(?=$|[\\s)\\],:;/•-])', 'gi');
            work = work.replace(re, function (full, prefix, matched) {
                var token = '\u0000T' + tokens.length + '\u0000';
                tokens.push(matchCase(matched, PHRASES[k]));
                return prefix + token;
            });
        }

        // 3. Word-level fallback on remaining untranslated text (preserve ALL-CAPS acronyms like ITU, PK, SFR)
        work = work.replace(WORD_REGEX, function (matched) {
            if (matched === matched.toUpperCase() && matched.length >= 2) return matched;
            var lower = matched.toLowerCase();
            if (!Object.prototype.hasOwnProperty.call(WORDS, lower)) return matched;
            return matchCase(matched, WORDS[lower]);
        });

        // 4. Restore phrase tokens
        for (var t = 0; t < tokens.length; t++) {
            work = work.replace('\u0000T' + t + '\u0000', tokens[t]);
        }

        return work;
    }

    function shouldSkipElement(el) {
        if (!el || el.nodeType !== 1) return true;
        var tag = el.tagName;
        if (tag === 'SCRIPT' || tag === 'STYLE' || tag === 'NOSCRIPT' || tag === 'CODE' || tag === 'PRE' || tag === 'TEXTAREA') {
            return true;
        }
        if (el.classList && (el.classList.contains('notranslate') || el.classList.contains('sfr-sheet') || el.classList.contains('material-symbols-outlined') || el.classList.contains('material-icons'))) {
            return true;
        }
        if (el.closest && el.closest('.notranslate, .sfr-sheet, .material-symbols-outlined, .material-icons, #mainChatContainer .bg-white, #mainChatContainer .bg-primary')) {
            return true;
        }
        return false;
    }

    function processRoot(root, lang) {
        if (!root) return;
        var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, {
            acceptNode: function (node) {
                if (!node.nodeValue || !node.nodeValue.trim()) return NodeFilter.FILTER_REJECT;
                if (shouldSkipElement(node.parentElement)) return NodeFilter.FILTER_REJECT;
                return NodeFilter.FILTER_ACCEPT;
            }
        });

        var node;
        while ((node = walker.nextNode())) {
            if (!originalTextMap.has(node)) {
                originalTextMap.set(node, node.nodeValue);
            }
            var orig = originalTextMap.get(node);
            if (lang === 'en') {
                var tr = translateString(orig);
                if (node.nodeValue !== tr) node.nodeValue = tr;
            } else {
                if (node.nodeValue !== orig) node.nodeValue = orig;
            }
        }

        // Translate placeholder, title, aria-label attributes
        var attrEls = root.querySelectorAll('[placeholder], [title], [aria-label]');
        for (var i = 0; i < attrEls.length; i++) {
            var el = attrEls[i];
            if (shouldSkipElement(el)) continue;
            ['placeholder', 'title', 'aria-label'].forEach(function (attr) {
                var cur = el.getAttribute(attr);
                if (!cur) return;
                var origKey = 'data-i18n-orig-' + attr;
                if (!el.hasAttribute(origKey)) {
                    el.setAttribute(origKey, cur);
                }
                var origVal = el.getAttribute(origKey);
                if (lang === 'en') {
                    var trVal = translateString(origVal);
                    if (cur !== trVal) el.setAttribute(attr, trVal);
                } else {
                    if (cur !== origVal) el.setAttribute(attr, origVal);
                }
            });
        }
    }

    function applyLanguage(lang) {
        if (observer) observer.disconnect();
        processRoot(document.body, lang);
        if (lang === 'en') {
            startObserver();
        }
    }

    function startObserver() {
        if (!window.MutationObserver || !document.body) return;
        if (!observer) {
            observer = new MutationObserver(function () {
                if (getLang() !== 'en') return;
                clearTimeout(applyTimer);
                applyTimer = setTimeout(function () {
                    applyLanguage('en');
                }, 120);
            });
        }
        observer.observe(document.body, { childList: true, subtree: true });
    }

    function updateSwitcherUI(lang) {
        var codeEl = document.getElementById('mrLangCurrentCode');
        if (codeEl) codeEl.textContent = lang.toUpperCase();

        var flagEl = document.getElementById('mrLangCurrentFlag');
        if (flagEl && FLAG_SVGS[lang]) {
            flagEl.innerHTML = FLAG_SVGS[lang];
        }

        var items = document.querySelectorAll('[data-mr-lang]');
        for (var i = 0; i < items.length; i++) {
            var item = items[i];
            var isMatch = item.getAttribute('data-mr-lang') === lang;
            item.classList.toggle('active', isMatch);
            var chk = item.querySelector('.mr-lang-check');
            if (chk) chk.style.opacity = isMatch ? '1' : '0';
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        var lang = getLang();
        document.documentElement.setAttribute('lang', lang);
        updateSwitcherUI(lang);

        var items = document.querySelectorAll('[data-mr-lang]');
        for (var i = 0; i < items.length; i++) {
            items[i].addEventListener('click', function (e) {
                e.preventDefault();
                var chosen = this.getAttribute('data-mr-lang');
                setLang(chosen);
            });
        }

        if (lang === 'en') {
            applyLanguage('en');
        }
    });

    window.MonReportI18n = {
        getLang: getLang,
        setLang: setLang
    };
})();
