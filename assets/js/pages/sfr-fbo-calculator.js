/**
 * assets/js/pages/sfr-fbo-calculator.js
 * Kalkulator FBO 15 Pita Otomatis dari Raw 1 (Pita 1-9: 87-880 MHz) & Raw 2 (Pita 10-15: 925-2400 MHz)
 * Metode: ITU-R SM.2256 & SM.1753 (Calculated Threshold = rata-rata 20% level terendah + offset 3/4/5 dB)
 *
 * Menggunakan streaming chunk reader (4 MB/chunk) + histogram presisi 0.1 dB (O(1) memori)
 * sehingga file CSV besar (puluhan–ratusan MB) tetap cepat & tidak membuat browser hang.
 * Mendukung 4 tata letak CSV otomatis:
 *   1. Wide Matrix      : Header kolom = frekuensi (Hz/kHz/MHz), baris = sweep waktu
 *   2. Transposed Matrix: Kolom pertama = frekuensi, kolom lainnya = sweep level waktu
 *   3. Long Table       : Kolom Frequency + kolom Level per baris (mis. Argus/SMSN)
 *   4. Summary / Pair   : Rekap 15 pita langsung atau 2 kolom tanpa header (Freq, Level)
 */

const SFR_15_BANDS = [
    { no: 1,  lower: 87,   upper: 108,  bw: 21.0,  short: 'Pita 1 (87-108)' },
    { no: 2,  lower: 108,  upper: 137,  bw: 29.0,  short: 'Pita 2 (108-137)' },
    { no: 3,  lower: 137,  upper: 174,  bw: 37.0,  short: 'Pita 3 (137-174)' },
    { no: 4,  lower: 174,  upper: 230,  bw: 56.0,  short: 'Pita 4 (174-230)' },
    { no: 5,  lower: 300,  upper: 430,  bw: 130.0, short: 'Pita 5 (300-430)' },
    { no: 6,  lower: 430,  upper: 460,  bw: 30.0,  short: 'Pita 6 (430-460)' },
    { no: 7,  lower: 460,  upper: 470,  bw: 10.0,  short: 'Pita 7 (460-470)' },
    { no: 8,  lower: 478,  upper: 806,  bw: 328.0, short: 'Pita 8 (478-806)' },
    { no: 9,  lower: 806,  upper: 880,  bw: 74.0,  short: 'Pita 9 (806-880)' },
    { no: 10, lower: 925,  upper: 960,  bw: 35.0,  short: 'Pita 10 (925-960)' },
    { no: 11, lower: 1427, upper: 1518, bw: 91.0,  short: 'Pita 11 (1427-1518)' },
    { no: 12, lower: 1805, upper: 1880, bw: 75.0,  short: 'Pita 12 (1805-1880)' },
    { no: 13, lower: 2110, upper: 2170, bw: 60.0,  short: 'Pita 13 (2110-2170)' },
    { no: 14, lower: 2170, upper: 2200, bw: 30.0,  short: 'Pita 14 (2170-2200)' },
    { no: 15, lower: 2300, upper: 2400, bw: 100.0, short: 'Pita 15 (2300-2400)' }
];

// Histogram constants: [-200.0 dB .. +200.0 dB] at 0.1 dB resolution (4001 bins)
const SFR_HIST_MIN = -2000; // -200.0 * 10
const SFR_HIST_MAX = 2000;  // +200.0 * 10
const SFR_HIST_LEN = SFR_HIST_MAX - SFR_HIST_MIN + 1;

function sfrFboCreateEmptyHistograms() {
    return Array.from({ length: 15 }, () => ({
        bins: new Uint32Array(SFR_HIST_LEN),
        total: 0
    }));
}

function sfrFboAddSampleToHist(hist, levelDb) {
    if (!Number.isFinite(levelDb) || levelDb < -200 || levelDb > 200) return;
    let bin = Math.round(levelDb * 10) - SFR_HIST_MIN;
    if (bin < 0) bin = 0;
    else if (bin >= SFR_HIST_LEN) bin = SFR_HIST_LEN - 1;
    hist.bins[bin]++;
    hist.total++;
}

/**
 * Hitung ITU-R SM.2256 & SM.1753 (Calculated Threshold 20% + offset dB) langsung dari histogram 0.1 dB
 */
function sfrFboComputeItuR20FromHist(hist, offsetDb) {
    if (!hist || hist.total === 0) return null;
    const n = hist.total;
    const k = Math.max(1, Math.floor(n * 0.20));
    const bins = hist.bins;

    let rem = k;
    let sumLow = 0;
    for (let b = 0; b < SFR_HIST_LEN && rem > 0; b++) {
        const cnt = bins[b];
        if (cnt === 0) continue;
        const take = cnt < rem ? cnt : rem;
        const val = (b + SFR_HIST_MIN) / 10.0;
        sumLow += take * val;
        rem -= take;
    }

    const noiseFloor = sumLow / k;
    const threshold = noiseFloor + offsetDb;

    // Count samples strictly greater than threshold
    let occCnt = 0;
    const startBin = Math.max(0, Math.floor(threshold * 10) - SFR_HIST_MIN);
    for (let b = startBin; b < SFR_HIST_LEN; b++) {
        const cnt = bins[b];
        if (cnt === 0) continue;
        const val = (b + SFR_HIST_MIN) / 10.0;
        if (val > threshold) occCnt += cnt;
    }

    return {
        samples: n,
        noiseFloor: noiseFloor,
        threshold: threshold,
        fboPct: (occCnt / n) * 100.0
    };
}

// State terpisah untuk Modal (report_detail / monitoring_spektrum) dan Form Bagian E (monitoring_spektrum)
let sfrFboModalHistograms = sfrFboCreateEmptyHistograms();
let sfrFboFormHistograms  = sfrFboCreateEmptyHistograms();
let sfrFboLastSourceLabel = 'Edit Manual';
let sfrFboLastThresholds  = Array(15).fill(null);
let sfrFboLastSampleCounts = Array(15).fill(0);

if (typeof document !== 'undefined') {
    document.addEventListener('DOMContentLoaded', function () {
        const modalEl = document.getElementById('modalSfrFboCalculator');
        if (modalEl) {
            modalEl.addEventListener('shown.bs.modal', function () {
                sfrFboUpdateTotals();
            });
        }
        if (document.getElementById('tableSfrFboEditor')) {
            sfrFboUpdateTotals();
        }
    });
}

function sfrFboOpenModalForReport(reportId) {
    const sel = document.getElementById('fboTargetReportId');
    if (sel && reportId) {
        sel.value = String(reportId);
    }
    const modalEl = document.getElementById('modalSfrFboCalculator');
    if (modalEl && typeof bootstrap !== 'undefined') {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
}

function sfrFboParseNum(raw, decimalIsComma) {
    if (raw === null || raw === undefined) return NaN;
    let s = String(raw).trim();
    if (!s) return NaN;
    if (s.charCodeAt(0) === 34 || s.charCodeAt(0) === 39) {
        s = s.replace(/^["']|["']$/g, '').trim();
    }
    if (s.includes('%')) s = s.replace(/%/g, '').trim();
    if (!s) return NaN;
    if (decimalIsComma) {
        if (s.includes('.') && s.includes(',')) {
            s = s.replace(/\./g, '').replace(',', '.');
        } else if (s.includes(',')) {
            s = s.replace(',', '.');
        }
    } else if (s.includes(',') && !s.includes('.')) {
        s = s.replace(',', '.');
    }
    const v = parseFloat(s);
    return Number.isFinite(v) ? v : NaN;
}

function sfrFboNormalizeFreqMHz(val) {
    if (!Number.isFinite(val) || val <= 0) return NaN;
    if (val >= 1e7) return val / 1e6;   // Hz -> MHz (87000000 -> 87)
    if (val >= 50000) return val / 1e3; // kHz -> MHz (87000 -> 87)
    return val;                         // MHz (87..2400)
}

function sfrFboFindBandIndex(freqMHz, allowedMinIdx, allowedMaxIdx) {
    if (!Number.isFinite(freqMHz)) return -1;
    const minI = (allowedMinIdx !== undefined && allowedMinIdx !== null) ? allowedMinIdx : 0;
    const maxI = (allowedMaxIdx !== undefined && allowedMaxIdx !== null) ? allowedMaxIdx : 14;
    for (let i = minI; i <= maxI; i++) {
        const b = SFR_15_BANDS[i];
        if (freqMHz >= b.lower && freqMHz <= b.upper) {
            return i;
        }
    }
    return -1;
}

function sfrFboDetectDelimiter(sampleLines) {
    let semi = 0, comma = 0, tab = 0;
    const lim = Math.min(sampleLines.length, 30);
    for (let i = 0; i < lim; i++) {
        const line = sampleLines[i];
        semi  += (line.match(/;/g) || []).length;
        comma += (line.match(/,/g) || []).length;
        tab   += (line.match(/\t/g) || []).length;
    }
    if (tab >= semi && tab >= comma && tab > 0) return '\t';
    if (semi >= comma && semi > 0) return ';';
    return ',';
}

/**
 * Deteksi tata letak CSV dari sampel baris awal (mendukung Wide Matrix, Transposed Matrix, Long Table, Summary, Fallback)
 */
function sfrFboDetectLayout(sampleLines, allowedMinIdx, allowedMaxIdx) {
    const delim = sfrFboDetectDelimiter(sampleLines);
    const decComma = (delim === ';' || delim === '\t');

    let wideHeaderIdx = -1;
    let wideColToBand = [];
    let longHeaderIdx = -1;
    let longFreqCol = -1;
    let longLvlCol = -1;
    let summaryHeaderIdx = -1;
    let summaryOccCol = -1;
    let summaryNoCol = -1;
    let transposedStartIdx = -1;
    let transposedFreqCol = 0;
    let transposedLvlStartCol = 1;

    const scanLim = Math.min(sampleLines.length, 40);
    for (let li = 0; li < scanLim; li++) {
        const cols = sampleLines[li].split(delim).map(c => c.trim().replace(/^["']|["']$/g, ''));
        if (cols.length < 2) continue;
        const lowerCols = cols.map(c => c.toLowerCase());

        // 1) Summary CSV (SMSN / Analisa Okupansi) - hanya jika file pendek
        const occIdx = lowerCols.findIndex(c =>
            c.includes('average band occ') || c.includes('band occ') || c === 'fbo' || c.includes('fbo (%)') || c.includes('occupancy')
        );
        if (occIdx !== -1 && sampleLines.length <= 50) {
            summaryHeaderIdx = li;
            summaryOccCol = occIdx;
            summaryNoCol = lowerCols.findIndex(c => c === 'no' || c === 'no.');
            return { format: 'summary', delim, decComma, headerIdx: summaryHeaderIdx, summaryOccCol, summaryNoCol };
        }

        // 2) Wide Matrix header (>= 5 kolom bernilai frekuensi dalam rentang 87-2400 MHz)
        const freqCols = [];
        for (let ci = 0; ci < cols.length; ci++) {
            const cleaned = cols[ci].replace(/mhz|khz|hz|f=|freq/gi, '').trim();
            const num = sfrFboParseNum(cleaned, decComma);
            if (Number.isFinite(num)) {
                const fMHz = sfrFboNormalizeFreqMHz(num);
                const bIdx = sfrFboFindBandIndex(fMHz, allowedMinIdx, allowedMaxIdx);
                if (bIdx !== -1) {
                    freqCols.push({ ci, bIdx });
                }
            }
        }
        if (freqCols.length >= 5) {
            wideHeaderIdx = li;
            wideColToBand = freqCols;
            return { format: 'wide_matrix', delim, decComma, headerIdx: wideHeaderIdx, wideColToBand };
        }

        // 3) Long Table atau Transposed Matrix dengan header Frequency
        const fCol = lowerCols.findIndex(c => c.includes('freq') || c.includes('frekuensi') || c === 'f (mhz)' || c === 'f');
        const lCol = lowerCols.findIndex(c =>
            c.includes('level') || c.includes('dbuv') || c.includes('dbm') || c.includes('field') || c.includes('strength') || c.includes('power') || c.includes('val')
        );
        if (fCol !== -1 && cols.length >= 5 && lCol === -1) {
            // Header seperti: Frequency; 08:00:01; 08:00:02; 08:00:03 ...
            return {
                format: 'transposed_matrix',
                delim,
                decComma,
                headerIdx: li,
                freqCol: fCol,
                lvlStartCol: fCol + 1
            };
        }
        if (fCol !== -1 && lCol !== -1 && fCol !== lCol) {
            longHeaderIdx = li;
            longFreqCol = fCol;
            longLvlCol = lCol;
            return { format: 'long_table', delim, decComma, headerIdx: longHeaderIdx, longFreqCol, longLvlCol };
        }
    }

    // 4) Cek Transposed Matrix tanpa header eksplisit (baris punya col[0] = frekuensi, col[1..N] >= 3 angka level)
    let transHits = 0;
    for (let li = 0; li < Math.min(sampleLines.length, 25); li++) {
        const cols = sampleLines[li].split(delim);
        if (cols.length >= 4) {
            const fNum = sfrFboParseNum(cols[0], decComma);
            const bIdx = sfrFboFindBandIndex(sfrFboNormalizeFreqMHz(fNum), allowedMinIdx, allowedMaxIdx);
            if (bIdx !== -1) {
                let validLvls = 0;
                for (let ci = 1; ci < Math.min(cols.length, 8); ci++) {
                    const lv = sfrFboParseNum(cols[ci], decComma);
                    if (Number.isFinite(lv) && lv > -200 && lv < 200) validLvls++;
                }
                if (validLvls >= 3) {
                    if (transposedStartIdx === -1) transposedStartIdx = li;
                    transHits++;
                }
            }
        }
    }
    if (transHits >= 3) {
        return {
            format: 'transposed_matrix',
            delim,
            decComma,
            headerIdx: transposedStartIdx - 1,
            freqCol: transposedFreqCol,
            lvlStartCol: transposedLvlStartCol
        };
    }

    // 5) Fallback: 2-kolom (Freq, Level) tanpa header
    return { format: 'fallback_pair', delim, decComma, headerIdx: -1 };
}

/**
 * Proses satu baris CSV ke dalam histogram 15 pita sesuai layout yang terdeteksi
 */
function sfrFboProcessLineIntoHist(line, layout, histograms, allowedMinIdx, allowedMaxIdx, summaryDirectPcts) {
    const trimmed = line.trim();
    if (!trimmed) return 0;
    const cols = trimmed.split(layout.delim);
    let added = 0;

    if (layout.format === 'summary') {
        const pct = sfrFboParseNum(cols[layout.summaryOccCol], layout.decComma);
        if (!Number.isFinite(pct) || pct < 0 || pct > 100) return 0;
        let bIdx = -1;
        if (layout.summaryNoCol !== -1) {
            const noVal = parseInt(String(cols[layout.summaryNoCol] || '').replace(/[^0-9]/g, ''), 10);
            if (noVal >= 1 && noVal <= 15) bIdx = noVal - 1;
        }
        if (bIdx === -1) {
            const used = Object.keys(summaryDirectPcts).length;
            if (used < 15) bIdx = used;
        }
        if (bIdx >= allowedMinIdx && bIdx <= allowedMaxIdx) {
            summaryDirectPcts[bIdx] = pct;
            return 1;
        }
        return 0;
    }

    if (layout.format === 'wide_matrix') {
        const map = layout.wideColToBand;
        for (let k = 0; k < map.length; k++) {
            const ci = map[k].ci;
            if (ci >= cols.length) continue;
            const lv = sfrFboParseNum(cols[ci], layout.decComma);
            if (Number.isFinite(lv) && lv > -200 && lv < 200) {
                sfrFboAddSampleToHist(histograms[map[k].bIdx], lv);
                added++;
            }
        }
        return added;
    }

    if (layout.format === 'transposed_matrix') {
        if (cols.length <= layout.lvlStartCol) return 0;
        const fNum = sfrFboParseNum(cols[layout.freqCol], layout.decComma);
        const bIdx = sfrFboFindBandIndex(sfrFboNormalizeFreqMHz(fNum), allowedMinIdx, allowedMaxIdx);
        if (bIdx === -1) return 0;
        for (let ci = layout.lvlStartCol; ci < cols.length; ci++) {
            const lv = sfrFboParseNum(cols[ci], layout.decComma);
            if (Number.isFinite(lv) && lv > -200 && lv < 200) {
                sfrFboAddSampleToHist(histograms[bIdx], lv);
                added++;
            }
        }
        return added;
    }

    if (layout.format === 'long_table') {
        if (cols.length <= Math.max(layout.longFreqCol, layout.longLvlCol)) return 0;
        const fNum = sfrFboParseNum(cols[layout.longFreqCol], layout.decComma);
        const lv = sfrFboParseNum(cols[layout.longLvlCol], layout.decComma);
        const bIdx = sfrFboFindBandIndex(sfrFboNormalizeFreqMHz(fNum), allowedMinIdx, allowedMaxIdx);
        if (bIdx !== -1 && Number.isFinite(lv) && lv > -200 && lv < 200) {
            sfrFboAddSampleToHist(histograms[bIdx], lv);
            added++;
        }
        return added;
    }

    // Fallback pair (col 0 = freq, col 1 = level)
    if (cols.length >= 2) {
        const fNum = sfrFboParseNum(cols[0], layout.decComma);
        const lv = sfrFboParseNum(cols[1], layout.decComma);
        const bIdx = sfrFboFindBandIndex(sfrFboNormalizeFreqMHz(fNum), allowedMinIdx, allowedMaxIdx);
        if (bIdx !== -1 && Number.isFinite(lv) && lv > -200 && lv < 200) {
            sfrFboAddSampleToHist(histograms[bIdx], lv);
            added++;
        }
    }
    return added;
}

/**
 * Streaming parser untuk File Browser (membaca 4 MB/chunk agar file Raw 1/Raw 2 besar tetap ringan)
 */
async function sfrFboStreamParseFile(file, allowedMinIdx, allowedMaxIdx, histograms, onProgress) {
    const CHUNK_SIZE = 4 * 1024 * 1024; // 4 MB
    const totalSize = file.size || 1;
    let offset = 0;
    let leftover = '';
    let lineNo = 0;
    let layout = null;
    const headBuffer = [];
    let totalAdded = 0;
    const summaryDirectPcts = {};
    const decoder = new TextDecoder('utf-8');

    while (offset < totalSize) {
        const slice = file.slice(offset, Math.min(offset + CHUNK_SIZE, totalSize));
        const buf = await slice.arrayBuffer();
        const isLast = (offset + CHUNK_SIZE >= totalSize);
        let text = decoder.decode(buf, { stream: !isLast });
        if (offset === 0) text = text.replace(/^\uFEFF/, '');

        const combined = leftover + text;
        const parts = combined.split(/\r?\n/);
        leftover = isLast ? '' : (parts.pop() || '');

        for (let i = 0; i < parts.length; i++) {
            const line = parts[i];
            if (!layout) {
                if (line.trim() !== '') headBuffer.push(line);
                if (headBuffer.length >= 40 || (isLast && i === parts.length - 1)) {
                    layout = sfrFboDetectLayout(headBuffer, allowedMinIdx, allowedMaxIdx);
                    for (let hi = layout.headerIdx + 1; hi < headBuffer.length; hi++) {
                        totalAdded += sfrFboProcessLineIntoHist(
                            headBuffer[hi], layout, histograms, allowedMinIdx, allowedMaxIdx, summaryDirectPcts
                        );
                    }
                    lineNo = headBuffer.length;
                }
            } else {
                totalAdded += sfrFboProcessLineIntoHist(
                    line, layout, histograms, allowedMinIdx, allowedMaxIdx, summaryDirectPcts
                );
                lineNo++;
            }
        }

        offset += CHUNK_SIZE;
        if (typeof onProgress === 'function') {
            onProgress(Math.min(100, Math.round((offset / totalSize) * 100)));
        }
        // Yield ke UI thread agar progress bar tetap responsif
        await new Promise(r => setTimeout(r, 0));
    }

    if (leftover.trim() !== '' && layout) {
        totalAdded += sfrFboProcessLineIntoHist(
            leftover, layout, histograms, allowedMinIdx, allowedMaxIdx, summaryDirectPcts
        );
    }

    return {
        format: layout ? layout.format : 'empty',
        samplesAdded: totalAdded,
        directPcts: summaryDirectPcts
    };
}

/**
 * Helper sinkron untuk teks CSV langsung (dipakai juga oleh unit test & fallback)
 */
function sfrFboParseCsvTextToHist(text, allowedMinIdx, allowedMaxIdx, histograms) {
    const clean = String(text || '').replace(/^\uFEFF/, '');
    const lines = clean.split(/\r?\n/).filter(l => l.trim() !== '');
    if (lines.length < 2) return { format: 'empty', samplesAdded: 0, directPcts: {} };
    const layout = sfrFboDetectLayout(lines.slice(0, 40), allowedMinIdx, allowedMaxIdx);
    const directPcts = {};
    let totalAdded = 0;
    for (let i = layout.headerIdx + 1; i < lines.length; i++) {
        totalAdded += sfrFboProcessLineIntoHist(lines[i], layout, histograms, allowedMinIdx, allowedMaxIdx, directPcts);
    }
    return { format: layout.format, samplesAdded: totalAdded, directPcts };
}

/* =========================================================================
 * A. INTEGRASI BAGIAN E PADA FORMULIR DRAFT MONITORING SFR (sfr_form_tab.php)
 *    Cukup pilih Raw 1 (Pita 1-9) & Raw 2 (Pita 10-15) -> FBO terhitung otomatis
 *    Mendukung mode Per-Site (Berau, Kutai Timur, Balikpapan) untuk Transportable
 * ========================================================================= */
const SFR_TRANS_SITE_KEYS = ['berau', 'kutim', 'balikpapan'];
const SFR_TRANS_SITE_LABELS = {
    berau: 'Kabupaten Berau',
    kutim: 'Kabupaten Kutai Timur',
    balikpapan: 'Kota Balikpapan'
};
let sfrFboActiveSiteKey = 'berau';
let sfrFboFormSiteStates = null;

function sfrFboIsTransportableMode() {
    const subEl = document.getElementById('inputSfrSubType');
    return !!(subEl && subEl.value === 'rutin_transportable');
}

function sfrFboEnsureFormSiteStates() {
    if (sfrFboFormSiteStates) return sfrFboFormSiteStates;
    sfrFboFormSiteStates = {};
    const defaultOcc = [];
    document.querySelectorAll('#sfrFormFboTable .sfr-fbo-input').forEach((inp, idx) => {
        const v = parseFloat(inp.dataset.default ?? inp.value ?? '0');
        defaultOcc[idx] = Number.isFinite(v) ? v : 0;
    });
    SFR_TRANS_SITE_KEYS.forEach(sk => {
        const occArr = Array.from({ length: 15 }, (_, i) => {
            const hInp = document.getElementById('fboOccSite_' + sk + '_' + i);
            const v = hInp ? parseFloat(hInp.value) : (defaultOcc[i] ?? 0);
            return Number.isFinite(v) ? v : 0;
        });
        sfrFboFormSiteStates[sk] = {
            histograms: sfrFboCreateEmptyHistograms(),
            occ: occArr,
            thr: Array(15).fill(null),
            smp: Array(15).fill(0),
            offsetDb: '4',
            source: 'Standar Awal',
            computed: false,
            statusHtml: '<i class="fa-solid fa-circle-info me-1 text-primary"></i> Pilih file <strong>Raw 1</strong> &amp; <strong>Raw 2</strong> (CSV) untuk Site <strong>' + SFR_TRANS_SITE_LABELS[sk] + '</strong>.'
        };
    });
    return sfrFboFormSiteStates;
}

function sfrFboCalcSiteAvgPct(occArr) {
    let totBw = 0;
    let totOcc = 0;
    for (let i = 0; i < 15; i++) {
        const bw = SFR_15_BANDS[i].bw;
        const pct = Number(occArr[i] || 0);
        totBw += bw;
        totOcc += (pct / 100.0) * bw;
    }
    return totBw > 0 ? (totOcc / totBw) * 100.0 : 0;
}

function sfrFboSyncCurrentTableToSiteState() {
    if (!sfrFboIsTransportableMode()) return;
    const states = sfrFboEnsureFormSiteStates();
    const st = states[sfrFboActiveSiteKey];
    if (!st) return;

    const rows = document.querySelectorAll('#sfrFormFboTable tbody tr[data-band-idx]');
    rows.forEach(tr => {
        const idx = parseInt(tr.getAttribute('data-band-idx'), 10);
        const inp = tr.querySelector('.sfr-fbo-input');
        let pct = parseFloat(inp ? inp.value : '0');
        if (!Number.isFinite(pct) || pct < 0) pct = 0;
        if (pct > 100) pct = 100;
        st.occ[idx] = Number(pct.toFixed(2));
        const hInp = document.getElementById('fboOccSite_' + sfrFboActiveSiteKey + '_' + idx);
        if (hInp) hInp.value = st.occ[idx].toFixed(2);
    });

    const offEl = document.getElementById('sfrFormOffsetDb');
    if (offEl) {
        st.offsetDb = String(offEl.value || '4');
        const hOff = document.getElementById('fboOffsetSite_' + sfrFboActiveSiteKey);
        if (hOff) hOff.value = st.offsetDb;
    }
    const srcEl = document.getElementById('sfrFormFboSource');
    if (srcEl) {
        st.source = srcEl.value || 'Standar Awal';
        const hSrc = document.getElementById('fboSourceSite_' + sfrFboActiveSiteKey);
        if (hSrc) hSrc.value = st.source;
    }
    const statusEl = document.getElementById('sfrFormRawStatus');
    if (statusEl) {
        st.statusHtml = statusEl.innerHTML;
    }

    sfrFboRefreshSiteBadges();
}

function sfrFboRefreshSiteBadges() {
    const states = sfrFboEnsureFormSiteStates();
    SFR_TRANS_SITE_KEYS.forEach(sk => {
        const btn = document.getElementById('btnFboSite_' + sk);
        const badge = document.getElementById('badgeFboSite_' + sk);
        const selStat = document.getElementById('transStatus_' + sk);
        const isKendala = !!(selStat && selStat.value === 'kendala');
        const isSelected = (sk === sfrFboActiveSiteKey);
        const st = states[sk];

        if (btn) {
            btn.disabled = isKendala;
            btn.classList.remove('btn-primary', 'text-white', 'btn-outline-primary', 'btn-outline-danger', 'opacity-50');
            if (isKendala) {
                btn.classList.add('btn-outline-danger', 'opacity-50');
            } else if (isSelected) {
                btn.classList.add('btn-primary', 'text-white');
            } else {
                btn.classList.add('btn-outline-primary');
            }
        }
        if (badge) {
            badge.classList.remove('bg-white', 'text-primary', 'bg-danger-subtle', 'text-danger', 'bg-success', 'text-white', 'bg-light', 'text-muted');
            if (isKendala) {
                badge.textContent = 'Kendala';
                badge.classList.add('bg-danger-subtle', 'text-danger');
            } else if (st && st.computed) {
                badge.textContent = sfrFboCalcSiteAvgPct(st.occ).toFixed(2).replace('.', ',') + '%';
                badge.classList.add(isSelected ? 'bg-white' : 'bg-success', isSelected ? 'text-primary' : 'text-white');
            } else {
                badge.textContent = sfrFboCalcSiteAvgPct(st ? st.occ : []).toFixed(1).replace('.', ',') + '%';
                badge.classList.add(isSelected ? 'bg-white' : 'bg-light', isSelected ? 'text-primary' : 'text-muted');
            }
        }
    });
}

function sfrFboSelectTransportableSite(siteKey, skipSavePrev) {
    if (!SFR_TRANS_SITE_KEYS.includes(siteKey)) return;
    const selStat = document.getElementById('transStatus_' + siteKey);
    if (selStat && selStat.value === 'kendala') return;

    const states = sfrFboEnsureFormSiteStates();
    if (!skipSavePrev && sfrFboIsTransportableMode()) {
        sfrFboSyncCurrentTableToSiteState();
    }

    sfrFboActiveSiteKey = siteKey;
    const st = states[siteKey];

    // Reset file pickers so petugas bisa unggah Raw 1 & Raw 2 site baru dengan bersih
    const inp1 = document.getElementById('sfrRaw1File');
    const inp2 = document.getElementById('sfrRaw2File');
    if (inp1) inp1.value = '';
    if (inp2) inp2.value = '';

    const nameEl = document.getElementById('sfrFboActiveSiteName');
    if (nameEl) nameEl.textContent = SFR_TRANS_SITE_LABELS[siteKey] || siteKey;

    const offEl = document.getElementById('sfrFormOffsetDb');
    if (offEl) offEl.value = st.offsetDb || '4';

    const srcEl = document.getElementById('sfrFormFboSource');
    if (srcEl) srcEl.value = st.source || 'Standar Awal';

    const statusEl = document.getElementById('sfrFormRawStatus');
    if (statusEl) statusEl.innerHTML = st.statusHtml;

    for (let i = 0; i < 15; i++) {
        sfrFboFormSetBandRow(i, st.occ[i] ?? 0, st.thr[i], st.smp[i] || 0);
    }
    if (typeof recalcSfrFormFbo === 'function') recalcSfrFormFbo(true);
    sfrFboRefreshSiteBadges();
}

function sfrFboSyncTransportableSiteTabs() {
    if (!sfrFboIsTransportableMode()) return;
    sfrFboEnsureFormSiteStates();
    const curSel = document.getElementById('transStatus_' + sfrFboActiveSiteKey);
    if (curSel && curSel.value === 'kendala') {
        const firstActive = SFR_TRANS_SITE_KEYS.find(sk => {
            const s = document.getElementById('transStatus_' + sk);
            return !s || s.value !== 'kendala';
        });
        if (firstActive) {
            sfrFboSelectTransportableSite(firstActive, true);
            return;
        }
    }
    sfrFboSelectTransportableSite(sfrFboActiveSiteKey, true);
}

async function sfrFboFormProcessRawFiles() {
    const inp1 = document.getElementById('sfrRaw1File');
    const inp2 = document.getElementById('sfrRaw2File');
    const f1 = inp1 && inp1.files && inp1.files[0] ? inp1.files[0] : null;
    const f2 = inp2 && inp2.files && inp2.files[0] ? inp2.files[0] : null;
    const statusEl = document.getElementById('sfrFormRawStatus');
    const progWrap = document.getElementById('sfrFormRawProgWrap');
    const progBar  = document.getElementById('sfrFormRawProgBar');
    const btnCalc  = document.getElementById('btnSfrFormCalcRaw');
    const isTrans  = sfrFboIsTransportableMode();
    const siteTag  = isTrans ? ('Site ' + (SFR_TRANS_SITE_LABELS[sfrFboActiveSiteKey] || sfrFboActiveSiteKey) + ' — ') : '';

    if (!f1 && !f2) {
        if (statusEl) {
            statusEl.innerHTML = '<span class="text-warning fw-semibold"><i class="fa-solid fa-circle-info me-1"></i>' + siteTag + 'Pilih file <strong>Raw 1</strong> (87–880 MHz) dan/atau <strong>Raw 2</strong> (925–2400 MHz) untuk menghitung FBO otomatis.</span>';
        }
        return;
    }

    if (btnCalc) {
        btnCalc.disabled = true;
        btnCalc.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Menghitung FBO...';
    }
    if (progWrap) progWrap.style.display = 'block';
    if (progBar) progBar.style.width = '5%';

    let targetHists = sfrFboCreateEmptyHistograms();
    if (isTrans) {
        const states = sfrFboEnsureFormSiteStates();
        states[sfrFboActiveSiteKey].histograms = targetHists;
    } else {
        sfrFboFormHistograms = targetHists;
    }

    const names = [];
    let totSamples = 0;
    let directCount = 0;

    try {
        if (f1) {
            names.push('Raw 1: ' + f1.name);
            if (statusEl) statusEl.innerHTML = '<span class="text-primary"><i class="fa-solid fa-spinner fa-spin me-1"></i> ' + siteTag + 'Memproses <strong>Raw 1</strong> (Pita 1–9: 87–880 MHz)...</span>';
            const res1 = await sfrFboStreamParseFile(f1, 0, 14, targetHists, pct => {
                if (progBar) progBar.style.width = Math.max(5, Math.round(pct * (f2 ? 0.5 : 1.0))) + '%';
            });
            if (res1.format === 'summary') {
                Object.keys(res1.directPcts).forEach(k => {
                    sfrFboFormSetBandRow(parseInt(k, 10), res1.directPcts[k], null, 0);
                    directCount++;
                });
            } else {
                totSamples += res1.samplesAdded;
            }
        }

        if (f2) {
            names.push('Raw 2: ' + f2.name);
            if (statusEl) statusEl.innerHTML = '<span class="text-primary"><i class="fa-solid fa-spinner fa-spin me-1"></i> ' + siteTag + 'Memproses <strong>Raw 2</strong> (Pita 10–15: 925–2400 MHz)...</span>';
            const res2 = await sfrFboStreamParseFile(f2, 0, 14, targetHists, pct => {
                if (progBar) progBar.style.width = Math.max(f1 ? 50 : 5, Math.round((f1 ? 50 : 0) + pct * (f1 ? 0.5 : 1.0))) + '%';
            });
            if (res2.format === 'summary') {
                Object.keys(res2.directPcts).forEach(k => {
                    sfrFboFormSetBandRow(parseInt(k, 10), res2.directPcts[k], null, 0);
                    directCount++;
                });
            } else {
                totSamples += res2.samplesAdded;
            }
        }

        const srcInput = document.getElementById('sfrFormFboSource');
        if (srcInput) srcInput.value = names.join(' | ');

        if (totSamples > 0) {
            const populated = sfrFboFormRecalcOffset();
            if (isTrans) {
                sfrFboEnsureFormSiteStates()[sfrFboActiveSiteKey].computed = true;
            }
            if (statusEl) {
                statusEl.innerHTML = '<span class="text-success fw-semibold"><i class="fa-solid fa-circle-check me-1"></i>' + siteTag + 'FBO berhasil dihitung otomatis untuk <strong>' + populated + '/15 pita</strong> dari <strong>' + totSamples.toLocaleString('id-ID') + '</strong> sampel level (' + names.join(' &amp; ') + ').</span>';
            }
            if (isTrans) sfrFboSyncCurrentTableToSiteState();
        } else if (directCount > 0) {
            if (isTrans) {
                sfrFboEnsureFormSiteStates()[sfrFboActiveSiteKey].computed = true;
            }
            if (typeof recalcSfrFormFbo === 'function') recalcSfrFormFbo();
            if (statusEl) {
                statusEl.innerHTML = '<span class="text-success fw-semibold"><i class="fa-solid fa-circle-check me-1"></i>' + siteTag + 'Berhasil memuat <strong>' + directCount + ' pita</strong> dari file rekap CSV.</span>';
            }
            if (isTrans) sfrFboSyncCurrentTableToSiteState();
        } else {
            if (statusEl) {
                statusEl.innerHTML = '<span class="text-danger fw-semibold"><i class="fa-solid fa-triangle-exclamation me-1"></i>Kolom Frekuensi (87–2400 MHz) &amp; Level tidak ditemukan pada file CSV tersebut. Pastikan format CSV hasil export monitoring (Argus/PR200/SMSN).</span>';
            }
        }
    } catch (err) {
        if (statusEl) statusEl.innerHTML = '<span class="text-danger">Gagal memproses file raw: ' + (err.message || err) + '</span>';
    } finally {
        if (progBar) progBar.style.width = '100%';
        setTimeout(() => { if (progWrap) progWrap.style.display = 'none'; }, 700);
        if (btnCalc) {
            btnCalc.disabled = false;
            btnCalc.innerHTML = '<i class="fa-solid fa-calculator me-1"></i> Hitung FBO 15 Pita';
        }
    }
}

function sfrFboFormSetBandRow(idx, fboPct, thresholdDb, samples) {
    const tr = document.querySelector('#sfrFormFboTable tbody tr[data-band-idx="' + idx + '"]');
    if (!tr) return;
    const inp = tr.querySelector('.sfr-fbo-input');
    const disp = tr.querySelector('.sfr-fbo-pct-display');
    const thrCell = tr.querySelector('.sfr-fbo-thr-cell');
    const smpCell = tr.querySelector('.sfr-fbo-smp-cell');
    const valStr = Number(fboPct).toFixed(2);
    if (inp) inp.value = valStr;
    if (disp) disp.textContent = valStr.replace('.', ',') + '%';
    if (thrCell) thrCell.textContent = (thresholdDb !== null && thresholdDb !== undefined) ? (Number(thresholdDb).toFixed(1) + ' dB') : '-';
    if (smpCell) smpCell.textContent = samples > 0 ? samples.toLocaleString('id-ID') : '-';
}

function sfrFboFormRecalcOffset() {
    const offsetDb = parseFloat(document.getElementById('sfrFormOffsetDb')?.value || '4');
    const isTrans = sfrFboIsTransportableMode();
    const hists = isTrans ? sfrFboEnsureFormSiteStates()[sfrFboActiveSiteKey].histograms : sfrFboFormHistograms;
    let populated = 0;
    for (let i = 0; i < 15; i++) {
        const r = sfrFboComputeItuR20FromHist(hists[i], offsetDb);
        if (!r) continue;
        populated++;
        if (isTrans) {
            const st = sfrFboEnsureFormSiteStates()[sfrFboActiveSiteKey];
            st.thr[i] = r.threshold;
            st.smp[i] = r.samples;
        }
        sfrFboFormSetBandRow(i, r.fboPct, r.threshold, r.samples);
    }
    if (typeof recalcSfrFormFbo === 'function') recalcSfrFormFbo();
    return populated;
}

function sfrFboFormToggleManualEdit() {
    const table = document.getElementById('sfrFormFboTable');
    const btn = document.getElementById('btnToggleSfrFboManual');
    if (!table) return;
    const isEditing = table.classList.toggle('sfr-fbo-manual-mode');
    table.querySelectorAll('.sfr-fbo-input').forEach(inp => {
        inp.style.display = isEditing ? 'inline-block' : 'none';
    });
    table.querySelectorAll('.sfr-fbo-pct-display').forEach(sp => {
        sp.style.display = isEditing ? 'none' : 'inline';
    });
    if (btn) {
        btn.innerHTML = isEditing
            ? '<i class="fa fa-check me-1"></i> Selesai Edit'
            : '<i class="fa fa-pen me-1"></i> Edit Manual';
    }
}

/* =========================================================================
 * B. INTEGRASI MODAL KALKULATOR FBO (report_detail.php & monitoring_spektrum.php)
 *    Mendukung Raw 1 + Raw 2 (maupun multi-CSV) secara streaming
 * ========================================================================= */
async function sfrFboProcessCsvFiles() {
    const raw1Input = document.getElementById('fboRaw1Input');
    const raw2Input = document.getElementById('fboRaw2Input');
    const legacyInput = document.getElementById('fboCsvFilesInput');
    const msgEl = document.getElementById('fboCsvStatusMsg');
    const btn = document.getElementById('btnRunFboCsvCalc');

    const files = [];
    if (raw1Input && raw1Input.files && raw1Input.files[0]) files.push({ label: 'Raw 1', file: raw1Input.files[0] });
    if (raw2Input && raw2Input.files && raw2Input.files[0]) files.push({ label: 'Raw 2', file: raw2Input.files[0] });
    if (files.length === 0 && legacyInput && legacyInput.files && legacyInput.files.length > 0) {
        Array.from(legacyInput.files).forEach(f => files.push({ label: 'CSV', file: f }));
    }

    if (files.length === 0) {
        if (msgEl) msgEl.innerHTML = '<span class="text-danger"><i class="fa-solid fa-circle-exclamation me-1"></i>Pilih file <strong>Raw 1</strong> dan/atau <strong>Raw 2</strong> terlebih dahulu.</span>';
        return;
    }

    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Memproses Raw CSV...';
    }
    if (msgEl) msgEl.innerHTML = '<span class="text-primary"><i class="fa-solid fa-spinner fa-spin me-1"></i> Membaca ' + files.length + ' file raw secara streaming...</span>';

    sfrFboModalHistograms = sfrFboCreateEmptyHistograms();
    let totalSamples = 0;
    let summaryUpdates = 0;
    const fileNames = [];

    try {
        for (const item of files) {
            fileNames.push(item.label + ': ' + item.file.name);
            const res = await sfrFboStreamParseFile(item.file, 0, 14, sfrFboModalHistograms, pct => {
                if (msgEl) msgEl.innerHTML = '<span class="text-primary"><i class="fa-solid fa-spinner fa-spin me-1"></i> Memproses ' + item.label + ' (' + pct + '%)...</span>';
            });
            if (res.format === 'summary' && res.directPcts) {
                Object.keys(res.directPcts).forEach(k => {
                    const idx = parseInt(k, 10);
                    const inp = document.querySelector('.fbo-occ-input[data-band-idx="' + idx + '"]');
                    if (inp) inp.value = Number(res.directPcts[idx]).toFixed(2);
                    summaryUpdates++;
                });
            } else {
                totalSamples += res.samplesAdded;
            }
        }

        sfrFboLastSourceLabel = fileNames.join(' | ');

        if (totalSamples > 0) {
            sfrFboRecalculateFromMemory();
            const populatedBands = sfrFboModalHistograms.filter(h => h.total > 0).length;
            if (msgEl) {
                msgEl.innerHTML = '<span class="text-success fw-semibold"><i class="fa-solid fa-circle-check me-1"></i>Berhasil menghitung <strong>' + populatedBands + '/15 pita</strong> dari <strong>' + totalSamples.toLocaleString('id-ID') + '</strong> sampel level (' + fileNames.join(' &amp; ') + ').</span>';
            }
        } else if (summaryUpdates > 0) {
            sfrFboUpdateTotals();
            if (msgEl) {
                msgEl.innerHTML = '<span class="text-success fw-semibold"><i class="fa-solid fa-circle-check me-1"></i>Berhasil mengimpor <strong>' + summaryUpdates + ' pita</strong> dari CSV rekap.</span>';
            }
        } else {
            if (msgEl) {
                msgEl.innerHTML = '<span class="text-warning fw-semibold"><i class="fa-solid fa-triangle-exclamation me-1"></i>Tidak ditemukan kolom Frekuensi (87–2400 MHz) &amp; Level yang cocok. Pastikan CSV memuat data spektrum Raw 1 / Raw 2.</span>';
            }
        }
    } catch (err) {
        if (msgEl) msgEl.innerHTML = '<span class="text-danger">Gagal memproses CSV: ' + (err.message || err) + '</span>';
    } finally {
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa-solid fa-calculator me-1"></i> Hitung FBO dari Raw 1 &amp; Raw 2';
        }
    }
}

function sfrFboRecalculateFromMemory() {
    const offsetDb = parseFloat(document.getElementById('fboOffsetDbSel')?.value || '4');
    let anyComputed = false;
    for (let i = 0; i < 15; i++) {
        const r = sfrFboComputeItuR20FromHist(sfrFboModalHistograms[i], offsetDb);
        if (!r) continue;
        anyComputed = true;
        sfrFboLastThresholds[i] = r.threshold;
        sfrFboLastSampleCounts[i] = r.samples;

        const rowEl = document.querySelector('#tableSfrFboEditor tbody tr[data-band-idx="' + i + '"]');
        if (rowEl) {
            const inp = rowEl.querySelector('.fbo-occ-input');
            const sampCell = rowEl.querySelector('.fbo-samples-cell');
            const thrCell = rowEl.querySelector('.fbo-thr-cell');
            if (inp) inp.value = r.fboPct.toFixed(2);
            if (sampCell) sampCell.textContent = r.samples.toLocaleString('id-ID');
            if (thrCell) thrCell.textContent = r.threshold.toFixed(1) + ' dB';
        }
    }
    if (anyComputed) {
        sfrFboUpdateTotals();
    }
}

function sfrFboApplyPastedValues() {
    const box = document.getElementById('fboSmsnPasteBox');
    const fb = document.getElementById('fboSaveFeedback');
    if (!box) return;
    const raw = box.value.trim();
    if (!raw) {
        if (fb) fb.innerHTML = '<span class="text-danger">Tempelkan angka % FBO dari SMSN/Excel terlebih dahulu.</span>';
        return;
    }

    const lines = raw.split(/\r?\n/).map(l => l.trim()).filter(Boolean);
    const values = [];
    if (lines.length >= 2) {
        for (const line of lines) {
            const tokens = line.split(/[\t;]+/).map(t => t.trim()).filter(Boolean);
            for (let t = tokens.length - 1; t >= 0; t--) {
                const v = sfrFboParseNum(tokens[t], true);
                if (Number.isFinite(v) && v >= 0 && v <= 100) {
                    values.push(v);
                    break;
                }
            }
        }
    } else {
        raw.split(/[\s,;]+/).forEach(tok => {
            const v = sfrFboParseNum(tok, true);
            if (Number.isFinite(v) && v >= 0 && v <= 100) values.push(v);
        });
    }

    if (values.length === 0) {
        if (fb) fb.innerHTML = '<span class="text-danger">Tidak ada angka persentase valid (0–100) yang terbaca.</span>';
        return;
    }

    const applied = Math.min(15, values.length);
    for (let i = 0; i < applied; i++) {
        const inp = document.querySelector('.fbo-occ-input[data-band-idx="' + i + '"]');
        if (inp) inp.value = values[i].toFixed(2);
    }
    sfrFboLastSourceLabel = 'Paste Hasil SMSN / Excel (' + applied + ' pita)';
    sfrFboUpdateTotals();
    if (fb) fb.innerHTML = '<span class="text-success"><i class="fa-solid fa-check me-1"></i>' + applied + ' nilai FBO berhasil diterapkan ke tabel.</span>';
}

function sfrFboResetZeros() {
    document.querySelectorAll('.fbo-occ-input').forEach(inp => { inp.value = '0.00'; });
    sfrFboUpdateTotals();
}

function sfrFboUpdateTotals() {
    const rows = document.querySelectorAll('#tableSfrFboEditor tbody tr[data-band-idx]');
    let totOcc = 0;
    let totBw = 0;
    let maxPct = -1;
    let maxLabel = '-';
    const chartData = [];

    rows.forEach(tr => {
        const idx = parseInt(tr.getAttribute('data-band-idx'), 10);
        const bw = parseFloat(tr.getAttribute('data-bw') || '0');
        const inp = tr.querySelector('.fbo-occ-input');
        let pct = parseFloat(inp ? inp.value : '0');
        if (!Number.isFinite(pct) || pct < 0) pct = 0;
        if (pct > 100) pct = 100;

        const occMHz = (pct / 100.0) * bw;
        totOcc += occMHz;
        totBw += bw;
        if (pct > maxPct) {
            maxPct = pct;
            maxLabel = 'Pita #' + (idx + 1) + ' (' + pct.toFixed(2).replace('.', ',') + '%)';
        }

        const occCell = tr.querySelector('.fbo-occ-mhz-cell');
        if (occCell) occCell.textContent = occMHz.toFixed(3).replace('.', ',');
        chartData.push({ no: idx + 1, pct: pct, short: SFR_15_BANDS[idx].short });
    });

    const avgPct = totBw > 0 ? (totOcc / totBw) * 100.0 : 0;
    const elOcc = document.getElementById('fboSumOccMHz');
    const elBw = document.getElementById('fboSumAvailBw');
    const elAvg = document.getElementById('fboSumAvgPct');
    const elTop = document.getElementById('fboSumTopBand');

    if (elOcc) elOcc.textContent = totOcc.toFixed(3).replace('.', ',') + ' MHz';
    if (elBw) elBw.textContent = totBw.toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 }) + ' MHz';
    if (elAvg) elAvg.textContent = avgPct.toFixed(2).replace('.', ',') + ' %';
    if (elTop) elTop.textContent = maxLabel;

    sfrFboRenderLiveChart(chartData);
}

function sfrFboRenderLiveChart(data) {
    const wrap = document.getElementById('fboLiveChartWrap');
    if (!wrap) return;
    const w = 700, h = 190, padL = 38, padR = 12, padT = 18, padB = 42;
    const plotW = w - padL - padR, plotH = h - padT - padB;
    let maxVal = 50;
    data.forEach(d => { if (d.pct > maxVal) maxVal = Math.ceil(d.pct / 10) * 10; });
    const step = plotW / Math.max(1, data.length);
    const bw = Math.max(14, step * 0.6);

    let svg = '<svg viewBox="0 0 ' + w + ' ' + h + '" width="100%" style="max-height:190px; font-family:Plus Jakarta Sans,Arial,sans-serif;">';
    for (let i = 0; i <= 5; i++) {
        const yv = (maxVal / 5) * i;
        const y = padT + plotH - (yv / maxVal) * plotH;
        svg += '<line x1="' + padL + '" y1="' + y.toFixed(1) + '" x2="' + (w - padR) + '" y2="' + y.toFixed(1) + '" stroke="#E2E8F0" stroke-width="1"/>';
        svg += '<text x="' + (padL - 5) + '" y="' + (y + 3).toFixed(1) + '" text-anchor="end" font-size="9" fill="#64748B">' + Math.round(yv) + '%</text>';
    }
    data.forEach((d, idx) => {
        const x = padL + idx * step + (step - bw) / 2;
        const bh = Math.max(1, (d.pct / maxVal) * plotH);
        const y = padT + plotH - bh;
        svg += '<rect x="' + x.toFixed(1) + '" y="' + y.toFixed(1) + '" width="' + bw.toFixed(1) + '" height="' + bh.toFixed(1) + '" fill="#2563EB" rx="3"/>';
        svg += '<text x="' + (x + bw / 2).toFixed(1) + '" y="' + (y - 3).toFixed(1) + '" text-anchor="middle" font-size="8.5" font-weight="700" fill="#1E40AF">' + d.pct.toFixed(1) + '</text>';
        svg += '<text x="' + (x + bw / 2).toFixed(1) + '" y="' + (padT + plotH + 14) + '" text-anchor="middle" font-size="9" font-weight="600" fill="#334155">#' + d.no + '</text>';
    });
    svg += '</svg>';
    wrap.innerHTML = svg;
}

function sfrFboSwitchModalSite(siteKey) {
    const map = window.sfrModalSitesFboMap || {};
    const siteData = map[siteKey];
    const hiddenEl = document.getElementById('fboTargetSiteKey');
    if (hiddenEl) hiddenEl.value = siteKey;

    document.querySelectorAll('.fbo-modal-site-btn').forEach(btn => {
        const isAct = (btn.dataset.siteKey === siteKey);
        btn.classList.toggle('btn-primary', isAct);
        btn.classList.toggle('text-white', isAct);
        btn.classList.toggle('btn-outline-primary', !isAct);
    });

    // Clear CSV pickers saat pindah site di modal
    const r1 = document.getElementById('fboRaw1Input');
    const r2 = document.getElementById('fboRaw2Input');
    if (r1) r1.value = '';
    if (r2) r2.value = '';
    const msgEl = document.getElementById('fboCsvStatusMsg');
    if (msgEl) msgEl.innerHTML = '';

    if (siteData && Array.isArray(siteData.fbo_rows)) {
        siteData.fbo_rows.forEach((row, idx) => {
            const tr = document.querySelector('#tableSfrFboEditor tbody tr[data-band-idx="' + idx + '"]');
            if (!tr) return;
            const inp = tr.querySelector('.fbo-occ-input');
            const sampCell = tr.querySelector('.fbo-samples-cell');
            const thrCell = tr.querySelector('.fbo-thr-cell');
            if (inp) inp.value = Number(row.occ_pct || 0).toFixed(2);
            if (sampCell) sampCell.textContent = row.samples > 0 ? Number(row.samples).toLocaleString('id-ID') : '-';
            if (thrCell) thrCell.textContent = (row.threshold_db !== null && row.threshold_db !== undefined) ? (Number(row.threshold_db).toFixed(1) + ' dB') : '-';
        });
        sfrFboUpdateTotals();
    }
}

async function sfrFboSaveToReport() {
    const reportIdEl = document.getElementById('fboTargetReportId');
    const reportId = parseInt(reportIdEl ? reportIdEl.value : '0', 10);
    const siteKeyEl = document.getElementById('fboTargetSiteKey');
    const siteKey = siteKeyEl ? String(siteKeyEl.value || '').trim() : '';
    const btn = document.getElementById('btnSaveSfrFbo');
    const fb = document.getElementById('fboSaveFeedback');

    if (!reportId) {
        if (fb) fb.innerHTML = '<span class="text-danger">Pilih laporan SFR tujuan terlebih dahulu.</span>';
        return;
    }

    const fboRows = [];
    for (let i = 0; i < 15; i++) {
        const inp = document.querySelector('.fbo-occ-input[data-band-idx="' + i + '"]');
        let pct = parseFloat(inp ? inp.value : '0');
        if (!Number.isFinite(pct) || pct < 0) pct = 0;
        if (pct > 100) pct = 100;
        fboRows.push({
            no: i + 1,
            occ_pct: Number(pct.toFixed(2)),
            threshold_db: sfrFboLastThresholds[i],
            samples: sfrFboLastSampleCounts[i] || 0
        });
    }

    const offsetDb = parseFloat(document.getElementById('fboOffsetDbSel')?.value || '4');
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-1"></i> Menyimpan...';
    }

    try {
        const payload = {
            report_id: reportId,
            fbo_rows: fboRows,
            threshold_offset: offsetDb,
            calc_method: 'ITU-R SM.2256 (20% Calculated Threshold +' + offsetDb + ' dB)',
            source_files: sfrFboLastSourceLabel
        };
        if (siteKey) payload.site_key = siteKey;

        const resp = await fetch('api/save_sfr_fbo.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify(payload)
        });
        const data = await resp.json();
        if (!data || !data.ok) {
            throw new Error((data && data.error) ? data.error : 'Gagal menyimpan FBO.');
        }

        if (fb) {
            fb.innerHTML = '<span class="text-success"><i class="fa-solid fa-circle-check me-1"></i>FBO tersimpan (' + data.summary.avg_usage_pct + '% rata-rata · ' + data.summary.total_occupied_mhz + ' MHz)! Memperbarui tampilan...</span>';
        }
        setTimeout(function () {
            window.location.reload();
        }, 700);
    } catch (err) {
        if (fb) fb.innerHTML = '<span class="text-danger">Error: ' + (err.message || err) + '</span>';
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa-solid fa-floppy-disk me-1"></i> Simpan FBO ke Laporan (PDF, Word & Excel)';
        }
    }
}

if (typeof module !== 'undefined' && module.exports) {
    module.exports = {
        SFR_15_BANDS,
        sfrFboCreateEmptyHistograms,
        sfrFboParseCsvTextToHist,
        sfrFboComputeItuR20FromHist
    };
}
