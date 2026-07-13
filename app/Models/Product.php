<?php

namespace App\Models;

use PDO;

/**
 * A product in the catalogue.
 *
 * This class does two jobs that are worth naming:
 *  1. It is an entity: an object that holds the data for one product, with
 *     private properties exposed only through getters. Nothing outside the class
 *     can change a product's price by reaching in and overwriting a field.
 *  2. It provides data access methods (all, find) that read from the database
 *     and return fully built Product objects. Keeping the SQL here means the
 *     controllers never write SQL themselves.
 *
 * Prices are stored and passed around as an integer number of pence.
 */
class Product
{
    private int $id;
    private string $name;
    private string $description;
    private int $price;      // in pence
    private int $stock;
    private string $image;

    /**
     * The constructor is private-ish in spirit: we build products through
     * fromRow() so there is one place that maps a database row to an object.
     */
    public function __construct(
        int $id,
        string $name,
        string $description,
        int $price,
        int $stock,
        string $image
    ) {
        $this->id          = $id;
        $this->name        = $name;
        $this->description = $description;
        $this->price       = $price;
        $this->stock       = $stock;
        $this->image       = $image;
    }

    /**
     * Build a Product from an associative array (one database row).
     */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (string) $row['name'],
            (string) $row['description'],
            (int) $row['price'],
            (int) $row['stock'],
            (string) $row['image']
        );
    }

    /**
     * Return every product, newest first.
     *
     * @return Product[]
     */
    public static function all(PDO $db): array
    {
        // No user input in this query, but we still go through the driver the
        // same way for consistency.
        $stmt = $db->query('SELECT * FROM products ORDER BY id DESC');

        return array_map(
            static fn (array $row): self => self::fromRow($row),
            $stmt->fetchAll()
        );
    }

    /**
     * Search products by name or description.
     *
     * The user's search term is wrapped with % wildcards and bound as a
     * parameter, so even a term containing SQL characters is treated purely as
     * text. This is the same prepared statement protection applied to a LIKE
     * query.
     *
     * @return Product[]
     */
    public static function search(PDO $db, string $term): array
    {
        // Native prepared statements (emulation is off) require each named
        // placeholder to appear once, so we bind two names to the same value.
        $like = '%' . $term . '%';
        $stmt = $db->prepare(
            'SELECT * FROM products
             WHERE name LIKE :name_term OR description LIKE :desc_term
             ORDER BY id DESC'
        );
        $stmt->execute([':name_term' => $like, ':desc_term' => $like]);

        return array_map(
            static fn (array $row): self => self::fromRow($row),
            $stmt->fetchAll()
        );
    }

    /**
     * Find one product by id, or return null if it does not exist.
     *
     * This is the prepared statement in action. The SQL contains the placeholder
     * :id. We send the statement first, then bind the value separately, so the
     * value can never change the meaning of the query.
     */
    public static function find(PDO $db, int $id): ?self
    {
        $stmt = $db->prepare('SELECT * FROM products WHERE id = :id');
        $stmt->execute([':id' => $id]);

        $row = $stmt->fetch();

        return $row ? self::fromRow($row) : null;
    }

    // Getters. Read only access to the private state above.
    public function getId(): int { return $this->id; }
    public function getName(): string { return $this->name; }
    public function getDescription(): string { return $this->description; }
    public function getPrice(): int { return $this->price; }
    public function getStock(): int { return $this->stock; }
    public function getImage(): string { return $this->image; }

    public function inStock(): bool
    {
        return $this->stock > 0;
    }
}
