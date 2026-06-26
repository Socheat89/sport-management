<?php
require_once 'Database.php';

class Event {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
        $this->ensureTable();
    }

    private function ensureTable() {
        $sql = "CREATE TABLE IF NOT EXISTS `events` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `name` VARCHAR(255) NOT NULL,
            `date` DATE NOT NULL,
            `description` TEXT,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        $this->db->query($sql);
    }

    public function getAll() {
        $result = $this->db->query("SELECT * FROM events");
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function add($name, $date, $description) {
        $stmt = $this->db->prepare("INSERT INTO events (name, date, description) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $name, $date, $description);
        return $stmt->execute();
    }

    public function getById($id) {
        $stmt = $this->db->prepare("SELECT * FROM events WHERE id = ? LIMIT 1");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $res = $stmt->get_result();
        return $res->fetch_assoc();
    }

    public function update($id, $name, $date, $description) {
        $stmt = $this->db->prepare("UPDATE events SET name = ?, date = ?, description = ? WHERE id = ?");
        $stmt->bind_param("sssi", $name, $date, $description, $id);
        return $stmt->execute();
    }

    public function delete($id) {
        $stmt = $this->db->prepare("DELETE FROM events WHERE id = ?");
        $stmt->bind_param("i", $id);
        return $stmt->execute();
    }
}
?>