<?php
declare(strict_types=1);

namespace RankingCoach\Inc\Core\Admin\Pages;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use RankingCoach\Inc\Core\Admin\AdminManager;
use RankingCoach\Inc\Core\Helpers\WordpressHelpers;
use RankingCoach\Inc\Core\Settings\SettingsManager;

/**
 * The Google Search Console hand-off the dashboard page sends to Settings > Webmaster Tools.
 *
 * The rankingCoach app asks the plugin (postMessage "redirect_gsc") to add Google's HTML verification tag.
 * The dashboard page does not save anything itself: it navigates here with the code in the URL, and the tab
 * lets the user save it. This class validates those URL parameters once, server-side; React only reads the result.
 */
final class GscHandoff
{
    public const SOURCE = 'webapp';
    /** The page's REST nonce doubles as the hand-off nonce, so an expired one can be refreshed from core. */
    public const NONCE_ACTION = 'wp_rest';
    public const REF_RETURN = 'gsc_verify';
    /** Same character class as RestManager::sanitizeVerificationCode and the webapp's tag validation. */
    public const CODE_PATTERN = '/^[A-Za-z0-9_-]{1,100}$/';
    private const REASONS = ['new', 'replace', 'save_failed'];

    /**
     * @return array|null null when the request carries no hand-off; ['error' => ...] when it carries a refused one.
     */
    public static function fromRequest(): ?array
    {
        if (self::param('gsc_source') !== self::SOURCE) {
            return null;
        }

        $nonce = self::param('gsc_nonce');
        if ($nonce === '' || !wp_verify_nonce($nonce, self::NONCE_ACTION)) {
            return ['error' => 'invalid_link'];
        }

        $code = self::param('gsc_code');
        if (!preg_match(self::CODE_PATTERN, $code)) {
            return ['error' => 'invalid_code'];
        }

        // esc_url_raw instead of sanitize_input: the latter HTML-encodes '&' inside a URL.
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $rawSiteUrl = is_string($_GET['gsc_site_url'] ?? null) ? substr((string) wp_unslash($_GET['gsc_site_url']), 0, 500) : '';
        $siteUrl = $rawSiteUrl !== '' ? (string) esc_url_raw($rawSiteUrl, ['http', 'https']) : '';

        $reason = self::param('gsc_reason');
        if (!in_array($reason, self::REASONS, true)) {
            $reason = 'new';
        }

        $stored = (string) SettingsManager::instance()->get_option('google_verification_code', '');

        return [
            'code'           => $code,
            'siteUrl'        => $siteUrl,
            'siteUrlMatches' => $siteUrl === '' ? null : self::sameHost($siteUrl, home_url('/')),
            'alreadySaved'   => $stored === $code,
            'replacesOther'  => $stored !== '' && $stored !== $code,
            'reason'         => $reason,
            'returnUrl'      => AdminManager::getPageUrl(AdminManager::PAGE_MAIN, '&ref=' . self::REF_RETURN),
            'cancelUrl'      => AdminManager::getPageUrl(AdminManager::PAGE_MAIN),
        ];
    }

    /** A GET parameter as a string; an array (gsc_code[]=) counts as absent. */
    private static function param(string $key): string
    {
        $value = WordpressHelpers::sanitize_input('GET', $key);
        return is_string($value) ? $value : '';
    }

    /** Hosts compared without "www." and in punycode, so IDN sites and www variants count as the same site. */
    private static function sameHost(string $a, string $b): bool
    {
        $host = static function (string $url): string {
            $h = strtolower((string) wp_parse_url($url, PHP_URL_HOST));
            $h = preg_replace('/^www\./', '', $h) ?? $h;
            if (function_exists('idn_to_ascii')) {
                $ascii = idn_to_ascii($h, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46);
                if (is_string($ascii) && $ascii !== '') {
                    $h = $ascii;
                }
            }
            return $h;
        };

        return $host($a) !== '' && $host($a) === $host($b);
    }
}
