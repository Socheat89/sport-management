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
            `closed_by` VARCHAR(50) DEFAULT NULL,
            `total_sales` DECIMAL(10,2) DEFAULT 0,
            `total_spent` DECIMAL(10,2) DEFAULT 0,
            `net_cash` DECIMAL(10,2) DEFAULT 0,
            `duration_seconds` INT DEFAULT 0
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        $this->db->query($sql);
        // Ensure id is PRIMARY KEY and AUTO_INCREMENT (fixes dumps missing AUTO_INCREMENT or having id=0)
        try {
            $colCheck = $this->db->query("SHOW COLUMNS FROM `shifts` LIKE 'id'");
            if ($colCheck && ($col = $colCheck->fetch_assoc())) {
                if (stripos($col['Extra'] ?? '', 'auto_increment') === false) {
                    // Reassign any id <= 0 rows first so ALTER TABLE AUTO_INCREMENT never collides
                    $maxRes = $this->db->query("SELECT COALESCE(MAX(`id`), 0) AS max_id FROM `shifts`");
                    $nextId = ($maxRes && ($mr = $maxRes->fetch_assoc())) ? intval($mr['max_id']) : 0;
                    $this->db->query("SET @shift_next_id := {$nextId}");
                    $this->db->query("UPDATE `shifts` SET `id` = (@shift_next_id := @shift_next_id + 1) WHERE `id` <= 0");

                    $pkCheck = $this->db->query("SHOW KEYS FROM `shifts` WHERE Key_name = 'PRIMARY'");
                    if ($pkCheck && $pkCheck->num_rows === 0) {
                        $this->db->query("ALTER TABLE `shifts` ADD PRIMARY KEY (`id`)");
                    }
                    $this->db->query("ALTER TABLE `shifts` MODIFY COLUMN `id` INT(11) NOT NULL AUTO_INCREMENT");
                }
            }
        } catch (Throwable $e) {
            error_log("Shift ensureTable id fix failed: " . $e->getMessage());
        }

        // Ensure closed_by column exists for backward compatibility
        $this->db->query("ALTER TABLE shifts ADD COLUMN IF NOT EXISTS closed_by VARCHAR(50) DEFAULT NULL");
        $this->db->query("ALTER TABLE shifts ADD COLUMN IF NOT EXISTS total_sales DECIMAL(10,2) DEFAULT 0");
        $this->db->query("ALTER TABLE shifts ADD COLUMN IF NOT EXISTS total_spent DECIMAL(10,2) DEFAULT 0");
        $this->db->query("ALTER TABLE shifts ADD COLUMN IF NOT EXISTS net_cash DECIMAL(10,2) DEFAULT 0");
        $this->db->query("ALTER TABLE shifts ADD COLUMN IF NOT EXISTS duration_seconds INT DEFAULT 0");
    }

    public function open($cashierId, $cashierName, $startingCash, $startingCurrency) {
        $this->ensureTable();
        $stmt = $this->db->prepare("INSERT INTO shifts (cashier_id, cashier_name, starting_cash, starting_currency, opened_at) VALUES (?, ?, ?, ?, NOW())");
        if (!$stmt) return false;
        $stmt->bind_param('isds', $cashierId, $cashierName, $startingCash, $startingCurrency);
        $res = $stmt->execute();
        if (!$res) {
            error_log("Shift open failed: " . $this->db->error);
            return false;
        }
        $stmt->close();
        return $this->db->insert_id;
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
        $stmt = $this->db->prepare("SELECT s.*, s.duration_seconds FROM shifts s WHERE DATE(s.closed_at) = CURDATE() AND s.closed_at IS NOT NULL ORDER BY s.closed_at DESC");
        if (!$stmt) return [];
        $stmt->execute();
        $result = $stmt->get_result();
        $shifts = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $shifts;
    }
}
?>