<?php

namespace App\Middlewares;

use flight\Engine;

/**
 * Class SecurityHeadersMiddleware
 * @package App\middlewares
 */
class SecurityHeadersMiddleware
{
    protected Engine $app;

    /**
     * SecurityHeadersMiddleware constructor.
     * @param \flight\Engine $app
     */
    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    /**
     * @param array $params
     */
    public function before(array $params): void
    {
        $response = $this->app->response();

        // Установка заголовка X-Frame-Options для предотвращения clickjacking
        $response->header('X-Frame-Options', 'SAMEORIGIN');

        // Установка заголовка Content-Security-Policy для предотвращения XSS
        // Примечание: этот заголовок - сложный, могут разнится для вашего приложения !
        //$response->header("Content-Security-Policy", "default-src 'self'");

        // Установка заголовка X-XSS-Protection для предотвращения XSS
        $response->header('X-XSS-Protection', '1; mode=block');

        // Установка заголовка X-Content-Type-Options для предотвращения MIME sniffing(see fileType header - only)
        $response->header('X-Content-Type-Options', 'nosniff');

        // Установка заголовка Referrer-Policy для контроля количества отправляемой информации о реферере
        $response->header('Referrer-Policy', 'no-referrer-when-downgrade');

        // Установка заголовка Strict-Transport-Security для принудительного использования HTTPS
        //$response->header('Strict-Transport-Security', 'max-age=31536000; includeSubDomains; preload');

        // Установка заголовка Permissions-Policy для контроля используемых функций и API
        $response->header('Permissions-Policy', 'geolocation=()');
    }
}
