<?php
/**
 * The shared layout. Every page is rendered into $content and wrapped by this
 * file, so the header, navigation, and footer are written once.
 *
 * Variables available here: $title, $content, $cartCount, $basePath.
 */
$base = $basePath ?? '';
$count = $cartCount ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? 'Shop') ?> | PHP Store</title>
    <link rel="stylesheet" href="<?= e($base) ?>/css/style.css">
</head>
<body>
    <header class="site-header">
        <div class="container header-inner">
            <a class="brand" href="<?= e($base) ?>/">PHP&nbsp;Store</a>
            <nav class="nav">
                <a href="<?= e($base) ?>/">Products</a>
                <a class="cart-link" href="<?= e($base) ?>/cart">
                    Cart
                    <span class="cart-badge" data-cart-count><?= (int) $count ?></span>
                </a>
            </nav>
        </div>
    </header>

    <main class="container main-content">
        <?php foreach (($flashes ?? []) as $flash): ?>
            <div class="flash flash-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
        <?php endforeach; ?>

        <?= $content ?>
    </main>

    <footer class="site-footer">
        <div class="container">
            <p>Built in plain PHP to demonstrate MVC, OOP, and PDO. No framework.</p>
        </div>
    </footer>

    <script src="<?= e($base) ?>/js/app.js"></script>
</body>
</html>
