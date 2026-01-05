<?php

namespace App\Middlewares;

use flight\Engine;

/**
 * Class CsrfMiddleware
 * @package App\Middlewares
 */
class CsrfMiddleware
{
    protected Engine $app;

    /**
     * CsrfMiddleware constructor.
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
        $request = $this->app->request();
        $method = $request->method;
        
        // Проверка CSRF для POST запросов
        if ($method === 'POST') {
            $token = $request->data->csrf_token ?? null;
            $sessionToken = $_SESSION['csrf_token'] ?? null;
            
            if ($token === null || $token !== $sessionToken) {
                $this->app->halt(403, 'Invalid CSRF token');
            }
        }
        
        // Проверка CSRF для GET запросов с изменением данных
        if ($method === 'GET') {
            $urlPath = parse_url($request->url, PHP_URL_PATH) ?: $request->url;
            if (in_array($urlPath, ['/generate', '/fall', '/eat'])) {
                $token = $request->query->csrf_token ?? null;
                $sessionToken = $_SESSION['csrf_token'] ?? null;
                
                if ($token === null || $token !== $sessionToken) {
                    $this->app->halt(403, 'Invalid CSRF token');
                }
            }
        }
    }
}