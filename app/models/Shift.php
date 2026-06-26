<?php
require_once __DIR__ . '/Database.php';

class Shift {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    private function ensureTable() {
        $sql = "CREATE TABLE IF NOT EXISTS `shifts` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `cashier_id` INT NOT NULL,
            `cashier_name` VARCHAR(50) NOT NULL,
            `starting_cash` DECIMAL(10,2) NOT NULL,
            `starting_currency` ENUM('riel', 'usd') NOT NULL DEFAULT 'riel',
            `opened_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `closed_at` TIMESTAMP NULL DEFAULT NULL,
            `closed_by` VARCHAR(50) DEFAULT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        $this->db->query($sql);
        // Ensure closed_by column exists for backward compatibility
        $this->db->query("ALTER TABLE shifts ADD COLUMN IF NOT EXISTS closed_by VARCHAR(50) DEFAULT NULL");
    }

    public function open($cashierId, $cashierName, $startingCash, $startingCurrency) {
        $this->ensureTable();
        $stmt = $this->db->prepare("INSERT INTO shifts (cashier_id, cashier_name, starting_cash, starting_currency) VALUES (?, ?, ?, ?)");
        if (!$stmt) return false;
        $stmt->bind_param('isds', $cashierId, $cashierName, $startingCash, $startingCurrency);
        $res = $stmt->execute();
        $stmt->close();
        return $res ? $this->db->insert_id : false;
    }

    public function close($shiftId, $closedBy = null) {
        $this->ensureTable();
        $stmt = $this->db->prepare("UPDATE shifts SET closed_at = NOW(), closed_by = ? WHERE id = ? AND closed_at IS NULL");
        if (!$stmt) return false;
        $stmt->bind_param('si', $closedBy, $shiftId);
        $res = $stmt->execute();
        $stmt->close();
        return $res;
    }

    public function getOpenShift() {
        $this->ensureTable();
        $stmt = $this->db->prepare("SELECT * FROM shifts WHERE closed_at IS NULL ORDER BY opened_at DESC LIMIT 1");
        if (!$stmt) return null;
        $stmt->execute();
        $result = $stmt->get_result();
        $shift = $result->fetch_assoc();
        $stmt->close();
        return $shift;
    }

    public function getClosedShiftsToday() {
        $this->ensureTable();
        $stmt = $this->db->prepare("SELECT s.*, SUM(t.price * t.quantity) as total_sales, TIMESTAMPDIFF(SECOND, s.opened_at, s.closed_at) as duration_seconds FROM shifts s LEFT JOIN transactions t ON t.seller_name = s.cashier_name AND DATE(t.date) = DATE(s.opened_at) WHERE DATE(s.closed_at) = CURDATE() AND s.closed_at IS NOT NULL GROUP BY s.id ORDER BY s.closed_at DESC");
        if (!$stmt) return [];
        $stmt->execute();
        $result = $stmt->get_result();
        $shifts = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $shifts;
    }
}
?>