<?php
require_once 'Database.php';

class TableSale {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function getByDateRange($start, $end, $processedBy = null) {
        $sql = "SELECT ts.*, gt.discount FROM table_sales ts LEFT JOIN game_tables gt ON ts.table_id = gt.id WHERE DATE(ts.stop_time) BETWEEN ? AND ?";
        if ($processedBy) {
            $sql .= " AND ts.processed_by = ?";
        }
        $sql .= " ORDER BY ts.stop_time DESC";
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
        $sql = "SELECT ts.*, gt.discount FROM table_sales ts LEFT JOIN game_tables gt ON ts.table_id = gt.id";
        if ($processedBy) {
            $sql .= " WHERE ts.processed_by = ?";
        }
        $sql .= " ORDER BY ts.stop_time DESC";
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
        // Sum today's total from the game_tables.total_price column
        // This uses the game_tables.created_at timestamp to determine "today".
        $sql = "SELECT SUM(total_price) as total FROM game_tables WHERE DATE(created_at) = CURDATE()";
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

    public function delete($id) {
        $sale = $this->getById($id);
        $sql = "DELETE FROM table_sales WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $id);
        $deleted = $stmt->execute();
        $stmt->close();

        if ($deleted && $sale && !empty($sale['table_id'])) {
            $tableId = intval($sale['table_id']);
            $cntStmt = $this->db->prepare("SELECT COUNT(*) AS cnt FROM table_sales WHERE table_id = ?");
            if ($cntStmt) {
                $cntStmt->bind_param("i", $tableId);
                $cntStmt->execute();
                $row = $cntStmt->get_result()->fetch_assoc();
                $cntStmt->close();
                if (intval($row['cnt'] ?? 0) === 0) {
                    $resetStmt = $this->db->prepare("UPDATE game_tables SET original_price = 0, added_price = 0, total_price = 0, discount = 0 WHERE id = ? AND is_running = 0 AND status = 'available'");
                    if ($resetStmt) {
                        $resetStmt->bind_param("i", $tableId);
                        $resetStmt->execute();
                        $resetStmt->close();
                    }
                }
            }
        }
        return $deleted;
    }

    /**
     * Fetch records from game_tables that represent completed sales within a date range.
     * This helps include rows where total_price is stored on game_tables instead of table_sales.
     */
    public function getGameTableSalesByDateRange($start, $end, $processedBy = null) {
        $sql = "SELECT gt.id as table_id, gt.name as table_name, gt.sport_type, gt.day_type, gt.start_time, gt.minutes as duration_minutes, gt.original_price, gt.added_price, gt.total_price, gt.processed_by, gt.shift_id, gt.created_at FROM game_tables gt WHERE DATE(gt.created_at) BETWEEN ? AND ? AND gt.total_price IS NOT NULL AND gt.total_price > 0";
        if ($processedBy) {
            $sql .= " AND gt.processed_by = ?";
        }
        $sql .= " ORDER BY gt.created_at DESC";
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
}
?>