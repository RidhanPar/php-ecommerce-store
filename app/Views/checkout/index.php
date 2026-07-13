<?php
/** @var array $items */
/** @var int $total */
/** @var array $errors */
/** @var array $old */
$base = $basePath ?? '';
?>
<h1>Checkout</h1>

<div class="checkout-layout">
    <section class="checkout-form">
        <h2>Your details</h2>

        <form method="post" action="<?= e($base) ?>/checkout" novalidate>
            <?= csrf_field() ?>
            <div class="field">
                <label for="name">Name</label>
                <input type="text" id="name" name="name" value="<?= e($old['name'] ?? '') ?>"
                       class="<?= isset($errors['name']) ? 'has-error' : '' ?>">
                <?php if (isset($errors['name'])): ?>
                    <p class="error-text"><?= e($errors['name']) ?></p>
                <?php endif; ?>
            </div>

            <div class="field">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?= e($old['email'] ?? '') ?>"
                       class="<?= isset($errors['email']) ? 'has-error' : '' ?>">
                <?php if (isset($errors['email'])): ?>
                    <p class="error-text"><?= e($errors['email']) ?></p>
                <?php endif; ?>
            </div>

            <button type="submit" class="btn btn-primary">Place order</button>
        </form>
    </section>

    <aside class="order-summary">
        <h2>Order summary</h2>
        <ul class="summary-list">
            <?php foreach ($items as $line): ?>
                <li>
                    <span><?= e($line['name']) ?> &times; <?= (int) $line['qty'] ?></span>
                    <span><?= money($line['price'] * $line['qty']) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
        <p class="summary-total">
            <span>Total</span>
            <span><?= money($total) ?></span>
        </p>
    </aside>
</div>
