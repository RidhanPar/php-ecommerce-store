<?php

namespace App\Core;

use PDO;
use PDOException;

/**
 * Thin wrapper around a single PDO connection.
 *
 * Why prepared statements matter (the SQL injection answer)
 * --------------------------------------------------------
 * A naive query builds SQL by pasting user input straight into the string:
 *
 *     $sql = "SELECT * FROM products WHERE id = " . $_GET['id'];
 *
 * If a visitor sends id = "1 OR 1=1", the database runs
 * "SELECT * FROM products WHERE id = 1 OR 1=1" and returns every row. Worse
 * input can read other tables or destroy data. The input was meant to be a
 * value but the database parsed it as SQL. That confusion is the vulnerability.
 *
 * A prepared statement sends the SQL and the data in two separate steps. First
 * the driver sends the query text with placeholders (:id). The database parses
 * and plans it while the placeholder is still just a slot. Then we send the
 * value for :id separately. The database treats that value only as data, never
 * as SQL, so "1 OR 1=1" is looked up as a literal id and matches nothing. The
 * structure of the query is fixed before the attacker's input ever arrives.
 * That separation, not any escaping trick, is what makes it safe.
 *
 * PDO is a class from PHP's standard library. We alias it above with `use PDO;`
 * because this file lives in the App\Core namespace and PDO lives in the global
 * namespace.
 */
class Database
{
    /**
     * A single shared PDO instance for the whole request.
     *
     * `private static` means the property belongs to the class rather than to
     * any object, and nothing outside this class can touch it. We build the
     * connection once and reuse it, because opening a new connection per query
     * is wasteful.
     */
    private static ?PDO $connection = null;

    /**
     * Return the shared PDO connection, creating it on first use.
     *
     * @param array $config the 'db' section of config/config.php
     */
    public static function connect(array $config): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        // The DSN (Data Source Name) tells PDO which driver and database to use.
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            $config['host'],
            $config['port'],
            $config['name'],
            $config['charset']
        );

        // These options are the safe defaults every PDO connection should set.
        $options = [
            // Throw exceptions on error instead of returning false silently.
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            // Return rows as associative arrays keyed by column name.
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Use real prepared statements on the server, not client-side
            // emulation. This keeps the data and SQL truly separate.
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            self::$connection = new PDO($dsn, $config['user'], $config['pass'], $options);
        } catch (PDOException $e) {
            // Never leak connection details to the browser. Log the real error
            // and show a generic message.
            error_log('Database connection failed: ' . $e->getMessage());
            throw new \RuntimeException('Could not connect to the database.');
        }

        return self::$connection;
    }
}
