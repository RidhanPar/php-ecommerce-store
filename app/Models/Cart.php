<?php

namespace App\Models;

/**
 * The shopping cart, stored in the session.
 *
 * Design decision: what do we store in the session?
 * -------------------------------------------------
 * We store a small snapshot of each line: product id, name, price, and quantity.
 * We deliberately do not re-read the product from the database on every cart
 * view. Two reasons. First, the cart stays fast and works even if the catalogue
 * query is slow. Second, snapshotting the price at add-to-cart time means the
 * price a customer saw is the price they are charged, even if an admin changes
 * the catalogue price a minute later. The trade-off is that the cart can hold a
 * slightly stale price, which for a checkout that completes in minutes is the
 * behaviour we want.
 *
 * The class wraps $_SESSION['cart'] so the rest of the app never touches the
 * session array directly. That is encapsulation: one class owns that state and
 * every change goes through its methods.
 */
class Cart
{
    /** The session key under which the cart lives. */
    private const KEY = 'cart';

    public function __construct()
    {
        // Make sure the session has a cart array to work with.
        if (!isset($_SESSION[self::KEY]) || !is_array($_SESSION[self::KEY])) {
            $_SESSION[self::KEY] = [];
        }
    }

    /**
     * Add a product to the cart, or increase its quantity if already present.
     */
    public function add(Product $product, int $quantity = 1): void
    {
        if ($quantity < 1) {
            $quantity = 1;
        }

        $id = $product->getId();

        if (isset($_SESSION[self::KEY][$id])) {
            $_SESSION[self::KEY][$id]['qty'] += $quantity;
            return;
        }

        $_SESSION[self::KEY][$id] = [
            'id'    => $id,
            'name'  => $product->getName(),
            'price' => $product->getPrice(), // pence, snapshotted at add time
            'qty'   => $quantity,
        ];
    }

    /**
     * Set the quantity of a line. A quantity of zero removes the line.
     */
    public function setQuantity(int $productId, int $quantity): void
    {
        if (!isset($_SESSION[self::KEY][$productId])) {
            return;
        }

        if ($quantity < 1) {
            $this->remove($productId);
            return;
        }

        $_SESSION[self::KEY][$productId]['qty'] = $quantity;
    }

    public function remove(int $productId): void
    {
        unset($_SESSION[self::KEY][$productId]);
    }

    public function clear(): void
    {
        $_SESSION[self::KEY] = [];
    }

    /**
     * @return array<int, array{id:int, name:string, price:int, qty:int}>
     */
    public function items(): array
    {
        return array_values($_SESSION[self::KEY]);
    }

    /** Total number of individual items, used for the header badge. */
    public function count(): int
    {
        return array_sum(array_column($_SESSION[self::KEY], 'qty'));
    }

    /** Grand total in pence. */
    public function total(): int
    {
        $total = 0;
        foreach ($_SESSION[self::KEY] as $line) {
            $total += $line['price'] * $line['qty'];
        }
        return $total;
    }

    public function isEmpty(): bool
    {
        return $this->count() === 0;
    }
}
