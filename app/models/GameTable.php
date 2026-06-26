<?php
require_once 'Database.php';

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

    public function getById($id) {
        $stmt = $this->db->prepare("SELECT * FROM game_tables WHERE id = ? LIMIT 1");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $res = $stmt->get_result();
        return $res->fetch_assoc();
    }

    public function update($id, $sport_type, $name, $minutes, $day_type = 'normal', $start_time = null, $shift_id = null, $duration_hours = null, $table_type = null, $shift_type = null) {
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

    public function stop($id, $processedByOverride = null) {
        // Get current table data
        $table = $this->getById($id);
        if (!$table) return false;

        $wasRunning = $table['is_running'];
        $startTime = $table['start_time'];
        $dayType = $table['day_type'];
        $tableName = $table['name'];
        $sportType = $table['sport_type'];
        $processedBy = $processedByOverride ?: ($table['processed_by'] ?? null);
        $shiftId = $table['shift_id'] ?? null;
        $discount = floatval($table['discount'] ?? 0);

        // Get price settings
        require_once 'Setting.php';
        $setting = new Setting();
        $bookingCurrency = $setting->getValue('table_booking_currency') ?? 'usd';
        $exchangeRate = $setting->getValue('exchange_rate') ?? 4000;

        // Determine shift type - use stored shift_type if available, otherwise determine from start time
        $shiftType = $table['shift_type'] ?? null;
        if (empty($shiftType)) {
            $startHour = date('H', strtotime($startTime));
            if ($startHour >= 6 && $startHour < 16) {
                $shiftType = 'morning';
            } elseif ($startHour >= 16 && $startHour < 18) {
                $shiftType = 'afternoon';
            } else {
                $shiftType = 'night';
            }
        }

        // Get table type dynamically based on current mappings
        $tableType = 'small'; // default
        
        // Check number mappings (use defaults if not set)
        $smallNumbers = $setting->getValue('table_type_small_numbers') ?: '1,2,3,4,5,6,7,8,9,10';
        $bigBackNumbers = $setting->getValue('table_type_big_back_numbers') ?: '11,12,13,14,15';
        $bigFrontNumbers = $setting->getValue('table_type_big_front_numbers') ?: '16,17,18,19,20';
        
        $smallList = array_map('intval', explode(',', $smallNumbers));
        $bigBackList = array_map('intval', explode(',', $bigBackNumbers));
        $bigFrontList = array_map('intval', explode(',', $bigFrontNumbers));
        
        $tableNumber = $table['table_number'] ?? 0;
        
        // If table_number is not set, try to extract from name
        if ($tableNumber == 0) {
            $tableName = $table['name'] ?? '';
            if (preg_match('/Table\s+(\d+)/i', $tableName, $matches)) {
                $tableNumber = intval($matches[1]);
            }
        }
        
        if (in_array($tableNumber, $smallList)) {
            $tableType = 'small';
        } elseif (in_array($tableNumber, $bigBackList)) {
            $tableType = 'big_back';
        } elseif (in_array($tableNumber, $bigFrontList)) {
            $tableType = 'big_front';
        }
        
        // Name-based detection can override number mapping
        $tableName = $table['name'] ?? '';
        if (strpos($tableName, 'ធំ') !== false) {
            if (strpos($tableName, 'ក្រោយ') !== false) {
                $tableType = 'big_back';
            } elseif (strpos($tableName, 'មុខ') !== false) {
                $tableType = 'big_front';
            } else {
                $tableType = 'big_back';
            }
        }

        // Get price per hour based on table type, day type, shift
        $dayTypeStr = ($dayType === 'holiday') ? 'weekend' : $dayType; // treat holiday as weekend
        $priceKey = 'table_price_' . $tableType . '_' . $dayTypeStr . '_' . $shiftType;
        $pricePerHour = $setting->getValue($priceKey);
        if (empty($pricePerHour)) {
            // Fallback: try to construct price from components
            // Get base price for table type and day type
            $basePriceKey = 'table_price_' . $tableType . '_' . $dayTypeStr . '_morning'; // use morning as base
            $basePrice = $setting->getValue($basePriceKey);
            if (empty($basePrice)) {
                // Ultimate fallback to old logic
                $normalPrice = $setting->getValue('table_booking_price_normal_per_hour');
                if (empty($normalPrice)) $normalPrice = '5.00';
                $weekendPrice = $setting->getValue('table_booking_price_weekend_per_hour');
                if (empty($weekendPrice)) $weekendPrice = '6.00';
                $holidayPrice = $setting->getValue('table_booking_price_holiday_per_hour');
                if (empty($holidayPrice)) $holidayPrice = '8.00';
                $basePrice = ($dayType === 'weekend') ? $weekendPrice : (($dayType === 'holiday') ? $holidayPrice : $normalPrice);
            }

            // Apply shift multiplier if different from morning
            $shiftMultiplier = 1.0;
            if ($shiftType === 'afternoon') {
                $shiftMultiplier = 1.5; // afternoon is typically 1.5x morning
            } elseif ($shiftType === 'night') {
                $shiftMultiplier = 2.0; // night is typically 2x morning
            }
            $pricePerHour = $basePrice * $shiftMultiplier;
        }

        // Apply currency conversion
        if ($bookingCurrency === 'riel') {
            $pricePerHour *= $exchangeRate;
        }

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
                $timePricePerHour = $pricePerHour; // default to main price
                if (!empty($time['shift_id'])) {
                    // Get the specific shift's pricing
                    $timeShiftId = $time['shift_id'];
                    $timeStartHour = date('H', strtotime($time['start_time']));
                    if ($timeStartHour >= 6 && $timeStartHour < 16) {
                        $timeShiftType = 'morning';
                    } elseif ($timeStartHour >= 16 && $timeStartHour < 18) {
                        $timeShiftType = 'afternoon';
                    } else {
                        $timeShiftType = 'night';
                    }

                    $timePriceKey = 'table_price_' . $tableType . '_' . $dayTypeStr . '_' . $timeShiftType;
                    $timeSpecificPrice = $setting->getValue($timePriceKey);
                    if (!empty($timeSpecificPrice)) {
                        $timePricePerHour = $timeSpecificPrice;
                        if ($bookingCurrency === 'riel') {
                            $timePricePerHour *= $exchangeRate;
                        }
                    }
                }

                $additionalPrice += $timePricePerHour * ($durMin / 60);
            }

            $totalMinutes = $originalMinutes + $additionalMinutes;
            $totalPrice = (float)($originalPrice + $additionalPrice);
            $totalPrice = max(0, $totalPrice - $discount);
            $durationMinutesTotal = (int)$totalMinutes;

            // Compute explicit stop_time as start + total duration
            $startTs = strtotime($startTime);
            $stopTs = $startTs ? ($startTs + ($durationMinutesTotal * 60)) : time();
            $stopTimeStr = date('Y-m-d H:i:s', $stopTs);

            // Insert into table_sales with explicit stop_time
            $shiftId = $table['shift_id'] ?? null;
            $stmt = $this->db->prepare("INSERT INTO table_sales (table_id, table_name, sport_type, day_type, start_time, duration_minutes, price_per_hour, total_price, processed_by, shift_id, stop_time, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            if (!$stmt) {
                $this->logError('Prepare failed for table_sales insert (running)', ['db_error' => $this->db->error]);
                return false;
            }
            // store price_per_hour as the effective price per hour
            $createdForSale = !empty($table['created_at']) ? $table['created_at'] : $startTime;
            $durationMinutesTotal = (int)$durationMinutesTotal;
            $effectivePPH = $durationMinutesTotal > 0 ? (float)$totalPrice / ($durationMinutesTotal / 60.0) : 0.0;
            $totalPrice = (float)$totalPrice;
            $stmt->bind_param('issssiddsiss', $id, $tableName, $sportType, $dayType, $startTime, $durationMinutesTotal, $effectivePPH, $totalPrice, $processedBy, $shiftId, $stopTimeStr, $createdForSale);
            if (!$stmt->execute()) {
                $this->logError('Insert table_sales (running) failed', [
                    'table_id' => $id,
                    'name' => $tableName,
                    'start_time' => $startTime,
                    'duration' => $durationMinutesTotal,
                    'price_per_hour' => $effectivePPH,
                    'total_price' => $totalPrice,
                    'shift_id' => $shiftId,
                    'stop_time' => $stopTimeStr,
                    'created_at' => $createdForSale,
                ]);
            }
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
                $storedTotalPrice = floatval($table['total_price'] ?? 0);
                $totalPrice = $storedTotalPrice > 0 ? $storedTotalPrice : (float)($pricePerHour * $durationHours);
                $totalPrice = max(0, $totalPrice - $discount);
                $durationMinutesTotal = (int)round($durationHours * 60);

                // Use scheduled booking_date + selected start_time time-of-day as sale start
                $startTimeTime = date('H:i:s', strtotime($table['start_time']));
                $bookingDate = !empty($table['booking_date']) ? $table['booking_date'] : date('Y-m-d');
                $startTime = $bookingDate . ' ' . $startTimeTime;

                // Compute explicit stop_time
                $startTs = strtotime($startTime);
                $stopTs = $startTs ? ($startTs + ($durationMinutesTotal * 60)) : time();
                $stopTimeStr = date('Y-m-d H:i:s', $stopTs);

                // Insert into table_sales with explicit stop_time
                $stmt = $this->db->prepare("INSERT INTO table_sales (table_id, table_name, sport_type, day_type, start_time, duration_minutes, price_per_hour, total_price, processed_by, shift_id, stop_time, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?) ");
                if (!$stmt) {
                    $this->logError('Prepare failed for table_sales insert (booked)', ['db_error' => $this->db->error]);
                    return false;
                }
                $createdForSale = !empty($table['created_at']) ? $table['created_at'] : $startTime;
                $durationMinutesTotal = (int)$durationMinutesTotal;
                $effectivePPH = $durationMinutesTotal > 0 ? (float)$totalPrice / ($durationMinutesTotal / 60.0) : 0.0;
                $totalPrice = (float)$totalPrice;
                $stmt->bind_param('issssiddsiss', $id, $tableName, $sportType, $dayType, $startTime, $durationMinutesTotal, $effectivePPH, $totalPrice, $processedBy, $shiftId, $stopTimeStr, $createdForSale);
                if (!$stmt->execute()) {
                    $this->logError('Insert table_sales (booked) failed', [
                        'table_id' => $id,
                        'name' => $tableName,
                        'start_time' => $startTime,
                        'duration' => $durationMinutesTotal,
                        'price_per_hour' => $effectivePPH,
                        'total_price' => $totalPrice,
                        'shift_id' => $shiftId,
                        'stop_time' => $stopTimeStr,
                        'created_at' => $createdForSale,
                    ]);
                }
                $stmt->close();
            }
        }

        // Update game_tables with total_price
        if (!empty($totalPrice)) {
            $updateStmt = $this->db->prepare("UPDATE game_tables SET total_price = ? WHERE id = ?");
            $updateStmt->bind_param('di', $totalPrice, $id);
            $updateStmt->execute();
            $updateStmt->close();
        }

        // Stop the table - reset all running/booking fields
        // Note: We do NOT reset start_time so that inactive tables can still show the last played time range
        $stmt = $this->db->prepare("UPDATE game_tables SET is_running = 0, status = 'available', booked_by = NULL, phone = NULL, booked_at = NULL, processed_by = NULL, booking_date = NULL, duration_hours = NULL WHERE id = ?");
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
        $stmt->bind_param('sssssdi', $booked_by, $phone, $processed_by, $booking_date, $start_time, $duration_hours, $id);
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
