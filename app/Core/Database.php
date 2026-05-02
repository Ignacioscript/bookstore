<?php

declare(strict_types=1);

namespace App\Core;

use PDO;

class Database
{
    // static property to hold the single instance of the Database class
    private static $instance = null;

    // Property to hold the PDO connection object
    private $pdo;

    private function __construct()
    {
        // Load database configuration
        $config = require base_path('config/database.php');

        // Construct the Data Source Name (DNS) string
        $dns = "mysql:host={$config['host']};port={$config['port']};dbname={$config['dbname']};charset={$config['charset']}";

        // Define PDO options for better security and error handling
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        try {
            // Create a new PDO instance
            $this->pdo = new PDO($dns, $config['user'], $config['password'], $options);
        }catch (\PDOException $e) {
            throw new \PDOException($e->getMessage(), (int)$e->getCode());
        }
    }

    /**
     * Get the single instance of the Database class (Singleton pattern).
     *
     * @return Database
     */
    public static function getInstance(): Database
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }


    /**
     * Get the underlying PDO connection object.
     *
     * @return PDO
     */
    public function getConnection(): PDO
    {
        return $this->pdo;
    }


}
