<?php
require_once 'Database.php';

class Transaction {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
        $this->ensureTable();
    }

    private function ensureTable() {
        $sql = "CREATE TABLE IF NOT EXISTS `transactions` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `product_id` INT NOT NULL,
            `quantity` INT NOT NULL,
            `price` DECIMAL(10,2) NOT NULL,
            `seller_name` VARCHAR(100) DEFAULT NULL,
            `shift_id` INT DEFAULT NULL,
            `table_id` INT DEFAULT NULL,
            `receipt_number` INT DEFAULT NULL,
            `date` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE,
            FOREIGN KEY (`shift_id`) REFERENCES `shifts`(`id`) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        $this->db->query($sql);
        // Ensure columns exist for backward compatibility
        $this->db->query("ALTER TABLE transactions ADD COLUMN IF NOT EXISTS seller_name VARCHAR(100) DEFAULT NULL");
        $this->db->query("ALTER TABLE transactions ADD COLUMN IF NOT EXISTS shift_id INT DEFAULT NULL");
        $this->db->query("ALTER TABLE transactions ADD COLUMN IF NOT EXISTS table_id INT DEFAULT NULL");
        $this->db->query("ALTER TABLE transactions ADD COLUMN IF NOT EXISTS receipt_number INT DEFAULT NULL");
    }

    public function sell($product_id, $quantity, $price, $seller_name = '', $shift_id = null, $table_id = null, $receipt_number = null) {
        // Ensure columns exist
        $this->db->query("ALTER TABLE transactions ADD COLUMN IF NOT EXISTS seller_name VARCHAR(100) DEFAULT NULL");
        $this->db->query("ALTER TABLE transactions ADD COLUMN IF NOT EXISTS shift_id INT DEFAULT NULL");
        $this->db->query("ALTER TABLE transactions ADD COLUMN IF NOT EXISTS table_id INT DEFAULT NULL");
        $this->db->query("ALTER TABLE transactions ADD COLUMN IF NOT EXISTS receipt_number INT DEFAULT NULL");
        $this->db->begin_transaction();
        try {
            // Update stock
            $updateStmt = $this->db->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
            if (!$updateStmt) {
                $err = 'Prepare failed (update products): ' . $this->db->error;
                $this->db->rollback();
                $this->logError($err);
                return $err;
            }
            if (!$updateStmt->bind_param("ii", $quantity, $product_id)) {
                $err = 'Bind failed (update products): ' . $updateStmt->error;
                $this->db->rollback();
                $this->logError($err);
                return $err;
            }
            if (!$updateStmt->execute()) {
                $err = 'Execute failed (update products): ' . $updateStmt->error;
                $this->db->rollback();
                $this->logError($err);
                return $err;
            }

            // Insert transaction record
            $insertSql = "INSERT INTO transactions (product_id, quantity, price, seller_name, shift_id, table_id, receipt_number, date) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";
            $insertStmt = $this->db->prepare($insertSql);
            if (!$insertStmt) {
                $err = 'Prepare failed (insert transaction): ' . $this->db->error;
                $this->db->rollback();
                $this->logError($err . ' | SQL: ' . $insertSql);
                return $err;
            }
            if (!$insertStmt->bind_param("iidsiii", $product_id, $quantity, $price, $seller_name, $shift_id, $table_id, $receipt_number)) {
                $err = 'Bind failed (insert transaction): ' . $insertStmt->error;
                $this->db->rollback();
                $this->logError($err);
                return $err;
            }
            if (!$insertStmt->execute()) {
                $err = 'Execute failed (insert transaction): ' . $insertStmt->error;
                $this->db->rollback();
                $this->logError($err);
                return $err;
            }

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollback();
            $msg = $e->getMessage();
            $this->logError('Exception in sell(): ' . $msg);
            return $msg;
        }
    }

    private function logError($message) {
        $logDir = __DIR__ . '/../logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }
        $file = $logDir . '/pos_errors.log';
        $line = '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;
        @file_put_contents($file, $line, FILE_APPEND | LOCK_EX);
    }

    public function getAll($seller = null) {
        $sql = "SELECT t.*, p.name as product_name FROM transactions t LEFT JOIN products p ON t.product_id = p.id";
        if ($seller) {
            $sql .= " WHERE t.seller_name = ?";
        }
        $stmt = $this->db->prepare($sql);
        if ($seller) {
            $stmt->bind_param("s", $seller);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        $transactions = $result->fetch_all(MYSQLI_ASSOC);
        // Set product_name to 'Unknown' if null
        foreach ($transactions as &$trans) {
            if ($trans['product_name'] === null) {
                $trans['product_name'] = 'Unknown';
            }
        }
        return $transactions;
    }

    public function getRecent($hours = 24) {
        $stmt = $this->db->prepare("SELECT t.*, p.name as product_name FROM transactions t LEFT JOIN products p ON t.product_id = p.id WHERE t.date >= DATE_SUB(NOW(), INTERVAL ? HOUR)");
        $stmt->bind_param("i", $hours);
        $stmt->execute();
        $result = $stmt->get_result();
        $transactions = $result->fetch_all(MYSQLI_ASSOC);
        // Set product_name to 'Unknown' if null
        foreach ($transactions as &$trans) {
            if ($trans['product_name'] === null) {
                $trans['product_name'] = 'Unknown';
            }
        }
        return $transactions;
    }

    public function getTodaySales($seller = null) {
        // Sum POS transactions
        $sql = "SELECT SUM(price * quantity) as total FROM transactions WHERE DATE(date) = CURDATE()";
        if ($seller) {
            $sql .= " AND seller_name = ?";
        }
        $stmt = $this->db->prepare($sql);
        if ($seller) {
            $stmt->bind_param("s", $seller);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $posTotal = $row['total'] ?? 0;

        // Sum table sales
        $tableSql = "SELECT SUM(total_price) as total FROM table_sales WHERE DATE(stop_time) = CURDATE()";
        if ($seller) {
            $tableSql .= " AND processed_by = ?";
        }
        $tableStmt = $this->db->prepare($tableSql);
        if ($seller) {
            $tableStmt->bind_param("s", $seller);
        }
        $tableStmt->execute();
        $tableResult = $tableStmt->get_result();
        $tableRow = $tableResult->fetch_assoc();
        $tableTotal = $tableRow['total'] ?? 0;

        return $posTotal + $tableTotal;
    }

    public function getByDateRange($start, $end, $seller = null) {
        $sql = "SELECT t.*, p.name as product_name FROM transactions t LEFT JOIN products p ON t.product_id = p.id WHERE DATE(t.date) BETWEEN ? AND ?";
        if ($seller) {
            $sql .= " AND t.seller_name = ?";
        }
        $sql .= " ORDER BY t.date DESC";
        $stmt = $this->db->prepare($sql);
        if ($seller) {
            $stmt->bind_param("sss", $start, $end, $seller);
        } else {
            $stmt->bind_param("ss", $start, $end);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        $transactions = $result->fetch_all(MYSQLI_ASSOC);
        // Set product_name to 'Unknown' if null
        foreach ($transactions as &$trans) {
            if ($trans['product_name'] === null) {
                $trans['product_name'] = 'Unknown';
            }
        }
        return $transactions;
    }

    public function getByTableId($tableId) {
        $stmt = $this->db->prepare("SELECT t.*, p.name as product_name FROM transactions t LEFT JOIN products p ON t.product_id = p.id WHERE t.table_id = ? ORDER BY t.date DESC");
        $stmt->bind_param("i", $tableId);
        $stmt->execute();
        $result = $stmt->get_result();
        $transactions = $result->fetch_all(MYSQLI_ASSOC);
        // Set product_name to 'Unknown' if null
        foreach ($transactions as &$trans) {
            if ($trans['product_name'] === null) {
                $trans['product_name'] = 'Unknown';
            }
        }
        return $transactions;
    }

    public function getByShiftId($shiftId, $openedAt = null, $seller = null) {
        $this->db->query("ALTER TABLE transactions ADD COLUMN IF NOT EXISTS shift_id INT DEFAULT NULL");
        $sql = "SELECT t.*, p.name as product_name FROM transactions t LEFT JOIN products p ON t.product_id = p.id WHERE (t.shift_id = ?";
        $params = [$shiftId];
        $types = "i";
        if ($openedAt && $seller) {
            $sql .= " OR (t.shift_id IS NULL AND t.date >= ? AND t.seller_name = ?)";
            $params[] = $openedAt;
            $params[] = $seller;
            $types .= "ss";
        }
        $sql .= ") ORDER BY t.date DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        $transactions = $result->fetch_all(MYSQLI_ASSOC);
        // Set product_name to 'Unknown' if null
        foreach ($transactions as &$trans) {
            if ($trans['product_name'] === null) {
                $trans['product_name'] = 'Unknown';
            }
        }
        return $transactions;
    }

    public function returnItem($transactionId, $productId, $quantity) {
        $this->db->begin_transaction();
        try {
            // Update stock back
            $stmt = $this->db->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");
            $stmt->bind_param("ii", $quantity, $productId);
            $stmt->execute();
            // Delete the transaction
            $stmt = $this->db->prepare("DELETE FROM transactions WHERE id = ?");
            $stmt->bind_param("i", $transactionId);
            $stmt->execute();
            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollback();
            return false;
        }
    }
}