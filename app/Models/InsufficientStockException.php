<?php

namespace App\Models;

use RuntimeException;

/**
 * Thrown when an order cannot be placed because a product does not have enough
 * stock. A dedicated exception type lets the controller tell this apart from a
 * generic failure and show the customer a clear message instead of a 500 page.
 */
class InsufficientStockException extends RuntimeException
{
    private string $productName;

    public function __construct(string $productName)
    {
        $this->productName = $productName;
        parent::__construct("Not enough stock for {$productName}.");
    }

    public function getProductName(): string
    {
        return $this->productName;
    }
}
