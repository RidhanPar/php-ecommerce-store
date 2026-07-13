<?php

namespace App\Models;

use PDO;
use Throwable;

/**
 * A placed order and its line items.
 *
 * create() writes the order and its items and decrements stock, all inside one
 * database transaction so the tables can never disagree. If anything throws part
 * way through, rollBack() undoes every write.
 *
 * Concurrency: two customers can reach checkout for the last unit at the same
 * moment. To stop both succeeding, we lock each product row with
 * SELECT ... FOR UPDATE inside the transaction. The second transaction waits for
 * the first to commit before it can read the row, by which point the stock has
 * already dropped, so it correctly sees there is none left.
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
     *
     * @throws InsufficientStockException when a line exceeds available stock
     */
    public static function create(PDO $db, Cart $cart, array $customer): int
    {
        try {
            $db->beginTransaction();

            // Prepared statements reused across the loop below.
            $lockStmt      = $db->prepare('SELECT stock FROM products WHERE id = :id FOR UPDATE');
            $decrementStmt = $db->prepare('UPDATE products SET stock = stock - :qty WHERE id = :id');
            $itemStmt      = $db->prepare(
                'INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity)
                 VALUES (:order_id, :product_id, :product_name, :unit_price, :quantity)'
            );

            // Check and lock every product before writing anything.
            foreach ($cart->items() as $line) {
                $lockStmt->execute([':id' => $line['id']]);
                $row = $lockStmt->fetch();

                if ($row === false || (int) $row['stock'] < $line['qty']) {
                    // Roll back the whole transaction and tell the caller which
                    // product ran out.
                    throw new InsufficientStockException($line['name']);
                }
            }

            // All lines are in stock. Create the order header.
            $orderStmt = $db->prepare(
                'INSERT INTO orders (customer_name, customer_email, total, created_at)
                 VALUES (:name, :email, :total, NOW())'
            );
            $orderStmt->execute([
                ':name'  => $customer['name'],
                ':email' => $customer['email'],
                ':total' => $cart->total(),
            ]);

            $orderId = (int) $db->lastInsertId();

            // Write each item and decrement its stock.
            foreach ($cart->items() as $line) {
                $itemStmt->execute([
                    ':order_id'     => $orderId,
                    ':product_id'   => $line['id'],
                    ':product_name' => $line['name'],
                    ':unit_price'   => $line['price'],
                    ':quantity'     => $line['qty'],
                ]);

                $decrementStmt->execute([
                    ':qty' => $line['qty'],
                    ':id'  => $line['id'],
                ]);
            }

            $db->commit();

            return $orderId;
        } catch (InsufficientStockException $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            // Let this specific error propagate so the controller can handle it.
            throw $e;
        } catch (Throwable $e) {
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
