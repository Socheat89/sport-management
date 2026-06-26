<?php
require_once __DIR__ . '/Database.php';

class StockMovement {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
        $this->ensureTable();
    }

    private function ensureTable() {
        $sql = "CREATE TABLE IF NOT EXISTS `stock_movements` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `product_id` INT NOT NULL,
            `type` VARCHAR(10) NOT NULL,
            `qty` INT NOT NULL,
            `note` TEXT DEFAULT NULL,
            `source_user` VARCHAR(100) DEFAULT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        $this->db->query($sql);
    }

    public function create($productId, $type, $qty, $note = null, $sourceUser = null) {
        $stmt = $this->db->prepare("INSERT INTO stock_movements (product_id, type, qty, note, source_user, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        if (!$stmt) return false;
        $stmt->bind_param('isiss', $productId, $type, $qty, $note, $sourceUser);
        return $stmt->execute();
    }

    public function getByDateRange($start, $end, $type = null) {
        $sql = "SELECT sm.*, p.name as product_name, p.image, p.image_data, p.mime_type FROM stock_movements sm LEFT JOIN products p ON sm.product_id = p.id WHERE DATE(sm.created_at) BETWEEN ? AND ?";
        $params = [$start, $end];
        if ($type) {
            $sql .= " AND sm.type = ?";
            $params[] = $type;
        }
        $sql .= " ORDER BY sm.created_at DESC";
        $stmt = $this->db->prepare($sql);
        if ($type) {
            $stmt->bind_param('sss', $params[0], $params[1], $params[2]);
        } else {
            $stmt->bind_param('ss', $params[0], $params[1]);
        }
        $stmt->execute();
        $res = $stmt->get_result();
        return $res->fetch_all(MYSQLI_ASSOC);
    }

    public function getRecent($hours = 168, $type = null) {
        $sql = "SELECT sm.*, p.name as product_name, p.image, p.image_data, p.mime_type FROM stock_movements sm LEFT JOIN products p ON sm.product_id = p.id WHERE sm.created_at >= DATE_SUB(NOW(), INTERVAL ? HOUR)";
        if ($type) {
            $sql .= " AND sm.type = '" . $this->db->real_escape_string($type) . "'";
        }
        $sql .= " ORDER BY sm.created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param('i', $hours);
        $stmt->execute();
        $res = $stmt->get_result();
        return $res->fetch_all(MYSQLI_ASSOC);
    }
}

?>
