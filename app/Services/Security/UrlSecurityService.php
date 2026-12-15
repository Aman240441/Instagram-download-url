<?php

namespace App\Services\Security;

use InvalidArgumentException;

class UrlSecurityService
{
    private const ALLOWED_SCHEMES = ['http', 'https'];

    private const TRACKING_PARAMS = [
        'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'utm_id',
        'fbclid', 'gclid', 'dclid', 'msclkid', 'mc_cid', 'mc_eid',
        'igshid', 'igsh', 'si', 'feature', 'pp', 'ab_channel',
        's', 't', 'ref_src', 'ref_url', 'share_id', 'app', 'sender_device',
    ];

    /**
     * Validate URL syntax, protocol, and ensure it does not resolve to private/internal/loopback/metadata IPs.
     */
    public function validateAndAssertSafe(string $url): string
    {
        $url = trim($url);
        if ($url === '' || strlen($url) > 2048) {
            throw new InvalidArgumentException('Please provide a valid URL (max 2048 characters).');
        }

        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            throw new InvalidArgumentException('The provided URL format is invalid.');
        }

        $parts = parse_url($url);
        if (!$parts || empty($parts['scheme']) || empty($parts['host'])) {
            throw new InvalidArgumentException('URL must include a valid protocol and host.');
        }

        $scheme = strtolower($parts['scheme']);
        if (!in_array($scheme, self::ALLOWED_SCHEMES, true)) {
            throw new InvalidArgumentException('Only HTTP and HTTPS URLs are supported.');
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            throw new InvalidArgumentException('URLs containing embedded credentials are not allowed.');
        }

        $host = strtolower(trim($parts['host'], '[]'));
        if ($host === 'localhost' || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            throw new InvalidArgumentException('Local and internal network addresses are not permitted.');
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            if (!$this->isPublicIp($host)) {
                throw new InvalidArgumentException('Private, loopback, or reserved IP addresses are not permitted.');
            }
        } else {
            $ips = $this->resolveHostIps($host);
            if (empty($ips)) {
                throw new InvalidArgumentException('Could not resolve the target hostname.');
            }
            foreach ($ips as $ip) {
                if (!$this->isPublicIp($ip)) {
                    throw new InvalidArgumentException('The target domain resolves to a restricted internal IP address.');
                }
            }
        }

        return $url;
    }

    /**
     * Strip common tracking query parameters while preserving essential media parameters.
     */
    public function normalizeUrl(string $url): string
    {
        $parts = parse_url(trim($url));
        if (!$parts) {
            return trim($url);
        }

        $scheme = strtolower($parts['scheme'] ?? 'https');
        $host = strtolower($parts['host'] ?? '');
        $port = isset($parts['port']) ? ':' . $parts['port'] : '';
        $path = $parts['path'] ?? '';

        $query = '';
        if (!empty($parts['query'])) {
            parse_str($parts['query'], $params);
            foreach (self::TRACKING_PARAMS as $param) {
                unset($params[$param]);
            }
            if (!empty($params)) {
                $query = '?' . http_build_query($params);
            }
        }

        return "{$scheme}://{$host}{$port}{$path}{$query}";
    }

    public function isPublicIp(string $ip): bool
    {
        // Reject private, reserved, loopback, link-local (including AWS/GCP/Azure 169.254.169.254)
        $flags = FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE;
        if (filter_var($ip, FILTER_VALIDATE_IP, $flags) === false) {
            return false;
        }

        // Explicitly block CGNAT 100.64.0.0/10 and IPv6 ULA/link-local
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $long = ip2long($ip);
            if ($long === false) {
                return false;
            }
            // 100.64.0.0/10
            if (($long & 0xFFC00000) === 0x64400000) {
                return false;
            }
            // 169.254.0.0/16
            if (($long & 0xFFFF0000) === 0xA9FE0000) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array<int, string>
     */
    private function resolveHostIps(string $host): array
    {
        $ips = [];
        $recordsA = @dns_get_record($host, DNS_A);
        if (is_array($recordsA)) {
            foreach ($recordsA as $record) {
                if (!empty($record['ip'])) {
                    $ips[] = $record['ip'];
                }
            }
        }

        $recordsAAAA = @dns_get_record($host, DNS_AAAA);
        if (is_array($recordsAAAA)) {
            foreach ($recordsAAAA as $record) {
                if (!empty($record['ipv6'])) {
                    $ips[] = $record['ipv6'];
                }
            }
        }

        if (empty($ips)) {
            $resolved = @gethostbynamel($host);
            if (is_array($resolved)) {
                $ips = $resolved;
            }
        }

        return array_values(array_unique($ips));
    }
}
