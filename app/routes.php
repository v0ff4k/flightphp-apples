<?php

/**
 * Helper функция для упрощенного роутинга с автопрефиксом namespace
 * Использование: route('GET /', 'AppleController', 'index')
 * или: route('GET /', AppleController::class, 'index')
 */
if (!function_exists('route')) {
    function route(string $pattern, string $controller, string $method): void {
        // Если передан полный namespace, используем как есть
        if (strpos($controller, '\\') !== false || strpos($controller, '::class') !== false) {
            $controllerClass = str_replace('::class', '', $controller);
        } else {
            // Автопрефикс для контроллеров (используем controllers с маленькой буквы)
            $controllerClass = 'App\\Controllers\\' . $controller;
        }
        Flight::route($pattern, [$controllerClass, $method]);
    }
}

// GET маршруты
// Основной маршрут
route('GET /apple', 'AppleController', 'index');

// Редиректы (опционально, только если были внешние ссылки)
Flight::route('GET /', fn() => Flight::redirect('/apple'));
Flight::route('GET /apple/', fn() => Flight::redirect('/apple'));
Flight::route('GET /apple/index', fn() => Flight::redirect('/apple'));


// Маршруты с изменением данных - GET с CSRF проверкой через параметр
Flight::group('', function() {
    route('GET /apple/generate', 'AppleController', 'generate');
    route('GET /apple/fall', 'AppleController', 'fall');
    route('GET /apple/eat', 'AppleController', 'eat');
}, [\App\Middlewares\CsrfMiddleware::class]);
