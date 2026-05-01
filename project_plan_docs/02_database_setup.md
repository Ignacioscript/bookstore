# Chapter 2: Database Abstraction

Now that our basic routing is in place, it's time to connect our application to a database. In this chapter, we'll set up our database configuration and build a robust, secure database wrapper using PHP's PDO (PHP Data Objects) extension. This wrapper will ensure all our database interactions are consistent and protected against common vulnerabilities like SQL injection.

---

## 1. Database Configuration (`config/database.php`)

First, we need a central place to store our database connection details. This file will return an associative array containing all the necessary parameters.

Create or update the file `config/database.php` with the following content:

```php
<?php

declare(strict_types=1);

return [
    'host' => 'localhost',      // Your database host (e.g., 'localhost', '127.0.0.1')
    'port' => 3306,             // The port your database server is listening on (default for MySQL is 3306)
    'dbname' => 'bookstore',    // The name of the database we will create
    'user' => 'root',           // Your database username
    'password' => '',           // Your database password (leave empty if none)
    'charset' => 'utf8mb4'      // Character set for proper handling of various characters
];
```

### Explanation:

*   **`declare(strict_types=1);`**: As per our constitution, we'll use strict typing in all PHP files.
*   **`return [...]`**: This file simply returns an array of configuration settings. This is a common pattern in PHP frameworks for configuration.
*   **`host`, `port`, `dbname`, `user`, `password`, `charset`**: These are standard parameters required to establish a connection to a MySQL (or compatible) database. **Remember to update `user` and `password` if your local database setup is different from the defaults.**

---

## 2. The Database Wrapper (`app/Core/Database.php`)

To manage our database connection efficiently and securely, we'll create a `Database` class. This class will implement the **Singleton pattern**, meaning only one instance of the database connection will exist throughout our application. This prevents resource waste and ensures a consistent connection.

Create the file `app/Core/Database.php` with the following content:

```php
<?php

declare(strict_types=1);

namespace App\\Core;

use PDO; // Import the PDO class

class Database
{
    // Static property to hold the single instance of the Database class
    private static $instance = null;

    // Property to hold the PDO connection object
    private $pdo;

    // The constructor is private to prevent direct instantiation
    private function __construct()
    {
        // Load database configuration
        $config = require base_path('config/database.php');

        // Construct the Data Source Name (DSN) string
        // This tells PDO what type of database we're connecting to and its details
        $dsn = "mysql:host={$config['host']};port={$config['port']};dbname={$config['dbname']};charset={$config['charset']}";

        // Define PDO options for better security and error handling
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // Throw exceptions on errors
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,         // Fetch results as associative arrays by default
            PDO::ATTR_EMULATE_PREPARES   => false,                    // Disable emulation for prepared statements (better security)
        ];

        try {
            // Create a new PDO instance (the actual database connection)
            $this->pdo = new PDO($dsn, $config['user'], $config['password'], $options);
        } catch (\\PDOException $e) {
            // If connection fails, re-throw a more specific exception
            throw new \\PDOException($e->getMessage(), (int)$e->getCode());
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
            self::$instance = new self(); // Create the instance if it doesn't exist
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
```

### Code Breakdown:

*   **`private static $instance = null;`**: This static property will hold the single instance of our `Database` class.
*   **`private $pdo;`**: This property will store the actual PDO object once the connection is established.
*   **`private function __construct()`**: The constructor is `private`. This is crucial for the Singleton pattern, as it prevents anyone from directly creating new `Database` objects using `new Database()`.
    *   Inside the constructor, we load our `database.php` configuration.
    *   The **DSN (Data Source Name)** string is constructed. This string tells PDO how to connect to the database (e.g., `mysql:host=localhost;dbname=bookstore`).
    *   **`$options`**: These are important PDO settings:
        *   `PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION`: This makes PDO throw exceptions when database errors occur, which is much easier to handle than silent errors or warnings.
        *   `PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC`: This sets the default fetch mode so that results are returned as associative arrays (column name => value), which is generally convenient.
        *   `PDO::ATTR_EMULATE_PREPARES => false`: This is a critical security setting. It tells PDO to use native prepared statements if the database driver supports them. This prevents SQL injection by ensuring that query parameters are sent separately from the SQL query itself.
    *   **`try...catch`**: We wrap the PDO connection attempt in a `try...catch` block to gracefully handle any connection errors.
*   **`public static function getInstance(): Database`**: This is the public method to access the `Database` instance. It checks if an instance already exists; if not, it creates one (by calling the private constructor) and then returns it. Subsequent calls will always return the same instance.
*   **`public function getConnection(): PDO`**: This method simply returns the established PDO object, allowing other parts of our application to perform database queries.

---

## 3. SQL Schema

Before we can interact with our database, we need to create the database itself and the tables within it. You can use a tool like phpMyAdmin, MySQL Workbench, or the command-line MySQL client to execute these SQL commands.

**Step 1: Create the Database**

First, create the `bookstore` database.

```sql
CREATE DATABASE IF NOT EXISTS `bookstore` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `bookstore`;
```

**Step 2: Create the `users` table**

This table will store our user authentication details.

```sql
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

**Step 3: Create the `books` table**

This table will store information about the books in our bookstore. Notice the `user_id` column, which will link books to the user who created them (a foreign key relationship).

```sql
CREATE TABLE `books` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `author` varchar(255) NOT NULL,
  `description` text,
  `user_id` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `books_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

---

## Next Steps

With our database configured and a robust wrapper in place, we're ready to start building the core MVC components. In the next chapter, we'll focus on creating a `View` class to render our templates and integrate it with our `HomeController` to display the home page.

Great work so far!
