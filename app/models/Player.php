<?php
require_once 'Database.php';

class Player {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
        $this->ensureTable();
    }

    private function ensureTable() {
        $sql = "CREATE TABLE IF NOT EXISTS `players` (
            `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            `name` VARCHAR(255) NOT NULL,
            `minutes` INT DEFAULT 0,
            `fee` DECIMAL(10,2) DEFAULT 0.00,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        $this->db->query($sql);
    }

    public function getAll() {
        $result = $this->db->query("SELECT * FROM players ORDER BY created_at DESC");
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function add($name, $minutes, $fee) {
        $stmt = $this->db->prepare("INSERT INTO players (name, minutes, fee) VALUES (?, ?, ?)");
        $stmt->bind_param('sid', $name, $minutes, $fee);
        $res = $stmt->execute();
        $stmt->close();
        return $res;
    }

    public function getById($id) {
        $stmt = $this->db->prepare("SELECT * FROM players WHERE id = ? LIMIT 1");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $res = $stmt->get_result();
        return $res->fetch_assoc();
    }

    public function update($id, $name, $minutes, $fee) {
        $stmt = $this->db->prepare("UPDATE players SET name = ?, minutes = ?, fee = ? WHERE id = ?");
        $stmt->bind_param('sidi', $name, $minutes, $fee, $id);
        $res = $stmt->execute();
        $stmt->close();
        return $res;
    }

    public function delete($id) {
        $stmt = $this->db->prepare("DELETE FROM players WHERE id = ?");
        $stmt->bind_param('i', $id);
        $res = $stmt->execute();
        $stmt->close();
        return $res;
    }
}

?>
