<?php
/** @var \App\Models\Product $product */
$base = $basePath ?? '';
?>
<nav class="breadcrumb">
    <a href="<?= e($base) ?>/">Products</a> / <span><?= e($product->getName()) ?></span>
</nav>

<article class="product-detail">
    <div class="detail-thumb">
        <span class="thumb-emoji large"><?= e($product->getImage()) ?></span>
    </div>

    <div class="detail-body">
        <h1><?= e($product->getName()) ?></h1>
        <p class="product-price large"><?= money($product->getPrice()) ?></p>
        <p class="product-description"><?= e($product->getDescription()) ?></p>

        <?php if ($product->inStock()): ?>
            <p class="stock in">In stock: <?= $product->getStock() ?> available</p>
            <form method="post" action="<?= e($base) ?>/cart/add" class="add-form detail-add">
                <?= csrf_field() ?>
                <input type="hidden" name="product_id" value="<?= $product->getId() ?>">
                <label for="quantity">Quantity</label>
                <input type="number" id="quantity" name="quantity" value="1" min="1"
                       max="<?= $product->getStock() ?>" class="qty-input">
                <button type="submit" class="btn btn-primary">Add to cart</button>
            </form>
        <?php else: ?>
            <p class="stock out">Out of stock</p>
        <?php endif; ?>
    </div>
</article>
