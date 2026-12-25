/**
 * Client-Side Privacy-First Media Processor
 * - Detects browser capabilities, memory, and file size before processing.
 * - Uses Canvas/ImageBitmap for instant JPG/PNG/WEBP image conversion.
 * - Lazy-loads FFmpeg.wasm in a Web Worker ONLY when needed.
 * - Releases virtual FS memory and revokes Blob URLs immediately after download.
 */

let ffmpegInstance = null;

export function assessClientCapability(fileSizeBytes, operation, targetFormat) {
    const fmt = (targetFormat || '').toLowerCase();

    // Browser Canvas handles JPG/PNG/WEBP images locally without loading FFmpeg.wasm
    if ((operation === 'convert_image' || operation === 'compress_image') && ['jpg', 'jpeg', 'png', 'webp'].includes(fmt)) {
        if (typeof createImageBitmap === 'function' && (!fileSizeBytes || fileSizeBytes <= 50 * 1024 * 1024)) {
            return { supported: true, engine: 'canvas' };
        }
    }

    // AVIF encoding in browser canvas is inconsistent; use server FFmpeg fallback
    if (fmt === 'avif') {
        return { supported: false, reason: 'AVIF encoding uses server-side FFmpeg fallback for compatibility.' };
    }

    if (typeof WebAssembly !== 'object' || typeof Worker === 'undefined') {
        return { supported: false, reason: 'Browser lacks WebAssembly or Web Worker support.' };
    }

    const deviceMemGb = navigator.deviceMemory || 4;
    const maxClientBytes = deviceMemGb >= 4 ? 120 * 1024 * 1024 : 50 * 1024 * 1024;

    if (fileSizeBytes && fileSizeBytes > maxClientBytes) {
        return {
            supported: false,
            reason: `File exceeds browser memory budget (${Math.round(maxClientBytes / 1048576)} MB). Using secure server fallback.`,
        };
    }

    return { supported: true, engine: 'ffmpeg-wasm' };
}

async function getFfmpeg(onLog) {
    if (ffmpegInstance && ffmpegInstance.loaded) {
        return ffmpegInstance;
    }

    const { FFmpeg } = await import('@ffmpeg/ffmpeg');
    const ffmpeg = new FFmpeg();

    if (onLog) {
        ffmpeg.on('log', ({ message }) => onLog(message));
    }

    await ffmpeg.load({
        coreURL: '/vendor/ffmpeg/ffmpeg-core.js',
        wasmURL: '/vendor/ffmpeg/ffmpeg-core.wasm',
    });

    ffmpegInstance = ffmpeg;
    return ffmpeg;
}

export async function processImageInBrowser(fileOrBlob, targetFormat, quality = 90) {
    const bitmap = await createImageBitmap(fileOrBlob);
    const canvas = document.createElement('canvas');
    canvas.width = bitmap.width;
    canvas.height = bitmap.height;
    const ctx = canvas.getContext('2d');
    ctx.drawImage(bitmap, 0, 0);
    bitmap.close();

    const mimeMap = {
        jpg: 'image/jpeg',
        jpeg: 'image/jpeg',
        png: 'image/png',
        webp: 'image/webp',
    };
    const mime = mimeMap[targetFormat.toLowerCase()] || 'image/png';
    const q = Math.max(0.1, Math.min(1, quality / 100));

    const outBlob = await new Promise((resolve, reject) => {
        canvas.toBlob((blob) => {
            if (blob) resolve(blob);
            else reject(new Error('Browser image conversion failed.'));
        }, mime, q);
    });

    return outBlob;
}

export async function processWithFfmpegWasm({
    inputPrimary,
    inputSecondary = null,
    primaryName = 'input.mp4',
    secondaryName = 'audio.m4a',
    operation,
    targetFormat,
    bitrateKbps = 192,
    crf = 28,
    videoOnly = false,
    onProgress,
}) {
    const { fetchFile } = await import('@ffmpeg/util');
    const ffmpeg = await getFfmpeg();

    const progressHandler = ({ progress }) => {
        if (onProgress && Number.isFinite(progress)) {
            onProgress(Math.min(99, Math.max(1, Math.round(progress * 100))));
        }
    };
    ffmpeg.on('progress', progressHandler);

    const outExt = (targetFormat || 'mp4').toLowerCase();
    const outName = `akaria_out.${outExt}`;

    try {
        await ffmpeg.writeFile(primaryName, await fetchFile(inputPrimary));
        if (inputSecondary) {
            await ffmpeg.writeFile(secondaryName, await fetchFile(inputSecondary));
        }

        let args = [];
        if ((operation === 'merge' || operation === 'replace_audio') && inputSecondary) {
            const aCodec = outExt === 'webm' ? 'libopus' : 'aac';
            args = ['-i', primaryName, '-i', secondaryName, '-map', '0:v:0', '-map', '1:a:0', '-c:v', 'copy', '-c:a', aCodec, '-shortest', outName];
        } else if (operation === 'remove_audio') {
            if (outExt === 'webm') {
                args = ['-i', primaryName, '-c:v', 'libvpx', '-an', outName];
            } else {
                args = ['-i', primaryName, '-c:v', 'copy', '-an', outName];
            }
        } else if (operation === 'extract_audio' || operation === 'convert_audio' || operation === 'compress_audio') {
            const codecArgs = {
                mp3: ['-c:a', 'libmp3lame', '-b:a', `${bitrateKbps || 192}k`],
                m4a: ['-c:a', 'aac', '-b:a', `${bitrateKbps || 192}k`],
                aac: ['-c:a', 'aac', '-b:a', `${bitrateKbps || 192}k`],
                wav: ['-c:a', 'pcm_s16le'],
                flac: ['-c:a', 'flac'],
                ogg: ['-c:a', 'libvorbis', '-b:a', `${bitrateKbps || 192}k`],
                opus: ['-c:a', 'libopus', '-b:a', `${bitrateKbps || 128}k`],
            }[outExt] || ['-c:a', 'libmp3lame', '-b:a', '192k'];

            args = ['-i', primaryName, '-vn', ...codecArgs, outName];
        } else if (operation === 'compress_video') {
            args = ['-i', primaryName, '-c:v', 'libx264', '-preset', 'veryfast', '-crf', String(crf || 28), '-c:a', 'aac', '-b:a', '128k', outName];
        } else {
            // Video conversion / video-only
            args = ['-i', primaryName];
            if (videoOnly) {
                args.push('-c:v', 'copy', '-an');
            } else if (outExt === 'webm') {
                args.push('-c:v', 'libvpx', '-c:a', 'libvorbis');
            } else {
                args.push('-c:v', 'copy', '-c:a', 'copy');
            }
            args.push(outName);
        }

        const exitCode = await ffmpeg.exec(args);
        if (exitCode !== 0) {
            throw new Error('FFmpeg.wasm exited with an error.');
        }

        const data = await ffmpeg.readFile(outName);
        return new Blob([data.buffer], { type: 'application/octet-stream' });
    } finally {
        ffmpeg.off('progress', progressHandler);
        try { await ffmpeg.deleteFile(primaryName); } catch {}
        if (inputSecondary) {
            try { await ffmpeg.deleteFile(secondaryName); } catch {}
        }
        try { await ffmpeg.deleteFile(outName); } catch {}
    }
}

export function triggerBlobDownloadAndRevoke(blob, filename) {
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    a.remove();
    // Revoke Blob URL shortly after browser initiates download
    setTimeout(() => URL.revokeObjectURL(url), 10000);
}
