<?php

namespace Tests\Unit;

use App\Models\Cart;
use App\Models\Product;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for the session backed cart. No database is involved: the cart
 * operates purely on the $_SESSION array, so we reset that array before each
 * test to get a clean cart.
 */
class CartTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    private function product(int $id, string $name, int $price, int $stock = 10): Product
    {
        return new Product($id, $name, 'A description', $price, $stock, '📦');
    }

    public function testNewCartIsEmpty(): void
    {
        $cart = new Cart();

        $this->assertTrue($cart->isEmpty());
        $this->assertSame(0, $cart->count());
        $this->assertSame(0, $cart->total());
        $this->assertSame([], $cart->items());
    }

    public function testAddStoresAPriceSnapshot(): void
    {
        $cart = new Cart();
        $cart->add($this->product(1, 'Headphones', 8999), 2);

        $items = $cart->items();
        $this->assertCount(1, $items);
        $this->assertSame(1, $items[0]['id']);
        $this->assertSame('Headphones', $items[0]['name']);
        $this->assertSame(8999, $items[0]['price']);
        $this->assertSame(2, $items[0]['qty']);
    }

    public function testAddingSameProductIncrementsQuantity(): void
    {
        $cart = new Cart();
        $cart->add($this->product(1, 'Headphones', 8999), 1);
        $cart->add($this->product(1, 'Headphones', 8999), 3);

        $this->assertCount(1, $cart->items());
        $this->assertSame(4, $cart->items()[0]['qty']);
    }

    public function testCountAndTotalAcrossLines(): void
    {
        $cart = new Cart();
        $cart->add($this->product(1, 'Headphones', 8999), 2); // 17998
        $cart->add($this->product(2, 'Hub', 3499), 1);        // 3499

        $this->assertSame(3, $cart->count());
        $this->assertSame(21497, $cart->total());
    }

    public function testSetQuantityUpdatesALine(): void
    {
        $cart = new Cart();
        $cart->add($this->product(1, 'Headphones', 8999), 1);
        $cart->setQuantity(1, 5);

        $this->assertSame(5, $cart->items()[0]['qty']);
    }

    public function testSetQuantityToZeroRemovesTheLine(): void
    {
        $cart = new Cart();
        $cart->add($this->product(1, 'Headphones', 8999), 1);
        $cart->setQuantity(1, 0);

        $this->assertTrue($cart->isEmpty());
    }

    public function testRemove(): void
    {
        $cart = new Cart();
        $cart->add($this->product(1, 'Headphones', 8999), 1);
        $cart->add($this->product(2, 'Hub', 3499), 1);
        $cart->remove(1);

        $items = $cart->items();
        $this->assertCount(1, $items);
        $this->assertSame(2, $items[0]['id']);
    }

    public function testClearEmptiesTheCart(): void
    {
        $cart = new Cart();
        $cart->add($this->product(1, 'Headphones', 8999), 1);
        $cart->clear();

        $this->assertTrue($cart->isEmpty());
    }

    public function testAddWithZeroOrNegativeQuantityDefaultsToOne(): void
    {
        $cart = new Cart();
        $cart->add($this->product(1, 'Headphones', 8999), 0);

        $this->assertSame(1, $cart->items()[0]['qty']);
    }
}
