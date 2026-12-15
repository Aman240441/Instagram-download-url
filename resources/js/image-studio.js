/**
 * Akaria Innovations Image Studio Engine
 * Client-side-first Image Converter, Resizer, Compressor & Editor.
 */
import { triggerBlobDownloadAndRevoke } from './client-processor';

const PRESETS = {
    website: [
        { label: '1920×1080', w: 1920, h: 1080 },
        { label: '1280×720', w: 1280, h: 720 },
        { label: '1200×630', w: 1200, h: 630 },
        { label: '800×600', w: 800, h: 600 },
        { label: '600×400', w: 600, h: 400 },
    ],
    instagram: [
        { label: 'Square (1080×1080)', w: 1080, h: 1080 },
        { label: 'Portrait (1080×1350)', w: 1080, h: 1350 },
        { label: 'Story (1080×1920)', w: 1080, h: 1920 },
    ],
    facebook: [
        { label: 'Post (1200×630)', w: 1200, h: 630 },
        { label: 'Cover (820×312)', w: 820, h: 312 },
        { label: 'Story (1080×1920)', w: 1080, h: 1920 },
    ],
    youtube: [
        { label: 'Thumbnail (1280×720)', w: 1280, h: 720 },
        { label: 'Banner (2560×1440)', w: 2560, h: 1440 },
    ],
    pinterest: [
        { label: 'Standard Pin (1000×1500)', w: 1000, h: 1500 },
        { label: 'Square Pin (1000×1000)', w: 1000, h: 1000 },
    ],
    og: [
        { label: 'Open Graph (1200×630)', w: 1200, h: 630 },
        { label: 'Twitter Card (1200×675)', w: 1200, h: 675 },
    ],
    icons: [
        { label: '512×512', w: 512, h: 512 },
        { label: '256×256', w: 256, h: 256 },
        { label: '128×128', w: 128, h: 128 },
        { label: '64×64', w: 64, h: 64 },
        { label: '32×32', w: 32, h: 32 },
        { label: '16×16', w: 16, h: 16 },
    ],
};

function formatBytes(bytes) {
    if (!bytes || bytes <= 0) return '0 B';
    const units = ['B', 'KB', 'MB', 'GB'];
    let i = 0; let v = bytes;
    while (v >= 1024 && i < units.length - 1) { v /= 1024; i++; }
    return `${v.toFixed(i === 0 ? 0 : 1)} ${units[i]}`;
}

function gcd(a, b) { return b === 0 ? a : gcd(b, a % b); }
function aspectLabel(w, h) {
    if (!w || !h) return '';
    const d = gcd(w, h);
    return `(${w / d}:${h / d})`;
}

function escapeHtml(s) {
    return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

function encodeBmp(imageData) {
    const { width, height, data } = imageData;
    const pixelDataSize = width * height * 4;
    const fileSize = 54 + pixelDataSize;
    const buf = new ArrayBuffer(fileSize);
    const dv = new DataView(buf);
    dv.setUint8(0, 0x42); dv.setUint8(1, 0x4d);
    dv.setUint32(2, fileSize, true);
    dv.setUint32(10, 54, true);
    dv.setUint32(14, 40, true);
    dv.setInt32(18, width, true);
    dv.setInt32(22, -height, true);
    dv.setUint16(26, 1, true);
    dv.setUint16(28, 32, true);
    dv.setUint32(34, pixelDataSize, true);
    let offset = 54;
    for (let i = 0; i < data.length; i += 4) {
        dv.setUint8(offset++, data[i + 2]);
        dv.setUint8(offset++, data[i + 1]);
        dv.setUint8(offset++, data[i]);
        dv.setUint8(offset++, data[i + 3]);
    }
    return new Blob([buf], { type: 'image/bmp' });
}

async function encodeIcoFromCanvas(srcCanvas) {
    const size = Math.min(256, Math.max(16, Math.max(srcCanvas.width, srcCanvas.height)));
    const c = document.createElement('canvas');
    c.width = size; c.height = size;
    c.getContext('2d').drawImage(srcCanvas, 0, 0, size, size);
    const pngBlob = await new Promise((r) => c.toBlob(r, 'image/png'));
    const pngBytes = new Uint8Array(await pngBlob.arrayBuffer());
    const buf = new ArrayBuffer(22 + pngBytes.length);
    const dv = new DataView(buf);
    dv.setUint16(2, 1, true); dv.setUint16(4, 1, true);
    dv.setUint8(6, size === 256 ? 0 : size); dv.setUint8(7, size === 256 ? 0 : size);
    dv.setUint16(10, 1, true); dv.setUint16(12, 32, true);
    dv.setUint32(14, pngBytes.length, true); dv.setUint32(18, 22, true);
    new Uint8Array(buf, 22).set(pngBytes);
    return new Blob([buf], { type: 'image/x-icon' });
}

function crc32(bytes) {
    let c = 0xffffffff;
    for (let i = 0; i < bytes.length; i++) {
        c ^= bytes[i];
        for (let k = 0; k < 8; k++) c = (c >>> 1) ^ (c & 1 ? 0xedb88320 : 0);
    }
    return (c ^ 0xffffffff) >>> 0;
}

function buildZipBlob(entries) {
    const enc = new TextEncoder();
    const parts = []; const cd = []; let offset = 0;
    for (const e of entries) {
        const nb = enc.encode(e.name);
        const data = new Uint8Array(e.buffer);
        const crc = crc32(data);
        const lfh = new ArrayBuffer(30 + nb.length);
        const ldv = new DataView(lfh);
        ldv.setUint32(0, 0x04034b50, true); ldv.setUint16(4, 20, true);
        ldv.setUint32(14, crc, true); ldv.setUint32(18, data.length, true);
        ldv.setUint32(22, data.length, true); ldv.setUint16(26, nb.length, true);
        new Uint8Array(lfh, 30).set(nb);
        parts.push(lfh, data);
        const cdh = new ArrayBuffer(46 + nb.length);
        const cdv = new DataView(cdh);
        cdv.setUint32(0, 0x02014b50, true); cdv.setUint16(4, 20, true); cdv.setUint16(6, 20, true);
        cdv.setUint32(16, crc, true); cdv.setUint32(20, data.length, true);
        cdv.setUint32(24, data.length, true); cdv.setUint16(28, nb.length, true);
        cdv.setUint32(42, offset, true);
        new Uint8Array(cdh, 46).set(nb);
        cd.push(cdh);
        offset += lfh.byteLength + data.length;
    }
    const cdSize = cd.reduce((s, b) => s + b.byteLength, 0);
    const eocd = new ArrayBuffer(22);
    const edv = new DataView(eocd);
    edv.setUint32(0, 0x06054b50, true);
    edv.setUint16(8, entries.length, true); edv.setUint16(10, entries.length, true);
    edv.setUint32(12, cdSize, true); edv.setUint32(16, offset, true);
    return new Blob([...parts, ...cd, eocd], { type: 'application/zip' });
}

async function verifySignature(blob, fmt) {
    const head = new Uint8Array(await blob.slice(0, 16).arrayBuffer());
    const f = fmt.toLowerCase();
    if (f === 'jpg' || f === 'jpeg') return head[0] === 0xff && head[1] === 0xd8 && head[2] === 0xff;
    if (f === 'png') return head[0] === 0x89 && head[1] === 0x50 && head[2] === 0x4e && head[3] === 0x47;
    if (f === 'webp') return head[0] === 0x52 && head[1] === 0x49 && head[8] === 0x57 && head[9] === 0x45;
    if (f === 'bmp') return head[0] === 0x42 && head[1] === 0x4d;
    if (f === 'ico') return head[0] === 0x00 && head[1] === 0x00 && head[2] === 0x01 && head[3] === 0x00;
    return blob.size > 0;
}

export function initImageStudio() {
    const root = document.getElementById('mg-image-studio');
    if (!root) return;

    const dropzone = document.getElementById('is-dropzone');
    const workspace = document.getElementById('is-workspace');
    const fileInput = document.getElementById('is-file-input');
    const chooseBtn = document.getElementById('is-choose-btn');
    const pasteBtn = document.getElementById('is-paste-btn');
    const addMoreBtn = document.getElementById('is-add-more-btn');
    const replaceBtn = document.getElementById('is-replace-btn');
    const removeBtn = document.getElementById('is-remove-btn');
    const batchStrip = document.getElementById('is-batch-strip');

    const activeThumb = document.getElementById('is-active-thumb');
    const activeName = document.getElementById('is-active-name');
    const activeMeta = document.getElementById('is-active-meta');

    const previewStage = document.getElementById('is-preview-stage');
    const previewImg = document.getElementById('is-preview-img');
    const compareWrap = document.getElementById('is-compare-wrap');
    const compareOrig = document.getElementById('is-compare-orig');
    const compareConv = document.getElementById('is-compare-conv');
    const compareClip = document.getElementById('is-compare-clip');
    const compareSlider = document.getElementById('is-compare-slider');

    const subtoolbar = document.getElementById('is-subtoolbar');
    const cropOverlay = document.getElementById('is-crop-overlay');
    const cropBox = document.getElementById('is-crop-box');
    const undoBtn = document.getElementById('is-undo-btn');
    const redoBtn = document.getElementById('is-redo-btn');

    const zoomOutBtn = document.getElementById('is-zoom-out');
    const zoomInBtn = document.getElementById('is-zoom-in');
    const zoomFitBtn = document.getElementById('is-zoom-fit');
    const zoomLabel = document.getElementById('is-zoom-label');
    const fullscreenBtn = document.getElementById('is-fullscreen-btn');

    const formatSel = document.getElementById('is-format');
    const widthInput = document.getElementById('is-width');
    const heightInput = document.getElementById('is-height');
    const unitSel = document.getElementById('is-unit');
    const dpiWrap = document.getElementById('is-dpi-wrap');
    const dpiInput = document.getElementById('is-dpi');
    const lockBtn = document.getElementById('is-lock-ratio');
    const lockCheckbox = document.getElementById('is-lock-checkbox');
    const origRatioSpan = document.getElementById('is-orig-ratio');
    const resetDimsBtn = document.getElementById('is-reset-dims');
    const resizeModeSel = document.getElementById('is-resize-mode');
    const resizeWarn = document.getElementById('is-resize-warn');
    const qualityRange = document.getElementById('is-quality');
    const qualityNum = document.getElementById('is-quality-num');
    const qualityNote = document.getElementById('is-quality-note');

    const presetCat = document.getElementById('is-preset-category');
    const presetList = document.getElementById('is-preset-list');
    const targetKbInput = document.getElementById('is-target-kb');
    const targetUnitSel = document.getElementById('is-target-unit');
    const bgModeSel = document.getElementById('is-bg-mode');
    const bgCustomWrap = document.getElementById('is-bg-custom-wrap');
    const bgColorInput = document.getElementById('is-bg-color');
    const paddingInput = document.getElementById('is-padding');
    const metaViewer = document.getElementById('is-meta-viewer');

    const wmEnabled = document.getElementById('is-wm-enabled');
    const wmText = document.getElementById('is-wm-text');
    const wmPos = document.getElementById('is-wm-pos');
    const wmColor = document.getElementById('is-wm-color');
    const wmSize = document.getElementById('is-wm-size');
    const wmOpacity = document.getElementById('is-wm-opacity');
    const wmRotate = document.getElementById('is-wm-rotate');
    const wmImageInput = document.getElementById('is-wm-image');

    const nameCustom = document.getElementById('is-name-custom');
    const namePrefix = document.getElementById('is-name-prefix');
    const nameSuffix = document.getElementById('is-name-suffix');
    const nameBatchNum = document.getElementById('is-name-batch-num');

    const sumOrigSize = document.getElementById('is-sum-orig-size');
    const sumOrigMeta = document.getElementById('is-sum-orig-meta');
    const sumOutLabel = document.getElementById('is-sum-out-label');
    const sumOutSize = document.getElementById('is-sum-out-size');
    const sumOutMeta = document.getElementById('is-sum-out-meta');
    const sumBadge = document.getElementById('is-sum-badge');
    const sumReduction = document.getElementById('is-sum-reduction');
    const convertBtn = document.getElementById('is-convert-btn');
    const convertBtnText = document.getElementById('is-convert-btn-text');
    const statusBox = document.getElementById('is-status');

    let items = [];
    let activeIdx = 0;
    let aspectLocked = true;
    let viewMode = 'converted'; // original | converted | compare
    let zoomPct = 100;
    let activeTool = 'edit';
    let convertedPreviewUrl = null;
    let previewDebounce = null;
    let isConverting = false;
    let wmImageEl = null;

    const defaultState = () => ({
        rotate: 0,
        flipH: false,
        flipV: false,
        crop: null, // { xPct, yPct, wPct, hPct }
        filter: 'none',
        adj: { brightness: 100, contrast: 100, saturate: 100, exposure: 100, sharpness: 0, blur: 0, hue: 0, opacity: 100 },
    });

    let editState = defaultState();
    let history = [JSON.stringify(editState)];
    let historyIdx = 0;

    const pushHistory = () => {
        const snap = JSON.stringify(editState);
        if (history[historyIdx] === snap) return;
        history = history.slice(0, historyIdx + 1);
        history.push(snap);
        historyIdx = history.length - 1;
        updateUndoRedoBtns();
    };

    const updateUndoRedoBtns = () => {
        if (undoBtn) undoBtn.disabled = historyIdx <= 0;
        if (redoBtn) redoBtn.disabled = historyIdx >= history.length - 1;
    };

    const showStatus = (type, msg) => {
        if (!statusBox) return;
        statusBox.classList.remove('hidden');
        const cls = type === 'error'
            ? 'bg-red-50 dark:bg-red-950/40 border-red-200 dark:border-red-800 text-red-700 dark:text-red-200'
            : 'bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200';
        statusBox.className = `p-3 rounded-xl border text-xs font-medium ${cls}`;
        statusBox.textContent = msg;
    };

    const inspectFile = async (file) => {
        const url = URL.createObjectURL(file);
        const img = new Image();
        await new Promise((res, rej) => {
            img.onload = res;
            img.onerror = () => rej(new Error(`Unable to decode ${file.name} in browser.`));
            img.src = url;
        });
        const w = img.naturalWidth || 512;
        const h = img.naturalHeight || 512;
        let hasAlpha = false;
        try {
            const c = document.createElement('canvas');
            const sw = Math.min(w, 128); const sh = Math.min(h, 128);
            c.width = sw; c.height = sh;
            const ctx = c.getContext('2d');
            ctx.drawImage(img, 0, 0, sw, sh);
            const px = ctx.getImageData(0, 0, sw, sh).data;
            for (let i = 3; i < px.length; i += 4) { if (px[i] < 255) { hasAlpha = true; break; } }
        } catch {}
        const ext = (file.name.split('.').pop() || '').toUpperCase() || file.type.replace('image/', '').toUpperCase();
        return { file, url, img, width: w, height: h, hasAlpha, format: ext };
    };

    const addFiles = async (fileList, replaceIdx = null) => {
        const files = Array.from(fileList || []).filter((f) => f.type.startsWith('image/') || /\.(svg|heic|heif|bmp|tiff?|ico|avif|webp|png|jpe?g|gif)$/i.test(f.name));
        if (!files.length) return;
        for (const f of files) {
            try {
                const it = await inspectFile(f);
                if (replaceIdx !== null && items[replaceIdx]) {
                    URL.revokeObjectURL(items[replaceIdx].url);
                    items[replaceIdx] = it;
                    activeIdx = replaceIdx;
                    replaceIdx = null;
                } else {
                    items.push(it);
                    if (items.length === 1) activeIdx = 0;
                }
            } catch (e) { showStatus('error', e.message); }
        }
        if (items.length > 0) {
            dropzone?.classList.add('hidden');
            workspace?.classList.remove('hidden');
            syncDimensionsToActive();
            renderAll();
        }
    };

    const syncDimensionsToActive = () => {
        const it = items[activeIdx];
        if (!it) return;
        unitSel.value = 'px';
        dpiWrap?.classList.add('hidden');
        widthInput.value = it.width;
        heightInput.value = it.height;
        if (origRatioSpan) origRatioSpan.textContent = aspectLabel(it.width, it.height);
    };

    const computeTargetPixels = (it) => {
        if (resizeModeSel.value === 'original') return { w: it.width, h: it.height };
        const unit = unitSel.value;
        const dpi = Math.max(1, parseFloat(dpiInput?.value) || 96);
        const rawW = parseFloat(widthInput.value);
        const rawH = parseFloat(heightInput.value);
        const toPx = (val, base) => {
            if (!Number.isFinite(val) || val <= 0) return base;
            if (unit === 'px') return Math.round(val);
            if (unit === '%') return Math.max(1, Math.round((base * val) / 100));
            if (unit === 'in') return Math.max(1, Math.round(val * dpi));
            if (unit === 'cm') return Math.max(1, Math.round((val / 2.54) * dpi));
            if (unit === 'mm') return Math.max(1, Math.round((val / 25.4) * dpi));
            return Math.round(val);
        };
        let w = Math.min(16384, toPx(rawW, it.width));
        let h = Math.min(16384, toPx(rawH, it.height));
        if (resizeModeSel.value === 'no_enlarge') {
            w = Math.min(w, it.width);
            h = Math.min(h, it.height);
        }
        return { w, h };
    };

    const renderBatchStrip = () => {
        if (!batchStrip) return;
        if (items.length <= 1) {
            batchStrip.classList.add('hidden');
            batchStrip.innerHTML = '';
            return;
        }
        batchStrip.classList.remove('hidden');
        batchStrip.innerHTML = items.map((it, idx) => `
            <button type="button" data-batch-idx="${idx}" class="is-batch-item relative shrink-0 rounded-lg p-1 border ${idx === activeIdx ? 'border-[#7C22F5] bg-[#7C22F5]/10' : 'border-[#E2E8F0] dark:border-slate-700'}">
                <img src="${it.url}" alt="" class="h-10 w-12 object-cover rounded">
            </button>
        `).join('');
        batchStrip.querySelectorAll('.is-batch-item').forEach((btn) => {
            btn.addEventListener('click', () => {
                activeIdx = parseInt(btn.getAttribute('data-batch-idx'), 10);
                syncDimensionsToActive();
                renderAll();
            });
        });
    };

    const buildFilterString = () => {
        const a = editState.adj;
        const bright = Math.round((a.brightness / 100) * (a.exposure / 100) * 100);
        let f = `brightness(${bright}%) contrast(${a.contrast}%) saturate(${a.saturate}%) hue-rotate(${a.hue}deg) blur(${a.blur}px) opacity(${a.opacity}%)`;
        if (editState.filter === 'grayscale') f += ' grayscale(100%)';
        else if (editState.filter === 'sepia') f += ' sepia(85%)';
        else if (editState.filter === 'vivid') f += ' saturate(145%) contrast(115%)';
        else if (editState.filter === 'warm') f += ' sepia(25%) saturate(120%)';
        else if (editState.filter === 'cool') f += ' hue-rotate(185deg) saturate(90%)';
        else if (editState.filter === 'invert') f += ' invert(100%)';
        return f;
    };

    const renderToCanvas = (it, targetW, targetH) => {
        // Source crop
        const sx = editState.crop ? Math.round((editState.crop.xPct / 100) * it.width) : 0;
        const sy = editState.crop ? Math.round((editState.crop.yPct / 100) * it.height) : 0;
        const sw = editState.crop ? Math.max(1, Math.round((editState.crop.wPct / 100) * it.width)) : it.width;
        const sh = editState.crop ? Math.max(1, Math.round((editState.crop.hPct / 100) * it.height)) : it.height;

        // First apply crop + rotate + flip + filters on intermediate canvas
        const rad = (editState.rotate * Math.PI) / 180;
        const absCos = Math.abs(Math.cos(rad));
        const absSin = Math.abs(Math.sin(rad));
        const rw = Math.max(1, Math.round(sw * absCos + sh * absSin));
        const rh = Math.max(1, Math.round(sw * absSin + sh * absCos));

        const stage = document.createElement('canvas');
        stage.width = rw; stage.height = rh;
        const sctx = stage.getContext('2d');
        sctx.filter = buildFilterString();
        sctx.translate(rw / 2, rh / 2);
        sctx.rotate(rad);
        sctx.scale(editState.flipH ? -1 : 1, editState.flipV ? -1 : 1);
        sctx.drawImage(it.img, sx, sy, sw, sh, -sw / 2, -sh / 2, sw, sh);

        // Now resize & background padding
        const pad = Math.max(0, parseInt(paddingInput?.value || '0', 10));
        const mode = resizeModeSel.value;
        const out = document.createElement('canvas');
        let cw = targetW; let ch = targetH;
        if (mode === 'fit' || mode === 'no_enlarge') {
            const sc = Math.min(targetW / rw, targetH / rh);
            cw = Math.max(1, Math.round(rw * sc));
            ch = Math.max(1, Math.round(rh * sc));
        }
        out.width = cw + pad * 2;
        out.height = ch + pad * 2;
        const octx = out.getContext('2d');

        const bgMode = bgModeSel?.value || 'preserve';
        const fmt = formatSel.value.toLowerCase();
        if (bgMode === 'white' || ((fmt === 'jpg' || fmt === 'jpeg' || fmt === 'bmp') && (bgMode === 'preserve' || bgMode === 'transparent'))) {
            octx.fillStyle = '#ffffff';
            octx.fillRect(0, 0, out.width, out.height);
        } else if (bgMode === 'black') {
            octx.fillStyle = '#000000';
            octx.fillRect(0, 0, out.width, out.height);
        } else if (bgMode === 'custom') {
            octx.fillStyle = bgColorInput?.value || '#ffffff';
            octx.fillRect(0, 0, out.width, out.height);
        }

        if (mode === 'fill') {
            const sc = Math.max(cw / rw, ch / rh);
            const dw = rw * sc; const dh = rh * sc;
            octx.drawImage(stage, pad + (cw - dw) / 2, pad + (ch - dh) / 2, dw, dh);
        } else if (mode === 'contain_pad') {
            const sc = Math.min(cw / rw, ch / rh);
            const dw = rw * sc; const dh = rh * sc;
            octx.drawImage(stage, pad + (cw - dw) / 2, pad + (ch - dh) / 2, dw, dh);
        } else {
            octx.drawImage(stage, pad, pad, cw, ch);
        }

        // Optional watermark (disabled by default)
        if (wmEnabled?.checked) {
            const op = Math.max(0.1, Math.min(1, (parseInt(wmOpacity?.value || '60', 10)) / 100));
            const wRot = ((parseFloat(wmRotate?.value || '0')) * Math.PI) / 180;
            const pos = wmPos?.value || 'br';
            const margin = 20;
            octx.save();
            octx.globalAlpha = op;

            if (wmImageEl) {
                const targetWmW = Math.min(out.width * 0.3, Math.max(32, parseInt(wmSize?.value || '28', 10) * 3));
                const targetWmH = (wmImageEl.naturalHeight / wmImageEl.naturalWidth) * targetWmW;
                let wx = out.width - targetWmW - margin; let wy = out.height - targetWmH - margin;
                if (pos === 'bl') { wx = margin; }
                else if (pos === 'tr') { wy = margin; }
                else if (pos === 'tl') { wx = margin; wy = margin; }
                else if (pos === 'center') { wx = (out.width - targetWmW) / 2; wy = (out.height - targetWmH) / 2; }
                octx.translate(wx + targetWmW / 2, wy + targetWmH / 2);
                octx.rotate(wRot);
                octx.drawImage(wmImageEl, -targetWmW / 2, -targetWmH / 2, targetWmW, targetWmH);
            } else if (wmText?.value.trim()) {
                const fontSize = Math.max(10, parseInt(wmSize?.value || '28', 10));
                octx.font = `bold ${fontSize}px Inter, sans-serif`;
                octx.fillStyle = wmColor?.value || '#ffffff';
                octx.textBaseline = 'middle';
                const txt = wmText.value.trim();
                const tw = octx.measureText(txt).width;
                let tx = out.width - tw / 2 - margin; let ty = out.height - fontSize / 2 - margin;
                if (pos === 'bl') { tx = tw / 2 + margin; }
                else if (pos === 'tr') { ty = fontSize / 2 + margin; }
                else if (pos === 'tl') { tx = tw / 2 + margin; ty = fontSize / 2 + margin; }
                else if (pos === 'center') { tx = out.width / 2; ty = out.height / 2; }
                octx.translate(tx, ty);
                octx.rotate(wRot);
                octx.fillText(txt, -tw / 2, 0);
            }
            octx.restore();
        }

        return out;
    };

    const encodeCanvasToBlob = async (canvas, fmt, quality) => {
        const f = fmt.toLowerCase();
        if (f === 'bmp') return encodeBmp(canvas.getContext('2d').getImageData(0, 0, canvas.width, canvas.height));
        if (f === 'ico') return await encodeIcoFromCanvas(canvas);
        const mimeMap = { jpg: 'image/jpeg', jpeg: 'image/jpeg', png: 'image/png', webp: 'image/webp', avif: 'image/avif' };
        if (mimeMap[f]) {
            const blob = await new Promise((res) => canvas.toBlob(res, mimeMap[f], Math.max(0.05, Math.min(1, quality / 100))));
            if (blob && (await verifySignature(blob, f))) return blob;
        }
        return null;
    };

    const solveTargetFileSize = async (canvas, fmt, targetBytes) => {
        let low = 5; let high = 98; let bestBlob = null;
        for (let step = 0; step < 6; step++) {
            const mid = Math.round((low + high) / 2);
            const blob = await encodeCanvasToBlob(canvas, fmt, mid);
            if (!blob) break;
            if (blob.size <= targetBytes) {
                bestBlob = blob;
                low = mid + 1;
            } else {
                high = mid - 1;
            }
        }
        if (!bestBlob) bestBlob = await encodeCanvasToBlob(canvas, fmt, 5);
        return bestBlob;
    };

    const schedulePreviewAndEstimate = () => {
        clearTimeout(previewDebounce);
        previewDebounce = setTimeout(async () => {
            const it = items[activeIdx];
            if (!it) return;
            const { w, h } = computeTargetPixels(it);
            const fmt = formatSel.value;
            const q = parseInt(qualityRange.value, 10) || 90;

            const canvas = renderToCanvas(it, w, h);
            let blob = null;
            const targetKb = parseFloat(targetKbInput?.value);
            if (targetKb > 0 && ['jpg', 'jpeg', 'webp', 'avif'].includes(fmt.toLowerCase())) {
                const targetBytes = targetKb * (targetUnitSel?.value === 'MB' ? 1048576 : 1024);
                blob = await solveTargetFileSize(canvas, fmt, targetBytes);
            } else {
                blob = await encodeCanvasToBlob(canvas, fmt, q);
            }

            if (convertedPreviewUrl) URL.revokeObjectURL(convertedPreviewUrl);
            if (blob) {
                convertedPreviewUrl = URL.createObjectURL(blob);
                if (viewMode === 'converted') previewImg.src = convertedPreviewUrl;
                else if (viewMode === 'compare') {
                    compareOrig.src = it.url;
                    compareConv.src = convertedPreviewUrl;
                }

                if (sumOutLabel) sumOutLabel.textContent = 'Output (Estimated)';
                if (sumOutSize) sumOutSize.textContent = formatBytes(blob.size);
                if (sumOutMeta) sumOutMeta.textContent = `${canvas.width} × ${canvas.height} • ${fmt.toUpperCase()}`;

                const diff = it.file.size > 0 ? ((it.file.size - blob.size) / it.file.size) * 100 : 0;
                if (sumReduction) {
                    sumReduction.textContent = diff >= 0
                        ? `-${diff.toFixed(1)}% Smaller Size`
                        : `+${Math.abs(diff).toFixed(1)}% Larger`;
                }
            } else {
                // Server fallback formats (TIFF/GIF)
                if (sumOutLabel) sumOutLabel.textContent = 'Output (Server FFmpeg)';
                if (sumOutSize) sumOutSize.textContent = 'Calculated on export';
                if (sumOutMeta) sumOutMeta.textContent = `${canvas.width} × ${canvas.height} • ${fmt.toUpperCase()}`;
                if (sumReduction) sumReduction.textContent = `${fmt.toUpperCase()} ready`;
            }
        }, 160);
    };

    const renderAll = () => {
        const it = items[activeIdx];
        if (!it) {
            workspace?.classList.add('hidden');
            dropzone?.classList.remove('hidden');
            return;
        }

        activeThumb.src = it.url;
        activeName.textContent = it.file.name;
        activeMeta.textContent = `${it.width} × ${it.height} • ${it.format} • ${formatBytes(it.file.size)}${it.hasAlpha ? ' • Transparent' : ''}`;

        if (sumOrigSize) sumOrigSize.textContent = formatBytes(it.file.size);
        if (sumOrigMeta) sumOrigMeta.textContent = `${it.width} × ${it.height} • ${it.format}`;
        if (metaViewer) {
            metaViewer.textContent = `Filename: ${it.file.name} | MIME: ${it.file.type || 'image/' + it.format.toLowerCase()} | Dimensions: ${it.width}×${it.height} px | Alpha: ${it.hasAlpha ? 'Yes' : 'No'}`;
        }

        if (viewMode === 'original') {
            previewImg.classList.remove('hidden');
            compareWrap?.classList.add('hidden');
            previewImg.src = it.url;
        } else if (viewMode === 'compare') {
            previewImg.classList.add('hidden');
            compareWrap?.classList.remove('hidden');
        } else {
            previewImg.classList.remove('hidden');
            compareWrap?.classList.add('hidden');
        }

        const isLossless = ['png', 'bmp', 'ico', 'tiff', 'gif'].includes(formatSel.value.toLowerCase());
        qualityRange.disabled = isLossless;
        qualityNum.disabled = isLossless;
        qualityNote?.classList.toggle('hidden', !isLossless);

        renderBatchStrip();
        schedulePreviewAndEstimate();
    };

    const populatePresets = () => {
        if (!presetList || !presetCat) return;
        const list = PRESETS[presetCat.value] || [];
        presetList.innerHTML = list.map((p) => `<button type="button" data-pw="${p.w}" data-ph="${p.h}" class="px-2.5 py-1 rounded-lg border border-[#E2E8F0] dark:border-slate-700 hover:border-[#7C22F5] bg-slate-50 dark:bg-slate-800">${escapeHtml(p.label)}</button>`).join('');
        presetList.querySelectorAll('button').forEach((b) => {
            b.addEventListener('click', () => {
                unitSel.value = 'px';
                dpiWrap?.classList.add('hidden');
                widthInput.value = b.getAttribute('data-pw');
                heightInput.value = b.getAttribute('data-ph');
                schedulePreviewAndEstimate();
            });
        });
    };
    populatePresets();

    // Drag/Drop & File Inputs
    chooseBtn?.addEventListener('click', () => fileInput?.click());
    addMoreBtn?.addEventListener('click', () => fileInput?.click());
    replaceBtn?.addEventListener('click', () => {
        const tmp = document.createElement('input');
        tmp.type = 'file'; tmp.accept = 'image/*';
        tmp.onchange = () => addFiles(tmp.files, activeIdx);
        tmp.click();
    });
    removeBtn?.addEventListener('click', () => {
        if (items[activeIdx]) URL.revokeObjectURL(items[activeIdx].url);
        items.splice(activeIdx, 1);
        activeIdx = Math.max(0, activeIdx - 1);
        renderAll();
    });
    fileInput?.addEventListener('change', () => addFiles(fileInput.files));

    dropzone?.addEventListener('dragover', (e) => { e.preventDefault(); dropzone.classList.add('border-[#7C22F5]'); });
    dropzone?.addEventListener('dragleave', () => dropzone.classList.remove('border-[#7C22F5]'));
    dropzone?.addEventListener('drop', (e) => { e.preventDefault(); dropzone.classList.remove('border-[#7C22F5]'); addFiles(e.dataTransfer?.files); });

    document.addEventListener('paste', (e) => {
        const pasted = [];
        for (const it of e.clipboardData?.items || []) {
            if (it.type.startsWith('image/')) { const f = it.getAsFile(); if (f) pasted.push(f); }
        }
        if (pasted.length) { e.preventDefault(); addFiles(pasted); }
    });
    pasteBtn?.addEventListener('click', async () => {
        try {
            const ciList = await navigator.clipboard.read();
            const files = [];
            for (const ci of ciList) {
                for (const t of ci.types) {
                    if (t.startsWith('image/')) files.push(new File([await ci.getType(t)], `pasted.${t.split('/')[1] || 'png'}`, { type: t }));
                }
            }
            if (files.length) addFiles(files);
        } catch { showStatus('error', 'Press Ctrl+V to paste an image from your clipboard.'); }
    });

    // Editing Toolbar & Interactive Crop
    const openSubtoolbar = (tool) => {
        activeTool = tool;
        document.querySelectorAll('.is-tool-btn').forEach((b) => {
            const act = b.getAttribute('data-tool') === tool;
            b.className = `is-tool-btn px-3 py-1.5 rounded-xl text-xs font-semibold inline-flex items-center gap-1.5 transition ${act ? 'bg-[#7C22F5] text-white' : 'border border-[#E2E8F0] dark:border-slate-700 text-[#101828] dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800'}`;
        });

        cropOverlay?.classList.add('hidden');
        if (tool === 'edit') { subtoolbar?.classList.add('hidden'); return; }
        subtoolbar?.classList.remove('hidden');

        if (tool === 'crop') {
            cropOverlay?.classList.remove('hidden');
            subtoolbar.innerHTML = `
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="font-bold mr-1">Crop Ratio:</span>
                    <button type="button" data-cr="free" class="is-cr-btn px-2 py-1 rounded bg-[#7C22F5] text-white">Free</button>
                    <button type="button" data-cr="1:1" class="is-cr-btn px-2 py-1 rounded border border-[#E2E8F0] dark:border-slate-700">1:1</button>
                    <button type="button" data-cr="16:9" class="is-cr-btn px-2 py-1 rounded border border-[#E2E8F0] dark:border-slate-700">16:9</button>
                    <button type="button" data-cr="4:3" class="is-cr-btn px-2 py-1 rounded border border-[#E2E8F0] dark:border-slate-700">4:3</button>
                    <button type="button" data-cr="4:5" class="is-cr-btn px-2 py-1 rounded border border-[#E2E8F0] dark:border-slate-700">4:5</button>
                </div>
                <div class="flex items-center gap-1.5">
                    <button type="button" id="is-crop-cancel" class="px-3 py-1 rounded-lg border border-[#E2E8F0] dark:border-slate-700 font-semibold">Cancel</button>
                    <button type="button" id="is-crop-apply" class="px-3 py-1 rounded-lg bg-[#7C22F5] text-white font-semibold">Apply Crop</button>
                </div>
            `;
            subtoolbar.querySelectorAll('.is-cr-btn').forEach((b) => {
                b.addEventListener('click', () => {
                    const r = b.getAttribute('data-cr');
                    if (r === 'free') { cropBox.style.width = '70%'; cropBox.style.height = '70%'; }
                    else {
                        const [rw, rh] = r.split(':').map(Number);
                        cropBox.style.width = '60%';
                        cropBox.style.height = `${Math.min(85, Math.round(60 * (rh / rw)))}%`;
                    }
                });
            });
            document.getElementById('is-crop-cancel')?.addEventListener('click', () => openSubtoolbar('edit'));
            document.getElementById('is-crop-apply')?.addEventListener('click', () => {
                const stRect = previewStage.getBoundingClientRect();
                const bxRect = cropBox.getBoundingClientRect();
                editState.crop = {
                    xPct: Math.max(0, ((bxRect.left - stRect.left) / stRect.width) * 100),
                    yPct: Math.max(0, ((bxRect.top - stRect.top) / stRect.height) * 100),
                    wPct: Math.min(100, (bxRect.width / stRect.width) * 100),
                    hPct: Math.min(100, (bxRect.height / stRect.height) * 100),
                };
                pushHistory();
                openSubtoolbar('edit');
                schedulePreviewAndEstimate();
            });
        } else if (tool === 'rotate') {
            subtoolbar.innerHTML = `
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" id="is-rot-left" class="px-2.5 py-1 rounded-lg border border-[#E2E8F0] dark:border-slate-700 font-semibold">↺ -90°</button>
                    <button type="button" id="is-rot-right" class="px-2.5 py-1 rounded-lg border border-[#E2E8F0] dark:border-slate-700 font-semibold">↻ +90°</button>
                    <input id="is-rot-angle" type="range" min="-180" max="180" value="${editState.rotate}" class="accent-[#7C22F5]">
                    <span id="is-rot-val">${editState.rotate}°</span>
                </div>
                <button type="button" id="is-rot-reset" class="text-[#7C22F5] font-semibold">Reset</button>
            `;
            document.getElementById('is-rot-left')?.addEventListener('click', () => { editState.rotate = (editState.rotate - 90) % 360; pushHistory(); openSubtoolbar('rotate'); schedulePreviewAndEstimate(); });
            document.getElementById('is-rot-right')?.addEventListener('click', () => { editState.rotate = (editState.rotate + 90) % 360; pushHistory(); openSubtoolbar('rotate'); schedulePreviewAndEstimate(); });
            document.getElementById('is-rot-angle')?.addEventListener('input', (e) => {
                editState.rotate = parseInt(e.target.value, 10);
                document.getElementById('is-rot-val').textContent = `${editState.rotate}°`;
                schedulePreviewAndEstimate();
            });
            document.getElementById('is-rot-reset')?.addEventListener('click', () => { editState.rotate = 0; pushHistory(); openSubtoolbar('rotate'); schedulePreviewAndEstimate(); });
        } else if (tool === 'flip') {
            subtoolbar.innerHTML = `
                <div class="flex items-center gap-2">
                    <button type="button" id="is-flip-h" class="px-3 py-1 rounded-lg border border-[#E2E8F0] dark:border-slate-700 font-semibold ${editState.flipH ? 'bg-[#7C22F5] text-white' : ''}">Flip Horizontal</button>
                    <button type="button" id="is-flip-v" class="px-3 py-1 rounded-lg border border-[#E2E8F0] dark:border-slate-700 font-semibold ${editState.flipV ? 'bg-[#7C22F5] text-white' : ''}">Flip Vertical</button>
                </div>
            `;
            document.getElementById('is-flip-h')?.addEventListener('click', () => { editState.flipH = !editState.flipH; pushHistory(); openSubtoolbar('flip'); schedulePreviewAndEstimate(); });
            document.getElementById('is-flip-v')?.addEventListener('click', () => { editState.flipV = !editState.flipV; pushHistory(); openSubtoolbar('flip'); schedulePreviewAndEstimate(); });
        } else if (tool === 'adjust') {
            subtoolbar.innerHTML = `<span class="text-[#64748B]">Image Adjustments accordion opened on the right panel.</span>`;
            const acc = document.getElementById('is-acc-adjust');
            if (acc) { acc.open = true; acc.scrollIntoView({ behavior: 'smooth', block: 'nearest' }); }
        } else if (tool === 'filters') {
            const list = ['none', 'grayscale', 'sepia', 'vivid', 'warm', 'cool', 'invert'];
            subtoolbar.innerHTML = `<div class="flex flex-wrap gap-1.5">${list.map((f) => `<button type="button" data-flt="${f}" class="is-flt-btn px-2.5 py-1 rounded-lg capitalize font-semibold ${editState.filter === f ? 'bg-[#7C22F5] text-white' : 'border border-[#E2E8F0] dark:border-slate-700'}">${f}</button>`).join('')}</div>`;
            subtoolbar.querySelectorAll('.is-flt-btn').forEach((b) => {
                b.addEventListener('click', () => { editState.filter = b.getAttribute('data-flt'); pushHistory(); openSubtoolbar('filters'); schedulePreviewAndEstimate(); });
            });
        }
    };

    document.querySelectorAll('.is-tool-btn').forEach((btn) => btn.addEventListener('click', () => openSubtoolbar(btn.getAttribute('data-tool'))));

    undoBtn?.addEventListener('click', () => {
        if (historyIdx > 0) { historyIdx--; editState = JSON.parse(history[historyIdx]); updateUndoRedoBtns(); schedulePreviewAndEstimate(); }
    });
    redoBtn?.addEventListener('click', () => {
        if (historyIdx < history.length - 1) { historyIdx++; editState = JSON.parse(history[historyIdx]); updateUndoRedoBtns(); schedulePreviewAndEstimate(); }
    });

    // Interactive Crop Box Dragging / Resizing
    if (cropBox) {
        let dragMode = null; let startX = 0; let startY = 0; let startW = 0; let startH = 0; let startL = 0; let startT = 0;
        cropBox.addEventListener('mousedown', (e) => {
            e.preventDefault();
            dragMode = e.target.getAttribute('data-handle') || 'move';
            startX = e.clientX; startY = e.clientY;
            startW = cropBox.offsetWidth; startH = cropBox.offsetHeight;
            startL = cropBox.offsetLeft; startT = cropBox.offsetTop;
        });
        document.addEventListener('mousemove', (e) => {
            if (!dragMode) return;
            const dx = e.clientX - startX; const dy = e.clientY - startY;
            const parent = previewStage;
            if (dragMode === 'move') {
                cropBox.style.left = `${Math.max(0, Math.min(parent.clientWidth - startW, startL + dx))}px`;
                cropBox.style.top = `${Math.max(0, Math.min(parent.clientHeight - startH, startT + dy))}px`;
                cropBox.style.position = 'absolute';
            } else {
                cropBox.style.width = `${Math.max(40, startW + (dragMode.includes('e') ? dx : -dx))}px`;
                cropBox.style.height = `${Math.max(40, startH + (dragMode.includes('s') ? dy : -dy))}px`;
            }
        });
        document.addEventListener('mouseup', () => { dragMode = null; });
    }

    // View Tabs (Original / Converted / Compare) & Zoom
    document.querySelectorAll('.is-view-tab').forEach((btn) => {
        btn.addEventListener('click', () => {
            viewMode = btn.getAttribute('data-view');
            document.querySelectorAll('.is-view-tab').forEach((b) => {
                const act = b.getAttribute('data-view') === viewMode;
                b.className = `is-view-tab px-3 py-1.5 rounded-lg ${act ? 'bg-white dark:bg-slate-900 text-[#7C22F5] shadow-2xs' : 'text-[#64748B] hover:text-[#101828]'}`;
            });
            renderAll();
        });
    });

    compareSlider?.addEventListener('input', () => {
        if (compareClip) compareClip.style.clipPath = `inset(0 0 0 ${compareSlider.value}%)`;
    });

    const applyZoom = () => {
        if (zoomLabel) zoomLabel.textContent = `${zoomPct}%`;
        if (previewImg) previewImg.style.transform = `scale(${zoomPct / 100})`;
    };
    zoomOutBtn?.addEventListener('click', () => { zoomPct = Math.max(25, zoomPct - 25); applyZoom(); });
    zoomInBtn?.addEventListener('click', () => { zoomPct = Math.min(300, zoomPct + 25); applyZoom(); });
    zoomFitBtn?.addEventListener('click', () => { zoomPct = 100; applyZoom(); });
    fullscreenBtn?.addEventListener('click', () => { previewStage?.requestFullscreen?.(); });

    // Right Panel Tabs
    document.querySelectorAll('.is-panel-tab').forEach((btn) => {
        btn.addEventListener('click', () => {
            const t = btn.getAttribute('data-panel-tab');
            document.querySelectorAll('.is-panel-tab').forEach((b) => {
                const act = b.getAttribute('data-panel-tab') === t;
                b.className = `is-panel-tab py-2 rounded-lg flex flex-col items-center gap-1 transition ${act ? 'bg-[#7C22F5] text-white' : 'text-[#64748B] hover:text-[#101828] dark:hover:text-white'}`;
            });
            document.getElementById('is-sec-format')?.classList.toggle('hidden', t === 'resize' || t === 'compress');
            document.getElementById('is-sec-dimensions')?.classList.toggle('hidden', t === 'compress');
            document.getElementById('is-sec-resize-mode')?.classList.toggle('hidden', t === 'compress');
            document.getElementById('is-sec-quality')?.classList.toggle('hidden', t === 'resize');
            if (t === 'compress') {
                const acc = document.getElementById('is-acc-target-size');
                if (acc) acc.open = true;
            }
        });
    });

    // Settings Listeners
    formatSel?.addEventListener('change', renderAll);
    qualityRange?.addEventListener('input', () => { if (qualityNum) qualityNum.value = qualityRange.value; schedulePreviewAndEstimate(); });
    qualityNum?.addEventListener('input', () => { qualityRange.value = Math.max(1, Math.min(100, parseInt(qualityNum.value, 10) || 90)); schedulePreviewAndEstimate(); });

    const setAspectLock = (locked) => {
        aspectLocked = locked;
        if (lockCheckbox) lockCheckbox.checked = locked;
        if (lockBtn) lockBtn.setAttribute('aria-pressed', String(locked));
    };
    lockBtn?.addEventListener('click', () => setAspectLock(!aspectLocked));
    lockCheckbox?.addEventListener('change', () => setAspectLock(lockCheckbox.checked));

    widthInput?.addEventListener('input', () => {
        const it = items[activeIdx];
        if (aspectLocked && it && unitSel.value !== '%') {
            const w = parseFloat(widthInput.value);
            if (w > 0) heightInput.value = unitSel.value === 'px' ? Math.max(1, Math.round(w * (it.height / it.width))) : (w * (it.height / it.width)).toFixed(2);
        }
        schedulePreviewAndEstimate();
    });
    heightInput?.addEventListener('input', () => {
        const it = items[activeIdx];
        if (aspectLocked && it && unitSel.value !== '%') {
            const h = parseFloat(heightInput.value);
            if (h > 0) widthInput.value = unitSel.value === 'px' ? Math.max(1, Math.round(h * (it.width / it.height))) : (h * (it.width / it.height)).toFixed(2);
        }
        schedulePreviewAndEstimate();
    });

    unitSel?.addEventListener('change', () => {
        dpiWrap?.classList.toggle('hidden', !['in', 'cm', 'mm'].includes(unitSel.value));
        if (unitSel.value === '%') { widthInput.value = 100; heightInput.value = 100; }
        schedulePreviewAndEstimate();
    });
    dpiInput?.addEventListener('input', schedulePreviewAndEstimate);
    resetDimsBtn?.addEventListener('click', () => { syncDimensionsToActive(); schedulePreviewAndEstimate(); });

    resizeModeSel?.addEventListener('change', () => {
        const m = resizeModeSel.value;
        if (resizeWarn) {
            if (m === 'stretch') { resizeWarn.textContent = 'Note: Stretching may distort the image if aspect ratio differs.'; resizeWarn.classList.remove('hidden'); }
            else if (m === 'fill') { resizeWarn.textContent = 'Note: Fill mode center-crops edges to match exact dimensions.'; resizeWarn.classList.remove('hidden'); }
            else { resizeWarn.classList.add('hidden'); }
        }
        schedulePreviewAndEstimate();
    });

    presetCat?.addEventListener('change', populatePresets);
    document.querySelectorAll('.is-target-preset').forEach((b) => {
        b.addEventListener('click', () => {
            targetUnitSel.value = 'KB';
            targetKbInput.value = b.getAttribute('data-target-kb');
            schedulePreviewAndEstimate();
        });
    });
    targetKbInput?.addEventListener('input', schedulePreviewAndEstimate);
    targetUnitSel?.addEventListener('change', schedulePreviewAndEstimate);

    document.querySelectorAll('.is-adj-slider').forEach((sl) => {
        sl.addEventListener('input', () => {
            const k = sl.getAttribute('data-adj');
            const u = sl.getAttribute('data-unit') || '';
            editState.adj[k] = parseInt(sl.value, 10);
            const lbl = document.getElementById(`is-adj-${k}-val`);
            if (lbl) lbl.textContent = `${sl.value}${u}`;
            schedulePreviewAndEstimate();
        });
    });
    document.getElementById('is-reset-adj')?.addEventListener('click', () => {
        document.querySelectorAll('.is-adj-slider').forEach((sl) => {
            const def = sl.getAttribute('data-default');
            sl.value = def;
            const k = sl.getAttribute('data-adj');
            editState.adj[k] = parseInt(def, 10);
            const lbl = document.getElementById(`is-adj-${k}-val`);
            if (lbl) lbl.textContent = `${def}${sl.getAttribute('data-unit') || ''}`;
        });
        pushHistory();
        schedulePreviewAndEstimate();
    });

    bgModeSel?.addEventListener('change', () => {
        bgCustomWrap?.classList.toggle('hidden', bgModeSel.value !== 'custom');
        schedulePreviewAndEstimate();
    });
    bgColorInput?.addEventListener('input', schedulePreviewAndEstimate);
    paddingInput?.addEventListener('input', schedulePreviewAndEstimate);

    [wmEnabled, wmText, wmPos, wmColor, wmSize, wmOpacity, wmRotate].forEach((el) => {
        el?.addEventListener('input', schedulePreviewAndEstimate);
        el?.addEventListener('change', schedulePreviewAndEstimate);
    });
    wmImageInput?.addEventListener('change', () => {
        const f = wmImageInput.files?.[0];
        if (!f) { wmImageEl = null; schedulePreviewAndEstimate(); return; }
        const img = new Image();
        img.onload = () => { wmImageEl = img; schedulePreviewAndEstimate(); };
        img.src = URL.createObjectURL(f);
    });

    // Convert & Single-Click Automatic Download
    const buildOutputFilename = (origName, fmt, idx, total) => {
        const base = (nameCustom?.value.trim()) || (origName.replace(/\.[^.]+$/, '') || 'image');
        const pre = namePrefix?.value || '';
        const suf = nameSuffix?.value || '';
        const num = (total > 1 && nameBatchNum?.checked) ? `_${String(idx + 1).padStart(2, '0')}` : '';
        return `${pre}${base}${suf}${num}.${fmt.toLowerCase()}`;
    };

    const processItemForExport = async (it) => {
        const { w, h } = computeTargetPixels(it);
        const fmt = formatSel.value;
        const q = parseInt(qualityRange.value, 10) || 90;
        const canvas = renderToCanvas(it, w, h);

        const targetKb = parseFloat(targetKbInput?.value);
        let blob = null;
        if (targetKb > 0 && ['jpg', 'jpeg', 'webp', 'avif'].includes(fmt.toLowerCase())) {
            const targetBytes = targetKb * (targetUnitSel?.value === 'MB' ? 1048576 : 1024);
            blob = await solveTargetFileSize(canvas, fmt, targetBytes);
        } else {
            blob = await encodeCanvasToBlob(canvas, fmt, q);
        }

        if (blob) return blob;

        // Server FFmpeg fallback (only for TIFF/GIF/unsupported browser AVIF)
        const pngBlob = await new Promise((res) => canvas.toBlob(res, 'image/png'));
        const fd = new FormData();
        fd.append('file', new File([pngBlob], 'image.png', { type: 'image/png' }));
        fd.append('operation', 'convert_image');
        fd.append('target_format', fmt.toLowerCase());
        fd.append('quality', String(q));
        const res = await fetch('/api/v1/media/convert', { method: 'POST', body: fd });
        const json = await res.json();
        if (!res.ok) throw new Error(json.message || 'Server image conversion failed.');
        const jobId = json.data.job_id;
        while (true) {
            await new Promise((r) => setTimeout(r, 600));
            const sRes = await fetch(`/api/v1/jobs/${jobId}/status`);
            const sJson = await sRes.json();
            if (sJson.data.status === 'ready' && sJson.data.download_url) {
                return await (await fetch(sJson.data.download_url)).blob();
            }
            if (sJson.data.status === 'failed') throw new Error(sJson.data.error_message || 'Conversion failed.');
        }
    };

    convertBtn?.addEventListener('click', async () => {
        if (isConverting || items.length === 0) return;
        isConverting = true;
        convertBtn.disabled = true;
        statusBox?.classList.add('hidden');
        const fmt = formatSel.value;

        try {
            if (items.length === 1) {
                convertBtnText.textContent = 'Processing 50%...';
                const blob = await processItemForExport(items[0]);
                const outName = buildOutputFilename(items[0].file.name, fmt, 0, 1);
                convertBtnText.textContent = 'Downloading...';
                triggerBlobDownloadAndRevoke(blob, outName);
                if (sumOutLabel) sumOutLabel.textContent = 'Output (Actual)';
                if (sumOutSize) sumOutSize.textContent = formatBytes(blob.size);
            } else {
                const entries = [];
                for (let i = 0; i < items.length; i++) {
                    convertBtnText.textContent = `Processing ${i + 1}/${items.length}...`;
                    const blob = await processItemForExport(items[i]);
                    entries.push({ name: buildOutputFilename(items[i].file.name, fmt, i, items.length), buffer: await blob.arrayBuffer() });
                }
                convertBtnText.textContent = 'Packaging ZIP...';
                const zipBlob = buildZipBlob(entries);
                triggerBlobDownloadAndRevoke(zipBlob, `akaria_images_${fmt.toLowerCase()}.zip`);
            }
        } catch (err) {
            showStatus('error', err.message || 'Conversion failed.');
        } finally {
            setTimeout(() => {
                convertBtn.disabled = false;
                convertBtnText.textContent = 'Convert & Download';
                isConverting = false;
            }, 1200);
        }
    });
}
