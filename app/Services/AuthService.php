<?php

namespace App\Services;

/**
 * Class AuthService
 * @package App\Services
 */
class AuthService
{
    /**
     * @return void
     */
    public static function requireAuth(): void
    {
        $valid = false;
        if (isset($_SERVER['PHP_AUTH_USER'], $_SERVER['PHP_AUTH_PW'])) {
            if ($_SERVER['PHP_AUTH_USER'] === 'admin' && $_SERVER['PHP_AUTH_PW'] === 'admin123') {
                $valid = true;
            }
        }

        if (!$valid) {
            header('WWW-Authenticate: Basic realm="Apple Admin"');
            http_response_code(401);
            echo 'Access denied.';
            exit;
        }
    }
}