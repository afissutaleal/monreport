/**
 * MonReport Bilingual Switcher (Indonesia / English)
 * Client-side DOM & attribute translator with lossless ID restoration.
 */
(function () {
    'use strict';

    var STORAGE_KEY = 'monreport_lang';

    // Exact & phrase dictionary (Indonesian -> English)
    // Ordered/matched longest-first for sub-phrases when needed.
    var DICT = {
        // Headbar & Profile
        'Akses Cepat': 'Quick Access',
        'Enter untuk buka': 'Enter to open',
        'Navigasi': 'Navigate',
        'Rekap Laporan Terverifikasi': 'Verified Reports Summary',
        'Pilih Tema Tampilan': 'Choose Display Theme',
        'Pilih Tema': 'Choose Theme',
        'Diskusi Tim & Petugas Online': 'Team Discussion & Online Officers',
        'Profil Saya': 'My Profile',
        'Kalender Pribadi & To-Do': 'Personal Calendar & To-Do',
        'Bahasa': 'Language',
        'Pilih Bahasa': 'Select Language',
        'Bahasa Indonesia': 'Indonesian',
        'Keluar': 'Logout',

        // Sidebar & Mobile Dock
        'Beranda': 'Home',
        'Hub Utama': 'Main Hub',
        'Capaian Kinerja': 'Performance',
        'Kegiatan Monitoring': 'Monitoring Activities',
        'Pelaporan': 'Reports',
        'Kalender': 'Calendar',
        'Kalender SPT': 'SPT Calendar',
        'Jadwal SPT': 'SPT Schedule',
        'Monitoring SFR': 'SFR Monitoring',
        'Monitor SFR': 'SFR Monitor',
        'Microwavelink': 'Microwave Link',
        'Radio FM': 'FM Radio',
        'TV Digital': 'Digital TV',
        'Monitoring HF': 'HF Monitoring',
        'Monitor HF': 'HF Monitor',
        'Alat Telekomunikasi': 'Telecom Devices',
        'Penertiban Frekuensi': 'Frequency Enforcement',
        'Penertiban Alat': 'Device Enforcement',
        'Penugasan Lainnya': 'Other Assignments',
        'Penanganan Gangguan': 'Interference Handling',
        'Kualitas Layanan (QoS)': 'Quality of Service (QoS)',
        'Laporan Kegiatan': 'Activity Reports',
        'Laporan Kegiatan Monitoring': 'Monitoring Activity Reports',
        'Verifikasi & TTE': 'Verification & E-Sign',
        'Verifikasi': 'Verification',
        'Data Master': 'Master Data',
        'Pengaturan': 'Settings',

        // Common UI, Filters, Buttons & Status
        'Semua': 'All',
        'Rutin': 'Routine',
        'SBK': 'SBK',
        'Termonitor': 'Monitored',
        'Belum': 'Pending',
        'Target': 'Target',
        'Realisasi': 'Realization',
        'Tercapai': 'Achieved',
        'Selesai': 'Completed',
        'Proses': 'In Progress',
        'Draft': 'Draft',
        'Submitted': 'Submitted',
        'Disahkan': 'Approved',
        'TTE Kabalmon': 'Head E-Sign',
        'ACC Katim': 'Team Lead Approved',
        'Menunggu': 'Waiting',
        'Ditolak': 'Rejected',
        'Revisi': 'Revision',
        'Unduh': 'Download',
        'Preview': 'Preview',
        'Edit': 'Edit',
        'Hapus': 'Delete',
        'Simpan': 'Save',
        'Batal': 'Cancel',
        'Tutup': 'Close',
        'Kembali': 'Back',
        'Kirim': 'Submit',
        'Cetak': 'Print',
        'Cetak Lembar Ini': 'Print This Sheet',
        'Ekspor CSV': 'Export CSV',
        'Update Target ISR': 'Update ISR Target',
        'Semua Bulan': 'All Months',
        'Pilih Bulan': 'Select Month',
        'Semua Kab/Kota': 'All Regency/City',
        'Semua Dinas': 'All Services',
        'Semua Kegiatan': 'All Activities',
        'Semua Petugas': 'All Officers',
        'Cari': 'Search',
        'Lihat Semua': 'View All',
        'Buka': 'Open',
        'Detail': 'Detail',

        // Table Headers
        'No': 'No',
        'Nama Kegiatan': 'Activity Name',
        'Nomor SPT': 'SPT Number',
        'Tanggal Mulai': 'Start Date',
        'Tanggal Selesai': 'End Date',
        'Kab/Kota': 'Regency/City',
        'Tanggal Input': 'Input Date',
        'Tanggal': 'Date',
        'Status': 'Status',
        'Aksi': 'Action',
        'Progres': 'Progress',
        'Judul': 'Title',
        'Petugas': 'Officer',
        'Tim Pelaksana': 'Execution Team',
        'Dinas': 'Service',
        'Frekuensi': 'Frequency',
        'Lokasi': 'Location',
        'Keterangan': 'Notes',

        // Dashboard & Cards
        'Target ISR Termonitor': 'Monitored ISR Targets',
        'Matriks Sebaran Kab/Kota × Dinas': 'Regency/City × Service Matrix',
        'Realisasi per Kab/Kota': 'Realization per Regency/City',
        'Realisasi per Dinas': 'Realization per Service',
        'Total Laporan': 'Total Reports',
        'Laporan Masuk': 'Incoming Reports',
        'Menunggu Verifikasi': 'Awaiting Verification',
        'Terverifikasi': 'Verified',
        'Ringkasan': 'Summary',
        'Grafik': 'Chart',
        'Statistik': 'Statistics',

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

    var PHRASE_KEYS = Object.keys(DICT).sort(function (a, b) {
        return b.length - a.length;
    });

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
        updateSwitcherUI(lang);
        applyLanguage(lang);
    }

    function translateString(str) {
        if (!str || !str.trim()) return str;
        var trimmed = str.trim();

        // Direct exact match
        if (Object.prototype.hasOwnProperty.call(DICT, trimmed)) {
            return str.replace(trimmed, DICT[trimmed]);
        }

        // Prefix/label match like "Termonitor: 2.037 • Belum: 149" or "Draft (4)"
        var out = str;
        for (var i = 0; i < PHRASE_KEYS.length; i++) {
            var k = PHRASE_KEYS[i];
            if (out.indexOf(k) === -1) continue;
            // Word/boundary-safe replacement for short words
            var escaped = k.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
            var re = new RegExp('(^|[\\s(\\[,:;/•-])' + escaped + '(?=$|[\\s)\\],:;/•-])', 'g');
            out = out.replace(re, function (full, p1) {
                return p1 + DICT[k];
            });
        }
        return out;
    }

    function shouldSkipElement(el) {
        if (!el || el.nodeType !== 1) return true;
        var tag = el.tagName;
        if (tag === 'SCRIPT' || tag === 'STYLE' || tag === 'NOSCRIPT' || tag === 'CODE' || tag === 'PRE' || tag === 'TEXTAREA') {
            return true;
        }
        if (el.classList && (el.classList.contains('notranslate') || el.classList.contains('sfr-sheet'))) {
            return true;
        }
        if (el.closest && el.closest('.notranslate, .sfr-sheet')) {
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
