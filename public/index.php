<?php

/**
 * Front controller: the single entry point for every request.
 *
 * The web server is configured so that every URL that is not a real file is
 * handed to this script (see public/.htaccess for Apache, and the built-in
 * server router note in the README). Centralising every request here is the core
 * idea of the MVC front controller pattern: one place to boot the app, one place
 * to route, one place to catch errors.
 */

declare(strict_types=1);

use App\Controllers\CartController;
use App\Controllers\OrderController;
use App\Controllers\ProductController;
use App\Core\Env;
use App\Core\Router;

// Absolute path to the project root, one level above this public/ folder. Every
// other include is built from this constant so paths never depend on the caller.
define('ROOT_PATH', dirname(__DIR__));

// Sessions power the cart, so start one before anything reads $_SESSION.
session_start();

// Load the autoloader (finds classes by namespace) and the helper functions.
require ROOT_PATH . '/app/Core/autoload.php';
require ROOT_PATH . '/app/Core/helpers.php';

// Load .env into the environment (if present) before config reads it.
Env::load(ROOT_PATH . '/.env');

$config = require ROOT_PATH . '/config/config.php';

// Build the router and register every route the app understands.
$router = new Router($config['base_path']);

// Catalogue
$router->get('/', [ProductController::class, 'index']);
$router->get('/products/{id}', [ProductController::class, 'show']);

// Cart
$router->get('/cart', [CartController::class, 'index']);
$router->post('/cart/add', [CartController::class, 'add']);
$router->post('/cart/update', [CartController::class, 'update']);
$router->post('/cart/remove', [CartController::class, 'remove']);

// Checkout
$router->get('/checkout', [OrderController::class, 'checkout']);
$router->post('/checkout', [OrderController::class, 'place']);
$router->get('/order/{id}', [OrderController::class, 'confirmation']);

// Dispatch the current request. Any uncaught error becomes a generic 500 page
// rather than leaking internals to the visitor.
try {
    $router->dispatch(
        $_SERVER['REQUEST_METHOD'],
        $_SERVER['REQUEST_URI']
    );
} catch (Throwable $e) {
    error_log('Unhandled error: ' . $e->getMessage());
    http_response_code(500);
    echo '<h1>Something went wrong</h1><p>Please try again later.</p>';
}
