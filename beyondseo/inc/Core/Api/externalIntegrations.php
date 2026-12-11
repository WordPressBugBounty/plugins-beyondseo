<?php
declare(strict_types=1);
if ( ! defined( 'ABSPATH' ) ) exit; // Exit if accessed directly

return [
    'collectorsApi'         => '%s/wp-json/rankingcoach/api/onboarding/retrieveDataFromCollectors',
	'baseUrl'               => 'https://%s.rankingcoach.com/app/api/client/integrations/wordpress/',
    'register'              => 'https://%s.rankingcoach.com/app/api/public/',
    'publicApi'             => 'https://%s.rankingcoach.com/app/api/public/integrations/wordpress/',
	'refreshUrl'            => 'https://%s.rankingcoach.com/app/api/client/common/auth/account/',
	'iframeUrl'             => 'https://%s.rankingcoach.com/customer/index/?do=cls&locale=%s&noCache=1&debug=1&projectId=%d&sessionId=%s&parentOrigin=%s&jwtSource=internal_requests&jwtToken=%s',
    'iframeMapUrl'          => 'https://%s.rankingcoach.com/customer/client/redirect?do=cls&locationId=%d&jwtSource=internal_requests&jwtToken=%s&redirect_url=https://%s.rankingcoach.com/%s/business-info?accessTokenInFragment=1#accessToken=%s',
    'codeUrl'               => 'https://%s.rankingcoach.com/%s/c/%s?redirecturl=%s',
    // Deep link into the app after a JWT login; the last placeholder is the url-encoded target (project path)
    'iframeDeepLinkUrl'     => 'https://%s.rankingcoach.com/customer/client/redirect?do=cls&sessionId=%s&parentOrigin=%s&jwtSource=internal_requests&jwtToken=%s&redirect_url=%s',
	'devEnv'                => 'testing',
    'liveEnv'               => 'wp'
];
