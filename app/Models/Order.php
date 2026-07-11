<?php

namespace App\Models;

use PDO;
use Throwable;

/**
 * A placed order and its line items.
 *
 * create() writes the order and its items inside a database transaction so the
 * two tables can never disagree. If anything throws part way through, rollBack()
 * undoes every write and the customer is not left with a half saved order.
 */
class Order
{
    private int $id;
    private string $customerName;
    private string $customerEmail;
    private int $total;          // pence
    private string $createdAt;
    /** @var array<int, array<string, mixed>> */
    private array $items;

    public function __construct(
        int $id,
        string $customerName,
        string $customerEmail,
        int $total,
        string $createdAt,
        array $items = []
    ) {
        $this->id            = $id;
        $this->customerName  = $customerName;
        $this->customerEmail = $customerEmail;
        $this->total         = $total;
        $this->createdAt     = $createdAt;
        $this->items         = $items;
    }

    /**
     * Persist a cart as a new order and return its id.
     *
     * @param array{name:string, email:string} $customer validated customer data
     */
    public static function create(PDO $db, Cart $cart, array $customer): int
    {
        try {
            $db->beginTransaction();

            $stmt = $db->prepare(
                'INSERT INTO orders (customer_name, customer_email, total, created_at)
                 VALUES (:name, :email, :total, NOW())'
            );
            $stmt->execute([
                ':name'  => $customer['name'],
                ':email' => $customer['email'],
                ':total' => $cart->total(),
            ]);

            // The id the database assigned to the row we just inserted.
            $orderId = (int) $db->lastInsertId();

            // One prepared statement reused for every line item. Preparing once
            // and executing many times is both faster and cleaner.
            $itemStmt = $db->prepare(
                'INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity)
                 VALUES (:order_id, :product_id, :product_name, :unit_price, :quantity)'
            );

            foreach ($cart->items() as $line) {
                $itemStmt->execute([
                    ':order_id'     => $orderId,
                    ':product_id'   => $line['id'],
                    ':product_name' => $line['name'],
                    ':unit_price'   => $line['price'],
                    ':quantity'     => $line['qty'],
                ]);
            }

            $db->commit();

            return $orderId;
        } catch (Throwable $e) {
            // Undo everything if any step failed, then let the caller handle it.
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log('Order creation failed: ' . $e->getMessage());
            throw new \RuntimeException('Could not place the order.');
        }
    }

    /**
     * Load an order with its items for the confirmation page.
     */
    public static function find(PDO $db, int $id): ?self
    {
        $stmt = $db->prepare('SELECT * FROM orders WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        $itemStmt = $db->prepare('SELECT * FROM order_items WHERE order_id = :id');
        $itemStmt->execute([':id' => $id]);
        $items = $itemStmt->fetchAll();

        return new self(
            (int) $row['id'],
            (string) $row['customer_name'],
            (string) $row['customer_email'],
            (int) $row['total'],
            (string) $row['created_at'],
            $items
        );
    }

    public function getId(): int { return $this->id; }
    public function getCustomerName(): string { return $this->customerName; }
    public function getCustomerEmail(): string { return $this->customerEmail; }
    public function getTotal(): int { return $this->total; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getItems(): array { return $this->items; }
}
