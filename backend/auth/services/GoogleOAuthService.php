<?php

class GoogleOAuthService
{
    /** The Google sign-in page URL the browser is sent to. */
    public static function authUrl($state)
    {
        return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
            'client_id'     => config('google.client_id'),
            'redirect_uri'  => config('google.redirect_uri'),
            'response_type' => 'code',
            'scope'         => 'openid email profile',
            'state'         => $state,
            'prompt'        => 'select_account',
        ]);
    }

    /**
     * Swaps the ?code= from Google for the person's profile.
     * Returns an array (sub, email, name, given_name, family_name, picture) or null on any failure.
     */
    public static function profileFromCode($code)
    {
        $ch = curl_init('https://oauth2.googleapis.com/token');
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => http_build_query([
                'code'          => $code,
                'client_id'     => config('google.client_id'),
                'client_secret' => config('google.client_secret'),
                'redirect_uri'  => config('google.redirect_uri'),
                'grant_type'    => 'authorization_code',
            ]),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
        ]);
        $body = curl_exec($ch);
        $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($body === false || $http !== 200) {
            return null;
        }

        $data    = json_decode($body, true);
        $idToken = $data['id_token'] ?? null;
        if (!$idToken) {
            return null;
        }

        // The token came straight from Google over HTTPS using our secret,
        // so it can be trusted without checking its signature. We still check its claims.
        $parts = explode('.', $idToken);
        if (count($parts) !== 3) {
            return null;
        }
        $claims = json_decode(base64_decode(strtr($parts[1], '-_', '+/')), true);
        if (!is_array($claims)) {
            return null;
        }

        $issuerOk   = in_array($claims['iss'] ?? '', ['https://accounts.google.com', 'accounts.google.com'], true);
        $audienceOk = ($claims['aud'] ?? '') === config('google.client_id');
        $notExpired = ($claims['exp'] ?? 0) > time();
        $verified   = ($claims['email_verified'] ?? false) === true || ($claims['email_verified'] ?? '') === 'true';

        if (!$issuerOk || !$audienceOk || !$notExpired || !$verified
            || empty($claims['sub']) || empty($claims['email'])) {
            return null;
        }

        return $claims;
    }
}