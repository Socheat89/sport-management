<?php
require_once 'Database.php';
require_once __DIR__ . '/TableBookingPricing.php';

class GameTable {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
        $this->ensureTable();
    }

    private function logError($message, $context = []) {
        try {
            $dir = __DIR__ . '/../../logs';
            if (!is_dir($dir)) {
                @mkdir($dir, 0777, true);
            }
            $line = date('c') . ' [GameTable] ' . $message;
            if (!empty($context)) {
                $safe = @json_encode($context, JSON_UNESCAPED_UNICODE);
                if ($safe) {
                    $line .= ' | ctx=' . $safe;
                }
            }
            if ($this->db && method_exists($this->db, 'error') && !empty($this->db->error)) {
                $line .= ' | db_error=' . $this->db->error;
            }
            @file_put_contents($dir . '/schedule_errors.log', $line . PHP_EOL, FILE_APPEND);
        } catch (\Throwable $e) {
            // Swallow logging errors
        }
    }

    private function ensureTable() {
        $sql = "CREATE TABLE IF NOT EXISTS `game_tables` (
            `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            `sport_type` VARCHAR(50) NOT NULL,
            `name` VARCHAR(255) NOT NULL,
            `minutes` INT DEFAULT 0,
            `is_running` TINYINT(1) DEFAULT 0,
            `start_time` DATETIME DEFAULT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        $this->db->query($sql);

        // Check and add new columns
        $columns = [
            'booked_by' => "VARCHAR(255) DEFAULT NULL",
            'phone' => "VARCHAR(20) DEFAULT NULL",
            'booked_at' => "DATETIME DEFAULT NULL",
            'status' => "ENUM('available', 'booked', 'running') DEFAULT 'available'",
            'processed_by' => "VARCHAR(50) DEFAULT NULL",
            'booking_date' => "DATE DEFAULT NULL",
            'start_time' => "TIME DEFAULT NULL",
            'duration_hours' => "DECIMAL(4,2) DEFAULT NULL",
            'day_type' => "ENUM('normal', 'weekend', 'holiday') DEFAULT 'normal'",
            'sort_order' => "INT DEFAULT 0",
            'image' => "VARCHAR(255) DEFAULT NULL",
            'table_number' => "INT DEFAULT 0",
            'shift_id' => "INT DEFAULT NULL",
            'is_archived' => "TINYINT(1) DEFAULT 0",
            'table_type' => "ENUM('small', 'big_back', 'big_front') DEFAULT 'small'",
            'shift_type' => "ENUM('morning', 'afternoon', 'night') DEFAULT NULL",
            'original_price' => "DECIMAL(12,2) DEFAULT 0",
            'added_price' => "DECIMAL(12,2) DEFAULT 0",
            'total_price' => "DECIMAL(12,2) DEFAULT 0",
            'discount' => "DECIMAL(12,2) DEFAULT 0"
        ];
        foreach ($columns as $col => $def) {
            $result = $this->db->query("SHOW COLUMNS FROM `game_tables` LIKE '$col'");
            if ($result->num_rows == 0) {
                $this->db->query("ALTER TABLE `game_tables` ADD COLUMN `$col` $def");
            }
        }

        // Create table_times table
        $sql_times = "CREATE TABLE IF NOT EXISTS `table_times` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `table_id` INT NOT NULL,
            `start_time` TIME NOT NULL,
            `end_time` TIME NOT NULL,
            `shift_id` INT DEFAULT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (`table_id`) REFERENCES `game_tables`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        $this->db->query($sql_times);

        // Check and add shift_id column if not exists
        $result = $this->db->query("SHOW COLUMNS FROM `table_times` LIKE 'shift_id'");
        if ($result->num_rows == 0) {
            $this->db->query("ALTER TABLE `table_times` ADD COLUMN `shift_id` INT DEFAULT NULL");
        }

        // Create table_sales table if not exists (used by stop())
        $sql_sales = "CREATE TABLE IF NOT EXISTS `table_sales` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `table_id` INT NOT NULL,
            `table_name` VARCHAR(255) DEFAULT NULL,
            `sport_type` VARCHAR(100) DEFAULT NULL,
            `day_type` ENUM('normal','weekend','holiday') DEFAULT 'normal',
            `start_time` DATETIME DEFAULT NULL,
            `duration_minutes` INT DEFAULT 0,
            `price_per_hour` DECIMAL(10,2) DEFAULT 0,
            `total_price` DECIMAL(12,2) DEFAULT 0,
            `processed_by` VARCHAR(100) DEFAULT NULL,
            `shift_id` INT DEFAULT NULL,
            `stop_time` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        $this->db->query($sql_sales);

        // Ensure created_at column exists on legacy installations
        $resCols = $this->db->query("SHOW COLUMNS FROM `table_sales` LIKE 'created_at'");
        if ($resCols && $resCols->num_rows === 0) {
            // Add created_at as nullable; we'll insert explicit values
            $this->db->query("ALTER TABLE `table_sales` ADD COLUMN `created_at` TIMESTAMP NULL DEFAULT NULL");
        }
    }

    public function getAll() {
        $result = $this->db->query("SELECT * FROM game_tables WHERE is_archived = 0 ORDER BY created_at DESC, day_type, sort_order");
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function getBookedTables($user = null) {
        $sql = "SELECT * FROM game_tables WHERE status = 'booked' OR booked_by IS NOT NULL";
        if ($user) {
            $sql .= " AND processed_by = ?";
        }
        $sql .= " ORDER BY booked_at DESC";
        $stmt = $this->db->prepare($sql);
        if ($user) {
            $stmt->bind_param('s', $user);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function getRunningTablesByShift($shift_id) {
        $stmt = $this->db->prepare("SELECT * FROM game_tables WHERE shift_id = ? AND is_running = 1 AND is_archived = 0");
        $stmt->bind_param('i', $shift_id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function getTablesByShift($shift_id) {
        $stmt = $this->db->prepare("SELECT * FROM game_tables WHERE shift_id = ? AND is_archived = 0");
        $stmt->bind_param('i', $shift_id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function getArchivedTablesByShift($shift_id) {
        $stmt = $this->db->prepare("SELECT * FROM game_tables WHERE shift_id = ? AND is_archived = 1");
        $stmt->bind_param('i', $shift_id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function archiveTablesByShift($shift_id) {
        $stmt = $this->db->prepare("UPDATE game_tables SET is_archived = 1 WHERE shift_id = ?");
        $stmt->bind_param('i', $shift_id);
        $stmt->execute();
        $stmt->close();
    }

    public function archiveAllTables() {
        $stmt = $this->db->prepare("UPDATE game_tables SET is_archived = 1");
        $stmt->execute();
        $stmt->close();
    }

    public function getAllRunning() {
        $result = $this->db->query("SELECT * FROM game_tables WHERE is_running = 1");
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function add($sport_type, $name, $minutes, $day_type = 'normal', $table_number = 0, $start_time = null, $shift_id = null, $duration_hours = null, $table_type = 'small', $shift_type = null) {
        // Get the next sort_order for this day_type
        $stmt = $this->db->prepare("SELECT MAX(sort_order) as max_order FROM game_tables WHERE day_type = ?");
        $stmt->bind_param('s', $day_type);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $nextOrder = ($row['max_order'] ?? -1) + 1;
        $stmt->close();

        if (empty($start_time)) $start_time = '00:00';

        $stmt = $this->db->prepare("INSERT INTO game_tables (sport_type, name, minutes, day_type, sort_order, table_number, start_time, shift_id, duration_hours, table_type, shift_type) VALUES (?, ?, ?, ?, ?, ?, CONCAT('2000-01-01 ', ?, ':00'), ?, ?, ?, ?)");
        $stmt->bind_param('ssisiisssss', $sport_type, $name, $minutes, $day_type, $nextOrder, $table_number, $start_time, $shift_id, $duration_hours, $table_type, $shift_type);
        $res = $stmt->execute();
        $insertId = $this->db->insert_id;
        $stmt->close();
        return $res ? $insertId : false;
    }

    public function getById($id, $forUpdate = false) {
        $sql = "SELECT * FROM game_tables WHERE id = ? LIMIT 1";
        $stmt = $this->db->prepare($sql . ($forUpdate ? ' FOR UPDATE' : ''));
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $res = $stmt->get_result();
        return $res->fetch_assoc();
    }

    public function update($id, $sport_type, $name, $minutes, $day_type = 'normal', $start_time = null, $shift_id = null, $duration_hours = null, $table_type = null, $shift_type = null, $table_number = null) {
        $setParts = ["sport_type = ?", "name = ?", "minutes = ?", "day_type = ?", "start_time = CONCAT('2000-01-01 ', ?, ':00')", "shift_id = ?", "duration_hours = ?"];
        $params = [$sport_type, $name, $minutes, $day_type, $start_time, $shift_id, $duration_hours];
        $types = 'ssissid';
        if ($table_type !== null) {
            $setParts[] = "table_type = ?";
            $params[] = $table_type;
            $types .= 's';
        }
        if ($shift_type !== null) {
            $setParts[] = "shift_type = ?";
            $params[] = $shift_type;
            $types .= 's';
        }
        if ($table_number !== null) {
            $setParts[] = "table_number = ?";
            $params[] = $table_number;
            $types .= 'i';
        }
        $params[] = $id;
        $types .= 'i';
        $sql = "UPDATE game_tables SET " . implode(', ', $setParts) . " WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $res = $stmt->execute();
        $stmt->close();
        return $res;
    }

    public function delete($id) {
        $this->db->begin_transaction();
        try {
            if (!$this->getById($id, true)) {
                $this->db->rollback();
                return false;
            }
            $stmt = $this->db->prepare("DELETE FROM table_sales WHERE table_id = ?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();

            $stmt = $this->db->prepare("DELETE FROM game_tables WHERE id = ?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            $this->db->commit();
            return true;
        } catch (mysqli_sql_exception $error) {
            $this->db->rollback();
            $this->logError('Unable to delete table', ['table_id' => $id, 'db_error' => $error->getMessage()]);
            return false;
        }
    }

    public function duplicate($id) {
        $table = $this->getById($id);
        if (!$table) return false;

        $newName = $table['name'] . ' (Copy)';
        // Get the next sort_order for this day_type
        $stmt = $this->db->prepare("SELECT MAX(sort_order) as max_order FROM game_tables WHERE day_type = ?");
        $stmt->bind_param('s', $table['day_type']);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $nextOrder = ($row['max_order'] ?? -1) + 1;
        $stmt->close();

        $stmt = $this->db->prepare("INSERT INTO game_tables (sport_type, name, minutes, day_type, sort_order, start_time, shift_id, shift_type) VALUES (?, ?, ?, ?, ?, CONCAT('2000-01-01 ', ?, ':00'), ?, ?)");
        $stmt->bind_param('ssisisis', $table['sport_type'], $newName, intval($table['minutes']), $table['day_type'], $nextOrder, $table['start_time'], $table['shift_id'], $table['shift_type']);
        $res = $stmt->execute();
        $stmt->close();
        return $res;
    }

    public function updateOrder($order, $dayType = 'normal') {
        if (!is_array($order)) {
            return false;
        }
        foreach ($order as $index => $id) {
            $stmt = $this->db->prepare("UPDATE game_tables SET sort_order = ? WHERE id = ? AND day_type = ?");
            $stmt->bind_param('iis', $index, $id, $dayType);
            $stmt->execute();
            $stmt->close();
        }
        return true;
    }

    public function start($id) {
        $stmt = $this->db->prepare("UPDATE game_tables SET is_running = 1, start_time = NOW() WHERE id = ?");
        $stmt->bind_param('i', $id);
        $res = $stmt->execute();
        $stmt->close();
        return $res;
    }

    public function refreshPricing($id, $discount = null, ?TableBookingPricing $pricing = null) {
        $table = $this->getById($id);
        if (!$table) {
            return false;
        }
        $table['discount'] = TableBookingPricing::normalizeDiscount($discount ?? $table['discount'] ?? 0);
        $pricing = $pricing ?? new TableBookingPricing();
        $price = $pricing->calculate($table, $this->getTableTimes($id));
        $this->savePricing($id, $price, $table['discount']);
        return $price;
    }

    private function savePricing($id, array $price, $discount) {
        $stmt = $this->db->prepare("UPDATE game_tables SET original_price = ?, added_price = ?, total_price = ?, discount = ? WHERE id = ?");
        $stmt->bind_param('ddddi', $price['originalPrice'], $price['addedPrice'], $price['totalPrice'], $discount, $id);
        $stmt->execute();
        $stmt->close();
    }

    public function stop($id, $processedByOverride = null) {
        $this->db->begin_transaction();
        try {
            $table = $this->getById($id, true);
            if (!$table) {
                $this->db->rollback();
                return false;
            }

            $totalPrice = null;
            if (!empty($table['start_time']) && ($table['is_running'] || !empty($table['booked_by']))) {
                $pricing = new TableBookingPricing();
                $price = $pricing->calculate($table, $this->getTableTimes($id));
                $minutes = $price['originalMinutes'] + $price['addedMinutes'];
                if ($table['is_running'] || $minutes > 0) {
                    $startTime = $table['start_time'];
                    if (!$table['is_running']) {
                        $bookingDate = $table['booking_date'] ?: date('Y-m-d');
                        $startTime = $bookingDate . ' ' . date('H:i:s', strtotime($startTime));
                    }
                    $stopTime = date('Y-m-d H:i:s', strtotime($startTime) + $minutes * 60);
                    $createdAt = $table['created_at'] ?: $startTime;
                    $processedBy = $processedByOverride ?: $table['processed_by'];
                    $totalPrice = $price['totalPrice'];
                    $effectiveRate = $minutes > 0 ? $totalPrice / ($minutes / 60) : 0.0;

                    $stmt = $this->db->prepare("INSERT INTO table_sales (table_id, table_name, sport_type, day_type, start_time, duration_minutes, price_per_hour, total_price, processed_by, shift_id, stop_time, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->bind_param('issssiddsiss', $id, $table['name'], $table['sport_type'], $table['day_type'],
                        $startTime, $minutes, $effectiveRate, $totalPrice, $processedBy, $table['shift_id'], $stopTime, $createdAt);
                    $stmt->execute();
                    $stmt->close();

                    $this->savePricing($id, $price, TableBookingPricing::normalizeDiscount($table['discount']));
                    $stmt = $this->db->prepare("DELETE FROM table_times WHERE table_id = ?");
                    $stmt->bind_param('i', $id);
                    $stmt->execute();
                    $stmt->close();
                }
            }

            $stmt = $this->db->prepare("UPDATE game_tables SET is_running = 0, status = 'available', booked_by = NULL, phone = NULL, booked_at = NULL, processed_by = NULL, booking_date = NULL, duration_hours = NULL WHERE id = ?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            $this->db->commit();
            return $totalPrice ?? true;
        } catch (mysqli_sql_exception $error) {
            $this->db->rollback();
            $this->logError('Unable to stop table', ['table_id' => $id, 'db_error' => $error->getMessage()]);
            return false;
        }
    }

    public function book($id, $booked_by, $phone, $processed_by = null, $booking_date = null, $start_time = null, $duration_hours = null) {
        $stmt = $this->db->prepare("UPDATE game_tables SET booked_by = ?, phone = ?, booked_at = NOW(), status = 'booked', processed_by = ?, booking_date = ?, start_time = CONCAT('2000-01-01 ', ?, ':00'), duration_hours = ?, discount = 0 WHERE id = ? AND status = 'available'");
        $stmt->bind_param('sssssdi', $booked_by, $phone, $processed_by, $booking_date, $start_time, $duration_hours, $id);
        $res = $stmt->execute();
        $booked = $res && $stmt->affected_rows > 0;
        $stmt->close();
        if ($booked) {
            $this->refreshPricing($id);
        }
        return $booked;
    }

    public function cancelBooking($id) {
        $stmt = $this->db->prepare("UPDATE game_tables SET booked_by = NULL, phone = NULL, booked_at = NULL, status = 'available', processed_by = NULL, booking_date = NULL, start_time = NULL, duration_hours = NULL, discount = 0, original_price = 0, added_price = 0, total_price = 0 WHERE id = ?");
        $stmt->bind_param('i', $id);
        $res = $stmt->execute();
        $stmt->close();
        return $res;
    }

    public function startBooked($id) {
        $stmt = $this->db->prepare("UPDATE game_tables SET is_running = 1, start_time = NOW(), status = 'running' WHERE id = ? AND status = 'booked'");
        $stmt->bind_param('i', $id);
        $res = $stmt->execute();
        $stmt->close();
        return $res;
    }

    public function getSalesForTable($tableId) {
        $stmt = $this->db->prepare("SELECT * FROM table_sales WHERE table_id = ? ORDER BY stop_time DESC");
        $stmt->bind_param('i', $tableId);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function getSalesByShift($shiftId) {
        $stmt = $this->db->prepare("SELECT ts.*, gt.discount FROM table_sales ts LEFT JOIN game_tables gt ON ts.table_id = gt.id WHERE ts.shift_id = ? ORDER BY ts.stop_time DESC");
        $stmt->bind_param('i', $shiftId);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function getAllSales() {
        $result = $this->db->query("SELECT ts.*, gt.discount FROM table_sales ts LEFT JOIN game_tables gt ON ts.table_id = gt.id ORDER BY ts.stop_time DESC");
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function addTableTime($tableId, $startTime, $endTime, $shiftId = null) {
        $stmt = $this->db->prepare("INSERT INTO table_times (table_id, start_time, end_time, shift_id) VALUES (?, ?, ?, ?)");
        $stmt->bind_param('issi', $tableId, $startTime, $endTime, $shiftId);
        $res = $stmt->execute();
        $stmt->close();
        if ($res) {
            $this->refreshPricing($tableId);
        }
        return $res;
    }

    public function getTableTimes($tableId) {
        $stmt = $this->db->prepare("SELECT tt.*, ss.name as shift_name FROM table_times tt LEFT JOIN sports_shifts ss ON tt.shift_id = ss.id WHERE tt.table_id = ? ORDER BY tt.start_time");
        $stmt->bind_param('i', $tableId);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function deleteTableTime($id) {
        $query = $this->db->prepare("SELECT table_id FROM table_times WHERE id = ?");
        $query->bind_param('i', $id);
        $query->execute();
        $time = $query->get_result()->fetch_assoc();
        $query->close();
        if (!$time) {
            return false;
        }

        $stmt = $this->db->prepare("DELETE FROM table_times WHERE id = ?");
        $stmt->bind_param('i', $id);
        $res = $stmt->execute();
        $stmt->close();
        if ($res) {
            $this->refreshPricing($time['table_id']);
        }
        return $res;
    }
}

?>
