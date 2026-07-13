<?php

/**
 * PHPUnit bootstrap.
 *
 * Loads Composer's autoloader (which knows both the App\ and Tests\ namespaces)
 * and the helper functions, which are plain functions and so are not autoloaded.
 * The session superglobal is initialised as an array so the session backed
 * classes (Cart, Csrf, Flash) can be tested without starting a real session.
 */

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../app/Core/helpers.php';

$_SESSION = [];
