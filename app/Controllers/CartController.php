<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Cart;
use App\Models\Product;

/**
 * Handles cart actions: view, add, update quantity, remove.
 *
 * The write actions (add, update, remove) all use POST and then redirect. This
 * is the post/redirect/get pattern: after a form submits we send the browser to
 * a fresh GET, so refreshing the resulting page never resubmits the form.
 */
class CartController extends Controller
{
    /**
     * GET /cart  -> show the cart contents.
     */
    public function index(): void
    {
        $cart = new Cart();

        $this->render('cart/index', [
            'title'     => 'Your cart',
            'items'     => $cart->items(),
            'total'     => $cart->total(),
            'cartCount' => $cart->count(),
        ]);
    }

    /**
     * POST /cart/add  -> add a product to the cart.
     */
    public function add(): void
    {
        // filter_input reads from POST and validates in one step. A missing or
        // non-numeric value comes back as false, which we treat as invalid.
        $productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
        $quantity  = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);

        if ($productId === false || $productId === null || $productId < 1) {
            $this->redirect('/');
            return;
        }

        if ($quantity === false || $quantity === null || $quantity < 1) {
            $quantity = 1;
        }

        // We look the product up in the database rather than trusting any price
        // sent by the browser. The client only gets to choose which product and
        // how many, never the price.
        $product = Product::find($this->db, $productId);

        if ($product === null || !$product->inStock()) {
            $this->redirect('/');
            return;
        }

        $cart = new Cart();
        $cart->add($product, $quantity);

        $this->redirect('/cart');
    }

    /**
     * POST /cart/update  -> change the quantity of a line.
     */
    public function update(): void
    {
        $productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
        $quantity  = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);

        if ($productId && $quantity !== false && $quantity !== null) {
            (new Cart())->setQuantity($productId, max(0, $quantity));
        }

        $this->redirect('/cart');
    }

    /**
     * POST /cart/remove  -> remove a line entirely.
     */
    public function remove(): void
    {
        $productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);

        if ($productId) {
            (new Cart())->remove($productId);
        }

        $this->redirect('/cart');
    }
}
