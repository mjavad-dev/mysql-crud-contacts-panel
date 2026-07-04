<?php
declare(strict_types=1);

define('DB_HOST',    'localhost');
define('DB_NAME',    'contacts_db');
define('DB_USER',    'root');       // Change to your MySQL username
define('DB_PASS',    '');           // Change to your MySQL password
define('DB_CHARSET', 'utf8mb4');
define('PER_PAGE',   10);           // Records per page

/**
 * Returns a PDO connection (singleton).
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            DB_HOST,
            DB_NAME,
            DB_CHARSET
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            http_response_code(500);
            exit('خطا در اتصال به پایگاه داده.');
        }
    }

    return $pdo;
}

/**
 * Sanitise output for safe HTML display.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Redirect to a URL and exit.
 */
function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

/**
 * Returns all active groups (cached for the request lifetime).
 */
function all_groups(): array
{
    static $groups = null;

    if ($groups === null) {
        $groups = db()
            ->query('SELECT id, name, color FROM `groups` ORDER BY name')
            ->fetchAll();
    }

    return $groups;
}
