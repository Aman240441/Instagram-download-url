/**
 * Akaria Innovations PDF Studio Engine
 * Lazy-loads PDF.js, pdf-lib, and JSZip only on PDF Studio pages.
 * 100% client-side processing with single-click automatic downloads.
 */
import { triggerBlobDownloadAndRevoke } from './client-processor';

let pdfjsLibCache = null;
let pdfLibCache = null;
let jszipCache = null;

async function getPdfJs() {
    if (!pdfjsLibCache) {
        const mod = await import('pdfjs-dist');
        mod.GlobalWorkerOptions.workerSrc = '/vendor/pdfjs/pdf.worker.min.mjs';
        pdfjsLibCache = mod;
    }
    return pdfjsLibCache;
}

async function getPdfLib() {
    if (!pdfLibCache) {
        pdfLibCache = await import('pdf-lib');
    }
    return pdfLibCache;
}

async function getJsZip() {
    if (!jszipCache) {
        const mod = await import('jszip');
        jszipCache = mod.default || mod;
    }
    return jszipCache;
}

function formatBytes(b) {
    if (!b || b <= 0) return '0 B';
    const u = ['B', 'KB', 'MB', 'GB'];
    let i = 0; let v = b;
    while (v >= 1024 && i < u.length - 1) { v /= 1024; i++; }
    return `${v.toFixed(i === 0 ? 0 : 1)} ${u[i]}`;
}

function parsePageRanges(str, maxPages) {
    if (!str || !str.trim()) return Array.from({ length: maxPages }, (_, i) => i + 1);
    const out = new Set();
    for (const part of str.split(',')) {
        const p = part.trim();
        if (p.includes('-')) {
            const [a, b] = p.split('-').map((n) => parseInt(n.trim(), 10));
            if (a >= 1 && b >= a) {
                for (let k = a; k <= Math.min(b, maxPages); k++) out.add(k);
            }
        } else {
            const n = parseInt(p, 10);
            if (n >= 1 && n <= maxPages) out.add(n);
        }
    }
    return Array.from(out).sort((a, b) => a - b);
}

function hexToRgbNorm(hex) {
    const clean = (hex || '#000000').replace('#', '');
    const r = parseInt(clean.slice(0, 2), 16) / 255;
    const g = parseInt(clean.slice(2, 4), 16) / 255;
    const b = parseInt(clean.slice(4, 6), 16) / 255;
    return { r: Number.isFinite(r) ? r : 0, g: Number.isFinite(g) ? g : 0, b: Number.isFinite(b) ? b : 0 };
}

export function initPdfStudio() {
    const root = document.getElementById('mg-pdf-tool');
    if (!root) return;

    const mode = root.dataset.pdfMode;
    const slug = root.dataset.pdfSlug;
    const defaultImgFmt = root.dataset.defaultImgFmt || 'jpg';
    const defaultEdTool = root.dataset.defaultEditorTool || 'select';

    // Text / HTML to PDF standalone handler
    if (mode === 'text_to_pdf' || mode === 'html_to_pdf') {
        initTextHtmlToPdf(mode, slug);
        return;
    }

    const dropzone = document.getElementById('pdf-dropzone');
    const fileInput = document.getElementById('pdf-file-input');
    const chooseBtn = document.getElementById('pdf-choose-btn');
    const addMoreBtn = document.getElementById('pdf-add-more-btn');
    const clearBtn = document.getElementById('pdf-clear-btn');
    const workspace = document.getElementById('pdf-workspace');

    const fileSummary = document.getElementById('pdf-file-summary');
    const pageCountBadge = document.getElementById('pdf-page-count-badge');
    const pagesStage = document.getElementById('pdf-pages-stage');
    const pagesGrid = document.getElementById('pdf-pages-grid');
    const editorStage = document.getElementById('pdf-editor-stage');
    const textOutWrap = document.getElementById('pdf-text-output-wrap');
    const textOutArea = document.getElementById('pdf-text-output');
    const infoOutWrap = document.getElementById('pdf-info-output-wrap');
    const infoTable = document.getElementById('pdf-info-table');

    const optionsBox = document.getElementById('pdf-tool-options');
    const sumOrig = document.getElementById('pdf-sum-orig');
    const sumEst = document.getElementById('pdf-sum-est');
    const processBtn = document.getElementById('pdf-process-btn');
    const processBtnText = document.getElementById('pdf-process-btn-text');
    const statusBox = document.getElementById('pdf-status-box');

    let sourceFiles = []; // { id, name, size, bytes, pdfJsDoc, isImage, imgUrl, width, height }
    let pages = [];       // { uid, fileIdx, pageNum, rotation, selected, thumbUrl, isBlank, isImage, imgUrl }
    let undoStack = [];
    let redoStack = [];
    let zoomScale = 1;
    let isProcessing = false;

    // Editor state
    const isEditorMode = ['editor', 'crop', 'redact'].includes(mode);
    let edPageIdx = 0;
    let edTool = mode === 'redact' ? 'redact' : (mode === 'crop' ? 'rect' : defaultEdTool);
    let edAnnotations = {}; // pageIdx -> [ { type, x, y, w, h, text, color, size, points, imgDataUrl } ]
    let edBgCanvas = document.getElementById('pdf-ed-bg-canvas');
    let edDrawCanvas = document.getElementById('pdf-ed-draw-canvas');

    const showStatus = (type, msg) => {
        if (!statusBox) return;
        statusBox.classList.remove('hidden');
        const cls = type === 'error'
            ? 'bg-red-50 dark:bg-red-950/40 border-red-200 text-red-700 dark:text-red-200'
            : 'bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 text-emerald-800 dark:text-emerald-200';
        statusBox.className = `p-3 rounded-xl border text-xs font-medium ${cls}`;
        statusBox.textContent = msg;
    };

    const pushUndo = () => {
        undoStack.push(JSON.stringify(pages.map((p) => ({ ...p, thumbUrl: null }))));
        redoStack = [];
    };

    const loadFiles = async (fileList) => {
        const files = Array.from(fileList || []);
        if (!files.length) return;

        try {
            if (mode === 'image_to_pdf') {
                for (const f of files) {
                    if (!f.type.startsWith('image/')) continue;
                    const imgUrl = URL.createObjectURL(f);
                    const img = new Image();
                    await new Promise((res, rej) => { img.onload = res; img.onerror = rej; img.src = imgUrl; });
                    const fileIdx = sourceFiles.length;
                    sourceFiles.push({ id: fileIdx, name: f.name, size: f.size, file: f, isImage: true, imgUrl, width: img.naturalWidth, height: img.naturalHeight });
                    pages.push({
                        uid: `${fileIdx}_1_${Math.random()}`,
                        fileIdx, pageNum: 1, rotation: 0, selected: true,
                        thumbUrl: imgUrl, isBlank: false, isImage: true, imgUrl,
                    });
                }
            } else {
                const pdfjs = await getPdfJs();
                for (const f of files) {
                    if (!f.name.toLowerCase().endsWith('.pdf') && f.type !== 'application/pdf') continue;
                    const bytes = new Uint8Array(await f.arrayBuffer());
                    const passwordInput = document.getElementById('pdf-unlock-password')?.value || '';
                    let doc;
                    try {
                        doc = await pdfjs.getDocument({ data: bytes.slice(), password: passwordInput || undefined }).promise;
                    } catch (err) {
                        if (mode === 'unlock') {
                            // Allow workspace to open so user can enter password & click Unlock
                            const fileIdx = sourceFiles.length;
                            sourceFiles.push({ id: fileIdx, name: f.name, size: f.size, bytes, pdfJsDoc: null, locked: true });
                            pages.push({ uid: `${fileIdx}_locked`, fileIdx, pageNum: 1, rotation: 0, selected: true, thumbUrl: null, locked: true });
                            continue;
                        }
                        throw new Error(`Could not open ${f.name}: ${err.message || 'Encrypted or invalid PDF.'}`);
                    }

                    const fileIdx = sourceFiles.length;
                    sourceFiles.push({ id: fileIdx, name: f.name, size: f.size, bytes, pdfJsDoc: doc });

                    for (let p = 1; p <= doc.numPages; p++) {
                        let thumbUrl = null;
                        // Render lightweight thumbnails immediately for first 40 pages; lazy-render rest on demand
                        if (p <= 40) {
                            thumbUrl = await renderPdfPageThumb(doc, p, 0.35);
                        }
                        pages.push({
                            uid: `${fileIdx}_${p}_${Math.random()}`,
                            fileIdx, pageNum: p, rotation: 0, selected: true,
                            thumbUrl, isBlank: false, isImage: false,
                        });
                    }
                }
            }

            if (sourceFiles.length === 0) return;

            dropzone?.classList.add('hidden');
            workspace?.classList.remove('hidden');
            renderWorkspace();
            renderToolOptions();

            if (mode === 'pdf_to_text') {
                await runTextExtractionPreview();
            } else if (mode === 'view_info') {
                await runPdfInfoInspection();
            } else if (isEditorMode) {
                pagesStage?.classList.add('hidden');
                editorStage?.classList.remove('hidden');
                await renderEditorPage();
            }
        } catch (err) {
            showStatus('error', err.message || 'Failed to load file.');
        }
    };

    async function renderPdfPageThumb(doc, pageNum, scale = 0.35) {
        const page = await doc.getPage(pageNum);
        const vp = page.getViewport({ scale });
        const canvas = document.createElement('canvas');
        canvas.width = Math.max(1, Math.floor(vp.width));
        canvas.height = Math.max(1, Math.floor(vp.height));
        await page.render({ canvasContext: canvas.getContext('2d'), viewport: vp }).promise;
        return canvas.toDataURL('image/jpeg', 0.72);
    }

    const renderWorkspace = () => {
        const totalBytes = sourceFiles.reduce((s, f) => s + f.size, 0);
        if (fileSummary) {
            fileSummary.textContent = sourceFiles.length === 1
                ? `${sourceFiles[0].name} (${formatBytes(totalBytes)})`
                : `${sourceFiles.length} files (${formatBytes(totalBytes)})`;
        }
        if (pageCountBadge) pageCountBadge.textContent = `${pages.length} page${pages.length === 1 ? '' : 's'}`;
        if (sumOrig) sumOrig.textContent = formatBytes(totalBytes);
        if (sumEst) sumEst.textContent = mode === 'compress' ? 'Depends on level' : 'Ready';

        if (isEditorMode) return;

        pagesGrid.innerHTML = pages.map((pg, idx) => `
            <div draggable="true" data-pg-idx="${idx}" class="pdf-page-card group relative rounded-xl border-2 p-2 bg-slate-50 dark:bg-slate-800/60 transition cursor-grab ${pg.selected ? 'border-[#7C22F5]' : 'border-[#E2E8F0] dark:border-slate-700 opacity-75'}">
                <div class="relative aspect-[3/4] rounded-lg overflow-hidden bg-white dark:bg-slate-900 flex items-center justify-center border border-[#E2E8F0] dark:border-slate-700">
                    ${pg.isBlank
                        ? `<span class="text-xs text-[#64748B]">Blank Page</span>`
                        : (pg.locked
                            ? `<span class="text-xs text-amber-600 font-semibold px-2 text-center">🔒 Password Required</span>`
                            : (pg.thumbUrl
                                ? `<img src="${pg.thumbUrl}" alt="Page ${idx + 1}" class="max-h-full max-w-full object-contain transition-transform" style="transform: rotate(${pg.rotation}deg);">`
                                : `<span class="text-xs text-[#64748B]">Page ${pg.pageNum}</span>`
                            )
                        )
                    }
                    <input type="checkbox" data-sel-idx="${idx}" ${pg.selected ? 'checked' : ''} class="pdf-sel-chk absolute top-2 left-2 h-4 w-4 accent-[#7C22F5]">
                </div>
                <div class="mt-2 flex items-center justify-between text-[11px] font-semibold text-[#101828] dark:text-slate-200">
                    <span>Page ${idx + 1}</span>
                    <div class="flex items-center gap-1">
                        <button type="button" data-rot-idx="${idx}" title="Rotate 90°" class="pdf-rot-btn px-1.5 py-0.5 rounded hover:bg-slate-200 dark:hover:bg-slate-700">↻</button>
                        <button type="button" data-dup-idx="${idx}" title="Duplicate" class="pdf-dup-btn px-1.5 py-0.5 rounded hover:bg-slate-200 dark:hover:bg-slate-700">⧉</button>
                        <button type="button" data-del-idx="${idx}" title="Remove" class="pdf-del-btn px-1.5 py-0.5 rounded text-red-600 hover:bg-red-100">✕</button>
                    </div>
                </div>
            </div>
        `).join('');

        // Drag and drop reordering
        let dragIdx = null;
        pagesGrid.querySelectorAll('.pdf-page-card').forEach((card) => {
            card.addEventListener('dragstart', () => { dragIdx = parseInt(card.getAttribute('data-pg-idx'), 10); });
            card.addEventListener('dragover', (e) => e.preventDefault());
            card.addEventListener('drop', () => {
                const dropIdx = parseInt(card.getAttribute('data-pg-idx'), 10);
                if (dragIdx !== null && dragIdx !== dropIdx) {
                    pushUndo();
                    const [moved] = pages.splice(dragIdx, 1);
                    pages.splice(dropIdx, 0, moved);
                    renderWorkspace();
                }
            });
        });

        pagesGrid.querySelectorAll('.pdf-sel-chk').forEach((chk) => {
            chk.addEventListener('change', () => {
                const i = parseInt(chk.getAttribute('data-sel-idx'), 10);
                pages[i].selected = chk.checked;
                renderWorkspace();
            });
        });
        pagesGrid.querySelectorAll('.pdf-rot-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                pushUndo();
                const i = parseInt(btn.getAttribute('data-rot-idx'), 10);
                pages[i].rotation = (pages[i].rotation + 90) % 360;
                renderWorkspace();
            });
        });
        pagesGrid.querySelectorAll('.pdf-dup-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                pushUndo();
                const i = parseInt(btn.getAttribute('data-dup-idx'), 10);
                pages.splice(i + 1, 0, { ...pages[i], uid: `dup_${Math.random()}` });
                renderWorkspace();
            });
        });
        pagesGrid.querySelectorAll('.pdf-del-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                if (pages.length <= 1) return;
                pushUndo();
                const i = parseInt(btn.getAttribute('data-del-idx'), 10);
                pages.splice(i, 1);
                renderWorkspace();
            });
        });
    };

    const renderToolOptions = () => {
        if (!optionsBox) return;
        if (mode === 'split') {
            optionsBox.innerHTML = `
                <div>
                    <label class="block font-bold mb-1">Split Mode</label>
                    <select id="pdf-split-mode" class="w-full rounded-xl border border-[#E2E8F0] dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2">
                        <option value="ranges">Custom page ranges (e.g. 1-3, 5)</option>
                        <option value="interval">Fixed page interval (every N pages)</option>
                        <option value="selected">Extract selected pages into one PDF</option>
                        <option value="every">Split every page into separate PDFs (ZIP)</option>
                    </select>
                </div>
                <div id="pdf-split-arg-wrap">
                    <label class="block font-bold mb-1">Page Ranges / Interval</label>
                    <input id="pdf-split-arg" type="text" placeholder="1-2, 3-5" value="1-2" class="w-full rounded-xl border border-[#E2E8F0] dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2">
                </div>
            `;
        } else if (mode === 'compress') {
            optionsBox.innerHTML = `
                <div>
                    <label class="block font-bold mb-1">Compression Level</label>
                    <select id="pdf-comp-level" class="w-full rounded-xl border border-[#E2E8F0] dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2">
                        <option value="balanced">Balanced Compression (Recommended)</option>
                        <option value="high">High Compression (Smaller size)</option>
                        <option value="quality">High Quality (Minimal loss)</option>
                    </select>
                </div>
                <label class="inline-flex items-center gap-2"><input id="pdf-comp-strip" type="checkbox" checked class="accent-[#7C22F5]"> Remove metadata &amp; optimize streams</label>
            `;
        } else if (mode === 'resize_pdf') {
            optionsBox.innerHTML = `
                <div>
                    <label class="block font-bold mb-1">Target Page Size</label>
                    <select id="pdf-resize-preset" class="w-full rounded-xl border border-[#E2E8F0] dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2">
                        <option value="a4">A4 (210 × 297 mm)</option>
                        <option value="letter">Letter (8.5 × 11 in)</option>
                        <option value="legal">Legal (8.5 × 14 in)</option>
                        <option value="a3">A3 (297 × 420 mm)</option>
                        <option value="a5">A5 (148 × 210 mm)</option>
                        <option value="custom">Custom Size</option>
                    </select>
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <input id="pdf-rs-w" type="number" value="210" placeholder="W" class="rounded-lg border border-[#E2E8F0] dark:border-slate-700 px-2 py-1.5">
                    <input id="pdf-rs-h" type="number" value="297" placeholder="H" class="rounded-lg border border-[#E2E8F0] dark:border-slate-700 px-2 py-1.5">
                    <select id="pdf-rs-unit" class="rounded-lg border border-[#E2E8F0] dark:border-slate-700 px-2 py-1.5"><option value="mm">mm</option><option value="cm">cm</option><option value="in">in</option><option value="px">px</option></select>
                </div>
            `;
        } else if (mode === 'image_to_pdf') {
            optionsBox.innerHTML = `
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block font-bold mb-1">Page Size</label>
                        <select id="pdf-i2p-size" class="w-full rounded-xl border border-[#E2E8F0] dark:border-slate-700 bg-white dark:bg-slate-800 px-2.5 py-2">
                            <option value="a4">A4</option>
                            <option value="letter">Letter</option>
                            <option value="legal">Legal</option>
                            <option value="a3">A3</option>
                            <option value="a5">A5</option>
                            <option value="original">Original Image</option>
                            <option value="custom">Custom</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold mb-1">Orientation</label>
                        <select id="pdf-i2p-orient" class="w-full rounded-xl border border-[#E2E8F0] dark:border-slate-700 bg-white dark:bg-slate-800 px-2.5 py-2">
                            <option value="auto">Automatic</option>
                            <option value="portrait">Portrait</option>
                            <option value="landscape">Landscape</option>
                        </select>
                    </div>
                </div>
                <div id="pdf-i2p-custom-wrap" class="hidden grid grid-cols-3 gap-2">
                    <input id="pdf-i2p-cw" type="number" value="210" class="rounded-lg border border-[#E2E8F0] px-2 py-1.5">
                    <input id="pdf-i2p-ch" type="number" value="297" class="rounded-lg border border-[#E2E8F0] px-2 py-1.5">
                    <select id="pdf-i2p-unit" class="rounded-lg border border-[#E2E8F0] px-2 py-1.5"><option value="mm">mm</option><option value="cm">cm</option><option value="in">in</option><option value="px">px</option></select>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block font-bold mb-1">Margin</label>
                        <select id="pdf-i2p-margin" class="w-full rounded-xl border border-[#E2E8F0] dark:border-slate-700 bg-white dark:bg-slate-800 px-2.5 py-2">
                            <option value="0">No margin</option>
                            <option value="20" selected>Small (20pt)</option>
                            <option value="48">Large (48pt)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold mb-1">Fit Mode</label>
                        <select id="pdf-i2p-fit" class="w-full rounded-xl border border-[#E2E8F0] dark:border-slate-700 bg-white dark:bg-slate-800 px-2.5 py-2">
                            <option value="fit">Fit to page</option>
                            <option value="fill">Fill page</option>
                        </select>
                    </div>
                </div>
                <label class="inline-flex items-center gap-2"><input id="pdf-i2p-separate" type="checkbox" class="accent-[#7C22F5]"> Save separate PDF per image (ZIP)</label>
            `;
            document.getElementById('pdf-i2p-size')?.addEventListener('change', (e) => {
                document.getElementById('pdf-i2p-custom-wrap')?.classList.toggle('hidden', e.target.value !== 'custom');
            });
        } else if (mode === 'pdf_to_image') {
            optionsBox.innerHTML = `
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block font-bold mb-1">Format</label>
                        <select id="pdf-p2i-fmt" class="w-full rounded-xl border border-[#E2E8F0] dark:border-slate-700 bg-white dark:bg-slate-800 px-2.5 py-2">
                            <option value="jpg" ${defaultImgFmt === 'jpg' ? 'selected' : ''}>JPG</option>
                            <option value="png" ${defaultImgFmt === 'png' ? 'selected' : ''}>PNG</option>
                            <option value="webp" ${defaultImgFmt === 'webp' ? 'selected' : ''}>WEBP</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold mb-1">Resolution (DPI)</label>
                        <select id="pdf-p2i-dpi" class="w-full rounded-xl border border-[#E2E8F0] dark:border-slate-700 bg-white dark:bg-slate-800 px-2.5 py-2">
                            <option value="72">72 DPI</option>
                            <option value="96">96 DPI</option>
                            <option value="150" selected>150 DPI</option>
                            <option value="300">300 DPI</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block font-bold mb-1">Image Quality (1-100%)</label>
                    <input id="pdf-p2i-qual" type="range" min="20" max="100" value="90" class="w-full accent-[#7C22F5]">
                </div>
            `;
        } else if (mode === 'watermark') {
            optionsBox.innerHTML = `
                <input id="pdf-wm-text" type="text" value="CONFIDENTIAL" placeholder="Watermark text" class="w-full rounded-xl border border-[#E2E8F0] dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2 font-semibold">
                <div class="grid grid-cols-2 gap-2">
                    <div><label class="block mb-1">Font Size</label><input id="pdf-wm-size" type="number" value="44" min="10" max="120" class="w-full rounded-lg border border-[#E2E8F0] px-2 py-1.5"></div>
                    <div><label class="block mb-1">Color</label><input id="pdf-wm-color" type="color" value="#7C22F5" class="h-8 w-full rounded border border-[#E2E8F0]"></div>
                    <div><label class="block mb-1">Opacity %</label><input id="pdf-wm-op" type="number" value="35" min="5" max="100" class="w-full rounded-lg border border-[#E2E8F0] px-2 py-1.5"></div>
                    <div><label class="block mb-1">Rotation °</label><input id="pdf-wm-rot" type="number" value="45" min="-180" max="180" class="w-full rounded-lg border border-[#E2E8F0] px-2 py-1.5"></div>
                </div>
                <select id="pdf-wm-pos" class="w-full rounded-xl border border-[#E2E8F0] dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2">
                    <option value="center">Center</option>
                    <option value="tl">Top Left</option>
                    <option value="tr">Top Right</option>
                    <option value="bl">Bottom Left</option>
                    <option value="br">Bottom Right</option>
                </select>
                <input id="pdf-wm-range" type="text" placeholder="Page range (blank = all)" class="w-full rounded-xl border border-[#E2E8F0] dark:border-slate-700 px-3 py-2">
            `;
        } else if (mode === 'page_numbers') {
            optionsBox.innerHTML = `
                <div class="grid grid-cols-2 gap-2">
                    <div><label class="block mb-1">Start Number</label><input id="pdf-pn-start" type="number" value="1" min="1" class="w-full rounded-lg border border-[#E2E8F0] px-2 py-1.5"></div>
                    <div><label class="block mb-1">Font Size</label><input id="pdf-pn-size" type="number" value="12" min="8" max="36" class="w-full rounded-lg border border-[#E2E8F0] px-2 py-1.5"></div>
                </div>
                <select id="pdf-pn-fmt" class="w-full rounded-xl border border-[#E2E8F0] dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2">
                    <option value="n">1, 2, 3...</option>
                    <option value="n_of_total">1 / N</option>
                    <option value="page_n">Page 1</option>
                </select>
                <select id="pdf-pn-pos" class="w-full rounded-xl border border-[#E2E8F0] dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2">
                    <option value="bc">Bottom Center</option>
                    <option value="br">Bottom Right</option>
                    <option value="bl">Bottom Left</option>
                    <option value="tc">Top Center</option>
                </select>
                <input id="pdf-pn-range" type="text" placeholder="Page range (blank = all)" class="w-full rounded-xl border border-[#E2E8F0] dark:border-slate-700 px-3 py-2">
            `;
        } else if (mode === 'unlock') {
            optionsBox.innerHTML = `
                <label class="block font-bold mb-1">Authorized PDF Password</label>
                <input id="pdf-unlock-password" type="password" placeholder="Enter PDF password" class="w-full rounded-xl border border-[#E2E8F0] dark:border-slate-700 bg-white dark:bg-slate-800 px-3 py-2">
                <p class="text-[11px] text-[#64748B]">Only unlocks documents when you provide the authorized password.</p>
            `;
        } else if (mode === 'rotate') {
            optionsBox.innerHTML = `
                <div class="flex gap-2">
                    <button type="button" id="pdf-rot-all-90" class="flex-1 py-2 rounded-xl border border-[#E2E8F0] font-semibold">Rotate All +90°</button>
                    <button type="button" id="pdf-rot-all-180" class="flex-1 py-2 rounded-xl border border-[#E2E8F0] font-semibold">180°</button>
                </div>
            `;
            document.getElementById('pdf-rot-all-90')?.addEventListener('click', () => { pages.forEach((p) => { p.rotation = (p.rotation + 90) % 360; }); renderWorkspace(); });
            document.getElementById('pdf-rot-all-180')?.addEventListener('click', () => { pages.forEach((p) => { p.rotation = (p.rotation + 180) % 360; }); renderWorkspace(); });
        } else {
            optionsBox.innerHTML = `<p class="text-[#64748B]">Configure pages on the left, then click the button below to process and download automatically.</p>`;
        }
    };

    // Editor / Crop / Redact Canvas Renderer
    async function renderEditorPage() {
        const pg = pages[edPageIdx];
        if (!pg || !edBgCanvas || !edDrawCanvas) return;
        const sf = sourceFiles[pg.fileIdx];
        if (!sf?.pdfJsDoc) return;

        const page = await sf.pdfJsDoc.getPage(pg.pageNum);
        const vp = page.getViewport({ scale: 1.35 * zoomScale });
        edBgCanvas.width = vp.width;
        edBgCanvas.height = vp.height;
        edDrawCanvas.width = vp.width;
        edDrawCanvas.height = vp.height;
        await page.render({ canvasContext: edBgCanvas.getContext('2d'), viewport: vp }).promise;

        document.getElementById('pdf-ed-page-lbl').textContent = `${edPageIdx + 1} / ${pages.length}`;
        redrawEditorAnnotations();
    }

    function redrawEditorAnnotations() {
        if (!edDrawCanvas) return;
        const ctx = edDrawCanvas.getContext('2d');
        ctx.clearRect(0, 0, edDrawCanvas.width, edDrawCanvas.height);
        const list = edAnnotations[edPageIdx] || [];
        for (const a of list) {
            ctx.save();
            if (a.type === 'redact') {
                ctx.fillStyle = '#000000';
                ctx.fillRect(a.x, a.y, a.w, a.h);
            } else if (a.type === 'highlight') {
                ctx.fillStyle = 'rgba(250, 204, 21, 0.42)';
                ctx.fillRect(a.x, a.y, a.w, a.h);
            } else if (a.type === 'rect') {
                ctx.strokeStyle = a.color || '#7C22F5';
                ctx.lineWidth = 2.5;
                ctx.strokeRect(a.x, a.y, a.w, a.h);
            } else if (a.type === 'circle') {
                ctx.strokeStyle = a.color || '#7C22F5';
                ctx.lineWidth = 2.5;
                ctx.beginPath();
                ctx.ellipse(a.x + a.w / 2, a.y + a.h / 2, Math.abs(a.w / 2), Math.abs(a.h / 2), 0, 0, Math.PI * 2);
                ctx.stroke();
            } else if (a.type === 'arrow') {
                ctx.strokeStyle = a.color || '#7C22F5';
                ctx.lineWidth = 2.5;
                ctx.beginPath();
                ctx.moveTo(a.x, a.y);
                ctx.lineTo(a.x + a.w, a.y + a.h);
                ctx.stroke();
            } else if (a.type === 'draw' || a.type === 'sign') {
                ctx.strokeStyle = a.color || '#101828';
                ctx.lineWidth = 2.5;
                ctx.lineCap = 'round';
                ctx.beginPath();
                (a.points || []).forEach(([px, py], i) => { if (i === 0) ctx.moveTo(px, py); else ctx.lineTo(px, py); });
                ctx.stroke();
            } else if (a.type === 'text') {
                ctx.fillStyle = a.color || '#101828';
                ctx.font = `bold ${a.size || 18}px Inter, sans-serif`;
                ctx.fillText(a.text || '', a.x, a.y);
            } else if (a.type === 'image' && a.imgEl) {
                ctx.drawImage(a.imgEl, a.x, a.y, a.w, a.h);
            }
            ctx.restore();
        }
    }

    if (edDrawCanvas) {
        let drawing = false; let sx = 0; let sy = 0; let currentPts = [];
        edDrawCanvas.addEventListener('mousedown', (e) => {
            const rect = edDrawCanvas.getBoundingClientRect();
            sx = e.clientX - rect.left;
            sy = e.clientY - rect.top;
            if (edTool === 'text') {
                const txt = prompt('Enter text to add on PDF:');
                if (txt) {
                    edAnnotations[edPageIdx] = edAnnotations[edPageIdx] || [];
                    edAnnotations[edPageIdx].push({ type: 'text', x: sx, y: sy, text: txt, color: '#101828', size: 18 });
                    redrawEditorAnnotations();
                }
                return;
            }
            if (edTool === 'image') {
                const tmp = document.createElement('input');
                tmp.type = 'file'; tmp.accept = 'image/*';
                tmp.onchange = () => {
                    const f = tmp.files?.[0];
                    if (!f) return;
                    const reader = new FileReader();
                    reader.onload = () => {
                        const imgEl = new Image();
                        imgEl.onload = () => {
                            edAnnotations[edPageIdx] = edAnnotations[edPageIdx] || [];
                            edAnnotations[edPageIdx].push({ type: 'image', x: sx, y: sy, w: 140, h: 140 * (imgEl.naturalHeight / imgEl.naturalWidth), dataUrl: reader.result, imgEl });
                            redrawEditorAnnotations();
                        };
                        imgEl.src = reader.result;
                    };
                    reader.readAsDataURL(f);
                };
                tmp.click();
                return;
            }
            drawing = true;
            currentPts = [[sx, sy]];
        });
        edDrawCanvas.addEventListener('mousemove', (e) => {
            if (!drawing) return;
            const rect = edDrawCanvas.getBoundingClientRect();
            const cx = e.clientX - rect.left;
            const cy = e.clientY - rect.top;
            if (edTool === 'draw' || edTool === 'sign') {
                currentPts.push([cx, cy]);
                const list = edAnnotations[edPageIdx] || [];
                const previewList = [...list, { type: edTool, points: currentPts, color: '#101828' }];
                edAnnotations[edPageIdx] = previewList;
                redrawEditorAnnotations();
                edAnnotations[edPageIdx] = list;
            }
        });
        edDrawCanvas.addEventListener('mouseup', (e) => {
            if (!drawing) return;
            drawing = false;
            const rect = edDrawCanvas.getBoundingClientRect();
            const ex = e.clientX - rect.left;
            const ey = e.clientY - rect.top;
            edAnnotations[edPageIdx] = edAnnotations[edPageIdx] || [];
            if (edTool === 'draw' || edTool === 'sign') {
                edAnnotations[edPageIdx].push({ type: edTool, points: currentPts, color: '#101828' });
            } else if (['rect', 'circle', 'highlight', 'arrow', 'redact'].includes(edTool)) {
                edAnnotations[edPageIdx].push({ type: edTool, x: Math.min(sx, ex), y: Math.min(sy, ey), w: Math.abs(ex - sx), h: Math.abs(ey - sy), color: '#7C22F5' });
            }
            redrawEditorAnnotations();
        });
    }

    document.querySelectorAll('.pdf-ed-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            edTool = btn.getAttribute('data-ed-tool');
            document.querySelectorAll('.pdf-ed-btn').forEach((b) => {
                const act = b.getAttribute('data-ed-tool') === edTool;
                b.className = `pdf-ed-btn px-3 py-1.5 rounded-xl font-semibold ${act ? 'bg-[#7C22F5] text-white' : 'border border-[#E2E8F0] dark:border-slate-700'}`;
            });
        });
    });

    document.getElementById('pdf-ed-prev')?.addEventListener('click', () => { if (edPageIdx > 0) { edPageIdx--; renderEditorPage(); } });
    document.getElementById('pdf-ed-next')?.addEventListener('click', () => { if (edPageIdx < pages.length - 1) { edPageIdx++; renderEditorPage(); } });
    document.getElementById('pdf-ed-undo')?.addEventListener('click', () => {
        if ((edAnnotations[edPageIdx] || []).length) { edAnnotations[edPageIdx].pop(); redrawEditorAnnotations(); }
    });

    async function runTextExtractionPreview() {
        textOutWrap?.classList.remove('hidden');
        let fullText = '';
        for (let i = 0; i < pages.length; i++) {
            const pg = pages[i];
            const sf = sourceFiles[pg.fileIdx];
            if (!sf?.pdfJsDoc) continue;
            const page = await sf.pdfJsDoc.getPage(pg.pageNum);
            const tc = await page.getTextContent();
            fullText += `--- Page ${i + 1} ---\n` + tc.items.map((it) => it.str).join(' ') + '\n\n';
        }
        if (textOutArea) textOutArea.value = fullText.trim();
    }

    async function runPdfInfoInspection() {
        infoOutWrap?.classList.remove('hidden');
        const sf = sourceFiles[0];
        if (!sf?.pdfJsDoc || !infoTable) return;
        const meta = await sf.pdfJsDoc.getMetadata().catch(() => ({ info: {} }));
        const info = meta?.info || {};
        const p1 = await sf.pdfJsDoc.getPage(1);
        const vp = p1.getViewport({ scale: 1 });
        const rows = [
            ['Filename', sf.name],
            ['File Size', formatBytes(sf.size)],
            ['Page Count', String(sf.pdfJsDoc.numPages)],
            ['Page 1 Size', `${Math.round(vp.width)} × ${Math.round(vp.height)} pt`],
            ['Title', info.Title || '—'],
            ['Author', info.Author || '—'],
            ['Creator', info.Creator || '—'],
            ['Producer', info.Producer || '—'],
        ];
        infoTable.innerHTML = rows.map(([k, v]) => `<div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800"><div class="text-[11px] text-[#64748B]">${k}</div><div class="font-bold truncate">${v}</div></div>`).join('');
    }

    // Event bindings
    chooseBtn?.addEventListener('click', () => fileInput?.click());
    addMoreBtn?.addEventListener('click', () => fileInput?.click());
    fileInput?.addEventListener('change', () => loadFiles(fileInput.files));
    dropzone?.addEventListener('dragover', (e) => {
        e.preventDefault();
        dropzone.classList.add('bg-[#7C22F5]/5', 'ring-2', 'ring-[#7C22F5]/30');
    });
    dropzone?.addEventListener('dragleave', () => {
        dropzone.classList.remove('bg-[#7C22F5]/5', 'ring-2', 'ring-[#7C22F5]/30');
    });
    dropzone?.addEventListener('drop', (e) => {
        e.preventDefault();
        dropzone.classList.remove('bg-[#7C22F5]/5', 'ring-2', 'ring-[#7C22F5]/30');
        loadFiles(e.dataTransfer?.files);
    });

    clearBtn?.addEventListener('click', () => {
        sourceFiles = []; pages = []; edAnnotations = {};
        fileInput.value = '';
        workspace?.classList.add('hidden');
        dropzone?.classList.remove('hidden');
    });

    document.getElementById('pdf-insert-blank-btn')?.addEventListener('click', () => {
        pushUndo();
        pages.push({ uid: `blank_${Math.random()}`, fileIdx: 0, pageNum: 1, rotation: 0, selected: true, isBlank: true });
        renderWorkspace();
    });
    document.getElementById('pdf-reverse-btn')?.addEventListener('click', () => {
        pushUndo(); pages.reverse(); renderWorkspace();
    });
    document.getElementById('pdf-undo-btn')?.addEventListener('click', () => {
        if (!undoStack.length) return;
        redoStack.push(JSON.stringify(pages.map((p) => ({ ...p, thumbUrl: null }))));
        pages = JSON.parse(undoStack.pop());
        renderWorkspace();
    });
    document.getElementById('pdf-redo-btn')?.addEventListener('click', () => {
        if (!redoStack.length) return;
        undoStack.push(JSON.stringify(pages.map((p) => ({ ...p, thumbUrl: null }))));
        pages = JSON.parse(redoStack.pop());
        renderWorkspace();
    });
    document.getElementById('pdf-view-grid')?.addEventListener('click', () => { pagesGrid.className = 'grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4'; });
    document.getElementById('pdf-view-list')?.addEventListener('click', () => { pagesGrid.className = 'grid grid-cols-1 gap-3'; });
    document.getElementById('pdf-zoom-in')?.addEventListener('click', () => { zoomScale = Math.min(2, zoomScale + 0.2); if (isEditorMode) renderEditorPage(); });
    document.getElementById('pdf-zoom-out')?.addEventListener('click', () => { zoomScale = Math.max(0.6, zoomScale - 0.2); if (isEditorMode) renderEditorPage(); });
    document.getElementById('pdf-fullscreen-btn')?.addEventListener('click', () => { (isEditorMode ? editorStage : pagesStage)?.requestFullscreen?.(); });

    // Primary Single-Click Processing & Automatic Download
    processBtn?.addEventListener('click', async () => {
        if (isProcessing || !sourceFiles.length) return;
        isProcessing = true;
        processBtn.disabled = true;
        statusBox?.classList.add('hidden');
        const origText = processBtnText.textContent;
        processBtnText.textContent = 'Processing...';

        try {
            const { PDFDocument, rgb, degrees, StandardFonts, PageSizes } = await getPdfLib();
            const baseName = (sourceFiles[0].name.replace(/\.[^.]+$/, '') || 'document');

            if (mode === 'pdf_to_text') {
                const blob = new Blob([textOutArea?.value || ''], { type: 'text/plain;charset=utf-8' });
                triggerBlobDownloadAndRevoke(blob, `${baseName}.txt`);
            } else if (mode === 'pdf_to_image') {
                const fmt = document.getElementById('pdf-p2i-fmt')?.value || 'jpg';
                const dpi = parseInt(document.getElementById('pdf-p2i-dpi')?.value || '150', 10);
                const qual = (parseInt(document.getElementById('pdf-p2i-qual')?.value || '90', 10)) / 100;
                const scale = dpi / 72;
                const selectedPages = pages.filter((p) => p.selected);
                const mime = fmt === 'png' ? 'image/png' : (fmt === 'webp' ? 'image/webp' : 'image/jpeg');

                if (selectedPages.length === 1) {
                    const pg = selectedPages[0];
                    const page = await sourceFiles[pg.fileIdx].pdfJsDoc.getPage(pg.pageNum);
                    const vp = page.getViewport({ scale });
                    const c = document.createElement('canvas');
                    c.width = vp.width; c.height = vp.height;
                    await page.render({ canvasContext: c.getContext('2d'), viewport: vp }).promise;
                    const blob = await new Promise((r) => c.toBlob(r, mime, qual));
                    triggerBlobDownloadAndRevoke(blob, `${baseName}_page_${pg.pageNum}.${fmt}`);
                } else {
                    const JSZip = await getJsZip();
                    const zip = new JSZip();
                    for (let i = 0; i < selectedPages.length; i++) {
                        processBtnText.textContent = `Rendering ${i + 1}/${selectedPages.length}...`;
                        const pg = selectedPages[i];
                        const page = await sourceFiles[pg.fileIdx].pdfJsDoc.getPage(pg.pageNum);
                        const vp = page.getViewport({ scale });
                        const c = document.createElement('canvas');
                        c.width = vp.width; c.height = vp.height;
                        await page.render({ canvasContext: c.getContext('2d'), viewport: vp }).promise;
                        const blob = await new Promise((r) => c.toBlob(r, mime, qual));
                        zip.file(`${baseName}_page_${String(i + 1).padStart(2, '0')}.${fmt}`, blob);
                    }
                    const zipBlob = await zip.generateAsync({ type: 'blob' });
                    triggerBlobDownloadAndRevoke(zipBlob, `${baseName}_images.zip`);
                }
            } else if (mode === 'image_to_pdf') {
                const sizeKey = document.getElementById('pdf-i2p-size')?.value || 'a4';
                const orient = document.getElementById('pdf-i2p-orient')?.value || 'auto';
                const margin = parseInt(document.getElementById('pdf-i2p-margin')?.value || '20', 10);
                const fit = document.getElementById('pdf-i2p-fit')?.value || 'fit';
                const separate = document.getElementById('pdf-i2p-separate')?.checked;
                const sizeMap = { a3: PageSizes.A3, a4: PageSizes.A4, a5: PageSizes.A5, letter: PageSizes.Letter, legal: PageSizes.Legal };

                const addImagePage = async (pdfDoc, sf) => {
                    const imgBytes = await sf.file.arrayBuffer();
                    let embedded;
                    if (sf.file.type === 'image/png') embedded = await pdfDoc.embedPng(imgBytes);
                    else if (sf.file.type === 'image/jpeg') embedded = await pdfDoc.embedJpg(imgBytes);
                    else {
                        // Convert WEBP/AVIF to PNG via canvas for pdf-lib embedding
                        const c = document.createElement('canvas');
                        c.width = sf.width; c.height = sf.height;
                        const img = new Image(); img.src = sf.imgUrl;
                        await new Promise((r) => { img.onload = r; if (img.complete) r(); });
                        c.getContext('2d').drawImage(img, 0, 0);
                        const pngBytes = await (await new Promise((r) => c.toBlob(r, 'image/png'))).arrayBuffer();
                        embedded = await pdfDoc.embedPng(pngBytes);
                    }

                    let pw, ph;
                    if (sizeKey === 'original') { pw = sf.width * 0.75; ph = sf.height * 0.75; }
                    else if (sizeKey === 'custom') {
                        const cw = parseFloat(document.getElementById('pdf-i2p-cw')?.value || '210');
                        const ch = parseFloat(document.getElementById('pdf-i2p-ch')?.value || '297');
                        const unit = document.getElementById('pdf-i2p-unit')?.value || 'mm';
                        const mult = unit === 'in' ? 72 : (unit === 'cm' ? 28.3465 : (unit === 'mm' ? 2.83465 : 0.75));
                        pw = cw * mult; ph = ch * mult;
                    } else {
                        [pw, ph] = sizeMap[sizeKey] || PageSizes.A4;
                    }

                    if (orient === 'landscape' || (orient === 'auto' && sf.width > sf.height && pw < ph)) {
                        [pw, ph] = [ph, pw];
                    } else if (orient === 'portrait' && pw > ph) {
                        [pw, ph] = [ph, pw];
                    }

                    const page = pdfDoc.addPage([pw, ph]);
                    const aw = Math.max(10, pw - margin * 2);
                    const ah = Math.max(10, ph - margin * 2);
                    const sc = fit === 'fill' ? Math.max(aw / embedded.width, ah / embedded.height) : Math.min(aw / embedded.width, ah / embedded.height);
                    const dw = embedded.width * sc; const dh = embedded.height * sc;
                    page.drawImage(embedded, { x: (pw - dw) / 2, y: (ph - dh) / 2, width: dw, height: dh });
                };

                if (separate && pages.length > 1) {
                    const JSZip = await getJsZip();
                    const zip = new JSZip();
                    for (let i = 0; i < pages.length; i++) {
                        const d = await PDFDocument.create();
                        await addImagePage(d, sourceFiles[pages[i].fileIdx]);
                        zip.file(`${sourceFiles[pages[i].fileIdx].name.replace(/\.[^.]+$/, '')}.pdf`, await d.save());
                    }
                    triggerBlobDownloadAndRevoke(await zip.generateAsync({ type: 'blob' }), 'converted_pdfs.zip');
                } else {
                    const outDoc = await PDFDocument.create();
                    for (const pg of pages) await addImagePage(outDoc, sourceFiles[pg.fileIdx]);
                    const bytes = await outDoc.save();
                    triggerBlobDownloadAndRevoke(new Blob([bytes], { type: 'application/pdf' }), `${baseName}.pdf`);
                }
            } else if (mode === 'split') {
                const splitMode = document.getElementById('pdf-split-mode')?.value || 'ranges';
                const arg = document.getElementById('pdf-split-arg')?.value || '1';
                const srcDoc = await PDFDocument.load(sourceFiles[0].bytes);
                const total = srcDoc.getPageCount();

                if (splitMode === 'selected' || splitMode === 'ranges') {
                    const nums = splitMode === 'selected'
                        ? pages.filter((p) => p.selected).map((p) => p.pageNum)
                        : parsePageRanges(arg, total);
                    const outDoc = await PDFDocument.create();
                    const copied = await outDoc.copyPages(srcDoc, nums.map((n) => n - 1));
                    copied.forEach((p) => outDoc.addPage(p));
                    const bytes = await outDoc.save();
                    triggerBlobDownloadAndRevoke(new Blob([bytes], { type: 'application/pdf' }), `${baseName}_split.pdf`);
                } else {
                    const JSZip = await getJsZip();
                    const zip = new JSZip();
                    const step = splitMode === 'every' ? 1 : Math.max(1, parseInt(arg, 10) || 1);
                    let part = 1;
                    for (let i = 0; i < total; i += step) {
                        const d = await PDFDocument.create();
                        const indices = [];
                        for (let k = i; k < Math.min(i + step, total); k++) indices.push(k);
                        const copied = await d.copyPages(srcDoc, indices);
                        copied.forEach((p) => d.addPage(p));
                        zip.file(`${baseName}_part_${part++}.pdf`, await d.save());
                    }
                    triggerBlobDownloadAndRevoke(await zip.generateAsync({ type: 'blob' }), `${baseName}_split.zip`);
                }
            } else if (mode === 'compress') {
                const level = document.getElementById('pdf-comp-level')?.value || 'balanced';
                const cfg = level === 'high' ? { scale: 1.0, q: 0.52 } : (level === 'quality' ? { scale: 1.7, q: 0.88 } : { scale: 1.35, q: 0.72 });
                const outDoc = await PDFDocument.create();
                const pdfJsDoc = sourceFiles[0].pdfJsDoc;
                for (let i = 1; i <= pdfJsDoc.numPages; i++) {
                    processBtnText.textContent = `Compressing ${i}/${pdfJsDoc.numPages}...`;
                    const page = await pdfJsDoc.getPage(i);
                    const vp1 = page.getViewport({ scale: 1 });
                    const vp = page.getViewport({ scale: cfg.scale });
                    const c = document.createElement('canvas');
                    c.width = vp.width; c.height = vp.height;
                    await page.render({ canvasContext: c.getContext('2d'), viewport: vp }).promise;
                    const jpgBlob = await new Promise((r) => c.toBlob(r, 'image/jpeg', cfg.q));
                    const emb = await outDoc.embedJpg(await jpgBlob.arrayBuffer());
                    const outPage = outDoc.addPage([vp1.width, vp1.height]);
                    outPage.drawImage(emb, { x: 0, y: 0, width: vp1.width, height: vp1.height });
                }
                const bytes = await outDoc.save({ useObjectStreams: true });
                if (sumEst) sumEst.textContent = formatBytes(bytes.byteLength);
                triggerBlobDownloadAndRevoke(new Blob([bytes], { type: 'application/pdf' }), `${baseName}_compressed.pdf`);
            } else if (mode === 'unlock') {
                const pwd = document.getElementById('pdf-unlock-password')?.value || '';
                const pdfjs = await getPdfJs();
                const doc = await pdfjs.getDocument({ data: sourceFiles[0].bytes.slice(), password: pwd }).promise;
                const outDoc = await PDFDocument.create();
                for (let i = 1; i <= doc.numPages; i++) {
                    const page = await doc.getPage(i);
                    const vp1 = page.getViewport({ scale: 1 });
                    const vp = page.getViewport({ scale: 2 });
                    const c = document.createElement('canvas');
                    c.width = vp.width; c.height = vp.height;
                    await page.render({ canvasContext: c.getContext('2d'), viewport: vp }).promise;
                    const pngBlob = await new Promise((r) => c.toBlob(r, 'image/png'));
                    const emb = await outDoc.embedPng(await pngBlob.arrayBuffer());
                    outDoc.addPage([vp1.width, vp1.height]).drawImage(emb, { x: 0, y: 0, width: vp1.width, height: vp1.height });
                }
                triggerBlobDownloadAndRevoke(new Blob([await outDoc.save()], { type: 'application/pdf' }), `${baseName}_unlocked.pdf`);
            } else if (mode === 'redact') {
                const outDoc = await PDFDocument.create();
                const pdfJsDoc = sourceFiles[0].pdfJsDoc;
                for (let i = 0; i < pages.length; i++) {
                    const page = await pdfJsDoc.getPage(pages[i].pageNum);
                    const vp1 = page.getViewport({ scale: 1 });
                    const vp = page.getViewport({ scale: 2 });
                    const c = document.createElement('canvas');
                    c.width = vp.width; c.height = vp.height;
                    const ctx = c.getContext('2d');
                    await page.render({ canvasContext: ctx, viewport: vp }).promise;
                    // Burn permanent black redactions into pixels so text cannot be extracted
                    const scaleRatio = vp.width / (edBgCanvas?.width || vp.width);
                    for (const a of (edAnnotations[i] || [])) {
                        if (a.type === 'redact') {
                            ctx.fillStyle = '#000000';
                            ctx.fillRect(a.x * scaleRatio, a.y * scaleRatio, a.w * scaleRatio, a.h * scaleRatio);
                        }
                    }
                    const pngBlob = await new Promise((r) => c.toBlob(r, 'image/png'));
                    const emb = await outDoc.embedPng(await pngBlob.arrayBuffer());
                    outDoc.addPage([vp1.width, vp1.height]).drawImage(emb, { x: 0, y: 0, width: vp1.width, height: vp1.height });
                }
                triggerBlobDownloadAndRevoke(new Blob([await outDoc.save()], { type: 'application/pdf' }), `${baseName}_redacted.pdf`);
            } else {
                // Shared pdf-lib pipeline for merge, organize, remove_pages, extract_pages, rotate, duplicate_pages, reverse_order, resize_pdf, flatten, watermark, page_numbers, remove_metadata, editor, crop
                const loadedDocs = [];
                for (const sf of sourceFiles) loadedDocs.push(await PDFDocument.load(sf.bytes));

                const outDoc = await PDFDocument.create();
                const activePages = (mode === 'remove_pages')
                    ? pages.filter((p) => !p.selected)
                    : (mode === 'extract_pages' ? pages.filter((p) => p.selected) : pages);

                for (let i = 0; i < activePages.length; i++) {
                    const pg = activePages[i];
                    if (pg.isBlank) {
                        outDoc.addPage(PageSizes.A4);
                        continue;
                    }
                    const [copied] = await outDoc.copyPages(loadedDocs[pg.fileIdx], [pg.pageNum - 1]);
                    if (pg.rotation) {
                        const cur = copied.getRotation().angle;
                        copied.setRotation(degrees((cur + pg.rotation) % 360));
                    }
                    outDoc.addPage(copied);
                }

                if (mode === 'resize_pdf') {
                    const preset = document.getElementById('pdf-resize-preset')?.value || 'a4';
                    const sizeMap = { a3: PageSizes.A3, a4: PageSizes.A4, a5: PageSizes.A5, letter: PageSizes.Letter, legal: PageSizes.Legal };
                    let [tw, th] = sizeMap[preset] || PageSizes.A4;
                    if (preset === 'custom') {
                        const w = parseFloat(document.getElementById('pdf-rs-w')?.value || '210');
                        const h = parseFloat(document.getElementById('pdf-rs-h')?.value || '297');
                        const u = document.getElementById('pdf-rs-unit')?.value || 'mm';
                        const m = u === 'in' ? 72 : (u === 'cm' ? 28.3465 : (u === 'mm' ? 2.83465 : 0.75));
                        tw = w * m; th = h * m;
                    }
                    outDoc.getPages().forEach((p) => {
                        const { width, height } = p.getSize();
                        p.scaleContent(tw / width, th / height);
                        p.setSize(tw, th);
                    });
                } else if (mode === 'flatten') {
                    try { outDoc.getForm().flatten(); } catch {}
                } else if (mode === 'remove_metadata') {
                    outDoc.setTitle(''); outDoc.setAuthor(''); outDoc.setSubject('');
                    outDoc.setKeywords([]); outDoc.setProducer(''); outDoc.setCreator('');
                } else if (mode === 'watermark') {
                    const font = await outDoc.embedFont(StandardFonts.HelveticaBold);
                    const text = document.getElementById('pdf-wm-text')?.value || 'CONFIDENTIAL';
                    const size = parseInt(document.getElementById('pdf-wm-size')?.value || '44', 10);
                    const op = (parseInt(document.getElementById('pdf-wm-op')?.value || '35', 10)) / 100;
                    const rot = parseInt(document.getElementById('pdf-wm-rot')?.value || '45', 10);
                    const pos = document.getElementById('pdf-wm-pos')?.value || 'center';
                    const col = hexToRgbNorm(document.getElementById('pdf-wm-color')?.value);
                    const targetPages = parsePageRanges(document.getElementById('pdf-wm-range')?.value, outDoc.getPageCount());
                    for (const pNum of targetPages) {
                        const p = outDoc.getPage(pNum - 1);
                        const { width, height } = p.getSize();
                        const tw = font.widthOfTextAtSize(text, size);
                        let x = (width - tw) / 2; let y = height / 2;
                        if (pos === 'tl') { x = 36; y = height - size - 36; }
                        else if (pos === 'tr') { x = width - tw - 36; y = height - size - 36; }
                        else if (pos === 'bl') { x = 36; y = 36; }
                        else if (pos === 'br') { x = width - tw - 36; y = 36; }
                        p.drawText(text, { x, y, size, font, color: rgb(col.r, col.g, col.b), opacity: op, rotate: degrees(rot) });
                    }
                } else if (mode === 'page_numbers') {
                    const font = await outDoc.embedFont(StandardFonts.Helvetica);
                    const start = parseInt(document.getElementById('pdf-pn-start')?.value || '1', 10);
                    const size = parseInt(document.getElementById('pdf-pn-size')?.value || '12', 10);
                    const fmt = document.getElementById('pdf-pn-fmt')?.value || 'n';
                    const pos = document.getElementById('pdf-pn-pos')?.value || 'bc';
                    const total = outDoc.getPageCount();
                    const targetPages = parsePageRanges(document.getElementById('pdf-pn-range')?.value, total);
                    targetPages.forEach((pNum, idx) => {
                        const p = outDoc.getPage(pNum - 1);
                        const { width, height } = p.getSize();
                        const num = start + idx;
                        const label = fmt === 'n_of_total' ? `${num} / ${total}` : (fmt === 'page_n' ? `Page ${num}` : `${num}`);
                        const tw = font.widthOfTextAtSize(label, size);
                        let x = (width - tw) / 2; let y = 24;
                        if (pos === 'br') x = width - tw - 32;
                        else if (pos === 'bl') x = 32;
                        else if (pos === 'tc') y = height - size - 24;
                        p.drawText(label, { x, y, size, font, color: rgb(0.2, 0.2, 0.2) });
                    });
                } else if (mode === 'crop' && (edAnnotations[0] || []).length) {
                    const box = edAnnotations[0].find((a) => a.type === 'rect');
                    if (box && edBgCanvas) {
                        outDoc.getPages().forEach((p) => {
                            const { width, height } = p.getSize();
                            const rx = (box.x / edBgCanvas.width) * width;
                            const rw = (box.w / edBgCanvas.width) * width;
                            const rh = (box.h / edBgCanvas.height) * height;
                            const ry = height - ((box.y + box.h) / edBgCanvas.height) * height;
                            p.setCropBox(rx, ry, rw, rh);
                        });
                    }
                } else if (mode === 'editor') {
                    const font = await outDoc.embedFont(StandardFonts.HelveticaBold);
                    for (const [pIdxStr, list] of Object.entries(edAnnotations)) {
                        const p = outDoc.getPage(parseInt(pIdxStr, 10));
                        if (!p || !edBgCanvas) continue;
                        const { width, height } = p.getSize();
                        const sx = width / edBgCanvas.width;
                        const sy = height / edBgCanvas.height;
                        for (const a of list) {
                            if (a.type === 'text') {
                                p.drawText(a.text || '', { x: a.x * sx, y: height - a.y * sy, size: (a.size || 18) * sx, font, color: rgb(0.06, 0.09, 0.16) });
                            } else if (a.type === 'highlight') {
                                p.drawRectangle({ x: a.x * sx, y: height - (a.y + a.h) * sy, width: a.w * sx, height: a.h * sy, color: rgb(0.98, 0.8, 0.08), opacity: 0.4 });
                            } else if (a.type === 'rect') {
                                p.drawRectangle({ x: a.x * sx, y: height - (a.y + a.h) * sy, width: a.w * sx, height: a.h * sy, borderColor: rgb(0.49, 0.13, 0.96), borderWidth: 2 });
                            } else if (a.type === 'image' && a.dataUrl) {
                                const imgBytes = await (await fetch(a.dataUrl)).arrayBuffer();
                                const emb = a.dataUrl.includes('image/png') ? await outDoc.embedPng(imgBytes) : await outDoc.embedJpg(imgBytes);
                                p.drawImage(emb, { x: a.x * sx, y: height - (a.y + a.h) * sy, width: a.w * sx, height: a.h * sy });
                            }
                        }
                    }
                }

                const bytes = await outDoc.save();
                triggerBlobDownloadAndRevoke(new Blob([bytes], { type: 'application/pdf' }), `${baseName}_${slug}.pdf`);
            }
        } catch (err) {
            showStatus('error', err.message || 'Processing failed.');
        } finally {
            setTimeout(() => {
                processBtn.disabled = false;
                processBtnText.textContent = origText;
                isProcessing = false;
            }, 1000);
        }
    });
}

function initTextHtmlToPdf(mode, slug) {
    const srcFile = document.getElementById('pdf-source-file');
    const txtArea = document.getElementById('pdf-source-text');
    const exportBtn = document.getElementById('pdf-text-export-btn');

    srcFile?.addEventListener('change', async () => {
        const f = srcFile.files?.[0];
        if (f && txtArea) txtArea.value = await f.text();
    });

    exportBtn?.addEventListener('click', async () => {
        const raw = txtArea?.value || '';
        if (!raw.trim()) return;
        exportBtn.disabled = true;
        try {
            const { PDFDocument, StandardFonts, PageSizes, rgb } = await getPdfLib();
            const doc = await PDFDocument.create();
            const font = await doc.embedFont(StandardFonts.Helvetica);
            const sizeKey = document.getElementById('pdf-text-page-size')?.value || 'a4';
            const fontSize = parseInt(document.getElementById('pdf-text-font-size')?.value || '12', 10);
            const pageDims = sizeKey === 'letter' ? PageSizes.Letter : (sizeKey === 'legal' ? PageSizes.Legal : PageSizes.A4);

            const plain = mode === 'html_to_pdf'
                ? (new DOMParser().parseFromString(raw, 'text/html').body.innerText || raw)
                : raw;

            let page = doc.addPage(pageDims);
            const { width, height } = page.getSize();
            const margin = 48;
            let y = height - margin;
            const maxW = width - margin * 2;

            for (const paragraph of plain.split(/\r?\n/)) {
                const words = paragraph.split(' ');
                let line = '';
                for (const w of words) {
                    const test = line ? `${line} ${w}` : w;
                    if (font.widthOfTextAtSize(test, fontSize) > maxW) {
                        if (y < margin + fontSize) { page = doc.addPage(pageDims); y = height - margin; }
                        page.drawText(line, { x: margin, y, size: fontSize, font, color: rgb(0.1, 0.1, 0.1) });
                        y -= fontSize * 1.45;
                        line = w;
                    } else {
                        line = test;
                    }
                }
                if (y < margin + fontSize) { page = doc.addPage(pageDims); y = height - margin; }
                page.drawText(line, { x: margin, y, size: fontSize, font, color: rgb(0.1, 0.1, 0.1) });
                y -= fontSize * 1.45;
            }

            const bytes = await doc.save();
            triggerBlobDownloadAndRevoke(new Blob([bytes], { type: 'application/pdf' }), `${slug}.pdf`);
        } finally {
            exportBtn.disabled = false;
        }
    });
}

const loadedExternalScripts = new Map();

function loadExternalScript(src, attrs = {}) {
    if (loadedExternalScripts.has(src)) {
        return loadedExternalScripts.get(src);
    }
    const promise = new Promise((resolve, reject) => {
        const script = document.createElement('script');
        script.src = src;
        script.async = true;
        script.defer = true;
        Object.entries(attrs).forEach(([k, v]) => script.setAttribute(k, v));
        script.onload = () => resolve();
        script.onerror = () => {
            loadedExternalScripts.delete(src);
            reject(new Error(`Failed to load ${src}`));
        };
        document.head.appendChild(script);
    });
    loadedExternalScripts.set(src, promise);
    return promise;
}

function initCloudPickers({ dropzone, mode, loadFiles }) {
    if (!dropzone) return;

    const gdriveBtn = document.getElementById('pdf-gdrive-btn');
    const dropboxBtn = document.getElementById('pdf-dropbox-btn');
    const cloudStatus = document.getElementById('pdf-cloud-status');

    const accept = dropzone.dataset.accept || '';
    const multiple = dropzone.dataset.multiple === '1';
    const googleClientId = (dropzone.dataset.googleClientId || '').trim();
    const googleApiKey = (dropzone.dataset.googleApiKey || '').trim();
    const googleAppId = (dropzone.dataset.googleAppId || '').trim();
    const dropboxAppKey = (dropzone.dataset.dropboxAppKey || '').trim();

    const setCloudStatus = (type, msg) => {
        if (!cloudStatus) return;
        if (!msg) {
            cloudStatus.classList.add('hidden');
            cloudStatus.textContent = '';
            return;
        }
        const cls = type === 'error'
            ? 'bg-red-50 dark:bg-red-950/40 border-red-200 dark:border-red-900 text-red-700 dark:text-red-200'
            : (type === 'success'
                ? 'bg-emerald-50 dark:bg-emerald-950/40 border-emerald-200 dark:border-emerald-900 text-emerald-800 dark:text-emerald-200'
                : 'bg-white dark:bg-slate-900 border-[#E2E8F0] dark:border-slate-700 text-[#64748B] dark:text-slate-300');
        cloudStatus.className = `mt-4 max-w-md mx-auto rounded-xl border px-4 py-2.5 text-xs font-medium ${cls}`;
        cloudStatus.textContent = msg;
        cloudStatus.classList.remove('hidden');
    };

    const allowedExtensions = () => {
        if (mode === 'image_to_pdf') {
            if (accept.includes('.jpg')) return ['.jpg', '.jpeg'];
            if (accept.includes('.png')) return ['.png'];
            if (accept.includes('.webp')) return ['.webp'];
            if (accept.includes('.avif')) return ['.avif'];
            return ['.jpg', '.jpeg', '.png', '.webp', '.avif'];
        }
        return ['.pdf'];
    };

    const allowedMimeTypes = () => {
        if (mode === 'image_to_pdf') {
            if (accept.includes('.jpg')) return 'image/jpeg';
            if (accept.includes('.png')) return 'image/png';
            if (accept.includes('.webp')) return 'image/webp';
            if (accept.includes('.avif')) return 'image/avif';
            return 'image/jpeg,image/png,image/webp,image/avif';
        }
        return 'application/pdf';
    };

    let googleTokenClient = null;

    gdriveBtn?.addEventListener('click', async () => {
        if (!googleClientId || !googleApiKey) {
            setCloudStatus('error', 'Google Drive Picker requires GOOGLE_DRIVE_CLIENT_ID and GOOGLE_DRIVE_API_KEY to be configured in .env.');
            return;
        }

        try {
            setCloudStatus('info', 'Connecting to Google Drive...');
            await Promise.all([
                loadExternalScript('https://accounts.google.com/gsi/client'),
                loadExternalScript('https://apis.google.com/js/api.js'),
            ]);

            await new Promise((resolve, reject) => {
                if (!window.gapi) return reject(new Error('Google API client unavailable.'));
                window.gapi.load('picker', { callback: resolve, onerror: reject });
            });

            const openPicker = (accessToken) => {
                const view = new window.google.picker.DocsView(window.google.picker.ViewId.DOCS);
                view.setMimeTypes(allowedMimeTypes());

                const builder = new window.google.picker.PickerBuilder()
                    .setDeveloperKey(googleApiKey)
                    .setOAuthToken(accessToken)
                    .addView(view);

                if (googleAppId) {
                    builder.setAppId(googleAppId);
                }
                if (multiple) {
                    builder.enableFeature(window.google.picker.Feature.MULTISELECT_ENABLED);
                }

                builder.setCallback(async (data) => {
                    if (data.action === window.google.picker.Action.CANCEL) {
                        setCloudStatus('', '');
                        return;
                    }
                    if (data.action !== window.google.picker.Action.PICKED) return;

                    const docs = data.docs || [];
                    if (!docs.length) return;

                    try {
                        setCloudStatus('info', `Importing ${docs.length} file${docs.length > 1 ? 's' : ''} from Google Drive...`);
                        const pickedFiles = [];
                        for (const doc of docs) {
                            const res = await fetch(`https://www.googleapis.com/drive/v3/files/${encodeURIComponent(doc.id)}?alt=media`, {
                                headers: { Authorization: `Bearer ${accessToken}` },
                            });
                            if (!res.ok) throw new Error(`Failed to fetch "${doc.name}" from Google Drive.`);
                            const blob = await res.blob();
                            pickedFiles.push(new File([blob], doc.name, { type: doc.mimeType || blob.type || 'application/octet-stream' }));
                        }
                        setCloudStatus('', '');
                        await loadFiles(pickedFiles);
                    } catch (err) {
                        setCloudStatus('error', err?.message || 'Could not import files from Google Drive.');
                    }
                });

                builder.build().setVisible(true);
            };

            if (!googleTokenClient) {
                googleTokenClient = window.google.accounts.oauth2.initTokenClient({
                    client_id: googleClientId,
                    scope: 'https://www.googleapis.com/auth/drive.readonly',
                    callback: (tokenResponse) => {
                        if (tokenResponse?.error) {
                            setCloudStatus('error', `Google Drive authorization failed: ${tokenResponse.error}`);
                            return;
                        }
                        if (tokenResponse?.access_token) {
                            openPicker(tokenResponse.access_token);
                        }
                    },
                });
            }

            googleTokenClient.requestAccessToken({ prompt: '' });
        } catch (err) {
            setCloudStatus('error', err?.message || 'Could not initialize Google Drive Picker.');
        }
    });

    dropboxBtn?.addEventListener('click', async () => {
        if (!dropboxAppKey) {
            setCloudStatus('error', 'Dropbox Chooser requires DROPBOX_APP_KEY to be configured in .env.');
            return;
        }

        try {
            setCloudStatus('info', 'Connecting to Dropbox...');
            await loadExternalScript('https://www.dropbox.com/static/api/2/dropins.js', {
                id: 'dropboxjs',
                'data-app-key': dropboxAppKey,
            });

            if (!window.Dropbox?.choose) {
                throw new Error('Dropbox Chooser SDK unavailable.');
            }

            window.Dropbox.choose({
                linkType: 'direct',
                multiselect: multiple,
                extensions: allowedExtensions(),
                folderselect: false,
                success: async (selected) => {
                    if (!selected?.length) return;
                    try {
                        setCloudStatus('info', `Importing ${selected.length} file${selected.length > 1 ? 's' : ''} from Dropbox...`);
                        const pickedFiles = [];
                        for (const item of selected) {
                            const res = await fetch(item.link);
                            if (!res.ok) throw new Error(`Failed to fetch "${item.name}" from Dropbox.`);
                            const blob = await res.blob();
                            const fallbackMime = mode === 'image_to_pdf' ? 'image/jpeg' : 'application/pdf';
                            pickedFiles.push(new File([blob], item.name, { type: blob.type || fallbackMime }));
                        }
                        setCloudStatus('', '');
                        await loadFiles(pickedFiles);
                    } catch (err) {
                        setCloudStatus('error', err?.message || 'Could not import files from Dropbox.');
                    }
                },
                cancel: () => setCloudStatus('', ''),
            });
        } catch (err) {
            setCloudStatus('error', err?.message || 'Could not initialize Dropbox Chooser.');
        }
    });
}
