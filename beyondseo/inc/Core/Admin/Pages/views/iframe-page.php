<?php
declare(strict_types=1);
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

use RankingCoach\Inc\Core\Admin\AdminManager;

if ($beyondSeoOpenPageInNewTabv ?? false): ?>
<div style="padding: 40px; text-align: center; background: #fff;">
    <p><?php esc_html_e('Opening RankingCoach dashboard in a new tab...', 'beyondseo'); ?></p>
</div>
<?php
    $beyondSeoIframeUrlJs = wp_json_encode($beyondSeoIframeUrl ?? '');
    $beyondSeoMainUrlJs = esc_url(AdminManager::getPageUrl(AdminManager::PAGE_MAIN));
    $beyondSeoReturnUrlJs = esc_url(AdminManager::getPageUrl(AdminManager::PAGE_MAIN));

    $beyondSeoIframePageScript = "
    // Open dashboard in new tab
    const iframeUrl = {$beyondSeoIframeUrlJs};
    const mainUrl = '{$beyondSeoMainUrlJs}';
    let returnUrl = '{$beyondSeoReturnUrlJs}';
    const newWindow = window.open(iframeUrl, '_blank');
    ";

    $beyondSeoIframePageScript .= "
    // Check if popup was blocked
    if (!newWindow || newWindow.closed || typeof newWindow.closed === 'undefined') {
        alert('Popup blocked! Please allow popups for this site and try again.');
    }
    else {
        // Redirect to main page after a short delay to allow popup to load
        setTimeout(function() {
            window.location.href = returnUrl;
        }, 1000);
    }
    ";

    // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.NotInFooter
    wp_register_script( 'rc-iframe-script', false, [], RANKINGCOACH_VERSION );
    // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.NotInFooter
    wp_enqueue_script( 'rc-iframe-script', false, [], RANKINGCOACH_VERSION );
    wp_add_inline_script( 'rc-iframe-script', $beyondSeoIframePageScript );
?>
<?php else: ?>
<?php
    $beyondSeoIframePageCss = "
    .notice, .notice-warning, .update-nag, .updated, .error, .is-dismissible, .inline {
        display: none !important;
    }
    #wpbody-content {
        background: #fff;
    }
    .rc-skeleton-container {
        position: fixed;
        top: 28px;
        left: 142px;
        width: 100%;
        height: 100%;
        background: #fff;
        display: flex;
        padding: 40px;
        box-sizing: border-box;
        /* z-index: 99999; */
    }
    .rc-skeleton-sidebar {
        width: 220px;
        min-width: 220px;
        background: #f1f1f1;
        margin-right: 20px;
        border-radius: 4px;
    }
    .rc-skeleton-content {
        flex: 1;
        padding: 10px;
    }
    .rc-skeleton-pulse {
        background: linear-gradient(90deg, #eee 25%, #f5f5f5 50%, #eee 75%);
        background-size: 200% 100%;
        animation: rc-pulse 1.5s infinite;
        border-radius: 4px;
    }
    .rc-skeleton-menu-item {
        height: 24px;
        margin: 16px;
        border-radius: 4px;
    }
    .rc-skeleton-header {
        height: 32px;
        margin-bottom: 24px;
        width: 50%;
    }
    .rc-skeleton-card {
        height: 120px;
        margin-bottom: 20px;
        border-radius: 8px;
    }
    .rc-skeleton-row {
        height: 20px;
        margin-bottom: 12px;
        border-radius: 4px;
    }
    .rc-skeleton-button {
        height: 40px;
        width: 120px;
        margin-top: 20px;
        border-radius: 4px;
    }
    .rc-w-90 { width: 90%; }
    .rc-w-80 { width: 80%; }
    .rc-w-70 { width: 70%; }
    .rc-w-60 { width: 60%; }
    .rc-w-50 { width: 50%; }

    @keyframes rc-pulse {
        0%   { background-position: 200% 0; }
        100% { background-position: -200% 0; }
    }
    #rc-gsc-toast {
        position: fixed;
        right: 24px;
        bottom: 24px;
        z-index: 100000;
        max-width: 420px;
        background: #fff;
        border: 1px solid #c3c4c7;
        border-left: 4px solid #00a32a;
        border-radius: 4px;
        box-shadow: 0 4px 16px rgba(0, 0, 0, .15);
        padding: 12px 40px 12px 16px;
        font-size: 13px;
        line-height: 1.5;
        color: #1d2327;
    }
    #rc-gsc-toast[hidden] { display: none; }
    #rc-gsc-toast p { margin: 0 0 6px; }
    #rc-gsc-toast p:last-child { margin-bottom: 0; }
    #rc-gsc-toast .rc-gsc-toast-close {
        position: absolute;
        top: 6px;
        right: 6px;
        border: 0;
        background: none;
        cursor: pointer;
        font-size: 18px;
        line-height: 1;
        color: #646970;
        padding: 4px;
    }
    ";
    wp_register_style( 'rc-iframe-style', false, [], RANKINGCOACH_VERSION );
    wp_enqueue_style( 'rc-iframe-style', false, [], RANKINGCOACH_VERSION );
    wp_add_inline_style( 'rc-iframe-style', $beyondSeoIframePageCss );
?>

<div id="rc-seo-iframe-wrap" style="position: relative; border: none; outline: 0;">
    <div id="rc-seo-iframe-loader" class="rc-skeleton-container">
        <!-- Sidebar Menu -->
        <div class="rc-skeleton-sidebar">
            <div class="rc-skeleton-menu-item rc-skeleton-pulse"></div>
            <div class="rc-skeleton-menu-item rc-skeleton-pulse"></div>
            <div class="rc-skeleton-menu-item rc-skeleton-pulse"></div>
            <div class="rc-skeleton-menu-item rc-skeleton-pulse"></div>
            <div class="rc-skeleton-menu-item rc-skeleton-pulse"></div>
            <div class="rc-skeleton-menu-item rc-skeleton-pulse"></div>
            <div class="rc-skeleton-menu-item rc-skeleton-pulse"></div>
        </div>

        <!-- Main Content -->
        <div class="rc-skeleton-content">
            <div class="rc-skeleton-header rc-skeleton-pulse"></div>
            <div class="rc-skeleton-card rc-skeleton-pulse"></div>

            <div class="rc-skeleton-row rc-skeleton-pulse rc-w-90"></div>
            <div class="rc-skeleton-row rc-skeleton-pulse rc-w-80"></div>
            <div class="rc-skeleton-row rc-skeleton-pulse rc-w-70"></div>

            <div class="rc-skeleton-card rc-skeleton-pulse"></div>

            <div class="rc-skeleton-row rc-skeleton-pulse rc-w-60"></div>
            <div class="rc-skeleton-row rc-skeleton-pulse rc-w-50"></div>

            <div class="rc-skeleton-button rc-skeleton-pulse"></div>
        </div>
    </div>

    <?php if (!empty($beyondSeoGscReturn)): ?>
    <div id="rc-gsc-toast" role="status" hidden>
        <button type="button" class="rc-gsc-toast-close" aria-label="<?php esc_attr_e('Dismiss', 'beyondseo'); ?>">&times;</button>
        <p><strong><?php esc_html_e("Google's verification code is saved on your site.", 'beyondseo'); ?></strong></p>
        <?php if (!empty($beyondSeoGscDeepLinked)): ?>
        <p><?php esc_html_e('Click "Finish verification" in Search Console to let Google check your site.', 'beyondseo'); ?></p>
        <?php else: ?>
        <p><?php esc_html_e('Open SEO > Google Insights > Search Console and click "Finish verification" to let Google check your site.', 'beyondseo'); ?></p>
        <?php endif; ?>
        <p><?php esc_html_e('Using a caching plugin? Clear its cache first so Google sees the new tag.', 'beyondseo'); ?></p>
    </div>
    <?php endif; ?>
    <iframe id="rc-seo-iframe"
            name="rc-wp-seo"
            src="<?php echo esc_url($beyondSeoIframeUrl ?? ''); ?>"
            width="100%"
            height="100%"
            style="visibility: hidden;"
            allow="fullscreen; picture-in-picture"
            allowfullscreen
            onload="window.rc_cookie_handleIframeLoaded && window.rc_cookie_handleIframeLoaded()"></iframe>
</div>
<?php endif; ?>