<?php
/**
 * Name: Nguyen Han Viet | Student ID: 24070651 | Assignment: Homework 14 - Security Audit & Hardening | Date: 2026-12-14
 *
 * Hardened Singleton PDO database connection manager with native prepared statements
 * (PDO::ATTR_EMULATE_PREPARES => false) and safe error logging.
 */

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

class Database
{
    private static ?Database $instance = null;
    private PDO $connection;

    /**
     * Private constructor prevents direct instantiation outside getInstance().
     */
    private function __construct()
    {
        $config = require dirname(__DIR__, 2) . '/config/database.php';

        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=%s',
            $config['host'],
            $config['dbname'],
            $config['charset']
        );

        try {
            $this->connection = new PDO($dsn, $config['user'], $config['pass'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            error_log('[Database Connection Error] ' . $e->getMessage());
            throw new RuntimeException('Unable to connect to the database. Please try again later.');
        }
    }

    /**
     * Prevent cloning of the singleton instance.
     */
    private function __clone()
    {
    }

    /**
     * Prevent unserializing of the singleton instance.
     */
    public function __wakeup(): void
    {
        throw new RuntimeException('Cannot unserialize singleton Database instance.');
    }

    /**
     * Return the single shared Database instance.
     */
    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /**
     * Return the active PDO connection.
     */
    public function getConnection(): PDO
    {
        return $this->connection;
    }
}
