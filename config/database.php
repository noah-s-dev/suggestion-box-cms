<?php
/**
 * Database Configuration
 * Digital Suggestion Box CMS
 */

class Database {
    private $host = 'localhost';
    private $db_name = 'suggestion_box_cms';
    private $username = 'root';
    private $password = '';
    private $charset = 'utf8mb4';
    private $pdo;

    /**
     * Get database connection
     */
    public function getConnection() {
        $this->pdo = null;

        try {
            $dsn = "mysql:host=" . $this->host . ";dbname=" . $this->db_name . ";charset=" . $this->charset;
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];

            $this->pdo = new PDO($dsn, $this->username, $this->password, $options);
        } catch(PDOException $exception) {
            echo "Connection error: " . $exception->getMessage();
            die();
        }

        return $this->pdo;
    }

    /**
     * Close database connection
     */
    public function closeConnection() {
        $this->pdo = null;
    }

    /**
     * Test database connection
     */
    public function testConnection() {
        try {
            $connection = $this->getConnection();
            if ($connection) {
                return true;
            }
        } catch (Exception $e) {
            return false;
        }
        return false;
    }
}

// Global database instance
$database = new Database();
$pdo = $database->getConnection();
?>

