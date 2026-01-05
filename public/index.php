<?php
/**
 * Application Entry Point
 * 
 * This file initializes the FlightPHP application, configures services,
 * registers middleware, and handles routing.
 */

declare(strict_types=1);

use Latte\Engine as LatteEngine;
use App\Helpers\ControllerResolver;
use App\Middlewares\SecurityHeadersMiddleware;

// ============================================================================
// Environment Configuration
// ============================================================================

ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/../tmp/error.log');
error_reporting(E_ALL ^ E_DEPRECATED);

// ============================================================================
// Dependencies & Autoloading
// ============================================================================

require_once __DIR__ . '/../vendor/autoload.php';

// ============================================================================
// Session Initialization
// ============================================================================

session_start();

// ============================================================================
// Application Bootstrap
// ============================================================================

$app = Flight::app();

// Configure base path for built-in PHP server
if (php_sapi_name() === 'cli-server') {
    $app->request()->base = '';
}

// ============================================================================
// Configuration Validation
// ============================================================================

$configPath = __DIR__ . '/../app/config/database.php';
if (!file_exists($configPath) || !is_writable($configPath)) {
    die('Configuration file database.php is missing or not writable.');
}

// ============================================================================
// Service Registration
// ============================================================================

// Template Engine Path
$app->set('flight.templates.path', __DIR__ . '/../templates');

// Latte Template Engine
$app->register('latte', LatteEngine::class, [], function (LatteEngine $latte) use ($app) {
    $cacheDir = __DIR__ . '/../tmp/cache/';
    
    if (!is_dir($cacheDir)) {
        if (!mkdir($cacheDir, 0755, true) && !is_dir($cacheDir)) {
            throw new \RuntimeException(sprintf('Directory "%s" was not created', $cacheDir));
        }
    }
    
    if (!is_writable($cacheDir)) {
        error_log("ERROR: Cache directory '{$cacheDir}' is not writable.");
        Flight::halt(500, "Cache directory '{$cacheDir}' is not writable by the server.");
    }
    
    $latte->setTempDirectory($cacheDir);
    $latte->setLoader(new \Latte\Loaders\FileLoader($app->get('flight.templates.path')));
});

// ============================================================================
// Dependency Injection Setup
// ============================================================================

ControllerResolver::setApp($app);

$app->registerContainerHandler(function(string $class, array $params) use ($app) {
    if (strpos($class, 'App\\Controllers\\') === 0 || strpos($class, 'App\\Controllers\\') === 0) {
        return ControllerResolver::resolve($class);
    }
    return null;
});

// ============================================================================
// Middleware Registration
// ============================================================================

// CSRF Token Generation
$app->before('start', function () use ($app) {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
});

// Security Headers Middleware
$app->before('start', function () use ($app) {
    $securityMiddleware = new SecurityHeadersMiddleware($app);
    $securityMiddleware->before([]);
});

// ============================================================================
// Route Registration
// ============================================================================

require __DIR__ . '/../app/routes.php';

// ============================================================================
// Error Handlers
// ============================================================================
// All map-ed strings are in
/**  @see \flight\Engine::MAPPABLE_METHODS */

// 404 - Not Found Handler
$app->map('notFound', function () use ($app) {
    error_log('ERROR 404: Requested URL (' . $app->request()->url . ') not found.');
    http_response_code(404);
    $app->latte()->render('errors/error404.latte');
});
// 404 - Not Found method
$app->map('methodNotFound', function () use ($app) {
    error_log('ERROR 404: Requested method URL (' . $app->request()->url . ') not found.');
    http_response_code(404);
    $app->latte()->render('errors/error404.latte');
});

// Global Error Handler (403, 500, 503, etc.)
$app->map('error', function (Throwable $ex) use ($app) {
    $allowedCodes = [403, 404, 500, 503];
    $code = in_array($ex->getCode(), $allowedCodes) ? $ex->getCode() : 500;
    
    http_response_code($code);
    error_log("ERROR {$code}: {$ex->getMessage()}");
    
    $app->latte()->render('errors/error.latte', [
        'code' => $code,
        'message' => $ex->getMessage(),
        'trace' => $ex->getTraceAsString(),
    ]);
});

// ============================================================================
// App Start
// ============================================================================

Flight::start();
