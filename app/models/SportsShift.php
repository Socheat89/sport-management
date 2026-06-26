<?php
require_once 'Database.php';

class SportsShift {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
        $this->ensureTable();
    }

    private function ensureTable() {
        $sql = "CREATE TABLE IF NOT EXISTS `sports_shifts` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `name` VARCHAR(100) NOT NULL,
            `start_time` TIME NOT NULL,
            `end_time` TIME NOT NULL,
            `is_active` TINYINT(1) DEFAULT 1,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        $this->db->query($sql);
    }

    public function getAll() {
        $result = $this->db->query("SELECT * FROM sports_shifts ORDER BY start_time");
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function getActive() {
        $result = $this->db->query("SELECT * FROM sports_shifts WHERE is_active = 1 ORDER BY start_time");
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function getById($id) {
        $stmt = $this->db->prepare("SELECT * FROM sports_shifts WHERE id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $shift = $result->fetch_assoc();
        $stmt->close();
        return $shift;
    }

    public function add($name, $startTime, $endTime) {
        $stmt = $this->db->prepare("INSERT INTO sports_shifts (name, start_time, end_time) VALUES (?, ?, ?)");
        $stmt->bind_param('sss', $name, $startTime, $endTime);
        $res = $stmt->execute();
        $stmt->close();
        return $res;
    }

    public function update($id, $name, $startTime, $endTime) {
        $stmt = $this->db->prepare("UPDATE sports_shifts SET name = ?, start_time = ?, end_time = ? WHERE id = ?");
        $stmt->bind_param('sssi', $name, $startTime, $endTime, $id);
        $res = $stmt->execute();
        $stmt->close();
        return $res;
    }

    public function delete($id) {
        $stmt = $this->db->prepare("DELETE FROM sports_shifts WHERE id = ?");
        $stmt->bind_param('i', $id);
        $res = $stmt->execute();
        $stmt->close();
        return $res;
    }

    public function toggleActive($id) {
        $stmt = $this->db->prepare("UPDATE sports_shifts SET is_active = 1 - is_active WHERE id = ?");
        $stmt->bind_param('i', $id);
        $res = $stmt->execute();
        $stmt->close();
        return $res;
    }
}
?>