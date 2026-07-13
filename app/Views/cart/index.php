<?php
/** @var array $items */
/** @var int $total */
$base = $basePath ?? '';
?>
<h1>Your cart</h1>

<?php if ($items === []): ?>
    <p class="empty">Your cart is empty.</p>
    <a class="btn btn-primary" href="<?= e($base) ?>/">Browse products</a>
<?php else: ?>
    <table class="cart-table">
        <thead>
            <tr>
                <th>Product</th>
                <th>Price</th>
                <th>Quantity</th>
                <th>Line total</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $line): ?>
                <tr>
                    <td data-label="Product"><?= e($line['name']) ?></td>
                    <td data-label="Price"><?= money($line['price']) ?></td>
                    <td data-label="Quantity">
                        <form method="post" action="<?= e($base) ?>/cart/update" class="qty-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="product_id" value="<?= (int) $line['id'] ?>">
                            <input type="number" name="quantity" value="<?= (int) $line['qty'] ?>"
                                   min="0" class="qty-input">
                            <button type="submit" class="btn btn-small">Update</button>
                        </form>
                    </td>
                    <td data-label="Line total"><?= money($line['price'] * $line['qty']) ?></td>
                    <td>
                        <form method="post" action="<?= e($base) ?>/cart/remove">
                            <?= csrf_field() ?>
                            <input type="hidden" name="product_id" value="<?= (int) $line['id'] ?>">
                            <button type="submit" class="btn btn-link">Remove</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr>
                <th colspan="3" class="total-label">Total</th>
                <td class="total-value"><?= money($total) ?></td>
                <td></td>
            </tr>
        </tfoot>
    </table>

    <div class="cart-actions">
        <a class="btn btn-secondary" href="<?= e($base) ?>/">Keep shopping</a>
        <a class="btn btn-primary" href="<?= e($base) ?>/checkout">Checkout</a>
    </div>
<?php endif; ?>
