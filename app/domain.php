<?php
declare(strict_types=1);

/**
 * Domain availability via public RDAP. Fixed registry hosts only (SSRF-safe:
 * the user supplies a validated label + TLD from an allow-list, never a URL).
 * A 404 means "no RDAP record found" — likely available, to confirm at a
 * registrar. Any provider failure returns status "unknown", never a guess.
 * Domain status is NOT trademark clearance.
 */

function allowed_tlds(): array
{
    return ['com', 'in', 'co.in', 'net', 'org', 'io', 'co', 'app', 'biz', 'store'];
}

function valid_domain_label(string $label): bool
{
    return (bool)preg_match('/^[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?$/', $label);
}

function rdap_url(string $domain, string $tld): string
{
    if (in_array($tld, ['com', 'net'], true)) {
        return 'https://rdap.verisign.com/' . $tld . '/v1/domain/' . $domain;
    }
    return 'https://rdap.org/domain/' . $domain;
}

/** @return array{domain:string,status:string,message:string,checked_at:string} */
function check_domain(string $label, string $tld): array
{
    $label = strtolower(trim($label));
    $tld = strtolower(trim($tld));
    $now = gmdate('Y-m-d H:i:s') . ' UTC';
    if (!valid_domain_label($label) || !in_array($tld, allowed_tlds(), true)) {
        return ['domain' => $label . '.' . $tld, 'status' => 'invalid',
                'message' => 'Invalid domain label or unsupported TLD.', 'checked_at' => $now];
    }
    $domain = $label . '.' . $tld;
    $url = rdap_url($domain, $tld);
    $code = 0;
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8,
            CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 3,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_HTTPHEADER => ['Accept: application/rdap+json'],
            CURLOPT_USERAGENT => 'NameForgeAI/1.0 RDAP check',
        ]);
        curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
    } else {
        $ctx = stream_context_create(['http' => ['timeout' => 8, 'ignore_errors' => true,
            'header' => "Accept: application/rdap+json\r\n"]]);
        @file_get_contents($url, false, $ctx);
        foreach ($http_response_header ?? [] as $h) {
            if (preg_match('#^HTTP/\S+ (\d+)#', $h, $m)) $code = (int)$m[1];
        }
    }
    if ($code === 200) {
        return ['domain' => $domain, 'status' => 'registered',
                'message' => 'Registered (RDAP record found).', 'checked_at' => $now];
    }
    if ($code === 404) {
        return ['domain' => $domain, 'status' => 'likely_available',
                'message' => 'No RDAP record found — likely available. Confirm price/availability at a registrar; this is not trademark clearance.',
                'checked_at' => $now];
    }
    return ['domain' => $domain, 'status' => 'unknown',
            'message' => 'Availability unknown — registry lookup failed. Try again later.',
            'checked_at' => $now];
}
