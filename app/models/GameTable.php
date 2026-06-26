<?php
require_once 'Database.php';

class GameTable {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
        $this->ensureTable();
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
            'table_size' => "ENUM('small', 'front_middle', 'large_back') DEFAULT 'small'"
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

    public function archiveTablesByShift($shift_id) {
        $stmt = $this->db->prepare("UPDATE game_tables SET is_archived = 1 WHERE shift_id = ?");
        $stmt->bind_param('i', $shift_id);
        $stmt->execute();
        $stmt->close();
    }

    public function add($sport_type, $name, $minutes, $day_type = 'normal', $table_number = 0, $start_time = null, $shift_id = null, $duration_hours = null, $table_size = 'small') {
        // Check if table_number is already used
        if ($table_number > 0) {
            $stmt = $this->db->prepare("SELECT id FROM game_tables WHERE table_number = ? LIMIT 1");
            $stmt->bind_param('i', $table_number);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result->num_rows > 0) {
                $stmt->close();
                return false; // Already exists
            }
            $stmt->close();
        }

        // Get the next sort_order for this day_type
        $stmt = $this->db->prepare("SELECT MAX(sort_order) as max_order FROM game_tables WHERE day_type = ?");
        $stmt->bind_param('s', $day_type);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $nextOrder = ($row['max_order'] ?? -1) + 1;
        $stmt->close();

        $stmt = $this->db->prepare("INSERT INTO game_tables (sport_type, name, minutes, day_type, sort_order, table_number, start_time, shift_id, duration_hours, table_size) VALUES (?, ?, ?, ?, ?, ?, CONCAT('2000-01-01 ', ?, ':00'), ?, ?, ?)");
        $stmt->bind_param('ssisiisids', $sport_type, $name, $minutes, $day_type, $nextOrder, $table_number, $start_time, $shift_id, $duration_hours, $table_size);
        $res = $stmt->execute();
        $insertId = $this->db->insert_id;
        $stmt->close();
        return $res ? $insertId : false;
    }

    public function getById($id) {
        $stmt = $this->db->prepare("SELECT * FROM game_tables WHERE id = ? LIMIT 1");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $res = $stmt->get_result();
        return $res->fetch_assoc();
    }

    public function update($id, $sport_type, $name, $minutes, $day_type = 'normal', $start_time = null, $shift_id = null, $duration_hours = null, $table_size = 'small') {
        $stmt = $this->db->prepare("UPDATE game_tables SET sport_type = ?, name = ?, minutes = ?, day_type = ?, start_time = CONCAT('2000-01-01 ', ?, ':00'), shift_id = ?, duration_hours = ?, table_size = ? WHERE id = ?");
        $stmt->bind_param('ssissidis', $sport_type, $name, $minutes, $day_type, $start_time, $shift_id, $duration_hours, $table_size, $id);
        $res = $stmt->execute();
        $stmt->close();
        return $res;
    }

    public function delete($id) {
        // First delete related sales records
        $stmt = $this->db->prepare("DELETE FROM table_sales WHERE table_id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();

        // Then delete the table
        $stmt = $this->db->prepare("DELETE FROM game_tables WHERE id = ?");
        $stmt->bind_param('i', $id);
        $res = $stmt->execute();
        $stmt->close();
        return $res;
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

        $stmt = $this->db->prepare("INSERT INTO game_tables (sport_type, name, minutes, day_type, sort_order, start_time, shift_id) VALUES (?, ?, ?, ?, ?, CONCAT('2000-01-01 ', ?, ':00'), ?)");
        $stmt->bind_param('ssisisi', $table['sport_type'], $newName, $table['minutes'], $table['day_type'], $nextOrder, $table['start_time'], $table['shift_id']);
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

    public function stop($id) {
        // Get current table data
        $table = $this->getById($id);
        if (!$table) return false;

        $wasRunning = $table['is_running'];
        $startTime = $table['start_time'];
        $dayType = $table['day_type'];
        $tableName = $table['name'];
        $sportType = $table['sport_type'];
        $processedBy = $table['processed_by'] ?? null;
        $shiftId = $table['shift_id'] ?? null;

        // Get price settings
        require_once 'Setting.php';
        $setting = new Setting();
        $bookingCurrency = $setting->getValue('table_booking_currency') ?? 'usd';
        $exchangeRate = $setting->getValue('exchange_rate') ?? 4000;
        $normalPrice = $setting->getValue('table_booking_price_normal_per_hour');
        if (empty($normalPrice)) $normalPrice = '5.00';
        $weekendPrice = $setting->getValue('table_booking_price_weekend_per_hour');
        if (empty($weekendPrice)) $weekendPrice = '6.00';
        $holidayPrice = $setting->getValue('table_booking_price_holiday_per_hour');
        if (empty($holidayPrice)) $holidayPrice = '8.00';
        if ($bookingCurrency === 'riel') {
            $normalPrice *= $exchangeRate;
            $weekendPrice *= $exchangeRate;
            $holidayPrice *= $exchangeRate;
        }

        // Get shift price
        $shiftPrice = 0;
        if ($shiftId) {
            $shiftPrice = $setting->getValue('shift_price_' . $shiftId);
            if (empty($shiftPrice)) $shiftPrice = 0;
        }

        // Calculate price per hour
        $dayTypePrice = 0;
        if ($dayType === 'weekend') {
            $dayTypePrice = $weekendPrice;
        } elseif ($dayType === 'holiday') {
            $dayTypePrice = $holidayPrice;
        }
        $pricePerHour = $shiftPrice + $dayTypePrice;

        // Compute total price using original booked minutes + any added times recorded in table_times
        $totalPrice = 0;
        $durationMinutesTotal = 0;
        if ($wasRunning && $startTime) {
            // Original booked minutes
            $originalMinutes = intval($table['minutes'] ?? 0);
            $originalDurationHours = $originalMinutes / 60;
            $originalPrice = $pricePerHour * $originalDurationHours;

            // Additional times
            $tableTimes = $this->getTableTimes($id);
            $additionalMinutes = 0;
            $additionalPrice = 0;
            foreach ($tableTimes as $time) {
                $tstart = strtotime($time['start_time']);
                $tend = strtotime($time['end_time']);
                // handle if end < start (not expected) - treat as 0
                $durMin = 0;
                if ($tend > $tstart) {
                    $durMin = round(($tend - $tstart) / 60);
                }
                $additionalMinutes += $durMin;

                // Determine price per hour for this added time (shift-specific overrides)
                $timePricePerHour = $pricePerHour;
                if (!empty($time['shift_id'])) {
                    require_once 'Setting.php';
                    $setting = new Setting();
                    $timeShiftPrice = $setting->getValue('shift_price_' . $time['shift_id']);
                    if (!empty($timeShiftPrice)) {
                        $timeShiftPrice = floatval($timeShiftPrice);
                        // apply exchange rate if needed
                        $bookingCurrency = $setting->getValue('table_booking_currency') ?? 'usd';
                        $exchangeRate = $setting->getValue('exchange_rate') ?? 4000;
                        if ($bookingCurrency === 'riel') {
                            $timeShiftPrice *= $exchangeRate;
                        }
                        $timePricePerHour = $timeShiftPrice + ($dayType === 'weekend' ? $weekendPrice : ($dayType === 'holiday' ? $holidayPrice : $normalPrice));
                    }
                }

                $additionalPrice += $timePricePerHour * ($durMin / 60);
            }

            $totalMinutes = $originalMinutes + $additionalMinutes;
            $totalPrice = $originalPrice + $additionalPrice;
            $durationMinutesTotal = $totalMinutes;

            // Insert into table_sales
            $shiftId = $table['shift_id'] ?? null;
            $stmt = $this->db->prepare("INSERT INTO table_sales (table_id, table_name, sport_type, day_type, start_time, duration_minutes, price_per_hour, total_price, processed_by, shift_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            // store price_per_hour as the base pricePerHour used for original minutes
            $stmt->bind_param('issssiddsi', $id, $tableName, $sportType, $dayType, $startTime, $durationMinutesTotal, $pricePerHour, $totalPrice, $processedBy, $shiftId);
            $stmt->execute();
            $stmt->close();

            // Delete added times after recording so card is clean for next session
            $del = $this->db->prepare("DELETE FROM table_times WHERE table_id = ?");
            $del->bind_param('i', $id);
            $del->execute();
            $del->close();
        } elseif (!empty($table['booked_by'])) {
            // For booked tables, calculate price based on booked duration
            $durationHours = floatval($table['duration_hours'] ?? 0);
            if ($durationHours > 0) {
                $totalPrice = $pricePerHour * $durationHours;
                $durationMinutesTotal = $durationHours * 60;
                $startTime = $table['booked_at']; // use booked_at as start_time

                // Insert into table_sales
                $stmt = $this->db->prepare("INSERT INTO table_sales (table_id, table_name, sport_type, day_type, start_time, duration_minutes, price_per_hour, total_price, processed_by, shift_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param('issssiddsi', $id, $tableName, $sportType, $dayType, $startTime, $durationMinutesTotal, $pricePerHour, $totalPrice, $processedBy, $shiftId);
                $stmt->execute();
                $stmt->close();
            }
        }

        // Update table
    $stmt = $this->db->prepare("UPDATE game_tables SET is_running = 0, start_time = NULL, status = 'available', booked_by = NULL, phone = NULL, booked_at = NULL, processed_by = NULL, booking_date = NULL, start_time = NULL, duration_hours = NULL, table_number = 0 WHERE id = ?");
        $stmt->bind_param('i', $id);
        $res = $stmt->execute();
        $stmt->close();
        // return total price if inserted, otherwise boolean result
        if (!empty($totalPrice)) {
            return $totalPrice;
        }
        return $res;
    }

    public function book($id, $booked_by, $phone, $processed_by = null, $booking_date = null, $start_time = null, $duration_hours = null) {
        $stmt = $this->db->prepare("UPDATE game_tables SET booked_by = ?, phone = ?, booked_at = NOW(), status = 'booked', processed_by = ?, booking_date = ?, start_time = CONCAT('2000-01-01 ', ?, ':00'), duration_hours = ? WHERE id = ? AND status = 'available'");
        $stmt->bind_param('ssssssdi', $booked_by, $phone, $processed_by, $booking_date, $start_time, $duration_hours, $id);
        $res = $stmt->execute();
        $stmt->close();
        return $res;
    }

    public function cancelBooking($id) {
        $stmt = $this->db->prepare("UPDATE game_tables SET booked_by = NULL, phone = NULL, booked_at = NULL, status = 'available', processed_by = NULL, booking_date = NULL, start_time = NULL, duration_hours = NULL WHERE id = ?");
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
        $stmt = $this->db->prepare("SELECT * FROM table_sales WHERE shift_id = ? ORDER BY stop_time DESC");
        $stmt->bind_param('i', $shiftId);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function getAllSales() {
        $result = $this->db->query("SELECT * FROM table_sales ORDER BY stop_time DESC");
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function addTableTime($tableId, $startTime, $endTime, $shiftId = null) {
        $stmt = $this->db->prepare("INSERT INTO table_times (table_id, start_time, end_time, shift_id) VALUES (?, ?, ?, ?)");
        $stmt->bind_param('issi', $tableId, $startTime, $endTime, $shiftId);
        $res = $stmt->execute();
        $stmt->close();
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
        $stmt = $this->db->prepare("DELETE FROM table_times WHERE id = ?");
        $stmt->bind_param('i', $id);
        $res = $stmt->execute();
        $stmt->close();
        return $res;
    }
}

?>
