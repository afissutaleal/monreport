/**
 * assets/js/pages/monitoring-fm.js
 * Logika Form Pengukuran, Preview Draft & Leaflet Map Radio FM
 */

// ============================================================
// BAGIAN 1: FORM PENGUKURAN, AUTOFILL, OFFSET & PREVIEW DRAFT
// ============================================================
let stationCounter = 1;

// Toggle all form collapsible sections (A, B, C, D-J)
function toggleAllFormSections(expand) {
    const sectionIds = ['collapseSeksiA', 'collapseSeksiB', 'collapseSeksiC', 'collapseSeksiDJ'];
    sectionIds.forEach(id => {
        const el = document.getElementById(id);
        if (el) {
            const collapseInstance = bootstrap.Collapse.getOrCreateInstance(el, { toggle: false });
            if (expand) {
                collapseInstance.show();
            } else {
                collapseInstance.hide();
            }
        }
    });
}

// Jump to specific form section and ensure it is expanded
function jumpToFormSection(cardId, collapseId) {
    const collapseEl = document.getElementById(collapseId);
    if (collapseEl) {
        const collapseInstance = bootstrap.Collapse.getOrCreateInstance(collapseEl, { toggle: false });
        collapseInstance.show();
    }
    const cardEl = document.getElementById(cardId);
    if (cardEl) {
        cardEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
}

// Auto-expand collapsed section if an input inside it triggers invalid HTML5 validation
document.addEventListener('DOMContentLoaded', function() {
    const mainForm = document.getElementById('formRadioFmMain');
    if (mainForm) {
        mainForm.addEventListener('invalid', function(e) {
            const collapsedParent = e.target.closest('.collapse:not(.show)');
            if (collapsedParent) {
                const bsCollapse = bootstrap.Collapse.getOrCreateInstance(collapsedParent);
                bsCollapse.show();
            }
        }, true);
    }
});

// Tab switcher helper
function showTab(tab) {
    if (tab === 'formTab') {
        const trigger = new bootstrap.Tab(document.getElementById('tabBtnForm'));
        trigger.show();
        document.getElementById('formPengukuranFM').scrollIntoView({ behavior: 'smooth' });
    } else if (tab === 'listTab') {
        const trigger = new bootstrap.Tab(document.getElementById('tabBtnList'));
        trigger.show();
        document.getElementById('rekapTableArea').scrollIntoView({ behavior: 'smooth' });
    }
}

// Calculate Frequency Offset (kHz) = (Measured - ISR) * 1000
function calcFrequencyOffset(idx) {
    const isrFreqInput = document.getElementById(`isrFrequency_${idx}`);
    const measFreqInput = document.getElementById(`measuredFrequency_${idx}`);
    const offsetInput = document.getElementById(`offsetKhz_${idx}`);
    const badgeSpan = document.getElementById(`offsetStatusBadge_${idx}`);

    if (!isrFreqInput || !measFreqInput || !offsetInput) return;

    const isrVal = parseFloat(isrFreqInput.value);
    const measVal = parseFloat(measFreqInput.value);

    if (!isNaN(isrVal) && !isNaN(measVal) && isrVal > 0 && measVal > 0) {
        const diffKhz = ((measVal - isrVal) * 1000).toFixed(1);
        const sign = diffKhz > 0 ? '+' : '';
        offsetInput.value = sign + diffKhz + ' kHz';

        if (badgeSpan) {
            if (Math.abs(diffKhz) > 2.0) {
                badgeSpan.className = 'input-group-text fs-12 bg-danger text-white';
                badgeSpan.innerHTML = '<i class="fa fa-triangle-exclamation me-1"></i> > 2 kHz';
            } else {
                badgeSpan.className = 'input-group-text fs-12 bg-success text-white';
                badgeSpan.innerHTML = '<i class="fa fa-check me-1"></i> Normal';
            }
        }
    } else {
        offsetInput.value = 'Dihitung otomatis';
        if (badgeSpan) {
            badgeSpan.className = 'input-group-text fs-12 bg-light text-muted';
            badgeSpan.innerHTML = '<i class="fa fa-calculator me-1"></i> Auto';
        }
    }
}

// Check Deviation Limit (Max 75 kHz)
function checkDeviationLimit(idx) {
    const devInput = document.getElementById(`freqDeviation_${idx}`);
    const badgeContainer = document.getElementById(`devLimitBadge_${idx}`);
    if (!devInput || !badgeContainer) return;

    const val = parseFloat(devInput.value);
    if (!isNaN(val) && val > 0) {
        if (val > 75.0) {
            badgeContainer.innerHTML = '<span class="badge bg-danger text-white py-1 px-2 fs-11"><i class="fa fa-triangle-exclamation me-1"></i> Melebihi ambang batas 75 kHz!</span>';
        } else {
            badgeContainer.innerHTML = '<span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 py-1 px-2 fs-11"><i class="fa fa-check me-1"></i> Sesuai Ambang Batas (≤ 75 kHz)</span>';
        }
    } else {
        badgeContainer.innerHTML = '';
    }
}

// Helper: Calculate Estimated ERP
function calcErpEstimate(idx) {
    const powerInput = document.getElementById(`txPowerWatt_${idx}`);
    const gainInput = document.getElementById(`antenaGain_${idx}`) || document.getElementById(`antennaGain_${idx}`);
    const lossInput = document.getElementById(`estimatedLoss_${idx}`);
    const erpInput = document.getElementById(`erpCalculated_${idx}`);

    if (!powerInput || !gainInput || !lossInput || !erpInput) return;

    const pWatt = parseFloat(powerInput.value);
    const gainDbi = parseFloat(gainInput.value) || 0;
    const lossDb = parseFloat(lossInput.value) || 0;

    if (!isNaN(pWatt) && pWatt > 0) {
        // ERP (Watt) = P_tx * 10^((Gain_dBd - Loss)/10)
        // Note: Gain in dBd is approximately (dBi - 2.15) if user inputs dBi
        const netGain = (gainDbi > 2.15) ? (gainDbi - 2.15 - lossDb) : (gainDbi - lossDb);
        const erpWatts = pWatt * Math.pow(10, netGain / 10);
        const erpKw = (erpWatts / 1000).toFixed(2);
        const erpDbm = (10 * Math.log10(erpWatts * 1000)).toFixed(1);

        if (!erpInput.dataset.manualEdited) {
            erpInput.value = `${erpKw} kW (${erpDbm} dBm)`;
        }
    }
}

// =========================================================================
// SIMS RADIO FM AUTO-FILL BERDASARKAN KABUPATEN / KOTA (TETAP BISA DIEDIT)
// =========================================================================
function getSimsStationsByKab(kabKota) {
    const catalog = (typeof rfmSimsCatalog !== 'undefined' && Array.isArray(rfmSimsCatalog)) ? rfmSimsCatalog : [];
    const target = (kabKota || '').trim().toLowerCase();
    if (!target) return catalog;
    return catalog.filter(item => (item.kab_kota || '').trim().toLowerCase() === target);
}

function populateSimsDropdownForCard(idx, kabKota) {
    const sel = document.getElementById(`simsStationSelect_${idx}`);
    const countBadge = document.getElementById(`simsCountBadge_${idx}`);
    if (!sel) return;

    const prevKey = sel.value;
    const kab = (kabKota || '').trim();
    const list = getSimsStationsByKab(kab);

    let html = '';
    if (!kab) {
        html += `<option value="">-- Pilih Stasiun Radio FM (Semua Kab/Kota · ${list.length} Data SIMS) --</option>`;
        const groups = {};
        list.forEach(st => {
            const g = st.kab_kota || 'Lainnya';
            if (!groups[g]) groups[g] = [];
            groups[g].push(st);
        });
        Object.keys(groups).forEach(g => {
            html += `<optgroup label="${escapeHtml(g)}">`;
            groups[g].forEach(st => {
                const freqTxt = st.tx_freq_isr ? `${st.tx_freq_isr} MHz` : '-';
                const simsTxt = st.id_sims ? `SIMS #${st.id_sims}` : 'No SIMS';
                html += `<option value="${escapeHtml(st.key)}">[${escapeHtml(freqTxt)}] ${escapeHtml(st.penyelenggara)} (${escapeHtml(simsTxt)})</option>`;
            });
            html += `</optgroup>`;
        });
        if (countBadge) {
            countBadge.className = 'badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 fs-11 px-2.5 py-1.5 text-start text-wrap';
            countBadge.innerHTML = `<i class="fa fa-circle-info me-1"></i> ${list.length} data SIMS tersedia. Pilih Kab/Kota di Seksi A untuk memfilter.`;
        }
    } else if (list.length > 0) {
        html += `<option value="">-- Pilih Radio FM di ${escapeHtml(kab)} (${list.length} Data SIMS) / Input Manual --</option>`;
        list.forEach(st => {
            const freqTxt = st.tx_freq_isr ? `${st.tx_freq_isr} MHz` : '-';
            const simsTxt = st.id_sims ? `SIMS #${st.id_sims}` : 'No SIMS';
            html += `<option value="${escapeHtml(st.key)}">[${escapeHtml(freqTxt)}] ${escapeHtml(st.penyelenggara)} (${escapeHtml(simsTxt)})</option>`;
        });
        if (countBadge) {
            countBadge.className = 'badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 fs-11 px-2.5 py-1.5 text-start text-wrap';
            countBadge.innerHTML = `<i class="fa fa-check-circle me-1"></i> ${list.length} data SIMS ditemukan untuk ${escapeHtml(kab)}.`;
        }
    } else {
        html += `<option value="">-- Belum ada data SIMS di ${escapeHtml(kab)} (Isi Manual) --</option>`;
        if (countBadge) {
            countBadge.className = 'badge bg-warning bg-opacity-15 text-dark border border-warning border-opacity-50 fs-11 px-2.5 py-1.5 text-start text-wrap';
            countBadge.innerHTML = `<i class="fa fa-triangle-exclamation me-1 text-warning"></i> Belum ada data SIMS untuk ${escapeHtml(kab)}. Silakan isi manual.`;
        }
    }

    sel.innerHTML = html;
    if (prevKey && list.some(it => it.key === prevKey)) {
        sel.value = prevKey;
    }
}

function setFieldValIfEl(id, val) {
    const el = document.getElementById(id);
    if (!el) return;
    el.value = (val !== null && val !== undefined) ? val : '';
}

function applySimsStationToCard(idx, simsKey) {
    const autoBadge = document.getElementById(`simsAutoBadge_${idx}`);
    const catalog = (typeof rfmSimsCatalog !== 'undefined' && Array.isArray(rfmSimsCatalog)) ? rfmSimsCatalog : [];
    const st = catalog.find(item => item.key === simsKey);

    if (!st) {
        if (autoBadge) autoBadge.classList.add('d-none');
        return;
    }

    // 1. Identitas & Administrasi (semua tetap editable)
    setFieldValIfEl(`idSims_${idx}`, st.id_sims);
    setFieldValIfEl(`isrNo_${idx}`, st.isr_no);
    setFieldValIfEl(`upt_${idx}`, st.upt || 'Balai Monitor SFR Kelas I Samarinda');
    setFieldValIfEl(`provinsi_${idx}`, st.provinsi || 'KALIMANTAN TIMUR');
    if (st.kab_kota) {
        setFieldValIfEl(`kabKota_${idx}`, st.kab_kota);
    }

    // 2. Studio & Penyelenggara
    setFieldValIfEl(`penyelenggara_${idx}`, st.penyelenggara);
    setFieldValIfEl(`stationName_${idx}`, st.station_name || st.penyelenggara);
    setFieldValIfEl(`studioAlamat_${idx}`, st.studio_alamat);
    setFieldValIfEl(`studioKelurahan_${idx}`, st.studio_kelurahan);
    setFieldValIfEl(`studioKecamatan_${idx}`, st.studio_kecamatan);
    setFieldValIfEl(`studioKotamadya_${idx}`, st.studio_kotamadya || st.kab_kota);
    setFieldValIfEl(`studioTelp_${idx}`, st.studio_telp);
    setFieldValIfEl(`studioEmail_${idx}`, st.studio_email);

    // 3. Lokasi Pemancar (TX SIMS)
    setFieldValIfEl(`txLat_${idx}`, st.tx_lat);
    setFieldValIfEl(`txLng_${idx}`, st.tx_lng);
    setFieldValIfEl(`txAlamat_${idx}`, st.tx_alamat);
    setFieldValIfEl(`txKelurahan_${idx}`, st.tx_kelurahan);
    setFieldValIfEl(`txKecamatan_${idx}`, st.tx_kecamatan);
    setFieldValIfEl(`txKotamadya_${idx}`, st.tx_kotamadya || st.kab_kota);
    setFieldValIfEl(`txTelp_${idx}`, st.tx_telp);
    setFieldValIfEl(`txTinggiLokasi_${idx}`, st.tx_tinggi_lokasi);
    setFieldValIfEl(`txTinggiGedung_${idx}`, st.tx_tinggi_gedung !== '' ? st.tx_tinggi_gedung : '0');
    setFieldValIfEl(`txTinggiMenara_${idx}`, st.tx_tinggi_menara);

    // 4. Spesifikasi Pemancar (TX SIMS)
    setFieldValIfEl(`txMerk_${idx}`, st.tx_merk);
    setFieldValIfEl(`txType_${idx}`, st.tx_type || 'Solid State FM Transmitter');
    setFieldValIfEl(`txSerial_${idx}`, st.tx_serial);
    setFieldValIfEl(`txNegara_${idx}`, st.tx_negara);
    setFieldValIfEl(`txTahun_${idx}`, st.tx_tahun);
    setFieldValIfEl(`isrFrequency_${idx}`, st.tx_freq_isr);
    setFieldValIfEl(`txKelasEmisi_${idx}`, st.tx_kelas_emisi || '300KF8EHF');
    setFieldValIfEl(`txBandwidth_${idx}`, st.tx_bandwidth || '300');
    setFieldValIfEl(`txKedalamanModulasi_${idx}`, st.tx_kedalaman_modulasi || '100');
    setFieldValIfEl(`txMaxPower_${idx}`, st.tx_max_power);

    // 5. Antena & Feeder (SIMS)
    setFieldValIfEl(`antenaJenis_${idx}`, st.antena_jenis || 'Dipole / Circular');
    setFieldValIfEl(`antenaPolarisasi_${idx}`, st.antena_polarisasi || 'Circular');
    setFieldValIfEl(`antenaElemen_${idx}`, st.antena_elemen);
    setFieldValIfEl(`antenaGain_${idx}`, st.antena_gain);
    setFieldValIfEl(`antenaBeam_${idx}`, st.antena_beam);
    setFieldValIfEl(`kabelJenis_${idx}`, st.kabel_jenis || 'Coaxial');
    setFieldValIfEl(`kabelType_${idx}`, st.kabel_type);
    setFieldValIfEl(`kabelPanjang_${idx}`, st.kabel_panjang);

    // 8. Default Lokasi Aktual & STL dari TX SIMS (editable bila aktual berubah di lapangan)
    if (st.tx_lat) setFieldValIfEl(`aktualLat_${idx}`, st.tx_lat);
    if (st.tx_lng) setFieldValIfEl(`aktualLng_${idx}`, st.tx_lng);
    if (st.tx_alamat) setFieldValIfEl(`aktualAlamat_${idx}`, st.tx_alamat);
    if (st.stl) setFieldValIfEl(`stl_${idx}`, st.stl);
    if (st.ukur_kecamatan) setFieldValIfEl(`ukurKecamatan_${idx}`, st.ukur_kecamatan);
    if (st.ukur_jalan) setFieldValIfEl(`ukurJalan_${idx}`, st.ukur_jalan);

    // Recalculate offset & ERP if measured freq/power already present
    calcFrequencyOffset(idx);
    calcErpEstimate(idx);

    if (autoBadge) {
        autoBadge.classList.remove('d-none');
    }
}

function onStationKabKotaChange(idx, val) {
    const studioKota = document.getElementById(`studioKotamadya_${idx}`);
    const txKota = document.getElementById(`txKotamadya_${idx}`);
    if (studioKota && (!studioKota.value || studioKota.dataset.autoSynced === '1')) {
        studioKota.value = val;
        studioKota.dataset.autoSynced = '1';
    }
    if (txKota && (!txKota.value || txKota.dataset.autoSynced === '1')) {
        txKota.value = val;
        txKota.dataset.autoSynced = '1';
    }
    populateSimsDropdownForCard(idx, val);
}

// Sinkronisasi Nomor SPT & Lokasi Kab/Kota ke semua stasiun
function syncSptToStations(val) {
    document.querySelectorAll('[id^="sptNo_"]').forEach(el => {
        el.value = val;
    });
}

function syncLocationToStations(val) {
    document.querySelectorAll('.station-card').forEach(card => {
        const idx = card.dataset.index;
        if (idx === undefined) return;
        const kabEl = document.getElementById(`kabKota_${idx}`);
        if (kabEl && val) {
            kabEl.value = val;
        }
        const studioKota = document.getElementById(`studioKotamadya_${idx}`);
        if (studioKota && (!studioKota.value || studioKota.dataset.autoSynced === '1')) {
            studioKota.value = val;
            studioKota.dataset.autoSynced = '1';
        }
        const txKota = document.getElementById(`txKotamadya_${idx}`);
        if (txKota && (!txKota.value || txKota.dataset.autoSynced === '1')) {
            txKota.value = val;
            txKota.dataset.autoSynced = '1';
        }
        populateSimsDropdownForCard(idx, val || (kabEl ? kabEl.value : ''));
    });
}

// Add New Dynamic Station Card
function addNewStationCard() {
    const container = document.getElementById('stationsContainer');
    const newIdx = stationCounter++;
    const stationNumber = newIdx + 1;

    // Clone the first station template
    const template = document.getElementById('stationCard_0');
    const clone = template.cloneNode(true);

    clone.id = `stationCard_${newIdx}`;
    clone.dataset.index = newIdx;

    // Update Headers & Badges
    const labelBadge = clone.querySelector('.station-label-badge');
    if (labelBadge) labelBadge.innerHTML = `<i class="fa fa-radio me-1"></i> Stasiun #${stationNumber}`;

    const subBadge = clone.querySelector('.station-sub-badge');
    if (subBadge) subBadge.innerHTML = `Data Pengukuran Frekuensi #${stationNumber}`;

    const removeBtn = clone.querySelector('.btn-remove-station');
    if (removeBtn) {
        removeBtn.style.display = 'inline-block';
        removeBtn.setAttribute('onclick', `removeStationCard(${newIdx})`);
    }

    // Default reference values from Section A & C
    const todayIso = new Date().toISOString().slice(0, 10);
    const curSpt = document.getElementById('sptNumber')?.value || '';
    const curSptDate = document.getElementById('sptDate')?.value || todayIso;
    const curUpt = document.getElementById('sptUpt')?.value || 'Balai Monitor SFR Kelas I Samarinda';
    const curProv = document.getElementById('sptProvinsi')?.value || 'KALIMANTAN TIMUR';
    const curSbk = document.getElementById('sptJenisSbk')?.value || 'Pengukuran';
    const curKab = document.getElementById('kabKota')?.value || '';

    // Replace all element IDs and names with new index
    const allInputs = clone.querySelectorAll('input, select, textarea');
    allInputs.forEach(input => {
        // Replace name: stations[0][field] -> stations[newIdx][field]
        if (input.name) {
            input.name = input.name.replace(/stations\[0\]/g, `stations[${newIdx}]`);
            input.name = input.name.replace(/_0$/g, `_${newIdx}`);
        }
        // Replace id: field_0 -> field_newIdx
        if (input.id) {
            input.id = input.id.replace(/_0$/g, `_${newIdx}`);
        }

        // Reset and set default values for cloned inputs
        if (input.type === 'file') {
            input.value = '';
        } else if (input.id && input.id.startsWith('idSims')) {
            input.value = stationNumber;
        } else if (input.id && input.id.startsWith('upt')) {
            input.value = curUpt;
        } else if (input.id && input.id.startsWith('provinsi')) {
            input.value = curProv;
        } else if (input.id && input.id.startsWith('jenisSbk')) {
            input.value = curSbk;
        } else if (input.id && input.id.startsWith('sptNo')) {
            input.value = curSpt;
        } else if (input.id && input.id.startsWith('sptTgl')) {
            input.value = curSptDate;
        } else if (input.id && (input.id.startsWith('kabKota') || input.id.startsWith('studioKotamadya') || input.id.startsWith('txKotamadya'))) {
            input.value = curKab;
        } else if (input.id && input.id.startsWith('tanggalUkur')) {
            input.value = document.getElementById('startDate')?.value || todayIso;
        } else if (input.id && input.id.startsWith('txType')) {
            input.value = 'Solid State FM Transmitter';
        } else if (input.id && input.id.startsWith('txKelasEmisi')) {
            input.value = '300KF8EHF';
        } else if (input.id && input.id.startsWith('txBandwidth')) {
            input.value = '300';
        } else if (input.id && input.id.startsWith('txKedalamanModulasi')) {
            input.value = '100';
        } else if (input.id && input.id.startsWith('antenaJenis')) {
            input.value = 'Dipole / Circular';
        } else if (input.id && input.id.startsWith('antenaPolarisasi')) {
            input.value = 'Circular';
        } else if (input.id && input.id.startsWith('antenaBeam')) {
            input.value = 'Omni / 180°';
        } else if (input.id && input.id.startsWith('kabelJenis')) {
            input.value = 'Coaxial';
        } else if (input.id && input.id.startsWith('kedalamanModulasi')) {
            input.value = '100';
        } else if (input.id && input.id.startsWith('alatMerk')) {
            input.value = 'ROHDE & SCHWARZ';
        } else if (input.id && input.id.startsWith('alatTipe')) {
            input.value = 'PR100';
        } else if (input.id && input.id.startsWith('complianceStatus')) {
            input.value = 'Sesuai ISR';
        } else if (input.id && input.id.startsWith('txTinggiGedung')) {
            input.value = '0';
        } else if (input.id && input.id.startsWith('offsetKhz')) {
            input.value = 'Dihitung otomatis';
        } else {
            input.value = '';
        }

        // Update oninput / onchange event handlers
        if (input.getAttribute('oninput')) {
            input.setAttribute('oninput', input.getAttribute('oninput').replace(/\(0\b/g, `(${newIdx}`));
        }
        if (input.getAttribute('onchange')) {
            input.setAttribute('onchange', input.getAttribute('onchange').replace(/\(0\b/g, `(${newIdx}`));
        }
    });

    // Update SIMS selector & badges IDs
    const simsBadge = clone.querySelector('#simsCountBadge_0');
    if (simsBadge) simsBadge.id = `simsCountBadge_${newIdx}`;

    const simsAutoBadge = clone.querySelector('#simsAutoBadge_0');
    if (simsAutoBadge) {
        simsAutoBadge.id = `simsAutoBadge_${newIdx}`;
        simsAutoBadge.classList.add('d-none');
    }

    // Update Badges & Status Spans IDs
    const badgeSpan = clone.querySelector('#offsetStatusBadge_0');
    if (badgeSpan) {
        badgeSpan.id = `offsetStatusBadge_${newIdx}`;
        badgeSpan.className = 'input-group-text fs-11 bg-light text-muted';
        badgeSpan.innerHTML = '<i class="fa fa-calculator me-1"></i> Auto';
    }

    const devLimitBadge = clone.querySelector('#devLimitBadge_0');
    if (devLimitBadge) {
        devLimitBadge.id = `devLimitBadge_${newIdx}`;
        devLimitBadge.innerHTML = '';
    }

    container.appendChild(clone);

    // Populate SIMS station options for the newly cloned card using active Kab/Kota
    populateSimsDropdownForCard(newIdx, curKab);

    // Update next button number
    const currentCount = document.querySelectorAll('.station-card').length;
    document.getElementById('nextStationNum').innerText = currentCount + 1;

    // Scroll into view
    clone.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

// Remove Station Card
function removeStationCard(idx) {
    const card = document.getElementById(`stationCard_${idx}`);
    if (card && confirm('Apakah Anda yakin ingin menghapus stasiun ini dari formulir?')) {
        card.remove();
        // Update next station number
        const currentCount = document.querySelectorAll('.station-card').length;
        document.getElementById('nextStationNum').innerText = currentCount + 1;
    }
}

// Form reset confirmation
function resetFormConfirmation() {
    if (confirm('Apakah Anda yakin ingin mengosongkan formulir?')) {
        document.getElementById('formRadioFmMain').reset();
    }
}

// Filter interaktif tabel rekapitulasi 72 kolom
function filterRfmTable() {
    const searchVal = (document.getElementById('rfmSearchInput')?.value || '').toLowerCase().trim();
    const kabVal = (document.getElementById('rfmKabKotaFilter')?.value || '').toLowerCase().trim();
    const statusVal = (document.getElementById('rfmStatusFilter')?.value || '').trim();
    
    const rows = document.querySelectorAll('#rfmFullTable tbody tr.rfm-data-row');
    let visibleCount = 0;

    rows.forEach(row => {
        const rowSearch = row.getAttribute('data-search') || '';
        const rowKab = row.getAttribute('data-kab') || '';
        const rowStatus = row.getAttribute('data-status') || '';

        const matchSearch = !searchVal || rowSearch.includes(searchVal);
        const matchKab = !kabVal || rowKab.includes(kabVal);
        const matchStatus = !statusVal || (rowStatus === statusVal);

        if (matchSearch && matchKab && matchStatus) {
            row.style.display = '';
            visibleCount++;
        } else {
            row.style.display = 'none';
        }
    });

    const counterElem = document.getElementById('rfmVisibleCount');
    if (counterElem) {
        counterElem.textContent = visibleCount;
    }
}

function resetRfmFilter() {
    const searchInput = document.getElementById('rfmSearchInput');
    const kabFilter = document.getElementById('rfmKabKotaFilter');
    const statusFilter = document.getElementById('rfmStatusFilter');

    if (searchInput) searchInput.value = '';
    if (kabFilter) kabFilter.value = '';
    if (statusFilter) statusFilter.value = '';

    filterRfmTable();
}

// Navigasi Tab Programatik
function showTab(tabName) {
    let tabBtnId = 'tabBtnForm';
    if (tabName === 'draft' || tabName === 'draftTab') tabBtnId = 'tabBtnDraft';
    if (tabName === 'list' || tabName === 'listTab') tabBtnId = 'tabBtnList';
    const tabEl = document.getElementById(tabBtnId);
    if (tabEl) {
        const bsTab = new bootstrap.Tab(tabEl);
        bsTab.show();
    }
}

// Submit Single Draft ke Menu Pelaporan
function submitDraftReport(id, code) {
    if (confirm(`Apakah Anda yakin ingin mengajukan laporan draft ${code} ke Menu Pelaporan?\n\nLaporan ini akan langsung masuk ke Menu Pelaporan untuk diverifikasi dan ditandatangani secara digital oleh Ketua Tim (Katim) dan Kepala Balai (Kabalmon).`)) {
        fetch('api/verification.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({
                action: 'submit_draft',
                report_id: id
            })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                alert(`Laporan ${code} berhasil diajukan ke Menu Pelaporan!\nStatus: Menunggu Verifikasi & TTE Katim & Kabalmon.`);
                location.href = 'monitoring_radio_fm.php?tab=draft';
            } else {
                alert(data.message || 'Gagal submit draft.');
            }
        })
        .catch(e => {
            alert('Terjadi kesalahan jaringan.');
        });
    }
}

// Submit Seluruh Draft Sekaligus
function submitAllDrafts() {
    const ids = (typeof rfmDraftIds !== 'undefined' && Array.isArray(rfmDraftIds)) ? rfmDraftIds : [];
    const draftCount = ids.length;
    if (draftCount === 0) {
        alert('Tidak ada draft laporan yang siap diajukan.');
        return;
    }
    if (confirm(`Apakah Anda yakin ingin mengajukan seluruh (${draftCount}) draft laporan pengukuran Radio FM ke Menu Pelaporan?\n\nSeluruh laporan akan masuk ke Menu Pelaporan untuk diverifikasi dan ditandatangani secara digital oleh Katim dan Kabalmon.`)) {
        fetch('api/verification.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({
                action: 'submit_draft',
                report_ids: ids
            })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                alert(`${data.affected} laporan berhasil diajukan ke Menu Pelaporan!\nLaporan kini siap diverifikasi oleh Katim & Kabalmon.`);
                location.href = 'monitoring_radio_fm.php?tab=draft';
            } else {
                alert(data.message || 'Gagal submit.');
            }
        })
        .catch(e => {
            alert('Terjadi kesalahan jaringan.');
        });
    }
}

// Hapus Draft
function deleteDraftReport(id, code) {
    if (confirm(`Apakah Anda yakin ingin menghapus draft ${code}? Data pengukuran yang dihapus tidak dapat dikembalikan.`)) {
        fetch('api/delete_report.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({ report_id: id })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                alert(`Draft ${code} berhasil dihapus.`);
                location.href = 'monitoring_radio_fm.php?tab=draft';
            } else {
                alert(data.message || 'Gagal menghapus draft.');
            }
        })
        .catch(e => {
            alert('Terjadi kesalahan jaringan.');
        });
    }
}

// Modal Pratinjau Draft Lengkap Berstandar Balmon Samarinda
let draftPreviewModalInstance = null;
let currentDraftViewingId = null;
let currentDraftViewingCode = null;

function openDraftPreviewModal(report) {
    currentDraftViewingId = report.id;
    currentDraftViewingCode = report.report_code;

    // Set modal headers
    document.getElementById('pvDraftCode').innerText = report.report_code || 'DRAFT-RFM';
    document.getElementById('pvDraftTitle').innerText = report.title || 'Pengukuran Stasiun Radio Siaran FM';
    document.getElementById('pvDraftTarget').innerText = (report.target_name || '-') + ' (' + (report.frequency || '-') + ')';

    // Show loading state
    const loadingHtml = `
        <div class="text-center py-5">
            <div class="spinner-border text-primary mb-3" style="width: 3rem; height: 3rem;" role="status"></div>
            <h6 class="fw-bold text-dark mb-1">Menyusun Draft Dokumen Resmi Balmon Samarinda...</h6>
            <p class="text-muted fs-12 mb-0">Memuat Buku Laporan (BAB I-III), Simulasi Nota Dinas Katim, Disposisi Kabalmon, dan Berita Acara.</p>
        </div>
    `;

    document.getElementById('pvDocBook').innerHTML = loadingHtml;
    document.getElementById('pvDocKatim').innerHTML = loadingHtml;
    document.getElementById('pvDocKabalmon').innerHTML = loadingHtml;
    document.getElementById('pvDocBap').innerHTML = loadingHtml;

    // Quick Tech Parameters fallback
    let tech = {};
    try {
        tech = typeof report.technical_data === 'string' ? JSON.parse(report.technical_data) : (report.technical_data || {});
    } catch(e) {}
    const st = tech.station || {};
    const spt = tech.spt_data || {};

    document.getElementById('pvQuickSpt').innerText = spt.spt_number || '-';
    document.getElementById('pvQuickSptDate').innerText = spt.spt_date || '-';
    document.getElementById('pvQuickTarget').innerText = report.target_name || '-';
    document.getElementById('pvQuickIsr').innerText = st.isr_number || '-';
    document.getElementById('pvQuickFreq').innerText = (st.measured_frequency || report.frequency) + ' MHz';
    document.getElementById('pvQuickOffset').innerText = (st.offset_khz || '-') + ' kHz';
    document.getElementById('pvQuickDeviasi').innerText = (st.frequency_deviation || '-') + ' kHz';
    document.getElementById('pvQuickObw').innerText = (st.bandwidth || '-') + ' kHz';
    document.getElementById('pvQuickLevel').innerText = (st.received_level || '-') + ' dBm';
    document.getElementById('pvQuickField').innerText = (st.field_strength || '-') + ' dBuV/m';
    document.getElementById('pvQuickPower').innerText = (st.tx_power_watt || '-') + ' Watt';
    document.getElementById('pvQuickErp').innerText = (st.erp_calculated || '-') + ' dBm';
    document.getElementById('pvQuickHarmonic').innerText = 'H1: ' + (st.harmonic_1 || '-') + ' dBc | H2: ' + (st.harmonic_2 || '-') + ' dBc | H3: ' + (st.harmonic_3 || '-') + ' dBc';
    document.getElementById('pvQuickLocation').innerText = report.location || '-';
    document.getElementById('pvQuickCoords').innerText = report.latitude + ', ' + report.longitude;
    document.getElementById('pvQuickOfficer').innerText = (report.officer_name || '-') + ' (' + report.date_monitored + ')';
    document.getElementById('pvQuickCompliance').innerText = st.compliance_status || 'Sesuai ISR';

    // Show modal
    if (!draftPreviewModalInstance) {
        draftPreviewModalInstance = new bootstrap.Modal(document.getElementById('modalDraftPreview'));
    }
    draftPreviewModalInstance.show();

    // Default activate tab 1 (Semua Berkas - Collapse)
    const firstTabEl = document.querySelector('#modalDraftTabs button[data-bs-target="#tabPvAllCollapse"]');
    if (firstTabEl) {
        bootstrap.Tab.getOrCreateInstance(firstTabEl).show();
    }

    // Set loading placeholders
    const pvLoadingHtml = '<div class="text-center py-4 text-muted"><i class="fa fa-spinner fa-spin me-2"></i> Memuat pratinjau dokumen...</div>';
    const allDocIds = ['pvDocAllBook', 'pvDocAllKatim', 'pvDocAllDisposisi', 'pvDocAllBap', 'pvDocBook', 'pvDocKatim', 'pvDocKabalmon', 'pvDocBap'];
    allDocIds.forEach(id => {
        const el = document.getElementById(id);
        if (el) el.innerHTML = pvLoadingHtml;
    });

    // Fetch full rendered official documents
    fetch('api/preview_draft_report.php?id=' + report.id)
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                // Buku Laporan
                const bookContent = `
                    <div class="mb-3 alert alert-info py-2 px-3 rounded-3 d-flex align-items-center justify-content-between fs-12">
                        <div>
                            <i class="fa fa-info-circle me-1"></i> <strong>Draft Buku Laporan Resmi (BAB I - III)</strong> disesuaikan dengan format Balai Monitor SFR Kelas I Samarinda.
                        </div>
                        <span class="badge bg-white text-primary border">Acuan Laporan Resmi</span>
                    </div>
                    ${data.book_html}
                `;
                if (document.getElementById('pvDocAllBook')) document.getElementById('pvDocAllBook').innerHTML = bookContent;
                if (document.getElementById('pvDocBook')) document.getElementById('pvDocBook').innerHTML = bookContent;

                // Nota Dinas Katim Simulation
                const katimContent = `
                    <div class="mb-3 alert alert-warning py-2 px-3 rounded-3 d-flex align-items-center justify-content-between fs-12">
                        <div>
                            <i class="fa fa-clock me-1"></i> <strong>Simulasi Nota Dinas Ketua Tim:</strong> Dokumen ini akan <strong>dibuat & ditandatangani otomatis</strong> oleh Katim saat menyetujui (approve) laporan di Menu Pelaporan.
                        </div>
                        <span class="badge bg-warning text-dark border">Auto Generate Katim</span>
                    </div>
                    ${data.nota_katim_html}
                `;
                if (document.getElementById('pvDocAllKatim')) document.getElementById('pvDocAllKatim').innerHTML = katimContent;
                if (document.getElementById('pvDocKatim')) document.getElementById('pvDocKatim').innerHTML = katimContent;

                // Lembar Disposisi Kabalmon Simulation
                const disposisiContent = `
                    <div class="mb-3 alert alert-primary py-2 px-3 rounded-3 d-flex align-items-center justify-content-between fs-12">
                        <div>
                            <i class="fa fa-stamp me-1"></i> <strong>Simulasi Lembar Disposisi Kepala Balai:</strong> Dokumen ini akan <strong>dibuat & disahkan otomatis</strong> oleh Kabalmon setelah Katim menyetujui laporan.
                        </div>
                        <span class="badge bg-primary text-white border">Auto Generate Kabalmon</span>
                    </div>
                    ${data.disposisi_html}
                `;
                if (document.getElementById('pvDocAllDisposisi')) document.getElementById('pvDocAllDisposisi').innerHTML = disposisiContent;
                if (document.getElementById('pvDocKabalmon')) document.getElementById('pvDocKabalmon').innerHTML = disposisiContent;

                // Berita Acara (BAP)
                const bapContent = `
                    <div class="mb-3 alert alert-secondary py-2 px-3 rounded-3 d-flex align-items-center justify-content-between fs-12">
                        <div>
                            <i class="fa fa-clipboard-check me-1"></i> <strong>Draft Berita Acara Pemeriksaan (BAP)</strong> Stasiun Radio Siaran FM.
                        </div>
                        <span class="badge bg-white text-dark border">BAP Stasiun</span>
                    </div>
                    ${data.bap_html}
                `;
                if (document.getElementById('pvDocAllBap')) document.getElementById('pvDocAllBap').innerHTML = bapContent;
                if (document.getElementById('pvDocBap')) document.getElementById('pvDocBap').innerHTML = bapContent;
            } else {
                const errMsg = `<div class="alert alert-danger m-3">${data.message || 'Gagal memuat pratinjau dokumen.'}</div>`;
                if (document.getElementById('pvDocAllBook')) document.getElementById('pvDocAllBook').innerHTML = errMsg;
                if (document.getElementById('pvDocBook')) document.getElementById('pvDocBook').innerHTML = errMsg;
            }
        })
        .catch(err => {
            console.error(err);
            const errWarn = `<div class="alert alert-warning m-3">Pratinjau HTML dokumen lengkap belum tersedia atau jaringan bermasalah. Silakan gunakan tab "Parameter Teknis".</div>`;
            if (document.getElementById('pvDocAllBook')) document.getElementById('pvDocAllBook').innerHTML = errWarn;
            if (document.getElementById('pvDocBook')) document.getElementById('pvDocBook').innerHTML = errWarn;
        });
}

function toggleAllDraftModalCollapses(show) {
    const colIds = ['colPvDisposisi', 'colPvKatim', 'colPvBook', 'colPvBap', 'colPvTech'];
    colIds.forEach(id => {
        const el = document.getElementById(id);
        if (el) {
            const inst = bootstrap.Collapse.getOrCreateInstance(el, { toggle: false });
            if (show) {
                inst.show();
            } else {
                inst.hide();
            }
        }
    });
}

function submitDraftFromModal() {
    if (currentDraftViewingId && currentDraftViewingCode) {
        if (draftPreviewModalInstance) {
            draftPreviewModalInstance.hide();
        }
        submitDraftReport(currentDraftViewingId, currentDraftViewingCode);
    }
}

function printSnippet(elementId, title) {
    const el = document.getElementById(elementId);
    if (!el) return;
    const printWin = window.open('', '_blank');
    printWin.document.write(`
        <!DOCTYPE html>
        <html>
        <head>
            <title>${title || 'Dokumen Laporan'}</title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
            <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
            </head>
        <body>
            ${el.innerHTML}
        </body>
        </html>
    `);
    printWin.document.close();
    printWin.focus();
    setTimeout(() => {
        printWin.print();
        printWin.close();
    }, 600);
}

function printActiveDraftDoc() {
    const activePane = document.querySelector('#modalDraftTabsContent .tab-pane.active');
    if (!activePane) return;
    
    const printWin = window.open('', '_blank');
    printWin.document.write(`
        <!DOCTYPE html>
        <html>
        <head>
            <title>Cetak Draft - ${currentDraftViewingCode || 'Laporan'}</title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
            <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
            </head>
        <body>
            ${activePane.innerHTML}
        </body>
        </html>
    `);
    printWin.document.close();
    printWin.focus();
    setTimeout(() => {
        printWin.print();
        printWin.close();
    }, 600);
}

// ==========================================
// KONTROL MODAL EDIT DRAFT LAPORAN LENGKAP
// (Laporan Utama, Nota Dinas Katim, BAP, Lampiran Hasil Ukur)
// ==========================================
let editDraftModalInstance = null;
let editDraftStationsData = [];

function openEditDraftFromPreview() {
    if (currentDraftViewingId) {
        if (draftPreviewModalInstance) {
            draftPreviewModalInstance.hide();
        }
        openEditDraftModal(currentDraftViewingId);
    }
}

function openEditDraftModal(reportId) {
    if (!reportId) return;

    // Inisialisasi modal
    if (!editDraftModalInstance) {
        editDraftModalInstance = new bootstrap.Modal(document.getElementById('modalEditDraftReport'));
    }

    // Set loading state
    document.getElementById('editDraftReportId').value = reportId;
    document.getElementById('editDraftReportCode').innerText = 'MEMUAT...';
    document.getElementById('editDraftStationsContainer').innerHTML = `
        <div class="text-center py-5">
            <div class="spinner-border text-primary mb-2" role="status"></div>
            <div class="text-muted fs-12">Memuat seluruh data draft laporan resmi...</div>
        </div>
    `;

    // Reset tab aktif ke Tab 1 (Laporan Utama)
    const firstTabBtn = document.querySelector('#modalEditDraftTabs button[data-bs-target="#tabEditBook"]');
    if (firstTabBtn) {
        bootstrap.Tab.getOrCreateInstance(firstTabBtn).show();
    }

    editDraftModalInstance.show();

    // Fetch data draft lengkap
    fetch('api/get_draft_report.php?id=' + reportId)
        .then(res => res.json())
        .then(data => {
            if (!data.success) {
                alert(data.message || 'Gagal memuat data draft laporan.');
                editDraftModalInstance.hide();
                return;
            }

            document.getElementById('editDraftReportCode').innerText = data.report_code || ('DRAFT #' + reportId);

            // 1. Populasi Laporan Utama (BAB I - III)
            const book = data.laporan_utama || {};
            document.getElementById('editBookTitle').value = book.title || '';
            document.getElementById('editBookLocation').value = book.location || '';
            document.getElementById('editBookDateMonitored').value = book.date_monitored || '';
            document.getElementById('editBookSptNumber').value = book.spt_number || '';
            document.getElementById('editBookSptDate').value = book.spt_date || '';
            document.getElementById('editBookStartDate').value = book.start_date || '';
            document.getElementById('editBookEndDate').value = book.end_date || '';
            document.getElementById('editBookMaksudTujuan').value = book.maksud_tujuan || '';
            document.getElementById('editBookKesimpulan').value = book.kesimpulan || '';
            document.getElementById('editBookSaran').value = book.saran || '';

            // 2. Populasi Nota Dinas Katim
            const nd = data.nota_dinas || {};
            document.getElementById('editNdNomor').value = nd.nomor_nota || '';
            document.getElementById('editNdTanggal').value = nd.tanggal_display || '';
            document.getElementById('editNdKepada').value = nd.kepada || 'Yth. Kepala Balai Monitor Samarinda';
            document.getElementById('editNdDari').value = nd.dari || 'Ketua Tim Kerja Monitoring dan Penertiban SFR dan APT';
            document.getElementById('editNdHal').value = nd.hal || '';
            document.getElementById('editNdPembuka').value = nd.pembuka || '';
            document.getElementById('editNdTelaah').value = nd.telaah_teknis || '';
            document.getElementById('editNdRekomendasi').value = nd.rekomendasi || '';

            // 3. Populasi Berita Acara Pemeriksaan (BAP)
            const bap = data.berita_acara || {};
            document.getElementById('editBapNomor').value = bap.no_bap || '';
            document.getElementById('editBapTanggal').value = bap.bap_date || '';
            document.getElementById('editBapPicName').value = bap.pic_name || '';
            document.getElementById('editBapPicJabatan').value = bap.pic_jabatan || '';
            document.getElementById('editBapPhone').value = bap.phone || '';
            document.getElementById('editBapEmail').value = bap.email || '';
            document.getElementById('editBapTxAddress').value = bap.tx_address || '';
            document.getElementById('editBapTxKecamatan').value = bap.tx_kecamatan || '';
            document.getElementById('editBapTemuan').value = bap.temuan || '';
            document.getElementById('editBapTindakLanjut').value = bap.tindak_lanjut || '';

            // 4. Populasi Lampiran Hasil Ukur (Stasiun Radio FM)
            editDraftStationsData = data.stations || [];
            if (!editDraftStationsData.length) {
                editDraftStationsData = [createNewDefaultStation()];
            }
            renderEditDraftStations();
        })
        .catch(err => {
            console.error(err);
            alert('Terjadi kesalahan jaringan saat memuat draft laporan.');
            editDraftModalInstance.hide();
        });
}

function createNewDefaultStation(index) {
    const defaultLocation = document.getElementById('editBookLocation')?.value || 'Kota Balikpapan';
    return {
        station_name: 'Stasiun Radio FM #' + (index || 1),
        client_name: 'PT. Radio Swara Nusantara',
        penyelenggara: 'PT. Radio Swara Nusantara',
        isr_number: '01928374/BALMON.64',
        isr_expiry: 'Masih Berlaku',
        measured_frequency: '100.0',
        offset_khz: '0',
        frequency_deviation: '72.5',
        received_level: '-9.53',
        field_strength: '103.94',
        bandwidth: '135',
        tx_power_watt: '2000',
        erp_calculated: '66.3638',
        harmonic_1: '72.63',
        harmonic_2: '72.25',
        harmonic_3: '70.55',
        tx_lat: '-1.2379',
        tx_lng: '116.8529',
        compliance_status: 'Hasil Pengukuran Sesuai Ketentuan Teknis',
        notes: 'Pancaran stabil dan sesuai izin'
    };
}

function renderEditDraftStations() {
    const container = document.getElementById('editDraftStationsContainer');
    if (!container) return;

    const countBadge = document.getElementById('editStationsBadgeCount');
    if (countBadge) countBadge.innerText = editDraftStationsData.length + ' Stasiun';

    let html = '';
    editDraftStationsData.forEach((st, idx) => {
        const isCompliant = (st.compliance_status || '').toLowerCase().includes('sesuai');
        const stTitle = st.station_name || st.client_name || ('Stasiun #' + (idx + 1));
        const freqVal = String(st.measured_frequency || '100').replace(/MHz|mhz|\s/g, '');

        html += `
            <div class="card border-0 shadow-sm rounded-4 mb-3 overflow-hidden station-edit-card" data-index="${idx}" style="border: 1px solid #e2e8f0 !important;">
                <div class="card-header bg-white p-3 border-bottom d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-primary text-white px-2.5 py-1 rounded-pill fs-11 font-monospace">STN #${idx + 1}</span>
                        <strong class="text-dark fs-13 st-card-title">${escapeHtml(stTitle)}</strong>
                        <span class="badge bg-info bg-opacity-10 text-info border fs-11 st-card-freq">${escapeHtml(freqVal)} MHz</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        ${editDraftStationsData.length > 1 ? `
                            <button type="button" class="btn btn-outline-danger btn-xs rounded-pill px-2.5" onclick="removeStationInEditModal(${idx})" title="Hapus Stasiun Ini">
                                <i class="fa fa-trash me-1"></i> Hapus Stasiun
                            </button>
                        ` : ''}
                    </div>
                </div>
                <div class="card-body p-3.5 bg-white">
                    <div class="row g-2.5">
                        <div class="col-md-6 col-12">
                            <label class="form-label fw-semibold fs-11 mb-1">Nama Penyelenggara / Badan Hukum</label>
                            <input type="text" class="form-control form-control-sm st-field" data-field="client_name" value="${escapeHtml(st.client_name || '')}" placeholder="PT. Radio..." oninput="updateStationCardHeader(${idx})">
                        </div>
                        <div class="col-md-6 col-12">
                            <label class="form-label fw-semibold fs-11 mb-1">Nama Siaran / Stasiun Radio</label>
                            <input type="text" class="form-control form-control-sm st-field" data-field="station_name" value="${escapeHtml(st.station_name || '')}" placeholder="Radio..." oninput="updateStationCardHeader(${idx})">
                        </div>
                        <div class="col-md-6 col-12">
                            <label class="form-label fw-semibold fs-11 mb-1">Nomor Izin Stasiun Radio (ISR)</label>
                            <input type="text" class="form-control form-control-sm font-monospace st-field" data-field="isr_number" value="${escapeHtml(st.isr_number || '')}" placeholder="01928374/BALMON.64">
                        </div>
                        <div class="col-md-6 col-12">
                            <label class="form-label fw-semibold fs-11 mb-1">Masa Berlaku ISR</label>
                            <input type="text" class="form-control form-control-sm st-field" data-field="isr_expiry" value="${escapeHtml(st.isr_expiry || 'Masih Berlaku')}" placeholder="Masih Berlaku">
                        </div>
                        <div class="col-md-3 col-6">
                            <label class="form-label fw-semibold fs-11 mb-1">Frekuensi Ukur (MHz)</label>
                            <input type="text" class="form-control form-control-sm font-monospace fw-bold text-primary st-field" data-field="measured_frequency" value="${escapeHtml(freqVal)}" placeholder="103.5" oninput="updateStationCardHeader(${idx})">
                        </div>
                        <div class="col-md-3 col-6">
                            <label class="form-label fw-semibold fs-11 mb-1">Carrier Offset (Hz)</label>
                            <input type="text" class="form-control form-control-sm font-monospace st-field" data-field="offset_khz" value="${escapeHtml(st.offset_khz || '0')}" placeholder="0">
                        </div>
                        <div class="col-md-3 col-6">
                            <label class="form-label fw-semibold fs-11 mb-1">Deviasi Frekuensi (kHz)</label>
                            <input type="text" class="form-control form-control-sm font-monospace st-field" data-field="frequency_deviation" value="${escapeHtml(st.frequency_deviation || '72.5')}" placeholder="<= 75">
                        </div>
                        <div class="col-md-3 col-6">
                            <label class="form-label fw-semibold fs-11 mb-1">Bandwidth OBW (kHz)</label>
                            <input type="text" class="form-control form-control-sm font-monospace st-field" data-field="bandwidth" value="${escapeHtml(st.bandwidth || '135')}" placeholder="<= 300">
                        </div>
                        <div class="col-md-3 col-6">
                            <label class="form-label fw-semibold fs-11 mb-1">Level Penerimaan (dBm)</label>
                            <input type="text" class="form-control form-control-sm font-monospace st-field" data-field="received_level" value="${escapeHtml(st.received_level || '-9.53')}" placeholder="-9.53">
                        </div>
                        <div class="col-md-3 col-6">
                            <label class="form-label fw-semibold fs-11 mb-1">Kuat Medan (dB&mu;V/m)</label>
                            <input type="text" class="form-control form-control-sm font-monospace st-field" data-field="field_strength" value="${escapeHtml(st.field_strength || '103.94')}" placeholder="103.94">
                        </div>
                        <div class="col-md-3 col-6">
                            <label class="form-label fw-semibold fs-11 mb-1">Daya Pemancar Tx (Watt)</label>
                            <input type="text" class="form-control form-control-sm font-monospace st-field" data-field="tx_power_watt" value="${escapeHtml(st.tx_power_watt || '2000')}" placeholder="2000">
                        </div>
                        <div class="col-md-3 col-6">
                            <label class="form-label fw-semibold fs-11 mb-1">ERP Pemancar (dBm)</label>
                            <input type="text" class="form-control form-control-sm font-monospace st-field" data-field="erp_calculated" value="${escapeHtml(st.erp_calculated || '66.3638')}" placeholder="66.3638">
                        </div>
                        <div class="col-md-3 col-6">
                            <label class="form-label fw-semibold fs-11 mb-1">Koordinat Lat (GPS)</label>
                            <input type="text" class="form-control form-control-sm font-monospace st-field" data-field="tx_lat" value="${escapeHtml(st.tx_lat || '')}" placeholder="-1.2379">
                        </div>
                        <div class="col-md-3 col-6">
                            <label class="form-label fw-semibold fs-11 mb-1">Koordinat Lng (GPS)</label>
                            <input type="text" class="form-control form-control-sm font-monospace st-field" data-field="tx_lng" value="${escapeHtml(st.tx_lng || '')}" placeholder="116.8529">
                        </div>
                        <div class="col-md-6 col-12">
                            <label class="form-label fw-semibold fs-11 mb-1">Status Kepatuhan Teknis</label>
                            <select class="form-select form-select-sm no-bootstrap-select st-field" data-field="compliance_status">
                                <option value="Hasil Pengukuran Sesuai Ketentuan Teknis" ${st.compliance_status && st.compliance_status.includes('Sesuai') ? 'selected' : ''}>Hasil Pengukuran Sesuai Ketentuan Teknis</option>
                                <option value="Perlu Penyesuaian Parameter Teknis" ${st.compliance_status && st.compliance_status.includes('Penyesuaian') ? 'selected' : ''}>Perlu Penyesuaian Parameter Teknis</option>
                                <option value="Tidak Sesuai Ketentuan Teknis" ${st.compliance_status && st.compliance_status.includes('Tidak Sesuai') ? 'selected' : ''}>Tidak Sesuai Ketentuan Teknis</option>
                            </select>
                        </div>
                        <div class="col-md-4 col-4">
                            <label class="form-label fw-semibold fs-11 mb-1">Harmonisa H1 (dBc)</label>
                            <input type="text" class="form-control form-control-sm font-monospace st-field" data-field="harmonic_1" value="${escapeHtml(st.harmonic_1 || '72.63')}" placeholder="72.63">
                        </div>
                        <div class="col-md-4 col-4">
                            <label class="form-label fw-semibold fs-11 mb-1">Harmonisa H2 (dBc)</label>
                            <input type="text" class="form-control form-control-sm font-monospace st-field" data-field="harmonic_2" value="${escapeHtml(st.harmonic_2 || '72.25')}" placeholder="72.25">
                        </div>
                        <div class="col-md-4 col-4">
                            <label class="form-label fw-semibold fs-11 mb-1">Harmonisa H3 (dBc)</label>
                            <input type="text" class="form-control form-control-sm font-monospace st-field" data-field="harmonic_3" value="${escapeHtml(st.harmonic_3 || '70.55')}" placeholder="70.55">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold fs-11 mb-1">Catatan Pengukuran Lapangan</label>
                            <input type="text" class="form-control form-control-sm st-field" data-field="notes" value="${escapeHtml(st.notes || 'Pancaran stabil dan sesuai izin')}" placeholder="Catatan lapangan...">
                        </div>
                    </div>
                </div>
            </div>
        `;
    });

    container.innerHTML = html;
}

function updateStationCardHeader(idx) {
    const card = document.querySelector(`.station-edit-card[data-index="${idx}"]`);
    if (!card) return;
    const stNameInput = card.querySelector('[data-field="station_name"]');
    const clNameInput = card.querySelector('[data-field="client_name"]');
    const freqInput = card.querySelector('[data-field="measured_frequency"]');

    const titleEl = card.querySelector('.st-card-title');
    const freqEl = card.querySelector('.st-card-freq');

    if (titleEl) {
        titleEl.textContent = (stNameInput && stNameInput.value.trim()) || (clNameInput && clNameInput.value.trim()) || ('Stasiun #' + (idx + 1));
    }
    if (freqEl && freqInput) {
        freqEl.textContent = (freqInput.value.trim() || '100') + ' MHz';
    }
}

function addStationInEditModal() {
    collectCurrentStationCardValues();
    editDraftStationsData.push(createNewDefaultStation(editDraftStationsData.length + 1));
    renderEditDraftStations();
}

function removeStationInEditModal(idx) {
    if (editDraftStationsData.length <= 1) {
        alert('Minimal satu stasiun harus ada dalam laporan pengukuran.');
        return;
    }
    if (confirm('Hapus data stasiun ini dari daftar pengukuran draft?')) {
        collectCurrentStationCardValues();
        editDraftStationsData.splice(idx, 1);
        renderEditDraftStations();
    }
}

function collectCurrentStationCardValues() {
    const cards = document.querySelectorAll('.station-edit-card');
    cards.forEach((card, idx) => {
        if (!editDraftStationsData[idx]) editDraftStationsData[idx] = {};
        const fields = card.querySelectorAll('.st-field');
        fields.forEach(field => {
            const prop = field.getAttribute('data-field');
            if (prop) {
                editDraftStationsData[idx][prop] = field.value;
            }
        });
    });
}

function saveDraftReportChanges() {
    const reportId = document.getElementById('editDraftReportId').value;
    if (!reportId) {
        alert('ID laporan tidak ditemukan.');
        return;
    }

    collectCurrentStationCardValues();

    if (!editDraftStationsData.length) {
        alert('Minimal satu data stasiun ukur harus disertakan.');
        return;
    }

    const payload = {
        report_id: parseInt(reportId),
        laporan_utama: {
            title: document.getElementById('editBookTitle').value.trim(),
            location: document.getElementById('editBookLocation').value.trim(),
            date_monitored: document.getElementById('editBookDateMonitored').value,
            spt_number: document.getElementById('editBookSptNumber').value.trim(),
            spt_date: document.getElementById('editBookSptDate').value.trim(),
            start_date: document.getElementById('editBookStartDate').value,
            end_date: document.getElementById('editBookEndDate').value,
            maksud_tujuan: document.getElementById('editBookMaksudTujuan').value.trim(),
            kesimpulan: document.getElementById('editBookKesimpulan').value.trim(),
            saran: document.getElementById('editBookSaran').value.trim()
        },
        nota_dinas: {
            nomor_nota: document.getElementById('editNdNomor').value.trim(),
            tanggal_display: document.getElementById('editNdTanggal').value.trim(),
            kepada: document.getElementById('editNdKepada').value.trim(),
            dari: document.getElementById('editNdDari').value.trim(),
            hal: document.getElementById('editNdHal').value.trim(),
            pembuka: document.getElementById('editNdPembuka').value.trim(),
            telaah_teknis: document.getElementById('editNdTelaah').value.trim(),
            rekomendasi: document.getElementById('editNdRekomendasi').value.trim()
        },
        berita_acara: {
            no_bap: document.getElementById('editBapNomor').value.trim(),
            bap_date: document.getElementById('editBapTanggal').value.trim(),
            pic_name: document.getElementById('editBapPicName').value.trim(),
            pic_jabatan: document.getElementById('editBapPicJabatan').value.trim(),
            phone: document.getElementById('editBapPhone').value.trim(),
            email: document.getElementById('editBapEmail').value.trim(),
            tx_address: document.getElementById('editBapTxAddress').value.trim(),
            tx_kecamatan: document.getElementById('editBapTxKecamatan').value.trim(),
            temuan: document.getElementById('editBapTemuan').value.trim(),
            tindak_lanjut: document.getElementById('editBapTindakLanjut').value.trim()
        },
        stations: editDraftStationsData
    };

    const btnTop = document.getElementById('btnSaveDraftTop');
    const btnBottom = document.getElementById('btnSaveDraftBottom');
    if (btnTop) { btnTop.disabled = true; btnTop.innerHTML = '<i class="fa fa-spinner fa-spin me-1"></i> Menyimpan...'; }
    if (btnBottom) { btnBottom.disabled = true; btnBottom.innerHTML = '<i class="fa fa-spinner fa-spin me-1"></i> Menyimpan...'; }

    fetch('api/update_draft_report.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            alert('Perubahan berkas draft laporan (' + (data.report_code || '') + ') berhasil disimpan!\nSeluruh dokumen (Laporan Utama, Nota Dinas, BAP, dan Lampiran Ukur) telah diperbarui.');
            if (editDraftModalInstance) {
                editDraftModalInstance.hide();
            }
            location.href = 'monitoring_radio_fm.php?tab=draft';
        } else {
            alert(data.message || 'Gagal menyimpan perubahan draft laporan.');
            if (btnTop) { btnTop.disabled = false; btnTop.innerHTML = '<i class="fa fa-floppy-disk me-1"></i> Simpan Perubahan'; }
            if (btnBottom) { btnBottom.disabled = false; btnBottom.innerHTML = '<i class="fa fa-floppy-disk me-1"></i> Simpan Perubahan Draft'; }
        }
    })
    .catch(err => {
        console.error(err);
        alert('Terjadi kesalahan jaringan saat menyimpan draft.');
        if (btnTop) { btnTop.disabled = false; btnTop.innerHTML = '<i class="fa fa-floppy-disk me-1"></i> Simpan Perubahan'; }
        if (btnBottom) { btnBottom.disabled = false; btnBottom.innerHTML = '<i class="fa fa-floppy-disk me-1"></i> Simpan Perubahan Draft'; }
    });
}

function escapeHtml(str) {
    if (!str) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

// ============================================================
// BAGIAN 2: LEAFLET GIS MAP RADIO FM CONTROLLER
// ============================================================
// GIS Data & Leaflet Map Controller (rfmStationsData injected via PHP)

let rfmMap = null;
let layerGroupTerukur = null;
let layerGroupSims = null;
let layerGroupRadius = null;
let layerGroupLines = null;
let stationMarkers = {};
let activeStationId = null;

function initRfmGisMap() {
    if (rfmMap) return;
    const mapContainer = document.getElementById('rfmGisMap');
    if (!mapContainer) return;

    // Default center: Samarinda / East Kalimantan
    rfmMap = L.map('rfmGisMap', {
        center: [-0.502, 117.153],
        zoom: 8,
        zoomControl: true,
        scrollWheelZoom: true
    });

    // Base Layers: OpenStreetMap, Carto Light, Esri Satellite
    const osmLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap | Balmon Kelas I Samarinda'
    });

    const esriSatLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
        maxZoom: 19,
        attribution: 'Tiles &copy; Esri &mdash; Balmon Samarinda'
    });

    const cartoLightLayer = L.tileLayer('https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png', {
        maxZoom: 19,
        attribution: '&copy; CartoDB | Balmon Samarinda'
    });

    osmLayer.addTo(rfmMap);

    const baseMaps = {
        "Peta Standar (OSM)": osmLayer,
        "Peta Terang (Clean)": cartoLightLayer,
        "Citra Satelit (Esri)": esriSatLayer
    };

    L.control.layers(baseMaps, null, { position: 'topright' }).addTo(rfmMap);
    L.control.scale({ imperial: false, metric: true, position: 'bottomright' }).addTo(rfmMap);

    // Initialize Layer Groups
    layerGroupTerukur = L.layerGroup().addTo(rfmMap);
    layerGroupSims = L.layerGroup().addTo(rfmMap);
    layerGroupRadius = L.layerGroup().addTo(rfmMap);
    layerGroupLines = L.layerGroup().addTo(rfmMap);

    // Initial render
    applyMapFilter();
}

function createTerukurDivIcon(freq, isSelected) {
    return L.divIcon({
        className: 'rfm-custom-marker-terukur',
        html: `
            <div style="position: relative; width: 34px; height: 34px; display: flex; align-items: center; justify-content: center;">
                <div class="rfm-pulse-ring" style="background: rgba(0, 112, 224, 0.3); ${isSelected ? 'background: rgba(239, 68, 68, 0.4); transform: scale(1.5);' : ''}"></div>
                <div style="width: 24px; height: 24px; background: ${isSelected ? '#dc2626' : '#0070E0'}; border: 2.5px solid #ffffff; border-radius: 50%; box-shadow: 0 2px 6px rgba(0,0,0,0.35); display: flex; align-items: center; justify-content: center; color: white;">
                    <i class="fa fa-tower-broadcast" style="font-size: 11px;"></i>
                </div>
                <div style="position: absolute; bottom: -12px; background: ${isSelected ? '#991b1b' : '#003C8C'}; color: #fff; font-size: 9px; font-weight: 700; padding: 1px 4px; border-radius: 4px; border: 1px solid #fff; white-space: nowrap; box-shadow: 0 1px 3px rgba(0,0,0,0.25);">
                    ${freq}
                </div>
            </div>
        `,
        iconSize: [34, 44],
        iconAnchor: [17, 22],
        popupAnchor: [0, -22]
    });
}

function createSimsDivIcon(freq, isSelected) {
    return L.divIcon({
        className: 'rfm-custom-marker-sims',
        html: `
            <div style="position: relative; width: 28px; height: 28px; display: flex; align-items: center; justify-content: center;">
                <div style="width: 20px; height: 20px; background: #10b981; border: 2px solid #ffffff; border-radius: 50%; box-shadow: 0 2px 5px rgba(0,0,0,0.3); display: flex; align-items: center; justify-content: center; color: white;">
                    <i class="fa fa-file-shield" style="font-size: 10px;"></i>
                </div>
            </div>
        `,
        iconSize: [28, 28],
        iconAnchor: [14, 14],
        popupAnchor: [0, -14]
    });
}

function buildPopupHtml(st) {
    const isCompliant = st.status.toLowerCase().includes('sesuai') || st.status.toLowerCase().includes('memenuhi');
    const deviasiNum = parseFloat(st.deviasi);
    const deviasiOk = isNaN(deviasiNum) || deviasiNum <= 75;

    let offsetInfo = '';
    if (st.offset_m > 0) {
        const offsetColor = st.offset_m > 200 ? '#dc2626' : (st.offset_m > 50 ? '#ea580c' : '#16a34a');
        offsetInfo = `
            <tr>
                <td style="color: #64748b; padding: 3px 0;">Pergeseran Titik (SIMS &harr; Terukur):</td>
                <td style="font-weight: 700; text-align: right; color: ${offsetColor};">
                    ${st.offset_m} meter <span style="font-size: 9px; background:#fff7ed; color:#ea580c; border:1px solid #ffedd5; padding:1px 4px; border-radius:3px;">Garis Orange</span>
                </td>
            </tr>
        `;
    }

    return `
        <div class="rfm-popup-card" style="min-width: 290px; max-width: 340px; font-family: 'Poppins', sans-serif;">
            <div style="border-bottom: 2px solid #0070E0; padding-bottom: 8px; margin-bottom: 8px;">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 8px;">
                    <div style="font-size: 12px; font-weight: 700; color: #0f172a; line-height: 1.3;">${st.penyelenggara}</div>
                    <span style="background: #e0f2fe; color: #0284c7; font-size: 11px; font-weight: 700; padding: 2px 6px; border-radius: 6px; white-space: nowrap; border: 1px solid #bae6fd;">${st.freq_ukur} MHz</span>
                </div>
                <div style="font-size: 11px; color: #64748b; margin-top: 4px; display: flex; align-items: center; gap: 4px;">
                    <i class="fa fa-location-dot" style="color: #ef4444;"></i>
                    <span>${st.kab_kota}</span> &bull; 
                    <span style="color: #0369a1; font-weight: 600;">${st.wilayah_layanan}</span>
                </div>
            </div>

            <table style="width: 100%; font-size: 11px; border-collapse: collapse; margin-bottom: 8px;">
                <tr>
                    <td style="color: #64748b; padding: 3px 0;">No. ISR / SIMS:</td>
                    <td style="font-weight: 600; text-align: right; color: #1e293b; font-family: monospace;">${st.isr_no} <span style="color: #94a3b8;">(#${st.id_sims})</span></td>
                </tr>
                <tr>
                    <td style="color: #64748b; padding: 3px 0;">Frekuensi ISR:</td>
                    <td style="font-weight: 600; text-align: right; color: #1e293b;">${st.freq_isr} MHz</td>
                </tr>
                <tr>
                    <td style="color: #64748b; padding: 3px 0;">Deviasi Frekuensi:</td>
                    <td style="font-weight: 700; text-align: right; color: ${deviasiOk ? '#16a34a' : '#dc2626'};">
                        ${st.deviasi} kHz <span style="font-size: 9px;">${deviasiOk ? '(≤ 75 kHz)' : '(OVER)'}</span>
                    </td>
                </tr>
                <tr>
                    <td style="color: #64748b; padding: 3px 0;">Kuat Medan & BW:</td>
                    <td style="font-weight: 600; text-align: right; color: #1e293b;">${st.field_strength} dB&micro;V/m &bull; ${st.bandwidth} kHz</td>
                </tr>
                <tr>
                    <td style="color: #64748b; padding: 3px 0;">Status Kepatuhan:</td>
                    <td style="font-weight: 700; text-align: right;">
                        <span style="background: ${isCompliant ? '#dcfce7' : '#fee2e2'}; color: ${isCompliant ? '#15803d' : '#991b1b'}; padding: 2px 6px; border-radius: 4px; font-size: 10px;">${st.status}</span>
                    </td>
                </tr>
                <tr>
                    <td style="color: #64748b; padding: 3px 0;">Koordinat Terukur:</td>
                    <td style="font-family: monospace; font-size: 10px; text-align: right; color: #0070E0;">${st.act_lat.toFixed(6)}, ${st.act_lng.toFixed(6)}</td>
                </tr>
                <tr>
                    <td style="color: #64748b; padding: 3px 0;">Koordinat SIMS Izin:</td>
                    <td style="font-family: monospace; font-size: 10px; text-align: right; color: #10b981;">${st.sims_lat.toFixed(6)}, ${st.sims_lng.toFixed(6)}</td>
                </tr>
                ${offsetInfo}
            </table>

            <div style="background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 6px; padding: 6px 8px; font-size: 10px; color: #475569; margin-bottom: 8px;">
                <div style="display: flex; align-items: center; gap: 4px; margin-bottom: 2px;">
                    <span style="display:inline-block; width:10px; height:10px; border-radius:50%; border:2px dashed #0284c7; background:rgba(2,132,199,0.2);"></span>
                    <span><strong>10 km</strong> = Batas Radius Operasional (dari titik SIMS)</span>
                </div>
                <div style="display: flex; align-items: center; gap: 4px;">
                    <span style="display:inline-block; width:10px; height:10px; border-radius:50%; border:2px dashed #dc2626; background:rgba(220,38,38,0.15);"></span>
                    <span><strong>12 km</strong> = Batas Wilayah Layanan FM (dari titik SIMS)</span>
                </div>
            </div>

            <div style="display: flex; gap: 6px;">
                <button type="button" class="btn btn-xs btn-primary w-100 rounded-pill" onclick="focusStationOnMap(${st.id}, true)">
                    <i class="fa fa-bullseye me-1"></i> Pusatkan Radius
                </button>
                <a href="monitoring_radio_fm.php?tab=list&search=${encodeURIComponent(st.penyelenggara)}" class="btn btn-xs btn-outline-secondary w-100 rounded-pill">
                    <i class="fa fa-table me-1"></i> Rincian 72 Kolom
                </a>
            </div>
        </div>
    `;
}

let activeHighlightCircles = [];

function toggleMapLayers() {
    if (!rfmMap) return;
    const showTerukur = document.getElementById('toggleLayerTerukur')?.checked ?? true;
    const showSims = document.getElementById('toggleLayerSims')?.checked ?? true;
    const showRadius = document.getElementById('toggleLayerRadius')?.checked ?? true;
    const showLines = document.getElementById('toggleLayerLines')?.checked ?? true;

    if (showTerukur) {
        if (!rfmMap.hasLayer(layerGroupTerukur)) rfmMap.addLayer(layerGroupTerukur);
    } else {
        if (rfmMap.hasLayer(layerGroupTerukur)) rfmMap.removeLayer(layerGroupTerukur);
    }

    if (showSims) {
        if (!rfmMap.hasLayer(layerGroupSims)) rfmMap.addLayer(layerGroupSims);
    } else {
        if (rfmMap.hasLayer(layerGroupSims)) rfmMap.removeLayer(layerGroupSims);
    }

    if (showRadius) {
        if (!rfmMap.hasLayer(layerGroupRadius)) rfmMap.addLayer(layerGroupRadius);
    } else {
        if (rfmMap.hasLayer(layerGroupRadius)) rfmMap.removeLayer(layerGroupRadius);
    }

    if (showLines) {
        if (!rfmMap.hasLayer(layerGroupLines)) rfmMap.addLayer(layerGroupLines);
    } else {
        if (rfmMap.hasLayer(layerGroupLines)) rfmMap.removeLayer(layerGroupLines);
    }
}

function applyMapFilter() {
    if (!rfmMap) initRfmGisMap();

    const fTahun = (document.getElementById('filterMapTahun')?.value || '').trim();
    const fKab = (document.getElementById('filterMapKabKota')?.value || '').trim().toLowerCase();
    const fWilayah = (document.getElementById('filterMapWilayah')?.value || '').trim().toLowerCase();
    const fFreq = (document.getElementById('filterMapFreq')?.value || '').trim();
    const fSearch = (document.getElementById('filterMapSearch')?.value || '').trim().toLowerCase();

    layerGroupTerukur.clearLayers();
    layerGroupSims.clearLayers();
    layerGroupRadius.clearLayers();
    layerGroupLines.clearLayers();
    activeHighlightCircles = [];
    stationMarkers = {};

    const filtered = rfmStationsData.filter(st => {
        if (fTahun && String(st.year) !== fTahun) return false;
        if (fKab && !st.kab_kota.toLowerCase().includes(fKab)) return false;
        if (fWilayah && !st.wilayah_layanan.toLowerCase().includes(fWilayah)) return false;
        if (fFreq && st.freq_ukur !== fFreq && st.freq_isr !== fFreq) return false;
        if (fSearch) {
            const combined = `${st.penyelenggara} ${st.kab_kota} ${st.wilayah_layanan} ${st.freq_ukur} ${st.freq_isr} ${st.id_sims} ${st.isr_no} ${st.tx_alamat}`.toLowerCase();
            if (!combined.includes(fSearch)) return false;
        }
        return true;
    });

    // Update Counter Badges
    const counterBadge = document.getElementById('mapShownCount');
    if (counterBadge) counterBadge.textContent = filtered.length;
    const stCountBadge = document.getElementById('stationCountBadge');
    if (stCountBadge) stCountBadge.textContent = `${filtered.length} Stasiun`;

    // Populate Station Dropdown & Search Datalist
    populateStationDropdown(filtered);

    const bounds = [];

    // Plot Markers, Orange Shift Lines, and SIMS Radius Circles
    filtered.forEach(st => {
        const popupContent = buildPopupHtml(st);

        // 1. Pemancar Terukur Marker (Blue)
        if (st.act_lat && st.act_lng) {
            const terukurMarker = L.marker([st.act_lat, st.act_lng], {
                icon: createTerukurDivIcon(st.freq_ukur, activeStationId === st.id),
                title: `${st.penyelenggara} (Terukur: ${st.freq_ukur} MHz)`
            }).bindPopup(popupContent);

            terukurMarker.on('click', () => {
                focusStationOnMap(st.id, false);
            });

            layerGroupTerukur.addLayer(terukurMarker);
            bounds.push([st.act_lat, st.act_lng]);
            stationMarkers[st.id] = terukurMarker;
        }

        // 2. SIMS Izin Marker (Green)
        if (st.sims_lat && st.sims_lng) {
            const simsMarker = L.marker([st.sims_lat, st.sims_lng], {
                icon: createSimsDivIcon(st.freq_isr, false),
                title: `${st.penyelenggara} (SIMS Izin: ${st.freq_isr} MHz)`
            }).bindPopup(popupContent);

            simsMarker.on('click', () => {
                focusStationOnMap(st.id, false);
            });

            layerGroupSims.addLayer(simsMarker);
            bounds.push([st.sims_lat, st.sims_lng]);
        }

        // 3. Pergeseran Titik (Garis Orange dari titik SIMS ke titik Hasil Ukur)
        if (st.act_lat && st.act_lng && st.sims_lat && st.sims_lng && st.offset_m > 0) {
            const line = L.polyline([
                [st.sims_lat, st.sims_lng],
                [st.act_lat, st.act_lng]
            ], {
                color: '#ea580c',
                weight: 3.5,
                dashArray: '5, 5',
                opacity: 0.95,
                lineCap: 'round',
                lineJoin: 'round'
            }).bindTooltip(`
                <div style="font-family: 'Poppins', sans-serif; font-size: 11px;">
                    <strong style="color: #ea580c;"><i class="fa fa-arrows-alt-h me-1"></i> Pergeseran Titik: ${st.offset_m} meter</strong><br>
                    <span style="font-weight: 700; color: #0f172a;">${st.penyelenggara}</span> (${st.freq_ukur} MHz)<br>
                    <span style="color: #16a34a;">&bull; SIMS Izin:</span> ${st.sims_lat.toFixed(6)}, ${st.sims_lng.toFixed(6)}<br>
                    <span style="color: #0284c7;">&bull; Hasil Ukur:</span> ${st.act_lat.toFixed(6)}, ${st.act_lng.toFixed(6)}
                </div>
            `, { sticky: true });

            line.on('click', () => focusStationOnMap(st.id, false));
            layerGroupLines.addLayer(line);
        }

        // 4. Lingkar Radius 10 km & 12 km dari titik lokasi pemancar sesuai database SIMS
        if (st.sims_lat && st.sims_lng) {
            const circle10 = L.circle([st.sims_lat, st.sims_lng], {
                radius: 10000,
                color: '#0284c7',
                fillColor: '#38bdf8',
                fillOpacity: 0.04,
                weight: 1.5,
                dashArray: '6, 6'
            }).bindTooltip(`<strong>Radius 10 km (Operasional)</strong><br>${st.penyelenggara} (${st.freq_ukur} MHz)<br><span style="color:#16a34a;">Titik Pusat SIMS:</span> ${st.sims_lat.toFixed(6)}, ${st.sims_lng.toFixed(6)}`, { sticky: true });

            const circle12 = L.circle([st.sims_lat, st.sims_lng], {
                radius: 12000,
                color: '#dc2626',
                fillColor: '#f87171',
                fillOpacity: 0.02,
                weight: 1.5,
                dashArray: '4, 4'
            }).bindTooltip(`<strong>Radius 12 km (Batas Layanan FM)</strong><br>${st.penyelenggara} (${st.freq_ukur} MHz)<br><span style="color:#16a34a;">Titik Pusat SIMS:</span> ${st.sims_lat.toFixed(6)}, ${st.sims_lng.toFixed(6)}`, { sticky: true });

            circle10.on('click', () => focusStationOnMap(st.id, false));
            circle12.on('click', () => focusStationOnMap(st.id, false));

            layerGroupRadius.addLayer(circle10);
            layerGroupRadius.addLayer(circle12);
        }
    });

    // If an active station is selected, render its highlighted radius circles and floating card
    if (activeStationId) {
        const activeSt = filtered.find(s => s.id === activeStationId);
        if (activeSt) {
            drawRadiusForStation(activeStationId);
            showFloatingStationCard(activeSt);
        } else {
            activeStationId = null;
            hideFloatingStationCard();
        }
    }

    // Synchronize layer groups visibility with current checkbox states
    toggleMapLayers();

    // Auto-fit map bounds if markers exist and no station is active
    if (bounds.length > 0 && !activeStationId) {
        rfmMap.fitBounds(bounds, { padding: [40, 40], maxZoom: 14 });
    }
}

function populateStationDropdown(filteredStations) {
    const stSelect = document.getElementById('filterMapStation');
    if (stSelect) {
        let optHtml = `<option value="">-- Semua Stasiun Pemancar (${filteredStations.length}) --</option>`;
        filteredStations.forEach(st => {
            const isSelected = (activeStationId === st.id);
            optHtml += `<option value="${st.id}" ${isSelected ? 'selected' : ''}>[${st.freq_ukur} MHz] ${st.penyelenggara} (${st.kab_kota})</option>`;
        });
        stSelect.innerHTML = optHtml;
    }

    const badge = document.getElementById('stationCountBadge');
    if (badge) {
        badge.textContent = `${filteredStations.length} Stasiun`;
    }

    // Populate Datalist for Search Autocomplete
    const searchDatalist = document.getElementById('stationSearchList');
    if (searchDatalist) {
        let dlHtml = '';
        filteredStations.forEach(st => {
            dlHtml += `<option value="${st.penyelenggara}">[${st.freq_ukur} MHz] ${st.kab_kota}</option>`;
            dlHtml += `<option value="${st.freq_ukur} MHz">${st.penyelenggara}</option>`;
        });
        searchDatalist.innerHTML = dlHtml;
    }
}

function onStationSelectChange(selectedId) {
    if (!selectedId) {
        activeStationId = null;
        hideFloatingStationCard();
        if (activeHighlightCircles && activeHighlightCircles.length > 0) {
            activeHighlightCircles.forEach(c => {
                if (layerGroupRadius.hasLayer(c)) layerGroupRadius.removeLayer(c);
            });
            activeHighlightCircles = [];
        }
        applyMapFilter();
        fitMapBounds();
    } else {
        focusStationOnMap(parseInt(selectedId, 10), true);
    }
}

function onSearchInput(val) {
    applyMapFilter();

    const trimmed = (val || '').trim().toLowerCase();
    if (trimmed.length >= 3) {
        const match = rfmStationsData.find(st => 
            st.penyelenggara.toLowerCase() === trimmed || 
            st.penyelenggara.toLowerCase().startsWith(trimmed) ||
            st.freq_ukur === trimmed ||
            `${st.freq_ukur} mhz` === trimmed
        );
        if (match) {
            const stSelect = document.getElementById('filterMapStation');
            if (stSelect) stSelect.value = String(match.id);
            focusStationOnMap(match.id, true);
        }
    }
}

function clearSearchInput() {
    const el = document.getElementById('filterMapSearch');
    if (el) el.value = '';
    applyMapFilter();
}

function drawRadiusForStation(stId) {
    // Clear previous highlight circles
    if (activeHighlightCircles && activeHighlightCircles.length > 0) {
        activeHighlightCircles.forEach(c => {
            if (layerGroupRadius.hasLayer(c)) layerGroupRadius.removeLayer(c);
        });
        activeHighlightCircles = [];
    }

    const st = rfmStationsData.find(s => s.id === stId);
    if (!st || !st.sims_lat || !st.sims_lng) return;

    // 10 km Highlight Circle centered at SIMS transmitter
    const circle10 = L.circle([st.sims_lat, st.sims_lng], {
        radius: 10000,
        color: '#0284c7',
        fillColor: '#38bdf8',
        fillOpacity: 0.16,
        weight: 3,
        dashArray: '6, 6'
    }).bindTooltip(`<strong>Radius Operasional 10 km (SIMS)</strong><br>${st.penyelenggara} (${st.freq_ukur} MHz)<br><span style="color:#16a34a;">Pusat SIMS:</span> ${st.sims_lat.toFixed(6)}, ${st.sims_lng.toFixed(6)}`, { sticky: true });

    // 12 km Highlight Circle centered at SIMS transmitter
    const circle12 = L.circle([st.sims_lat, st.sims_lng], {
        radius: 12000,
        color: '#dc2626',
        fillColor: '#f87171',
        fillOpacity: 0.10,
        weight: 3,
        dashArray: '4, 4'
    }).bindTooltip(`<strong>Batas Wilayah Layanan 12 km (SIMS)</strong><br>${st.penyelenggara} (${st.freq_ukur} MHz)<br><span style="color:#16a34a;">Pusat SIMS:</span> ${st.sims_lat.toFixed(6)}, ${st.sims_lng.toFixed(6)}`, { sticky: true });

    layerGroupRadius.addLayer(circle10);
    layerGroupRadius.addLayer(circle12);
    activeHighlightCircles = [circle10, circle12];
}

function showFloatingStationCard(st) {
    const card = document.getElementById('floatingStationCard');
    if (!card) return;

    const isCompliant = st.status.toLowerCase().includes('sesuai') || st.status.toLowerCase().includes('memenuhi');
    let offsetBadge = '';
    if (st.offset_m > 0) {
        const offsetColor = st.offset_m > 200 ? 'text-danger bg-danger' : (st.offset_m > 50 ? 'text-warning bg-warning' : 'text-success bg-success');
        offsetBadge = `<span class="badge ${offsetColor} bg-opacity-10 border fs-10 px-1.5 py-0.5 ms-1" style="border-color:#ea580c !important; color:#ea580c !important; background:rgba(234,88,12,0.1) !important;"><i class="fa fa-arrows-alt-h me-1"></i>Pergeseran: ${st.offset_m}m</span>`;
    }

    card.innerHTML = `
        <div class="d-flex justify-content-between align-items-start gap-2 mb-1.5 pb-1 border-bottom">
            <div>
                <span class="badge bg-primary text-white px-2 py-0.5 fs-11 font-monospace fw-bold shadow-xs">
                    ${st.freq_ukur} MHz
                </span>
                <span class="badge ${isCompliant ? 'bg-success' : 'bg-danger'} bg-opacity-10 ${isCompliant ? 'text-success' : 'text-danger'} border px-1.5 py-0.5 fs-10 rounded-pill ms-1">
                    ${st.status}
                </span>
                ${offsetBadge}
            </div>
            <button type="button" class="btn-close fs-10" onclick="hideFloatingStationCard()" title="Tutup Widget"></button>
        </div>
        <div class="fw-bold text-dark fs-12 mb-1 text-truncate" title="${st.penyelenggara}">${st.penyelenggara}</div>
        <div class="fs-11 text-muted mb-2 d-flex align-items-center gap-1">
            <i class="fa fa-location-dot text-danger fs-10"></i>
            <span class="fw-semibold text-secondary">${st.kab_kota}</span> &bull; 
            <span class="text-primary">${st.wilayah_layanan}</span>
        </div>
        <div class="p-2 bg-light rounded-2 mb-2">
            <div class="d-flex justify-content-between fs-11 mb-1">
                <span class="text-muted">No. ISR / SIMS:</span>
                <span class="font-monospace fw-semibold text-dark">${st.isr_no} (#${st.id_sims})</span>
            </div>
            <div class="d-flex justify-content-between fs-11 mb-1">
                <span class="text-muted">Deviasi Freq:</span>
                <span class="fw-bold ${parseFloat(st.deviasi) <= 75 ? 'text-success' : 'text-danger'}">${st.deviasi} kHz</span>
            </div>
            <div class="d-flex justify-content-between fs-11 mb-1">
                <span class="text-muted">Kuat Medan & BW:</span>
                <span class="text-dark fw-semibold">${st.field_strength} dB&mu;V/m &bull; ${st.bandwidth} kHz</span>
            </div>
            <div class="d-flex justify-content-between fs-11">
                <span class="text-muted">Koordinat SIMS:</span>
                <span class="text-success font-monospace">${st.sims_lat.toFixed(5)}, ${st.sims_lng.toFixed(5)}</span>
            </div>
            <div class="d-flex justify-content-between fs-11">
                <span class="text-muted">Koordinat Terukur:</span>
                <span class="text-primary font-monospace">${st.act_lat.toFixed(5)}, ${st.act_lng.toFixed(5)}</span>
            </div>
        </div>
        <div class="d-flex gap-1.5">
            <button type="button" class="btn btn-xs btn-primary rounded-pill w-100 py-1" onclick="focusStationOnMap(${st.id}, true)">
                <i class="fa fa-bullseye me-1"></i> Buka Popup Lengkap
            </button>
            <button type="button" class="btn btn-xs btn-outline-secondary rounded-pill px-2.5 py-1" onclick="onStationSelectChange('')" title="Tampilkan Semua Stasiun">
                <i class="fa fa-times me-0.5"></i> Reset
            </button>
        </div>
    `;
    card.classList.remove('d-none');
}

function hideFloatingStationCard() {
    const card = document.getElementById('floatingStationCard');
    if (card) card.classList.add('d-none');
}

function focusStationOnMap(stId, openPopup = true) {
    activeStationId = stId;
    const st = rfmStationsData.find(s => s.id === stId);
    if (!st) return;

    // Sync Station Dropdown
    const stSelect = document.getElementById('filterMapStation');
    if (stSelect && String(stSelect.value) !== String(stId)) {
        stSelect.value = String(stId);
    }

    // Draw active radius highlight centered at SIMS database coordinates
    drawRadiusForStation(stId);

    // Synchronize layers
    toggleMapLayers();

    // Pan & Zoom to SIMS transmitter location
    const panLat = st.sims_lat || st.act_lat;
    const panLng = st.sims_lng || st.act_lng;
    if (rfmMap && panLat && panLng) {
        const targetZoom = (st.offset_m > 0 && st.offset_m <= 100) ? 17 : 14;
        rfmMap.setView([panLat, panLng], targetZoom, { animate: true });
        if (openPopup && stationMarkers[stId]) {
            stationMarkers[stId].openPopup();
        }
    }

    // Show floating quick-card on the map
    showFloatingStationCard(st);
}

function panToCity(lat, lng, zoom) {
    if (!rfmMap) initRfmGisMap();
    activeStationId = null;
    hideFloatingStationCard();
    if (activeHighlightCircles && activeHighlightCircles.length > 0) {
        activeHighlightCircles.forEach(c => {
            if (layerGroupRadius.hasLayer(c)) layerGroupRadius.removeLayer(c);
        });
        activeHighlightCircles = [];
    }
    rfmMap.setView([lat, lng], zoom, { animate: true });
}

function fitMapBounds() {
    if (!rfmMap) initRfmGisMap();
    activeStationId = null;
    hideFloatingStationCard();
    if (activeHighlightCircles && activeHighlightCircles.length > 0) {
        activeHighlightCircles.forEach(c => {
            if (layerGroupRadius.hasLayer(c)) layerGroupRadius.removeLayer(c);
        });
        activeHighlightCircles = [];
    }

    const stSelect = document.getElementById('filterMapStation');
    if (stSelect) stSelect.value = '';

    const points = rfmStationsData.map(st => [st.sims_lat || st.act_lat, st.sims_lng || st.act_lng]).filter(p => p[0] && p[1]);
    if (points.length > 0) {
        rfmMap.fitBounds(points, { padding: [40, 40] });
    }
}

function resetMapFilter() {
    const elTahun = document.getElementById('filterMapTahun');
    if (elTahun) elTahun.value = '';
    const elKab = document.getElementById('filterMapKabKota');
    if (elKab) elKab.value = '';
    const elWilayah = document.getElementById('filterMapWilayah');
    if (elWilayah) elWilayah.value = '';
    const elFreq = document.getElementById('filterMapFreq');
    if (elFreq) elFreq.value = '';
    const elSearch = document.getElementById('filterMapSearch');
    if (elSearch) elSearch.value = '';
    const elStation = document.getElementById('filterMapStation');
    if (elStation) elStation.value = '';

    // Reset layer checkboxes to checked
    ['toggleLayerTerukur', 'toggleLayerSims', 'toggleLayerRadius', 'toggleLayerLines'].forEach(id => {
        const chk = document.getElementById(id);
        if (chk) chk.checked = true;
    });

    activeStationId = null;
    hideFloatingStationCard();
    if (activeHighlightCircles && activeHighlightCircles.length > 0) {
        activeHighlightCircles.forEach(c => {
            if (layerGroupRadius.hasLayer(c)) layerGroupRadius.removeLayer(c);
        });
        activeHighlightCircles = [];
    }
    applyMapFilter();
    fitMapBounds();
}

// Bootstrap tab switch listener
document.addEventListener('DOMContentLoaded', function() {
    // Destroy any stray bootstrap-select instances on Radio FM filter & form controls
    if (window.jQuery && jQuery.fn.selectpicker) {
        jQuery('.rfm-filter-bar-wrapper select, #filterMapTahun, #filterMapKabKota, #filterMapWilayah, #filterMapFreq, #filterMapStation, #tabContentForm select, #tabContentList select, #tabContentDraft select').selectpicker('destroy');
    }

    // Initialize SIMS station dropdown for initial card #0 based on active Kab/Kota
    const initKabEl = document.getElementById('kabKota');
    const cardKabEl = document.getElementById('kabKota_0');
    const initialKab = (initKabEl && initKabEl.value) ? initKabEl.value : ((cardKabEl && cardKabEl.value) ? cardKabEl.value : '');
    if (initialKab && cardKabEl && !cardKabEl.value) {
        cardKabEl.value = initialKab;
    }
    populateSimsDropdownForCard(0, initialKab);

    const tabBtnForm = document.getElementById('tabBtnForm');
    if (tabBtnForm && window.jQuery && jQuery.fn.selectpicker) {
        tabBtnForm.addEventListener('shown.bs.tab', function () {
            jQuery('#tabContentForm select').selectpicker('destroy');
        });
    }

    const tabBtnMap = document.getElementById('tabBtnMap') || document.getElementById('tab-cw-overview-btn');
    if (tabBtnMap) {
        tabBtnMap.addEventListener('shown.bs.tab', function () {
            if (window.jQuery && jQuery.fn.selectpicker) {
                jQuery('.rfm-filter-bar-wrapper select').selectpicker('destroy');
            }
            setTimeout(function() {
                if (!rfmMap) {
                    initRfmGisMap();
                } else {
                    rfmMap.invalidateSize();
                }
            }, 150);
        });
    }

    // Auto-init if map is active on load
    const mapPane = document.getElementById('tabContentMap') || document.getElementById('cwTabOverview');
    if (mapPane && mapPane.classList.contains('active')) {
        setTimeout(initRfmGisMap, 200);
    }
});
