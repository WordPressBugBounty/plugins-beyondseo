// noinspection JSUnresolvedReference,JSUnusedLocalSymbols

(function ($) {
    "use strict";

    window.rankingcoach_data_site_url = RankingCoachGeneralData.site_url;
    window.rankingcoach_data_api_base_url = RankingCoachGeneralData.api_base_url;
    window.rankingcoach_data_ajax_url = RankingCoachGeneralData.ajax_url;
    window.rankingcoach_data_nonce_ts = RankingCoachGeneralData.nonce_ts;
    window.rankingcoach_data_nonce = RankingCoachGeneralData.nonce;

    // Initialize toggle text for meta box
    function initToggleText() {
        var $postbox = $("#rankingcoach-seo-analysis");
        if ($postbox.length) {
            var $handle = $postbox.find(".hndle");

            // Only add if not already added
            if ($handle.find("#rankingcoach-toggle-text").length === 0) {
                var $toggleText = $('<div id="rankingcoach-toggle-text" style="cursor: pointer; display: inline-block; margin-left: 8px;"></div>');
                $handle.append($toggleText);
                updateToggleText();
            }
        }
    }

    function updateToggleText() {
        var $postbox = $("#rankingcoach-seo-analysis");
        var $toggleText = $("#rankingcoach-toggle-text");

        if ($postbox.length && $toggleText.length) {
            if ($postbox.hasClass("closed")) {
                $toggleText.text(RankingCoachGeneralData.i18n.showMore);
            } else {
                $toggleText.text(RankingCoachGeneralData.i18n.showLess);
            }
        }
    }

    /**
     * Generate a cryptographically secure session ID
     * @returns {string} UUID v4 session identifier
     */
    window.generateSessionId = function () {
        if (typeof crypto !== 'undefined' && crypto.randomUUID) {
            return crypto.randomUUID();
        }
        // Fallback for older browsers
        return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) {
            const r = Math.random() * 16 | 0;
            const v = c === 'x' ? r : (r & 0x3 | 0x8);
            return v.toString(16);
        });
    }

    /**
     * Get current origin for parent identification
     * @returns {string} Current window origin
     */
    window.getCurrentOrigin = function() {
        return window.location.origin;
    }

    /**
     * Google Search Console tag hand-off (webapp action "redirect_gsc").
     *
     * The app inside the dashboard iframe asks the plugin to add Google's HTML verification tag. Nothing is
     * saved here: when the code is already stored the page answers at once, otherwise it navigates to
     * Settings > Webmaster Tools, where the user saves the code and is sent back to Google's check.
     */
    var RC_GSC_CODE = /\bcontent\s*=\s*["']?([A-Za-z0-9_-]{1,100})(?:["']|[\s\/>])/i;
    var RC_GSC_TAG = /<meta\b[^>]*\bname\s*=\s*["']?google-site-verification["']?/i;
    var RC_NONCE_MAX_AGE_SECONDS = 11 * 3600;
    var rcGscBusy = false;

    function rcGscExtractCode(tag) {
        if (!RC_GSC_TAG.test(tag)) return '';
        var match = tag.match(RC_GSC_CODE);
        return match ? match[1] : '';
    }

    function rcGscReply(event, requestId, success) {
        try {
            event.source.postMessage({ action: 'gsc_html_tag_saved', requestId: requestId, success: success }, event.origin);
        } catch (e) {}
    }

    // The REST nonce is minted at page render; a dashboard tab left open past its lifetime gets a fresh one from core.
    function rcRefreshRestNonce() {
        var rest = window.rankingCoachRestData;
        if (!rest || !RankingCoachGeneralData.ajax_url || typeof fetch !== 'function') return Promise.resolve(false);
        return fetch(RankingCoachGeneralData.ajax_url + '?action=rest-nonce', { credentials: 'same-origin' })
            .then(function (r) { return r.ok ? r.text() : ''; })
            .then(function (nonce) {
                nonce = (nonce || '').trim();
                if (!/^[a-f0-9]{10}$/.test(nonce)) return false;
                rest.nonce = nonce;
                RankingCoachGeneralData.nonce_ts = Math.floor(Date.now() / 1000);
                return true;
            })
            .catch(function () { return false; });
    }

    function rcGscReadStoredCode(retried) {
        var rest = window.rankingCoachRestData;
        if (!rest || !rest.restUrl || typeof fetch !== 'function') return Promise.resolve(null);
        var controller = new AbortController();
        var timer = setTimeout(function () { controller.abort(); }, 2000);
        return fetch(rest.restUrl + 'settings/google_verification_code', {
            credentials: 'same-origin',
            signal: controller.signal,
            headers: { 'X-WP-Nonce': rest.nonce }
        }).then(function (r) {
            clearTimeout(timer);
            if (r.status === 403 && !retried) {
                return rcRefreshRestNonce().then(function (ok) { return ok ? rcGscReadStoredCode(true) : null; });
            }
            if (r.status === 503) return { blocked: true };
            if (!r.ok) return null;
            return r.json().then(function (json) {
                // Plugin envelope: {success, response: {key, value}}; null lets the caller fall back to the page value
                var value = json && json.response && typeof json.response.value === 'string' ? json.response.value : null;
                return { value: value };
            });
        }).catch(function () { clearTimeout(timer); return null; });
    }

    // Only the app inside the dashboard iframe, on the origin that iframe was loaded from, may talk to the plugin.
    function rcGscIsFromApp(event) {
        var iframe = document.getElementById('rc-seo-iframe');
        if (!iframe || !iframe.contentWindow || event.source !== iframe.contentWindow) return false;
        var expectedOrigin;
        try { expectedOrigin = new URL(iframe.src).origin; } catch (e) { return false; }
        return event.origin === expectedOrigin;
    }

    // Capability probe (webapp action "gsc_enabled"): tells the app this plugin version supports the GSC hand-off.
    function rcGscReplyEnabled(event) {
        if (!rcGscIsFromApp(event)) return;
        try {
            event.source.postMessage({ action: 'gsc_enabled', value: true }, event.origin);
        } catch (e) {}
    }

    function rcGscHandle(event, data) {
        if (!rcGscIsFromApp(event)) return;
        if (rcGscBusy) return;

        var requestId = String(data.requestId || '').replace(/[^A-Za-z0-9-]/g, '').slice(0, 64);
        var tag = '';
        try { tag = atob(String(data.code || '')); } catch (e) {}
        var code = rcGscExtractCode(tag);
        if (!code) {
            rcGscReply(event, requestId, false);
            return;
        }

        var rest = window.rankingCoachRestData || {};
        var pageCode = String(rest.googleVerificationCode || '');
        if (pageCode === code) {
            rcGscReply(event, requestId, true);
            return;
        }

        rcGscBusy = true;
        rcGscReadStoredCode(false).then(function (stored) {
            if (stored && stored.blocked) {
                // Circuit breaker open: every plugin admin page redirects away, so the manual steps are the honest answer.
                rcGscBusy = false;
                rcGscReply(event, requestId, false);
                return;
            }
            var storedCode = stored && typeof stored.value === 'string' ? stored.value : pageCode;
            if (storedCode === code) {
                rcGscBusy = false;
                rcGscReply(event, requestId, true);
                return;
            }
            var nonceAge = Math.floor(Date.now() / 1000) - Number(RankingCoachGeneralData.nonce_ts || 0);
            var refresh = nonceAge > RC_NONCE_MAX_AGE_SECONDS ? rcRefreshRestNonce() : Promise.resolve(true);
            return refresh.then(function () {
                var params = new URLSearchParams({
                    page: 'rankingcoach-generalSettings',
                    section: 'webmaster',
                    gsc_source: 'webapp',
                    gsc_code: code,
                    gsc_site_url: String(data.siteUrl || '').slice(0, 500),
                    gsc_reason: storedCode ? 'replace' : 'new',
                    gsc_nonce: rest.nonce || ''
                });
                window.location.href = (RankingCoachGeneralData.admin_url || 'admin.php') + '?' + params.toString();
            });
        });
    }

    // Toast shown when the dashboard is reopened after saving Google's code (ref=gsc_verify)
    function rcGscInitToast() {
        // ref=gsc_verify is one-shot: a reload or bookmark must open the plain dashboard
        try {
            var url = new URL(window.location.href);
            if (url.searchParams.get('ref') === 'gsc_verify') {
                url.searchParams.delete('ref');
                window.history.replaceState(window.history.state, '', url);
            }
        } catch (e) {}
        var toast = document.getElementById('rc-gsc-toast');
        if (!toast) return;
        toast.hidden = false;
        var close = toast.querySelector('.rc-gsc-toast-close');
        if (close) close.addEventListener('click', function () { toast.hidden = true; });
        setTimeout(function () { toast.hidden = true; }, 45000);
    }

    // Potentially used for the upsell redirect
    window.addEventListener("message", function (event) {
        let data = event.data;
        if (!data) {
            return;
        }

        if (typeof data === "string") {
            try {
                data = JSON.parse(data);
            } catch (e) {
                return;
            }
        }

        if (!data || typeof data !== "object") {
            return;
        }

        if (data.action === 'redirect_gsc') {
            try {
                rcGscHandle(event, data);
            } catch (e) {}
            return;
        }

        if (data.action === 'gsc_enabled') {
            rcGscReplyEnabled(event);
            return;
        }

        switch (data.type) {
            case 'registration.ready':
                //
                break;

            case 'registration.complete':
                window.location.href = (RankingCoachGeneralData.admin_url || 'admin.php') + '?page=rankingcoach-main&ref=account_sync';
                break;

            case 'registration.error':
                //
                break;

            case 'registration.cancelled':
                //
                break;

            default:
                //
                //console.warn('Unknown message type:', message.type);
        }

        if (data.action === "redirect_upsell" || data.type === "redirect_upsell") {
            const rawUrl = data.relativeUrl || data.url;
            if (rawUrl && typeof rawUrl === "string") {
                const rewrittenUrl = rawUrl.replace(/page=rankingcoach-upsell/g, "page=rankingcoach-connect");
                if (rewrittenUrl.startsWith("http://") || rewrittenUrl.startsWith("https://") || rewrittenUrl.startsWith("//")) {
                    window.location.href = rewrittenUrl;
                } else {
                    window.location.href = window.location.origin + (rewrittenUrl.startsWith("/") ? "" : "/") + rewrittenUrl;
                }
            }
        }
    });

    /**
     * Called when the iframe has loaded
     */
    window.handleIframeLoaded = function () {
        // Hide loader and show iframe when it's loaded
        const loader = document.getElementById("rc-seo-iframe-loader");
        if (loader) {
            loader.style.display = "none";
        }

        const iframe = document.getElementById("rc-seo-iframe");
        if (iframe) {
            iframe.style.visibility = "visible";
        }

        // Apply the proper iframe sizing
        window.loadIframeWrap();
    };

    /**
     * Load the iframe wrap within the window context.
     */
    window.loadIframeWrap = function () {
        let iframeWrapId = "rc-seo-iframe-wrap";
        let iframeWrapDom = document.querySelector("#" + iframeWrapId);
        if (iframeWrapDom) {
            let wpContentDom = document.querySelector("#wpwrap #wpcontent");
            let wpBodyContentDom = document.querySelector("#wpbody-content");
            wpBodyContentDom.style.padding = "0";
            wpContentDom.style.paddingLeft = "0";
            iframeWrapDom.style.height = window.innerHeight - 32 + "px";
        }
    };
    window.addEventListener("resize", function () {
        let iframeWrapDom = document.querySelector("#rc-seo-iframe-wrap");
        if (iframeWrapDom) {
            iframeWrapDom.style.height = window.innerHeight - 32 + "px";
        }
    });

    /**
     * Load the iframe within the window context.
     */
    window.onload = function () {
        let wpFooterDom = document.querySelector("#wpfooter");
        if (wpFooterDom) wpFooterDom.style.display = "none";

        // Set initial sizing and make sure the iframe wrapper is visible
        let iframeWrapDom = document.querySelector("#rc-seo-iframe-wrap");
        if (iframeWrapDom) {
            let wpContentDom = document.querySelector("#wpwrap #wpcontent");
            let wpBodyContentDom = document.querySelector("#wpbody-content");
            wpBodyContentDom.style.padding = "0";
            wpContentDom.style.paddingLeft = "0";
            iframeWrapDom.style.height = window.innerHeight - 32 + "px";
        }

        // Initialize toggle text for meta box
        initToggleText();
        rcGscInitToast();
    };

    // Re-initialize after postbox toggles
    $(document).ready(function () {
        // Initialize on page load
        setTimeout(initToggleText, 100);

        // Listen for postbox toggle events
        $(document).on("click", "#rankingcoach-seo-analysis .hndle, #rankingcoach-seo-analysis .handlediv", function () {
            setTimeout(updateToggleText, 100);
        });

        // Listen for postbox state changes
        $(document).on("postbox-toggled", function () {
            setTimeout(updateToggleText, 100);
        });
    });
})(jQuery);
