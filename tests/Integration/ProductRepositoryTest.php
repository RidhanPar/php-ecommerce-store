<?php

namespace Tests\Integration;

use App\Core\Database;
use App\Models\Product;
use PDO;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * Integration tests that hit a real MySQL database loaded with the seed data.
 *
 * These run when DB_HOST is set in the environment (as it is in CI, and when run
 * through Docker). Without a database they skip rather than fail, so the unit
 * suite still runs anywhere.
 */
class ProductRepositoryTest extends TestCase
{
    private static ?PDO $db = null;

    public static function setUpBeforeClass(): void
    {
        $host = getenv('DB_HOST');

        if ($host === false || $host === '') {
            self::markTestSkipped('No database configured; set DB_HOST to run integration tests.');
        }

        try {
            self::$db = Database::connect([
                'host'    => $host,
                'port'    => getenv('DB_PORT') ?: '3306',
                'name'    => getenv('DB_NAME') ?: 'shop',
                'user'    => getenv('DB_USER') ?: 'shop',
                'pass'    => getenv('DB_PASS') ?: 'shop',
                'charset' => 'utf8mb4',
            ]);
        } catch (Throwable $e) {
            self::markTestSkipped('Database not reachable: ' . $e->getMessage());
        }
    }

    public function testAllReturnsProductObjects(): void
    {
        $products = Product::all(self::$db);

        $this->assertNotEmpty($products);
        $this->assertContainsOnlyInstancesOf(Product::class, $products);
    }

    public function testFindReturnsTheRequestedProduct(): void
    {
        $first = Product::all(self::$db)[0];
        $found = Product::find(self::$db, $first->getId());

        $this->assertNotNull($found);
        $this->assertSame($first->getId(), $found->getId());
    }

    public function testFindReturnsNullForAMissingId(): void
    {
        $this->assertNull(Product::find(self::$db, 999999));
    }

    public function testSearchMatchesASeededProduct(): void
    {
        $results = Product::search(self::$db, 'Keyboard');

        $this->assertNotEmpty($results);

        $names = array_map(static fn (Product $p): string => $p->getName(), $results);
        $matches = array_filter($names, static fn (string $n): bool => stripos($n, 'keyboard') !== false);
        $this->assertNotEmpty($matches);
    }
}
