<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Flash;
use App\Models\Cart;
use App\Models\InsufficientStockException;
use App\Models\Order;

/**
 * Handles checkout: showing the form, placing the order, and confirmation.
 */
class OrderController extends Controller
{
    /**
     * GET /checkout  -> the checkout form.
     */
    public function checkout(): void
    {
        $cart = new Cart();

        if ($cart->isEmpty()) {
            $this->redirect('/cart');
            return;
        }

        $this->render('checkout/index', [
            'title'     => 'Checkout',
            'items'     => $cart->items(),
            'total'     => $cart->total(),
            'cartCount' => $cart->count(),
            'errors'    => [],
            'old'       => ['name' => '', 'email' => ''],
        ]);
    }

    /**
     * POST /checkout  -> validate input and place the order.
     */
    public function place(): void
    {
        $this->verifyCsrf();

        $cart = new Cart();

        if ($cart->isEmpty()) {
            $this->redirect('/cart');
            return;
        }

        // Read raw input, then validate. trim() removes surrounding whitespace so
        // a name of spaces does not count as filled in.
        $name  = trim((string) filter_input(INPUT_POST, 'name'));
        $email = trim((string) filter_input(INPUT_POST, 'email'));

        $errors = [];

        if ($name === '') {
            $errors['name'] = 'Please enter your name.';
        } elseif (mb_strlen($name) > 120) {
            $errors['name'] = 'That name is too long.';
        }

        // FILTER_VALIDATE_EMAIL returns false for anything that is not a valid
        // email address.
        if ($email === '') {
            $errors['email'] = 'Please enter your email.';
        } elseif (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Please enter a valid email address.';
        }

        // If validation failed, show the form again with the messages and the
        // values the customer already typed, so they do not start over.
        if ($errors !== []) {
            $this->render('checkout/index', [
                'title'     => 'Checkout',
                'items'     => $cart->items(),
                'total'     => $cart->total(),
                'cartCount' => $cart->count(),
                'errors'    => $errors,
                'old'       => ['name' => $name, 'email' => $email],
            ]);
            return;
        }

        // Input is clean. Persist the order inside a transaction (see Order).
        // If a product sold out between adding it and checking out, the model
        // throws and we send the customer back to the cart with a message.
        try {
            $orderId = Order::create($this->db, $cart, [
                'name'  => $name,
                'email' => $email,
            ]);
        } catch (InsufficientStockException $e) {
            Flash::error($e->getProductName() . ' just sold out. Please adjust your cart.');
            $this->redirect('/cart');
            return;
        }

        // The order is safely stored, so the cart can be emptied.
        $cart->clear();

        Flash::success('Your order was placed successfully.');
        $this->redirect('/order/' . $orderId);
    }

    /**
     * GET /order/{id}  -> the confirmation page for a placed order.
     */
    public function confirmation(string $id): void
    {
        $orderId = (int) $id;
        $order = $orderId > 0 ? Order::find($this->db, $orderId) : null;

        if ($order === null) {
            http_response_code(404);
            $this->render('products/not_found', [
                'title'     => 'Order not found',
                'cartCount' => (new Cart())->count(),
            ]);
            return;
        }

        $this->render('checkout/confirmation', [
            'title'     => 'Order confirmed',
            'order'     => $order,
            'cartCount' => (new Cart())->count(),
        ]);
    }
}
