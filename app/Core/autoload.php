<?php

/**
 * A minimal PSR-4 style autoloader.
 *
 * PSR-4 is the community standard that maps a namespace prefix to a base
 * directory. Composer generates one of these automatically. We write it by hand
 * so the mapping is visible: any class under the "App\" namespace is loaded from
 * the app/ directory, following the rest of the namespace as a folder path.
 *
 * spl_autoload_register hands PHP a function to call whenever it meets a class
 * it has not loaded yet. The function receives the fully qualified class name,
 * for example "App\Models\Product".
 */

spl_autoload_register(function (string $class): void {
    // Namespace prefix this autoloader is responsible for.
    $prefix = 'App\\';

    // Base directory for that prefix (the app/ folder, one level up).
    $baseDir = __DIR__ . '/../';

    // If the class does not start with our prefix, let another autoloader try.
    $len = strlen($prefix);
    if (strncmp($class, $prefix, $len) !== 0) {
        return;
    }

    // Strip the prefix, then turn the remaining namespace separators into
    // directory separators and append .php.
    // "App\Models\Product" -> "Models/Product" -> app/Models/Product.php
    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    if (is_file($file)) {
        require $file;
    }
});
