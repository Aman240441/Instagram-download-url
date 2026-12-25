/**
 * Akaria Innovations Frontend Engine
 * Privacy-first client-side-first architecture with FFmpeg.wasm Web Worker + zero-disk streaming + server fallback.
 */
import {
    assessClientCapability,
    processImageInBrowser,
    processWithFfmpegWasm,
    triggerBlobDownloadAndRevoke,
} from './client-processor';
import { getPlatformLogoSvg } from './platform-logos';

const PLATFORM_PATTERNS = [
    { slug: 'instagram', name: 'Instagram', re: /(?:instagram\.com|instagr\.am)/i, color: 'text-pink-500' },
    { slug: 'youtube', name: 'YouTube', re: /(?:youtube\.com|youtu\.be)/i, color: 'text-red-500' },
    { slug: 'pinterest', name: 'Pinterest', re: /(?:pinterest\.|pin\.it)/i, color: 'text-red-600' },
    { slug: 'facebook', name: 'Facebook', re: /(?:facebook\.com|fb\.watch|fb\.com)/i, color: 'text-blue-600' },
    { slug: 'twitter', name: 'X / Twitter', re: /(?:twitter\.com|x\.com|t\.co)/i, color: 'text-slate-900 dark:text-white' },
    { slug: 'tiktok', name: 'TikTok', re: /tiktok\.com/i, color: 'text-slate-900 dark:text-white' },
    { slug: 'vimeo', name: 'Vimeo', re: /vimeo\.com/i, color: 'text-sky-500' },
    { slug: 'dailymotion', name: 'Dailymotion', re: /(?:dailymotion\.com|dai\.ly)/i, color: 'text-blue-500' },
    { slug: 'soundcloud', name: 'SoundCloud', re: /(?:soundcloud\.com|snd\.sc)/i, color: 'text-orange-500' },
    { slug: 'reddit', name: 'Reddit', re: /(?:reddit\.com|redd\.it)/i, color: 'text-orange-600' },
    { slug: 'threads', name: 'Threads', re: /threads\.net/i, color: 'text-slate-800 dark:text-white' },
    { slug: 'snapchat', name: 'Snapchat', re: /snapchat\.com/i, color: 'text-yellow-500' },
    { slug: 'direct_video', name: 'Direct Video', re: /\.(mp4|webm|mkv|mov)(\?.*)?$/i, color: 'text-violet-600' },
    { slug: 'direct_audio', name: 'Direct Audio', re: /\.(mp3|m4a|aac|wav|flac|ogg|opus)(\?.*)?$/i, color: 'text-emerald-600' },
    { slug: 'direct_image', name: 'Direct Image', re: /\.(jpg|jpeg|png|webp|avif|gif)(\?.*)?$/i, color: 'text-indigo-500' },
];

function formatBytes(bytes) {
    if (!bytes || bytes <= 0) return '—';
    const units = ['B', 'KB', 'MB', 'GB'];
    let i = 0;
    let val = bytes;
    while (val >= 1024 && i < units.length - 1) {
        val /= 1024;
        i++;
    }
    return `${val.toFixed(i === 0 ? 0 : 1)} ${units[i]}`;
}

function formatDuration(seconds) {
    if (!seconds || seconds <= 0) return null;
    const h = Math.floor(seconds / 3600);
    const m = Math.floor((seconds % 3600) / 60);
    const s = Math.floor(seconds % 60);
    if (h > 0) return `${h}:${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
    return `${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
}

function escapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

export function initDownloaderApp() {
    const form = document.getElementById('mg-analyze-form');
    const input = document.getElementById('mg-url-input');
    const pasteBtn = document.getElementById('mg-paste-btn');
    const clearBtn = document.getElementById('mg-clear-btn');
    const submitBtn = document.getElementById('mg-submit-btn');
    const detectedBadge = document.getElementById('mg-detected-platform');
    const statusBox = document.getElementById('mg-status-box');
    const resultSection = document.getElementById('mg-result-section');

    if (!form || !input) return;

    let debounceTimer = null;
    let activeAnalysis = null;
    let activeTab = 'video_audio';
    let activeEventSource = null;
    let activePollTimer = null;
    let lastJobRequest = null;
    let activeButton = null;
    let activeButtonOriginalHtml = '';
    let isDownloading = false;
    const activeDownloadKeys = new Set();

    const triggerNativeDownload = (url, filename = '') => {
        const a = document.createElement('a');
        a.href = url;
        if (filename) a.download = filename;
        a.style.display = 'none';
        document.body.appendChild(a);
        a.click();
        a.remove();
    };

    const setButtonProgress = (btn, text, disabled = true) => {
        if (!btn) return;
        btn.disabled = disabled;
        btn.textContent = text;
    };

    const resetActiveButton = () => {
        if (activeButton) {
            activeButton.disabled = false;
            activeButton.innerHTML = activeButtonOriginalHtml || escapeHtml(window.MG_TRANS?.btn_download || 'Download');
            activeButton = null;
            activeButtonOriginalHtml = '';
        }
        isDownloading = false;
    };

    const updateInputControls = () => {
        const val = input.value.trim();
        if (clearBtn) {
            clearBtn.classList.toggle('hidden', val.length === 0);
        }
        const matched = PLATFORM_PATTERNS.find((p) => p.re.test(val));
        if (detectedBadge) {
            if (matched && val.startsWith('http')) {
                detectedBadge.textContent = matched.name;
                detectedBadge.classList.remove('hidden');
            } else {
                detectedBadge.classList.add('hidden');
            }
        }
        document.querySelectorAll('[data-platform-pill]').forEach((el) => {
            const slug = el.getAttribute('data-platform-pill');
            const isActive = matched && (matched.slug === slug || (matched.slug.startsWith('direct_') && slug === 'direct'));
            el.classList.toggle('ring-2', Boolean(isActive));
            el.classList.toggle('ring-white', Boolean(isActive));
            el.classList.toggle('bg-white/25', Boolean(isActive));
        });
    };

    const showStatus = (type, message) => {
        if (!statusBox) return;
        const styles = {
            loading: 'bg-violet-50 dark:bg-violet-950/50 border-violet-200 dark:border-violet-800 text-violet-800 dark:text-violet-200',
            error: 'bg-red-50 dark:bg-red-950/50 border-red-200 dark:border-red-800 text-red-700 dark:text-red-200',
            warning: 'bg-amber-50 dark:bg-amber-950/50 border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-200',
        };
        statusBox.className = `mt-4 rounded-xl border px-4 py-3 text-sm flex items-center gap-3 ${styles[type] || styles.loading}`;
        statusBox.innerHTML = type === 'loading'
            ? `<span class="inline-block h-4 w-4 animate-spin rounded-full border-2 border-current border-t-transparent"></span><span>${escapeHtml(message)}</span>`
            : `<span>${escapeHtml(message)}</span>`;
        statusBox.classList.remove('hidden');
    };

    const hideStatus = () => {
        if (statusBox) statusBox.classList.add('hidden');
    };

    const renderLoadingSkeleton = () => {
        if (!resultSection) return;
        resultSection.classList.remove('hidden');
        resultSection.innerHTML = `
            <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-xl border border-slate-200/80 dark:border-slate-800 p-5 sm:p-6 animate-pulse">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                    <div class="lg:col-span-5">
                        <div class="aspect-video w-full rounded-2xl bg-slate-200 dark:bg-slate-800"></div>
                        <div class="mt-3 flex gap-2">
                            <div class="h-9 flex-1 rounded-xl bg-slate-200 dark:bg-slate-800"></div>
                            <div class="h-9 flex-1 rounded-xl bg-slate-200 dark:bg-slate-800"></div>
                        </div>
                    </div>
                    <div class="lg:col-span-7 space-y-4">
                        <div class="h-6 w-3/4 rounded-lg bg-slate-200 dark:bg-slate-800"></div>
                        <div class="h-4 w-1/2 rounded-lg bg-slate-200 dark:bg-slate-800"></div>
                        <div class="h-10 w-full rounded-xl bg-slate-200 dark:bg-slate-800"></div>
                        <div class="h-32 w-full rounded-xl bg-slate-200 dark:bg-slate-800"></div>
                    </div>
                </div>
            </div>
        `;
    };

    const analyzeUrl = async (url) => {
        const trimmed = url.trim();
        if (!trimmed) return;

        try {
            new URL(trimmed);
        } catch {
            showStatus('error', 'Please enter a valid HTTP or HTTPS URL.');
            return;
        }

        if (submitBtn) submitBtn.disabled = true;
        showStatus('loading', window.MG_TRANS?.analyzing || 'Analyzing URL & retrieving authorized metadata...');
        renderLoadingSkeleton();

        try {
            const res = await fetch('/api/v1/media/analyze', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ url: trimmed }),
            });
            const json = await res.json();

            if (!res.ok) {
                throw new Error(json.message || 'Could not analyze this URL.');
            }

            activeAnalysis = json.data;
            hideStatus();
            renderResult(activeAnalysis);
            resultSection?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        } catch (err) {
            showStatus('error', err.message || 'Failed to analyze URL.');
            if (resultSection) resultSection.classList.add('hidden');
        } finally {
            if (submitBtn) submitBtn.disabled = false;
        }
    };

    const renderResult = (data) => {
        if (!resultSection) return;
        resultSection.classList.remove('hidden');

        // Determine default active tab
        const fmts = data.formats || {};
        if (data.media_type === 'image') {
            activeTab = 'image';
        } else if ((fmts.video_audio || []).length > 0) {
            activeTab = 'video_audio';
        } else if ((fmts.audio_only || []).length > 0) {
            activeTab = 'audio_only';
        } else if ((fmts.video_only || []).length > 0) {
            activeTab = 'video_only';
        }

        const durationStr = formatDuration(data.duration);
        const resStr = data.width && data.height ? `${data.width} × ${data.height}` : null;
        const primaryUrl = fmts.video_audio?.[0]?.url || fmts.image?.[0]?.url || fmts.audio_only?.[0]?.url || null;

        let previewHtml = '';
        if (data.media_type === 'carousel' && (data.carousel_items || []).length > 0) {
            previewHtml = `
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                    ${data.carousel_items.map((item, idx) => `
                        <div class="group relative rounded-xl overflow-hidden bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">
                            <img src="${escapeHtml(item.thumbnail || item.url)}" alt="Carousel item ${idx + 1}" class="w-full h-36 object-cover" loading="lazy">
                            <button type="button" data-carousel-idx="${idx}" class="mg-carousel-dl w-full py-2 text-xs font-semibold bg-violet-600 hover:bg-violet-700 text-white transition">
                                Download #${idx + 1}
                            </button>
                        </div>
                    `).join('')}
                </div>
            `;
        } else if (data.media_type === 'audio') {
            const audioStreamUrl = (primaryUrl && data.eligibility === 'supported')
                ? `/api/v1/media/stream?analysis_id=${encodeURIComponent(data.id)}&category=audio_only&format_id=${encodeURIComponent(fmts.audio_only?.[0]?.id || 'audio_original')}&inline=1`
                : null;
            previewHtml = data.embed_url ? `
                <div class="rounded-2xl overflow-hidden bg-slate-900 border border-slate-200 dark:border-slate-800">
                    <iframe src="${escapeHtml(data.embed_url)}" title="${escapeHtml(data.title)}" class="w-full h-44 border-0" allow="autoplay" loading="lazy"></iframe>
                </div>
            ` : `
                <div class="rounded-2xl bg-slate-900 text-white p-5 flex flex-col justify-between gap-4">
                    <div class="flex items-center gap-4">
                        <div class="h-16 w-16 rounded-xl bg-violet-600/30 flex items-center justify-center shrink-0 overflow-hidden">
                            ${data.thumbnail ? `<img src="${escapeHtml(data.thumbnail)}" alt="${escapeHtml(data.title)}" class="h-full w-full object-cover">` : `<span class="text-2xl">🎵</span>`}
                        </div>
                        <div class="min-w-0">
                            <div class="text-xs uppercase tracking-wider text-violet-300 font-semibold">Audio Track</div>
                            <div class="font-semibold truncate">${escapeHtml(data.title)}</div>
                            ${data.creator ? `<div class="text-xs text-slate-300 truncate">${escapeHtml(data.creator)}</div>` : ''}
                        </div>
                    </div>
                    ${audioStreamUrl ? `<audio controls preload="metadata" class="w-full" src="${escapeHtml(audioStreamUrl)}"></audio>` : `<div class="text-xs text-slate-300">Direct audio playback is unavailable for this track.</div>`}
                </div>
            `;
        } else if (data.media_type === 'image') {
            previewHtml = `
                <div class="rounded-2xl overflow-hidden bg-slate-100 dark:bg-slate-800 flex items-center justify-center max-h-80 relative group">
                    ${data.thumbnail ? `<img id="mg-preview-img" src="${escapeHtml(data.thumbnail)}" alt="${escapeHtml(data.title)}" class="max-h-80 w-auto object-contain mx-auto">` : `<div class="p-10 text-slate-400 text-sm">Image preview unavailable</div>`}
                    ${data.thumbnail ? `<a href="${escapeHtml(data.thumbnail)}" target="_blank" rel="noopener noreferrer" class="absolute bottom-2 right-2 px-2.5 py-1 rounded-lg bg-black/70 text-white text-xs hover:bg-black">Fullscreen</a>` : ''}
                </div>
            `;
        } else {
            // Video preview preserving original aspect ratio: official embed -> direct <video> -> actual thumbnail
            const directPlayable = primaryUrl && data.eligibility === 'supported' && (data.platform === 'direct_video' || data.platform === 'reddit' || data.platform === 'vimeo');
            const streamPlayUrl = directPlayable
                ? `/api/v1/media/stream?analysis_id=${encodeURIComponent(data.id)}&category=video_audio&format_id=${encodeURIComponent(fmts.video_audio?.[0]?.id || '')}&inline=1`
                : null;
            const isPortrait = data.width && data.height && data.height > data.width;

            if (data.embed_url) {
                previewHtml = `
                    <div class="rounded-2xl overflow-hidden bg-slate-950 relative ${isPortrait ? 'aspect-[9/16] max-h-96 mx-auto' : 'aspect-video w-full'}">
                        <iframe
                            src="${escapeHtml(data.embed_url)}"
                            title="${escapeHtml(data.title)}"
                            class="w-full h-full border-0"
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share; fullscreen"
                            allowfullscreen
                            loading="lazy"
                        ></iframe>
                    </div>
                `;
            } else if (streamPlayUrl) {
                previewHtml = `
                    <div class="rounded-2xl overflow-hidden bg-slate-950 flex items-center justify-center max-h-80 relative">
                        <video controls playsinline preload="metadata" class="max-h-80 w-auto mx-auto object-contain" poster="${escapeHtml(data.thumbnail || '')}" src="${escapeHtml(streamPlayUrl)}"></video>
                        ${resStr ? `<span class="absolute top-2.5 right-2.5 px-2 py-0.5 rounded-md bg-black/70 text-white text-xs font-medium">${escapeHtml(resStr)}</span>` : ''}
                    </div>
                `;
            } else if (data.thumbnail) {
                previewHtml = `
                    <div class="rounded-2xl overflow-hidden bg-slate-950 flex items-center justify-center max-h-80 relative">
                        <img src="${escapeHtml(data.thumbnail)}" alt="${escapeHtml(data.title)}" class="max-h-80 w-auto mx-auto object-contain">
                        <span class="absolute bottom-2.5 left-2.5 px-2.5 py-1 rounded-md bg-black/75 text-white text-[11px] font-medium">Thumbnail preview (direct playback unavailable)</span>
                        ${resStr ? `<span class="absolute top-2.5 right-2.5 px-2 py-0.5 rounded-md bg-black/70 text-white text-xs font-medium">${escapeHtml(resStr)}</span>` : ''}
                    </div>
                `;
            } else {
                previewHtml = `
                    <div class="rounded-2xl overflow-hidden bg-slate-100 dark:bg-slate-800 flex items-center justify-center py-14 px-6 text-center text-slate-500 dark:text-slate-400 text-sm">
                        Media preview is unavailable due to platform access restrictions.
                    </div>
                `;
            }
        }

        const eligibilityBanner = data.eligibility !== 'supported' ? `
            <div class="mt-4 rounded-xl border border-amber-300 dark:border-amber-700 bg-amber-50 dark:bg-amber-950/40 p-4 text-sm text-amber-900 dark:text-amber-200">
                <div class="font-semibold mb-1">Platform Access Notice (${escapeHtml(data.platform_name)})</div>
                <p>${escapeHtml(data.eligibility_reason || 'Direct media stream extraction is restricted for this platform.')}</p>
            </div>
        ` : '';

        resultSection.innerHTML = `
            <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-xl border border-slate-200/80 dark:border-slate-800 p-5 sm:p-6">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                    <div class="lg:col-span-5 flex flex-col gap-3">
                        ${previewHtml}
                        <div class="flex flex-wrap gap-2">
                            ${data.thumbnail ? `<a href="/api/v1/media/stream?analysis_id=${encodeURIComponent(data.id)}&category=thumbnail" download="thumbnail.jpg" class="flex-1 min-w-[130px] text-center px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 transition">${escapeHtml(window.MG_TRANS?.download_thumbnail || 'Download Thumbnail')}</a>` : ''}
                            <button type="button" id="mg-copy-link-btn" class="flex-1 min-w-[100px] px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 transition">${escapeHtml(window.MG_TRANS?.copy_link || 'Copy Link')}</button>
                            <button type="button" id="mg-share-btn" class="px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800 transition">${escapeHtml(window.MG_TRANS?.share || 'Share')}</button>
                        </div>
                    </div>

                    <div class="lg:col-span-7 flex flex-col">
                        <h2 class="text-lg sm:text-xl font-bold text-slate-900 dark:text-white leading-snug break-words">${escapeHtml(data.title)}</h2>
                        <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500 dark:text-slate-400">
                            <span class="inline-flex items-center gap-1.5 font-semibold text-violet-600 dark:text-violet-400">${getPlatformLogoSvg(data.platform, 'w-4 h-4 shrink-0')} ${escapeHtml(data.platform_name)}</span>
                            <span>•</span>
                            <span class="capitalize">${escapeHtml(data.media_type)}</span>
                            ${durationStr ? `<span>•</span><span>Duration: ${escapeHtml(durationStr)}</span>` : ''}
                            ${resStr ? `<span>•</span><span>${escapeHtml(resStr)}</span>` : ''}
                            ${data.aspect_ratio ? `<span>•</span><span>Aspect: ${escapeHtml(data.aspect_ratio)}</span>` : ''}
                            ${data.creator ? `<span>•</span><span>By ${escapeHtml(data.creator)}</span>` : ''}
                        </div>

                        ${eligibilityBanner}

                        ${data.media_type === 'carousel' && data.eligibility === 'supported' ? `
                            <div class="mt-4">
                                <button type="button" id="mg-carousel-zip-btn" class="px-5 py-2.5 rounded-xl bg-violet-600 hover:bg-violet-700 text-white text-sm font-semibold transition">
                                    ${escapeHtml(window.MG_TRANS?.download_all_zip || 'Download All (ZIP)')}
                                </button>
                            </div>
                        ` : ''}

                        <div id="mg-tabs-container" class="mt-5"></div>
                        <div id="mg-formats-container" class="mt-4"></div>
                        <div id="mg-job-progress" class="mt-4 hidden"></div>
                    </div>
                </div>
            </div>
        `;

        document.getElementById('mg-copy-link-btn')?.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(data.normalized_url || input.value.trim());
                const btn = document.getElementById('mg-copy-link-btn');
                if (btn) {
                    const prev = btn.textContent;
                    btn.textContent = 'Copied!';
                    setTimeout(() => { btn.textContent = prev; }, 1500);
                }
            } catch {}
        });

        document.getElementById('mg-share-btn')?.addEventListener('click', async () => {
            if (navigator.share) {
                try {
                    await navigator.share({ title: data.title, url: data.normalized_url || window.location.href });
                } catch {}
            }
        });

        document.getElementById('mg-carousel-zip-btn')?.addEventListener('click', (e) => {
            startDownloadJob({ analysis_id: data.id, category: 'carousel_zip' }, e.currentTarget);
        });

        document.querySelectorAll('.mg-carousel-dl').forEach((btn) => {
            btn.addEventListener('click', () => {
                const idx = parseInt(btn.getAttribute('data-carousel-idx'), 10);
                startDownloadJob({ analysis_id: data.id, category: 'carousel_item', item_index: idx }, btn);
            });
        });

        renderFormatTabs(data);
        renderFormatRows(data);
    };

    const renderFormatTabs = (data) => {
        const container = document.getElementById('mg-tabs-container');
        if (!container || data.eligibility !== 'supported' || data.media_type === 'carousel') {
            if (container) container.innerHTML = '';
            return;
        }

        const tabs = data.media_type === 'image'
            ? [{ id: 'image', label: window.MG_TRANS?.tab_image_options || 'Image Formats' }]
            : [
                { id: 'video_audio', label: window.MG_TRANS?.tab_video_audio || 'Video + Audio' },
                { id: 'video_only', label: window.MG_TRANS?.tab_video_only || 'Video Only' },
                { id: 'audio_only', label: window.MG_TRANS?.tab_audio_only || 'Audio Only' },
            ];

        container.innerHTML = `
            <div class="grid grid-cols-${tabs.length} gap-1.5 p-1 rounded-xl bg-slate-100 dark:bg-slate-800">
                ${tabs.map((t) => {
                    const active = t.id === activeTab;
                    return `<button type="button" data-fmt-tab="${t.id}" class="py-2 px-3 rounded-lg text-xs sm:text-sm font-semibold transition ${active ? 'bg-violet-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white'}">${escapeHtml(t.label)}</button>`;
                }).join('')}
            </div>
        `;

        container.querySelectorAll('[data-fmt-tab]').forEach((btn) => {
            btn.addEventListener('click', () => {
                activeTab = btn.getAttribute('data-fmt-tab');
                renderFormatTabs(data);
                renderFormatRows(data);
            });
        });
    };

    const renderFormatRows = (data) => {
        const container = document.getElementById('mg-formats-container');
        if (!container || data.eligibility !== 'supported' || data.media_type === 'carousel') {
            if (container) container.innerHTML = '';
            return;
        }

        const list = (data.formats || {})[activeTab] || [];
        if (list.length === 0) {
            container.innerHTML = `<div class="text-sm text-slate-500 dark:text-slate-400 py-4 text-center border border-dashed border-slate-200 dark:border-slate-700 rounded-xl">No streams available in this category for the current media.</div>`;
            return;
        }

        // Desktop table + Mobile card layout
        const desktopRows = list.map((fmt) => {
            const fpsOrBitrate = activeTab === 'audio_only'
                ? (fmt.target_bitrate_kbps ? `${fmt.target_bitrate_kbps} kbps` : (fmt.source_bitrate_kbps ? `${fmt.source_bitrate_kbps} kbps (Src)` : 'Original'))
                : (fmt.fps ? `${fmt.fps} FPS` : (fmt.width && fmt.height ? `${fmt.width}×${fmt.height}` : '—'));

            const audioBadge = activeTab === 'video_only'
                ? `<span class="text-amber-600 dark:text-amber-400 text-xs">No audio</span>`
                : (activeTab === 'image' ? '—' : `<span class="text-emerald-600 dark:text-emerald-400 text-xs font-medium">Included</span>`);

            return `
                <tr class="border-b border-slate-100 dark:border-slate-800 last:border-0 ${fmt.is_best ? 'bg-violet-50/50 dark:bg-violet-950/20' : ''}">
                    <td class="py-3 px-3 font-semibold text-slate-900 dark:text-white text-sm">
                        ${escapeHtml(fmt.quality_label || 'Original')}
                        ${fmt.is_best ? '<span class="ml-1.5 px-1.5 py-0.5 text-[10px] rounded bg-violet-100 dark:bg-violet-900 text-violet-700 dark:text-violet-300 font-bold">BEST</span>' : ''}
                    </td>
                    <td class="py-3 px-3 text-xs font-semibold uppercase text-slate-600 dark:text-slate-300">${escapeHtml(fmt.format || 'mp4')}</td>
                    <td class="py-3 px-3 text-xs text-slate-600 dark:text-slate-300">${escapeHtml(fpsOrBitrate)}</td>
                    <td class="py-3 px-3">${audioBadge}</td>
                    <td class="py-3 px-3 text-xs text-slate-600 dark:text-slate-300">${escapeHtml(formatBytes(fmt.file_size))}</td>
                    <td class="py-3 px-3 text-right">
                        <button type="button" data-dl-id="${escapeHtml(fmt.id)}" class="mg-dl-btn px-3.5 py-1.5 rounded-lg bg-violet-600 hover:bg-violet-700 text-white text-xs font-semibold transition">
                            ${escapeHtml(window.MG_TRANS?.btn_download || 'Download')}
                        </button>
                    </td>
                </tr>
            `;
        }).join('');

        const mobileCards = list.map((fmt) => `
            <div class="p-3.5 rounded-xl border border-slate-200 dark:border-slate-700 flex items-center justify-between gap-3 ${fmt.is_best ? 'bg-violet-50/50 dark:bg-violet-950/20 border-violet-300 dark:border-violet-700' : ''}">
                <div>
                    <div class="font-semibold text-sm text-slate-900 dark:text-white">
                        ${escapeHtml(fmt.quality_label || 'Original')}
                        <span class="ml-1 text-xs uppercase text-violet-600 dark:text-violet-400">${escapeHtml(fmt.format || 'mp4')}</span>
                    </div>
                    <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        ${fmt.fps ? `${fmt.fps} FPS • ` : ''}${formatBytes(fmt.file_size)}${activeTab === 'video_only' ? ' • Video only' : ''}
                    </div>
                </div>
                <button type="button" data-dl-id="${escapeHtml(fmt.id)}" class="mg-dl-btn shrink-0 px-4 py-2 rounded-xl bg-violet-600 hover:bg-violet-700 text-white text-xs font-semibold">
                    ${escapeHtml(window.MG_TRANS?.btn_download || 'Download')}
                </button>
            </div>
        `).join('');

        container.innerHTML = `
            <div class="hidden sm:block overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-slate-50 dark:bg-slate-800/70 text-[11px] uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        <tr>
                            <th class="py-2.5 px-3">${escapeHtml(window.MG_TRANS?.col_quality || 'Quality')}</th>
                            <th class="py-2.5 px-3">${escapeHtml(window.MG_TRANS?.col_format || 'Format')}</th>
                            <th class="py-2.5 px-3">${escapeHtml(window.MG_TRANS?.col_fps_bitrate || 'FPS / Bitrate')}</th>
                            <th class="py-2.5 px-3">${escapeHtml(window.MG_TRANS?.col_audio || 'Audio')}</th>
                            <th class="py-2.5 px-3">${escapeHtml(window.MG_TRANS?.col_size || 'Size')}</th>
                            <th class="py-2.5 px-3 text-right">${escapeHtml(window.MG_TRANS?.col_action || 'Action')}</th>
                        </tr>
                    </thead>
                    <tbody>${desktopRows}</tbody>
                </table>
            </div>
            <div class="sm:hidden flex flex-col gap-2.5">${mobileCards}</div>
        `;

        container.querySelectorAll('.mg-dl-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                const formatId = btn.getAttribute('data-dl-id');
                startDownloadJob({
                    analysis_id: data.id,
                    category: activeTab,
                    format_id: formatId,
                }, btn);
            });
        });
    };

    const cleanupJobListeners = () => {
        if (activeEventSource) {
            activeEventSource.close();
            activeEventSource = null;
        }
        if (activePollTimer) {
            clearInterval(activePollTimer);
            activePollTimer = null;
        }
    };

    const startDownloadJob = async (payload, triggerBtn = null) => {
        if (isDownloading) return;
        isDownloading = true;
        cleanupJobListeners();
        lastJobRequest = payload;

        if (triggerBtn) {
            activeButton = triggerBtn;
            activeButtonOriginalHtml = triggerBtn.innerHTML;
            setButtonProgress(activeButton, 'Preparing...', true);
        }

        const progressBox = document.getElementById('mg-job-progress');
        if (progressBox) {
            progressBox.classList.add('hidden');
            progressBox.innerHTML = '';
        }

        // Client-first & zero-disk streaming for single formats
        if (activeAnalysis && ['video_audio', 'video_only', 'audio_only', 'image'].includes(payload.category)) {
            const list = (activeAnalysis.formats || {})[payload.category] || [];
            const fmt = list.find((f) => f.id === payload.format_id) || list[0];

            if (fmt) {
                const needsMerge = Boolean(fmt.requires_merge && fmt.audio_source_url);
                const needsVideoOnly = payload.category === 'video_only' && Boolean(fmt.strip_audio);
                const needsAudioConvert = payload.category === 'audio_only' && !fmt.is_original;
                const needsImageConvert = payload.category === 'image' && !fmt.is_original;
                const needsContainerConvert = Boolean(fmt.convert_container);

                // 1. Direct zero-disk streaming: File System Access API (zero RAM) or ReadableStream <=25MB, else native stream-to-disk
                if (!fmt.is_hls && !needsMerge && !needsVideoOnly && !needsAudioConvert && !needsImageConvert && !needsContainerConvert) {
                    const dlKey = `${payload.analysis_id}:${payload.category}:${fmt.id}`;
                    if (activeDownloadKeys.has(dlKey)) {
                        return;
                    }
                    activeDownloadKeys.add(dlKey);

                    const streamUrl = `/api/v1/media/stream?analysis_id=${encodeURIComponent(payload.analysis_id)}&category=${encodeURIComponent(payload.category)}&format_id=${encodeURIComponent(fmt.id)}`;
                    const safeTitle = (activeAnalysis.title || 'akaria-media').replace(/[^a-zA-Z0-9\-_]/g, '_').slice(0, 60) || 'akaria-media';
                    const outFilename = `${safeTitle}.${fmt.format || 'mp4'}`;
                    const fileSize = fmt.file_size || 0;
                    const canStreamToDisk = typeof window.showSaveFilePicker === 'function';
                    const useTrackedStream = window.ReadableStream && (canStreamToDisk || (fileSize > 0 && fileSize <= 25 * 1024 * 1024));

                    if (useTrackedStream) {
                        let writable = null;
                        try {
                            if (canStreamToDisk) {
                                try {
                                    const handle = await window.showSaveFilePicker({ suggestedName: outFilename });
                                    writable = await handle.createWritable();
                                } catch (pickerErr) {
                                    if (pickerErr?.name === 'AbortError') {
                                        activeDownloadKeys.delete(dlKey);
                                        resetActiveButton();
                                        return;
                                    }
                                    writable = null;
                                }
                            }

                            if (!writable && fileSize > 25 * 1024 * 1024) {
                                setButtonProgress(activeButton, 'Streaming...', true);
                                triggerNativeDownload(streamUrl, outFilename);
                                setTimeout(() => { activeDownloadKeys.delete(dlKey); resetActiveButton(); }, 1800);
                                return;
                            }

                            setButtonProgress(activeButton, 'Connecting...', true);
                            const streamRes = await fetch(streamUrl);
                            if (!streamRes.ok) {
                                let errMsg = `Download failed (HTTP ${streamRes.status}).`;
                                try {
                                    const errJson = await streamRes.json();
                                    if (errJson?.message) errMsg = errJson.message;
                                } catch {}
                                throw new Error(errMsg);
                            }

                            const total = Number(streamRes.headers.get('Content-Length')) || fileSize;
                            const reader = streamRes.body?.getReader();
                            if (!reader) {
                                const blob = await streamRes.blob();
                                if (writable) {
                                    await writable.write(blob);
                                    await writable.close();
                                } else {
                                    triggerBlobDownloadAndRevoke(blob, outFilename);
                                }
                                activeDownloadKeys.delete(dlKey);
                                setButtonProgress(activeButton, 'Downloaded', true);
                                setTimeout(resetActiveButton, 1500);
                                return;
                            }

                            const chunks = writable ? null : [];
                            let received = 0;
                            const startedAt = performance.now();
                            let lastUiAt = 0;

                            while (true) {
                                const { done, value } = await reader.read();
                                if (done) break;
                                if (writable) {
                                    await writable.write(value);
                                } else {
                                    chunks.push(value);
                                }
                                received += value.byteLength;

                                const now = performance.now();
                                if (now - lastUiAt >= 150) {
                                    lastUiAt = now;
                                    const elapsedSec = Math.max(0.1, (now - startedAt) / 1000);
                                    const speedMbps = (received / 1048576) / elapsedSec;
                                    const recMb = (received / 1048576).toFixed(1);
                                    if (total > 0) {
                                        const pct = Math.min(99, Math.round((received / total) * 100));
                                        const totMb = (total / 1048576).toFixed(1);
                                        const etaSec = speedMbps > 0 ? Math.max(0, Math.round(((total - received) / 1048576) / speedMbps)) : 0;
                                        setButtonProgress(activeButton, `${pct}% (${recMb}/${totMb} MB • ${speedMbps.toFixed(1)} MB/s • ${etaSec}s)`, true);
                                    } else {
                                        setButtonProgress(activeButton, `${recMb} MB (${speedMbps.toFixed(1)} MB/s)`, true);
                                    }
                                }
                            }

                            if (writable) {
                                await writable.close();
                            } else {
                                const mimeType = streamRes.headers.get('Content-Type') || 'application/octet-stream';
                                const blob = new Blob(chunks, { type: mimeType });
                                setButtonProgress(activeButton, 'Saving...', true);
                                triggerBlobDownloadAndRevoke(blob, outFilename);
                            }
                            activeDownloadKeys.delete(dlKey);
                            setButtonProgress(activeButton, 'Downloaded', true);
                            setTimeout(resetActiveButton, 1500);
                            return;
                        } catch (err) {
                            if (writable) {
                                try { await writable.abort(); } catch {}
                            }
                            activeDownloadKeys.delete(dlKey);
                            renderJobProgress({ status: 'failed', progress: 0, status_message: 'Download failed', error_message: err.message || 'Unable to download media.' });
                            resetActiveButton();
                            return;
                        }
                    }

                    setButtonProgress(activeButton, 'Streaming...', true);
                    triggerNativeDownload(streamUrl, outFilename);
                    setTimeout(() => { activeDownloadKeys.delete(dlKey); resetActiveButton(); }, 1800);
                    return;
                }

                // 2. Client-side Canvas / FFmpeg.wasm ONLY for lightweight single-stream conversions
                const op = needsAudioConvert ? 'extract_audio' : (needsImageConvert ? 'convert_image' : 'convert_video');
                const allowClientRemote = !needsMerge && !fmt.is_hls && (fmt.file_size || 0) > 0 && (fmt.file_size || 0) <= 15 * 1024 * 1024;
                const cap = allowClientRemote ? assessClientCapability(fmt.file_size || 0, op, fmt.format) : { supported: false };
                if (cap.supported) {
                    try {
                        setButtonProgress(activeButton, 'Fetching 15%', true);
                        const primaryRes = await fetch(`/api/v1/media/stream?analysis_id=${encodeURIComponent(payload.analysis_id)}&category=${encodeURIComponent(payload.category)}&format_id=${encodeURIComponent(fmt.id)}&inline=1`);
                        if (!primaryRes.ok) throw new Error('Stream unavailable for browser processing.');
                        const primaryBlob = await primaryRes.blob();

                        let outBlob;
                        if (cap.engine === 'canvas') {
                            setButtonProgress(activeButton, 'Converting 70%', true);
                            outBlob = await processImageInBrowser(primaryBlob, fmt.format, 92);
                        } else {
                            setButtonProgress(activeButton, 'Processing 50%', true);
                            outBlob = await processWithFfmpegWasm({
                                inputPrimary: primaryBlob,
                                operation: op,
                                targetFormat: fmt.format,
                                bitrateKbps: fmt.target_bitrate_kbps || 192,
                                videoOnly: needsVideoOnly,
                                onProgress: (pct) => setButtonProgress(activeButton, `Processing ${50 + Math.round(pct * 0.48)}%`, true),
                            });
                        }

                        const safeTitle = (activeAnalysis.title || 'akaria-media').replace(/[^a-zA-Z0-9\-_]/g, '_').slice(0, 60) || 'akaria-media';
                        const outFilename = `${safeTitle}.${fmt.format || 'mp4'}`;
                        setButtonProgress(activeButton, 'Saving...', true);
                        triggerBlobDownloadAndRevoke(outBlob, outFilename);
                        setTimeout(resetActiveButton, 1500);
                        return;
                    } catch {
                        // Fall through cleanly to server-side fallback
                    }
                }
            }
        }

        setButtonProgress(activeButton, 'Preparing 0%', true);

        try {
            const res = await fetch('/api/v1/media/download', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify(payload),
            });
            const json = await res.json();
            if (!res.ok) {
                throw new Error(json.message || 'Could not start download.');
            }
            watchJob(json.data.job_id);
        } catch (err) {
            renderJobProgress({ status: 'failed', progress: 0, status_message: 'Download failed', error_message: err.message });
            resetActiveButton();
        }
    };

    const watchJob = (jobId) => {
        if (window.EventSource) {
            activeEventSource = new EventSource(`/api/v1/jobs/${jobId}/stream`);
            activeEventSource.onmessage = (evt) => {
                const data = JSON.parse(evt.data);
                renderJobProgress(data);
                if (['ready', 'failed', 'cancelled'].includes(data.status)) {
                    cleanupJobListeners();
                }
            };
            activeEventSource.onerror = () => {
                cleanupJobListeners();
                startPolling(jobId);
            };
        } else {
            startPolling(jobId);
        }
    };

    const startPolling = (jobId) => {
        activePollTimer = setInterval(async () => {
            try {
                const res = await fetch(`/api/v1/jobs/${jobId}/status`);
                const json = await res.json();
                if (res.ok && json.data) {
                    renderJobProgress(json.data);
                    if (['ready', 'failed', 'cancelled'].includes(json.data.status)) {
                        cleanupJobListeners();
                    }
                }
            } catch {}
        }, 1000);
    };

    const renderJobProgress = (job) => {
        const progressBox = document.getElementById('mg-job-progress');
        const pct = job.progress ?? 0;

        if (job.status === 'ready' && job.download_url) {
            setButtonProgress(activeButton, 'Downloading...', true);
            try {
                triggerNativeDownload(job.download_url, job.output_filename || '');
                if (progressBox) {
                    progressBox.classList.add('hidden');
                    progressBox.innerHTML = '';
                }
            } catch {
                // Fallback link only if browser blocks automatic download
                if (progressBox) {
                    progressBox.classList.remove('hidden');
                    progressBox.innerHTML = `
                        <div class="rounded-xl border border-amber-200 dark:border-amber-800 bg-amber-50 dark:bg-amber-950/40 p-3 text-xs text-amber-800 dark:text-amber-200 flex items-center justify-between gap-2">
                            <span>Automatic download was blocked by your browser.</span>
                            <a href="${escapeHtml(job.download_url)}" class="px-3 py-1.5 rounded-lg bg-violet-600 text-white font-semibold">Download</a>
                        </div>
                    `;
                }
            }
            setTimeout(resetActiveButton, 1500);
            return;
        }

        if (job.status === 'failed' || job.status === 'cancelled') {
            resetActiveButton();
            if (progressBox) {
                progressBox.classList.remove('hidden');
                progressBox.innerHTML = `
                    <div class="rounded-xl border border-red-200 dark:border-red-800 bg-red-50 dark:bg-red-950/40 p-4 flex items-center justify-between gap-3">
                        <div class="text-sm text-red-700 dark:text-red-200">
                            <span class="font-semibold">${escapeHtml(job.status_message || 'Failed')}:</span>
                            ${escapeHtml(job.error_message || 'Processing did not complete.')}
                        </div>
                        ${lastJobRequest ? `<button type="button" id="mg-retry-job-btn" class="shrink-0 px-3.5 py-1.5 rounded-lg bg-red-600 hover:bg-red-700 text-white text-xs font-semibold">${escapeHtml(window.MG_TRANS?.btn_retry || 'Retry')}</button>` : ''}
                    </div>
                `;
                document.getElementById('mg-retry-job-btn')?.addEventListener('click', () => startDownloadJob(lastJobRequest));
            }
            return;
        }

        const shortLabel = job.status === 'merging' ? `Merging ${pct}%`
            : (job.status === 'retrieving' ? `Fetching ${pct}%`
            : (job.status === 'processing_audio' || job.status === 'processing_video' || job.status === 'converting' ? `Processing ${pct}%`
            : `Preparing ${pct}%`));

        setButtonProgress(activeButton, shortLabel, true);
    };

    // Event bindings
    input.addEventListener('input', () => {
        updateInputControls();
        clearTimeout(debounceTimer);
        const val = input.value.trim();
        if (val.startsWith('http://') || val.startsWith('https://')) {
            debounceTimer = setTimeout(() => analyzeUrl(val), 500);
        }
    });

    pasteBtn?.addEventListener('click', async () => {
        try {
            const text = await navigator.clipboard.readText();
            if (text) {
                input.value = text.trim();
                updateInputControls();
                analyzeUrl(text.trim());
            }
        } catch {
            input.focus();
        }
    });

    clearBtn?.addEventListener('click', () => {
        input.value = '';
        updateInputControls();
        hideStatus();
        if (resultSection) resultSection.classList.add('hidden');
        input.focus();
    });

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        clearTimeout(debounceTimer);
        analyzeUrl(input.value);
    });

    updateInputControls();
}

export function initToolConverter() {
    const form = document.getElementById('mg-tool-form');
    if (!form) return;

    const progressBox = document.getElementById('mg-tool-progress');
    const inspectBox = document.getElementById('mg-tool-inspect-result');
    const isInspector = form.dataset.mode === 'inspect';

    // Toggle Audio Upload field for Video Audio Editor (Remove Audio vs Add/Replace Audio)
    const audioWrap = document.getElementById('mg-audio-file-wrap');
    const audioInput = form.querySelector('input[name="audio_file"]');
    const opInput = form.querySelector('input[name="operation"]');
    form.querySelectorAll('input[name="audio_action"]').forEach((radio) => {
        radio.addEventListener('change', () => {
            const isReplace = radio.value === 'replace_audio' && radio.checked;
            if (opInput) opInput.value = isReplace ? 'replace_audio' : 'remove_audio';
            if (audioWrap) audioWrap.classList.toggle('hidden', !isReplace);
            if (audioInput) audioInput.required = isReplace;
        });
    });

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(form);
        const fileInput = form.querySelector('input[name="file"]');
        const file = fileInput?.files?.[0];
        const audioFile = form.querySelector('input[name="audio_file"]')?.files?.[0] || null;

        if (!isInspector && file) {
            const operation = String(fd.get('operation') || '');
            const targetFormat = String(fd.get('target_format') || 'mp4').toLowerCase();
            const bitrateKbps = fd.get('bitrate_kbps') ? parseInt(fd.get('bitrate_kbps'), 10) : 192;
            const crf = fd.get('crf') ? parseInt(fd.get('crf'), 10) : 28;
            const quality = fd.get('quality') ? parseInt(fd.get('quality'), 10) : 90;

            if (operation === 'replace_audio' && !audioFile) {
                if (progressBox) {
                    progressBox.classList.remove('hidden');
                    progressBox.innerHTML = `<div class="p-4 rounded-xl bg-red-50 dark:bg-red-950/40 text-sm text-red-700 dark:text-red-200">Please select an audio file to add to the video.</div>`;
                }
                return;
            }

            const totalClientBytes = file.size + (audioFile ? audioFile.size : 0);
            const cap = assessClientCapability(totalClientBytes, operation, targetFormat);
            if (cap.supported) {
                try {
                    if (progressBox) {
                        progressBox.classList.remove('hidden');
                        progressBox.innerHTML = `<div class="p-4 rounded-xl bg-violet-50 dark:bg-violet-950/40 text-sm text-violet-800 dark:text-violet-200">Processing locally in your browser (Zero Server Upload)...</div>`;
                    }

                    let outBlob;
                    if (cap.engine === 'canvas') {
                        outBlob = await processImageInBrowser(file, targetFormat, quality);
                    } else {
                        const baseExt = file.name.split('.').pop() || 'mp4';
                        const audioExt = audioFile ? (audioFile.name.split('.').pop() || 'mp3') : 'm4a';
                        outBlob = await processWithFfmpegWasm({
                            inputPrimary: file,
                            inputSecondary: audioFile,
                            primaryName: `input.${baseExt}`,
                            secondaryName: `audio.${audioExt}`,
                            operation,
                            targetFormat,
                            bitrateKbps,
                            crf,
                            onProgress: (pct) => {
                                if (progressBox) {
                                    progressBox.innerHTML = `
                                        <div class="p-4 rounded-xl bg-violet-50 dark:bg-violet-950/40">
                                            <div class="flex justify-between text-xs font-semibold mb-1.5">
                                                <span>Processing in browser Web Worker (Zero Server Upload)</span>
                                                <span>${pct}%</span>
                                            </div>
                                            <div class="w-full h-2 bg-violet-200 dark:bg-violet-900 rounded-full overflow-hidden"><div class="h-full bg-violet-600" style="width:${pct}%"></div></div>
                                        </div>
                                    `;
                                }
                            },
                        });
                    }

                    const baseName = file.name.replace(/\.[^.]+$/, '') || 'converted';
                    const outName = `${baseName}.${targetFormat}`;
                    triggerBlobDownloadAndRevoke(outBlob, outName);

                    if (progressBox) {
                        progressBox.innerHTML = `
                            <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-sm text-emerald-800 dark:text-emerald-200">
                                <strong>Converted in your browser!</strong> ${escapeHtml(outName)} (${formatBytes(outBlob.size)}) — zero files uploaded to server.
                            </div>
                        `;
                    }
                    return;
                } catch {
                    // Fall back to server FFmpeg if client WASM encounters an unsupported codec
                }
            }
        }

        if (progressBox) {
            progressBox.classList.remove('hidden');
            progressBox.innerHTML = `<div class="p-4 rounded-xl bg-violet-50 dark:bg-violet-950/40 text-sm text-violet-800 dark:text-violet-200">Uploading to temporary server fallback...</div>`;
        }

        try {
            const endpoint = isInspector ? '/api/v1/media/inspect-upload' : '/api/v1/media/convert';
            const res = await fetch(endpoint, { method: 'POST', body: fd });
            const json = await res.json();
            if (!res.ok) throw new Error(json.message || 'Operation failed.');

            if (isInspector && inspectBox) {
                progressBox?.classList.add('hidden');
                inspectBox.classList.remove('hidden');
                inspectBox.innerHTML = `<pre class="p-4 rounded-xl bg-slate-900 text-slate-100 text-xs overflow-x-auto">${escapeHtml(JSON.stringify(json.data, null, 2))}</pre>`;
                return;
            }

            const jobId = json.data.job_id;
            const poll = setInterval(async () => {
                const sRes = await fetch(`/api/v1/jobs/${jobId}/status`);
                const sJson = await sRes.json();
                if (!sRes.ok) return;
                const job = sJson.data;

                if (job.status === 'ready' && job.download_url) {
                    clearInterval(poll);
                    const a = document.createElement('a');
                    a.href = job.download_url;
                    a.download = job.output_filename || '';
                    a.style.display = 'none';
                    document.body.appendChild(a);
                    a.click();
                    a.remove();
                    progressBox.classList.add('hidden');
                } else if (job.status === 'failed') {
                    clearInterval(poll);
                    progressBox.innerHTML = `<div class="p-4 rounded-xl bg-red-50 dark:bg-red-950/40 text-sm text-red-700 dark:text-red-200">${escapeHtml(job.error_message || 'Conversion failed.')}</div>`;
                } else {
                    progressBox.innerHTML = `
                        <div class="p-4 rounded-xl bg-violet-50 dark:bg-violet-950/40">
                            <div class="flex justify-between text-xs font-semibold mb-1.5"><span>${escapeHtml(job.status_message)}</span><span>${job.progress}%</span></div>
                            <div class="w-full h-2 bg-violet-200 dark:bg-violet-900 rounded-full overflow-hidden"><div class="h-full bg-violet-600" style="width:${job.progress}%"></div></div>
                        </div>
                    `;
                }
            }, 900);
        } catch (err) {
            if (progressBox) {
                progressBox.innerHTML = `<div class="p-4 rounded-xl bg-red-50 dark:bg-red-950/40 text-sm text-red-700 dark:text-red-200">${escapeHtml(err.message)}</div>`;
            }
        }
    });
}
