<?php
/**
 * FinTrack — Database Connection using PDO
 */

require_once __DIR__ . '/config.php';

/**
 * Returns a singleton PDO database connection instance.
 *
 * @return PDO
 * @throws PDOException
 */
function getDBConnection(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            DB_HOST,
            DB_PORT,
            DB_NAME,
            DB_CHARSET
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . DB_CHARSET
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Attempt to check if MySQL server is reachable without the database existing yet
            try {
                $serverDsn = sprintf('mysql:host=%s;port=%s;charset=%s', DB_HOST, DB_PORT, DB_CHARSET);
                $serverTest = new PDO($serverDsn, DB_USER, DB_PASS, $options);
                // MySQL is up, but database might not exist
                throw new PDOException("Database '" . DB_NAME . "' does not exist. Please run setup_db.php or import database.sql via phpMyAdmin.", (int)$e->getCode());
            } catch (PDOException $inner) {
                // If the inner exception contains database setup hint, throw that
                if (str_contains($inner->getMessage(), 'setup_db.php')) {
                    throw $inner;
                }
                // Server itself unreachable or bad credentials
                throw new PDOException("Could not connect to MySQL server at " . DB_HOST . ":" . DB_PORT . ". Please check that XAMPP MySQL is running.", (int)$e->getCode());
            }
        }
    }

    return $pdo;
}

/**
 * Checks if the expenses table exists in the database.
 *
 * @return bool
 */
function isDatabaseReady(): bool
{
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->query("SHOW TABLES LIKE 'expenses'");
        return $stmt->rowCount() > 0;
    } catch (Throwable $e) {
        return false;
    }
}
