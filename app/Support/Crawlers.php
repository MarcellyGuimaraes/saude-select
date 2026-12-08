<?php

namespace App\Support;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;

/**
 * Reconhece robôs (verificação de anúncio do Google/Meta, buscadores, ferramentas) para que
 * eles não entrem na contagem de visitantes do painel do funil.
 */
final class Crawlers
{
    private const USER_AGENT = '/bot|crawl|spider|slurp|headless|lighthouse|adsbot|inspectiontool|facebookexternalhit|meta-externalads|preview|prefetch|monitor|uptime|curl|wget|python|go-http|java\/|libwww|axios|node-fetch|scanner/i';

    /** Faixas de IP públicas do Google e da Meta (de onde saem as verificações de anúncio). */
    private const RANGES = [
        // Google
        '2001:4860::/32', '2404:6800::/32', '2607:f8b0::/32', '2800:3f0::/32', '2a00:1450::/32', '2c0f:fb50::/32',
        '74.125.0.0/16', '66.249.64.0/19', '64.233.160.0/19', '72.14.192.0/18', '209.85.128.0/17',
        '142.250.0.0/15', '172.217.0.0/16', '216.58.192.0/19', '108.177.0.0/17', '173.194.0.0/16', '66.102.0.0/20',
        // Meta
        '2a03:2880::/32',
        '31.13.24.0/21', '31.13.64.0/18', '66.220.144.0/20', '69.63.176.0/20', '69.171.224.0/19',
        '157.240.0.0/16', '173.252.64.0/18', '179.60.192.0/22', '185.89.218.0/23', '204.15.20.0/22',
        '102.132.96.0/19', '129.134.0.0/16',
    ];

    public static function isCrawler(Request $request): bool
    {
        $ua = (string) $request->userAgent();
        if ($ua === '' || preg_match(self::USER_AGENT, $ua) === 1) {
            return true;
        }

        // atrás de proxy/CDN o IP real pode vir em cabeçalhos; confere todos os candidatos
        $candidatos = array_filter([
            $request->ip(),
            trim(explode(',', (string) $request->header('X-Forwarded-For'))[0]),
            (string) $request->header('CF-Connecting-IP'),
        ]);

        foreach ($candidatos as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP) && IpUtils::checkIp($ip, self::RANGES)) {
                return true;
            }
        }

        return false;
    }
}
