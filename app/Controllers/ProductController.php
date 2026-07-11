<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Cart;
use App\Models\Product;

/**
 * Handles the catalogue: the product listing and the product detail page.
 */
class ProductController extends Controller
{
    /**
     * GET /  -> the product listing.
     */
    public function index(): void
    {
        $products = Product::all($this->db);
        $cart = new Cart();

        $this->render('products/index', [
            'title'     => 'Shop',
            'products'  => $products,
            'cartCount' => $cart->count(),
        ]);
    }

    /**
     * GET /products/{id}  -> one product's detail page.
     *
     * The id arrives from the URL as a string. We cast it to int and reject
     * anything that is not a positive number before touching the database.
     */
    public function show(string $id): void
    {
        $productId = (int) $id;

        if ($productId < 1) {
            $this->notFound();
            return;
        }

        $product = Product::find($this->db, $productId);

        if ($product === null) {
            $this->notFound();
            return;
        }

        $cart = new Cart();

        $this->render('products/show', [
            'title'     => $product->getName(),
            'product'   => $product,
            'cartCount' => $cart->count(),
        ]);
    }

    private function notFound(): void
    {
        http_response_code(404);
        $this->render('products/not_found', [
            'title'     => 'Not found',
            'cartCount' => (new Cart())->count(),
        ]);
    }
}
