<?php
/** @var \App\Models\Product[] $products */
$base = $basePath ?? '';
?>
<section class="page-intro">
    <h1>Products</h1>
    <p>A small demo catalogue. Every page here is rendered by a controller and a view.</p>

    <!-- Search uses GET because it does not change state, so it needs no CSRF token. -->
    <form method="get" action="<?= e($base) ?>/" class="search-form" role="search">
        <input type="search" name="q" value="<?= e($search ?? '') ?>"
               placeholder="Search products" aria-label="Search products">
        <button type="submit" class="btn btn-secondary">Search</button>
    </form>
</section>

<?php if (($search ?? '') !== ''): ?>
    <p class="search-note">
        Showing results for <strong><?= e($search) ?></strong>.
        <a href="<?= e($base) ?>/">Clear</a>
    </p>
<?php endif; ?>

<?php if ($products === []): ?>
    <?php if (($search ?? '') !== ''): ?>
        <p class="empty">No products match your search.</p>
    <?php else: ?>
        <p class="empty">No products yet. Load the seed data (see the README).</p>
    <?php endif; ?>
<?php else: ?>
    <div class="product-grid">
        <?php foreach ($products as $product): ?>
            <article class="product-card">
                <a class="product-thumb" href="<?= e($base) ?>/products/<?= $product->getId() ?>">
                    <span class="thumb-emoji"><?= e($product->getImage()) ?></span>
                </a>
                <div class="product-body">
                    <h2 class="product-name">
                        <a href="<?= e($base) ?>/products/<?= $product->getId() ?>">
                            <?= e($product->getName()) ?>
                        </a>
                    </h2>
                    <p class="product-price"><?= money($product->getPrice()) ?></p>

                    <?php if ($product->inStock()): ?>
                        <form method="post" action="<?= e($base) ?>/cart/add" class="add-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="product_id" value="<?= $product->getId() ?>">
                            <input type="hidden" name="quantity" value="1">
                            <button type="submit" class="btn btn-primary">Add to cart</button>
                        </form>
                    <?php else: ?>
                        <button type="button" class="btn btn-disabled" disabled>Out of stock</button>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
