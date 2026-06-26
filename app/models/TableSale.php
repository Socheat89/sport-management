<?php
require_once 'Database.php';

class TableSale {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function getByDateRange($start, $end, $processedBy = null) {
        $sql = "SELECT * FROM table_sales WHERE DATE(stop_time) BETWEEN ? AND ?";
        if ($processedBy) {
            $sql .= " AND processed_by = ?";
        }
        $sql .= " ORDER BY stop_time DESC";
        $stmt = $this->db->prepare($sql);
        if ($processedBy) {
            $stmt->bind_param("sss", $start, $end, $processedBy);
        } else {
            $stmt->bind_param("ss", $start, $end);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function getAll($processedBy = null) {
        $sql = "SELECT * FROM table_sales";
        if ($processedBy) {
            $sql .= " WHERE processed_by = ?";
        }
        $sql .= " ORDER BY stop_time DESC";
        $stmt = $this->db->prepare($sql);
        if ($processedBy) {
            $stmt->bind_param("s", $processedBy);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function getById($id) {
        $sql = "SELECT * FROM table_sales WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }

    public function getTodayTotal($processedBy = null) {
        $sql = "SELECT SUM(total_price) as total FROM table_sales WHERE DATE(stop_time) = CURDATE()";
        if ($processedBy) {
            $sql .= " AND processed_by = ?";
        }
        $stmt = $this->db->prepare($sql);
        if ($processedBy) {
            $stmt->bind_param("s", $processedBy);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        return $row['total'] ?? 0;
    }
}
?>