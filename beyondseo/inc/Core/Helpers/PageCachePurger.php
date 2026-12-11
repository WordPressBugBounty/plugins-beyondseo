<?php
declare(strict_types=1);

namespace RankingCoach\Inc\Core\Helpers;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

use Throwable;

/**
 * Best-effort purge of the homepage in the common page-cache plugins.
 *
 * Google fetches the homepage right after a verification code is saved; a cached copy would not carry the new tag.
 * Host-level caches cannot be purged from here, so callers still show a cache hint to the user.
 */
final class PageCachePurger
{
    public static function purgeHome(): void
    {
        $home = home_url('/');

        try {
            if (function_exists('rocket_clean_home')) {
                rocket_clean_home();
            }
            if (function_exists('w3tc_flush_url')) {
                w3tc_flush_url($home);
            }
            if (function_exists('wpsc_delete_url_cache')) {
                wpsc_delete_url_cache($home);
            } elseif (function_exists('wp_cache_clear_cache')) {
                wp_cache_clear_cache(); // older WP Super Cache has no URL-scoped purge
            }
            if (function_exists('sg_cachepress_purge_cache')) {
                sg_cachepress_purge_cache($home);
            }
            if (function_exists('wpfc_clear_all_cache')) {
                wpfc_clear_all_cache(false); // WP Fastest Cache has no home-only purge; keep its minified assets
            }
            if (function_exists('cache_enabler_clear_page_cache_by_url')) {
                cache_enabler_clear_page_cache_by_url($home);
            }
            do_action('litespeed_purge_url', $home);
            do_action('rankingcoach_purge_home_cache', $home);
        } catch (Throwable) {
            // A cache plugin that throws must not fail the settings save.
        }
    }
}
