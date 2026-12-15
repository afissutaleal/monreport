function escapeHtmlText(str) {
    if (!str) return '';
    return String(str).replace(/[&<>"']/g, function(m) {
        return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'}[m];
    });
}

function selectMonthRealtime(m) {
    m = parseInt(m);
    if (isNaN(m) || m < 0 || m > 12) m = 0;
    const data = pkRealtimeData[m];
    if (!data) return;

    // 1. Update active class on toolbar pills
    document.querySelectorAll('.pk-month-pill').forEach(function(pill) {
        const pillM = parseInt(pill.getAttribute('data-month'));
        if (pillM === m) {
            pill.classList.add('active');
        } else {
            pill.classList.remove('active');
        }
    });

    // 2. Update filter period label
    const labelEl = document.getElementById('filter-period-label-text');
    if (labelEl && data.period_label) {
        labelEl.textContent = data.period_label;
    }

    // 3. Update PK.1
    if (currentPkCode === 'PK.1') {
        const sTitle = document.getElementById('pk1-section-title');
        if (sTitle && data.section_title) {
            sTitle.innerHTML = '<i class="material-symbols-outlined text-primary fs-18 me-1">checklist</i> ' + escapeHtmlText(data.section_title);
        }
        const sSub = document.getElementById('pk1-section-subtitle');
        if (sSub && data.section_subtitle) {
            sSub.innerHTML = data.section_subtitle;
        }

        // Param 1
        const p1Badge = document.getElementById('pk1-param1-badge');
        if (p1Badge) {
            p1Badge.className = 'badge ' + data.param1_badge_class + ' fs-10 px-2 py-0.5 rounded-pill';
            p1Badge.innerHTML = data.param1_badge_text;
        }
        const p1Val = document.getElementById('pk1-param1-value');
        if (p1Val) p1Val.innerHTML = data.param1_value;
        const p1Title = document.getElementById('pk1-param1-title');
        if (p1Title) p1Title.textContent = data.param1_title;
        const p1Desc = document.getElementById('pk1-param1-desc');
        if (p1Desc) {
            p1Desc.textContent = data.param1_desc;
            p1Desc.title = data.param1_desc;
        }

        // Param 2: ISR
        const p2Badge = document.getElementById('pk1-param2-badge');
        if (p2Badge) {
            p2Badge.className = 'badge ' + data.param2_badge_class + ' fs-10 px-2 py-0.5 rounded-pill';
            p2Badge.innerHTML = data.param2_badge_text;
        }
        const p2Val = document.getElementById('pk1-param2-value');
        if (p2Val) {
            p2Val.className = 'fw-bold mb-1 ' + (data.param2_value_class || 'text-dark');
            p2Val.innerHTML = data.param2_value;
        }
        const p2Title = document.getElementById('pk1-param2-title');
        if (p2Title) {
            p2Title.className = 'fs-12 fw-semibold mb-1 ' + (data.param2_title_class || 'text-dark');
            p2Title.textContent = data.param2_title;
        }

        // Param 3: Pengguna
        const p3Badge = document.getElementById('pk1-param3-badge');
        if (p3Badge) {
            p3Badge.className = 'badge ' + data.param3_badge_class + ' fs-10 px-2 py-0.5 rounded-pill';
            p3Badge.innerHTML = data.param3_badge_text;
        }
        const p3Val = document.getElementById('pk1-param3-value');
        if (p3Val) p3Val.innerHTML = data.param3_value;
        const p3Title = document.getElementById('pk1-param3-title');
        if (p3Title) p3Title.textContent = data.param3_title;

        // Param 4: Sanksi
        const p4Badge = document.getElementById('pk1-param4-badge');
        if (p4Badge) {
            p4Badge.className = 'badge ' + data.param4_badge_class + ' fs-10 px-2 py-0.5 rounded-pill';
            p4Badge.innerHTML = data.param4_badge_text;
        }
        const p4Val = document.getElementById('pk1-param4-value');
        if (p4Val) p4Val.innerHTML = data.param4_value;

        // Strip Notice
        const stripContainer = document.getElementById('pk1-strip-container');
        if (stripContainer && data.strip_html !== undefined) {
            stripContainer.innerHTML = data.strip_html;
        }

        // Chart Badges
        const isrBadge = document.getElementById('chart-isr-badge-container');
        if (isrBadge && data.chart_isr_badge) {
            isrBadge.innerHTML = data.chart_isr_badge;
        }
        const usersBadge = document.getElementById('chart-users-badge-container');
        if (usersBadge && data.chart_users_badge) {
            usersBadge.innerHTML = data.chart_users_badge;
        }
    }

    // 4. Update PK.2
    if (currentPkCode === 'PK.2') {
        const sTitle = document.getElementById('pk2-section-title');
        if (sTitle && data.section_title) {
            sTitle.innerHTML = '<i class="material-symbols-outlined text-info fs-18 me-1">domain_verification</i> ' + escapeHtmlText(data.section_title);
        }
        const sSub = document.getElementById('pk2-section-subtitle');
        if (sSub && data.section_subtitle) {
            sSub.innerHTML = data.section_subtitle;
        }

        // FM
        const fmBadge = document.getElementById('pk2-fm-badge');
        if (fmBadge) {
            fmBadge.className = 'badge ' + data.fm_badge_class + ' fs-10 px-2 py-0.5 rounded-pill';
            fmBadge.innerHTML = data.fm_badge;
        }
        const fmVal = document.getElementById('pk2-fm-value');
        if (fmVal) fmVal.innerHTML = data.fm_capaian;
        const fmTitle = document.getElementById('pk2-fm-title');
        if (fmTitle) fmTitle.textContent = data.fm_pct_text;
        const fmBar = document.getElementById('pk2-fm-bar');
        if (fmBar) fmBar.style.width = data.fm_pct_val + '%';
        const fmDesc = document.getElementById('pk2-fm-desc');
        if (fmDesc) fmDesc.textContent = data.fm_desc;

        // TV
        const tvBadge = document.getElementById('pk2-tv-badge');
        if (tvBadge) {
            tvBadge.className = 'badge ' + data.tv_badge_class + ' fs-10 px-2 py-0.5 rounded-pill';
            tvBadge.innerHTML = data.tv_badge;
        }
        const tvVal = document.getElementById('pk2-tv-value');
        if (tvVal) tvVal.innerHTML = data.tv_capaian;
        const tvTitle = document.getElementById('pk2-tv-title');
        if (tvTitle) tvTitle.textContent = data.tv_pct_text;
        const tvBar = document.getElementById('pk2-tv-bar');
        if (tvBar) tvBar.style.width = data.tv_pct_val + '%';
        const tvDesc = document.getElementById('pk2-tv-desc');
        if (tvDesc) tvDesc.textContent = data.tv_desc;

        // Remote
        const remBadge = document.getElementById('pk2-remote-badge');
        if (remBadge) {
            remBadge.className = 'badge ' + data.remote_badge_class + ' fs-10 px-2 py-0.5 rounded-pill';
            remBadge.innerHTML = data.remote_badge;
        }
        const remVal = document.getElementById('pk2-remote-value');
        if (remVal) remVal.innerHTML = data.remote_capaian;
        const remTitle = document.getElementById('pk2-remote-title');
        if (remTitle) remTitle.textContent = data.remote_pct_text;
        const remBar = document.getElementById('pk2-remote-bar');
        if (remBar) remBar.style.width = data.remote_pct_val + '%';

        // Shelter
        const shBadge = document.getElementById('pk2-shelter-badge');
        if (shBadge) {
            shBadge.className = 'badge ' + data.shelter_badge_class + ' fs-10 px-2 py-0.5 rounded-pill';
            shBadge.innerHTML = data.shelter_badge;
        }
        const shVal = document.getElementById('pk2-shelter-value');
        if (shVal) shVal.innerHTML = data.shelter_capaian;
        const shTitle = document.getElementById('pk2-shelter-title');
        if (shTitle) shTitle.textContent = data.shelter_pct_text;
        const shBar = document.getElementById('pk2-shelter-bar');
        if (shBar) shBar.style.width = data.shelter_pct_val + '%';
        const shDesc = document.getElementById('pk2-shelter-desc');
        if (shDesc) shDesc.textContent = data.shelter_desc;

        // Strip
        const stripContainer = document.getElementById('pk2-strip-container');
        if (stripContainer && data.strip_html !== undefined) {
            stripContainer.innerHTML = data.strip_html;
        }
    }

    // 4b. Update PK.3 (Penanganan Gangguan Frekuensi Radio)
    if (currentPkCode === 'PK.3') {
        const p1Badge = document.getElementById('pk3-param1-badge');
        if (p1Badge && data.aduan_badge) {
            p1Badge.className = 'badge ' + (data.aduan_badge_class || 'bg-danger text-white') + ' fs-10 px-2 py-0.5 rounded-pill';
            p1Badge.innerHTML = data.aduan_badge;
        }
        const p1Val = document.getElementById('pk3-param1-val');
        if (p1Val && data.aduan_masuk) p1Val.innerHTML = data.aduan_masuk;

        const p2Badge = document.getElementById('pk3-param2-badge');
        if (p2Badge && data.selesai_badge) {
            p2Badge.className = 'badge ' + (data.selesai_badge_class || 'bg-success text-white') + ' fs-10 px-2 py-0.5 rounded-pill';
            p2Badge.innerHTML = data.selesai_badge;
        }
        const p2Val = document.getElementById('pk3-param2-val');
        if (p2Val) p2Val.innerHTML = (m === 0) ? '100.0% <small class="fs-13 text-muted">(2/2 Kasus)</small>' : ((m === 4 || m === 8) ? '100.0% <small class="fs-13 text-muted">(1/1 Kasus)</small>' : '100.0% <small class="fs-13 text-muted">(Kondusif)</small>');

        const p3Badge = document.getElementById('pk3-param3-badge');
        if (p3Badge) {
            p3Badge.className = 'badge ' + (m === 0 || m === 4 || m === 8 ? 'bg-primary text-white' : 'bg-light text-muted border') + ' fs-10 px-2 py-0.5 rounded-pill';
            p3Badge.innerHTML = (m === 0) ? '2 Perusahaan' : ((m === 4 || m === 8) ? '1 Perusahaan' : 'Kondusif');
        }
        const p3Val = document.getElementById('pk3-param3-val');
        if (p3Val && data.entitas_lindung) p3Val.innerHTML = data.entitas_lindung;

        const p4Badge = document.getElementById('pk3-param4-badge');
        if (p4Badge && data.sla_badge) {
            p4Badge.className = 'badge ' + (data.sla_badge_class || 'bg-info text-white') + ' fs-10 px-2 py-0.5 rounded-pill';
            p4Badge.innerHTML = data.sla_badge;
        }
        const p4Val = document.getElementById('pk3-param4-val');
        if (p4Val && data.sla_capaian) p4Val.innerHTML = data.sla_capaian;

        // Filter tampilan kartu kasus sesuai bulan
        const case1El = document.getElementById('case-card-1');
        const case2El = document.getElementById('case-card-2');
        if (case1El && case2El) {
            if (m === 0) {
                case1El.style.display = '';
                case2El.style.display = '';
            } else if (m === 4) {
                case1El.style.display = '';
                case2El.style.display = 'none';
            } else if (m === 8) {
                case1El.style.display = 'none';
                case2El.style.display = '';
            } else {
                case1El.style.display = 'none';
                case2El.style.display = 'none';
            }
        }
    }

    // 5. Update Table Rows Active State
    document.querySelectorAll('tr[data-table-month]').forEach(function(tr) {
        const rowM = parseInt(tr.getAttribute('data-table-month'));
        const dot = tr.querySelector('.row-active-dot');
        const link = tr.querySelector('td:nth-child(2) a');

        if (rowM === m && m > 0) {
            tr.classList.add('row-active');
            if (dot) dot.style.display = 'inline-block';
            if (link) {
                link.classList.add('text-primary');
                link.classList.remove('text-dark');
            }
        } else {
            tr.classList.remove('row-active');
            if (dot) dot.style.display = 'none';
            if (link) {
                link.classList.remove('text-primary');
                link.classList.add('text-dark');
            }
        }
    });

    // 6. Update URL in browser address bar without refresh
    try {
        const newUrl = 'pk_view.php?code=' + encodeURIComponent(currentPkCode) + '&year=' + encodeURIComponent(currentPkYear) + '&month=' + m;
        window.history.replaceState({month: m}, '', newUrl);
    } catch(e) {}
}

function showMonthDetail(data) {
    document.getElementById('monthDetailModalTitle').innerText = 'Detail Pelaksanaan Bulan ' + data.month_name + ' ' + currentPkYear;
    document.getElementById('mDetailTitle').innerText = data.activity_title;
    document.getElementById('mDetailSub').innerText = data.activity_detail;
    document.getElementById('mDetailTarget').innerText = data.target_val;
    document.getElementById('mDetailReal').innerText = data.realization_val;
    document.getElementById('mDetailReportNum').innerText = data.report_number;
    document.getElementById('mDetailReportDate').innerText = data.report_date;

    document.getElementById('btnFilterMonthDirect').onclick = function() {
        if (typeof selectMonthRealtime === 'function') {
            selectMonthRealtime(parseInt(data.month_num));
            var modalEl = document.getElementById('monthDetailModal');
            if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                var modal = bootstrap.Modal.getInstance(modalEl);
                if (modal) modal.hide();
            }
        } else {
            window.location.href = 'pk_view.php?code=' + encodeURIComponent(currentPkCode) + '&year=' + encodeURIComponent(currentPkYear) + '&month=' + data.month_num;
        }
    };

    var modal = new bootstrap.Modal(document.getElementById('monthDetailModal'));
    modal.show();
}

// pk7OfficialInvoicesData dioper dari window / variabel global HTML
if (typeof pk7OfficialInvoicesData === 'undefined') { window.pk7OfficialInvoicesData = []; }

function copyBillingCode(code) {
    if (!code) return;
    navigator.clipboard.writeText(code).then(function() {
        alert('Kode Billing SIMPONI ' + code + ' berhasil disalin ke clipboard!');
    }).catch(function() {
        prompt('Salin Kode Billing SIMPONI:', code);
    });
}

function showInvoiceDetail(idx) {
    const inv = pk7OfficialInvoicesData[idx];
    if (!inv) return;

    document.getElementById('modalDetailTagihanDendaLabel').textContent = 'Detail Tagihan Bulan Ke-' + inv.tagihan_bulan_ke + ' • ' + inv.badan_hukum;
    document.getElementById('invModalSubtitle').textContent = 'Surat No: ' + inv.tagihan_number + ' • Balmon Samarinda';
    document.getElementById('invModalBadanHukum').textContent = inv.badan_hukum;
    document.getElementById('invModalIdNib').innerHTML = (inv.client_id !== '-' ? 'Client ID: <strong>' + inv.client_id + '</strong> • ' : '') + 'NIB: <strong>' + inv.nik_nib + '</strong>' + (inv.npwp !== '-' && inv.npwp !== '' ? ' • NPWP: ' + inv.npwp : '');
    document.getElementById('invModalAlamat').innerHTML = '<i class="fa fa-location-dot me-1 text-muted"></i>' + inv.alamat;
    document.getElementById('invModalStatus').textContent = inv.status;
    document.getElementById('invModalJatuhTempo').textContent = inv.jatuh_tempo;

    document.getElementById('invModalNoSurat').textContent = inv.tagihan_number;
    document.getElementById('invModalTglSurat').textContent = inv.tagihan_date;
    document.getElementById('invModalInvApp').innerHTML = (inv.no_invoice !== '-' ? 'No. Invoice: <strong>' + inv.no_invoice + '</strong>' : 'No. Aplikasi: <strong>' + inv.no_aplikasi + '</strong>');

    document.getElementById('invModalKodeBilling').textContent = inv.kode_billing;
    document.getElementById('btnCopyModalBilling').onclick = function() {
        copyBillingCode(inv.kode_billing);
    };

    document.getElementById('invModalDasarTeguran').innerHTML = '<strong>Surat Teguran Tertulis:</strong> ' + inv.teguran_number + ' (Tgl: ' + inv.teguran_date + ')';
    document.getElementById('invModalDasarBa').innerHTML = '<strong>Berita Acara:</strong> ' + inv.ba_number + ' (Tgl: ' + inv.ba_date + ')';

    document.getElementById('invModalJumlahObjek').textContent = inv.jumlah_objek + ' Objek Stasiun';

    // Populate Items
    const tbody = document.getElementById('invModalItemsBody');
    tbody.innerHTML = '';
    if (inv.items && inv.items.length > 0) {
        inv.items.forEach(function(it, i) {
            const tr = document.createElement('tr');
            tr.innerHTML = 
                '<td class="text-center fw-bold text-muted">' + (i + 1) + '</td>' +
                '<td><span class="badge bg-light text-dark border">' + it.wilayah + '</span></td>' +
                '<td>' +
                    '<div class="fw-semibold text-dark">' + it.sub + '</div>' +
                    (it.perangkat && it.perangkat !== '-' ? '<small class="text-primary fw-bold">' + it.perangkat + '</small> ' : '') +
                    (it.frekuensi && it.frekuensi !== '-' ? '<span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 fs-9">' + it.frekuensi + '</span> ' : '') +
                    '<span class="badge bg-secondary bg-opacity-10 text-secondary fs-9">' + it.unit + ' Unit</span>' +
                '</td>' +
                '<td class="text-center fw-bold">' + it.zona + '</td>' +
                '<td class="text-muted">' + it.tgl_operasi + '</td>' +
                '<td class="text-center fw-bold ' + (it.bobot === '100%' ? 'text-danger' : 'text-primary') + '">' + it.bobot + '</td>' +
                '<td class="text-center font-monospace">' + it.indeks + '</td>' +
                '<td class="text-end fw-bold text-danger font-monospace">Rp ' + new Intl.NumberFormat('id-ID').format(it.denda) + '</td>';
            tbody.appendChild(tr);
        });
    }

    document.getElementById('invModalTotalDenda').textContent = 'Rp ' + new Intl.NumberFormat('id-ID').format(inv.total_denda);
    document.getElementById('invModalTerbilang').textContent = '"' + inv.terbilang + '"';

    var modal = new bootstrap.Modal(document.getElementById('modalDetailTagihanDenda'));
    modal.show();
}

function openInputForMonth(row) {
    if (!row) return;
    const mNum = parseInt(row.month_num);
    const mSelect = document.getElementById('aptMonthNum');
    if (mSelect) mSelect.value = mNum;

    // Parse numeric target & realization
    const targetVal = parseInt(row.target_val) || 20;
    const realVal = parseInt(row.realization_val) || 0;
    const cumPct = parseFloat(row.cumulative_pct) || 0;

    const tInput = document.getElementById('aptTargetUnits');
    if (tInput) tInput.value = targetVal;

    const rInput = document.getElementById('aptRealizedUnits');
    if (rInput) rInput.value = realVal;

    const pInput = document.getElementById('aptCumulativePct');
    if (pInput) pInput.value = cumPct;

    const sSelect = document.getElementById('aptStatus');
    if (sSelect && row.status) sSelect.value = row.status;

    const sptInput = document.getElementById('aptSptNumber');
    if (sptInput && row.report_number) sptInput.value = row.report_number;

    const dInput = document.getElementById('aptReportDate');
    if (dInput && row.report_date) dInput.value = row.report_date;

    const titInput = document.getElementById('aptActivityTitle');
    if (titInput && row.activity_title) titInput.value = row.activity_title;

    const detInput = document.getElementById('aptActivityDetail');
    if (detInput && row.activity_detail) detInput.value = row.activity_detail;

    const modalEl = document.getElementById('modalInputMonApt');
    if (modalEl && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
        new bootstrap.Modal(modalEl).show();
    }
}

function calcCumulativePct() {
    const tVal = parseFloat(document.getElementById('aptTargetUnits')?.value) || 0;
    const rVal = parseFloat(document.getElementById('aptRealizedUnits')?.value) || 0;
    if (tVal > 0 && rVal > 0) {
        const kSelect = document.getElementById('aptKabKota');
        const dSelect = document.getElementById('aptDeviceType');
        const kText = kSelect ? kSelect.value : '';
        const dText = dSelect ? dSelect.value : '';

        const detInput = document.getElementById('aptActivityDetail');
        if (detInput && (!detInput.value || detInput.value.includes('Pemeriksaan') || detInput.value.includes('Sampling'))) {
            detInput.value = 'Pemeriksaan sampling ' + rVal + ' unit ' + dText + ' di ' + kText;
        }
    }
}

// Bind click listeners on toolbar pills
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.pk-month-pill[data-month]').forEach(function(pill) {
        pill.addEventListener('click', function(e) {
            e.preventDefault();
            const m = parseInt(this.getAttribute('data-month'));
            selectMonthRealtime(m);
        });
    });
});
