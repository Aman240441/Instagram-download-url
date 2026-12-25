<?php

namespace App\Services\Security;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class SafeHttpClient
{
    public function __construct(
        private readonly UrlSecurityService $urlSecurity,
    ) {}

    private function caVerifyOption(): bool|string
    {
        $localBundle = storage_path('certs/cacert.pem');
        return is_file($localBundle) ? $localBundle : true;
    }

    private function curlSslOptions(): array
    {
        if (defined('CURLSSLOPT_NATIVE_CA')) {
            return [CURLOPT_SSL_OPTIONS => CURLSSLOPT_NATIVE_CA];
        }
        return [];
    }

    /**
     * Perform a safe GET request with SSRF redirect validation.
     *
     * @return array{status: int, headers: array, body: string, final_url: string}
     */
    public function get(string $url, array $headers = [], int $timeout = 15, int $maxBytes = 5_242_880): array
    {
        $currentUrl = $this->urlSecurity->validateAndAssertSafe($url);
        $maxRedirects = 5;

        for ($i = 0; $i <= $maxRedirects; $i++) {
            $response = null;
            for ($attempt = 0; $attempt < 2; $attempt++) {
                try {
                    $response = Http::withHeaders(array_merge([
                        'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
                        'Accept' => '*/*',
                    ], $headers))
                        ->withOptions([
                            'allow_redirects' => false,
                            'timeout' => $timeout,
                            'connect_timeout' => min(10, $timeout),
                            'verify' => $this->caVerifyOption(),
                            'curl' => $this->curlSslOptions(),
                        ])
                        ->get($currentUrl);
                    if ($response->status() < 500) {
                        break;
                    }
                } catch (\Throwable $e) {
                    if ($attempt === 1) {
                        throw $e;
                    }
                }
                usleep(200_000);
            }

            $status = $response->status();
            if ($status >= 300 && $status < 400 && $response->header('Location')) {
                $location = $response->header('Location');
                $nextUrl = $this->resolveRedirectUrl($currentUrl, $location);
                $currentUrl = $this->urlSecurity->validateAndAssertSafe($nextUrl);
                continue;
            }

            $body = $response->body();
            if (strlen($body) > $maxBytes) {
                throw new RuntimeException('Remote response exceeded maximum allowed metadata size.');
            }

            return [
                'status' => $status,
                'headers' => $response->headers(),
                'body' => $body,
                'final_url' => $currentUrl,
            ];
        }

        throw new RuntimeException('Too many redirects while fetching URL.');
    }

    /**
     * Resolve shortened/redirected URLs safely without downloading the full body.
     *
     * @return array{final_url: string, status: int, content_type: string|null, content_length: int|null}
     */
    public function inspectHeaders(string $url, int $timeout = 12): array
    {
        $currentUrl = $this->urlSecurity->validateAndAssertSafe($url);
        $maxRedirects = 6;

        for ($i = 0; $i <= $maxRedirects; $i++) {
            $ua = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';
            $response = Http::withHeaders([
                'User-Agent' => $ua,
            ])
                ->withOptions([
                    'allow_redirects' => false,
                    'timeout' => $timeout,
                    'connect_timeout' => min(8, $timeout),
                    'verify' => $this->caVerifyOption(),
                    'curl' => $this->curlSslOptions(),
                ])
                ->head($currentUrl);

            $status = $response->status();
            if ($status >= 300 && $status < 400 && $response->header('Location')) {
                $nextUrl = $this->resolveRedirectUrl($currentUrl, $response->header('Location'));
                $currentUrl = $this->urlSecurity->validateAndAssertSafe($nextUrl);
                continue;
            }

            // Some servers reject HEAD (405/403); try ranged GET (bytes=0-0)
            if ($status === 405 || $status === 403) {
                $getResp = Http::withHeaders([
                    'User-Agent' => $ua,
                    'Range' => 'bytes=0-0',
                ])->withOptions([
                    'allow_redirects' => false,
                    'timeout' => $timeout,
                    'verify' => $this->caVerifyOption(),
                    'curl' => $this->curlSslOptions(),
                ])->get($currentUrl);

                $getStatus = $getResp->status();
                if ($getStatus >= 300 && $getStatus < 400 && $getResp->header('Location')) {
                    $nextUrl = $this->resolveRedirectUrl($currentUrl, $getResp->header('Location'));
                    $currentUrl = $this->urlSecurity->validateAndAssertSafe($nextUrl);
                    continue;
                }

                $status = $getStatus;
                $contentType = $getResp->header('Content-Type');
                $contentRange = $getResp->header('Content-Range');
                $contentLength = $getResp->header('Content-Length');
                if ($contentRange && preg_match('/\/(\d+)$/', $contentRange, $m)) {
                    $contentLength = $m[1];
                }

                return [
                    'final_url' => $currentUrl,
                    'status' => $status,
                    'content_type' => $contentType ? strtolower(explode(';', $contentType)[0]) : null,
                    'content_length' => $contentLength ? (int) $contentLength : null,
                ];
            }

            $contentType = $response->header('Content-Type');
            $contentLength = $response->header('Content-Length');

            return [
                'final_url' => $currentUrl,
                'status' => $status,
                'content_type' => $contentType ? strtolower(explode(';', $contentType)[0]) : null,
                'content_length' => $contentLength ? (int) $contentLength : null,
            ];
        }

        throw new RuntimeException('Too many redirects while resolving URL.');
    }

    /**
     * Stream-download a remote media file to disk with size limit & progress callback.
     */
    public function downloadToFile(string $url, string $destinationPath, int $maxBytes, ?callable $onProgress = null, ?callable $shouldCancel = null, array $headers = []): int
    {
        $currentUrl = $this->urlSecurity->validateAndAssertSafe($url);

        $dir = dirname($destinationPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $fp = fopen($destinationPath, 'wb');
        if ($fp === false) {
            throw new RuntimeException('Unable to open temporary file for writing.');
        }

        $downloaded = 0;
        $ch = $this->buildDownloadCurlHandle($currentUrl, $fp, $maxBytes, $headers, $downloaded, $onProgress, $shouldCancel);

        $ok = curl_exec($ch);
        $error = curl_error($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        fclose($fp);

        if (!$ok) {
            @unlink($destinationPath);
            throw new RuntimeException($error ?: "Download failed with HTTP status {$httpCode}.");
        }

        $actualSize = filesize($destinationPath) ?: $downloaded;
        if ($actualSize > $maxBytes) {
            @unlink($destinationPath);
            throw new RuntimeException('File exceeds maximum allowed size limit.');
        }

        return $actualSize;
    }

    /**
     * Download multiple files concurrently using curl_multi_exec (e.g., video + audio streams).
     *
     * @param array<int, array{url: string, path: string, headers?: array}> $items
     */
    public function downloadManyParallel(array $items, int $maxBytesPerFile, ?callable $onProgress = null, ?callable $shouldCancel = null): void
    {
        $mh = curl_multi_init();
        $handles = [];
        $totals = [];
        $nows = [];

        try {
            foreach ($items as $idx => $item) {
                $safeUrl = $this->urlSecurity->validateAndAssertSafe($item['url']);
                $dir = dirname($item['path']);
                if (!is_dir($dir)) {
                    mkdir($dir, 0755, true);
                }
                $fp = fopen($item['path'], 'wb');
                if ($fp === false) {
                    throw new RuntimeException('Unable to open temporary file for writing.');
                }

                $downloaded = 0;
                $totals[$idx] = 0;
                $nows[$idx] = 0;

                $ch = $this->buildDownloadCurlHandle(
                    $safeUrl,
                    $fp,
                    $maxBytesPerFile,
                    $item['headers'] ?? [],
                    $downloaded,
                    function (int $dlNow, int $dlTotal) use ($idx, &$totals, &$nows, $onProgress) {
                        $nows[$idx] = $dlNow;
                        $totals[$idx] = $dlTotal;
                        if ($onProgress) {
                            $sumNow = array_sum($nows);
                            $sumTotal = array_sum($totals);
                            if ($sumTotal > 0) {
                                $onProgress($sumNow, $sumTotal);
                            }
                        }
                    },
                    $shouldCancel
                );

                curl_multi_add_handle($mh, $ch);
                $handles[$idx] = ['ch' => $ch, 'fp' => $fp, 'path' => $item['path']];
            }

            $active = null;
            do {
                $mrc = curl_multi_exec($mh, $active);
                if ($active) {
                    curl_multi_select($mh, 0.2);
                }
            } while ($active && $mrc === CURLM_OK);

            foreach ($handles as $h) {
                $err = curl_error($h['ch']);
                $code = (int) curl_getinfo($h['ch'], CURLINFO_HTTP_CODE);
                curl_multi_remove_handle($mh, $h['ch']);
                curl_close($h['ch']);
                fclose($h['fp']);

                if ($err !== '' || $code >= 400 || !is_file($h['path']) || filesize($h['path']) === 0) {
                    throw new RuntimeException($err ?: "Parallel stream download failed with HTTP {$code}.");
                }
            }
        } catch (\Throwable $e) {
            foreach ($handles as $h) {
                @curl_multi_remove_handle($mh, $h['ch']);
                @curl_close($h['ch']);
                @fclose($h['fp']);
                @unlink($h['path']);
            }
            throw $e;
        } finally {
            curl_multi_close($mh);
        }
    }

    private function buildDownloadCurlHandle(
        string $url,
        $fp,
        int $maxBytes,
        array $headers,
        int &$downloaded,
        ?callable $onProgress,
        ?callable $shouldCancel
    ) {
        $ch = curl_init($url);
        $ua = $headers['User-Agent'] ?? 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';
        $curlHeaders = [];
        if (!empty($headers['Referer'])) {
            $curlHeaders[] = 'Referer: ' . str_replace(["\r", "\n"], '', (string) $headers['Referer']);
        }
        $caOpt = $this->caVerifyOption();
        $curlOpts = [
            CURLOPT_FILE => $fp,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 4,
            CURLOPT_TIMEOUT => (int) config('mediagrab.download_timeout_seconds', 300),
            CURLOPT_CONNECTTIMEOUT => 12,
            CURLOPT_HTTP_VERSION => defined('CURL_HTTP_VERSION_2TLS') ? CURL_HTTP_VERSION_2TLS : CURL_HTTP_VERSION_1_1,
            CURLOPT_BUFFERSIZE => 524288,
            CURLOPT_TCP_KEEPALIVE => 1,
            CURLOPT_TCP_NODELAY => 1,
            CURLOPT_USERAGENT => str_replace(["\r", "\n"], '', (string) $ua),
            CURLOPT_HTTPHEADER => $curlHeaders,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_FAILONERROR => true,
            CURLOPT_NOPROGRESS => false,
            CURLOPT_PROGRESSFUNCTION => function ($resource, $dlTotal, $dlNow) use ($maxBytes, &$downloaded, $onProgress, $shouldCancel) {
                $downloaded = (int) $dlNow;
                if ($dlTotal > $maxBytes || $dlNow > $maxBytes) {
                    return 1;
                }
                if ($shouldCancel && $shouldCancel()) {
                    return 1;
                }
                if ($onProgress && $dlTotal > 0) {
                    $onProgress((int) $dlNow, (int) $dlTotal);
                }
                return 0;
            },
        ];
        if (is_string($caOpt)) {
            $curlOpts[CURLOPT_CAINFO] = $caOpt;
        }
        if (defined('CURLSSLOPT_NATIVE_CA')) {
            $curlOpts[CURLOPT_SSL_OPTIONS] = CURLSSLOPT_NATIVE_CA;
        }
        curl_setopt_array($ch, $curlOpts);
        return $ch;
    }

    private function resolveRedirectUrl(string $baseUrl, string $location): string
    {
        if (preg_match('#^https?://#i', $location)) {
            return $location;
        }
        $parts = parse_url($baseUrl);
        $scheme = $parts['scheme'] ?? 'https';
        $host = $parts['host'] ?? '';
        $port = isset($parts['port']) ? ':' . $parts['port'] : '';

        if (str_starts_with($location, '//')) {
            return "{$scheme}:{$location}";
        }
        if (str_starts_with($location, '/')) {
            return "{$scheme}://{$host}{$port}{$location}";
        }

        $basePath = dirname($parts['path'] ?? '/');
        return "{$scheme}://{$host}{$port}" . rtrim($basePath, '/') . '/' . $location;
    }
}
