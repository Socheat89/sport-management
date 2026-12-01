<?php
class Database {
    private static $instance = null;
    private $conn;

    private function __construct() {
        $port = defined('DB_PORT') ? (int)DB_PORT : 3306;
        $this->conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, $port);
        if ($this->conn->connect_error) {
            die("Connection failed: " . $this->conn->connect_error);
        }
        $this->conn->set_charset('utf8mb4');
        // Set MySQL session timezone. Shared hosts often lack named timezone tables; use fixed offset UTC+7 (Cambodia) to avoid fatal errors.
        try {
            // Prefer offset for maximum compatibility
            $this->conn->query("SET time_zone = '+07:00'");
        } catch (Throwable $e) {
            // Silently ignore; server will fall back to its default time zone.
        }
    }

    public static function getInstance() {
        if (self::$instance == null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    public function getConnection() {
        return $this->conn;
    }
}
?>