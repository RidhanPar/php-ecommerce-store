<?php
/** @var \App\Models\Order $order */
$base = $basePath ?? '';
?>
<section class="confirmation">
    <div class="confirm-badge">Order placed</div>
    <h1>Thank you, <?= e($order->getCustomerName()) ?></h1>
    <p>Your order <strong>#<?= $order->getId() ?></strong> has been received. A confirmation
       would be sent to <?= e($order->getCustomerEmail()) ?>.</p>

    <table class="cart-table">
        <thead>
            <tr>
                <th>Product</th>
                <th>Unit price</th>
                <th>Quantity</th>
                <th>Line total</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($order->getItems() as $item): ?>
                <tr>
                    <td data-label="Product"><?= e($item['product_name']) ?></td>
                    <td data-label="Unit price"><?= money((int) $item['unit_price']) ?></td>
                    <td data-label="Quantity"><?= (int) $item['quantity'] ?></td>
                    <td data-label="Line total"><?= money((int) $item['unit_price'] * (int) $item['quantity']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr>
                <th colspan="3" class="total-label">Total</th>
                <td class="total-value"><?= money($order->getTotal()) ?></td>
            </tr>
        </tfoot>
    </table>

    <a class="btn btn-primary" href="<?= e($base) ?>/">Continue shopping</a>
</section>
