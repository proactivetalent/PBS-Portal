<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    /**
     * Indicates whether the XSRF-TOKEN cookie should be set on the response.
     *
     * @var bool
     */
    protected $addHttpCookie = true;

    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * SECURITY: the "portal/login" and "login" exemptions (added to test a
     * Railway deployment) were removed: login forms already send @csrf.
     *
     * @var array
     */
    protected $except = [
        'api/*',
        'pbs/public/api/*',
        'stripe/*',
        'portal/alerts/unsubscribe/*', // signed URL; mail apps' one-click unsubscribe can't send a CSRF token
    ];

    /**
     * Session-authenticated web routes that sit under the /api/ prefix.
     * The "api/*" exemption above was meant for the stateless JWT API, but it
     * also covered these, so a cross-site request could add or remove a
     * signed-in member's buildings and change their Stripe quantity.
     * Their only callers (portal and old site jQuery) already send _token.
     *
     * @var array
     */
    protected $alwaysVerify = [
        'api/add-property-to-user',
        'api/delete-property-from-user',
        'api/delete-single-property-from-user',
    ];

    protected function inExceptArray($request)
    {
        foreach ($this->alwaysVerify as $uri) {
            if ($request->is($uri)) {
                return false;
            }
        }

        return parent::inExceptArray($request);
    }
}
